<?php
// Veritabanı bağlantısı ve oturum kontrolü
require_once '../includes/db_connect.php';
session_start();

// Kullanıcı giriş kontrolü
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] != 'admin') {
    header("Location: login.php");
    exit();
}

// Sayfa tablolarını kontrol et ve gerekirse oluştur
$tableCheckQuery = "SHOW TABLES LIKE 'pages'";
$tableExists = $conn->query($tableCheckQuery)->num_rows > 0;

if (!$tableExists) {
    // Sayfa tablosunu oluştur
    $createTableQuery = "CREATE TABLE pages (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        page_slug VARCHAR(255) NOT NULL UNIQUE,
        page_title VARCHAR(255) NOT NULL,
        meta_description TEXT,
        content LONGTEXT,
        layout_settings JSON,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    $conn->query($createTableQuery);
    
    // Sayfa bölümleri tablosunu oluştur
    $createSectionsTable = "CREATE TABLE page_sections (
        id INT(11) AUTO_INCREMENT PRIMARY KEY,
        page_id INT(11) NOT NULL,
        section_type VARCHAR(50) NOT NULL,
        section_title VARCHAR(255),
        section_content LONGTEXT,
        section_settings JSON,
        order_index INT(11) DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (page_id) REFERENCES pages(id) ON DELETE CASCADE
    )";
    $conn->query($createSectionsTable);
}

// Düzenleme için sayfa ID'si alınıyor
$isEditing = false;
$pageData = [
    'id' => null,
    'page_slug' => '',
    'page_title' => '',
    'meta_description' => '',
    'content' => '',
    'layout_settings' => json_encode([
        'hero_section' => true,
        'text_section' => true,
        'content_blocks_section' => false,
        'image_section' => false,
        'video_section' => false,
        'gallery_section' => false,
        'contact_section' => false,
        'stats_section' => false
    ]),
    'is_active' => 1
];

// Sayfa bölümleri için varsayılan içerikler
$sections = [
    'hero' => [
        'title' => 'Ana Başlık',
        'description' => 'Sayfa açıklaması buraya gelecek.',
        'image' => '',
        'button_text' => 'Daha Fazla',
        'button_url' => '#',
        'enabled' => true
    ],
    'text' => [
        'title' => 'Metin Bölümü',
        'content' => '<p>Buraya içerik metnini ekleyebilirsiniz.</p>',
        'enabled' => true
    ],
    'content_blocks' => [
        'title' => 'İçerik Blokları',
        'blocks' => [
            [
                'layout' => 'image-right',
                'title' => 'İçerik Başlığı 1',
                'content' => '<p>İçerik metni buraya gelecek.</p>',
                'image' => '',
                'button_text' => 'Daha Fazla',
                'button_url' => '#'
            ]
        ],
        'enabled' => false
    ],
    'image' => [
        'title' => 'Görsel Bölümü',
        'description' => 'Görsel açıklaması',
        'image' => '',
        'enabled' => false
    ],
    'video' => [
        'title' => 'Video Bölümü',
        'description' => 'Video açıklaması',
        'video_url' => '',
        'enabled' => false
    ],
    'gallery' => [
        'title' => 'Galeri Bölümü',
        'description' => 'Galeri açıklaması',
        'images' => [],
        'enabled' => false
    ],
    'contact' => [
        'title' => 'İletişim Bölümü',
        'description' => 'İletişim formu açıklaması',
        'contact_email' => '',
        'enabled' => false
    ],
    'stats' => [
        'title' => 'İstatistikler',
        'stats' => [
            ['value' => '100+', 'title' => 'Ürün'],
            ['value' => '50+', 'title' => 'Ülke'],
            ['value' => '500+', 'title' => 'Müşteri']
        ],
        'enabled' => false
    ]
];

if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $pageId = (int)$_GET['id'];
    $isEditing = true;
    
    // Sayfa bilgilerini getir
    $pageQuery = "SELECT * FROM pages WHERE id = ?";
    $pageStmt = $conn->prepare($pageQuery);
    $pageStmt->bind_param("i", $pageId);
    $pageStmt->execute();
    $pageResult = $pageStmt->get_result();
    
    if ($pageResult->num_rows > 0) {
        $pageData = $pageResult->fetch_assoc();
        
        // JSON verileri çözümleniyor
        if ($pageData['layout_settings']) {
            $pageData['layout_settings'] = json_decode($pageData['layout_settings'], true);
        } else {
            $pageData['layout_settings'] = [
                'hero_section' => true,
                'text_section' => true,
                'content_blocks_section' => false,
                'image_section' => false,
                'video_section' => false,
                'gallery_section' => false,
                'contact_section' => false,
                'stats_section' => false
            ];
        }
        
        // Sayfa bölümlerini getir
        $sectionsQuery = "SELECT * FROM page_sections WHERE page_id = ? ORDER BY order_index ASC";
        $sectionsStmt = $conn->prepare($sectionsQuery);
        $sectionsStmt->bind_param("i", $pageId);
        $sectionsStmt->execute();
        $sectionsResult = $sectionsStmt->get_result();
        
        if ($sectionsResult->num_rows > 0) {
            while ($section = $sectionsResult->fetch_assoc()) {
                $sectionType = str_replace('_section', '', $section['section_type']);
                
                // Bölüm verilerini güncelle
                if (isset($sections[$sectionType])) {
                    $sections[$sectionType]['title'] = $section['section_title'];
                    $sections[$sectionType]['content'] = $section['section_content'];
                    $sections[$sectionType]['enabled'] = $section['is_active'] == 1;
                    
                    // Bölüm ayarlarını güncelle
                    if ($section['section_settings']) {
                        $sectionSettings = json_decode($section['section_settings'], true);
                        if (is_array($sectionSettings)) {
                            foreach ($sectionSettings as $key => $value) {
                                $sections[$sectionType][$key] = $value;
                            }
                        }
                    }
                }
            }
        }
    } else {
        // Sayfa bulunamadı, yeni sayfa moduna geç
        $isEditing = false;
    }
}

$success = '';
$error = '';

