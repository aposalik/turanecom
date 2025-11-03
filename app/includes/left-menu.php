<?php
// Aktif sayfayı belirle
$current_page = basename($_SERVER['PHP_SELF'], '.php');

// Kullanıcının şirketlerini çek
$stmt = $pdo->prepare("
    SELECT c.*, cn.name as country_name, cn.flag_emoji 
    FROM companies c 
    JOIN countries cn ON c.country_code = cn.code 
    WHERE c.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$companies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<aside class="mobile-menu fixed inset-y-0 left-0 w-72 bg-white shadow-lg z-50 lg:static lg:translate-x-0" id="mobileMenu">
    <div class="flex flex-col h-full">
        <div class="p-6 border-b border-gray-100">
            <div class="flex items-center justify-between">
                <div class="flex items-center space-x-3">
                   <img src="assets/images/logo.png" alt="Turan Ecom" class="h-12">
                </div>
                <button class="lg:hidden p-2 rounded-lg hover:bg-gray-100" onclick="toggleMobileMenu()">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                    </svg>
                </button>
            </div>
        </div>
        
        <!-- Şirket Seçici -->
<!-- Şirket Seçici (left-menu.php içinde güncellenecek kısım) -->
<!-- left-menu.php içinde güncellenecek şirket seçici kısmı -->
<?php 
// Kullanıcının aktif başvurularını da çek
$stmt = $pdo->prepare("
    SELECT ca.*, s.state_name, cn.name as country_name, cn.flag_emoji 
    FROM company_applications ca
    LEFT JOIN states s ON ca.state_code = s.state_code
    LEFT JOIN countries cn ON cn.code = 'US'
    WHERE ca.user_id = ? AND ca.status NOT IN ('completed', 'cancelled') AND ca.status != 'draft'
    ORDER BY ca.created_at DESC
");
$stmt->execute([$_SESSION['user_id']]);
$applications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Aktif seçimi bul
$activeCompanyId = $_SESSION['active_company_id'] ?? null;
$activeCompanyType = $_SESSION['active_company_type'] ?? null;
$activeEntity = null;

if ($activeCompanyId && $activeCompanyType) {
    if ($activeCompanyType === 'company') {
        foreach ($companies as $company) {
            if ($company['id'] == $activeCompanyId) {
                $activeEntity = $company;
                $activeEntity['type'] = 'company';
                break;
            }
        }
    } else {
        foreach ($applications as $application) {
            if ($application['id'] == $activeCompanyId) {
                $activeEntity = $application;
                $activeEntity['type'] = 'application';
                break;
            }
        }
    }
}

// Eğer aktif seçim yoksa ilk şirketi veya başvuruyu seç
if (!$activeEntity) {
    if (!empty($companies)) {
        $activeEntity = $companies[0];
        $activeEntity['type'] = 'company';
        $_SESSION['active_company_id'] = $companies[0]['id'];
        $_SESSION['active_company_type'] = 'company';
    } elseif (!empty($applications)) {
        $activeEntity = $applications[0];
        $activeEntity['type'] = 'application';
        $_SESSION['active_company_id'] = $applications[0]['id'];
        $_SESSION['active_company_type'] = 'application';
    }
}

// Hem şirketler hem başvurular varsa göster
if (!empty($companies) || !empty($applications)): 
?>
<div class="p-4 bg-gray-50 border-b border-gray-100">
    
    <!-- Aktif şirket/başvuru gösterimi -->
    <?php if ($activeEntity): ?>
    <div class="relative">
        <div class="bg-white rounded-xl p-3 flex items-center space-x-3 cursor-pointer hover:shadow-md transition-shadow" 
             onclick="toggleCompanyMenu()">
            <div class="text-2xl"><?= $activeEntity['flag_emoji'] ?></div>
            <div class="flex-1">
                <div class="font-medium text-gray-900">
                    <?= $activeEntity['type'] === 'company' ? $activeEntity['company_name'] : $activeEntity['company_name_1'] ?>
                </div>
                <div class="text-xs text-gray-500">
                    <?= $activeEntity['country_name'] ?>
                    <?php if ($activeEntity['type'] === 'application'): ?>
                        - <?= $activeEntity['state_name'] ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($activeEntity['type'] === 'application'): ?>
                <?php
                $status_colors = [
                    'draft' => 'text-gray-500',
                    'pending_payment' => 'text-yellow-500',
                    'paid' => 'text-green-500',
                    'processing' => 'text-blue-500'
                ];
                $status_labels = [
                    'draft' => 'Taslak',
                    'pending_payment' => 'Ödeme Bekliyor',
                    'paid' => 'İşlemde',
                    'processing' => 'İşlemde'
                ];
                ?>
            <?php else: ?>
                <span class="text-xs font-medium text-green-500">Aktif</span>
            <?php endif; ?>
            <svg class="w-5 h-5 text-gray-400 transform transition-transform" id="dropdownArrow" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
            </svg>
        </div>
        
        <!-- Açılır menü -->
        <div id="companyDropdown" class="hidden absolute top-full left-0 right-0 mt-2 bg-white rounded-xl shadow-lg z-50 max-h-64 overflow-y-auto">
            <?php foreach ($companies as $company): ?>
                <?php if ($company['id'] != $activeCompanyId || $activeCompanyType != 'company'): ?>
                <div class="p-3 hover:bg-gray-50 cursor-pointer company-selector flex items-center space-x-3"
                     data-type="company" 
                     data-company-id="<?= $company['id'] ?>">
                    <div class="text-2xl"><?= $company['flag_emoji'] ?></div>
                    <div class="flex-1">
                        <div class="font-medium text-gray-900"><?= $company['company_name'] ?></div>
                        <div class="text-xs text-gray-500"><?= $company['country_name'] ?> - Aktif</div>
                    </div>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>
            
            <?php foreach ($applications as $application): ?>
                <?php if ($application['id'] != $activeCompanyId || $activeCompanyType != 'application'): ?>
                <div class="p-3 hover:bg-gray-50 cursor-pointer company-selector flex items-center space-x-3"
                     data-type="application" 
                     data-application-id="<?= $application['id'] ?>">
                    <div class="text-2xl"><?= $application['flag_emoji'] ?></div>
                    <div class="flex-1">
                        <div class="font-medium text-gray-900"><?= $application['company_name_1'] ?></div>
                        <div class="text-xs text-gray-500"><?= $application['country_name'] ?> - <?= $application['state_name'] ?></div>
                    </div>
                    <?php
                    $status_colors = [
                        'draft' => 'text-gray-500',
                        'pending_payment' => 'text-yellow-500',
                        'paid' => 'text-green-500',
                        'processing' => 'text-blue-500'
                    ];
                    $status_labels = [
                        'draft' => 'Taslak',
                        'pending_payment' => 'Ödeme Bekliyor',
                        'paid' => 'İşlemde',
                        'processing' => 'İşlemde'
                    ];
                    ?>
                    <span class="text-xs font-medium <?= $status_colors[$application['status']] ?? 'text-gray-500' ?>">
                        <?= $status_labels[$application['status']] ?? 'Beklemede' ?>
                    </span>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>
            
            <div class="border-t border-gray-100 mt-1">
                <button onclick="window.location.href='create.php'" 
                        class="w-full p-2.5 text-left hover:bg-gray-50 flex items-center space-x-2 text-blue-600">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                    </svg>
                    <span class="text-xs font-medium">Yeni Şirket Aç</span>
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- JavaScript güncelleme (left-menu.php sonuna eklenecek) -->
<script>
function toggleCompanyMenu() {
    const dropdown = document.getElementById('companyDropdown');
    const arrow = document.getElementById('dropdownArrow');
    
    if (dropdown.classList.contains('hidden')) {
        dropdown.classList.remove('hidden');
        arrow.classList.add('rotate-180');
    } else {
        dropdown.classList.add('hidden');
        arrow.classList.remove('rotate-180');
    }
}

// Sayfa dışına tıklanınca menüyü kapat
document.addEventListener('click', function(event) {
    const dropdown = document.getElementById('companyDropdown');
    const arrow = document.getElementById('dropdownArrow');
    const isClickInside = event.target.closest('.relative');
    
    if (!isClickInside && !dropdown.classList.contains('hidden')) {
        dropdown.classList.add('hidden');
        arrow.classList.remove('rotate-180');
    }
});

// Şirket seçimi
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.company-selector').forEach(item => {
        item.addEventListener('click', function(e) {
            e.stopPropagation();
            
            const type = this.dataset.type;
            const id = type === 'company' ? this.dataset.companyId : this.dataset.applicationId;
            
            // Session'a kaydet ve dashboard'u güncelle
            fetch('ajax/select_company.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    type: type,
                    id: id
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    window.location.href = 'application-detail.php?id=' + id;
                }
            });
        });
    });
});
</script>

