{block name="account_body"}
	<h1 class="h3">{i18n key="account_user_title"}</h1>
	{if $D.R.AccountUsers.Error|default:''}
		<div class="alert alert-danger" role="alert">
			{if $D.R.AccountUsers.Error == 'account_user_error_account'}{i18n key="account_user_error_account"}
			{else}{i18n key="account_user_error_action"}{/if}
		</div>
	{/if}
	{if $D.R.AccountUsers.AccountId}
		<div class="table-responsive">
			<table class="table table-striped align-middle">
				<thead><tr>
					<th scope="col">{i18n key="account_user_id"}</th>
					<th scope="col">{i18n key="account_user_status"}</th>
					<th scope="col">{i18n key="account_user_name"}</th>
					<th scope="col">{i18n key="account_user_mail"}</th>
					{if $D.R.AccountUsers.Owner}<th scope="col">{i18n key="account_user_actions"}</th>{/if}
				</tr></thead>
				<tbody>
					{foreach $D.ACCOUNT.D[$D.R.AccountUsers.AccountId].USER.D|default:[] as $id => $membership}
						{if (string)$id !== (string)$D.ACCOUNT.D[$D.R.AccountUsers.AccountId].UserId|default:''}
							<tr>
								<td class="text-break">{$id|escape}</td>
								<td>{if $membership.Active|default:0}{i18n key="account_user_active"}{else}{i18n key="account_user_inactive"}{/if}</td>
								<td class="text-break">{$D.USER.D[$id].Name|default:''|escape}</td>
								<td class="text-break">{$D.USER.D[$id].Mail|default:''|escape}</td>
								{if $D.R.AccountUsers.Owner}
									<td>
										{if $membership.Active|default:0}
											<form method="post">
												<input type="hidden" name="R[ACTION]" value="deactivateAccountUser">
												<input type="hidden" name="R[AccountId]" value="{$D.R.AccountUsers.AccountId|escape}">
												<input type="hidden" name="R[UserId]" value="{$id|escape}">
												<button type="submit" class="btn btn-sm btn-outline-danger" title="{i18n key='account_user_deactivate'}" aria-label="{i18n key='account_user_deactivate'}"><i class="fa-solid fa-user-slash" aria-hidden="true"></i></button>
											</form>
										{/if}
									</td>
								{/if}
							</tr>
						{/if}
					{/foreach}
				</tbody>
			</table>
		</div>
	{/if}
{/block}
