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
        
        // Update payment status in transactions table
        $updatePaymentQuery = "UPDATE transactions SET status = ? WHERE id = ?";
        $updatePaymentStmt = $conn->prepare($updatePaymentQuery);
        $updatePaymentStmt->bind_param("si", $paymentStatus, $paymentId);
        
        if ($updatePaymentStmt->execute()) {
            $successMessage = "Ödeme durumu başarıyla güncellendi.";
        } else {
            $errorMessage = "Ödeme durumu güncellenirken bir hata oluştu.";
        }
    } elseif (isset($_POST['update_document'])) {
        $documentId = $_POST['document_id'];
        $documentStatus = $_POST['document_status'];
        $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
        
        // Kolonları kontrol et ve ekle
        $checkColumns = $conn->query("SHOW COLUMNS FROM user_documents LIKE 'status'");
        if ($checkColumns->num_rows == 0) {
            $conn->query("ALTER TABLE user_documents ADD COLUMN status VARCHAR(50) DEFAULT 'pending'");
        }
        $checkColumns = $conn->query("SHOW COLUMNS FROM user_documents LIKE 'notes'");
        if ($checkColumns->num_rows == 0) {
            $conn->query("ALTER TABLE user_documents ADD COLUMN notes TEXT");
        }
        $checkColumns = $conn->query("SHOW COLUMNS FROM user_documents LIKE 'acknowledged'");
        if ($checkColumns->num_rows == 0) {
            $conn->query("ALTER TABLE user_documents ADD COLUMN acknowledged TINYINT(1) DEFAULT 0");
        }
        
        // Belge durumunu güncelle
        $updateDocumentQuery = "UPDATE user_documents SET status = ?, notes = ?, acknowledged = 0 WHERE id = ?";
        $updateDocumentStmt = $conn->prepare($updateDocumentQuery);
        $updateDocumentStmt->bind_param("ssi", $documentStatus, $notes, $documentId);
        
        if ($updateDocumentStmt->execute()) {
            $successMessage = $documentStatus === 'approved' ? "Belge onaylandı." : "Belge reddedildi.";
        } else {
            $errorMessage = "Belge durumu güncellenirken bir hata oluştu.";
        }
    } elseif (isset($_POST['delete_document'])) {
        $documentId = $_POST['document_id'];
        
        // Belgeyi sil
        $deleteDocumentQuery = "DELETE FROM user_documents WHERE id = ?";
        $deleteDocumentStmt = $conn->prepare($deleteDocumentQuery);
        $deleteDocumentStmt->bind_param("i", $documentId);
        
        if ($deleteDocumentStmt->execute()) {
            $successMessage = "Belge silindi.";
        } else {
            $errorMessage = "Belge silinirken bir hata oluştu.";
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
$query = "SELECT ca.*, u.email, u.first_name, u.last_name, u.phone, u.created_at as user_created_at
          FROM company_applications ca
          LEFT JOIN users u ON ca.user_id = u.id
          WHERE ca.id = ?";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $applicationId);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    header("Location: admin_orders.php");
    exit();
}

$application = $result->fetch_assoc();

// Müşteri tarafından yüklenen belgeler (user_documents tablosundan, company_id ile filtrelenmiş)
$customerDocsQuery = "SELECT id, document_name, document_type, file_path, uploaded_at as created_at 
                      FROM user_documents 
                      WHERE user_id = ? AND (company_id = ? OR company_id IS NULL)
                      ORDER BY uploaded_at DESC";
$customerDocsStmt = $conn->prepare($customerDocsQuery);
$customerDocsStmt->bind_param("ii", $application['user_id'], $applicationId);
$customerDocsStmt->execute();
$customerDocsResult = $customerDocsStmt->get_result();
$customerDocuments = [];
while ($doc = $customerDocsResult->fetch_assoc()) {
    $customerDocuments[] = $doc;
}

// Admin tarafından yüklenen belgeler (company_documents tablosundan)
$adminDocsQuery = "SELECT * FROM company_documents WHERE registration_id = ? ORDER BY created_at DESC";
$adminDocsStmt = $conn->prepare($adminDocsQuery);
$adminDocsStmt->bind_param("i", $applicationId);
$adminDocsStmt->execute();
$adminDocsResult = $adminDocsStmt->get_result();
$adminDocuments = [];
while ($doc = $adminDocsResult->fetch_assoc()) {
    $adminDocuments[] = $doc;
}

$documents = array_merge($customerDocuments, $adminDocuments);

// Şirketin ödeme bilgilerini getir
$payments = [];

// Önce transactions tablosunu kontrol et
$checkTable = $conn->query("SHOW TABLES LIKE 'transactions'");
if ($checkTable && $checkTable->num_rows > 0) {
    $paymentsQuery = "SELECT * FROM transactions WHERE user_id = ? AND company_id = ? ORDER BY created_at DESC";
    $paymentsStmt = $conn->prepare($paymentsQuery);
    $paymentsStmt->bind_param("ii", $application['user_id'], $applicationId);
    $paymentsStmt->execute();
    $paymentsResult = $paymentsStmt->get_result();
    while ($payment = $paymentsResult->fetch_assoc()) {
        $payments[] = $payment;
    }
}

// Eğer transactions'da yoksa, eski yapıdan al
if (empty($payments) && !empty($application["transaction_id"])) {
    $payments[] = [
        "id" => 1,
        "amount" => $application["final_amount"],
        "status" => in_array($application["status"], ["paid", "completed", "processing"]) ? "completed" : "pending",
        "payment_method" => "bank_transfer",
        "transaction_id" => $application["transaction_id"],
        "created_at" => $application["created_at"],
        "notes" => "",
        "payment_details" => null
    ];
}
$selectedPackages = json_decode($application["selected_packages"] ?? "[]", true) ?: [];
$services = ["packages" => $selectedPackages, "total_amount" => $application["total_amount"] ?? 0, "final_amount" => $application["final_amount"] ?? 0];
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
            <div class="mb-6 rounded-xl border border-gray-200 bg-white p-6 shadow-lg">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center space-x-4">
                        <a href="admin_orders.php" class="inline-flex h-10 w-10 items-center justify-center rounded-lg bg-gray-100 hover:bg-gray-200 transition">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                        </a>
                        <div>
                            <h2 class="text-2xl font-bold text-gray-900"><?php echo !empty($application['company_name_1']) ? htmlspecialchars($application['company_name_1']) : 'Başvuru #' . $applicationId; ?></h2>
                            <p class="text-sm text-gray-500 mt-1">Başvuru #<?php echo $applicationId; ?> • <?php echo date('d.m.Y H:i', strtotime($application['created_at'])); ?></p>
                        </div>
                    </div>
                    <button type="button" data-modal-target="statusUpdateModal" class="inline-flex items-center justify-center rounded-lg bg-gradient-to-r from-blue-500 to-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-md hover:from-blue-600 hover:to-blue-700 transition">
                        <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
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
            <div class="mb-6 w-full rounded-xl border border-gray-200 bg-gradient-to-br from-white to-gray-50 p-6 shadow-lg">
                <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
                    <div class="flex items-center space-x-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gradient-to-br from-blue-500 to-blue-600">
                            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900">Başvuru Durumu</h3>
                    </div>
                    <?php
                    $status = $application['status'] ?? 'pending';
                    $statusClass = isset($statusColors[$status]) ? $statusColors[$status] : 'bg-gray-100 text-gray-800';
                    $statusLabel = isset($statusLabels[$status]) ? $statusLabels[$status] : 'Beklemede';
                    ?>
                    <span class="inline-block px-4 py-2 rounded-full text-sm font-semibold <?php echo $statusClass; ?>">
                        <?php echo $statusLabel; ?>
                    </span>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="rounded-lg bg-white border border-gray-200 p-4">
                        <p class="text-xs text-gray-500 mb-1">Güncel Adım</p>
                        <p class="text-sm font-semibold text-gray-900">
                            <?php echo !empty($application['current_step']) ? htmlspecialchars($application['current_step']) : 'Başvuru alındı'; ?>
                        </p>
                    </div>
                    <div class="rounded-lg bg-white border border-gray-200 p-4">
                        <p class="text-xs text-gray-500 mb-1">Tahmini Tamamlanma</p>
                        <p class="text-sm font-semibold text-gray-900">
                            <?php echo !empty($application['estimated_completion']) ? date('d.m.Y', strtotime($application['estimated_completion'])) : '-'; ?>
                        </p>
                    </div>
                    <div class="rounded-lg bg-white border border-gray-200 p-4">
                        <p class="text-xs text-gray-500 mb-1">Son Güncelleme</p>
                        <p class="text-sm font-semibold text-gray-900">
                            <?php echo !empty($application['updated_at']) ? date('d.m.Y H:i', strtotime($application['updated_at'])) : '-'; ?>
                        </p>
                    </div>
                </div>
                
                <?php if (!empty($application['notes'])): ?>
                <div class="mt-4 rounded-lg bg-blue-50 border border-blue-200 p-4">
                    <p class="text-xs font-medium text-blue-900 mb-1">Notlar</p>
                    <p class="text-sm text-blue-800"><?php echo nl2br(htmlspecialchars($application['notes'])); ?></p>
                </div>
                <?php endif; ?>
            </div>

            <!-- Bu kodu admin_order_detail.php dosyasında "Belgeler Tablosu" başlığının hemen üstüne ekleyin -->

            <!-- Başvuru Bilgileri ve Müşteri Bilgileri -->
            <div class="mb-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Şirket Bilgileri -->
                <div class="w-full rounded-xl border border-gray-200 bg-white p-6 shadow-lg">
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gradient-to-br from-purple-500 to-purple-600">
                            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900">Şirket Bilgileri</h3>
                    </div>
                    <dl class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <dt class="text-sm font-medium text-bgray-600">Şirket Adı</dt>
                            <dd class="text-sm font-semibold text-bgray-900">
                                <?php echo !empty($application['company_name_1']) ? htmlspecialchars($application['company_name_1']) : '-'; ?>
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
                                <?php echo !empty($application['state_code']) ? htmlspecialchars($application['state_code']) : '-'; ?>
                            </dd>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <dt class="text-sm font-medium text-bgray-600">Ortak Sayısı</dt>
                            <dd class="text-sm font-semibold text-bgray-900">
                                <?php 
                                $partnersData = json_decode($application['partners_data'] ?? '[]', true);
                                echo is_array($partnersData) ? count($partnersData) : '1';
                                ?>
                            </dd>
                        </div>
                    </dl>
                </div>
                
                <!-- Müşteri Bilgileri -->
                <div class="w-full rounded-xl border border-gray-200 bg-white p-6 shadow-lg">
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gradient-to-br from-orange-500 to-orange-600">
                            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900">Müşteri Bilgileri</h3>
                    </div>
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
                <div class="w-full rounded-xl border border-gray-200 bg-white p-6 shadow-lg">
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-indigo-600">
                            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900">Seçilen Hizmetler</h3>
                    </div>
                    
                    <?php if (isset($services['packages']) && count($services['packages']) > 0): ?>
                    <div class="space-y-3">
                        <?php foreach ($services['packages'] as $package): ?>
                        <div class="flex justify-between items-center py-2 border-b border-bgray-200">
                            <span class="text-sm font-medium text-bgray-600"><?php echo htmlspecialchars($package['name'] ?? 'Paket'); ?></span>
                            <span class="text-sm font-semibold text-bgray-900">$<?php echo number_format($package['price'] ?? 0, 2); ?></span>
                        </div>
                        <?php endforeach; ?>
                        <div class="flex justify-between items-center py-2 font-semibold">
                            <span class="text-base text-bgray-900">Toplam Tutar</span>
                            <span class="text-base text-bgray-900">
                                $<?php echo number_format($services['final_amount'], 2); ?>
                            </span>
                        </div>
                    </div>
                    <?php else: ?>
                    <p class="text-center text-sm text-bgray-600 py-4">Henüz paket seçilmemiş.</p>
                    <?php endif; ?>
                </div>
                
                <!-- Ödeme Bilgileri -->
                <div class="w-full rounded-xl border border-gray-200 bg-white p-6 shadow-lg">
                    <div class="flex items-center justify-between mb-4">
                        <div class="flex items-center space-x-3">
                            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gradient-to-br from-green-500 to-green-600">
                                <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            </div>
                            <h3 class="text-lg font-semibold text-gray-900">Ödeme Bilgileri</h3>
                        </div>
                        <button type="button" data-modal-target="paymentUpdateModal" class="text-sm text-blue-600 hover:text-blue-700 font-medium">
                            Güncelle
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
                                <?php 
                                // Dekont bilgisini kontrol et
                                $paymentDetails = !empty($payment['payment_details']) ? json_decode($payment['payment_details'], true) : [];
                                $receiptPath = $paymentDetails['receipt_path'] ?? $paymentDetails['receipt'] ?? $paymentDetails['receipt_url'] ?? null;
                                if (!empty($receiptPath)): 
                                ?>
                                <div class="col-span-2">
                                    <span class="text-bgray-600">Dekont:</span>
                                    <div class="mt-2 flex gap-2">
                                        <a href="../app/<?php echo htmlspecialchars($receiptPath); ?>" target="_blank" class="inline-flex items-center px-3 py-1.5 bg-blue-50 text-blue-700 rounded-md hover:bg-blue-100 text-sm font-medium transition">
                                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            Görüntüle
                                        </a>
                                        <a href="../app/<?php echo htmlspecialchars($receiptPath); ?>" download class="inline-flex items-center px-3 py-1.5 bg-green-50 text-green-700 rounded-md hover:bg-green-100 text-sm font-medium transition">
                                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                                            İndir
                                        </a>
                                    </div>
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
            <div class="mb-6 w-full rounded-xl border border-gray-200 bg-white p-6 shadow-lg">
                <div class="flex items-center justify-between mb-6">
                    <div class="flex items-center space-x-3">
                        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gradient-to-br from-yellow-500 to-yellow-600">
                            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900">Yüklenen Belgeler</h3>
                    </div>
                    <a href="#document-upload" class="inline-flex items-center justify-center rounded-lg bg-gradient-to-r from-green-500 to-green-600 px-4 py-2 text-sm font-semibold text-white shadow-md hover:from-green-600 hover:to-green-700 transition">
                        <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        Yeni Belge Yükle
                    </a>
                </div>
                
                <!-- Tabs -->
                <div class="mb-4 border-b border-gray-200">
                    <nav class="flex space-x-4">
                        <button type="button" onclick="switchTab('customer')" id="tab-customer" class="tab-button active px-4 py-2 text-sm font-medium border-b-2 border-blue-500 text-blue-600">
                            Müşteri Belgeleri (<?php echo count($customerDocuments); ?>)
                        </button>
                        <button type="button" onclick="switchTab('admin')" id="tab-admin" class="tab-button px-4 py-2 text-sm font-medium border-b-2 border-transparent text-gray-500 hover:text-gray-700">
                            Yüklediğim Belgeler (<?php echo count($adminDocuments); ?>)
                        </button>
                    </nav>
                </div>
                
                <!-- Customer Documents Tab -->
                <div id="content-customer" class="tab-content">
                    <?php if (count($customerDocuments) > 0): ?>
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
                            <?php foreach ($customerDocuments as $document): ?>
                            <tr class="border-b border-bgray-300 last:border-b-0" data-doc-id="<?php echo $document['id']; ?>">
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
                                <td class="py-4 status-cell">
                                    <?php
                                    $docStatus = $document['status'] ?? 'pending';
                                    $statusClasses = [
                                        'approved' => 'bg-green-100 text-green-800',
                                        'rejected' => 'bg-red-100 text-red-800',
                                        'pending' => 'bg-yellow-100 text-yellow-800'
                                    ];
                                    $statusLabels = [
                                        'approved' => 'Onaylandı',
                                        'rejected' => 'Reddedildi',
                                        'pending' => 'İncelemede'
                                    ];
                                    ?>
                                    <span class="inline-block px-3 py-1 rounded-full text-xs font-medium <?php echo $statusClasses[$docStatus] ?? 'bg-gray-100 text-gray-800'; ?>">
                                        <?php echo $statusLabels[$docStatus] ?? 'Yüklendi'; ?>
                                    </span>
                                </td>
                                <td class="py-4">
                                    <span class="text-base text-bgray-900">
                                        <?php echo date('d.m.Y', strtotime($document['created_at'])); ?>
                                    </span>
                                </td>
                                <td class="py-4 text-right actions-cell">
                                    <div class="flex justify-end items-center space-x-2">
                                        <a href="../app/<?php echo htmlspecialchars($document['file_path']); ?>" target="_blank" class="inline-flex items-center justify-center px-3 py-1.5 rounded-md bg-blue-50 text-blue-600 text-sm font-medium hover:bg-blue-100 transition duration-150">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                            Görüntüle
                                        </a>
                                        <?php if (($document['status'] ?? 'pending') !== 'approved'): ?>
                                        <button type="button" onclick="openApproveModal(<?php echo $document['id']; ?>, '<?php echo htmlspecialchars($document['document_name'], ENT_QUOTES); ?>', '<?php echo isset($docTypes[$document['document_type']]) ? $docTypes[$document['document_type']] : ucfirst($document['document_type']); ?>', '<?php echo date('d.m.Y', strtotime($document['created_at'])); ?>')" class="approve-btn inline-flex items-center justify-center px-3 py-1.5 rounded-md bg-green-50 text-green-600 text-sm font-medium hover:bg-green-100 transition duration-150">
                                            <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            Onayla
                                        </button>
                                        <?php endif; ?>
                                        <?php if (($document['status'] ?? 'pending') === 'pending'): ?>
                                        <button type="button" onclick="openRejectModal(<?php echo $document['id']; ?>, '<?php echo htmlspecialchars($document['document_name'], ENT_QUOTES); ?>', '<?php echo isset($docTypes[$document['document_type']]) ? $docTypes[$document['document_type']] : ucfirst($document['document_type']); ?>', '<?php echo date('d.m.Y', strtotime($document['created_at'])); ?>')" class="reject-btn inline-flex items-center justify-center px-3 py-1.5 rounded-md bg-orange-50 text-orange-600 text-sm font-medium hover:bg-orange-100 transition duration-150">
                                            <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                                            Reddet
                                        </button>
                                        <?php endif; ?>
                                        <button type="button" onclick="openDeleteModal(<?php echo $document['id']; ?>, '<?php echo htmlspecialchars($document['document_name'], ENT_QUOTES); ?>', '<?php echo isset($docTypes[$document['document_type']]) ? $docTypes[$document['document_type']] : ucfirst($document['document_type']); ?>', '<?php echo date('d.m.Y', strtotime($document['created_at'])); ?>')" class="inline-flex items-center justify-center px-3 py-1.5 rounded-md bg-red-50 text-red-600 text-sm font-medium hover:bg-red-100 transition duration-150">
                                            <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            Sil
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="py-12 text-center">
                        <svg class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        <p class="text-sm text-gray-600">Müşteri henüz belge yüklememiş.</p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Admin Documents Tab -->
                <div id="content-admin" class="tab-content hidden">
                    <?php if (count($adminDocuments) > 0): ?>
                    <table class="w-full table-auto">
                        <thead>
                            <tr class="border-b border-bgray-300 pb-[14px]">
                                <th class="min-w-[250px] py-4 text-left text-base font-medium text-bgray-600 pl-0">Belge Adı</th>
                                <th class="min-w-[150px] py-4 text-left text-base font-medium text-bgray-600">Belge Türü</th>
                                <th class="min-w-[120px] py-4 text-left text-base font-medium text-bgray-600">Yükleme Tarihi</th>
                                <th class="min-w-[150px] py-4 text-right text-base font-medium text-bgray-600 pr-0">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($adminDocuments as $document): ?>
                            <tr class="border-b border-bgray-300 last:border-b-0">
                                <td class="py-4 pl-0">
                                    <div class="flex items-center gap-3">
                                        <?php
                                        $fileExtension = pathinfo($document['file_path'], PATHINFO_EXTENSION);
                                        if (in_array(strtolower($fileExtension), ['pdf'])) {
                                            echo '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>';
                                        } elseif (in_array(strtolower($fileExtension), ['jpg', 'jpeg', 'png'])) {
                                            echo '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>';
                                        } else {
                                            echo '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>';
                                        }
                                        ?>
                                        <div>
                                            <h5 class="font-medium text-bgray-900"><?php echo htmlspecialchars($document['document_name']); ?></h5>
                                            <span class="text-sm text-bgray-500"><?php echo strtoupper($fileExtension); ?> Dosyası</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4">
                                    <?php
                                    $docTypes = ['identity' => 'Kimlik Belgesi', 'address_proof' => 'Adres Kanıtı', 'company_formation' => 'Şirket Kuruluş', 'tax' => 'Vergi Belgesi', 'bank_info' => 'Banka Bilgileri', 'other' => 'Diğer'];
                                    echo isset($docTypes[$document['document_type']]) ? $docTypes[$document['document_type']] : ucfirst($document['document_type']);
                                    ?>
                                </td>
                                <td class="py-4"><?php echo date('d.m.Y', strtotime($document['created_at'])); ?></td>
                                <td class="py-4 text-right">
                                    <div class="flex justify-end items-center space-x-3">
                                        <a href="<?php echo htmlspecialchars($document['file_path']); ?>" target="_blank" class="inline-flex items-center justify-center px-3 py-1.5 rounded-md bg-blue-50 text-blue-600 text-sm font-medium hover:bg-blue-100 transition">
                                            <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                            Görüntüle
                                        </a>
                                        <a href="<?php echo htmlspecialchars($document['file_path']); ?>" download class="inline-flex items-center justify-center px-3 py-1.5 rounded-md bg-green-50 text-green-600 text-sm font-medium hover:bg-green-100 transition">
                                            <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                                            İndir
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    <?php else: ?>
                    <div class="py-12 text-center">
                        <svg class="h-16 w-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                        <p class="text-sm text-gray-600">Henüz müşteri için belge yüklememişsiniz.</p>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <script>
        function switchTab(tab) {
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active', 'border-blue-500', 'text-blue-600');
                btn.classList.add('border-transparent', 'text-gray-500');
            });
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.add('hidden');
            });
            document.getElementById('tab-' + tab).classList.add('active', 'border-blue-500', 'text-blue-600');
            document.getElementById('tab-' + tab).classList.remove('border-transparent', 'text-gray-500');
            document.getElementById('content-' + tab).classList.remove('hidden');
        }
        </script>
