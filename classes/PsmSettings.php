<?php
/**
 * Ajustes del módulo, siempre completos y comunes a todas las tiendas
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class PsmSettings
{
    private static $defaults = [
        'PSM_RESTRICTED_PROFILES' => '',
        'PSM_MANAGER_PROFILES' => '',
        'PSM_PROFILE_ID' => 0,
        'PSM_PROFILE_AREAS' => 'orders,orders_create,customers,customers_edit,carts',
        'PSM_PROFILE_MENUS' => '',
        'PSM_PROFILE_SAVED' => '',
        'PSM_BLOCK_STATS' => 1,
        'PSM_EMAIL_NOTIFICATIONS' => 1,
        'PSM_COMMISSION_BASE' => 'products',
        'PSM_COMMISSION_STATES' => '',
        'PSM_DEFAULT_RATE' => 0,
        'PSM_SHOW_DASHBOARD' => 0,
        'PSM_SHOW_CUSTOMER' => 0,
        'PSM_INACTIVE_DAYS' => 90,
        'PSM_INACTIVE_FREQ' => 0,
        'PSM_INACTIVE_TS' => 0,
        'PSM_ADMIN_DIR' => '',
    ];

    public static function get($key)
    {
        $value = Configuration::getGlobalValue($key);

        return $value === false || $value === null ? self::$defaults[$key] : $value;
    }

    public static function set($key, $value)
    {
        return Configuration::updateGlobalValue($key, $value);
    }

    /** Lista de números guardada separada por comas */
    public static function getIds($key)
    {
        return array_values(array_filter(array_map('intval', explode(',', (string) self::get($key)))));
    }

    public static function setIds($key, $ids)
    {
        $ids = is_array($ids) ? array_filter(array_unique(array_map('intval', $ids))) : [];

        return self::set($key, implode(',', $ids));
    }

    public static function installDefaults()
    {
        foreach (self::$defaults as $key => $value) {
            if (Configuration::getGlobalValue($key) === false) {
                self::set($key, $value);
            }
        }

        return true;
    }

    public static function deleteAll()
    {
        foreach (array_keys(self::$defaults) as $key) {
            Configuration::deleteByName($key);
        }
        Configuration::deleteByName('PSM_RESTRICTION_ENABLED');
    }

    /** La carpeta del back-office solo se conoce desde dentro: hace falta para el enlace de los correos */
    public static function rememberAdminDir()
    {
        if (defined('_PS_ADMIN_DIR_') && self::get('PSM_ADMIN_DIR') !== basename(_PS_ADMIN_DIR_)) {
            self::set('PSM_ADMIN_DIR', basename(_PS_ADMIN_DIR_));
        }
    }

    /** Estados de pedido que dan comisión: los elegidos o, si no se ha elegido ninguno, los que cuentan como pagados */
    public static function getCommissionStates()
    {
        $ids = self::getIds('PSM_COMMISSION_STATES');
        if (!$ids) {
            $rows = Db::getInstance()->executeS('SELECT id_order_state FROM `' . _DB_PREFIX_ . 'order_state` WHERE paid = 1');
            $ids = array_map('intval', array_column($rows ?: [], 'id_order_state'));
        }

        return $ids ?: [0];
    }

    /** Cancelado, error de pago y reembolsado: ni dan comisión ni están pendientes de cobro */
    public static function getLostStates()
    {
        $ids = [];
        foreach (['PS_OS_CANCELED', 'PS_OS_ERROR', 'PS_OS_REFUND'] as $key) {
            $ids[] = (int) Configuration::get($key);
        }

        return $ids;
    }
}
