<?php

return new class($D) {
	private $db;

	function __construct($D) {
		$this->db = $D['C']['fremeo/shop']['CData'];
	}

	private function migrate(string $source, string $target, string $oldReference, string $newReference): void {
		$pattern = [];
		$this->db->get_Pattern($pattern);
		$legacy = [
			'CATEGORY' => $pattern['PATTERN']['PRODUCT_TYPE'],
			'ARTICLE' => ['CategoryId' => ['Type' => 'id']],
		];
		$this->db->registerPattern($legacy);
		try {
			$filter[$source]['LANGUAGE'] = [];
			$filter[$source]['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
			$filter[$target]['LANGUAGE'] = [];
			$filter[$target]['ATTRIBUTE']['PROPERTY']['LANGUAGE'] = [];
			$filter['ARTICLE'] = [];
			$data = [];
			$this->db->get_object($data, $filter);
			$records = $data[$source]['D'] ?? [];
			if ($data[$target]['D'] ?? []) {
				throw new \RuntimeException("Migration abgebrochen: $target enthaelt bereits Daten.");
			}
			$update = [];
			$update[$target]['D'] = $records;
			foreach ($data['ARTICLE']['D'] ?? [] as $id => $article) {
				if (!array_key_exists($oldReference, $article)) continue;
				if (array_key_exists($newReference, $article)) {
					throw new \RuntimeException("Migration abgebrochen: Artikel $id besitzt bereits $newReference.");
				}
				$update['ARTICLE']['D'][$id][$newReference] = $article[$oldReference];
			}
			$this->db->set_object($update);
			$check = [];
			$this->db->get_object($check, $filter);
			if (($check[$target]['D'] ?? []) != $records) {
				throw new \RuntimeException("Migration abgebrochen: $target wurde nicht vollstaendig gespeichert.");
			}
			foreach ($data['ARTICLE']['D'] ?? [] as $id => $article) {
				if (array_key_exists($oldReference, $article)
					&& ($check['ARTICLE']['D'][$id][$newReference] ?? null) !== $article[$oldReference]) {
					throw new \RuntimeException("Migration abgebrochen: Artikelreferenz $id wurde nicht gespeichert.");
				}
			}
			$remove = [];
			foreach ($records as $id => $_) $remove[$source]['D'][$id] = '__DELETE__';
			foreach ($data['ARTICLE']['D'] ?? [] as $id => $article) {
				if (array_key_exists($oldReference, $article)) $remove['ARTICLE']['D'][$id][$oldReference] = '';
			}
			if ($remove) $this->db->set_object($remove);
			$check = [];
			$this->db->get_object($check, $filter);
			if ($check[$source]['D'] ?? []) {
				throw new \RuntimeException("Migration unvollstaendig: $source enthaelt weiterhin Daten.");
			}
			foreach ($data['ARTICLE']['D'] ?? [] as $id => $article) {
				if (array_key_exists($oldReference, $article)
					&& array_key_exists($oldReference, $check['ARTICLE']['D'][$id] ?? [])) {
					throw new \RuntimeException("Migration unvollstaendig: Artikel $id besitzt weiterhin $oldReference.");
				}
			}
		} finally {
			$this->db->set_Pattern($pattern);
		}
	}

	function up(): void {
		$this->migrate('CATEGORY', 'PRODUCT_TYPE', 'CategoryId', 'ProductTypeId');
	}

	function down(): void {
		$this->migrate('PRODUCT_TYPE', 'CATEGORY', 'ProductTypeId', 'CategoryId');
	}
};
