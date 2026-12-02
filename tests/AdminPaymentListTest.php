<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use fremeo\core\LanguageVariable;
use fremeo\core\Security;
use fremeo\core\Template;
use phploader\CData;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class AdminPaymentListTest extends TestCase {
	private string $tmp;
	private Container $C;

	protected function setUp(): void {
		$this->tmp = sys_get_temp_dir() . '/shop_payment_' . bin2hex(random_bytes(6));
		$this->C = new Container();
		$this->C->set('Filesystem', new Filesystem());
		$db = new CData(['DB' => ['FILENAME' => $this->tmp . '/data.db', 'FILENAME_C' => $this->tmp . '/data.db.cache']]);
		$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		$this->C->set('CData', $db, 'fremeo/shop');
		$data = [
			'PAYMENT' => ['D' => [
				'paypal' => ['Active' => 1, 'Sort' => 2,
					'LANGUAGE' => ['D' => ['DE' => ['Title' => 'PayPal <Test>', 'Description' => 'Sicher & schnell'], 'EN' => ['Title' => 'PayPal EN']]],
					'ATTRIBUTE' => ['D' => ['fee' => ['ITEM' => ['D' => ['first' => ['PROPERTY' => ['D' => [
						'amount' => ['Value' => '1.50'],
						'label' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Gebühr <klein>'], 'EN' => ['Value' => 'Small fee']]]],
					]]]]]]]]],
				'bank' => ['Active' => 0, 'Sort' => 0],
			]],
			'SHIPPING' => ['D' => ['dhl' => ['Active' => 1]]],
			'ATTRIBUTE' => ['D' => [
				'fee' => ['Active' => 1, 'Section' => 'PAYMENT', 'ItemMin' => 1, 'ItemMax' => 3,
					'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Zahlungsgebühr']]],
					'PROPERTY' => ['D' => [
						'amount' => ['FieldType' => 'number', 'Active' => 1],
						'label' => ['FieldType' => 'text', 'I18n' => 1],
						'mode' => ['FieldType' => 'select', 'Enum' => '["fixed|Fest","percent|Prozent"]'],
						'ignored' => ['FieldType' => 'text', 'Active' => 0],
					]]],
				'disabled' => ['Active' => 0, 'Section' => 'PAYMENT'],
				'shipping' => ['Active' => 1, 'Section' => 'SHIPPING'],
				'article' => ['Active' => 1, 'Section' => 'ARTICLE'],
			]],
			'SETTING' => ['D' => ['Language' => ['Value' => '{"DE":{"Active":1},"EN":{"Active":1}}']]],
		];
		$db->set_object($data);
	}

	protected function tearDown(): void {
		unset($this->C['fremeo/core'], $this->C['fremeo/shop']['CData'], $this->C['Smarty'], $this->C['Template'], $this->C);
		gc_collect_cycles();
		(new Filesystem())->remove($this->tmp);
	}

	private function load(array &$R): array {
		$C = $this->C;
		$D = [];
		$D['R'] = &$R;
		$F = [];
		include __DIR__ . '/../system/admin__payment.list.php';
		$this->assertSame([], $F);
		return $D;
	}

	private function save(array $data, string $role = 'allowed'): void {
		$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/fixtures/method-request.php')
			. ' ' . escapeshellarg($this->tmp . '/data.db') . ' '
			. escapeshellarg(base64_encode(json_encode($data, JSON_THROW_ON_ERROR))) . ' '
			. escapeshellarg($role) . ' admin__payment.list';
		exec($command, $output, $exit);
		$this->assertSame(0, $exit, implode("\n", $output));
		$this->assertSame([], $output);
	}

	public function testLoadsAllPaymentSortedAndPreparesUnsavedDraft(): void {
		$R = [];
		$D = $this->load($R);
		$this->assertSame(['bank', 'paypal'], array_keys($D['PAYMENT']['D']));
		$this->assertSame('0', (string)$D['PAYMENT']['D']['bank']['Active']);
		$this->assertSame('Small fee', $D['PAYMENT']['D']['paypal']['ATTRIBUTE']['D']['fee']['ITEM']['D']['first']['PROPERTY']['D']['label']['LANGUAGE']['D']['EN']['Value']);
		$R = ['ACTION' => 'new'];
		$D = $this->load($R);
		$this->assertMatchesRegularExpression('/^[0-9]{1,10}$/D', $R['Id']);
		$this->assertSame(1, $D['PAYMENT']['D'][$R['Id']]['Active']);
		$id = $R['Id'];
		$draft = $R['PaymentDraftItem'];
		$R = ['ACTION' => 'new', 'DraftPayment' => $id];
		$D = $this->load($R);
		$this->assertSame($id, $R['Id']);
		$this->assertNotSame($draft, $R['PaymentDraftItem']);
		$R = ['ACTION' => 'new', 'DraftPayment' => '123'];
		$this->load($R);
		$this->assertSame('123', $R['Id']);
		$R = [];
		$this->assertCount(2, $this->load($R)['PAYMENT']['D']);
	}

	public function testCreatePartialEditAndDeletePreserveOtherData(): void {
		$this->save(['PAYMENT' => ['D' => ['123' => ['Active' => 1, 'Sort' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Neu']]]]]]]);
		$this->save(['PAYMENT' => ['D' => ['paypal' => ['Sort' => 0, 'Active' => 0]]]]);
		$R = [];
		$D = $this->load($R);
		$this->assertSame('Neu', $D['PAYMENT']['D'][123]['LANGUAGE']['D']['DE']['Title']);
		$this->assertSame('0', (string)$D['PAYMENT']['D']['paypal']['Sort']);
		$this->assertSame('0', (string)$D['PAYMENT']['D']['paypal']['Active']);
		$this->assertSame('PayPal EN', $D['PAYMENT']['D']['paypal']['LANGUAGE']['D']['EN']['Title']);
		$this->assertSame('1.50', $D['PAYMENT']['D']['paypal']['ATTRIBUTE']['D']['fee']['ITEM']['D']['first']['PROPERTY']['D']['amount']['Value']);
		$this->save(['PAYMENT' => ['D' => ['paypal' => '__DELETE__']]]);
		$D = $this->load($R);
		$this->assertArrayNotHasKey('paypal', $D['PAYMENT']['D']);
		$this->assertArrayHasKey('bank', $D['PAYMENT']['D']);
		$this->assertArrayHasKey('fee', $D['ATTRIBUTE']['D']);
		$stored = [];
		$filter = ['SHIPPING' => []];
		$this->C['fremeo/shop']['CData']->get_object($stored, $filter);
		$this->assertArrayHasKey('dhl', $stored['SHIPPING']['D']);
	}

	public function testItemUpdatesAndDeletesPreserveOtherProperties(): void {
		$data['PAYMENT']['D']['paypal']['ATTRIBUTE']['D']['fee']['ITEM']['D'] = [
			'first' => ['PROPERTY' => ['D' => ['amount' => ['Value' => '2.50']]]],
			'123' => ['PROPERTY' => ['D' => ['label' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Neu']]]]]]],
		];
		$this->save($data);
		$R = [];
		$D = $this->load($R);
		$items = $D['PAYMENT']['D']['paypal']['ATTRIBUTE']['D']['fee']['ITEM']['D'];
		$this->assertSame('2.50', $items['first']['PROPERTY']['D']['amount']['Value']);
		$this->assertSame('Small fee', $items['first']['PROPERTY']['D']['label']['LANGUAGE']['D']['EN']['Value']);
		$this->assertSame('Neu', $items[123]['PROPERTY']['D']['label']['LANGUAGE']['D']['DE']['Value']);
		$data['PAYMENT']['D']['paypal']['ATTRIBUTE']['D']['fee']['ITEM']['D'] = ['first' => '__DELETE__'];
		$this->save($data);
		$D = $this->load($R);
		$this->assertArrayNotHasKey('first', $D['PAYMENT']['D']['paypal']['ATTRIBUTE']['D']['fee']['ITEM']['D']);
		$this->assertArrayHasKey(123, $D['PAYMENT']['D']['paypal']['ATTRIBUTE']['D']['fee']['ITEM']['D']);
	}

	public function testCoreMiddlewareAndPermissions(): void {
		$this->save(['PAYMENT' => ['D' => ['paypal' => '__DELETE__']]], 'denied');
		$R = [];
		$this->assertArrayHasKey('paypal', $this->load($R)['PAYMENT']['D']);
		$this->C->set('Setting', new class {
			public function get(string $module, string $key): ?string { return null; }
		});
		$modules = [
			'fremeo/core' => ['Active' => 1, 'INFO' => ['Type' => 'core', 'ModulDir' => realpath(__DIR__ . '/../../core')]],
			'fremeo/shop' => ['Active' => 1, 'INFO' => ['Type' => 'module', 'ModulDir' => dirname(__DIR__)]],
		];
		$D = [];
		$chain = array_map('realpath', (new Template($this->C, $D))->getExtends($modules, 'fremeo/shop', 'admin__payment.list')['php']);
		$core = array_search(realpath(__DIR__ . '/../../core/system/index.php'), $chain, true);
		$page = array_search(realpath(__DIR__ . '/../system/admin__payment.list.php'), $chain, true);
		$this->assertNotFalse($core);
		$this->assertNotFalse($page);
		$this->assertLessThan($page, $core);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testTemplateUsesPaymentPathsAndAutomaticAttributes(): void {
		$security = new Security();
		$this->C->set('Security', $security);
		$core = new CData(['DB' => ['FILENAME' => $this->tmp . '/core.db', 'FILENAME_C' => $this->tmp . '/core-cache.db']]);
		$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$this->C->set('CData', $core, 'fremeo/core');
		$R = ['Id' => 'paypal'];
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
		$template = 'extends:' . dirname(__DIR__) . '/system/template/admin__payment.list.tpl|' . __DIR__ . '/../../core/system/template/include/input.tpl';
		$html = $smarty->fetch($template);
		$nextR = ['Id' => 'paypal'];
		$next = $this->load($nextR) + ['C' => $this->C, 'MODULE' => $D['MODULE']];
		$this->assertNotSame($R['PaymentDraftItem'], $nextR['PaymentDraftItem']);
		$smarty->assign('D', $next);
		$nextHtml = $smarty->fetch($template);
		$this->assertStringContainsString('data-item-id="' . $nextR['PaymentDraftItem'] . '"', $nextHtml);
		$smarty->assign('D', $D);
		$this->assertStringContainsString('PayPal &lt;Test&gt;', $html);
		$this->assertStringContainsString('Sicher &amp; schnell', $html);
		$this->assertStringContainsString('Small fee', $html);
		$this->assertStringContainsString('value="percent"', $html);
		$this->assertStringContainsString('data-method-attribute="fee"', $html);
		$this->assertStringContainsString('data-method-attribute="disabled"', $html);
		foreach (['shipping', 'article'] as $id) $this->assertStringNotContainsString('data-method-attribute="' . $id . '"', $html);
		foreach ([
			'D[PAYMENT][D][paypal][Sort]',
			'D[PAYMENT][D][paypal][LANGUAGE][D][EN][Title]',
			'D[PAYMENT][D][paypal][ATTRIBUTE][D][fee][ITEM][D][first][PROPERTY][D][amount][Value]',
			'D[PAYMENT][D][paypal][ATTRIBUTE][D][fee][ITEM][D][first][PROPERTY][D][label][LANGUAGE][D][EN][Value]',
			'D[PAYMENT][D][paypal][ATTRIBUTE][D][fee][ITEM][D][first]',
			'D[PAYMENT][D][paypal][ATTRIBUTE][D][fee][ITEM][D][' . $R['PaymentDraftItem'] . '][PROPERTY][D][amount][Value]',
		] as $path) {
			$this->assertContains($path, $_SESSION['Security']['Map']);
			$this->assertStringContainsString('name="SD[' . $security->getSecurityD($path) . ']"', $html);
		}
		$this->assertStringContainsString('data-draft-key="R[DraftPayment]"', $html);
		$this->assertStringContainsString('data-min="1" data-max="3"', $html);
		$this->assertStringContainsString('form="paymentForm"', $html);
		$this->assertStringNotContainsString('TrackingUrl', $html);
		$this->assertNotContains('D[PAYMENT][D][paypal][ATTRIBUTE][D][fee][ITEM][D][first][PROPERTY][D][ignored][Value]', $_SESSION['Security']['Map']);
		$R = [];
		$D = $this->load($R) + ['C' => $this->C, 'MODULE' => $D['MODULE']];
		$smarty->assign('D', $D);
		$html = $smarty->fetch($template);
		$this->assertStringContainsString('value="__DELETE__" disabled', $html);
		$this->assertContains('D[PAYMENT][D][paypal]', $_SESSION['Security']['Map']);
		$this->assertStringContainsString('R[ACTION]=new', $html);
		$R = ['ACTION' => 'new'];
		$D = $this->load($R) + ['C' => $this->C, 'MODULE' => $D['MODULE']];
		$smarty->assign('D', $D);
		$html = $smarty->fetch($template);
		$this->assertStringContainsString('data-new="1"', $html);
		$this->assertContains('D[PAYMENT][D][' . $R['Id'] . '][Active]', $_SESSION['Security']['Map']);
	}
}
