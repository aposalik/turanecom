<?php
// pricing.php
function getPrices() {
    global $conn;
    
    $prices = [];
    $sql = "SELECT service_key, price FROM services_pricing WHERE is_active = 1";
    $result = $conn->query($sql);
    
    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $prices[$row['service_key']] = $row['price'];
        }
    }
    
    return $prices;
}

// Fiyatları al
$prices = getPrices();

// Varsayılan fiyatlar (veritabanından çekilemezse)
$default_prices = [
    'company_setup_llc' => 399.00,
    'company_setup_ccorp' => 499.00,
    'tax_package' => 699.00,
    'itin_service' => 299.00,
    'ein_application' => 199.00,
    'address_package' => 349.00,
    'express_itin' => 499.00,
    'consulting_service' => 350.00,
    'consulting_30_min' => 250.00,
    'state_report' => 99.00,
    'wyoming_state_fee' => 100.00,
    'delaware_state_fee' => 150.00,
    'nevada_state_fee' => 200.00,
    'stripe_setup' => 199.00,
    'payoneer_setup' => 199.00,
    'mercury_setup' => 299.00,
    'wise_setup' => 199.00,
    'paypal_setup' => 199.00,
    'website_setup' => 599.00
];

// Veritabanından çekilenlerle varsayılan fiyatları birleştir
$prices = array_merge($default_prices, $prices);
?>