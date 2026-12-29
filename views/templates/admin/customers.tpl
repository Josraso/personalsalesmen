<form method="get" action="{$psm_form.action|escape:'html':'UTF-8'}" class="panel">
  <div class="panel-heading"><i class="icon-search"></i> {l s='Buscar clientes' mod='personalsalesmen'}</div>
  {include file='./hidden.tpl' psm_hidden=$psm_form.hidden}
  <div class="row">
    <div class="col-lg-3"><input type="text" name="f_q" value="{$psm_filter.q|escape:'html':'UTF-8'}" class="form-control" placeholder="{l s='Nombre, empresa, correo o ID' mod='personalsalesmen'}"></div>
    <div class="col-lg-2"><select name="f_salesman" class="form-control">
      <option value="">{l s='Cualquier comercial' mod='personalsalesmen'}</option>
      <option value="none"{if $psm_filter.salesman === 'none'} selected{/if}>{l s='Sin comercial' mod='personalsalesmen'}</option>
      {foreach $psm_salesmen as $row}<option value="{$row.id_employee|intval}"{if $psm_filter.salesman === (string)$row.id_employee} selected{/if}>{$row.name|escape:'html':'UTF-8'}</option>{/foreach}
    </select></div>
    <div class="col-lg-2"><select name="f_group" class="form-control">
      <option value="">{l s='Cualquier grupo' mod='personalsalesmen'}</option>
      {foreach $psm_groups as $row}<option value="{$row.id_group|intval}"{if $psm_filter.group == $row.id_group} selected{/if}>{$row.name|escape:'html':'UTF-8'}</option>{/foreach}
    </select></div>
    <div class="col-lg-2"><select name="f_country" class="form-control">
      <option value="">{l s='Cualquier país' mod='personalsalesmen'}</option>
      {foreach $psm_countries as $row}<option value="{$row.id_country|intval}"{if $psm_filter.country == $row.id_country} selected{/if}>{$row.name|escape:'html':'UTF-8'}</option>{/foreach}
    </select></div>
    <div class="col-lg-2"><select name="f_state" class="form-control">
      <option value="">{l s='Cualquier provincia' mod='personalsalesmen'}</option>
      {foreach $psm_states as $row}<option value="{$row.id_state|intval}"{if $psm_filter.state == $row.id_state} selected{/if}>{$row.name|escape:'html':'UTF-8'} ({$row.country|escape:'html':'UTF-8'})</option>{/foreach}
    </select></div>
    <div class="col-lg-1"><button type="submit" class="btn btn-primary">{l s='Buscar' mod='personalsalesmen'}</button></div>
  </div>
  <p style="margin-top:8px"><a href="{$psm_clear|escape:'html':'UTF-8'}">{l s='Quitar filtros' mod='personalsalesmen'}</a></p>
</form>

<form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="panel">
  <div class="panel-heading"><i class="icon-group"></i> {l s='Clientes' mod='personalsalesmen'} <span class="badge">{$psm_pagination.total|intval}</span></div>
  {if $psm_rows}
    <div class="form-inline">
      <select name="assign_to" class="form-control" style="width:auto;display:inline-block" required>
        <option value="">{l s='Asignar a…' mod='personalsalesmen'}</option>
        {foreach $psm_employees as $row}<option value="{$row.id_employee|intval}">{$row.name|escape:'html':'UTF-8'}</option>{/foreach}
        <option value="0">{l s='Quitar el comercial' mod='personalsalesmen'}</option>
      </select>
      <button type="submit" name="psm_assign" value="1" class="btn btn-primary">{l s='Aplicar' mod='personalsalesmen'}</button>
      <label style="margin-left:15px"><input type="checkbox" name="assign_all" value="1" id="psm_assign_all"> {l s='A todos los clientes encontrados, no solo a los marcados' mod='personalsalesmen'} ({$psm_pagination.total|intval})</label>
    </div>
    <div class="table-responsive">
      <table class="table">
        <thead><tr><th><input type="checkbox" id="psm_check_all" title="{l s='Marcar todos' mod='personalsalesmen'}"></th><th>ID</th><th>{l s='Cliente' mod='personalsalesmen'}</th><th>{l s='Empresa' mod='personalsalesmen'}</th><th>{l s='Correo' mod='personalsalesmen'}</th><th>{l s='Comercial' mod='personalsalesmen'}</th></tr></thead>
        <tbody>
          {foreach $psm_rows as $row}
            <tr>
              <td><input type="checkbox" name="customers[]" value="{$row.id_customer|intval}" class="psm-check"></td>
              <td>{$row.id_customer|intval}</td>
              <td><a href="{$row.url|escape:'html':'UTF-8'}">{$row.firstname|escape:'html':'UTF-8'} {$row.lastname|escape:'html':'UTF-8'}</a></td>
              <td>{$row.company|escape:'html':'UTF-8'}</td>
              <td>{$row.email|escape:'html':'UTF-8'}</td>
              <td>{if $row.salesman}{$row.salesman|escape:'html':'UTF-8'}{else}<span class="text-muted">{l s='Sin comercial' mod='personalsalesmen'}</span>{/if}</td>
            </tr>
          {/foreach}
        </tbody>
      </table>
    </div>
    {include file='./pagination.tpl'}
    <script>
      document.getElementById('psm_check_all').addEventListener('change', function () {
        var boxes = document.querySelectorAll('.psm-check');
        for (var i = 0; i < boxes.length; i++) { boxes[i].checked = this.checked; }
      });
    </script>
  {else}
    <p class="help-block">{l s='Ningún cliente coincide con la búsqueda.' mod='personalsalesmen'}</p>
  {/if}
