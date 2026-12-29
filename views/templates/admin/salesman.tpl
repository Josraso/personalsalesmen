<p>
  {if !$psm_own}<a class="btn btn-default" href="{$psm_back|escape:'html':'UTF-8'}"><i class="icon-arrow-left"></i> {l s='Todos los comerciales' mod='personalsalesmen'}</a>{/if}
  <a class="btn btn-default" href="{$psm_customers_url|escape:'html':'UTF-8'}"><i class="icon-group"></i> {if $psm_own}{l s='Mis clientes' mod='personalsalesmen'}{else}{l s='Ver sus clientes' mod='personalsalesmen'}{/if} ({$psm_s.customers|intval})</a>
</p>
<h2>{$psm_s.name|escape:'html':'UTF-8'}{if !$psm_s.active} <span class="label label-default">{l s='Inactivo' mod='personalsalesmen'}</span>{/if}</h2>

<div class="row">
  <div class="col-lg-4"><div class="panel text-center"><p>{l s='Comisión ganada hasta hoy' mod='personalsalesmen'}</p><h2>{$psm_s.total_commission_f|escape:'html':'UTF-8'}</h2></div></div>
  <div class="col-lg-4"><div class="panel text-center"><p>{l s='Ya pagado' mod='personalsalesmen'}</p><h2>{$psm_s.paid_f|escape:'html':'UTF-8'}</h2></div></div>
  <div class="col-lg-4"><div class="panel text-center"><p><strong>{if $psm_own}{l s='Te deben' mod='personalsalesmen'}{else}{l s='Le debes' mod='personalsalesmen'}{/if}</strong></p><h2>{$psm_s.due_f|escape:'html':'UTF-8'}</h2></div></div>
</div>

{include file='./period.tpl'}

<div class="row">
  <div class="col-lg-3 col-sm-6"><div class="panel text-center"><p>{l s='Ventas sin impuestos' mod='personalsalesmen'}</p><h3>{$psm_s.sales_f|escape:'html':'UTF-8'}</h3></div></div>
  <div class="col-lg-3 col-sm-6"><div class="panel text-center"><p>{l s='Pedidos / media' mod='personalsalesmen'}</p><h3>{$psm_s.orders|intval} / {$psm_s.average_f|escape:'html':'UTF-8'}</h3></div></div>
  <div class="col-lg-3 col-sm-6"><div class="panel text-center"><p>{l s='Comisión del periodo' mod='personalsalesmen'}</p><h3>{$psm_s.commission_f|escape:'html':'UTF-8'}</h3></div></div>
  <div class="col-lg-3 col-sm-6"><div class="panel text-center"><p>{l s='Pendiente de cobrar al cliente' mod='personalsalesmen'} ({$psm_s.pending_orders|intval})</p><h3>{$psm_s.pending_commission_f|escape:'html':'UTF-8'}</h3></div></div>
</div>

