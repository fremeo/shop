{block name="inner_body"}
	<h1 class="h4">{i18n key="order_admin_edit"}</h1>
	{if $D.R.OrderAdmin.Error}
		<div class="alert alert-danger" role="alert">{i18n key="order_admin_missing"}</div>
	{else}
		{$accountId = $D.R.AccountId}
		{$orderId = $D.R.Id}
		{$order = $D.ACCOUNT.D[$accountId].ORDER.D[$orderId]}
		{$path = "D[ACCOUNT][D][{$accountId}][ORDER][D][{$orderId}]"}
		{capture assign="firstName"}{i18n key="checkout_first_name"}{/capture}
		{capture assign="lastName"}{i18n key="checkout_last_name"}{/capture}
		{capture assign="street"}{i18n key="checkout_street"}{/capture}
		{capture assign="houseNumber"}{i18n key="checkout_house_number"}{/capture}
		{capture assign="postcode"}{i18n key="checkout_postcode"}{/capture}
		{capture assign="city"}{i18n key="checkout_city"}{/capture}
		{capture assign="country"}{i18n key="checkout_country"}{/capture}
		{capture assign="mail"}{i18n key="checkout_email"}{/capture}
		{capture assign="phone"}{i18n key="checkout_phone"}{/capture}
		{$addressLabels = ['FName'=>$firstName,'LName'=>$lastName,'Street'=>$street,'HNumber'=>$houseNumber,'Postcode'=>$postcode,'City'=>$city,'CountryId'=>$country,'Mail'=>$mail,'Phone'=>$phone]}
		{$shippingOptions = $D.R.OrderAdmin.ShippingOptions}
		{$paymentOptions = $D.R.OrderAdmin.PaymentOptions}
		{foreach $shippingOptions as $key => $option}{$shippingOptions[$key] = $option|escape}{/foreach}
		{foreach $paymentOptions as $key => $option}{$paymentOptions[$key] = $option|escape}{/foreach}
		<form method="post">
			<input type="hidden" name="R[Page]" value="admin__order.edit">
			<input type="hidden" name="R[ModuleId]" value="fremeo/shop">
			<input type="hidden" name="R[AccountId]" value="{$accountId|escape}">
			<input type="hidden" name="R[Id]" value="{$orderId|escape}">
			<div class="row g-3 mb-3">
				<label class="col-md-6">{i18n key="order_number"}
					{input p=['type'=>'text', 'name'=>"{$path}[Number]", 'value'=>$order.Number|default:''|escape]}
				</label>
				<label class="col-md-6">{i18n key="checkout_payment_label"}
					{input p=['type'=>'select', 'name'=>"{$path}[PaymentId]", 'value'=>$order.PaymentId|default:''|escape, 'option'=>$paymentOptions]}
				</label>
			</div>
			<h2 class="h5">{i18n key="checkout_billing_address"}</h2>
			<div class="row g-3 mb-4">
				{foreach $addressLabels as $field => $label}
					<label class="col-md-4">{$label}
						{input p=['type'=>'text', 'name'=>"{$path}[{$field}]", 'value'=>$order[$field]|default:''|escape]}
					</label>
				{/foreach}
			</div>
			<h2 class="h5">{i18n key="order_admin_ordered"}</h2>
			<div class="table-responsive mb-4">
				<table class="table table-striped align-middle">
					<thead><tr><th>{i18n key="checkout_sku"}</th><th>{i18n key="checkout_item"}</th><th>{i18n key="checkout_quantity"}</th><th>{i18n key="checkout_price"}</th></tr></thead>
					<tbody>{foreach $order.ARTICLE.D|default:[] as $articleId => $article}
						<tr>
							<td class="text-break">{$article.Number|default:''|escape}</td>
							<td class="text-break">{$article.Title|default:$articleId|escape}</td>
							<td>{input p=['type'=>'number','name'=>"{$path}[ARTICLE][D][{$articleId}][Stock]",'value'=>$article.Stock|default:''|escape,'step'=>'any']}</td>
							<td>{input p=['type'=>'number','name'=>"{$path}[ARTICLE][D][{$articleId}][Price]",'value'=>$article.Price|default:''|escape,'step'=>'0.01']}</td>
						</tr>
					{/foreach}</tbody>
				</table>
			</div>
			<h2 class="h5">{i18n key="order_admin_deliveries"}</h2>
			<p class="text-body-secondary">{i18n key="order_admin_delivery_hint"}</p>
			{foreach $order.DELIVERY.D|default:[] as $deliveryId => $delivery}
				{$deliveryPath = "{$path}[DELIVERY][D][{$deliveryId}]"}
				<section class="card mb-3">
					<div class="card-header">{i18n key="order_admin_package"} {$deliveryId|escape}</div>
					<div class="card-body">
						<div class="row g-3 mb-3">
							<label class="col-md-6">{i18n key="checkout_shipping_label"}
								{input p=['type'=>'select','name'=>"{$deliveryPath}[ShippingId]",'value'=>$delivery.ShippingId|default:''|escape,'option'=>$shippingOptions]}
							</label>
							<label class="col-md-6">{i18n key="order_admin_tracking"}
								{input p=['type'=>'text','name'=>"{$deliveryPath}[TrackingNumber]",'value'=>$delivery.TrackingNumber|default:''|escape]}
							</label>
						</div>
						<div class="row g-3 mb-3">
							{foreach $addressLabels as $field => $label}
								<label class="col-md-4">{$label}
									{input p=['type'=>'text','name'=>"{$deliveryPath}[{$field}]",'value'=>$delivery[$field]|default:''|escape]}
								</label>
							{/foreach}
						</div>
						<div class="table-responsive">
							<table class="table table-striped align-middle">
								<thead><tr><th>{i18n key="checkout_sku"}</th><th>{i18n key="checkout_item"}</th><th>{i18n key="order_admin_ordered"}</th><th>{i18n key="order_admin_package_quantity"}</th></tr></thead>
								<tbody>{foreach $order.ARTICLE.D|default:[] as $articleId => $article}
									<tr>
										<td class="text-break">{$article.Number|default:''|escape}</td>
										<td class="text-break">{$article.Title|default:$articleId|escape}</td>
										<td>{$article.Stock|default:''|escape}</td>
										<td>{input p=['type'=>'number','name'=>"{$deliveryPath}[ARTICLE][D][{$articleId}][Stock]",'value'=>$delivery.ARTICLE.D[$articleId].Stock|default:''|escape,'step'=>'any']}</td>
									</tr>
								{/foreach}</tbody>
							</table>
						</div>
					</div>
				</section>
			{/foreach}
			<div class="d-flex flex-wrap gap-2 mb-3">
				<button type="submit" class="btn btn-outline-primary" name="R[ACTION]" value="addDelivery"><i class="fa-solid fa-plus" aria-hidden="true"></i> {i18n key="order_admin_add_delivery"}</button>
				<button type="submit" class="btn btn-primary" name="R[ACTION]" value="save">{i18n key="order_admin_save"}</button>
				<a class="btn btn-outline-secondary" href="?R[Page]=admin__order.list&amp;R[ModuleId]=fremeo/shop">{i18n key="order_admin_back"}</a>
			</div>
		</form>
	{/if}
{/block}
