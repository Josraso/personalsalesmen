<?php
/**
 * Correos a los comerciales
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class PsmNotifier
{
    private $module;

    public function __construct($module)
    {
        $this->module = $module;
    }

    public static function price($amount)
    {
        $context = Context::getContext();
        $currency = new Currency((int) Configuration::get('PS_CURRENCY_DEFAULT'));

        return self::format($amount, $currency->iso_code, $context);
    }

    private static function format($amount, $iso, $context)
    {
        $locale = $context->getCurrentLocale() ?: Tools::getContextLocale($context);

        return $locale->formatPrice((float) $amount, $iso);
    }

    private function send($template, $subject, array $vars, array $employee)
    {
        if (!Validate::isEmail($employee['email'])) {
            return false;
        }

        return Mail::Send(
            (int) $employee['id_lang'] ?: (int) Configuration::get('PS_LANG_DEFAULT'),
            $template,
            $subject,
            $vars + ['{employee_name}' => $employee['firstname']],
            $employee['email'],
            $employee['firstname'] . ' ' . $employee['lastname'],
            null,
            null,
            null,
            null,
            _PS_MODULE_DIR_ . $this->module->name . '/mails/',
            false
        );
    }

    /** Enlace sin sesión: el back-office pide entrar o confirmar */
    private function adminUrl($query)
    {
        return Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . PsmSettings::get('PSM_ADMIN_DIR') . '/index.php?' . $query;
    }

    public function sendNewOrder($order)
    {
        $customer = new Customer((int) $order->id_customer);
        $currency = new Currency((int) $order->id_currency);
        $name = trim($customer->firstname . ' ' . $customer->lastname) . ($customer->company ? ' (' . $customer->company . ')' : '');
        foreach (PsmAssignments::getEmployeesOf((int) $order->id_customer) as $employee) {
            $this->send('psm_new_order', sprintf($this->module->l('Pedido nuevo de %s', 'psmnotifier'), trim($customer->firstname . ' ' . $customer->lastname)), [
                '{customer_name}' => Tools::safeOutput($name),
                '{order_id}' => (int) $order->id,
                '{order_reference}' => Tools::safeOutput($order->reference),
                '{order_total}' => self::format($order->total_paid, $currency->iso_code, Context::getContext()),
                '{order_payment}' => Tools::safeOutput($order->payment),
                '{order_link}' => $this->adminUrl('controller=AdminOrders&vieworder=1&id_order=' . (int) $order->id),
            ], $employee);
        }
    }

    /** Aviso periódico de clientes sin comprar. Sale al usar el back-office, sin cron */
    public function maybeSendInactive()
    {
        $every = (int) PsmSettings::get('PSM_INACTIVE_FREQ');
        if (!$every || (int) PsmSettings::get('PSM_INACTIVE_TS') > time() - $every * 86400) {
            return;
        }
        // Se marca antes de enviar: si algo falla, no se repite en cada página
        PsmSettings::set('PSM_INACTIVE_TS', time());
        try {
            $this->sendInactive();
        } catch (Exception $e) {
            PrestaShopLogger::addLog('personalsalesmen: no se pudo enviar el aviso de clientes sin comprar: ' . $e->getMessage(), 2);
        }
    }

    public function sendInactive()
    {
        $days = (int) PsmSettings::get('PSM_INACTIVE_DAYS');
        $sent = 0;
        foreach (PsmAssignments::getSalesmen() as $salesman) {
            if (!$salesman['active']) {
                continue;
            }
            $id = (int) $salesman['id_employee'];
            $total = PsmCommissions::countInactive($id, $days);
            if (!$total) {
                continue;
            }
            $html = '';
            $text = '';
            foreach (PsmCommissions::inactiveCustomers($id, $days, 0, 50) as $row) {
                $name = trim($row['firstname'] . ' ' . $row['lastname']) . ($row['company'] ? ' (' . $row['company'] . ')' : '');
                $date = date('d/m/Y', strtotime($row['last_order']));
                $html .= '<tr><td style="padding:6px;border-bottom:1px solid #ddd">' . Tools::safeOutput($name) . '<br><small>' . Tools::safeOutput($row['email']) . '</small></td>'
                    . '<td style="padding:6px;border-bottom:1px solid #ddd">' . $date . '</td><td style="padding:6px;border-bottom:1px solid #ddd">' . (int) $row['days'] . '</td></tr>';
                $text .= '- ' . $name . ' (' . $row['email'] . '): ' . $date . "\n";
            }
            $employee = new Employee($id);
            $ok = $this->send('psm_inactive', sprintf($this->module->l('%d clientes llevan más de %d días sin comprar', 'psmnotifier'), $total, $days), [
                '{days}' => $days,
                '{total}' => $total,
                '{customers_html}' => $html,
                '{customers_txt}' => $text,
            ], ['id_lang' => $employee->id_lang, 'email' => $employee->email, 'firstname' => $employee->firstname, 'lastname' => $employee->lastname]);
            $sent += $ok ? 1 : 0;
        }

        return $sent;
    }
}
