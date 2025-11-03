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

// Şirket ID kontrolü
if (!isset($_SESSION['selected_company_id'])) {
    header("Location: index.php?bilgi=yetkiyok");
    exit();
}

$companyId = $_SESSION['selected_company_id'];

// Şirket bilgilerini al
$companyQuery = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state 
                FROM company_registrations cr 
                LEFT JOIN company_details cd ON cr.id = cd.registration_id 
                WHERE cr.id = ? AND cr.user_id = ?";

$companyStmt = $conn->prepare($companyQuery);
$companyStmt->bind_param("ii", $companyId, $_SESSION['user_id']);
$companyStmt->execute();
$companyResult = $companyStmt->get_result();

if ($companyResult->num_rows === 0) {
    // Kullanıcı bu şirkete erişim yetkisine sahip değil veya şirket mevcut değil
    header("Location: index.php?bilgi=yetkiyok");
    exit();
}

$company = $companyResult->fetch_assoc();

// Şirketin hizmet ve ödeme bilgilerini al
$servicesQuery = "SELECT cs.*, cp.id as payment_id, cp.payment_method, cp.amount, cp.currency, cp.status as payment_status, 
                 cp.transaction_id, cp.created_at as payment_date
                 FROM company_services cs
                 LEFT JOIN company_payments cp ON cs.registration_id = cp.registration_id
                 WHERE cs.registration_id = ?";

$servicesStmt = $conn->prepare($servicesQuery);
$servicesStmt->bind_param("i", $companyId);
$servicesStmt->execute();
$servicesResult = $servicesStmt->get_result();
$services = $servicesResult->fetch_assoc();

// Yıllık abonelik başlangıç tarihi (ödeme tarihi)
$subscriptionStartDate = isset($services['payment_date']) ? new DateTime($services['payment_date']) : new DateTime();

// Şu anki tarih
$currentDate = new DateTime();

// Yıllık bitiş tarihi (başlangıç + 1 yıl)
$subscriptionEndDate = clone $subscriptionStartDate;
$subscriptionEndDate->modify('+1 year');

// Kalan gün sayısı
$daysLeft = $currentDate->diff($subscriptionEndDate)->days;
$isSubscriptionActive = $currentDate <= $subscriptionEndDate;

// Kalan süre yüzdesi
$totalDays = 365; // 1 yıl
$daysUsed = $totalDays - $daysLeft;
$percentageLeft = max(0, min(100, ($daysLeft / $totalDays) * 100));

// Abonelik durumu
$subscriptionStatus = "Aktif";
$statusColor = "text-success-500 bg-success-50";

if (!$isSubscriptionActive) {
    $subscriptionStatus = "Süresi Dolmuş";
    $statusColor = "text-red-500 bg-red-50";
} elseif ($daysLeft <= 30) {
    $subscriptionStatus = "Yakında Sona Erecek";
    $statusColor = "text-orange-500 bg-orange-50";
}

// Hizmet paketleri dizisi
$servicePackages = [
    'tax_package' => [
        'title' => 'Vergi Paketi',
        'description' => 'Şirket için gerekli tüm vergi işlemleri ve yıllık beyannameler',
        'price' => 399
    ],
    'itin_service' => [
        'title' => 'ITIN Servisi', 
        'description' => 'Uluslararası Vergi Kimlik Numarası başvurusu',
        'price' => 199
    ],
    'ein_application' => [
        'title' => 'EIN Başvurusu', 
        'description' => 'İşveren Kimlik Numarası başvurusu',
        'price' => 149
    ],
    'express_itin' => [
        'title' => 'Express ITIN', 
        'description' => 'Hızlandırılmış ITIN başvuru süreci',
        'price' => 299
    ],
    'address_package' => [
        'title' => 'Adres Paketi', 
        'description' => 'ABD yasal iş adresi ve posta yönlendirme hizmeti',
        'price' => 299
    ],
    'consulting_service' => [
        'title' => 'Danışmanlık Servisi', 
        'description' => 'Profesyonel iş danışmanlığı (yıllık)',
        'price' => 599
    ],
    'consulting_30_min' => [
        'title' => '30 Dakika Danışmanlık', 
        'description' => 'Tek seferlik 30 dakikalık danışmanlık görüşmesi',
        'price' => 99
    ],
    'accounting_service' => [
        'title' => 'Muhasebe Servisi', 
        'description' => 'Aylık muhasebe ve finansal raporlama',
        'price' => 499
    ],
    'fincen_boi_report' => [
        'title' => 'FinCEN BOI Raporu', 
        'description' => 'Beneficial Ownership Information raporlama',
        'price' => 149
    ],
    'state_report' => [
        'title' => 'Eyalet Raporu', 
        'description' => 'Yıllık eyalet raporu hazırlama ve sunma',
        'price' => 129
    ]
];

