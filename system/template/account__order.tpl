{block name="account_body"}
	<h1 class="h3">{i18n key="order_list_title"}</h1>
	{if $D.R.OrderError|default:''}
		<div class="alert alert-danger">{i18n key="checkout_account_error"}</div>
	{else}
		<div class="table-responsive">
			<table class="table table-striped align-middle">
				<thead><tr><th>{i18n key="order_date"}</th><th>{i18n key="order_number"}</th><th class="text-end">{i18n key="checkout_total"}</th><th>{i18n key="order_status"}</th></tr></thead>
				<tbody>
					{foreach $D.ACCOUNT.D[$D.R.MemoAccount.AccountId].ORDER.D|default:[] as $orderId => $order}
						<tr>
							<td>{if strlen($order.DateTime|default:'') == 14}{$order.DateTime|date_format:"%d.%m.%Y %H:%M"}{else}{date('d.m.Y H:i', (int)($order.DateTime|default:0))}{/if}</td>
							<td><a href="?R[Page]=account__order.details&amp;R[ModuleId]=fremeo/shop&amp;R[OrderId]={$orderId|escape:'url'}">{$order.Number|default:$orderId|escape}</a></td>
							<td class="text-end">{number_format($D.R.OrderTotals[$orderId], 2, ',', '.')} €</td>
							<td>{i18n key="order_open"}</td>
						</tr>
					{foreachelse}<tr><td colspan="4">{i18n key="order_empty"}</td></tr>{/foreach}
				</tbody>
			</table>
		</div>
	{/if}
{/block}
