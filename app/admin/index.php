<?php
session_start();

if (!isset($_SESSION['admin_id']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

require_once '../includes/db_config.php';

// Filtreleme
$date_filter = $_GET['date'] ?? 'all';
$status_filter = $_GET['status'] ?? 'all';

$date_condition = '';
if ($date_filter === 'today') {
    $date_condition = " AND DATE(created_at) = CURDATE()";
} elseif ($date_filter === 'week') {
    $date_condition = " AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($date_filter === 'month') {
    $date_condition = " AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

// İstatistikler
$stats = [
    'total_applications' => $pdo->query("SELECT COUNT(*) FROM company_applications WHERE 1=1 $date_condition")->fetchColumn(),
    'active_applications' => $pdo->query("SELECT COUNT(*) FROM company_applications WHERE status IN ('paid', 'processing') $date_condition")->fetchColumn(),
    'total_revenue' => $pdo->query("SELECT COALESCE(SUM(final_amount), 0) FROM company_applications WHERE status != 'cancelled' $date_condition")->fetchColumn(),
    'pending_documents' => $pdo->query("SELECT COUNT(*) FROM requested_documents WHERE is_uploaded = 0 AND is_required = 1")->fetchColumn(),
];

// Son başvurular (filtrelenmiş)
$status_condition = $status_filter !== 'all' ? " AND ca.status = '$status_filter'" : '';
$recent_applications = $pdo->query("
    SELECT ca.*, u.first_name, u.last_name, u.email, s.state_name
    FROM company_applications ca
    JOIN users u ON ca.user_id = u.id
    LEFT JOIN states s ON ca.state_code = s.state_code
    WHERE 1=1 $date_condition $status_condition
    ORDER BY ca.created_at DESC
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

// Bekleyen ödemeler
$pending_payments = $pdo->query("
    SELECT t.*, u.first_name, u.last_name, ca.company_name_1
    FROM transactions t
    JOIN users u ON t.user_id = u.id
    LEFT JOIN company_applications ca ON t.id = ca.transaction_id
    WHERE t.status = 'pending' $date_condition
    ORDER BY t.created_at DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Admin Dashboard";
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
    <!-- Sol Menü -->
    <?php include 'includes/admin-sidebar.php'; ?>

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
                    <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">Admin Dashboard</h1>
                </div>
                <div class="flex items-center space-x-4">
                    <button class="p-2 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-50">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                        </svg>
                    </button>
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
            <!-- Filtreler -->
            <div class="bg-white rounded-xl shadow-sm p-4 mb-6">
                <form method="GET" class="flex flex-wrap gap-3 items-center">
                    <select name="date" onchange="this.form.submit()" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="all" <?= $date_filter === 'all' ? 'selected' : '' ?>>Tüm Zamanlar</option>
                        <option value="today" <?= $date_filter === 'today' ? 'selected' : '' ?>>Bugün</option>
                        <option value="week" <?= $date_filter === 'week' ? 'selected' : '' ?>>Son 7 Gün</option>
                        <option value="month" <?= $date_filter === 'month' ? 'selected' : '' ?>>Son 30 Gün</option>
                    </select>
                    <select name="status" onchange="this.form.submit()" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>Tüm Durumlar</option>
                        <option value="pending_payment" <?= $status_filter === 'pending_payment' ? 'selected' : '' ?>>Ödeme Bekliyor</option>
                        <option value="paid" <?= $status_filter === 'paid' ? 'selected' : '' ?>>Ödendi</option>
                        <option value="processing" <?= $status_filter === 'processing' ? 'selected' : '' ?>>İşlemde</option>
                        <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Tamamlandı</option>
                    </select>
                    <?php if ($date_filter !== 'all' || $status_filter !== 'all'): ?>
                    <a href="index.php" class="px-4 py-2 text-sm text-gray-600 hover:text-gray-900">Filtreleri Temizle</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <!-- İstatistik Kartları -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-4 lg:gap-6 mb-8">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl p-6 shadow-lg text-white">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-sm font-medium opacity-90">Toplam Başvuru</h3>
                    <p class="text-3xl font-bold mt-1"><?= $stats['total_applications'] ?></p>
                </div>

                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-2xl p-6 shadow-lg text-white">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-sm font-medium opacity-90">Aktif Başvuru</h3>
                    <p class="text-3xl font-bold mt-1"><?= $stats['active_applications'] ?></p>
                </div>

                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-2xl p-6 shadow-lg text-white">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-sm font-medium opacity-90">Toplam Ödeme</h3>
                    <p class="text-3xl font-bold mt-1">$<?= number_format($stats['total_revenue'], 2) ?></p>
                </div>

                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-2xl p-6 shadow-lg text-white">
                    <div class="flex items-center justify-between mb-4">
                        <div class="w-12 h-12 bg-white/20 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                            </svg>
                        </div>
                    </div>
                    <h3 class="text-sm font-medium opacity-90">Bekleyen Belge</h3>
                    <p class="text-3xl font-bold mt-1"><?= $stats['pending_documents'] ?></p>
                </div>
            </div>

            <!-- Son Başvurular -->
            <div class="grid grid-cols-1 gap-6">
                <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
                    <div class="px-6 py-4 border-b border-gray-100 bg-gradient-to-r from-gray-50 to-gray-100">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold text-gray-900">Son Başvurular</h3>
                            <a href="applications.php" class="text-blue-600 hover:text-blue-700 text-sm font-medium">
                                Tümünü Gör
                            </a>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Başvuru</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlem</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($recent_applications as $app): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center">
                                            <div>
                                                <div class="text-sm font-medium text-gray-900"><?= $app['company_name_1'] ?></div>
                                                <div class="text-xs text-gray-500"><?= $app['company_type'] ?> - <?= $app['state_name'] ?></div>
                                                <div class="text-xs text-gray-400 mt-1"><?= $app['first_name'] . ' ' . $app['last_name'] ?></div>
                                            </div>
                                        </div>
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
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="application-detail.php?id=<?= $app['id'] ?>" class="text-blue-600 hover:text-blue-900">Detay</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
function toggleMobileMenu() {
    const menu = document.getElementById('mobileMenu');
    const overlay = document.getElementById('mobileMenuOverlay');
    
    menu.classList.toggle('active');
    overlay.classList.toggle('hidden');
}
</script>
</body>
</html>