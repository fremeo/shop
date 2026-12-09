<?php

return new class($D) {
	private $db;
	private string $journal = 'migration.article_link.20261203224142';

	function __construct($D) {
		$this->db = $D['C']['fremeo/shop']['CData'];
	}

	function up() {
		$F['ARTICLE']['ATTRIBUTE']['LANGUAGE'] = [];
		$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
		$F['LINK'] = [];
		$F['SETTING']['W'][0]['ID'] = [$this->journal];
		$data = [];
		$this->db->get_object($data, $F);
		if (isset($data['SETTING']['D'][$this->journal]['Value'])) {
			throw new \RuntimeException('Artikel-Link-Migration hat bereits ein Sicherungsprotokoll.');
		}
		$byArticle = [];
		foreach ($data['LINK']['D'] ?? [] as $linkId => $link) {
			parse_str($link['ToURL'] ?? '', $target);
			$id = $target['R']['ArticleId'] ?? $target['D']['_ID'] ?? '';
			if (($target['R']['Page'] ?? '') === 'frontend__article.details' && $id !== '') {
				$byArticle[$id][$linkId] = $link;
			}
		}
		$changes = [];
		foreach ($data['ARTICLE']['D'] ?? [] as $id => $article) {
			if ($id === '') continue;
			$existing = $article['ATTRIBUTE']['D']['Link']['ITEM']['D'] ?? [];
			foreach ($existing as $item) {
				if (($item['PROPERTY']['D']['LinkId']['Value'] ?? '') !== '') continue 2;
			}
			$legacy = $article['ATTRIBUTE']['D']['Url']['LANGUAGE']['D']['DE']['Value'] ?? '';
			foreach ($article['ATTRIBUTE']['D']['Url']['ITEM']['D'] ?? [] as $item) {
				$legacy = $item['PROPERTY']['D']['Url']['LANGUAGE']['D']['DE']['Value'] ?? $legacy;
				if ($legacy !== '') break;
			}
			$candidates = $byArticle[$id] ?? [];
			$matching = array_filter($candidates, static fn ($link) => $legacy !== '' && ($link['FromURL'] ?? '') === $legacy);
			if (count($matching) === 1) $linkId = (string)array_key_first($matching);
			elseif ($legacy === '' && count($candidates) === 1) $linkId = (string)array_key_first($candidates);
			else {
				if ($legacy !== '' || $candidates) error_log("Artikel-Link-Migration: Keine eindeutige Zuordnung fuer Artikel $id.");
				continue;
			}
			$changes[$id] = $linkId;
		}
		$journal['SETTING']['D'][$this->journal]['Value'] = json_encode($changes, JSON_THROW_ON_ERROR);
		$this->db->set_object($journal);
		$update = [];
		foreach ($changes as $id => $linkId) {
			$update['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value'] = $linkId;
		}
		if ($update) $this->db->set_object($update);
	}

	function down() {
		$F['SETTING']['W'][0]['ID'] = [$this->journal];
		$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY'] = [];
		$data = [];
		$this->db->get_object($data, $F);
		$journal = $data['SETTING']['D'][$this->journal]['Value'] ?? null;
		if ($journal === null) throw new \RuntimeException('Sicherungsprotokoll der Artikel-Link-Migration fehlt.');
		$changes = json_decode($journal, true, 512, JSON_THROW_ON_ERROR);
		$update = [];
		foreach ($changes as $id => $linkId) {
			if (($data['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId']['Value'] ?? null) === $linkId) {
				$update['ARTICLE']['D'][$id]['ATTRIBUTE']['D']['Link']['ITEM']['D'][0]['PROPERTY']['D']['LinkId'] = '__DELETE__';
			}
		}
		$update['SETTING']['D'][$this->journal] = '__DELETE__';
		$this->db->set_object($update);
	}
};
