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

// Eğer session'da seçili şirket yoksa ve kullanıcının şirketleri varsa
// ilk şirketi seçili olarak ayarla
if (!isset($_SESSION['selected_company_id'])) {
    $userCompaniesQuery = "SELECT cr.id FROM company_registrations cr 
                          WHERE cr.user_id = ? ORDER BY cr.created_at DESC LIMIT 1";
    $userCompaniesStmt = $conn->prepare($userCompaniesQuery);
    $userCompaniesStmt->bind_param("i", $_SESSION['user_id']);
    $userCompaniesStmt->execute();
    $userCompaniesResult = $userCompaniesStmt->get_result();
    
    if ($userCompaniesResult->num_rows > 0) {
        $firstCompany = $userCompaniesResult->fetch_assoc();
        $_SESSION['selected_company_id'] = $firstCompany['id'];
        
        // Seçilen şirketin detaylarını session'a kaydet
        $selectedCompanyQuery = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state, 
                               cs.status as application_status, cs.current_step, cs.estimated_completion, cs.notes
                               FROM company_registrations cr 
                               LEFT JOIN company_details cd ON cr.id = cd.registration_id
                               LEFT JOIN company_status cs ON cr.id = cs.registration_id
                               WHERE cr.id = ?";
        
        $selectedCompanyStmt = $conn->prepare($selectedCompanyQuery);
        $selectedCompanyStmt->bind_param("i", $_SESSION['selected_company_id']);
        $selectedCompanyStmt->execute();
        $selectedCompanyResult = $selectedCompanyStmt->get_result();
        
        if ($selectedCompanyResult->num_rows > 0) {
            $_SESSION['selected_company'] = $selectedCompanyResult->fetch_assoc();
        }
    }
}

// Kullanıcının tüm şirketlerini getir (profile menüsü için)
$userCompaniesQuery = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state 
                      FROM company_registrations cr 
                      LEFT JOIN company_details cd ON cr.id = cd.registration_id
                      WHERE cr.user_id = ?
                      ORDER BY cr.created_at DESC";

$userCompaniesStmt = $conn->prepare($userCompaniesQuery);
$userCompaniesStmt->bind_param("i", $_SESSION['user_id']);
$userCompaniesStmt->execute();
$userCompaniesResult = $userCompaniesStmt->get_result();
$userCompanies = [];

while ($row = $userCompaniesResult->fetch_assoc()) {
    $userCompanies[] = $row;
}

// Şirket başvuru durumunu kontrol et ve hazırla
$hasCompany = count($userCompanies) > 0;
$selectedCompanyId = isset($_SESSION['selected_company_id']) ? $_SESSION['selected_company_id'] : 0;

// Şirket başvurusunun durumunu kontrol et
$applicationStatus = "pending"; // varsayılan değer
$currentStep = "";
$estimatedCompletion = "";

if (isset($_SESSION['selected_company'])) {
    $applicationStatus = isset($_SESSION['selected_company']['application_status']) ? 
                         $_SESSION['selected_company']['application_status'] : "pending";
    $currentStep = isset($_SESSION['selected_company']['current_step']) ? 
                   $_SESSION['selected_company']['current_step'] : "";
    $estimatedCompletion = isset($_SESSION['selected_company']['estimated_completion']) ? 
                           $_SESSION['selected_company']['estimated_completion'] : "";
}

// Şirket başvurusu durumlarını ve adımlarını tanımla
$statusLabels = [
    'pending' => 'Beklemede',
    'in_progress' => 'İşlemde',
    'documents_required' => 'Belge Bekleniyor',
    'payment_required' => 'Ödeme Bekleniyor',
    'completed' => 'Tamamlandı',
    'rejected' => 'Reddedildi',
    'cancelled' => 'İptal Edildi'
];

$statusColors = [
    'pending' => 'bg-amber-100 text-amber-800 border-amber-300',
    'in_progress' => 'bg-blue-100 text-blue-800 border-blue-300',
    'documents_required' => 'bg-purple-100 text-purple-800 border-purple-300',
    'payment_required' => 'bg-orange-100 text-orange-800 border-orange-300',
    'completed' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
    'rejected' => 'bg-red-100 text-red-800 border-red-300',
    'cancelled' => 'bg-gray-100 text-gray-800 border-gray-300'
];

// Status durumunu etiket ve rengini belirle
$statusLabel = isset($statusLabels[$applicationStatus]) ? $statusLabels[$applicationStatus] : 'Beklemede';
$statusColor = isset($statusColors[$applicationStatus]) ? $statusColors[$applicationStatus] : 'bg-gray-100 text-gray-800 border-gray-300';

// Seçilen şirket için başvuru adımlarını kontrol et
$companySteps = [];

if ($selectedCompanyId > 0) {
    // Başvuru adımlarını veritabanından al
    $stepsQuery = "SELECT cp.*, cd.company_type, cd.state 
                  FROM company_registrations cr 
                  LEFT JOIN company_payments cp ON cr.id = cp.registration_id 
                  LEFT JOIN company_details cd ON cr.id = cd.registration_id 
                  WHERE cr.id = ?";
    
    $stepsStmt = $conn->prepare($stepsQuery);
    $stepsStmt->bind_param("i", $selectedCompanyId);
    $stepsStmt->execute();
    $stepsResult = $stepsStmt->get_result();
    
    if ($stepsResult->num_rows > 0) {
        $companySteps = $stepsResult->fetch_assoc();
    }
    
    // Dokümanları al
    $documentsQuery = "SELECT * FROM company_documents WHERE registration_id = ?";
    $documentsStmt = $conn->prepare($documentsQuery);
    $documentsStmt->bind_param("i", $selectedCompanyId);
    $documentsStmt->execute();
    $documentsResult = $documentsStmt->get_result();
    $documents = [];
    
    while ($doc = $documentsResult->fetch_assoc()) {
        $documents[] = $doc;
    }
}
$pageTitle = "Şirketinizi Yönetin !";

function getCompanyDocumentsDetailedCount($conn, $registrationId) {
    // Belge tipine göre sayıları getir
    $documentsQuery = "SELECT 
                         document_type,
                         COUNT(*) as count,
                         SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
                         SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                         SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count
                       FROM company_documents 
                       WHERE registration_id = ?
                       GROUP BY document_type";
    
    $documentsStmt = $conn->prepare($documentsQuery);
    $documentsStmt->bind_param("i", $registrationId);
    $documentsStmt->execute();
    $documentsResult = $documentsStmt->get_result();
    
    $documentCounts = [
        'total' => 0,
        'approved' => 0,
        'pending' => 0,
        'rejected' => 0,
        'by_type' => []
    ];
    
    while ($row = $documentsResult->fetch_assoc()) {
        $documentCounts['total'] += $row['count'];
        $documentCounts['approved'] += $row['approved_count'];
        $documentCounts['pending'] += $row['pending_count'];
        $documentCounts['rejected'] += $row['rejected_count'];
        
        $documentCounts['by_type'][$row['document_type']] = [
            'count' => $row['count'],
            'approved' => $row['approved_count'],
            'pending' => $row['pending_count'],
            'rejected' => $row['rejected_count']
        ];
    }
    
    return $documentCounts;
}

$documentDetails = [];
if (isset($_SESSION['selected_company_id'])) {
    $companyId = $_SESSION['selected_company_id']; 
    $documentDetails = getCompanyDocumentsDetailedCount($conn, $companyId);
}
?>
<?php include "header.php"; ?>

<style>
/* Modern ve Yaratıcı Tasarım Stilleri */
:root {
  --primary: #4F46E5;
  --primary-hover: #4338CA;
  --success: #10B981;
  --warning: #F59E0B;
  --info: #0EA5E9;
  --danger: #EF4444;
  --light: #F9FAFB;
  --dark: #111827;
  --gray: #6B7280;
}

/* Şirket Kurulum Süreci Kartı */
.process-card {
  background: linear-gradient(135deg, #fff 0%, #f9fafb 100%);
  border-radius: 16px;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05);
  border: 1px solid rgba(209, 213, 219, 0.5);
  padding: 2rem;
  transition: all 0.3s ease;
}

.process-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
}

