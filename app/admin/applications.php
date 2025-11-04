<?php
session_start();

if (!isset($_SESSION['admin_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require_once '../includes/db_config.php';

// Filtreleme parametreleri
$status_filter = $_GET['status'] ?? '';
$date_filter = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';

// Filtrelere göre sorgu oluştur
$query = "
    SELECT ca.*, u.first_name, u.last_name, u.email, u.phone, 
           s.state_name, cn.name as country_name,
           t.status as payment_status, t.amount as paid_amount,
           t.payment_method
    FROM company_applications ca
    JOIN users u ON ca.user_id = u.id
    LEFT JOIN states s ON ca.state_code = s.state_code
    LEFT JOIN countries cn ON cn.code = 'US'
    LEFT JOIN transactions t ON ca.transaction_id = t.id
    WHERE 1=1
";

$params = [];

// Durum filtresi
if ($status_filter) {
    $query .= " AND ca.status = ?";
    $params[] = $status_filter;
}

// Tarih filtresi
if ($date_filter) {
    switch ($date_filter) {
        case 'today':
            $query .= " AND DATE(ca.created_at) = CURDATE()";
            break;
        case 'week':
            $query .= " AND ca.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $query .= " AND ca.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
    }
}

// Arama filtresi
if ($search) {
    $query .= " AND (ca.company_name_1 LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

$query .= " ORDER BY ca.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// İstatistikler
$total_applications = $pdo->query("SELECT COUNT(*) FROM company_applications")->fetchColumn();
$pending_applications = $pdo->query("SELECT COUNT(*) FROM company_applications WHERE status = 'pending_payment'")->fetchColumn();
$completed_applications = $pdo->query("SELECT COUNT(*) FROM company_applications WHERE status = 'completed'")->fetchColumn();
$processing_applications = $pdo->query("SELECT COUNT(*) FROM company_applications WHERE status IN ('paid', 'processing')")->fetchColumn();

$pageTitle = "Tüm Başvurular";
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
<div class="flex h-screen overflow-hidden">
    <?php include 'includes/admin-sidebar.php'; ?>

    <main class="flex-1 overflow-auto">
        <header class="bg-white border-b border-gray-100 sticky top-0 z-10">
            <div class="flex items-center justify-between px-4 lg:px-8 py-4">
                <div class="flex items-center">
                    <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">Tüm Başvurular</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="logout.php" class="hidden sm:flex items-center space-x-2 text-gray-700 hover:text-gray-900 px-4 py-2 rounded-lg hover:bg-gray-50">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                        <span>Çıkış</span>
                    </a>
                </div>
            </div>
        </header>

        <div class="p-4 lg:p-8">
            <!-- İstatistik Kartları -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Toplam Başvuru</p>
                            <p class="text-2xl font-bold text-gray-900"><?= $total_applications ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Ödeme Bekleyen</p>
                            <p class="text-2xl font-bold text-yellow-600"><?= $pending_applications ?></p>
                        </div>
                        <div class="w-12 h-12 bg-yellow-100 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">İşlemde</p>
                            <p class="text-2xl font-bold text-blue-600"><?= $processing_applications ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Tamamlanan</p>
                            <p class="text-2xl font-bold text-green-600"><?= $completed_applications ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filtreleme -->
            <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
                <form method="get" class="flex flex-wrap gap-4">
                    <div class="flex-1 min-w-[200px]">
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Şirket adı, isim veya email ile ara..." 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Tüm Durumlar</option>
                        <option value="draft" <?= $status_filter == 'draft' ? 'selected' : '' ?>>Taslak</option>
                        <option value="pending_payment" <?= $status_filter == 'pending_payment' ? 'selected' : '' ?>>Ödeme Bekliyor</option>
                        <option value="paid" <?= $status_filter == 'paid' ? 'selected' : '' ?>>Ödendi</option>
                        <option value="processing" <?= $status_filter == 'processing' ? 'selected' : '' ?>>İşlemde</option>
                        <option value="completed" <?= $status_filter == 'completed' ? 'selected' : '' ?>>Tamamlandı</option>
                        <option value="cancelled" <?= $status_filter == 'cancelled' ? 'selected' : '' ?>>İptal</option>
                    </select>
                    
                    <select name="date" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Tüm Zamanlar</option>
                        <option value="today" <?= $date_filter == 'today' ? 'selected' : '' ?>>Bugün</option>
                        <option value="week" <?= $date_filter == 'week' ? 'selected' : '' ?>>Son 7 Gün</option>
                        <option value="month" <?= $date_filter == 'month' ? 'selected' : '' ?>>Son 30 Gün</option>
                    </select>
                    
                    <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        <svg class="w-5 h-5 inline-block mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                        </svg>
                        Filtrele
                    </button>
                    
                    <?php if ($status_filter || $date_filter || $search): ?>
                    <a href="applications.php" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Filtreleri Temizle
                    </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Başvuru Listesi -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Başvuru No</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Müşteri</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Şirket</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ödeme</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarih</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($applications as $app): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">#<?= str_pad($app['id'], 6, '0', STR_PAD_LEFT) ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">
                                                <?= $app['first_name'] . ' ' . $app['last_name'] ?>
                                            </div>
                                            <div class="text-sm text-gray-500"><?= $app['email'] ?></div>
                                            <div class="text-sm text-gray-500"><?= $app['phone'] ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900"><?= $app['company_name_1'] ?></div>
                                    <div class="text-sm text-gray-500"><?= $app['company_type'] ?> - <?= $app['state_name'] ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $status_classes = [
                                        'draft' => 'bg-gray-100 text-gray-800',
                                        'pending_payment' => 'bg-yellow-100 text-yellow-800',
                                        'paid' => 'bg-green-100 text-green-800',
                                        'processing' => 'bg-blue-100 text-blue-800',
                                        'completed' => 'bg-green-100 text-green-800',
                                        'cancelled' => 'bg-red-100 text-red-800'
                                    ];
                                    $status_texts = [
                                        'draft' => 'Taslak',
                                        'pending_payment' => 'Ödeme Bekliyor',
                                        'paid' => 'Ödendi',
                                        'processing' => 'İşlemde',
                                        'completed' => 'Tamamlandı',
                                        'cancelled' => 'İptal'
                                    ];
                                    ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $status_classes[$app['status']] ?>">
                                        <?= $status_texts[$app['status']] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">$<?= number_format($app['final_amount'], 2) ?></div>
                                    <?php if ($app['payment_status']): ?>
                                        <div class="text-xs text-gray-500">
                                            <?= $app['payment_status'] == 'completed' ? 'Ödendi' : 'Bekliyor' ?>
                                            <?php if ($app['payment_method']): ?>
                                                <span class="text-gray-400">(<?= $app['payment_method'] ?>)</span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?= date('d.m.Y', strtotime($app['created_at'])) ?></div>
                                    <div class="text-xs text-gray-500"><?= date('H:i', strtotime($app['created_at'])) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="application-detail.php?id=<?= $app['id'] ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                                        Detay
                                    </a>
                                    <?php if ($app['status'] == 'pending_payment'): ?>
                                    <a href="javascript:void(0)" onclick="markAsPaid(<?= $app['id'] ?>)" class="text-green-600 hover:text-green-900">
                                        Ödendi Yap
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (empty($applications)): ?>
                <div class="text-center py-8">
                    <p class="text-gray-500">Bu kriterlere uygun başvuru bulunamadı.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<script>
function markAsPaid(applicationId) {
    if (confirm('Bu başvuruyu ödendi olarak işaretlemek istediğinize emin misiniz?')) {
        // AJAX isteği ile ödeme durumunu güncelle
        fetch('ajax/mark_payment_complete.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                application_id: applicationId
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Ödeme durumu güncellendi!');
                window.location.reload();
            } else {
                alert('Hata: ' + data.message);
            }
        })
        .catch(error => {
            console.error('Hata:', error);
            alert('Bir hata oluştu!');
        });
    }
}
</script>
</body>
</html>