<div class="row">
  {if !$psm_own}<div class="col-lg-6">
    <form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="panel form-horizontal">
      <div class="panel-heading"><i class="icon-cog"></i> {l s='Comisión y datos' mod='personalsalesmen'}</div>
      <div class="form-group">
        <label class="control-label col-lg-4">{l s='Comisión' mod='personalsalesmen'}</label>
        <div class="col-lg-8"><div class="input-group" style="width:140px"><input type="text" name="commission_rate" value="{$psm_s.commission_rate|floatval|replace:'.':','}" class="form-control" required><span class="input-group-addon">%</span></div></div>
      </div>
      <div class="form-group">
        <label class="control-label col-lg-4">{l s='Aplicar también a sus pedidos desde' mod='personalsalesmen'}</label>
        <div class="col-lg-8"><input type="date" name="apply_from" class="form-control" style="width:auto">
          <p class="help-block">{l s='Vacío: el porcentaje solo vale para los pedidos nuevos y los anteriores conservan el suyo.' mod='personalsalesmen'}</p></div>
      </div>
      <div class="form-group">
        <label class="control-label col-lg-4">{l s='Teléfono' mod='personalsalesmen'}</label>
        <div class="col-lg-8"><input type="text" name="phone" maxlength="32" value="{$psm_s.phone|escape:'html':'UTF-8'}" class="form-control"></div>
      </div>
      <div class="form-group">
        <div class="col-lg-8 col-lg-offset-4"><label><input type="checkbox" name="show_to_customer" value="1"{if $psm_s.show_to_customer} checked{/if}> {l s='Enseñar sus datos a sus clientes (si está activado en Ajustes)' mod='personalsalesmen'}</label></div>
      </div>
      <div class="panel-footer">
        <button type="submit" name="psm_save_salesman" value="1" class="btn btn-primary pull-right">{l s='Guardar' mod='personalsalesmen'}</button>
        <button type="submit" name="psm_remove_salesman" value="1" formnovalidate class="btn btn-default" onclick="return confirm('{l s='¿Quitar este comercial y su cartera?' mod='personalsalesmen' js=1}');">{l s='Quitar de la lista' mod='personalsalesmen'}</button>
      </div>
    </form>
    <form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="panel">
      <div class="panel-heading"><i class="icon-lock"></i> {l s='Qué ve en el back-office' mod='personalsalesmen'}</div>
      {if $psm_access.deleted}
        <p>{l s='Este empleado ya no existe. Se conserva su historial.' mod='personalsalesmen'}</p>
      {else}
        <p><strong>{$psm_access.label|escape:'html':'UTF-8'}</strong>. {l s='Perfil:' mod='personalsalesmen'} {$psm_access.profile|escape:'html':'UTF-8'}</p>
        {if $psm_access.super}
          <p class="help-block">{l s='Es SuperAdmin: siempre lo ve todo. Para limitarlo tendrías que cambiarle antes el perfil en Parámetros avanzados > Equipo.' mod='personalsalesmen'}</p>
        {elseif $psm_access.has}
          {if $psm_access.previous}
            <button type="submit" name="psm_take_profile" value="1" class="btn btn-default"><i class="icon-undo"></i> {l s='Devolverle su perfil anterior:' mod='personalsalesmen'} {$psm_access.previous|escape:'html':'UTF-8'}</button>
          {/if}
        {elseif $psm_access.available}
          <button type="submit" name="psm_give_profile" value="1" class="btn btn-primary">{l s='Darle el perfil Comercial' mod='personalsalesmen'}</button>
          <p class="help-block">{l s='Verá «Mis ventas» y solo a sus clientes. Se guarda su perfil de ahora para poder devolvérselo.' mod='personalsalesmen'}</p>
        {/if}
      {/if}
    </form>
  </div>{/if}
  <div class="col-lg-6">
    <div class="panel">
      <div class="panel-heading"><i class="icon-money"></i> {l s='Pagos' mod='personalsalesmen'}</div>
      {if !$psm_own}<form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="form-inline">
        <input type="text" name="amount" value="{if $psm_s.due > 0}{$psm_s.due|string_format:'%.2f'|replace:'.':','}{/if}" placeholder="{l s='Importe' mod='personalsalesmen'}" class="form-control" style="width:100px;display:inline-block" required>
        <input type="date" name="date_payment" value="{$psm_today|escape:'html':'UTF-8'}" class="form-control" style="width:auto;display:inline-block" required>
        <input type="text" name="note" maxlength="255" placeholder="{l s='Nota' mod='personalsalesmen'}" class="form-control" style="width:160px;display:inline-block">
        <button type="submit" name="psm_add_payment" value="1" class="btn btn-primary">{l s='Apuntar pago' mod='personalsalesmen'}</button>
      </form>{/if}
      {if $psm_payments}
        {if !$psm_own}<form method="post" action="{$psm_action|escape:'html':'UTF-8'}">{/if}
          <table class="table">
            <thead><tr><th>{l s='Fecha' mod='personalsalesmen'}</th><th class="text-right">{l s='Importe' mod='personalsalesmen'}</th><th>{l s='Nota' mod='personalsalesmen'}</th><th>{l s='Apuntado por' mod='personalsalesmen'}</th><th></th></tr></thead>
            <tbody>
              {foreach $psm_payments as $payment}
                <tr>
                  <td>{$payment.date_f|escape:'html':'UTF-8'}</td>
                  <td class="text-right">{$payment.amount_f|escape:'html':'UTF-8'}</td>
                  <td>{$payment.note|escape:'html':'UTF-8'}</td>
                  <td>{$payment.added_by|escape:'html':'UTF-8'}</td>
                  <td class="text-right">{if !$psm_own}<button type="submit" name="psm_delete_payment" value="{$payment.id_payment|intval}" class="btn btn-default btn-sm" onclick="return confirm('{l s='¿Borrar este pago?' mod='personalsalesmen' js=1}');"><i class="icon-trash"></i></button>{/if}</td>
                </tr>
              {/foreach}
            </tbody>
          </table>
        {if !$psm_own}</form>{/if}
      {else}
        <p class="help-block">{l s='Todavía no hay ningún pago apuntado.' mod='personalsalesmen'}</p>
      {/if}
    </div>
  </div>
