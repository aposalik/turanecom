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
$priority_filter = isset($_GET['priority']) ? $_GET['priority'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$user_id = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;

// Sorgu koşulları oluştur
$conditions = [];
$params = [];
$types = '';

if (!empty($status_filter)) {
    $conditions[] = "st.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($priority_filter)) {
    $conditions[] = "st.priority = ?";
    $params[] = $priority_filter;
    $types .= 's';
}

if (!empty($category_filter)) {
    $conditions[] = "st.category = ?";
    $params[] = $category_filter;
    $types .= 's';
}

if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $conditions[] = "(st.subject LIKE ? OR st.message LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'sssss';
}

if (!empty($date_from)) {
    $conditions[] = "st.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
    $types .= 's';
}

if (!empty($date_to)) {
    $conditions[] = "st.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
    $types .= 's';
}

if ($user_id > 0) {
    $conditions[] = "st.user_id = ?";
    $params[] = $user_id;
    $types .= 'i';
}

// Koşulları birleştir
$where_clause = '';
if (!empty($conditions)) {
    $where_clause = "WHERE " . implode(' AND ', $conditions);
}

// Toplam kayıt sayısını hesapla
$count_query = "SELECT COUNT(st.id) as total 
                FROM support_tickets st 
                LEFT JOIN users u ON st.user_id = u.id
                $where_clause";

$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}

$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_items = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Destek taleplerini getir
$query = "SELECT st.*, u.first_name, u.last_name, u.email, u.status as user_status,
                 (SELECT COUNT(*) FROM support_replies WHERE ticket_id = st.id) as reply_count,
                 (SELECT COUNT(*) FROM support_replies WHERE ticket_id = st.id AND is_admin = 0) as user_reply_count,
                 (SELECT MAX(created_at) FROM support_replies WHERE ticket_id = st.id) as last_reply_date
          FROM support_tickets st 
          LEFT JOIN users u ON st.user_id = u.id
          $where_clause
          ORDER BY st.created_at DESC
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
$tickets = $result->fetch_all(MYSQLI_ASSOC);

// Durum etiketleri ve renkleri
$statusColors = [
    'open' => 'bg-green-100 text-green-800',
    'in_progress' => 'bg-blue-100 text-blue-800',
    'closed' => 'bg-gray-100 text-gray-800',
    'answered' => 'bg-purple-100 text-purple-800'
];

$statusLabels = [
    'open' => 'Açık',
    'in_progress' => 'İşlemde',
    'closed' => 'Kapalı',
    'answered' => 'Yanıtlandı'
];

// Öncelik etiketleri ve renkleri
$priorityColors = [
    'low' => 'bg-gray-100 text-gray-800',
    'medium' => 'bg-blue-100 text-blue-800',
    'high' => 'bg-orange-100 text-orange-800'
];

$priorityLabels = [
    'low' => 'Düşük',
    'medium' => 'Orta',
    'high' => 'Yüksek'
];

// Kategori etiketleri
$categoryLabels = [
    'technical' => 'Teknik',
    'billing' => 'Ödeme',
    'account' => 'Hesap',
    'other' => 'Diğer'
];

