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

// Kullanıcının şirketlerini getir
$query = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state, cs.status, cs.estimated_completion, cs.current_step 
          FROM company_registrations cr 
          LEFT JOIN company_details cd ON cr.id = cd.registration_id
          LEFT JOIN company_status cs ON cr.id = cs.registration_id
          WHERE cr.user_id = ?
          ORDER BY cr.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$companies = [];

while ($row = $result->fetch_assoc()) {
    $companies[] = $row;
}

// İlk aktif şirketi varsayılan olarak ayarla
$currentCompany = null;
if (!empty($companies)) {
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        // URL'den şirket ID kontrolü
        $registration_id = $_GET['id'];
        
        foreach ($companies as $company) {
            if ($company['id'] == $registration_id) {
                $currentCompany = $company;
                break;
            }
        }
    }
    
    // Eğer URL'den geçerli bir şirket seçilmediyse, listedeki ilk şirketi göster
    if ($currentCompany === null) {
        $currentCompany = $companies[0];
    }
}

// Seçilen şirketin durumunu belirle
$status = $currentCompany ? ($currentCompany['status'] ?? 'pending') : '';
$currentStep = $currentCompany ? ($currentCompany['current_step'] ?? 1) : 1;

// Durum adımları
$statusSteps = [
    1 => [
        'title' => 'Döküman Yükleme',
        'description' => 'Lütfen gerekli dökümanları yükleyin. Dökümanlar, şirket kurulumu için gerekli belgeleri içerir.',
        'icon' => 'document-text'
    ],
    2 => [
        'title' => 'Dökümanlar İnceleniyor',
        'description' => 'Yüklediğiniz dökümanlar şu anda ekibimiz tarafından inceleniyor. Bu süreç genellikle 1-2 iş günü sürer.',
        'icon' => 'clipboard-check'
    ],
    3 => [
        'title' => 'Dökümanlar Onaylandı, Kurulum Aşaması',
        'description' => 'Dökümanlarınız onaylandı ve şirket kurulum süreci başlatıldı. Bu süreç eyalete göre 5-10 iş günü sürebilir.',
        'icon' => 'check-circle'
    ],
    4 => [
        'title' => 'Şirket Açıldı',
        'description' => 'Tebrikler! Şirketiniz başarıyla kuruldu. Tüm belgelere "Dökümanlar" sayfasından erişebilirsiniz.',
        'icon' => 'flag'
    ]
];

include "header.php";
?>

