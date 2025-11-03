<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// ID kontrolü
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: admin_customers.php");
    exit();
}

$customerId = (int)$_GET['id'];

// Müşteri bilgilerini getir
$query = "SELECT * FROM users WHERE id = ? AND role = 'customer'";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $customerId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: admin_customers.php");
    exit();
}

$customer = $result->fetch_assoc();

// Müşterinin başvurularını getir
$applications_query = "SELECT cr.id, cr.first_name, cr.last_name, cr.created_at, cd.company_name, cs.status, cs.current_step
                      FROM company_registrations cr 
                      LEFT JOIN company_details cd ON cr.id = cd.registration_id
                      LEFT JOIN company_status cs ON cr.id = cs.registration_id
                      WHERE cr.user_id = ?
                      ORDER BY cr.created_at DESC";
$applications_stmt = $conn->prepare($applications_query);
$applications_stmt->bind_param("i", $customerId);
$applications_stmt->execute();
$applications_result = $applications_stmt->get_result();
$applications = $applications_result->fetch_all(MYSQLI_ASSOC);

// Müşterinin belgelerini getir
$documents_query = "SELECT cd.id, cd.document_name, cd.document_type, cd.status, cd.created_at, cd.file_path, cr.id AS registration_id
                   FROM company_documents cd
                   JOIN company_registrations cr ON cd.registration_id = cr.id
                   WHERE cr.user_id = ?
                   ORDER BY cd.created_at DESC";
$documents_stmt = $conn->prepare($documents_query);
$documents_stmt->bind_param("i", $customerId);
$documents_stmt->execute();
$documents_result = $documents_stmt->get_result();
$documents = $documents_result->fetch_all(MYSQLI_ASSOC);

// Müşterinin ödemelerini getir
$payments_query = "SELECT cp.id, cp.amount, cp.status, cp.payment_method, cp.created_at, cr.id AS registration_id
                  FROM company_payments cp
                  JOIN company_registrations cr ON cp.registration_id = cr.id
                  WHERE cr.user_id = ?
                  ORDER BY cp.created_at DESC";
$payments_stmt = $conn->prepare($payments_query);
$payments_stmt->bind_param("i", $customerId);
$payments_stmt->execute();
$payments_result = $payments_stmt->get_result();
$payments = $payments_result->fetch_all(MYSQLI_ASSOC);

// Müşterinin adreslerini getir
$addresses_query = "SELECT ca.*, cr.id AS registration_id, cd.company_name
                  FROM company_addresses ca
                  JOIN company_registrations cr ON ca.registration_id = cr.id
                  LEFT JOIN company_details cd ON cr.id = cd.registration_id
                  WHERE cr.user_id = ?
                  ORDER BY ca.created_at DESC";
$addresses_stmt = $conn->prepare($addresses_query);
$addresses_stmt->bind_param("i", $customerId);
$addresses_stmt->execute();
$addresses_result = $addresses_stmt->get_result();
$addresses = $addresses_result->fetch_all(MYSQLI_ASSOC);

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

// Müşteri durumu
$customerStatusColors = [
    'active' => 'bg-green-100 text-green-800',
    'inactive' => 'bg-yellow-100 text-yellow-800',
    'suspended' => 'bg-red-100 text-red-800'
];

