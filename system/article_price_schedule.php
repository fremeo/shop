<?php

return static function (array $article, array $parent = []): array {
	$items = array_replace_recursive(
		$parent['ATTRIBUTE']['D']['Price']['ITEM']['D'] ?? [],
		$article['ATTRIBUTE']['D']['Price']['ITEM']['D'] ?? []
	);
	$entries = [];
	$units = [];
	$rrp = null;
	foreach ($items as $item) {
		$properties = $item['PROPERTY']['D'] ?? [];
		$type = $properties['Type']['Value'] ?? '';
		$amount = $properties['Amount']['Value'] ?? '';
		$currency = strtolower($properties['Currency']['Value'] ?? 'eur');
		$group = $properties['CustomerGroupId']['Value'] ?? '';
		$minimum = $properties['MinQuantity']['Value'] ?? '';
		if (!in_array($type, ['regular', 'sale', 'rrp'], true) || $group !== ''
			|| ($currency !== '' && $currency !== 'eur') || !is_numeric($amount)
			|| !is_finite((float)$amount) || (float)$amount < 0
			|| ($minimum !== '' && (!is_numeric($minimum) || !is_finite((float)$minimum) || (float)$minimum < 0))) continue;
		$minimum = $minimum === '' ? 0.0 : (float)$minimum;
		if ($type === 'rrp') {
			if ($minimum <= 1 && $rrp === null) $rrp = (float)$amount;
			continue;
		}
		$unit = trim((string)($properties['Unit']['LANGUAGE']['D']['DE']['Value'] ?? ''));
		if ($unit === '') $unit = trim((string)($properties['Unit']['Value'] ?? ''));
		if ($unit === '') $unit = 'st';
		$units[$unit] = true;
		$entries[] = ['minimum' => $minimum, 'amount' => (float)$amount, 'type' => $type];
	}
	return ['entries' => $entries, 'unit' => array_key_first($units) ?? 'st',
		'unitConflict' => count($units) > 1, 'rrp' => $rrp];
};
