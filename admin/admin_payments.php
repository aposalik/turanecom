<?php
// Veritabanı bağlantısı ve oturum kontrolü
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once '../includes/db_connect.php';
session_start();

// Sayfalama için ayarlar
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 12;
$offset = ($current_page - 1) * $items_per_page;

// Filtreleme seçenekleri
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$payment_method_filter = isset($_GET['payment_method']) ? $_GET['payment_method'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Sorgu koşulları oluştur
$conditions = [];
$params = [];
$types = '';

if (!empty($status_filter)) {
    $conditions[] = "t.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($payment_method_filter)) {
    $conditions[] = "t.payment_method = ?";
    $params[] = $payment_method_filter;
    $types .= 's';
}

if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $conditions[] = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'sss';
}

if (!empty($date_from)) {
    $conditions[] = "t.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
    $types .= 's';
}

if (!empty($date_to)) {
    $conditions[] = "t.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
    $types .= 's';
}

// Add receipt condition to filters
$conditions[] = "t.payment_details IS NOT NULL";
$conditions[] = "t.payment_details != ''";

// Koşulları birleştir
$where_clause = '';
if (!empty($conditions)) {
    $where_clause = "WHERE " . implode(' AND ', $conditions);
}

// Toplam kayıt sayısını hesapla
$count_query = "SELECT COUNT(t.id) as total 
                FROM transactions t 
                LEFT JOIN users u ON t.user_id = u.id
                $where_clause";

$count_stmt = $conn->prepare($count_query);
if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}
$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_items = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Ödemeleri getir - Only with receipts
$query = "SELECT t.*, 
                 u.first_name, u.last_name, u.email,
                 p.name as package_name,
                 ca.company_name_1, ca.company_type, ca.state_code
          FROM transactions t 
          LEFT JOIN users u ON t.user_id = u.id
          LEFT JOIN packages p ON t.package_id = p.id
          LEFT JOIN company_applications ca ON t.company_id = ca.id
          $where_clause
          ORDER BY t.created_at DESC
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

// Get receipt info and filter only those with receipts
$filtered_payments = [];
foreach ($payments as $payment) {
    if (!empty($payment['payment_details'])) {
        $details = @json_decode($payment['payment_details'], true);
        if ($details && is_array($details)) {
            $receipt = $details['receipt_path'] ?? $details['receipt'] ?? $details['receipt_url'] ?? null;
            if (!empty($receipt)) {
                $payment['receipt_path'] = $receipt;
                $filtered_payments[] = $payment;
            }
        }
    }
}
$payments = $filtered_payments;

// Toplam ödeme tutarları
$total_payments_query = "SELECT 
                            COALESCE(SUM(CASE WHEN status = 'completed' THEN amount ELSE 0 END), 0) as total_completed,
                            COALESCE(SUM(CASE WHEN status = 'pending' THEN amount ELSE 0 END), 0) as total_pending,
                            COALESCE(SUM(CASE WHEN status = 'processing' THEN amount ELSE 0 END), 0) as total_processing,
                            COUNT(*) as total_count
                         FROM transactions";
$total_result = $conn->query($total_payments_query);
$total_payments = $total_result ? $total_result->fetch_assoc() : ['total_completed' => 0, 'total_pending' => 0, 'total_processing' => 0, 'total_count' => 0];

$pageTitle = "Ödemeler";
include "header.php";
?>

<style>
@keyframes slideIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}
.payment-card {
    animation: slideIn 0.3s ease-out;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}
.payment-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
}
.stat-card {
    background: linear-gradient(135deg, var(--tw-gradient-stops));
    transition: all 0.3s ease;
}
.stat-card:hover {
    transform: scale(1.02);
}
</style>