$customerStatusLabels = [
    'active' => 'Aktif',
    'inactive' => 'Pasif',
    'suspended' => 'Askıya Alınmış'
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

// Belge durumları
$documentStatusColors = [
    'pending' => 'bg-yellow-100 text-yellow-800',
    'approved' => 'bg-green-100 text-green-800',
    'rejected' => 'bg-red-100 text-red-800'
];

$documentStatusLabels = [
    'pending' => 'İnceleniyor',
    'approved' => 'Onaylandı',
    'rejected' => 'Reddedildi'
];

// Ödeme durumları
$paymentStatusColors = [
    'pending' => 'bg-yellow-100 text-yellow-800',
    'completed' => 'bg-green-100 text-green-800',
    'failed' => 'bg-red-100 text-red-800',
    'refunded' => 'bg-gray-100 text-gray-800'
];

$paymentStatusLabels = [
    'pending' => 'Beklemede',
    'completed' => 'Tamamlandı',
    'failed' => 'Başarısız',
    'refunded' => 'İade Edildi'
];

// Adres türleri
$addressTypes = [
    'business' => 'İş Adresi',
    'registered_agent' => 'Kayıtlı Temsilci',
    'mailing' => 'Posta Adresi',
    'billing' => 'Fatura Adresi',
    'virtual' => 'Sanal Ofis',
    'mail_forwarding' => 'Posta Yönlendirme'
];

// Adres durumları
$addressStatusColors = [
    'active' => 'bg-green-100 text-green-800',
    'pending' => 'bg-yellow-100 text-yellow-800',
    'expired' => 'bg-red-100 text-red-800',
    'suspended' => 'bg-gray-100 text-gray-800'
];

$addressStatusLabels = [
    'active' => 'Aktif',
    'pending' => 'Beklemede',
    'expired' => 'Süresi Doldu',
    'suspended' => 'Askıya Alındı'
];

$pageTitle = "Müşteri Detayı: " . $customer['first_name'] . " " . $customer['last_name'];
include "header.php";
?>

<div class="p-6">
    <!-- Üst Başlık ve Geri Butonu -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center">
            <a href="admin_customers.php" class="mr-4 inline-flex items-center justify-center rounded-full bg-bgray-100 p-2 hover:bg-bgray-200">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 12H5M12 19l-7-7 7-7"></path>
                </svg>
            </a>
            <div>
                <h2 class="text-2xl font-bold text-bgray-900"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></h2>
                <p class="text-sm font-medium text-bgray-600">Müşteri #<?php echo $customer['id']; ?> | Kayıt Tarihi: <?php echo date('d.m.Y', strtotime($customer['created_at'])); ?></p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <a href="admin_customer_edit.php?id=<?php echo $customer['id']; ?>" class="inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 transition duration-150">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-2">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                </svg>
                Düzenle
            </a>
          
        </div>
    </div>
    
    <!-- Mesajlar -->
    <?php if (isset($_SESSION['success'])): ?>
    <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded">
        <p><?php echo $_SESSION['success']; ?></p>
    </div>
    <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error'])): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
        <p><?php echo $_SESSION['error']; ?></p>
    </div>
    <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    <!-- Müşteri Bilgileri ve İstatistikler -->
    <div class="mb-6 grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Kişisel Bilgiler Kartı -->
        <div class="bg-white rounded-lg border border-gray-200 p-6 shadow-sm">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Kişisel Bilgiler</h3>
            
            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <dt class="text-sm font-medium text-gray-500">Durum</dt>
                    <dd class="text-sm">
                        <?php
                        $status = $customer['status'] ?? 'inactive';
                        $statusClass = isset($customerStatusColors[$status]) ? $customerStatusColors[$status] : 'bg-gray-100 text-gray-800';
                        $statusLabel = isset($customerStatusLabels[$status]) ? $customerStatusLabels[$status] : 'Belirtilmemiş';
                        ?>
                        <span class="inline-block rounded-full px-2.5 py-1 text-xs font-medium <?php echo $statusClass; ?>">
                            <?php echo $statusLabel; ?>
                        </span>
                    </dd>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <dt class="text-sm font-medium text-gray-500">Ad</dt>
                    <dd class="text-sm text-gray-900"><?php echo htmlspecialchars($customer['first_name']); ?></dd>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <dt class="text-sm font-medium text-gray-500">Soyad</dt>
                    <dd class="text-sm text-gray-900"><?php echo htmlspecialchars($customer['last_name']); ?></dd>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <dt class="text-sm font-medium text-gray-500">E-posta</dt>
                    <dd class="text-sm text-gray-900"><?php echo htmlspecialchars($customer['email']); ?></dd>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <dt class="text-sm font-medium text-gray-500">Telefon</dt>
                    <dd class="text-sm text-gray-900"><?php echo !empty($customer['phone']) ? htmlspecialchars($customer['phone']) : '—'; ?></dd>
                </div>
                
                <?php if (!empty($customer['username'])): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <dt class="text-sm font-medium text-gray-500">Kullanıcı Adı</dt>
                    <dd class="text-sm text-gray-900"><?php echo htmlspecialchars($customer['username']); ?></dd>
                </div>
                <?php endif; ?>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <dt class="text-sm font-medium text-gray-500">Adres</dt>
                    <dd class="text-sm text-gray-900">
                        <?php 
                        $address = [];
                        if (!empty($customer['address'])) $address[] = htmlspecialchars($customer['address']);
                        if (!empty($customer['city'])) $address[] = htmlspecialchars($customer['city']);
                        if (!empty($customer['state'])) $address[] = htmlspecialchars($customer['state']);
                        if (!empty($customer['zip_code'])) $address[] = htmlspecialchars($customer['zip_code']);
                        if (!empty($customer['country'])) $address[] = htmlspecialchars($customer['country']);
                        
                        echo !empty($address) ? implode(', ', $address) : '—';
                        ?>
                    </dd>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <dt class="text-sm font-medium text-gray-500">Kayıt Tarihi</dt>
                    <dd class="text-sm text-gray-900"><?php echo date('d.m.Y H:i', strtotime($customer['created_at'])); ?></dd>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <dt class="text-sm font-medium text-gray-500">Son Giriş</dt>
                    <dd class="text-sm text-gray-900">
                        <?php echo !empty($customer['last_login']) ? date('d.m.Y H:i', strtotime($customer['last_login'])) : '—'; ?>
                    </dd>
                </div>
            </div>
        </div>
        
        <!-- İstatistikler ve Diğer Bilgiler -->
        <div class="grid grid-cols-1 gap-6">
            <!-- İstatistikler Kartı -->
            <div class="bg-white rounded-lg border border-gray-200 p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">İstatistikler</h3>
                
                <div class="grid grid-cols-2 gap-6">
                    <!-- Başvuru Sayısı -->
                    <div class="bg-indigo-50 rounded-lg p-4">
                        <h4 class="text-xs font-medium text-indigo-600 uppercase tracking-wide mb-2">Başvurular</h4>
                        <p class="text-2xl font-bold text-indigo-900"><?php echo count($applications); ?></p>
                    </div>
                    
                    <!-- Belge Sayısı -->
                    <div class="bg-blue-50 rounded-lg p-4">
                        <h4 class="text-xs font-medium text-blue-600 uppercase tracking-wide mb-2">Belgeler</h4>
                        <p class="text-2xl font-bold text-blue-900"><?php echo count($documents); ?></p>
                    </div>
                    <!-- Onaylanan Belgeler -->
                    <div class="bg-green-50 rounded-lg p-4">
                        <h4 class="text-xs font-medium text-green-600 uppercase tracking-wide mb-2">Onaylı Belgeler</h4>
                        <p class="text-2xl font-bold text-green-900">
                            <?php
                            $approved_docs = 0;
                            foreach ($documents as $doc) {
                                if ($doc['status'] === 'approved') {
                                    $approved_docs++;
                                }
                            }
                            echo $approved_docs;
                            ?>
                        </p>
                    </div>
                    
                    <!-- Toplam Ödeme -->
                    <div class="bg-purple-50 rounded-lg p-4">
                        <h4 class="text-xs font-medium text-purple-600 uppercase tracking-wide mb-2">Toplam Ödeme</h4>
                        <p class="text-2xl font-bold text-purple-900">
                            $<?php
                            $total_payment = 0;
                            foreach ($payments as $payment) {
                                if ($payment['status'] === 'completed') {
                                    $total_payment += $payment['amount'];
                                }
                            }
                            echo number_format($total_payment, 2);
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            
            <!-- Hızlı İşlemler Kartı -->
            <div class="bg-white rounded-lg border border-gray-200 p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Hızlı İşlemler</h3>
                
                <div class="space-y-3">
                    <a href="admin_customer_edit.php?id=<?php echo $customer['id']; ?>" class="flex items-center p-3 rounded-md hover:bg-gray-50 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span class="text-sm font-medium text-gray-700">Müşteri Bilgilerini Düzenle</span>
                    </a>
                    
                
                    
                    <a href="admin_orders.php?user_id=<?php echo $customer['id']; ?>" class="flex items-center p-3 rounded-md hover:bg-gray-50 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        <span class="text-sm font-medium text-gray-700">Tüm Başvuruları Görüntüle</span>
                    </a>
                    
                    <a href="admin_tickets.php?user_id=<?php echo $customer['id']; ?>" class="flex items-center p-3 rounded-md hover:bg-gray-50 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-500 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                        </svg>
                        <span class="text-sm font-medium text-gray-700">Destek Taleplerini Görüntüle</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Tab Menü -->
    <div class="mb-6">
        <div class="border-b border-gray-200">
            <nav class="-mb-px flex space-x-8" aria-label="Tabs">
                <button class="tab-button active whitespace-nowrap border-b-2 border-success-500 py-4 px-1 text-sm font-medium text-success-600" data-tab="applications">
                    Başvurular
                </button>
                <button class="tab-button whitespace-nowrap border-b-2 border-transparent py-4 px-1 text-sm font-medium text-gray-500 hover:border-gray-300 hover:text-gray-700" data-tab="documents">
                    Belgeler
                </button>
                <button class="tab-button whitespace-nowrap border-b-2 border-transparent py-4 px-1 text-sm font-medium text-gray-500 hover:border-gray-300 hover:text-gray-700" data-tab="payments">
                    Ödemeler
                </button>
                <button class="tab-button whitespace-nowrap border-b-2 border-transparent py-4 px-1 text-sm font-medium text-gray-500 hover:border-gray-300 hover:text-gray-700" data-tab="addresses">
                    Adresler
                </button>
                <button class="tab-button whitespace-nowrap border-b-2 border-transparent py-4 px-1 text-sm font-medium text-gray-500 hover:border-gray-300 hover:text-gray-700" data-tab="add-address">
                    Adres Ekle
                </button>
                <button class="tab-button whitespace-nowrap border-b-2 border-transparent py-4 px-1 text-sm font-medium text-gray-500 hover:border-gray-300 hover:text-gray-700" data-tab="add-document">
                    Dosya Ekle
                </button>
            </nav>
        </div>
    </div>
    
    <!-- Tab İçerikleri -->
    <div>
        <!-- Başvurular Tab İçeriği -->
        <div id="applications-tab" class="tab-content">
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <?php if (count($applications) > 0): ?>
                    <table class="w-full table-auto">
                        <thead>
                            <tr class="bg-gray-50">
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Şirket</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarih</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                                <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Adım</th>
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
                                    <?php echo !empty($app['company_name']) ? htmlspecialchars($app['company_name']) : '—'; ?>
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
<td class="px-4 py-3 text-sm text-gray-900">
<?php echo !empty($app['current_step']) ? htmlspecialchars($app['current_step']) : '—'; ?>
</td>
<td class="px-4 py-3 text-sm font-medium">
<a href="admin_order_detail.php?id=<?php echo $app['id']; ?>" class="text-success-500 hover:text-success-700">
    Detay
</a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php else: ?>
<div class="py-10 text-center">
<svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
</svg>
<h3 class="text-lg font-medium text-gray-900 mb-1">Henüz başvuru yok</h3>
<p class="text-gray-500">Bu müşteriye ait başvuru bulunmamaktadır.</p>
</div>
<?php endif; ?>
</div>
</div>
</div>

<!-- Belgeler Tab İçeriği -->
<div id="documents-tab" class="tab-content hidden">
<div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
<div class="overflow-x-auto">
<?php if (count($documents) > 0): ?>
<table class="w-full table-auto">
<thead>
<tr class="bg-gray-50">
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Belge Adı</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Türü</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Başvuru ID</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tarih</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
</tr>
</thead>
<tbody class="divide-y divide-gray-200">
<?php foreach ($documents as $doc): ?>
<tr class="hover:bg-gray-50">
<td class="px-4 py-3 text-sm text-gray-900">
<?php echo htmlspecialchars($doc['document_name']); ?>
</td>
<td class="px-4 py-3 text-sm text-gray-900">
<?php
$docType = isset($documentTypes[$doc['document_type']]) ? $documentTypes[$doc['document_type']] : ucfirst($doc['document_type']);
echo $docType;
?>
</td>
<td class="px-4 py-3 text-sm text-gray-900">
<a href="admin_order_detail.php?id=<?php echo $doc['registration_id']; ?>" class="text-blue-500 hover:text-blue-700">
    #<?php echo $doc['registration_id']; ?>
</a>
</td>
<td class="px-4 py-3 text-sm text-gray-900">
<?php echo date('d.m.Y', strtotime($doc['created_at'])); ?>
</td>
<td class="px-4 py-3 text-sm">
<?php
$status = $doc['status'] ?? 'pending';
$statusClass = isset($documentStatusColors[$status]) ? $documentStatusColors[$status] : 'bg-gray-100 text-gray-800';
$statusLabel = isset($documentStatusLabels[$status]) ? $documentStatusLabels[$status] : 'Beklemede';
?>
<span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium <?php echo $statusClass; ?>">
    <?php echo $statusLabel; ?>
</span>
</td>
<td class="px-4 py-3 text-sm font-medium">
<div class="flex items-center space-x-3">
    <a href="../uploads/documents/<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank" class="text-blue-500 hover:text-blue-700">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
        </svg>
    </a>
    
    <a href="admin_order_detail.php?id=<?php echo $doc['registration_id']; ?>" class="text-purple-500 hover:text-purple-700">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
    </a>
</div>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php else: ?>
<div class="py-10 text-center">
<svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
</svg>
<h3 class="text-lg font-medium text-gray-900 mb-1">Henüz belge yok</h3>
<p class="text-gray-500">Bu müşteriye ait belge bulunmamaktadır.</p>
</div>
<?php endif; ?>
</div>
</div>
</div>

<!-- Ödemeler Tab İçeriği -->
<div id="payments-tab" class="tab-content hidden">
<div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
<div class="overflow-x-auto">
<?php if (count($payments) > 0): ?>
<table class="w-full table-auto">
<thead>
<tr class="bg-gray-50">
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">ID</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tutar</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Ödeme Yöntemi</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Başvuru ID</th>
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
$<?php echo number_format($payment['amount'], 2); ?>
</td>
<td class="px-4 py-3 text-sm text-gray-900">
<?php 
$paymentMethod = $payment['payment_method'] === 'credit_card' ? 'Kredi Kartı' : 
    ($payment['payment_method'] === 'bank_transfer' ? 'Banka Transferi' : ucfirst($payment['payment_method']));
echo $paymentMethod;
?>
</td>
<td class="px-4 py-3 text-sm text-gray-900">
<a href="admin_order_detail.php?id=<?php echo $payment['registration_id']; ?>" class="text-blue-500 hover:text-blue-700">
    #<?php echo $payment['registration_id']; ?>
</a>
</td>
<td class="px-4 py-3 text-sm text-gray-900">
<?php echo date('d.m.Y', strtotime($payment['created_at'])); ?>
</td>
<td class="px-4 py-3 text-sm">
<?php
$status = $payment['status'] ?? 'pending';
$statusClass = isset($paymentStatusColors[$status]) ? $paymentStatusColors[$status] : 'bg-gray-100 text-gray-800';
$statusLabel = isset($paymentStatusLabels[$status]) ? $paymentStatusLabels[$status] : 'Beklemede';
?>
<span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium <?php echo $statusClass; ?>">
    <?php echo $statusLabel; ?>
</span>
</td>
<td class="px-4 py-3 text-sm font-medium">
<a href="admin_order_detail.php?id=<?php echo $payment['registration_id']; ?>" class="text-success-500 hover:text-success-700">
    Detay
</a>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php else: ?>
<div class="py-10 text-center">
<svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
</svg>
<h3 class="text-lg font-medium text-gray-900 mb-1">Henüz ödeme yok</h3>
<p class="text-gray-500">Bu müşteriye ait ödeme bulunmamaktadır.</p>
</div>
<?php endif; ?>
</div>
</div>
</div>

<!-- Adresler Tab İçeriği -->
<div id="addresses-tab" class="tab-content hidden">
<div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
<div class="overflow-x-auto">
<?php if (count($addresses) > 0): ?>
<table class="w-full table-auto">
<thead>
<tr class="bg-gray-50">
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Adres Tipi</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Adres</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Başvuru</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Oluşturma Tarihi</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Bitiş Tarihi</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
<th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
</tr>
</thead>
<tbody class="divide-y divide-gray-200">
<?php foreach ($addresses as $address): ?>
<tr class="hover:bg-gray-50">
<td class="px-4 py-3 text-sm text-gray-900">
<?php 
$addressType = isset($addressTypes[$address['address_type']]) ? $addressTypes[$address['address_type']] : ucfirst($address['address_type']);
echo $addressType;

if ($address['is_primary']) {
    echo ' <span class="inline-block whitespace-nowrap rounded-full bg-blue-100 px-2 py-0.5 text-xs font-medium text-blue-700">Birincil</span>';
}
?>
</td>
<td class="px-4 py-3 text-sm text-gray-900">
<?php 
echo htmlspecialchars($address['street']);
if (!empty($address['street2'])) {
    echo ', ' . htmlspecialchars($address['street2']);
}
echo '<br>' . htmlspecialchars($address['city'] . ', ' . $address['state'] . ' ' . $address['zip_code']);
echo '<br>' . htmlspecialchars($address['country']);
?>
</td>
<td class="px-4 py-3 text-sm text-gray-900">
<a href="admin_order_detail.php?id=<?php echo $address['registration_id']; ?>" class="text-blue-500 hover:text-blue-700">
    #<?php echo $address['registration_id']; ?>
    <?php if (!empty($address['company_name'])): ?>
    <br><span class="text-xs text-gray-500"><?php echo htmlspecialchars($address['company_name']); ?></span>
    <?php endif; ?>
</a>
</td>
<td class="px-4 py-3 text-sm text-gray-900">
<?php echo date('d.m.Y', strtotime($address['created_at'])); ?>
</td>
<td class="px-4 py-3 text-sm text-gray-900">
<?php echo !empty($address['expiry_date']) ? date('d.m.Y', strtotime($address['expiry_date'])) : '—'; ?>
</td>
<td class="px-4 py-3 text-sm">
<?php
$status = $address['status'] ?? 'pending';
$statusClass = isset($addressStatusColors[$status]) ? $addressStatusColors[$status] : 'bg-gray-100 text-gray-800';
$statusLabel = isset($addressStatusLabels[$status]) ? $addressStatusLabels[$status] : 'Beklemede';
?>
<span class="inline-block whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-medium <?php echo $statusClass; ?>">
    <?php echo $statusLabel; ?>
</span>
</td>
<td class="px-4 py-3 text-sm font-medium">
<div class="flex items-center space-x-3">
    <a href="#" class="text-blue-500 hover:text-blue-700" 
       onclick="editAddress(<?php echo $address['id']; ?>)">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
        </svg>
    </a>
    <a href="admin_order_detail.php?id=<?php echo $address['registration_id']; ?>" class="text-purple-500 hover:text-purple-700">
        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
        </svg>
    </a>
</div>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php else: ?>
<div class="py-10 text-center">
<svg xmlns="http://www.w3.org/2000/svg" class="h-12 w-12 mx-auto text-gray-400 mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
</svg>
<h3 class="text-lg font-medium text-gray-900 mb-1">Henüz adres kaydı yok</h3>
<p class="text-gray-500">Bu müşteriye ait adres kaydı bulunmamaktadır.</p>
</div>
<?php endif; ?>
</div>
</div>
</div>

<!-- Adres Ekle Tab İçeriği -->
<div id="add-address-tab" class="tab-content hidden">
<div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6">
<h3 class="text-lg font-semibold text-gray-900 mb-4">Yeni Adres Ekle</h3>

<form action="admin_add_address.php" method="post" class="space-y-6">
<input type="hidden" name="user_id" value="<?php echo $customer['id']; ?>">

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<!-- Başvuru Seçimi -->
<div>
<label for="registration_id" class="block text-sm font-medium text-gray-700 mb-1">Başvuru</label>
<select id="registration_id" name="registration_id" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" required>
<option value="">Başvuru Seçin</option>
<?php foreach ($applications as $app): ?>
<option value="<?php echo $app['id']; ?>">
#<?php echo $app['id']; ?> - 
<?php echo !empty($app['company_name']) ? htmlspecialchars($app['company_name']) : htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?>
</option>
<?php endforeach; ?>
</select>
</div>

<!-- Adres Türü -->
<div>
<label for="address_type" class="block text-sm font-medium text-gray-700 mb-1">Adres Türü</label>
<select id="address_type" name="address_type" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" required>
<?php foreach ($addressTypes as $value => $label): ?>
<option value="<?php echo $value; ?>"><?php echo $label; ?></option>
<?php endforeach; ?>
</select>
</div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<!-- Adres Satırı 1 -->
<div>
<label for="street" class="block text-sm font-medium text-gray-700 mb-1">Adres Satırı 1</label>
<input type="text" id="street" name="street" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" required>
</div>

<!-- Adres Satırı 2 -->
<div>
<label for="street2" class="block text-sm font-medium text-gray-700 mb-1">Adres Satırı 2 (İsteğe Bağlı)</label>
<input type="text" id="street2" name="street2" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50">
</div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
<!-- Şehir -->
<div>
<label for="city" class="block text-sm font-medium text-gray-700 mb-1">Şehir</label>
<input type="text" id="city" name="city" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" required>
</div>

<!-- Eyalet / Bölge -->
<div>
<label for="state" class="block text-sm font-medium text-gray-700 mb-1">Eyalet / Bölge</label>
<input type="text" id="state" name="state" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" required>
</div>

<!-- Posta Kodu -->
<div>
<label for="zip_code" class="block text-sm font-medium text-gray-700 mb-1">Posta Kodu</label>
<input type="text" id="zip_code" name="zip_code" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" required>
</div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
<!-- Ülke -->
<div>
<label for="country" class="block text-sm font-medium text-gray-700 mb-1">Ülke</label>
<input type="text" id="country" name="country" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" value="United States" required>
</div>

<!-- Durum -->
<div>
<label for="status" class="block text-sm font-medium text-gray-700 mb-1">Durum</label>
<select id="status" name="status" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" required>
<?php foreach ($addressStatusLabels as $value => $label): ?>
<option value="<?php echo $value; ?>" <?php if ($value === 'active') echo 'selected'; ?>><?php echo $label; ?></option>
<?php endforeach; ?>
</select>
</div>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
<!-- Fiyat -->
<div>
<label for="price" class="block text-sm font-medium text-gray-700 mb-1">Yıllık Fiyat ($)</label>
<input type="number" id="price" name="price" step="0.01" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" value="0.00">
</div>

<!-- Bitiş Tarihi -->
<div>
<label for="expiry_date" class="block text-sm font-medium text-gray-700 mb-1">Bitiş Tarihi (İsteğe Bağlı)</label>
<input type="date" id="expiry_date" name="expiry_date" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50">
                        </div>
                        
                        <!-- Birincil Adres mi? -->
                        <div class="flex items-center h-full pt-6">
                            <input type="checkbox" id="is_primary" name="is_primary" value="1" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500">
                            <label for="is_primary" class="ml-2 block text-sm text-gray-700">Birincil Adres</label>
                        </div>
                    </div>
                    
                    <div class="pt-4">
                        <button type="submit" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-success-700 focus:outline-none focus:ring-2 focus:ring-success-500 focus:ring-offset-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                            Adres Ekle
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <!-- Dosya Ekle Tab İçeriği -->
        <div id="add-document-tab" class="tab-content hidden">
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Yeni Dosya Ekle</h3>
                
                <form action="admin_add_document.php" method="post" enctype="multipart/form-data" class="space-y-6">
                    <input type="hidden" name="user_id" value="<?php echo $customer['id']; ?>">
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Başvuru Seçimi -->
                        <div>
                            <label for="doc_registration_id" class="block text-sm font-medium text-gray-700 mb-1">Başvuru</label>
                            <select id="doc_registration_id" name="registration_id" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" required>
                                <option value="">Başvuru Seçin</option>
                                <?php foreach ($applications as $app): ?>
                                <option value="<?php echo $app['id']; ?>">
                                    #<?php echo $app['id']; ?> - 
                                    <?php echo !empty($app['company_name']) ? htmlspecialchars($app['company_name']) : htmlspecialchars($app['first_name'] . ' ' . $app['last_name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Belge Türü -->
                        <div>
                            <label for="document_type" class="block text-sm font-medium text-gray-700 mb-1">Belge Türü</label>
                            <select id="document_type" name="document_type" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" required>
                                <?php foreach ($documentTypes as $value => $label): ?>
                                <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Belge Adı -->
                        <div>
                            <label for="document_name" class="block text-sm font-medium text-gray-700 mb-1">Belge Adı</label>
                            <input type="text" id="document_name" name="document_name" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" required>
                        </div>
                        
                        <!-- Belge Durumu -->
                        <div>
                            <label for="document_status" class="block text-sm font-medium text-gray-700 mb-1">Belge Durumu</label>
                            <select id="document_status" name="status" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50" required>
                                <?php foreach ($documentStatusLabels as $value => $label): ?>
                                <option value="<?php echo $value; ?>"><?php echo $label; ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Dosya Yükleme -->
                    <div>
                        <label for="document_file" class="block text-sm font-medium text-gray-700 mb-1">Dosya</label>
                        <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md">
                            <div class="space-y-1 text-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                                </svg>
                                <div class="flex text-sm text-gray-600">
                                    <label for="document_file" class="relative cursor-pointer bg-white rounded-md font-medium text-success-600 hover:text-success-500 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-success-500">
                                        <span>Dosya seçin</span>
                                        <input id="document_file" name="document_file" type="file" class="sr-only" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png">
                                    </label>
                                    <p class="pl-1">veya sürükleyip bırakın</p>
                                </div>
                                <p class="text-xs text-gray-500">PNG, JPG, PDF, DOC 10MB'a kadar</p>
                            </div>
                        </div>
                        <div id="file-name-display" class="mt-2 text-sm text-gray-500 hidden">
                            Seçilen dosya: <span id="selected-file-name" class="font-medium"></span>
                            <button type="button" id="remove-file" class="ml-2 text-red-500 hover:text-red-700">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 inline" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Notlar -->
                    <div>
                        <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notlar (İsteğe Bağlı)</label>
                        <textarea id="notes" name="notes" rows="3" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-success-500 focus:ring focus:ring-success-500 focus:ring-opacity-50"></textarea>
                    </div>
                    
                    <div class="pt-4">
                        <button type="submit" class="inline-flex items-center justify-center rounded-md border border-transparent bg-success-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-success-700 focus:outline-none focus:ring-2 focus:ring-success-500 focus:ring-offset-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                            </svg>
                            Dosya Ekle
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
// Tab menü işlevselliği
document.addEventListener('DOMContentLoaded', function() {
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Tüm butonları pasif yap
            tabButtons.forEach(btn => {
                btn.classList.remove('active', 'border-success-500', 'text-success-600');
                btn.classList.add('border-transparent', 'text-gray-500', 'hover:border-gray-300', 'hover:text-gray-700');
            });
            
            // Tıklanan butonu aktif yap
            this.classList.remove('border-transparent', 'text-gray-500', 'hover:border-gray-300', 'hover:text-gray-700');
            this.classList.add('active', 'border-success-500', 'text-success-600');
            
            // Tüm içerikleri gizle
            tabContents.forEach(content => {
                content.classList.add('hidden');
            });
            
            // İlgili içeriği göster
            const tabId = this.getAttribute('data-tab');
            document.getElementById(tabId + '-tab').classList.remove('hidden');
        });
    });
    
    // Dosya yükleme işlevselliği
    const fileInput = document.getElementById('document_file');
    const fileNameDisplay = document.getElementById('file-name-display');
    const selectedFileName = document.getElementById('selected-file-name');
    const removeFileButton = document.getElementById('remove-file');
    
    if (fileInput) {
        fileInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                selectedFileName.textContent = this.files[0].name;
                fileNameDisplay.classList.remove('hidden');
            } else {
                fileNameDisplay.classList.add('hidden');
            }
        });
        
        removeFileButton.addEventListener('click', function() {
            fileInput.value = '';
            fileNameDisplay.classList.add('hidden');
        });
    }
});

// Adres düzenleme fonksiyonu
function editAddress(addressId) {
    // Bu fonksiyonu yeni bir sayfaya yönlendirme veya modal açma şeklinde genişletebilirsiniz
    alert('Adres düzenleme özelliği henüz eklenmedi. Adres ID: ' + addressId);
}
</script>

<?php include "admin_footer.php"; ?>