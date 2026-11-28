{function name="attribute_set_property_editor" setId="" groupId="" attributeId="" properties=[] groupProperties=[] languages=[] enumModes=[] fieldTypes=[]}
	<div data-property-fields="{$attributeId|escape}">
		{foreach $properties as $propertyId => $poolProperty}
			{$groupProperty = $groupProperties.D[$propertyId]|default:[]}
			{$propertyActive = $poolProperty.Active|default:0}
			{if isset($groupProperty.Active)}{$propertyActive = $groupProperty.Active}{/if}
			{$propertyRequired = 0}
			{if isset($groupProperty.Required)}{$propertyRequired = $groupProperty.Required}{/if}
			{$propertyEnum = $poolProperty.Enum|default:''}
			{if isset($groupProperty.Enum)}{$propertyEnum = $groupProperty.Enum}{/if}
			{$propertyEnumState = $groupProperty.EnumState|default:''}
			{$propertyFieldType = $groupProperty.FieldType|default:''}
			<details class="border rounded p-2 mb-2" data-property-editor data-property-id="{$propertyId|escape}">
				<summary>{$poolProperty.LANGUAGE.D['DE'].Title|default:$propertyId|escape} <small class="text-body-secondary">({$propertyId|escape})</small></summary>
				<div class="row g-2 align-items-end mt-1">
					<div class="col-md-3" data-property-field="[PROPERTY][D][{$propertyId|escape}][Active]" data-initial="{$propertyActive|escape}">
						<label class="form-label">{i18n key="attribute_set_property_active"}</label>
						{input p=['name' => "D[ATTRIBUTE_SET][D][{$setId}][ATTRIBUTE_GROUP][D][{$groupId}][ATTRIBUTE][D][{$attributeId}][PROPERTY][D][{$propertyId}][Active]", 'type' => 'checkbox', 'value' => $propertyActive]}
						{if !isset($groupProperty.Active)}<small class="text-body-secondary">{i18n key="attribute_set_property_inherited"}</small>{/if}
					</div>
					<div class="col-md-3" data-property-field="[PROPERTY][D][{$propertyId|escape}][Required]" data-initial="{$propertyRequired|escape}">
						<label class="form-label">{i18n key="attribute_set_property_required"}</label>
						{input p=['name' => "D[ATTRIBUTE_SET][D][{$setId}][ATTRIBUTE_GROUP][D][{$groupId}][ATTRIBUTE][D][{$attributeId}][PROPERTY][D][{$propertyId}][Required]", 'type' => 'checkbox', 'value' => $propertyRequired]}
					</div>
					<div class="col-md-3" data-property-field="[PROPERTY][D][{$propertyId|escape}][FieldType]" data-initial="{$propertyFieldType|escape}" data-pool-value="{$poolProperty.FieldType|default:''|escape}">
						<label class="form-label">{i18n key="attribute_type"}</label>
						{input p=['name' => "D[ATTRIBUTE_SET][D][{$setId}][ATTRIBUTE_GROUP][D][{$groupId}][ATTRIBUTE][D][{$attributeId}][PROPERTY][D][{$propertyId}][FieldType]", 'type' => 'select', 'option' => $fieldTypes, 'value' => $propertyFieldType|escape]}
					</div>
					<div class="col-md-3" data-property-field="[PROPERTY][D][{$propertyId|escape}][EnumState]" data-initial="{$propertyEnumState|escape}">
						<label class="form-label">{i18n key="attribute_set_enum_state"}</label>
						{input p=['name' => "D[ATTRIBUTE_SET][D][{$setId}][ATTRIBUTE_GROUP][D][{$groupId}][ATTRIBUTE][D][{$attributeId}][PROPERTY][D][{$propertyId}][EnumState]", 'type' => 'select', 'option' => $enumModes, 'value' => $propertyEnumState]}
					</div>
					<div class="col-md-6" data-property-field="[PROPERTY][D][{$propertyId|escape}][Enum]" data-initial="{$propertyEnum|escape}">
						<label class="form-label">{i18n key="attribute_set_enum"}</label>
						{input p=['name' => "D[ATTRIBUTE_SET][D][{$setId}][ATTRIBUTE_GROUP][D][{$groupId}][ATTRIBUTE][D][{$attributeId}][PROPERTY][D][{$propertyId}][Enum]", 'type' => 'json', 'value' => $propertyEnum|escape]}
						{if !isset($groupProperty.Enum)}<small class="text-body-secondary">{i18n key="attribute_set_property_inherited"}</small>{/if}
					</div>
					{foreach $languages as $languageId => $language}
						{if $language.Active|default:0}
							{$languageEnum = $poolProperty.LANGUAGE.D[$languageId].Enum|default:''}
							{if isset($groupProperty.LANGUAGE.D[$languageId].Enum)}{$languageEnum = $groupProperty.LANGUAGE.D[$languageId].Enum}{/if}
							<div class="col-md-6" data-property-field="[PROPERTY][D][{$propertyId|escape}][LANGUAGE][D][{$languageId|escape}][Enum]" data-initial="{$languageEnum|escape}">
								<label class="form-label">{i18n key="attribute_set_enum"} {$languageId|escape}</label>
								{input p=['name' => "D[ATTRIBUTE_SET][D][{$setId}][ATTRIBUTE_GROUP][D][{$groupId}][ATTRIBUTE][D][{$attributeId}][PROPERTY][D][{$propertyId}][LANGUAGE][D][{$languageId}][Enum]", 'type' => 'json', 'value' => $languageEnum|escape]}
								{if !isset($groupProperty.LANGUAGE.D[$languageId].Enum)}<small class="text-body-secondary">{i18n key="attribute_set_property_inherited"}</small>{/if}
							</div>
						{/if}
					{/foreach}
				</div>
				{if isset($groupProperties.D[$propertyId])}
					<input type="hidden" disabled data-reset-property="{$propertyId|escape}" value="__DELETE__">
					<button type="button" class="btn btn-outline-secondary btn-sm mt-2" data-reset-property-button>{i18n key="attribute_set_reset_property"}</button>
				{/if}
			</details>
		{/foreach}
	</div>
{/function}

