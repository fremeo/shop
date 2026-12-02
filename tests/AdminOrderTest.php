<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use fremeo\core\LanguageVariable;
use fremeo\core\Security;
use fremeo\core\Template;
use phploader\CData;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class AdminOrderTest extends TestCase {
	private string $tmp;
	private Container $C;
	private array $session;

	protected function setUp(): void {
		$this->session = $_SESSION ?? [];
		$this->tmp = sys_get_temp_dir() . '/shop_order_admin_' . bin2hex(random_bytes(6));
		$this->C = new Container();
		$this->C->set('Filesystem', new Filesystem());
		$this->C->set('Security', new Security());
		$db = new CData(['DB' => ['FILENAME' => $this->tmp . '/data.db', 'FILENAME_C' => $this->tmp . '/data.db.cache']]);
		$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		$this->C->set('CData', $db, 'fremeo/shop');
		$data['ACCOUNT']['D']['a'] = ['Active' => 1, 'Name' => 'Firma <A>'];
		$data['ACCOUNT']['D']['a']['ORDER']['D']['one'] = [
			'Active' => 1, 'Number' => 'ORDER-1', 'DateTime' => 100, 'FName' => 'Test', 'Street' => 'Rechnungsweg',
			'ARTICLE' => ['D' => ['item' => ['Number' => 'SKU-1', 'Title' => 'Artikel <eins>', 'Stock' => 3, 'Price' => 10]]],
			'DELIVERY' => ['D' => [0 => ['ShippingId' => 'ship', 'Street' => 'Lieferweg']]],
		];
		$data['ACCOUNT']['D']['b']['ORDER']['D']['one'] = ['Number' => 'ORDER-2', 'DateTime' => 200];
		$data['SHIPPING']['D']['ship'] = ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Paketdienst <Test>']]]];
		$data['PAYMENT']['D']['pay'] = ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Vorkasse']]]];
		$db->set_object($data);
	}

	protected function tearDown(): void {
		$_SESSION = $this->session;
		unset($this->C['Template'], $this->C['fremeo/core'], $this->C['fremeo/shop']['CData']);
		unset($this->C);
		gc_collect_cycles();
		(new Filesystem())->remove($this->tmp);
	}

	private function load(string $page, array $R = []): array {
		$C = $this->C;
		$D = [];
		$D['R'] = &$R;
		$F = [];
		include __DIR__ . '/../system/' . $page . '.php';
		$this->assertSame([], $F);
		return $D;
	}

	private function save(array $order, string $action = 'save', string $role = 'allowed', string $id = 'one'): void {
		$data = ['ACCOUNT' => ['D' => ['a' => ['ORDER' => ['D' => ['one' => $order]]]]]];
		$request = ['ACTION' => $action, 'AccountId' => 'a', 'Id' => $id];
		$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/fixtures/method-request.php')
			. ' ' . escapeshellarg($this->tmp . '/data.db')
			. ' ' . escapeshellarg(base64_encode(json_encode($data, JSON_THROW_ON_ERROR)))
			. ' ' . escapeshellarg($role) . ' admin__order.edit '
			. escapeshellarg(base64_encode(json_encode($request, JSON_THROW_ON_ERROR)));
		exec($command . ' 2>&1', $output, $exit);
		$this->assertSame(0, $exit, implode("\n", $output));
		$this->assertSame([], $output);
	}

	public function testListsAllAccountsAndLoadsExactOrder(): void {
		$data = $this->load('admin__order.list');
		$this->assertSame(['b', 'a'], array_column($data['R']['OrderAdmin']['Rows'], 'AccountId'));
		$this->assertSame(30.0, $data['R']['OrderAdmin']['Rows'][1]['Total']);
		$data = $this->load('admin__order.edit', ['AccountId' => 'a', 'Id' => 'one']);
		$this->assertFalse($data['R']['OrderAdmin']['Error']);
		$this->assertArrayNotHasKey('b', $data['ACCOUNT']['D']);
		$this->assertSame('ORDER-1', $data['ACCOUNT']['D']['a']['ORDER']['D']['one']['Number']);
		$this->assertTrue($this->load('admin__order.edit', ['AccountId' => 'a', 'Id' => 'missing'])['R']['OrderAdmin']['Error']);
		$this->assertTrue($this->load('admin__order.edit')['R']['OrderAdmin']['Error']);
	}

	public function testTracksPartialDeliveriesWithoutChangingOrderedQuantities(): void {
		$this->save(['DELIVERY' => ['D' => [0 => ['TrackingNumber' => 'TRACK<&>', 'ARTICLE' => ['D' => ['item' => ['Stock' => 1]]]]]]]);
		$this->save(['DELIVERY' => ['D' => [0 => ['Street' => 'Neuer Lieferweg']]]], 'addDelivery');
		$data = $this->load('admin__order.edit', ['AccountId' => 'a', 'Id' => 'one']);
		$order = $data['ACCOUNT']['D']['a']['ORDER']['D']['one'];
		$this->assertCount(2, $order['DELIVERY']['D']);
		$deliveryId = array_key_last($order['DELIVERY']['D']);
		$this->assertMatchesRegularExpression('/^[0-9]+$/', (string)$deliveryId);
		$this->assertSame('Neuer Lieferweg', $order['DELIVERY']['D'][$deliveryId]['Street']);
		$this->assertArrayNotHasKey('TrackingNumber', $order['DELIVERY']['D'][$deliveryId]);
		$this->assertArrayNotHasKey('ARTICLE', $order['DELIVERY']['D'][$deliveryId]);
		$this->save(['DELIVERY' => ['D' => [$deliveryId => ['TrackingNumber' => 'TRACK-2', 'ARTICLE' => ['D' => ['item' => ['Stock' => 2]]]]]]]);
		$order = $this->load('admin__order.edit', ['AccountId' => 'a', 'Id' => 'one'])['ACCOUNT']['D']['a']['ORDER']['D']['one'];
		$this->assertSame(3, (int)$order['ARTICLE']['D']['item']['Stock']);
		$this->assertSame(10, (int)$order['ARTICLE']['D']['item']['Price']);
		$this->assertSame(1, (int)$order['DELIVERY']['D'][0]['ARTICLE']['D']['item']['Stock']);
		$this->assertSame(2, (int)$order['DELIVERY']['D'][$deliveryId]['ARTICLE']['D']['item']['Stock']);
		$this->assertSame('TRACK<&>', $order['DELIVERY']['D'][0]['TrackingNumber']);
		$this->save(['Number' => 'Changed'], 'save', 'denied');
		$this->save(['Number' => 'Changed'], 'save', 'allowed', 'missing');
		$this->assertSame('ORDER-1', $this->load('admin__order.edit', ['AccountId' => 'a', 'Id' => 'one'])['ACCOUNT']['D']['a']['ORDER']['D']['one']['Number']);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testTemplatesRegisterFullDeliveryPaths(): void {
		$core = new CData(['DB' => ['FILENAME' => $this->tmp . '/core.db', 'FILENAME_C' => $this->tmp . '/core-cache']]);
		$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$this->C->set('CData', $core, 'fremeo/core');
		foreach (['admin__order.list', 'admin__order.edit'] as $page) {
			$D = $this->load($page, ['AccountId' => 'a', 'Id' => 'one']);
			$D['C'] = $this->C;
			foreach (['shop', 'core'] as $module) $D['MODULE']['D']['fremeo/' . $module] = ['Active' => 1, 'INFO' => [
				'Type' => $module === 'core' ? 'core' : 'module', 'ModulDir' => dirname(__DIR__) . '/../' . $module, 'DataDir' => $this->tmp,
			]];
			$this->C->set('Template', new Template($this->C, $D));
			$smarty = new \Smarty();
			$smarty->setTemplateDir(__DIR__ . '/../../core/system/template');
			$smarty->setCompileDir($this->tmp . '/compiled');
			$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED;
			$smarty->registerPlugin(\Smarty::PLUGIN_MODIFIER, 'strstr', 'strstr');
			$policy = new \Smarty_Security($smarty);
			$policy->php_functions = ['date', 'number_format', 'md5', 'isset', 'count', 'in_array', 'trim', 'strpos', 'str_replace', 'explode', 'json_decode', 'json_encode'];
			$policy->php_modifiers = ['strstr', 'in_array', 'count'];
			$policy->secure_dir = [dirname(__DIR__) . '/system/template', __DIR__ . '/../../core/system/template'];
			$smarty->enableSecurity($policy);
			(new LanguageVariable($this->C, $D))->configure($smarty);
			$smarty->assign('D', $D);
			$html = $smarty->fetch('extends:' . dirname(__DIR__) . '/system/template/' . $page . '.tpl|' . __DIR__ . '/../../core/system/template/include/input.tpl');
			$this->assertStringContainsString('ORDER-1', $html);
			$this->assertStringNotContainsString('table-light', $html);
			if ($page === 'admin__order.edit') {
				$this->assertStringContainsString('Artikel &lt;eins&gt;', $html);
				$this->assertStringContainsString('Paketdienst &lt;Test&gt;', $html);
				$this->assertContains('D[ACCOUNT][D][a][ORDER][D][one][DELIVERY][D][0][TrackingNumber]', $_SESSION['Security']['Map']);
				$this->assertContains('D[ACCOUNT][D][a][ORDER][D][one][DELIVERY][D][0][ARTICLE][D][item][Stock]', $_SESSION['Security']['Map']);
			} else {
				$this->assertStringContainsString('R[AccountId]=b', $html);
			}
		}
	}
}
