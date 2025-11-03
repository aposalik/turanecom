<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Oturum kontrolü
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Şirket ID kontrolü
if (!isset($_SESSION['selected_company_id'] ) ) {
    header("Location: index.php?bilgi=yetkiyok");
    exit();
}

$companyId = $_SESSION['selected_company_id'];

// Şirket bilgilerini al
$companyQuery = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state 
                FROM company_registrations cr 
                LEFT JOIN company_details cd ON cr.id = cd.registration_id 
                WHERE cr.id = ? AND cr.user_id = ?";

$companyStmt = $conn->prepare($companyQuery);
$companyStmt->bind_param("ii", $companyId, $_SESSION['user_id']);
$companyStmt->execute();
$companyResult = $companyStmt->get_result();

if ($companyResult->num_rows === 0) {
    // Kullanıcı bu şirkete erişim yetkisine sahip değil veya şirket mevcut değil
    header("Location: index.php?bilgi=yetkiyok");
    exit();
}

$company = $companyResult->fetch_assoc();

// Şirketin mevcut belgelerini getir
$documentsQuery = "SELECT * FROM company_documents WHERE registration_id = ? ORDER BY created_at DESC";
$documentsStmt = $conn->prepare($documentsQuery);
$documentsStmt->bind_param("i", $companyId);
$documentsStmt->execute();
$documentsResult = $documentsStmt->get_result();
$documents = [];

while ($doc = $documentsResult->fetch_assoc()) {
    $documents[] = $doc;
}

// Belge yükleme işlemi
$uploadMessage = '';
$uploadError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_document'])) {
    $documentType = $_POST['document_type'];
    $documentName = $_POST['document_name'];
    
    // Dosya kontrolü
    if (isset($_FILES['document_file']) && $_FILES['document_file']['error'] === UPLOAD_ERR_OK) {
        $fileType = $_FILES['document_file']['type'];
        $fileSize = $_FILES['document_file']['size'];
        $fileName = $_FILES['document_file']['name'];
        $tempPath = $_FILES['document_file']['tmp_name'];
        
        // Dosya uzantısını al
        $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
        
        // İzin verilen dosya tipleri
        $allowedExtensions = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
        
        if (!in_array(strtolower($fileExtension), $allowedExtensions)) {
            $uploadError = "Desteklenmeyen dosya formatı. Sadece PDF, JPG, PNG, DOC ve DOCX dosyaları kabul edilmektedir.";
        } elseif ($fileSize > 5 * 1024 * 1024) { // 5MB limit
            $uploadError = "Dosya boyutu çok büyük. Maksimum dosya boyutu 5MB'dır.";
        } else {
            // Dosya yükleme klasörü
            $uploadDir = 'assets/documents/';
            
            // Klasör yoksa oluştur
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            // Dosya adını benzersiz yap
            $newFileName = time() . '_' . $companyId . '_' . preg_replace('/[^A-Za-z0-9\-\.]/', '', $fileName);
            $filePath = $uploadDir . $newFileName;
            
            // Dosyayı yükle
            if (move_uploaded_file($tempPath, $filePath)) {
                // Dosya bilgisini veritabanına kaydet
                $insertQuery = "INSERT INTO company_documents (registration_id, document_type, document_name, file_path, file_type, file_size, status, uploaded_by, created_at) 
                                VALUES (?, ?, ?, ?, ?, ?, 'pending', ?, NOW())";
                
                $insertStmt = $conn->prepare($insertQuery);
                $relativePath = 'assets/documents/' . $newFileName;
                $insertStmt->bind_param("issssii", $companyId, $documentType, $documentName, $relativePath, $fileType, $fileSize, $_SESSION['user_id']);
                
                if ($insertStmt->execute()) {
                    $uploadMessage = "Belge başarıyla yüklendi.";
                    
                    // Belgeleri yeniden yükle
                    $documentsStmt->execute();
                    $documentsResult = $documentsStmt->get_result();
                    $documents = [];
                    
                    while ($doc = $documentsResult->fetch_assoc()) {
                        $documents[] = $doc;
                    }
                    updateCompanyStatus($conn, $companyId);

                } else {
                    $uploadError = "Belge kaydedilirken bir hata oluştu: " . $conn->error;
                }
            } else {
                $uploadError = "Dosya yüklenirken bir hata oluştu.";
            }
        }
    } else {
        $uploadError = "Lütfen bir dosya seçin.";
    }
}

