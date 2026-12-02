<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use fremeo\core\LanguageVariable;
use fremeo\core\Security;
use fremeo\core\Template;
use phploader\CData;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class AccountUserTest extends TestCase {
	private string $tmp;
	private Container $C;
	private array $session;
	private ?string $method;

	protected function setUp(): void {
		$this->session = $_SESSION ?? [];
		$this->method = $_SERVER['REQUEST_METHOD'] ?? null;
		$this->tmp = sys_get_temp_dir() . '/shop_account_users_' . bin2hex(random_bytes(6));
		$this->C = new Container();
		$this->C->set('Filesystem', new Filesystem());
		$this->C->set('Security', new Security());
		$shop = new CData(['DB' => ['FILENAME' => $this->tmp . '/shop.db', 'FILENAME_C' => $this->tmp . '/shop-cache.db']]);
		$shop->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$shop->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		$core = new CData(['DB' => ['FILENAME' => $this->tmp . '/core.db', 'FILENAME_C' => $this->tmp . '/core-cache.db']]);
		$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$core->registerPattern(require __DIR__ . '/../../core/system/default/default.pattern.php');
		$this->C->set('CData', $shop, 'fremeo/shop');
		$this->C->set('CData', $core, 'fremeo/core');
		$data['ACCOUNT']['D']['company'] = ['Active' => 1, 'UserId' => 'owner', 'Name' => 'Company',
			'USER' => ['D' => ['owner' => ['Active' => 1], 'member' => ['Active' => 1], 'disabled' => ['Active' => 0]]]];
		$data['ACCOUNT']['D']['other'] = ['Active' => 1, 'UserId' => 'other-owner',
			'USER' => ['D' => ['owner' => ['Active' => 1], 'member' => ['Active' => 1], 'other-owner' => ['Active' => 1], 'foreign' => ['Active' => 1]]]];
		$shop->set_object($data);
		$users = [];
		foreach (['owner', 'member', 'disabled', 'other-owner', 'foreign', 'unrelated'] as $id) {
			$users['USER']['D'][$id] = ['Active' => 1, 'Name' => $id === 'member' ? '<Mitglied>' : $id,
				'Mail' => $id . '@example.invalid', 'Password' => 'secret-' . $id];
		}
		$core->set_object($users);
		$_SESSION = ['UserId' => 'owner', 'MemoUserId' => 'owner', 'MemoAccountId' => 'company', 'AccountId' => 'other'];
	}

	protected function tearDown(): void {
		$_SESSION = $this->session;
		if ($this->method === null) unset($_SERVER['REQUEST_METHOD']); else $_SERVER['REQUEST_METHOD'] = $this->method;
		unset($this->C['Template'], $this->C['fremeo/shop']['CData'], $this->C['fremeo/core']['CData'], $this->C);
		gc_collect_cycles();
		(new Filesystem())->remove($this->tmp);
	}

	private function page(array $R = [], string $method = 'GET', array $input = []): array {
		$_SERVER['REQUEST_METHOD'] = $method;
		$C = $this->C;
		$D = $input;
		$D['SESSION'] = $_SESSION;
		$D['R'] = &$R;
		$F = ['SETTING' => []];
		include __DIR__ . '/../system/account__user.php';
		$this->assertSame(['SETTING' => []], $F);
		return $D;
	}

	public function testSelectedAccountFiltersUsersAndRemovesSecrets(): void {
		$data = $this->page();
		$this->assertTrue($data['R']['AccountUsers']['Owner']);
		$this->assertSame('company', $data['R']['AccountUsers']['AccountId']);
		$this->assertEqualsCanonicalizing(['member', 'disabled'], array_keys($data['USER']['D']));
		$this->assertArrayNotHasKey('Password', $data['USER']['D']['member']);
		$this->assertArrayNotHasKey('other', $data['ACCOUNT']['D']);
		$_SESSION['MemoAccountId'] = 'other';
		$data = $this->page();
		$this->assertFalse($data['R']['AccountUsers']['Owner']);
		$this->assertEqualsCanonicalizing(['owner', 'member', 'foreign'], array_keys($data['USER']['D']));
		$this->assertArrayNotHasKey('other-owner', $data['USER']['D']);
	}

	public function testOnlyOwnerCanDeactivateAnExistingOtherMember(): void {
		$action = ['ACTION' => 'deactivateAccountUser', 'AccountId' => 'company', 'UserId' => 'member'];
		$data = $this->page($action, 'GET');
		$this->assertSame('account_user_error_action', $data['R']['AccountUsers']['Error']);
		$data = $this->page($action, 'POST', ['ACCOUNT' => ['D' => ['other' => ['Active' => 0]]]]);
		$this->assertSame('', $data['R']['AccountUsers']['Error']);
		$this->assertSame(0, (int)$data['ACCOUNT']['D']['company']['USER']['D']['member']['Active']);
		$filter = ['ACCOUNT' => ['USER' => []]];
		$stored = [];
		$this->C['fremeo/shop']['CData']->get_object($stored, $filter);
		$this->assertSame(1, (int)$stored['ACCOUNT']['D']['other']['USER']['D']['member']['Active']);
		$this->assertSame(1, (int)$stored['ACCOUNT']['D']['other']['Active']);
		$filter = ['USER' => ['W' => [['ID' => 'member']]]];
		$core = [];
		$this->C['fremeo/core']['CData']->get_object($core, $filter);
		$this->assertSame(1, (int)$core['USER']['D']['member']['Active']);
		foreach (['owner', 'foreign', 'missing', 'disabled'] as $target) {
			$data = $this->page(['ACTION' => 'deactivateAccountUser', 'AccountId' => 'company', 'UserId' => $target], 'POST');
			$this->assertSame('account_user_error_action', $data['R']['AccountUsers']['Error']);
		}
		$data = $this->page(['ACTION' => 'deactivateAccountUser', 'AccountId' => 'other', 'UserId' => 'owner'], 'POST');
		$this->assertSame('account_user_error_action', $data['R']['AccountUsers']['Error']);
		$_SESSION['MemoAccountId'] = 'other';
		$data = $this->page(['ACTION' => 'deactivateAccountUser', 'AccountId' => 'other', 'UserId' => 'member'], 'POST');
		$this->assertSame('account_user_error_action', $data['R']['AccountUsers']['Error']);
		$this->assertSame(1, (int)$data['ACCOUNT']['D']['other']['USER']['D']['member']['Active']);
	}

	public function testNoAccessWithoutActiveMembership(): void {
		$change['ACCOUNT']['D']['company']['USER']['D']['owner']['Active'] = 0;
		$this->C['fremeo/shop']['CData']->set_object($change);
		$_SESSION['MemoAccountId'] = 'company';
		$data = $this->page(['ACTION' => 'deactivateAccountUser', 'AccountId' => 'company', 'UserId' => 'member'], 'POST');
		$this->assertSame('account_user_error_action', $data['R']['AccountUsers']['Error']);
		$this->assertSame('other', $data['R']['AccountUsers']['AccountId']);
		unset($_SESSION['UserId']);
		$data = $this->page();
		$this->assertSame('account_user_error_account', $data['R']['AccountUsers']['Error']);
		$this->assertArrayNotHasKey('USER', $data);
	}

	public function testUserRouteRetainsLoginGuardAndAccountContext(): void {
		$this->C->set('Setting', new class {
			public function get(string $module, string $key): string { return 'basic'; }
		});
		$modules = [];
		$vendor = str_replace('\\', '/', dirname(__DIR__, 3));
		foreach (glob("$vendor/*/*", GLOB_ONLYDIR) as $dir) {
			if (!is_file("$dir/composer.json")) continue;
			$meta = json_decode(file_get_contents("$dir/composer.json"), true, 512, JSON_THROW_ON_ERROR);
			$modules[$meta['name']] = ['Active' => 1, 'INFO' => ['Type' => $meta['type'] ?? 'library', 'ModulDir' => $dir]];
		}
		$data = ['MODULE' => ['D' => $modules]];
		$chain = (new Template($this->C, $data))->getExtends($modules, 'fremeo/shop', 'account__user')['php'];
		$core = $modules['fremeo/core']['INFO']['ModulDir'] . '/system/frontend__account.php';
		$page = $modules['fremeo/shop']['INFO']['ModulDir'] . '/system/account__user.php';
		$this->assertContains($core, $chain);
		$this->assertContains($page, $chain);
		$this->assertLessThan(array_search($page, $chain, true), array_search($core, $chain, true));
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testOwnerAndMemberTemplate(): void {
		foreach (['company', 'other'] as $accountId) {
			$_SESSION['MemoAccountId'] = $accountId;
			$data = $this->page();
			$data['C'] = $this->C;
			foreach (['shop', 'core'] as $module) $data['MODULE']['D']['fremeo/' . $module] = ['Active' => 1, 'INFO' => [
				'Type' => $module === 'core' ? 'core' : 'module', 'ModulDir' => dirname(__DIR__) . '/../' . $module, 'DataDir' => $this->tmp,
			]];
			$this->C->set('Template', new Template($this->C, $data));
			$smarty = new \Smarty();
			$smarty->setTemplateDir(__DIR__ . '/../../core/system/template');
			$smarty->setCompileDir($this->tmp . '/compiled');
			$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED;
			$smarty->registerPlugin(\Smarty::PLUGIN_MODIFIER, 'strstr', 'strstr');
			$policy = new \Smarty_Security($smarty);
			$policy->php_functions = ['max', 'round', 'hrtime', 'rtrim', 'dirname', 'mail', 'base64_encode', 'mb_convert_encoding', 'hash', 'header', 'json_decode', 'json_encode', 'serialize', 'COUNT', 'file_get_contents', 'substr', 'array_key_exists', 'array_merge_recursive', 'array_diff_key', 'str_pad', 'strtotime', 'date', 'ceil', 'array_keys', 'current', 'count', 'strlen', 'strtolower', 'number_format', 'md5', 'in_array', 'is_array', 'time', 'nl2br', 'print_r', 'array_key_first', 'strpos', 'strrpos', 'str_replace', 'isset', 'empty', 'sizeof', 'trim', 'explode', 'implode'];
			$policy->php_modifiers = ['in_array', 'strlen', 'strstr', 'array_keys', 'count', 'COUNT', 'number_format'];
			$policy->secure_dir = [dirname(__DIR__) . '/system/template', __DIR__ . '/../../core/system/template'];
			$smarty->enableSecurity($policy);
			(new LanguageVariable($this->C, $data))->configure($smarty);
			$smarty->assign('D', $data);
			$html = $smarty->fetch('extends:' . dirname(__DIR__) . '/system/template/account__user.tpl|' . __DIR__ . '/../../core/system/template/include/input.tpl');
			$this->assertStringContainsString('&lt;Mitglied&gt;', $html);
			$this->assertStringNotContainsString('secret-', $html);
			if ($accountId === 'company') {
				$this->assertStringNotContainsString('owner@example.invalid', $html);
				$this->assertStringNotContainsString('foreign@example.invalid', $html);
				$this->assertStringContainsString('value="member"', $html);
				$this->assertStringNotContainsString('value="disabled"', $html);
				$this->assertStringContainsString('fa-user-slash', $html);
			} else {
				$this->assertStringNotContainsString('other-owner@example.invalid', $html);
				$this->assertStringNotContainsString('fa-user-slash', $html);
			}
		}
	}
}
