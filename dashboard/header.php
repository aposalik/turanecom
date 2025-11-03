<?php
// Bu kodu header.php dosyasının başına ekleyin (session_start sonrasına)

// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Oturum kontrolü
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// Şirket değiştirme işlemi - URL'den şirket ID gelirse
if (isset($_GET['company_id']) && is_numeric($_GET['company_id'])) {
    $_SESSION['selected_company_id'] = $_GET['company_id'];
    
    // URL'deki company_id parametresini temizle ve aynı sayfaya yönlendir
    $redirectUrl = strtok($_SERVER["REQUEST_URI"], '?');
    header("Location: $redirectUrl");
    exit();
}

// Eğer seçili bir şirket varsa, bilgilerini güncelle
if (isset($_SESSION['selected_company_id'])) {
    // Şirket bilgilerini veritabanından taze olarak çek
    $selectedCompanyQuery = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state, 
                           cs.status as application_status, cs.current_step, cs.estimated_completion
                           FROM company_registrations cr 
                           LEFT JOIN company_details cd ON cr.id = cd.registration_id
                           LEFT JOIN company_status cs ON cr.id = cs.registration_id
                           WHERE cr.id = ? AND cr.user_id = ?";
    
    $selectedCompanyStmt = $conn->prepare($selectedCompanyQuery);
    $selectedCompanyStmt->bind_param("ii", $_SESSION['selected_company_id'], $_SESSION['user_id']);
    $selectedCompanyStmt->execute();
    $selectedCompanyResult = $selectedCompanyStmt->get_result();
    
    if ($selectedCompanyResult->num_rows > 0) {
        $_SESSION['selected_company'] = $selectedCompanyResult->fetch_assoc();
    } else {
        // Eğer şirket bulunamazsa (silinmiş olabilir) session'dan kaldır
        unset($_SESSION['selected_company_id']);
        unset($_SESSION['selected_company']);
    }
} else {
    // Hiç şirket seçilmemişse ve kullanıcının şirketleri varsa,
    // ilk şirketi seçili hale getir
    $userCompaniesQuery = "SELECT cr.id FROM company_registrations cr 
                          WHERE cr.user_id = ? ORDER BY cr.created_at DESC LIMIT 1";
    $userCompaniesStmt = $conn->prepare($userCompaniesQuery);
    $userCompaniesStmt->bind_param("i", $_SESSION['user_id']);
    $userCompaniesStmt->execute();
    $userCompaniesResult = $userCompaniesStmt->get_result();
    
    if ($userCompaniesResult->num_rows > 0) {
        $firstCompany = $userCompaniesResult->fetch_assoc();
        $_SESSION['selected_company_id'] = $firstCompany['id'];
        
        // Seçilen şirketin bilgilerini getir
        $selectedCompanyQuery = "SELECT cr.id, cr.first_name, cr.last_name, cd.company_name, cd.company_type, cd.state, 
                               cs.status as application_status, cs.current_step, cs.estimated_completion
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
    'pending' => 'bg-yellow-100 text-yellow-800',
    'in_progress' => 'bg-blue-100 text-blue-800',
    'documents_required' => 'bg-purple-100 text-purple-800',
    'payment_required' => 'bg-orange-100 text-orange-800',
    'completed' => 'bg-green-100 text-green-800',
    'rejected' => 'bg-red-100 text-red-800',
    'cancelled' => 'bg-gray-100 text-gray-800'
];

// Status durumunu etiket ve rengini belirle
$statusLabel = isset($statusLabels[$applicationStatus]) ? $statusLabels[$applicationStatus] : 'Beklemede';
$statusColor = isset($statusColors[$applicationStatus]) ? $statusColors[$applicationStatus] : 'bg-gray-100 text-gray-800';

// Eğer varsa, şirketin belge sayısını hesapla
$documentCount = 0;
$documentDetails = [];

if ($selectedCompanyId > 0) {
    // Belge sayısını hesapla
    $documentsCountQuery = "SELECT COUNT(*) as document_count FROM company_documents WHERE registration_id = ?";
    $documentsCountStmt = $conn->prepare($documentsCountQuery);
    $documentsCountStmt->bind_param("i", $selectedCompanyId);
    $documentsCountStmt->execute();
    $documentsCountResult = $documentsCountStmt->get_result();
    $documentCountData = $documentsCountResult->fetch_assoc();
    $documentCount = $documentCountData['document_count'];
    
    // Belge tipine göre detaylı istatistikleri al
    $documentsDetailQuery = "SELECT 
                               document_type,
                               COUNT(*) as count,
                               SUM(CASE WHEN status = 'approved' THEN 1 ELSE 0 END) as approved_count,
                               SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
                               SUM(CASE WHEN status = 'rejected' THEN 1 ELSE 0 END) as rejected_count
                             FROM company_documents 
                             WHERE registration_id = ?
                             GROUP BY document_type";
    
    $documentsDetailStmt = $conn->prepare($documentsDetailQuery);
    $documentsDetailStmt->bind_param("i", $selectedCompanyId);
    $documentsDetailStmt->execute();
    $documentsDetailResult = $documentsDetailStmt->get_result();
    
    $documentDetails = [
        'total' => $documentCount,
        'approved' => 0,
        'pending' => 0,
        'rejected' => 0,
        'by_type' => []
    ];
    
    while ($row = $documentsDetailResult->fetch_assoc()) {
        $documentDetails['approved'] += $row['approved_count'];
        $documentDetails['pending'] += $row['pending_count'];
        $documentDetails['rejected'] += $row['rejected_count'];
        
        $documentDetails['by_type'][$row['document_type']] = [
            'count' => $row['count'],
            'approved' => $row['approved_count'],
            'pending' => $row['pending_count'],
            'rejected' => $row['rejected_count']
        ];
    }
}
// Status durumunu etiket ve rengini belirle
$statusLabel = isset($statusLabels[$applicationStatus]) ? $statusLabels[$applicationStatus] : 'Beklemede';
$statusColor = isset($statusColors[$applicationStatus]) ? $statusColors[$applicationStatus] : 'bg-gray-100 text-gray-800';
?>
<!DOCTYPE html>
<html lang="tr">
  <head>
    <meta charset="UTF-8" />
    <meta
      name="viewport"
í    />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no" />

    <title><?php echo $pageTitle;?> </title>
    <link rel="stylesheet" href="./assets/css/slick.css" />
    <link rel="stylesheet" href="./assets/css/aos.css" />
    <link rel="stylesheet" href="./assets/css/output.css" />
    <link rel="stylesheet" href="./assets/css/style.css" />
    <script src="https://unpkg.com/@tailwindcss/browser@4"></script>
    <link rel="icon" href="favicon.png" type="image/x-icon">
    <link rel="shortcut icon" href="turanecomicon.png" type="image/x-icon">

    <style>
      /* Genel Stiller */
:root {
  --primary-color:#809CFF;
  --secondary-color: #121212;
  --accent-color: #FFC107;
  --text-color: #333333;
  --light-color: #ffffff;
  --gray-color: #f5f5f5;
  --border-color: #e0e0e0;
  --shadow-color: rgba(0, 0, 0, 0.08);
  --success-color: #4CAF50;
  --border-radius: 12px;
  --transition: all 0.3s ease;
}

.section-title {
  font-size: 2rem;
  font-weight: 700;
  margin-bottom: 15px;
  color: var(--secondary-color);
  text-align: center;
}

.section-description {
  font-size: 1.1rem;
  color: #666;
  text-align: center;
  margin-bottom: 40px;
  max-width: 800px;
  margin-left: auto;
  margin-right: auto;
}

/* 1. Hizmet Adımları Bölümü Stilleri */
.services-workflow {
  padding: 60px 20px;
  background-color: var(--light-color);
  margin-bottom: 30px;
}

.steps-container {
  max-width: 1000px;
  margin: 0 auto 40px;
}

.step {
  display: flex;
  margin-bottom: 30px;
  position: relative;
}

.step:not(:last-child)::after {
  content: '';
  position: absolute;
  left: 25px;
  top: 60px;
  height: calc(100% - 30px);
  width: 2px;
  background-color: var(--primary-color);
}

.step-number {
  flex-shrink: 0;
  width: 50px;
  height: 50px;
  background-color: var(--primary-color);
  color: var(--light-color);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  font-weight: 700;
  margin-right: 20px;
  z-index: 1;
}

.step-content {
  background-color: var(--gray-color);
  padding: 20px 25px;
  border-radius: var(--border-radius);
  box-shadow: 0 5px 15px var(--shadow-color);
  flex-grow: 1;
}

.step-content h3 {
  font-size: 1.25rem;
  font-weight: 600;
  margin-bottom: 10px;
  color: var(--secondary-color);
}

.step-content p {
  color: #666;
  margin: 0;
}

.workflow-btn {
  display: block;
  width: 200px;
  margin: 0 auto;
  padding: 14px 20px;
  background-color: var(--primary-color);
  color: var(--light-color);
  text-align: center;
  border-radius: 30px;
  font-weight: 600;
  text-decoration: none;
  transition: var(--transition);
}

.workflow-btn:hover {
  background-color: #6B85E8;
  transform: translateY(-3px);
  box-shadow: 0 8px 15px rgba(107, 133, 232, 0.3);
}

/* 2. Panel Özellikleri Bölümü Stilleri */
.panel-features {
  padding: 60px 20px;
  background-color: var(--gray-color);
  margin-bottom: 30px;
}

.features-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 25px;
  max-width: 1200px;
  margin: 0 auto;
}

.feature-item {
  background-color: var(--light-color);
  border-radius: var(--border-radius);
  padding: 30px;
  box-shadow: 0 5px 15px var(--shadow-color);
  transition: var(--transition);
}

.feature-item:hover {
  transform: translateY(-5px);
  box-shadow: 0 8px 25px var(--shadow-color);
}

.feature-icon {
  width: 60px;
  height: 60px;
  background-color: rgba(128, 156, 255, 0.1);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 20px;
}

.feature-icon svg {
  stroke: var(--primary-color);
}

.feature-item h3 {
  font-size: 1.25rem;
  font-weight: 600;
  color: var(--secondary-color);
  margin-bottom: 12px;
}

.feature-item p {
  color: #666;
  margin: 0;
  line-height: 1.5;
}

/* 3. SSS Bölümü Stilleri */
.faq-section {
  padding: 60px 20px;
  background-color: var(--light-color);
  margin-bottom: 30px;
}

.faq-container {
  max-width: 900px;
  margin: 0 auto;
}

.faq-item {
  border: 1px solid var(--border-color);
  border-radius: var(--border-radius);
  margin-bottom: 15px;
  overflow: hidden;
}

.faq-question {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 25px;
  background-color: var(--light-color);
  cursor: pointer;
}

.faq-question h3 {
  font-size: 1.1rem;
  font-weight: 600;
  color: var(--secondary-color);
  margin: 0;
}

.toggle-icon {
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--primary-color);
  transition: var(--transition);
}

.faq-answer {
  padding: 0 25px;
  max-height: 0;
  overflow: hidden;
  transition: var(--transition);
}

.faq-answer p {
  padding: 0 0 20px;
  margin: 0;
  color: #666;
  line-height: 1.6;
}

.faq-item.active .faq-answer {
  max-height: 500px;
}

.faq-item.active .toggle-icon {
  transform: rotate(45deg);
}

/* Duyarlı Tasarım */
@media (max-width: 768px) {
  .section-title {
    font-size: 1.75rem;
  }
  
  .section-description {
    font-size: 1rem;
  }
  
  .features-grid {
    grid-template-columns: 1fr;
  }
  
  .step {
    flex-direction: column;
  }
  
  .step-number {
    margin-bottom: 15px;
  }
  
  .step:not(:last-child)::after {
    left: 25px;
    top: 50px;
    height: calc(100% - 50px);
  }
}

