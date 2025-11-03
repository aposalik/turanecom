<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'includes/db_config.php';

// Seçili şirket/başvuru kontrolü
$activeCompanyId = $_SESSION['active_company_id'] ?? null;
$activeCompanyType = $_SESSION['active_company_type'] ?? null;
$selectedEntity = null;
$active_application = null;
$selected_company = null;



if ($activeCompanyId && $activeCompanyType) {
    if ($activeCompanyType === 'company') {
        // Mevcut şirket seçiliyse
        $stmt = $pdo->prepare("
            SELECT c.*, cn.name as country_name, cn.flag_emoji 
            FROM companies c 
            JOIN countries cn ON c.country_code = cn.code 
            WHERE c.id = ? AND c.user_id = ?
        ");
        $stmt->execute([$activeCompanyId, $_SESSION['user_id']]);
        $selected_company = $stmt->fetch(PDO::FETCH_ASSOC);
        $selectedEntity = $selected_company;
    } else {
        // Başvuru seçiliyse
        $stmt = $pdo->prepare("
            SELECT ca.*, s.state_name, cn.name as country_name, cn.flag_emoji, t.status as payment_status, t.amount as total_paid
            FROM company_applications ca
            LEFT JOIN states s ON ca.state_code = s.state_code
            LEFT JOIN countries cn ON cn.code = 'US'
            LEFT JOIN transactions t ON ca.transaction_id = t.id
            WHERE ca.id = ? AND ca.user_id = ?
        ");
        $stmt->execute([$activeCompanyId, $_SESSION['user_id']]);
        $active_application = $stmt->fetch(PDO::FETCH_ASSOC);
        $selectedEntity = $active_application;
    }
}

// Aktif şirket/başvuru seçili değilse otomatik olarak bir tane seç
if (!isset($_SESSION['active_company_id']) || !isset($_SESSION['active_company_type'])) {
    // Önce kullanıcının aktif şirketlerini kontrol et
    $stmt = $pdo->prepare("SELECT id FROM companies WHERE user_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $company = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($company) {
        // Aktif şirket varsa onu seç
        $_SESSION['active_company_id'] = $company['id'];
        $_SESSION['active_company_type'] = 'company';
    } else {
        // Aktif şirket yoksa, başvuruları kontrol et
        $stmt = $pdo->prepare("SELECT id FROM company_applications WHERE user_id = ? AND status != 'cancelled' ORDER BY id DESC LIMIT 1");
        $stmt->execute([$_SESSION['user_id']]);
        $application = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($application) {
            // Aktif başvuru varsa onu seç
            $_SESSION['active_company_id'] = $application['id'];
            $_SESSION['active_company_type'] = 'application';
        }
    }
}

// Re-read session after auto-select
$activeCompanyId = $_SESSION['active_company_id'] ?? null;
$activeCompanyType = $_SESSION['active_company_type'] ?? null;

// Re-resolve active company/application after session auto-select to ensure we have the full entity
if (($activeCompanyType === 'company' && !$selected_company) || ($activeCompanyType === 'application' && !$active_application)) {
    if ($activeCompanyId && $activeCompanyType) {
        if ($activeCompanyType === 'company') {
            $stmt = $pdo->prepare("SELECT c.*, cn.name as country_name, cn.flag_emoji FROM companies c JOIN countries cn ON c.country_code = cn.code WHERE c.id = ? AND c.user_id = ?");
            $stmt->execute([$activeCompanyId, $_SESSION['user_id']]);
            $selected_company = $stmt->fetch(PDO::FETCH_ASSOC);
            $selectedEntity = $selected_company;
        } else {
            $stmt = $pdo->prepare("SELECT ca.*, s.state_name, cn.name as country_name, cn.flag_emoji, t.status as payment_status, t.amount as total_paid FROM company_applications ca LEFT JOIN states s ON ca.state_code = s.state_code LEFT JOIN countries cn ON cn.code = 'US' LEFT JOIN transactions t ON ca.transaction_id = t.id WHERE ca.id = ? AND ca.user_id = ?");
            $stmt->execute([$activeCompanyId, $_SESSION['user_id']]);
            $active_application = $stmt->fetch(PDO::FETCH_ASSOC);
            $selectedEntity = $active_application;
        }
    }
}

// Kullanıcının tüm şirketlerini çek (sol menü için)
$stmt = $pdo->prepare("SELECT c.*, cn.name as country_name, cn.flag_emoji 
                       FROM companies c 
                       JOIN countries cn ON c.country_code = cn.code 
                       WHERE c.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$companies = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Varsayılan içerik için veriler
$stmt = $pdo->prepare("SELECT * FROM countries WHERE is_active = 1");
$stmt->execute();
$countries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM packages WHERE is_home_featured = 1 AND country_code = 'US' ORDER BY display_order ASC LIMIT 3");
$stmt->execute();
$featured_packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Kullanıcının satın aldığı paketlerin durumlarını çek
$stmt = $pdo->prepare("
    SELECT pp.*, p.name as package_name, t.amount, t.currency,
           (SELECT COUNT(*) FROM package_documents pd WHERE pd.purchased_package_id = pp.id AND pd.is_required = 1 AND pd.is_uploaded = 0) as pending_documents
    FROM purchased_packages pp
    JOIN packages p ON pp.package_id = p.id
    JOIN transactions t ON pp.transaction_id = t.id
    WHERE pp.user_id = ?
    ORDER BY pp.created_at DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// İstenen dökümanları çek (aktif şirket için) - documents.php ile aynı mantık
$requested_documents = [];

// Use same logic as documents.php
if (!$activeCompanyId || $activeCompanyType !== 'company') {
    $stmtAutoC = $pdo->prepare("SELECT id FROM companies WHERE user_id = ? AND status = 'active' ORDER BY id DESC LIMIT 1");
    $stmtAutoC->execute([$_SESSION['user_id']]);
    $company = $stmtAutoC->fetch(PDO::FETCH_ASSOC);
    if ($company) {
        $_SESSION['active_company_id'] = $company['id'];
        $_SESSION['active_company_type'] = 'company';
        $activeCompanyId = $company['id'];
        $activeCompanyType = 'company';
    }
}

if ($activeCompanyId) {
    // SYNC: Admin panelindeki aktif gerekli döküman tiplerini kullanıcıya senkronize et (documents.php ile aynı)
    try {
        $syncStmt = $pdo->prepare("SELECT document_type, document_name, description FROM required_document_types WHERE is_active = 1 AND is_required = 1");
        $syncStmt->execute();
        $required_types = $syncStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($required_types as $t) {
            $existsStmt = $pdo->prepare("SELECT id FROM requested_documents WHERE user_id = ? AND document_type = ? AND related_type='company' AND related_id = ? LIMIT 1");
            $existsStmt->execute([$_SESSION['user_id'], $t['document_type'], $activeCompanyId]);
            if (!$existsStmt->fetch(PDO::FETCH_ASSOC)) {
                $ins = $pdo->prepare("INSERT INTO requested_documents (user_id, document_type, document_name, description, related_type, related_id, is_required, is_uploaded, requested_at) VALUES (?, ?, ?, ?, 'company', ?, 1, 0, NOW())");
                $ins->execute([$_SESSION['user_id'], $t['document_type'], $t['document_name'], $t['description'], $activeCompanyId]);
            }
        }
        // Hide inactive types
        $pdo->prepare("UPDATE requested_documents rd SET rd.is_required = 0 WHERE rd.user_id = ? AND rd.related_type='company' AND rd.related_id = ? AND rd.is_uploaded = 0 AND NOT EXISTS (SELECT 1 FROM required_document_types rdt WHERE rdt.document_type = rd.document_type AND rdt.is_active = 1 AND rdt.is_required = 1)")->execute([$_SESSION['user_id'], $activeCompanyId]);
    } catch (Exception $e) {}
    
    $stmt = $pdo->prepare("
        SELECT rd.*, u.first_name as admin_first_name, u.last_name as admin_last_name
        FROM requested_documents rd
        LEFT JOIN users u ON rd.requested_by = u.id
        WHERE rd.user_id = ? 
          AND rd.related_type = 'company' AND rd.related_id = ?
          AND rd.is_uploaded = 0 AND rd.is_required = 1
          AND EXISTS (SELECT 1 FROM required_document_types rdt WHERE rdt.document_type = rd.document_type AND rdt.is_active = 1 AND rdt.is_required = 1)
        ORDER BY CASE WHEN rd.deadline IS NULL THEN 1 ELSE 0 END, rd.deadline ASC, rd.requested_at ASC
    ");
    $stmt->execute([$_SESSION['user_id'], $activeCompanyId]);
    $requested_documents_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Deduplicate by document_type (same as documents.php)
    $seen_types = [];
    $requested_documents = [];
    foreach ($requested_documents_raw as $doc) {
        $key = $doc['document_type'] ?: ($doc['document_name'] . '|' . ($doc['description'] ?? ''));
        if (!isset($seen_types[$key])) {
            $seen_types[$key] = true;
            $requested_documents[] = $doc;
        }
    }
    
    $pending_documents = array_slice($requested_documents, 0, 3);
} else {
    $requested_documents = [];
    $pending_documents = [];
}

$count_requested = count($requested_documents);

// Debug: Log values for troubleshooting
// error_log("Dashboard - activeCompanyId: " . ($activeCompanyId ?? 'null') . ", pendingCompanyId: " . ($pendingCompanyId ?? 'null') . ", count_requested: " . $count_requested);

$pageTitle = "Dashboard";
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Turan Ecom' ?> - Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css" />
    <style>
        body { font-family: 'Inter', sans-serif; }
        .swiper-pagination-bullet-active {
            background: white !important;
        }
        .mobile-menu {
            transform: translateX(-100%);
            transition: transform 0.3s ease-in-out;
        }
        .mobile-menu.active {
            transform: translateX(0);
        }
    </style>
</head>
<body class="bg-gray-50">
<div class="flex h-screen overflow-hidden">
    <!-- Mobile Menu Overlay -->
    <div class="fixed inset-0 bg-black bg-opacity-50 z-40 lg:hidden hidden" id="mobileMenuOverlay"></div>
    
    <!-- Sol Menü -->
    <?php include 'includes/left-menu.php'; ?>

    <!-- Ana İçerik -->
    <main class="flex-1 overflow-auto">
        <!-- Üst Bar -->
        <header class="bg-white border-b border-gray-100 sticky top-0 z-10">
            <div class="flex items-center justify-between px-4 lg:px-8 py-4">
                <div class="flex items-center">
                    <button class="lg:hidden p-2 rounded-lg hover:bg-gray-100 mr-3" onclick="toggleMobileMenu()">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>
                    <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">
                        <?php if ($selectedEntity): ?>
                            <?= $activeCompanyType === 'company' ? $selected_company['company_name'] : $active_application['company_name_1'] ?>
                        <?php else: ?>
                            Hoşgeldin, <?= explode(' ', $_SESSION['name'] ?? 'Kullanıcı')[0] ?>
                        <?php endif; ?>
                    </h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="notifications.php" class="p-2 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-50">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>
                    </a>
                    <a href="profile.php" class="p-2 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-50">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                    </a>
                    <a href="ajax/logout_process.php" class="hidden sm:flex items-center space-x-2 text-gray-700 hover:text-gray-900 px-4 py-2 rounded-lg hover:bg-gray-50">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                        <span>Güvenli Çıkış</span>
                    </a>
                </div>
            </div>
        </header>

        <div class="p-4 lg:p-8 bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">
            
            <?php if ($active_application): ?>
                <!-- Şirket Başvuru Takip Bölümü -->
                <div class="mb-8">
                    <!-- Ana Başvuru Kartı -->
                    <div class="bg-gradient-to-br from-[#56c0c1] to-[#1278b7] rounded-2xl shadow-xl overflow-hidden">
                        <div class="p-8">
                            <div class="flex items-center justify-between mb-6">
                                <h2 class="text-2xl font-bold text-white">Şirket Kurulum Süreciniz</h2>
                                <span class="px-4 py-2 bg-white/20 backdrop-blur-sm rounded-lg text-white font-medium">
                                    Başvuru No: #<?= str_pad($active_application['id'], 6, '0', STR_PAD_LEFT) ?>
                                </span>
                            </div>
                            
                            <!-- İlerleme Çubuğu -->
                            <?php
                            $progress_steps = [
                                'draft' => 0,
                                'pending_payment' => 25,
                                'paid' => 50,
                                'processing' => 75,
                                'completed' => 100
                            ];
                            $current_progress = $progress_steps[$active_application['status']] ?? 0;
                            ?>
                            <div class="mb-8">
                                <div class="flex justify-between text-sm text-white/80 mb-2">
                                    <span>İlerleme</span>
                                    <span>%<?= $current_progress ?></span>
                                </div>
                                <div class="w-full bg-white/20 rounded-full h-3 backdrop-blur-sm">
                                    <div class="bg-white h-3 rounded-full shadow-lg transition-all duration-500" 
                                         style="width: <?= $current_progress ?>%"></div>
                                </div>
                            </div>
                            
                            <!-- Şirket Bilgileri -->
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                                    <div class="flex items-center mb-2">
                                        <svg class="w-5 h-5 text-white/70 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                        </svg>
                                        <span class="text-white/70 text-sm">Şirket Tipi</span>
                                    </div>
                                    <p class="text-white font-bold text-lg"><?= $active_application['company_type'] ?></p>
                                </div>
                                
                                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                                    <div class="flex items-center mb-2">
                                        <svg class="w-5 h-5 text-white/70 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        </svg>
                                        <span class="text-white/70 text-sm">Eyalet</span>
                                    </div>
                                    <p class="text-white font-bold text-lg"><?= $active_application['state_name'] ?></p>
                                </div>
                                
                                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                                    <div class="flex items-center mb-2">
                                        <svg class="w-5 h-5 text-white/70 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                        </svg>
                                        <span class="text-white/70 text-sm">Şirket İsmi</span>
                                    </div>
                                    <p class="text-white font-bold text-lg"><?= $active_application['company_name_1'] ?></p>
                                </div>
                            </div>
                            
                            <!-- Durum ve İşlemler -->
                            <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                                <div class="flex items-center space-x-3">
                                    <?php
                                    // Check if receipt uploaded
                                    $has_receipt = false;
                                    if ($active_application['transaction_id']) {
                                        $stmt = $pdo->prepare("SELECT payment_details FROM transactions WHERE id = ?");
                                        $stmt->execute([$active_application['transaction_id']]);
                                        $trans = $stmt->fetch();
                                        if ($trans && $trans['payment_details']) {
                                            $pd = json_decode($trans['payment_details'], true);
                                            $has_receipt = !empty($pd['receipt_path']);
                                        }
                                    }
                                    
                                    $status_info = [
                                        'draft' => ['icon' => 'M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z', 'text' => 'Taslak', 'color' => 'gray'],
                                        'pending_payment' => ['icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'text' => $has_receipt ? 'Onay Bekliyor' : 'Ödeme Bekleniyor', 'color' => $has_receipt ? 'blue' : 'yellow'],
                                        'paid' => ['icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'text' => 'Ödeme Alındı', 'color' => 'green'],
                                        'completed' => ['icon' => 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z', 'text' => 'Tamamlandı', 'color' => 'green'],
                                        'processing' => ['icon' => 'M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15', 'text' => 'İşlemde', 'color' => 'blue'],
                                    ];
                                    $current_status = $status_info[$active_application['status']] ?? $status_info['draft'];
                                    ?>
                                    <div class="flex items-center px-4 py-2 bg-white/20 backdrop-blur-sm rounded-lg">
                                        <svg class="w-6 h-6 text-white mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="<?= $current_status['icon'] ?>"></path>
                                        </svg>
                                        <span class="text-white font-medium"><?= $current_status['text'] ?></span>
                                    </div>
                                    
                                    <?php if ($active_application['payment_status'] === 'completed'): ?>
                                    <div class="px-4 py-2 bg-green-500/20 backdrop-blur-sm rounded-lg text-green-100 font-medium">
                                        ✓ Ödeme Onaylandı
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="flex space-x-3">
                                    <?php if ($active_application['status'] === 'pending_payment' && !$has_receipt): ?>
                                    <a href="payment.php?application_id=<?= $active_application['id'] ?>" 
                                       class="px-6 py-3 bg-white text-[#1278b7] rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition">
                                        Ödeme Yap
                                    </a>
                                    <?php endif; ?>
                                    
                                    <a href="application-detail.php?id=<?= $active_application['id'] ?>" 
                                       class="px-6 py-3 bg-white/20 backdrop-blur-sm text-white rounded-xl font-semibold hover:bg-white/30 transition">
                                        Detayları Gör
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-6 mt-6">
                    <div class="bg-orange-50 border border-orange-200 rounded-xl p-4">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-orange-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3 flex-1">
                                <h3 class="text-sm font-medium text-orange-800">
                                    Yüklemeniz gereken <?= $count_requested ?> belge var
                                </h3>
                                <div class="mt-2 text-sm text-orange-700">
                                    <ul class="list-disc pl-5 space-y-1">
                                        <?php foreach ($pending_documents as $doc): ?>
                                        <li>
                                            <?= $doc['document_name'] ?>
                                            <?php if ($doc['deadline']): ?>
                                            <span class="text-red-600">(Son tarih: <?= date('d.m.Y', strtotime($doc['deadline'])) ?>)</span>
                                            <?php endif; ?>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <div class="mt-3">
                                    <a href="documents.php" class="text-sm font-medium text-orange-600 hover:text-orange-500">
                                        Belgeleri yükle →
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                    
                    <!-- Hızlı Bilgiler -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mt-6">
                        <!-- Bekleyen Belgeler -->
                        <?php
                        $pending_docs = $count_requested;
                        ?>
                        <div class="bg-white rounded-xl p-4 shadow-sm">
                            <div class="flex items-center justify-between mb-2">
                                <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                </div>
                                <span class="text-2xl font-bold text-gray-900"><?= $pending_docs ?></span>
                            </div>
                            <p class="text-sm text-gray-600">Bekleyen Belge</p>
                        </div>
                        
                        <!-- Toplam Ödeme -->
                        <div class="bg-white rounded-xl p-4 shadow-sm">
                            <div class="flex items-center justify-between mb-2">
                                <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <span class="text-2xl font-bold text-gray-900">$<?= number_format($active_application['final_amount'], 2) ?></span>
                            </div>
                            <p class="text-sm text-gray-600">Toplam Tutar</p>
                        </div>
                        
                        <!-- Kayıt Tarihi -->
                        <div class="bg-white rounded-xl p-4 shadow-sm">
                            <div class="flex items-center justify-between mb-2">
                                <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                                <?php
                                $date_diff = (new DateTime())->diff(new DateTime($active_application['created_at']));
                                $days_ago = $date_diff->days;
                                ?>
                                <span class="text-2xl font-bold text-gray-900"><?= $days_ago ?></span>
                            </div>
                            <p class="text-sm text-gray-600">Gün Önce</p>
                        </div>
                        
                        <!-- Tahmini Süre -->
                        <div class="bg-white rounded-xl p-4 shadow-sm">
                            <div class="flex items-center justify-between mb-2">
                                <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                </div>
                                <span class="text-2xl font-bold text-gray-900">7-10</span>
                            </div>
                            <p class="text-sm text-gray-600">İş Günü Kaldı</p>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-8 shadow-sm">
                    <div class="mb-8">
                        <h3 class="text-2xl font-bold text-gray-900 mb-2">Profesyonel Hizmetlerimiz</h3>
                        <p class="text-gray-600">Amerika'da şirket kurulum ve yönetim sürecinizde ihtiyaç duyabileceğiniz tüm hizmetler</p>
                    </div>
                    
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <?php foreach ($featured_packages as $index => $package): 
                            $features = json_decode($package['features'], true);
                            $isPopular = $index === 1; // Ortadaki paketi popüler olarak işaretle
                        ?>
                        <div class="bg-gradient-to-br from-purple-50 to-indigo-50 rounded-2xl p-6 border border-purple-100 <?= $isPopular ? 'relative overflow-hidden' : '' ?>">
                            <?php if ($isPopular): ?>
                            <div class="absolute top-4 right-4 bg-gradient-to-r from-orange-500 to-red-500 text-white text-xs font-bold px-3 py-1 rounded-full">
                                POPÜLER
                            </div>
                            <?php endif; ?>
                            
                            <div class="text-center mb-6">
                                <div class="w-16 h-16 bg-gradient-to-r from-purple-500 to-indigo-600 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg">
                                    <?php if ($package['logo']): ?>
                                        <img src="<?= $package['logo'] ?>" alt="<?= $package['name'] ?>" class="w-8 h-8">
                                    <?php else: ?>
                                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                        </svg>
                                    <?php endif; ?>
                                </div>
                                <h4 class="text-xl font-bold text-gray-900"><?= $package['name'] ?></h4>
                                <p class="text-sm text-gray-600 mt-2"><?= $package['description'] ?></p>
                            </div>
                            
                            <div class="text-center">
                            <a href="https://wa.me/+908503057423" 
                                          >
                                        <button   class="w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-3 rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition">
                                            Bilgi Al</button> 
                                        </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="text-center mt-8">
                        <a href="packages.php" class="text-blue-600 hover:text-blue-700 font-medium">
                            Tüm paketleri görüntüle →
                        </a>
                    </div>
                </div>
                
                <?php elseif ($selected_company): ?>
    <!-- Mevcut Şirket Dashboard'u -->
    
    <?php
    // Şirket için bekleyen belgeleri çek
    $stmt = $pdo->prepare("
        SELECT rd.*, u.first_name as admin_first_name, u.last_name as admin_last_name
        FROM requested_documents rd
        LEFT JOIN users u ON rd.requested_by = u.id
        WHERE rd.user_id = ? AND rd.related_type = 'company' 
        AND rd.related_id = ? AND rd.is_uploaded = 0 AND rd.is_required = 1
        AND EXISTS (SELECT 1 FROM required_document_types rdt WHERE rdt.document_type = rd.document_type AND rdt.is_active = 1 AND rdt.is_required = 1)
        ORDER BY CASE WHEN rd.deadline IS NULL THEN 1 ELSE 0 END, rd.deadline ASC, rd.requested_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $selected_company['id']]);
    $company_pending_documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Şirket için satın alınan paketleri çek
    $stmt = $pdo->prepare("
        SELECT pp.*, p.name as package_name, p.description as package_description, 
               t.status as payment_status, t.amount, t.currency, t.created_at as purchase_date,
               (SELECT COUNT(*) FROM package_documents pd WHERE pd.purchased_package_id = pp.id AND pd.is_required = 1 AND pd.is_uploaded = 0) as pending_documents,
               (SELECT COUNT(*) FROM package_process_logs ppl WHERE ppl.purchased_package_id = pp.id) as total_actions
        FROM purchased_packages pp
        JOIN packages p ON pp.package_id = p.id
        JOIN transactions t ON pp.transaction_id = t.id
        WHERE pp.user_id = ? 
        ORDER BY pp.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $company_packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Şirket kuruluş tarihinden bu yana geçen gün sayısı
    $reg_date = new DateTime($selected_company['registration_date'] ?? $selected_company['created_at']);
    $now = new DateTime();
    $days_since_reg = $reg_date->diff($now)->days;
    
    // Şirket logları
    $stmt = $pdo->prepare("
        SELECT * FROM application_logs 
        WHERE application_id IN (
            SELECT id FROM company_applications 
            WHERE user_id = ? AND status = 'completed'
        )
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $company_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    
    <!-- Ana Şirket Kartı -->
    <div class="bg-gradient-to-br from-[#56c0c1] to-[#1278b7] rounded-2xl shadow-xl overflow-hidden mb-8">
        <div class="p-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-white"><?= $selected_company['company_name'] ?></h2>
                    <p class="text-white/80 mt-1"><?= $selected_company['tax_id'] ?: 'Vergi numarası henüz atanmadı' ?></p>
                </div>
                <span class="px-4 py-2 bg-white/20 backdrop-blur-sm rounded-lg text-white font-medium">
                    <span class="mr-2"><?= $selected_company['flag_emoji'] ?></span>
                    <?= $selected_company['country_name'] ?>
                </span>
            </div>
            
            <!-- Şirket Bilgileri -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                    <div class="flex items-center mb-2">
                        <svg class="w-5 h-5 text-white/70 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                        <span class="text-white/70 text-sm">Şirket Tipi</span>
                    </div>
                    <p class="text-white font-bold text-lg"><?= $selected_company['company_type'] ?></p>
                </div>
                
                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                    <div class="flex items-center mb-2">
                        <svg class="w-5 h-5 text-white/70 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                        </svg>
                        <span class="text-white/70 text-sm">Lokasyon</span>
                    </div>
                    <p class="text-white font-bold text-lg"><?= $selected_company['address'] ?? 'Belirtilmemiş' ?></p>
                </div>
                
                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                    <div class="flex items-center mb-2">
                        <svg class="w-5 h-5 text-white/70 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <span class="text-white/70 text-sm">Kuruluş Tarihi</span>
                    </div>
                    <p class="text-white font-bold text-lg"><?= date('d.m.Y', strtotime($selected_company['registration_date'] ?? $selected_company['created_at'])) ?></p>
                </div>
                
                <div class="bg-white/10 backdrop-blur-sm rounded-xl p-4">
                    <div class="flex items-center mb-2">
                        <svg class="w-5 h-5 text-white/70 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                        </svg>
                        <span class="text-white/70 text-sm">Durum</span>
                    </div>
                    <?php
                    $status_info = [
                        'active' => ['text' => 'Aktif', 'class' => 'bg-green-500/20 text-green-100'],
                        'pending' => ['text' => 'Beklemede', 'class' => 'bg-yellow-500/20 text-yellow-100'],
                        'suspended' => ['text' => 'Askıda', 'class' => 'bg-red-500/20 text-red-100']
                    ];
                    $current_status = $status_info[$selected_company['status']] ?? $status_info['pending'];
                    ?>
                    <span class="px-3 py-1 rounded-lg <?= $current_status['class'] ?> font-bold inline-block">
                        <?= $current_status['text'] ?>
                    </span>
                </div>
            </div>
            
            <!-- Butonlar -->
            <div class="flex flex-col md:flex-row items-center justify-between gap-4">
                <div class="flex items-center space-x-3">
                    <?php if ($selected_company['status'] === 'active'): ?>
                    <div class="px-4 py-2 bg-green-500/20 backdrop-blur-sm rounded-lg text-green-100 font-medium">
                        ✓ Şirket Aktif
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="flex space-x-3">
                  
                    <?php
                    // Şirket kuruluş application'ını bul
                    $stmt = $pdo->prepare("
                        SELECT id FROM company_applications 
                        WHERE user_id = ? AND status = 'completed' 
                        AND company_name_1 = ?
                        LIMIT 1
                    ");
                    $stmt->execute([$_SESSION['user_id'], $selected_company['company_name']]);
                    $company_app = $stmt->fetch();
                    ?>
                    
                    <?php if ($company_app): ?>
                    <a href="application-detail.php?id=<?= $company_app['id'] ?>" 
                       class="px-6 py-3 bg-white/20 backdrop-blur-sm text-white rounded-xl font-semibold hover:bg-white/30 transition">
                        Kuruluş Detayları
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (!empty($company_pending_documents)): ?>
    <!-- Bekleyen Belgeler Detaylı -->
    <div class="mb-8">
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between mb-6">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center mr-3">
                        <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Bekleyen Belgeler</h3>
                        <p class="text-sm text-gray-500"><?= count($company_pending_documents) ?> belge yüklemenizi bekliyor</p>
                    </div>
                </div>
                <a href="documents.php" class="text-blue-600 hover:text-blue-700 font-medium">
                    Tümünü Gör →
                </a>
            </div>
            
            <div class="space-y-3">
                <?php foreach (array_slice($company_pending_documents, 0, 3) as $doc): ?>
                <div class="flex items-center justify-between p-4 bg-orange-50 rounded-lg">
                    <div>
                        <h4 class="font-medium text-gray-900"><?= $doc['document_name'] ?></h4>
                        <p class="text-sm text-gray-600 mt-1"><?= $doc['description'] ?></p>
                        <?php if ($doc['deadline']): ?>
                        <p class="text-xs text-red-600 mt-1">Son tarih: <?= date('d.m.Y', strtotime($doc['deadline'])) ?></p>
                        <?php endif; ?>
                    </div>
                    <a href="documents.php" class="px-4 py-2 bg-orange-600 text-white rounded-lg hover:bg-orange-700 transition">
                        Yükle
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- İstatistik Kartları -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 lg:gap-6 mb-8">
        <div class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-gradient-to-r from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                </div>
                <span class="text-sm font-medium text-gray-500">Aktif</span>
            </div>
            <h3 class="text-sm font-medium text-gray-500">Şirket Yaşı</h3>
            <p class="text-2xl font-bold text-gray-900 mt-1"><?= $days_since_reg ?> Gün</p>
        </div>

        <div class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-gradient-to-r from-purple-100 to-violet-100 rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                    </svg>
                </div>
                <span class="text-sm font-medium text-purple-600"><?= count($company_packages) ?></span>
            </div>
            <h3 class="text-sm font-medium text-gray-500">Toplam Paket</h3>
            <p class="text-2xl font-bold text-gray-900 mt-1"><?= count($company_packages) ?></p>
        </div>

        <div class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-gradient-to-r from-green-100 to-emerald-100 rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <span class="text-sm font-medium text-green-600">
                    <?= count(array_filter($company_packages, function($p) { return $p['status'] == 'completed'; })) ?>
                </span>
            </div>
            <h3 class="text-sm font-medium text-gray-500">Tamamlanan</h3>
            <p class="text-2xl font-bold text-gray-900 mt-1">
                <?= count(array_filter($company_packages, function($p) { return $p['status'] == 'completed'; })) ?>
            </p>
        </div>

        <div class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow">
            <div class="flex items-center justify-between mb-4">
                <div class="w-12 h-12 bg-gradient-to-r from-orange-100 to-amber-100 rounded-xl flex items-center justify-center">
                    <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <span class="text-sm font-medium text-orange-600"><?= count($company_pending_documents) ?></span>
            </div>
            <h3 class="text-sm font-medium text-gray-500">Bekleyen Belge</h3>
            <p class="text-2xl font-bold text-gray-900 mt-1"><?= count($company_pending_documents) ?></p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 lg:gap-6 mb-8">
        <!-- Şirket Bilgileri Detay -->
        <div class="lg:col-span-2 bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-5 h-5 text-gray-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                        <h3 class="text-lg font-semibold text-gray-900">Şirket Detayları</h3>
                    </div>
                    <a href="company-details.php?id=<?= $selected_company['id'] ?>" class="text-blue-600 hover:text-blue-700 text-sm font-medium">
                        Tümünü Gör →
                    </a>
                </div>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Firma Unvanı</label>
                            <p class="text-sm font-medium text-gray-900"><?= $selected_company['company_name'] ?></p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Vergi Numarası</label>
                            <p class="text-sm font-medium text-gray-900"><?= $selected_company['tax_id'] ?? 'Henüz atanmadı' ?></p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Kayıt Tarihi</label>
                            <p class="text-sm font-medium text-gray-900"><?= date('d.m.Y', strtotime($selected_company['registration_date'] ?? $selected_company['created_at'])) ?></p>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Ülke</label>
                            <p class="text-sm font-medium text-gray-900"><?= $selected_company['country_name'] ?></p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Şirket Tipi</label>
                            <p class="text-sm font-medium text-gray-900"><?= $selected_company['company_type'] ?></p>
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-gray-500 mb-1">Durum</label>
                            <?php
                            $company_status_colors = [
                                'active' => 'bg-green-100 text-green-800',
                                'pending' => 'bg-yellow-100 text-yellow-800',
                                'suspended' => 'bg-red-100 text-red-800'
                            ];
                            $company_status_texts = [
                                'active' => 'Aktif',
                                'pending' => 'Beklemede',
                                'suspended' => 'Askıda'
                            ];
                            $status_color = $company_status_colors[$selected_company['status']] ?? 'bg-gray-100 text-gray-800';
                            $status_text = $company_status_texts[$selected_company['status']] ?? 'Bilinmiyor';
                            ?>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?= $status_color ?>">
                                <?= $status_text ?>
                            </span>
                        </div>
                    </div>
                </div>
                <div class="mt-6 pt-6 border-t border-gray-100">
                    <div class="flex items-center justify-between">
                        <div class="flex space-x-3">
                            <a href="documents.php" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                </svg>
                                Dokümanlar
                            </a>
                            <a href="company-details.php?id=<?= $selected_company['id'] ?>" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                Yönet
                            </a>
                        </div>
                        <div class="text-sm text-gray-500">
                            Son güncellenme: <?= date('d.m.Y', strtotime($selected_company['updated_at'] ?? $selected_company['created_at'])) ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Hızlı İşlemler -->
        <div class="bg-white rounded-2xl shadow-sm p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Hızlı İşlemler</h3>
            <div class="space-y-3">
                <a href="packages.php" class="flex items-center justify-between p-4 rounded-xl border border-gray-200 hover:border-blue-300 hover:bg-blue-50 transition group">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center group-hover:bg-blue-200 transition">
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                        </div>
                        <span class="ml-3 font-medium text-gray-700">Yeni Hizmet Al</span>
                    </div>
                    <svg class="w-5 h-5 text-gray-400 group-hover:text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
                
                <a href="my-packages.php" class="flex items-center justify-between p-4 rounded-xl border border-gray-200 hover:border-purple-300 hover:bg-purple-50 transition group">
                    <div class="flex items-center">
                        <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center group-hover:bg-purple-200 transition">
                            <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                            </svg>
                        </div>
                        <span class="ml-3 font-medium text-gray-700">Paketlerim</span>
                    </div>
                    <svg class="w-5 h-5 text-gray-400 group-hover:text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                    </svg>
                </a>
                
                <a href="documents.php" class="flex items-center justify-between p-4 rounded-xl border border-gray-200 hover:border-green-300 hover:bg-green-50 transition group">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center group-hover:bg-green-200 transition">
                        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                        </svg>
                    </div>
                    <span class="ml-3 font-medium text-gray-700">Belge Yükle</span>
                </div>
                <svg class="w-5 h-5 text-gray-400 group-hover:text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
            </a>
            
            <a href="support.php" class="flex items-center justify-between p-4 rounded-xl border border-gray-200 hover:border-orange-300 hover:bg-orange-50 transition group">
                <div class="flex items-center">
                    <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center group-hover:bg-orange-200 transition">
                        <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                    </div>
                    <span class="ml-3 font-medium text-gray-700">Destek Al</span>
                </div>
                <svg class="w-5 h-5 text-gray-400 group-hover:text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                </svg>
            </a>
        </div>
    </div>
</div>

<!-- Son Satın Alınan Paketler -->
<?php if (!empty($company_packages)): ?>
<div class="bg-white rounded-2xl shadow-sm overflow-hidden mb-8">
    <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <svg class="w-5 h-5 text-gray-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                </svg>
                <h3 class="text-lg font-semibold text-gray-900">Satın Alınan Hizmetler</h3>
            </div>
            <a href="my-packages.php" class="text-blue-600 hover:text-blue-700 text-sm font-medium">
                Tümünü Gör →
            </a>
        </div>
    </div>
    <div class="divide-y divide-gray-200">
        <?php foreach (array_slice($company_packages, 0, 5) as $package): ?>
        <div class="p-4 hover:bg-gray-50 transition-colors">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-4">
                    <div class="flex-shrink-0">
                        <?php
                        $status_icons = [
                            'pending_payment' => '<svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
                            'in_progress' => '<svg class="w-8 h-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
                            'waiting_documents' => '<svg class="w-8 h-8 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>',
                            'completed' => '<svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
                            'cancelled' => '<svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>'
                        ];
                        echo $status_icons[$package['status']] ?? $status_icons['pending_payment'];
                        ?>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-gray-900"><?= $package['package_name'] ?></h3>
                        <p class="text-sm text-gray-500">
                            Sipariş No: TRN<?= date('Y', strtotime($package['purchase_date'])) ?><?= str_pad($package['transaction_id'], 6, '0', STR_PAD_LEFT) ?>
                        </p>
                        <?php if ($package['pending_documents'] > 0): ?>
                        <p class="text-xs text-orange-600 mt-1">
                            <?= $package['pending_documents'] ?> belge bekleniyor
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <div class="text-right">
                        <p class="text-sm font-bold text-gray-900"><?= $package['currency'] ?> <?= number_format($package['amount'], 2) ?></p>
                        <?php
                        $status_classes = [
                            'pending_payment' => 'bg-yellow-100 text-yellow-800',
                            'in_progress' => 'bg-blue-100 text-blue-800',
                            'waiting_documents' => 'bg-orange-100 text-orange-800',
                            'completed' => 'bg-green-100 text-green-800',
                            'cancelled' => 'bg-red-100 text-red-800'
                        ];
                        $status_texts = [
                            'pending_payment' => 'Ödeme Bekleniyor',
                            'in_progress' => 'İşlemde',
                            'waiting_documents' => 'Evrak Bekleniyor',
                            'completed' => 'Tamamlandı',
                            'cancelled' => 'İptal'
                        ];
                        ?>
                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $status_classes[$package['status']] ?>">
                            <?= $status_texts[$package['status']] ?>
                        </span>
                    </div>
                    <a href="package-details.php?id=<?= $package['id'] ?>" 
                       class="text-gray-400 hover:text-gray-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                        </svg>
                    </a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- Profesyonel Hizmetler -->
<div class="bg-white rounded-2xl p-8 shadow-sm">
    <div class="mb-8">
        <h3 class="text-2xl font-bold text-gray-900 mb-2">Ek Hizmetlerimiz</h3>
        <p class="text-gray-600">Şirketiniz için ihtiyaç duyabileceğiniz diğer profesyonel hizmetler</p>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <?php foreach ($featured_packages as $index => $package): 
            $features = json_decode($package['features'], true);
            $isPopular = $index === 1;
        ?>
        <div class="bg-gradient-to-br from-purple-50 to-indigo-50 rounded-2xl p-6 border border-purple-100 <?= $isPopular ? 'relative overflow-hidden' : '' ?>">
            <?php if ($isPopular): ?>
            <div class="absolute top-4 right-4 bg-gradient-to-r from-orange-500 to-red-500 text-white text-xs font-bold px-3 py-1 rounded-full">
                POPÜLER
            </div>
            <?php endif; ?>
            
            <div class="text-center mb-6">
                <div class="w-16 h-16 bg-gradient-to-r from-purple-500 to-indigo-600 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg">
                    <?php if ($package['logo']): ?>
                        <img src="<?= $package['logo'] ?>" alt="<?= $package['name'] ?>" class="w-8 h-8">
                    <?php else: ?>
                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                        </svg>
                    <?php endif; ?>
                </div>
                <h4 class="text-xl font-bold text-gray-900"><?= $package['name'] ?></h4>
                <p class="text-sm text-gray-600 mt-2"><?= $package['description'] ?></p>
            </div>
            
            <div class="text-center">
            
                
            <a href="https://wa.me/+908503057423" 
                                          >
                                        <button   class="w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-3 rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition">
                                            Bilgi Al</button> 
                                        </a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <div class="text-center mt-8">
        <a href="packages.php" class="text-blue-600 hover:text-blue-700 font-medium">
            Tüm hizmetleri görüntüle →
        </a>
    </div>
</div>
                
            <?php else: ?>
                <!-- Varsayılan Dashboard (Hiç seçim yapılmamış) -->
                <?php if (!empty($pending_documents)): ?>
                <div class="mb-6">
                    <div class="bg-orange-50 border border-orange-200 rounded-xl p-4">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-orange-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3 flex-1">
                                <h3 class="text-sm font-medium text-orange-800">
                                    Yüklemeniz gereken <?= $count_requested ?> belge var
                                </h3>
                                <div class="mt-2 text-sm text-orange-700">
                                    <ul class="list-disc pl-5 space-y-1">
                                        <?php foreach ($pending_documents as $doc): ?>
                                        <li>
                                            <?= $doc['document_name'] ?>
                                            <?php if ($doc['deadline']): ?>
                                            <span class="text-red-600">(Son tarih: <?= date('d.m.Y', strtotime($doc['deadline'])) ?>)</span>
                                            <?php endif; ?>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <div class="mt-3">
                                    <a href="documents.php" class="text-sm font-medium text-orange-600 hover:text-orange-500">
                                        Belgeleri yükle →
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Şirket Kurma Slider -->
                <div class="bg-gradient-to-r from-[#56c0c1] via-[#1278b7] to-[#56c0c1] rounded-2xl shadow-xl overflow-hidden mb-8">
                    <div class="swiper companySlider">
                        <div class="swiper-wrapper">
                            <?php foreach ($countries as $country): ?>
                            <div class="swiper-slide">
                                <div class="p-8 lg:p-12">
                                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-center">
                                        <div class="text-white">
                                            <h2 class="text-3xl lg:text-4xl font-bold mb-4">
                                                <?= $country['name'] ?>'de Şirket Kurma Fırsatı
                                            </h2>
                                            <h3 class="text-xl lg:text-2xl font-semibold mb-4 text-cyan-100">
                                                Vergi Avantajlarıyla!
                                            </h3>
                                            <p class="text-lg text-cyan-100 mb-8">
                                                <?= $country['name'] ?> sıfır kurumlar vergisi avantajıyla şirketinizi kurun,
                                                uluslararası ticaret ve yatırım fırsatlarından yararlanın.
                                                Prestijli iş çevreleriyle yerinizi alın.
                                            </p>
                                            <a href="create.php" 
                                               class="inline-flex items-center px-6 py-3 bg-white text-[#1278b7] rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition">
                                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                </svg>
                                                Hemen Başvur
                                            </a>
                                            <div class="mt-4 text-sm text-cyan-200 italic">
                                                Nasıl paket satın alırım?
                                            </div>
                                        </div>
                                        <div class="hidden lg:block">
                                            <div class="bg-white/10 backdrop-blur-sm rounded-2xl p-2">
                                                <img src="assets/images/<?= strtolower($country['code']) ?>.jpg" 
                                                     alt="<?= $country['name'] ?>" 
                                                     class="w-full h-auto">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="swiper-pagination"></div>
                        <div class="swiper-button-next"></div>
                        <div class="swiper-button-prev"></div>
                    </div>
                </div>

                <!-- Döviz Kartları -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 lg:gap-6 mb-8">
                    <div class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="w-12 h-12 bg-gradient-to-r from-green-100 to-emerald-100 rounded-xl flex items-center justify-center">
                                    <span class="text-2xl">💵</span>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-500">USD ⇄ TL</div>
                                    <div class="text-2xl font-bold text-gray-900">38,57</div>
                                </div>
                            </div>
                            <div class="text-green-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="w-12 h-12 bg-gradient-to-r from-blue-100 to-indigo-100 rounded-xl flex items-center justify-center">
                                    <span class="text-2xl">💶</span>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-500">EUR ⇄ TL</div>
                                    <div class="text-2xl font-bold text-gray-900">43,39</div>
                                </div>
                            </div>
                            <div class="text-blue-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-2xl p-6 shadow-sm hover:shadow-md transition-shadow">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center space-x-4">
                                <div class="w-12 h-12 bg-gradient-to-r from-purple-100 to-violet-100 rounded-xl flex items-center justify-center">
                                    <span class="text-2xl">💷</span>
                                </div>
                                <div>
                                    <div class="text-sm font-medium text-gray-500">GBP ⇄ TL</div>
                                    <div class="text-2xl font-bold text-gray-900">51,08</div>
                                </div>
                            </div>
                            <div class="text-purple-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"></path>
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($recent_packages)): ?>
                <div class="mb-8">
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">Satın Alınan Paketler</h2>
                        <a href="my-packages.php" class="text-sm text-blue-600 hover:text-blue-700">Tümünü gör →</a>
                    </div>
                    
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <div class="divide-y divide-gray-200">
                            <?php foreach ($recent_packages as $package): ?>
                            <div class="p-4 hover:bg-gray-50 transition-colors">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-4">
                                        <div class="flex-shrink-0">
                                            <?php
                                            $status_icons = [
                                                'pending_payment' => '<svg class="w-8 h-8 text-yellow-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
                                                'in_progress' => '<svg class="w-8 h-8 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
'waiting_documents' => '<svg class="w-8 h-8 text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>',
                                                'completed' => '<svg class="w-8 h-8 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>',
                                                'cancelled' => '<svg class="w-8 h-8 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>'
                                            ];
                                            echo $status_icons[$package['status']] ?? $status_icons['pending_payment'];
                                            ?>
                                        </div>
                                        <div>
                                            <h3 class="text-sm font-semibold text-gray-900"><?= $package['package_name'] ?></h3>
                                            <p class="text-sm text-gray-500">
                                                Sipariş No: TRN<?= date('Y', strtotime($package['created_at'])) ?><?= str_pad($package['transaction_id'], 6, '0', STR_PAD_LEFT) ?>
                                            </p>
                                            <?php if ($package['pending_documents'] > 0): ?>
                                            <p class="text-xs text-orange-600 mt-1">
                                                <?= $package['pending_documents'] ?> belge bekleniyor
                                            </p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div class="flex items-center space-x-4">
                                        <div class="text-right">
                                            <?php
                                            $status_classes = [
                                                'pending_payment' => 'bg-yellow-100 text-yellow-800',
                                                'in_progress' => 'bg-blue-100 text-blue-800',
                                                'waiting_documents' => 'bg-orange-100 text-orange-800',
                                                'completed' => 'bg-green-100 text-green-800',
                                                'cancelled' => 'bg-red-100 text-red-800'
                                            ];
                                            $status_texts = [
                                                'pending_payment' => 'Ödeme Bekleniyor',
                                                'in_progress' => 'İşlemde',
                                                'waiting_documents' => 'Evrak Bekleniyor',
                                                'completed' => 'Tamamlandı',
                                                'cancelled' => 'İptal'
                                            ];
                                            ?>
                                            <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full <?= $status_classes[$package['status']] ?>">
                                                <?= $status_texts[$package['status']] ?>
                                            </span>
                                            <p class="text-sm text-gray-500 mt-1"><?= date('d.m.Y', strtotime($package['created_at'])) ?></p>
                                        </div>
                                        <a href="package-details.php?id=<?= $package['id'] ?>" 
                                           class="text-blue-600 hover:text-blue-700">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                            </svg>
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Paketler -->
                <div class="bg-white rounded-2xl p-8 shadow-sm">
                    <div class="mb-8">
                        <h3 class="text-2xl font-bold text-gray-900 mb-2">Profesyonel Hizmetlerimiz</h3>
                        <p class="text-gray-600">Amerika'da şirket kurulum ve yönetim sürecinizde ihtiyaç duyabileceğiniz tüm hizmetler</p>
                    </div>
                    
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <?php foreach ($featured_packages as $index => $package): 
                            $features = json_decode($package['features'], true);
                            $isPopular = $index === 1; // Ortadaki paketi popüler olarak işaretle
                        ?>
                        <div class="bg-gradient-to-br from-purple-50 to-indigo-50 rounded-2xl p-6 border border-purple-100 <?= $isPopular ? 'relative overflow-hidden' : '' ?>">
                            <?php if ($isPopular): ?>
                            <div class="absolute top-4 right-4 bg-gradient-to-r from-orange-500 to-red-500 text-white text-xs font-bold px-3 py-1 rounded-full">
                                POPÜLER
                            </div>
                            <?php endif; ?>
                            
                            <div class="text-center mb-6">
                                <div class="w-16 h-16 bg-gradient-to-r from-purple-500 to-indigo-600 rounded-2xl mx-auto mb-4 flex items-center justify-center shadow-lg">
                                    <?php if ($package['logo']): ?>
                                        <img src="<?= $package['logo'] ?>" alt="<?= $package['name'] ?>" class="w-8 h-8">
                                    <?php else: ?>
                                        <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                        </svg>
                                    <?php endif; ?>
                                </div>
                                <h4 class="text-xl font-bold text-gray-900"><?= $package['name'] ?></h4>
                                <p class="text-sm text-gray-600 mt-2"><?= $package['description'] ?></p>
                            </div>
                            
                            <div class="text-center">
                            <a href="https://wa.me/+908503057423" 
                                          >
                                        <button   class="w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-3 rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition">
                                            Bilgi Al</button> 
                                        </a>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="text-center mt-8">
                        <a href="packages.php" class="text-blue-600 hover:text-blue-700 font-medium">
                            Tüm paketleri görüntüle →
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<!-- Swiper JS -->
<script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>

<script>
    // Mobile menu toggle
    function toggleMobileMenu() {
        const menu = document.getElementById('mobileMenu');
        const overlay = document.getElementById('mobileMenuOverlay');
        
        menu.classList.toggle('active');
        overlay.classList.toggle('hidden');
    }

    // Overlay click handler
    document.getElementById('mobileMenuOverlay').addEventListener('click', toggleMobileMenu);

    // Swiper initialization
    const swiper = new Swiper('.companySlider', {
        slidesPerView: 1,
        spaceBetween: 30,
        loop: true,
        autoplay: {
            delay: 5000,
            disableOnInteraction: false,
        },
        pagination: {
            el: '.swiper-pagination',
            clickable: true,
        },
        navigation: {
            nextEl: '.swiper-button-next',
            prevEl: '.swiper-button-prev',
        },
    });
</script>
<?php include 'includes/payment-modal.php'; ?>

<script>
// Satın Al butonları için event listener
document.querySelectorAll('[onclick^="openPaymentModal"]').forEach(button => {
    button.onclick = function(e) {
        e.preventDefault();
        const packageId = this.getAttribute('onclick').match(/\d+/)[1];
        openPaymentModal(packageId);
    };
});

// Company/Application switcher: update active selection then navigate to detail
(function initCompanySwitcher(){
  const items = document.querySelectorAll('.company-selector');
  if (!items.length) return;
  items.forEach(function(item){
    item.addEventListener('click', async function(){
      const type = this.getAttribute('data-type');
      const companyId = this.getAttribute('data-company-id');
      const applicationId = this.getAttribute('data-application-id');
      const id = type === 'company' ? companyId : applicationId;
      try {
        // Update session active entity
        if (type && id) {
          const resp = await fetch('ajax/select_company.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `type=${encodeURIComponent(type)}&id=${encodeURIComponent(id)}`
          });
          // Redirect without params; detail resolves by session
          window.location.href = 'application-detail.php';
        }
      } catch (e) {
        window.location.href = 'application-detail.php';
      }
    });
  });
})();
</script>
</body>
</html>