// Belge silme işlemi
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $documentId = $_GET['delete'];
    
    // Belgenin bu kullanıcıya ait olduğunu kontrol et
    $checkQuery = "SELECT cd.* FROM company_documents cd 
                  JOIN company_registrations cr ON cd.registration_id = cr.id 
                  WHERE cd.id = ? AND cr.user_id = ?";
    
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("ii", $documentId, $_SESSION['user_id']);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        $document = $checkResult->fetch_assoc();
        
        // Dosyayı sil
        if (file_exists('../' . $document['file_path'])) {
            unlink('../' . $document['file_path']);
        }
        
        // Veritabanından kaydı sil
        $deleteQuery = "DELETE FROM company_documents WHERE id = ?";
        $deleteStmt = $conn->prepare($deleteQuery);
        $deleteStmt->bind_param("i", $documentId);
        
        if ($deleteStmt->execute()) {
            $uploadMessage = "Belge başarıyla silindi.";
            
            // Belgeleri yeniden yükle
            $documentsStmt->execute();
            $documentsResult = $documentsStmt->get_result();
            $documents = [];
            
            while ($doc = $documentsResult->fetch_assoc()) {
                $documents[] = $doc;
            }
        } else {
            $uploadError = "Belge silinirken bir hata oluştu.";
        }
    }
}


function updateCompanyStatus($conn, $companyId) {
    // Öncelikle şirketin mevcut durumunu kontrol et
    $statusQuery = "SELECT * FROM company_status WHERE registration_id = ?";
    $statusStmt = $conn->prepare($statusQuery);
    $statusStmt->bind_param("i", $companyId);
    $statusStmt->execute();
    $statusResult = $statusStmt->get_result();
    
    // Güncel belge sayısını kontrol et
    $documentsQuery = "SELECT COUNT(*) as document_count FROM company_documents WHERE registration_id = ?";
    $documentsStmt = $conn->prepare($documentsQuery);
    $documentsStmt->bind_param("i", $companyId);
    $documentsStmt->execute();
    $documentsResult = $documentsStmt->get_result();
    $documentData = $documentsResult->fetch_assoc();
    $documentCount = $documentData['document_count'];
    
    // Ödeme durumunu kontrol et
    $paymentQuery = "SELECT * FROM company_payments WHERE registration_id = ? AND status = 'completed'";
    $paymentStmt = $conn->prepare($paymentQuery);
    $paymentStmt->bind_param("i", $companyId);
    $paymentStmt->execute();
    $paymentResult = $paymentStmt->get_result();
    $paymentCompleted = $paymentResult->num_rows > 0;
    
    if ($statusResult->num_rows > 0) {
        // Mevcut bir durum kaydı var, güncelle
        $status = $statusResult->fetch_assoc();
        $currentStatus = $status['status'];
        $newStatus = $currentStatus; // Varsayılan olarak mevcut durumu koru
        
        // Belge yüklenmişse ve durum "pending" ise
        if ($documentCount > 0 && $currentStatus == 'pending') {
            // Eğer ödeme de tamamlanmışsa, durumu "documents_required" olarak güncelle
            if ($paymentCompleted) {
                $newStatus = 'documents_required';
            } else {
                // Ödemesi tamamlanmamışsa, durumu "payment_required" olarak güncelle
                $newStatus = 'payment_required';
            }
        }
        
        // Durumu güncelle (eğer bir değişiklik varsa)
        if ($newStatus != $currentStatus) {
            $updateQuery = "UPDATE company_status SET status = ?, current_step = ?, updated_at = NOW() WHERE registration_id = ?";
            $updateStmt = $conn->prepare($updateQuery);
            
            $currentStep = '';
            switch ($newStatus) {
                case 'documents_required':
                    $currentStep = 'Belge kontrolü';
                    break;
                case 'payment_required':
                    $currentStep = 'Ödeme bekleniyor';
                    break;
                case 'in_progress':
                    $currentStep = 'Şirket açılış işlemleri';
                    break;
                case 'completed':
                    $currentStep = 'Şirket kurulumu tamamlandı';
                    break;
                default:
                    $currentStep = 'Başvuru alındı';
            }
            
            $updateStmt->bind_param("ssi", $newStatus, $currentStep, $companyId);
            $updateStmt->execute();
        }
    } else {
        // Durum kaydı yoksa, yeni bir kayıt oluştur
        $initialStatus = 'pending';
        if ($documentCount > 0) {
            if ($paymentCompleted) {
                $initialStatus = 'documents_required';
            } else {
                $initialStatus = 'payment_required';
            }
        }
        
        $currentStep = '';
        switch ($initialStatus) {
            case 'documents_required':
                $currentStep = 'Belge kontrolü';
                break;
            case 'payment_required':
                $currentStep = 'Ödeme bekleniyor';
                break;
            default:
                $currentStep = 'Başvuru alındı';
        }
        
        // Tahmini tamamlanma tarihi (örneğin, 10 gün sonra)
        $estimatedCompletion = date('Y-m-d', strtotime('+10 days'));
        
        $insertQuery = "INSERT INTO company_status (registration_id, status, current_step, estimated_completion, created_at, updated_at) 
                       VALUES (?, ?, ?, ?, NOW(), NOW())";
        $insertStmt = $conn->prepare($insertQuery);
        $insertStmt->bind_param("isss", $companyId, $initialStatus, $currentStep, $estimatedCompletion);
        $insertStmt->execute();
    }
    
    // Session'daki şirket bilgilerini güncelle
    if (isset($_SESSION['selected_company_id']) && $_SESSION['selected_company_id'] == $companyId) {
        // Şirket bilgilerini yeniden çek
        $companyQuery = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state, 
                         cs.status as application_status, cs.current_step, cs.estimated_completion
                         FROM company_registrations cr 
                         LEFT JOIN company_details cd ON cr.id = cd.registration_id
                         LEFT JOIN company_status cs ON cr.id = cs.registration_id
                         WHERE cr.id = ?";
        
        $companyStmt = $conn->prepare($companyQuery);
        $companyStmt->bind_param("i", $companyId);
        $companyStmt->execute();
        $companyResult = $companyStmt->get_result();
        
        if ($companyResult->num_rows > 0) {
            $_SESSION['selected_company'] = $companyResult->fetch_assoc();
        }
    }
}

