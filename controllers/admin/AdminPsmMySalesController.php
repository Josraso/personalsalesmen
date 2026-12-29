<?php
/**
 * «Mis ventas»: lo que ve cada comercial de sí mismo
 *
 * @author josra
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class AdminPsmMySalesController extends ModuleAdminController
{
    public function __construct()
    {
        $this->bootstrap = true;
        parent::__construct();
        $this->meta_title = $this->module->l('Mis ventas', 'adminpsmmysales');
    }

    public function initContent()
    {
        if ($this->viewAccess()) {
            $this->content .= (new PsmBackoffice($this->module))->runOwn((int) $this->context->employee->id);
        }
        parent::initContent();
    }
}
