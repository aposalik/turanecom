<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'includes/db_config.php';

// Kullanıcı bilgilerini çek
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Şirket istatistikleri
$stmt = $pdo->prepare("
    SELECT 
        (SELECT COUNT(*) FROM companies WHERE user_id = ?) as total_companies,
        (SELECT COUNT(*) FROM purchased_packages WHERE user_id = ?) as total_packages,
        (SELECT COUNT(*) FROM transactions WHERE user_id = ?) as total_transactions,
        (SELECT COUNT(*) FROM user_documents WHERE user_id = ?) as total_documents
");
$stmt->execute([$_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id'], $_SESSION['user_id']]);
$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$pageTitle = "Profil & Ayarlar";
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
    <div class="flex h-screen overflow-hidden">
        <!-- Sol Menü -->
        <?php include 'includes/left-menu.php'; ?>

        <!-- Ana İçerik -->
        <main class="flex-1 overflow-auto">
            <!-- Üst Bar -->
            <header class="bg-white border-b border-gray-100 sticky top-0 z-10">
                <div class="px-8 py-4">
                    <h1 class="text-2xl font-semibold text-gray-900">Profil & Ayarlar</h1>
                </div>
            </header>

            <div class="p-8">
                <div class="max-w-6xl mx-auto">
                    <!-- Profil Başlığı -->
                    <div class="bg-gradient-to-r from-[#56c0c1] to-[#1278b7] rounded-2xl p-8 mb-8 text-white">
                        <div class="flex items-center space-x-6">
                            <div class="w-24 h-24 bg-white/20 rounded-full flex items-center justify-center">
                                <span class="text-4xl font-bold">
                                    <?= strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1)) ?>
                                </span>
                            </div>
                            <div>
                                <h2 class="text-3xl font-bold"><?= $user['first_name'] ?> <?= $user['last_name'] ?></h2>
                                <p class="text-xl opacity-90"><?= $user['email'] ?></p>
                                <p class="text-sm opacity-75 mt-2">
                                    Üyelik Tarihi: <?= date('d F Y', strtotime($user['created_at'])) ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- İstatistikler -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                        <div class="bg-white rounded-xl p-6 border border-gray-100">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-12 h-12 bg-blue-100 rounded-xl flex items-center justify-center">
                                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                    </svg>
                                </div>
                            </div>
                            <h3 class="text-2xl font-bold text-gray-900"><?= $stats['total_companies'] ?></h3>
                            <p class="text-sm text-gray-500">Toplam Şirket</p>
                        </div>

                        <div class="bg-white rounded-xl p-6 border border-gray-100">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-12 h-12 bg-green-100 rounded-xl flex items-center justify-center">
                                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
                                    </svg>
                                </div>
                            </div>
                            <h3 class="text-2xl font-bold text-gray-900"><?= $stats['total_packages'] ?></h3>
                            <p class="text-sm text-gray-500">Satın Alınan Paket</p>
                        </div>

                        <div class="bg-white rounded-xl p-6 border border-gray-100">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                    </svg>
                                </div>
                            </div>
                            <h3 class="text-2xl font-bold text-gray-900"><?= $stats['total_transactions'] ?></h3>
                            <p class="text-sm text-gray-500">Toplam İşlem</p>
                        </div>

                        <div class="bg-white rounded-xl p-6 border border-gray-100">
                            <div class="flex items-center justify-between mb-4">
                                <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center">
                                    <svg class="w-6 h-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                    </svg>
                                </div>
                            </div>
                            <h3 class="text-2xl font-bold text-gray-900"><?= $stats['total_documents'] ?></h3>
                            <p class="text-sm text-gray-500">Toplam Döküman</p>
                        </div>
                    </div>

                    <!-- Tab Menü -->
                    <div class="bg-white rounded-xl shadow-sm mb-8">
                        <div class="border-b border-gray-200">
                            <nav class="-mb-px flex space-x-8 px-6">
                                <button id="profile-tab" class="tab-button active py-4 px-1 border-b-2 border-blue-600 font-medium text-sm text-blue-600">
                                    Profil Bilgileri
                                </button>
                                <button id="security-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                                    Güvenlik
                                </button>
                                <button id="notifications-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                                    Bildirimler
                                </button>
                                <button id="account-tab" class="tab-button py-4 px-1 border-b-2 border-transparent font-medium text-sm text-gray-500 hover:text-gray-700 hover:border-gray-300">
                                    Hesap
                                </button>
                            </nav>
                        </div>

                        <!-- Tab İçerikleri -->
                        <div class="p-6">
                            <!-- Profil Bilgileri Tab -->
                            <div id="profile-content" class="tab-content">
                                <form id="profileForm" onsubmit="updateProfile(event)">
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Ad</label>
                                            <input type="text" name="first_name" value="<?= $user['first_name'] ?>" required
                                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Soyad</label>
                                            <input type="text" name="last_name" value="<?= $user['last_name'] ?>" required
                                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">E-posta</label>
                                            <input type="email" value="<?= $user['email'] ?>" disabled
                                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg bg-gray-50">
                                        </div>
                                        <div>
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Telefon</label>
                                            <input type="tel" name="phone" value="<?= $user['phone'] ?>"
                                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                        <div class="md:col-span-2">
                                            <label class="block text-sm font-medium text-gray-700 mb-2">Şirket Adı</label>
                                            <input type="text" name="company_name" value="<?= $user['company_name'] ?>"
                                                   class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                        </div>
                                    </div>
                                    <div class="mt-6 flex justify-end">
                                        <button type="submit" class="bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white px-6 py-2 rounded-lg hover:shadow-lg">
                                            Bilgileri Güncelle
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <!-- Güvenlik Tab -->
                            <div id="security-content" class="tab-content hidden">
                                <div class="space-y-6">
                                    <!-- Şifre Değiştirme -->
                                    <div>
                                        <h3 class="text-lg font-semibold mb-4">Şifre Değiştir</h3>
                                        <form id="passwordForm" onsubmit="changePassword(event)">
                                            <div class="space-y-4">
                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 mb-2">Mevcut Şifre</label>
                                                    <input type="password" name="current_password" required
                                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 mb-2">Yeni Şifre</label>
                                                    <input type="password" name="new_password" required
                                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                                </div>
                                                <div>
                                                    <label class="block text-sm font-medium text-gray-700 mb-2">Yeni Şifre (Tekrar)</label>
                                                    <input type="password" name="confirm_password" required
                                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                                </div>
                                            </div>
                                            <div class="mt-6">
                                                <button type="submit" class="bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white px-6 py-2 rounded-lg hover:shadow-lg">
                                                    Şifreyi Değiştir
                                                </button>
                                            </div>
                                        </form>
                                    </div>

                                    <!-- İki Faktörlü Doğrulama -->
                                    <div class="border-t pt-6">
                                        <h3 class="text-lg font-semibold mb-4">İki Faktörlü Doğrulama</h3>
                                        <div class="flex items-center justify-between p-4 bg-gray-50 rounded-lg">
                                            <div>
                                                <p class="font-medium">İki Faktörlü Doğrulama</p>
                                                <p class="text-sm text-gray-500">Hesabınızı daha güvenli hale getirin</p>
                                            </div>
                                            <button class="bg-white border border-gray-300 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-50">
                                                Etkinleştir
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Oturum Geçmişi -->
                                    <div class="border-t pt-6">
                                        <h3 class="text-lg font-semibold mb-4">Oturum Geçmişi</h3>
                                        <div class="space-y-3">
                                            <div class="flex items-center justify-between p-4 border rounded-lg">
                                                <div class="flex items-center space-x-3">
                                                    <svg class="w-6 h-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                                    </svg>
                                                    <div>
                                                        <p class="font-medium">Chrome - Windows</p>
                                                        <p class="text-sm text-gray-500">IP: 192.168.1.1 • <?= date('d.m.Y H:i') ?></p>
                                                    </div>
                                                </div>
                                                <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-sm">Aktif</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Bildirimler Tab -->
                            <div id="notifications-content" class="tab-content hidden">
                                <form id="notificationForm" onsubmit="updateNotifications(event)">
                                    <div class="space-y-6">
                                        <div>
                                            <h3 class="text-lg font-semibold mb-4">E-posta Bildirimleri</h3>
                                            <div class="space-y-4">
                                                <label class="flex items-center justify-between">
                                                    <div>
                                                        <p class="font-medium">İşlem Bildirimleri</p>
                                                        <p class="text-sm text-gray-500">Paket alımı, ödeme onayı gibi işlemler</p>
                                                    </div>
                                                    <input type="checkbox" name="transaction_notifications" checked
                                                           class="w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                                </label>
                                                <label class="flex items-center justify-between">
                                                    <div>
                                                        <p class="font-medium">Durum Güncellemeleri</p>
                                                        <p class="text-sm text-gray-500">Şirket ve paket durumu değişiklikleri</p>
                                                    </div>
                                                    <input type="checkbox" name="status_notifications" checked
                                                           class="w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                                </label>
                                                <label class="flex items-center justify-between">
                                                    <div>
                                                        <p class="font-medium">Haber Bülteni</p>
                                                        <p class="text-sm text-gray-500">Yeni özellikler ve güncellemeler</p>
                                                    </div>
                                                    <input type="checkbox" name="newsletter"
                                                           class="w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                                </label>
                                            </div>
                                        </div>

                                        <div class="border-t pt-6">
                                            <h3 class="text-lg font-semibold mb-4">Sistem Bildirimleri</h3>
                                            <div class="space-y-4">
                                                <label class="flex items-center justify-between">
                                                    <div>
                                                        <p class="font-medium">Tarayıcı Bildirimleri</p>
                                                        <p class="text-sm text-gray-500">Masaüstü push bildirimleri</p>
                                                    </div>
                                                    <input type="checkbox" name="browser_notifications"
                                                           class="w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                                </label>
                                                <label class="flex items-center justify-between">
                                                    <div>
                                                        <p class="font-medium">Mobil Bildirimler</p>
                                                        <p class="text-sm text-gray-500">Mobil uygulama bildirimleri</p>
                                                    </div>
                                                    <input type="checkbox" name="mobile_notifications"
                                                           class="w-5 h-5 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="mt-6 flex justify-end">
                                        <button type="submit" class="bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white px-6 py-2 rounded-lg hover:shadow-lg">
                                            Kaydet
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <!-- Hesap Tab -->
                            <div id="account-content" class="tab-content hidden">
                                <div class="space-y-6">
                                    <!-- Hesap Bilgileri -->
                                    <div>
                                        <h3 class="text-lg font-semibold mb-4">Hesap Bilgileri</h3>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div>
                                                <label class="block text-sm text-gray-500 mb-1">Kullanıcı ID</label>
                                                <p class="font-medium">#<?= str_pad($user['id'], 6, '0', STR_PAD_LEFT) ?></p>
                                            </div>
                                            <div>
                                                <label class="block text-sm text-gray-500 mb-1">Hesap Durumu</label>
                                                <p class="font-medium">
                                                    <?php
                                                    $status_texts = [
                                                        'active' => 'Aktif',
                                                        'inactive' => 'Pasif',
                                                        'pending' => 'Beklemede'
                                                    ];
                                                    $status_colors = [
                                                        'active' => 'text-green-600',
                                                        'inactive' => 'text-red-600',
                                                        'pending' => 'text-yellow-600'
                                                    ];
                                                    ?>
                                                    <span class="<?= $status_colors[$user['status']] ?>">
                                                        <?= $status_texts[$user['status']] ?>
                                                    </span>
                                                </p>
                                            </div>
                                            <div>
                                                <label class="block text-sm text-gray-500 mb-1">Kayıt Tarihi</label>
                                                <p class="font-medium"><?= date('d F Y, H:i', strtotime($user['created_at'])) ?></p>
                                            </div>
                                            <div>
                                                <label class="block text-sm text-gray-500 mb-1">Son Güncellenme</label>
                                                <p class="font-medium"><?= date('d F Y, H:i', strtotime($user['updated_at'])) ?></p>
                                            </div>
                                            <div>
                                                <label class="block text-sm text-gray-500 mb-1">E-posta Doğrulama</label>
                                                <p class="font-medium">
                                                    <?php if ($user['email_verified']): ?>
                                                        <span class="text-green-600">Doğrulandı</span>
                                                    <?php else: ?>
                                                        <span class="text-red-600">Doğrulanmadı</span>
                                                    <?php endif; ?>
                                                </p>
                                            </div>
                                            <div>
                                                <label class="block text-sm text-gray-500 mb-1">Hesap Türü</label>
                                                <p class="font-medium">
                                                    <?php
                                                    $role_texts = [
                                                        'user' => 'Standart Kullanıcı',
                                                        'admin' => 'Yönetici',
                                                        'super_admin' => 'Süper Yönetici'
                                                    ];
                                                    echo $role_texts[$user['role'] ?? 'user'];
                                                    ?>
                                                </p>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Dil ve Bölge -->
                                    <div class="border-t pt-6">
                                        <h3 class="text-lg font-semibold mb-4">Dil ve Bölge</h3>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-2">Dil</label>
                                                <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                                    <option value="tr" selected>Türkçe</option>
                                                    <option value="en">English</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-2">Zaman Dilimi</label>
                                                <select class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                                                    <option value="Europe/Istanbul" selected>İstanbul (UTC+3)</option>
                                                    <option value="Europe/London">London (UTC+0)</option>
                                                    <option value="America/New_York">New York (UTC-5)</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Tehlikeli Bölge -->
                                    <div class="border-t pt-6">
                                        <h3 class="text-lg font-semibold mb-4 text-red-600">Tehlikeli Bölge</h3>
                                        <div class="space-y-4">
                                            <div class="p-4 border border-red-200 rounded-lg bg-red-50">
                                                <div class="flex items-center justify-between">
                                                    <div>
                                                        <p class="font-medium text-red-900">Hesabı Kapat</p>
                                                        <p class="text-sm text-red-700">Hesabınızı kalıcı olarak kapatır</p>
                                                    </div>
                                                    <button onclick="confirmDeleteAccount()" class="bg-red-600 text-white px-4 py-2 rounded-lg hover:bg-red-700">
                                                        Hesabı Kapat
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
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
    // Tab değiştirme
    document.querySelectorAll('.tab-button').forEach(button => {
        button.addEventListener('click', function() {
            // Aktif tab'ı güncelle
            document.querySelectorAll('.tab-button').forEach(btn => {
                btn.classList.remove('active', 'border-blue-600', 'text-blue-600');
                btn.classList.add('border-transparent', 'text-gray-500');
            });
            
            this.classList.add('active', 'border-blue-600', 'text-blue-600');
            this.classList.remove('border-transparent', 'text-gray-500');
            
            // İçeriği güncelle
            const tabId = this.id.replace('-tab', '');
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.add('hidden');
            });
            document.getElementById(`${tabId}-content`).classList.remove('hidden');
       });
   });

   // Profil güncelleme
   function updateProfile(event) {
       event.preventDefault();
       const formData = new FormData(event.target);
       
       fetch('ajax/update_profile.php', {
           method: 'POST',
           body: formData
       })
       .then(response => response.json())
       .then(data => {
           if (data.success) {
               showToast('Başarılı', 'Profil bilgileriniz güncellendi', 'success');
           } else {
               showToast('Hata', data.message || 'Güncelleme başarısız', 'error');
           }
       })
       .catch(error => {
           showToast('Hata', 'Bir hata oluştu', 'error');
       });
   }

   // Şifre değiştirme
   function changePassword(event) {
       event.preventDefault();
       const formData = new FormData(event.target);
       
       fetch('ajax/change_password.php', {
           method: 'POST',
           body: formData
       })
       .then(response => response.json())
       .then(data => {
           if (data.success) {
               showToast('Başarılı', 'Şifreniz değiştirildi', 'success');
               event.target.reset();
           } else {
               showToast('Hata', data.message || 'Şifre değiştirilemedi', 'error');
           }
       })
       .catch(error => {
           showToast('Hata', 'Bir hata oluştu', 'error');
       });
   }

   // Bildirim ayarları güncelleme
   function updateNotifications(event) {
       event.preventDefault();
       const formData = new FormData(event.target);
       
       fetch('ajax/update_notifications.php', {
           method: 'POST',
           body: formData
       })
       .then(response => response.json())
       .then(data => {
           if (data.success) {
               showToast('Başarılı', 'Bildirim ayarları güncellendi', 'success');
           } else {
               showToast('Hata', data.message || 'Güncelleme başarısız', 'error');
           }
       })
       .catch(error => {
           showToast('Hata', 'Bir hata oluştu', 'error');
       });
   }

   // Hesap silme onayı
   function confirmDeleteAccount() {
       if (confirm('Hesabınızı kalıcı olarak silmek istediğinizden emin misiniz? Bu işlem geri alınamaz!')) {
           if (confirm('Bu işlem geri alınamaz. Devam etmek istediğinizden emin misiniz?')) {
               fetch('ajax/delete_account.php', {
                   method: 'POST'
               })
               .then(response => response.json())
               .then(data => {
                   if (data.success) {
                       window.location.href = 'index.php';
                   } else {
                       showToast('Hata', data.message || 'Hesap silinemedi', 'error');
                   }
               })
               .catch(error => {
                   showToast('Hata', 'Bir hata oluştu', 'error');
               });
           }
       }
   }
   </script>
</body>
</html>