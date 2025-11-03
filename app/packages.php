<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'includes/db_config.php';

// Seçili ülkeyi al (varsayılan US)
$selected_country = $_GET['country'] ?? 'US';

// Aktif ülkeleri çek
$stmt = $pdo->prepare("SELECT * FROM countries WHERE is_active = 1");
$stmt->execute();
$countries = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Seçili ülkenin paketlerini çek
$stmt = $pdo->prepare("
    SELECT p.*, 
           (SELECT COUNT(*) FROM purchased_packages pp WHERE pp.package_id = p.id) as purchase_count
    FROM packages p 
    WHERE p.country_code = ? 
    ORDER BY p.is_home_featured DESC, p.display_order ASC, p.price ASC
");
$stmt->execute([$selected_country]);
$packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Paketleri kategorilere ayır
$categorized_packages = [
    'company_formation' => [],
    'tax_services' => [],
    'banking' => [],
    'address_services' => [],
    'consulting' => [],
    'other' => []
];

// Kategori tanımlamaları
$category_keywords = [
    'company_formation' => ['LLC', 'C-Corp', 'Kuruluş', 'Eyalet Harcı'],
    'tax_services' => ['ITIN', 'EIN', 'Vergi', 'W-', 'Tax', 'Accounting', 'Fincen'],
    'banking' => ['Bank', 'Stripe', 'PayPal', 'Payoneer', 'Mercury', 'Wise', 'Hesap'],
    'address_services' => ['Adres', 'Mail', 'Phone', 'Temsilci'],
    'consulting' => ['Danışmanlık', 'Consulting'],
];

// Paketleri kategorilere dağıt
foreach ($packages as $package) {
    $categorized = false;
    foreach ($category_keywords as $category => $keywords) {
        foreach ($keywords as $keyword) {
            if (stripos($package['name'], $keyword) !== false) {
                $categorized_packages[$category][] = $package;
                $categorized = true;
                break 2;
            }
        }
    }
    if (!$categorized) {
        $categorized_packages['other'][] = $package;
    }
}

$pageTitle = "Tüm Paketler";
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #f0f9ff 0%, #f5f5f5 50%, #fafaf5 100%);
        }
        .package-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .package-card:hover {
            transform: translateY(-8px) scale(1.02);
        }
        .gradient-text {
            background: linear-gradient(135deg, #0ea5e9 0%, #3b82f6 50%, #8b5cf6 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .feature-check {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }
    </style>
</head>
<body>
    <div class="flex h-screen overflow-hidden">
        <!-- Sol Menü -->
        <?php include 'includes/left-menu.php'; ?>

        <!-- Ana İçerik -->
        <main class="flex-1 overflow-auto bg-gradient-to-br from-gray-50 to-gray-100">
            <!-- Üst Bar -->
            <header class="bg-white/80 backdrop-blur-lg border-b border-gray-100 sticky top-0 z-20 shadow-sm">
                <div class="flex items-center justify-between px-4 lg:px-8 py-4">
                    <div class="flex items-center">
                        <button class="lg:hidden p-2 rounded-lg hover:bg-gray-100 mr-3" onclick="toggleMobileMenu()">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </button>
                        <h1 class="text-xl lg:text-2xl font-bold gradient-text">
                            📦 Paketlerimiz
                        </h1>
                    </div>
                    <div class="flex items-center space-x-4">
                        <button class="p-2 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-50 transition">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
                            </svg>
                        </button>
                        <a href="profile.php" class="p-2 text-gray-400 hover:text-gray-600 rounded-lg hover:bg-gray-50 transition">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                        </a>
                        <a href="ajax/logout_process.php" class="hidden sm:flex items-center space-x-2 text-gray-700 hover:text-gray-900 px-4 py-2 rounded-lg hover:bg-gray-50 transition">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                            </svg>
                            <span class="font-medium">Çıkış</span>
                        </a>
                    </div>
                </div>
            </header>

            <div class="p-4 sm:p-6 md:p-8 lg:p-10">
                <!-- Ülke Seçimi -->
                <div class="mb-8 md:mb-10">
                    <div class="flex items-center space-x-2 md:space-x-3 overflow-x-auto pb-2 scrollbar-hide">
                        <?php foreach ($countries as $country): ?>
                        <a href="packages.php?country=<?= $country['code'] ?>" 
                           class="flex items-center px-4 py-2 md:px-5 md:py-2.5 rounded-2xl transition-all duration-300 whitespace-nowrap
                                  <?= $selected_country === $country['code'] 
                                      ? 'bg-gradient-to-r from-blue-500 via-indigo-500 to-purple-600 text-white shadow-xl shadow-blue-500/30 scale-105' 
                                      : 'bg-white text-gray-700 border-2 border-gray-200 hover:border-indigo-300 hover:shadow-md hover:scale-105' ?>">
                            <span class="text-xl md:text-2xl mr-2"><?= $country['flag_emoji'] ?></span>
                            <span class="font-semibold text-xs md:text-sm"><?= $country['name'] ?></span>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Şirket Kurulum Paketleri -->
                <?php if (!empty($categorized_packages['company_formation'])): ?>
                <div class="mb-10 md:mb-12">
                    <div class="flex items-center mb-6 md:mb-8">
                        <div class="w-12 h-12 md:w-14 md:h-14 bg-gradient-to-br from-purple-500 via-indigo-600 to-blue-700 rounded-2xl flex items-center justify-center mr-3 md:mr-4 shadow-lg shadow-purple-500/30">
                            <svg class="w-6 h-6 md:w-7 md:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-2xl md:text-3xl font-bold text-gray-900">Şirket Kurulum Paketleri</h2>
                            <p class="text-gray-600 mt-1 text-sm md:text-base">Yurt dışında şirketinizi hızlı ve kolay kurun</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
                        <?php foreach ($categorized_packages['company_formation'] as $package): 
                            $features = json_decode($package['features'], true) ?? [];
                        ?>
                        <div class="package-card bg-white rounded-3xl shadow-md hover:shadow-2xl overflow-hidden border border-gray-100">
                            <div class="p-5 md:p-8">
                                <div class="flex items-start justify-between mb-4">
                                    <div class="w-16 h-16 md:w-20 md:h-20 bg-gradient-to-br from-purple-100 via-indigo-100 to-blue-100 rounded-2xl flex items-center justify-center shadow-inner">
                                        <svg class="w-8 h-8 md:w-10 md:h-10 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                        </svg>
                                    </div>
                                    <?php if ($package['is_home_featured']): ?>
                                    <div class="relative">
                                        <span class="absolute -top-2 -right-2 bg-gradient-to-r from-orange-400 via-red-500 to-pink-500 text-white text-xs font-black px-2 py-1 md:px-3 md:py-1.5 rounded-full shadow-lg animate-pulse">
                                            ⭐ ÖNERİLEN
                                        </span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                
                                <h3 class="text-xl md:text-2xl font-bold text-gray-900 mb-3 leading-tight"><?= $package['name'] ?></h3>
                                <p class="text-gray-600 mb-6 line-clamp-2 leading-relaxed text-sm md:text-base"><?= $package['description'] ?></p>
                                
                                <?php if (!empty($features)): ?>
                                <div class="mb-6 md:mb-8 bg-gradient-to-br from-gray-50 to-white rounded-2xl p-3 md:p-4 border border-gray-100">
                                    <ul class="space-y-2 md:space-y-3">
                                        <?php foreach (array_slice($features, 0, 4) as $feature): ?>
                                        <li class="flex items-start text-xs md:text-sm text-gray-700">
                                            <div class="feature-check rounded-full p-1 mr-2 md:mr-3 mt-0.5 flex-shrink-0">
                                                <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </div>
                                            <span class="leading-relaxed"><?= $feature ?></span>
                                        </li>
                                        <?php endforeach; ?>
                                        <?php if (count($features) > 4): ?>
                                        <li class="text-xs md:text-sm text-gray-500 italic font-medium ml-6 md:ml-8">
                                            +<?= count($features) - 4 ?> özellik daha
                                        </li>
                                        <?php endif; ?>
                                    </ul>
                                </div>
                                <?php endif; ?>
                                
                                <div class="border-t border-gray-200 pt-5 md:pt-6">
                                    <a href="https://wa.me/+908503057423" class="block">
                                        <button class="w-full bg-gradient-to-r from-purple-600 via-indigo-600 to-blue-600 text-white py-3 md:py-4 rounded-2xl font-bold text-base md:text-lg hover:shadow-xl hover:shadow-purple-500/30 transform hover:scale-[1.02] transition-all duration-300">
                                            💬 WhatsApp ile İletişim
                                        </button>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Vergi Hizmetleri -->
                <?php if (!empty($categorized_packages['tax_services'])): ?>
                <div class="mb-10 md:mb-12">
                    <div class="flex items-center mb-6 md:mb-8">
                        <div class="w-12 h-12 md:w-14 md:h-14 bg-gradient-to-br from-green-500 via-emerald-600 to-teal-700 rounded-2xl flex items-center justify-center mr-3 md:mr-4 shadow-lg shadow-green-500/30">
                            <svg class="w-6 h-6 md:w-7 md:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-2xl md:text-3xl font-bold text-gray-900">Vergi ve Muhasebe Hizmetleri</h2>
                            <p class="text-gray-600 mt-1 text-sm md:text-base">Profesyonel vergi danışmanlığı ve destek</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-5">
                        <?php foreach ($categorized_packages['tax_services'] as $package): ?>
                        <div class="package-card bg-white rounded-3xl shadow-md hover:shadow-2xl overflow-hidden border border-gray-100">
                            <div class="p-5 md:p-6">
                                <div class="w-14 h-14 md:w-16 md:h-16 bg-gradient-to-br from-green-100 via-emerald-100 to-teal-100 rounded-2xl flex items-center justify-center mb-4 md:mb-5 shadow-inner">
                                    <svg class="w-7 h-7 md:w-8 md:h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                    </svg>
                                </div>
                                
                                <h3 class="text-base md:text-lg font-bold text-gray-900 mb-3 leading-tight"><?= $package['name'] ?></h3>
                                <p class="text-gray-600 text-xs md:text-sm mb-5 md:mb-6 line-clamp-3 leading-relaxed"><?= $package['description'] ?></p>
                                
                                <div class="border-t border-gray-200 pt-4 md:pt-5">
                                    <a href="https://wa.me/+908503057423" class="block">
                                        <button class="w-full bg-gradient-to-r from-green-600 to-emerald-600 text-white py-2.5 md:py-3 rounded-2xl font-bold text-sm md:text-base hover:shadow-xl hover:shadow-green-500/30 transform hover:scale-[1.02] transition-all duration-300">
                                            💬 Bilgi Al
                                        </button>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Banka ve Ödeme Sistemleri -->
                <?php if (!empty($categorized_packages['banking'])): ?>
                <div class="mb-10 md:mb-12">
                    <div class="flex items-center mb-6 md:mb-8">
                        <div class="w-12 h-12 md:w-14 md:h-14 bg-gradient-to-br from-blue-500 via-cyan-600 to-sky-700 rounded-2xl flex items-center justify-center mr-3 md:mr-4 shadow-lg shadow-blue-500/30">
                            <svg class="w-6 h-6 md:w-7 md:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-2xl md:text-3xl font-bold text-gray-900">Banka ve Ödeme Sistemleri</h2>
                            <p class="text-gray-600 mt-1 text-sm md:text-base">Küresel finansal hizmetler</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 md:gap-5">
                        <?php foreach ($categorized_packages['banking'] as $package): ?>
                        <div class="package-card bg-white rounded-3xl shadow-md hover:shadow-2xl overflow-hidden border border-gray-100">
                            <div class="p-5 md:p-6">
                                <div class="w-14 h-14 md:w-16 md:h-16 bg-gradient-to-br from-blue-100 via-cyan-100 to-sky-100 rounded-2xl flex items-center justify-center mb-4 md:mb-5 shadow-inner">
                                    <?php if (stripos($package['name'], 'Stripe') !== false): ?>
                                        <span class="text-2xl md:text-3xl font-black text-blue-600">S</span>
                                    <?php elseif (stripos($package['name'], 'PayPal') !== false): ?>
                                        <span class="text-xl md:text-2xl font-black text-blue-700">PP</span>
                                    <?php elseif (stripos($package['name'], 'Wise') !== false): ?>
                                        <span class="text-xl md:text-2xl font-black text-green-600">W</span>
                                    <?php else: ?>
                                        <svg class="w-7 h-7 md:w-8 md:h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>
                                        </svg>
                                    <?php endif; ?>
                                </div>
                                
                                <h3 class="text-base md:text-lg font-bold text-gray-900 mb-3 leading-tight"><?= $package['name'] ?></h3>
                                <p class="text-gray-600 text-xs md:text-sm mb-4 line-clamp-2 leading-relaxed"><?= $package['description'] ?></p>
                                
                                <?php if (!empty($package['price']) && $package['price'] > 0): ?>
                                <div class="mb-4 md:mb-5">
                                    <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl p-2 md:p-3 border border-gray-100 text-center">
                                        <span class="text-2xl md:text-3xl font-black text-gray-900">$<?= number_format($package['price'], 0) ?></span>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="border-t border-gray-200 pt-4 md:pt-5">
                                    <button onclick="openPaymentModal(<?= $package['id'] ?>)" 
                                            class="w-full bg-gradient-to-r from-blue-600 to-cyan-600 text-white py-2.5 md:py-3 rounded-2xl font-bold text-sm md:text-base hover:shadow-xl hover:shadow-blue-500/30 transform hover:scale-[1.02] transition-all duration-300">
                                        🛒 Satın Al
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Adres ve Ofis Hizmetleri -->
                <?php if (!empty($categorized_packages['address_services'])): ?>
                <div class="mb-10 md:mb-12">
                    <div class="flex items-center mb-6 md:mb-8">
                        <div class="w-12 h-12 md:w-14 md:h-14 bg-gradient-to-br from-orange-500 via-amber-600 to-yellow-700 rounded-2xl flex items-center justify-center mr-3 md:mr-4 shadow-lg shadow-orange-500/30">
                            <svg class="w-6 h-6 md:w-7 md:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-2xl md:text-3xl font-bold text-gray-900">Adres ve Ofis Hizmetleri</h2>
                            <p class="text-gray-600 mt-1 text-sm md:text-base">Profesyonel adres hizmetleri</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
                        <?php foreach ($categorized_packages['address_services'] as $package): 
                            $features = json_decode($package['features'], true) ?? [];
                        ?>
                        <div class="package-card bg-white rounded-3xl shadow-md hover:shadow-2xl overflow-hidden border border-gray-100">
                            <div class="p-5 md:p-8">
                                <div class="w-16 h-16 md:w-20 md:h-20 bg-gradient-to-br from-orange-100 via-amber-100 to-yellow-100 rounded-2xl flex items-center justify-center mb-5 md:mb-6 shadow-inner">
                                    <svg class="w-8 h-8 md:w-10 md:h-10 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                    </svg>
                                </div>
                                
                                <h3 class="text-xl md:text-2xl font-bold text-gray-900 mb-3 leading-tight"><?= $package['name'] ?></h3>
                                <p class="text-gray-600 mb-6 leading-relaxed text-sm md:text-base"><?= $package['description'] ?></p>
                                
                                <?php if (!empty($features)): ?>
                                <div class="mb-6 md:mb-8 bg-gradient-to-br from-gray-50 to-white rounded-2xl p-3 md:p-4 border border-gray-100">
                                    <ul class="space-y-2 md:space-y-3">
                                        <?php foreach (array_slice($features, 0, 3) as $feature): ?>
                                        <li class="flex items-start text-xs md:text-sm text-gray-700">
                                            <div class="feature-check rounded-full p-1 mr-2 md:mr-3 mt-0.5 flex-shrink-0">
                                                <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </div>
                                            <span class="leading-relaxed"><?= $feature ?></span>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <?php endif; ?>
                                
                                <div class="border-t border-gray-200 pt-5 md:pt-6">
                                    <?php if (!empty($package['price']) && $package['price'] > 0): ?>
                                    <div class="mb-4">
                                        <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl p-3 md:p-4 border border-gray-100 text-center">
                                            <span class="text-2xl md:text-3xl font-black text-gray-900">$<?= number_format($package['price'], 2) ?></span>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <button onclick="openPaymentModal(<?= $package['id'] ?>)" 
                                            class="w-full bg-gradient-to-r from-orange-600 to-amber-600 text-white py-3 md:py-4 rounded-2xl font-bold text-base md:text-lg hover:shadow-xl hover:shadow-orange-500/30 transform hover:scale-[1.02] transition-all duration-300">
                                        🛒 Satın Al
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Danışmanlık Hizmetleri -->
                <?php if (!empty($categorized_packages['consulting'])): ?>
                <div class="mb-10 md:mb-12">
                    <div class="flex items-center mb-6 md:mb-8">
                        <div class="w-12 h-12 md:w-14 md:h-14 bg-gradient-to-br from-violet-500 via-purple-600 to-fuchsia-700 rounded-2xl flex items-center justify-center mr-3 md:mr-4 shadow-lg shadow-violet-500/30">
                            <svg class="w-6 h-6 md:w-7 md:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-2xl md:text-3xl font-bold text-gray-900">Danışmanlık Hizmetleri</h2>
                            <p class="text-gray-600 mt-1 text-sm md:text-base">Uzman danışmanlık ve destek</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
                        <?php foreach ($categorized_packages['consulting'] as $package): 
                            $features = json_decode($package['features'], true) ?? [];
                        ?>
                        <div class="package-card bg-white rounded-3xl shadow-md hover:shadow-2xl overflow-hidden border border-gray-100">
                            <div class="p-5 md:p-8">
                                <div class="w-16 h-16 md:w-20 md:h-20 bg-gradient-to-br from-violet-100 via-purple-100 to-fuchsia-100 rounded-2xl flex items-center justify-center mb-5 md:mb-6 shadow-inner">
                                    <svg class="w-8 h-8 md:w-10 md:h-10 text-violet-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                    </svg>
                                </div>
                                
                                <h3 class="text-xl md:text-2xl font-bold text-gray-900 mb-3 leading-tight"><?= $package['name'] ?></h3>
                                <p class="text-gray-600 mb-6 leading-relaxed text-sm md:text-base"><?= $package['description'] ?></p>
                                
                                <?php if (!empty($features)): ?>
                                <div class="mb-6 md:mb-8 bg-gradient-to-br from-gray-50 to-white rounded-2xl p-3 md:p-4 border border-gray-100">
                                    <ul class="space-y-2 md:space-y-3">
                                        <?php foreach ($features as $feature): ?>
                                        <li class="flex items-start text-xs md:text-sm text-gray-700">
                                            <div class="feature-check rounded-full p-1 mr-2 md:mr-3 mt-0.5 flex-shrink-0">
                                                <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </div>
                                            <span class="leading-relaxed"><?= $feature ?></span>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <?php endif; ?>
                                
                                <div class="border-t border-gray-200 pt-5 md:pt-6">
                                    <?php if (!empty($package['price']) && $package['price'] > 0): ?>
                                    <div class="mb-4">
                                        <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl p-3 md:p-4 border border-gray-100 text-center">
                                            <span class="text-2xl md:text-3xl font-black text-gray-900">$<?= number_format($package['price'], 2) ?></span>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <button onclick="openPaymentModal(<?= $package['id'] ?>)" 
                                            class="w-full bg-gradient-to-r from-violet-600 to-purple-600 text-white py-3 md:py-4 rounded-2xl font-bold text-base md:text-lg hover:shadow-xl hover:shadow-violet-500/30 transform hover:scale-[1.02] transition-all duration-300">
                                        🛒 Satın Al
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Diğer Hizmetler -->
                <?php if (!empty($categorized_packages['other'])): ?>
                <div class="mb-10 md:mb-12">
                    <div class="flex items-center mb-6 md:mb-8">
                        <div class="w-12 h-12 md:w-14 md:h-14 bg-gradient-to-br from-gray-500 via-slate-600 to-zinc-700 rounded-2xl flex items-center justify-center mr-3 md:mr-4 shadow-lg shadow-gray-500/30">
                            <svg class="w-6 h-6 md:w-7 md:h-7 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-2xl md:text-3xl font-bold text-gray-900">Diğer Hizmetler</h2>
                            <p class="text-gray-600 mt-1 text-sm md:text-base">Ekstra hizmetler ve destekler</p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-6">
                        <?php foreach ($categorized_packages['other'] as $package): 
                            $features = json_decode($package['features'], true) ?? [];
                        ?>
                        <div class="package-card bg-white rounded-3xl shadow-md hover:shadow-2xl overflow-hidden border border-gray-100">
                            <div class="p-5 md:p-8">
                                <div class="w-16 h-16 md:w-20 md:h-20 bg-gradient-to-br from-gray-100 via-slate-100 to-zinc-100 rounded-2xl flex items-center justify-center mb-5 md:mb-6 shadow-inner">
                                    <svg class="w-8 h-8 md:w-10 md:h-10 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"></path>
                                    </svg>
                                </div>
                                
                                <h3 class="text-xl md:text-2xl font-bold text-gray-900 mb-3 leading-tight"><?= $package['name'] ?></h3>
                                <p class="text-gray-600 mb-6 leading-relaxed text-sm md:text-base"><?= $package['description'] ?></p>
                                
                                <?php if (!empty($features)): ?>
                                <div class="mb-6 md:mb-8 bg-gradient-to-br from-gray-50 to-white rounded-2xl p-3 md:p-4 border border-gray-100">
                                    <ul class="space-y-2 md:space-y-3">
                                        <?php foreach (array_slice($features, 0, 3) as $feature): ?>
                                        <li class="flex items-start text-xs md:text-sm text-gray-700">
                                            <div class="feature-check rounded-full p-1 mr-2 md:mr-3 mt-0.5 flex-shrink-0">
                                                <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </div>
                                            <span class="leading-relaxed"><?= $feature ?></span>
                                        </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <?php endif; ?>
                                
                                <div class="border-t border-gray-200 pt-5 md:pt-6">
                                    <?php if (!empty($package['price']) && $package['price'] > 0): ?>
                                    <div class="mb-4">
                                        <div class="bg-gradient-to-br from-gray-50 to-white rounded-xl p-3 md:p-4 border border-gray-100 text-center">
                                            <span class="text-2xl md:text-3xl font-black text-gray-900">$<?= number_format($package['price'], 2) ?></span>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    <button onclick="openPaymentModal(<?= $package['id'] ?>)" 
                                            class="w-full bg-gradient-to-r from-gray-600 to-slate-600 text-white py-3 md:py-4 rounded-2xl font-bold text-base md:text-lg hover:shadow-xl hover:shadow-gray-500/30 transform hover:scale-[1.02] transition-all duration-300">
                                        🛒 Satın Al
                                    </button>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

            </div>
        </main>
    </div>

    <!-- Ödeme Modalı -->
    <?php include 'includes/payment-modal.php'; ?>

    <!-- Toast Bildirim -->
    <div id="toast" class="fixed bottom-4 right-4 transform translate-x-full transition-transform duration-300 ease-in-out z-50">
        <div class="bg-white rounded-xl shadow-2xl p-4 flex items-center space-x-3 min-w-[320px] border border-gray-100">
            <div id="toastIcon"></div>
            <div>
                <p id="toastTitle" class="font-bold text-gray-900"></p>
                <p id="toastMessage" class="text-sm text-gray-500"></p>
            </div>
        </div>
    </div>

    <script src="assets/js/toast.js"></script>
</body>
</html>
