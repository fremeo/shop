<?php

if (($R['ACTION'] ?? null) === 'save') {
	$stored = [];
	unset($F['NAVIGATION_NODE']);
	$F['NAVIGATION_NODE']['LANGUAGE'] = [];
	$C['fremeo/shop']['CData']->get_object($stored, $F);
	unset($F['NAVIGATION_NODE']);
	$nodes = $stored['NAVIGATION_NODE']['D'] ?? [];
	$error = '';
	$deleted = [];

	foreach ($D['NAVIGATION_NODE']['D'] ?? [] as $id => $change) {
		$id = (string)$id;
		if ($change === '__DELETE__' || $change === null) {
			$deleted[$id] = true;
			continue;
		}
		if (!is_array($change)) {
			$error = 'hierarchy';
			break;
		}
		if (!isset($nodes[$id])) $nodes[$id] = [];
		if (array_key_exists('ParentId', $change)) $nodes[$id]['ParentId'] = $change['ParentId'];
	}
	foreach ($nodes as $id => $node) {
		if (!is_scalar($node['ParentId'] ?? '')) $error = 'hierarchy';
	}

	if (!$error) {
		do {
			$added = false;
			foreach ($nodes as $id => $node) {
				if (!isset($deleted[$id]) && isset($deleted[(string)($node['ParentId'] ?? '')])) {
					$deleted[$id] = true;
					$added = true;
				}
			}
		} while ($added);
		foreach ($nodes as $id => $node) {
			if (isset($deleted[$id])) continue;
			$seen = [];
			for ($current = (string)$id; $current !== ''; $current = (string)($nodes[$current]['ParentId'] ?? '')) {
				if (isset($seen[$current]) || isset($deleted[$current]) || !isset($nodes[$current])) {
					$error = 'hierarchy';
					break 2;
				}
				$seen[$current] = true;
			}
		}
	}

	if (!$error) {
		$linkService = $C['fremeo/shop']['Link'];
		$removedLinks = [];
		foreach ($deleted as $id => $value) {
			$D['NAVIGATION_NODE']['D'][$id] = '__DELETE__';
			foreach ($stored['NAVIGATION_NODE']['D'][$id]['LANGUAGE']['D'] ?? [] as $language) {
				if (($language['LinkId'] ?? '') !== '') $removedLinks[] = $language['LinkId'];
			}
		}
		$C['fremeo/shop']['CData']->set_object($D);
		if ($removedLinks) $linkService->deleteById($removedLinks);

		unset($F['NAVIGATION_NODE'], $F['PRODUCT_TYPE']);
		unset($D['NAVIGATION_NODE'], $D['PRODUCT_TYPE'], $D['LINK']);
		$F['NAVIGATION_NODE']['LANGUAGE'] = [];
		$F['NAVIGATION_NODE']['PRODUCT_TYPE'] = [];
		$F['PRODUCT_TYPE'] = [];
		$C['fremeo/shop']['CData']->get_object($D, $F);
		unset($F['NAVIGATION_NODE'], $F['PRODUCT_TYPE']);
		$nodes = $D['NAVIGATION_NODE']['D'] ?? [];
		$productTypes = $D['PRODUCT_TYPE']['D'] ?? [];
		$nodeChildren = [];
		foreach ($nodes as $id => $node) $nodeChildren[(string)($node['ParentId'] ?? '')][] = (string)$id;
		$typeChildren = [];
		foreach ($productTypes as $id => $type) $typeChildren[(string)($type['ParentId'] ?? '')][] = (string)$id;

		// Produkttypen eines Knotens: eigene Zuordnungen samt Produkttyp-Unterzweigen und die aller Unterknoten.
		$nodeTypes = function (string $id) use (&$nodeTypes, $nodes, $nodeChildren, $typeChildren, $productTypes): array {
			$result = [];
			$pending = [];
			foreach ($nodes[$id]['PRODUCT_TYPE']['D'] ?? [] as $typeId => $assignment) {
				if ((string)($assignment['Active'] ?? '') === '1') $pending[] = (string)$typeId;
			}
			while ($pending) {
				$typeId = array_pop($pending);
				if (isset($result[$typeId]) || !isset($productTypes[$typeId])) continue;
				$result[$typeId] = true;
				array_push($pending, ...($typeChildren[$typeId] ?? []));
			}
			foreach ($nodeChildren[$id] ?? [] as $child) $result += $nodeTypes($child);
			return $result;
		};

		$linkIds = [];
		foreach ($nodes as $node) {
			foreach ($node['LANGUAGE']['D'] ?? [] as $language) {
				if (($language['LinkId'] ?? '') !== '') $linkIds[] = $language['LinkId'];
			}
		}
		$links = $linkIds ? ($linkService->getById($linkIds)['LINK']['D'] ?? []) : [];
		$update = [];
		foreach ($nodes as $id => $node) {
			$id = (string)$id;
			$filter = array_keys($nodeTypes($id));
			$query = $filter ? http_build_query(['R' => ['F' => ['ARTICLE' => ['W' => [['ProductTypeId' => $filter]]]]]]) : '';
			$toUrl = 'R[Page]=frontend__article.list&R[ModuleId]=fremeo/shop' . ($query !== '' ? "&$query" : '');
			foreach ($node['LANGUAGE']['D'] ?? [] as $language => $values) {
				$parts = [];
				for ($current = $id; isset($nodes[$current]); $current = (string)($nodes[$current]['ParentId'] ?? '')) {
					array_unshift($parts, $linkService->normalize((string)($nodes[$current]['LANGUAGE']['D'][$language]['Title'] ?? '')));
				}
				$seo = implode('/', array_filter($parts, 'strlen'));
				if ($seo === '') continue;
				$linkId = (string)($values['LinkId'] ?? '');
				$link = $links[$linkId] ?? null;
				if (!$link) {
					$linkId = $linkService->create(['SeoURL' => $seo, 'Page' => 'frontend__article.list',
						'ModuleId' => 'fremeo/shop', 'Param' => $query])[0]['LinkId'];
					$update['NAVIGATION_NODE']['D'][$id]['LANGUAGE']['D'][$language]['LinkId'] = $linkId;
					continue;
				}
				if (!preg_match('/^' . preg_quote($seo, '/') . '(_[0-9]+)?$/D', (string)($link['FromURL'] ?? ''))) {
					$linkId = $linkService->rename(['OldSeoId' => $linkId, 'NewSeo' => $seo])[0]['NewId'];
					$update['NAVIGATION_NODE']['D'][$id]['LANGUAGE']['D'][$language]['LinkId'] = $linkId;
				}
				if (($link['ToURL'] ?? '') !== $toUrl) $update['LINK']['D'][$linkId]['ToURL'] = $toUrl;
			}
		}
		if ($update) $C['fremeo/shop']['CData']->set_object($update);
		header('Location: ?R[Page]=admin__navigation&R[ModuleId]=fremeo/shop', true, 303);
		exit;
	}
	http_response_code(422);
	$R['NavigationError'] = $error;
	$R['NavigationDraft'] = $D['NAVIGATION_NODE'] ?? [];
	unset($D['NAVIGATION_NODE']);
}

