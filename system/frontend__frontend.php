<?php

$F ??= [];

$newOrderId = static function () use ($C): string {
	do {
		$orderId = hash('crc32b', (string)(int)(microtime(true) * 1000000));
		$orderCheck = [];
		$orderFilter = [];
		$orderFilter['ACCOUNT']['ORDER']['W'][0]['ID'] = [$orderId];
		$C['fremeo/shop']['CData']->get_object($orderCheck, $orderFilter);
		$exists = isset($_SESSION['BASKET']['ORDER']['D'][$orderId]);
		foreach ($orderCheck['ACCOUNT']['D'] ?? [] as $account) {
			if (isset($account['ORDER']['D'][$orderId])) $exists = true;
		}
	} while ($exists);
	return $orderId;
};

$applyBasketArticle = static function (string $action, string $id, $quantity, array $article, array $parent, bool $hasVariants) use ($newOrderId, &$D): bool {
	$orderId = $_SESSION['OrderId'] ?? '';
	$existing = $_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D'][$id]['Stock'] ?? null;
	$total = (float)$quantity;
	if ($action === 'addArticleToBasket' && $existing !== null) {
		if (!is_numeric($existing) || !is_finite((float)$existing)) return false;
		$total += (float)$existing;
	}
	$orderRules = require __DIR__ . '/article_order_rules.php';
	$rules = $orderRules($article, $parent, $hasVariants, $total);
	if (!$article || (!$parent && !empty($article['ParentId'])) || !$rules['available']
		|| $total < $rules['min'] || ($rules['max'] !== null && $total > $rules['max'])
		|| abs($total / $rules['step'] - round($total / $rules['step'])) > 1e-8) return false;
	if ($orderId === '') {
		$orderId = $newOrderId();
		$_SESSION['OrderId'] = $orderId;
	}
	$_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D'][$id]['Stock'] = $total;
	$D['SESSION'] = $_SESSION;
	return true;
};

if (($R['Page'] ?? '') === 'frontend__checkout_step2' && ($D['CheckoutAction'] ?? '') === 'addToBasket'
	&& !isset($R['ACTION'])) {
	$R['ACTION'] = $D['CheckoutAction'];
}