@media (max-width: 480px) {
  .section-title {
    font-size: 1.5rem;
  }
  
  .workflow-btn {
    width: 100%;
  }
  
  .faq-question h3 {
    font-size: 1rem;
  }
}
    </style>
          <style>
            .company-banner {
              display: flex;
              background-color: #809CFF;
              border-radius: 24px;
              padding: 40px;
              margin:  0;
              position: relative;
              overflow: hidden;
              color: white;
            }
            
            .banner-content {
              flex: 1;
              z-index: 2;
            }
            
            .banner-text h2 {
              font-size: 2.2rem;
              font-weight: 700;
              margin-bottom: 10px;
            }
            
            .banner-text h3 {
              font-size: 1.8rem;
              font-weight: 600;
              margin-bottom: 20px;
            }
            
            .banner-text p {
              font-size: 1.1rem;
              max-width: 80%;
              margin-bottom: 30px;
              line-height: 1.5;
            }
            
            .banner-btn {
              display: inline-flex;
              align-items: center;
              background-color: #121212;
              color: white;
              padding: 14px 24px;
              border-radius: 30px;
              font-weight: 600;
              text-decoration: none;
              transition: all 0.3s ease;
            }
            
            .banner-btn:hover {
              background-color: #333;
              transform: translateY(-2px);
            }
            
            .btn-icon {
              margin-right: 10px;
            }
            
            .banner-link {
              display: block;
              color: white;
              text-decoration: underline;
              margin-top: 15px;
              font-size: 0.9rem;
            }
            
            .banner-image {
              position: relative;
              flex: 1;
            }
            
            .document-icon {
              position: absolute;
              top: 20%;
              right: 20%;
              width: 200px;
              height: 250px;
              background-color: white;
              border-radius: 15px;
              box-shadow: 0 10px 25px rgba(0,0,0,0.1);
              z-index: 1;
            }
            
            .document-icon::before,
            .document-icon::after {
              content: "";
              position: absolute;
              background-color: #E0E0E0;
              border-radius: 5px;
            }
            
            .document-icon::before {
              top: 40px;
              left: 20px;
              width: 120px;
              height: 15px;
            }
            
            .document-icon::after {
              top: 70px;
              left: 20px;
              width: 160px;
              height: 15px;
            }
            
            .glasses-icon {
              position: absolute;
              bottom: 25%;
              right: 25%;
              width: 80px;
              height: 30px;
              border: 6px solid #111;
              border-radius: 50px;
              z-index: 2;
            }
            
            .glasses-icon::before,
            .glasses-icon::after {
              content: "";
              position: absolute;
              width: 35px;
              height: 35px;
              border: 6px solid #111;
              border-radius: 50%;
            }
            
            .glasses-icon::before {
              left: -20px;
              top: -10px;
            }
            
            .glasses-icon::after {
              right: -20px;
              top: -10px;
            }
            
            .circle-accent {
              position: absolute;
              top: -50%;
              right: -15%;
              width: 300px;
              height: 300px;
              background-color: rgba(255,255,255,0.1);
              border-radius: 50%;
            }
            
            @media (max-width: 992px) {
              .company-banner {
                flex-direction: column;
              }
              
              .banner-text p {
                max-width: 100%;
              }
              
              .banner-image {
                margin-top: 40px;
                height: 200px;
              }
              
              .document-icon {
                top: 0;
                right: 50%;
                transform: translateX(50%);
              }
              
              .circle-accent {
                display: none;
              }
            }
            
            @media (max-width: 576px) {
              .banner-text h2 {
                font-size: 1.8rem;
              }
              
              .banner-text h3 {
                font-size: 1.4rem;
              }
              
              .banner-text p {
                font-size: 1rem;
              }
            }
            </style>
                <style>
      /* Genel Stiller */
:root {
  --primary-color:#809CFF;
  --secondary-color: #121212;
  --accent-color: #FFC107;
  --text-color: #333333;
  --light-color: #ffffff;
  --gray-color: #f5f5f5;
  --border-color: #e0e0e0;
  --shadow-color: rgba(0, 0, 0, 0.08);
  --success-color: #4CAF50;
  --border-radius: 12px;
  --transition: all 0.3s ease;
}

.section-title {
  font-size: 2rem;
  font-weight: 700;
  margin-bottom: 15px;
  color: var(--secondary-color);
  text-align: center;
}

.section-description {
  font-size: 1.1rem;
  color: #666;
  text-align: center;
  margin-bottom: 40px;
  max-width: 800px;
  margin-left: auto;
  margin-right: auto;
}

/* 1. Hizmet Adımları Bölümü Stilleri */
.services-workflow {
  padding: 60px 20px;
  background-color: var(--light-color);
  margin-bottom: 30px;
}

.steps-container {
  max-width: 1000px;
  margin: 0 auto 40px;
}

.step {
  display: flex;
  margin-bottom: 30px;
  position: relative;
}

.step:not(:last-child)::after {
  content: '';
  position: absolute;
  left: 25px;
  top: 60px;
  height: calc(100% - 30px);
  width: 2px;
  background-color: var(--primary-color);
}

.step-number {
  flex-shrink: 0;
  width: 50px;
  height: 50px;
  background-color: var(--primary-color);
  color: var(--light-color);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.5rem;
  font-weight: 700;
  margin-right: 20px;
  z-index: 1;
}

.step-content {
  background-color: var(--gray-color);
  padding: 20px 25px;
  border-radius: var(--border-radius);
  box-shadow: 0 5px 15px var(--shadow-color);
  flex-grow: 1;
}

.step-content h3 {
  font-size: 1.25rem;
  font-weight: 600;
  margin-bottom: 10px;
  color: var(--secondary-color);
}

.step-content p {
  color: #666;
  margin: 0;
}

.workflow-btn {
  display: block;
  width: 200px;
  margin: 0 auto;
  padding: 14px 20px;
  background-color: var(--primary-color);
  color: var(--light-color);
  text-align: center;
  border-radius: 30px;
  font-weight: 600;
  text-decoration: none;
  transition: var(--transition);
}

.workflow-btn:hover {
  background-color: #6B85E8;
  transform: translateY(-3px);
  box-shadow: 0 8px 15px rgba(107, 133, 232, 0.3);
}

/* 2. Panel Özellikleri Bölümü Stilleri */
.panel-features {
  padding: 60px 20px;
  background-color: var(--gray-color);
  margin-bottom: 30px;
}

.features-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 25px;
  max-width: 1200px;
  margin: 0 auto;
}

.feature-item {
  background-color: var(--light-color);
  border-radius: var(--border-radius);
  padding: 30px;
  box-shadow: 0 5px 15px var(--shadow-color);
  transition: var(--transition);
}

.feature-item:hover {
  transform: translateY(-5px);
  box-shadow: 0 8px 25px var(--shadow-color);
}

.feature-icon {
  width: 60px;
  height: 60px;
  background-color: rgba(128, 156, 255, 0.1);
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 20px;
}

.feature-icon svg {
  stroke: var(--primary-color);
}

.feature-item h3 {
  font-size: 1.25rem;
  font-weight: 600;
  color: var(--secondary-color);
  margin-bottom: 12px;
}

.feature-item p {
  color: #666;
  margin: 0;
  line-height: 1.5;
}

/* 3. SSS Bölümü Stilleri */
.faq-section {
  padding: 60px 20px;
  background-color: var(--light-color);
  margin-bottom: 30px;
}

.faq-container {
  max-width: 900px;
  margin: 0 auto;
}

.faq-item {
  border: 1px solid var(--border-color);
  border-radius: var(--border-radius);
  margin-bottom: 15px;
  overflow: hidden;
}

.faq-question {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 25px;
  background-color: var(--light-color);
  cursor: pointer;
}

.faq-question h3 {
  font-size: 1.1rem;
  font-weight: 600;
  color: var(--secondary-color);
  margin: 0;
}

.toggle-icon {
  font-size: 1.5rem;
  font-weight: 700;
  color: var(--primary-color);
  transition: var(--transition);
}

.faq-answer {
  padding: 0 25px;
  max-height: 0;
  overflow: hidden;
  transition: var(--transition);
}

.faq-answer p {
  padding: 0 0 20px;
  margin: 0;
  color: #666;
  line-height: 1.6;
}

.faq-item.active .faq-answer {
  max-height: 500px;
}

.faq-item.active .toggle-icon {
  transform: rotate(45deg);
}

/* Duyarlı Tasarım */
@media (max-width: 768px) {
  .section-title {
    font-size: 1.75rem;
  }
  
  .section-description {
    font-size: 1rem;
  }
  
  .features-grid {
    grid-template-columns: 1fr;
  }
  
  .step {
    flex-direction: column;
  }
  
  .step-number {
    margin-bottom: 15px;
  }
  
  .step:not(:last-child)::after {
    left: 25px;
    top: 50px;
    height: calc(100% - 50px);
  }
}

@media (max-width: 480px) {
  .section-title {
    font-size: 1.5rem;
  }
  
  .workflow-btn {
    width: 100%;
  }
  
  .faq-question h3 {
    font-size: 1rem;
  }
}
    </style>
          <style>
            .company-banner {
              display: flex;
              background-color: #809CFF;
              border-radius: 24px;
              padding: 40px;
              margin:  0;
              position: relative;
              overflow: hidden;
              color: white;
            }
            
            .banner-content {
              flex: 1;
              z-index: 2;
            }
            
            .banner-text h2 {
              font-size: 2.2rem;
              font-weight: 700;
              margin-bottom: 10px;
            }
            
            .banner-text h3 {
              font-size: 1.8rem;
              font-weight: 600;
              margin-bottom: 20px;
            }
            
            .banner-text p {
              font-size: 1.1rem;
              max-width: 80%;
              margin-bottom: 30px;
              line-height: 1.5;
            }
            
            .banner-btn {
              display: inline-flex;
              align-items: center;
              background-color: #121212;
              color: white;
              padding: 14px 24px;
              border-radius: 30px;
              font-weight: 600;
              text-decoration: none;
              transition: all 0.3s ease;
            }
            
            .banner-btn:hover {
              background-color: #333;
              transform: translateY(-2px);
            }
            
            .btn-icon {
              margin-right: 10px;
            }
            
            .banner-link {
              display: block;
              color: white;
              text-decoration: underline;
              margin-top: 15px;
              font-size: 0.9rem;
            }
            
            .banner-image {
              position: relative;
              flex: 1;
            }
            
            .document-icon {
              position: absolute;
              top: 20%;
              right: 20%;
              width: 200px;
              height: 250px;
              background-color: white;
              border-radius: 15px;
              box-shadow: 0 10px 25px rgba(0,0,0,0.1);
              z-index: 1;
            }
            
            .document-icon::before,
            .document-icon::after {
              content: "";
              position: absolute;
              background-color: #E0E0E0;
              border-radius: 5px;
            }
            
            .document-icon::before {
              top: 40px;
              left: 20px;
              width: 120px;
              height: 15px;
            }
            .bg-success-500{
background-color: darkseagreen;
            }
            .document-icon::after {
              top: 70px;
              left: 20px;
              width: 160px;
              height: 15px;
            }
            
            .glasses-icon {
              position: absolute;
              bottom: 25%;
              right: 25%;
              width: 80px;
              height: 30px;
              border: 6px solid #111;
              border-radius: 50px;
              z-index: 2;
            }
            
            .glasses-icon::before,
            .glasses-icon::after {
              content: "";
              position: absolute;
              width: 35px;
              height: 35px;
              border: 6px solid #111;
              border-radius: 50%;
            }
            
            .glasses-icon::before {
              left: -20px;
              top: -10px;
            }
            
            .glasses-icon::after {
              right: -20px;
              top: -10px;
            }
            
            .circle-accent {
              position: absolute;
              top: -50%;
              right: -15%;
              width: 300px;
              height: 300px;
              background-color: rgba(255,255,255,0.1);
              border-radius: 50%;
            }
            
            @media (max-width: 992px) {
              .company-banner {
                flex-direction: column;
              }
              
              .banner-text p {
                max-width: 100%;
              }
              
              .banner-image {
                margin-top: 40px;
                height: 200px;
              }
              
              .document-icon {
                top: 0;
                right: 50%;
                transform: translateX(50%);
              }
              
              .circle-accent {
                display: none;
              }
            }
            
            @media (max-width: 576px) {
              .banner-text h2 {
                font-size: 1.8rem;
              }
              
              .banner-text h3 {
                font-size: 1.4rem;
              }
              
              .banner-text p {
                font-size: 1rem;
              }
            }
            /* İyileştirilmiş Şirket Bilgileri CSS */

/* Genel Stil İyileştirmeleri */
.step-content {
    transition: all 0.3s ease;
}

/* Eyalet Kartları */
.state-card {
    transition: all 0.3s ease;
    position: relative;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    background-color: white;
}

.state-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
}

.state-card.border-success-300::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    border-radius: inherit;
    pointer-events: none;
    z-index: 1;
    box-shadow: 0 0 0 2px rgba(52, 211, 153, 0.5);
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% {
        box-shadow: 0 0 0 0 rgba(52, 211, 153, 0.4);
    }
    70% {
        box-shadow: 0 0 0 6px rgba(52, 211, 153, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(52, 211, 153, 0);
    }
}

