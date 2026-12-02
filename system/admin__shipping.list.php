<?php

if (($R['ACTION'] ?? null) === 'save') {
	$C['fremeo/shop']['CData']->set_object($D);
	header('Location: ?R[Page]=admin__shipping.list&R[ModuleId]=fremeo/shop', true, 303);
	exit;
}

$F['SHIPPING']['LANGUAGE'] = [];
$F['SHIPPING']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
$F['ATTRIBUTE']['LANGUAGE'] = [];
$F['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$F['SETTING'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['SHIPPING'], $F['ATTRIBUTE'], $F['SETTING']);

if (($R['ACTION'] ?? null) === 'new') {
	$timestamp = microtime(true);
	do {
		$R['Id'] = sprintf('%u', crc32((string)$timestamp));
		$timestamp += 0.000001;
	} while (isset($D['SHIPPING']['D'][$R['Id']]));
	if (is_string($R['DraftShipping'] ?? null) && preg_match('/^[0-9]{1,10}$/D', $R['DraftShipping'])
		&& !isset($D['SHIPPING']['D'][$R['DraftShipping']])) {
		$R['Id'] = $R['DraftShipping'];
	}
	$D['SHIPPING']['D'][$R['Id']] = ['Active' => 1];
}

$timestamp = microtime(true);
do {
	$R['ShippingDraftItem'] = sprintf('%u', crc32((string)$timestamp));
	$timestamp += 0.000001;
	$shippingItemExists = $R['ShippingDraftItem'] === '0';
	foreach ($D['SHIPPING']['D'][$R['Id'] ?? '']['ATTRIBUTE']['D'] ?? [] as $attribute) {
		if (isset($attribute['ITEM']['D'][$R['ShippingDraftItem']])) $shippingItemExists = true;
	}
} while ($shippingItemExists);
