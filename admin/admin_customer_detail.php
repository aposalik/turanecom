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
$applications_query = "SELECT id, company_name_1 as company_name, status, created_at
                      FROM company_applications
                      WHERE user_id = ?
                      ORDER BY created_at DESC";
$applications_stmt = $conn->prepare($applications_query);
$applications_stmt->bind_param("i", $customerId);
$applications_stmt->execute();
$applications_result = $applications_stmt->get_result();
$applications = $applications_result->fetch_all(MYSQLI_ASSOC);

// Müşterinin belgelerini getir
$documents_query = "SELECT cd.id, cd.document_name, cd.document_type, cd.status, cd.created_at, cd.file_path, cd.registration_id
                   FROM company_documents cd
                   JOIN company_applications ca ON cd.registration_id = ca.id
                   WHERE ca.user_id = ?
                   ORDER BY cd.created_at DESC";
$documents_stmt = $conn->prepare($documents_query);
$documents_stmt->bind_param("i", $customerId);
$documents_stmt->execute();
$documents_result = $documents_stmt->get_result();
$documents = $documents_result->fetch_all(MYSQLI_ASSOC);

// Müşterinin ödemelerini getir (transactions table)
$payments_query = "SELECT t.id, t.amount, t.status, t.payment_method, t.created_at, ca.id AS registration_id
                  FROM transactions t
                  JOIN company_applications ca ON t.company_id = ca.id AND t.company_type = 'company'
                  WHERE t.user_id = ?
                  ORDER BY t.created_at DESC";
$payments_stmt = $conn->prepare($payments_query);
$payments_stmt->bind_param("i", $customerId);
$payments_stmt->execute();
$payments_result = $payments_stmt->get_result();
$payments = $payments_result->fetch_all(MYSQLI_ASSOC);

