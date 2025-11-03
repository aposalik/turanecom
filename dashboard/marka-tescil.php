<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Oturum kontrolü
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Kullanıcı bilgilerini al
$user_id = $_SESSION['user_id'];
$user_name = $_SESSION['user_name'];
$user_role = $_SESSION['user_role'];

// Kullanıcı bilgilerini veritabanından güncelle
$query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

// Şirket seçimi ve session yönetimi
// Şirket ID'si kontrol edilip, session'a kaydedilir
if (isset($_GET['company_id']) && is_numeric($_GET['company_id'])) {
    $_SESSION['selected_company_id'] = $_GET['company_id'];
    
    // Seçilen şirketin detaylarını al ve session'a kaydet
    $selectedCompanyQuery = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state, 
                           cs.status as application_status, cs.current_step, cs.estimated_completion, cs.notes
                           FROM company_registrations cr 
                           LEFT JOIN company_details cd ON cr.id = cd.registration_id
                           LEFT JOIN company_status cs ON cr.id = cs.registration_id
                           WHERE cr.id = ? AND cr.user_id = ?";
    
    $selectedCompanyStmt = $conn->prepare($selectedCompanyQuery);
    $selectedCompanyStmt->bind_param("ii", $_GET['company_id'], $_SESSION['user_id']);
    $selectedCompanyStmt->execute();
    $selectedCompanyResult = $selectedCompanyStmt->get_result();
    
    if ($selectedCompanyResult->num_rows > 0) {
        $_SESSION['selected_company'] = $selectedCompanyResult->fetch_assoc();
    }
    
    // Şu anki URL'den company_id parametresini kaldırıp yönlendirme yap
    $redirectUrl = strtok($_SERVER["REQUEST_URI"], '?');
    header("Location: $redirectUrl");
    exit();
}

// Kullanıcı bilgilerini al
$user_id = $_SESSION['user_id'];

// Şirket listesini al
$companiesQuery = "SELECT cr.id, COALESCE(cd.company_name, CONCAT(cr.first_name, ' ', cr.last_name)) as name, cd.company_type, cd.state 
                 FROM company_registrations cr 
                 LEFT JOIN company_details cd ON cr.id = cd.registration_id 
                 WHERE cr.user_id = ?";

$companiesStmt = $conn->prepare($companiesQuery);
$companiesStmt->bind_param("i", $user_id);
$companiesStmt->execute();
$companiesResult = $companiesStmt->get_result();
$companies = [];

while ($row = $companiesResult->fetch_assoc()) {
    $companies[] = $row;
}

// Marka tescil başvuruları için veritabanı tablosu kontrolü
$checkTableQuery = "SHOW TABLES LIKE 'trademark_applications'";
$checkTableResult = $conn->query($checkTableQuery);

