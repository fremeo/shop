<?php
require __DIR__ . '/../bootstrap.php';
$C = new \fremeo\core\Container();
$db = new \phploader\CData(['DB' => ['FILENAME' => $argv[1], 'FILENAME_C' => $argv[1] . '.cache']]);
$db->registerPattern(require __DIR__ . '/../../../core/system/default/default.global.pattern.php');
$db->registerPattern(require __DIR__ . '/../../system/default/default.pattern.php');
$C->set('CData', $db, 'fremeo/shop');
$_SERVER['REQUEST_METHOD'] = $argv[3] ?? 'POST';
$request = json_decode(base64_decode($argv[2]), true, 512, JSON_THROW_ON_ERROR);
$D = $request['D'];
$role = $argv[4] ?? 'user';
if ($role !== 'guest') $D['SESSION']['UserId'] = 'admin';
$C->set('CData', new class($role) {
	public function __construct(private string $role) {}
	public function get_object(&$data, &$filter): void {
		if ($this->role === 'denied') {
			$data = [];
			return;
		}
		$data = ['USER' => ['D' => ['account' => ['GROUP' => ['D' => ['group' => []]]]]],
			'USER_GROUP' => ['D' => ['group' => ['PAGE' => ['D' => ['admin__attribute.list' => ['Active' => 1]]]]]]];
	}
}, 'fremeo/core');
$R = $request['R'] + ['ACTION' => 'save', 'Page' => 'admin__attribute.list'];
$F = [];
include __DIR__ . '/../../../core/system/index.php';
include __DIR__ . '/../../system/admin__attribute.list.php';
