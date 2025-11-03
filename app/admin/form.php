<?php
session_start();
require_once '../includes/db_config.php';


// Eyaletleri çek
$stmt = $pdo->prepare("SELECT * FROM states WHERE country_code = 'US' AND is_active = 1 ORDER BY is_featured DESC, state_name ASC");
$stmt->execute();
$states = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Paketleri çek
$stmt = $pdo->prepare("SELECT * FROM packages WHERE country_code = 'US' ORDER BY display_order ASC");
$stmt->execute();
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        
        // Kullanıcı bilgileri
        $email = $_POST['email'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $first_name = $_POST['first_name'];
        $last_name = $_POST['last_name'];
        $phone = $_POST['phone'];
        
        // Kullanıcı kaydı
        $stmt = $pdo->prepare("INSERT INTO users (email, password, first_name, last_name, phone, status, email_verified, role, created_at) 
                              VALUES (?, ?, ?, ?, ?, 'active', 1, 'user', NOW())");
        $stmt->execute([$email, $password, $first_name, $last_name, $phone]);
        $user_id = $pdo->lastInsertId();
        
        // Şirket başvurusu
        $company_type = $_POST['company_type'];
        $state_code = $_POST['state_code'];
        $company_name = $_POST['company_name'];
        $partners_count = $_POST['partners_count'];
        
        // Seçilen paketler
        $selected_packages = isset($_POST['packages']) ? $_POST['packages'] : [];
        
        // Manuel fiyat
        $total_amount = $_POST['total_amount'];
        
        // Company application oluştur
        $stmt = $pdo->prepare("INSERT INTO company_applications (user_id, country_code, company_type, state_code, company_name_1, 
                              partners_count, partners_data, selected_packages, total_amount, final_amount, status, created_at) 
                              VALUES (?, 'US', ?, ?, ?, ?, ?, ?, ?, ?, 'processing', NOW())");
        
        $partners_data = '[]'; // Boş JSON dizisi
        $selected_packages_json = json_encode(array_map(function($pkg_id) use ($packages) {
            foreach ($packages as $pkg) {
                if ($pkg['id'] == $pkg_id) {
                    return ['id' => $pkg_id, 'price' => floatval($pkg['price'])];
                }
            }
            return ['id' => $pkg_id, 'price' => 0];
        }, $selected_packages));
        
        $stmt->execute([
            $user_id, 
            $company_type, 
            $state_code, 
            $company_name, 
            $partners_count, 
            $partners_data, 
            $selected_packages_json,
            $total_amount,
            $total_amount // indirim olmadığı için aynı değer
        ]);
        $application_id = $pdo->lastInsertId();
        
        // İşlem kaydı oluştur (manuel admin işlemi)
        $stmt = $pdo->prepare("INSERT INTO transactions (user_id, package_id, amount, currency, payment_method, status, created_at) 
                              VALUES (?, 0, ?, 'USD', 'admin_created', 'completed', NOW())");
        $stmt->execute([$user_id, $total_amount]);
        $transaction_id = $pdo->lastInsertId();
        
        // Başvuruyu güncelle (transaction_id)
        $stmt = $pdo->prepare("UPDATE company_applications SET transaction_id = ?, status = 'paid' WHERE id = ?");
        $stmt->execute([$transaction_id, $application_id]);
        
        // Paket satın alma kayıtları
        foreach ($selected_packages as $package_id) {
            $stmt = $pdo->prepare("INSERT INTO purchased_packages (user_id, package_id, transaction_id, status, created_at) 
                                  VALUES (?, ?, ?, 'in_progress', NOW())");
            $stmt->execute([$user_id, $package_id, $transaction_id]);
        }
        
        // İşlem kaydı
        $stmt = $pdo->prepare("INSERT INTO application_logs (application_id, admin_id, action_type, action_details, new_status, created_at) 
                              VALUES (?, ?, 'admin_created', 'Admin tarafından manuel oluşturuldu', 'paid', NOW())");
        $stmt->execute([$application_id, $_SESSION['user_id']]);
        
        $pdo->commit();
        $success_message = "Müşteri ve şirket başvurusu başarıyla oluşturuldu!";
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Hata oluştu: " . $e->getMessage();
    }
}

$pageTitle = "Yeni Müşteri ve Şirket Oluştur";
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?> - Admin Panel</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .iti { width: 100%; }
    </style>
</head>
<body class="bg-gray-50">
<div class="flex h-screen overflow-hidden">
    <!-- Sol Menü -->
    <?php include 'includes/admin-sidebar.php'; ?>

    <!-- Ana İçerik -->
    <main class="flex-1 overflow-auto">
        <!-- Üst Bar -->
        <header class="bg-white border-b border-gray-100 sticky top-0 z-10">
            <div class="flex items-center justify-between px-4 lg:px-8 py-4">
                <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#56c0c1] to-[#1278b7]">Yeni Müşteri ve Şirket</span> Oluştur
                </h1>
                <a href="users.php" class="text-gray-600 hover:text-gray-900 p-2 rounded-lg hover:bg-gray-100">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </a>
            </div>
        </header>

        <div class="p-4 lg:p-8">
            <?php if (isset($success_message)): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded" role="alert">
                <p class="font-bold">Başarılı!</p>
                <p><?= $success_message ?></p>
            </div>
            <?php endif; ?>

            <?php if (isset($error_message)): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6 rounded" role="alert">
                <p class="font-bold">Hata!</p>
                <p><?= $error_message ?></p>
            </div>
            <?php endif; ?>

            <form method="post" class="bg-white rounded-2xl shadow-lg p-6 lg:p-8">
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">
                        1. Müşteri Bilgileri
                    </h2>
                    <p class="text-gray-600">Yeni müşteri hesabı için gerekli bilgileri girin.</p>
                </div>

                <!-- Müşteri Bilgileri -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Ad <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="first_name" required
                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                               placeholder="Müşteri adı">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Soyad <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="last_name" required
                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                               placeholder="Müşteri soyadı">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            E-posta <span class="text-red-500">*</span>
                        </label>
                        <input type="email" name="email" required
                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                               placeholder="örnek@domain.com">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Telefon <span class="text-red-500">*</span>
                        </label>
                        <input type="tel" id="phone" name="phone" required
                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Şifre <span class="text-red-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" id="password" name="password" required
                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                                   placeholder="Şifre belirleyin">
                            <button type="button" id="togglePassword" class="absolute right-3 top-3">
                                <svg class="h-6 w-6 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </button>
                        </div>
                        <p class="text-xs text-gray-500 mt-1">En az 6 karakterli bir şifre belirleyin</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Şifre Tekrar <span class="text-red-500">*</span>
                        </label>
                        <input type="password" id="password_confirm" name="password_confirm" required
                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                               placeholder="Şifreyi tekrar girin">
                    </div>
                </div>

                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">
                        2. Şirket Bilgileri
                    </h2>
                    <p class="text-gray-600">Şirket kurulum bilgilerini girin.</p>
                </div>

                <!-- Şirket Tipi ve Eyalet -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Şirket Tipi <span class="text-red-500">*</span>
                        </label>
                        <select name="company_type" required
                                class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                            <option value="">Seçiniz</option>
                            <option value="LLC">Limited Liability Company (LLC)</option>
                            <option value="C-CORP">General Corporation (C-Corp)</option>
                            <option value="S-CORP">S-Corporation (S-Corp)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Eyalet <span class="text-red-500">*</span>
                        </label>
                        <select name="state_code" required
                                class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                            <option value="">Seçiniz</option>
                            <?php foreach ($states as $state): ?>
                                <option value="<?= $state['state_code'] ?>"><?= $state['state_name'] ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Şirket İsmi <span class="text-red-500">*</span>
                        </label>
                        <input type="text" name="company_name" required
                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                               placeholder="Örn: ABC Technology LLC">
                        <p class="text-xs text-gray-500 mt-1">Şirket tipine göre uygun son eki eklemeyi unutmayın (LLC, Inc., Corp.)</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Ortak Sayısı <span class="text-red-500">*</span>
                        </label>
                        <select name="partners_count" required
                                class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                            <option value="1">1 Ortak (Yalnızca Kendisi)</option>
                            <option value="2">2 Ortak</option>
                            <option value="3">3 Ortak</option>
                            <option value="4">4 Ortak</option>
                            <option value="5">5+ Ortak</option>
                        </select>
                    </div>
                </div>

                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">
                        3. Hizmet Paketleri
                    </h2>
                    <p class="text-gray-600">Müşterinin ihtiyaç duyduğu hizmet paketlerini seçin.</p>
                </div>

                <!-- Paketler -->
                <div class="mb-8">
                    <!-- Şirket Kurulum Paketleri -->
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Şirket Kurulum Paketleri</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                        <?php
                        $setup_packages = array_filter($packages, function($pkg) {
                            return strpos($pkg['name'], 'Şirket Kuruluş') !== false || 
                                   strpos($pkg['name'], 'Adres & Yasal') !== false || 
                                   strpos($pkg['name'], 'BOI') !== false;
                        });
                        
                        foreach ($setup_packages as $package):
                        ?>
                        <div class="border-2 rounded-xl p-4 hover:shadow-md transition relative">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h4 class="font-bold text-gray-900"><?= $package['name'] ?></h4>
                                    <p class="text-sm text-gray-600"><?= $package['description'] ?></p>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold text-gray-900">$<?= number_format($package['price'], 2) ?></span>
                                </div>
                            </div>
                            <div class="flex items-center mt-3">
                                <input type="checkbox" id="pkg_<?= $package['id'] ?>" name="packages[]" value="<?= $package['id'] ?>"
                                       class="w-5 h-5 text-blue-600 rounded focus:ring-blue-500 mr-2">
                                <label for="pkg_<?= $package['id'] ?>" class="text-sm text-gray-700">Paketi Ekle</label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Vergi ve Kimlik Paketleri -->
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Vergi ve Kimlik Hizmetleri</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                        <?php
                        $tax_packages = array_filter($packages, function($pkg) {
                            return strpos($pkg['name'], 'EIN') !== false || 
                                   strpos($pkg['name'], 'ITIN') !== false || 
                                   strpos($pkg['name'], 'Vergi') !== false;
                        });
                        
                        foreach ($tax_packages as $package):
                        ?>
                        <div class="border-2 rounded-xl p-4 hover:shadow-md transition relative">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h4 class="font-bold text-gray-900"><?= $package['name'] ?></h4>
                                    <p class="text-sm text-gray-600"><?= $package['description'] ?></p>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold text-gray-900">$<?= number_format($package['price'], 2) ?></span>
                                </div>
                            </div>
                            <div class="flex items-center mt-3">
                                <input type="checkbox" id="pkg_<?= $package['id'] ?>" name="packages[]" value="<?= $package['id'] ?>"
                                       class="w-5 h-5 text-blue-600 rounded focus:ring-blue-500 mr-2">
                                <label for="pkg_<?= $package['id'] ?>" class="text-sm text-gray-700">Paketi Ekle</label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Ek Hizmetler -->
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Diğer Hizmetler</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
                        <?php
                        $other_packages = array_filter($packages, function($pkg) {
                            return strpos($pkg['name'], 'Şirket Kuruluş') === false && 
                                   strpos($pkg['name'], 'Adres & Yasal') === false && 
                                   strpos($pkg['name'], 'BOI') === false &&
                                   strpos($pkg['name'], 'EIN') === false && 
                                   strpos($pkg['name'], 'ITIN') === false && 
                                   strpos($pkg['name'], 'Vergi') === false;
                        });
                        
                        foreach ($other_packages as $package):
                        ?>
                        <div class="border-2 rounded-xl p-4 hover:shadow-md transition relative">
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h4 class="font-bold text-gray-900"><?= $package['name'] ?></h4>
                                    <p class="text-sm text-gray-600"><?= $package['description'] ?></p>
                                </div>
                                <div class="text-right">
                                    <span class="font-bold text-gray-900">$<?= number_format($package['price'], 2) ?></span>
                                </div>
                            </div>
                            <div class="flex items-center mt-3">
                                <input type="checkbox" id="pkg_<?= $package['id'] ?>" name="packages[]" value="<?= $package['id'] ?>"
                                       class="w-5 h-5 text-blue-600 rounded focus:ring-blue-500 mr-2" 
                                       onchange="updateTotalPrice()">
                                <label for="pkg_<?= $package['id'] ?>" class="text-sm text-gray-700">Paketi Ekle</label>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-900 mb-2">
                        4. Fiyatlandırma
                    </h2>
                    <p class="text-gray-600">Toplam tutarı manuel olarak belirleyin.</p>
                </div>

                <!-- Fiyatlandırma -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-10">
                    <div>
                        <div class="p-6 bg-gray-50 rounded-xl border border-gray-200">
                            <h3 class="text-lg font-semibold text-gray-800 mb-4">Hesaplanan Fiyat</h3>
                            <div class="space-y-2">
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Seçilen Paketler:</span>
                                    <span class="font-medium" id="autoCalculatedPrice">$0.00</span>
                                </div>
                                <div class="flex justify-between">
                                    <span class="text-gray-600">Eyalet Harcı:</span>
                                    <span class="font-medium" id="stateFee">$0.00</span>
                                </div>
                                <div class="pt-2 border-t border-gray-300 mt-2">
                                    <div class="flex justify-between font-bold">
                                        <span>Toplam:</span>
                                        <span id="autoTotalPrice">$0.00</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div>
                        <div class="p-6 bg-gradient-to-br from-blue-50 to-cyan-50 rounded-xl border border-blue-200">
                            <h3 class="text-lg font-semibold text-blue-800 mb-4">Manuel Fiyat Belirleme</h3>
                            <div class="mb-4">
                                <label class="block text-sm font-medium text-gray-700 mb-2">
                                    Toplam Tutar ($) <span class="text-red-500">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-600">$</span>
                                    <input type="number" name="total_amount" id="manualPrice" step="0.01" min="0" required
                                           class="w-full pl-8 px-4 py-3 border-2 border-blue-300 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                                           placeholder="0.00">
                                </div>
                                <p class="text-xs text-blue-600 mt-1">Belirlediğiniz fiyat, hesaplanan fiyattan farklı olabilir</p>
                            </div>
                            <button type="button" id="useAutoPrice" class="w-full px-4 py-2 bg-blue-100 text-blue-700 rounded-lg hover:bg-blue-200 transition">
                                Hesaplanan Fiyatı Kullan
                            </button>
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-200 pt-6 flex justify-end">
                    <button type="submit" class="px-8 py-3 bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition">
                        Müşteri ve Şirketi Oluştur
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Telefon input'unu başlat
    const phoneInput = window.intlTelInput(document.querySelector("#phone"), {
        preferredCountries: ["tr", "us"],
        separateDialCode: true,
        utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js"
    });

    // Şifre göster/gizle
    const togglePassword = document.getElementById('togglePassword');
    const password = document.getElementById('password');
    
    if (togglePassword && password) {
        togglePassword.addEventListener('click', function() {
            const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
            password.setAttribute('type', type);
            
            // İkon değiştir
            const svg = this.querySelector('svg');
            if (type === 'text') {
                svg.innerHTML = `
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59"></path>
                `;
            } else {
                svg.innerHTML = `
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                `;
            }
        });
    }

    // Şifre onayı
    const passwordConfirm = document.getElementById('password_confirm');
    const form = document.querySelector('form');
    
    form.addEventListener('submit', function(e) {
        if (password.value !== passwordConfirm.value) {
            e.preventDefault();
            alert('Şifreler eşleşmiyor!');
            return false;
        }
        
        if (!phoneInput.isValidNumber()) {
            e.preventDefault();
            alert('Geçerli bir telefon numarası giriniz!');
            return false;
        }
        
        // Telefon numarasını tam formatıyla form'a ekle
        const hiddenPhoneInput = document.createElement('input');
        hiddenPhoneInput.type = 'hidden';
        hiddenPhoneInput.name = 'phone';
        hiddenPhoneInput.value = phoneInput.getNumber();
        form.appendChild(hiddenPhoneInput);
    });

    // Eyalet seçimi değiştiğinde eyalet harcını güncelle
    const stateSelect = document.querySelector('select[name="state_code"]');
    stateSelect.addEventListener('change', updateTotalPrice);

    // Paket seçimi değiştiğinde fiyatı güncelle
    const packageCheckboxes = document.querySelectorAll('input[name="packages[]"]');
    packageCheckboxes.forEach(checkbox => {
        checkbox.addEventListener('change', updateTotalPrice);
    });

    // Hesaplanan fiyatı manuel fiyat alanına kopyala
    document.getElementById('useAutoPrice').addEventListener('click', function() {
        const autoTotalPrice = document.getElementById('autoTotalPrice').textContent;
        const priceValue = parseFloat(autoTotalPrice.replace(', '').replace(',', ''));
        document.getElementById('manualPrice').value = priceValue.toFixed(2);
    });

    // İlk fiyat hesaplaması
    updateTotalPrice();
});

// Toplam fiyatı hesapla
function updateTotalPrice() {
    const packageCheckboxes = document.querySelectorAll('input[name="packages[]"]:checked');
    let totalPrice = 0;
    
    // Seçilen paketlerin fiyatlarını topla
    packageCheckboxes.forEach(checkbox => {
        const packageCard = checkbox.closest('.border-2');
        const priceText = packageCard.querySelector('.font-bold.text-gray-900').textContent;
        const price = parseFloat(priceText.replace(', '').replace(',', ''));
        totalPrice += price;
    });
    
    // Eyalet harcını ekle
    const stateSelect = document.querySelector('select[name="state_code"]');
    let stateFee = 0;
    
    if (stateSelect.value) {
        // Eyalet harcını veritabanından almak yerine burada manuel olarak tanımlıyoruz
        const stateCode = stateSelect.value;
        
        if (stateCode === 'WY') {
            stateFee = 100.00;
        } else if (stateCode === 'DE') {
            stateFee = 150.00;
        } else if (stateCode === 'FL') {
            stateFee = 170.00;
        } else if (stateCode === 'NV') {
            stateFee = 180.00;
        } else if (stateCode === 'TX') {
            stateFee = 300.00;
        }
    }
    
    // Değerleri ekrana yaz
    document.getElementById('autoCalculatedPrice').textContent = ' + totalPrice.toFixed(2);
    document.getElementById('stateFee').textContent = ' + stateFee.toFixed(2);
    document.getElementById('autoTotalPrice').textContent = ' + (totalPrice + stateFee).toFixed(2);
    
    // Manuel fiyat alanını da otomatik güncelle
    document.getElementById('manualPrice').value = (totalPrice + stateFee).toFixed(2);
}
</script>
</body>
</html>