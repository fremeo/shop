<?php

$R['CheckoutComplete'] = false;
if (($R['ACTION'] ?? '') === 'goCheckout') {
	require __DIR__ . '/checkout_data.php';
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
		|| ($R['OrderId'] ?? '') !== $checkoutOrderId || ($R['AccountId'] ?? '') !== $checkoutAccountId) {
		$R['Checkout']['Error'] = 'checkout_context_error';
	}
	if ($R['Checkout']['Total'] === null) $R['Checkout']['Error'] = 'checkout_method_error';
	if (($D['CheckoutTerms'] ?? '') != '1' || ($D['CheckoutRevocation'] ?? '') != '1' || ($D['CheckoutPrivacy'] ?? '') != '1') {
		$R['Checkout']['Error'] = 'checkout_consent_error';
	}
	if (($_SESSION['CheckoutReview'] ?? []) !== [
		'AccountId' => $checkoutAccountId, 'OrderId' => $checkoutOrderId, 'Basket' => $checkoutBasket,
		'Items' => $R['Checkout']['Items'], 'Shipping' => $R['Checkout']['SelectedShipping'], 'PaymentId' => $R['Checkout']['PaymentId'],
	]) $R['Checkout']['Error'] = 'checkout_context_error';
	if ($R['Checkout']['Error'] === '') {
		$checkoutExisting = [];
		if ($checkoutAccountId !== '') {
			$F['ACCOUNT']['W'][0]['ID'] = [$checkoutAccountId];
			$F['ACCOUNT']['ORDER']['W'][0]['ID'] = [$checkoutOrderId];
			$C['fremeo/shop']['CData']->get_object($checkoutExisting, $F);
			unset($F['ACCOUNT']);
		}
		if (isset($checkoutExisting['ACCOUNT']['D'][$checkoutAccountId]['ORDER']['D'][$checkoutOrderId])) {
			$R['Checkout']['Error'] = 'checkout_duplicate_error';
		} else {
			$checkoutSave = [];
			if ($R['CheckoutRegistration']['Required']) {
				$F['USER'] = [];
				$checkoutUsers = [];
				$C['fremeo/core']['CData']->get_object($checkoutUsers, $F);
				unset($F['USER']);
				do {
					$checkoutUserId = (string)crc32((string)(int)(microtime(true) * 1000000));
				} while (isset($checkoutUsers['USER']['D'][$checkoutUserId]));
				unset($checkoutUsers);
				$checkoutUser = [];
				$checkoutUser['USER']['D'][$checkoutUserId] = [
					'Active' => 1, 'Mail' => $_SESSION['CheckoutRegistration']['Mail'],
					'Password' => $_SESSION['CheckoutRegistration']['PasswordHash'],
					'GROUP' => ['D' => ['user' => ['Active' => 1]]],
				];
				$C['fremeo/core']['CData']->set_object($checkoutUser);
				unset($checkoutUser);
				if (session_status() === PHP_SESSION_ACTIVE) session_regenerate_id(true);
				$_SESSION['UserId'] = $checkoutUserId;
				require __DIR__ . '/account__account.php';
				$checkoutAccountId = $R['MemoAccount']['AccountId'];
				$checkoutSave = $checkoutAddressChanges($checkoutAccountId, [], $checkoutBasket);
				$_SESSION['CheckoutAddressAccountId'] = $checkoutAccountId;
			}
			$checkoutSave['ACCOUNT']['D'][$checkoutAccountId]['ORDER']['D'][$checkoutOrderId] = $checkoutBasket;
			$checkoutSave['ACCOUNT']['D'][$checkoutAccountId]['ORDER']['D'][$checkoutOrderId]['Active'] = 1;
			$checkoutSave['ACCOUNT']['D'][$checkoutAccountId]['ORDER']['D'][$checkoutOrderId]['Number'] = $checkoutOrderId;
			$checkoutSave['ACCOUNT']['D'][$checkoutAccountId]['ORDER']['D'][$checkoutOrderId]['DateTime'] = time();
			$checkoutSave['ACCOUNT']['D'][$checkoutAccountId]['ORDER']['D'][$checkoutOrderId]['PaymentId'] = $R['Checkout']['PaymentId'];
			$checkoutSave['ACCOUNT']['D'][$checkoutAccountId]['ORDER']['D'][$checkoutOrderId]['ARTICLE']['D'] = $R['Checkout']['Items'];
			do {
				$checkoutShippingLine = (string)crc32((string)(int)(microtime(true) * 1000000));
			} while (isset($R['Checkout']['Items'][$checkoutShippingLine]));
			$checkoutSave['ACCOUNT']['D'][$checkoutAccountId]['ORDER']['D'][$checkoutOrderId]['ARTICLE']['D'][$checkoutShippingLine] = [
				'Active' => 1, 'Title' => $R['Checkout']['SelectedShipping']['Title'],
				'Stock' => 1, 'Price' => $R['Checkout']['SelectedShipping']['Price'],
			];
			$checkoutSave['ACCOUNT']['D'][$checkoutAccountId]['ORDER']['D'][$checkoutOrderId]['DELIVERY']['D'][0]['ShippingId'] = $R['Checkout']['SelectedShipping']['Id'];
			if (empty($checkoutBasket['DifferentShipping'])) {
				foreach (['FName', 'LName', 'Street', 'HNumber', 'Postcode', 'City', 'CountryId', 'Phone', 'Mail'] as $checkoutField) {
					$checkoutSave['ACCOUNT']['D'][$checkoutAccountId]['ORDER']['D'][$checkoutOrderId]['DELIVERY']['D'][0][$checkoutField] = $checkoutBasket[$checkoutField] ?? '';
				}
			}
			$C['fremeo/shop']['CData']->set_object($checkoutSave);
			$_SESSION['CheckoutCompleted'] = ['OrderId' => $checkoutOrderId, 'AccountId' => $checkoutAccountId];
			unset($_SESSION['OrderId'], $_SESSION['BASKET'], $_SESSION['CheckoutReview'], $_SESSION['CheckoutRegistration']);
			header('Location: ?R[Page]=frontend__checkout_thankyou&R[ModuleId]=fremeo/shop', true, 303);
			exit;
		}
	}
	http_response_code(422);
}
$R['CheckoutComplete'] = isset($_SESSION['CheckoutCompleted']);
$R['CompletedOrder'] = $_SESSION['CheckoutCompleted'] ?? [];
