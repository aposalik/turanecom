<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();



// Başvuru ID kontrolü
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: admin_orders.php");
    exit();
}

$applicationId = $_GET['id'];

// İşlem mesajları
$successMessage = '';
$errorMessage = '';

// İşlem yapılmışsa (ödeme durumu, belge onayı vb.)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_payment'])) {
        $paymentId = $_POST['payment_id'];
        $paymentStatus = $_POST['payment_status'];
        
        // Ödeme durumunu güncelle
        $updatePaymentQuery = "UPDATE company_payments SET status = ? WHERE id = ? AND registration_id = ?";
        $updatePaymentStmt = $conn->prepare($updatePaymentQuery);
        $updatePaymentStmt->bind_param("sii", $paymentStatus, $paymentId, $applicationId);
        
        if ($updatePaymentStmt->execute()) {
            // Şirket durumunu güncelle
            updateCompanyStatus($conn, $applicationId);
            $successMessage = "Ödeme durumu başarıyla güncellendi.";
        } else {
            $errorMessage = "Ödeme durumu güncellenirken bir hata oluştu.";
        }
    } elseif (isset($_POST['update_document'])) {
        $documentId = $_POST['document_id'];
        $documentStatus = $_POST['document_status'];
        $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
        
        // Belge durumunu güncelle
        $updateDocumentQuery = "UPDATE company_documents SET status = ?, notes = ?, approved_by = ? WHERE id = ?";
        $updateDocumentStmt = $conn->prepare($updateDocumentQuery);
        $updateDocumentStmt->bind_param("ssii", $documentStatus, $notes, $_SESSION['user_id'], $documentId);
        
        if ($updateDocumentStmt->execute()) {
            // Şirket durumunu güncelle
            updateCompanyStatus($conn, $applicationId);
            $successMessage = "Belge durumu başarıyla güncellendi.";
        } else {
            $errorMessage = "Belge durumu güncellenirken bir hata oluştu.";
        }
    } elseif (isset($_POST['update_company_status'])) {
        $status = $_POST['status'];
        $currentStep = $_POST['current_step'];
        $estimatedCompletion = $_POST['estimated_completion'];
        $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
        
        // Şirket durumunu güncelle
        $statusQuery = "SELECT * FROM company_status WHERE registration_id = ?";
        $statusStmt = $conn->prepare($statusQuery);
        $statusStmt->bind_param("i", $applicationId);
        $statusStmt->execute();
        $statusResult = $statusStmt->get_result();
        
        if ($statusResult->num_rows > 0) {
            // Mevcut durumu güncelle
            $updateStatusQuery = "UPDATE company_status SET status = ?, current_step = ?, estimated_completion = ?, notes = ?, assigned_to = ?, updated_at = NOW() WHERE registration_id = ?";
            $updateStatusStmt = $conn->prepare($updateStatusQuery);
            $updateStatusStmt->bind_param("ssssii", $status, $currentStep, $estimatedCompletion, $notes, $_SESSION['user_id'], $applicationId);
            
            if ($updateStatusStmt->execute()) {
                $successMessage = "Şirket durumu başarıyla güncellendi.";
            } else {
                $errorMessage = "Şirket durumu güncellenirken bir hata oluştu.";
            }
        } else {
            // Yeni durum kaydı oluştur
            $insertStatusQuery = "INSERT INTO company_status (registration_id, status, current_step, estimated_completion, notes, assigned_to, created_at, updated_at) 
                                 VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())";
            $insertStatusStmt = $conn->prepare($insertStatusQuery);
            $insertStatusStmt->bind_param("issssi", $applicationId, $status, $currentStep, $estimatedCompletion, $notes, $_SESSION['user_id']);
            
            if ($insertStatusStmt->execute()) {
                $successMessage = "Şirket durumu başarıyla eklendi.";
            } else {
                $errorMessage = "Şirket durumu eklenirken bir hata oluştu.";
            }
        }
    }
}

// Başvuru bilgilerini getir
$query = "SELECT cr.*, cd.*, cs.*, u.email, u.username, u.created_at as user_created_at, u.status as user_status
          FROM company_registrations cr 
          LEFT JOIN company_details cd ON cr.id = cd.registration_id
          LEFT JOIN company_status cs ON cr.id = cs.registration_id
          LEFT JOIN users u ON cr.user_id = u.id
          WHERE cr.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $applicationId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: admin_orders.php");
    exit();
}

$application = $result->fetch_assoc();

// Şirketin belgelerini getir
// $application değişkeninde şirket bilgilerini almış olduk
// Şirketin belgelerini getir
$documentsQuery = "SELECT * FROM company_documents WHERE registration_id = ? ORDER BY created_at DESC";
$documentsStmt = $conn->prepare($documentsQuery);
$documentsStmt->bind_param("i", $applicationId);
$documentsStmt->execute();
$documentsResult = $documentsStmt->get_result();
$documents = [];

while ($doc = $documentsResult->fetch_assoc()) {
    $documents[] = $doc;
}

// Şirketin ödeme bilgilerini getir
$paymentsQuery = "SELECT * FROM company_payments WHERE registration_id = ? ORDER BY created_at DESC";
$paymentsStmt = $conn->prepare($paymentsQuery);
$paymentsStmt->bind_param("i", $applicationId);
$paymentsStmt->execute();
$paymentsResult = $paymentsStmt->get_result();
$payments = [];

