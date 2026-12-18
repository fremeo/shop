{block name="account_body"}
	<h1 class="h3">{i18n key="order_details_title"}</h1>
	{if $D.R.OrderError|default:''}
		<div class="alert alert-danger">{i18n key="order_not_found"}</div>
	{else}
		{$order = $D.ACCOUNT.D[$D.R.MemoAccount.AccountId].ORDER.D[$D.R.OrderId]}
		<p>{i18n key="order_number"}: {$order.Number|default:$D.R.OrderId|escape}</p>
		<div class="row g-4">
			<div class="col-lg-5">
				<section class="border rounded p-3 p-md-4 mb-4">
					<h2 class="h5">{i18n key="order_payment_details"}</h2>
					<p class="mb-3"><span class="text-body-secondary">{i18n key="checkout_payment_label"}:</span> {$D.PAYMENT.D[$order.PaymentId|default:''].LANGUAGE.D.DE.Title|default:$order.PaymentId|default:''|escape}</p>
					{foreach $order.ARTICLE.D|default:[] as $articleId => $item}
						<div class="d-flex gap-3 py-2 border-bottom">
							{if $D.R.OrderImages[$articleId]|default:''}
								<picture class="flex-shrink-0">
									<source srcset="file/{$D.R.OrderImages[$articleId]|escape}_100x100.avif" type="image/avif">
									<source srcset="file/{$D.R.OrderImages[$articleId]|escape}_100x100.webp" type="image/webp">
									<img src="file/{$D.R.OrderImages[$articleId]|escape}_100x100.jpg" alt="{$item.Title|default:''|escape}" width="64" height="64" class="rounded object-fit-contain bg-body-tertiary">
								</picture>
							{/if}
							<div class="flex-grow-1 text-break">
								<strong>{$item.Title|default:''|escape}</strong>
								{if $item.Number|default:''}<div class="small text-body-secondary">{$item.Number|escape}</div>{/if}
								<div class="small text-body-secondary">{$item.Stock|default:''|escape} {if $item.Unit|default:'' === 'st'}{i18n key='article_unit_piece'}{else}{$item.Unit|default:''|escape}{/if} &times; {number_format((float)($item.Price|default:0), 2, ',', '.')} €</div>
							</div>
							<strong class="text-nowrap">{number_format(round((float)($item.Price|default:0) * (float)($item.Stock|default:0), 2), 2, ',', '.')} €</strong>
						</div>
					{/foreach}
					<div class="d-flex justify-content-between gap-3 pt-3"><strong>{i18n key="checkout_total"}</strong><strong>{number_format($D.R.OrderTotals[$D.R.OrderId], 2, ',', '.')} €</strong></div>
				</section>
				<section class="border rounded p-3 p-md-4 mb-4">
					<h2 class="h5">{i18n key="checkout_billing_address"}</h2>
					{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/order_address.tpl" address=$order unframed=true}
				</section>
			</div>
			<div class="col-lg-7">
				{foreach $order.DELIVERY.D|default:[] as $delivery}
					<section class="order-delivery border rounded p-3 p-md-4 mb-4">
						<h2 class="h5">{i18n key="order_delivery"} {$delivery@iteration}</h2>
						{if $delivery.ShippingId|default:''}<p class="mb-2"><span class="text-body-secondary">{i18n key="checkout_shipping_label"}:</span> {$D.SHIPPING.D[$delivery.ShippingId].LANGUAGE.D.DE.Title|default:$delivery.ShippingId|escape}</p>{/if}
						<h3 class="h6 mt-3">{i18n key="order_delivery_items"}</h3>
						{$hasDeliveryItems = false}
						{foreach $delivery.ARTICLE.D|default:[] as $articleId => $deliveryItem}
							{if (float)($deliveryItem.Stock|default:0) > 0}
								{$hasDeliveryItems = true}
								{$item = $order.ARTICLE.D[$articleId]|default:$deliveryItem}
								<div class="d-flex align-items-center gap-3 py-2 border-bottom">
									{if $D.R.OrderImages[$articleId]|default:''}
										<picture class="flex-shrink-0">
											<source srcset="file/{$D.R.OrderImages[$articleId]|escape}_100x100.avif" type="image/avif">
											<source srcset="file/{$D.R.OrderImages[$articleId]|escape}_100x100.webp" type="image/webp">
											<img src="file/{$D.R.OrderImages[$articleId]|escape}_100x100.jpg" alt="{$item.Title|default:''|escape}" width="64" height="64" class="rounded object-fit-contain bg-body-tertiary">
										</picture>
									{/if}
									<div class="flex-grow-1 text-break"><strong>{$item.Title|default:''|escape}</strong>{if $item.Number|default:''}<div class="small text-body-secondary">{$item.Number|escape}</div>{/if}</div>
									<span class="text-nowrap">&times; {$deliveryItem.Stock|escape}</span>
								</div>
							{/if}
						{/foreach}
						{if !$hasDeliveryItems}<p class="text-body-secondary">{i18n key="order_delivery_empty"}</p>{/if}
						{if $delivery.TrackingNumber|default:''}<p class="mb-0 mt-3"><i class="fa-solid fa-truck me-2" aria-hidden="true"></i>{i18n key="order_tracking"}: {$delivery.TrackingNumber|escape}</p>{/if}
						<h3 class="h6 mt-3">{i18n key="checkout_delivery_address"}</h3>
						{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/order_address.tpl" address=$delivery unframed=true}
					</section>
				{foreachelse}
					<section><h2 class="h5">{i18n key="checkout_delivery_address"}</h2>
						{include file="{$D.MODULE.D['fremeo/shop'].INFO.ModulDir}/system/template/include/order_address.tpl" address=$order}
					</section>
				{/foreach}
			</div>
		</div>
	{/if}
	<a class="btn btn-outline-secondary" href="?R[Page]=account__order&amp;R[ModuleId]=fremeo/shop">{i18n key="checkout_view_orders"}</a>
{/block}
