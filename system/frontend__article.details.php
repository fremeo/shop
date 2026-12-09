<?php
if (is_string($R['ArticleId'] ?? null) && $R['ArticleId'] !== '') $D['_ID'] = $R['ArticleId'];
$F['ARTICLE']['W'][0]['ID'] = [$D['_ID']];

$C['fremeo/shop']['CData']->get_object($D,$F);
unset($F['ARTICLE']['W'][0]['ID']);

foreach((array) $D['ARTICLE']['D'] AS $kART => $ART) {
	
	if($ART['ParentId']) {
		$F['ARTICLE']['W'][0]['ID'][] = $ART['ParentId'];
		$F['ARTICLE']['W'][1]['ParentId'][] = $ART['ParentId'];
	} else {
		$F['ARTICLE']['W'][0]['ID'][] = $D['_ID'];
		$F['ARTICLE']['W'][1]['ParentId'][] = $D['_ID'];
	}
}

unset($D['ARTICLE']); #die Variation auswahl wegen der Sortierung wieder entfernt, weil weiter wird dieses Aritkel in der richtigen Reihenfolge geholt.

#$F['ARTICLE']['W'][1]['ParentId'] = [$D['_ID']];
#$F['ARTICLE']['W'][2]['ID'] = [$D['_PID']]; #Wenn Variante aufgemacht, wird muss andere Varianten und parent Artikel ebenfalls ausgeben.
#$F['ARTICLE']['W'][3]['ParentId'] = [$D['_PID']];
$F['ARTICLE']['ATTRIBUTE']['LANGUAGE'] = [];
$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
$F['ARTICLE']['STOCK'] = [];
$F['ARTICLE']['CUSTOMERGROUP'] = [];

$F['ATTRIBUTE']['LANGUAGE'] = [];
$F['PRODUCT_TYPE']['ATTRIBUTE']['PROPERTY'] = [];
$F['LINK'] = [];


$C['fremeo/shop']['CData']->get_object($D,$F);
unset($F['ARTICLE']);
unset($F['ATTRIBUTE']);
unset($F['PRODUCT_TYPE']);
unset($F['LINK']);

