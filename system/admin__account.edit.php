<?php

$accountId = $R['Id'] ?? null;
$R['AccountEdit'] = ['Id' => null, 'Error' => null, 'Saved' => false];
unset($D['USER']);
if ((!is_string($accountId) && !is_int($accountId)) || !preg_match('/^[A-Za-z0-9_-]+$/D', (string)$accountId)) {
	unset($D['ACCOUNT']);
	$R['AccountEdit']['Error'] = 'account_edit_error_id';
	return;
}
$accountId = (string)$accountId;
$F['ACCOUNT']['W'][0]['ID'] = $accountId;
$F['ACCOUNT']['ADDRESS'] = [];
$F['ACCOUNT']['USER'] = [];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($R['ACTION'] ?? $D['ACTION'] ?? null) === 'save') {
	$accountExisting = null;
	$C['fremeo/shop']['CData']->get_object($accountExisting, $F);
	if (!isset($accountExisting['ACCOUNT']['D'][$accountId])) {
		unset($D['ACCOUNT'], $F['ACCOUNT']);
		$R['AccountEdit']['Error'] = 'account_edit_error_missing';
		return;
	}
	$accountNewUsers = [];
	$accountPostedUsers = $D['ACCOUNT']['D'][$accountId]['USER']['D'] ?? [];
	if (is_array($accountPostedUsers)) {
		foreach ($accountPostedUsers as $id => $row) {
			if (!isset($accountExisting['ACCOUNT']['D'][$accountId]['USER']['D'][$id])) $accountNewUsers[] = (string)$id;
		}
	}
	$accountCoreUsers = [];
	if ($accountNewUsers) {
		$F['USER']['W'][0]['ID'] = $accountNewUsers;
		$C['fremeo/core']['CData']->get_object($accountCoreUsers, $F);
		unset($F['USER']);
	}
	if (!is_array($D['ACCOUNT']['D'] ?? []) || array_diff(array_keys($D['ACCOUNT']['D'] ?? []), [$accountId])
		|| !is_array($D['ACCOUNT']['D'][$accountId] ?? [])
		|| array_diff(array_keys($D['ACCOUNT']['D'][$accountId] ?? []), ['ADDRESS', 'USER', 'InvoiceAddressId'])) {
		$R['AccountEdit']['Error'] = 'account_edit_error_data';
	} else {
		$accountPattern = (static fn (string $file): array => include $file)(__DIR__ . '/default/default.pattern.php');
		foreach ($D['ACCOUNT']['D'][$accountId] ?? [] as $accountType => $accountChildren) {
			if ($accountType === 'InvoiceAddressId') continue;
			if (!is_array($accountChildren) || array_diff(array_keys($accountChildren), ['D'])
				|| !is_array($accountChildren['D'] ?? [])) {
				$R['AccountEdit']['Error'] = 'account_edit_error_data';
				break;
			}
			foreach ($accountChildren['D'] ?? [] as $accountChildId => $accountRow) {
				$accountFields = $accountType === 'USER' ? ['Active']
					: [...array_keys($accountPattern['ACCOUNT']['D']['ADDRESS']), '__DELETE__'];
				if (!preg_match('/^[A-Za-z0-9_-]+$/D', (string)$accountChildId)
					|| !is_array($accountRow)
					|| (!isset($accountExisting['ACCOUNT']['D'][$accountId][$accountType]['D'][$accountChildId])
						&& ($accountType !== 'USER'
							|| (string)$accountChildId === (string)($accountExisting['ACCOUNT']['D'][$accountId]['UserId'] ?? '')
							|| empty($accountCoreUsers['USER']['D'][$accountChildId]['Active'])
							|| ($accountRow['Active'] ?? null) != 1))
					|| array_diff(array_keys($accountRow), $accountFields)
					|| array_filter($accountRow, static fn ($value, $field) => in_array($field, ['Active', '__DELETE__'], true)
						? !in_array($value, [0, 1, '0', '1'], true) : !is_string($value), ARRAY_FILTER_USE_BOTH)) {
					$R['AccountEdit']['Error'] = 'account_edit_error_data';
					break 2;
				}
				if (!empty($accountRow['__DELETE__'])) {
					$D['ACCOUNT']['D'][$accountId][$accountType]['D'][$accountChildId] = '__DELETE__';
				} else {
					unset($D['ACCOUNT']['D'][$accountId][$accountType]['D'][$accountChildId]['__DELETE__']);
					if (!$D['ACCOUNT']['D'][$accountId][$accountType]['D'][$accountChildId]) {
						unset($D['ACCOUNT']['D'][$accountId][$accountType]['D'][$accountChildId]);
					}
				}
			}
			if (empty($D['ACCOUNT']['D'][$accountId][$accountType]['D'])) unset($D['ACCOUNT']['D'][$accountId][$accountType]);
		}
		if (!$R['AccountEdit']['Error']) {
			$currentInvoiceAddressId = isset($accountExisting['ACCOUNT']['D'][$accountId]['InvoiceAddressId'])
				? (string)$accountExisting['ACCOUNT']['D'][$accountId]['InvoiceAddressId'] : null;
			$invoiceAddressId = $currentInvoiceAddressId;
			if (array_key_exists('InvoiceAddressId', $D['ACCOUNT']['D'][$accountId] ?? [])) {
				$invoiceAddressId = $D['ACCOUNT']['D'][$accountId]['InvoiceAddressId'];
				if (!is_string($invoiceAddressId) || !preg_match('/^[A-Za-z0-9_-]+$/D', $invoiceAddressId)
					|| !isset($accountExisting['ACCOUNT']['D'][$accountId]['ADDRESS']['D'][$invoiceAddressId])
					|| ($invoiceAddressId !== $currentInvoiceAddressId
						&& (empty($accountExisting['ACCOUNT']['D'][$accountId]['ADDRESS']['D'][$invoiceAddressId]['Active'])
							|| ($D['ACCOUNT']['D'][$accountId]['ADDRESS']['D'][$invoiceAddressId]['Active'] ?? 1) == 0))) {
					$R['AccountEdit']['Error'] = 'account_edit_error_data';
				}
			}
			if (is_string($invoiceAddressId)
				&& ($D['ACCOUNT']['D'][$accountId]['ADDRESS']['D'][$invoiceAddressId] ?? null) === '__DELETE__') {
				$R['AccountEdit']['Error'] = 'account_edit_error_data';
			}
		}
	}
	if (!$R['AccountEdit']['Error'] && !empty($D['ACCOUNT']['D'][$accountId])) {
		$C['fremeo/shop']['CData']->set_object($D);
		$R['AccountEdit']['Saved'] = true;
	}
}

unset($D['ACCOUNT']);
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['ACCOUNT']);
if (!isset($D['ACCOUNT']['D'][$accountId])) {
	$R['AccountEdit']['Error'] = 'account_edit_error_missing';
	return;
}
$R['AccountEdit']['Id'] = $accountId;
$F['USER'] = [];
$C['fremeo/core']['CData']->get_object($D, $F);
unset($F['USER']);
foreach ($D['USER']['D'] ?? [] as $accountUserId => $accountUser) {
	$D['USER']['D'][$accountUserId] = array_intersect_key($accountUser, array_flip(['Active', 'Name', 'Mail']));
}
