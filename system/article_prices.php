<?php
return static function (array $article, array $variants = []): ?array {
	$parentItems = $article['ATTRIBUTE']['D']['Price']['ITEM']['D'] ?? [];
	$lowest = null;
	$highest = null;
	$result = null;
	foreach ($variants ?: [$article] as $variant) {
		$items = $variants
			? array_replace_recursive($parentItems, $variant['ATTRIBUTE']['D']['Price']['ITEM']['D'] ?? [])
			: $parentItems;
		$prices = [];
		foreach ($items as $item) {
			$property = $item['PROPERTY']['D'] ?? [];
			$type = $property['Type']['Value'] ?? '';
			$amount = $property['Amount']['Value'] ?? '';
			$currency = strtolower($property['Currency']['Value'] ?? 'eur');
			$group = $property['CustomerGroupId']['Value'] ?? '';
			$quantity = $property['MinQuantity']['Value'] ?? '';
			if (!in_array($type, ['regular', 'sale', 'rrp'], true) || isset($prices[$type])
				|| $group !== '' || ($currency !== '' && $currency !== 'eur')
				|| ($quantity !== '' && (!is_numeric($quantity) || (float)$quantity > 1))
				|| !is_numeric($amount)) continue;
			$prices[$type] = (float)$amount;
		}
		$current = $prices['sale'] ?? $prices['regular'] ?? null;
		if ($current === null) continue;
		if ($lowest === null || $current < $lowest) {
			$lowest = $current;
			$result = [
				'current' => number_format($current, 2, ',', '.'),
				'regular' => isset($prices['sale'], $prices['regular']) ? number_format($prices['regular'], 2, ',', '.') : null,
				'rrp' => isset($prices['rrp']) ? number_format($prices['rrp'], 2, ',', '.') : null,
				'sale' => isset($prices['sale']),
			];
		}
		if ($highest === null || $current > $highest) $highest = $current;
	}
	if ($result !== null) $result['from'] = $highest > $lowest;
	return $result;
};
