<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// İstek türünü kontrol et
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Hatalı istek türü.']);
    exit();
}

// Oturum kontrolü
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Oturum açmanız gerekiyor.']);
    exit();
}

$user_id = $_SESSION['user_id'];

// POST verilerini al
$first_name = filter_input(INPUT_POST, 'first_name', FILTER_SANITIZE_STRING);
$last_name = filter_input(INPUT_POST, 'last_name', FILTER_SANITIZE_STRING);
$phone = filter_input(INPUT_POST, 'phone', FILTER_SANITIZE_STRING);
$birth_date = filter_input(INPUT_POST, 'birth_date', FILTER_SANITIZE_STRING);

$company_type = filter_input(INPUT_POST, 'company_type', FILTER_SANITIZE_STRING);
$partner_count = filter_input(INPUT_POST, 'partner_count', FILTER_VALIDATE_INT);
$state = filter_input(INPUT_POST, 'state', FILTER_SANITIZE_STRING);
$company_name = filter_input(INPUT_POST, 'company_name', FILTER_SANITIZE_STRING);

// Hizmetleri al - form'dan gelen isimlere göre düzeltildi
$tax_package = isset($_POST['tax_package']) ? (int) $_POST['tax_package'] : 0;
$itin_service = isset($_POST['itin_service']) ? (int) $_POST['itin_service'] : 0;
$ein_application = isset($_POST['ein_application']) ? (int) $_POST['ein_application'] : 0;
$express_itin = isset($_POST['express_itin']) ? (int) $_POST['express_itin'] : 0;
$address_package = isset($_POST['address_package']) ? (int) $_POST['address_package'] : 0;
$consulting_service = isset($_POST['consulting_service']) ? (int) $_POST['consulting_service'] : 0;
$consulting_30_min = isset($_POST['consulting_30_min']) ? (int) $_POST['consulting_30_min'] : 0;
$accounting_service = isset($_POST['accounting_service']) ? (int) $_POST['accounting_service'] : 0;
$fincen_boi_report = isset($_POST['fincen_boi_report']) ? (int) $_POST['fincen_boi_report'] : 0;
$state_report = isset($_POST['state_report']) ? (int) $_POST['state_report'] : 0;
$us_phone_number = isset($_POST['us_phone_number']) ? (int) $_POST['us_phone_number'] : 0;
$website_setup = isset($_POST['website_setup']) ? (int) $_POST['website_setup'] : 0;
$mail_forwarding = isset($_POST['mail_forwarding']) ? (int) $_POST['mail_forwarding'] : 0;
$referral_id = isset($_POST['referral_id']) ? (int)$_POST['referral_id'] : null;

// Ek hizmetleri al
$stripe = isset($_POST['stripe']) ? (int) $_POST['stripe'] : 0;
$payoneer = isset($_POST['payoneer']) ? (int) $_POST['payoneer'] : 0;
$mercury = isset($_POST['mercury']) ? (int) $_POST['mercury'] : 0;
$wise = isset($_POST['wise']) ? (int) $_POST['wise'] : 0;
$paypal = isset($_POST['paypal']) ? (int) $_POST['paypal'] : 0;

// Fiyat bilgilerini al
$state_fee = filter_input(INPUT_POST, 'state_fee', FILTER_VALIDATE_FLOAT);
$total_amount = filter_input(INPUT_POST, 'total_amount', FILTER_VALIDATE_FLOAT);

// Ödeme yöntemi
$payment_method = filter_input(INPUT_POST, 'payment_method', FILTER_SANITIZE_STRING);

// Ortak bilgilerini al
$partners = isset($_POST['partners']) ? json_decode($_POST['partners'], true) : [];

// Validasyon
if (!$first_name || !$last_name || !$phone || !$birth_date || !$company_type || !$state) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Lütfen tüm zorunlu alanları doldurun.']);
    exit();
}

try {
    // Transaction başlat
    $conn->begin_transaction();

    // 1. Şirket kaydını oluştur
    $registration_sql = "INSERT INTO company_registrations (user_id, first_name, last_name, phone, birth_date, current_step, is_completed, created_at, updated_at) 
                         VALUES (?, ?, ?, ?, ?, 5, 1, NOW(), NOW())";
    
    $stmt = $conn->prepare($registration_sql);
    $stmt->bind_param("issss", $user_id, $first_name, $last_name, $phone, $birth_date);
    $stmt->execute();
    
    $registration_id = $conn->insert_id;
    
    // 2. Şirket detaylarını ekle
    $details_sql = "INSERT INTO company_details (registration_id, company_type, company_name, partner_count, state, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, ?, NOW(), NOW())";
    
    $stmt = $conn->prepare($details_sql);
    $stmt->bind_param("issis", $registration_id, $company_type, $company_name, $partner_count, $state);
    $stmt->execute();
    // Önce ana alanlar için eski sorguyu kullanın (bu, zaten çalışıyor olduğunu bildiğimiz sorgu)
$services_sql = "INSERT INTO company_services (
    registration_id, 
    tax_package, 
    itin_service, 
    ein_application, 
    express_itin,
    address_package,
    consulting_service, 
    consulting_30_min,
    accounting_service, 
    fincen_boi_report,
    state_report,
    us_phone_number,
    website_setup,
    mail_forwarding,
    state_fee, 
    total_amount, 
    created_at, 
    updated_at
   ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())";

