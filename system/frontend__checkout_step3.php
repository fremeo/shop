<?php
require __DIR__ . '/checkout_data.php';
if ($R['Checkout']['Total'] === null && $R['Checkout']['Error'] === '') {
	$R['Checkout']['Error'] = 'checkout_method_error';
}
if ($R['Checkout']['Error'] === '') {
	$_SESSION['CheckoutReview'] = [
		'AccountId' => $checkoutAccountId, 'OrderId' => $checkoutOrderId, 'Basket' => $checkoutBasket,
		'Items' => $R['Checkout']['Items'], 'Shipping' => $R['Checkout']['SelectedShipping'], 'PaymentId' => $R['Checkout']['PaymentId'],
	];
}
