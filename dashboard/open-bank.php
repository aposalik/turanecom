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

?>
<?php
include "header.php";
?>
          <main
            class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12"
          >
            <!-- write your code here-->
            <div class="2xl:flex 2xl:space-x-[48px]">

            <!-- ŞİRKETİ VARSA -->
 <!-- ŞİRKETİ VARSA -->
<section class="mb-6 2xl:mb-0 2xl:flex-1">

<!-- Açık Bankacılık Duyuru Bölümü -->
<div class="open-banking-container">
    <!-- Üst Banner -->
    <div class="banner-section">
        <div class="banner-content">
            <h1 class="banner-title">Açık Bankacılık</h1>
            <h2 class="banner-subtitle">Yakında Mükellef'te !</h2>
            
            <p class="banner-text">
                Mükellef olarak, siz değerli kullanıcılarımıza en iyi hizmeti
                sunmak için sürekli çalışıyoruz. Bu kapsamda, finansal
                dünyada devrim yaratan bir yeniliği daha sizlerle
                buluşturmanın heyecanını yaşıyoruz: <strong>Açık Bankacılık!</strong>
            </p>
            
            <button class="notify-button">Beni Haberdar Et!</button>
        </div>
        <div class="banner-image">
            <img src="banking-illustration.png" alt="Açık Bankacılık İllüstrasyonu">
        </div>
    </div>
    
    <!-- Açık Bankacılık Nedir Bölümü -->
    <div class="info-section">
        <h2 class="section-title">Açık Bankacılık Nedir?</h2>
        <p class="section-text">
            Açık Bankacılık, finansal verilerin güvenli ve şeffaf bir şekilde paylaşılmasını sağlayan yenilikçi bir sistemdir. 
            Bu sistem sayesinde, farklı bankalardaki hesaplarınıza ve finansal verilerinize tek bir platform üzerinden 
            kolayca erişebilir, bütçenizi daha verimli yönetebilirsiniz.
        </p>
    </div>
    
    <!-- Haberdar Olun Bölümü -->
    <div class="info-section">
        <h2 class="section-title">Haberdar Olun!</h2>
        <p class="section-text">
            Açık Bankacılık hizmetimiz çok yakında kullanıma sunulacak. Bu devrim niteliğindeki yenilikten ilk siz 
            haberdar olmak ve özel avantajlardan yararlanmak için hemen kayıt olun! <strong>"Beni Haberdar Et"</strong> 
            butonuna tıklayarak, Açık Bankacılık ile ilgili en güncel bilgileri ve lansman tarihini 
            öğrenebilirsiniz. Sizi bilgilendirmek için sabırsızlanıyoruz!
        </p>
    </div>
</div>

<style>
    /* Ana Container Stilleri */
    .open-banking-container {
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
        color: #333;
    }
    
    /* Banner Bölümü Stilleri */
    .banner-section {
        display: flex;
        align-items: center;
        background-color: #e6f2f2;
        border-radius: 12px;
        padding: 40px;
        margin-bottom: 50px;
        overflow: hidden;
    }
    
    .banner-content {
        flex: 1;
        padding-right: 30px;
    }
    
    .banner-title {
        font-size: 36px;
        font-weight: bold;
        margin: 0;
        color: #1a1a1a;
    }
    
    .banner-subtitle {
        font-size: 32px;
        font-weight: 600;
        margin: 10px 0 20px;
        color: #4CAF50;
    }
    
    .banner-text {
        font-size: 16px;
        line-height: 1.6;
        margin-bottom: 30px;
    }
    
    .notify-button {
        background-color: #4CAF50;
        color: white;
        border: none;
        padding: 12px 24px;
        font-size: 16px;
        font-weight: 600;
        border-radius: 6px;
        cursor: pointer;
        transition: background-color 0.3s;
    }
    
    .notify-button:hover {
        background-color: #3d9040;
    }
    
    .banner-image {
        flex: 1;
        text-align: right;
    }
    
    .banner-image img {
        max-width: 100%;
        height: auto;
    }
    
    /* Bilgi Bölümleri Stilleri */
    .info-section {
        margin-bottom: 50px;
    }
    
    .section-title {
        font-size: 28px;
        font-weight: bold;
        margin-bottom: 20px;
        color: #1a1a1a;
    }
    
    .section-text {
        font-size: 16px;
        line-height: 1.7;
        color: #555;
    }
    
    /* Mobil Uyumluluk */
    @media (max-width: 768px) {
        .banner-section {
            flex-direction: column;
            padding: 30px;
        }
        
        .banner-content {
            padding-right: 0;
            margin-bottom: 30px;
        }
        
        .banner-title {
            font-size: 28px;
        }
        
        .banner-subtitle {
            font-size: 24px;
        }
        
        .section-title {
            font-size: 24px;
        }
    }