/* Custom Select İyileştirmeleri */
select {
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23718096' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-position: right 0.75rem center;
    background-size: 1em;
    padding-right: 2.5rem;
}

/* Ortak Sayısı Seçim Alanı */
.partner-count-container {
    position: relative;
    transition: all 0.3s ease;
}

/* Eyalet Göster/Gizle Butonu Efektleri */
#show-more-states {
    transition: all 0.3s ease;
}

#show-more-states svg {
    transition: transform 0.3s ease;
}

/* Opsiyonel Form Alanları */
.optional-field {
    position: relative;
}

.optional-field::after {
    content: 'Opsiyonel';
    position: absolute;
    top: 0;
    right: 0;
    font-size: 0.75rem;
    padding: 0.125rem 0.5rem;
    background-color: #f3f4f6;
    color: #6b7280;
    border-radius: 9999px;
}

/* Animasyon Geçişleri */
#more-states-container {
    transition: all 0.3s ease;
    max-height: 0;
    overflow: hidden;
}

#more-states-container:not(.hidden) {
    max-height: 500px;
}

/* Responsive İyileştirmeler */
@media (max-width: 768px) {
    .grid-cols-3 {
        grid-template-columns: repeat(1, minmax(0, 1fr));
    }
    
    .state-card {
        max-width: 100%;
    }
}

/* Bilgi Kutusu Stileri */
.info-box {
    position: relative;
    padding-left: 2rem;
    background-color: #f3f4f6;
    border-radius: 0.5rem;
    padding: 0.75rem;
}

.info-box svg {
    position: absolute;
    top: 0.75rem;
    left: 0.75rem;
}

/* Eyalet Kartları İçin Önerilen Rozeti */
.recommended-badge {
    position: absolute;
    top: 0;
    right: 0;
    background-color: #dcfce7;
    color: #047857;
    font-size: 0.65rem;
    font-weight: 600;
    padding: 0.25rem 0.5rem;
    border-radius: 0 0.5rem 0 0.5rem;
    z-index: 1;
}

/* Form Bölümleri Arası Boşluk */
.form-section + .form-section {
    margin-top: 1rem;
}

/* Diğer Eyaletler Gösterme Animasyonu */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

#more-states-container:not(.hidden) .state-card {
    animation: fadeIn 0.3s ease-in-out forwards;
}

#more-states-container:not(.hidden) .state-card:nth-child(1) {
    animation-delay: 0.05s;
}

#more-states-container:not(.hidden) .state-card:nth-child(2) {
    animation-delay: 0.1s;
}

#more-states-container:not(.hidden) .state-card:nth-child(3) {
    animation-delay: 0.15s;
}
            </style>

            <style>
              /* Modern Form Tasarımı CSS */

.uscompany-form-container {
  box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
  border-radius: 16px;
}

.uscompany-header {
  padding: 28px 32px;
  background-color: #fcfcfc;
}

.uscompany-header h2 {
  font-size: 28px;
  font-weight: 700;
  color: #222;
}

/* Adım göstergeleri */
.uscompany-steps {
  margin: 20px 0 10px;
  padding: 10px 0;
}

.uscompany-progress-bar {
  height: 3px;
  background-color: #f0f0f0;
}

.uscompany-progress {
  background-color: #000;
  transition: width 0.4s ease-in-out;
}

.uscompany-step-circle {
  width: 42px;
  height: 42px;
  transition: all 0.3s ease;
  box-shadow: 0 3px 8px rgba(0, 0, 0, 0.08);
  font-weight: 600;
  font-size: 16px;
}

.uscompany-step p {
  font-size: 13px;
  margin-top: 8px;
  font-weight: 500;
}

/* Form içeriği */
.uscompany-step-content {
  padding: 32px;
}

.uscompany-step-content h3 {
  font-size: 24px;
  margin-bottom: 12px;
  color: #222;
}

.uscompany-step-content p {
  color: #555;
  margin-bottom: 24px;
  font-size: 15px;
  line-height: 1.5;
}

/* Form grupları */
.uscompany-form-group {
  margin-bottom: 20px;
}

.uscompany-form-group label {
  display: block;
  font-size: 14px;
  font-weight: 600;
  margin-bottom: 8px;
  color: #444;
}

.uscompany-form-group input,
.uscompany-form-group select {
  width: 100%;
  height: 52px;
  padding: 0 16px;
  border-radius: 12px;
  border: 1.5px solid #e0e0e0;
  font-size: 15px;
  transition: all 0.3s ease;
  box-shadow: 0 2px 4px rgba(0, 0, 0, 0.03);
}

.uscompany-form-group input:focus,
.uscompany-form-group select:focus {
  border-color: #000;
  box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08);
  outline: none;
}

/* Kartlar */
.uscompany-type-card,
.uscompany-state-card {
  border-radius: 14px;
  transition: all 0.3s ease;
  cursor: pointer;
  position: relative;
  padding: 20px;
  height: 100%;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
  border: 2px solid transparent;
}

.uscompany-type-card:hover,
.uscompany-state-card:hover {
  transform: translateY(-4px);
  box-shadow: 0 8px 16px rgba(0, 0, 0, 0.08);
}

.uscompany-type-card.border-emerald-500,
.uscompany-state-card.border-emerald-500 {
  border-color: #000 !important;
  background-color: #f9f9f9;
}

.uscompany-type-card h4,
.uscompany-state-card h5 {
  font-weight: 600;
  color: #222;
  font-size: 17px;
}

.uscompany-type-card p {
  font-size: 14px;
  color: #666;
  line-height: 1.5;
}

/* Form card */
.uscompany-form-card {
  border-radius: 12px;
  margin-bottom: 24px;
  padding: 24px;
  box-shadow: 0 3px 12px rgba(0, 0, 0, 0.04);
  border: 1px solid #eaeaea;
  transition: all 0.3s ease;
}

.uscompany-form-card:hover {
  box-shadow: 0 6px 16px rgba(0, 0, 0, 0.07);
}

.uscompany-form-card h4 {
  font-size: 18px;
  font-weight: 600;
  color: #222;
  margin-bottom: 12px;
}

/* Checkbox ve radio */
.uscompany-checkbox,
.uscompany-radio {
  width: 20px;
  height: 20px;
  border-color: #000;
}

.uscompany-checkbox:checked,
.uscompany-radio:checked {
  background-color: #000;
  border-color: #000;
}

/* Butonlar */
.uscompany-next-btn,
.uscompany-prev-btn {
  border-radius: 12px;
  font-weight: 600;
  font-size: 15px;
  transition: all 0.3s ease;
  padding: 12px 24px;
  background-color: #000;
}

.uscompany-next-btn:hover {
  background-color: #333;
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

.uscompany-prev-btn {
  width: 48px;
  height: 48px;
  display: flex;
  align-items: center;
  justify-content: center;
  background-color: #000;
}

.uscompany-prev-btn:hover {
  background-color: #333;
}

.uscompany-support-btn {
  border-radius: 10px;
  font-weight: 500;
  transition: all 0.3s ease;
  background-color: #f5f5f5;
}

.uscompany-support-btn:hover {
  background-color: #eaeaea;
}



/* Platform logoları */
.uscompany-type-card img.grayscale {
  filter: grayscale(100%);
  opacity: 0.7;
  transition: all 0.3s ease;
}

.uscompany-type-card img.grayscale:hover {
  filter: grayscale(0);
  opacity: 1;
}

/* Popup tasarımı */
[id$="-popup"] .rounded-lg {
  border-radius: 16px;
  overflow: hidden;
}

[id$="-popup"] h3 {
  font-size: 20px;
  font-weight: 600;
}

[id$="-popup"] .p-5 {
  padding: 24px;
}

/* Özet sayfası */
#uscompany-summary-name,
#uscompany-summary-phone,
#uscompany-summary-type,
#uscompany-summary-state,
#uscompany-summary-partners,
#uscompany-summary-companyname {
  font-weight: 600;
  font-size: 15px;
  color: #222;
}

/* Özel düğme stilleri */
#uscompany-complete-order {
  font-size: 16px;
  font-weight: 600;
  padding: 14px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

/* Responsive düzenlemeler */
@media (max-width: 768px) {
  .uscompany-header {
    padding: 20px;
  }
  
  .uscompany-step-content {
    padding: 20px;
  }
  
  .uscompany-step-circle {
    width: 36px;
    height: 36px;
    font-size: 14px;
  }
  
  .uscompany-step p {
    font-size: 11px;
  }
}

/* Badge stilleri */
.bg-emerald-100 {
  background-color: #f0f9f6;
}

.text-emerald-800 {
  color: #166547;
}

.bg-blue-100 {
  background-color: #e6f3ff;
}

.text-blue-800 {
  color: #1a56db;
}

.bg-amber-100 {
  background-color: #fff8e6;
}

.text-amber-800 {
  color: #9a6700;
}

/* Öne çıkan seçenekler için */
.border-emerald-500.bg-emerald-50 {
  background-color: #f0f9f6 !important;
  border-color: #000 !important;
}

/* State kartları */
.uscompany-state-card .text-xs {
  font-size: 13px;
}

.uscompany-state-card .text-sm {
  font-size: 15px;
}

/* Ekstra dolgular ve boşluklar */
.mb-8 {
  margin-bottom: 32px;
}

.gap-5 {
  gap: 20px;
}

/* Şirket adı alanı */
#uscompany-company-name, 
#uscompany-company-name-2, 
#uscompany-company-name-3 {
  height: 52px;
  border-radius: 12px;
}

/* Placeholder rengi */
::placeholder {
  color: #aaa;
}

/* Genel metin renkleri */
.text-gray-600 {
  color: #555;
}

.text-gray-800 {
  color: #222;
}

/* Animasyonlu geçişler */
.transition-all {
  transition-duration: 0.3s;
}
            </style>
            <style>
  /* Modern Form Stilleri buraya gömülecek */
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
  
  .uscompany-form-container {
    font-family: 'Inter', sans-serif;
  }
  
  /* Diğer CSS dosyadan buraya dahil edilecek */
