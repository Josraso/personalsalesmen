<div class="col-lg-4 col-md-6 col-sm-6 col-xs-12 psm-account">
  <span class="link-item">
    <i class="material-icons">&#xE7FD;</i>
    {l s='Tu comercial' mod='personalsalesmen'}: <strong>{$psm_salesman.name|escape:'html':'UTF-8'}</strong><br>
    <a href="mailto:{$psm_salesman.email|escape:'html':'UTF-8'}">{$psm_salesman.email|escape:'html':'UTF-8'}</a>
    {if $psm_salesman.phone}<br><a href="tel:{$psm_salesman.phone|regex_replace:'/[^0-9+]/':''}">{$psm_salesman.phone|escape:'html':'UTF-8'}</a>{/if}
  </span>
</div>
