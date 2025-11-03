<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Yetki kontrolü
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['admin', 'manager', 'dealer', 'accountant'])) {
    header("Location: login.php");
    exit();
}

// Sayfalama için ayarlar
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 15;
$offset = ($current_page - 1) * $items_per_page;

// Filtreleme seçenekleri
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';
$assigned_user = isset($_GET['assigned_user']) ? (int)$_GET['assigned_user'] : 0; // Yeni atama filtresi

// Sorgu koşulları oluştur
$conditions = [];
$params = [];
$types = '';

// Rol tabanlı erişim kontrolü - Admin olmayanlar sadece kendilerine atanan başvuruları görebilir
if ($_SESSION['user_role'] != 'admin') {
    $conditions[] = "ca.assigned_to = ?";
    $params[] = $_SESSION['user_id'];
    $types .= 'i';
    
    // Sorgu JOIN kısmına company_assignments tablosunu ekleyelim
    $join_assignments = "INNER JOIN company_assignments ca ON cr.id = ca.registration_id AND ca.status = 'active'";
} else {
    // Admin için assignments tablosunu left join yapalım
    $join_assignments = "LEFT JOIN company_assignments ca ON cr.id = ca.registration_id AND ca.status = 'active'";
    
    // Admin için atanan kullanıcı filtresi
    if ($assigned_user > 0) {
        $conditions[] = "ca.assigned_to = ?";
        $params[] = $assigned_user;
        $types .= 'i';
    }
}

if (!empty($status_filter)) {
    $conditions[] = "cs.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $conditions[] = "(cr.first_name LIKE ? OR cr.last_name LIKE ? OR cd.company_name LIKE ? OR cr.id LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'ssss';
}

if (!empty($date_from)) {
    $conditions[] = "cr.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
    $types .= 's';
}

if (!empty($date_to)) {
    $conditions[] = "cr.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
    $types .= 's';
}

// Koşulları birleştir
$where_clause = '';
if (!empty($conditions)) {
    $where_clause = "WHERE " . implode(' AND ', $conditions);
}

// Toplam kayıt sayısını hesapla
$count_query = "SELECT COUNT(cr.id) as total 
                FROM company_registrations cr 
                LEFT JOIN company_details cd ON cr.id = cd.registration_id
                LEFT JOIN company_status cs ON cr.id = cs.registration_id
                $join_assignments
                $where_clause";

$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}

$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_items = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Başvuruları getir
$query = "SELECT cr.id, cr.first_name, cr.last_name, cr.phone, cr.created_at, cr.is_completed, 
                 cd.company_name, cd.company_type, cd.state, 
                 cs.status, cs.current_step,
                 ca.assigned_to,
                 CONCAT(u.first_name, ' ', u.last_name) as assigned_user_name,
                 u.role as assigned_user_role
          FROM company_registrations cr 
          LEFT JOIN company_details cd ON cr.id = cd.registration_id
          LEFT JOIN company_status cs ON cr.id = cs.registration_id
          $join_assignments
          LEFT JOIN users u ON ca.assigned_to = u.id
          $where_clause
          ORDER BY cr.created_at DESC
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
$applications = $result->fetch_all(MYSQLI_ASSOC);

// Admin için atama yapılabilecek kullanıcıları getir
if ($_SESSION['user_role'] == 'admin') {
    $users_query = "SELECT id, first_name, last_name, role 
                    FROM users 
                    WHERE (role = 'manager' OR role = 'dealer' OR role = 'accountant') 
                    AND status = 'active'
                    ORDER BY role, first_name";
    $users_result = $conn->query($users_query);
    $users_for_assign = $users_result->fetch_all(MYSQLI_ASSOC);
}

// Durum etiketleri ve renkleri
$statusColors = [
    'pending' => 'bg-yellow-100 text-yellow-800',
    'payment_required' => 'bg-orange-100 text-orange-800',
    'documents_required' => 'bg-purple-100 text-purple-800',
    'in_progress' => 'bg-blue-100 text-blue-800',
    'completed' => 'bg-green-100 text-green-800',
    'rejected' => 'bg-red-100 text-red-800',
    'cancelled' => 'bg-gray-100 text-gray-800'
];

