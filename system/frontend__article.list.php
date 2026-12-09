<?php
#Vater auslesen

$F = array_merge_recursive($F,($D['R']['F']??[]));

$R['ArticleSearch'] = is_string($R['ArticleSearch'] ?? null) ? trim($R['ArticleSearch']) : '';
if ($R['ArticleSearch'] !== '') {
	$searchFilter = [];
	$searchFilter['ARTICLE']['W'][0]['Active'] = 1;
	$searchFilter['ARTICLE']['ATTRIBUTE']['W'][0]['ID'] = 'Title';
	$searchFilter['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['W'][0]['ID'] = 'Title';
	$searchFilter['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE']['W'][0]['ID'] = 'DE';
	$searchData = [];
	$C['fremeo/shop']['CData']->get_object($searchData, $searchFilter);
	require __DIR__ . '/article_helpers.php';
	$searchIds = [];
	foreach ($searchData['ARTICLE']['D'] ?? [] as $id => $article) {
		$title = $articleValue($article, 'Title', 'Title', true, false);
		if (mb_stripos($title, $R['ArticleSearch']) !== false) {
			$searchIds[] = (string)(($article['ParentId'] ?? '') ?: $id);
		}
	}
	if (!empty($F['ARTICLE']['W'])) {
		$filteredArticles = [];
		$C['fremeo/shop']['CData']->get_object($filteredArticles, $F);
		$searchIds = array_intersect($searchIds, array_keys($filteredArticles['ARTICLE']['D'] ?? []));
	}
	$F['ARTICLE']['W'] = [['ID' => ['IN' => array_values(array_unique($searchIds))]]];
}

$F['ARTICLE']['ATTRIBUTE']['LANGUAGE'] = [];
$F['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
$F['ARTICLE']['STOCK'] = [];
$F['ARTICLE']['CUSTOMERGROUP'] = [];
$F['ARTICLE']['W'][0]['ParentId']['='] = ''; #Filtere nach Parend und einzeln Artikel, keine Kinder
$F['ARTICLE']['W'][0]['Active'] = '1';

$F['ARTICLE']['L']['STEP'] = $D['_ARTICLE']['STEP'] = $_SESSION['D']['_ARTICLE']['STEP'] = $D['_STEP']??$_SESSION['D']['_ARTICLE']['STEP']??100;

$C['fremeo/shop']['CData']->get_object($D,$F);

$D['ARTICLE']['_PARENT_COUNT'] = count((array)($D['ARTICLE']['D']??[]));#$D['ARTICLE']['COUNT'];
#$D['ARTICLE']['_PARENT_COUNT'] = $D['ARTICLE']['COUNT'];



#Kinder auslesen
if($D['ARTICLE']['D']??null) {
	$F2 = [];
	$F2['ARTICLE']['ATTRIBUTE']['LANGUAGE'] = [];
	$F2['ARTICLE']['ATTRIBUTE']['ITEM']['PROPERTY']['LANGUAGE'] = [];
	$F2['ARTICLE']['STOCK'] = [];
	$F2['ARTICLE']['CUSTOMERGROUP'] = [];
	$F2['ARTICLE']['W'][0]['ParentId'] = array_keys((array)$D['ARTICLE']['D']);
	$C['fremeo/shop']['CData']->get_object($D,$F2);
}
$R['ArticlePrices'] = [];
require __DIR__ . '/article_helpers.php';
unset($F['ARTICLE']);
$F['PRODUCT_TYPE']['ATTRIBUTE']['PROPERTY'] = [];
$F['LINK'] = [];
$C['fremeo/shop']['CData']->get_object($D, $F);
unset($F['PRODUCT_TYPE'], $F['LINK']);
$R['ArticleListImages'] = [];
$R['ArticleListUrls'] = [];
$articlePrices = require __DIR__ . '/article_prices.php';
foreach ($D['ARTICLE']['ParentId']['D']['']['ARTICLE']['D'] ?? [] as $id => $article) {
	$variants = $D['ARTICLE']['ParentId']['D'][$id]['ARTICLE']['D'] ?? [];
	$R['ArticleListImages'][$id] = $articleImages($article, [], $D['PRODUCT_TYPE']['D'] ?? []);
	$R['ArticleListUrls'][$id] = $articleUrl($article, (string)$id, $D['LINK']['D'] ?? []);
	foreach ($variants as $variantId => $variant) {
		$R['ArticleListImages'][$variantId] = $articleImages($variant, $article, $D['PRODUCT_TYPE']['D'] ?? []);
		$R['ArticleListUrls'][$variantId] = $articleUrl($variant, (string)$variantId, $D['LINK']['D'] ?? []);
	}
	$price = $articlePrices($article, $variants);
	if ($price !== null) $R['ArticlePrices'][$id] = $price;
}
