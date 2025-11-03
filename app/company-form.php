





<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'includes/db_config.php';

























// Ülke kontrolü
$country_code = $_GET['country'] ?? 'US';
if ($country_code !== 'US') {
    header('Location: create-company.php');
    exit;
}

// Eyaletleri çek
$stmt = $pdo->prepare("SELECT * FROM states WHERE country_code = ? AND is_active = 1 ORDER BY state_name ASC");
$stmt->execute([$country_code]);
$states = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Zorunlu paketleri çek
$stmt = $pdo->prepare("
    SELECT * FROM packages 
    WHERE country_code = ? 
    AND (name LIKE '%Şirket Kuruluş%' OR name LIKE '%Adres & Yasal Temsilci%' OR name LIKE '%BOI%')
    ORDER BY id ASC
");
$stmt->execute([$country_code]);
$required_packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Temel paketleri çek (Step 4 için)
$stmt = $pdo->prepare("
    SELECT * FROM packages 
    WHERE country_code = ? 
    AND (name LIKE '%EIN%' OR name LIKE '%ITIN%' OR name LIKE '%Vergi Paketi%')
    ORDER BY id ASC
");
$stmt->execute([$country_code]);
$basic_packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ek hizmetleri çek (Step 5 için)
$stmt = $pdo->prepare("
    SELECT * FROM packages 
    WHERE country_code = ? 
    AND name NOT LIKE '%Şirket Kuruluş%' 
    AND name NOT LIKE '%Adres & Yasal Temsilci%'
    AND name NOT LIKE '%BOI%'
    AND name NOT LIKE '%EIN%'
    AND name NOT LIKE '%ITIN%'
    AND name NOT LIKE '%Vergi Paketi%'
    ORDER BY id ASC
");
$stmt->execute([$country_code]);
$additional_packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Şirket Kurulum Formu";
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .step-content { display: none; }
        .step-content.active { display: block; }
        .company-type-card {
            border: 3px solid transparent;
            transition: all 0.3s ease;
        }
        .company-type-card.selected {
            border-color: #1278b7;
            background-color: #e8f7ff;
            box-shadow: 0 4px 20px rgba(18, 120, 183, 0.1);
        }
        .company-type-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(18,120,183,0.15);
            border-color: #1278b7;
            background-color: #f5fbff;
        }
        .package-card {
            border: 2px solid transparent;
            transition: all 0.3s ease;
        }
        .package-card.selected {
            border-color: #1278b7;
            background-color: #f0feff;
            box-shadow: 0 8px 24px rgba(18,120,183,0.12);
        }
        .package-card:hover { 
            transform: translateY(-2px);
            box-shadow: 0 10px 24px rgba(0,0,0,0.08);
            border-color: #1278b7;
            background-color: #f8fdff;
        }
        .required-package {
            border-color: #e5e7eb;
        }
        .required-package.selected {
            opacity: 1;
            border-color: #1278b7;
            background-color: #f0feff;
        }
        .state-card {
            transition: all 0.25s ease;
        }
        .state-card:hover {
            transform: translateY(-2px) scale(1.01);
            box-shadow: 0 10px 24px rgba(0,0,0,0.1);
            border-color: #1278b7;
            background-color: #f5fbff;
        }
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
                <div class="flex items-center justify-between px-4 lg:px-8 py-4">
                    <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#56c0c1] to-[#1278b7]">Şirket Kurulum</span> Formu
                    </h1>
                    <a href="create-company.php" class="text-gray-600 hover:text-gray-900 p-2 rounded-lg hover:bg-gray-100">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </a>
                </div>
            </header>

            <div class="p-4 lg:p-8">
                <!-- Progress Bar -->
                <div class="max-w-7xl mx-auto mb-8">
                    <div class="flex items-center justify-between">
                        <!-- Step 1 -->
                        <div class="flex items-center step-indicator" data-step="1">
                            <div class="w-12 h-12 bg-gradient-to-r from-[#56c0c1] to-[#1278b7] rounded-full flex items-center justify-center text-white font-bold shadow-lg">
                                1
                            </div>
                            <span class="ml-3 font-medium text-gray-900 hidden sm:inline">Kişisel Bilgiler</span>
                        </div>
                        
                        <div class="hidden sm:flex items-center flex-1 mx-4">
                            <div class="h-1 bg-gray-200 flex-1 rounded step-line" data-step="1"></div>
                        </div>
                        
                        <!-- Step 2 -->
                        <div class="flex items-center step-indicator" data-step="2">
                            <div class="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center text-gray-500 font-bold">
                                2
                            </div>
                            <span class="ml-3 font-medium text-gray-500 hidden sm:inline">Şirket Tipi</span>
                        </div>
                        
                        <div class="hidden sm:flex items-center flex-1 mx-4">
                            <div class="h-1 bg-gray-200 flex-1 rounded step-line" data-step="2"></div>
                        </div>
                        
                        <!-- Step 3 -->
                        <div class="flex items-center step-indicator" data-step="3">
                            <div class="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center text-gray-500 font-bold">
                                3
                            </div>
                            <span class="ml-3 font-medium text-gray-500 hidden sm:inline">Eyalet & İsim</span>
                        </div>
                        
                        <div class="hidden sm:flex items-center flex-1 mx-4">
                            <div class="h-1 bg-gray-200 flex-1 rounded step-line" data-step="3"></div>
                        </div>
                        
                        <!-- Step 4 -->
                        <div class="flex items-center step-indicator" data-step="4">
                            <div class="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center text-gray-500 font-bold">
                                4
                            </div>
                            <span class="ml-3 font-medium text-gray-500 hidden sm:inline">Temel Paketler</span>
                        </div>
                        
                        <div class="hidden sm:flex items-center flex-1 mx-4">
                            <div class="h-1 bg-gray-200 flex-1 rounded step-line" data-step="4"></div>
                        </div>
                        
                        <!-- Step 5 -->
                        <div class="flex items-center step-indicator" data-step="5">
                            <div class="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center text-gray-500 font-bold">
                                5
                            </div>
                            <span class="ml-3 font-medium text-gray-500 hidden sm:inline">Ek Hizmetler</span>
                        </div>
                        
                        <div class="hidden sm:flex items-center flex-1 mx-4">
                            <div class="h-1 bg-gray-200 flex-1 rounded step-line" data-step="5"></div>
                        </div>
                        
                        <!-- Step 6 -->
                        <div class="flex items-center step-indicator" data-step="6">
                            <div class="w-12 h-12 bg-gray-200 rounded-full flex items-center justify-center text-gray-500 font-bold">
                                6
                            </div>
                            <span class="ml-3 font-medium text-gray-500 hidden sm:inline">Özet & Ödeme</span>
                        </div>
                    </div>
                </div>

                <!-- Form Container -->
                <div class="max-w-7xl mx-auto">
                    <form id="companyForm" onsubmit="handleFormSubmit(event)">
                        <!-- Step 1: Kişisel Bilgiler -->
                        <div class="step-content active" data-step="1">
                            <div class="bg-white rounded-2xl shadow-lg p-8">
                                <div class="mb-8">
                                    <h2 class="text-3xl font-bold text-gray-900 mb-2">
                                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#56c0c1] to-[#1278b7]">Kişisel</span> Bilgileriniz
                                    </h2>
                                    <p class="text-gray-600">Şirket kurulumu için gerekli kişisel bilgilerinizi giriniz. Bu bilgiler resmi evraklarda kullanılacaktır.</p>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Ad <span class="text-red-500">*</span>
                                        </label>
                                        <input type="text" name="first_name" required
                                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                                               placeholder="Adınızı giriniz">
                                        <p class="text-xs text-gray-500 mt-1">Pasaportunuzda yazan isminiz</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Soyad <span class="text-red-500">*</span>
                                        </label>
                                        <input type="text" name="last_name" required
                                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition"
                                               placeholder="Soyadınızı giriniz">
                                        <p class="text-xs text-gray-500 mt-1">Pasaportunuzda yazan soyadınız</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Telefon Numarası <span class="text-red-500">*</span>
                                        </label>
                                        <input type="tel" id="phone" name="phone" required
                                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                                        <p class="text-xs text-gray-500 mt-1">WhatsApp iletişimi için kullanılacak</p>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-2">
                                            Doğum Tarihi <span class="text-red-500">*</span>
                                        </label>
                                        <input type="date" name="birth_date" required
                                               class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                                        <p class="text-xs text-gray-500 mt-1">Resmi belgelerde kullanılacak</p>
                                    </div>
                                </div>
                                
                                <div class="mt-8 flex justify-end">
                                    <button type="button" onclick="nextStep()" 
                                            class="bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white px-8 py-3 rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition flex items-center">
                                        Devam Et
                                        <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Step 2: Şirket Tipi -->
                        <div class="step-content" data-step="2">
                            <div class="bg-white rounded-2xl shadow-lg p-8">
                                <div class="mb-8">
                                    <h2 class="text-3xl font-bold text-gray-900 mb-2">
                                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#56c0c1] to-[#1278b7]">Şirket Tipi</span> Seçimi
                                    </h2>
                                    <p class="text-gray-600">İşletmenizin yapısına en uygun şirket tipini seçin. Her şirket tipinin kendine özgü avantajları vardır.</p>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                    <!-- LLC -->
                                    <div class="company-type-card rounded-2xl p-6 border-2 hover:shadow-xl cursor-pointer relative overflow-hidden group" 
                                         onclick="selectCompanyType('LLC')" data-type="LLC">
                                        <div class="absolute top-4 right-4 opacity-0 transition-opacity" data-check>
                                            <div class="w-8 h-8 bg-gradient-to-r from-[#56c0c1] to-[#1278b7] rounded-full flex items-center justify-center">
                                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <div class="w-14 h-14 bg-gradient-to-r from-blue-100 to-blue-200 rounded-xl flex items-center justify-center mb-4">
                                                <svg class="w-8 h-8 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                                </svg>
                                            </div>
                                            <h3 class="text-xl font-bold text-gray-900">Limited Liability Company (LLC)</h3>
                                        </div>
                                        <div class="absolute top-3 right-3 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">Önerilen</span>
                                        </div>
                                        
                                        <div class="mb-4 space-y-2">
                                            <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                                                </svg>
                                                En Çok Tercih Edilen
                                            </div>
                                            <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M2 11a1 1 0 011-1h2a1 1 0 011 1v5a1 1 0 01-1 1H3a1 1 0 01-1-1v-5zM8 7a1 1 0 011-1h2a1 1 0 011 1v9a1 1 0 01-1 1H9a1 1 0 01-1-1V7zM14 4a1 1 0 011-1h2a1 1 0 011 1v12a1 1 0 01-1 1h-2a1 1 0 01-1-1V4z"></path>
                                                </svg>
                                                E-Ticaret İçin Uygun
                                            </div>
                                        </div>
                                        
                                        <div class="text-gray-600 mb-4 text-sm leading-relaxed">
                                            LLC, işletme sahiplerine kişisel varlık koruması sağlayan ve esnek yönetim sunan bir şirket türüdür. E-ticaret ve küçük işletmeler için idealdir.
                                        </div>
                                        
                                        <div class="mb-4 p-3 bg-gray-50 rounded-lg">
                                            <h4 class="text-sm font-semibold text-gray-900 mb-2">Öne Çıkan Özellikler:</h4>
                                            <ul class="text-xs text-gray-600 space-y-1">
                                                <li class="flex items-start">
                                                    <svg class="w-4 h-4 text-green-500 mr-1 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                    </svg>
                                                    Kişisel varlık koruması
                                                </li>
                                                <li class="flex items-start">
                                                    <svg class="w-4 h-4 text-green-500 mr-1 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                    </svg>
                                                    Esnek vergilendirme seçenekleri
                                                </li>
                                                <li class="flex items-start">
                                                    <svg class="w-4 h-4 text-green-500 mr-1 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                    </svg>
                                                    Minimum kurumsal formalite
                                                </li>
                                            </ul>
                                        </div>
                                        
                                        <div class="border-t pt-4">
                                            <div class="flex items-center justify-center space-x-2 mb-3">
                                                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/a/a9/Amazon_logo.svg/2560px-Amazon_logo.svg.png" alt="Amazon" class="h-6 opacity-75">
                                                <img src="https://cdn3.iconfinder.com/data/icons/social-media-2068/64/_shopping-512.png" alt="Shopify" class="h-6 opacity-75">
                                                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/b/ba/Stripe_Logo%2C_revised_2016.svg/1024px-Stripe_Logo%2C_revised_2016.svg.png" alt="Stripe" class="h-6 opacity-75">
                                                <img src="https://upload.wikimedia.org/wikipedia/commons/b/b7/PayPal_Logo_Icon_2014.svg" alt="PayPal" class="h-6 opacity-75">
                                            </div>
                                            <p class="text-xs text-center text-gray-500">Bu platformlarda işlem yapabilirsiniz</p>
                                        </div>
                                        
                                        <input type="radio" name="company_type" value="LLC" class="hidden">
                                    </div>
                                    
                                    <!-- C-Corp -->
                                    <div class="company-type-card rounded-2xl p-6 border-2 hover:shadow-xl cursor-pointer relative overflow-hidden group" 
                                         onclick="selectCompanyType('C-CORP')" data-type="C-CORP">
                                        <div class="absolute top-4 right-4 opacity-0 transition-opacity" data-check>
                                            <div class="w-8 h-8 bg-gradient-to-r from-[#56c0c1] to-[#1278b7] rounded-full flex items-center justify-center">
                                                <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-4">
                                            <div class="w-14 h-14 bg-gradient-to-r from-purple-100 to-purple-200 rounded-xl flex items-center justify-center mb-4">
                                                <svg class="w-8 h-8 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                                                </svg>
                                            </div>
                                            <h3 class="text-xl font-bold text-gray-900">General Corporation (C-Corp)</h3>
                                        </div>
                                        <div class="absolute top-3 right-3 opacity-0 group-hover:opacity-100 transition-opacity">
                                            <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-purple-100 text-purple-700">Kurumsal</span>
                                        </div>
                                        
                                        <div class="mb-4 space-y-2">
                                            <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-purple-100 text-purple-800">
                                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M6 6V5a3 3 0 013-3h2a3 3 0 013 3v1h2a2 2 0 012 2v3.57A22.952 22.952 0 0110 13a22.95 22.95 0 01-8-1.43V8a2 2 0 012-2h2zm2-1a1 1 0 011-1h2a1 1 0 011 1v1H8V5zm1 5a1 1 0 011-1h.01a1 1 0 010 2H10a1 1 0 01-1-1z" clip-rule="evenodd"></path>
                                </svg>
                                                Yatırım İçin İdeal
                                            </div>
                                            <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                                                <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                    <path fill-rule="evenodd" d="M5 5a3 3 0 015-2.236A3 3 0 0114.83 6H16a2 2 0 110 4h-5V9a1 1 0 10-2 0v1H4a2 2 0 110-4h1.17C5.06 5.687 5 5.35 5 5zm4 1V5a1 1 0 10-1 1h1zm3 0a1 1 0 10-1-1v1h1z" clip-rule="evenodd"></path>
                                                </svg>
                                                Büyük Ölçekli
                                            </div>
                                        </div>
                                        
                                        <div class="text-gray-600 mb-4 text-sm leading-relaxed">
                                            C-Corp, sınırsız hissedar kabul edebilen ve yatırımcılar için en uygun şirket yapılarından biridir. Halka açılma planınız varsa idealdir.
                                        </div>
                                        
                                        <div class="mb-4 p-3 bg-gray-50 rounded-lg">
                                            <h4 class="text-sm font-semibold text-gray-900 mb-2">Öne Çıkan Özellikler:</h4>
                                            <ul class="text-xs text-gray-600 space-y-1">
                                                <li class="flex items-start">
                                                    <svg class="w-4 h-4 text-green-500 mr-1 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                    </svg>
                                                    Sınırsız hissedar sayısı
                                                </li>
                                                <li class="flex items-start">
                                                    <svg class="w-4 h-4 text-green-500 mr-1 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                    </svg>
                                                    Yatırım alımına uygun
                                                </li>
                                                <li class="flex items-start">
                                                    <svg class="w-4 h-4 text-orange-500 mr-1 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                                    </svg>
                                                   </svg>
                                                   Çifte vergilendirme riski
                                               </li>
                                           </ul>
                                       </div>
                                       
                                       <div class="border-t pt-4">
                                           <p class="text-xs text-center text-gray-600">Kurumsal yapı ve yönetim kurulu gerektirir</p>
                                       </div>
                                       
                                       <input type="radio" name="company_type" value="C-CORP" class="hidden">
                                   </div>
                                   
                                   <!-- S-Corp -->
                                   <div class="company-type-card rounded-2xl p-6 border-2 hover:shadow-xl cursor-pointer relative overflow-hidden" 
                                        onclick="selectCompanyType('S-CORP')" data-type="S-CORP">
                                       <div class="absolute top-4 right-4 opacity-0 transition-opacity" data-check>
                                           <div class="w-8 h-8 bg-gradient-to-r from-[#56c0c1] to-[#1278b7] rounded-full flex items-center justify-center">
                                               <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"></path>
                                               </svg>
                                           </div>
                                       </div>
                                       
                                       <div class="mb-4">
                                           <div class="w-14 h-14 bg-gradient-to-r from-green-100 to-green-200 rounded-xl flex items-center justify-center mb-4">
                                               <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                               </svg>
                                           </div>
                                           <h3 class="text-xl font-bold text-gray-900">S-Corporation (S-Corp)</h3>
                                       </div>
                                       
                                       <div class="mb-4 space-y-2">
                                           <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800">
                                               <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                   <path fill-rule="evenodd" d="M4 4a2 2 0 00-2 2v4a2 2 0 002 2V6h10a2 2 0 00-2-2H4zm2 6a2 2 0 012-2h8a2 2 0 012 2v4a2 2 0 01-2 2H8a2 2 0 01-2-2v-4zm6 4a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"></path>
                                               </svg>
                                               Vergi Avantajlı
                                           </div>
                                           <div class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                                               <svg class="w-3 h-3 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                   <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                               </svg>
                                               Sınırlı Hissedar
                                           </div>
                                       </div>
                                       
                                       <div class="text-gray-600 mb-4 text-sm leading-relaxed">
                                           S-Corp, çifte vergilendirmeden kaçınmak için kazançları doğrudan hissedarlara geçiren bir yapıdır. ABD vatandaşları için uygundur.
                                       </div>
                                       
                                       <div class="mb-4 p-3 bg-gray-50 rounded-lg">
                                           <h4 class="text-sm font-semibold text-gray-900 mb-2">Öne Çıkan Özellikler:</h4>
                                           <ul class="text-xs text-gray-600 space-y-1">
                                               <li class="flex items-start">
                                                   <svg class="w-4 h-4 text-green-500 mr-1 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                   </svg>
                                                   Pass-through vergilendirme
                                               </li>
                                               <li class="flex items-start">
                                                   <svg class="w-4 h-4 text-orange-500 mr-1 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                                   </svg>
                                                   Maksimum 100 hissedar
                                               </li>
                                               <li class="flex items-start">
                                                   <svg class="w-4 h-4 text-red-500 mr-1 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path>
                                                   </svg>
                                                   Yabancılar hissedar olamaz
                                               </li>
                                           </ul>
                                       </div>
                                       
                                       <div class="border-t pt-4">
                                           <p class="text-xs text-center text-gray-600">Sadece ABD vatandaşları ve residentslar için</p>
                                       </div>
                                       
                                       <input type="radio" name="company_type" value="S-CORP" class="hidden">
                                   </div>
                               </div>
                               
                               <div class="mt-8 bg-blue-50 rounded-xl p-6 border border-blue-200">
                                   <div class="flex items-start">
                                       <div class="flex-shrink-0">
                                           <svg class="h-6 w-6 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                               <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                           </svg>
                                       </div>
                                       <div class="ml-3 flex-1">
                                           <h3 class="text-sm font-medium text-blue-800">
                                               Hangi şirket türünü seçmeliyim?
                                           </h3>
                                           <div class="mt-2 text-sm text-blue-700">
                                               <p>Doğru şirket türü seçimi işletmenizin geleceği için kritiktir. Size en uygun seçimi yapmak için ücretsiz danışmanlık hizmetimizden yararlanabilirsiniz.</p>
                                           </div>
                                           <div class="mt-4">
                                               <button type="button" onclick="showCompanyComparison()" 
                                                       class="text-sm font-medium text-blue-600 hover:text-blue-500">
                                                   Detaylı karşılaştırma tablosunu görüntüle →
                                               </button>
                                           </div>
                                       </div>
                                   </div>
                               </div>
                               
                               <div class="mt-8 flex justify-between">
                                   <button type="button" onclick="prevStep()" 
                                           class="flex items-center text-gray-600 px-6 py-3 rounded-xl font-semibold hover:text-gray-900 hover:bg-gray-100">
                                       <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"></path>
                                       </svg>
                                       Geri
                                   </button>
                                   <button type="button" onclick="nextStep()" 
                                           class="bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white px-8 py-3 rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition flex items-center">
                                       Devam Et
                                       <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                       </svg>
                                   </button>
                               </div>
                           </div>
                       </div>

                       <!-- Step 3: Eyalet & Şirket İsmi -->
                       <div class="step-content" data-step="3">
                           <div class="bg-white rounded-2xl shadow-lg p-8">
                               <div class="mb-8">
                                   <h2 class="text-3xl font-bold text-gray-900 mb-2">
                                       <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#56c0c1] to-[#1278b7]">Eyalet Seçimi</span> & Şirket İsmi
                                   </h2>
                                   <p class="text-gray-600">Şirketinizi kuracağınız eyaleti ve firma ismini belirleyin.</p>
                               </div>
                               
                               <!-- Ortak Sayısı -->
                               <div class="mb-8">
                                   <label class="block text-sm font-medium text-gray-700 mb-2">Ortak Sayısını Seçiniz</label>
                                   <select name="partners_count" id="partnersCount" onchange="updatePartnersForm()"
                                           class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition">
                                       <option value="1">1 Ortak (Yalnızca Ben)</option>
                                       <option value="2">2 Ortak</option>
                                       <option value="3">3 Ortak</option>
                                       <option value="4">4 Ortak</option>
                                       <option value="5">5+ Ortak</option>
                                   </select>
                                   
                                   <div class="mt-4 p-4 bg-orange-50 border border-orange-200 rounded-xl">
                                       <div class="flex items-start">
                                           <svg class="w-5 h-5 text-orange-400 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                               <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                           </svg>
                                           <div>
                                               <p class="text-sm text-orange-700 font-medium">Önemli Bilgi</p>
                                               <p class="text-sm text-orange-600 mt-1">
                                                   Ortak sayısı verilmesi gereken beyan sayısını etkilemektedir. Fiyatlar ortak sayısına göre değişkenlik gösterebilir.
                                               </p>
                                           </div>
                                       </div>
                                   </div>
                               </div>
                               
                               <!-- Eyalet Seçimi -->
                               <div class="mb-8">
                                   <h3 class="text-xl font-semibold text-gray-900 mb-6">Eyalet Seçiniz</h3>
                                   
                                   <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                       <!-- Wyoming -->
                                       <div class="state-card rounded-xl p-6 border-2 hover:shadow-lg cursor-pointer transition relative" 
                                            onclick="selectState('WY')" data-state="WY">
                                           <div class="absolute top-0 right-0 bg-gradient-to-r from-green-500 to-emerald-500 text-white text-xs font-bold px-3 py-1 rounded-bl-xl rounded-tr-xl">
                                               ÖNERİLEN
                                           </div>
                                           
                                           <div class="text-center mb-4">
                                               <h4 class="text-lg font-bold text-gray-900 mb-2">Wyoming</h4>
                                               <div class="w-24 h-24 mx-auto rounded-xl overflow-hidden shadow-sm border bg-white flex items-center justify-center mb-3">
                                                   <img src="assets/images/us-wy.png" alt="Wyoming Harita" class="w-full h-full object-cover" onerror="this.parentElement.innerHTML='🏔️'">
                                               </div>
                                               <p class="text-xs text-gray-500">ABD Kuzeybatı bölgesi</p>
                                           </div>
                                           
                                           <div class="space-y-3">
                                               <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                                   <span class="text-gray-600 font-medium">Tek Seferlik:</span>
                                                   <span class="font-bold text-lg">$100.00</span>
                                               </div>
                                               <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                                   <span class="text-gray-600 font-medium">Yıllık:</span>
                                                   <span class="font-bold text-lg">$99</span>
                                               </div>
                                           </div>
                                           
                                           <div class="mt-4 space-y-2">
                                               <div class="flex items-start text-sm text-gray-600">
                                                   <svg class="w-4 h-4 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                   </svg>
                                                   En düşük vergi ve harçlar
                                               </div>
                                               <div class="flex items-start text-sm text-gray-600">
                                                   <svg class="w-4 h-4 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                   </svg>
                                                   Gizlilik avantajları
                                               </div>
                                           </div>
                                           
                                           <p class="text-xs text-gray-500 mt-4 italic">
                                               *İmtiyaz vergisi yıllık olarak eyalete ödenir.
                                           </p>
                                           
                                           <button type="button" onclick="checkCompanyName('WY')" 
                                                   class="w-full mt-4 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm hover:from-gray-200 hover:to-gray-300 font-medium transition">
                                               <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                               </svg>
                                               Şirket İsmi Sorgula
                                           </button>
                                       </div>
                                       
                                       <!-- Delaware -->
                                       <div class="state-card rounded-xl p-6 border-2 hover:shadow-lg cursor-pointer transition relative" 
                                            onclick="selectState('DE')" data-state="DE">
                                           <div class="absolute top-0 right-0 bg-gradient-to-r from-green-500 to-emerald-500 text-white text-xs font-bold px-3 py-1 rounded-bl-xl rounded-tr-xl">
                                               ÖNERİLEN
                                           </div>
                                           
                                           <div class="text-center mb-4">
                                               <h4 class="text-lg font-bold text-gray-900 mb-2">Delaware</h4>
                                               <div class="w-24 h-24 mx-auto rounded-xl overflow-hidden shadow-sm border bg-white flex items-center justify-center mb-3">
                                                   <img src="assets/images/us-de.png" alt="Delaware Harita" class="w-full h-full object-cover" onerror="this.parentElement.innerHTML='🏛️'">
                                               </div>
                                               <p class="text-xs text-gray-500">ABD Doğu kıyısı</p>
                                           </div>
                                           
                                           <div class="space-y-3">
                                               <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                                   <span class="text-gray-600 font-medium">Tek Seferlik:</span>
                                                   <span class="font-bold text-lg">$150.00</span>
                                               </div>
                                               <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                                   <span class="text-gray-600 font-medium">Yıllık:</span>
                                                   <span class="font-bold text-lg">$125</span>
                                               </div>
                                           </div>
                                           
                                           <div class="mt-4 space-y-2">
                                               <div class="flex items-start text-sm text-gray-600">
                                                   <svg class="w-4 h-4 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                   </svg>
                                                   Kurumsal merkez prestiji
                                               </div>
                                               <div class="flex items-start text-sm text-gray-600">
                                                   <svg class="w-4 h-4 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                   </svg>
                                                   Esnek şirket kanunları
                                               </div>
                                           </div>
                                           
                                           <p class="text-xs text-gray-500 mt-4 italic">
                                               *İmtiyaz vergisi yıllık olarak eyalete ödenir.
                                           </p>
                                           
                                           <button type="button" onclick="checkCompanyName('DE')" 
                                                   class="w-full mt-4 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm hover:from-gray-200 hover:to-gray-300 font-medium transition">
                                               <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                               </svg>
                                               Şirket İsmi Sorgula
                                           </button>
                                       </div>
                                       
                                       <!-- Diğer Eyaletler -->
                                       <div class="rounded-xl p-6 border-2">
                                           <div class="text-center mb-4">
                                               <h4 class="text-lg font-bold text-gray-900 mb-2">Diğer Eyaletler</h4>
                                               <div class="w-20 h-20 mx-auto bg-gradient-to-br from-gray-100 to-gray-200 rounded-full flex items-center justify-center mb-3">
                                                   <span class="text-2xl">🗺️</span>
                                               </div>
                                           </div>
                                           
                                           <select name="other_state" id="otherState" onchange="selectState(this.value)"
                                                   class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500 mb-4">
                                               <option value="">Eyalet seçiniz</option>
                                               <?php foreach ($states as $state): 
                                                   if (!in_array($state['state_code'], ['WY', 'DE'])):
                                               ?>
                                               <option value="<?= $state['state_code'] ?>" 
                                                       data-setup-fee="<?= $state['setup_fee'] ?>" 
                                                       data-annual-fee="<?= $state['annual_fee'] ?>">
                                                   <?= $state['state_name'] ?>
                                               </option>
                                               <?php 
                                                   endif;
                                               endforeach; 
                                               ?>
                                           </select>
                                           
                                           <div id="otherStateInfo" class="hidden">
                                               <div class="space-y-3">
                                                   <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                                       <span class="text-gray-600 font-medium">Tek Seferlik:</span>
                                                       <span class="font-bold text-lg" id="otherStateSetupFee">-</span>
                                                   </div>
                                                   <div class="flex justify-between items-center p-3 bg-gray-50 rounded-lg">
                                                       <span class="text-gray-600 font-medium">Yıllık:</span>
                                                       <span class="font-bold text-lg" id="otherStateAnnualFee">-</span>
                                                   </div>
                                               </div>
                                               
                                               <button type="button" onclick="checkCompanyName(document.getElementById('otherState').value)" 
                                                       class="w-full mt-4 bg-gradient-to-r from-gray-100 to-gray-200 text-gray-700 px-4 py-2 rounded-lg text-sm hover:from-gray-200 hover:to-gray-300 font-medium transition">
                                                   <svg class="w-4 h-4 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                                   </svg>
                                                   Şirket İsmi Sorgula
                                               </button>
                                           </div>
                                           
                                           <p class="text-xs text-gray-500 mt-4">
                                               Seçilen eyalete göre ücretler ve yasal gereklilikler farklılık gösterebilir. Detaylı bilgi için lütfen ekibimizle iletişime geçin.
                                           </p>
                                       </div>
                                   </div>
                               </div>
                               
                               <!-- Şirket İsmi -->
                               <div class="mb-8">
                                   <h3 class="text-xl font-semibold text-gray-900 mb-4">Şirket İsmi</h3>
                                   
                                   <div class="p-4 bg-blue-50 border border-blue-200 rounded-xl mb-6">
                                       <div class="flex items-start">
                                           <svg class="w-5 h-5 text-blue-400 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                               <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                           </svg>
                                           <div>
                                               <p class="text-sm text-blue-700 font-medium">Şirket İsmi Kuralları</p>
                                               <ul class="text-sm text-blue-600 mt-1 list-disc list-inside">
                                                   <li>LLC için isim sonuna "LLC" veya "Limited Liability Company" eklenmelidir</li>
                                                   <li>C-Corp için "Inc.", "Corp." veya "Corporation" eklenmelidir</li>
                                                   <li>İsim, eyalet içinde benzersiz olmalıdır</li>
                                                   <li>Yanıltıcı veya yasaklı kelimeler kullanılamaz</li>
                                               </ul>
                                           </div>
                                       </div>
                                   </div>
                                   
                                   <div class="space-y-4">
                                       <div>
                                           <label class="block text-sm font-medium text-gray-700 mb-2">
                                               1. Tercih şirket isminizi girin <span class="text-red-500">*</span>
                                           </label>
                                           <input type="text" name="company_name_1" required
                                                  class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                  placeholder="Örn: ABC Technology LLC">
                                           <p class="text-xs text-gray-500 mt-1">Bu isim öncelikli olarak kontrol edilecektir</p>
                                       </div>
                                       
                                       <div>
                                           <label class="block text-sm font-medium text-gray-700 mb-2">
                                               2. Tercih şirket isminizi girin
                                               <span class="text-gray-500">(Opsiyonel)</span>
                                           </label>
                                           <input type="text" name="company_name_2"
                                                  class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                  placeholder="Alternatif isim">
                                           <p class="text-xs text-gray-500 mt-1">İlk isim uygun değilse bu isim kontrol edilecektir</p>
                                       </div>
                                       
                                       <div>
                                           <label class="block text-sm font-medium text-gray-700 mb-2">
                                               3. Tercih şirket isminizi girin
                                               <span class="text-gray-500">(Opsiyonel)</span>
                                           </label>
                                           <input type="text" name="company_name_3"
                                                  class="w-full px-4 py-3 border-2 border-gray-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                                                  placeholder="Alternatif isim">
                                           <p class="text-xs text-gray-500 mt-1">Yedek isim tercihiniz</p>
                                       </div>
                                   </div>
                               </div>
                               
                               <div class="mt-8 flex justify-between">
                                   <button type="button" onclick="prevStep()" 
                                           class="flex items-center text-gray-600 px-6 py-3 rounded-xl font-semibold hover:text-gray-900 hover:bg-gray-100">
                                       <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"></path>
                                       </svg>
                                       Geri
                                   </button>
                                   <button type="button" onclick="nextStep()" 
                                           class="bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white px-8 py-3 rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition flex items-center">
                                       Devam Et
                                       <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                       </svg>
                                   </button>
                               </div>
                           </div>
                       </div>

                       <!-- Step 4: Temel Hizmetler -->
                       <div class="step-content" data-step="4">
                           <div class="bg-white rounded-2xl shadow-lg p-8">
                               <div class="mb-8">
                                   <h2 class="text-3xl font-bold text-gray-900 mb-2">
                                       <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#56c0c1] to-[#1278b7]">Temel</span> Hizmetler
                                   </h2>
                                   <p class="text-gray-600">Şirketiniz için gerekli temel hizmetleri seçin. Zorunlu paketler otomatik olarak eklenmiştir.</p>
                               </div>
                               
                               <!-- Zorunlu Paketler -->
                               <div class="mb-8">
                                   <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                                       <span class="bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded mr-2">ZORUNLU</span>
                                       Şirket Kurulum Paketleri
                                   </h3>
                                   
                                   <div class="space-y-4">
                                       <?php foreach ($required_packages as $package): 
                                           $features = json_decode($package['features'], true) ?? [];
                                       ?>
                                       <div class="package-card required-package selected rounded-xl p-6 border-2 border-[#1278b7] bg-gradient-to-r from-blue-50 to-cyan-50" data-package-id="<?= $package['id'] ?>">
                                           <div class="flex justify-between items-start mb-4">
                                               <div class="flex-1">
                                                   <h3 class="text-lg font-bold text-gray-900 flex items-center">
                                                       <?= $package['name'] ?>
                                                       <span class="ml-2 inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                           Zorunlu
                                                       </span>
                                                   </h3>
                                                   <p class="text-gray-600 mt-2"><?= $package['description'] ?></p>
                                               </div>
                                               <div class="text-right ml-4">
                                                   <div class="text-2xl font-bold text-gray-900">
                                                       $<?= number_format($package['price'], 2) ?>
                                                       <span class="text-sm font-normal text-gray-500">/Yıl</span>
                                                   </div>
                                                   <?php if (strpos($package['name'], 'Şirket Kuruluş') !== false): ?>
                                                   <div class="mt-1">
                                                       <span class="line-through text-gray-400">$498</span>
                                                       <span class="text-green-600 font-medium">%22 indirimli</span>
                                                   </div>
                                                   <?php endif; ?>
                                               </div>
                                           </div>
                                           
                                           <?php if (!empty($features)): ?>
                                           <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                                               <?php foreach ($features as $feature): ?>
                                               <div class="flex items-start">
                                                   <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                   </svg>
                                                   <span class="text-sm text-gray-600"><?= $feature ?></span>
                                               </div>
                                               <?php endforeach; ?>
                                           </div>
                                           <?php endif; ?>
                                           
                                           <?php if (strpos($package['name'], 'BOI') !== false): ?>
                                           <div class="mt-4 p-3 bg-blue-100 rounded-lg">
                                               <p class="text-sm text-blue-800">
                                                   <svg class="w-4 h-4 inline mr-1" fill="currentColor" viewBox="0 0 20 20">
                                                       <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                                   </svg>
                                                   ABD'deki şirketler için zorunlu beyan. Yıllık olarak yenilenmesi gerekir.
                                               </p>
                                           </div>
                                           <?php endif; ?>
                                           
                                           <input type="checkbox" name="packages[]" value="<?= $package['id'] ?>" 
                                                  data-price="<?= $package['price'] ?>" checked disabled class="hidden">
                                       </div>
                                       <?php endforeach; ?>
                                   </div>
                               </div>
                               
                               <!-- Vergi ve ID Hizmetleri -->
                               <div class="mb-8">
                                   <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                                       <span class="bg-green-100 text-green-800 text-xs font-medium px-2.5 py-0.5 rounded mr-2">TEMEL</span>
                                       Vergi ve Kimlik Numarası Hizmetleri
                                   </h3>
                                   
                                   <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                       <?php foreach ($basic_packages as $package): 
                                           $features = json_decode($package['features'], true) ?? [];
                                           $is_ein = strpos($package['name'], 'EIN') !== false;
                                           $is_itin = strpos($package['name'], 'ITIN') !== false;
                                           $is_tax = strpos($package['name'], 'Vergi') !== false;
                                       ?>
                                       <div class="package-card rounded-xl p-4 border-2 hover:shadow-lg cursor-pointer transition relative" 
                                            onclick="togglePackage(<?= $package['id'] ?>)" 
                                            data-package-id="<?= $package['id'] ?>">
                                           <div class="absolute bottom-3 right-3">
                                               <span class="inline-flex items-center justify-center w-6 h-6 rounded-full border-2 border-gray-300 bg-white select-circle">
                                                   <svg class="w-4 h-4 text-white hidden select-check" fill="currentColor" viewBox="0 0 20 20">
                                                       <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                                   </svg>
                                               </span>
                                           </div>
                                           <div class="flex justify-between items-start mb-3">
                                               <div class="flex-1">
                                                   <h4 class="font-bold text-gray-900 text-base">
                                                       <?= $package['name'] ?>
                                                   </h4>
                                                   <?php if ($is_ein): ?>
                                                   <p class="text-xs text-green-600 mt-1">Şirket için zorunlu</p>
                                                   <?php elseif ($is_itin): ?>
                                                   <p class="text-xs text-blue-600 mt-1">Kişisel işlemler için gerekli</p>
                                                   <?php elseif ($is_tax): ?>
                                                   <p class="text-xs text-purple-600 mt-1">Profesyonel vergi yönetimi</p>
                                                   <?php endif; ?>
                                               </div>
                                               <div class="text-right ml-3">
                                                   <div class="text-lg font-bold text-gray-900">
                                                       $<?= number_format($package['price'], 0) ?>
                                                   </div>
                                               </div>
                                           </div>
                                           
                                           <p class="text-sm text-gray-600 mb-3"><?= $package['description'] ?></p>
                                           
                                           <?php if (!empty($features)): ?>
                                           <div class="space-y-2 mb-3">
                                               <?php foreach (array_slice($features, 0, 3) as $feature): ?>
                                               <div class="flex items-start text-xs text-gray-600">
                                                   <svg class="w-4 h-4 text-green-500 mr-1 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                   </svg>
                                                   <?= $feature ?>
                                               </div>
                                               <?php endforeach; ?>
                                           </div>
                                           <?php endif; ?>
                                           
                                           <!-- Özel badge'ler -->
                                           <?php if ($is_ein || $is_itin): ?>
                                           <div class="flex flex-wrap gap-1 mb-3">
                                               <?php if ($is_ein): ?>
                                               <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">
                                                   Çok Önemli
                                               </span>
                                               <?php endif; ?>
                                               <?php if ($is_itin): ?>
                                               <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-orange-100 text-orange-800">
                                                   Önerilen
                                               </span>
                                               <?php endif; ?>
                                           </div>
                                           <?php endif; ?>
                                           
                                           <!-- Platform logoları -->
                                           <?php if ($is_itin): ?>
                                           <div class="pt-3 border-t flex items-center justify-center space-x-2">
                                               <img src="assets/images/amazon-logo.png" alt="Amazon" class="h-4 opacity-75">
                                               <img src="assets/images/stripe-logo.png" alt="Stripe" class="h-4 opacity-75">
                                               <img src="assets/images/paypal-logo.png" alt="PayPal" class="h-4 opacity-75">
                                           </div>
                                           <?php endif; ?>
                                           
                                           <input type="checkbox" name="packages[]" value="<?= $package['id'] ?>" 
                                                  data-price="<?= $package['price'] ?>" class="hidden">
                                       </div>
                                       <?php endforeach; ?>
                                   </div>
                               </div>
                               
                               <!-- Bilgi Notu -->
                               <div class="p-4 bg-yellow-50 border border-yellow-200 rounded-xl">
                                   <div class="flex items-start">
                                       <svg class="w-5 h-5 text-yellow-400 mr-2 mt-0.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                           <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                                       </svg>
                                       <div>
                                           <p class="text-sm text-yellow-700 font-medium">Önemli Bilgi</p>
                                           <p class="text-sm text-yellow-600 mt-1">
                                               EIN (Employer Identification Number) şirketinizin vergi kimlik numarasıdır ve banka hesabı açmak için zorunludur. 
                                               ITIN (Individual Taxpayer Identification Number) ise kişisel vergi işlemleriniz ve e-ticaret platformlarında satış yapabilmek için gereklidir.
                                           </p>
                                       </div>
                                   </div>
                               </div>
                               
                               <div class="mt-8 flex justify-between">
                                   <button type="button" onclick="prevStep()" 
                                           class="flex items-center text-gray-600 px-6 py-3 rounded-xl font-semibold hover:text-gray-900 hover:bg-gray-100">
                                       <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"></path>
                                       </svg>
                                       Geri
                                   </button>
                                   <button type="button" onclick="nextStep()" 
                                           class="bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white px-8 py-3 rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition flex items-center">
                                       Devam Et
                                       <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                       </svg>
                                   </button>
                               </div>
                           </div>
                       </div>

                       <!-- Step 5: Ek Hizmetler -->
                       <div class="step-content" data-step="5">
                           <div class="bg-white rounded-2xl shadow-lg p-8">
                               <div class="mb-8">
                                   <h2 class="text-3xl font-bold text-gray-900 mb-2">
                                       <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#56c0c1] to-[#1278b7]">Ek</span> Hizmetler
                                   </h2>
                                   <p class="text-gray-600">İşletmenizi güçlendirecek ek hizmetlerimizden yararlanabilirsiniz. İhtiyacınıza göre seçim yapın.</p>
                               </div>
                               
                               <!-- Kategorilere göre gruplandırılmış ek hizmetler -->
                               <div class="space-y-8">
                                   <!-- Bankacılık Hizmetleri -->
                                   <div>
                                       <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                                           <span class="bg-purple-100 text-purple-800 text-xs font-medium px-2.5 py-0.5 rounded mr-2">BANKACILIK</span>
                                           Banka ve Ödeme Sistemleri
                                       </h3>
                                       
                                       <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                           <?php foreach ($additional_packages as $package): 
                                               if (strpos($package['name'], 'Bank') !== false || 
                                                   strpos($package['name'], 'Stripe') !== false || 
                                                   strpos($package['name'], 'PayPal') !== false ||
                                                   strpos($package['name'], 'Wise') !== false ||
                                                   strpos($package['name'], 'Mercury') !== false ||
                                                   strpos($package['name'], 'Payoneer') !== false):
                                                   
                                               $features = json_decode($package['features'], true) ?? [];
                                           ?>
                                           <div class="package-card rounded-xl p-4 border-2 hover:shadow-lg cursor-pointer transition group relative" 
                                                onclick="togglePackage(<?= $package['id'] ?>)" 
                                                data-package-id="<?= $package['id'] ?>">
                                               <div class="absolute bottom-3 right-3">
                                                   <span class="inline-flex items-center justify-center w-6 h-6 rounded-full border-2 border-gray-300 bg-white select-circle">
                                                       <svg class="w-4 h-4 text-white hidden select-check" fill="currentColor" viewBox="0 0 20 20">
                                                           <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                                       </svg>
                                                   </span>
                                               </div>
                                               
                                               <?php if ($package['logo']): ?>
                                               <div class="h-12 mb-3 flex items-center">
                                                   <img src="<?= $package['logo'] ?>" alt="<?= $package['name'] ?>" class="h-8 object-contain">
                                               </div>
                                               <?php endif; ?>
                                               
                                               <div class="flex justify-between items-start mb-3">
                                                   <div class="flex-1">
                                                       <h4 class="font-bold text-gray-900 text-base group-hover:text-blue-600 transition">
                                                           <?= $package['name'] ?>
                                                       </h4>
                                                   </div>
                                                   <div class="text-right ml-3">
                                                       <div class="text-lg font-bold text-gray-900">
                                                           $<?= number_format($package['price'], 0) ?>
                                                       </div>
                                                   </div>
                                               </div>
                                               
                                               <p class="text-sm text-gray-600 mb-3 line-clamp-2"><?= $package['description'] ?></p>
                                               
                                               <?php if (!empty($features)): ?>
                                               <div class="space-y-1 mb-3">
                                                   <?php foreach (array_slice($features, 0, 2) as $feature): ?>
                                                   <div class="flex items-start text-xs text-gray-600">
                                                       <svg class="w-3 h-3 text-green-500 mr-1 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                       </svg>
                                                       <?= $feature ?>
                                                   </div>
                                                   <?php endforeach; ?>
                                               </div>
                                               <?php endif; ?>
                                               
                                               <input type="checkbox" name="packages[]" value="<?= $package['id'] ?>" 
                                                      data-price="<?= $package['price'] ?>" class="hidden">
                                           </div>
                                           <?php 
                                               endif;
                                           endforeach; 
                                           ?>
                                       </div>
                                   </div>
                                   
                                   <!-- Diğer Hizmetler -->
                                   <div>
                                       <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center">
                                           <span class="bg-orange-100 text-orange-800 text-xs font-medium px-2.5 py-0.5 rounded mr-2">DİĞER</span>
                                           Ek Hizmetler ve Danışmanlık
                                       </h3>
                                       
                                       <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                                           <?php foreach ($additional_packages as $package): 
                                               if (strpos($package['name'], 'Bank') === false && 
                                                   strpos($package['name'], 'Stripe') === false && 
                                                   strpos($package['name'], 'PayPal') === false &&
                                                   strpos($package['name'], 'Wise') === false &&
                                                   strpos($package['name'], 'Mercury') === false &&
                                                   strpos($package['name'], 'Payoneer') === false):
                                                   
                                               $features = json_decode($package['features'], true) ?? [];
                                           ?>
                                           <div class="package-card rounded-xl p-4 border-2 hover:shadow-lg cursor-pointer transition relative" 
                                                onclick="togglePackage(<?= $package['id'] ?>)" 
                                                data-package-id="<?= $package['id'] ?>">
                                               <div class="absolute bottom-3 right-3">
                                                   <span class="inline-flex items-center justify-center w-6 h-6 rounded-full border-2 border-gray-300 bg-white select-circle">
                                                       <svg class="w-4 h-4 text-white hidden select-check" fill="currentColor" viewBox="0 0 20 20">
                                                           <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                                                       </svg>
                                                   </span>
                                               </div>
                                               
                                               <div class="flex justify-between items-start mb-3">
                                                   <div class="flex-1">
                                                       <h4 class="font-bold text-gray-900 text-base">
                                                           <?= $package['name'] ?>
                                                       </h4>
                                                   </div>
                                                   <div class="text-right ml-3">
                                                       <div class="text-lg font-bold text-gray-900">
                                                           $<?= number_format($package['price'], 2) ?>
                                                       </div>
                                                   </div>
                                               </div>
                                               
                                               <p class="text-sm text-gray-600 mb-3"><?= $package['description'] ?></p>
                                               
                                               <?php if (!empty($features)): ?>
                                               <div class="space-y-1 mb-3">
                                                   <?php foreach (array_slice($features, 0, 2) as $feature): ?>
                                                   <div class="flex items-start text-xs text-gray-600">
                                                       <svg class="w-3 h-3 text-green-500 mr-1 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                       </svg>
                                                       <?= $feature ?>
                                                   </div>
                                                   <?php endforeach; ?>
                                               </div>
                                               <?php endif; ?>
                                               
                                               <input type="checkbox" name="packages[]" value="<?= $package['id'] ?>" 
                                                      data-price="<?= $package['price'] ?>" class="hidden">
                                           </div>
                                           <?php 
                                               endif;
                                           endforeach; 
                                           ?>
                                       </div>
                                   </div>
                               </div>
                               
                               <div class="mt-8 flex justify-between">
                                   <button type="button" onclick="prevStep()" 
                                           class="flex items-center text-gray-600 px-6 py-3 rounded-xl font-semibold hover:text-gray-900 hover:bg-gray-100">
                                       <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"></path>
                                       </svg>
                                       Geri
                                   </button>
                                   <button type="button" onclick="nextStep()" 
                                           class="bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white px-8 py-3 rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition flex items-center">
                                       Devam Et
                                       <svg class="w-5 h-5 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"></path>
                                       </svg>
                                   </button>
                               </div>
                           </div>
                       </div>

                       <!-- Step 6: Özet & Ödeme -->
                       <div class="step-content" data-step="6">
                           <div class="bg-white rounded-2xl shadow-lg p-8">
                               <div class="mb-8">
                               <h2 class="text-3xl font-bold text-gray-900 mb-2">
                                       <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#56c0c1] to-[#1278b7]">Sipariş</span> Özeti
                                   </h2>
                                   <p class="text-gray-600">Lütfen seçimlerinizi kontrol edin ve ödeme işlemini tamamlayın.</p>
                               </div>
                               
                               <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                                   <!-- Sol Taraf - Özet Bilgiler -->
                                   <div class="lg:col-span-2 space-y-6">
                                       <!-- Şirket Bilgileri -->
                                       <div class="bg-gray-50 rounded-xl p-6">
                                           <h3 class="font-semibold text-gray-900 mb-4 flex items-center">
                                               <svg class="w-5 h-5 text-blue-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                                               </svg>
                                               Şirket Bilgileri
                                           </h3>
                                           <div class="grid grid-cols-2 gap-4 text-sm">
                                               <div>
                                                   <span class="text-gray-600">Şirket Tipi:</span>
                                                   <p class="font-semibold text-gray-900" id="summaryCompanyType">-</p>
                                               </div>
                                               <div>
                                                   <span class="text-gray-600">Eyalet:</span>
                                                   <p class="font-semibold text-gray-900" id="summaryState">-</p>
                                               </div>
                                               <div>
                                                   <span class="text-gray-600">Ortak Sayısı:</span>
                                                   <p class="font-semibold text-gray-900" id="summaryPartners">-</p>
                                               </div>
                                               <div>
                                                   <span class="text-gray-600">Şirket İsmi:</span>
                                                   <p class="font-semibold text-gray-900" id="summaryCompanyName">-</p>
                                               </div>
                                           </div>
                                       </div>
                                       
                                       <!-- Seçilen Hizmetler -->
                                       <div class="bg-gray-50 rounded-xl p-6">
                                           <h3 class="font-semibold text-gray-900 mb-4 flex items-center">
                                               <svg class="w-5 h-5 text-green-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                                               </svg>
                                               Seçilen Hizmetler
                                           </h3>
                                           <div id="summaryPackages" class="space-y-3">
                                               <!-- JavaScript ile doldurulacak -->
                                           </div>
                                       </div>
                                       
                                       <!-- Kişisel Bilgiler -->
                                       <div class="bg-gray-50 rounded-xl p-6">
                                           <h3 class="font-semibold text-gray-900 mb-4 flex items-center">
                                               <svg class="w-5 h-5 text-purple-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                                               </svg>
                                               Kişisel Bilgiler
                                           </h3>
                                           <div class="grid grid-cols-2 gap-4 text-sm">
                                               <div>
                                                   <span class="text-gray-600">Ad Soyad:</span>
                                                   <p class="font-semibold text-gray-900" id="summaryFullName">-</p>
                                               </div>
                                               <div>
                                                   <span class="text-gray-600">Telefon:</span>
                                                   <p class="font-semibold text-gray-900" id="summaryPhone">-</p>
                                               </div>
                                           </div>
                                       </div>
                                   </div>
                                   
                                   <!-- Sağ Taraf - Fiyat Özeti -->
                                   <div class="lg:col-span-1">
                                       <div class="bg-gradient-to-br from-gray-50 to-gray-100 rounded-xl p-6 sticky top-4">
                                           <h3 class="font-semibold text-gray-900 mb-4">Ödeme Özeti</h3>
                                           
                                           <!-- Fiyat Detayları -->
                                           <div class="space-y-3 mb-6">
                                               <div class="flex justify-between text-sm">
                                                   <span class="text-gray-600">Hizmet Bedeli:</span>
                                                   <span class="font-medium text-gray-900" id="subtotal">$0.00</span>
                                               </div>
                                               <div class="flex justify-between text-sm">
                                                   <span class="text-gray-600">Eyalet Harcı:</span>
                                                   <span class="font-medium text-gray-900" id="stateFee">$0.00</span>
                                               </div>
                                               <div class="flex justify-between text-sm text-green-600" id="discountRow" style="display: none;">
                                                   <span>İndirim:</span>
                                                   <span class="font-medium" id="discountAmount">-$0.00</span>
                                               </div>
                                               <div class="border-t border-gray-200 pt-3">
                                                   <div class="flex justify-between">
                                                       <span class="text-lg font-semibold text-gray-900">Toplam:</span>
                                                       <span class="text-2xl font-bold text-gray-900" id="total">$0.00</span>
                                                   </div>
                                               </div>
                                           </div>
                                           
                                           <!-- İndirim Kodu -->
                                           <div class="mb-6">
                                               <label class="block text-sm font-medium text-gray-700 mb-2">İndirim Kodu</label>
                                               <div class="flex gap-2">
                                                   <input type="text" name="discount_code" id="discountCode"
                                                          class="flex-1 px-3 py-2 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-sm"
                                                          placeholder="Kod giriniz">
                                                   <button type="button" onclick="applyDiscount()"
                                                           class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 font-medium text-sm">
                                                       Uygula
                                                   </button>
                                               </div>
                                           </div>
                                           
                                           <!-- Ödeme Butonu -->
                                           <button type="submit"
                                                   class="w-full bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white py-4 rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition text-lg">
                                               Ödemeye Geç
                                           </button>
                                           
                                           <!-- Güvenlik Bilgisi -->
                                           <div class="mt-4 text-center">
                                               <p class="text-xs text-gray-500 flex items-center justify-center">
                                                   <svg class="w-4 h-4 mr-1 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                       <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                                                   </svg>
                                                   256-bit SSL ile güvenli ödeme
                                               </p>
                                           </div>
                                       </div>
                                   </div>
                               </div>
                               
                               <div class="mt-8 flex justify-between">
                                   <button type="button" onclick="prevStep()" 
                                           class="flex items-center text-gray-600 px-6 py-3 rounded-xl font-semibold hover:text-gray-900 hover:bg-gray-100">
                                       <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                           <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 17l-5-5m0 0l5-5m-5 5h12"></path>
                                       </svg>
                                       Geri
                                   </button>
                               </div>
                           </div>
                       </div>
                   </form>
               </div>
           </div>
       </main>
   </div>

   <!-- Partner Bilgileri Modal -->
   <div id="partnerModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
       <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
           <div class="fixed inset-0 transition-opacity bg-gray-900 bg-opacity-75" onclick="closePartnerModal()"></div>
           
           <div class="inline-block overflow-hidden text-left align-bottom transition-all transform bg-white rounded-2xl shadow-xl sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full">
               <div class="bg-white">
                   <div class="bg-gradient-to-r from-[#56c0c1] to-[#1278b7] px-6 py-4">
                       <div class="flex items-center justify-between">
                           <h3 class="text-xl font-bold text-white">Ortak Bilgileri</h3>
                           <button type="button" onclick="closePartnerModal()" class="text-white hover:text-gray-200">
                               <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                               </svg>
                           </button>
                       </div>
                   </div>

                   <div class="px-6 py-4">
                       <div id="partnerFormsContainer" class="space-y-6">
                           <!-- Partner formları JavaScript ile doldurulacak -->
                       </div>
                   </div>

                   <div class="px-6 py-4 bg-gray-50">
                       <div class="flex justify-end">
                           <button type="button" onclick="savePartners()" 
                                   class="px-6 py-3 bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white rounded-lg hover:shadow-lg font-medium">
                               Kaydet ve Devam Et
                           </button>
                       </div>
                   </div>
               </div>
           </div>
       </div>
   </div>

   <!-- Şirket Karşılaştırma Modal -->
   <div id="comparisonModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
       <!-- Modal içeriği aynı kalacak -->
   </div>

   <!-- Ödeme Modal -->
   <?php include 'includes/payment-modal.php'; ?>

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
   <script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js"></script>
   <script>
   // Global değişkenler
   let currentStep = 1;
   let formData = {};
   let selectedPackages = [];
   let partnersData = [];
   let phoneInput;

   // Sayfa yüklendiğinde
   document.addEventListener('DOMContentLoaded', function() {
       // Telefon input'unu başlat
       const phoneElement = document.querySelector("#phone");
       phoneInput = window.intlTelInput(phoneElement, {
           preferredCountries: ["tr", "us", "gb"],
           separateDialCode: true,
           utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js"
       });
       
       // Zorunlu paketleri seç
       document.querySelectorAll('.required-package input[type="checkbox"]').forEach(checkbox => {
           checkbox.checked = true;
           selectedPackages.push({
               id: checkbox.value,
               price: parseFloat(checkbox.dataset.price)
           });
       });
       
       updateSummary();
   });

   // Adım değiştirme
   function nextStep() {
       if (validateStep(currentStep)) {
           saveStepData(currentStep);
           currentStep++;
           showStep(currentStep);
           updateProgressBar(currentStep);
           
           // Son adıma gelindiyse özeti güncelle
           if (currentStep === 6) {
               updateSummary();
           }
       }
   }

   function prevStep() {
       currentStep--;
       showStep(currentStep);
       updateProgressBar(currentStep);
   }

   function showStep(step) {
       document.querySelectorAll('.step-content').forEach(content => {
           content.classList.remove('active');
       });
       document.querySelector(`.step-content[data-step="${step}"]`).classList.add('active');
   }

   function updateProgressBar(step) {
       // Adım göstergeleri
       document.querySelectorAll('.step-indicator').forEach((indicator, index) => {
           const stepNum = index + 1;
           const circle = indicator.querySelector('div');
           const text = indicator.querySelector('span');
           
           if (stepNum <= step) {
               circle.classList.add('bg-gradient-to-r', 'from-[#56c0c1]', 'to-[#1278b7]', 'text-white');
               circle.classList.remove('bg-gray-200', 'text-gray-500');
               text.classList.add('text-gray-900');
               text.classList.remove('text-gray-500');
           } else {
               circle.classList.remove('bg-gradient-to-r', 'from-[#56c0c1]', 'to-[#1278b7]', 'text-white');
               circle.classList.add('bg-gray-200', 'text-gray-500');
               text.classList.remove('text-gray-900');
               text.classList.add('text-gray-500');
           }
       });
       
       // Çizgiler
       document.querySelectorAll('.step-line').forEach((line, index) => {
           const stepNum = index + 1;
           if (stepNum < step) {
               line.classList.add('bg-gradient-to-r', 'from-[#56c0c1]', 'to-[#1278b7]');
               line.classList.remove('bg-gray-200');
           } else {
               line.classList.remove('bg-gradient-to-r', 'from-[#56c0c1]', 'to-[#1278b7]');
               line.classList.add('bg-gray-200');
           }
       });
   }

   // Adım doğrulama
   function validateStep(step) {
       let valid = true;
       
       switch(step) {
           case 1:
               // Kişisel bilgiler
               const inputs = document.querySelectorAll('.step-content[data-step="1"] input[required]');
               inputs.forEach(input => {
                   if (!input.value.trim()) {
                       input.classList.add('border-red-500');
                       valid = false;
                   } else {
                       input.classList.remove('border-red-500');
                   }
               });
               
               if (!phoneInput.isValidNumber()) {
                   document.querySelector('#phone').classList.add('border-red-500');
                   valid = false;
                   showToast('Hata', 'Geçerli bir telefon numarası giriniz', 'error');
               }
               break;
               
           case 2:
               // Şirket tipi
               if (!document.querySelector('input[name="company_type"]:checked')) {
                   showToast('Hata', 'Lütfen bir şirket tipi seçiniz', 'error');
                   valid = false;
               }
               break;
               
           case 3:
               // Eyalet ve şirket ismi
               if (!formData.selectedState) {
                   showToast('Hata', 'Lütfen bir eyalet seçiniz', 'error');
                   valid = false;
               }
               
               const companyName = document.querySelector('input[name="company_name_1"]').value;
               if (!companyName.trim()) {
                   showToast('Hata', 'Lütfen şirket ismini giriniz', 'error');
                   valid = false;
               }
               
               // Ortaklar kontrolü
               const partnersCount = parseInt(document.getElementById('partnersCount').value);
               if (partnersCount > 1 && partnersData.length !== partnersCount - 1) {
                   showPartnerModal();
                   return false;
               }
               break;
               
           case 4:
           case 5:
               // Paket seçimleri - zorunlu paketler zaten seçili
               break;
       }
       
       if (!valid) {
           showToast('Hata', 'Lütfen tüm zorunlu alanları doldurun', 'error');
       }
       
       return valid;
   }

   // Adım verilerini kaydet
   function saveStepData(step) {
       switch(step) {
           case 1:
               formData.personalInfo = {
                   firstName: document.querySelector('input[name="first_name"]').value,
                   lastName: document.querySelector('input[name="last_name"]').value,
                   phone: phoneInput.getNumber(),
                   birthDate: document.querySelector('input[name="birth_date"]').value
               };
               break;
               
           case 2:
               formData.companyType = document.querySelector('input[name="company_type"]:checked').value;
               break;
               
           case 3:
               formData.partnersCount = document.getElementById('partnersCount').value;
               formData.partnersData = partnersData;
               formData.companyNames = {
                   primary: document.querySelector('input[name="company_name_1"]').value,
                   secondary: document.querySelector('input[name="company_name_2"]').value,
                   tertiary: document.querySelector('input[name="company_name_3"]').value
               };
               break;
               
           case 4:
           case 5:
               formData.selectedPackages = selectedPackages;
               break;
       }
   }

   // Şirket tipi seçimi
   function selectCompanyType(type) {
       // Tüm kartların seçimini kaldır
       document.querySelectorAll('.company-type-card').forEach(card => {
           card.classList.remove('selected');
           const checkDiv = card.querySelector('[data-check]');
           if (checkDiv) {
               checkDiv.style.opacity = '0';
           }
           const radio = card.querySelector('input[type="radio"]');
           radio.checked = false;
       });
       
       // Seçilen kartı işaretle
       const selectedCard = document.querySelector(`.company-type-card[data-type="${type}"]`);
       selectedCard.classList.add('selected');
       const checkDiv = selectedCard.querySelector('[data-check]');
       if (checkDiv) {
           checkDiv.style.opacity = '1';
       }
       const radio = selectedCard.querySelector('input[type="radio"]');
       radio.checked = true;
   }

   // Eyalet seçimi
   function selectState(stateCode) {
       if (!stateCode) return;
       
       // Tüm kartların seçimini kaldır
       document.querySelectorAll('.state-card').forEach(card => {
           card.classList.remove('border-[#1278b7]', 'bg-blue-50');
       });
       
       // Seçilen eyaleti işaretle
       if (stateCode === 'WY' || stateCode === 'DE') {
           const card = document.querySelector(`.state-card[data-state="${stateCode}"]`);
           if (card) {
               card.classList.add('border-[#1278b7]', 'bg-blue-50');
           }
       } else {
           // Diğer eyaletler için bilgiyi göster
           const select = document.getElementById('otherState');
           const option = select.querySelector(`option[value="${stateCode}"]`);
           if (option) {
               document.getElementById('otherStateInfo').classList.remove('hidden');
               document.getElementById('otherStateSetupFee').textContent = `$${option.dataset.setupFee}`;
               document.getElementById('otherStateAnnualFee').textContent = `$${option.dataset.annualFee}`;
           }
       }
       
       formData.selectedState = stateCode;
   }

   // Paket seçimi
  function togglePackage(packageId) {
      const card = document.querySelector(`.package-card[data-package-id="${packageId}"]`);
      const checkbox = card.querySelector('input[type="checkbox"]');
      const checkIcon = card.querySelector('.select-check');
      const circle = card.querySelector('.select-circle');
       
       if (checkbox.checked) {
           // Seçimi kaldır
           checkbox.checked = false;
           card.classList.remove('selected');
          if (checkIcon) checkIcon.classList.add('hidden');
          if (circle) {
              circle.classList.remove('bg-gradient-to-r', 'from-[#56c0c1]', 'to-[#1278b7]', 'border-[#1278b7]');
              circle.classList.add('border-gray-300', 'bg-white');
          }
           
           // Listeden çıkar
           selectedPackages = selectedPackages.filter(p => p.id !== packageId);
       } else {
           // Seç
           checkbox.checked = true;
           card.classList.add('selected');
          if (checkIcon) checkIcon.classList.remove('hidden');
          if (circle) {
              circle.classList.add('bg-gradient-to-r', 'from-[#56c0c1]', 'to-[#1278b7]', 'border-[#1278b7]');
              circle.classList.remove('border-gray-300', 'bg-white');
          }
           
           // Listeye ekle
           selectedPackages.push({
               id: packageId,
               price: parseFloat(checkbox.dataset.price)
           });
       }
       
       updateSummary();
   }

   // Ortak bilgileri modalı
   function updatePartnersForm() {
       const count = parseInt(document.getElementById('partnersCount').value);
       if (count > 1) {
           // Modal göster
           showPartnerModal();
       } else {
           partnersData = [];
       }
   }

   function showPartnerModal() {
       const count = parseInt(document.getElementById('partnersCount').value) - 1; // Ana kişi hariç
       const container = document.getElementById('partnerFormsContainer');
       container.innerHTML = '';
       
       for (let i = 0; i < count; i++) {
           container.innerHTML += `
               <div class="p-6 bg-gray-50 rounded-xl">
                   <h4 class="font-semibold text-gray-900 mb-4">${i + 2}. Ortak Bilgileri</h4>
                   <div class="grid grid-cols-2 gap-4">
                       <div>
                           <label class="block text-sm font-medium text-gray-700 mb-2">Ad</label>
                           <input type="text" id="partner_first_name_${i}" required
                                  class="w-full px-4 py-2 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                       </div>
                       <div>
                           <label class="block text-sm font-medium text-gray-700 mb-2">Soyad</label>
                           <input type="text" id="partner_last_name_${i}" required
                                  class="w-full px-4 py-2 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                       </div>
                       <div>
                           <label class="block text-sm font-medium text-gray-700 mb-2">Telefon</label>
                           <input type="tel" id="partner_phone_${i}" required
                                  class="w-full px-4 py-2 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                       </div>
                       <div>
                           <label class="block text-sm font-medium text-gray-700 mb-2">Doğum Tarihi</label>
                           <input type="date" id="partner_birth_date_${i}" required
                                  class="w-full px-4 py-2 border-2 border-gray-200 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                       </div>
                   </div>
               </div>
           `;
       }
       
       document.getElementById('partnerModal').classList.remove('hidden');
       
       // Partner telefon inputlarını başlat
       setTimeout(() => {
           for (let i = 0; i < count; i++) {
               const phoneElement = document.querySelector(`#partner_phone_${i}`);
               window.intlTelInput(phoneElement, {
                   preferredCountries: ["tr", "us", "gb"],
                   separateDialCode: true,
                   utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js"
               });
           }
       }, 100);
   }

   function closePartnerModal() {
       document.getElementById('partnerModal').classList.add('hidden');
   }

   function savePartners() {
       const count = parseInt(document.getElementById('partnersCount').value) - 1;
       partnersData = [];
       let valid = true;
       
       for (let i = 0; i < count; i++) {
           const firstName = document.getElementById(`partner_first_name_${i}`).value;
           const lastName = document.getElementById(`partner_last_name_${i}`).value;
           const phone = document.getElementById(`partner_phone_${i}`).value;
           const birthDate = document.getElementById(`partner_birth_date_${i}`).value;
           
           if (!firstName || !lastName || !phone || !birthDate) {
               valid = false;
               showToast('Hata', 'Lütfen tüm ortak bilgilerini doldurun', 'error');
               break;
           }
           
           partnersData.push({
               firstName,
               lastName,
               phone,
               birthDate
           });
       }
       
       if (valid) {
           closePartnerModal();
       }
   }

   // Şirket karşılaştırma modalı
   function showCompanyComparison() {
       document.getElementById('comparisonModal').classList.remove('hidden');
   }

   function closeComparisonModal() {
       document.getElementById('comparisonModal').classList.add('hidden');
   }

   // Şirket ismi kontrolü
   function checkCompanyName(state) {
       // Gerçek bir API çağrısı yapılacak
       showToast('Bilgi', `${state} eyaletinde şirket ismi kontrolü yapılıyor...`, 'info');
       
       // Simüle edilmiş API çağrısı
       setTimeout(() => {
           showToast('Başarılı', 'Şirket ismi uygun görünüyor', 'success');
       }, 1500);
   }

   // Özet güncelleme
   function updateSummary() {
       // Şirket bilgileri
       document.getElementById('summaryCompanyType').textContent = formData.companyType || '-';
       
       // Eyalet adını göster
       let stateName = '-';
       if (formData.selectedState) {
           if (formData.selectedState === 'WY') {
               stateName = 'Wyoming';
           } else if (formData.selectedState === 'DE') {
               stateName = 'Delaware';
           } else {
               const select = document.getElementById('otherState');
               const option = select.querySelector(`option[value="${formData.selectedState}"]`);
               if (option) {
                   stateName = option.textContent;
               }
           }
       }
       document.getElementById('summaryState').textContent = stateName;
       
       document.getElementById('summaryPartners').textContent = formData.partnersCount || '1';
       document.getElementById('summaryCompanyName').textContent = formData.companyNames?.primary || '-';
       
       // Kişisel bilgiler
       if (formData.personalInfo) {
           const fullName = `${formData.personalInfo.firstName} ${formData.personalInfo.lastName}`;
           document.getElementById('summaryFullName').textContent = fullName;
           document.getElementById('summaryPhone').textContent = formData.personalInfo.phone;
       }
       
       // Paketler
       const packagesContainer = document.getElementById('summaryPackages');
       packagesContainer.innerHTML = '';
       
       let subtotal = 0;
       
       selectedPackages.forEach(pkg => {
           const packageElement = document.querySelector(`.package-card[data-package-id="${pkg.id}"]`);
           if (packageElement) {
               const packageName = packageElement.querySelector('h3, h4').textContent.trim();
               const isRequired = packageElement.classList.contains('required-package');
               
               packagesContainer.innerHTML += `
                   <div class="flex justify-between items-center p-3 bg-white rounded-lg border border-gray-200">
                       <div class="flex items-center">
                           <svg class="w-5 h-5 text-green-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                               <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                           </svg>
                           <div>
                               <p class="font-medium text-gray-900">${packageName}</p>
                               ${isRequired ? '<span class="text-xs text-blue-600">Zorunlu</span>' : ''}
                           </div>
                       </div>
                       <span class="font-bold text-gray-900">$${pkg.price.toFixed(2)}</span>
                   </div>
               `;
               
               subtotal += pkg.price;
           }
       });
       
       // Eyalet ücreti ekle
       let stateFee = 0;
       if (formData.selectedState) {
           if (formData.selectedState === 'WY') {
               stateFee = 100.00;
           } else if (formData.selectedState === 'DE') {
               stateFee = 150.00;
           } else {
               const select = document.getElementById('otherState');
               const option = select.querySelector(`option[value="${formData.selectedState}"]`);
               if (option) {
                   stateFee = parseFloat(option.dataset.setupFee);
               }
           }
           
           document.getElementById('stateFee').textContent = `$${stateFee.toFixed(2)}`;
       }
       
       document.getElementById('subtotal').textContent = `$${subtotal.toFixed(2)}`;
       const total = subtotal + stateFee;
       document.getElementById('total').textContent = `$${total.toFixed(2)}`;
       
       // Discount güncellemesi için global değişken
       window.currentTotal = total;
   }

   // İndirim uygula
   function applyDiscount() {
       const code = document.getElementById('discountCode').value.trim();
       if (!code) {
           showToast('Hata', 'Lütfen bir indirim kodu giriniz', 'error');
           return;
       }
       
       // Simüle edilmiş indirim kontrolü
       if (code === 'YENI10' || code === 'WELCOME10') {
           const discountAmount = window.currentTotal * 0.1; // %10 indirim
           document.getElementById('discountRow').style.display = 'flex';
           document.getElementById('discountAmount').textContent = `-$${discountAmount.toFixed(2)}`;
           document.getElementById('total').textContent = `$${(window.currentTotal - discountAmount).toFixed(2)}`;
           showToast('Başarılı', '%10 indirim uygulandı', 'success');
       } else {
           showToast('Hata', 'Geçersiz indirim kodu', 'error');
       }
   }

   // Form gönderimi
   function handleFormSubmit(event) {
    event.preventDefault();
    
    if (!validateStep(currentStep)) {
        return;
    }
    
    saveStepData(currentStep);
    
    // Form verilerini hazırla
    const submitData = {
        ...formData,
        totalAmount: window.currentTotal,
        discountCode: document.getElementById('discountCode').value
    };
    
    // API'ye gönder
    fetch('ajax/create_company_application.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify(submitData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Başarılı', 'Yönlendiriliyorsunuz...', 'success');
            // Gerçek application_id ile ödeme sayfasına yönlendir
            window.location.href = 'payment.php?application_id=' + data.applicationId;
        } else {
            showToast('Hata', data.message || 'Bir hata oluştu', 'error');
        }
    })
    .catch(error => {
        showToast('Hata', 'Bir hata oluştu: ' + error.message, 'error');
    });
}

   // Sayfa yükleme optimizasyonları
   window.addEventListener('load', function() {
       // Tüm resimleri lazy load yap
       const images = document.querySelectorAll('img[data-src]');
       const imageObserver = new IntersectionObserver((entries, observer) => {
           entries.forEach(entry => {
               if (entry.isIntersecting) {
                   const img = entry.target;
                   img.src = img.dataset.src;
                   img.classList.add('fade-in');
                   imageObserver.unobserve(img);
               }
           });
       });
       
       images.forEach(img => imageObserver.observe(img));
   });
   </script>
</body>
</html>