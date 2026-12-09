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
			<div class="flex-grow-1" style="flex-basis:12rem;min-width:0">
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

{function name="article_form" articleId="" article=[] parent=[] languages=[] attributes=[] variant=false}
	{$path = "D[ARTICLE][D][{$articleId}]"}
	{$assignments = $D.R.ArticleAssignments[$articleId]|default:[]}
	<h2 class="h6 mt-3">{if $variant}{i18n key="article_edit_variant"}{else}{i18n key="article_edit_id"}{/if}: {$articleId|escape}</h2>
	<table class="table" data-article="{$articleId|escape}">
		<thead><tr><th scope="col">{i18n key="article_edit_attribute"}</th><th scope="col">{i18n key="article_edit_value"}</th></tr></thead>
		<tbody>
			<tr><th scope="row">{i18n key="article_edit_active"}</th><td>{input p=['name' => "{$path}[Active]", 'type' => 'checkbox', 'value' => $article.Active|default:0]}</td></tr>
			{foreach $attributes as $attributeId => $attribute}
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
												<small>{$lang|escape}</small>
												{input p=['name' => "{$attributePath}[ITEM][D][{$itemId}][PROPERTY][D][{$propertyId}][LANGUAGE][D][{$lang}][Value]", 'type' => 'text', 'value' => $entry.Value|default:''|escape]}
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
			{else}{i18n key="article_edit_structure_error"}{/if}
		</div>
	{/if}
	<form method="post" enctype="multipart/form-data" id="articleEditForm" data-draft-error="{$draftError|escape}" data-delete-attribute-confirm="{$deleteAttributeConfirm|escape}">
		<input type="hidden" name="{$D.C.Security->registerSecurityD('D[ACTION]')|escape}" value="save">
		{if ($D.R.ACTION|default:'') == 'new'}
			<input type="hidden" name="{$D.C.Security->registerSecurityD('D[_ID]')|escape}" value="{$D['_ID']|escape}" data-new-id>
			{article_form articleId=$D.R.Id article=$D.ARTICLE.D[$D.R.Id]|default:[] attributes=$D.R.ArticleAttributes[$D.R.Id]|default:[] languages=$languages}
		{else}
			{foreach $D.ARTICLE.ParentId.D[''].ARTICLE.D|default:[] as $articleId => $article}
				{article_form articleId=$articleId article=$article attributes=$D.R.ArticleAttributes[$articleId]|default:[] languages=$languages}
				{foreach $D.ARTICLE.ParentId.D[$articleId].ARTICLE.D|default:[] as $variantId => $variant}
					{article_form articleId=$variantId article=$variant parent=$article attributes=$D.R.ArticleAttributes[$variantId]|default:[] languages=$languages variant=true}
				{/foreach}
			{/foreach}
		{/if}
	</form>
	<script>
	{literal}
	(() => {
		const form = document.getElementById('articleEditForm');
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
