<?php

require __DIR__ . '/checkout_addresses.php';
$R['Checkout'] = ['Error' => '', 'Items' => [], 'Subtotal' => 0, 'Shipping' => [], 'Payment' => [], 'Total' => null];
if ($R['CheckoutAddresses']['Error'] !== '') $R['Checkout']['Error'] = $R['CheckoutAddresses']['Error'];
$checkoutOrderId = (string)($_SESSION['OrderId'] ?? '');
$checkoutAccountId = $R['MemoAccount']['AccountId'];
$checkoutBasket = $_SESSION['BASKET']['ORDER']['D'][$checkoutOrderId] ?? [];
$R['Checkout']['Billing'] = $checkoutBasket;
$R['Checkout']['Delivery'] = !empty($checkoutBasket['DifferentShipping'])
	? ($checkoutBasket['DELIVERY']['D'][0] ?? []) : $checkoutBasket;
if ($checkoutAccountId === '' && !$R['CheckoutRegistration']['Required']) $R['Checkout']['Error'] = 'checkout_account_error';
if ($R['CheckoutRegistration']['Required'] && !$R['CheckoutRegistration']['Ready'] && $R['Checkout']['Error'] === '') {
	$R['Checkout']['Error'] = 'checkout_registration_required';
}
if ($R['CheckoutRegistration']['Ready']
	&& ($_SESSION['CheckoutRegistration']['Mail'] ?? '') !== trim((string)($checkoutBasket['Mail'] ?? ''))) {
	$R['Checkout']['Error'] = 'checkout_context_error';
}
if (empty($checkoutBasket['ARTICLE']['D'])) $R['Checkout']['Error'] = 'checkout_empty';

