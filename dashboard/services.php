<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
require_once 'pricing.php'; // Fiyat verilerini yükle
session_start();

// Oturum kontrolü
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Kullanıcı bilgilerini al
$user_id = $_SESSION['user_id'];

$companyId = $_SESSION['selected_company_id'];

// Şirket bilgilerini al
$companyQuery = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state 
                FROM company_registrations cr 
                LEFT JOIN company_details cd ON cr.id = cd.registration_id 
                WHERE cr.id = ? AND cr.user_id = ?";

$companyStmt = $conn->prepare($companyQuery);
$companyStmt->bind_param("ii", $companyId, $user_id);
$companyStmt->execute();
$companyResult = $companyStmt->get_result();

$company = $companyResult->fetch_assoc();

// Mevcut hizmetleri kontrol et
$servicesQuery = "SELECT * FROM company_services WHERE registration_id = ?";
$servicesStmt = $conn->prepare($servicesQuery);
$servicesStmt->bind_param("i", $companyId);
$servicesStmt->execute();
$servicesResult = $servicesStmt->get_result();
$services = $servicesResult->fetch_assoc();

// Ek hizmetleri kontrol et (yeni tablo)
$extraServicesQuery = "SELECT * FROM extra_services WHERE company_id = ? ORDER BY purchase_date DESC";
$extraServicesStmt = $conn->prepare($extraServicesQuery);
$extraServicesStmt->bind_param("i", $companyId);
$extraServicesStmt->execute();
$extraServicesResult = $extraServicesStmt->get_result();
$extraServices = [];

while ($row = $extraServicesResult->fetch_assoc()) {
    $extraServices[] = $row;
}

// Aktif üyelikleri ve hizmetleri tespit et
$activeServices = [];
if ($services) {
    if ($services['tax_package']) $activeServices[] = 'tax_package';
    if ($services['itin_service']) $activeServices[] = 'itin_service';
    if ($services['ein_application']) $activeServices[] = 'ein_application';
    if ($services['express_itin']) $activeServices[] = 'express_itin';
    if ($services['address_package']) $activeServices[] = 'address_package';
    if ($services['consulting_service']) $activeServices[] = 'consulting_service';
    if ($services['consulting_30_min']) $activeServices[] = 'consulting_30_min';
    if ($services['accounting_service']) $activeServices[] = 'accounting_service';
    if ($services['fincen_boi_report']) $activeServices[] = 'fincen_boi_report';
    if ($services['state_report']) $activeServices[] = 'state_report';
    if ($services['us_phone_number']) $activeServices[] = 'us_phone_number';
    if ($services['website_setup']) $activeServices[] = 'website_setup';
    if ($services['mail_forwarding']) $activeServices[] = 'mail_forwarding';
    // Ek hizmetleri kontrol et (sütun varsa)
    if (isset($services['stripe']) && $services['stripe']) $activeServices[] = 'stripe';
    if (isset($services['payoneer']) && $services['payoneer']) $activeServices[] = 'payoneer';
    if (isset($services['mercury']) && $services['mercury']) $activeServices[] = 'mercury';
    if (isset($services['wise']) && $services['wise']) $activeServices[] = 'wise';
    if (isset($services['paypal']) && $services['paypal']) $activeServices[] = 'paypal';
}

// Veritabanından tüm hizmet bilgilerini al
$allServicesQuery = "SELECT * FROM services_pricing WHERE is_active = 1";
$allServicesResult = $conn->query($allServicesQuery);
$availableServices = [];

// Veritabanından alınan hizmetleri işle
if ($allServicesResult->num_rows > 0) {
    while ($row = $allServicesResult->fetch_assoc()) {
        $serviceKey = $row['service_key'];
        $availableServices[$serviceKey] = [
            'title' => $row['service_name'],
            'description' => $row['description'] ?? '',
            'price' => (float)$row['price'],
            'old_price' => !empty($row['old_price']) ? (float)$row['old_price'] : null,
            'icon_url' => $row['icon_url'] ?? '',
            'features' => $row['features'] ?? '',
            'action_url' => $row['action_url'] ?? 'https://wa.me/908503057423',
            'action_text' => $row['action_text'] ?? 'İletişime Geç'
        ];
    }
}

