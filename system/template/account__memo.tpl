{function name=memo_route}
	<input type="hidden" name="R[Page]" value="account__memo">
	<input type="hidden" name="R[ModuleId]" value="fremeo/shop">
	<input type="hidden" name="R[MemoAccountId]" value="{$D.R.MemoPage.AccountId|default:''|escape}">
{/function}

{block name="account_body"}
	<h1 class="h3">{i18n key="memo_title"}</h1>
	{if $D.R.MemoPage.Error}
		<div class="alert alert-danger" role="alert">{if $D.R.MemoPage.Error == 'account'}{i18n key="memo_no_account"}{else}{i18n key="memo_error"}{/if}</div>
	{/if}
	{if $D.R.MemoPage.Saved}<div class="alert alert-success" role="status">{i18n key="memo_saved"}</div>{/if}
	{if $D.R.MemoPage.AccountId !== ''}
		{$accountId = $D.R.MemoPage.AccountId}
		{$lists = $D.ACCOUNT.D[$accountId].MEMO.D|default:[]}
		{if $D.R.MemoPage.ChooseList}
			<form method="post" class="mb-3">
				{memo_route}
				<input type="hidden" name="R[ACTION]" value="addMemo">
				<input type="hidden" name="R[ArticleId]" value="{$D.R.MemoPage.ArticleId|escape}">
				<label for="memo-list" class="form-label">{i18n key="memo_choose_list"}</label>
				<select id="memo-list" name="R[MemoId]" class="form-select" required>
					<option value="">{i18n key="memo_select"}</option>
					{foreach $lists as $id => $list}
						{if (string)($list.UserId|default:'') === (string)$D.SESSION.UserId}
							<option value="{$id|escape}">{$list.Name|default:''|escape}</option>
						{/if}
					{/foreach}
				</select>
				<button class="btn btn-primary mt-2" type="submit">{i18n key="memo_add_article"}</button>
			</form>
		{/if}
		{if $D.R.MemoPage.Confirm|default:''}
			<div class="alert alert-warning">
				<p>{i18n key="memo_confirm_delete"}</p>
				<form method="post">
					{memo_route}
					<input type="hidden" name="R[ACTION]" value="{if $D.R.MemoPage.Confirm == 'memoConfirmDelete'}memoDelete{else}memoRemove{/if}">
					<input type="hidden" name="R[MemoId]" value="{$D.R.MemoPage.MemoId|escape}">
					<input type="hidden" name="R[ArticleId]" value="{$D.R.MemoPage.ArticleId|escape}">
					<button type="submit" class="btn btn-danger">{i18n key="memo_save_delete"}</button>
					<a href="account/memo" class="btn btn-outline-secondary">{i18n key="memo_cancel"}</a>
				</form>
			</div>
		{/if}
		<div class="d-flex flex-wrap align-items-start gap-3 mb-3">
			<nav class="flex-grow-1" aria-label="{i18n key='memo_title'}">
				<ul class="nav nav-tabs">
					{foreach $lists as $id => $list}
						<li class="nav-item"><a class="nav-link{if (string)$D.R.MemoPage.SelectedId === (string)$id} active{/if}" href="?R[Page]=account__memo&amp;R[ModuleId]=fremeo/shop&amp;R[MemoId]={$id|escape:'url'}"{if (string)$D.R.MemoPage.SelectedId === (string)$id} aria-current="page"{/if}>{$list.Name|default:''|escape}</a></li>
					{/foreach}
				</ul>
			</nav>
			<form method="post">
				{memo_route}
				<input type="hidden" name="R[ACTION]" value="memoCreate">
				{capture assign=memoDefaultName}{i18n key="memo_default_name"}{/capture}
				{input p=['type'=>'hidden', 'name'=>"D[ACCOUNT][D][{$accountId}][MEMO][D][__NEW__][Name]", 'value'=>$memoDefaultName|escape, 'ischanged'=>1]}
				<button type="submit" class="btn btn-outline-primary"><i class="fa-solid fa-plus" aria-hidden="true"></i> {i18n key="memo_create"}</button>
			</form>
		</div>
		{foreach $lists as $id => $list}
			{if (string)$D.R.MemoPage.SelectedId === (string)$id}
				{$editable = $D.R.MemoPage.CanManageAll || (string)($list.UserId|default:'') === (string)$D.SESSION.UserId}
				<section class="card mb-3"><div class="card-body">
					<h2 class="h5">{$list.Name|default:''|escape}</h2>
					{if $editable}
						<form method="post" class="d-flex gap-2 mb-2">
							{memo_route}
							<input type="hidden" name="R[ACTION]" value="memoRename">
							<input type="hidden" name="R[MemoId]" value="{$id|escape}">
							{input p=['type'=>'text', 'name'=>"D[ACCOUNT][D][{$accountId}][MEMO][D][{$id}][Name]", 'value'=>$list.Name|default:''|escape, 'required'=>true]}
							<button type="submit" class="btn btn-outline-primary">{i18n key="memo_rename"}</button>
						</form>
						<form method="post" class="mb-2">
							{memo_route}
							<input type="hidden" name="R[ACTION]" value="memoConfirmDelete">
							<input type="hidden" name="R[MemoId]" value="{$id|escape}">
							{capture assign=memoDeleteLabel}{i18n key="memo_delete"}{/capture}
							<button type="submit" class="btn btn-outline-danger" aria-label="{$memoDeleteLabel|escape}" title="{$memoDeleteLabel|escape}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
						</form>
					{/if}
					<div class="table-responsive">
					<table class="table align-middle mb-0">
						<thead><tr>
							<th scope="col">{i18n key="memo_article_image"}</th>
							<th scope="col">{i18n key="memo_article_sku"}</th>
							<th scope="col">{i18n key="memo_article_title"}</th>
							<th scope="col">{i18n key="memo_article_quantity"}</th>
						</tr></thead>
						<tbody>
					{foreach $list.ARTICLE.D|default:[] as $articleId => $article}
						{if $article.Active|default:0}
							<tr>
								<td>
									{if $D.R.MemoPage.Articles[$articleId].image|default:''}
										<picture>
											<source srcset="file/{$D.R.MemoPage.Articles[$articleId].image|escape}_50x50.avif" type="image/avif">
											<source srcset="file/{$D.R.MemoPage.Articles[$articleId].image|escape}_50x50.webp" type="image/webp">
											<img src="file/{$D.R.MemoPage.Articles[$articleId].image|escape}_50x50.jpg" alt="{$D.R.MemoPage.Articles[$articleId].title|default:$articleId|escape}" width="50" height="50" style="object-fit:contain;">
										</picture>
									{/if}
								</td>
								<td>{$D.R.MemoPage.Articles[$articleId].sku|default:''|escape}</td>
								<td><a href="{$D.R.MemoPage.Articles[$articleId].url|escape}">{$D.R.MemoPage.Articles[$articleId].title|default:$articleId|escape}</a></td>
								<td>
								{if $editable}
									<div class="d-flex align-items-center gap-2">
									<form method="post" class="d-flex align-items-center gap-2">
										{memo_route}
										<input type="hidden" name="R[ACTION]" value="memoQuantity">
										<input type="hidden" name="R[MemoId]" value="{$id|escape}">
										<input type="hidden" name="R[ArticleId]" value="{$articleId|escape}">
										{$quantityId = "memo-quantity-{$id}-{$articleId}"}
										<label class="visually-hidden" for="{$quantityId|escape}">{i18n key="memo_article_quantity"}</label>
										{input p=['type'=>'number', 'id'=>$quantityId|escape, 'name'=>"D[ACCOUNT][D][{$accountId}][MEMO][D][{$id}][ARTICLE][D][{$articleId}][Quantity]", 'value'=>$article.Quantity|default:1|escape, 'min'=>1, 'step'=>1, 'always_submit'=>true, 'style'=>'width:5rem;']}
										<button type="submit" class="btn btn-sm btn-outline-primary" aria-label="{i18n key='memo_save_quantity'}" title="{i18n key='memo_save_quantity'}"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i></button>
									</form>
									<form method="post">
										{memo_route}
										<input type="hidden" name="R[ACTION]" value="memoConfirmRemove">
										<input type="hidden" name="R[MemoId]" value="{$id|escape}">
										<input type="hidden" name="R[ArticleId]" value="{$articleId|escape}">
										{capture assign=memoRemoveLabel}{i18n key="memo_remove_article"}{/capture}
										<button type="submit" class="btn btn-sm btn-outline-danger" aria-label="{$memoRemoveLabel|escape}" title="{$memoRemoveLabel|escape}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
									</form>
									</div>
								{else}{$article.Quantity|default:1|escape}{/if}
								</td>
							</tr>
						{/if}
					{/foreach}
						</tbody>
					</table>
					</div>
				</div></section>
			{/if}
		{/foreach}
	{/if}
{/block}
