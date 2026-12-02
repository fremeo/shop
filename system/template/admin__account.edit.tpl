{block name="inner_body"}
	<h1 class="h4 mb-3">{i18n key="account_edit_title"}</h1>
	{if $D.R.AccountEdit.Error}
		<div class="alert alert-danger" role="alert">
			{if $D.R.AccountEdit.Error == 'account_edit_error_id'}{i18n key="account_edit_error_id"}
			{elseif $D.R.AccountEdit.Error == 'account_edit_error_missing'}{i18n key="account_edit_error_missing"}
			{else}{i18n key="account_edit_error_data"}{/if}
		</div>
	{/if}
	{if $D.R.AccountEdit.Saved}
		<div class="alert alert-success" role="status">{i18n key="account_list_saved"}</div>
	{/if}
	{if $D.R.AccountEdit.Id !== null}
		{$accountId = $D.R.AccountEdit.Id}
		{$account = $D.ACCOUNT.D[$accountId]}
		<div class="mb-3 text-break">
			<strong>{$account.Name|default:''|escape}</strong>
			<span class="text-body-secondary">{i18n key="account_list_number"}: {$account.Number|default:''|escape} · {i18n key="account_list_id"}: {$accountId|escape}</span>
		</div>
		<form method="post" id="accountEditForm">
			<input type="hidden" name="R[ACTION]" value="save">
			<h2 class="h5">{i18n key="account_edit_addresses"}</h2>
			{if $account.ADDRESS.D|default:[]}
				<p class="small text-body-secondary">{i18n key="account_edit_invoice_hint"}</p>
				<div class="table-responsive">
					<table class="table table-sm table-striped align-middle">
						<thead>
							<tr>
								<th scope="col">{i18n key="account_edit_address"}</th>
								<th scope="col" class="text-center">{i18n key="account_list_active"}</th>
								<th scope="col">{i18n key="account_edit_invoice_default"}</th>
								<th scope="col">{i18n key="account_list_actions"}</th>
							</tr>
						</thead>
						<tbody>
							{$accountInvoiceAddressId = $account.InvoiceAddressId|default:''}
							{foreach $account.ADDRESS.D as $addressId => $address}
								{$addressActive = $address.Active|default:0}
								<tr data-address-id="{$addressId|escape}">
									<th scope="row" class="text-break">
										<div>{$address.FName|default:''|escape} {$address.LName|default:''|escape}</div>
										<div class="fw-normal">{$address.Street|default:''|escape} {$address.HNumber|default:''|escape}</div>
										<div class="fw-normal">{$address.Postcode|default:''|escape} {$address.City|default:''|escape} {$address.CountryId|default:''|escape}</div>
									</th>
									<td class="text-center">
										<label>
											{input p=['type' => 'checkbox', 'name' => "D[ACCOUNT][D][{$accountId}][ADDRESS][D][{$addressId}][Active]", 'value' => $address.Active|default:0]}
											<span class="visually-hidden">{i18n key="account_list_active"}</span>
										</label>
									</td>
									<td>
										<div class="form-check">
											<input class="form-check-input" type="radio" id="account-invoice-{$addressId|escape}" name="{$D.C.Security->registerSecurityD("D[ACCOUNT][D][{$accountId}][InvoiceAddressId]")|escape}" value="{$addressId|escape}" {if $accountInvoiceAddressId == $addressId}checked{/if} {if $addressActive <= 0}disabled{/if}>
											<label class="form-check-label" for="account-invoice-{$addressId|escape}">
												{if $accountInvoiceAddressId == $addressId && $addressActive <= 0}
													{i18n key="account_edit_invoice_inactive"}
												{else}
													{i18n key="account_edit_invoice_select"}
												{/if}
											</label>
										</div>
									</td>
									<td>
										<details>
											<summary class="btn btn-outline-primary btn-sm">{i18n key="account_edit_edit_address"}</summary>
											<div class="border rounded p-3 mt-2">
												<div class="row g-3">
													{foreach ['FName', 'LName', 'Street', 'HNumber', 'Postcode', 'City', 'CountryId', 'Phone', 'Mail'] as $field}
														<div class="col-12 col-md-6 col-xl-4">
															<label class="form-label" for="account-address-{$addressId|escape}-{$field}">
																{if $field == 'FName'}{i18n key="account_edit_first_name"}
																{elseif $field == 'LName'}{i18n key="account_edit_last_name"}
																{elseif $field == 'Street'}{i18n key="account_edit_street"}
																{elseif $field == 'HNumber'}{i18n key="account_edit_house_number"}
																{elseif $field == 'Postcode'}{i18n key="account_edit_postcode"}
																{elseif $field == 'City'}{i18n key="account_edit_city"}
																{elseif $field == 'CountryId'}{i18n key="account_edit_country"}
																{elseif $field == 'Phone'}{i18n key="account_edit_phone"}
																{else}{i18n key="account_edit_mail"}{/if}
															</label>
															{input p=['type' => 'text', 'id' => "account-address-{$addressId}-{$field}"|escape, 'name' => "D[ACCOUNT][D][{$accountId}][ADDRESS][D][{$addressId}][{$field}]", 'value' => $address[$field]|default:''|escape]}
														</div>
													{/foreach}
												</div>
												<div class="mt-3">
													{capture assign="deleteTitle"}{i18n key="account_list_delete"}{/capture}
													{capture assign="deleteConfirm"}{i18n key="account_edit_delete_address_confirm"}{/capture}
													<input type="hidden" data-address-delete name="{$D.C.Security->registerSecurityD("D[ACCOUNT][D][{$accountId}][ADDRESS][D][{$addressId}][__DELETE__]")|escape}" value="1" disabled>
													<button type="button" class="btn btn-outline-danger btn-sm" title="{$deleteTitle|escape}" aria-label="{$deleteTitle|escape}" data-confirm="{$deleteConfirm|escape}" onclick="if (confirm(this.dataset.confirm)) { var address = this.closest('tr'); address.querySelector('[data-address-delete]').disabled = false; address.classList.add('d-none'); }"><i class="fa-solid fa-trash" aria-hidden="true"></i> {$deleteTitle|escape}</button>
												</div>
											</div>
										</details>
									</td>
								</tr>
							{/foreach}
						</tbody>
					</table>
				</div>
			{else}
				<div class="alert alert-info">{i18n key="account_edit_no_addresses"}</div>
			{/if}

			<h2 class="h5 mt-4">{i18n key="account_list_users"}</h2>
			{$hasMembers = false}
			{foreach $account.USER.D|default:[] as $userId => $membership}
				{if (string)$userId !== (string)$account.UserId|default:''}{$hasMembers = true}{/if}
			{/foreach}
			<div class="d-flex flex-wrap gap-2 mb-3">
				<label for="account-user-search" class="visually-hidden">{i18n key="account_edit_user_search"}</label>
				<input type="search" id="account-user-search" class="form-control w-auto" placeholder="{i18n key='account_edit_user_search'}">
				<label for="account-user-choice" class="visually-hidden">{i18n key="account_edit_user_choose"}</label>
				<select id="account-user-choice" class="form-select w-auto">
					<option value="">{i18n key="account_edit_user_choose"}</option>
					{foreach $D.USER.D|default:[] as $userId => $user}
						{if $user.Active|default:0 && (string)$userId !== (string)$account.UserId|default:'' && !isset($account.USER.D[$userId])}
							<option value="{$userId|escape}" data-search="{$user.Name|default:''|escape} {$user.Mail|default:''|escape}">{$user.Name|default:$userId|escape} ({$user.Mail|default:''|escape})</option>
						{/if}
					{/foreach}
				</select>
				<button type="button" class="btn btn-outline-primary" id="account-user-add" title="{i18n key='account_edit_user_add'}" aria-label="{i18n key='account_edit_user_add'}"><i class="fa-solid fa-plus" aria-hidden="true"></i></button>
			</div>
			{if !$hasMembers}
				<div class="alert alert-info" id="account-user-empty">{i18n key="account_edit_no_users"}</div>
			{/if}
			<div class="table-responsive" id="account-user-table" {if !$hasMembers}hidden{/if}>
				<table class="table table-striped align-middle">
					<thead>
						<tr>
							<th scope="col">{i18n key="account_list_id"}</th>
							<th scope="col">{i18n key="account_list_name"}</th>
							<th scope="col">{i18n key="account_edit_mail"}</th>
							<th scope="col">{i18n key="account_edit_login_status"}</th>
							<th scope="col">{i18n key="account_edit_membership_active"}</th>
						</tr>
					</thead>
					<tbody>
						{foreach $account.USER.D|default:[] as $userId => $membership}
							{if (string)$userId !== (string)$account.UserId|default:''}
							<tr data-user-id="{$userId|escape}">
								<th scope="row" class="text-break">{$userId|escape}</th>
								<td class="text-break">{$D.USER.D[$userId].Name|default:''|escape}</td>
								<td class="text-break">{$D.USER.D[$userId].Mail|default:''|escape}</td>
								<td>
									{if !isset($D.USER.D[$userId])}{i18n key="account_edit_user_missing"}
									{elseif $D.USER.D[$userId].Active|default:0 > 0}{i18n key="account_list_active"}
									{else}{i18n key="account_edit_inactive"}{/if}
								</td>
								<td>
									<label>{input p=['type' => 'checkbox', 'name' => "D[ACCOUNT][D][{$accountId}][USER][D][{$userId}][Active]", 'value' => $membership.Active|default:0]} <span class="visually-hidden">{i18n key="account_edit_membership_active"}</span></label>
								</td>
							</tr>
							{/if}
						{/foreach}
						{foreach $D.USER.D|default:[] as $userId => $user}
							{if $user.Active|default:0 && (string)$userId !== (string)$account.UserId|default:'' && !isset($account.USER.D[$userId])}
								<tr data-pending-user="{$userId|escape}" hidden>
									<th scope="row" class="text-break">{$userId|escape}</th><td class="text-break">{$user.Name|default:''|escape}</td><td class="text-break">{$user.Mail|default:''|escape}</td>
									<td>{i18n key="account_list_active"}</td>
									<td>
										<input type="hidden" name="{$D.C.Security->registerSecurityD("D[ACCOUNT][D][{$accountId}][USER][D][{$userId}][Active]")|escape}" value="1" disabled>
										<button type="button" class="btn btn-sm btn-outline-danger" data-remove-pending title="{i18n key='account_edit_user_remove_pending'}" aria-label="{i18n key='account_edit_user_remove_pending'}"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
									</td>
								</tr>
							{/if}
						{/foreach}
					</tbody>
				</table>
			</div>
		</form>
	{/if}
