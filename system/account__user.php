<?php

require __DIR__ . '/account__account.php';
$accountId = (string)$R['MemoAccount']['AccountId'];
$userId = (string)($_SESSION['UserId'] ?? '');
$R['AccountUsers'] = ['AccountId' => $accountId, 'Owner' => false, 'Error' => ''];
unset($D['ACCOUNT'], $D['USER']);
if ($accountId === '' || $userId === '') {
	$R['AccountUsers']['Error'] = 'account_user_error_account';
	return;
}

$F['ACCOUNT']['W'][0]['ID'] = [$accountId];
$F['ACCOUNT']['USER'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['ACCOUNT']);
$account = $D['ACCOUNT']['D'][$accountId] ?? [];
if (empty($account['Active']) || empty($account['USER']['D'][$userId]['Active'])) {
	unset($D['ACCOUNT']);
	$R['AccountUsers']['Error'] = 'account_user_error_account';
	return;
}
$ownerId = (string)($account['UserId'] ?? '');
$R['AccountUsers']['Owner'] = $ownerId !== '' && $ownerId === $userId;

if (($R['ACTION'] ?? '') === 'deactivateAccountUser') {
	$targetId = $R['UserId'] ?? '';
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$R['AccountUsers']['Owner']
		|| ($R['AccountId'] ?? '') !== $accountId || !is_string($targetId)
		|| $targetId === '' || $targetId === $ownerId || empty($account['USER']['D'][$targetId]['Active'])) {
		$R['AccountUsers']['Error'] = 'account_user_error_action';
	} else {
		$update['ACCOUNT']['D'][$accountId]['USER']['D'][$targetId]['Active'] = 0;
		$C['fremeo/shop']['CData']->set_object($update);
		$D['ACCOUNT']['D'][$accountId]['USER']['D'][$targetId]['Active'] = 0;
	}
}

$memberIds = array_keys($account['USER']['D'] ?? []);
$memberIds = array_values(array_filter($memberIds, static fn ($id) => (string)$id !== $ownerId));
if ($memberIds) {
	$F['USER']['W'][0]['ID'] = $memberIds;
	$C['fremeo/core']['CData']->get_object($D, $F);
	unset($F['USER']);
	foreach ($D['USER']['D'] ?? [] as $id => $member) {
		$D['USER']['D'][$id] = array_intersect_key($member, array_flip(['Active', 'Name', 'Mail']));
	}
}
