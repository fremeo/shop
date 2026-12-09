<?php
namespace fremeo\shop\tests;

use PHPUnit\Framework\TestCase;
use fremeo\core\Container;
use fremeo\core\LanguageVariable;
use fremeo\core\Template;
use fremeo\core\Security;
use phploader\CData;
use Symfony\Component\Filesystem\Filesystem;

class FrontendArticleDetailsTest extends TestCase {
	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testDetailsAndVariantInheritance(): void {
		$tmp = sys_get_temp_dir() . '/shop_article_details_' . bin2hex(random_bytes(6));
		$session = $_SESSION ?? [];
		mkdir($tmp);
		try {
			$C = new Container();
			$C->set('Filesystem', new Filesystem());
			$C->set('Security', new Security());
			$shop = new CData(['DB' => ['FILENAME' => $tmp . '/shop.db', 'FILENAME_C' => $tmp . '/shop-cache']]);
			$shop->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
			$pattern = require __DIR__ . '/../system/default/default.pattern.php';
			$pattern['ARTICLE']['D']['ATTRIBUTE']['Value'] = ['Type' => 'text'];
			$pattern['ARTICLE']['D']['ATTRIBUTE']['D']['LANGUAGE'] = ['Value' => ['Type' => 'text']];
			$shop->registerPattern($pattern);
			$C->set('CData', $shop, 'fremeo/shop');
			$core = new CData(['DB' => ['FILENAME' => $tmp . '/core.db', 'FILENAME_C' => $tmp . '/core-cache']]);
			$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
			$C->set('CData', $core, 'fremeo/core');
			$seed = [
				'PRODUCT_TYPE' => ['D' => [
					'root' => ['Active' => 1, 'ATTRIBUTE' => ['D' => ['Image' => ['PROPERTY' => ['D' => ['FileId' => ['EnumState' => 'append']]]]]]],
					'leaf' => ['Active' => 1, 'ParentId' => 'root'],
				]],
				'ATTRIBUTE' => ['D' => [
					'Color' => ['LANGUAGE' => ['D' => ['DE' => ['Title' => 'Farbe']]]],
					'Size' => ['LANGUAGE' => ['D' => ['DE' => ['Title' => 'Größe']]]],
				]],
				'ARTICLE' => ['D' => [
					'parent' => ['Active' => 1, 'ParentId' => '', 'ProductTypeId' => 'leaf'],
					'red-small' => ['Active' => 1, 'ParentId' => 'parent'],
					'red-large' => ['Active' => 1, 'ParentId' => 'parent'],
					'blue-large' => ['Active' => 1, 'ParentId' => 'parent'],
					'inactive' => ['Active' => 0, 'ParentId' => 'parent'],
					'nourl' => ['Active' => 1, 'ParentId' => 'parent'],
				]],
			];
			$put = static function (string $article, string $attribute, string $item, string $property, string $value, bool $localized = false) use (&$seed): void {
				$node = &$seed['ARTICLE']['D'][$article]['ATTRIBUTE']['D'][$attribute]['ITEM']['D'][$item]['PROPERTY']['D'][$property];
				if ($localized) $node['LANGUAGE']['D']['DE']['Value'] = $value;
				else $node['Value'] = $value;
			};
			$put('parent', 'Title', '0', 'Title', 'Hauptartikel', true);
			$put('parent', 'Description', '0', 'Description', '<p>Beschreibung</p>', true);
			$put('parent', 'Identifiers', 'sku', 'Type', 'Sku');
			$put('parent', 'Identifiers', 'sku', 'Value', 'parent-sku');
			$put('parent', 'VarianteGroup', '0', 'VarianteGroup', 'Color|Size|Empty');
			$put('parent', 'Image', '0', 'FileId', '["father-a","father-b","father-c"]');
			$put('parent', 'Price', 'regular', 'Type', 'regular');
			$put('parent', 'Price', 'regular', 'Amount', '20');
			$put('parent', 'Price', 'sale', 'Type', 'sale');
			$put('parent', 'Price', 'sale', 'Amount', '15');
			$put('parent', 'Price', 'rrp', 'Type', 'rrp');
			$put('parent', 'Price', 'rrp', 'Amount', '30');
			$put('red-small', 'Identifiers', 'sku', 'Value', 'variant-sku');
			$seed['ARTICLE']['D']['red-small']['ATTRIBUTE']['D']['Sku']['Value'] = 'old-variant-sku';
			$put('red-small', 'Price', 'sale', 'Amount', '10');
			$put('red-small', 'Inventory', '0', 'Type', 'internal');
			$put('red-small', 'Inventory', '0', 'Stock', '10');
			$put('red-small', 'Image', '0', 'FileId', '["own"]');
			$seed['ARTICLE']['D']['red-small']['VariantImageState'] = json_encode([
				'ATTRIBUTE][D][Image][ITEM][D][0][PROPERTY][D][FileId][Value' => [
					'own' => ['own'], 'hidden' => ['father-a'], 'order' => ['father-b', 'own'], 'mode' => 'append',
				],
			]);
			foreach ([
				'red-small' => ['Rot', 'S'], 'red-large' => ['Rot', 'L'],
				'blue-large' => ['Blau', 'L'], 'inactive' => ['Grün', 'S'], 'nourl' => ['Gelb', 'S'],
			] as $id => [$color, $size]) {
				$put($id, 'Color', '0', 'Value', $color);
				$put($id, 'Size', '0', 'Value', $size);
				if ($id !== 'nourl') {
					$put($id, 'Link', '0', 'LinkId', 'link-' . $id);
					$seed['LINK']['D']['link-' . $id] = ['Active' => 1, 'FromURL' => $id];
				}
			}
			$seed['ARTICLE']['D']['red-small']['ATTRIBUTE']['D']['Title']['LANGUAGE']['D']['DE']['Value'] = 'Alter Variantentitel';
			$shop->set_object($seed);
			$read = static function (string $id, array $R = []) use ($C): array {
				$D = ['_ID' => $id];
				$D['R'] = &$R;
				$F = [];
				include __DIR__ . '/../system/frontend__article.details.php';
				return $D;
			};
			$D = $read('red-small');
			$detail = $D['R']['ArticleDetail'];
			$this->assertTrue($detail['order']['available']);
			$this->assertSame('Alter Variantentitel', $detail['title']);
			$this->assertSame('<p>Beschreibung</p>', $detail['description']);
			$this->assertSame('variant-sku', $detail['sku']);
			$this->assertSame(['father-b', 'own', 'father-c'], $detail['images']);
			$this->assertSame(['current' => '10,00', 'regular' => '20,00', 'rrp' => '30,00', 'sale' => true, 'from' => false], $detail['price']);
			$this->assertSame(['Color', 'Size'], array_keys($detail['groups']));
			$this->assertSame(['Rot', 'S'], $detail['selected']);
			$this->assertSame(['Rot', 'S'], $detail['variants'][0]['values']);
			$this->assertCount(4, $detail['variants']);
			$this->assertArrayHasKey('Grün', $detail['groups']['Color']['values']);
			$this->assertArrayHasKey('Gelb', $detail['groups']['Color']['values']);
			$this->assertSame('?R[Page]=frontend__article.details&R[ModuleId]=fremeo/shop&R[ArticleId]=nourl', $detail['variants'][3]['url']);
			$parent = $read('parent');
			$this->assertSame('10,00', $parent['R']['ArticleDetail']['price']['current']);
			$this->assertTrue($parent['R']['ArticleDetail']['price']['from']);

			$media = ['PRODUCT_TYPE' => ['D' => ['root' => ['ATTRIBUTE' => ['D' => ['ProductMedia' => ['PROPERTY' => ['D' => [
				'FileId' => ['EnumState' => 'append'],
			]]]]]]]]];
			$media['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['ProductMedia']['ITEM']['D']['0']['PROPERTY']['D'] = [
				'Role' => ['Value' => 'main'], 'FileId' => ['Value' => '["media-parent-a","media-parent-b"]'],
			];
			$media['ARTICLE']['D']['red-small']['ATTRIBUTE']['D']['ProductMedia']['ITEM']['D']['0']['PROPERTY']['D']['FileId']['Value'] = '["media-own"]';
			$media['ARTICLE']['D']['red-small']['VariantImageState'] = json_encode([
				'ATTRIBUTE][D][ProductMedia][ITEM][D][0][PROPERTY][D][FileId][Value' => [
					'own' => ['media-own'], 'hidden' => ['media-parent-a'], 'order' => ['media-parent-b', 'media-own'], 'mode' => 'append',
				],
			]);
			$shop->set_object($media);
			$this->assertSame(['media-parent-b', 'media-own'], $read('red-small')['R']['ArticleDetail']['images']);
			$this->assertSame(['media-parent-a', 'media-parent-b'], $read('parent')['R']['ArticleDetail']['images']);

			$D['C'] = $C;
			$D['SESSION']['UserId'] = 'user';
			$D['MODULE']['D']['fremeo/shop'] = ['Active' => 1, 'INFO' => ['Type' => 'module', 'ModulDir' => dirname(__DIR__), 'DataDir' => $tmp]];
			$D['MODULE']['D']['fremeo/core'] = ['Active' => 1, 'INFO' => ['Type' => 'core', 'ModulDir' => dirname(__DIR__) . '/../core', 'DataDir' => $tmp]];
			$C->set('Template', new Template($C, $D));
			$smarty = new \Smarty();
			$smarty->addTemplateDir(__DIR__ . '/../../core/system/template');
			$smarty->setCompileDir($tmp . '/compiled');
			$smarty->registerPlugin(\Smarty::PLUGIN_MODIFIER, 'strstr', 'strstr');
			$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED;
			$policy = new \Smarty_Security($smarty);
			$policy->php_functions = ['md5', 'json_decode', 'json_encode', 'isset', 'count', 'explode', 'strpos', 'trim', 'str_replace', 'in_array', 'date', 'implode'];
			$policy->php_modifiers = ['strstr', 'in_array'];
			$policy->secure_dir = [dirname(__DIR__) . '/system/template', dirname(__DIR__) . '/../core/system/template'];
			$smarty->enableSecurity($policy);
			(new LanguageVariable($C, $D))->configure($smarty);
			$smarty->assign('D', $D);
			$template = 'extends:' . __DIR__ . '/../system/template/frontend__article.details.tpl|' . __DIR__ . '/../../core/system/template/include/input.tpl';
			$html = $smarty->fetch($template);
			$this->assertStringContainsString('Alter Variantentitel', $html);
			$this->assertStringContainsString('variant-sku', $html);
			$this->assertStringContainsString('file/father-b_500x500', $html);
			$this->assertStringContainsString('UVP: 30,00', $html);
			$this->assertMatchesRegularExpression('/Aktionspreis: <\/span>.*?<span id="articleCurrentPrice">10,00<\/span>/s', $html);
			$this->assertStringContainsString('name="' . $C['Security']->registerSecurityD('D[BasketQuantity]') . '"', $html);
			$this->assertStringContainsString('value="addArticleToBasket"', $html);
			$unavailable = $D;
			$unavailable['R']['ArticleDetail']['order']['available'] = false;
			$smarty->assign('D', $unavailable);
			$this->assertStringContainsString('value="addMemo"', $smarty->fetch($template));
			$smarty->assign('D', $D);
			$this->assertMatchesRegularExpression('/<form[^>]*action="\?R\[Page\]=account__memo.*?name="R\[ArticleId\]" value="red-small".*?<\/form>/s', $html);
			$parentView = $D;
			$parentView['R'] = $parent['R'];
			$parentView['_ID'] = 'parent';
			$parentView['ARTICLE'] = $parent['ARTICLE'];
			$smarty->assign('D', $parentView);
			$this->assertStringNotContainsString('value="addMemo"', $smarty->fetch($template));
			$smarty->assign('D', $D);
			$this->assertMatchesRegularExpression('/class="d-flex align-items-center flex-wrap gap-2".*?type="number".*?value="addArticleToBasket"/s', $html);
			$this->assertStringContainsString('data-variant-value="Grün"', $html);
			$this->assertStringContainsString('grid-auto-rows:1fr', $html);
			$this->assertStringContainsString('width:64px;height:64px', $html);
			$this->assertStringContainsString('<p>Beschreibung</p>', $html);
			$this->assertStringContainsString('<noscript>', $html);
			$smarty->assign('D', $parent);
			$parentHtml = $smarty->fetch($template);
			$this->assertMatchesRegularExpression('/ab <span id="articleCurrentPrice">10,00<\/span>/', $parentHtml);

			$tier['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Price']['ITEM']['D']['tier']['PROPERTY']['D'] = [
				'Type' => ['Value' => 'regular'], 'Amount' => ['Value' => '8'], 'MinQuantity' => ['Value' => '10'],
			];
			$shop->set_object($tier);
			$_SESSION['OrderId'] = 'order';
			$_SESSION['BASKET']['ORDER']['D']['order']['ARTICLE']['D']['red-small']['Stock'] = 9;
			$tierView = $read('red-small');
			$this->assertSame('8,00', $tierView['R']['ArticleDetail']['price']['current']);
			$this->assertSame(9.0, $tierView['R']['ArticleDetail']['inBasket']);
			$tierView['C'] = $C;
			$tierView['MODULE'] = $D['MODULE'];
			$smarty->assign('D', $tierView);
			$tierHtml = $smarty->fetch($template);
			$this->assertStringContainsString('Staffelpreise', $tierHtml);
			$this->assertStringContainsString('10 Stück: 8,00 €', $tierHtml);
			$this->assertStringContainsString('"inBasket":9', $tierHtml);

			$legacy = [
				'ARTICLE' => ['D' => [
					'old' => ['Active' => 1, 'ParentId' => '', 'ATTRIBUTE' => ['D' => [
						'Title' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Alter Titel']]]],
						'Sku' => ['Value' => 'old-sku'],
						'Image' => ['Value' => '["old-image"]'],
					]]],
				]],
			];
			$shop->set_object($legacy);
			$old = $read('old')['R']['ArticleDetail'];
			$this->assertSame('Alter Titel', $old['title']);
			$this->assertSame('old-sku', $old['sku']);
			$this->assertSame(['old-image'], $old['images']);
			$this->assertNull($old['price']);
			$this->assertTrue($old['canMemo']);
			$this->assertSame('Alter Titel', $read('', ['ArticleId' => 'old'])['R']['ArticleDetail']['title']);

			$colors = ['ARTICLE' => ['D' => [
				'color-parent' => ['Active' => 1, 'ParentId' => '', 'ATTRIBUTE' => ['D' => [
					'VarianteGroup' => ['ITEM' => ['D' => [0 => ['PROPERTY' => ['D' => ['VarianteGroup' => ['Value' => 'Color']]]]]]],
				]]],
				'white' => ['Active' => 1, 'ParentId' => 'color-parent'],
				'black' => ['Active' => 1, 'ParentId' => 'color-parent'],
			]]];
			foreach (['white' => 'weiß', 'black' => 'schwarz'] as $id => $color) {
				$colors['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Color']['ITEM']['D'][0]['PROPERTY']['D']['Color']['LANGUAGE']['D']['DE']['Value'] = $color;
				$colors['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value'] = 'link-' . $id;
				$colors['LINK']['D']['link-' . $id] = ['Active' => 1, 'FromURL' => $id];
			}
			$colors['ARTICLE']['D']['white']['ATTRIBUTE']['D']['Color']['LANGUAGE']['D']['DE']['Value'] = 'alter Wert';
			$shop->set_object($colors);
			$colorDetail = $read('white')['R']['ArticleDetail'];
			$this->assertSame(['weiß', 'schwarz'], array_keys($colorDetail['groups']['Color']['values']));
			$this->assertSame(['weiß'], $colorDetail['selected']);
			$this->assertSame([['weiß'], ['schwarz']], array_column($colorDetail['variants'], 'values'));
		} finally {
			$_SESSION = $session;
			if (isset($C)) unset($C['fremeo/shop']['CData'], $C['fremeo/core']['CData']);
			unset($smarty, $D, $parent, $C, $shop, $core);
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}
}
