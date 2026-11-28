<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use fremeo\core\LanguageVariable;
use fremeo\core\Security;
use fremeo\core\Template;
use phploader\CData;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class AdminAttributeSetTest extends TestCase {
	private string $tmp;
	private Container $C;

	protected function setUp(): void {
		$this->tmp = sys_get_temp_dir() . '/shop_attribute_set_' . bin2hex(random_bytes(6));
		$this->C = new Container();
		$this->C->set('Filesystem', new Filesystem());
		$db = new CData(['DB' => ['FILENAME' => $this->tmp . '/data.db', 'FILENAME_C' => $this->tmp . '/cache.db']]);
		$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		$this->C->set('CData', $db, 'fremeo/shop');
		$data = [
			'SETTING' => ['D' => [
				'CustomerGroup' => ['Value' => '{"B2B":{"Active":1},"B2":{"Active":1}}'],
				'Language' => ['Value' => '{"DE":{"Active":1}}'],
			]],
			'ATTRIBUTE' => ['D' => [
				'size' => ['Active' => 1, 'StructureType' => 'object', 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Größe <mm>']]], 'PROPERTY' => ['D' => ['value' => [
					'Active' => 1,
					'FieldType' => 'selection',
					'Enum' => '["16","17"]',
					'LANGUAGE' => ['D' => ['DE' => ['Enum' => '["Klein","Mittel"]']]],
				]]]],
				'plain' => ['Active' => 1],
				'title' => ['Active' => 1, 'StructureType' => 'simple', 'FieldType' => 'text'],
			]],
			'ATTRIBUTE_SET' => ['D' => ['default' => [
				'Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Standard']]],
				'ATTRIBUTE_GROUP' => ['D' => [
					'one' => ['Active' => 1, 'CustomerGroup' => 'B2B|legacy', 'ATTRIBUTE' => ['D' => [
						'size' => ['PROPERTY' => ['D' => ['value' => ['Required' => 1]]]],
						'plain' => [],
					]]],
					'two' => ['Active' => 1, 'ATTRIBUTE' => ['D' => ['size' => []]]],
				]],
			]]],
			'ARTICLE' => ['D' => ['article' => ['Active' => 1, 'ATTRIBUTE' => ['D' => ['size' => ['Value' => '42']]]]]],
		];
		$db->set_object($data);
	}

	protected function tearDown(): void {
		unset($this->C['fremeo/shop']['CData'], $this->C);
		gc_collect_cycles();
		(new Filesystem())->remove($this->tmp);
	}

	private function page(array $data = [], string $error = ''): array {
		if (($data['ACTION'] ?? null) === 'save') {
			$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/fixtures/attribute-set-request.php')
				. ' ' . escapeshellarg($this->tmp . '/data.db') . ' ' . escapeshellarg($this->tmp . '/cache.db')
				. ' ' . escapeshellarg(base64_encode(json_encode($data, JSON_THROW_ON_ERROR)));
			exec($command, $output, $status);
			$this->assertSame(0, $status, implode("\n", $output));
			$this->assertSame($error === '' ? [] : [$error], $output);
			$data = [];
		}
		$C = $this->C;
		$D = $data;
		$F = ['PAGE' => [], 'SETTING' => []];
		include __DIR__ . '/../system/admin__attribute_set.list.php';
		$this->assertSame(['PAGE' => [], 'SETTING' => []], $F);
		return $D;
	}

	public function testShopSettingsRemainAvailableAfterCoreSettingsLoad(): void {
		$data = $this->page();
		$core = new CData(['DB' => ['FILENAME' => $this->tmp . '/core.db', 'FILENAME_C' => $this->tmp . '/core-cache.db']]);
		$core->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$settings = ['SETTING' => ['D' => [
			'Language' => ['Value' => '{"EN":{"Active":1}}'],
			'CustomerGroup' => ['Value' => '{"CORE":{"Active":1}}'],
		]]];
		$core->set_object($settings);
		$filter = ['SETTING' => []];
		$core->get_object($data, $filter);
		$this->assertSame('{"EN":{"Active":1}}', $data['SETTING']['D']['Language']['Value']);
		$this->assertSame('{"DE":{"Active":1}}', $data['R']['AttributeSetSetting']['Language']['Value']);
		$this->assertSame('{"B2B":{"Active":1},"B2":{"Active":1}}', $data['R']['AttributeSetSetting']['CustomerGroup']['Value']);
	}

	public function testPartialUpdatesAndDirectCreationPreserveOtherData(): void {
		$data = $this->page(['ACTION' => 'save', 'ATTRIBUTE_SET' => ['D' => [
			'default' => ['ATTRIBUTE_GROUP' => ['D' => [
				'one' => ['Active' => '0'],
				'two' => ['ATTRIBUTE' => ['D' => ['size' => ['_' => '1']]]],
				'123' => ['Active' => '1', 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Weitere Gruppe']]]],
			]]],
			'456' => ['Active' => '1', 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Neues Set']]], 'ATTRIBUTE_GROUP' => ['D' => [
				'789' => ['Active' => '1', 'CustomerGroup' => 'B2', 'ATTRIBUTE' => ['D' => ['size' => ['_' => '1']]]],
			]]],
		]]]);
		$set = $data['ATTRIBUTE_SET']['D']['default'];
		$this->assertSame('Standard', $set['LANGUAGE']['D']['DE']['Title']);
		$this->assertSame('0', (string)$set['ATTRIBUTE_GROUP']['D']['one']['Active']);
		$this->assertSame('B2B|legacy', $set['ATTRIBUTE_GROUP']['D']['one']['CustomerGroup']);
		$this->assertEquals(1, $set['ATTRIBUTE_GROUP']['D']['one']['ATTRIBUTE']['D']['size']['PROPERTY']['D']['value']['Required']);
		$this->assertArrayHasKey('plain', $set['ATTRIBUTE_GROUP']['D']['one']['ATTRIBUTE']['D']);
		$this->assertArrayHasKey('size', $set['ATTRIBUTE_GROUP']['D']['two']['ATTRIBUTE']['D']);
		$this->assertSame('Weitere Gruppe', $set['ATTRIBUTE_GROUP']['D']['123']['LANGUAGE']['D']['DE']['Title']);
		$this->assertSame('Neues Set', $data['ATTRIBUTE_SET']['D']['456']['LANGUAGE']['D']['DE']['Title']);
		$this->assertSame('B2', $data['ATTRIBUTE_SET']['D']['456']['ATTRIBUTE_GROUP']['D']['789']['CustomerGroup']);
		$this->assertArrayHasKey('size', $data['ATTRIBUTE_SET']['D']['456']['ATTRIBUTE_GROUP']['D']['789']['ATTRIBUTE']['D']);
	}

	public function testGroupPropertyOverridesAreScopedAndCanBeReset(): void {
		$data = $this->page(['ACTION' => 'save', 'ATTRIBUTE_SET' => ['D' => [
			'default' => ['ATTRIBUTE_GROUP' => ['D' => [
				'one' => ['ATTRIBUTE' => ['D' => ['size' => ['PROPERTY' => ['D' => ['value' => [
					'Required' => '0',
					'FieldType' => 'number',
					'Enum' => '["19","22"]',
					'EnumState' => 'overwrite',
					'LANGUAGE' => ['D' => ['DE' => ['Enum' => '["19 Zoll","22 Zoll"]']]],
				]]]]]]],
			]]],
		]]]);

		$groups = $data['ATTRIBUTE_SET']['D']['default']['ATTRIBUTE_GROUP']['D'];
		$property = $groups['one']['ATTRIBUTE']['D']['size']['PROPERTY']['D']['value'];
		$this->assertSame('0', (string)$property['Required']);
		$this->assertSame('number', $property['FieldType']);
		$this->assertSame('["19","22"]', $property['Enum']);
		$this->assertSame('overwrite', $property['EnumState']);
		$this->assertSame('["19 Zoll","22 Zoll"]', $property['LANGUAGE']['D']['DE']['Enum']);
		$this->assertArrayNotHasKey('PROPERTY', $groups['two']['ATTRIBUTE']['D']['size']);
		$this->assertSame('["16","17"]', $data['ATTRIBUTE']['D']['size']['PROPERTY']['D']['value']['Enum']);
		$this->assertSame('["Klein","Mittel"]', $data['ATTRIBUTE']['D']['size']['PROPERTY']['D']['value']['LANGUAGE']['D']['DE']['Enum']);

		$data = $this->page(['ACTION' => 'save', 'ATTRIBUTE_SET' => ['D' => [
			'default' => ['ATTRIBUTE_GROUP' => ['D' => [
				'one' => ['ATTRIBUTE' => ['D' => ['size' => ['PROPERTY' => ['D' => ['value' => '__DELETE__']]]]]],
			]]],
		]]]);
		$this->assertArrayNotHasKey('value', $data['ATTRIBUTE_SET']['D']['default']['ATTRIBUTE_GROUP']['D']['one']['ATTRIBUTE']['D']['size']['PROPERTY']['D'] ?? []);
		$this->assertSame('["16","17"]', $data['ATTRIBUTE']['D']['size']['PROPERTY']['D']['value']['Enum']);
	}

	public function testStructureOverridesCollectionLimitsAndSimpleLocks(): void {
		$save = function (array $attributes, string $error = ''): array {
			$data = $this->page(['ACTION' => 'save', 'ATTRIBUTE_SET' => ['D' => [
				'default' => ['ATTRIBUTE_GROUP' => ['D' => ['one' => ['ATTRIBUTE' => ['D' => $attributes]]]]],
			]]], $error);
			return $data['ATTRIBUTE_SET']['D']['default']['ATTRIBUTE_GROUP']['D']['one']['ATTRIBUTE']['D'];
		};
		$items = $save(['size' => ['StructureType' => 'collection', 'ItemMin' => '0', 'ItemMax' => '3'], 'title' => ['FieldType' => 'document']]);
		$this->assertSame('collection', $items['size']['StructureType']);
		$this->assertSame('0', (string)$items['size']['ItemMin']);
		$this->assertSame('3', (string)$items['size']['ItemMax']);
		$this->assertSame('document', $items['title']['FieldType']);
		$this->assertArrayNotHasKey('StructureType', $items['title']);
		foreach (['4', '-1', '1.5', '9999999999999999999999'] as $min) {
			$items = $save(['size' => ['ItemMin' => $min], 'title' => ['FieldType' => 'image']], 'limits');
			$this->assertSame('0', (string)$items['size']['ItemMin']);
			$this->assertSame('document', $items['title']['FieldType']);
		}
		$items = $save(['size' => ['ItemMax' => '']]);
		$this->assertArrayNotHasKey('ItemMax', $items['size']);
		$items = $save(['size' => ['StructureType' => '', 'ItemMin' => '9']]);
		$this->assertArrayNotHasKey('StructureType', $items['size']);
		$this->assertSame('0', (string)$items['size']['ItemMin']);
		$items = $save(['size' => ['StructureType' => 'simple', 'FieldType' => 'selection', 'PROPERTY' => ['D' => ['value' => '__DELETE__']]]]);
		$this->assertSame('simple', $items['size']['StructureType']);
		$this->assertSame('selection', $items['size']['FieldType']);
		$this->assertEquals(1, $items['size']['PROPERTY']['D']['value']['Required']);
		$save(['size' => ['StructureType' => '']], 'structure');
		$save(['title' => ['StructureType' => 'object']], 'structure');
		$items = $save(['size' => ['FieldType' => 'text']]);
		$this->assertSame('text', $items['size']['FieldType']);
	}

	public function testDeletionAndReloadPreservePoolAndArticles(): void {
		$data = $this->page(['ACTION' => 'save', 'ATTRIBUTE_SET' => ['D' => ['default' => ['ATTRIBUTE_GROUP' => ['D' => [
			'one' => ['ATTRIBUTE' => ['D' => ['size' => '__DELETE__']]],
		]]]]]]);
		$this->assertArrayNotHasKey('size', $data['ATTRIBUTE_SET']['D']['default']['ATTRIBUTE_GROUP']['D']['one']['ATTRIBUTE']['D']);
		$this->page(['ACTION' => 'save', 'ATTRIBUTE_SET' => ['D' => ['default' => '__DELETE__']]]);
		$data = $this->page();
		$this->assertArrayNotHasKey('default', $data['ATTRIBUTE_SET']['D'] ?? []);
		$this->assertArrayHasKey('size', $data['ATTRIBUTE']['D']);
		$stored = [];
		$filter = ['ARTICLE' => ['ATTRIBUTE' => []]];
		$this->C['fremeo/shop']['CData']->get_object($stored, $filter);
		$this->assertSame('42', $stored['ARTICLE']['D']['article']['ATTRIBUTE']['D']['size']['Value']);
	}

	public function testSecurePartialUpdateAndCustomerGroupRemoval(): void {
		$security = new Security();
		$name = $security->registerSecurityD('D[ATTRIBUTE_SET]');
		preg_match('/^SD\[(\d+)\]$/', $name, $match);
		$data = $security->resolveSecureData([$match[1] => ['D' => ['default' => ['ATTRIBUTE_GROUP' => ['D' => [
			'one' => ['CustomerGroup' => ''],
			'two' => '__DELETE__',
		]]]]]]);
		$data['ACTION'] = 'save';
		$data = $this->page($data);
		$groups = $data['ATTRIBUTE_SET']['D']['default']['ATTRIBUTE_GROUP']['D'];
		$this->assertArrayNotHasKey('CustomerGroup', $groups['one']);
		$this->assertArrayHasKey('size', $groups['one']['ATTRIBUTE']['D']);
		$this->assertArrayNotHasKey('two', $groups);
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testTemplateRendersSecureControlsAndEligibleAttributes(): void {
		$data = $this->page();
		$security = new Security();
		$this->C->set('Security', $security);
		$data['C'] = $this->C;
		$data['MODULE']['D']['fremeo/shop'] = ['Active' => 1, 'INFO' => [
			'Type' => 'module', 'ModulDir' => dirname(__DIR__), 'DataDir' => $this->tmp,
		]];
		$this->C->set('Template', new Template($this->C, $data));
		$smarty = new \Smarty();
		$smarty->setCompileDir($this->tmp . '/compiled');
		$smarty->setCacheDir($this->tmp . '/html-cache');
		$smarty->registerPlugin(\Smarty::PLUGIN_MODIFIER, 'strstr', 'strstr');
		$smarty->error_reporting = E_ALL & ~E_WARNING & ~E_NOTICE & ~E_DEPRECATED;
		$policy = new \Smarty_Security($smarty);
		$policy->php_functions = ['max', 'round', 'hrtime', 'rtrim', 'dirname', 'mail', 'base64_encode', 'mb_convert_encoding', 'hash', 'header', 'json_decode', 'json_encode', 'serialize', 'COUNT', 'file_get_contents', 'substr', 'array_key_exists', 'array_merge_recursive', 'array_diff_key', 'str_pad', 'strtotime', 'date', 'ceil', 'array_keys', 'current', 'count', 'strlen', 'strtolower', 'number_format', 'md5', 'in_array', 'is_array', 'time', 'nl2br', 'print_r', 'array_key_first', 'strpos', 'strrpos', 'str_replace', 'isset', 'empty', 'sizeof', 'trim', 'explode', 'implode'];
		$policy->php_modifiers = ['in_array', 'strlen', 'strstr', 'array_keys', 'count', 'COUNT', 'number_format'];
		$policy->secure_dir = [dirname(__DIR__) . '/system/template', __DIR__ . '/../../core/system/template/include'];
		$smarty->enableSecurity($policy);
		$this->C->set('Smarty', $smarty);
		(new LanguageVariable($this->C, $data))->configure($smarty);
		$smarty->assign('D', $data);
		$html = $smarty->fetch('extends:' . dirname(__DIR__) . '/system/template/admin__attribute_set.list.tpl|'
			. __DIR__ . '/../../core/system/template/include/input.tpl');
		$this->assertStringContainsString('Größe &lt;mm&gt;', $html);
		$this->assertStringContainsString('value="size"', $html);
		$this->assertStringNotContainsString('value="plain"', $html);
		$this->assertStringContainsString('data-attribute-property-template="title"', $html);
		$this->assertStringContainsString('data-effective-type="object"', $html);
		$this->assertStringContainsString('data-effective-type="simple"', $html);
		$this->assertStringContainsString('data-attribute-field="[ItemMin]"', $html);
		$this->assertStringContainsString('data-pool-value="selection"', $html);
		$this->assertStringContainsString('legacy', $html);
		$this->assertStringContainsString('data-property-field="[PROPERTY][D][value][Active]"', $html);
		$this->assertStringContainsString('data-property-field="[PROPERTY][D][value][LANGUAGE][D][DE][Enum]"', $html);
		$this->assertStringContainsString('data-initial="[&quot;16&quot;,&quot;17&quot;]"', $html);
		$this->assertStringContainsString('Property aktiv', $html);
		$this->assertStringContainsString('Pool-Auswahl ersetzen', $html);
		$this->assertStringContainsString('data-reset-property="value"', $html);
		$this->assertStringContainsString('data-attribute-property-template="size"', $html);
		$this->assertContains('D[ATTRIBUTE_SET]', $_SESSION['Security']['Map']);
		$this->assertStringContainsString('data-prefix="SD[' . $security->getSecurityD('D[ATTRIBUTE_SET]') . ']"', $html);
		$this->assertStringNotContainsString('ATTRIBUTE_SET_DRAFT', $html);
	}
}
