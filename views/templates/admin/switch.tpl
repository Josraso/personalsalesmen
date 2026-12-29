<div class="form-group">
  <label class="control-label col-lg-4">{$label|escape:'html':'UTF-8'}</label>
  <div class="col-lg-8">
    <span class="switch prestashop-switch fixed-width-lg">
      <input type="radio" name="{$name|escape:'html':'UTF-8'}" id="{$name|escape:'html':'UTF-8'}_on" value="1"{if $psm_settings[$name]} checked{/if}><label for="{$name|escape:'html':'UTF-8'}_on">{l s='Sí' mod='personalsalesmen'}</label>
      <input type="radio" name="{$name|escape:'html':'UTF-8'}" id="{$name|escape:'html':'UTF-8'}_off" value="0"{if !$psm_settings[$name]} checked{/if}><label for="{$name|escape:'html':'UTF-8'}_off">{l s='No' mod='personalsalesmen'}</label>
      <a class="slide-button btn"></a>
    </span>
    {if $help}<p class="help-block">{$help|escape:'html':'UTF-8'}</p>{/if}
  </div>
</div>
