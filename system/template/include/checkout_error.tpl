{$checkoutError = $error|default:$D.R.Checkout.Error|default:''}
{if $checkoutError}
	<div class="alert alert-danger" role="alert">
		{if $checkoutError == 'checkout_account_error'}{i18n key="checkout_account_error"}
		{elseif $checkoutError == 'checkout_registration_required'}{i18n key="checkout_registration_required"}
		{elseif $checkoutError == 'checkout_registration_mail_error'}{i18n key="checkout_registration_mail_error"}
		{elseif $checkoutError == 'checkout_registration_password_error'}{i18n key="checkout_registration_password_error"}
		{elseif $checkoutError == 'checkout_registration_exists'}{i18n key="checkout_registration_exists"}
		{elseif $checkoutError == 'checkout_empty'}{i18n key="checkout_empty"}
		{elseif $checkoutError == 'checkout_article_error'}{i18n key="checkout_article_error"}
		{elseif $checkoutError == 'checkout_shipping_price_error'}{i18n key="checkout_shipping_price_error"}
		{elseif $checkoutError == 'checkout_shipping_unavailable'}{i18n key="checkout_shipping_unavailable"}
		{elseif $checkoutError == 'checkout_payment_limit_error'}{i18n key="checkout_payment_limit_error"}
		{elseif $checkoutError == 'checkout_context_error'}{i18n key="checkout_context_error"}
		{elseif $checkoutError == 'checkout_consent_error'}{i18n key="checkout_consent_error"}
		{elseif $checkoutError == 'checkout_duplicate_error'}{i18n key="checkout_duplicate_error"}
		{else}{i18n key="checkout_method_error"}{/if}
	</div>
{/if}
