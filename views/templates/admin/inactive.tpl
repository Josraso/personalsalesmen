{if !$psm_own}<form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="panel form-inline">
  <div class="panel-heading"><i class="icon-bell"></i> {l s='Aviso' mod='personalsalesmen'}</div>
  {l s='Avisar cuando un cliente lleve más de' mod='personalsalesmen'}
  <input type="number" name="days" min="1" value="{$psm_days|intval}" class="form-control" style="width:90px;display:inline-block" required> {l s='días sin comprar.' mod='personalsalesmen'}
  {l s='Correo a cada comercial con los suyos:' mod='personalsalesmen'}
  <select name="freq" class="form-control" style="width:auto;display:inline-block">
    <option value="0"{if $psm_freq == 0} selected{/if}>{l s='Nunca' mod='personalsalesmen'}</option>
    <option value="7"{if $psm_freq == 7} selected{/if}>{l s='Cada semana' mod='personalsalesmen'}</option>
    <option value="30"{if $psm_freq == 30} selected{/if}>{l s='Cada mes' mod='personalsalesmen'}</option>
  </select>
  <button type="submit" name="psm_save_inactive" value="1" class="btn btn-primary">{l s='Guardar' mod='personalsalesmen'}</button>
  <button type="submit" name="psm_send_inactive" value="1" class="btn btn-default" onclick="return confirm('{l s='¿Enviar ahora el correo a todos los comerciales?' mod='personalsalesmen' js=1}');"><i class="icon-envelope"></i> {l s='Enviar ahora' mod='personalsalesmen'}</button>
</form>{/if}

<div class="panel">
  <div class="panel-heading"><i class="icon-time"></i> {l s='Clientes sin comprar' mod='personalsalesmen'} <span class="badge">{$psm_pagination.total|intval}</span></div>
  <form method="get" action="{$psm_form.action|escape:'html':'UTF-8'}" class="form-inline">
    {include file='./hidden.tpl' psm_hidden=$psm_form.hidden}
    {if !$psm_own}<select name="psm_employee" class="form-control" style="width:auto;display:inline-block" onchange="this.form.submit()">
      <option value="">{l s='Todos los comerciales' mod='personalsalesmen'}</option>
      {foreach $psm_salesmen as $row}<option value="{$row.id_employee|intval}"{if $psm_employee == $row.id_employee} selected{/if}>{$row.name|escape:'html':'UTF-8'}</option>{/foreach}
    </select>{/if}
    <a class="btn btn-default" href="{$psm_export_url|escape:'html':'UTF-8'}"><i class="icon-download"></i> {l s='Descargar en CSV' mod='personalsalesmen'}</a>
  </form>
  {if $psm_rows}
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>{l s='Cliente' mod='personalsalesmen'}</th><th>{l s='Correo' mod='personalsalesmen'}</th><th>{l s='Comercial' mod='personalsalesmen'}</th><th class="text-right">{l s='Pedidos' mod='personalsalesmen'}</th><th>{l s='Último pedido' mod='personalsalesmen'}</th><th class="text-right">{l s='Días' mod='personalsalesmen'}</th></tr></thead>
        <tbody>{foreach $psm_rows as $row}<tr><td><a href="{$row.url|escape:'html':'UTF-8'}">{$row.firstname|escape:'html':'UTF-8'} {$row.lastname|escape:'html':'UTF-8'}</a>{if $row.company} <small>{$row.company|escape:'html':'UTF-8'}</small>{/if}</td><td>{$row.email|escape:'html':'UTF-8'}</td><td>{$row.salesman|escape:'html':'UTF-8'}</td><td class="text-right">{$row.orders|intval}</td><td>{$row.date_f|escape:'html':'UTF-8'}</td><td class="text-right">{$row.days|intval}</td></tr>{/foreach}</tbody>
      </table>
    </div>
    {include file='./pagination.tpl'}
  {else}
    <p class="help-block">{l s='Ningún cliente con comercial lleva tanto tiempo sin comprar.' mod='personalsalesmen'} ({$psm_days|intval} {l s='días' mod='personalsalesmen'})</p>
  {/if}
</div>
