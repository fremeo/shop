{block name="inner_body" prepend}
	<div class="container">
		<div class="row" id="basket">
			
			<div class="col">
			
				<h3 class="mb-3">
					<i class="fas fa-shopping-basket me-2"></i>{i18n key='basket_title'}
				</h3>
				{if $D.R.BasketError|default:false}<div class="alert alert-danger" role="alert">{i18n key='article_details_basket_error'}</div>{/if}
				<div class="table-responsive">
				<table class="table align-middle">
					<thead>
						<tr>
							<th scope="col" style="width:5%">#</th>
							<th scope="col" style="width:5%"></th>
							<th scope="col">{i18n key='basket_sku'}</th>
							<th scope="col">{i18n key='basket_article'}</th>
							<th scope="col">{i18n key='basket_tax'}</th>
							<th scope="col">{i18n key='basket_unit_price'}</th>
							<th scope="col" style="width:10%">{i18n key='article_details_quantity'}</th>
							<th scope="col" class="text-center" style="width:10%">{i18n key='basket_price'}</th>
						</tr>
					</thead>
					<tbody class="table-group-divider">
						{foreach from=$D.SESSION.BASKET.ORDER.D[ $D.SESSION.OrderId ].ARTICLE.D key="kART" item="ART" name="ART"}
						<tr>
							<th scope="row">{$smarty.foreach.ART.iteration}</th>
							<td>
							{if $D.R.BasketItems[$kART].image|default:''}
								<picture> 
									<source srcset="file/{$D.R.BasketItems[$kART].image|escape}_50x50.avif" type="image/avif"/>
									<source srcset="file/{$D.R.BasketItems[$kART].image|escape}_50x50.webp" type="image/webp"/>
									<img src="file/{$D.R.BasketItems[$kART].image|escape}_50x50.jpg" alt="{$D.R.BasketItems[$kART].title|default:''|escape}" style="image-rendering: pixelated;"/>
								</picture>
							{/if}
							</td>
							<td>{$D.R.BasketItems[$kART].sku|default:''|escape}</td>
							<td>{$D.R.BasketItems[$kART].title|default:''|escape}
							{foreach from=$D.R.BasketItems[$kART].variants|default:[] item=variantValue}
								<br><b>{$variantValue|escape}</b>
							{/foreach}
							</td>
							<td>19%</td>
							<td class="text-end">{if $D.R.BasketItems[$kART].price}{$D.R.BasketItems[$kART].price.current|escape} €{elseif $D.R.BasketItems[$kART].rules.unitConflict|default:false}{i18n key='article_price_unit_conflict'}{else}{i18n key='article_details_price_request'}{/if}</td>
							<td>
							<form method="post" class="d-flex align-items-center gap-2">
							{$quantityId = md5($kART)}
							<label class="visually-hidden" for="{$quantityId}">{i18n key='article_details_quantity'}</label>
							{input p=['type'=>'number', 'name'=>'D[BasketQuantity]', 'id'=>$quantityId, 'value'=>$ART.Stock, 'always_submit'=>1, 'required'=>1, 'min'=>0, 'max'=>$D.R.BasketItems[$kART].rules.max|default:null, 'step'=>$D.R.BasketItems[$kART].rules.step|default:1, 'style'=>'width:5rem;']}
							{if $D.R.BasketItems[$kART].rules.unit|default:'' === 'st'}{i18n key='article_unit_piece'}{else}{$D.R.BasketItems[$kART].rules.unit|default:''|escape}{/if}
							<input type="hidden" name="R[ArticleId]" value="{$kART|escape}">
							<button type="submit" class="btn btn-sm btn-primary" name="R[ACTION]" value="updateBasketArticle" aria-label="{i18n key='basket_save_quantity'}" title="{i18n key='basket_save_quantity'}"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i></button>
							<button type="submit" class="btn btn-sm btn-outline-danger" name="R[ACTION]" value="removeBasketArticle" formnovalidate aria-label="{i18n key='basket_remove'}" title="{i18n key='basket_remove'}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
							</form>
							</td>
							<td class="text-end">{if $D.R.BasketItems[$kART].sum !== null}{number_format($D.R.BasketItems[$kART].sum, 2, ',', '.')} €{else}–{/if}</td>
						</tr>
						{/foreach}
					</tbody>
					<tfoot class="table-group-divider">
						<tr>
							<th scope="row"></th>
							<td></td>
							<td></td>
							<td>{i18n key='basket_total'}</td>
							<td></td>
							<td></td>
							<td></td>
							<td class="text-end">{if array_key_exists('BasketSum', $D.R) && $D.R.BasketSum === null}–{else}{number_format($D.R.BasketSum|default:0, 2, ',', '.')} €{/if}</td>
						</tr>
					</tfoot>
				</table>
				</div>
				
				{if count((array)$D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId].ARTICLE.D) > 0}
					{*
				<button type="button" class="btn btn-warning" onclick="wp.ajax({ 'url' : '{$D.BasePath}io?D[ACTION]=send_basket2Mail', 'data' : $('form').serialize() }); alert('Vielen Dank für Ihre Anfrage, wir werden uns bei Ihen dann melden.');location.href = '{$D.BasePath}'; ">Anfragen</button>
				*}
				<div class="text-end">
					{if $D.R.BasketShipping.Error}
						<div class="alert alert-warning text-start" role="alert">{i18n key='checkout_shipping_unavailable'}</div>
					{else}
						<div class="text-start mb-3">
							<h4 class="h6">{i18n key='basket_shipping_options'}</h4>
							<ul class="list-group">
								{foreach $D.R.BasketShipping.Methods as $method}
									<li class="list-group-item d-flex justify-content-between gap-2"><span>{$method.Title|escape}</span><span>{number_format($method.Price, 2, ',', '.')} €</span></li>
								{/foreach}
							</ul>
						</div>
					{/if}
					<a href="?R[Page]={if $D.R.CheckoutAddresses.CanSkip}frontend__checkout_step2{else}frontend__checkout_step1{/if}&amp;R[ModuleId]=fremeo/shop&amp;R[CheckoutStart]=1" class="btn btn-warning btn-outline-primery">{i18n key='basket_checkout'}</a>
				</div>
				{else}
					<div class="alert alert-danger" role="alert">{i18n key='basket_empty'}</div>
				{/if}
			</div>
		</div>
		<div class="row" id="thankyou" style="display:none;">
			<div class="col">
				<b>Hervorragend, das hat alles funktioniert!</b><br>
				Ihre Bestellnummer lautet: <b id='OrderNr'></b>
			</div>
		</div>
	</div>
	{/block}