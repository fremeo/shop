<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use fremeo\core\Migrations;
use phploader\CData;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class CategoryMigrationTest extends TestCase {
	private string $tmp;
	private Container $C;

	protected function setUp(): void {
		$this->tmp = sys_get_temp_dir() . '/shop_category_' . bin2hex(random_bytes(6));
		$this->C = new Container();
		$db = new CData(['DB' => ['FILENAME' => $this->tmp . '/data.db', 'FILENAME_C' => $this->tmp . '/cache.db']]);
		$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		$pattern = require __DIR__ . '/../system/default/default.pattern.php';
		$db->registerPattern(['CATEGORY' => $pattern['PRODUCT_TYPE']]);
		$this->C->set('CData', $db, 'fremeo/shop');
	}

	protected function tearDown(): void {
		unset($this->C['fremeo/shop']['CData'], $this->C);
		gc_collect_cycles();
		(new Filesystem())->remove($this->tmp);
	}

	private function migrate(): void {
		$D = ['C' => $this->C];
		$migration = require __DIR__ . '/../system/migration/20261123000000_0.0.2_category.php';
		$migration->up();
	}

	private function rollback(): void {
		$D = ['C' => $this->C];
		$migration = require __DIR__ . '/../system/migration/20261123000000_0.0.2_category.php';
		$migration->down();
	}

	private function categories(): array {
		$F['CATEGORY']['LANGUAGE'] = [];
		$F['CATEGORY']['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
		$this->C['fremeo/shop']['CData']->get_object($D, $F);
		return $D['CATEGORY']['D'] ?? [];
	}

	public function testProductTypeMigrationPreservesHierarchyAttributesAndArticleReferences(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$db->registerPattern(['ARTICLE' => ['CategoryId' => ['Type' => 'id']]]);
		$seed['CATEGORY']['D']['main'] = [
			'Active' => 1,
			'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Main']]],
			'ATTRIBUTE' => ['D' => ['size' => [
				'Sort' => '0',
				'PROPERTY' => ['D' => ['unit' => ['Required' => '1', 'LANGUAGE' => ['D' => ['DE' => ['Enum' => '["cm"]']]]]]],
			]]],
		];
		$seed['CATEGORY']['D']['child'] = ['Active' => '1', 'ParentId' => 'main'];
		$seed['ARTICLE']['D']['article'] = ['Active' => '1', 'CategoryId' => 'child'];
		$db->set_object($seed);
		$D = ['C' => $this->C];
		$migration = require __DIR__ . '/../system/migration/20261204111510_0.0.3_product_type.php';
		$migration->up();
		$F['PRODUCT_TYPE']['LANGUAGE'] = [];
		$F['PRODUCT_TYPE']['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
		$F['CATEGORY']['LANGUAGE'] = [];
		$F['CATEGORY']['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
		$F['ARTICLE'] = [];
		$result = [];
		$db->get_object($result, $F);
		$this->assertEmpty($result['CATEGORY']['D'] ?? []);
		$this->assertSame('main', $result['PRODUCT_TYPE']['D']['child']['ParentId']);
		$this->assertSame('0', (string)$result['PRODUCT_TYPE']['D']['main']['ATTRIBUTE']['D']['size']['Sort']);
		$this->assertSame('["cm"]', $result['PRODUCT_TYPE']['D']['main']['ATTRIBUTE']['D']['size']['PROPERTY']['D']['unit']['LANGUAGE']['D']['DE']['Enum']);
		$this->assertSame('child', $result['ARTICLE']['D']['article']['ProductTypeId']);
		$this->assertArrayNotHasKey('CategoryId', $result['ARTICLE']['D']['article']);
		$migration->down();
		$result = [];
		$db->get_object($result, $F);
		$this->assertEmpty($result['PRODUCT_TYPE']['D'] ?? []);
		$this->assertSame('main', $result['CATEGORY']['D']['child']['ParentId']);
		$this->assertSame('child', $result['ARTICLE']['D']['article']['CategoryId']);
		$this->assertArrayNotHasKey('ProductTypeId', $result['ARTICLE']['D']['article']);
	}

	public function testProductTypeMigrationRejectsExistingTargetWithoutOverwriting(): void {
		$db = $this->C['fremeo/shop']['CData'];
		$seed['CATEGORY']['D']['main'] = ['Active' => '1'];
		$seed['PRODUCT_TYPE']['D']['existing'] = ['Active' => '1'];
		$db->set_object($seed);
		$D = ['C' => $this->C];
		$migration = require __DIR__ . '/../system/migration/20261204111510_0.0.3_product_type.php';
		try {
			$migration->up();
			$this->fail('Bestehende Zieldaten muessen die Migration abbrechen.');
		} catch (\RuntimeException $error) {
			$this->assertStringContainsString('PRODUCT_TYPE', $error->getMessage());
		}
		$this->assertArrayHasKey('main', $this->categories());
		$filter['PRODUCT_TYPE'] = [];
		$result = [];
		$db->get_object($result, $filter);
		$this->assertArrayHasKey('existing', $result['PRODUCT_TYPE']['D']);
	}

	public function testMigrationCreatesRootAndIsIdempotent(): void {
		$this->migrate();
		$this->migrate();
		$categories = $this->categories();
		$this->assertCount(1, $categories);
		$this->assertSame('1', (string)$categories['main']['Active']);
		$this->assertSame('Main', $categories['main']['LANGUAGE']['D']['DE']['Title']);
	}

	public function testMigrationRunsThroughCoreMigrationManager(): void {
		$D = ['C' => $this->C];
		$migrations = new Migrations('fremeo/shop', $D);
		$cwd = getcwd();
		chdir(dirname(__DIR__, 5));
		try {
			$this->assertContains('20261123000000_0.0.2_category', $migrations->getMigrations());
			$this->assertTrue($migrations->runMigrationUp('20261123000000_0.0.2_category'));
			$this->assertFalse($migrations->runMigrationUp('20261123000000_0.0.2_category'));
			$F['MIGRATION']['W'][0]['Id'] = ['20261123000000_0.0.2_category'];
			$this->C['fremeo/shop']['CData']->get_object($stored, $F);
			$this->assertSame('20261123000000_0.0.2_category', $stored['MIGRATION']['D']['20261123000000_0.0.2_category']['File']);
			$this->assertSame('Main', $this->categories()['main']['LANGUAGE']['D']['DE']['Title']);
		} finally {
			chdir($cwd);
		}
	}

	public function testCoreMigrationManagerOrdersOldAndVersionedNamesByTimestamp(): void {
		$path = $this->tmp . '/system/vendor/fremeo/shop/system/migration';
		mkdir($path, 0777, true);
		$expected = [
			'00000000000000_install',
			'20251201000000_update',
			'20260101000000_0.0.9_update',
			'20260201000000_0.0.10_update',
		];
		foreach (array_reverse($expected) as $name) {
			touch($path . '/' . $name . '.php');
		}
		$D = ['C' => $this->C];
		$migrations = new Migrations('fremeo/shop', $D);
		$cwd = getcwd();
		chdir($this->tmp);
		try {
			$this->assertSame($expected, $migrations->getMigrations());
		} finally {
			chdir($cwd);
		}
	}

	public function testRollbackRemovesMainAndItsSubdataWithoutRemovingOtherCategories(): void {
		$this->migrate();
		$D['CATEGORY']['D']['main']['ATTRIBUTE']['D']['size'] = ['Active' => 1];
		$D['CATEGORY']['D']['child'] = ['Active' => 1, 'ParentId' => 'main'];
		$this->C['fremeo/shop']['CData']->set_object($D);
		$this->rollback();
		$categories = $this->categories();
		$this->assertArrayNotHasKey('main', $categories);
		$this->assertSame('main', $categories['child']['ParentId']);
		$this->migrate();
		$categories = $this->categories();
		$this->assertSame('Main', $categories['main']['LANGUAGE']['D']['DE']['Title']);
		$this->assertArrayNotHasKey('size', $categories['main']['ATTRIBUTE']['D'] ?? []);
	}

	public function testMigrationPreservesExistingRootAndPropertySubtrees(): void {
		$D['CATEGORY']['D']['main'] = [
			'Active' => 0,
			'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Vorhanden']]],
			'ATTRIBUTE' => ['D' => ['size' => [
				'Active' => 1,
				'PROPERTY' => ['D' => ['unit' => [
					'Required' => 1, 'Enum' => '["cm","mm"]',
					'LANGUAGE' => ['D' => ['DE' => ['Enum' => '["Zentimeter","Millimeter"]']]],
				]]],
			]]],
		];
		$this->C['fremeo/shop']['CData']->set_object($D);
		$this->migrate();
		$main = $this->categories()['main'];
		$this->assertSame('0', (string)$main['Active']);
		$this->assertSame('Vorhanden', $main['LANGUAGE']['D']['DE']['Title']);
		$property = $main['ATTRIBUTE']['D']['size']['PROPERTY']['D']['unit'];
		$this->assertSame('1', (string)$property['Required']);
		$this->assertSame('["cm","mm"]', $property['Enum']);
		$this->assertSame('["Zentimeter","Millimeter"]', $property['LANGUAGE']['D']['DE']['Enum']);
		$this->rollback();
		$this->assertArrayNotHasKey('main', $this->categories());
	}
}
