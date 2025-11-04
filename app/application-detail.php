<?php
session_start();
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'includes/db_config.php';

$app_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$app_id) {
    header('Location: dashboard.php');
    exit;
}

$stmt = $pdo->prepare("SELECT ca.*, s.state_name, s.setup_fee as state_fee FROM company_applications ca LEFT JOIN states s ON ca.state_code = s.state_code WHERE ca.id = ? AND ca.user_id = ?");
$stmt->execute([$app_id, $_SESSION['user_id']]);
$app = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$app) {
    header('Location: dashboard.php');
    exit;
}

$packages = [];
$selectedPackages = json_decode($app['selected_packages'] ?? '[]', true);
$packageIds = array_column($selectedPackages ?: [], 'id');
if (!empty($packageIds)) {
    $placeholders = str_repeat('?,', count($packageIds) - 1) . '?';
    $stmt = $pdo->prepare("SELECT * FROM packages WHERE id IN ($placeholders)");
    $stmt->execute($packageIds);
    $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$partners = json_decode($app['partners_data'] ?? '[]', true) ?: [];

$has_receipt = false;
if (!empty($app['transaction_id'])) {
    $stmt = $pdo->prepare("SELECT payment_details FROM transactions WHERE id = ?");
    $stmt->execute([$app['transaction_id']]);
    $trans = $stmt->fetch();
    if ($trans && $trans['payment_details']) {
        $pd = json_decode($trans['payment_details'], true);
        $has_receipt = !empty($pd['receipt_path']);
    }
}

$stmt = $pdo->prepare("SELECT al.*, u.first_name as admin_first_name, u.last_name as admin_last_name FROM application_logs al LEFT JOIN users u ON al.admin_id = u.id WHERE al.application_id = ? ORDER BY al.created_at DESC");
$stmt->execute([$app_id]);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("SELECT * FROM requested_documents WHERE user_id = ? AND related_type = 'company_application' AND related_id = ? ORDER BY is_uploaded ASC, requested_at DESC");
$stmt->execute([$_SESSION['user_id'], $app_id]);
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Set active application in session for documents page
$_SESSION['active_application_id'] = $app_id;
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Başvuru Detayı</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        .timeline-line { background: linear-gradient(180deg, #e5e7eb 0%, #e5e7eb 100%); width: 2px; position: absolute; left: 20px; top: 40px; bottom: 0; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/left-menu.php'; ?>
        
        <main class="flex-1 overflow-auto">
            <header class="bg-white border-b border-gray-100 sticky top-0 z-10">
                <div class="flex items-center justify-between px-4 lg:px-8 py-4">
                    <div class="flex items-center">
                        <a href="dashboard.php" class="p-2 rounded-lg hover:bg-gray-100 mr-3">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                        </a>
                        <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">Başvuru No: #<?= str_pad($app['id'], 6, '0', STR_PAD_LEFT) ?></h1>
                    </div>
                </div>
            </header>
            
            <div class="p-4 lg:p-8">
                <div class="bg-gradient-to-br from-[#56c0c1] to-[#1278b7] rounded-2xl shadow-xl p-6 mb-6">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
                        <div class="text-white">
                            <h2 class="text-2xl font-bold mb-2"><?= $app['company_name_1'] ?></h2>
                            <p class="text-white/80"><?= $app['company_type'] ?> - <?= $app['state_name'] ?></p>
                            <p class="text-sm text-white/60 mt-1">Oluşturulma: <?= date('d.m.Y H:i', strtotime($app['created_at'])) ?></p>
                        </div>
                        <div class="flex flex-col items-end gap-2">
                            <?php
                            $status_badges = [
                                'draft' => ['bg' => 'bg-gray-100', 'text' => 'text-gray-800', 'label' => 'Taslak'],
                                'pending_payment' => ['bg' => $has_receipt ? 'bg-blue-100' : 'bg-yellow-100', 'text' => $has_receipt ? 'text-blue-800' : 'text-yellow-800', 'label' => $has_receipt ? 'Onay Bekliyor' : 'Ödeme Bekleniyor'],
                                'paid' => ['bg' => 'bg-green-100', 'text' => 'text-green-800', 'label' => 'Ödeme Alındı'],
                                'processing' => ['bg' => 'bg-blue-100', 'text' => 'text-blue-800', 'label' => 'İşlemde'],
                                'completed' => ['bg' => 'bg-green-100', 'text' => 'text-green-800', 'label' => 'Tamamlandı'],
                                'cancelled' => ['bg' => 'bg-red-100', 'text' => 'text-red-800', 'label' => 'İptal']
                            ];
                            $status = $status_badges[$app['status']] ?? $status_badges['draft'];
                            ?>
                            <span class="px-4 py-2 rounded-full <?= $status['bg'] ?> <?= $status['text'] ?> font-semibold"><?= $status['label'] ?></span>
                            <div class="text-right text-white">
                                <p class="text-sm opacity-80">Toplam Tutar</p>
                                <p class="text-2xl font-bold">$<?= number_format($app['final_amount'], 2) ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm mb-6">
                    <div class="border-b border-gray-200">
                        <nav class="flex -mb-px">
                            <button onclick="switchTab('overview')" id="tab-overview" class="tab-button active px-6 py-3 text-sm font-medium text-blue-600 border-b-2 border-blue-600">Genel Bakış</button>
                            <button onclick="switchTab('documents')" id="tab-documents" class="tab-button px-6 py-3 text-sm font-medium text-gray-500 hover:text-gray-700 border-b-2 border-transparent">Belgeler</button>
                            <button onclick="switchTab('timeline')" id="tab-timeline" class="tab-button px-6 py-3 text-sm font-medium text-gray-500 hover:text-gray-700 border-b-2 border-transparent">Zaman Çizelgesi</button>
                        </nav>
                    </div>
                </div>
                
                <div id="content-overview" class="tab-content">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                        <div class="lg:col-span-2 space-y-6">
                            <div class="bg-white rounded-xl shadow-sm p-6">
                                <h3 class="text-lg font-semibold text-gray-900 mb-4">Şirket Bilgileri</h3>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div><label class="block text-sm font-medium text-gray-500">Şirket Tipi</label><p class="mt-1 text-gray-900"><?= $app['company_type'] ?></p></div>
                                    <div><label class="block text-sm font-medium text-gray-500">Eyalet</label><p class="mt-1 text-gray-900"><?= $app['state_name'] ?></p></div>
                                    <div><label class="block text-sm font-medium text-gray-500">1. Tercih İsim</label><p class="mt-1 text-gray-900"><?= $app['company_name_1'] ?></p></div>
                                    <?php if ($app['company_name_2']): ?><div><label class="block text-sm font-medium text-gray-500">2. Tercih İsim</label><p class="mt-1 text-gray-900"><?= $app['company_name_2'] ?></p></div><?php endif; ?>
                                </div>
                            </div>
                            
                            <?php if (!empty($partners)): ?>
                            <div class="bg-white rounded-xl shadow-sm p-6">
                                <h3 class="text-lg font-semibold text-gray-900 mb-4">Ortaklar</h3>
                                <div class="space-y-4">
                                    <?php foreach ($partners as $partner): ?>
                                    <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                        <div><p class="font-medium text-gray-900"><?= $partner['name'] ?></p><p class="text-sm text-gray-500"><?= $partner['email'] ?></p></div>
                                        <span class="text-sm font-medium text-gray-900">%<?= $partner['share'] ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                            
                            <div class="bg-white rounded-xl shadow-sm p-6">
                                <h3 class="text-lg font-semibold text-gray-900 mb-4">Seçilen Hizmetler</h3>
                                <div class="space-y-3">
                                    <?php foreach ($packages as $package): ?>
                                    <div class="flex items-center justify-between p-3 border rounded-lg">
                                        <div class="flex items-center">
                                            <div class="w-10 h-10 bg-blue-100 rounded-lg flex items-center justify-center mr-3">
                                                <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                                            </div>
                                            <div><p class="font-medium text-gray-900"><?= $package['name'] ?></p><p class="text-sm text-gray-500"><?= $package['description'] ?></p></div>
                                        </div>
                                        <span class="font-semibold text-gray-900">$<?= number_format($package['price'], 2) ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                    <div class="flex items-center justify-between p-3 border rounded-lg">
                                        <div class="flex items-center">
                                            <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
                                                <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                                            </div>
                                            <div><p class="font-medium text-gray-900">Eyalet Harcı</p><p class="text-sm text-gray-500"><?= $app['state_name'] ?> Eyalet Harcı</p></div>
                                        </div>
                                        <span class="font-semibold text-gray-900">$<?= number_format($app['state_fee'], 2) ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="space-y-6">
                            <div class="bg-white rounded-xl shadow-sm p-6">
                                <h3 class="text-lg font-semibold text-gray-900 mb-4">Fiyat Özeti</h3>
                                <div class="space-y-3">
                                    <div class="flex justify-between text-sm"><span class="text-gray-600">Ara Toplam</span><span class="font-medium">$<?= number_format($app['total_amount'], 2) ?></span></div>
                                    <?php if ($app['discount_amount'] > 0): ?><div class="flex justify-between text-sm text-green-600"><span>İndirim (<?= $app['discount_code'] ?>)</span><span class="font-medium">-$<?= number_format($app['discount_amount'], 2) ?></span></div><?php endif; ?>
                                    <div class="border-t pt-3"><div class="flex justify-between"><span class="text-lg font-semibold">Toplam</span><span class="text-xl font-bold text-gray-900">$<?= number_format($app['final_amount'], 2) ?></span></div></div>
                                </div>
                            </div>
                            
                            <div class="bg-white rounded-xl shadow-sm p-6">
                                <h3 class="text-lg font-semibold text-gray-900 mb-4">İşlemler</h3>
                                <div class="space-y-3">
                                    <?php if ($app['status'] === 'pending_payment' && !$has_receipt): ?><a href="payment.php?application_id=<?= $app['id'] ?>" class="w-full bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white py-3 rounded-xl font-semibold text-center block hover:shadow-lg transform hover:scale-[1.02] transition">Ödeme Yap</a><?php endif; ?>
                                    <a href="documents.php" class="w-full bg-white border-2 border-gray-300 text-gray-700 py-3 rounded-xl font-semibold text-center block hover:bg-gray-50 transition">Belgeleri Görüntüle</a>
                                    <button onclick="window.print()" class="w-full bg-white border-2 border-gray-300 text-gray-700 py-3 rounded-xl font-semibold hover:bg-gray-50 transition">Detayları Yazdır</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div id="content-documents" class="tab-content hidden">
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <div class="space-y-4">
                            <?php foreach ($documents as $doc): ?>
                            <div class="flex items-center justify-between p-4 border rounded-lg <?= $doc['is_uploaded'] ? 'bg-green-50 border-green-200' : 'bg-orange-50 border-orange-200' ?>">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 <?= $doc['is_uploaded'] ? 'bg-green-100' : 'bg-orange-100' ?> rounded-lg flex items-center justify-center mr-4">
                                        <svg class="w-6 h-6 <?= $doc['is_uploaded'] ? 'text-green-600' : 'text-orange-600' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                    </div>
                                    <div><p class="font-medium text-gray-900"><?= $doc['document_name'] ?></p><p class="text-sm text-gray-500"><?= $doc['description'] ?></p></div>
                                </div>
                                <div class="flex items-center space-x-3">
                                    <?php if ($doc['is_uploaded']): ?><span class="text-sm text-green-600 font-medium">Yüklendi</span><?php else: ?><span class="text-sm text-orange-600 font-medium">Bekliyor</span><?php endif; ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div id="content-timeline" class="tab-content hidden">
                    <div class="bg-white rounded-xl shadow-sm p-6">
                        <div class="relative">
                            <div class="timeline-line"></div>
                            <div class="space-y-8 relative">
                                <?php foreach ($logs as $log): ?>
                                <div class="flex items-start relative">
                                    <div class="w-10 h-10 bg-white border-4 border-blue-500 rounded-full flex items-center justify-center z-10"><div class="w-2 h-2 bg-blue-500 rounded-full"></div></div>
                                    <div class="ml-6 bg-gray-50 rounded-lg p-4 flex-1">
                                        <div class="flex items-center justify-between mb-2"><h4 class="font-medium text-gray-900"><?= $log['action_type'] ?></h4><span class="text-sm text-gray-500"><?= date('d.m.Y H:i', strtotime($log['created_at'])) ?></span></div>
                                        <p class="text-gray-600"><?= $log['action_details'] ?></p>
                                        <?php if ($log['admin_first_name']): ?><p class="text-sm text-gray-500 mt-1">İşlemi yapan: <?= $log['admin_first_name'] ?> <?= $log['admin_last_name'] ?></p><?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script>
    function switchTab(tabName) {
        document.querySelectorAll('.tab-button').forEach(button => {
            button.classList.remove('text-blue-600', 'border-blue-600');
            button.classList.add('text-gray-500', 'border-transparent');
        });
        document.getElementById(`tab-${tabName}`).classList.remove('text-gray-500', 'border-transparent');
        document.getElementById(`tab-${tabName}`).classList.add('text-blue-600', 'border-blue-600');
        document.querySelectorAll('.tab-content').forEach(content => content.classList.add('hidden'));
        document.getElementById(`content-${tabName}`).classList.remove('hidden');
    }
    </script>
</body>
</html>
