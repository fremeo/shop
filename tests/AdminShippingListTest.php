<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use fremeo\core\LanguageVariable;
use fremeo\core\Security;
use fremeo\core\Template;
use phploader\CData;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class AdminShippingListTest extends TestCase {
	private string $tmp;
	private Container $C;

	protected function setUp(): void {
		$this->tmp = sys_get_temp_dir() . '/shop_shipping_' . bin2hex(random_bytes(6));
		$this->C = new Container();
		$this->C->set('Filesystem', new Filesystem());
		$db = new CData(['DB' => ['FILENAME' => $this->tmp . '/data.db', 'FILENAME_C' => $this->tmp . '/data.db.cache']]);
		$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		$this->C->set('CData', $db, 'fremeo/shop');
		$data = [
			'SHIPPING' => ['D' => [
				'dhl' => ['Active' => 1, 'TrackingUrl' => 'https://example.test/?id={trackingId}&x=1',
					'LANGUAGE' => ['D' => ['DE' => ['Title' => 'DHL <Test>', 'Description' => 'Paket & Versand'], 'EN' => ['Title' => 'Parcel']]],
					'ATTRIBUTE' => ['D' => [
						'legacy' => ['Active' => 0],
						'cost' => ['ITEM' => ['D' => ['first' => ['PROPERTY' => ['D' => [
							'amount' => ['Value' => '4.90'],
							'label' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Paket <klein>'], 'EN' => ['Value' => 'Small parcel']]]],
						]]]]]],
					]]],
				'inactive' => ['Active' => 0],
			]],
			'ATTRIBUTE' => ['D' => [
				'cost' => ['Active' => 1, 'Section' => 'SHIPPING', 'ItemMin' => 1, 'ItemMax' => 3,
					'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Versandkosten']]],
					'PROPERTY' => ['D' => [
						'amount' => ['FieldType' => 'number', 'Active' => 1],
						'label' => ['FieldType' => 'text', 'I18n' => 1],
						'mode' => ['FieldType' => 'select', 'Enum' => '["standard|Standard","express|Express"]'],
						'ignored' => ['FieldType' => 'text', 'Active' => 0],
					]]],
				'disabled' => ['Active' => 0, 'Section' => 'SHIPPING'],
				'article' => ['Active' => 1, 'Section' => 'ARTICLE'],
				'unsorted' => ['Active' => 1],
				'legacy' => ['Active' => 0, 'Section' => 'PAYMENT'],
			]],
			'SETTING' => ['D' => ['Language' => ['Value' => '{"DE":{"Active":1},"EN":{"Active":1}}']]],
		];
		$db->set_object($data);
	}

	protected function tearDown(): void {
		unset($this->C['fremeo/core'], $this->C['fremeo/shop']['CData'], $this->C['Smarty'], $this->C['Template']);
		unset($this->C);
		gc_collect_cycles();
		(new Filesystem())->remove($this->tmp);
	}

	private function load(array &$R): array {
		$C = $this->C;
		$D = [];
		$D['R'] = &$R;
		$F = [];
		include __DIR__ . '/../system/admin__shipping.list.php';
		$this->assertSame([], $F);
		return $D;
	}

	private function save(array $data, string $role = 'allowed'): void {
		$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/fixtures/method-request.php')
			. ' ' . escapeshellarg($this->tmp . '/data.db') . ' '
			. escapeshellarg(base64_encode(json_encode($data, JSON_THROW_ON_ERROR))) . ' ' . escapeshellarg($role);
		exec($command, $output, $exit);
		$this->assertSame(0, $exit, implode("\n", $output));
		$this->assertSame([], $output);
	}

	public function testLoadsAllShippingAndPreparesUnsavedNewId(): void {
		$R = [];
		$D = $this->load($R);
		$this->assertCount(2, $D['SHIPPING']['D']);
		$this->assertSame('0', (string)$D['SHIPPING']['D']['inactive']['Active']);
		$this->assertSame('Parcel', $D['SHIPPING']['D']['dhl']['LANGUAGE']['D']['EN']['Title']);
		$this->assertArrayHasKey('legacy', $D['SHIPPING']['D']['dhl']['ATTRIBUTE']['D']);
		$R = ['ACTION' => 'new'];
		$D = $this->load($R);
		$this->assertMatchesRegularExpression('/^[0-9]{1,10}$/D', $R['Id']);
		$this->assertSame(1, $D['SHIPPING']['D'][$R['Id']]['Active']);
		$R = [];
		$this->assertCount(2, $this->load($R)['SHIPPING']['D']);
	}

	public function testCreatePartialEditAssignRemoveAndDelete(): void {
		$this->save(['SHIPPING' => ['D' => ['123' => ['Active' => 1,
			'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Neu']]],
			'ATTRIBUTE' => ['D' => ['cost' => ['Active' => 1]]],
		]]]]);
		$this->save(['SHIPPING' => ['D' => ['dhl' => ['Active' => 0, 'ATTRIBUTE' => ['D' => ['cost' => ['Active' => 1]]]]]]]);
		$R = [];
		$D = $this->load($R);
		$this->assertSame('Neu', $D['SHIPPING']['D'][123]['LANGUAGE']['D']['DE']['Title']);
		$this->assertSame('0', (string)$D['SHIPPING']['D']['dhl']['Active']);
		$this->assertSame('DHL <Test>', $D['SHIPPING']['D']['dhl']['LANGUAGE']['D']['DE']['Title']);
		$this->assertSame('Parcel', $D['SHIPPING']['D']['dhl']['LANGUAGE']['D']['EN']['Title']);
		$this->assertSame('https://example.test/?id={trackingId}&x=1', $D['SHIPPING']['D']['dhl']['TrackingUrl']);
		$this->assertCount(2, $D['SHIPPING']['D']['dhl']['ATTRIBUTE']['D']);
		$this->assertSame('4.90', $D['SHIPPING']['D']['dhl']['ATTRIBUTE']['D']['cost']['ITEM']['D']['first']['PROPERTY']['D']['amount']['Value']);
		$this->save(['SHIPPING' => ['D' => ['dhl' => ['ATTRIBUTE' => ['D' => ['cost' => '__DELETE__']]]]]]);
		$D = $this->load($R);
		$this->assertArrayNotHasKey('cost', $D['SHIPPING']['D']['dhl']['ATTRIBUTE']['D']);
		$this->assertArrayHasKey('cost', $D['ATTRIBUTE']['D']);
		$this->save(['SHIPPING' => ['D' => ['dhl' => '__DELETE__']]]);
		$D = $this->load($R);
		$this->assertArrayNotHasKey('dhl', $D['SHIPPING']['D']);
		$this->assertArrayHasKey('inactive', $D['SHIPPING']['D']);
	}

	public function testCorePermissionsPreventWriting(): void {
		$this->save(['SHIPPING' => ['D' => ['dhl' => '__DELETE__']]], 'denied');
		$R = [];
		$this->assertArrayHasKey('dhl', $this->load($R)['SHIPPING']['D']);
		$this->C->set('Setting', new class {
			public function get(string $module, string $key): ?string { return null; }
		});
		$modules = [
			'fremeo/core' => ['Active' => 1, 'INFO' => ['Type' => 'core', 'ModulDir' => realpath(__DIR__ . '/../../core')]],
			'fremeo/shop' => ['Active' => 1, 'INFO' => ['Type' => 'module', 'ModulDir' => dirname(__DIR__)]],
		];
		$D = [];
		$chain = array_map('realpath', (new Template($this->C, $D))->getExtends($modules, 'fremeo/shop', 'admin__shipping.list')['php']);
		$core = array_search(realpath(__DIR__ . '/../../core/system/index.php'), $chain, true);
		$page = array_search(realpath(__DIR__ . '/../system/admin__shipping.list.php'), $chain, true);
		$this->assertNotFalse($core);
		$this->assertNotFalse($page);
		$this->assertLessThan($page, $core);
	}

	public function testPropertyValuesPreserveMissingFieldsAndDeleteItems(): void {
		$this->save(['SHIPPING' => ['D' => ['dhl' => ['ATTRIBUTE' => ['D' => ['cost' => [
			'ITEM' => ['D' => [
				'first' => ['PROPERTY' => ['D' => ['amount' => ['Value' => '6.50']]]],
				'123' => ['PROPERTY' => ['D' => ['amount' => ['Value' => '9'], 'label' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Express']]]]]]],
			]],
		]]]]]]]);
		$R = [];
		$D = $this->load($R);
		$items = $D['SHIPPING']['D']['dhl']['ATTRIBUTE']['D']['cost']['ITEM']['D'];
		$this->assertSame('6.50', $items['first']['PROPERTY']['D']['amount']['Value']);
		$this->assertSame('Small parcel', $items['first']['PROPERTY']['D']['label']['LANGUAGE']['D']['EN']['Value']);
		$this->assertSame('Express', $items[123]['PROPERTY']['D']['label']['LANGUAGE']['D']['DE']['Value']);
		$this->save(['SHIPPING' => ['D' => ['dhl' => ['ATTRIBUTE' => ['D' => ['cost' => ['ITEM' => ['D' => ['first' => '__DELETE__']]]]]]]]]);
		$D = $this->load($R);
		$this->assertArrayNotHasKey('first', $D['SHIPPING']['D']['dhl']['ATTRIBUTE']['D']['cost']['ITEM']['D']);
		$this->assertArrayHasKey(123, $D['SHIPPING']['D']['dhl']['ATTRIBUTE']['D']['cost']['ITEM']['D']);
		$this->assertArrayHasKey('legacy', $D['SHIPPING']['D']['dhl']['ATTRIBUTE']['D']);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testTemplateRegistersPathsAndFiltersAvailableAttributes(): void {
		$security = new Security();
		$this->C->set('Security', $security);
		$core = new CData(['DB' => ['FILENAME' => $this->tmp . '/core.db', 'FILENAME_C' => $this->tmp . '/core-cache.db']]);
		$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$this->C->set('CData', $core, 'fremeo/core');
		$R = ['Id' => 'dhl'];
		$D = $this->load($R);
		$D['C'] = $this->C;
		$D['MODULE']['D'] = [
			'fremeo/core' => ['Active' => 1, 'INFO' => ['Type' => 'core', 'ModulDir' => realpath(__DIR__ . '/../../core'), 'DataDir' => $this->tmp]],
			'fremeo/shop' => ['Active' => 1, 'INFO' => ['Type' => 'module', 'ModulDir' => dirname(__DIR__), 'DataDir' => $this->tmp]],
		];
		$this->C->set('Template', new Template($this->C, $D));
		$smarty = new \Smarty();
		$smarty->error_reporting = E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED;
		$smarty->setCompileDir($this->tmp . '/compiled');
		$smarty->setCacheDir($this->tmp . '/html-cache');
		$smarty->addTemplateDir(__DIR__ . '/../../core/system/template');
		$smarty->registerPlugin(\Smarty::PLUGIN_MODIFIER, 'strstr', 'strstr');
		$policy = new \Smarty_Security($smarty);
		$policy->php_functions = ['json_encode', 'json_decode', 'isset', 'empty', 'count', 'md5', 'trim', 'strpos', 'in_array', 'str_replace', 'explode', 'date'];
		$policy->php_modifiers = ['in_array', 'strlen', 'strstr', 'array_keys', 'count', 'COUNT', 'number_format'];
		$policy->secure_dir = [dirname(__DIR__) . '/system/template', __DIR__ . '/../../core/system/template'];
		$smarty->enableSecurity($policy);
		$this->C->set('Smarty', $smarty);
		(new LanguageVariable($this->C, $D))->configure($smarty);
		$smarty->assign('D', $D);
		$template = 'extends:' . dirname(__DIR__) . '/system/template/admin__shipping.list.tpl|' . __DIR__ . '/../../core/system/template/include/input.tpl';
		$html = $smarty->fetch($template);
		$nextR = ['Id' => 'dhl'];
		$next = $this->load($nextR) + ['C' => $this->C, 'MODULE' => $D['MODULE']];
		$this->assertNotSame($R['ShippingDraftItem'], $nextR['ShippingDraftItem']);
		$this->assertNotSame('0', $nextR['ShippingDraftItem']);
		$smarty->assign('D', $next);
		$nextHtml = $smarty->fetch($template);
		$this->assertStringContainsString('data-item-id="' . $nextR['ShippingDraftItem'] . '"', $nextHtml);
		$smarty->assign('D', $D);
		$this->assertStringContainsString('DHL &lt;Test&gt;', $html);
		$this->assertStringContainsString('Paket &amp; Versand', $html);
		$this->assertStringNotContainsString('DHL <Test>', $html);
		$this->assertStringContainsString('data-method-attribute="cost"', $html);
		$this->assertStringContainsString('data-method-attribute="disabled"', $html);
		$this->assertStringContainsString('Paket &lt;klein&gt;', $html);
		$this->assertStringContainsString('Small parcel', $html);
		$this->assertStringContainsString('value="4.90"', $html);
		$this->assertStringContainsString('value="express"', $html);
		$this->assertStringContainsString('data-min="1" data-max="3"', $html);
		$this->assertStringContainsString('data-method-item-template', $html);
		foreach (['article', 'unsorted', 'legacy'] as $id) {
			$this->assertStringNotContainsString('data-method-attribute="' . $id . '"', $html);
		}
		foreach ([
			'D[SHIPPING][D][dhl][TrackingUrl]',
			'D[SHIPPING][D][dhl][LANGUAGE][D][DE][Title]',
			'D[SHIPPING][D][dhl][ATTRIBUTE][D][cost][ITEM][D][first][PROPERTY][D][amount][Value]',
			'D[SHIPPING][D][dhl][ATTRIBUTE][D][cost][ITEM][D][first][PROPERTY][D][label][LANGUAGE][D][DE][Value]',
			'D[SHIPPING][D][dhl][ATTRIBUTE][D][cost][ITEM][D][first][PROPERTY][D][label][LANGUAGE][D][EN][Value]',
			'D[SHIPPING][D][dhl][ATTRIBUTE][D][cost][ITEM][D][first]',
			'D[SHIPPING][D][dhl][ATTRIBUTE][D][cost][ITEM][D][' . $R['ShippingDraftItem'] . '][PROPERTY][D][amount][Value]',
		] as $path) {
			$this->assertContains($path, $_SESSION['Security']['Map']);
			$this->assertStringContainsString('name="SD[' . $security->getSecurityD($path) . ']"', $html);
		}
		$this->assertStringContainsString('form="shippingForm"', $html);
		$R = [];
		$D = $this->load($R) + ['C' => $this->C, 'MODULE' => $D['MODULE']];
		$smarty->assign('D', $D);
		$html = $smarty->fetch($template);
		$this->assertStringContainsString('DHL &lt;Test&gt;', $html);
		$this->assertStringContainsString('value="__DELETE__" disabled', $html);
		$this->assertContains('D[SHIPPING][D][dhl]', $_SESSION['Security']['Map']);
		$this->assertStringContainsString('R[ACTION]=new', $html);
		$R = ['ACTION' => 'new'];
		$D = $this->load($R) + ['C' => $this->C, 'MODULE' => $D['MODULE']];
		$smarty->assign('D', $D);
		$html = $smarty->fetch($template);
		$this->assertStringContainsString('data-new="1"', $html);
		$this->assertContains('D[SHIPPING][D][' . $R['Id'] . '][Active]', $_SESSION['Security']['Map']);
	}
}
