<form method="get" action="{$psm_period_form.action|escape:'html':'UTF-8'}" class="form-inline panel">
  {include file='./hidden.tpl' psm_hidden=$psm_period_form.hidden}
  <label for="psm_period">{l s='Periodo' mod='personalsalesmen'}</label>
  <select name="psm_period" id="psm_period" class="form-control" style="width:auto;display:inline-block">
    {foreach $psm_periods as $key => $label}
      <option value="{$key|escape:'html':'UTF-8'}"{if $key == $psm_period} selected{/if}>{$label|escape:'html':'UTF-8'}</option>
    {/foreach}
  </select>
  <span id="psm_dates"{if $psm_period != 'custom'} style="display:none"{/if}>
    {l s='del' mod='personalsalesmen'} <input type="date" name="psm_from" value="{$psm_from|escape:'html':'UTF-8'}" class="form-control" style="width:auto;display:inline-block">
    {l s='al' mod='personalsalesmen'} <input type="date" name="psm_to" value="{$psm_to|escape:'html':'UTF-8'}" class="form-control" style="width:auto;display:inline-block">
  </span>
  <button type="submit" class="btn btn-primary">{l s='Ver' mod='personalsalesmen'}</button>
  <strong style="margin:0 15px">{$psm_period_label|escape:'html':'UTF-8'}</strong>
  <a class="btn btn-default" href="{$psm_export_url|escape:'html':'UTF-8'}"><i class="icon-download"></i> {l s='Descargar en CSV' mod='personalsalesmen'}</a>
</form>
<script>
  document.getElementById('psm_period').addEventListener('change', function () {
    document.getElementById('psm_dates').style.display = this.value === 'custom' ? '' : 'none';
  });
</script>
