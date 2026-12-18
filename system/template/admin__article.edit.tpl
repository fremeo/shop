{function name="article_value" path="" node=[] parentNode=[] definition=[] override=[] languages=[] inherited=false label=""}
	{$fieldType = $override.FieldType|default:$definition.FieldType|default:$definition.Type|default:'text'}
	{$type = $fieldType}
	{if $fieldType == 'selection'}{$type = 'select'}
	{elseif $fieldType == 'DateTime'}{$type = 'datetime'}
	{elseif in_array($fieldType, ['price','measurement'])}{$type = 'number'}{/if}
	{$valueLanguages = ['' => ['Active' => 1]]}
	{if $override.I18n|default:$definition.I18n|default:0}{$valueLanguages = $languages}{/if}
	{foreach $valueLanguages as $lang => $language}
		{if $language.Active|default:0}
			{$name = "{$path}[Value]"}
			{$value = $node.Value|default:''}
			{$parentValue = $parentNode.Value|default:''}
			{if $lang != ''}
				{$name = "{$path}[LANGUAGE][D][{$lang}][Value]"}
				{$value = $node.LANGUAGE.D[$lang].Value|default:''}
				{$parentValue = $parentNode.LANGUAGE.D[$lang].Value|default:''}
			{/if}
			<div class="flex-grow-1" style="flex-basis:12rem;min-width:0"{if $lang != ''} data-article-language="{$lang|escape}"{if $lang != 'DE'} hidden{/if}{/if}>
				{if $label != '' || $lang != ''}<small class="d-block text-body-secondary text-break">{$label|escape} {$lang|escape}{if $override.Required|default:$definition.Required|default:0} *{/if}</small>{/if}
				{if ($parentNode && $value === '' && in_array($type, ['multiselect', 'datetime', 'fileinput'])) || ($inherited && $type == 'fileinput')}
					<span class="d-block text-break" style="white-space:pre-wrap">{$parentValue|escape}</span>
				{else}
					{$options = []}
					{if in_array($type, ['select', 'radio', 'multiselect'])}
						{$options = $D.R.ArticleEnumOptions->resolve($definition, $override, $lang)}
						{foreach $options as $key => $option}{$options[$key] = $option|escape}{/foreach}
					{/if}
					{if $type == 'image'}
						{if $inherited}{$value = $parentValue}{/if}
						{$images = []}
						{$imageField = $D.R.ArticleEnumOptions->imageField($name, $value, $override.EnumState|default:'')}
						{$ids = $imageField.ids}
						{foreach $ids as $id}
							{$images[$id] = ['FileId' => $id]}
						{/foreach}
						<div data-article-images{if $imageField.append} data-append-parent-images="{json_encode($imageField.append)|escape}"{/if}>
							{$imageOrder = json_encode($ids)|escape}
							<input type="hidden" name="{$D.C.Security->registerSecurityD($name)|escape}" value="{$imageOrder}" ischanged="0" data-image-ids="{$imageOrder}">
							{input p=['type' => 'image', 'value' => $images, 'upload' => $D.C.Security->registerSecurityD($name), 'deletable' => 1, 'sortable' => 1, 'preview' => 1]}
						</div>
					{elseif $type == 'fileinput'}
						{input p=['name' => $name, 'type' => 'fileinput', 'multiple' => 1]}
						{foreach $D.R.ArticleEnumOptions->fileIds($value) as $id}
							<small class="d-block text-body-secondary text-break">{$id|escape}</small>
						{/foreach}
					{else}
						{if $parentValue !== '' && in_array($type, ['select', 'radio', 'multiselect', 'checkbox', 'wysiwyg', 'datetime'])}
							<small class="d-block text-body-secondary text-break">{$parentValue|escape}</small>
						{/if}
						{if $value === '' && $type == 'checkbox'}{$value = $parentValue}{/if}
						{input p=['name' => $name, 'type' => $type, 'value' => $value|escape, 'placeholder' => $parentValue|escape, 'option' => $options, 'step' => 'any']}
					{/if}
				{/if}
			</div>
		{/if}
	{/foreach}
{/function}

{function name="article_properties" path="" node=[] parentNode=[] properties=[] overrides=[] languages=[] inherited=false}
	{foreach $properties as $propertyId => $property}
		{$override = $overrides[$propertyId]|default:[]}
		{if $override.Active|default:$property.Active|default:1}
			{article_value path="{$path}[PROPERTY][D][{$propertyId}]" node=$node.PROPERTY.D[$propertyId]|default:[] parentNode=$parentNode.PROPERTY.D[$propertyId]|default:[] definition=$property override=$override languages=$languages inherited=$inherited label=$property.LANGUAGE.D['DE'].Title|default:$propertyId}
		{/if}
	{/foreach}
{/function}

