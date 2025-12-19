<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once _PS_MODULE_DIR_ . '/a1ship/src/A1ShipService.php';

class A1ship extends Module
{
    public function __construct()
    {
        $this->name = 'a1ship';
        $this->tab = 'shipping_logistics';
        $this->version = '1.0.0';
        $this->author = 'Artur Paluszyński';
        $this->need_instance = 0;
        $this->ps_versions_completeness = array('min' => '1.7.0.0', 'max' => _PS_VERSION_);
        $this->bootstrap = true;

        parent::__construct();

        $this->displayName = $this->l('A1 Ship');
        $this->description = $this->l('Shows the lowest shipping cost for the product on the product page');
        $this->confirmUninstall = $this->l('Are you sure you want to uninstall?');
    }

    public function install()
    {
        if (!parent::install() || !$this->registerHook('displayProductAdditionalInfo')) {
            return false;
        }
        return true;
    }

    public function uninstall()
    {
        if (!parent::uninstall()) {
            return false;
        }
        return true;
    }

    public function hookDisplayProductAdditionalInfo($params)
    {        
        $service = new A1ShipService($this->context);
        $product = $this->context->controller->getProduct();
        $lowestShipping = $service->getLowestShippingCost($product);

        if (null !== $lowestShipping) {
            $this->context->smarty->assign(array(
                'carrier_name' => $lowestShipping['carrier']['name'],
                'shipping_cost' => $this->context->currentLocale->formatPrice($lowestShipping['cost'], $lowestShipping['currency'])
            ));
            return $this->display(__FILE__, 'a1ship.tpl');
        }

        return '';
    }
}