<!-- Belge Yükleme Kartı -->
<div id="document-upload" class="mb-6 w-full rounded-xl border border-gray-200 bg-white p-6 shadow-lg">
    <div class="flex items-center space-x-3 mb-4">
        <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-gradient-to-br from-green-500 to-green-600">
            <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
        </div>
        <h3 class="text-lg font-semibold text-gray-900">Yeni Belge Yükle</h3>
    </div>
    
    <form action="admin_document_upload.php" method="POST" enctype="multipart/form-data" class="space-y-4">
        <input type="hidden" name="registration_id" value="<?php echo $applicationId; ?>">
        <input type="hidden" name="user_id" value="<?php echo $application['user_id']; ?>">
        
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
                <h3 class="text-lg font-semibold text-gray-900">Onaylamak istediğinize emin misiniz?</h3>
                <button type="button" onclick="closeApproveModal()" class="text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <form id="approveForm" class="p-6">
                <input type="hidden" name="document_id" id="approve_document_id">
                <input type="hidden" name="document_status" value="approved">
                <input type="hidden" name="update_document" value="1">
                
                <div class="bg-gray-50 rounded-lg p-4 mb-4">
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div class="text-gray-600">Ad:</div>
                        <div class="font-medium text-gray-900" id="approve_doc_name"></div>
                        <div class="text-gray-600">Tür:</div>
                        <div class="font-medium text-gray-900" id="approve_doc_type"></div>
                        <div class="text-gray-600">Tarih:</div>
                        <div class="font-medium text-gray-900" id="approve_doc_date"></div>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" onclick="closeApproveModal()" class="px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-gray-300 rounded-md" autofocus>
                        İptal
                    </button>
                    <button type="button" onclick="submitApprove()" id="approveBtn" class="px-4 py-2 bg-green-600 text-white text-sm font-medium rounded-md hover:bg-green-700 focus:outline-none">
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
                <h3 class="text-lg font-semibold text-gray-900">Reddetmek istediğinize emin misiniz?</h3>
                <button type="button" onclick="closeRejectModal()" class="text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <form id="rejectForm" class="p-6">
                <input type="hidden" name="document_id" id="reject_document_id">
                <input type="hidden" name="document_status" value="rejected">
                <input type="hidden" name="update_document" value="1">
                
                <div class="bg-gray-50 rounded-lg p-4 mb-4">
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div class="text-gray-600">Ad:</div>
                        <div class="font-medium text-gray-900" id="reject_doc_name"></div>
                        <div class="text-gray-600">Tür:</div>
                        <div class="font-medium text-gray-900" id="reject_doc_type"></div>
                        <div class="text-gray-600">Tarih:</div>
                        <div class="font-medium text-gray-900" id="reject_doc_date"></div>
                    </div>
                </div>
                
                <div>
                    <label for="reject_notes" class="block text-sm font-medium text-gray-700 mb-1">Reddetme nedeni</label>
                    <textarea id="reject_notes" name="notes" rows="3" class="w-full rounded-lg border border-gray-300 p-3 text-sm focus:border-red-300 focus:ring-0" placeholder="İsteğe bağlı açıklama…"></textarea>
                </div>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" onclick="closeRejectModal()" class="px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-gray-300 rounded-md" autofocus>
                        İptal
                    </button>
                    <button type="button" onclick="submitReject()" id="rejectBtn" class="px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-md hover:bg-red-700 focus:outline-none">
                        Reddet
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Belge Silme Modal -->
    <div id="documentDeleteModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
        <div class="bg-white rounded-lg w-full max-w-md mx-4 md:mx-auto">
            <div class="flex justify-between items-center px-6 py-4 border-b">
                <h3 class="text-lg font-semibold text-gray-900">Bu belgeyi silmek istediğinize emin misiniz?</h3>
                <button type="button" onclick="closeDeleteModal()" class="text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
            
            <form action="" method="POST" class="p-6">
                <input type="hidden" name="document_id" id="delete_document_id">
                
                <div class="bg-red-50 border border-red-200 rounded-lg p-4 mb-4">
                    <p class="text-sm text-red-800 mb-3">⚠️ Bu işlem geri alınamaz. Belge kalıcı olarak silinecektir.</p>
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div class="text-gray-600">Ad:</div>
                        <div class="font-medium text-gray-900" id="delete_doc_name"></div>
                        <div class="text-gray-600">Tür:</div>
                        <div class="font-medium text-gray-900" id="delete_doc_type"></div>
                        <div class="text-gray-600">Tarih:</div>
                        <div class="font-medium text-gray-900" id="delete_doc_date"></div>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end space-x-3">
                    <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 text-sm font-medium text-gray-700 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-gray-300 rounded-md" autofocus>
                        İptal
                    </button>
                    <button type="submit" name="delete_document" class="px-4 py-2 bg-red-600 text-white text-sm font-medium rounded-md hover:bg-red-700 focus:outline-none">
                        Belgeyi Sil
                    </button>
                </div>
            </form>
        </div>
    </div>

