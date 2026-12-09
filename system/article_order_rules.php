<?php

return static function (array $article, array $parent = [], bool $hasVariants = false, ?float $quantity = null): array {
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
		$stockQuantity = $property['Stock']['Value'] ?? null;
		if (is_numeric($stockQuantity) && is_finite((float)$stockQuantity)) $stock += (float)$stockQuantity;
		if (($property['AllowBackorder']['Value'] ?? '') == '1') $backorder = true;
	}
	if (!$backorder) $max = $max === null ? $stock : min($max, $stock);
	$prices = require __DIR__ . '/article_prices.php';
	$price = $parent ? $prices($parent, [$article], $quantity ?? $min) : $prices($article, [], $quantity ?? $min);
	$schedule = require __DIR__ . '/article_price_schedule.php';
	$priceSchedule = $schedule($article, $parent);
	return [
		'available' => $internal && $price !== null && !$hasVariants && ($article['Active'] ?? 1)
			&& ($max === null || $max >= $min),
		'min' => $min,
		'max' => $max,
		'step' => $step,
		'price' => $price,
		'unit' => $priceSchedule['unit'],
		'unitConflict' => $priceSchedule['unitConflict'],
	];
};
