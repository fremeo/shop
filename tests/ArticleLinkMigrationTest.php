<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use phploader\CData;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class ArticleLinkMigrationTest extends TestCase {
	public function testMigrationAndRollbackPreserveLinksAndExistingReferences(): void {
		$tmp = sys_get_temp_dir() . '/shop_link_migration_' . bin2hex(random_bytes(6));
		mkdir($tmp);
		try {
			$C = new Container();
			$db = new CData(['DB' => ['FILENAME' => $tmp . '/data.db', 'FILENAME_C' => $tmp . '/cache']]);
			$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
			$pattern = require __DIR__ . '/../system/default/default.pattern.php';
			$pattern['ARTICLE']['D']['ATTRIBUTE']['D']['LANGUAGE'] = ['Value' => ['Type' => 'text']];
			$db->registerPattern($pattern);
			$C->set('CData', $db, 'fremeo/shop');
			foreach (['legacy', 'target', 'existing', 'ambiguous', 'missing'] as $id) $seed['ARTICLE']['D'][$id] = ['Active' => 1];
			$seed['ARTICLE']['D']['legacy']['ATTRIBUTE']['D']['Url']['LANGUAGE']['D']['DE']['Value'] = 'old-url';
			$seed['ARTICLE']['D']['existing']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value'] = 'already';
			foreach (['old' => ['legacy', 'old-url'], 'alternate' => ['legacy', 'alt-url'], 'target-link' => ['target', 'target-url'],
				'existing-link' => ['existing', 'existing-url'], 'a' => ['ambiguous', 'url-a'], 'b' => ['ambiguous', 'url-b']] as $id => [$article, $url]) {
				$seed['LINK']['D'][$id] = ['Active' => 1, 'FromURL' => $url, 'ToURL' => 'R[Page]=frontend__article.details&D[_ID]=' . $article];
			}
			$db->set_object($seed);
			$D = ['C' => $C];
			$migration = require __DIR__ . '/../system/migration/20261203224142_0.0.2_article_link.php';
			$migration->up();
			$filter = ['ARTICLE' => ['ATTRIBUTE' => ['LANGUAGE' => [], 'ITEM' => ['PROPERTY' => []]]], 'LINK' => []];
			$result = [];
			$db->get_object($result, $filter);
			$articles = $result['ARTICLE']['D'];
			$this->assertSame('old', $articles['legacy']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value']);
			$this->assertSame('target-link', $articles['target']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value']);
			$this->assertSame('already', $articles['existing']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value']);
			$this->assertArrayNotHasKey('Link', $articles['ambiguous']['ATTRIBUTE']['D'] ?? []);
			$this->assertArrayNotHasKey('Link', $articles['missing']['ATTRIBUTE']['D'] ?? []);
			$this->assertCount(6, $result['LINK']['D']);
			$migration->down();
			$result = [];
			$db->get_object($result, $filter);
			$this->assertEmpty($result['ARTICLE']['D']['legacy']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value'] ?? '');
			$this->assertSame('already', $result['ARTICLE']['D']['existing']['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value']);
			$this->assertSame('old-url', $result['ARTICLE']['D']['legacy']['ATTRIBUTE']['D']['Url']['LANGUAGE']['D']['DE']['Value']);
			$this->assertCount(6, $result['LINK']['D']);
		} finally {
			unset($migration, $D, $C, $db);
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}
}
