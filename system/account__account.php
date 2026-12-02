<?php

$R['MemoAccount'] = ['Accounts' => [], 'AccountId' => '', 'Error' => ''];
$memoUserId = (string)($_SESSION['UserId'] ?? '');
if ($memoUserId === '') return;

$F['ACCOUNT']['USER'] = [];
$memoAccountData = [];
$C['fremeo/shop']['CData']->get_object($memoAccountData, $F);
unset($F['ACCOUNT']);

$memoOwnExists = false;
$memoOwnId = '';
foreach ($memoAccountData['ACCOUNT']['D'] ?? [] as $id => $account) {
	if ((string)($account['UserId'] ?? '') === $memoUserId) $memoOwnExists = true;
	if (empty($account['Active']) || empty($account['USER']['D'][$memoUserId]['Active'])) continue;
	$R['MemoAccount']['Accounts'][$id] = $account['Name'] ?? $id;
	if ((string)($account['UserId'] ?? '') === $memoUserId && $memoOwnId === '') $memoOwnId = (string)$id;
}

if (!$memoOwnExists) {
	do {
		$memoOwnId = (string)crc32((string)(int)(microtime(true) * 1000000));
	} while (isset($memoAccountData['ACCOUNT']['D'][$memoOwnId]));
	$memoNewAccount = [];
	$memoNewAccount['ACCOUNT']['D'][$memoOwnId] = ['Active' => 1, 'Name' => 'Mein Account', 'UserId' => $memoUserId];
	$memoNewAccount['ACCOUNT']['D'][$memoOwnId]['USER']['D'][$memoUserId]['Active'] = 1;
	$C['fremeo/shop']['CData']->set_object($memoNewAccount);
	$R['MemoAccount']['Accounts'][$memoOwnId] = 'Mein Account';
}
unset($memoAccountData);

if (($_SESSION['MemoUserId'] ?? '') !== $memoUserId) {
	unset($_SESSION['MemoAccountId']);
	$_SESSION['MemoUserId'] = $memoUserId;
}
if (($R['ACTION'] ?? '') === 'memoAccount' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
	if (is_string($R['AccountId'] ?? null) && isset($R['MemoAccount']['Accounts'][$R['AccountId']])) {
		$_SESSION['MemoAccountId'] = $R['AccountId'];
	} else {
		$R['MemoAccount']['Error'] = 'data';
	}
}
if (!isset($R['MemoAccount']['Accounts'][$_SESSION['MemoAccountId'] ?? ''])) {
	unset($_SESSION['MemoAccountId']);
	if ($memoOwnId !== '') $_SESSION['MemoAccountId'] = $memoOwnId;
	elseif (count($R['MemoAccount']['Accounts']) === 1) $_SESSION['MemoAccountId'] = (string)array_key_first($R['MemoAccount']['Accounts']);
}
$R['MemoAccount']['AccountId'] = $_SESSION['MemoAccountId'] ?? '';
