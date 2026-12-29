<?php
/**
 * Ventas, comisiones y pagos a los comerciales.
 *
 * Cada pedido guarda su comercial y el porcentaje que tenía ese día, así que reasignar un cliente
 * o cambiar el porcentaje no altera las ventas pasadas. Todo se calcula sin impuestos y en la
 * moneda por defecto de la tienda.
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class PsmCommissions
{
    private static function table($name = 'order')
    {
        return '`' . _DB_PREFIX_ . 'personalsalesmen_' . $name . '`';
    }

    /** Apunta el comercial del cliente en un pedido nuevo */
    public static function attachOrder($idOrder, $idCustomer)
    {
        $idEmployee = PsmAssignments::getOwner($idCustomer);
        if ($idEmployee) {
            Db::getInstance()->execute('INSERT IGNORE INTO ' . self::table() . ' (id_order, id_employee, commission_rate, date_add)
                SELECT ' . (int) $idOrder . ', s.id_employee, s.commission_rate, NOW() FROM ' . self::table('employee') . ' s WHERE s.id_employee = ' . $idEmployee);
        }
    }

    public static function getOrder($idOrder)
    {
        $rows = self::orders('p.id_order = ' . (int) $idOrder, 0, 1);

        return $rows ? $rows[0] : null;
    }

    /** Cambia a mano el comercial y el porcentaje de un pedido. Con 0 deja de tener comercial */
    public static function setOrder($idOrder, $idEmployee, $rate)
    {
        if (!(int) $idEmployee) {
            return Db::getInstance()->delete('personalsalesmen_order', 'id_order = ' . (int) $idOrder);
        }
        PsmAssignments::addSalesman($idEmployee);

        return Db::getInstance()->execute('REPLACE INTO ' . self::table() . ' (id_order, id_employee, commission_rate, date_add)
            VALUES (' . (int) $idOrder . ', ' . (int) $idEmployee . ', ' . (float) $rate . ', NOW())');
    }

    /** Pedidos anteriores sin comercial: se apuntan al titular actual de su cliente */
    public static function attachOldOrders($dateFrom)
    {
        $db = Db::getInstance();
        $before = (int) $db->getValue('SELECT COUNT(*) FROM ' . self::table());
        $ok = $db->execute('INSERT IGNORE INTO ' . self::table() . ' (id_order, id_employee, commission_rate, date_add)
            SELECT t.id_order, s.id_employee, s.commission_rate, NOW() FROM (
                SELECT o.id_order, ' . PsmAssignments::sqlOwner('o.id_customer') . ' AS id_owner
                FROM `' . _DB_PREFIX_ . 'orders` o
                WHERE o.date_add >= \'' . pSQL($dateFrom) . ' 00:00:00\'
                    AND NOT EXISTS (SELECT 1 FROM ' . self::table() . ' p WHERE p.id_order = o.id_order)
            ) t INNER JOIN ' . self::table('employee') . ' s ON s.id_employee = t.id_owner');

        return $ok ? (int) $db->getValue('SELECT COUNT(*) FROM ' . self::table()) - $before : false;
    }

    /** Aplica el porcentaje actual a los pedidos del comercial desde una fecha */
    public static function applyRateFrom($idEmployee, $rate, $dateFrom)
    {
        return Db::getInstance()->execute('UPDATE ' . self::table() . ' p INNER JOIN `' . _DB_PREFIX_ . 'orders` o ON o.id_order = p.id_order
            SET p.commission_rate = ' . (float) $rate . '
            WHERE p.id_employee = ' . (int) $idEmployee . ' AND o.date_add >= \'' . pSQL($dateFrom) . ' 00:00:00\'');
    }

    /* ------------------------------ Cálculo ----------------------------- */

    /** Un registro por pedido con su base, su comisión y si ya cuenta (earned) o está pendiente de cobro (pending) */
    private static function sqlOrders($where)
    {
        $p = _DB_PREFIX_;
        $withShipping = PsmSettings::get('PSM_COMMISSION_BASE') === 'total';
        if ($withShipping) {
            $gross = 'o.total_paid_tax_excl';
        } else {
            // El descuento de «envío gratis» quita el transporte, no producto: no debe bajar la comisión
            $gross = 'GREATEST(0, o.total_products - GREATEST(0, o.total_discounts_tax_excl - IF(EXISTS (SELECT 1 FROM `' . $p . 'order_cart_rule` cr'
                . ' WHERE cr.id_order = o.id_order AND cr.free_shipping = 1 AND cr.deleted = 0), o.total_shipping_tax_excl, 0)))';
        }
        $refund = 'IFNULL((SELECT SUM(IFNULL(sl.total_products_tax_excl, 0)' . ($withShipping ? ' + IFNULL(sl.total_shipping_tax_excl, 0)' : '') . ')'
            . ' FROM `' . $p . 'order_slip` sl WHERE sl.id_order = o.id_order), 0)';

        return 'SELECT b.*, ROUND(b.base * b.commission_rate / 100, 2) AS commission FROM (
            SELECT p.id_order, p.id_employee, p.commission_rate, o.reference, o.date_add, o.id_customer, o.current_state,
                ROUND(GREATEST(0, ' . $gross . ' - ' . $refund . ') / IF(o.conversion_rate > 0, o.conversion_rate, 1), 2) AS base,
                IF(o.current_state IN (' . implode(',', PsmSettings::getCommissionStates()) . '), 1, 0) AS earned,
                IF(o.current_state NOT IN (' . implode(',', array_merge(PsmSettings::getCommissionStates(), PsmSettings::getLostStates())) . '), 1, 0) AS pending
            FROM ' . self::table() . ' p INNER JOIN `' . $p . 'orders` o ON o.id_order = p.id_order
            WHERE ' . $where . ') b';
    }

    private static function between($field, $from, $to)
    {
        return ($from ? ' AND ' . $field . ' >= \'' . pSQL($from) . ' 00:00:00\'' : '') . ($to ? ' AND ' . $field . ' <= \'' . pSQL($to) . ' 23:59:59\'' : '');
    }

    /** Totales por comercial en un periodo (sin fechas, desde siempre) */
    public static function totals($from = '', $to = '', $idEmployee = 0)
    {
        $rows = Db::getInstance()->executeS('SELECT x.id_employee, SUM(x.earned) AS orders, SUM(IF(x.earned = 1, x.base, 0)) AS sales,
                SUM(IF(x.earned = 1, x.commission, 0)) AS commission, SUM(x.pending) AS pending_orders, SUM(IF(x.pending = 1, x.commission, 0)) AS pending_commission
            FROM (' . self::sqlOrders('1' . ($idEmployee ? ' AND p.id_employee = ' . (int) $idEmployee : '') . self::between('o.date_add', $from, $to)) . ') x
            GROUP BY x.id_employee') ?: [];
        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row['id_employee']] = $row;
        }

        return $result;
    }

    /** Resumen de cada comercial: lo del periodo y lo que se le debe en total */
    public static function summary($from, $to, $idEmployee = 0)
    {
        $period = self::totals($from, $to, $idEmployee);
        $all = self::totals('', '', $idEmployee);
        $paid = [];
        foreach (Db::getInstance()->executeS('SELECT id_employee, SUM(amount) AS paid FROM ' . self::table('payment') . ' GROUP BY id_employee') ?: [] as $row) {
            $paid[(int) $row['id_employee']] = (float) $row['paid'];
        }
        $result = [];
        foreach (PsmAssignments::getSalesmen() as $row) {
            $id = (int) $row['id_employee'];
            if ($idEmployee && $id !== (int) $idEmployee) {
                continue;
            }
            $row['customers'] = PsmAssignments::countCustomers($id);
            foreach (['orders', 'sales', 'commission', 'pending_orders', 'pending_commission'] as $key) {
                $row[$key] = isset($period[$id]) ? (float) $period[$id][$key] : 0.0;
            }
            $row['average'] = $row['orders'] ? $row['sales'] / $row['orders'] : 0.0;
            $row['total_commission'] = isset($all[$id]) ? (float) $all[$id]['commission'] : 0.0;
            $row['paid'] = isset($paid[$id]) ? $paid[$id] : 0.0;
            $row['due'] = round($row['total_commission'] - $row['paid'], 2);
            $result[] = $row;
        }

        return $result;
    }

    public static function countOrders($idEmployee, $from, $to)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM ' . self::table() . ' p INNER JOIN `' . _DB_PREFIX_ . 'orders` o ON o.id_order = p.id_order
            WHERE p.id_employee = ' . (int) $idEmployee . self::between('o.date_add', $from, $to));
    }

    public static function employeeOrders($idEmployee, $from, $to, $start = 0, $limit = 0)
    {
        return self::orders('p.id_employee = ' . (int) $idEmployee . self::between('o.date_add', $from, $to), $start, $limit);
    }

    public static function allOrders($from, $to)
    {
        return self::orders('1' . self::between('o.date_add', $from, $to), 0, 0);
    }

    private static function orders($where, $start, $limit)
    {
        return Db::getInstance()->executeS('SELECT x.*, TRIM(CONCAT(IFNULL(c.firstname, \'\'), \' \', IFNULL(c.lastname, \'\'))) AS customer, c.company,
                osl.name AS state, CONCAT(e.firstname, \' \', e.lastname) AS salesman
            FROM (' . self::sqlOrders($where) . ' ORDER BY b.date_add DESC, b.id_order DESC' . ($limit ? ' LIMIT ' . (int) $start . ', ' . (int) $limit : '') . ') x
            LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON c.id_customer = x.id_customer
            LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = x.id_employee
            LEFT JOIN `' . _DB_PREFIX_ . 'order_state_lang` osl ON osl.id_order_state = x.current_state AND osl.id_lang = ' . (int) Context::getContext()->language->id . '
            ORDER BY x.date_add DESC, x.id_order DESC') ?: [];
    }

    /** Últimos 12 meses, con ventas o sin ellas */
    public static function months($idEmployee)
    {
        $first = date('Y-m-01', strtotime(date('Y-m-01') . ' -11 months'));
        $rows = Db::getInstance()->executeS('SELECT DATE_FORMAT(x.date_add, \'%Y-%m\') AS month, SUM(x.earned) AS orders,
                SUM(IF(x.earned = 1, x.base, 0)) AS sales, SUM(IF(x.earned = 1, x.commission, 0)) AS commission
            FROM (' . self::sqlOrders('p.id_employee = ' . (int) $idEmployee . self::between('o.date_add', $first, '')) . ') x
            GROUP BY DATE_FORMAT(x.date_add, \'%Y-%m\')') ?: [];
        $byMonth = array_column($rows, null, 'month');
        $result = [];
        for ($i = 0; $i < 12; ++$i) {
            $time = strtotime(date('Y-m-01') . ' -' . $i . ' months');
            $key = date('Y-m', $time);
            $result[] = [
                'label' => date('m/Y', $time),
                'orders' => isset($byMonth[$key]) ? (int) $byMonth[$key]['orders'] : 0,
                'sales' => isset($byMonth[$key]) ? (float) $byMonth[$key]['sales'] : 0.0,
                'commission' => isset($byMonth[$key]) ? (float) $byMonth[$key]['commission'] : 0.0,
            ];
        }

        return $result;
    }

    public static function topCustomers($idEmployee, $from, $to)
    {
        return Db::getInstance()->executeS('SELECT x.id_customer, SUM(x.earned) AS orders, SUM(IF(x.earned = 1, x.base, 0)) AS sales,
                TRIM(CONCAT(IFNULL(MAX(c.firstname), \'\'), \' \', IFNULL(MAX(c.lastname), \'\'))) AS customer, MAX(c.company) AS company
            FROM (' . self::sqlOrders('p.id_employee = ' . (int) $idEmployee . self::between('o.date_add', $from, $to)) . ') x
            LEFT JOIN `' . _DB_PREFIX_ . 'customer` c ON c.id_customer = x.id_customer
            WHERE x.earned = 1 GROUP BY x.id_customer ORDER BY sales DESC LIMIT 10') ?: [];
    }

    /* ------------------------------- Pagos ------------------------------ */

    public static function payments($idEmployee)
    {
        return Db::getInstance()->executeS('SELECT p.*, CONCAT(e.firstname, \' \', e.lastname) AS added_by FROM ' . self::table('payment') . ' p
            LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = p.id_employee_add
            WHERE p.id_employee = ' . (int) $idEmployee . ' ORDER BY p.date_payment DESC, p.id_payment DESC') ?: [];
    }

    public static function addPayment($idEmployee, $amount, $date, $note, $idEmployeeAdd)
    {
        return Db::getInstance()->insert('personalsalesmen_payment', [
            'id_employee' => (int) $idEmployee,
            'amount' => round((float) $amount, 2),
            'date_payment' => pSQL($date),
            'note' => pSQL(Tools::substr($note, 0, 255)),
            'id_employee_add' => (int) $idEmployeeAdd,
            'date_add' => date('Y-m-d H:i:s'),
        ]);
    }

    public static function deletePayment($idPayment, $idEmployee)
    {
        return Db::getInstance()->delete('personalsalesmen_payment', 'id_payment = ' . (int) $idPayment . ' AND id_employee = ' . (int) $idEmployee);
    }

    /* ----------------------- Clientes sin comprar ----------------------- */

    /** Clientes que compraron alguna vez y llevan esos días sin hacerlo */
    public static function inactiveCustomers($idEmployee, $days, $start = 0, $limit = 0)
    {
        return Db::getInstance()->executeS('SELECT t.*, CONCAT(e.firstname, \' \', e.lastname) AS salesman FROM ('
            . self::sqlInactive($idEmployee, $days, true) . ' ORDER BY last_order DESC' . ($limit ? ' LIMIT ' . (int) $start . ', ' . (int) $limit : '') . ') t
            LEFT JOIN `' . _DB_PREFIX_ . 'employee` e ON e.id_employee = t.id_owner ORDER BY t.last_order DESC') ?: [];
    }

    public static function countInactive($idEmployee, $days)
    {
        return (int) Db::getInstance()->getValue('SELECT COUNT(*) FROM (' . self::sqlInactive($idEmployee, $days, false) . ') t');
    }

    private static function sqlInactive($idEmployee, $days, $full)
    {
        return 'SELECT c.id_customer' . ($full ? ', c.firstname, c.lastname, c.company, c.email, o.last_order, o.orders, '
                . PsmAssignments::sqlOwner('c.id_customer') . ' AS id_owner, DATEDIFF(NOW(), o.last_order) AS days' : '') . '
            FROM `' . _DB_PREFIX_ . 'customer` c
            INNER JOIN (SELECT id_customer, MAX(date_add) AS last_order, COUNT(*) AS orders FROM `' . _DB_PREFIX_ . 'orders` WHERE valid = 1 GROUP BY id_customer) o
                ON o.id_customer = c.id_customer
            WHERE c.deleted = 0 AND c.active = 1 AND o.last_order < DATE_SUB(NOW(), INTERVAL ' . max(1, (int) $days) . ' DAY)
                AND ' . ($idEmployee ? PsmAssignments::sqlHasCustomer($idEmployee, 'c.id_customer') : PsmAssignments::sqlOwner('c.id_customer') . ' > 0');
    }
}
