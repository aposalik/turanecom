<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();



// Sayfalama için ayarlar
$current_page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$items_per_page = 20;
$offset = ($current_page - 1) * $items_per_page;

// Filtreleme seçenekleri
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$document_type = isset($_GET['document_type']) ? $_GET['document_type'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';
$date_from = isset($_GET['date_from']) ? $_GET['date_from'] : '';
$date_to = isset($_GET['date_to']) ? $_GET['date_to'] : '';

// Sorgu koşulları oluştur
$conditions = [];
$params = [];
$types = '';

if (!empty($status_filter)) {
    $conditions[] = "cd.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if (!empty($document_type)) {
    $conditions[] = "cd.document_type = ?";
    $params[] = $document_type;
    $types .= 's';
}

if (!empty($search)) {
    $search_term = '%' . $search . '%';
    $conditions[] = "(cd.document_name LIKE ? OR ca.company_name_1 LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= 'ssss';
}

if (!empty($date_from)) {
    $conditions[] = "cd.created_at >= ?";
    $params[] = $date_from . ' 00:00:00';
    $types .= 's';
}

if (!empty($date_to)) {
    $conditions[] = "cd.created_at <= ?";
    $params[] = $date_to . ' 23:59:59';
    $types .= 's';
}

// Koşulları birleştir
$where_clause = '';
if (!empty($conditions)) {
    $where_clause = "WHERE " . implode(' AND ', $conditions);
}

// Toplam kayıt sayısını hesapla
$count_query = "SELECT COUNT(cd.id) as total 
                FROM company_documents cd 
                LEFT JOIN company_applications ca ON cd.registration_id = ca.id
                LEFT JOIN users u ON ca.user_id = u.id
                $where_clause";

$count_stmt = $conn->prepare($count_query);

if (!empty($params)) {
    $count_stmt->bind_param($types, ...$params);
}

$count_stmt->execute();
$count_result = $count_stmt->get_result();
$total_items = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_items / $items_per_page);

// Belgeleri getir
$query = "SELECT cd.id, cd.document_name, cd.document_type, cd.status, cd.file_path, cd.file_type, cd.notes, cd.created_at, 
                 ca.id as registration_id, ca.company_name_1, 
                 u.first_name, u.last_name, u.email as customer_email, 
                 uploader.email as uploader_email, 
                 a.first_name as approver_first_name, a.last_name as approver_last_name
          FROM company_documents cd 
          LEFT JOIN company_applications ca ON cd.registration_id = ca.id
          LEFT JOIN users u ON ca.user_id = u.id
          LEFT JOIN users uploader ON cd.uploaded_by = uploader.id
          LEFT JOIN users a ON cd.approved_by = a.id
          $where_clause
          ORDER BY cd.created_at DESC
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
$documents = $result->fetch_all(MYSQLI_ASSOC);

// Durum etiketleri ve renkleri
$statusColors = [
    'pending' => 'bg-yellow-100 text-yellow-800',
    'approved' => 'bg-green-100 text-green-800',
    'rejected' => 'bg-red-100 text-red-800'
];

$statusLabels = [
    'pending' => 'İnceleniyor',
    'approved' => 'Onaylandı',
    'rejected' => 'Reddedildi'
];

// Belge türleri
$documentTypes = [
    'identity' => 'Kimlik Belgesi',
    'address_proof' => 'Adres Kanıtı',
    'company_formation' => 'Şirket Kuruluş',
    'tax' => 'Vergi Belgesi',
    'bank_info' => 'Banka Bilgileri',
    'other' => 'Diğer'
];