$statusLabels = [
    'pending' => 'Belge Bekliyor',
    'payment_required' => 'Ödeme Bekliyor',
    'documents_required' => 'Belgeler İnceleniyor',
    'in_progress' => 'İşlemde',
    'completed' => 'Tamamlandı',
    'rejected' => 'Reddedildi',
    'cancelled' => 'İptal Edildi'
];

// Rol etiketleri ve renkleri
$roleColors = [
    'admin' => 'bg-purple-100 text-purple-800',
    'manager' => 'bg-indigo-100 text-indigo-800',
    'dealer' => 'bg-blue-100 text-blue-800',
    'accountant' => 'bg-green-100 text-green-800'
];

$roleLabels = [
    'admin' => 'Yönetici (Admin)',
    'manager' => 'Yönetici',
    'dealer' => 'Bayi',
    'accountant' => 'Muhasebeci'
];

// Şirket tipleri
$companyTypes = [
    'llc' => 'LLC',
    'c-corp' => 'C Corporation',
    'other' => 'Diğer'
];

// Eyaletler
$states = [
    'delaware' => 'Delaware',
    'wyoming' => 'Wyoming',
    'nevada' => 'Nevada',
    'new_york' => 'New York',
    'california' => 'California',
    'florida' => 'Florida',
    'texas' => 'Texas'
];

$pageTitle = "Başvurular";
include "header.php";

