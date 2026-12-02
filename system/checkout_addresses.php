<?php

require __DIR__ . '/account__account.php';
require __DIR__ . '/checkout_registration.php';
$R['CheckoutAddresses'] = ['Error' => '', 'AccountId' => $R['MemoAccount']['AccountId'], 'CanSkip' => false];
$checkoutAddressAccountId = $R['MemoAccount']['AccountId'];
unset($D['ACCOUNT']);
if ($checkoutAddressAccountId === '' && !$R['CheckoutRegistration']['Required']) {
	$R['CheckoutAddresses']['Error'] = 'checkout_account_error';
	return;
}
$checkoutAddressAccount = [];
if ($checkoutAddressAccountId !== '') {
	$F['ACCOUNT']['W'][0]['ID'] = [$checkoutAddressAccountId];
	$F['ACCOUNT']['ADDRESS'] = [];
	$C['fremeo/shop']['CData']->get_object($D, $F);
	unset($F['ACCOUNT']);
	$checkoutAddressAccount = $D['ACCOUNT']['D'][$checkoutAddressAccountId];
}
$checkoutAddressId = $checkoutAddressAccount['InvoiceAddressId'] ?? '';
$R['CheckoutAddresses']['CanSkip'] = !empty($checkoutAddressAccount['ADDRESS']['D'][$checkoutAddressId]['Active']);
$checkoutAddressOrderId = (string)($_SESSION['OrderId'] ?? '');
$checkoutAddressFields = ['FName', 'LName', 'Street', 'HNumber', 'Postcode', 'City', 'CountryId', 'Phone', 'Mail'];
$checkoutAddressChanges = static function (string $accountId, array $account, array $basket) use ($checkoutAddressFields): array {
	$save = [];
	$rows = ['billing' => $basket];
	if (!empty($basket['DifferentShipping'])) $rows['delivery'] = $basket['DELIVERY']['D'][0] ?? [];
	foreach ($rows as $kind => $row) {
		$address = [];
		foreach ($checkoutAddressFields as $field) $address[$field] = (string)($row[$field] ?? '');
		$id = '';
		foreach ($account['ADDRESS']['D'] ?? [] as $existingId => $existing) {
			if (empty($existing['Active'])) continue;
			$matches = true;
			foreach ($checkoutAddressFields as $field) {
				if ((string)($existing[$field] ?? '') !== $address[$field]) $matches = false;
			}
			if ($matches) { $id = (string)$existingId; break; }
		}
		if ($id === '') {
			do {
				$id = (string)crc32((string)(int)(microtime(true) * 1000000));
			} while (isset($account['ADDRESS']['D'][$id]));
			$address['Active'] = 1;
			$save['ACCOUNT']['D'][$accountId]['ADDRESS']['D'][$id] = $address;
			$account['ADDRESS']['D'][$id] = $address;
		}
		if ($kind === 'billing') $save['ACCOUNT']['D'][$accountId]['InvoiceAddressId'] = $id;
	}
	return $save;
};
if (isset($_SESSION['CheckoutAddressAccountId']) && $_SESSION['CheckoutAddressAccountId'] !== $checkoutAddressAccountId) {
	foreach ($checkoutAddressFields as $field) unset($_SESSION['BASKET']['ORDER']['D'][$checkoutAddressOrderId][$field]);
	unset($_SESSION['BASKET']['ORDER']['D'][$checkoutAddressOrderId]['Company'],
		$_SESSION['BASKET']['ORDER']['D'][$checkoutAddressOrderId]['DELIVERY'],
		$_SESSION['BASKET']['ORDER']['D'][$checkoutAddressOrderId]['DifferentShipping'], $_SESSION['CheckoutReview']);
}