// Varsayılan hizmet ikonları (eğer veritabanında ikon URL yoksa bunlar kullanılır)
$defaultIcons = [
    'tax_package' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>',
    'itin_service' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2" /></svg>',
    'ein_application' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>',
    'express_itin' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>',
    'address_package' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>',
    'consulting_service' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
    'consulting_30_min' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>',
    'accounting_service' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>',
    'fincen_boi_report' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>',
    'state_report' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>',
    'us_phone_number' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" /></svg>',
    'website_setup' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" /></svg>',
    'mail_forwarding' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>',
    'stripe' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>',
    'payoneer' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>',
    'mercury' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>',
    'wise' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>',
    'paypal' => '<svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" /></svg>'
];

// Tüm service_keys için veritabanında yoksa defaultIcons'dan al
foreach ($defaultIcons as $key => $defaultIcon) {
    if (!isset($availableServices[$key])) {
        $availableServices[$key] = [
            'title' => ucwords(str_replace('_', ' ', $key)),
            'description' => '',
            'price' => $prices[$key] ?? 99,
            'icon' => $defaultIcon,
            'icon_url' => '' // Varsayılan olarak boş
        ];
    } else {
        // icon_url varsa SVG kodunu oluştur, yoksa varsayılan ikonu kullan
        if (!empty($availableServices[$key]['icon_url'])) {
            // Eğer harici bir URL ise <img> tag'i oluştur
            if (filter_var($availableServices[$key]['icon_url'], FILTER_VALIDATE_URL)) {
                $availableServices[$key]['icon'] = '<img src="' . htmlspecialchars($availableServices[$key]['icon_url']) . '" alt="' . htmlspecialchars($availableServices[$key]['title']) . '" class="h-8 w-8 object-contain">';
            } else {
                // SVG içeriyorsa doğrudan kullan
                $availableServices[$key]['icon'] = $availableServices[$key]['icon_url'];
            }
        } else {
            $availableServices[$key]['icon'] = $defaultIcon;
        }
    }
}

// Ödeme işlemini gerçekleştir (POST isteği ile)
$paymentMessage = '';
$paymentError = '';