{function name="attribute_set_structure_editor" setId="" groupId="" attributeId="" pool=[] assigned=[] languages=[] enumModes=[] fieldTypes=[] structureTypes=[]}
	{$base = "D[ATTRIBUTE_SET][D][{$setId}][ATTRIBUTE_GROUP][D][{$groupId}][ATTRIBUTE][D][{$attributeId}]"}
	{$poolType = $pool.StructureType|default:''}
	{$override = $assigned.StructureType|default:''}
	{$effectiveType = $override|default:$poolType}
	{if $poolType == 'simple'}{$effectiveType = 'simple'}{/if}
	{$locked = $effectiveType == 'simple'}
	<div class="row g-2 align-items-end mb-2">
		<div class="col-md-3" data-attribute-field="[StructureType]" data-initial="{$override|escape}" data-pool-value="{$poolType|escape}" data-effective-type="{$effectiveType|escape}">
			<label class="form-label">{i18n key="attribute_structure_type"}</label>
			{if $locked}<div class="form-control-plaintext">simple</div>
			{else}{input p=['name' => "{$base}[StructureType]", 'type' => 'select', 'option' => $structureTypes, 'value' => $override|escape]}{/if}
		</div>
		<div class="col-md-3" data-simple-field data-attribute-field="[FieldType]" data-initial="{$assigned.FieldType|default:''|escape}" data-pool-value="{$pool.FieldType|default:''|escape}" {if $effectiveType != 'simple'}hidden{/if}>
			<label class="form-label">{i18n key="attribute_type"}</label>
			{input p=['name' => "{$base}[FieldType]", 'type' => 'select', 'option' => $fieldTypes, 'value' => $assigned.FieldType|default:''|escape]}
		</div>
		<div class="col-md-3" data-collection-field data-attribute-field="[ItemMin]" data-initial="{$assigned.ItemMin|default:''|escape}" {if $effectiveType != 'collection'}hidden{/if}>
			<label class="form-label">{i18n key="attribute_item_min"}</label>
			{input p=['name' => "{$base}[ItemMin]", 'type' => 'number', 'value' => $assigned.ItemMin|default:''|escape]}
		</div>
		<div class="col-md-3" data-collection-field data-attribute-field="[ItemMax]" data-initial="{$assigned.ItemMax|default:''|escape}" {if $effectiveType != 'collection'}hidden{/if}>
			<label class="form-label">{i18n key="attribute_item_max"}</label>
			{input p=['name' => "{$base}[ItemMax]", 'type' => 'number', 'value' => $assigned.ItemMax|default:''|escape]}
		</div>
	</div>
	<div data-complex-fields {if $effectiveType != 'object' && $effectiveType != 'collection'}hidden{/if}>
		{attribute_set_property_editor setId=$setId groupId=$groupId attributeId=$attributeId properties=$pool.PROPERTY.D|default:[] groupProperties=$assigned.PROPERTY|default:[] languages=$languages enumModes=$enumModes fieldTypes=$fieldTypes}
	</div>
{/function}