unset($F['NAVIGATION_NODE'], $F['PRODUCT_TYPE'], $F['ATTRIBUTE']);
$F['NAVIGATION_NODE']['LANGUAGE'] = [];
$F['NAVIGATION_NODE']['PRODUCT_TYPE'] = [];
$F['NAVIGATION_NODE']['FILTER']['PROPERTY']['OPTION'] = [];
$F['PRODUCT_TYPE']['LANGUAGE'] = [];
$F['ATTRIBUTE']['LANGUAGE'] = [];
$F['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['NAVIGATION_NODE'], $F['PRODUCT_TYPE'], $F['ATTRIBUTE']);

if (isset($R['NavigationDraftId']) && is_string($R['NavigationDraftId'])
	&& preg_match('/^[0-9]{1,10}$/D', $R['NavigationDraftId'])
	&& !isset($D['NAVIGATION_NODE']['D'][$R['NavigationDraftId']])) {
	$R['NavigationNewId'] = $R['NavigationDraftId'];
}

if (is_string($R['NavigationFilterNode'] ?? null) && is_string($R['NavigationFilterId'] ?? null)
	&& (isset($D['NAVIGATION_NODE']['D'][$R['NavigationFilterNode']]) || ($R['NavigationNewId'] ?? null) === $R['NavigationFilterNode'])
	&& preg_match('/^[A-Za-z0-9_-]+$/D', $R['NavigationFilterId'])
	&& (!isset($R['NavigationFilterGroup']) || is_string($R['NavigationFilterGroup']) && preg_match('/^[A-Za-z0-9_-]+$/D', $R['NavigationFilterGroup']))
	&& (!isset($R['NavigationFilterOption']) || isset($R['NavigationFilterGroup']) && is_string($R['NavigationFilterOption']) && preg_match('/^[0-9]{1,10}$/D', $R['NavigationFilterOption']))) {
	$R['NavigationFilterDraft'] = [
		'node' => $R['NavigationFilterNode'], 'filter' => $R['NavigationFilterId'],
		'group' => $R['NavigationFilterGroup'] ?? '', 'option' => $R['NavigationFilterOption'] ?? '',
	];
}
