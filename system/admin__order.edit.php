<?php

$R['OrderAdmin'] = ['Error' => false];
$orderAccountId = $R['AccountId'] ?? '';
$orderId = $R['Id'] ?? '';
if (!is_string($orderAccountId) || !preg_match('/^[A-Za-z0-9_-]+$/D', $orderAccountId)
	|| !is_string($orderId) || !preg_match('/^[A-Za-z0-9_-]+$/D', $orderId)) {
	$R['OrderAdmin']['Error'] = true;
	return;
}
$F['ACCOUNT']['W'][0]['ID'] = [$orderAccountId];
$F['ACCOUNT']['ORDER']['W'][0]['ID'] = [$orderId];
$F['ACCOUNT']['ORDER']['ARTICLE'] = [];
$F['ACCOUNT']['ORDER']['DELIVERY']['ARTICLE'] = [];
$orderExisting = [];
$C['fremeo/shop']['CData']->get_object($orderExisting, $F);
unset($F['ACCOUNT']);
if (!isset($orderExisting['ACCOUNT']['D'][$orderAccountId]['ORDER']['D'][$orderId])) {
	$R['OrderAdmin']['Error'] = true;
	return;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && in_array($R['ACTION'] ?? '', ['save', 'addDelivery'], true)) {
	if ($R['ACTION'] === 'addDelivery') {
		$order = $orderExisting['ACCOUNT']['D'][$orderAccountId]['ORDER']['D'][$orderId];
		do {
			$deliveryId = (string)crc32((string)(int)(microtime(true) * 1000000));
		} while (isset($order['DELIVERY']['D'][$deliveryId])
			|| isset($D['ACCOUNT']['D'][$orderAccountId]['ORDER']['D'][$orderId]['DELIVERY']['D'][$deliveryId]));
		$delivery = ['Active' => 1];
		$address = array_replace($order['DELIVERY']['D'][0] ?? $order,
			$D['ACCOUNT']['D'][$orderAccountId]['ORDER']['D'][$orderId]['DELIVERY']['D'][0] ?? []);
		foreach (['FName', 'LName', 'Street', 'HNumber', 'Postcode', 'City', 'CountryId', 'Phone', 'Mail', 'ShippingId'] as $field) {
			$delivery[$field] = $address[$field] ?? '';
		}
		$D['ACCOUNT']['D'][$orderAccountId]['ORDER']['D'][$orderId]['DELIVERY']['D'][$deliveryId] = $delivery;
	}
	$C['fremeo/shop']['CData']->set_object($D);
	header('Location: ?' . http_build_query(['R' => ['Page' => 'admin__order.edit', 'ModuleId' => 'fremeo/shop',
		'AccountId' => $orderAccountId, 'Id' => $orderId]]), true, 303);
	exit;
}
$D['ACCOUNT'] = $orderExisting['ACCOUNT'];
$F['SHIPPING']['LANGUAGE'] = [];
$F['PAYMENT']['LANGUAGE'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['SHIPPING'], $F['PAYMENT']);
$R['OrderAdmin']['ShippingOptions'] = [];
$R['OrderAdmin']['PaymentOptions'] = [];
foreach (['SHIPPING' => 'ShippingOptions', 'PAYMENT' => 'PaymentOptions'] as $type => $key) {
	foreach ($D[$type]['D'] ?? [] as $id => $method) {
		$R['OrderAdmin'][$key][] = $id . '|' . ($method['LANGUAGE']['D']['DE']['Title'] ?? $id);
	}
}