<script>
function showToast(message, type = 'success') {
    const toast = document.createElement('div');
    const bgColor = type === 'success' ? 'bg-green-500' : 'bg-red-500';
    toast.className = `fixed top-4 right-4 ${bgColor} text-white px-6 py-3 rounded-lg shadow-lg z-50`;
    toast.textContent = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

function updateDocumentRow(docId, status) {
    const row = document.querySelector(`tr[data-doc-id="${docId}"]`);
    if (!row) return;
    
    // Update status badge
    const statusCell = row.querySelector('.status-cell');
    if (statusCell) {
        const badges = {
            'approved': '<span class="inline-block px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">Onaylandı</span>',
            'rejected': '<span class="inline-block px-3 py-1 rounded-full text-xs font-medium bg-red-100 text-red-800">Reddedildi</span>',
            'pending': '<span class="inline-block px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">İncelemede</span>'
        };
        statusCell.innerHTML = badges[status] || badges['pending'];
    }
    
    // Update action buttons
    const actionsCell = row.querySelector('.actions-cell');
    if (actionsCell) {
        const approveBtn = actionsCell.querySelector('.approve-btn');
        const rejectBtn = actionsCell.querySelector('.reject-btn');
        
        if (status === 'approved') {
            if (approveBtn) approveBtn.remove();
            if (rejectBtn) rejectBtn.remove();
        } else if (status === 'rejected') {
            if (rejectBtn) rejectBtn.remove();
        }
    }
}

function submitApprove() {
    const btn = document.getElementById('approveBtn');
    btn.disabled = true;
    btn.textContent = 'Yükleniyor...';
    
    const formData = new FormData(document.getElementById('approveForm'));
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        const docId = document.getElementById('approve_document_id').value;
        updateDocumentRow(docId, 'approved');
        closeApproveModal();
        showToast('Belge onaylandı.');
        btn.disabled = false;
        btn.textContent = 'Onayla';
    })
    .catch(error => {
        showToast('Hata oluştu.', 'error');
        btn.disabled = false;
        btn.textContent = 'Onayla';
    });
}