while ($payment = $paymentsResult->fetch_assoc()) {
    $payments[] = $payment;
}

// Şirketin seçtiği hizmetleri getir
$servicesQuery = "SELECT * FROM company_services WHERE registration_id = ?";
$servicesStmt = $conn->prepare($servicesQuery);
$servicesStmt->bind_param("i", $applicationId);
$servicesStmt->execute();
$servicesResult = $servicesStmt->get_result();
$services = $servicesResult->fetch_assoc();

// Durum güncellemesi için yardımcı fonksiyon
function updateCompanyStatus($conn, $registrationId) {
    // Belge durumunu kontrol et
    $documentsQuery = "SELECT COUNT(*) as total_docs, 
                             SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_docs, 
                             SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_docs 
                      FROM company_documents 
                      WHERE registration_id = ?";
    $documentsStmt = $conn->prepare($documentsQuery);
    $documentsStmt->bind_param("i", $registrationId);
    $documentsStmt->execute();
    $documentsResult = $documentsStmt->get_result();
    $docStatus = $documentsResult->fetch_assoc();

    // Ödeme durumunu kontrol et
    $paymentQuery = "SELECT status FROM company_payments WHERE registration_id = ? ORDER BY created_at DESC LIMIT 1";
    $paymentStmt = $conn->prepare($paymentQuery);
    $paymentStmt->bind_param("i", $registrationId);
    $paymentStmt->execute();
    $paymentResult = $paymentStmt->get_result();
    $paymentStatus = ($paymentResult->num_rows > 0) ? $paymentResult->fetch_assoc()['status'] : 'pending';

    // Mevcut durumu kontrol et
    $statusQuery = "SELECT * FROM company_status WHERE registration_id = ?";
    $statusStmt = $conn->prepare($statusQuery);
    $statusStmt->bind_param("i", $registrationId);
    $statusStmt->execute();
    $statusResult = $statusStmt->get_result();

    // Yeni durum ve adım belirle
    $newStatus = 'pending';
    $currentStep = 'Başvuru alındı';


    if ($paymentStatus === 'completed') {
        if ($docStatus['total_docs'] > 2) {
            if ($docStatus['approved_docs'] >= 3) {
                // Tüm belgeler onaylandıysa
                $newStatus = 'in_progress';
                $currentStep = 'Şirket açılış işlemleri';
            } elseif ($docStatus['rejected_docs'] > 0) {
                // Reddedilen belge varsa
                $newStatus = 'documents_required';
                $currentStep = 'Belge düzeltme gerekiyor';
            } else {
                // Onay bekleyen belgeler
                $newStatus = 'documents_required';
                $currentStep = 'Belge kontrolü';
            }
        } else {
            // Belge yok ama ödeme tamam
            $newStatus = 'documents_required';
            $currentStep = 'Belge bekleniyor';
        }
    } else {
        // Ödeme tamamlanmadı
        $newStatus = 'payment_required';
        $currentStep = 'Ödeme bekleniyor';
    }

    if ($statusResult->num_rows > 0) {
        // Mevcut durumu güncelle
        $currentStatus = $statusResult->fetch_assoc();
        
        // Eğer durum "completed" ise, değiştirme (manuel olarak completed yapılmışsa otomatik değişmesin)
        if ($currentStatus['status'] === 'completed') {
            return;
        }
        
        $updateQuery = "UPDATE company_status SET status = ?, current_step = ?, updated_at = NOW() WHERE registration_id = ?";
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param("ssi", $newStatus, $currentStep, $registrationId);
        $updateStmt->execute();
    } else {
        // Yeni durum kaydı oluştur
        $estimatedCompletion = date('Y-m-d', strtotime('+10 days'));
        
        $insertQuery = "INSERT INTO company_status (registration_id, status, current_step, estimated_completion, created_at, updated_at) 
                        VALUES (?, ?, ?, ?, NOW(), NOW())";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param("isss", $registrationId, $newStatus, $currentStep, $estimatedCompletion);
        $insertStmt->execute();

    }

    }

// Durum etiketleri ve renkleri
$statusLabels = [
    'pending' => 'Belge Bekliyor',
    'payment_required' => 'Ödeme Bekliyor',
    'documents_required' => 'Belgeler İnceleniyor',
    'in_progress' => 'İşlemde',
    'completed' => 'Tamamlandı',
    'rejected' => 'Reddedildi',
    'cancelled' => 'İptal Edildi'
];

$statusColors = [
    'pending' => 'bg-gray-100 text-gray-800',
    'payment_required' => 'bg-orange-100 text-orange-800',
    'documents_required' => 'bg-purple-100 text-purple-800',
    'in_progress' => 'bg-blue-100 text-blue-800',
    'completed' => 'bg-green-100 text-green-800',
    'rejected' => 'bg-red-100 text-red-800',
    'cancelled' => 'bg-gray-100 text-gray-800'
];

// Belge durumları
$documentStatusLabels = [
    'pending' => 'İnceleniyor',
    'approved' => 'Onaylandı',
    'rejected' => 'Reddedildi'
];

