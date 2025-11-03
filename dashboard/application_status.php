<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Oturum kontrolü
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Başvuru ID'sini kontrol et
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard.php");
    exit();
}

$registration_id = intval($_GET['id']);

// Başvurunun bu kullanıcıya ait olup olmadığını kontrol et
$check_sql = "SELECT r.*, d.company_type, d.company_name, d.state 
              FROM company_registrations r 
              LEFT JOIN company_details d ON r.id = d.registration_id 
              WHERE r.id = ? AND r.user_id = ?";

$stmt = $conn->prepare($check_sql);
$stmt->bind_param("ii", $registration_id, $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: dashboard.php");
    exit();
}

$registration = $result->fetch_assoc();

// Başvuru durumunu al
$status_sql = "SELECT * FROM company_status WHERE registration_id = ? ORDER BY created_at DESC LIMIT 1";
$stmt = $conn->prepare($status_sql);
$stmt->bind_param("i", $registration_id);
$stmt->execute();
$status_result = $stmt->get_result();
$status = $status_result->fetch_assoc();

// Durum yoksa varsayılan olarak 'pending' ekle
if (!$status) {
    $status = [
        'status' => 'pending',
        'current_step' => 'Başvuru Alındı',
        'estimated_completion' => date('Y-m-d', strtotime('+14 days')),
        'notes' => 'Başvurunuz inceleme aşamasındadır.'
    ];
}

// Belgeleri al
$documents_sql = "SELECT * FROM company_documents WHERE registration_id = ? ORDER BY created_at DESC";
$stmt = $conn->prepare($documents_sql);
$stmt->bind_param("i", $registration_id);
$stmt->execute();
$documents_result = $stmt->get_result();
$documents = [];

while ($row = $documents_result->fetch_assoc()) {
    $documents[] = $row;
}

// Ödeme bilgilerini al
$payment_sql = "SELECT * FROM company_payments WHERE registration_id = ? ORDER BY created_at DESC LIMIT 1";
$stmt = $conn->prepare($payment_sql);
$stmt->bind_param("i", $registration_id);
$stmt->execute();
$payment_result = $stmt->get_result();
$payment = $payment_result->fetch_assoc();

// Hizmet detaylarını al
$services_sql = "SELECT * FROM company_services WHERE registration_id = ?";
$stmt = $conn->prepare($services_sql);
$stmt->bind_param("i", $registration_id);
$stmt->execute();
$services_result = $stmt->get_result();
$services = $services_result->fetch_assoc();

// Durum renkleri
$status_colors = [
    'pending' => 'bg-yellow-100 text-yellow-800',
    'in_progress' => 'bg-blue-100 text-blue-800',
    'documents_required' => 'bg-orange-100 text-orange-800',
    'payment_required' => 'bg-red-100 text-red-800',
    'completed' => 'bg-green-100 text-green-800',
    'rejected' => 'bg-red-100 text-red-800',
    'cancelled' => 'bg-gray-100 text-gray-800'
];

// Durum açıklamaları
$status_descriptions = [
    'pending' => 'Başvurunuz inceleniyor',
    'in_progress' => 'Başvurunuz işleme alındı',
    'documents_required' => 'Ek doküman gerekiyor',
    'payment_required' => 'Ödeme bekleniyor',
    'completed' => 'Başvuru tamamlandı',
    'rejected' => 'Başvuru reddedildi',
    'cancelled' => 'Başvuru iptal edildi'
];

// Belge türü açıklamaları
$document_types = [
    'identity' => 'Kimlik Belgesi',
    'address_proof' => 'Adres Kanıtı',
    'company_formation' => 'Şirket Kuruluş Belgesi',
    'tax' => 'Vergi Belgesi',
    'bank_info' => 'Banka Bilgileri',
    'other' => 'Diğer Belge'
];

// Belge durumu renkleri
$document_status_colors = [
    'pending' => 'bg-yellow-100 text-yellow-800',
    'approved' => 'bg-green-100 text-green-800',
    'rejected' => 'bg-red-100 text-red-800'
];

// Şirket türü açıklamaları
$company_types = [
    'llc' => 'Limited Liability Company (LLC)',
    'c-corp' => 'General Corporation (C-Corp)'
];