// Sayfa başlığı
$pageTitle = "Belgeler";
include "header.php";
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">Belgeler</h1>
        <p class="text-gray-600">Sistemdeki tüm belgeleri görüntüleyin ve yönetin</p>
    </div>
    
    <!-- Filtreler -->
    <div class="mb-6 bg-white rounded-lg border border-gray-200 p-5 shadow-sm">
        <form action="" method="GET" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <!-- Arama Kutusu -->
                <div>
                    <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Hızlı Arama</label>
                    <input type="text" id="search" name="search" value="<?php echo htmlspecialchars($search); ?>" placeholder="Belge adı veya müşteri" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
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
                
                <!-- Belge Türü Filtresi -->
                <div>
                    <label for="document_type" class="block text-sm font-medium text-gray-700 mb-1">Belge Türü</label>
                    <select id="document_type" name="document_type" class="w-full rounded-lg border border-gray-300 p-2 text-sm focus:border-success-300 focus:ring-0">
                        <option value="">Tümü</option>
                        <?php foreach ($documentTypes as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $document_type === $key ? 'selected' : ''; ?>>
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
            
            <div class="flex justify-between items-center pt-2">
                <a href="admin_documents.php" class="text-sm text-gray-600 hover:text-gray-900">Filtreleri Temizle</a>
                <button type="submit" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
                    Filtrele
                </button>
            </div>
        </form>
    </div>
    
    <!-- Özet İstatistikler -->
    <div class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">
        <?php
        // Bekleyen belgeler sayısı
        $pendingCountQuery = "SELECT COUNT(*) as count FROM company_documents WHERE status = 'pending'";
        $pendingCount = $conn->query($pendingCountQuery)->fetch_assoc()['count'];
        
        // Onaylanan belgeler sayısı
        $approvedCountQuery = "SELECT COUNT(*) as count FROM company_documents WHERE status = 'approved'";
        $approvedCount = $conn->query($approvedCountQuery)->fetch_assoc()['count'];
        
        // Reddedilen belgeler sayısı
        $rejectedCountQuery = "SELECT COUNT(*) as count FROM company_documents WHERE status = 'rejected'";
        $rejectedCount = $conn->query($rejectedCountQuery)->fetch_assoc()['count'];
        
        // Toplam belge sayısı
        $totalDocumentsQuery = "SELECT COUNT(*) as count FROM company_documents";
        $totalDocuments = $conn->query($totalDocumentsQuery)->fetch_assoc()['count'];
        ?>
        
        <!-- Bekleyen Belgeler -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center">
                <div class="mr-4 h-10 w-10 rounded-full bg-yellow-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-yellow-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Bekleyen Belgeler</p>
                    <p class="text-xl font-bold text-gray-900"><?php echo number_format($pendingCount); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Onaylanan Belgeler -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center">
                <div class="mr-4 h-10 w-10 rounded-full bg-green-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Onaylanan Belgeler</p>
                    <p class="text-xl font-bold text-gray-900"><?php echo number_format($approvedCount); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Reddedilen Belgeler -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center">
                <div class="mr-4 h-10 w-10 rounded-full bg-red-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Reddedilen Belgeler</p>
                    <p class="text-xl font-bold text-gray-900"><?php echo number_format($rejectedCount); ?></p>
                </div>
            </div>
        </div>
        
        <!-- Toplam Belgeler -->
        <div class="bg-white rounded-lg border border-gray-200 p-4 shadow-sm">
            <div class="flex items-center">
                <div class="mr-4 h-10 w-10 rounded-full bg-blue-100 flex items-center justify-center">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </div>
                <div>
                    <p class="text-sm font-medium text-gray-500">Toplam Belgeler</p>
                    <p class="text-xl font-bold text-gray-900"><?php echo number_format($totalDocuments); ?></p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Belge Tablosu -->
    <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <?php if (count($documents) > 0): ?>
            <table class="w-full table-auto">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Belge Adı</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Şirket</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Müşteri</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tür</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarih</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                <?php foreach ($documents as $document): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm">
                            <div class="flex items-center">
                                <?php
                                // Belge tipine göre icon seç
                                $fileExtension = pathinfo($document['file_path'], PATHINFO_EXTENSION);
                                $iconClass = 'text-gray-400';
                                
                                if (in_array(strtolower($fileExtension), ['pdf'])) {
                                    $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . ' mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>';
                                } elseif (in_array(strtolower($fileExtension), ['jpg', 'jpeg', 'png'])) {
                                    $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . ' mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>';
                                } elseif (in_array(strtolower($fileExtension), ['doc', 'docx'])) {
                                    $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . ' mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>';
                                } else {
                                    $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . ' mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>';
                                }
                                
                                echo $iconHtml;
                                ?>
                                <div>
                                    <p class="font-medium text-gray-900"><?php echo htmlspecialchars($document['document_name']); ?></p>
                                    <p class="text-xs text-gray-500"><?php echo strtoupper($fileExtension); ?> Dosyası</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div>
                                <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($document['company_name_1'] ?? 'N/A'); ?></p>
                                <p class="text-xs text-gray-500">Başvuru #<?php echo $document['registration_id']; ?></p>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <div>
                                <p class="text-gray-900">
                                    <a href="admin_customer_detail.php?id=<?php echo $document['registration_id']; ?>" class="hover:text-blue-600 font-medium">
                                        <?php echo htmlspecialchars(($document['first_name'] ?? '') . ' ' . ($document['last_name'] ?? '')); ?>
                                    </a>
                                </p>
                                <p class="text-xs text-gray-500"><?php echo htmlspecialchars($document['customer_email'] ?? ''); ?></p>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php 
                            $documentTypeLabel = isset($documentTypes[$document['document_type']]) ? 
                                $documentTypes[$document['document_type']] : 
                                ucfirst($document['document_type']); 
                            echo $documentTypeLabel;
                            ?>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-900">
                            <?php echo date('d.m.Y H:i', strtotime($document['created_at'])); ?>
                        </td>
                        <td class="px-4 py-3 text-sm">
                            <?php
                            $status = $document['status'] ?? 'pending';
                            $statusClass = isset($statusColors[$status]) ? $statusColors[$status] : 'bg-gray-100 text-gray-800';
                            $statusLabel = isset($statusLabels[$status]) ? $statusLabels[$status] : 'Beklemede';
                            ?>
                            <span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium <?php echo $statusClass; ?>">
                                <?php echo $statusLabel; ?>
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm font-medium">
                            <div class="flex items-center space-x-2">
                                <a href="../app/<?php echo htmlspecialchars($document['file_path']); ?>" target="_blank" class="text-blue-500 hover:text-blue-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </a>
                                
                                <?php if ($status === 'pending'): ?>
                                <button type="button" data-document-id="<?php echo $document['id']; ?>" data-document-name="<?php echo htmlspecialchars($document['document_name']); ?>" class="approve-document text-green-500 hover:text-green-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                </button>
                                
                                <button type="button" data-document-id="<?php echo $document['id']; ?>" data-document-name="<?php echo htmlspecialchars($document['document_name']); ?>" class="reject-document text-red-500 hover:text-red-700">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                                <?php endif; ?>
                                
                                <a href="admin_order_detail.php?id=<?php echo $document['registration_id']; ?>" class="text-purple-500 hover:text-purple-700" title="Başvuru Detayı">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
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
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <h3 class="text-xl font-bold text-gray-900 mb-2">Belge bulunamadı</h3>
                <p class="text-gray-600 mb-6">Arama kriterlerinize uygun belge bulunamadı.</p>
                <a href="admin_documents.php" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-100 px-4 py-2 text-sm font-medium text-success-700 hover:bg-success-200 transition">Filtreleri Temizle</a>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Sayfalama -->
        <?php if ($total_pages > 1): ?>
        <div class="px-4 py-3 bg-gray-50 border-t border-gray-200 sm:px-6">
            <nav class="flex items-center justify-between">
                <div class="hidden sm:block">
                    <p class="text-sm text-gray-700">
                        Toplam <span class="font-medium"><?php echo $total_items; ?></span> belgeden 
                        <span class="font-medium"><?php echo min($offset + 1, $total_items); ?></span> - 
                        <span class="font-medium"><?php echo min($offset + $items_per_page, $total_items); ?></span> arası gösteriliyor
                    </p>
                </div>
                <div class="flex-1 flex justify-between sm:justify-end">
                    <?php if ($current_page > 1): ?>
                    <a href="?page=<?php echo $current_page - 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($document_type) ? '&document_type=' . urlencode($document_type) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to=' . urlencode($date_to) : ''; ?>" class="relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Önceki
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($current_page < $total_pages): ?>
                    <a href="?page=<?php echo $current_page + 1; ?><?php echo !empty($search) ? '&search=' . urlencode($search) : ''; ?><?php echo !empty($status_filter) ? '&status=' . urlencode($status_filter) : ''; ?><?php echo !empty($document_type) ? '&document_type=' . urlencode($document_type) : ''; ?><?php echo !empty($date_from) ? '&date_from=' . urlencode($date_from) : ''; ?><?php echo !empty($date_to) ? '&date_to=' . urlencode($date_to) : ''; ?>" class="ml-3 relative inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                        Sonraki
                    </a>
                    <?php endif; ?>
                </div>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Belge Onaylama Modal -->
<div id="documentApproveModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg w-full max-w-md mx-4 md:mx-auto">
        <div class="flex justify-between items-center px-6 py-4 border-b">
            <h3 class="text-lg font-semibold text-gray-900">Belgeyi Onayla</h3>
            <button type="button" class="close-modal text-gray-400 hover:text-gray-500">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        
        <form action="document_status_update.php" method="POST" class="p-6">
            <input type="hidden" name="document_id" id="approve_document_id">
            <input type="hidden" name="status" value="approved">
            
            <div>
                <p class="text-gray-700 mb-4">
                    "<span id="approve_document_name" class="font-medium"></span>" belgesini onaylamak istediğinize emin misiniz?
                </p>
                
                <div>
                    <label for="approve_notes" class="block text-sm font-medium text-gray-700 mb-1">Notlar (Opsiyonel)</label>
                    <textarea id="approve_notes" name="notes" rows="2" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:border-success-300 focus:ring-0" placeholder="Belge ile ilgili notlar"></textarea>
                </div>
            </div>
            
            <div class="mt-6 flex justify-end space-x-3">
                <button type="button" class="close-modal px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-500">
                    İptal
                </button>
                <button type="submit" class="px-4 py-2 bg-success-500 text-white text-sm font-medium rounded-md hover:bg-success-600 focus:outline-none">
                    Onayla
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Belge Reddetme Modal -->
<div id="documentRejectModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg w-full max-w-md mx-4 md:mx-auto">
        <div class="flex justify-between items-center px-6 py-4 border-b">
            <h3 class="text-lg font-semibold text-gray-900">Belgeyi Reddet</h3>
            <button type="button" class="close-modal text-gray-400 hover:text-gray-500">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        
        <form action="document_status_update.php" method="POST" class="p-6">
            <input type="hidden" name="document_id" id="reject_document_id">
            <input type="hidden" name="status" value="rejected">
            
            <div>
                <p class="text-gray-700 mb-4">
                    "<span id="reject_document_name" class="font-medium"></span>" belgesini reddetmek istediğinize emin misiniz?
                </p>
                
                <div>
                    <label for="reject_notes" class="block text-sm font-medium text-gray-700 mb-1">Red Nedeni <span class="text-red-500">*</span></label>
                    <textarea id="reject_notes" name="notes" rows="3" required class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:border-success-300 focus:ring-0" placeholder="Belgenin reddedilme nedeni"></textarea>
                </div>
            </div>
            
            <div class="mt-6 flex justify-end space-x-3">
                <button type="button" class="close-modal px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-500">
                    İptal
                </button>
                <button type="submit" class="px-4 py-2 bg-red-500 text-white text-sm font-medium rounded-md hover:bg-red-600 focus:outline-none">
                    Reddet
                </button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Belge onaylama modal işlemleri
    const approveButtons = document.querySelectorAll('.approve-document');
    const approveModal = document.getElementById('documentApproveModal');
    const approveDocumentId = document.getElementById('approve_document_id');
    const approveDocumentName = document.getElementById('approve_document_name');
    
    approveButtons.forEach(button => {
        button.addEventListener('click', function() {
            approveDocumentId.value = this.getAttribute('data-document-id');
            approveDocumentName.textContent = this.getAttribute('data-document-name');
            approveModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        });
    });
    
    // Belge reddetme modal işlemleri
    const rejectButtons = document.querySelectorAll('.reject-document');
    const rejectModal = document.getElementById('documentRejectModal');
    const rejectDocumentId = document.getElementById('reject_document_id');
    const rejectDocumentName = document.getElementById('reject_document_name');
    
    rejectButtons.forEach(button => {
        button.addEventListener('click', function() {
            rejectDocumentId.value = this.getAttribute('data-document-id');
            rejectDocumentName.textContent = this.getAttribute('data-document-name');
            rejectModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        });
    });
    
    // Modalları kapatma
    const closeButtons = document.querySelectorAll('.close-modal');
    
    closeButtons.forEach(button => {
        button.addEventListener('click', function() {
            approveModal.classList.add('hidden');
            rejectModal.classList.add('hidden');
            document.body.style.overflow = '';
        });
    });
    
    // Modal dışına tıklama (sadece modal backdrop'una tıklanırsa)
    approveModal.addEventListener('click', function(event) {
        if (event.target === approveModal) {
            approveModal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    });
    
    rejectModal.addEventListener('click', function(event) {
        if (event.target === rejectModal) {
            rejectModal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    });
    
    // ESC tuşu ile kapatma
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            approveModal.classList.add('hidden');
            rejectModal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    });
});
</script>

<?php include "admin_footer.php"; ?>