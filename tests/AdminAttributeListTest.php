<?php
namespace fremeo\shop\tests;

use fremeo\core\Container;
use fremeo\core\LanguageVariable;
use fremeo\core\Security;
use fremeo\core\Template;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Filesystem\Filesystem;

class AdminAttributeListTest extends TestCase {
	public function testCoreMiddlewarePrecedesAttributePage(): void {
		$C = new Container();
		$C->set('Setting', new class {
			public function get(string $module, string $key): ?string { return null; }
		});
		$D = [];
		$modules = [
			'fremeo/core' => ['Active' => 1, 'INFO' => ['Type' => 'core', 'ModulDir' => realpath(__DIR__ . '/../../core')]],
			'fremeo/shop' => ['Active' => 1, 'INFO' => ['Type' => 'module', 'ModulDir' => realpath(__DIR__ . '/..')]],
		];
		$chain = (new Template($C, $D))->getExtends($modules, 'fremeo/shop', 'admin__attribute.list')['php'];
		$paths = array_map('realpath', $chain);
		$core = array_search(realpath(__DIR__ . '/../../core/system/index.php'), $paths, true);
		$page = array_search(realpath(__DIR__ . '/../system/admin__attribute.list.php'), $paths, true);
		$this->assertNotFalse($core);
		$this->assertNotFalse($page);
		$this->assertLessThan($page, $core);
	}

	private function save(string $file, array $input, string $method = 'POST', string $role = 'user'): array {
		$id = $input['id'];
		$request = ['R' => ['AttributeId' => $id], 'D' => ['ATTRIBUTE' => ['D' => [$id => $input['data']]]]];
		if (isset($input['other'])) $request['D']['ARTICLE'] = $input['other'];
		$command = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(__DIR__ . '/fixtures/attribute-request.php')
			. ' ' . escapeshellarg($file) . ' ' . escapeshellarg(base64_encode(json_encode($request, JSON_THROW_ON_ERROR))) . ' ' . escapeshellarg($method) . ' ' . escapeshellarg($role);
		exec($command, $output, $exit);
		$this->assertSame(0, $exit, implode("\n", $output));
		if ($role === 'denied') {
			$this->assertSame([], $output);
			return [];
		}
		return json_decode(implode("\n", $output), true, 512, JSON_THROW_ON_ERROR);
	}