// Eyalet adları
$states = [
    'wyoming' => 'Wyoming',
    'delaware' => 'Delaware',
    'nevada' => 'Nevada'
];

// Header, menü ve sayfa içeriği
include "header.php";
?>

<main class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12">
    <div class="2xl:flex 2xl:space-x-[48px]">
        <section class="mb-6 2xl:mb-0 2xl:flex-1">
            <!-- Başvuru Durumu -->
            <div class="w-full bg-white rounded-lg shadow-sm p-6 mb-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-2xl font-bold text-gray-800">Başvuru Durumu</h2>
                    <span class="px-3 py-1 rounded-full text-sm font-medium <?php echo $status_colors[$status['status']]; ?>">
                        <?php echo $status_descriptions[$status['status']]; ?>
                    </span>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-500 mb-1">Başvuru Referansı</p>
                        <p class="text-lg font-semibold text-gray-800">#<?php echo $registration_id; ?></p>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-500 mb-1">Mevcut Adım</p>
                        <p class="text-lg font-semibold text-gray-800"><?php echo $status['current_step']; ?></p>
                    </div>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <p class="text-sm text-gray-500 mb-1">Tahmini Tamamlanma</p>
                        <p class="text-lg font-semibold text-gray-800"><?php echo date('d.m.Y', strtotime($status['estimated_completion'])); ?></p>
                    </div>
                </div>
                
                <!-- İlerleme Çubuğu -->
                <div class="mb-6">
                    <div class="relative pt-1">
                        <div class="flex mb-2 items-center justify-between">
                            <div>
                                <span class="text-xs font-semibold inline-block py-1 px-2 uppercase rounded-full text-blue-600 bg-blue-200">
                                İşlem Durumu
                                </span>
                            </div>
                            <div class="text-right">
                                <span class="text-xs font-semibold inline-block text-blue-600">
                                    <?php
                                    switch($status['status']) {
                                        case 'pending': echo '20%'; break;
                                        case 'in_progress': echo '40%'; break;
                                        case 'documents_required': echo '60%'; break;
                                        case 'payment_required': echo '80%'; break;
                                        case 'completed': echo '100%'; break;
                                        default: echo '20%';
                                    }
                                    ?>
                                </span>
                            </div>
                        </div>
                        <div class="overflow-hidden h-2 mb-4 text-xs flex rounded bg-blue-200">
                            <div style="width:<?php 
                                switch($status['status']) {
                                    case 'pending': echo '20%'; break;
                                    case 'in_progress': echo '40%'; break;
                                    case 'documents_required': echo '60%'; break;
                                    case 'payment_required': echo '80%'; break;
                                    case 'completed': echo '100%'; break;
                                    default: echo '20%';
                                }
                            ?>" class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-blue-500"></div>
                        </div>
                    </div>
                </div>
                
                <!-- Notlar -->
                <?php if ($status['notes']): ?>
                <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-blue-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <p class="text-sm text-blue-800"><?php echo nl2br(htmlspecialchars($status['notes'])); ?></p>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Başvuru Detayları -->
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Başvuru Detayları</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm text-gray-500 mb-1">Ad Soyad</p>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($registration['first_name'] . ' ' . $registration['last_name']); ?></p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-500 mb-1">Telefon</p>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($registration['phone']); ?></p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-500 mb-1">Şirket Türü</p>
                            <p class="font-medium text-gray-800"><?php echo $company_types[$registration['company_type']] ?? '-'; ?></p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-500 mb-1">Eyalet</p>
                            <p class="font-medium text-gray-800"><?php echo $states[$registration['state']] ?? '-'; ?></p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-500 mb-1">Şirket Adı</p>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($registration['company_name']) ?: '-'; ?></p>
                        </div>
                        
                        <div>
                            <p class="text-sm text-gray-500 mb-1">Başvuru Tarihi</p>
                            <p class="font-medium text-gray-800"><?php echo date('d.m.Y H:i', strtotime($registration['created_at'])); ?></p>
                        </div>
                    </div>
                </div>
                
                <!-- Seçilen Hizmetler -->
                <?php if ($services): ?>
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Seçilen Hizmetler</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php if ($services['tax_package']): ?>
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-green-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            <span class="font-medium text-gray-800">Vergi Paketi</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($services['itin_service']): ?>
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-green-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            <span class="font-medium text-gray-800">ITIN Başvurusu</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($services['express_itin']): ?>
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-green-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            <span class="font-medium text-gray-800">Ekspres ITIN</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($services['consulting_service']): ?>
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-green-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            <span class="font-medium text-gray-800">Danışmanlık (1 Saat)</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($services['consulting_30_min']): ?>
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-green-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            <span class="font-medium text-gray-800">Danışmanlık (30 dk.)</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($services['accounting_service']): ?>
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-green-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            <span class="font-medium text-gray-800">Ön Muhasebe Hizmeti</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($services['address_package']): ?>
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-green-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            <span class="font-medium text-gray-800">Adres Paketi</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($services['fincen_boi_report']): ?>
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-green-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            <span class="font-medium text-gray-800">FinCEN BOI Raporu</span>
                        </div>
                        <?php endif; ?>
                        
                        <?php if ($services['state_report']): ?>
                        <div class="flex items-center gap-2">
                            <svg class="w-5 h-5 text-green-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                            <span class="font-medium text-gray-800">Eyalet Yıllık Rapor</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="flex justify-between items-center mt-4 pt-4 border-t border-gray-200">
                        <span class="font-medium text-gray-800">Toplam Tutar:</span>
                        <span class="font-bold text-gray-800">$<?php echo number_format($services['total_amount'], 2); ?></span>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Ödeme Detayları -->
                <?php if ($payment): ?>
                <div class="mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Ödeme Detayları</h3>
                    
                    <div class="bg-gray-50 p-4 rounded-lg">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-500 mb-1">Ödeme Yöntemi</p>
                                <p class="font-medium text-gray-800">
                                    <?php 
                                    if ($payment['payment_method'] == 'credit_card') {
                                        echo 'Kredi Kartı';
                                    } elseif ($payment['payment_method'] == 'bank_transfer') {
                                        echo 'Banka Transferi';
                                    } else {
                                        echo 'Diğer';
                                    }
                                    ?>
                                </p>
                            </div>
                            
                            <div>
                                <p class="text-sm text-gray-500 mb-1">Ödeme Tutarı</p>
                                <p class="font-medium text-gray-800">$<?php echo number_format($payment['amount'], 2); ?></p>
                            </div>
                            
                            <div>
                                <p class="text-sm text-gray-500 mb-1">Ödeme Durumu</p>
                                <p class="font-medium 
                                <?php 
                                    if ($payment['status'] == 'completed') {
                                        echo 'text-green-600';
                                    } elseif ($payment['status'] == 'pending') {
                                        echo 'text-yellow-600';
                                    } elseif ($payment['status'] == 'failed') {
                                        echo 'text-red-600';
                                    } else {
                                        echo 'text-gray-800';
                                    }
                                ?>">
                                    <?php 
                                    if ($payment['status'] == 'completed') {
                                        echo 'Tamamlandı';
                                    } elseif ($payment['status'] == 'pending') {
                                        echo 'Beklemede';
                                    } elseif ($payment['status'] == 'failed') {
                                        echo 'Başarısız';
                                    } elseif ($payment['status'] == 'refunded') {
                                        echo 'İade Edildi';
                                    } else {
                                        echo $payment['status'];
                                    }
                                    ?>
                                </p>
                            </div>
                            
                            <div>
                                <p class="text-sm text-gray-500 mb-1">Ödeme Tarihi</p>
                                <p class="font-medium text-gray-800"><?php echo date('d.m.Y H:i', strtotime($payment['created_at'])); ?></p>
                            </div>
                        </div>
                        
                        <?php if ($payment['transaction_id']): ?>
                        <div class="mt-4 pt-4 border-t border-gray-200">
                            <p class="text-sm text-gray-500 mb-1">İşlem No</p>
                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($payment['transaction_id']); ?></p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- Yüklenen Belgeler -->
                <div class="mb-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-gray-800">Belgeler</h3>
                        <button id="upload-document-btn" class="px-4 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition-all">
                            Yeni Belge Yükle
                        </button>
                    </div>
                    
                    <?php if (empty($documents)): ?>
                    <div class="bg-gray-50 p-6 rounded-lg text-center">
                        <svg class="w-12 h-12 text-gray-400 mx-auto mb-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 13h6m-3-3v6m5 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <p class="text-gray-600 mb-2">Henüz belge yüklenmemiş</p>
                        <p class="text-sm text-gray-500">Şirket kurulum sürecinizle ilgili gerekli belgeleri yükleyebilirsiniz.</p>
                    </div>
                    <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Belge Adı</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tür</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Durum</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Yükleme Tarihi</th>
                                    <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">İşlemler</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach ($documents as $document): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <?php
                                            $ext = pathinfo($document['file_path'], PATHINFO_EXTENSION);
                                            $icon_class = '';
                                            
                                            switch ($ext) {
                                                case 'pdf':
                                                    $icon_class = 'text-red-500';
                                                    break;
                                                case 'jpg':
                                                case 'jpeg':
                                                case 'png':
                                                    $icon_class = 'text-blue-500';
                                                    break;
                                                case 'doc':
                                                case 'docx':
                                                    $icon_class = 'text-blue-700';
                                                    break;
                                                default:
                                                    $icon_class = 'text-gray-500';
                                            }
                                            ?>
                                            <svg class="w-5 h-5 <?php echo $icon_class; ?> mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                            </svg>
                                            <span class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($document['document_name']); ?></span>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="text-sm text-gray-900"><?php echo $document_types[$document['document_type']] ?? 'Diğer'; ?></span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $document_status_colors[$document['status']]; ?>">
                                            <?php
                                            if ($document['status'] == 'pending') {
                                                echo 'İnceleniyor';
                                            } elseif ($document['status'] == 'approved') {
                                                echo 'Onaylandı';
                                            } elseif ($document['status'] == 'rejected') {
                                                echo 'Reddedildi';
                                            }
                                            ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                        <?php echo date('d.m.Y H:i', strtotime($document['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <a href="../<?php echo htmlspecialchars($document['file_path']); ?>" target="_blank" class="text-blue-600 hover:text-blue-900 mr-3">Görüntüle</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Destek Butonu -->
                <div class="text-center mt-8">
                    <a href="contact.php?ref=<?php echo $registration_id; ?>" class="inline-flex items-center px-4 py-2 border border-transparent text-base font-medium rounded-md shadow-sm text-white bg-blue-600 hover:bg-blue-700">
                        <svg class="w-5 h-5 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z" />
                        </svg>
                        Destek Talebi Oluştur
                    </a>
                </div>
            </div>
        </section>
    </div>
</main>

<!-- Belge Yükleme Modal -->
<div id="upload-document-modal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg max-w-md w-full mx-4 p-6 shadow-xl">
        <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-bold text-gray-800">Belge Yükleme</h3>
            <button id="close-modal-btn" class="text-gray-500 hover:text-gray-700">
                <svg class="w-6 h-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        
        <form id="document-upload-form" method="post" enctype="multipart/form-data" action="upload_document.php">
            <input type="hidden" name="registration_id" value="<?php echo $registration_id; ?>">
            
            <div class="mb-4">
                <label for="document-type" class="block text-sm font-medium text-gray-700 mb-1">Belge Türü</label>
                <select id="document-type" name="document_type" class="w-full h-11 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" required>
                    <option value="">Seçiniz</option>
                    <option value="identity">Kimlik Belgesi</option>
                    <option value="address_proof">Adres Kanıtı</option>
                    <option value="company_formation">Şirket Kuruluş Belgesi</option>
                    <option value="tax">Vergi Belgesi</option>
                    <option value="bank_info">Banka Bilgileri</option>
                    <option value="other">Diğer Belge</option>
                </select>
            </div>
            
            <div class="mb-4">
                <label for="document-file" class="block text-sm font-medium text-gray-700 mb-1">Dosya</label>
                <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md">
                    <div class="space-y-1 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12" />
                        </svg>
                        <div class="flex text-sm text-gray-600">
                            <label for="document" class="relative cursor-pointer bg-white rounded-md font-medium text-blue-600 hover:text-blue-500 focus-within:outline-none">
                                <span>Dosya yükleyin</span>
                                <input id="document" name="document" type="file" class="sr-only" required>
                            </label>
                            <p class="pl-1">veya sürükleyip bırakın</p>
                        </div>
                        <p class="text-xs text-gray-500">
                            PDF, JPG, PNG veya DOC dosyaları (maks. 10MB)
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="mb-4">
                <label for="document-notes" class="block text-sm font-medium text-gray-700 mb-1">Notlar (Opsiyonel)</label>
                <textarea id="document-notes" name="notes" rows="3" class="w-full px-4 py-2 rounded-lg border border-gray-300 focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"></textarea>
            </div>
            
            <div class="flex justify-end space-x-3">
                <button type="button" id="cancel-upload-btn" class="px-4 py-2 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-all">
                    İptal
                </button>
                <button type="submit" class="px-4 py-2 text-white bg-blue-500 hover:bg-blue-600 rounded-lg transition-all">
                    Yükle
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    // Belge yükleme modal
    const uploadBtn = document.getElementById('upload-document-btn');
    const uploadModal = document.getElementById('upload-document-modal');
    const closeModalBtn = document.getElementById('close-modal-btn');
    const cancelUploadBtn = document.getElementById('cancel-upload-btn');
    const uploadForm = document.getElementById('document-upload-form');
    
    // Modal açma
    uploadBtn.addEventListener('click', () => {
        uploadModal.classList.remove('hidden');
    });
    
    // Modal kapatma
    closeModalBtn.addEventListener('click', () => {
        uploadModal.classList.add('hidden');
    });
    
    cancelUploadBtn.addEventListener('click', () => {
        uploadModal.classList.add('hidden');
    });
    
    // Modal dışına tıklama ile kapatma
    uploadModal.addEventListener('click', (e) => {
        if (e.target === uploadModal) {
            uploadModal.classList.add('hidden');
        }
    });
    
    // Form gönderimi
    uploadForm.addEventListener('submit', (e) => {
        e.preventDefault();
        
        const formData = new FormData(uploadForm);
        const submitBtn = uploadForm.querySelector('button[type="submit"]');
        
        // Buton durumunu güncelle
        submitBtn.disabled = true;
        submitBtn.textContent = 'Yükleniyor...';
        
        fetch('upload_document.php', {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                throw new Error('Sunucu hatası: ' + response.status);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // Sayfa yenileme
                alert('Belge başarıyla yüklendi.');
                location.reload();
            } else {
                alert('Belge yüklenirken bir hata oluştu: ' + data.message);
                submitBtn.disabled = false;
                submitBtn.textContent = 'Yükle';
            }
        })
        .catch(error => {
            console.error('Hata:', error);
            alert('Bir hata oluştu: ' + error.message);
            submitBtn.disabled = false;
            submitBtn.textContent = 'Yükle';
        });
    });
    
    // Dosya yükleme görsel geri bildirim
    const fileInput = document.getElementById('document');
    const dropArea = fileInput.closest('.border-dashed');
    
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, preventDefaults, false);
    });
    
    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    ['dragenter', 'dragover'].forEach(eventName => {
        dropArea.addEventListener(eventName, highlight, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, unhighlight, false);
    });
    
    function highlight() {
        dropArea.classList.add('border-blue-500', 'bg-blue-50');
    }
    
    function unhighlight() {
        dropArea.classList.remove('border-blue-500', 'bg-blue-50');
    }
    
    dropArea.addEventListener('drop', handleDrop, false);
    
    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        fileInput.files = files;
        
        // Dosya adını göster
        if (files.length > 0) {
            const fileNameDisplay = dropArea.querySelector('p.text-xs');
            fileNameDisplay.textContent = files[0].name + ' (' + formatFileSize(files[0].size) + ')';
        }
    }
    
    fileInput.addEventListener('change', (e) => {
        const files = e.target.files;
        if (files.length > 0) {
            const fileNameDisplay = dropArea.querySelector('p.text-xs');
            fileNameDisplay.textContent = files[0].name + ' (' + formatFileSize(files[0].size) + ')';
        }
    });
    
    function formatFileSize(bytes) {
        if (bytes < 1024) return bytes + ' bytes';
        else if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
        else return (bytes / 1048576).toFixed(1) + ' MB';
    }
</script>

<?php include "footer.php"; ?>
<?php
include "script.php";
?>