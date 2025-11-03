<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'includes/db_config.php';

$activeCompanyId = $_SESSION['active_company_id'] ?? null;
$activeCompanyType = $_SESSION['active_company_type'] ?? null;

// Kullanıcının satın aldığı paketleri çek
$stmt = $pdo->prepare("
    SELECT pp.*, p.name as package_name, p.description as package_description, 
           t.status as payment_status, t.amount, t.currency, t.created_at as payment_date,
           t.id as transaction_id,
           (SELECT COUNT(*) FROM package_documents pd WHERE pd.purchased_package_id = pp.id AND pd.is_required = 1 AND pd.is_uploaded = 0) as pending_documents,
           (SELECT COUNT(*) FROM package_process_logs ppl WHERE ppl.purchased_package_id = pp.id) as total_actions
    FROM purchased_packages pp
    JOIN packages p ON pp.package_id = p.id
    JOIN transactions t ON pp.transaction_id = t.id
    WHERE pp.user_id = ?
    ORDER BY pp.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$purchased_packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Paketleri transaction_id'ye göre grupla
$grouped_packages = [];
foreach ($purchased_packages as $package) {
    $transaction_id = $package['transaction_id'];
    if (!isset($grouped_packages[$transaction_id])) {
        $grouped_packages[$transaction_id] = [
            'transaction_info' => [
                'transaction_id' => $transaction_id,
                'payment_date' => $package['payment_date'],
                'total_amount' => 0,
                'currency' => $package['currency'],
                'status' => $package['status'],
                'payment_status' => $package['payment_status']
            ],
            'packages' => [],
            'total_pending_documents' => 0,
            'total_actions' => 0
        ];
    }
    
    $grouped_packages[$transaction_id]['packages'][] = $package;
    $grouped_packages[$transaction_id]['total_pending_documents'] += $package['pending_documents'];
    $grouped_packages[$transaction_id]['total_actions'] += $package['total_actions'];
    $grouped_packages[$transaction_id]['transaction_info']['total_amount'] = $package['amount'];
}

// Company application'ları da al (aktif şirkete göre filtrele)
$stmt = $pdo->prepare("
    SELECT ca.*, t.id as transaction_id, t.created_at as payment_date, 
           t.status as payment_status, ca.final_amount as amount, t.currency,
           (SELECT COUNT(*) FROM requested_documents rd WHERE rd.user_id = ? AND rd.related_type = 'company_application' AND rd.related_id = ca.id AND rd.is_uploaded = 0) as pending_documents
    FROM company_applications ca
    LEFT JOIN transactions t ON ca.transaction_id = t.id
    WHERE ca.user_id = ?
    " . ($activeCompanyId && $activeCompanyType === 'application' ? " AND ca.id = ?" : "") . "
    ORDER BY ca.created_at DESC
");
if ($activeCompanyId && $activeCompanyType === 'application') {
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $activeCompanyId]);
} else {
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
}
$company_applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Aktif şirket seçiliyse, sadece o şirkete ait transaction'ları filtrele
if ($activeCompanyId && $activeCompanyType === 'application') {
    $active_transaction_ids = array_column($company_applications, 'transaction_id');
    $purchased_packages = array_filter($purchased_packages, function($pkg) use ($active_transaction_ids) {
        return in_array($pkg['transaction_id'], $active_transaction_ids);
    });
}

// Company application'ları da gruba ekle
foreach ($company_applications as $app) {
    if ($app['transaction_id']) {
        $transaction_id = $app['transaction_id'];
        if (!isset($grouped_packages[$transaction_id])) {
            $grouped_packages[$transaction_id] = [
                'transaction_info' => [
                    'transaction_id' => $transaction_id,
                    'payment_date' => $app['payment_date'],
                    'total_amount' => $app['amount'],
                    'currency' => $app['currency'],
                    'status' => $app['status'],
                    'payment_status' => $app['payment_status']
                ],
                'packages' => [],
                'total_pending_documents' => $app['pending_documents'],
                'total_actions' => 0,
                'company_application' => $app
            ];
        } else {
            $grouped_packages[$transaction_id]['company_application'] = $app;
            $grouped_packages[$transaction_id]['total_pending_documents'] += $app['pending_documents'];
        }
    }
}

