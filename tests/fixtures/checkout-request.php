<?php
require __DIR__ . '/../bootstrap.php';
$input = json_decode(base64_decode($argv[2]), true, 512, JSON_THROW_ON_ERROR);
$C = new \fremeo\core\Container();
$db = new \phploader\CData(['DB' => ['FILENAME' => $argv[1], 'FILENAME_C' => $argv[1] . '.cache']]);
$db->registerPattern(require __DIR__ . '/../../../core/system/default/default.global.pattern.php');
$db->registerPattern(require __DIR__ . '/../../system/default/default.pattern.php');
$C->set('CData', $db, 'fremeo/shop');
$core = new \phploader\CData(['DB' => ['FILENAME' => dirname($argv[1]) . '/core.db', 'FILENAME_C' => dirname($argv[1]) . '/core-cache']]);
$core->registerPattern(require __DIR__ . '/../../../core/system/default/default.global.pattern.php');
$core->registerPattern(require __DIR__ . '/../../../core/system/default/default.pattern.php');
$C->set('CData', $core, 'fremeo/core');
$_SESSION = $input['SESSION'];
$_SERVER['REQUEST_METHOD'] = 'POST';
$R = $input['R'];
$D = $input['D'];
$D['R'] = &$R;
$F = [];
register_shutdown_function(static function () use (&$R): void {
	unset($R['Password']);
	echo json_encode(['SESSION' => $_SESSION, 'R' => $R, 'Status' => http_response_code()], JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
});
if (($input['Page'] ?? '') === 'index__login') {
	include __DIR__ . '/../../../core/system/index__login.php';
	exit;
}
include __DIR__ . '/../../system/frontend__frontend.php';
include __DIR__ . '/../../system/frontend__checkout_thankyou.php';
