<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use fremeo\core\LanguageVariable;
use fremeo\core\Security;
use fremeo\core\Template;
use phploader\CData;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class FrontendCheckoutTest extends TestCase {
	private string $tmp;
	private Container $C;
	private array $session;
	private ?string $method;
	private $status;

	protected function setUp(): void {
		$this->tmp = sys_get_temp_dir() . '/shop_checkout_' . bin2hex(random_bytes(6));
		$this->session = $_SESSION ?? [];
		$this->method = $_SERVER['REQUEST_METHOD'] ?? null;
		$this->status = http_response_code();
		$this->C = new Container();
		$this->C->set('Filesystem', new Filesystem());
		$this->C->set('Security', new Security());
		$core = new CData(['DB' => ['FILENAME' => $this->tmp . '/core.db', 'FILENAME_C' => $this->tmp . '/core-cache']]);
		$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$core->registerPattern(require __DIR__ . '/../../core/system/default/default.pattern.php');
		$this->C->set('CData', $core, 'fremeo/core');
		$users['USER']['D']['alice'] = ['Active' => 1, 'Mail' => 'alice@example.invalid', 'Password' => password_hash('existing-test-password', PASSWORD_DEFAULT)];
		$core->set_object($users);
		$db = new CData(['DB' => ['FILENAME' => $this->tmp . '/data.db', 'FILENAME_C' => $this->tmp . '/data.db.cache']]);
		$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		$this->C->set('CData', $db, 'fremeo/shop');
		$data['ACCOUNT']['D']['company'] = ['Active' => 1, 'Name' => 'Company', 'UserId' => 'alice', 'USER' => ['D' => ['alice' => ['Active' => 1]]]];
		$data['ACCOUNT']['D']['other'] = ['Active' => 1, 'Name' => 'Other', 'UserId' => 'bob', 'USER' => ['D' => ['bob' => ['Active' => 1]]]];
		$data['ACCOUNT']['D']['other']['ORDER']['D']['foreign'] = ['Active' => 1, 'Number' => 'Foreign'];
		$data['ARTICLE']['D']['item'] = ['Active' => 1, 'ParentId' => ''];
		$data['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Price']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'Type' => ['Value' => 'regular'], 'Amount' => ['Value' => '10'],
		];
		$data['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Inventory']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'Type' => ['Value' => 'internal'], 'Stock' => ['Value' => '10'],
		];
		$data['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Title']['ITEM']['D'][0]['PROPERTY']['D']['Title']['LANGUAGE']['D']['DE']['Value'] = 'Test & Artikel';
		$data['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'][0]['PROPERTY']['D'] = ['Type' => ['Value' => 'Sku'], 'Value' => ['Value' => 'SKU-1']];
		$data['ARTICLE']['D']['item']['ATTRIBUTE']['D']['PackageDimensions']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'Length' => ['Value' => 10], 'LengthUnit' => ['Value' => 'mm'], 'Width' => ['Value' => 10], 'WidthUnit' => ['Value' => 'mm'], 'Height' => ['Value' => 10], 'HeightUnit' => ['Value' => 'mm'],
		];
		$data['ARTICLE']['D']['item']['ATTRIBUTE']['D']['PackageWeight']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'Value' => ['Value' => 10], 'Unit' => ['Value' => 'g'],
		];
		$data['SHIPPING']['D']['ship'] = ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Paketdienst']]]];
		foreach (['small' => 6.99, 'large' => 9.99] as $id => $price) {
			$data['SHIPPING']['D']['ship']['ATTRIBUTE']['D']['ShippingMethode']['ITEM']['D'][$id]['PROPERTY']['D'] = [
				'Name' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => $id]]]], 'BasisPrice' => ['Value' => $price],
				'MaxWeight' => ['Value' => 1000], 'MaxLength' => ['Value' => 100],
				'MaxWidth' => ['Value' => 100], 'MaxHeight' => ['Value' => 100],
			];
		}
		$data['PAYMENT']['D']['pay'] = ['Active' => 1, 'Sort' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Vorkasse']]]];
		$data['PAYMENT']['D']['pay']['ATTRIBUTE']['D']['OrderLimit']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'MinCart' => ['Value' => 20], 'MaxCart' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 20]]]],
		];
		$data['PAYMENT']['D']['disabled'] = ['Active' => 0];
		$db->set_object($data);
		$_SESSION = ['UserId' => 'alice', 'MemoUserId' => 'alice', 'MemoAccountId' => 'company', 'AccountId' => 'other', 'OrderId' => 'order'];
		$_SESSION['BASKET']['ORDER']['D']['order'] = [
			'FName' => 'Alice', 'LName' => 'Test', 'Street' => 'Teststrasse', 'HNumber' => '7', 'Postcode' => '12345',
			'City' => 'Berlin', 'CountryId' => 'DE', 'Mail' => 'alice@example.invalid',
			'ARTICLE' => ['D' => ['item' => ['Stock' => 2]]], 'DELIVERY' => ['D' => [0 => ['CountryId' => 'DE']]],
		];
	}

	protected function tearDown(): void {
		$_SESSION = $this->session;
		if ($this->method === null) unset($_SERVER['REQUEST_METHOD']); else $_SERVER['REQUEST_METHOD'] = $this->method;
		if ($this->status !== false) http_response_code($this->status);
		if (isset($this->C['fremeo/core']['CData'])) unset($this->C['fremeo/core']['CData']);
		unset($this->C['fremeo/shop']['CData']);
		unset($this->C);
		gc_collect_cycles();
		(new Filesystem())->remove($this->tmp);
	}

	private function page(string $page, array $R = [], array $D = [], string $method = 'GET'): array {
		$_SERVER['REQUEST_METHOD'] = $method;
		$C = $this->C;
		$R['Page'] = $page;
		$D['SESSION'] = $_SESSION;
		$D['R'] = &$R;
		$F = [];
		include __DIR__ . '/../system/frontend__frontend.php';
		include __DIR__ . '/../system/' . $page . '.php';
		$this->assertSame([], $F);
		return $D;
	}

	private function review(): array {
		return $this->page('frontend__checkout_step3', ['ACTION' => 'checkoutMethods', 'ShippingKey' => '["ship","small"]', 'PaymentId' => 'pay'], [], 'POST');
	}

	private function finish(array $R = [], array $D = []): array {
		return $this->request('frontend__checkout_thankyou',
			array_replace(['ACTION' => 'goCheckout', 'OrderId' => 'order', 'AccountId' => 'company'], $R),
			array_replace(['CheckoutTerms' => 1, 'CheckoutRevocation' => 1, 'CheckoutPrivacy' => 1], $D));
	}

	private function request(string $page, array $R, array $D = []): array {
		$input = ['SESSION' => $_SESSION, 'Page' => $page, 'R' => $R, 'D' => $D];
		$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/fixtures/checkout-request.php')
			. ' ' . escapeshellarg($this->tmp . '/data.db') . ' ' . escapeshellarg(base64_encode(json_encode($input, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION)));
		exec($command . ' 2>&1', $output, $code);
		$this->assertSame(0, $code, implode("\n", $output));
		$result = json_decode(implode("\n", $output), true, 512, JSON_THROW_ON_ERROR);
		$_SESSION = $result['SESSION'];
		return $result;
	}

	private function render(string $page, array $D): string {
		$D['C'] = $this->C;
		foreach (['shop', 'core'] as $module) $D['MODULE']['D']['fremeo/' . $module] = ['Active' => 1, 'INFO' => [
			'Type' => $module === 'core' ? 'core' : 'module', 'ModulDir' => dirname(__DIR__) . '/../' . $module, 'DataDir' => $this->tmp,
		]];
		$this->C->set('Template', new Template($this->C, $D));
		$smarty = new \Smarty();
		$smarty->registerPlugin(\Smarty::PLUGIN_MODIFIER, 'strstr', 'strstr');
		$smarty->addTemplateDir(__DIR__ . '/../../core/system/template');
		$smarty->setCompileDir($this->tmp . '/compiled');
		$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED;
		(new LanguageVariable($this->C, $D))->configure($smarty);
		$smarty->assign('D', $D);
		$template = __DIR__ . '/../system/template/' . $page . '.tpl';
		if (in_array($page, ['frontend__basket', 'frontend__checkout_step1', 'account__address'], true)) $template = 'extends:' . $template . '|' . __DIR__ . '/../../core/system/template/include/input.tpl';
		return $smarty->fetch($template);
	}

	public function testOrderOverviewImagesAndReorderUseBasketRules(): void {
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Image']['ITEM']['D'][0]['PROPERTY']['D']['FileId']['Value'] = '["order-image"]';
		$seed['ARTICLE']['D']['unavailable'] = ['Active' => 1, 'ParentId' => ''];
		$seed['ACCOUNT']['D']['company']['ORDER']['D']['previous'] = [
			'Active' => 1, 'Number' => 'Previous', 'DateTime' => '1700000000', 'ARTICLE' => ['D' => [
				'item' => ['Title' => 'Test & Artikel', 'Stock' => 3, 'Price' => 10],
				'unavailable' => ['Title' => 'Nicht verfuegbar', 'Stock' => 1, 'Price' => 2],
				'shipping' => ['Title' => 'Versand', 'Stock' => 1, 'Price' => 5],
			]],
		];
		$seed['ACCOUNT']['D']['other']['ORDER']['D']['foreign']['ARTICLE']['D']['item'] = ['Stock' => 1, 'Price' => 10];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$data = $this->page('account__order');
		$html = $this->render('account__order', $data);
		$this->assertStringContainsString('order-image_100x100', $html);
		$this->assertStringContainsString('alt="Test &amp; Artikel"', $html);
		$details = $this->page('account__order.details', ['OrderId' => 'previous']);
		$this->assertSame('order-image', $details['R']['OrderImages']['item']);
		$this->assertStringContainsString('Erneut kaufen', $html);
		$this->assertStringNotContainsString('value="foreign"', $html);
		$this->assertStringNotContainsString('Unbezahlt', $html);
		$this->page('account__order', ['ACTION' => 'reorder', 'OrderId' => 'previous']);
		$this->assertSame(2, $_SESSION['BASKET']['ORDER']['D']['order']['ARTICLE']['D']['item']['Stock']);
		$this->page('account__order', ['ACTION' => 'reorder', 'OrderId' => 'foreign'], [], 'POST');
		$this->assertSame(2, $_SESSION['BASKET']['ORDER']['D']['order']['ARTICLE']['D']['item']['Stock']);
		$dom = new \DOMDocument();
		@$dom->loadHTML($html);
		$xpath = new \DOMXPath($dom);
		$form = $xpath->query('//form[input[@name="R[OrderId]" and @value="previous"]]')->item(0);
		$this->assertNotNull($form);
		$fields = [];
		foreach ($xpath->query('.//input|.//button', $form) as $field) {
			$fields[] = rawurlencode($field->getAttribute('name')) . '=' . rawurlencode($field->getAttribute('value'));
		}
		parse_str(implode('&', $fields), $post);
		$request = array_replace_recursive(['R' => ['Page' => 'account__order', 'ModuleId' => 'fremeo/shop']], $post);
		$this->assertSame('fremeo/shop', $request['R']['ModuleId']);
		$data = $this->page($request['R']['Page'], $request['R'], [], 'POST');
		$this->assertStringContainsString('Verfügbare Artikel wurden in den Warenkorb gelegt.', $this->render('account__order', $data));
		$this->assertSame(5.0, $_SESSION['BASKET']['ORDER']['D']['order']['ARTICLE']['D']['item']['Stock']);
		$this->assertArrayNotHasKey('unavailable', $_SESSION['BASKET']['ORDER']['D']['order']['ARTICLE']['D']);
		$this->assertArrayNotHasKey('shipping', $_SESSION['BASKET']['ORDER']['D']['order']['ARTICLE']['D']);
		$this->page('account__order', ['ACTION' => 'reorder', 'OrderId' => 'previous'], [], 'POST');
		$this->assertSame(8.0, $_SESSION['BASKET']['ORDER']['D']['order']['ARTICLE']['D']['item']['Stock']);
		$data = $this->page('account__order', ['ACTION' => 'reorder', 'OrderId' => 'previous'], [], 'POST');
		$this->assertSame(8.0, $_SESSION['BASKET']['ORDER']['D']['order']['ARTICLE']['D']['item']['Stock']);
		$this->assertStringContainsString('Es konnten keine Artikel in den Warenkorb gelegt werden.', $this->render('account__order', $data));
	}

	public function testReorderCreatesBasketForVariantAndUsesParentImage(): void {
		$seed['ARTICLE']['D']['item']['ProductTypeId'] = 'type';
		$seed['PRODUCT_TYPE']['D']['type']['ATTRIBUTE']['D']['Image']['PROPERTY']['D']['FileId']['EnumState'] = 'append';
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Image']['ITEM']['D'][0]['PROPERTY']['D']['FileId']['Value'] = '["parent-image"]';
		$seed['ARTICLE']['D']['variant'] = ['Active' => 1, 'ParentId' => 'item'];
		$seed['ACCOUNT']['D']['company']['ORDER']['D']['previous'] = [
			'Active' => 1, 'ARTICLE' => ['D' => [
				'variant' => ['Title' => 'Variante', 'Stock' => 2, 'Price' => 10],
				'item' => ['Title' => 'Hauptartikel', 'Stock' => 1, 'Price' => 10],
			]],
		];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		unset($_SESSION['OrderId'], $_SESSION['BASKET']);
		$data = $this->page('account__order');
		$this->assertSame('parent-image', $data['R']['OrderImages']['variant']);
		$this->page('account__order', ['ACTION' => 'reorder', 'OrderId' => 'previous'], [], 'POST');
		$orderId = $_SESSION['OrderId'];
		$this->assertSame(2.0, $_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']['variant']['Stock']);
		$this->assertArrayNotHasKey('item', $_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D']);
	}

	public function testOrderDetailsShowSeparateDeliveriesAndHistoricalPayment(): void {
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Image']['ITEM']['D'][0]['PROPERTY']['D']['FileId']['Value'] = '["package-image"]';
		$seed['ACCOUNT']['D']['company']['ORDER']['D']['previous'] = [
			'Active' => 1, 'Number' => 'ORDER-TEST', 'PaymentId' => 'pay', 'Street' => 'Rechnungsweg',
			'ARTICLE' => ['D' => [
				'item' => ['Title' => 'Historischer Artikel', 'Number' => 'SKU-1', 'Stock' => 3, 'Price' => 7],
				'shipping' => ['Title' => 'Versandkosten', 'Stock' => 1, 'Price' => 5],
			]],
			'DELIVERY' => ['D' => [
				'first' => ['Street' => 'Lieferweg eins', 'ShippingId' => 'ship', 'TrackingNumber' => 'TRACK-1',
					'ARTICLE' => ['D' => ['item' => ['Stock' => 1]]]],
				'second' => ['Street' => 'Lieferweg zwei', 'ShippingId' => 'ship', 'TrackingNumber' => 'TRACK-2',
					'ARTICLE' => ['D' => ['item' => ['Stock' => 2]]]],
			]],
		];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$data = $this->page('account__order.details', ['OrderId' => 'previous']);
		$html = $this->render('account__order.details', $data);
		$this->assertLessThan(strpos($html, 'Rechnungsadresse'), strpos($html, 'Zahlungsdetails'));
		$this->assertLessThan(strpos($html, 'Lieferadresse'), strpos($html, 'Rechnungsadresse'));
		$this->assertStringContainsString('26,00 €', $html);
		$this->assertStringContainsString('Vorkasse', $html);
		$this->assertStringContainsString('Rechnungsweg', $html);
		$this->assertStringContainsString('Lieferweg eins', $html);
		$this->assertStringContainsString('Lieferweg zwei', $html);
		$this->assertStringNotContainsString('Fortschritt', $html);
		$dom = new \DOMDocument();
		@$dom->loadHTML('<?xml encoding="UTF-8">' . $html);
		$xpath = new \DOMXPath($dom);
		foreach (['Zahlungsdetails', 'Rechnungsadresse'] as $heading) {
			$section = $xpath->query('//section[h2[normalize-space(.)="' . $heading . '"]]')->item(0);
			$this->assertNotNull($section);
			$this->assertStringContainsString('border rounded', $section->getAttribute('class'));
		}
		$billing = $xpath->query('//section[h2[normalize-space(.)="Rechnungsadresse"]]/div')->item(0);
		$this->assertNotNull($billing);
		$this->assertStringNotContainsString('border', $billing->getAttribute('class'));
		$deliveries = $xpath->query('//section[contains(concat(" ", normalize-space(@class), " "), " order-delivery ")]');
		$this->assertCount(2, $deliveries);
		foreach ($deliveries as $delivery) {
			$this->assertStringContainsString('border rounded', $delivery->getAttribute('class'));
			$address = $xpath->query('.//h3[normalize-space(.)="Lieferadresse"]/following-sibling::div[1]', $delivery)->item(0);
			$this->assertNotNull($address);
			$this->assertStringNotContainsString('border', $address->getAttribute('class'));
		}
		$first = $dom->saveHTML($deliveries->item(0));
		$second = $dom->saveHTML($deliveries->item(1));
		$this->assertStringContainsString('TRACK-1', $first);
		$this->assertStringNotContainsString('TRACK-2', $first);
		$this->assertStringContainsString('TRACK-2', $second);
		$this->assertStringContainsString('Lieferweg eins', $first);
		$this->assertStringNotContainsString('Lieferweg zwei', $first);
		$this->assertStringContainsString('Lieferweg zwei', $second);
		$this->assertStringNotContainsString('Lieferweg eins', $second);
		$this->assertLessThan(strpos($first, 'Lieferadresse'), strpos($first, 'TRACK-1'));
		$this->assertSame(0, $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " col-lg-5 ")]//*[contains(text(), "Lieferadresse")]')->length);
		$this->assertStringContainsString('Historischer Artikel', $first);
		$this->assertStringContainsString('package-image_100x100', $first);
		$this->assertMatchesRegularExpression('/1<\/span>/', $first);
		$this->assertMatchesRegularExpression('/2<\/span>/', $second);
		$this->assertStringNotContainsString('Versandkosten', $first . $second);
	}

	public function testTierPriceAndUnitAreSavedWithOrder(): void {
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Price']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'Unit' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'm']]]], 'Amount' => ['Value' => '10'],
		];
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Price']['ITEM']['D']['tier']['PROPERTY']['D'] = [
			'Type' => ['Value' => 'regular'], 'Amount' => ['Value' => '2'],
			'MinQuantity' => ['Value' => '10'], 'Unit' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'm']]]],
		];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$_SESSION['BASKET']['ORDER']['D']['order']['ARTICLE']['D']['item']['Stock'] = 10;
		$basket = $this->page('frontend__basket');
		$this->assertSame('2,00', $basket['R']['BasketItems']['item']['price']['current']);
		$this->assertSame('m', $basket['R']['BasketItems']['item']['rules']['unit']);
		$this->assertSame(20.0, $basket['R']['BasketSum']);
		$this->page('frontend__basket', ['ACTION' => 'updateBasketArticle', 'ArticleId' => 'item'], ['BasketQuantity' => 9], 'POST');
		$basket = $this->page('frontend__basket');
		$this->assertSame('10,00', $basket['R']['BasketItems']['item']['price']['current']);
		$this->assertSame(90.0, $basket['R']['BasketSum']);
		$this->page('frontend__basket', ['ACTION' => 'addArticleToBasket', 'ArticleId' => 'item'], ['BasketQuantity' => 1], 'POST');
		$data = $this->review();
		$this->assertSame('', $data['R']['Checkout']['Error']);
		$this->assertSame(2.0, $data['R']['Checkout']['Items']['item']['Price']);
		$this->assertSame('m', $data['R']['Checkout']['Items']['item']['Unit']);
		$this->assertSame(20.0, $data['R']['Checkout']['Subtotal']);
		$this->assertSame(303, $this->finish()['Status']);
		$order = $this->page('account__order')['ACCOUNT']['D']['company']['ORDER']['D']['order'];
		$this->assertSame('m', $order['ARTICLE']['D']['item']['Unit']);
		$this->assertSame(2.0, (float)$order['ARTICLE']['D']['item']['Price']);
	}

	public function testConflictingPriceUnitsBlockCheckout(): void {
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Price']['ITEM']['D']['tier']['PROPERTY']['D'] = [
			'Type' => ['Value' => 'regular'], 'Amount' => ['Value' => '2'],
			'MinQuantity' => ['Value' => '10'], 'Unit' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'm']]]],
		];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$basket = $this->page('frontend__basket');
		$this->assertTrue($basket['R']['BasketItems']['item']['rules']['unitConflict']);
		$this->assertNull($basket['R']['BasketItems']['item']['price']);
		$this->assertNull($basket['R']['BasketSum']);
		$this->assertSame('checkout_article_error', $this->page('frontend__checkout_step2')['R']['Checkout']['Error']);
	}

	public function testVariantQuantitiesDoNotShareTiers(): void {
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Price']['ITEM']['D']['tier']['PROPERTY']['D'] = [
			'Type' => ['Value' => 'regular'], 'Amount' => ['Value' => '2'], 'MinQuantity' => ['Value' => '10'],
		];
		$seed['ARTICLE']['D']['first'] = ['Active' => 1, 'ParentId' => 'item'];
		$seed['ARTICLE']['D']['second'] = ['Active' => 1, 'ParentId' => 'item'];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$_SESSION['BASKET']['ORDER']['D']['order']['ARTICLE']['D'] = [
			'first' => ['Stock' => 5], 'second' => ['Stock' => 5],
		];
		$basket = $this->page('frontend__basket');
		$this->assertSame('10,00', $basket['R']['BasketItems']['first']['price']['current']);
		$this->assertSame('10,00', $basket['R']['BasketItems']['second']['price']['current']);
		$this->assertSame(100.0, $basket['R']['BasketSum']);
		$this->page('frontend__basket', ['ACTION' => 'addArticleToBasket', 'ArticleId' => 'first'], ['BasketQuantity' => 5], 'POST');
		$basket = $this->page('frontend__basket');
		$this->assertSame('2,00', $basket['R']['BasketItems']['first']['price']['current']);
		$this->assertSame('10,00', $basket['R']['BasketItems']['second']['price']['current']);
		$this->assertSame(70.0, $basket['R']['BasketSum']);
	}

	public function testMethodsSelectionAndTemplates(): void {
		$data = $this->page('frontend__checkout_step2');
		$this->assertSame('', $data['R']['Checkout']['Error']);
		$this->assertCount(2, $data['R']['Checkout']['Shipping']);
		$this->assertCount(1, $data['R']['Checkout']['Payment']);
		$this->assertSame(20.0, $data['R']['Checkout']['Subtotal']);
		$html = $this->render('frontend__checkout_step2', $data);
		$this->assertStringContainsString('Paketdienst', $html);
		$this->assertStringContainsString('6,99', $html);
		$this->assertStringNotContainsString('bg-light', $html);
		$data = $this->review();
		$this->assertSame('', $data['R']['Checkout']['Error']);
		$this->assertSame(26.99, $data['R']['Checkout']['Total']);
		$this->assertSame('company', $data['R']['Checkout']['AccountId']);
		$this->assertSame('Teststrasse', $data['R']['Checkout']['Delivery']['Street']);
		$html = $this->render('frontend__checkout_step3', $data);
		$this->assertStringContainsString('Test &amp; Artikel', $html);
		$this->assertStringContainsString('SKU-1', $html);
		$this->assertStringContainsString('26,99', $html);
		$this->assertStringContainsString('Zahlungspflichtig bestellen', $html);
		foreach (['CheckoutTerms', 'CheckoutRevocation', 'CheckoutPrivacy'] as $field) $this->assertStringContainsString(
			'name="' . $this->C['Security']->registerSecurityD('D[' . $field . ']') . '"', $html);
		$this->assertSame('["ship","small"]', $_SESSION['BASKET']['ShippingKey']);
		$data = $this->page('frontend__checkout_step2');
		$this->assertSame('pay', $data['R']['Checkout']['PaymentId']);
	}

	public function testFinishPersistsSnapshotsAndScopedOrders(): void {
		$this->review();
		$result = $this->finish();
		$this->assertSame(303, $result['Status']);
		$this->assertArrayNotHasKey('BASKET', $_SESSION);
		$this->assertArrayNotHasKey('OrderId', $_SESSION);
		$this->assertSame(['OrderId' => 'order', 'AccountId' => 'company'], $_SESSION['CheckoutCompleted']);
		$data = $this->page('account__order');
		$this->assertSame(26.99, $data['R']['OrderTotals']['order']);
		$this->assertArrayNotHasKey('other', $data['ACCOUNT']['D']);
		$order = $data['ACCOUNT']['D']['company']['ORDER']['D']['order'];
		$this->assertSame('SKU-1', $order['ARTICLE']['D']['item']['Number']);
		$this->assertSame('Test & Artikel', $order['ARTICLE']['D']['item']['Title']);
		$this->assertSame(10.0, (float)$order['ARTICLE']['D']['item']['Price']);
		$shippingLines = array_diff_key($order['ARTICLE']['D'], ['item' => []]);
		$this->assertCount(1, $shippingLines);
		$shipping = reset($shippingLines);
		$this->assertSame(6.99, (float)$shipping['Price']);
		$this->assertSame(1.0, (float)$shipping['Stock']);
		$this->assertSame('Teststrasse', $order['DELIVERY']['D'][0]['Street']);
		$this->assertSame('ship', $order['DELIVERY']['D'][0]['ShippingId']);
		$this->assertStringContainsString('26,99', $this->render('account__order', $data));
		$data = $this->page('account__order.details', ['OrderId' => 'order']);
		$html = $this->render('account__order.details', $data);
		$this->assertStringContainsString('Vorkasse', $html);
		$this->assertStringContainsString('Teststrasse', $html);
		$this->assertStringContainsString('26,99', $html);
		$this->assertStringContainsString('Dieser Lieferung sind keine Artikel zugeordnet.', $html);
		$data = $this->page('account__order.details', ['OrderId' => 'foreign']);
		$this->assertSame('missing', $data['R']['OrderError']);
		$data = $this->page('frontend__checkout_thankyou');
		$this->assertTrue($data['R']['CheckoutComplete']);
		$html = $this->render('frontend__checkout_thankyou', $data);
		$this->assertStringContainsString('wurde gespeichert', $html);
		$this->assertStringNotContainsString('E-Mail', $html);
	}

	public function testInvalidSelectionRulesAndStaleReview(): void {
		$data = $this->page('frontend__checkout_step3', ['ACTION' => 'checkoutMethods', 'ShippingKey' => 'bad', 'PaymentId' => 'pay'], [], 'POST');
		$this->assertSame('checkout_method_error', $data['R']['Checkout']['Error']);
		$this->assertArrayNotHasKey('ShippingKey', $_SESSION['BASKET']);
		$this->review();
		$result = $this->finish([], ['CheckoutTerms' => 0]);
		$this->assertSame('checkout_consent_error', $result['R']['Checkout']['Error']);
		$this->assertArrayHasKey('BASKET', $_SESSION);
		$result = $this->finish(['AccountId' => 'other']);
		$this->assertSame('checkout_context_error', $result['R']['Checkout']['Error']);
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Price']['ITEM']['D'][0]['PROPERTY']['D']['Amount']['Value'] = 9;
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$result = $this->finish();
		$this->assertNotSame('', $result['R']['Checkout']['Error']);
		$this->assertArrayHasKey('BASKET', $_SESSION);
		$data = $this->page('frontend__checkout_step2');
		$this->assertCount(0, $data['R']['Checkout']['Payment']);
		$_SESSION['BASKET']['ORDER']['D']['order']['ARTICLE']['D']['item']['Stock'] = 100;
		$data = $this->page('frontend__checkout_step2');
		$this->assertSame('checkout_article_error', $data['R']['Checkout']['Error']);
	}

	public function testDisabledMembershipAndDuplicateDoNotSave(): void {
		$this->review();
		$seed['ACCOUNT']['D']['company']['ORDER']['D']['order'] = ['Active' => 1, 'Number' => 'Existing'];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$result = $this->finish();
		$this->assertSame('checkout_duplicate_error', $result['R']['Checkout']['Error']);
		$this->assertArrayHasKey('BASKET', $_SESSION);
		$seed = [];
		$seed['ACCOUNT']['D']['company']['USER']['D']['alice']['Active'] = 0;
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$data = $this->page('account__order');
		$this->assertSame('account', $data['R']['OrderError']);
		$this->assertArrayNotHasKey('ACCOUNT', $data);
		$data = $this->page('frontend__checkout_step2');
		$this->assertSame('checkout_account_error', $data['R']['Checkout']['Error']);
		$result = $this->finish();
		$this->assertNotSame('', $result['R']['Checkout']['Error']);
		$this->assertArrayHasKey('BASKET', $_SESSION);
	}

	public function testDeliveryToggleAndHistoricalTotals(): void {
		$_SESSION['BASKET']['ORDER']['D']['order']['DELIVERY']['D'][0]['Street'] = 'Andere Strasse';
		$this->assertSame('Teststrasse', $this->review()['R']['Checkout']['Delivery']['Street']);
		$_SESSION['BASKET']['ORDER']['D']['order']['DifferentShipping'] = 1;
		$this->assertSame('Andere Strasse', $this->review()['R']['Checkout']['Delivery']['Street']);
		$this->finish();
		$seed['ACCOUNT']['D']['company']['ORDER']['D']['second'] = [
			'Active' => 1, 'DateTime' => '20250102030405', 'ARTICLE' => ['D' => ['old' => ['Title' => 'Alt', 'Price' => 3, 'Stock' => 2]]],
		];
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Price']['ITEM']['D'][0]['PROPERTY']['D']['Amount']['Value'] = 99;
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$data = $this->page('account__order');
		$this->assertSame(6.0, $data['R']['OrderTotals']['second']);
		$this->assertSame(26.99, $data['R']['OrderTotals']['order']);
		$this->assertSame('Andere Strasse', $data['ACCOUNT']['D']['company']['ORDER']['D']['order']['DELIVERY']['D'][0]['Street']);
		$html = $this->render('account__order', $data);
		$this->assertStringContainsString('02.01.2025', $html);
		$this->assertStringContainsString('6,00', $html);
	}

	public function testMethodChangesAndAccountSwitchInvalidateReview(): void {
		$this->review();
		$seed['SHIPPING']['D']['ship']['ATTRIBUTE']['D']['ShippingMethode']['ITEM']['D']['small']['PROPERTY']['D']['BasisPrice']['Value'] = 7;
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$this->assertSame('checkout_context_error', $this->finish()['R']['Checkout']['Error']);
		$this->review();
		$seed = [];
		$seed['ACCOUNT']['D']['other']['USER']['D']['alice']['Active'] = 1;
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$_SESSION['MemoAccountId'] = 'other';
		$this->assertSame('checkout_context_error', $this->finish()['R']['Checkout']['Error']);
		$_SESSION['MemoAccountId'] = 'company';
		$seed = [];
		$seed['SHIPPING']['D']['ship']['Active'] = 0;
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$this->assertNotSame('', $this->finish()['R']['Checkout']['Error']);
		$this->assertArrayHasKey('BASKET', $_SESSION);
		$data = $this->page('frontend__checkout_step2');
		$this->assertSame([], $data['R']['Checkout']['Shipping']);
	}

	public function testVariantInheritanceAndParentNotOrderable(): void {
		$seed['ARTICLE']['D']['variant'] = ['Active' => 1, 'ParentId' => 'item'];
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['VarianteGroup']['ITEM']['D'][0]['PROPERTY']['D']['VarianteGroup']['Value'] = 'Color';
		$seed['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['Color']['ITEM']['D'][0]['PROPERTY']['D']['Color']['LANGUAGE']['D']['DE']['Value'] = 'Blau';
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$this->assertSame('checkout_article_error', $this->page('frontend__checkout_step2')['R']['Checkout']['Error']);
		$_SESSION['BASKET']['ORDER']['D']['order']['ARTICLE']['D'] = ['variant' => ['Stock' => 2]];
		$data = $this->review();
		$this->assertSame('', $data['R']['Checkout']['Error']);
		$this->assertSame('Test & Artikel – Blau', $data['R']['Checkout']['Items']['variant']['Title']);
		$this->assertSame(26.99, $data['R']['Checkout']['Total']);
		$seed = [];
		$seed['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['Inventory']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'Type' => ['Value' => 'external'], 'Stock' => ['Value' => 100],
		];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$this->assertSame('checkout_article_error', $this->page('frontend__checkout_step2')['R']['Checkout']['Error']);
	}

	public function testPackageChangesPreventCompletion(): void {
		$this->review();
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['PackageDimensions']['ITEM']['D'][0]['PROPERTY']['D']['Length']['Value'] = 1000;
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$result = $this->finish();
		$this->assertNotSame('', $result['R']['Checkout']['Error']);
		$this->assertArrayHasKey('BASKET', $_SESSION);
		$data = $this->page('frontend__checkout_step2');
		$this->assertSame('checkout_shipping_unavailable', $data['R']['Checkout']['Error']);
		$this->assertSame([], $data['R']['Checkout']['Shipping']);
		$this->assertStringContainsString('Versandarten nicht wählbar', $this->render('frontend__checkout_step2', $data));
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testBasketDisplaysOnlyCheckedMethods(): void {
		$data = $this->page('frontend__basket');
		$this->assertSame('', $data['R']['BasketShipping']['Error']);
		$this->assertCount(2, $data['R']['BasketShipping']['Methods']);
		$html = $this->render('frontend__basket', $data);
		$this->assertStringContainsString('Passende Versandarten (ein Paket)', $html);
		$this->assertStringContainsString('Paketdienst', $html);
		$this->assertStringContainsString('6,99', $html);
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['PackageWeight']['ITEM']['D'][0]['PROPERTY']['D']['Unit']['Value'] = '1';
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$data = $this->page('frontend__basket');
		$this->assertSame([], $data['R']['BasketShipping']['Methods']);
		$html = $this->render('frontend__basket', $data);
		$this->assertStringContainsString('Versandarten nicht wählbar', $html);
		$this->assertStringNotContainsString('Paketdienst', $html);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testCheckoutSavesAndReusesAccountAddresses(): void {
		$basket = $_SESSION['BASKET']['ORDER']['D']['order'];
		$basket['DifferentShipping'] = 1;
		$basket['DELIVERY']['D'][0] = ['FName' => 'Empfang', 'LName' => 'Test', 'Street' => 'Lieferweg', 'HNumber' => '9', 'City' => 'Bonn', 'Postcode' => '54321', 'CountryId' => 'DE'];
		$request = ['ACTION' => 'checkoutAddressSave', 'AccountId' => 'company', 'OrderId' => 'order', 'BASKET' => ['ORDER' => ['D' => ['order' => $basket]]]];
		$data = $this->page('frontend__checkout_step2', $request, [], 'POST');
		$this->assertSame('', $data['R']['Checkout']['Error']);
		$this->assertSame('Lieferweg', $data['R']['Checkout']['Delivery']['Street']);
		$data = $this->page('frontend__checkout_step1');
		$account = $data['ACCOUNT']['D']['company'];
		$this->assertCount(2, $account['ADDRESS']['D']);
		$invoice = (string)$account['InvoiceAddressId'];
		$this->assertSame('Teststrasse', $account['ADDRESS']['D'][$invoice]['Street']);
		$this->assertSame(1, (int)$account['ADDRESS']['D'][$invoice]['Active']);
		$html = $this->render('frontend__checkout_step1', $data);
		$this->assertStringContainsString('checkoutSavedAddress', $html);
		$this->assertStringContainsString('Lieferweg', $html);
		$this->page('frontend__checkout_step2', $request, [], 'POST');
		$data = $this->page('frontend__checkout_step1');
		$this->assertCount(2, $data['ACCOUNT']['D']['company']['ADDRESS']['D']);
		$data = $this->page('frontend__checkout_step1', ['ACTION' => 'checkoutAddressSelect', 'AccountId' => 'company', 'AddressId' => $invoice, 'AddressKind' => 'delivery'], [], 'POST');
		$this->assertSame('Teststrasse', $_SESSION['BASKET']['ORDER']['D']['order']['DELIVERY']['D'][0]['Street']);
		$this->assertSame(1, $_SESSION['BASKET']['ORDER']['D']['order']['DifferentShipping']);
		$data = $this->page('frontend__basket');
		$this->assertTrue($data['R']['CheckoutAddresses']['CanSkip']);
		$this->assertStringContainsString('R[Page]=frontend__checkout_step2&amp;', $this->render('frontend__basket', $data));
		unset($_SESSION['BASKET']['ORDER']['D']['order']['Street']);
		$data = $this->page('frontend__checkout_step2', ['CheckoutStart' => '1']);
		$this->assertSame('Teststrasse', $data['R']['Checkout']['Billing']['Street']);
		$this->assertSame(0, $_SESSION['BASKET']['ORDER']['D']['order']['DifferentShipping']);
		$request['BASKET']['ORDER']['D']['order']['Street'] = 'Neue Strasse';
		$this->page('frontend__checkout_step2', $request, [], 'POST');
		$data = $this->page('frontend__checkout_step1');
		$account = $data['ACCOUNT']['D']['company'];
		$this->assertCount(3, $account['ADDRESS']['D']);
		$this->assertNotSame($invoice, (string)$account['InvoiceAddressId']);
		$this->assertSame('Teststrasse', $account['ADDRESS']['D'][$invoice]['Street']);
		$this->assertSame('Neue Strasse', $account['ADDRESS']['D'][$account['InvoiceAddressId']]['Street']);
	}

	public function testAddressAccountScopeAndInactiveInvoice(): void {
		$seed['ACCOUNT']['D']['other']['ADDRESS']['D']['foreign'] = ['Active' => 1, 'Street' => 'Foreign'];
		$seed['ACCOUNT']['D']['company']['ADDRESS']['D']['inactive'] = ['Active' => 0, 'Street' => 'Inactive'];
		$seed['ACCOUNT']['D']['company']['InvoiceAddressId'] = 'inactive';
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$data = $this->page('frontend__basket');
		$this->assertFalse($data['R']['CheckoutAddresses']['CanSkip']);
		$data = $this->page('frontend__checkout_step1', ['ACTION' => 'checkoutAddressSelect', 'AccountId' => 'company', 'AddressId' => 'foreign', 'AddressKind' => 'billing'], [], 'POST');
		$this->assertSame('checkout_context_error', $data['R']['CheckoutAddresses']['Error']);
		$this->assertSame('Teststrasse', $_SESSION['BASKET']['ORDER']['D']['order']['Street']);
		$data = $this->page('frontend__checkout_step2', ['ACTION' => 'checkoutAddressSave', 'AccountId' => 'other', 'OrderId' => 'order'], [], 'POST');
		$this->assertSame('checkout_context_error', $data['R']['Checkout']['Error']);
		$data = $this->page('frontend__checkout_step1');
		$this->assertCount(1, $data['ACCOUNT']['D']['company']['ADDRESS']['D']);
		$this->assertArrayNotHasKey('other', $data['ACCOUNT']['D']);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testCheckoutAddressesAreListedAndInvoiceCanBeChangedInAccount(): void {
		$basket = $_SESSION['BASKET']['ORDER']['D']['order'];
		$basket['DifferentShipping'] = 1;
		$basket['DELIVERY']['D'][0] = ['FName' => 'Empfang', 'LName' => 'Test', 'Street' => 'Lieferweg', 'HNumber' => '9', 'City' => 'Bonn', 'Postcode' => '54321', 'CountryId' => 'DE'];
		$this->page('frontend__checkout_step2', ['ACTION' => 'checkoutAddressSave', 'AccountId' => 'company', 'OrderId' => 'order',
			'BASKET' => ['ORDER' => ['D' => ['order' => $basket]]]], [], 'POST');
		$this->review();
		$this->finish();
		$data = $this->page('account__address');
		$this->assertNull($data['R']['AddressPage']['Error']);
		$this->assertSame('company', $data['R']['AddressPage']['AccountId']);
		$this->assertArrayNotHasKey('ORDER', $data['ACCOUNT']['D']['company']);
		$this->assertArrayNotHasKey('other', $data['ACCOUNT']['D']);
		$addresses = $data['ACCOUNT']['D']['company']['ADDRESS']['D'];
		$this->assertCount(2, $addresses);
		$html = $this->render('account__address', $data);
		$this->assertStringContainsString('Teststrasse', $html);
		$this->assertStringContainsString('Lieferweg', $html);
		$this->assertStringNotContainsString('D[ACCOUNT][D][other]', $html);
		$invoice = (string)$data['ACCOUNT']['D']['company']['InvoiceAddressId'];
		$otherId = (string)array_key_first(array_diff_key($addresses, [$invoice => []]));
		$data = $this->page('account__address', ['ACTION' => 'save'], ['ACCOUNT' => ['D' => ['company' => ['InvoiceAddressId' => $otherId]]]], 'POST');
		$this->assertTrue($data['R']['AddressPage']['Saved']);
		$this->assertSame($otherId, (string)$data['ACCOUNT']['D']['company']['InvoiceAddressId']);
		$data = $this->page('account__order.details', ['OrderId' => 'order']);
		$this->assertSame('Teststrasse', $data['ACCOUNT']['D']['company']['ORDER']['D']['order']['Street']);
		$_SESSION['OrderId'] = 'next-order';
		$_SESSION['BASKET']['ORDER']['D']['next-order']['ARTICLE']['D']['item']['Stock'] = 2;
		$data = $this->page('frontend__checkout_step2', ['CheckoutStart' => 1]);
		$this->assertSame('Lieferweg', $data['R']['Checkout']['Billing']['Street']);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testGuestRegistrationCreatesIdentityAndAccountOnlyAtCompletion(): void {
		unset($_SESSION['UserId']);
		$data = $this->page('frontend__checkout_step1');
		$this->assertSame('', $data['R']['CheckoutAddresses']['Error']);
		$html = $this->render('frontend__checkout_step1', $data);
		$this->assertStringNotContainsString('Bitte anmelden und einen aktiven Account', $html);
		$document = new \DOMDocument();
		$previous = libxml_use_internal_errors(true);
		$document->loadHTML('<?xml encoding="UTF-8">' . $html);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);
		$xpath = new \DOMXPath($document);
		$this->assertCount(0, $xpath->query('//form//form'));
		$this->assertCount(2, $xpath->query('//input[@type="password" and @form="checkoutAddressForm" and @required]'));
		$this->assertCount(1, $xpath->query('//form[contains(@action,"index__login")]//input[@name="R[Return][Page]" and @value="frontend__checkout_step1"]'));

		$basket = $_SESSION['BASKET']['ORDER']['D']['order'];
		$basket['Mail'] = 'new_customer@example.invalid';
		$basket['DifferentShipping'] = 1;
		$basket['DELIVERY']['D'][0] = ['FName' => 'Empfang', 'LName' => 'Test', 'Street' => 'Lieferweg', 'CountryId' => 'DE'];
		$request = ['ACTION' => 'checkoutAddressSave', 'AccountId' => '', 'OrderId' => 'order',
			'CheckoutPassword' => 'new-test-password', 'CheckoutPassword2' => 'new-test-password',
			'BASKET' => ['ORDER' => ['D' => ['order' => $basket]]]];
		$data = $this->page('frontend__checkout_step2', $request, [], 'POST');
		$this->assertSame('', $data['R']['Checkout']['Error']);
		$this->assertTrue($data['R']['CheckoutRegistration']['Ready']);
		$this->assertTrue(password_verify('new-test-password', $_SESSION['CheckoutRegistration']['PasswordHash']));
		$this->assertArrayNotHasKey('CheckoutPassword', $data['R']);
		$this->assertArrayNotHasKey('CheckoutRegistration', $data['SESSION']);
		$this->assertArrayNotHasKey('UserId', $_SESSION);
		$unchanged = [];
		$filter = ['USER' => []];
		$this->C['fremeo/core']['CData']->get_object($unchanged, $filter);
		$this->assertCount(1, $unchanged['USER']['D']);
		$filter = ['ACCOUNT' => []];
		$this->C['fremeo/shop']['CData']->get_object($unchanged, $filter);
		$this->assertCount(2, $unchanged['ACCOUNT']['D']);
		$this->assertStringNotContainsString('Bitte anmelden und einen aktiven Account', $this->render('frontend__checkout_step2', $data));

		$this->assertSame('', $this->review()['R']['Checkout']['Error']);
		$result = $this->finish(['AccountId' => ''], ['CheckoutTerms' => 0]);
		$this->assertSame('checkout_consent_error', $result['R']['Checkout']['Error']);
		$this->assertArrayNotHasKey('UserId', $_SESSION);
		$result = $this->finish(['AccountId' => '']);
		$this->assertSame(303, $result['Status']);
		$userId = (string)$_SESSION['UserId'];
		$accountId = (string)$_SESSION['MemoAccountId'];
		$this->assertSame($accountId, $_SESSION['CheckoutCompleted']['AccountId']);
		$this->assertArrayNotHasKey('CheckoutRegistration', $_SESSION);
		$this->assertArrayNotHasKey('BASKET', $_SESSION);
		$saved = [];
		$filter = ['USER' => ['GROUP' => []]];
		$this->C['fremeo/core']['CData']->get_object($saved, $filter);
		$this->assertCount(2, $saved['USER']['D']);
		$user = $saved['USER']['D'][$userId];
		$this->assertSame('new_customer@example.invalid', $user['Mail']);
		$this->assertTrue(password_verify('new-test-password', $user['Password']));
		$this->assertSame(1, (int)$user['GROUP']['D']['user']['Active']);
		$this->assertArrayNotHasKey('admin', $user['GROUP']['D']);
		$this->assertArrayNotHasKey('ACCOUNT', $user);
		$data = $this->page('account__address');
		$account = $data['ACCOUNT']['D'][$accountId];
		$this->assertCount(2, $account['ADDRESS']['D']);
		$this->assertSame('Teststrasse', $account['ADDRESS']['D'][$account['InvoiceAddressId']]['Street']);
		$data = $this->page('account__order');
		$this->assertSame(26.99, $data['R']['OrderTotals']['order']);
		$this->assertArrayNotHasKey('company', $data['ACCOUNT']['D']);
		$this->finish(['AccountId' => '']);
		$saved = [];
		$filter = ['USER' => []];
		$this->C['fremeo/core']['CData']->get_object($saved, $filter);
		$this->assertCount(2, $saved['USER']['D']);
		unset($_SESSION['UserId']);
		$result = $this->request('index__login', ['ACTION' => 'login', 'UserName' => 'new_customer@example.invalid',
			'Password' => 'new-test-password', 'Return' => ['Page' => 'frontend__checkout_step1', 'ModuleId' => 'fremeo/shop']]);
		$this->assertSame($userId, (string)$result['SESSION']['UserId']);
		$this->assertSame(26.99, $this->page('account__order')['R']['OrderTotals']['order']);
	}

	public function testGuestPasswordAndExistingEmailChecks(): void {
		unset($_SESSION['UserId']);
		$basket = $_SESSION['BASKET']['ORDER']['D']['order'];
		$basket['Mail'] = 'new@example.invalid';
		$request = ['ACTION' => 'checkoutAddressSave', 'AccountId' => '', 'OrderId' => 'order',
			'BASKET' => ['ORDER' => ['D' => ['order' => $basket]]]];
		$data = $this->page('frontend__checkout_step2', $request, [], 'POST');
		$this->assertSame('checkout_registration_password_error', $data['R']['Checkout']['Error']);
		$request['CheckoutPassword'] = 'test-password';
		$request['CheckoutPassword2'] = 'other-password';
		$data = $this->page('frontend__checkout_step2', $request, [], 'POST');
		$this->assertSame('checkout_registration_password_error', $data['R']['Checkout']['Error']);
		$this->assertArrayNotHasKey('CheckoutRegistration', $_SESSION);
		$request['CheckoutPassword'] = "null\0password";
		$request['CheckoutPassword2'] = "null\0password";
		$data = $this->page('frontend__checkout_step2', $request, [], 'POST');
		$this->assertSame('checkout_registration_password_error', $data['R']['Checkout']['Error']);
		$request['CheckoutPassword'] = 'test-password';
		$request['CheckoutPassword2'] = 'test-password';
		$request['BASKET']['ORDER']['D']['order']['Mail'] = 'ALICE@example.invalid';
		$data = $this->page('frontend__checkout_step2', $request, [], 'POST');
		$this->assertSame('checkout_registration_exists', $data['R']['Checkout']['Error']);
		$this->assertArrayNotHasKey('UserId', $_SESSION);
		$request['BASKET']['ORDER']['D']['order']['Mail'] = 'not-an-email';
		$data = $this->page('frontend__checkout_step2', $request, [], 'POST');
		$this->assertSame('checkout_registration_mail_error', $data['R']['Checkout']['Error']);
		$this->assertArrayNotHasKey('CheckoutRegistration', $_SESSION);
	}

	public function testRegistrationIsBoundToOrderAndEmailAndRecheckedAtCompletion(): void {
		unset($_SESSION['UserId']);
		$basket = $_SESSION['BASKET']['ORDER']['D']['order'];
		$basket['Mail'] = 'new@example.invalid';
		$request = ['ACTION' => 'checkoutAddressSave', 'AccountId' => '', 'OrderId' => 'order',
			'CheckoutPassword' => 'test-password', 'CheckoutPassword2' => 'test-password',
			'BASKET' => ['ORDER' => ['D' => ['order' => $basket]]]];
		$this->page('frontend__checkout_step2', $request, [], 'POST');
		$hash = $_SESSION['CheckoutRegistration']['PasswordHash'];
		unset($request['CheckoutPassword'], $request['CheckoutPassword2']);
		$this->page('frontend__checkout_step2', $request, [], 'POST');
		$this->assertSame($hash, $_SESSION['CheckoutRegistration']['PasswordHash']);
		$this->review();
		$changed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Price']['ITEM']['D'][0]['PROPERTY']['D']['Amount']['Value'] = 11;
		$this->C['fremeo/shop']['CData']->set_object($changed);
		$result = $this->finish(['AccountId' => '']);
		$this->assertNotSame('', $result['R']['Checkout']['Error']);
		$this->assertArrayNotHasKey('UserId', $_SESSION);
		$changed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Price']['ITEM']['D'][0]['PROPERTY']['D']['Amount']['Value'] = 10;
		$this->C['fremeo/shop']['CData']->set_object($changed);
		$this->review();
		$seed['USER']['D']['conflict'] = ['Active' => 0, 'Mail' => 'NEW@example.invalid'];
		$this->C['fremeo/core']['CData']->set_object($seed);
		$result = $this->finish(['AccountId' => '']);
		$this->assertSame('checkout_registration_exists', $result['R']['Checkout']['Error']);
		$this->assertArrayNotHasKey('UserId', $_SESSION);
		$seed['USER']['D']['conflict'] = '__DELETE__';
		$this->C['fremeo/core']['CData']->set_object($seed);
		$_SESSION['BASKET']['ORDER']['D']['order']['Mail'] = 'changed@example.invalid';
		$this->assertSame('checkout_context_error', $this->review()['R']['Checkout']['Error']);
		$_SESSION['OrderId'] = 'another-order';
		$data = $this->page('frontend__checkout_step1');
		$this->assertFalse($data['R']['CheckoutRegistration']['Ready']);
		$this->assertArrayNotHasKey('CheckoutRegistration', $_SESSION);
	}

	public function testGuestCannotSkipRegistrationOrPostAnotherAccount(): void {
		unset($_SESSION['UserId']);
		$this->assertSame('checkout_registration_required', $this->review()['R']['Checkout']['Error']);
		$this->assertArrayNotHasKey('CheckoutReview', $_SESSION);
		$result = $this->finish(['AccountId' => '']);
		$this->assertNotSame('', $result['R']['Checkout']['Error']);
		$this->assertArrayNotHasKey('UserId', $_SESSION);
		$data = $this->page('frontend__checkout_step2', ['ACTION' => 'checkoutAddressSave', 'AccountId' => 'company',
			'OrderId' => 'order', 'CheckoutPassword' => 'test-password', 'CheckoutPassword2' => 'test-password'], [], 'POST');
		$this->assertSame('checkout_context_error', $data['R']['Checkout']['Error']);
		$this->assertArrayNotHasKey('CheckoutRegistration', $_SESSION);
	}

	public function testExistingCustomerUsesCoreLoginAndKeepsBasket(): void {
		unset($_SESSION['UserId']);
		$result = $this->request('index__login', ['ACTION' => 'login', 'UserName' => 'alice@example.invalid',
			'Password' => 'existing-test-password', 'Return' => ['Page' => 'frontend__checkout_step1', 'ModuleId' => 'fremeo/shop']]);
		$this->assertSame('alice', $result['SESSION']['UserId']);
		$this->assertSame(2, $result['SESSION']['BASKET']['ORDER']['D']['order']['ARTICLE']['D']['item']['Stock']);
		$data = $this->page('frontend__checkout_step1');
		$this->assertFalse($data['R']['CheckoutRegistration']['Required']);
		$this->assertSame('company', $data['R']['CheckoutAddresses']['AccountId']);
	}
}
