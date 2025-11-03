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

// Kullanıcı detaylarını veritabanından çek
$userQuery = "SELECT * FROM users WHERE id = ?";
$userStmt = $conn->prepare($userQuery);
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$userResult = $userStmt->get_result();
$user = $userResult->fetch_assoc();

// Şirket ID kontrolü
$companyId = isset($_SESSION['selected_company_id']) ? $_SESSION['selected_company_id'] : 0;

// Şirket bilgilerini al
$companyInfo = null;
if ($companyId > 0) {
    $companyQuery = "SELECT cr.*, cd.company_name, cd.company_type, cd.state, cd.partner_count
                    FROM company_registrations cr 
                    LEFT JOIN company_details cd ON cr.id = cd.registration_id 
                    WHERE cr.id = ? AND cr.user_id = ?";
    
    $companyStmt = $conn->prepare($companyQuery);
    $companyStmt->bind_param("ii", $companyId, $user_id);
    $companyStmt->execute();
    $companyResult = $companyStmt->get_result();
    
    if ($companyResult->num_rows > 0) {
        $companyInfo = $companyResult->fetch_assoc();
    }

    // Şirket adres bilgilerini al
    // Eğer bu tablo yoksa veritabanında oluşturmanız gerekecek
    $addressQuery = "SELECT * FROM company_addresses WHERE registration_id = ? LIMIT 1";
    $addressStmt = $conn->prepare($addressQuery);
    $addressStmt->bind_param("i", $companyId);
    $addressStmt->execute();
    $addressResult = $addressStmt->get_result();
    
    if ($addressResult && $addressResult->num_rows > 0) {
        $companyAddress = $addressResult->fetch_assoc();
    } else {
        $companyAddress = null;
    }
}

// Kullanıcının tüm şirketlerini getir
$userCompaniesQuery = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state 
                      FROM company_registrations cr 
                      LEFT JOIN company_details cd ON cr.id = cd.registration_id 
                      WHERE cr.user_id = ?";

$userCompaniesStmt = $conn->prepare($userCompaniesQuery);
$userCompaniesStmt->bind_param("i", $user_id);
$userCompaniesStmt->execute();
$userCompaniesResult = $userCompaniesStmt->get_result();
$userCompanies = [];

while ($row = $userCompaniesResult->fetch_assoc()) {
    $userCompanies[] = $row;
}

// Şirket belgeleri
$documents = [];
if ($companyId > 0) {
    $documentsQuery = "SELECT * FROM company_documents WHERE registration_id = ? ORDER BY created_at DESC";
    $documentsStmt = $conn->prepare($documentsQuery);
    $documentsStmt->bind_param("i", $companyId);
    $documentsStmt->execute();
    $documentsResult = $documentsStmt->get_result();
    
    while ($doc = $documentsResult->fetch_assoc()) {
        $documents[] = $doc;
    }
}

// Profil güncelleme mesajları
$updateMessage = '';
$updateError = '';

// Profil güncelleme işlemi
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $firstName = $_POST['first_name'];
    $lastName = $_POST['last_name'];
    $email = $_POST['email'];
    $phone = $_POST['phone'];
    $address = $_POST['address'];
    $city = $_POST['city'];
    $state = $_POST['state'];
    $country = $_POST['country'];
    $zipCode = $_POST['zip_code'];
    
    // E-posta zaten kullanılıyor mu kontrol et (eğer değiştiyse)
    if ($email !== $user['email']) {
        $checkEmailQuery = "SELECT id FROM users WHERE email = ? AND id != ?";
        $checkEmailStmt = $conn->prepare($checkEmailQuery);
        $checkEmailStmt->bind_param("si", $email, $user_id);
        $checkEmailStmt->execute();
        $checkEmailResult = $checkEmailStmt->get_result();
        
        if ($checkEmailResult->num_rows > 0) {
            $updateError = "Bu e-posta adresi zaten kullanılıyor.";
        }
    }
    
    // Hata yoksa güncelleme yap
    if (empty($updateError)) {
        $updateQuery = "UPDATE users SET first_name = ?, last_name = ?, email = ?, 
                       phone = ?, address = ?, city = ?, state = ?, country = ?, zip_code = ? 
                       WHERE id = ?";
        
        $updateStmt = $conn->prepare($updateQuery);
        $updateStmt->bind_param("sssssssssi", $firstName, $lastName, $email, $phone, $address, $city, $state, $country, $zipCode, $user_id);
        
        if ($updateStmt->execute()) {
            // Session verilerini güncelle
            $_SESSION['user_name'] = $firstName . ' ' . $lastName;
            
            // Kullanıcı bilgilerini yeniden yükle
            $userStmt->execute();
            $userResult = $userStmt->get_result();
            $user = $userResult->fetch_assoc();
            
            $updateMessage = "Profil bilgileriniz başarıyla güncellendi.";
        } else {
            $updateError = "Profil güncellenirken bir hata oluştu: " . $conn->error;
        }
    }
}

