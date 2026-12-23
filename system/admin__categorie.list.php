<?php

if (($D['ACTION'] ?? null) === 'save') {
	$stored = [];
	$F['PRODUCT_TYPE'] = [];
	$C['fremeo/shop']['CData']->get_object($stored, $F);
	unset($F['PRODUCT_TYPE']);
	$categories = $stored['PRODUCT_TYPE']['D'] ?? [];
	$changes = $D['PRODUCT_TYPE']['D'] ?? [];
	$error = '';
	$deleted = [];

	foreach ($changes as $id => $change) {
		$id = (string)$id;
		$remove = $change === '__DELETE__' || $change === null
			|| (is_array($change) && ($change['Active'] ?? null) == -2);
		if ($id === 'main' && ($remove || (is_array($change) && (
			(array_key_exists('Active', $change) && !in_array($change['Active'], [1, '1', true], true))
			|| (array_key_exists('ParentId', $change) && $change['ParentId'] !== '')
		)))) {
			$error = 'root';
			break;
		}
		if ($remove) {
			$deleted[$id] = true;
			continue;
		}
		if (!is_array($change)) {
			$error = 'hierarchy';
			break;
		}
		if (!isset($categories[$id])) $categories[$id] = [];
		if (array_key_exists('ParentId', $change)) $categories[$id]['ParentId'] = $change['ParentId'];
	}

	if (!$error && (!isset($categories['main']) || (string)($categories['main']['ParentId'] ?? '') !== '')) $error = 'root';
	if (!$error) {
		foreach ($categories as $id => $category) {
			if (isset($deleted[$id])) continue;
			$seen = [];
			$current = (string)$id;
			while ($current !== '') {
				if (isset($seen[$current]) || isset($deleted[$current]) || !isset($categories[$current])) {
					$error = 'hierarchy';
					break 2;
				}
				$seen[$current] = true;
				$parent = $categories[$current]['ParentId'] ?? '';
				if (!is_string($parent) && !is_int($parent)) {
					$error = 'hierarchy';
					break 2;
				}
				$current = (string)$parent;
			}
		}
	}
	if (!$error && $deleted) {
		$F['ARTICLE'] = [];
		$C['fremeo/shop']['CData']->get_object($stored, $F);
		unset($F['ARTICLE']);
		foreach ($stored['ARTICLE']['D'] ?? [] as $id => $article) {
			$categoryId = $D['ARTICLE']['D'][$id]['ProductTypeId'] ?? $article['ProductTypeId'] ?? '';
			if (isset($deleted[$categoryId])) {
				$error = 'articles';
				break;
			}
		}
	}
	if (!$error) {
		$C['fremeo/shop']['CData']->set_object($D);
		header('Location: ?R[Page]=admin__categorie.list&R[ModuleId]=fremeo/shop', true, 303);
		exit;
	}
	http_response_code(422);
	$R['CategoryError'] = $error;
	$R['CategoryDraft'] = $D['PRODUCT_TYPE'] ?? [];
	$R['CategoryArticleDraft'] = $D['ARTICLE'] ?? [];
	unset($D['PRODUCT_TYPE'], $D['ARTICLE']);
}

$F['PRODUCT_TYPE']['LANGUAGE'] = [];
$F['PRODUCT_TYPE']['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$F['ATTRIBUTE']['LANGUAGE'] = [];
$F['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['PRODUCT_TYPE'], $F['ATTRIBUTE'], $F['ARTICLE']);

require __DIR__ . '/article_helpers.php';
$R['CategoryArticleImages'] = [];
foreach ($D['ARTICLE']['D'] ?? [] as $id => $article) {
	if (($article['ParentId'] ?? '') !== '') continue;
	$images = $articleImages($article, [], []);
	if ($images) $R['CategoryArticleImages'][$id] = $images[0];
}

if (isset($R['CategoryDraftId']) && is_string($R['CategoryDraftId'])
	&& preg_match('/^[A-Za-z0-9_-]+$/D', $R['CategoryDraftId'])
	&& !isset($D['PRODUCT_TYPE']['D'][$R['CategoryDraftId']])) {
	$R['CategoryNewId'] = $R['CategoryDraftId'];
}
