<?php

use DVDoug\BoxPacker\Box;
use DVDoug\BoxPacker\Item;
use DVDoug\BoxPacker\ItemList;
use DVDoug\BoxPacker\Rotation;
use DVDoug\BoxPacker\VolumePacker;

if (!class_exists(VolumePacker::class)) require __DIR__ . '/../vendor/autoload.php';

return static function (array $articles, array $basket, array $shipping): array {
	$result = ['Methods' => [], 'Error' => 'checkout_shipping_unavailable'];
	if (!$basket) return $result;
	$items = [];
	$totalWeight = 0.0;
	foreach ($basket as $id => $entry) {
		$article = $articles[$id] ?? [];
		$effective = array_replace_recursive($articles[$article['ParentId'] ?? ''] ?? [], $article);
		$package = [];
		foreach (['Dimensions', 'Weights'] as $attribute) {
			if (isset($effective['ATTRIBUTE']['D'][$attribute]['Active']) && !$effective['ATTRIBUTE']['D'][$attribute]['Active']) return $result;
			foreach ($effective['ATTRIBUTE']['D'][$attribute]['ITEM']['D'] ?? [] as $item) {
				$properties = $item['PROPERTY']['D'] ?? [];
				if (($properties['Type']['Value'] ?? '') === 'Package') {
					$package[$attribute] = $properties;
					break;
				}
			}
		}
		$dimension = $package['Dimensions'] ?? [];
		$weight = $package['Weights'] ?? [];
		$lengthFactor = ['mm' => 1, 'cm' => 10, 'dm' => 100, 'm' => 1000][$dimension['Unit']['Value'] ?? ''] ?? null;
		$weightFactor = ['g' => 1, 'kg' => 1000][$weight['Unit']['Value'] ?? ''] ?? null;
		$quantity = $entry['Stock'] ?? '';
		if ($lengthFactor === null || $weightFactor === null || !is_numeric($quantity)
			|| !is_finite((float)$quantity) || (float)$quantity <= 0 || (float)$quantity >= PHP_INT_MAX
			|| floor((float)$quantity) !== (float)$quantity) return $result;
		$values = [];
		foreach (['length' => $dimension['Lenght']['Value'] ?? '', 'width' => $dimension['Width']['Value'] ?? '',
			'height' => $dimension['Height']['Value'] ?? '', 'weight' => $weight['Weight']['Value'] ?? ''] as $key => $value) {
			$factor = $key === 'weight' ? $weightFactor : $lengthFactor;
			if (!is_numeric($value) || !is_finite((float)$value) || (float)$value <= 0
				|| (float)$value * $factor >= PHP_INT_MAX) return $result;
			// BoxPacker uses integer mm/g: round article values upwards, never understate size or weight.
			$values[$key] = (int)ceil((float)$value * $factor);
		}
		if ((float)$values['length'] * $values['width'] * $values['height'] >= PHP_INT_MAX) return $result;
		$items[] = ['id' => (string)$id, 'values' => $values, 'quantity' => (int)$quantity];
		$totalWeight += $values['weight'] * (float)$quantity;
	}
	foreach ($shipping as $id => $method) {
		if (empty($method['Active']) || (isset($method['ATTRIBUTE']['D']['ShippingMethode']['Active']) && !$method['ATTRIBUTE']['D']['ShippingMethode']['Active'])) continue;
		foreach ($method['ATTRIBUTE']['D']['ShippingMethode']['ITEM']['D'] ?? [] as $itemId => $methodItem) {
			$properties = $methodItem['PROPERTY']['D'] ?? [];
			$limits = [];
			foreach (['MaxLength', 'MaxWidth', 'MaxHeight', 'MaxWeight'] as $key) {
				$value = $properties[$key]['Value'] ?? '';
				if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < 1 || (float)$value >= PHP_INT_MAX) continue 2;
				$limits[$key] = (int)floor((float)$value);
			}
			if ($totalWeight > $limits['MaxWeight']
				|| (float)$limits['MaxLength'] * $limits['MaxWidth'] * $limits['MaxHeight'] >= PHP_INT_MAX) continue;
			$girth = $properties['MaxGirth']['Value'] ?? '';
			if ($girth !== '' && (!is_numeric($girth) || !is_finite((float)$girth) || (float)$girth <= 0)) continue;
			$key = json_encode([(string)$id, (string)$itemId], JSON_THROW_ON_ERROR);
			$box = new class($key, $limits) implements Box {
				public function __construct(private string $reference, private array $limits) {}
				public function getReference(): string { return $this->reference; }
				public function getOuterWidth(): int { return $this->limits['MaxWidth']; }
				public function getOuterLength(): int { return $this->limits['MaxLength']; }
				public function getOuterDepth(): int { return $this->limits['MaxHeight']; }
				public function getInnerWidth(): int { return $this->getOuterWidth(); }
				public function getInnerLength(): int { return $this->getOuterLength(); }
				public function getInnerDepth(): int { return $this->getOuterDepth(); }
				public function getEmptyWeight(): int { return 0; }
				public function getMaxWeight(): int { return $this->limits['MaxWeight']; }
			};
			$list = new ItemList();
			foreach ($items as $item) {
				$packItem = new class($item['id'], $item['values']) implements Item {
					public function __construct(private string $id, private array $values) {}
					public function getDescription(): string { return $this->id; }
					public function getWidth(): int { return $this->values['width']; }
					public function getLength(): int { return $this->values['length']; }
					public function getDepth(): int { return $this->values['height']; }
					public function getWeight(): int { return $this->values['weight']; }
					public function getAllowedRotation(): Rotation { return Rotation::BestFit; }
				};
				$list->insert($packItem, $item['quantity']);
			}
			$packed = (new VolumePacker($box, $list))->pack();
			if (count($packed->items) !== count($list)) continue;
			$used = [$packed->getUsedLength(), $packed->getUsedWidth(), $packed->getUsedDepth()];
			rsort($used, SORT_NUMERIC);
			if ($girth !== '' && $used[0] + 2 * ($used[1] + $used[2]) > (float)$girth) continue;
			$price = $properties['BasisPrice']['Value'] ?? '';
			if (!is_numeric($price) || !is_finite((float)$price) || (float)$price < 0) {
				$result['Error'] = 'checkout_shipping_price_error';
				continue;
			}
			$name = $properties['Name']['LANGUAGE']['D']['DE']['Value'] ?? '';
			$result['Methods'][$key] = ['Id' => (string)$id, 'ItemId' => (string)$itemId,
				'Title' => ($method['LANGUAGE']['D']['DE']['Title'] ?? $id) . ($name !== '' ? ' – ' . $name : ''),
				'Description' => $method['LANGUAGE']['D']['DE']['Description'] ?? '', 'Price' => round((float)$price, 2)];
		}
	}
	if ($result['Methods'] && $result['Error'] === 'checkout_shipping_unavailable') $result['Error'] = '';
	return $result;
};
