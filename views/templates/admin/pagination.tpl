{if $psm_pagination.pages > 1}
  <p class="text-center">
    {if $psm_pagination.prev}<a class="btn btn-default" href="{$psm_pagination.prev|escape:'html':'UTF-8'}"><i class="icon-chevron-left"></i> {l s='Anterior' mod='personalsalesmen'}</a>{/if}
    &nbsp;{l s='Página' mod='personalsalesmen'} {$psm_pagination.page|intval} / {$psm_pagination.pages|intval}&nbsp;
    {if $psm_pagination.next}<a class="btn btn-default" href="{$psm_pagination.next|escape:'html':'UTF-8'}">{l s='Siguiente' mod='personalsalesmen'} <i class="icon-chevron-right"></i></a>{/if}
  </p>
{/if}
