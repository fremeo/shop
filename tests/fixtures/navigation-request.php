<?php
require __DIR__ . '/../bootstrap.php';
$C = new \fremeo\core\Container();
$db = new \phploader\CData(['DB' => ['FILENAME' => $argv[1], 'FILENAME_C' => $argv[2]]]);
$db->registerPattern(require __DIR__ . '/../../../core/system/default/default.global.pattern.php');
$db->registerPattern(require __DIR__ . '/../../system/default/default.pattern.php');
$C->set('CData', $db, 'fremeo/shop');
$C->set('Link', new \fremeo\core\Link($db), 'fremeo/shop');
$D = json_decode(base64_decode($argv[3]), true, 512, JSON_THROW_ON_ERROR);
$F = [];
$R = ['ACTION' => 'save'];
include __DIR__ . '/../../system/admin__navigation.php';
if (http_response_code() === 422) {
	echo $R['NavigationError'];
	exit;
}
echo 'Request continued after redirect.';
