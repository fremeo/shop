<div class="table-responsive">
	<table class="table table-striped align-middle">
		<thead><tr><th>{i18n key="checkout_position"}</th><th>{i18n key="checkout_item"}</th><th>{i18n key="checkout_sku"}</th><th class="text-end">{i18n key="checkout_price"}</th><th class="text-end">{i18n key="checkout_quantity"}</th><th class="text-end">{i18n key="checkout_line_total"}</th></tr></thead>
		<tbody>
			{foreach $items as $item}
				<tr><td>{$item@iteration}</td><td class="text-break">{$item.Title|default:''|escape}</td><td class="text-break">{$item.Number|default:''|escape}</td>
					<td class="text-end">{number_format((float)$item.Price, 2, ',', '.')} €</td>
					<td class="text-end">{$item.Stock|escape} {if $item.Unit|default:'' === 'st'}{i18n key='article_unit_piece'}{else}{$item.Unit|default:''|escape}{/if}</td>
					<td class="text-end">{number_format(round((float)$item.Price * (float)$item.Stock, 2), 2, ',', '.')} €</td>
				</tr>
			{/foreach}
			{if $shipping|default:[]}
				<tr><td>{count($items) + 1}</td><td class="text-break">{$shipping.Title|escape}</td><td></td><td class="text-end">{number_format($shipping.Price, 2, ',', '.')} €</td><td class="text-end">1</td><td class="text-end">{number_format($shipping.Price, 2, ',', '.')} €</td></tr>
			{/if}
		</tbody>
		<tfoot><tr><th colspan="5">{i18n key="checkout_total"}</th><th class="text-end">{number_format($total, 2, ',', '.')} €</th></tr></tfoot>
	</table>
</div>
