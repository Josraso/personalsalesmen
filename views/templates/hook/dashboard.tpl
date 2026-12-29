<section class="panel widget">
  <header class="panel-heading"><i class="icon-user"></i> {l s='Mis ventas de este mes' mod='personalsalesmen'}</header>
  <ul class="data_list">
    <li><span class="data_label">{l s='Pedidos' mod='personalsalesmen'}</span> <span class="data_value size_md">{$psm_s.orders|intval}</span></li>
    <li><span class="data_label">{l s='Ventas sin impuestos' mod='personalsalesmen'}</span> <span class="data_value size_md">{$psm_s.sales_f|escape:'html':'UTF-8'}</span></li>
    <li><span class="data_label">{l s='Comisión' mod='personalsalesmen'} ({$psm_s.commission_rate|floatval|replace:'.':','} %)</span> <span class="data_value size_md">{$psm_s.commission_f|escape:'html':'UTF-8'}</span></li>
    <li><span class="data_label">{l s='Pendiente de cobrar al cliente' mod='personalsalesmen'}</span> <span class="data_value size_md">{$psm_s.pending_commission_f|escape:'html':'UTF-8'}</span></li>
    <li><span class="data_label">{l s='Comisión que te queda por recibir' mod='personalsalesmen'}</span> <span class="data_value size_md">{$psm_s.due_f|escape:'html':'UTF-8'}</span></li>
  </ul>
</section>
