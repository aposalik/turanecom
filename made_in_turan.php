<!DOCTYPE html>
<html lang="tr-TR">

<head>
    <title>Turan Ecom ve Made in Turan İş Birliği | Türk Dünyası Ekonomik Entegrasyonu</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="HandheldFriendly" content="true">
    <meta name="author" content="Turan ECOM" />
    <meta name="description" content="Turan Ecom, Türk dünyasının ekonomik entegrasyonunu hedefleyen 'Made in Turan' markasının bir üyesidir. Türk Devletleri Teşkilatı (TDT) üyesi ülkeler arasındaki ekonomik iş birliğini destekliyoruz.">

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

        /* Turan bölgeleri kartları için stil */
        .turan-card {
            padding: 30px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
            background-color: #fff;
            position: relative;
            overflow: hidden;
            height: 100%;
        }
        
        .turan-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .turan-card-flag {
            position: absolute;
            top: 20px;
            right: 20px;
            width: 40px;
            height: 26px;
            border-radius: 4px;
            overflow: hidden;
        }
        
        .turan-card-flag img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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
        
        /* Hedef kartları */
        .goal-card {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 25px;
            margin-bottom: 30px;
            text-align: center;
            transition: all 0.3s ease;
            height: 100%;
        }
        
        .goal-card:hover {
            background-color: #e9f7f7;
            transform: translateY(-5px);
        }
        
        .goal-icon {
            width: 70px;
            height: 70px;
            background-color: rgba(3, 166, 166, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }
        
        .goal-icon i {
            font-size: 30px;
            color: #03A6A6;
        }
        
        /* Türk Devletleri Teşkilatı için bayraklar galeri */
        .flags-gallery {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 20px;
            margin: 40px 0;
        }
        
        .flag-item {
            text-align: center;
            width: 120px;
            transition: all 0.3s ease;
        }
        
        .flag-item:hover {
            transform: translateY(-5px);
        }
        
        .flag-img {
            width: 80px;
            height: 53px;
            border-radius: 4px;
            overflow: hidden;
            margin: 0 auto 10px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        
        .flag-img img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        
        .flag-name {
            font-size: 14px;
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
            height: 100%;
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
        
        /* Turan haritası vurgu */
        .turan-map-highlight {
            position: relative;
            padding: 60px 0;
            background-color: #f8f9fa;
            border-radius: 10px;
            margin: 60px 0;
            overflow: hidden;
        }
        
        .turan-map-highlight:before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-image: url('img/turan-map-transparent.png');
            background-position: center;
            background-repeat: no-repeat;
            background-size: contain;
            opacity: 0.05;
            z-index: 1;
        }
        
        .turan-map-content {
            position: relative;
            z-index: 2;
        }
        
        /* İş birliği süreci adımları */
        .process-steps {
            position: relative;
            padding: 0 0 0 30px;
            margin: 40px 0;
        }
        
        .process-steps:before {
            content: "";
            position: absolute;
            top: 0;
            left: 11px;
            width: 2px;
            height: 100%;
            background-color: #03A6A6;
        }
        
        .process-step {
            position: relative;
            margin-bottom: 40px;
        }
        
        .process-step:last-child {
            margin-bottom: 0;
        }
        
        .step-number {
            position: absolute;
            top: 0;
            left: -30px;
            width: 24px;
            height: 24px;
            background-color: #03A6A6;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 14px;
        }
        
        .step-content {
            padding-bottom: 20px;
        }
        
        .step-content h4 {
            margin-bottom: 10px;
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

        <!-- top panel -->
        <?php include 'header.php'; ?>
        <!-- top panel end -->

        <!-- content -->
        <div id="smooth-content">

            <!-- İş Birliği Giriş Bölümü -->
            <section style="padding-top: 120px; padding-bottom: 60px;">
                <div class="container">
                    <div class="row justify-content-between align-items-center">
                        <div class="col-xl-6 col-lg-6 mil-mb-60">
                            <h2 class="mil-mb-30">Turan Ecom ve "Made in Turan" İş Birliği</h2>
                            <div class="mil-text">
                                <p>Turan Ecom olarak, Türk dünyasının ekonomik entegrasyonunu hedefleyen <strong>"Made in Turan"</strong> markasının bir parçası olmaktan gurur duyuyoruz. Bu iş birliği, Türk Devletleri Teşkilatı (TDT) üyesi ülkeler arasındaki ticaretin artırılması ve ekonomik bağların güçlendirilmesi amacıyla oluşturulmuştur.</p>
                                <p>Bu değerli girişim, Türk dünyasındaki ülkelerin ortak ekonomik potansiyelini açığa çıkarmayı ve uluslararası pazarda güçlü bir şekilde yer almalarını sağlamayı hedeflemektedir.</p>
                            </div>
                        </div>
                        <div class="col-xl-6 col-lg-6 mil-mb-60">
                            <div class="mil-image-frame">
                                <img src="https://www.tudev.org.tr/wp-content/uploads/2024/12/large-810x540.jpg" class="responsive-image" alt="Turan Ecom ve Made in Turan İş Birliği" width="515" height="531">
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- İş Birliği Giriş Bölümü Son -->

            <!-- Made in Turan Hakkında -->
            <section style="padding-top: 60px; padding-bottom: 60px; background-color: #f8f9fa;">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-xl-6 col-lg-6 mil-mb-60">
                            <div class="mil-image-frame">
                                <img src="https://www.trtavaz.com.tr/uploads/photos/2024/04/25/c45e3445347e4ce4ae048a5a71398a1e.jpg?w=640" class="responsive-image" alt="Made in Turan Logo" width="515" height="531">
                            </div>
                        </div>
                        <div class="col-xl-6 col-lg-6 mil-mb-60">
                            <h2 class="mil-mb-30">"Made in Turan" Nedir?</h2>
                            <div class="mil-text">
                                <p>"Made in Turan", Azerbaycan'ın girişimiyle hayata geçirilen ve Türk dünyasının markalarını birleştiren ortak bir markadır. Bu girişim, TDT üyesi ülkelerin ürettikleri ürünlere ve sundukları hizmetlere olan ilgiyi artırmayı hedefler.</p>
                                <p>Azerbaycan Franchise Derneği Başkanı Camid Mövsümov'a göre, bu marka sayesinde ülkeler arasındaki ticaret hacmi artacak ve ekonomik bağlar güçlenecektir.</p>
                                <p>Made in Turan markası, şu avantajları sunmaktadır:</p>
                                <ul class="benefits-list">
                                    <li>Türk dünyası ürünlerinin uluslararası pazarda ortak bir marka altında tanıtılması</li>
                                    <li>Ülkeler arasındaki ticaret hacminin artırılması</li>
                                    <li>Ekonomik entegrasyonun güçlendirilmesi</li>
                                    <li>Ortak standartların geliştirilmesi</li>
                                    <li>Küresel pazarda rekabet gücünün artırılması</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- Made in Turan Hakkında Son -->

            <!-- Türk Devletleri Teşkilatı Üyeleri -->
        
            <!-- Turan ECOM'un Rolü ve Katkıları -->
            <section class="turan-map-highlight">
                <div class="container">
                    <div class="row">
                        <div class="col-xl-12 col-lg-12 mil-mb-60 text-center ">
                            <div class="turan-map-content">
                                <h2 class="mil-mb-30 text-center">Turan Ecom'un Rolü ve Katkıları</h2>
                                <div class="row">
                                    <div class="col-lg-8 offset-lg-2">
                                        <p class="mil-text-center mil-mb-60">Turan Ecom, "Made in Turan" markasının bir üyesi olarak, Türk devletleri arasındaki ekonomik iş birliğini desteklemekte ve bölgedeki girişimcilere kapsamlı e-ticaret çözümleri sunmaktadır. Amacımız, Türk dünyasındaki işletmelerin küresel pazarda rekabet edebilirliğini artırmak ve sürdürülebilir büyümelerine katkı sağlamaktır.</p>
                                    </div>
                                </div>
                                
                                <div class="row">
                                    <div class="col-lg-4 col-md-6 mil-mb-30">
                                        <div class="goal-card">
                                            <div class="goal-icon">
                                                <i class="fa fa-globe"></i>
                                            </div>
                                            <h4 class="mil-mb-15">Dijital Pazarlama</h4>
                                            <p>Türk dünyasındaki işletmelerin global pazarlarda tanınırlığını artıracak dijital pazarlama stratejileri geliştiriyoruz.</p>
                                        </div>
                                    </div>
                                    
                                    <div class="col-lg-4 col-md-6 mil-mb-30">
                                        <div class="goal-card">
                                            <div class="goal-icon">
                                                <i class="fa fa-shopping-cart"></i>
                                            </div>
                                            <h4 class="mil-mb-15">E-ticaret Çözümleri</h4>
                                            <p>Türk markalarının global e-ticaret pazarında etkili bir şekilde yer almasını sağlayacak entegre çözümler sunuyoruz.</p>
                                        </div>
                                    </div>
                                    
                                    <div class="col-lg-4 col-md-6 mil-mb-30">
                                        <div class="goal-card">
                                            <div class="goal-icon">
                                                <i class="fa fa-truck"></i>
                                            </div>
                                            <h4 class="mil-mb-15">Lojistik Destek</h4>
                                            <p>Türk dünyası ülkeleri arasındaki ticaret için optimize edilmiş lojistik ve tedarik zinciri çözümleri sağlıyoruz.</p>
                                        </div>
                                    </div>
                                    
                                    <div class="col-lg-4 col-md-6 mil-mb-30">
                                        <div class="goal-card">
                                            <div class="goal-icon">
                                                <i class="fa fa-graduation-cap"></i>
                                            </div>
                                            <h4 class="mil-mb-15">Eğitim ve Danışmanlık</h4>
                                            <p>Türk girişimcilere global e-ticaret konusunda eğitim ve danışmanlık hizmetleri vererek dijital dönüşümlerini destekliyoruz.</p>
                                        </div>
                                    </div>
                                    
                                    <div class="col-lg-4 col-md-6 mil-mb-30">
                                        <div class="goal-card">
                                            <div class="goal-icon">
                                                <i class="fa fa-handshake-o"></i>
                                            </div>
                                            <h4 class="mil-mb-15">İş Ağı Oluşturma</h4>
                                            <p>Türk devletleri arasında iş ağları kurarak, işletmelerin birbirleriyle ve global partnerlerle bağlantılar kurmasını sağlıyoruz.</p>
                                        </div>
                                    </div>
                                    
                                    <div class="col-lg-4 col-md-6 mil-mb-30">
                                        <div class="goal-card">
                                            <div class="goal-icon">
                                                <i class="fa fa-shield"></i>
                                            </div>
                                            <h4 class="mil-mb-15">Marka Koruması</h4>
                                            <p>Türk dünyası markalarının global pazarda korunması için fikri mülkiyet hakları konusunda destek sunuyoruz.</p>
                                        </div>
                                    </div>
                                    </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- Turan ECOM'un Rolü ve Katkıları Son -->

            <!-- Vizyon ve Misyon -->
            <section style="padding-top: 120px; padding-bottom: 60px;">
                <div class="container">
                    <div class="row">
                        <div class="col-xl-6 col-lg-6 mil-mb-30">
                            <div class="vision-mission-card">
                                <h3>Vizyonumuz</h3>
                                <p>Türk devletleri arasındaki ticari iş birliklerini güçlendirerek, bölgedeki işletmelerin uluslararası alanda tanınan ve güvenilir markalar haline gelmesine öncülük etmek.</p>
                                <p>Turan Ecom olarak hedefimiz, "Made in Turan" girişimi altında Türk dünyasının ekonomik potansiyelini açığa çıkarmak ve global pazarlarda güçlü bir konum elde etmektir.</p>
                            </div>
                        </div>
                        <div class="col-xl-6 col-lg-6 mil-mb-30">
                            <div class="vision-mission-card">
                                <h3>Misyonumuz</h3>
                                <p>Türk dünyasındaki girişimcilere, e-ticaret ve lojistik alanlarında yenilikçi ve entegre çözümler sunarak, onların küresel pazarda başarılı olmalarını sağlamak.</p>
                                <p>Bu doğrultuda, dijital dönüşüm süreçlerine rehberlik ediyor, teknolojik altyapı sağlıyor ve iş süreçlerini optimize ederek Türk devletleri arasındaki ekonomik bağları güçlendiriyoruz.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- Vizyon ve Misyon Son -->

            <!-- Made in Turan İş Birliği Süreci -->
            <section style="padding-top: 60px; padding-bottom: 60px; background-color: #f8f9fa;">
                <div class="container">
                    <div class="row align-items-center">
                        <div class="col-xl-12 col-lg-12 mil-mb-60">
                            <h2 class="mil-mb-30">Made in Turan İş Birliği Süreci</h2>
                            <div class="process-steps">
                                <div class="process-step">
                                    <div class="step-number">1</div>
                                    <div class="step-content">
                                        <h4>İşletme Analizi</h4>
                                        <p>İşletmenizin mevcut durumunu, ürünlerinizi ve hedef pazarlarınızı analiz ederiz.</p>
                                    </div>
                                </div>
                                
                                <div class="process-step">
                                    <div class="step-number">2</div>
                                    <div class="step-content">
                                        <h4>Made in Turan Standartlarına Uyum</h4>
                                        <p>Ürün ve hizmetlerinizin "Made in Turan" kalite standartlarına uygunluğunu değerlendiririz.</p>
                                    </div>
                                </div>
                                
                                <div class="process-step">
                                    <div class="step-number">3</div>
                                    <div class="step-content">
                                        <h4>Dijital Dönüşüm Stratejisi</h4>
                                        <p>İşletmeniz için özel bir dijital dönüşüm ve e-ticaret stratejisi geliştiririz.</p>
                                    </div>
                                </div>
                                
                                <div class="process-step">
                                    <div class="step-number">4</div>
                                    <div class="step-content">
                                        <h4>Teknolojik Altyapı Kurulumu</h4>
                                        <p>E-ticaret platformu, ödeme sistemleri ve lojistik entegrasyonları için gerekli altyapıyı kurarız.</p>
                                    </div>
                                </div>
                                
                                <div class="process-step">
                                    <div class="step-number">5</div>
                                    <div class="step-content">
                                        <h4>Pazarlama ve İş Geliştirme</h4>
                                        <p>Markanızın Türk dünyası ve global pazarlarda tanıtımı için pazarlama stratejileri geliştiririz.</p>
                                    </div>
                                </div>
                                
                                <div class="process-step">
                                    <div class="step-number">6</div>
                                    <div class="step-content">
                                        <h4>Sürekli Destek ve Geliştirme</h4>
                                        <p>İşletmenizin sürdürülebilir büyümesi için sürekli destek ve danışmanlık hizmeti sunarız.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                       
                    </div>
                </div>
            </section>
            <!-- Made in Turan İş Birliği Süreci Son -->

            <!-- Made in Turan ile Geleceğe Bakış -->
            <section style="padding-top: 120px; padding-bottom: 120px;">
                <div class="container">
                    <div class="row justify-content-center">
                        <div class="col-xl-8 col-lg-10">
                            <h2 class="mil-mb-30 text-center">"Made in Turan" ile Geleceğe Bakış</h2>
                            <div class="mil-text mil-mb-60">
                                <p>"Made in Turan" markası, Türk devletlerinin ortak ürünler geliştirip dünya pazarına sunmalarını teşvik eden önemli bir girişimdir. Milletvekili Vüqar Bayramov'a göre, bu marka sayesinde Türk ülkeleri ortak ürünler geliştirip dünya pazarına sunabilecek ve ekonomik gelirlerini artırabileceklerdir.</p>
                                <p class="mil-mb-30">Bu girişim, Türk dünyasının ekonomik entegrasyonunda önemli bir adım olup, şu hedeflere ulaşmayı amaçlamaktadır:</p>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mil-mb-30">
                                    <div class="goal-card">
                                        <div class="goal-icon">
                                            <i class="fa fa-balance-scale"></i>
                                        </div>
                                        <h4 class="mil-mb-15">Ticaret Hacminin Artırılması</h4>
                                        <p>Türk devletleri arasındaki ticaret hacmini önümüzdeki 5 yıl içinde %50 oranında artırmak.</p>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mil-mb-30">
                                    <div class="goal-card">
                                        <div class="goal-icon">
                                            <i class="fa fa-industry"></i>
                                        </div>
                                        <h4 class="mil-mb-15">Ortak Üretim Projeleri</h4>
                                        <p>Türk devletleri arasında stratejik sektörlerde ortak üretim ve AR-GE projelerini hayata geçirmek.</p>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mil-mb-30">
                                    <div class="goal-card">
                                        <div class="goal-icon">
                                            <i class="fa fa-certificate"></i>
                                        </div>
                                        <h4 class="mil-mb-15">Kalite Standartlarının Geliştirilmesi</h4>
                                        <p>Türk dünyası ürünleri için ortak kalite standartları oluşturarak global pazarda güven sağlamak.</p>
                                    </div>
                                </div>
                                
                                <div class="col-md-6 mil-mb-30">
                                    <div class="goal-card">
                                        <div class="goal-icon">
                                            <i class="fa fa-university"></i>
                                        </div>
                                        <h4 class="mil-mb-15">Finansal İşbirliği</h4>
                                        <p>Türk devletleri arasında ticaretin finansmanı için ortak mekanizmalar ve ödeme sistemleri geliştirmek.</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mil-text-center" style="margin-top: 60px;">
                                <p class="mil-mb-30">Turan Ecom olarak, bu vizyon doğrultusunda "Made in Turan" ile iş birliği yaparak, Türk dünyasındaki markaların uluslararası pazarda hak ettikleri yeri almaları için çalışmaya devam edeceğiz.</p>
                                <a href="contact.php" class="mil-button mil-border mil-mb-30"><span>Bizimle İletişime Geçin</span></a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
            <!-- Made in Turan ile Geleceğe Bakış Son -->

            <!-- footer -->
            <?php include 'footer.php'; ?>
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

</html>