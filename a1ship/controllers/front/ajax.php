<?php
/*
 * AJAX Controller for A1ship Module
 *
 * Endpoint: index.php?fc=module&module=a1ship&controller=ajax&id_product={id_product}
 * Optional: &debug=1 to show debug information
 * 
 * Returns JSON: {"success": true, "error": "", "carrier_name": "Carrier Name", "shipping_cost": 0, "shipping_cost": 10.50, "currency": "USD", "shipping_cost_formatted": "$10.50"} 
 * or {"success": false, "error": "message"}* 
 * Contains extra "debug" field if debug=1 is passed
 *
 * Sample JavaScript usage:

fetch('index.php?fc=module&module=a1ship&controller=ajax&id_product=123')
    .then(response => response.json())
    .then(data => {
        if (data.error) {
            console.error(data.error);
        } else {
            console.log('Lowest shipping:', data);
        }
    })
    .catch(error => console.error('Error:', error));
 

 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class A1shipAjaxModuleFrontController extends ModuleFrontController
{
    public function initContent()
    {
        parent::initContent();
        header('Content-Type: application/json');

        $id_product = (int)Tools::getValue('id_product');
        if (!$id_product) {
            die(json_encode(['error' => 'Invalid product ID']));
        }

        $showDebug = Tools::getValue('debug', false);

        $product = new Product($id_product);
        if (!$product->id) {
            die(json_encode(['error' => 'Product not found']));
        }

        $service = new A1ShipService($this->context);
        $lowestShipping = $service->getLowestShippingCost($product);

        if (null !== $lowestShipping) {
            $r = [
                'success' => true,
                'error' => '',
                'carrier_name' => $lowestShipping['carrier']['name'],
                'shipping_cost' => $lowestShipping['cost'],
                'currency' => $lowestShipping['currency'],
                'shipping_cost_formatted' => $this->context->currentLocale->formatPrice($lowestShipping['cost'], $lowestShipping['currency'])
            ];            
        } else {
            $r = [
                'success' => false, 
                'error' => 'No shipping methods available'
            ];            
        }

        if ($showDebug) {
            $r['debug'] = $service->getDebugInfo();
        }   


        echo json_encode($r);
        die;
    }
}