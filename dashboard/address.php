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

$companyId = $_SESSION['selected_company_id'];

// Şirket bilgilerini al
$companyQuery = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state 
                FROM company_registrations cr 
                LEFT JOIN company_details cd ON cr.id = cd.registration_id 
                WHERE cr.id = ? AND cr.user_id = ?";

$companyStmt = $conn->prepare($companyQuery);
$companyStmt->bind_param("ii", $companyId, $user_id);
$companyStmt->execute();
$companyResult = $companyStmt->get_result();



$company = $companyResult->fetch_assoc();

// Sanal ofis adreslerini getir (address_type'a göre filtrele)
$addressesQuery = "SELECT * FROM company_addresses 
                  WHERE registration_id = ? 
                  AND address_type IN ('virtual', 'mail_forwarding', 'registered_agent') 
                  ORDER BY is_primary DESC, created_at DESC";
$addressesStmt = $conn->prepare($addressesQuery);
$addressesStmt->bind_param("i", $companyId);
$addressesStmt->execute();
$addressesResult = $addressesStmt->get_result();
$addresses = [];

while ($address = $addressesResult->fetch_assoc()) {
    $addresses[] = $address;
}

// Sayfa başlığı
$pageTitle = "Adreslerim";

// Adres durumunu göstermek için yardımcı fonksiyon
function getAddressStatusBadge($status) {
    $badges = [
        'active' => '<span class="inline-flex items-center rounded-full bg-success-50 px-2.5 py-0.5 text-xs font-medium text-success-700">Aktif</span>',
        'pending' => '<span class="inline-flex items-center rounded-full bg-yellow-50 px-2.5 py-0.5 text-xs font-medium text-yellow-700">Beklemede</span>',
        'expired' => '<span class="inline-flex items-center rounded-full bg-red-50 px-2.5 py-0.5 text-xs font-medium text-red-700">Süresi Doldu</span>',
        'suspended' => '<span class="inline-flex items-center rounded-full bg-gray-50 px-2.5 py-0.5 text-xs font-medium text-gray-700">Askıya Alındı</span>'
    ];
    
    return isset($badges[$status]) ? $badges[$status] : '<span class="inline-flex items-center rounded-full bg-gray-50 px-2.5 py-0.5 text-xs font-medium text-gray-700">Bilinmiyor</span>';
}

// Adres türünü insancıl formatta göstermek için yardımcı fonksiyon
function getAddressTypeLabel($type) {
    $types = [
        'physical' => 'Fiziksel Ofis',
        'business' => 'İş Adresi',
        'virtual' => 'Sanal Ofis',
        'mail_forwarding' => 'Posta Yönlendirme',
        'registered_agent' => 'Kayıtlı Temsilci',
        'mailing' => 'Posta Adresi',
        'billing' => 'Fatura Adresi'
    ];
    
    return isset($types[$type]) ? $types[$type] : ucfirst($type);
}

include "header.php";
?>