// Sayfa başlığı
$pageTitle = !empty($company['company_name']) ? 
             htmlspecialchars($company['company_name']) . ' - Belge Yönetimi' : 
             'Şirket Belgeleri';

include "header.php";
?>

<main class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12">
    <div class="2xl:flex 2xl:space-x-[48px]">
        <div class="w-full">
            <!-- Üst Başlık ve Yeni Belge Ekleme Butonu -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-bgray-900"><?php echo $pageTitle; ?></h2>
                    <p class="text-sm font-medium text-bgray-600 mt-1">Şirketiniz için gerekli tüm belgeleri buradan yönetebilirsiniz.</p>
                </div>
                <button id="openUploadModal" class="inline-flex items-center gap-2.5 rounded-lg bg-success-500 py-3 px-6 text-white hover:bg-success-600 transition duration-300">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="5" x2="12" y2="19"></line>
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                    </svg>
                    <span class="text-sm font-semibold">Yeni Belge Ekle</span>
                </button>
            </div>
            
            <!-- Başarılı/Hata Mesajları -->
            <?php if (!empty($uploadMessage)): ?>
            <div class="mb-6 bg-success-50 border border-success-200 text-success-700 px-4 py-3 rounded">
                <p><?php echo $uploadMessage; ?></p>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($uploadError)): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
                <p><?php echo $uploadError; ?></p>
            </div>
            <?php endif; ?>
            
            <!-- Mevcut Belgeler Tablosu -->
            <div class="w-full rounded-lg bg-white px-[24px] py-[20px] dark:bg-darkblack-600">
                <div class="max-w-full overflow-x-auto">
                    <?php if (count($documents) > 0): ?>
                    <table class="w-full table-auto">
                        <thead>
                            <tr class="border-b border-bgray-300 pb-[14px] dark:border-darkblack-400">
                                <th class="min-w-[250px] py-4 text-left text-base font-medium text-bgray-600 dark:text-bgray-50 pl-0">Belge Adı</th>
                                <th class="min-w-[150px] py-4 text-left text-base font-medium text-bgray-600 dark:text-bgray-50">Belge Türü</th>
                                <th class="min-w-[120px] py-4 text-left text-base font-medium text-bgray-600 dark:text-bgray-50">Durum</th>
                                <th class="min-w-[120px] py-4 text-left text-base font-medium text-bgray-600 dark:text-bgray-50">Not</th>
                                <th class="min-w-[120px] py-4 text-left text-base font-medium text-bgray-600 dark:text-bgray-50">Yükleme Tarihi</th>
                                <th class="min-w-[100px] py-4 text-right text-base font-medium text-bgray-600 dark:text-bgray-50 pr-0">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($documents as $document): ?>
                            <tr class="border-b border-bgray-300 last:border-b-0 dark:border-darkblack-400">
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
                                            <h5 class="font-medium text-bgray-900 dark:text-white"><?php echo htmlspecialchars($document['document_name']); ?></h5>
                                            <span class="text-sm text-bgray-500"><?php echo strtoupper($fileExtension); ?> Dosyası</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4">
                                    <div class="text-base text-bgray-900 dark:text-white">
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
                                        'pending' => 'bg-warning-50 text-warning-500',
                                        'approved' => 'bg-success-50 text-success-500',
                                        'rejected' => 'bg-red-50 text-red-500'
                                    ];
                                    $statusLabels = [
                                        'pending' => 'İnceleniyor',
                                        'approved' => 'Onaylandı',
                                        'rejected' => 'Reddedildi'
                                    ];
                                    
                                    $statusClass = isset($statusClasses[$document['status']]) ? $statusClasses[$document['status']] : 'bg-gray-50 text-gray-500';
                                    $statusLabel = isset($statusLabels[$document['status']]) ? $statusLabels[$document['status']] : ucfirst($document['status']);
                                    ?>
                                    <span class="inline-block px-3 py-1 rounded-full text-xs font-medium <?php echo $statusClass; ?>">
                                        <?php echo $statusLabel; ?>
                                    </span>
                                </td>
                                <td class="py-4">
                                    <span class="text-base text-bgray-900 dark:text-white">
                                        <?php echo ( ($document['notes'])); ?>
                                    </span>
                                </td>
                                <td class="py-4">
                                    <span class="text-base text-bgray-900 dark:text-white">
                                        <?php echo date('d.m.Y', strtotime($document['created_at'])); ?>
                                    </span>
                                </td>
                                <td class="py-4 text-right">
                                    <div class="flex justify-end items-center space-x-4">
                                        <a href="<?php echo htmlspecialchars($document['file_path']); ?>" target="_blank" class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-info-50 text-info-500 hover:bg-info-100 transition duration-150" title="Görüntüle">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </a>
                                        <a href="<?php echo htmlspecialchars($document['file_path']); ?>" download class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-success-50 text-success-500 hover:bg-success-100 transition duration-150" title="İndir">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                            </svg>
                                        </a>
                                        <?php if ($document['status'] === 'pending'): ?>
                                        <a href="?id=<?php echo $companyId; ?>&delete=<?php echo $document['id']; ?>" onclick="return confirm('Bu belgeyi silmek istediğinize emin misiniz?');" class="inline-flex items-center justify-center w-8 h-8 rounded-md bg-red-50 text-red-500 hover:bg-red-100 transition duration-150" title="Sil">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </a>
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
                        <h3 class="text-xl font-bold text-gray-900 mb-2">Henüz belge yok</h3>
                        <p class="text-gray-600 mb-6">Şirket kurulum işlemlerinin başlaması için gerekli belgeleri yükleyin.</p>
                        <button id="noDocsUploadBtn" class="inline-flex items-center px-4 py-2 bg-success-500 text-white rounded-md hover:bg-success-600 focus:outline-none transition">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            İlk Belgeyi Yükle
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Belge Türleri ve Açıklamaları -->
            <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-lg p-6 shadow-sm">
                    <h3 class="text-lg font-semibold mb-4">Hangi Belgeleri Yüklemeliyim?</h3>
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <div class="flex-shrink-0 h-6 w-6 flex items-center justify-center rounded-full bg-blue-100 text-blue-600 mr-3">
                                <span class="text-xs font-medium">1</span>
                            </div>
                            <div>
                                <h4 class="font-medium text-gray-900">Kimlik Belgesi</h4>
                                <p class="text-sm text-gray-600">Pasaport, ehliyet veya kimlik kartı gibi resmi kimlik belgeleriniz.</p>
                            </div>
                        </div>
                        <div class="flex items-start">
                            <div class="flex-shrink-0 h-6 w-6 flex items-center justify-center rounded-full bg-blue-100 text-blue-600 mr-3">
                                <span class="text-xs font-medium">2</span>
                            </div>
                            <div>
                                <h4 class="font-medium text-gray-900">Adres Kanıtı</h4>
                                <p class="text-sm text-gray-600">Son 3 aya ait fatura veya banka ekstresi gibi adres gösterir belgeler.</p>
                            </div>
                        </div>
                       
                    </div>
                </div>
                
                <div class="bg-white rounded-lg p-6 shadow-sm">
                    <h3 class="text-lg font-semibold mb-4">Belge Yükleme İpuçları</h3>
                    <ul class="space-y-2 text-sm text-gray-600">
                        <li class="flex items-start">
                            <svg class="h-5 w-5 text-success-500 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Dosyalarınızı PDF, JPG, PNG veya DOC formatında yükleyin.
                        </li>
                        <li class="flex items-start">
                            <svg class="h-5 w-5 text-success-500 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Dosya boyutu 5MB'ı geçmemelidir.
                        </li>
                        <li class="flex items-start">
                            <svg class="h-5 w-5 text-success-500 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Belgelerin net ve okunaklı olduğundan emin olun.
                        </li>
                        <li class="flex items-start">
                            <svg class="h-5 w-5 text-success-500 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Her belgeye anlaşılır bir isim verin.
                        </li>
                        <li class="flex items-start">
                            <svg class="h-5 w-5 text-success-500 mr-2 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Belgelerin onaylanması genellikle 1-2 iş günü sürer.
                        </li>
                    </ul>
                </div>
            </div>
            
            <!-- Destek Bilgisi -->
            <div class="mt-8 bg-gray-50 rounded-lg p-6">
                <p class="text-center text-gray-600">
                    Belge yükleme ile ilgili sorunuz mu var?
                    <a href="support.php" class="text-success-600 hover:text-success-700 font-medium">Destek ekibimize ulaşın</a>
                </p>
            </div>
        </div>
    </div>
    
