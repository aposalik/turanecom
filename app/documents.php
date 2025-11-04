<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'includes/db_config.php';

// Aktif şirketi belirle
$activeCompanyId = $_SESSION['active_company_id'] ?? null;
$activeCompanyType = $_SESSION['active_company_type'] ?? null;
if (!$activeCompanyId || $activeCompanyType !== 'company') {
    // Son aktif şirketi otomatik seç (dashboard ile aynı davranış)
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

// Admin panelindeki aktif gerekli döküman tiplerini kullanıcıya senkronize et
try {
    // Gerekli tipleri çek
    $syncStmt = $pdo->prepare("SELECT document_type, document_name, description FROM required_document_types WHERE is_active = 1 AND is_required = 1");
    $syncStmt->execute();
    $required_types = $syncStmt->fetchAll(PDO::FETCH_ASSOC);

    if (!empty($required_types) && $activeCompanyId) {
        foreach ($required_types as $t) {
            // Bu şirket için bu türde bir kayıt var mı (uploaded ya da pending farketmez)
            $existsStmt = $pdo->prepare("SELECT id FROM requested_documents WHERE user_id = ? AND document_type = ? AND related_type='company' AND related_id = ? LIMIT 1");
            $existsStmt->execute([$_SESSION['user_id'], $t['document_type'], $activeCompanyId]);
            if (!$existsStmt->fetch(PDO::FETCH_ASSOC)) {
                // Yoksa pending kayıt oluştur
                $ins = $pdo->prepare("INSERT INTO requested_documents (user_id, document_type, document_name, description, related_type, related_id, is_required, is_uploaded, requested_at) VALUES (?, ?, ?, ?, 'company', ?, 1, 0, NOW())");
                $ins->execute([$_SESSION['user_id'], $t['document_type'], $t['document_name'], $t['description'], $activeCompanyId]);
            }
        }
        // Admin panelinde pasif edilen tipler varsa, kullanıcı tarafında pending olanları gizle
        $pdo->prepare("UPDATE requested_documents rd SET rd.is_required = 0 WHERE rd.user_id = ? AND rd.related_type='company' AND rd.related_id = ? AND rd.is_uploaded = 0 AND NOT EXISTS (SELECT 1 FROM required_document_types rdt WHERE rdt.document_type = rd.document_type AND rdt.is_active = 1 AND rdt.is_required = 1)")->execute([$_SESSION['user_id'], $activeCompanyId]);
    }
} catch (Exception $e) {
    // Sessizce geç; müşteri deneyimini bozmayalım
}

// İstenen dökümanları çek
$stmt = $pdo->prepare("
    SELECT rd.*, u.first_name as admin_first_name, u.last_name as admin_last_name
    FROM requested_documents rd
    LEFT JOIN users u ON rd.requested_by = u.id
    WHERE rd.user_id = ? 
      AND rd.is_uploaded = 0
      AND rd.is_required = 1
      AND rd.related_type = 'company'
      AND rd.related_id = ?
      AND EXISTS (
        SELECT 1 FROM required_document_types rdt 
        WHERE rdt.document_type = rd.document_type AND rdt.is_active = 1 AND rdt.is_required = 1
      )
    ORDER BY rd.requested_at ASC
");
$stmt->execute([$_SESSION['user_id'], $activeCompanyId]);
$requested_documents_raw = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Aynı document_type tekrarlarını önlemek için tekilleştir
$seen_types = [];
$requested_documents = [];
foreach ($requested_documents_raw as $doc) {
    $key = $doc['document_type'] ?: ($doc['document_name'] . '|' . ($doc['description'] ?? ''));
    if (!isset($seen_types[$key])) {
        $seen_types[$key] = true;
        $requested_documents[] = $doc;
    }
}

// Pakete özel dökümanları çek
if (!empty($activeCompanyId)) {
    $stmt = $pdo->prepare("
        SELECT pd.*, pp.package_id, p.name as package_name, 
               pp.id as purchased_package_id
        FROM package_documents pd
        JOIN purchased_packages pp ON pd.purchased_package_id = pp.id
        JOIN packages p ON pp.package_id = p.id
        WHERE pp.user_id = ? AND pp.company_id = ?
        ORDER BY pd.requested_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $activeCompanyId]);
} else {
    $stmt = $pdo->prepare("
        SELECT pd.*, pp.package_id, p.name as package_name, 
               pp.id as purchased_package_id
        FROM package_documents pd
        JOIN purchased_packages pp ON pd.purchased_package_id = pp.id
        JOIN packages p ON pp.package_id = p.id
        WHERE pp.user_id = ?
        ORDER BY pd.requested_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
}
$package_documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Add acknowledged column if not exists
try {
    $pdo->exec("ALTER TABLE user_documents ADD COLUMN acknowledged TINYINT(1) DEFAULT 0");
} catch (Exception $e) {
    // Column already exists
}

// Genel dökümanları çek (status dahil)
if (!empty($activeCompanyId)) {
    $stmt = $pdo->prepare("
        SELECT *, COALESCE(status, 'pending') as status, COALESCE(acknowledged, 0) as acknowledged FROM user_documents 
        WHERE user_id = ? AND company_id = ?
        ORDER BY uploaded_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $activeCompanyId]);
} else {
    $stmt = $pdo->prepare("
        SELECT *, COALESCE(status, 'pending') as status, COALESCE(acknowledged, 0) as acknowledged FROM user_documents 
        WHERE user_id = ?
        ORDER BY uploaded_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
}
$user_documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Reddedilen ve onayla nmamış belgeleri çek
if (!empty($activeCompanyId)) {
    $stmt = $pdo->prepare("
        SELECT * FROM user_documents 
        WHERE user_id = ? AND company_id = ? AND status = 'rejected' AND acknowledged = 0
        ORDER BY uploaded_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $activeCompanyId]);
} else {
    $stmt = $pdo->prepare("
        SELECT * FROM user_documents 
        WHERE user_id = ? AND status = 'rejected' AND acknowledged = 0
        ORDER BY uploaded_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
}
$unacknowledged_rejections = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Yüklenmiş istenen dökümanları çek (Bekleyen Belgeler'den yüklenenler)
if (!empty($activeCompanyId)) {
    $stmt = $pdo->prepare("
        SELECT rd.*, ud.status as doc_status, ud.notes as doc_notes, rd.requested_at as uploaded_at 
        FROM requested_documents rd
        LEFT JOIN user_documents ud ON rd.file_path = ud.file_path
        WHERE rd.user_id = ? AND rd.related_type = 'company' AND rd.related_id = ? AND rd.is_uploaded = 1
        ORDER BY rd.requested_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $activeCompanyId]);
    $uploaded_requested_documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $uploaded_requested_documents = [];
}

// Aktif şirket bağlamından application ID'yi bul
$filter_app_id = null;
if (!empty($_SESSION['active_application_id'])) {
    $filter_app_id = $_SESSION['active_application_id'];
} else {
    // Session'da yoksa, en son başvuruyu kullan
    $stmt = $pdo->prepare("SELECT id FROM company_applications WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    $first_app = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($first_app) {
        $filter_app_id = $first_app['id'];
    }
}

// Admin tarafından yüklenen belgeleri çek
$admin_uploaded_documents = [];

// DEBUG: Uncomment to see filter value
// echo "<!-- DEBUG: filter_app_id = " . ($filter_app_id ?? 'NULL') . " -->";

if ($filter_app_id) {
    $stmt = $pdo->prepare("
        SELECT cd.*, cd.created_at as uploaded_at, ca.company_name_1
        FROM company_documents cd
        JOIN company_applications ca ON cd.registration_id = ca.id
        WHERE ca.user_id = ? AND ca.id = ?
        ORDER BY cd.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $filter_app_id]);
    $admin_uploaded_documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Ödeme dekontlarını çek (aktif şirkete göre filtrele)
if (!empty($activeCompanyId)) {
    $stmt = $pdo->prepare("
        SELECT t.*, p.name as package_name, t.created_at as uploaded_at
        FROM transactions t
        LEFT JOIN packages p ON t.package_id = p.id
        WHERE t.user_id = ? 
              AND t.company_id = ?
              AND t.payment_details IS NOT NULL AND t.payment_details != ''
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $activeCompanyId]);
    $payment_receipts = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // DEBUG
    echo "<!-- DEBUG: activeCompanyId = $activeCompanyId, user_id = {$_SESSION['user_id']}, found " . count($payment_receipts) . " receipts -->";
    if (!empty($payment_receipts)) {
        foreach ($payment_receipts as $r) {
            echo "<!-- Receipt: id={$r['id']}, company_id={$r['company_id']}, status={$r['status']}, has_details=" . (!empty($r['payment_details']) ? 'yes' : 'no') . " -->";
        }
    }
} else {
    $payment_receipts = [];
    echo "<!-- DEBUG: No activeCompanyId -->";
}

$pageTitle = "Dökümanlarım";
$has_unacknowledged = count($unacknowledged_rejections) > 0;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="flex h-screen overflow-hidden">
        <!-- Sol Menü -->
        <?php include 'includes/left-menu.php'; ?>

        <!-- Ana İçerik -->
        <main class="flex-1 overflow-auto">
            <!-- Üst Bar -->
            <header class="bg-white border-b border-gray-100 sticky top-0 z-10">
                <div class="flex items-center justify-between px-8 py-4">
                    <h1 class="text-2xl font-semibold text-gray-900">Dökümanlarım</h1>
                    <button onclick="openUploadModal()" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                        </svg>
                        Yeni Döküman Yükle
                    </button>
                </div>
            </header>

            <div class="p-8">
                <!-- Reddedilen Belgeler Bildirimi -->
                <?php if (!empty($unacknowledged_rejections)): ?>
                <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6">
                    <div class="flex items-start">
                        <svg class="w-6 h-6 text-red-500 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <div class="flex-1">
                            <h3 class="text-red-800 font-semibold mb-2">Reddedilen Belgeler</h3>
                            <?php foreach ($unacknowledged_rejections as $doc): ?>
                            <div class="bg-white rounded-lg p-3 mb-2 border border-red-200">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <p class="font-medium text-gray-900"><?= htmlspecialchars($doc['document_name']) ?></p>
                                        <?php if (!empty($doc['notes'])): ?>
                                        <p class="text-sm text-gray-600 mt-1"><?= htmlspecialchars($doc['notes']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <button onclick="acknowledgeDocument(<?= $doc['id'] ?>)" class="ml-3 px-3 py-1 bg-red-600 text-white text-sm rounded hover:bg-red-700">
                                        Anla dım
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                <?php 
                // Quick counts for UI
                $count_package = 0; foreach ($package_documents as $d) { if (!empty($d['is_uploaded'])) { $count_package++; } }
                $count_general = count($user_documents);
                $count_receipts = 0; 
                foreach ($payment_receipts as $r) { 
                    $pd = json_decode($r['payment_details'], true) ?: []; 
                    if (!empty($pd['receipt_path']) || !empty($pd['receipt']) || !empty($pd['receipt_url'])) { 
                        $count_receipts++; 
                    }
                }
                echo "<!-- DEBUG: Total payment_receipts = " . count($payment_receipts) . ", count_receipts = $count_receipts -->";
                $count_requested = count($requested_documents);
                $count_admin = count($admin_uploaded_documents);
                $count_all_uploaded = $count_package + $count_general + $count_receipts + $count_admin;
                ?>
                <!-- Overview Cards -->
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6M5 5h14v14H5z"/></svg>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Toplam Yüklü</div>
                                <div class="text-xl font-bold text-gray-900"><?= $count_all_uploaded ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-orange-100 rounded-lg flex items-center justify-center mr-3">
                                <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M4 16h16L13.732 4a2 2 0 00-3.464 0L4 16z"/></svg>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Bekleyen</div>
                                <div class="text-xl font-bold text-gray-900"><?= $count_requested ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center mr-3">
                                <svg class="w-6 h-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Yönetici</div>
                                <div class="text-xl font-bold text-gray-900"><?= $count_admin ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mr-3">
                                <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8 6l-8 4m0-10L4 7m8 4v10"/></svg>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Paket</div>
                                <div class="text-xl font-bold text-gray-900"><?= $count_package ?></div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M5 5h14v14H5z"/></svg>
                            </div>
                            <div>
                                <div class="text-xs text-gray-500">Dekont</div>
                                <div class="text-xl font-bold text-gray-900"><?= $count_receipts ?></div>
                            </div>
                        </div>
                    </div>
                </div>
                <!-- İstenen Dökümanlar -->
                <?php if (!empty($requested_documents)): ?>
                <div class="bg-red-50 border border-red-200 rounded-xl p-6 mb-8">
                    <h2 class="text-lg font-semibold text-red-800 mb-4 flex items-center">
                        <svg class="w-6 h-6 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                        Yüklemeniz Gereken Dökümanlar
                    </h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php foreach ($requested_documents as $doc): ?>
                        <div class="bg-white rounded-lg p-4 border border-red-100">
                            <div class="flex justify-between items-start">
                                <div>
                                    <h3 class="font-semibold text-gray-900"><?= $doc['document_name'] ?></h3>
                                    <?php if (!empty($doc['description'])): ?>
                                    <p class="text-sm text-gray-600 mt-1"><?= $doc['description'] ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($doc['deadline'])): ?>
                                    <p class="text-sm text-red-600 mt-2">Son tarih: <?= date('d.m.Y', strtotime($doc['deadline'])) ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($doc['admin_first_name'])): ?>
                                    <p class="text-xs text-gray-500 mt-2">
                                        <span class="font-medium">İsteyen:</span> <?= $doc['admin_first_name'] ?> <?= $doc['admin_last_name'] ?>
                                    </p>
                                    <?php endif; ?>
                                </div>
                                <button onclick="uploadRequestedDocument(<?= $doc['id'] ?>)" 
                                        class="bg-red-600 text-white px-3 py-1 rounded text-sm hover:bg-red-700">
                                    Yükle
                                </button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Sekme Başlıkları -->
                <div class="bg-white rounded-xl shadow-sm p-1 mb-6">
                    <nav class="flex gap-1 flex-wrap">
                        <button id="tab-all" class="tab-button flex-1 py-3 px-3 text-center font-semibold text-gray-700 bg-white rounded-lg hover:bg-gray-50 transition-colors">
                            <div class="flex flex-col items-center">
                                <span class="text-sm mb-1">Tüm Dökümanlar</span>
                                <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-gray-100 text-gray-700"><?= $count_all_uploaded ?></span>
                            </div>
                        </button>
                        <button id="tab-general" class="tab-button flex-1 py-3 px-3 text-center font-semibold text-gray-700 bg-white rounded-lg hover:bg-gray-50 transition-colors">
                            <div class="flex flex-col items-center">
                                <span class="text-sm mb-1">Genel Dökümanlar</span>
                                <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-gray-100 text-gray-700"><?= $count_general ?></span>
                            </div>
                        </button>
                        <button id="tab-admin" class="tab-button flex-1 py-3 px-3 text-center font-semibold text-gray-700 bg-white rounded-lg hover:bg-gray-50 transition-colors">
                            <div class="flex flex-col items-center">
                                <span class="text-sm mb-1">Yönetici Belgeleri</span>
                                <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-gray-100 text-gray-700"><?= $count_admin ?></span>
                            </div>
                        </button>
                        <button id="tab-receipt" class="tab-button flex-1 py-3 px-3 text-center font-semibold text-gray-700 bg-white rounded-lg hover:bg-gray-50 transition-colors">
                            <div class="flex flex-col items-center">
                                <span class="text-sm mb-1">Ödeme Dekontları</span>
                                <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-gray-100 text-gray-700"><?= $count_receipts ?></span>
                            </div>
                        </button>
                        <button id="tab-package" class="tab-button flex-1 py-3 px-3 text-center font-semibold text-gray-700 bg-white rounded-lg hover:bg-gray-50 transition-colors">
                            <div class="flex flex-col items-center">
                                <span class="text-sm mb-1">Paket Dökümanları</span>
                                <span class="inline-flex items-center justify-center px-2 py-0.5 text-xs font-bold rounded-full bg-gray-100 text-gray-700"><?= $count_package ?></span>
                            </div>
                        </button>
                    </nav>
                </div>

                <!-- Search and Filters -->
                <div class="bg-white rounded-xl p-4 shadow-sm mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                    <div class="relative flex-1">
                        <input id="docSearch" type="text" placeholder="Döküman ara..." class="w-full pl-10 pr-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <svg class="w-5 h-5 text-gray-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35m0 0A7.5 7.5 0 103.5 3.5a7.5 7.5 0 0013.65 13.65z"/></svg>
                    </div>
                    <div class="flex items-center gap-3">
                        <select id="docSort" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <option value="date_desc">Tarihe göre (Yeni → Eski)</option>
                            <option value="date_asc">Tarihe göre (Eski → Yeni)</option>
                            <option value="name_asc">İsme göre (A → Z)</option>
                            <option value="name_desc">İsme göre (Z → A)</option>
                        </select>
                    </div>
                </div>

                <!-- Tüm Dökümanlar Tab -->
                <div id="all-content" class="tab-content">
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Döküman Adı</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tür</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Yüklenme Tarihi</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php 
                                // Tüm dökümanları birleştir
                                $all_documents = [];
                                
                                // Paket dökümanlarını ekle
                                foreach ($package_documents as $doc) {
                                    if ($doc['is_uploaded']) {
                                        $doc['category'] = 'Paket - ' . $doc['package_name'];
                                        $doc['category_type'] = 'package';
                                        $all_documents[] = $doc;
                                    }
                                }
                                
                                // Genel dökümanları ekle
                                foreach ($user_documents as $doc) {
                                    $doc['category'] = 'Genel';
                                    $doc['category_type'] = 'general';
                                    $doc['doc_status'] = $doc['status'] ?? 'pending';
                                    $all_documents[] = $doc;
                                }
                                
                                // Yüklenmiş istenen dökümanları ekle
                                foreach ($uploaded_requested_documents as $doc) {
                                    $doc['category'] = 'İstenen Belge';
                                    $doc['category_type'] = 'requested';
                                    $all_documents[] = $doc;
                                }
                                
                                // Admin tarafından yüklenen belgeleri ekle
                                foreach ($admin_uploaded_documents as $doc) {
                                    $doc['category'] = 'Yönetici';
                                    $doc['category_type'] = 'admin';
                                    $doc['doc_status'] = 'admin_uploaded';
                                    $all_documents[] = $doc;
                                }
                                
                                // Ödeme dekontlarını ekle
                                foreach ($payment_receipts as $receipt) {
                                    $payment_details = json_decode($receipt['payment_details'], true) ?: [];
                                    $receiptPath = $payment_details['receipt_path'] 
                                        ?? $payment_details['receipt'] 
                                        ?? $payment_details['receipt_url'] 
                                        ?? null;
                                    echo "<!-- DEBUG: Processing receipt id={$receipt['id']}, receiptPath=" . ($receiptPath ?? 'NULL') . " -->";
                                    if (!empty($receiptPath)) {
                                        $doc = [
                                            'document_name' => 'Ödeme Dekontu - ' . ($receipt['package_name'] ?? 'Paket'),
                                            'document_type' => 'Dekont',
                                            'category' => 'Ödeme',
                                            'category_type' => 'payment',
                                            'file_path' => $receiptPath,
                                            'uploaded_at' => $receipt['uploaded_at'],
                                            'doc_status' => $receipt['status']
                                        ];
                                        $all_documents[] = $doc;
                                        echo "<!-- DEBUG: Added receipt to all_documents -->";
                                    }
                                }
                                
                                // Tarihe göre sırala
                                usort($all_documents, function($a, $b) {
                                    return strtotime($b['uploaded_at']) - strtotime($a['uploaded_at']);
                                });
                                
                                foreach ($all_documents as $doc): 
                                ?>
                                <tr class="doc-row hover:bg-gray-50 transition-colors <?= ($doc['doc_status'] ?? 'pending') === 'rejected' ? 'bg-red-50 border-l-4 border-red-500' : '' ?>" data-name="<?= htmlspecialchars(strtolower($doc['document_name'])) ?>" data-date="<?= strtotime($doc['uploaded_at']) ?>">
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <svg class="w-5 h-5 text-gray-400 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                            <span class="text-sm font-medium text-gray-900"><?= $doc['document_name'] ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?= $doc['document_type'] ?? 'Diğer' ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $category_classes = [
                                            'package' => 'bg-blue-100 text-blue-800',
                                            'general' => 'bg-gray-100 text-gray-800',
                                            'payment' => 'bg-green-100 text-green-800',
                                            'requested' => 'bg-orange-100 text-orange-800',
                                            'admin' => 'bg-purple-100 text-purple-800'
                                        ];
                                        ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $category_classes[$doc['category_type']] ?? 'bg-gray-100 text-gray-800' ?>">
                                            <?= $doc['category'] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <?php
                                        $docStatus = $doc['doc_status'] ?? 'pending';
                                        $statusBadges = [
                                            'approved' => '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Onaylandı</span>',
                                            'rejected' => '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Reddedildi</span>',
                                            'pending' => '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 text-yellow-800">İncelemede</span>',
                                            'completed' => '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">Onaylandı</span>',
                                            'admin_uploaded' => '<span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-blue-100 text-blue-800">Yönetici Yüklemesi</span>'
                                        ];
                                        echo $statusBadges[$docStatus] ?? $statusBadges['pending'];
                                        ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 doc-date">
                                        <?= date('d.m.Y H:i', strtotime($doc['uploaded_at'])) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button onclick="downloadDocument('<?= $doc['file_path'] ?>')" class="text-blue-600 hover:text-blue-900 mr-3">
                                            İndir
                                        </button>
                                        <button onclick="previewDocument('<?= $doc['file_path'] ?>')" class="text-green-600 hover:text-green-900 mr-3">
                                            Önizle
                                        </button>
                                        <?php if (($doc['doc_status'] ?? 'pending') === 'rejected' && $doc['category_type'] !== 'admin'): ?>
                                        <button onclick="openUploadModal()" class="text-red-600 hover:text-red-900 font-medium">
                                            Yeniden Yükle
                                        </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Ödeme Dekontları Tab -->
                <div id="receipt-content" class="tab-content hidden">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        <?php foreach ($payment_receipts as $receipt): 
                            $payment_details = json_decode($receipt['payment_details'], true) ?: [];
                            $receiptPath = $payment_details['receipt_path'] 
                                ?? $payment_details['receipt'] 
                                ?? $payment_details['receipt_url'] 
                                ?? null;
                            if (!empty($receiptPath)):
                        ?>
                        <div class="bg-white rounded-lg border border-gray-200 overflow-hidden">
                            <div class="p-4">
                                <div class="flex items-center justify-between mb-3">
                                    <div class="flex items-center">
                                        <svg class="w-10 h-10 text-green-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                        </svg>
                                        <div>
                                            <h4 class="font-semibold text-gray-900"><?= $receipt['package_name'] ?></h4>
                                            <p class="text-sm text-gray-500">
                                                Sipariş No: TRN<?= date('Y', strtotime($receipt['created_at'])) ?><?= str_pad($receipt['id'], 6, '0', STR_PAD_LEFT) ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="space-y-2 text-sm">
                                    <div class="flex justify-between">
                                        <span class="text-gray-500">Tutar:</span>
                                        <span class="font-medium"><?= $receipt['currency'] ?> <?= number_format($receipt['amount'], 2) ?></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-500">Tarih:</span>
                                        <span><?= date('d.m.Y H:i', strtotime($receipt['created_at'])) ?></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-gray-500">Durum:</span>
                                        <?php
                                        $status_classes = [
                                            'pending' => 'bg-yellow-100 text-yellow-800',
                                            'processing' => 'bg-blue-100 text-blue-800',
                                            'completed' => 'bg-green-100 text-green-800',
                                            'cancelled' => 'bg-red-100 text-red-800',
                                            'failed' => 'bg-gray-100 text-gray-800'
                                        ];
                                        $status_texts = [
                                            'pending' => 'Beklemede',
                                            'processing' => 'İşleniyor',
                                            'completed' => 'Tamamlandı',
                                            'cancelled' => 'İptal',
                                            'failed' => 'Başarısız'
                                        ];
                                        ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $status_classes[$receipt['status']] ?>">
                                            <?= $status_texts[$receipt['status']] ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="mt-4 pt-4 border-t border-gray-100 flex space-x-2">
                                    <button onclick="downloadDocument('<?= $receiptPath ?>')" 
                                            class="flex-1 bg-blue-50 text-blue-700 px-3 py-2 rounded text-sm hover:bg-blue-100 text-center">
                                        İndir
                                    </button>
                                    <button onclick="previewDocument('<?= $receiptPath ?>')" 
                                            class="flex-1 bg-green-50 text-green-700 px-3 py-2 rounded text-sm hover:bg-green-100 text-center">
                                        Önizle
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php 
                            endif;
                        endforeach; 
                        ?>
                    </div>
                </div>

                <!-- Paket Dökümanları Tab -->
                <div id="package-content" class="tab-content hidden">
                    <!-- Mevcut paket dökümanları içeriği... -->
                    <?php
                    // Paketlere göre grupla
                    $grouped_package_docs = [];
                    foreach ($package_documents as $doc) {
                        if ($doc['is_uploaded']) {
                            $grouped_package_docs[$doc['package_name']][] = $doc;
                        }
                    }
                    ?>
                    <?php if (!empty($grouped_package_docs)): ?>
                    <?php foreach ($grouped_package_docs as $package_name => $docs): ?>
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
                        <div class="bg-gray-50 px-6 py-4 border-b">
                            <h3 class="text-lg font-semibold text-gray-900"><?= $package_name ?></h3>
                        </div>
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                <?php foreach ($docs as $doc): ?>
                                <div class="border rounded-lg p-4">
                                    <div class="flex items-start justify-between">
                                        <div class="flex items-start">
                                            <svg class="w-8 h-8 text-blue-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                            </svg>
                                            <div>
                                                <h4 class="font-medium text-gray-900"><?= $doc['document_name'] ?></h4>
                                                <p class="text-sm text-gray-500"><?= date('d.m.Y', strtotime($doc['uploaded_at'])) ?></p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-4 flex space-x-2">
                                        <button onclick="downloadDocument('<?= $doc['file_path'] ?>')" 
                                                class="flex-1 bg-blue-50 text-blue-700 px-3 py-1 rounded text-sm hover:bg-blue-100">
                                            İndir
                                        </button>
                                        <button onclick="previewDocument('<?= $doc['file_path'] ?>')" 
                                                class="flex-1 bg-green-50 text-green-700 px-3 py-1 rounded text-sm hover:bg-green-100">
                                            Önizle
                                        </button>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <div class="bg-white rounded-xl shadow-sm p-8 text-center">
                        <p class="text-gray-500">Henüz paket dökümanı yüklenmemiş.</p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Genel Dökümanlar Tab -->
                <div id="general-content" class="tab-content hidden">
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 p-6">
                            <?php if (empty($user_documents)): ?>
                                <div class="col-span-full">
                                    <div class="text-center p-10 border border-dashed rounded-xl">
                                        <p class="text-gray-500">Henüz genel döküman yüklenmemiş.</p>
                                        <button onclick="openUploadModal()" class="mt-3 px-4 py-2 bg-blue-600 text-white rounded-lg">Döküman Yükle</button>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php foreach ($user_documents as $doc): ?>
                            <div class="border rounded-lg p-4 doc-card <?= ($doc['status'] ?? 'pending') === 'rejected' ? 'bg-red-50 border-red-300 border-l-4' : '' ?>" data-name="<?= htmlspecialchars(strtolower($doc['document_name'])) ?>" data-date="<?= strtotime($doc['uploaded_at']) ?>">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-start">
                                        <svg class="w-8 h-8 text-gray-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                        <div>
                                            <h4 class="font-medium text-gray-900"><?= $doc['document_name'] ?></h4>
                                            <p class="text-sm text-gray-500"><?= $doc['document_type'] ?></p>
                                            <?php
                                            $docStatus = $doc['status'] ?? 'pending';
                                            $statusBadges = [
                                                'approved' => '<span class="inline-block mt-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-green-100 text-green-800">Onaylandı</span>',
                                                'rejected' => '<span class="inline-block mt-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800">Reddedildi</span>',
                                                'pending' => '<span class="inline-block mt-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">İncelemede</span>'
                                            ];
                                            echo $statusBadges[$docStatus] ?? $statusBadges['pending'];
                                            ?>
                                            <p class="text-xs text-gray-400 doc-date mt-1"><?= date('d.m.Y H:i', strtotime($doc['uploaded_at'])) ?></p>
                                            <?php if ($docStatus === 'rejected' && !empty($doc['notes'])): ?>
                                            <div class="mt-2 p-2 bg-red-100 rounded text-xs text-red-800">
                                                <strong>Ret Nedeni:</strong> <?= htmlspecialchars($doc['notes']) ?>
                                            </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4 flex space-x-2">
                                    <button onclick="downloadDocument('<?= $doc['file_path'] ?>')" 
                                            class="flex-1 bg-blue-50 text-blue-700 px-3 py-1 rounded text-sm hover:bg-blue-100">
                                        İndir
                                    </button>
                                    <button onclick="previewDocument('<?= $doc['file_path'] ?>')" 
                                            class="flex-1 bg-green-50 text-green-700 px-3 py-1 rounded text-sm hover:bg-green-100">
                                        Önizle
                                    </button>
                                    <?php if ($docStatus === 'rejected'): ?>
                                    <button onclick="openUploadModal()" 
                                            class="flex-1 bg-red-50 text-red-700 px-3 py-1 rounded text-sm hover:bg-red-100 font-medium">
                                        Yeniden Yükle
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Yönetici Belgeleri Tab -->
                <div id="admin-content" class="tab-content hidden">
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <div class="p-6">
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                            <?php foreach ($admin_uploaded_documents as $doc): ?>
                            <div class="border rounded-lg p-4 doc-card bg-blue-50 border-blue-200" data-name="<?= htmlspecialchars(strtolower($doc['document_name'])) ?>" data-date="<?= strtotime($doc['uploaded_at']) ?>">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-start">
                                        <svg class="w-8 h-8 text-blue-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                        <div>
                                            <h4 class="font-medium text-gray-900"><?= htmlspecialchars($doc['document_name']) ?></h4>
                                            <p class="text-sm text-gray-500"><?= htmlspecialchars($doc['document_type']) ?></p>
                                            <span class="inline-block mt-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">Yönetici Yüklemesi</span>
                                            <p class="text-xs text-gray-400 doc-date mt-1"><?= date('d.m.Y H:i', strtotime($doc['uploaded_at'])) ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4 flex space-x-2">
                                    <button onclick="downloadDocument('<?= $doc['file_path'] ?>')" 
                                            class="flex-1 bg-blue-50 text-blue-700 px-3 py-1 rounded text-sm hover:bg-blue-100">
                                        İndir
                                    </button>
                                    <button onclick="previewDocument('<?= $doc['file_path'] ?>')" 
                                            class="flex-1 bg-green-50 text-green-700 px-3 py-1 rounded text-sm hover:bg-green-100">
                                        Önizle
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Paket Dökümanları Tab -->
                <div id="admin-content" class="tab-content hidden">
                    <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 p-6">
                            <?php if (empty($admin_uploaded_documents)): ?>
                                <div class="col-span-full">
                                    <div class="text-center p-10 border border-dashed rounded-xl">
                                        <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                        <p class="text-gray-500">Yönetici tarafından henüz belge yüklenmemiş.</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php foreach ($admin_uploaded_documents as $doc): ?>
                            <div class="border rounded-lg p-4 doc-card" data-name="<?= htmlspecialchars(strtolower($doc['document_name'])) ?>" data-date="<?= strtotime($doc['uploaded_at']) ?>">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-start">
                                        <svg class="w-8 h-8 text-purple-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                        <div>
                                            <h4 class="font-medium text-gray-900"><?= $doc['document_name'] ?></h4>
                                            <p class="text-sm text-gray-500"><?= ucfirst($doc['document_type']) ?></p>
                                            <p class="text-xs text-gray-400 doc-date"><?= date('d.m.Y H:i', strtotime($doc['uploaded_at'])) ?></p>
                                            <?php if (!empty($doc['notes'])): ?>
                                            <p class="text-xs text-blue-600 mt-1"><?= htmlspecialchars($doc['notes']) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="mt-4 flex space-x-2">
                                    <button onclick="downloadDocument('../dashboard/<?= $doc['file_path'] ?>')" 
                                            class="flex-1 bg-blue-50 text-blue-700 px-3 py-1 rounded text-sm hover:bg-blue-100">
                                        İndir
                                    </button>
                                    <button onclick="previewDocument('../dashboard/<?= $doc['file_path'] ?>')" 
                                            class="flex-1 bg-green-50 text-green-700 px-3 py-1 rounded text-sm hover:bg-green-100">
                                        Önizle
                                    </button>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <div id="uploadModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-gray-900 bg-opacity-75" onclick="closeUploadModal()"></div>
            
            <div class="inline-block overflow-hidden text-left align-bottom transition-all transform bg-white rounded-2xl shadow-xl sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <form id="uploadForm" onsubmit="handleUpload(event)">
                    <div class="bg-white">
                        <div class="bg-gradient-to-r from-[#56c0c1] to-[#1278b7] px-6 py-4">
                            <div class="flex items-center justify-between">
                                <h3 class="text-xl font-bold text-white">Döküman Yükle</h3>
                                <button type="button" onclick="closeUploadModal()" class="text-white hover:text-gray-200">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="px-6 py-4">
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Döküman Adı</label>
                                <input type="text" name="document_name" required 
                                       class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Döküman Türü</label>
                                <select name="document_type" required 
                                        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                    <option value="">Seçiniz</option>
                                    <option value="kimlik_pasaport">Kimlik / Pasaport</option>
                                    <option value="ikametgah">İkametgah</option>
                                    <option value="diger">Diğer (Other)</option>
                                </select>
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Açıklama (Opsiyonel)</label>
                                <textarea name="description" rows="2" 
                                          class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"></textarea>
                            </div>

                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">Dosya</label>
                                <input type="file" name="document_file" id="documentFile" required accept=".pdf,.jpg,.jpeg,.png" 
                                       class="hidden">
                                <div id="dropZone" 
                                     class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center cursor-pointer hover:border-gray-400">
                                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                                    </svg>
                                    <p class="mt-2 text-sm text-gray-600">Dosya seçmek için tıklayın veya sürükleyin</p>
                                    <p class="text-xs text-gray-500">PDF, JPG, PNG - Maks 10MB</p>
                                </div>
                                <div id="filePreview" class="mt-4 hidden">
                                    <!-- Dosya önizlemesi -->
                                </div>
                            </div>
                        </div>

                        <div class="px-6 py-4 bg-gray-50">
                            <div class="flex justify-end space-x-3">
                                <button type="button" onclick="closeUploadModal()" 
                                        class="px-4 py-2 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                                    İptal
                                </button>
                                <button type="submit" 
                                        class="px-6 py-2 bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white rounded-lg hover:shadow-lg">
                                    Yükle
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Toast Bildirim -->
    <div id="toast" class="fixed bottom-4 right-4 transform translate-x-full transition-transform duration-300 ease-in-out z-50">
        <div class="bg-white rounded-lg shadow-lg p-4 flex items-center space-x-3 min-w-[320px]">
            <div id="toastIcon"></div>
            <div>
                <p id="toastTitle" class="font-medium text-gray-900"></p>
                <p id="toastMessage" class="text-sm text-gray-500"></p>
            </div>
        </div>
    </div>

    <script src="assets/js/toast.js"></script>
    <script>
    // Tab değiştirme
    document.querySelectorAll('.tab-button').forEach(button => {
        button.addEventListener('click', function() {
            const tabId = this.id.replace('tab-', '');
            switchTab(tabId);
            localStorage.setItem('activeDocTab', tabId);
        });
    });

    function switchTab(tabId) {
        document.querySelectorAll('.tab-button').forEach(btn => {
            btn.classList.remove('bg-blue-600', 'text-white');
            btn.classList.add('bg-white', 'text-gray-700');
        });
        
        const activeBtn = document.getElementById(`tab-${tabId}`);
        activeBtn.classList.add('bg-blue-600', 'text-white');
        activeBtn.classList.remove('bg-white', 'text-gray-700');
        
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.add('hidden');
        });
        document.getElementById(`${tabId}-content`).classList.remove('hidden');
    }

    const savedTab = localStorage.getItem('activeDocTab') || 'all';
    switchTab(savedTab);

    // Yükleme modalı
    function openUploadModal() {
        document.getElementById('uploadModal').classList.remove('hidden');
    }

    function closeUploadModal() {
    document.getElementById('uploadModal').classList.add('hidden');
    document.getElementById('uploadForm').reset();
    document.getElementById('filePreview').classList.add('hidden');
    window.requestedDocumentId = null; // ID'yi temizle
}

    // Dosya seçme ve önizleme
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('documentFile');

    dropZone.addEventListener('click', () => fileInput.click());

    dropZone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropZone.classList.add('border-blue-500', 'bg-blue-50');
    });

    dropZone.addEventListener('dragleave', () => {
        dropZone.classList.remove('border-blue-500', 'bg-blue-50');
    });

    dropZone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropZone.classList.remove('border-blue-500', 'bg-blue-50');
        
        const files = e.dataTransfer.files;
        if (files.length > 0) {
            fileInput.files = files;
            handleFileSelect(files[0]);
        }
    });

    fileInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            handleFileSelect(e.target.files[0]);
        }
    });

    function handleFileSelect(file) {
        if (file.size > 10 * 1024 * 1024) {
            showToast('Uyarı', 'Dosya boyutu 10MB\'dan büyük olamaz!', 'warning');
            return;
        }

        const preview = document.getElementById('filePreview');
        preview.innerHTML = `
            <div class="flex items-center space-x-3 p-3 bg-gray-50 rounded-lg">
                <svg class="w-10 h-10 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <div class="flex-1">
                    <p class="font-medium">${file.name}</p>
                    <p class="text-sm text-gray-500">${(file.size / 1024).toFixed(2)} KB</p>
                </div>
            </div>
        `;preview.classList.remove('hidden');
   }

   // Form gönderme
   function handleUpload(event) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    // aktif şirketi gönder
    <?php if (!empty($activeCompanyId)): ?>
    formData.append('company_id', '<?= (int)$activeCompanyId ?>');
    <?php endif; ?>
    
    // Eğer requested document için yükleme yapılıyorsa ID'yi ekle
    if (window.requestedDocumentId) {
        formData.append('requested_document_id', window.requestedDocumentId);
    }
    
    fetch('ajax/upload_document.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Başarılı', 'Döküman başarıyla yüklendi', 'success');
            closeUploadModal();
            window.requestedDocumentId = null; // ID'yi temizle
            setTimeout(() => window.location.reload(), 1000);
        } else {
            showToast('Hata', data.message || 'Yükleme sırasında hata oluştu', 'error');
        }
    })
    .catch(error => {
        showToast('Hata', 'Bir hata oluştu: ' + error.message, 'error');
    });
}
   // İstenen döküman yükleme
   function uploadRequestedDocument(requestedDocId) {
       // Bu ID'yi sakla ve modal açıldığında kullan
       window.requestedDocumentId = requestedDocId;
       openUploadModal();
   }

   // Döküman indirme
   function downloadDocument(filePath) {
       window.open('ajax/download_document.php?file=' + encodeURIComponent(filePath), '_blank');
   }

   // Döküman önizleme
   function previewDocument(filePath) {
       window.open('ajax/preview_document.php?file=' + encodeURIComponent(filePath), '_blank');
   }
   
    // Search + Sort
    const searchInput = document.getElementById('docSearch');
    const sortSelect = document.getElementById('docSort');

    function applyFilters() {
        const term = (searchInput?.value || '').toLowerCase().trim();
        const sort = sortSelect?.value || 'date_desc';

        // Current tab: handle table rows and cards
        const visibleTable = document.querySelector('#all-content:not(.hidden) tbody');
        const visibleCards = document.querySelectorAll('.tab-content:not(.hidden) .doc-card');

        if (visibleTable) {
            const rows = Array.from(visibleTable.querySelectorAll('.doc-row'));
            rows.forEach(r => {
                const name = r.getAttribute('data-name') || '';
                r.style.display = name.includes(term) ? '' : 'none';
            });
            // Sorting
            const sorted = rows.sort((a, b) => {
                if (sort === 'date_desc' || sort === 'date_asc') {
                    const da = parseInt(a.getAttribute('data-date'), 10);
                    const db = parseInt(b.getAttribute('data-date'), 10);
                    return sort === 'date_desc' ? (db - da) : (da - db);
                } else {
                    const na = (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
                    return sort === 'name_asc' ? na : -na;
                }
            });
            sorted.forEach(tr => visibleTable.appendChild(tr));
        }

        if (visibleCards && visibleCards.length) {
            const container = visibleCards[0].parentElement;
            const cards = Array.from(visibleCards);
            cards.forEach(c => {
                const name = c.getAttribute('data-name') || '';
                c.style.display = name.includes(term) ? '' : 'none';
            });
            const sortedCards = cards.sort((a, b) => {
                if (sort === 'date_desc' || sort === 'date_asc') {
                    const da = parseInt(a.getAttribute('data-date'), 10);
                    const db = parseInt(b.getAttribute('data-date'), 10);
                    return sort === 'date_desc' ? (db - da) : (da - db);
                } else {
                    const na = (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
                    return sort === 'name_asc' ? na : -na;
                }
            });
            sortedCards.forEach(card => container.appendChild(card));
        }
    }

    searchInput?.addEventListener('input', applyFilters);
    sortSelect?.addEventListener('change', applyFilters);
   </script>
<!-- Reddedilen Belge Modal -->
<?php if ($has_unacknowledged && !empty($unacknowledged_rejections[0])): 
$firstRejection = $unacknowledged_rejections[0];
?>
<div id="rejectionModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center">
    <div class="bg-white rounded-lg w-full max-w-md mx-4">
        <div class="p-6">
            <div class="flex items-center mb-4">
                <div class="w-12 h-12 bg-red-100 rounded-full flex items-center justify-center mr-4">
                    <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-gray-900">Belge Reddedildi</h3>
                    <span class="inline-block mt-1 px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800">Reddedildi</span>
                </div>
            </div>
            <div class="mb-4">
                <p class="font-medium text-gray-900 mb-2"><?= htmlspecialchars($firstRejection['document_name']) ?></p>
                <?php if (!empty($firstRejection['notes'])): ?>
                <div class="bg-gray-50 rounded p-3">
                    <p class="text-sm text-gray-700"><?= htmlspecialchars($firstRejection['notes']) ?></p>
                </div>
                <?php endif; ?>
            </div>
            <div class="flex space-x-3">
                <button onclick="acknowledgeDocument(<?= $firstRejection['id'] ?>, true)" class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 font-medium">
                    Anladım
                </button>
                <button onclick="closeRejectionModal()" class="flex-1 px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-medium">
                    Kapat
                </button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<script>
function acknowledgeDocument(docId, closeModal = false) {
    fetch('acknowledge_document.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'document_id=' + docId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            if (closeModal) {
                closeRejectionModal();
            }
            location.reload();
        }
    });
}

function closeRejectionModal() {
    document.getElementById('rejectionModal')?.remove();
}
</script>

</body>
</html>