</style>
  </head>
  <body>
    <!-- layout start -->
    <div class="layout-wrapper  w-full active">
      <div class="relative flex w-full">
        <aside
        class="sidebar-wrapper fixed top-0 z-30 block h-full w-[308px] bg-white dark:bg-darkblack-600 sm:hidden xl:block"
      >
        <div
          class="sidebar-header relative z-30 flex h-[108px] w-full items-center border-b border-r border-b-[#F7F7F7] border-r-[#F7F7F7] pl-[50px] dark:border-darkblack-400"
        >
          <a href="./">
            <img
          src="../img/turanecom-08.png"
              class="block dark:hidden"
              alt="logo"
              style="width: 90%;height:100%"
            />
            <img src="../img/turanecom-08.png"
              class="hidden dark:block"
              alt="logo"
            />
          </a>
          <button
            type="button"
            class="drawer-btn absolute right-0 top-auto"
            title="Ctrl+b"
          >
            <span>
              <svg
                width="16"
                height="40"
                viewBox="0 0 16 40"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
              >
                <path
                  d="M0 10C0 4.47715 4.47715 0 10 0H16V40H10C4.47715 40 0 35.5228 0 30V10Z"
                  fill="#3776b2"
                />
                <path
                  d="M10 15L6 20.0049L10 25.0098"
                  stroke="#ffffff"
                  stroke-width="1.2"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                />
              </svg>
            </span>
          </button>
        </div>
        <div
          class="sidebar-body overflow-style-none  relative z-30 h-screen w-full overflow-y-scroll pb-[200px] pl-[48px] pt-[14px]"
        >
          <div class="nav-wrapper mb-[36px] pr-[50px]">
            <div class="item-wrapper mb-5">
              <h4
                class="border-b border-bgray-200 text-sm font-medium leading-7 text-bgray-700 dark:border-darkblack-400 dark:text-bgray-50"
              >
                Menü
              </h4>
              <ul class="mt-2.5">
                <li class="item py-[11px] text-bgray-900 dark:text-white">
                  <a href="./">
                    <div class="flex items-center justify-between">
                      <div class="flex items-center space-x-2.5">
                        <span class="item-ico">
                          <svg
                            width="18"
                            height="21"
                            viewBox="0 0 18 21"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                          >
                            <path
                              class="path-1"
                              d="M0 8.84719C0 7.99027 0.366443 7.17426 1.00691 6.60496L6.34255 1.86217C7.85809 0.515019 10.1419 0.515019 11.6575 1.86217L16.9931 6.60496C17.6336 7.17426 18 7.99027 18 8.84719V17C18 19.2091 16.2091 21 14 21H4C1.79086 21 0 19.2091 0 17V8.84719Z"
                              fill="#1A202C"
                            />
                            <path
                              class="path-2"
                              d="M5 17C5 14.7909 6.79086 13 9 13C11.2091 13 13 14.7909 13 17V21H5V17Z"
                              fill="#3776b2"
                            />
                          </svg>
                        </span>
                        <span
                          class="item-text text-lg font-medium leading-none"
                          >Ana Sayfa</span
                        >
                      </div>
                    
                    </div>
                  </a>
                </li>
                <li class="item py-[11px] text-bgray-900 dark:text-white">
                  <a href="#">
                    <div class="flex items-center justify-between">
                      <div class="flex items-center space-x-2.5">
                        <span class="item-ico">
                          <svg
                            width="18"
                            height="20"
                            viewBox="0 0 18 20"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                          >
                            <path
                              d="M18 16V6C18 3.79086 16.2091 2 14 2H4C1.79086 2 0 3.79086 0 6V16C0 18.2091 1.79086 20 4 20H14C16.2091 20 18 18.2091 18 16Z"
                              fill="#1A202C"
                              class="path-1"
                            />
                            <path
                              fill-rule="evenodd"
                              clip-rule="evenodd"
                              d="M4.25 8C4.25 7.58579 4.58579 7.25 5 7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H5C4.58579 8.75 4.25 8.41421 4.25 8Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                            <path
                              fill-rule="evenodd"
                              clip-rule="evenodd"
                              d="M4.25 12C4.25 11.5858 4.58579 11.25 5 11.25H13C13.4142 11.25 13.75 11.5858 13.75 12C13.75 12.4142 13.4142 12.75 13 12.75H5C4.58579 12.75 4.25 12.4142 4.25 12Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                            <path
                              fill-rule="evenodd"
                              clip-rule="evenodd"
                              d="M4.25 16C4.25 15.5858 4.58579 15.25 5 15.25H9C9.41421 15.25 9.75 15.5858 9.75 16C9.75 16.4142 9.41421 16.75 9 16.75H5C4.58579 16.75 4.25 16.4142 4.25 16Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                            <path
                              d="M11 0H7C5.89543 0 5 0.895431 5 2C5 3.10457 5.89543 4 7 4H11C12.1046 4 13 3.10457 13 2C13 0.895431 12.1046 0 11 0Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                          </svg>
                        </span>
                        <span
                          class="item-text text-lg font-medium leading-none"
                          >Şirketim</span
                        >
                        
                      </div>
                      <span>
                        <svg
                          width="6"
                          height="12"
                          viewBox="0 0 6 12"
                          fill="none"
                          class="fill-current"
                          xmlns="http://www.w3.org/2000/svg"
                        >
                          <path
                            fill-rule="evenodd"
                            clip-rule="evenodd"
                            fill="currentColor"
                            d="M0.531506 0.414376C0.20806 0.673133 0.155619 1.1451 0.414376 1.46855L4.03956 6.00003L0.414376 10.5315C0.155618 10.855 0.208059 11.3269 0.531506 11.5857C0.854952 11.8444 1.32692 11.792 1.58568 11.4685L5.58568 6.46855C5.80481 6.19464 5.80481 5.80542 5.58568 5.53151L1.58568 0.531506C1.32692 0.20806 0.854953 0.155619 0.531506 0.414376Z"
                          />
                        </svg>
                      </span>
                    </div>
                  </a>
                  <ul
                    class="sub-menu ml-2.5 mt-[22px] border-l border-success-100 pl-5"
                  >
                    <li>
                      <a
                        href="subscription.php"
                        class="text-md inline-block py-1.5 font-medium text-bgray-600 transition-all hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300"
                        >Abonelik Yönetimi</a
                      >
                    </li>
                    <li>
                      <a
                        href="documents.php"
                        class="text-md inline-block py-1.5 font-medium text-bgray-600 transition-all hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300"
                        >Dokümanlarım</a
                      >
                    </li>
                    <li>
                      <a
                        href="profile.php"
                        class="text-md inline-block py-1.5 font-medium text-bgray-600 transition-all hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300"
                        >Bilgilerim</a
                      >
                    </li>
                  </ul>
                </li>
                <li class="item py-[11px] text-bgray-900 dark:text-white">
                  <a href="services.php">
                    <div class="flex items-center justify-between">
                      <div class="flex items-center space-x-2.5">
                        <span class="item-ico">
                          <svg
                            width="18"
                            height="21"
                            viewBox="0 0 18 21"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                          >
                            <path
                              d="M17.5 12.5C17.5 17.1944 13.6944 21 9 21C4.30558 21 0.5 17.1944 0.5 12.5C0.5 7.80558 4.30558 4 9 4C13.6944 4 17.5 7.80558 17.5 12.5Z"
                              fill="#1A202C"
                              class="path-1"
                            />
                            <path
                              fill-rule="evenodd"
                              clip-rule="evenodd"
                              d="M8.99995 1.75C8.02962 1.75 7.09197 1.88462 6.20407 2.13575C5.80549 2.24849 5.39099 2.01676 5.27826 1.61818C5.16553 1.21961 5.39725 0.805108 5.79583 0.692376C6.81525 0.404046 7.89023 0.25 8.99995 0.25C10.1097 0.25 11.1846 0.404046 12.2041 0.692376C12.6026 0.805108 12.8344 1.21961 12.7216 1.61818C12.6089 2.01676 12.1944 2.24849 11.7958 2.13fill="#3776b2"
                              class="path-2"
                            />
                            <path
                              d="M11 13C11 14.1046 10.1046 15 9 15C7.89543 15 7 14.1046 7 13C7 11.8954 7.89543 11 9 11C10.1046 11 11 11.8954 11 13Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                            <path
                              fill-rule="evenodd"
                              clip-rule="evenodd"
                              d="M9 7.25C9.41421 7.25 9.75 7.58579 9.75 8V12C9.75 12.4142 9.41421 12.75 9 12.75C8.58579 12.75 8.25 12.4142 8.25 12V8C8.25 7.58579 8.58579 7.25 9 7.25Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                          </svg>
                        </span>
                        <span
                          class="item-text text-lg font-medium leading-none"
                          >Hizmetler</span
                        >
                      </div>
                    </div>
                  </a>
                </li>
                <li class="item py-[11px] text-bgray-900 dark:text-white">
                  <a href="tax-manager.php">
                    <div class="flex items-center justify-between">
                      <div class="flex items-center space-x-2.5">
                        <span class="item-ico">
                          <svg
                            width="20"
                            height="20"
                            viewBox="0 0 20 20"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                          >
                            <path
                              d="M0 4C0 1.79086 1.79086 0 4 0H16C18.2091 0 20 1.79086 20 4V16C20 18.2091 18.2091 20 16 20H4C1.79086 20 0 18.2091 0 16V4Z"
                              fill="#1A202C"
                              class="path-1"
                            />
                            <path
                              d="M14 9C12.8954 9 12 9.89543 12 11L12 13C12 14.1046 12.8954 15 14 15C15.1046 15 16 14.1046 16 13V11C16 9.89543 15.1046 9 14 9Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                            <path
                              d="M6 5C4.89543 5 4 5.89543 4 7L4 13C4 14.1046 4.89543 15 6 15C7.10457 15 8 14.1046 8 13L8 7C8 5.89543 7.10457 5 6 5Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                          </svg>
                        </span>
                        <span
                          class="item-text text-lg font-medium leading-none"
                          >Vergi Yönetimi</span
                        >
                      </div>
                    </div>
                  </a>
                </li>
                <li class="item py-[11px] text-bgray-900 dark:text-white">
                  <a href="address.php">
                    <div class="flex items-center justify-between">
                      <div class="flex items-center space-x-2.5">
                        <span class="item-ico">
                          <svg
                            width="20"
                            height="18"
                            viewBox="0 0 20 18"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                          >
                            <path
                              d="M20 4C20 1.79086 18.2091 0 16 0H4C1.79086 0 0 1.79086 0 4V14C0 16.2091 1.79086 18 4 18H16C18.2091 18 20 16.2091 20 14V4Z"
                              fill="#1A202C"
                              class="path-1"
                            />
                            <path
                              d="M6 9C6 7.34315 4.65685 6 3 6H0V12H3C4.65685 12 6 10.6569 6 9Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                          </svg>
                        </span>
                        <span
                          class="item-text text-lg font-medium leading-none"
                          >Adreslerim</span
                        >
                      </div>
                    </div>
                  </a>
                </li>
                <li class="item py-[11px] text-bgray-900 dark:text-white opacity-50 cursor-not-allowed pointer-events-none">
  <a href="#" class="pointer-events-none">
    <div class="flex items-center justify-between">
      <div class="flex items-center space-x-2.5">
        <span class="item-ico">
          <svg
            width="20"
            height="20"
            viewBox="0 0 20 20"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
          >
            <path
              d="M18 11C18 15.9706 13.9706 20 9 20C4.02944 20 0 15.9706 0 11C0 6.02944 4.02944 2 9 2C13.9706 2 18 6.02944 18 11Z"
              fill="#B0B0B0"
              class="path-1"
            />
            <path
              d="M19.8025 8.01277C19.0104 4.08419 15.9158 0.989557 11.9872 0.197453C10.9045 -0.0208635 10 0.89543 10 2V8C10 9.10457 10.8954 10 12 10H18C19.1046 10 20.0209 9.09555 19.8025 8.01277Z"
              fill="#D1D1D1"
              class="path-2"
            />
          </svg>
        </span>
        <span class="item-text text-lg font-medium leading-none text-gray-400">Online Muhasebe</span>
      </div>
      <span>
        <svg
          width="6"
          height="12"
          viewBox="0 0 6 12"
          fill="none"
          class="fill-gray-400"
          xmlns="http://www.w3.org/2000/svg"
        >
          <path
            fill-rule="evenodd"
            clip-rule="evenodd"
            fill="currentColor"
            d="M0.531506 0.414376C0.20806 0.673133 0.155619 1.1451 0.414376 1.46855L4.03956 6.00003L0.414376 10.5315C0.155618 10.855 0.208059 11.3269 0.531506 11.5857C0.854952 11.8444 1.32692 11.792 1.58568 11.4685L5.58568 6.46855C5.80481 6.19464 5.80481 5.80542 5.58568 5.53151L1.58568 0.531506C1.32692 0.20806 0.854953 0.155619 0.531506 0.414376Z"
          />
        </svg>
      </span>
    </div>
  </a>
  <ul class="sub-menu ml-2.5 mt-[22px] border-l border-gray-300 pl-5">
    <li>
      
        <a href="#"
        class="text-md inline-block py-1.5 font-medium text-gray-400 transition-all pointer-events-none"
      >Ön Muhasebe</a>
    </li>
  </ul>
</li>
<li class="item py-[11px] text-bgray-900 dark:text-white">
  <a href="marka-tescil.php">
    <div class="flex items-center justify-between">
      <div class="flex items-center space-x-2.5">
        <span class="item-ico">
          <svg
            width="24"
            height="24"
            viewBox="0 0 24 24"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
          >
            <path
              d="M11.8889 22C13.4278 22 14.737 21.0724 15.2222 19.7778H8.55554C9.04075 21.0724 10.35 22 11.8889 22Z"
              fill="#3776b2"
              class="path-2"
            />
            <path
              fill-rule="evenodd"
              clip-rule="evenodd"
              d="M13.7662 2.83781C13.3045 2.32351 12.6345 2 11.8889 2C10.4959 2 9.36673 3.12921 9.36673 4.52216V4.6374C6.98629 5.45244 5.224 7.38959 4.95607 9.75021L4.4592 14.1281C4.36971 14.9165 4.03716 15.6684 3.49754 16.3024C2.27862 17.7343 3.43826 19.7778 5.46979 19.7778H18.308C20.3395 19.7778 21.4992 17.7343 20.2802 16.3024C19.7406 15.6684 19.4081 14.9165 19.3186 14.1281L18.8217 9.75021C18.8148 9.68916 18.8068 9.6284 18.7979 9.56793C18.3712 9.70421 17.9164 9.77778 17.4444 9.77778C14.9898 9.77778 13 7.78793 13 5.33333C13 4.40827 13.2826 3.54922 13.7662 2.83781Z"
              fill="#1A202C"
              class="path-1"
            />
            <circle
              cx="17.4444"
              cy="5.33333"
              r="3.33333"
              fill="#3776b2"
              class="path-2"
            />
          </svg>
        </span>
        <span
          class="item-text text-lg font-medium leading-none"
          >Marka Tescil</span
        >
      </div>
    </div>
  </a>
