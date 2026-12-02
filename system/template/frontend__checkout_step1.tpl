
{block name="inner_body" prepend}

{$D.SESSION.OrderId = $D.SESSION.OrderId|default:'0'}
<div class="container mb-5">

    <!-- Checkout Progress -->
    <div class="row mb-4">
        <div class="col">
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item active">{i18n key='checkout_address_step'}</li>
                <li class="breadcrumb-item">{i18n key='checkout_shipping_step'}</li>
                <li class="breadcrumb-item">{i18n key='checkout_review_step'}</li>
            </ol>
        </div>
    </div>

    <!-- Page Title -->
    <div class="row mb-3">
        <div class="col">
            <h1 class="h3">{i18n key='checkout_address_title'}</h1>
            <p class="text-muted mb-0">{i18n key='checkout_address_hint'}</p>
        </div>
    </div>

    <div class="row">
        <!-- Address Form -->
        <div class="col-lg-8 mb-4">
			{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/checkout_error.tpl" error=$D.R.CheckoutAddresses.Error}
			{if $D.ACCOUNT.D[$D.R.CheckoutAddresses.AccountId].ADDRESS.D|default:[]}
				<form method="post" class="d-flex flex-wrap gap-2 mb-3">
					<input type="hidden" name="R[ACTION]" value="checkoutAddressSelect">
					<input type="hidden" name="R[AccountId]" value="{$D.R.CheckoutAddresses.AccountId|escape}">
					<label class="visually-hidden" for="checkoutSavedAddress">{i18n key='checkout_saved_address'}</label>
					<select id="checkoutSavedAddress" name="R[AddressId]" class="form-select w-auto">
						{foreach $D.ACCOUNT.D[$D.R.CheckoutAddresses.AccountId].ADDRESS.D as $id => $address}
							{if $address.Active|default:0}<option value="{$id|escape}">{$address.FName|default:''|escape} {$address.LName|default:''|escape}, {$address.Street|default:''|escape} {$address.HNumber|default:''|escape}, {$address.Postcode|default:''|escape} {$address.City|default:''|escape}</option>{/if}
						{/foreach}
					</select>
					<button class="btn btn-outline-secondary" name="R[AddressKind]" value="billing">{i18n key='checkout_use_billing'}</button>
					<button class="btn btn-outline-secondary" name="R[AddressKind]" value="delivery">{i18n key='checkout_use_delivery'}</button>
				</form>
			{/if}
            <form id="checkoutAddressForm" action="?R[Page]=frontend__checkout_step2&R[ModuleId]=fremeo/shop" method="post" class="card">
				<input type="hidden" name="R[ACTION]" value="checkoutAddressSave">
				<input type="hidden" name="R[AccountId]" value="{$D.R.CheckoutAddresses.AccountId|default:''|escape}">
				<input type="hidden" name="R[OrderId]" value="{$D.SESSION.OrderId|escape}">
                <div class="card-body">

                    <!-- Rechnungsadresse -->
                    <h2 class="h5 mb-3">{i18n key='checkout_billing_address'}</h2>

                    <div class="row g-3">
                        
                        <div class="col-md-4">
                            <label for="firstname" class="form-label">{i18n key='checkout_first_name'}</label>
                            <input type="text" class="form-control" id="firstname" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][FName]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].FName|default:''|escape}" required>
                        </div>

                        <div class="col-md-8">
                            <label for="lastname" class="form-label">{i18n key='checkout_last_name'}</label>
                            <input type="text" class="form-control" id="lastname" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][LName]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].LName|default:''|escape}" required>
                        </div>

                        <div class="col-12">
                            <label for="company" class="form-label">{i18n key='checkout_company'}</label>
                            <input type="text" class="form-control" id="company" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][Company]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].Company|default:''|escape}">
                        </div>

                        <div class="col-9">
                            <label for="street" class="form-label">{i18n key='checkout_street'}</label>
                            <input type="text" class="form-control" id="street" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][Street]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].Street|default:''|escape}" required>
                        </div>
						
						<div class="col-md-3">
                            <label for="house_number" class="form-label">{i18n key='checkout_house_number'}</label>
                            <input type="text" class="form-control" id="house_number" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][HNumber]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].HNumber|default:''|escape}" required>
                        </div>

                        <div class="col-md-3">
                            <label for="zip" class="form-label">{i18n key='checkout_postcode'}</label>
                            <input type="text" class="form-control" id="zip" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][Postcode]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].Postcode|default:''|escape}" required>
                        </div>

                        <div class="col-md-9">
                            <label for="city" class="form-label">{i18n key='checkout_city'}</label>
                            <input type="text" class="form-control" id="city" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][City]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].City|default:''|escape}" required>
                        </div>

                        <div class="col-md-6">
                            <label for="country" class="form-label">{i18n key='checkout_country'}</label>
                            <select id="country" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][CountryId]" class="form-select" required>
                                <option value="">{i18n key='checkout_choose'}</option>
                                <option value="DE" {if $D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].CountryId|default:'' == 'DE'}selected{/if}>{i18n key='checkout_germany'}</option>
                                <option value="AT" {if $D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].CountryId|default:'' == 'AT'}selected{/if}>{i18n key='checkout_austria'}</option>
                                <option value="CH" {if $D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].CountryId|default:'' == 'CH'}selected{/if}>{i18n key='checkout_switzerland'}</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="phone" class="form-label">{i18n key='checkout_phone'}</label>
                            <input type="tel" class="form-control" id="phone" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][Phone]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].Phone|default:''|escape}">
                        </div>

                        <div class="col-12">
                            <label for="email" class="form-label">{i18n key='checkout_email'}</label>
                            <input type="email" class="form-control" id="email" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][Mail]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].Mail|default:''|escape}" required>
                            <div class="form-text">{i18n key='checkout_email_hint'}</div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- Lieferadresse -->
                    <div class="form-check mb-3">
                        <input type="hidden" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][DifferentShipping]" value="0">
                        <input class="form-check-input" type="checkbox" value="1" id="differentShipping" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][DifferentShipping]" {if $D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].DifferentShipping|default:0}checked{/if}>
                        <label class="form-check-label" for="differentShipping">
                            {i18n key='checkout_different_shipping'}
                        </label>
                    </div>

                    <div id="shippingAddress" class="border rounded p-3 bg-body-tertiary">
						<input type="hidden" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|escape}][DELIVERY][D][0][Phone]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].DELIVERY.D[0].Phone|default:''|escape}">
						<input type="hidden" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|escape}][DELIVERY][D][0][Mail]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].DELIVERY.D[0].Mail|default:''|escape}">
                        <h2 class="h6 mb-3">{i18n key='checkout_delivery_address'}</h2>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="shipping_firstname" class="form-label">{i18n key='checkout_first_name'}</label>
                                <input type="text" class="form-control" id="shipping_firstname" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][DELIVERY][D][0][FName]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].DELIVERY.D[0].FName|default:''|escape}">
                            </div>

                            <div class="col-md-8">
                                <label for="shipping_lastname" class="form-label">{i18n key='checkout_last_name'}</label>
                                <input type="text" class="form-control" id="shipping_lastname" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][DELIVERY][D][0][LName]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].DELIVERY.D[0].LName|default:''|escape}">
                            </div>

                            <div class="col-9">
                                <label for="shipping_street" class="form-label">{i18n key='checkout_street'}</label>
                                <input type="text" class="form-control" id="shipping_street" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][DELIVERY][D][0][Street]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].DELIVERY.D[0].Street|default:''|escape}">
                            </div>
							<div class="col-3">
                                <label for="shipping_house_number" class="form-label">{i18n key='checkout_house_number'}</label>
                                <input type="text" class="form-control" id="shipping_house_number" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][DELIVERY][D][0][HNumber]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].DELIVERY.D[0].HNumber|default:''|escape}">
                            </div>

                            <div class="col-md-3">
                                <label for="shipping_zip" class="form-label">{i18n key='checkout_postcode'}</label>
                                <input type="text" class="form-control" id="shipping_zip" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][DELIVERY][D][0][Postcode]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].DELIVERY.D[0].Postcode|default:''|escape}">
                            </div>

                            <div class="col-md-9">
                                <label for="shipping_city" class="form-label">{i18n key='checkout_city'}</label>
                                <input type="text" class="form-control" id="shipping_city" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][DELIVERY][D][0][City]" value="{$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].DELIVERY.D[0].City|default:''|escape}">
                            </div>

                            <div class="col-md-6">
                                <label for="shipping_country" class="form-label">{i18n key='checkout_country'}</label>
                                <select id="shipping_country" name="R[BASKET][ORDER][D][{$D.SESSION.OrderId|default:''|escape}][DELIVERY][D][0][CountryId]" class="form-select">
                                    <option value="">{i18n key='checkout_choose'}</option>
                                    <option value="DE" {if $D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].DELIVERY.D[0].CountryId|default:'' == 'DE'}selected{/if}>{i18n key='checkout_germany'}</option>
                                    <option value="AT" {if $D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].DELIVERY.D[0].CountryId|default:'' == 'AT'}selected{/if}>{i18n key='checkout_austria'}</option>
                                    <option value="CH" {if $D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].DELIVERY.D[0].CountryId|default:'' == 'CH'}selected{/if}>{i18n key='checkout_switzerland'}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                </div>

                <div class="card-footer d-flex justify-content-between">
                    <a href="basket" class="btn btn-outline-secondary">{i18n key='checkout_back_basket'}</a>
                    <button type="submit" class="btn btn-primary">
                        {i18n key='checkout_next_shipping'}
                    </button>
                </div>
            </form>
        </div>

        <!-- Sidebar: Order Summary -->
        <div class="col-lg-4">
			{if $D.R.CheckoutRegistration.Required}
			<div class="card mb-3">
				<div class="card-header">{i18n key='checkout_login_title'}</div>
				<div class="card-body">
					<form action="?R[Page]=index__login&amp;R[ModuleId]=fremeo/core" method="post">
						<input type="hidden" name="R[ACTION]" value="login">
						<input type="hidden" name="R[Return][Page]" value="frontend__checkout_step1">
						<input type="hidden" name="R[Return][ModuleId]" value="fremeo/shop">
						<label for="checkoutLoginMail" class="form-label">{i18n key='checkout_login_username'}</label>
						<input type="text" class="form-control mb-3" id="checkoutLoginMail" name="R[UserName]" autocomplete="username" required>
						<label for="checkoutLoginPassword" class="form-label">{i18n key='checkout_password'}</label>
						<input type="password" class="form-control mb-3" id="checkoutLoginPassword" name="R[Password]" autocomplete="current-password" required>
						<button type="submit" class="btn btn-primary">{i18n key='checkout_login'}</button>
					</form>
				</div>
			</div>
			<div class="card mb-3">
				<div class="card-header">{i18n key='checkout_registration_title'}</div>
				<div class="card-body">
					<p class="text-body-secondary">{i18n key='checkout_registration_hint'}</p>
					{if $D.R.CheckoutRegistration.Ready}<p class="form-text">{i18n key='checkout_registration_ready'}</p>{/if}
					<label for="checkoutPassword" class="form-label">{i18n key='checkout_password'}</label>
					<input type="password" class="form-control mb-3" id="checkoutPassword" name="R[CheckoutPassword]" form="checkoutAddressForm" autocomplete="new-password" {if !$D.R.CheckoutRegistration.Ready}required{/if}>
					<label for="checkoutPassword2" class="form-label">{i18n key='checkout_password_repeat'}</label>
					<input type="password" class="form-control" id="checkoutPassword2" name="R[CheckoutPassword2]" form="checkoutAddressForm" autocomplete="new-password" {if !$D.R.CheckoutRegistration.Ready}required{/if}>
				</div>
			</div>
			{/if}
{*
            <div class="card">
                <div class="card-header">
                    Bestellübersicht
                </div>
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Zwischensumme</span>
                        <strong>99,00 €</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span>Versand</span>
                        <strong>4,90 €</strong>
                    </div>
                    <div class="d-flex justify-content-between border-top pt-2 mt-2">
                        <span>Gesamt</span>
                        <strong>103,90 €</strong>
                    </div>
                    <p class="text-muted small mt-2 mb-0">
                        Alle Preise inkl. MwSt. – Die endgültigen Versandkosten werden im nächsten Schritt angezeigt.
                    </p>
                </div>
            </div>
*}
        </div>
    </div>
</div>


<script>
// Optional: Lieferadresse-Block ein-/ausblenden
document.addEventListener('DOMContentLoaded', function () {
    const checkbox = document.getElementById('differentShipping');
    const shippingBox = document.getElementById('shippingAddress');

    const toggleShipping = () => {
        shippingBox.style.display = checkbox.checked ? 'block' : 'none';
    };

    toggleShipping();
    checkbox.addEventListener('change', toggleShipping);
});
</script>



	{/block}