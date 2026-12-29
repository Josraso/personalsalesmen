<?php
/**
 * Personal Salesmen: cartera de clientes, ventas y comisiones por comercial
 *
 * Compatible con PrestaShop 1.7.8 a 9.2
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once dirname(__FILE__) . '/classes/PersonalsalesmenUpdater.php';
require_once dirname(__FILE__) . '/classes/PsmInstaller.php';
require_once dirname(__FILE__) . '/classes/PsmSettings.php';
require_once dirname(__FILE__) . '/classes/PsmAssignments.php';
require_once dirname(__FILE__) . '/classes/PsmCommissions.php';
require_once dirname(__FILE__) . '/classes/PsmAccess.php';
require_once dirname(__FILE__) . '/classes/PsmProfile.php';
require_once dirname(__FILE__) . '/classes/PsmNotifier.php';
require_once dirname(__FILE__) . '/classes/PsmBackoffice.php';

class Personalsalesmen extends Module
{
    public function __construct()
    {
        $this->name = 'personalsalesmen';
        $this->tab = 'administration';
        $this->version = '6.1.0';
        $this->author = 'josra';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.8.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->l('Comerciales: clientes, ventas y comisiones');
        $this->description = $this->l('Asigna clientes a tus comerciales, limita lo que ve cada uno y calcula sus ventas y comisiones.');
        $this->confirmUninstall = $this->l('Se borrarán las asignaciones, las comisiones y los pagos registrados, y cada empleado volverá al perfil que tenía antes de ser comercial. ¿Seguro que quieres desinstalar?');
    }

    /* ------------------------------------------------------------------ */
    /* Instalación                                                         */
    /* ------------------------------------------------------------------ */

    public function getHooksList()
    {
        return [
            // Restricción de acceso
            'actionDispatcherBefore',
            'actionAdminControllerInitAfter',
            'actionOrderGridQueryBuilderModifier',
            'actionCustomerGridQueryBuilderModifier',
            'actionAddressGridQueryBuilderModifier',
            'actionCartGridQueryBuilderModifier',
            'actionCreditSlipGridQueryBuilderModifier',
            'actionCustomerThreadGridQueryBuilderModifier',
            'actionMerchandiseReturnGridQueryBuilderModifier',
            'actionAdminCartsListingFieldsModifier',
            'actionAdminCustomerThreadsListingFieldsModifier',
            'actionAdminReturnListingFieldsModifier',
            'actionOrdersKpiRowModifier',
            'actionCustomersKpiRowModifier',
            'actionCartsKpiRowModifier',
            // Columna Comercial
            'actionOrderGridDefinitionModifier',
            'actionCustomerGridDefinitionModifier',
            // Fichas y panel de control
            'displayAdminCustomers',
            'displayAdminOrderSide',
            'dashboardZoneOne',
            'displayCustomerAccount',
            'displayBackOfficeHeader',
            // Pedidos y clientes nuevos
            'actionObjectOrderAddAfter',
            'actionValidateOrder',
            'actionObjectCustomerAddAfter',
            'actionCustomerAccountAdd',
            'actionObjectAddressAddAfter',
            'actionObjectAddressUpdateAfter',
            // Limpieza
            'actionObjectCustomerDeleteAfter',
            'actionObjectEmployeeDeleteAfter',
            'actionObjectEmployeeAddAfter',
            'actionObjectEmployeeUpdateAfter',
            'actionModuleInstallAfter',
            'actionObjectGroupDeleteAfter',
        ];
    }

    public function registerMissingHooks()
    {
        $ok = true;
        foreach ($this->getHooksList() as $hook) {
            if (!$this->isRegisteredInHook($hook)) {
                $ok = $this->registerHook($hook) && $ok;
            }
        }

        return $this->getUpdater()->registerHooks() && $ok;
    }

    public function install()
    {
        return parent::install()
            && PsmInstaller::installTables()
            && PsmSettings::installDefaults()
            && PsmProfile::ensure()
            && $this->registerMissingHooks();
    }

    public function uninstall()
    {
        $this->getUpdater()->notifyUninstall();

        // Antes que las tablas: en ellas está el perfil que tenía cada empleado
        PsmProfile::undo();
        PsmProfile::removeTab();
        PsmSettings::deleteAll();
        foreach (['TS', 'INFO', 'SU', 'LT'] as $key) {
            Configuration::deleteByName('PERSONALSALESMEN_UPD_' . $key);
        }

        return PsmInstaller::dropTables() && parent::uninstall();
    }

    /** Sin el módulo nadie limita los listados: el perfil Comercial se queda sin permisos hasta volver a activarlo */
    public function disable($force_all = false)
    {
        $ok = parent::disable($force_all);
        if (!Db::getInstance()->getValue('SELECT active FROM `' . _DB_PREFIX_ . 'module` WHERE name = \'personalsalesmen\'')) {
            PsmProfile::suspend();
        }

        return $ok;
    }

    public function enable($force_all = false)
    {
        $ok = parent::enable($force_all);
        if ($ok) {
            PsmProfile::resume();
        }

        return $ok;
    }

    public function getUpdater()
    {
        return new PersonalsalesmenUpdater($this);
    }

    /* ------------------------------------------------------------------ */
    /* Configuración                                                       */
    /* ------------------------------------------------------------------ */

    /**
     * Dirección completa de la configuración. En PS 9 la ruta de Symfony acepta GET y POST;
     * en 1.7 y 8 esa ruta redirige y perdería el POST, así que se usa la clásica.
     */
    public function getModuleUrl(array $extra = [])
    {
        if (version_compare(_PS_VERSION_, '9.0.0', '>=')) {
            $url = $this->context->link->getAdminLink('AdminModules', true, [
                'route' => 'admin_module_configure_action',
                'module_name' => $this->name,
            ]);

            return $url . ($extra ? (strpos($url, '?') === false ? '?' : '&') . http_build_query($extra) : '');
        }

        return Tools::getShopDomainSsl(true) . __PS_BASE_URI__ . basename(_PS_ADMIN_DIR_) . '/index.php?'
            . http_build_query(array_merge([
                'controller' => 'AdminModules',
                'configure' => $this->name,
                'token' => Tools::getAdminTokenLite('AdminModules'),
            ], $extra));
    }

    public function getContent()
    {
        // Autorreparación: por si se han subido los archivos por FTP sin reinstalar
        PsmInstaller::installTables();
        PsmProfile::ensure();
        $this->registerMissingHooks();
        PsmSettings::rememberAdminDir();

        $updater = $this->getUpdater();
        $output = $updater->processRequest();

        $access = new PsmAccess();
        if (!$access->canManage()) {
            return $output . $this->displayError($this->l('Tu perfil de empleado no tiene permiso para gestionar los comerciales. Un SuperAdmin puede dártelo en Ajustes, dentro de este módulo.'));
        }

        $page = new PsmBackoffice($this);
        $content = $page->run();
        $info = $updater->getInfo();

        if (!empty($info['update_available'])) {
            return $output . $updater->renderPanel() . $content;
        }

        return $output . $content . ($page->getTab() === 'settings' ? $updater->renderPanel() : '');
    }

    /** «Mis ventas» no le sirve a quien no es comercial: se le quita del menú */
    public function hookDisplayBackOfficeHeader($params)
    {
        $employee = $this->context->employee;
        if (!Validate::isLoadedObject($employee) || PsmAssignments::isSalesman((int) $employee->id)) {
            return '';
        }

        return '<style>#tab-' . PsmProfile::TAB . '{display:none!important}</style>';
    }

    /** Pinta una plantilla del módulo */
    public function renderTpl($file, array $vars = [])
    {
        $this->context->smarty->assign($vars);

        return $this->context->smarty->fetch(_PS_MODULE_DIR_ . $this->name . '/views/templates/' . $file);
    }

    /* ------------------------------------------------------------------ */
    /* Actualizaciones y tareas del back-office                            */
    /* ------------------------------------------------------------------ */

    public function hookActionAdminControllerSetMedia($params)
    {
        $this->getUpdater()->maybePing();
        if (!$this->active) {
            return;
        }
        PsmSettings::rememberAdminDir();
        (new PsmNotifier($this))->maybeSendInactive();
    }

    public function hookActionListModules($params)
    {
        return $this->getUpdater()->getNativeModuleList();
    }

    /* ------------------------------------------------------------------ */
    /* Restricción de acceso                                               */
    /* ------------------------------------------------------------------ */

    /** Páginas modernas (Symfony): antes de ejecutar cualquier acción, también las de guardar */
    public function hookActionDispatcherBefore($params)
    {
        if (defined('_PS_ADMIN_DIR_') && !empty($params['request']) && is_object($params['request'])) {
            (new PsmAccess())->guardRequest($params['request'], $this->l('No tienes acceso: este cliente no está en tu cartera.'));
        }
    }

    /** Páginas antiguas del back-office */
    public function hookActionAdminControllerInitAfter($params)
    {
        if (!empty($params['controller']) && is_object($params['controller'])) {
            (new PsmAccess())->guardLegacy($params['controller'], $this->l('No tienes acceso: este cliente no está en tu cartera.'));
        }
    }

    public function hookActionOrderGridQueryBuilderModifier($params)
    {
        $access = new PsmAccess();
        $search = $params['search_query_builder'];
        $count = $params['count_query_builder'];
        $filters = isset($params['search_criteria']) ? (array) $params['search_criteria']->getFilters() : [];

        if (!empty($filters['psm_salesman'])) {
            $condition = 'EXISTS (SELECT 1 FROM ' . _DB_PREFIX_ . 'personalsalesmen_order psmf'
                . ' WHERE psmf.id_order = o.id_order AND psmf.id_employee = ' . (int) $filters['psm_salesman'] . ')';
            PsmAccess::filterOrders($search, $condition);
            $count->andWhere($condition);
        }
        if ($access->isRestricted()) {
            $condition = $access->sqlCondition('o.id_customer');
            PsmAccess::filterOrders($search, $condition);
            $count->andWhere($condition);
        }

        $search->addSelect('(SELECT CONCAT(psme.firstname, \' \', psme.lastname) FROM ' . _DB_PREFIX_ . 'personalsalesmen_order psmo'
            . ' INNER JOIN ' . _DB_PREFIX_ . 'employee psme ON psme.id_employee = psmo.id_employee'
            . ' WHERE psmo.id_order = o.id_order) AS psm_salesman');
    }

    public function hookActionCustomerGridQueryBuilderModifier($params)
    {
        $filters = isset($params['search_criteria']) ? (array) $params['search_criteria']->getFilters() : [];
        if (!empty($filters['psm_salesman'])) {
            $condition = PsmAssignments::sqlHasCustomer((int) $filters['psm_salesman'], 'c.id_customer');
            $params['search_query_builder']->andWhere($condition);
            $params['count_query_builder']->andWhere($condition);
        }
        $this->restrictGrid($params, 'c');
        $params['search_query_builder']->addSelect('(SELECT CONCAT(psme.firstname, \' \', psme.lastname) FROM '
            . _DB_PREFIX_ . 'employee psme WHERE psme.id_employee = ' . PsmAssignments::sqlOwner('c.id_customer') . ') AS psm_salesman');
    }

    public function hookActionAddressGridQueryBuilderModifier($params)
    {
        $this->restrictGrid($params, 'a');
    }

    public function hookActionCartGridQueryBuilderModifier($params)
    {
        $this->restrictGrid($params, 'c');
    }

    public function hookActionCreditSlipGridQueryBuilderModifier($params)
    {
        $this->restrictGrid($params, 'slip');
    }

    public function hookActionCustomerThreadGridQueryBuilderModifier($params)
    {
        $this->restrictGrid($params, 'ct');
    }

    public function hookActionMerchandiseReturnGridQueryBuilderModifier($params)
    {
        $this->restrictGrid($params, 'r');
    }

    private function restrictGrid($params, $alias)
    {
        $access = new PsmAccess();
        if ($access->isRestricted()) {
            $condition = $access->sqlCondition($alias . '.id_customer');
            $params['search_query_builder']->andWhere($condition);
            // Sin esto, el total y las páginas contarían los registros de todos
            $params['count_query_builder']->andWhere($condition);
        }
    }

    public function hookActionAdminCartsListingFieldsModifier($params)
    {
        $this->restrictLegacyList($params);
    }

    public function hookActionAdminCustomerThreadsListingFieldsModifier($params)
    {
        $this->restrictLegacyList($params);
    }

    public function hookActionAdminReturnListingFieldsModifier($params)
    {
        $this->restrictLegacyList($params);
    }

    private function restrictLegacyList($params)
    {
        // PrestaShop llama dos veces a este hook: solo la segunda trae la consulta
        if (!array_key_exists('where', $params)) {
            return;
        }
        $access = new PsmAccess();
        $condition = ' AND ' . $access->sqlCondition('a.id_customer');
        if ($access->isRestricted() && strpos((string) $params['where'], $condition) === false) {
            $params['where'] .= $condition;
        }
    }

    public function hookActionOrdersKpiRowModifier($params)
    {
        $this->hideKpis($params);
    }

    public function hookActionCustomersKpiRowModifier($params)
    {
        $this->hideKpis($params);
    }

    public function hookActionCartsKpiRowModifier($params)
    {
        $this->hideKpis($params);
    }

    /** Los indicadores de arriba son de toda la tienda: a un comercial restringido no se le enseñan */
    private function hideKpis($params)
    {
        if (array_key_exists('kpis', $params) && (new PsmAccess())->isRestricted()) {
            $params['kpis'] = [];
        }
    }

    /* ------------------------------------------------------------------ */
    /* Columna Comercial en los listados                                   */
    /* ------------------------------------------------------------------ */

    public function hookActionOrderGridDefinitionModifier($params)
    {
        $this->addSalesmanColumn($params['definition'], 'customer');
    }

    public function hookActionCustomerGridDefinitionModifier($params)
    {
        $this->addSalesmanColumn($params['definition'], 'email');
    }

    private function addSalesmanColumn($definition, $after)
    {
        if ((new PsmAccess())->isRestricted()) {
            return;
        }
        $column = new \PrestaShop\PrestaShop\Core\Grid\Column\Type\DataColumn('psm_salesman');
        $column->setName($this->l('Comercial'));
        $column->setOptions(['field' => 'psm_salesman', 'sortable' => false]);
        $definition->getColumns()->addAfter($after, $column);

        $choices = [];
        foreach (PsmAssignments::getSalesmen() as $row) {
            $choices[$row['name'] . ' (' . (int) $row['id_employee'] . ')'] = (int) $row['id_employee'];
        }
        $filter = new \PrestaShop\PrestaShop\Core\Grid\Filter\Filter('psm_salesman', \Symfony\Component\Form\Extension\Core\Type\ChoiceType::class);
        $filter->setTypeOptions([
            'required' => false,
            'choices' => $choices,
            'placeholder' => $this->l('Todos'),
            'choice_translation_domain' => false,
        ]);
        $filter->setAssociatedColumn('psm_salesman');
        $definition->getFilters()->add($filter);
    }

    /* ------------------------------------------------------------------ */
    /* Fichas de cliente y pedido, panel de control y cuenta del cliente   */
    /* ------------------------------------------------------------------ */

    public function hookDisplayAdminCustomers($params)
    {
        return (new PsmBackoffice($this))->renderCustomerCard((int) $params['id_customer']);
    }

    public function hookDisplayAdminOrderSide($params)
    {
        return (new PsmBackoffice($this))->renderOrderCard((int) $params['id_order']);
    }

    /** Si se activa en Ajustes, cada comercial ve en el panel de control sus propias cifras */
    public function hookDashboardZoneOne($params)
    {
        $employee = $this->context->employee;
        if (!PsmSettings::get('PSM_SHOW_DASHBOARD') || !Validate::isLoadedObject($employee)
            || !PsmAssignments::isSalesman((int) $employee->id)) {
            return '';
        }

        return (new PsmBackoffice($this))->renderDashboard((int) $employee->id);
    }

    public function hookDisplayCustomerAccount($params)
    {
        if (!PsmSettings::get('PSM_SHOW_CUSTOMER') || !Validate::isLoadedObject($this->context->customer)) {
            return '';
        }
        $idEmployee = PsmAssignments::getOwner((int) $this->context->customer->id);
        $salesman = $idEmployee ? PsmAssignments::getSalesman($idEmployee) : null;
        if (!$salesman || !$salesman['active'] || !$salesman['show_to_customer']) {
            return '';
        }

        return $this->renderTpl('hook/account.tpl', ['psm_salesman' => $salesman]);
    }

    /* ------------------------------------------------------------------ */
    /* Pedidos y clientes nuevos                                           */
    /* ------------------------------------------------------------------ */

    /** Cualquier pedido nuevo, venga de la web, del back-office o de otro módulo */
    public function hookActionObjectOrderAddAfter($params)
    {
        $order = $params['object'];
        if ((int) $order->id && (int) $order->id_customer) {
            PsmAssignments::autoAssign((int) $order->id_customer);
            PsmCommissions::attachOrder((int) $order->id, (int) $order->id_customer);
        }
    }

    public function hookActionValidateOrder($params)
    {
        if (empty($params['order']) || !PsmSettings::get('PSM_EMAIL_NOTIFICATIONS')) {
            return;
        }
        try {
            (new PsmNotifier($this))->sendNewOrder($params['order']);
        } catch (Exception $e) {
            // Un correo que falla nunca debe estropear la compra
            PrestaShopLogger::addLog('personalsalesmen: no se pudo avisar del pedido ' . (int) $params['order']->id . ': ' . $e->getMessage(), 2);
        }
    }

    public function hookActionObjectCustomerAddAfter($params)
    {
        // El cliente que crea un comercial restringido es suyo: si no, dejaría de verlo al guardarlo
        $access = new PsmAccess();
        if (defined('_PS_ADMIN_DIR_') && $access->isRestricted() && $access->getEmployeeId()) {
            PsmAssignments::setOwner([(int) $params['object']->id], $access->getEmployeeId());
        }
    }

    public function hookActionCustomerAccountAdd($params)
    {
        if (!empty($params['newCustomer']->id)) {
            PsmAssignments::autoAssign((int) $params['newCustomer']->id);
        }
    }

    public function hookActionObjectAddressAddAfter($params)
    {
        if ((int) $params['object']->id_customer) {
            PsmAssignments::autoAssign((int) $params['object']->id_customer);
        }
    }

    public function hookActionObjectAddressUpdateAfter($params)
    {
        $this->hookActionObjectAddressAddAfter($params);
    }

    public function hookActionObjectCustomerDeleteAfter($params)
    {
        PsmAssignments::deleteBy('id_customer', (int) $params['object']->id);
    }

    public function hookActionObjectEmployeeDeleteAfter($params)
    {
        // Sus ventas y pagos se conservan; solo se quita su cartera
        PsmAssignments::deleteBy('id_employee', (int) $params['object']->id);
    }

    public function hookActionObjectEmployeeAddAfter($params)
    {
        PsmProfile::onEmployeeSaved($params['object']);
    }

    public function hookActionObjectEmployeeUpdateAfter($params)
    {
        PsmProfile::onEmployeeSaved($params['object']);
    }

    public function hookActionModuleInstallAfter($params)
    {
        PsmProfile::grantModules();
    }

    public function hookActionObjectGroupDeleteAfter($params)
    {
        PsmAssignments::deleteBy('id_group', (int) $params['object']->id);
    }
}