</li>
<li class="item py-[11px] text-bgray-900 dark:text-white opacity-50 cursor-not-allowed pointer-events-none">
  <a href="#" class="pointer-events-none">
    <div class="flex items-center justify-between">
      <div class="flex items-center space-x-2.5">
        <span class="item-ico">
          <svg
            width="24"
            height="24"
            viewBox="0 0 24 24"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
          >
            <path
              d="M1.57666 3.61499C1.57666 2.51042 2.47209 1.61499 3.57666 1.61499H8.5C9.60456 1.61499 10.5 2.51042 10.5 3.61499V8.53833C10.5 9.64289 9.60456 10.5383 8.49999 10.5383H3.57666C2.47209 10.5383 1.57666 9.64289 1.57666 8.53832V3.61499Z"
              fill="#B0B0B0"
              class="path-1"
            />
            <path
              d="M13.5 15.5383C13.5 14.4338 14.3954 13.5383 15.5 13.5383H20.4233C21.5279 13.5383 22.4233 14.4338 22.4233 15.5383V20.4617C22.4233 21.5662 21.5279 22.4617 20.4233 22.4617H15.5C14.3954 22.4617 13.5 21.5662 13.5 20.4617V15.5383Z"
              fill="#B0B0B0"
              class="path-1"
            />
            <circle
              cx="6.03832"
              cy="18"
              r="4.46166"
              fill="#B0B0B0"
              class="path-1"
            />
            <path
              fill-rule="evenodd"
              clip-rule="evenodd"
              d="M18 2C18.4142 2 18.75 2.33579 18.75 2.75V5.25H21.25C21.6642 5.25 22 5.58579 22 6C22 6.41421 21.6642 6.75 21.25 6.75H18.75V9.25C18.75 9.66421 18.4142 10 18 10C17.5858 10 17.25 9.66421 17.25 9.25V6.75H14.75C14.3358 6.75 14 6.41421 14 6C14 5.58579 14.3358 5.25 14.75 5.25H17.25V2.75C17.25 2.33579 17.5858 2 18 2Z"
              fill="#D1D1D1"
              class="path-2"
            />
          </svg>
        </span>
        <span
          class="item-text text-lg font-medium leading-none text-gray-400"
          >Bankacılık & Ödeme</span
        >
      </div>
      <span>
        <svg
          width="6"
          height="12"
          viewBox="0 0 6 12"
          fill="none"
          class="fill-gray-400"
          xmlns="http://www.w3.org/2000/svg"
        >
          <path
            fill-rule="evenodd"
            clip-rule="evenodd"
            fill="currentColor"
            d="M0.531506 0.414376C0.20806 0.673133 0.155619 1.1451 0.414376 1.46855L4.03956 6.00003L0.414376 10.5315C0.155618 10.855 0.208059 11.3269 0.531506 11.5857C0.854952 11.8444 1.32692 11.792 1.58568 11.4685L5.58568 6.46855C5.80481 6.19464 5.80481 5.80542 5.58568 5.53151L1.58568 0.531506C1.32692 0.20806 0.854953 0.155619 0.531506 0.414376Z"
          />
        </svg>
      </span>
    </div>
  </a>
  <ul
    class="sub-menu ml-2.5 mt-[22px] border-l border-gray-300 pl-5"
  >
    <li>
      
       <a href="#"
        class="text-md inline-block py-1.5 font-medium text-gray-400 pointer-events-none"
        >Açık Bankacılık</a
      >
    </li>
    <li>
      
       <a href="#"
        class="text-md inline-block py-1.5 font-medium text-gray-400 pointer-events-none"
        >Ödemelerim</a
      >
    </li>
  </ul>
</li>
                <li class="item py-[11px] text-bgray-900 dark:text-white">
                  <a href="davet.php">
                    <div class="flex items-center justify-between">
                      <div class="flex items-center space-x-2.5">
                        <span class="item-ico">
                          <svg
                            width="18"
                            height="21"
                            viewBox="0 0 18 21"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                          >
                            <path
                              d="M0 6.5C0 4.29086 1.79086 2.5 4 2.5H14C16.2091 2.5 18 4.29086 18 6.5V8V17C18 19.2091 16.2091 21 14 21H4C1.79086 21 0 19.2091 0 17V8V6.5Z"
                              fill="#1A202C"
                              class="path-1"
                            />
                            <path
                              d="M14 2.5H4C1.79086 2.5 0 4.29086 0 6.5V8H18V6.5C18 4.29086 16.2091 2.5 14 2.5Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                            <path
                              fill-rule="evenodd"
                              clip-rule="evenodd"
                              d="M5 0.25C5.41421 0.25 5.75 0.585786 5.75 1V4C5.75 4.41421 5.41421 4.75 5 4.75C4.58579 4.75 4.25 4.41421 4.25 4V1C4.25 0.585786 4.58579 0.25 5 0.25ZM13 0.25C13.4142 0.25 13.75 0.585786 13.75 1V4C13.75 4.41421 13.4142 4.75 13 4.75C12.5858 4.75 12.25 4.41421 12.25 4V1C12.25 0.585786 12.5858 0.25 13 0.25Z"
                              fill="#1A202C"
                              class="path-2"
                            />
                            <circle cx="9" cy="14" r="1" fill="#3776b2" />
                            <circle
                              cx="13"
                              cy="14"
                              r="1"
                              fill="#3776b2"
                              class="path-2"
                            />
                            <circle
                              cx="5"
                              cy="14"
                              r="1"
                              fill="#3776b2"
                              class="path-2"
                            />
                          </svg>
                        </span>
                        <span
                          class="item-text text-lg font-medium leading-none"
                          >Davet Et Kazan</span
                        >
                      </div>
                    </div>
                  </a>
                </li>

              </ul>
            </div>
            <div class="item-wrapper mb-5">
              <h4
                class="border-b border-bgray-200 text-sm font-medium leading-7 text-bgray-700 dark:border-darkblack-400 dark:text-bgray-50"
              >
                Yardım
              </h4>
              <ul class="mt-2.5">
                <li class="item py-[11px] text-bgray-900 dark:text-white">
                  <a href="destek.php">
                    <div class="flex items-center justify-between">
                      <div class="flex items-center space-x-2.5">
                        <span class="item-ico">
                          <svg
                            width="20"
                            height="18"
                            viewBox="0 0 20 18"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                          >
                            <path
                              d="M5 2V11C5 12.1046 5.89543 13 7 13H18C19.1046 13 20 12.1046 20 11V2C20 0.895431 19.1046 0 18 0H7C5.89543 0 5 0.89543 5 2Z"
                              fill="#1A202C"
                              class="path-1"
                            />
                            <path
                              d="M0 15C0 13.8954 0.895431 13 2 13H2.17157C2.70201 13 3.21071 13.2107 3.58579 13.5858C4.36683 14.3668 5.63317 14.3668 6.41421 13.5858C6.78929 13.2107 7.29799 13 7.82843 13H8C9.10457 13 10 13.8954 10 15V16C10 17.1046 9.10457 18 8 18H2C0.89543 18 0 17.1046 0 16V15Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                            <path
                              d="M7.5 9.5C7.5 10.8807 6.38071 12 5 12C3.61929 12 2.5 10.8807 2.5 9.5C2.5 8.11929 3.61929 7 5 7C6.38071 7 7.5 8.11929 7.5 9.5Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                            <path
                              fill-rule="evenodd"
                              clip-rule="evenodd"
                              d="M8.25 4.5C8.25 4.08579 8.58579 3.75 9 3.75L16 3.75C16.4142 3.75 16.75 4.08579 16.75 4.5C16.75 4.91421 16.4142 5.25 16 5.25L9 5.25C8.58579 5.25 8.25 4.91421 8.25 4.5Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                            <path
                              fill-rule="evenodd"
                              clip-rule="evenodd"
                              d="M11.25 8.5C11.25 8.08579 11.5858 7.75 12 7.75L16 7.75C16.4142 7.75 16.75 8.08579 16.75 8.5C16.75 8.91421 16.4142 9.25 16 9.25L12 9.25C11.5858 9.25 11.25 8.91421 11.25 8.5Z"
                              fill="#3776b2"
                              class="path-2"
                            />
                          </svg>
                        </span>
                        <span
                          class="item-text text-lg font-medium leading-none"
                          >Destek & Yardım</span
                        >
                      </div>
                    </div>
                  </a>
                </li>
              
              </ul>
            </div>

          </div>
          <div class="upgrade-wrapper mb-[26px] h-[172px] w-full pr-[24px]">
            <div
              class="upgrade-banner relative h-full w-full rounded-lg"
              style="background-image: url(./assets/images/bg/upgrade-bg.png)"
            >
              <div
                style="left: calc(50% - 20px); top: -20px"
                class="absolute flex h-10 w-10 items-center justify-center rounded-full border border-white bg-success-300"
              >
                <span>
                  <svg
                    width="24"
                    height="24"
                    viewBox="0 0 24 24"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                  >
                    <path
                      d="M14 12.75C14 11.7835 13.1046 11 12 11C10.8954 11 10 11.7835 10 12.75C10 13.7165 10.8954 14.5 12 14.5C13.1046 14.5 14 15.2835 14 16.25C14 17.2165 13.1046 18 12 18C10.8954 18 10 17.2165 10 16.25"
                      stroke="white"
                      stroke-width="1.5"
                      stroke-linecap="round"
                    />
                    <path
                      d="M12 9.5V11"
                      stroke="white"
                      stroke-width="1.5"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                    <path
                      d="M12 18V19.5"
                      stroke="white"
                      stroke-width="1.5"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                    <path
                      d="M5.63246 11.1026C6.44914 8.65258 8.74197 7 11.3246 7H12.6754C15.258 7 17.5509 8.65258 18.3675 11.1026L19.3675 14.1026C20.6626 17.9878 17.7708 22 13.6754 22H10.3246C6.22921 22 3.33739 17.9878 4.63246 14.1026L5.63246 11.1026Z"
                      stroke="white"
                      stroke-width="1.5"
                      stroke-linejoin="round"
                    />
                    <path
                      d="M14.0859 7L9.91411 7L8.51303 5.39296C7.13959 3.81763 8.74185 1.46298 10.7471 2.10985L11.6748 2.40914C11.8861 2.47728 12.1139 2.47728 12.3252 2.40914L13.2529 2.10985C15.2582 1.46298 16.8604 3.81763 15.487 5.39296L14.0859 7Z"
                      stroke="white"
                      stroke-width="1.5"
                      stroke-linejoin="round"
                    />
                  </svg>
                </span>
              </div>
              <h1 class="mb-2 pt-8 text-center text-xl font-bold text-white">
                 %10 İade Fırsatı  
              </h1>
              <p
                class="mb-2 px-7 text-center text-sm leading-5 text-white opacity-[0.5]"
              >
                Arkadaşlarını Davet Et, İade Puan Kazan.
              </p>
              <div class="flex justify-center">
                <a href="davet.php">
                  <div
                    class="flex h-[36px] w-[134px] justify-center rounded-lg bg-success-300 transition duration-300 ease-in-out hover:bg-success-400"
                  >
                    <div class="flex items-center space-x-1.5">
                      <span class="text-sm font-semibold text-white"
                        >Hemen İncele</span
                      >
                      <span>
                        <svg
                          width="12"
                          height="8"
                          viewBox="0 0 12 8"
                          fill="none"
                          xmlns="http://www.w3.org/2000/svg"
                        >
                          <path
                            d="M1.33301 4H10.6663"
                            stroke="white"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                          />
                          <path
                            d="M8 6.66667L10.6667 4"
                            stroke="white"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                          />
                          <path
                            d="M8 1.33325L10.6667 3.99992"
                            stroke="white"
                            stroke-width="1.5"
                            stroke-linecap="round"
                            stroke-linejoin="round"
                          />
                        </svg>
                      </span>
                    </div>
                  </div>
                </a>
              </div>
            </div>
          </div>
        
        </div>
      </aside>
