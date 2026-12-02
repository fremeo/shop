<?php

if (($R['ACTION'] ?? null) === 'save') {
	$C['fremeo/shop']['CData']->set_object($D);
	header('Location: ?R[Page]=admin__payment.list&R[ModuleId]=fremeo/shop', true, 303);
	exit;
}

$F['PAYMENT']['LANGUAGE'] = [];
$F['PAYMENT']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
$F['PAYMENT']['O'][0]['Sort'] = 'ASC';
$F['PAYMENT']['O'][0]['ID'] = 'ASC';
$F['ATTRIBUTE']['LANGUAGE'] = [];
$F['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$F['SETTING'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['PAYMENT'], $F['ATTRIBUTE'], $F['SETTING']);

if (($R['ACTION'] ?? null) === 'new') {
	$timestamp = microtime(true);
	do {
		$R['Id'] = sprintf('%u', crc32((string)$timestamp));
		$timestamp += 0.000001;
	} while (isset($D['PAYMENT']['D'][$R['Id']]));
	if (is_string($R['DraftPayment'] ?? null) && preg_match('/^[0-9]{1,10}$/D', $R['DraftPayment'])
		&& !isset($D['PAYMENT']['D'][$R['DraftPayment']])) {
		$R['Id'] = $R['DraftPayment'];
	}
	$D['PAYMENT']['D'][$R['Id']] = ['Active' => 1];
}

$timestamp = microtime(true);
do {
	$R['PaymentDraftItem'] = sprintf('%u', crc32((string)$timestamp));
	$timestamp += 0.000001;
	$paymentItemExists = $R['PaymentDraftItem'] === '0';
	foreach ($D['PAYMENT']['D'][$R['Id'] ?? '']['ATTRIBUTE']['D'] ?? [] as $attribute) {
		if (isset($attribute['ITEM']['D'][$R['PaymentDraftItem']])) $paymentItemExists = true;
	}
} while ($paymentItemExists);
