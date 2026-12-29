{capture assign=t_stats}{l s='Bloquear Estadísticas, Facturas y Albaranes a los perfiles restringidos' mod='personalsalesmen'}{/capture}
{capture assign=h_stats}{l s='Esas páginas juntan los datos de toda la tienda. El panel de control se limita con los permisos de PrestaShop.' mod='personalsalesmen'}{/capture}
{capture assign=t_mail}{l s='Correo al comercial con cada pedido de sus clientes' mod='personalsalesmen'}{/capture}
{capture assign=t_dash}{l s='Cada comercial ve sus ventas y su comisión en el panel de control' mod='personalsalesmen'}{/capture}
{capture assign=t_cust}{l s='Enseñar al cliente su comercial en «Mi cuenta»' mod='personalsalesmen'}{/capture}
{capture assign=h_cust}{l s='Nombre, correo y teléfono. En la ficha de cada comercial puedes ocultar los suyos.' mod='personalsalesmen'}{/capture}
<form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="form-horizontal">
  <div class="panel">
    <div class="panel-heading"><i class="icon-lock"></i> {l s='Qué ve cada empleado' mod='personalsalesmen'}</div>
    <div class="form-group">
      <label class="control-label col-lg-4">{l s='Perfiles que solo ven a sus clientes' mod='personalsalesmen'}</label>
      <div class="col-lg-8">
        {foreach $psm_profiles as $row}<div class="checkbox"><label><input type="checkbox" name="restricted[]" value="{$row.id_profile|intval}"{if in_array($row.id_profile, $psm_restricted)} checked{/if}{if $row.own} disabled{/if}> {$row.name|escape:'html':'UTF-8'}</label></div>{foreachelse}<p class="help-block">{l s='Solo existe el perfil SuperAdmin, que siempre lo ve todo. Crea otro perfil en Parámetros avanzados > Equipo.' mod='personalsalesmen'}</p>{/foreach}
        <p class="help-block">{l s='Los empleados de un perfil marcado que no tengan clientes asignados no verán ninguno. El perfil Comercial del módulo está siempre limitado. No marques almacén ni administración.' mod='personalsalesmen'}</p>
      </div>
    </div>
    <div class="form-group">
      <label class="control-label col-lg-4">{l s='Perfiles que gestionan los comerciales' mod='personalsalesmen'}</label>
      <div class="col-lg-8">
        {foreach $psm_profiles as $row}<div class="checkbox"><label><input type="checkbox" name="managers[]" value="{$row.id_profile|intval}"{if $row.own} disabled{/if}{if in_array($row.id_profile, $psm_managers)} checked{/if}> {$row.name|escape:'html':'UTF-8'}</label></div>{/foreach}
        <p class="help-block">{l s='Además del SuperAdmin. Pueden asignar clientes y ver las comisiones de todos. Para abrir esta página necesitan también permiso de PrestaShop sobre Módulos. Un perfil restringido no puede gestionar.' mod='personalsalesmen'}</p>
      </div>
    </div>
    {include file='./switch.tpl' name='PSM_BLOCK_STATS' label=$t_stats help=$h_stats}
  </div>
  <div class="panel">
    <div class="panel-heading"><i class="icon-money"></i> {l s='Comisiones' mod='personalsalesmen'}</div>
    <div class="form-group">
      <label class="control-label col-lg-4">{l s='Se calculan sobre' mod='personalsalesmen'}</label>
      <div class="col-lg-8">
        <div class="radio"><label><input type="radio" name="PSM_COMMISSION_BASE" value="products"{if $psm_settings.PSM_COMMISSION_BASE != 'total'} checked{/if}> {l s='Los productos, sin transporte ni impuestos' mod='personalsalesmen'}</label></div>
        <div class="radio"><label><input type="radio" name="PSM_COMMISSION_BASE" value="total"{if $psm_settings.PSM_COMMISSION_BASE == 'total'} checked{/if}> {l s='Todo el pedido, con transporte y sin impuestos' mod='personalsalesmen'}</label></div>
        <p class="help-block">{l s='Se restan los descuentos y las devoluciones con factura por abono. Cambiarlo recalcula también lo anterior.' mod='personalsalesmen'}</p>
      </div>
    </div>
    <div class="form-group">
      <label class="control-label col-lg-4">{l s='Comisión de los comerciales nuevos' mod='personalsalesmen'}</label>
      <div class="col-lg-8"><div class="input-group" style="width:140px"><input type="text" name="PSM_DEFAULT_RATE" value="{$psm_rate|escape:'html':'UTF-8'}" class="form-control" required><span class="input-group-addon">%</span></div></div>
    </div>
    <div class="form-group">
      <label class="control-label col-lg-4">{l s='Estados de pedido que dan comisión' mod='personalsalesmen'}</label>
      <div class="col-lg-8">
        {foreach $psm_order_states as $row}<div class="checkbox"><label><input type="checkbox" name="states[]" value="{$row.id_order_state|intval}"{if in_array($row.id_order_state, $psm_states_on)} checked{/if}> {$row.name|escape:'html':'UTF-8'}</label></div>{/foreach}
        <p class="help-block">{l s='Si no marcas ninguno, valen todos los que PrestaShop considera pagados.' mod='personalsalesmen'}</p>
      </div>
    </div>
  </div>
  <div class="panel">
    <div class="panel-heading"><i class="icon-envelope"></i> {l s='Avisos y datos a la vista' mod='personalsalesmen'}</div>
    {include file='./switch.tpl' name='PSM_EMAIL_NOTIFICATIONS' label=$t_mail help=''}
    {include file='./switch.tpl' name='PSM_SHOW_DASHBOARD' label=$t_dash help=''}
    {include file='./switch.tpl' name='PSM_SHOW_CUSTOMER' label=$t_cust help=$h_cust}
    <div class="panel-footer"><button type="submit" name="psm_save_settings" value="1" class="btn btn-primary pull-right">{l s='Guardar' mod='personalsalesmen'}</button></div>
  </div>
</form>
