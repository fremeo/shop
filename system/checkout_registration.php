<?php

$R['CheckoutRegistration'] = ['Required' => empty($_SESSION['UserId']), 'Ready' => false, 'Error' => ''];
$checkoutRegistrationOrderId = (string)($_SESSION['OrderId'] ?? '');
if (!$R['CheckoutRegistration']['Required']
	|| ($_SESSION['CheckoutRegistration']['OrderId'] ?? '') !== $checkoutRegistrationOrderId) {
	unset($_SESSION['CheckoutRegistration']);
}
if ($R['CheckoutRegistration']['Required']) {
	if (($R['ACTION'] ?? '') === 'checkoutAddressSave' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'
		&& $checkoutRegistrationOrderId !== '' && ($R['OrderId'] ?? '') === $checkoutRegistrationOrderId
		&& ($R['AccountId'] ?? '') === '') {
		$mail = $R['BASKET']['ORDER']['D'][$checkoutRegistrationOrderId]['Mail'] ?? '';
		$password = $R['CheckoutPassword'] ?? '';
		$password2 = $R['CheckoutPassword2'] ?? '';
		if (!is_string($mail) || !filter_var(trim($mail), FILTER_VALIDATE_EMAIL)) {
			$R['CheckoutRegistration']['Error'] = 'checkout_registration_mail_error';
		} elseif ($password !== '' || $password2 !== '' || empty($_SESSION['CheckoutRegistration']['PasswordHash'])) {
			if (!is_string($password) || $password === '' || str_contains($password, "\0") || $password !== $password2) {
				$R['CheckoutRegistration']['Error'] = 'checkout_registration_password_error';
			} else {
				$_SESSION['CheckoutRegistration'] = [
					'OrderId' => $checkoutRegistrationOrderId, 'Mail' => trim($mail),
					'PasswordHash' => password_hash($password, PASSWORD_DEFAULT),
				];
			}
		}
		if ($R['CheckoutRegistration']['Error'] === '' && isset($_SESSION['CheckoutRegistration'])) {
			$_SESSION['CheckoutRegistration']['Mail'] = trim($mail);
		} else {
			unset($_SESSION['CheckoutRegistration']);
		}
		unset($password, $password2);
	}
	if (isset($_SESSION['CheckoutRegistration'])) {
		$F['USER']['W'][0]['Mail']['LIKE'] = addcslashes($_SESSION['CheckoutRegistration']['Mail'], '%_\\');
		$checkoutRegistrationUsers = [];
		$C['fremeo/core']['CData']->get_object($checkoutRegistrationUsers, $F);
		unset($F['USER']);
		if (!empty($checkoutRegistrationUsers['USER']['D'])) {
			$R['CheckoutRegistration']['Error'] = 'checkout_registration_exists';
		} else {
			$R['CheckoutRegistration']['Ready'] = true;
		}
		unset($checkoutRegistrationUsers);
	}
}
unset($R['CheckoutPassword'], $R['CheckoutPassword2'], $D['SESSION']['CheckoutRegistration']);
