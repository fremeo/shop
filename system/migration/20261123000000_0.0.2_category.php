<?php

return new class($D) {
	private $C;

	function __construct($D) {
		$this->C = $D['C'];
	}

	function up() {
		$F['CATEGORY']['W'][0]['ID'] = ['main'];
		$this->C['fremeo/shop']['CData']->get_object($existing, $F);
		if (isset($existing['CATEGORY']['D']['main'])) return;

		$D['CATEGORY']['D']['main'] = [
			'Active' => 1,
			'LANGUAGE' => ['D' => ['DE' => ['Title' => 'Main']]],
		];
		$this->C['fremeo/shop']['CData']->set_object($D);
	}

	function down() {
		$D['CATEGORY']['D']['main'] = '__DELETE__';
		$this->C['fremeo/shop']['CData']->set_object($D);
	}
};