// Atama işlemi
if ($_SESSION['user_role'] == 'admin' && isset($_POST['assign_registration'])) {
    $registration_id = $_POST['registration_id'] ?? 0;
    $assigned_to = $_POST['assigned_to'] ?? 0;
    $notes = $_POST['assignment_notes'] ?? '';
    
    if ($registration_id > 0 && $assigned_to > 0) {
        // Eski atamaları iptal et
        $update_old_query = "UPDATE company_assignments SET status = 'cancelled' WHERE registration_id = ? AND status = 'active'";
        $update_old_stmt = $conn->prepare($update_old_query);
        $update_old_stmt->bind_param('i', $registration_id);
        $update_old_stmt->execute();
        
        // Yeni atama ekle
        $insert_query = "INSERT INTO company_assignments (registration_id, assigned_to, assigned_by, notes) VALUES (?, ?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_query);
        $insert_stmt->bind_param('iiis', $registration_id, $assigned_to, $_SESSION['user_id'], $notes);
        
        if ($insert_stmt->execute()) {
            echo '<div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4" role="alert">
                <strong class="font-bold">Başarılı!</strong>
                <span class="block sm:inline">Başvuru başarıyla atandı.</span>
            </div>';
        } else {
            echo '<div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4" role="alert">
                <strong class="font-bold">Hata!</strong>
                <span class="block sm:inline">Atama işlemi sırasında bir hata oluştu.</span>
            </div>';
        }
    }
}
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Başvurular</h1>
        <p class="text-gray-600">
            <?php if ($_SESSION['user_role'] == 'admin'): ?>
                Sistem üzerindeki tüm başvuruları görüntüleyin ve yönetin
            <?php else: ?>
                Size atanan başvuruları görüntüleyin ve yönetin
            <?php endif; ?>
        </p>
    </div>
    
    <!-- Filtreler -->
    <div class="mb-6 bg-white rounded-lg border border-gray-200 p-5 shadow-sm">
        <form action="" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-<?php echo $_SESSION['user_role'] == 'admin' ? '5' : '4'; ?> gap-4">
                <!-- Arama Kutusu -->
                <div>
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Hızlı Arama</label>
                    <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="İsim, şirket adı veya ID" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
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
                
                <!-- Admin için Atanmış Kullanıcı Filtresi -->
                <?php if ($_SESSION['user_role'] == 'admin'): ?>
                <div>
                    <label for="assigned_user" class="block text-sm font-medium text-gray-700 mb-1">Atanan Kullanıcı</label>
                    <select id="assigned_user" name="assigned_user" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                        <option value="0">Tümü</option>
                        <option value="-1" <?php echo $assigned_user === -1 ? 'selected' : ''; ?>>Atanmamış Başvurular</option>
                        <?php foreach ($users_for_assign as $user): ?>
                            <option value="<?php echo $user['id']; ?>" <?php echo $assigned_user === $user['id'] ? 'selected' : ''; ?>>
                                <?php 
                                    echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . ' (' . 
                                    ($roleLabels[$user['role']] ?? ucfirst($user['role'])) . ')'; 
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>
                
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
            
            <div class="flex justify-between items-center pt-2">
                <a href="admin_orders.php" class="text-sm text-gray-600 hover:text-gray-900">Filtreleri Temizle</a>
                <button type="submit" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
                    Filtrele
                </button>
            </div>
        </form>
    </div>
    
    <!-- Başvuru Tablosu -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if (count($applications) > 0): ?>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Müşteri</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Şirket</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Eyalet</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Türü</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarih</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                        <?php if ($_SESSION['user_role'] == 'admin'): ?>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Atanan</th>
                        <?php endif; ?>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php foreach ($applications as $app): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">
                            #<?php echo $app['id']; ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <div>
                                <p class="font-medium"><?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?></p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($app['phone']); ?></p>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php echo !empty($app['company_name']) ? htmlspecialchars($app['company_name']) : '—'; ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php 
                            echo isset($states[$app['state']]) ? 
                                $states[$app['state']] : 
                                (!empty($app['state']) ? ucfirst($app['state']) : '—'); 
                            ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php 
                            echo isset($companyTypes[$app['company_type']]) ? 
                                $companyTypes[$app['company_type']] : 
                                (!empty($app['company_type']) ? ucfirst($app['company_type']) : '—'); 
                            ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php echo date('d.m.Y', strtotime($app['created_at'])); ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php
                            $status = $app['status'] ?? 'pending';
                            $statusClass = isset($statusColors[$status]) ? $statusColors[$status] : 'bg-gray-100 text-gray-800';
                            $statusLabel = isset($statusLabels[$status]) ? $statusLabels[$status] : 'Beklemede';
                            ?>
                            <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium <?php echo $statusClass; ?>">
                                <?php echo $statusLabel; ?>
                            </span>
                        </td>
                        
                        <?php if ($_SESSION['user_role'] == 'admin'): ?>
                        <td class="px-4 py-3 text-sm">
                            <?php if (!empty($app['assigned_to'])): ?>
                                <?php 
                                $roleClass = isset($roleColors[$app['assigned_user_role']]) ? 
                                    $roleColors[$app['assigned_user_role']] : 
                                    'bg-gray-100 text-gray-800';
                                $roleText = $roleLabels[$app['assigned_user_role']] ?? ucfirst($app['assigned_user_role']);
                                ?>
                                <div class="flex flex-col">
                                    <span class="font-medium"><?php echo htmlspecialchars($app['assigned_user_name']); ?></span>
                                    <span class="inline-block whitespace-nowrap rounded-full px-2 py-0.5 text-xs mt-1 <?php echo $roleClass; ?>">
                                        <?php echo $roleText; ?>
                                    </span>
                                </div>
                            <?php else: ?>
                                <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium bg-gray-100 text-gray-800">
                                    Atanmamış
                                </span>
                            <?php endif; ?>
                        </td>
                        <?php endif; ?>
                        
                        <td class="px-4 py-3 text-sm font-medium">
                            <div class="flex items-center space-x-3">
                                <a href="admin_order_detail.php?id=<?php echo $app['id']; ?>" class="text-success-500 hover:text-success-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </a>
                                
                                <?php if ($_SESSION['user_role'] == 'admin'): ?>
                                <button type="button" class="text-blue-500 hover:text-blue-700 open-assign-modal" 
                                        data-id="<?php echo $app['id']; ?>"
                                        data-name="<?php echo htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?>"
                                        data-company="<?php echo htmlspecialchars($app['company_name'] ?? ''); ?>"
                                        data-assigned="<?php echo $app['assigned_to'] ?? 0; ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                    </svg>
                                </button>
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Başvuru bulunamadı</h3>
                <p class="text-gray-600 mb-6">Arama kriterlerinize uygun başvuru bulunamadı.</p>
                <a href="admin_orders.php" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-100 px-4 py-2 text-sm font-medium text-success-700 hover:bg-success-200 transition">Filtreleri Temizle</a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Sayfalama -->
        <?php if ($total_pages > 1): ?>
        <div class="px-4 py-3 bg-gray-50 border-t border-gray-200 sm:px-6">
            <nav class="flex items-center justify-between">
                <div class="hidden sm:block">
                    <p class="text-sm text-gray-700">
                        Toplam <span class="font-medium"><?php echo $total_items; ?></span> başvurudan 
                        <span class="font-medium"><?php echo min($offset + 1, $total_items); ?></span> - 
                        <span class="font-medium"><?php echo min($offset + $items_per_page, $total_items); ?></span> arası gösteriliyor
                    </p>
                </div>
                <div class="flex-1 flex justify-between sm:justify-end">
                    <?php if ($current_page > 1): ?>
                    <a href="?page=<?php echo $current_page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to=' . urlencode($date_to) : ''; ?><?php echo $assigned_user > 0 ? '&assigned_user=' . $assigned_user : ''; ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Önceki
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($current_page < $total_pages): ?>
                    <a href="?page=<?php echo $current_page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to=' . urlencode($date_to) : ''; ?><?php echo $assigned_user > 0 ? '&assigned_user=' . $assigned_user : ''; ?>" class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Sonraki
                    </a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($_SESSION['user_role'] == 'admin'): ?>