<!-- Düzeltilmiş mobil sidebar kısmı -->
<aside class="relative hidden w-[96px] bg-white dark:bg-black sm:block">
  <div class="sidebar-wrapper-collapse relative top-0 z-30 w-full">
    <div
      class="sidebar-header sticky top-0 z-20 flex h-[108px] w-full items-center justify-center border-b border-r border-b-[#F7F7F7] border-r-[#F7F7F7] bg-white dark:border-darkblack-500 dark:bg-darkblack-600"
    >
      <a href="index.html">
        <?php include 'logo.php'; ?>
      </a>
    </div>
    <div class="sidebar-body w-full pt-[14px]">
      <div class="flex flex-col items-center">
        <div class="nav-wrapper mb-[36px]">
          <div class="item-wrapper mb-5">
            <ul class="mt-2.5 flex flex-col items-center justify-center">
              <!-- Ana Sayfa -->
              <li class="item px-[43px] py-[11px]">
                <a href="index.php">
                  <span class="item-ico">
                    <svg
                      width="18"
                      height="21"
                      viewBox="0 0 18 21"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path
                        class="path-1"
                        d="M0 8.84719C0 7.99027 0.366443 7.17426 1.00691 6.60496L6.34255 1.86217C7.85809 0.515019 10.1419 0.515019 11.6575 1.86217L16.9931 6.60496C17.6336 7.17426 18 7.99027 18 8.84719V17C18 19.2091 16.2091 21 14 21H4C1.79086 21 0 19.2091 0 17V8.84719Z"
                        fill="#1A202C"
                      />
                      <path
                        class="path-2"
                        d="M5 17C5 14.7909 6.79086 13 9 13C11.2091 13 13 14.7909 13 17V21H5V17Z"
                        fill="#3776b2"
                      />
                    </svg>
                  </span>
                </a>
                <ul class="sub-menu min-w-[200px] rounded-lg border-l border-success-100 bg-white px-5 py-2 shadow-lg">
                  <li>
                    <a href="index.php" class="text-md inline-block py-1.5 font-medium text-bgray-600 hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300">Ana Sayfa</a>
                  </li>
                </ul>
              </li>
              
              <!-- Şirketim -->
              <li class="item px-[43px] py-[11px]">
                <a href="#">
                  <span class="item-ico">
                    <svg
                      width="18"
                      height="20"
                      viewBox="0 0 18 20"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path
                        d="M18 16V6C18 3.79086 16.2091 2 14 2H4C1.79086 2 0 3.79086 0 6V16C0 18.2091 1.79086 20 4 20H14C16.2091 20 18 18.2091 18 16Z"
                        fill="#1A202C"
                        class="path-1"
                      />
                      <path
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M4.25 8C4.25 7.58579 4.58579 7.25 5 7.25H13C13.4142 7.25 13.75 7.58579 13.75 8C13.75 8.41421 13.4142 8.75 13 8.75H5C4.58579 8.75 4.25 8.41421 4.25 8Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                      <path
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M4.25 12C4.25 11.5858 4.58579 11.25 5 11.25H13C13.4142 11.25 13.75 11.5858 13.75 12C13.75 12.4142 13.4142 12.75 13 12.75H5C4.58579 12.75 4.25 12.4142 4.25 12Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                      <path
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M4.25 16C4.25 15.5858 4.58579 15.25 5 15.25H9C9.41421 15.25 9.75 15.5858 9.75 16C9.75 16.4142 9.41421 16.75 9 16.75H5C4.58579 16.75 4.25 16.4142 4.25 16Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                      <path
                        d="M11 0H7C5.89543 0 5 0.895431 5 2C5 3.10457 5.89543 4 7 4H11C12.1046 4 13 3.10457 13 2C13 0.895431 12.1046 0 11 0Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                    </svg>
                  </span>
                </a>
                <ul class="sub-menu min-w-[200px] rounded-lg border-l border-success-100 bg-white px-5 py-2 shadow-lg">
                  <li>
                    <a href="#" class="text-md inline-block py-1.5 font-medium text-bgray-600 hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300">Şirketim</a>
                  </li>
                  <li>
                    <a href="subscription.php" class="text-md inline-block py-1.5 font-medium text-bgray-600 hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300">Abonelik Yönetimi</a>
                  </li>
                  <li>
                    <a href="documents.php" class="text-md inline-block py-1.5 font-medium text-bgray-600 hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300">Dokümanlarım</a>
                  </li>
                  <li>
                    <a href="profile.php" class="text-md inline-block py-1.5 font-medium text-bgray-600 hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300">Bilgilerim</a>
                  </li>
                </ul>
              </li>
              
              <!-- Hizmetler -->
              <li class="item px-[43px] py-[11px]">
                <a href="services.php">
                  <span class="item-ico">
                    <svg
                      width="18"
                      height="21"
                      viewBox="0 0 18 21"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path
                        d="M17.5 12.5C17.5 17.1944 13.6944 21 9 21C4.30558 21 0.5 17.1944 0.5 12.5C0.5 7.80558 4.30558 4 9 4C13.6944 4 17.5 7.80558 17.5 12.5Z"
                        fill="#1A202C"
                        class="path-1"
                      />
                      <path
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M8.99995 1.75C8.02962 1.75 7.09197 1.88462 6.20407 2.13575C5.80549 2.24849 5.39099 2.01676 5.27826 1.61818C5.16553 1.21961 5.39725 0.805108 5.79583 0.692376C6.81525 0.404046 7.89023 0.25 8.99995 0.25C10.1097 0.25 11.1846 0.404046 12.2041 0.692376C12.6026 0.805108 12.8344 1.21961 12.7216 1.61818C12.6089 2.01676 12.1944 2.24849 11.7958 2.13575C10.9079 1.88462 9.97028 1.75 8.99995 1.75Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                      <path
                        d="M11 13C11 14.1046 10.1046 15 9 15C7.89543 15 7 14.1046 7 13C7 11.8954 7.89543 11 9 11C10.1046 11 11 11.8954 11 13Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                      <path
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M9 7.25C9.41421 7.25 9.75 7.58579 9.75 8V12C9.75 12.4142 9.41421 12.75 9 12.75C8.58579 12.75 8.25 12.4142 8.25 12V8C8.25 7.58579 8.58579 7.25 9 7.25Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                    </svg>
                  </span>
                </a>
                <ul class="sub-menu min-w-[200px] rounded-lg border-l border-success-100 bg-white px-5 py-2 shadow-lg">
                  <li>
                    <a href="services.php" class="text-md inline-block py-1.5 font-medium text-bgray-600 hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300">Hizmetler</a>
                  </li>
                </ul>
              </li>
              
              <!-- Vergi Yönetimi -->
              <li class="item px-[43px] py-[11px]">
                <a href="tax-manager.php">
                  <span class="item-ico">
                    <svg
                      width="20"
                      height="20"
                      viewBox="0 0 20 20"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path
                        d="M0 4C0 1.79086 1.79086 0 4 0H16C18.2091 0 20 1.79086 20 4V16C20 18.2091 18.2091 20 16 20H4C1.79086 20 0 18.2091 0 16V4Z"
                        fill="#1A202C"
                        class="path-1"
                      />
                      <path
                        d="M14 9C12.8954 9 12 9.89543 12 11L12 13C12 14.1046 12.8954 15 14 15C15.1046 15 16 14.1046 16 13V11C16 9.89543 15.1046 9 14 9Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                      <path
                        d="M6 5C4.89543 5 4 5.89543 4 7L4 13C4 14.1046 4.89543 15 6 15C7.10457 15 8 14.1046 8 13L8 7C8 5.89543 7.10457 5 6 5Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                    </svg>
                  </span>
                </a>
                <ul class="sub-menu min-w-[200px] rounded-lg border-l border-success-100 bg-white px-5 py-2 shadow-lg">
                  <li>
                    <a href="tax-manager.php" class="text-md inline-block py-1.5 font-medium text-bgray-600 hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300">Vergi Yönetimi</a>
                  </li>
                </ul>
              </li>
              
              <!-- Adreslerim -->
              <li class="item px-[43px] py-[11px]">
                <a href="address.php">
                  <span class="item-ico">
                    <svg
                      width="20"
                      height="18"
                      viewBox="0 0 20 18"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path
                        d="M20 4C20 1.79086 18.2091 0 16 0H4C1.79086 0 0 1.79086 0 4V14C0 16.2091 1.79086 18 4 18H16C18.2091 18 20 16.2091 20 14V4Z"
                        fill="#1A202C"
                        class="path-1"
                      />
                      <path
                        d="M6 9C6 7.34315 4.65685 6 3 6H0V12H3C4.65685 12 6 10.6569 6 9Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                    </svg>
                  </span>
                </a>
                <ul class="sub-menu min-w-[200px] rounded-lg border-l border-success-100 bg-white px-5 py-2 shadow-lg">
                  <li>
                    <a href="address.php" class="text-md inline-block py-1.5 font-medium text-bgray-600 hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300">Adreslerim</a>
                  </li>
                </ul>
              </li>
              
              <!-- Online Muhasebe (Pasif) -->
              <li class="item px-[43px] py-[11px] opacity-50">
                <a href="#" class="pointer-events-none">
                  <span class="item-ico">
                    <svg
                      width="20"
                      height="20"
                      viewBox="0 0 20 20"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path
                        d="M18 11C18 15.9706 13.9706 20 9 20C4.02944 20 0 15.9706 0 11C0 6.02944 4.02944 2 9 2C13.9706 2 18 6.02944 18 11Z"
                        fill="#B0B0B0"
                        class="path-1"
                      />
                      <path
                        d="M19.8025 8.01277C19.0104 4.08419 15.9158 0.989557 11.9872 0.197453C10.9045 -0.0208635 10 0.89543 10 2V8C10 9.10457 10.8954 10 12 10H18C19.1046 10 20.0209 9.09555 19.8025 8.01277Z"
                        fill="#D1D1D1"
                        class="path-2"
                      />
                    </svg>
                  </span>
                </a>
                <ul class="sub-menu min-w-[200px] rounded-lg border-l border-gray-300 bg-white px-5 py-2 shadow-lg opacity-50 pointer-events-none">
                  <li>
                    <a href="#" class="text-md inline-block py-1.5 font-medium text-gray-400 pointer-events-none">Ön Muhasebe</a>
                  </li>
                </ul>
              </li>
              
              <!-- Davet Et Kazan -->
              <li class="item px-[43px] py-[11px]">
                <a href="davet.php">
                  <span class="item-ico">
                    <svg
                      width="18"
                      height="21"
                      viewBox="0 0 18 21"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path
                        d="M0 6.5C0 4.29086 1.79086 2.5 4 2.5H14C16.2091 2.5 18 4.29086 18 6.5V8V17C18 19.2091 16.2091 21 14 21H4C1.79086 21 0 19.2091 0 17V8V6.5Z"
                        fill="#1A202C"
                        class="path-1"
                      />
                      <path
                        d="M14 2.5H4C1.79086 2.5 0 4.29086 0 6.5V8H18V6.5C18 4.29086 16.2091 2.5 14 2.5Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                      <path
                      fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M5 0.25C5.41421 0.25 5.75 0.585786 5.75 1V4C5.75 4.41421 5.41421 4.75 5 4.75C4.58579 4.75 4.25 4.41421 4.25 4V1C4.25 0.585786 4.58579 0.25 5 0.25ZM13 0.25C13.4142 0.25 13.75 0.585786 13.75 1V4C13.75 4.41421 13.4142 4.75 13 4.75C12.5858 4.75 12.25 4.41421 12.25 4V1C12.25 0.585786 12.5858 0.25 13 0.25Z"
                        fill="#1A202C"
                        class="path-2"
                      />
                      <circle cx="9" cy="14" r="1" fill="#3776b2" />
                      <circle
                        cx="13"
                        cy="14"
                        r="1"
                        fill="#3776b2"
                        class="path-2"
                      />
                      <circle
                        cx="5"
                        cy="14"
                        r="1"
                        fill="#3776b2"
                        class="path-2"
                      />
                    </svg>
                  </span>
                </a>
                <ul class="sub-menu min-w-[200px] rounded-lg border-l border-success-100 bg-white px-5 py-2 shadow-lg">
                  <li>
                    <a href="davet.php" class="text-md inline-block py-1.5 font-medium text-bgray-600 hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300">Davet Et Kazan</a>
                  </li>
                </ul>
              </li>
              
              <!-- Destek & Yardım -->
              <li class="item px-[43px] py-[11px]">
                <a href="destek.php">
                  <span class="item-ico">
                    <svg
                      width="20"
                      height="18"
                      viewBox="0 0 20 18"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path
                        d="M5 2V11C5 12.1046 5.89543 13 7 13H18C19.1046 13 20 12.1046 20 11V2C20 0.895431 19.1046 0 18 0H7C5.89543 0 5 0.89543 5 2Z"
                        fill="#1A202C"
                        class="path-1"
                      />
                      <path
                        d="M0 15C0 13.8954 0.895431 13 2 13H2.17157C2.70201 13 3.21071 13.2107 3.58579 13.5858C4.36683 14.3668 5.63317 14.3668 6.41421 13.5858C6.78929 13.2107 7.29799 13 7.82843 13H8C9.10457 13 10 13.8954 10 15V16C10 17.1046 9.10457 18 8 18H2C0.89543 18 0 17.1046 0 16V15Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                      <path
                        d="M7.5 9.5C7.5 10.8807 6.38071 12 5 12C3.61929 12 2.5 10.8807 2.5 9.5C2.5 8.11929 3.61929 7 5 7C6.38071 7 7.5 8.11929 7.5 9.5Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                      <path
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M8.25 4.5C8.25 4.08579 8.58579 3.75 9 3.75L16 3.75C16.4142 3.75 16.75 4.08579 16.75 4.5C16.75 4.91421 16.4142 5.25 16 5.25L9 5.25C8.58579 5.25 8.25 4.91421 8.25 4.5Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                      <path
                        fill-rule="evenodd"
                        clip-rule="evenodd"
                        d="M11.25 8.5C11.25 8.08579 11.5858 7.75 12 7.75L16 7.75C16.4142 7.75 16.75 8.08579 16.75 8.5C16.75 8.91421 16.4142 9.25 16 9.25L12 9.25C11.5858 9.25 11.25 8.91421 11.25 8.5Z"
                        fill="#3776b2"
                        class="path-2"
                      />
                    </svg>
                  </span>
                </a>
                <ul class="sub-menu min-w-[200px] rounded-lg border-l border-success-100 bg-white px-5 py-2 shadow-lg">
                  <li>
                    <a href="destek.php" class="text-md inline-block py-1.5 font-medium text-bgray-600 hover:text-bgray-800 dark:text-bgray-50 hover:dark:text-success-300">Destek & Yardım</a>
                  </li>
                </ul>
              </li>
            </ul>
          </div>
        </div>
      </div>
      <div class="upgrade-wrapper">
        <div class="flex h-10 w-10 items-center justify-center rounded-full border border-white bg-success-300">
          <span>
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
              <path d="M14 12.75C14 11.7835 13.1046 11 12 11C10.8954 11 10 11.7835 10 12.75C10 13.7165 10.8954 14.5 12 14.5C13.1046 14.5 14 15.2835 14 16.25C14 17.2165 13.1046 18 12 18C10.8954 18 10 17.2165 10 16.25" stroke="white" stroke-width="1.5" stroke-linecap="round"/>
              <path d="M12 9.5V11" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M12 18V19.5" stroke="white" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              <path d="M5.63246 11.1026C6.44914 8.65258 8.74197 7 11.3246 7H12.6754C15.258 7 17.5509 8.65258 18.3675 11.1026L19.3675 14.1026C20.6626 17.9878 17.7708 22 13.6754 22H10.3246C6.22921 22 3.33739 17.9878 4.63246 14.1026L5.63246 11.1026Z" stroke="white" stroke-width="1.5" stroke-linejoin="round"/>
              <path d="M14.0859 7L9.91411 7L8.51303 5.39296C7.13959 3.81763 8.74185 1.46298 10.7471 2.10985L11.6748 2.40914C11.8861 2.47728 12.1139 2.47728 12.3252 2.40914L13.2529 2.10985C15.2582 1.46298 16.8604 3.81763 15.487 5.39296L14.0859 7Z" stroke="white" stroke-width="1.5" stroke-linejoin="round"/>
            </svg>
          </span>
        </div>
      </div>
    </div>
  </div>
