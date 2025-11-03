<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();



// Sayfalama için ayarlar
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 15;
$offset = ($current_page - 1) * $items_per_page;

// Filtreleme seçenekleri
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$payment_method_filter = isset($_GET['payment_method']) ? $_GET['payment_method'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// Sorgu koşulları oluştur
$conditions = [];
$params = [];
$types = '';

if (!empty($status_filter)) {
    $conditions[] = "cp.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($payment_method_filter)) {
    $conditions[] = "cp.payment_method = ?";
    $params[] = $payment_method_filter;
    $types .= 's';
}

if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $conditions[] = "(cp.transaction_id LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'ssss';
}

if (!empty($date_from)) {
    $conditions[] = "cp.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
    $types .= 's';
}

if (!empty($date_to)) {
    $conditions[] = "cp.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
    $types .= 's';
}

if ($user_id > 0) {
    $conditions[] = "cr.user_id = ?";
    $params[] = $user_id;
    $types .= 'i';
}

// Koşulları birleştir
$where_clause = '';
if (!empty($conditions)) {
    $where_clause = "WHERE " . implode(' AND ', $conditions);
}

// Toplam kayıt sayısını hesapla
$count_query = "SELECT COUNT(cp.id) as total 
                FROM company_payments cp 
                LEFT JOIN company_registrations cr ON cp.registration_id = cr.id
                LEFT JOIN users u ON cr.user_id = u.id
                $where_clause";

$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}

$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_items = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Ödemeleri getir
$query = "SELECT cp.*, cr.user_id, cr.first_name as registration_first_name, cr.last_name as registration_last_name,
                 u.first_name as user_first_name, u.last_name as user_last_name, u.email,
                 cd.company_name, cd.company_type, cd.state
          FROM company_payments cp 
          LEFT JOIN company_registrations cr ON cp.registration_id = cr.id
          LEFT JOIN users u ON cr.user_id = u.id
          LEFT JOIN company_details cd ON cr.id = cd.registration_id
          $where_clause
          ORDER BY cp.created_at DESC
          LIMIT ?, ?";

$stmt = $conn->prepare($query);

if (!empty($params)) {
    $params[] = $offset;
    $params[] = $items_per_page;
    $types .= 'ii';
    $stmt->bind_param($types, ...$params);
} else {
    $stmt->bind_param('ii', $offset, $items_per_page);
}

$stmt->execute();
$result = $stmt->get_result();
$payments = $result->fetch_all(MYSQLI_ASSOC);

// Durum etiketleri ve renkleri
$statusColors = [
    'pending' => 'bg-yellow-100 text-yellow-800',
    'completed' => 'bg-green-100 text-green-800',
    'failed' => 'bg-red-100 text-red-800',
    'refunded' => 'bg-purple-100 text-purple-800'
];

$statusLabels = [
    'pending' => 'Beklemede',
    'completed' => 'Tamamlandı',
    'failed' => 'Başarısız',
    'refunded' => 'İade Edildi'
];

// Ödeme yöntemi etiketleri
$paymentMethodLabels = [
    'credit_card' => 'Kredi Kartı',
    'bank_transfer' => 'Banka Havalesi',
    'other' => 'Diğer'
];

// Toplam ödeme tutarları
$total_payments_query = "SELECT 
                            SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END) as total_completed,
                            SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END) as total_pending,
                            SUM(CASE WHEN status = 'refunded' THEN amount ELSE 0 END) as total_refunded,
                            COUNT(*) as total_count
                         FROM company_payments";
$total_payments = $conn->query($total_payments_query)->fetch_assoc();

