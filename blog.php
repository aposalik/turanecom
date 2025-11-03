<?php
// Veritabanı bağlantısı
require_once 'includes/db_connect.php';

// Blog yazılarını getiren sorgu
$sql = "SELECT b.*, c.category_name, c.category_slug 
        FROM blog_posts b 
        LEFT JOIN blog_categories c ON b.category_id = c.id 
        ORDER BY b.publish_date DESC";
$result = $conn->query($sql);

// Sayfa başlığı
$page_title = "Blog | Amerika'da Şirket Kurun";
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

            <!-- banner -->
            <div class="mil-banner mil-banner-inner mil-dissolve">
                <div class="container">
                    <div class="row align-items-center justify-content-center">
                        <div class="col-xl-8">
                            <div class="mil-banner-text mil-text-center">
                                <div class="mil-text-m mil-mb-20">Blog</div>
                                <h1 class="mil-mb-60">Amerika'da Şirket Kurma Rehberi</h1>
                                <ul class="mil-breadcrumbs mil-center">
                                    <li><a href="index.php">Ana Sayfa</a></li>
                                    <li><a href="blog.php">Blog</a></li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- banner end -->

            <!-- blog list -->
            <div class="mil-blog-list mil-p-0-160">
                <div class="container">
                    <div class="row">
                        <?php 
                        if ($result->num_rows > 0) {
                            while($row = $result->fetch_assoc()) {
                                // Tarih formatını düzenleme
                                $date = new DateTime($row['publish_date']);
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
                        <div class="col-xl-4 col-md-6">
                            <a href="blog-post.php?slug=<?php echo $row['slug']; ?>" class="mil-blog-card mil-mb-30 mil-up">
                                <div class="mil-card-cover">
                                    <img src="<?php echo $row['image_url']; ?>" alt="<?php echo $row['title']; ?>" class="mil-scale-img" data-value-1="1" data-value-2="1.2">
                                </div>
                                <div class="mil-descr">
                                    <div class="mil-post-info mil-mb-15">
                                        <span class="mil-text-xs mil-accent"><?php echo $row['category_name']; ?></span>
                                        <span class="mil-text-xs mil-dark-soft mil-ml-10"><?php echo $formatted_date; ?></span>
                                        <span class="mil-text-xs mil-dark-soft mil-ml-10"><?php echo $row['read_time']; ?> dk okuma</span>
                                    </div>
                                    <h4><?php echo $row['title']; ?></h4>
                                </div>
                            </a>
                        </div>
                        <?php 
                            }
                        } else {
                            echo "<div class='col-12 mil-text-center'><p>Henüz blog yazısı bulunmamaktadır.</p></div>";
                        }
                        ?>
                    </div>
                    
                    <!-- Pagination (İsteğe bağlı) -->
                    <div class="mil-text-center mil-mt-30 mil-up">
                        <a href="#" class="mil-btn mil-m mil-add-arrow">Daha fazla yazı</a>
                    </div>
                </div>
            </div>
            <!-- blog list end -->

            <!-- footer -->
            <?php include 'footer.php'; ?>
            <!-- footer end -->
