<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'includes/db_config.php';

$isCompanyApplication = false;
$applicationData = null;
$packageData = null;

// Şirket başvurusu için ödeme
if (isset($_GET['application_id'])) {
    $isCompanyApplication = true;
    $applicationId = $_GET['application_id'];
    
    // Başvuru bilgilerini çek
    $stmt = $pdo->prepare("
        SELECT ca.*, s.state_name, s.setup_fee as state_fee
        FROM company_applications ca
        LEFT JOIN states s ON ca.state_code = s.state_code
        WHERE ca.id = ? AND ca.user_id = ?
    ");
    $stmt->execute([$applicationId, $_SESSION['user_id']]);
    $applicationData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$applicationData) {
        header('Location: dashboard.php');
        exit;
    }
    
    // Seçili paketleri çek
    $selectedPackages = json_decode($applicationData['selected_packages'], true);
    $packageIds = array_column($selectedPackages, 'id');
    $placeholders = str_repeat('?,', count($packageIds) - 1) . '?';
    
    $stmt = $pdo->prepare("
        SELECT * FROM packages 
        WHERE id IN ($placeholders)
    ");
    $stmt->execute($packageIds);
    $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
// Tek paket satın alımı için
elseif (isset($_GET['package_id'])) {
    $packageId = $_GET['package_id'];
    
    $stmt = $pdo->prepare("SELECT * FROM packages WHERE id = ?");
    $stmt->execute([$packageId]);
    $packageData = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$packageData) {
        header('Location: packages.php');
        exit;
    }
}
else {
    header('Location: dashboard.php');
    exit;
}

// Banka hesaplarını çek
$stmt = $pdo->prepare("SELECT * FROM bank_accounts WHERE is_active = 1 ORDER BY id");
$stmt->execute();
$bankAccounts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Ödeme";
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
    <div class="min-h-screen">
        <!-- Header -->
        <header class="bg-white shadow-sm">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center">
                        <img src="assets/images/logo.webp" alt="Logo" class="h-10">
                        <h1 class="ml-4 text-xl font-semibold text-gray-900">Güvenli Ödeme</h1>
                    </div>
                    <div class="flex items-center text-sm text-gray-500">
                        <svg class="w-5 h-5 mr-2 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                        </svg>
                        256-bit SSL Güvenli Bağlantı
                    </div>
                </div>
            </div>
        </header>

        <!-- Main Content -->
        <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Sol Taraf - Ödeme Formu -->
                <div class="lg:col-span-2">
                    <div class="bg-white rounded-2xl shadow-lg p-8">
                        <h2 class="text-2xl font-bold text-gray-900 mb-6">Ödeme Bilgileri</h2>
                        
                        <!-- Ödeme Yöntemi Seçimi -->
                        <div class="mb-8">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Ödeme Yöntemi</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <label class="relative cursor-pointer" id="labelBank">
                                    <input id="paymentBank" type="radio" name="payment_method" value="bank_transfer" class="peer sr-only" checked>
                                    <div class="p-4 border-2 rounded-lg peer-checked:border-blue-600 peer-checked:bg-blue-50 hover:bg-gray-50 transition">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center">
                                                <svg class="w-8 h-8 text-blue-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                                </svg>
                                                <div>
                                                    <p class="font-semibold text-gray-900">Banka Transferi</p>
                                                    <p class="text-sm text-gray-500">EFT/Havale ile ödeme</p>
                                                </div>
                                            </div>
                                            <div class="w-5 h-5 rounded-full border-2 border-gray-300 peer-checked:border-blue-600 peer-checked:bg-blue-600"></div>
                                        </div>
                                    </div>
                                </label>
                                
                                <label class="relative cursor-not-allowed opacity-60" id="labelCard" title="Yakında aktif olacak">
                                    <input id="paymentCard" type="radio" name="payment_method" value="credit_card" class="peer sr-only" disabled aria-disabled="true">
                                    <div class="p-4 border-2 rounded-lg hover:bg-gray-50 transition">
                                        <div class="flex items-center justify-between">
                                            <div class="flex items-center">
                                                <svg class="w-8 h-8 text-blue-600 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                                </svg>
                                                <div>
                                                    <p class="font-semibold text-gray-900">Kredi Kartı</p>
                                                    <p class="text-sm text-gray-500">Yakında aktif olacak</p>
                                                </div>
                                            </div>
                                            <div class="w-5 h-5 rounded-full border-2 border-gray-300"></div>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Banka Transferi Detayları -->
                        <div id="bankTransferDetails" class="mb-8">
                            <h3 class="text-lg font-semibold text-gray-900 mb-4">Banka Hesapları</h3>
                            <div class="space-y-4">
                                <?php foreach ($bankAccounts as $account): ?>
                                <div class="p-4 border rounded-lg">
                                    <div class="flex items-center justify-between mb-3">
                                        <h4 class="font-semibold text-gray-900"><?= $account['bank_name'] ?></h4>
                                        <span class="text-sm font-medium text-gray-500"><?= $account['currency'] ?> Hesabı</span>
                                    </div>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                                        <div>
                                            <span class="text-gray-500">Hesap Adı:</span>
                                            <p class="font-medium text-gray-900"><?= $account['account_name'] ?></p>
                                        </div>
                                        <?php if ($account['iban']): ?>
                                        <div>
                                            <span class="text-gray-500">IBAN:</span>
                                            <p class="font-medium text-gray-900"><?= $account['iban'] ?></p>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($account['account_number']): ?>
                                        <div>
                                            <span class="text-gray-500">Hesap No:</span>
                                            <p class="font-medium text-gray-900"><?= $account['account_number'] ?></p>
                                        </div>
                                        <?php endif; ?>
                                        <?php if ($account['swift']): ?>
                                        <div>
                                            <span class="text-gray-500">SWIFT:</span>
                                            <p class="font-medium text-gray-900"><?= $account['swift'] ?></p>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Dekont Yükleme -->
                            <div class="mt-6">
                                <h4 class="font-semibold text-gray-900 mb-3">Dekont Yükleme</h4>
                                <div class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center">
                                    <input type="file" id="receiptFile" accept=".pdf,.jpg,.jpeg,.png" class="hidden">
                                    <button type="button" onclick="document.getElementById('receiptFile').click()" 
                                            class="bg-blue-50 text-blue-600 px-4 py-2 rounded-lg hover:bg-blue-100 transition">
                                        Dekont Seç
                                    </button>
                                    <p class="text-sm text-gray-500 mt-2">PDF, JPG veya PNG formatında, maksimum 5MB</p>
                                </div>
                                <div id="receiptPreview" class="mt-4 hidden">
                                    <!-- Dosya önizlemesi buraya gelecek -->
                                </div>
                            </div>
                        </div>
                        
                        <!-- Ödeme Butonu -->
                        <div class="mt-8">
                            <button type="button" onclick="processPayment()" 
                                    class="w-full bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white py-4 rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition text-lg">
                                Ödemeyi Tamamla
                            </button>
                        </div>
                    </div>
                </div>
                
                <!-- Sağ Taraf - Sipariş Özeti -->
                <div class="lg:col-span-1">
                    <div class="bg-white rounded-2xl shadow-lg p-6 sticky top-4">
                        <h3 class="text-lg font-semibold text-gray-900 mb-4">Sipariş Özeti</h3>
                        
                        <?php if ($isCompanyApplication): ?>
                            <!-- Şirket Başvuru Özeti -->
                            <div class="space-y-4 mb-6">
                                <div class="pb-4 border-b">
                                    <h4 class="font-medium text-gray-900 mb-2">Şirket Bilgileri</h4>
                                    <div class="text-sm space-y-1">
                                        <p><span class="text-gray-500">Şirket Tipi:</span> <span class="font-medium"><?= $applicationData['company_type'] ?></span></p>
                                        <p><span class="text-gray-500">Eyalet:</span> <span class="font-medium"><?= $applicationData['state_name'] ?></span></p>
                                        <p><span class="text-gray-500">Şirket İsmi:</span> <span class="font-medium"><?= $applicationData['company_name_1'] ?></span></p>
                                    </div>
                                </div>
                                
                                <div>
                                    <h4 class="font-medium text-gray-900 mb-2">Seçilen Hizmetler</h4>
                                    <div class="space-y-2">
                                        <?php foreach ($packages as $package): ?>
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-600"><?= $package['name'] ?></span>
                                            <span class="font-medium">$<?= number_format($package['price'], 2) ?></span>
                                        </div>
                                        <?php endforeach; ?>
                                        
                                        <div class="flex justify-between text-sm">
                                            <span class="text-gray-600">Eyalet Harcı</span>
                                            <span class="font-medium">$<?= number_format($applicationData['state_fee'], 2) ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Fiyat Detayları -->
                            <div class="space-y-2 mb-6">
                                <div class="flex justify-between text-sm">
                                    <span class="text-gray-600">Ara Toplam:</span>
                                    <span class="font-medium">$<?= number_format($applicationData['total_amount'], 2) ?></span>
                                </div>
                                <?php if ($applicationData['discount_amount'] > 0): ?>
                                <div class="flex justify-between text-sm text-green-600">
                                    <span>İndirim:</span>
                                    <span class="font-medium">-$<?= number_format($applicationData['discount_amount'], 2) ?></span>
                                </div>
                                <?php endif; ?>
                                <div class="border-t pt-2">
                                    <div class="flex justify-between">
                                        <span class="text-lg font-semibold text-gray-900">Toplam:</span>
                                        <span class="text-2xl font-bold text-gray-900">$<?= number_format($applicationData['final_amount'], 2) ?></span>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Tek Paket Özeti -->
                            <div class="space-y-4 mb-6">
                                <div>
                                    <h4 class="font-medium text-gray-900 mb-2"><?= $packageData['name'] ?></h4>
                                    <p class="text-sm text-gray-600"><?= $packageData['description'] ?></p>
                                </div>
                            </div>
                            
                            <div class="border-t pt-4">
                                <div class="flex justify-between">
                                    <span class="text-lg font-semibold text-gray-900">Toplam:</span>
                                    <span class="text-2xl font-bold text-gray-900">$<?= number_format($packageData['price'], 2) ?></span>
                                </div>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Güvenlik Bilgisi -->
                        <div class="mt-6 pt-6 border-t">
                            <div class="flex items-center text-sm text-gray-500">
                                <svg class="w-5 h-5 mr-2 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                </svg>
                                Güvenli ödeme
                            </div>
                            <p class="text-xs text-gray-500 mt-2">
                                Ödeme bilgileriniz 256-bit SSL ile şifrelenerek güvenli bir şekilde işlenmektedir.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Toast Bildirim -->
    <div id="toast" class="fixed bottom-4 right-4 transform translate-x-full transition-transform duration-300 ease-in-out z-50">
        <div class="bg-white rounded-lg shadow-lg p-4 flex items-center space-x-3 min-w-[320px]">
            <div id="toastIcon"></div>
            <div>
                <p id="toastTitle" class="font-medium text-gray-900"></p>
                <p id="toastMessage" class="text-sm text-gray-500"></p>
            </div>
        </div>
    </div>

    <script src="assets/js/toast.js"></script>
    <script>
    let selectedFile = null;
    // Toggle method UI
    const bankRadio = document.getElementById('paymentBank');
    const cardRadio = document.getElementById('paymentCard');
    const bankDetails = document.getElementById('bankTransferDetails');

    function updatePaymentMethodUI() {
        if (bankRadio && bankRadio.checked) {
            if (bankDetails) bankDetails.style.display = '';
        } else {
            if (bankDetails) bankDetails.style.display = 'none';
        }
    }

    // Initialize
    updatePaymentMethodUI();

    bankRadio?.addEventListener('change', updatePaymentMethodUI);
    // In case someone tries to interact via label on disabled input (future-proof)
    document.getElementById('labelCard')?.addEventListener('click', function(e) {
        e.preventDefault();
        showToast('Bilgi', 'Kredi kartı ile ödeme yakında aktif olacak.', 'info');
        if (bankRadio && !bankRadio.checked) {
            bankRadio.checked = true;
            updatePaymentMethodUI();
        }
    });
    
    // Dosya seçimi
    document.getElementById('receiptFile').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            if (file.size > 5 * 1024 * 1024) {
                showToast('Hata', 'Dosya boyutu 5MB\'dan büyük olamaz', 'error');
                return;
            }
            
            selectedFile = file;
            const preview = document.getElementById('receiptPreview');
            preview.innerHTML = `
                <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                    <div class="flex items-center">
                        <svg class="w-8 h-8 text-green-500 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div>
                            <p class="font-medium text-gray-900">${file.name}</p>
                            <p class="text-sm text-gray-500">${(file.size / 1024).toFixed(2)} KB</p>
                        </div>
                    </div>
                    <button type="button" onclick="removeFile()" class="text-red-600 hover:text-red-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            `;
            preview.classList.remove('hidden');
        }
    });
    
    function removeFile() {
        selectedFile = null;
        document.getElementById('receiptFile').value = '';
        document.getElementById('receiptPreview').classList.add('hidden');
    }
    
    // Ödeme işlemi
    function processPayment() {
        const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
        
        if (paymentMethod === 'bank_transfer' && !selectedFile) {
            showToast('Hata', 'Lütfen dekont yükleyiniz', 'error');
            return;
        }
        
        const formData = new FormData();
        formData.append('payment_method', paymentMethod);
        if (selectedFile) {
            formData.append('receipt', selectedFile);
        }
        
        <?php if ($isCompanyApplication): ?>
        formData.append('application_id', '<?= $applicationId ?>');
        formData.append('transaction_type', 'company_application');
        <?php else: ?>
        formData.append('package_id', '<?= $packageId ?>');
        formData.append('transaction_type', 'single_package');
        <?php endif; ?>
        
        showToast('Bilgi', 'İşleminiz gerçekleştiriliyor...', 'info');
       
       fetch('ajax/process_payment_company.php', {
           method: 'POST',
           body: formData
       })
       .then(response => response.json())
       .then(data => {
           if (data.success) {
               showToast('Başarılı', 'Ödemeniz alındı, yönlendiriliyorsunuz...', 'success');
               setTimeout(() => {
                   <?php if ($isCompanyApplication): ?>
                   window.location.href = 'company-application-success.php?id=' + data.applicationId;
                   <?php else: ?>
                   window.location.href = 'payment-success.php?id=' + data.transactionId;
                   <?php endif; ?>
               }, 1500);
           } else {
               showToast('Hata', data.message || 'Ödeme işlemi başarısız', 'error');
           }
       })
       .catch(error => {
           showToast('Hata', 'Bir hata oluştu: ' + error.message, 'error');
       });
   }
   </script>
</body>
</html>