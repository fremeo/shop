<?php

$articleGroup = static function (array $article, array $categories): ?array {
	$id = $article['ProductTypeId'] ?? '';
	if ($id === '') return null;
	$chain = [];
	while ($id !== '' && isset($categories[$id]) && !isset($chain[$id])) {
		$chain[$id] = $categories[$id];
		$id = $categories[$id]['ParentId'] ?? '';
	}
	$assignments = [];
	foreach (array_reverse($chain) as $category) {
		foreach ($category['ATTRIBUTE']['D'] ?? [] as $attributeId => $assignment) {
			$previous = $assignments[$attributeId] ?? [];
			$assignments[$attributeId] = array_replace_recursive($previous, $assignment);
			foreach ($assignment['PROPERTY']['D'] ?? [] as $propertyId => $property) {
				$layers = $previous['PROPERTY']['D'][$propertyId]['_EnumLayers'] ?? [];
				$layers[] = $property;
				$assignments[$attributeId]['PROPERTY']['D'][$propertyId]['_EnumLayers'] = $layers;
			}
		}
	}
	return $assignments;
};
$articleFileIds = static function (string $value): array {
	$ids = json_decode($value, true);
	return array_values(array_filter(is_array($ids) && array_is_list($ids) ? $ids : [$value],
		static fn ($id) => is_string($id) && preg_match('/\A[a-zA-Z0-9_-]+\z/', $id)));
};
$at = static function (array $tree, array $path) {
	foreach ($path as $key) $tree = $tree[$key] ?? [];
	return $tree;
};
$variantImages = static function (array $article, array $parent, array $path, string $mode) use ($at, $articleFileIds): array {
	$key = implode('][', $path);
	$state = (json_decode($article['VariantImageState'] ?? '{}', true) ?: [])[$key] ?? [];
	$own = $state['own'] ?? $articleFileIds((string)($at($article, $path) ?: ''));
	$parentIds = in_array($mode, ['append', 'prepend'], true)
		? $articleFileIds((string)($at($parent, $path) ?: '')) : [];
	$visibleParent = array_diff($parentIds, $state['hidden'] ?? []);
	$default = $mode === 'prepend' ? [...$visibleParent, ...$own] : [...$own, ...$visibleParent];
	$order = ($state['mode'] ?? null) === $mode ? $state['order'] ?? [] : [];
	$ordered = array_intersect($order, $default);
	$added = array_diff($default, $order);
	$ids = $mode === 'prepend' ? [...$added, ...$ordered] : [...$ordered, ...$added];
	return ['key' => $key, 'own' => $own, 'parent' => $parentIds, 'hidden' => $state['hidden'] ?? [],
		'ids' => array_values(array_unique($ids)), 'mode' => $mode];
};
$articleValue = static function (array $article, string $attribute, string $property, bool $localized = false, bool $legacyFallback = true): string {
	foreach ($article['ATTRIBUTE']['D'][$attribute]['ITEM']['D'] ?? [] as $item) {
		$node = $item['PROPERTY']['D'][$property] ?? [];
		$result = $localized ? ($node['LANGUAGE']['D']['DE']['Value'] ?? null) : ($node['Value'] ?? null);
		if ($result !== null) return (string)$result;
	}
	$legacy = $legacyFallback ? ($article['ATTRIBUTE']['D'][$attribute] ?? []) : [];
	return (string)($localized ? ($legacy['LANGUAGE']['D']['DE']['Value'] ?? '') : ($legacy['Value'] ?? ''));
};
$articleUrl = static function (array $article, string $id, array $links) use ($articleValue): string {
	$linkId = $articleValue($article, 'Link', 'LinkId');
	$link = $links[$linkId] ?? [];
	return !empty($link['Active']) && ($link['FromURL'] ?? '') !== ''
		? $link['FromURL']
		: '?R[Page]=frontend__article.details&R[ModuleId]=fremeo/shop&R[ArticleId]=' . rawurlencode($id);
};
$articleImages = static function (array $article, array $parent, array $categories) use ($articleGroup, $articleFileIds, $variantImages): array {
	$media = array_replace_recursive($parent['ATTRIBUTE']['D']['ProductMedia']['ITEM']['D'] ?? [], $article['ATTRIBUTE']['D']['ProductMedia']['ITEM']['D'] ?? []);
	$hasMedia = false;
	foreach ([$parent, $article] as $source) {
		foreach ($source['ATTRIBUTE']['D']['ProductMedia']['ITEM']['D'] ?? [] as $item) {
			if ($articleFileIds((string)($item['PROPERTY']['D']['FileId']['Value'] ?? ''))) $hasMedia = true;
		}
	}
	foreach (array_keys(json_decode($article['VariantImageState'] ?? '{}', true) ?: []) as $path) {
		if (str_starts_with((string)$path, 'ATTRIBUTE][D][ProductMedia][ITEM][D][')) $hasMedia = true;
	}
	if ($hasMedia) {
		$assignment = $articleGroup(array_replace($parent, $article), $categories);
		$mode = $assignment['ProductMedia']['PROPERTY']['D']['FileId']['EnumState'] ?? '';
		$main = [];
		$other = [];
		foreach ($media as $itemId => $item) {
			$path = ['ATTRIBUTE', 'D', 'ProductMedia', 'ITEM', 'D', $itemId, 'PROPERTY', 'D', 'FileId', 'Value'];
			$ids = ($article['ParentId'] ?? '') !== ''
				? $variantImages($article, $parent, $path, $mode)['ids']
				: $articleFileIds((string)($item['PROPERTY']['D']['FileId']['Value'] ?? ''));
			if (($item['PROPERTY']['D']['Role']['Value'] ?? '') === 'main') $main = array_merge($main, $ids);
			else $other = array_merge($other, $ids);
		}
		return array_values(array_unique(array_filter([...$main, ...$other],
			static fn ($id) => is_string($id) && preg_match('/\A[a-zA-Z0-9_-]+\z/', $id))));
	}
	$hasOwnImage = false;
	foreach ($article['ATTRIBUTE']['D']['Image']['ITEM']['D'] ?? [] as $item) {
		if (isset($item['PROPERTY']['D']['FileId']['Value'])) $hasOwnImage = true;
	}
	$hasImageState = false;
	foreach (array_keys(json_decode($article['VariantImageState'] ?? '{}', true) ?: []) as $path) {
		if (str_starts_with((string)$path, 'ATTRIBUTE][D][Image][ITEM][D][')) $hasImageState = true;
	}
	if (!$hasOwnImage && !$hasImageState && isset($article['ATTRIBUTE']['D']['Image']['Value'])) {
		return $articleFileIds((string)$article['ATTRIBUTE']['D']['Image']['Value']);
	}
	$items = array_replace_recursive($parent['ATTRIBUTE']['D']['Image']['ITEM']['D'] ?? [], $article['ATTRIBUTE']['D']['Image']['ITEM']['D'] ?? []);
	if (!$items) return $articleFileIds((string)($article['ATTRIBUTE']['D']['Image']['Value'] ?? $parent['ATTRIBUTE']['D']['Image']['Value'] ?? ''));
	$assignment = $articleGroup(array_replace($parent, $article), $categories);
	$mode = $assignment['Image']['PROPERTY']['D']['FileId']['EnumState'] ?? '';
	$result = [];
	foreach ($items as $itemId => $item) {
		$path = ['ATTRIBUTE', 'D', 'Image', 'ITEM', 'D', $itemId, 'PROPERTY', 'D', 'FileId', 'Value'];
		$ids = ($article['ParentId'] ?? '') !== ''
			? $variantImages($article, $parent, $path, $mode)['ids']
			: $articleFileIds((string)($item['PROPERTY']['D']['FileId']['Value'] ?? ''));
		$result = array_merge($result, $ids);
	}
	return array_values(array_unique(array_filter($result,
		static fn ($id) => is_string($id) && preg_match('/\A[a-zA-Z0-9_-]+\z/', $id))));
};
$articleVariantValue = static function (array $article, array $parent, string $group) use ($articleValue): string {
	foreach ([$article, $parent] as $source) {
		foreach (['Value', $group] as $property) {
			$result = $articleValue($source, $group, $property, true, false);
			if ($result === '') $result = $articleValue($source, $group, $property, false, false);
			if ($result !== '') return $result;
		}
		$result = $articleValue($source, $group, 'Value', true);
		if ($result === '') $result = $articleValue($source, $group, 'Value');
		if ($result !== '') return $result;
	}
	return '';
};
