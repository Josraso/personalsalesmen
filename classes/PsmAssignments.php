<?php
/**
 * Comerciales, su cartera de clientes y las reglas de asignación automática.
 *
 * Cada cliente tiene un titular: el comercial asignado directamente o, si no hay, el primero
 * asignado a alguno de sus grupos. El titular es quien cobra la comisión. Los sustitutos
 * (is_backup) ven los mismos clientes pero no cobran.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class PsmAssignments
{
    private static function table($name = 'assignment')
    {
        return '`' . _DB_PREFIX_ . 'personalsalesmen_' . $name . '`';
    }

    /* ---------------------------- Comerciales --------------------------- */

    public static function addSalesman($idEmployee)
    {
        return Db::getInstance()->execute('INSERT IGNORE INTO ' . self::table('employee') . ' (id_employee, commission_rate, date_add)
            VALUES (' . (int) $idEmployee . ', ' . (float) PsmSettings::get('PSM_DEFAULT_RATE') . ', NOW())');
    }

    public static function isSalesman($idEmployee)
    {
        return (bool) Db::getInstance()->getValue('SELECT id_employee FROM ' . self::table('employee') . ' WHERE id_employee = ' . (int) $idEmployee);
    }

    /** Todos los comerciales, también los empleados borrados que tienen ventas o pagos */
    public static function getSalesmen()
    {
        $rows = Db::getInstance()->executeS('SELECT s.*, e.email, IFNULL(e.id_profile, 0) AS id_profile, IFNULL(e.active, 0) AS active,
                IF(e.id_employee IS NULL, 1, 0) AS deleted, TRIM(CONCAT(IFNULL(e.firstname, \'\'), \' \', IFNULL(e.lastname, \'\'))) AS name
            FROM ' . self::table('employee') . ' s
            LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = s.id_employee
            ORDER BY e.id_employee IS NULL, e.firstname, e.lastname') ?: [];
        foreach ($rows as &$row) {
            if ($row['deleted']) {
                $row['name'] = 'Empleado borrado nº ' . (int) $row['id_employee'];
            }
        }

        return $rows;
    }

    public static function getSalesman($idEmployee)
    {
        foreach (self::getSalesmen() as $row) {
            if ((int) $row['id_employee'] === (int) $idEmployee) {
                return $row;
            }
        }

        return null;
    }

    public static function saveSalesman($idEmployee, $rate, $phone, $show)
    {
        self::addSalesman($idEmployee);

        return Db::getInstance()->update('personalsalesmen_employee', [
            'commission_rate' => (float) $rate,
            'phone' => pSQL(Tools::substr($phone, 0, 32)),
            'show_to_customer' => (int) (bool) $show,
        ], 'id_employee = ' . (int) $idEmployee);
    }

    /** Quita a un empleado de la lista de comerciales. Solo si no tiene ventas ni pagos apuntados */
    public static function removeSalesman($idEmployee)
    {
        $id = (int) $idEmployee;
        $db = Db::getInstance();
        if ($db->getValue('SELECT COUNT(*) FROM ' . self::table('order') . ' WHERE id_employee = ' . $id)
            || $db->getValue('SELECT COUNT(*) FROM ' . self::table('payment') . ' WHERE id_employee = ' . $id)) {
            return false;
        }
        // Se comprueba antes: el perfil anterior está en la fila que se borra
        PsmProfile::takeFrom($id);
        self::deleteBy('id_employee', $id);

        return $db->delete('personalsalesmen_employee', 'id_employee = ' . $id);
    }

    /* ------------------------------ Consultas --------------------------- */

    /** Condición SQL: el empleado lleva a ese cliente, directamente o por grupo */
    public static function sqlHasCustomer($idEmployee, $field)
    {
        $id = (int) $idEmployee;

        return '(' . $field . ' > 0 AND (EXISTS (SELECT 1 FROM ' . self::table() . ' psma WHERE psma.id_employee = ' . $id . ' AND psma.id_customer = ' . $field . ')'
            . ' OR EXISTS (SELECT 1 FROM ' . self::table() . ' psmg INNER JOIN `' . _DB_PREFIX_ . 'customer_group` psmcg ON psmcg.id_group = psmg.id_group'
            . ' WHERE psmg.id_employee = ' . $id . ' AND psmg.id_group > 0 AND psmcg.id_customer = ' . $field . ')))';
    }

    /** Expresión SQL con el titular del cliente (0 si no tiene) */
    public static function sqlOwner($field)
    {
        return 'COALESCE((SELECT psmx.id_employee FROM ' . self::table() . ' psmx WHERE psmx.id_customer = ' . $field . ' AND psmx.id_customer > 0'
            . ' AND psmx.is_backup = 0 ORDER BY psmx.id_assignment LIMIT 1),'
            . ' (SELECT psmy.id_employee FROM ' . self::table() . ' psmy INNER JOIN `' . _DB_PREFIX_ . 'customer_group` psmyg ON psmyg.id_group = psmy.id_group'
            . ' WHERE psmyg.id_customer = ' . $field . ' AND psmy.id_group > 0 AND psmy.is_backup = 0 ORDER BY psmy.id_assignment LIMIT 1), 0)';
    }

    public static function getOwner($idCustomer)
    {
        return (int) Db::getInstance()->getValue('SELECT ' . self::sqlOwner((string) (int) $idCustomer) . ' AS id_owner');
    }

    public static function hasCustomer($idEmployee, $idCustomer)
    {
        return (bool) Db::getInstance()->getValue('SELECT ' . self::sqlHasCustomer($idEmployee, (string) (int) $idCustomer) . ' AS has_customer');
    }

    /** Empleados activos que llevan a un cliente (titular, sustitutos y por grupo) */
    public static function getEmployeesOf($idCustomer)
    {
        return Db::getInstance()->executeS('SELECT DISTINCT e.id_employee, e.firstname, e.lastname, e.email, e.id_lang
            FROM ' . self::table() . ' a
            INNER JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = a.id_employee AND e.active = 1
            WHERE (a.id_customer > 0 AND a.id_customer = ' . (int) $idCustomer . ')
                OR (a.id_group > 0 AND a.id_group IN (SELECT id_group FROM `' . _DB_PREFIX_ . 'customer_group` WHERE id_customer = ' . (int) $idCustomer . '))') ?: [];
    }

    public static function countCustomers($idEmployee)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'customer` c
            WHERE c.deleted = 0 AND ' . self::sqlHasCustomer($idEmployee, 'c.id_customer'));
    }

    public static function getGroups($idLang)
    {
        return Db::getInstance()->executeS('SELECT a.id_assignment, a.id_employee, a.id_group, a.is_backup, gl.name AS group_name,
                CONCAT(e.firstname, \' \', e.lastname) AS employee
            FROM ' . self::table() . ' a
            LEFT JOIN `' . _DB_PREFIX_ . 'group_lang` gl ON gl.id_group = a.id_group AND gl.id_lang = ' . (int) $idLang . '
            LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = a.id_employee
            WHERE a.id_group > 0 ORDER BY gl.name, a.id_assignment') ?: [];
    }

    /** Comerciales con clientes a los que solo sustituyen */
    public static function getBackups()
    {
        return Db::getInstance()->executeS('SELECT a.id_employee, CONCAT(e.firstname, \' \', e.lastname) AS employee, COUNT(*) AS total
            FROM ' . self::table() . ' a LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = a.id_employee
            WHERE a.is_backup = 1 GROUP BY a.id_employee, e.firstname, e.lastname') ?: [];
    }

    /* ------------------------------ Asignar ----------------------------- */

    /** Pone un titular a los clientes, en lugar del que tuvieran. Con 0 los deja sin titular directo */
    public static function setOwner(array $idCustomers, $idEmployee)
    {
        $db = Db::getInstance();
        $idEmployee = (int) $idEmployee;
        $ids = array_filter(array_unique(array_map('intval', $idCustomers)));
        if ($idEmployee) {
            self::addSalesman($idEmployee);
        }
        foreach (array_chunk($ids, 500) as $chunk) {
            $ok = $db->delete('personalsalesmen_assignment', 'is_backup = 0 AND id_customer IN (' . implode(',', $chunk) . ') AND id_employee != ' . $idEmployee);
            if ($ok && $idEmployee) {
                $values = [];
                foreach ($chunk as $id) {
                    $values[] = '(' . $idEmployee . ', ' . $id . ', 0, 0, NOW())';
                }
                $ok = $db->execute('INSERT INTO ' . self::table() . ' (id_employee, id_customer, id_group, is_backup, date_add)
                    VALUES ' . implode(',', $values) . ' ON DUPLICATE KEY UPDATE is_backup = 0');
            }
            if (!$ok) {
                return false;
            }
        }

        return count($ids);
    }

    public static function addGroup($idGroup, $idEmployee)
    {
        self::addSalesman($idEmployee);

        return Db::getInstance()->execute('INSERT INTO ' . self::table() . ' (id_employee, id_customer, id_group, is_backup, date_add)
            VALUES (' . (int) $idEmployee . ', 0, ' . (int) $idGroup . ', 0, NOW()) ON DUPLICATE KEY UPDATE is_backup = 0');
    }

    public static function deleteAssignment($idAssignment)
    {
        return Db::getInstance()->delete('personalsalesmen_assignment', 'id_assignment = ' . (int) $idAssignment);
    }

    public static function deleteBy($field, $id)
    {
        if (!(int) $id || !in_array($field, ['id_customer', 'id_employee', 'id_group'], true)) {
            return false;
        }
        if ($field !== 'id_customer') {
            Db::getInstance()->delete('personalsalesmen_rule', '`' . $field . '` = ' . (int) $id);
        }

        return Db::getInstance()->delete('personalsalesmen_assignment', '`' . $field . '` = ' . (int) $id);
    }

    /** Pasa toda la cartera (clientes, grupos y reglas) de un comercial a otro */
    public static function transfer($from, $to)
    {
        $db = Db::getInstance();
        $from = (int) $from;
        $to = (int) $to;
        self::addSalesman($to);

        return $db->execute('INSERT INTO ' . self::table() . ' (id_employee, id_customer, id_group, is_backup, date_add)
                SELECT ' . $to . ', s.id_customer, s.id_group, s.is_backup, NOW() FROM ' . self::table() . ' s WHERE s.id_employee = ' . $from . '
                ON DUPLICATE KEY UPDATE is_backup = LEAST(' . self::table() . '.is_backup, VALUES(is_backup))')
            && $db->delete('personalsalesmen_assignment', 'id_employee = ' . $from)
            && $db->update('personalsalesmen_rule', ['id_employee' => $to], 'id_employee = ' . $from);
    }

    /** El sustituto ve la cartera del titular, que sigue cobrando la comisión */
    public static function addBackup($from, $to)
    {
        self::addSalesman($to);

        return Db::getInstance()->execute('INSERT IGNORE INTO ' . self::table() . ' (id_employee, id_customer, id_group, is_backup, date_add)
            SELECT ' . (int) $to . ', s.id_customer, s.id_group, 1, NOW() FROM ' . self::table() . ' s WHERE s.id_employee = ' . (int) $from);
    }

    public static function endBackup($idEmployee)
    {
        return Db::getInstance()->delete('personalsalesmen_assignment', 'is_backup = 1 AND id_employee = ' . (int) $idEmployee);
    }

    /* --------------------------- Buscar clientes ------------------------ */

    private static function customerWhere(array $filter)
    {
        $where = 'c.deleted = 0';
        if ($filter['q'] !== '') {
            $like = '\'%' . pSQL($filter['q']) . '%\'';
            $where .= ' AND (c.email LIKE ' . $like . ' OR CONCAT(c.firstname, \' \', c.lastname) LIKE ' . $like . ' OR c.company LIKE ' . $like
                . (ctype_digit($filter['q']) ? ' OR c.id_customer = ' . (int) $filter['q'] : '') . ')';
        }
        if ($filter['group']) {
            $where .= ' AND EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'customer_group` fg WHERE fg.id_customer = c.id_customer AND fg.id_group = ' . (int) $filter['group'] . ')';
        }
        if ($filter['country'] || $filter['state']) {
            $where .= ' AND EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'address` fa WHERE fa.id_customer = c.id_customer AND fa.deleted = 0'
                . ($filter['country'] ? ' AND fa.id_country = ' . (int) $filter['country'] : '')
                . ($filter['state'] ? ' AND fa.id_state = ' . (int) $filter['state'] : '') . ')';
        }
        if ($filter['salesman'] === 'none') {
            $where .= ' AND ' . self::sqlOwner('c.id_customer') . ' = 0';
        } elseif ((int) $filter['salesman']) {
            $where .= ' AND ' . self::sqlHasCustomer((int) $filter['salesman'], 'c.id_customer');
        }

        return $where;
    }

    public static function countSearch(array $filter)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM `' . _DB_PREFIX_ . 'customer` c WHERE ' . self::customerWhere($filter));
    }

    public static function searchIds(array $filter)
    {
        $rows = Db::getInstance()->executeS('SELECT c.id_customer FROM `' . _DB_PREFIX_ . 'customer` c WHERE ' . self::customerWhere($filter));

        return array_column($rows ?: [], 'id_customer');
    }

    public static function search(array $filter, $page, $perPage)
    {
        return Db::getInstance()->executeS('SELECT t.*, CONCAT(e.firstname, \' \', e.lastname) AS salesman FROM (
                SELECT c.id_customer, c.firstname, c.lastname, c.email, c.company, ' . self::sqlOwner('c.id_customer') . ' AS id_owner
                FROM `' . _DB_PREFIX_ . 'customer` c WHERE ' . self::customerWhere($filter) . '
                ORDER BY c.id_customer DESC LIMIT ' . (max(1, (int) $page) - 1) * (int) $perPage . ', ' . (int) $perPage . '
            ) t LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = t.id_owner ORDER BY t.id_customer DESC') ?: [];
    }

    /* --------------------------------- CSV ------------------------------ */

    /** Dos columnas: cliente y comercial, por correo o por ID */
    public static function importCsv($file)
    {
        $result = ['ok' => 0, 'errors' => []];
        $handle = @fopen($file, 'rb');
        if (!$handle) {
            $result['errors'][] = 'No se ha podido leer el archivo subido.';

            return $result;
        }
        $first = (string) fgets($handle);
        $separator = substr_count($first, ';') >= substr_count($first, ',') ? ';' : ',';
        rewind($handle);

        $db = Db::getInstance();
        $employees = [];
        foreach ($db->executeS('SELECT id_employee, email FROM `' . _DB_PREFIX_ . 'employee`') ?: [] as $row) {
            $employees[Tools::strtolower($row['email'])] = (int) $row['id_employee'];
            $employees[(string) $row['id_employee']] = (int) $row['id_employee'];
        }
        $byEmployee = [];
        $line = 0;
        while (($row = fgetcsv($handle, 0, $separator, '"', '\\')) !== false) {
            ++$line;
            $customer = trim(str_replace("\xEF\xBB\xBF", '', (string) $row[0]));
            $employee = Tools::strtolower(trim(isset($row[1]) ? (string) $row[1] : ''));
            if ($customer === '' && $employee === '') {
                continue;
            }
            $isId = ctype_digit($customer);
            if (!$isId && strpos($customer, '@') === false) {
                if ($line > 1) {
                    $result['errors'][] = sprintf('Línea %d: «%s» no es un correo ni un ID de cliente.', $line, $customer);
                }
                continue; // Cabecera
            }
            if (!isset($employees[$employee])) {
                $result['errors'][] = sprintf('Línea %d: no hay ningún empleado «%s».', $line, $employee);
                continue;
            }
            $found = $db->executeS('SELECT id_customer FROM `' . _DB_PREFIX_ . 'customer` WHERE deleted = 0 AND '
                . ($isId ? 'id_customer = ' . (int) $customer : 'email = \'' . pSQL($customer) . '\''));
            if (!$found) {
                $result['errors'][] = sprintf('Línea %d: no hay ningún cliente «%s».', $line, $customer);
                continue;
            }
            // Si un cliente se repite, vale la última línea
            foreach ($found as $item) {
                $byEmployee[(int) $item['id_customer']] = $employees[$employee];
            }
        }
        fclose($handle);

        foreach (array_unique($byEmployee) as $idEmployee) {
            $ids = array_keys($byEmployee, $idEmployee, true);
            $done = self::setOwner($ids, $idEmployee);
            if ($done === false) {
                $result['errors'][] = 'La base de datos ha rechazado parte de las asignaciones: ' . $db->getMsgError();
            } else {
                $result['ok'] += $done;
            }
        }

        return $result;
    }

    /* -------------------------------- Reglas ---------------------------- */

    public static function getRules($idLang)
    {
        return Db::getInstance()->executeS('SELECT r.*, CONCAT(e.firstname, \' \', e.lastname) AS employee, cl.name AS country, s.name AS state, gl.name AS group_name
            FROM ' . self::table('rule') . ' r
            LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = r.id_employee
            LEFT JOIN `' . _DB_PREFIX_ . 'country_lang` cl ON cl.id_country = r.id_country AND cl.id_lang = ' . (int) $idLang . '
            LEFT JOIN `' . _DB_PREFIX_ . 'state` s ON s.id_state = r.id_state
            LEFT JOIN `' . _DB_PREFIX_ . 'group_lang` gl ON gl.id_group = r.id_group AND gl.id_lang = ' . (int) $idLang . '
            ORDER BY r.position, r.id_rule') ?: [];
    }

    public static function addRule($idEmployee, $idCountry, $idState, $idGroup)
    {
        self::addSalesman($idEmployee);
        if ((int) $idState) {
            $idCountry = (int) Db::getInstance()->getValue('SELECT id_country FROM `' . _DB_PREFIX_ . 'state` WHERE id_state = ' . (int) $idState);
        }

        // Las más concretas mandan: provincia, luego país y luego grupo
        return Db::getInstance()->insert('personalsalesmen_rule', [
            'id_employee' => (int) $idEmployee,
            'id_country' => (int) $idCountry,
            'id_state' => (int) $idState,
            'id_group' => (int) $idGroup,
            'position' => ((int) $idState ? 0 : ((int) $idCountry ? 10 : 20)) + ((int) $idGroup ? 0 : 1),
        ]);
    }

    public static function deleteRule($idRule)
    {
        return Db::getInstance()->delete('personalsalesmen_rule', 'id_rule = ' . (int) $idRule);
    }

    private static function ruleMatch($customerField)
    {
        return '(r.id_group = 0 OR EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'customer_group` rg WHERE rg.id_customer = ' . $customerField . ' AND rg.id_group = r.id_group))
            AND (r.id_country = 0 OR EXISTS (SELECT 1 FROM `' . _DB_PREFIX_ . 'address` ra WHERE ra.id_customer = ' . $customerField . ' AND ra.deleted = 0
                AND ra.id_country = r.id_country AND (r.id_state = 0 OR ra.id_state = r.id_state)))';
    }

    /** Aplica las reglas a un cliente que todavía no tiene comercial */
    public static function autoAssign($idCustomer)
    {
        $idCustomer = (int) $idCustomer;
        $db = Db::getInstance();
        if (!$idCustomer || !$db->getValue('SELECT COUNT(*) FROM ' . self::table('rule')) || self::getOwner($idCustomer)) {
            return 0;
        }
        $idEmployee = (int) $db->getValue('SELECT r.id_employee FROM ' . self::table('rule') . ' r
            WHERE ' . self::ruleMatch((string) $idCustomer) . ' ORDER BY r.position, r.id_rule');
        if ($idEmployee) {
            self::setOwner([$idCustomer], $idEmployee);
        }

        return $idEmployee;
    }

    /** Aplica las reglas a todos los clientes sin comercial */
    public static function applyRules()
    {
        $rows = Db::getInstance()->executeS('SELECT t.id_customer, t.id_employee FROM (
                SELECT c.id_customer, (SELECT r.id_employee FROM ' . self::table('rule') . ' r WHERE ' . self::ruleMatch('c.id_customer') . '
                    ORDER BY r.position, r.id_rule LIMIT 1) AS id_employee
                FROM `' . _DB_PREFIX_ . 'customer` c WHERE c.deleted = 0 AND ' . self::sqlOwner('c.id_customer') . ' = 0
            ) t WHERE t.id_employee IS NOT NULL') ?: [];
        $byEmployee = [];
        foreach ($rows as $row) {
            $byEmployee[(int) $row['id_employee']][] = (int) $row['id_customer'];
        }
        foreach ($byEmployee as $idEmployee => $ids) {
            self::setOwner($ids, $idEmployee);
        }

        return count($rows);
    }
}
