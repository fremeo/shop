<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use fremeo\core\File;
use fremeo\core\LanguageVariable;
use fremeo\core\Link;
use fremeo\core\Security;
use fremeo\core\Template;
use phploader\CData;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class AdminArticleEditTest extends TestCase {
	private string $tmp;
	private Container $C;
	private ?string $method;
	private array $get;

	protected function setUp(): void {
		$this->tmp = sys_get_temp_dir() . '/fremeo_shop_article_edit_' . bin2hex(random_bytes(6));
		mkdir($this->tmp);
		$this->method = $_SERVER['REQUEST_METHOD'] ?? null;
		$this->get = $_GET;
		$this->C = new Container();
		$db = new CData(['DB' => ['FILENAME' => $this->tmp . '/data.db', 'FILENAME_C' => $this->tmp . '/cache.db']]);
		$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		$this->C->set('CData', $db, 'fremeo/shop');
		$this->C->set('Link', new Link($db), 'fremeo/shop');
	}

	protected function tearDown(): void {
		if ($this->method === null) unset($_SERVER['REQUEST_METHOD']);
		else $_SERVER['REQUEST_METHOD'] = $this->method;
		$_GET = $this->get;
		unset($this->C['fremeo/shop']['Link'], $this->C['fremeo/shop']['CData']);
		if (isset($this->C['fremeo/core'])) unset($this->C['fremeo/core']['CData']);
		unset($this->C);
		gc_collect_cycles();
		(new Filesystem())->remove($this->tmp);
	}

	private function page(array $data, array $route, string $method = 'GET'): array {
		$_SERVER['REQUEST_METHOD'] = $method;
		$C = $this->C;
		$D = $data;
		$R = $route;
		$D['R'] = &$R;
		$F = [];
		include __DIR__ . '/../system/admin__article.edit.php';
		return $D;
	}

	public function testSetCandidatesExcludeArticlesWithVariants(): void {
		$seed['ARTICLE']['D']['parent'] = ['ParentId' => ''];
		$seed['ARTICLE']['D']['variant'] = ['ParentId' => 'parent'];
		$seed['ARTICLE']['D']['single'] = ['Active' => 1, 'ParentId' => ''];
		$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D']['parent-sku']['PROPERTY']['D'] = [
			'Type' => ['Value' => 'Sku'], 'Value' => ['Value' => 'PARENT-SKU'],
		];
		$seed['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D']['variant-sku']['PROPERTY']['D'] = [
			'Type' => ['Value' => 'Sku'], 'Value' => ['Value' => 'VARIANT-SKU'],
		];
		$seed['ARTICLE']['D']['single']['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'Type' => ['Value' => 'Sku'], 'Value' => ['Value' => 'SKU-123'],
		];
		$seed['ARTICLE']['D']['single']['ATTRIBUTE']['D']['Title']['ITEM']['D'][0]['PROPERTY']['D']['Title']['LANGUAGE']['D']['DE']['Value'] = 'Einzelartikel';
		$seed['ARTICLE']['D']['single']['ATTRIBUTE']['D']['Price']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'Type' => ['Value' => 'regular'], 'Amount' => ['Value' => '3.50'],
		];
		$seed['ARTICLE']['D']['single']['ATTRIBUTE']['D']['Inventory']['ITEM']['D'][0]['PROPERTY']['D'] = [
			'Type' => ['Value' => 'internal'], 'Stock' => ['Value' => '4'],
		];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$result = $this->page([], ['Id' => 'parent']);
		$this->assertArrayNotHasKey('parent', $result['R']['ArticleSetCandidates']);
		$this->assertArrayHasKey('variant', $result['R']['ArticleSetCandidates']);
		$this->assertSame('VARIANT-SKU', $result['R']['ArticleSetCandidates']['variant']['sku']);
		$this->assertSame('SKU-123', $result['R']['ArticleSetCandidates']['single']['sku']);
		$this->assertSame('Einzelartikel', $result['R']['ArticleSetCandidates']['single']['title']);
		$this->assertSame('3,50', $result['R']['ArticleSetCandidates']['single']['price']);
		$this->assertSame('4', $result['R']['ArticleSetCandidates']['single']['stock']);
		$this->assertTrue($result['R']['ArticleSetCandidates']['single']['active']);
	}

	public function testSetRejectsParentReferencesAndSavesSingleArticles(): void {
		$seed['ATTRIBUTE']['D']['ArticleSet'] = ['Active' => 1, 'PROPERTY' => ['D' => [
			'ArticleId' => ['Active' => 1], 'Stock' => ['Active' => 1],
		]]];
		$seed['ARTICLE']['D']['parent'] = ['ParentId' => ''];
		$seed['ARTICLE']['D']['variant'] = ['ParentId' => 'parent'];
		$seed['ARTICLE']['D']['single'] = ['ParentId' => ''];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$change = ['ACTION' => 'save'];
		$change['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['ArticleSet']['ITEM']['D']['set1']['PROPERTY']['D'] = [
			'ArticleId' => ['Value' => 'parent'], 'Stock' => ['Value' => '2'],
		];
		$result = $this->page($change, ['Id' => 'parent'], 'POST');
		$this->assertSame('set_article', $result['R']['ArticleEditError']);
		$this->assertArrayNotHasKey('ArticleSet', $result['ARTICLE']['D']['variant']['ATTRIBUTE']['D'] ?? []);
		$change['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['ArticleSet']['ITEM']['D']['set1']['PROPERTY']['D']['ArticleId']['Value'] = 'single';
		$result = $this->page($change, ['Id' => 'parent'], 'POST');
		$this->assertArrayNotHasKey('ArticleEditError', $result['R']);
		$this->assertSame('single', $result['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['ArticleSet']['ITEM']['D']['set1']['PROPERTY']['D']['ArticleId']['Value']);
		$remove = ['ACTION' => 'save'];
		$remove['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['ArticleSet']['ITEM']['D']['set1'] = '__DELETE__';
		$result = $this->page($remove, ['Id' => 'parent'], 'POST');
		$this->assertArrayNotHasKey('ArticleEditError', $result['R']);
		$this->assertArrayNotHasKey('set1', $result['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['ArticleSet']['ITEM']['D'] ?? []);
	}

	public function testSetLimitsIncludeInheritedItems(): void {
		$seed['ATTRIBUTE']['D']['ArticleSet'] = ['Active' => 1, 'ItemMax' => 1, 'PROPERTY' => ['D' => [
			'ArticleId' => ['Active' => 1], 'Stock' => ['Active' => 1],
		]]];
		$seed['ARTICLE']['D']['parent'] = ['ParentId' => ''];
		$seed['ARTICLE']['D']['variant'] = ['ParentId' => 'parent'];
		$seed['ARTICLE']['D']['single'] = ['ParentId' => ''];
		$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['ArticleSet']['ITEM']['D']['base']['PROPERTY']['D']['ArticleId']['Value'] = 'single';
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$change['ACTION'] = 'save';
		$change['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['ArticleSet']['ITEM']['D']['own']['PROPERTY']['D']['ArticleId']['Value'] = 'single';
		$result = $this->page($change, ['Id' => 'parent'], 'POST');
		$this->assertSame('limits', $result['R']['ArticleEditError']);
		$this->assertArrayNotHasKey('ArticleSet', $result['ARTICLE']['D']['variant']['ATTRIBUTE']['D'] ?? []);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testSetTableRendersInheritedAndOwnItemsWithSecureFields(): void {
		$seed['ATTRIBUTE']['D']['ArticleSet'] = ['Active' => 1, 'PROPERTY' => ['D' => [
			'ArticleId' => ['Active' => 1, 'FieldType' => 'text'], 'Stock' => ['Active' => 1, 'FieldType' => 'number'],
			'Unit' => ['Active' => 1, 'FieldType' => 'select', 'Enum' => '["C62|Stück","MTR|m"]'],
		]]];
		$seed['PRODUCT_TYPE']['D']['main']['ATTRIBUTE']['D']['ArticleSet'] = ['Active' => 1];
		$seed['ARTICLE']['D']['parent'] = ['ParentId' => '', 'ProductTypeId' => 'main'];
		$seed['ARTICLE']['D']['variant'] = ['ParentId' => 'parent'];
		$seed['ARTICLE']['D']['single'] = ['ParentId' => ''];
		$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['ArticleSet']['ITEM']['D']['base']['PROPERTY']['D'] = [
			'ArticleId' => ['Value' => 'single'], 'Stock' => ['Value' => '2'], 'Unit' => ['Value' => 'C62'],
		];
		$seed['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['ArticleSet']['ITEM']['D']['own']['PROPERTY']['D'] = [
			'ArticleId' => ['Value' => 'single'], 'Stock' => ['Value' => '3'],
		];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$html = $this->render($this->page([], ['Id' => 'parent']));
		$dom = new \DOMDocument();
		@$dom->loadHTML('<?xml encoding="UTF-8">' . preg_replace('#<script\b[^>]*>.*?</script>#s', '', $html));
		$xpath = new \DOMXPath($dom);
		$section = '//*[@data-set-article="variant"]';
		$this->assertSame(1, $xpath->query('//button[@data-article-tab="set"]')->length);
		$this->assertSame(1, $xpath->query($section . '//*[@data-set-item-id="base" and not(.//*[@data-set-remove])]')->length);
		$this->assertSame(1, $xpath->query($section . '//*[@data-set-item-id="own"]//*[@data-set-remove]')->length);
		$this->assertSame(1, $xpath->query($section . '//template[@data-set-template]')->length);
		$this->assertSame(0, $xpath->query($section . '//template[@data-set-template]//*[@data-set-active]/* | ' . $section . '//template[@data-set-template]//*[@data-set-image]/*')->length);
		$this->assertSame(0, $xpath->query('//*[@data-article-attribute="ArticleSet"]')->length);
		$this->assertContains('D[ARTICLE][D][variant][ATTRIBUTE][D][ArticleSet][ITEM][D][own][PROPERTY][D][ArticleId][Value]', $_SESSION['Security']['Map']);
		$this->assertContains('D[ARTICLE][D][variant][ATTRIBUTE][D][ArticleSet][ITEM][D][base][PROPERTY][D][Stock][Value]', $_SESSION['Security']['Map']);
		$this->assertSame(1, $xpath->query($section . '//*[@data-set-item-id="own"]//option[@value="C62"]')->length);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testSavingCreatesLinksForArticlesAndVariantsWithoutReplacingExistingOnes(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$seed = ['ARTICLE' => ['D' => [
			'parent' => ['ParentId' => ''],
			'red' => ['ParentId' => 'parent'],
			'blue' => ['ParentId' => 'parent'],
			'own' => ['ParentId' => 'parent'],
			'duplicate' => ['ParentId' => 'parent'],
			'existing' => ['ParentId' => 'parent'],
			'untitled' => ['ParentId' => ''],
			'punctuation' => ['ParentId' => ''],
		]]];
		$put = static function (string $id, string $attribute, string $property, string $value, bool $localized = false) use (&$seed): void {
			$node = &$seed['ARTICLE']['D'][$id]['ATTRIBUTE']['D'][$attribute]['ITEM']['D'][0]['PROPERTY']['D'][$property];
			if ($localized) $node['LANGUAGE']['D']['DE']['Value'] = $value;
			else $node['Value'] = $value;
		};
		$put('parent', 'Title', 'Title', 'Schöner Artikel', true);
		$put('parent', 'VarianteGroup', 'VarianteGroup', 'Color|Size');
		$put('red', 'Color', 'Value', 'Rot');
		$put('red', 'Size', 'Value', 'S');
		$put('blue', 'Color', 'Value', 'Blau');
		$put('blue', 'Size', 'Value', 'L');
		$put('own', 'Title', 'Title', 'Eigener Titel', true);
		$put('duplicate', 'Title', 'Title', 'Eigener Titel', true);
		$put('punctuation', 'Title', 'Title', '!!!', true);
		$put('existing', 'Link', 'LinkId', 'existing-link');
		$seed['ARTICLE']['D']['red']['ATTRIBUTE']['D']['Link']['ITEM']['D']['other']['PROPERTY']['D']['Note']['Value'] = 'keep';
		$seed['LINK']['D']['existing-link'] = ['Active' => 1, 'FromURL' => 'existing', 'ToURL' => 'old'];
		$seed['LINK']['D']['occupied'] = ['Active' => 1, 'FromURL' => 'schoner_artikel', 'ToURL' => 'other'];
		$db->set_object($seed);
		$data = $this->page(['ACTION' => 'save', 'ARTICLE' => ['D' => ['parent' => ['Active' => 1]]]], ['Id' => 'parent'], 'POST');
		$this->assertSame(['Rot', 'S'], $data['R']['ArticleVariantLabels']['red']);
		$this->assertSame(['Blau', 'L'], $data['R']['ArticleVariantLabels']['blue']);
		$html = $this->render($data);
		$this->assertMatchesRegularExpression('/data-article-select="red">[1-9][0-9]* Rot \/ S<\/button>/', $html);
		$this->assertMatchesRegularExpression('/data-article-select="blue">[1-9][0-9]* Blau \/ L<\/button>/', $html);
		$this->assertStringContainsString('class="article-edit-variants"', $html);
		$this->assertStringContainsString('data-article-panel="red" hidden', $html);
		$expected = ['parent' => 'schoner_artikel_1', 'red' => 'schoner_artikel_rot_s',
			'blue' => 'schoner_artikel_blau_l', 'own' => 'eigener_titel', 'duplicate' => 'eigener_titel_1'];
		foreach ($expected as $id => $url) {
			$items = $data['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Link']['ITEM']['D'];
			$item = reset($items);
			$linkId = $item['PROPERTY']['D']['LinkId']['Value'];
			$link = $this->C['fremeo/shop']['Link']->getById($linkId)['LINK']['D'][$linkId];
			$this->assertSame($url, $link['FromURL']);
			parse_str($link['ToURL'], $target);
			$this->assertSame(['Page' => 'frontend__article.details', 'ModuleId' => 'fremeo/shop', 'ArticleId' => $id], $target['R']);
		}
		$this->assertSame('keep', $data['ARTICLE']['D']['red']['ATTRIBUTE']['D']['Link']['ITEM']['D']['other']['PROPERTY']['D']['Note']['Value']);
		$this->assertSame('existing-link', $data['ARTICLE']['D']['existing']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value']);
		$second = $this->page(['ACTION' => 'save'], ['Id' => 'parent'], 'POST');
		foreach ($expected as $id => $url) {
			$first = reset($data['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Link']['ITEM']['D']);
			$again = reset($second['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Link']['ITEM']['D']);
			$this->assertSame($first['PROPERTY']['D']['LinkId']['Value'], $again['PROPERTY']['D']['LinkId']['Value']);
		}
		$C = $this->C;
		$R = ['ArticleId' => 'red'];
		$D = [];
		$F = [];
		include __DIR__ . '/../system/frontend__article.details.php';
		$this->assertSame('red', $D['_ID']);
		$this->assertSame('Schöner Artikel', $R['ArticleDetail']['title']);
		$variants = array_column($R['ArticleDetail']['variants'], 'url', 'id');
		$this->assertSame('schoner_artikel_rot_s', $variants['red']);
		$untitled = $this->page(['ACTION' => 'save'], ['Id' => 'untitled'], 'POST');
		$this->assertArrayNotHasKey('Link', $untitled['ARTICLE']['D']['untitled']['ATTRIBUTE']['D'] ?? []);
		$punctuation = $this->page(['ACTION' => 'save'], ['Id' => 'punctuation'], 'POST');
		$this->assertArrayNotHasKey('Link', $punctuation['ARTICLE']['D']['punctuation']['ATTRIBUTE']['D'] ?? []);
	}

	public function testNewArticleCreatesLinkAfterSave(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$definitions = ['ATTRIBUTE' => ['D' => ['Title' => ['Active' => 1, 'PROPERTY' => ['D' => [
			'Title' => ['Active' => 1, 'I18n' => 1],
		]]]]]];
		$db->set_object($definitions);
		$id = $this->page([], ['ACTION' => 'new'])['_ID'];
		$data = $this->page(['_ID' => $id, 'ACTION' => 'save', 'ARTICLE' => ['D' => [$id => [
			'Active' => 1, 'ATTRIBUTE' => ['D' => ['Title' => ['ITEM' => ['D' => [0 => ['PROPERTY' => ['D' => [
				'Title' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Neuer Artikel']]]],
			]]]]]]]],
		]]]], ['ACTION' => 'new'], 'POST');
		$linkId = $data['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value'];
		$this->assertSame('neuer_artikel', $this->C['fremeo/shop']['Link']->getById($linkId)['LINK']['D'][$linkId]['FromURL']);
	}

	public function testDeletingLinkBranchRemovesOldLinkAndCreatesNewOneOnlyAfterSuccessfulSave(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$service = $this->C['fremeo/shop']['Link'];
		$oldId = $service->createOne('alter_link', 'frontend__article.details', 'fremeo/shop', ['R' => ['ArticleId' => 'parent']]);
		$seed['ARTICLE']['D']['parent']['ParentId'] = '';
		$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Title']['ITEM']['D'][0]['PROPERTY']['D']['Title']['LANGUAGE']['D']['DE']['Value'] = 'Neuer Titel';
		$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value'] = $oldId;
		$db->set_object($seed);
		$delete = ['ACTION' => 'save', 'ARTICLE' => ['D' => ['parent' => ['ATTRIBUTE' => ['D' => [
			'Link' => '__DELETE__', 'unknown' => ['Value' => 'invalid'],
		]]]]]];
		$failed = $this->page($delete, ['Id' => 'parent'], 'POST');
		$this->assertSame('structure', $failed['R']['ArticleEditError']);
		$this->assertNotNull($service->getById($oldId));
		unset($delete['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['unknown']);
		$saved = $this->page($delete, ['Id' => 'parent'], 'POST');
		$this->assertArrayNotHasKey($oldId, $service->getById($oldId)['LINK']['D'] ?? []);
		$newId = $saved['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value'];
		$this->assertSame('neuer_titel', $service->getById($newId)['LINK']['D'][$newId]['FromURL']);
	}

	public function testDeletingLinkItemOrValueAlsoRecreatesItsLink(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$service = $this->C['fremeo/shop']['Link'];
		$seed['ATTRIBUTE']['D']['Link'] = ['Active' => 1, 'PROPERTY' => ['D' => ['LinkId' => ['Active' => 1]]]];
		$seed['ARTICLE']['D']['parent']['ParentId'] = '';
		$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Title']['ITEM']['D'][0]['PROPERTY']['D']['Title']['LANGUAGE']['D']['DE']['Value'] = 'Artikel';
		$db->set_object($seed);
		foreach (['item', 'value'] as $mode) {
			$oldId = $service->createOne('alter_' . $mode, 'frontend__article.details', 'fremeo/shop', ['R' => ['ArticleId' => 'parent']]);
			$existing['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value'] = $oldId;
			$db->set_object($existing);
			$change = $mode === 'item' ? '__DELETE__' : ['PROPERTY' => ['D' => ['LinkId' => ['Value' => '']]]];
			$save = ['ACTION' => 'save'];
			$save['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0] = $change;
			$result = $this->page($save, ['Id' => 'parent'], 'POST');
			$this->assertArrayNotHasKey('ArticleEditError', $result['R']);
			$this->assertArrayNotHasKey($oldId, $service->getById($oldId)['LINK']['D'] ?? []);
			$newId = $result['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value'];
			$this->assertNotSame($oldId, $newId);
			$this->assertNotEmpty($service->getById($newId)['LINK']['D'][$newId] ?? []);
		}
	}

	public function testNewArticleUsesGeneratedIdAndPatternFields(): void {
		$definitions = ['ATTRIBUTE' => ['D' => ['Title' => ['Active' => 1, 'PROPERTY' => ['D' => ['value' => ['Active' => 1]]]]]]];
		$this->C['fremeo/shop']['CData']->set_object($definitions);
		$data = $this->page([], ['ACTION' => 'new']);
		$id = $data['_ID'];
		$this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $id);

		$this->page([
			'_ID' => $id,
			'ACTION' => 'save',
			'ARTICLE' => ['D' => [$id => [
				'Active' => 1,
				'ParentId' => 'forged',
				'UNKNOWN' => 'ignored',
				'ATTRIBUTE' => ['D' => ['Title' => ['ITEM' => ['D' => [0 => ['PROPERTY' => ['D' => ['value' => ['Value' => 'Test']]]]]]]]],
			]]],
		], ['ACTION' => 'new'], 'POST');

		$articleDb = $this->C['fremeo/shop']['CData'];
		$stored = [];
		$filter = ['ARTICLE' => ['W' => [['ID' => $id]], 'ATTRIBUTE' => ['ITEM' => ['PROPERTY' => ['LANGUAGE' => []]]]]];
		$articleDb->get_object($stored, $filter);
		$article = $stored['ARTICLE']['D'][$id] ?? [];
		$this->assertSame('', $article['ParentId']);
		$this->assertEquals(1, $article['Active']);
		$this->assertSame('Test', $article['ATTRIBUTE']['D']['Title']['ITEM']['D'][0]['PROPERTY']['D']['value']['Value']);
		$this->assertArrayNotHasKey('UNKNOWN', $article);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testArticleLinkLoadsWithHashingEnabled(): void {
		$this->seed();
		$security = new Security();
		foreach (['D[_ID]', 'R[Id]'] as $parameter) {
			parse_str('R[Page]=admin__article.edit&R[ModuleId]=fremeo/shop&' . $parameter . '=parent', $_GET);
			$data = $this->page($security->resolveSecureData($_GET['SD'] ?? []), $_GET['R']);
			$html = $this->render($data);
			$this->assertStringContainsString('data-article="parent"', $html);
			$this->assertStringContainsString('data-article="inherited"', $html);
			$this->assertStringContainsString('value="Vater &lt;0&gt;"', $html);
		}
	}

	public function testEditSavesExistingArticleForGetAndPost(): void {
		$C = $this->C;
		$D = ['ARTICLE' => ['D' => [
			'parent' => ['Active' => 1, 'ParentId' => ''],
			'variant' => ['Active' => 1, 'ParentId' => 'parent'],
		]]];
		$C['fremeo/shop']['CData']->set_object($D);

		foreach (['GET' => 0, 'POST' => 1] as $method => $active) {
			$data = $this->page([
				'_ID' => 'parent', 'ACTION' => 'save',
				'ARTICLE' => ['D' => ['parent' => ['Active' => $active]]],
			], [], $method);
			$this->assertArrayHasKey('variant', $data['ARTICLE']['D']);
			$stored = [];
			$filter = ['ARTICLE' => ['W' => [['ID' => 'parent']]]];
			$C['fremeo/shop']['CData']->get_object($stored, $filter);
			$this->assertEquals($active, $stored['ARTICLE']['D']['parent']['Active']);
		}
	}

	public function testArticleListSavesCheckboxChangesForGetAndPost(): void {
		$C = $this->C;
		$D = ['ARTICLE' => ['D' => ['article' => ['Active' => 1, 'ParentId' => '', 'ATTRIBUTE' => ['D' => [
			'ProductMedia' => ['ITEM' => ['D' => ['first' => ['PROPERTY' => ['D' => [
				'Role' => ['Value' => 'main'], 'FileId' => ['Value' => '["admin-picture"]'],
			]]]]]],
		]]]]]];
		$C['fremeo/shop']['CData']->set_object($D);

		foreach (['GET' => 0, 'POST' => 1] as $method => $active) {
			$_SERVER['REQUEST_METHOD'] = $method;
			$D = ['ACTION' => 'save', 'ARTICLE' => ['D' => ['article' => ['Active' => $active]]]];
			$F = [];
			include __DIR__ . '/../system/admin__article.list.php';
			$this->assertArrayNotHasKey('ARTICLE', $F);
			$this->assertSame('admin-picture', $R['ArticleListImages']['article']);
			$stored = [];
			$filter = ['ARTICLE' => ['W' => [['ID' => 'article']]]];
			$C['fremeo/shop']['CData']->get_object($stored, $filter);
			$this->assertEquals($active, $stored['ARTICLE']['D']['article']['Active']);
		}
	}

	private function seed(): void {
		$data = [
			'SETTING' => ['D' => ['Language' => ['Value' => '{"DE":{"Active":1},"EN":{"Active":1}}']]],
			'ATTRIBUTE' => ['D' => [
				'bullet' => ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Bullet <Text>']]], 'PROPERTY' => ['D' => [
					'value' => ['Active' => 1, 'Type' => 'text', 'I18n' => 1],
					'unit' => ['Active' => 1, 'Type' => 'select', 'Enum' => '["cm","mm"]'],
					'flag' => ['Active' => 1, 'Type' => 'checkbox'],
				]]],
				'content' => ['Active' => 1, 'PROPERTY' => ['D' => [
					'html' => ['Active' => 1, 'FieldType' => 'wysiwyg'],
					'notes' => ['Active' => 1, 'FieldType' => 'textarea'],
					'artPic' => ['Active' => 1, 'FieldType' => 'image'],
					'file' => ['Active' => 1, 'FieldType' => 'fileinput'],
				]]],
				'Sku' => ['Active' => 1, 'Type' => 'text'],
				'inactive' => ['Active' => 0, 'PROPERTY' => ['D' => ['value' => ['Active' => 1, 'Type' => 'text']]]],
			]],
			'PRODUCT_TYPE' => ['D' => ['main' => ['ATTRIBUTE' => ['D' => [
				'bullet' => ['Active' => 1], 'content' => ['Active' => 1], 'Sku' => ['Active' => 1],
			]]]]],
			'ARTICLE' => ['D' => [
				'parent' => ['Active' => 1, 'ParentId' => '', 'ProductTypeId' => 'main', 'ATTRIBUTE' => ['D' => [
					'bullet' => ['Value' => 'legacy', 'ITEM' => ['D' => [
						0 => ['PROPERTY' => ['D' => [
							'value' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Vater <0>'], 'EN' => ['Value' => 'Parent']]]],
							'unit' => ['Value' => 'cm'],
						]]],
						1 => ['PROPERTY' => ['D' => ['value' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Zweiter']]]]]]],
					]]],
				]]],
				'inherited' => ['Active' => 1, 'ParentId' => 'parent'],
				'own' => ['Active' => 1, 'ParentId' => 'parent', 'ATTRIBUTE' => ['D' => ['bullet' => ['ITEM' => ['D' => [
					0 => ['PROPERTY' => ['D' => ['value' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => '0']]]]]]],
				]]]]]],
			]],
		];
		$this->C['fremeo/shop']['CData']->set_object($data);
	}

	public function testAttributeBranchDeletionKeepsCategoryAndParentData(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$seed = [
			'ATTRIBUTE' => ['D' => ['size' => ['Active' => 1, 'ItemMin' => 1, 'PROPERTY' => ['D' => [
				'value' => ['Active' => 1, 'Required' => 1, 'FieldType' => 'text'],
			]]]]],
			'PRODUCT_TYPE' => ['D' => ['main' => ['ATTRIBUTE' => ['D' => ['size' => ['Active' => 1]]]]]],
			'ARTICLE' => ['D' => [
				'parent' => ['ParentId' => '', 'ProductTypeId' => 'main', 'ATTRIBUTE' => ['D' => ['size' => ['ITEM' => ['D' => [
					'one' => ['PROPERTY' => ['D' => ['value' => ['Value' => 'parent']]]],
				]]]]]],
				'child' => ['ParentId' => 'parent', 'VariantImageState' => json_encode([
					'ATTRIBUTE][D][size][ITEM][D][one][PROPERTY][D][value][Value' => ['own' => ['image']],
					'ATTRIBUTE][D][other][ITEM][D][one][PROPERTY][D][value][Value' => ['own' => ['other']],
				]), 'ATTRIBUTE' => ['D' => ['size' => ['ITEM' => ['D' => [
					'one' => ['PROPERTY' => ['D' => ['value' => ['Value' => 'child']]]],
				]]]]]],
			]],
		];
		$db->set_object($seed);
		$data = $this->page(['ACTION' => 'save', 'ARTICLE' => ['D' => ['child' => [
			'ATTRIBUTE' => ['D' => ['size' => '__DELETE__']],
		]]]], ['Id' => 'parent'], 'POST');
		$this->assertArrayNotHasKey('ArticleEditError', $data['R']);
		$this->assertArrayNotHasKey('size', $data['ARTICLE']['D']['child']['ATTRIBUTE']['D'] ?? []);
		$this->assertSame('parent', $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['size']['ITEM']['D']['one']['PROPERTY']['D']['value']['Value']);
		$this->assertArrayHasKey('size', $data['R']['ArticleAssignments']['child']);
		$state = json_decode($data['ARTICLE']['D']['child']['VariantImageState'], true);
		$this->assertArrayNotHasKey('ATTRIBUTE][D][size][ITEM][D][one][PROPERTY][D][value][Value', $state);
		$this->assertArrayHasKey('ATTRIBUTE][D][other][ITEM][D][one][PROPERTY][D][value][Value', $state);
		$data = $this->page(['ACTION' => 'save', 'ARTICLE' => ['D' => ['parent' => [
			'ATTRIBUTE' => ['D' => ['size' => '__DELETE__']],
		]]]], ['Id' => 'parent'], 'POST');
		$this->assertArrayNotHasKey('ArticleEditError', $data['R']);
		$this->assertArrayNotHasKey('size', $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D'] ?? []);
		$this->assertArrayHasKey('size', $data['R']['ArticleAttributes']['parent']);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testCategoryAttributesAndRetainedUnassignedAndDeletedValues(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$seed = [
			'ATTRIBUTE' => ['D' => [
				'root' => ['Active' => 1], 'child' => ['Active' => 1], 'other' => ['Active' => 1],
				'old' => ['Active' => 1, 'PROPERTY' => ['D' => ['value' => ['Active' => 1, 'FieldType' => 'text']]]],
			]],
			'PRODUCT_TYPE' => ['D' => [
				'main' => ['ATTRIBUTE' => ['D' => ['root' => ['Active' => 1]]]],
				'a' => ['ParentId' => 'main', 'ATTRIBUTE' => ['D' => ['child' => ['Active' => 1]]]],
				'b' => ['ParentId' => 'main', 'ATTRIBUTE' => ['D' => ['other' => ['Active' => 1]]]],
			]],
			'ARTICLE' => ['D' => ['article' => ['ParentId' => '', 'ProductTypeId' => 'a', 'ATTRIBUTE' => ['D' => [
				'old' => ['ITEM' => ['D' => ['one' => ['PROPERTY' => ['D' => ['value' => ['Value' => 'old']]]]]]],
				'missing' => ['ITEM' => ['D' => ['one' => ['PROPERTY' => ['D' => ['value' => ['Value' => 'lost']]]]]]],
			]]]]],
		];
		$db->set_object($seed);
		$data = $this->page([], ['Id' => 'article']);
		$html = $this->render($data, false);
		$this->assertStringContainsString('data-article-attribute="root"', $html);
		$this->assertStringContainsString('data-article-attribute="child"', $html);
		$this->assertStringNotContainsString('data-article-attribute="other"', $html);
		$this->assertStringContainsString('text-warning', $html);
		$this->assertStringContainsString('Attribut gelöscht', $html);
		$this->assertStringContainsString('value="lost"', $html);
		$document = new \DOMDocument();
		@$document->loadHTML('<?xml encoding="UTF-8">' . $html);
		$this->assertSame(2, (new \DOMXPath($document))->query('//button[@data-remove-attribute]')->length);
		$save = function (string $property, string $value): array {
			return $this->page(['ACTION' => 'save', 'ARTICLE' => ['D' => ['article' => ['ATTRIBUTE' => ['D' => [
				'missing' => ['ITEM' => ['D' => ['one' => ['PROPERTY' => ['D' => [$property => ['Value' => $value]]]]]]],
			]]]]]], ['Id' => 'article'], 'POST');
		};
		$updated = $save('value', 'updated');
		$this->assertArrayNotHasKey('ArticleEditError', $updated['R']);
		$this->assertSame('updated', $updated['ARTICLE']['D']['article']['ATTRIBUTE']['D']['missing']['ITEM']['D']['one']['PROPERTY']['D']['value']['Value']);
		$this->assertSame('structure', $save('new-property', 'forged')['R']['ArticleEditError']);
		$removed = $this->page(['ACTION' => 'save', 'ARTICLE' => ['D' => ['article' => ['ATTRIBUTE' => ['D' => [
			'old' => '__DELETE__', 'missing' => '__DELETE__',
		]]]]]], ['Id' => 'article'], 'POST');
		$this->assertArrayNotHasKey('ArticleEditError', $removed['R']);
		$this->assertArrayNotHasKey('old', $removed['R']['ArticleAttributes']['article']);
		$this->assertArrayNotHasKey('missing', $removed['R']['ArticleAttributes']['article']);
	}

	public function testCategoryInheritanceUsesItemsAndPropertyOverrides(): void {
		$seed = [
			'SETTING' => ['D' => ['Language' => ['Value' => '{"DE":{"Active":1},"EN":{"Active":1}}']]],
			'ATTRIBUTE' => ['D' => ['size' => ['Active' => 1, 'Sort' => 9, 'ItemMin' => 0, 'ItemMax' => 5,
				'PROPERTY' => ['D' => [
					'value' => ['Active' => 1, 'Sort' => 9, 'FieldType' => 'text', 'I18n' => 1, 'Enum' => '["M","L"]'],
					'unit' => ['Active' => 1, 'Sort' => 1, 'FieldType' => 'text'],
				]]], 'other' => ['Active' => 1, 'Sort' => 1]]],
			'PRODUCT_TYPE' => ['D' => [
				'main' => ['Active' => 1, 'ParentId' => '', 'ATTRIBUTE' => ['D' => ['size' => [
					'Active' => 1, 'Sort' => 0, 'ItemMax' => 3, 'PROPERTY' => ['D' => ['value' => ['FieldType' => 'select', 'Required' => 1, 'Enum' => '["19","22"]']]],
				], 'other' => ['Active' => 1, 'Sort' => 10]]]],
				'child' => ['Active' => 1, 'ParentId' => 'main', 'ATTRIBUTE' => ['D' => ['other' => ['Active' => 0], 'size' => [
					'ItemMax' => 2, 'PROPERTY' => ['D' => ['value' => ['I18n' => 0, 'Required' => 0, 'Enum' => '["24"]']]],
				]]]],
			]],
			'ARTICLE' => ['D' => ['parent' => ['Active' => 1, 'ParentId' => '', 'ProductTypeId' => 'child',
				'ATTRIBUTE' => ['D' => ['size' => ['ITEM' => ['D' => ['a' => ['PROPERTY' => ['D' => ['value' => ['Value' => '24']]]]]]]]]],
				'variant' => ['Active' => 1, 'ParentId' => 'parent']]],
		];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$data = $this->page(['_ID' => 'parent'], []);
		$assignment = $data['R']['ArticleAssignments']['parent']['size'];
		$property = $assignment['PROPERTY']['D']['value'];
		$this->assertSame('2', (string)$assignment['ItemMax']);
		$this->assertSame('0', (string)$property['Required']);
		$this->assertSame('0', (string)$property['I18n']);
		$this->assertSame('select', $property['FieldType']);
		$this->assertSame(['size', 'other'], array_keys($data['R']['ArticleAttributes']['parent']));
		$this->assertSame(['unit', 'value'], array_keys($data['R']['ArticleAttributes']['parent']['size']['PROPERTY']['D']));
		$this->assertSame(['24', '19', '22', 'M', 'L'], $data['R']['ArticleEnumOptions']->resolve($seed['ATTRIBUTE']['D']['size']['PROPERTY']['D']['value'], $property, ''));
		$this->assertSame(['24'], $data['R']['ArticleEnumOptions']->resolve(['Enum' => '["M"]'], ['_EnumLayers' => [
			['EnumState' => 'overwrite', 'Enum' => '["19"]'], ['Enum' => '["24"]'],
		]], ''));
		$this->assertSame('2', (string)$data['R']['ArticleAssignments']['variant']['size']['ItemMax']);
		$html = $this->render($data, false);
		$this->assertStringContainsString('D[ARTICLE][D][parent][ATTRIBUTE][D][size][ITEM][D][a][PROPERTY][D][value][Value]', $html);
		$this->assertStringNotContainsString('D[ARTICLE][D][parent][ATTRIBUTE][D][size][ITEM][D][a][PROPERTY][D][value][LANGUAGE]', $html);
		$this->assertStringContainsString('data-max="2"', $html);
		$this->assertStringContainsString('data-add-item', $html);
		$this->assertStringContainsString('data-item-count', $html);
		$this->assertStringContainsString('data-min="0" data-max="2"', $html);
		$this->assertStringNotContainsString('data-article-attribute="other"', $html);
		$data = $this->page(['_ID' => 'parent', 'ACTION' => 'save', 'ARTICLE' => ['D' => ['parent' => [
			'ATTRIBUTE' => ['D' => ['size' => ['ITEM' => ['D' => ['a' => ['PROPERTY' => ['D' => ['value' => ['Value' => '22']]]]]]]]],
		]]]], []);
		$this->assertSame('22', $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['size']['ITEM']['D']['a']['PROPERTY']['D']['value']['Value']);
	}

	public function testMultipleItemsPropertiesAndPartialUpdatesPreserveOtherValues(): void {
		$this->seed();
		$items = [];
		for ($id = 2; $id < 14; $id++) {
			$items[$id] = ['PROPERTY' => ['D' => ['value' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Bullet ' . $id]]]]]]];
		}
		$data = $this->page(['_ID' => 'parent', 'ACTION' => 'save', 'ARTICLE' => ['D' => ['parent' => [
			'ATTRIBUTE' => ['D' => ['bullet' => ['ITEM' => ['D' => $items]]]],
		]]]], []);
		$this->assertCount(14, $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['bullet']['ITEM']['D']);
		$data = $this->page(['_ID' => 'parent', 'ACTION' => 'save', 'ARTICLE' => ['D' => ['parent' => [
			'ATTRIBUTE' => ['D' => ['bullet' => ['ITEM' => ['D' => [0 => ['PROPERTY' => ['D' => [
				'value' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Neu']]]],
				'flag' => ['Value' => '0'],
			]]]]]]]],
		]]]], []);
		$properties = $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['bullet']['ITEM']['D'][0]['PROPERTY']['D'];
		$this->assertSame('Neu', $properties['value']['LANGUAGE']['D']['DE']['Value']);
		$this->assertSame('Parent', $properties['value']['LANGUAGE']['D']['EN']['Value']);
		$this->assertSame('cm', $properties['unit']['Value']);
		$this->assertSame('0', $properties['flag']['Value']);
		$stored = [];
		$filter = ['ARTICLE' => ['ATTRIBUTE' => []]];
		$this->C['fremeo/shop']['CData']->get_object($stored, $filter);
		$this->assertArrayNotHasKey('Value', $stored['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['bullet']);
		$this->assertArrayNotHasKey('ATTRIBUTE', $data['ARTICLE']['D']['inherited']);
	}

	public function testClearedPropertiesDoNotRemainInReloadedData(): void {
		$this->seed();
		$data = $this->page(['_ID' => 'parent', 'ACTION' => 'save', 'ARTICLE' => ['D' => ['own' => [
			'ATTRIBUTE' => ['D' => ['bullet' => ['ITEM' => ['D' => [0 => ['PROPERTY' => ['D' => [
				'value' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => '']]]],
			]]]]]]]],
		]]]], []);
		$property = $data['ARTICLE']['D']['own']['ATTRIBUTE']['D']['bullet']['ITEM']['D'][0]['PROPERTY']['D']['value'];
		$this->assertArrayNotHasKey('Active', $property);
		$this->assertArrayNotHasKey('Value', $property['LANGUAGE']['D']['DE'] ?? []);
	}

	public function testNewItemsKeepSubmittedIdsAndPropertiesTogether(): void {
		$this->seed();
		$items = [];
		for ($row = 3; $row < 16; $row++) {
			$items[$row] = ['PROPERTY' => ['D' => [
				'value' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Neu ' . $row], 'EN' => ['Value' => 'New ' . $row]]]],
				'unit' => ['Value' => 'mm'],
			]]];
		}
		$data = $this->page(['_ID' => 'parent', 'ACTION' => 'save', 'ARTICLE' => ['D' => ['parent' => [
			'ATTRIBUTE' => ['D' => ['bullet' => ['ITEM' => ['D' => $items]]]],
		]]]], []);
		$stored = $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['bullet']['ITEM']['D'];
		$this->assertCount(15, $stored);
		$this->assertSame('Vater <0>', $stored[0]['PROPERTY']['D']['value']['LANGUAGE']['D']['DE']['Value']);
		$this->assertArrayNotHasKey(2, $stored);
		$this->assertSame('Neu 3', $stored[3]['PROPERTY']['D']['value']['LANGUAGE']['D']['DE']['Value']);
		$this->assertSame('New 3', $stored[3]['PROPERTY']['D']['value']['LANGUAGE']['D']['EN']['Value']);
		$this->assertSame('mm', $stored[3]['PROPERTY']['D']['unit']['Value']);
		$this->assertSame('Neu 15', $stored[15]['PROPERTY']['D']['value']['LANGUAGE']['D']['DE']['Value']);
		$this->assertArrayNotHasKey('ATTRIBUTE', $data['ARTICLE']['D']['inherited']);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testTemplateRendersWholeAttributeInheritanceAndSecurePropertyControls(): void {
		$this->seed();
		$data = $this->page(['_ID' => 'parent'], []);
		$data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['content']['ITEM']['D'][0]['PROPERTY']['D']['artPic']['Value'] = 'test-picture';
		$html = $this->render($data);
		$dom = new \DOMDocument();
		@$dom->loadHTML('<?xml encoding="UTF-8">' . preg_replace('#<script\b[^>]*>.*?</script>#s', '', $html));
		$xpath = new \DOMXPath($dom);
		$this->assertSame(1, $xpath->query('//button[@data-article-select="parent" and @aria-current="true"]')->length);
		$this->assertSame(1, $xpath->query('//*[@data-article-panel="parent" and not(@hidden)]')->length);
		$this->assertSame(1, $xpath->query('//*[@data-article-panel="inherited" and @hidden]')->length);
		$this->assertSame(1, $xpath->query('//select[@data-article-language-select]/option[@value="DE"]')->length);
		$this->assertSame(1, $xpath->query('//select[@data-article-language-select]/option[@value="EN"]')->length);
		$this->assertNotSame(0, $xpath->query('//*[@data-article-language="DE" and not(@hidden)]')->length);
		$this->assertNotSame(0, $xpath->query('//*[@data-article-language="EN" and @hidden]')->length);
		$this->assertStringContainsString('Bullet &lt;Text&gt;', $html);
		$this->assertContains('D[ARTICLE][D][parent][ATTRIBUTE][D][bullet][ITEM][D][0][PROPERTY][D][value][LANGUAGE][D][DE][Value]', $_SESSION['Security']['Map']);
		$this->assertSame(1, $xpath->query('//*[@data-article="inherited"]//*[@data-article-attribute="bullet" and @data-inherited="1"]')->length);
		$own = $xpath->query('//*[@data-article="own"]//*[@data-article-attribute="bullet"]')->item(0);
		$this->assertSame('0', $own->getAttribute('data-inherited'));
		$this->assertStringContainsString('Vater', $dom->saveHTML($own));
		$this->assertStringContainsString('Zweiter', $dom->saveHTML($own));
		$this->assertStringNotContainsString('data-article-attribute="inactive"', $html);
		$this->assertSame(1, $xpath->query('//*[@data-article="parent"]//*[@data-article-attribute="bullet"]//*[@data-items]/*[@data-item and @data-item-id="0"]')->length);
		$this->assertSame(1, $xpath->query('//*[@data-article="parent"]//*[@data-article-attribute="content"]//*[@data-items]/*[@data-item]')->length);
		$this->assertStringContainsString('Zweiter', $html);
		$this->assertNotSame(0, $xpath->query('//*[@data-add-item]')->length);
		foreach (['data-add-item' => ['Eintrag hinzufügen', 'fa-plus'], 'data-remove-item' => ['Eintrag entfernen', 'fa-trash']] as $attribute => [$label, $icon]) {
			$buttons = $xpath->query('//button[@' . $attribute . ']');
			$this->assertNotSame(0, $buttons->length);
			foreach ($buttons as $button) {
				$this->assertSame($label, $button->getAttribute('title'));
				$this->assertSame($label, $button->getAttribute('aria-label'));
				$this->assertSame('', trim($button->textContent));
				$this->assertStringContainsString('py-0 px-1', $button->getAttribute('class'));
				$this->assertSame(1, $xpath->query('./i[contains(concat(" ", normalize-space(@class), " "), " ' . $icon . ' ") and @aria-hidden="true"]', $button)->length);
			}
		}
		$this->assertStringNotContainsString('__row__', $html);
		$this->assertStringNotContainsString('data-prefix', $html);
		$this->assertStringNotContainsString('dataset.prefix', $html);
		$this->assertStringNotContainsString('[ITEM][N]', $html);
		$this->assertNotSame(0, $xpath->query('//*[@data-item and @data-item-id="1"]')->length);
		$this->assertSame(0, $xpath->query('//fieldset | //legend | //*[@class="card"]')->length);
		$this->assertSame(0, $xpath->query('//*[@data-article-attribute="Sku"]//input | //*[@data-article-attribute="Sku"]//textarea')->length);
		$this->assertStringContainsString('data-input-editor', $html);
		$content = '//*[@data-article="parent"]//*[@data-article-attribute="content"]//*[@data-items]';
		$this->assertSame(1, $xpath->query($content . '//*[contains(concat(" ", normalize-space(@class), " "), " img-input ")]')->length);
		$this->assertSame(1, $xpath->query('//*[@data-article-attribute="content"]//*[@data-fid="test-picture"]')->length);
		$this->assertSame(1, $xpath->query('//*[@data-fid="test-picture" and @draggable="true"]//button[@title="Entfernen"]')->length);
		$this->assertSame(1, $xpath->query($content . '//*[@data-image-previews and @data-size="64"]')->length);
		$this->assertSame(1, $xpath->query($content . '//template[@data-image-previews]/*[@draggable="true"]/button[@type="button"]')->length);
		$this->assertSame(1, $xpath->query('//*[@data-article-attribute="content"]//input[@data-image-ids=\'["test-picture"]\']')->length);
		$this->assertSame(2, $xpath->query($content . '//input[@type="file"]')->length);
		$this->assertSame(1, $xpath->query('//form[@id="articleEditForm" and @enctype="multipart/form-data"]')->length);
		$this->assertStringContainsString('sandbox="allow-same-origin"', $html);
		$this->assertStringNotContainsString('ArticleFiles', $html);
		$this->assertStringContainsString('form="articleEditForm"', $html);
		$inherited = $xpath->query('//*[@data-article="inherited"]//*[@data-article-attribute="bullet"]')->item(0);
		$this->assertStringContainsString('Vater &lt;0&gt;', $dom->saveHTML($inherited));
		$this->assertNotSame(0, $xpath->query('.//input | .//select | .//textarea', $inherited)->length);
		$this->assertSame(1, $xpath->query('.//input[@placeholder="Vater <0>" and @value=""]', $inherited)->length);
		foreach ($xpath->query('//*[@name and (self::input or self::select or self::textarea)]') as $field) {
			$this->assertMatchesRegularExpression($field->getAttribute('type') === 'file'
				? '/^SD\[[0-9]+\]\[\]$/' : '/^SD\[[0-9]+\]$/', $field->getAttribute('name'));
		}
		$this->assertSame(0, $xpath->query('//input[starts-with(@name,"D[ARTICLE]")] | //textarea[starts-with(@name,"D[ARTICLE]")]')->length);
	}

	public function testVariantEditsInheritUnchangedRequiredPriceProperties(): void {
		$seed = [
			'ATTRIBUTE' => ['D' => ['Price' => ['Active' => 1, 'ItemMin' => 1, 'ItemMax' => 2, 'PROPERTY' => ['D' => [
				'Type' => ['Active' => 1, 'Required' => 1, 'FieldType' => 'select', 'Enum' => '["regular","rrp"]'],
				'Amount' => ['Active' => 1, 'Required' => 1, 'FieldType' => 'number'],
				'Currency' => ['Active' => 1, 'Required' => 1, 'FieldType' => 'select', 'Enum' => '["eur","usd"]'],
				'Tags' => ['Active' => 1, 'FieldType' => 'multiselect', 'Enum' => '["a","b"]'],
				'Date' => ['Active' => 1, 'FieldType' => 'datetime'],
			]]]]],
			'ARTICLE' => ['D' => [
				'parent' => ['ParentId' => '', 'ATTRIBUTE' => ['D' => ['Price' => ['ITEM' => ['D' => [
					'p1' => ['PROPERTY' => ['D' => ['Type' => ['Value' => 'regular'], 'Amount' => ['Value' => '20'], 'Currency' => ['Value' => 'eur'], 'Tags' => ['Value' => 'a'], 'Date' => ['Value' => '1700000000']]]],
					'p2' => ['PROPERTY' => ['D' => ['Type' => ['Value' => 'rrp'], 'Amount' => ['Value' => '30'], 'Currency' => ['Value' => 'eur']]]],
				]]]]]],
				'variant' => ['ParentId' => 'parent'],
			]],
		];
		$db = $this->C['fremeo/shop']['CData'];
		$db->set_object($seed);
		$data = $this->page(['_ID' => 'parent'], []);
		$html = $this->render($data);
		$path = 'D[ARTICLE][D][variant][ATTRIBUTE][D][Price][ITEM][D][p1][PROPERTY][D][Amount][Value]';
		$hash = array_search($path, $_SESSION['Security']['Map'], true);
		$this->assertNotSame(false, $hash);
		$dom = new \DOMDocument();
		@$dom->loadHTML('<?xml encoding="UTF-8">' . preg_replace('#<script\b[^>]*>.*?</script>#s', '', $html));
		$xpath = new \DOMXPath($dom);
		$this->assertSame(1, $xpath->query('//input[@name="SD[' . $hash . ']" and @placeholder="20" and @value=""]')->length);
		$update = $this->C['Security']->resolveSecureData([$hash => '15']);
		$update['_ID'] = 'parent';
		$update['ACTION'] = 'save';
		$saved = $this->page($update, [], 'POST');
		$this->assertArrayNotHasKey('ArticleEditError', $saved['R']);
		$price = $saved['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['Price']['ITEM']['D']['p1']['PROPERTY']['D'];
		$this->assertSame('15', $price['Amount']['Value']);
		$this->assertArrayNotHasKey('Type', $price);
		$this->assertArrayNotHasKey('Currency', $price);
		$html = $this->render($this->page(['_ID' => 'parent'], []), false);
		$this->assertStringContainsString('data-item-id="p2"', $html);
		$this->assertStringContainsString('regular', $html);
		$this->assertStringContainsString('eur', $html);
		$clear = ['_ID' => 'parent', 'ACTION' => 'save', 'ARTICLE' => ['D' => ['variant' => [
			'ATTRIBUTE' => ['D' => ['Price' => ['ITEM' => ['D' => ['p1' => ['PROPERTY' => ['D' => ['Amount' => ['Value' => '']]]]]]]]],
		]]]];
		$this->assertArrayNotHasKey('ArticleEditError', $this->page($clear, [], 'POST')['R']);
		$html = $this->render($this->page(['_ID' => 'parent'], []), false);
		$this->assertStringContainsString('placeholder="20"', $html);
		$this->assertStringNotContainsString('D[ARTICLE][D][variant][ATTRIBUTE][D][Price][ITEM][D][p1][PROPERTY][D][Tags][Value]', $html);
		$this->assertStringNotContainsString('D[ARTICLE][D][variant][ATTRIBUTE][D][Price][ITEM][D][p1][PROPERTY][D][Date][Value]', $html);
		$parentUpdate['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Price']['ITEM']['D']['p1']['PROPERTY']['D']['Amount']['Value'] = '25';
		$db->set_object($parentUpdate);
		$html = $this->render($this->page(['_ID' => 'parent'], []), false);
		$this->assertStringContainsString('placeholder="25"', $html);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testMultipartAttributesAppendIdsAndRegisterFilesInShop(): void {
		$this->seed();
		$oldId = md5('old');
		$seed = ['ARTICLE' => ['D' => ['parent' => ['ATTRIBUTE' => ['D' => ['content' => [
			'ITEM' => ['D' => [0 => ['PROPERTY' => ['D' => ['artPic' => ['Value' => json_encode([$oldId])]]]]]],
		]]]]]]];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$html = $this->render($this->page(['_ID' => 'parent'], []));
		$C = $this->C;
		$C->set('Filesystem', new Filesystem());
		$C->set('File', new class($C, 'fremeo/shop') extends File {
			protected function isUpload(string $tmp): bool { return is_file($tmp); }
		}, 'fremeo/shop');
		$cwd = getcwd();
		$previousFiles = $_FILES;
		try {
			chdir($this->tmp);
			$_FILES = [];
			foreach (['artPic' => 'photo.png', 'file' => 'guide.pdf'] as $property => $filename) {
				$path = "D[ARTICLE][D][parent][ATTRIBUTE][D][content][ITEM][D][0][PROPERTY][D][$property][Value]";
				$hash = array_search($path, $_SESSION['Security']['Map'], true);
				$this->assertNotFalse($hash);
				$this->assertStringContainsString("name=\"SD[$hash][]\"", $html);
				$tmp = $this->tmp . '/' . $filename;
				file_put_contents($tmp, $filename);
				$_FILES['SD']['name'][$hash] = [$filename];
				$_FILES['SD']['tmp_name'][$hash] = [$tmp];
				$_FILES['SD']['error'][$hash] = [UPLOAD_ERR_OK];
			}
			$data = $this->page(['ACTION' => 'save'], ['Id' => 'parent'], 'POST');
			$this->assertArrayNotHasKey('ArticleEditError', $data['R']);
			$props = $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['content']['ITEM']['D'][0]['PROPERTY']['D'];
			$this->assertSame([$oldId, md5('photo.png')], json_decode($props['artPic']['Value'], true));
			$this->assertSame([md5('guide.pdf')], json_decode($props['file']['Value'], true));
			$F = ['FILE' => []];
			$C['fremeo/shop']['CData']->get_object($files, $F);
			foreach (['photo.png', 'guide.pdf'] as $filename) {
				$id = md5($filename);
				$ext = pathinfo($filename, PATHINFO_EXTENSION);
				$this->assertStringEqualsFile("data/fremeo~shop/file/$id.$ext", $filename);
				$this->assertSame($ext, $files['FILE']['D'][$id]['Extension']);
			}

			$imagePath = 'D[ARTICLE][D][parent][ATTRIBUTE][D][content][ITEM][D][0][PROPERTY][D][artPic][Value]';
			$imageHash = array_search($imagePath, $_SESSION['Security']['Map'], true);
			$imageId = md5('photo.png');
			$newNames = ['first.png', 'last.png'];
			foreach ($newNames as $filename) file_put_contents($this->tmp . '/' . $filename, $filename);
			$_FILES = ['SD' => [
				'name' => [$imageHash => $newNames],
				'tmp_name' => [$imageHash => array_map(fn ($name) => $this->tmp . '/' . $name, $newNames)],
				'error' => [$imageHash => [UPLOAD_ERR_OK, UPLOAD_ERR_OK]],
			]];
			$update = $C['Security']->resolveSecureData([$imageHash => json_encode([0, $imageId, 1, $oldId])]);
			$data = $this->page(['ACTION' => 'save'] + $update, ['Id' => 'parent'], 'POST');
			$this->assertArrayNotHasKey('ArticleEditError', $data['R']);
			$props = $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['content']['ITEM']['D'][0]['PROPERTY']['D'];
			$mixedIds = [md5('first.png'), $imageId, md5('last.png'), $oldId];
			$this->assertSame($mixedIds, json_decode($props['artPic']['Value'], true));

			$status = http_response_code();
			try {
				foreach ([[0, $imageId], [0, 0], [0, 3], [0, 1, 'not-a-current-reference']] as $invalidOrder) {
					$update = $C['Security']->resolveSecureData([$imageHash => json_encode($invalidOrder)]);
					$data = $this->page(['ACTION' => 'save'] + $update, ['Id' => 'parent'], 'POST');
					$this->assertSame('structure', $data['R']['ArticleEditError']);
					$this->assertSame(422, http_response_code());
					$props = $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['content']['ITEM']['D'][0]['PROPERTY']['D'];
					$this->assertSame($mixedIds, json_decode($props['artPic']['Value'], true));
				}
			} finally {
				http_response_code($status ?: 200);
			}
			$_FILES = ['SD' => [
				'name' => [$imageHash => ['guide.pdf']],
				'tmp_name' => [$imageHash => [$this->tmp . '/guide.pdf']],
				'error' => [$imageHash => [UPLOAD_ERR_OK]],
			]];
			$status = http_response_code();
			try {
				$data = $this->page(['ACTION' => 'save'], ['Id' => 'parent'], 'POST');
				$this->assertSame('upload', $data['R']['ArticleEditError']);
				$this->assertSame(422, http_response_code());
				$props = $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['content']['ITEM']['D'][0]['PROPERTY']['D'];
				$this->assertSame($mixedIds, json_decode($props['artPic']['Value'], true));
			} finally {
				http_response_code($status ?: 200);
			}

			$_FILES = [];
			foreach ([[$imageId, $oldId], [$imageId], []] as $orderedIds) {
				$update = $C['Security']->resolveSecureData([$imageHash => json_encode($orderedIds)]);
				$data = $this->page(['ACTION' => 'save'] + $update, ['Id' => 'parent'], 'POST');
				$this->assertArrayNotHasKey('ArticleEditError', $data['R']);
				$props = $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['content']['ITEM']['D'][0]['PROPERTY']['D'];
				$this->assertSame($orderedIds, json_decode($props['artPic']['Value'], true));
				$this->assertSame([md5('guide.pdf')], json_decode($props['file']['Value'], true));
			}
			$files = [];
			$C['fremeo/shop']['CData']->get_object($files, $F);
			$this->assertFileExists("data/fremeo~shop/file/$imageId.png");
			$this->assertArrayHasKey($imageId, $files['FILE']['D']);
		} finally {
			$_FILES = $previousFiles;
			chdir($cwd);
		}
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testVariantImagesFollowEnumModeAndKeepParentExclusions(): void {
		$this->seed();
		$shop = $this->C['fremeo/shop'];
		$field = 'D[ARTICLE][D][inherited][ATTRIBUTE][D][content][ITEM][D][0][PROPERTY][D][artPic][Value]';
		$parentImagePath = & $seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['content']['ITEM']['D'][0]['PROPERTY']['D']['artPic'];
		$parentImagePath = ['Value' => '["father-a","father-b"]'];
		$seed['ARTICLE']['D']['parent']['ProductTypeId'] = 'main';
		$property = & $seed['PRODUCT_TYPE']['D']['main']['ATTRIBUTE']['D']['content']['PROPERTY']['D']['artPic'];
		$property = ['EnumState' => 'append'];
		$seed['PRODUCT_TYPE']['D']['main']['Active'] = 1;
		$shop['CData']->set_object($seed);
		$read = function (array $expected) use ($field): array {
			$data = $this->page(['_ID' => 'parent'], []);
			$html = $this->render($data);
			$dom = new \DOMDocument();
			@$dom->loadHTML($html);
			$xpath = new \DOMXPath($dom);
			$input = $xpath->query('//*[@data-article="inherited"]//*[@data-article-attribute="content"]//input[@data-image-ids]')->item(0);
			$this->assertNotNull($input);
			$this->assertSame($expected, json_decode($input->getAttribute('value'), true));
			$this->assertSame($field, $_SESSION['Security']['Map'][substr($input->getAttribute('name'), 3, -1)]);
			return $data;
		};
		$read(['father-a', 'father-b']);
		$hash = array_search($field, $_SESSION['Security']['Map'], true);
		$this->C->set('Filesystem', new Filesystem());
		$this->C->set('File', new class($this->C, 'fremeo/shop') extends File {
			protected function isUpload(string $tmp): bool { return is_file($tmp); }
		}, 'fremeo/shop');
		$cwd = getcwd();
		$previousFiles = $_FILES;
		$own = md5('variant image');
		try {
			chdir($this->tmp);
			$tmp = $this->tmp . '/variant.png';
			file_put_contents($tmp, 'variant image');
			$_FILES = ['SD' => [
				'name' => [$hash => ['variant.png']],
				'tmp_name' => [$hash => [$tmp]],
				'error' => [$hash => [UPLOAD_ERR_OK]],
			]];
			$update = $this->C['Security']->resolveSecureData([$hash => '[0,"father-b"]']);
			$data = $this->page(['ACTION' => 'save'] + $update, ['Id' => 'parent'], 'POST');
			$this->assertArrayNotHasKey('ArticleEditError', $data['R']);
			$this->assertArrayNotHasKey('ATTRIBUTE', $data['ARTICLE']['D']['inherited']);
			$this->assertFileExists("data/fremeo~shop/file/$own.png");
			$read([$own, 'father-b']);
			$parentImagePath['Value'] = '["father-a","father-b","father-c"]';
			$shop['CData']->set_object($seed);
			$read([$own, 'father-b', 'father-c']);

			$_FILES = [];
			$update = $this->C['Security']->resolveSecureData([$hash => '[]']);
			$data = $this->page(['ACTION' => 'save'] + $update, ['Id' => 'parent'], 'POST');
			$this->assertArrayNotHasKey('ArticleEditError', $data['R']);
			$this->assertSame($parentImagePath['Value'], $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['content']['ITEM']['D'][0]['PROPERTY']['D']['artPic']['Value']);
			$this->assertFileExists("data/fremeo~shop/file/$own.png");
			$read([]);
			$parentImagePath['Value'] = '["father-a","father-b","father-c","father-d"]';
			$shop['CData']->set_object($seed);
			$read(['father-d']);

			$variantImage['ARTICLE']['D']['own']['ATTRIBUTE']['D']['content']['ITEM']['D'][0]['PROPERTY']['D']['artPic']['Value'] = '["variant-own"]';
			$shop['CData']->set_object($variantImage);
			$ownField = str_replace('[inherited]', '[own]', $field);
			foreach (['prepend' => ['father-a', 'father-b', 'father-c', 'father-d', 'variant-own'], 'overwrite' => ['variant-own'], '__DELETE__' => ['variant-own']] as $mode => $expected) {
				$property['EnumState'] = $mode;
				$shop['CData']->set_object($seed);
				$data = $this->page(['_ID' => 'parent'], []);
				$override = $data['R']['ArticleAssignments']['own']['content']['PROPERTY']['D']['artPic'];
				$this->assertSame($expected, $data['R']['ArticleEnumOptions']->imageField($ownField, '', $override['EnumState'] ?? '')['ids']);
			}
		} finally {
			$_FILES = $previousFiles;
			chdir($cwd);
		}
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testHashedPropertyNamesResolveAndSaveWithoutAnArticlePrefix(): void {
		$this->seed();
		$html = $this->render($this->page(['_ID' => 'parent'], []));
		$path = 'D[ARTICLE][D][parent][ATTRIBUTE][D][bullet][ITEM][D][0][PROPERTY][D][value][LANGUAGE][D][DE][Value]';
		$hash = array_search($path, $_SESSION['Security']['Map'], true);
		$this->assertNotFalse($hash);
		$this->assertStringContainsString('name="SD[' . $hash . ']"', $html);
		$this->assertStringNotContainsString("registerSecurityD('D[ARTICLE]')", $html);
		$data = $this->C['Security']->resolveSecureData([$hash => 'Gehasht gespeichert']);
		$data['ACTION'] = 'save';
		$stored = $this->page($data, ['Id' => 'parent'], 'POST');
		$property = $stored['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['bullet']['ITEM']['D'][0]['PROPERTY']['D']['value'];
		$this->assertSame('Gehasht gespeichert', $property['LANGUAGE']['D']['DE']['Value']);
		$this->assertSame('Parent', $property['LANGUAGE']['D']['EN']['Value']);
		$this->assertSame('Zweiter', $stored['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['bullet']['ITEM']['D'][1]['PROPERTY']['D']['value']['LANGUAGE']['D']['DE']['Value']);
		$this->assertArrayNotHasKey('ATTRIBUTE', $stored['ARTICLE']['D']['inherited']);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testDisabledHashingKeepsFullPatternNames(): void {
		$this->seed();
		$html = $this->render($this->page(['_ID' => 'parent'], []), false);
		$this->assertStringContainsString('name="D[ARTICLE][D][parent][ATTRIBUTE][D][bullet][ITEM][D][0][PROPERTY][D][value][LANGUAGE][D][DE][Value]"', $html);
		$this->assertStringContainsString('name="D[ARTICLE][D][parent][ATTRIBUTE][D][content][ITEM][D][0][PROPERTY][D][notes][Value]"', $html);
		$this->assertStringContainsString('[ITEM][D][1]', $html);
		$this->assertStringNotContainsString('name="SD[', $html);
		$this->assertStringNotContainsString('data-prefix', $html);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testAttributeOrderUsesNearestCategorySortAndGermanTitle(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$data = [
			'ATTRIBUTE' => ['D' => [
				'a' => ['Active' => 1, 'Sort' => 20, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Zebra']]]],
				'b' => ['Active' => 1, 'Sort' => 5, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Äpfel']]]],
				'c' => ['Active' => 1, 'Sort' => 2, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Birne']]]],
				'd' => ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Ohne Sortierung']]]],
				'e' => ['Active' => 1, 'Sort' => 0, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Ananas']]]],
				'f' => ['Active' => 1, 'Sort' => 5, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'AbcdeZ']]]],
				'g' => ['Active' => 1, 'Sort' => 5, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'AbcdeA']]]],
			]],
			'PRODUCT_TYPE' => ['D' => [
				'root' => ['ATTRIBUTE' => ['D' => [
					'a' => ['Active' => 1, 'Sort' => 1], 'b' => ['Active' => 1, 'Sort' => 4],
					'c' => ['Active' => 1], 'd' => ['Active' => 1], 'e' => ['Active' => 1],
					'f' => ['Active' => 1], 'g' => ['Active' => 1],
				]]],
				'child' => ['ParentId' => 'root', 'ATTRIBUTE' => ['D' => [
					'a' => ['Sort' => -1], 'b' => ['Sort' => 0],
				]]],
			]],
			'ARTICLE' => ['D' => [
				'parent' => ['ParentId' => '', 'ProductTypeId' => 'child'],
				'variant' => ['ParentId' => 'parent'],
				'own' => ['ParentId' => 'parent', 'ProductTypeId' => 'root'],
				'no-category' => ['Active' => 1],
			]],
		];
		$db->set_object($data);
		$result = $this->page([], ['Id' => 'parent']);
		$this->assertSame(['a', 'e', 'b', 'c', 'g', 'f', 'd'], array_keys($result['R']['ArticleAttributes']['parent']));
		$this->assertSame(['a', 'e', 'b', 'c', 'g', 'f', 'd'], array_keys($result['R']['ArticleAttributes']['variant']));
		$this->assertSame(['e', 'a', 'c', 'b', 'g', 'f', 'd'], array_keys($result['R']['ArticleAttributes']['own']));
		$html = $this->render($result, false);
		$document = new \DOMDocument();
		@$document->loadHTML($html);
		$xpath = new \DOMXPath($document);
		foreach (['parent', 'variant', 'own'] as $id) {
			$rows = $xpath->query('//table[@data-article="' . $id . '"]//tr[@data-article-attribute]');
			$ids = [];
			foreach ($rows as $row) $ids[] = $row->getAttribute('data-article-attribute');
			$this->assertSame(array_keys($result['R']['ArticleAttributes'][$id]), $ids);
		}
		$unscoped = $this->page([], ['Id' => 'no-category']);
		$this->assertSame([], array_keys($unscoped['R']['ArticleAttributes']['no-category']));
		$reset = ['PRODUCT_TYPE' => ['D' => ['child' => ['ATTRIBUTE' => ['D' => ['a' => ['Sort' => '']]]]]]];
		$db->set_object($reset);
		$reloaded = $this->page([], ['Id' => 'parent']);
		$this->assertSame(['e', 'b', 'a', 'c', 'g', 'f', 'd'], array_keys($reloaded['R']['ArticleAttributes']['parent']));
	}

	public function testAttributeOrderPrioritizesRoleBeforeSortAndTitle(): void {
		$seed['ATTRIBUTE']['D'] = [
			'core-later' => ['Active' => 1, 'Role' => 'Core', 'Sort' => 9, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Zebra']]]],
			'core-earlier' => ['Active' => 1, 'Role' => 'Core', 'Sort' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Birne']]]],
			'spec-first' => ['Active' => 1, 'Role' => 'Spec', 'Sort' => -5, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Äpfel']]]],
			'spec-unsorted' => ['Active' => 1, 'Role' => 'Spec', 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Ananas']]]],
			'unclassified' => ['Active' => 1, 'Sort' => -10],
		];
		foreach (array_keys($seed['ATTRIBUTE']['D']) as $id) $seed['PRODUCT_TYPE']['D']['main']['ATTRIBUTE']['D'][$id] = ['Active' => 1];
		$seed['PRODUCT_TYPE']['D']['main']['ATTRIBUTE']['D']['core-later']['Sort'] = 0;
		$seed['ARTICLE']['D']['parent'] = ['ParentId' => '', 'ProductTypeId' => 'main'];
		$seed['ARTICLE']['D']['variant'] = ['ParentId' => 'parent'];
		$this->C['fremeo/shop']['CData']->set_object($seed);
		$data = $this->page([], ['Id' => 'parent']);
		$expected = ['core-later', 'core-earlier', 'spec-first', 'spec-unsorted', 'unclassified'];
		$this->assertSame($expected, array_keys($data['R']['ArticleAttributes']['parent']));
		$this->assertSame($expected, array_keys($data['R']['ArticleAttributes']['variant']));
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testCategoryRulesAndItemValuePaths(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$seed = [
			'SETTING' => ['D' => ['Language' => ['Value' => '{"DE":{"Active":1},"EN":{"Active":1}}']]],
			'ATTRIBUTE' => ['D' => [
				'title' => ['Active' => 1, 'PROPERTY' => ['D' => ['value' => ['FieldType' => 'text', 'I18n' => 1]]]],
				'size' => ['Active' => 1, 'PROPERTY' => ['D' => [
					'value' => ['FieldType' => 'text', 'Enum' => '["M","L","XL"]'],
					'hidden' => ['FieldType' => 'text'],
				]]],
				'detail' => ['Active' => 1, 'PROPERTY' => ['D' => ['value' => ['FieldType' => 'number']]]],
				'unassigned' => ['Active' => 1],
			]],
			'ARTICLE' => ['D' => [
				'parent' => ['ParentId' => '', 'ProductTypeId' => 'electronics'],
				'variant' => ['ParentId' => 'parent'],
			]],
		];
		$seed['PRODUCT_TYPE']['D']['electronics'] = [
			'Active' => 1, 'ATTRIBUTE' => ['D' => [
				'title' => [], 'detail' => [],
				'size' => ['ItemMin' => '1', 'ItemMax' => '2', 'PROPERTY' => ['D' => [
					'value' => ['FieldType' => 'select', 'Required' => 1, 'Enum' => '["19","22"]', 'EnumState' => 'overwrite'],
					'hidden' => ['Active' => 0],
				]]],
			]],
		];
		$db->set_object($seed);
		$save = fn(array $attributes) => $this->page(['ACTION' => 'save', 'ARTICLE' => ['D' => ['parent' => [
			'ATTRIBUTE' => ['D' => $attributes],
		]]]], ['Id' => 'parent'], 'POST');
		$data = $save([
			'title' => ['ITEM' => ['D' => ['a' => ['PROPERTY' => ['D' => ['value' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Bildschirm'], 'EN' => ['Value' => 'Display']]]]]]]]]],
			'detail' => ['ITEM' => ['D' => ['a' => ['PROPERTY' => ['D' => ['value' => ['Value' => '0']]]]]]],
			'size' => ['ITEM' => ['D' => ['a' => ['PROPERTY' => ['D' => ['value' => ['Value' => '19']]]]]]],
		]);
		$this->assertArrayNotHasKey('ArticleEditError', $data['R']);
		$this->assertSame('0', $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['detail']['ITEM']['D']['a']['PROPERTY']['D']['value']['Value']);
		$html = $this->render($data);
		$prefix = 'D[ARTICLE][D][parent][ATTRIBUTE][D]';
		$registered = $_SESSION['Security']['Map'];
		$this->assertContains($prefix . '[title][ITEM][D][a][PROPERTY][D][value][LANGUAGE][D][DE][Value]', $registered);
		$this->assertContains($prefix . '[detail][ITEM][D][a][PROPERTY][D][value][Value]', $registered);
		$this->assertContains($prefix . '[size][ITEM][D][a][PROPERTY][D][value][Value]', $registered);
		$this->assertContains($prefix . '[size][ITEM][D][' . $data['R']['ArticleDraftItem'] . '][PROPERTY][D][value][Value]', $registered);
		$this->assertContains($prefix . '[size][ITEM][D][a]', $registered);
		$this->assertStringContainsString('value="22"', $html);
		$this->assertStringNotContainsString('value="XL"', $html);
		$this->assertStringNotContainsString('data-article-attribute="unassigned"', $html);
		$this->assertStringContainsString('data-article-attribute="size" data-inherited="1"', $html);
		$this->assertStringContainsString('data-min="1" data-max="2"', $html);
		foreach ($registered as $path) $this->assertStringNotContainsString('[size][ITEM][D][a][PROPERTY][D][hidden]', $path);
		$this->assertSame(['19', 'M', 'L'], $data['R']['ArticleEnumOptions']->resolve(['Enum' => '["M","L"]'], ['Enum' => '["19","M"]', 'EnumState' => 'prepend'], ''));
		$this->assertSame(['M', 'L', '19'], $data['R']['ArticleEnumOptions']->resolve(['Enum' => '["M","L"]'], ['Enum' => '["19","M"]', 'EnumState' => 'append'], ''));
		$row = ['PROPERTY' => ['D' => ['value' => ['Value' => '22']]]];
		$this->assertSame('limits', $save(['size' => ['ITEM' => ['D' => ['a' => '__DELETE__']]]])['R']['ArticleEditError']);
		$this->assertSame('limits', $save(['size' => ['ITEM' => ['D' => ['b' => $row, 'c' => $row]]]])['R']['ArticleEditError']);
		$this->assertSame('required', $save(['size' => ['ITEM' => ['D' => ['b' => ['PROPERTY' => ['D' => ['value' => ['Value' => '']]]]]]]])['R']['ArticleEditError']);
		$this->assertSame('structure', $save(['detail' => ['PROPERTY' => ['D' => ['value' => ['Value' => '1']]]]])['R']['ArticleEditError']);
		$data = $save(['size' => ['ITEM' => ['D' => ['a' => '__DELETE__', 'b' => $row]]]]);
		$items = $data['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['size']['ITEM']['D'];
		$this->assertSame(['b'], array_keys($items));
		$this->assertSame('22', $items['b']['PROPERTY']['D']['value']['Value']);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testPoolRequiredIsInheritedAndCategoryOverridesTakePrecedence(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$seed = [
			'ATTRIBUTE' => ['D' => ['size' => ['Active' => 1, 'PROPERTY' => ['D' => [
				'value' => ['Active' => 1, 'FieldType' => 'text', 'Required' => 1],
			]]]]],
			'PRODUCT_TYPE' => ['D' => [
				'main' => ['ATTRIBUTE' => ['D' => ['size' => ['Active' => 1]]]],
				'child' => ['ParentId' => 'main'],
			]],
			'ARTICLE' => ['D' => [
				'categorized' => ['Active' => 1, 'ParentId' => '', 'ProductTypeId' => 'child'],
				'unscoped' => ['Active' => 1, 'ParentId' => '', 'ATTRIBUTE' => ['D' => ['size' => ['ITEM' => ['D' => [
					'item' => ['PROPERTY' => ['D' => ['value' => ['Value' => 'old']]]],
				]]]]]],
			]],
		];
		$db->set_object($seed);
		$save = fn(string $id) => $this->page(['ACTION' => 'save', 'ARTICLE' => ['D' => [$id => [
			'ATTRIBUTE' => ['D' => ['size' => ['ITEM' => ['D' => ['item' => [
				'PROPERTY' => ['D' => ['value' => ['Value' => '']]],
			]]]]]],
		]]]], ['Id' => $id], 'POST');
		foreach (['categorized', 'unscoped'] as $id) {
			$this->assertStringContainsString('value  *', $this->render($this->page([], ['Id' => $id])));
			$this->assertSame('required', $save($id)['R']['ArticleEditError']);
		}
		$override = [];
		$override['PRODUCT_TYPE']['D']['main']['ATTRIBUTE']['D']['size']['PROPERTY']['D']['value']['Required'] = 0;
		$db->set_object($override);
		$this->assertStringNotContainsString('value  *', $this->render($this->page([], ['Id' => 'categorized'])));
		$this->assertArrayNotHasKey('ArticleEditError', $save('categorized')['R']);
		$override = [];
		$override['PRODUCT_TYPE']['D']['child']['ATTRIBUTE']['D']['size']['PROPERTY']['D']['value']['Required'] = 1;
		$db->set_object($override);
		$this->assertStringContainsString('value  *', $this->render($this->page([], ['Id' => 'categorized'])));
		$this->assertSame('required', $save('categorized')['R']['ArticleEditError']);
		$override['PRODUCT_TYPE']['D']['child']['ATTRIBUTE']['D']['size']['PROPERTY']['D']['value']['Required'] = '';
		$db->set_object($override);
		$this->assertStringNotContainsString('value  *', $this->render($this->page([], ['Id' => 'categorized'])));
		$this->assertArrayNotHasKey('ArticleEditError', $save('categorized')['R']);
		$pool = ['ATTRIBUTE' => ['D' => ['size' => ['PROPERTY' => ['D' => ['value' => ['Required' => 0]]]]]]];
		$db->set_object($pool);
		$this->assertStringNotContainsString('value  *', $this->render($this->page([], ['Id' => 'unscoped'])));
		$this->assertArrayNotHasKey('ArticleEditError', $save('unscoped')['R']);
		$override['PRODUCT_TYPE']['D']['child']['ATTRIBUTE']['D']['size']['PROPERTY']['D']['value']['Required'] = 1;
		$db->set_object($override);
		$this->assertStringContainsString('value  *', $this->render($this->page([], ['Id' => 'categorized'])));
		$this->assertSame('required', $save('categorized')['R']['ArticleEditError']);
	}

	private function render(array $data, bool $hashNames = true): string {
		$this->C->set('Filesystem', new Filesystem());
		$this->C->set('Security', new Security());
		$this->C['Security']->SecurityActive = $hashNames;
		$core = new CData(['DB' => ['FILENAME' => $this->tmp . '/core.db', 'FILENAME_C' => $this->tmp . '/core-cache.db']]);
		$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$this->C->set('CData', $core, 'fremeo/core');
		$data['C'] = $this->C;
		foreach (['core', 'shop'] as $module) {
			$data['MODULE']['D']['fremeo/' . $module] = ['Active' => 1, 'INFO' => [
				'Type' => $module === 'core' ? 'core' : 'module',
				'ModulDir' => dirname(__DIR__, 2) . '/' . $module, 'DataDir' => $this->tmp,
			]];
		}
		$this->C->set('Template', new Template($this->C, $data));
		$smarty = new \Smarty();
		$smarty->addTemplateDir(__DIR__ . '/../../core/system/template');
		$smarty->setCompileDir($this->tmp . '/compiled');
		$smarty->setCacheDir($this->tmp . '/html-cache');
		$smarty->registerPlugin(\Smarty::PLUGIN_MODIFIER, 'strstr', 'strstr');
		$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED;
		$policy = new \Smarty_Security($smarty);
		$policy->php_functions = ['md5', 'json_decode', 'json_encode', 'isset', 'count', 'explode', 'strpos', 'trim', 'str_replace', 'in_array', 'date'];
		$policy->php_modifiers = ['strstr', 'in_array'];
		$policy->secure_dir = [dirname(__DIR__) . '/system/template', __DIR__ . '/../../core/system/template/include'];
		$smarty->enableSecurity($policy);
		$this->C->set('Smarty', $smarty);
		(new LanguageVariable($this->C, $data))->configure($smarty);
		$smarty->assign('D', $data);
		return $smarty->fetch('extends:' . dirname(__DIR__) . '/system/template/admin__article.edit.tpl|'
			. __DIR__ . '/../../core/system/template/include/input.tpl');
	}
}
