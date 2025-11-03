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

// Genel dökümanları çek
if (!empty($activeCompanyId)) {
    $stmt = $pdo->prepare("
        SELECT * FROM user_documents 
        WHERE user_id = ? AND company_id = ?
        ORDER BY uploaded_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $activeCompanyId]);
} else {
    $stmt = $pdo->prepare("
        SELECT * FROM user_documents 
        WHERE user_id = ?
        ORDER BY uploaded_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
}
$user_documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Yüklenmiş istenen dökümanları çek (Bekleyen Belgeler'den yüklenenler)
if (!empty($activeCompanyId)) {
    $stmt = $pdo->prepare("
        SELECT *, requested_at as uploaded_at FROM requested_documents 
        WHERE user_id = ? AND related_type = 'company' AND related_id = ? AND is_uploaded = 1
        ORDER BY requested_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $activeCompanyId]);
    $uploaded_requested_documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $uploaded_requested_documents = [];
}

// Ödeme dekontlarını çek (aktif şirkete göre filtrele)
if (!empty($activeCompanyId) && !empty($activeCompanyType)) {
    $stmt = $pdo->prepare("
        SELECT t.*, p.name as package_name, t.created_at as uploaded_at
        FROM transactions t
        JOIN packages p ON t.package_id = p.id
        WHERE t.user_id = ? 
              AND t.company_id = ? 
              AND t.company_type = ?
              AND t.payment_details IS NOT NULL AND t.payment_details != ''
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id'], $activeCompanyId, $activeCompanyType]);
    $payment_receipts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $payment_receipts = [];
}

$pageTitle = "Dökümanlarım";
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
                <?php 
                // Quick counts for UI
                $count_package = 0; foreach ($package_documents as $d) { if (!empty($d['is_uploaded'])) { $count_package++; } }
                $count_general = count($user_documents);
                $count_receipts = 0; foreach ($payment_receipts as $r) { $pd = json_decode($r['payment_details'], true) ?: []; if (!empty($pd['receipt_path']) || !empty($pd['receipt']) || !empty($pd['receipt_url'])) { $count_receipts++; } }
                $count_requested = count($requested_documents);
                $count_all_uploaded = $count_package + $count_general + $count_receipts;
                ?>
                <!-- Overview Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center justify-between">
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
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center justify-between">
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
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center justify-between">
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
                    <div class="bg-white rounded-xl p-4 shadow-sm flex items-center justify-between">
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
                <div class="border-b border-gray-200 mb-4">
                    <nav class="-mb-px flex flex-wrap gap-4">
                        <button id="tab-all" class="tab-button active text-gray-900 border-b-2 border-blue-600 pb-2 px-2 text-sm font-medium flex items-center">
                            <svg class="w-4 h-4 mr-2 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6M5 5h14v14H5z"/></svg>
                            Tüm Dökümanlar
                        </button>
                        <button id="tab-package" class="tab-button text-gray-500 border-b-2 border-transparent pb-2 px-2 text-sm font-medium hover:text-gray-700 flex items-center">
                            <svg class="w-4 h-4 mr-2 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8 6l-8 4m0-10L4 7m8 4v10"/></svg>
                            Paket Dökümanları
                            <span class="ml-2 text-xs bg-purple-100 text-purple-700 rounded-full px-2 py-0.5"><?= $count_package ?></span>
                        </button>
                        <button id="tab-receipt" class="tab-button text-gray-500 border-b-2 border-transparent pb-2 px-2 text-sm font-medium hover:text-gray-700 flex items-center">
                            <svg class="w-4 h-4 mr-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M5 5h14v14H5z"/></svg>
                            Ödeme Dekontları
                            <span class="ml-2 text-xs bg-green-100 text-green-700 rounded-full px-2 py-0.5"><?= $count_receipts ?></span>
                        </button>
                        <button id="tab-general" class="tab-button text-gray-500 border-b-2 border-transparent pb-2 px-2 text-sm font-medium hover:text-gray-700 flex items-center">
                            <svg class="w-4 h-4 mr-2 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6M5 5h14v14H5z"/></svg>
                            Genel Dökümanlar
                            <span class="ml-2 text-xs bg-gray-100 text-gray-700 rounded-full px-2 py-0.5"><?= $count_general ?></span>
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
                                    $all_documents[] = $doc;
                                }
                                
                                // Yüklenmiş istenen dökümanları ekle
                                foreach ($uploaded_requested_documents as $doc) {
                                    $doc['category'] = 'İstenen Belge';
                                    $doc['category_type'] = 'requested';
                                    $all_documents[] = $doc;
                                }
                                
                                // Ödeme dekontlarını ekle
                                foreach ($payment_receipts as $receipt) {
                                    $payment_details = json_decode($receipt['payment_details'], true) ?: [];
                                    $receiptPath = $payment_details['receipt_path'] 
                                        ?? $payment_details['receipt'] 
                                        ?? $payment_details['receipt_url'] 
                                        ?? null;
                                    if (!empty($receiptPath)) {
                                        $doc = [
                                            'document_name' => 'Ödeme Dekontu - ' . $receipt['package_name'],
                                            'document_type' => 'Dekont',
                                            'category' => 'Ödeme',
                                            'category_type' => 'payment',
                                            'file_path' => $receiptPath,
                        'uploaded_at' => $receipt['uploaded_at']
                                        ];
                                        $all_documents[] = $doc;
                                    }
                                }
                                
                                // Tarihe göre sırala
                                usort($all_documents, function($a, $b) {
                                    return strtotime($b['uploaded_at']) - strtotime($a['uploaded_at']);
                                });
                                
                                foreach ($all_documents as $doc): 
                                ?>
                                <tr class="doc-row" data-name="<?= htmlspecialchars(strtolower($doc['document_name'])) ?>" data-date="<?= strtotime($doc['uploaded_at']) ?>">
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
                                            'payment' => 'bg-green-100 text-green-800'
                                        ];
                                        ?>
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $category_classes[$doc['category_type']] ?? 'bg-gray-100 text-gray-800' ?>">
                                            <?= $doc['category'] ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 doc-date">
                                        <?= date('d.m.Y H:i', strtotime($doc['uploaded_at'])) ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button onclick="downloadDocument('<?= $doc['file_path'] ?>')" class="text-blue-600 hover:text-blue-900 mr-3">
                                            İndir
                                        </button>
                                        <button onclick="previewDocument('<?= $doc['file_path'] ?>')" class="text-green-600 hover:text-green-900">
                                            Önizle
                                        </button>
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
                            <div class="border rounded-lg p-4 doc-card" data-name="<?= htmlspecialchars(strtolower($doc['document_name'])) ?>" data-date="<?= strtotime($doc['uploaded_at']) ?>">
                                <div class="flex items-start justify-between">
                                    <div class="flex items-start">
                                        <svg class="w-8 h-8 text-gray-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                        </svg>
                                        <div>
                                            <h4 class="font-medium text-gray-900"><?= $doc['document_name'] ?></h4>
                                            <p class="text-sm text-gray-500"><?= $doc['document_type'] ?></p>
                                            <p class="text-xs text-gray-400 doc-date"><?= date('d.m.Y H:i', strtotime($doc['uploaded_at'])) ?></p>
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
            // Aktif tab'ı güncelle
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active', 'text-gray-900', 'border-blue-600');
                btn.classList.add('text-gray-500', 'border-transparent');
            });
            
            this.classList.add('active', 'text-gray-900', 'border-blue-600');
            this.classList.remove('text-gray-500', 'border-transparent');
            
            // İçeriği güncelle
            const tabId = this.id.replace('tab-', '');
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.add('hidden');
            });
            document.getElementById(`${tabId}-content`).classList.remove('hidden');
        });
    });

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
</body>
</html>