<style>
.rotate-180 {
    transform: rotate(180deg);
}
</style>
        <!-- Menü -->
        <nav class="flex-1 p-4 overflow-y-auto">
            <a href="dashboard.php" class="flex items-center px-4 py-3 <?= $current_page === 'dashboard' ? 'bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-600 border border-blue-100' : 'text-gray-700 hover:bg-gray-50' ?> rounded-xl mb-2 transition">
                <div class="w-5 h-5 mr-3 <?= $current_page === 'dashboard' ? 'text-blue-600' : 'text-gray-400' ?>">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                    </svg>
                </div>
                Ana Sayfa
            </a>
            
            <?php
            $companyDetailHref = $activeEntity ? 'application-detail.php?id=' . $activeEntity['id'] : 'dashboard.php';
            ?>
            <a href="<?= $companyDetailHref ?>" class="flex items-center px-4 py-3 <?= $current_page === 'application-detail' ? 'bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-600 border border-blue-100' : 'text-gray-700 hover:bg-gray-50' ?> rounded-xl mb-2 transition">
                <div class="w-5 h-5 mr-3 <?= $current_page === 'application-detail' ? 'text-blue-600' : 'text-gray-400' ?>">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                </div>
                Şirketim
            </a>
            
            <a href="documents.php" class="flex items-center px-4 py-3 <?= $current_page === 'documents' ? 'bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-600 border border-blue-100' : 'text-gray-700 hover:bg-gray-50' ?> rounded-xl mb-2 transition">
                <div class="w-5 h-5 mr-3 <?= $current_page === 'documents' ? 'text-blue-600' : 'text-gray-400' ?>">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                Dokümanlar
            </a>
            
            <a href="my-packages.php" class="flex items-center px-4 py-3 <?= $current_page === 'my-packages' ? 'bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-600 border border-blue-100' : 'text-gray-700 hover:bg-gray-50' ?> rounded-xl mb-2 transition">
                <div class="w-5 h-5 mr-3 <?= $current_page === 'my-packages' ? 'text-blue-600' : 'text-gray-400' ?>">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                    </svg>
                </div>
                Paketlerim
            </a>
            
            <a href="packages.php" class="flex items-center px-4 py-3 <?= $current_page === 'services' ? 'bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-600 border border-blue-100' : 'text-gray-700 hover:bg-gray-50' ?> rounded-xl mb-2 transition">
                <div class="w-5 h-5 mr-3 <?= $current_page === 'services' ? 'text-blue-600' : 'text-gray-400' ?>">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 13.255A23.931 23.931 0 0112 15c-3.183 0-6.22-.62-9-1.745M16 6V4a2 2 0 00-2-2h-4a2 2 0 00-2 2v2m4 6h.01M5 20h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                </div>
                Hizmetler
            </a>
            
            <a href="referrals.php" class="flex items-center px-4 py-3 <?= $current_page === 'referrals' ? 'bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-600 border border-blue-100' : 'text-gray-700 hover:bg-gray-50' ?> rounded-xl mb-2 transition">
                <div class="w-5 h-5 mr-3 <?= $current_page === 'referrals' ? 'text-blue-600' : 'text-gray-400' ?>">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                </div>
                Referanslar
            </a>
            
            <a href="advantages.php" class="flex items-center px-4 py-3 <?= $current_page === 'advantages' ? 'bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-600 border border-blue-100' : 'text-gray-700 hover:bg-gray-50' ?> rounded-xl transition">
                <div class="w-5 h-5 mr-3 <?= $current_page === 'advantages' ? 'text-purple-500' : 'text-purple-500' ?>">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                    </svg>
                </div>
                Avantajlar
            </a>
        </nav>

        <!-- Yardım Alanı -->
        <div class="p-4 border-t border-gray-100">
            <div class="bg-gradient-to-r from-blue-50 to-indigo-50 rounded-xl p-4">
                <div class="flex items-center space-x-3">
                    <div class="w-12 h-12 bg-gradient-to-r from-blue-100 to-indigo-100 rounded-full flex items-center justify-center">
                        <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="font-semibold text-gray-900">Görüşme Planlax</div>
                        <div class="text-sm text-gray-600">Sana yardım etmek için buradayım.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</aside>

<script>
// Mobil menü toggle fonksiyonu
function toggleMobileMenu() {
    const menu = document.getElementById('mobileMenu');
    const overlay = document.getElementById('mobileMenuOverlay');
    
    menu.classList.toggle('active');
    if (overlay) {
        overlay.classList.toggle('hidden');
    }
}
</script>