$F['SHIPPING']['LANGUAGE'] = [];
$F['SHIPPING']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
$F['PAYMENT']['LANGUAGE'] = [];
$F['PAYMENT']['O'][0]['Sort'] = 'ASC';
$F['PAYMENT']['O'][1]['ID'] = 'ASC';
$F['PAYMENT']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
if (!empty($checkoutBasket['ARTICLE']['D'])) {
	$F['ARTICLE']['W'][0]['ID'] = array_keys($checkoutBasket['ARTICLE']['D']);
	$F['ARTICLE']['W'][1]['ParentId'] = array_keys($checkoutBasket['ARTICLE']['D']);
	$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
}
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['SHIPPING'], $F['PAYMENT'], $F['ARTICLE']);
$checkoutParents = array_values(array_unique(array_filter(array_column($D['ARTICLE']['D'] ?? [], 'ParentId'))));
if ($checkoutParents) {
	$F['ARTICLE']['W'][0]['ID'] = $checkoutParents;
	$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
	$C['fremeo/shop']['CData']->get_object($D, $F);
	unset($F['ARTICLE']);
}
require __DIR__ . '/article_helpers.php';
$checkoutRules = require __DIR__ . '/article_order_rules.php';
foreach ($checkoutBasket['ARTICLE']['D'] ?? [] as $id => $entry) {
	$article = $D['ARTICLE']['D'][$id] ?? [];
	$parent = $D['ARTICLE']['D'][$article['ParentId'] ?? ''] ?? [];
	$quantity = $entry['Stock'] ?? '';
	$rules = $checkoutRules($article, $parent, !empty($D['ARTICLE']['ParentId']['D'][$id]['ARTICLE']['D']),
		is_numeric($quantity) ? (float)$quantity : null);
	if (!$article || (!$parent && !empty($article['ParentId'])) || ($parent && empty($parent['Active'])) || !$rules['available']
		|| !is_numeric($quantity) || !is_finite((float)$quantity) || (float)$quantity <= 0
		|| (float)$quantity < $rules['min'] || ($rules['max'] !== null && (float)$quantity > $rules['max'])
		|| abs((float)$quantity / $rules['step'] - round((float)$quantity / $rules['step'])) > 1e-8) {
		$R['Checkout']['Error'] = 'checkout_article_error';
		continue;
	}
	$price = (float)str_replace(',', '.', str_replace('.', '', $rules['price']['current']));
	if ($price < 0 || !is_finite($price)) {
		$R['Checkout']['Error'] = 'checkout_article_error';
		continue;
	}
	$effective = array_replace_recursive($parent, $article);
	$title = $articleValue($effective, 'Title', 'Title', true);
	$sku = '';
	foreach ($effective['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'] ?? [] as $item) {
		if (($item['PROPERTY']['D']['Type']['Value'] ?? '') === 'Sku') {
			$sku = $item['PROPERTY']['D']['Value']['Value'] ?? '';
			break;
		}
	}
	$variants = [];
	foreach (array_filter(explode('|', $articleValue($parent, 'VarianteGroup', 'VarianteGroup'))) as $group) {
		$value = $articleVariantValue($article, $parent, $group);
		if ($value !== '') $variants[] = $value;
	}
	$R['Checkout']['Items'][$id] = ['Active' => 1, 'Number' => $sku,
		'Title' => $title . ($variants ? ' – ' . implode(', ', $variants) : ''), 'Price' => $price, 'Stock' => (float)$quantity,
		'Unit' => $rules['unit']];
	$R['Checkout']['Subtotal'] += round($price * (float)$quantity, 2);
}
$shippingMethods = require __DIR__ . '/shipping_methods.php';
$checkoutShipping = $shippingMethods($D['ARTICLE']['D'] ?? [], $checkoutBasket['ARTICLE']['D'] ?? [], $D['SHIPPING']['D'] ?? []);
$R['Checkout']['Shipping'] = $checkoutShipping['Methods'];
if ($R['Checkout']['Error'] === '' && $checkoutShipping['Error'] !== '') $R['Checkout']['Error'] = $checkoutShipping['Error'];
foreach ($D['PAYMENT']['D'] ?? [] as $id => $payment) {
	if (empty($payment['Active'])) continue;
	$allowed = true;
	if (!isset($payment['ATTRIBUTE']['D']['OrderLimit']['Active']) || $payment['ATTRIBUTE']['D']['OrderLimit']['Active']) {
		foreach ($payment['ATTRIBUTE']['D']['OrderLimit']['ITEM']['D'] ?? [] as $item) {
			foreach (['MinCart', 'MaxCart'] as $key) {
				$value = $item['PROPERTY']['D'][$key]['Value'] ?? $item['PROPERTY']['D'][$key]['LANGUAGE']['D']['DE']['Value'] ?? '';
				if ($value === '') continue;
				if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < 0) {
					$R['Checkout']['Error'] = 'checkout_payment_limit_error';
					$allowed = false;
				} elseif (($key === 'MinCart' && $R['Checkout']['Subtotal'] < (float)$value)
					|| ($key === 'MaxCart' && $R['Checkout']['Subtotal'] > (float)$value)) $allowed = false;
			}
		}
	}
	if ($allowed) $R['Checkout']['Payment'][$id] = ['Title' => $payment['LANGUAGE']['D']['DE']['Title'] ?? $id,
		'Description' => $payment['LANGUAGE']['D']['DE']['Description'] ?? ''];
}
$R['Checkout']['ShippingKey'] = $_SESSION['BASKET']['ShippingKey'] ?? '';
$R['Checkout']['PaymentId'] = $_SESSION['BASKET']['PaymentId'] ?? '';
if (($R['ACTION'] ?? '') === 'checkoutMethods') {
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
		|| !is_string($R['ShippingKey'] ?? null) || !isset($R['Checkout']['Shipping'][$R['ShippingKey']])
		|| !is_string($R['PaymentId'] ?? null) || !isset($R['Checkout']['Payment'][$R['PaymentId']])) {
		$R['Checkout']['Error'] = 'checkout_method_error';
	} elseif ($R['Checkout']['Error'] === '') {
		$_SESSION['BASKET']['ShippingKey'] = $R['ShippingKey'];
		$_SESSION['BASKET']['PaymentId'] = $R['PaymentId'];
		$R['Checkout']['ShippingKey'] = $R['ShippingKey'];
		$R['Checkout']['PaymentId'] = $R['PaymentId'];
	}
}
$R['Checkout']['SelectedShipping'] = $R['Checkout']['Shipping'][$R['Checkout']['ShippingKey']] ?? null;
$R['Checkout']['SelectedPayment'] = $R['Checkout']['Payment'][$R['Checkout']['PaymentId']] ?? null;
if ($R['Checkout']['SelectedShipping'] && $R['Checkout']['SelectedPayment']) {
	$R['Checkout']['Total'] = round($R['Checkout']['Subtotal'] + $R['Checkout']['SelectedShipping']['Price'], 2);
}
$R['Checkout']['OrderId'] = $checkoutOrderId;
$R['Checkout']['AccountId'] = $checkoutAccountId;
$D['SESSION'] = $_SESSION;
unset($D['SESSION']['CheckoutRegistration']);
