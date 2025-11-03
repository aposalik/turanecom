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
$companyStmt->bind_param("ii", $companyId, $user_id);
$companyStmt->execute();
$companyResult = $companyStmt->get_result();

if ($companyResult->num_rows === 0) {
    // Kullanıcı bu şirkete erişim yetkisine sahip değil veya şirket mevcut değil
    header("Location: index.php?bilgi=yetkiyok");
    exit();
}

$company = $companyResult->fetch_assoc();

// Aktif vergi dönemi
$currentYear = date('Y');
$selectedYear = isset($_GET['year']) ? intval($_GET['year']) : $currentYear;
$selectedPeriod = isset($_GET['period']) ? $_GET['period'] : 'annual'; // annual, quarterly, monthly

// Geçerli vergi dönemlerini oluştur (mevcut yıl ve önceki 5 yıl)
$taxYears = [];
for ($i = 0; $i <= 5; $i++) {
    $year = $currentYear - $i;
    $taxYears[] = $year;
}

// Dönem bilgilerini oluştur
$periods = [
    'annual' => 'Yıllık',
    'quarterly' => 'Çeyreklik',
    'monthly' => 'Aylık'
];

// Çeyreklik dönemler
$quarters = [
    'Q1' => '1. Çeyrek (Ocak - Mart)',
    'Q2' => '2. Çeyrek (Nisan - Haziran)',
    'Q3' => '3. Çeyrek (Temmuz - Eylül)',
    'Q4' => '4. Çeyrek (Ekim - Aralık)'
];

// Aylık dönemler
$months = [
    '01' => 'Ocak',
    '02' => 'Şubat',
    '03' => 'Mart',
    '04' => 'Nisan',
    '05' => 'Mayıs',
    '06' => 'Haziran',
    '07' => 'Temmuz',
    '08' => 'Ağustos',
    '09' => 'Eylül',
    '10' => 'Ekim',
    '11' => 'Kasım',
    '12' => 'Aralık'
];

// Seçilen çeyrek veya ay (eğer varsa)
$selectedQuarter = isset($_GET['quarter']) ? $_GET['quarter'] : null;
$selectedMonth = isset($_GET['month']) ? $_GET['month'] : null;

// Vergi dokümanlarını getir
$taxDocumentsQuery = "SELECT * FROM company_documents 
                     WHERE registration_id = ? 
                     AND document_type = 'tax'
                     AND (tax_year = ? OR tax_year IS NULL)";

$params = [$companyId, $selectedYear];
$types = "ii";

// Dönem tipine göre ek filtreler ekle
if ($selectedPeriod == 'quarterly' && $selectedQuarter) {
    $taxDocumentsQuery .= " AND (tax_period = ? OR tax_period IS NULL)";
    $params[] = $selectedQuarter;
    $types .= "s";
} elseif ($selectedPeriod == 'monthly' && $selectedMonth) {
    $taxDocumentsQuery .= " AND (tax_period = ? OR tax_period IS NULL)";
    $params[] = $selectedMonth;
    $types .= "s";
}

$taxDocumentsQuery .= " ORDER BY created_at DESC";

$taxDocumentsStmt = $conn->prepare($taxDocumentsQuery);
$taxDocumentsStmt->bind_param($types, ...$params);
$taxDocumentsStmt->execute();
$taxDocumentsResult = $taxDocumentsStmt->get_result();
$taxDocuments = [];

while ($doc = $taxDocumentsResult->fetch_assoc()) {
    $taxDocuments[] = $doc;
}

// Sayfa başlığı
$pageTitle = "Vergi Yönetimi";

