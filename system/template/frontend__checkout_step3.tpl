{block name="inner_body"}
	<div class="container py-3">
		<ol class="breadcrumb"><li class="breadcrumb-item">{i18n key="checkout_address_step"}</li><li class="breadcrumb-item">{i18n key="checkout_shipping_step"}</li><li class="breadcrumb-item active">{i18n key="checkout_review_step"}</li></ol>
		<h1 class="h3">{i18n key="checkout_review_title"}</h1>
		{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/checkout_error.tpl"}
		{if !$D.R.Checkout.Error}
			<form method="post" action="?R[Page]=frontend__checkout_thankyou&amp;R[ModuleId]=fremeo/shop" class="card">
				<input type="hidden" name="R[ACTION]" value="goCheckout">
				<input type="hidden" name="R[OrderId]" value="{$D.R.Checkout.OrderId|escape}">
				<input type="hidden" name="R[AccountId]" value="{$D.R.Checkout.AccountId|escape}">
				<div class="card-body">
					{if $D.R.CheckoutRegistration.Required}<p class="text-body-secondary">{i18n key="checkout_registration_completion"}</p>{/if}
					<div class="row g-3">
						<div class="col-md-6"><h2 class="h5">{i18n key="checkout_billing_address"}</h2>
							{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/order_address.tpl" address=$D.R.Checkout.Billing}
						</div>
						<div class="col-md-6"><h2 class="h5">{i18n key="checkout_delivery_address"}</h2>
							{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/order_address.tpl" address=$D.R.Checkout.Delivery}
						</div>
					</div>
					<h2 class="h5">{i18n key="checkout_payment_label"}</h2><p>{$D.R.Checkout.SelectedPayment.Title|escape}</p>
					<h2 class="h5">{i18n key="checkout_shipping_label"}</h2><p>{$D.R.Checkout.SelectedShipping.Title|escape}</p>
					{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/order_items.tpl" items=$D.R.Checkout.Items shipping=$D.R.Checkout.SelectedShipping total=$D.R.Checkout.Total}
					<div class="my-3">
						<label class="d-block mb-2"><input type="checkbox" class="form-check-input" name="{$D.C.Security->registerSecurityD('D[CheckoutTerms]')|escape}" value="1" required> {i18n key="checkout_terms"}</label>
						<label class="d-block mb-2"><input type="checkbox" class="form-check-input" name="{$D.C.Security->registerSecurityD('D[CheckoutRevocation]')|escape}" value="1" required> {i18n key="checkout_revocation"}</label>
						<label class="d-block"><input type="checkbox" class="form-check-input" name="{$D.C.Security->registerSecurityD('D[CheckoutPrivacy]')|escape}" value="1" required> {i18n key="checkout_privacy"}</label>
					</div>
				</div>
				<div class="card-footer bg-body-tertiary d-flex flex-wrap justify-content-between gap-2">
					<a class="btn btn-outline-secondary" href="?R[Page]=frontend__checkout_step2&amp;R[ModuleId]=fremeo/shop">{i18n key="checkout_back_methods"}</a>
					<button type="submit" class="btn btn-primary">{i18n key="checkout_buy"}</button>
				</div>
			</form>
		{else}
			<a class="btn btn-outline-secondary" href="?R[Page]=frontend__checkout_step2&amp;R[ModuleId]=fremeo/shop">{i18n key="checkout_back_methods"}</a>
			<a class="btn btn-outline-secondary" href="?R[Page]=frontend__checkout_step1&amp;R[ModuleId]=fremeo/shop">{i18n key="checkout_back_address"}</a>
		{/if}
	</div>
{/block}