switch($R['ACTION']??null) {

	case 'addToBasket':

	foreach ($R['BASKET']['ORDER']['D'] ?? [] as $basketOrder) {
		if (isset($basketOrder['ARTICLE'])) {
			$R['BasketError'] = true;
			http_response_code(422);
			break 2;
		}
	}
	if(!($_SESSION['OrderId']??null)) {
		$_SESSION['OrderId'] = $newOrderId();
		if (isset($R['BASKET']['ORDER']['D'][0])) {
			$R['BASKET']['ORDER']['D'][$_SESSION['OrderId']] = $R['BASKET']['ORDER']['D'][0];
			unset($R['BASKET']['ORDER']['D'][0]);
		}
	}

	$C['CShop']->updateBasket($R);
	$D['SESSION'] = $_SESSION;

	break;
	case 'addArticleToBasket':
	case 'updateBasketArticle':
	case 'removeBasketArticle':
		$id = $R['ArticleId'] ?? null;
		$quantity = $D['BasketQuantity'] ?? null;
		$orderId = $_SESSION['OrderId'] ?? '';
		if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !is_string($id) || $id === ''
			|| ($R['ACTION'] !== 'removeBasketArticle'
				&& (!is_scalar($quantity) || !is_numeric($quantity) || !is_finite((float)$quantity)
					|| (float)$quantity < 0 || ($R['ACTION'] === 'addArticleToBasket' && (float)$quantity === 0.0)))) {
			$R['BasketError'] = true;
			http_response_code(422);
			break;
		}
		$existing = $_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D'][$id]['Stock'] ?? null;
		if ($R['ACTION'] !== 'addArticleToBasket' && $existing === null) {
			$R['BasketError'] = true;
			http_response_code(422);
			break;
		}
		if ($R['ACTION'] === 'removeBasketArticle' || ($R['ACTION'] === 'updateBasketArticle' && (float)$quantity === 0.0)) {
			unset($_SESSION['BASKET']['ORDER']['D'][$orderId]['ARTICLE']['D'][$id]);
			$D['SESSION'] = $_SESSION;
			break;
		}
		$basketData = [];
		$basketFilter = [];
		$basketFilter['ARTICLE']['W'][0]['ID'] = [$id];
		$basketFilter['ARTICLE']['W'][1]['ParentId'] = [$id];
		$basketFilter['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
		$C['fremeo/shop']['CData']->get_object($basketData, $basketFilter);
		$basketArticle = $basketData['ARTICLE']['D'][$id] ?? [];
		$basketParent = [];
		if (!empty($basketArticle['ParentId'])) {
			$parentData = [];
			$parentFilter = [];
			$parentFilter['ARTICLE']['W'][0]['ID'] = [$basketArticle['ParentId']];
			$parentFilter['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
			$C['fremeo/shop']['CData']->get_object($parentData, $parentFilter);
			$basketParent = $parentData['ARTICLE']['D'][$basketArticle['ParentId']] ?? [];
		}
		if (!$applyBasketArticle($R['ACTION'], $id, $quantity, $basketArticle, $basketParent,
			!empty($basketData['ARTICLE']['ParentId']['D'][$id]['ARTICLE']['D']))) {
			$R['BasketError'] = true;
			http_response_code(422);
			break;
		}
		$R['BasketAdded'] = $R['ACTION'] === 'addArticleToBasket';
		break;
	case 'goCheckout':
	// Der Abschluss wird ausschliesslich von der Checkout-Seite verarbeitet.
	break;
}

unset($F['NAVIGATION_NODE']);
$F['NAVIGATION_NODE']['W'][0]['Active'] = 1;
$F['NAVIGATION_NODE']['LANGUAGE'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['NAVIGATION_NODE']);

$navigationLinkIds = [];
$navigationChildren = [];
foreach ($D['NAVIGATION_NODE']['D'] ?? [] as $id => $node) {
	$navigationChildren[(string)($node['ParentId'] ?? '')][] = (string)$id;
	$linkId = (string)($node['LANGUAGE']['D']['DE']['LinkId'] ?? '');
	if ($linkId !== '') $navigationLinkIds[$linkId] = $linkId;
}
unset($F['LINK']);
if ($navigationLinkIds) {
	$F['LINK']['W'][0]['ID'] = array_values($navigationLinkIds);
	$F['LINK']['W'][1]['Active'] = 1;
	$C['fremeo/shop']['CData']->get_object($D, $F);
}
unset($F['LINK']);

$navigationOrder = new \Collator('de');
$navigationSorted = function (string $parentId) use (&$D, $navigationChildren, $navigationOrder): array {
	$ids = $navigationChildren[$parentId] ?? [];
	usort($ids, fn($a, $b) =>
		((int)($D['NAVIGATION_NODE']['D'][$a]['Sort'] ?? 0) <=> (int)($D['NAVIGATION_NODE']['D'][$b]['Sort'] ?? 0))
		?: $navigationOrder->compare(
			(string)($D['NAVIGATION_NODE']['D'][$a]['LANGUAGE']['D']['DE']['Title'] ?? ''),
			(string)($D['NAVIGATION_NODE']['D'][$b]['LANGUAGE']['D']['DE']['Title'] ?? ''))
		?: strcmp($a, $b));
	return $ids;
};
$navigationItem = function (string $id, int $level) use (&$D): ?array {
	$node = $D['NAVIGATION_NODE']['D'][$id];
	$linkId = (string)($node['LANGUAGE']['D']['DE']['LinkId'] ?? '');
	$link = $D['LINK']['D'][$linkId] ?? null;
	if (!$link) return null;
	return ['Id' => $id, 'Level' => $level,
		'Title' => (string)($node['LANGUAGE']['D']['DE']['Title'] ?? ''),
		'Url' => (string)($link['FromURL'] ?? '')];
};
$navigationDescendants = function (string $id, int $level) use (&$navigationDescendants, $navigationSorted, $navigationItem): array {
	$items = [];
	foreach ($navigationSorted($id) as $child) {
		$item = $navigationItem($child, $level);
		if ($item !== null) $items[] = $item;
		array_push($items, ...$navigationDescendants($child, $level + 1));
	}
	return $items;
};
$R['ShopNavigation'] = [];
foreach ($navigationSorted('') as $id) {
	$item = $navigationItem($id, 0);
	if ($item !== null) $R['ShopNavigation'][] = $item + ['Children' => $navigationDescendants($id, 1)];
}
unset($navigationLinkIds, $navigationChildren, $navigationOrder, $navigationSorted, $navigationItem, $navigationDescendants);