// Sayfa başlığı
$pageTitle = "Başvuru #" . $applicationId . " Detayları";

include "header.php";
?>

<main class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12">
    <div class="2xl:flex 2xl:space-x-[48px]">
        <div class="w-full">
            <!-- Üst Başlık ve Geri Butonu -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center">
                    <a href="admin_orders.php" class="mr-4 inline-flex items-center justify-center rounded-full bg-bgray-100 p-2 hover:bg-bgray-200">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 12H5M12 19l-7-7 7-7"></path>
                        </svg>
                    </a>
                    <div>
                        <h2 class="text-2xl font-bold text-bgray-900"><?php echo $pageTitle; ?></h2>
                        <p class="text-sm font-medium text-bgray-600 mt-1">
                            <?php echo date('d.m.Y H:i', strtotime($application['created_at'])); ?> tarihinde oluşturuldu
                        </p>
                    </div>
                </div>
                <div class="flex items-center space-x-3">
                    <button type="button" data-modal-target="statusUpdateModal" class="inline-flex items-center justify-center rounded-md border border-success-500 bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600 transition duration-150">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-2">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                        Durumu Güncelle
                    </button>
                </div>
            </div>
            
            <!-- Başarılı/Hata Mesajları -->
            <?php if (!empty($successMessage)): ?>
            <div class="mb-6 bg-success-50 border border-success-200 text-success-700 px-4 py-3 rounded">
                <p><?php echo $successMessage; ?></p>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($errorMessage)): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
                <p><?php echo $errorMessage; ?></p>
            </div>
            <?php endif; ?>
            
            <!-- Başvuru Durumu Kartı -->
            <div class="mb-6 w-full rounded-lg bg-white p-6 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-4">
                    <h3 class="text-lg font-semibold text-bgray-900">Başvuru Durumu</h3>
                    <?php
                    $status = $application['status'] ?? 'pending';
                    $statusClass = isset($statusColors[$status]) ? $statusColors[$status] : 'bg-gray-100 text-gray-800';
                    $statusLabel = isset($statusLabels[$status]) ? $statusLabels[$status] : 'Beklemede';
                    ?>
                    <span class="inline-block px-4 py-1.5 rounded-full text-sm font-medium <?php echo $statusClass; ?>">
                        <?php echo $statusLabel; ?>
                    </span>
                </div>
                
                <div class="border-t border-bgray-200 pt-4">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div>
                            <p class="text-sm text-bgray-600 mb-1">Güncel Adım</p>
                            <p class="text-base font-medium text-bgray-900">
                                <?php echo !empty($application['current_step']) ? htmlspecialchars($application['current_step']) : 'Başvuru alındı'; ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-bgray-600 mb-1">Tahmini Tamamlanma</p>
                            <p class="text-base font-medium text-bgray-900">
                                <?php echo !empty($application['estimated_completion']) ? date('d.m.Y', strtotime($application['estimated_completion'])) : '-'; ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-bgray-600 mb-1">Son Güncelleme</p>
                            <p class="text-base font-medium text-bgray-900">
                                <?php echo !empty($application['updated_at']) ? date('d.m.Y H:i', strtotime($application['updated_at'])) : '-'; ?>
                            </p>
                        </div>
                    </div>
                    
                    <?php if (!empty($application['notes'])): ?>
                    <div class="mt-4 bg-gray-50 p-3 rounded-lg">
                        <p class="text-sm text-bgray-600 mb-1">Notlar</p>
                        <p class="text-sm text-bgray-900"><?php echo nl2br(htmlspecialchars($application['notes'])); ?></p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Bu kodu admin_order_detail.php dosyasında "Belgeler Tablosu" başlığının hemen üstüne ekleyin -->

