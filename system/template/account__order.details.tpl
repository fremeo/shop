{block name="account_body"}
	<h1 class="h3">{i18n key="order_details_title"}</h1>
	{if $D.R.OrderError|default:''}
		<div class="alert alert-danger">{i18n key="order_not_found"}</div>
	{else}
		{$order = $D.ACCOUNT.D[$D.R.MemoAccount.AccountId].ORDER.D[$D.R.OrderId]}
		<p>{i18n key="order_number"}: {$order.Number|default:$D.R.OrderId|escape}</p>
		<div class="row g-3">
			<div class="col-md-6"><h2 class="h5">{i18n key="checkout_billing_address"}</h2>
				{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/order_address.tpl" address=$order}
			</div>
			<div class="col-md-6"><h2 class="h5">{i18n key="checkout_delivery_address"}</h2>
				{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/order_address.tpl" address=$order.DELIVERY.D[0]|default:$order}
			</div>
		</div>
		<h2 class="h5">{i18n key="checkout_payment_label"}</h2><p>{$D.PAYMENT.D[$order.PaymentId|default:''].LANGUAGE.D.DE.Title|default:$order.PaymentId|default:''|escape}</p>
		<h2 class="h5">{i18n key="checkout_shipping_label"}</h2><p>{$D.SHIPPING.D[$order.DELIVERY.D[0].ShippingId|default:''].LANGUAGE.D.DE.Title|default:''|escape}</p>
		{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/order_items.tpl" items=$order.ARTICLE.D|default:[] shipping=[] total=$D.R.OrderTotals[$D.R.OrderId]}
	{/if}
	<a class="btn btn-outline-secondary" href="?R[Page]=account__order&amp;R[ModuleId]=fremeo/shop">{i18n key="checkout_view_orders"}</a>
{/block}