if ($checkTableResult->num_rows == 0) {
    // Tablo yoksa oluştur
    $createTableQuery = "CREATE TABLE `trademark_applications` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `user_id` int(11) NOT NULL,
        `company_id` int(11) DEFAULT NULL,
        `trademark_name` varchar(255) NOT NULL,
        `countries` text NOT NULL,
        `status` enum('pending','in_progress','approved','rejected') NOT NULL DEFAULT 'pending',
        `application_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `update_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        `notes` text DEFAULT NULL,
        `admin_notes` text DEFAULT NULL,
        `assigned_to` int(11) DEFAULT NULL,
        PRIMARY KEY (`id`),
        KEY `user_id` (`user_id`),
        KEY `company_id` (`company_id`),
        CONSTRAINT `trademark_applications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
        CONSTRAINT `trademark_applications_ibfk_2` FOREIGN KEY (`company_id`) REFERENCES `company_registrations` (`id`) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
    
    $conn->query($createTableQuery);
}

// Formdan gelen verileri işle
$successMessage = '';
$errorMessage = '';
$formStep = isset($_GET['step']) ? (int)$_GET['step'] : 1;
$selectedCompanyId = isset($_SESSION['selected_company_id']) ? $_SESSION['selected_company_id'] : null;

// Adım 1 formu gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step1_submit'])) {
    $trademarkName = trim($_POST['trademark_name']);
    
    if (empty($trademarkName)) {
        $errorMessage = "Lütfen marka adını giriniz.";
    } else {
        // Marka adını session'a kaydet
        $_SESSION['trademark_form']['name'] = $trademarkName;
        
        // 2. adıma yönlendir
        header("Location: marka-tescil.php?step=2");
        exit();
    }
}

// Adım 2 formu gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['step2_submit'])) {
    if (!isset($_POST['countries']) || empty($_POST['countries'])) {
        $errorMessage = "Lütfen en az bir ülke/bölge seçiniz.";
    } else {
        $countries = $_POST['countries'];
        $trademarkName = $_SESSION['trademark_form']['name'] ?? '';
        
        if (empty($trademarkName)) {
            $errorMessage = "Marka adı bilgisi eksik. Lütfen tekrar başvurunuzu yapın.";
        } else {
            // Başvuru türünü kontrol et
            $applicationType = isset($_POST['application_type']) ? $_POST['application_type'] : 'individual';
            $companyId = ($applicationType === 'company' && isset($_SESSION['selected_company_id'])) ? $_SESSION['selected_company_id'] : null;
            
            // Veritabanına kaydet
            $insertQuery = "INSERT INTO trademark_applications (user_id, company_id, trademark_name, countries, status, application_date) 
                           VALUES (?, ?, ?, ?, 'pending', NOW())";
            
            $countryJson = json_encode($countries);
            
            $insertStmt = $conn->prepare($insertQuery);
            $insertStmt->bind_param("iiss", $user_id, $companyId, $trademarkName, $countryJson);
            
            if ($insertStmt->execute()) {
                $applicationId = $conn->insert_id;
                $successMessage = "Marka tescil başvurunuz başarıyla alınmıştır. Başvuru numaranız: #" . $applicationId;
                
                // Session'daki form bilgilerini temizle
                unset($_SESSION['trademark_form']);
                
                // Tamamlanan sayfaya yönlendir
                header("Location: marka-tescil.php?completed=1&id=" . $applicationId);
                exit();
            } else {
                $errorMessage = "Başvuru kaydedilirken bir hata oluştu: " . $conn->error;
            }
        }
    }
}

// Mevcut başvuruları listele
$applicationsQuery = "SELECT ta.*, COALESCE(cd.company_name, 'Bireysel Başvuru') as company_name 
                    FROM trademark_applications ta
                    LEFT JOIN company_registrations cr ON ta.company_id = cr.id
                    LEFT JOIN company_details cd ON cr.id = cd.registration_id
                    WHERE ta.user_id = ?
                    ORDER BY ta.application_date DESC";

$applicationsStmt = $conn->prepare($applicationsQuery);
$applicationsStmt->bind_param("i", $user_id);
$applicationsStmt->execute();
$applicationsResult = $applicationsStmt->get_result();
$applications = [];

while ($row = $applicationsResult->fetch_assoc()) {
    $applications[] = $row;
}

// Tamamlanmış başvuru detayını göster
$completedApplication = null;
if (isset($_GET['completed']) && isset($_GET['id'])) {
    $appId = (int)$_GET['id'];
    
    $appQuery = "SELECT ta.*, COALESCE(cd.company_name, 'Bireysel Başvuru') as company_name 
                FROM trademark_applications ta
                LEFT JOIN company_registrations cr ON ta.company_id = cr.id
                LEFT JOIN company_details cd ON cr.id = cd.registration_id
                WHERE ta.id = ? AND ta.user_id = ?";
    
    $appStmt = $conn->prepare($appQuery);
    $appStmt->bind_param("ii", $appId, $user_id);
    $appStmt->execute();
    $appResult = $appStmt->get_result();
    
    if ($appResult->num_rows > 0) {
        $completedApplication = $appResult->fetch_assoc();
    }
}

// Ülkeler listesi
$countries = [
    'TR' => ['name' => 'Türkiye', 'flag' => '🇹🇷'],
    'US' => ['name' => 'Amerika', 'flag' => '🇺🇸'],
    'GB' => ['name' => 'İngiltere', 'flag' => '🇬🇧'],
    'EE' => ['name' => 'Estonya', 'flag' => '🇪🇪'],
    'DE' => ['name' => 'Almanya', 'flag' => '🇩🇪'],
    'FR' => ['name' => 'Fransa', 'flag' => '🇫🇷'],
    'IT' => ['name' => 'İtalya', 'flag' => '🇮🇹'],
    'NL' => ['name' => 'Hollanda', 'flag' => '🇳🇱'],
    'ES' => ['name' => 'İspanya', 'flag' => '🇪🇸'],
    'CH' => ['name' => 'İsviçre', 'flag' => '🇨🇭'],
    'CA' => ['name' => 'Kanada', 'flag' => '🇨🇦'],
    'AU' => ['name' => 'Avustralya', 'flag' => '🇦🇺'],
    'JP' => ['name' => 'Japonya', 'flag' => '🇯🇵'],
    'CN' => ['name' => 'Çin', 'flag' => '🇨🇳'],
    'RU' => ['name' => 'Rusya', 'flag' => '🇷🇺'],
    'BR' => ['name' => 'Brezilya', 'flag' => '🇧🇷'],
    'IN' => ['name' => 'Hindistan', 'flag' => '🇮🇳'],
    'AE' => ['name' => 'Birleşik Arap Emirlikleri', 'flag' => '🇦🇪'],
    'SA' => ['name' => 'Suudi Arabistan', 'flag' => '🇸🇦'],
    'SG' => ['name' => 'Singapur', 'flag' => '🇸🇬'],
    'EU' => ['name' => 'Avrupa Birliği', 'flag' => '🇪🇺'],
];

// Sayfa başlığı
$pageTitle = "Marka Tescil";

include "header.php";
?>

<main class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12">
    <div class="2xl:flex 2xl:space-x-[48px]">
        <div class="w-full">
            <!-- Üst Başlık -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-bgray-900 dark:text-white"><?php echo $pageTitle; ?></h2>
                    <?php if (isset($_SESSION['selected_company']) && !empty($_SESSION['selected_company']['company_name'])): ?>
                        <p class="text-sm font-medium text-bgray-600 dark:text-bgray-50 mt-1">
                            Şu an <span class="font-semibold"><?php echo htmlspecialchars($_SESSION['selected_company']['company_name']); ?></span> için işlem yapıyorsunuz.
                        </p>
                    <?php else: ?>
                        <p class="text-sm font-medium text-bgray-600 dark:text-bgray-50 mt-1">
                            Bireysel başvuru yapıyorsunuz. Şirket seçimi yapmak için lütfen üst menüden şirket seçiniz.
                        </p>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!empty($errorMessage)): ?>
            <div class="mb-6 rounded-lg bg-red-50 p-4 text-red-500">
                <div class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="8" x2="12" y2="12"></line>
                        <line x1="12" y1="16" x2="12.01" y2="16"></line>
                    </svg>
                    <span class="text-sm font-medium"><?php echo $errorMessage; ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($successMessage)): ?>
            <div class="mb-6 rounded-lg bg-success-50 p-4 text-success-500">
                <div class="flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                    <span class="text-sm font-medium"><?php echo $successMessage; ?></span>
                </div>
            </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['completed']) && isset($completedApplication)): ?>
            <!-- Tamamlanmış Başvuru Gösterimi -->
            <div class="bg-white dark:bg-darkblack-600 rounded-xl shadow-md p-6 mb-6">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-6">
                    <div>
                        <h3 class="text-xl font-bold text-bgray-900 dark:text-white mb-1">
                            Marka Tescil Başvurunuz Alındı
                        </h3>
                        <p class="text-sm text-bgray-600 dark:text-bgray-50">
                            Başvuru No: #<?php echo $completedApplication['id']; ?> | 
                            Tarih: <?php echo date('d.m.Y H:i', strtotime($completedApplication['application_date'])); ?>
                        </p>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-blue-50 text-blue-700 mt-2 sm:mt-0">
                        <?php 
                        $statusLabels = [
                            'pending' => 'İnceleniyor',
                            'in_progress' => 'İşleme Alındı',
                            'approved' => 'Onaylandı',
                            'rejected' => 'Reddedildi'
                        ];
                        echo $statusLabels[$completedApplication['status']] ?? ucfirst($completedApplication['status']); 
                        ?>
                    </span>
                </div>
                
                <div class="mb-6 p-4 bg-blue-50 rounded-lg">
                    <div class="flex items-start gap-3">
                        <div class="text-blue-500">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm text-blue-700 font-medium">Marka tescil başvurunuzu incelemeye aldık.</p>
                            <p class="text-sm text-blue-600 mt-1">Başvurunuzla ilgili gelişmeler bu sayfadan takip edilebilir. Süreç boyunca sizi bilgilendireceğiz.</p>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h4 class="text-base font-semibold text-bgray-900 dark:text-white mb-3">Başvuru Bilgileri</h4>
                        <div class="space-y-3">
                            <div>
                                <p class="text-sm text-bgray-500 dark:text-bgray-400">Marka Adı</p>
                                <p class="text-base font-medium text-bgray-900 dark:text-white">
                                    <?php echo htmlspecialchars($completedApplication['trademark_name']); ?>
                                </p>
                            </div>
                            <div>
                                <p class="text-sm text-bgray-500 dark:text-bgray-400">Başvuru Yapılan Bölgeler</p>
                                <div class="flex flex-wrap gap-2 mt-1">
                                    <?php 
                                    $selectedCountries = json_decode($completedApplication['countries'], true);
                                    if (is_array($selectedCountries)) {
                                        foreach ($selectedCountries as $countryCode) {
                                            if (isset($countries[$countryCode])) {
                                                echo '<span class="inline-flex items-center gap-1 px-2 py-1 rounded bg-bgray-100 dark:bg-darkblack-500 text-sm">';
                                                echo '<span>' . $countries[$countryCode]['flag'] . '</span>';
                                                echo '<span>' . htmlspecialchars($countries[$countryCode]['name']) . '</span>';
                                                echo '</span>';
                                            }
                                        }
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div>
                        <h4 class="text-base font-semibold text-bgray-900 dark:text-white mb-3">Şirket Bilgileri</h4>
                        <div class="space-y-3">
                            <div>
                                <p class="text-sm text-bgray-500 dark:text-bgray-400">Başvuru Yapan</p>
                                <p class="text-base font-medium text-bgray-900 dark:text-white">
                                    <?php echo htmlspecialchars($completedApplication['company_name']); ?>
                                </p>
                            </div>
                            <?php if (!empty($completedApplication['notes'])): ?>
                            <div>
                                <p class="text-sm text-bgray-500 dark:text-bgray-400">Notlar</p>
                                <p class="text-sm text-bgray-600 dark:text-bgray-50">
                                    <?php echo nl2br(htmlspecialchars($completedApplication['notes'])); ?>
                                </p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <div class="mt-8 border-t border-bgray-300 dark:border-darkblack-400 pt-6">
                    <h4 class="text-base font-semibold text-bgray-900 dark:text-white mb-3">Sonraki Adımlar</h4>
                    <ol class="space-y-4 ml-4">
                        <li class="flex items-start gap-2">
                            <div class="flex-shrink-0 w-6 h-6 rounded-full bg-blue-100 text-blue-600 flex items-center justify-center text-sm">1</div>
                            <div>
                                <p class="text-sm font-medium text-bgray-900 dark:text-white">Başvuru İncelemesi</p>
                                <p class="text-xs text-bgray-500 dark:text-bgray-400 mt-1">Başvurunuz uzmanlarımız tarafından incelenecek</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <div class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-100 text-gray-600 flex items-center justify-center text-sm">2</div>
                            <div>
                                <p class="text-sm font-medium text-bgray-900 dark:text-white">Tescil İşlemleri</p>
                                <p class="text-xs text-bgray-500 dark:text-bgray-400 mt-1">Gerekli işlemler yapılacak ve ilgili kurumlara başvurular gerçekleştirilecek</p>
                            </div>
                        </li>
                        <li class="flex items-start gap-2">
                            <div class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-100 text-gray-600 flex items-center justify-center text-sm">3</div>
                            <div>
                                <p class="text-sm font-medium text-bgray-900 dark:text-white">Tescil Belgesi</p>
                                <p class="text-xs text-bgray-500 dark:text-bgray-400 mt-1">Tescil işlemleri tamamlandığında belgeleriniz tarafınıza iletilecek</p>
                            </div>
                        </li>
                    </ol>
                </div>
                
                
            </div>
            
            <?php elseif (!isset($_GET['step']) || $_GET['step'] == 1): ?>
            <!-- Marka Tescil Adım 1: Marka Adı -->
            <div class="mb-8 flex items-start space-x-6 p-6 bg-bgray-50 dark:bg-darkblack-600 rounded-xl">
                <div class="w-12 h-12 flex-shrink-0 p-2 rounded-lg bg-teal-50">
                    <svg class="w-full h-full text-teal-500" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 15C13.6569 15 15 13.6569 15 12C15 10.3431 13.6569 9 12 9C10.3431 9 9 10.3431 9 12C9 13.6569 10.3431 15 12 15Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M19.4 15C19.2669 15.3016 19.2272 15.6362 19.286 15.9606C19.3448 16.285 19.4995 16.5843 19.73 16.82L19.79 16.88C19.976 17.0657 20.1235 17.2863 20.2241 17.5291C20.3248 17.7719 20.3766 18.0322 20.3766 18.295C20.3766 18.5578 20.3248 18.8181 20.2241 19.0609C20.1235 19.3037 19.976 19.5243 19.79 19.71C19.6043 19.896 19.3837 20.0435 19.1409 20.1441C18.8981 20.2448 18.6378 20.2966 18.375 20.2966C18.1122 20.2966 17.8519 20.2448 17.6091 20.1441C17.3663 20.0435 17.1457 19.896 16.96 19.71L16.9 19.65C16.6643 19.4195 16.365 19.2648 16.0406 19.206C15.7162 19.1472 15.3816 19.1869 15.08 19.32C14.7842 19.4468 14.532 19.6572 14.3543 19.9255C14.1766 20.1938 14.0813 20.5082 14.08 20.83V21C14.08 21.5304 13.8693 22.0391 13.4942 22.4142C13.1191 22.7893 12.6104 23 12.08 23C11.5496 23 11.0409 22.7893 10.6658 22.4142C10.2907 22.0391 10.08 21.5304 10.08 21V20.91C10.0723 20.579 9.96512 20.258 9.77251 19.9887C9.5799 19.7194 9.31074 19.5143 9 19.4C8.69838 19.2669 8.36381 19.2272 8.03941 19.286C7.71502 19.3448 7.41568 19.4995 7.18 19.73L7.12 19.79C6.93425 19.976 6.71368 20.1235 6.47088 20.2241C6.22808 20.3248 5.96783 20.3766 5.705 20.3766C5.44217 20.3766 5.18192 20.3248 4.93912 20.2241C4.69632 20.1235 4.47575 19.976 4.29 19.79C4.10405 19.6043 3.95653 19.3837 3.85588 19.1409C3.75523 18.8981 3.70343 18.6378 3.70343 18.375C3.70343 18.1122 3.75523 17.8519 3.85588 17.6091C3.95653 17.3663 4.10405 17.1457 4.29 16.96L4.35 16.9C4.58054 16.6643 4.73519 16.365 4.794 16.0406C4.85282 15.7162 4.81312 15.3816 4.68 15.08C4.55324 14.7842 4.34276 14.532 4.07447 14.3543C3.80618 14.1766 3.49179 14.0813 3.17 14.08H3C2.46957 14.08 1.96086 13.8693 1.58579 13.4942C1.21071 13.1191 1 12.6104 1 12.08C1 11.5496 1.21071 11.0409 1.58579 10.6658C1.96086 10.2907 2.46957 10.08 3 10.08H3.09C3.42099 10.0723 3.742 9.96512 4.0113 9.77251C4.28059 9.5799 4.48572 9.31074 4.6 9C4.73312 8.69838 4.77282 8.36381 4.714 8.03941C4.65519 7.71502 4.50054 7.41568 4.27 7.18L4.21 7.12C4.02405 6.93425 3.87653 6.71368 3.77588 6.47088C3.67523 6.22808 3.62343 5.96783 3.62343 5.705C3.62343 5.44217 3.67523 5.18192 3.77588 4.93912C3.87653 4.69632 4.02405 4.47575 4.21 4.29C4.39575 4.10405 4.61632 3.95653 4.85912 3.85588C5.10192 3.75523 5.36217 3.70343 5.625 3.70343C5.88783 3.70343 6.14808 3.75523 6.39088 3.85588C6.63368 3.95653 6.85425 4.10405 7.04 4.29L7.1 4.35C7.33568 4.58054 7.63502 4.73519 7.95941 4.794C8.28381 4.85282 8.61838 4.81312 8.92 4.68H9C9.29577 4.55324 9.54802 4.34276 9.72569 4.07447C9.90337 3.80618 9.99872 3.49179 10 3.17V3C10 2.46957 10.2107 1.96086 10.5858 1.58579C10.9609 1.21071 11.4696 1 12 1C12.5304 1 13.0391 1.21071 13.4142 1.58579C13.7893 1.96086 14 2.46957 14 3V3.09C14.0013 3.41179 14.0966 3.72618 14.2743 3.99447C14.452 4.26276 14.7042 4.47324 15 4.6C15.3016 4.73312 15.6362 4.77282 15.9606 4.714C16.285 4.65519 16.5843 4.50054 16.82 4.27L16.88 4.21C17.0657 4.02405 17.2863 3.87653 17.5291 3.77588C17.7719 3.67523 18.0322 3.62343 18.295 3.62343C18.5578 3.62343 18.8181 3.67523 19.0609 3.77588C19.3037 3.87653 19.5243 4.02405 19.71 4.21C19.896 4.39575 20.0435 4.61632 20.1441 4.85912C20.2448 5.10192 20.2966 5.36217 20.2966 5.625C20.2966 5.88783 20.2448 6.14808 20.1441 6.39088C20.0435 6.63368 19.896 6.85425 19.71 7.04L19.65 7.1C19.4195 7.33568 19.2648 7.63502 19.206 7.95941C19.1472 8.28381 19.1869 8.61838 19.32 8.92V9C19.4468 9.29577 19.6572 9.54802 19.9255 9.72569C20.1938 9.90337 20.5082 9.99872 20.83 10H21C21.5304 10 22.0391 10.2107 22.4142 10.5858C22.7893 10.9609 23 11.4696 23 12C23 12.5304 22.7893 13.0391 22.4142 13.4142C22.0391 13.7893 21.5304 14 21 14H20.91C20.5882 14.0013 20.2738 14.0966 20.0055 14.2743C19.7372 14.452 19.5268 14.7042 19.4 15Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-semibold text-bgray-900 dark:text-white">Marka Tescil Süreci</h3>
                    <p class="text-sm text-bgray-600 dark:text-bgray-50 mt-1">
                        Marka tescil sürecinde öncelikle marka adınızı girin. Ardından tescil sınıfı ve ülke/bölgeyi seçin. Bu bilgileri kullanarak, marka vekilimiz tescil sürecini başlatacaktır.
                    </p>
                    <p class="text-sm text-bgray-600 dark:text-bgray-50 mt-2">
                        Sorularınız veya merak ettikleriniz için <a href="#" class="text-success-500 hover:underline">Sıkça Sorulan Sorular</a> bölümüne bakabilirsiniz.
                    </p>
                </div>
            </div>
            
            <div class="bg-white dark:bg-darkblack-600 rounded-xl shadow-md p-6 mb-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-bold text-bgray-900 dark:text-white">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-success-500 text-white text-xs mr-2">1</span>
                        Adım 1/2: Marka Adı Belirleme
                    </h3>
                </div>
                
                <div class="mb-8 border-b border-bgray-300 dark:border-darkblack-400 pb-8">
                    <form action="marka-tescil.php" method="POST">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="md:col-span-2">
                                <label for="trademark_name" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-2">Marka Adı</label>
                                <input 
                                    type="text" 
                                    id="trademark_name" 
                                    name="trademark_name" 
                                    class="w-full rounded-lg border border-bgray-300 bg-transparent px-4 py-3.5 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white" 
                                    placeholder="Tescil edilecek marka adı giriniz"
                                    value="<?php echo isset($_SESSION['trademark_form']['name']) ? htmlspecialchars($_SESSION['trademark_form']['name']) : ''; ?>"
                                    required
                                >
                                <p class="text-xs text-bgray-500 dark:text-bgray-400 mt-2">
                                    Tescil etmek istediğiniz marka adını tam olarak yazınız. Sayılar, noktalama işaretleri ve özel karakterler kullanılabilir.
                                </p>
                            </div>
                            
                            <div class="md:col-span-1">
                                <div class="bg-blue-50 dark:bg-darkblack-500 p-4 rounded-lg h-full">
                                    <h4 class="text-sm font-semibold text-blue-700 dark:text-blue-400 mb-2">Marka Adı Seçimi ve Önemi</h4>
                                    <p class="text-xs text-blue-600 dark:text-blue-300">
                                        Marka adınızı dikkatli seçin. Noktalama işaretleri ve özel karakterler kullanılabilir, ancak bu tür karakterler tescil sürecinde sorunlara yol açabilir. Başka markalarla benzerlikler tescil sürecini zorlaştırabilir. Benzersiz ve akılda kalıcı bir isim seçmek, markanızın korunmasını kolaylaştırır ve rekabette öne çıkarır.
                                    </p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mt-6 flex justify-end">
                            <button type="submit" name="step1_submit" class="inline-flex items-center gap-2 px-6 py-3 bg-success-500 text-white rounded-lg hover:bg-success-600 transition duration-300">
                                <span>Devam Et</span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                    <polyline points="12 5 19 12 12 19"></polyline>
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- SSS Bölümü -->
                <div>
                    <h4 class="text-base font-semibold text-bgray-900 dark:text-white mb-4">Sıkça Sorulan Sorular</h4>
                    
                    <div class="space-y-4">
                        <div class="border border-bgray-200 dark:border-darkblack-400 rounded-lg overflow-hidden">
                            <button class="faq-question w-full flex justify-between items-center px-4 py-3 text-left">
                                <span class="text-sm font-medium text-bgray-900 dark:text-white">Marka tescili ne işe yarar?</span>
                                <svg class="faq-arrow h-5 w-5 text-bgray-500 dark:text-bgray-300 transition-transform" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                            <div class="faq-answer px-4 pb-4 hidden">
                                <p class="text-sm text-bgray-600 dark:text-bgray-50">
                                    Marka tescili, markanızı yasal olarak koruma altına almanızı sağlar. Tescil edilmiş bir marka, size o isim, logo veya sembol üzerinde münhasır kullanım hakkı verir ve başkalarının izinsiz kullanımını engelleyebilmenize olanak tanır. Bu, markanızın taklit edilmesini önler ve marka değerinizi korur.
                                </p>
                            </div>
                        </div>
                        
                        <div class="border border-bgray-200 dark:border-darkblack-400 rounded-lg overflow-hidden">
                            <button class="faq-question w-full flex justify-between items-center px-4 py-3 text-left">
                                <span class="text-sm font-medium text-bgray-900 dark:text-white">Marka tescil süreci ne kadar sürer?</span>
                                <svg class="faq-arrow h-5 w-5 text-bgray-500 dark:text-bgray-300 transition-transform" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                            <div class="faq-answer px-4 pb-4 hidden">
                                <p class="text-sm text-bgray-600 dark:text-bgray-50">
                                    Marka tescil süresi ülkeden ülkeye değişiklik gösterir. Türkiye'de normal şartlarda 6-8 ay sürebilirken, Amerika'da 8-12 ay arasında tamamlanabilir. Avrupa Birliği tescilleri genellikle 5-7 ay içinde sonuçlanır. Bu süreler başvurunun karmaşıklığına, itirazlara ve ilgili kurumun iş yoğunluğuna bağlı olarak değişebilir.
                                </p>
                            </div>
                        </div>
                        
                        <div class="border border-bgray-200 dark:border-darkblack-400 rounded-lg overflow-hidden">
                            <button class="faq-question w-full flex justify-between items-center px-4 py-3 text-left">
                                <span class="text-sm font-medium text-bgray-900 dark:text-white">Uluslararası marka tescili nasıl yapılır?</span>
                                <svg class="faq-arrow h-5 w-5 text-bgray-500 dark:text-bgray-300 transition-transform" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </button>
                            <div class="faq-answer px-4 pb-4 hidden">
                                <p class="text-sm text-bgray-600 dark:text-bgray-50">
                                    Uluslararası marka tescili genellikle Madrid Protokolü kapsamında yapılır. Bu sistem, tek bir başvuru ile birden fazla ülkede marka tescili yapmanıza olanak tanır. Ancak her ülkenin kendi marka yasaları olduğundan, bazı durumlarda doğrudan ilgili ülkede ulusal başvuru yapmak gerekebilir. Yurtdışı tescillerde genellikle önce kendi ülkenizde tescil yapmanız önerilir.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <?php elseif ($_GET['step'] == 2): ?>
            <!-- Marka Tescil Adım 2: Ülke/Bölge Seçimi -->
            <div class="mb-8 flex items-start space-x-6 p-6 bg-bgray-50 dark:bg-darkblack-600 rounded-xl">
                <div class="w-12 h-12 flex-shrink-0 p-2 rounded-lg bg-teal-50">
                    <svg class="w-full h-full text-teal-500" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M12 22C17.5228 22 22 17.5228 22 12C22 6.47715 17.5228 2 12 2C6.47715 2 2 6.47715 2 12C2 17.5228 6.47715 22 12 22Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M2 12H22" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M12 2C14.5013 4.73835 15.9228 8.29203 16 12C15.9228 15.708 14.5013 19.2616 12 22C9.49872 19.2616 8.07725 15.708 8 12C8.07725 8.29203 9.49872 4.73835 12 2V2Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-semibold text-bgray-900 dark:text-white">Marka Tescil Süreci</h3>
                    <p class="text-sm text-bgray-600 dark:text-bgray-50 mt-1">
                        Markanızın korunacağı ülkeleri seçin. Türkiye'deki tescil sadece Türkiye'de geçerlidir; her ülke için ayrı tescil gereklidir. İşinizin faaliyet gösterdiği ülkelerde marka koruması sağlamak için ilgili ülkeleri seçin. Uluslararası tescil için öncelikle kendi ülkenizde (Türkiye, Pakistan, Brezilya vb.) yerel tescil yaptırmanız gerekmektedir.
                    </p>
                    <p class="text-sm text-bgray-600 dark:text-bgray-50 mt-2">
                        Sorularınız veya merak ettikleriniz için <a href="#" class="text-success-500 hover:underline">Sıkça Sorulan Sorular</a> bölümüne bakabilirsiniz.
                    </p>
                </div>
            </div>
            
            <div class="bg-white dark:bg-darkblack-600 rounded-xl shadow-md p-6 mb-6">
                <div class="flex items-center justify-between mb-6">
                    <h3 class="text-lg font-bold text-bgray-900 dark:text-white">
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-success-500 text-white text-xs mr-2">2</span>
                        Adım 2/2: Ülke/Bölge Seçimi
                    </h3>
                </div>
                
                <div class="mb-4">
                    <p class="text-sm text-bgray-600 dark:text-bgray-50 mb-4">
                        Lütfen markanızı tescil etmek istediğiniz bölge veya ülkeleri seçin.
                    </p>
                    
                    <form action="marka-tescil.php?step=2" method="POST">
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-2">Marka Adı:</label>
                            <div class="text-lg font-medium text-bgray-900 dark:text-white px-4 py-3 border border-bgray-200 dark:border-darkblack-400 rounded-lg bg-bgray-50 dark:bg-darkblack-500">
                                <?php echo isset($_SESSION['trademark_form']['name']) ? htmlspecialchars($_SESSION['trademark_form']['name']) : 'Marka adı belirlenmemiş'; ?>
                            </div>
                        </div>
                        
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-2">Başvuru Türü:</label>
                            <div class="flex gap-4">
                                <label class="inline-flex items-center">
                                    <input type="radio" name="application_type" value="individual" class="h-5 w-5 text-success-600 focus:ring-success-500" checked>
                                    <span class="ml-2 text-base text-bgray-900 dark:text-white">Bireysel Başvuru</span>
                                </label>
                                
                                <?php if (isset($_SESSION['selected_company']) && !empty($_SESSION['selected_company']['company_name'])): ?>
                                <label class="inline-flex items-center">
                                    <input type="radio" name="application_type" value="company" class="h-5 w-5 text-success-600 focus:ring-success-500">
                                    <span class="ml-2 text-base text-bgray-900 dark:text-white">Şirket Adına (<?php echo htmlspecialchars($_SESSION['selected_company']['company_name']); ?>)</span>
                                </label>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-8">
                            <?php foreach ($countries as $code => $country): ?>
                            <div class="flex items-center p-4 border border-bgray-200 dark:border-darkblack-400 rounded-lg hover:bg-bgray-50 dark:hover:bg-darkblack-500 transition">
                                <input 
                                    type="checkbox" 
                                    id="country_<?php echo $code; ?>" 
                                    name="countries[]" 
                                    value="<?php echo $code; ?>" 
                                    class="h-5 w-5 rounded border-gray-300 text-success-600 focus:ring-success-500"
                                >
                                <label for="country_<?php echo $code; ?>" class="ml-3 flex items-center cursor-pointer">
                                    <span class="text-lg mr-2"><?php echo $country['flag']; ?></span>
                                    <span class="font-medium text-bgray-900 dark:text-white"><?php echo htmlspecialchars($country['name']); ?></span>
                                </label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <div class="flex flex-col md:flex-row justify-between gap-4">
                            <a href="marka-tescil.php" class="inline-flex items-center justify-center gap-2 px-6 py-3 border border-bgray-300 dark:border-darkblack-400 text-bgray-900 dark:text-white rounded-lg hover:bg-bgray-50 dark:hover:bg-darkblack-500 transition duration-300">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="19" y1="12" x2="5" y2="12"></line>
                                    <polyline points="12 19 5 12 12 5"></polyline>
                                </svg>
                                <span>Geri</span>
                            </a>
                            <button type="submit" name="step2_submit" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-success-500 text-white rounded-lg hover:bg-success-600 transition duration-300">
                                <span>Devam Et</span>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <line x1="5" y1="12" x2="19" y2="12"></line>
                                    <polyline points="12 5 19 12 12 19"></polyline>
                                </svg>
                            </button>
                        </div>
                    </form>
                </div>
                
                <div class="mt-8 bg-blue-50 dark:bg-darkblack-500 p-4 rounded-lg">
                    <div class="flex items-start gap-3">
                        <div class="text-blue-500">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <line x1="12" y1="16" x2="12" y2="12"></line>
                                <line x1="12" y1="8" x2="12.01" y2="8"></line>
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-sm font-semibold text-blue-700 dark:text-blue-400">Ülke Seçimi ve Önemi</h4>
                            <p class="text-xs text-blue-600 dark:text-blue-300 mt-1">
                                Her ülke için ayrı tescil gereklidir. Yurt dışı ülke tescil başvuruları WIPO (World Intellectual Property Organization (Dünya Fikri Mülkiyet Örgütü) aracılığıyla yapılacaktır. WIPO, tek bir başvuru ile birçok ülkede koruma sağlamanızı kolaylaştırır.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Mevcut Marka Tescil Başvuruları -->
            <?php if (!isset($_GET['completed']) && count($applications) > 0): ?>
            <div class="bg-white dark:bg-darkblack-600 rounded-xl shadow-md p-6">
                <h3 class="text-lg font-bold text-bgray-900 dark:text-white mb-6">Mevcut Marka Tescil Başvurularım</h3>
                
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] table-auto">
                        <thead>
                            <tr class="border-b border-bgray-300 dark:border-darkblack-400">
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Başvuru No</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Marka Adı</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Şirket</th>
                                <th class="pb-3 text-center text-sm font-medium text-bgray-600 dark:text-bgray-50">Durum</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Başvuru Tarihi</th>
                                <th class="pb-3 text-right text-sm font-medium text-bgray-600 dark:text-bgray-50">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $statusLabels = [
                                'pending' => ['text' => 'İnceleniyor', 'class' => 'text-blue-500 bg-blue-50'],
                                'in_progress' => ['text' => 'İşleme Alındı', 'class' => 'text-yellow-500 bg-yellow-50'],
                                'approved' => ['text' => 'Onaylandı', 'class' => 'text-green-500 bg-green-50'],
                                'rejected' => ['text' => 'Reddedildi', 'class' => 'text-red-500 bg-red-50']
                            ];
                            
                            foreach ($applications as $app): 
                                $statusInfo = $statusLabels[$app['status']] ?? ['text' => ucfirst($app['status']), 'class' => 'text-gray-500 bg-gray-50'];
                            ?>
                            <tr class="border-b border-bgray-300 last:border-b-0 dark:border-darkblack-400">
                                <td class="py-4 text-base font-medium text-bgray-900 dark:text-white">
                                    #<?php echo $app['id']; ?>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php echo htmlspecialchars($app['trademark_name']); ?>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php echo htmlspecialchars($app['company_name']); ?>
                                </td>
                                <td class="py-4 text-center">
                                    <span class="inline-block rounded-full px-3 py-1 text-xs font-medium <?php echo $statusInfo['class']; ?>">
                                        <?php echo $statusInfo['text']; ?>
                                    </span>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php echo date('d.m.Y', strtotime($app['application_date'])); ?>
                                </td>
                                <td class="py-4 text-right">
                                    <a href="marka-tescil.php?completed=1&id=<?php echo $app['id']; ?>" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded border border-bgray-300 dark:border-darkblack-400 text-sm font-medium text-bgray-700 dark:text-bgray-50 hover:bg-bgray-50 dark:hover:bg-darkblack-500 transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                            <circle cx="12" cy="12" r="3"></circle>
                                        </svg>
                                        Detay</a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<script>
    // DOM yüklendikten sonra çalışacak fonksiyon
    document.addEventListener('DOMContentLoaded', function() {
        // HTML elementinden dark sınıfını kaldır
        document.documentElement.classList.remove('dark');
        
        // Ayrıca gelecekte dark sınıfının eklenmesini engellemek için
        // bir gözlemci (MutationObserver) ekleyebiliriz
        const observer = new MutationObserver(function(mutations) {
            mutations.forEach(function(mutation) {
                if (mutation.attributeName === 'class' && 
                    document.documentElement.classList.contains('dark')) {
                    document.documentElement.classList.remove('dark');
                }
            });
        });
        
        // HTML elementini gözlemlemeye başla
        observer.observe(document.documentElement, { attributes: true });
        
        // SSS Açılıp Kapanma İşlevi
        const faqQuestions = document.querySelectorAll('.faq-question');
        
        faqQuestions.forEach(question => {
            question.addEventListener('click', function() {
                const answer = this.nextElementSibling;
                const arrow = this.querySelector('.faq-arrow');
                
                // Açma/kapama işlemi
                if (answer.classList.contains('hidden')) {
                    answer.classList.remove('hidden');
                    arrow.classList.add('rotate-180');
                } else {
                    answer.classList.add('hidden');
                    arrow.classList.remove('rotate-180');
                }
            });
        });
    });
</script>

<?php include "footer.php"; ?>