// Şirket bilgisi güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_company'])) {
    $companyName = $_POST['company_name'];
    
    if ($companyId > 0) {
        $updateCompanyQuery = "UPDATE company_details SET company_name = ? WHERE registration_id = ?";
        $updateCompanyStmt = $conn->prepare($updateCompanyQuery);
        $updateCompanyStmt->bind_param("si", $companyName, $companyId);
        
        if ($updateCompanyStmt->execute()) {
            // Şirket bilgilerini yeniden yükle
            $companyStmt->execute();
            $companyResult = $companyStmt->get_result();
            if ($companyResult->num_rows > 0) {
                $companyInfo = $companyResult->fetch_assoc();
            }
            
            // Session'daki şirket adını güncelle
            if (isset($_SESSION['selected_company'])) {
                $_SESSION['selected_company']['company_name'] = $companyName;
            }
            
            $updateMessage = "Şirket bilgileri başarıyla güncellendi.";
        } else {
            $updateError = "Şirket bilgileri güncellenirken bir hata oluştu: " . $conn->error;
        }
    }
}

// Şirket adresi ekleme/güncelleme
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_address'])) {
    $street = $_POST['street'];
    $street2 = $_POST['street2'];
    $city = $_POST['address_city'];
    $state = $_POST['address_state'];
    $zipCode = $_POST['address_zip'];
    $country = $_POST['address_country'];
    $addressType = $_POST['address_type'];
    
    // Adres zaten var mı kontrol et
    $checkAddressQuery = "SELECT id FROM company_addresses WHERE registration_id = ?";
    $checkAddressStmt = $conn->prepare($checkAddressQuery);
    $checkAddressStmt->bind_param("i", $companyId);
    $checkAddressStmt->execute();
    $checkAddressResult = $checkAddressStmt->get_result();
    
    if ($checkAddressResult->num_rows > 0) {
        // Adresi güncelle
        $address = $checkAddressResult->fetch_assoc();
        $updateAddressQuery = "UPDATE company_addresses SET street = ?, street2 = ?, city = ?, state = ?, 
                              zip_code = ?, country = ?, address_type = ? WHERE id = ?";
        
        $updateAddressStmt = $conn->prepare($updateAddressQuery);
        $updateAddressStmt->bind_param("sssssssi", $street, $street2, $city, $state, $zipCode, $country, $addressType, $address['id']);
        
        if ($updateAddressStmt->execute()) {
            $updateMessage = "Şirket adresi başarıyla güncellendi.";
            
            // Adres bilgilerini yeniden yükle
            $addressStmt->execute();
            $addressResult = $addressStmt->get_result();
            if ($addressResult->num_rows > 0) {
                $companyAddress = $addressResult->fetch_assoc();
            }
        } else {
            $updateError = "Adres güncellenirken bir hata oluştu: " . $conn->error;
        }
    } else {
        // Yeni adres ekle
        $insertAddressQuery = "INSERT INTO company_addresses (registration_id, street, street2, city, state, zip_code, country, address_type, created_at) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())";
        
        $insertAddressStmt = $conn->prepare($insertAddressQuery);
        $insertAddressStmt->bind_param("isssssss", $companyId, $street, $street2, $city, $state, $zipCode, $country, $addressType);
        
        if ($insertAddressStmt->execute()) {
            $updateMessage = "Şirket adresi başarıyla eklendi.";
            
            // Adres bilgilerini yeniden yükle
            $addressStmt->execute();
            $addressResult = $addressStmt->get_result();
            if ($addressResult->num_rows > 0) {
                $companyAddress = $addressResult->fetch_assoc();
            }
        } else {
            $updateError = "Adres eklenirken bir hata oluştu: " . $conn->error;
        }
    }
}

