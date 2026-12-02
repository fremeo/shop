<?php

$R['AccountAdmin'] = ['Errors' => [], 'Saved' => false];

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($R['ACTION'] ?? null) === 'save') {
	if (!is_array($D['ACCOUNT']['D'] ?? [])) {
		$R['AccountAdmin']['Errors'][] = 'account_list_error_data';
	} else {
		foreach ($D['ACCOUNT']['D'] ?? [] as $accountId => $accountRow) {
			if (!preg_match('/^[A-Za-z0-9_-]+$/D', (string)$accountId) || !is_array($accountRow)
				|| array_diff(array_keys($accountRow), ['Active', '__DELETE__'])
				|| array_filter($accountRow, fn ($value) => !in_array($value, [0, 1, '0', '1'], true))) {
				$R['AccountAdmin']['Errors'][] = 'account_list_error_data';
				break;
			}
		}
		if (!empty($D['ACCOUNT']['D']) && !$R['AccountAdmin']['Errors']) {
			$F['ACCOUNT']['W'][0]['ID'] = array_keys($D['ACCOUNT']['D']);
			$F['ACCOUNT']['ORDER'] = [];
			$accountExisting = null;
			$C['fremeo/shop']['CData']->get_object($accountExisting, $F);
			unset($F['ACCOUNT']);
			foreach ($D['ACCOUNT']['D'] as $accountId => $accountRow) {
				$accountOld = $accountExisting['ACCOUNT']['D'][$accountId] ?? null;
				$accountError = $accountOld === null ? 'account_list_error_missing'
					: (!empty($accountRow['__DELETE__']) && !empty($accountOld['ORDER']['D']) ? 'account_list_error_orders' : null);
				if ($accountError) {
					$R['AccountAdmin']['Errors'][] = $accountError;
				} elseif (!empty($accountRow['__DELETE__']) || isset($accountRow['Active'])) {
					$D['ACCOUNT']['D'][$accountId] = !empty($accountRow['__DELETE__'])
						? '__DELETE__' : ['Active' => (int)$accountRow['Active']];
				} else {
					unset($D['ACCOUNT']['D'][$accountId]);
				}
			}
		}
	}
	if (!$R['AccountAdmin']['Errors'] && !empty($D['ACCOUNT']['D'])) {
		$C['fremeo/shop']['CData']->set_object($D);
		$R['AccountAdmin']['Saved'] = true;
	}
	$R['AccountAdmin']['Errors'] = array_values(array_unique($R['AccountAdmin']['Errors']));
	unset($D['ACCOUNT']);
}

$accountPerPage = 50;
$accountPage = filter_var($R['P'] ?? 1, FILTER_VALIDATE_INT, ['options' => [
	'min_range' => 1, 'max_range' => intdiv(PHP_INT_MAX, $accountPerPage),
]]) ?: 1;
$F['ACCOUNT']['USER'] = [];
$F['ACCOUNT']['ADDRESS'] = [];
$F['ACCOUNT']['MEMO'] = [];
$F['ACCOUNT']['ORDER'] = [];
$F['ACCOUNT']['O'][0]['ID'] = 'ASC';
$F['ACCOUNT']['L']['START'] = ($accountPage - 1) * $accountPerPage;
$F['ACCOUNT']['L']['STEP'] = $accountPerPage;
unset($D['ACCOUNT']);
$C['fremeo/shop']['CData']->get_object($D, $F);
$accountTotal = (int)($D['ACCOUNT']['COUNT'] ?? 0);
$accountPages = max(1, (int)ceil($accountTotal / $accountPerPage));
if ($accountPage > $accountPages) {
	$accountPage = min($accountPage, $accountPages);
	$F['ACCOUNT']['L']['START'] = ($accountPage - 1) * $accountPerPage;
	unset($D['ACCOUNT']);
	$C['fremeo/shop']['CData']->get_object($D, $F);
}
unset($F['ACCOUNT']);
$R['AccountAdmin'] += [
	'Total' => $accountTotal,
	'Page' => $accountPage,
	'Pages' => $accountPages,
	'From' => $accountTotal ? ($accountPage - 1) * $accountPerPage + 1 : 0,
	'To' => ($accountPage - 1) * $accountPerPage + count($D['ACCOUNT']['D'] ?? []),
	'InvalidIds' => [],
];
foreach ($D['ACCOUNT']['D'] ?? [] as $accountId => $accountRow) {
	if (!preg_match('/^[A-Za-z0-9_-]+$/D', (string)$accountId)) {
		$R['AccountAdmin']['InvalidIds'][$accountId] = true;
	}
}
