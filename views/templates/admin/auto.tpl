<div class="panel">
  <div class="panel-heading"><i class="icon-group"></i> {l s='Grupos de clientes' mod='personalsalesmen'}</div>
  <p>{l s='El comercial lleva a todos los clientes del grupo, también a los que entren después. Si un cliente tiene además un comercial asignado directamente, manda ese.' mod='personalsalesmen'}</p>
  {if $psm_assigned_groups}
    <form method="post" action="{$psm_action|escape:'html':'UTF-8'}">
      <table class="table">
        <thead><tr><th>{l s='Grupo' mod='personalsalesmen'}</th><th>{l s='Comercial' mod='personalsalesmen'}</th><th></th></tr></thead>
        <tbody>
          {foreach $psm_assigned_groups as $row}
            <tr><td>{$row.group_name|escape:'html':'UTF-8'}</td><td>{$row.employee|escape:'html':'UTF-8'}{if $row.is_backup} <span class="label label-info">{l s='Sustituto' mod='personalsalesmen'}</span>{/if}</td>
              <td class="text-right"><button type="submit" name="psm_delete_group" value="{$row.id_assignment|intval}" class="btn btn-default btn-sm"><i class="icon-trash"></i> {l s='Quitar' mod='personalsalesmen'}</button></td></tr>
          {/foreach}
        </tbody>
      </table>
    </form>
  {/if}
  <form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="form-inline">
    <select name="id_group" class="form-control" style="width:auto;display:inline-block" required><option value="">{l s='Grupo' mod='personalsalesmen'}</option>{foreach $psm_groups as $row}<option value="{$row.id_group|intval}">{$row.name|escape:'html':'UTF-8'}</option>{/foreach}</select>
    <select name="id_employee" class="form-control" style="width:auto;display:inline-block" required><option value="">{l s='Comercial' mod='personalsalesmen'}</option>{foreach $psm_employees as $row}<option value="{$row.id_employee|intval}">{$row.name|escape:'html':'UTF-8'}</option>{/foreach}</select>
    <button type="submit" name="psm_add_group" value="1" class="btn btn-primary"><i class="icon-plus"></i> {l s='Asignar grupo' mod='personalsalesmen'}</button>
  </form>
</div>

<div class="panel">
  <div class="panel-heading"><i class="icon-magic"></i> {l s='Reglas para clientes nuevos' mod='personalsalesmen'}</div>
  <p>{l s='Al registrarse, guardar una dirección o hacer un pedido, el cliente que no tenga comercial recibe el de la primera regla que cumpla. Las provincias mandan sobre los países, y los países sobre los grupos.' mod='personalsalesmen'}</p>
  {if $psm_rules}
    <form method="post" action="{$psm_action|escape:'html':'UTF-8'}">
      <table class="table">
        <thead><tr><th>{l s='País' mod='personalsalesmen'}</th><th>{l s='Provincia' mod='personalsalesmen'}</th><th>{l s='Grupo' mod='personalsalesmen'}</th><th>{l s='Comercial' mod='personalsalesmen'}</th><th></th></tr></thead>
        <tbody>
          {foreach $psm_rules as $row}
            <tr><td>{if $row.id_country}{$row.country|escape:'html':'UTF-8'}{else}-{/if}</td><td>{if $row.id_state}{$row.state|escape:'html':'UTF-8'}{else}-{/if}</td><td>{if $row.id_group}{$row.group_name|escape:'html':'UTF-8'}{else}-{/if}</td><td>{$row.employee|escape:'html':'UTF-8'}</td>
              <td class="text-right"><button type="submit" name="psm_delete_rule" value="{$row.id_rule|intval}" class="btn btn-default btn-sm"><i class="icon-trash"></i> {l s='Borrar' mod='personalsalesmen'}</button></td></tr>
          {/foreach}
        </tbody>
      </table>
      <p><button type="submit" name="psm_apply_rules" value="1" class="btn btn-default"><i class="icon-refresh"></i> {l s='Aplicar ahora a los clientes que no tienen comercial' mod='personalsalesmen'}</button></p>
    </form>
  {/if}
  <form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="form-inline">
    <select name="id_country" class="form-control" style="width:auto;display:inline-block"><option value="">{l s='Cualquier país' mod='personalsalesmen'}</option>{foreach $psm_countries as $row}<option value="{$row.id_country|intval}">{$row.name|escape:'html':'UTF-8'}</option>{/foreach}</select>
    <select name="id_state" class="form-control" style="width:auto;display:inline-block"><option value="">{l s='Cualquier provincia' mod='personalsalesmen'}</option>{foreach $psm_states as $row}<option value="{$row.id_state|intval}">{$row.name|escape:'html':'UTF-8'} ({$row.country|escape:'html':'UTF-8'})</option>{/foreach}</select>
    <select name="id_group" class="form-control" style="width:auto;display:inline-block"><option value="">{l s='Cualquier grupo' mod='personalsalesmen'}</option>{foreach $psm_groups as $row}<option value="{$row.id_group|intval}">{$row.name|escape:'html':'UTF-8'}</option>{/foreach}</select>
    <select name="id_employee" class="form-control" style="width:auto;display:inline-block" required><option value="">{l s='Comercial' mod='personalsalesmen'}</option>{foreach $psm_employees as $row}<option value="{$row.id_employee|intval}">{$row.name|escape:'html':'UTF-8'}</option>{/foreach}</select>
    <button type="submit" name="psm_add_rule" value="1" class="btn btn-primary"><i class="icon-plus"></i> {l s='Añadir regla' mod='personalsalesmen'}</button>
  </form>
</div>