// Sayfa başlığı
$pageTitle = "Profil Yönetimi";

// Eyalet listesi
$states = [
    'AL' => 'Alabama', 'AK' => 'Alaska', 'AZ' => 'Arizona', 'AR' => 'Arkansas', 'CA' => 'California',
    'CO' => 'Colorado', 'CT' => 'Connecticut', 'DE' => 'Delaware', 'FL' => 'Florida', 'GA' => 'Georgia',
    'HI' => 'Hawaii', 'ID' => 'Idaho', 'IL' => 'Illinois', 'IN' => 'Indiana', 'IA' => 'Iowa',
    'KS' => 'Kansas', 'KY' => 'Kentucky', 'LA' => 'Louisiana', 'ME' => 'Maine', 'MD' => 'Maryland',
    'MA' => 'Massachusetts', 'MI' => 'Michigan', 'MN' => 'Minnesota', 'MS' => 'Mississippi', 'MO' => 'Missouri',
    'MT' => 'Montana', 'NE' => 'Nebraska', 'NV' => 'Nevada', 'NH' => 'New Hampshire', 'NJ' => 'New Jersey',
    'NM' => 'New Mexico', 'NY' => 'New York', 'NC' => 'North Carolina', 'ND' => 'North Dakota', 'OH' => 'Ohio',
    'OK' => 'Oklahoma', 'OR' => 'Oregon', 'PA' => 'Pennsylvania', 'RI' => 'Rhode Island', 'SC' => 'South Carolina',
    'SD' => 'South Dakota', 'TN' => 'Tennessee', 'TX' => 'Texas', 'UT' => 'Utah', 'VT' => 'Vermont',
    'VA' => 'Virginia', 'WA' => 'Washington', 'WV' => 'West Virginia', 'WI' => 'Wisconsin', 'WY' => 'Wyoming',
    'DC' => 'District of Columbia'
];

// Ülke listesi (en çok kullanılanlar)
$countries = [
    'US' => 'Amerika Birleşik Devletleri',
    'TR' => 'Türkiye',
    'GB' => 'Birleşik Krallık',
    'CA' => 'Kanada',
    'AU' => 'Avustralya',
    'DE' => 'Almanya',
    'FR' => 'Fransa',
    'IT' => 'İtalya',
    'ES' => 'İspanya',
    'NL' => 'Hollanda',
    'CH' => 'İsviçre'
];

include "header.php";
?>