<main class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12">
    <div class="2xl:flex 2xl:space-x-[48px]">
        <div class="w-full">
            <!-- Üst Başlık -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-bgray-900 dark:text-white"><?php echo $pageTitle; ?></h2>
                    <p class="text-sm font-medium text-bgray-600 dark:text-bgray-50 mt-1">
                        <?php echo !empty($company['company_name']) ? htmlspecialchars($company['company_name']) : htmlspecialchars($company['first_name'] . ' ' . $company['last_name']); ?> için adres bilgileri
                    </p>
                </div>
            </div>
            
            <!-- Adres Kartları -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-10">
                <?php if (count($addresses) > 0): ?>
                    <?php foreach ($addresses as $address): ?>
                    <div class="bg-white dark:bg-darkblack-600 rounded-xl shadow-sm overflow-hidden border border-gray-100 dark:border-darkblack-400 transition hover:shadow-md">
                        <div class="p-6">
                            <div class="flex justify-between items-start mb-4">
                                <div>
                                    <h3 class="text-lg font-bold text-bgray-900 dark:text-white">
                                        <?php echo getAddressTypeLabel($address['address_type']); ?>
                                    </h3>
                                    <div class="mt-1">
                                        <?php echo getAddressStatusBadge($address['status'] ?? 'active'); ?>
                                        <?php if ($address['is_primary']): ?>
                                        <span class="ml-2 inline-flex items-center rounded-full bg-blue-50 px-2.5 py-0.5 text-xs font-medium text-blue-700">Birincil Adres</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="relative group">
                                    <button class="p-1.5 rounded-full hover:bg-gray-100 dark:hover:bg-darkblack-500">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-gray-500">
                                            <circle cx="12" cy="12" r="1"></circle>
                                            <circle cx="12" cy="5" r="1"></circle>
                                            <circle cx="12" cy="19" r="1"></circle>
                                        </svg>
                                    </button>
                                    <div class="absolute right-0 top-full z-10 mt-1 hidden w-[160px] rounded-lg bg-white py-2 shadow-lg dark:bg-darkblack-500 group-hover:block">
                                        <ul>
                                            <li>
                                                <a href="#" class="flex items-center px-4 py-2 text-sm font-medium text-bgray-600 hover:bg-gray-100 dark:text-bgray-50 dark:hover:bg-darkblack-400">
                                                    <span>Detaylar</span>
                                                </a>
                                            </li>
                                            <li>
                                                <a href="#" class="flex items-center px-4 py-2 text-sm font-medium text-bgray-600 hover:bg-gray-100 dark:text-bgray-50 dark:hover:bg-darkblack-400">
                                                    <span>Posta Geçmişi</span>
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-4">
                                <p class="text-sm text-bgray-600 dark:text-bgray-50 mb-2">
                                    <?php echo htmlspecialchars($address['street']); ?><br>
                                    <?php if (!empty($address['street2'])): ?>
                                    <?php echo htmlspecialchars($address['street2']); ?><br>
                                    <?php endif; ?>
                                    <?php echo htmlspecialchars($address['city'] . ', ' . $address['state'] . ' ' . $address['zip_code']); ?><br>
                                    <?php echo htmlspecialchars($address['country']); ?>
                                </p>
                            </div>
                            
                            <?php 
                            // Abonelik bitiş tarihini hesapla (eğer mevcutsa)
                            $expiryDate = isset($address['expiry_date']) ? new DateTime($address['expiry_date']) : null;
                            $today = new DateTime();
                            $daysLeft = $expiryDate ? $today->diff($expiryDate)->days : 0;
                            $isExpired = $expiryDate ? $today > $expiryDate : false;
                            
                            // İlerleme yüzdesini hesapla (eğer mevcutsa)
                            if ($expiryDate) {
                                $subscriptionStart = new DateTime($address['created_at']);
                                $totalDays = $subscriptionStart->diff($expiryDate)->days;
                                $daysUsed = $totalDays - $daysLeft;
                                $progressPercentage = $isExpired ? 100 : min(100, max(0, ($daysUsed / $totalDays) * 100));
                            } else {
                                $progressPercentage = 0;
                            }
                            ?>
                            
                            <?php if ($expiryDate): ?>
                            <div class="mb-3">
                                <div class="flex justify-between text-xs mb-1">
                                    <span class="text-bgray-600 dark:text-bgray-300">Abonelik Durumu</span>
                                    <span class="text-bgray-900 dark:text-white font-medium">
                                        <?php echo $isExpired ? 'Süresi Doldu' : $daysLeft . ' gün kaldı'; ?>
                                    </span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-1.5 dark:bg-darkblack-500">
                                    <div class="bg-<?php echo $isExpired ? 'red' : ($daysLeft < 30 ? 'yellow' : 'success'); ?>-500 h-1.5 rounded-full" style="width: <?php echo $progressPercentage; ?>%"></div>
                                </div>
                            </div>
                            
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-bgray-600 dark:text-bgray-300">
                                    <?php echo date('d.m.Y', strtotime($address['expiry_date'])); ?> tarihinde sona erecek
                                </span>
                                <span class="text-bgray-900 dark:text-white font-medium">
                                    $<?php echo isset($address['price']) ? number_format($address['price'], 2) : '0.00'; ?>/yıl
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="bg-gray-50 dark:bg-darkblack-500 p-4 flex justify-between items-center">
                            <div>
                                <?php if (isset($address['status']) && $address['status'] === 'active'): ?>
                                <div class="flex space-x-2">
                                    <span class="w-2 h-2 bg-success-500 rounded-full mt-1.5"></span>
                                    <div>
                                        <p class="text-xs text-bgray-600 dark:text-bgray-300">Posta alabilir</p>
                                        <p class="text-sm font-medium text-bgray-900 dark:text-white">Son posta: <?php echo isset($address['last_mail_date']) && !empty($address['last_mail_date']) ? date('d.m.Y', strtotime($address['last_mail_date'])) : 'Hiç'; ?></p>
                                    </div>
                                </div>
                                <?php else: ?>
                                <div class="flex space-x-2">
                                    <span class="w-2 h-2 bg-red-500 rounded-full mt-1.5"></span>
                                    <div>
                                        <p class="text-xs text-bgray-600 dark:text-bgray-300">Posta alamaz</p>
                                        <p class="text-sm font-medium text-bgray-900 dark:text-white">Lütfen destek ekibiyle iletişime geçin</p>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                            <a href="#" class="text-success-600 hover:text-success-700 text-sm font-medium">Detaylar</a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                <!-- Adres Yok Bilgisi -->
                <div class="col-span-full bg-white dark:bg-darkblack-600 rounded-xl shadow-sm p-8 text-center">
                    <div class="mx-auto w-16 h-16 bg-gray-100 dark:bg-darkblack-500 rounded-full flex items-center justify-center mb-4">
                        <svg xmlns="http://www.w3.org/2000/svg" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" class="text-gray-500 dark:text-gray-400">
                            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-medium text-bgray-900 dark:text-white mb-2">Henüz Bir Adresiniz Yok</h3>
                    <p class="text-bgray-600 dark:text-bgray-300 max-w-md mx-auto mb-6">
                        Şirketiniz için adres bilgisi bulunmamaktadır. Adres hizmeti almak için lütfen müşteri temsilcinizle iletişime geçin.
                    </p>
                    <a href="mailto:destek@amerikadasirket.com" class="inline-flex items-center px-4 py-2 bg-success-500 text-white rounded-lg hover:bg-success-600 transition">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-2">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                            <polyline points="22,6 12,13 2,6"></polyline>
                        </svg>
                        Destek Ekibine Ulaşın
                    </a>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Adresle İlgili SSS -->
            <div class="bg-white dark:bg-darkblack-600 rounded-xl shadow-sm p-6 mb-10">
                <h3 class="text-xl font-bold text-bgray-900 dark:text-white mb-6">Sık Sorulan Sorular</h3>
                
                <div class="space-y-4">
                    <div class="border-b border-gray-200 dark:border-darkblack-400 pb-4">
                        <button type="button" class="faq-question w-full flex justify-between items-center text-left py-2 cursor-pointer">
                            <span class="text-bgray-900 dark:text-white font-medium">Adresime gelen postaları nasıl takip edebilirim?</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="faq-arrow text-gray-500 transition-transform duration-200">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>
                        <div class=" hidden mt-3 pb-2">
                            <p class="text-bgray-600 hidden dark:text-bgray-300 text-sm">
                                Adresinize gelen postalar, "Detaylar" bölümündeki "Posta Geçmişi" sayfasında listelenmektedir. Postalar taranıp dijital olarak size iletilir. Fiziksel posta yönlendirme hizmetiniz varsa, gönderim detaylarını da bu sayfadan takip edebilirsiniz.
                            </p>
                        </div>
                    </div>
                    
                    <div class="border-b border-gray-200 dark:border-darkblack-400 pb-4">
                        <button type="button" class="faq-question w-full flex justify-between items-center text-left py-2 cursor-pointer">
                            <span class="text-bgray-900 dark:text-white font-medium">Adres bilgilerimi resmi kurumlara verebilir miyim?</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="faq-arrow text-gray-500 transition-transform duration-200">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>
                        <div class=" hidden mt-3 pb-2">
                            <p class="text-bgray-600 dark:text-bgray-300 text-sm">
                                Evet, size sağlanan adres bilgileri şirketinizin resmi adresi olarak kullanılabilir. Bu adresi banka hesaplarında, devlet kurumlarında ve diğer resmi belgelerde kullanabilirsiniz. Ayrıca size adres doğrulama belgesi de sağlanmaktadır.
                            </p>
                        </div>
                    </div>
                    
                    <div class="border-b border-gray-200 dark:border-darkblack-400 pb-4">
                        <button type="button" class="faq-question w-full flex justify-between items-center text-left py-2 cursor-pointer">
                            <span class="text-bgray-900 dark:text-white font-medium">Adresime gelen resmi bildirimler nasıl işlem görür?</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="faq-arrow text-gray-500 transition-transform duration-200">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>
                        <div class="  mt-3 pb-2">
                            <p class="text-bgray-600 hidden dark:text-bgray-300 text-sm">
                                Adresinize gelen resmi bildirimler (vergi bildirimleri, yasal tebligatlar vb.) öncelikli olarak işleme alınır. Bu tür önemli belgeler en kısa sürede taranıp size iletilir ve aynı zamanda acil bildirim olarak sisteme kaydedilir.
                            </p>
                        </div>
                    </div>
                    
                    <div class="pb-2">
                        <button type="button" class="faq-question w-full flex justify-between items-center text-left py-2 cursor-pointer">
                            <span class="text-bgray-900 dark:text-white font-medium">Adresime kargo gönderimi yapılabilir mi?</span>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="faq-arrow text-gray-500 transition-transform duration-200">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>
                        <div class="  mt-3 pb-2">
                            <p class="text-bgray-600 hidden dark:text-bgray-300 text-sm">
                                Evet, adresinize kargo gönderimi yapılabilir. Ancak büyük paketler için ek ücret alınabilir. Gelen kargolar hakkında bilgilendirilirsiniz ve talep etmeniz durumunda size veya belirttiğiniz adrese yönlendirilebilir.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- İletişim Bilgileri -->
            <div class="bg-white dark:bg-darkblack-600 rounded-xl shadow-sm p-6 mb-10">
                <h3 class="text-xl font-bold text-bgray-900 dark:text-white mb-6">İletişim ve Destek</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="flex">
                        <div class="flex-shrink-0 mr-4">
                            <div class="w-12 h-12 bg-success-100 dark:bg-success-900/20 rounded-full flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-success-600 dark:text-success-500">
                                    <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <h4 class="text-bgray-900 dark:text-white font-medium mb-1">Telefon Desteği</h4>
                            <p class="text-bgray-600 dark:text-bgray-300 text-sm mb-2">Hafta içi 09:00 - 18:00 saatleri arasında</p>
                            <a href="tel:+908505555555" class="text-success-600 hover:text-success-700 font-medium">+90 850 555 55 55</a>
                        </div>
                    </div>
                    
                    <div class="flex">
                        <div class="flex-shrink-0 mr-4">
                            <div class="w-12 h-12 bg-success-100 dark:bg-success-900/20 rounded-full flex items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-success-600 dark:text-success-500">
                                    <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                    <polyline points="22,6 12,13 2,6"></polyline>
                                </svg>
                            </div>
                        </div>
                        <div>
                            <h4 class="text-bgray-900 dark:text-white font-medium mb-1">E-posta Desteği</h4>
                            <p class="text-bgray-600 dark:text-bgray-300 text-sm mb-2">24 saat içinde yanıt verilir</p>
                            <a href="mailto:destek@amerikadasirket.com" class="text-success-600 hover:text-success-700 font-medium">destek@amerikadasirket.com</a>
                        </div>
                    </div>
                </div>
            </div>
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