// Sayfa başlığı
$pageTitle = !empty($company['company_name']) ? 
             htmlspecialchars($company['company_name']) . ' - Abonelik Yönetimi' : 
             'Şirket Abonelik Yönetimi';

include "header.php";
?>

<main class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12">
    <div class="2xl:flex 2xl:space-x-[48px]">
        <div class="w-full">
            <!-- Üst Başlık -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-bgray-900 dark:text-white"><?php echo $pageTitle; ?></h2>
                    <p class="text-sm font-medium text-bgray-600 dark:text-bgray-50 mt-1">Abonelik durumunuzu ve paketlerinizi buradan takip edebilirsiniz.</p>
                </div>
                <div>
                    <a href="#" class="inline-flex items-center gap-2.5 rounded-lg bg-success-500 py-3 px-6 text-white hover:bg-success-600 transition duration-300">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="8" x2="12" y2="16"></line>
                            <line x1="8" y1="12" x2="16" y2="12"></line>
                        </svg>
                        <span class="text-sm font-semibold">Paket Yükselt</span>
                    </a>
                </div>
            </div>
            
            <!-- Abonelik Durumu Kartı -->
            <div class="mb-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Durum Kartı -->
                <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                    <div class="flex items-center justify-between mb-5">
                        <h3 class="text-lg font-bold text-bgray-900 dark:text-white">Abonelik Durumu</h3>
                        <span class="inline-block rounded-full px-3 py-1 text-sm font-medium <?php echo $statusColor; ?>">
                            <?php echo $subscriptionStatus; ?>
                        </span>
                    </div>
                    <div class="mb-5">
                        <div class="flex justify-between mb-2">
                            <span class="text-sm font-medium text-bgray-600 dark:text-bgray-50">Kalan Süre</span>
                            <span class="text-sm font-medium text-bgray-900 dark:text-white"><?php echo $daysLeft; ?> gün</span>
                        </div>
                        <div class="h-3 w-full overflow-hidden rounded-full bg-bgray-200 dark:bg-darkblack-500">
                            <div class="h-full rounded-full bg-success-300" style="width: <?php echo $percentageLeft; ?>%"></div>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs text-bgray-500 dark:text-bgray-400">Başlangıç Tarihi</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">
                                <?php echo $subscriptionStartDate->format('d.m.Y'); ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-bgray-500 dark:text-bgray-400">Bitiş Tarihi</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">
                                <?php echo $subscriptionEndDate->format('d.m.Y'); ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Ödeme Bilgisi Kartı -->
                <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                    <h3 class="text-lg font-bold text-bgray-900 dark:text-white mb-5">Ödeme Bilgisi</h3>
                    <div class="mb-6">
                        <p class="text-xs text-bgray-500 dark:text-bgray-400 mb-1">Son Ödeme</p>
                        <p class="text-xl font-bold text-bgray-900 dark:text-white">
                            <?php echo isset($services['amount']) ? $services['amount'] . ' ' . $services['currency'] : '0 USD'; ?>
                        </p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-xs text-bgray-500 dark:text-bgray-400">Ödeme Tarihi</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">
                                <?php echo isset($services['payment_date']) ? date('d.m.Y', strtotime($services['payment_date'])) : '-'; ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-bgray-500 dark:text-bgray-400">Ödeme Yöntemi</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">
                                <?php 
                                $paymentMethods = [
                                    'credit_card' => 'Kredi Kartı',
                                    'bank_transfer' => 'Banka Havalesi',
                                    'other' => 'Diğer'
                                ];
                                echo isset($services['payment_method']) && isset($paymentMethods[$services['payment_method']]) ? 
                                     $paymentMethods[$services['payment_method']] : '-'; 
                                ?>
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Sonraki Ödeme Kartı -->
                <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                    <h3 class="text-lg font-bold text-bgray-900 dark:text-white mb-5">Sonraki Ödeme</h3>
                    <div class="mb-6">
                        <p class="text-base font-medium text-bgray-900 dark:text-white">
                            <?php echo $subscriptionEndDate->format('d.m.Y'); ?>
                        </p>
                        <p class="text-xs text-bgray-500 dark:text-bgray-400">
                            <?php echo $daysLeft; ?> gün kaldı
                        </p>
                    </div>
                    <div class="space-y-3">
                        <?php if ($daysLeft <= 30): ?>
                        <a href="#" class="flex w-full items-center justify-center rounded-lg bg-success-500 py-3 px-4 text-sm font-semibold text-white transition hover:bg-success-600">
                            Yenile
                        </a>
                        <?php else: ?>
                        <button disabled class="flex w-full items-center justify-center rounded-lg bg-bgray-200 py-3 px-4 text-sm font-semibold text-bgray-600 dark:bg-darkblack-500 dark:text-bgray-50">
                            Yenileme Zamanı Değil
                        </button>
                        <?php endif; ?>
                        <a href="#" class="flex w-full items-center justify-center rounded-lg border border-bgray-300 py-3 px-4 text-sm font-semibold text-bgray-900 transition hover:bg-bgray-100 dark:border-darkblack-400 dark:text-white dark:hover:bg-darkblack-500">
                            Fatura Görüntüle
                        </a>
                    </div>
                </div>
            </div>
            
            <!-- Abonelik Paketleri -->
            <div class="mb-6 rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                <h3 class="text-lg font-bold text-bgray-900 dark:text-white mb-5">Abonelik Paketleri</h3>
                
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] table-auto">
                        <thead>
                            <tr class="border-b border-bgray-300 dark:border-darkblack-400">
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Paket</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Açıklama</th>
                                <th class="pb-3 text-right text-sm font-medium text-bgray-600 dark:text-bgray-50">Fiyat</th>
                                <th class="pb-3 text-center text-sm font-medium text-bgray-600 dark:text-bgray-50">Durum</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($servicePackages as $key => $package): ?>
                                <?php $isActive = isset($services[$key]) && $services[$key] == 1; ?>
                                <tr class="border-b border-bgray-300 last:border-b-0 dark:border-darkblack-400">
                                    <td class="py-4 text-base font-medium text-bgray-900 dark:text-white">
                                        <?php echo htmlspecialchars($package['title']); ?>
                                    </td>
                                    <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                        <?php echo htmlspecialchars($package['description']); ?>
                                    </td>
                                    <td class="py-4 text-right text-base font-medium text-bgray-900 dark:text-white">
                                        $<?php echo number_format($package['price'], 2); ?>
                                    </td>
                                    <td class="py-4 text-center">
                                        <?php if ($isActive): ?>
                                            <span class="inline-block rounded-full px-3 py-1 text-xs font-medium text-success-500 bg-success-50">
                                                Aktif
                                            </span>
                                        <?php else: ?>
                                            <button class="inline-block rounded-full px-3 py-1 text-xs font-medium text-blue-500 bg-blue-50 hover:bg-blue-100 transition">
                                                Ekle
                                            </button>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Ödeme Geçmişi -->
            <div class="mb-6 rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                <h3 class="text-lg font-bold text-bgray-900 dark:text-white mb-5">Ödeme Geçmişi</h3>
                
                <?php
                // Örnek ödeme geçmişi (normalde veritabanından çekilecek)
                $paymentHistory = [
                    [
                        'date' => $subscriptionStartDate->format('Y-m-d'),
                        'amount' => isset($services['amount']) ? $services['amount'] : 0,
                        'currency' => isset($services['currency']) ? $services['currency'] : 'USD',
                        'status' => isset($services['payment_status']) ? $services['payment_status'] : 'completed',
                        'method' => isset($services['payment_method']) ? $services['payment_method'] : 'bank_transfer',
                        'description' => 'Yıllık Abonelik'
                    ]
                ];
                
                $statusLabels = [
                    'pending' => ['text' => 'Beklemede', 'class' => 'text-yellow-500 bg-yellow-50'],
                    'completed' => ['text' => 'Tamamlandı', 'class' => 'text-success-500 bg-success-50'],
                    'failed' => ['text' => 'Başarısız', 'class' => 'text-red-500 bg-red-50'],
                    'refunded' => ['text' => 'İade Edildi', 'class' => 'text-blue-500 bg-blue-50']
                ];
                
                $methodLabels = [
                    'credit_card' => 'Kredi Kartı',
                    'bank_transfer' => 'Banka Havalesi',
                    'other' => 'Diğer'
                ];
                ?>
                
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] table-auto">
                        <thead>
                            <tr class="border-b border-bgray-300 dark:border-darkblack-400">
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Tarih</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Açıklama</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Ödeme Yöntemi</th>
                                <th class="pb-3 text-right text-sm font-medium text-bgray-600 dark:text-bgray-50">Tutar</th>
                                <th class="pb-3 text-center text-sm font-medium text-bgray-600 dark:text-bgray-50">Durum</th>
                                <th class="pb-3 text-right text-sm font-medium text-bgray-600 dark:text-bgray-50">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($paymentHistory) > 0): ?>
                                <?php foreach ($paymentHistory as $payment): ?>
                                    <tr class="border-b border-bgray-300 last:border-b-0 dark:border-darkblack-400">
                                        <td class="py-4 text-base font-medium text-bgray-900 dark:text-white">
                                            <?php echo date('d.m.Y', strtotime($payment['date'])); ?>
                                        </td>
                                        <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                            <?php echo htmlspecialchars($payment['description']); ?>
                                        </td>
                                        <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                            <?php echo isset($methodLabels[$payment['method']]) ? $methodLabels[$payment['method']] : ucfirst($payment['method']); ?>
                                        </td>
                                        <td class="py-4 text-right text-base font-medium text-bgray-900 dark:text-white">
                                            <?php echo number_format($payment['amount'], 2) . ' ' . $payment['currency']; ?>
                                        </td>
                                        <td class="py-4 text-center">
                                            <?php 
                                            $statusInfo = isset($statusLabels[$payment['status']]) ? $statusLabels[$payment['status']] : ['text' => ucfirst($payment['status']), 'class' => 'text-gray-500 bg-gray-50'];
                                            ?>
                                            <span class="inline-block rounded-full px-3 py-1 text-xs font-medium <?php echo $statusInfo['class']; ?>">
                                                <?php echo $statusInfo['text']; ?>
                                            </span>
                                        </td>
                                        <td class="py-4 text-right">
                                            <div class="flex justify-end space-x-2">
                                                <a href="#" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-bgray-100 hover:bg-bgray-200 dark:bg-darkblack-500 dark:hover:bg-darkblack-400" title="Faturayı Görüntüle">
                                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-bgray-600 dark:text-bgray-50">
                                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                        <polyline points="14 2 14 8 20 8"></polyline>
                                                        <line x1="16" y1="13" x2="8" y2="13"></line>
                                                        <line x1="16" y1="17" x2="8" y2="17"></line>
                                                        <polyline points="10 9 9 9 8 9"></polyline>
                                                    </svg>
                                                </a>
                                                <a href="#" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-bgray-100 hover:bg-bgray-200 dark:bg-darkblack-500 dark:hover:bg-darkblack-400" title="İndir">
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
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-base text-bgray-600 dark:text-bgray-50">Henüz ödeme geçmişi bulunmuyor.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            
            <!-- Yardımcı Bilgi Kartları -->
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <!-- Abonelik Yenileme -->
                <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                    <div class="flex items-center space-x-5">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-success-50">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-success-500">
                                <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xl font-bold text-bgray-900 dark:text-white">Otomatik Yenileme</h4>
                            <p class="text-sm text-bgray-600 dark:text-bgray-50 mt-1">
                                Aboneliğiniz yıllık olarak otomatik yenilenir. İptal etmek için bize ulaşın.
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Paket Değişikliği -->
                <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                    <div class="flex items-center space-x-5">
                        <div class="flex h-16 w-16 items-center justify-center rounded-full bg-blue-50">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-blue-500">
                                <line x1="12" y1="2" x2="12" y2="6"></line>
                                <line x1="12" y1="18" x2="12" y2="22"></line>
                                <line x1="4.93" y1="4.93" x2="7.76" y2="7.76"></line>
                                <line x1="16.24" y1="16.24" x2="19.07" y2="19.07"></line>
                                <line x1="2" y1="12" x2="6" y2="12"></line>
                                <line x1="18" y1="12" x2="22" y2="12"></line>
                                <line x1="4.93" y1="19.07" x2="7.76" y2="16.24"></line>
                                <line x1="16.24" y1="7.76" x2="19.07" y2="4.93"></line>
                            </svg>
                        </div>
                        <div>
                            <h4 class="text-xl font-bold text-bgray-900 dark:text-white">Paket Değişikliği</h4>
                            <p class="text-sm text-bgray-600 dark:text-bgray-50 mt-1">
                                Mevcut abonelik döneminizde istediğiniz zaman paket yükseltmesi yapabilirsiniz.
                            </p>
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
    <script src="./assets/js/quill.min.js"></script>
    <script src="./assets/js/main.js"></script>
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
    <script src="./assets/js/chart.js"></script>
<?php include "footer.php"; ?>
<?php
include "script.php";
?>