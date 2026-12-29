<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

function upgrade_module_5_0_2($module)
{
    return $module->getUpdater()->registerHooks();
}
