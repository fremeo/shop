<?php

$R['MemoPage'] = ['Accounts' => [], 'Error' => '', 'Saved' => false, 'ChooseList' => false];
$userId = (string)($_SESSION['UserId'] ?? '');
$action = $R['ACTION'] ?? '';
$articleId = $R['ArticleId'] ?? '';
$memoId = $R['MemoId'] ?? '';
$postedAccount = $D['ACCOUNT'] ?? [];
unset($D['ACCOUNT']);

if ($userId === '') {
	$R['MemoPage']['Error'] = 'account';
	return;
}

$R['MemoPage']['Accounts'] = $R['MemoAccount']['Accounts'] ?? [];
$R['MemoPage']['Error'] = $R['MemoAccount']['Error'] ?? '';
$accountId = $R['MemoAccount']['AccountId'] ?? '';
$R['MemoPage']['AccountId'] = $accountId;
$R['MemoPage']['ArticleId'] = is_string($articleId) ? $articleId : '';
if ($action !== 'memoAccount' && isset($R['MemoAccountId']) && $R['MemoAccountId'] !== $accountId) {
	$R['MemoPage']['Error'] = 'data';
}
if (!$R['MemoPage']['Accounts']) {
	$R['MemoPage']['Error'] = 'account';
	return;
}
if ($accountId === '') return;

$F['ACCOUNT']['W'][0]['ID'] = $accountId;
$F['ACCOUNT']['USER'] = [];
$F['ACCOUNT']['MEMO']['ARTICLE'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['ACCOUNT']);
$account = $D['ACCOUNT']['D'][$accountId] ?? [];
if (empty($account['Active']) || empty($account['USER']['D'][$userId]['Active'])) {
	unset($D['ACCOUNT'], $_SESSION['MemoAccountId']);
	$R['MemoPage']['Error'] = 'account';
	return;
}
$lists = $account['MEMO']['D'] ?? [];
$own = [];
foreach ($lists as $id => $list) {
	if ((string)($list['UserId'] ?? '') === $userId) $own[$id] = $list;
}
$R['MemoPage']['CanManageAll'] = (string)($account['UserId'] ?? '') === $userId;

if (($action === 'addMemo' || $action === 'memoAccount') && !$R['MemoPage']['Error'] && $articleId !== '' && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
	if (!is_string($articleId) || !preg_match('/\A[A-Za-z0-9_-]+\z/', $articleId)) {
		$R['MemoPage']['Error'] = 'data';
	} elseif (count($own) > 1 && (!is_string($memoId) || !isset($own[$memoId]))) {
		$R['MemoPage']['ChooseList'] = true;
	} else {
		$F['ARTICLE']['W'][0]['ID'] = $articleId;
		$F['ARTICLE']['W'][1]['ParentId'] = $articleId;
		$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
		$memoArticle = [];
		$C['fremeo/shop']['CData']->get_object($memoArticle, $F);
		unset($F['ARTICLE']);
		$memoSelected = $memoArticle['ARTICLE']['D'][$articleId] ?? [];
		$memoParent = [];
		if (!empty($memoSelected['ParentId'])) {
			$F['ARTICLE']['W'][0]['ID'] = [$memoSelected['ParentId']];
			$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
			$memoParentData = [];
			$C['fremeo/shop']['CData']->get_object($memoParentData, $F);
			unset($F['ARTICLE']);
			$memoParent = $memoParentData['ARTICLE']['D'][$memoSelected['ParentId']] ?? [];
		}
		if (empty($memoSelected['Active']) || !empty($memoArticle['ARTICLE']['ParentId']['D'][$articleId]['ARTICLE']['D'])
			|| (!empty($memoSelected['ParentId']) && empty($memoParent['Active']))) {
			$R['MemoPage']['Error'] = 'data';
		} else {
			$update = [];
			if (!$own) {
				do {
					$memoId = (string)crc32((string)(int)(microtime(true) * 1000000));
				} while (isset($lists[$memoId]));
				$update['ACCOUNT']['D'][$accountId]['MEMO']['D'][$memoId] = ['Active' => 1, 'Name' => 'Memo1', 'UserId' => $userId];
			} elseif (count($own) === 1) {
				$memoId = (string)array_key_first($own);
			}
			if (!isset($lists[$memoId]['ARTICLE']['D'][$articleId])) {
				$update['ACCOUNT']['D'][$accountId]['MEMO']['D'][$memoId]['ARTICLE']['D'][$articleId] = ['Active' => 1, 'Quantity' => 1];
			}
			if ($update) $C['fremeo/shop']['CData']->set_object($update);
			$R['MemoPage']['Saved'] = true;
			$R['MemoPage']['ArticleId'] = '';
		}
	}
} elseif (!$R['MemoPage']['Error'] && in_array($action, ['memoCreate', 'memoRename', 'memoDelete', 'memoQuantity', 'memoRemove', 'memoConfirmDelete', 'memoConfirmRemove'], true)) {
	if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
		$R['MemoPage']['Error'] = 'data';
	} elseif ($action === 'memoCreate') {
		$name = $postedAccount['D'][$accountId]['MEMO']['D']['__NEW__']['Name'] ?? null;
		if (!is_string($name) || trim($name) === '') {
			$R['MemoPage']['Error'] = 'data';
		} else {
			do {
				$memoId = (string)crc32((string)(int)(microtime(true) * 1000000));
			} while (isset($lists[$memoId]));
			$update = [];
			$update['ACCOUNT']['D'][$accountId]['MEMO']['D'][$memoId] = ['Active' => 1, 'Name' => $name, 'UserId' => $userId];
			$C['fremeo/shop']['CData']->set_object($update);
			$R['MemoPage']['Saved'] = true;
		}
	} elseif (!is_string($memoId) || !isset($lists[$memoId]) || (!$R['MemoPage']['CanManageAll'] && (string)($lists[$memoId]['UserId'] ?? '') !== $userId)) {
		$R['MemoPage']['Error'] = 'data';
	} elseif ($action === 'memoConfirmDelete' || $action === 'memoConfirmRemove') {
		if ($action === 'memoConfirmDelete' || (is_string($articleId) && isset($lists[$memoId]['ARTICLE']['D'][$articleId]))) {
			$R['MemoPage']['Confirm'] = $action;
			$R['MemoPage']['MemoId'] = $memoId;
		} else {
			$R['MemoPage']['Error'] = 'data';
		}
	} else {
		$update = [];
		if ($action === 'memoDelete') {
			$update['ACCOUNT']['D'][$accountId]['MEMO']['D'][$memoId] = '__DELETE__';
		} elseif ($action === 'memoRename') {
			$name = $postedAccount['D'][$accountId]['MEMO']['D'][$memoId]['Name'] ?? null;
			if (is_string($name) && trim($name) !== '') $update['ACCOUNT']['D'][$accountId]['MEMO']['D'][$memoId]['Name'] = $name;
		} elseif (is_string($articleId) && isset($lists[$memoId]['ARTICLE']['D'][$articleId])) {
			if ($action === 'memoRemove') {
				$update['ACCOUNT']['D'][$accountId]['MEMO']['D'][$memoId]['ARTICLE']['D'][$articleId] = '__DELETE__';
			} else {
				$quantity = $postedAccount['D'][$accountId]['MEMO']['D'][$memoId]['ARTICLE']['D'][$articleId]['Quantity'] ?? null;
				if (is_scalar($quantity) && is_numeric($quantity) && (float)$quantity > 0) $update['ACCOUNT']['D'][$accountId]['MEMO']['D'][$memoId]['ARTICLE']['D'][$articleId]['Quantity'] = $quantity;
			}
		}
		if ($update) {
			$C['fremeo/shop']['CData']->set_object($update);
			$R['MemoPage']['Saved'] = true;
		} else {
			$R['MemoPage']['Error'] = 'data';
		}
	}
}