<!-- Belge Yükleme Kartı -->
<div class="mb-6 w-full rounded-lg bg-white p-6 shadow-sm">
    <div class="flex items-center justify-between mb-4">
        <h3 class="text-lg font-semibold text-bgray-900">Yeni Belge Yükle</h3>
    </div>
    
    <form action="admin_document_upload.php" method="POST" enctype="multipart/form-data" class="space-y-4">
        <input type="hidden" name="registration_id" value="<?php echo $applicationId; ?>">
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Belge Adı -->
            <div>
                <label for="document_name" class="block text-sm font-medium text-gray-700 mb-1">Belge Adı <span class="text-red-500">*</span></label>
                <input type="text" id="document_name" name="document_name" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
            </div>
            
            <!-- Belge Türü -->
            <div>
                <label for="document_type" class="block text-sm font-medium text-gray-700 mb-1">Belge Türü <span class="text-red-500">*</span></label>
                <select id="document_type" name="document_type" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    <option value="">Tür Seçiniz</option>
                    <option value="identity">Kimlik Belgesi</option>
                    <option value="address_proof">Adres Kanıtı</option>
                    <option value="company_formation">Şirket Kuruluş</option>
                    <option value="tax">Vergi Belgesi</option>
                    <option value="bank_info">Banka Bilgileri</option>
                    <option value="other">Diğer</option>
                </select>
            </div>
        </div>
        
        <!-- Belge Dosyası -->
        <div>
            <label for="document_file" class="block text-sm font-medium text-gray-700 mb-1">Belge Dosyası <span class="text-red-500">*</span></label>
            <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md">
                <div class="space-y-1 text-center">
                    <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <div class="flex text-sm text-gray-600">
                        <label for="document_file" class="relative cursor-pointer bg-white rounded-md font-medium text-success-600 hover:text-success-500 focus-within:outline-none">
                            <span>Dosya Seç</span>
                            <input id="document_file" name="document_file" type="file" class="sr-only" required>
                        </label>
                        <p class="pl-1">veya sürükleyip bırakın</p>
                    </div>
                    <p class="text-xs text-gray-500">
                        PNG, JPG, PDF, DOC, DOCX, XLS, XLSX dosyaları (maks. 10MB)
                    </p>
                </div>
            </div>
            <div id="file-name-display" class="mt-2 text-sm text-gray-600 hidden">
                Seçilen dosya: <span id="selected-file-name" class="font-medium"></span>
            </div>
        </div>
        
        <!-- Durum Seçimi -->
        <div>
            <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Belge Durumu</label>
            <select id="status" name="status" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                <option value="pending">İnceleniyor</option>
                <option value="approved" selected>Onaylandı</option>
                <option value="rejected">Reddedildi</option>
            </select>
        </div>
        
        <!-- Notlar -->
        <div>
            <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notlar</label>
            <textarea id="notes" name="notes" rows="2" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="Belge ile ilgili notlar (opsiyonel)"></textarea>
        </div>
        
        <div class="pt-2">
            <button type="submit" class="inline-flex items-center justify-center rounded-md bg-success-500 px-4 py-2 text-sm font-medium text-white hover:bg-success-600">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                </svg>
                Belgeyi Yükle
            </button>
        </div>
    </form>
</div>

