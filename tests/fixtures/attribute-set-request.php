<?php
require __DIR__ . '/../bootstrap.php';
$C = new \fremeo\core\Container();
$db = new \phploader\CData(['DB' => ['FILENAME' => $argv[1], 'FILENAME_C' => $argv[2]]]);
$db->registerPattern(require __DIR__ . '/../../../core/system/default/default.global.pattern.php');
$db->registerPattern(require __DIR__ . '/../../system/default/default.pattern.php');
$C->set('CData', $db, 'fremeo/shop');
$D = json_decode(base64_decode($argv[3]), true, 512, JSON_THROW_ON_ERROR);
$F = [];
include __DIR__ . '/../../system/admin__attribute_set.list.php';
if (http_response_code() === 422) {
	echo $D['R']['AttributeStructureError'];
	exit;
}
echo 'Request continued after redirect.';
