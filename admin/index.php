<?php
// Veritabanı bağlantısı
require_once '../includes/db_connect.php';
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Kullanıcı rolüne göre erişim kontrolü
$allowedRoles = ['admin', 'manager', 'dealer'];
if (!in_array($_SESSION['user_role'], $allowedRoles)) {
    header("Location: unauthorized.php");
    exit();
}

// Filtreleme
$date_filter = $_GET['date'] ?? 'all';
$status_filter = $_GET['status'] ?? 'all';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

$date_condition = '';
if ($date_from && $date_to) {
    $date_condition = " AND ca.created_at BETWEEN '$date_from 00:00:00' AND '$date_to 23:59:59'";
} elseif ($date_filter === 'today') {
    $date_condition = " AND DATE(ca.created_at) = CURDATE()";
} elseif ($date_filter === 'week') {
    $date_condition = " AND ca.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
} elseif ($date_filter === 'month') {
    $date_condition = " AND ca.created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
}

$status_condition = '';
if ($status_filter !== 'all') {
    $status_condition = " AND ca.status = '$status_filter'";
}

// Rol bazlı istatistik ve içerik sorguları
switch ($_SESSION['user_role']) {
    case 'admin':
    case 'manager':
        // Tüm istatistikler ve genel dashboard
        $recentRegistrationsQuery = "SELECT ca.id, ca.company_name_1 as company_name, ca.status, ca.created_at, u.first_name, u.last_name
                               FROM company_applications ca
                               LEFT JOIN users u ON ca.user_id = u.id
                               WHERE 1=1 $date_condition $status_condition
                               ORDER BY ca.created_at DESC 
                               LIMIT 8";
        $result = $conn->query($recentRegistrationsQuery);
        $recentRegistrations = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

        // Onay bekleyen belgeleri getir
        $pendingDocumentsQuery = "SELECT rd.id, rd.document_name, rd.related_id as registration_id, rd.requested_at as created_at, u.first_name, u.last_name, ca.company_name_1 as company_name
                                 FROM requested_documents rd
                                 JOIN users u ON rd.user_id = u.id
                                 LEFT JOIN company_applications ca ON rd.related_id = ca.id
                                 WHERE rd.is_uploaded = 0 AND rd.related_type = 'company_application'
                                 ORDER BY rd.requested_at DESC
                                 LIMIT 5";
        $result = $conn->query($pendingDocumentsQuery);
        $pendingDocuments = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

        // Onay bekleyen ödemeleri getir  
        $pendingPaymentsQuery = "SELECT ca.id as registration_id, ca.final_amount as amount, ca.created_at, u.first_name, u.last_name, ca.company_name_1 as company_name
                                FROM company_applications ca
                                JOIN users u ON ca.user_id = u.id
                                WHERE ca.status = 'pending_payment'
                                ORDER BY ca.created_at DESC
                                LIMIT 5";
        $result = $conn->query($pendingPaymentsQuery);
        $pendingPayments = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];

        // İstatistikleri getir (filtrelenmiş)
        $totalRegistrationsQuery = "SELECT COUNT(*) as total FROM company_applications ca WHERE 1=1 $date_condition $status_condition";
        $result = $conn->query($totalRegistrationsQuery);
        $totalRegistrations = $result ? $result->fetch_assoc()['total'] : 0;

        $activeRegistrationsQuery = "SELECT COUNT(*) as total FROM company_applications ca
                                     WHERE ca.status IN ('pending_payment', 'paid', 'processing') $date_condition";
        $result = $conn->query($activeRegistrationsQuery);
        $activeRegistrations = $result ? $result->fetch_assoc()['total'] : 0;

        $totalPaymentsQuery = "SELECT COALESCE(SUM(ca.final_amount), 0) as total FROM company_applications ca
                               WHERE ca.status IN ('paid', 'processing', 'completed') $date_condition $status_condition";
        $result = $conn->query($totalPaymentsQuery);
        $totalPayments = $result->fetch_assoc()['total'] ?? 0;

        $totalPostsQuery = "SELECT COUNT(*) as total FROM blog_posts";
        $totalPosts = $conn->query($totalPostsQuery)->fetch_assoc()['total'] ?? 0;

        break;

    case 'dealer':
        $recentRegistrations = [];
        $pendingDocuments = [];
        $pendingPayments = [];
        $totalRegistrations = 0;
        $activeRegistrations = 0;
        $totalPayments = 0;
        $totalPosts = 0;
        break;
}

// Ortak değişkenler ve etiketler
$statusColors = [
    'draft' => 'bg-gray-100 text-gray-800',
    'pending_payment' => 'bg-yellow-100 text-yellow-800',
    'paid' => 'bg-green-100 text-green-800',
    'processing' => 'bg-blue-100 text-blue-800',
    'completed' => 'bg-green-100 text-green-800',
    'cancelled' => 'bg-red-100 text-red-800'
];