</style>
    <!-- Şirket Bilgileri Kartı -->
   
</section>

           


            </div>
            <!-- write your code here-->
          </main>
        </div>
      </div>
    </div>

    <!-- layout end -->
    <!--scripts -->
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
      $(".card-slider").slick({
        dots: true,
        infinite: true,
        autoplay: true,
        speed: 500,
        fade: true,
        cssEase: "linear",
        arrows: false,
      });
      function totalEarn() {
        const ctx_bids = document.getElementById("totalEarn").getContext("2d");
        const bitsMonth = [
          "Jan",
          "Feb",
          "Mar",
          "Afril",
          "May",
          "Jan",
          "Feb",
          "Mar",
          "Afril",
          "May",
          "Feb",
          "Mar",
          "Afril",
          "May",
        ];
        const bitsData = [
          0, 10, 0, 65, 0, 25, 0, 35, 20, 100, 40, 75, 50, 85, 60,
        ];
        const totalEarn = new Chart(ctx_bids, {
          type: "line",
          data: {
            labels: bitsMonth,
            datasets: [
              {
                label: "Visitor",
                data: bitsData,
                backgroundColor: () => {
                  const chart = document
                    .getElementById("totalEarn")
                    .getContext("2d");
                  const gradient = chart.createLinearGradient(0, 0, 0, 450);
                  gradient.addColorStop(0, "rgba(34, 197, 94,0.41)");
                  gradient.addColorStop(0.2, "rgba(255, 255, 255, 0)");

                  return gradient;
                },
                borderColor: "#3776b2",
                pointRadius: 0,
                pointBackgroundColor: "#fff",
                pointBorderColor: "#3776b2",
                borderWidth: 1,
                fill: true,
                fillColor: "#fff",
                tension: 0.4,
              },
            ],
          },
          options: {
            layout: {
              padding: {
                bottom: -20,
              },
            },
            maintainAspectRatio: false,
            responsive: true,
            scales: {
              x: {
                grid: {
                  display: false,
                  drawBorder: false,
                },
                ticks: {
                  display: false,
                },
              },
              y: {
                grid: {
                  display: false,
                  drawBorder: false,
                },
                ticks: {
                  display: false,
                },
              },
            },

            plugins: {
              legend: {
                position: "top",
                display: false,
              },
              title: {
                display: false,
                text: "Visitor: 2k",
              },
              tooltip: {
                enabled: false,
              },
            },
          },
        });
      }
      totalEarn();
      function totalSpendingChart() {
        let ctx_bids = document
          .getElementById("totalSpending")
          .getContext("2d");
        let bitsMonth = [
          "Jan",
          "Feb",
          "Mar",
          "Afril",
          "May",
          "Jan",
          "Feb",
          "Mar",
          "Afril",
          "May",
          "Feb",
          "Mar",
          "Afril",
          "May",
        ];
        let bitsData = [
          0, 10, 0, 65, 0, 25, 0, 35, 20, 100, 40, 75, 50, 85, 60,
        ];
        let totalEarn = new Chart(ctx_bids, {
          type: "line",
          data: {
            labels: bitsMonth,
            datasets: [
              {
                label: "Visitor",
                data: bitsData,
                backgroundColor: () => {
                  const chart = document
                    .getElementById("totalEarn")
                    .getContext("2d");
                  const gradient = chart.createLinearGradient(0, 0, 0, 450);
                  gradient.addColorStop(0, "rgba(34, 197, 94,0.41)");
                  gradient.addColorStop(0.2, "rgba(255, 255, 255, 0)");

                  return gradient;
                },
                borderColor: "#3776b2",
                pointRadius: 0,
                pointBackgroundColor: "#fff",
                pointBorderColor: "#3776b2",
                borderWidth: 1,
                fill: true,
                fillColor: "#fff",
                tension: 0.4,
              },
            ],
          },
          options: {
            layout: {
              padding: {
                bottom: -20,
              },
            },
            maintainAspectRatio: false,
            responsive: true,
            scales: {
              x: {
                grid: {
                  display: false,
                  drawBorder: false,
                },
                ticks: {
                  display: false,
                },
              },
              y: {
                grid: {
                  display: false,
                  drawBorder: false,
                },
                ticks: {
                  display: false,
                },
              },
            },

            plugins: {
              legend: {
                position: "top",
                display: false,
              },
              title: {
                display: false,
                text: "Visitor: 2k",
              },
              tooltip: {
                enabled: false,
              },
            },
          },
        });
      }
      totalSpendingChart();
      function totalGoal() {
        let ctx_bids = document.getElementById("totalGoal").getContext("2d");
        let bitsMonth = [
          "Jan",
          "Feb",
          "Mar",
          "Afril",
          "May",
          "Jan",
          "Feb",
          "Mar",
          "Afril",
          "May",
          "Feb",
          "Mar",
          "Afril",
          "May",
        ];
        let bitsData = [
          0, 10, 0, 65, 0, 25, 0, 35, 20, 100, 40, 75, 50, 85, 60,
        ];
        let totalEarn = new Chart(ctx_bids, {
          type: "line",
          data: {
            labels: bitsMonth,
            datasets: [
              {
                label: "Visitor",
                data: bitsData,
                backgroundColor: () => {
                  const chart = document
                    .getElementById("totalGoal")
                    .getContext("2d");
                  const gradient = chart.createLinearGradient(0, 0, 0, 450);
                  gradient.addColorStop(0, "rgba(34, 197, 94,0.41)");
                  gradient.addColorStop(0.2, "rgba(255, 255, 255, 0)");
                  console.log({ gradient });
                  return gradient;
                },
                borderColor: "#3776b2",
                pointRadius: 0,
                pointBackgroundColor: "#fff",
                pointBorderColor: "#3776b2",
                borderWidth: 1,
                fill: true,
                fillColor: "#fff",
                tension: 0.4,
              },
            ],
          },
          options: {
            layout: {
              padding: {
                bottom: -20,
              },
            },
            maintainAspectRatio: false,
            responsive: true,
            scales: {
              x: {
                grid: {
                  display: false,
                  drawBorder: false,
                },
                ticks: {
                  display: false,
                },
              },
              y: {
                grid: {
                  display: false,
                  drawBorder: false,
                },
                ticks: {
                  display: false,
                },
              },
            },

            plugins: {
              legend: {
                position: "top",
                display: false,
              },
              title: {
                display: false,
                text: "Visitor: 2k",
              },
              tooltip: {
                enabled: false,
              },
            },
          },
        });
      }
      totalGoal();

      let revenueFlowElement = document
        .getElementById("revenueFlow")
        .getContext("2d");
      let month = [
        "Jan",
        "Feb",
        "Mar",
        "April",
        "May",
        "Jun",
        "July",
        "Aug",
        "Sep",
        "Oct",
        "Nov",
        "Dec",
      ];
      let dataSetsLight = [
        {
          label: "My First Dataset",
          data: [1, 5, 2, 2, 6, 7, 8, 7, 3, 4, 1, 3],
          backgroundColor: [
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(250, 204, 21, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
          ],
          borderWidth: 0,
          borderRadius: 5,
        },
        {
          label: "My First Dataset 2",
          data: [5, 2, 4, 2, 5, 8, 3, 7, 3, 4, 1, 3],
          backgroundColor: [
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(255, 120, 75, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
          ],
          borderWidth: 0,
          borderRadius: 5,
        },
        {
          label: "My First Dataset 3",
          data: [2, 5, 3, 2, 5, 6, 9, 7, 3, 4, 1, 3],
          backgroundColor: [
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(74, 222, 128, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
            "rgba(237, 242, 247, 1)",
          ],
          borderWidth: 0,
          borderRadius: 5,
        },
      ];
      let dataSetsDark = [
        {
          label: "My First Dataset",
          data: [1, 5, 2, 2, 6, 7, 8, 7, 3, 4, 1, 3],
          backgroundColor: [
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(250, 204, 21, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
          ],
          borderWidth: 0,
          borderRadius: 5,
        },
        {
          label: "My First Dataset 2",
          data: [5, 2, 4, 2, 5, 8, 3, 7, 3, 4, 1, 3],
          backgroundColor: [
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(255, 120, 75, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
          ],
          borderWidth: 0,
          borderRadius: 5,
        },
        {
          label: "My First Dataset 3",
          data: [2, 5, 3, 2, 5, 6, 9, 7, 3, 4, 1, 3],
          backgroundColor: [
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(74, 222, 128, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
            "rgba(42, 49, 60, 1)",
          ],
          borderWidth: 0,
          borderRadius: 5,
        },
      ];
      let revenueFlow = new Chart(revenueFlowElement, {
        type: "bar",
        data: {
          labels: month,
          datasets: dataSetsLight,
        },
        options: {
          maintainAspectRatio: false,
          scales: {
            y: {
              beginAtZero: true,
              grid: {
                color: "rgb(243 ,246, 255 ,1)",
              },
              gridLines: {
                zeroLineColor: "transparent",
              },
              ticks: {
                callback(value) {
                  return `${value}% `;
                },
              },
            },
            x: {
              grid: {
                color: "rgb(243 ,246, 255 ,1)",
              },
              gridLines: {
                zeroLineColor: "transparent",
              },
            },
          },
          plugins: {
            legend: {
              display: false,
            },
          },
          x: {
            stacked: true,
          },
          y: {
            stacked: true,
          },
        },
      });
      //pie chart
      let pieChart = document.getElementById("pie_chart").getContext("2d");

      const data = {
        labels: [10, 20, 30],
        datasets: [
          {
            label: "My First Dataset",
            data: [15, 20, 35, 40],
            backgroundColor: ["#1A202C", "#61C660", "#F8CC4B", "#EDF2F7"],
            borderColor: ["#ffffff", "#ffffff", "#ffffff", "#1A202C"],
            hoverOffset: 18,
            borderWidth: 0,
          },
        ],
      };
      const customDatalabels = {
        id: "customDatalabels",
        afterDatasetsDraw(chart, args, pluginOptions) {
          const {
            ctx,
            data,
            chartArea: { top, bottom, left, right, width, height },
          } = chart;
          ctx.save();
          data.datasets[0].data.forEach((datapoint, index) => {
            const { x, y } = chart
              .getDatasetMeta(0)
              .data[index].tooltipPosition();
            ctx.font = "bold 12px sans-serif";
            ctx.fillStyle = data.datasets[0].borderColor[index];
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillText(`${datapoint}%`, x, y);
          });
        },
      };
      const config = {
        type: "doughnut",
        data,
        options: {
          maintainAspectRatio: false,
          layout: {
            padding: {
              left: 10,
              right: 10,
              top: 10,
              bottom: 10,
            },
          },
          plugins: {
            legend: {
              display: false,
            },
          },
        },
        plugins: [customDatalabels],
      };

      let pieChartConfiig = new Chart(pieChart, config);

     // Sayfa yüklenmeden önce localStorage'da temayı "light" olarak ayarlama
if (localStorage.theme === "dark") {
  localStorage.theme = "light";
  // Dark sınıfını HTML'den kaldır
  document.documentElement.classList.remove("dark");
}

let themeToggleSwitch = document.getElementById("theme-toggle");

// Onclick event
if (themeToggleSwitch) {
  themeToggleSwitch.addEventListener("click", function () {
    // Tema değişimi için normal işleyişi koruyoruz
    if (
      document.documentElement.classList.contains("dark") ||
      localStorage.theme === "dark"
    ) {
      revenueFlow.data.datasets = dataSetsDark;
      revenueFlow.options.scales.y.ticks.color = "white";
      revenueFlow.options.scales.x.ticks.color = "white";
      revenueFlow.options.scales.x.grid.color = "#222429";
      revenueFlow.options.scales.y.grid.color = "#222429";
    } else {
      revenueFlow.data.datasets = dataSetsLight;
      revenueFlow.options.scales.y.ticks.color = "black";
      revenueFlow.options.scales.x.ticks.color = "black";
      revenueFlow.options.scales.x.grid.color = "rgb(243 ,246, 255 ,1)";
      revenueFlow.options.scales.y.grid.color = "rgb(243 ,246, 255 ,1)";
    }
    revenueFlow.update();
  });
}

// Initial load - Burayı değiştiriyoruz, her zaman light tema ile başlasın
revenueFlow.data.datasets = dataSetsLight;
revenueFlow.options.scales.y.ticks.color = "black";
revenueFlow.options.scales.x.ticks.color = "black";
revenueFlow.options.scales.x.grid.color = "rgb(243 ,246, 255 ,1)";
revenueFlow.options.scales.y.grid.color = "rgb(243 ,246, 255 ,1)";
revenueFlow.update();

// Dark sınıfını HTML'den kaldır
document.documentElement.classList.remove("dark");
    </script>
  </body>
</html>