{function name="article_collection_row" path="" itemId="" item=[] parentItem=[] properties=[] overrides=[] languages=[] inherited=false}
	<div class="d-flex flex-wrap gap-2 mb-2" data-item data-item-id="{$itemId|escape}">
		{article_properties path="{$path}[ITEM][D][{$itemId}]" node=$item parentNode=$parentItem properties=$properties overrides=$overrides languages=$languages inherited=$inherited}
		{if !$inherited && !$parentItem}
			<input type="hidden" name="{$D.C.Security->registerSecurityD("{$path}[ITEM][D][{$itemId}]")|escape}" value="__DELETE__" data-item-delete disabled>
			<button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 align-self-end" data-remove-item title="{i18n key='article_edit_remove_item'}" aria-label="{i18n key='article_edit_remove_item'}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
		{/if}
	</div>
{/function}

{function name="article_set_row" articleId="" itemId="" item=[] parentItem=[] inherited=false definition=[] overrides=[]}
	{$path = "D[ARTICLE][D][{$articleId}][ATTRIBUTE][D][ArticleSet][ITEM][D][{$itemId}]"}
	{$reference = $item.PROPERTY.D.ArticleId.Value|default:$parentItem.PROPERTY.D.ArticleId.Value|default:''}
	{$candidate = $D.R.ArticleSetCandidates[$reference]|default:[]}
	<tr data-set-item data-set-item-id="{$itemId|escape}">
		<td>
			{if !$inherited}
				<input type="hidden" name="{$D.C.Security->registerSecurityD($path)|escape}" value="__DELETE__" data-set-delete disabled>
				<button type="button" class="btn btn-outline-danger btn-sm py-0 px-1" data-set-remove title="{i18n key='article_edit_remove_item'}" aria-label="{i18n key='article_edit_remove_item'}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
			{/if}
		</td>
		<td data-set-active>{if $reference != '' && isset($D.R.ArticleSetCandidates[$reference]) && $candidate.active}<i class="fa-solid fa-check" aria-label="{i18n key='article_edit_active'}"></i>{/if}</td>
		<td data-set-id class="text-break">{$reference|escape}</td>
		<td data-set-image>{if $reference != '' && isset($D.R.ArticleSetCandidates[$reference]) && $candidate.image != ''}<img src="file/{$candidate.image|escape}_50x50.jpg" alt="" width="40" height="40" style="object-fit:contain">{/if}</td>
		<td data-set-sku class="text-break">{$candidate.sku|default:''|escape}</td>
		<td data-set-title class="text-break">{$candidate.title|default:''|escape}</td>
		<td data-set-price>{$candidate.price|default:''|escape}</td>
		<td data-set-stock>{$candidate.stock|default:''|escape}</td>
		<td>
			<input type="hidden" name="{$D.C.Security->registerSecurityD("{$path}[PROPERTY][D][ArticleId][Value]")|escape}" value="{$item.PROPERTY.D.ArticleId.Value|default:''|escape}" ischanged="0" data-set-reference>
			{if isset($definition.PROPERTY.D.Stock) && ($overrides.Stock.Active|default:$definition.PROPERTY.D.Stock.Active|default:1)}
				{input p=['name' => "{$path}[PROPERTY][D][Stock][Value]", 'type' => 'number', 'value' => $item.PROPERTY.D.Stock.Value|default:''|escape, 'placeholder' => $parentItem.PROPERTY.D.Stock.Value|default:''|escape, 'step' => 'any']}
			{else}{$item.PROPERTY.D.Stock.Value|default:$parentItem.PROPERTY.D.Stock.Value|default:''|escape}{/if}
		</td>
		<td>
			{if isset($definition.PROPERTY.D.Unit) && ($overrides.Unit.Active|default:$definition.PROPERTY.D.Unit.Active|default:1)}
				{$unitOptions = $D.R.ArticleEnumOptions->resolve($definition.PROPERTY.D.Unit|default:[], $overrides.Unit|default:[], '')}
				{foreach $unitOptions as $key => $option}{$unitOptions[$key] = $option|escape}{/foreach}
				{input p=['name' => "{$path}[PROPERTY][D][Unit][Value]", 'type' => 'select', 'value' => $item.PROPERTY.D.Unit.Value|default:''|escape, 'option' => $unitOptions]}
			{else}{$item.PROPERTY.D.Unit.Value|default:$parentItem.PROPERTY.D.Unit.Value|default:''|escape}{/if}
			{if $parentItem.PROPERTY.D.Unit.Value|default:''}<small class="text-body-secondary">{$parentItem.PROPERTY.D.Unit.Value|escape}</small>{/if}
		</td>
	</tr>
{/function}

