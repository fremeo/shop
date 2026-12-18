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
	$F['ARTICLE']['ATTRIBUTE']['LANGUAGE'] = [];
	$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
	$F['ARTICLE']['STOCK'] = [];
	$F['ARTICLE']['CUSTOMERGROUP'] = [];
}
$F['ATTRIBUTE']['LANGUAGE'] = [];
$F['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$F['PRODUCT_TYPE']['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
$F['SETTING'] = [];

require __DIR__ . '/article_helpers.php';

$setArticles = [];
$setFilter['ARTICLE']['ATTRIBUTE']['W'][0]['ID']['IN'] = ['Identifiers', 'Title', 'Price', 'Inventory', 'ProductMedia', 'Image'];
$setFilter['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
$setFilter['PRODUCT_TYPE']['ATTRIBUTE']['W'][0]['ID']['IN'] = ['ProductMedia', 'Image'];
$setFilter['PRODUCT_TYPE']['ATTRIBUTE']['PROPERTY'] = [];
$C['fremeo/shop']['CData']->get_object($setArticles, $setFilter);
$setParents = [];
foreach ($setArticles['ARTICLE']['D'] ?? [] as $article) {
	if (($article['ParentId'] ?? '') !== '') $setParents[$article['ParentId']] = true;
}
$R['ArticleSetCandidates'] = [];
$setPrices = require __DIR__ . '/article_prices.php';
foreach ($setArticles['ARTICLE']['D'] ?? [] as $id => $article) {
	if (isset($setParents[$id])) continue;
	$parent = $setArticles['ARTICLE']['D'][$article['ParentId'] ?? ''] ?? [];
	$effective = array_replace_recursive($parent, $article);
	$sku = '';
	foreach ($article['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'] ?? [] as $itemId => $item) {
		$properties = $item['PROPERTY']['D'] ?? [];
		$type = $properties['Type']['Value'] ?? $parent['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'][$itemId]['PROPERTY']['D']['Type']['Value'] ?? '';
		if ($type === 'Sku' && isset($properties['Value']['Value'])) {
			$sku = (string)$properties['Value']['Value'];
			break;
		}
	}
	foreach ($effective['ATTRIBUTE']['D']['Identifiers']['ITEM']['D'] ?? [] as $item) {
		if ($sku !== '') break;
		if (($item['PROPERTY']['D']['Type']['Value'] ?? '') === 'Sku') {
			$sku = $item['PROPERTY']['D']['Value']['Value'] ?? '';
			break;
		}
	}
	$stock = 0;
	$hasStock = false;
	foreach ($effective['ATTRIBUTE']['D']['Inventory']['ITEM']['D'] ?? [] as $item) {
		$properties = $item['PROPERTY']['D'] ?? [];
		if (($properties['Type']['Value'] ?? '') !== 'internal' || !is_numeric($properties['Stock']['Value'] ?? null)) continue;
		$stock += (float)$properties['Stock']['Value'];
		$hasStock = true;
	}
	$price = $parent ? $setPrices($parent, [$article]) : $setPrices($article);
	$R['ArticleSetCandidates'][$id] = [
		'sku' => $sku, 'title' => $articleValue($effective, 'Title', 'Title', true),
		'active' => !empty($article['Active']), 'image' => $articleImages($article, $parent, $setArticles['PRODUCT_TYPE']['D'] ?? [])[0] ?? '',
		'price' => $price['current'] ?? '', 'stock' => $hasStock ? (string)$stock : '',
	];
}

$deletedArticleLinks = [];
$articleSaved = false;
if (($D['ACTION'] ?? null) === 'save') {
	$stored = [];
	$C['fremeo/shop']['CData']->get_object($stored, $F);
	$articles = $stored['ARTICLE']['D'] ?? [];
	$categories = $stored['PRODUCT_TYPE']['D'] ?? [];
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
				if ((($group !== null && !isset($group[$attributeId])) || !($assignment['Active'] ?? $pool['Active'] ?? 0))
					&& !isset($before['ATTRIBUTE']['D'][$attributeId]) && !isset($parent['ATTRIBUTE']['D'][$attributeId])) continue;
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
			$existing = $before['ATTRIBUTE']['D'][$attributeId] ?? [];
			if ($change === '__DELETE__' && isset($before['ATTRIBUTE']['D'][$attributeId])) {
				if (!empty($before['ParentId']) && !empty($before['VariantImageState'])) {
					$imageStates[$id] ??= json_decode($before['VariantImageState'], true) ?: [];
					foreach (array_keys($imageStates[$id]) as $key) {
						if (str_starts_with($key, "ATTRIBUTE][D][$attributeId][ITEM][D][")) unset($imageStates[$id][$key]);
					}
				}
				continue;
			}
			if (!is_array($change) || (($group !== null && !isset($group[$attributeId])) || !($assignment['Active'] ?? $pool['Active'] ?? 0))
				&& !isset($before['ATTRIBUTE']['D'][$attributeId]) && !isset($parent['ATTRIBUTE']['D'][$attributeId])
				|| isset($change['PROPERTY']) || array_key_exists('Value', $change) || isset($change['LANGUAGE'])) {
				$R['ArticleEditError'] = 'structure';
				break 2;
			}
			$rows = $existing['ITEM']['D'] ?? [];
			$changes = $change['ITEM']['D'] ?? [];
			if ($attributeId === 'ArticleSet') {
				foreach ($changes as $item) {
					$reference = is_array($item) ? ($item['PROPERTY']['D']['ArticleId']['Value'] ?? null) : null;
					if ($reference !== null && (!is_string($reference) || !isset($R['ArticleSetCandidates'][$reference]))) {
						$R['ArticleEditError'] = 'set_article';
						break 3;
					}
				}
			}
			if (!$pool) {
				$oldRows = array_replace_recursive($parent['ATTRIBUTE']['D'][$attributeId]['ITEM']['D'] ?? [], $rows);
				foreach ($changes as $itemId => $item) {
					if (!is_array($item) || !isset($oldRows[$itemId])) {
						$R['ArticleEditError'] = 'structure';
						break 3;
					}
					foreach ($item['PROPERTY']['D'] ?? [] as $propertyId => $property) {
						$oldProperty = $oldRows[$itemId]['PROPERTY']['D'][$propertyId] ?? null;
						if (!is_array($property) || !is_array($oldProperty)
							|| (array_key_exists('Value', $property) && !array_key_exists('Value', $oldProperty))) {
							$R['ArticleEditError'] = 'structure';
							break 4;
						}
						foreach ($property['LANGUAGE']['D'] ?? [] as $lang => $entry) {
							if (!isset($oldProperty['LANGUAGE']['D'][$lang]) || !array_key_exists('Value', $oldProperty['LANGUAGE']['D'][$lang])) {
								$R['ArticleEditError'] = 'structure';
								break 5;
							}
						}
					}
				}
			}
			if (isset($change['ITEM'])) {
				$ids = array_fill_keys(array_keys($rows), true);
				$parentRows = $parent['ATTRIBUTE']['D'][$attributeId]['ITEM']['D'] ?? [];
				if ($attributeId === 'ArticleSet' || !$rows || array_intersect_key($rows, $parentRows)) {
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
		foreach ($D['ARTICLE']['D'] ?? [] as $id => $update) {
			$change = $update['ATTRIBUTE']['D']['Link'] ?? null;
			foreach ($articles[$id]['ATTRIBUTE']['D']['Link']['ITEM']['D'] ?? [] as $itemId => $item) {
				$itemChange = is_array($change) ? ($change['ITEM']['D'][$itemId] ?? null) : null;
				$valueChange = is_array($itemChange) ? ($itemChange['PROPERTY']['D']['LinkId'] ?? null) : null;
				if ($change === '__DELETE__' || $itemChange === '__DELETE__' || $valueChange === '__DELETE__'
					|| (is_array($valueChange) && in_array($valueChange['Value'] ?? null, ['', '__DELETE__'], true))) {
					$linkId = $item['PROPERTY']['D']['LinkId']['Value'] ?? '';
					if ($linkId !== '') $deletedArticleLinks[$id][] = $linkId;
				}
			}
		}
		$C['fremeo/shop']['CData']->set_object($D);
		$articleSaved = true;
	} else {
		http_response_code(422);
	}
	unset($D['ARTICLE']);
}
$C['fremeo/shop']['CData']->get_object($D, $F);
if ($articleSaved) {
	$linkService = $C['fremeo/shop']['Link'];
	$removedLinks = [];
	foreach ($deletedArticleLinks as $id => $ids) {
		$remaining = [];
		foreach ($D['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Link']['ITEM']['D'] ?? [] as $item) {
			$remaining[] = $item['PROPERTY']['D']['LinkId']['Value'] ?? '';
		}
		$removedLinks = array_merge($removedLinks, array_diff($ids, $remaining));
	}
	if ($removedLinks) $linkService->deleteById(array_values(array_unique($removedLinks)));

	$entries = [];
	$itemIds = [];
	foreach ($D['ARTICLE']['D'] ?? [] as $id => $article) {
		$items = $article['ATTRIBUTE']['D']['Link']['ITEM']['D'] ?? [];
		foreach ($items as $item) {
			if (($item['PROPERTY']['D']['LinkId']['Value'] ?? '') !== '') continue 2;
		}
		$title = $articleValue($article, 'Title', 'Title', true);
		$parent = $D['ARTICLE']['D'][$article['ParentId'] ?? ''] ?? [];
		if ($title === '' && $parent) {
			$title = $articleValue($parent, 'Title', 'Title', true);
			if ($title !== '') {
				$groups = explode('|', $articleValue($parent, 'VarianteGroup', 'VarianteGroup'));
				foreach ($groups as $group) {
					$group = trim($group);
					if ($group === '') continue;
					$value = $articleVariantValue($article, $parent, $group);
					if ($value !== '') $title .= ' ' . $value;
				}
			}
		}
		$seo = $linkService->normalize($title);
		if ($seo === '') continue;
		$entries[$id] = ['SeoURL' => $seo, 'Page' => 'frontend__article.details',
			'ModuleId' => 'fremeo/shop', 'Param' => ['R' => ['ArticleId' => $id]]];
		$itemIds[$id] = array_key_first($items) ?? 0;
	}
	if ($entries) {
		$links = $linkService->create($entries);
		$update = [];
		foreach ($links as $id => $link) {
			$itemId = $itemIds[$id];
			$update['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Link']['ITEM']['D'][$itemId]['PROPERTY']['D']['LinkId']['Value'] = $link['LinkId'];
			$D['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Link']['ITEM']['D'][$itemId]['PROPERTY']['D']['LinkId']['Value'] = $link['LinkId'];
		}
		$C['fremeo/shop']['CData']->set_object($update);
	}
}
unset($F['ARTICLE'], $F['ATTRIBUTE'], $F['PRODUCT_TYPE']);
$R['ArticleAssignments'] = [];
$R['ArticleAttributes'] = [];
$R['ArticleVariantLabels'] = [];
$R['ArticleSetDraftItems'] = [];
$articleTitleOrder = new \Collator('de');
$viewArticles = $D['ARTICLE']['D'] ?? [];
if (($R['ACTION'] ?? null) === 'new') $viewArticles[$D['_ID']] ??= [];
foreach ($viewArticles as $id => $article) {
	$R['ArticleSetDraftItems'][$id] = bin2hex(random_bytes(16));
	$parent = $D['ARTICLE']['D'][$article['ParentId'] ?? ''] ?? [];
	if ($parent) {
		foreach (explode('|', $articleValue($parent, 'VarianteGroup', 'VarianteGroup')) as $group) {
			$group = trim($group);
			if ($group === '') continue;
			$value = $articleVariantValue($article, $parent, $group);
			if ($value !== '') $R['ArticleVariantLabels'][$id][] = $value;
		}
	}
	$assignments = $articleGroup(array_replace($parent, $article), $D['PRODUCT_TYPE']['D'] ?? []);
	$R['ArticleAssignments'][$id] = $assignments;
	$pool = $D['ATTRIBUTE']['D'] ?? [];
	$attributes = array_intersect_key($pool, $assignments ?? []);
	foreach (array_unique([...array_keys($parent['ATTRIBUTE']['D'] ?? []), ...array_keys($article['ATTRIBUTE']['D'] ?? [])]) as $attributeId) {
		$attributes[$attributeId] = $pool[$attributeId] ?? ['_Missing' => true];
	}
	uksort($attributes, static function ($a, $b) use ($assignments, $attributes, $articleTitleOrder) {
		$first = $assignments[$a]['Sort'] ?? $attributes[$a]['Sort'] ?? null;
		$second = $assignments[$b]['Sort'] ?? $attributes[$b]['Sort'] ?? null;
		$roles = ['Core' => 0, 'Spec' => 1];
		return ($roles[$attributes[$a]['Role'] ?? ''] ?? 2) <=> ($roles[$attributes[$b]['Role'] ?? ''] ?? 2)
			?: ($first === null) <=> ($second === null)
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
