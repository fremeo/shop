<?php
namespace fremeo\shop\tests;

use PHPUnit\Framework\TestCase;

class ShippingMethodsTest extends TestCase {
	private function article(array $dimensions = [], array $weight = []): array {
		return ['Active' => 1, 'ATTRIBUTE' => ['D' => [
			'PackageDimensions' => ['ITEM' => ['D' => [0 => ['PROPERTY' => ['D' => array_replace([
				'Length' => ['Value' => 60], 'LengthUnit' => ['Value' => 'mm'], 'Width' => ['Value' => 40],
				'WidthUnit' => ['Value' => 'mm'], 'Height' => ['Value' => 30], 'HeightUnit' => ['Value' => 'mm'],
			], $dimensions)]]]]],
			'PackageWeight' => ['ITEM' => ['D' => [0 => ['PROPERTY' => ['D' => array_replace([
				'Value' => ['Value' => 100], 'Unit' => ['Value' => 'g'],
			], $weight)]]]]],
		]]];
	}

	private function shipping(array $limits = []): array {
		return ['ship' => ['Active' => 1, 'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Versand']]], 'ATTRIBUTE' => ['D' => [
			'ShippingMethode' => ['ITEM' => ['D' => [0 => ['PROPERTY' => ['D' => array_replace([
				'MaxLength' => ['Value' => 100], 'MaxWidth' => ['Value' => 100], 'MaxHeight' => ['Value' => 100],
				'MaxWeight' => ['Value' => 500], 'BasisPrice' => ['Value' => 6.99],
			], $limits)]]]]],
		]]]];
	}

	private function check(array $articles, float $quantity = 1, array $limits = []): array {
		$methods = require __DIR__ . '/../system/shipping_methods.php';
		return $methods($articles, ['item' => ['Stock' => $quantity]], $this->shipping($limits));
	}

	public function testBoundaryWeightDimensionsRotationAndGirth(): void {
		$articles = ['item' => $this->article()];
		$this->assertCount(1, $this->check($articles, 5)['Methods']);
		$this->assertSame([], $this->check($articles, 6)['Methods']);
		$this->assertCount(1, $this->check($articles, 1, [
			'MaxLength' => ['Value' => 30], 'MaxWidth' => ['Value' => 60], 'MaxHeight' => ['Value' => 40],
		])['Methods']);
		$this->assertSame([], $this->check($articles, 1, ['MaxLength' => ['Value' => 20], 'MaxWidth' => ['Value' => 20], 'MaxHeight' => ['Value' => 20]])['Methods']);
		$this->assertCount(1, $this->check($articles, 1, ['MaxGirth' => ['Value' => 200]])['Methods']);
		$this->assertSame([], $this->check($articles, 1, ['MaxGirth' => ['Value' => 199]])['Methods']);
		$this->assertSame([], $this->check($articles, 1, ['MaxGirth' => ['Value' => -17]])['Methods']);
	}

	public function testQuantitiesNeedToFitTogetherInOneBox(): void {
		$articles = ['item' => $this->article(['Length' => ['Value' => 60], 'Width' => ['Value' => 60], 'Height' => ['Value' => 60]])];
		$this->assertCount(1, $this->check($articles)['Methods']);
		// Two cubes cannot fit together even though their summed volume is below the box volume.
		$this->assertSame([], $this->check($articles, 2)['Methods']);
		$this->assertSame('checkout_shipping_unavailable', $this->check($articles, 0.5)['Error']);
	}

	public function testUnitsAndConservativeRounding(): void {
		$articles = ['item' => $this->article(['Length' => ['Value' => 6], 'LengthUnit' => ['Value' => 'cm'], 'Width' => ['Value' => 0.4], 'WidthUnit' => ['Value' => 'dm'], 'Height' => ['Value' => 30]],
			['Value' => ['Value' => 0.1], 'Unit' => ['Value' => 'kg']])];
		$this->assertCount(1, $this->check($articles, 5)['Methods']);
		$limits = ['MaxLength' => ['Value' => 60], 'MaxWidth' => ['Value' => 40], 'MaxHeight' => ['Value' => 30]];
		$this->assertCount(1, $this->check($articles, 1, $limits)['Methods']);
		$articles['item']['ATTRIBUTE']['D']['PackageDimensions']['ITEM']['D'][0]['PROPERTY']['D']['Width']['Value'] = 0.41;
		$this->assertSame([], $this->check($articles, 1, $limits)['Methods']);
		$articles['item'] = $this->article(['Length' => ['Value' => 100.01]]);
		$this->assertSame([], $this->check($articles)['Methods']);
		$articles['item'] = $this->article([], ['Value' => ['Value' => 500.01]]);
		$this->assertSame([], $this->check($articles)['Methods']);
	}

	public function testMissingInvalidAndProductOnlyMeasurementsAreUnavailable(): void {
		foreach ([
			['Active' => 1, 'ATTRIBUTE' => ['D' => ['ItemDimensions' => $this->article()['ATTRIBUTE']['D']['PackageDimensions'], 'ItemWeight' => $this->article()['ATTRIBUTE']['D']['PackageWeight']]]],
			$this->article(['LengthUnit' => ['Value' => '1']]),
			$this->article(['WidthUnit' => ['Value' => '']]),
			$this->article(['HeightUnit' => ['Value' => 'm']]),
			$this->article([], ['Unit' => ['Value' => '0']]),
			$this->article(['Width' => ['Value' => '']]),
			$this->article([], ['Value' => ['Value' => -1]]),
		] as $article) {
			$result = $this->check(['item' => $article]);
			$this->assertSame('checkout_shipping_unavailable', $result['Error']);
			$this->assertSame([], $result['Methods']);
		}
	}

	public function testVariantInheritanceAndAllOptionsCheckedSeparately(): void {
		$articles = ['parent' => $this->article(), 'item' => ['Active' => 1, 'ParentId' => 'parent']];
		$this->assertCount(1, $this->check($articles)['Methods']);
		$articles['item']['ATTRIBUTE']['D']['PackageWeight']['ITEM']['D'][0]['PROPERTY']['D']['Value']['Value'] = 501;
		$this->assertSame([], $this->check($articles)['Methods']);
		$methods = require __DIR__ . '/../system/shipping_methods.php';
		$shipping = $this->shipping();
		$shipping['ship']['ATTRIBUTE']['D']['ShippingMethode']['ITEM']['D'][1] = ['PROPERTY' => ['D' => [
			'MaxLength' => ['Value' => 10], 'MaxWidth' => ['Value' => 10], 'MaxHeight' => ['Value' => 10], 'MaxWeight' => ['Value' => 1000], 'BasisPrice' => ['Value' => 1],
		]]];
		$shipping['disabled'] = $shipping['ship'];
		$shipping['disabled']['Active'] = 0;
		$result = $methods(['item' => $this->article()], ['item' => ['Stock' => 2]], $shipping);
		$this->assertSame(['["ship","0"]'], array_keys($result['Methods']));
		$this->assertSame(6.99, $result['Methods']['["ship","0"]']['Price']);
	}
}
