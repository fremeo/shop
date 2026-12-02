<?php
require __DIR__ . '/account__account.php';
$R['OrderError'] = '';
$orderAccountId = $R['MemoAccount']['AccountId'];
unset($D['ACCOUNT']);
if ($orderAccountId === '') {
	$R['OrderError'] = 'account';
	return;
}
$F['ACCOUNT']['W'][0]['ID'] = [$orderAccountId];
$F['ACCOUNT']['ORDER']['ARTICLE'] = [];
$F['ACCOUNT']['ORDER']['DELIVERY']['ARTICLE'] = [];
$F['ACCOUNT']['ORDER']['O'][0]['DateTime'] = 'DESC';
if (($R['Page'] ?? '') === 'account__order.details') {
	if (!is_string($R['OrderId'] ?? null) || $R['OrderId'] === '') {
		$R['OrderError'] = 'missing';
		unset($F['ACCOUNT']);
		return;
	}
	$F['ACCOUNT']['ORDER']['W'][0]['ID'] = [$R['OrderId']];
}
$F['PAYMENT']['LANGUAGE'] = [];
$F['SHIPPING']['LANGUAGE'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['ACCOUNT'], $F['PAYMENT'], $F['SHIPPING']);
$R['OrderTotals'] = [];
foreach ($D['ACCOUNT']['D'][$orderAccountId]['ORDER']['D'] ?? [] as $id => $order) {
	$sum = 0;
	foreach ($order['ARTICLE']['D'] ?? [] as $item) $sum += round((float)($item['Price'] ?? 0) * (float)($item['Stock'] ?? 0), 2);
	$R['OrderTotals'][$id] = round($sum, 2);
}
if (($R['Page'] ?? '') === 'account__order.details' && !isset($R['OrderTotals'][$R['OrderId']])) $R['OrderError'] = 'missing';
