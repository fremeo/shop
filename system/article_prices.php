<?php
return static function (array $article, array $variants = [], float $quantity = 1): ?array {
	$schedule = require __DIR__ . '/article_price_schedule.php';
	$lowest = null;
	$highest = null;
	$result = null;
	foreach ($variants ?: [$article] as $variant) {
		$data = $variants ? $schedule($variant, $article) : $schedule($variant);
		if ($data['unitConflict']) continue;
		$prices = [];
		foreach ($data['entries'] as $entry) {
			if ($entry['minimum'] > $quantity) continue;
			$type = $entry['type'];
			if (!isset($prices[$type]) || $entry['amount'] < $prices[$type]) $prices[$type] = $entry['amount'];
		}
		$sale = isset($prices['sale']) && (!isset($prices['regular']) || $prices['sale'] <= $prices['regular']);
		$current = $sale ? $prices['sale'] : ($prices['regular'] ?? null);
		if ($current === null) continue;
		if ($lowest === null || $current < $lowest) {
			$lowest = $current;
			$result = [
				'current' => number_format($current, 2, ',', '.'),
				'regular' => $sale && isset($prices['regular']) ? number_format($prices['regular'], 2, ',', '.') : null,
				'rrp' => $data['rrp'] !== null ? number_format($data['rrp'], 2, ',', '.') : null,
				'sale' => $sale,
			];
		}
		if ($highest === null || $current > $highest) $highest = $current;
	}
	if ($result !== null) $result['from'] = $highest > $lowest;
	return $result;
};