</div>

<div class="row">
  <div class="col-lg-6">
    <div class="panel">
      <div class="panel-heading"><i class="icon-bar-chart"></i> {l s='Últimos 12 meses' mod='personalsalesmen'}</div>
      <table class="table">
        <thead><tr><th>{l s='Mes' mod='personalsalesmen'}</th><th class="text-right">{l s='Pedidos' mod='personalsalesmen'}</th><th class="text-right">{l s='Ventas' mod='personalsalesmen'}</th><th class="text-right">{l s='Comisión' mod='personalsalesmen'}</th></tr></thead>
        <tbody>{foreach $psm_months as $month}<tr><td>{$month.label|escape:'html':'UTF-8'}</td><td class="text-right">{$month.orders|intval}</td><td class="text-right">{$month.sales_f|escape:'html':'UTF-8'}</td><td class="text-right">{$month.commission_f|escape:'html':'UTF-8'}</td></tr>{/foreach}</tbody>
      </table>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="panel">
      <div class="panel-heading"><i class="icon-star"></i> {l s='Mejores clientes del periodo' mod='personalsalesmen'}</div>
      {if $psm_top}
        <table class="table">
          <thead><tr><th>{l s='Cliente' mod='personalsalesmen'}</th><th class="text-right">{l s='Pedidos' mod='personalsalesmen'}</th><th class="text-right">{l s='Ventas' mod='personalsalesmen'}</th></tr></thead>
          <tbody>{foreach $psm_top as $row}<tr><td><a href="{$row.url|escape:'html':'UTF-8'}">{$row.customer|escape:'html':'UTF-8'}</a>{if $row.company} <small>{$row.company|escape:'html':'UTF-8'}</small>{/if}</td><td class="text-right">{$row.orders|intval}</td><td class="text-right">{$row.sales_f|escape:'html':'UTF-8'}</td></tr>{/foreach}</tbody>
        </table>
      {else}
        <p class="help-block">{l s='Sin ventas en este periodo.' mod='personalsalesmen'}</p>
      {/if}
    </div>
  </div>
</div>

<div class="panel">
  <div class="panel-heading"><i class="icon-shopping-cart"></i> {l s='Pedidos del periodo' mod='personalsalesmen'} <span class="badge">{$psm_pagination.total|intval}</span></div>
  {if $psm_orders}
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th>{l s='Pedido' mod='personalsalesmen'}</th><th>{l s='Fecha' mod='personalsalesmen'}</th><th>{l s='Cliente' mod='personalsalesmen'}</th><th>{l s='Estado' mod='personalsalesmen'}</th><th class="text-right">{l s='Base' mod='personalsalesmen'}</th><th class="text-right">%</th><th class="text-right">{l s='Comisión' mod='personalsalesmen'}</th><th></th></tr></thead>
        <tbody>
          {foreach $psm_orders as $row}
            <tr>
              <td><a href="{$row.url|escape:'html':'UTF-8'}">{$row.id_order|intval}</a> <small>{$row.reference|escape:'html':'UTF-8'}</small></td>
              <td>{$row.date_f|escape:'html':'UTF-8'}</td>
              <td>{$row.customer|escape:'html':'UTF-8'}{if $row.company} <small>{$row.company|escape:'html':'UTF-8'}</small>{/if}</td>
              <td>{$row.state|escape:'html':'UTF-8'}</td>
              <td class="text-right">{$row.base_f|escape:'html':'UTF-8'}</td>
              <td class="text-right">{$row.commission_rate|floatval|replace:'.':','}</td>
              <td class="text-right">{$row.commission_f|escape:'html':'UTF-8'}</td>
              <td>{if $row.earned}<span class="label label-success">{l s='Cuenta' mod='personalsalesmen'}</span>{elseif $row.pending}<span class="label label-warning">{l s='Pendiente de cobro' mod='personalsalesmen'}</span>{else}<span class="label label-default">{l s='No cuenta' mod='personalsalesmen'}</span>{/if}</td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    </div>
    {include file='./pagination.tpl'}
  {else}
    <p class="help-block">{l s='Sin pedidos en este periodo.' mod='personalsalesmen'}</p>
  {/if}
</div>