$R['ArticleDetail'] = [];
$article = $D['ARTICLE']['D'][$D['_ID']] ?? [];
if ($article) {
	require __DIR__ . '/article_helpers.php';
	$parentId = $article['ParentId'] ?? '';
	$parent = $parentId !== '' ? ($D['ARTICLE']['D'][$parentId] ?? []) : $article;
	$variants = $D['ARTICLE']['ParentId']['D'][$parentId !== '' ? $parentId : $D['_ID']]['ARTICLE']['D'] ?? [];
	$effective = $parentId !== '' ? array_replace_recursive($parent, $article) : $article;
	$R['ArticleDetail']['canMemo'] = !empty($article['Active']) && ($parentId !== '' || !$variants)
		&& ($parentId === '' || !empty($parent['Active']));
	$value = $articleValue;
	$detailValue = static function (array $article, array $parent, string $attribute, string $property, bool $localized = false) use ($value): string {
		$own = $value($article, $attribute, $property, $localized);
		return $own !== '' ? $own : $value(array_replace_recursive($parent, $article), $attribute, $property, $localized);
	};
	$sku = static function (array $article) use ($value): string {
		foreach ($article['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'] ?? [] as $item) {
			if (($item['PROPERTY']['D']['Type']['Value'] ?? '') === 'Sku') return (string)($item['PROPERTY']['D']['Value']['Value'] ?? '');
		}
		return $value($article, 'Sku', 'Sku');
	};
	$R['ArticleDetail']['title'] = $detailValue($article, $parent, 'Title', 'Title', true);
	$R['ArticleDetail']['description'] = $detailValue($article, $parent, 'Description', 'Description', true);
	$R['ArticleDetail']['sku'] = '';
	foreach ($article['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'] ?? [] as $id => $item) {
		$properties = $item['PROPERTY']['D'] ?? [];
		$type = $properties['Type']['Value'] ?? $parent['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'][$id]['PROPERTY']['D']['Type']['Value'] ?? '';
		if ($type === 'Sku' && isset($properties['Value']['Value'])) {
			$R['ArticleDetail']['sku'] = (string)$properties['Value']['Value'];
			break;
		}
	}
	if ($R['ArticleDetail']['sku'] === '') $R['ArticleDetail']['sku'] = $sku($article);
	if ($R['ArticleDetail']['sku'] === '') $R['ArticleDetail']['sku'] = $sku($effective);
	$R['ArticleDetail']['images'] = $articleImages($article, $parentId !== '' ? $parent : [], $D['PRODUCT_TYPE']['D'] ?? []);
	$articlePrices = require __DIR__ . '/article_prices.php';
	$R['ArticleDetail']['price'] = $parentId !== ''
		? $articlePrices($parent, [$article])
		: $articlePrices($article, $variants);
	$orderRules = require __DIR__ . '/article_order_rules.php';
	$R['ArticleDetail']['order'] = $orderRules($article, $parentId !== '' ? $parent : [], $parentId === '' && (bool)$variants);
	$inBasket = $_SESSION['BASKET']['ORDER']['D'][$_SESSION['OrderId'] ?? '']['ARTICLE']['D'][$D['_ID']]['Stock'] ?? 0;
	$inBasket = is_numeric($inBasket) ? (float)$inBasket : 0;
	$schedule = require __DIR__ . '/article_price_schedule.php';
	$R['ArticleDetail']['priceSchedule'] = $schedule($article, $parentId !== '' ? $parent : []);
	$R['ArticleDetail']['priceTiers'] = array_values(array_filter($R['ArticleDetail']['priceSchedule']['entries'],
		static fn ($entry) => $entry['type'] === 'regular'));
	usort($R['ArticleDetail']['priceTiers'], static fn ($a, $b) => $a['minimum'] <=> $b['minimum']);
	foreach ($R['ArticleDetail']['priceTiers'] as &$tier) $tier['formatted'] = number_format($tier['amount'], 2, ',', '.');
	unset($tier);
	$R['ArticleDetail']['inBasket'] = $inBasket;
	if ($R['ArticleDetail']['order']['available']) {
		$order = &$R['ArticleDetail']['order'];
		$order['addMin'] = max($order['step'], ceil(max(0, $order['min'] - $inBasket) / $order['step'] - 1e-10) * $order['step']);
		$order['addMax'] = $order['max'] === null ? null : $order['max'] - $inBasket;
		if ($order['addMax'] !== null && $order['addMax'] < $order['addMin']) $order['available'] = false;
		$R['ArticleDetail']['price'] = $parentId !== ''
			? $articlePrices($parent, [$article], $inBasket + $order['addMin'])
			: $articlePrices($article, [], $inBasket + $order['addMin']);
		unset($order);
	}
	$groups = array_values(array_filter(array_map('trim', explode('|', $value($parent, 'VarianteGroup', 'VarianteGroup'))), 'strlen'));
	$R['ArticleDetail']['groups'] = [];
	$R['ArticleDetail']['variants'] = [];
	$selectedValues = [];
	foreach ($variants as $variantId => $variant) {
		$url = $articleUrl($variant, (string)$variantId, $D['LINK']['D'] ?? []);
		$variantImage = $articleImages($variant, $parent, $D['PRODUCT_TYPE']['D'] ?? [])[0] ?? '';
		$values = [];
		foreach ($groups as $group) {
			$variantValue = $articleVariantValue($variant, $parent, $group);
			$values[$group] = $variantValue;
			if ($variantValue !== '') $R['ArticleDetail']['groups'][$group]['values'][$variantValue] = $variantImage;
		}
		if ((string)$variantId === (string)$D['_ID']) $selectedValues = $values;
		if ($url !== '' && ($variant['Active'] ?? 1)) {
			$R['ArticleDetail']['variants'][] = ['id' => (string)$variantId, 'url' => $url, 'values' => $values];
		}
	}
	foreach ($R['ArticleDetail']['variants'] as &$variant) {
		$variant['values'] = array_map(static fn ($group) => $variant['values'][$group], array_keys($R['ArticleDetail']['groups']));
	}
	unset($variant);
	$R['ArticleDetail']['variants'] = array_values(array_filter($R['ArticleDetail']['variants'],
		static fn ($variant) => $variant['values'] && !in_array('', $variant['values'], true)));
	$R['ArticleDetail']['selected'] = array_map(static fn ($group) => $selectedValues[$group] ?? '', array_keys($R['ArticleDetail']['groups']));
	foreach ($R['ArticleDetail']['groups'] as $group => &$detailGroup) {
		$detailGroup['label'] = $D['ATTRIBUTE']['D'][$group]['LANGUAGE']['D']['DE']['Title'] ?? $group;
	}
	unset($detailGroup);
}