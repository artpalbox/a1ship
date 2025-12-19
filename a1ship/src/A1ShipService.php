<?php

class A1ShipService {

    protected $context;
    protected $debug = [];

    public function __construct($context = null) {
        $this->context = $context ?: Context::getContext();
    }

    /**
     * @param Product|int $product Product object or id_product
     * @return array|null
     */
    public function getLowestShippingCost($product) {
        
        if (is_scalar($product)) {
            $product = new Product((int)$product);
        }

        $currency = $this->context->currency;
        if (!$product || !$product->id) {
            return null;
        }

        $cart = $this->createTempCart();
        
        // Add the product to the cart
        $cart->updateQty(1, $product->id);

        // Get available carriers
        $carriers = $this->getCarriersToCheck();

        $minCost = null;
        $minCarrier = null;

        $this->debug = [];
        foreach ($carriers as $carrier) {
            $cost = $cart->getPackageShippingCost($carrier['id_carrier']);
            $this->debug[] = [
                'id_product' => $product->id,
                'carrier_name' => $carrier['name'],
                'id_carrier' => $carrier['id_carrier'],
                'cost' => $cost
            ];

            if (false !== $cost 
            && (null === $minCost || $cost < $minCost)) {
                $minCost = $cost;
                $minCarrier = $carrier;
            }
        }

        // Clean up the temporary cart
        $cart->delete();

        if (null === $minCost) {
            return null;
        }

        return [
            'carrier' => $minCarrier,
            'cost' => $minCost,
            'currency' => $currency->iso_code
        ];
        
    }

    /**
     * @return array Debug from last getLowestShippingCost call
     */
    public function getDebugInfo() {
        return $this->debug;
    }

    protected function getCarriersToCheck() {
        $carriers = Carrier::getCarriers($this->context->language->id, true, false, false, null, Carrier::ALL_CARRIERS);
        return $carriers;
    }

    protected function createTempCart() {
        // Create a temporary cart to simulate shipping costs
        $cart = new Cart();
        $cart->id_customer = $this->context->customer->id ?: 0;
        $cart->id_address_delivery = $this->context->cart->id_address_delivery ?: Configuration::get('PS_SHOP_ADDR_ID');
        $cart->id_address_invoice = $this->context->cart->id_address_invoice ?: Configuration::get('PS_SHOP_ADDR_ID');
        $cart->id_currency = $this->context->currency->id;
        $cart->id_lang = $this->context->language->id;
        $cart->add();

        return $cart;
    }
}