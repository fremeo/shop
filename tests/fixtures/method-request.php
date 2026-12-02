<?php
require __DIR__ . '/../bootstrap.php';
$C = new \fremeo\core\Container();
$db = new \phploader\CData(['DB' => ['FILENAME' => $argv[1], 'FILENAME_C' => $argv[1] . '.cache']]);
$db->registerPattern(require __DIR__ . '/../../../core/system/default/default.global.pattern.php');
$db->registerPattern(require __DIR__ . '/../../system/default/default.pattern.php');
$C->set('CData', $db, 'fremeo/shop');
$D = json_decode(base64_decode($argv[2]), true, 512, JSON_THROW_ON_ERROR);
$D['SESSION']['UserId'] = 'admin';
$page = $argv[4] ?? 'admin__shipping.list';
$C->set('CData', new class($argv[3] ?? 'allowed', $page) {
	public function __construct(private string $role, private string $page) {}
	public function get_object(&$data, &$filter): void {
		$data = $this->role === 'denied' ? [] : [
			'USER' => ['D' => ['admin' => ['GROUP' => ['D' => ['admins' => []]]]]],
			'USER_GROUP' => ['D' => ['admins' => ['PAGE' => ['D' => [$this->page => ['Active' => 1]]]]]],
		];
	}
}, 'fremeo/core');
$R = ['ACTION' => 'save', 'Page' => $page];
if (isset($argv[5])) $R = array_replace($R, json_decode(base64_decode($argv[5]), true, 512, JSON_THROW_ON_ERROR));
$_SERVER['REQUEST_METHOD'] = 'POST';
$F = [];
include __DIR__ . '/../../../core/system/index.php';
include __DIR__ . '/../../system/' . $page . '.php';
