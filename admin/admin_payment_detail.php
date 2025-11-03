<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Ödeme ID alma
$payment_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;



if ($payment_id <= 0) {
    header('Location: admin_payments.php');
    exit;
}

// Ödeme bilgilerini getir
$payment_query = "SELECT cp.*, cr.user_id, cr.first_name as registration_first_name, cr.last_name as registration_last_name,
                 u.first_name as user_first_name, u.last_name as user_last_name, u.email, u.phone,
                 cd.company_name, cd.company_type, cd.state,
                 s.service_key, s.service_name
          FROM company_payments cp 
          LEFT JOIN company_registrations cr ON cp.registration_id = cr.id
          LEFT JOIN users u ON cr.user_id = u.id
          LEFT JOIN company_details cd ON cr.id = cd.registration_id
          LEFT JOIN extra_services s ON cp.service_id = s.id
          WHERE cp.id = ?";

$payment_stmt = $conn->prepare($payment_query);
$payment_stmt->bind_param('i', $payment_id);
$payment_stmt->execute();
$payment_result = $payment_stmt->get_result();

if ($payment_result->num_rows === 0) {
    header('Location: admin_payments.php');
    exit;
}

$payment = $payment_result->fetch_assoc();

// Müşteri bilgileri oluştur
$firstName = !empty($payment['user_first_name']) ? $payment['user_first_name'] : $payment['registration_first_name'];
$lastName = !empty($payment['user_last_name']) ? $payment['user_last_name'] : $payment['registration_last_name'];
$fullName = $firstName . ' ' . $lastName;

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

// Formu işle - Durum Güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_payment'])) {
    $new_status = $_POST['status'];
    $new_payment_method = $_POST['payment_method'];
    $new_transaction_id = $_POST['transaction_id'];
    $new_notes = $_POST['notes'];
    
    $update_query = "UPDATE company_payments 
                    SET status = ?, payment_method = ?, transaction_id = ?, notes = ?, updated_at = NOW() 
                    WHERE id = ?";
    $update_stmt = $conn->prepare($update_query);
    $update_stmt->bind_param('ssssi', $new_status, $new_payment_method, $new_transaction_id, $new_notes, $payment_id);
    
    if ($update_stmt->execute()) {
        // Yönlendirme ile sayfayı yenile
        header('Location: admin_payment_detail.php?id=' . $payment_id . '&updated=true');
        exit;
    }
}

// Sayfa başlığı
$pageTitle = "Ödeme Detayı #" . $payment_id;
include "header.php";
?>

