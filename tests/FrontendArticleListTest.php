<?php
namespace fremeo\shop\tests;

use PHPUnit\Framework\TestCase;
use fremeo\core\Container;
use fremeo\core\LanguageVariable;
use fremeo\core\Template;
use phploader\CData;
use Symfony\Component\Filesystem\Filesystem;

class FrontendArticleListTest extends TestCase {
	public static function setUpBeforeClass(): void {
		if (!defined('SCRIPT_NAME')) define('SCRIPT_NAME', '/test/');
	}

	public function testNavigationFiltersUseConfiguredOptionsWithoutFilteringArticles(): void {
		$tmp = sys_get_temp_dir() . '/shop_navigation_filter_' . bin2hex(random_bytes(6));
		$session = $_SESSION ?? [];
		try {
			$C = new Container();
			$db = new class(['DB' => ['FILENAME' => $tmp . '/data.db', 'FILENAME_C' => $tmp . '/cache.db']]) extends CData {
				public array $queries = [];
				function get_object(&$D = null, &$F = null, $Parent_Hash = [], $Parent_Type = '', $Parent_Id = '') {
					$this->queries[] = $F;
					return parent::get_object($D, $F, $Parent_Hash, $Parent_Type, $Parent_Id);
				}
			};
			$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
			$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
			$C->set('CData', $db, 'fremeo/shop');
			$seed['ARTICLE']['D']['article'] = ['Active' => 1, 'ParentId' => ''];
			$seed['ATTRIBUTE']['D']['Color'] = ['Active' => 1, 'Section' => 'ARTICLE', 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Farbe']]], 'PROPERTY' => ['D' => [
				'Value' => ['Active' => 1, 'FieldType' => 'select', 'Enum' => '["red|Rot","blue|Blau"]'],
				'Unit' => ['Active' => 1, 'FieldType' => 'select', 'Enum' => '["v|Volt"]'],
				'Text' => ['Active' => 1, 'FieldType' => 'text'],
			]]];
			$seed['NAVIGATION_NODE']['D']['node'] = ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['LinkId' => hash('crc32b', 'schalter')]]], 'FILTER' => ['D' => [
				'color' => ['Active' => 1, 'AttributeId' => 'Color', 'DisplayType' => 'checkbox', 'PROPERTY' => ['D' => [
					'single' => ['PropertyIds' => 'Value', 'Sort' => 1],
					'combo' => ['PropertyIds' => 'Value|Unit', 'Sort' => 2, 'OPTION' => ['D' => [
						'configured' => ['Values' => '["red","v"]'],
					]]],
					'free' => ['PropertyIds' => 'Text', 'Sort' => 3],
				]]],
				'inactive' => ['Active' => 0, 'AttributeId' => 'Color', 'DisplayType' => 'radio'],
			]]];
			$db->set_object($seed);
			$R = ['SEO_URL' => 'schalter'];
			$D = ['R' => &$R];
			$F = [];
			include __DIR__ . '/../system/frontend__article.list.php';
			$this->assertTrue($R['ArticleFilterVisible']);
			$this->assertCount(1, $R['ArticleFilters']);
			$this->assertSame('Farbe', $R['ArticleFilters'][0]['title']);
			$this->assertSame(['Blau', 'Rot'], array_column($R['ArticleFilters'][0]['groups'][0]['options'], 'label'));
			$this->assertSame(['Rot Volt'], array_column($R['ArticleFilters'][0]['groups'][1]['options'], 'label'));
			$this->assertCount(2, $R['ArticleFilters'][0]['groups']);
			$this->assertArrayHasKey('article', $D['ARTICLE']['D']);
			$this->assertSame([], $F);
			$articleQueries = array_values(array_filter($db->queries, static fn ($query) => isset($query['ARTICLE'])));
			$db->queries = [];
			$R = []; $D = ['R' => &$R]; $F = [];
			include __DIR__ . '/../system/frontend__article.list.php';
			$this->assertSame($articleQueries, array_values(array_filter($db->queries, static fn ($query) => isset($query['ARTICLE']))));
		} finally {
			$_SESSION = $session;
			unset($C, $db);
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}

	public function testNavigationFilterOrAndAndVariantSelection(): void {
		$tmp = sys_get_temp_dir() . '/shop_filter_effect_' . bin2hex(random_bytes(6));
		$session = $_SESSION ?? [];
		try {
			$C = new Container();
			$db = new CData(['DB' => ['FILENAME' => $tmp . '/data.db', 'FILENAME_C' => $tmp . '/cache.db']]);
			$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
			$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
			$C->set('CData', $db, 'fremeo/shop');
			$seed['ATTRIBUTE']['D']['Color'] = ['Active' => 1, 'Section' => 'ARTICLE', 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Farbe']]], 'PROPERTY' => ['D' => [
				'ColorMap' => ['Active' => 1, 'FieldType' => 'select', 'Enum' => '["Blue","Red"]'],
			]]];
			$seed['ATTRIBUTE']['D']['Brand'] = ['Active' => 1, 'Section' => 'ARTICLE', 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Marke']]], 'PROPERTY' => ['D' => [
				'Brand' => ['Active' => 1, 'FieldType' => 'select', 'Enum' => '["fuchswerk"]'],
			]]];
			$seed['NAVIGATION_NODE']['D']['node'] = ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['LinkId' => hash('crc32b', 'schalter')]]], 'FILTER' => ['D' => [
				'color-filter' => ['Active' => 1, 'AttributeId' => 'Color', 'DisplayType' => 'checkbox', 'PROPERTY' => ['D' => [
					'color-group' => ['PropertyIds' => 'ColorMap', 'MatchMode' => 'OR', 'Sort' => 10],
				]]],
				'brand-filter' => ['Active' => 1, 'AttributeId' => 'Brand', 'DisplayType' => 'checkbox', 'PROPERTY' => ['D' => [
					'brand-group' => ['PropertyIds' => 'Brand', 'MatchMode' => 'OR', 'Sort' => 10],
				]]],
			]]];
			$seed['ARTICLE']['D']['parent'] = ['Active' => 1, 'ParentId' => ''];
			$seed['ARTICLE']['D']['blue'] = ['Active' => 1, 'ParentId' => 'parent', 'ATTRIBUTE' => ['D' => [
				'Color' => ['ITEM' => ['D' => ['item' => ['PROPERTY' => ['D' => ['ColorMap' => ['Value' => 'Blue']]]]]]],
				'Brand' => ['ITEM' => ['D' => ['item' => ['PROPERTY' => ['D' => ['Brand' => ['Value' => 'fuchswerk']]]]]]],
			]]];
			$seed['ARTICLE']['D']['red'] = ['Active' => 1, 'ParentId' => 'parent', 'ATTRIBUTE' => ['D' => [
				'Color' => ['ITEM' => ['D' => ['item' => ['PROPERTY' => ['D' => ['ColorMap' => ['Value' => 'Red']]]]]]],
				'Brand' => ['ITEM' => ['D' => ['item' => ['PROPERTY' => ['D' => ['Brand' => ['Value' => 'fuchswerk']]]]]]],
			]]];
			$db->set_object($seed);

			$R = ['SEO_URL' => 'schalter', 'Filter' => 'color-group.o~Blue~Red__brand-group.o~fuchswerk'];
			$D = ['R' => &$R];
			$F = [];
			include __DIR__ . '/../system/frontend__article.list.php';
			$this->assertArrayHasKey('parent', $D['ARTICLE']['D']);
			$this->assertSame('red', $R['ArticleFilterVariantSelected']['parent']);
			$this->assertTrue($R['ArticleFilterVariantMatches']['parent']['blue']);
			$this->assertTrue($R['ArticleFilterVariantMatches']['parent']['red']);

			$R = ['SEO_URL' => 'schalter', 'Filter' => 'color-group.a~Blue~Red'];
			$D = ['R' => &$R];
			$F = [];
			include __DIR__ . '/../system/frontend__article.list.php';
			$this->assertArrayNotHasKey('parent', $D['ARTICLE']['D'] ?? []);
		} finally {
			$_SESSION = $session;
			unset($C, $db);
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}

	public function testNavigationFilterVisibilityForMissingInactiveAndEmptyFilters(): void {
		$tmp = sys_get_temp_dir() . '/shop_filter_visibility_' . bin2hex(random_bytes(6));
		$session = $_SESSION ?? [];
		try {
			$C = new Container();
			$db = new CData(['DB' => ['FILENAME' => $tmp . '/data.db', 'FILENAME_C' => $tmp . '/cache.db']]);
			$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
			$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
			$C->set('CData', $db, 'fremeo/shop');
			$seed['ATTRIBUTE']['D']['Empty'] = ['Active' => 1, 'Section' => 'ARTICLE', 'PROPERTY' => ['D' => [
				'Value' => ['Active' => 1, 'FieldType' => 'select', 'Enum' => '[]'],
			]]];
			$seed['NAVIGATION_NODE']['D']['inactive'] = ['LANGUAGE' => ['D' => ['DE' => ['LinkId' => hash('crc32b', 'inactive')]]], 'FILTER' => ['D' => [
				'filter' => ['Active' => 0, 'AttributeId' => 'Empty', 'DisplayType' => 'checkbox'],
			]]];
			$seed['NAVIGATION_NODE']['D']['empty'] = ['LANGUAGE' => ['D' => ['DE' => ['LinkId' => hash('crc32b', 'empty')]]], 'FILTER' => ['D' => [
				'filter' => ['Active' => 1, 'AttributeId' => 'Empty', 'DisplayType' => 'checkbox', 'PROPERTY' => ['D' => ['group' => ['PropertyIds' => 'Value']]]],
			]]];
			$db->set_object($seed);
			$run = static function (string $url) use ($C): array {
				$R = ['SEO_URL' => $url]; $D = ['R' => &$R]; $F = [];
				include __DIR__ . '/../system/frontend__article.list.php';
				return $R;
			};
			$this->assertFalse($run('missing')['ArticleFilterVisible']);
			$this->assertFalse($run('inactive')['ArticleFilterVisible']);
			$empty = $run('empty');
			$this->assertTrue($empty['ArticleFilterVisible']);
			$this->assertSame([], $empty['ArticleFilters'][0]['groups'][0]['options']);
		} finally {
			$_SESSION = $session;
			unset($run, $C, $db);
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}

	public function testSearchUsesOnlyCurrentTitleBeforeArticleLimit(): void {
		$tmp = sys_get_temp_dir() . '/shop_search_' . bin2hex(random_bytes(6));
		$session = $_SESSION ?? [];
		try {
			$C = new Container();
			$shop = new CData(['DB' => ['FILENAME' => $tmp . '/shop.db', 'FILENAME_C' => $tmp . '/cache.db']]);
			$shop->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
			$shop->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
			$C->set('CData', $shop, 'fremeo/shop');
			$core = new CData(['DB' => ['FILENAME' => $tmp . '/core.db', 'FILENAME_C' => $tmp . '/core-cache.db']]);
			$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
			$seed['ARTICLE']['D'] = [
				'parent' => ['Active' => 1, 'ParentId' => '', 'ProductTypeId' => 'cat1'],
				'variant' => ['Active' => 1, 'ParentId' => 'parent'],
				'single' => ['Active' => 1, 'ParentId' => '', 'ProductTypeId' => 'cat2'],
				'inactive' => ['Active' => 0, 'ParentId' => ''],
				'inactive-child' => ['Active' => 0, 'ParentId' => 'parent'],
			];
			foreach (['parent' => 'Lampe', 'variant' => 'Grüne Variante', 'single' => 'Grüne Leuchte',
				'inactive' => 'Grüne Lampe', 'inactive-child' => 'Geheimtreffer'] as $id => $title) {
				$seed['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Title']['ITEM']['D'][0]['PROPERTY']['D']['Title']['LANGUAGE']['D']['DE']['Value'] = $title;
			}
			$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Description']['ITEM']['D'][0]['PROPERTY']['D']['Description']['LANGUAGE']['D']['DE']['Value'] = 'Nurbeschreibung';
			$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Title']['ITEM']['D'][0]['PROPERTY']['D']['Title']['LANGUAGE']['D']['EN']['Value'] = 'Englishonly';
			$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['ProductMedia']['ITEM']['D']['main']['PROPERTY']['D'] = [
				'Role' => ['Value' => 'main'], 'FileId' => ['Value' => '["parent-image"]'],
			];
			$seed['ARTICLE']['D']['variant']['ATTRIBUTE']['D']['ProductMedia']['ITEM']['D']['main']['PROPERTY']['D']['FileId']['Value'] = '["variant-image"]';
			$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Url']['ITEM']['D'][0]['PROPERTY']['D']['Url']['LANGUAGE']['D']['DE']['Value'] = 'artikel-url?x=1&y=2';
			$seed['ARTICLE']['D']['parent']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value'] = 'parent-link';
			$seed['LINK']['D']['parent-link'] = ['Active' => 1, 'FromURL' => 'artikel-url?x=1&y=2'];
			$seed['PRODUCT_TYPE']['D']['cat1']['ATTRIBUTE']['D']['ProductMedia']['PROPERTY']['D']['FileId']['EnumState'] = 'append';
			$shop->set_object($seed);
			$_SESSION['D']['_ARTICLE']['STEP'] = 1;
			$run = function (string $search, array $where = []) use ($C, $core): array {
				$R = ['ArticleSearch' => $search];
				$D = ['R' => &$R];
				$F = [];
				if ($where) $F['ARTICLE']['W'] = $where;
				include __DIR__ . '/../system/frontend__article.list.php';
				$this->assertSame([], $F);
				$core->get_object($D, $F);
				return $D;
			};
			$this->assertCount(1, $run('')['ARTICLE']['ParentId']['D']['']['ARTICLE']['D']);
			$this->assertSame(['single'], array_keys($run('Leuchte')['ARTICLE']['ParentId']['D']['']['ARTICLE']['D']));
			$this->assertSame(['parent'], array_keys($run('GRÜNE VARIANTE')['ARTICLE']['ParentId']['D']['']['ARTICLE']['D']));
			$images = $run('GRÜNE VARIANTE')['R']['ArticleListImages'];
			$this->assertSame(['parent-image'], $images['parent']);
			$this->assertSame(['variant-image', 'parent-image'], $images['variant']);
			$urls = $run('GRÜNE VARIANTE')['R']['ArticleListUrls'];
			$this->assertSame('artikel-url?x=1&y=2', $urls['parent']);
			$this->assertSame('?R[Page]=frontend__article.details&R[ModuleId]=fremeo/shop&R[ArticleId]=variant', $urls['variant']);
			$this->assertSame('?R[Page]=frontend__article.details&R[ModuleId]=fremeo/shop&R[ArticleId]=single', $run('Leuchte')['R']['ArticleListUrls']['single']);
			$this->assertSame(['parent'], array_keys($run('Grüne', [['ProductTypeId' => 'cat1']])['ARTICLE']['ParentId']['D']['']['ARTICLE']['D']));
			$this->assertSame(['single'], array_keys($run('Grüne', [['ID' => 'single']])['ARTICLE']['ParentId']['D']['']['ARTICLE']['D']));
			foreach (['Nurbeschreibung', 'Englishonly', 'Geheimtreffer', '%_', 'nichts vorhanden'] as $search) {
				$this->assertEmpty($run($search)['ARTICLE']['ParentId']['D']['']['ARTICLE']['D'] ?? []);
			}
		} finally {
			$_SESSION = $session;
			unset($run);
			unset($C['fremeo/shop']['CData'], $C, $shop);
			unset($core);
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testArticleCardActionsUseThemeColors(): void {
		$tmp = sys_get_temp_dir() . '/shop_article_list_' . bin2hex(random_bytes(6));
		mkdir($tmp);
		try {
			$smarty = new \Smarty();
			$smarty->setCompileDir($tmp);
			$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED;
			$smarty->registerPlugin(\Smarty::PLUGIN_COMPILER, 'i18n', static fn($args) => "echo '';");
			$smarty->assign('D', [
				'ARTICLE' => ['_PARENT_COUNT' => 1, 'ParentId' => ['D' => [
					'' => ['ARTICLE' => ['D' => ['test' => [
						'ATTRIBUTE' => ['D' => [
							'Url' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => '/article']]]],
							'Image' => ['Value' => '[null]'],
							'Title' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => 'Artikel']]]],
						]],
					]]]],
					'test' => ['ARTICLE' => ['D' => ['variant' => [
						'ATTRIBUTE' => ['D' => [
							'Url' => ['LANGUAGE' => ['D' => ['DE' => ['Value' => '/variant']]]],
						]],
					]]]],
				]]],
				'_ARTICLE' => ['STEP' => 10],
				'SEO_URL' => '/',
				'SESSION' => ['UserId' => 'user', 'AccountId' => 'account'],
				'R' => ['ArticleListImages' => ['test' => ['main-image'], 'variant' => ['variant-image']], 'ArticleListUrls' => ['test' => '/article?x=1&y=2', 'variant' => '/variant'], 'ArticleSearch' => '"><script>alert(1)</script>', 'ArticlePrices' => ['test' => ['rrp' => null, 'regular' => null, 'sale' => false, 'from' => false, 'current' => '12,00']]],
			]);
			$html = $smarty->fetch(__DIR__ . '/../system/template/frontend__article.list.tpl');
			$document = new \DOMDocument();
			@$document->loadHTML($html);
			$xpath = new \DOMXPath($document);
			$footer = $xpath->query('//div[contains(concat(" ", normalize-space(@class), " "), " card-footer ")]')->item(0);
			$this->assertNotNull($footer);
			$this->assertCount(1, $xpath->query('//img[@src="file/main-image_300x300.jpg"]'));
			$this->assertCount(1, $xpath->query('//img[@src="file/variant-image_100x100.jpg"]'));
			$this->assertCount(1, $xpath->query('//a[@href="/article?x=1&y=2"]/picture/img[@src="file/main-image_300x300.jpg"]'));
			$this->assertCount(1, $xpath->query('//button[@data-variant-preview]/picture/img[@src="file/variant-image_100x100.jpg"]'));
			$this->assertStringContainsString('bg-body', $footer->getAttribute('class'));
			$this->assertStringNotContainsString('bg-white', $footer->getAttribute('class'));
			$this->assertCount(1, $xpath->query('.//span[contains(concat(" ", normalize-space(@class), " "), " text-body ") and contains(., "12")]', $footer));
			$this->assertCount(0, $xpath->query('.//a[contains(concat(" ", normalize-space(@class), " "), " btn-primary ")]', $footer));
			$this->assertCount(0, $xpath->query('.//form[@method="post"]', $footer));
			$this->assertStringNotContainsString('addMemo', $html);
			$this->assertCount(1, $xpath->query('//form[@role="search"]//input[@name="R[ArticleSearch]"]'));
			$this->assertSame('"><script>alert(1)</script>', $xpath->query('//input[@id="article-search"]')->item(0)->getAttribute('value'));
			$this->assertStringNotContainsString('<script>alert(1)</script>', $html);
			$this->assertCount(1, $xpath->query('//form[@method="post"]//input[@name="R[ArticleSearch]"]'));
			$this->assertCount(1, $xpath->query('//form[@method="post"]//input[@name="R[Page]"][@value="frontend__article.list"]'));
			$this->assertStringContainsString('mx-auto mb-4', $html);
			$this->assertCount(1, $xpath->query('//form[@role="search"]//input[@name="R[Page]"][@value="frontend__article.list"]'));
			$data = $smarty->getTemplateVars('D');
			$data['R']['SEO_URL'] = 'artikel';
			$smarty->assign('D', $data);
			$seoHtml = $smarty->fetch(__DIR__ . '/../system/template/frontend__article.list.tpl');
			$seoDocument = new \DOMDocument();
			@$seoDocument->loadHTML($seoHtml);
			$seoXpath = new \DOMXPath($seoDocument);
			$this->assertCount(0, $seoXpath->query('//form//input[@name="R[Page]" or @name="R[ModuleId]"]'));
			$this->assertCount(1, $seoXpath->query('//form[@role="search"]//input[@name="R[ArticleSearch]"]'));
			$data['R']['ArticleFilterVisible'] = true;
			$data['R']['ArticleFilters'] = [['id' => 'filter', 'title' => '<script>alert(1)</script>', 'type' => 'checkbox', 'groups' => [[
				'id' => 'group', 'title' => 'group', 'options' => [['value' => '"><script>alert(2)</script>', 'label' => '<img src=x>', 'parts' => [['label' => '<img src=x>', 'i18n' => '']]]],
			]]]];
			$smarty->assign('D', $data);
			$filterHtml = $smarty->fetch(__DIR__ . '/../system/template/frontend__article.list.tpl');
			$this->assertStringNotContainsString('<script>alert(1)</script>', $filterHtml);
			$this->assertStringNotContainsString('<script>alert(2)</script>', $filterHtml);
			$this->assertStringNotContainsString('<img src=x>', $filterHtml);
			$this->assertStringContainsString('&lt;img src=x&gt;', $filterHtml);
		} finally {
			(new Filesystem())->remove($tmp);
		}
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testPriceRenderingAndVariantInheritance(): void {
		$tmp = sys_get_temp_dir() . '/shop_price_list_' . bin2hex(random_bytes(6));
		mkdir($tmp);
		try {
			$C = new Container();
			$C->set('Filesystem', new Filesystem());
			$shop = new CData(['DB' => ['FILENAME' => $tmp . '/shop.db', 'FILENAME_C' => $tmp . '/shop-cache']]);
			$shop->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
			$shop->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
			$C->set('CData', $shop, 'fremeo/shop');
			$core = new CData(['DB' => ['FILENAME' => $tmp . '/core.db', 'FILENAME_C' => $tmp . '/core-cache']]);
			$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
			$C->set('CData', $core, 'fremeo/core');
			$seed = ['ARTICLE' => ['D' => [
				'variants' => ['Active' => 1, 'ParentId' => ''],
				'first' => ['Active' => 1, 'ParentId' => 'variants'],
				'second' => ['Active' => 1, 'ParentId' => 'variants'],
				'equal' => ['Active' => 1, 'ParentId' => ''],
				'equal1' => ['Active' => 1, 'ParentId' => 'equal'],
				'equal2' => ['Active' => 1, 'ParentId' => 'equal'],
				'single' => ['Active' => 1, 'ParentId' => ''],
				'saleonly' => ['Active' => 1, 'ParentId' => ''],
				'free' => ['Active' => 1, 'ParentId' => ''],
				'missing' => ['Active' => 1, 'ParentId' => ''],
			]]];
			$putPrice = static function (array &$data, string $article, string $item, array $properties): void {
				foreach ($properties as $key => $value) {
					$data['ARTICLE']['D'][$article]['ATTRIBUTE']['D']['Price']['ITEM']['D'][$item]['PROPERTY']['D'][$key]['Value'] = $value;
				}
			};
			$putPrice($seed, 'variants', 'regular', ['Type' => 'regular', 'Amount' => '20', 'Currency' => 'eur']);
			$putPrice($seed, 'variants', 'sale', ['Type' => 'sale', 'Amount' => '5', 'Currency' => 'eur']);
			$putPrice($seed, 'variants', 'rrp', ['Type' => 'rrp', 'Amount' => '30', 'Currency' => 'eur']);
			$putPrice($seed, 'first', 'sale', ['Amount' => '12']);
			$putPrice($seed, 'second', 'sale', ['Amount' => '15']);
			$putPrice($seed, 'equal', 'regular', ['Type' => 'regular', 'Amount' => '7.5', 'Currency' => 'eur']);
			$putPrice($seed, 'single', 'group', ['Type' => 'regular', 'Amount' => '1', 'CustomerGroupId' => 'vip']);
			$putPrice($seed, 'single', 'tier', ['Type' => 'regular', 'Amount' => '2', 'MinQuantity' => '2']);
			$putPrice($seed, 'single', 'foreign', ['Type' => 'regular', 'Amount' => '3', 'Currency' => 'usd']);
			$putPrice($seed, 'single', 'regular', ['Type' => 'regular', 'Amount' => '19.9', 'MinQuantity' => '1']);
			$putPrice($seed, 'single', 'rrp', ['Type' => 'rrp', 'Amount' => '25']);
			$putPrice($seed, 'saleonly', 'sale', ['Type' => 'sale', 'Amount' => '4.99']);
			$putPrice($seed, 'free', 'regular', ['Type' => 'regular', 'Amount' => '0']);
			$shop->set_object($seed);
			$D = [];
			$R = [];
			$D['R'] = &$R;
			$F = [];
			$_SESSION['D']['_ARTICLE']['STEP'] = 100;
			include __DIR__ . '/../system/frontend__article.list.php';
			$this->assertSame(['current' => '12,00', 'regular' => '20,00', 'rrp' => '30,00', 'sale' => true, 'from' => true], $R['ArticlePrices']['variants']);
			$this->assertSame(['current' => '7,50', 'regular' => null, 'rrp' => null, 'sale' => false, 'from' => false], $R['ArticlePrices']['equal']);
			$this->assertSame('19,90', $R['ArticlePrices']['single']['current']);
			$this->assertSame('25,00', $R['ArticlePrices']['single']['rrp']);
			$this->assertSame(['current' => '4,99', 'regular' => null, 'rrp' => null, 'sale' => true, 'from' => false], $R['ArticlePrices']['saleonly']);
			$this->assertSame('0,00', $R['ArticlePrices']['free']['current']);
			$this->assertArrayNotHasKey('missing', $R['ArticlePrices']);

			$D['C'] = $C;
			$D['MODULE']['D']['fremeo/shop'] = ['Active' => 1, 'INFO' => ['Type' => 'module', 'ModulDir' => dirname(__DIR__), 'DataDir' => $tmp]];
			$D['MODULE']['D']['fremeo/core'] = ['Active' => 1, 'INFO' => ['Type' => 'core', 'ModulDir' => dirname(__DIR__) . '/../core', 'DataDir' => $tmp]];
			$C->set('Template', new Template($C, $D));
			$smarty = new \Smarty();
			$smarty->setCompileDir($tmp . '/compiled');
			$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED;
			$policy = new \Smarty_Security($smarty);
			$policy->php_functions = ['json_decode', 'explode', 'count', 'isset'];
			$policy->secure_dir = [dirname(__DIR__) . '/system/template'];
			$smarty->enableSecurity($policy);
			(new LanguageVariable($C, $D))->configure($smarty);
			$smarty->assign('D', $D);
			$html = $smarty->fetch(__DIR__ . '/../system/template/frontend__article.list.tpl');
			$this->assertStringContainsString('UVP: 30,00', $html);
			$this->assertStringContainsString('Normalpreis:', $html);
			$this->assertStringContainsString('Aktionspreis:', $html);
			$this->assertSame(2, substr_count($html, 'badge bg-danger'));
			$this->assertStringContainsString('20,00', $html);
			$this->assertStringContainsString('ab 12,00', $html);
			$this->assertStringNotContainsString('ab 7,50', $html);
			$this->assertStringContainsString('0,00', $html);
		} finally {
			if (isset($C)) {
				unset($C['fremeo/shop']['CData'], $C['fremeo/core']['CData']);
			}
			unset($smarty, $D, $C, $shop, $core);
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
	}
	}
}