$pageTitle = "Destek Talepleri";
include "header.php";
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Destek Talepleri</h1>
        <p class="text-gray-600">Müşterilerin tüm destek taleplerini görüntüleyin ve yönetin</p>
    </div>
    
    <!-- Filtreler -->
    <div class="mb-6 bg-white rounded-lg border border-gray-200 p-5 shadow-sm">
        <form action="" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-6 gap-4">
                <!-- Arama Kutusu -->
                <div class="md:col-span-2">
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Hızlı Arama</label>
                    <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Konu, mesaj veya müşteri" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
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
                
                <!-- Öncelik Filtresi -->
                <div>
                    <label for="priority" class="block text-sm font-medium text-gray-700 mb-1">Öncelik</label>
                    <select id="priority" name="priority" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                        <option value="">Tümü</option>
                        <?php foreach ($priorityLabels as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $priority_filter === $key ? 'selected' : ''; ?>>
                                <?php echo $label; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Kategori Filtresi -->
                <div>
                    <label for="category" class="block text-sm font-medium text-gray-700 mb-1">Kategori</label>
                    <select id="category" name="category" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                        <option value="">Tümü</option>
                        <?php foreach ($categoryLabels as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $category_filter === $key ? 'selected' : ''; ?>>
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
                <a href="admin_tickets.php" class="text-sm text-gray-600 hover:text-gray-900">Filtreleri Temizle</a>
                <button type="submit" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
                    Filtrele
                </button>
            </div>
        </form>
    </div>
    
    <!-- Destek Talepleri İstatistikleri -->
    <div class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">
        <?php
        // Açık talep sayısı
        $openTicketsQuery = "SELECT COUNT(*) as count FROM support_tickets WHERE status = 'open'";
        $openTickets = $conn->query($openTicketsQuery)->fetch_assoc()['count'];
        
        // İşlemdeki talep sayısı
        $inProgressTicketsQuery = "SELECT COUNT(*) as count FROM support_tickets WHERE status = 'in_progress'";
        $inProgressTickets = $conn->query($inProgressTicketsQuery)->fetch_assoc()['count'];
        
        // Yanıtlanmış talep sayısı
        $answeredTicketsQuery = "SELECT COUNT(*) as count FROM support_tickets WHERE status = 'answered'";
        $answeredTickets = $conn->query($answeredTicketsQuery)->fetch_assoc()['count'];
        
        // Toplam talep sayısı
        $totalTicketsQuery = "SELECT COUNT(*) as count FROM support_tickets";
        $totalTickets = $conn->query($totalTicketsQuery)->fetch_assoc()['count'];
        ?>
        
        <!-- Açık Talepler -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center">
                <div class="mr-4 h-10 w-10 rounded-full bg-green-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Açık Talepler</p>
                    <p class="text-xl font-bold text-gray-900"><?php echo number_format($openTickets); ?></p>
                </div>
            </div>
        </div>
        
        <!-- İşlemdeki Talepler -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center">
                <div class="mr-4 h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">İşlemdeki Talepler</p>
                    <p class="text-xl font-bold text-gray-900"><?php echo number_format($inProgressTickets); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Yanıtlanan Talepler -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center">
                <div class="mr-4 h-10 w-10 rounded-full bg-purple-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-purple-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Yanıtlanan Talepler</p>
                    <p class="text-xl font-bold text-gray-900"><?php echo number_format($answeredTickets); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Toplam Talepler -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center">
                <div class="mr-4 h-10 w-10 rounded-full bg-gray-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Toplam Talepler</p>
                    <p class="text-xl font-bold text-gray-900"><?php echo number_format($totalTickets); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Destek Talepleri Tablosu -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if (count($tickets) > 0): ?>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Konu</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Müşteri</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarih</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Son Yanıt</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Öncelik</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($tickets as $ticket): ?>
                    <tr class="hover:bg-gray-50 <?php echo $ticket['user_reply_count'] > 0 && $ticket['status'] !== 'closed' ? 'bg-orange-50' : ''; ?>">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            #<?php echo $ticket['id']; ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <div class="truncate max-w-xs">
                                <?php echo htmlspecialchars($ticket['subject']); ?>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div>
                                <p class="text-gray-900">
                                    <a href="admin_customer_detail.php?id=<?php echo $ticket['user_id']; ?>" class="hover:text-success-600 font-medium">
                                        <?php echo htmlspecialchars($ticket['first_name'] . ' ' . $ticket['last_name']); ?>
                                    </a>
                                </p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($ticket['email']); ?></p>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php 
                            $category = isset($categoryLabels[$ticket['category']]) ? 
                                $categoryLabels[$ticket['category']] : 
                                ucfirst($ticket['category']); 
                            echo $category;
                            ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php echo date('d.m.Y H:i', strtotime($ticket['created_at'])); ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php if (!empty($ticket['last_reply_date'])): ?>
                            <span class="<?php echo $ticket['user_reply_count'] > 0 && $ticket['status'] !== 'closed' ? 'font-medium text-orange-600' : ''; ?>">
                                <?php echo date('d.m.Y H:i', strtotime($ticket['last_reply_date'])); ?>
                            </span>
                            <?php else: ?>
                            <span class="text-gray-500">Yanıt yok</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php
                            $status = $ticket['status'] ?? 'open';
                            $statusClass = isset($statusColors[$status]) ? $statusColors[$status] : 'bg-gray-100 text-gray-800';
                            $statusLabel = isset($statusLabels[$status]) ? $statusLabels[$status] : ucfirst($status);
                            ?>
                            <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium <?php echo $statusClass; ?>">
                                <?php echo $statusLabel; ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php
                            $priority = $ticket['priority'] ?? 'medium';
                            $priorityClass = isset($priorityColors[$priority]) ? $priorityColors[$priority] : 'bg-gray-100 text-gray-800';
                            $priorityLabel = isset($priorityLabels[$priority]) ? $priorityLabels[$priority] : ucfirst($priority);
                            ?>
                            <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium <?php echo $priorityClass; ?>">
                                <?php echo $priorityLabel; ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium">
                            <div class="flex items-center space-x-2">
                                <a href="admin_ticket_detail.php?id=<?php echo $ticket['id']; ?>" class="text-success-500 hover:text-success-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php else: ?>
            <div class="py-20 text-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 mx-auto text-gray-400 mb-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                </svg>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Destek talebi bulunamadı</h3>
                <p class="text-gray-600 mb-6">Arama kriterlerinize uygun destek talebi bulunamadı.</p>
                <a href="admin_tickets.php" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-100 px-4 py-2 text-sm font-medium text-success-700 hover:bg-success-200 transition">Filtreleri Temizle</a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Sayfalama -->
        <?php if ($total_pages > 1): ?>
        <div class="px-4 py-3 bg-gray-50 border-t border-gray-200 sm:px-6">
            <nav class="flex items-center justify-between">
                <div class="hidden sm:block">
                    <p class="text-sm text-gray-700">
                        Toplam <span class="font-medium"><?php echo $total_items; ?></span> destek talebinden 
                        <span class="font-medium"><?php echo min($offset + 1, $total_items); ?></span> - 
                        <span class="font-medium"><?php echo min($offset + $items_per_page, $total_items); ?></span> arası gösteriliyor
                    </p>
                </div>
                <div class="flex-1 flex justify-between sm:justify-end">
                    <?php if ($current_page > 1): ?>
                    <a href="?page=<?php echo $current_page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($priority_filter) ? '&priority=' . urlencode($priority_filter) : ''; ?><?php echo !empty($category_filter) ? '&category=' . urlencode($category_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to=' . urlencode($date_to) : ''; ?><?php echo $user_id > 0 ? '&user_id=' . $user_id : ''; ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Önceki
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($current_page < $total_pages): ?>
                    <a href="?page=<?php echo $current_page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($priority_filter) ? '&priority=' . urlencode($priority_filter) : ''; ?><?php echo !empty($category_filter) ? '&category=' . urlencode($category_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to=' . urlencode($date_to) : ''; ?><?php echo $user_id > 0 ? '&user_id=' . $user_id : ''; ?>" class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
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