{function name="article_set" articleId="" article=[] parent=[] attributes=[]}
	{$definition = $attributes.ArticleSet|default:[]}
	{$assignment = $D.R.ArticleAssignments[$articleId].ArticleSet|default:[]}
	{$ownItems = $article.ATTRIBUTE.D.ArticleSet.ITEM.D|default:[]}
	{$parentItems = $parent.ATTRIBUTE.D.ArticleSet.ITEM.D|default:[]}
	{$overrides = $assignment.PROPERTY.D|default:[]}
	{$setAvailable = ($definition && !($definition._Missing|default:false)) && (isset($D.R.ArticleAssignments[$articleId].ArticleSet) && ($assignment.Active|default:$definition.Active|default:0) || isset($article.ATTRIBUTE.D.ArticleSet) || isset($parent.ATTRIBUTE.D.ArticleSet))}
	{$setAddAvailable = isset($definition.PROPERTY.D.ArticleId) && isset($definition.PROPERTY.D.Stock) && ($overrides.ArticleId.Active|default:$definition.PROPERTY.D.ArticleId.Active|default:1) && ($overrides.Stock.Active|default:$definition.PROPERTY.D.Stock.Active|default:1)}
	<div data-set-article="{$articleId|escape}" data-set-min="{$assignment.ItemMin|default:$definition.ItemMin|default:''|escape}" data-set-max="{$assignment.ItemMax|default:$definition.ItemMax|default:''|escape}">
		{if $setAvailable}
			<div class="d-flex flex-wrap gap-2 mb-2">
				<input type="search" class="form-control form-control-sm w-auto" data-set-search list="articleSetCandidates" placeholder="{i18n key='article_edit_set_search'}" aria-label="{i18n key='article_edit_set_search'}">
				{if $setAddAvailable}<button type="button" class="btn btn-outline-primary btn-sm" data-set-add title="{i18n key='article_edit_set_add'}" aria-label="{i18n key='article_edit_set_add'}"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>{/if}
				<span class="text-danger" data-set-error hidden>{i18n key="article_edit_set_not_found"}</span>
			</div>
			<div class="table-responsive">
				<table class="table table-sm">
					<thead><tr><th></th><th>{i18n key="article_edit_active"}</th><th>{i18n key="article_edit_set_article_id"}</th><th>{i18n key="article_edit_set_image"}</th><th>{i18n key="article_edit_set_sku"}</th><th>{i18n key="article_edit_set_title"}</th><th>{i18n key="article_edit_set_price"}</th><th>{i18n key="article_edit_set_inventory"}</th><th>{i18n key="article_edit_set_stock"}</th><th>{i18n key="article_edit_set_unit"}</th></tr></thead>
					<tbody data-set-items>
						{foreach $parentItems as $itemId => $parentItem}
							{article_set_row articleId=$articleId itemId=$itemId item=$ownItems[$itemId]|default:[] parentItem=$parentItem inherited=true definition=$definition overrides=$overrides}
						{/foreach}
						{foreach $ownItems as $itemId => $item}
							{if !isset($parentItems[$itemId])}{article_set_row articleId=$articleId itemId=$itemId item=$item definition=$definition overrides=$overrides}{/if}
						{/foreach}
					</tbody>
				</table>
			</div>
			{if $setAddAvailable}<template data-set-template>{article_set_row articleId=$articleId itemId=$D.R.ArticleSetDraftItems[$articleId] definition=$definition overrides=$overrides}</template>{/if}
		{else}
			<p class="text-body-secondary">{i18n key="article_edit_set_unassigned"}</p>
		{/if}
	</div>
{/function}

