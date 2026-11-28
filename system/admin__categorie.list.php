<?php

if (($D['ACTION'] ?? null) === 'save') {
	$stored = [];
	$F['CATEGORY'] = [];
	$C['fremeo/shop']['CData']->get_object($stored, $F);
	unset($F['CATEGORY']);
	$categories = $stored['CATEGORY']['D'] ?? [];
	$changes = $D['CATEGORY']['D'] ?? [];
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

	if (!$error && !isset($categories['main'])) $error = 'root';
	if (!$error) {
		foreach ($categories as $id => $category) {
			if (isset($deleted[$id]) || (string)$id === 'main') continue;
			$seen = [];
			$current = (string)$id;
			while ($current !== 'main') {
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
		foreach ($stored['ARTICLE']['D'] ?? [] as $article) {
			if (isset($deleted[$article['CategoryId'] ?? ''])) {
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
	$R['CategoryDraft'] = $D['CATEGORY'] ?? [];
	unset($D['CATEGORY']);
}

$F['CATEGORY']['LANGUAGE'] = [];
$F['CATEGORY']['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$F['ATTRIBUTE']['LANGUAGE'] = [];
$F['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['CATEGORY'], $F['ATTRIBUTE'], $F['ARTICLE']);

if (isset($R['CategoryDraftId']) && is_string($R['CategoryDraftId'])
	&& preg_match('/^[0-9]{1,10}$/D', $R['CategoryDraftId'])
	&& !isset($D['CATEGORY']['D'][$R['CategoryDraftId']])) {
	$R['CategoryNewId'] = $R['CategoryDraftId'];
}
