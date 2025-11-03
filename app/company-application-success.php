<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'includes/db_config.php';

$applicationId = $_GET['id'] ?? null;
if (!$applicationId) {
    header('Location: dashboard.php');
    exit;
}

// Başvuru bilgilerini çek
$stmt = $pdo->prepare("
    SELECT ca.*, s.state_name
    FROM company_applications ca
    LEFT JOIN states s ON ca.state_code = s.state_code
    WHERE ca.id = ? AND ca.user_id = ?
");
$stmt->execute([$applicationId, $_SESSION['user_id']]);
$application = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$application) {
    header('Location: dashboard.php');
    exit;
}

// İstenen belgeleri çek
$stmt = $pdo->prepare("
    SELECT * FROM requested_documents 
    WHERE user_id = ? AND related_type = 'company_application' AND related_id = ?
    ORDER BY partner_index ASC, document_type ASC
");
$stmt->execute([$_SESSION['user_id'], $applicationId]);
$requestedDocuments = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Başvurunuz Alındı";
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen py-12">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <!-- Başarı Mesajı -->
            <div class="bg-white rounded-2xl shadow-lg overflow-hidden">
                <div class="bg-gradient-to-r from-green-500 to-emerald-600 p-6 text-white text-center">
                    <div class="w-20 h-20 bg-white bg-opacity-20 rounded-full flex items-center justify-center mx-auto mb-4">
                        <svg class="w-12 h-12 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h1 class="text-3xl font-bold mb-2">Başvurunuz Başarıyla Alındı!</h1>
                    <p class="text-lg opacity-90">Şirket kurulum süreciniz başladı</p>
                </div>
                
                <div class="p-8">
                    <!-- Başvuru Detayları -->
                    <div class="mb-8">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Başvuru Detayları</h2>
                        <div class="bg-gray-50 rounded-xl p-6">
                            <div class="grid grid-cols-2 gap-4 text-sm">
                                <div>
                                    <span class="text-gray-600">Başvuru No:</span>
                                    <p class="font-semibold text-gray-900">APP<?= date('Y') ?><?= str_pad($applicationId, 6, '0', STR_PAD_LEFT) ?></p>
                                </div>
                                <div>
                                    <span class="text-gray-600">Şirket Tipi:</span>
                                    <p class="font-semibold text-gray-900"><?= $application['company_type'] ?></p>
                                </div>
                                <div>
                                    <span class="text-gray-600">Eyalet:</span>
                                    <p class="font-semibold text-gray-900"><?= $application['state_name'] ?></p>
                                </div>
                                <div>
                                    <span class="text-gray-600">Şirket İsmi:</span>
                                    <p class="font-semibold text-gray-900"><?= $application['company_name_1'] ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- İstenen Belgeler -->
                    <div class="mb-8">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Yüklemeniz Gereken Belgeler</h2>
                        <div class="bg-orange-50 border border-orange-200 rounded-xl p-6 mb-4">
                            <div class="flex items-start">
                                <svg class="w-6 h-6 text-orange-400 mr-3 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                </svg>
                                <div>
                                    <p class="text-orange-700 font-medium">Önemli Bilgilendirme</p>
                                    <p class="text-orange-600 mt-1">
                                        Şirket kurulum sürecinizin başlaması için aşağıdaki belgeleri yüklemeniz gerekmektedir. 
                                        Belgeler sistem tarafından otomatik olarak belirlenmiştir.
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="space-y-4">
                            <?php 
                            $currentPartner = null;
                            foreach ($requestedDocuments as $doc): 
                                if ($doc['partner_index'] != $currentPartner):
                                    $currentPartner = $doc['partner_index'];
                                    if ($currentPartner > 0):
                            ?>
                                <h3 class="font-medium text-gray-900 mt-6 mb-3"><?= $doc['partner_name'] ?> İçin Belgeler</h3>
                            <?php 
                                    endif;
                                endif;
                            ?>
                            <div class="flex items-center justify-between p-4 border rounded-lg">
                                <div class="flex items-center">
                                    <svg class="w-6 h-6 text-red-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                    <div>
                                        <p class="font-medium text-gray-900"><?= $doc['document_name'] ?></p>
                                        <p class="text-sm text-gray-500"><?= $doc['description'] ?></p>
                                    </div>
                                </div>
                                <span class="px-3 py-1 bg-red-100 text-red-700 rounded-full text-sm font-medium">
                                    Bekleniyor
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Sonraki Adımlar -->
                    <div class="mb-8">
                        <h2 class="text-xl font-semibold text-gray-900 mb-4">Sonraki Adımlar</h2>
                        <div class="space-y-4">
                            <div class="flex items-start">
                                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3 mt-0.5 flex-shrink-0">
                                    <span class="text-blue-600 font-semibold">1</span>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900">Belgeleri Yükleyin</p>
                                    <p class="text-sm text-gray-600">Yukarıda listelenen belgeleri sisteme yükleyin</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3 mt-0.5 flex-shrink-0">
                                    <span class="text-blue-600 font-semibold">2</span>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900">Ödemeniz Onaylanacak</p>
                                    <p class="text-sm text-gray-600">Ödemeniz ekibimiz tarafından kontrol edilecek</p>
                                </div>
                            </div>
                            <div class="flex items-start">
                                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-3 mt-0.5 flex-shrink-0">
                                    <span class="text-blue-600 font-semibold">3</span>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-900">Şirket Kurulum Süreci Başlayacak</p>
                                    <p class="text-sm text-gray-600">Tüm işlemler tamamlandıktan sonra şirket kurulumunuz başlayacak</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Butonlar -->
                    <div class="flex flex-col sm:flex-row gap-4 justify-center">
                        <a href="documents.php" 
                           class="inline-flex items-center justify-center px-6 py-3 bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                            </svg>
                            Belgeleri Yükle
                        </a>
                        <a href="dashboard.php" 
                           class="inline-flex items-center justify-center px-6 py-3 border-2 border-gray-300 text-gray-700 rounded-xl font-semibold hover:bg-gray-50 transition">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                            </svg>
                            Dashboard'a Dön
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>