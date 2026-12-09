{block name="inner_body"}
	
	<form method="post" id="articleListForm">
		<input type="hidden" name="{$D.C.Security->registerSecurityD('D[ACTION]')|escape}" value="save">
		<div class="table-responsive">
		<table class="table">
			<thead>
				<tr>
					<th scope="col">{i18n key="article_list_id"}</th>
					<th scope="col">{i18n key="article_list_image"}</th>
					<th scope="col">{i18n key="article_list_active"}</th>
					<th scope="col">{i18n key="article_list_title"}</th>
					<th scope="col">{i18n key="article_list_parent"}</th>
					<th scope="col">{i18n key="article_list_children"}</th>
					<th scope="col"></th>
				</tr>
			</thead>
			<tbody>
			{foreach from=$D.ARTICLE['ParentId'].D[NULL].ARTICLE.D key="kART" item="ART"}
				<tr>
					<td scope="row">{$kART|escape}</td>
					<td scope="row">{if $D.R.ArticleListImages[$kART]|default:''}
						<picture> 
							<source srcset="file/{$D.R.ArticleListImages[$kART]|escape}_50x50.avif" type="image/avif"/>
							<source srcset="file/{$D.R.ArticleListImages[$kART]|escape}_50x50.webp" type="image/webp"/>
							<img src="file/{$D.R.ArticleListImages[$kART]|escape}_50x50.jpg" alt="" width="50" height="50">
						</picture>
						{/if}</td>
					<td scope="row">{input p=['name' => "D[ARTICLE][D][{$kART}][Active]", "type" => 'checkbox', 'value'=>$ART.Active|default:0]}</td>
					<td scope="row">{$ART.ATTRIBUTE.D['Title'].LANGUAGE.D['DE'].Value|default:''|escape}</td>
					<td scope="row">{$ART['ParentId']|default:''|escape}</td>
					<td scope="row">{count((array)$D.ARTICLE['ParentId'].D[$kART].ARTICLE.D)}</td>
					<td scope="row"><a href="?R[Page]=admin__article.edit&amp;R[ModuleId]=fremeo/shop&amp;R[Id]={$kART|escape:'url'}">{i18n key="article_list_edit"}</a></td>
				</tr>
			{/foreach}
			</tbody>
		</table>
		</div>
	</form>
{/block}

{block name="inner_footer"}
	<div class="bg-body-tertiary border-top p-2 d-flex flex-wrap gap-2">
		<button type="submit" form="articleListForm" class="btn btn-primary btn-sm">{i18n key="article_list_save"}</button>
		<a class="btn btn-outline-secondary btn-sm" href="?R[Page]=admin__article.list&amp;R[ModuleId]=fremeo/shop">{i18n key="article_list_cancel"}</a>
		<a class="btn btn-outline-primary btn-sm" href="?R[Page]=admin__article.edit&amp;R[ModuleId]=fremeo/shop&amp;R[ACTION]=new">{i18n key="article_list_new"}</a>
	</div>
{/block}