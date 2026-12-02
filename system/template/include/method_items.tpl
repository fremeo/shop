{function name="method_item" path="" itemId="" item=[] properties=[] languages=[] removeLabel="" uploadMessage=""}
	<div class="d-flex flex-wrap gap-2 mb-2" data-method-item data-item-id="{$itemId|escape}">
		{foreach $properties as $propertyId => $property}
			{if $property.Active|default:1}
				{$type = $property.FieldType|default:'text'}
				{$valueLanguages = ['' => ['Active' => 1]]}
				{if $property.I18n|default:0}{$valueLanguages = $languages}{/if}
				{foreach $valueLanguages as $languageId => $language}
					{if $language.Active|default:0}
						{$name = "{$path}[ITEM][D][{$itemId}][PROPERTY][D][{$propertyId}][Value]"}
						{$value = $item.PROPERTY.D[$propertyId].Value|default:''}
						{if $languageId != ''}
							{$name = "{$path}[ITEM][D][{$itemId}][PROPERTY][D][{$propertyId}][LANGUAGE][D][{$languageId}][Value]"}
							{$value = $item.PROPERTY.D[$propertyId].LANGUAGE.D[$languageId].Value|default:''}
						{/if}
						<div class="flex-grow-1" style="flex-basis:12rem;min-width:0">
							<label class="d-block">
								<small class="d-block text-body-secondary text-break">{$property.LANGUAGE.D.DE.Title|default:$propertyId|escape} {$languageId|escape}{if $property.Required|default:0} *{/if}</small>
								{$options = []}
								{if in_array($type, ['select', 'radio', 'multiselect'])}
									{$options = json_decode($property.LANGUAGE.D[$languageId].Enum|default:$property.Enum|default:'[]', true)}
									{foreach $options|default:[] as $key => $option}{$options[$key] = $option|escape}{/foreach}
								{/if}
								{if in_array($type, ['image', 'fileinput'])}
									<span class="text-danger">{$uploadMessage|escape}</span>
								{else}
									{input p=['name' => $name, 'type' => $type, 'value' => $value|escape, 'option' => $options|default:[], 'step' => 'any']}
								{/if}
							</label>
							{if $property.LANGUAGE.D.DE.Description|default:''}<small class="d-block text-body-secondary text-break">{$property.LANGUAGE.D.DE.Description|escape}</small>{/if}
						</div>
					{/if}
				{/foreach}
			{/if}
		{/foreach}
		<input type="hidden" name="{$D.C.Security->registerSecurityD("{$path}[ITEM][D][{$itemId}]")|escape}" value="__DELETE__" data-method-item-delete disabled>
		<button type="button" class="btn btn-outline-danger btn-sm py-0 px-1 align-self-end" data-method-remove-item title="{$removeLabel|escape}" aria-label="{$removeLabel|escape}"><i class="fa-solid fa-trash" aria-hidden="true"></i></button>
	</div>
{/function}
