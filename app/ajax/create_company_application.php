<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Oturum süresi dolmuş']);
    exit;
}

require_once '../includes/db_config.php';

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $pdo->beginTransaction();
    
    // Şirket başvurusunu oluştur
    $stmt = $pdo->prepare("
        INSERT INTO company_applications (
            user_id, country_code, company_type, state_code,
            company_name_1, company_name_2, company_name_3,
            partners_count, partners_data, selected_packages,
            total_amount, discount_code, discount_amount, final_amount,
            status, created_at
        ) VALUES (
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'draft', NOW()
        )
    ");
    
    $selectedPackagesJson = json_encode($data['selectedPackages']);
    $partnersDataJson = json_encode($data['partnersData'] ?? []);
    
    // İndirim hesaplaması
    $discountAmount = 0;
    $finalAmount = $data['totalAmount'];
    
    if (!empty($data['discountCode'])) {
        $discountStmt = $pdo->prepare("
            SELECT * FROM discount_codes 
            WHERE code = ? AND is_active = 1 
            AND (valid_from IS NULL OR valid_from <= NOW()) 
            AND (valid_until IS NULL OR valid_until >= NOW())
            AND (max_uses IS NULL OR used_count < max_uses)
        ");
        $discountStmt->execute([$data['discountCode']]);
        $discount = $discountStmt->fetch(PDO::FETCH_ASSOC);
        
        if ($discount) {
            if ($discount['discount_type'] === 'percentage') {
                $discountAmount = $data['totalAmount'] * ($discount['discount_value'] / 100);
            } else {
                $discountAmount = $discount['discount_value'];
            }
            $finalAmount = $data['totalAmount'] - $discountAmount;
            
            // İndirim kullanım sayısını artır
            $pdo->prepare("UPDATE discount_codes SET used_count = used_count + 1 WHERE id = ?")
                ->execute([$discount['id']]);
        }
    }


    
    $stmt->execute([
        $_SESSION['user_id'],
        'US', // Şu an sadece US
        $data['companyType'],
        $data['selectedState'],
        $data['companyNames']['primary'],
        $data['companyNames']['secondary'],
        $data['companyNames']['terciary'],
        $data['partnersCount'],
        $partnersDataJson,
        $selectedPackagesJson,
        $data['totalAmount'],
        $data['discountCode'] ?? null,
        $discountAmount,
        $finalAmount
    ]);
    
    $applicationId = $pdo->lastInsertId();



    $stmt = $pdo->prepare("
    INSERT INTO application_logs (application_id, action_type, action_details, new_status) 
    VALUES (?, ?, ?, ?)
");
$stmt->execute([
    $applicationId,
    'Başvuru Oluşturuldu',
    'Şirket başvurusu oluşturuldu - ' . ($data['companyNames']['primary'] ?? 'Unknown'),
    'draft'
]);
    
    // Transaction kaydı oluştur
    $stmt = $pdo->prepare("
        INSERT INTO transactions (
            user_id, package_id, amount, currency, payment_method, 
            status, created_at
        ) VALUES (
            ?, ?, ?, 'USD', 'pending', 'pending', NOW()
        )
    ");
    
    // Ana transaction için ilk paketi kullan (veya özel bir paket ID'si)
    $firstPackageId = $data['selectedPackages'][0]['id'];
    $stmt->execute([
        $_SESSION['user_id'],
        $firstPackageId,
        $finalAmount
    ]);
    
    $transactionId = $pdo->lastInsertId();
    
    // Satın alınan paketleri kaydet
    foreach ($data['selectedPackages'] as $package) {
        $stmt = $pdo->prepare("
            INSERT INTO purchased_packages (
                user_id, package_id, transaction_id, status, created_at
            ) VALUES (
                ?, ?, ?, 'pending_payment', NOW()
            )
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $package['id'],
            $transactionId
        ]);
    }
    
    // Otomatik belge isteklerini oluştur
    $documents = [
        [
            'type' => 'identity',
            'name' => 'Kimlik Belgesi',
            'description' => 'Pasaport veya nüfus cüzdanı fotokopisi',
            'is_required' => 1
        ],
        [
            'type' => 'residence',
            'name' => 'İkametgah Belgesi',
            'description' => 'Son 3 ay içinde alınmış ikametgah belgesi',
            'is_required' => 1
        ]
    ];
    
    // Ana başvuru sahibi için belgeler
    foreach ($documents as $doc) {
        $stmt = $pdo->prepare("
            INSERT INTO requested_documents (
                user_id, document_type, document_name, description,
                related_type, related_id, is_required, requested_by, requested_at
            ) VALUES (
                ?, ?, ?, ?, 'company_application', ?, ?, ?, NOW()
            )
        ");
        $stmt->execute([
            $_SESSION['user_id'],
            $doc['type'],
            $doc['name'],
            $doc['description'],
            $applicationId,
            $doc['is_required'],
            null // Sistem tarafından otomatik istendi
        ]);
    }
    
    // Ortaklar için belgeler
    if (!empty($data['partnersData'])) {
        foreach ($data['partnersData'] as $index => $partner) {
            foreach ($documents as $doc) {
                $partnerName = $partner['firstName'] . ' ' . $partner['lastName'];
                $stmt = $pdo->prepare("
                    INSERT INTO requested_documents (
                        user_id, document_type, document_name, description,
                        related_type, related_id, is_required, requested_by, requested_at,
                        partner_index, partner_name
                    ) VALUES (
                        ?, ?, ?, ?, 'company_application', ?, ?, ?, NOW(), ?, ?)
                ");
                $stmt->execute([
                    $_SESSION['user_id'],
                    $doc['type'],
                    $partnerName . ' - ' . $doc['name'],
                    'Ortak için ' . $doc['description'],
                    $applicationId,
                    $doc['is_required'],
                    null, // Sistem tarafından otomatik istendi
                    $index + 1,
                    $partnerName
                ]);
            }
        }
    }
    
    $pdo->commit();
    
    echo json_encode([
        'success' => true,
        'applicationId' => $applicationId,
        'transactionId' => $transactionId,
        'finalAmount' => $finalAmount,
        'discountAmount' => $discountAmount
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
}
?>