{block name="account_body"}
	<h1 class="h3">{i18n key="order_list_title"}</h1>
	{if $D.R.OrderError|default:''}
		<div class="alert alert-danger">{i18n key="checkout_account_error"}</div>
	{else}
		{foreach $D.ACCOUNT.D[$D.R.MemoAccount.AccountId].ORDER.D|default:[] as $orderId => $order}
			<section class="border rounded p-3 p-md-4 mb-3">
				{if ($D.R.ReorderResult.OrderId|default:'') === (string)$orderId}
					{if $D.R.ReorderResult.Added}<div class="alert alert-success" role="status">{i18n key="order_reorder_added"}</div>
					{else}<div class="alert alert-warning" role="status">{i18n key="order_reorder_none"}</div>{/if}
				{/if}
				<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 border-bottom pb-3 mb-3">
					<div class="text-body-secondary">
						<span>{if strlen($order.DateTime|default:'') == 14}{$order.DateTime|date_format:"%d.%m.%Y %H:%M"}{else}{date('d.m.Y H:i', (int)($order.DateTime|default:0))}{/if}</span>
						<span class="mx-2">|</span>
						{i18n key="order_number"}: <a href="?R[Page]=account__order.details&amp;R[ModuleId]=fremeo/shop&amp;R[OrderId]={$orderId|escape:'url'}">{$order.Number|default:$orderId|escape}</a>
					</div>
					<div class="text-md-end"><strong>{i18n key="checkout_total"}:<br>{number_format($D.R.OrderTotals[$orderId], 2, ',', '.')} €</strong></div>
				</div>
				<div class="d-flex flex-wrap gap-2 mb-3">
					{foreach $order.ARTICLE.D|default:[] as $articleId => $item}
						{if isset($D.R.OrderImages[$articleId])}
							{if $D.R.OrderImages[$articleId]}
								<picture>
									<source srcset="file/{$D.R.OrderImages[$articleId]|escape}_100x100.avif" type="image/avif">
									<source srcset="file/{$D.R.OrderImages[$articleId]|escape}_100x100.webp" type="image/webp">
									<img src="file/{$D.R.OrderImages[$articleId]|escape}_100x100.jpg" alt="{$item.Title|default:''|escape}" width="100" height="100" class="rounded object-fit-contain bg-body-tertiary">
								</picture>
							{else}
								<div class="d-flex align-items-center justify-content-center rounded bg-body-tertiary" style="width:100px;height:100px" title="{$item.Title|default:''|escape}"><i class="fa-regular fa-image text-body-secondary" aria-hidden="true"></i></div>
							{/if}
						{/if}
					{/foreach}
				</div>
				<form method="post" class="text-end">
					<input type="hidden" name="R[OrderId]" value="{$orderId|escape}">
					<button type="submit" class="btn btn-outline-primary" name="R[ACTION]" value="reorder">{i18n key="order_reorder"}</button>
				</form>
			</section>
		{foreachelse}<p>{i18n key="order_empty"}</p>{/foreach}
	{/if}
{/block}