<div class="p-6 bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">
    <!-- Sayfa Başlığı -->
    <div class="mb-8">
        <h1 class="text-3xl font-bold text-gray-900 mb-2">💳 Ödeme Yönetimi</h1>
        <p class="text-gray-600">Tüm müşteri ödemelerini görüntüleyin ve yönetin</p>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if (isset($_SESSION['success_message'])): ?>
    <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 rounded-lg">
        <div class="flex items-center">
            <svg class="w-6 h-6 text-green-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-green-800 font-semibold"><?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?></p>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
    <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded-lg">
        <div class="flex items-center">
            <svg class="w-6 h-6 text-red-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-red-800 font-semibold"><?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?></p>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Ödeme İstatistikleri -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
        <div class="stat-card from-green-400 to-green-600 rounded-2xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-green-100 text-sm font-medium mb-1">Tamamlanan</p>
                    <p class="text-3xl font-bold">$<?php echo number_format($total_payments['total_completed'], 0); ?></p>
                    <p class="text-green-100 text-xs mt-2">✓ Başarılı ödemeler</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card from-yellow-400 to-yellow-600 rounded-2xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-yellow-100 text-sm font-medium mb-1">Bekleyen</p>
                    <p class="text-3xl font-bold">$<?php echo number_format($total_payments['total_pending'], 0); ?></p>
                    <p class="text-yellow-100 text-xs mt-2">⏳ Onay bekliyor</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card from-blue-400 to-blue-600 rounded-2xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-blue-100 text-sm font-medium mb-1">İşleniyor</p>
                    <p class="text-3xl font-bold">$<?php echo number_format($total_payments['total_processing'], 0); ?></p>
                    <p class="text-blue-100 text-xs mt-2">🔄 Süreçte</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                    </svg>
                </div>
            </div>
        </div>
        
        <div class="stat-card from-purple-400 to-purple-600 rounded-2xl p-6 text-white shadow-lg">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-purple-100 text-sm font-medium mb-1">Toplam İşlem</p>
                    <p class="text-3xl font-bold"><?php echo number_format($total_payments['total_count']); ?></p>
                    <p class="text-purple-100 text-xs mt-2">📊 Tüm ödemeler</p>
                </div>
                <div class="bg-white bg-opacity-20 rounded-full p-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
                    </svg>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Filtreler -->
    <div class="bg-white rounded-2xl shadow-lg p-6 mb-8 border border-gray-200">
        <form action="" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div class="md:col-span-2">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">🔍 Hızlı Arama</label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Şirket, müşteri veya email..." class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">📊 Durum</label>
                    <select name="status" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                        <option value="">Tümü</option>
                        <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Beklemede</option>
                        <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>İşleniyor</option>
                        <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Tamamlandı</option>
                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>İptal</option>
                    </select>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">📅 Başlangıç</label>
                    <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2">📅 Bitiş</label>
                    <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all">
                </div>
            </div>
            
            <div class="flex justify-between items-center pt-2">
                <a href="admin_payments.php" class="text-sm text-gray-600 hover:text-gray-900 font-medium transition-colors">🔄 Filtreleri Temizle</a>
                <button type="submit" class="px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-xl hover:from-blue-700 hover:to-blue-800 transition-all shadow-lg hover:shadow-xl font-semibold">
                    Filtrele
                </button>
            </div>
        </form>
    </div>
    
    <!-- Ödeme Kartları -->
    <?php if (count($payments) > 0): ?>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        <?php foreach ($payments as $index => $payment): 
            $statusColors = [
                'pending' => 'bg-yellow-100 text-yellow-800 border-yellow-300',
                'processing' => 'bg-blue-100 text-blue-800 border-blue-300',
                'completed' => 'bg-green-100 text-green-800 border-green-300',
                'cancelled' => 'bg-red-100 text-red-800 border-red-300',
                'failed' => 'bg-gray-100 text-gray-800 border-gray-300'
            ];
            $statusIcons = [
                'pending' => '⏳',
                'processing' => '🔄',
                'completed' => '✅',
                'cancelled' => '❌',
                'failed' => '⚠️'
            ];
            $statusLabels = [
                'pending' => 'Beklemede',
                'processing' => 'İşleniyor',
                'completed' => 'Tamamlandı',
                'cancelled' => 'İptal',
                'failed' => 'Başarısız'
            ];
            $status = $payment['status'] ?? 'pending';
        ?>
        <div class="payment-card bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-200" style="animation-delay: <?php echo $index * 0.05; ?>s">
            <!-- Üst Kısım - Şirket Bilgisi -->
            <div class="bg-gradient-to-r from-indigo-500 to-purple-600 p-6 text-white">
                <div class="flex items-start justify-between mb-3">
                    <div class="flex-1">
                        <h3 class="text-lg font-bold mb-1 truncate"><?php 
                            echo !empty($payment['company_name_1']) ? htmlspecialchars($payment['company_name_1']) : 'Şirket Bilgisi Yok'; 
                        ?></h3>
                        <p class="text-indigo-100 text-sm">
                            <?php echo htmlspecialchars(strtoupper($payment['company_type'] ?? 'LLC')); ?> • 
                            <?php echo htmlspecialchars($payment['state_code'] ?? 'DE'); ?>
                        </p>
                    </div>
                    <div class="bg-white bg-opacity-20 rounded-full p-2">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>
                    </div>
                </div>
                <div class="flex items-center text-indigo-100 text-sm">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                    </svg>
                    <?php echo htmlspecialchars(($payment['first_name'] ?? '') . ' ' . ($payment['last_name'] ?? '')); ?>
                </div>
            </div>
            
            <!-- Orta Kısım - Ödeme Detayları -->
            <div class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <p class="text-gray-500 text-xs mb-1">Tutar</p>
                        <p class="text-3xl font-bold text-gray-900"><?php echo $payment['currency']; ?> <?php echo number_format($payment['amount'], 2); ?></p>
                    </div>
                    <div class="text-right">
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold border <?php echo $statusColors[$status]; ?>">
                            <?php echo $statusIcons[$status]; ?> <?php echo $statusLabels[$status]; ?>
                        </span>
                    </div>
                </div>
                
                <div class="space-y-3 mb-4">
                    <div class="flex items-center text-sm">
                        <svg class="w-4 h-4 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                        </svg>
                        <span class="text-gray-600"><?php echo htmlspecialchars($payment['package_name'] ?? 'Paket Bilgisi Yok'); ?></span>
                    </div>
                    
                    <div class="flex items-center text-sm">
                        <svg class="w-4 h-4 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        <span class="text-gray-600"><?php echo date('d.m.Y H:i', strtotime($payment['created_at'])); ?></span>
                    </div>
                    
                    <div class="flex items-center text-sm">
                        <svg class="w-4 h-4 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
                        </svg>
                        <span class="text-gray-600 truncate"><?php echo htmlspecialchars($payment['email'] ?? 'N/A'); ?></span>
                    </div>
                </div>
                
                <!-- İşlem Numarası -->
                <?php if (!empty($payment['id'])): ?>
                <div class="bg-gray-50 rounded-lg p-3 mb-4">
                    <p class="text-xs text-gray-500 mb-1">İşlem No</p>
                    <p class="text-sm font-mono font-semibold text-gray-700">TRN<?php echo date('Y', strtotime($payment['created_at'])); ?><?php echo str_pad($payment['id'], 6, '0', STR_PAD_LEFT); ?></p>
                </div>
                <?php endif; ?>
                
                <!-- Dekont Bilgisi -->
                <?php if (!empty($payment['receipt_path'])): ?>
                <div class="bg-blue-50 rounded-lg p-3 mb-4 border border-blue-200">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 text-blue-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <p class="text-xs font-semibold text-blue-800">📎 Dekont Yüklendi</p>
                        </div>
                        <a href="../app/<?php echo htmlspecialchars($payment['receipt_path']); ?>" target="_blank" class="text-blue-600 hover:text-blue-800">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                            </svg>
                        </a>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Aksiyon Butonları -->
                <div class="grid grid-cols-2 gap-2">
                    <a href="admin_order_detail.php?id=<?php echo $payment['company_id']; ?>" class="bg-gradient-to-r from-blue-500 to-blue-600 text-white px-3 py-2 rounded-lg hover:from-blue-600 hover:to-blue-700 transition-all text-center text-xs font-semibold shadow-md hover:shadow-lg">
                        📄 Detay
                    </a>
                    <?php if (!empty($payment['receipt_path'])): ?>
                    <a href="../app/<?php echo htmlspecialchars($payment['receipt_path']); ?>" target="_blank" class="bg-gradient-to-r from-purple-500 to-purple-600 text-white px-3 py-2 rounded-lg hover:from-purple-600 hover:to-purple-700 transition-all text-center text-xs font-semibold shadow-md hover:shadow-lg">
                        📥 İndir
                    </a>
                    <?php endif; ?>
                    <?php if ($status === 'pending'): ?>
                    <button onclick="approvePayment(<?php echo $payment['id']; ?>)" class="bg-gradient-to-r from-green-500 to-green-600 text-white px-3 py-2 rounded-lg hover:from-green-600 hover:to-green-700 transition-all text-center text-xs font-semibold shadow-md hover:shadow-lg">
                        ✓ Onayla
                    </button>
                    <button onclick="rejectPayment(<?php echo $payment['id']; ?>)" class="bg-gradient-to-r from-red-500 to-red-600 text-white px-3 py-2 rounded-lg hover:from-red-600 hover:to-red-700 transition-all text-center text-xs font-semibold shadow-md hover:shadow-lg">
                        ✗ Reddet
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Sayfalama -->
    <?php if ($total_pages > 1): ?>
    <div class="bg-white rounded-2xl shadow-lg p-6 border border-gray-200">
        <nav class="flex items-center justify-between">
            <div class="hidden sm:block">
                <p class="text-sm text-gray-700">
                    Toplam <span class="font-semibold text-blue-600"><?php echo $total_items; ?></span> ödemeden 
                    <span class="font-semibold text-blue-600"><?php echo min($offset + 1, $total_items); ?></span> - 
                    <span class="font-semibold text-blue-600"><?php echo min($offset + $items_per_page, $total_items); ?></span> arası gösteriliyor
                </p>
            </div>
            <div class="flex gap-2">
                <?php if ($current_page > 1): ?>
                <a href="?page=<?php echo $current_page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to=' . urlencode($date_to) : ''; ?>" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-all">
                    ← Önceki
                </a>
                <?php endif; ?>
                
                <?php if ($current_page < $total_pages): ?>
                <a href="?page=<?php echo $current_page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to=' . urlencode($date_to) : ''; ?>" class="px-4 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 transition-all">
                    Sonraki →
                </a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
    <?php endif; ?>
    
    <?php else: ?>
    <!-- Boş Durum -->
    <div class="bg-white rounded-2xl shadow-lg p-20 text-center border border-gray-200">
        <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-blue-100 to-purple-100 rounded-full mb-6">
            <svg class="w-10 h-10 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <h3 class="text-2xl font-bold text-gray-900 mb-2">Ödeme Bulunamadı</h3>
        <p class="text-gray-600 mb-6">Arama kriterlerinize uygun ödeme bulunamadı.</p>
        <a href="admin_payments.php" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white rounded-xl hover:from-blue-700 hover:to-blue-800 transition-all shadow-lg hover:shadow-xl font-semibold">
            🔄 Filtreleri Temizle
        </a>
    </div>
    <?php endif; ?>
</div>

<script>
function approvePayment(paymentId) {
    if (confirm('Bu ödemeyi onaylamak istediğinize emin misiniz?')) {
        window.location.href = 'admin_payment_approve.php?id=' + paymentId;
    }
}

function rejectPayment(paymentId) {
    const reason = prompt('Ödeme red nedeni:');
    if (reason) {
        window.location.href = 'admin_payment_reject.php?id=' + paymentId + '&reason=' + encodeURIComponent(reason);
    }
}
</script>

<?php include "admin_footer.php"; ?>
