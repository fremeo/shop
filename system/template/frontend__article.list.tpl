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


	<div class="row g-4">
		{if $D.R.ArticleFilterVisible|default:false}
		<aside class="col-12 col-lg-3" aria-label="{i18n key='article_filter_title'}" id="articleFilters">
			<div class="d-flex align-items-center border-bottom pb-3 mb-3">
				<strong>{i18n key="article_filter_title"}</strong>
				<span class="badge text-bg-secondary ms-2" data-filter-count>0</span>
				<button type="button" class="btn btn-link text-body ms-auto p-0" data-filter-reset title="{i18n key='article_filter_reset'}" aria-label="{i18n key='article_filter_reset'}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
			</div>
			{foreach $D.R.ArticleFilters|default:[] as $filter}
				<details open class="border-bottom pb-3 mb-3" data-filter-group data-filter-id="{$filter.id|escape}">
					<summary class="fw-semibold mb-2 d-flex align-items-center">
						<span class="me-auto">{$filter.title|escape}</span>
						{foreach $filter.groups as $group}
							<button type="button" class="badge {if $group.match_mode == 'AND'}text-bg-warning{else}text-bg-success{/if} border-0 ms-auto flex-shrink-0" data-filter-mode="{$group.match_mode|escape}" data-filter-group-id="{$group.id|escape}" aria-label="{i18n key='navigation_filter_match_mode'}: {$group.match_mode|escape}" title="{i18n key='navigation_filter_match_mode'}">
								{if $group.match_mode == 'AND'}AND{else}OR{/if}
							</button>
						{/foreach}
					</summary>
					{foreach $filter.groups as $group}
						{if count($filter.groups) > 1}<div class="small text-body-secondary mt-2">{$group.title|escape}</div>{/if}
						{if $filter.type == 'dropdown'}
							<select class="form-select form-select-sm" data-filter-option data-filter-group-id="{$group.id|escape}" aria-label="{$filter.title|escape}: {$group.title|escape}">
								<option value="">{i18n key="article_filter_all"}</option>
								{foreach $group.options as $option}<option value="{$option.value|escape}"{if $option.selected|default:false} selected{/if}>{foreach $option.parts as $part}{if !$part@first} {/if}{if $part.i18n == 'yes'}{i18n key='navigation_filter_yes'}{elseif $part.i18n == 'no'}{i18n key='navigation_filter_no'}{else}{$part.label|escape}{/if}{/foreach}</option>{/foreach}
							</select>
						{else}
							{foreach $group.options as $option}
								<label class="d-flex align-items-center gap-2 mb-1">
									<input type="{if $filter.type == 'radio'}radio{else}checkbox{/if}"{if $filter.type == 'radio'} name="filter-{$filter.id|escape}-{$group.id|escape}"{/if} value="{$option.value|escape}" data-filter-option data-filter-group-id="{$group.id|escape}"{if $option.selected|default:false} checked{/if}>
									<span>{foreach $option.parts as $part}{if !$part@first} {/if}{if $part.i18n == 'yes'}{i18n key='navigation_filter_yes'}{elseif $part.i18n == 'no'}{i18n key='navigation_filter_no'}{else}{$part.label|escape}{/if}{/foreach}</span>
								</label>
							{/foreach}
						{/if}
					{/foreach}
				</details>
			{/foreach}
		</aside>
		{/if}
		<div class="col-12 {if $D.R.ArticleFilterVisible|default:false}col-lg-9{/if}">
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
					{$cardVariantId = $D.R.ArticleFilterVariantSelected[$kART]|default:''}
					{$cardImageId = $D.R.ArticleListImages[$kART][0]|default:''}
					{$cardUrl = $D.R.ArticleListUrls[$kART]|default:''}
					{if $cardVariantId}
						{$cardImageId = $D.R.ArticleListImages[$cardVariantId][0]|default:$cardImageId}
						{$cardUrl = $D.R.ArticleListUrls[$cardVariantId]|default:$cardUrl}
					{/if}
					{if $D.R.ArticlePrices[$kART].sale|default:false}<div class="position-absolute top-1 start-1">
						<span class="badge bg-danger">{i18n key="article_list_sale_badge"}</span>
					</div>{/if}
					<a href="{$cardUrl|escape}" data-card-main-link>
						{if $cardImageId}
							<picture data-card-picture>
								<source srcset="file/{$cardImageId|escape}_300x300.avif" type="image/avif"/>
								<source srcset="file/{$cardImageId|escape}_300x300.webp" type="image/webp"/>
								<img src="file/{$cardImageId|escape}_300x300.jpg" style="width:100%;image-rendering: pixelated;" alt="{$articleTitle|escape}"/>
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
							<button type="button" class="btn btn-link p-0 border{if $D.R.ArticleFilterVariantMatches[$kART][$kVART]|default:false} border-warning border-2{/if}{if $cardVariantId == $kVART} border-primary border-3{/if}" data-variant-preview data-image-id="{$D.R.ArticleListImages[$kVART][0]|default:''|escape}" data-detail-url="{$D.R.ArticleListUrls[$kVART]|escape}" title="{$VTitle|escape}" aria-label="{$VTitle|escape}">
								<picture>
									<source srcset="file/{$D.R.ArticleListImages[$kVART][0]|escape}_100x100.avif" type="image/avif"/>
									<source srcset="file/{$D.R.ArticleListImages[$kVART][0]|escape}_100x100.webp" type="image/webp"/>
									<img src="file/{$D.R.ArticleListImages[$kVART][0]|escape}_100x100.jpg" class="img-thumbnail" style="width:50px;" alt="{$VART.ATTRIBUTE.D['Title'].LANGUAGE.D['DE'].Value|default:''|escape} - {$VTitle|escape}"/>
								</picture>
							</button>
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
		</div>
	</div>
	{if $D.R.ArticleFilterVisible|default:false}
	<script>
	{literal}
	(() => {
		const filters = document.getElementById('articleFilters');
		const updateCount = () => {
			filters.querySelector('[data-filter-count]').textContent = Array.from(filters.querySelectorAll('[data-filter-group]')).filter(group =>
				Array.from(group.querySelectorAll('[data-filter-option]')).some(input => input.tagName === 'SELECT' ? input.value !== '' : input.checked)).length;
		};
		const apply = () => {
			const segments = [];
			filters.querySelectorAll('[data-filter-group]').forEach(group => {
					const badge = group.querySelector('[data-filter-mode]');
					const mode = badge?.dataset.filterMode === 'AND' ? 'a' : 'o';
				const values = [];
				group.querySelectorAll('[data-filter-option]').forEach(input => {
					if (input.tagName === 'SELECT') {
						if (input.value) values.push(input.value);
					} else if (input.checked) values.push(input.value);
				});
				if (!values.length) return;
					const groupId = badge?.dataset.filterGroupId || '';
				if (groupId) segments.push(groupId + (mode === 'a' ? '.a~' : '.o~') + values.map(value => encodeURIComponent(value).replace(/~/g, '%7E').replace(/%2F/gi, '%252F').replace(/__/g, '%5F%5F')).join('~'));
			});
			const url = new URL(window.location.href);
			if (segments.length) {
				const filterValue = segments.join('__');
				if (filterValue.length > 8192) return;
				url.searchParams.set('R[Filter]', filterValue);
			} else url.searchParams.delete('R[Filter]');
			window.location.assign(url.href);
		};			filters.querySelectorAll('[data-filter-mode]').forEach(badge => {
				badge.addEventListener('click', event => {
					event.preventDefault();
					event.stopPropagation();
					badge.dataset.filterMode = badge.dataset.filterMode === 'AND' ? 'OR' : 'AND';
					badge.textContent = badge.dataset.filterMode;
					badge.classList.toggle('text-bg-warning', badge.dataset.filterMode === 'AND');
					badge.classList.toggle('text-bg-success', badge.dataset.filterMode === 'OR');
					const group = badge.closest('[data-filter-group]');
					const hasValue = Array.from(group.querySelectorAll('[data-filter-option]')).some(input =>
						input.tagName === 'SELECT' ? input.value !== '' : input.checked);
					if (hasValue) apply();
				});
			});		filters.addEventListener('change', apply);
		updateCount();
		filters.querySelector('[data-filter-reset]').addEventListener('click', () => {
			const url = new URL(window.location.href);
			url.searchParams.delete('R[Filter]');
			window.location.assign(url.href);
		});
	})();
	{/literal}
	</script>
	{/if}
	<script>
	{literal}
	(() => {
		document.querySelectorAll('[data-card-main-link]').forEach(link => {
			const card = link.closest('.card');
			const picture = card.querySelector('[data-card-picture]');
			const buttons = card.querySelectorAll('[data-variant-preview]');
			buttons.forEach(button => button.addEventListener('click', () => {
				const imageId = button.dataset.imageId;
				if (!imageId) return;
				link.href = button.dataset.detailUrl;
				picture.querySelectorAll('source').forEach(source => {
					if (source.type === 'image/avif') source.srcset = 'file/' + imageId + '_300x300.avif';
					if (source.type === 'image/webp') source.srcset = 'file/' + imageId + '_300x300.webp';
				});
				picture.querySelector('img').src = 'file/' + imageId + '_300x300.jpg';
				buttons.forEach(item => item.classList.remove('border-primary', 'border-3'));
				button.classList.add('border-primary', 'border-3');
			}));
		});
	})();
	{/literal}
	</script>
{/block}