<!-- Atama Modal -->
<div id="assignModal" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div>
        <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
        <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
            <form action="" method="POST">
                <input type="hidden" name="registration_id" id="registration_id" value="">
                
                <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                    <div class="sm:flex sm:items-start">
                        <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-blue-100 sm:mx-0 sm:h-10 sm:w-10">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                        </div>
                        <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                            <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                Başvuruyu Ata
                            </h3>
                            <div class="mt-2">
                                <p class="text-sm text-gray-500" id="assign-description">
                                    Bu başvuruyu bir kullanıcıya atayın.
                                </p>
                                
                                <div class="mt-4">
                                    <label for="assigned_to" class="block text-sm font-medium text-gray-700">Atanacak Kullanıcı</label>
                                    <select id="assigned_to" name="assigned_to" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-success-500 focus:border-success-500 sm:text-sm rounded-md">
                                        <option value="">-- Kullanıcı Seçin --</option>
                                        <?php foreach ($users_for_assign as $user): ?>
                                        <option value="<?php echo $user['id']; ?>">
                                            <?php 
                                            $roleLabel = $roleLabels[$user['role']] ?? ucfirst($user['role']);
                                            echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']) . ' (' . $roleLabel . ')'; 
                                            ?>
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mt-4">
                                    <label for="assignment_notes" class="block text-sm font-medium text-gray-700">Atama Notu (Opsiyonel)</label>
                                    <textarea id="assignment_notes" name="assignment_notes" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring-success-500 sm:text-sm"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                    <button type="submit" name="assign_registration" class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-success-600 text-base font-medium text-white hover:bg-success-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-success-500 sm:ml-3 sm:w-auto sm:text-sm">
                        Ata
                    </button>
                    <button type="button" id="cancelAssign" class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-success-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                        İptal
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Atama Modal İşlemleri
const assignModal = document.getElementById('assignModal');
const assignButtons = document.querySelectorAll('.open-assign-modal');
const cancelAssignBtn = document.getElementById('cancelAssign');
const registrationIdInput = document.getElementById('registration_id');
const assignDescription = document.getElementById('assign-description');
const assignedToSelect = document.getElementById('assigned_to');

assignButtons.forEach(button => {
    button.addEventListener('click', () => {
        const id = button.getAttribute('data-id');
        const name = button.getAttribute('data-name');
        const company = button.getAttribute('data-company');
        const assigned = button.getAttribute('data-assigned');
        
        registrationIdInput.value = id;
        
        // Açıklama metnini güncelle
        let companyText = company ? ` (${company})` : '';
        assignDescription.textContent = `#${id} numaralı ${name}${companyText} başvurusunu bir kullanıcıya atayın.`;
        
        // Eğer daha önce atanmışsa, select'te seçili hale getir
        if (assigned && assigned != '0') {
            assignedToSelect.value = assigned;
        } else {
            assignedToSelect.value = '';
        }
        
        // Modalı göster
        assignModal.classList.remove('hidden');
    });
});

// Modalı kapat
cancelAssignBtn.addEventListener('click', () => {
    assignModal.classList.add('hidden');
});

// Arka plana tıklayınca da kapat
window.addEventListener('click', (e) => {
    if (e.target === assignModal) {
        assignModal.classList.add('hidden');
    }
});
</script>
<?php endif; ?>

<?php include "admin_footer.php"; ?>