<script>
{literal}
document.addEventListener('DOMContentLoaded', function () {
	const search = document.getElementById('account-user-search');
	const choice = document.getElementById('account-user-choice');
	const add = document.getElementById('account-user-add');
	const empty = document.getElementById('account-user-empty');
	const table = document.getElementById('account-user-table');
	if (!search || !choice || !add) return;
	const rows = Array.from(document.querySelectorAll('[data-pending-user]'));
	const filter = () => {
		const term = search.value.trim().toLocaleLowerCase();
		if (empty) empty.hidden = rows.some(row => !row.hidden);
		if (empty) table.hidden = !empty.hidden;
		for (const option of Array.from(choice.options).slice(1)) {
			const row = rows.find(item => item.dataset.pendingUser === option.value);
			option.hidden = !row.hidden || !option.dataset.search.toLocaleLowerCase().includes(term);
			option.disabled = option.hidden;
		}
		if (choice.selectedOptions[0] && choice.selectedOptions[0].disabled) choice.value = '';
	};
	search.addEventListener('input', filter);
	add.addEventListener('click', () => {
		const row = rows.find(item => item.dataset.pendingUser === choice.value);
		if (!row) return;
		row.hidden = false;
		row.querySelector('input').disabled = false;
		choice.value = '';
		filter();
	});
	for (const row of rows) {
		row.querySelector('[data-remove-pending]').addEventListener('click', () => {
			row.hidden = true;
			row.querySelector('input').disabled = true;
			filter();
		});
	}
});
{/literal}
</script>
{/block}

{block name="inner_footer"}
	<div class="bg-body-tertiary border-top p-2 d-flex flex-wrap gap-2">
		{if $D.R.AccountEdit.Id !== null}
			<button type="submit" form="accountEditForm" class="btn btn-primary btn-sm">{i18n key="account_list_save"}</button>
		{/if}
		<a class="btn btn-outline-secondary btn-sm" href="?R[ModuleId]=fremeo/shop&amp;R[Page]=admin__account.list">{i18n key="account_list_cancel"}</a>
	</div>
{/block}
