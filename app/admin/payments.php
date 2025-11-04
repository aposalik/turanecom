<?php
session_start();

if (!isset($_SESSION['admin_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require_once '../includes/db_config.php';

// Filtreleme parametreleri
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Sayfalama
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Toplam kayıt sayısı için sorgu
$count_sql = "SELECT COUNT(*) FROM transactions t 
              JOIN users u ON t.user_id = u.id 
              WHERE 1=1";

$count_params = [];

if ($status_filter !== 'all') {
    $count_sql .= " AND t.status = ?";
    $count_params[] = $status_filter;
}

if ($search) {
    $count_sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $count_params[] = "%$search%";
    $count_params[] = "%$search%";
    $count_params[] = "%$search%";
}

$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($count_params);
$total_records = $count_stmt->fetchColumn();
$total_pages = ceil($total_records / $limit);

$params = [];

// Ana sorgu
$sql = "SELECT t.*, u.first_name, u.last_name, u.email, p.name as package_name,
        ca.company_name_1, ca.company_type, ca.state_code
        FROM transactions t
        JOIN users u ON t.user_id = u.id
        LEFT JOIN packages p ON t.package_id = p.id
        LEFT JOIN company_applications ca ON t.id = ca.transaction_id
        WHERE 1=1";

$params = [];

if ($status_filter !== 'all') {
    $sql .= " AND t.status = ?";
    $params[] = $status_filter;
}

if ($search) {
    $sql .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

// LIMIT ve OFFSET'i doğrudan SQL'e ekle
$sql .= " ORDER BY t.created_at DESC LIMIT " . (int)$limit . " OFFSET " . (int)$offset;

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Ödemeler";
$current_page = 'payments';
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
    <!-- Sol Menü -->
    <?php include 'includes/admin-sidebar.php'; ?>

    <!-- Ana İçerik -->
    <main class="flex-1 overflow-auto">
        <!-- Üst Bar -->
        <header class="bg-white border-b border-gray-100 sticky top-0 z-10">
            <div class="flex items-center justify-between px-4 lg:px-8 py-4">
                <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">Ödemeler</h1>
                <div class="flex items-center space-x-4">
                    <form method="GET" class="flex items-center space-x-2">
                        <select name="status" onchange="this.form.submit()" class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                            <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>Tüm Durumlar</option>
                            <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Bekleyen</option>
                            <option value="processing" <?= $status_filter === 'processing' ? 'selected' : '' ?>>İşleniyor</option>
                            <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Tamamlandı</option>
                            <option value="failed" <?= $status_filter === 'failed' ? 'selected' : '' ?>>Başarısız</option>
                            <option value="cancelled" <?= $status_filter === 'cancelled' ? 'selected' : '' ?>>İptal</option>
                        </select>
                        <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Ara..." 
                               class="px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                            Ara
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <div class="p-4 lg:p-8">
            <!-- İstatistikler -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
                <?php
                $stats = [
                    'pending' => ['count' => 0, 'amount' => 0],
                    'processing' => ['count' => 0, 'amount' => 0],
                    'completed' => ['count' => 0, 'amount' => 0],
                    'total' => ['count' => 0, 'amount' => 0]
                ];
                
                $stmt = $pdo->query("
                    SELECT status, COUNT(*) as count, SUM(amount) as total_amount 
                    FROM transactions 
                    GROUP BY status
                ");
                
                while ($row = $stmt->fetch()) {
                    $stats[$row['status']] = [
                        'count' => $row['count'],
                        'amount' => $row['total_amount']
                    ];
                    $stats['total']['count'] += $row['count'];
                    $stats['total']['amount'] += $row['total_amount'];
                }
                ?>
                
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="flex items-center justify-between mb-2">
                        <div class="text-sm font-medium text-gray-500">Bekleyen Ödemeler</div>
                        <div class="w-8 h-8 bg-yellow-100 rounded-full flex items-center justify-center">
                            <svg class="w-5 h-5 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="text-2xl font-bold text-gray-900"><?= $stats['pending']['count'] ?></div>
                    <div class="text-sm text-gray-600">$<?= number_format($stats['pending']['amount'] ?? 0, 2) ?></div>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="flex items-center justify-between mb-2">
                        <div class="text-sm font-medium text-gray-500">İşleniyor</div>
                        <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center">
                            <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="text-2xl font-bold text-gray-900"><?= $stats['processing']['count'] ?></div>
                    <div class="text-sm text-gray-600">$<?= number_format($stats['processing']['amount'] ?? 0, 2) ?></div>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="flex items-center justify-between mb-2">
                        <div class="text-sm font-medium text-gray-500">Tamamlanan</div>
                        <div class="w-8 h-8 bg-green-100 rounded-full flex items-center justify-center">
                            <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="text-2xl font-bold text-gray-900"><?= $stats['completed']['count'] ?></div>
                    <div class="text-sm text-gray-600">$<?= number_format($stats['completed']['amount'] ?? 0, 2) ?></div>
                </div>
                
                <div class="bg-white rounded-xl shadow-sm p-6">
                    <div class="flex items-center justify-between mb-2">
                        <div class="text-sm font-medium text-gray-500">Toplam</div>
                        <div class="w-8 h-8 bg-purple-100 rounded-full flex items-center justify-center">
                            <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <div class="text-2xl font-bold text-gray-900"><?= $stats['total']['count'] ?></div>
                    <div class="text-sm text-gray-600">$<?= number_format($stats['total']['amount'], 2) ?></div>
                </div>
            </div>
            
            <!-- Ödemeler Tablosu -->
            <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlem No</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Müşteri</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Şirket/Paket</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tutar</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ödeme Yöntemi</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarih</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlem</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($payments as $payment): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        TRN<?= date('Y', strtotime($payment['created_at'])) ?><?= str_pad($payment['id'], 6, '0', STR_PAD_LEFT) ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">
                                                <?= $payment['first_name'] . ' ' . $payment['last_name'] ?>
                                            </div>
                                            <div class="text-sm text-gray-500"><?= $payment['email'] ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900">
                                        <?= $payment['company_name_1'] ? $payment['company_name_1'] : $payment['package_name'] ?>
                                    </div>
                                    <?php if ($payment['company_type']): ?>
                                    <div class="text-sm text-gray-500">
                                        <?= $payment['company_type'] ?> - <?= $payment['state_code'] ?>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        $<?= number_format($payment['amount'], 2) ?>
                                    </div>
                                    <div class="text-sm text-gray-500"><?= $payment['currency'] ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $payment_methods = [
                                        'bank_transfer' => 'Banka Havalesi',
                                        'credit_card' => 'Kredi Kartı',
                                        'paypal' => 'PayPal',
                                        'pending' => 'Bekliyor'
                                    ];
                                    ?>
                                    <span class="text-sm text-gray-900">
                                        <?= $payment_methods[$payment['payment_method']] ?? $payment['payment_method'] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <?php
                                    $status_colors = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'processing' => 'bg-blue-100 text-blue-800',
                                        'completed' => 'bg-green-100 text-green-800',
                                        'cancelled' => 'bg-red-100 text-red-800',
                                        'failed' => 'bg-red-100 text-red-800'
                                    ];
                                    $status_texts = [
                                        'pending' => 'Bekliyor',
                                        'processing' => 'İşleniyor',
                                        'completed' => 'Tamamlandı',
                                        'cancelled' => 'İptal',
                                        'failed' => 'Başarısız'
                                    ];
                                    ?>
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $status_colors[$payment['status']] ?>">
                                        <?= $status_texts[$payment['status']] ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    <?= date('d.m.Y H:i', strtotime($payment['created_at'])) ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="payment-detail.php?id=<?= $payment['id'] ?>" 
                                       class="text-blue-600 hover:text-blue-900">Detay</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Sayfalama -->
                <?php if ($total_pages > 1): ?>
                <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                    <div class="flex items-center justify-between">
                        <div class="flex-1 flex justify-between sm:hidden">
                            <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>" 
                               class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                Önceki
                            </a>
                            <?php endif; ?>
                            <?php if ($page < $total_pages): ?>
                            <a href="?page=<?= $page + 1 ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>" 
                               class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                                Sonraki
                            </a>
                            <?php endif; ?>
                        </div>
                        <div class="hidden sm:flex-1 sm:flex sm:items-center sm:justify-between">
                            <div>
                                <p class="text-sm text-gray-700">
                                    Toplam <span class="font-medium"><?= $total_records ?></span> kayıttan
                                    <span class="font-medium"><?= $offset + 1 ?></span> -
                                    <span class="font-medium"><?= min($offset + $limit, $total_records) ?></span> arası gösteriliyor
                                </p>
                            </div>
                            <div>
                                <nav class="relative z-0 inline-flex rounded-md shadow-sm -space-x-px">
                                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                    <a href="?page=<?= $i ?>&status=<?= $status_filter ?>&search=<?= urlencode($search) ?>" 
                                       class="relative inline-flex items-center px-4 py-2 border text-sm font-medium
                                              <?= $i == $page ? 'z-10 bg-blue-50 border-blue-500 text-blue-600' : 'bg-white border-gray-300 text-gray-500 hover:bg-gray-50' ?>">
                                        <?= $i ?>
                                    </a>
                                    <?php endfor; ?>
                                </nav>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>
</body>
</html>