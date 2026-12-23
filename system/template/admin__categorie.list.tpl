{function name="category_fields" categoryId=""}
	<div data-category-fields="{$categoryId|escape}">
		{input p=['type' => 'hidden', 'name' => "D[PRODUCT_TYPE][D][{$categoryId}][Active]", 'ischanged' => 1]}
		{input p=['type' => 'hidden', 'name' => "D[PRODUCT_TYPE][D][{$categoryId}][ParentId]", 'ischanged' => 1]}
		{input p=['type' => 'hidden', 'name' => "D[PRODUCT_TYPE][D][{$categoryId}][LANGUAGE][D][DE][Title]", 'ischanged' => 1]}
		{input p=['type' => 'hidden', 'name' => "D[PRODUCT_TYPE][D][{$categoryId}]", 'ischanged' => 1]}
		{foreach $D.ATTRIBUTE.D|default:[] as $attributeId => $attribute}
			<div data-category-attribute-fields="{$attributeId|escape}">
				{input p=['type' => 'hidden', 'name' => "D[PRODUCT_TYPE][D][{$categoryId}][ATTRIBUTE][D][{$attributeId}][Active]", 'ischanged' => 1]}
				{input p=['type' => 'hidden', 'name' => "D[PRODUCT_TYPE][D][{$categoryId}][ATTRIBUTE][D][{$attributeId}]", 'ischanged' => 1]}
				{foreach $attribute.PROPERTY.D|default:[] as $propertyId => $property}
					<div data-category-property-fields="{$propertyId|escape}">
						{input p=['type' => 'hidden', 'name' => "D[PRODUCT_TYPE][D][{$categoryId}][ATTRIBUTE][D][{$attributeId}][PROPERTY][D][{$propertyId}][Required]", 'ischanged' => 1]}
						{input p=['type' => 'hidden', 'name' => "D[PRODUCT_TYPE][D][{$categoryId}][ATTRIBUTE][D][{$attributeId}][PROPERTY][D][{$propertyId}]", 'ischanged' => 1]}
					</div>
				{/foreach}
			</div>
		{/foreach}
	</div>
{/function}

