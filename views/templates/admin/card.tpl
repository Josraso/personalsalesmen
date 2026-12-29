<div class="{if $psm_type == 'customer'}col-md-6{/if}">
<div class="card mt-2">
  <h3 class="card-header"><i class="material-icons">person</i> {l s='Comercial' mod='personalsalesmen'}</h3>
  <div class="card-body">
    {if $psm_message == 'ok'}<div class="alert alert-success"><p class="alert-text">{l s='Guardado.' mod='personalsalesmen'}</p></div>{/if}
    {if $psm_message == 'error'}<div class="alert alert-danger"><p class="alert-text">{l s='No se ha guardado: revisa el comercial y que la comisión esté entre 0 y 100.' mod='personalsalesmen'}</p></div>{/if}
    <p>{if $psm_owner}<strong>{$psm_owner.name|escape:'html':'UTF-8'}</strong>{else}{l s='Sin comercial' mod='personalsalesmen'}{/if}
      {if $psm_others}<br><small>{l s='También lo ven:' mod='personalsalesmen'} {$psm_others|escape:'html':'UTF-8'}</small>{/if}</p>
    {if $psm_order && $psm_can_manage}
      <p>{l s='Comisión:' mod='personalsalesmen'} <strong>{$psm_order.commission_f|escape:'html':'UTF-8'}</strong> ({$psm_order.commission_rate|floatval|replace:'.':','} % {l s='de' mod='personalsalesmen'} {$psm_order.base_f|escape:'html':'UTF-8'})
        {if !$psm_order.earned}<br><small>{if $psm_order.pending}{l s='Contará cuando el pedido esté pagado.' mod='personalsalesmen'}{else}{l s='No cuenta en el estado actual del pedido.' mod='personalsalesmen'}{/if}</small>{/if}</p>
    {/if}
    {if $psm_can_manage}
      <form method="post" action="{$psm_url|escape:'html':'UTF-8'}">
        <input type="hidden" name="psm_card" value="{$psm_type|escape:'html':'UTF-8'}">
        <input type="hidden" name="psm_card_token" value="{$psm_token|escape:'html':'UTF-8'}">
        <div class="form-group"><select name="psm_salesman" class="form-control custom-select">
          <option value="0">{l s='Sin comercial' mod='personalsalesmen'}</option>
          {foreach $psm_employees as $row}<option value="{$row.id_employee|intval}"{if $psm_owner && $psm_owner.id_employee == $row.id_employee} selected{/if}>{$row.name|escape:'html':'UTF-8'}</option>{/foreach}
        </select></div>
        {if $psm_type == 'order'}
          <div class="form-group"><label>{l s='Comisión (%)' mod='personalsalesmen'}</label><input type="text" name="psm_rate" class="form-control" value="{if $psm_order}{$psm_order.commission_rate|floatval|replace:'.':','}{else}0{/if}"></div>
        {/if}
        <button type="submit" class="btn btn-primary btn-sm">{l s='Guardar' mod='personalsalesmen'}</button>
      </form>
    {/if}
  </div>
</div>
</div>
