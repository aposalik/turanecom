<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

require_once 'includes/db_config.php';

// Aktif ülkeleri çek
$stmt = $pdo->prepare("SELECT * FROM countries ORDER BY is_active DESC, name ASC");
$stmt->execute();
$countries = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "Şirket Kur";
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
        .country-card {
            transition: all 0.3s ease;
        }
        .country-card:hover {
            transform: translateY(-5px);
        }
        .coming-soon {
            position: relative;
            overflow: hidden;
        }
        .coming-soon::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(2px);
        }
        .coming-soon-badge {
            position: absolute;
            top: 20px;
            right: -30px;
            background: #ef4444;
            color: white;
            padding: 5px 40px;
            transform: rotate(45deg);
            font-size: 12px;
            font-weight: 600;
            z-index: 10;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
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
                    <div class="flex items-center">
                        <button class="lg:hidden p-2 rounded-lg hover:bg-gray-100 mr-3" onclick="toggleMobileMenu()">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
                            </svg>
                        </button>
                        <h1 class="text-xl lg:text-2xl font-semibold text-gray-900">
                            Şirket Kur
                        </h1>
                    </div>
                    <div class="flex items-center space-x-4">
                        <a href="dashboard.php" class="text-gray-600 hover:text-gray-900">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </a>
                    </div>
                </div>
            </header>

            <div class="p-4 lg:p-8">
                <!-- Progress Bar -->
                <div class="max-w-4xl mx-auto mb-8">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-gradient-to-r from-[#56c0c1] to-[#1278b7] rounded-full flex items-center justify-center text-white font-bold">
                                1
                            </div>
                            <span class="ml-3 font-medium text-gray-900">Ülke Seçimi</span>
                        </div>
                        <div class="hidden sm:flex items-center flex-1 mx-4">
                            <div class="h-1 bg-gray-200 flex-1 rounded"></div>
                        </div>
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center text-gray-500 font-bold">
                                2
                            </div>
                            <span class="ml-3 font-medium text-gray-500 hidden sm:inline">Şirket Bilgileri</span>
                        </div>
                        <div class="hidden sm:flex items-center flex-1 mx-4">
                            <div class="h-1 bg-gray-200 flex-1 rounded"></div>
                        </div>
                        <div class="flex items-center">
                            <div class="w-10 h-10 bg-gray-200 rounded-full flex items-center justify-center text-gray-500 font-bold">
                                3
                            </div>
                            <span class="ml-3 font-medium text-gray-500 hidden sm:inline">Paket Seçimi</span>
                        </div>
                    </div>
                </div>

                <!-- Başlık ve Açıklama -->
                <div class="max-w-4xl mx-auto mb-12 text-center">
                    <h2 class="text-3xl font-bold text-gray-900 mb-4">
                        Şirketinizi Hangi Ülkede Kurmak İstiyorsunuz?
                    </h2>
                    <p class="text-lg text-gray-600 max-w-2xl mx-auto">
                        Her ülkenin kendine özgü avantajları ve yasal gereksinimleri bulunmaktadır. 
                        Size en uygun ülkeyi seçerek şirket kurulum sürecinizi başlatabilirsiniz.
                    </p>
                </div>

                <!-- Ülke Kartları -->
                <div class="max-w-6xl mx-auto">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                        <!-- Amerika -->
                        <div class="country-card bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-100 hover:shadow-xl cursor-pointer" 
                             onclick="selectCountry('US')">
                            <div class="relative h-48">
                                <img src="assets/images/us.jpg" alt="Amerika" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                                <div class="absolute bottom-4 left-4 right-4">
                                    <div class="flex items-center text-white">
                                        <span class="text-3xl mr-3">🇺🇸</span>
                                        <div>
                                            <h3 class="text-xl font-bold">Amerika</h3>
                                            <p class="text-sm opacity-90">ABD</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="p-6">
                                <div class="mb-4">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                        Aktif
                                    </span>
                                </div>
                                <ul class="space-y-2 text-sm text-gray-600">
                                    <li class="flex items-start">
                                        <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Dünyanın en büyük ekonomisi
                                    </li>
                                    <li class="flex items-start">
                                        <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Delaware, Wyoming vergi avantajları
                                    </li>
                                    <li class="flex items-start">
                                        <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Kolay bankacılık işlemleri
                                    </li>
                                </ul>
                                <div class="mt-6">
                                    <button class="w-full bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white py-3 rounded-xl font-semibold hover:shadow-lg transform hover:scale-[1.02] transition">
                                        Amerika'yı Seç
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Dubai -->
                        <div class="country-card bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-100 relative coming-soon">
                            <div class="coming-soon-badge bg-gradient-to-r from-[#56c0c1] to-[#1278b7]">YAKINDA</div>
                            <div class="relative h-48">
                                <img src="assets/images/dubai.jpeg" alt="Dubai" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                                <div class="absolute bottom-4 left-4 right-4">
                                    <div class="flex items-center text-white">
                                        <span class="text-3xl mr-3">🇦🇪</span>
                                        <div>
                                            <h3 class="text-xl font-bold">Dubai</h3>
                                            <p class="text-sm opacity-90">BAE</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="p-6">
                                <div class="mb-4">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-orange-800">
                                        Yakında
                                    </span>
                                </div>
                                <ul class="space-y-2 text-sm text-gray-600">
                                    <li class="flex items-start">
                                        <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        %0 kurumlar vergisi
                                    </li>
                                    <li class="flex items-start">
                                        <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Serbest bölge avantajları
                                    </li>
                                    <li class="flex items-start">
                                        <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        %100 yabancı mülkiyet
                                    </li>
                                </ul>
                                <div class="mt-6">
                                    <button disabled class="w-full bg-gray-300 text-gray-500 py-3 rounded-xl font-semibold cursor-not-allowed">
                                        Yakında Aktif
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- İngiltere -->
                        <div class="country-card bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-100 relative coming-soon">
                            <div class="coming-soon-badge bg-gradient-to-r from-[#56c0c1] to-[#1278b7]">YAKINDA</div>
                            <div class="relative h-48">
                                <img src="assets/images/uk.jpg" alt="İngiltere" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                                <div class="absolute bottom-4 left-4 right-4">
                                    <div class="flex items-center text-white">
                                        <span class="text-3xl mr-3">🇬🇧</span>
                                        <div>
                                            <h3 class="text-xl font-bold">İngiltere</h3>
                                            <p class="text-sm opacity-90">Birleşik Krallık</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="p-6">
                                <div class="mb-4">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                                        Yakında
                                    </span>
                                </div>
                                <ul class="space-y-2 text-sm text-gray-600">
                                    <li class="flex items-start">
                                        <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Avrupa'ya kolay erişim
                                    </li>
                                    <li class="flex items-start">
                                        <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Güçlü hukuk sistemi
                                    </li>
                                    <li class="flex items-start">
                                        <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Prestijli iş ortamı
                                    </li>
                                </ul>
                                <div class="mt-6">
                                    <button disabled class="w-full bg-gray-300 text-gray-500 py-3 rounded-xl font-semibold cursor-not-allowed">
                                        Yakında Aktif
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Türkiye -->
                        <div class="country-card bg-white rounded-2xl shadow-lg overflow-hidden border border-gray-100 relative coming-soon">
                            <div class="coming-soon-badge bg-gradient-to-r from-[#56c0c1] to-[#1278b7]">YAKINDA</div>
                            <div class="relative h-48">
                                <img src="assets/images/turkey-flag.jpg" alt="Türkiye" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-gradient-to-t from-black/60 to-transparent"></div>
                                <div class="absolute bottom-4 left-4 right-4">
                                    <div class="flex items-center text-white">
                                        <span class="text-3xl mr-3">🇹🇷</span>
                                        <div>
                                            <h3 class="text-xl font-bold">Türkiye</h3>
                                            <p class="text-sm opacity-90">TR</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="p-6">
                                <div class="mb-4">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-orange-100 text-orange-800">
                                        Yakında
                                    </span>
                                </div>
                                <ul class="space-y-2 text-sm text-gray-600">
                                    <li class="flex items-start">
                                        <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Stratejik konum
                                    </li>
                                    <li class="flex items-start">
                                        <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Teknokent avantajları
                                    </li>
                                    <li class="flex items-start">
                                        <svg class="w-5 h-5 text-green-500 mr-2 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                                        </svg>
                                        Yerel pazar erişimi
                                    </li>
                                </ul>
                                <div class="mt-6">
                                    <button disabled class="w-full bg-gray-300 text-gray-500 py-3 rounded-xl font-semibold cursor-not-allowed">
                                        Yakında Aktif
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Alt Bilgi -->
                <div class="max-w-4xl mx-auto mt-12 text-center">
                    <div class="bg-blue-50 rounded-xl p-6 border border-blue-100">
                        <div class="flex items-center justify-center mb-3">
                            <svg class="w-6 h-6 text-blue-600 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <h3 class="text-lg font-semibold text-blue-900">Hangi Ülkeyi Seçmeliyim?</h3>
                        </div>
                        <p class="text-blue-700">
                            Ülke seçimi, şirketinizin faaliyet alanı, vergi planlaması ve hedef pazarınıza göre değişiklik gösterir. 
                            Uzman danışmanlarımız size en uygun seçimi yapmanızda yardımcı olabilir.
                        </p>
                        <button class="mt-4 text-blue-600 font-medium hover:text-blue-700">
                            Ücretsiz Danışmanlık Al →
                        </button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
    function selectCountry(countryCode) {
        if (countryCode === 'US') {
            window.location.href = 'company-form.php?country=' + countryCode;
        } else {
            alert('Bu ülke yakında aktif olacak!');
        }
    }
    </script>
</body>
</html>