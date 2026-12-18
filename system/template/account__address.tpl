{function name=address_fields accountId='' addressId='' address=[]}
	<div class="row g-3">
		{foreach ['CountryId', 'FName', 'LName', 'Street', 'HNumber', 'City', 'Postcode', 'Phone', 'Mail'] as $field}
			{$inputId = "address-{$addressId}-{$field}"}
			{$inputName = "D[ACCOUNT][D][{$accountId}][ADDRESS][D][{$addressId}][{$field}]"}
			<div class="col-12{if in_array($field, ['FName', 'LName'])} col-md-6{/if}">
				<label class="form-label" for="{$inputId|escape}">
					{if $field == 'FName'}{i18n key="address_first_name"}
					{elseif $field == 'LName'}{i18n key="address_last_name"}
					{elseif $field == 'Street'}{i18n key="address_street"}
					{elseif $field == 'HNumber'}{i18n key="address_house_number"}
					{elseif $field == 'Postcode'}{i18n key="address_postcode"}
					{elseif $field == 'City'}{i18n key="address_city"}
					{elseif $field == 'CountryId'}{i18n key="address_country"}
					{elseif $field == 'Phone'}{i18n key="address_phone"}
					{else}{i18n key="address_mail"}{/if}
					{if !in_array($field, ['Phone', 'Mail'])}<span aria-hidden="true">*</span>{else}<span class="text-body-secondary">({i18n key="address_optional"})</span>{/if}
				</label>
				{if $field == 'Mail'}{$fieldType = 'email'}{elseif $field == 'Phone'}{$fieldType = 'tel'}{else}{$fieldType = 'text'}{/if}
				{input p=['type' => $fieldType, 'id' => $inputId|escape, 'name' => $inputName, 'value' => $address[$field]|default:''|escape, 'required' => !in_array($field, ['Phone', 'Mail']), 'placeholder' => ($field == 'CountryId') ? 'DE' : '']}
			</div>
		{/foreach}
	</div>
{/function}

{function name=address_action}
	<input type="hidden" name="R[ACTION]" value="save">
{/function}

