<?php
/**
 * Pantallas del back-office: configuración, fichas de cliente y pedido, y panel de control
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class PsmBackoffice
{
    const PER_PAGE = 50;

    private $module;
    private $context;
    private $tab = 'summary';
    private $messages = '';

    /** Comercial que mira sus propios datos: 0 en la configuración */
    private $own = 0;

    public function __construct($module)
    {
        $this->module = $module;
        $this->context = Context::getContext();
    }

    private function l($text)
    {
        return $this->module->l($text, 'psmbackoffice');
    }

    public function getTab()
    {
        return $this->tab;
    }

    private function url(array $params = [])
    {
        $params = array_merge(['psm_tab' => $this->tab], $params);
        if ($this->own) {
            $url = $this->context->link->getAdminLink(PsmProfile::TAB);

            return $url . (strpos($url, '?') === false ? '?' : '&') . http_build_query($params);
        }

        return $this->module->getModuleUrl($params);
    }

    public function run()
    {
        $tabs = [
            'summary' => $this->l('Comerciales y comisiones'),
            'customers' => $this->l('Asignar clientes'),
            'auto' => $this->l('Grupos y reglas'),
            'inactive' => $this->l('Clientes sin comprar'),
            'settings' => $this->l('Ajustes'),
            'help' => $this->l('Ayuda'),
        ];
        $tab = (string) Tools::getValue('psm_tab', 'summary');
        $this->tab = isset($tabs[$tab]) ? $tab : 'summary';

        $this->process();

        $links = [];
        foreach ($tabs as $key => $label) {
            $links[] = ['label' => $label, 'url' => $this->module->getModuleUrl(['psm_tab' => $key]), 'active' => $key === $this->tab];
        }
        $method = 'render' . Tools::ucfirst($this->tab);
        $content = $this->$method();

        return $this->messages
            . (!PsmSettings::getIds('PSM_RESTRICTED_PROFILES') && $this->tab !== 'settings'
                ? $this->module->displayWarning($this->l('Ningún perfil está restringido todavía: todos los empleados ven todos los clientes y pedidos. Elige los perfiles en la pestaña Ajustes.')) : '')
            . $this->module->renderTpl('admin/tabs.tpl', ['psm_tabs' => $links])
            . $content;
    }

    /** «Mis ventas»: solo lectura y siempre con los datos del propio empleado, diga lo que diga la dirección */
    public function runOwn($idEmployee)
    {
        if (!PsmAssignments::isSalesman($idEmployee)) {
            return $this->module->displayWarning($this->l('Esta página es para los comerciales. Un administrador puede añadirte en Módulos > Comerciales > Configurar.'));
        }
        $this->own = (int) $idEmployee;
        $this->tab = Tools::getValue('psm_tab') === 'inactive' ? 'inactive' : 'summary';
        if (Tools::getValue('psm_export')) {
            $this->export();
        }
        $links = [];
        foreach (['summary' => $this->l('Mis ventas y comisión'), 'inactive' => $this->l('Mis clientes sin comprar')] as $key => $label) {
            $links[] = ['label' => $label, 'url' => $this->url(['psm_tab' => $key]), 'active' => $key === $this->tab];
        }

        return $this->module->renderTpl('admin/tabs.tpl', ['psm_tabs' => $links])
            . ($this->tab === 'inactive' ? $this->renderInactive() : $this->renderSalesman($this->own));
    }

    private function employeeId()
    {
        return $this->own ?: (int) Tools::getValue('psm_employee');
    }

    /* ------------------------------------------------------------------ */
    /* Acciones                                                            */
    /* ------------------------------------------------------------------ */

    private function ok($text)
    {
        $this->messages .= $this->module->displayConfirmation($text);
    }

    private function error($text)
    {
        $this->messages .= $this->module->displayError($text);
    }

    private function result($ok, $text)
    {
        $ok ? $this->ok($text) : $this->error(sprintf($this->l('No se ha podido guardar. La base de datos ha respondido: %s'), Tools::safeOutput(Db::getInstance()->getMsgError() ?: $this->l('sin detalle'))));
    }

    private function process()
    {
        if (Tools::getValue('psm_export')) {
            $this->export();
        }
        $actions = [
            'psm_add_salesman' => 'processAddSalesman',
            'psm_new_salesman' => 'processNewSalesman',
            'psm_give_profile' => 'processGiveProfile',
            'psm_take_profile' => 'processTakeProfile',
            'psm_save_profile' => 'processSaveProfile',
            'psm_create_profile' => 'processCreateProfile',
            'psm_undo_profile' => 'processUndoProfile',
            'psm_remove_salesman' => 'processRemoveSalesman',
            'psm_save_salesman' => 'processSaveSalesman',
            'psm_add_payment' => 'processAddPayment',
            'psm_delete_payment' => 'processDeletePayment',
            'psm_old_orders' => 'processOldOrders',
            'psm_assign' => 'processAssign',
            'psm_import' => 'processImport',
            'psm_transfer' => 'processTransfer',
            'psm_end_backup' => 'processEndBackup',
            'psm_add_group' => 'processAddGroup',
            'psm_delete_group' => 'processDeleteGroup',
            'psm_add_rule' => 'processAddRule',
            'psm_delete_rule' => 'processDeleteRule',
            'psm_apply_rules' => 'processApplyRules',
            'psm_save_inactive' => 'processSaveInactive',
            'psm_send_inactive' => 'processSendInactive',
            'psm_save_settings' => 'processSaveSettings',
        ];
        foreach ($actions as $name => $method) {
            // Solo por POST: ningún enlace puede cambiar nada
            if (isset($_POST[$name])) {
                $this->$method();
            }
        }
    }

    private function validEmployee($id)
    {
        if (!Validate::isLoadedObject(new Employee((int) $id))) {
            $this->error($this->l('Elige un empleado.'));

            return false;
        }

        return true;
    }

    /** Acepta coma o punto. Devuelve null si no es un número */
    private static function number($value)
    {
        $value = str_replace([' ', '%', '€'], '', trim((string) $value));
        if (strpos($value, ',') !== false) {
            $value = str_replace(',', '.', str_replace('.', '', $value));
        }

        return is_numeric($value) ? (float) $value : null;
    }

    private static function isDate($value)
    {
        return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $value) && Validate::isDate($value);
    }

    private function readRate($name)
    {
        $rate = self::number(Tools::getValue($name));
        if ($rate === null || $rate < 0 || $rate > 100) {
            $this->error($this->l('La comisión debe ser un número entre 0 y 100.'));

            return null;
        }

        return $rate;
    }

    private function processAddSalesman()
    {
        $id = (int) Tools::getValue('id_employee');
        if (!$this->validEmployee($id)) {
            return;
        }
        $this->result(PsmAssignments::addSalesman($id), $this->l('Comercial añadido. Ponle su comisión en «Ver ficha» y asígnale clientes.'));
        if (Tools::getValue('with_profile')) {
            $this->giveProfile($id);
        }
        PsmProfile::grantOwnPages();
    }

    private function giveProfile($id)
    {
        if ((int) (new Employee($id))->id_profile === (int) _PS_ADMIN_PROFILE_) {
            $this->messages .= $this->module->displayWarning($this->l('Es SuperAdmin, así que se le deja su perfil y sigue viéndolo todo.'));
        } elseif (!PsmProfile::getId()) {
            $this->error($this->l('El perfil Comercial no existe. Créalo en la pestaña Ajustes.'));
        } else {
            $this->result(PsmProfile::giveTo($id), $this->l('Ya tiene el perfil Comercial: al entrar verá «Mis ventas» y solo a sus clientes.'));
        }
    }

    private function processGiveProfile()
    {
        $id = (int) Tools::getValue('psm_employee');
        if ($this->validEmployee($id)) {
            $this->giveProfile($id);
        }
    }

    private function processTakeProfile()
    {
        PsmProfile::takeFrom((int) Tools::getValue('psm_employee'))
            ? $this->ok($this->l('Ha vuelto al perfil que tenía. Sigue en la lista de comerciales con sus ventas.'))
            : $this->error($this->l('No tenía otro perfil antes. Cámbiaselo en Parámetros avanzados > Equipo.'));
    }

    private function processNewSalesman()
    {
        $result = PsmProfile::createEmployee(
            trim((string) Tools::getValue('new_firstname')),
            trim((string) Tools::getValue('new_lastname')),
            trim((string) Tools::getValue('new_email')),
            (string) Tools::getValue('new_password')
        );
        $result === true
            ? $this->ok($this->l('Comercial creado. Ya puede entrar en el back-office con su correo y su contraseña. Ponle su comisión en «Ver ficha» y asígnale clientes.'))
            : $this->error(Tools::safeOutput($result));
    }

    private function processSaveProfile()
    {
        $this->result(PsmProfile::savePermissions(Tools::getValue('areas', []), Tools::getValue('menus', [])), $this->l('Permisos del perfil Comercial guardados.'));
    }

    private function processCreateProfile()
    {
        $this->result(PsmProfile::create() && PsmProfile::grantOwnPages(), $this->l('Perfil Comercial creado. Dáselo a cada comercial desde su ficha.'));
    }

    private function processUndoProfile()
    {
        $left = PsmProfile::undo();
        $this->ok($this->l('Cada empleado ha vuelto al perfil que tenía. Las carteras, las ventas y las comisiones no se han tocado.'));
        if ($left) {
            $this->messages .= $this->module->displayWarning(sprintf(
                $this->l('No tenían otro perfil antes, así que siguen en el de Comercial, que ya no tiene ningún permiso: %s. Cámbiales el perfil o bórralos en Parámetros avanzados > Equipo.'),
                Tools::safeOutput(implode(', ', $left))
            ));
        }
    }

    private function processRemoveSalesman()
    {
        if (PsmAssignments::removeSalesman((int) Tools::getValue('psm_employee'))) {
            unset($_GET['psm_employee'], $_POST['psm_employee']);
            $this->ok($this->l('Comercial quitado de la lista. Si le habías dado el perfil Comercial, ha vuelto al que tenía.'));
        } else {
            $this->error($this->l('No se puede quitar porque tiene ventas o pagos apuntados. Pasa su cartera a otro comercial: su historial se conserva.'));
        }
    }

    private function processSaveSalesman()
    {
        $id = (int) Tools::getValue('psm_employee');
        $rate = $this->readRate('commission_rate');
        if ($rate === null || !PsmAssignments::isSalesman($id)) {
            return;
        }
        $ok = PsmAssignments::saveSalesman($id, $rate, trim((string) Tools::getValue('phone')), Tools::getValue('show_to_customer'));
        $from = (string) Tools::getValue('apply_from');
        if ($ok && $from !== '') {
            if (!self::isDate($from)) {
                $this->error($this->l('La fecha desde la que aplicar la comisión no es válida.'));

                return;
            }
            $ok = PsmCommissions::applyRateFrom($id, $rate, $from);
        }
        $this->result($ok, $from !== '' ? $this->l('Datos guardados y comisión aplicada también a los pedidos desde esa fecha.')
            : $this->l('Datos guardados. La comisión se aplicará a los pedidos nuevos.'));
    }

    private function processAddPayment()
    {
        $id = (int) Tools::getValue('psm_employee');
        $amount = self::number(Tools::getValue('amount'));
        $date = (string) Tools::getValue('date_payment');
        if ($amount === null || round($amount, 2) == 0.0) {
            $this->error($this->l('Escribe el importe pagado.'));
        } elseif (!self::isDate($date)) {
            $this->error($this->l('La fecha del pago no es válida.'));
        } elseif (PsmAssignments::isSalesman($id)) {
            $this->result(
                PsmCommissions::addPayment($id, $amount, $date, trim((string) Tools::getValue('note')), (int) $this->context->employee->id),
                sprintf($this->l('Pago de %s apuntado.'), PsmNotifier::price($amount))
            );
        }
    }

    private function processDeletePayment()
    {
        $this->result(PsmCommissions::deletePayment((int) Tools::getValue('psm_delete_payment'), (int) Tools::getValue('psm_employee')), $this->l('Pago borrado.'));
    }

    private function processOldOrders()
    {
        $from = (string) Tools::getValue('old_from');
        if (!self::isDate($from)) {
            $this->error($this->l('Elige desde qué fecha.'));

            return;
        }
        $total = PsmCommissions::attachOldOrders($from);
        $this->result($total !== false, sprintf($this->l('%d pedidos anteriores apuntados a su comercial.'), (int) $total));
    }

    private function processAssign()
    {
        $id = (int) Tools::getValue('assign_to');
        if (Tools::getValue('assign_to') === '' || ($id && !$this->validEmployee($id))) {
            $this->error($this->l('Elige a qué comercial quieres asignar los clientes.'));

            return;
        }
        $ids = Tools::getValue('assign_all') ? PsmAssignments::searchIds($this->customerFilter()) : Tools::getValue('customers');
        if (!is_array($ids) || !$ids) {
            $this->error($this->l('No has marcado ningún cliente.'));

            return;
        }
        $total = PsmAssignments::setOwner($ids, $id);
        $this->result($total !== false, $id ? sprintf($this->l('%d clientes asignados.'), (int) $total) : sprintf($this->l('%d clientes sin comercial directo.'), (int) $total));
    }

    private function processImport()
    {
        if (empty($_FILES['csv']['tmp_name']) || !is_uploaded_file($_FILES['csv']['tmp_name'])) {
            $this->error($this->l('Elige un archivo CSV. Si lo has elegido, puede que supere el tamaño máximo de subida del servidor.'));

            return;
        }
        $result = PsmAssignments::importCsv($_FILES['csv']['tmp_name']);
        if ($result['ok']) {
            $this->ok(sprintf($this->l('%d clientes asignados desde el archivo.'), $result['ok']));
        }
        if ($result['errors']) {
            $total = count($result['errors']);
            $lines = array_map(['Tools', 'safeOutput'], array_slice($result['errors'], 0, 20));
            $this->error(sprintf($this->l('%d líneas con problemas:'), $total) . '<br>' . implode('<br>', $lines) . ($total > 20 ? '<br>…' : ''));
        } elseif (!$result['ok']) {
            $this->error($this->l('El archivo no tiene ninguna línea con cliente y comercial.'));
        }
    }

    private function processTransfer()
    {
        $from = (int) Tools::getValue('from_employee');
        $to = (int) Tools::getValue('to_employee');
        if ($from === $to) {
            $this->error($this->l('Elige dos comerciales distintos.'));
        } elseif (PsmAssignments::isSalesman($from) && $this->validEmployee($to)) {
            if (Tools::getValue('mode') === 'backup') {
                $this->result(PsmAssignments::addBackup($from, $to), $this->l('Sustitución activada: ve toda la cartera y el titular sigue cobrando la comisión.'));
            } else {
                $this->result(PsmAssignments::transfer($from, $to), $this->l('Cartera traspasada. Las ventas anteriores siguen siendo de quien las hizo.'));
            }
        }
    }

    private function processEndBackup()
    {
        $this->result(PsmAssignments::endBackup((int) Tools::getValue('psm_end_backup')), $this->l('Sustitución terminada.'));
    }

    private function processAddGroup()
    {
        $idGroup = (int) Tools::getValue('id_group');
        if (!Validate::isLoadedObject(new Group($idGroup))) {
            $this->error($this->l('Elige un grupo de clientes.'));
        } elseif ($this->validEmployee((int) Tools::getValue('id_employee'))) {
            $this->result(PsmAssignments::addGroup($idGroup, (int) Tools::getValue('id_employee')), $this->l('Grupo asignado.'));
        }
    }

    private function processDeleteGroup()
    {
        $this->result(PsmAssignments::deleteAssignment((int) Tools::getValue('psm_delete_group')), $this->l('Grupo quitado.'));
    }

    private function processAddRule()
    {
        $country = (int) Tools::getValue('id_country');
        $state = (int) Tools::getValue('id_state');
        $group = (int) Tools::getValue('id_group');
        if (!$country && !$state && !$group) {
            $this->error($this->l('Elige al menos un país, una provincia o un grupo.'));
        } elseif ($this->validEmployee((int) Tools::getValue('id_employee'))) {
            $this->result(PsmAssignments::addRule((int) Tools::getValue('id_employee'), $country, $state, $group), $this->l('Regla añadida.'));
        }
    }

    private function processDeleteRule()
    {
        $this->result(PsmAssignments::deleteRule((int) Tools::getValue('psm_delete_rule')), $this->l('Regla borrada.'));
    }

    private function processApplyRules()
    {
        $this->ok(sprintf($this->l('%d clientes que no tenían comercial ya lo tienen.'), PsmAssignments::applyRules()));
    }

    private function processSaveInactive()
    {
        PsmSettings::set('PSM_INACTIVE_DAYS', max(1, (int) Tools::getValue('days')));
        $freq = (int) Tools::getValue('freq');
        PsmSettings::set('PSM_INACTIVE_FREQ', in_array($freq, [0, 7, 30], true) ? $freq : 0);
        // El primer correo sale cuando pase el plazo elegido, no al guardar
        PsmSettings::set('PSM_INACTIVE_TS', time());
        $this->ok($this->l('Aviso guardado.'));
    }

    private function processSendInactive()
    {
        $sent = (new PsmNotifier($this->module))->sendInactive();
        $sent ? $this->ok(sprintf($this->l('Aviso enviado a %d comerciales.'), $sent))
            : $this->error($this->l('No se ha enviado ningún correo: ningún comercial activo tiene clientes sin comprar, o PrestaShop no ha podido enviarlo (mira Parámetros avanzados > Correo electrónico).'));
    }

    private function processSaveSettings()
    {
        $rate = $this->readRate('PSM_DEFAULT_RATE');
        if ($rate === null) {
            return;
        }
        $restricted = array_diff(array_map('intval', (array) Tools::getValue('restricted', [])), [(int) _PS_ADMIN_PROFILE_]);
        if (PsmProfile::getId()) {
            $restricted[] = PsmProfile::getId();
        }
        $managers = array_diff(array_map('intval', (array) Tools::getValue('managers', [])), $restricted);
        PsmSettings::setIds('PSM_RESTRICTED_PROFILES', $restricted);
        PsmSettings::setIds('PSM_MANAGER_PROFILES', $managers);
        PsmSettings::setIds('PSM_COMMISSION_STATES', Tools::getValue('states', []));
        PsmSettings::set('PSM_COMMISSION_BASE', Tools::getValue('PSM_COMMISSION_BASE') === 'total' ? 'total' : 'products');
        PsmSettings::set('PSM_DEFAULT_RATE', $rate);
        foreach (['PSM_BLOCK_STATS', 'PSM_EMAIL_NOTIFICATIONS', 'PSM_SHOW_DASHBOARD', 'PSM_SHOW_CUSTOMER'] as $key) {
            PsmSettings::set($key, (int) (bool) Tools::getValue($key));
        }
        PsmProfile::grantOwnPages();
        $this->ok($this->l('Ajustes guardados.'));
    }

    /* ------------------------------------------------------------------ */
    /* Datos comunes                                                       */
    /* ------------------------------------------------------------------ */

    private function employees()
    {
        return Db::getInstance()->executeS('SELECT id_employee, CONCAT(firstname, \' \', lastname) AS name, email FROM `' . _DB_PREFIX_ . 'employee`
            WHERE active = 1 ORDER BY firstname, lastname') ?: [];
    }

    private function countries()
    {
        return Db::getInstance()->executeS('SELECT c.id_country, cl.name FROM `' . _DB_PREFIX_ . 'country` c
            INNER JOIN `' . _DB_PREFIX_ . 'country_lang` cl ON cl.id_country = c.id_country AND cl.id_lang = ' . (int) $this->context->language->id . '
            WHERE c.active = 1 ORDER BY cl.name') ?: [];
    }

    private function states()
    {
        return Db::getInstance()->executeS('SELECT s.id_state, s.id_country, s.name, cl.name AS country FROM `' . _DB_PREFIX_ . 'state` s
            INNER JOIN `' . _DB_PREFIX_ . 'country` c ON c.id_country = s.id_country AND c.active = 1
            INNER JOIN `' . _DB_PREFIX_ . 'country_lang` cl ON cl.id_country = s.id_country AND cl.id_lang = ' . (int) $this->context->language->id . '
            WHERE s.active = 1 ORDER BY cl.name, s.name') ?: [];
    }

    /** Periodo elegido: [clave, desde, hasta] */
    private function period()
    {
        $key = (string) Tools::getValue('psm_period', 'month');
        $year = (int) date('Y');
        $quarter = (int) floor(((int) date('n') - 1) / 3) * 3 + 1;
        switch ($key) {
            case 'last_month':
                $first = strtotime(date('Y-m-01') . ' -1 month');

                return [$key, date('Y-m-01', $first), date('Y-m-t', $first)];
            case 'quarter':
                return [$key, sprintf('%d-%02d-01', $year, $quarter), date('Y-m-d')];
            case 'year':
                return [$key, $year . '-01-01', date('Y-m-d')];
            case 'last_year':
                return [$key, ($year - 1) . '-01-01', ($year - 1) . '-12-31'];
            case 'all':
                return [$key, '', ''];
            case 'custom':
                $from = (string) Tools::getValue('psm_from');
                $to = (string) Tools::getValue('psm_to');

                return [$key, self::isDate($from) ? $from : '', self::isDate($to) ? $to : ''];
        }

        return ['month', date('Y-m-01'), date('Y-m-d')];
    }

    private function periodVars(array $keep = [])
    {
        list($key, $from, $to) = $this->period();
        $label = $from || $to
            ? ($from ? date('d/m/Y', strtotime($from)) : '…') . ' - ' . ($to ? date('d/m/Y', strtotime($to)) : $this->l('hoy'))
            : $this->l('Desde siempre');

        return [
            'psm_period' => $key,
            'psm_from' => $from,
            'psm_to' => $to,
            'psm_period_label' => $label,
            'psm_periods' => [
                'month' => $this->l('Este mes'),
                'last_month' => $this->l('Mes pasado'),
                'quarter' => $this->l('Este trimestre'),
                'year' => $this->l('Este año'),
                'last_year' => $this->l('Año pasado'),
                'all' => $this->l('Desde siempre'),
                'custom' => $this->l('Entre dos fechas'),
            ],
            'psm_period_form' => $this->getForm($keep),
            'psm_export_url' => $this->url($keep + ['psm_period' => $key, 'psm_from' => $from, 'psm_to' => $to, 'psm_export' => 1]),
        ];
    }

    /** Formulario GET: la query del action se pierde, así que sus datos van como campos ocultos */
    private function getForm(array $params = [])
    {
        $parts = explode('?', $this->url($params), 2);
        parse_str(isset($parts[1]) ? $parts[1] : '', $hidden);

        return ['action' => $parts[0], 'hidden' => $hidden];
    }

    private function money(array $rows, array $keys)
    {
        foreach ($rows as &$row) {
            foreach ($keys as $key) {
                $row[$key . '_f'] = PsmNotifier::price($row[$key]);
            }
        }

        return $rows;
    }

    private function orderRows(array $rows)
    {
        foreach ($rows as &$row) {
            $row['date_f'] = date('d/m/Y', strtotime($row['date_add']));
            $row['url'] = $this->context->link->getAdminLink('AdminOrders', true, [], ['id_order' => (int) $row['id_order'], 'vieworder' => 1]);
        }

        return $this->money($rows, ['base', 'commission']);
    }

    private function customerUrl($idCustomer)
    {
        return $this->context->link->getAdminLink('AdminCustomers', true, [], ['id_customer' => (int) $idCustomer, 'viewcustomer' => 1]);
    }

    private function pagination($total, $perPage, array $params)
    {
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($pages, max(1, (int) Tools::getValue('psm_page', 1)));

        return [
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'prev' => $page > 1 ? $this->url($params + ['psm_page' => $page - 1]) : '',
            'next' => $page < $pages ? $this->url($params + ['psm_page' => $page + 1]) : '',
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Pestañas                                                            */
    /* ------------------------------------------------------------------ */

    private function renderSummary()
    {
        $id = (int) Tools::getValue('psm_employee');
        if ($id && PsmAssignments::isSalesman($id)) {
            return $this->renderSalesman($id);
        }
        list(, $from, $to) = $this->period();
        $keys = ['sales', 'commission', 'pending_commission', 'total_commission', 'paid', 'due'];
        $rows = PsmCommissions::summary($from, $to);
        $total = array_fill_keys(array_merge($keys, ['customers', 'orders']), 0);
        $period = $this->period();
        foreach ($rows as &$row) {
            foreach ($total as $key => $value) {
                $total[$key] = $value + $row[$key];
            }
            $row['access'] = $this->accessLabel($row);
            $row['url'] = $this->url(['psm_employee' => (int) $row['id_employee'], 'psm_period' => $period[0], 'psm_from' => $from, 'psm_to' => $to]);
        }
        unset($row);
        $total = $this->money([$total], $keys);

        return $this->module->renderTpl('admin/summary.tpl', $this->periodVars() + [
            'psm_rows' => $this->money($rows, $keys),
            'psm_total' => $total[0],
            'psm_action' => $this->url(),
            'psm_employees' => $this->employees(),
            'psm_profile_id' => PsmProfile::getId(),
            'psm_old_from' => date('Y') . '-01-01',
        ]);
    }

    private function renderSalesman($id)
    {
        list($period, $from, $to) = $this->period();
        $keep = $this->own ? [] : ['psm_employee' => $id];
        $params = $keep + ['psm_period' => $period, 'psm_from' => $from, 'psm_to' => $to];
        $summary = $this->money(PsmCommissions::summary($from, $to, $id), ['sales', 'average', 'commission', 'pending_commission', 'total_commission', 'paid', 'due']);
        $pagination = $this->pagination(PsmCommissions::countOrders($id, $from, $to), self::PER_PAGE, $params);
        $payments = PsmCommissions::payments($id);
        foreach ($payments as &$payment) {
            $payment['date_f'] = date('d/m/Y', strtotime($payment['date_payment']));
        }
        unset($payment);
        $top = PsmCommissions::topCustomers($id, $from, $to);
        foreach ($top as &$row) {
            $row['url'] = $this->customerUrl($row['id_customer']);
        }
        unset($row);

        return $this->module->renderTpl('admin/salesman.tpl', $this->periodVars($keep) + [
            'psm_own' => (bool) $this->own,
            'psm_s' => $summary[0],
            'psm_access' => $this->own ? null : $this->accessVars($id),
            'psm_orders' => $this->orderRows(PsmCommissions::employeeOrders($id, $from, $to, ($pagination['page'] - 1) * self::PER_PAGE, self::PER_PAGE)),
            'psm_pagination' => $pagination,
            'psm_months' => $this->money(PsmCommissions::months($id), ['sales', 'commission']),
            'psm_top' => $this->money($top, ['sales']),
            'psm_payments' => $this->money($payments, ['amount']),
            'psm_action' => $this->url($params),
            'psm_back' => $this->url(),
            'psm_customers_url' => $this->own ? $this->context->link->getAdminLink('AdminCustomers')
                : $this->module->getModuleUrl(['psm_tab' => 'customers', 'f_salesman' => $id]),
            'psm_today' => date('Y-m-d'),
        ]);
    }

    private function accessVars($id)
    {
        $salesman = PsmAssignments::getSalesman($id);
        $profile = $salesman ? Profile::getProfile((int) $salesman['id_profile'], (int) $this->context->language->id) : null;
        $previous = $salesman && (int) $salesman['prev_profile'] ? Profile::getProfile((int) $salesman['prev_profile'], (int) $this->context->language->id) : null;

        return [
            'label' => $this->accessLabel($salesman),
            'deleted' => !$salesman || $salesman['deleted'],
            'super' => $salesman && (int) $salesman['id_profile'] === (int) _PS_ADMIN_PROFILE_,
            'has' => $salesman && PsmProfile::getId() && (int) $salesman['id_profile'] === PsmProfile::getId(),
            'available' => (bool) PsmProfile::getId(),
            'profile' => $profile ? $profile['name'] : '',
            'previous' => $previous ? $previous['name'] : '',
        ];
    }

    private function accessLabel($salesman)
    {
        if (!$salesman || $salesman['deleted']) {
            return '';
        }

        return (int) $salesman['id_profile'] !== (int) _PS_ADMIN_PROFILE_
            && in_array((int) $salesman['id_profile'], PsmSettings::getIds('PSM_RESTRICTED_PROFILES'), true)
            ? $this->l('Solo sus clientes') : $this->l('Lo ve todo');
    }

    private function customerFilter()
    {
        $salesman = (string) Tools::getValue('f_salesman');

        return [
            'q' => trim((string) Tools::getValue('f_q')),
            'group' => (int) Tools::getValue('f_group'),
            'country' => (int) Tools::getValue('f_country'),
            'state' => (int) Tools::getValue('f_state'),
            'salesman' => $salesman === 'none' ? 'none' : (string) (int) $salesman,
        ];
    }

    private function renderCustomers()
    {
        $filter = $this->customerFilter();
        $params = [];
        foreach ($filter as $key => $value) {
            if ($value !== '' && $value !== '0' && $value !== 0) {
                $params['f_' . $key] = $value;
            }
        }
        $pagination = $this->pagination(PsmAssignments::countSearch($filter), self::PER_PAGE, $params);
        $rows = PsmAssignments::search($filter, $pagination['page'], self::PER_PAGE);
        foreach ($rows as &$row) {
            $row['url'] = $this->customerUrl($row['id_customer']);
        }
        unset($row);

        return $this->module->renderTpl('admin/customers.tpl', [
            'psm_filter' => $filter,
            'psm_form' => $this->getForm(),
            'psm_clear' => $this->url(),
            'psm_action' => $this->url($params + ['psm_page' => $pagination['page']]),
            'psm_rows' => $rows,
            'psm_pagination' => $pagination,
            'psm_employees' => $this->employees(),
            'psm_salesmen' => PsmAssignments::getSalesmen(),
            'psm_backups' => PsmAssignments::getBackups(),
            'psm_groups' => Group::getGroups((int) $this->context->language->id),
            'psm_countries' => $this->countries(),
            'psm_states' => $this->states(),
        ]);
    }

    private function renderAuto()
    {
        $idLang = (int) $this->context->language->id;

        return $this->module->renderTpl('admin/auto.tpl', [
            'psm_action' => $this->url(),
            'psm_employees' => $this->employees(),
            'psm_groups' => Group::getGroups($idLang),
            'psm_assigned_groups' => PsmAssignments::getGroups($idLang),
            'psm_rules' => PsmAssignments::getRules($idLang),
            'psm_countries' => $this->countries(),
            'psm_states' => $this->states(),
        ]);
    }

    private function renderInactive()
    {
        $id = $this->employeeId();
        $days = (int) PsmSettings::get('PSM_INACTIVE_DAYS');
        $params = $id && !$this->own ? ['psm_employee' => $id] : [];
        $pagination = $this->pagination(PsmCommissions::countInactive($id, $days), self::PER_PAGE, $params);
        $rows = PsmCommissions::inactiveCustomers($id, $days, ($pagination['page'] - 1) * self::PER_PAGE, self::PER_PAGE);
        foreach ($rows as &$row) {
            $row['date_f'] = date('d/m/Y', strtotime($row['last_order']));
            $row['url'] = $this->customerUrl($row['id_customer']);
        }
        unset($row);

        return $this->module->renderTpl('admin/inactive.tpl', [
            'psm_own' => (bool) $this->own,
            'psm_action' => $this->url($params),
            'psm_form' => $this->getForm(),
            'psm_days' => $days,
            'psm_freq' => (int) PsmSettings::get('PSM_INACTIVE_FREQ'),
            'psm_employee' => $id,
            'psm_salesmen' => PsmAssignments::getSalesmen(),
            'psm_rows' => $rows,
            'psm_pagination' => $pagination,
            'psm_export_url' => $this->url($params + ['psm_export' => 1]),
        ]);
    }

    private function renderSettings()
    {
        $idLang = (int) $this->context->language->id;
        $settings = [];
        foreach (['PSM_BLOCK_STATS', 'PSM_EMAIL_NOTIFICATIONS', 'PSM_SHOW_DASHBOARD', 'PSM_SHOW_CUSTOMER', 'PSM_COMMISSION_BASE'] as $key) {
            $settings[$key] = PsmSettings::get($key);
        }
        $profiles = [];
        foreach (Profile::getProfiles($idLang) as $profile) {
            if ((int) $profile['id_profile'] !== (int) _PS_ADMIN_PROFILE_) {
                $profile['own'] = (int) $profile['id_profile'] === PsmProfile::getId();
                $profiles[] = $profile;
            }
        }

        return $this->renderProfile() . $this->module->renderTpl('admin/settings.tpl', [
            'psm_action' => $this->url(),
            'psm_settings' => $settings,
            'psm_rate' => str_replace('.', ',', (string) (float) PsmSettings::get('PSM_DEFAULT_RATE')),
            'psm_profiles' => $profiles,
            'psm_restricted' => PsmSettings::getIds('PSM_RESTRICTED_PROFILES'),
            'psm_managers' => PsmSettings::getIds('PSM_MANAGER_PROFILES'),
            'psm_order_states' => OrderState::getOrderStates($idLang),
            'psm_states_on' => PsmSettings::getCommissionStates(),
        ]);
    }

    private function renderProfile()
    {
        $menus = [];
        foreach (PsmProfile::getModuleMenus((int) $this->context->language->id) as $menu) {
            $menu['on'] = in_array($menu['class_name'], PsmProfile::getMenus(), true);
            $menus[] = $menu;
        }

        return $this->module->renderTpl('admin/profile.tpl', [
            'psm_action' => $this->url(),
            'psm_profile_id' => PsmProfile::getId(),
            'psm_areas_on' => PsmProfile::getAreas(),
            'psm_menus' => $menus,
            'psm_areas' => [
                'orders' => $this->l('Ver los pedidos de sus clientes'),
                'orders_create' => $this->l('Crear pedidos para sus clientes'),
                'orders_edit' => $this->l('Cambiar el estado de los pedidos y modificarlos (ojo: marcar un pedido como pagado le da su comisión)'),
                'customers' => $this->l('Ver sus clientes y direcciones'),
                'customers_edit' => $this->l('Crear clientes y modificar los suyos'),
                'carts' => $this->l('Ver los carritos de sus clientes'),
                'messages' => $this->l('Leer y contestar los mensajes de sus clientes'),
                'returns' => $this->l('Ver las devoluciones y los abonos de sus clientes'),
                'catalog' => $this->l('Ver el catálogo (también los precios de coste)'),
            ],
        ]);
    }

    private function renderHelp()
    {
        return $this->module->renderTpl('admin/help.tpl');
    }

    /* ------------------------------------------------------------------ */
    /* CSV                                                                 */
    /* ------------------------------------------------------------------ */

    private function export()
    {
        $id = $this->employeeId();
        list(, $from, $to) = $this->period();
        $lines = [];
        $number = function ($value) {
            return number_format((float) $value, 2, ',', '');
        };

        if ($this->tab === 'inactive') {
            $name = 'clientes-sin-comprar';
            $lines[] = ['ID', 'Cliente', 'Empresa', 'Correo', 'Último pedido', 'Días', 'Pedidos', 'Comercial'];
            foreach (PsmCommissions::inactiveCustomers($id, (int) PsmSettings::get('PSM_INACTIVE_DAYS')) as $row) {
                $lines[] = [$row['id_customer'], $row['firstname'] . ' ' . $row['lastname'], $row['company'], $row['email'],
                    date('d/m/Y', strtotime($row['last_order'])), $row['days'], $row['orders'], $row['salesman']];
            }
        } else {
            $name = 'comisiones';
            $lines[] = ['Comercial', 'Pedido', 'Referencia', 'Fecha', 'Cliente', 'Empresa', 'Estado', 'Base sin impuestos', '% comisión', 'Comisión', '¿Cuenta?'];
            foreach ($id ? PsmCommissions::employeeOrders($id, $from, $to) : PsmCommissions::allOrders($from, $to) as $row) {
                $lines[] = [$row['salesman'] ?: 'Empleado borrado nº ' . $row['id_employee'], $row['id_order'], $row['reference'], date('d/m/Y', strtotime($row['date_add'])),
                    $row['customer'], $row['company'], $row['state'], $number($row['base']), $number($row['commission_rate']), $number($row['commission']),
                    $row['earned'] ? 'Sí' : ($row['pending'] ? 'Pendiente de cobro' : 'No')];
            }
        }

        while (ob_get_level()) {
            ob_end_clean();
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '-' . date('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($lines as $line) {
            // Un texto que empieza por = + - @ lo ejecutaría la hoja de cálculo como fórmula
            $line = array_map(function ($cell) {
                return preg_match('/^[=+@\-][^0-9]/', (string) $cell) ? "'" . $cell : (string) $cell;
            }, $line);
            fputcsv($out, $line, ';', '"', '\\');
        }
        fclose($out);
        exit;
    }

    /* ------------------------------------------------------------------ */
    /* Fichas de cliente y pedido                                          */
    /* ------------------------------------------------------------------ */

    /** Protege el formulario de las fichas frente a envíos desde fuera */
    private function cardToken($type, $id)
    {
        return hash_hmac('sha256', 'psm|' . $type . '|' . (int) $id . '|' . (int) $this->context->employee->id, _COOKIE_KEY_);
    }

    private function cardSubmitted($type, $id)
    {
        return isset($_POST['psm_card']) && $_POST['psm_card'] === $type
            && hash_equals($this->cardToken($type, $id), (string) Tools::getValue('psm_card_token'));
    }

    public function renderCustomerCard($idCustomer)
    {
        $access = new PsmAccess();
        $message = '';
        if ($access->canManage() && $this->cardSubmitted('customer', $idCustomer)) {
            $idEmployee = (int) Tools::getValue('psm_salesman');
            $ok = !$idEmployee || Validate::isLoadedObject(new Employee($idEmployee));
            $message = $ok && PsmAssignments::setOwner([$idCustomer], $idEmployee) !== false ? 'ok' : 'error';
        }
        $idOwner = PsmAssignments::getOwner($idCustomer);
        $others = [];
        foreach (PsmAssignments::getEmployeesOf($idCustomer) as $row) {
            if ((int) $row['id_employee'] !== $idOwner) {
                $others[] = $row['firstname'] . ' ' . $row['lastname'];
            }
        }

        return $this->module->renderTpl('admin/card.tpl', [
            'psm_type' => 'customer',
            'psm_message' => $message,
            'psm_can_manage' => $access->canManage(),
            'psm_owner' => $idOwner ? PsmAssignments::getSalesman($idOwner) : null,
            'psm_others' => implode(', ', $others),
            'psm_order' => null,
            'psm_employees' => $access->canManage() ? $this->employees() : [],
            'psm_token' => $this->cardToken('customer', $idCustomer),
            'psm_url' => $_SERVER['REQUEST_URI'],
        ]);
    }

    public function renderOrderCard($idOrder)
    {
        $access = new PsmAccess();
        $message = '';
        if ($access->canManage() && $this->cardSubmitted('order', $idOrder)) {
            $idEmployee = (int) Tools::getValue('psm_salesman');
            $rate = self::number(Tools::getValue('psm_rate'));
            $ok = (!$idEmployee || Validate::isLoadedObject(new Employee($idEmployee))) && $rate !== null && $rate >= 0 && $rate <= 100;
            $message = $ok && PsmCommissions::setOrder($idOrder, $idEmployee, $rate) ? 'ok' : 'error';
        }
        $order = PsmCommissions::getOrder($idOrder);
        if (!$order && !$access->canManage()) {
            return '';
        }
        if ($order) {
            $order = $this->money([$order], ['base', 'commission'])[0];
        }

        return $this->module->renderTpl('admin/card.tpl', [
            'psm_type' => 'order',
            'psm_message' => $message,
            'psm_can_manage' => $access->canManage(),
            'psm_owner' => $order ? PsmAssignments::getSalesman((int) $order['id_employee']) : null,
            'psm_others' => '',
            'psm_order' => $order,
            'psm_employees' => $access->canManage() ? $this->employees() : [],
            'psm_token' => $this->cardToken('order', $idOrder),
            'psm_url' => $_SERVER['REQUEST_URI'],
        ]);
    }

    public function renderDashboard($idEmployee)
    {
        $rows = $this->money(
            PsmCommissions::summary(date('Y-m-01'), date('Y-m-d'), $idEmployee),
            ['sales', 'commission', 'pending_commission', 'total_commission', 'paid', 'due']
        );

        return $rows ? $this->module->renderTpl('hook/dashboard.tpl', ['psm_s' => $rows[0]]) : '';
    }
}