if (($R['ACTION'] ?? '') === 'checkoutAddressSave') {
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
		|| ($R['AccountId'] ?? '') !== $checkoutAddressAccountId
		|| ($R['OrderId'] ?? '') !== $checkoutAddressOrderId || $checkoutAddressOrderId === '') {
		$R['CheckoutAddresses']['Error'] = 'checkout_context_error';
	} else {
		$checkoutAddressInput = $R['BASKET']['ORDER']['D'][$checkoutAddressOrderId] ?? [];
		$checkoutAddressRows = ['billing' => $checkoutAddressInput];
		if (!empty($checkoutAddressInput['DifferentShipping'])) $checkoutAddressRows['delivery'] = $checkoutAddressInput['DELIVERY']['D'][0] ?? [];
		if ($checkoutAddressAccountId !== '') {
			$checkoutAddressSave = $checkoutAddressChanges($checkoutAddressAccountId, $checkoutAddressAccount, $checkoutAddressInput);
			$C['fremeo/shop']['CData']->set_object($checkoutAddressSave);
		}
		$checkoutAddressBasket = &$_SESSION['BASKET']['ORDER']['D'][$checkoutAddressOrderId];
		foreach ($checkoutAddressFields as $field) $checkoutAddressBasket[$field] = (string)($checkoutAddressInput[$field] ?? '');
		$checkoutAddressBasket['Company'] = (string)($checkoutAddressInput['Company'] ?? '');
		$checkoutAddressBasket['DifferentShipping'] = empty($checkoutAddressInput['DifferentShipping']) ? 0 : 1;
		if ($checkoutAddressBasket['DifferentShipping']) {
			foreach ($checkoutAddressFields as $field) $checkoutAddressBasket['DELIVERY']['D'][0][$field] = (string)($checkoutAddressRows['delivery'][$field] ?? '');
		}
		$_SESSION['CheckoutAddressAccountId'] = $checkoutAddressAccountId;
		unset($checkoutAddressBasket, $_SESSION['CheckoutReview']);
	}
} elseif (($R['ACTION'] ?? '') === 'checkoutAddressSelect') {
	$id = $R['AddressId'] ?? '';
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($R['AccountId'] ?? '') !== $checkoutAddressAccountId
		|| !is_string($id) || empty($checkoutAddressAccount['ADDRESS']['D'][$id]['Active'])
		|| !in_array($R['AddressKind'] ?? '', ['billing', 'delivery'], true) || $checkoutAddressOrderId === '') {
		$R['CheckoutAddresses']['Error'] = 'checkout_context_error';
	} else {
		$checkoutAddressBasket = &$_SESSION['BASKET']['ORDER']['D'][$checkoutAddressOrderId];
		if ($R['AddressKind'] === 'delivery') {
			$checkoutAddressBasket['DifferentShipping'] = 1;
			$target = &$checkoutAddressBasket['DELIVERY']['D'][0];
		} else {
			$target = &$checkoutAddressBasket;
		}
		foreach ($checkoutAddressFields as $field) $target[$field] = (string)($checkoutAddressAccount['ADDRESS']['D'][$id][$field] ?? '');
		unset($target['Company']);
		unset($target, $checkoutAddressBasket, $_SESSION['CheckoutReview']);
		$_SESSION['CheckoutAddressAccountId'] = $checkoutAddressAccountId;
	}
} elseif (!empty($R['CheckoutStart']) && $R['CheckoutAddresses']['CanSkip'] && $checkoutAddressOrderId !== '') {
	foreach ($checkoutAddressFields as $field) $_SESSION['BASKET']['ORDER']['D'][$checkoutAddressOrderId][$field] = (string)($checkoutAddressAccount['ADDRESS']['D'][$checkoutAddressId][$field] ?? '');
	unset($_SESSION['BASKET']['ORDER']['D'][$checkoutAddressOrderId]['Company']);
	$_SESSION['BASKET']['ORDER']['D'][$checkoutAddressOrderId]['DifferentShipping'] = 0;
	$_SESSION['CheckoutAddressAccountId'] = $checkoutAddressAccountId;
	unset($_SESSION['CheckoutReview']);
}
if ($R['CheckoutRegistration']['Error'] !== '') $R['CheckoutAddresses']['Error'] = $R['CheckoutRegistration']['Error'];
$D['SESSION'] = $_SESSION;
unset($D['SESSION']['CheckoutRegistration']);