<!-- Belge Yükleme Modal (Popup) -->
<div id="uploadModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg w-full max-w-md mx-4 md:mx-auto overflow-hidden">
        <div class="flex justify-between items-center px-6 py-4 border-b">
            <h3 class="text-lg font-semibold text-gray-900">Yeni Belge Yükle</h3>
            <button id="closeUploadModal" class="text-gray-400 hover:text-gray-500">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        
        <form action="documents.php?id=<?php echo $companyId; ?>" method="POST" enctype="multipart/form-data" class="p-6">
            <div class="space-y-4">
                <!-- Belge Türü Seçimi -->
                <div>
                    <label for="document_type" class="block text-sm font-medium text-gray-700 mb-1">Belge Türü*</label>
                    <select id="document_type" name="document_type" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0">
                        <option value="">Belge türü seçin</option>
                        <option value="identity">Kimlik Belgesi</option>
                        <option value="address_proof">Adres Kanıtı</option>
                        <option value="company_formation">Şirket Kuruluş</option>
                        <option value="tax">Vergi Belgesi</option>
                        <option value="bank_info">Banka Bilgileri</option>
                        <option value="other">Diğer</option>
                    </select>
                </div>
                
                <!-- Belge Adı -->
                <div>
                    <label for="document_name" class="block text-sm font-medium text-gray-700 mb-1">Belge Adı*</label>
                    <input type="text" id="document_name" name="document_name" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0" placeholder="Örn: Pasaport, Fatura, vb.">
                </div>
                
                <!-- Dosya Seçimi -->
                <div>
                    <label for="document_file" class="block text-sm font-medium text-gray-700 mb-1">Dosya Seçin*</label>
                    <div class="border-2 border-dashed border-gray-300 rounded-lg p-4 text-center hover:bg-gray-50 transition relative">
                        <input type="file" id="document_file" name="document_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                        <div id="file-content">
                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <div class="text-sm mt-2 text-gray-600">
                                <span id="file-name">Dosya seçmek için tıklayın veya sürükleyin</span>
                                <p class="text-xs text-gray-500 mt-1">PDF, JPG, PNG veya DOC (Maks. 5MB)</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gray-50 p-3 rounded-lg text-sm text-gray-600">
                    <p class="flex items-center">
                        <svg class="h-5 w-5 text-yellow-500 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Belgelerin incelenmesi genellikle 1-2 iş günü sürer.
                    </p>
                </div>
            </div>
            
            <div class="mt-6 flex justify-end space-x-3">
                <button type="button" id="cancelUpload" class="px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-500">
                    İptal
                </button>
                <button type="submit" name="upload_document" class="px-4 py-2 bg-success-500 text-white text-sm font-medium rounded-md hover:bg-success-600 focus:outline-none">
                    Belgeyi Yükle
                </button>
            </div>
        </form>
    </div>