if ($R['MemoPage']['Saved']) {
	unset($D['ACCOUNT']);
	$F['ACCOUNT']['W'][0]['ID'] = $accountId;
	$F['ACCOUNT']['MEMO']['ARTICLE'] = [];
	$C['fremeo/shop']['CData']->get_object($D, $F);
	unset($F['ACCOUNT']);
}

$lists = $D['ACCOUNT']['D'][$accountId]['MEMO']['D'] ?? [];
$R['MemoPage']['SelectedId'] = is_string($memoId) && isset($lists[$memoId])
	? $memoId : (string)(array_key_first($lists) ?? '');

$memoArticleIds = [];
foreach ($D['ACCOUNT']['D'][$accountId]['MEMO']['D'] ?? [] as $list) {
	foreach ($list['ARTICLE']['D'] ?? [] as $id => $article) $memoArticleIds[$id] = $id;
}
if ($memoArticleIds) {
	$F['ARTICLE']['W'][0]['ID'] = array_values($memoArticleIds);
	$C['fremeo/shop']['CData']->get_object($D, $F);
	$memoParentIds = [];
	foreach ($D['ARTICLE']['D'] ?? [] as $article) {
		if (($article['ParentId'] ?? '') !== '') $memoParentIds[] = $article['ParentId'];
	}
	$F['ARTICLE']['W'][0]['ID'] = array_merge(array_values($memoArticleIds), $memoParentIds);
	$F['ARTICLE']['ATTRIBUTE']['LANGUAGE'] = [];
	$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
	$F['PRODUCT_TYPE']['ATTRIBUTE']['PROPERTY'] = [];
	$F['LINK'] = [];
	$C['fremeo/shop']['CData']->get_object($D, $F);
	unset($F['ARTICLE'], $F['PRODUCT_TYPE'], $F['LINK']);
	require __DIR__ . '/article_helpers.php';
	foreach ($memoArticleIds as $id) {
		$article = $D['ARTICLE']['D'][$id] ?? [];
		$parent = $D['ARTICLE']['D'][$article['ParentId'] ?? ''] ?? [];
		$effective = array_replace_recursive($parent, $article);
		$sku = '';
		foreach ($effective['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'] ?? [] as $item) {
			if (($item['PROPERTY']['D']['Type']['Value'] ?? '') === 'Sku') {
				$sku = (string)($item['PROPERTY']['D']['Value']['Value'] ?? '');
				if ($sku !== '') break;
			}
		}
		if ($sku === '') $sku = $articleValue($effective, 'Sku', 'Sku');
		$images = $articleImages($article, $parent, $D['PRODUCT_TYPE']['D'] ?? []);
		$R['MemoPage']['Articles'][$id] = [
			'title' => $articleValue($effective, 'Title', 'Title', true),
			'sku' => $sku,
			'image' => $images[0] ?? '',
			'url' => $articleUrl($article, (string)$id, $D['LINK']['D'] ?? []),
		];
	}
}