// Form gönderildiğinde
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_page'])) {
    // Form verilerini alma
    $pageTitle = trim($_POST['page_title'] ?? '');
    $pageSlug = trim($_POST['page_slug'] ?? '');
    $metaDescription = trim($_POST['meta_description'] ?? '');
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    
    // Slug oluşturma (eğer boşsa veya otomatik isteniyorsa)
    if (empty($pageSlug)) {
        $pageSlug = createSlug($pageTitle);
    } else {
        $pageSlug = createSlug($pageSlug);
    }
    
    // Layout ayarlarını alma
    $layoutSettings = [
        'hero_section' => isset($_POST['sections']['hero']['enabled']),
        'text_section' => isset($_POST['sections']['text']['enabled']),
        'content_blocks_section' => isset($_POST['sections']['content_blocks']['enabled']),
        'image_section' => isset($_POST['sections']['image']['enabled']),
        'video_section' => isset($_POST['sections']['video']['enabled']),
        'gallery_section' => isset($_POST['sections']['gallery']['enabled']),
        'contact_section' => isset($_POST['sections']['contact']['enabled']),
        'stats_section' => isset($_POST['sections']['stats']['enabled'])
    ];
    
    // Bölüm verilerini alma
    $sectionsData = $_POST['sections'] ?? [];
    
    // Temel doğrulama
    if (empty($pageTitle)) {
        $error = "Sayfa başlığı gereklidir.";
    } else {
        // Slug benzersizliğini kontrol et
        $slugCheckQuery = "SELECT id FROM pages WHERE page_slug = ? AND id != ?";
        $slugCheckStmt = $conn->prepare($slugCheckQuery);
        $pageId = $isEditing ? (int)$_POST['page_id'] : 0;
        $slugCheckStmt->bind_param("si", $pageSlug, $pageId);
        $slugCheckStmt->execute();
        $slugExists = $slugCheckStmt->get_result()->num_rows > 0;
        
        if ($slugExists) {
            $error = "Bu sayfa URL'si zaten kullanılıyor. Lütfen başka bir URL seçin.";
        } else {
            // Sayfa verilerini hazırla
            $pageContent = isset($_POST['page_content']) ? $_POST['page_content'] : '';
            $layoutSettingsJson = json_encode($layoutSettings);
            
            // Yeni sayfa mı, düzenleme mi?
            if (!$isEditing || empty($_POST['page_id'])) {
                // Yeni sayfa ekleme
                $insertQuery = "INSERT INTO pages (page_slug, page_title, meta_description, content, layout_settings, is_active) 
                                VALUES (?, ?, ?, ?, ?, ?)";
                $insertStmt = $conn->prepare($insertQuery);
                $insertStmt->bind_param("sssssi", $pageSlug, $pageTitle, $metaDescription, $pageContent, $layoutSettingsJson, $isActive);
                
                if ($insertStmt->execute()) {
                    $pageId = $conn->insert_id;
                    $success = "Sayfa başarıyla oluşturuldu.";
                    
                    // Sayfa bölümlerini kaydet
                    saveSections($conn, $pageId, $sectionsData);
                    
                    // PHP dosyasını oluştur
                    createPageFile($pageSlug, $pageTitle, $metaDescription);
                    
                    // Sayfa düzenleme sayfasına yönlendir
                    header("Location: admin_page_edit.php?id=" . $pageId . "&success=created");
                    exit();
                } else {
                    $error = "Sayfa oluşturulurken bir hata oluştu: " . $conn->error;
                }
            } else {
                // Mevcut sayfayı düzenleme
                $pageId = (int)$_POST['page_id'];
                
                // Eski slug'ı al
                $oldSlugQuery = "SELECT page_slug FROM pages WHERE id = ?";
                $oldSlugStmt = $conn->prepare($oldSlugQuery);
                $oldSlugStmt->bind_param("i", $pageId);
                $oldSlugStmt->execute();
                $oldSlugResult = $oldSlugStmt->get_result();
                $oldSlug = $oldSlugResult->fetch_assoc()['page_slug'];
                
                // Sayfayı güncelle
                $updateQuery = "UPDATE pages SET page_slug = ?, page_title = ?, meta_description = ?, content = ?, layout_settings = ?, is_active = ? WHERE id = ?";
                $updateStmt = $conn->prepare($updateQuery);
                $updateStmt->bind_param("sssssii", $pageSlug, $pageTitle, $metaDescription, $pageContent, $layoutSettingsJson, $isActive, $pageId);
                
                if ($updateStmt->execute()) {
                    $success = "Sayfa başarıyla güncellendi.";
                    
                    // Sayfa bölümlerini güncelle
                    saveSections($conn, $pageId, $sectionsData);
                    
                    // Eğer slug değiştiyse, eski dosyayı sil ve yenisini oluştur
                    if ($oldSlug != $pageSlug) {
                        $oldPageFile = "../" . $oldSlug . ".php";
                        if (file_exists($oldPageFile)) {
                            unlink($oldPageFile);
                        }
                        
                        // Yeni dosyayı oluştur
                        createPageFile($pageSlug, $pageTitle, $metaDescription);
                    } else {
                        // Sadece içeriği güncelle
                        updatePageFile($pageSlug, $pageTitle, $metaDescription);
                    }
                    
                    // Başarı mesajıyla yönlendir
                    header("Location: admin_page_edit.php?id=" . $pageId . "&success=updated");
                    exit();
                } else {
                    $error = "Sayfa güncellenirken bir hata oluştu: " . $conn->error;
                }
            }
        }
    }
}

// URL'den başarı mesajı alınıyor
if (isset($_GET['success'])) {
    if ($_GET['success'] == 'created') {
        $success = "Sayfa başarıyla oluşturuldu.";
    } elseif ($_GET['success'] == 'updated') {
        $success = "Sayfa başarıyla güncellendi.";
    }
}

// Slug oluşturma fonksiyonu
function createSlug($string) {
    $slug = strtolower(trim($string));
    $slug = preg_replace('/[^a-z0-9-]/', '-', $slug);
    $slug = preg_replace('/-+/', "-", $slug);
    $slug = trim($slug, '-');
    return $slug;
}

// Sayfa bölümlerini kaydetme fonksiyonu
function saveSections($conn, $pageId, $sectionsData) {
    // Önce tüm bölümleri temizle
    $deleteQuery = "DELETE FROM page_sections WHERE page_id = ?";
    $deleteStmt = $conn->prepare($deleteQuery);
    $deleteStmt->bind_param("i", $pageId);
    $deleteStmt->execute();
    
    // Bölümleri kaydet
    $orderIndex = 0;
    
    // Hero bölümü
    if (isset($sectionsData['hero']) && isset($sectionsData['hero']['enabled'])) {
        $title = $sectionsData['hero']['title'] ?? '';
        $content = '';
        $settings = [
            'description' => $sectionsData['hero']['description'] ?? '',
            'image' => $sectionsData['hero']['image'] ?? '',
            'button_text' => $sectionsData['hero']['button_text'] ?? '',
            'button_url' => $sectionsData['hero']['button_url'] ?? ''
        ];
        
        insertSection($conn, $pageId, 'hero_section', $title, $content, json_encode($settings), $orderIndex++, 1);
    }
    
    // Metin bölümü
    if (isset($sectionsData['text']) && isset($sectionsData['text']['enabled'])) {
        $title = $sectionsData['text']['title'] ?? '';
        $content = $sectionsData['text']['content'] ?? '';
        
        insertSection($conn, $pageId, 'text_section', $title, $content, '{}', $orderIndex++, 1);
    }
    
    // İçerik Blokları
    if (isset($sectionsData['content_blocks']) && isset($sectionsData['content_blocks']['enabled'])) {
        $title = $sectionsData['content_blocks']['title'] ?? 'İçerik Blokları';
        $content = '';
        $blocks = isset($sectionsData['content_blocks']['blocks']) ? $sectionsData['content_blocks']['blocks'] : [];
        $settings = ['blocks' => $blocks];
        
        insertSection($conn, $pageId, 'content_blocks_section', $title, $content, json_encode($settings), $orderIndex++, 1);
    }
    
    // Görsel bölümü
    if (isset($sectionsData['image']) && isset($sectionsData['image']['enabled'])) {
        $title = $sectionsData['image']['title'] ?? '';
        $content = $sectionsData['image']['description'] ?? '';
        $settings = [
            'image' => $sectionsData['image']['image'] ?? ''
        ];
        
        insertSection($conn, $pageId, 'image_section', $title, $content, json_encode($settings), $orderIndex++, 1);
    }
    
    // Video bölümü
    if (isset($sectionsData['video']) && isset($sectionsData['video']['enabled'])) {
        $title = $sectionsData['video']['title'] ?? '';
        $content = $sectionsData['video']['description'] ?? '';
        $settings = [
            'video_url' => $sectionsData['video']['video_url'] ?? ''
        ];
        
        insertSection($conn, $pageId, 'video_section', $title, $content, json_encode($settings), $orderIndex++, 1);
    }
    
    // Galeri bölümü
    if (isset($sectionsData['gallery']) && isset($sectionsData['gallery']['enabled'])) {
        $title = $sectionsData['gallery']['title'] ?? '';
        $content = $sectionsData['gallery']['description'] ?? '';
        $settings = [
            'images' => $sectionsData['gallery']['images'] ?? []
        ];
        
        insertSection($conn, $pageId, 'gallery_section', $title, $content, json_encode($settings), $orderIndex++, 1);
    }
    
    // İletişim bölümü
    if (isset($sectionsData['contact']) && isset($sectionsData['contact']['enabled'])) {
        $title = $sectionsData['contact']['title'] ?? '';
        $content = $sectionsData['contact']['description'] ?? '';
        $settings = [
            'contact_email' => $sectionsData['contact']['contact_email'] ?? ''
        ];
        
        insertSection($conn, $pageId, 'contact_section', $title, $content, json_encode($settings), $orderIndex++, 1);
    }
    
    // İstatistikler bölümü
    if (isset($sectionsData['stats']) && isset($sectionsData['stats']['enabled'])) {
        $title = $sectionsData['stats']['title'] ?? '';
        $content = '';
        $settings = [
            'stats' => $sectionsData['stats']['stats'] ?? []
        ];
        
        insertSection($conn, $pageId, 'stats_section', $title, $content, json_encode($settings), $orderIndex++, 1);
    }
}

