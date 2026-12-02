{block name="inner_body"}
	<div class="container py-3">
		<ol class="breadcrumb">
			<li class="breadcrumb-item">{i18n key="checkout_address_step"}</li>
			<li class="breadcrumb-item active">{i18n key="checkout_shipping_step"}</li>
			<li class="breadcrumb-item">{i18n key="checkout_review_step"}</li>
		</ol>
		<h1 class="h3">{i18n key="checkout_methods_title"}</h1>
		{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/checkout_error.tpl"}
		<form method="post" action="?R[Page]=frontend__checkout_step3&amp;R[ModuleId]=fremeo/shop" class="card">
			<input type="hidden" name="R[ACTION]" value="checkoutMethods">
			<div class="card-body">
				<h2 class="h5">{i18n key="checkout_shipping_label"}</h2>
				<div class="list-group mb-4">
					{foreach $D.R.Checkout.Shipping as $key => $method}
						<label class="list-group-item d-flex flex-wrap justify-content-between gap-2">
							<span><input class="form-check-input me-2" type="radio" name="R[ShippingKey]" value="{$key|escape}" {if $key === $D.R.Checkout.ShippingKey}checked{/if} required>
								{$method.Title|escape}
								{if $method.Description}<small class="d-block text-body-secondary">{$method.Description|escape}</small>{/if}
							</span>
							<strong>{number_format($method.Price, 2, ',', '.')} €</strong>
						</label>
					{foreachelse}{if $D.R.Checkout.Error != 'checkout_shipping_unavailable'}<div class="alert alert-warning">{i18n key="checkout_no_shipping"}</div>{/if}{/foreach}
				</div>
				<h2 class="h5">{i18n key="checkout_payment_label"}</h2>
				<div class="list-group mb-4">
					{foreach $D.R.Checkout.Payment as $id => $method}
						<label class="list-group-item">
							<input class="form-check-input me-2" type="radio" name="R[PaymentId]" value="{$id|escape}" {if (string)$id === (string)$D.R.Checkout.PaymentId}checked{/if} required>
							{$method.Title|escape}
							{if $method.Description}<small class="d-block text-body-secondary">{$method.Description|escape}</small>{/if}
						</label>
					{foreachelse}<div class="alert alert-warning">{i18n key="checkout_no_payment"}</div>{/foreach}
				</div>
				<div class="d-flex justify-content-between border-top pt-3">
					<span>{i18n key="checkout_subtotal"}</span><strong>{number_format($D.R.Checkout.Subtotal, 2, ',', '.')} €</strong>
				</div>
				{if $D.R.CheckoutRegistration.Required && $D.R.CheckoutRegistration.Ready}
					<p class="text-body-secondary mt-3 mb-0">{i18n key="checkout_registration_completion"}</p>
				{/if}
			</div>
			<div class="card-footer bg-body-tertiary d-flex flex-wrap justify-content-between gap-2">
				<a class="btn btn-outline-secondary" href="?R[Page]=frontend__checkout_step1&amp;R[ModuleId]=fremeo/shop">{i18n key="checkout_back_address"}</a>
				<button class="btn btn-primary" type="submit" {if $D.R.Checkout.Error || !$D.R.Checkout.Shipping || !$D.R.Checkout.Payment}disabled{/if}>{i18n key="checkout_next_review"}</button>
			</div>
		</form>
	</div>
{/block}