// POST verilerini logla
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("POST verileri: " . print_r($_POST, true));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['purchase_service'])) {
    try {
        if (!isset($_POST['service_key']) || !isset($_POST['service_name']) || !isset($_POST['service_price'])) {
            throw new Exception("Eksik form verileri. Lütfen tüm alanları doldurun.");
        }
        
        $serviceKey = $_POST['service_key'];
        $serviceName = $_POST['service_name'];
        $servicePrice = floatval($_POST['service_price']);
        $paymentMethod = isset($_POST['payment_method']) ? $_POST['payment_method'] : 'credit_card';
        
        error_log("İşleniyor - Servis: " . $serviceKey . ", İsim: " . $serviceName . ", Fiyat: " . $servicePrice);
        
        // Ek bilgileri al
        $cardNumber = isset($_POST['card_number']) ? $_POST['card_number'] : '';
        $expiryDate = isset($_POST['expiry_date']) ? $_POST['expiry_date'] : '';
        $cvv = isset($_POST['cvv']) ? $_POST['cvv'] : '';
        
        // Extra services tablosunun varlığını kontrol et
        $tableCheckQuery = "SHOW TABLES LIKE 'extra_services'";
        $tableResult = $conn->query($tableCheckQuery);
        
        if ($tableResult->num_rows == 0) {
            // Tablo yoksa oluştur
            $createTableQuery = "CREATE TABLE IF NOT EXISTS `extra_services` (
                `id` int(11) NOT NULL AUTO_INCREMENT,
                `company_id` int(11) NOT NULL,
                `service_key` varchar(50) NOT NULL,
                `service_name` varchar(255) NOT NULL,
                `price` decimal(10,2) NOT NULL,
                `payment_method` enum('credit_card','bank_transfer','other') NOT NULL DEFAULT 'credit_card',
                `status` enum('pending','active','cancelled','expired') NOT NULL DEFAULT 'pending',
                `purchase_date` datetime NOT NULL,
                `expiry_date` datetime DEFAULT NULL,
                `renewal_status` enum('auto','manual','none') DEFAULT 'none',
                `transaction_id` varchar(255) DEFAULT NULL,
                `notes` text DEFAULT NULL,
                `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
                `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                PRIMARY KEY (`id`),
                KEY `company_id` (`company_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
            
            if (!$conn->query($createTableQuery)) {
                throw new Exception("Tablo oluşturma hatası: " . $conn->error);
            }
            error_log("Extra services tablosu oluşturuldu");
        }
        
        // Ödeme detaylarını kaydet
        $paymentNotes = '';
        if ($paymentMethod === 'credit_card') {
            // Kredi kartının son 4 hanesi
            $last4 = substr(str_replace(' ', '', $cardNumber), -4);
            $paymentNotes = "Kredi kartı ile ödeme (Son 4 hane: $last4)";
        } else {
            $paymentNotes = "Banka havalesi ile ödeme";
        }
        
        // Veritabanına kaydet
        $insertExtraServiceQuery = "INSERT INTO extra_services 
            (company_id, service_key, service_name, price, payment_method, status, purchase_date, notes) 
            VALUES (?, ?, ?, ?, ?, 'pending', NOW(), ?)";
        
        $insertStmt = $conn->prepare($insertExtraServiceQuery);
        
        if ($insertStmt === false) {
            throw new Exception("SQL hazırlama hatası: " . $conn->error);
        }
        
        $insertStmt->bind_param("issdss", $companyId, $serviceKey, $serviceName, $servicePrice, $paymentMethod, $paymentNotes);
        
        if (!$insertStmt->execute()) {
            throw new Exception("Servis kaydedilirken hata: " . $insertStmt->error);
        }
        
        $newServiceId = $conn->insert_id;
        error_log("Yeni servis kaydedildi. ID: " . $newServiceId);
        
        // Ödeme kaydını oluştur
        $insertPaymentQuery = "INSERT INTO company_payments 
            (registration_id, service_id, payment_method, amount, currency, status, notes, created_at) 
            VALUES (?, ?, ?, ?, 'USD', 'pending', ?, NOW())";
        
        $paymentNotes = $serviceName . ' hizmet satın alımı';
        $insertPaymentStmt = $conn->prepare($insertPaymentQuery);
        
        if ($insertPaymentStmt === false) {
            throw new Exception("Ödeme SQL hazırlama hatası: " . $conn->error);
        }
        
        $insertPaymentStmt->bind_param("iisds", $companyId, $newServiceId, $paymentMethod, $servicePrice, $paymentNotes);
        
        if (!$insertPaymentStmt->execute()) {
            throw new Exception("Ödeme kaydedilirken hata: " . $insertPaymentStmt->error);
        }
        
        $paymentMessage = "Hizmet satın alma işleminiz başarıyla kaydedildi. Ödeme onayı sonrası hizmetiniz aktifleştirilecektir.";
        error_log("Ödeme kaydedildi.");
        
        // Yeni eklenen servisleri getir
        $extraServicesStmt->execute();
        $extraServicesResult = $extraServicesStmt->get_result();
        $extraServices = [];
        
        while ($row = $extraServicesResult->fetch_assoc()) {
            $extraServices[] = $row;
        }
    } catch (Exception $e) {
        $paymentError = "Hata: " . $e->getMessage();
        error_log("Satın alma hatası: " . $e->getMessage());
    }
}
// Sayfa başlığı
$pageTitle = "Hizmet Yönetimi";

include "header.php";
?>

<style>
    /* Modern tasarım için özel stiller */
    .service-card {
        transition: all 0.3s ease;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.05);
        height: 100%;
        display: flex;
        flex-direction: column;
    }
    
    .service-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
    }
    
    .service-card .icon-wrapper {
        width: 56px;
        height: 56px;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 12px;
    }
    
    .active-service {
        background: linear-gradient(135deg, #e9ffef 0%, #c6f6d9 100%);
        border-left: 4px solid #10b981;
    }
    
    .active-service .icon-wrapper {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
    }

    service .icon-wrapper {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        color: white;
    }
    
    .pending-service {
        background: linear-gradient(135deg, #fff9eb 0%, #ffedd5 100%);
        border-left: 4px solid #f59e0b;
    }
    
    .pending-service .icon-wrapper {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        color: white;
    }
    
    .available-service {
        background: white;
        border: 1px solid #e5e7eb;
    }
    
    .available-service .icon-wrapper {
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        color: white;
    }
    
    .status-badge {
        font-size: 0.75rem;
        padding: 0.25rem 0.75rem;
        border-radius: 9999px;
        font-weight: 600;
    }
    
    .status-active {
        background-color: rgba(16, 185, 129, 0.1);
        color: #059669;
    }
    
    .status-pending {
        background-color: rgba(245, 158, 11, 0.1);
        color: #d97706;
    }
    
    .btn-purchase {
        background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        color: white;
        font-weight: 500;
        padding: 0.5rem 1rem;
        border-radius: 8px;
        transition: all 0.2s ease;
    }
    
    .btn-purchase:hover {
        background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
        transform: translateY(-2px);
    }
    
    .heading-gradient {
        background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
        -webkit-background-clip: text;
        background-clip: text;
        color: transparent;
    }
    
    .section-header {
        border-radius: 12px;
        padding: 1.5rem;
        margin-bottom: 1.5rem;
    }
    
    .active-services-header {
        background: linear-gradient(135deg, #e9f5ff 0%, #dbeafe 100%);
        border-left: 4px solid #3b82f6;
    }
    
    .available-services-header {
        background: linear-gradient(135deg, #f0f9ff 0%, #e0f2fe 100%);
        border-left: 4px solid #0ea5e9;
    }
    
    .modal-content {
        border-radius: 16px;
        overflow: hidden;
    }
    
    .modal-header {
        background: linear-gradient(135deg, #e9f5ff 0%, #dbeafe 100%);
    }
    
    .fade-in-up {
        animation: fadeInUp 0.6s ease-out forwards;
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(20px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
</style>

<main class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12">
    <div class="w-full">
        <!-- Üst Başlık -->
        <div class="mb-8">
            <h2 class="text-3xl font-bold heading-gradient">Hizmet ve Abonelik Yönetimi</h2>
            <p class="text-gray-600 mt-2">
                <?php echo !empty($company['company_name']) ? htmlspecialchars($company['company_name']) : htmlspecialchars($company['first_name'] . ' ' . $company['last_name']); ?> için aktif hizmetlerinizi yönetin ve yeni hizmetler satın alın
            </p>
        </div>
        
        <!-- Başarılı/Hata Mesajları -->
        <?php if (!empty($paymentMessage)): ?>
        <div class="mb-6 bg-green-50 border-l-4 border-green-500 text-green-700 px-6 py-4 rounded-lg shadow-sm fade-in-up">
            <div class="flex items-center">
                <svg class="h-6 w-6 mr-3 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="font-medium"><?php echo $paymentMessage; ?></p>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($paymentError)): ?>
        <div class="mb-6 bg-red-50 border-l-4 border-red-500 text-red-700 px-6 py-4 rounded-lg shadow-sm fade-in-up">
            <div class="flex items-center">
                <svg class="h-6 w-6 mr-3 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="font-medium"><?php echo $paymentError; ?></p>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Aktif Hizmetler -->
        <div class="mb-8">
            <div class="section-header active-services-header">
                <h3 class="text-xl font-bold text-gray-900 flex items-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Aktif ve Bekleyen Hizmetleriniz
                </h3>
                <p class="text-sm text-gray-600 mt-1">Şirket kuruluşu sırasında ve sonrasında satın aldığınız hizmetler</p>
            </div>
            
            <?php if (count($activeServices) > 0 || count($extraServices) > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php 
                // Temel paket hizmetleri
                foreach ($activeServices as $serviceKey): 
                    if (isset($availableServices[$serviceKey])):
                        $service = $availableServices[$serviceKey];
                ?>
                <div class="service-card active-service fade-in-up">
                    <div class="p-6">
                        <div class="flex items-start mb-4">
                            <div class="icon-wrapper flex-shrink-0">
                                <?php echo isset($service['icon']) ? $service['icon'] : $defaultIcons[$serviceKey]; ?>
                            </div>
                            <div class="ml-4">
                                <h4 class="text-lg font-bold text-gray-900"><?php echo $service['title']; ?></h4>
                                <span class="status-badge status-active inline-block mt-1">Aktif</span>
                            </div>
                        </div>
                        <p class="text-gray-600 mb-4"><?php echo $service['description']; ?></p>
                        <div class="mt-auto pt-3 border-t border-gray-100">
                            <div class="flex justify-between items-center">
                                <span class="text-lg font-semibold text-green-600">$<?php echo number_format($service['price'], 2); ?></span>
                                <span class="text-xs text-gray-500">Şirket paketi</span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php 
                    endif;
                endforeach; 
                
                // Ek satın alınan hizmetler
                foreach ($extraServices as $extraService): 
                    $serviceKey = $extraService['service_key'];
                    if (isset($availableServices[$serviceKey])):
                        $service = $availableServices[$serviceKey];
                        $isActive = $extraService['status'] === 'active';
                        $cardClass = $isActive ? 'active-service' : 'pending-service';
                        $statusClass = $isActive ? 'status-active' : 'status-pending';
                        $statusText = $isActive ? 'Aktif' : 'Onay Bekliyor';
                ?>
                <div class="service-card <?php echo $cardClass; ?> fade-in-up">
                    <div class="p-6">
                        <div class="flex items-start mb-4">
                            <div class="icon-wrapper flex-shrink-0">
                                <?php echo isset($service['icon']) ? $service['icon'] : $defaultIcons[$serviceKey]; ?>
                            </div>
                            <div class="ml-4">
                                <h4 class="text-lg font-bold text-gray-900"><?php echo $service['title']; ?></h4>
                                <span class="status-badge <?php echo $statusClass; ?> inline-block mt-1"><?php echo $statusText; ?></span>
                            </div>
                        </div>
                        <p class="text-gray-600 mb-4"><?php echo $service['description']; ?></p>
                        <div class="mt-auto pt-3 border-t border-gray-100">
                            <div class="flex justify-between items-center">
                                <span class="text-lg font-semibold <?php echo $isActive ? 'text-green-600' : 'text-yellow-600'; ?>">
                                    $<?php echo number_format($extraService['price'], 2); ?>
                                </span>
                                <span class="text-xs text-gray-500">
                                    <?php echo date('d.m.Y', strtotime($extraService['purchase_date'])); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php 
                    endif;
                endforeach; 
                ?>
            </div>
            <?php else: ?>
            <div class="bg-white rounded-xl shadow-sm p-8 text-center fade-in-up">
                <div class="py-10 rounded-lg bg-gray-50">
                    <svg class="w-16 h-16 mx-auto text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                    <h4 class="mt-4 text-lg font-semibold text-gray-900">Henüz Aktif Hizmetiniz Bulunmuyor</h4>
                    <p class="mt-2 text-gray-600">Aşağıdaki hizmetlerimizden dilediğinizi satın alabilirsiniz.</p>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Satın Alınabilecek Hizmetler -->
        <div class="mb-8">
            <div class="section-header available-services-header">
                <h3 class="text-xl font-bold text-gray-900 flex items-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    Satın Alabileceğiniz Hizmetler
                </h3>
                <p class="text-sm text-gray-600 mt-1">Şirketinizin ihtiyaçlarına göre ek hizmetlerimizden faydalanabilirsiniz</p>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php 
                foreach ($availableServices as $serviceKey => $service): 
                    // Zaten aktif olan hizmetleri gösterme
                    if (in_array($serviceKey, $activeServices)) {
                        continue;
                    }
                    
                    // Zaten satın alınmış olan ekstra hizmetleri gösterme
                    $isAlreadyPurchased = false;
                    foreach ($extraServices as $extraService) {
                        if ($extraService['service_key'] === $serviceKey && ($extraService['status'] === 'active' || $extraService['status'] === 'pending')) {
                            $isAlreadyPurchased = true;
                            break;
                        }
                    }
                    
                    if ($isAlreadyPurchased) {
                        continue;
                    }
                ?>
                <div class="service-card available-service fade-in-up">
                    <div class="p-6">
                        <div class="flex items-start mb-4">
                            <div class="">
                            <?php 
                                if ($service['icon_url'] == NULL) {
                                    echo isset($service['icon']) ? $service['icon'] : $defaultIcons[$serviceKey];
                                }else{
                                    echo '<img src="' . htmlspecialchars($service['icon_url']) . '" alt="' . htmlspecialchars($service['title']) . '" class="w-10 h-10">';
                                }
                                ?>
                            </div>
                            <div class="ml-4">
                                <h4 class="text-lg font-bold text-gray-900"><?php echo $service['title']; ?></h4>
                            </div>
                        </div>
                        <p class="text-gray-600 mb-4"><?php echo $service['description']; ?></p>
                        <p class="text-gray-300 mb-4"><?php echo $service['features']; ?></p>
                        <div class="mt-auto pt-3 border-t border-gray-100">
                            <div class="flex justify-between items-center">
                                <span class="text-lg font-semibold text-blue-600">$<?php echo number_format($service['price'], 2); ?></span>
                                <button 
                                    onclick="openPurchaseModal('<?php echo $serviceKey; ?>', '<?php echo addslashes($service['title']); ?>', <?php echo $service['price']; ?>)" 
                                    class="btn-purchase inline-flex items-center"
                                >
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                    </svg>
                                    Satın Al
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Hizmet Avantajları -->
        <div class="bg-gradient-to-br from-blue-50 to-indigo-50 rounded-xl p-8 shadow-sm mb-8">
            <h3 class="text-xl font-bold text-gray-900 mb-4">Amerika'da Şirket Hizmetlerimizin Avantajları</h3>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-white p-5 rounded-xl shadow-sm">
                    <div class="p-3 rounded-full bg-blue-100 inline-block mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <h4 class="text-lg font-semibold mb-2">Güvenli ve Yasal</h4>
                    <p class="text-gray-600 text-sm">Tüm işlemleriniz yasal düzenlemelere uygun olarak gerçekleştirilir.</p>
                </div>
                
                <div class="bg-white p-5 rounded-xl shadow-sm">
                    <div class="p-3 rounded-full bg-green-100 inline-block mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <h4 class="text-lg font-semibold mb-2">Maliyet Tasarrufu</h4>
                    <p class="text-gray-600 text-sm">Hizmet paketlerimizle bireysel satın alımlara göre daha ekonomik çözümler.</p>
                </div>
                
                <div class="bg-white p-5 rounded-xl shadow-sm">
                    <div class="p-3 rounded-full bg-purple-100 inline-block mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-purple-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                    </div>
                    <h4 class="text-lg font-semibold mb-2">Hızlı İşlem</h4>
                    <p class="text-gray-600 text-sm">Uzman ekibimizle tüm işlemleriniz hızlı ve sorunsuz tamamlanır.</p>
                </div>
                
                <div class="bg-white p-5 rounded-xl shadow-sm">
                    <div class="p-3 rounded-full bg-orange-100 inline-block mb-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-orange-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </div>
                    <h4 class="text-lg font-semibold mb-2">Sürekli Destek</h4>
                    <p class="text-gray-600 text-sm">Süreç boyunca ve sonrasında 7/24 uzman destek ekibimiz yanınızda.</p>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Satın Alma Modal (Popup) -->
<div id="purchaseModal" class="fixed inset-0 bg-black bg-opacity-75 z-50 flex items-center justify-center hidden backdrop-blur-sm">
    <div class="modal-content bg-white w-full max-w-md mx-4 md:mx-auto overflow-hidden shadow-2xl border border-gray-200 transform transition-all scale-95">
        <div class="modal-header flex justify-between items-center px-6 py-4 border-b border-gray-200">
            <h3 class="text-lg font-semibold text-gray-900 flex items-center" id="modalTitle">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
                </svg>
                Hizmet Satın Al
            </h3>
            <button id="closePurchaseModal" class="text-gray-400 hover:text-gray-500 transition-colors">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        
        <form method="POST" class="p-6" id="purchaseForm">
            <input type="hidden" id="service_key" name="service_key" value="">
            <input type="hidden" id="service_name" name="service_name" value="">
            <input type="hidden" id="service_price" name="service_price" value="">
            
            <div class="space-y-5">
                <!-- Hizmet Bilgileri -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Hizmet</label>
                    <div class="flex items-center p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <span id="displayServiceName" class="text-gray-900 font-medium"></span>
                    </div>
                </div>
                
                <!-- Fiyat Bilgisi -->
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Fiyat</label>
                    <div class="flex items-center p-4 bg-gray-50 rounded-lg border border-gray-200">
                        <span id="displayServicePrice" class="text-blue-600 font-semibold"></span>
                        <span class="text-gray-500 ml-1">USD</span>
                    </div>
                </div>
                
                <!-- Ödeme Yöntemi -->
                <div>
                    <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-2">Ödeme Yöntemi</label>
                    <select id="payment_method" name="payment_method" class="w-full rounded-lg border border-gray-200 p-3 text-base focus:border-blue-500 focus:ring-0">
                        <option value="credit_card">Kredi Kartı</option>
                        <option value="bank_transfer">Banka Havalesi</option>
                    </select>
                </div>
                
                <!-- Kredi Kartı Bilgileri (JS ile yönetilecek) -->
                <div id="creditCardDetails" class="border border-gray-200 rounded-lg p-4 bg-white">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="col-span-2">
                            <label for="card_number" class="block text-sm font-medium text-gray-700 mb-2">Kart Numarası</label>
                            <input type="text" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" class="w-full rounded-lg border border-gray-200 p-3 text-base focus:border-blue-500 focus:ring-0">
                        </div>
                        <div>
                            <label for="expiry_date" class="block text-sm font-medium text-gray-700 mb-2">Son Kullanma Tarihi</label>
                            <input type="text" id="expiry_date" name="expiry_date" placeholder="AA/YY" class="w-full rounded-lg border border-gray-200 p-3 text-base focus:border-blue-500 focus:ring-0">
                        </div>
                        <div>
                            <label for="cvv" class="block text-sm font-medium text-gray-700 mb-2">CVV</label>
                            <input type="text" id="cvv" name="cvv" placeholder="123" class="w-full rounded-lg border border-gray-200 p-3 text-base focus:border-blue-500 focus:ring-0">
                        </div>
                    </div>
                </div>
                
                <!-- Banka Havalesi Bilgileri (JS ile yönetilecek) -->
                <div id="bankTransferDetails" class="hidden border border-gray-200 rounded-lg p-4 bg-white">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-600 mb-3 font-medium">Aşağıdaki banka hesabına ödemeyi yapabilirsiniz:</p>
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-500">Banka:</span>
                                <span class="text-sm text-gray-900 font-medium">XYZ Bank</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-500">Hesap Sahibi:</span>
                                <span class="text-sm text-gray-900 font-medium">Amerika'da Şirket Ltd.</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-500">IBAN:</span>
                                <span class="text-sm text-gray-900 font-mono bg-gray-100 px-2 py-1 rounded">TR00 0000 0000 0000 0000 0000 00</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm font-medium text-gray-500">Açıklama:</span>
                                <span class="text-sm text-gray-900 font-mono bg-gray-100 px-2 py-1 rounded"><?php echo $companyId; ?> - Hizmet Ödemesi</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-yellow-50 p-4 rounded-lg text-sm text-yellow-800 border border-yellow-200">
                    <p class="flex items-center">
                        <svg class="h-5 w-5 text-yellow-500 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Ödeme onayı sonrası hizmetiniz 24 saat içerisinde aktifleştirilecektir.
                    </p>
                </div>
            </div>
            
            <div class="mt-6 flex justify-end space-x-3">
                <button type="button" id="cancelPurchase" class="px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-500">
                    İptal
                </button>
                <button type="submit" name="purchase_service" value="1" class="px-5 py-2 bg-blue-600 text-white text-sm font-medium rounded-lg hover:bg-blue-700 focus:outline-none shadow-sm transition-colors">
                    Satın Al
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// DOM elementlerini seç
const purchaseModal = document.getElementById('purchaseModal');
const closePurchaseModalBtn = document.getElementById('closePurchaseModal');
const cancelPurchaseBtn = document.getElementById('cancelPurchase');
const paymentMethodSelect = document.getElementById('payment_method');
const creditCardDetails = document.getElementById('creditCardDetails');
const bankTransferDetails = document.getElementById('bankTransferDetails');
const purchaseForm = document.getElementById('purchaseForm');

// Debug console logları ekle
console.log("Subscription.js yüklendi");

// Satın alma modalını aç
function openPurchaseModal(serviceKey, serviceName, servicePrice) {
    console.log("Modal açılıyor: ", serviceKey, serviceName, servicePrice);
    
    // Form değerlerini güncelle
    document.getElementById('service_key').value = serviceKey;
    document.getElementById('service_name').value = serviceName;
    document.getElementById('service_price').value = servicePrice;
    
    // Gösterilen değerleri güncelle
    document.getElementById('displayServiceName').textContent = serviceName;
    document.getElementById('displayServicePrice').textContent = servicePrice.toFixed(2);
    
    // Modal'ı göster
    purchaseModal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    // Animasyon ekle
    setTimeout(() => {
        purchaseModal.querySelector('.modal-content').classList.add('scale-100');
    }, 50);
}

// Modal'ı kapat
function closePurchaseModal() {
    console.log("Modal kapatılıyor");
    purchaseModal.querySelector('.modal-content').classList.remove('scale-100');
    setTimeout(() => {
        purchaseModal.classList.add('hidden');
        document.body.style.overflow = '';
    }, 200);
}

// Ödeme yöntemi değişimini izle
if (paymentMethodSelect) {
    paymentMethodSelect.addEventListener('change', function() {
        console.log("Ödeme yöntemi değişti: ", this.value);
        if (this.value === 'credit_card') {
            creditCardDetails.classList.remove('hidden');
            bankTransferDetails.classList.add('hidden');
        } else if (this.value === 'bank_transfer') {
            creditCardDetails.classList.add('hidden');
            bankTransferDetails.classList.remove('hidden');
        }
    });
}

// Event listeners
if (closePurchaseModalBtn) {
    closePurchaseModalBtn.addEventListener('click', function(e) {
        e.preventDefault();
        closePurchaseModal();
    });
}

if (cancelPurchaseBtn) {
    cancelPurchaseBtn.addEventListener('click', function(e) {
        e.preventDefault();
        closePurchaseModal();
    });
}

// Modal dışına tıklandığında kapatma
if (purchaseModal) {
    purchaseModal.addEventListener('click', function(e) {
        if (e.target === purchaseModal) {
            closePurchaseModal();
        }
    });
}

// Form submit işlemi
if (purchaseForm) {
    purchaseForm.addEventListener('submit', function(e) {
        console.log("Form gönderiliyor");
        
        // Formu göndermeye devam et
        // Kredi kartı doğrulama ve diğer işlemler burada yapılabilir
        
        const serviceKey = document.getElementById('service_key').value;
        const serviceName = document.getElementById('service_name').value;
        const servicePrice = document.getElementById('service_price').value;
        const paymentMethod = document.getElementById('payment_method').value;
        
        console.log("Satın alma detayları:", {
            service: serviceKey,
            name: serviceName,
            price: servicePrice,
            method: paymentMethod
        });
        
        // Demo amaçlı kredi kartı kontrolleri
        if (paymentMethod === 'credit_card') {
            const cardNumber = document.getElementById('card_number').value;
            const expiryDate = document.getElementById('expiry_date').value;
            const cvv = document.getElementById('cvv').value;
            
            if (!cardNumber || !expiryDate || !cvv) {
                alert("Lütfen tüm kart bilgilerini doldurun.");
                e.preventDefault();
                return false;
            }
            
            // Basit kart numarası doğrulama
            if (cardNumber.replace(/\s/g, '').length !== 16) {
                alert("Geçerli bir kart numarası giriniz.");
                e.preventDefault();
                return false;
            }
        }
        
        // Form başarıyla gönderiliyor
        return true;
    });
}

// Input maskeleri
if (document.getElementById('card_number')) {
    document.getElementById('card_number').addEventListener('input', function(e) {
        // Kart numarası formatla
        let value = e.target.value.replace(/\D/g, '');
        if (value.length > 16) value = value.slice(0, 16);
        
        // 4'er gruplar halinde ayır
        const cardNumberFormatted = value.replace(/(\d{4})(?=\d)/g, '$1 ');
        e.target.value = cardNumberFormatted;
    });
}

if (document.getElementById('expiry_date')) {
    document.getElementById('expiry_date').addEventListener('input', function(e) {
        // Sadece sayılara izin ver
        let value = e.target.value.replace(/\D/g, '');
        
        // Maximum 4 karakter (MMYY)
        if (value.length > 4) value = value.slice(0, 4);
        
        // MM/YY formatına çevir
        if (value.length > 2) {
            value = value.slice(0, 2) + '/' + value.slice(2);
        }
        
        e.target.value = value;
    });
}

if (document.getElementById('cvv')) {
    document.getElementById('cvv').addEventListener('input', function(e) {
        // Sadece sayılara izin ver
        let value = e.target.value.replace(/\D/g, '');
        
        // Maximum 3-4 karakter
        if (value.length > 4) value = value.slice(0, 4);
        
        e.target.value = value;
    });
}

// Sayfa yüklendiğinde animasyonlar
document.addEventListener('DOMContentLoaded', function() {
    const serviceCards = document.querySelectorAll('.service-card');
    
    // Servis kartlarına animasyon ekle
    serviceCards.forEach((card, index) => {
        setTimeout(() => {
            card.classList.add('fade-in-up');
        }, index * 100);
    });
    
    // Satın alma butonlarını dinle
    const purchaseButtons = document.querySelectorAll('.btn-purchase');
    purchaseButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Doğrudan onclick özelliğinden değerleri al
            const onclick = this.getAttribute('onclick');
            const match = onclick.match(/openPurchaseModal\('([^']+)',\s*'([^']+)',\s*([^)]+)\)/);
            
            if (match) {
                const serviceKey = match[1];
                const serviceName = match[2];
                const servicePrice = parseFloat(match[3]);
                
                openPurchaseModal(serviceKey, serviceName, servicePrice);
            }
        });
    });
});
</script>