// Bölüm ekleme fonksiyonu
function insertSection($conn, $pageId, $sectionType, $title, $content, $settings, $orderIndex, $isActive) {
    $insertQuery = "INSERT INTO page_sections (page_id, section_type, section_title, section_content, section_settings, order_index, is_active) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
    $insertStmt = $conn->prepare($insertQuery);
    $insertStmt->bind_param("issssii", $pageId, $sectionType, $title, $content, $settings, $orderIndex, $isActive);
    $insertStmt->execute();
}

// Sayfa PHP dosyasını oluşturma fonksiyonu
function createPageFile($pageSlug, $pageTitle, $metaDescription) {
    $pageFile = "../" . $pageSlug . ".php";
    
    $pageContent = '<?php
// Dinamik sayfa içeriği
$pageId = null;

// Sayfa verilerini veritabanından al
require_once "includes/db_connect.php";

// Sayfa slug\'ını kontrol et
$pageSlug = "' . $pageSlug . '";
$pageQuery = "SELECT * FROM pages WHERE page_slug = ? AND is_active = 1";
$pageStmt = $conn->prepare($pageQuery);
$pageStmt->bind_param("s", $pageSlug);
$pageStmt->execute();
$pageResult = $pageStmt->get_result();

// Sayfa bulunamadıysa 404\'e yönlendir
if ($pageResult->num_rows === 0) {
    header("HTTP/1.0 404 Not Found");
    include "404.php";
    exit();
}

$pageData = $pageResult->fetch_assoc();
$pageId = $pageData["id"];
$pageTitle = $pageData["page_title"];
$metaDescription = $pageData["meta_description"];
$pageContent = $pageData["content"];
$layoutSettings = json_decode($pageData["layout_settings"], true);

// Sayfa bölümlerini al
$sections = [];
$sectionsQuery = "SELECT * FROM page_sections WHERE page_id = ? AND is_active = 1 ORDER BY order_index ASC";
$sectionsStmt = $conn->prepare($sectionsQuery);
$sectionsStmt->bind_param("i", $pageId);
$sectionsStmt->execute();
$sectionsResult = $sectionsStmt->get_result();

while ($section = $sectionsResult->fetch_assoc()) {
    $sectionType = str_replace("_section", "", $section["section_type"]);
    $sections[$sectionType] = [
        "title" => $section["section_title"],
        "content" => $section["section_content"],
        "settings" => json_decode($section["section_settings"], true)
    ];
}
?>
<!DOCTYPE html>
<html lang="tr-TR">

<head>
    <title><?php echo htmlspecialchars($pageTitle); ?> | Turan Ecom</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="HandheldFriendly" content="true">
    <meta name="author" content="Turan ECOM" />
    <meta name="description" content="<?php echo htmlspecialchars($metaDescription); ?>">

    <!-- switzer font css -->
    <link rel="stylesheet" href="fonts/css/switzer.css" type="text/css" media="all">
    <!-- font awesome css -->
    <link rel="stylesheet" href="fonts/css/font-awesome.min.css" type="text/css" media="all">
    <!-- bootstrap grid css -->
    <link rel="stylesheet" href="css/plugins/bootstrap-grid.css" type="text/css" media="all">
    <!-- swiper css -->
    <link rel="stylesheet" href="css/plugins/swiper.min.css" type="text/css" media="all">
    <!-- magnific popup -->
    <link rel="stylesheet" href="css/plugins/magnific-popup.css" type="text/css" media="all">
    <!-- main css -->
    <link rel="stylesheet" href="css/style.css" type="text/css" media="all">
  <style>
        /* Mobil uyumlu görsel sınıfı */
        .responsive-image {
            max-width: 100%;
            height: auto;
            display: block;
            object-fit: contain;
        }

        /* Farklı ekran boyutlarına göre ek düzenlemeler */
        @media screen and (max-width: 768px) {
            .responsive-image {
                margin: 0 auto;
                width: 100%;
            }
        }

        /* Çok küçük ekranlar için ek düzenlemeler */
        @media screen and (max-width: 480px) {
            .responsive-image {
                padding: 0 5px;
            }
        }

        /* İşbirliği kartları için stil */
        .partnership-card {
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            background-color: #fff;
        }
        
        .partnership-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .partnership-icon {
            width: 80px;
            height: 80px;
            background-color: rgba(3, 166, 166, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }
        
        .partnership-icon i {
            font-size: 36px;
            color: #03A6A6;
        }
        
        /* Avantajlar listesi */
        .benefits-list {
            list-style: none;
            padding-left: 0;
        }
        
        .benefits-list li {
            position: relative;
            padding-left: 30px;
            margin-bottom: 15px;
            font-size: 16px;
        }
        
        .benefits-list li:before {
            content: "✓";
            position: absolute;
            left: 0;
            top: 0;
            color: #03A6A6;
            font-weight: bold;
        }
        
        /* İstatistik Kutuları */
        .stat-box {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
            transition: all 0.3s ease;
        }
        
        .stat-box:hover {
            background-color: #e9f7f7;
        }
        
        .stat-number {
            font-size: 48px;
            font-weight: 700;
            color: #03A6A6;
            margin-bottom: 10px;
        }
        
        .stat-title {
            font-size: 18px;
            color: #333;
        }
        
        /* Vizyon ve Misyon kartları */
        .vision-mission-card {
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            background-color: #fff;
            position: relative;
            overflow: hidden;
        }
        
        .vision-mission-card h3 {
            margin-bottom: 20px;
            position: relative;
            z-index: 2;
        }
        
        .vision-mission-card p {
            position: relative;
            z-index: 2;
        }
        
        .vision-mission-card:before {
            content: "";
            position: absolute;
            top: 0;
            right: 0;
            width: 100px;
            height: 100px;
            background-color: rgba(3, 166, 166, 0.1);
            border-radius: 0 0 0 100%;
            z-index: 1;
        }
        
        /* Ülke Bayrağı Simgesi */
        .flag-icon {
            width: 30px;
            height: 20px;
            margin-right: 10px;
            vertical-align: middle;
        }
        
        /* Gelecek planları bölümü */
        .future-plans {
            background-color: #f8f9fa;
            padding: 60px 0;
            border-radius: 10px;
        }
        
        .future-plans h2 {
            margin-bottom: 40px;
        }
        
        .plan-item {
            display: flex;
            margin-bottom: 30px;
        }
        
        .plan-icon {
            flex: 0 0 50px;
            font-size: 24px;
            color: #03A6A6;
            margin-right: 20px;
        }
        
        .plan-content {
            flex: 1;
        }
        
        .plan-content h4 {
            margin-bottom: 10px;
        }
    </style>
    <!-- Favicon -->
    <link rel="shortcut icon" href="turanecomicon.png" type="image/x-icon">
    <link rel="icon" href="favicon.png" type="image/x-icon">
</head>

<body>
    <!-- wrapper -->
    <div id="smooth-wrapper" class="mil-wrapper">
        <!-- scroll progress -->
        <div class="mil-progress-track">
            <div class="mil-progress"></div>
        </div>
        <!-- scroll progress end -->

        <!-- top panel -->
        <?php include "header.php"; ?>
        <!-- top panel end -->

        <!-- content -->
        <div id="smooth-content">

            <?php if (!empty($sections["hero"])): ?>
            <!-- hero section -->
            <section style="padding-top: 120px; padding-bottom: 60px;">
                    <div class="container">
                    <div class="row justify-content-between align-items-center">
                             <div class="col-xl-6 col-lg-6 mil-mb-60">
                                <h1 class="mil-mb-30"><?php echo htmlspecialchars($sections["hero"]["title"]); ?></h1>
                                <p class="mil-light-soft mil-mb-30"><?php echo htmlspecialchars($sections["hero"]["settings"]["description"] ?? ""); ?></p>
                                <?php if (!empty($sections["hero"]["settings"]["button_url"] ?? "")): ?>
                                <a href="<?php echo htmlspecialchars($sections["hero"]["settings"]["button_url"] ?? "#"); ?>" class="mil-button mil-border mil-mb-30"><span><?php echo htmlspecialchars($sections["hero"]["settings"]["button_text"] ?? "Daha Fazla"); ?></span></a>
                                <?php endif; ?>
                            </div>
                               <div class="col-xl-6 col-lg-6 mil-mb-60">
                                <?php if (!empty($sections["hero"]["settings"]["image"] ?? "")): ?>
                                <div class="mil-banner-illustration mil-mb-30">
                                    <img src="<?php echo htmlspecialchars($sections["hero"]["settings"]["image"]); ?>" alt="<?php echo htmlspecialchars($sections["hero"]["title"]); ?>" class="mil-image-left-md">
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
            </section>
            <!-- hero section end -->
            <?php endif; ?>

            <?php if (!empty($sections["text"])): ?>
            <!-- text section -->
            <section class="mil-p-120-90">
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-lg-10">
                            <div class="mil-text-center mil-mb-90">
                                <h2 class="mil-mb-30"><?php echo htmlspecialchars($sections["text"]["title"]); ?></h2>
                                <div class="mil-divider mil-divider-center"></div>
                            </div>
                            <div class="mil-text">
                                <?php echo $sections["text"]["content"]; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- text section end -->
            <?php endif; ?>
            
            <?php if (!empty($sections["content_blocks"])): ?>
            <!-- içerik blokları bölümü -->
            <section class="mil-p-120-90">
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-lg-10">
                            <div class="mil-text-center mil-mb-90">
                                <h2 class="mil-mb-30"><?php echo htmlspecialchars($sections["content_blocks"]["title"]); ?></h2>
                                <div class="mil-divider mil-divider-center"></div>
                            </div>
                        </div>
                    </div>
                    
                    <?php if (!empty($sections["content_blocks"]["settings"]["blocks"])): 
                        foreach ($sections["content_blocks"]["settings"]["blocks"] as $block): 
                            $layout = $block["layout"] ?? "image-right";
                            $title = $block["title"] ?? "";
                            $content = $block["content"] ?? "";
                            $image = $block["image"] ?? "";
                            $buttonText = $block["button_text"] ?? "";
                            $buttonUrl = $block["button_url"] ?? "#";
                    ?>
                        <!-- İçerik bloğu -->
                        <div class="row align-items-center mil-mb-90">
                            <?php if ($layout === "image-left"): ?>
                            <!-- Görsel solda -->
                            <div class="col-lg-5 mil-mb-30">
                                <?php if (!empty($image)): ?>
                                <div class="mil-image-frame">
                                    <img src="<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($title); ?>" class="mil-image-left-md">
                                </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-lg-6 offset-lg-1 mil-mb-30">
                                <h3 class="mil-mb-30"><?php echo htmlspecialchars($title); ?></h3>
                                <div class="mil-text mil-mb-30">
                                    <?php echo $content; ?>
                                </div>
                                <?php if (!empty($buttonText)): ?>
                                <a href="<?php echo htmlspecialchars($buttonUrl); ?>" class="mil-button mil-border"><span><?php echo htmlspecialchars($buttonText); ?></span></a>
                                <?php endif; ?>
                            </div>
                            <?php elseif ($layout === "image-right"): ?>
                            <!-- Görsel sağda -->
                            <div class="col-lg-6 mil-mb-30">
                                <h3 class="mil-mb-30"><?php echo htmlspecialchars($title); ?></h3>
                                <div class="mil-text mil-mb-30">
                                    <?php echo $content; ?>
                                    </div>
                                <?php if (!empty($buttonText)): ?>
                                <a href="<?php echo htmlspecialchars($buttonUrl); ?>" class="mil-button mil-border"><span><?php echo htmlspecialchars($buttonText); ?></span></a>
                                <?php endif; ?>
                            </div>
                            <div class="col-lg-5 offset-lg-1 mil-mb-30">
                                <?php if (!empty($image)): ?>
                                <div class="mil-image-frame">
                                    <img src="<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($title); ?>" class="mil-image-right-md">
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php elseif ($layout === "full-width"): ?>
                            <!-- Tam genişlik -->
                            <div class="col-lg-12 mil-mb-60">
                                <h3 class="mil-mb-30 mil-text-center"><?php echo htmlspecialchars($title); ?></h3>
                                <div class="mil-image-frame mil-mb-30">
                                    <?php if (!empty($image)): ?>
                                    <img src="<?php echo htmlspecialchars($image); ?>" alt="<?php echo htmlspecialchars($title); ?>" class="mil-image">
                                    <?php endif; ?>
                                </div>
                                <div class="mil-text mil-mb-30">
                                    <?php echo $content; ?>
                                </div>
                                <?php if (!empty($buttonText)): ?>
                                <div class="mil-text-center">
                                    <a href="<?php echo htmlspecialchars($buttonUrl); ?>" class="mil-button mil-border"><span><?php echo htmlspecialchars($buttonText); ?></span></a>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php else: // text-only ?>
                            <!-- Sadece metin -->
                            <div class="col-lg-8 offset-lg-2 mil-mb-60">
                                <h3 class="mil-mb-30"><?php echo htmlspecialchars($title); ?></h3>
                                <div class="mil-text mil-mb-30">
                                    <?php echo $content; ?>
                                </div>
                                <?php if (!empty($buttonText)): ?>
                                <a href="<?php echo htmlspecialchars($buttonUrl); ?>" class="mil-button mil-border"><span><?php echo htmlspecialchars($buttonText); ?></span></a>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <!-- İçerik bloğu son -->
                    <?php endforeach; endif; ?>
                </div>
            </section>
            <!-- içerik blokları bölümü son -->
            <?php endif; ?>

            <?php if (!empty($sections["image"])): ?>
            <!-- image section -->
            <section class="mil-p-120-90 mil-gray-bg">
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-lg-10">
                            <div class="mil-text-center mil-mb-90">
                                <h2 class="mil-mb-30"><?php echo htmlspecialchars($sections["image"]["title"]); ?></h2>
                                <p class="mil-mb-30"><?php echo htmlspecialchars($sections["image"]["content"]); ?></p>
                                <div class="mil-divider mil-divider-center"></div>
                            </div>
                            <div class="mil-image-frame">
                                <img src="<?php echo htmlspecialchars($sections["image"]["settings"]["image"] ?? ""); ?>" alt="<?php echo htmlspecialchars($sections["image"]["title"]); ?>" class="mil-image">
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- image section end -->
            <?php endif; ?>

            <?php if (!empty($sections["video"])): ?>
            <!-- video section -->
            <section class="mil-p-120-90">
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-lg-10">
                            <div class="mil-text-center mil-mb-90">
                                <h2 class="mil-mb-30"><?php echo htmlspecialchars($sections["video"]["title"]); ?></h2>
                                <p class="mil-mb-30"><?php echo htmlspecialchars($sections["video"]["content"]); ?></p>
                                <div class="mil-divider mil-divider-center"></div>
                            </div>
                            <div class="mil-video-frame">
                                <iframe src="<?php echo htmlspecialchars($sections["video"]["settings"]["video_url"] ?? ""); ?>" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- video section end -->
            <?php endif; ?>

            <?php if (!empty($sections["stats"])): ?>
            <!-- stats section -->
            <section class="mil-p-120-90 mil-gray-bg">
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-lg-8">
                            <div class="mil-text-center mil-mb-90">
                                <h2 class="mil-mb-30"><?php echo htmlspecialchars($sections["stats"]["title"]); ?></h2>
                                <div class="mil-divider mil-divider-center"></div>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <?php if (!empty($sections["stats"]["settings"]["stats"])): 
                        foreach ($sections["stats"]["settings"]["stats"] as $stat): ?>
                        <div class="col-lg-4">
                            <div class="mil-mb-60">
                                <div class="mil-text-center mil-mb-30">
                                    <div class="mil-icon-frame mil-icon-frame-sm mil-mb-30">
                                        <h3><?php echo htmlspecialchars($stat["value"] ?? ""); ?></h3>
                                    </div>
                                    <h5><?php echo htmlspecialchars($stat["title"] ?? ""); ?></h5>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
            </section>
            <!-- stats section end -->
            <?php endif; ?>

            <?php if (!empty($sections["contact"])): ?>
            <!-- contact section -->
            <section class="mil-p-120-90">
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-lg-8">
                            <div class="mil-text-center mil-mb-90">
                                <h2 class="mil-mb-30"><?php echo htmlspecialchars($sections["contact"]["title"]); ?></h2>
                                <p class="mil-mb-30"><?php echo htmlspecialchars($sections["contact"]["content"]); ?></p>
                                <div class="mil-divider mil-divider-center"></div>
                            </div>
                            <form class="mil-contact-form">
                                <div class="row">
                                    <div class="col-lg-6">
                                        <div class="mil-input-frame mil-mb-30">
                                            <label>Adınız ve Soyadınız *</label>
                                            <input type="text" name="name" required>
                                        </div>
                                    </div>
                                    <div class="col-lg-6">
                                        <div class="mil-input-frame mil-mb-30">
                                            <label>E-posta Adresiniz *</label>
                                            <input type="email" name="email" required>
                                        </div>
                                    </div>
                                    <div class="col-lg-12">
                                        <div class="mil-input-frame mil-mb-30">
                                            <label>Mesajınız *</label>
                                            <textarea name="message" required></textarea>
                                        </div>
                                        <div class="mil-text-center">
                                            <button type="submit" class="mil-button mil-border mil-mb-30"><span>Mesaj Gönder</span></button>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </section>
            <!-- contact section end -->
            <?php endif; ?>

            <!-- footer -->
            <?php include "footer.php"; ?>
            <!-- footer end -->

        </div>
        <!-- content end -->
    </div>
    <!-- wrapper end -->

    <!-- jQuery js -->
    <script src="js/plugins/jquery.min.js"></script>
    <!-- swiper js -->
    <script src="js/plugins/swiper.js"></script>
    <!-- magnific popup -->
    <script src="js/plugins/magnific-popup.js"></script>
    <!-- bootstrap -->
    <script src="js/plugins/bootstrap.min.js"></script>
    <!-- main js -->
    <script src="js/main.js"></script>
    
</body>

</html>';

    file_put_contents($pageFile, $pageContent);
}

// Sayfa dosyasını güncelleme
function updatePageFile($pageSlug, $pageTitle, $metaDescription) {
    // Sadece meta bilgilerini güncellemek istiyorsanız
    // Bu fonksiyonu kullanabilirsiniz, şu an için dosyayı tamamen yeniden oluşturuyor
    createPageFile($pageSlug, $pageTitle, $metaDescription);
}

$pageTitle = $isEditing ? "Sayfa Düzenle" : "Yeni Sayfa Ekle";
include "header.php";
?>

<div class="p-6">
    <!-- Sayfa Başlığı -->
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-800"><?php echo $isEditing ? "Sayfa Düzenle" : "Yeni Sayfa Ekle"; ?></h1>
            <p class="text-gray-600">Sitenize yeni bir sayfa ekleyin veya mevcut sayfayı düzenleyin</p>
        </div>
        <a href="admin_pages.php" class="rounded-lg bg-gray-500 px-4 py-2 text-sm font-medium text-white hover:bg-gray-600 transition">
            Geri Dön
        </a>
    </div>
    
    <!-- Başarılı/Hata Mesajları -->
    <?php if (!empty($success)): ?>
    <div class="mb-6 bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded">
        <p><?php echo $success; ?></p>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($error)): ?>
    <div class="mb-6 bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded">
        <p><?php echo $error; ?></p>
    </div>
    <?php endif; ?>
    
    <!-- Sayfa Formu -->
    <form action="" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="page_id" value="<?php echo $pageData['id']; ?>">
        
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <!-- Ana İçerik -->
            <div class="md:col-span-2">
                <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden mb-6">
                    <div class="p-4 bg-gray-50 border-b border-gray-200">
                        <h2 class="text-lg font-medium text-gray-800">Sayfa İçeriği</h2>
                    </div>
                    <div class="p-4">
                        <div class="mb-4">
                            <label for="page_title" class="block text-sm font-medium text-gray-700 mb-1">Sayfa Başlığı</label>
                            <input type="text" id="page_title" name="page_title" value="<?php echo htmlspecialchars($pageData['page_title']); ?>" required class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                        </div>
                        
                        <div class="mb-4">
                            <label for="page_slug" class="block text-sm font-medium text-gray-700 mb-1">Sayfa URL'si (Slug)</label>
                            <div class="flex items-center">
                                <span class="text-gray-500 mr-2">/</span>
                                <input type="text" id="page_slug" name="page_slug" value="<?php echo htmlspecialchars($pageData['page_slug']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                                <span class="text-gray-500 ml-2">.php</span>
                            </div>
                            <p class="mt-1 text-xs text-gray-500">Boş bırakırsanız sayfa başlığından otomatik oluşturulur.</p>
                        </div>
                        
                        <div class="mb-4">
                            <label for="meta_description" class="block text-sm font-medium text-gray-700 mb-1">Meta Açıklaması</label>
                            <textarea id="meta_description" name="meta_description" rows="3" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0"><?php echo htmlspecialchars($pageData['meta_description']); ?></textarea>
                            <p class="mt-1 text-xs text-gray-500">Arama motorları için 160 karakterden kısa bir açıklama.</p>
                        </div>
                    </div>
                </div>
                
                <!-- Bölüm Yönetimi -->
                <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden mb-6">
                    <div class="p-4 bg-gray-50 border-b border-gray-200">
                        <h2 class="text-lg font-medium text-gray-800">Sayfa Bölümleri</h2>
                        <p class="text-sm text-gray-600">İstediğiniz bölümleri etkinleştirin ve içeriğini düzenleyin</p>
                    </div>
                    
                    <div class="bölümler">
                        <!-- Hero Bölümü -->
                        <div class="border-b border-gray-200">
                            <div class="p-4 flex items-center justify-between cursor-pointer" onclick="toggleSection('hero')">
                                <div class="flex items-center">
                                    <input type="checkbox" id="hero_enabled" name="sections[hero][enabled]" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500" <?php echo $sections['hero']['enabled'] ? 'checked' : ''; ?> onclick="event.stopPropagation();">
                                    <label for="hero_enabled" class="ml-2 block text-sm font-medium text-gray-700">Ana Banner Bölümü</label>
                                </div>
                                <svg class="h-5 w-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                            <div id="heroContent" class="p-4 bg-gray-50" style="display: <?php echo $sections['hero']['enabled'] ? 'block' : 'none'; ?>;">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Banner Başlığı</label>
                                        <input type="text" name="sections[hero][title]" value="<?php echo htmlspecialchars($sections['hero']['title']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Banner Açıklaması</label>
                                        <textarea name="sections[hero][description]" rows="3" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0"><?php echo htmlspecialchars($sections['hero']['description']); ?></textarea>
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Banner Görseli</label>
                                        <input type="text" name="sections[hero][image]" value="<?php echo htmlspecialchars($sections['hero']['image']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="img/ornek-gorsel.jpg">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Buton Metni</label>
                                        <input type="text" name="sections[hero][button_text]" value="<?php echo htmlspecialchars($sections['hero']['button_text']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Buton Bağlantısı</label>
                                        <input type="text" name="sections[hero][button_url]" value="<?php echo htmlspecialchars($sections['hero']['button_url']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="ornek-sayfa.php">
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Metin Bölümü -->
                        <div class="border-b border-gray-200">
                            <div class="p-4 flex items-center justify-between cursor-pointer" onclick="toggleSection('text')">
                                <div class="flex items-center">
                                    <input type="checkbox" id="text_enabled" name="sections[text][enabled]" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500" <?php echo $sections['text']['enabled'] ? 'checked' : ''; ?> onclick="event.stopPropagation();">
                                    <label for="text_enabled" class="ml-2 block text-sm font-medium text-gray-700">İçerik Metni Bölümü</label>
                                </div>
                                <svg class="h-5 w-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                            <div id="textContent" class="p-4 bg-gray-50" style="display: <?php echo $sections['text']['enabled'] ? 'block' : 'none'; ?>;">
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Bölüm Başlığı</label>
                                    <input type="text" name="sections[text][title]" value="<?php echo htmlspecialchars($sections['text']['title']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">İçerik</label>
                                    <textarea name="sections[text][content]" id="content_editor" rows="8" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0"><?php echo htmlspecialchars($sections['text']['content']); ?></textarea>
                                    <p class="mt-1 text-xs text-gray-500">HTML kullanabilirsiniz (p, h1-h6, ul, ol, li, a, strong, em, img vb.)</p>
                                </div>
                            </div>
                        </div>
                        
                        <!-- İçerik Blokları Bölümü -->
                        <div class="border-b border-gray-200">
                            <div class="p-4 flex items-center justify-between cursor-pointer" onclick="toggleSection('content_blocks')">
                                <div class="flex items-center">
                                    <input type="checkbox" id="content_blocks_enabled" name="sections[content_blocks][enabled]" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500" <?php echo (isset($sections['content_blocks']['enabled']) && $sections['content_blocks']['enabled']) ? 'checked' : ''; ?> onclick="event.stopPropagation();">
                                    <label for="content_blocks_enabled" class="ml-2 block text-sm font-medium text-gray-700">İçerik Blokları</label>
                                </div>
                                <svg class="h-5 w-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                            <div id="content_blocksContent" class="p-4 bg-gray-50" style="display: <?php echo (isset($sections['content_blocks']['enabled']) && $sections['content_blocks']['enabled']) ? 'block' : 'none'; ?>;">
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Bölüm Başlığı</label>
                                    <input type="text" name="sections[content_blocks][title]" value="<?php echo isset($sections['content_blocks']['title']) ? htmlspecialchars($sections['content_blocks']['title']) : 'İçerik Blokları'; ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                                </div>
                                
                                <!-- İçerik Blokları Listesi -->
                                <div id="content-blocks-container">
                                    <?php 
                                    // Mevcut içerik bloklarını göster
                                    $contentBlocks = isset($sections['content_blocks']['blocks']) ? $sections['content_blocks']['blocks'] : [
                                        // Varsayılan ilk blok
                                        [
                                            'layout' => 'image-right', // Görsel sağda
                                            'title' => 'İçerik Başlığı',
                                            'content' => '<p>Buraya içerik metni gelecek.</p>',
                                            'image' => '',
                                            'button_text' => 'Daha Fazla',
                                            'button_url' => '#'
                                        ]
                                    ];
                                    
                                    foreach ($contentBlocks as $index => $block): 
                                    ?>
                                    <div class="content-block border border-gray-200 rounded p-4 mb-4" data-index="<?php echo $index; ?>">
                                        <div class="flex justify-between items-center mb-3">
                                            <h3 class="text-md font-medium text-gray-800">Blok #<?php echo $index + 1; ?></h3>
                                            <div class="flex items-center space-x-2">
                                                <button type="button" class="text-gray-600 hover:text-gray-800" onclick="moveContentBlock(<?php echo $index; ?>, 'up')" <?php echo $index === 0 ? 'disabled' : ''; ?>>
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                                                    </svg>
                                                </button>
                                                <button type="button" class="text-gray-600 hover:text-gray-800" onclick="moveContentBlock(<?php echo $index; ?>, 'down')" <?php echo $index === count($contentBlocks) - 1 ? 'disabled' : ''; ?>>
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                                    </svg>
                                                </button>
                                                <button type="button" class="text-red-600 hover:text-red-800" onclick="removeContentBlock(<?php echo $index; ?>)">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                        
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Yerleşim</label>
                                                <select name="sections[content_blocks][blocks][<?php echo $index; ?>][layout]" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                                                    <option value="image-right" <?php echo (isset($block['layout']) && $block['layout'] === 'image-right') ? 'selected' : ''; ?>>Sağda Görsel</option>
                                                    <option value="image-left" <?php echo (isset($block['layout']) && $block['layout'] === 'image-left') ? 'selected' : ''; ?>>Solda Görsel</option>
                                                    <option value="full-width" <?php echo (isset($block['layout']) && $block['layout'] === 'full-width') ? 'selected' : ''; ?>>Tam Genişlik</option>
                                                    <option value="text-only" <?php echo (isset($block['layout']) && $block['layout'] === 'text-only') ? 'selected' : ''; ?>>Sadece Metin</option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Blok Başlığı</label>
                                                <input type="text" name="sections[content_blocks][blocks][<?php echo $index; ?>][title]" value="<?php echo isset($block['title']) ? htmlspecialchars($block['title']) : ''; ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                                            </div>
                                            <div class="md:col-span-2">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">İçerik Metni</label>
                                                <textarea name="sections[content_blocks][blocks][<?php echo $index; ?>][content]" rows="4" class="block-content-editor w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0"><?php echo isset($block['content']) ? htmlspecialchars($block['content']) : ''; ?></textarea>
                                            </div>
                                            <div class="md:col-span-2">
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Görsel URL</label>
                                                <input type="text" name="sections[content_blocks][blocks][<?php echo $index; ?>][image]" value="<?php echo isset($block['image']) ? htmlspecialchars($block['image']) : ''; ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="img/ornek.jpg">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Buton Metni</label>
                                                <input type="text" name="sections[content_blocks][blocks][<?php echo $index; ?>][button_text]" value="<?php echo isset($block['button_text']) ? htmlspecialchars($block['button_text']) : ''; ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-1">Buton URL</label>
                                                <input type="text" name="sections[content_blocks][blocks][<?php echo $index; ?>][button_url]" value="<?php echo isset($block['button_url']) ? htmlspecialchars($block['button_url']) : ''; ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="sayfa.php veya https://...">
                                            </div>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <div class="mt-4">
                                    <button type="button" id="add-content-block" class="flex items-center px-4 py-2 text-sm font-medium text-blue-600 bg-blue-50 border border-blue-200 rounded-md hover:bg-blue-100">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                                        </svg>
                                        Yeni İçerik Bloğu Ekle
                                    </button>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Görsel Bölümü -->
                        <div class="border-b border-gray-200">
                            <div class="p-4 flex items-center justify-between cursor-pointer" onclick="toggleSection('image')">
                                <div class="flex items-center">
                                    <input type="checkbox" id="image_enabled" name="sections[image][enabled]" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500" <?php echo $sections['image']['enabled'] ? 'checked' : ''; ?> onclick="event.stopPropagation();">
                                    <label for="image_enabled" class="ml-2 block text-sm font-medium text-gray-700">Görsel Bölümü</label>
                                </div>
                                <svg class="h-5 w-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                            <div id="imageContent" class="p-4 bg-gray-50" style="display: <?php echo $sections['image']['enabled'] ? 'block' : 'none'; ?>;">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Bölüm Başlığı</label>
                                        <input type="text" name="sections[image][title]" value="<?php echo htmlspecialchars($sections['image']['title']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Görsel Açıklaması</label>
                                        <textarea name="sections[image][description]" rows="3" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0"><?php echo htmlspecialchars($sections['image']['description']); ?></textarea>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Görsel Dosyası</label>
                                        <input type="text" name="sections[image][image]" value="<?php echo htmlspecialchars($sections['image']['image']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="img/ornek-gorsel.jpg">
                                        <p class="mt-1 text-xs text-gray-500">Görsel dosya yolu (Media Kütüphanesinden seçebilirsiniz)</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Video Bölümü -->
                        <div class="border-b border-gray-200">
                            <div class="p-4 flex items-center justify-between cursor-pointer" onclick="toggleSection('video')">
                                <div class="flex items-center">
                                    <input type="checkbox" id="video_enabled" name="sections[video][enabled]" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500" <?php echo $sections['video']['enabled'] ? 'checked' : ''; ?> onclick="event.stopPropagation();">
                                    <label for="video_enabled" class="ml-2 block text-sm font-medium text-gray-700">Video Bölümü</label>
                                </div>
                                <svg class="h-5 w-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                            <div id="videoContent" class="p-4 bg-gray-50" style="display: <?php echo $sections['video']['enabled'] ? 'block' : 'none'; ?>;">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Bölüm Başlığı</label>
                                        <input type="text" name="sections[video][title]" value="<?php echo htmlspecialchars($sections['video']['title']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Video Açıklaması</label>
                                        <textarea name="sections[video][description]" rows="3" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0"><?php echo htmlspecialchars($sections['video']['description']); ?></textarea>
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Video URL (YouTube Embed)</label>
                                        <input type="text" name="sections[video][video_url]" value="<?php echo htmlspecialchars($sections['video']['video_url']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="https://www.youtube.com/embed/VIDEO_ID">
                                        <p class="mt-1 text-xs text-gray-500">YouTube video sayfasında "Paylaş > Yerleştir" seçeneğinden iframe src kısmını kopyalayın.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- İstatistikler Bölümü -->
                        <div class="border-b border-gray-200">
                            <div class="p-4 flex items-center justify-between cursor-pointer" onclick="toggleSection('stats')">
                                <div class="flex items-center">
                                    <input type="checkbox" id="stats_enabled" name="sections[stats][enabled]" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500" <?php echo $sections['stats']['enabled'] ? 'checked' : ''; ?> onclick="event.stopPropagation();">
                                    <label for="stats_enabled" class="ml-2 block text-sm font-medium text-gray-700">İstatistikler Bölümü</label>
                                </div>
                                <svg class="h-5 w-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                            <div id="statsContent" class="p-4 bg-gray-50" style="display: <?php echo $sections['stats']['enabled'] ? 'block' : 'none'; ?>;">
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Bölüm Başlığı</label>
                                    <input type="text" name="sections[stats][title]" value="<?php echo htmlspecialchars($sections['stats']['title']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                                </div>
                                
                                <div class="border border-gray-200 rounded p-4 mb-4">
                                    <h4 class="text-sm font-medium text-gray-700 mb-3">İstatistik 1</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Değer</label>
                                            <input type="text" name="sections[stats][stats][0][value]" value="<?php echo htmlspecialchars($sections['stats']['stats'][0]['value'] ?? '100+'); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="100+">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Başlık</label>
                                            <input type="text" name="sections[stats][stats][0][title]" value="<?php echo htmlspecialchars($sections['stats']['stats'][0]['title'] ?? 'Ürün'); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="Ürün">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="border border-gray-200 rounded p-4 mb-4">
                                    <h4 class="text-sm font-medium text-gray-700 mb-3">İstatistik 2</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Değer</label>
                                            <input type="text" name="sections[stats][stats][1][value]" value="<?php echo htmlspecialchars($sections['stats']['stats'][1]['value'] ?? '50+'); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="50+">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Başlık</label>
                                            <input type="text" name="sections[stats][stats][1][title]" value="<?php echo htmlspecialchars($sections['stats']['stats'][1]['title'] ?? 'Ülke'); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="Ülke">
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="border border-gray-200 rounded p-4">
                                    <h4 class="text-sm font-medium text-gray-700 mb-3">İstatistik 3</h4>
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Değer</label>
                                            <input type="text" name="sections[stats][stats][2][value]" value="<?php echo htmlspecialchars($sections['stats']['stats'][2]['value'] ?? '500+'); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="500+">
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-gray-700 mb-1">Başlık</label>
                                            <input type="text" name="sections[stats][stats][2][title]" value="<?php echo htmlspecialchars($sections['stats']['stats'][2]['title'] ?? 'Müşteri'); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="Müşteri">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- İletişim Bölümü -->
                        <div>
                            <div class="p-4 flex items-center justify-between cursor-pointer" onclick="toggleSection('contact')">
                                <div class="flex items-center">
                                    <input type="checkbox" id="contact_enabled" name="sections[contact][enabled]" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500" <?php echo $sections['contact']['enabled'] ? 'checked' : ''; ?> onclick="event.stopPropagation();">
                                    <label for="contact_enabled" class="ml-2 block text-sm font-medium text-gray-700">İletişim Formu Bölümü</label>
                                </div>
                                <svg class="h-5 w-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </div>
                            <div id="contactContent" class="p-4 bg-gray-50" style="display: <?php echo $sections['contact']['enabled'] ? 'block' : 'none'; ?>;">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Bölüm Başlığı</label>
                                        <input type="text" name="sections[contact][title]" value="<?php echo htmlspecialchars($sections['contact']['title']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Form Alıcı E-posta</label>
                                        <input type="email" name="sections[contact][contact_email]" value="<?php echo htmlspecialchars($sections['contact']['contact_email']); ?>" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="ornek@mail.com">
                                    </div>
                                    <div class="md:col-span-2">
                                        <label class="block text-sm font-medium text-gray-700 mb-1">Form Açıklaması</label>
                                        <textarea name="sections[contact][description]" rows="3" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0"><?php echo htmlspecialchars($sections['contact']['description']); ?></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Yan Panel -->
            <div class="md:col-span-1">
                <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden mb-6">
                    <div class="p-4 bg-gray-50 border-b border-gray-200">
                        <h2 class="text-lg font-medium text-gray-800">Sayfa Durumu</h2>
                    </div>
                    <div class="p-4">
                        <div class="flex items-center mb-4">
                            <input type="checkbox" id="is_active" name="is_active" class="h-4 w-4 rounded border-gray-300 text-success-600 focus:ring-success-500" <?php echo $pageData['is_active'] ? 'checked' : ''; ?>>
                            <label for="is_active" class="ml-2 block text-sm font-medium text-gray-700">Aktif</label>
                        </div>
                        
                        <div class="mb-4">
                            <p class="text-sm text-gray-600 mb-2">Oluşturma Tarihi: 
                                <?php 
                                if ($isEditing && isset($pageData['created_at'])) {
                                    echo date('d.m.Y H:i', strtotime($pageData['created_at']));
                                } else {
                                    echo "Henüz oluşturulmadı";
                                }
                                ?>
                            </p>
                            
                            <?php if ($isEditing && isset($pageData['updated_at'])): ?>
                            <p class="text-sm text-gray-600">Son Güncelleme: 
                                <?php echo date('d.m.Y H:i', strtotime($pageData['updated_at'])); ?>
                            </p>
                            <?php endif; ?>
                        </div>
                        
                        <div class="flex items-center justify-between mt-6">
                            <a href="admin_pages.php" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50">
                                İptal
                            </a>
                            <button type="submit" name="save_page" class="px-4 py-2 text-sm font-medium text-white bg-success-500 border border-transparent rounded-md hover:bg-success-600">
                                <?php echo $isEditing ? 'Güncelle' : 'Oluştur'; ?>
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden mb-6">
                    <div class="p-4 bg-gray-50 border-b border-gray-200">
                        <h2 class="text-lg font-medium text-gray-800">Yardım</h2>
                    </div>
                    <div class="p-4">
                        <div class="text-sm text-gray-700 space-y-4">
                            <p><strong>Sayfa URL'si:</strong> Sayfanın web adresinde görünecek kısa isim. Özel karakterler otomatik olarak tire (-) ile değiştirilir.</p>
                            <p><strong>Meta Açıklaması:</strong> Arama motorlarında ve sosyal medyada sayfanızın nasıl tanımlanacağını belirler.</p>
                            <p><strong>Sayfa Bölümleri:</strong> İstediğiniz bölümleri etkinleştirerek sayfanızı özelleştirebilirsiniz.</p>
                        </div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg border border-gray-200 shadow-sm overflow-hidden">
                    <div class="p-4 bg-gray-50 border-b border-gray-200">
                        <h2 class="text-lg font-medium text-gray-800">Medya Ekle</h2>
                    </div>
                    <div class="p-4">
                        <p class="text-sm text-gray-600 mb-3">Sayfa içeriğinde kullanmak için medya dosyalarını yönetin.</p>
                        <a href="admin_media.php" target="_blank" class="w-full inline-flex justify-center items-center px-4 py-2 text-sm font-medium text-blue-600 bg-blue-50 border border-blue-200 rounded-md hover:bg-blue-100">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            Medya Kütüphanesini Aç
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<!-- JavaScript Kodu -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Bölümleri açma/kapama
    function toggleSection(sectionId) {
        const contentEl = document.getElementById(sectionId + 'Content');
        if (contentEl) {
            contentEl.style.display = contentEl.style.display === 'none' ? 'block' : 'none';
        }
    }
    
    // Fonksiyonu global yap
    window.toggleSection = toggleSection;
    
    // Basit düzenleyici
    function initSimpleEditor(textareaId) {
        const textarea = document.getElementById(textareaId);
        if (!textarea) return;
        
        // Araç çubuğu elementleri
        const toolbar = document.createElement('div');
        toolbar.className = 'editor-toolbar flex flex-wrap gap-1 p-2 bg-gray-100 border border-gray-300 rounded-t-lg';
        toolbar.innerHTML = `
            <button type="button" data-command="bold" class="editor-btn px-2 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50"><strong>B</strong></button>
            <button type="button" data-command="italic" class="editor-btn px-2 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50"><em>I</em></button>
            <button type="button" data-command="underline" class="editor-btn px-2 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50"><u>U</u></button>
            <button type="button" data-command="formatBlock" data-value="h2" class="editor-btn px-2 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">H2</button>
            <button type="button" data-command="formatBlock" data-value="h3" class="editor-btn px-2 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">H3</button>
            <button type="button" data-command="formatBlock" data-value="p" class="editor-btn px-2 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">P</button>
            <button type="button" data-command="insertUnorderedList" class="editor-btn px-2 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">Liste</button>
            <button type="button" data-command="insertOrderedList" class="editor-btn px-2 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">1.Liste</button>
            <button type="button" data-command="createLink" class="editor-btn px-2 py-1 bg-white border border-gray-300 rounded hover:bg-gray-50">Link</button>
        `;
        
        // Düzenleyici içerik alanı
        const editor = document.createElement('div');
        editor.id = textareaId + '_editor';
        editor.className = 'editor-content border border-gray-300 border-t-0 p-3 rounded-b-lg min-h-[150px] max-h-[500px] overflow-y-auto';
        editor.contentEditable = true;
        editor.innerHTML = textarea.value;
        
        // İçerik senkronizasyonu
        function syncContent() {
            textarea.value = editor.innerHTML;
        }
        
        editor.addEventListener('input', syncContent);
        editor.addEventListener('blur', syncContent);
        
        // Butonların işlevleri
        toolbar.querySelectorAll('.editor-btn').forEach(button => {
            button.addEventListener('click', function() {
                const command = this.getAttribute('data-command');
                const value = this.getAttribute('data-value') || null;
                
                if (command === 'createLink') {
                    const url = prompt('Link URL\'si girin:', 'https://');
                    if (url) document.execCommand(command, false, url);
                } else {
                    document.execCommand(command, false, value);
                }
                
                editor.focus();
                syncContent();
            });
        });
        
        // Editör elementlerini textarea'nın etrafına ekle
        textarea.insertAdjacentElement('beforebegin', toolbar);
        textarea.insertAdjacentElement('beforebegin', editor);
        
        // Textarea'yı gizle
        textarea.style.display = 'none';
    }
    
    // Tüm bölüm editörlerini başlat
    initSimpleEditor('content_editor');
    
    // İçerik blok editörleri
    document.querySelectorAll('.block-content-editor').forEach(function(textarea) {
        const editorId = textarea.id || textarea.name.replace(/[\[\]]/g, '_');
        textarea.id = editorId;
        initSimpleEditor(editorId);
    });
    
    // Content Block Ekleme
    const contentBlockContainer = document.getElementById('content-blocks-container');
    const addContentBlockBtn = document.getElementById('add-content-block');
    
    if (addContentBlockBtn && contentBlockContainer) {
        let blockCount = contentBlockContainer.querySelectorAll('.content-block').length;
        
        addContentBlockBtn.addEventListener('click', function() {
            const index = blockCount++;
            
            const newBlockHtml = `
            <div class="content-block border border-gray-200 rounded p-4 mb-4" data-index="${index}">
                <div class="flex justify-between items-center mb-3">
                    <h3 class="text-md font-medium text-gray-800">Blok #${index + 1}</h3>
                    <div class="flex items-center space-x-2">
                        <button type="button" class="text-gray-600 hover:text-gray-800" onclick="moveContentBlock(${index}, 'up')">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7" />
                            </svg>
                        </button>
                        <button type="button" class="text-gray-600 hover:text-gray-800" onclick="moveContentBlock(${index}, 'down')">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <button type="button" class="text-red-600 hover:text-red-800" onclick="removeContentBlock(${index})">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Yerleşim</label>
                        <select name="sections[content_blocks][blocks][${index}][layout]" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                            <option value="image-right">Sağda Görsel</option>
                            <option value="image-left">Solda Görsel</option>
                            <option value="full-width">Tam Genişlik</option>
                            <option value="text-only">Sadece Metin</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Blok Başlığı</label>
                        <input type="text" name="sections[content_blocks][blocks][${index}][title]" value="İçerik Başlığı" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">İçerik Metni</label>
                        <textarea name="sections[content_blocks][blocks][${index}][content]" id="block_content_${index}" rows="4" class="block-content-editor w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0"><p>Buraya içerik metni gelecek.</p></textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-medium text-gray-700 mb-1">Görsel URL</label>
                        <input type="text" name="sections[content_blocks][blocks][${index}][image]" value="" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="img/ornek.jpg">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Buton Metni</label>
                        <input type="text" name="sections[content_blocks][blocks][${index}][button_text]" value="Daha Fazla" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Buton URL</label>
                        <input type="text" name="sections[content_blocks][blocks][${index}][button_url]" value="#" class="w-full rounded-lg border border-gray-300 p-2.5 text-sm focus:border-success-300 focus:ring-0" placeholder="sayfa.php veya https://...">
                    </div>
                </div>
            </div>
            `;
            
            contentBlockContainer.insertAdjacentHTML('beforeend', newBlockHtml);
            
            // Yeni eklenen blok için editör
            const newTextarea = document.getElementById(`block_content_${index}`);
            if (newTextarea) initSimpleEditor(`block_content_${index}`);
            
            // Blok işlemleri güncelleme
            updateContentBlocks();
        });
    }
    
    // İçerik bloğunu taşıma
    window.moveContentBlock = function(index, direction) {
        const blocks = document.querySelectorAll('.content-block');
        const currentBlock = blocks[index];
        
        if (!currentBlock) return;
        
        if (direction === 'up' && index > 0) {
            const prevBlock = blocks[index - 1];
            if (prevBlock) prevBlock.before(currentBlock);
        } else if (direction === 'down' && index < blocks.length - 1) {
            const nextBlock = blocks[index + 1];
            if (nextBlock) nextBlock.after(currentBlock);
        }
        
        updateContentBlocks();
    };
    
    // İçerik bloğunu kaldırma
    window.removeContentBlock = function(index) {
        if (confirm('Bu içerik bloğunu silmek istediğinize emin misiniz?')) {
            const blocks = document.querySelectorAll('.content-block');
            const blockToRemove = blocks[index];
            
            if (blockToRemove) {
                blockToRemove.remove();
                updateContentBlocks();
            }
        }
    };
    
    // İçerik bloklarını güncelleme
    function updateContentBlocks() {
        const blocks = document.querySelectorAll('.content-block');
        
        blocks.forEach((block, newIndex) => {
            // Blok başlığını güncelle
            const heading = block.querySelector('h3');
            if (heading) heading.textContent = `Blok #${newIndex + 1}`;
            
            // Blok indeksini güncelle
            block.setAttribute('data-index', newIndex);
            
            // Butonları güncelle
            const upButton = block.querySelector('button[onclick*="moveContentBlock"][onclick*="up"]');
            const downButton = block.querySelector('button[onclick*="moveContentBlock"][onclick*="down"]');
            const removeButton = block.querySelector('button[onclick*="removeContentBlock"]');
            
            if (upButton) upButton.setAttribute('onclick', `moveContentBlock(${newIndex}, 'up')`);
            if (downButton) downButton.setAttribute('onclick', `moveContentBlock(${newIndex}, 'down')`);
            if (removeButton) removeButton.setAttribute('onclick', `removeContentBlock(${newIndex})`);
            
            // Form alanlarının isimlerini güncelle
            const inputs = block.querySelectorAll('input, select, textarea');
            const oldIndex = parseInt(block.getAttribute('data-old-index') || newIndex);
            
            inputs.forEach(input => {
                const name = input.getAttribute('name');
                if (name && name.includes('[blocks]')) {
                    const newName = name.replace(`[blocks][${oldIndex}]`, `[blocks][${newIndex}]`);
                    input.setAttribute('name', newName);
                }
            });
            
            // Eski indeksi kaydet
            block.setAttribute('data-old-index', newIndex);
        });
    }x
});
</script>

<?php include "admin_footer.php"; ?>