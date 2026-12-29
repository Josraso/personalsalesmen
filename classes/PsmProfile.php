<?php
/**
 * Perfil «Comercial»: lo crea el módulo con sus permisos, se da o se quita a cada empleado
 * y se puede deshacer dejando a todos con el perfil que tenían
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class PsmProfile
{
    /** Página «Mis ventas» de cada comercial */
    const TAB = 'AdminPsmMySales';

    const NAME_ES = 'Comercial (sus clientes)';
    const NAME_EN = 'Sales rep (own customers)';

    /** Permisos de cada opción de Ajustes: r ver, c crear, u modificar */
    private static $areas = [
        'orders' => ['AdminParentOrders' => 'r', 'AdminOrders' => 'r'],
        'orders_create' => ['AdminParentOrders' => 'r', 'AdminOrders' => 'rc', 'AdminCarts' => 'rcu', 'AdminCustomers' => 'r', 'AdminAddresses' => 'rcu'],
        'orders_edit' => ['AdminParentOrders' => 'r', 'AdminOrders' => 'ru'],
        'customers' => ['AdminParentCustomer' => 'r', 'AdminCustomers' => 'r', 'AdminAddresses' => 'r'],
        'customers_edit' => ['AdminParentCustomer' => 'r', 'AdminCustomers' => 'rcu', 'AdminAddresses' => 'rcu'],
        'carts' => ['AdminParentOrders' => 'r', 'AdminCarts' => 'r'],
        'messages' => ['AdminParentCustomerThreads' => 'r', 'AdminCustomerThreads' => 'ru'],
        'returns' => ['AdminParentOrders' => 'r', 'AdminSlip' => 'r', 'AdminParentCustomerThreads' => 'r', 'AdminReturn' => 'r'],
        'catalog' => ['AdminCatalog' => 'r', 'AdminProducts' => 'r'],
    ];

    private static $actions = ['r' => 'READ', 'c' => 'CREATE', 'u' => 'UPDATE', 'd' => 'DELETE'];

    /* ------------------------------------------------------------------ */
    /* El perfil                                                            */
    /* ------------------------------------------------------------------ */

    /** ID del perfil del módulo, o 0 si no existe */
    public static function getId()
    {
        $id = (int) PsmSettings::get('PSM_PROFILE_ID');

        return $id > 0 && self::exists($id) ? $id : 0;
    }

    private static function exists($id)
    {
        return (bool) Db::getInstance()->getValue('SELECT id_profile FROM `' . _DB_PREFIX_ . 'profile` WHERE id_profile = ' . (int) $id);
    }

    /** Al instalar, actualizar y abrir la configuración. No lo vuelve a crear si se ha quitado a propósito */
    public static function ensure()
    {
        $ok = self::installTab();
        if ((int) PsmSettings::get('PSM_PROFILE_ID') === 0) {
            $ok = self::create() && $ok;
        }

        return self::grantOwnPages() && $ok;
    }

    public static function create()
    {
        $id = self::getId();
        if (!$id) {
            $id = (int) Db::getInstance()->getValue('SELECT id_profile FROM `' . _DB_PREFIX_ . 'profile_lang`
                WHERE name IN (\'' . pSQL(self::NAME_ES) . '\', \'' . pSQL(self::NAME_EN) . '\') ORDER BY id_profile');
        }
        if (!$id || !self::exists($id)) {
            $profile = new Profile();
            $profile->name = self::names(self::NAME_ES, self::NAME_EN);
            if (!$profile->add()) {
                return false;
            }
            $id = (int) $profile->id;
        }
        PsmSettings::set('PSM_PROFILE_ID', $id);
        PsmSettings::set('PSM_PROFILE_SAVED', '');
        PsmSettings::setIds('PSM_RESTRICTED_PROFILES', array_merge(PsmSettings::getIds('PSM_RESTRICTED_PROFILES'), [$id]));

        return self::applyPermissions() && self::grantModules();
    }

    private static function names($es, $en)
    {
        $names = [];
        foreach (Language::getLanguages(false) as $language) {
            $names[(int) $language['id_lang']] = $language['iso_code'] === 'es' ? $es : $en;
        }

        return $names;
    }

    /**
     * Deja a cada empleado con el perfil que tenía y borra el del módulo.
     *
     * @return array nombres de los que no tenían un perfil anterior: siguen en el del módulo, que queda sin permisos
     */
    public static function undo()
    {
        $id = self::getId();
        $left = [];
        if ($id) {
            $db = Db::getInstance();
            foreach (self::employeesIn($id) as $employee) {
                if (!self::takeFrom((int) $employee['id_employee'])) {
                    $left[] = $employee['name'];
                }
            }
            foreach (['access', 'module_access'] as $table) {
                $db->execute('DELETE FROM `' . _DB_PREFIX_ . $table . '` WHERE id_profile = ' . $id);
            }
            if (!$left) {
                (new Profile($id))->delete();
                PsmSettings::setIds('PSM_RESTRICTED_PROFILES', array_diff(PsmSettings::getIds('PSM_RESTRICTED_PROFILES'), [$id]));
            }
        }
        PsmSettings::set('PSM_PROFILE_ID', -1);
        PsmSettings::set('PSM_PROFILE_SAVED', '');

        return $left;
    }

    private static function employeesIn($idProfile)
    {
        return Db::getInstance()->executeS('SELECT id_employee, email, CONCAT(firstname, \' \', lastname) AS name
            FROM `' . _DB_PREFIX_ . 'employee` WHERE id_profile = ' . (int) $idProfile) ?: [];
    }

    /* ------------------------------------------------------------------ */
    /* Permisos                                                            */
    /* ------------------------------------------------------------------ */

    public static function getAreas()
    {
        return array_values(array_intersect(array_keys(self::$areas), explode(',', (string) PsmSettings::get('PSM_PROFILE_AREAS'))));
    }

    public static function getMenus()
    {
        return array_values(array_filter(explode(',', (string) PsmSettings::get('PSM_PROFILE_MENUS'))));
    }

    /** Menús que añaden otros módulos */
    public static function getModuleMenus($idLang)
    {
        return Db::getInstance()->executeS('SELECT t.class_name, t.module, IFNULL(NULLIF(tl.name, \'\'), t.class_name) AS name
            FROM `' . _DB_PREFIX_ . 'tab` t
            LEFT JOIN `' . _DB_PREFIX_ . 'tab_lang` tl ON tl.id_tab = t.id_tab AND tl.id_lang = ' . (int) $idLang . '
            WHERE t.active = 1 AND t.module IS NOT NULL AND t.module <> \'\' AND t.class_name <> \'' . pSQL(self::TAB) . '\'
            ORDER BY t.module, t.id_parent, t.position') ?: [];
    }

    public static function savePermissions($areas, $menus)
    {
        $before = self::menuSlugs(self::getMenus());
        $valid = array_column(self::getModuleMenus((int) Configuration::get('PS_LANG_DEFAULT')), 'class_name');
        PsmSettings::set('PSM_PROFILE_AREAS', implode(',', array_intersect(array_keys(self::$areas), (array) $areas)));
        PsmSettings::set('PSM_PROFILE_MENUS', implode(',', array_intersect($valid, (array) $menus)));

        return self::applyPermissions($before);
    }

    /** Pone los permisos de Ajustes. Lo que se haya tocado a mano en Equipo > Permisos y no esté en Ajustes se respeta */
    private static function applyPermissions(array $before = [])
    {
        $id = self::getId();
        if (!$id) {
            return true;
        }
        $wanted = array_merge(
            [self::slug(self::TAB, 'r'), self::slug('SELL', 'r')],
            self::menuSlugs(self::getMenus())
        );
        $managed = $before;
        $chosen = self::getAreas();
        foreach (self::$areas as $area => $tabs) {
            foreach ($tabs as $tab => $letters) {
                foreach (str_split($letters) as $letter) {
                    $managed[] = self::slug($tab, $letter);
                    if (in_array($area, $chosen, true)) {
                        $wanted[] = self::slug($tab, $letter);
                    }
                }
            }
        }
        $remove = array_diff($managed, $wanted);
        $ok = !$remove || Db::getInstance()->execute('DELETE a FROM `' . _DB_PREFIX_ . 'access` a
            INNER JOIN `' . _DB_PREFIX_ . 'authorization_role` r ON r.id_authorization_role = a.id_authorization_role
            WHERE a.id_profile = ' . $id . ' AND r.slug IN (' . self::quoted($remove) . ')');
        $ok = self::grant('access', $id, 'slug IN (' . self::quoted($wanted) . ')') && $ok;

        return $ok;
    }

    private static function slug($tab, $letter)
    {
        return 'ROLE_MOD_TAB_' . Tools::strtoupper($tab) . '_' . self::$actions[$letter];
    }

    /** Un menú de otro módulo, con todos sus permisos, y los menús de los que cuelga, para que se vea */
    private static function menuSlugs(array $menus)
    {
        $slugs = [];
        foreach ($menus as $class) {
            foreach (array_keys(self::$actions) as $letter) {
                $slugs[] = self::slug($class, $letter);
            }
            $idParent = (int) Db::getInstance()->getValue('SELECT id_parent FROM `' . _DB_PREFIX_ . 'tab` WHERE class_name = \'' . pSQL($class) . '\'');
            for ($i = 0; $idParent > 0 && $i < 5; ++$i) {
                $parent = Db::getInstance()->getRow('SELECT class_name, id_parent FROM `' . _DB_PREFIX_ . 'tab` WHERE id_tab = ' . $idParent);
                if (!$parent) {
                    break;
                }
                $slugs[] = self::slug($parent['class_name'], 'r');
                $idParent = (int) $parent['id_parent'];
            }
        }

        return $slugs;
    }

    private static function quoted(array $values)
    {
        return '\'' . implode('\',\'', array_map('pSQL', array_unique($values))) . '\'';
    }

    private static function grant($table, $idProfile, $where)
    {
        return Db::getInstance()->execute('INSERT IGNORE INTO `' . _DB_PREFIX_ . $table . '` (id_profile, id_authorization_role)
            SELECT ' . (int) $idProfile . ', id_authorization_role FROM `' . _DB_PREFIX_ . 'authorization_role` WHERE ' . $where);
    }

    /**
     * Sin permiso de «ver» sobre un módulo, PrestaShop no ejecuta sus hooks para ese empleado: los pedidos
     * que hiciera un comercial se guardarían sin lo que añaden los demás módulos. No da acceso a configurarlos.
     */
    public static function grantModules()
    {
        $id = self::getId();
        if (!$id || PsmSettings::get('PSM_PROFILE_SAVED')) {
            return true;
        }

        return self::grant('module_access', $id, 'slug LIKE \'ROLE\\_MOD\\_MODULE\\_%\\_READ\'');
    }

    /**
     * Perfiles restringidos o con comerciales: necesitan «Mis ventas» y, sobre todo, permiso de ver este módulo.
     * Sin él, PrestaShop 1.7 y 8 no ejecutan los hooks que limitan los listados y lo verían todo.
     */
    public static function grantOwnPages()
    {
        $ids = PsmSettings::getIds('PSM_RESTRICTED_PROFILES');
        foreach (PsmAssignments::getSalesmen() as $row) {
            $ids[] = (int) $row['id_profile'];
        }
        $ok = true;
        foreach (array_unique(array_filter($ids)) as $id) {
            if ($id === (int) _PS_ADMIN_PROFILE_ || ($id === self::getId() && PsmSettings::get('PSM_PROFILE_SAVED'))) {
                continue;
            }
            $ok = self::grant('access', $id, 'slug = \'' . self::slug(self::TAB, 'r') . '\'')
                && self::grant('module_access', $id, 'slug = \'ROLE_MOD_MODULE_PERSONALSALESMEN_READ\'') && $ok;
        }

        return $ok;
    }

    /* ------------------------------------------------------------------ */
    /* Módulo desactivado                                                  */
    /* ------------------------------------------------------------------ */

    /** Con el módulo desactivado nadie limitaría los listados: el perfil se queda sin permisos hasta que se active */
    public static function suspend()
    {
        $id = self::getId();
        if (!$id || PsmSettings::get('PSM_PROFILE_SAVED')) {
            return;
        }
        $saved = [];
        foreach (['access', 'module_access'] as $table) {
            $rows = Db::getInstance()->executeS('SELECT id_authorization_role FROM `' . _DB_PREFIX_ . $table . '` WHERE id_profile = ' . $id) ?: [];
            $saved[$table] = array_map('intval', array_column($rows, 'id_authorization_role'));
        }
        if (PsmSettings::set('PSM_PROFILE_SAVED', json_encode($saved))) {
            foreach (array_keys($saved) as $table) {
                Db::getInstance()->execute('DELETE FROM `' . _DB_PREFIX_ . $table . '` WHERE id_profile = ' . $id);
            }
        }
    }

    public static function resume()
    {
        $saved = json_decode((string) PsmSettings::get('PSM_PROFILE_SAVED'), true);
        $id = self::getId();
        if (!$id || !is_array($saved)) {
            return;
        }
        foreach (['access', 'module_access'] as $table) {
            if (!empty($saved[$table])) {
                self::grant($table, $id, 'id_authorization_role IN (' . implode(',', array_map('intval', $saved[$table])) . ')');
            }
        }
        PsmSettings::set('PSM_PROFILE_SAVED', '');
        self::grantModules();
    }

    /* ------------------------------------------------------------------ */
    /* Empleados                                                           */
    /* ------------------------------------------------------------------ */

    /** Da el perfil a un empleado y recuerda el que tenía. A un SuperAdmin no se le toca */
    public static function giveTo($idEmployee)
    {
        $id = self::getId();
        $db = Db::getInstance();
        $row = $db->getRow('SELECT id_profile, default_tab FROM `' . _DB_PREFIX_ . 'employee` WHERE id_employee = ' . (int) $idEmployee);
        if (!$id || !$row || (int) $row['id_profile'] === (int) _PS_ADMIN_PROFILE_) {
            return false;
        }
        $ok = PsmAssignments::addSalesman($idEmployee);
        if ((int) $row['id_profile'] !== $id) {
            $ok = $db->update('personalsalesmen_employee', [
                'prev_profile' => (int) $row['id_profile'],
                'prev_tab' => (int) $row['default_tab'],
            ], 'id_employee = ' . (int) $idEmployee) && $ok;
        }

        return self::setEmployee($idEmployee, $id, (int) Tab::getIdFromClassName(self::TAB)) && $ok;
    }

    /** Devuelve a un empleado el perfil que tenía. Falso si no tenía ninguno */
    public static function takeFrom($idEmployee)
    {
        $row = Db::getInstance()->getRow('SELECT s.prev_profile, s.prev_tab, e.id_profile
            FROM `' . _DB_PREFIX_ . 'personalsalesmen_employee` s
            INNER JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = s.id_employee
            WHERE s.id_employee = ' . (int) $idEmployee);
        if (!$row || (int) $row['id_profile'] !== self::getId() || !self::exists((int) $row['prev_profile'])) {
            return false;
        }

        return self::setEmployee($idEmployee, (int) $row['prev_profile'], (int) $row['prev_tab'])
            && Db::getInstance()->update('personalsalesmen_employee', ['prev_profile' => 0, 'prev_tab' => 0], 'id_employee = ' . (int) $idEmployee);
    }

    private static function setEmployee($idEmployee, $idProfile, $idTab)
    {
        $ok = Db::getInstance()->update('employee', ['id_profile' => (int) $idProfile, 'default_tab' => (int) $idTab], 'id_employee = ' . (int) $idEmployee);

        return $ok;
    }

    /** Alguien ha puesto el perfil del módulo desde Equipo: pasa a ser comercial y entra por «Mis ventas» */
    public static function onEmployeeSaved($employee)
    {
        $id = self::getId();
        if (!$id || (int) $employee->id_profile !== $id) {
            return;
        }
        PsmAssignments::addSalesman((int) $employee->id);
        $tab = Db::getInstance()->getValue('SELECT class_name FROM `' . _DB_PREFIX_ . 'tab` WHERE id_tab = ' . (int) $employee->default_tab);
        if (!$tab || $tab === 'AdminDashboard') {
            self::setEmployee((int) $employee->id, $id, (int) Tab::getIdFromClassName(self::TAB));
        }
    }

    /**
     * Crea el empleado ya como comercial.
     *
     * @return true|string true o el motivo del fallo
     */
    public static function createEmployee($firstname, $lastname, $email, $password)
    {
        if (!self::getId()) {
            return 'El perfil Comercial no existe. Créalo en la pestaña Ajustes.';
        }
        if ($firstname === '' || !Validate::isName($firstname) || $lastname === '' || !Validate::isName($lastname)) {
            return 'Escribe un nombre y unos apellidos válidos, sin números ni símbolos.';
        }
        if (!Validate::isEmail($email)) {
            return 'El correo no es válido.';
        }
        if (Employee::employeeExists($email)) {
            return 'Ya hay un empleado con ese correo. Elígelo en «Añadir comercial».';
        }
        // bcrypt solo tiene en cuenta los primeros 72 caracteres
        if (Tools::strlen($password) < 8 || strlen($password) > 72) {
            return 'La contraseña debe tener entre 8 y 72 caracteres.';
        }
        if (method_exists('Validate', 'isAcceptablePasswordScore')
            && (!Validate::isAcceptablePasswordScore($password) || !Validate::isAcceptablePasswordLength($password))) {
            return 'La contraseña es demasiado fácil para lo que pide esta tienda. Usa una más larga o menos común.';
        }
        $employee = new Employee();
        $employee->firstname = $firstname;
        $employee->lastname = $lastname;
        $employee->email = $email;
        $employee->id_lang = (int) Context::getContext()->language->id;
        $employee->id_profile = self::getId();
        $employee->default_tab = (int) Tab::getIdFromClassName(self::TAB);
        $employee->active = true;
        $employee->passwd = password_hash($password, PASSWORD_BCRYPT);
        foreach (['order', 'customer_message', 'customer'] as $element) {
            $employee->{'id_last_' . $element} = $employee->getLastElementsForNotify($element);
        }
        if (!$employee->add()) {
            return 'PrestaShop no ha podido crear el empleado: ' . (Db::getInstance()->getMsgError() ?: 'sin detalle') . '.';
        }
        $employee->associateTo(Shop::getContextListShopID());

        return PsmAssignments::addSalesman((int) $employee->id) ? true : 'El empleado se ha creado, pero no se ha podido añadir como comercial. Añádelo en la lista.';
    }

    /* ------------------------------------------------------------------ */
    /* Página «Mis ventas»                                                 */
    /* ------------------------------------------------------------------ */

    /** Su entrada de menú solo la ven los comerciales: a los demás se les oculta */
    public static function installTab()
    {
        if (Tab::getIdFromClassName(self::TAB)) {
            return true;
        }
        $tab = new Tab();
        $tab->class_name = self::TAB;
        $tab->module = 'personalsalesmen';
        $tab->id_parent = 0;
        $tab->icon = 'trending_up';
        $tab->active = true;
        $tab->name = self::names('Mis ventas', 'My sales');

        return $tab->add() && Db::getInstance()->update('tab', ['position' => 0], 'id_tab = ' . (int) $tab->id);
    }

    public static function removeTab()
    {
        $id = (int) Tab::getIdFromClassName(self::TAB);
        if (!$id) {
            return true;
        }
        // Que nadie se quede con una página de inicio que ya no existe
        Db::getInstance()->update('employee', ['default_tab' => (int) Tab::getIdFromClassName('AdminDashboard')], 'default_tab = ' . $id);

        return (new Tab($id))->delete();
    }
}
