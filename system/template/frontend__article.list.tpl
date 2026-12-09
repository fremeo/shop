{block name="inner_body" prepend}
	<form method="get" role="search" class="d-flex gap-2 mx-auto mb-4" style="max-width: 32rem;">
		{if !$D.R.SEO_URL|default:''}
			<input type="hidden" name="R[Page]" value="frontend__article.list">
			<input type="hidden" name="R[ModuleId]" value="fremeo/shop">
		{/if}
		<label class="visually-hidden" for="article-search">{i18n key="article_list_search"}</label>
		<input type="search" id="article-search" name="R[ArticleSearch]" value="{$D.R.ArticleSearch|default:''|escape}" placeholder="{i18n key='article_list_search'}" class="form-control">
		<button class="btn btn-primary flex-shrink-0" type="submit" aria-label="{i18n key='article_list_search_button'}" title="{i18n key='article_list_search_button'}"><i class="fas fa-search" aria-hidden="true"></i></button>
	</form>
	<script>
	{literal}
	(() => {
		const input = document.getElementById('article-search');
		input.form.addEventListener('submit', event => {
			event.preventDefault();
			const url = new URL(window.location.href);
			const query = url.search.slice(1).split('&').filter(part =>
				part && !new URLSearchParams(part).has('R[ArticleSearch]'));
			const value = input.value.trim();
			if (value) query.push('R%5BArticleSearch%5D=' + encodeURIComponent(value));
			url.search = query.join('&');
			window.location.assign(url.href);
		});
		input.addEventListener('search', () => {
			if (!input.value.trim() && new URL(window.location.href).searchParams.has('R[ArticleSearch]')) {
				input.form.requestSubmit();
			}
		});
	})();
	{/literal}
	</script>
	{*
	<div class="card mb-4 bg-light border-0">
		<div class="card-body p-9">
			<h1 class="mb-0 fs-1">Kategorie Name</h1>
		</div>
	</div>*}


	<div class="d-lg-flex justify-content-between align-items-center">
		<div class="mb-3 mb-lg-0">
			<p class="mb-0">
				<span class="text-dark">{$D.ARTICLE._PARENT_COUNT}</span> Products
			</p>
		</div>

		<form method="post">
		{if !$D.R.SEO_URL|default:''}
		<input type="hidden" name="R[Page]" value="frontend__article.list">
		<input type="hidden" name="R[ModuleId]" value="fremeo/shop">
		{/if}
		<input type="hidden" name="R[ArticleSearch]" value="{$D.R.ArticleSearch|default:''|escape}">
		<div class="d-md-flex justify-content-between align-items-center">
			<div class="d-flex mt-2 mt-lg-0">
				<div class="me-2 flex-grow-1">
					<select class="form-select" onchange="this.form.submit()" name="D[_STEP]">
						<option value="10" {if $D['_ARTICLE']['STEP'] == 10}selected{/if}>10</option>
						<option value="20" {if $D['_ARTICLE']['STEP'] == 20}selected{/if}>20</option>
						<option value="30" {if $D['_ARTICLE']['STEP'] == 30}selected{/if}>30</option>
						<option value="50" {if $D['_ARTICLE']['STEP'] == 50}selected{/if}>50</option>
					</select>
				</div>{*
				<div>
					<select class="form-select">
						<option selected="">Sort by: Featured</option>
						<option value="Low to High">Price: Low to High</option>
						<option value="High to Low">Price: High to Low</option>
						<option value="Release Date">Release Date</option>
						<option value="Avg. Rating">Avg. Rating</option>
					</select>
				</div>*}
			</div>
		</div>
		</form>
	</div>

	<div class="row gx-4 gx-lg-5 row-cols-2 row-cols-md-3 row-cols-xl-4 justify-content-center mt-2">

		{foreach from=$D.ARTICLE['ParentId'].D[NULL].ARTICLE.D key="kART" item="ART"}
		{$articleTitle = $ART.ATTRIBUTE.D['Title'].LANGUAGE.D['DE'].Value|default:''}
		{foreach $ART.ATTRIBUTE.D['Title'].ITEM.D|default:[] as $titleItem}
			{if isset($titleItem.PROPERTY.D['Title'].LANGUAGE.D['DE'].Value)}
				{$articleTitle = $titleItem.PROPERTY.D['Title'].LANGUAGE.D['DE'].Value}
				{break}
			{/if}
		{/foreach}
		
		
		<div class="col p-2">
			<div class="card h-100">
				<div class="card-body text-center">
					{if $D.R.ArticlePrices[$kART].sale|default:false}<div class="position-absolute top-1 start-1">
						<span class="badge bg-danger">{i18n key="article_list_sale_badge"}</span>
					</div>{/if}
					<a href="{$D.R.ArticleListUrls[$kART]|escape}">
						{if $D.R.ArticleListImages[$kART][0]|default:''}
							<picture> 
								<source srcset="file/{$D.R.ArticleListImages[$kART][0]|escape}_300x300.avif" type="image/avif"/>
								<source srcset="file/{$D.R.ArticleListImages[$kART][0]|escape}_300x300.webp" type="image/webp"/>
								<img src="file/{$D.R.ArticleListImages[$kART][0]|escape}_300x300.jpg" style="width:100%;image-rendering: pixelated;" alt="{$articleTitle|escape}"/>
							</picture>
						{/if}
					</a>
					<div style="height:50px;overflow:hidden;">
						{foreach from=$D.ARTICLE['ParentId'].D[ $kART ].ARTICLE.D key="kVART" item="VART"}
							{strip}
							{$sVG = explode('|', $ART.ATTRIBUTE.D['VarianteGroup'].Value)}
							{$VTitle = ''}
							{foreach from=$sVG key="kVG" item="VG"}
								{if $VART.ATTRIBUTE.D[$VG].LANGUAGE.D['DE'].Value}
									{$VTitle = "{$VTitle} {$VART.ATTRIBUTE.D[$VG].LANGUAGE.D['DE'].Value}"}
								{else}
									{$VTitle = "{$VTitle} {$VART.ATTRIBUTE.D[$VG].Value}"}
								{/if}
							{/foreach}
							{if $D.R.ArticleListImages[$kVART][0]|default:''}
							<a href="{$D.R.ArticleListUrls[$kVART]|escape}" title="{$VTitle|escape}">
								<picture> 
									<source srcset="file/{$D.R.ArticleListImages[$kVART][0]|escape}_100x100.avif" type="image/avif"/>
									<source srcset="file/{$D.R.ArticleListImages[$kVART][0]|escape}_100x100.webp" type="image/webp"/>
									<img src="file/{$D.R.ArticleListImages[$kVART][0]|escape}_100x100.jpg" class="img-thumbnail" style="width:50px;" alt="{$VART.ATTRIBUTE.D['Title'].LANGUAGE.D['DE'].Value|default:''|escape} - {$VTitle|escape}"/>
								</picture>
							</a>
							{/if}
							{/strip}
						{/foreach}
					</div>
					<div class="text-small mb-1">
						{*<a href="#!" class="text-decoration-none text-muted"><small>Snack &amp; Munchies</small></a>*}
					</div>
					<h2 class="card-title fs-6">{$articleTitle|escape}</h2>

					{*<small class="text-warning">★★★★☆</small><span class="text-muted small">4.5(149)</span>*}
{*
					<div>{count((array)$D.ARTICLE['ParentId'].D[$kART].ARTICLE.D)} <br>
						<ul>
						{foreach from=$D.ARTICLE['ParentId'].D[$kART].ARTICLE.D key="kVAR" item="VAR"}
							<li>{$VAR.ATTRIBUTE.D['Title'].LANGUAGE.D['DE'].Value}</li>
						{/foreach}
					</ul>
					</div>*}

				</div>

				<div class="card-footer text-muted bg-body border-0">
					<div class="d-flex justify-content-between align-items-center">
						<div>
							{if isset($D.R.ArticlePrices[$kART])}
								{if $D.R.ArticlePrices[$kART].rrp !== null}<div class="small">{i18n key="article_list_rrp"}: {$D.R.ArticlePrices[$kART].rrp|escape} €</div>{/if}
								{if $D.R.ArticlePrices[$kART].regular !== null}<div class="small">{i18n key="article_list_regular"}: <span class="text-decoration-line-through">{$D.R.ArticlePrices[$kART].regular|escape} €</span></div>{/if}
								<span class="text-body fw-bold">{if $D.R.ArticlePrices[$kART].sale}{i18n key="article_list_sale"}: {/if}{if $D.R.ArticlePrices[$kART].from}{i18n key="article_list_from"} {/if}{$D.R.ArticlePrices[$kART].current|escape} €</span>
							{/if}
						</div>
						<div>
							<a class="btn btn-primary btn-sm" href="{$D.R.ArticleListUrls[$kART]|escape}">&#128270; View</a>
						</div>
					</div>
				</div>

			</div>
		</div>
		
		{/foreach}
	</div>


	<div class="row mt-8">
		<div class="col">
			<!-- nav -->
			{*
			<nav>
				<ul class="pagination">
					<li class="page-item disabled">
						<a class="page-link mx-1" href="#" aria-label="Previous">◁</a>
					</li>
					<li class="page-item"><a class="page-link mx-1 active" href="#">1</a></li>
					<li class="page-item"><a class="page-link mx-1" href="#">2</a></li>

					<li class="page-item"><a class="page-link mx-1" href="#">...</a></li>
					<li class="page-item"><a class="page-link mx-1" href="#">12</a></li>
					<li class="page-item">
						<a class="page-link mx-1" href="#" aria-label="Next">▷</a>
					</li>
				</ul>
			</nav>
			*}
		</div>
	</div>
{/block}