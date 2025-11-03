<?php
session_start();
require_once '../includes/db_config.php';

// Filtreleme parametreleri
$status_filter = $_GET['status'] ?? '';
$package_filter = $_GET['package'] ?? '';
$date_filter = $_GET['date'] ?? '';
$search = $_GET['search'] ?? '';

// Paket listesini çek (filtreleme için)
$packages_list = $pdo->query("SELECT id, name FROM packages ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// Filtrelere göre sorgu oluştur
// Filtrelere göre sorgu oluştur - Şirket başvurusuyla birlikte OLMAYANLAR
$query = "
    SELECT pp.*, 
           p.name as package_name, p.description as package_description, p.price as package_price,
           u.first_name, u.last_name, u.email, u.phone,
           t.status as payment_status, t.amount, t.currency, t.payment_method,
           t.created_at as purchase_date,
           (SELECT COUNT(*) FROM package_documents pd WHERE pd.purchased_package_id = pp.id AND pd.is_required = 1 AND pd.is_uploaded = 0) as pending_documents,
           (SELECT COUNT(*) FROM package_process_logs ppl WHERE ppl.purchased_package_id = pp.id) as total_actions
    FROM purchased_packages pp
    JOIN packages p ON pp.package_id = p.id
    JOIN users u ON pp.user_id = u.id
    JOIN transactions t ON pp.transaction_id = t.id
    WHERE 1=1
    AND t.id NOT IN (
        SELECT transaction_id 
        FROM company_applications 
        WHERE transaction_id IS NOT NULL
    )
";
$params = [];

// Durum filtresi
if ($status_filter) {
    $query .= " AND pp.status = ?";
    $params[] = $status_filter;
}

// Paket filtresi
if ($package_filter) {
    $query .= " AND pp.package_id = ?";
    $params[] = $package_filter;
}

// Tarih filtresi
if ($date_filter) {
    switch ($date_filter) {
        case 'today':
            $query .= " AND DATE(pp.created_at) = CURDATE()";
            break;
        case 'week':
            $query .= " AND pp.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $query .= " AND pp.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
    }
}

// Arama filtresi
if ($search) {
    $query .= " AND (u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ? OR p.name LIKE ?)";
    $search_param = "%$search%";
    $params = array_merge($params, [$search_param, $search_param, $search_param, $search_param]);
}

$query .= " ORDER BY pp.created_at DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$package_sales = $stmt->fetchAll(PDO::FETCH_ASSOC);

// İstatistikler
$total_sales = $pdo->query("SELECT COUNT(*) FROM purchased_packages")->fetchColumn();
$pending_sales = $pdo->query("SELECT COUNT(*) FROM purchased_packages WHERE status = 'pending_payment'")->fetchColumn();
$completed_sales = $pdo->query("SELECT COUNT(*) FROM purchased_packages WHERE status = 'completed'")->fetchColumn();
$total_revenue = $pdo->query("SELECT SUM(t.amount) FROM transactions t JOIN purchased_packages pp ON t.id = pp.transaction_id WHERE t.status = 'completed'")->fetch()['SUM(t.amount)'] ?? 0;

$pageTitle = "Paket Satışları";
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
                    <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">Paket Satışları</h1>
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
                            <p class="text-sm text-gray-500">Toplam Satış</p>
                            <p class="text-2xl font-bold text-gray-900"><?= $total_sales ?></p>
                        </div>
                        <div class="w-12 h-12 bg-blue-100 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Ödeme Bekleyen</p>
                            <p class="text-2xl font-bold text-yellow-600"><?= $pending_sales ?></p>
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
                            <p class="text-sm text-gray-500">Tamamlanan</p>
                            <p class="text-2xl font-bold text-green-600"><?= $completed_sales ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-xl p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-500">Toplam Gelir</p>
                            <p class="text-2xl font-bold text-gray-900">$<?= number_format($total_revenue, 2) ?></p>
                        </div>
                        <div class="w-12 h-12 bg-green-100 rounded-lg flex items-center justify-center">
                            <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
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
                               placeholder="Müşteri adı, email veya paket adı ile ara..." 
                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    
                    <select name="package" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Tüm Paketler</option>
                        <?php foreach ($packages_list as $pkg): ?>
                            <option value="<?= $pkg['id'] ?>" <?= $package_filter == $pkg['id'] ? 'selected' : '' ?>>
                                <?= $pkg['name'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select name="status" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                        <option value="">Tüm Durumlar</option>
                        <option value="pending_payment" <?= $status_filter == 'pending_payment' ? 'selected' : '' ?>>Ödeme Bekleniyor</option>
                        <option value="in_progress" <?= $status_filter == 'in_progress' ? 'selected' : '' ?>>İşlemde</option>
                        <option value="waiting_documents" <?= $status_filter == 'waiting_documents' ? 'selected' : '' ?>>Evrak Bekleniyor</option>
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
                    
                    <?php if ($status_filter || $package_filter || $date_filter || $search): ?>
                    <a href="package-sales.php" class="px-6 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50">
                        Filtreleri Temizle
                    </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Paket Satış Listesi -->
            <div class="bg-white rounded-xl shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Sipariş No</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Müşteri</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Paket</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tutar</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarih</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($package_sales as $sale): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        TRN<?= date('Y', strtotime($sale['purchase_date'])) ?><?= str_pad($sale['transaction_id'], 6, '0', STR_PAD_LEFT) ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div>
                                            <div class="text-sm font-medium text-gray-900">
                                                <?= $sale['first_name'] . ' ' . $sale['last_name'] ?>
                                            </div>
                                            <div class="text-sm text-gray-500"><?= $sale['email'] ?></div>
                                            <div class="text-sm text-gray-500"><?= $sale['phone'] ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900"><?= $sale['package_name'] ?></div>
                                    <div class="text-sm text-gray-500"><?= substr($sale['package_description'], 0, 50) ?>...</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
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
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?= $status_classes[$sale['status']] ?>">
                                        <?= $status_texts[$sale['status']] ?>
                                    </span>
                                    <?php if ($sale['pending_documents'] > 0): ?>
                                    <div class="text-xs text-orange-600 mt-1">
                                        <?= $sale['pending_documents'] ?> belge bekliyor
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm font-medium text-gray-900">
                                        <?= $sale['currency'] ?> <?= number_format($sale['amount'], 2) ?>
                                    </div>
                                    <?php if ($sale['payment_status']): ?>
                                        <div class="text-xs text-gray-500">
                                            Ödeme: <?= $sale['payment_status'] == 'completed' ? 'Tamamlandı' : 'Bekliyor' ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="text-sm text-gray-900"><?= date('d.m.Y', strtotime($sale['purchase_date'])) ?></div>
                                    <div class="text-xs text-gray-500"><?= date('H:i', strtotime($sale['purchase_date'])) ?></div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                    <a href="package-detail.php?id=<?= $sale['id'] ?>" class="text-blue-600 hover:text-blue-900 mr-3">
                                        Detay
                                    </a>
                                    <button onclick="openStatusModal(<?= $sale['id'] ?>, '<?= $sale['status'] ?>')" 
                                            class="text-green-600 hover:text-green-900">
                                        Durum Güncelle
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (empty($package_sales)): ?>
                <div class="text-center py-8">
                    <p class="text-gray-500">Bu kriterlere uygun paket satışı bulunamadı.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<!-- Durum Güncelleme Modal -->
<div id="statusModal" class="fixed inset-0 bg-gray-500 bg-opacity-75 hidden z-50">
    <div class="flex items-center justify-center min-h-screen p-4">
        <div class="bg-white rounded-lg max-w-md w-full p-6">
            <h3 class="text-lg font-semibold mb-4">Paket Durumu Güncelle</h3>
            <form id="statusForm">
                <input type="hidden" name="purchased_package_id" id="purchased_package_id">
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Yeni Durum</label>
                    <select name="status" id="status" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500">
                        <option value="pending_payment">Ödeme Bekleniyor</option>
                        <option value="in_progress">İşlemde</option>
                        <option value="waiting_documents">Evrak Bekleniyor</option>
                        <option value="completed">Tamamlandı</option>
                        <option value="cancelled">İptal</option>
                    </select>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 mb-2">Not</label>
                    <textarea name="note" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="closeStatusModal()" class="px-4 py-2 border border-gray-300 rounded-lg text-gray-700 hover:bg-gray-50">
                        İptal
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700">
                        Güncelle
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openStatusModal(packageId, currentStatus) {
    document.getElementById('statusModal').classList.remove('hidden');
    document.getElementById('purchased_package_id').value = packageId;
    document.getElementById('status').value = currentStatus;
}

function closeStatusModal() {
    document.getElementById('statusModal').classList.add('hidden');
}

document.getElementById('statusForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    
    const formData = new FormData(this);
    
    try {
        const response = await fetch('ajax/update_package_status.php', {
            method: 'POST',
            body: formData
        });
        
        const result = await response.json();
        
        if (result.success) {
            alert(result.message);
            window.location.reload();
        } else {
            alert('Hata: ' + result.message);
        }
    } catch (error) {
        console.error('Hata:', error);
        alert('Bir hata oluştu: ' + error.message);
    }
});
</script>
</body>
</html>