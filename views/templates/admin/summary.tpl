{include file='./period.tpl'}

<div class="panel">
  <div class="panel-heading"><i class="icon-group"></i> {l s='Comerciales' mod='personalsalesmen'}</div>
  {if $psm_rows}
    <div class="table-responsive">
      <table class="table">
        <thead>
          <tr>
            <th>{l s='Comercial' mod='personalsalesmen'}</th>
            <th class="text-right">{l s='Clientes' mod='personalsalesmen'}</th>
            <th class="text-right">{l s='% actual' mod='personalsalesmen'}</th>
            <th class="text-right">{l s='Pedidos' mod='personalsalesmen'}</th>
            <th class="text-right">{l s='Ventas del periodo' mod='personalsalesmen'}</th>
            <th class="text-right">{l s='Comisión del periodo' mod='personalsalesmen'}</th>
            <th class="text-right">{l s='Comisión total' mod='personalsalesmen'}</th>
            <th class="text-right">{l s='Ya pagado' mod='personalsalesmen'}</th>
            <th class="text-right">{l s='Por pagar' mod='personalsalesmen'}</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          {foreach $psm_rows as $row}
            <tr>
              <td><a href="{$row.url|escape:'html':'UTF-8'}"><strong>{$row.name|escape:'html':'UTF-8'}</strong></a>{if !$row.active} <span class="label label-default">{l s='Inactivo' mod='personalsalesmen'}</span>{/if}</td>
              <td class="text-right">{$row.customers|intval}</td>
              <td class="text-right">{$row.commission_rate|floatval|replace:'.':','} %</td>
              <td class="text-right">{$row.orders|intval}</td>
              <td class="text-right">{$row.sales_f|escape:'html':'UTF-8'}</td>
              <td class="text-right">{$row.commission_f|escape:'html':'UTF-8'}</td>
              <td class="text-right">{$row.total_commission_f|escape:'html':'UTF-8'}</td>
              <td class="text-right">{$row.paid_f|escape:'html':'UTF-8'}</td>
              <td class="text-right"><strong>{$row.due_f|escape:'html':'UTF-8'}</strong></td>
              <td class="text-right"><a class="btn btn-default btn-sm" href="{$row.url|escape:'html':'UTF-8'}"><i class="icon-search"></i> {l s='Ver ficha' mod='personalsalesmen'}</a></td>
            </tr>
          {/foreach}
        </tbody>
        <tfoot>
          <tr>
            <th>{l s='Total' mod='personalsalesmen'}</th>
            <th class="text-right">{$psm_total.customers|intval}</th>
            <th></th>
            <th class="text-right">{$psm_total.orders|intval}</th>
            <th class="text-right">{$psm_total.sales_f|escape:'html':'UTF-8'}</th>
            <th class="text-right">{$psm_total.commission_f|escape:'html':'UTF-8'}</th>
            <th class="text-right">{$psm_total.total_commission_f|escape:'html':'UTF-8'}</th>
            <th class="text-right">{$psm_total.paid_f|escape:'html':'UTF-8'}</th>
            <th class="text-right">{$psm_total.due_f|escape:'html':'UTF-8'}</th>
            <th></th>
          </tr>
        </tfoot>
      </table>
    </div>
    <p class="help-block">{l s='Importes sin impuestos. «Por pagar» es toda la comisión ganada hasta hoy menos los pagos que has apuntado, sea cual sea el periodo elegido.' mod='personalsalesmen'}</p>
  {else}
    <div class="alert alert-info">{l s='Todavía no hay comerciales. Añade el primero aquí abajo.' mod='personalsalesmen'}</div>
  {/if}
  <form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="form-inline">
    <select name="id_employee" class="form-control" style="width:auto;display:inline-block" required>
      <option value="">{l s='Elige un empleado' mod='personalsalesmen'}</option>
      {foreach $psm_employees as $employee}<option value="{$employee.id_employee|intval}">{$employee.name|escape:'html':'UTF-8'} ({$employee.email|escape:'html':'UTF-8'})</option>{/foreach}
    </select>
    <button type="submit" name="psm_add_salesman" value="1" class="btn btn-primary"><i class="icon-plus"></i> {l s='Añadir comercial' mod='personalsalesmen'}</button>
  </form>
</div>

{if $psm_rows}
  <form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="panel">
    <div class="panel-heading"><i class="icon-time"></i> {l s='Pedidos anteriores' mod='personalsalesmen'}</div>
    <p>{l s='Los pedidos nuevos se apuntan solos a su comercial. Con este botón apuntas también los antiguos que no lo tengan: irán al comercial que lleva hoy a cada cliente, con su porcentaje actual.' mod='personalsalesmen'}</p>
    <div class="form-inline">
      {l s='Desde el' mod='personalsalesmen'} <input type="date" name="old_from" value="{$psm_old_from|escape:'html':'UTF-8'}" class="form-control" style="width:auto;display:inline-block" required>
      <button type="submit" name="psm_old_orders" value="1" class="btn btn-default">{l s='Apuntar pedidos anteriores' mod='personalsalesmen'}</button>
    </div>
  </form>
{/if}
