<form method="post" action="{$psm_action|escape:'html':'UTF-8'}" class="form-horizontal panel">
  <div class="panel-heading"><i class="icon-user"></i> {l s='Perfil Comercial' mod='personalsalesmen'}</div>
  {if $psm_profile_id}
    <p>{l s='El módulo ha creado el perfil «Comercial (sus clientes)». Quien lo tiene entra directamente en «Mis ventas» y solo ve a sus clientes. Se da y se quita en la ficha de cada comercial.' mod='personalsalesmen'}</p>
    <div class="form-group">
      <label class="control-label col-lg-4">{l s='Qué puede hacer un comercial' mod='personalsalesmen'}</label>
      <div class="col-lg-8">
        {foreach $psm_areas as $key => $label}<div class="checkbox"><label><input type="checkbox" name="areas[]" value="{$key|escape:'html':'UTF-8'}"{if in_array($key, $psm_areas_on)} checked{/if}> {$label|escape:'html':'UTF-8'}</label></div>{/foreach}
      </div>
    </div>
    {if $psm_menus}
      <div class="form-group">
        <label class="control-label col-lg-4">{l s='Menús de otros módulos que puede usar' mod='personalsalesmen'}</label>
        <div class="col-lg-8">
          <div style="max-height:220px;overflow:auto">
            {foreach $psm_menus as $menu}<div class="checkbox"><label><input type="checkbox" name="menus[]" value="{$menu.class_name|escape:'html':'UTF-8'}"{if $menu.on} checked{/if}> {$menu.name|escape:'html':'UTF-8'} <small class="text-muted">({$menu.module|escape:'html':'UTF-8'})</small></label></div>{/foreach}
          </div>
          <p class="help-block">{l s='Esas páginas no se limitan a sus clientes: marca solo las que no enseñen datos de otros.' mod='personalsalesmen'}</p>
        </div>
      </div>
    {/if}
    <div class="panel-footer">
      <button type="submit" name="psm_save_profile" value="1" class="btn btn-primary pull-right">{l s='Guardar permisos' mod='personalsalesmen'}</button>
      <button type="submit" name="psm_undo_profile" value="1" class="btn btn-default" onclick="return confirm('{l s='¿Quitar el perfil Comercial y devolver a cada empleado el que tenía?' mod='personalsalesmen' js=1}');"><i class="icon-undo"></i> {l s='Quitar el perfil y dejar a todos como estaban' mod='personalsalesmen'}</button>
    </div>
  {else}
    <p>{l s='El perfil Comercial está quitado. Si lo creas, el módulo le pone los permisos justos y tú solo decides a quién dárselo.' mod='personalsalesmen'}</p>
    <div class="panel-footer"><button type="submit" name="psm_create_profile" value="1" class="btn btn-primary pull-right">{l s='Crear el perfil Comercial' mod='personalsalesmen'}</button></div>
  {/if}
</form>
