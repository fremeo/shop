<?php

return new class($D) {
	private $C;

	function __construct($D) {
		$this->C = $D['C'];
	}

	function up() {
		$pattern = [];
		$this->C['fremeo/shop']['CData']->get_Pattern($pattern);
		$this->C['fremeo/shop']['CData']->registerPattern(['CATEGORY' => $pattern['PATTERN']['PRODUCT_TYPE']]);
		$F['CATEGORY']['W'][0]['ID'] = ['main'];
		$this->C['fremeo/shop']['CData']->get_object($existing, $F);
		if (isset($existing['CATEGORY']['D']['main'])) {
			$this->C['fremeo/shop']['CData']->set_Pattern($pattern);
			return;
		}

		$D['CATEGORY']['D']['main'] = [
			'Active' => 1,
			'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Main']]],
		];
		$this->C['fremeo/shop']['CData']->set_object($D);
		$this->C['fremeo/shop']['CData']->set_Pattern($pattern);
	}

	function down() {
		$pattern = [];
		$this->C['fremeo/shop']['CData']->get_Pattern($pattern);
		$this->C['fremeo/shop']['CData']->registerPattern(['CATEGORY' => $pattern['PATTERN']['PRODUCT_TYPE']]);
		$D['CATEGORY']['D']['main'] = '__DELETE__';
		$this->C['fremeo/shop']['CData']->set_object($D);
		$this->C['fremeo/shop']['CData']->set_Pattern($pattern);
	}
};
