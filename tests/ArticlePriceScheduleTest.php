<?php
namespace fremeo\shop\tests;

use PHPUnit\Framework\TestCase;

class ArticlePriceScheduleTest extends TestCase {
	public function testQuantityPricesUnitsAndInheritance(): void {
		$prices = require __DIR__ . '/../system/article_prices.php';
		$schedule = require __DIR__ . '/../system/article_price_schedule.php';
		$item = static fn ($type, $amount, $minimum, $unit = '') => ['PROPERTY' => ['D' => [
			'Type' => ['Value' => $type], 'Amount' => ['Value' => $amount],
			'MinQuantity' => ['Value' => $minimum], 'Unit' => ['Value' => $unit],
		]]];
		$parent['ATTRIBUTE']['D']['Price']['ITEM']['D'] = [
			'base' => $item('regular', '19.95', '1'),
			'tier' => $item('regular', '15', '10', 'st'),
			'sale' => $item('sale', '17', '1'),
		];
		$this->assertSame('17,00', $prices($parent, [], 1)['current']);
		$this->assertSame('17,00', $prices($parent, [], 9)['current']);
		$this->assertSame('15,00', $prices($parent, [], 10)['current']);
		$this->assertFalse($prices($parent, [], 10)['sale']);
		$this->assertNull($prices($parent, [], 0.5));
		$this->assertSame('st', $schedule($parent)['unit']);
		$variant['ATTRIBUTE']['D']['Price']['ITEM']['D']['tier']['PROPERTY']['D']['Amount']['Value'] = '12';
		$this->assertSame('12,00', $prices($parent, [$variant], 10)['current']);
		$this->assertSame('17,00', $prices($parent, [$variant], 9)['current']);
		$variant['ATTRIBUTE']['D']['Price']['ITEM']['D']['tier']['PROPERTY']['D']['Unit']['Value'] = 'm';
		$this->assertNull($prices($parent, [$variant], 10));
		$this->assertTrue($schedule($variant, $parent)['unitConflict']);
		$this->assertSame('15,00', $prices($parent, [$variant, $parent], 10)['current']);
	}
}
