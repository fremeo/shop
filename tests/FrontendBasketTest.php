<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use fremeo\core\LanguageVariable;
use fremeo\core\Security;
use fremeo\core\Template;
use phploader\CData;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class FrontendBasketTest extends TestCase {
	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testBasketQuantitiesAndOrderRules(): void {
		$tmp = sys_get_temp_dir() . '/shop_basket_' . bin2hex(random_bytes(6));
		mkdir($tmp);
		$oldSession = $_SESSION ?? [];
		$oldMethod = $_SERVER['REQUEST_METHOD'] ?? null;
		$oldStatus = http_response_code();
		try {
			$_SESSION = [];
			$_SERVER['REQUEST_METHOD'] = 'POST';
			$C = new Container();
			$C->set('Security', new Security());
			$shop = new CData(['DB' => ['FILENAME' => $tmp . '/shop.db', 'FILENAME_C' => $tmp . '/cache']]);
			$shop->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
			$shop->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
			$C->set('CData', $shop, 'fremeo/shop');
			$seed = ['ARTICLE' => ['D' => [
				'parent' => ['Active' => 1, 'ParentId' => ''],
				'variant' => ['Active' => 1, 'ParentId' => 'parent'],
				'other' => ['Active' => 1, 'ParentId' => ''],
				'external' => ['Active' => 1, 'ParentId' => ''],
				'no-price' => ['Active' => 1, 'ParentId' => ''],
				'fraction' => ['Active' => 1, 'ParentId' => ''],
			]]];
			$seed['ACCOUNT']['D']['account']['ORDER']['D']['existing-order']['Active'] = 1;
			$put = static function (string $article, string $attribute, string $item, array $properties) use (&$seed): void {
				foreach ($properties as $key => $value) {
					$seed['ARTICLE']['D'][$article]['ATTRIBUTE']['D'][$attribute]['ITEM']['D'][$item]['PROPERTY']['D'][$key]['Value'] = $value;
				}
			};
			$put('parent', 'Price', 'regular', ['Type' => 'regular', 'Amount' => '5']);
			$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Title']['ITEM']['D']['0']['PROPERTY']['D']['Title']['LANGUAGE']['D']['DE']['Value'] = 'Testartikel';
			$put('parent', 'VarianteGroup', '0', ['VarianteGroup' => 'Color|Size']);
			$put('parent', 'Image', '0', ['FileId' => '["parent-image"]']);
			$put('variant', 'Image', '0', ['FileId' => '["variant-image"]']);
			$put('variant', 'Size', '0', ['Value' => 'Gross']);
			$put('parent', 'Identifiers', '0', ['Type' => 'Sku', 'Value' => 'PARENT-SKU']);
			$put('variant', 'Identifiers', 'variant-sku', ['Type' => 'Sku', 'Value' => 'VARIANT<&>']);
			$seed['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['Color']['ITEM']['D']['0']['PROPERTY']['D']['Color']['LANGUAGE']['D']['DE']['Value'] = 'Blau & weiss';
			$put('parent', 'OrderRules', '0', ['MinQuantity' => '3', 'MaxQuantity' => '8', 'Increment' => '2']);
			$put('variant', 'Inventory', 'one', ['Type' => 'internal', 'Stock' => '3']);
			$put('variant', 'Inventory', 'two', ['Type' => 'internal', 'Stock' => '3']);
			$put('variant', 'Inventory', 'external', ['Type' => 'external', 'Stock' => '100']);
			$put('other', 'Price', 'regular', ['Type' => 'regular', 'Amount' => '1']);
			$put('other', 'Inventory', 'one', ['Type' => 'internal', 'Stock' => '1', 'AllowBackorder' => '1']);
			$put('external', 'Price', 'regular', ['Type' => 'regular', 'Amount' => '1']);
			$put('external', 'Inventory', 'one', ['Type' => 'external', 'Stock' => '100']);
			$put('no-price', 'Inventory', 'one', ['Type' => 'internal', 'Stock' => '100']);
			$put('fraction', 'Price', 'regular', ['Type' => 'regular', 'Amount' => '1']);
			$put('fraction', 'Inventory', 'one', ['Type' => 'internal', 'Stock' => '2']);
			$put('fraction', 'OrderRules', '0', ['MinQuantity' => '0.5', 'Increment' => '0.25']);
			$seed['ARTICLE']['D']['variant-no-sku'] = ['Active' => 1, 'ParentId' => 'parent'];
			$shop->set_object($seed);
			$orderCheck = [];
			$orderFilter = [];
			$orderFilter['ACCOUNT']['ORDER']['W'][0]['ID'] = ['existing-order'];
			$shop->get_object($orderCheck, $orderFilter);
			$this->assertArrayHasKey('existing-order', $orderCheck['ACCOUNT']['D']['account']['ORDER']['D']);
			$action = static function (string $name, $id, $quantity) use ($C): array {
				$D = ['BasketQuantity' => $quantity];
				$R = ['ACTION' => $name, 'ArticleId' => $id];
				$D['R'] = &$R;
				include __DIR__ . '/../system/frontend__frontend.php';
				return $R;
			};
			$this->assertTrue($action('addArticleToBasket', 'variant', 3)['BasketError']);
			$this->assertArrayNotHasKey('BASKET', $_SESSION);
			$this->assertTrue($action('addArticleToBasket', 'parent', 4)['BasketError']);
			$this->assertTrue($action('addArticleToBasket', 'external', 1)['BasketError']);
			$this->assertTrue($action('addArticleToBasket', 'no-price', 1)['BasketError']);
			$this->assertTrue($action('addArticleToBasket', ['variant'], 1)['BasketError']);
			$this->assertTrue($action('addArticleToBasket', 'variant', 4)['BasketAdded']);
			$id = $_SESSION['OrderId'];
			$this->assertSame(4.0, $_SESSION['BASKET']['ORDER']['D'][$id]['ARTICLE']['D']['variant']['Stock']);
			$this->assertTrue($action('addArticleToBasket', 'variant', 2)['BasketAdded']);
			$this->assertSame(6.0, $_SESSION['BASKET']['ORDER']['D'][$id]['ARTICLE']['D']['variant']['Stock']);
			$this->assertTrue($action('addArticleToBasket', 'variant', 2)['BasketError']);
			$this->assertSame(6.0, $_SESSION['BASKET']['ORDER']['D'][$id]['ARTICLE']['D']['variant']['Stock']);
			$this->assertTrue($action('updateBasketArticle', 'variant', 8)['BasketError']);
			$action('updateBasketArticle', 'variant', 4);
			$this->assertSame(4.0, $_SESSION['BASKET']['ORDER']['D'][$id]['ARTICLE']['D']['variant']['Stock']);
			$this->assertTrue($action('updateBasketArticle', 'other', 1)['BasketError']);
			$this->assertTrue($action('addArticleToBasket', 'other', 12)['BasketAdded']);
			$orderId = $id;
			$D = ['SESSION' => $_SESSION];
			$R = [];
			$D['R'] = &$R;
			$F = [];
			$d = [];
			include __DIR__ . '/../system/frontend__basket.php';
			$this->assertSame('Testartikel', $R['BasketItems']['variant']['title']);
			$this->assertSame('VARIANT<&>', $R['BasketItems']['variant']['sku']);
			$this->assertSame('', $R['BasketItems']['other']['sku']);
			$this->assertSame('variant-image', $R['BasketItems']['variant']['image']);
			$this->assertSame(['Blau & weiss', 'Gross'], $R['BasketItems']['variant']['variants']);
			$this->assertSame(32.0, $R['BasketSum']);
			$this->assertSame(20.0, $R['BasketItems']['variant']['sum']);

			$D['SESSION']['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']['no-price'] = ['Stock' => 1];
			$D['SESSION']['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']['variant-no-sku'] = ['Stock' => 4];
			$F = [];
			$d = [];
			include __DIR__ . '/../system/frontend__basket.php';
			$this->assertNull($R['BasketSum']);
			$this->assertSame('', $R['BasketItems']['variant-no-sku']['sku']);

			$C->set('Filesystem', new Filesystem());
			$core = new CData(['DB' => ['FILENAME' => $tmp . '/core.db', 'FILENAME_C' => $tmp . '/core-cache']]);
			$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
			$C->set('CData', $core, 'fremeo/core');
			$D['C'] = $C;
			$D['MODULE']['D']['fremeo/shop'] = ['Active' => 1, 'INFO' => ['Type' => 'module', 'ModulDir' => dirname(__DIR__), 'DataDir' => $tmp]];
			$D['MODULE']['D']['fremeo/core'] = ['Active' => 1, 'INFO' => ['Type' => 'core', 'ModulDir' => dirname(__DIR__) . '/../core', 'DataDir' => $tmp]];
			$C->set('Template', new Template($C, $D));
			$smarty = new \Smarty();
			$smarty->addTemplateDir(__DIR__ . '/../../core/system/template');
			$smarty->setCompileDir($tmp . '/compiled');
			$smarty->registerPlugin(\Smarty::PLUGIN_MODIFIER, 'strstr', 'strstr');
			$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED;
			(new LanguageVariable($C, $D))->configure($smarty);
			$smarty->assign('D', $D);
			$html = $smarty->fetch('extends:' . __DIR__ . '/../system/template/frontend__basket.tpl|' . __DIR__ . '/../../core/system/template/include/input.tpl');
			$this->assertStringContainsString('Testartikel', $html);
			$this->assertStringContainsString('<th scope="col">Art.Nr.</th>', $html);
			$this->assertMatchesRegularExpression('/<td>VARIANT&lt;&amp;&gt;<\/td>\s*<td>Testartikel/', $html);
			$this->assertStringNotContainsString('PARENT-SKU', $html);
			$this->assertStringNotContainsString('BasketSelection', $html);
			$this->assertStringNotContainsString('type="checkbox"', $html);
			$this->assertStringContainsString('name="' . $C['Security']->registerSecurityD('D[BasketQuantity]') . '"', $html);
			$this->assertSame(['BasketQuantity' => '4'], $C['Security']->resolveSecureData([$C['Security']->getSecurityD('D[BasketQuantity]') => '4']));
			$this->assertStringContainsString('value="updateBasketArticle"', $html);
			$this->assertStringContainsString('value="removeBasketArticle"', $html);
			$this->assertMatchesRegularExpression('/<form method="post" class="d-flex align-items-center gap-2">.*?type="number".*?value="updateBasketArticle" aria-label="Anzahl speichern" title="Anzahl speichern"><i class="fa-solid fa-floppy-disk" aria-hidden="true"><\/i><\/button>\s*<button[^>]*value="removeBasketArticle"/s', $html);
			$this->assertStringContainsString('formnovalidate', $html);
			$this->assertStringContainsString('min="0"', $html);
			$this->assertStringContainsString('variant-image_50x50', $html);
			$this->assertStringContainsString('Blau &amp; weiss', $html);
			$this->assertStringNotContainsString('table-light', $html);
			$this->assertMatchesRegularExpression('/Summe.*?<td class="text-end">–<\/td>/s', $html);
			$this->assertTrue($action('addArticleToBasket', 'fraction', 0.3)['BasketError']);
			$this->assertTrue($action('addArticleToBasket', 'fraction', 0.5)['BasketAdded']);
			$this->assertTrue($action('addArticleToBasket', 'fraction', 0.25)['BasketAdded']);
			$this->assertSame(0.75, $_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']['fraction']['Stock']);
			$this->assertTrue($action('updateBasketArticle', 'variant', 2)['BasketError']);
			$this->assertTrue($action('addArticleToBasket', 'variant', 0)['BasketError']);
			$this->assertTrue($action('updateBasketArticle', 'variant', -1)['BasketError']);
			$action('updateBasketArticle', 'variant', 0);
			$this->assertArrayNotHasKey('variant', $_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']);
			$this->assertArrayHasKey('other', $_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']);
			$action('removeBasketArticle', 'other', null);
			$this->assertArrayNotHasKey('other', $_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']);
			$this->assertTrue($action('removeBasketArticle', 'other', null)['BasketError']);
			$_SERVER['REQUEST_METHOD'] = 'GET';
			$this->assertTrue($action('removeBasketArticle', 'fraction', null)['BasketError']);
			$this->assertArrayHasKey('fraction', $_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']);
			$_SERVER['REQUEST_METHOD'] = 'POST';
			$action('updateBasketArticle', 'fraction', 0);
			$this->assertEmpty($_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']);

			require_once __DIR__ . '/../system/core/CShop.php';
			$C->set('CShop', new \CShop($shop));
			$_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']['kept'] = ['Stock' => 1];
			$R = [
				'Page' => 'frontend__checkout_step2',
				'BASKET' => ['ORDER' => ['D' => [$orderId => [
					'FName' => 'Anna', 'LName' => 'Beispiel', 'Street' => 'Strasse <1>',
					'HNumber' => '12a', 'Postcode' => '12345', 'City' => 'Ort', 'CountryId' => 'AT',
					'Phone' => '123', 'Mail' => 'test@example.invalid', 'Company' => 'Firma',
					'DifferentShipping' => '1',
					'DELIVERY' => ['D' => [0 => ['FName' => 'Liefername', 'Street' => 'Lieferstrasse', 'CountryId' => 'CH']]],
				]]]],
			];
			$C['Security']->registerSecurityD('D[CheckoutAction]');
			$D = $C['Security']->resolveSecureData([$C['Security']->getSecurityD('D[CheckoutAction]') => 'addToBasket']);
			$D['R'] = &$R;
			include __DIR__ . '/../system/frontend__frontend.php';
			$this->assertSame('Strasse <1>', $_SESSION['BASKET']['ORDER']['D'][$orderId]['Street']);
			$this->assertSame(1, $_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']['kept']['Stock']);
			$D['C'] = $C;
			$D['MODULE']['D']['fremeo/shop'] = ['Active' => 1, 'INFO' => ['Type' => 'module', 'ModulDir' => dirname(__DIR__), 'DataDir' => $tmp]];
			$D['MODULE']['D']['fremeo/core'] = ['Active' => 1, 'INFO' => ['Type' => 'core', 'ModulDir' => dirname(__DIR__) . '/../core', 'DataDir' => $tmp]];
			$smarty->assign('D', $D);
			$checkout = $smarty->fetch('extends:' . __DIR__ . '/../system/template/frontend__checkout_step1.tpl|' . __DIR__ . '/../../core/system/template/include/input.tpl');
			$this->assertMatchesRegularExpression('/id="street"[^>]*\[Street\]" value="Strasse &lt;1&gt;"/', $checkout);
			$this->assertMatchesRegularExpression('/id="lastname"[^>]*value="Beispiel"/', $checkout);
			$this->assertMatchesRegularExpression('/id="differentShipping"[^>]*checked/', $checkout);
			$this->assertMatchesRegularExpression('/id="shipping_firstname"[^>]*value="Liefername"/', $checkout);
			$this->assertMatchesRegularExpression('/<option value="AT"\s+selected/', $checkout);
			$this->assertMatchesRegularExpression('/<option value="CH"\s+selected/', $checkout);
			$this->assertStringContainsString('name="R[ACTION]" value="checkoutAddressSave"', $checkout);
			$R = ['Page' => 'frontend__checkout_step2', 'ACTION' => 'addToBasket',
				'BASKET' => ['ORDER' => ['D' => [$orderId => ['DifferentShipping' => '0', 'Street' => 'Neue Strasse']]]]];
			$D = ['R' => &$R];
			include __DIR__ . '/../system/frontend__frontend.php';
			$this->assertSame('Neue Strasse', $_SESSION['BASKET']['ORDER']['D'][$orderId]['Street']);
			$this->assertSame('0', $_SESSION['BASKET']['ORDER']['D'][$orderId]['DifferentShipping']);
			$this->assertSame('Liefername', $_SESSION['BASKET']['ORDER']['D'][$orderId]['DELIVERY']['D'][0]['FName']);
			$this->assertSame(1, $_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']['kept']['Stock']);
		} finally {
			$_SESSION = $oldSession;
			if ($oldMethod === null) unset($_SERVER['REQUEST_METHOD']); else $_SERVER['REQUEST_METHOD'] = $oldMethod;
			http_response_code($oldStatus ?: 200);
			if (isset($C)) unset($C['CShop'], $C['fremeo/shop']['CData'], $C['fremeo/core']['CData']);
			unset($smarty, $D, $C, $shop, $core);
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}
}
