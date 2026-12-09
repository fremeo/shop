{block name="inner_body" prepend}
	
	{foreach from=$D.ARTICLE.D key="kART" item="ART"}
		{if $D['_ID'] == $kART}
		<div class="container px-4 px-lg-5 my-5">
			<h1 class="mb-1 fs-3">{$D.R.ArticleDetail.title|default:''|escape}</h1>
			<hr class="my-6">
			<div class="row gx-4 gx-lg-5 align-items-start">
				<div class="col-md-5">

				<div id="carouselExampleIndicators" class="carousel slide carousel-fade">
					<div class="carousel">
						<div class="carousel-inner">
							{foreach name="PIC" from=$D.R.ArticleDetail.images|default:[] key="kPIC" item="PIC"}
								<div class="carousel-item {if $smarty.foreach.PIC.iteration==1}active{/if}">
									<picture> 
										<source srcset="file/{$PIC|escape}_500x500.avif" type="image/avif"/>
										<source srcset="file/{$PIC|escape}_500x500.webp" type="image/webp"/>
										<img src="file/{$PIC|escape}_500x500.jpg" loading="lazy" class="d-block w-100" alt="{$D.R.ArticleDetail.title|default:''|escape}"/>
									</picture>
								</div>
							{/foreach}
						</div>
						<button class="carousel-control-prev" type="button" data-bs-target="#carouselExampleIndicators" data-bs-slide="prev">
							<span class="carousel-control-prev-icon" aria-hidden="true"></span>
							<span class="visually-hidden">{i18n key='article_details_previous'}</span>
						</button>
						<button class="carousel-control-next" type="button" data-bs-target="#carouselExampleIndicators" data-bs-slide="next">
							<span class="carousel-control-next-icon" aria-hidden="true"></span>
							<span class="visually-hidden">{i18n key='article_details_next'}</span>
						</button>
					</div>
					<div class="carousel-indicators rounded-2" style="background:#eee9;position:unset;margin:auto;">
						{foreach name="PIC" from=$D.R.ArticleDetail.images|default:[] key="kPIC" item="PIC"}
							<button type="button" style="height:100px;width:100px; background-image:url('file/{$PIC|escape}_100x100.jpg'); background-image: image-set( url('file/{$PIC|escape}_100x100.avif') type('image/avif'), url('file/{$PIC|escape}_100x100.webp') type('image/webp') ); background-repeat:no-repeat; background-position:center;box-sizing:border-box;" data-bs-target="#carouselExampleIndicators" data-bs-slide-to="{$smarty.foreach.PIC.iteration-1}" class="{if $smarty.foreach.PIC.iteration == 1}active{/if} rounded-2" {if $smarty.foreach.PIC.iteration == 1}aria-current="true"{/if} aria-label="{i18n key='article_details_image'} {$smarty.foreach.PIC.iteration}"></button>
						{/foreach}
					</div>
				</div>

				

				</div>
				<div class="col-md-7">
				<form method="post">
					{if $ART.ATTRIBUTE.D['Brand'].LANGUAGE.D['DE'].Value}<a href="#!" class="mb-4 d-block">$ART.ATTRIBUTE.D['Brand'].LANGUAGE.D['DE'].Value</a>{/if}
					
					{*<small class="text-warning">★★★★☆</small><span class="text-muted small">4.5(149)</span>*}
					<div class="small mb-1">{$D.R.ArticleDetail.sku|default:''|escape}</div>
					

					{if $D.R.ArticleDetail.groups|default:[]}
						<div id="articleVariants">
							{foreach $D.R.ArticleDetail.groups as $group}
								<div class="mb-2" data-variant-group>
									<div>{$group.label|escape}</div>
									<div class="{if $group@first}d-grid{else}d-flex flex-wrap{/if} gap-1" {if $group@first}style="grid-template-columns:repeat(auto-fill,minmax(min(110px,100%),110px));grid-auto-rows:1fr;"{/if} role="group" aria-label="{$group.label|escape}">
										{foreach $group.values as $variantValue => $variantImage}
											<button type="button" class="btn btn-outline-primary btn-sm" data-variant-value="{$variantValue|escape}" aria-pressed="false" disabled>
												{if $group@first && $variantImage}<picture><source srcset="file/{$variantImage|escape}_100x100.avif" type="image/avif"><source srcset="file/{$variantImage|escape}_100x100.webp" type="image/webp"><img src="file/{$variantImage|escape}_100x100.jpg" loading="lazy" class="d-block mx-auto" style="width:64px;height:64px;max-width:100%;object-fit:contain;" alt=""></picture>{/if}
												{$variantValue|escape}
											</button>
										{/foreach}
									</div>
								</div>
							{/foreach}
						</div>
						<noscript>
							<ul>
								{foreach $D.R.ArticleDetail.variants as $variant}
									<li><a href="{$variant.url|escape}">{implode(' / ', $variant.values)|escape}</a></li>
								{/foreach}
							</ul>
						</noscript>
						<script type="application/json" id="articleVariantsData">{json_encode(['variants' => $D.R.ArticleDetail.variants, 'selected' => $D.R.ArticleDetail.selected], 15) nofilter}</script>
						<script>
						{literal}
						(() => {
							const container = document.getElementById('articleVariants');
							const data = JSON.parse(document.getElementById('articleVariantsData').textContent);
							const variants = data.variants;
							const groups = Array.from(container.querySelectorAll('[data-variant-group]'));
							const selected = data.selected;
							groups.forEach((group, index) => {
								group.querySelectorAll('[data-variant-value]').forEach(button => {
									const matches = variants.filter(variant => variant.values[index] === button.dataset.variantValue);
									button.disabled = matches.length === 0;
									const active = selected[index] === button.dataset.variantValue;
									button.classList.toggle('active', !!active);
									button.setAttribute('aria-pressed', String(!!active));
									button.addEventListener('click', () => {
										matches.sort((a, b) => {
											const score = variant => variant.values.reduce((sum, value, i) => sum + (i !== index && value === selected[i] ? 1 : 0), 0);
											return score(b) - score(a);
										});
										if (matches.length) window.location.assign(matches[0].url);
									});
								});
							});
						})();
						{/literal}
						</script>
					{/if}

					

					<hr class="my-6">
					

					<div class="bg-body-tertiary rounded-2 p-2">
					{if $D.R.ArticleDetail.price|default:null}
						{if $D.R.ArticleDetail.price.rrp !== null}<div>{i18n key="article_list_rrp"}: {$D.R.ArticleDetail.price.rrp|escape} €</div>{/if}
						<div id="articleRegularPrice" {if $D.R.ArticleDetail.price.regular === null}hidden{/if}>{i18n key="article_list_regular"}: <span class="text-decoration-line-through"><span id="articleRegularAmount">{$D.R.ArticleDetail.price.regular|escape}</span> €</span></div>
						<div class="fs-3"><span id="articleSaleLabel" {if !$D.R.ArticleDetail.price.sale}hidden{/if}>{i18n key="article_list_sale"}: </span>{if $D.R.ArticleDetail.price.from}{i18n key="article_list_from"} {/if}<span id="articleCurrentPrice">{$D.R.ArticleDetail.price.current|escape}</span> €</div>
					{elseif $D.R.ArticleDetail.priceSchedule.unitConflict|default:false}<div class="alert alert-warning" role="alert">{i18n key="article_price_unit_conflict"}</div>
					{else}<a href="kontakt">{i18n key="article_details_price_request"}</a>{/if}
						{if count($D.R.ArticleDetail.priceTiers|default:[]) > 1 && !$D.R.ArticleDetail.priceSchedule.unitConflict && $D.R.ArticleDetail.order.available|default:false}
							<div class="mt-2"><strong>{i18n key="article_details_tier_prices"}</strong>
								<ul class="mb-0">
									{foreach $D.R.ArticleDetail.priceTiers as $tier}
										<li>{i18n key="article_details_tier_from"} {$tier.minimum|escape} {if $D.R.ArticleDetail.priceSchedule.unit === 'st'}{i18n key="article_unit_piece"}{else}{$D.R.ArticleDetail.priceSchedule.unit|escape}{/if}: {$tier.formatted|escape} €</li>
									{/foreach}
								</ul>
							</div>
						{/if}
						{if $D.R.BasketError|default:false}<div class="alert alert-danger mt-2" role="alert">{i18n key='article_details_basket_error'}</div>{/if}
						{if $D.R.BasketAdded|default:false}<div class="alert alert-success mt-2" role="status">{i18n key='article_details_basket_added'}</div>{/if}
						{if $D.R.ArticleDetail.order.available|default:false}
							<div class="mt-3">
								<label for="{md5('D[BasketQuantity]')}" class="form-label">{i18n key='article_details_quantity'}</label>
								<div class="d-flex align-items-center flex-wrap gap-2">
									{input p=['type'=>'number', 'name'=>'D[BasketQuantity]', 'value'=>$D.R.ArticleDetail.order.addMin, 'always_submit'=>1, 'required'=>1, 'min'=>$D.R.ArticleDetail.order.addMin, 'max'=>$D.R.ArticleDetail.order.addMax, 'step'=>$D.R.ArticleDetail.order.step, 'style'=>'width:5rem;']}
									<span>{if $D.R.ArticleDetail.priceSchedule.unit === 'st'}{i18n key="article_unit_piece"}{else}{$D.R.ArticleDetail.priceSchedule.unit|escape}{/if}</span>
									<input type="hidden" name="R[ArticleId]" value="{$kART|escape}">
									<button type="submit" name="R[ACTION]" value="addArticleToBasket" class="btn btn-warning">
										<i class="fas fa-shopping-basket" aria-hidden="true"></i> {i18n key='article_details_add_basket'}
									</button>
								</div>
								<script type="application/json" id="articlePriceData">{json_encode(['entries' => $D.R.ArticleDetail.priceSchedule.entries, 'inBasket' => $D.R.ArticleDetail.inBasket], 15) nofilter}</script>
								<script>
								{literal}
								(() => {
									const input = document.getElementById('{/literal}{md5('D[BasketQuantity]')}{literal}');
									const data = JSON.parse(document.getElementById('articlePriceData').textContent);
									const current = document.getElementById('articleCurrentPrice');
									const regular = document.getElementById('articleRegularPrice');
									const regularAmount = document.getElementById('articleRegularAmount');
									const saleLabel = document.getElementById('articleSaleLabel');
									const format = value => value.toLocaleString('de-DE', {minimumFractionDigits: 2, maximumFractionDigits: 2});
									input.addEventListener('input', () => {
										if (!input.validity.valid || input.value === '') return;
										const quantity = Number(input.value) + data.inBasket;
										const prices = {};
										for (const entry of data.entries) {
											if (entry.minimum <= quantity && (prices[entry.type] === undefined || entry.amount < prices[entry.type])) prices[entry.type] = entry.amount;
										}
										const sale = prices.sale !== undefined && (prices.regular === undefined || prices.sale <= prices.regular);
										const amount = sale ? prices.sale : prices.regular;
										if (amount === undefined) return;
										current.textContent = format(amount);
										saleLabel.hidden = !sale;
										regular.hidden = !sale || prices.regular === undefined;
										if (!regular.hidden) regularAmount.textContent = format(prices.regular);
									});
								})();
								{/literal}
								</script>
							</div>
						{else}
							<div class="mt-2 text-body-secondary">{i18n key='article_details_not_orderable'}</div>
						{/if}
						{*
						<div class="mt-3 row justify-content-start g-2 align-items-center">
						<b>Bei Interesse an diesem Produkt freuen wir uns über Ihre Kontaktaufnahme.</b> <a href="kontakt">Kontakt</a>
						</div>
						*}
					</div>
				</form>
				{if $D.R.ArticleDetail.canMemo|default:false && $D.SESSION.UserId|default:''}
					<form method="post" action="?R[Page]=account__memo&amp;R[ModuleId]=fremeo/shop" class="mt-2">
						<input type="hidden" name="R[Page]" value="account__memo">
						<input type="hidden" name="R[ModuleId]" value="fremeo/shop">
						<input type="hidden" name="R[ACTION]" value="addMemo">
						<input type="hidden" name="R[ArticleId]" value="{$kART|escape}">
						<button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-heart" aria-hidden="true"></i> {i18n key="article_list_memo_add"}</button>
					</form>
				{/if}
				</div>
			</div>
			<div class="row gx-4 gx-lg-5 align-items-start m-2">
				<div class="col-md-12">
					

				
					<ul class="nav nav-pills nav-lb-tab" id="myTab" role="tablist">
					   <!-- nav item -->
					   <li class="nav-item" role="presentation">
						  <!-- btn -->
						  <button class="nav-link active" id="product-tab" data-bs-toggle="tab" data-bs-target="#product-tab-pane" type="button" role="tab" aria-controls="product-tab-pane" aria-selected="true">
							 {i18n key='article_details_tab'}
						  </button>
					   </li>
					   {*
					   <!-- nav item -->
					   <li class="nav-item" role="presentation">
						  <!-- btn -->
						  <button class="nav-link" id="details-tab" data-bs-toggle="tab" data-bs-target="#details-tab-pane" type="button" role="tab" aria-controls="details-tab-pane" aria-selected="false" tabindex="-1">
							 Information
						  </button>
					   </li>
					   <!-- nav item -->
					   <li class="nav-item" role="presentation">
						  <!-- btn -->
						  <button class="nav-link" id="reviews-tab" data-bs-toggle="tab" data-bs-target="#reviews-tab-pane" type="button" role="tab" aria-controls="reviews-tab-pane" aria-selected="false" tabindex="-1">
							 Reviews
						  </button>
					   </li>*}
					</ul>
					<hr class="my-6">
					<!-- tab content -->
					<div class="tab-content" id="myTabContent">
					   <!-- tab pane -->
					   <div class="tab-pane fade active show" id="product-tab-pane" role="tabpanel" aria-labelledby="product-tab" tabindex="0">
						  <div class="my-8">
							 <div class="mb-5">
								{$D.R.ArticleDetail.description|default:'' nofilter}
							</div>
						  </div>
					   </div>
					   <!-- tab pane -->
					   <div class="tab-pane fade" id="details-tab-pane" role="tabpanel" aria-labelledby="details-tab" tabindex="0">
						  <div class="my-8">
							 <div class="row">
								<div class="col-12">
									<h4 class="mb-4">Details</h4>
								</div>
								<div class="col-12 col-lg-6">
								   <table class="table table-striped">
									  <tbody>
										 <tr>
											<th>Weight</th>
											<td>1000 Grams</td>
										 </tr>
									  </tbody>
								   </table>
								</div>
								<div class="col-12 col-lg-6">
								   <table class="table table-striped">
									  <tbody>
										 <tr>
											<th>ASIN</th>
											<td>SB0025UJ75W</td>
										 </tr>
									  </tbody>
								   </table>
								</div>
							 </div>
						  </div>
					   </div>
					   <!-- tab pane -->
					   <div class="tab-pane fade" id="reviews-tab-pane" role="tabpanel" aria-labelledby="reviews-tab" tabindex="0">
						  <div class="my-8">
							 <!-- row -->
							 <div class="row">
								<div class="col-md-4">
								   <div class="me-lg-12 mb-6 mb-md-0">
									  <div class="mb-5">
										 <!-- title -->
										 <h4 class="mb-3">Customer reviews</h4>
										 <span>
											<!-- rating -->
											<small class="text-warning">★★★★☆</small>
											<span class="ms-3">4.1/5</span>
											<small class="ms-3">115 Bewertungen</small>
										 </span>
									  </div>
									  <div class="mb-8">
										 <!-- progress -->
										 <div class="d-flex align-items-center mb-2">
											<div class="text-nowrap me-3 text-muted">
											   <span class="d-inline-block align-middle text-muted">5</span>
											   <i class="bi bi-star-fill ms-1 small text-warning"></i>
											</div>
											<div class="w-100">
											   <div class="progress" style="height: 6px">
												  <div class="progress-bar bg-warning" role="progressbar" style="width: 60%" aria-valuenow="60" aria-valuemin="0" aria-valuemax="100"></div>
											   </div>
											</div>
											<span class="text-muted ms-3">53%</span>
										 </div>
										 <!-- progress -->
										 <div class="d-flex align-items-center mb-2">
											<div class="text-nowrap me-3 text-muted">
											   <span class="d-inline-block align-middle text-muted">4</span>
											   <i class="bi bi-star-fill ms-1 small text-warning"></i>
											</div>
											<div class="w-100">
											   <div class="progress" style="height: 6px">
												  <div class="progress-bar bg-warning" role="progressbar" style="width: 50%" aria-valuenow="50" aria-valuemin="0" aria-valuemax="50"></div>
											   </div>
											</div>
											<span class="text-muted ms-3">22%</span>
										 </div>
										 <!-- progress -->
										 <div class="d-flex align-items-center mb-2">
											<div class="text-nowrap me-3 text-muted">
											   <span class="d-inline-block align-middle text-muted">3</span>
											   <i class="bi bi-star-fill ms-1 small text-warning"></i>
											</div>
											<div class="w-100">
											   <div class="progress" style="height: 6px">
												  <div class="progress-bar bg-warning" role="progressbar" style="width: 35%" aria-valuenow="35" aria-valuemin="0" aria-valuemax="35"></div>
											   </div>
											</div>
											<span class="text-muted ms-3">14%</span>
										 </div>
										 <!-- progress -->
										 <div class="d-flex align-items-center mb-2">
											<div class="text-nowrap me-3 text-muted">
											   <span class="d-inline-block align-middle text-muted">2</span>
											   <i class="bi bi-star-fill ms-1 small text-warning"></i>
											</div>
											<div class="w-100">
											   <div class="progress" style="height: 6px">
												  <div class="progress-bar bg-warning" role="progressbar" style="width: 22%" aria-valuenow="22" aria-valuemin="0" aria-valuemax="22"></div>
											   </div>
											</div>
											<span class="text-muted ms-3">5%</span>
										 </div>
										 <!-- progress -->
										 <div class="d-flex align-items-center mb-2">
											<div class="text-nowrap me-3 text-muted">
											   <span class="d-inline-block align-middle text-muted">1</span>
											   <i class="bi bi-star-fill ms-1 small text-warning"></i>
											</div>
											<div class="w-100">
											   <div class="progress" style="height: 6px">
												  <div class="progress-bar bg-warning" role="progressbar" style="width: 14%" aria-valuenow="14" aria-valuemin="0" aria-valuemax="14"></div>
											   </div>
											</div>
											<span class="text-muted ms-3">7%</span>
										 </div>
									  </div>
								   </div>
								</div>
								<!-- col -->
								<div class="col-md-8">
								   <div class="mb-10">
									  <div class="d-flex justify-content-between align-items-center mb-8">
										 <div>
											<!-- heading -->
											<h4>Reviews</h4>
										 </div>
										 <div>
											<select class="form-select">
											   <option selected="">Top Reviews</option>
											   <option value="Most Recent">Most Recent</option>
											</select>
										 </div>
									  </div>
									  <div class="d-flex border-bottom pb-6 mb-6">
										 <div class="ms-5">
											<h6 class="mb-1">Name</h6>
											<!-- select option -->
											<!-- content -->
											<p class="small">
											   <span class="text-muted">30.12.2023</span>
											   <span class="text-primary ms-3 fw-bold">Verified Purchase</span>
											</p>
											<!-- rating -->
											<div class="mb-2">
											<small class="text-warning">★★★★☆</small>
											<span class="ms-3 text-dark fw-bold">Kommentar Title</span>
											</div>
											<p>
											   Kommentar
											</p>
										 </div>
									  </div>
									  
								   </div>
								   <div>
									  <!-- rating -->
									  <h3 class="mb-5">Create Review</h3>
									  <div class="py-4 mb-4">
										 <!-- heading -->
										 <h5>Add a written review</h5>
										 <textarea class="form-control" rows="3" placeholder="What did you like or dislike? What did you use this product for?"></textarea>
									  </div>
									  <!-- button -->
									  <div class="d-flex justify-content-end">
										 <a href="#" class="btn btn-primary">Submit Review</a>
									  </div>
								   </div>
								</div>
							 </div>
						  </div>
					   </div>
					   
					</div>
				 



				</div>
			</div>

		</div>
		{/if}
	{/foreach}

{/block}