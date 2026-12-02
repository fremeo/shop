<?php
require __DIR__ . '/checkout_data.php';
if (!empty($R['CheckoutStart']) && !$R['CheckoutAddresses']['CanSkip']) {
	header('Location: ?R[Page]=frontend__checkout_step1&R[ModuleId]=fremeo/shop', true, 303);
	exit;
}
