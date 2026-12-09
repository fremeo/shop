{function name="navigation_fields" nodeId=""}
	<div data-navigation-fields="{$nodeId|escape}">
		{input p=['type' => 'hidden', 'id' => md5("navigation-active-{$nodeId}"), 'name' => "D[NAVIGATION_NODE][D][{$nodeId}][Active]", 'value' => $D.NAVIGATION_NODE.D[$nodeId].Active|default:'', 'ischanged' => 1]}
		{input p=['type' => 'hidden', 'id' => md5("navigation-parent-{$nodeId}"), 'name' => "D[NAVIGATION_NODE][D][{$nodeId}][ParentId]", 'value' => $D.NAVIGATION_NODE.D[$nodeId].ParentId|default:'', 'ischanged' => 1]}
		{input p=['type' => 'hidden', 'id' => md5("navigation-sort-{$nodeId}"), 'name' => "D[NAVIGATION_NODE][D][{$nodeId}][Sort]", 'value' => $D.NAVIGATION_NODE.D[$nodeId].Sort|default:'', 'ischanged' => 1]}
		{input p=['type' => 'hidden', 'id' => md5("navigation-title-{$nodeId}"), 'name' => "D[NAVIGATION_NODE][D][{$nodeId}][LANGUAGE][D][DE][Title]", 'value' => $D.NAVIGATION_NODE.D[$nodeId].LANGUAGE.D.DE.Title|default:'', 'ischanged' => 1]}
		{input p=['type' => 'hidden', 'id' => md5("navigation-delete-{$nodeId}"), 'name' => "D[NAVIGATION_NODE][D][{$nodeId}]", 'value' => '', 'ischanged' => 1]}
		{foreach $D.PRODUCT_TYPE.D|default:[] as $typeId => $type}
			<div data-navigation-type-fields="{$typeId|escape}">
				{input p=['type' => 'hidden', 'id' => md5("navigation-type-active-{$nodeId}-{$typeId}"), 'name' => "D[NAVIGATION_NODE][D][{$nodeId}][PRODUCT_TYPE][D][{$typeId}][Active]", 'value' => $D.NAVIGATION_NODE.D[$nodeId].PRODUCT_TYPE.D[$typeId].Active|default:'', 'ischanged' => 1]}
				{input p=['type' => 'hidden', 'id' => md5("navigation-type-delete-{$nodeId}-{$typeId}"), 'name' => "D[NAVIGATION_NODE][D][{$nodeId}][PRODUCT_TYPE][D][{$typeId}]", 'value' => '', 'ischanged' => 1]}
			</div>
		{/foreach}
	</div>
{/function}

