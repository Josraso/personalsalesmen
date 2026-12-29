<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_6_0_0($module)
{
    PsmInstaller::removeOldVersion();
    $module->unregisterHook('displayBackOfficeHeader');

    // En 5.x la restricción valía para todos los perfiles menos SuperAdmin: se respeta si estaba activada
    if (Configuration::get('PSM_RESTRICTION_ENABLED') && Configuration::getGlobalValue('PSM_RESTRICTED_PROFILES') === false) {
        $ids = [];
        foreach (Profile::getProfiles((int) Configuration::get('PS_LANG_DEFAULT')) as $profile) {
            if ((int) $profile['id_profile'] !== (int) _PS_ADMIN_PROFILE_) {
                $ids[] = (int) $profile['id_profile'];
            }
        }
        PsmSettings::setIds('PSM_RESTRICTED_PROFILES', $ids);
    }
    Configuration::deleteByName('PSM_RESTRICTION_ENABLED');

    return PsmInstaller::installTables()
        && PsmSettings::installDefaults()
        && $module->registerMissingHooks();
}