$stmt = $conn->prepare($services_sql);
$stmt->bind_param(
"iiiiiiiiiiiiiidd", 
$registration_id, 
$tax_package, 
$itin_service, 
$ein_application, 
$express_itin,
$address_package,
$consulting_service, 
$consulting_30_min,
$accounting_service, 
$fincen_boi_report,
$state_report,
$us_phone_number,
$website_setup,
$mail_forwarding,
$state_fee, 
$total_amount
);
$stmt->execute();

// Sonra yeni eklenen alanları UPDATE ile güncelleyelim
$update_sql = "UPDATE company_services 
  SET stripe = ?,
      payoneer = ?,
      mercury = ?,
      wise = ?,
      paypal = ?,
      updated_at = NOW()
  WHERE registration_id = ?";

$update_stmt = $conn->prepare($update_sql);
$update_stmt->bind_param(
"iiiiii", 
$stripe,
$payoneer,
$mercury,
$wise,
$paypal,
$registration_id
);
$update_stmt->execute();
    
    // 4. Ödeme kaydını oluştur
    $payment_sql = "INSERT INTO company_payments (registration_id, payment_method, amount, currency, status, created_at, updated_at) 
                    VALUES (?, ?, ?, 'USD', 'pending', NOW(), NOW())";
    
    $stmt = $conn->prepare($payment_sql);
    $stmt->bind_param("isd", $registration_id, $payment_method, $total_amount);
    $stmt->execute();
    
    // 5. Eğer ortak bilgileri varsa, ortakları ekle
    if (!empty($partners) && is_array($partners)) {
        // Ortak bilgileri için bir tablo olduğunu varsayıyoruz
        // Eğer tablo yoksa, aşağıdaki SQL kodunu çalıştırmanız gerekir:
        /*
        CREATE TABLE IF NOT EXISTS `company_partners` (
          `id` int(11) NOT NULL AUTO_INCREMENT,
          `registration_id` int(11) NOT NULL,
          `first_name` varchar(100) NOT NULL,
          `last_name` varchar(100) NOT NULL,
          `email` varchar(100) NOT NULL,
          `phone` varchar(20) NOT NULL,
          `share_percentage` decimal(5,2) NOT NULL,
          `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
          `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
          PRIMARY KEY (`id`),
          KEY `registration_id` (`registration_id`),
          CONSTRAINT `company_partners_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `company_registrations` (`id`) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
        */
        
        $partner_sql = "INSERT INTO company_partners (registration_id, first_name, last_name, email, phone, share_percentage, created_at, updated_at) 
                        VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
        
        $partner_stmt = $conn->prepare($partner_sql);
        
        foreach ($partners as $partner) {
            $share = floatval($partner['share']);
            $partner_stmt->bind_param("issssd", 
                $registration_id, 
                $partner['first_name'], 
                $partner['last_name'], 
                $partner['email'], 
                $partner['phone'], 
                $share
            );
            $partner_stmt->execute();
        }
    }
    
    // 6. Şirket durumunu ekle
    $status_sql = "INSERT INTO company_status (registration_id, status, current_step, estimated_completion, created_at, updated_at) 
                   VALUES (?, 'pending', 'Şirket açılış işlemleri', DATE_ADD(NOW(), INTERVAL 10 DAY), NOW(), NOW())";
    
    $stmt = $conn->prepare($status_sql);
    $stmt->bind_param("i", $registration_id);
    $stmt->execute();
    
    // Referans numarası oluştur
    $year = date('y');
    $month = date('m');
    $day = date('d');
    $random = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
    $reference_number = $year . $month . $day . $random;


    if ($referral_id) {
        // Referansı kontrol et
        $referralQuery = "SELECT * FROM referrals WHERE id = ? AND status IN ('pending', 'registered') LIMIT 1";
        $referralStmt = $conn->prepare($referralQuery);
        $referralStmt->bind_param("i", $referral_id);
        $referralStmt->execute();
        $referralResult = $referralStmt->get_result();
        
        if ($referralResult->num_rows > 0) {
            $referral = $referralResult->fetch_assoc();
            $referrer_id = $referral['referrer_id'];
            
            // Referansı tamamlandı olarak işaretle
            $bonusAmount = 100.00; // Bonus miktarını ayarlayabilirsiniz
            
            $updateQuery = "UPDATE referrals 
                            SET status = 'completed', 
                                bonus_amount = ?, 
                                completed_at = NOW() 
                            WHERE id = ?";
            $updateStmt = $conn->prepare($updateQuery);
            $updateStmt->bind_param("di", $bonusAmount, $referral_id);
            $updateStmt->execute();
            
            // Referans veren kullanıcıya bildirim ekleyebilirsiniz
            // Örneğin:
            $notificationQuery = "INSERT INTO notifications (user_id, message, type, created_at) 
                                 VALUES (?, 'Referans bonusu kazandınız! Kazanılan miktar: $100', 'bonus', NOW())";
            // Bu örnekte notifications tablosunun olduğunu varsaydım, yoksa oluşturmanız gerekebilir
        }
    }

    
    
    // İşlemleri commit et
    $conn->commit();
    
    // Başarılı yanıt döndür
    echo json_encode([
        'success' => true, 
        'message' => 'Şirket kurma başvurunuz başarıyla alındı.',
        'registration_id' => $registration_id,
        'reference_number' => $reference_number
    ]);
    
} catch (Exception $e) {
    // Hata durumunda rollback yap
    $conn->rollback();
    
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Bir hata oluştu: ' . $e->getMessage()]);
}
?>