function submitReject() {
    const btn = document.getElementById('rejectBtn');
    btn.disabled = true;
    btn.textContent = 'Yükleniyor...';
    
    const formData = new FormData(document.getElementById('rejectForm'));
    
    fetch('', {
        method: 'POST',
        body: formData
    })
    .then(response => response.text())
    .then(() => {
        const docId = document.getElementById('reject_document_id').value;
        updateDocumentRow(docId, 'rejected');
        closeRejectModal();
        showToast('Belge reddedildi.');
        btn.disabled = false;
        btn.textContent = 'Reddet';
    })
    .catch(error => {
        showToast('Hata oluştu.', 'error');
        btn.disabled = false;
        btn.textContent = 'Reddet';
    });
}

function openApproveModal(id, name, type, date) {
    document.getElementById('approve_document_id').value = id;
    document.getElementById('approve_doc_name').textContent = name;
    document.getElementById('approve_doc_type').textContent = type;
    document.getElementById('approve_doc_date').textContent = date;
    document.getElementById('documentApproveModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.querySelector('#documentApproveModal button[autofocus]')?.focus(), 100);
}

function closeApproveModal() {
    document.getElementById('documentApproveModal').classList.add('hidden');
    document.body.style.overflow = '';
}

function openRejectModal(id, name, type, date) {
    document.getElementById('reject_document_id').value = id;
    document.getElementById('reject_doc_name').textContent = name;
    document.getElementById('reject_doc_type').textContent = type;
    document.getElementById('reject_doc_date').textContent = date;
    document.getElementById('reject_notes').value = '';
    document.getElementById('documentRejectModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.querySelector('#documentRejectModal button[autofocus]')?.focus(), 100);
}

function closeRejectModal() {
    document.getElementById('documentRejectModal').classList.add('hidden');
    document.body.style.overflow = '';
}

function openDeleteModal(id, name, type, date) {
    document.getElementById('delete_document_id').value = id;
    document.getElementById('delete_doc_name').textContent = name;
    document.getElementById('delete_doc_type').textContent = type;
    document.getElementById('delete_doc_date').textContent = date;
    document.getElementById('documentDeleteModal').classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    setTimeout(() => document.querySelector('#documentDeleteModal button[autofocus]')?.focus(), 100);
}

function closeDeleteModal() {
    document.getElementById('documentDeleteModal').classList.add('hidden');
    document.body.style.overflow = '';
}

document.addEventListener('DOMContentLoaded', function() {
    function setupModal(triggerSelector, modalId) {
        const triggers = document.querySelectorAll(triggerSelector);
        const modal = document.getElementById(modalId);
        if (!modal) return;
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
        
        modal.addEventListener('click', function(e) {
            if (e.target === modal) {
                modal.classList.add('hidden');
                document.body.style.overflow = '';
            }
        });
    }
    
    setupModal('[data-modal-target="statusUpdateModal"]', 'statusUpdateModal');
    setupModal('[data-modal-target="paymentUpdateModal"]', 'paymentUpdateModal');
    
    // ESC key handler
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeApproveModal();
            closeRejectModal();
            closeDeleteModal();
        }
    });
    
    // Click outside to close
    ['documentApproveModal', 'documentRejectModal', 'documentDeleteModal'].forEach(modalId => {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    if (modalId === 'documentApproveModal') closeApproveModal();
                    if (modalId === 'documentRejectModal') closeRejectModal();
                    if (modalId === 'documentDeleteModal') closeDeleteModal();
                }
            });
        }
    });
});
</script>

<?php if (!empty($successMessage)): ?>
<script>
window.addEventListener('DOMContentLoaded', function() {
    showToast('<?php echo addslashes($successMessage); ?>');
});
</script>
<?php endif; ?>

<?php include "admin_footer.php"; ?>