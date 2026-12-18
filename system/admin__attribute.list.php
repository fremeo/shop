<?php

$F['ATTRIBUTE']['LANGUAGE'] = [];
$F['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
if (($R['ACTION'] ?? null) === 'save') {
	header('Content-Type: application/json; charset=utf-8');
	$C['fremeo/shop']['CData']->set_object($D);
	unset($D['ATTRIBUTE']);
	$C['fremeo/shop']['CData']->get_object($D, $F);
	unset($F['ATTRIBUTE']);
	echo json_encode(['id' => $R['AttributeId'] ?? null, 'attributes' => $D['ATTRIBUTE']['D'] ?? []], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
	exit;
}
$pattern = [];
$C['fremeo/shop']['CData']->get_Pattern($pattern);
$D['R']['AttributeFieldTypes'] = $pattern['PATTERN']['ATTRIBUTE']['D']['PROPERTY']['FieldType']['enum'];
$D['R']['AttributeSections'] = $pattern['PATTERN']['ATTRIBUTE']['Section']['enum'];
$D['R']['AttributeRoles'] = $pattern['PATTERN']['ATTRIBUTE']['Role']['enum'];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['ATTRIBUTE']);
