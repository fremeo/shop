{block name="account_navi_left" prepend}
	<a class="nav-link" href="account/order"><i class="fas fa-clipboard-list"></i> Meine Bestellungen</a>
	<a class="nav-link" href="account/address"><i class="fas fa-address-book"></i> Meine Adressen</a>
	<a class="nav-link" href="account/memo"><i class="far fa-list-alt"></i> Meine Merkzetel</a>
	<a class="nav-link" href="account/user"><i class="fas fa-users"></i> Benutzer</a>
{/block}

{block name="account_body"}
	<h1 class="h3">{i18n key="account_overview_title"}</h1>
	<p class="text-body-secondary">{i18n key="account_overview_memo_only"}</p>
	{if $D.R.MemoAccount.Error|default:''}
		<div class="alert alert-danger" role="alert">{i18n key="account_overview_error"}</div>
	{/if}
	{if $D.R.MemoAccount.Accounts|default:[]}
		<form method="post">
			<input type="hidden" name="R[ACTION]" value="memoAccount">
			<label for="overview-account" class="form-label">{i18n key="account_overview_selected"}</label>
			<select id="overview-account" name="R[AccountId]" class="form-select">
				<option value="">{i18n key="account_overview_select"}</option>
				{foreach $D.R.MemoAccount.Accounts as $id => $name}
					<option value="{$id|escape}" {if (string)$id === (string)$D.R.MemoAccount.AccountId}selected{/if}>{$name|escape}</option>
				{/foreach}
			</select>
			<button type="submit" class="btn btn-primary mt-2">{i18n key="account_overview_change"}</button>
		</form>
	{else}
		<div class="alert alert-info">{i18n key="account_overview_none"}</div>
	{/if}
{/block}