</aside>
        <div
          class="body-wrapper flex-1 overflow-x-hidden dark:bg-darkblack-500"
        >
          <header class="header-wrapper fixed z-30 hidden w-full md:block">
            <div
              class="relative flex h-[108px] w-full items-center justify-between bg-white px-10 dark:bg-darkblack-600 2xl:px-[76px]"
            >
              <button
                title="Ctrl+b"
                type="button"
                class="drawer-btn absolute left-0 top-auto rotate-180 transform"
              >
                <span>
                  <svg
                    width="16"
                    height="40"
                    viewBox="0 0 16 40"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                  >
                    <path
                      d="M0 10C0 4.47715 4.47715 0 10 0H16V40H10C4.47715 40 0 35.5228 0 30V10Z"
                      fill="#3776b2"
                    />
                    <path
                      d="M10 15L6 20.0049L10 25.0098"
                      stroke="#ffffff"
                      stroke-width="1.2"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                  </svg>
                </span>
              </button>
              <!--              page-title-->
              <div>
                <h3
                  class="text-xl font-bold text-bgray-900 dark:text-bgray-50 lg:text-3xl lg:leading-[36.4px]"
                >
                  Merhaba <?php echo $user['first_name'];?> 
                </h3>
                <p
                  class="text-xs font-medium text-bgray-600 dark:text-bgray-50 lg:text-sm lg:leading-[25.2px]"
                >
                Şu an <?php echo $user['first_name'];?>   <?php echo $user['last_name'];?>   için işlem yapıyorsunuz.
                </p>
              </div>
              <!--              search-bar-->
          
              <!--  quick access-->
              <div class="quick-access-wrapper relative">
                <div class="flex items-center space-x-[43px]">
                  <div class="hidden items-center space-x-5 xl:flex">
                 
                   
                  </div>
                  <div
                    class="hidden h-[48px] w-[1px] bg-bgray-300 dark:bg-darkblack-400 xl:block"
                  ></div>
                  <!--                author-->
                  <div
                    onclick="profileAction()"
                    class="flex cursor-pointer space-x-0 lg:space-x-3"
                  >
                    <div
                      class="" style="
    display: flex;
    justify-content: center;
    align-items: center;
"
                    >
                    <span class="item-ico">
                            <svg
                              width="24"
                              height="24"
                              viewBox="0 0 24 24"
                              fill="none"
                              xmlns="http://www.w3.org/2000/svg"
                            >
                              <ellipse
                                cx="11.7778"
                                cy="17.5555"
                                rx="7.77778"
                                ry="4.44444"
                                fill="#1A202C"
                                class="path-1"
                              />
                              <circle
                                cx="11.7778"
                                cy="6.44444"
                                r="4.44444"
                                fill="#3776b2"
                                class="path-2"
                              />
                            </svg>
                          </span>
                    </div>
                    <div class="hidden 2xl:block">
                      <div class="flex items-center space-x-2.5">
                        <h3
                          class="text-base font-bold leading-[28px] text-bgray-900 dark:text-white"
                        >
                        <?php echo $user['first_name'];?>   <?php echo $user['last_name'];?> 
                        </h3>
                        <span>
                          <svg
                            class="stroke-bgray-900 dark:stroke-white"
                            width="24"
                            height="24"
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                          >
                            <path
                              d="M7 10L12 14L17 10"
                              stroke-width="2"
                              stroke-linecap="round"
                              stroke-linejoin="round"
                            />
                          </svg>
                        </span>
                      </div>
                      <p
                        class="text-sm font-medium leading-[20px] text-bgray-600 dark:text-bgray-50"
                      >
                        Kullanıcı değiştir
                      </p>
                    </div>
                  </div>
                </div>
                <!--                notification ,message, store-->
                <div class="notification-popup-wrapper">
                  <div
                    onclick="notificationAction()"
                    id="noti-outside"
                    class="fixed -left-[43px] top-0 hidden h-full w-full"
                  ></div>
                  <div
                    id="notification-box"
                    style="
                      filter: drop-shadow(12px 12px 40px rgba(0, 0, 0, 0.08));
                    "
                    class="absolute -left-[347px] top-[81px] hidden w-[400px] rounded-lg bg-white dark:bg-darkblack-600"
                  >
                    <div class="relative w-full pb-[75px] pt-[66px]">
                      <div
                        class="absolute left-0 top-0 flex h-[66px] w-full items-center justify-between px-8"
                      >
                        <h3
                          class="text-xl font-bold text-bgray-900 dark:text-white"
                        >
                          Bildirimler
                        </h3>
                        <span>
                          <svg
                            width="24"
                            height="24"
                            viewBox="0 0 24 24"
                            fill="none"
                            xmlns="http://www.w3.org/2000/svg"
                          >
                            <path
                              d="M10.325 4.317C10.751 2.561 13.249 2.561 13.675 4.317C13.7389 4.5808 13.8642 4.82578 14.0407 5.032C14.2172 5.23822 14.4399 5.39985 14.6907 5.50375C14.9414 5.60764 15.2132 5.65085 15.4838 5.62987C15.7544 5.60889 16.0162 5.5243 16.248 5.383C17.791 4.443 19.558 6.209 18.618 7.753C18.4769 7.98466 18.3924 8.24634 18.3715 8.51677C18.3506 8.78721 18.3938 9.05877 18.4975 9.30938C18.6013 9.55999 18.7627 9.78258 18.9687 9.95905C19.1747 10.1355 19.4194 10.2609 19.683 10.325C21.439 10.751 21.439 13.249 19.683 13.675C19.4192 13.7389 19.1742 13.8642 18.968 14.0407C18.7618 14.2172 18.6001 14.4399 18.4963 14.6907C18.3924 14.9414 18.3491 15.2132 18.3701 15.4838C18.3911 15.7544 18.4757 16.0162 18.617 16.248C19.557 17.791 17.791 19.558 16.247 18.618C16.0153 18.4769 15.7537 18.3924 15.4832 18.3715C15.2128 18.3506 14.9412 18.3938 14.6906 18.4975C14.44 18.6013 14.2174 18.7627 14.0409 18.9687C13.8645 19.1747 13.7391 19.4194 13.675 19.683C13.249 21.439 10.751 21.439 10.325 19.683C10.2611 19.4192 10.1358 19.1742 9.95929 18.968C9.7828 18.7618 9.56011 18.6001 9.30935 18.4963C9.05859 18.3924 8.78683 18.3491 8.51621 18.3701C8.24559 18.3911 7.98375 18.4757 7.752 18.617C6.209 19.557 4.442 17.791 5.382 16.247C5.5231 16.0153 5.60755 15.7537 5.62848 15.4832C5.64942 15.2128 5.60624 14.9412 5.50247 14.6906C5.3987 14.44 5.23726 14.2174 5.03127 14.0409C4.82529 13.8645 4.58056 13.7391 4.317 13.675C2.561 13.249 2.561 10.751 4.317 10.325C4.5808 10.2611 4.82578 10.1358 5.032 9.95929C5.23822 9.7828 5.39985 9.56011 5.50375 9.30935C5.60764 9.05859 5.65085 8.78683 5.62987 8.51621C5.60889 8.24559 5.5243 7.98375 5.383 7.752C4.443 6.209 6.209 4.442 7.753 5.382C8.753 5.99 10.049 5.452 10.325 4.317Z"
                              stroke="#A0AEC0"
                              stroke-width="1.5"
                              stroke-linecap="round"
                              stroke-linejoin="round"
                            />
                            <path
                              d="M12 15C13.6569 15 15 13.6569 15 12C15 10.3431 13.6569 9 12 9C10.3431 9 9 10.3431 9 12C9 13.6569 10.3431 15 12 15Z"
                              stroke="#A0AEC0"
                              stroke-width="1.5"
                              stroke-linecap="round"
                              stroke-linejoin="round"
                            />
                          </svg>
                        </span>
                      </div>
                      <ul
                        class="scroll-style-1 h-[335px] w-full overflow-y-scroll"
                      >
                        <li
                          class="border-b border-bgray-200 py-4 pl-6 pr-[50px] hover:bg-bgray-100 dark:border-darkblack-400 dark:hover:bg-darkblack-500"
                        >
                          <a href="#">
                            <div class="noti-item">
                              <p
                                class="mb-1 text-sm font-medium text-bgray-600 dark:text-bgray-50"
                              >
                                <strong class="text-bgray-900 dark:text-white"
                                  >xxxxxxxx'e</strong
                                >
                                Hoşgeldiniz
                                <strong class="text-bgray-900 dark:text-white"
                                  >xxxx Ekibi</strong
                                >
                               
                              </p>
                              <span class="text-xs font-medium text-bgray-500"
                                >23 mins ago</span
                              >
                            </div>
                          </a>
                        </li>
                      </ul>
                      <div
                        class="absolute bottom-0 left-0 flex h-[75px] w-full items-center justify-between px-8"
                      >
                        <div>
                          <a href="#">
                            <div class="flex items-center space-x-2">
                              <span>
                                <svg
                                  width="22"
                                  height="12"
                                  viewBox="0 0 22 12"
                                  fill="none"
                                  xmlns="http://www.w3.org/2000/svg"
                                >
                                  <path
                                    d="M6 6L11 11L21 1M1 6L6 11M11 6L16 1"
                                    stroke="#0CAF60"
                                    stroke-width="1.5"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                  />
                                </svg>
                              </span>
                              <span
                                class="text-sm font-semibold text-success-300"
                              >
                                Hepsini okundu olarak işaretle.
                              </span>
                            </div>
                          </a>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              
             
                <div class="profile-wrapper">
  <div
    onclick="profileAction()"
    class="profile-outside fixed -left-[43px] top-0 hidden h-full w-full"
  ></div>
  <div
    style="filter: drop-shadow(12px 12px 40px rgba(0, 0, 0, 0.08));"
    class="profile-box absolute right-0 top-[81px] hidden w-[300px] overflow-hidden rounded-lg bg-white dark:bg-darkblack-600"
  >
    <div class="relative w-full px-3 py-2">
      <div>
        <ul>
          <?php if ($hasCompany): ?>
            <?php foreach ($userCompanies as $company): ?>
              <li class="w-full">
                <a href="index.php?company_id=<?php echo $company['id']; ?>">
                  <div class="flex items-center space-x-[18px] rounded-lg p-[14px] text-bgray-600 hover:bg-bgray-100 hover:text-bgray-900 hover:dark:bg-darkblack-500 <?php echo $company['id'] == $selectedCompanyId ? 'bg-bgray-100 dark:bg-darkblack-500' : ''; ?>">
                    <div class="w-[20px]">
                      <img
                        class="object-cover"
                        src="./assets/US.svg"
                        alt="avater"
                        style="width: 138%;max-width: 150%;"
                      />
                    </div>
                    <div class="flex-1">
                      <span class="text-sm font-semibold text-bgray-900 dark:text-white">
                        <?php 
                        echo !empty($company['company_name']) ? 
                            htmlspecialchars($company['company_name']) : 
                            htmlspecialchars($company['first_name'] . ' ' . $company['last_name'] . ' Şirketi'); 
                        ?>
                      </span>
                    </div>
                  </div>
                </a>
              </li>
            <?php endforeach; ?>
          <?php else: ?>
            <li class="w-full">
              <div class="flex items-center space-x-[18px] rounded-lg p-[14px] text-bgray-600">
                <div class="w-[20px]">
                  <img
                    class="object-cover"
                    src="./assets/US.svg"
                    alt="avater"
                    style="width: 138%;max-width: 150%;"
                  />
                </div>
                <div class="flex-1">
                  <span class="text-sm font-semibold text-bgray-900 dark:text-white">
                    <?php echo $user['first_name'];?> <?php echo $user['last_name'];?>
                  </span>
                </div>
              </div>
            </li>
          <?php endif; ?>
          
          <li class="w-full">
            <a href="ulke-secimi.php">
              <div class="flex items-center space-x-[18px] rounded-lg p-[14px] text-success-300">
                <div class="w-[20px]">
                  <span>
                    <svg
                      width="24"
                      height="24"
                      viewBox="0 0 24 24"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path
                        d="M12 6v6m0 0v6m0-6h6m-6 0H6"
                        stroke="#3776b2"
                        stroke-width="1.5"
                        stroke-linecap="round"
                      />
                    </svg>
                  </span>
                </div>
                <div class="flex-1">
                  <span class="text-sm font-semibold">Yeni Şirket Kur</span>
                </div>
              </div>
            </a>
          </li>
          
          <li class="w-full">
            <a href="logout.php">
              <div
                class="flex items-center space-x-[18px] rounded-lg p-[14px] text-success-300"
              >
                <div class="w-[20px]">
                  <span>
                    <svg
                      width="24"
                      height="24"
                      viewBox="0 0 24 24"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path
                        d="M15 10L13.7071 11.2929C13.3166 11.6834 13.3166 12.3166 13.7071 12.7071L15 14M14 12L22 12M6 20C3.79086 20 2 18.2091 2 16V8C2 5.79086 3.79086 4 6 4M6 20C8.20914 20 10 18.2091 10 16V8C10 5.79086 8.20914 4 6 4M6 20H14C16.2091 20 18 18.2091 18 16M6 4H14C16.2091 4 18 5.79086 18 8"
                        stroke="#3776b2"
                        stroke-width="1.5"
                        stroke-linecap="round"
                      />
                    </svg>
                  </span>
                </div>
                <div class="flex-1">
                  <span class="text-sm font-semibold">Çıkış Yap</span>
                </div>
              </div>
            </a>
          </li>
        </ul>
      </div>
      <div class="my-[14px] h-[1px] w-full bg-bgray-300"></div>
      <div>
        <ul>
          <li class="w-full">
            <a href="profile.php">
              <div
                class="rounded-lg p-[14px] text-bgray-600 hover:bg-bgray-100 hover:text-bgray-900 dark:text-bgray-50 dark:hover:bg-darkblack-500"
              >
                <span class="text-sm font-semibold">Ayarlar</span>
              </div>
            </a>
          </li>
        </ul>
      </div>
    </div>
  </div>
