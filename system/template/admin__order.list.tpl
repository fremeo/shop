{block name="inner_body"}
	<h1 class="h4">{i18n key="order_admin_title"}</h1>
	<div class="table-responsive">
		<table class="table table-striped table-hover align-middle">
			<thead><tr>
				<th>{i18n key="order_number"}</th><th>{i18n key="order_date"}</th>
				<th>{i18n key="order_admin_account"}</th><th>{i18n key="checkout_billing_address"}</th>
				<th>{i18n key="checkout_total"}</th><th>{i18n key="order_admin_deliveries"}</th><th></th>
			</tr></thead>
			<tbody>
				{foreach $D.R.OrderAdmin.Rows as $row}
					{$account = $D.ACCOUNT.D[$row.AccountId]}
					{$order = $account.ORDER.D[$row.OrderId]}
					<tr>
						<td class="text-break">{$order.Number|default:$row.OrderId|escape}</td>
						<td>{if $row.DateTime}{date('d.m.Y H:i', $row.DateTime)}{/if}</td>
						<td class="text-break">{$account.Name|default:$row.AccountId|escape}</td>
						<td class="text-break">{$order.FName|default:''|escape} {$order.LName|default:''|escape}<br>{$order.Mail|default:''|escape}</td>
						<td>{number_format($row.Total, 2, ',', '.')} €</td>
						<td>
							{foreach $order.DELIVERY.D|default:[] as $deliveryId => $delivery}
								<div class="text-break">{$deliveryId|escape}{if $delivery.TrackingNumber|default:''}: {$delivery.TrackingNumber|escape}{/if}</div>
							{/foreach}
						</td>
						<td>
							<a class="btn btn-sm btn-outline-primary" href="?R[Page]=admin__order.edit&amp;R[ModuleId]=fremeo/shop&amp;R[AccountId]={$row.AccountId|escape:'url'}&amp;R[Id]={$row.OrderId|escape:'url'}" title="{i18n key='order_admin_edit'}" aria-label="{i18n key='order_admin_edit'}"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
						</td>
					</tr>
				{foreachelse}<tr><td colspan="7">{i18n key="order_empty"}</td></tr>{/foreach}
			</tbody>
		</table>
	</div>
{/block}
