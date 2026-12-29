<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_6_1_0($module)
{
    // Los empleados siguen con el perfil que tienen: el nuevo se da a cada uno desde su ficha
    return PsmInstaller::installTables()
        && PsmSettings::installDefaults()
        && PsmProfile::ensure()
        && $module->registerMissingHooks();
}
