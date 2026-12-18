{block name="inner_body"}
	{capture assign="windowTitle"}{i18n key="attribute_edit_title"}{/capture}
	{capture assign="windowClose"}{i18n key="attribute_close"}{/capture}
	{capture assign="windowContent"}
		<div id="attributeError" class="alert alert-danger" role="alert" hidden></div>
		<form id="attributeDialogForm">
		<div id="attributeFields"></div>
		<div id="attributeProperties">
			<h3 class="h6 mt-3">{i18n key="attribute_properties"}</h3>
			<div id="propertyFields"></div>
			<button type="button" class="btn btn-outline-primary btn-sm" id="addProperty">{i18n key="attribute_property_new"}</button>
		</div>
		</form>
	{/capture}
	{capture assign="windowOk"}
		<button type="button" class="btn btn-primary btn-sm" id="attributeSave">{i18n key="attribute_ok"}</button>
	{/capture}
	{capture assign="windowCancel"}
		<button type="button" class="btn btn-outline-secondary btn-sm" id="attributeCancel">{i18n key="attribute_cancel"}</button>
	{/capture}
	{capture assign="windowApply"}
		<button type="button" class="btn btn-outline-primary btn-sm" id="attributeApply">{i18n key="attribute_apply"}</button>
	{/capture}
	<h1 class="h4">{i18n key="attribute_list_title"}</h1>
	<div id="attributeListError" class="alert alert-danger" role="alert" hidden></div>
	<div id="attributeTabs" class="nav nav-tabs mb-3" role="tablist" aria-label="{i18n key='attribute_section'}"></div>
	<label for="attributeSearch" class="form-label">{i18n key="attribute_search"}</label>
	<div class="mb-3">{input p=['type' => 'search', 'id' => 'attributeSearch', 'name' => 'R[AttributeSearch]']}</div>
	<form id="attributeListForm">
	<div class="table-responsive">
		<table class="table table-striped">
			<thead><tr><th>{i18n key="attribute_active"}</th><th>ID</th><th>{i18n key="attribute_name"}</th><th>{i18n key="attribute_role"}</th><th></th></tr></thead>
			<tbody id="attributeRows"></tbody>
		</table>
	</div>
	</form>
	<button type="button" class="btn btn-primary btn-sm" id="newAttribute">{i18n key="attribute_new"}</button>
	{include file="include/window.tpl" windowId="attributeWindow" windowTitle=$windowTitle windowClose=$windowClose windowContent=$windowContent windowOk=$windowOk windowCancel=$windowCancel windowApply=$windowApply}
	<template id="attributeInputText">{input p=['type' => 'text', 'name' => 'D[ATTRIBUTE][D][template][Text]']}</template>
	<template id="attributeInputNumber">{input p=['type' => 'number', 'name' => 'D[ATTRIBUTE][D][template][Sort]']}</template>
	<template id="attributeInputTextarea">{input p=['type' => 'textarea', 'name' => 'D[ATTRIBUTE][D][template][Description]']}</template>
	<template id="attributeInputCheckbox">{input p=['type' => 'checkbox', 'name' => 'D[ATTRIBUTE][D][template][Active]', 'value' => 0]}</template>
	<template id="attributeInputSelect">{input p=['type' => 'select', 'name' => 'D[ATTRIBUTE][D][template][FieldType]', 'option' => $D.R.AttributeFieldTypes|default:[], 'value' => '']}</template>
	<template id="attributeInputSection">{input p=['type' => 'select', 'name' => 'D[ATTRIBUTE][D][template][Section]', 'option' => $D.R.AttributeSections|default:[], 'value' => '']}</template>
	<template id="attributeInputRole">{input p=['type' => 'select', 'name' => 'D[ATTRIBUTE][D][template][Role]', 'option' => $D.R.AttributeRoles|default:[], 'value' => '']}</template>
	{$languages = json_decode($D.SETTING.D['Language'].Value|default:'{}', true)}
	{if !$languages}{$languages = ['DE' => ['Active' => 1]]}{/if}
	<script type="application/json" id="attributeData">{json_encode($D.ATTRIBUTE.D|default:[], 15) nofilter}</script>
	<script type="application/json" id="attributeLanguages">{json_encode($languages, 15) nofilter}</script>
	<div id="attributeConfig" hidden
		data-name="{i18n key="attribute_name"}" data-description="{i18n key="attribute_description"}" data-active="{i18n key="attribute_active"}"
		data-sort="{i18n key="attribute_sort"}" data-type="{i18n key="attribute_type"}" data-i18n="{i18n key="attribute_i18n"}" data-required="{i18n key="attribute_required"}"
		data-min="{i18n key="attribute_item_min"}" data-max="{i18n key="attribute_item_max"}" data-enum="{i18n key="attribute_enum"}"
		data-edit="{i18n key="attribute_edit"}" data-delete="{i18n key="attribute_delete"}" data-confirm="{i18n key="attribute_delete_confirm"}"
		data-error="{i18n key="attribute_error"}" data-id-hint="{i18n key="attribute_id_hint"}" data-copy-id="{i18n key='attribute_copy_id'}"></div>
	<div id="attributeSectionConfig" hidden data-section="{i18n key='attribute_section'}" data-role="{i18n key='attribute_role'}" data-unsorted="{i18n key='attribute_unsorted'}"></div>
	<script>
	{literal}
	(() => {
		const config = document.getElementById('attributeConfig').dataset;
		const sectionConfig = document.getElementById('attributeSectionConfig').dataset;
		const tabs = document.getElementById('attributeTabs');
		let selectedSection = null;
		const dialog = document.getElementById('attributeWindow');
		const fields = document.getElementById('attributeFields');
		const properties = document.getElementById('propertyFields');
		const rows = document.getElementById('attributeRows');
		const search = document.getElementById('attributeSearch');
		const error = document.getElementById('attributeError');
		const listError = document.getElementById('attributeListError');
		const listForm = document.getElementById('attributeListForm');
		const dialogForm = document.getElementById('attributeDialogForm');
		const deleted = new Set();
		const activeFields = new Map();
		const languages = Object.entries(JSON.parse(document.getElementById('attributeLanguages').textContent)).filter(([, value]) => value.Active).map(([id]) => id);
		let attributes = JSON.parse(document.getElementById('attributeData').textContent);
		let current = '', sequence = 0, inputSequence = 0, pending = false;
		let timestamp = Date.now();
		const nextId = used => {
			let id;
			do {
				let crc = -1;
				for (const character of String(timestamp = Math.max(Date.now(), timestamp + 1))) {
					crc ^= character.charCodeAt(0);
					for (let bit = 0; bit < 8; bit++) crc = (crc >>> 1) ^ (-(crc & 1) & 0xEDB88320);
				}
				id = String((crc ^ -1) >>> 0);
			} while (used.has(id));
			return id;
		};
		const element = (tag, text, className) => {
			const node = document.createElement(tag);
			if (text !== null) node.textContent = text;
			if (className) node.className = className;
			return node;
		};
		const field = (parent, label, name, value, type = 'text') => {
			const wrapper = element('label', label, 'd-block mb-2');
			const template = document.getElementById('attributeInput' + type[0].toUpperCase() + type.slice(1));
			const content = template.content.cloneNode(true);
			const input = content.querySelector(type === 'checkbox' ? 'input[type=checkbox]' : 'input, select, textarea');
			const identified = content.querySelector('[id]');
			if (identified) {
				const oldId = identified.id;
				identified.id = oldId + '_' + (++inputSequence);
				if (type === 'checkbox') ['onclick', 'onchange'].forEach(event => input.setAttribute(event, input.getAttribute(event).replaceAll(oldId, identified.id)));
			}
			if (input.tagName === 'SELECT') {
				if (!Array.from(input.options).some(option => option.value === '')) input.add(new Option('---', ''), 0);
				if (value && !Array.from(input.options).some(option => option.value === value)) input.add(new Option(value, value));
				input.value = value || '';
				input.defaultValue = input.value;
			} else {
				if (type === 'checkbox') {
					input.checked = input.defaultChecked = Number(value) === 1;
					identified.value = input.checked ? '1' : '0';
				}
				else input.value = value ?? '';
			}
			const namedInput = type === 'checkbox' ? identified : input;
			if (name) {
				namedInput.name = name;
				namedInput.dataset.patternName = name;
			}
			else namedInput.removeAttribute('name');
			if (type !== 'checkbox' && input.tagName !== 'SELECT') input.defaultValue = input.value;
			wrapper.append(content);
			parent.append(wrapper);
			return input;
		};
		const idField = (parent, id, isNew) => {
			const input = field(parent, 'ID', '', id);
			input.readOnly = !isNew;
			if (isNew) input.placeholder = config.idHint;
			return input;
		};
		const makeFields = (parent, data, path, property = false) => {
			field(parent, config.active, path + '[Active]', data.Active, 'checkbox');
			field(parent, config.sort, path + '[Sort]', data.Sort, 'number');
			if (property) {
				field(parent, config.type, path + '[FieldType]', data.FieldType, 'select');
				field(parent, config.i18n, path + '[I18n]', data.I18n, 'checkbox');
				field(parent, config.required, path + '[Required]', data.Required, 'checkbox');
				field(parent, config.enum, path + '[Enum]', data.Enum, 'textarea');
			} else {
				field(parent, config.min, path + '[ItemMin]', data.ItemMin, 'number');
				field(parent, sectionConfig.section, path + '[Section]', data.Section, 'section');
				field(parent, sectionConfig.role, path + '[Role]', data.Role, 'role');
				field(parent, config.max, path + '[ItemMax]', data.ItemMax, 'number');
			}
			for (const language of languages) {
				const value = data.LANGUAGE?.D?.[language] || {};
				field(parent, config.name + ' ' + language, path + '[LANGUAGE][D][' + language + '][Title]', value.Title);
				field(parent, config.description + ' ' + language, path + '[LANGUAGE][D][' + language + '][Description]', value.Description, 'textarea');
				if (property) field(parent, config.enum + ' ' + language, path + '[LANGUAGE][D][' + language + '][Enum]', value.Enum, 'textarea');
			}
		};
		const attributePath = () => 'D[ATTRIBUTE][D][' + (current || '__new_attribute__') + ']';
		const addProperty = (id, value, isNew = false) => {
			const section = element('section', null, 'border rounded p-2 mb-2');
			section.dataset.id = id;
			if (isNew) section.dataset.new = '1';
			idField(section, isNew ? '' : id, isNew).classList.add('property-id');
			const controls = element('div', null);
			makeFields(controls, value, attributePath() + '[PROPERTY][D][' + id + ']', true);
			section.append(controls);
			const remove = element('button', config.delete, 'btn btn-outline-danger btn-sm');
			remove.type = 'button';
			remove.addEventListener('click', () => {
				if (!confirm(config.confirm)) return;
				if (isNew) section.remove();
				else {
					section.dataset.deleted = '1';
					section.hidden = true;
					section.querySelectorAll('input, select, textarea').forEach(input => input.disabled = true);
				}
			});
			section.append(remove);
			properties.append(section);
		};
		const open = id => {
			current = id;
			const data = attributes[id] || {Active: 1};
			fields.replaceChildren();
			properties.replaceChildren();
			error.hidden = true;
			idField(fields, id, id === '').id = 'attributeId';
			makeFields(fields, data, attributePath());
			for (const [propertyId, property] of Object.entries(data.PROPERTY?.D || {})) addProperty(propertyId, property);
			dialog.showModal();
		};
		const render = () => {
			const sections = [...new Set(Object.values(attributes).map(data => data.Section || ''))].sort();
			if (!sections.includes(selectedSection)) selectedSection = sections[0] ?? null;
			tabs.replaceChildren();
			for (const section of sections) {
				const tab = element('button', section || sectionConfig.unsorted, 'nav-link' + (section === selectedSection ? ' active' : ''));
				tab.type = 'button';
				tab.setAttribute('role', 'tab');
				tab.setAttribute('aria-selected', String(section === selectedSection));
				tab.onclick = () => { selectedSection = section; render(); };
				tabs.append(tab);
			}
			rows.replaceChildren();
			const query = search.value.toLocaleLowerCase();
			for (const [id, data] of Object.entries(attributes).sort(([a, first], [b, second]) =>
				(Number(first.Sort == null || first.Sort === '') - Number(second.Sort == null || second.Sort === ''))
				|| (Number(first.Sort) - Number(second.Sort))
				|| (first.LANGUAGE?.D?.DE?.Title || a).localeCompare(second.LANGUAGE?.D?.DE?.Title || b, 'de')
				|| a.localeCompare(b, 'de'))) {
				const titles = Object.values(data.LANGUAGE?.D || {}).map(value => value.Title || '');
				const row = rows.insertRow();
				if (deleted.has(id)) row.dataset.deleted = '1';
				row.hidden = deleted.has(id) || (data.Section || '') !== selectedSection || ![id, ...titles].some(value => value.toLocaleLowerCase().includes(query));
				const activeCell = row.insertCell();
				let active = activeFields.get(id);
				if (!active || active.querySelector('input[type=hidden]').getAttribute('ischanged') !== '1') {
					active = element('div', null);
					const checkbox = field(active, '', 'D[ATTRIBUTE][D][' + id + '][Active]', data.Active, 'checkbox');
					checkbox.setAttribute('aria-label', config.active + ' ' + (data.LANGUAGE?.D?.DE?.Title || id));
					activeFields.set(id, active);
				}
				active.querySelectorAll('input').forEach(input => input.disabled = deleted.has(id));
				activeCell.append(active);
				const copy = element('button', null, 'btn btn-link btn-sm p-0');
				copy.type = 'button';
				copy.title = id;
				copy.setAttribute('aria-label', config.copyId + ': ' + id);
				const copyIcon = element('i', null, 'fa-regular fa-copy');
				copyIcon.setAttribute('aria-hidden', 'true');
				copy.append(copyIcon);
				copy.onclick = async () => {
					try {
						await navigator.clipboard.writeText(id);
					} catch {
						const input = document.createElement('textarea');
						input.value = id;
						input.style.position = 'fixed';
						input.style.opacity = '0';
						document.body.append(input);
						input.select();
						document.execCommand('copy');
						input.remove();
						copy.focus();
					}
				};
				row.insertCell().append(copy);
				row.insertCell().textContent = data.LANGUAGE?.D?.DE?.Title || titles[0] || '';
				row.insertCell().textContent = data.Role || '';
				const actions = row.insertCell();
				actions.className = 'text-end';
				const edit = element('button', null, 'btn btn-outline-primary btn-sm me-1');
				edit.type = 'button';
				edit.title = config.edit;
				edit.setAttribute('aria-label', config.edit);
				const editIcon = element('i', null, 'fa-solid fa-pen');
				editIcon.setAttribute('aria-hidden', 'true');
				edit.append(editIcon);
				edit.onclick = () => open(id);
				const remove = element('button', null, 'btn btn-outline-danger btn-sm');
				remove.type = 'button';
				remove.title = config.delete;
				remove.setAttribute('aria-label', config.delete);
				const removeIcon = element('i', null, 'fa-solid fa-trash');
				removeIcon.setAttribute('aria-hidden', 'true');
				remove.append(removeIcon);
				remove.onclick = () => { if (confirm(config.confirm)) {
					deleted.add(id);
					render();
				} };
				actions.append(edit, remove);
			}
		};
		const save = async (id, form, close, listSave = false) => {
			if (pending) return;
			pending = true;
			document.querySelectorAll('#attributeWindow button, #newAttribute, #attributeSearch, #attributeRows button, #attributeRows input[type=checkbox], #attributeListSave').forEach(control => control.disabled = true);
			error.hidden = true;
			listError.hidden = true;
			try {
				form.append('R[ACTION]', 'save');
				form.append('R[AttributeId]', id || '__new_attribute__');
				const response = await fetch('?R[Page]=admin__attribute.list&R[ModuleId]=fremeo/shop', {method: 'POST', body: form});
				const result = await response.json();
				if (!response.ok || result.error) throw new Error(config.error);
				attributes = result.attributes;
				if (listSave) { deleted.clear(); activeFields.clear(); }
				else {
					current = result.id;
					activeFields.forEach((active, attributeId) => {
						const hidden = active.querySelector('input[type=hidden]');
						if (hidden.getAttribute('ischanged') !== '1' || !attributes[attributeId]) return;
						const checkbox = active.querySelector('input[type=checkbox]');
						checkbox.defaultChecked = Number(attributes[attributeId].Active) === 1;
						hidden.setAttribute('ischanged', checkbox.checked === checkbox.defaultChecked ? '0' : '1');
					});
				}
				render();
				if (dialog.open) {
					if (close) dialog.close();
					else {
						const saved = attributes[current];
						fields.replaceChildren(); properties.replaceChildren();
						idField(fields, current, false).id = 'attributeId';
						makeFields(fields, saved, attributePath());
						for (const [propertyId, property] of Object.entries(saved.PROPERTY?.D || {})) addProperty(propertyId, property);
					}
				}
			} catch (failure) {
				const target = dialog.open ? error : listError;
				target.textContent = failure.message || config.error;
				target.hidden = false;
			} finally {
				pending = false;
				document.querySelectorAll('#attributeWindow button, #newAttribute, #attributeSearch, #attributeRows button, #attributeRows input[type=checkbox], #attributeListSave').forEach(control => control.disabled = false);
			}
		};
		let closeDialog = false;
		const submit = close => {
			const usedAttributes = new Set(Object.keys(attributes));
			const id = current || document.getElementById('attributeId').value || nextId(usedAttributes);
			const usedProperties = new Set(Object.keys(attributes[current]?.PROPERTY?.D || {}));
			const sections = Array.from(properties.querySelectorAll('section'));
			const chosen = sections.filter(section => section.dataset.new).map(section => section.querySelector('.property-id').value).filter(Boolean);
			if (!/^[A-Za-z0-9_-]+$/.test(id) || (!current && usedAttributes.has(id))
				|| chosen.some(value => !/^[A-Za-z0-9_-]+$/.test(value) || usedProperties.has(value))
				|| new Set(chosen).size !== chosen.length) {
				error.textContent = config.error;
				error.hidden = false;
				return;
			}
			chosen.forEach(value => usedProperties.add(value));
			const source = attributePath();
			const target = 'D[ATTRIBUTE][D][' + id + ']';
			fields.querySelectorAll('[name^="D[ATTRIBUTE]"]').forEach(input => {
				input.name = target + input.dataset.patternName.slice(source.length);
				if (!current) input.setAttribute('ischanged', '1');
			});
			sections.forEach(section => {
				const propertyId = section.dataset.new ? (section.querySelector('.property-id').value || nextId(usedProperties)) : section.dataset.id;
				usedProperties.add(propertyId);
				const propertyPath = source + '[PROPERTY][D][' + section.dataset.id + ']';
				const targetPath = target + '[PROPERTY][D][' + propertyId + ']';
				section.dataset.targetPath = targetPath;
				if (!section.dataset.deleted) section.querySelectorAll('[name^="D[ATTRIBUTE]"]').forEach(input => {
					input.name = targetPath + input.dataset.patternName.slice(propertyPath.length);
					if (section.dataset.new) input.setAttribute('ischanged', '1');
				});
			});
			dialogForm.dataset.attributeId = id;
			closeDialog = close;
			dialogForm.requestSubmit();
		};
		window.input_initializeForms(document);
		dialogForm.addEventListener('submit', event => {
			event.preventDefault();
			const form = new FormData(dialogForm);
			properties.querySelectorAll('section[data-deleted]').forEach(section => form.append(section.dataset.targetPath, '__DELETE__'));
			dialogForm.querySelectorAll('[ischanged="0"], [ischanged=""]').forEach(input => {
				if (!input.closest('[data-deleted]')) input.disabled = false;
			});
			save(dialogForm.dataset.attributeId, form, closeDialog);
		});
		document.getElementById('attributeCancel').onclick = () => { if (!pending) dialog.close(); };
		document.getElementById('attributeApply').onclick = () => submit(false);
		document.getElementById('attributeSave').onclick = () => submit(true);
		document.getElementById('addProperty').onclick = () => {
			let id;
			do { id = 'new_' + (++sequence); } while (Array.from(properties.children).some(section => section.dataset.id === id));
			addProperty(id, {Active: 1}, true);
		};
		document.getElementById('newAttribute').onclick = () => open('');
		listForm.addEventListener('submit', event => {
			event.preventDefault();
			const form = new FormData(listForm);
			listForm.querySelectorAll('[ischanged="0"], [ischanged=""]').forEach(input => {
				if (!input.closest('tr[data-deleted]')) input.disabled = false;
			});
			deleted.forEach(id => form.append('D[ATTRIBUTE][D][' + id + ']', '__DELETE__'));
			save('', form, true, true);
		});
		dialog.addEventListener('cancel', event => { if (pending) event.preventDefault(); });
		search.addEventListener('input', render);
		render();
	})();
	{/literal}
	</script>
{/block}

{block name="inner_footer"}
	<div class="bg-body-tertiary border-top p-2 d-flex flex-wrap gap-2">
		<button type="submit" form="attributeListForm" id="attributeListSave" class="btn btn-primary btn-sm">{i18n key="attribute_save"}</button>
		<a class="btn btn-outline-secondary btn-sm" href="?R[Page]=admin__attribute.list&amp;R[ModuleId]=fremeo/shop">{i18n key="attribute_cancel"}</a>
	</div>
{/block}
