<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use fremeo\core\LanguageVariable;
use fremeo\core\Security;
use fremeo\core\Template;
use phploader\CData;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class AdminCategoryTest extends TestCase {
	private string $tmp;
	private Container $C;

	protected function setUp(): void {
		$this->tmp = sys_get_temp_dir() . '/shop_category_admin_' . bin2hex(random_bytes(6));
		$this->C = new Container();
		$this->C->set('Filesystem', new Filesystem());
		$db = new CData(['DB' => ['FILENAME' => $this->tmp . '/data.db', 'FILENAME_C' => $this->tmp . '/cache.db']]);
		$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		$this->C->set('CData', $db, 'fremeo/shop');
		$data = [
			'CATEGORY' => ['D' => [
				'main' => ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Main']]]],
				'cars' => ['Active' => 1, 'ParentId' => 'main', 'ATTRIBUTE' => ['D' => ['doors' => ['Active' => 1]]]],
				'sedan' => ['Active' => 1, 'ParentId' => 'cars', 'ATTRIBUTE' => ['D' => ['doors' => [
					'Active' => 0, 'PROPERTY' => ['D' => ['count' => ['Required' => 1, 'Enum' => '4']]],
				]]]],
				'other' => ['Active' => 1, 'ParentId' => 'main'],
			]],
			'ARTICLE' => ['D' => [
				'a' => ['Active' => 1, 'CategoryId' => 'sedan', 'ATTRIBUTE' => ['D' => [
					'Title' => ['ITEM' => ['D' => ['first' => ['PROPERTY' => ['D' => ['Title' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Limousine <Test>']]]]]]]]]],
				]]],
				'uncategorized' => ['Active' => 1, 'ATTRIBUTE' => ['D' => ['Title' => ['ITEM' => ['D' => [0 => ['PROPERTY' => ['D' => ['Title' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Ohne Kategorie']]]]]]]]]]]]],
				'car' => ['Active' => 1, 'CategoryId' => 'cars'],
				'variant' => ['Active' => 1, 'ParentId' => 'car', 'CategoryId' => 'sedan'],
			]],
			'ATTRIBUTE' => ['D' => [
				'doors' => ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Türen']]],
					'PROPERTY' => ['D' => ['count' => ['FieldType' => 'number'], 'other' => ['FieldType' => 'text']]],
				],
				'title' => ['Active' => 1],
			]],
		];
		$data['ARTICLE']['D']['a']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D']['ean']['PROPERTY']['D'] = [
			'Type' => ['Value' => 'Ean'], 'Value' => ['Value' => '123456'],
		];
		$data['ARTICLE']['D']['a']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D']['sku']['PROPERTY']['D'] = [
			'Type' => ['Value' => 'Sku'], 'Value' => ['Value' => 'SKU <123>'],
		];
		$data['ARTICLE']['D']['car']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'Type' => ['Value' => 'Sku'], 'Value' => ['Value' => '0'],
		];
		$data['ARTICLE']['D']['uncategorized']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'Type' => ['Value' => 'Ean'], 'Value' => ['Value' => '987654'],
		];
		$db->set_object($data);
	}

	protected function tearDown(): void {
		unset($this->C['fremeo/core'], $this->C['fremeo/shop']['CData'], $this->C);
		gc_collect_cycles();
		(new Filesystem())->remove($this->tmp);
	}

	private function save(array $changes, string $error = ''): void {
		$data = ['ACTION' => 'save', 'CATEGORY' => ['D' => $changes]];
		$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/fixtures/category-request.php')
			. ' ' . escapeshellarg($this->tmp . '/data.db') . ' ' . escapeshellarg($this->tmp . '/cache.db')
			. ' ' . escapeshellarg(base64_encode(json_encode($data, JSON_THROW_ON_ERROR)));
		exec($command, $output, $status);
		$this->assertSame(0, $status, implode("\n", $output));
		$this->assertSame($error === '' ? [] : [$error], $output);
	}

	private function load(): array {
		$D = [];
		$F['CATEGORY']['LANGUAGE'] = [];
		$F['CATEGORY']['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
		$F['ARTICLE'] = [];
		$this->C['fremeo/shop']['CData']->get_object($D, $F);
		return $D;
	}

	public function testCreateMoveAndPartialChanges(): void {
		$this->save([
			'main' => ['LANGUAGE' => ['D' => ['DE' => ['Title' => 'Shop']]]],
			'123' => ['Active' => '1', 'ParentId' => 'sedan'],
			'other' => ['ParentId' => 'cars', 'Active' => '0'],
		]);
		$D = $this->load();
		$this->assertSame('Shop', $D['CATEGORY']['D']['main']['LANGUAGE']['D']['DE']['Title']);
		$this->assertSame('sedan', $D['CATEGORY']['D']['123']['ParentId']);
		$this->assertSame('cars', $D['CATEGORY']['D']['other']['ParentId']);
		$this->assertSame('0', (string)$D['CATEGORY']['D']['other']['Active']);
		$this->assertSame('sedan', $D['ARTICLE']['D']['a']['CategoryId']);
	}

	public function testRootCannotBeDeletedMovedOrDeactivated(): void {
		foreach (['__DELETE__', null, ['Active' => -2], ['Active' => '0'], ['Active' => ''], ['ParentId' => 'cars']] as $change) {
			$this->save(['main' => $change], 'root');
		}
		$this->assertSame('Main', $this->load()['CATEGORY']['D']['main']['LANGUAGE']['D']['DE']['Title']);
	}

	public function testMissingParentAndCyclesAreRejectedWithoutWriting(): void {
		foreach ([
			['cars' => ['ParentId' => 'missing']],
			['cars' => ['ParentId' => 'cars']],
			['cars' => ['ParentId' => 'sedan']],
			['123' => ['Active' => '1']],
		] as $change) {
			$this->save($change, 'hierarchy');
		}
		$this->assertSame('main', $this->load()['CATEGORY']['D']['cars']['ParentId']);
	}

	public function testDeleteChecksChildrenAndArticles(): void {
		$this->save(['cars' => '__DELETE__'], 'hierarchy');
		$this->save(['sedan' => '__DELETE__'], 'articles');
		$this->save(['other' => '__DELETE__']);
		$D = $this->load();
		$this->assertArrayNotHasKey('other', $D['CATEGORY']['D']);
		$this->assertArrayHasKey('cars', $D['CATEGORY']['D']);
		$this->assertSame('sedan', $D['ARTICLE']['D']['a']['CategoryId']);
	}

	public function testDeletingAnUnsavedCategoryDoesNotCreateIt(): void {
		$this->save(['123456' => '__DELETE__']);
		$this->assertArrayNotHasKey('123456', $this->load()['CATEGORY']['D']);
	}

	public function testMovingAndRemovingAnAssignmentPreservesDescendantOverrides(): void {
		$this->save(['sedan' => ['ParentId' => 'other']]);
		$D = $this->load();
		$this->assertSame('0', (string)$D['CATEGORY']['D']['sedan']['ATTRIBUTE']['D']['doors']['Active']);
		$this->save(['cars' => ['ATTRIBUTE' => ['D' => ['doors' => '__DELETE__']]]]);
		$D = $this->load();
		$this->assertArrayNotHasKey('doors', $D['CATEGORY']['D']['cars']['ATTRIBUTE']['D'] ?? []);
		$this->assertSame('0', (string)$D['CATEGORY']['D']['sedan']['ATTRIBUTE']['D']['doors']['Active']);
	}

	public function testAttributeAssignmentAndActiveOverrideArePartialChanges(): void {
		$this->save(['main' => ['ATTRIBUTE' => ['D' => ['title' => ['Active' => '1']]]]]);
		$this->save(['sedan' => ['ATTRIBUTE' => ['D' => ['doors' => ['Active' => '1']]]]]);
		$D = $this->load();
		$this->assertSame('1', (string)$D['CATEGORY']['D']['main']['ATTRIBUTE']['D']['title']['Active']);
		$this->assertSame('1', (string)$D['CATEGORY']['D']['sedan']['ATTRIBUTE']['D']['doors']['Active']);
		$this->assertSame('4', $D['CATEGORY']['D']['sedan']['ATTRIBUTE']['D']['doors']['PROPERTY']['D']['count']['Enum']);
		$this->save(['sedan' => ['ATTRIBUTE' => ['D' => ['doors' => ['Active' => '']]]]]);
		$doors = $this->load()['CATEGORY']['D']['sedan']['ATTRIBUTE']['D']['doors'];
		$this->assertArrayNotHasKey('Active', $doors);
		$this->assertSame('4', $doors['PROPERTY']['D']['count']['Enum']);
		$this->assertSame('1', (string)$D['CATEGORY']['D']['cars']['ATTRIBUTE']['D']['doors']['Active']);
		$this->save(['sedan' => ['ATTRIBUTE' => ['D' => ['doors' => '__DELETE__']]]]);
		$this->assertArrayNotHasKey('doors', $this->load()['CATEGORY']['D']['sedan']['ATTRIBUTE']['D'] ?? []);
	}

	public function testDirectAssignmentWithoutActiveValueRemainsPresent(): void {
		$this->save(['main' => ['ATTRIBUTE' => ['D' => ['title' => ['Active' => '']]]]]);
		$this->assertArrayHasKey('title', $this->load()['CATEGORY']['D']['main']['ATTRIBUTE']['D']);
	}

	public function testInactivePoolAttributeKeepsExistingCategoryAssignments(): void {
		$data = ['ATTRIBUTE' => ['D' => ['doors' => ['Active' => '0']]]];
		$this->C['fremeo/shop']['CData']->set_object($data);
		$this->save(['cars' => ['LANGUAGE' => ['D' => ['DE' => ['Title' => 'Autos']]]]]);
		$D = $this->load();
		$this->assertSame('1', (string)$D['CATEGORY']['D']['cars']['ATTRIBUTE']['D']['doors']['Active']);
		$this->assertSame('0', (string)$D['CATEGORY']['D']['sedan']['ATTRIBUTE']['D']['doors']['Active']);
		$this->assertSame('4', $D['CATEGORY']['D']['sedan']['ATTRIBUTE']['D']['doors']['PROPERTY']['D']['count']['Enum']);
	}

	public function testPropertyRequiredOverridesAndResetPreserveOtherFields(): void {
		$this->save(['cars' => ['ATTRIBUTE' => ['D' => ['doors' => [
			'PROPERTY' => ['D' => ['count' => ['Required' => '1']]],
		]]]]]);
		$this->save(['sedan' => ['ATTRIBUTE' => ['D' => ['doors' => [
			'PROPERTY' => ['D' => ['count' => ['Required' => '0'], 'other' => ['Required' => '1']]],
		]]]]]);
		$doors = $this->load()['CATEGORY']['D']['sedan']['ATTRIBUTE']['D']['doors'];
		$this->assertSame('0', (string)$doors['PROPERTY']['D']['count']['Required']);
		$this->assertSame('4', $doors['PROPERTY']['D']['count']['Enum']);
		$this->assertSame('1', (string)$doors['PROPERTY']['D']['other']['Required']);
		$this->save(['sedan' => ['ATTRIBUTE' => ['D' => ['doors' => [
			'PROPERTY' => ['D' => ['count' => ['Required' => ''], 'other' => '__DELETE__']],
		]]]]]);
		$doors = $this->load()['CATEGORY']['D']['sedan']['ATTRIBUTE']['D']['doors'];
		$this->assertArrayNotHasKey('Required', $doors['PROPERTY']['D']['count']);
		$this->assertSame('4', $doors['PROPERTY']['D']['count']['Enum']);
		$this->assertArrayNotHasKey('other', $doors['PROPERTY']['D']);
		$this->assertSame('0', (string)$doors['Active']);
	}

	public function testPageLoadsNestedDataAndRemovesModuleFilters(): void {
		$C = $this->C;
		$D = [];
		$R = [];
		$F = ['PAGE' => [], 'SETTING' => []];
		include __DIR__ . '/../system/admin__categorie.list.php';
		$this->assertSame(['PAGE' => [], 'SETTING' => []], $F);
		$this->assertSame('Main', $D['CATEGORY']['D']['main']['LANGUAGE']['D']['DE']['Title']);
		$this->assertSame('sedan', $D['ARTICLE']['D']['a']['CategoryId']);
		$this->assertSame('Ohne Kategorie', $D['ARTICLE']['D']['uncategorized']['ATTRIBUTE']['D']['Title']['ITEM']['D'][0]['PROPERTY']['D']['Title']['LANGUAGE']['D']['DE']['Value']);
		$this->assertSame('Limousine <Test>', $D['ARTICLE']['D']['a']['ATTRIBUTE']['D']['Title']['ITEM']['D']['first']['PROPERTY']['D']['Title']['LANGUAGE']['D']['DE']['Value']);
		$this->assertSame('Sku', $D['ARTICLE']['D']['a']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D']['sku']['PROPERTY']['D']['Type']['Value']);
		$this->assertSame('SKU <123>', $D['ARTICLE']['D']['a']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D']['sku']['PROPERTY']['D']['Value']['Value']);
	}

	public function testRejectedChangesRemainAvailableAsDraft(): void {
		$C = $this->C;
		$D = ['ACTION' => 'save', 'CATEGORY' => ['D' => ['cars' => [
			'ParentId' => 'sedan', 'ATTRIBUTE' => ['D' => ['doors' => [
				'PROPERTY' => ['D' => ['count' => ['Required' => '0']]],
			]]],
		]]]];
		$R = [];
		$F = [];
		include __DIR__ . '/../system/admin__categorie.list.php';
		$this->assertSame('hierarchy', $R['CategoryError']);
		$this->assertSame('sedan', $R['CategoryDraft']['D']['cars']['ParentId']);
		$this->assertSame('0', $R['CategoryDraft']['D']['cars']['ATTRIBUTE']['D']['doors']['PROPERTY']['D']['count']['Required']);
		$this->assertSame('main', $D['CATEGORY']['D']['cars']['ParentId']);
		http_response_code(200);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testTemplateRegistersCompleteExistingAndNewCategoryPaths(): void {
		if (!defined('SCRIPT_NAME')) define('SCRIPT_NAME', '/test/');
		$C = $this->C;
		$D = [];
		$R = ['CategoryDraftId' => '123456'];
		$D['R'] = &$R;
		$F = [];
		include __DIR__ . '/../system/admin__categorie.list.php';
		$this->assertSame('123456', $R['CategoryNewId']);
		$security = new Security();
		$this->C->set('Security', $security);
		$D['C'] = $this->C;
		$D['MODULE']['D']['fremeo/shop'] = ['Active' => 1, 'INFO' => [
			'Type' => 'module', 'ModulDir' => dirname(__DIR__), 'DataDir' => $this->tmp,
		]];
		$D['MODULE']['D']['fremeo/core'] = ['Active' => 1, 'INFO' => [
			'Type' => 'core', 'ModulDir' => dirname(__DIR__) . '/../core', 'DataDir' => $this->tmp,
		]];
		$core = new CData(['DB' => ['FILENAME' => $this->tmp . '/core.db', 'FILENAME_C' => $this->tmp . '/core-cache.db']]);
		$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$this->C->set('CData', $core, 'fremeo/core');
		$this->C->set('Template', new Template($this->C, $D));
		$smarty = new \Smarty();
		$smarty->setCompileDir($this->tmp . '/compiled');
		$smarty->setCacheDir($this->tmp . '/html-cache');
		$smarty->addTemplateDir(__DIR__ . '/../../core/system/template');
		$smarty->registerPlugin(\Smarty::PLUGIN_MODIFIER, 'strstr', 'strstr');
		$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED;
		$policy = new \Smarty_Security($smarty);
		$policy->php_functions = ['max', 'round', 'hrtime', 'rtrim', 'dirname', 'mail', 'base64_encode', 'mb_convert_encoding', 'hash', 'header', 'json_decode', 'json_encode', 'serialize', 'COUNT', 'file_get_contents', 'substr', 'array_key_exists', 'array_merge_recursive', 'array_diff_key', 'str_pad', 'strtotime', 'date', 'ceil', 'array_keys', 'current', 'count', 'strlen', 'strtolower', 'number_format', 'md5', 'in_array', 'is_array', 'time', 'nl2br', 'print_r', 'array_key_first', 'strpos', 'strrpos', 'str_replace', 'isset', 'empty', 'sizeof', 'trim', 'explode', 'implode'];
		$policy->php_modifiers = ['in_array', 'strlen', 'strstr', 'array_keys', 'count', 'COUNT', 'number_format'];
		$policy->secure_dir = [dirname(__DIR__) . '/system/template', __DIR__ . '/../../core/system/template'];
		$smarty->enableSecurity($policy);
		$this->C->set('Smarty', $smarty);
		(new LanguageVariable($this->C, $D))->configure($smarty);
		$smarty->assign('D', $D);
		$html = $smarty->fetch('extends:' . dirname(__DIR__) . '/system/template/admin__categorie.list.tpl|'
			. __DIR__ . '/../../core/system/template/include/input.tpl');
		$this->assertStringContainsString('id="categoryTree"', $html);
		$this->assertStringContainsString("attributes[id].Section === 'ARTICLE' && Number(attributes[id].Active) === 1 && !ids.has(id)", $html);
		$this->assertStringContainsString("attributes[attributeId]?.PROPERTY?.D?.[propertyId]?.Required ?? '0'", $html);
		$this->assertStringContainsString('id="categoryForm"', $html);
		$this->assertStringContainsString('form="categoryForm"', $html);
		$this->assertContains('D[ACTION]', $_SESSION['Security']['Map']);
		$this->assertStringContainsString('id="categoryNewFields"', $html);
		$pageTemplate = 'extends:' . __DIR__ . '/../../core/system/template/index__index.tpl|'
			. __DIR__ . '/../../core/system/template/index__admin.tpl|'
			. dirname(__DIR__) . '/system/template/admin__categorie.list.tpl|'
			. __DIR__ . '/../../core/system/template/include/input.tpl';
		$fullPage = $smarty->fetch($pageTemplate);
		$this->assertStringContainsString('<html', $fullPage);
		$this->assertStringContainsString('id="admin-sidebar"', $fullPage);
		$this->assertStringNotContainsString('id="workspace-action-bar"', $fullPage);
		$this->assertStringContainsString('form="categoryForm"', $fullPage);
		$document = new \DOMDocument();
		@$document->loadHTML($html);
		$xpath = new \DOMXPath($document);
		$this->assertCount(1, $xpath->query('//*[@id="categoryArticleRows"]/ancestor::table[contains(concat(" ", normalize-space(@class), " "), " table-striped ") and contains(concat(" ", normalize-space(@class), " "), " table-hover ")]'));
		$this->assertCount(1, $xpath->query('//*[@id="categoryArticleRows"]/ancestor::table[contains(concat(" ", normalize-space(@class), " "), " bg-body ")]/parent::div[contains(concat(" ", normalize-space(@class), " "), " bg-body ")]'));
		$rows = $xpath->query('//*[@id="categoryArticleRows"]/tr');
		$this->assertCount(3, $rows);
		$articles = [];
		$titles = [];
		$skus = [];
		$this->assertSame(['ID', 'Artikelnummer', 'Titel', ''], array_map(
			static fn ($header) => trim($header->textContent),
			iterator_to_array($xpath->query('//*[@id="categoryArticleRows"]/ancestor::table/thead/tr/th'))
		));
		foreach ($rows as $row) {
			$articles[trim($row->childNodes->item(1)->textContent)] = $row->getAttribute('data-article-category');
			$skus[trim($row->childNodes->item(1)->textContent)] = trim($row->childNodes->item(3)->textContent);
			$titles[trim($row->childNodes->item(1)->textContent)] = trim($row->childNodes->item(5)->textContent);
			$this->assertFalse($row->hasAttribute('hidden'));
			$this->assertCount(1, $xpath->query('.//a[@aria-label and @title]/i[contains(@class, "fa-pen") and @aria-hidden="true"]', $row));
		}
		$this->assertEquals(['a' => 'sedan', 'uncategorized' => '', 'car' => 'cars'], $articles);
		$this->assertEquals(['a' => 'SKU <123>', 'uncategorized' => '', 'car' => '0'], $skus);
		$this->assertEquals(['a' => 'Limousine <Test>', 'uncategorized' => 'Ohne Kategorie', 'car' => ''], $titles);
		$this->assertStringContainsString('SKU &lt;123&gt;', $html);
		$this->assertStringContainsString('Limousine &lt;Test&gt;', $html);
		$this->assertCount(0, $xpath->query('//h1'));
		foreach (['main', '123456'] as $id) {
			foreach (['[Active]', '[ParentId]', '[LANGUAGE][D][DE][Title]', ''] as $suffix) {
				$path = "D[CATEGORY][D][$id]$suffix";
				$this->assertContains($path, $_SESSION['Security']['Map']);
				$this->assertStringContainsString('name="SD[' . $security->getSecurityD($path) . ']"', $html);
			}
			foreach (['doors', 'title'] as $attributeId) {
				foreach (['[Active]', ''] as $suffix) {
					$path = "D[CATEGORY][D][$id][ATTRIBUTE][D][$attributeId]$suffix";
					$this->assertContains($path, $_SESSION['Security']['Map']);
					$this->assertStringContainsString('name="SD[' . $security->getSecurityD($path) . ']"', $html);
				}
				foreach (['[Required]', ''] as $suffix) {
					$path = "D[CATEGORY][D][$id][ATTRIBUTE][D][doors][PROPERTY][D][count]$suffix";
					$this->assertContains($path, $_SESSION['Security']['Map']);
					$this->assertStringContainsString('name="SD[' . $security->getSecurityD($path) . ']"', $html);
				}
			}
		}
		$resolved = $security->resolveSecureData([$security->getSecurityD('D[CATEGORY][D][123456][ParentId]') => 'main']);
		$this->assertSame('main', $resolved['CATEGORY']['D']['123456']['ParentId']);
		$resolved = $security->resolveSecureData([$security->getSecurityD('D[CATEGORY][D][123456][ATTRIBUTE][D][doors][Active]') => '0']);
		$this->assertSame('0', $resolved['CATEGORY']['D']['123456']['ATTRIBUTE']['D']['doors']['Active']);
		$resolved = $security->resolveSecureData([$security->getSecurityD('D[CATEGORY][D][123456][ATTRIBUTE][D][doors][PROPERTY][D][count][Required]') => '1']);
		$this->assertSame('1', $resolved['CATEGORY']['D']['123456']['ATTRIBUTE']['D']['doors']['PROPERTY']['D']['count']['Required']);
	}

	public function testDraftIdMustBeNumericAndNotInUse(): void {
		foreach (['main', 'cars', '../file', '12345678901'] as $id) {
			$C = $this->C;
			$D = [];
			$R = ['CategoryDraftId' => $id];
			$F = [];
			include __DIR__ . '/../system/admin__categorie.list.php';
			$this->assertArrayNotHasKey('CategoryNewId', $R);
		}
	}
}