/* Modern Progress Bar */
.progress-track {
  height: 6px;
  background: linear-gradient(to right, #e5e7eb 0%, #e5e7eb 100%);
  border-radius: 999px;
  position: relative;
  margin: 2rem 0;
}

.progress-fill {
  height: 100%;
  background: linear-gradient(to right, #10B981 0%, #059669 100%);
  border-radius: 999px;
  position: absolute;
  top: 0;
  left: 0;
  transition: width 1s ease;
}

/* Adım Noktaları */
.step-point {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  position: relative;
  z-index: 10;
  transition: all 0.3s ease;
  border: 3px solid #fff;
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.step-point.active {
  background: linear-gradient(135deg, #10B981 0%, #059669 100%);
  color: white;
  transform: scale(1.1);
}

.step-point.completed {
  background: linear-gradient(135deg, #059669 0%, #047857 100%);
  color: white;
}

.step-point.inactive {
  background: linear-gradient(135deg, #F9FAFB 0%, #F3F4F6 100%);
  color: #9CA3AF;
  border-color: #E5E7EB;
}

/* Bilgi Kartları */
.info-card {
  border-radius: 12px;
  padding: 1.5rem;
  transition: all 0.3s ease;
  border-width: 1px;
  border-style: solid;
  position: relative;
  overflow: hidden;
}

.info-card:before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  width: 8px;
  height: 100%;
  border-top-left-radius: 12px;
  border-bottom-left-radius: 12px;
}

.info-card.info-blue {
  background-color: rgba(14, 165, 233, 0.05);
  border-color: rgba(14, 165, 233, 0.3);
}

.info-card.info-blue:before {
  background: linear-gradient(to bottom, #0EA5E9, #0284C7);
}

.info-card.info-purple {
  background-color: rgba(168, 85, 247, 0.05);
  border-color: rgba(168, 85, 247, 0.3);
}

.info-card.info-purple:before {
  background: linear-gradient(to bottom, #A855F7, #9333EA);
}

.info-card.info-yellow {
  background-color: rgba(245, 158, 11, 0.05);
  border-color: rgba(245, 158, 11, 0.3);
}

.info-card.info-yellow:before {
  background: linear-gradient(to bottom, #F59E0B, #D97706);
}

.info-card.info-green {
  background-color: rgba(16, 185, 129, 0.05);
  border-color: rgba(16, 185, 129, 0.3);
}

.info-card.info-green:before {
  background: linear-gradient(to bottom, #10B981, #059669);
}

/* Sonraki Adımlar Listesi */
.next-steps-list {
  counter-reset: step-counter;
  list-style: none;
  padding: 0;
}

.next-step-item {
  counter-increment: step-counter;
  position: relative;
  padding-left: 3rem;
  margin-bottom: 1.5rem;
  padding-bottom: 1.5rem;
  border-bottom: 1px dashed rgba(209, 213, 219, 0.5);
}

.next-step-item:last-child {
  margin-bottom: 0;
  padding-bottom: 0;
  border-bottom: none;
}

.next-step-item:before {
  content: counter(step-counter);
  background: linear-gradient(135deg, #4F46E5 0%, #4338CA 100%);
  color: white;
  width: 2rem;
  height: 2rem;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  position: absolute;
  left: 0;
  top: 0;
  font-weight: bold;
  font-size: 0.875rem;
}

/* Help Card */
.help-card {
  background: linear-gradient(135deg, #4F46E5 0%, #4338CA 100%);
  color: white;
  border-radius: 16px;
  padding: 1.5rem;
  position: relative;
  overflow: hidden;
}

.help-card:before {
  content: '';
  position: absolute;
  top: -50px;
  right: -50px;
  width: 150px;
  height: 150px;
  background: rgba(255, 255, 255, 0.1);
  border-radius: 50%;
}

.help-card:after {
  content: '';
  position: absolute;
  bottom: -80px;
  left: -80px;
  width: 200px;
  height: 200px;
  background: rgba(255, 255, 255, 0.05);
  border-radius: 50%;
}

.help-card-content {
  position: relative;
  z-index: 10;
}

.help-btn-white {
  background: white;
  color: #4F46E5;
  transition: all 0.3s ease;
}

.help-btn-white:hover {
  background: rgba(255, 255, 255, 0.9);
  transform: translateY(-2px);
}

.help-btn-outline {
  background: transparent;
  color: white;
  border: 1px solid rgba(255, 255, 255, 0.5);
  transition: all 0.3s ease;
}

.help-btn-outline:hover {
  background: rgba(255, 255, 255, 0.1);
  transform: translateY(-2px);
}

/* Tanıtım Banner */
.promo-banner {
  background: linear-gradient(135deg, #4F46E5 0%, #4338CA 100%);
  border-radius: 16px;
  overflow: hidden;
  position: relative;
  min-height: 300px;
  display: flex;
  align-items: center;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
}

.promo-content {
  padding: 2.5rem;
  color: white;
  position: relative;
  z-index: 10;
  max-width: 600px;
}

.promo-title {
  font-size: 2.5rem;
  font-weight: 800;
  line-height: 1.2;
  margin-bottom: 1rem;
  background: linear-gradient(135deg, #FFFFFF 0%, #E5E7EB 100%);
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
}

.promo-subtitle {
  font-size: 1.25rem;
  font-weight: 600;
  margin-bottom: 1.5rem;
  color: rgba(255, 255, 255, 0.9);
}

.promo-desc {
  margin-bottom: 2rem;
  color: rgba(255, 255, 255, 0.8);
  font-size: 1.1rem;
  line-height: 1.6;
}

.promo-btn {
  background: white;
  color: #4F46E5;
  padding: 0.75rem 1.5rem;
  border-radius: 9999px;
  font-weight: 600;
  transition: all 0.3s ease;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
}

.promo-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
}

.promo-link {
  color: rgba(255, 255, 255, 0.8);
  text-decoration: underline;
  margin-left: 1rem;
  transition: all 0.3s ease;
}

.promo-link:hover {
  color: white;
}

.promo-decoration {
  position: absolute;
  right: 0;
  top: 0;
  height: 100%;
  width: 40%;
  overflow: hidden;
}

.promo-circles {
  position: absolute;
  width: 400px;
  height: 400px;
  right: -100px;
  top: -100px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.05);
}

.promo-circles:before {
  content: '';
  position: absolute;
  width: 300px;
  height: 300px;
  right: -150px;
  bottom: -150px;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.05);
}

.promo-graphic {
  position: absolute;
  bottom: -20px;
  right: 20px;
  width: 340px;
  height: 340px;
  background-image: url('data:image/svg+xml;base64,PHN2ZyB3aWR0aD0iMzQwIiBoZWlnaHQ9IjM0MCIgdmlld0JveD0iMCAwIDM0MCAzNDAiIGZpbGw9Im5vbmUiIHhtbG5zPSJodHRwOi8vd3d3LnczLm9yZy8yMDAwL3N2ZyI+PHJlY3Qgd2lkdGg9IjM0MCIgaGVpZ2h0PSIzNDAiIHJ4PSIyMCIgZmlsbD0id2hpdGUiIGZpbGwtb3BhY2l0eT0iMC4xIi8+PC9zdmc+');
  opacity: 0.8;
}

/* Özellikler Grid */
.features-section {
  padding: 3rem 0;
}

.features-heading {
  text-align: center;
  margin-bottom: 3rem;
}

.features-title {
  font-size: 2rem;
  font-weight: 800;
  color: #111827;
  margin-bottom: 0.5rem;
}

.features-desc {
  font-size: 1.1rem;
  color: #6B7280;
  max-width: 700px;
  margin: 0 auto;
}

.features-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 2rem;
}

.feature-card {
  background: white;
  border-radius: 16px;
  padding: 1.5rem;
  transition: all 0.3s ease;
  border: 1px solid rgba(209, 213, 219, 0.5);
  display: flex;
  flex-direction: column;
  height: 100%;
}

.feature-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
}

.feature-icon {
  width: 60px;
  height: 60px;
  background: linear-gradient(135deg, rgba(79, 70, 229, 0.1) 0%, rgba(67, 56, 202, 0.1) 100%);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1rem;
}

.feature-icon svg {
  width: 30px;
  height: 30px;
  color: #4F46E5;
}

.feature-title {
  font-size: 1.25rem;
  font-weight: 700;
  color: #111827;
  margin-bottom: 0.5rem;
}

.feature-desc {
  color: #6B7280;
  line-height: 1.6;
  flex-grow: 1;
}

/* Workflow Steps */
.workflow-section {
  padding: 3rem 0;
}

.workflow-steps {
  position: relative;
  padding-left: 3rem;
  border-left: 4px solid #E5E7EB;
  margin-top: 3rem;
}

.workflow-step {
  position: relative;
  padding-bottom: 3rem;
}

.workflow-step:last-child {
  padding-bottom: 0;
}

.workflow-step:before {
  content: '';
  position: absolute;
  width: 2rem;
  height: 2rem;
  background: white;
  border: 4px solid #4F46E5;
  border-radius: 50%;
  left: -4.1rem;
  top: 0;
}

.workflow-step:after {
  content: '';
  position: absolute;
  width: 1rem;
  height: 1px;
  background: #E5E7EB;
  left: -2rem;
  top: 1rem;
}

.workflow-step-content {
  background: white;
  border-radius: 16px;
  padding: 1.5rem;
  border: 1px solid rgba(209, 213, 219, 0.5);
  transition: all 0.3s ease;
}

.workflow-step:hover .workflow-step-content {
  transform: translateY(-5px);
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
}

.workflow-step-number {
  position: absolute;
  width: 2rem;
  height: 2rem;
  background: #4F46E5;
  color: white;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: bold;
  font-size: 0.875rem;
  left: -4.1rem;
  top: 0;
  z-index: 10;
}

.workflow-step-title {
  font-size: 1.25rem;
  font-weight: 700;
  color: #111827;
  margin-bottom: 0.5rem;
}

.workflow-step-desc {
  color: #6B7280;
  line-height: 1.6;
}

/* Animasyonlar */
@keyframes pulse {
  0% {
    transform: scale(1);
    opacity: 1;
  }
  50% {
    transform: scale(1.05);
    opacity: 0.8;
  }
  100% {
    transform: scale(1);
    opacity: 1;
  }
}

.animate-pulse {
  animation: pulse 2s infinite;
}

/* Duyarlı Tasarım */
@media (max-width: 768px) {
  .promo-decoration {
    display: none;
  }
  
  .promo-content {
    max-width: 100%;
  }
  
  .workflow-steps {
    padding-left: 2rem;
  }
  
  .workflow-step:before,
  .workflow-step-number {
    left: -3.1rem;
  }
  
  .workflow-step:after {
    left: -1.5rem;
  }
}
</style>

<main class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12">
  <!-- Yetki yok uyarısı -->
  <?php if (isset($_GET['bilgi']) && $_GET['bilgi'] == 'yetkiyok'): ?>
  <div class="mb-6 rounded-lg bg-orange-50 p-4 text-orange-700 shadow-sm border border-orange-200">
    <div class="flex items-center gap-3">
      <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-orange-500">
        <circle cx="12" cy="12" r="10"></circle>
        <line x1="12" y1="8" x2="12" y2="12"></line>
        <line x1="12" y1="16" x2="12.01" y2="16"></line>
      </svg>
      <div>
        <h4 class="text-base font-semibold">Yetkisiz İşlem!</h4>
        <p class="text-sm mt-1">Bu işlemi gerçekleştirebilmek için önce bir şirket açmanız gerekmektedir. Şirket kurulumu için "Paket Satın Al" butonunu kullanabilirsiniz.</p>
        <a href="ulke-secimi.php" class="mt-3 inline-flex items-center rounded-md bg-gradient-to-r from-orange-600 to-orange-500 px-4 py-2 text-sm font-medium text-white hover:from-orange-700 hover:to-orange-600 shadow-md hover:shadow-lg transition-all duration-300">
          Hemen Şirket Kur
        </a>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <div class="2xl:flex 2xl:space-x-[48px]">
    <?php if ($hasCompany): ?>
    <!-- ŞİRKETİ VARSA -->
    <section class="mb-6 2xl:mb-0 2xl:flex-1">
      <!-- Şirket Bilgileri Kartı -->
<!-- Şirket Bilgileri Kartı - Geliştirilmiş Versiyon -->
<div class="bg-white p-6 rounded-xl shadow-md border border-gray-100 hover:shadow-lg transition-all duration-300 transform hover:-translate-y-1">
  <div class="flex flex-col md:flex-row justify-between gap-4">
    <!-- Sol Kısım: Şirket Temel Bilgileri -->
    <div class="flex-grow">
      <h2 class="text-2xl font-bold text-gray-900 bg-gradient-to-r from-indigo-600 to-indigo-500 bg-clip-text text-transparent">
        <?php 
        echo isset($_SESSION['selected_company']) && !empty($_SESSION['selected_company']['company_name']) 
            ? htmlspecialchars($_SESSION['selected_company']['company_name']) 
            : "Şirketiniz";
        ?>
      </h2>
      
      <div class="mt-2 grid grid-cols-1 md:grid-cols-2 gap-4">
        <!-- Şirket Türü ve Eyalet -->
        <div>
          <p class="text-gray-600">
            <span class="inline-block w-24 font-medium text-gray-700">Şirket Türü:</span>
            <?php 
            if (isset($_SESSION['selected_company']) && !empty($_SESSION['selected_company']['company_type'])) {
                $companyTypes = [
                    'llc' => 'Limited Liability Company (LLC)',
                    'c-corp' => 'C Corporation',
                    's-corp' => 'S Corporation',
                    'other' => 'Diğer'
                ];
                $companyType = isset($companyTypes[$_SESSION['selected_company']['company_type']]) ? 
                            $companyTypes[$_SESSION['selected_company']['company_type']] : 
                            ucfirst($_SESSION['selected_company']['company_type']);
                
                echo $companyType;
            } else {
                echo "<span class='text-gray-400'>Belirtilmemiş</span>";
            }
            ?>
          </p>
          
          <p class="text-gray-600 mt-1">
            <span class="inline-block w-24 font-medium text-gray-700">Eyalet:</span>
            <?php 
            if (isset($_SESSION['selected_company']) && !empty($_SESSION['selected_company']['state'])) {
                $states = [
                    'delaware' => 'Delaware',
                    'wyoming' => 'Wyoming',
                    'nevada' => 'Nevada',
                    'california' => 'California',
                    'florida' => 'Florida',
                    'texas' => 'Texas',
                    'new-york' => 'New York'
                ];
                $state = isset($states[$_SESSION['selected_company']['state']]) ? 
                        $states[$_SESSION['selected_company']['state']] : 
                        ucfirst($_SESSION['selected_company']['state']);
                
                echo $state;
            } else {
                echo "<span class='text-gray-400'>Belirtilmemiş</span>";
            }
            ?>
          </p>
        </div>
        
        <!-- Şirket Kuruluş Bilgileri -->
        <div>
          <p class="text-gray-600">
            <span class="inline-block w-24 font-medium text-gray-700">Durum:</span>
            <span class="<?php echo $statusColor; ?> px-2 py-0.5 rounded-full text-xs">
              <?php echo $statusLabel; ?>
            </span>
          </p>
          
          <p class="text-gray-600 mt-1">
            <span class="inline-block w-24 font-medium text-gray-700">Kuruluş:</span>
            <?php 
            // Şirket kuruluş tarihi (varsa)
            if (isset($companySteps['created_at'])) {
                echo date('d.m.Y', strtotime($companySteps['created_at']));
            } else {
                echo "<span class='text-gray-400'>İşlemde</span>";
            }
            ?>
          </p>
        </div>
      </div>
      
      <!-- Adres ve İletişim -->
      <div class="mt-4 border-t border-gray-100 pt-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <!-- Kayıtlı Adres -->
          <div>
            <p class="text-sm font-medium text-gray-700">Kayıtlı Adres:</p>
            <p class="text-gray-600 text-sm mt-1">
              <?php 
              // Adres bilgilerini göster (varsa)
              $addressQuery = "SELECT * FROM company_addresses WHERE registration_id = ? AND is_primary = 1 LIMIT 1";
              $addressStmt = $conn->prepare($addressQuery);
              $addressStmt->bind_param("i", $selectedCompanyId);
              $addressStmt->execute();
              $addressResult = $addressStmt->get_result();
              
              if ($addressResult->num_rows > 0) {
                  $address = $addressResult->fetch_assoc();
                  echo htmlspecialchars($address['street']) . '<br>';
                  if (!empty($address['street2'])) {
                      echo htmlspecialchars($address['street2']) . '<br>';
                  }
                  echo htmlspecialchars($address['city'] . ', ' . $address['state'] . ' ' . $address['zip_code']) . '<br>';
                  echo htmlspecialchars($address['country']);
              } else {
                  echo "<span class='text-gray-400'>Adres bilgisi bulunmuyor</span>";
              }
              ?>
            </p>
          </div>
          
          <!-- Dosya Numarası & EIN -->
          <div>
            <p class="text-sm font-medium text-gray-700">Yasal Bilgiler:</p>
            <p class="text-gray-600 text-sm mt-1">
              <?php 
              // Dosya numarası / Kayıt numarası
              $fileNumber = isset($companySteps['file_number']) ? $companySteps['file_number'] : null;
              $ein = isset($companySteps['ein_number']) ? $companySteps['ein_number'] : null;
              
              if ($fileNumber) {
                  echo "Dosya No: " . htmlspecialchars($fileNumber) . '<br>';
              }
              
              if ($ein) {
                  echo "EIN: " . htmlspecialchars($ein);
              } else if ($applicationStatus == 'completed') {
                  echo "EIN: <span class='text-gray-400'>Henüz alınmadı</span>";
              }
              
              if (!$fileNumber && !$ein) {
                  echo "<span class='text-gray-400'>Şirket kurulum aşamasında</span>";
              }
              ?>
            </p>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Sağ Kısım: Durum ve Hızlı Eylemler -->
    <div class="md:w-64 flex flex-col">
      <!-- Durum Kartı -->
      <div class="border border-gray-200 rounded-lg p-4 bg-gray-50">
        <div class="flex flex-col">
          <div class="flex items-center mb-2">
            <div class="h-3 w-3 rounded-full <?php echo $applicationStatus == 'completed' ? 'bg-green-500' : ($applicationStatus == 'in_progress' ? 'bg-blue-500' : ($applicationStatus == 'documents_required' ? 'bg-yellow-500' : 'bg-gray-500')); ?> mr-2"></div>
            <span class="text-sm font-medium text-gray-700">Şirket Durumu</span>
          </div>
          
          <div class="text-center py-2">
            <div class="text-2xl font-bold text-gray-900">
              <?php
              if ($applicationStatus == 'completed') {
                  echo "100%";
              } elseif ($applicationStatus == 'in_progress') {
                  echo "60%";
              } elseif ($applicationStatus == 'documents_required') {
                  if (isset($documentDetails['pending']) && $documentDetails['pending'] >= 3) {
                      echo "25%";
                  } else {
                      echo "5%";
                  }
              } else {
                  echo "0%";
              }
              ?>
            </div>
            <div class="text-sm text-gray-600">tamamlandı</div>
          </div>
        </div>
        
        <div class="mt-2 text-xs text-gray-500">
          <?php if (!empty($estimatedCompletion) && $applicationStatus != 'completed'): ?>
          <p>Tahmini tamamlanma: <span class="font-medium"><?php echo date('d.m.Y', strtotime($estimatedCompletion)); ?></span></p>
          <?php endif; ?>
          
          <?php if (isset($_SESSION['selected_company']['notes']) && !empty($_SESSION['selected_company']['notes'])): ?>
          <p class="mt-1 text-amber-600 font-medium">Not: <?php echo htmlspecialchars(substr($_SESSION['selected_company']['notes'], 0, 50)); ?><?php if (strlen($_SESSION['selected_company']['notes']) > 50) echo '...'; ?></p>
          <?php endif; ?>
        </div>
      </div>
      
      <!-- Hızlı Eylemler -->
      <div class="mt-4 flex flex-col space-y-2">
        <a href="documents.php?id=<?php echo $selectedCompanyId; ?>" class="text-sm bg-indigo-50 hover:bg-indigo-100 text-indigo-600 font-medium py-2 px-4 rounded-lg flex items-center transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd" />
          </svg>
          Belgeleri Görüntüle
        </a>
        
        <a href="contact.php" class="text-sm bg-green-50 hover:bg-green-100 text-green-600 font-medium py-2 px-4 rounded-lg flex items-center transition-all">
          <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
          </svg>
          Destek Talebi Oluştur
        </a>
      </div>
    </div>
  </div>
</div>
      <!-- Modern Adım Gösterge Çubuğu -->
      <div class="mt-8 process-card">
        <h3 class="text-xl font-bold mb-6 text-gray-900">Şirket Kurulum Süreci</h3>
        
        <!-- Progress Bar -->
        <div class="relative">
          <?php
          // İlerleme durumuna göre tamamlanma yüzdesini belirle
          $completionPercent = 0;
          if ($applicationStatus == 'pending') {
              $completionPercent = 0;
          }
          elseif ($applicationStatus == 'documents_required') {
              $completionPercent = 5;
              if(isset($documentDetails['pending']) && $documentDetails['pending'] >= 3){
                $completionPercent = 25;
              }
          } elseif ($applicationStatus == 'in_progress') {
              $completionPercent = 50;
          } elseif ($applicationStatus == 'completed') {
              $completionPercent = 100;
          } else {
              // Diğer durumlar için varsayılan
              $completionPercent = 0;
          }
          ?>
          
          <!-- Ana progress track -->
          <div class="progress-track">
            <div class="progress-fill" style="width: <?php echo $completionPercent; ?>%"></div>
          </div>
          
          <!-- Adımlar -->
          <div class="relative flex justify-between items-center mt-4">
            <!-- Adım 1: Belge Yükleme -->
            <div class="flex flex-col items-center relative z-10">
              <div class="step-point <?php echo $completionPercent > 5 ? 'completed' : ($completionPercent == 5 ? 'active' : 'inactive'); ?>">
                <?php if ($completionPercent > 5): ?>
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                  </svg>
                <?php else: ?>
                  <span>1</span>
                <?php endif; ?>
              </div>
              <span class="text-sm font-medium mt-2 text-center w-24"><?php echo $completionPercent >= 5 ? '<span class="text-success-600 font-bold">Belge Yükleme</span>' : 'Belge Yükleme'; ?></span>
            </div>
            
            <!-- Adım 2: Belge Kontrolü -->
            <div class="flex flex-col items-center relative z-10">
              <div class="step-point <?php echo $completionPercent > 25 ? 'completed' : ($completionPercent >= 25 ? 'active' : 'inactive'); ?>">
                <?php if ($completionPercent > 25): ?>
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                  </svg>
                <?php else: ?>
                  <span>2</span>
                <?php endif; ?>
              </div>
              <span class="text-sm font-medium mt-2 text-center w-24"><?php echo $completionPercent >= 25 ? '<span class="text-success-600 font-bold">Belge Kontrolü</span>' : 'Belge Kontrolü'; ?></span>
            </div>
            
            <!-- Adım 3: Şirket Açılışı -->
            <div class="flex flex-col items-center relative z-10">
              <div class="step-point <?php echo $completionPercent > 50 ? 'completed' : ($completionPercent >= 50 ? 'active' : 'inactive'); ?>">
                <?php if ($completionPercent > 50): ?>
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                  </svg>
                <?php else: ?>
                  <span>3</span>
                <?php endif; ?>
              </div>
              <span class="text-sm font-medium mt-2 text-center w-24"><?php echo $completionPercent >= 50 ? '<span class="text-success-600 font-bold">Şirket Açılışı</span>' : 'Şirket Açılışı'; ?></span>
            </div>
            
            <!-- Adım 4: Şirket Açıldı -->
            <div class="flex flex-col items-center relative z-10">
              <div class="step-point <?php echo $completionPercent >= 100 ? 'completed' : ($completionPercent == 100 ? 'active' : 'inactive'); ?>">
                <?php if ($completionPercent >= 100): ?>
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                  </svg>
                <?php else: ?>
                  <span>4</span>
                <?php endif; ?>
              </div>
              <span class="text-sm font-medium mt-2 text-center w-24"><?php echo $completionPercent >= 100 ? '<span class="text-success-600 font-bold">Şirket Açıldı</span>' : 'Şirket Açıldı'; ?></span>
            </div>
          </div>
        </div>
        
        <!-- Durum Mesajı ve Bilgi Kutusu -->
        <div class="mt-10">
          <?php if ($applicationStatus == 'documents_required' && isset($documentDetails['pending']) && $documentDetails['pending'] < 3): ?>
            <div class="info-card info-blue">
              <div class="flex items-start">
                <div class="flex-shrink-0 mr-3">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                </div>
                <div>
                  <h4 class="text-blue-800 font-bold text-lg">Belge Yüklemesi Gerekiyor</h4>
                  <p class="text-blue-700 mt-2">
                    <?php 
                    if (isset($_SESSION['selected_company']['notes'])) {
                      echo '<strong>Destek Ekibi Notu:</strong><br>'.$_SESSION['selected_company']['notes'].'<br><br>';
                    }
                    ?>
                    Şirket kurulum işlemlerinin başlaması için gerekli belgeleri yüklemeniz gerekmektedir. Daha önce yükleme yaptıysanız döküman sayfasından kontrol ediniz.
                  </p>
                  <a href="documents.php?id=<?php echo $selectedCompanyId; ?>" class="mt-4 inline-flex items-center px-5 py-2.5 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-gradient-to-r from-blue-600 to-blue-500 hover:from-blue-700 hover:to-blue-600 transition-all duration-300">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                      <path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                    </svg>
                    Belge Yükle
                  </a>
                </div>
              </div>
            </div>
          <?php elseif (isset($documentDetails['pending']) && $documentDetails['pending'] >= 3 && $applicationStatus == 'documents_required'): ?>
            <div class="info-card info-purple">
              <div class="flex items-start">
                <div class="flex-shrink-0 mr-3">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-purple-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                  </svg>
                </div>
                <div>
                  <h4 class="text-purple-800 font-bold text-lg">Belgeleriniz İnceleniyor</h4>
                  <p class="text-purple-700 mt-2">Yüklediğiniz belgeler uzmanlarımız tarafından inceleniyor. Bu süreç 1-2 iş günü sürebilir. İnceleme sonucunda size bilgi verilecektir.</p>
                  <div class="mt-4 bg-purple-200 rounded-lg p-3">
                    <div class="flex items-center">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-purple-700 mr-2" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                      </svg>
                      <span class="text-purple-800 font-medium">Bekleyen belge sayısı: <?php echo isset($documentDetails['pending']) ? $documentDetails['pending'] : '0'; ?></span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php elseif ($applicationStatus == 'in_progress'): ?>
            <div class="info-card info-yellow">
              <div class="flex items-start">
                <div class="flex-shrink-0 mr-3">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-yellow-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                </div>
                <div>
                  <h4 class="text-yellow-800 font-bold text-lg">Şirket Açılış İşlemleri Devam Ediyor</h4>
                  <p class="text-yellow-700 mt-2">Şirketinizin açılış işlemleri resmi kurumlar nezdinde devam ediyor. Bu süreç yaklaşık <?php echo !empty($estimatedCompletion) ? 'tahmini <strong>' . date('d.m.Y', strtotime($estimatedCompletion)) . '</strong> tarihinde' : '3-5 iş günü içinde'; ?> tamamlanacaktır.</p>
                  
                  <div class="mt-4 flex items-center">
                    <div class="relative pt-1 flex-grow mr-4">
                      <div class="overflow-hidden h-2 text-xs flex rounded bg-yellow-200">
                        <div style="width: 60%" class="shadow-none flex flex-col text-center whitespace-nowrap text-white justify-center bg-yellow-500"></div>
                      </div>
                    </div>
                    <span class="text-yellow-800 font-medium">%60</span>
                  </div>
                </div>
              </div>
            </div>
          <?php elseif ($applicationStatus == 'completed'): ?>
            <div class="info-card info-green">
              <div class="flex items-start">
                <div class="flex-shrink-0 mr-3">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                </div>
                <div>
                  <h4 class="text-green-800 font-bold text-lg">Şirketiniz Başarıyla Kuruldu!</h4>
                  <p class="text-green-700 mt-2">Tebrikler! Şirketiniz başarıyla kuruldu. Tüm belgelere ve şirket bilgilerine aşağıdaki butondan ulaşabilirsiniz.</p>
                  
                  <div class="mt-4 bg-green-200 rounded-lg p-3">
                    <div class="flex items-center">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-green-700 mr-2" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0
                          2.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                      </svg>
                      <span class="text-green-800 font-medium">Şirket kurulumu tamamlandı!</span>
                    </div>
                  </div>
                  
                  <a href="documents.php?id=<?php echo $selectedCompanyId; ?>" class="mt-4 inline-flex items-center px-5 py-2.5 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-gradient-to-r from-green-600 to-green-500 hover:from-green-700 hover:to-green-600 transition-all duration-300">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                      <path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4zm2 6a1 1 0 011-1h6a1 1 0 110 2H7a1 1 0 01-1-1zm1 3a1 1 0 100 2h6a1 1 0 100-2H7z" clip-rule="evenodd" />
                    </svg>
                    Şirket Belgelerini Görüntüle
                  </a>
                </div>
              </div>
            </div>
          <?php endif; ?>
        </div>
      </div>
      
      <!-- Sonraki Adımlar ve Yardım Bilgileri -->
      <div class="mt-8 grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Sonraki Adımlar -->
        <div class="bg-white p-6 rounded-xl shadow-md border border-gray-100 hover:shadow-lg transition-all duration-300">
          <h3 class="text-lg font-bold mb-4 flex items-center text-gray-900">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6" />
            </svg>
            Sonraki Adımlar
          </h3>
          <ul class="next-steps-list">
            <?php if ($applicationStatus == 'pending' || $applicationStatus == 'documents_required'): ?>
            <li class="next-step-item">
              <div>
                <p class="font-semibold text-gray-900">Gerekli belgeleri yükleyin</p>
                <p class="text-gray-600 mt-1">Kimlik, adres ve şirket bilgilerinizi doğrulayan belgeleri yükleyin. Bu adım şirket kurulum sürecinin başlaması için çok önemlidir.</p>
              </div>
            </li>
            <li class="next-step-item">
              <div>
                <p class="font-semibold text-gray-900">İnceleme sürecini takip edin</p>
                <p class="text-gray-600 mt-1">Belgeleriniz yüklendikten sonra ekibimiz tarafından incelenecektir. Bu süreç genellikle 1-2 iş günü sürer.</p>
              </div>
            </li>
            <?php endif; ?>
            
            <?php if ($applicationStatus == 'in_progress'): ?>
            <li class="next-step-item">
              <div>
                <p class="font-semibold text-gray-900">İşlemlerin tamamlanmasını bekleyin</p>
                <p class="text-gray-600 mt-1">Şirket açılış işlemleri resmi kurumlar nezdinde devam ediyor. Bu süreçte sabırlı olmanız önemlidir.</p>
              </div>
            </li>
            <li class="next-step-item">
              <div>
                <p class="font-semibold text-gray-900">Son evrakları gözden geçirin</p>
                <p class="text-gray-600 mt-1">İşlemler tamamlandığında bazı evrakları imzalamanız gerekebilir. Bu adımda hızlı davranmanız sürecin hızlanmasını sağlar.</p>
              </div>
            </li>
            <?php endif; ?>
            
            <?php if ($applicationStatus == 'completed'): ?>
            <li class="next-step-item">
              <div>
                <p class="font-semibold text-gray-900">Banka hesabınızı açın</p>
                <p class="text-gray-600 mt-1">Şirketiniz için ABD'de bir banka hesabı açabilirsiniz. Uzmanlarımız bu konuda size yardımcı olabilir.</p>
              </div>
            </li>
            <li class="next-step-item">
              <div>
                <p class="font-semibold text-gray-900">Vergi yükümlülüklerinizi öğrenin</p>
                <p class="text-gray-600 mt-1">ABD ve Türkiye arasındaki vergi yükümlülüklerinizi öğrenmek için danışmanlarımızla görüşebilirsiniz.</p>
              </div>
            </li>
            <li class="next-step-item">
              <div>
                <p class="font-semibold text-gray-900">İş operasyonlarına başlayın</p>
                <p class="text-gray-600 mt-1">Artık ABD'de yasal bir şirketiniz var! İş faaliyetlerinize başlayabilir ve küresel pazarda yerinizi alabilirsiniz.</p>
              </div>
            </li>
            <?php endif; ?>
          </ul>
        </div>
        
        <!-- Yardım ve Bilgi Kutusu -->
        <div class="help-card">
          <div class="help-card-content">
            <h3 class="text-xl font-bold mb-4 flex items-center">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z" />
              </svg>
              Yardıma mı ihtiyacınız var?
            </h3>
            <p class="mb-6 text-white/90">Şirket kurulum süreciyle ilgili sorularınız için uzmanlarımız 7/24 yanınızda. Size özel çözümler sunmaktan memnuniyet duyarız.</p>
            <div class="flex space-x-4">
              <a href="mailto:destek@amerikadasirket.com" class="help-btn-outline flex items-center justify-center py-2.5 px-4 rounded-md w-1/2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                  <path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z" />
                  <path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z" />
                </svg>
                Email Gönder
              </a>
              <a href="tel:+908505555555" class="help-btn-white flex items-center justify-center py-2.5 px-4 rounded-md w-1/2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                  <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a11 0 01.97.058 1 1 0 001.958-.74l.74-4.435A1 1 0 0117.153 2H19a1 1 0 011 1v18a1 1 0 01-1 1H3a1 1 0 01-1-1V3z" />
                </svg>
                Bizi Arayın
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>
    <?php else: ?>
      <style>
        /* Ülke Slider Ana Stilleri */
.country-slider-container {
  position: relative;
  width: 100%;
  margin-bottom: 2.5rem;
  overflow: hidden;
  border-radius: 16px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
}

.country-slider {
  position: relative;
  height: 480px;
  width: 100%;
}

.slider-item {
  position: absolute;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  opacity: 0;
  z-index: 1;
  transition: opacity 0.8s ease;
}

.slider-item.active {
  opacity: 1;
  z-index: 2;
}

.slider-content {
  display: flex;
  flex-direction: row;
  height: 100%;
}

.slider-text-content {
  flex: 0 0 55%;
  padding: 3rem 4rem;
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.slider-img-content {
  flex: 0 0 45%;
  position: relative;
  overflow: hidden;
}

/* Ülke Logolar */
.slider-country-logo {
  margin-bottom: 1.5rem;
}

.flag-icon {
  width: 60px;
  height: 40px;
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
  border-radius: 4px;
}

/* Metin Stilleri */
.slider-title {
  font-size: 2.5rem;
  font-weight: 800;
  margin-bottom: 0.5rem;
  line-height: 1.2;
}

.slider-subtitle {
  font-size: 1.5rem;
  font-weight: 600;
  margin-bottom: 1rem;
  opacity: 0.9;
}

.slider-description {
  font-size: 1.1rem;
  line-height: 1.6;
  margin-bottom: 2rem;
  opacity: 0.85;
}

/* Buton Stilleri */
.slider-actions {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 1rem;
}

.primary-btn {
  display: inline-flex;
  align-items: center;
  padding: 0.875rem 1.5rem;
  border-radius: 8px;
  font-weight: 600;
  transition: all 0.3s ease;
  color: white;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.primary-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
}

.btn-icon {
  margin-right: 0.5rem;
  font-size: 1.25rem;
}

.info-link {
  font-size: 0.95rem;
  text-decoration: underline;
  transition: opacity 0.3s ease;
  opacity: 0.75;
}

.info-link:hover {
  opacity: 1;
}

/* Amerika Teması */
.usa-theme {
  background: linear-gradient(135deg, #e8f4ff 0%, #d1e6ff 100%);
  color: #1e3a8a;
}

.usa-btn {
  background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%);
}

.usa-theme .info-link {
  color: #1e3a8a;
}

/* Dubai Teması */
.dubai-theme {
  background: linear-gradient(135deg, #fff8e6 0%, #ffecc7 100%);
  color: #92400e;
}

.dubai-btn {
  background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
}

.dubai-theme .info-link {
  color: #92400e;
}

/* İngiltere Teması */
.uk-theme {
  background: linear-gradient(135deg, #f0f0ff 0%, #e0e0ff 100%);
  color: #5b21b6;
}

.uk-btn {
  background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
}

.uk-theme .info-link {
  color: #5b21b6;
}

/* Grafikler ve Dekorasyonlar */
.usa-graphics, .dubai-graphics, .uk-graphics {
  position: relative;
  height: 100%;
  width: 100%;
}

.slider-decoration {
  position: absolute;
  top: -50px;
  right: -50px;
  width: 400px;
  height: 400px;
  border-radius: 50%;
  opacity: 0.05;
  transform: rotate(-15deg);
}

.usa-theme .slider-decoration {
  background: radial-gradient(circle, #1e3a8a 0%, transparent 70%);
}

.dubai-theme .slider-decoration {
  background: radial-gradient(circle, #92400e 0%, transparent 70%);
}

.uk-theme .slider-decoration {
  background: radial-gradient(circle, #5b21b6 0%, transparent 70%);
}

/* Görsel Öğeler */
.usa-building-icon, .dubai-building-icon, .uk-building-icon, 
.usa-dollar-icon, .dubai-palm-icon, .uk-bigben-icon,
.usa-chart-icon, .dubai-chart-icon, .uk-chart-icon {
  position: absolute;
  background-size: contain;
  background-repeat: no-repeat;
  background-position: center;
  filter: drop-shadow(0 4px 8px rgba(0, 0, 0, 0.1));
}

/* Amerika grafikleri */
.usa-building-icon {
  width: 120px;
  height: 120px;
  top: 30%;
  right: 20%;
  background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="%231e3a8a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16"></path><path d="M1 21h22"></path><path d="M7 7h10"></path><path d="M7 11h10"></path><path d="M7 15h10"></path></svg>');
  opacity: 0.8;
}

.usa-dollar-icon {
  width: 80px;
  height: 80px;
  top: 50%;
  right: 40%;
  background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="%231e3a8a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="M12 6v12"></path><path d="M16 10H9.5a2.5 2.5 0 000 5h5a2.5 2.5 0 010 5H8"></path></svg>');
  opacity: 0.7;
}

.usa-chart-icon {
  width: 100px;
  height: 100px;
  bottom: 20%;
  right: 30%;
  background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="%231e3a8a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 3v18h18"></path><path d="M18.7 8l-5.1 5.2-2.8-2.7L7 14.3"></path></svg>');
  opacity: 0.6;
}

/* Dubai grafikleri */
.dubai-building-icon {
  width: 120px;
  height: 120px;
  top: 30%;
  right: 20%;
  background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="%2392400e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 22V6a2 2 0 012-2h8a2 2 0 012 2v16"></path><path d="M6 12H4a2 2 0 00-2 2v6a2 2 0 002 2h2"></path><path d="M18 12h2a2 2 0 012 2v6a2 2 0 01-2 2h-2"></path><path d="M10 6h4"></path><path d="M10 10h4"></path><path d="M10 14h4"></path><path d="M10 18h4"></path></svg>');
  opacity: 0.8;
}

.dubai-palm-icon {
  width: 90px;
  height: 90px;
  top: 50%;
  right: 40%;
  background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="%2392400e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v8"></path><path d="M4.3 10H19.8"></path><path d="M5 19h14"></path><path d="M5 6l6 6"></path><path d="M19 6l-6 6"></path></svg>');
  opacity: 0.7;
}

.dubai-chart-icon {
  width: 100px;
  height: 100px;
  bottom: 20%;
  right: 30%;
  background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="%2392400e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"></rect><line x1="7" y1="2" x2="7" y2="22"></line><line x1="17" y1="2" x2="17" y2="22"></line><line x1="2" y1="12" x2="22" y2="12"></line><line x1="2" y1="7" x2="7" y2="7"></line><line x1="2" y1="17" x2="7" y2="17"></line><line x1="17" y1="17" x2="22" y2="17"></line><line x1="17" y1="7" x2="22" y2="7"></line></svg>');
  opacity: 0.6;
}

/* İngiltere grafikleri */
.uk-building-icon {
  width: 120px;
  height: 120px;
  top: 30%;
  right: 20%;
  background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="%235b21b6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 22h20"></path><path d="M17 2H7l-5 9h5v11h10V11h5l-5-9z"></path><path d="M12 11v11"></path><path d="M7 11l5 3 5-3"></path></svg>');
  opacity: 0.8;
}

.uk-bigben-icon {
  width: 90px;
  height: 90px;
  top: 50%;
  right: 40%;
  background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="%235b21b6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v2"></path><circle cx="12" cy="7" r="3"></circle><path d="M12 10v12"></path><path d="M8 22h8"></path><path d="M9 16l3-2 3 2"></path><path d="M9 13l3-2 3 2"></path></svg>');
  opacity: 0.7;
}

.uk-chart-icon {
  width: 100px;
  height: 100px;
  bottom: 20%;
  right: 30%;
  background-image: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="%235b21b6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><path d="M20.4 14.5L16 10 4 20"></path></svg>');
  opacity: 0.6;
}

/* Navigasyon Butonları */
.slider-nav-buttons {
  position: absolute;
  bottom: 20px;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  gap: 10px;
  z-index: 10;
}

.nav-btn {
  width: 12px;
  height: 12px;
  border-radius: 50%;
  border: none;
  background-color: rgba(255, 255, 255, 0.5);
  cursor: pointer;
  transition: all 0.3s ease;
}

.nav-btn.active {
  transform: scale(1.3);
}

.usa-theme .nav-btn.active {
  background-color: #1e3a8a;
}

.dubai-theme .nav-btn.active {
  background-color: #92400e;
}

.uk-theme .nav-btn.active {
  background-color: #5b21b6;
}

/* Yön Butonları */
.slider-arrow {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  z-index: 10;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background-color: white;
  border: none;
  box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #333;
  transition: all 0.3s ease;
  opacity: 0.7;
}

.slider-arrow:hover {
  opacity: 1;
  transform: translateY(-50%) scale(1.1);
}

.prev-arrow {
  left: 20px;
}

.next-arrow {
  right: 20px;
}

/* Animasyonlar */
@keyframes fadeInUp {
  from {
    opacity: 0;
    transform: translateY(20px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.slider-item.active .slider-title,
.slider-item.active .slider-subtitle,
.slider-item.active .slider-description,
.slider-item.active .slider-actions,
.slider-item.active .slider-country-logo {
  animation: fadeInUp 0.8s forwards;
}

.slider-item.active .slider-subtitle {
  animation-delay: 0.1s;
}

.slider-item.active .slider-description {
  animation-delay: 0.2s;
}

.slider-item.active .slider-actions {
  animation-delay: 0.3s;
}

/* Responsive Tasarım */
@media (max-width: 1024px) {
  .country-slider {
    height: 450px;
  }
  
  .slider-text-content {
    padding: 2rem;
  }
  
  .slider-title {
    font-size: 2rem;
  }
  
  .slider-subtitle {
    font-size: 1.25rem;
  }
  
  .slider-description {
    font-size: 1rem;
  }
}

@media (max-width: 768px) {
  .country-slider {
    height: 480px;
  }
  
  .slider-content {
    flex-direction: column;
  }
      </style>
    <!-- HİÇ ŞİRKETİ YOKSA -->
    <section class="mb-6 2xl:mb-0 2xl:flex-1">
      <!-- Tanıtım Banner -->
    <!-- HİÇ ŞİRKETİ YOKSA -->
<section class="mb-6 2xl:mb-0 2xl:flex-1">
  <!-- Slider Banner -->
  <div class="country-slider-container">
    <div class="country-slider" id="countrySlider">
      <!-- Amerika Slaytı -->
      <div class="slider-item active" data-country="usa">
        <div class="slider-content usa-theme">
          <div class="slider-text-content">
            <div class="slider-country-logo">
            
            </div>
            <h2 class="slider-title">Amerika'da Şirket Kurma Fırsatı </h2>
            <h3 class="slider-subtitle">Global Pazarlara Açılın!</h3>
            <p class="slider-description">
              Amerika'da şirket kurarak vergi avantajlarından faydalanın ve
              uluslararası iş fırsatlarını yakalayın. Delaware, Wyoming veya Nevada
              eyaletlerinde hızlı ve güvenilir şirket kurulumu.
            </p>
            <div class="slider-actions">
              <a href="ulke-secimi.php?country=usa" class="primary-btn usa-btn">
                <span class="btn-icon">→</span> <svg class="flag-icon" viewBox="0 0 512 512">
                <path fill="#f0f0f0" d="M0 85.33h512v341.33H0z"/>
                <g fill="#d80027">
                  <path d="M0 85.33h512v42.66H0zM0 170.66h512v42.67H0zM0 256h512v42.67H0zM0 341.33h512V384H0z"/>
                </g>
                <path fill="#2e52b2" d="M0 85.33h256v196.27H0z"/>
                <path fill="#f0f0f0" d="m99.82 160.62-3.2 9.88H86.25l8.38 6.1-3.2 9.88 8.39-6.1 8.38 6.1-3.2-9.89 8.39-6.09h-10.37l-3.2-9.88zm3.2-43.29-3.2 9.88H89.45l8.38 6.1-3.2 9.88 8.39-6.09 8.38 6.1-3.2-9.89 8.39-6.09H106.2l-3.2-9.89zm-55.72 0-3.19 9.88h-10.37l8.38 6.1-3.2 9.88 8.39-6.09 8.38 6.1-3.2-9.89 8.39-6.09H50.5l-3.2-9.89zm0 43.29-3.19 9.88h-10.37l8.38 6.1-3.2 9.88 8.39-6.1 8.38 6.1-3.2-9.89 8.39-6.09H50.5l-3.2-9.88zm0 43.29-3.19 9.89h-10.37l8.38 6.09-3.2 9.88 8.39-6.09 8.38 6.09-3.2-9.88 8.39-6.1H50.5l-3.2-9.88zm52.52 0-3.2 9.89h-10.37l8.38 6.09-3.2 9.88 8.39-6.09 8.38 6.09-3.2-9.88 8.39-6.1h-10.37l-3.2-9.88zm52.53 0-3.2 9.89h-10.37l8.38 6.09-3.2 9.88 8.39-6.09 8.38 6.09-3.2-9.88 8.39-6.1h-10.37l-3.2-9.88zm0-43.29-3.2 9.88h-10.37l8.38 6.1-3.2 9.88 8.39-6.1 8.38 6.1-3.2-9.89 8.39-6.09h-10.37l-3.2-9.88zm0-43.29-3.2 9.88h-10.37l8.38 6.1-3.2 9.88 8.39-6.09 8.38 6.1-3.2-9.89 8.39-6.09h-10.37l-3.2-9.89z"/>
              </svg>Amerika'da Şirket Kur
              </a>
            </div>
          </div>
          <div class="slider-img-content">
            <div class="usa-graphics" style="
    display: flex;
    object-fit: cover;
    object-position: center;
">
            <img src="https://w0.peakpx.com/wallpaper/920/32/HD-wallpaper-new-york-empire-state-building-sunset-usa-skyscrapers-nyc-america.jpg" style="
    object-fit: cover;
    object-position: center;
">

            </div>
          </div>
        </div>
      </div>

      <!-- Dubai Slaytı -->
      <div class="slider-item" data-country="dubai">
        <div class="slider-content dubai-theme">
          <div class="slider-text-content">
            <div class="slider-country-logo">
             
            </div>
            <h2 class="slider-title">Dubai'de Şirket Kurma Fırsatı</h2>
            <h3 class="slider-subtitle">Vergi Avantajlarıyla!</h3>
            <p class="slider-description">
              Dubai'de sıfır kurumlar vergisi avantajıyla şirketinizi kurun, 
              uluslararası ticaret ve yatırım fırsatlarından yararlanın. 
              Prestijli iş çevrelerinde yerinizi alın.
            </p>
            <div class="slider-actions">
              <a href="ulke-secimi.php?country=dubai" class="primary-btn dubai-btn">
                <span class="btn-icon">→</span>  <svg class="flag-icon" viewBox="0 0 512 512">
                <path fill="#f0f0f0" d="M0 85.337h512v341.326H0z"/>
                <path fill="#6da544" d="M0 85.337h512v113.775H0z"/>
                <path d="M0 312.888h512v113.775H0z"/>
                <path fill="#d80027" d="M0 85.337h180.88v341.326H0z"/>
              </svg>Dubai'de Şirket Kur
              </a>
            </div>
          </div>
          <div class="slider-img-content">
          <div class="dubai-graphics" style="
    display: flex;
    object-fit: cover;
    object-position: center;
">
            <img src="https://images.unsplash.com/flagged/photo-1559717865-a99cac1c95d8?fm=jpg&q=60&w=3000&ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxzZWFyY2h8NHx8ZHViYWl8ZW58MHx8MHx8fDA%3D" style="
    object-fit: cover;
    object-position: center;
">

            </div>
          </div>
        </div>
      </div>

      <!-- İngiltere Slaytı -->
      <div class="slider-item" data-country="uk">
        <div class="slider-content uk-theme">
          <div class="slider-text-content">
            <div class="slider-country-logo">
            
            </div>
            <h2 class="slider-title">İngiltere'de Şirket Kurma Fırsatı</h2>
            <h3 class="slider-subtitle">Avrupa'ya Açılan Kapı!</h3>
            <p class="slider-description">
              İngiltere'de Limited şirket kurarak Avrupa pazarına güvenilir bir giriş yapın,
              prestijli iş ortamında yerinizi alın. İngiltere'nin güçlü ekonomik altyapısından faydalanın.
            </p>
            <div class="slider-actions">
              <a href="ulke-secimi.php?country=uk" class="primary-btn uk-btn">
                <span class="btn-icon">→</span>   <svg class="flag-icon" viewBox="0 0 512 512">
                <path fill="#f0f0f0" d="M0 85.333h512V426.67H0z"/>
                <path fill="#d80027" d="M288 85.33h-64v138.666H0v64h224v138.666h64V287.996h224v-64H288z"/>
                <path fill="#0052b4" d="M393.785 315.358L512 403.25v-87.892h-118.215zm-82.133 0L512 426.662v-43.082l-143.693-68.222zm146.982 111.304l-146.982-69.946v69.946h146.982zm-368.222-111.304L0 365.546v-50.19h90.341zm110.007 14.154L0 426.661v-46.599l143.693-68.222zm-146.982 97.15l146.982-69.946v69.946H53.37zm368.215-236.032L512 108.743v87.891H421.585zm-82.132 0L512 85.33v43.082l-143.693 68.222zm146.982-111.305l-146.982 69.946V85.33h146.982zm-368.222 111.304L0 146.446v50.19h90.341zm110.007-14.154L0 85.33v46.6l143.693 68.22zm-146.982-97.15l146.982 69.946V85.33H53.37z"/>
              </svg>İngiltere'de Şirket Kur
              </a>
            </div>
          </div>
          <div class="slider-img-content">
          <div class="uk-graphics" style="
    display: flex;
    object-fit: cover;
    object-position: center;
">
            <img src="https://stgilesdilokullari.com/wp-content/uploads/2015/01/London.jpg" style="
    object-fit: cover;
    object-position: center;
">

            </div>
          </div>
        </div>
      </div>

      <!-- Slider Navigasyon Butonları -->
      <div class="slider-nav-buttons">
        <button class="nav-btn active" data-slide="0"></button>
        <button class="nav-btn" data-slide="1"></button>
        <button class="nav-btn" data-slide="2"></button>
      </div>

      <!-- Yön Butonları -->
      <button class="slider-arrow prev-arrow" aria-label="Önceki">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24">
          <path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
        </svg>
      </button>
      <button class="slider-arrow next-arrow" aria-label="Sonraki">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="24" height="24">
          <path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/>
        </svg>
      </button>
    </div>
  </div>
</section>

<!-- Index.php dosyasında "Müşteri Panelinizde Sizi Neler Bekliyor?" kısmından önce ekleyin -->

<style>
/* Hizmetler Slider - İzole Edilmiş Stiller */
.uz-services-section {
  padding: 1.5rem 0;
  margin: 1.5rem 0;
  overflow: hidden;
}

.uz-services-header {
  text-align: center;
  margin-bottom: 2rem;
}

.uz-services-title {
  font-size: 1.75rem;
  font-weight: 700;
  color: #1e3a8a;
  margin-bottom: 0.5rem;
}

.uz-services-subtitle {
  font-size: 1rem;
  color: #6B7280;
  max-width: 700px;
  margin: 0 auto;
}

.uz-slider-container {
  position: relative;
  padding: 0 1rem;
}

.uz-slider {
  display: flex;
  gap: 1rem;
  transition: transform 0.5s ease;
  margin-bottom: 1rem;
}

.uz-slide {
  flex: 0 0 calc(100% - 1rem);
  max-width: calc(100% - 1rem);
  padding: 1.5rem;
  border-radius: 12px;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
  transition: all 0.3s ease;
  display: flex;
  flex-direction: column;
}

.uz-slide:hover {
  transform: translateY(-5px);
  box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
}

.uz-service-header {
  display: flex;
  align-items: flex-start;
  margin-bottom: 1rem;
}

.uz-service-icon {
  flex: 0 0 50px;
  height: 50px;
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 10px;
  margin-right: 1rem;
}

.uz-service-icon img {
  width: 30px;
  height: 30px;
  object-fit: contain;
}

.uz-service-info {
  flex-grow: 1;
}

.uz-service-title {
  font-size: 1.25rem;
  font-weight: 600;
  margin-bottom: 0.25rem;
}

.uz-service-price {
  font-size: 1.1rem;
  font-weight: 600;
}

.uz-service-price span {
  font-size: 0.85rem;
  opacity: 0.7;
}

.uz-service-description {
  font-size: 0.95rem;
  line-height: 1.5;
  margin-bottom: 1rem;
  flex-grow: 1;
}

.uz-service-feature {
  display: flex;
  align-items: center;
  margin-bottom: 0.5rem;
  font-size: 0.9rem;
}

.uz-feature-icon {
  width: 16px;
  height: 16px;
  margin-right: 0.5rem;
  flex-shrink: 0;
}

.uz-service-action {
  margin-top: auto;
}

.uz-service-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  padding: 0.6rem 1.2rem;
  border-radius: 8px;
  font-weight: 600;
  font-size: 0.9rem;
  transition: all 0.3s ease;
  width: 100%;
  text-decoration: none;
}

.uz-service-btn:hover {
  transform: translateY(-2px);
}

.uz-service-btn svg {
  width: 16px;
  height: 16px;
  margin-right: 0.5rem;
}

/* Renk Temaları */
.uz-blue-theme {
  background: linear-gradient(135deg, #e8f4ff 0%, #d1e6ff 100%);
  color: #1e3a8a;
}

.uz-blue-theme .uz-service-icon {
  background: rgba(30, 58, 138, 0.1);
  color: #1e3a8a;
}

.uz-blue-theme .uz-service-btn {
  background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%);
  color: white;
}

.uz-purple-theme {
  background: linear-gradient(135deg, #f3f0ff 0%, #e9d5ff 100%);
  color: #5b21b6;
}

.uz-purple-theme .uz-service-icon {
  background: rgba(91, 33, 182, 0.1);
  color: #5b21b6;
}

.uz-purple-theme .uz-service-btn {
  background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
  color: white;
}

.uz-green-theme {
  background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
  color: #065f46;
}

.uz-green-theme .uz-service-icon {
  background: rgba(6, 95, 70, 0.1);
  color: #065f46;
}

.uz-green-theme .uz-service-btn {
  background: linear-gradient(135deg, #059669 0%, #047857 100%);
  color: white;
}

.uz-orange-theme {
  background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
  color: #92400e;
}

.uz-orange-theme .uz-service-icon {
  background: rgba(146, 64, 14, 0.1);
  color: #92400e;
}

.uz-orange-theme .uz-service-btn {
  background: linear-gradient(135deg, #d97706 0%, #b45309 100%);
  color: white;
}

.uz-pink-theme {
  background: linear-gradient(135deg, #fdf2f8 0%, #fce7f3 100%);
  color: #831843;
}

.uz-pink-theme .uz-service-icon {
  background: rgba(131, 24, 67, 0.1);
  color: #831843;
}

.uz-pink-theme .uz-service-btn {
  background: linear-gradient(135deg, #db2777 0%, #be185d 100%);
  color: white;
}

/* Navigasyon */
.uz-slider-nav {
  display: flex;
  justify-content: center;
  gap: 0.5rem;
  margin-bottom: 0.5rem;
}

.uz-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  background-color: #e5e7eb;
  cursor: pointer;
  transition: all 0.3s ease;
}

.uz-dot.active {
  background-color: #4f46e5;
  transform: scale(1.3);
}

.uz-slider-arrows {
  display: flex;
  justify-content: center;
  gap: 1rem;
}

.uz-arrow-btn {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background-color: white;
  border: 1px solid #e5e7eb;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
  transition: all 0.3s ease;
}

.uz-arrow-btn:hover {
  box-shadow: 0 5px 10px rgba(0, 0, 0, 0.15);
  transform: translateY(-2px);
}

.uz-arrow-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

@media (min-width: 640px) {
  .uz-slide {
    flex: 0 0 calc(50% - 1rem);
    max-width: calc(50% - 1rem);
  }
}

@media (min-width: 1024px) {
  .uz-slide {
    flex: 0 0 calc(33.333% - 1rem);
    max-width: calc(33.333% - 1rem);
  }
}
</style>

<?php
// Veritabanından hizmetleri çek
$servicesQuery = "SELECT * FROM services_pricing WHERE is_active = 1 LIMIT 5";
$servicesResult = $conn->query($servicesQuery);
$services = [];

if ($servicesResult && $servicesResult->num_rows > 0) {
    while ($row = $servicesResult->fetch_assoc()) {
        $services[] = $row;
    }
}

// Renk temaları
$themes = ['uz-blue-theme', 'uz-purple-theme', 'uz-green-theme', 'uz-orange-theme', 'uz-pink-theme'];
?>

<div class="uz-services-section">
  <div class="uz-services-header">
    <h2 class="uz-services-title">Profesyonel Hizmetlerimiz</h2>
    <p class="uz-services-subtitle">Amerika'da şirket kurulum ve yönetim sürecinizde ihtiyaç duyabileceğiniz tüm hizmetler</p>
  </div>
  
  <div class="uz-slider-container">
    <div class="uz-slider" id="uzServicesSlider">
      <?php 
      if (count($services) > 0):
          foreach ($services as $index => $service): 
              $themeClass = $themes[$index % count($themes)];
              
              // Özellikler dizisini hazırla (boş değilse)
              $features = [];
              if (!empty($service['features'])) {
                  $features = explode("\n", $service['features']);
                  // Maksimum 3 özellik göster
                  $features = array_slice($features, 0, 3);
              }
              
              // Fiyat bilgisini formatla
              $price = number_format($service['price'], 2);
              $oldPrice = !empty($service['old_price']) ? number_format($service['old_price'], 2) : null;
              
              // Yinelenen hizmet mi?
              $priceLabel = $service['is_recurring'] ? '/yıllık' : '/tek seferlik';
      ?>
      <div class="uz-slide <?php echo $themeClass; ?>">
        <div class="uz-service-header">
          <div class="uz-service-icon">
            <?php if (!empty($service['icon_url'])): ?>
              <img src="<?php echo htmlspecialchars($service['icon_url']); ?>" alt="<?php echo htmlspecialchars($service['service_name']); ?>">
            <?php else: ?>
              <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
              </svg>
            <?php endif; ?>
          </div>
          <div class="uz-service-info">
            <h3 class="uz-service-title"><?php echo htmlspecialchars($service['service_name']); ?></h3>
            <div class="uz-service-price">
              $<?php echo $price; ?> <span><?php echo $priceLabel; ?></span>
              <?php if ($oldPrice): ?>
                <span class="line-through ml-1">$<?php echo $oldPrice; ?></span>
              <?php endif; ?>
            </div>
          </div>
        </div>
        
        <p class="uz-service-description">
          <?php echo !empty($service['description']) ? htmlspecialchars($service['description']) : 'Bu hizmet hakkında detaylı bilgi için bizimle iletişime geçebilirsiniz.'; ?>
        </p>
        
        <?php if (count($features) > 0): ?>
        <div class="uz-service-features">
          <?php foreach ($features as $feature): ?>
          <div class="uz-service-feature">
            <svg class="uz-feature-icon" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span><?php echo htmlspecialchars($feature); ?></span>
          </div>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
        
        <div class="uz-service-action">
          <a href="services.php?service=<?php echo $service['service_key']; ?>" class="uz-service-btn">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-8.707l-3-3a1 1 0 00-1.414 1.414L10.586 9H7a1 1 0 100 2h3.586l-1.293 1.293a1 1 0 101.414 1.414l3-3a1 1 0 000-1.414z" clip-rule="evenodd" />
            </svg>
            Detaylı Bilgi
          </a>
        </div>
      </div>
      <?php 
          endforeach; 
      else: 
      ?>
      <div class="uz-slide uz-blue-theme">
        <p class="uz-service-description text-center">Henüz aktif hizmet bulunmamaktadır.</p>
      </div>
      <?php endif; ?>
    </div>
    
    <?php if (count($services) > 1): ?>
    <div class="uz-slider-nav" id="uzSliderNav"></div>
    
    <div class="uz-slider-arrows">
      <button class="uz-arrow-btn" id="uzPrevBtn" aria-label="Önceki hizmet">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z" clip-rule="evenodd" />
        </svg>
      </button>
      
      <button class="uz-arrow-btn" id="uzNextBtn" aria-label="Sonraki hizmet">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
        </svg>
      </button>
    </div>
    <?php endif; ?>
  </div>
</div>

<script>
// Hizmetler Slider JS - İzole Edilmiş
document.addEventListener('DOMContentLoaded', function() {
  // Temel bileşenler
  const slider = document.getElementById('uzServicesSlider');
  if (!slider) return;
  
  const slides = slider.querySelectorAll('.uz-slide');
  const navContainer = document.getElementById('uzSliderNav');
  const prevBtn = document.getElementById('uzPrevBtn');
  const nextBtn = document.getElementById('uzNextBtn');
  
  if (slides.length <= 1) return; // Sadece 1 slide varsa slider'ı etkinleştirme
  
  // Değişkenler
  let currentPos = 0;
  let slideWidth = 0;
  let slidesToShow = 1; // Varsayılan
  let maxPos = 0;
  
  // Ekran genişliğine göre görünüm sayısını güncelle
  function updateSlidesToShow() {
    if (window.innerWidth >= 1024) {
      slidesToShow = 3; // Masaüstü
    } else if (window.innerWidth >= 640) {
      slidesToShow = 2; // Tablet
    } else {
      slidesToShow = 1; // Mobil
    }
    
    initSlider();
  }
  
  // Slider'ı başlat
  function initSlider() {
    const sliderWidth = slider.parentElement.offsetWidth;
    slideWidth = sliderWidth / slidesToShow;
    
    // Maksimum pozisyonu hesapla
    maxPos = Math.max(0, slides.length - slidesToShow);
    
    // Mevcut pozisyonu kontrol et
    if (currentPos > maxPos) {
      currentPos = maxPos;
    }
    
    // Navigasyon noktalarını oluştur
    createNavDots();
    
    // Slider pozisyonunu güncelle
    updateSliderPosition();
  }
  
  // Navigasyon noktalarını oluştur
  function createNavDots() {
    if (!navContainer) return;
    
    navContainer.innerHTML = '';
    const dotCount = maxPos + 1;
    
    for (let i = 0; i < dotCount; i++) {
      const dot = document.createElement('div');
      dot.classList.add('uz-dot');
      if (i === currentPos) dot.classList.add('active');
      
      dot.addEventListener('click', () => {
        currentPos = i;
        updateSliderPosition();
      });
      
      navContainer.appendChild(dot);
    }
  }
  
  // Slider pozisyonunu güncelle
  function updateSliderPosition() {
    const translateX = -currentPos * (100 / slidesToShow);
    slider.style.transform = `translateX(${translateX}%)`;
    
    // Buton durumlarını güncelle
    if (prevBtn) prevBtn.disabled = currentPos === 0;
    if (nextBtn) nextBtn.disabled = currentPos >= maxPos;
    
    // Aktif noktayı güncelle
    updateActiveDot();
  }
  
  // Aktif noktayı güncelle
  function updateActiveDot() {
    if (!navContainer) return;
    
    const dots = navContainer.querySelectorAll('.uz-dot');
    dots.forEach((dot, idx) => {
      dot.classList.toggle('active', idx === currentPos);
    });
  }
  
  // Buton tıklama işlemleri
  if (prevBtn) {
    prevBtn.addEventListener('click', () => {
      if (currentPos > 0) {
        currentPos--;
        updateSliderPosition();
      }
    });
  }
  
  if (nextBtn) {
    nextBtn.addEventListener('click', () => {
      if (currentPos < maxPos) {
        currentPos++;
        updateSliderPosition();
      }
    });
  }
  
  // Ekran boyutu değiştiğinde güncelle
  window.addEventListener('resize', updateSlidesToShow);
  
  // Başlangıçta çalıştır
  updateSlidesToShow();
  
  // Dokunmatik destek
  let touchStartX = 0;
  let touchEndX = 0;
  
  slider.addEventListener('touchstart', function(e) {
    touchStartX = e.changedTouches[0].screenX;
  }, { passive: true });
  
  slider.addEventListener('touchend', function(e) {
    touchEndX = e.changedTouches[0].screenX;
    
    if (touchEndX < touchStartX - 50 && currentPos < maxPos) {
      // Sola kaydırma = sonraki
      currentPos++;
      updateSliderPosition();
    } else if (touchEndX > touchStartX + 50 && currentPos > 0) {
      // Sağa kaydırma = önceki
      currentPos--;
      updateSliderPosition();
    }
  }, { passive: true });
});
</script>
      
      <!-- Özellikler Bölümü -->
      <div class="features-section">
        <div class="features-heading">
          <h2 class="features-title">Müşteri Panelinizde Sizi Neler Bekliyor?</h2>
          <p class="features-desc">Şirket kurulum ve yönetim sürecinizi kolaylaştıran panel özelliklerimiz</p>
        </div>
        
        <div class="features-grid">
          <div class="feature-card">
            <div class="feature-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M18 8h1a4 4 0 0 1 0 8h-1"></path>
                <path d="M2 8h16v9a4 4 0 0 1-4 4H6a4 4 0 0 1-4-4V8z"></path>
                <line x1="6" y1="1" x2="6" y2="4"></line>
                <line x1="10" y1="1" x2="10" y2="4"></line>
                <line x1="14" y1="1" x2="14" y2="4"></line>
              </svg>
            </div>
            <h3 class="feature-title">Evrak Takibi</h3>
            <p class="feature-desc">Tüm resmi evraklarınızı dijital ortamda saklayın ve istediğiniz zaman erişin. Belge yönetimi artık çok daha kolay.</p>
          </div>
          
          <div class="feature-card">
            <div class="feature-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="10"></circle>
                <line x1="12" y1="8" x2="12" y2="12"></line>
                <line x1="12" y1="16" x2="12.01" y2="16"></line>
              </svg>
            </div>
            <h3 class="feature-title">Hatırlatıcılar</h3>
            <p class="feature-desc">Vergi ödemeleri ve yasal yükümlülükleriniz için otomatik hatırlatmalar alın. Hiçbir önemli tarihi kaçırmayın.</p>
          </div>
          
          <div class="feature-card">
            <div class="feature-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>
              </svg>
            </div>
            <h3 class="feature-title">Danışman Desteği</h3>
            <p class="feature-desc">7/24 uzman danışmanlarımıza panel üzerinden ulaşabilir ve sorularınızı iletebilirsiniz. Her adımda yanınızdayız.</p>
          </div>
          
          <div class="feature-card">
            <div class="feature-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                <line x1="3" y1="9" x2="21" y2="9"></line>
                <line x1="9" y1="21" x2="9" y2="9"></line>
              </svg>
            </div>
            <h3 class="feature-title">İş Adresi Yönetimi</h3>
            <p class="feature-desc">ABD'deki adres hizmetlerini yönetin, posta yönlendirme ve sanal ofis hizmetlerinden faydalanın. Profesyonel bir adres edinmenin en kolay yolu.</p>
          </div>
          
          <div class="feature-card">
            <div class="feature-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                <polyline points="22 4 12 14.01 9 11.01"></polyline>
              </svg>
            </div>
            <h3 class="feature-title">Uyumluluk Kontrolleri</h3>
            <p class="feature-desc">Şirketinizin tüm yasal gerekliliklere uygun olduğunu kontrol edin. Risk altında kalmayın, güvenle işletmenizi yönetin.</p>
          </div>
          
          <div class="feature-card">
            <div class="feature-icon">
              <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"></path>
                <rect x="8" y="2" width="8" height="4" rx="1" ry="1"></rect>
              </svg>
            </div>
            <h3 class="feature-title">Fatura Yönetimi</h3>
            <p class="feature-desc">ABD'deki müşterilerinize profesyonel faturalar oluşturun ve takip edin. Finans işlemlerinizi kolayca yönetin.</p>
          </div>
        </div>
      </div>

      <!-- Nasıl Çalışır Bölümü -->
      <div class="workflow-section">
        <div class="features-heading">
          <h2 class="features-title">Nasıl Çalışır?</h2>
          <p class="features-desc">4 kolay adımda şirketinizi kuruyoruz</p>
        </div>
        
        <div class="workflow-steps">
          <div class="workflow-step">
            <div class="workflow-step-number">1</div>
            <div class="workflow-step-content">
              <h3 class="workflow-step-title">Danışmanlık ve Planlama</h3>
              <p class="workflow-step-desc">Uzmanlarımızla görüşün, ihtiyaçlarınıza en uygun eyalet ve şirket yapısını belirleyin. Size özel çözümler sunuyoruz.</p>
            </div>
          </div>
          
          <div class="workflow-step">
            <div class="workflow-step-number">2</div>
            <div class="workflow-step-content">
              <h3 class="workflow-step-title">Evrak Hazırlığı</h3>
              <p class="workflow-step-desc">Gerekli tüm resmi evraklar profesyonel ekibimiz tarafından hazırlanır. Doğru ve eksiksiz belge yönetimi sağlıyoruz.</p>
            </div>
          </div>
          
          <div class="workflow-step">
            <div class="workflow-step-number">3</div>
            <div class="workflow-step-content">
              <h3 class="workflow-step-title">Resmi Başvuru ve Tescil</h3>
              <p class="workflow-step-desc">Başvurularınızı ilgili devlet kurumlarına iletir ve takibini yaparız. Bürokratik süreçleri sizin için yönetiyoruz.</p>
            </div>
          </div>
          
          <div class="workflow-step">
            <div class="workflow-step-number">4</div>
            <div class="workflow-step-content">
              <h3 class="workflow-step-title">Kurulum Sonrası Destek</h3>
              <p class="workflow-step-desc">Banka hesabı, vergi numarası ve uyumlaştırma süreçlerinde yanınızdayız. Şirketinizin başarısı için sürekli destek sunuyoruz.</p>
            </div>
          </div>
        </div>
      </div>
      
      <!-- Bize Ulaşın CTA -->
      <div class="mt-12">
        <div class="help-card">
          <div class="help-card-content">
            <h3 class="text-2xl font-bold mb-4">Amerika'da Şirket Kurmaya Hazır mısınız?</h3>
            <p class="mb-6 text-white/90">Uzman ekibimiz, Amerika'da şirket kurma sürecinizde yanınızda olmak için sabırsızlanıyor. Hemen bizimle iletişime geçin ve avantajlardan yararlanın.</p>
            <div class="flex flex-col sm:flex-row gap-4">
              <a href="ulke-secimi.php" class="help-btn-white flex items-center justify-center py-3 px-6 rounded-md text-base font-medium">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M10.293 5.293a1 1 0 011.414 0l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414-1.414L12.586 11H5a1 1 0 110-2h7.586l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd" />
                </svg>
                Hemen Başlayın
              </a>
              <a href="https://calendly.com/bilgi-turanecom/30min" class="help-btn-outline flex items-center justify-center py-3 px-6 rounded-md text-base font-medium">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" viewBox="0 0 20 20" fill="currentColor">
                  <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z" />
                </svg>
                EKİPLE TOPLANTI              </a>
            </div>
          </div>
        </div>
      </div>
    </section>
    <?php endif; ?>
  </div>
</main>

<script>
    // Ülke Slider JavaScript Kodu
document.addEventListener('DOMContentLoaded', function() {
  // Slider elemanları
  const slider = document.getElementById('countrySlider');
  if (!slider) return; // Slider yoksa işleme devam etme
  
  const slides = slider.querySelectorAll('.slider-item');
  const navButtons = slider.querySelectorAll('.nav-btn');
  const prevButton = slider.querySelector('.prev-arrow');
  const nextButton = slider.querySelector('.next-arrow');
  
  let currentSlideIndex = 0;
  let slideInterval;
  const autoPlayDelay = 7000; // 7 saniye
  
  // Slider'ı başlat
  initSlider();
  
  function initSlider() {
    // İlk slide'ı göster
    showSlide(0);
    
    // Otomatik geçiş için interval başlat
    startAutoPlay();
    
    // Navigasyon butonlarına tıklama olaylarını ekle
    navButtons.forEach((button, index) => {
      button.addEventListener('click', () => {
        showSlide(index);
        resetAutoPlay();
      });
    });
    
    // Yön butonlarına tıklama olaylarını ekle
    if (prevButton) {
      prevButton.addEventListener('click', () => {
        prevSlide();
        resetAutoPlay();
      });
    }
    
    if (nextButton) {
      nextButton.addEventListener('click', () => {
        nextSlide();
        resetAutoPlay();
      });
    }
    
    // Mouse slider üzerine geldiğinde otomatik geçişi durdur
    slider.addEventListener('mouseenter', pauseAutoPlay);
    slider.addEventListener('mouseleave', startAutoPlay);
    
    // Dokunmatik cihazlar için dokunma olaylarını ekle
    let touchStartX = 0;
    let touchEndX = 0;
    
    slider.addEventListener('touchstart', (e) => {
      touchStartX = e.changedTouches[0].screenX;
    }, { passive: true });
    
    slider.addEventListener('touchend', (e) => {
      touchEndX = e.changedTouches[0].screenX;
      handleSwipe();
    }, { passive: true });
    
    function handleSwipe() {
      const swipeThreshold = 50; // minimum kaydırma mesafesi
      
      if (touchEndX - touchStartX > swipeThreshold) {
        // Sağa kaydırma - önceki slide
        prevSlide();
        resetAutoPlay();
      } else if (touchStartX - touchEndX > swipeThreshold) {
        // Sola kaydırma - sonraki slide
        nextSlide();
        resetAutoPlay();
      }
    }
    
    // Klavye ile navigasyon
    document.addEventListener('keydown', (e) => {
      if (e.key === 'ArrowLeft') {
        prevSlide();
        resetAutoPlay();
      } else if (e.key === 'ArrowRight') {
        nextSlide();
        resetAutoPlay();
      }
    });
  }
  
  // Belirli bir slide'ı göster
  function showSlide(index) {
    // Tüm slide'ları gizle
    slides.forEach(slide => {
      slide.classList.remove('active');
    });
    
    // Tüm nav butonlarını pasif yap
    navButtons.forEach(button => {
      button.classList.remove('active');
    });
    
    // Geçerli slide'ı ve nav butonunu aktif yap
    currentSlideIndex = index;
    slides[currentSlideIndex].classList.add('active');
    navButtons[currentSlideIndex].classList.add('active');
    
    // Aktif slide'ın temasına göre nav butonlarının stilini güncelle
    updateNavButtonsStyle();
  }
  
  // Aktif tema rengine göre nav butonlarının stilini güncelle
  function updateNavButtonsStyle() {
    const activeSlide = slides[currentSlideIndex];
    const slideTheme = activeSlide.querySelector('.slider-content').classList[1];
    
    // Nav butonlarının class'ını temizle
    navButtons.forEach(button => {
      button.classList.remove('usa-nav', 'dubai-nav', 'uk-nav');
    });
    
    // Aktif temaya göre yeni class ekle
    if (slideTheme === 'usa-theme') {
      navButtons.forEach(button => button.classList.add('usa-nav'));
    } else if (slideTheme === 'dubai-theme') {
      navButtons.forEach(button => button.classList.add('dubai-nav'));
    } else if (slideTheme === 'uk-theme') {
      navButtons.forEach(button => button.classList.add('uk-nav'));
    }
  }
  
  // Sonraki slide'a geç
  function nextSlide() {
    let newIndex = currentSlideIndex + 1;
    if (newIndex >= slides.length) {
      newIndex = 0;
    }
    showSlide(newIndex);
  }
  
  // Önceki slide'a geç
  function prevSlide() {
    let newIndex = currentSlideIndex - 1;
    if (newIndex < 0) {
      newIndex = slides.length - 1;
    }
    showSlide(newIndex);
  }
  
  // Otomatik geçişi başlat
  function startAutoPlay() {
    pauseAutoPlay(); // Önce varsa mevcut interval'i temizle
    slideInterval = setInterval(nextSlide, autoPlayDelay);
  }
  
  // Otomatik geçişi duraklat
  function pauseAutoPlay() {
    clearInterval(slideInterval);
  }
  
  // Otomatik geçişi sıfırla (durdur ve yeniden başlat)
  function resetAutoPlay() {
    pauseAutoPlay();
    startAutoPlay();
  }
});
</script>
<?php include "script.php"; ?>