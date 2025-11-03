<?php
// Veritabanı bağlantısı
require_once 'includes/db_connect.php';

// URL'den blog yazısı slug'ını alma
$slug = isset($_GET['slug']) ? $_GET['slug'] : '';

if (empty($slug)) {
    // Slug yoksa blog ana sayfasına yönlendir
    header('Location: blog.php');
    exit();
}

// Blog yazısını getiren sorgu
$sql = "SELECT b.*, c.category_name, c.category_slug, a.name as author_name, a.avatar_url as author_avatar 
        FROM blog_posts b 
        LEFT JOIN blog_categories c ON b.category_id = c.id 
        LEFT JOIN blog_authors a ON b.author_id = a.id 
        WHERE b.slug = ?";
        
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $slug);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    // Blog yazısı bulunamadıysa 404 sayfasına yönlendir
    header('Location: 404.php');
    exit();
}

$post = $result->fetch_assoc();

// Yazının etiketlerini getir
$tags_sql = "SELECT t.tag_name, t.tag_slug 
             FROM blog_tags t 
             JOIN blog_post_tags pt ON t.id = pt.tag_id 
             WHERE pt.post_id = ?";
             
$tags_stmt = $conn->prepare($tags_sql);
$tags_stmt->bind_param("i", $post['id']);
$tags_stmt->execute();
$tags_result = $tags_stmt->get_result();

// Benzer yazıları getiren sorgu
$similar_sql = "SELECT b.id, b.title, b.slug, b.image_url, b.thumbnail_url, b.publish_date, b.read_time, c.category_name 
                FROM blog_posts b 
                LEFT JOIN blog_categories c ON b.category_id = c.id
                WHERE b.category_id = ? AND b.id != ? 
                ORDER BY b.publish_date DESC LIMIT 3";
                
$similar_stmt = $conn->prepare($similar_sql);
$similar_stmt->bind_param("ii", $post['category_id'], $post['id']);
$similar_stmt->execute();
$similar_result = $similar_stmt->get_result();

// Sayfa başlığı
$page_title = $post['title'] . " | Amerika'da Şirket Kurun";

// Tarih formatını düzenleme
$date = new DateTime($post['publish_date']);
$formatted_date = $date->format('d F Y');

// Türkçe ay isimleri için değiştirme
$tr_months = [
    'January' => 'Ocak',
    'February' => 'Şubat',
    'March' => 'Mart',
    'April' => 'Nisan',
    'May' => 'Mayıs',
    'June' => 'Haziran',
    'July' => 'Temmuz',
    'August' => 'Ağustos',
    'September' => 'Eylül',
    'October' => 'Ekim',
    'November' => 'Kasım',
    'December' => 'Aralık'
];

foreach ($tr_months as $en => $tr) {
    $formatted_date = str_replace($en, $tr, $formatted_date);
}
?>

<!DOCTYPE html>
<html lang="tr-TR">