<script>
// Dosya seçildiğinde dosya adını göster
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('document_file');
    const fileNameDisplay = document.getElementById('file-name-display');
    const selectedFileName = document.getElementById('selected-file-name');
    
    fileInput.addEventListener('change', function() {
        if (fileInput.files.length > 0) {
            selectedFileName.textContent = fileInput.files[0].name;
            fileNameDisplay.classList.remove('hidden');
        } else {
            fileNameDisplay.classList.add('hidden');
        }
    });
});
</script>
            
            <!-- Başvuru Bilgileri ve Müşteri Bilgileri -->
            <div class="mb-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Şirket Bilgileri -->
                <div class="w-full rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-bgray-900 mb-4">Şirket Bilgileri</h3>
                    <dl class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <dt class="text-sm font-medium text-bgray-600">Şirket Adı</dt>
                            <dd class="text-sm font-semibold text-bgray-900">
                                <?php echo !empty($application['company_name']) ? htmlspecialchars($application['company_name']) : '-'; ?>
                            </dd>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <dt class="text-sm font-medium text-bgray-600">Şirket Türü</dt>
                            <dd class="text-sm font-semibold text-bgray-900">
                                <?php 
                                $companyTypes = [
                                    'llc' => 'LLC',
                                    'c-corp' => 'C Corporation',
                                    'other' => 'Diğer'
                                ];
                                echo isset($companyTypes[$application['company_type']]) ? 
                                    $companyTypes[$application['company_type']] : 
                                    (!empty($application['company_type']) ? ucfirst($application['company_type']) : '-');
                                ?>
                            </dd>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <dt class="text-sm font-medium text-bgray-600">Eyalet</dt>
                            <dd class="text-sm font-semibold text-bgray-900">
                                <?php 
                                $states = [
                                    'delaware' => 'Delaware',
                                    'wyoming' => 'Wyoming',
                                    'nevada' => 'Nevada'
                                ];
                                echo isset($states[$application['state']]) ? 
                                    $states[$application['state']] : 
                                    (!empty($application['state']) ? ucfirst($application['state']) : '-');
                                ?>
                            </dd>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <dt class="text-sm font-medium text-bgray-600">Ortak Sayısı</dt>
                            <dd class="text-sm font-semibold text-bgray-900">
                                <?php echo !empty($application['partner_count']) ? $application['partner_count'] : '1'; ?>
                            </dd>
                        </div>
                    </dl>
                </div>
                
                <!-- Müşteri Bilgileri -->
                <div class="w-full rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-bgray-900 mb-4">Müşteri Bilgileri</h3>
                    <dl class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <dt class="text-sm font-medium text-bgray-600">Ad Soyad</dt>
                            <dd class="text-sm font-semibold text-bgray-900">
                                <?php echo htmlspecialchars($application['first_name'] . ' ' . $application['last_name']); ?>
                            </dd>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <dt class="text-sm font-medium text-bgray-600">E-posta</dt>
                            <dd class="text-sm font-semibold text-bgray-900">
                                <?php echo htmlspecialchars($application['email']); ?>
                            </dd>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <dt class="text-sm font-medium text-bgray-600">Telefon</dt>
                            <dd class="text-sm font-semibold text-bgray-900">
                                <?php echo htmlspecialchars($application['phone']); ?>
                            </dd>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <dt class="text-sm font-medium text-bgray-600">Doğum Tarihi</dt>
                            <dd class="text-sm font-semibold text-bgray-900">
                                <?php echo date('d.m.Y', strtotime($application['birth_date'])); ?>
                            </dd>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <dt class="text-sm font-medium text-bgray-600">Üyelik Tarihi</dt>
                            <dd class="text-sm font-semibold text-bgray-900">
                                <?php echo !empty($application['user_created_at']) ? date('d.m.Y', strtotime($application['user_created_at'])) : '-'; ?>
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>
            
            <!-- Hizmet Bilgileri ve Ödeme Detayları -->
            <div class="mb-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Seçilen Hizmetler -->
                <div class="w-full rounded-lg bg-white p-6 shadow-sm">
                    <h3 class="text-lg font-semibold text-bgray-900 mb-4">Seçilen Hizmetler</h3>
                    
                    <?php if (isset($services) && !empty($services)): ?>
                    <div class="space-y-3">
                        <div class="flex justify-between items-center py-2 border-b border-bgray-200">
                            <span class="text-sm font-medium text-bgray-600">Vergi Paketi</span>
                            <span class="text-sm font-semibold text-bgray-900">
                                <?php echo $services['tax_package'] ? 'Evet' : 'Hayır'; ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-bgray-200">
                            <span class="text-sm font-medium text-bgray-600">ITIN Servisi</span>
                            <span class="text-sm font-semibold text-bgray-900">
                                <?php echo $services['itin_service'] ? 'Evet' : 'Hayır'; ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-bgray-200">
                            <span class="text-sm font-medium text-bgray-600">EIN Başvurusu</span>
                            <span class="text-sm font-semibold text-bgray-900">
                                <?php echo $services['ein_application'] ? 'Evet' : 'Hayır'; ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-bgray-200">
                            <span class="text-sm font-medium text-bgray-600">Express ITIN</span>
                            <span class="text-sm font-semibold text-bgray-900">
                                <?php echo $services['express_itin'] ? 'Evet' : 'Hayır'; ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-bgray-200">
                            <span class="text-sm font-medium text-bgray-600">Adres Paketi</span>
                            <span class="text-sm font-semibold text-bgray-900">
                                <?php echo $services['address_package'] ? 'Evet' : 'Hayır'; ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-bgray-200">
                            <span class="text-sm font-medium text-bgray-600">Danışmanlık Hizmeti</span>
                            <span class="text-sm font-semibold text-bgray-900">
                                <?php echo $services['consulting_service'] ? 'Evet' : 'Hayır'; ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-bgray-200">
                            <span class="text-sm font-medium text-bgray-600">FINCEN/BOI Raporu</span>
                            <span class="text-sm font-semibold text-bgray-900">
                                <?php echo $services['fincen_boi_report'] ? 'Evet' : 'Hayır'; ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 border-b border-bgray-200">
                            <span class="text-sm font-medium text-bgray-600">Eyalet Ücreti</span>
                            <span class="text-sm font-semibold text-bgray-900">
                                $<?php echo number_format($services['state_fee'], 2); ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-2 font-semibold">
                            <span class="text-base text-bgray-900">Toplam Tutar</span>
                            <span class="text-base text-bgray-900">
                                $<?php echo number_format($services['total_amount'], 2); ?>
                            </span>
                        </div>
                    </div>
                    <?php else: ?>
                    <p class="text-center text-sm text-bgray-600 py-4">Hizmet bilgisi bulunamadı.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Ödeme Bilgileri -->
                <div class="w-full rounded-lg bg-white p-6 shadow-sm">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-semibold text-bgray-900">Ödeme Bilgileri</h3>
                        <button type="button" data-modal-target="paymentUpdateModal" class="text-sm text-success-600 hover:text-success-700 font-medium">
                            Ödeme Durumunu Güncelle
                        </button>
                    </div>
                    
                    <?php if (count($payments) > 0): ?>
                    <div class="space-y-4">
                        <?php foreach ($payments as $index => $payment): ?>
                        <div class="rounded-lg border <?php echo $index === 0 ? 'border-success-300 bg-success-50' : 'border-bgray-200'; ?> p-4">
                            <div class="flex justify-between items-center mb-2">
                                <span class="text-sm font-medium text-bgray-900">
                                    <?php echo $payment['payment_method'] === 'credit_card' ? 'Kredi Kartı' : ($payment['payment_method'] === 'bank_transfer' ? 'Banka Transferi' : ucfirst($payment['payment_method'])); ?>
                                </span>
                                <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-medium 
                                    <?php 
                                    echo $payment['status'] === 'completed' ? 'bg-green-100 text-green-800' : 
                                        ($payment['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 
                                        ($payment['status'] === 'failed' ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-800')); 
                                    ?>">
                                    <?php 
                                    echo $payment['status'] === 'completed' ? 'Tamamlandı' : 
                                        ($payment['status'] === 'pending' ? 'Beklemede' : 
                                        ($payment['status'] === 'failed' ? 'Başarısız' : 
                                        ($payment['status'] === 'refunded' ? 'İade Edildi' : ucfirst($payment['status'])))); 
                                    ?>
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-sm">
                                <div>
                                    <span class="text-bgray-600">Tutar:</span>
                                    <span class="font-medium text-bgray-900">$<?php echo number_format($payment['amount'], 2); ?></span>
                                </div>
                                <div>
                                    <span class="text-bgray-600">Tarih:</span>
                                    <span class="font-medium text-bgray-900"><?php echo date('d.m.Y', strtotime($payment['created_at'])); ?></span>
                                </div>
                                <?php if (!empty($payment['transaction_id'])): ?>
                                <div class="col-span-2">
                                    <span class="text-bgray-600">İşlem ID:</span>
                                    <span class="font-medium text-bgray-900"><?php echo htmlspecialchars($payment['transaction_id']); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($payment['notes'])): ?>
                                <div class="col-span-2">
                                    <span class="text-bgray-600">Notlar:</span>
                                    <span class="font-medium text-bgray-900"><?php echo htmlspecialchars($payment['notes']); ?></span>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- İlk ödeme için güncelleme butonu -->
                            <?php if ($index === 0 && $payment['status'] !== 'completed'): ?>
                            <div class="mt-3 pt-3 border-t border-bgray-200">
                                <form action="" method="POST">
                                    <input type="hidden" name="registration_id" value="<?php echo $applicationId; ?>">
                                    <input type="hidden" name="payment_id" value="<?php echo $payment['id']; ?>">
                                    <input type="hidden" name="payment_status" value="completed">
                                    <button type="submit" name="update_payment" class="w-full text-sm text-center px-3 py-2 bg-success-500 text-white rounded-md hover:bg-success-600 transition">
                                        Ödemeyi Onayla
                                    </button>
                                </form>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <p class="text-center text-sm text-bgray-600 py-4">Ödeme bilgisi bulunamadı.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Belgeler Tablosu -->
            <div class="mb-6 w-full rounded-lg bg-white px-[24px] py-[20px] shadow-sm">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold text-bgray-900">Yüklenen Belgeler</h3>
                </div>
                
                <div class="max-w-full overflow-x-auto">
                    <?php if (count($documents) > 0): ?>
                    <table class="w-full table-auto">
                        <thead>
                            <tr class="border-b border-bgray-300 pb-[14px]">
                                <th class="min-w-[250px] py-4 text-left text-base font-medium text-bgray-600 pl-0">Belge Adı</th>
                                <th class="min-w-[150px] py-4 text-left text-base font-medium text-bgray-600">Belge Türü</th>
                                <th class="min-w-[120px] py-4 text-left text-base font-medium text-bgray-600">Durum</th>
                                <th class="min-w-[120px] py-4 text-left text-base font-medium text-bgray-600">Yükleme Tarihi</th>
                                <th class="min-w-[150px] py-4 text-right text-base font-medium text-bgray-600 pr-0">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documents as $document): ?>
                            <tr class="border-b border-bgray-300 last:border-b-0">
                                <td class="py-4 pl-0">
                                    <div class="flex items-center gap-3">
                                        <?php
                                        // Belge tipine göre icon seç
                                        $fileExtension = pathinfo($document['file_path'], PATHINFO_EXTENSION);
                                        $iconClass = 'text-gray-400';
                                        
                                        if (in_array(strtolower($fileExtension), ['pdf'])) {
                                            $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . '" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>';
                                        } elseif (in_array(strtolower($fileExtension), ['jpg', 'jpeg', 'png'])) {
                                            $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . '" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>';
                                        } elseif (in_array(strtolower($fileExtension), ['doc', 'docx'])) {
                                            $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . '" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>';
                                        } else {
                                            $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . '" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>';
                                        }
                                        
                                        echo $iconHtml;
                                        ?>
                                        <div>
                                            <h5 class="font-medium text-bgray-900"><?php echo htmlspecialchars($document['document_name']); ?></h5>
                                            <span class="text-sm text-bgray-500"><?php echo strtoupper($fileExtension); ?> Dosyası</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4">
                                    <div class="text-base text-bgray-900">
                                        <?php
                                        $docTypes = [
                                            'identity' => 'Kimlik Belgesi',
                                            'address_proof' => 'Adres Kanıtı',
                                            'company_formation' => 'Şirket Kuruluş',
                                            'tax' => 'Vergi Belgesi',
                                            'bank_info' => 'Banka Bilgileri',
                                            'other' => 'Diğer'
                                        ];
                                        echo isset($docTypes[$document['document_type']]) ? $docTypes[$document['document_type']] : ucfirst($document['document_type']);
                                        ?>
                                    </div>
                                </td>
                                <td class="py-4">
                                    <?php
                                    $statusClasses = [
                                        'pending' => 'bg-yellow-100 text-yellow-800',
                                        'approved' => 'bg-green-100 text-green-800',
                                        'rejected' => 'bg-red-100 text-red-800'
                                    ];
                                    
                                    $statusLabel = isset($documentStatusLabels[$document['status']]) ? $documentStatusLabels[$document['status']] : ucfirst($document['status']);
                                    $statusClass = isset($statusClasses[$document['status']]) ? $statusClasses[$document['status']] : 'bg-gray-100 text-gray-800';
                                    ?>
                                    <span class="inline-block px-3 py-1 rounded-full text-xs font-medium <?php echo $statusClass; ?>">
                                        <?php echo $statusLabel; ?>
                                    </span>
                                </td>
                                <td class="py-4">
                                    <span class="text-base text-bgray-900">
                                        <?php echo date('d.m.Y', strtotime($document['created_at'])); ?>
                                    </span>
                                </td>
                                <td class="py-4 text-right">
                                    <div class="flex justify-end items-center space-x-3">
                                        <a href="../app/<?php echo htmlspecialchars($document['file_path']); ?>" target="_blank" class="inline-flex items-center justify-center px-3 py-1.5 rounded-md bg-info-50 text-info-500 text-sm font-medium hover:bg-info-100 transition duration-150">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            Görüntüle
                                        </a>
                                        
                                        <?php if ($document['status'] === 'pending'): ?>
                                        <button type="button" data-document-id="<?php echo $document['id']; ?>" data-document-name="<?php echo htmlspecialchars($document['document_name']); ?>" class="approve-document inline-flex items-center justify-center px-3 py-1.5 rounded-md bg-success-50 text-success-500 text-sm font-medium hover:bg-success-100 transition duration-150">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                            </svg>
                                            Onayla
                                        </button>
                                        
                                        <button type="button" data-document-id="<?php echo $document['id']; ?>" data-document-name="<?php echo htmlspecialchars($document['document_name']); ?>" class="reject-document inline-flex items-center justify-center px-3 py-1.5 rounded-md bg-red-50 text-red-500 text-sm font-medium hover:bg-red-100 transition duration-150">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                            Reddet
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
                        <h3 class="text-xl font-bold text-gray-900 mb-2">Henüz belge yüklenmemiş</h3>
                        <p class="text-gray-600 mb-6">Müşteri henüz belge yüklememiş veya tüm belgeler silinmiş.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Durum Güncelleme Modal -->
    <div id="statusUpdateModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg w-full max-w-md mx-4 md:mx-auto">
            <div class="flex justify-between items-center px-6 py-4 border-b">
                <h3 class="text-lg font-semibold text-gray-900">Durumu Güncelle</h3>
                <button type="button" class="close-modal text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <form action="" method="POST" class="p-6">
                <input type="hidden" name="registration_id" value="<?php echo $applicationId; ?>">
                
                <div class="space-y-4">
                    <!-- Durum -->
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Durum</label>
                        <select id="status" name="status" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0">
                            <?php foreach ($statusLabels as $key => $label): ?>
                                <option value="<?php echo $key; ?>" <?php echo isset($application['status']) && $application['status'] === $key ? 'selected' : ''; ?>>
                                    <?php echo $label; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Güncel Adım -->
                    <div>
                        <label for="current_step" class="block text-sm font-medium text-gray-700 mb-1">Güncel Adım</label>
                        <input type="text" id="current_step" name="current_step" value="<?php echo isset($application['current_step']) ? htmlspecialchars($application['current_step']) : 'Başvuru alındı'; ?>" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <!-- Tahmini Tamamlanma -->
                    <div>
                        <label for="estimated_completion" class="block text-sm font-medium text-gray-700 mb-1">Tahmini Tamamlanma</label>
                        <input type="date" id="estimated_completion" name="estimated_completion" value="<?php echo isset($application['estimated_completion']) ? date('Y-m-d', strtotime($application['estimated_completion'])) : date('Y-m-d', strtotime('+10 days')); ?>" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0">
                    </div>
                    
                    <!-- Notlar -->
                    <div>
                        <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notlar</label>
                        <textarea id="notes" name="notes" rows="3" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0"><?php echo isset($application['notes']) ? htmlspecialchars($application['notes']) : ''; ?></textarea>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" class="close-modal px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-500">
                        İptal
                    </button>
                    <button type="submit" name="update_company_status" class="px-4 py-2 bg-success-500 text-white text-sm font-medium rounded-md hover:bg-success-600 focus:outline-none">
                        Kaydet
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Ödeme Güncelleme Modal -->
    <div id="paymentUpdateModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg w-full max-w-md mx-4 md:mx-auto">
            <div class="flex justify-between items-center px-6 py-4 border-b">
                <h3 class="text-lg font-semibold text-gray-900">Ödeme Durumunu Güncelle</h3>
                <button type="button" class="close-modal text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <form action="" method="POST" class="p-6">
                <input type="hidden" name="registration_id" value="<?php echo $applicationId; ?>">
                
                <div class="space-y-4">
                    <!-- Ödeme Seçimi -->
                    <div>
                        <label for="payment_id" class="block text-sm font-medium text-gray-700 mb-1">Ödeme</label>
                        <select id="payment_id" name="payment_id" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0">
                            <?php foreach ($payments as $payment): ?>
                                <option value="<?php echo $payment['id']; ?>">
                                    #<?php echo $payment['id']; ?> - $<?php echo number_format($payment['amount'], 2); ?> (<?php echo date('d.m.Y', strtotime($payment['created_at'])); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <!-- Ödeme Durumu -->
                    <div>
                        <label for="payment_status" class="block text-sm font-medium text-gray-700 mb-1">Durum</label>
                        <select id="payment_status" name="payment_status" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0">
                            <option value="pending">Beklemede</option>
                            <option value="completed">Tamamlandı</option>
                            <option value="failed">Başarısız</option>
                            <option value="refunded">İade Edildi</option>
                        </select>
                    </div>
                    
                    <!-- İşlem ID (opsiyonel) -->
                    <div>
                        <label for="transaction_id" class="block text-sm font-medium text-gray-700 mb-1">İşlem ID (Opsiyonel)</label>
                        <input type="text" id="transaction_id" name="transaction_id" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0" placeholder="Ödeme işlem numarası">
                    </div>
                    
                    <!-- Notlar (opsiyonel) -->
                    <div>
                        <label for="payment_notes" class="block text-sm font-medium text-gray-700 mb-1">Notlar (Opsiyonel)</label>
                        <textarea id="payment_notes" name="payment_notes" rows="2" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0" placeholder="Ödeme ile ilgili notlar"></textarea>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" class="close-modal px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-500">
                        İptal
                    </button>
                    <button type="submit" name="update_payment" class="px-4 py-2 bg-success-500 text-white text-sm font-medium rounded-md hover:bg-success-600 focus:outline-none">
                        Kaydet
                    </button>
                </div>
            </form>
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
            
            <form action="" method="POST" class="p-6">
                <input type="hidden" name="document_id" id="approve_document_id">
                <input type="hidden" name="document_status" value="approved">
                
                <div>
                    <p class="text-gray-700 mb-4">
                        "<span id="approve_document_name" class="font-medium"></span>" belgesini onaylamak istediğinize emin misiniz?
                    </p>
                    
                    <div>
                        <label for="approve_notes" class="block text-sm font-medium text-gray-700 mb-1">Notlar (Opsiyonel)</label>
                        <textarea id="approve_notes" name="notes" rows="2" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0" placeholder="Belge ile ilgili notlar"></textarea>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" class="close-modal px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-500">
                        İptal
                    </button>
                    <button type="submit" name="update_document" class="px-4 py-2 bg-success-500 text-white text-sm font-medium rounded-md hover:bg-success-600 focus:outline-none" style="
    background-color: darkseagreen;
">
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
            
            <form action="" method="POST" class="p-6">
                <input type="hidden" name="document_id" id="reject_document_id">
                <input type="hidden" name="document_status" value="rejected">
                
                <div>
                    <p class="text-gray-700 mb-4">
                        "<span id="reject_document_name" class="font-medium"></span>" belgesini reddetmek istediğinize emin misiniz?
                    </p>
                    
                    <div>
                        <label for="reject_notes" class="block text-sm font-medium text-gray-700 mb-1">Red Nedeni <span class="text-red-500">*</span></label>
                        <textarea id="reject_notes" name="notes" rows="3" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0" placeholder="Belgenin reddedilme nedeni"></textarea>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" class="close-modal px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-500">
                        İptal
                    </button>
                    <button type="submit" name="update_document" class="px-4 py-2 bg-red-500 text-white text-sm font-medium rounded-md hover:bg-red-600 focus:outline-none" style="background-color: indianred;">
                        Reddet
                    </button>
                </div>
            </form>
        </div>
    </div>

<script>
// Modal işlemleri
document.addEventListener('DOMContentLoaded', function() {
    // Tüm modaller için kapatma işlevi
    function setupModal(triggerSelector, modalId) {
        const triggers = document.querySelectorAll(triggerSelector);
        const modal = document.getElementById(modalId);
        const closeButtons = modal.querySelectorAll('.close-modal');
        
        triggers.forEach(trigger => {
            trigger.addEventListener('click', () => {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            });
        });
        
        closeButtons.forEach(button => {
            button.addEventListener('click', () => {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            });
        });
        
        // Modal dışına tıklama
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }
        });
    }
    
    // Durum güncelleme modalı
    setupModal('[data-modal-target="statusUpdateModal"]', 'statusUpdateModal');
    
    // Ödeme güncelleme modalı
    setupModal('[data-modal-target="paymentUpdateModal"]', 'paymentUpdateModal');
    
    // Belge onaylama modalı
    const approveButtons = document.querySelectorAll('.approve-document');
    const approveModal = document.getElementById('documentApproveModal');
    
    approveButtons.forEach(button => {
        button.addEventListener('click', () => {
            const documentId = button.getAttribute('data-document-id');
            const documentName = button.getAttribute('data-document-name');
            
            document.getElementById('approve_document_id').value = documentId;
            document.getElementById('approve_document_name').textContent = documentName;
            
            approveModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        });
    });
    
    // Belge reddetme modalı
    const rejectButtons = document.querySelectorAll('.reject-document');
    const rejectModal = document.getElementById('documentRejectModal');
    
    rejectButtons.forEach(button => {
        button.addEventListener('click', () => {
            const documentId = button.getAttribute('data-document-id');
            const documentName = button.getAttribute('data-document-name');
            
            document.getElementById('reject_document_id').value = documentId;
            document.getElementById('reject_document_name').textContent = documentName;
            
            rejectModal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        });
    });
    
    // Belge modallarının kapatma butonları
    const documentCloseButtons = document.querySelectorAll('#documentApproveModal .close-modal, #documentRejectModal .close-modal');
    
    documentCloseButtons.forEach(button => {
        button.addEventListener('click', function() {
            const modal = this.closest('.fixed');
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        });
    });
    
    // Belge modalları dışına tıklama
    const documentModals = [approveModal, rejectModal];
    documentModals.forEach(modal => {
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }
        });
    });
});
</script>

<?php include "admin_footer.php"; ?>