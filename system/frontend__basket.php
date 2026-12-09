<?php

if(($D['SESSION']['BASKET']['ORDER']['D'][ ($D['SESSION']['OrderId']??null) ]['ARTICLE']['D']??null)) {
	$F['ARTICLE']['W'][0]['ID'] = array_keys( $D['SESSION']['BASKET']['ORDER']['D'][ $D['SESSION']['OrderId'] ]['ARTICLE']['D']); #Lade Alle Artikel die im Warenkorb liegen
	
	$C['fremeo/shop']['CData']->get_object($d,$F); 
	$F['ARTICLE']['W'][1]['ID'] = array_keys($d['ARTICLE']['ParentId']['D']); #Vater IDs hollen


	$F['ARTICLE']['ATTRIBUTE']['LANGUAGE'] = [];
	$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
	#$F['ARTICLE']['STOCK'] = [];
	$F['ARTICLE']['CUSTOMERGROUP'] = [];
	$F['PRODUCT_TYPE']['ATTRIBUTE']['PROPERTY'] = [];
	$C['fremeo/shop']['CData']->get_object($D, $F);
	unset($F['ARTICLE']);
	unset($F['PRODUCT_TYPE']);
	$R['BasketItems'] = [];
	$R['BasketSum'] = 0;
	require __DIR__ . '/article_helpers.php';
	$orderRules = require __DIR__ . '/article_order_rules.php';
	foreach ($D['SESSION']['BASKET']['ORDER']['D'][$D['SESSION']['OrderId']]['ARTICLE']['D'] as $id => $entry) {
		$article = $D['ARTICLE']['D'][$id] ?? [];
		$parent = $D['ARTICLE']['D'][$article['ParentId'] ?? ''] ?? [];
		$effective = array_replace_recursive($parent, $article);
		$sku = '';
		foreach ($article['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'] ?? [] as $item) {
			if (($item['PROPERTY']['D']['Type']['Value'] ?? '') === 'Sku') {
				$sku = $item['PROPERTY']['D']['Value']['Value'] ?? '';
				break;
			}
		}
		$title = '';
		foreach ($effective['ATTRIBUTE']['D']['Title']['ITEM']['D'] ?? [] as $item) {
			$title = $item['PROPERTY']['D']['Title']['LANGUAGE']['D']['DE']['Value'] ?? '';
			if ($title !== '') break;
		}
		if ($title === '') $title = $effective['ATTRIBUTE']['D']['Title']['LANGUAGE']['D']['DE']['Value'] ?? '';
		$images = $articleImages($article, $parent, $D['PRODUCT_TYPE']['D'] ?? []);
		$variantValues = [];
		if ($parent) {
			$groups = array_filter(array_map('trim', explode('|', $articleValue($parent, 'VarianteGroup', 'VarianteGroup'))), 'strlen');
			foreach ($groups as $group) {
				$value = $articleVariantValue($article, $parent, $group);
				if ($value !== '') $variantValues[] = $value;
			}
		}
		$quantity = is_numeric($entry['Stock'] ?? null) ? (float)$entry['Stock'] : 1;
		$rules = $orderRules($article, $parent, false, $quantity);
		$price = $rules['price'] ?? null;
		$amount = $price === null ? null : (float)str_replace(',', '.', str_replace('.', '', $price['current']));
		$sum = $amount === null || !is_numeric($entry['Stock'] ?? null) ? null : $amount * (float)$entry['Stock'];
		if ($sum === null) $R['BasketSum'] = null;
		elseif ($R['BasketSum'] !== null) $R['BasketSum'] += $sum;
		$R['BasketItems'][$id] = ['sku' => $sku, 'title' => $title, 'image' => $images[0] ?? '', 'variants' => $variantValues, 'rules' => $rules, 'price' => $price, 'sum' => $sum];
	}
}
$F['SHIPPING']['LANGUAGE'] = [];
$F['SHIPPING']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['SHIPPING']);
$shippingMethods = require __DIR__ . '/shipping_methods.php';
$R['BasketShipping'] = $shippingMethods($D['ARTICLE']['D'] ?? [],
	$D['SESSION']['BASKET']['ORDER']['D'][$D['SESSION']['OrderId'] ?? '']['ARTICLE']['D'] ?? [], $D['SHIPPING']['D'] ?? []);
require __DIR__ . '/checkout_addresses.php';