{block name="inner_body"}
	{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/method_items.tpl"}
	{capture assign="itemRemove"}{i18n key="payment_item_remove"}{/capture}
	{capture assign="uploadMessage"}{i18n key="payment_upload_not_supported"}{/capture}
	{capture assign="paymentActive"}{i18n key="payment_active"}{/capture}
	{capture assign="paymentEdit"}{i18n key="payment_edit"}{/capture}
	{capture assign="paymentDelete"}{i18n key="payment_delete"}{/capture}
	{capture assign="paymentDeleteConfirm"}{i18n key="payment_delete_confirm"}{/capture}
	<h1 class="h4">{i18n key="payment_list_title"}</h1>
	{$paymentId = $D.R.Id|default:''}
	{$paymentEditing = isset($D.PAYMENT.D[$paymentId])}
	{if !$paymentEditing}
		<form method="post" id="paymentForm" data-method-form action="?R[Page]=admin__payment.list&amp;R[ModuleId]=fremeo/shop">
			<input type="hidden" name="R[ACTION]" value="save">
			<div class="table-responsive">
				<table class="table table-striped table-hover align-middle">
					<thead><tr>
						<th scope="col">{i18n key="payment_id"}</th>
						<th scope="col">{i18n key="payment_title"}</th>
						<th scope="col">{i18n key="payment_sort"}</th>
						<th scope="col">{i18n key="payment_active"}</th>
						<th scope="col" class="text-end">{i18n key="payment_actions"}</th>
					</tr></thead>
					<tbody>
						{foreach $D.PAYMENT.D|default:[] as $id => $payment}
							<tr>
								<th scope="row" class="text-break">{$id|escape}</th>
								<td class="text-break">{$payment.LANGUAGE.D.DE.Title|default:$id|escape}</td>
								<td>{$payment.Sort|default:''|escape}</td>
								<td>{input p=['type' => 'checkbox', 'name' => "D[PAYMENT][D][{$id}][Active]", 'value' => $payment.Active|default:0, 'title' => $paymentActive|escape]}</td>
								<td class="text-end text-nowrap">
									<a class="btn btn-outline-primary btn-sm" href="?R[Page]=admin__payment.list&amp;R[ModuleId]=fremeo/shop&amp;R[Id]={$id|escape:'url'}" title="{$paymentEdit|escape}" aria-label="{$paymentEdit|escape}"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
									<input type="hidden" data-delete-marker name="{$D.C.Security->registerSecurityD("D[PAYMENT][D][{$id}]")|escape}" value="__DELETE__" disabled>
									<button type="button" class="btn btn-outline-danger btn-sm" data-method-delete data-confirm="{$paymentDeleteConfirm|escape}" title="{$paymentDelete|escape}" aria-label="{$paymentDelete|escape}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
								</td>
							</tr>
						{foreachelse}
							<tr><td colspan="5">{i18n key="payment_empty"}</td></tr>
						{/foreach}
					</tbody>
				</table>
			</div>
		</form>
	{else}
		{$payment = $D.PAYMENT.D[$paymentId]}
		{$languages = json_decode($D.SETTING.D['Language'].Value|default:'{}', true)}
		{if !$languages}{$languages = ['DE' => ['Active' => 1]]}{/if}
		<h2 class="h5">{if $D.R.ACTION|default:'' == 'new'}{i18n key="payment_new"}{else}{i18n key="payment_edit"}{/if} <small class="text-body-secondary">{$paymentId|escape}</small></h2>
		<form method="post" id="paymentForm" data-method-form data-method-id="{$paymentId|escape}" data-draft-key="R[DraftPayment]" data-draft-error="{i18n key='payment_item_error'}" data-new="{if $D.R.ACTION|default:'' == 'new'}1{else}0{/if}" action="?R[Page]=admin__payment.list&amp;R[ModuleId]=fremeo/shop">
			<input type="hidden" name="R[ACTION]" value="save">
			<div class="mb-3" data-method-active>
				<label>{input p=['type' => 'checkbox', 'name' => "D[PAYMENT][D][{$paymentId}][Active]", 'value' => $payment.Active|default:0, 'title' => $paymentActive|escape]} {i18n key="payment_active"}</label>
			</div>
			<label class="d-block mb-3">{i18n key="payment_sort"}
				{input p=['type' => 'number', 'name' => "D[PAYMENT][D][{$paymentId}][Sort]", 'value' => $payment.Sort|default:''|escape, 'step' => '1']}
			</label>
			{foreach $languages as $languageId => $language}
				{if $language.Active|default:0}
					<label class="d-block mb-3">{i18n key="payment_title"} ({$languageId|escape})
						{input p=['type' => 'text', 'name' => "D[PAYMENT][D][{$paymentId}][LANGUAGE][D][{$languageId}][Title]", 'value' => $payment.LANGUAGE.D[$languageId].Title|default:''|escape]}
					</label>
					<label class="d-block mb-3">{i18n key="payment_description"} ({$languageId|escape})
						{input p=['type' => 'textarea', 'name' => "D[PAYMENT][D][{$paymentId}][LANGUAGE][D][{$languageId}][Description]", 'value' => $payment.LANGUAGE.D[$languageId].Description|default:''|escape]}
					</label>
				{/if}
			{/foreach}
			<h3 class="h6">{i18n key="payment_attributes"}</h3>
			<div class="table-responsive">
				<table class="table table-striped align-middle">
					<thead><tr><th scope="col">{i18n key="payment_title"}</th><th scope="col">{i18n key="payment_values"}</th></tr></thead>
					<tbody>
						{foreach $D.ATTRIBUTE.D|default:[] as $attributeId => $attribute}
							{if $attribute.Section|default:'' == 'PAYMENT'}
								{$attributePath = "D[PAYMENT][D][{$paymentId}][ATTRIBUTE][D][{$attributeId}]"}
								{$properties = $attribute.PROPERTY.D|default:[]}
								<tr data-method-attribute="{$attributeId|escape}">
									<th scope="row" class="text-break" style="width:20%">{$attribute.LANGUAGE.D.DE.Title|default:$attributeId|escape}</th>
									<td>
										<div data-method-items data-min="{$attribute.ItemMin|default:''|escape}" data-max="{$attribute.ItemMax|default:''|escape}">
											{foreach $payment.ATTRIBUTE.D[$attributeId].ITEM.D|default:[] as $itemId => $item}
												{call name="method_item" path=$attributePath itemId=$itemId item=$item properties=$properties languages=$languages removeLabel=$itemRemove uploadMessage=$uploadMessage}
											{foreachelse}
												{if $properties && ($attribute.ItemMax|default:1) != 0}
													{call name="method_item" path=$attributePath itemId=0 properties=$properties languages=$languages removeLabel=$itemRemove uploadMessage=$uploadMessage}
												{/if}
											{/foreach}
										</div>
										{if $properties}
											<template data-method-item-template>{call name="method_item" path=$attributePath itemId=$D.R.PaymentDraftItem properties=$properties languages=$languages removeLabel=$itemRemove uploadMessage=$uploadMessage}</template>
											<div class="d-flex align-items-center gap-2">
												<button type="button" class="btn btn-outline-primary btn-sm py-0 px-1" data-method-add-item title="{i18n key='payment_item_add'}" aria-label="{i18n key='payment_item_add'}"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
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
		<button type="submit" form="paymentForm" class="btn btn-primary btn-sm">{i18n key="payment_save"}</button>
		<a class="btn btn-outline-secondary btn-sm" href="?R[Page]=admin__payment.list&amp;R[ModuleId]=fremeo/shop">{i18n key="payment_cancel"}</a>
		{if !$paymentEditing}
			<a class="btn btn-outline-primary btn-sm" href="?R[Page]=admin__payment.list&amp;R[ModuleId]=fremeo/shop&amp;R[ACTION]=new">{i18n key="payment_new"}</a>
		{/if}
	</div>
{/block}