// Müşterinin adreslerini getir
$addresses = []; // Addresses will be managed differently or can be added later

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
    'pending' => 'Beklemede',
    'payment_pending' => 'Ödeme Bekliyor',
    'payment_approved' => 'Ödeme Onaylandı',
    'documents_pending' => 'Belgeler Bekleniyor',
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
    <div class="mb-8 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center">
            <a href="admin_customers.php" class="mr-4 inline-flex items-center justify-center rounded-lg bg-gray-100 p-2.5 hover:bg-gray-200 transition-colors">
                <svg class="w-5 h-5 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
            </a>
            <div>
                <h2 class="text-3xl font-bold text-gray-900"><?php echo htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']); ?></h2>
                <p class="text-sm text-gray-500 mt-1">Müşteri #<?php echo $customer['id']; ?> • Kayıt: <?php echo date('d.m.Y', strtotime($customer['created_at'])); ?></p>
            </div>
        </div>
        <div class="flex items-center space-x-3">
            <a href="admin_customer_edit.php?id=<?php echo $customer['id']; ?>" class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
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
    <div class="mb-8 grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Kişisel Bilgiler Kartı -->
        <div class="lg:col-span-2 bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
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
        
        <!-- İstatistikler Kartı -->
        <div class="bg-white rounded-xl border border-gray-200 p-6 shadow-sm">
                <h3 class="text-lg font-semibold text-gray-900 mb-6">İstatistikler</h3>
                
                <div class="space-y-4">
                    <!-- Başvuru Sayısı -->
                    <div class="flex items-center justify-between p-4 bg-gradient-to-r from-blue-50 to-blue-100 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-blue-500 rounded-lg flex items-center justify-center mr-4">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-blue-600 uppercase">Başvurular</p>
                                <p class="text-2xl font-bold text-blue-900"><?php echo count($applications); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Belge Sayısı -->
                    <div class="flex items-center justify-between p-4 bg-gradient-to-r from-purple-50 to-purple-100 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-purple-500 rounded-lg flex items-center justify-center mr-4">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-purple-600 uppercase">Belgeler</p>
                                <p class="text-2xl font-bold text-purple-900"><?php echo count($documents); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Toplam Ödeme -->
                    <div class="flex items-center justify-between p-4 bg-gradient-to-r from-green-50 to-green-100 rounded-lg">
                        <div class="flex items-center">
                            <div class="w-12 h-12 bg-green-500 rounded-lg flex items-center justify-center mr-4">
                                <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            </div>
                            <div>
                                <p class="text-xs font-medium text-green-600 uppercase">Toplam Ödeme</p>
                                <p class="text-2xl font-bold text-green-900">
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
                    
                    <!-- Hızlı Erişim -->
                    <div class="pt-4 border-t border-gray-200">
                        <a href="admin_orders.php?user_id=<?php echo $customer['id']; ?>" class="flex items-center justify-between p-3 rounded-lg hover:bg-gray-50 transition-colors group">
                            <span class="text-sm font-medium text-gray-700 group-hover:text-blue-600">Tüm Başvuruları Görüntüle</span>
                            <svg class="w-5 h-5 text-gray-400 group-hover:text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                        </a>
                    </div>
                </div>
            </div>
    </div>
    
    <!-- Tab Menü -->
    <div class="mb-8">
        <div class="bg-white rounded-xl shadow-sm p-1 border border-gray-200">
            <nav class="flex gap-1" aria-label="Tabs">
                <button class="tab-button active flex-1 py-3 px-4 text-center font-semibold text-white bg-blue-600 rounded-lg transition-colors" data-tab="applications">
                    Başvurular (<?php echo count($applications); ?>)
                </button>
                <button class="tab-button flex-1 py-3 px-4 text-center font-semibold text-gray-700 bg-white rounded-lg hover:bg-gray-50 transition-colors" data-tab="documents">
                    Belgeler (<?php echo count($documents); ?>)
                </button>
                <button class="tab-button flex-1 py-3 px-4 text-center font-semibold text-gray-700 bg-white rounded-lg hover:bg-gray-50 transition-colors" data-tab="payments">
                    Ödemeler (<?php echo count($payments); ?>)
                </button>
            </nav>
        </div>
    </div>
    
    <!-- Tab İçerikleri -->
    <div>
        <!-- Başvurular Tab İçeriği -->
        <div id="applications-tab" class="tab-content">
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <?php if (count($applications) > 0): ?>
                    <table class="w-full table-auto">
                        <thead>
                            <tr class="bg-gray-50 border-b border-gray-200">
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Şirket</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tarih</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Durum</th>
                                <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($applications as $app): ?>
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <div class="w-10 h-10 bg-gradient-to-br from-blue-500 to-blue-600 rounded-lg flex items-center justify-center text-white font-bold text-sm mr-3">
                                            #<?php echo $app['id']; ?>
                                        </div>
                                        <div>
                                            <p class="font-semibold text-gray-900"><?php echo !empty($app['company_name']) ? htmlspecialchars($app['company_name']) : 'Belirtilmemiş'; ?></p>
                                            <p class="text-xs text-gray-500">Başvuru #<?php echo $app['id']; ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-600">
                                    <?php echo date('d.m.Y H:i', strtotime($app['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4">
                                    <?php
$status = $app['status'] ?? 'pending';
$statusClass = isset($statusColors[$status]) ? $statusColors[$status] : 'bg-gray-100 text-gray-800';
$statusLabel = isset($statusLabels[$status]) ? $statusLabels[$status] : 'Beklemede';
?>
<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $statusClass; ?>">
    <?php echo $statusLabel; ?>
</span>
</td>
<td class="px-6 py-4">
<a href="admin_order_detail.php?id=<?php echo $app['id']; ?>" class="inline-flex items-center px-3 py-1.5 bg-blue-50 text-blue-700 rounded-lg text-sm font-medium hover:bg-blue-100 transition-colors">
    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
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
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
<div class="overflow-x-auto">
<?php if (count($documents) > 0): ?>
<table class="w-full table-auto">
<thead>
<tr class="bg-gray-50 border-b border-gray-200">
<th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Belge</th>
<th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Başvuru</th>
<th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tarih</th>
<th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Durum</th>
<th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">İşlemler</th>
</tr>
</thead>
<tbody class="divide-y divide-gray-200">
<?php foreach ($documents as $doc): ?>
<tr class="hover:bg-gray-50 transition-colors">
<td class="px-6 py-4">
<div class="flex items-center">
    <div class="w-10 h-10 bg-purple-100 rounded-lg flex items-center justify-center mr-3">
        <svg class="w-5 h-5 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
    </div>
    <div>
        <p class="font-semibold text-gray-900"><?php echo htmlspecialchars($doc['document_name']); ?></p>
        <p class="text-xs text-gray-500"><?php
$docType = isset($documentTypes[$doc['document_type']]) ? $documentTypes[$doc['document_type']] : ucfirst($doc['document_type']);
echo $docType;
?></p>
    </div>
</div>
</td>
<td class="px-6 py-4">
<a href="admin_order_detail.php?id=<?php echo $doc['registration_id']; ?>" class="text-blue-600 hover:text-blue-800 font-medium">
    #<?php echo $doc['registration_id']; ?>
</a>
</td>
<td class="px-6 py-4 text-sm text-gray-600">
<?php echo date('d.m.Y', strtotime($doc['created_at'])); ?>
</td>
<td class="px-6 py-4">
<?php
$status = $doc['status'] ?? 'pending';
$statusClass = isset($documentStatusColors[$status]) ? $documentStatusColors[$status] : 'bg-gray-100 text-gray-800';
$statusLabel = isset($documentStatusLabels[$status]) ? $documentStatusLabels[$status] : 'Beklemede';
?>
<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $statusClass; ?>">
    <?php echo $statusLabel; ?>
</span>
</td>
<td class="px-6 py-4">
<div class="flex items-center space-x-2">
    <a href="../uploads/documents/<?php echo htmlspecialchars($doc['file_path']); ?>" target="_blank" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Görüntüle">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
    </a>
    <a href="admin_order_detail.php?id=<?php echo $doc['registration_id']; ?>" class="p-2 text-gray-600 hover:bg-gray-100 rounded-lg transition-colors" title="Başvuru Detayı">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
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
<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
<div class="overflow-x-auto">
<?php if (count($payments) > 0): ?>
<table class="w-full table-auto">
<thead>
<tr class="bg-gray-50 border-b border-gray-200">
<th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tutar</th>
<th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Ödeme Yöntemi</th>
<th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Başvuru</th>
<th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Tarih</th>
<th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">Durum</th>
<th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">İşlemler</th>
</tr>
</thead>
<tbody class="divide-y divide-gray-200">
<?php foreach ($payments as $payment): ?>
<tr class="hover:bg-gray-50 transition-colors">
<td class="px-6 py-4">
<div class="flex items-center">
    <div class="w-10 h-10 bg-green-100 rounded-lg flex items-center justify-center mr-3">
        <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    </div>
    <div>
        <p class="font-bold text-gray-900">$<?php echo number_format($payment['amount'], 2); ?></p>
        <p class="text-xs text-gray-500">#<?php echo $payment['id']; ?></p>
    </div>
</div>
</td>
<td class="px-6 py-4 text-sm text-gray-600">
<?php 
$paymentMethod = $payment['payment_method'] === 'credit_card' ? 'Kredi Kartı' : 
    ($payment['payment_method'] === 'bank_transfer' ? 'Banka Transferi' : ucfirst($payment['payment_method']));
echo $paymentMethod;
?>
</td>
<td class="px-6 py-4">
<a href="admin_order_detail.php?id=<?php echo $payment['registration_id']; ?>" class="text-blue-600 hover:text-blue-800 font-medium">
    #<?php echo $payment['registration_id']; ?>
</a>
</td>
<td class="px-6 py-4 text-sm text-gray-600">
<?php echo date('d.m.Y H:i', strtotime($payment['created_at'])); ?>
</td>
<td class="px-6 py-4">
<?php
$status = $payment['status'] ?? 'pending';
$statusClass = isset($paymentStatusColors[$status]) ? $paymentStatusColors[$status] : 'bg-gray-100 text-gray-800';
$statusLabel = isset($paymentStatusLabels[$status]) ? $paymentStatusLabels[$status] : 'Beklemede';
?>
<span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold <?php echo $statusClass; ?>">
    <?php echo $statusLabel; ?>
</span>
</td>
<td class="px-6 py-4">
<a href="admin_order_detail.php?id=<?php echo $payment['registration_id']; ?>" class="inline-flex items-center px-3 py-1.5 bg-blue-50 text-blue-700 rounded-lg text-sm font-medium hover:bg-blue-100 transition-colors">
    <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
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

<script>
// Tab menü işlevselliği
document.addEventListener('DOMContentLoaded', function() {
    const tabButtons = document.querySelectorAll('.tab-button');
    const tabContents = document.querySelectorAll('.tab-content');
    
    tabButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Tüm butonları pasif yap
            tabButtons.forEach(btn => {
                btn.classList.remove('text-white', 'bg-blue-600');
                btn.classList.add('text-gray-700', 'bg-white');
            });
            
            // Tıklanan butonu aktif yap
            this.classList.remove('text-gray-700', 'bg-white');
            this.classList.add('text-white', 'bg-blue-600');
            
            // Tüm içerikleri gizle
            tabContents.forEach(content => {
                content.classList.add('hidden');
            });
            
            // İlgili içeriği göster
            const tabId = this.getAttribute('data-tab');
            document.getElementById(tabId + '-tab').classList.remove('hidden');
        });
    });
});
</script>
