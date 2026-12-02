<?php
namespace fremeo\shop\tests;

use PHPUnit\Framework\TestCase;

class LanguageTest extends TestCase {
	public function testEnglishMatchesGermanKeysAndIcuArguments(): void {
		$german = require __DIR__ . '/../system/template/language/de.php';
		$english = require __DIR__ . '/../system/template/language/en.php';
		$this->assertEqualsCanonicalizing(array_keys($german), array_keys($english));
		foreach ($german as $group => $entries) {
			$this->assertEqualsCanonicalizing(array_keys($entries), array_keys($english[$group]), $group);
			foreach ($entries as $key => $text) {
				preg_match_all('/\{[^{}]+\}/u', $text, $germanArguments);
				preg_match_all('/\{[^{}]+\}/u', $english[$group][$key], $englishArguments);
				$this->assertEqualsCanonicalizing($germanArguments[0], $englishArguments[0], $key);
				$this->assertNotFalse(\MessageFormatter::create('en', $english[$group][$key]), $key);
			}
		}
	}
}
