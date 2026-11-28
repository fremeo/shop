<?php

if (($R['ACTION'] ?? null) === 'new') {
	$D['_ID'] = $D['_ID'] ?? bin2hex(random_bytes(16));
	if (($D['ACTION'] ?? null) !== 'save' && is_string($R['DraftArticle'] ?? null)
		&& isset($_SESSION['ShopArticleDrafts'][$R['DraftArticle']])) {
		$D['_ID'] = $R['DraftArticle'];
	}
	if (is_string($D['_ID']) && preg_match('/^[a-f0-9]{32}$/D', $D['_ID'])) {
		$_SESSION['ShopArticleDrafts'][$D['_ID']] = true;
		$_SESSION['ShopArticleDrafts'] = array_slice($_SESSION['ShopArticleDrafts'], -32, null, true);
	}
	$D['R']['Id'] = $D['_ID'];
}

// Alte Links liefern nur die Lese-ID; Formulardaten bleiben im zentral dekodierten $D.
$articleId = $R['Id'] ?? $D['_ID'] ?? $_GET['D']['_ID'] ?? null;
if (is_string($articleId) || is_int($articleId)) {
	$F['ARTICLE']['W'][0]['ID'] = $articleId;
	$F['ARTICLE']['W'][1]['ParentId'] = $articleId;
		$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
	$F['ARTICLE']['STOCK'] = [];
	$F['ARTICLE']['CUSTOMERGROUP'] = [];
}
$F['ATTRIBUTE']['LANGUAGE'] = [];
$F['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$F['CATEGORY']['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$F['SETTING'] = [];

$articleGroup = static function (array $article, array $categories): ?array {
	$id = $article['CategoryId'] ?? '';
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

if (($D['ACTION'] ?? null) === 'save') {
	$stored = [];
	$C['fremeo/shop']['CData']->get_object($stored, $F);
	$articles = $stored['ARTICLE']['D'] ?? [];
	$categories = $stored['CATEGORY']['D'] ?? [];
	$languages = array_filter(json_decode($stored['SETTING']['D']['Language']['Value'] ?? '{}', true) ?: ['DE' => ['Active' => 1]], static fn($lang) => !empty($lang['Active']));
	$uploads = [];
	$imageStates = [];
	foreach (array_keys($D['ARTICLE']['D'] ?? []) as $id) {
		if (is_array($D['ARTICLE']['D'][$id])) unset($D['ARTICLE']['D'][$id]['VariantImageState']);
	}
	if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && (isset($D['ARTICLE']) || isset($_FILES['SD']) || isset($_FILES['D']))) {
		$files = [];
		foreach (['name', 'tmp_name', 'error'] as $key) {
			$files[$key] = isset($C['Security']) && $C['Security']->SecurityActive
				? $C['Security']->resolveSecureData($_FILES['SD'][$key] ?? [])
				: ($_FILES['D'][$key] ?? []);
		}
		$removeImageValue = static function (array &$node, array $path, int $depth = 0) use (&$removeImageValue): void {
			$key = $path[$depth];
			if ($depth === count($path) - 1) {
				unset($node[$key]);
			} elseif (is_array($node[$key] ?? null)) {
				$removeImageValue($node[$key], $path, $depth + 1);
				if ($node[$key] === []) unset($node[$key]);
			}
		};
		$stage = static function (array $path, array $definition, array $override, array $parent, bool $inherited) use (
			&$D, &$R, &$uploads, $articles, $languages, $files, $at, $articleFileIds, $variantImages, $removeImageValue
		): void {
			$type = $override['FieldType'] ?? $definition['FieldType'] ?? $definition['Type'] ?? '';
			if (!in_array($type, ['image', 'fileinput'], true) || ($inherited && $type !== 'image')) return;
			$valuePaths = ($override['I18n'] ?? $definition['I18n'] ?? 0)
				? array_map(static fn ($lang) => [...$path, 'LANGUAGE', 'D', $lang, 'Value'], array_keys($languages))
				: [[...$path, 'Value']];
			foreach ($valuePaths as $valuePath) {
				$old = $at(['ARTICLE' => ['D' => $articles]], $valuePath);
				$ids = is_string($old) ? $articleFileIds($old) : [];
				$article = $articles[$path[2]] ?? [];
				$variant = $type === 'image' && !empty($article['ParentId'])
					? $variantImages($article, $parent, array_slice($valuePath, 3), $override['EnumState'] ?? '') : null;
				if ($variant !== null) $ids = $variant['ids'];
				$order = $at($D, $valuePath);
				$names = (array)$at($files['name'], $valuePath);
				$paths = (array)$at($files['tmp_name'], $valuePath);
				$selected = [];
				foreach ((array)$at($files['error'], $valuePath) as $index => $error) {
					if ($error === UPLOAD_ERR_NO_FILE) continue;
					if ($error !== UPLOAD_ERR_OK || !is_string($names[$index] ?? null) || !is_string($paths[$index] ?? null)) {
						$R['ArticleEditError'] = 'upload';
						continue 2;
					}
					$selected[] = ['name' => $names[$index], 'tmp_name' => $paths[$index]];
				}
				if ($type === 'image' && is_string($order)) {
					$submitted = json_decode($order, true);
					if (!is_array($submitted) || !array_is_list($submitted)
						|| array_filter($submitted, static fn ($id) => is_int($id) ? !isset($selected[$id]) : !is_string($id) || !in_array($id, $ids, true))) {
						$R['ArticleEditError'] = 'structure';
						continue;
					}
					$positions = array_values(array_filter($submitted, 'is_int'));
					if ($positions && $positions !== array_keys($selected)) {
						$R['ArticleEditError'] = 'structure';
						continue;
					}
					$ids = $submitted;
				}
				if (!$selected && !($type === 'image' && is_string($order))) continue;
				if ($inherited) {
					$removeImageValue($D, $valuePath);
					$uploads[] = ['ids' => $ids, 'files' => $selected, 'type' => $type, 'variant' => $variant, 'article' => $path[2]];
					continue;
				}
				$target = &$D;
				foreach ($valuePath as $key) {
					if (is_scalar($target) && $target === '__DELETE__') continue 2;
					if (!is_array($target)) $target = [];
					$target = &$target[$key];
				}
				if ($selected || $variant !== null) {
					$uploads[] = ['value' => &$target, 'ids' => $ids, 'files' => $selected, 'type' => $type, 'variant' => $variant, 'article' => $path[2]];
				}
				$target = $selected ? 'pending' : json_encode(array_values(array_unique($ids)));
				unset($target);
			}
		};
		$uploadTargets = array_replace_recursive($D['ARTICLE']['D'] ?? [], $files['error']['ARTICLE']['D'] ?? []);
		foreach ($uploadTargets as $id => $fileArticle) {
			$before = $articles[$id] ?? [];
			if (!$before && !(($R['ACTION'] ?? '') === 'new' && $id === ($D['_ID'] ?? null))) continue;
			$parent = $articles[$before['ParentId'] ?? ''] ?? [];
			$group = $articleGroup(array_replace($parent, $before), $categories);
			foreach ($fileArticle['ATTRIBUTE']['D'] ?? [] as $attributeId => $fileAttribute) {
				$pool = $stored['ATTRIBUTE']['D'][$attributeId] ?? [];
				$assignment = $group[$attributeId] ?? [];
				if (($group !== null && !isset($group[$attributeId])) || !($assignment['Active'] ?? $pool['Active'] ?? 0)) continue;
				$old = $before['ATTRIBUTE']['D'][$attributeId] ?? [];
				$inherited = $parent['ATTRIBUTE']['D'][$attributeId] ?? [];
				$inherits = !isset($old['ITEM']) && isset($inherited['ITEM']);
				if (!is_array($fileAttribute)) continue;
				$path = ['ARTICLE', 'D', $id, 'ATTRIBUTE', 'D', $attributeId];
				$items = $fileAttribute['ITEM']['D'] ?? [];
				foreach ($items as $itemId => $item) {
					if (!is_array($item) || ($inherits && !isset($inherited['ITEM']['D'][$itemId]))) continue;
					$itemPath = [...$path, 'ITEM', 'D', $itemId];
					foreach ($item['PROPERTY']['D'] ?? [] as $propertyId => $_) {
						$definition = $pool['PROPERTY']['D'][$propertyId] ?? [];
						$override = $assignment['PROPERTY']['D'][$propertyId] ?? [];
						if (!$definition || !($override['Active'] ?? $definition['Active'] ?? 1)) continue;
						$stage([...$itemPath, 'PROPERTY', 'D', $propertyId], $definition, $override, $parent, $inherits);
					}
				}
			}
		}
	}
	if (($R['ACTION'] ?? null) === 'new' && isset($D['ARTICLE']['D'][$D['_ID']])) {
		$D['ARTICLE']['D'][$D['_ID']]['ParentId'] = '';
	}
	foreach ($D['ARTICLE']['D'] ?? [] as $id => $update) {
		if (!is_array($update)) continue;
		$before = $articles[$id] ?? [];
		$parent = $articles[$before['ParentId'] ?? ''] ?? [];
		$context = array_replace($parent, $before, $update);
		$group = $articleGroup($context, $categories);
		foreach ($update['ATTRIBUTE']['D'] ?? [] as $attributeId => $change) {
			$pool = $stored['ATTRIBUTE']['D'][$attributeId] ?? [];
			$assignment = $group[$attributeId] ?? [];
			if (!$pool && $group === null) continue;
			if (!is_array($change) || ($group !== null && !isset($group[$attributeId])) || !($assignment['Active'] ?? $pool['Active'] ?? 0)
				|| isset($change['PROPERTY']) || array_key_exists('Value', $change) || isset($change['LANGUAGE'])) {
				$R['ArticleEditError'] = 'structure';
				break 2;
			}
			$existing = $before['ATTRIBUTE']['D'][$attributeId] ?? [];
			$rows = $existing['ITEM']['D'] ?? [];
			$changes = $change['ITEM']['D'] ?? [];
			if (isset($change['ITEM'])) {
				$ids = array_fill_keys(array_keys($rows), true);
				$parentRows = $parent['ATTRIBUTE']['D'][$attributeId]['ITEM']['D'] ?? [];
				if (!$rows || array_intersect_key($rows, $parentRows)) {
					$ids += array_fill_keys(array_keys($parentRows), true);
				}
				foreach ($changes as $itemId => $item) {
					if ($item === '__DELETE__') unset($ids[$itemId]);
					elseif (is_array($item)) $ids[$itemId] = true;
				}
				if ((isset($assignment['ItemMin']) && count($ids) < $assignment['ItemMin'])
					|| (isset($assignment['ItemMax']) && count($ids) > $assignment['ItemMax'])
					|| (!isset($assignment['ItemMin']) && isset($pool['ItemMin']) && count($ids) < $pool['ItemMin'])
					|| (!isset($assignment['ItemMax']) && isset($pool['ItemMax']) && count($ids) > $pool['ItemMax'])) {
					$R['ArticleEditError'] = 'limits';
					break 2;
				}
			}
			foreach ($changes as $itemId => $item) {
				if (!is_array($item)) continue;
				$properties = $rows[$itemId]['PROPERTY']['D'] ?? [];
				$parentProperties = $parent['ATTRIBUTE']['D'][$attributeId]['ITEM']['D'][$itemId]['PROPERTY']['D'] ?? [];
				foreach ($pool['PROPERTY']['D'] ?? [] as $propertyId => $property) {
					$definition = $assignment['PROPERTY']['D'][$propertyId] ?? [];
					if (!($definition['Required'] ?? $property['Required'] ?? 0) || !($definition['Active'] ?? $property['Active'] ?? 1)) continue;
					$value = array_replace_recursive($parentProperties[$propertyId] ?? [], $properties[$propertyId] ?? [], $item['PROPERTY']['D'][$propertyId] ?? []);
					$parentValue = $parentProperties[$propertyId] ?? [];
					if (($value['Value'] ?? null) === '' || ($value['Value'] ?? null) === '__DELETE__') $value['Value'] = $parentValue['Value'] ?? '';
					foreach ($value['LANGUAGE']['D'] ?? [] as $lang => $entry) {
						if (($entry['Value'] ?? null) === '' || ($entry['Value'] ?? null) === '__DELETE__') {
							$value['LANGUAGE']['D'][$lang]['Value'] = $parentValue['LANGUAGE']['D'][$lang]['Value'] ?? '';
						}
					}
					$values = ($definition['I18n'] ?? $property['I18n'] ?? 0)
						? array_map(static fn($lang) => $value['LANGUAGE']['D'][$lang]['Value'] ?? '', array_keys($languages))
						: [$value['Value'] ?? ''];
					foreach ($values as $entry) {
						if (!is_scalar($entry) || trim((string)$entry) === '' || $entry === '__DELETE__'
							|| ($entry === '[]' && ($definition['FieldType'] ?? $property['FieldType'] ?? $property['Type'] ?? '') === 'image')) {
							$R['ArticleEditError'] = 'required';
							break 5;
						}
					}
				}
			}
		}
	}
	if (empty($R['ArticleEditError'])) {
		foreach ($uploads as $upload) {
			$allowed = $upload['type'] === 'image' ? ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif'] : [];
			$savedIds = [];
			foreach ($upload['files'] as $file) {
				$saved = $C['fremeo/shop']['File']->add($file, $allowed);
				if (!$saved) {
					$R['ArticleEditError'] = 'upload';
					break 2;
				}
				$savedIds[] = array_key_first($saved);
			}
			$ids = $upload['ids'];
			if (array_filter($ids, 'is_int')) {
				$ids = array_map(static fn ($id) => is_int($id) ? $savedIds[$id] : $id, $ids);
			} else {
				$ids = array_merge($ids, $savedIds);
			}
			$ids = array_values(array_unique($ids));
			if ($upload['variant'] !== null) {
				$variant = $upload['variant'];
				$id = $upload['article'];
				$imageStates[$id] ??= json_decode($articles[$id]['VariantImageState'] ?? '{}', true) ?: [];
				// Vaterreferenzen bleiben dynamisch; nur eigene Bilder und Ausnahmen werden uebernommen.
				$own = array_values(array_intersect($ids, [...$variant['own'], ...$savedIds]));
				$imageStates[$id][$variant['key']] = [
					'own' => $own,
					'hidden' => array_values(array_diff(array_unique([...$variant['hidden'], ...$variant['parent']]), $ids)),
					'order' => $ids,
					'mode' => $variant['mode'],
				];
				$ids = $own;
			}
			if (array_key_exists('value', $upload)) $upload['value'] = json_encode($ids);
		}
	}
	if (empty($R['ArticleEditError'])) {
		foreach ($imageStates as $id => $state) $D['ARTICLE']['D'][$id]['VariantImageState'] = json_encode($state);
		$C['fremeo/shop']['CData']->set_object($D);
	} else {
		http_response_code(422);
	}
	unset($D['ARTICLE']);
}
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['ARTICLE'], $F['ATTRIBUTE'], $F['CATEGORY']);
$R['ArticleAssignments'] = [];
$R['ArticleAttributes'] = [];
$articleTitleOrder = new \Collator('de');
$viewArticles = $D['ARTICLE']['D'] ?? [];
if (($R['ACTION'] ?? null) === 'new') $viewArticles[$D['_ID']] ??= [];
foreach ($viewArticles as $id => $article) {
	$parent = $D['ARTICLE']['D'][$article['ParentId'] ?? ''] ?? [];
	$assignments = $articleGroup(array_replace($parent, $article), $D['CATEGORY']['D'] ?? []);
	$R['ArticleAssignments'][$id] = $assignments;
	$attributes = $D['ATTRIBUTE']['D'] ?? [];
	uksort($attributes, static function ($a, $b) use ($assignments, $attributes, $articleTitleOrder) {
		$first = $assignments[$a]['Sort'] ?? $attributes[$a]['Sort'] ?? null;
		$second = $assignments[$b]['Sort'] ?? $attributes[$b]['Sort'] ?? null;
		return ($first === null) <=> ($second === null)
			?: (float)$first <=> (float)$second
			?: $articleTitleOrder->compare(($attributes[$a]['LANGUAGE']['D']['DE']['Title'] ?? '') ?: (string)$a, ($attributes[$b]['LANGUAGE']['D']['DE']['Title'] ?? '') ?: (string)$b)
			?: $articleTitleOrder->compare((string)$a, (string)$b);
	});
	foreach ($attributes as $attributeId => &$attribute) {
		if (!isset($attribute['PROPERTY']['D'])) continue;
		$properties = $attribute['PROPERTY']['D'];
		$overrides = $assignments[$attributeId]['PROPERTY']['D'] ?? [];
		uksort($attribute['PROPERTY']['D'], static fn($a, $b) => ($overrides[$a]['Sort'] ?? $properties[$a]['Sort'] ?? 0) <=> ($overrides[$b]['Sort'] ?? $properties[$b]['Sort'] ?? 0));
	}
	unset($attribute);
	$R['ArticleAttributes'][$id] = $attributes;
}
$R['ArticleSetting'] = $D['SETTING']['D'] ?? [];
$R['ArticleDraftItem'] = bin2hex(random_bytes(16));
$R['ArticleEnumOptions'] = new class($articleFileIds, $variantImages, $D['ARTICLE']['D'] ?? []) {
	public function __construct(private \Closure $articleFileIds, private \Closure $variantImages, private array $articles) {}

	public function fileIds(string $value): array {
		return ($this->articleFileIds)($value);
	}

	public function imageField(string $name, string $value, string $mode): array {
		$path = explode('][', substr($name, 2, -1));
		$article = $this->articles[$path[2]] ?? [];
		$parentId = $article['ParentId'] ?? '';
		if ($parentId === '') return ['ids' => $this->fileIds($value), 'append' => []];
		$images = ($this->variantImages)($article, $this->articles[$parentId] ?? [], array_slice($path, 3), $mode);
		return ['ids' => $images['ids'], 'append' => $mode === 'append'
			? array_values(array_diff($images['parent'], $images['own'])) : []];
	}

	public function resolve(array $definition, array $override, string $language): array {
		$pool = json_decode($definition['LANGUAGE']['D'][$language]['Enum'] ?? $definition['Enum'] ?? '[]', true);
		$pool = is_array($pool) ? array_values(array_filter($pool, 'is_scalar')) : [];
		$mode = '';
		foreach ($override['_EnumLayers'] ?? [$override] as $layer) {
			$mode = $layer['EnumState'] ?? $mode;
			$group = $layer['LANGUAGE']['D'][$language]['Enum'] ?? $layer['Enum'] ?? null;
			if ($group === null) continue;
			$options = json_decode($group, true);
			$options = is_array($options) ? array_values(array_filter($options, 'is_scalar')) : [];
			$pool = match ($mode) {
				'append' => array_values(array_unique(array_merge($pool, $options), SORT_REGULAR)),
				'overwrite' => $options,
				default => array_values(array_unique(array_merge($options, $pool), SORT_REGULAR)),
			};
		}
		return $pool;
	}
};