<!-- JavaScript -->
<script>
// Sayfa yüklendikten sonra çalışacak fonksiyon
window.onload = function() {
  console.log('Sayfa tamamen yüklendi');
  
  // Tüm SSS butonlarını seç
  var faqQuestions = document.querySelectorAll('.faq-question');
  console.log('Bulunan SSS öğeleri:', faqQuestions.length);
  
  // Her bir SSS düğmesine tıklama işlevi ekle
  for (var i = 0; i < faqQuestions.length; i++) {
    faqQuestions[i].onclick = function() {
      // Tıklanan düğmenin yanındaki cevap bölümü
      var answer = this.nextElementSibling;
      // Düğmedeki ok simgesi
      var arrow = this.querySelector('.faq-arrow');
      
      console.log('SSS tıklandı, cevap:', answer);
      
      // Cevap görünür değilse göster, görünürse gizle
      if (answer.classList.contains('hidden')) {
        answer.classList.remove('hidden');
        arrow.classList.add('rotate-180');
      } else {
        answer.classList.add('hidden');
        arrow.classList.remove('rotate-180');
      }
    };
  }
  
  // SSS bölümünü görünür hale getirmek için manuel olarak ilk soruyu aç
  // Bu sadece test amaçlıdır, canlı sitede kaldırabilirsiniz
  if (faqQuestions.length > 0) {
    console.log('Test için ilk soru açılıyor...');
    var firstAnswer = faqQuestions[0].nextElementSibling;
    var firstArrow = faqQuestions[0].querySelector('.faq-arrow');
    firstAnswer.classList.remove('hidden');
    firstArrow.classList.add('rotate-180');
  }
};
</script>

<?php include "footer.php"; ?>
<?php include "script.php"; ?>