{block name="inner_body"}
	<style>
		#categoryNavigation { max-height: var(--category-navigation-height, 100vh); overflow-y: auto; overscroll-behavior: contain; }
		@media (min-width: 768px) {
			#categoryNavigation { position: sticky; top: 0; align-self: flex-start; }
		}
	</style>
	<div id="categoryError" class="alert alert-danger" role="alert" hidden></div>
	{if $D.R.CategoryError|default:''}
		<div class="alert alert-danger" role="alert">
			{if $D.R.CategoryError == 'root'}{i18n key="category_root_error"}
			{elseif $D.R.CategoryError == 'articles'}{i18n key="category_articles_error"}
			{else}{i18n key="category_hierarchy_error"}{/if}
		</div>
	{/if}
	{if !isset($D.PRODUCT_TYPE.D.main)}
		<div class="alert alert-warning" role="alert">{i18n key="category_missing_root"}</div>
	{/if}
	<div class="row g-2 mx-0">
		<nav id="categoryNavigation" class="col-md-4 col-lg-3 border rounded p-2" aria-label="{i18n key="category_title"}">
			<button type="button" class="btn btn-outline-secondary btn-sm mb-2" id="categoryAllArticles" aria-pressed="true">{i18n key="category_all_articles"}</button>
			<div id="categoryTree"></div>
		</nav>
		<div class="col-md-8 col-lg-9" style="min-width:0">
			<div class="table-responsive bg-body">
				<table class="table table-sm table-striped table-hover align-middle bg-body">
					<thead>
						<tr>
							<th scope="col">{i18n key="category_article_id"}</th>
							<th scope="col">{i18n key="category_article_image"}</th>
							<th scope="col">{i18n key="category_article_sku"}</th>
							<th scope="col">{i18n key="category_article_title"}</th>
							<th scope="col"></th>
						</tr>
					</thead>
					<tbody id="categoryArticleRows">
						{foreach $D.ARTICLE.D|default:[] as $articleId => $article}
							{if !isset($article.ParentId) || $article.ParentId === ''}
							<tr draggable="true" data-article-id="{$articleId|escape}" data-article-category="{$article.ProductTypeId|default:''|escape}">
								<td>{$articleId|escape}</td>
								<td>{if $D.R.CategoryArticleImages[$articleId]|default:''}
									<picture>
										<source srcset="file/{$D.R.CategoryArticleImages[$articleId]|escape}_50x50.avif" type="image/avif">
										<source srcset="file/{$D.R.CategoryArticleImages[$articleId]|escape}_50x50.webp" type="image/webp">
										<img src="file/{$D.R.CategoryArticleImages[$articleId]|escape}_50x50.jpg" alt="" width="50" height="50" style="object-fit:contain;">
									</picture>
								{/if}</td>
								<td class="text-break">{foreach $article.ATTRIBUTE.D.Identifiers.ITEM.D|default:[] as $item}{if ($item.PROPERTY.D.Type.Value|default:'') === 'Sku'}{$item.PROPERTY.D.Value.Value|default:''|escape}{break}{/if}{/foreach}</td>
								<td class="text-break">{foreach $article.ATTRIBUTE.D.Title.ITEM.D|default:[] as $item}{$item.PROPERTY.D.Title.LANGUAGE.D.DE.Value|default:''|escape}{break}{/foreach}</td>
								<td class="text-end"><a class="btn btn-outline-secondary btn-sm" href="?R[Page]=admin__article.edit&amp;R[ModuleId]=fremeo/shop&amp;R[Id]={$articleId|escape:'url'}" aria-label="{i18n key="category_article_edit"}" title="{i18n key="category_article_edit"}"><i class="fa-solid fa-pen" aria-hidden="true"></i></a></td>
							</tr>
							{/if}
						{/foreach}
					</tbody>
				</table>
			</div>
		</div>
	</div>
	{capture assign="categoryWindowTitle"}{i18n key="category_dialog_title"}{/capture}
	{capture assign="categoryWindowClose"}{i18n key="category_close"}{/capture}
	{capture assign="categoryWindowContent"}
		<div id="categoryNamePanel" hidden>
			<label for="categoryName" class="form-label">{i18n key="category_name_prompt"}</label>
			<input id="categoryName" class="form-control form-control-sm">
		</div>
		<div id="categoryIdPanel" hidden>
			<label for="categoryId" class="form-label">{i18n key="category_id_prompt"}</label>
			<input id="categoryId" class="form-control form-control-sm" pattern="[A-Za-z0-9_-]+" title="{i18n key='category_id_format'}">
		</div>
		<div id="categoryMovePanel" hidden>
			<label for="categoryTarget" class="form-label">{i18n key="category_move_prompt"}</label>
			<select id="categoryTarget" class="form-select form-select-sm"></select>
		</div>
		<p id="categoryDeletePanel" class="mb-0" hidden>{i18n key="category_delete_confirm"}</p>
	{/capture}
	{capture assign="categoryWindowOk"}<button type="button" class="btn btn-primary btn-sm" id="categoryDialogOk">{i18n key="category_ok"}</button>{/capture}
	{capture assign="categoryWindowCancel"}<button type="button" class="btn btn-outline-secondary btn-sm" id="categoryDialogCancel">{i18n key="category_cancel"}</button>{/capture}
	{include file="include/window.tpl" windowId="categoryWindow" windowTitle=$categoryWindowTitle windowClose=$categoryWindowClose windowContent=$categoryWindowContent windowOk=$categoryWindowOk windowCancel=$categoryWindowCancel}
	{capture assign="categorySettingsTitle"}{i18n key="category_settings"}{/capture}
	{capture assign="categorySettingsContent"}
		<div id="categoryAttributeRows"></div>
		<div class="d-flex gap-2 mt-2">
			<select id="categoryAttributeSelect" class="form-select form-select-sm" aria-label="{i18n key="category_attribute"}"></select>
			<button type="button" class="btn btn-outline-primary btn-sm text-nowrap" id="categoryAttributeAdd">{i18n key="category_attribute_add"}</button>
		</div>
	{/capture}
	{capture assign="categorySettingsOk"}<button type="button" class="btn btn-primary btn-sm" id="categorySettingsOk">{i18n key="category_ok"}</button>{/capture}
	{capture assign="categorySettingsCancel"}<button type="button" class="btn btn-outline-secondary btn-sm" id="categorySettingsCancel">{i18n key="category_cancel"}</button>{/capture}
	{capture assign="categorySettingsApply"}<button type="button" class="btn btn-outline-primary btn-sm" id="categorySettingsApply">{i18n key="category_apply"}</button>{/capture}
	{include file="include/window.tpl" windowId="categorySettingsWindow" windowTitle=$categorySettingsTitle windowClose=$categoryWindowClose windowContent=$categorySettingsContent windowOk=$categorySettingsOk windowCancel=$categorySettingsCancel windowApply=$categorySettingsApply}
	<form method="post" id="categoryForm">
		<input type="hidden" name="{$D.C.Security->registerSecurityD('D[ACTION]')|escape}" value="save">
		<div id="categoryFields">
			{foreach $D.PRODUCT_TYPE.D|default:[] as $categoryId => $category}
				{category_fields categoryId=$categoryId}
			{/foreach}
			{foreach $D.R.CategoryDraft.D|default:[] as $categoryId => $category}
				{if !isset($D.PRODUCT_TYPE.D[$categoryId])}{category_fields categoryId=$categoryId}{/if}
			{/foreach}
		</div>
		<div id="categoryArticleFields">
			{foreach $D.ARTICLE.D|default:[] as $articleId => $article}
				{if !isset($article.ParentId) || $article.ParentId === ''}
					<div data-article-fields="{$articleId|escape}">
						{input p=['type' => 'hidden', 'name' => "D[ARTICLE][D][{$articleId}][ProductTypeId]", 'ischanged' => 1]}
					</div>
				{/if}
			{/foreach}
		</div>
	</form>
	{if $D.R.CategoryNewId|default:''}
		<template id="categoryNewFields">{category_fields categoryId=$D.R.CategoryNewId}</template>
	{/if}
	<script type="application/json" id="categoryData">{json_encode($D.PRODUCT_TYPE.D|default:[], 15) nofilter}</script>
	<script type="application/json" id="categoryDraft">{json_encode($D.R.CategoryDraft.D|default:[], 15) nofilter}</script>
	<script type="application/json" id="categoryArticleDraft">{json_encode($D.R.CategoryArticleDraft.D|default:[], 15) nofilter}</script>
	<script type="application/json" id="categoryAttributes">{json_encode($D.ATTRIBUTE.D|default:[], 15) nofilter}</script>
	<div id="categoryLabels" hidden
		data-open="{i18n key="category_open"}" data-new="{i18n key="category_new"}"
		data-new-root="{i18n key="category_new_root"}" data-root-level="{i18n key="category_root_level"}"
		data-rename="{i18n key="category_rename"}" data-move="{i18n key="category_move"}"
		data-delete="{i18n key="category_delete"}" data-active="{i18n key="category_active"}"
		data-inactive="{i18n key="category_inactive"}" data-inactive-marker="{i18n key="category_inactive_marker"}"
		data-leaf-error="{i18n key="category_leaf_error"}" data-move-error="{i18n key="category_move_error"}"
		data-draft-error="{i18n key="category_draft_error"}" data-id-exists="{i18n key="category_id_exists"}" data-menu="{i18n key="category_menu"}"
		data-expand="{i18n key="category_expand"}" data-collapse="{i18n key="category_collapse"}"></div>
	<div id="categoryAttributeLabels" hidden data-settings="{i18n key="category_settings"}"
		data-inherited="{i18n key="category_attribute_inherited"}" data-own="{i18n key="category_attribute_own"}"
		data-inherit="{i18n key="category_attribute_inherit"}" data-enabled="{i18n key="category_attribute_enabled"}"
		data-disabled="{i18n key="category_attribute_disabled"}" data-remove="{i18n key="category_attribute_remove"}"
		data-required="{i18n key="category_property_required"}" data-required-inherit="{i18n key="category_property_required_inherit"}"
		data-required-yes="{i18n key="category_property_required_yes"}" data-required-no="{i18n key="category_property_required_no"}"></div>
	<script>
	{literal}
	(() => {
	const initialize = () => {
		const tree = document.getElementById('categoryTree');
		const fields = document.getElementById('categoryFields');
		const labels = document.getElementById('categoryLabels').dataset;
		const dialog = document.getElementById('categoryWindow');
		const namePanel = document.getElementById('categoryNamePanel');
		const idPanel = document.getElementById('categoryIdPanel');
		const movePanel = document.getElementById('categoryMovePanel');
		const deletePanel = document.getElementById('categoryDeletePanel');
		const nameInput = document.getElementById('categoryName');
		const idInput = document.getElementById('categoryId');
		const targetInput = document.getElementById('categoryTarget');
		const errorBox = document.getElementById('categoryError');
		const settingsDialog = document.getElementById('categorySettingsWindow');
		const attributeRows = document.getElementById('categoryAttributeRows');
		const attributeSelect = document.getElementById('categoryAttributeSelect');
		const attributeLabels = document.getElementById('categoryAttributeLabels').dataset;
		const attributes = JSON.parse(document.getElementById('categoryAttributes').textContent);
		const categories = JSON.parse(document.getElementById('categoryData').textContent);
		const draft = JSON.parse(document.getElementById('categoryDraft').textContent);
		const baseline = structuredClone(categories);
		let settingsId = '', settingsAttributes = {}, settingsReset = new Set();
		const initial = new Set(Object.keys(categories));
		let selected = null, expanded = new Set(['main']), timestamp = Date.now(), dialogAction = '', dialogId = '', dialogParent = '', dialogSequence = 0;
		const articleRows = document.querySelectorAll('#categoryArticleRows tr');
		const navigation = document.getElementById('categoryNavigation');
		const scrollFrame = navigation.closest('.inner-frame');
		if (scrollFrame) {
			new ResizeObserver(() => navigation.style.setProperty('--category-navigation-height', `${scrollFrame.clientHeight}px`)).observe(scrollFrame);
		}
		const articleFields = document.getElementById('categoryArticleFields');
		const articleDraft = JSON.parse(document.getElementById('categoryArticleDraft').textContent);
		const allArticles = document.getElementById('categoryAllArticles');
		const filterArticles = () => {
			articleRows.forEach(row => { row.hidden = selected !== null && row.dataset.articleCategory !== selected; });
			allArticles.setAttribute('aria-pressed', String(selected === null));
		};
		fields.querySelectorAll('input').forEach(input => { input.disabled = true; });
		articleFields.querySelectorAll('input').forEach(input => { input.disabled = true; });
		let draggedArticle = null;
		articleRows.forEach(row => {
			const input = Array.from(articleFields.children).find(item => item.dataset.articleFields === row.dataset.articleId).querySelector('input');
			const originalCategory = row.dataset.articleCategory;
			const assign = categoryId => {
				row.dataset.articleCategory = categoryId;
				input.value = categoryId;
				input.disabled = categoryId === originalCategory;
			};
			if (Object.hasOwn(articleDraft[row.dataset.articleId] || {}, 'ProductTypeId')) assign(String(articleDraft[row.dataset.articleId].ProductTypeId));
			row.addEventListener('dragstart', event => {
				draggedArticle = {row, assign};
				event.dataTransfer.effectAllowed = 'move';
				event.dataTransfer.setData('text/plain', row.dataset.articleId);
			});
			row.addEventListener('dragend', () => {
				draggedArticle = null;
				tree.querySelectorAll('[data-drop]').forEach(item => item.removeAttribute('data-drop'));
			});
		});
		tree.addEventListener('dragover', event => {
			const target = event.target.closest('.fremeo-tree-row');
			if (!draggedArticle || !target || !tree.contains(target)) return;
			event.preventDefault();
			event.dataTransfer.dropEffect = 'move';
			target.dataset.drop = 'true';
		});
		tree.addEventListener('dragleave', event => {
			const target = event.target.closest('.fremeo-tree-row');
			if (target && !target.contains(event.relatedTarget)) target.removeAttribute('data-drop');
		});
		tree.addEventListener('drop', event => {
			const target = event.target.closest('.fremeo-tree-row');
			if (!draggedArticle || !target || !tree.contains(target)) return;
			event.preventDefault();
			target.removeAttribute('data-drop');
			draggedArticle.assign(target.dataset.id);
			filterArticles();
		});
		const title = id => categories[id].LANGUAGE?.D?.DE?.Title || id;
		const parent = id => String(categories[id].ParentId || '');
		const field = (id, index, value) => {
			const container = Array.from(fields.children).find(item => item.dataset.categoryFields === id);
			const input = container.querySelectorAll(':scope > input')[index];
			input.disabled = false;
			input.value = value;
		};
		const attributeField = (id, attributeId, index, value) => {
			const category = Array.from(fields.children).find(item => item.dataset.categoryFields === id);
			const wrapper = Array.from(category.querySelectorAll('[data-category-attribute-fields]')).find(item => item.dataset.categoryAttributeFields === attributeId);
			if (!wrapper) return;
			const input = wrapper.querySelectorAll(':scope > input')[index];
			input.disabled = false;
			input.value = value;
		};
		const propertyField = (id, attributeId, propertyId, index, value) => {
			const category = Array.from(fields.children).find(item => item.dataset.categoryFields === id);
			const attribute = Array.from(category.querySelectorAll('[data-category-attribute-fields]')).find(item => item.dataset.categoryAttributeFields === attributeId);
			const wrapper = attribute && Array.from(attribute.querySelectorAll('[data-category-property-fields]')).find(item => item.dataset.categoryPropertyFields === propertyId);
			if (!wrapper) return;
			const input = wrapper.querySelectorAll(':scope > input')[index];
			input.disabled = false;
			input.value = value;
		};
		const record = (id, property, value) => {
			if (property === 'Active') categories[id].Active = value;
			if (property === 'ParentId') categories[id].ParentId = value;
			if (property === 'Title') {
				categories[id].LANGUAGE ||= {D: {}};
				categories[id].LANGUAGE.D ||= {};
				categories[id].LANGUAGE.D.DE ||= {};
				categories[id].LANGUAGE.D.DE.Title = value;
			}
			field(id, {Active: 0, ParentId: 1, Title: 2}[property], value);
		};
		Object.entries(draft).forEach(([id, value]) => {
			if (value === '__DELETE__' || value === null || value?.Active == -2) {
				if (categories[id]) {
					delete categories[id];
					fields.querySelectorAll('div[data-category-fields]').forEach(item => {
						if (item.dataset.categoryFields === id) item.querySelectorAll('input').forEach(input => { input.disabled = true; });
					});
					field(id, 3, '__DELETE__');
				}
				return;
			}
			if (!categories[id]) categories[id] = {};
			if (Object.hasOwn(value, 'Active')) record(id, 'Active', value.Active);
			if (Object.hasOwn(value, 'ParentId')) record(id, 'ParentId', value.ParentId);
			if (value.LANGUAGE?.D?.DE && Object.hasOwn(value.LANGUAGE.D.DE, 'Title')) record(id, 'Title', value.LANGUAGE.D.DE.Title);
			Object.entries(value.ATTRIBUTE?.D || {}).forEach(([attributeId, change]) => {
				categories[id].ATTRIBUTE ||= {D: {}};
				categories[id].ATTRIBUTE.D ||= {};
				if (change === '__DELETE__') {
					delete categories[id].ATTRIBUTE.D[attributeId];
					attributeField(id, attributeId, 1, '__DELETE__');
				} else {
					categories[id].ATTRIBUTE.D[attributeId] ||= {};
					if (Object.hasOwn(change, 'Active')) {
						if (change.Active === '') delete categories[id].ATTRIBUTE.D[attributeId].Active;
						else categories[id].ATTRIBUTE.D[attributeId].Active = change.Active;
						attributeField(id, attributeId, 0, change.Active);
					}
					Object.entries(change.PROPERTY?.D || {}).forEach(([propertyId, propertyChange]) => {
						const attribute = categories[id].ATTRIBUTE.D[attributeId];
						attribute.PROPERTY ||= {D: {}};
						attribute.PROPERTY.D ||= {};
						if (propertyChange === '__DELETE__' || propertyChange === null) {
							delete attribute.PROPERTY.D[propertyId];
							propertyField(id, attributeId, propertyId, 1, '__DELETE__');
						} else if (Object.hasOwn(propertyChange, 'Required')) {
							attribute.PROPERTY.D[propertyId] ||= {};
							if (propertyChange.Required === '') delete attribute.PROPERTY.D[propertyId].Required;
							else attribute.PROPERTY.D[propertyId].Required = propertyChange.Required;
							propertyField(id, attributeId, propertyId, 0, propertyChange.Required);
						}
					});
				}
			});
		});
		const inheritedAttributes = id => {
			const result = {};
			const seen = new Set([id]);
			for (let current = parent(id); current && categories[current] && !seen.has(current); current = parent(current)) {
				seen.add(current);
				Object.entries(categories[current].ATTRIBUTE?.D || {}).forEach(([attributeId, value]) => {
					result[attributeId] ||= {source: current};
					if (!Object.hasOwn(result[attributeId], 'Active') && Object.hasOwn(value, 'Active')) result[attributeId].Active = value.Active;
				});
			}
			return result;
		};
		const inheritedRequired = (id, attributeId, propertyId) => {
			const seen = new Set([id]);
			for (let current = parent(id); current && categories[current] && !seen.has(current); current = parent(current)) {
				seen.add(current);
				const property = categories[current].ATTRIBUTE?.D?.[attributeId]?.PROPERTY?.D?.[propertyId];
				if (property && Object.hasOwn(property, 'Required')) return String(property.Required);
			}
			return String(attributes[attributeId]?.PROPERTY?.D?.[propertyId]?.Required ?? '0');
		};
		const renderAttributes = () => {
			const inherited = inheritedAttributes(settingsId);
			const ids = new Set([...Object.keys(inherited), ...Object.keys(settingsAttributes)]);
			attributeRows.replaceChildren();
			Array.from(ids).sort((a, b) => (attributes[a]?.LANGUAGE?.D?.DE?.Title || a).localeCompare(attributes[b]?.LANGUAGE?.D?.DE?.Title || b, 'de')).forEach(id => {
				const row = document.createElement('div');
				row.className = 'border rounded p-1 mb-1';
				const heading = document.createElement('div');
				heading.className = 'text-break';
				heading.textContent = (attributes[id]?.LANGUAGE?.D?.DE?.Title || id) + ' (' + id + ')';
				const origin = document.createElement('small');
				origin.className = 'text-body-secondary d-block';
				origin.textContent = inherited[id] ? attributeLabels.inherited + ': ' + title(inherited[id].source) : attributeLabels.own;
				row.append(heading, origin);
				if (attributes[id]) {
					const select = document.createElement('select');
					select.className = 'form-select form-select-sm mt-1';
					select.setAttribute('aria-label', heading.textContent);
					const inheritedActive = inherited[id]?.Active ?? attributes[id].Active ?? '1';
					select.add(new Option(attributeLabels.inherit + ' (' + (String(inheritedActive) === '0' ? attributeLabels.disabled : attributeLabels.enabled) + ')', ''));
					select.add(new Option(attributeLabels.enabled, '1'));
					select.add(new Option(attributeLabels.disabled, '0'));
					select.value = Object.hasOwn(settingsAttributes[id] || {}, 'Active') ? String(settingsAttributes[id].Active) : '';
					select.addEventListener('change', () => {
						settingsAttributes[id] ||= {};
						if (select.value === '') {
							delete settingsAttributes[id].Active;
							settingsReset.add(id);
						} else {
							settingsAttributes[id].Active = select.value;
							settingsReset.delete(id);
						}
					});
					row.append(select);
					Object.entries(attributes[id].PROPERTY?.D || {}).forEach(([propertyId, property]) => {
						const propertyRow = document.createElement('div');
						propertyRow.className = 'ms-2 mt-1';
						const propertyLabel = document.createElement('label');
						propertyLabel.className = 'form-label mb-0';
						propertyLabel.textContent = (property.LANGUAGE?.D?.DE?.Title || propertyId) + ' (' + propertyId + ') – ' + attributeLabels.required;
						const required = document.createElement('select');
						required.className = 'form-select form-select-sm';
						required.setAttribute('aria-label', propertyLabel.textContent);
						const inheritedValue = inheritedRequired(settingsId, id, propertyId);
						required.add(new Option(attributeLabels.requiredInherit + ' (' + (inheritedValue === '1' ? attributeLabels.requiredYes : attributeLabels.requiredNo) + ')', ''));
						required.add(new Option(attributeLabels.requiredYes, '1'));
						required.add(new Option(attributeLabels.requiredNo, '0'));
						const localProperty = settingsAttributes[id]?.PROPERTY?.D?.[propertyId];
						required.value = Object.hasOwn(localProperty || {}, 'Required') ? String(localProperty.Required) : '';
						required.addEventListener('change', () => {
							settingsAttributes[id] ||= {};
							settingsAttributes[id].PROPERTY ||= {D: {}};
							settingsAttributes[id].PROPERTY.D ||= {};
							const properties = settingsAttributes[id].PROPERTY.D;
							properties[propertyId] ||= {};
							if (required.value === '') {
								delete properties[propertyId].Required;
								if (!Object.keys(properties[propertyId]).length) delete properties[propertyId];
								if (!Object.keys(properties).length) delete settingsAttributes[id].PROPERTY;
								settingsReset.add(id);
							} else {
								properties[propertyId].Required = required.value;
							}
						});
						propertyLabel.append(required);
						propertyRow.append(propertyLabel);
						row.append(propertyRow);
					});
					if (!inherited[id] && Object.hasOwn(settingsAttributes, id)) {
						const remove = document.createElement('button');
						remove.type = 'button';
						remove.className = 'btn btn-outline-danger btn-sm mt-1';
						remove.textContent = attributeLabels.remove;
						remove.addEventListener('click', () => { delete settingsAttributes[id]; renderAttributes(); });
						row.append(remove);
					}
				}
				attributeRows.append(row);
			});
			attributeSelect.replaceChildren();
			Object.keys(attributes).filter(id => attributes[id].Section === 'ARTICLE' && Number(attributes[id].Active) === 1 && !ids.has(id)).sort((a, b) => (attributes[a].LANGUAGE?.D?.DE?.Title || a).localeCompare(attributes[b].LANGUAGE?.D?.DE?.Title || b, 'de')).forEach(id => {
				attributeSelect.add(new Option(attributes[id].LANGUAGE?.D?.DE?.Title || id, id));
			});
			document.getElementById('categoryAttributeAdd').disabled = !attributeSelect.options.length;
		};
		const applyAttributes = () => {
			const inherited = inheritedAttributes(settingsId);
			settingsReset.forEach(id => {
				if (inherited[id] && settingsAttributes[id] && !Object.keys(settingsAttributes[id]).length) delete settingsAttributes[id];
			});
			settingsReset.clear();
			const original = baseline[settingsId]?.ATTRIBUTE?.D || {};
			const container = Array.from(fields.children).find(item => item.dataset.categoryFields === settingsId);
			container.querySelectorAll('[data-category-attribute-fields] input').forEach(input => { input.disabled = true; });
			new Set([...Object.keys(original), ...Object.keys(settingsAttributes)]).forEach(id => {
				if (!Object.hasOwn(settingsAttributes, id)) {
					if (Object.hasOwn(original, id)) attributeField(settingsId, id, 1, '__DELETE__');
				} else if (!Object.hasOwn(original, id)) {
					attributeField(settingsId, id, 0, settingsAttributes[id].Active ?? '');
				} else if ((original[id].Active ?? '') !== (settingsAttributes[id].Active ?? '')) {
					attributeField(settingsId, id, 0, settingsAttributes[id].Active ?? '');
				}
				if (!Object.hasOwn(settingsAttributes, id)) return;
				const oldProperties = original[id]?.PROPERTY?.D || {};
				const newProperties = settingsAttributes[id].PROPERTY?.D || {};
				new Set([...Object.keys(oldProperties), ...Object.keys(newProperties)]).forEach(propertyId => {
					if (!attributes[id]?.PROPERTY?.D?.[propertyId]) return;
					if (!Object.hasOwn(newProperties, propertyId)) {
						if (Object.hasOwn(oldProperties, propertyId)) propertyField(settingsId, id, propertyId, 1, '__DELETE__');
					} else if ((oldProperties[propertyId]?.Required ?? '') !== (newProperties[propertyId].Required ?? '')) {
						propertyField(settingsId, id, propertyId, 0, newProperties[propertyId].Required ?? '');
					}
				});
			});
			categories[settingsId].ATTRIBUTE = {D: structuredClone(settingsAttributes)};
		};
		document.getElementById('categoryAttributeAdd').addEventListener('click', () => {
			if (attributeSelect.value) {
				settingsAttributes[attributeSelect.value] = {Active: '1'};
				renderAttributes();
			}
		});
		document.getElementById('categorySettingsCancel').addEventListener('click', () => settingsDialog.close());
		document.getElementById('categorySettingsApply').addEventListener('click', applyAttributes);
		document.getElementById('categorySettingsOk').addEventListener('click', () => { applyAttributes(); settingsDialog.close(); });
		const nextId = () => {
			let id;
			do {
				let crc = -1;
				for (const character of String(timestamp = Math.max(Date.now(), timestamp + 1))) {
					crc ^= character.charCodeAt(0);
					for (let bit = 0; bit < 8; bit++) crc = (crc >>> 1) ^ (-(crc & 1) & 0xEDB88320);
				}
				id = String((crc ^ -1) >>> 0);
			} while (categories[id] || initial.has(id));
			return id;
		};
		const validMove = (id, target) => {
			if (id === 'main') return false;
			if (target === '') return true;
			if (!categories[target]) return false;
			const visited = new Set();
			for (let current = target; current; current = categories[current] ? parent(current) : '') {
				if (current === id || visited.has(current)) return false;
				visited.add(current);
			}
			return true;
		};
		const move = (id, target) => {
			if (!validMove(id, target)) { errorBox.textContent = labels.moveError; errorBox.hidden = false; return; }
			record(id, 'ParentId', target);
			render(target);
		};
		const render = (expandId = null) => {
			tree.querySelectorAll('[role=treeitem][aria-expanded]').forEach(item => {
				const id = item.querySelector(':scope > .fremeo-tree-row').dataset.id;
				if (item.getAttribute('aria-expanded') === 'true') expanded.add(id); else expanded.delete(id);
			});
			if (expandId !== null) expanded.add(expandId);
			const nodes = Object.keys(categories).map(id => ({
				id, parentId: id === 'main' || !parent(id) ? null : parent(id),
				label: title(id) + (String(categories[id].Active ?? '1') === '0' ? ' (' + labels.inactiveMarker + ')' : '')
			}));
			window.FremeoTree.mount(tree, nodes, {
				selected, expanded: Array.from(expanded), locale: 'de',
				expandLabel: labels.expand, collapseLabel: labels.collapse, menuLabel: labels.menu,
				draggable: node => node.id !== 'main',
				menu: node => [
					{id: 'open', label: labels.open},
					{id: 'new', label: labels.new},
					...(node.id === 'main' ? [{id: 'newRoot', label: labels.newRoot}] : []),
					{id: 'rename', label: labels.rename},
					{id: 'move', label: labels.move, disabled: node.id === 'main'},
					{id: 'active', label: Number(categories[node.id].Active) ? labels.inactive : labels.active, disabled: node.id === 'main'},
					{id: 'settings', label: attributeLabels.settings},
					{id: 'delete', label: labels.delete, disabled: node.id === 'main'}
				]
			});
		};
		tree.addEventListener('fremeo-tree-select', event => {
			selected = event.detail.node.id;
			filterArticles();
		});
		allArticles.addEventListener('click', () => {
			selected = null;
			filterArticles();
			render();
		});
		tree.addEventListener('fremeo-tree-move', event => move(event.detail.node.id, event.detail.parent.id));
		tree.addEventListener('fremeo-tree-action', event => {
			const id = event.detail.node.id;
			errorBox.hidden = true;
			switch (event.detail.action) {
				case 'open':
					render(id);
					break;
				case 'settings':
					settingsId = id;
					settingsAttributes = structuredClone(categories[id].ATTRIBUTE?.D || {});
					settingsReset = new Set();
					renderAttributes();
					settingsDialog.showModal();
					break;
				case 'new':
				case 'newRoot':
				case 'rename':
				case 'move':
				case 'delete':
					if ((event.detail.action === 'move' || event.detail.action === 'delete') && id === 'main') break;
					if (event.detail.action === 'delete' && Object.keys(categories).some(child => parent(child) === id)) {
						errorBox.textContent = labels.leafError;
						errorBox.hidden = false;
						break;
					}
					dialogAction = event.detail.action;
					dialogId = id;
					dialogParent = dialogAction === 'newRoot' ? '' : id;
					dialogSequence++;
					namePanel.hidden = !['new', 'newRoot', 'rename'].includes(dialogAction);
					idPanel.hidden = !['new', 'newRoot'].includes(dialogAction);
					movePanel.hidden = dialogAction !== 'move';
					deletePanel.hidden = dialogAction !== 'delete';
					nameInput.value = dialogAction === 'rename' ? title(id) : '';
					idInput.value = '';
					if (dialogAction === 'move') {
						targetInput.replaceChildren();
						targetInput.add(new Option(labels.rootLevel, ''));
						Object.keys(categories).filter(target => validMove(id, target)).sort((a, b) => title(a).localeCompare(title(b), 'de')).forEach(target => {
							targetInput.add(new Option(title(target) + ' (' + target + ')', target));
						});
						targetInput.value = parent(id);
					}
					dialog.showModal();
					if (!namePanel.hidden) nameInput.focus();
					else if (!movePanel.hidden) targetInput.focus();
					break;
				case 'active':
					if (id !== 'main') { record(id, 'Active', Number(categories[id].Active) ? '0' : '1'); render(); }
					break;
			}
		});
		document.getElementById('categoryDialogCancel').addEventListener('click', () => dialog.close());
		document.getElementById('categoryDialogOk').addEventListener('click', async () => {
			const id = dialogId;
			const action = dialogAction;
			const sequence = dialogSequence;
					if (['new', 'newRoot', 'rename'].includes(action) && !nameInput.value.trim()) {
				nameInput.focus();
				return;
			}
					if (['new', 'newRoot'].includes(action) && idInput.value.trim() && !/^[A-Za-z0-9_-]+$/.test(idInput.value.trim())) {
						idInput.reportValidity();
						return;
					}
			switch (action) {
					case 'new':
					case 'newRoot': {
					const name = nameInput.value.trim();
							const requestedId = idInput.value.trim();
							if (requestedId && categories[requestedId]) {
								errorBox.textContent = labels.idExists;
								errorBox.hidden = false;
								return;
							}
							const newId = requestedId || nextId();
					const url = new URL(location.href);
					url.searchParams.set('R[CategoryDraftId]', newId);
					try {
						document.getElementById('categoryDialogOk').disabled = true;
						const response = await fetch(url, {cache: 'no-store'});
						if (!response.ok) throw new Error('draft');
						const page = new DOMParser().parseFromString(await response.text(), 'text/html');
						const template = page.getElementById('categoryNewFields');
						const content = template?.content.firstElementChild;
						if (!content || content.dataset.categoryFields !== newId) throw new Error('draft');
						if (!dialog.open || sequence !== dialogSequence) break;
						fields.append(content);
						content.querySelectorAll('input').forEach(input => { input.disabled = true; });
						categories[newId] = {};
						record(newId, 'Active', '1');
						record(newId, 'ParentId', dialogParent);
						record(newId, 'Title', name.trim());
						dialog.close();
						render(dialogParent || null);
					} catch (error) {
						console.error(error);
						errorBox.textContent = labels.draftError;
						errorBox.hidden = false;
					} finally {
						document.getElementById('categoryDialogOk').disabled = false;
					}
					break;
				}
				case 'rename':
					record(id, 'Title', nameInput.value.trim());
					dialog.close();
					render();
					break;
				case 'move':
					move(id, targetInput.value);
					dialog.close();
					break;
				case 'delete':
					if (selected === id) { selected = null; filterArticles(); }
					delete categories[id];
					const container = Array.from(fields.children).find(item => item.dataset.categoryFields === id);
					container.querySelectorAll('input').forEach(input => { input.disabled = true; });
					field(id, 3, '__DELETE__');
					dialog.close();
					render();
					break;
			}
		});
		render();
	};
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize, {once: true});
	else initialize();
	})();
	{/literal}
	</script>
{/block}

{block name="inner_footer"}
	<div class="bg-body-tertiary border-top p-2 d-flex flex-wrap gap-2">
		<button type="submit" form="categoryForm" class="btn btn-primary btn-sm">{i18n key="category_save"}</button>
		<a class="btn btn-outline-secondary btn-sm" href="?R[Page]=admin__categorie.list&amp;R[ModuleId]=fremeo/shop">{i18n key="category_cancel"}</a>
	</div>
{/block}