	public function testCustomIdsAndPartialUpdate(): void {
		$tmp = sys_get_temp_dir() . '/attribute_ids_' . bin2hex(random_bytes(6));
		$file = $tmp . '/data.db';
		try {
			$result = $this->save($file, ['id' => 'length', 'data' => ['Active' => 1,
				'PROPERTY' => ['D' => [
					'new_2' => ['Active' => 1],
					'unit' => ['Active' => 1],
					'123' => ['Active' => 1],
				]],
			]]);
			$this->assertSame('length', $result['id']);
			$this->assertCount(3, $result['attributes']['length']['PROPERTY']['D']);
			$this->assertArrayHasKey('new_2', $result['attributes']['length']['PROPERTY']['D']);
			$this->assertArrayHasKey('unit', $result['attributes']['length']['PROPERTY']['D']);
			$result = $this->save($file, ['id' => 'length', 'data' => ['PROPERTY' => ['D' => [
				'new_2' => ['Active' => 0], 'unit' => ['Active' => 1],
			]]]]);
			$this->assertCount(3, $result['attributes']['length']['PROPERTY']['D']);
			$this->assertSame('0', (string)$result['attributes']['length']['PROPERTY']['D']['new_2']['Active']);
			$result = $this->save($file, ['id' => '0', 'data' => ['Active' => 1]]);
			$this->assertSame('0', $result['id']);
			$this->assertArrayHasKey(0, $result['attributes']);
		} finally {
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}

	public function testActivePartialUpdatesPreserveAttributeData(): void {
		$tmp = sys_get_temp_dir() . '/attribute_active_' . bin2hex(random_bytes(6));
		$file = $tmp . '/data.db';
		try {
			$this->save($file, ['id' => 'size', 'data' => [
				'Active' => 1, 'Section' => 'ARTICLE',
				'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Größe']]],
				'PROPERTY' => ['D' => ['value' => ['FieldType' => 'text']]],
			]]);
			foreach (['0', '1'] as $active) {
				$result = $this->save($file, ['id' => 'size', 'data' => ['Active' => $active]]);
				$this->assertSame($active, (string)$result['attributes']['size']['Active']);
				$this->assertSame('Größe', $result['attributes']['size']['LANGUAGE']['D']['DE']['Title']);
				$this->assertSame('text', $result['attributes']['size']['PROPERTY']['D']['value']['FieldType']);
				$this->assertSame('ARTICLE', $result['attributes']['size']['Section']);
			}
			$result = $this->save($file, ['id' => 'size', 'data' => ['Section' => 'SHIPPING']]);
			$this->assertSame('SHIPPING', $result['attributes']['size']['Section']);
			$result = $this->save($file, ['id' => 'size', 'data' => ['Section' => '']]);
			$this->assertArrayNotHasKey('Section', $result['attributes']['size']);
			foreach (['Core', 'Spec'] as $role) {
				$result = $this->save($file, ['id' => 'size', 'data' => ['Role' => $role]]);
				$this->assertSame($role, $result['attributes']['size']['Role']);
				$this->assertSame('Größe', $result['attributes']['size']['LANGUAGE']['D']['DE']['Title']);
			}
			$result = $this->save($file, ['id' => 'size', 'data' => ['Role' => '']]);
			$this->assertArrayNotHasKey('Role', $result['attributes']['size']);
		} finally {
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}

	public function testPropertyRequiredPartialUpdatesPreserveOtherFields(): void {
		$tmp = sys_get_temp_dir() . '/attribute_required_' . bin2hex(random_bytes(6));
		$file = $tmp . '/data.db';
		try {
			$this->save($file, ['id' => 'size', 'data' => [
				'Active' => 1, 'PROPERTY' => ['D' => ['value' => ['FieldType' => 'text', 'Required' => '1']]],
			]]);
			foreach (['0', '1'] as $required) {
				$result = $this->save($file, ['id' => 'size', 'data' => [
					'PROPERTY' => ['D' => ['value' => ['Required' => $required]]],
				]]);
				$property = $result['attributes']['size']['PROPERTY']['D']['value'];
				$this->assertSame($required, (string)$property['Required']);
				$this->assertSame('text', $property['FieldType']);
			}
		} finally {
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}

	public function testCreateUpdateAndDeleteWithDirectDataTree(): void {
		$tmp = sys_get_temp_dir() . '/attribute_api_' . bin2hex(random_bytes(6));
		$file = $tmp . '/data.db';
		$db = new \phploader\CData(['DB' => ['FILENAME' => $file, 'FILENAME_C' => $file . '.cache']]);
		$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		try {
			$this->save($file, ['id' => '123', 'data' => ['Active' => 1]], 'POST', 'denied');
			$stored = [];
			$filter = ['ATTRIBUTE' => []];
			$db->get_object($stored, $filter);
			$this->assertArrayNotHasKey('123', $stored['ATTRIBUTE']['D'] ?? []);
			$result = $this->save($file, ['id' => '123', 'data' => [
				'Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Maße']]],
				'PROPERTY' => ['D' => ['456' => ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Wert']]]]]],
			]]);
			$id = $result['id'];
			$this->assertCount(1, $result['attributes']);
			$this->assertMatchesRegularExpression('/^[0-9]{1,10}$/D', $id);
			$property = array_key_first($result['attributes'][$id]['PROPERTY']['D']);
			$this->assertMatchesRegularExpression('/^[0-9]{1,10}$/D', (string)$property);
			$seed = [
				'ATTRIBUTE' => ['D' => [$id => ['LANGUAGE' => ['D' => ['EN' => ['Title' => 'Size'], 'DE' => ['Enum' => '["de"]']]],
					'PROPERTY' => ['D' => [$property => ['Enum' => '["x"]', 'LANGUAGE' => ['D' => ['DE' => ['Enum' => '["property"]']]]]]]]]],
				'ARTICLE' => ['D' => ['product' => ['ATTRIBUTE' => ['D' => [$id => ['ITEM' => ['D' => ['item' => ['PROPERTY' => ['D' => ['value' => ['Value' => '42']]]]]]]]]]]],
			];
			$db->set_object($seed);
			$result = $this->save($file, ['id' => $id, 'data' => ['Active' => 1]], 'GET');
			$this->assertArrayNotHasKey('Type', $result['attributes'][$id]);
			$this->assertArrayNotHasKey('I18n', $result['attributes'][$id]);
			$this->assertSame('["x"]', $result['attributes'][$id]['PROPERTY']['D'][$property]['Enum']);
			$result = $this->save($file, ['id' => $id, 'data' => [
				'Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Länge']]],
				'PROPERTY' => ['D' => [$property => ['Active' => 1, 'Enum' => 'bad', 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Zahl', 'Enum' => 'bad']]]]]],
			], 'other' => ['D' => ['product' => ['ATTRIBUTE' => ['D' => [$id => ['ITEM' => ['D' => ['item' => ['PROPERTY' => ['D' => ['value' => ['Value' => 'changed']]]]]]]]]]]]]);
			$this->assertArrayNotHasKey('Type', $result['attributes'][$id]);
			$this->assertArrayNotHasKey('I18n', $result['attributes'][$id]);
			$this->assertSame('Size', $result['attributes'][$id]['LANGUAGE']['D']['EN']['Title']);
			$this->assertSame('["de"]', $result['attributes'][$id]['LANGUAGE']['D']['DE']['Enum']);
			$this->assertSame('bad', $result['attributes'][$id]['PROPERTY']['D'][$property]['Enum']);
			$this->assertSame('bad', $result['attributes'][$id]['PROPERTY']['D'][$property]['LANGUAGE']['D']['DE']['Enum']);
			$result = $this->save($file, ['id' => $id, 'data' => ['PROPERTY' => ['D' => [$property => ['Active' => 1]]]]]);
			$this->assertCount(1, $result['attributes'][$id]['PROPERTY']['D']);
			$result = $this->save($file, ['id' => $id, 'data' => ['PROPERTY' => ['D' => [$property => '__DELETE__']]]]);
			$this->assertEmpty($result['attributes'][$id]['PROPERTY']['D'] ?? []);
			$this->save($file, ['id' => $id, 'data' => '__DELETE__']);
			$stored = [];
			$filter = ['ARTICLE' => ['ATTRIBUTE' => ['ITEM' => ['PROPERTY' => []]]]];
			$db->get_object($stored, $filter);
			$this->assertSame('changed', $stored['ARTICLE']['D']['product']['ATTRIBUTE']['D'][$id]['ITEM']['D']['item']['PROPERTY']['D']['value']['Value']);
		} finally {
			unset($db);
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}

	public function testCorePermittedGuestCanSave(): void {
		$tmp = sys_get_temp_dir() . '/attribute_guest_' . bin2hex(random_bytes(6));
		try {
			$result = $this->save($tmp . '/data.db', ['id' => 'guest', 'data' => ['Active' => 1]], 'POST', 'guest');
			$this->assertSame('1', (string)$result['attributes']['guest']['Active']);
		} finally {
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}

	public function testPropertiesAndItemBounds(): void {
		$tmp = sys_get_temp_dir() . '/attribute_structure_' . bin2hex(random_bytes(6));
		$file = $tmp . '/data.db';
		try {
			$result = $this->save($file, ['id' => 'size', 'data' => [
				'Active' => 1, 'ItemMin' => '0', 'ItemMax' => '3',
				'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Größe']]],
				'PROPERTY' => ['D' => ['value' => [
					'Active' => 1, 'FieldType' => 'select', 'I18n' => 1, 'Enum' => '["19","22"]',
					'LANGUAGE' => ['D' => ['DE' => ['Enum' => '["19 Zoll","22 Zoll"]']]],
				]]],
			]]);
			$attribute = $result['attributes']['size'];
			$this->assertArrayNotHasKey('StructureType', $attribute);
			$this->assertSame('0', (string)$attribute['ItemMin']);
			$this->assertSame('3', (string)$attribute['ItemMax']);
			$this->assertSame('select', $attribute['PROPERTY']['D']['value']['FieldType']);
			$this->assertSame('["19","22"]', $attribute['PROPERTY']['D']['value']['Enum']);
			$this->assertSame('["19 Zoll","22 Zoll"]', $attribute['PROPERTY']['D']['value']['LANGUAGE']['D']['DE']['Enum']);
			$result = $this->save($file, ['id' => 'size', 'data' => ['ItemMax' => '4']]);
			$this->assertSame('4', (string)$result['attributes']['size']['ItemMax']);
			$this->assertSame('select', $result['attributes']['size']['PROPERTY']['D']['value']['FieldType']);
			$this->assertSame('1', (string)$result['attributes']['size']['Active']);
			$result = $this->save($file, ['id' => 'size', 'data' => ['PROPERTY' => ['D' => ['value' => '__DELETE__']]]]);
			$this->assertArrayNotHasKey('value', $result['attributes']['size']['PROPERTY']['D'] ?? []);
			$result = $this->save($file, ['id' => 'size', 'data' => '__DELETE__']);
			$this->assertArrayNotHasKey('size', $result['attributes']);
		} finally {
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}

	public function testListLoadsIntoDataTree(): void {
		$tmp = sys_get_temp_dir() . '/attribute_load_' . bin2hex(random_bytes(6));
		$C = new Container();
		$db = new \phploader\CData(['DB' => ['FILENAME' => $tmp . '/data.db', 'FILENAME_C' => $tmp . '/cache.db']]);
		$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$db->registerPattern(require __DIR__ . '/../system/default/default.pattern.php');
		$db->registerPattern(['ATTRIBUTE' => ['D' => ['PROPERTY' => ['FieldType' => ['enum' => [0 => 'registered-type']]]]]]);
		$C->set('CData', $db, 'fremeo/shop');
		try {
			$seed = ['ATTRIBUTE' => ['D' => ['length' => ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Länge']]]]]]];
			$db->set_object($seed);
			$D = ['OTHER' => ['keep' => 1], 'ATTRIBUTE' => ['D' => ['injected' => ['Active' => 1]]]];
			$F = ['OTHER' => []];
			$R = [];
			include __DIR__ . '/../system/admin__attribute.list.php';
			$this->assertSame('registered-type', $D['R']['AttributeFieldTypes'][0]);
			$this->assertSame(['ARTICLE', 'SHIPPING', 'PAYMENT', 'SUPPLIER'], $D['R']['AttributeSections']);
			$this->assertSame(['Core', 'Spec'], $D['R']['AttributeRoles']);
			$this->assertSame('Länge', $D['ATTRIBUTE']['D']['length']['LANGUAGE']['D']['DE']['Title']);
			$this->assertArrayHasKey('injected', $D['ATTRIBUTE']['D']);
			$this->assertSame(['keep' => 1], $D['OTHER']);
			$this->assertArrayNotHasKey('ATTRIBUTE', $F);
			$this->assertArrayHasKey('OTHER', $F);
		} finally {
			unset($C, $db);
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}

	#[\PHPUnit\Framework\Attributes\WithoutErrorHandler]
	public function testTemplateRendersWindowAndDirectDataPaths(): void {
		$tmp = sys_get_temp_dir() . '/attribute_list_' . bin2hex(random_bytes(6));
		$C = new Container();
		$C->set('Filesystem', new Filesystem());
		$security = new Security();
		$security->SecurityActive = false;
		$C->set('Security', $security);
		$db = new \phploader\CData(['DB' => ['FILENAME' => $tmp . '/data.db', 'FILENAME_C' => $tmp . '/cache.db']]);
		$db->registerPattern(require __DIR__ . '/../../core/system/default/default.global.pattern.php');
		$C->set('CData', $db, 'fremeo/shop');
		$C->set('CData', $db, 'fremeo/core');
		$pattern = (require __DIR__ . '/../system/default/default.pattern.php')['ATTRIBUTE'];
		$this->assertSame(['text', 'number', 'select', 'checkbox', 'radio', 'multiselect', 'json', 'textarea', 'wysiwyg', 'datetime', 'image', 'fileinput'], $pattern['D']['PROPERTY']['FieldType']['enum']);
		$D = ['C' => $C, 'R' => ['AttributeFieldTypes' => $pattern['D']['PROPERTY']['FieldType']['enum'], 'AttributeSections' => $pattern['Section']['enum'], 'AttributeRoles' => $pattern['Role']['enum']],
			'ATTRIBUTE' => ['D' => ['size' => ['LANGUAGE' => ['D' => ['DE' => ['Title' => '</script><b>']]]]]],
			'MODULE' => ['D' => ['fremeo/core' => ['Active' => 1, 'INFO' => [
				'Type' => 'core', 'ModulDir' => realpath(__DIR__ . '/../../core'), 'DataDir' => $tmp,
			]], 'fremeo/shop' => ['Active' => 1, 'INFO' => [
				'Type' => 'module', 'ModulDir' => dirname(__DIR__), 'DataDir' => $tmp,
			]]]],
		];
		try {
			$C->set('Template', new Template($C, $D));
			$smarty = new \Smarty();
			$smarty->error_reporting = E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED;
			$smarty->setCompileDir($tmp . '/compiled');
			$smarty->setCacheDir($tmp . '/cache');
			$smarty->addTemplateDir(__DIR__ . '/../../core/system/template');
			$smarty->registerPlugin(\Smarty::PLUGIN_MODIFIER, 'strstr', 'strstr');
			$policy = new \Smarty_Security($smarty);
			$policy->php_functions = ['json_encode', 'json_decode', 'isset', 'empty', 'count', 'md5', 'trim', 'strpos', 'in_array', 'str_replace', 'explode', 'date'];
			$policy->php_modifiers = ['in_array', 'strlen', 'strstr', 'array_keys', 'count', 'COUNT', 'number_format'];
			$policy->secure_dir = [dirname(__DIR__) . '/system/template', __DIR__ . '/../../core/system/template'];
			$smarty->enableSecurity($policy);
			$C->set('Smarty', $smarty);
			(new LanguageVariable($C, $D))->configure($smarty);
			$smarty->assign('D', $D);
			$html = $smarty->fetch('extends:' . dirname(__DIR__) . '/system/template/admin__attribute.list.tpl|' . __DIR__ . '/../../core/system/template/include/input.tpl');
			$this->assertStringContainsString('id="attributeWindow"', $html);
			$this->assertStringContainsString('id="attributeTabs"', $html);
			$this->assertMatchesRegularExpression('/<th>Aktiv<\/th>\s*<th>ID<\/th>\s*<th>Titel<\/th>\s*<th>Rolle<\/th>/', $html);
			$this->assertStringContainsString("copy.title = id", $html);
			$this->assertStringContainsString("copy.setAttribute('aria-label', config.copyId + ': ' + id)", $html);
			$this->assertStringContainsString('navigator.clipboard.writeText(id)', $html);
			$this->assertStringContainsString("row.insertCell().textContent = data.Role || ''", $html);
			$this->assertStringContainsString('id="attributeInputSection"', $html);
			$this->assertStringContainsString('id="attributeInputRole"', $html);
			$this->assertStringContainsString('value="Core"', $html);
			$this->assertStringContainsString('value="Spec"', $html);
			$this->assertStringContainsString("field(parent, sectionConfig.role, path + '[Role]', data.Role, 'role')", $html);
			$this->assertStringContainsString('value="ARTICLE"', $html);
			$this->assertStringContainsString("field(parent, sectionConfig.section, path + '[Section]', data.Section, 'section')", $html);
			$this->assertStringContainsString("(data.Section || '') !== selectedSection", $html);
			$this->assertStringContainsString('id="attributeApply"', $html);
			$this->assertMatchesRegularExpression('/id="attributeSave"[^>]*>\\s*OK\\s*<\\/button>.*id="attributeCancel"[^>]*>.*id="attributeApply"/s', $html);
			$this->assertStringContainsString('id="attributeInputCheckbox"', $html);
			$this->assertStringContainsString('id="attributeDialogForm"', $html);
			$this->assertStringContainsString('window.input_initializeForms(document)', $html);
			$this->assertStringContainsString('new FormData(dialogForm)', $html);
			$this->assertStringNotContainsString('input.dataset.initial', $html);
			$this->assertStringContainsString('id="attributeListForm"', $html);
			$this->assertStringContainsString('id="attributeListSave"', $html);
			$this->assertStringContainsString('new FormData(listForm)', $html);
			$this->assertStringContainsString("Number(first.Sort == null || first.Sort === '') - Number(second.Sort == null || second.Sort === '')", $html);
			$this->assertStringContainsString('Number(first.Sort) - Number(second.Sort)', $html);
			$this->assertStringContainsString("(first.LANGUAGE?.D?.DE?.Title || a).localeCompare(second.LANGUAGE?.D?.DE?.Title || b, 'de')", $html);
			$this->assertStringContainsString("D[ATTRIBUTE][D][' + id + '][Active]", $html);
			$this->assertStringContainsString("actions.className = 'text-end'", $html);
			$this->assertStringContainsString('fa-solid fa-pen', $html);
			$this->assertStringContainsString('fa-solid fa-trash', $html);
			$this->assertStringContainsString("edit.setAttribute('aria-label', config.edit)", $html);
			$this->assertStringContainsString("remove.setAttribute('aria-label', config.delete)", $html);
			$this->assertStringContainsString("deleted.add(id)", $html);
			$this->assertStringContainsString("deleted.forEach(id => form.append(", $html);
			$this->assertStringNotContainsString('<th>Typ</th>', $html);
			$this->assertStringContainsString('data-type="Feldtyp"', $html);
			$this->assertStringContainsString('data-required="Pflichtfeld"', $html);
			$this->assertStringContainsString("field(parent, config.required, path + '[Required]', data.Required, 'checkbox')", $html);
			$this->assertStringNotContainsString('data-structure=', $html);
			$this->assertStringContainsString('value="select"', $html);
			$this->assertStringNotContainsString('R[Token]', $html);
			$this->assertStringNotContainsString('data-token=', $html);
			$this->assertStringContainsString('input_onmouseout', $html);
			$this->assertStringNotContainsString('</script><b>', $html);
			$this->assertStringNotContainsString('data-name-prefix=', $html);
			$this->assertStringNotContainsString('D[AttributeJson]', $html);
			$this->assertStringContainsString('D[ATTRIBUTE][D][template][Active]', $html);
		} finally {
			unset($C['fremeo/core']['CData'], $C['fremeo/shop']['CData'], $db, $D, $C, $smarty);
			gc_collect_cycles();
			(new Filesystem())->remove($tmp);
		}
	}
}
