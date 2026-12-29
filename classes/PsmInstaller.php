<?php
/**
 * Tablas del módulo y paso desde las versiones 5.x
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class PsmInstaller
{
    public static function installTables()
    {
        $db = Db::getInstance();
        $p = _DB_PREFIX_ . 'personalsalesmen_';
        $end = ') ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4';

        $assignment = '(
            `id_assignment` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `id_employee` INT UNSIGNED NOT NULL,
            `id_customer` INT UNSIGNED NOT NULL DEFAULT 0,
            `id_group` INT UNSIGNED NOT NULL DEFAULT 0,
            `is_backup` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_assignment`),
            UNIQUE KEY `psm_unique` (`id_employee`, `id_customer`, `id_group`),
            KEY `psm_customer` (`id_customer`),
            KEY `psm_group` (`id_group`)
        ' . $end;

        $ok = self::migrateAssignments($assignment)
            && $db->execute('CREATE TABLE IF NOT EXISTS `' . $p . 'assignment` ' . $assignment)
            && $db->execute('CREATE TABLE IF NOT EXISTS `' . $p . 'employee` (
                `id_employee` INT UNSIGNED NOT NULL,
                `commission_rate` DECIMAL(5,2) NOT NULL DEFAULT 0,
                `phone` VARCHAR(32) NOT NULL DEFAULT \'\',
                `show_to_customer` TINYINT(1) UNSIGNED NOT NULL DEFAULT 1,
                `prev_profile` INT UNSIGNED NOT NULL DEFAULT 0,
                `prev_tab` INT UNSIGNED NOT NULL DEFAULT 0,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_employee`)
            ' . $end)
            && $db->execute('CREATE TABLE IF NOT EXISTS `' . $p . 'order` (
                `id_order` INT UNSIGNED NOT NULL,
                `id_employee` INT UNSIGNED NOT NULL,
                `commission_rate` DECIMAL(5,2) NOT NULL DEFAULT 0,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_order`),
                KEY `psm_employee` (`id_employee`)
            ' . $end)
            && $db->execute('CREATE TABLE IF NOT EXISTS `' . $p . 'payment` (
                `id_payment` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_employee` INT UNSIGNED NOT NULL,
                `amount` DECIMAL(20,2) NOT NULL,
                `date_payment` DATE NOT NULL,
                `note` VARCHAR(255) NOT NULL DEFAULT \'\',
                `id_employee_add` INT UNSIGNED NOT NULL DEFAULT 0,
                `date_add` DATETIME NOT NULL,
                PRIMARY KEY (`id_payment`),
                KEY `psm_employee` (`id_employee`)
            ' . $end)
            && $db->execute('CREATE TABLE IF NOT EXISTS `' . $p . 'rule` (
                `id_rule` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `id_employee` INT UNSIGNED NOT NULL,
                `id_country` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_state` INT UNSIGNED NOT NULL DEFAULT 0,
                `id_group` INT UNSIGNED NOT NULL DEFAULT 0,
                `position` INT UNSIGNED NOT NULL DEFAULT 0,
                PRIMARY KEY (`id_rule`)
            ' . $end);

        // Columnas añadidas en 6.1.0
        if ($ok && !$db->executeS('SHOW COLUMNS FROM `' . $p . 'employee` LIKE \'prev_profile\'')) {
            $ok = $db->execute('ALTER TABLE `' . $p . 'employee`
                ADD `prev_profile` INT UNSIGNED NOT NULL DEFAULT 0, ADD `prev_tab` INT UNSIGNED NOT NULL DEFAULT 0');
        }

        // Todo empleado con cartera es un comercial
        return $ok && $db->execute('INSERT IGNORE INTO `' . $p . 'employee` (id_employee, commission_rate, date_add)
            SELECT DISTINCT id_employee, ' . (float) PsmSettings::get('PSM_DEFAULT_RATE') . ', NOW() FROM `' . $p . 'assignment`');
    }

    /** La tabla de 5.x rechazaba las altas y guardaba también las borradas: se rehace con lo que valía */
    private static function migrateAssignments($structure)
    {
        $db = Db::getInstance();
        $table = _DB_PREFIX_ . 'personalsalesmen_assignment';
        if (!$db->executeS('SHOW TABLES LIKE \'' . pSQL($table) . '\'')
            || $db->executeS('SHOW COLUMNS FROM `' . $table . '` LIKE \'is_backup\'')) {
            return true;
        }

        return $db->execute('DROP TABLE IF EXISTS `' . $table . '_new`')
            && $db->execute('CREATE TABLE `' . $table . '_new` ' . $structure)
            && $db->execute('INSERT IGNORE INTO `' . $table . '_new` (id_employee, id_customer, id_group, is_backup, date_add)
                SELECT id_employee, IFNULL(id_customer, 0), IFNULL(id_group, 0), 0, date_add
                FROM `' . $table . '` WHERE active = 1 ORDER BY id_assignment')
            && $db->execute('DROP TABLE `' . $table . '`')
            && $db->execute('RENAME TABLE `' . $table . '_new` TO `' . $table . '`');
    }

    public static function dropTables()
    {
        $ok = true;
        foreach (['assignment', 'employee', 'order', 'payment', 'rule'] as $table) {
            $ok = Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'personalsalesmen_' . $table . '`') && $ok;
        }

        return $ok;
    }

    /** Menú lateral y archivos de 5.x que ya no se usan (actualizar no borra archivos) */
    public static function removeOldVersion()
    {
        $idTab = (int) Tab::getIdFromClassName('AdminPersonalSalesmen');
        if ($idTab) {
            (new Tab($idTab))->delete();
        }

        $dir = _PS_MODULE_DIR_ . 'personalsalesmen/';
        foreach (['src', 'config', 'sql', 'views/templates/emails'] as $folder) {
            if (is_dir($dir . $folder)) {
                Tools::deleteDirectory($dir . $folder, true);
            }
        }
        $files = ['controllers/admin/AdminPersonalSalesmenController.php', 'autoload.php', 'check_hooks.php', 'clean_and_reload.php', 'debug.php', 'diagnose_hooks.php', 'fix_hooks_db.php',
            'investigate_cache.php', 'regenerate_hooks_cache.php', 'test_module.php', 'composer.json', 'module_load.log', 'hook_test.log',
            'views/templates/admin/assignments.html.twig', 'views/templates/admin/configure.html.twig', 'views/templates/admin/index.html.twig'];
        foreach ($files as $file) {
            if (is_file($dir . $file)) {
                @unlink($dir . $file);
            }
        }
    }
}
