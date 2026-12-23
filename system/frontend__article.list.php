<?php
#Vater auslesen
require __DIR__ . '/article_helpers.php';

$R['ArticleFilterVisible'] = false;
$R['ArticleFilters'] = [];
$R['ArticleFilterSelections'] = [];
$R['ArticleFilterVariantMatches'] = [];
$R['ArticleFilterVariantSelected'] = [];
if (is_string($R['SEO_URL'] ?? null) && $R['SEO_URL'] !== '') {
	$filterData = [];
	$filterQuery['NAVIGATION_NODE']['W'][0]['LANGUAGE']['W'][0]['LinkId'] = hash('crc32b', rtrim($R['SEO_URL'], '/'));
	$filterQuery['NAVIGATION_NODE']['FILTER']['PROPERTY']['OPTION'] = [];
	$C['fremeo/shop']['CData']->get_object($filterData, $filterQuery);
	$filterNodes = $filterData['NAVIGATION_NODE']['D'] ?? [];
	if (count($filterNodes) === 1) {
		$filterNode = reset($filterNodes);
		$filters = array_filter($filterNode['FILTER']['D'] ?? [], static fn ($filter) => (string)($filter['Active'] ?? '') === '1');
		$R['ArticleFilterVisible'] = (bool)$filters;
		$attributeIds = array_values(array_unique(array_filter(array_column($filters, 'AttributeId'), 'is_string')));
		if ($attributeIds) {
			$attributeQuery['ATTRIBUTE']['W'][0]['ID'] = $attributeIds;
			$attributeQuery['ATTRIBUTE']['LANGUAGE'] = [];
			$attributeQuery['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
			$C['fremeo/shop']['CData']->get_object($filterData, $attributeQuery);
		}
		uksort($filters, static function ($first, $second) use ($filters, $filterData): int {
			$firstAttribute = $filters[$first]['AttributeId'] ?? '';
			$secondAttribute = $filters[$second]['AttributeId'] ?? '';
			return (($filters[$first]['Sort'] ?? '') === '') <=> (($filters[$second]['Sort'] ?? '') === '')
				?: (float)($filters[$first]['Sort'] ?? 0) <=> (float)($filters[$second]['Sort'] ?? 0)
				?: strnatcasecmp($filterData['ATTRIBUTE']['D'][$firstAttribute]['LANGUAGE']['D']['DE']['Title'] ?? $firstAttribute, $filterData['ATTRIBUTE']['D'][$secondAttribute]['LANGUAGE']['D']['DE']['Title'] ?? $secondAttribute)
				?: strnatcasecmp((string)$first, (string)$second);
		});
		foreach ($filters as $filterId => $filter) {
			$attribute = $filterData['ATTRIBUTE']['D'][$filter['AttributeId'] ?? ''] ?? [];
			if ((int)($attribute['Active'] ?? 0) !== 1 || ($attribute['Section'] ?? '') !== 'ARTICLE') continue;
			$display = $filter['DisplayType'] ?? '';
			if (!in_array($display, ['checkbox', 'radio', 'dropdown'], true)) continue;
			$groups = $filter['PROPERTY']['D'] ?? [];
			uksort($groups, static function ($first, $second) use ($groups, $attribute): int {
				$groupTitle = static function ($group) use ($attribute): string {
					return implode(' / ', array_map(static fn ($id) => $attribute['PROPERTY']['D'][$id]['LANGUAGE']['D']['DE']['Title'] ?? $id, explode('|', $group['PropertyIds'] ?? '')));
				};
				return (($groups[$first]['Sort'] ?? '') === '') <=> (($groups[$second]['Sort'] ?? '') === '')
					?: (float)($groups[$first]['Sort'] ?? 0) <=> (float)($groups[$second]['Sort'] ?? 0)
					?: strnatcasecmp($groupTitle($groups[$first]), $groupTitle($groups[$second]))
					?: strnatcasecmp((string)$first, (string)$second);
			});
			$entry = ['id' => (string)$filterId, 'attribute_id' => (string)($filter['AttributeId'] ?? ''), 'title' => $attribute['LANGUAGE']['D']['DE']['Title'] ?? $filter['AttributeId'], 'type' => $display, 'groups' => []];
			foreach ($groups as $groupId => $group) {
				$propertyIds = array_values(array_filter(array_map('trim', explode('|', $group['PropertyIds'] ?? '')), 'strlen'));
				if (!$propertyIds) continue;
				$choices = [];
				$names = [];
				foreach ($propertyIds as $propertyId) {
					$property = $attribute['PROPERTY']['D'][$propertyId] ?? [];
					$type = $property['FieldType'] ?? '';
					if ((int)($property['Active'] ?? 1) !== 1 || !in_array($type, ['select', 'selection', 'radio', 'multiselect', 'checkbox'], true)) continue 2;
					$names[] = $property['LANGUAGE']['D']['DE']['Title'] ?? $propertyId;
					$options = $type === 'checkbox' ? ['0|Nein', '1|Ja'] : json_decode((!empty($property['I18n']) ? ($property['LANGUAGE']['D']['DE']['Enum'] ?? null) : null) ?? ($property['Enum'] ?? '[]'), true);
					$choices[$propertyId] = [];
					foreach (is_array($options) ? $options : [] as $option) {
						if (!is_scalar($option)) continue;
						$parts = explode('|', (string)$option, 2);
						$choices[$propertyId][$parts[0]] = ['label' => $parts[1] ?? $parts[0], 'i18n' => $type === 'checkbox' ? ($parts[0] === '1' ? 'yes' : 'no') : ''];
					}
					uasort($choices[$propertyId], static fn (array $first, array $second): int => strnatcasecmp($first['label'], $second['label']) ?: strnatcasecmp((string)$first['label'], (string)$second['label']));
				}
				$options = [];
				if (count($propertyIds) === 1) {
					foreach ($choices[$propertyIds[0]] as $value => $choice) $options[] = ['value' => (string)$value, 'label' => $choice['label'], 'parts' => [$choice]];
				} else {
					$combinations = $group['OPTION']['D'] ?? [];
					uksort($combinations, static fn ($first, $second): int => (($combinations[$first]['Sort'] ?? null) === null) <=> (($combinations[$second]['Sort'] ?? null) === null)
						?: (float)($combinations[$first]['Sort'] ?? 0) <=> (float)($combinations[$second]['Sort'] ?? 0) ?: strnatcasecmp((string)$first, (string)$second));
					foreach ($combinations as $combination) {
						$values = json_decode($combination['Values'] ?? '', true);
						if (!is_array($values) || !array_is_list($values) || count($values) !== count($propertyIds)) continue;
						$labels = [];
						foreach ($propertyIds as $index => $propertyId) {
							if (!is_scalar($values[$index]) || !array_key_exists((string)$values[$index], $choices[$propertyId])) continue 2;
							$labels[] = $choices[$propertyId][(string)$values[$index]];
						}
						$options[] = ['value' => json_encode($values, JSON_UNESCAPED_UNICODE), 'label' => implode(' ', array_column($labels, 'label')), 'parts' => $labels];
					}
				}
				$entry['groups'][] = ['id' => (string)$groupId, 'title' => implode(' / ', $names), 'options' => $options, 'match_mode' => strtoupper($group['MatchMode'] ?? 'OR') === 'AND' ? 'AND' : 'OR', 'property_ids' => $propertyIds];
			}
			$R['ArticleFilters'][] = $entry;
		}
	}
}

if (is_string($R['Filter'] ?? null) && $R['Filter'] !== '' && strlen($R['Filter']) <= 8192) {
	foreach (explode('__', $R['Filter']) as $segment) {
		if (!preg_match('/^([A-Za-z0-9_-]+)\.([oa])~(.*)$/u', $segment, $parts)) continue;
		$key = (string)$parts[1];
		$mode = $parts[2] === 'a' ? 'AND' : 'OR';
		$values = array_values(array_filter(explode('~', $parts[3]), 'strlen'));
		if ($key === '' || !$values) continue;
		foreach ($R['ArticleFilters'] as $filter) {
			foreach ($filter['groups'] as $group) {
				$matchesKey = $key === (string)$group['id']
					|| $key === (string)$filter['attribute_id']
					|| $key === (string)$filter['id']
					|| $key === implode('|', $group['property_ids']);
				if (!$matchesKey) continue;
				$R['ArticleFilterSelections'][$key] = [
					'filter_id' => (string)$filter['id'],
					'attribute_id' => (string)$filter['attribute_id'],
					'group_id' => (string)$group['id'],
					'match_mode' => $mode,
					'values' => array_map('rawurldecode', $values),
					'property_ids' => $group['property_ids'],
				];
			}
		}
	}
}

foreach ($R['ArticleFilters'] as &$filter) {
	foreach ($filter['groups'] as &$group) {
		$selection = null;
		foreach ($R['ArticleFilterSelections'] as $candidate) {
			if ($candidate['filter_id'] === (string)$filter['id'] && $candidate['group_id'] === (string)$group['id']) $selection = $candidate;
		}
		$group['selected_values'] = $selection['values'] ?? [];
		if ($selection) $group['match_mode'] = $selection['match_mode'];
		foreach ($group['options'] as &$option) {
			$option['selected'] = in_array((string)$option['value'], $group['selected_values'], true);
		}
		unset($option);
	}
	unset($group);
}
unset($filter);

$F = array_merge_recursive($F,($D['R']['F']??[]));

$R['ArticleSearch'] = is_string($R['ArticleSearch'] ?? null) ? trim($R['ArticleSearch']) : '';
if ($R['ArticleSearch'] !== '') {
	$searchFilter = [];
	$searchFilter['ARTICLE']['W'][0]['Active'] = 1;
	$searchFilter['ARTICLE']['ATTRIBUTE']['W'][0]['ID'] = 'Title';
	$searchFilter['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['W'][0]['ID'] = 'Title';
	$searchFilter['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE']['W'][0]['ID'] = 'DE';
	$searchData = [];
	$C['fremeo/shop']['CData']->get_object($searchData, $searchFilter);
	$searchIds = [];
	foreach ($searchData['ARTICLE']['D'] ?? [] as $id => $article) {
		$title = $articleValue($article, 'Title', 'Title', true, false);
		if (mb_stripos($title, $R['ArticleSearch']) !== false) {
			$searchIds[] = (string)(($article['ParentId'] ?? '') ?: $id);
		}
	}
	if (!empty($F['ARTICLE']['W'])) {
		$filteredArticles = [];
		$C['fremeo/shop']['CData']->get_object($filteredArticles, $F);
		$searchIds = array_intersect($searchIds, array_keys($filteredArticles['ARTICLE']['D'] ?? []));
	}
	$F['ARTICLE']['W'] = [['ID' => ['IN' => array_values(array_unique($searchIds))]]];
}

if ($R['ArticleFilterSelections']) {
	$candidateFilter = $F;
	$candidateFilter['ARTICLE']['ATTRIBUTE']['LANGUAGE'] = [];
	$candidateFilter['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
	$candidateData = [];
	$C['fremeo/shop']['CData']->get_object($candidateData, $candidateFilter);

	$propertyValues = static function (array $article, array $parent, string $attributeId, string $propertyId, bool $localized): array {
		$values = [];
		foreach ([$article, $parent] as $source) {
			foreach ($source['ATTRIBUTE']['D'][$attributeId]['ITEM']['D'] ?? [] as $item) {
				$property = $item['PROPERTY']['D'][$propertyId] ?? [];
				$value = $localized ? ($property['LANGUAGE']['D']['DE']['Value'] ?? null) : ($property['Value'] ?? null);
				if (is_scalar($value) && (string)$value !== '') $values[] = (string)$value;
			}
			if (!$localized) {
				$value = $source['ATTRIBUTE']['D'][$attributeId]['Value'] ?? null;
				if (is_scalar($value) && (string)$value !== '') $values[] = (string)$value;
			}
		}
		return array_values(array_unique($values));
	};

	$selectionMatches = static function (array $article, array $parent, array $selection, array $attribute) use ($propertyValues): bool {
		$propertyIds = $selection['property_ids'];
		$selected = $selection['values'];
		$mode = $selection['match_mode'];
		if (count($propertyIds) === 1) {
			$propertyId = $propertyIds[0];
			$property = $attribute['PROPERTY']['D'][$propertyId] ?? [];
			$localized = (int)($property['I18n'] ?? 0) === 1;
			$actual = $propertyValues($article, $parent, $selection['attribute_id'] ?? '', $propertyId, $localized);
			if ($mode === 'AND') {
				foreach ($selected as $value) if (!in_array((string)$value, $actual, true)) return false;
				return (bool)$selected;
			}
			foreach ($selected as $value) if (in_array((string)$value, $actual, true)) return true;
			return false;
		}
		$combinations = [];
		foreach ($selected as $encoded) {
			$values = json_decode((string)$encoded, true);
			if (is_array($values) && array_is_list($values)) $combinations[] = array_map('strval', $values);
		}
		if (!$combinations) return false;
		foreach ($combinations as $combination) {
			if (count($combination) !== count($propertyIds)) continue;
			$matches = true;
			foreach ($propertyIds as $index => $propertyId) {
				$property = $attribute['PROPERTY']['D'][$propertyId] ?? [];
				$localized = (int)($property['I18n'] ?? 0) === 1;
				$actual = $propertyValues($article, $parent, $attribute['Id'] ?? '', $propertyId, $localized);
				if (!in_array($combination[$index], $actual, true)) $matches = false;
			}
			if ($mode === 'OR' && $matches) return true;
			if ($mode === 'AND' && !$matches) return false;
		}
		return $mode === 'AND';
	};

	$allArticles = $candidateData['ARTICLE']['D'] ?? [];
	$parents = [];
	$variants = [];
	foreach ($allArticles as $articleId => $article) {
		$parentId = (string)($article['ParentId'] ?? '');
		if ($parentId === '') $parents[(string)$articleId] = $article;
		else $variants[$parentId][(string)$articleId] = $article;
	}
	foreach ($parents as $parentId => $parent) {
		$articleIds = [$parentId];
		foreach ($variants[$parentId] ?? [] as $variantId => $variant) $articleIds[] = $variantId;
	}

	$matchParentIds = [];
	foreach ($parents as $parentId => $parent) {
		foreach ($variants[$parentId] ?? [] as $variantId => $variant) {
			$fullMatch = true;
			$hitMatch = false;
			foreach ($R['ArticleFilterSelections'] as $selection) {
				$attributeId = $selection['attribute_id'] ?? '';
				$attribute = $filterData['ATTRIBUTE']['D'][$attributeId] ?? [];
				$attribute['Id'] = $attributeId;
				$selection['attribute_id'] = $attributeId;
				if ($selectionMatches($variant, $parent, $selection, $attribute)) $hitMatch = true;
				else $fullMatch = false;
			}
			if ($hitMatch) {
				$R['ArticleFilterVariantMatches'][$parentId][$variantId] = true;
				if (!isset($R['ArticleFilterVariantSelected'][$parentId])) $R['ArticleFilterVariantSelected'][$parentId] = $variantId;
			}
			if ($fullMatch) {
				$matchParentIds[$parentId] = true;
				$R['ArticleFilterVariantSelected'][$parentId] = $variantId;
			}
		}

		$parentFull = true;
		foreach ($R['ArticleFilterSelections'] as $selection) {
			$attributeId = $selection['attribute_id'] ?? '';
			$attribute = $filterData['ATTRIBUTE']['D'][$attributeId] ?? [];
			$attribute['Id'] = $attributeId;
			$selection['attribute_id'] = $attributeId;
			if (!$selectionMatches($parent, [], $selection, $attribute)) $parentFull = false;
		}
		if ($parentFull) $matchParentIds[$parentId] = true;
	}

	if ($matchParentIds) {
		$F['ARTICLE']['W'] = [['ID' => ['IN' => array_keys($matchParentIds)]]];
	} else {
		$F['ARTICLE']['W'] = [['ID' => ['IN' => []]]];
	}
}

$F['ARTICLE']['ATTRIBUTE']['LANGUAGE'] = [];
$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
$F['ARTICLE']['STOCK'] = [];
$F['ARTICLE']['CUSTOMERGROUP'] = [];
$F['ARTICLE']['W'][0]['ParentId']['='] = ''; #Filtere nach Parend und einzeln Artikel, keine Kinder
$F['ARTICLE']['W'][0]['Active'] = '1';

$F['ARTICLE']['L']['STEP'] = $D['_ARTICLE']['STEP'] = $_SESSION['D']['_ARTICLE']['STEP'] = $D['_STEP']??$_SESSION['D']['_ARTICLE']['STEP']??100;

$C['fremeo/shop']['CData']->get_object($D,$F);

$D['ARTICLE']['_PARENT_COUNT'] = count((array)($D['ARTICLE']['D']??[]));#$D['ARTICLE']['COUNT'];
#$D['ARTICLE']['_PARENT_COUNT'] = $D['ARTICLE']['COUNT'];



#Kinder auslesen
if($D['ARTICLE']['D']??null) {
	$F2 = [];
	$F2['ARTICLE']['ATTRIBUTE']['LANGUAGE'] = [];
	$F2['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
	$F2['ARTICLE']['STOCK'] = [];
	$F2['ARTICLE']['CUSTOMERGROUP'] = [];
	$F2['ARTICLE']['W'][0]['ParentId'] = array_keys((array)$D['ARTICLE']['D']);
	$C['fremeo/shop']['CData']->get_object($D,$F2);
}
$R['ArticlePrices'] = [];
unset($F['ARTICLE']);
$F['PRODUCT_TYPE']['ATTRIBUTE']['PROPERTY'] = [];
$F['LINK'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['PRODUCT_TYPE'], $F['LINK']);
$R['ArticleListImages'] = [];
$R['ArticleListUrls'] = [];
$articlePrices = require __DIR__ . '/article_prices.php';
foreach ($D['ARTICLE']['ParentId']['D']['']['ARTICLE']['D'] ?? [] as $id => $article) {
	$variants = $D['ARTICLE']['ParentId']['D'][$id]['ARTICLE']['D'] ?? [];
	$R['ArticleListImages'][$id] = $articleImages($article, [], $D['PRODUCT_TYPE']['D'] ?? []);
	$R['ArticleListUrls'][$id] = $articleUrl($article, (string)$id, $D['LINK']['D'] ?? []);
	foreach ($variants as $variantId => $variant) {
		$R['ArticleListImages'][$variantId] = $articleImages($variant, $article, $D['PRODUCT_TYPE']['D'] ?? []);
		$R['ArticleListUrls'][$variantId] = $articleUrl($variant, (string)$variantId, $D['LINK']['D'] ?? []);
	}
	$price = $articlePrices($article, $variants);
	if ($price !== null) $R['ArticlePrices'][$id] = $price;
}