// Tarihe göre sırala
usort($grouped_packages, function($a, $b) {
    return strtotime($b['transaction_info']['payment_date']) - strtotime($a['transaction_info']['payment_date']);
});
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Siparişlerim</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/left-menu.php'; ?>
        
        <main class="flex-1 overflow-auto">
            <header class="bg-white border-b border-gray-100 sticky top-0 z-10">
                <div class="flex items-center justify-between px-4 lg:px-8 py-4">
                    <div class="flex items-center">
                        <button class="lg:hidden p-2 rounded-lg hover:bg-gray-100 mr-3" onclick="toggleMobileMenu()">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </button>
                        <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">
                            Siparişlerim
                        </h1>
                    </div>
                    <div class="flex items-center space-x-4">
                        <button class="p-2 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-50">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                        </button>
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
            
            <div class="p-4 lg:p-8">
                <?php if (empty($grouped_packages)): ?>
                <!-- Sipariş yoksa gösterilecek bölüm -->
                <div class="flex items-center justify-center min-h-[calc(100vh-200px)]">
                    <div class="text-center max-w-2xl px-4">
                        <div class="mb-8">
                            <div class="w-32 h-32 bg-gradient-to-br from-blue-100 to-indigo-100 rounded-full mx-auto flex items-center justify-center mb-6">
                                <svg class="w-16 h-16 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                </svg>
                            </div>
                            <h2 class="text-3xl font-bold text-gray-900 mb-4">Henüz Siparişiniz Yok</h2>
                            <p class="text-lg text-gray-600 mb-8">
                                Şirket kurulum sürecinizi başlatmak için hemen bir paket satın alın. 
                                Amerika'da şirket kurmanın en kolay yolu!
                            </p>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">
                            <a href="packages.php" class="inline-flex items-center px-8 py-4 bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white rounded-xl font-semibold shadow-lg hover:shadow-xl transform hover:scale-[1.02] transition">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17M7 13v8m10-8v8m-5-8v8"></path>
                                </svg>
                                Paketleri İncele
                            </a>
                            <a href="create-company.php" class="inline-flex items-center px-6 py-4 border-2 border-gray-300 text-gray-700 rounded-xl font-semibold hover:bg-gray-50 transition">
                                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                </svg>
                                Şirket Kur
                            </a>
                        </div>
                    </div>
                </div>
                
                <?php else: ?>
                <!-- Siparişler varsa gösterilecek bölüm -->
                
                <!-- Özet İstatistikler -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
                    <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl p-6 text-white">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17M7 13v8m10-8v8m-5-8v8"></path>
                                </svg>
                            </div>
                            <span class="text-2xl font-bold"><?= count($grouped_packages) ?></span>
                        </div>
                        <h3 class="font-semibold">Toplam Sipariş</h3>
                    </div>
                    
                    <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-2xl p-6 text-white">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <span class="text-2xl font-bold">
                                <?= count(array_filter($grouped_packages, function($g) { 
                                    return $g['transaction_info']['status'] == 'completed' || $g['transaction_info']['payment_status'] == 'completed'; 
                                })) ?>
                            </span>
                        </div>
                        <h3 class="font-semibold">Tamamlanan</h3>
                    </div>
                    
                    <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-2xl p-6 text-white">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <span class="text-2xl font-bold">
                                <?= count(array_filter($grouped_packages, function($g) { 
                                    return in_array($g['transaction_info']['status'], ['in_progress', 'waiting_documents', 'pending_payment']) || 
                                           in_array($g['transaction_info']['payment_status'], ['pending', 'processing']); 
                                })) ?>
                            </span>
                        </div>
                        <h3 class="font-semibold">Devam Eden</h3>
                    </div>
                </div>
                
                <!-- Sipariş Listesi -->
                <div class="space-y-6">
                    <?php foreach ($grouped_packages as $group): 
                        $transaction_info = $group['transaction_info'];
                        $packages = $group['packages'];
                        $company_app = $group['company_application'] ?? null;
                        
                        // Sipariş tipi belirle
                        $order_type = $company_app ? 'Şirket Kurulum' : 'Paket Satın Alım';
                        
                        // Durum bilgisi
                        $status = $transaction_info['status'];
                        $payment_status = $transaction_info['payment_status'];
                        
                        // Öncelikli durumu belirle
                        $display_status = $payment_status == 'pending' ? 'pending_payment' : $status;
                        
                        $status_classes = [
                            'pending_payment' => 'bg-yellow-100 text-yellow-800 border-yellow-200',
                            'in_progress' => 'bg-blue-100 text-blue-800 border-blue-200',
                            'waiting_documents' => 'bg-orange-100 text-orange-800 border-orange-200',
                            'completed' => 'bg-green-100 text-green-800 border-green-200',
                            'cancelled' => 'bg-red-100 text-red-800 border-red-200'
                        ];
                        $status_texts = [
                            'pending_payment' => 'Ödeme Bekleniyor',
                            'in_progress' => 'İşlemde',
                            'waiting_documents' => 'Evrak Bekleniyor',
                            'completed' => 'Tamamlandı',
                            'cancelled' => 'İptal'
                        ];
                        $status_icons = [
                            'pending_payment' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>',
                            'in_progress' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>',
                            'waiting_documents' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>',
                            'completed' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>',
                            'cancelled' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>'
                        ];
                    ?>
                    <div class="bg-white rounded-2xl shadow-sm overflow-hidden hover:shadow-md transition-shadow border border-gray-100">
                        <div class="p-6">
                            <div class="flex items-start justify-between mb-4">
                                <div class="flex-1">
                                    <?php if ($company_app): ?>
                                    <div class="flex items-center mb-2">
                                        <span class="px-3 py-1 bg-blue-100 text-blue-700 text-xs font-semibold rounded-full">Şirket Kurulum</span>
                                    </div>
                                    <h3 class="text-lg font-bold text-gray-900 mb-1"><?= $company_app['company_name_1'] ?></h3>
                                    <p class="text-sm text-gray-600"><?= $company_app['company_type'] ?> • <?= $company_app['state_code'] ?></p>
                                    <?php else: ?>
                                    <div class="flex items-center mb-2">
                                        <span class="px-3 py-1 bg-purple-100 text-purple-700 text-xs font-semibold rounded-full">Ek Hizmet</span>
                                    </div>
                                    <h3 class="text-lg font-bold text-gray-900"><?= count($packages) ?> Paket</h3>
                                    <?php endif; ?>
                                    <p class="text-xs text-gray-500 mt-2">Sipariş: TRN<?= date('Y', strtotime($transaction_info['payment_date'])) ?><?= str_pad($transaction_info['transaction_id'], 6, '0', STR_PAD_LEFT) ?> • <?= date('d.m.Y', strtotime($transaction_info['payment_date'])) ?></p>
                                </div>
                                <div class="text-right">
                                    <span class="px-3 py-1 text-xs font-semibold rounded-full <?= $status_classes[$display_status] ?>">
                                        <?= $status_texts[$display_status] ?>
                                    </span>
                                    <p class="text-2xl font-bold text-gray-900 mt-2"><?= $transaction_info['currency'] ?> <?= number_format($transaction_info['total_amount'], 2) ?></p>
                                </div>
                            </div>
                            
                            <?php if (!empty($packages)): ?>
                            <div class="bg-gray-50 rounded-lg p-3 mb-4">
                                <p class="text-xs text-gray-500 mb-2">Dahil Olan Hizmetler:</p>
                                <div class="flex flex-wrap gap-2">
                                    <?php foreach ($packages as $package): ?>
                                    <span class="text-xs bg-white px-2 py-1 rounded border border-gray-200 text-gray-700"><?= $package['package_name'] ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="flex items-center justify-between">
                                <div class="flex items-center space-x-4 text-sm text-gray-500">
                                    <?php if ($group['total_pending_documents'] > 0): ?>
                                    <span class="flex items-center text-orange-600">
                                        <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                                        <?= $group['total_pending_documents'] ?> belge
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <div class="flex space-x-2">
                                    <?php if ($company_app): ?>
                                    <a href="application-detail.php?id=<?= $company_app['id'] ?>" class="px-4 py-2 bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white text-sm font-semibold rounded-lg hover:shadow-md transition">Detaylar</a>
                                    <?php endif; ?>
                                    <?php if ($display_status === 'pending_payment'): ?>
                                    <a href="payment.php?transaction_id=<?= $transaction_info['transaction_id'] ?>" class="px-4 py-2 bg-green-600 text-white text-sm font-semibold rounded-lg hover:bg-green-700 transition">Ödeme Yap</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>