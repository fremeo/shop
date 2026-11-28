<?php

$attributePattern = (require __DIR__ . '/default/default.pattern.php')['ATTRIBUTE'];
$D['R']['AttributeStructureTypes'] = $attributePattern['StructureType']['enum'];
$D['R']['AttributeFieldTypes'] = $attributePattern['FieldType']['enum'];

if (($D['ACTION'] ?? null) === 'save') {
	$stored = [];
	$structureFilter = [];
	$structureFilter['ATTRIBUTE'] = [];
	$structureFilter['ATTRIBUTE_SET']['ATTRIBUTE_GROUP']['ATTRIBUTE'] = [];
	$C['fremeo/shop']['CData']->get_object($stored, $structureFilter);
	$structureError = '';
	foreach ($D['ATTRIBUTE_SET']['D'] ?? [] as $setId => $set) {
		if (!is_array($set) || ($set['Active'] ?? 0) == -2) continue;
		foreach ($set['ATTRIBUTE_GROUP']['D'] ?? [] as $groupId => $group) {
			if (!is_array($group) || ($group['Active'] ?? 0) == -2) continue;
			foreach ($group['ATTRIBUTE']['D'] ?? [] as $id => $attribute) {
				if (!is_array($attribute) || ($attribute['Active'] ?? 0) == -2) continue;
				$poolType = $stored['ATTRIBUTE']['D'][$id]['StructureType'] ?? '';
				$previous = $stored['ATTRIBUTE_SET']['D'][$setId]['ATTRIBUTE_GROUP']['D'][$groupId]['ATTRIBUTE']['D'][$id] ?? [];
				$previousType = $previous['StructureType'] ?? '';
				$type = $previousType ?: $poolType;
				if (array_key_exists('StructureType', $attribute)) {
					$override = $attribute['StructureType'];
					$type = $override === '' ? $poolType : $override;
					if (($override !== '' && !in_array($override, $attributePattern['StructureType']['enum'], true))
						|| ($previousType === 'simple' && $override !== 'simple')
						|| ($poolType === 'simple' && $type !== 'simple')) {
						$structureError = 'structure';
						break 3;
					}
				}
				if ($poolType === 'simple') $type = 'simple';
				$target = &$D['ATTRIBUTE_SET']['D'][$setId]['ATTRIBUTE_GROUP']['D'][$groupId]['ATTRIBUTE']['D'][$id];
				if ($type !== 'object' && $type !== 'collection') unset($target['PROPERTY']);
				if ($type !== 'simple') unset($target['FieldType']);
				if ($type !== 'collection') {
					unset($target['ItemMin'], $target['ItemMax']);
				} elseif (array_key_exists('ItemMin', $attribute) || array_key_exists('ItemMax', $attribute)) {
					$limits = [];
					foreach (['ItemMin', 'ItemMax'] as $field) {
						$value = array_key_exists($field, $attribute) ? $attribute[$field] : ($previous[$field] ?? '');
						if ($value === '') continue;
						if ((!is_string($value) && !is_int($value)) || !ctype_digit((string)$value)) {
							$structureError = 'limits';
							break 4;
						}
						$limits[$field] = ltrim((string)$value, '0');
					}
					if (isset($limits['ItemMin'], $limits['ItemMax'])) {
						$min = $limits['ItemMin'];
						$max = $limits['ItemMax'];
						if (strlen($min) > strlen($max) || (strlen($min) === strlen($max) && strcmp($min, $max) > 0)) {
							$structureError = 'limits';
							break 3;
						}
					}
				}
				unset($target);
			}
		}
	}
	unset($target);
	if ($structureError === '') {
		$C['fremeo/shop']['CData']->set_object($D);
		header('Location: ?R[Page]=admin__attribute_set.list&R[ModuleId]=fremeo/shop', true, 303);
		exit;
	}
	http_response_code(422);
	unset($D['ATTRIBUTE_SET']);
	$D['R']['AttributeStructureError'] = $structureError;
}

$F['ATTRIBUTE_SET']['LANGUAGE'] = [];
$F['ATTRIBUTE_SET']['ATTRIBUTE_GROUP']['LANGUAGE'] = [];
$F['ATTRIBUTE_SET']['ATTRIBUTE_GROUP']['ATTRIBUTE']['PROPERTY'] = [];
$F['ATTRIBUTE_SET']['ATTRIBUTE_GROUP']['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$F['ATTRIBUTE']['LANGUAGE'] = [];
$F['ATTRIBUTE']['PROPERTY'] = [];
$F['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$F['SETTING'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['ATTRIBUTE_SET'], $F['ATTRIBUTE']);
$D['R']['AttributeSetSetting'] = $D['SETTING']['D'] ?? [];