<main class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12">
    <div class="2xl:flex 2xl:space-x-[48px]">
        <div class="w-full">
            <!-- Üst Başlık -->
            <div class="mb-6">
                <h2 class="text-2xl font-bold text-bgray-900 dark:text-white"><?php echo $pageTitle; ?></h2>
                <p class="text-sm font-medium text-bgray-600 dark:text-bgray-50 mt-1">Kişisel bilgilerinizi ve şirket detaylarınızı buradan yönetebilirsiniz.</p>
            </div>
            
            <!-- Başarılı/Hata Mesajları -->
            <?php if (!empty($updateMessage)): ?>
            <div class="mb-6 bg-success-50 border border-success-200 text-success-700 px-4 py-3 rounded">
                <p><?php echo $updateMessage; ?></p>
            </div>
            <?php endif; ?>
            
            <?php if (!empty($updateError)): ?>
            <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
                <p><?php echo $updateError; ?></p>
            </div>
            <?php endif; ?>
            
            <!-- Profil Kartları -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Profil Bilgileri Kartı -->
                <div class="lg:col-span-1">
                    <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-5">
                            <h3 class="text-lg font-bold text-bgray-900 dark:text-white">Kişisel Bilgiler</h3>
                            <button id="editProfileBtn" class="flex items-center gap-2 text-sm font-medium text-success-500 mt-2 sm:mt-0">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                </svg>
                                <span>Düzenle</span>
                            </button>
                        </div>
                        
                        <!-- Profile View Mode -->
                        <div id="profileView">
                            <div class="flex flex-col md:flex-row gap-4 md:gap-8 mb-4">
                                <div class="flex-1">
                                    <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Ad Soyad</p>
                                    <p class="text-base font-medium text-bgray-900 dark:text-white">
                                        <?php echo htmlspecialchars($user['first_name'] . ' ' . $user['last_name']); ?>
                                    </p>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">E-posta</p>
                                    <p class="text-base font-medium text-bgray-900 dark:text-white">
                                        <?php echo htmlspecialchars($user['email']); ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="flex flex-col md:flex-row gap-4 md:gap-8 mb-4">
                                <div class="flex-1">
                                    <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Telefon</p>
                                    <p class="text-base font-medium text-bgray-900 dark:text-white">
                                        <?php echo !empty($user['phone']) ? htmlspecialchars($user['phone']) : '-'; ?>
                                    </p>
                                </div>
                                <div class="flex-1">
                                    <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Ülke</p>
                                    <p class="text-base font-medium text-bgray-900 dark:text-white">
                                        <?php echo !empty($user['country']) ? htmlspecialchars($user['country']) : '-'; ?>
                                    </p>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Adres</p>
                                <p class="text-base font-medium text-bgray-900 dark:text-white">
                                    <?php echo !empty($user['address']) ? htmlspecialchars($user['address']) : '-'; ?>
                                    <?php if (!empty($user['city']) || !empty($user['state']) || !empty($user['zip_code'])): ?>
                                    <br>
                                    <?php 
                                    $addressParts = [];
                                    if (!empty($user['city'])) $addressParts[] = htmlspecialchars($user['city']);
                                    if (!empty($user['state'])) $addressParts[] = htmlspecialchars($user['state']);
                                    if (!empty($user['zip_code'])) $addressParts[] = htmlspecialchars($user['zip_code']);
                                    echo implode(', ', $addressParts);
                                    ?>
                                    <?php endif; ?>
                                </p>
                            </div>
                            
                            <div>
                                <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Üyelik Durumu</p>
                                <p class="text-base font-medium text-bgray-900 dark:text-white">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-success-100 text-success-800">
                                        <?php echo $user['status'] === 'active' ? 'Aktif' : 'Beklemede'; ?>
                                    </span>
                                    <span class="text-sm text-bgray-500 dark:text-bgray-400 ml-2">
                                        Üyelik tarihi: <?php echo date('d.m.Y', strtotime($user['created_at'])); ?>
                                    </span>
                                </p>
                            </div>
                        </div>
                        
                        <!-- Profile Edit Mode -->
                        <div id="profileEdit" class="hidden">
                            <form action="profile.php" method="POST">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label for="first_name" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Ad *</label>
                                        <input type="text" id="first_name" name="first_name" value="<?php echo htmlspecialchars($user['first_name']); ?>" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                                    </div>
                                    <div>
                                        <label for="last_name" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Soyad *</label>
                                        <input type="text" id="last_name" name="last_name" value="<?php echo htmlspecialchars($user['last_name']); ?>" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                                    </div>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                    <div>
                                        <label for="email" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">E-posta *</label>
                                        <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                                    </div>
                                    <div>
                                        <label for="phone" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Telefon</label>
                                        <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="address" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Adres</label>
                                    <textarea id="address" name="address" rows="2" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white"><?php echo htmlspecialchars($user['address']); ?></textarea>
                                </div>
                                
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                                    <div>
                                        <label for="city" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Şehir</label>
                                        <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($user['city']); ?>" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                                    </div>
                                    <div>
                                        <label for="state" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Eyalet/Bölge</label>
                                        <input type="text" id="state" name="state" value="<?php echo htmlspecialchars($user['state']); ?>" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                                    </div>
                                    <div>
                                        <label for="zip_code" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Posta Kodu</label>
                                        <input type="text" id="zip_code" name="zip_code" value="<?php echo htmlspecialchars($user['zip_code']); ?>" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                                    </div>
                                </div>
                                
                                <div class="mb-4">
                                    <label for="country" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Ülke</label>
                                    <select id="country" name="country" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                                        <option value="">Ülke seçin</option>
                                        <?php foreach ($countries as $code => $countryName): ?>
                                            <option value="<?php echo $code; ?>" <?php echo ($user['country'] === $code) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($countryName); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="flex justify-end space-x-4 mt-6">
                                    <button type="button" id="cancelProfileEdit" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-success-500 dark:bg-darkblack-500 dark:text-white dark:border-darkblack-400 dark:hover:bg-darkblack-400">
                                        İptal
                                    </button>
                                    <button type="submit" name="update_profile" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-success-500 hover:bg-success-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-success-500">
                                        Kaydet
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <!-- Hesap Ayarları Kartı -->
            
            </div>
            
            <!-- Şirket Bilgileri Kartı -->
            <?php if ($companyInfo): ?>
            <div class="mt-6 rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-5">
                    <h3 class="text-lg font-bold text-bgray-900 dark:text-white">Şirket Bilgileri</h3>
                    <button id="editCompanyBtn" class="flex items-center gap-2 text-sm font-medium text-success-500 mt-2 sm:mt-0">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                        <span>Düzenle</span>
                    </button>
                </div>
                
                <!-- Company View Mode -->
                <div id="companyView">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-8 mb-4">
                        <div>
                            <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Şirket Adı</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">
                                <?php echo !empty($companyInfo['company_name']) ? htmlspecialchars($companyInfo['company_name']) : 'Belirtilmedi'; ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Şirket Türü</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">
                                <?php 
                                $companyTypes = [
                                    'llc' => 'LLC (Limited Liability Company)',
                                    'c-corp' => 'C Corporation',
                                    'other' => 'Diğer'
                                ];
                                echo isset($companyTypes[$companyInfo['company_type']]) ? $companyTypes[$companyInfo['company_type']] : ucfirst($companyInfo['company_type']); 
                                ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 md:gap-8 mb-4">
                        <div>
                            <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Eyalet</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">
                                <?php 
                                $companyStates = [
                                    'delaware' => 'Delaware',
                                    'wyoming' => 'Wyoming',
                                    'nevada' => 'Nevada',
                                    'california' => 'California',
                                    'new_york' => 'New York'
                                ];
                                echo isset($companyStates[$companyInfo['state']]) ? $companyStates[$companyInfo['state']] : ucfirst($companyInfo['state']); 
                                ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Ortak Sayısı</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">
                                <?php echo !empty($companyInfo['partner_count']) ? $companyInfo['partner_count'] : '1'; ?>
                            </p>
                        </div>
                    </div>
                    
                    <div>
                        <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Şirket Kayıt Tarihi</p>
                        <p class="text-base font-medium text-bgray-900 dark:text-white">
                            <?php echo date('d.m.Y', strtotime($companyInfo['created_at'])); ?>
                        </p>
                    </div>
                </div>
                
                <!-- Company Edit Mode -->
                <div id="companyEdit" class="hidden">
                    <form action="profile.php" method="POST">
                        <div class="mb-4">
                            <label for="company_name" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Şirket Adı</label>
                            <input type="text" id="company_name" name="company_name" value="<?php echo htmlspecialchars($companyInfo['company_name']); ?>" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label for="company_type" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Şirket Türü</label>
                                <select id="company_type" name="company_type" disabled class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white bg-bgray-100 dark:bg-darkblack-400 cursor-not-allowed">
                                    <?php foreach ($companyTypes as $key => $label): ?>
                                        <option value="<?php echo $key; ?>" <?php echo ($companyInfo['company_type'] === $key) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="text-xs text-bgray-500 dark:text-bgray-400 mt-1">Şirket türü değiştirilemez. Destek ekibiyle iletişime geçin.</p>
                            </div>
                            <div>
                                <label for="company_state" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Eyalet</label>
                                <select id="company_state" name="company_state" disabled class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white bg-bgray-100 dark:bg-darkblack-400 cursor-not-allowed">
                                    <?php foreach ($companyStates as $key => $label): ?>
                                        <option value="<?php echo $key; ?>" <?php echo ($companyInfo['state'] === $key) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($label); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <p class="text-xs text-bgray-500 dark:text-bgray-400 mt-1">Eyalet değiştirilemez. Destek ekibiyle iletişime geçin.</p>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-4 mt-6">
                            <button type="button" id="cancelCompanyEdit" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-success-500 dark:bg-darkblack-500 dark:text-white dark:border-darkblack-400 dark:hover:bg-darkblack-400">
                                İptal
                            </button>
                            <button type="submit" name="update_company" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-success-500 hover:bg-success-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-success-500">
                                Kaydet
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Şirket Adresi Kartı -->
            <?php if ($companyInfo): ?>
            <div class="mt-6 rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-5">
                    <h3 class="text-lg font-bold text-bgray-900 dark:text-white">Şirket Adresi</h3>
                    <button id="editAddressBtn" class="flex items-center gap-2 text-sm font-medium text-success-500 mt-2 sm:mt-0">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                        </svg>
                        <span><?php echo isset($companyAddress) ? 'Düzenle' : 'Adres Ekle'; ?></span>
                    </button>
                </div>
                
                <!-- Address View Mode -->
                <div id="addressView">
                    <?php if (isset($companyAddress)): ?>
                    <div class="mb-4">
                        <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Adres Tipi</p>
                        <p class="text-base font-medium text-bgray-900 dark:text-white">
                            <?php 
                            $addressTypes = [
                                'business' => 'İş Adresi',
                                'registered_agent' => 'Kayıtlı Temsilci Adresi',
                                'mailing' => 'Posta Adresi',
                                'billing' => 'Fatura Adresi'
                            ];
                            echo isset($addressTypes[$companyAddress['address_type']]) ? $addressTypes[$companyAddress['address_type']] : ucfirst($companyAddress['address_type']); 
                            ?>
                        </p>
                    </div>
                    
                    <div class="mb-4">
                        <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Adres</p>
                        <p class="text-base font-medium text-bgray-900 dark:text-white">
                            <?php echo htmlspecialchars($companyAddress['street']); ?>
                            <?php if (!empty($companyAddress['street2'])): ?>
                            <br><?php echo htmlspecialchars($companyAddress['street2']); ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Şehir</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">
                                <?php echo htmlspecialchars($companyAddress['city']); ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Eyalet</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">
                                <?php echo htmlspecialchars($companyAddress['state']); ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Posta Kodu</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">
                                <?php echo htmlspecialchars($companyAddress['zip_code']); ?>
                            </p>
                        </div>
                    </div>
                    
                    <div>
                        <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Ülke</p>
                        <p class="text-base font-medium text-bgray-900 dark:text-white">
                            <?php echo htmlspecialchars($companyAddress['country']); ?>
                        </p>
                    </div>
                    <?php else: ?>
                    <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-yellow-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm text-yellow-700">
                                    Henüz bir şirket adresi eklemediğiniz görülüyor. Şirketinizle ilgili işlemlerde kullanılmak üzere bir adres eklemeniz önerilir.
                                </p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Address Edit Mode -->
                <div id="addressEdit" class="hidden">
                    <form action="profile.php" method="POST">
                        <div class="mb-4">
                            <label for="address_type" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Adres Tipi *</label>
                            <select id="address_type" name="address_type" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                                <?php foreach ($addressTypes as $key => $label): ?>
                                    <option value="<?php echo $key; ?>" <?php echo (isset($companyAddress) && $companyAddress['address_type'] === $key) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($label); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-4">
                            <label for="street" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Adres Satırı 1 *</label>
                            <input type="text" id="street" name="street" value="<?php echo isset($companyAddress) ? htmlspecialchars($companyAddress['street']) : ''; ?>" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                        </div>
                        
                        <div class="mb-4">
                            <label for="street2" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Adres Satırı 2</label>
                            <input type="text" id="street2" name="street2" value="<?php echo isset($companyAddress) ? htmlspecialchars($companyAddress['street2']) : ''; ?>" class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                        </div>
                        
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                            <div>
                                <label for="address_city" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Şehir *</label>
                                <input type="text" id="address_city" name="address_city" value="<?php echo isset($companyAddress) ? htmlspecialchars($companyAddress['city']) : ''; ?>" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                            </div>
                            <div>
                                <label for="address_state" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Eyalet *</label>
                                <select id="address_state" name="address_state" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                                    <option value="">Eyalet seçin</option>
                                    <?php foreach ($states as $code => $stateName): ?>
                                        <option value="<?php echo $code; ?>" <?php echo (isset($companyAddress) && $companyAddress['state'] === $code) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($stateName); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label for="address_zip" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Posta Kodu *</label>
                                <input type="text" id="address_zip" name="address_zip" value="<?php echo isset($companyAddress) ? htmlspecialchars($companyAddress['zip_code']) : ''; ?>" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label for="address_country" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1">Ülke *</label>
                            <select id="address_country" name="address_country" required class="w-full rounded-lg border border-bgray-200 p-3 text-base focus:border-success-300 focus:ring-0 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white">
                                <option value="">Ülke seçin</option>
                                <?php foreach ($countries as $code => $countryName): ?>
                                    <option value="<?php echo $code; ?>" <?php echo (isset($companyAddress) && $companyAddress['country'] === $code) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($countryName); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="flex justify-end space-x-4 mt-6">
                            <button type="button" id="cancelAddressEdit" class="inline-flex items-center px-4 py-2 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-success-500 dark:bg-darkblack-500 dark:text-white dark:border-darkblack-400 dark:hover:bg-darkblack-400">
                                İptal
                            </button>
                            <button type="submit" name="update_address" class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-success-500 hover:bg-success-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-success-500">
                                Kaydet
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Şirket Belgeleri Kartı -->
            <?php if ($companyInfo && count($documents) > 0): ?>
            <div class="mt-6 rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-5">
                    <h3 class="text-lg font-bold text-bgray-900 dark:text-white">Şirket Belgeleri</h3>
                    <a href="documents.php" class="inline-flex items-center gap-2 text-sm font-medium text-success-500 mt-2 sm:mt-0">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                        <span>Tüm Belgeleri Görüntüle</span>
                    </a>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] table-auto">
                        <thead>
                            <tr class="border-b border-bgray-300 dark:border-darkblack-400">
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Belge Adı</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Belge Türü</th>
                                <th class="pb-3 text-center text-sm font-medium text-bgray-600 dark:text-bgray-50">Durum</th>
                                <th class="pb-3 text-right text-sm font-medium text-bgray-600 dark:text-bgray-50">Yükleme Tarihi</th>
                                <th class="pb-3 text-right text-sm font-medium text-bgray-600 dark:text-bgray-50">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $docTypes = [
                                'identity' => 'Kimlik Belgesi',
                                'address_proof' => 'Adres Kanıtı',
                                'company_formation' => 'Şirket Kuruluş',
                                'tax' => 'Vergi Belgesi',
                                'bank_info' => 'Banka Bilgileri',
                                'other' => 'Diğer'
                            ];
                            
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
                            
                            // Son 5 belgeyi göster
                            $recentDocuments= array_slice($documents, 0, 5);
                            
                            foreach ($recentDocuments as $document): 
                                $docType = isset($docTypes[$document['document_type']]) ? $docTypes[$document['document_type']] : ucfirst($document['document_type']);
                                $statusClass = isset($statusClasses[$document['status']]) ? $statusClasses[$document['status']] : 'bg-gray-50 text-gray-500';
                                $statusLabel = isset($statusLabels[$document['status']]) ? $statusLabels[$document['status']] : ucfirst($document['status']);
                            ?>
                            <tr class="border-b border-bgray-300 last:border-b-0 dark:border-darkblack-400">
                                <td class="py-4 text-base font-medium text-bgray-900 dark:text-white">
                                    <?php echo htmlspecialchars($document['document_name']); ?>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php echo $docType; ?>
                                </td>
                                <td class="py-4 text-center">
                                    <span class="inline-block rounded-full px-3 py-1 text-xs font-medium <?php echo $statusClass; ?>">
                                        <?php echo $statusLabel; ?>
                                    </span>
                                </td>
                                <td class="py-4 text-right text-base text-bgray-600 dark:text-bgray-50">
                                    <?php echo date('d.m.Y', strtotime($document['created_at'])); ?>
                                </td>
                                <td class="py-4 text-right">
                                    <div class="flex justify-end space-x-2">
                                        <a href="<?php echo htmlspecialchars($document['file_path']); ?>" target="_blank" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-bgray-100 hover:bg-bgray-200 dark:bg-darkblack-500 dark:hover:bg-darkblack-400" title="Görüntüle">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-bgray-600 dark:text-bgray-50">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                        </a>
                                        <a href="<?php echo htmlspecialchars($document['file_path']); ?>" download class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-bgray-100 hover:bg-bgray-200 dark:bg-darkblack-500 dark:hover:bg-darkblack-400" title="İndir">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-bgray-600 dark:text-bgray-50">
                                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                <polyline points="7 10 12 15 17 10"></polyline>
                                                <line x1="12" y1="15" x2="12" y2="3"></line>
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <?php if (count($documents) > 5): ?>
                <div class="mt-4 text-center">
                    <a href="documents.php" class="inline-flex items-center px-4 py-2 text-sm font-medium text-success-600 hover:text-success-700">
                        Tüm belgeleri görüntüle (<?php echo count($documents); ?>)
                        <svg xmlns="http://www.w3.org/2000/svg" class="ml-2 h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M12.293 5.293a1 1 0 011.414 0l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd" />
                        </svg>
                    </a>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</main>
