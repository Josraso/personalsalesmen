<?php
/**
 * Qué puede ver y hacer cada empleado
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class PsmAccess
{
    /** Páginas en las que se vigilan pedidos, clientes, direcciones, carritos... */
    private static $watched = ['AdminOrders', 'AdminCustomers', 'AdminAddresses', 'AdminCarts', 'AdminSlip',
        'AdminCustomerThreads', 'AdminReturn', 'AdminPdf', 'AdminInvoices', 'AdminDeliverySlip'];

    /** Páginas con datos de toda la tienda */
    private static $global = ['AdminStats', 'AdminInvoices', 'AdminDeliverySlip', 'AdminOutstanding'];

    /** Nombre del dato en la dirección o en el formulario => a qué corresponde */
    private static $keys = [
        'orderId' => 'order', 'id_order' => 'order', 'order_ids' => 'order', 'order_orders_bulk' => 'order',
        'customerId' => 'customer', 'id_customer' => 'customer', 'customers_to_delete' => 'customer', 'customer_customers_bulk' => 'customer',
        'addressId' => 'address', 'id_address' => 'address', 'address_addresses_bulk' => 'address',
        'invoiceAddressId' => 'address', 'deliveryAddressId' => 'address', 'new_address_id' => 'address',
        'cartId' => 'cart', 'cart_id' => 'cart', 'id_cart' => 'cart', 'cart_bulk' => 'cart', 'cart_carts_bulk' => 'cart', 'cartBox' => 'cart',
        'creditSlipId' => 'slip', 'id_order_slip' => 'slip',
        'id_order_invoice' => 'invoice', 'id_delivery' => 'delivery',
        'id_customer_thread' => 'thread', 'customer_threadBox' => 'thread',
        'id_order_return' => 'return', 'order_returnBox' => 'return',
        'shipmentId' => 'shipment',
        'customer_email' => 'email',
    ];

    /** Filtros de los listados: buscar un ID ajeno no es entrar en él, y el listado ya sale filtrado */
    private static $filterForms = ['filters', 'order', 'customer', 'address', 'cart', 'credit_slip', 'customer_thread', 'merchandise_return'];

    private $idEmployee = 0;
    private $idProfile = 0;

    /** Se lee el empleado en cada uso: al cargar el módulo puede no estar identificado todavía */
    public function __construct()
    {
        $employee = Context::getContext()->employee;
        if ($employee && (int) $employee->id) {
            $this->idEmployee = (int) $employee->id;
            $this->idProfile = (int) $employee->id_profile;
        }
    }

    public function getEmployeeId()
    {
        return $this->idEmployee;
    }

    private function isSuperAdmin()
    {
        return $this->idProfile === (int) _PS_ADMIN_PROFILE_;
    }

    public function isRestricted()
    {
        return $this->idEmployee && !$this->isSuperAdmin()
            && in_array($this->idProfile, PsmSettings::getIds('PSM_RESTRICTED_PROFILES'), true);
    }

    public function canManage()
    {
        return $this->isSuperAdmin()
            || ($this->idEmployee && in_array($this->idProfile, PsmSettings::getIds('PSM_MANAGER_PROFILES'), true) && !$this->isRestricted());
    }

    public function sqlCondition($field)
    {
        return PsmAssignments::sqlHasCustomer($this->idEmployee, $field);
    }

    /**
     * Filtra el listado de pedidos. Desde PS 9.2 la página de resultados se calcula en una subconsulta:
     * hay que filtrar también dentro o saldrían páginas medio vacías.
     */
    public static function filterOrders($queryBuilder, $condition)
    {
        $queryBuilder->andWhere($condition);

        $from = $queryBuilder->getQueryPart('from');
        $first = is_array($from) && isset($from[0]['table']) ? $from[0] : null;
        if ($first && isset($first['alias']) && $first['alias'] === 'paginated') {
            $anchor = 'o.`id_shop` IN (:context_shop_ids)';
            $position = strpos($first['table'], $anchor);
            if ($position !== false) {
                $table = substr_replace($first['table'], $anchor . ' AND ' . $condition, $position, strlen($anchor));
                $queryBuilder->resetQueryPart('from');
                $queryBuilder->from($table, 'paginated');
            }
        }
    }

    /* ------------------------------------------------------------------ */
    /* Páginas modernas                                                    */
    /* ------------------------------------------------------------------ */

    public function guardRequest($request, $message)
    {
        if (!$this->isRestricted()) {
            return;
        }
        $controller = (string) $request->attributes->get('_legacy_controller');
        $route = (string) $request->attributes->get('_route');

        if ($route === 'admin_common_notifications') {
            $this->sendNotifications();
        }

        if ($this->isGlobalPage($controller) || ($controller === 'AdminSlip' && strpos((string) $request->getPathInfo(), 'pdf-by-date') !== false)) {
            $this->deny('Tu perfil no tiene acceso a los datos de toda la tienda.', $this->home(), $request->isXmlHttpRequest());
        }
        if (!in_array($controller, self::$watched, true) && strpos($route, 'admin_orders_') !== 0 && strpos($route, 'admin_customer') !== 0
            && strpos($route, 'admin_carts_') !== 0 && strpos($route, 'addresses_') === false) {
            return;
        }

        if ($route === 'admin_customers_search') {
            $this->searchCustomers($request);
        }

        $data = array_merge(
            [$request->attributes->all()],
            [$request->query->all()],
            [$request->request->all()]
        );
        if ($route === 'admin_customer_for_address_information') {
            $data[] = ['customer_email' => $request->query->get('email')];
        }
        foreach ($data as $values) {
            if (!$this->checkValues($values)) {
                $this->deny($message, in_array($controller, self::$watched, true) ? $controller : $this->home(), $request->isXmlHttpRequest());
            }
        }
    }

    /** La campana de arriba trae los últimos pedidos, clientes y mensajes de toda la tienda: se quitan los ajenos */
    private function sendNotifications()
    {
        $notification = new Notification();
        $elements = method_exists($notification, 'getActiveLastElements') ? $notification->getActiveLastElements() : $notification->getLastElements();
        foreach ($elements as &$element) {
            $results = [];
            foreach ((array) $element['results'] as $row) {
                if (PsmAssignments::hasCustomer($this->idEmployee, (int) $row['id_customer'])) {
                    $results[] = $row;
                }
            }
            $element = ['total' => count($results), 'results' => $results];
        }
        unset($element);
        header('Content-Type: application/json');
        echo json_encode($elements);
        exit;
    }

    /** Buscador de clientes al crear un pedido: solo devuelve los suyos */
    private function searchCustomers($request)
    {
        $query = trim((string) $request->query->get('customer_search'));
        $separator = version_compare(_PS_VERSION_, '8.0.0', '>=') ? ' OR ' : ' ';
        $container = \PrestaShop\PrestaShop\Adapter\SymfonyContainer::getInstance();
        $found = [];
        if ($query !== '' && $container) {
            $found = (array) $container->get('prestashop.core.query_bus')->handle(
                new \PrestaShop\PrestaShop\Core\Domain\Customer\Query\SearchCustomers(explode($separator, $query))
            );
        }
        foreach ($found as $key => $customer) {
            if (!PsmAssignments::hasCustomer($this->idEmployee, (int) $customer['id_customer'])) {
                unset($found[$key]);
            }
        }
        header('Content-Type: application/json');
        echo json_encode($request->query->has('sf2') ? $found : ['found' => !empty($found), 'customers' => $found]);
        exit;
    }

    /* ------------------------------------------------------------------ */
    /* Páginas antiguas                                                    */
    /* ------------------------------------------------------------------ */

    public function guardLegacy($controller, $message)
    {
        if (!$this->isRestricted()) {
            return;
        }
        $name = isset($controller->controller_name) ? (string) $controller->controller_name : '';
        $ajax = (bool) Tools::getValue('ajax');

        if ($this->isGlobalPage($name)) {
            $this->deny('Tu perfil no tiene acceso a los datos de toda la tienda.', $this->home(), $ajax);
        }
        if ($name === 'AdminSearch') {
            $this->guardSearch();

            return;
        }
        if (!in_array($name, self::$watched, true)) {
            return;
        }
        // Los PDF por fechas o por estado juntan documentos de todos los clientes
        if ($name === 'AdminPdf' && !Tools::getValue('id_order') && !Tools::getValue('id_order_invoice') && !Tools::getValue('id_order_slip')
            && !Tools::getValue('id_delivery') && !Tools::getValue('id_order_return')) {
            $this->deny('Tu perfil no tiene acceso a los datos de toda la tienda.', $this->home(), $ajax);
        }
        if (!$this->checkValues($_GET) || !$this->checkValues($_POST)) {
            $this->deny($message, $name === 'AdminPdf' ? 'AdminOrders' : $name, $ajax);
        }
    }

    /**
     * Buscador general de arriba. Lleva directamente al pedido o cliente si es suyo; si no,
     * busca solo en el catálogo.
     */
    private function guardSearch()
    {
        $query = trim((string) Tools::getValue('bo_query'));
        $type = (int) Tools::getValue('bo_search_type');
        if ($type === 1 || $type === 7) {
            return;
        }
        $db = Db::getInstance();
        $link = Context::getContext()->link;
        $like = '\'%' . pSQL($query) . '%\'';

        if ($query !== '' && in_array($type, [0, 3], true)) {
            $idOrder = (int) $db->getValue('SELECT o.id_order FROM `' . _DB_PREFIX_ . 'orders` o
                WHERE (o.reference = \'' . pSQL($query) . '\'' . (ctype_digit($query) ? ' OR o.id_order = ' . (int) $query : '') . ')
                AND ' . $this->sqlCondition('o.id_customer') . ' ORDER BY o.id_order DESC');
            if ($idOrder) {
                Tools::redirectAdmin($link->getAdminLink('AdminOrders', true, [], ['id_order' => $idOrder, 'vieworder' => 1]));
            }
        }
        if ($query !== '' && in_array($type, [0, 2], true)) {
            $rows = $db->executeS('SELECT c.id_customer FROM `' . _DB_PREFIX_ . 'customer` c WHERE c.deleted = 0
                AND (c.email LIKE ' . $like . ' OR c.company LIKE ' . $like . ' OR CONCAT(c.firstname, \' \', c.lastname) LIKE ' . $like
                . (ctype_digit($query) ? ' OR c.id_customer = ' . (int) $query : '') . ')
                AND ' . $this->sqlCondition('c.id_customer') . ' LIMIT 2') ?: [];
            if (count($rows) === 1) {
                Tools::redirectAdmin($link->getAdminLink('AdminCustomers', true, [], ['id_customer' => (int) $rows[0]['id_customer'], 'viewcustomer' => 1]));
            }
            if ($rows) {
                Tools::redirectAdmin($link->getAdminLink('AdminCustomers'));
            }
        }
        if ($type !== 0) {
            $this->flash('No se ha encontrado nada con «' . $query . '» entre tus clientes.');
            Tools::redirectAdmin($link->getAdminLink($type === 2 || $type === 6 ? 'AdminCustomers' : 'AdminOrders'));
        }
        $_GET['bo_search_type'] = $_POST['bo_search_type'] = 1;
    }

    /* ------------------------------------------------------------------ */
    /* Comprobaciones                                                      */
    /* ------------------------------------------------------------------ */

    private function isGlobalPage($controller)
    {
        return PsmSettings::get('PSM_BLOCK_STATS') && in_array($controller, self::$global, true);
    }

    /** Recorre los datos recibidos, también los de formularios anidados y acciones en bloque */
    private function checkValues($values)
    {
        foreach ((array) $values as $key => $value) {
            if (is_string($key) && isset(self::$keys[$key])) {
                foreach (is_array($value) ? $value : [$value] as $item) {
                    if (is_scalar($item) && !$this->canAccess(self::$keys[$key], $item)) {
                        return false;
                    }
                }
            } elseif (is_array($value) && !in_array($key, self::$filterForms, true) && !$this->checkValues($value)) {
                return false;
            }
        }

        return true;
    }

    private function canAccess($type, $value)
    {
        $db = Db::getInstance();
        if ($type === 'email') {
            $rows = $db->executeS('SELECT id_customer FROM `' . _DB_PREFIX_ . 'customer` WHERE deleted = 0 AND email = \'' . pSQL(trim((string) $value)) . '\'') ?: [];
            foreach ($rows as $row) {
                if (PsmAssignments::hasCustomer($this->idEmployee, (int) $row['id_customer'])) {
                    return true;
                }
            }

            return !$rows;
        }
        $id = (int) $value;
        if ($id <= 0) {
            return true;
        }
        $p = _DB_PREFIX_;
        $queries = [
            'customer' => 'SELECT id_customer FROM `' . $p . 'customer` WHERE id_customer = ',
            'order' => 'SELECT id_customer FROM `' . $p . 'orders` WHERE id_order = ',
            'address' => 'SELECT id_customer FROM `' . $p . 'address` WHERE id_address = ',
            'cart' => 'SELECT id_customer FROM `' . $p . 'cart` WHERE id_cart = ',
            'slip' => 'SELECT id_customer FROM `' . $p . 'order_slip` WHERE id_order_slip = ',
            'thread' => 'SELECT id_customer FROM `' . $p . 'customer_thread` WHERE id_customer_thread = ',
            'return' => 'SELECT id_customer FROM `' . $p . 'order_return` WHERE id_order_return = ',
            'invoice' => 'SELECT o.id_customer FROM `' . $p . 'orders` o INNER JOIN `' . $p . 'order_invoice` i ON i.id_order = o.id_order WHERE i.id_order_invoice = ',
            'delivery' => 'SELECT id_customer FROM `' . $p . 'orders` WHERE delivery_number = ',
            'shipment' => 'SELECT o.id_customer FROM `' . $p . 'orders` o INNER JOIN `' . $p . 'shipment` s ON s.id_order = o.id_order WHERE s.id_shipment = ',
        ];
        $idCustomer = $db->getValue($queries[$type] . $id);
        if ($idCustomer === false || $idCustomer === null) {
            return true; // No existe: que responda PrestaShop
        }
        if (!(int) $idCustomer) {
            return $type === 'address'; // Direcciones de marcas y proveedores
        }

        return PsmAssignments::hasCustomer($this->idEmployee, (int) $idCustomer);
    }

    /** Página segura a la que volver: el perfil Comercial no tiene acceso al panel de control */
    private function home()
    {
        return PsmAssignments::isSalesman($this->idEmployee) ? PsmProfile::TAB : 'AdminDashboard';
    }

    private function deny($message, $controller, $ajax)
    {
        if ($ajax) {
            header('HTTP/1.1 403 Forbidden');
            header('Content-Type: application/json');
            echo json_encode(['message' => $message, 'error' => $message, 'status' => false]);
            exit;
        }
        $this->flash($message);
        Tools::redirectAdmin(Context::getContext()->link->getAdminLink($controller));
        exit;
    }

    /** Deja el mensaje para la siguiente página */
    private function flash($message)
    {
        try {
            $container = \PrestaShop\PrestaShop\Adapter\SymfonyContainer::getInstance();
            $request = $container ? $container->get('request_stack')->getCurrentRequest() : null;
            if ($request && $request->hasSession()) {
                $request->getSession()->getFlashBag()->add('error', $message);
                $request->getSession()->save();
            }
        } catch (Exception $e) {
            // Sin mensaje, pero la redirección se hace igual
        } catch (Throwable $e) {
        }
    }
}