{function name="article_form" articleId="" article=[] parent=[] languages=[] attributes=[] variant=false}
	{$path = "D[ARTICLE][D][{$articleId}]"}
	{$assignments = $D.R.ArticleAssignments[$articleId]|default:[]}
	<h2 class="h6 mt-3">{if $variant}{i18n key="article_edit_variant"}{else}{i18n key="article_edit_id"}{/if}: {$articleId|escape}</h2>
	<table class="table" data-article="{$articleId|escape}">
		<thead><tr><th scope="col">{i18n key="article_edit_attribute"}</th><th scope="col">{i18n key="article_edit_value"}</th></tr></thead>
		<tbody>
			<tr><th scope="row">{i18n key="article_edit_active"}</th><td>{input p=['name' => "{$path}[Active]", 'type' => 'checkbox', 'value' => $article.Active|default:0]}</td></tr>
			{foreach $attributes as $attributeId => $attribute}
				{if $attributeId == 'ArticleSet' && !($attribute._Missing|default:false)}{continue}{/if}
				{$assigned = $assignments[$attributeId]|default:[]}
				{$hasOwn = isset($article.ATTRIBUTE.D[$attributeId])}
				{$hasParent = isset($parent.ATTRIBUTE.D[$attributeId])}
				{$missing = $attribute._Missing|default:false}
				{$exception = !isset($assignments[$attributeId]) || !($assigned.Active|default:$attribute.Active|default:0)}
				{if (!$exception && !$missing) || $hasOwn || $hasParent}
					{$properties = $attribute.PROPERTY.D|default:[]}
					{$overrides = $assigned.PROPERTY.D|default:[]}
					{$own = $article.ATTRIBUTE.D[$attributeId]|default:[]}
					{$fromParent = $parent.ATTRIBUTE.D[$attributeId]|default:[]}
					{$inherited = !isset($own.ITEM) && isset($fromParent.ITEM)}
					{$value = $own}
					{if $inherited}{$value = $fromParent}{/if}
					{$parentItems = $fromParent.ITEM.D|default:[]}
					{if !$inherited && $variant && isset($own.ITEM.D)}
						{foreach $own.ITEM.D as $ownItemId => $ownItem}
							{if isset($parentItems[$ownItemId])}
								{foreach $parentItems as $parentItemId => $parentItem}
									{if !isset($value.ITEM.D[$parentItemId])}{$value.ITEM.D[$parentItemId] = []}{/if}
								{/foreach}
								{break}
							{/if}
						{/foreach}
					{/if}
					{$attributePath = "{$path}[ATTRIBUTE][D][{$attributeId}]"}
					<tr data-article-attribute="{$attributeId|escape}" data-inherited="{if $inherited}1{else}0{/if}">
						<th scope="row" class="text-break" style="width:20%">
							{if $missing}<span class="text-danger">{i18n key="article_edit_attribute_deleted"}</span>
							{elseif $exception}{capture assign="unassignedHint"}{i18n key="article_edit_attribute_unassigned"}{/capture}<span class="text-warning" title="{$unassignedHint|escape}">{$attribute.LANGUAGE.D['DE'].Title|default:$attributeId|escape}</span>
							{else}{$attribute.LANGUAGE.D['DE'].Title|default:$attributeId|escape}{/if}
							{if $hasOwn}
								{capture assign="deleteAttributeLabel"}{i18n key="article_edit_delete_attribute"}{/capture}
								<div><input type="hidden" name="{$D.C.Security->registerSecurityD($attributePath)|escape}" value="__DELETE__" data-attribute-delete disabled>
								<button type="button" class="btn btn-outline-danger btn-sm py-0 px-1" data-remove-attribute title="{$deleteAttributeLabel|escape}" aria-label="{$deleteAttributeLabel|escape}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button></div>
							{/if}
						</th>
						<td>
							{if $missing}
								{foreach $value.ITEM.D|default:[] as $itemId => $item}
									{foreach $item.PROPERTY.D|default:[] as $propertyId => $property}
										<div class="mb-2"><small>{$propertyId|escape}</small>
											{if isset($property.Value)}{input p=['name' => "{$attributePath}[ITEM][D][{$itemId}][PROPERTY][D][{$propertyId}][Value]", 'type' => 'text', 'value' => $property.Value|escape]}{/if}
											{foreach $property.LANGUAGE.D|default:[] as $lang => $entry}
												<div data-article-language="{$lang|escape}"{if $lang != 'DE'} hidden{/if}>
													<small>{$lang|escape}</small>
													{input p=['name' => "{$attributePath}[ITEM][D][{$itemId}][PROPERTY][D][{$propertyId}][LANGUAGE][D][{$lang}][Value]", 'type' => 'text', 'value' => $entry.Value|default:''|escape]}
												</div>
											{/foreach}
										</div>
									{/foreach}
								{/foreach}
							{else}
								<div data-items data-min="{$assigned.ItemMin|default:$attribute.ItemMin|default:''|escape}" data-max="{$assigned.ItemMax|default:$attribute.ItemMax|default:''|escape}">
									{foreach $value.ITEM.D|default:[] as $itemId => $item}
										{$parentItem = $parentItems[$itemId]|default:[]}
										{if $inherited}{$item = []}{/if}
										{article_collection_row path=$attributePath itemId=$itemId item=$item parentItem=$parentItem properties=$properties overrides=$overrides languages=$languages inherited=$inherited}
									{foreachelse}
										{if $properties && !$inherited && ($assigned.ItemMax|default:$attribute.ItemMax|default:1) != 0}{article_collection_row path=$attributePath itemId=0 properties=$properties overrides=$overrides languages=$languages}{/if}
									{/foreach}
								</div>
								{if !$inherited && $properties}
									<template data-item-template>{article_collection_row path=$attributePath itemId=$D.R.ArticleDraftItem properties=$properties overrides=$overrides languages=$languages}</template>
									<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-1" data-add-item title="{i18n key='article_edit_add_item'}" aria-label="{i18n key='article_edit_add_item'}"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
									<span data-item-count></span>
								{/if}
							{/if}
						</td>
					</tr>
				{/if}
			{/foreach}
			<tr><th scope="row">{i18n key="article_edit_price_group"}</th><td>{i18n key="article_edit_guest"} {input p=['name' => "{$path}[CUSTOMERGROUP][D][0][Value]", 'type' => 'text', 'value' => $article.CUSTOMERGROUP.D[0].Value|default:''|escape]}</td></tr>
		</tbody>
	</table>
{/function}