<script src="./assets/js/jquery-3.6.0.min.js"></script>
    <script src="./assets/js/aos.js"></script>
    <script src="./assets/js/slick.min.js"></script>
    <script>
      AOS.init();
    </script>
    <script src="./assets/js/quill.min.js"></script>
    <script src="./assets/js/main.js"></script>
    <script src="./assets/js/chart.js"></script>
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
      });
      </script>
<script>
    // DOM elementlerini seç
    const profileViewEl = document.getElementById('profileView');
    const profileEditEl = document.getElementById('profileEdit');
    const editProfileBtn = document.getElementById('editProfileBtn');
    const cancelProfileEditBtn = document.getElementById('cancelProfileEdit');
    
    const companyViewEl = document.getElementById('companyView');
    const companyEditEl = document.getElementById('companyEdit');
    const editCompanyBtn = document.getElementById('editCompanyBtn');
    const cancelCompanyEditBtn = document.getElementById('cancelCompanyEdit');
    
    const addressViewEl = document.getElementById('addressView');
    const addressEditEl = document.getElementById('addressEdit');
    const editAddressBtn = document.getElementById('editAddressBtn');
    const cancelAddressEditBtn = document.getElementById('cancelAddressEdit');
    
    // Profil düzenleme modu
    if (editProfileBtn) {
        editProfileBtn.addEventListener('click', function() {
            profileViewEl.classList.add('hidden');
            profileEditEl.classList.remove('hidden');
        });
    }
    
    if (cancelProfileEditBtn) {
        cancelProfileEditBtn.addEventListener('click', function() {
            profileEditEl.classList.add('hidden');
            profileViewEl.classList.remove('hidden');
        });
    }
    
    // Şirket düzenleme modu
    if (editCompanyBtn) {
        editCompanyBtn.addEventListener('click', function() {
            companyViewEl.classList.add('hidden');
            companyEditEl.classList.remove('hidden');
        });
    }
    
    if (cancelCompanyEditBtn) {
        cancelCompanyEditBtn.addEventListener('click', function() {
            companyEditEl.classList.add('hidden');
            companyViewEl.classList.remove('hidden');
        });
    }
    
    // Adres düzenleme modu
    if (editAddressBtn) {
        editAddressBtn.addEventListener('click', function() {
            addressViewEl.classList.add('hidden');
            addressEditEl.classList.remove('hidden');
        });
    }
    
    if (cancelAddressEditBtn) {
        cancelAddressEditBtn.addEventListener('click', function() {
            addressEditEl.classList.add('hidden');
            addressViewEl.classList.remove('hidden');
        });
    }
</script>

<?php include "footer.php"; ?>

<?php
include "script.php";
?>