{block name="account_body"}
	<style>
		.address-editing { border: 0 !important; padding: 0 !important; }
		.address-editing [data-address-editor] { width: 100%; }
		.address-editing [data-address-editor][open] > summary, details.address-editing[open] > summary { display: none; }
	</style>
	<div data-address-page>
	<h1 class="h3 mb-4" data-address-heading>{i18n key="address_title"}</h1>
	{if $D.R.AddressPage.Error}
		<div class="alert alert-danger" role="alert">
			{if $D.R.AddressPage.Error == 'address_error_account'}{i18n key="address_error_account"}
			{elseif $D.R.AddressPage.Error == 'address_error_invoice'}{i18n key="address_error_invoice"}
			{elseif $D.R.AddressPage.Error == 'address_error_invoice_delete'}{i18n key="address_error_invoice_delete"}
			{else}{i18n key="address_error_data"}{/if}
		</div>
	{/if}
	{if $D.R.AddressPage.Saved}
		<div class="alert alert-success" role="status">{i18n key="address_saved"}</div>
	{/if}
	{if !$D.R.AddressPage.Error || $D.R.AddressPage.Error != 'address_error_account'}
		{$accountId = $D.R.AddressPage.AccountId}
		{$account = $D.ACCOUNT.D[$accountId]}
		{$invoiceId = $account.InvoiceAddressId|default:''}
		{if $account.ADDRESS.D|default:[]}
			<div class="list-group d-grid gap-3 mb-4" data-address-list>
				{foreach $account.ADDRESS.D as $addressId => $address}
					<div class="list-group-item border rounded p-3 p-md-4" data-address-card>
						<section data-address-id="{$addressId|escape}">
							<div>
								<div class="mb-3 text-break" data-address-summary>
									<div class="d-flex flex-wrap align-items-center gap-2 mb-2">
										{if $invoiceId !== '' && (string)$invoiceId === (string)$addressId}<span class="badge text-bg-success">{i18n key="address_invoice_default"}</span>{/if}
										{if !$address.Active|default:0}<span class="badge text-bg-secondary">{i18n key="address_inactive"}</span>{/if}
									</div>
									<div>
										<h2 class="h6 mb-1">{$address.FName|default:''|escape} {$address.LName|default:''|escape}</h2>
										<span>{$address.Street|default:''|escape} {$address.HNumber|default:''|escape}, {$address.Postcode|default:''|escape} {$address.City|default:''|escape}, {$address.CountryId|default:''|escape}</span>{if $address.Phone|default:''}<span>, {$address.Phone|escape}</span>{/if}{if $address.Mail|default:''}<span>, {$address.Mail|escape}</span>{/if}
									</div>
								</div>
								<div class="d-flex flex-wrap justify-content-end align-items-start gap-2">
								<details data-address-editor>
									<summary class="btn btn-outline-secondary btn-sm" title="{i18n key='address_edit'}" aria-label="{i18n key='address_edit'}"><i class="fa-solid fa-pen" aria-hidden="true"></i></summary>
									<form method="post">
										<h1 class="h3 mb-4">{i18n key="address_edit_title"}</h1>
										{address_action}
										{address_fields accountId=$accountId addressId=$addressId address=$address}
										<div class="mt-3"><label>{input p=['type' => 'checkbox', 'name' => "D[ACCOUNT][D][{$accountId}][ADDRESS][D][{$addressId}][Active]", 'value' => $address.Active|default:0]} {i18n key="address_active"}</label></div>
										<div class="mt-2"><label><input class="form-check-input" type="checkbox" name="{$D.C.Security->registerSecurityD("D[ACCOUNT][D][{$accountId}][InvoiceAddressId]")|escape}" value="{$addressId|escape}" {if (string)$invoiceId === (string)$addressId}checked disabled{/if}> {i18n key="address_set_invoice"}</label></div>
										<p class="small mt-2">{i18n key="address_required_hint"}</p>
										<div class="d-flex justify-content-end flex-wrap gap-2"><button type="submit" class="btn btn-primary">{i18n key="address_save"}</button><button type="button" class="btn btn-outline-secondary" data-address-cancel>{i18n key="address_cancel"}</button></div>
									</form>
								</details>
								<div class="d-flex flex-wrap align-items-center gap-2" data-address-actions>
									<form method="post" data-address-delete-form>
										{address_action}
										<input type="hidden" data-address-delete disabled name="{$D.C.Security->registerSecurityD("D[ACCOUNT][D][{$accountId}][ADDRESS][D][{$addressId}][__DELETE__]")|escape}" value="1">
										{capture assign=deleteConfirm}{i18n key="address_delete_confirm"}{/capture}
										<button type="button" class="btn btn-outline-danger btn-sm" data-address-mark data-confirm="{$deleteConfirm|escape}" title="{i18n key='address_delete'}" aria-label="{i18n key='address_delete'}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
										<span class="d-none" data-address-delete-pending role="status">{i18n key="address_delete_pending"}</span>
										<button type="submit" class="btn btn-danger btn-sm d-none" data-address-delete-save>{i18n key="address_save_delete"}</button>
									</form>
								</div>
								</div>
							</div>
						</section>
					</div>
				{/foreach}
			</div>
		{else}
			<div class="alert alert-info">{i18n key="address_empty"}</div>
		{/if}
		<details class="text-end" data-address-editor data-address-new>
			<summary class="btn btn-primary"><i class="fa-solid fa-plus" aria-hidden="true"></i> {i18n key="address_add"}</summary>
			<form method="post" class="text-start">
				<h1 class="h3 mb-4">{i18n key="address_add"}</h1>
				{address_action}
				{address_fields accountId=$accountId addressId='__NEW__' address=[]}
				<div class="mt-3"><label><input class="form-check-input" type="checkbox" name="{$D.C.Security->registerSecurityD("D[ACCOUNT][D][{$accountId}][InvoiceAddressId]")|escape}" value="__NEW__"> {i18n key="address_set_invoice"}</label></div>
				<p class="small mt-2">{i18n key="address_required_hint"}</p>
				<div class="d-flex justify-content-end flex-wrap gap-2"><button type="submit" class="btn btn-primary">{i18n key="address_save"}</button><button type="button" class="btn btn-outline-secondary" data-address-cancel>{i18n key="address_cancel"}</button></div>
			</form>
		</details>
	{/if}
	</div>
	<script>
	{literal}
	document.addEventListener('toggle', function (event) {
		const editor = event.target;
		if (!editor.matches('[data-address-editor]')) return;
		const page = editor.closest('[data-address-page]');
		const current = editor.closest('[data-address-id]');
		page.querySelector('[data-address-heading]').classList.toggle('d-none', editor.open);
		page.querySelectorAll('[data-address-id]').forEach(function (card) {
			const container = card.closest('[data-address-card]');
			container.classList.toggle('d-none', editor.open && card !== current);
			if (card === current) {
				container.classList.toggle('address-editing', editor.open);
				card.querySelector('[data-address-summary]').classList.toggle('d-none', editor.open);
				card.querySelector('[data-address-actions]').classList.toggle('d-none', editor.open);
			}
		});
		const add = page.querySelector('[data-address-new]');
		if (editor === add) add.classList.toggle('address-editing', editor.open);
		else add.classList.toggle('d-none', editor.open);
	}, true);
	document.addEventListener('click', function (event) {
		const cancel = event.target.closest('[data-address-cancel]');
		if (cancel) {
			const form = cancel.closest('form');
			form.reset();
			form.querySelectorAll('[ischanged]').forEach(function (input) { input_onmouseout(input); });
			cancel.closest('details').open = false;
			return;
		}
		const button = event.target.closest('[data-address-mark]');
		if (!button || !confirm(button.dataset.confirm)) return;
		const form = button.closest('[data-address-delete-form]');
		const card = form.closest('[data-address-id]');
		card.querySelectorAll('[data-address-summary], details, [data-address-actions] > form:not([data-address-delete-form])').forEach(function (element) {
			element.classList.add('d-none');
			element.querySelectorAll('input, button').forEach(function (input) { input.disabled = true; });
		});
		form.querySelector('[data-address-delete]').disabled = false;
		form.querySelector('[data-address-delete-pending]').classList.remove('d-none');
		form.querySelector('[data-address-delete-save]').classList.remove('d-none');
		button.classList.add('d-none');
	});
	{/literal}
	</script>
{/block}
