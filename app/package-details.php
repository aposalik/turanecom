<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'includes/db_config.php';

$purchased_package_id = $_GET['id'] ?? 0;

// Paket bilgilerini çek
$stmt = $pdo->prepare("
    SELECT pp.*, p.name as package_name, p.description, t.status as payment_status, t.amount, t.currency, 
           u.first_name as admin_first_name, u.last_name as admin_last_name
    FROM purchased_packages pp
    JOIN packages p ON pp.package_id = p.id
    JOIN transactions t ON pp.transaction_id = t.id
    LEFT JOIN users u ON pp.assigned_admin_id = u.id
    WHERE pp.id = ? AND pp.user_id = ?
");
$stmt->execute([$purchased_package_id, $_SESSION['user_id']]);
$package_info = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$package_info) {
    header('Location: my-packages.php');
    exit;
}

// İşlem loglarını çek
$stmt = $pdo->prepare("
    SELECT pl.*, u.first_name, u.last_name
    FROM package_process_logs pl
    LEFT JOIN users u ON pl.admin_id = u.id
    WHERE pl.purchased_package_id = ?
    ORDER BY pl.created_at DESC
");
$stmt->execute([$purchased_package_id]);
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

// İstenen evrakları çek
$stmt = $pdo->prepare("SELECT * FROM package_documents WHERE purchased_package_id = ? ORDER BY requested_at DESC");
$stmt->execute([$purchased_package_id]);
$documents = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paket Detayı - <?= $package_info['package_name'] ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="flex h-screen overflow-hidden">
        <?php include 'includes/left-menu.php'; ?>
        
        <main class="flex-1 overflow-auto">
            <header class="bg-white border-b border-gray-100 sticky top-0 z-10">
                <div class="flex items-center justify-between px-8 py-4">
                    <h1 class="text-2xl font-semibold text-gray-900"><?= $package_info['package_name'] ?></h1>
                    <a href="my-packages.php" class="text-gray-600 hover:text-gray-900">← Geri</a>
                </div>
            </header>
            
            <div class="p-8">
                <!-- Durum Bilgisi -->
                <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <label class="text-sm text-gray-500">Sipariş No</label>
                            <p class="font-semibold">TRN<?= date('Y', strtotime($package_info['created_at'])) ?><?= str_pad($package_info['transaction_id'], 6, '0', STR_PAD_LEFT) ?></p>
                        </div>
                        <div>
                            <label class="text-sm text-gray-500">Durum</label>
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
                            <p>
                                <span class="px-3 py-1 inline-flex text-sm leading-5 font-semibold rounded-full <?= $status_classes[$package_info['status']] ?>">
                                    <?= $status_texts[$package_info['status']] ?>
                                </span>
                            </p>
                        </div>
                        <div>
                            <label class="text-sm text-gray-500">Sorumlu Personel</label>
                            <p class="font-semibold">
                                <?= $package_info['admin_first_name'] ? $package_info['admin_first_name'] . ' ' . $package_info['admin_last_name'] : 'Henüz atanmadı' ?>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- İstenen Evraklar -->
                <?php if (count($documents) > 0): ?>
                <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
                    <h2 class="text-lg font-semibold mb-4">İstenen Evraklar</h2>
                    <div class="space-y-3">
                        <?php foreach ($documents as $doc): ?>
                        <div class="border rounded-lg p-4 <?= $doc['is_uploaded'] ? 'bg-green-50 border-green-200' : 'bg-yellow-50 border-yellow-200' ?>">
                            <div class="flex justify-between items-center">
                                <div>
                                    <h3 class="font-medium"><?= $doc['document_name'] ?></h3>
                                    <p class="text-sm text-gray-600"><?= $doc['description'] ?></p>
                                </div>
                                <?php if ($doc['is_uploaded']): ?>
                                    <span class="text-green-600">✓ Yüklendi</span>
                                <?php else: ?>
                                    <button onclick="uploadDocument(<?= $doc['id'] ?>)" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                                        Evrak Yükle
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Süreç Geçmişi -->
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <h2 class="text-lg font-semibold mb-4">Süreç Geçmişi</h2>
                    <div class="space-y-4">
                        <?php foreach ($logs as $log): ?>
                        <div class="border-l-4 border-gray-200 pl-4">
                            <div class="flex justify-between">
                                <div>
                                    <p class="font-medium"><?= $log['action_details'] ?></p>
                                    <?php if ($log['first_name']): ?>
                                    <p class="text-sm text-gray-500">Yetkili: <?= $log['first_name'] ?> <?= $log['last_name'] ?></p>
                                    <?php endif; ?>
                                </div>
                                <p class="text-sm text-gray-500"><?= date('d.m.Y H:i', strtotime($log['created_at'])) ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    function uploadDocument(documentId) {
        // Evrak yükleme modalı veya işlemi
        alert('Evrak yükleme özelliği eklenecek');
    }
    </script>
</body>
</html>