{block name="inner_body"}
	<style>
		.fremeo-tree-row[data-drop-position="before"] { border-top: 2px solid var(--bs-primary); }
		.fremeo-tree-row[data-drop-position="after"] { border-bottom: 2px solid var(--bs-primary); }
	</style>
	<div id="navigationError" class="alert alert-danger" role="alert" hidden></div>
	{if $D.R.NavigationError|default:''}
		<div class="alert alert-danger" role="alert">{i18n key="navigation_hierarchy_error"}</div>
	{/if}
	<div class="row g-2 mx-0">
		<section class="col-md-6 border rounded p-2" aria-labelledby="navigationHeading">
			<div class="d-flex align-items-center gap-2 mb-2">
				<h2 id="navigationHeading" class="h6 mb-0 me-auto">{i18n key="navigation_title"}</h2>
				<button type="button" class="btn btn-outline-primary btn-sm" id="navigationNewRoot">{i18n key="navigation_new_root"}</button>
			</div>
			<p class="small text-body-secondary">{i18n key="navigation_sort_hint"}</p>
			<div id="navigationRootDrop" style="border-style:dashed!important" class="border rounded small text-body-secondary p-2 mb-2">{i18n key="navigation_root_drop"}</div>
			<div id="navigationTree"></div>
			<div class="border-top mt-2 pt-2">
				<h3 class="h6">{i18n key="navigation_assigned"}</h3>
				<div id="navigationAssigned" class="d-flex flex-wrap gap-1 small text-body-secondary">{i18n key="navigation_select_hint"}</div>
			</div>
		</section>
		<section class="col-md-6 border rounded p-2" aria-labelledby="navigationTypesHeading">
			<h2 id="navigationTypesHeading" class="h6">{i18n key="navigation_types"}</h2>
			<p class="small text-body-secondary mb-2">{i18n key="navigation_type_hint"}</p>
			<div id="navigationTypeTree"></div>
		</section>
	</div>
	{capture assign="navigationWindowTitle"}{i18n key="navigation_dialog_title"}{/capture}
	{capture assign="navigationWindowClose"}{i18n key="navigation_close"}{/capture}
	{capture assign="navigationWindowContent"}
		<div id="navigationNamePanel" hidden>
			<label for="navigationName" class="form-label">{i18n key="navigation_name_prompt"}</label>
			<input id="navigationName" class="form-control form-control-sm">
		</div>
		<div id="navigationMovePanel" hidden>
			<label for="navigationTarget" class="form-label">{i18n key="navigation_move_prompt"}</label>
			<select id="navigationTarget" class="form-select form-select-sm"></select>
		</div>
		<p id="navigationDeletePanel" class="mb-0" hidden>{i18n key="navigation_delete_confirm"}</p>
	{/capture}
	{capture assign="navigationWindowOk"}<button type="button" class="btn btn-primary btn-sm" id="navigationDialogOk">{i18n key="navigation_ok"}</button>{/capture}
	{capture assign="navigationWindowCancel"}<button type="button" class="btn btn-outline-secondary btn-sm" id="navigationDialogCancel">{i18n key="navigation_cancel"}</button>{/capture}
	{include file="include/window.tpl" windowId="navigationWindow" windowTitle=$navigationWindowTitle windowClose=$navigationWindowClose windowContent=$navigationWindowContent windowOk=$navigationWindowOk windowCancel=$navigationWindowCancel}
	<form method="post" id="navigationForm">
		<input type="hidden" name="R[ACTION]" value="save">
		<div id="navigationFields">
			{foreach $D.NAVIGATION_NODE.D|default:[] as $nodeId => $node}
				{navigation_fields nodeId=$nodeId}
			{/foreach}
			{foreach $D.R.NavigationDraft.D|default:[] as $nodeId => $node}
				{if !isset($D.NAVIGATION_NODE.D[$nodeId])}{navigation_fields nodeId=$nodeId}{/if}
			{/foreach}
		</div>
	</form>
	{if $D.R.NavigationNewId|default:''}
		<template id="navigationNewFields">{navigation_fields nodeId=$D.R.NavigationNewId}</template>
	{/if}
	<script type="application/json" id="navigationData">{json_encode($D.NAVIGATION_NODE.D|default:[], 15) nofilter}</script>
	<script type="application/json" id="navigationDraft">{json_encode($D.R.NavigationDraft.D|default:[], 15) nofilter}</script>
	<script type="application/json" id="navigationTypes">{json_encode($D.PRODUCT_TYPE.D|default:[], 15) nofilter}</script>
	<div id="navigationLabels" hidden
		data-new="{i18n key="navigation_new"}" data-rename="{i18n key="navigation_rename"}"
		data-move="{i18n key="navigation_move"}" data-delete="{i18n key="navigation_delete"}"
		data-root="{i18n key="navigation_root"}" data-move-error="{i18n key="navigation_move_error"}"
		data-draft-error="{i18n key="navigation_draft_error"}" data-menu="{i18n key="navigation_menu"}"
		data-expand="{i18n key="navigation_expand"}" data-collapse="{i18n key="navigation_collapse"}"
		data-none="{i18n key="navigation_none"}" data-remove="{i18n key="navigation_remove"}"></div>
	<script>
	{literal}
	(() => {
	const initialize = () => {
		const tree = document.getElementById('navigationTree');
		const typeTree = document.getElementById('navigationTypeTree');
		const rootDrop = document.getElementById('navigationRootDrop');
		const assigned = document.getElementById('navigationAssigned');
		const fields = document.getElementById('navigationFields');
		const labels = document.getElementById('navigationLabels').dataset;
		const dialog = document.getElementById('navigationWindow');
		const namePanel = document.getElementById('navigationNamePanel');
		const movePanel = document.getElementById('navigationMovePanel');
		const deletePanel = document.getElementById('navigationDeletePanel');
		const nameInput = document.getElementById('navigationName');
		const targetInput = document.getElementById('navigationTarget');
		const errorBox = document.getElementById('navigationError');
		const nodes = JSON.parse(document.getElementById('navigationData').textContent);
		const types = JSON.parse(document.getElementById('navigationTypes').textContent);
		const draft = JSON.parse(document.getElementById('navigationDraft').textContent);
		const initial = new Set(Object.keys(nodes));
		const baseline = Object.fromEntries(Object.entries(nodes).map(([id, node]) => [id, new Set(Object.keys(node.PRODUCT_TYPE?.D || {}))]));
		let selected = null, expanded = new Set(), timestamp = Date.now(), dialogAction = '', dialogId = '', dialogSequence = 0;
		let draggedNode = null, draggedType = null;
		fields.querySelectorAll('input').forEach(input => { input.disabled = true; });

		const container = id => Array.from(fields.children).find(item => item.dataset.navigationFields === id);
		const field = (id, index, value) => {
			const input = container(id).querySelectorAll(':scope > input')[index];
			input.disabled = false;
			input.value = value;
		};
		const typeInputs = (id, typeId) => {
			const wrapper = Array.from(container(id).querySelectorAll('[data-navigation-type-fields]')).find(item => item.dataset.navigationTypeFields === typeId);
			return wrapper ? wrapper.querySelectorAll('input') : [];
		};
		const title = id => nodes[id].LANGUAGE?.D?.DE?.Title || id;
		const parent = id => String(nodes[id].ParentId || '');
		const typeTitle = id => types[id]?.LANGUAGE?.D?.DE?.Title || id;
		const assignedTypes = id => Object.keys(nodes[id].PRODUCT_TYPE?.D || {}).filter(typeId => Number(nodes[id].PRODUCT_TYPE.D[typeId].Active) === 1);
		const orderedChildren = parentId => Object.keys(nodes).filter(id => parent(id) === parentId).sort((a, b) =>
			(Number(nodes[a].Sort) || 0) - (Number(nodes[b].Sort) || 0)
			|| title(a).localeCompare(title(b), 'de') || a.localeCompare(b));
		const nextSort = (parentId, except = '') => Math.max(0, ...orderedChildren(parentId)
			.filter(id => id !== except).map(id => Number(nodes[id].Sort) || 0)) + 10;
		const record = (id, property, value) => {
			if (property === 'Active') nodes[id].Active = value;
			if (property === 'ParentId') nodes[id].ParentId = value;
			if (property === 'Sort') nodes[id].Sort = value;
			if (property === 'Title') {
				nodes[id].LANGUAGE ||= {D: {}};
				nodes[id].LANGUAGE.D ||= {};
				nodes[id].LANGUAGE.D.DE ||= {};
				nodes[id].LANGUAGE.D.DE.Title = value;
			}
			field(id, {Active: 0, ParentId: 1, Sort: 2, Title: 3}[property], value);
		};
		const reindex = parentId => orderedChildren(parentId).forEach((id, index) => record(id, 'Sort', (index + 1) * 10));
		const assign = (id, typeId) => {
			const inputs = typeInputs(id, typeId);
			if (!inputs.length) return;
			nodes[id].PRODUCT_TYPE ||= {D: {}};
			nodes[id].PRODUCT_TYPE.D ||= {};
			nodes[id].PRODUCT_TYPE.D[typeId] = {Active: '1'};
			inputs[0].disabled = false;
			inputs[0].value = '1';
			inputs[1].disabled = true;
		};
		const unassign = (id, typeId) => {
			const inputs = typeInputs(id, typeId);
			delete nodes[id].PRODUCT_TYPE?.D?.[typeId];
			if (!inputs.length) return;
			inputs[0].disabled = true;
			inputs[1].disabled = !baseline[id]?.has(typeId);
			inputs[1].value = '__DELETE__';
		};
		const descendants = id => {
			const result = [id];
			for (let index = 0; index < result.length; index++) {
				Object.keys(nodes).filter(child => parent(child) === result[index]).forEach(child => result.push(child));
			}
			return result;
		};
		const remove = id => {
			descendants(id).forEach(nodeId => {
				if (selected === nodeId) selected = null;
				delete nodes[nodeId];
				container(nodeId).querySelectorAll('input').forEach(input => { input.disabled = true; });
				if (initial.has(nodeId)) field(nodeId, 4, '__DELETE__');
			});
		};
		const nextId = () => {
			let id;
			do {
				let crc = -1;
				for (const character of String(timestamp = Math.max(Date.now(), timestamp + 1))) {
					crc ^= character.charCodeAt(0);
					for (let bit = 0; bit < 8; bit++) crc = (crc >>> 1) ^ (-(crc & 1) & 0xEDB88320);
				}
				id = String((crc ^ -1) >>> 0);
			} while (nodes[id] || initial.has(id));
			return id;
		};
		const validMove = (id, target) => {
			if (target === '') return true;
			if (!nodes[target]) return false;
			const visited = new Set();
			for (let current = target; current; current = nodes[current] ? parent(current) : '') {
				if (current === id || visited.has(current)) return false;
				visited.add(current);
			}
			return true;
		};
		const showError = text => { errorBox.textContent = text; errorBox.hidden = false; };
		const move = (id, target) => {
			errorBox.hidden = true;
			if (!validMove(id, target)) { showError(labels.moveError); return; }
			const oldParent = parent(id);
			record(id, 'ParentId', target);
			const siblings = orderedChildren(target).filter(sibling => sibling !== id);
			siblings.push(id);
			siblings.forEach((sibling, index) => record(sibling, 'Sort', (index + 1) * 10));
			reindex(oldParent);
			render(target || null);
		};
		const place = (id, targetId, position) => {
			const targetParent = position === 'inside' ? targetId : parent(targetId);
			if (!validMove(id, targetParent) || id === targetId) {
				showError(labels.moveError);
				return;
			}
			const oldParent = parent(id);
			record(id, 'ParentId', targetParent);
			const siblings = orderedChildren(targetParent).filter(sibling => sibling !== id);
			const targetIndex = siblings.indexOf(targetId);
			const index = position === 'inside' || targetIndex < 0 ? siblings.length : targetIndex + (position === 'after' ? 1 : 0);
			siblings.splice(index, 0, id);
			siblings.forEach((sibling, order) => record(sibling, 'Sort', (order + 1) * 10));
			if (oldParent !== targetParent) reindex(oldParent);
			render(targetParent || null);
		};
		const selectHint = assigned.textContent;
		const renderAssigned = () => {
			if (selected === null || !nodes[selected]) {
				assigned.textContent = selectHint;
				return;
			}
			const list = assignedTypes(selected).sort((a, b) => typeTitle(a).localeCompare(typeTitle(b), 'de'));
			assigned.replaceChildren();
			if (!list.length) assigned.textContent = labels.none;
			list.forEach(typeId => {
				const badge = document.createElement('span');
				badge.className = 'badge text-bg-secondary d-inline-flex align-items-center gap-1';
				badge.textContent = typeTitle(typeId);
				const button = document.createElement('button');
				button.type = 'button';
				button.className = 'btn-close btn-close-white';
				button.style.fontSize = '.6rem';
				button.setAttribute('aria-label', labels.remove + ': ' + typeTitle(typeId));
				button.addEventListener('click', () => { unassign(selected, typeId); render(); });
				badge.append(button);
				assigned.append(badge);
			});
		};
		const renderNode = id => {
			const children = orderedChildren(id);
			const item = document.createElement('li');
			item.setAttribute('role', 'treeitem');
			item.setAttribute('aria-selected', String(id === selected));
			item.dataset.id = id;
			if (children.length) {
				item.setAttribute('aria-expanded', String(expanded.has(id)));
			}
			const row = document.createElement('div');
			row.className = 'fremeo-tree-row';
			row.dataset.id = id;
			row.dataset.selected = String(id === selected);
			row.draggable = true;
			const toggle = document.createElement('button');
			toggle.type = 'button';
			toggle.className = 'fremeo-tree-toggle';
			toggle.textContent = children.length ? (expanded.has(id) ? '▾' : '▸') : '';
			toggle.disabled = !children.length;
			toggle.setAttribute('aria-label', expanded.has(id) ? labels.collapse : labels.expand);
			toggle.addEventListener('click', () => {
				if (expanded.has(id)) expanded.delete(id); else expanded.add(id);
				render(id);
			});
			const label = document.createElement('button');
			label.type = 'button';
			label.className = 'fremeo-tree-label';
			label.append(document.createTextNode(title(id)));
			const assignedIds = assignedTypes(id);
			if (assignedIds.length) {
				const summary = document.createElement('small');
				summary.className = 'text-body-secondary';
				summary.textContent = ' – ' + assignedIds.map(typeTitle).join(', ');
				label.append(summary);
			}
			label.addEventListener('click', () => {
				selected = id;
				render();
				tree.querySelector(`[data-id="${CSS.escape(id)}"] .fremeo-tree-label`)?.focus();
			});
			const menu = document.createElement('button');
			menu.type = 'button';
			menu.textContent = '⋯';
			menu.setAttribute('aria-label', labels.menu);
			menu.setAttribute('aria-haspopup', 'menu');
			const openMenu = event => {
				event.preventDefault();
				selected = id;
				window.FremeoContextMenu.open({
					items: [
						{id: 'new', label: labels.new},
						{id: 'rename', label: labels.rename},
						{id: 'move', label: labels.move},
						{id: 'delete', label: labels.delete}
					],
					anchor: event.type === 'click' ? menu : null,
					x: event.clientX, y: event.clientY,
					onAction: action => openDialog(action, id)
				});
			};
			menu.addEventListener('click', openMenu);
			row.addEventListener('contextmenu', openMenu);
			row.append(toggle, label, menu);
			item.append(row);
			if (children.length) {
				const group = document.createElement('ul');
				group.setAttribute('role', 'group');
				group.hidden = !expanded.has(id);
				children.forEach(child => group.append(renderNode(child)));
				item.append(group);
			}
			return item;
		};
		const render = (focusId = null) => {
			if (focusId !== null) expanded.add(focusId);
			tree.replaceChildren();
			tree.classList.add('fremeo-tree');
			tree.setAttribute('role', 'tree');
			orderedChildren('').forEach(id => tree.append(renderNode(id)));
			renderAssigned();
			if (focusId !== null) tree.querySelector(`[data-id="${CSS.escape(focusId)}"] .fremeo-tree-toggle`)?.focus();
		};

		Object.entries(draft).forEach(([id, value]) => {
			if (value === '__DELETE__' || value === null) {
				if (nodes[id]) remove(id);
				return;
			}
			if (!container(id)) return;
			if (!nodes[id]) nodes[id] = {};
			if (Object.hasOwn(value, 'Active')) record(id, 'Active', value.Active);
			if (Object.hasOwn(value, 'ParentId')) record(id, 'ParentId', String(value.ParentId ?? ''));
			if (Object.hasOwn(value, 'Sort')) record(id, 'Sort', value.Sort);
			if (value.LANGUAGE?.D?.DE && Object.hasOwn(value.LANGUAGE.D.DE, 'Title')) record(id, 'Title', value.LANGUAGE.D.DE.Title);
			Object.entries(value.PRODUCT_TYPE?.D || {}).forEach(([typeId, change]) => {
				if (change === '__DELETE__' || change === null) unassign(id, typeId);
				else if (Number(change?.Active) === 1) assign(id, typeId);
			});
		});

		window.FremeoTree.mount(typeTree, Object.keys(types).map(id => ({
			id, parentId: types[id].ParentId ? String(types[id].ParentId) : null, label: typeTitle(id)
		})), {expanded: Object.keys(types), locale: 'de', expandLabel: labels.expand, collapseLabel: labels.collapse, draggable: () => true});
		typeTree.addEventListener('dragstart', event => {
			draggedType = event.target.closest('.fremeo-tree-row')?.dataset.id ?? null;
			if (draggedType) event.dataTransfer.effectAllowed = 'copy';
		});
		typeTree.addEventListener('dragend', () => {
			draggedType = null;
			tree.querySelectorAll('[data-drop]').forEach(item => item.removeAttribute('data-drop'));
		});
		tree.addEventListener('dragstart', event => { draggedNode = event.target.closest('.fremeo-tree-row')?.dataset.id ?? null; });
		tree.addEventListener('dragend', () => {
			draggedNode = null;
			rootDrop.classList.remove('border-primary');
			tree.querySelectorAll('[data-drop]').forEach(item => {
				item.removeAttribute('data-drop');
				item.removeAttribute('data-drop-position');
			});
		});
		tree.addEventListener('dragover', event => {
			const target = event.target.closest('.fremeo-tree-row');
			if ((!draggedType && !draggedNode) || !target || !tree.contains(target)) return;
			event.preventDefault();
			event.dataTransfer.dropEffect = draggedType ? 'copy' : 'move';
			target.dataset.drop = 'true';
			if (draggedNode) {
				const bounds = target.getBoundingClientRect();
				const offset = (event.clientY - bounds.top) / bounds.height;
				target.dataset.dropPosition = offset < 0.25 ? 'before' : offset > 0.75 ? 'after' : 'inside';
			}
		});
		tree.addEventListener('dragleave', event => {
			const target = event.target.closest('.fremeo-tree-row');
			if (target && !target.contains(event.relatedTarget)) {
				target.removeAttribute('data-drop');
				target.removeAttribute('data-drop-position');
			}
		});
		tree.addEventListener('drop', event => {
			const target = event.target.closest('.fremeo-tree-row');
			if ((!draggedType && !draggedNode) || !target || !tree.contains(target)) return;
			event.preventDefault();
			target.removeAttribute('data-drop');
			if (draggedType) {
				assign(target.dataset.id, draggedType);
				selected = target.dataset.id;
				render();
			} else {
				const position = target.dataset.dropPosition || 'inside';
				target.removeAttribute('data-drop-position');
				place(draggedNode, target.dataset.id, position);
			}
		});
		rootDrop.addEventListener('dragover', event => {
			if (!draggedNode) return;
			event.preventDefault();
			event.dataTransfer.dropEffect = 'move';
			rootDrop.classList.add('border-primary');
		});
		rootDrop.addEventListener('dragleave', () => rootDrop.classList.remove('border-primary'));
		rootDrop.addEventListener('drop', event => {
			if (!draggedNode) return;
			event.preventDefault();
			rootDrop.classList.remove('border-primary');
			move(draggedNode, '');
		});
		const openDialog = (action, id) => {
			errorBox.hidden = true;
			dialogAction = action;
			dialogId = id;
			dialogSequence++;
			namePanel.hidden = !['new', 'rename'].includes(action);
			movePanel.hidden = action !== 'move';
			deletePanel.hidden = action !== 'delete';
			nameInput.value = action === 'rename' ? title(id) : '';
			if (action === 'move') {
				targetInput.replaceChildren(new Option(labels.root, ''));
				Object.keys(nodes).filter(target => target !== id && validMove(id, target)).sort((a, b) => title(a).localeCompare(title(b), 'de')).forEach(target => {
					targetInput.add(new Option(title(target), target));
				});
				targetInput.value = parent(id);
			}
			dialog.showModal();
			if (!namePanel.hidden) nameInput.focus();
			else if (!movePanel.hidden) targetInput.focus();
		};
		document.getElementById('navigationNewRoot').addEventListener('click', () => openDialog('new', ''));
		tree.addEventListener('fremeo-tree-action', event => openDialog(event.detail.action, event.detail.node.id));
		document.getElementById('navigationDialogCancel').addEventListener('click', () => dialog.close());
		document.getElementById('navigationDialogOk').addEventListener('click', async () => {
			const id = dialogId;
			const action = dialogAction;
			const sequence = dialogSequence;
			if ((action === 'new' || action === 'rename') && !nameInput.value.trim()) {
				nameInput.focus();
				return;
			}
			switch (action) {
				case 'new': {
					const name = nameInput.value.trim();
					const newId = nextId();
					const url = new URL(location.href);
					url.searchParams.set('R[NavigationDraftId]', newId);
					try {
						document.getElementById('navigationDialogOk').disabled = true;
						const response = await fetch(url, {cache: 'no-store'});
						if (!response.ok) throw new Error('draft');
						const page = new DOMParser().parseFromString(await response.text(), 'text/html');
						const content = page.getElementById('navigationNewFields')?.content.firstElementChild;
						if (!content || content.dataset.navigationFields !== newId) throw new Error('draft');
						if (!dialog.open || sequence !== dialogSequence) break;
						fields.append(content);
						content.querySelectorAll('input').forEach(input => { input.disabled = true; });
						nodes[newId] = {};
						record(newId, 'Active', '1');
						record(newId, 'ParentId', id);
						record(newId, 'Sort', nextSort(id, newId));
						record(newId, 'Title', name);
						dialog.close();
						render(id || null);
					} catch (error) {
						console.error(error);
						showError(labels.draftError);
					} finally {
						document.getElementById('navigationDialogOk').disabled = false;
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
					remove(id);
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
		<button type="submit" form="navigationForm" class="btn btn-primary btn-sm">{i18n key="navigation_save"}</button>
		<a class="btn btn-outline-secondary btn-sm" href="?R[Page]=admin__navigation&amp;R[ModuleId]=fremeo/shop">{i18n key="navigation_cancel"}</a>
	</div>
{/block}
