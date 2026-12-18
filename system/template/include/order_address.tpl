<div class="{if !$unframed|default:false}border rounded bg-body-tertiary p-3 mb-3 {/if}text-break">
	<strong>{$address.FName|default:''|escape} {$address.LName|default:''|escape}</strong><br>
	{if $address.Company|default:''}{$address.Company|escape}<br>{/if}
	{$address.Street|default:''|escape} {$address.HNumber|default:''|escape}<br>
	{$address.Postcode|default:''|escape} {$address.City|default:''|escape}<br>
	{$address.CountryId|default:''|escape}<br>
	{if $address.Phone|default:''}{$address.Phone|escape}<br>{/if}
	{if $address.Mail|default:''}{$address.Mail|escape}{/if}
</div>
