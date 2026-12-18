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

if (in_array($R['Page'] ?? '', ['account__order', 'account__order.details'], true)) {
	$orderArticleIds = [];
	foreach ($D['ACCOUNT']['D'][$orderAccountId]['ORDER']['D'] ?? [] as $order) {
		foreach ($order['ARTICLE']['D'] ?? [] as $id => $item) $orderArticleIds[$id] = $id;
	}
	$R['OrderImages'] = [];
	if ($orderArticleIds) {
		$F['ARTICLE']['W'][0]['ID'] = array_values($orderArticleIds);
		$F['ARTICLE']['W'][1]['ParentId'] = array_values($orderArticleIds);
		$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
		$F['PRODUCT_TYPE']['ATTRIBUTE']['PROPERTY'] = [];
		$C['fremeo/shop']['CData']->get_object($D, $F);
		unset($F['ARTICLE'], $F['PRODUCT_TYPE']);
		$orderParents = array_values(array_unique(array_filter(array_column($D['ARTICLE']['D'] ?? [], 'ParentId'))));
		if ($orderParents) {
			$F['ARTICLE']['W'][0]['ID'] = $orderParents;
			$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
			$C['fremeo/shop']['CData']->get_object($D, $F);
			unset($F['ARTICLE']);
		}
		require __DIR__ . '/article_helpers.php';
		foreach ($orderArticleIds as $id) {
			$article = $D['ARTICLE']['D'][$id] ?? [];
			if (!$article) continue;
			$images = $articleImages($article, $D['ARTICLE']['D'][$article['ParentId'] ?? ''] ?? [], $D['PRODUCT_TYPE']['D'] ?? []);
			$R['OrderImages'][$id] = $images[0] ?? '';
		}
	}
	if (($R['Page'] ?? '') === 'account__order' && ($R['ACTION'] ?? '') === 'reorder' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
		&& is_string($R['OrderId'] ?? null)) {
		$order = $D['ACCOUNT']['D'][$orderAccountId]['ORDER']['D'][$R['OrderId']] ?? [];
		$R['ReorderResult'] = ['OrderId' => $R['OrderId'], 'Added' => false];
		foreach ($order['ARTICLE']['D'] ?? [] as $id => $item) {
			$quantity = $item['Stock'] ?? null;
			$article = $D['ARTICLE']['D'][$id] ?? [];
			if (!$article || !is_numeric($quantity) || !is_finite((float)$quantity) || (float)$quantity <= 0) continue;
			if ($applyBasketArticle('addArticleToBasket', (string)$id, $quantity, $article,
				$D['ARTICLE']['D'][$article['ParentId'] ?? ''] ?? [],
				!empty($D['ARTICLE']['ParentId']['D'][$id]['ARTICLE']['D']))) $R['ReorderResult']['Added'] = true;
		}
	}
}