<head>
    <title><?php echo $page_title; ?></title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="HandheldFriendly" content="true">
    <meta name="author" content="Amerika'da Şirket Kurun" />
    <meta name="description" content="<?php echo $post['meta_description']; ?>">

    <!-- SEO ve Open Graph tagları -->
    <meta property="og:title" content="<?php echo $post['title']; ?>">
    <meta property="og:description" content="<?php echo $post['meta_description']; ?>">
    <meta property="og:image" content="<?php echo $post['image_url']; ?>">
    <meta property="og:type" content="article">
    <meta property="og:url" content="https://amerikadasirket.com/blog-post.php?slug=<?php echo $post['slug']; ?>">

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

    <!-- Favicon -->
    <link rel="shortcut icon" href="turanecomicon.png" type="image/x-icon">
    <link rel="icon" href="favicon.png" type="image/x-icon">
    
    <!-- Blog İçerik Sayfası Özel CSS -->
    <style>
        .blog-content-header {
            position: relative;
            background-color: #f8f9fa;
            padding: 120px 0 40px;
            margin-bottom: 50px;
        }
        
        .blog-breadcrumb {
            display: flex;
            margin-bottom: 30px;
            font-size: 14px;
            align-items: center;
        }
        
        .blog-breadcrumb a {
            color: #777;
            transition: all 0.3s ease;
        }
        
        .blog-breadcrumb a:hover {
            color: #03A6A6;
        }
        
        .blog-breadcrumb .separator {
            margin: 0 10px;
            color: #ccc;
        }
        
        .blog-breadcrumb .current {
            color: #03A6A6;
            font-weight: 500;
        }
        
        .blog-title {
            font-size: 48px;
            line-height: 1.2;
            margin-bottom: 20px;
            font-weight: 700;
        }
        
        .blog-meta {
            display: flex;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .blog-author {
            display: flex;
            align-items: center;
            margin-right: 30px;
        }
        
        .blog-author-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 15px;
        }
        
        .blog-author-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .blog-author-name {
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .blog-date, .blog-readtime {
            color: #777;
            font-size: 14px;
            display: flex;
            align-items: center;
        }
        
        .blog-date i, .blog-readtime i {
            margin-right: 5px;
        }
        
        .blog-date {
            margin-right: 20px;
        }
        
        .blog-featured-image {
            width: 100%;
            border-radius: 15px;
            overflow: hidden;
            margin-bottom: 40px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }
        
        .blog-featured-image img {
            width: 100%;
            height: auto;
            display: block;
        }
        
        .blog-content {
            padding-bottom: 60px;
            border-bottom: 1px solid #eee;
            margin-bottom: 40px;
        }
        
        .blog-content p {
            font-size: 18px;
            line-height: 1.8;
            color: #444;
            margin-bottom: 30px;
        }
        
        .blog-content h2 {
            font-size: 36px;
            margin-top: 50px;
            margin-bottom: 25px;
            font-weight: 700;
        }
        
        .blog-content h3 {
            font-size: 28px;
            margin-top: 40px;
            margin-bottom: 20px;
            font-weight: 600;
        }
        
        .blog-content h4 {
            font-size: 22px;
            margin-top: 35px;
            margin-bottom: 15px;
            font-weight: 600;
        }
        
        .blog-content ul, .blog-content ol {
            margin-bottom: 30px;
            padding-left: 20px;
        }
        
        .blog-content li {
            font-size: 18px;
            line-height: 1.8;
            color: #444;
            margin-bottom: 15px;
        }
        
        .blog-content blockquote {
            border-left: 4px solid #03A6A6;
            padding: 20px 30px;
            background-color: #f8f9fa;
            margin: 30px 0;
            font-size: 20px;
            line-height: 1.6;
            font-style: italic;
            color: #555;
        }
        
        .blog-content img {
            max-width: 100%;
            height: auto;
            border-radius: 10px;
            margin: 30px 0;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        
        .blog-content a {
            color: #03A6A6;
            text-decoration: none;
            border-bottom: 1px solid transparent;
            transition: all 0.3s ease;
        }
        
        .blog-content a:hover {
            border-bottom-color: #03A6A6;
        }
        
        .blog-tags {
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 40px;
        }
        
        .blog-tag {
            display: inline-block;
            padding: 6px 15px;
            background-color: #f8f9fa;
            border-radius: 30px;
            color: #555;
            font-size: 14px;
            margin-right: 10px;
            margin-bottom: 10px;
            transition: all 0.3s ease;
        }
        
        .blog-tag:hover {
            background-color: #03A6A6;
            color: #fff;
        }
        
        .blog-share {
            display: flex;
            align-items: center;
            margin-bottom: 60px;
        }
        
        .blog-share-title {
            font-weight: 600;
            color: #333;
            margin-right: 20px;
        }
        
        .blog-share-buttons {
            display: flex;
        }
        
        .blog-share-button {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background-color: #f8f9fa;
            color: #555;
            margin-right: 10px;
            transition: all 0.3s ease;
        }
        
        .blog-share-button:hover {
            background-color: #03A6A6;
            color: #fff;
        }
        
        .blog-author-box {
            background-color: #f8f9fa;
            border-radius: 15px;
            padding: 40px;
            display: flex;
            flex-wrap: wrap;
            margin-bottom: 60px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
        }
        
        .blog-author-box-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            overflow: hidden;
            margin-right: 30px;
        }
        
        .blog-author-box-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .blog-author-box-content {
            flex: 1;
        }
        
        .blog-author-box-name {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .blog-author-box-bio {
            color: #555;
            line-height: 1.7;
            margin-bottom: 15px;
        }
        
        .blog-related-posts {
            margin-bottom: 80px;
        }
        
        .blog-related-title {
            font-size: 36px;
            margin-bottom: 40px;
            font-weight: 700;
        }
        
        .blog-related-card {
            background-color: #fff;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .blog-related-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        }
        
        .blog-related-image {
            width: 100%;
            height: 200px;
            overflow: hidden;
        }
        
        .blog-related-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s ease;
        }
        
        .blog-related-card:hover .blog-related-image img {
            transform: scale(1.05);
        }
        
        .blog-related-content {
            padding: 25px;
        }
        
        .blog-related-category {
            display: inline-block;
            font-size: 13px;
            color: #03A6A6;
            margin-bottom: 10px;
        }
        
        .blog-related-title {
            font-size: 20px;
            font-weight: 600;
            line-height: 1.4;
            margin-bottom: 15px;
        }
        
        .blog-related-meta {
            font-size: 14px;
            color: #777;
            display: flex;
            align-items: center;
        }
        
        .blog-related-date {
            margin-right: 15px;
        }
        
        @media screen and (max-width: 992px) {
            .blog-content-header {
                padding: 100px 0 30px;
            }
            
            .blog-title {
                font-size: 36px;
            }
            
            .blog-content h2 {
                font-size: 30px;
            }
            
            .blog-content h3 {
                font-size: 24px;
            }
            
            .blog-content p, .blog-content li {
                font-size: 16px;
            }
            
            .blog-content blockquote {
                font-size: 18px;
            }
            
            .blog-author-box {
                padding: 30px;
            }
        }
        
        @media screen and (max-width: 768px) {
            .blog-content-header {
                padding: 80px 0 20px;
            }
            
            .blog-title {
                font-size: 30px;
            }
            
            .blog-meta {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .blog-author {
                margin-right: 0;
                margin-bottom: 15px;
            }
            
            .blog-date, .blog-readtime {
                margin-bottom: 10px;
            }
            
            .blog-author-box {
                flex-direction: column;
                align-items: center;
                text-align: center;
            }
            
            .blog-author-box-avatar {
                margin-right: 0;
                margin-bottom: 20px;
            }
        }
    </style>
</head>

<body>
    <!-- wrapper -->
    <div id="smooth-wrapper" class="mil-wrapper">
        <!-- scroll progress -->
        <div class="mil-progress-track">
            <div class="mil-progress"></div>
        </div>
        <!-- scroll progress end -->

        <!-- back to top -->
        

        <!-- top panel -->
        <?php include 'header.php'; ?>
        <!-- top panel end -->

        <!-- content -->
        <div id="smooth-content">

            <!-- blog content header -->
            <div class="blog-content-header">
                <div class="container">
                    <div class="blog-breadcrumb">
                        <a href="index.php">Ana Sayfa</a>
                        <span class="separator"><i class="fas fa-chevron-right"></i></span>
                        <a href="blog.php">Blog</a>
                        <span class="separator"><i class="fas fa-chevron-right"></i></span>
                        <a href="blog.php?category=<?php echo $post['category_id']; ?>"><?php echo $post['category_name']; ?></a>
                        <span class="separator"><i class="fas fa-chevron-right"></i></span>
                        <span class="current"><?php echo $post['title']; ?></span>
                    </div>
                    
                    <h1 class="blog-title"><?php echo $post['title']; ?></h1>
                    
                    <div class="blog-meta">
                        <?php if (!empty($post['author_name'])): ?>
                        <div class="blog-author">
                            <div class="blog-author-avatar">
                                <?php if (!empty($post['author_avatar'])): ?>
                                <img src="<?php echo $post['author_avatar']; ?>" alt="<?php echo $post['author_name']; ?>">
                                <?php else: ?>
                                <img src="img/authors/default-avatar.jpg" alt="Yazar">
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="blog-author-name"><?php echo $post['author_name']; ?></div>
                            </div>
                        </div>
                        <?php endif; ?>
                        
                        <div class="blog-date">
                            <i class="far fa-calendar-alt"></i> <?php echo $formatted_date; ?>
                        </div>
                        
                        <div class="blog-readtime">
                            <i class="far fa-clock"></i> <?php echo $post['read_time']; ?> dakika okuma
                        </div>
                    </div>
                </div>
            </div>
            <!-- blog content header end -->

            <!-- blog content -->
            <div class="container">
                <!-- featured image -->
                <div class="blog-featured-image">
                    <img src="<?php echo $post['image_url']; ?>" alt="<?php echo $post['title']; ?>">
                </div>
                
                <!-- content -->
                <div class="row">
                    <div class="col-lg-1">
                        <!-- sosyal medya paylaşım butonları (sol taraf, masaüstünde) -->
                        <div class="blog-share-vertical" style="position: sticky; top: 100px; display: none;">
                            <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('https://amerikadasirket.com/blog-post.php?slug=' . $post['slug']); ?>" target="_blank" class="blog-share-button" style="margin-bottom: 10px;">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('https://amerikadasirket.com/blog-post.php?slug=' . $post['slug']); ?>&text=<?php echo urlencode($post['title']); ?>" target="_blank" class="blog-share-button" style="margin-bottom: 10px;">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode('https://amerikadasirket.com/blog-post.php?slug=' . $post['slug']); ?>&title=<?php echo urlencode($post['title']); ?>" target="_blank" class="blog-share-button" style="margin-bottom: 10px;">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                            <a href="whatsapp://send?text=<?php echo urlencode($post['title'] . ' - https://amerikadasirket.com/blog-post.php?slug=' . $post['slug']); ?>" data-action="share/whatsapp/share" class="blog-share-button">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                        </div>
                    </div>
                    
                    <div class="col-lg-8">
                        <!-- yazı içeriği -->
                        <div class="blog-content">
                            <?php echo $post['content']; ?>
                        </div>
                        
                        <!-- etiketler -->
                        <?php if ($tags_result->num_rows > 0): ?>
                        <div class="blog-tags">
                            <?php while($tag = $tags_result->fetch_assoc()): ?>
                            <a href="blog.php?tag=<?php echo $tag['tag_slug']; ?>" class="blog-tag"><?php echo $tag['tag_name']; ?></a>
                            <?php endwhile; ?>
                        </div>
                        <?php endif; ?>
                        
                        <!-- sosyal medya paylaşım butonları (mobil ve tablet için) -->
                        <div class="blog-share">
                            <div class="blog-share-title">Paylaş:</div>
                            <div class="blog-share-buttons">
                                <a href="https://www.facebook.com/sharer/sharer.php?u=<?php echo urlencode('https://amerikadasirket.com/blog-post.php?slug=' . $post['slug']); ?>" target="_blank" class="blog-share-button">
                                    <i class="fab fa-facebook-f"></i>
                                </a>
                                <a href="https://twitter.com/intent/tweet?url=<?php echo urlencode('https://amerikadasirket.com/blog-post.php?slug=' . $post['slug']); ?>&text=<?php echo urlencode($post['title']); ?>" target="_blank" class="blog-share-button">
                                    <i class="fab fa-twitter"></i>
                                </a>
                                <a href="https://www.linkedin.com/shareArticle?mini=true&url=<?php echo urlencode('https://amerikadasirket.com/blog-post.php?slug=' . $post['slug']); ?>&title=<?php echo urlencode($post['title']); ?>" target="_blank" class="blog-share-button">
                                    <i class="fab fa-linkedin-in"></i>
                                </a>
                                <a href="whatsapp://send?text=<?php echo urlencode($post['title'] . ' - https://amerikadasirket.com/blog-post.php?slug=' . $post['slug']); ?>" data-action="share/whatsapp/share" class="blog-share-button">
                                    <i class="fab fa-whatsapp"></i>
                                </a>
                            </div>
                        </div>
                        
                        <!-- yazar kutusu -->
                        <?php if (!empty($post['author_name'])): ?>
                        <div class="blog-author-box">
                            <div class="blog-author-box-avatar">
                                <?php if (!empty($post['author_avatar'])): ?>
                                <img src="<?php echo $post['author_avatar']; ?>" alt="<?php echo $post['author_name']; ?>">
                                <?php else: ?>
                                <img src="img/authors/default-avatar.jpg" alt="Yazar">
                                <?php endif; ?>
                            </div>
                            <div class="blog-author-box-content">
                                <h4 class="blog-author-box-name"><?php echo $post['author_name']; ?></h4>
                                <?php 
                                // Yazar bio bilgisi varsa göster
                                $author_bio_sql = "SELECT bio FROM blog_authors WHERE id = ?";
                                $author_bio_stmt = $conn->prepare($author_bio_sql);
                                $author_bio_stmt->bind_param("i", $post['author_id']);
                                $author_bio_stmt->execute();
                                $author_bio_result = $author_bio_stmt->get_result();
                                if ($author_bio_result->num_rows > 0) {
                                    $bio = $author_bio_result->fetch_assoc()['bio'];
                                    echo '<p class="blog-author-box-bio">' . $bio . '</p>';
                                }
                                ?>
                            </div>
                        </div>
                        <?php endif; ?>
                    </div>
                    
                    <div class="col-lg-3">
                        <!-- sidebar -->
                        <div style="position: sticky; top: 100px;">
                            <!-- içindekiler -->
                            <div class="blog-categories" style="margin-bottom: 30px;">
                                <h4>İçindekiler</h4>
                                <div class="blog-toc" id="blog-toc">
                                    <!-- JavaScript ile otomatik oluşturulacak -->
                                </div>
                            </div>
                            
                            <!-- popüler yazılar -->
                            <div class="blog-categories">
                                <h4>Popüler Yazılar</h4>
                                <?php 
                                // Popüler yazıları getiren sorgu
                                $popular_sql = "SELECT b.title, b.slug, b.image_url, b.thumbnail_url 
                                              FROM blog_posts b 
                                              ORDER BY b.read_time DESC LIMIT 3";
                                $popular_result = $conn->query($popular_sql);
                                
                                while($popular = $popular_result->fetch_assoc()): 
                                    $thumbnail = !empty($popular['thumbnail_url']) ? $popular['thumbnail_url'] : $popular['image_url'];
                                ?>
                                <a href="blog-post.php?slug=<?php echo $popular['slug']; ?>" style="display: flex; align-items: center; margin-bottom: 15px; padding-bottom: 15px; border-bottom: 1px solid #eee;">
                                    <img src="<?php echo $thumbnail; ?>" alt="<?php echo $popular['title']; ?>" style="width: 60px; height: 60px; border-radius: 10px; margin-right: 15px; object-fit: cover;">
                                    <h5 style="margin: 0; font-size: 16px; font-weight: 500; color: #333;"><?php echo $popular['title']; ?></h5>
                                </a>
                                <?php endwhile; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- blog content end -->

            <!-- related posts -->
            <?php if ($similar_result->num_rows > 0): ?>
            <div class="container">
                <div class="blog-related-posts">
                    <h3 class="blog-related-title">Benzer Yazılar</h3>
                    <div class="row">
                        <?php while($similar = $similar_result->fetch_assoc()): 
                            // Tarih formatını düzenleme
                            $date = new DateTime($similar['publish_date']);
                            $sim_formatted_date = $date->format('d F Y');
                            
                            // Türkçe ay isimleri
                            foreach ($tr_months as $en => $tr) {
                                $sim_formatted_date = str_replace($en, $tr, $sim_formatted_date);
                            }
                        ?>
                        <div class="col-md-4 col-sm-6 mil-mb-30">
                            <a href="blog-post.php?slug=<?php echo $similar['slug']; ?>" class="blog-related-card">
                                <div class="blog-related-image">
                                    <img src="<?php echo $similar['image_url']; ?>" alt="<?php echo $similar['title']; ?>">
                                </div>
                                <div class="blog-related-content">
                                    <span class="blog-related-category"><?php echo $similar['category_name']; ?></span>
                                    <h5 class="blog-related-title"><?php echo $similar['title']; ?></h5>
                                    <div class="blog-related-meta">
                                        <span class="blog-related-date"><i class="far fa-calendar-alt"></i> <?php echo $sim_formatted_date; ?></span>
                                        <span class="blog-related-readtime"><i class="far fa-clock"></i> <?php echo $similar['read_time']; ?> dk</span>
                                    </div>
                                </div>
                            </a>
                        </div>
                        <?php endwhile; ?>
                    </div></div>
            </div>
            <?php endif; ?>
            <!-- related posts end -->

            <!-- cta section -->
            <div class="mil-cta mil-p-120-90">
                <div class="container">
                    <div class="mil-out-frame mil-soft-bg mil-p-120-120">
                        <div class="row justify-content-center">
                            <div class="col-lg-8 mil-text-center">
                                <h2 class="mil-mb-60">Amerika'da Şirket Kurma Sürecinde <span class="mil-accent">Profesyonel Desteğe</span> Mi İhtiyacınız Var?</h2>
                                <div class="mil-mb-60">
                                    <p class="mil-text-lg mil-dark-soft">Uzman ekibimiz, Amerika'da şirket kurma, vergi kayıtları ve muhasebe süreçleri konusunda size yardımcı olmak için hazır.</p>
                                </div>
                                <a href="https://wa.me/908503057423" class="mil-btn mil-md mil-add-arrow">Hemen İletişime Geçin</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- cta section end -->

            <!-- footer -->
            <?php include 'footer.php'; ?>
            <!-- footer end -->

        </div>
        <!-- content end -->

    </div>
    <!-- wrapper end -->

    <!-- scripts -->
    <script src="js/jquery.min.js"></script>
    <script src="js/plugins/smooth-scroll.js"></script>
    <script src="js/plugins/swiper.min.js"></script>
    <script src="js/plugins/magnific-popup.js"></script>
    <script src="js/plugins/gsap.min.js"></script>
    <script src="js/plugins/scroll-trigger.js"></script>
    <script src="js/plugins/smooth-trigger.js"></script>
    <script src="js/plugins/scroll-smoother.js"></script>
    <script src="js/plugins/scroll-to.js"></script>
    <script src="js/plugins/axios.min.js"></script>
    <script src="js/main.js"></script>

    <!-- blog post specific scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // İçindekiler tablosunu oluştur
            const createTableOfContents = () => {
                const content = document.querySelector('.blog-content');
                if (!content) return;
                
                const headings = content.querySelectorAll('h2, h3, h4');
                if (headings.length === 0) return;
                
                const toc = document.getElementById('blog-toc');
                if (!toc) return;
                
                const tocList = document.createElement('ul');
                tocList.style.listStyle = 'none';
                tocList.style.padding = '0';
                tocList.style.margin = '0';
                
                headings.forEach((heading, index) => {
                    // Heading'e ID ekle (yoksa)
                    if (!heading.id) {
                        heading.id = `heading-${index}`;
                    }
                    
                    const listItem = document.createElement('li');
                    listItem.style.marginBottom = '10px';
                    
                    const link = document.createElement('a');
                    link.href = `#${heading.id}`;
                    link.textContent = heading.textContent;
                    link.style.color = '#333';
                    link.style.textDecoration = 'none';
                    link.style.transition = 'all 0.3s ease';
                    link.style.display = 'block';
                    link.style.padding = '5px 0 5px 15px';
                    link.style.borderLeft = '3px solid transparent';
                    
                    // Indent based on heading level
                    if (heading.tagName === 'H3') {
                        link.style.paddingLeft = '30px';
                        link.style.fontSize = '14px';
                    } else if (heading.tagName === 'H4') {
                        link.style.paddingLeft = '45px';
                        link.style.fontSize = '13px';
                    }
                    
                    link.addEventListener('mouseover', () => {
                        link.style.color = '#03A6A6';
                        link.style.borderLeftColor = '#03A6A6';
                    });
                    
                    link.addEventListener('mouseout', () => {
                        link.style.color = '#333';
                        link.style.borderLeftColor = 'transparent';
                    });
                    
                    // Aktif başlık için scroll event listener
                    window.addEventListener('scroll', () => {
                        const rect = heading.getBoundingClientRect();
                        if (rect.top <= 100 && rect.bottom >= 100) {
                            link.style.color = '#03A6A6';
                            link.style.borderLeftColor = '#03A6A6';
                            link.style.fontWeight = '600';
                        } else {
                            link.style.color = '#333';
                            link.style.borderLeftColor = 'transparent';
                            link.style.fontWeight = 'normal';
                        }
                    });
                    
                    listItem.appendChild(link);
                    tocList.appendChild(listItem);
                });
                
                toc.appendChild(tocList);
                
                // Eğer içindekiler boşsa, tüm bölümü gizle
                if (tocList.children.length === 0) {
                    document.querySelector('.blog-categories').style.display = 'none';
                }
            };
            
            // Sosyal medya paylaşım butonlarını göster/gizle
            const toggleShareButtons = () => {
                const shareVertical = document.querySelector('.blog-share-vertical');
                if (!shareVertical) return;
                
                if (window.innerWidth >= 992) {
                    shareVertical.style.display = 'block';
                } else {
                    shareVertical.style.display = 'none';
                }
            };
            
            // Blog içeriğindeki resimlere lightbox ekle
            const addLightboxToImages = () => {
                const content = document.querySelector('.blog-content');
                if (!content) return;
                
                const images = content.querySelectorAll('img');
                images.forEach(img => {
                    // Resmi bir link ile sar
                    const parent = img.parentNode;
                    if (parent.tagName !== 'A') {
                        const link = document.createElement('a');
                        link.href = img.src;
                        link.className = 'mil-lightbox';
                        
                        // Resmi kopyala ve linkin içine ekle
                        parent.insertBefore(link, img);
                        link.appendChild(img);
                    }
                });
                
                // Magnific Popup'ı başlat (eğer varsa)
                if (typeof $.fn.magnificPopup !== 'undefined') {
                    $('.mil-lightbox').magnificPopup({
                        type: 'image',
                        gallery: {
                            enabled: true
                        }
                    });
                }
            };
            
            // Tarayıcı yeniden boyutlandırma olayını dinle
            window.addEventListener('resize', toggleShareButtons);
            
            // Fonksiyonları çalıştır
            createTableOfContents();
            toggleShareButtons();
            addLightboxToImages();
        });
    </script>
</body>
</html>