$pageTitle = "Ödemeler";
include "header.php";
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Ödemeler</h1>
        <p class="text-gray-600">Tüm müşteri ödemelerini görüntüleyin ve yönetin</p>
    </div>
    
    <!-- Filtreler -->
    <div class="mb-6 bg-white rounded-lg border border-gray-200 p-5 shadow-sm">
        <form action="" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <!-- Arama Kutusu -->
                <div class="md:col-span-2">
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Hızlı Arama</label>
                    <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="İşlem ID veya müşteri bilgisi" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                </div>
                
                <!-- Durum Filtresi -->
                <div>
                    <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Durum</label>
                    <select id="status" name="status" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                        <option value="">Tümü</option>
                        <?php foreach ($statusLabels as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $status_filter === $key ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Ödeme Yöntemi Filtresi -->
                <div>
                    <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-1">Ödeme Yöntemi</label>
                    <select id="payment_method" name="payment_method" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                        <option value="">Tümü</option>
                        <?php foreach ($paymentMethodLabels as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $payment_method_filter === $key ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Tarih Aralığı -->
                <div>
                    <label for="date_from" class="block text-sm font-medium text-gray-700 mb-1">Başlangıç Tarihi</label>
                    <input type="date" id="date_from" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                </div>
                
                <div>
                    <label for="date_to" class="block text-sm font-medium text-gray-700 mb-1">Bitiş Tarihi</label>
                    <input type="date" id="date_to" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                </div>
            </div>
            
            <?php if ($user_id > 0): ?>
            <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">
            <?php endif; ?>
            
            <div class="flex justify-between items-center pt-2">
                <a href="admin_payments.php" class="text-sm text-gray-600 hover:text-gray-900">Filtreleri Temizle</a>
                <button type="submit" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
                    Filtrele
                </button>
            </div>
        </form>
    </div>
    
    <!-- Ödeme İstatistikleri -->
    <div class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">
        <!-- Tamamlanan Ödemeler -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center">
                <div class="mr-4 h-10 w-10 rounded-full bg-green-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Tamamlanan Ödemeler</p>
                    <p class="text-xl font-bold text-gray-900">$<?php echo number_format($total_payments['total_completed'], 2); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Bekleyen Ödemeler -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center">
                <div class="mr-4 h-10 w-10 rounded-full bg-yellow-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-yellow-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Bekleyen Ödemeler</p>
                    <p class="text-xl font-bold text-gray-900">$<?php echo number_format($total_payments['total_pending'], 2); ?></p>
                </div>
            </div>
        </div>
        
        <!-- İade Edilen Ödemeler -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center">
                <div class="mr-4 h-10 w-10 rounded-full bg-purple-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-purple-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">İade Edilen Ödemeler</p>
                    <p class="text-xl font-bold text-gray-900">$<?php echo number_format($total_payments['total_refunded'], 2); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Toplam İşlem Sayısı -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center">
                <div class="mr-4 h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Toplam İşlem Sayısı</p>
                    <p class="text-xl font-bold text-gray-900"><?php echo number_format($total_payments['total_count']); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Ödeme Tablosu -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if (count($payments) > 0): ?>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlem ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Müşteri</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Şirket</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tutar</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ödeme Yöntemi</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarih</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($payments as $payment): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            #<?php echo $payment['id']; ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php echo !empty($payment['transaction_id']) ? htmlspecialchars($payment['transaction_id']) : '<span class="text-gray-500">-</span>'; ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div>
                                <p class="text-gray-900">
                                    <?php 
                                    $firstName = !empty($payment['user_first_name']) ? $payment['user_first_name'] : $payment['registration_first_name'];
                                    $lastName = !empty($payment['user_last_name']) ? $payment['user_last_name'] : $payment['registration_last_name'];
                                    $fullName = $firstName . ' ' . $lastName;
                                    ?>
                                    <a href="admin_customer_detail.php?id=<?php echo $payment['user_id']; ?>" class="hover:text-success-600 font-medium">
                                        <?php echo htmlspecialchars($fullName); ?>
                                    </a>
                                </p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($payment['email']); ?></p>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php if (!empty($payment['company_name'])): ?>
                                <span class="font-medium"><?php echo htmlspecialchars($payment['company_name']); ?></span>
                                <p class="text-xs text-gray-500">
                                    <?php 
                                    echo htmlspecialchars(strtoupper($payment['company_type'] ?? 'LLC')) . ' - ';
                                    echo htmlspecialchars($payment['state'] ?? 'Delaware');
                                    ?>
                                </p>
                            <?php else: ?>
                                <span class="text-gray-500">-</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            $<?php echo number_format($payment['amount'], 2); ?>
                            <p class="text-xs text-gray-500"><?php echo strtoupper($payment['currency']); ?></p>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php
                            $paymentMethod = $payment['payment_method'] ?? 'other';
                            $paymentMethodLabel = isset($paymentMethodLabels[$paymentMethod]) ? 
                                $paymentMethodLabels[$paymentMethod] : 
                                ucfirst($paymentMethod);
                            echo $paymentMethodLabel;
                            ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php echo date('d.m.Y H:i', strtotime($payment['created_at'])); ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php
                            $status = $payment['status'] ?? 'pending';
                            $statusClass = isset($statusColors[$status]) ? $statusColors[$status] : 'bg-gray-100 text-gray-800';
                            $statusLabel = isset($statusLabels[$status]) ? $statusLabels[$status] : ucfirst($status);
                            ?>
                            <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium <?php echo $statusClass; ?>">
                                <?php echo $statusLabel; ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium">
                            <div class="flex items-center space-x-2">
                                <a href="admin_payment_detail.php?id=<?php echo $payment['id']; ?>" class="text-success-500 hover:text-success-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </a>
                                <?php if ($payment['status'] === 'pending'): ?>
                                <a href="admin_payment_mark_completed.php?id=<?php echo $payment['id']; ?>" class="text-blue-500 hover:text-blue-700" 
                                   onclick="return confirm('Bu ödemeyi tamamlandı olarak işaretlemek istediğinize emin misiniz?');">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </a>
                                <?php endif; ?>
                                <?php if ($payment['status'] === 'completed'): ?>
                                <a href="admin_payment_refund.php?id=<?php echo $payment['id']; ?>" class="text-purple-500 hover:text-purple-700"
                                   onclick="return confirm('Bu ödemeyi iade etmek istediğinize emin misiniz?');">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                                    </svg>
                                </a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="py-20 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400 mb-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Ödeme bulunamadı</h3>
                <p class="text-gray-600 mb-6">Arama kriterlerinize uygun ödeme bulunamadı.</p>
                <a href="admin_payments.php" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-100 px-4 py-2 text-sm font-medium text-success-700 hover:bg-success-200 transition">Filtreleri Temizle</a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Sayfalama -->
        <?php if ($total_pages > 1): ?>
        <div class="px-4 py-3 bg-gray-50 border-t border-gray-200 sm:px-6">
            <nav class="flex items-center justify-between">
                <div class="hidden sm:block">
                    <p class="text-sm text-gray-700">
                        Toplam <span class="font-medium"><?php echo $total_items; ?></span> ödemeden 
                        <span class="font-medium"><?php echo min($offset + 1, $total_items); ?></span> - 
                        <span class="font-medium"><?php echo min($offset + $items_per_page, $total_items); ?></span> arası gösteriliyor
                    </p>
                </div>
                <div class="flex-1 flex justify-between sm:justify-end">
                    <?php if ($current_page > 1): ?>
                    <a href="?page=<?php echo $current_page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($payment_method_filter) ? '&payment_method=' . urlencode($payment_method_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to=' . urlencode($date_to) : ''; ?><?php echo $user_id > 0 ? '&user_id=' . $user_id : ''; ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Önceki
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($current_page < $total_pages): ?>
                    <a href="?page=<?php echo $current_page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($payment_method_filter) ? '&payment_method=' . urlencode($payment_method_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to=' . urlencode($date_to) : ''; ?><?php echo $user_id > 0 ? '&user_id=' . $user_id : ''; ?>" class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Sonraki
                    </a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include "admin_footer.php"; ?>