<main class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12">
    <!-- Başvuru Takip Ekranı -->
    <div class="2xl:flex 2xl:space-x-[48px]">
        <section class="mb-6 2xl:mb-0 2xl:flex-1">
            <div class="w-full rounded-lg bg-white dark:bg-darkblack-600 p-6 shadow-md">
                <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between">
                    <h2 class="text-2xl font-bold text-bgray-800 dark:text-white">Şirket Durumu</h2>
                    
                    <?php if ($currentCompany): ?>
                    <div class="mt-2 sm:mt-0">
                        <span class="inline-flex items-center rounded-full px-3 py-1 text-sm font-medium 
                                    <?php
                                    switch ($status) {
                                        case 'completed':
                                            echo 'bg-green-100 text-green-800';
                                            break;
                                        case 'in_progress':
                                            echo 'bg-blue-100 text-blue-800';
                                            break;
                                        case 'documents_required':
                                            echo 'bg-amber-100 text-amber-800';
                                            break;
                                        default:
                                            echo 'bg-gray-100 text-gray-800';
                                    }
                                    ?>">
                            <?php 
                                switch ($status) {
                                    case 'completed':
                                        echo 'Tamamlandı';
                                        break;
                                    case 'in_progress':
                                        echo 'İşlem Devam Ediyor';
                                        break;
                                    case 'documents_required':
                                        echo 'Belge Gerekli';
                                        break;
                                    case 'payment_required':
                                        echo 'Ödeme Gerekli';
                                        break;
                                    default:
                                        echo 'İşlem Beklemede';
                                }
                            ?>
                        </span>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if ($currentCompany): ?>
                <!-- Şirket Bilgileri -->
                <div class="mb-8 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="rounded-lg bg-bgray-50 dark:bg-darkblack-500 p-4">
                        <h3 class="text-sm font-medium text-bgray-500 dark:text-bgray-50">Şirket Adı</h3>
                        <p class="mt-1 text-base font-semibold text-bgray-900 dark:text-white">
                            <?php echo !empty($currentCompany['company_name']) ? $currentCompany['company_name'] : $currentCompany['first_name'] . ' ' . $currentCompany['last_name']; ?>
                        </p>
                    </div>
                    
                    <div class="rounded-lg bg-bgray-50 dark:bg-darkblack-500 p-4">
                        <h3 class="text-sm font-medium text-bgray-500 dark:text-bgray-50">Şirket Tipi</h3>
                        <p class="mt-1 text-base font-semibold text-bgray-900 dark:text-white">
                            <?php 
                                switch($currentCompany['company_type']) {
                                    case 'llc':
                                        echo 'Limited Liability Company (LLC)';
                                        break;
                                    case 'c-corp':
                                        echo 'General Corporation (C-Corp)';
                                        break;
                                    default:
                                        echo ucfirst($currentCompany['company_type']);
                                }
                            ?>
                        </p>
                    </div>
                    
                    <div class="rounded-lg bg-bgray-50 dark:bg-darkblack-500 p-4">
                        <h3 class="text-sm font-medium text-bgray-500 dark:text-bgray-50">Eyalet</h3>
                        <p class="mt-1 text-base font-semibold text-bgray-900 dark:text-white">
                            <?php echo ucfirst($currentCompany['state']); ?>
                        </p>
                    </div>
                </div>
                
                <!-- İlerleme Çubuğu -->
                <div class="mb-8">
                    <h3 class="mb-4 text-lg font-semibold text-bgray-800 dark:text-white">Başvuru Durumu</h3>
                    
                    <div class="relative mb-6">
                        <div class="mb-4 h-2 w-full rounded-full bg-bgray-200 dark:bg-darkblack-500">
                            <div class="h-2 rounded-full 
                                        <?php 
                                        switch ($currentStep) {
                                            case 4:
                                                echo 'bg-green-500 w-full';
                                                break;
                                            case 3:
                                                echo 'bg-blue-500 w-3/4';
                                                break;
                                            case 2:
                                                echo 'bg-yellow-500 w-2/4';
                                                break;
                                            case 1:
                                            default:
                                                echo 'bg-amber-500 w-1/4';
                                        }
                                        ?>">
                            </div>
                        </div>
                        
                        <div class="flex justify-between">
                            <?php foreach ($statusSteps as $step => $stepInfo): ?>
                            <div class="flex flex-col items-center">
                                <div class="flex h-8 w-8 items-center justify-center rounded-full 
                                            <?php echo $step <= $currentStep ? 
                                                'bg-green-500 text-white' : 
                                                'bg-gray-200 text-gray-500'; ?>">
                                    <?php echo $step; ?>
                                </div>
                                <span class="mt-2 text-xs font-medium 
                                            <?php echo $step <= $currentStep ? 
                                                'text-green-500' : 
                                                'text-gray-500'; ?>">
                                    <?php echo $stepInfo['title']; ?>
                                </span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Adım Detayları -->
                <div class="space-y-4">
                    <?php foreach ($statusSteps as $step => $stepInfo): ?>
                    <div class="rounded-lg border <?php echo $step == $currentStep ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20' : 'border-gray-200 dark:border-darkblack-400'; ?>">
                        <button class="flex w-full items-center justify-between px-4 py-3 text-left" 
                                onclick="toggleStep(<?php echo $step; ?>)">
                            <div class="flex items-center">
                                <div class="mr-3 flex h-8 w-8 flex-shrink-0 items-center justify-center rounded-full 
                                            <?php echo $step < $currentStep ? 
                                                'bg-green-100 text-green-500' : 
                                                ($step == $currentStep ? 
                                                    'bg-blue-100 text-blue-500' : 
                                                    'bg-gray-100 text-gray-500'); ?>">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <?php if ($step < $currentStep): ?>
                                        <!-- Tamamlanmış adım ikonu -->
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                        <?php else: ?>
                                        <!-- Diğer adımlar için ikon -->
                                        <?php switch ($stepInfo['icon']):
                                            case 'document-text': ?>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                <?php break; ?>
                                            <?php case 'clipboard-check': ?>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                                <?php break; ?>
                                            <?php case 'check-circle': ?>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                <?php break; ?>
                                            <?php case 'flag': ?>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9" />
                                                <?php break; ?>
                                            <?php default: ?>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        <?php endswitch; ?>
                                        <?php endif; ?>
                                    </svg>
                                </div>
                                <span class="font-medium 
                                            <?php echo $step <= $currentStep ? 
                                                'text-bgray-900 dark:text-white' : 
                                                'text-gray-500'; ?>">
                                    <?php echo $stepInfo['title']; ?>
                                </span>
                            </div>
                            <svg class="h-5 w-5 text-gray-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                        
                        <div id="step-<?php echo $step; ?>" class="hidden px-4 pb-4">
                            <p class="text-sm text-gray-600 dark:text-gray-300"><?php echo $stepInfo['description']; ?></p>
                            
                            <?php if ($step == 1): ?>
                            <!-- Döküman Yükleme Bilgisi -->
                            <div class="mt-4 rounded-lg bg-amber-50 p-4 dark:bg-amber-900/20">
                                <div class="flex">
                                    <div class="flex-shrink-0">
                                        <svg class="h-5 w-5 text-amber-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                                        </svg>
                                    </div>
                                    <div class="ml-3">
                                        <h3 class="text-sm font-medium text-amber-800 dark:text-amber-200">Döküman Yükleme Bilgisi</h3>
                                        <div class="mt-2 text-sm text-amber-700 dark:text-amber-300">
                                            <p>Dökümanlarınızı sol menüden "Dökümanlar" sayfasına giderek yükleyebilirsiniz.</p>
                                        </div>
                                        <div class="mt-4">
                                            <a href="documents.php" class="inline-flex items-center rounded-md bg-amber-100 px-4 py-2 text-sm font-medium text-amber-800 hover:bg-amber-200 dark:bg-amber-900 dark:text-amber-200 dark:hover:bg-amber-800">
                                                Dökümanlar Sayfasına Git
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <?php else: ?>
                <!-- Şirket bulunamadı -->
                <div class="rounded-lg bg-amber-50 p-4 dark:bg-amber-900/20">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-amber-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium text-amber-800 dark:text-amber-200">Şirket Bulunamadı</h3>
                            <div class="mt-2 text-sm text-amber-700 dark:text-amber-300">
                                <p>Herhangi bir şirket başvurunuz bulunmamaktadır. Amerika'da şirket kurmak için "Şirket Kur" butonuna tıklayabilirsiniz.</p>
                            </div>
                            <div class="mt-4">
                                <a href="ulke-secimi.php" class="inline-flex items-center rounded-md bg-amber-100 px-4 py-2 text-sm font-medium text-amber-800 hover:bg-amber-200 dark:bg-amber-900 dark:text-amber-200 dark:hover:bg-amber-800">
                                    Şirket Kur
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>

<script>
    // Adım detaylarını açıp kapatma fonksiyonu
    function toggleStep(step) {
        const stepEl = document.getElementById(`step-${step}`);
        if (stepEl) {
            stepEl.classList.toggle('hidden');
        }
    }
    
    // Sayfa yüklendiğinde mevcut adımı otomatik olarak aç
    document.addEventListener('DOMContentLoaded', function() {
        const currentStep = <?php echo $currentStep; ?>;
        toggleStep(currentStep);
    });
</script>

<?php include "footer.php"; ?>