$statusLabels = [
    'draft' => 'Taslak',
    'pending_payment' => 'Ödeme Bekliyor',
    'paid' => 'Ödendi',
    'processing' => 'İşlemde',
    'completed' => 'Tamamlandı',
    'cancelled' => 'İptal'
];

$docTypeLabels = [
    'identity' => 'Kimlik Belgesi',
    'address_proof' => 'Adres Kanıtı',
    'company_formation' => 'Şirket Kuruluş',
    'tax' => 'Vergi Belgesi',
    'bank_info' => 'Banka Bilgileri',
    'other' => 'Diğer'
];

$pageTitle = "Kontrol Paneli";
include "header.php";
?>

<main class="w-full px-6 pb-6 pt-[40px] sm:pt-[56px] xl:px-12 xl:pb-12">
    <!-- Filtreler -->
    <div class="mb-6 rounded-xl border border-gray-200 bg-gradient-to-br from-white to-gray-50 p-6 shadow-lg">
        <div class="mb-4 flex items-center space-x-2">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gradient-to-br from-blue-500 to-blue-600">
                <svg class="h-4 w-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path></svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-900">Filtreler</h3>
        </div>
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
            <div class="relative">
                <label class="block text-xs font-medium text-gray-600 mb-1.5">Tarih Aralığı</label>
                <select name="date" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-200 hover:border-gray-400">
                    <option value="all" <?= $date_filter === 'all' ? 'selected' : '' ?>>Tüm Zamanlar</option>
                    <option value="today" <?= $date_filter === 'today' ? 'selected' : '' ?>>Bugün</option>
                    <option value="week" <?= $date_filter === 'week' ? 'selected' : '' ?>>Son 7 Gün</option>
                    <option value="month" <?= $date_filter === 'month' ? 'selected' : '' ?>>Son 30 Gün</option>
                </select>
            </div>
            <div class="relative">
                <label class="block text-xs font-medium text-gray-600 mb-1.5">Durum</label>
                <select name="status" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-200 hover:border-gray-400">
                    <option value="all" <?= $status_filter === 'all' ? 'selected' : '' ?>>Tüm Durumlar</option>
                    <option value="draft" <?= $status_filter === 'draft' ? 'selected' : '' ?>>Taslak</option>
                    <option value="pending_payment" <?= $status_filter === 'pending_payment' ? 'selected' : '' ?>>Ödeme Bekliyor</option>
                    <option value="paid" <?= $status_filter === 'paid' ? 'selected' : '' ?>>Ödendi</option>
                    <option value="processing" <?= $status_filter === 'processing' ? 'selected' : '' ?>>İşlemde</option>
                    <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>Tamamlandı</option>
                </select>
            </div>
            <div class="relative">
                <label class="block text-xs font-medium text-gray-600 mb-1.5">Başlangıç</label>
                <input type="date" name="date_from" value="<?= htmlspecialchars($date_from) ?>" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-200 hover:border-gray-400">
            </div>
            <div class="relative">
                <label class="block text-xs font-medium text-gray-600 mb-1.5">Bitiş</label>
                <input type="date" name="date_to" value="<?= htmlspecialchars($date_to) ?>" class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm text-gray-900 transition-all focus:border-blue-500 focus:ring-2 focus:ring-blue-200 hover:border-gray-400">
            </div>
            <div class="flex items-end space-x-2">
                <button type="submit" class="flex-1 rounded-lg bg-gradient-to-r from-blue-500 to-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-md transition-all hover:from-blue-600 hover:to-blue-700 hover:shadow-lg active:scale-95">
                    <span class="flex items-center justify-center space-x-1.5">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        <span>Ara</span>
                    </span>
                </button>
                <?php if ($date_filter !== 'all' || $status_filter !== 'all' || $date_from || $date_to): ?>
                <a href="index.php" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 transition-all hover:bg-gray-50 hover:border-gray-400 active:scale-95" title="Filtreleri Temizle">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path></svg>
                </a>
                <?php endif; ?>
            </div>
        </form>
    </div>
    
    <!-- İstatistik Kartları -->
    <div class="mb-6 grid grid-cols-1 gap-6 sm:grid-cols-2 xl:grid-cols-4">
        <!-- Toplam Başvuru Kartı -->
        <div class="rounded-lg bg-gradient-to-br from-blue-500 to-blue-600 p-6 text-white shadow-lg">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-white/20">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0ZM3 19.235v-.11a6.375 6.375 0 0 1 12.75 0v.109A12.318 12.318 0 0 1 9.374 21c-2.331 0-4.512-.645-6.374-1.766Z" />
                </svg>
            </div>
            <h3 class="text-3xl font-bold"><?php echo number_format($totalRegistrations); ?></h3>
            <p class="text-sm font-medium opacity-90">
                <?php 
                echo $_SESSION['user_role'] === 'dealer' ? 'Benim Başvurularım' : 'Toplam Başvuru'; 
                ?>
            </p>
        </div>
        
        <!-- Aktif Başvuru Kartı -->
        <div class="rounded-lg bg-gradient-to-br from-green-500 to-green-600 p-6 text-white shadow-lg">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-white/20">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </div>
            <h3 class="text-3xl font-bold"><?php echo number_format($activeRegistrations); ?></h3>
            <p class="text-sm font-medium opacity-90">
                <?php 
                echo $_SESSION['user_role'] === 'dealer' ? 'Devam Eden Başvurularım' : 'Aktif Başvuru'; 
                ?>
            </p>
        </div>
        
        <?php if ($_SESSION['user_role'] !== 'dealer'): ?>
        <!-- Toplam Ödeme Kartı -->
        <div class="rounded-lg bg-gradient-to-br from-purple-500 to-purple-600 p-6 text-white shadow-lg">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-white/20">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m-3-2.818.879.659c1.171.879 3.07.879 4.242 0 1.172-.879 1.172-2.303 0-3.182C13.536 12.219 12.768 12 12 12c-.725 0-1.45-.22-2.003-.659-1.106-.879-1.106-2.303 0-3.182s2.9-.879 4.006 0l.415.33M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </div>
            <h3 class="text-3xl font-bold">$<?php echo number_format($totalPayments, 2); ?></h3>
            <p class="text-sm font-medium opacity-90">Toplam Ödeme</p>
        </div>
        
        <!-- Blog Yazısı Kartı -->
        <div class="rounded-lg bg-gradient-to-br from-orange-500 to-orange-600 p-6 text-white shadow-lg">
            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl bg-white/20">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                </svg>
            </div>
            <h3 class="text-3xl font-bold"><?php echo number_format($totalPosts); ?></h3>
            <p class="text-sm font-medium opacity-90">Blog Yazısı</p>
        </div>
        <?php endif; ?>
    </div>
    
    <!-- Ana İçerik Bölümü -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Son Başvurular -->
        <div class="lg:col-span-2">
            <div class="rounded-lg border border-bgray-200 bg-white p-6 shadow-lg">
                <div class="flex items-center justify-between border-b border-bgray-200 pb-4">
                    <h4 class="text-lg font-semibold text-bgray-900">
                        <?php 
                        echo $_SESSION['user_role'] === 'dealer' ? 'Son Başvurularım' : 'Son Başvurular'; 
                        ?>
                    </h4>
                    <a href="admin_orders.php" class="text-sm font-medium text-success-500 hover:underline">Tümünü Gör</a>
                </div>
                
                <div class="mt-4 space-y-2">
                    <?php if (count($recentRegistrations) > 0): ?>
                        <?php foreach ($recentRegistrations as $registration): ?>
                        <a href="admin_order_detail.php?id=<?php echo $registration['id']; ?>" class="block group">
                            <div class="flex items-center justify-between p-3 bg-gray-50 hover:bg-blue-50 rounded-lg transition-all duration-200 border border-gray-200 hover:border-blue-300 hover:shadow-md cursor-pointer">
                                <div class="flex items-center space-x-3 flex-1">
                                    <div class="flex-shrink-0 w-10 h-10 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center text-white text-xs font-bold group-hover:scale-110 transition-transform">
                                        #<?php echo $registration['id']; ?>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-semibold text-gray-900 truncate group-hover:text-blue-600 transition-colors">
                                            <?php echo !empty($registration['company_name']) ? htmlspecialchars($registration['company_name']) : 'Şirket belirtilmemiş'; ?>
                                        </p>
                                        <p class="text-xs text-gray-500">
                                            <?php echo htmlspecialchars($registration['first_name'] . ' ' . $registration['last_name']); ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center space-x-2">
                                    <div class="text-right hidden sm:block">
                                        <p class="text-xs text-gray-500"><?php echo date('d.m.Y', strtotime($registration['created_at'])); ?></p>
                                    </div>
                                    <?php
                                    $status = $registration['status'] ?? 'pending';
                                    $statusClass = $statusColors[$status] ?? 'bg-gray-100 text-gray-800';
                                    $statusLabel = $statusLabels[$status] ?? 'Beklemede';
                                    ?>
                                    <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium <?php echo $statusClass; ?>">
                                        <?php echo $statusLabel; ?>
                                    </span>
                                    <div class="inline-flex items-center justify-center w-7 h-7 rounded-lg bg-blue-500 text-white group-hover:bg-blue-600 transition-colors">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                                    </div>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                    <div class="py-12 text-center">
                        <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        <p class="text-gray-500">
                            <?php 
                            echo $_SESSION['user_role'] === 'dealer' 
                                ? 'Henüz bir başvurunuz bulunmamaktadır.' 
                                : 'Henüz başvuru bulunmamaktadır.'; 
                            ?>
                        </p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Bekleyen İşlemler -->
        <div class="lg:col-span-1">
            <!-- Onay Bekleyen Belgeler -->
            <div class="mb-6 rounded-lg border border-bgray-200 bg-white p-6 shadow-lg">
                <div class="mb-4 flex items-center justify-between border-b border-bgray-200 pb-4">
                    <h4 class="text-lg font-semibold text-bgray-900">
                        <?php 
                        echo $_SESSION['user_role'] === 'dealer' 
                            ? 'Onay Bekleyen Belgelerim' 
                            : 'Onay Bekleyen Belgeler'; 
                        ?>
                    </h4>
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-red-50 text-xs font-medium text-red-500">
                        <?php 
                        echo count($pendingDocuments);
                        ?>
                    </span>
                </div>
                
                <?php if (count($pendingDocuments) > 0): ?>
                <div class="space-y-3">
                    <?php foreach ($pendingDocuments as $document): ?>
                    <a href="admin_order_detail.php?id=<?php echo $document['registration_id']; ?>" class="block">
                        <div class="flex items-start justify-between p-3 bg-orange-50 rounded-lg border border-orange-200 hover:bg-orange-100 hover:shadow-md transition cursor-pointer">
                            <div class="flex items-start space-x-3 flex-1">
                                <div class="flex-shrink-0 w-10 h-10 bg-orange-500 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h5 class="text-sm font-semibold text-gray-900 truncate">
                                        <?php echo !empty($document['company_name']) ? htmlspecialchars($document['company_name']) : 'Şirket belirtilmemiş'; ?>
                                    </h5>
                                    <p class="text-xs text-gray-600 mt-1">
                                        <?php echo htmlspecialchars($document['document_name']); ?>
                                    </p>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        <?php echo date('d.m.Y H:i', strtotime($document['created_at'])); ?>
                                    </p>
                                </div>
                            </div>
                            <div class="flex-shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-lg bg-orange-500 text-white">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="py-8 text-center">
                    <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <p class="text-sm text-gray-500">
                        <?php 
                        echo $_SESSION['user_role'] === 'dealer' 
                            ? 'Onay bekleyen belgeniz bulunmamaktadır.' 
                            : 'Onay bekleyen belge bulunmamaktadır.'; 
                        ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Onay Bekleyen Ödemeler -->
            <div class="rounded-lg border border-bgray-200 bg-white p-6 shadow-lg">
                <div class="mb-4 flex items-center justify-between border-b border-bgray-200 pb-4">
                    <h4 class="text-lg font-semibold text-bgray-900">
                        <?php 
                        echo $_SESSION['user_role'] === 'dealer' 
                            ? 'Onay Bekleyen Ödemelerim' 
                            : 'Onay Bekleyen Ödemeler'; 
                        ?>
                    </h4>
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-yellow-50 text-xs font-medium text-yellow-500">
                        <?php echo count($pendingPayments); ?>
                    </span>
                </div>
                
                <?php if (count($pendingPayments) > 0): ?>
                <div class="space-y-3">
                    <?php foreach ($pendingPayments as $payment): ?>
                    <a href="admin_order_detail.php?id=<?php echo $payment['registration_id']; ?>" class="block">
                        <div class="flex items-start justify-between p-3 bg-yellow-50 rounded-lg border border-yellow-200 hover:bg-yellow-100 hover:shadow-md transition cursor-pointer">
                            <div class="flex items-start space-x-3 flex-1">
                                <div class="flex-shrink-0 w-10 h-10 bg-yellow-500 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <h5 class="text-sm font-semibold text-gray-900 truncate">
                                        <?php echo !empty($payment['company_name']) ? htmlspecialchars($payment['company_name']) : 'Şirket belirtilmemiş'; ?>
                                    </h5>
                                    <p class="text-xs text-gray-600 mt-1 font-bold">
                                        $<?php echo number_format($payment['amount'], 2); ?>
                                    </p>
                                    <p class="text-xs text-gray-500 mt-0.5">
                                        <?php echo date('d.m.Y H:i', strtotime($payment['created_at'])); ?>
                                    </p>
                                </div>
                            </div>
                            <div class="flex-shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-lg bg-yellow-500 text-white">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="py-8 text-center">
                    <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <p class="text-sm text-gray-500">
                        <?php 
                        echo $_SESSION['user_role'] === 'dealer' 
                            ? 'Onay bekleyen ödemeniz bulunmamaktadır.' 
                            : 'Onay bekleyen ödeme bulunmamaktadır.'; 
                        ?>
                    </p>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<?php include "admin_footer.php"; ?>