<div class="p-6">
    <!-- Navigasyon ve Başlık -->
    <div class="mb-6">
        <div class="flex items-center mb-2">
            <a href="admin_payments.php" class="text-gray-500 hover:text-gray-700">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
                </svg>
            </a>
            <span class="mx-2 text-gray-400">/</span>
            <h1 class="text-xl font-bold text-gray-800">Ödeme Detayı #<?php echo $payment_id; ?></h1>
        </div>
        <h2 class="text-2xl font-bold text-gray-800">
            <?php 
            if (!empty($payment['service_name'])) {
                echo htmlspecialchars($payment['service_name']);
            } elseif (!empty($payment['company_name'])) {
                echo htmlspecialchars($payment['company_name']) . ' Şirket Kurulumu';
            } else {
                echo "Ödeme #" . $payment_id;
            }
            ?>
        </h2>
    </div>
    
    <?php if (isset($_GET['updated']) && $_GET['updated'] === 'true'): ?>
    <div class="mb-4 p-4 bg-green-50 border border-green-200 rounded-lg text-green-800">
        <div class="flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-3" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <p>Ödeme bilgileri başarıyla güncellendi.</p>
        </div>
    </div>
    <?php endif; ?>
    
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Ödeme Detayları -->
        <div class="md:col-span-2">
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm mb-6 overflow-hidden">
                <div class="px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Ödeme Bilgileri</h3>
                    
                    <div class="space-y-4">
                        <!-- Durum ve Tutar -->
                        <div class="flex flex-wrap sm:flex-nowrap justify-between items-center bg-gray-50 p-4 rounded-lg">
                            <div>
                                <p class="text-sm text-gray-500 mb-1">Durum</p>
                                <?php
                                $status = $payment['status'] ?? 'pending';
                                $statusClass = isset($statusColors[$status]) ? $statusColors[$status] : 'bg-gray-100 text-gray-800';
                                $statusLabel = isset($statusLabels[$status]) ? $statusLabels[$status] : ucfirst($status);
                                ?>
                                <span class="inline-block whitespace-nowrap rounded-full px-3 py-1.5 text-sm font-medium <?php echo $statusClass; ?>">
                                    <?php echo $statusLabel; ?>
                                </span>
                            </div>
                            <div class="text-right mt-3 sm:mt-0">
                                <p class="text-sm text-gray-500 mb-1">Ödeme Tutarı</p>
                                <p class="text-2xl font-bold text-gray-900">$<?php echo number_format($payment['amount'], 2); ?></p>
                                <p class="text-xs text-gray-500"><?php echo strtoupper($payment['currency']); ?></p>
                            </div>
                        </div>
                        
                        <!-- Ödeme Detayları -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-500 mb-1">Ödeme Yöntemi</p>
                                <p class="text-sm font-medium text-gray-900">
                                    <?php
                                    $paymentMethod = $payment['payment_method'] ?? 'other';
                                    $paymentMethodLabel = isset($paymentMethodLabels[$paymentMethod]) ? 
                                        $paymentMethodLabels[$paymentMethod] : 
                                        ucfirst($paymentMethod);
                                    echo $paymentMethodLabel;
                                    ?>
                                </p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500 mb-1">İşlem ID</p>
                                <p class="text-sm font-medium text-gray-900">
                                    <?php echo !empty($payment['transaction_id']) ? htmlspecialchars($payment['transaction_id']) : '<span class="text-gray-500">-</span>'; ?>
                                </p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500 mb-1">Ödeme Tarihi</p>
                                <p class="text-sm font-medium text-gray-900">
                                    <?php echo date('d.m.Y H:i', strtotime($payment['created_at'])); ?>
                                </p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500 mb-1">Son Güncelleme</p>
                                <p class="text-sm font-medium text-gray-900">
                                    <?php echo date('d.m.Y H:i', strtotime($payment['updated_at'])); ?>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Notlar -->
                        <?php if (!empty($payment['notes'])): ?>
                        <div>
                            <p class="text-sm text-gray-500 mb-1">Notlar</p>
                            <div class="bg-gray-50 p-3 rounded-lg text-sm text-gray-700">
                                <?php echo nl2br(htmlspecialchars($payment['notes'])); ?>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <!-- Ek Hizmet Bilgileri (varsa) -->
                        <?php if (!empty($payment['service_id'])): ?>
                        <div class="border-t border-gray-100 pt-4">
                            <p class="text-sm text-gray-500 mb-1">Hizmet Bilgileri</p>
                            <div class="bg-gray-50 p-3 rounded-lg">
                                <p class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($payment['service_name']); ?></p>
                                <p class="text-xs text-gray-500">Hizmet Kodu: <?php echo htmlspecialchars($payment['service_key']); ?></p>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Ödeme Güncelleme Formu -->
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm mb-6 overflow-hidden">
                <div class="px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Ödeme Bilgilerini Güncelle</h3>
                    
                    <form action="" method="POST">
                        <div class="space-y-4">
                            <!-- Durum -->
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Durum</label>
                                <select id="status" name="status" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-success-500 focus:ring-0">
                                    <?php foreach ($statusLabels as $key => $label): ?>
                                        <option value="<?php echo $key; ?>" <?php echo $payment['status'] === $key ? 'selected' : ''; ?>>
                                            <?php echo $label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- Ödeme Yöntemi -->
                            <div>
                                <label for="payment_method" class="block text-sm font-medium text-gray-700 mb-1">Ödeme Yöntemi</label>
                                <select id="payment_method" name="payment_method" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-success-500 focus:ring-0">
                                    <?php foreach ($paymentMethodLabels as $key => $label): ?>
                                        <option value="<?php echo $key; ?>" <?php echo $payment['payment_method'] === $key ? 'selected' : ''; ?>>
                                            <?php echo $label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <!-- İşlem ID -->
                            <div>
                                <label for="transaction_id" class="block text-sm font-medium text-gray-700 mb-1">İşlem ID</label>
                                <input type="text" id="transaction_id" name="transaction_id" value="<?php echo htmlspecialchars($payment['transaction_id'] ?? ''); ?>" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-success-500 focus:ring-0">
                            </div>
                            
                            <!-- Notlar -->
                            <div>
                                <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notlar</label>
                                <textarea id="notes" name="notes" rows="3" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:border-success-500 focus:ring-0"><?php echo htmlspecialchars($payment['notes'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="flex justify-end pt-2">
                                <button type="submit" name="update_payment" class="rounded-lg bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition">
                                    Güncelle
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Sağ Panel - Müşteri ve Şirket Bilgileri -->
        <div class="md:col-span-1">
            <!-- Müşteri Bilgileri -->
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm mb-6 overflow-hidden">
                <div class="px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Müşteri Bilgileri</h3>
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 rounded-full bg-gray-200 flex items-center justify-center text-gray-600 font-semibold">
                            <?php echo strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1)); ?>
                        </div>
                        <div class="ml-3">
                            <h4 class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($fullName); ?></h4>
                            <p class="text-xs text-gray-500"><?php echo htmlspecialchars($payment['email']); ?></p>
                        </div>
                    </div>
                    
                    <div class="border-t border-gray-100 pt-4">
                        <div class="space-y-3">
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-500">E-posta</span>
                                <span class="text-sm font-medium text-gray-900">
                                    <?php echo htmlspecialchars($payment['email']); ?>
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-500">Telefon</span>
                                <span class="text-sm font-medium text-gray-900">
                                    <?php echo !empty($payment['phone']) ? htmlspecialchars($payment['phone']) : '-'; ?>
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-sm text-gray-500">Kullanıcı ID</span>
                                <span class="text-sm font-medium text-gray-900">
                                    <?php echo $payment['user_id']; ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <a href="admin_customer_detail.php?id=<?php echo $payment['user_id']; ?>" class="inline-flex items-center text-sm text-success-600 hover:text-success-700">
                            <span>Müşteri Detayları</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Şirket Bilgileri -->
            <?php if (!empty($payment['company_name'])): ?>
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm mb-6 overflow-hidden">
                <div class="px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Şirket Bilgileri</h3>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-500">Şirket Adı</span>
                            <span class="text-sm font-medium text-gray-900">
                                <?php echo htmlspecialchars($payment['company_name']); ?>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-500">Şirket Türü</span>
                            <span class="text-sm font-medium text-gray-900">
                                <?php echo htmlspecialchars(strtoupper($payment['company_type'] ?? 'LLC')); ?>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-500">Eyalet</span>
                            <span class="text-sm font-medium text-gray-900">
                                <?php echo htmlspecialchars($payment['state'] ?? 'Delaware'); ?>
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-sm text-gray-500">Kayıt ID</span>
                            <span class="text-sm font-medium text-gray-900">
                                <?php echo $payment['registration_id']; ?>
                            </span>
                        </div>
                    </div>
                    
                    <div class="mt-4">
                        <a href="admin_order_detail.php?id=<?php echo $payment['registration_id']; ?>" class="inline-flex items-center text-sm text-success-600 hover:text-success-700">
                            <span>Şirket Detayları</span>
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Hızlı İşlemler -->
            <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                <div class="px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Hızlı İşlemler</h3>
                    <div class="space-y-3">
                        <?php if ($payment['status'] === 'pending'): ?>
                        <a href="admin_payment_mark_completed.php?id=<?php echo $payment_id; ?>" onclick="return confirm('Bu ödemeyi tamamlandı olarak işaretlemek istediğinize emin misiniz?');" class="flex items-center text-sm text-blue-600 hover:text-blue-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Tamamlandı Olarak İşaretle</span>
                        </a>
                        <?php endif; ?>
                        
                        <?php if ($payment['status'] === 'completed'): ?>
                        <a href="admin_payment_refund.php?id=<?php echo $payment_id; ?>" onclick="return confirm('Bu ödemeyi iade etmek istediğinize emin misiniz?');" class="flex items-center text-sm text-purple-600 hover:text-purple-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h10a8 8 0 018 8v2M3 10l6 6m-6-6l6-6" />
                            </svg>
                            <span>Ödemeyi İade Et</span>
                        </a>
                        <?php endif; ?>
                        
                        <a href="admin_generate_invoice.php?id=<?php echo $payment_id; ?>" class="flex items-center text-sm text-gray-600 hover:text-gray-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Fatura Oluştur</span>
                        </a>
                        
                        <a href="admin_payment_receipt.php?id=<?php echo $payment_id; ?>" class="flex items-center text-sm text-gray-600 hover:text-gray-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z" />
                            </svg>
                            <span>Makbuz Oluştur</span>
                        </a>
                        
                        <a href="mailto:<?php echo $payment['email']; ?>" class="flex items-center text-sm text-gray-600 hover:text-gray-800">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                            </svg>
                            <span>E-posta Gönder</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include "admin_footer.php"; ?>