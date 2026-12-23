<?php
namespace fremeo\shop\tests;

use phploader\CData;
use fremeo\core\LanguageVariable;
use fremeo\core\Security;
use fremeo\core\Template;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class AdminNavigationTest extends TestCase {
	private string $tmp;
	private CData $db;

	protected function setUp(): void {
		$this->tmp = sys_get_temp_dir() . '/shop_navigation_admin_' . bin2hex(random_bytes(6));
		$this->db = new CData(['DB' => ['FILENAME' => $this->tmp . '/data.db', 'FILENAME_C' => $this->tmp . '/cache.db']]);
		$this->db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$this->db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		$data = ['PRODUCT_TYPE' => ['D' => [
			'main' => ['Active' => 1],
			'cars' => ['Active' => 1, 'ParentId' => 'main'],
			'sedan' => ['Active' => 1, 'ParentId' => 'cars'],
			'bikes' => ['Active' => 1, 'ParentId' => 'main'],
		]]];
		$this->db->set_object($data);
	}

	protected function tearDown(): void {
		unset($this->db);
		gc_collect_cycles();
		(new Filesystem())->remove($this->tmp);
	}

	private function save(array $changes, string $error = ''): void {
		$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/fixtures/navigation-request.php')
			. ' ' . escapeshellarg($this->tmp . '/data.db') . ' ' . escapeshellarg($this->tmp . '/cache.db')
			. ' ' . escapeshellarg(base64_encode(json_encode(['NAVIGATION_NODE' => ['D' => $changes]], JSON_THROW_ON_ERROR)));
		exec($command, $output, $status);
		$this->assertSame(0, $status, implode("\n", $output));
		$this->assertSame($error === '' ? [] : [$error], $output);
	}

	private function load(): array {
		$D = [];
		$F['NAVIGATION_NODE']['LANGUAGE'] = [];
		$F['NAVIGATION_NODE']['PRODUCT_TYPE'] = [];
		$F['NAVIGATION_NODE']['FILTER']['PROPERTY']['OPTION'] = [];
		$F['LINK'] = [];
		$this->db->get_object($D, $F);
		return $D;
	}

	private function link(array $D, string $node): array {
		return $D['LINK']['D'][$D['NAVIGATION_NODE']['D'][$node]['LANGUAGE']['D']['DE']['LinkId']];
	}

	private function filter(array $link): array {
		parse_str($link['ToURL'], $query);
		$types = $query['R']['F']['ARTICLE']['W'][0]['ProductTypeId'] ?? [];
		sort($types);
		return $types;
	}

	private function createTree(): void {
		$this->save([
			'1' => ['Active' => '1', 'ParentId' => '', 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Fahrzeuge']]]],
			'2' => ['Active' => '1', 'ParentId' => '1', 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Autos']]],
				'PRODUCT_TYPE' => ['D' => ['cars' => ['Active' => '1']]]],
			'3' => ['Active' => '1', 'ParentId' => '1', 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Zubehör']]]],
		]);
	}

	public function testCreateStoresLinksWithInheritedProductTypeFilter(): void {
		$this->createTree();
		$D = $this->load();
		$this->assertSame('fahrzeuge', $this->link($D, '1')['FromURL']);
		$this->assertSame('fahrzeuge/autos', $this->link($D, '2')['FromURL']);
		$this->assertSame(['cars', 'sedan'], $this->filter($this->link($D, '1')));
		$this->assertSame(['cars', 'sedan'], $this->filter($this->link($D, '2')));
		$this->assertSame([], $this->filter($this->link($D, '3')));
		$this->assertStringStartsWith('R[Page]=frontend__article.list&R[ModuleId]=fremeo/shop', $this->link($D, '3')['ToURL']);
		$articles = ['ARTICLE' => ['D' => [
			'car' => ['Active' => 1, 'ParentId' => '', 'ProductTypeId' => 'cars'],
			'sedan' => ['Active' => 1, 'ParentId' => '', 'ProductTypeId' => 'sedan'],
			'bike' => ['Active' => 1, 'ParentId' => '', 'ProductTypeId' => 'bikes'],
		]]];
		$this->db->set_object($articles);
		$filter = [];
		parse_str($this->link($D, '1')['ToURL'], $filter);
		$filteredArticles = [];
		$this->db->get_object($filteredArticles, $filter['R']['F']);
		$this->assertEqualsCanonicalizing(['car', 'sedan'], array_keys($filteredArticles['ARTICLE']['D']));
	}

	public function testFilterOptionsAreStoredAndLoadedWithNavigation(): void {
		$this->createTree();
		$this->save(['2' => ['FILTER' => ['D' => ['filter' => [
			'Active' => 1, 'AttributeId' => 'Voltage', 'DisplayType' => 'checkbox', 'Sort' => 1,
			'PROPERTY' => ['D' => ['group' => ['PropertyIds' => 'Voltage|Unit', 'Sort' => 2,
				'OPTION' => ['D' => ['first' => ['Values' => '["230","V"]', 'Sort' => 3]]],
			]]],
		]]]]]);
		$data = $this->load();
		$filter = $data['NAVIGATION_NODE']['D']['2']['FILTER']['D']['filter'];
		$this->assertSame('Voltage', $filter['AttributeId']);
		$this->assertSame('Voltage|Unit', $filter['PROPERTY']['D']['group']['PropertyIds']);
		$this->assertSame('["230","V"]', $filter['PROPERTY']['D']['group']['OPTION']['D']['first']['Values']);
		$this->assertSame('3', (string)$filter['PROPERTY']['D']['group']['OPTION']['D']['first']['Sort']);
		$definition['ATTRIBUTE']['D']['Voltage'] = ['Active' => 1, 'Section' => 'ARTICLE', 'PROPERTY' => ['D' => [
			'Voltage' => ['Active' => 1, 'FieldType' => 'select', 'Enum' => '["230"]'],
		]]];
		$this->db->set_object($definition);
		$C = new \fremeo\core\Container();
		$C->set('CData', $this->db, 'fremeo/shop');
		$D = [];
		$R = [];
		$F = [];
		include __DIR__ . '/../system/admin__navigation.php';
		$this->assertSame('["230","V"]', $D['NAVIGATION_NODE']['D']['2']['FILTER']['D']['filter']['PROPERTY']['D']['group']['OPTION']['D']['first']['Values']);
		$this->assertSame('select', $D['ATTRIBUTE']['D']['Voltage']['PROPERTY']['D']['Voltage']['FieldType']);
		$this->assertSame([], $F);
	}

	public function testNavigationNodeCanBeSelectedByItsLinkId(): void {
		$this->createTree();
		$data = $this->load();
		$linkId = $data['NAVIGATION_NODE']['D']['2']['LANGUAGE']['D']['DE']['LinkId'];
		$filter['NAVIGATION_NODE']['W'][0]['LANGUAGE']['W'][0]['LinkId'] = $linkId;
		$filter['NAVIGATION_NODE']['FILTER']['PROPERTY']['OPTION'] = [];
		$result = [];
		$this->db->get_object($result, $filter);
		$this->assertSame(['2'], array_map('strval', array_keys($result['NAVIGATION_NODE']['D'] ?? [])));
	}

	public function testRenameMoveAndAssignmentRemovalUpdateLinks(): void {
		$this->createTree();
		$this->save([
			'1' => ['LANGUAGE' => ['D' => ['DE' => ['Title' => 'Mobilität']]]],
			'3' => ['ParentId' => '2', 'PRODUCT_TYPE' => ['D' => ['bikes' => ['Active' => '1']]]],
			'2' => ['PRODUCT_TYPE' => ['D' => ['cars' => '__DELETE__']]],
		]);
		$D = $this->load();
		$link = new \fremeo\core\Link($this->db);
		$root = $link->normalize('Mobilität');
		$this->assertSame($root, $this->link($D, '1')['FromURL']);
		$this->assertSame("$root/autos", $this->link($D, '2')['FromURL']);
		$this->assertSame("$root/autos/" . $link->normalize('Zubehör'), $this->link($D, '3')['FromURL']);
		$this->assertSame(['bikes'], $this->filter($this->link($D, '1')));
		$this->assertSame(['bikes'], $this->filter($this->link($D, '2')));
		$this->assertArrayNotHasKey('fahrzeuge', $D['LINK']['D']);
	}

	public function testDeleteCascadesToChildrenAndLinks(): void {
		$this->createTree();
		$linkIds = array_map(fn($node) => $node['LANGUAGE']['D']['DE']['LinkId'], $this->load()['NAVIGATION_NODE']['D']);
		$this->save(['1' => '__DELETE__']);
		$D = $this->load();
		$this->assertSame([], $D['NAVIGATION_NODE']['D'] ?? []);
		foreach ($linkIds as $linkId) $this->assertArrayNotHasKey($linkId, $D['LINK']['D'] ?? []);
	}

	public function testFrontendNavigationUsesSortForRootsAndChildren(): void {
		$this->createTree();
		$linkId = (new \fremeo\core\Link($this->db))->createOne(
			'neu', 'frontend__article.list', 'fremeo/shop');
		$data = ['NAVIGATION_NODE' => ['D' => [
			'1' => ['Sort' => 20],
			'2' => ['Sort' => 20],
			'3' => ['Sort' => 10],
			'4' => ['Active' => 1, 'Sort' => 10, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Neu', 'LinkId' => $linkId]]]],
		]]];
		$this->db->set_object($data);

		$C = new \fremeo\core\Container();
		$C->set('CData', $this->db, 'fremeo/shop');
		$C->set('Link', new \fremeo\core\Link($this->db), 'fremeo/shop');
		$D = [];
		$R = [];
		$F = [];
		include __DIR__ . '/../system/frontend__frontend.php';

		$this->assertSame(['4', '1'], array_column($R['ShopNavigation'], 'Id'));
		$this->assertSame(['3', '2'], array_column($R['ShopNavigation'][1]['Children'], 'Id'));
	}

	public function testAdminTemplateRegistersSortAndAssignmentFields(): void {
		$C = new \fremeo\core\Container();
		$C->set('Filesystem', new Filesystem());
		$C->set('CData', $this->db, 'fremeo/shop');
		$security = new Security();
		$C->set('Security', $security);
		$D = [
			'C' => $C,
			'NAVIGATION_NODE' => ['D' => ['root' => [
				'Active' => 1, 'Sort' => 10, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Root']]],
				'PRODUCT_TYPE' => ['D' => ['cars' => ['Active' => 1]]],
				'FILTER' => ['D' => ['10' => ['Active' => 1, 'AttributeId' => 'Color', 'PROPERTY' => ['D' => [
					'20' => ['PropertyIds' => 'Value|Unit', 'MatchMode' => 'AND', 'OPTION' => ['D' => ['30' => ['Values' => '["red","m"]']]]],
				]]]]],
			]]],
			'PRODUCT_TYPE' => ['D' => ['cars' => ['LANGUAGE' => ['D' => ['DE' => ['Title' => 'Cars']]]]]],
			'R' => [],
		];
		$D['MODULE']['D']['fremeo/shop'] = ['Active' => 1, 'INFO' => [
			'Type' => 'module', 'ModulDir' => dirname(__DIR__), 'DataDir' => $this->tmp,
		]];
		$D['MODULE']['D']['fremeo/core'] = ['Active' => 1, 'INFO' => [
			'Type' => 'core', 'ModulDir' => dirname(__DIR__) . '/../core', 'DataDir' => $this->tmp,
		]];
		$core = new CData(['DB' => ['FILENAME' => $this->tmp . '/core.db', 'FILENAME_C' => $this->tmp . '/core-cache.db']]);
		$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$C->set('CData', $core, 'fremeo/core');
		$C->set('Template', new Template($C, $D));
		$smarty = new \Smarty();
		$smarty->setCompileDir($this->tmp . '/compiled');
		$smarty->setCacheDir($this->tmp . '/html-cache');
		$smarty->addTemplateDir(__DIR__ . '/../../core/system/template');
		$smarty->registerPlugin(\Smarty::PLUGIN_MODIFIER, 'strstr', 'strstr');
		$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED;
		$C->set('Smarty', $smarty);
		(new LanguageVariable($C, $D))->configure($smarty);
		$smarty->assign('D', $D);

		$html = $smarty->fetch('extends:' . dirname(__DIR__) . '/system/template/admin__navigation.tpl|'
			. __DIR__ . '/../../core/system/template/include/input.tpl');

		$this->assertStringContainsString('id="navigationTree"', $html);
		$this->assertStringContainsString('id="navigationTypeTree"', $html);
		$this->assertStringContainsString('D[NAVIGATION_NODE][D][root][Sort]', implode('', $_SESSION['Security']['Map']));
		$this->assertStringContainsString('D[NAVIGATION_NODE][D][root][PRODUCT_TYPE][D][cars][Active]', implode('', $_SESSION['Security']['Map']));
		$this->assertStringContainsString('D[NAVIGATION_NODE][D][root][FILTER][D][10][AttributeId]', implode('', $_SESSION['Security']['Map']));
		$this->assertStringContainsString('D[NAVIGATION_NODE][D][root][FILTER][D][10][PROPERTY][D][20][PropertyIds]', implode('', $_SESSION['Security']['Map']));
		$this->assertStringContainsString('D[NAVIGATION_NODE][D][root][FILTER][D][10][PROPERTY][D][20][MatchMode]', implode('', $_SESSION['Security']['Map']));
		$this->assertStringContainsString('D[NAVIGATION_NODE][D][root][FILTER][D][10][PROPERTY][D][20][OPTION][D][30][Values]', implode('', $_SESSION['Security']['Map']));
		$this->assertStringContainsString('name="R[ACTION]" value="save"', $html);
		$this->assertStringContainsString('data-drop-position', $html);
		$this->assertStringContainsString("event.dataTransfer.effectAllowed = 'copy'", $html);
		foreach ([
			[['node' => 'root', 'filter' => '40', 'group' => '', 'option' => ''], 'D[NAVIGATION_NODE][D][root][FILTER][D][40][AttributeId]'],
			[['node' => 'root', 'filter' => '40', 'group' => '50', 'option' => ''], 'D[NAVIGATION_NODE][D][root][FILTER][D][40][PROPERTY][D][50][PropertyIds]'],
			[['node' => 'root', 'filter' => '40', 'group' => '50', 'option' => '60'], 'D[NAVIGATION_NODE][D][root][FILTER][D][40][PROPERTY][D][50][OPTION][D][60][Values]'],
		] as [$draft, $path]) {
			$D['R']['NavigationFilterDraft'] = $draft;
			$smarty->assign('D', $D);
			$draftHtml = $smarty->fetch('extends:' . dirname(__DIR__) . '/system/template/admin__navigation.tpl|'
				. __DIR__ . '/../../core/system/template/include/input.tpl');
			$this->assertStringContainsString('id="navigationFilterDraftFields"', $draftHtml);
			$this->assertContains($path, $_SESSION['Security']['Map']);
		}
		unset($C['Smarty'], $C['Template'], $C['fremeo/core']['CData'], $C['fremeo/shop']['CData']);
		unset($D, $smarty, $C, $core);
	}

	public function testMissingParentAndCyclesAreRejectedWithoutWriting(): void {
		$this->createTree();
		foreach ([
			['2' => ['ParentId' => 'missing']],
			['1' => ['ParentId' => '1']],
			['1' => ['ParentId' => '2']],
			['2' => ['ParentId' => ['x']]],
		] as $change) {
			$this->save($change, 'hierarchy');
		}
		$D = $this->load();
		$this->assertSame('', (string)($D['NAVIGATION_NODE']['D']['1']['ParentId'] ?? ''));
		$this->assertSame('1', $D['NAVIGATION_NODE']['D']['2']['ParentId']);
	}
}