</div>
              </div>
            </div>
          </header>
<!-- Mobil header kısmı - düzeltilmiş versiyon -->
<header class="mobile-wrapper fixed z-20 block w-full md:hidden">
  <div class="flex h-[80px] w-full items-center justify-between bg-white dark:bg-darkblack-600">
    <div class="flex h-full w-full items-center space-x-5">
      <button type="button" class="drawer-btn rotate-180 transform">
        <span>
          <svg
            width="16"
            height="40"
            viewBox="0 0 16 40"
            fill="none"
            xmlns="http://www.w3.org/2000/svg"
          >
            <path
              d="M0 10C0 4.47715 4.47715 0 10 0H16V40H10C4.47715 40 0 35.5228 0 30V10Z"
              fill="#F7F7F7"
            />
            <path
              d="M10 15L6 20.0049L10 25.0098"
              stroke="#A0AEC0"
              stroke-width="1.2"
              stroke-linecap="round"
              stroke-linejoin="round"
            />
          </svg>
        </span>
      </button>
      <div>
        <a href="/">
            <?php include 'logo.php'; ?>
          <img
            src="turanecom-08.png"
            class="hidden dark:block"
            alt="logo"
          />
        </a>
      </div>
    </div>
    <div class="mr-2">
      <div
        onclick="profileAction()"
        class="flex cursor-pointer space-x-0 lg:space-x-3"
      >
        <div class="flex-shrink-0">
          <div class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-100 text-blue-600">
            <span class="font-bold"><?php echo substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1); ?></span>
          </div>
        </div>
        <div class="hidden 2xl:block">
          <div class="flex items-center space-x-2.5">
            <h3
              class="text-base font-bold leading-[28px] text-bgray-900"
            >
              <?php echo $user['first_name'] . ' ' . $user['last_name']; ?>
            </h3>
            <span>
              <svg
                width="24"
                height="24"
                viewBox="0 0 24 24"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
              >
                <path
                  d="M7 10L12 14L17 10"
                  stroke="#28303F"
                  stroke-width="2"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                />
              </svg>
            </span>
          </div>
          <p
            class="text-sm font-medium leading-[20px] text-bgray-600"
          >
            <?php echo isset($_SESSION['selected_company']['company_name']) ? $_SESSION['selected_company']['company_name'] : ''; ?>
          </p>
        </div>
      </div>

      <div class="profile-wrapper">
        <div
          onclick="profileAction()"
          class="profile-outside fixed -left-[43px] top-0 hidden h-full w-full"
        ></div>
        <div
          style="
            filter: drop-shadow(12px 12px 40px rgba(0, 0, 0, 0.08));
          "
          class="profile-box absolute right-0 top-[81px] hidden w-[300px] overflow-hidden rounded-lg bg-white"
        >
        <div class="relative w-full px-3 py-2">
          <div>
            <ul>
              <?php if ($hasCompany): ?>
                <?php foreach ($userCompanies as $company): ?>
                  <li class="w-full">
                    <a href="index.php?company_id=<?php echo $company['id']; ?>">
                      <div class="flex items-center space-x-[18px] rounded-lg p-[14px] text-bgray-600 hover:bg-bgray-100 hover:text-bgray-900 hover:dark:bg-darkblack-500 <?php echo $company['id'] == $selectedCompanyId ? 'bg-bgray-100 dark:bg-darkblack-500' : ''; ?>">
                        <div class="w-[20px]">
                          <img
                            class="object-cover"
                            src="./assets/US.svg"
                            alt="avater"
                            style="width: 138%;max-width: 150%;"
                          />
                        </div>
                        <div class="flex-1">
                          <span class="text-sm font-semibold text-bgray-900 dark:text-white">
                            <?php 
                            echo !empty($company['company_name']) ? 
                                htmlspecialchars($company['company_name']) : 
                                htmlspecialchars($company['first_name'] . ' ' . $company['last_name'] . ' Şirketi'); 
                            ?>
                          </span>
                        </div>
                      </div>
                    </a>
                  </li>
                <?php endforeach; ?>
              <?php else: ?>
                <li class="w-full">
                  <div class="flex items-center space-x-[18px] rounded-lg p-[14px] text-bgray-600">
                    <div class="w-[20px]">
                      <img
                        class="object-cover"
                        src="./assets/US.svg"
                        alt="avater"
                        style="width: 138%;max-width: 150%;"
                      />
                    </div>
                    <div class="flex-1">
                      <span class="text-sm font-semibold text-bgray-900 dark:text-white">
                        <?php echo $user['first_name'];?> <?php echo $user['last_name'];?>
                      </span>
                    </div>
                  </div>
                </li>
              <?php endif; ?>
              
              <li class="w-full">
                <a href="ulke-secimi.php">
                  <div class="flex items-center space-x-[18px] rounded-lg p-[14px] text-success-300">
                    <div class="w-[20px]">
                      <span>
                        <svg
                          width="24"
                          height="24"
                          viewBox="0 0 24 24"
                          fill="none"
                          xmlns="http://www.w3.org/2000/svg"
                        >
                          <path
                            d="M12 6v6m0 0v6m0-6h6m-6 0H6"
                            stroke="#3776b2"
                            stroke-width="1.5"
                            stroke-linecap="round"
                          />
                        </svg>
                      </span>
                    </div>
                    <div class="flex-1">
                      <span class="text-sm font-semibold">Yeni Şirket Kur</span>
                    </div>
                  </div>
                </a>
              </li>
              
              <li class="w-full">
                <a href="logout.php">
                  <div
                    class="flex items-center space-x-[18px] rounded-lg p-[14px] text-success-300"
                  >
                    <div class="w-[20px]">
                      <span>
                        <svg
                          width="24"
                          height="24"
                          viewBox="0 0 24 24"
                          fill="none"
                          xmlns="http://www.w3.org/2000/svg"
                        >
                          <path
                            d="M15 10L13.7071 11.2929C13.3166 11.6834 13.3166 12.3166 13.7071 12.7071L15 14M14 12L22 12M6 20C3.79086 20 2 18.2091 2 16V8C2 5.79086 3.79086 4 6 4M6 20C8.20914 20 10 18.2091 10 16V8C10 5.79086 8.20914 4 6 4M6 20H14C16.2091 20 18 18.2091 18 16M6 4H14C16.2091 4 18 5.79086 18 8"
                            stroke="#3776b2"
                            stroke-width="1.5"
                            stroke-linecap="round"
                          />
                        </svg>
                      </span>
                    </div>
                    <div class="flex-1">
                      <span class="text-sm font-semibold">Çıkış Yap</span>
                    </div>
                  </div>
                </a>
              </li>
            </ul>
          </div>
          <div class="my-[14px] h-[1px] w-full bg-bgray-300"></div>
          <div>
            <ul>
              <li class="w-full">
                <a href="profile.php">
                  <div
                    class="rounded-lg p-[14px] text-bgray-600 hover:bg-bgray-100 hover:text-bgray-900 dark:text-bgray-50 dark:hover:bg-darkblack-500"
                  >
                    <span class="text-sm font-semibold">Ayarlar</span>
                  </div>
                </a>
              </li>
             
            </ul>
          </div>
        </div>
        </div>
      </div>
    </div>
  </div>
</header>