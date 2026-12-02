<?php

return static function (array $article, array $parent = [], bool $hasVariants = false): array {
	$effective = array_replace_recursive($parent, $article);
	$properties = [];
	foreach ($effective['ATTRIBUTE']['D']['OrderRules']['ITEM']['D'] ?? [] as $item) {
		$properties = $item['PROPERTY']['D'] ?? [];
		break;
	}
	$step = $properties['Increment']['Value'] ?? 1;
	$min = $properties['MinQuantity']['Value'] ?? $step;
	$max = $properties['MaxQuantity']['Value'] ?? null;
	$validRules = is_numeric($step) && is_finite((float)$step) && (float)$step > 0
		&& is_numeric($min) && is_finite((float)$min) && (float)$min >= 0
		&& ($max === null || $max === '' || (is_numeric($max) && is_finite((float)$max) && (float)$max >= 0));
	if (!$validRules) return ['available' => false];
	$step = (float)$step;
	$min = max($step, ceil((float)$min / $step - 1e-10) * $step);
	$max = $max === null || $max === '' ? null : (float)$max;
	$stock = 0.0;
	$internal = false;
	$backorder = false;
	foreach ($effective['ATTRIBUTE']['D']['Inventory']['ITEM']['D'] ?? [] as $item) {
		$property = $item['PROPERTY']['D'] ?? [];
		if (($property['Type']['Value'] ?? '') !== 'internal') continue;
		$internal = true;
		$quantity = $property['Stock']['Value'] ?? null;
		if (is_numeric($quantity) && is_finite((float)$quantity)) $stock += (float)$quantity;
		if (($property['AllowBackorder']['Value'] ?? '') == '1') $backorder = true;
	}
	if (!$backorder) $max = $max === null ? $stock : min($max, $stock);
	$prices = require __DIR__ . '/article_prices.php';
	$price = $parent ? $prices($parent, [$article]) : $prices($article);
	return [
		'available' => $internal && $price !== null && !$hasVariants && ($article['Active'] ?? 1)
			&& ($max === null || $max >= $min),
		'min' => $min,
		'max' => $max,
		'step' => $step,
		'price' => $price,
	];
};
