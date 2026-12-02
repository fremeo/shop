{block name="inner_body"}
	<div class="container py-4">
		{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/checkout_error.tpl"}
		{if $D.R.CheckoutComplete && !$D.R.Checkout.Error|default:''}
			<h1 class="h3">{i18n key="checkout_thanks"}</h1>
			<p>{i18n key="checkout_order_saved"} <strong>{$D.R.CompletedOrder.OrderId|escape}</strong></p>
			<a class="btn btn-primary" href="?R[Page]=account__order&amp;R[ModuleId]=fremeo/shop">{i18n key="checkout_view_orders"}</a>
		{else}
			<a class="btn btn-outline-secondary" href="?R[Page]=frontend__checkout_step3&amp;R[ModuleId]=fremeo/shop">{i18n key="checkout_next_review"}</a>
		{/if}
	</div>
{/block}
