<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use fremeo\core\LanguageVariable;
use fremeo\core\Security;
use fremeo\core\Template;
use phploader\CData;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class AccountMemoTest extends TestCase {
	private string $tmp;
	private Container $C;
	private array $session;
	private ?string $method;

	protected function setUp(): void {
		$this->tmp = sys_get_temp_dir() . '/shop_memo_' . bin2hex(random_bytes(6));
		$this->session = $_SESSION ?? [];
		$this->method = $_SERVER['REQUEST_METHOD'] ?? null;
		$_SESSION = ['UserId' => 'alice', 'AccountId' => 'unrelated', 'MemoUserId' => 'alice', 'MemoAccountId' => 'company'];
		$this->C = new Container();
		$this->C->set('Filesystem', new Filesystem());
		$db = new CData(['DB' => ['FILENAME' => $this->tmp . '/data.db', 'FILENAME_C' => $this->tmp . '/cache.db']]);
		$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		$this->C->set('CData', $db, 'fremeo/shop');
		$data = [
			'ACCOUNT' => ['D' => [
				'company' => ['Active' => 1, 'Name' => 'Company', 'UserId' => 'owner', 'USER' => ['D' => [
					'alice' => ['Active' => 1], 'bob' => ['Active' => 1], 'owner' => ['Active' => 1], 'disabled' => ['Active' => 0],
				]]],
				'other' => ['Active' => 1, 'Name' => 'Other', 'USER' => ['D' => ['bob' => ['Active' => 1]]]],
			]],
			'ARTICLE' => ['D' => ['item' => ['Active' => 1], 'item2' => ['Active' => 1]]],
		];
		foreach (['item', 'item2'] as $id) {
			$data['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Price']['ITEM']['D'][0]['PROPERTY']['D'] = [
				'Type' => ['Value' => 'regular'], 'Amount' => ['Value' => 10],
			];
			$data['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Inventory']['ITEM']['D'][0]['PROPERTY']['D'] = [
				'Type' => ['Value' => 'internal'], 'Stock' => ['Value' => 10],
			];
		}
		$db->set_object($data);
	}

	protected function tearDown(): void {
		$_SESSION = $this->session;
		if ($this->method === null) unset($_SERVER['REQUEST_METHOD']); else $_SERVER['REQUEST_METHOD'] = $this->method;
		if (isset($this->C['fremeo/core']['CData'])) unset($this->C['fremeo/core']['CData']);
		unset($this->C['fremeo/shop']['CData'], $this->C);
		gc_collect_cycles();
		(new Filesystem())->remove($this->tmp);
	}

	private function page(array $R = [], array $D = [], string $method = 'POST'): array {
		$_SERVER['REQUEST_METHOD'] = $method;
		$C = $this->C;
		$D['SESSION'] = $_SESSION;
		$D['R'] = &$R;
		$F = [];
		include __DIR__ . '/../system/account__account.php';
		include __DIR__ . '/../system/account__memo.php';
		$this->assertSame([], $F);
		return $D;
	}

	private function overview(array $R = [], string $method = 'GET'): array {
		$_SERVER['REQUEST_METHOD'] = $method;
		$C = $this->C;
		$D = ['SESSION' => $_SESSION];
		$D['R'] = &$R;
		$F = [];
		include __DIR__ . '/../system/account__account.php';
		$this->assertSame([], $F);
		return $D;
	}

	public function testUnavailableArticlesCanBeAddedButParentsCannot(): void {
		$seed['ARTICLE']['D']['variant'] = ['Active' => 1, 'ParentId' => 'item'];
		$seed['ARTICLE']['D']['no-price'] = ['Active' => 1];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'item']);
		$this->assertSame('data', $data['R']['MemoPage']['Error']);
		$this->assertFalse($data['R']['MemoPage']['Saved']);
		$this->assertEmpty($data['ACCOUNT']['D']['company']['MEMO']['D'] ?? []);
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'variant']);
		$this->assertTrue($data['R']['MemoPage']['Saved']);
		$list = reset($data['ACCOUNT']['D']['company']['MEMO']['D']);
		$this->assertArrayHasKey('variant', $list['ARTICLE']['D']);
		$this->assertArrayNotHasKey('item', $list['ARTICLE']['D']);
		$seed = [];
		$seed['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['Inventory']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'Type' => ['Value' => 'external'], 'Stock' => ['Value' => 100],
		];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'variant']);
		$this->assertSame('', $data['R']['MemoPage']['Error']);
		$this->assertTrue($data['R']['MemoPage']['Saved']);
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'no-price']);
		$this->assertTrue($data['R']['MemoPage']['Saved']);
		$this->assertStringContainsString('R[ArticleId]=no-price', $data['R']['MemoPage']['Articles']['no-price']['url']);
	}

	public function testPersonalAccountDefaultSwitchAndNewSession(): void {
		$_SESSION = ['UserId' => 'bob', 'AccountId' => 'unrelated'];
		$data = $this->overview();
		$personal = $data['R']['MemoAccount']['AccountId'];
		$this->assertNotContains($personal, ['company', 'other']);
		$this->assertSame('unrelated', $_SESSION['AccountId']);
		$this->assertCount(3, $data['R']['MemoAccount']['Accounts']);
		$filter['ACCOUNT']['W'][0]['ID'] = $personal;
		$filter['ACCOUNT']['USER'] = [];
		$this->C['fremeo/shop']['CData']->get_object($stored, $filter);
		$this->assertSame('bob', $stored['ACCOUNT']['D'][$personal]['UserId']);
		$this->assertSame(1, (int)$stored['ACCOUNT']['D'][$personal]['Active']);
		$this->assertSame(1, (int)$stored['ACCOUNT']['D'][$personal]['USER']['D']['bob']['Active']);
		$data = $this->overview(['ACTION' => 'memoAccount', 'AccountId' => 'company'], 'POST');
		$this->assertSame('company', $data['R']['MemoAccount']['AccountId']);
		$this->assertSame('unrelated', $_SESSION['AccountId']);
		$this->assertSame('company', $this->page()['R']['MemoPage']['AccountId']);
		$_SESSION = ['UserId' => 'bob', 'AccountId' => 'unrelated'];
		$data = $this->overview();
		$this->assertSame($personal, $data['R']['MemoAccount']['AccountId']);
		$this->assertCount(3, $data['R']['MemoAccount']['Accounts']);
		$data = $this->overview(['ACTION' => 'memoAccount', 'AccountId' => 'not-a-member'], 'POST');
		$this->assertSame('data', $data['R']['MemoAccount']['Error']);
		$this->assertSame($personal, $data['R']['MemoAccount']['AccountId']);
		$db = $this->C['fremeo/shop']['CData'];
		$seed['ACCOUNT']['D'][$personal]['MEMO']['D']['same'] = ['Active' => 1, 'Name' => 'Own', 'UserId' => 'bob'];
		$seed['ACCOUNT']['D']['company']['MEMO']['D']['same'] = ['Active' => 1, 'Name' => 'Company', 'UserId' => 'bob'];
		$db->set_object($seed);
		$data = $this->page(['ACTION' => 'memoDelete', 'MemoId' => 'same', 'MemoAccountId' => 'company']);
		$this->assertSame('data', $data['R']['MemoPage']['Error']);
		$this->assertSame('Own', $data['ACCOUNT']['D'][$personal]['MEMO']['D']['same']['Name']);
	}

	public function testWishlistUsesAccountSelectedInOverview(): void {
		$_SESSION = ['UserId' => 'bob', 'AccountId' => 'unrelated'];
		$seed['ACCOUNT']['D']['company']['MEMO']['D']['same'] = ['Active' => 1, 'Name' => 'Company list', 'UserId' => 'bob'];
		$seed['ACCOUNT']['D']['other']['MEMO']['D']['same'] = ['Active' => 1, 'Name' => 'Other list', 'UserId' => 'bob'];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$this->overview(['ACTION' => 'memoAccount', 'AccountId' => 'company'], 'POST');
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'item']);
		$this->assertSame('company', $data['R']['MemoPage']['AccountId']);
		$this->assertSame('Company list', $data['ACCOUNT']['D']['company']['MEMO']['D']['same']['Name']);
		$this->assertArrayHasKey('item', $data['ACCOUNT']['D']['company']['MEMO']['D']['same']['ARTICLE']['D']);

		$this->overview(['ACTION' => 'memoAccount', 'AccountId' => 'other'], 'POST');
		$data = $this->page([], [], 'GET');
		$this->assertSame('other', $data['R']['MemoPage']['AccountId']);
		$this->assertArrayNotHasKey('company', $data['ACCOUNT']['D']);
		$this->assertSame('Other list', $data['ACCOUNT']['D']['other']['MEMO']['D']['same']['Name']);
		$this->assertArrayNotHasKey('item', $data['ACCOUNT']['D']['other']['MEMO']['D']['same']['ARTICLE']['D'] ?? []);
		$data = $this->page(['ACTION' => 'memoDelete', 'MemoId' => 'same', 'MemoAccountId' => 'company']);
		$this->assertSame('data', $data['R']['MemoPage']['Error']);
		$this->assertArrayHasKey('same', $data['ACCOUNT']['D']['other']['MEMO']['D']);
	}

	public function testDisabledAccountsNeverReactivateOrDuplicateOwnAccount(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$seed['ACCOUNT']['D']['own']['Active'] = 0;
		$seed['ACCOUNT']['D']['own']['UserId'] = 'alice';
		$seed['ACCOUNT']['D']['own']['USER']['D']['alice']['Active'] = 1;
		$seed['ACCOUNT']['D']['excluded']['Active'] = 1;
		$seed['ACCOUNT']['D']['excluded']['USER']['D']['alice']['Active'] = 0;
		$seed['ACCOUNT']['D']['disabled-company']['Active'] = 0;
		$seed['ACCOUNT']['D']['disabled-company']['USER']['D']['alice']['Active'] = 1;
		$db->set_object($seed);
		$_SESSION = ['UserId' => 'alice', 'AccountId' => 'unrelated'];
		$data = $this->overview();
		$this->assertSame(['company' => 'Company'], $data['R']['MemoAccount']['Accounts']);
		$this->assertSame('company', $data['R']['MemoAccount']['AccountId']);
		$filter['ACCOUNT']['USER'] = [];
		$db->get_object($stored, $filter);
		$owned = array_filter($stored['ACCOUNT']['D'], static fn($account) => ($account['UserId'] ?? '') === 'alice');
		$this->assertCount(1, $owned);
		$this->assertSame(0, (int)$stored['ACCOUNT']['D']['own']['Active']);
		$seed = [];
		$seed['ACCOUNT']['D']['own']['Active'] = 1;
		$seed['ACCOUNT']['D']['own']['USER']['D']['alice']['Active'] = 0;
		$db->set_object($seed);
		$data = $this->overview();
		$this->assertSame(['company' => 'Company'], $data['R']['MemoAccount']['Accounts']);
	}

	public function testUserWithoutAccountsReceivesOwnAccount(): void {
		$_SESSION = ['UserId' => 'new-user'];
		$data = $this->overview();
		$id = $data['R']['MemoAccount']['AccountId'];
		$this->assertNotSame('', $id);
		$this->assertSame('Mein Account', $data['R']['MemoAccount']['Accounts'][$id]);
		$this->assertSame($id, $this->overview()['R']['MemoAccount']['AccountId']);
		$this->assertSame($id, $this->page()['R']['MemoPage']['AccountId']);
	}

	public function testSelectedListFollowsRequestsAndNewLists(): void {
		$seed['ACCOUNT']['D']['company']['MEMO']['D']['one'] = ['Active' => 1, 'Name' => 'Eins', 'UserId' => 'alice'];
		$seed['ACCOUNT']['D']['company']['MEMO']['D']['two'] = ['Active' => 1, 'Name' => 'Zwei', 'UserId' => 'alice'];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$data = $this->page(['MemoId' => 'two'], [], 'GET');
		$this->assertSame('two', $data['R']['MemoPage']['SelectedId']);
		$data = $this->page(['MemoId' => 'unknown'], [], 'GET');
		$this->assertArrayHasKey($data['R']['MemoPage']['SelectedId'], $data['ACCOUNT']['D']['company']['MEMO']['D']);
		$input['ACCOUNT']['D']['company']['MEMO']['D']['__NEW__']['Name'] = 'Neue Liste';
		$data = $this->page(['ACTION' => 'memoCreate'], $input);
		$this->assertTrue($data['R']['MemoPage']['Saved']);
		$this->assertSame('Neue Liste', $data['ACCOUNT']['D']['company']['MEMO']['D'][$data['R']['MemoPage']['SelectedId']]['Name']);
	}

	public function testAutomaticListsOwnershipAndIsolation(): void {
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'item']);
		$this->assertTrue($data['R']['MemoPage']['Saved']);
		$this->assertSame('unrelated', $_SESSION['AccountId']);
		$lists = $data['ACCOUNT']['D']['company']['MEMO']['D'];
		$id = (string)array_key_first($lists);
		$this->assertSame('Memo1', $lists[$id]['Name']);
		$this->assertSame('alice', $lists[$id]['UserId']);
		$this->assertSame(1, (int)$lists[$id]['ARTICLE']['D']['item']['Quantity']);
		$input['ACCOUNT']['D']['company']['MEMO']['D'][$id]['ARTICLE']['D']['item']['Quantity'] = 3;
		$data = $this->page(['ACTION' => 'memoQuantity', 'MemoId' => $id, 'ArticleId' => 'item'], $input);
		$this->assertSame(3, (int)$data['ACCOUNT']['D']['company']['MEMO']['D'][$id]['ARTICLE']['D']['item']['Quantity']);
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'item']);
		$this->assertSame(3, (int)$data['ACCOUNT']['D']['company']['MEMO']['D'][$id]['ARTICLE']['D']['item']['Quantity']);
		$input = ['ACCOUNT' => ['D' => ['company' => ['MEMO' => ['D' => ['__NEW__' => ['Name' => 'Second']]]]]]];
		$data = $this->page(['ACTION' => 'memoCreate'], $input);
		$this->assertCount(2, $data['ACCOUNT']['D']['company']['MEMO']['D']);
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'item2']);
		$this->assertTrue($data['R']['MemoPage']['ChooseList']);
		$data = $this->page(['ACTION' => 'addMemo', 'MemoId' => $id, 'ArticleId' => 'item2']);
		$this->assertArrayHasKey('item2', $data['ACCOUNT']['D']['company']['MEMO']['D'][$id]['ARTICLE']['D']);
		$_SESSION['UserId'] = 'bob';
		$this->overview(['ACTION' => 'memoAccount', 'AccountId' => 'company'], 'POST');
		$data = $this->page();
		$this->assertArrayHasKey($id, $data['ACCOUNT']['D']['company']['MEMO']['D']);
		$data = $this->page(['ACTION' => 'memoDelete', 'MemoId' => $id]);
		$this->assertSame('data', $data['R']['MemoPage']['Error']);
		$this->assertArrayHasKey($id, $data['ACCOUNT']['D']['company']['MEMO']['D']);
		$_SESSION['UserId'] = 'owner';
		$data = $this->page(['ACTION' => 'memoDelete', 'MemoId' => $id]);
		$this->assertArrayNotHasKey($id, $data['ACCOUNT']['D']['company']['MEMO']['D']);
		$_SESSION['UserId'] = 'disabled';
		$data = $this->page();
		$this->assertNotSame('company', $data['R']['MemoPage']['AccountId']);
		$this->assertSame('disabled', $data['ACCOUNT']['D'][$data['R']['MemoPage']['AccountId']]['UserId']);
	}

	public function testSelectionRevocationAndOwnerlessLists(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$seed['ACCOUNT']['D']['company']['MEMO']['D']['orphan'] = ['Active' => 1, 'Name' => 'Alt'];
		$seed['ACCOUNT']['D']['company']['MEMO']['D']['former'] = ['Active' => 1, 'Name' => 'Frueher', 'UserId' => 'former'];
		$db->set_object($seed);
		$_SESSION['UserId'] = 'bob';
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'item']);
		$this->assertSame('bob', $data['ACCOUNT']['D'][$data['R']['MemoPage']['AccountId']]['UserId']);
		$this->assertCount(3, $data['R']['MemoPage']['Accounts']);
		$this->overview(['ACTION' => 'memoAccount', 'AccountId' => 'other'], 'POST');
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'item']);
		$this->assertTrue($data['R']['MemoPage']['Saved']);
		$this->assertSame('', $data['R']['MemoPage']['ArticleId']);
		$this->assertSame('other', $_SESSION['MemoAccountId']);
		$this->overview(['ACTION' => 'memoAccount', 'AccountId' => 'company'], 'POST');
		$data = $this->page();
		$this->assertSame('company', $data['R']['MemoPage']['AccountId']);
		$data = $this->page(['ACTION' => 'memoDelete', 'MemoId' => 'orphan']);
		$this->assertSame('data', $data['R']['MemoPage']['Error']);
		$_SESSION['UserId'] = 'owner';
		$data = $this->page(['ACTION' => 'memoConfirmDelete', 'MemoId' => 'orphan']);
		$this->assertArrayHasKey('orphan', $data['ACCOUNT']['D']['company']['MEMO']['D']);
		$this->assertSame('memoConfirmDelete', $data['R']['MemoPage']['Confirm']);
		$data = $this->page(['ACTION' => 'memoDelete', 'MemoId' => 'orphan']);
		$this->assertArrayNotHasKey('orphan', $data['ACCOUNT']['D']['company']['MEMO']['D']);
		$data = $this->page(['ACTION' => 'memoDelete', 'MemoId' => 'former']);
		$this->assertArrayNotHasKey('former', $data['ACCOUNT']['D']['company']['MEMO']['D'] ?? []);
		$revoke['ACCOUNT']['D']['company']['USER']['D']['owner']['Active'] = 0;
		$db->set_object($revoke);
		$data = $this->page(['ACTION' => 'memoCreate'], ['ACCOUNT' => ['D' => ['company' => ['MEMO' => ['D' => ['__NEW__' => ['Name' => 'No']]]]]]]);
		$this->assertSame('account', $data['R']['MemoPage']['Error']);
		$this->assertArrayNotHasKey('ACCOUNT', $data);
	}

	public function testEditingRemovingAndForgedData(): void {
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'item']);
		$id = (string)array_key_first($data['ACCOUNT']['D']['company']['MEMO']['D']);
		$input['ACCOUNT']['D']['company']['MEMO']['D'][$id]['Name'] = 'Neu';
		$input['ACCOUNT']['D']['company']['Name'] = 'Injected';
		$input['ACCOUNT']['D']['other']['MEMO']['D']['foreign']['Name'] = 'Injected';
		$data = $this->page(['ACTION' => 'memoRename', 'MemoId' => $id], $input);
		$this->assertSame('Neu', $data['ACCOUNT']['D']['company']['MEMO']['D'][$id]['Name']);
		$this->assertSame('Company', $data['ACCOUNT']['D']['company']['Name']);
		$data = $this->page(['ACTION' => 'memoConfirmRemove', 'MemoId' => $id, 'ArticleId' => 'item']);
		$this->assertArrayHasKey('item', $data['ACCOUNT']['D']['company']['MEMO']['D'][$id]['ARTICLE']['D']);
		$data = $this->page(['ACTION' => 'memoRemove', 'MemoId' => $id, 'ArticleId' => 'item'], [], 'GET');
		$this->assertSame('data', $data['R']['MemoPage']['Error']);
		$data = $this->page(['ACTION' => 'memoRemove', 'MemoId' => $id, 'ArticleId' => 'item']);
		$this->assertArrayNotHasKey('item', $data['ACCOUNT']['D']['company']['MEMO']['D'][$id]['ARTICLE']['D'] ?? []);
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'missing']);
		$this->assertSame('data', $data['R']['MemoPage']['Error']);
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'item'], [], 'GET');
		$this->assertArrayNotHasKey('item', $data['ACCOUNT']['D']['company']['MEMO']['D'][$id]['ARTICLE']['D'] ?? []);
	}

	public function testMemoRouteIncludesLoginGuardBeforePage(): void {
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
		$template = new Template($this->C, $data);
		$chain = $template->getExtends($modules, 'fremeo/shop', 'account__memo')['php'];
		$core = $modules['fremeo/core']['INFO']['ModulDir'];
		$shop = $modules['fremeo/shop']['INFO']['ModulDir'];
		$this->assertContains("$core/system/frontend__account.php", $chain);
		$this->assertContains("$shop/system/account__memo.php", $chain);
		$this->assertLessThan(array_search("$shop/system/account__memo.php", $chain, true), array_search("$core/system/frontend__account.php", $chain, true));
		$this->assertContains("$shop/system/account__account.php", $chain);
		$this->assertLessThan(array_search("$shop/system/account__memo.php", $chain, true), array_search("$shop/system/account__account.php", $chain, true));
		$overview = $template->getExtends($modules, 'fremeo/shop', 'account__start');
		$this->assertContains("$core/system/frontend__account.php", $overview['php']);
		$this->assertContains("$shop/system/account__account.php", $overview['php']);
		$this->assertContains("$shop/system/template/account__account.tpl", $overview['tpl']);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testTemplateRegistersCompletePaths(): void {
		$seed['ACCOUNT']['D']['other']['USER']['D']['alice']['Active'] = 1;
		$seed['ARTICLE']['D']['parent'] = ['Active' => 1];
		$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Title']['ITEM']['D']['0']['PROPERTY']['D']['Title']['LANGUAGE']['D']['DE']['Value'] = '<Artikel>';
		$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D']['0']['PROPERTY']['D']['Type']['Value'] = 'Sku';
		$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D']['0']['PROPERTY']['D']['Value']['Value'] = 'PARENT';
		$seed['ARTICLE']['D']['item']['ParentId'] = 'parent';
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value'] = 'item-link';
		$seed['LINK']['D']['item-link'] = ['Active' => 1, 'FromURL' => 'artikel-item'];
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D']['0']['PROPERTY']['D']['Value']['Value'] = 'SKU<&>';
		$seed['ARTICLE']['D']['item']['ATTRIBUTE']['D']['Image']['ITEM']['D']['0']['PROPERTY']['D']['FileId']['Value'] = '["picture"]';
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$data = $this->page(['ACTION' => 'addMemo', 'ArticleId' => 'item']);
		$this->assertGreaterThan(1, count($data['R']['MemoPage']['Accounts']));
		$this->assertSame(['title' => '<Artikel>', 'sku' => 'SKU<&>', 'image' => 'picture',
			'url' => 'artikel-item'], $data['R']['MemoPage']['Articles']['item']);
		$id = (string)array_key_first($data['ACCOUNT']['D']['company']['MEMO']['D']);
		$session = $_SESSION;
		$this->C->set('Security', new Security());
		$_SESSION = array_replace($_SESSION, $session);
		$data['C'] = $this->C;
		$data['MODULE']['D']['fremeo/shop'] = ['Active' => 1, 'INFO' => [
			'Type' => 'module', 'ModulDir' => dirname(__DIR__), 'DataDir' => $this->tmp,
		]];
		$data['MODULE']['D']['fremeo/core'] = ['Active' => 1, 'INFO' => [
			'Type' => 'core', 'ModulDir' => dirname(__DIR__) . '/../core', 'DataDir' => $this->tmp,
		]];
		$core = new CData(['DB' => ['FILENAME' => $this->tmp . '/core.db', 'FILENAME_C' => $this->tmp . '/core-cache.db']]);
		$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$this->C->set('CData', $core, 'fremeo/core');
		$this->C->set('Template', new Template($this->C, $data));
		$smarty = new \Smarty();
		$smarty->setCompileDir($this->tmp . '/compiled');
		$smarty->setTemplateDir(__DIR__ . '/../../core/system/template');
		$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED;
		$smarty->registerPlugin(\Smarty::PLUGIN_MODIFIER, 'strstr', 'strstr');
		$policy = new \Smarty_Security($smarty);
		$policy->php_functions = ['max', 'round', 'hrtime', 'rtrim', 'dirname', 'mail', 'base64_encode', 'mb_convert_encoding', 'hash', 'header', 'json_decode', 'json_encode', 'serialize', 'COUNT', 'file_get_contents', 'substr', 'array_key_exists', 'array_merge_recursive', 'array_diff_key', 'str_pad', 'strtotime', 'date', 'ceil', 'array_keys', 'current', 'count', 'strlen', 'strtolower', 'number_format', 'md5', 'in_array', 'is_array', 'time', 'nl2br', 'print_r', 'array_key_first', 'strpos', 'strrpos', 'str_replace', 'isset', 'empty', 'sizeof', 'trim', 'explode', 'implode'];
		$policy->php_modifiers = ['in_array', 'strlen', 'strstr', 'array_keys', 'count', 'COUNT', 'number_format'];
		$policy->secure_dir = [dirname(__DIR__) . '/system/template', __DIR__ . '/../../core/system/template/include'];
		$smarty->enableSecurity($policy);
		$this->C->set('Smarty', $smarty);
		(new LanguageVariable($this->C, $data))->configure($smarty);
		$smarty->assign('D', $data);
		$template = 'extends:' . dirname(__DIR__) . '/system/template/account__memo.tpl|' . __DIR__ . '/../../core/system/template/include/input.tpl';
		$html = $smarty->fetch($template);
		$document = new \DOMDocument();
		$previous = libxml_use_internal_errors(true);
		$document->loadHTML('<?xml encoding="UTF-8">' . $html);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);
		$xpath = new \DOMXPath($document);
		$this->assertCount(4, $xpath->query('//table/thead/tr/th'));
		$this->assertCount(4, $xpath->query('//table/tbody/tr/td'));
		$this->assertCount(1, $xpath->query('//table/tbody/tr/td[1]//img[@src="file/picture_50x50.jpg"]'));
		$this->assertSame('SKU<&>', $xpath->query('//table/tbody/tr/td[2]')->item(0)->textContent);
		$this->assertSame('<Artikel>', $xpath->query('//table/tbody/tr/td[3]')->item(0)->textContent);
		$this->assertSame($data['R']['MemoPage']['Articles']['item']['url'], $xpath->query('//table/tbody/tr/td[3]/a')->item(0)->getAttribute('href'));
		$this->assertCount(1, $xpath->query('//table//button[@title="Menge speichern"]/i[contains(@class, "fa-floppy-disk")]'));
		$this->assertCount(0, $xpath->query('//form//form'));
		$this->assertStringContainsString('Memo1', $html);
		$this->assertStringContainsString('name="R[Page]" value="account__memo"', $html);
		$this->assertStringContainsString('name="R[ModuleId]" value="fremeo/shop"', $html);
		$this->assertStringContainsString('name="R[MemoAccountId]" value="company"', $html);
		$this->assertCount(0, $xpath->query('//select[@name="R[AccountId]"]'));
		$this->assertCount(0, $xpath->query('//input[@name="R[ACTION]"][@value="memoAccount"]'));
		$this->assertStringNotContainsString('name="D[', $html);
		$this->assertContains("D[ACCOUNT][D][company][MEMO][D][$id][ARTICLE][D][item][Quantity]", $_SESSION['Security']['Map']);
		$this->assertContains('D[ACCOUNT][D][company][MEMO][D][__NEW__][Name]', $_SESSION['Security']['Map']);
		$security = $this->C['Security'];
		$createName = $security->getSecurityD('D[ACCOUNT][D][company][MEMO][D][__NEW__][Name]');
		$this->assertCount(1, $xpath->query('//form[input[@name="R[ACTION]" and @value="memoCreate"]]//input[@type="hidden" and @value="Neue Liste"]'));
		$created = $this->page(['ACTION' => 'memoCreate'], $security->resolveSecureData([$createName => 'Neue Liste']));
		$this->assertSame('Neue Liste', $created['ACCOUNT']['D']['company']['MEMO']['D'][$created['R']['MemoPage']['SelectedId']]['Name']);
		$path = "D[ACCOUNT][D][company][MEMO][D][$id][ARTICLE][D][item][Quantity]";
		$saved = $this->page(['ACTION' => 'memoQuantity', 'MemoId' => $id, 'ArticleId' => 'item'],
			$security->resolveSecureData([$security->getSecurityD($path) => '7']));
		$this->assertSame(7, (int)$saved['ACCOUNT']['D']['company']['MEMO']['D'][$id]['ARTICLE']['D']['item']['Quantity']);
		$security->SecurityActive = false;
		$this->assertStringContainsString('name="D[ACCOUNT][D][company][MEMO][D][__NEW__][Name]"', $smarty->fetch($template));
		file_put_contents($this->tmp . '/account-layout.tpl', '{block name="account_navi_left"}{/block}{block name="account_body"}{/block}');
		$policy->secure_dir[] = $this->tmp;
		$overviewTemplate = 'extends:' . $this->tmp . '/account-layout.tpl|'
			. dirname(__DIR__) . '/system/template/account__account.tpl|' . __DIR__ . '/../../core/system/template/include/input.tpl';
		$overview = $smarty->fetch($overviewTemplate);
		$this->assertStringContainsString('Ausgewählter Account', $overview);
		$this->assertStringContainsString('value="company" selected', $overview);
		$this->assertStringContainsString('name="R[ACTION]" value="memoAccount"', $overview);
		$this->assertStringContainsString('name="R[AccountId]"', $overview);
		$this->assertStringNotContainsString('name="R[Page]"', $overview);
		$this->assertStringNotContainsString('name="R[ModuleId]"', $overview);
		$data['SESSION']['UserId'] = 'reader';
		$data['R']['MemoPage']['CanManageAll'] = false;
		$smarty->assign('D', $data);
		$readonly = $smarty->fetch($template);
		$this->assertStringContainsString('SKU&lt;&amp;&gt;', $readonly);
		$this->assertStringNotContainsString('value="memoQuantity"', $readonly);
		$this->assertStringNotContainsString('value="memoConfirmRemove"', $readonly);
		$data['SESSION']['UserId'] = 'alice';
		$data['ACCOUNT']['D']['company']['MEMO']['D']['second'] = ['Name' => 'Zweite Liste', 'UserId' => 'alice'];
		$data['R']['MemoPage']['SelectedId'] = 'second';
		$smarty->assign('D', $data);
		$tabs = new \DOMDocument();
		@$tabs->loadHTML('<?xml encoding="UTF-8">' . $smarty->fetch($template));
		$tabXpath = new \DOMXPath($tabs);
		$this->assertCount(2, $tabXpath->query('//ul[contains(@class,"nav-tabs")]/li/a'));
		$this->assertCount(1, $tabXpath->query('//ul[contains(@class,"nav-tabs")]/li/a[contains(@class,"active") and normalize-space(.)="Zweite Liste"]'));
		$this->assertCount(0, $tabXpath->query('//table/tbody/tr'));
		$this->assertCount(2, $tabXpath->query('//input[@name="R[MemoId]" and @value="second"]'));
	}
}