</div>

<script src="./assets/js/jquery-3.6.0.min.js"></script>
    <script src="./assets/js/aos.js"></script>
    <script src="./assets/js/slick.min.js"></script>
    <script>
      AOS.init();
    </script>
    <script src="./assets/js/quill.min.js"></script>
    <script src="./assets/js/main.js"></script>
    <script src="./assets/js/chart.js"></script>

<!-- JavaScript - Modal İşlemleri -->
<script>
    // DOM elementlerini seç
    const uploadModal = document.getElementById('uploadModal');
    const openUploadModalBtn = document.getElementById('openUploadModal');
    const closeUploadModalBtn = document.getElementById('closeUploadModal');
    const cancelUploadBtn = document.getElementById('cancelUpload');
    const noDocsUploadBtn = document.getElementById('noDocsUploadBtn');
    const fileInput = document.getElementById('document_file');
    const fileName = document.getElementById('file-name');
    
    // Modal'ı aç
    function openModal() {
        uploadModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden'; // Sayfanın kaydırılmasını engelle
    }
    
    // Modal'ı kapat
    function closeModal() {
        uploadModal.classList.add('hidden');
        document.body.style.overflow = ''; // Sayfanın kaydırılmasını tekrar etkinleştir
        fileInput.value = ''; // Dosya seçimini sıfırla
        fileName.textContent = 'Dosya seçmek için tıklayın veya sürükleyin';
    }
    
    // Event listeners
    if (openUploadModalBtn) {
        openUploadModalBtn.addEventListener('click', openModal);
    }
    
    if (closeUploadModalBtn) {
        closeUploadModalBtn.addEventListener('click', closeModal);
    }
    
    if (cancelUploadBtn) {
        cancelUploadBtn.addEventListener('click', closeModal);
    }
    
    if (noDocsUploadBtn) {
        noDocsUploadBtn.addEventListener('click', openModal);
    }
    
    // Modal dışına tıklandığında kapatma
    uploadModal.addEventListener('click', function(e) {
        if (e.target === uploadModal) {
            closeModal();
        }
    });
    
    // Dosya seçildiğinde dosya adını göster
    fileInput.addEventListener('change', function() {
        if (fileInput.files.length > 0) {
            fileName.textContent = fileInput.files[0].name;
            
            // Dosya boyutu kontrolü
            const fileSize = fileInput.files[0].size / 1024 / 1024; // MB cinsinden
            if (fileSize > 5) {
                alert('Dosya boyutu 5MB\'dan büyük olamaz!');
                fileInput.value = '';
                fileName.textContent = 'Dosya seçmek için tıklayın veya sürükleyin';
            }
        } else {
            fileName.textContent = 'Dosya seçmek için tıklayın veya sürükleyin';
        }
    });
    
    // Sürükle bırak işlemleri
    const dropArea = document.querySelector('.border-dashed');
    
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
        dropArea.classList.add('bg-gray-50');
    }
    
    function unhighlight() {
        dropArea.classList.remove('bg-gray-50');
    }
    
    dropArea.addEventListener('drop', handleDrop, false);
    
    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        fileInput.files = files;
        
        if (files.length > 0) {
            fileName.textContent = files[0].name;
            
            // Dosya boyutu kontrolü
            const fileSize = files[0].size / 1024 / 1024; // MB cinsinden
            if (fileSize > 5) {
                alert('Dosya boyutu 5MB\'dan büyük olamaz!');
                fileInput.value = '';
                fileName.textContent = 'Dosya seçmek için tıklayın veya sürükleyin';
            }
        }
    }
</script>

</main>

<?php include "footer.php"; ?>

<?php
include "script.php";
?>