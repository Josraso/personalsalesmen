<ul class="nav nav-tabs" style="margin-bottom:15px">
  {foreach $psm_tabs as $tab}
    <li{if $tab.active} class="active"{/if}><a href="{$tab.url|escape:'html':'UTF-8'}">{$tab.label|escape:'html':'UTF-8'}</a></li>
  {/foreach}
</ul>
