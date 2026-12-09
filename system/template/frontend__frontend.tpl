{block name="navigation_top" prepend}
	<a href="{SCRIPT_NAME}basket" title="Warenkorb" class="link-body-emphasis text-decoration-none"><i class="fas fa-shopping-basket" aria-hidden="true"></i><span class="visually-hidden">Warenkorb</span> <span class="badge text-bg-secondary">{count($D.SESSION.BASKET.ORDER.D[$D.SESSION.OrderId|default:''].ARTICLE.D|default:[])}</span></a>
	
	{*if $D.SESSION.UserId}
	{else}	
	{/if*}
{/block}

{block name="navigation_main_before" append}
	{if $D.R.ShopNavigation|default:[]}
	<ul class="navbar-nav">
		{foreach $D.R.ShopNavigation as $navigationItem}
			{if $navigationItem.Children}
			<li class="nav-item dropdown">
				<a class="nav-link dropdown-toggle" href="{SCRIPT_NAME}{$navigationItem.Url|escape}" role="button" data-bs-toggle="dropdown" aria-expanded="false">{$navigationItem.Title|escape}</a>
				<ul class="dropdown-menu">
					<li><a class="dropdown-item fw-semibold" href="{SCRIPT_NAME}{$navigationItem.Url|escape}">{$navigationItem.Title|escape}</a></li>
					{foreach $navigationItem.Children as $navigationChild}
					<li><a class="dropdown-item" style="padding-left:{$navigationChild.Level + 1}rem" href="{SCRIPT_NAME}{$navigationChild.Url|escape}">{$navigationChild.Title|escape}</a></li>
					{/foreach}
				</ul>
			</li>
			{else}
			<li class="nav-item"><a class="nav-link" href="{SCRIPT_NAME}{$navigationItem.Url|escape}">{$navigationItem.Title|escape}</a></li>
			{/if}
		{/foreach}
	</ul>
	{/if}
{/block}

{block name="account_navi_left" prepend}ff
	<a class="nav-link" href="account/order"><i class="fas fa-clipboard-list"></i> Meine Bestellungen</a>
	<a class="nav-link" href="account/address"><i class="fas fa-address-book"></i> Meine Adressen</a>
	<a class="nav-link" href="account/memo"><i class="far fa-list-alt"></i> Meine Merkzetel</a>
	<a class="nav-link" href="account/user"><i class="fas fa-users"></i> Benutzer</a>
{/block}