{block name="inner_body"}
	{$structureTypes = $D.R.AttributeStructureTypes|default:[]}
	{$fieldTypes = $D.R.AttributeFieldTypes|default:[]}
	{$languages = json_decode($D.R.AttributeSetSetting['Language'].Value|default:$D.SETTING.D['Language'].Value|default:'{}', true)}
	{if !$languages}{$languages = ['DE' => ['Active' => 1]]}{/if}
	{capture assign="enumPrepend"}{i18n key="attribute_set_enum_prepend"}{/capture}
	{capture assign="enumAppend"}{i18n key="attribute_set_enum_append"}{/capture}
	{capture assign="enumOverwrite"}{i18n key="attribute_set_enum_overwrite"}{/capture}
	{$enumModes = ["prepend|$enumPrepend", "append|$enumAppend", "overwrite|$enumOverwrite"]}
	{$customerGroups = json_decode($D.R.AttributeSetSetting['CustomerGroup'].Value|default:'{}', true)}
	{capture assign="deleteConfirm"}{i18n key="attribute_set_delete_confirm"}{/capture}
	{capture assign="removeLabel"}{i18n key="attribute_set_remove"}{/capture}
	<form method="post" id="attributeSetForm" data-remove-label="{$removeLabel|escape}" data-prefix="{$D.C.Security->registerSecurityD('D[ATTRIBUTE_SET]')|escape}">
		<input type="hidden" name="{$D.C.Security->registerSecurityD('D[ACTION]')|escape}" value="save">
		<h1 class="h4">{i18n key="attribute_set_title"}</h1>
		{if $D.R.AttributeStructureError|default:''}
			<div class="alert alert-danger" role="alert">{if $D.R.AttributeStructureError == 'limits'}{i18n key="attribute_item_limits_error"}{else}{i18n key="attribute_structure_error"}{/if}</div>
		{/if}
		{foreach $D.ATTRIBUTE_SET.D|default:[] as $setId => $set}
			<details class="card mb-3" data-set-id="{$setId|escape}">
				<summary class="card-header">{$set.LANGUAGE.D['DE'].Title|default:$setId|escape} <small class="text-body-secondary">({$setId|escape})</small></summary>
				<div class="card-body">
					<div class="row g-2 align-items-end mb-3">
						{foreach $languages as $languageId => $language}
							{if $language.Active|default:0}
								<div class="col-md-4" data-field="[LANGUAGE][D][{$languageId|escape}][Title]">
									<label class="form-label">{i18n key="attribute_set_name"} {$languageId|escape}</label>
									{input p=['name' => "D[ATTRIBUTE_SET][D][{$setId}][LANGUAGE][D][{$languageId}][Title]", 'type' => 'text', 'value' => $set.LANGUAGE.D[$languageId].Title|default:''|escape]}
								</div>
							{/if}
						{/foreach}
						<div class="col-auto" data-field="[Active]">{i18n key="attribute_set_active"} {input p=['name' => "D[ATTRIBUTE_SET][D][{$setId}][Active]", 'type' => 'checkbox', 'value' => $set.Active|default:0]}</div>
						<div class="col-auto">
							<input type="hidden" disabled data-delete value="__DELETE__">
							<button type="button" class="btn btn-outline-danger btn-sm" data-confirm="{$deleteConfirm|escape}" onclick="if(confirm(this.dataset.confirm)){literal}{{/literal}this.previousElementSibling.disabled=false;this.closest('details').classList.add('d-none');{literal}}{/literal}">{i18n key="attribute_set_delete"}</button>
						</div>
					</div>
					{foreach $set.ATTRIBUTE_GROUP.D|default:[] as $groupId => $group}
						<details class="border rounded mb-2" data-group-id="{$groupId|escape}">
							<summary class="p-2">{$group.LANGUAGE.D['DE'].Title|default:$groupId|escape} <small class="text-body-secondary">({$groupId|escape})</small></summary>
							<div class="p-3">
								<div class="row g-2 align-items-end mb-3">
									{foreach $languages as $languageId => $language}
										{if $language.Active|default:0}
											<div class="col-md-4" data-field="[LANGUAGE][D][{$languageId|escape}][Title]">
												<label class="form-label">{i18n key="attribute_set_group_name"} {$languageId|escape}</label>
												{input p=['name' => "D[ATTRIBUTE_SET][D][{$setId}][ATTRIBUTE_GROUP][D][{$groupId}][LANGUAGE][D][{$languageId}][Title]", 'type' => 'text', 'value' => $group.LANGUAGE.D[$languageId].Title|default:''|escape]}
											</div>
										{/if}
									{/foreach}
									<div class="col-auto" data-field="[Active]">{i18n key="attribute_set_active"} {input p=['name' => "D[ATTRIBUTE_SET][D][{$setId}][ATTRIBUTE_GROUP][D][{$groupId}][Active]", 'type' => 'checkbox', 'value' => $group.Active|default:0]}</div>
									<div class="col-auto">
										<input type="hidden" disabled data-delete value="__DELETE__">
										<button type="button" class="btn btn-outline-danger btn-sm" data-confirm="{$deleteConfirm|escape}" onclick="if(confirm(this.dataset.confirm)){literal}{{/literal}this.previousElementSibling.disabled=false;this.closest('details').classList.add('d-none');{literal}}{/literal}">{i18n key="attribute_set_delete"}</button>
									</div>
								</div>
								{$selectedGroups = explode('|', $group.CustomerGroup|default:'')}
								<div class="mb-3" data-customer-groups>
									<div class="form-label">{i18n key="attribute_set_customer_groups"}</div>
									{foreach $customerGroups|default:[] as $id => $customerGroup}
										{if $customerGroup.Active|default:0 || in_array($id, $selectedGroups)}
											{$groupSelected = 0}{if in_array($id, $selectedGroups)}{$groupSelected = 1}{/if}
											<span class="me-3" data-customer-id="{$id|escape}">{$id|escape} {input p=['name' => "D[CUSTOMER_GROUP][{$setId}][{$groupId}][{$id}]", 'type' => 'checkbox', 'value' => $groupSelected]}</span>
										{/if}
									{/foreach}
									{foreach $selectedGroups as $id}
										{if $id != '' && !isset($customerGroups[$id])}
											<span class="me-3" data-customer-id="{$id|escape}">{$id|escape} {input p=['name' => "D[CUSTOMER_GROUP][{$setId}][{$groupId}][{$id}]", 'type' => 'checkbox', 'value' => 1]}</span>
										{/if}
									{/foreach}
								</div>
								<div class="table-responsive">
									<table class="table table-sm">
										<thead><tr><th>{i18n key="attribute_set_attribute"}</th><th>ID</th><th></th></tr></thead>
										<tbody>
											{foreach $group.ATTRIBUTE.D|default:[] as $attributeId => $attribute}
												<tr data-attribute-id="{$attributeId|escape}">
													<td>{$D.ATTRIBUTE.D[$attributeId].LANGUAGE.D['DE'].Title|default:$attributeId|escape}</td>
													<td>{$attributeId|escape}</td>
													<td class="text-end">
														<input type="hidden" disabled data-remove-attribute="{$attributeId|escape}" value="__DELETE__">
														<button type="button" class="btn btn-outline-danger btn-sm" data-confirm="{$deleteConfirm|escape}" onclick="if(confirm(this.dataset.confirm)){literal}{{/literal}this.previousElementSibling.disabled=false;var row=this.closest('tr');row.classList.add('d-none');var next=row.nextElementSibling;if(next&&next.dataset.propertiesFor===row.dataset.attributeId)next.classList.add('d-none');{literal}}{/literal}">{i18n key="attribute_set_remove"}</button>
													</td>
												</tr>
												{if isset($D.ATTRIBUTE.D[$attributeId])}
													<tr data-properties-for="{$attributeId|escape}">
														<td colspan="3">
															{attribute_set_structure_editor setId=$setId groupId=$groupId attributeId=$attributeId pool=$D.ATTRIBUTE.D[$attributeId] assigned=$attribute languages=$languages enumModes=$enumModes fieldTypes=$fieldTypes structureTypes=$structureTypes}
														</td>
													</tr>
												{/if}
											{/foreach}
										</tbody>
									</table>
								</div>
								<div class="row g-2 align-items-end">
									<div class="col-md-4">
										<label class="form-label">{i18n key="attribute_set_search"}</label>
										<input type="search" class="form-control" oninput="var q=this.value.toLocaleLowerCase();this.closest('.row').querySelectorAll('option[data-search]').forEach(function(o){literal}{{/literal}o.hidden=!o.dataset.search.toLocaleLowerCase().includes(q);{literal}}{/literal});">
									</div>
									<div class="col-md-5">
										<label class="form-label">{i18n key="attribute_set_attribute"}</label>
										<select class="form-select" data-attribute-select onchange="this.closest('.row').querySelector('button').disabled=!this.value">
											<option value="">---</option>
											{foreach $D.ATTRIBUTE.D|default:[] as $attributeId => $attribute}
												{if ($attribute.StructureType|default:'') && !isset($group.ATTRIBUTE.D[$attributeId])}
													<option value="{$attributeId|escape}" data-search="{$attributeId|escape} {$attribute.LANGUAGE.D['DE'].Title|default:''|escape}">{$attribute.LANGUAGE.D['DE'].Title|default:$attributeId|escape} ({$attributeId|escape})</option>
												{/if}
											{/foreach}
										</select>
									</div>
									<div class="col-auto"><button type="button" disabled data-add-attribute class="btn btn-outline-primary btn-sm">{i18n key="attribute_set_add_attribute"}</button></div>
								</div>
							</div>
						</details>
					{/foreach}
					<button type="button" data-new-group class="btn btn-outline-primary btn-sm mt-2">{i18n key="attribute_set_new_group"}</button>
				</div>
			</details>
		{/foreach}
		<div id="newAttributeSets"></div>
		{foreach $D.ATTRIBUTE.D|default:[] as $attributeId => $attribute}
			{if $attribute.StructureType|default:''}
				<template data-attribute-property-template="{$attributeId|escape}">
					{attribute_set_structure_editor setId="template" groupId="template" attributeId=$attributeId pool=$attribute languages=$languages enumModes=$enumModes fieldTypes=$fieldTypes structureTypes=$structureTypes}
				</template>
			{/if}
		{/foreach}
	</form>
	<template id="newSetTemplate">
		<details class="card mb-3" data-new-set open>
			<summary class="card-header">{i18n key="attribute_set_new"}</summary>
			<div class="card-body">
				<div class="row g-2 align-items-end mb-3">
					{foreach $languages as $languageId => $language}
						{if $language.Active|default:0}<div class="col-md-4"><label class="form-label">{i18n key="attribute_set_name"} {$languageId|escape}</label><input class="form-control" data-title="{$languageId|escape}"></div>{/if}
					{/foreach}
					<div class="col-auto"><label>{i18n key="attribute_set_active"} <input type="checkbox" data-active checked></label></div>
					<div class="col-auto"><button type="button" data-remove-draft class="btn btn-outline-danger btn-sm">{i18n key="attribute_set_delete"}</button></div>
				</div>
				<button type="button" data-new-group class="btn btn-outline-primary btn-sm mt-2">{i18n key="attribute_set_new_group"}</button>
			</div>
		</details>
	</template>
	<template id="newGroupTemplate">
		<details class="border rounded mb-2" data-new-group-draft open>
			<summary class="p-2">{i18n key="attribute_set_new_group"}</summary>
			<div class="p-3">
				<div class="row g-2 align-items-end mb-3">
					{foreach $languages as $languageId => $language}
						{if $language.Active|default:0}<div class="col-md-4"><label class="form-label">{i18n key="attribute_set_group_name"} {$languageId|escape}</label><input class="form-control" data-title="{$languageId|escape}"></div>{/if}
					{/foreach}
					<div class="col-auto"><label>{i18n key="attribute_set_active"} <input type="checkbox" data-active checked></label></div>
					<div class="col-auto"><button type="button" data-remove-draft class="btn btn-outline-danger btn-sm">{i18n key="attribute_set_delete"}</button></div>
				</div>
				<div class="mb-3"><div class="form-label">{i18n key="attribute_set_customer_groups"}</div>
					{foreach $customerGroups|default:[] as $id => $customerGroup}
						{if $customerGroup.Active|default:0}<label class="me-3">{$id|escape} <input type="checkbox" data-customer-group value="{$id|escape}"></label>{/if}
					{/foreach}
				</div>
				<div class="table-responsive"><table class="table table-sm"><thead><tr><th>{i18n key="attribute_set_attribute"}</th><th>ID</th><th></th></tr></thead><tbody></tbody></table></div>
				<div class="row g-2 align-items-end">
					<div class="col-md-4"><label class="form-label">{i18n key="attribute_set_search"}</label><input type="search" class="form-control" oninput="var q=this.value.toLocaleLowerCase();this.closest('.row').querySelectorAll('option[data-search]').forEach(function(o){literal}{{/literal}o.hidden=!o.dataset.search.toLocaleLowerCase().includes(q);{literal}}{/literal});"></div>
					<div class="col-md-5"><label class="form-label">{i18n key="attribute_set_attribute"}</label><select class="form-select" data-attribute-select onchange="this.closest('.row').querySelector('button').disabled=!this.value"><option value="">---</option>
						{foreach $D.ATTRIBUTE.D|default:[] as $attributeId => $attribute}
							{if $attribute.StructureType|default:''}<option value="{$attributeId|escape}" data-search="{$attributeId|escape} {$attribute.LANGUAGE.D['DE'].Title|default:''|escape}">{$attribute.LANGUAGE.D['DE'].Title|default:$attributeId|escape} ({$attributeId|escape})</option>{/if}
						{/foreach}
					</select></div>
					<div class="col-auto"><button type="button" disabled data-add-attribute class="btn btn-outline-primary btn-sm">{i18n key="attribute_set_add_attribute"}</button></div>
				</div>
			</div>
		</details>
	</template>
	<script>
		{literal}
		const form = document.getElementById('attributeSetForm');
		const prepareAttribute = row => {
			const structure = row.querySelector('[data-effective-type]');
			row.querySelectorAll('[data-property-field] [name], [data-attribute-field] [name]').forEach(input => input.removeAttribute('name'));
			row.querySelectorAll('[data-collection-field] input[type=number]').forEach(input => { input.min = '0'; input.step = '1'; });
			row.querySelectorAll('[data-pool-value]').forEach(field => {
				const option = field.querySelector('option[value=""]');
				if (option && field.dataset.poolValue) option.textContent = field.dataset.poolValue;
			});
			const update = () => {
				const select = structure.querySelector('select');
				const type = select ? (select.value || structure.dataset.poolValue) : structure.dataset.effectiveType;
				row.querySelectorAll('[data-simple-field], [data-collection-field], [data-complex-fields]').forEach(field => {
					field.hidden = field.hasAttribute('data-simple-field') ? type !== 'simple'
						: field.hasAttribute('data-collection-field') ? type !== 'collection' : !['object', 'collection'].includes(type);
					field.querySelectorAll('input, select, textarea').forEach(input => {
						if (!input.hasAttribute('data-reset-property')) input.disabled = field.hidden;
					});
				});
			};
			structure.addEventListener('change', update);
			update();
		};
		form.querySelectorAll('[data-field] [name], [data-customer-groups] [name]').forEach(input => input.removeAttribute('name'));
		form.querySelectorAll('[data-properties-for]').forEach(prepareAttribute);
		let timestamp = Date.now();
		const crc32 = value => {
			let crc = -1;
			for (const character of value) {
				crc ^= character.charCodeAt(0);
				for (let bit = 0; bit < 8; bit++) crc = (crc >>> 1) ^ (-(crc & 1) & 0xEDB88320);
			}
			return String((crc ^ -1) >>> 0);
		};
		const nextId = nodes => {
			let id;
			do { id = crc32(String(timestamp = Math.max(Date.now(), timestamp + 1))); }
			while (Array.from(nodes).some(node => node.dataset.setId === id || node.dataset.groupId === id));
			return id;
		};
		document.addEventListener('click', function(event) {
			const button = event.target.closest('button');
			if (!button) return;
			if (button.matches('[data-reset-property-button]')) {
				const editor = button.closest('[data-property-editor]');
				editor.dataset.reset = '1';
				editor.querySelector('[data-reset-property]').disabled = false;
				button.disabled = true;
			} else if (button.matches('[data-new-set]')) {
				const set = document.getElementById('newSetTemplate').content.firstElementChild.cloneNode(true);
				set.dataset.setId = nextId(form.querySelectorAll('[data-set-id]'));
				document.getElementById('newAttributeSets').append(set);
			} else if (button.matches('[data-new-group]')) {
				const set = button.closest('[data-set-id]');
				set.open = true;
				const group = document.getElementById('newGroupTemplate').content.firstElementChild.cloneNode(true);
				group.dataset.groupId = nextId(set.querySelectorAll('[data-group-id]'));
				button.before(group);
			} else if (button.matches('[data-remove-draft]')) {
				button.closest('details').remove();
			} else if (button.matches('[data-add-attribute]')) {
				const group = button.closest('details');
				const select = group.querySelector('[data-attribute-select]');
				const option = select.selectedOptions[0];
				if (!option || !option.value) return;
				const row = group.querySelector('tbody').insertRow();
				row.dataset.attributeId = option.value;
				row.dataset.newAttribute = '1';
				row.insertCell().textContent = option.textContent;
				row.insertCell().textContent = option.value;
				const actions = row.insertCell();
				const remove = document.createElement('button');
				remove.type = 'button';
				remove.className = 'btn btn-outline-danger btn-sm';
				remove.textContent = form.dataset.removeLabel;
				let propertiesRow;
				const template = Array.from(form.querySelectorAll('template[data-attribute-property-template]'))
					.find(item => item.dataset.attributePropertyTemplate === option.value);
				if (template) {
					propertiesRow = group.querySelector('tbody').insertRow();
					propertiesRow.dataset.propertiesFor = option.value;
					const cell = propertiesRow.insertCell();
					cell.colSpan = 3;
					cell.append(template.content.cloneNode(true));
					prepareAttribute(propertiesRow);
				}
				remove.addEventListener('click', function() {
					option.disabled = false;
					row.remove();
					if (propertiesRow) propertiesRow.remove();
				});
				actions.append(remove);
				option.disabled = true;
				select.value = '';
				button.disabled = true;
			}
		});
		form.addEventListener('submit', function() {
			form.querySelectorAll('[data-generated]').forEach(input => input.remove());
			const send = (path, value) => {
				const input = document.createElement('input');
				input.type = 'hidden';
				input.name = form.dataset.prefix + path;
				input.value = value;
				input.dataset.generated = '';
				form.append(input);
			};
			const fields = (node, path) => {
				const isNew = node.hasAttribute('data-new-set') || node.hasAttribute('data-new-group-draft');
				if (node.classList.contains('d-none')) { send(path, '__DELETE__'); return false; }
				if (isNew) {
					send(path + '[Active]', node.querySelector(':scope > div > .row [data-active]').checked ? '1' : '0');
					node.querySelectorAll(':scope > div > .row [data-title]').forEach(input => send(path + '[LANGUAGE][D][' + input.dataset.title + '][Title]', input.value));
				} else {
					node.querySelectorAll(':scope > div > .row [data-field]').forEach(field => {
						const input = field.querySelector('input:not([type=hidden]), textarea, select');
						if (input.type === 'checkbox' ? input.checked !== input.defaultChecked : input.value !== input.defaultValue) {
							send(path + field.dataset.field, input.type === 'checkbox' ? (input.checked ? '1' : '0') : input.value);
						}
					});
				}
				return true;
			};
			form.querySelectorAll('[data-set-id]').forEach(set => {
				const setPath = '[D][' + set.dataset.setId + ']';
				if (!fields(set, setPath)) return;
				set.querySelectorAll('[data-group-id]').forEach(group => {
					const path = setPath + '[ATTRIBUTE_GROUP][D][' + group.dataset.groupId + ']';
					if (!fields(group, path)) return;
					if (group.hasAttribute('data-new-group-draft')) {
						const selected = Array.from(group.querySelectorAll('[data-customer-group]:checked'), input => input.value);
						if (selected.length) send(path + '[CustomerGroup]', selected.join('|'));
					} else {
						const options = Array.from(group.querySelectorAll('[data-customer-id]'));
						if (options.some(option => { const input = option.querySelector('input[type=checkbox]'); return input.checked !== input.defaultChecked; })) {
							send(path + '[CustomerGroup]', options.filter(option => option.querySelector('input[type=checkbox]').checked).map(option => option.dataset.customerId).join('|'));
						}
					}
					group.querySelectorAll('[data-remove-attribute]:not(:disabled)').forEach(input => send(path + '[ATTRIBUTE][D][' + input.dataset.removeAttribute + ']', '__DELETE__'));
					group.querySelectorAll('tr[data-attribute-id]').forEach(row => {
						if (row.classList.contains('d-none')) return;
						const attributePath = path + '[ATTRIBUTE][D][' + row.dataset.attributeId + ']';
						if (row.dataset.newAttribute === '1') send(attributePath + '[_]', '1');
						const propertiesRow = row.nextElementSibling;
						if (!propertiesRow || propertiesRow.dataset.propertiesFor !== row.dataset.attributeId) return;
						propertiesRow.querySelectorAll('[data-attribute-field]:not([hidden])').forEach(field => {
							const input = field.querySelector('input:not([type=hidden]), select');
							if (input && input.value !== field.dataset.initial) send(attributePath + field.dataset.attributeField, input.value);
						});
						if (propertiesRow.querySelector('[data-complex-fields]').hidden) return;
						propertiesRow.querySelectorAll('[data-property-editor]').forEach(editor => {
							editor.querySelectorAll('[data-reset-property]:not(:disabled)').forEach(input => {
								send(attributePath + '[PROPERTY][D][' + input.dataset.resetProperty + ']', '__DELETE__');
							});
							if (editor.dataset.reset === '1') return;
							editor.querySelectorAll('[data-property-field]').forEach(field => {
								const input = field.querySelector('input:not([type=hidden]), textarea, select');
								const value = input.type === 'checkbox' ? (input.checked ? '1' : '0') : input.value;
								const changed = value !== field.dataset.initial;
								if (changed) {
									send(attributePath + field.dataset.propertyField, value);
								}
							});
						});
					});
				});
			});
		});
		{/literal}
	</script>
{/block}

{block name="inner_footer"}
	<div class="bg-body-tertiary border-top p-2 d-flex flex-wrap gap-2">
		<button type="submit" form="attributeSetForm" class="btn btn-primary btn-sm">{i18n key="attribute_set_save"}</button>
		<a class="btn btn-outline-secondary btn-sm" href="?R[Page]=admin__attribute_set.list&amp;R[ModuleId]=fremeo/shop">{i18n key="attribute_set_cancel"}</a>
		<button type="button" data-new-set class="btn btn-outline-primary btn-sm">{i18n key="attribute_set_new"}</button>
	</div>
{/block}