// Vergi türleri
$taxTypes = [
    'income_tax' => 'Gelir Vergisi',
    'corporate_tax' => 'Kurumlar Vergisi',
    'sales_tax' => 'Satış Vergisi',
    'payroll_tax' => 'Bordro Vergisi',
    'property_tax' => 'Emlak Vergisi',
    'vat' => 'KDV',
    'other' => 'Diğer'
];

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
                        <?php echo !empty($company['company_name']) ? htmlspecialchars($company['company_name']) : htmlspecialchars($company['first_name'] . ' ' . $company['last_name']); ?> için vergi yönetimi ve beyanname takibi
                    </p>
                </div>
                <div>
                  
                </div>
            </div>
            
            <!-- Dönem Seçimi Tablar -->
            <div class="mb-6 bg-white dark:bg-darkblack-600 rounded-xl shadow-sm">
                <!-- Yıl Seçimi -->
                <div class="border-b border-bgray-200 dark:border-darkblack-400">
                    <div class="flex overflow-x-auto p-4 scrollbar-hide">
                        <?php foreach ($taxYears as $year): ?>
                            <a href="?year=<?php echo $year; ?>&period=<?php echo $selectedPeriod; ?><?php echo ($selectedPeriod == 'quarterly' && $selectedQuarter) ? '&quarter=' . $selectedQuarter : ''; ?><?php echo ($selectedPeriod == 'monthly' && $selectedMonth) ? '&month=' . $selectedMonth : ''; ?>" class="whitespace-nowrap px-4 py-2 mr-2 rounded-lg text-sm font-medium <?php echo $selectedYear == $year ? 'bg-success-500 text-white' : 'text-bgray-900 dark:text-white hover:bg-bgray-100 dark:hover:bg-darkblack-500'; ?>">
                                <?php echo $year; ?> Vergi Yılı
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Dönem Tipi Seçimi -->
                <div class="border-b border-bgray-200 dark:border-darkblack-400">
                    <div class="flex p-4">
                        <?php foreach ($periods as $periodKey => $periodName): ?>
                            <a href="?year=<?php echo $selectedYear; ?>&period=<?php echo $periodKey; ?>" class="px-4 py-2 mr-2 rounded-lg text-sm font-medium <?php echo $selectedPeriod == $periodKey ? 'bg-success-500 text-white' : 'text-bgray-900 dark:text-white hover:bg-bgray-100 dark:hover:bg-darkblack-500'; ?>">
                                <?php echo $periodName; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                
                <!-- Çeyrek veya Ay Seçimi (eğer seçildiyse) -->
                <?php if ($selectedPeriod == 'quarterly'): ?>
                <div class="p-4">
                    <div class="flex flex-wrap">
                        <?php foreach ($quarters as $quarterKey => $quarterName): ?>
                            <a href="?year=<?php echo $selectedYear; ?>&period=quarterly&quarter=<?php echo $quarterKey; ?>" class="px-4 py-2 mr-2 mb-2 rounded-lg text-sm font-medium <?php echo $selectedQuarter == $quarterKey ? 'bg-success-100 text-success-700 border border-success-200' : 'text-bgray-900 dark:text-white hover:bg-bgray-100 dark:hover:bg-darkblack-500 border border-transparent'; ?>">
                                <?php echo $quarterName; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php elseif ($selectedPeriod == 'monthly'): ?>
                <div class="p-4">
                    <div class="flex flex-wrap">
                        <?php foreach ($months as $monthKey => $monthName): ?>
                            <a href="?year=<?php echo $selectedYear; ?>&period=monthly&month=<?php echo $monthKey; ?>" class="px-4 py-2 mr-2 mb-2 rounded-lg text-sm font-medium <?php echo $selectedMonth == $monthKey ? 'bg-success-100 text-success-700 border border-success-200' : 'text-bgray-900 dark:text-white hover:bg-bgray-100 dark:hover:bg-darkblack-500 border border-transparent'; ?>">
                                <?php echo $monthName; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
    
            <!-- Vergi Belgeleri Tablosu -->
            <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-5">
                    <h3 class="text-lg font-bold text-bgray-900 dark:text-white">
                        Vergi Belgeleri
                        <?php 
                        $periodText = '';
                        if ($selectedPeriod == 'quarterly' && $selectedQuarter) {
                            $periodText = ' - ' . $quarters[$selectedQuarter];
                        } elseif ($selectedPeriod == 'monthly' && $selectedMonth) {
                            $periodText = ' - ' . $months[$selectedMonth];
                        }
                        echo $selectedYear . $periodText;
                        ?>
                    </h3>
                    <?php if (count($taxDocuments) > 0): ?>
                    <div class="flex items-center mt-2 sm:mt-0">
                        <div class="relative">
                            <select id="sortDocuments" class="appearance-none rounded-lg border border-bgray-200 dark:border-darkblack-400 p-2 pr-8 text-sm font-medium text-bgray-900 dark:text-white focus:border-success-300 focus:ring-0 dark:bg-darkblack-500">
                                <option value="date_desc">En Yeni</option>
                                <option value="date_asc">En Eski</option>
                                <option value="name_asc">İsme Göre (A-Z)</option>
                                <option value="name_desc">İsme Göre (Z-A)</option>
                            </select>
                            <svg class="absolute right-2 top-1/2 -translate-y-1/2 pointer-events-none" width="16" height="16" viewBox="0 0 16 16" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <path d="M4 6L8 10L12 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                            </svg>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if (count($taxDocuments) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[640px] table-auto">
                        <thead>
                            <tr class="border-b border-bgray-300 dark:border-darkblack-400">
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Belge Adı</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Vergi Türü</th>
                                <th class="pb-3 text-left text-sm font-medium text-bgray-600 dark:text-bgray-50">Dönem</th>
                                <th class="pb-3 text-center text-sm font-medium text-bgray-600 dark:text-bgray-50">Durum</th>
                                <th class="pb-3 text-right text-sm font-medium text-bgray-600 dark:text-bgray-50">Yükleme Tarihi</th>
                                <th class="pb-3 text-right text-sm font-medium text-bgray-600 dark:text-bgray-50">İşlem</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $statusClasses = [
                                'pending' => 'bg-warning-50 text-warning-500',
                                'approved' => 'bg-success-50 text-success-500',
                                'rejected' => 'bg-red-50 text-red-500',
                                'filed' => 'bg-blue-50 text-blue-600'
                            ];
                            
                            $statusLabels = [
                                'pending' => 'İnceleniyor',
                                'approved' => 'Onaylandı',
                                'rejected' => 'Reddedildi',
                                'filed' => 'Beyan Edildi'
                            ];
                            
                            foreach ($taxDocuments as $document): 
                                $docType = isset($document['tax_type']) && isset($taxTypes[$document['tax_type']]) 
                                          ? $taxTypes[$document['tax_type']] 
                                          : 'Genel';
                                
                                $statusClass = isset($document['status']) && isset($statusClasses[$document['status']]) 
                                             ? $statusClasses[$document['status']] 
                                             : 'bg-gray-50 text-gray-500';
                                
                                $statusLabel = isset($document['status']) && isset($statusLabels[$document['status']]) 
                                             ? $statusLabels[$document['status']] 
                                             : ucfirst($document['status']);
                                
                                // Dönem bilgisi
                                $periodInfo = '';
                                if (isset($document['tax_year'])) {
                                    $periodInfo = $document['tax_year'];
                                    
                                    if (isset($document['tax_period'])) {
                                        if (isset($quarters[$document['tax_period']])) {
                                            $periodInfo .= ' - ' . substr($quarters[$document['tax_period']], 0, 9);
                                        } elseif (isset($months[$document['tax_period']])) {
                                            $periodInfo .= ' - ' . $months[$document['tax_period']];
                                        } else {
                                            $periodInfo .= ' - ' . $document['tax_period'];
                                        }
                                    }
                                } else {
                                    $periodInfo = 'Belirsiz';
                                }
                            ?>
                            <tr class="border-b border-bgray-300 last:border-b-0 dark:border-darkblack-400">
                                <td class="py-4">
                                    <div class="flex items-center gap-3">
                                        <?php
                                        // Belge tipine göre icon seç
                                        $fileExtension = pathinfo($document['file_path'], PATHINFO_EXTENSION);
                                        $iconClass = 'text-gray-400';
                                        
                                        if (in_array(strtolower($fileExtension), ['pdf'])) {
                                            $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . '" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>';
                                        } elseif (in_array(strtolower($fileExtension), ['jpg', 'jpeg', 'png'])) {
                                            $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . '" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>';
                                        } elseif (in_array(strtolower($fileExtension), ['doc', 'docx'])) {
                                            $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . '" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>';
                                        } elseif (in_array(strtolower($fileExtension), ['xls', 'xlsx'])) {
                                            $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . '" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>';
                                        } else {
                                            $iconHtml = '<svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 ' . $iconClass . '" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>';
                                        }
                                        
                                        echo $iconHtml;
                                        ?>
                                        <div>
                                            <h5 class="font-medium text-bgray-900 dark:text-white"><?php echo htmlspecialchars($document['document_name']); ?></h5>
                                            <span class="text-xs text-bgray-500"><?php echo strtoupper($fileExtension); ?> Dosyası</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php echo $docType; ?>
                                </td>
                                <td class="py-4 text-base text-bgray-600 dark:text-bgray-50">
                                    <?php echo $periodInfo; ?>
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
                <?php else: ?>
                <div class="py-10 text-center">
                    <svg class="mx-auto h-16 w-16 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    <h3 class="mt-4 text-lg font-medium text-gray-900 dark:text-white">Vergi belgesi bulunamadı</h3>
                    <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                        Bu dönem için herhangi bir vergi belgesi bulunmamaktadır. Yeni bir belge yüklemek için "Vergi Belgesi Yükle" butonunu kullanabilirsiniz.
                    </p>
                    <div class="mt-6">
                        <button id="noDocsUploadBtn" class="inline-flex items-center px-4 py-2 bg-success-500 text-white rounded-md hover:bg-success-600 focus:outline-none transition">
                            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                            </svg>
                            Vergi Belgesi Yükle
                        </button>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Vergi Yönetimi Bilgileri -->
            <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                    <h3 class="text-lg font-bold text-bgray-900 dark:text-white mb-5">Vergi Bilgileri</h3>
                    
                    <div class="space-y-4">
                        <div>
                            <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Vergi Kimlik Numarası (EIN)</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">XX-XXXXXX</p>
                        </div>
                        <div>
                            <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Vergi Yılı</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">1 Ocak - 31 Aralık</p>
                        </div>
                        <div>
                            <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Muhasebe Metodu</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">Nakit Bazlı</p>
                        </div>
                        <div>
                            <p class="text-sm text-bgray-500 dark:text-bgray-400 mb-1">Vergi Danışmanı</p>
                            <p class="text-base font-medium text-bgray-900 dark:text-white">Ahmet Yılmaz</p>
                        </div>
                    </div>
                    
                    <div class="mt-6">
                        <a href="#" class="block w-full text-center py-2 px-4 rounded-lg border border-success-300 text-sm font-medium text-success-600 hover:bg-success-50 transition">
                            Vergi Bilgilerini Güncelle
                        </a>
                    </div>
                </div>
                
                <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-darkblack-600">
                    <h3 class="text-lg font-bold text-bgray-900 dark:text-white mb-5">Vergi Türleri</h3>
                    
                    <ul class="space-y-3">
                        <li class="flex items-start">
                            <div class="flex-shrink-0 h-5 w-5 flex items-center justify-center rounded-full bg-success-100 text-success-600 mr-3 mt-0.5">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium text-bgray-900 dark:text-white">Gelir Vergisi</p>
                                <p class="text-sm text-bgray-600 dark:text-bgray-50">Şirket geliri üzerinden ödenen federal vergi.</p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <div class="flex-shrink-0 h-5 w-5 flex items-center justify-center rounded-full bg-success-100 text-success-600 mr-3 mt-0.5">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium text-bgray-900 dark:text-white">Satış Vergisi</p>
                                <p class="text-sm text-bgray-600 dark:text-bgray-50">Ürün ve hizmet satışları üzerinden eyalet ve yerel vergi.</p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <div class="flex-shrink-0 h-5 w-5 flex items-center justify-center rounded-full bg-gray-100 text-gray-400 mr-3 mt-0.5">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium text-bgray-900 dark:text-white">Bordro Vergisi</p>
                                <p class="text-sm text-bgray-600 dark:text-bgray-50">Çalışan maaşları üzerinden ödenen vergiler.</p>
                            </div>
                        </li>
                        <li class="flex items-start">
                            <div class="flex-shrink-0 h-5 w-5 flex items-center justify-center rounded-full bg-gray-100 text-gray-400 mr-3 mt-0.5">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div>
                                <p class="font-medium text-bgray-900 dark:text-white">Emlak Vergisi</p>
                                <p class="text-sm text-bgray-600 dark:text-bgray-50">Şirketin sahip olduğu gayrimenkuller üzerinden ödenen vergi.</p>
                            </div>
                        </li>
                    </ul>
                    
                    <div class="mt-6">
                        <a href="#" class="block w-full text-center py-2 px-4 rounded-lg border border-bgray-200 text-sm font-medium text-bgray-900 hover:bg-bgray-100 dark:border-darkblack-400 dark:text-white dark:hover:bg-darkblack-500 transition">
                            Vergi Türlerini Yönet
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- Vergi Belgesi Yükleme Modal (Popup) -->
<div id="taxUploadModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white dark:bg-darkblack-600 rounded-lg w-full max-w-md mx-4 md:mx-auto overflow-hidden">
        <div class="flex justify-between items-center px-6 py-4 border-b border-bgray-200 dark:border-darkblack-400">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Vergi Belgesi Yükle</h3>
            <button id="closeTaxUploadModal" class="text-gray-400 hover:text-gray-500">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        
        <form action="tax_management.php" method="POST" enctype="multipart/form-data" class="p-6">
            <input type="hidden" name="year" value="<?php echo $selectedYear; ?>">
            <input type="hidden" name="period" value="<?php echo $selectedPeriod; ?>">
            <?php if ($selectedPeriod == 'quarterly' && $selectedQuarter): ?>
            <input type="hidden" name="quarter" value="<?php echo $selectedQuarter; ?>">
            <?php endif; ?>
            <?php if ($selectedPeriod == 'monthly' && $selectedMonth): ?>
            <input type="hidden" name="month" value="<?php echo $selectedMonth; ?>">
            <?php endif; ?>
            
            <div class="space-y-4">
                <!-- Belge Adı -->
                <div>
                    <label for="document_name" class="block text-sm font-medium text-gray-700 dark:text-bgray-50 mb-1">Belge Adı*</label>
                    <input type="text" id="document_name" name="document_name" required class="w-full rounded-lg border border-bgray-200 dark:border-darkblack-400 p-3 text-base focus:border-success-300 focus:ring-0 dark:bg-darkblack-500 dark:text-white" placeholder="Örn: 2023 Gelir Vergisi Beyannamesi">
                </div>
                
                <!-- Vergi Türü -->
                <div>
                    <label for="tax_type" class="block text-sm font-medium text-gray-700 dark:text-bgray-50 mb-1">Vergi Türü*</label>
                    <select id="tax_type" name="tax_type" required class="w-full rounded-lg border border-bgray-200 dark:border-darkblack-400 p-3 text-base focus:border-success-300 focus:ring-0 dark:bg-darkblack-500 dark:text-white">
                        <option value="">Vergi türü seçin</option>
                        <?php foreach ($taxTypes as $key => $label): ?>
                            <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Vergi Dönemi -->
                <div>
                    <label for="tax_year" class="block text-sm font-medium text-gray-700 dark:text-bgray-50 mb-1">Vergi Yılı*</label>
                    <select id="tax_year" name="tax_year" required class="w-full rounded-lg border border-bgray-200 dark:border-darkblack-400 p-3 text-base focus:border-success-300 focus:ring-0 dark:bg-darkblack-500 dark:text-white">
                        <?php foreach ($taxYears as $year): ?>
                            <option value="<?php echo $year; ?>" <?php echo $selectedYear == $year ? 'selected' : ''; ?>><?php echo $year; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label for="tax_period_type" class="block text-sm font-medium text-gray-700 dark:text-bgray-50 mb-1">Dönem Tipi*</label>
                    <select id="tax_period_type" name="tax_period_type" required class="w-full rounded-lg border border-bgray-200 dark:border-darkblack-400 p-3 text-base focus:border-success-300 focus:ring-0 dark:bg-darkblack-500 dark:text-white">
                        <?php foreach ($periods as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $selectedPeriod == $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Çeyrek/Ay seçimi (JavaScript ile yönetilecek) -->
                <div id="quarterlyPeriodContainer" class="<?php echo $selectedPeriod == 'quarterly' ? '' : 'hidden'; ?>">
                    <label for="tax_period_quarterly" class="block text-sm font-medium text-gray-700 dark:text-bgray-50 mb-1">Çeyrek*</label>
                    <select id="tax_period_quarterly" name="tax_period_quarterly" class="w-full rounded-lg border border-bgray-200 dark:border-darkblack-400 p-3 text-base focus:border-success-300 focus:ring-0 dark:bg-darkblack-500 dark:text-white">
                        <?php foreach ($quarters as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $selectedQuarter == $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div id="monthlyPeriodContainer" class="<?php echo $selectedPeriod == 'monthly' ? '' : 'hidden'; ?>">
                    <label for="tax_period_monthly" class="block text-sm font-medium text-gray-700 dark:text-bgray-50 mb-1">Ay*</label>
                    <select id="tax_period_monthly" name="tax_period_monthly" class="w-full rounded-lg border border-bgray-200 dark:border-darkblack-400 p-3 text-base focus:border-success-300 focus:ring-0 dark:bg-darkblack-500 dark:text-white">
                        <?php foreach ($months as $key => $label): ?>
                            <option value="<?php echo $key; ?>" <?php echo $selectedMonth == $key ? 'selected' : ''; ?>><?php echo $label; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <!-- Dosya Seçimi -->
                <div>
                    <label for="document_file" class="block text-sm font-medium text-gray-700 dark:text-bgray-50 mb-1">Dosya Seçin*</label>
                    <div class="border-2 border-dashed border-gray-300 dark:border-darkblack-400 rounded-lg p-4 text-center hover:bg-gray-50 dark:hover:bg-darkblack-500 transition relative">
                        <input type="file" id="document_file" name="document_file" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" required class="absolute inset-0 w-full h-full opacity-0 cursor-pointer">
                        <div id="file-content">
                            <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48">
                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            <div class="text-sm mt-2 text-gray-600 dark:text-bgray-300">
                                <span id="file-name">Dosya seçmek için tıklayın veya sürükleyin</span>
                                <p class="text-xs text-gray-500 dark:text-bgray-400 mt-1">PDF, JPG, PNG, DOC, XLS (Maks. 5MB)</p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="bg-gray-50 dark:bg-darkblack-500 p-3 rounded-lg text-sm text-gray-600 dark:text-bgray-300">
                    <p class="flex items-center">
                        <svg class="h-5 w-5 text-yellow-500 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Yüklenen belgelerin incelenmesi genellikle 1-2 iş günü sürer.
                    </p>
                </div>
            </div>
            
            <div class="mt-6 flex justify-end space-x-3">
                <button type="button" id="cancelTaxUpload" class="px-4 py-2 text-sm font-medium text-gray-700 dark:text-bgray-50 hover:text-gray-500 dark:hover:text-bgray-300">
                    İptal
                </button>
                <button type="submit" name="upload_tax_document" class="px-4 py-2 bg-success-500 text-white text-sm font-medium rounded-md hover:bg-success-600 focus:outline-none">
                    Belgeyi Yükle
                </button>
            </div>
        </form>
    </div>
</div>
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

<!-- JavaScript Kodları -->
<script>
    // DOM elementlerini seç
    const taxUploadModal = document.getElementById('taxUploadModal');
    const openTaxUploadBtn = document.getElementById('uploadTaxDocBtn');
    const closeTaxUploadBtn = document.getElementById('closeTaxUploadModal');
    const cancelTaxUploadBtn = document.getElementById('cancelTaxUpload');
    const noDocsUploadBtn = document.getElementById('noDocsUploadBtn');
    const fileInput = document.getElementById('document_file');
    const fileName = document.getElementById('file-name');
    
    // Dönem tipi değişimini izle
    const taxPeriodTypeSelect = document.getElementById('tax_period_type');
    const quarterlyContainer = document.getElementById('quarterlyPeriodContainer');
    const monthlyContainer = document.getElementById('monthlyPeriodContainer');
    
    if (taxPeriodTypeSelect) {
        taxPeriodTypeSelect.addEventListener('change', function() {
            if (this.value === 'quarterly') {
                quarterlyContainer.classList.remove('hidden');
                monthlyContainer.classList.add('hidden');
            } else if (this.value === 'monthly') {
                monthlyContainer.classList.remove('hidden');
                quarterlyContainer.classList.add('hidden');
            } else {
                quarterlyContainer.classList.add('hidden');
                monthlyContainer.classList.add('hidden');
            }
        });
    }
    
    // Modal'ı aç
    function openModal() {
        taxUploadModal.classList.remove('hidden');
        document.body.style.overflow = 'hidden'; // Sayfanın kaydırılmasını engelle
    }
    
    // Modal'ı kapat
    function closeModal() {
        taxUploadModal.classList.add('hidden');
        document.body.style.overflow = ''; // Sayfanın kaydırılmasını tekrar etkinleştir
        fileInput.value = ''; // Dosya seçimini sıfırla
        fileName.textContent = 'Dosya seçmek için tıklayın veya sürükleyin';
    }
    
    // Event listeners
    if (openTaxUploadBtn) {
        openTaxUploadBtn.addEventListener('click', openModal);
    }
    
    if (closeTaxUploadBtn) {
        closeTaxUploadBtn.addEventListener('click', closeModal);
    }
    
    if (cancelTaxUploadBtn) {
        cancelTaxUploadBtn.addEventListener('click', closeModal);
    }
    
    if (noDocsUploadBtn) {
        noDocsUploadBtn.addEventListener('click', openModal);
    }
    
    // Modal dışına tıklandığında kapatma
    taxUploadModal.addEventListener('click', function(e) {
        if (e.target === taxUploadModal) {
            closeModal();
        }
    });
    
    // Dosya seçildiğinde dosya adını göster
    fileInput.addEventListener('change', function() {
        if (fileInput.files.length > 0) {
            fileName.textContent = fileInput.files[0].name;
            
            // Dosya boyutu kontrolü
            const fileSize = fileInput.files[0].size / 1024 / 1024; // MB cinsinden
            if (fileSize > 5) {
                alert('Dosya boyutu 5MB\'dan büyük olamaz!');
                fileInput.value = '';
                fileName.textContent = 'Dosya seçmek için tıklayın veya sürükleyin';
            }
        } else {
            fileName.textContent = 'Dosya seçmek için tıklayın veya sürükleyin';
        }
    });
    
    // Sürükle bırak işlemleri
    const dropArea = document.querySelector('.border-dashed');
    
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, preventDefaults, false);
    });
    
    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }
    
    ['dragenter', 'dragover'].forEach(eventName => {
        dropArea.addEventListener(eventName, highlight, false);
    });
    
    ['dragleave', 'drop'].forEach(eventName => {
        dropArea.addEventListener(eventName, unhighlight, false);
    });
    
    function highlight() {
        dropArea.classList.add('bg-gray-50');
        dropArea.classList.add('dark:bg-darkblack-500');
    }
    
    function unhighlight() {
        dropArea.classList.remove('bg-gray-50');
        dropArea.classList.remove('dark:bg-darkblack-500');
    }
    
    dropArea.addEventListener('drop', handleDrop, false);
    
    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        fileInput.files = files;
        
        if (files.length > 0) {
            fileName.textContent = files[0].name;
            
            // Dosya boyutu kontrolü
            const fileSize = files[0].size / 1024 / 1024; // MB cinsinden
            if (fileSize > 5) {
                alert('Dosya boyutu 5MB\'dan büyük olamaz!');
                fileInput.value = '';
                fileName.textContent = 'Dosya seçmek için tıklayın veya sürükleyin';
            }
        }
    }
    
    // Belgeleri sıralama
    const sortDocumentsSelect = document.getElementById('sortDocuments');
    if (sortDocumentsSelect) {
        sortDocumentsSelect.addEventListener('change', function() {
            // Burada AJAX ile sıralama yapılabilir veya sayfaya yönlendirme yapılabilir
            const value = this.value;
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.set('sort', value);
            window.location.href = currentUrl.toString();
        });
    }
</script>

<?php
// Veritabanı için gerekli değişiklikler
// Bu SQL kodunu veritabanı yönetim aracınızda çalıştırın

/*
-- company_documents tablosuna vergi alanları eklemek için
ALTER TABLE company_documents 
ADD COLUMN tax_year INT NULL,
ADD COLUMN tax_period VARCHAR(10) NULL,
ADD COLUMN tax_type VARCHAR(50) NULL,
ADD COLUMN tax_amount DECIMAL(10,2) NULL,
ADD COLUMN tax_currency VARCHAR(3) NULL DEFAULT 'USD',
ADD INDEX idx_tax_docs (registration_id, document_type, tax_year, tax_period);
*/
?>

<?php include "footer.php"; ?>
<?php
include "script.php";
?>