{block name="inner_body"}
	{$languages = json_decode($D.R.ArticleSetting['Language'].Value|default:$D.SETTING.D['Language'].Value|default:'{}', true)}
	{if !$languages}{$languages = ['DE' => ['Active' => 1]]}{/if}
	{capture assign="draftError"}{i18n key="article_edit_draft_error"}{/capture}
	{capture assign="deleteAttributeConfirm"}{i18n key="article_edit_delete_attribute_confirm"}{/capture}
	{if $D.R.ArticleEditError|default:''}
		<div class="alert alert-danger" role="alert">
			{if $D.R.ArticleEditError == 'limits'}{i18n key="article_edit_limits_error"}
			{elseif $D.R.ArticleEditError == 'required'}{i18n key="article_edit_required_error"}
			{elseif $D.R.ArticleEditError == 'upload'}{i18n key="article_edit_upload_error"}
			{elseif $D.R.ArticleEditError == 'set_article'}{i18n key="article_edit_set_not_found"}
			{else}{i18n key="article_edit_structure_error"}{/if}
		</div>
	{/if}
	<style>
		#articleEditForm { display: flex; flex-direction: column; min-height: 100%; }
		.article-edit-layout { flex: 1; display: grid; grid-template-columns: minmax(9rem, 12rem) minmax(0, 1fr); font-size: .875rem; }
		.article-edit-sidebar { min-width: 0; background: #303030; }
		.article-edit-nav { position: sticky; top: 0; align-self: start; display: flex; flex-direction: column; max-height: calc(100vh - 8rem); background: #303030; padding: .35rem 0; }
		.article-edit-nav button { display: block; width: 100%; padding: .3rem .6rem; border: 0; background: transparent; color: #fff; text-align: left; overflow-wrap: anywhere; }
		.article-edit-nav button:hover:not([aria-current="true"]) { background: #354d73; }
		.article-edit-nav button[aria-current="true"] { background: #2865cc; }
		.article-edit-variants { min-height: 0; overflow-y: auto; overscroll-behavior: contain; }
		.article-edit-main { min-width: 0; }
		.article-edit-toolbar { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .3rem .5rem; background: #303030; color: #fff; }
		.article-edit-tab { padding: .25rem .75rem; border: 0; background: transparent; color: #fff; }
		.article-edit-tab[aria-selected="true"] { background: #2865cc; }
		.article-edit-content { padding: .4rem .6rem; }
		.article-edit-content .table { font-size: .875rem; }
		.article-edit-content .table > :not(caption) > * > * { padding: .3rem; }
		.article-edit-content .form-control, .article-edit-content .form-select { font-size: .875rem; padding: .2rem .4rem; }
		.article-edit-layout [hidden] { display: none !important; }
		@media (max-width: 575px) {
			.article-edit-layout { display: block; }
			.article-edit-sidebar { position: sticky; top: 0; z-index: 1; }
			.article-edit-nav { position: static; flex-direction: row; flex-wrap: wrap; max-height: 13rem; }
			.article-edit-variants { display: flex; flex-wrap: wrap; max-height: 8rem; }
			.article-edit-nav button { width: auto; }
			.article-edit-content .table { table-layout: fixed; }
		}
	</style>
	<form method="post" enctype="multipart/form-data" id="articleEditForm" data-draft-error="{$draftError|escape}" data-delete-attribute-confirm="{$deleteAttributeConfirm|escape}" data-active-label="{i18n key='article_edit_active'}">
		<input type="hidden" name="{$D.C.Security->registerSecurityD('D[ACTION]')|escape}" value="save">
		<div class="article-edit-layout">
			<div class="article-edit-sidebar">
			<nav class="article-edit-nav" aria-label="{i18n key='article_edit_navigation'}">
				{if ($D.R.ACTION|default:'') == 'new'}
					<button type="button" data-article-select="{$D.R.Id|escape}" aria-current="true">{i18n key="article_edit_parent"}</button>
				{else}
					{foreach $D.ARTICLE.ParentId.D[''].ARTICLE.D|default:[] as $articleId => $article}
						<button type="button" data-article-select="{$articleId|escape}" aria-current="true">{i18n key="article_edit_parent"}</button>
						<div class="article-edit-variants">
							{foreach $D.ARTICLE.ParentId.D[$articleId].ARTICLE.D|default:[] as $variantId => $variant}
								<button type="button" data-article-select="{$variantId|escape}">{$variant@iteration} {$D.R.ArticleVariantLabels[$variantId]|default:[]|implode:' / '|default:$variantId|escape}</button>
							{/foreach}
						</div>
					{/foreach}
				{/if}
			</nav>
			</div>
			<div class="article-edit-main">
				<div class="article-edit-toolbar">
					<div role="tablist">
						<button type="button" class="article-edit-tab" role="tab" aria-selected="true" data-article-tab="article">{i18n key="article_edit_tab"}</button>
						<button type="button" class="article-edit-tab" role="tab" aria-selected="false" data-article-tab="set">{i18n key="article_edit_set_tab"}</button>
					</div>
					<select class="form-select form-select-sm w-auto" data-article-language-select aria-label="{i18n key='article_edit_language'}">
						<option value="DE">Deutsch</option>
						<option value="EN">English</option>
					</select>
				</div>
				<div class="article-edit-content">
		{if ($D.R.ACTION|default:'') == 'new'}
			<input type="hidden" name="{$D.C.Security->registerSecurityD('D[_ID]')|escape}" value="{$D['_ID']|escape}" data-new-id>
			<div data-article-panel="{$D.R.Id|escape}">
				<div data-article-view="article">{article_form articleId=$D.R.Id article=$D.ARTICLE.D[$D.R.Id]|default:[] attributes=$D.R.ArticleAttributes[$D.R.Id]|default:[] languages=$languages}</div>
				<div data-article-view="set" hidden>{article_set articleId=$D.R.Id article=$D.ARTICLE.D[$D.R.Id]|default:[] attributes=$D.R.ArticleAttributes[$D.R.Id]|default:[]}</div>
			</div>
		{else}
			{foreach $D.ARTICLE.ParentId.D[''].ARTICLE.D|default:[] as $articleId => $article}
				<div data-article-panel="{$articleId|escape}">
					<div data-article-view="article">{article_form articleId=$articleId article=$article attributes=$D.R.ArticleAttributes[$articleId]|default:[] languages=$languages}</div>
					<div data-article-view="set" hidden>{article_set articleId=$articleId article=$article attributes=$D.R.ArticleAttributes[$articleId]|default:[]}</div>
				</div>
				{foreach $D.ARTICLE.ParentId.D[$articleId].ARTICLE.D|default:[] as $variantId => $variant}
					<div data-article-panel="{$variantId|escape}" hidden>
						<div data-article-view="article">{article_form articleId=$variantId article=$variant parent=$article attributes=$D.R.ArticleAttributes[$variantId]|default:[] languages=$languages variant=true}</div>
						<div data-article-view="set" hidden>{article_set articleId=$variantId article=$variant parent=$article attributes=$D.R.ArticleAttributes[$variantId]|default:[]}</div>
					</div>
				{/foreach}
			{/foreach}
		{/if}
				</div>
			</div>
		</div>
	</form>
	<datalist id="articleSetCandidates">
		{foreach $D.R.ArticleSetCandidates|default:[] as $candidateId => $candidate}
			<option value="{$candidateId|escape}">{$candidate.sku|escape} {$candidate.title|escape}</option>
		{/foreach}
	</datalist>
	<script type="application/json" id="articleSetData">{json_encode($D.R.ArticleSetCandidates|default:[], 15) nofilter}</script>
	<script>
	{literal}
	(() => {
		const form = document.getElementById('articleEditForm');
		const setCandidates = JSON.parse(document.getElementById('articleSetData').textContent);
		form.querySelectorAll('[data-article-tab]').forEach(tab => {
			tab.addEventListener('click', () => {
				form.querySelectorAll('[data-article-tab]').forEach(button => button.setAttribute('aria-selected', String(button === tab)));
				form.querySelectorAll('[data-article-view]').forEach(view => { view.hidden = view.dataset.articleView !== tab.dataset.articleTab; });
			});
		});
		const updateSet = section => {
			const items = section.querySelectorAll('[data-set-items] > [data-set-item]:not([hidden])');
			const add = section.querySelector('[data-set-add]');
			if (add) add.disabled = add.dataset.pending === '1' || (section.dataset.setMax !== '' && items.length >= Number(section.dataset.setMax));
			items.forEach((item, index) => {
				const remove = item.querySelector('[data-set-remove]');
				if (!remove) return;
				const protectedItem = section.dataset.setMin !== '' && (items.length <= Number(section.dataset.setMin) || (Number(section.dataset.setMin) === 1 && index === 0));
				remove.hidden = protectedItem;
				remove.disabled = protectedItem;
			});
		};
		form.querySelectorAll('[data-set-article]').forEach(updateSet);
		form.addEventListener('click', async event => {
			const button = event.target.closest('[data-set-add], [data-set-remove]');
			if (!button || button.disabled) return;
			const section = button.closest('[data-set-article]');
			if (button.hasAttribute('data-set-remove')) {
				const item = button.closest('[data-set-item]');
				if (item.hasAttribute('data-set-draft')) item.remove();
				else {
					item.hidden = true;
					item.querySelectorAll('input, select, textarea').forEach(input => { input.disabled = !input.hasAttribute('data-set-delete'); });
				}
				updateSet(section);
				return;
			}
			const search = section.querySelector('[data-set-search]');
			const query = search.value.trim();
			const matches = Object.entries(setCandidates).filter(([id, candidate]) => id === query || String(candidate.sku).toLocaleLowerCase() === query.toLocaleLowerCase());
			const exact = matches.find(([id]) => id === query);
			const selected = exact || (matches.length === 1 ? matches[0] : null);
			section.querySelector('[data-set-error]').hidden = Boolean(selected && query);
			if (!selected || !query) return;
			button.dataset.pending = '1';
			updateSet(section);
			try {
				let template = section.querySelector('template[data-set-template]');
				if (!template.content.firstElementChild) {
					const url = new URL(location.href);
					const newId = form.querySelector('[data-new-id]');
					if (newId) url.searchParams.set('R[DraftArticle]', newId.value);
					const response = await fetch(url, {cache: 'no-store'});
					if (!response.ok) throw new Error();
					const page = new DOMParser().parseFromString(await response.text(), 'text/html');
					template = page.querySelector(`[data-set-article="${CSS.escape(section.dataset.setArticle)}"] template[data-set-template]`);
					if (!template) throw new Error();
				}
				const item = template.content.firstElementChild;
				template.content.removeChild(item);
				item.dataset.setDraft = '';
				item.querySelectorAll('script').forEach(script => script.remove());
				item.querySelectorAll('select').forEach(select => { select.defaultValue = select.value; });
				item.querySelector('[data-set-id]').textContent = selected[0];
				if (selected[1].active) {
					const active = document.createElement('i');
					active.className = 'fa-solid fa-check';
					active.setAttribute('aria-label', form.dataset.activeLabel);
					item.querySelector('[data-set-active]').append(active);
				}
				if (selected[1].image) {
					const image = document.createElement('img');
					image.src = 'file/' + encodeURIComponent(selected[1].image) + '_50x50.jpg';
					image.alt = '';
					image.width = image.height = 40;
					image.style.objectFit = 'contain';
					item.querySelector('[data-set-image]').append(image);
				}
				item.querySelector('[data-set-sku]').textContent = selected[1].sku;
				item.querySelector('[data-set-title]').textContent = selected[1].title;
				item.querySelector('[data-set-price]').textContent = selected[1].price;
				item.querySelector('[data-set-stock]').textContent = selected[1].stock;
				const reference = item.querySelector('[data-set-reference]');
				reference.value = selected[0];
				reference.setAttribute('ischanged', '1');
				const stock = item.querySelector('input[type="number"]');
				stock.value = '1';
				stock.setAttribute('ischanged', '1');
				section.querySelector('[data-set-items]').append(item);
				window.input_initialize(item);
				search.value = '';
			} catch {
				alert(form.dataset.draftError);
			} finally {
				delete button.dataset.pending;
				updateSet(section);
			}
		});
		const languageSelect = form.querySelector('[data-article-language-select]');
		const updateLanguage = container => {
			container.querySelectorAll('[data-article-language]').forEach(field => {
				field.hidden = field.dataset.articleLanguage !== languageSelect.value;
			});
		};
		languageSelect.addEventListener('change', () => updateLanguage(form));
		form.addEventListener('click', event => {
			const selected = event.target.closest('[data-article-select]');
			if (!selected) return;
			form.querySelectorAll('[data-article-select]').forEach(button => {
				if (button === selected) button.setAttribute('aria-current', 'true');
				else button.removeAttribute('aria-current');
			});
			form.querySelectorAll('[data-article-panel]').forEach(panel => {
				panel.hidden = panel.dataset.articlePanel !== selected.dataset.articleSelect;
			});
		});
		const positionedPreviews = new WeakSet();
		const syncImageOrder = widget => {
			const value = widget.querySelector('[data-image-ids]');
			if (value.disabled) return;
			let uploadIndex = 0;
			value.value = JSON.stringify(Array.from(widget.querySelectorAll('.img-input > .img-tile:not(.d-none), .img-input > .img-pending'),
				tile => tile.classList.contains('img-pending') ? uploadIndex++ : tile.dataset.fid));
			value.setAttribute('ischanged', value.value === value.dataset.imageIds ? '0' : '1');
		};
		new MutationObserver(changes => {
			const widgets = new Set();
			for (const {type, target, addedNodes} of changes) {
				const imageInput = type === 'childList' ? target : target.matches('.img-tile') ? target.parentElement : null;
				if (!imageInput?.matches('.img-input')) continue;
				const widget = imageInput.closest('[data-article-images]');
				if (!widget || !form.contains(widget)) continue;
				if (type === 'childList' && widget.dataset.appendParentImages) {
					const parentIds = JSON.parse(widget.dataset.appendParentImages);
					const firstParent = Array.from(imageInput.querySelectorAll('.img-tile:not(.d-none)'))
						.find(tile => parentIds.includes(tile.dataset.fid));
					for (const tile of addedNodes) {
						if (!tile.matches?.('.img-pending') || positionedPreviews.has(tile)) continue;
						positionedPreviews.add(tile);
						if (firstParent && tile.parentElement === imageInput) firstParent.before(tile);
					}
				}
				widgets.add(widget);
			}
			widgets.forEach(syncImageOrder);
		}).observe(form, {subtree: true, childList: true, attributes: true, attributeFilter: ['class']});
		form.addEventListener('submit', () => {
			form.querySelectorAll('[data-article-images]').forEach(syncImageOrder);
		}, true);
		if (window.input_initialize) window.input_initialize(form);
		else window.addEventListener('load', () => window.input_initialize?.(form), {once: true});
		const update = row => {
			const items = row.querySelector('[data-items]');
			const add = row.querySelector('[data-add-item]');
			const visible = items.querySelectorAll('[data-item]:not([hidden])');
			const atMax = items.dataset.max !== '' && visible.length >= Number(items.dataset.max);
			visible.forEach((item, index) => {
				const remove = item.querySelector('[data-remove-item]');
				if (remove) {
					const protectedItem = items.dataset.min !== '' && (visible.length <= Number(items.dataset.min) || (Number(items.dataset.min) === 1 && index === 0));
					remove.hidden = protectedItem;
					remove.classList.toggle('d-none', protectedItem);
					remove.disabled = protectedItem;
				}
			});
			if (add) {
				add.hidden = atMax;
				add.classList.toggle('d-none', atMax);
				add.disabled = atMax || add.dataset.pending === '1';
				row.querySelector('[data-item-count]').textContent = visible.length + (items.dataset.max !== '' ? '/' + items.dataset.max : '');
			}
		};
		form.querySelectorAll('[data-add-item]').forEach(button => update(button.closest('tr')));
		form.addEventListener('click', async event => {
			const button = event.target.closest('[data-add-item], [data-remove-item], [data-remove-attribute]');
			if (!button || button.disabled) return;
			const row = button.closest('tr');
			if (button.hasAttribute('data-remove-attribute')) {
				if (!confirm(form.dataset.deleteAttributeConfirm)) return;
				row.querySelectorAll('td input, td textarea, td select, td button').forEach(input => input.disabled = true);
				row.querySelector('[data-attribute-delete]').disabled = false;
				button.disabled = true;
				return;
			}
			if (button.hasAttribute('data-remove-item')) {
				const item = button.closest('[data-item]');
				if (item.hasAttribute('data-draft')) {
					item.remove();
				} else {
					item.hidden = true;
					item.classList.remove('d-flex');
					item.querySelectorAll('input, textarea, select').forEach(input => input.disabled = !input.hasAttribute('data-item-delete'));
				}
				update(row);
				return;
			}
			button.dataset.pending = '1';
			button.disabled = true;
			try {
				let template = row.querySelector('template[data-item-template]');
				if (!template.content.firstElementChild) {
					const url = new URL(location.href);
					const newId = form.querySelector('[data-new-id]');
					if (newId) url.searchParams.set('R[DraftArticle]', newId.value);
					const response = await fetch(url, {cache: 'no-store'});
					if (!response.ok) throw new Error();
					const page = new DOMParser().parseFromString(await response.text(), 'text/html');
					const article = CSS.escape(row.closest('[data-article]').dataset.article);
					const attribute = CSS.escape(row.dataset.articleAttribute);
					template = page.querySelector(`[data-article="${article}"] [data-article-attribute="${attribute}"] template[data-item-template]`);
					if (!template) throw new Error();
				}
				const item = template.content.firstElementChild;
				template.content.removeChild(item);
				item.dataset.draft = '';
				item.querySelectorAll('script').forEach(script => script.remove());
				item.querySelectorAll('select').forEach(select => select.defaultValue = select.value);
				row.querySelector('[data-items]').append(item);
				updateLanguage(item);
				window.input_initialize(item);
			} catch {
				alert(form.dataset.draftError);
			} finally {
				delete button.dataset.pending;
				update(row);
			}
		});
		form.addEventListener('change', event => {
			const field = event.target;
			if (field.matches('input[type=datetime-local]')) {
				const value = field.previousElementSibling;
				value.setAttribute('ischanged', field.value === field.defaultValue ? '0' : '1');
			}
			if (field.name && !field.matches('[type=hidden]')) window.input_onmouseout(field);
		});
	})();
	{/literal}
	</script>
{/block}

{block name="inner_footer"}
	<div class="bg-body-tertiary border-top p-2 d-flex flex-wrap gap-2">
		<button type="submit" form="articleEditForm" class="btn btn-primary btn-sm">{i18n key="article_edit_save"}</button>
		<a class="btn btn-outline-secondary btn-sm" href="?R[Page]=admin__article.list&amp;R[ModuleId]=fremeo/shop">{i18n key="article_edit_cancel"}</a>
	</div>
{/block}
