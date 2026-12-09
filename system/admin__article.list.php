<?php

if (($D['ACTION'] ?? null) === 'save') {
	$C['fremeo/shop']['CData']->set_object($D);
}

$F['ARTICLE']['ATTRIBUTE']['LANGUAGE'] = [];
$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
$F['ARTICLE']['STOCK'] = [];
$F['ARTICLE']['CUSTOMERGROUP'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['ARTICLE']);

require __DIR__ . '/article_helpers.php';
$R['ArticleListImages'] = [];
foreach ($D['ARTICLE']['ParentId']['D']['']['ARTICLE']['D'] ?? [] as $id => $article) {
	$images = $articleImages($article, [], []);
	if ($images) $R['ArticleListImages'][$id] = $images[0];
}