</form>

<div class="row">
  <div class="col-lg-6">
    <form method="post" action="{$psm_action|escape:'html':'UTF-8'}" enctype="multipart/form-data" class="panel">
      <div class="panel-heading"><i class="icon-upload"></i> {l s='Asignar desde un CSV' mod='personalsalesmen'}</div>
      <p>{l s='Dos columnas: el cliente y su comercial, cada uno por su correo o por su ID. La primera fila puede ser la cabecera.' mod='personalsalesmen'}</p>
      <pre>cliente;comercial
maria@ejemplo.com;juan@tutienda.com
125;juan@tutienda.com</pre>
      <input type="file" name="csv" accept=".csv,.txt" required>
      <div class="panel-footer"><button type="submit" name="psm_import" value="1" class="btn btn-primary">{l s='Importar' mod='personalsalesmen'}</button></div>
    </form>
  </div>
  <div class="col-lg-6">
    <form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="panel">
      <div class="panel-heading"><i class="icon-exchange"></i> {l s='Pasar la cartera de un comercial a otro' mod='personalsalesmen'}</div>
      <div class="form-inline">
        {l s='De' mod='personalsalesmen'} <select name="from_employee" class="form-control" style="width:auto;display:inline-block" required><option value=""></option>{foreach $psm_salesmen as $row}<option value="{$row.id_employee|intval}">{$row.name|escape:'html':'UTF-8'}</option>{/foreach}</select>
        {l s='a' mod='personalsalesmen'} <select name="to_employee" class="form-control" style="width:auto;display:inline-block" required><option value=""></option>{foreach $psm_employees as $row}<option value="{$row.id_employee|intval}">{$row.name|escape:'html':'UTF-8'}</option>{/foreach}</select>
      </div>
      <p style="margin-top:10px"><label><input type="radio" name="mode" value="move" checked> {l s='Definitivo (baja o cambio de zona): los clientes pasan al nuevo, que cobrará las ventas nuevas.' mod='personalsalesmen'}</label></p>
      <p><label><input type="radio" name="mode" value="backup"> {l s='Sustitución (vacaciones): el sustituto ve y atiende a los clientes, pero sigue cobrando el titular.' mod='personalsalesmen'}</label></p>
      <div class="panel-footer"><button type="submit" name="psm_transfer" value="1" class="btn btn-primary" onclick="return confirm('{l s='¿Aplicar a toda la cartera?' mod='personalsalesmen' js=1}');">{l s='Aplicar' mod='personalsalesmen'}</button></div>
    </form>
    {if $psm_backups}
      <form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="panel">
        <div class="panel-heading">{l s='Sustituciones en marcha' mod='personalsalesmen'}</div>
        {foreach $psm_backups as $row}
          <p>{$row.employee|escape:'html':'UTF-8'} ({$row.total|intval}) <button type="submit" name="psm_end_backup" value="{$row.id_employee|intval}" class="btn btn-default btn-sm">{l s='Terminar' mod='personalsalesmen'}</button></p>
        {/foreach}
      </form>
    {/if}
  </div>
</div>
