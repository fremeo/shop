<?php

$F['ACCOUNT']['ORDER']['ARTICLE'] = [];
$F['ACCOUNT']['ORDER']['DELIVERY'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['ACCOUNT']);
$R['OrderAdmin'] = ['Rows' => []];
foreach ($D['ACCOUNT']['D'] ?? [] as $accountId => $account) {
	foreach ($account['ORDER']['D'] ?? [] as $orderId => $order) {
		$total = 0;
		foreach ($order['ARTICLE']['D'] ?? [] as $item) {
			$total += round((float)($item['Stock'] ?? 0) * (float)($item['Price'] ?? 0), 2);
		}
		$R['OrderAdmin']['Rows'][] = [
			'AccountId' => (string)$accountId, 'OrderId' => (string)$orderId,
			'Total' => round($total, 2), 'DateTime' => (int)($order['DateTime'] ?? 0),
		];
	}
}
usort($R['OrderAdmin']['Rows'], static fn (array $a, array $b): int => $b['DateTime'] <=> $a['DateTime']
	?: strcmp($a['AccountId'] . ':' . $a['OrderId'], $b['AccountId'] . ':' . $b['OrderId']));
