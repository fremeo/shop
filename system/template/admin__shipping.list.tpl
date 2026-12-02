{block name="inner_body"}
	{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/method_items.tpl"}
	{capture assign="itemRemove"}{i18n key="shipping_item_remove"}{/capture}
	{capture assign="uploadMessage"}{i18n key="shipping_upload_not_supported"}{/capture}
	<h1 class="h4">{i18n key="shipping_list_title"}</h1>
	{capture assign="shippingActive"}{i18n key="shipping_active"}{/capture}
	{capture assign="shippingEdit"}{i18n key="shipping_edit"}{/capture}
	{capture assign="shippingDelete"}{i18n key="shipping_delete"}{/capture}
	{capture assign="shippingDeleteConfirm"}{i18n key="shipping_delete_confirm"}{/capture}
	{$shippingId = $D.R.Id|default:''}
	{$shippingEditing = isset($D.SHIPPING.D[$shippingId])}
	{if !$shippingEditing}
		<form method="post" id="shippingForm" data-method-form action="?R[Page]=admin__shipping.list&amp;R[ModuleId]=fremeo/shop">
			<input type="hidden" name="R[ACTION]" value="save">
			<div class="table-responsive">
				<table class="table table-striped table-hover align-middle">
					<thead><tr>
						<th scope="col">{i18n key="shipping_id"}</th>
						<th scope="col">{i18n key="shipping_title"}</th>
						<th scope="col">{i18n key="shipping_tracking_url"}</th>
						<th scope="col">{i18n key="shipping_active"}</th>
						<th scope="col" class="text-end">{i18n key="shipping_actions"}</th>
					</tr></thead>
					<tbody>
						{foreach $D.SHIPPING.D|default:[] as $id => $shipping}
							<tr>
								<th scope="row" class="text-break">{$id|escape}</th>
								<td class="text-break">{$shipping.LANGUAGE.D.DE.Title|default:$id|escape}</td>
								<td class="text-break">{$shipping.TrackingUrl|default:''|escape}</td>
								<td>{input p=['type' => 'checkbox', 'name' => "D[SHIPPING][D][{$id}][Active]", 'value' => $shipping.Active|default:0, 'title' => $shippingActive|escape]}</td>
								<td class="text-end text-nowrap">
									<a class="btn btn-outline-primary btn-sm" href="?R[Page]=admin__shipping.list&amp;R[ModuleId]=fremeo/shop&amp;R[Id]={$id|escape:'url'}" title="{$shippingEdit|escape}" aria-label="{$shippingEdit|escape}"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
									<input type="hidden" data-delete-marker name="{$D.C.Security->registerSecurityD("D[SHIPPING][D][{$id}]")|escape}" value="__DELETE__" disabled>
									<button type="button" class="btn btn-outline-danger btn-sm" data-method-delete data-confirm="{$shippingDeleteConfirm|escape}" title="{$shippingDelete|escape}" aria-label="{$shippingDelete|escape}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
								</td>
							</tr>
						{foreachelse}
							<tr><td colspan="5">{i18n key="shipping_empty"}</td></tr>
						{/foreach}
					</tbody>
				</table>
			</div>
		</form>
	{else}
		{$shipping = $D.SHIPPING.D[$shippingId]}
		{$languages = json_decode($D.SETTING.D['Language'].Value|default:'{}', true)}
		{if !$languages}{$languages = ['DE' => ['Active' => 1]]}{/if}
		<h2 class="h5">{if $D.R.ACTION|default:'' == 'new'}{i18n key="shipping_new"}{else}{i18n key="shipping_edit"}{/if} <small class="text-body-secondary">{$shippingId|escape}</small></h2>
		<form method="post" id="shippingForm" data-method-form data-method-id="{$shippingId|escape}" data-draft-key="R[DraftShipping]" data-draft-error="{i18n key='shipping_item_error'}" data-new="{if $D.R.ACTION|default:'' == 'new'}1{else}0{/if}" action="?R[Page]=admin__shipping.list&amp;R[ModuleId]=fremeo/shop">
			<input type="hidden" name="R[ACTION]" value="save">
			<div class="mb-3" data-method-active>
				<label>{input p=['type' => 'checkbox', 'name' => "D[SHIPPING][D][{$shippingId}][Active]", 'value' => $shipping.Active|default:0, 'title' => $shippingActive|escape]} {i18n key="shipping_active"}</label>
			</div>
			<label class="d-block mb-3">{i18n key="shipping_tracking_url"}
				{input p=['type' => 'text', 'name' => "D[SHIPPING][D][{$shippingId}][TrackingUrl]", 'value' => $shipping.TrackingUrl|default:''|escape]}
			</label>
			{foreach $languages as $languageId => $language}
				{if $language.Active|default:0}
					<label class="d-block mb-3">{i18n key="shipping_title"} ({$languageId|escape})
						{input p=['type' => 'text', 'name' => "D[SHIPPING][D][{$shippingId}][LANGUAGE][D][{$languageId}][Title]", 'value' => $shipping.LANGUAGE.D[$languageId].Title|default:''|escape]}
					</label>
					<label class="d-block mb-3">{i18n key="shipping_description"} ({$languageId|escape})
						{input p=['type' => 'textarea', 'name' => "D[SHIPPING][D][{$shippingId}][LANGUAGE][D][{$languageId}][Description]", 'value' => $shipping.LANGUAGE.D[$languageId].Description|default:''|escape]}
					</label>
				{/if}
			{/foreach}
			<h3 class="h6">{i18n key="shipping_attributes"}</h3>
			<div class="table-responsive">
				<table class="table table-striped align-middle">
					<thead><tr><th scope="col">{i18n key="shipping_title"}</th><th scope="col">{i18n key="shipping_values"}</th></tr></thead>
					<tbody>
						{foreach $D.ATTRIBUTE.D|default:[] as $attributeId => $attribute}
							{if $attribute.Section|default:'' == 'SHIPPING'}
								{$attributePath = "D[SHIPPING][D][{$shippingId}][ATTRIBUTE][D][{$attributeId}]"}
								{$properties = $attribute.PROPERTY.D|default:[]}
								<tr data-method-attribute="{$attributeId|escape}">
									<th scope="row" class="text-break" style="width:20%">{$attribute.LANGUAGE.D.DE.Title|default:$attributeId|escape}</th>
									<td>
										<div data-method-items data-min="{$attribute.ItemMin|default:''|escape}" data-max="{$attribute.ItemMax|default:''|escape}">
											{foreach $shipping.ATTRIBUTE.D[$attributeId].ITEM.D|default:[] as $itemId => $item}
												{call name="method_item" path=$attributePath itemId=$itemId item=$item properties=$properties languages=$languages removeLabel=$itemRemove uploadMessage=$uploadMessage}
											{foreachelse}
												{if $properties && ($attribute.ItemMax|default:1) != 0}
													{call name="method_item" path=$attributePath itemId=0 properties=$properties languages=$languages removeLabel=$itemRemove uploadMessage=$uploadMessage}
												{/if}
											{/foreach}
										</div>
										{if $properties}
											<template data-method-item-template>{call name="method_item" path=$attributePath itemId=$D.R.ShippingDraftItem properties=$properties languages=$languages removeLabel=$itemRemove uploadMessage=$uploadMessage}</template>
											<div class="d-flex align-items-center gap-2">
												<button type="button" class="btn btn-outline-primary btn-sm py-0 px-1" data-method-add-item title="{i18n key='shipping_item_add'}" aria-label="{i18n key='shipping_item_add'}"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
												<small class="text-body-secondary" data-method-item-count></small>
											</div>
										{/if}
									</td>
								</tr>
							{/if}
						{/foreach}
					</tbody>
				</table>
			</div>
		</form>
	{/if}
	{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/method_form.tpl"}
{/block}

{block name="inner_footer"}
	<div class="bg-body-tertiary border-top p-2 d-flex flex-wrap gap-2">
		<button type="submit" form="shippingForm" class="btn btn-primary btn-sm">{i18n key="shipping_save"}</button>
		<a class="btn btn-outline-secondary btn-sm" href="?R[Page]=admin__shipping.list&amp;R[ModuleId]=fremeo/shop">{i18n key="shipping_cancel"}</a>
		{if !$shippingEditing}
			<a class="btn btn-outline-primary btn-sm" href="?R[Page]=admin__shipping.list&amp;R[ModuleId]=fremeo/shop&amp;R[ACTION]=new">{i18n key="shipping_new"}</a>
		{/if}
	</div>
{/block}
