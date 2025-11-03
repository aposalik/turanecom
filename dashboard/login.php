<?php
// Veritabanı bağlantısı
require_once '../includes/db_connect.php';
session_start();

// Zaten giriş yapılmışsa anasayfaya yönlendir
if (isset($_SESSION['user_id'])) {
    header("Location: ./");
    exit();
}

// Hata ve başarı mesajları için değişkenler
$errors = [];
$success = '';

// Register.php'den gelen başarılı kayıt mesajını kontrol et
if (isset($_GET["islem"]) && $_GET["islem"] == "basarili") {
    $success = "Kayıt işlemi başarılı! Giriş yapabilirsiniz.";
}

// Form gönderildi mi kontrolü
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['sifre'];
    $remember = isset($_POST['remember']) ? true : false;
    
    // Boş alan kontrolü
    if (empty($email)) $errors[] = "E-posta alanı boş bırakılamaz";
    if (empty($password)) $errors[] = "Şifre alanı boş bırakılamaz";
    
    if (empty($errors)) {
        // Kullanıcıyı veritabanında ara
        $query = "SELECT id, first_name, last_name, email, password, role, status, is_verified 
                 FROM users WHERE email = ? LIMIT 1";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            
            // Şifre doğrulaması
            if (password_verify($password, $user['password'])) {
                
                // Hesap aktif mi kontrol et
                if ($user['status'] == 'inactive') {
                    $errors[] = "Hesabınız henüz aktifleştirilmemiş. Lütfen e-posta adresinize gönderilen aktivasyon bağlantısını kullanın.";
                } 
                // Hesap askıya alınmış mı kontrol et
                else if ($user['status'] == 'suspended') {
                    $errors[] = "Hesabınız askıya alınmış. Lütfen destek ekibimizle iletişime geçin.";
                }
                // Hesap doğrulanmış mı kontrol et
                else if ($user['is_verified'] == 0) {
                    $errors[] = "E-posta adresinizi henüz doğrulamadınız. Lütfen e-posta kutunuzu kontrol edin.";
                }
                else {
                    // Oturum bilgilerini kaydet
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_name'] = $user['first_name'] . " " . $user['last_name'];
                    $_SESSION['user_role'] = $user['role'];
                    
                    // Son giriş zamanını güncelle
                    $update_query = "UPDATE users SET last_login = NOW() WHERE id = ?";
                    $update_stmt = $conn->prepare($update_query);
                    $update_stmt->bind_param("i", $user['id']);
                    $update_stmt->execute();
                    
                    // Beni hatırla seçeneği işaretlenmişse cookie oluştur
                    if ($remember) {
                        $selector = bin2hex(random_bytes(8));
                        $validator = bin2hex(random_bytes(32));
                        
                        // Cookie'nin son kullanma tarihi (30 gün)
                        $expires = date('Y-m-d H:i:s', time() + 30 * 24 * 60 * 60);
                        
                        // Token'ı veritabanına ekle
                        $token_query = "INSERT INTO user_tokens (user_id, selector, token, expires) 
                                        VALUES (?, ?, ?, ?)";
                        $hashed_validator = password_hash($validator, PASSWORD_DEFAULT);
                        
                        $token_stmt = $conn->prepare($token_query);
                        $token_stmt->bind_param("isss", $user['id'], $selector, $hashed_validator, $expires);
                        $token_stmt->execute();
                        
                        // Cookie'yi oluştur
                        setcookie(
                            'remember_me',
                            $selector . ':' . $validator,
                            time() + 30 * 24 * 60 * 60,  // 30 gün
                            '/',                          // site genelinde
                            '',                           // sadece bu domain
                            false,                        // secure (https gerekli değil)
                            true                          // httponly
                        );
                    }
                    
                    // Dashboard'a yönlendir
                    header("Location: ./");
                    exit();
                }
            } else {
                $errors[] = "E-posta veya şifre hatalı";
            }
        } else {
            $errors[] = "E-posta veya şifre hatalı";
        }
    }
}

// Remember me cookie kontrolü
if (!isset($_SESSION['user_id']) && isset($_COOKIE['remember_me'])) {
    list($selector, $validator) = explode(':', $_COOKIE['remember_me']);
    
    $query = "SELECT u.id, u.first_name, u.last_name, u.email, u.role, t.token 
              FROM user_tokens t 
              INNER JOIN users u ON t.user_id = u.id 
              WHERE t.selector = ? AND t.expires > NOW()";
    
    $stmt = $conn->prepare($query);
    $stmt->bind_param("s", $selector);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 1) {
        $row = $result->fetch_assoc();
        
        if (password_verify($validator, $row['token'])) {
            // Oturum bilgilerini yeniden oluştur
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_email'] = $row['email'];
            $_SESSION['user_name'] = $row['first_name'] . " " . $row['last_name'];
            $_SESSION['user_role'] = $row['role'];
            
            // Dashboard'a yönlendir
            header("Location: ./");
            exit();
        }
    }
    
    // Geçersiz cookie temizle
    setcookie('remember_me', '', time() - 3600, '/');
}
?>
<!DOCTYPE html>
<html lang="tr-TR">
  <head>
    <meta charset="UTF-8" />
    <meta
      name="viewport"
      content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0"
    />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>Giriş Yap - TuranEcom</title>
    <link rel="stylesheet" href="./assets/css/slick.css" />
    <link rel="stylesheet" href="./assets/css/aos.css" />
    <link rel="stylesheet" href="./assets/css/output.css" />
    <link rel="stylesheet" href="./assets/css/style.css" />
  </head>
  <body>
    <section class="bg-white dark:bg-darkblack-500">
      <div class="flex flex-col lg:flex-row justify-between min-h-screen">
        <!-- Sol Kısım -->
        <div class="lg:w-1/2 px-5 xl:pl-12 pt-10">
          <header>
            <a href="login.php" class="">
              <img src="turanecom-08.png"  style="width: 25%;" class="block dark:hidden" alt="Logo" />
              <img src="turanecom-08.png" class="hidden dark:block" alt="Logo" />
            </a>
          </header>
          <div class="max-w-[450px] m-auto pt-24 pb-16">
            <header class="text-center mb-8">
              <h2
                class="text-bgray-900 dark:text-white text-4xl font-semibold font-poppins mb-2"
              >
                TuranEcom'a Giriş Yap
              </h2>
              <p class="font-urbanis text-base font-medium text-bgray-600 dark:text-bgray-50">
                Amerika'da şirket açmanın en kolay ve güvenli adresi
              </p>
            </header>
            <!-- Header'dan sonra eklenecek uyarı ve bildirimler -->
<?php if (!empty($errors) || !empty($success)): ?>
<div class="mb-6 mt-2 mx-auto max-w-[450px]">
    <?php if (!empty($errors)): ?>
    <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-4 mb-4">
        <div class="flex items-start">
            <svg class="w-5 h-5 mr-2 mt-0.5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <div>
                <?php foreach ($errors as $error): ?>
                <p><?php echo htmlspecialchars($error); ?></p>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <?php if (!empty($success)): ?>
    <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-4">
        <div class="flex">
            <svg class="w-5 h-5 mr-2 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
            </svg>
            <span><?php echo htmlspecialchars($success); ?></span>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>
       
            <form  method="post">
              <div class="mb-4">
                <input
                  type="text"
                  name="email"
                  class="text-bgray-800 text-base border border-bgray-300 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white h-14 w-full focus:border-success-300 focus:ring-0 rounded-lg px-4 py-3.5 placeholder:text-bgray-500 placeholder:text-base"
                  placeholder="E-posta adresiniz"
                  required
                />
              </div>
              <div class="mb-6 relative">
                <input
                  type="password"
                  name="sifre"
                  class="text-bgray-800 text-base border border-bgray-300 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white h-14 w-full focus:border-success-300 focus:ring-0 rounded-lg px-4 py-3.5 placeholder:text-bgray-500 placeholder:text-base"
                  placeholder="Şifre"
                  required
                />
                <button type="button" class="absolute top-4 right-4 bottom-4 password-toggle">
                  <svg
                    width="22"
                    height="20"
                    viewBox="0 0 22 20"
                    fill="none"
                    xmlns="http://www.w3.org/2000/svg"
                  >
                    <path
                      d="M2 1L20 19"
                      stroke="#718096"
                      stroke-width="1.5"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                    <path
                      d="M9.58445 8.58704C9.20917 8.96205 8.99823 9.47079 8.99805 10.0013C8.99786 10.5319 9.20844 11.0408 9.58345 11.416C9.95847 11.7913 10.4672 12.0023 10.9977 12.0024C11.5283 12.0026 12.0372 11.7921 12.4125 11.417"
                      stroke="#718096"
                      stroke-width="1.5"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                    <path
                      d="M8.363 3.36506C9.22042 3.11978 10.1082 2.9969 11 3.00006C15 3.00006 18.333 5.33306 21 10.0001C20.222 11.3611 19.388 12.5241 18.497 13.4881M16.357 15.3491C14.726 16.4491 12.942 17.0001 11 17.0001C7 17.0001 3.667 14.6671 1 10.0001C2.369 7.60506 3.913 5.82506 5.632 4.65906"
                      stroke="#718096"
                      stroke-width="1.5"
                      stroke-linecap="round"
                      stroke-linejoin="round"
                    />
                  </svg>
                </button>
              </div>
              <div class="flex justify-between mb-7">
                <div class="flex items-center space-x-3">
                  <input
                    type="checkbox"
                    name="remember"
                    class="w-5 h-5 dark:bg-darkblack-500 focus:ring-transparent rounded-full border border-bgray-300 focus:accent-success-300 text-success-300"
                    id="remember"
                  />
                  <label
                    for="remember"
                    class="text-bgray-900 dark:text-white text-base font-semibold"
                    >Beni hatırla</label
                  >
                </div>
                <div>
                  <a
                    href="#"
                    data-target="#multi-step-modal"
                    class="modal-open text-success-300 font-semibold text-base underline"
                    >Şifremi Unuttum</a
                  >
                </div>
              </div>
              <button
                type="submit"
                class="py-3.5 flex items-center justify-center text-white font-bold bg-success-300 hover:bg-success-400 transition-all rounded-lg w-full"
              >
                Giriş Yap
              </button>
            </form>
            <p class="text-center text-bgray-900 dark:text-bgray-50 text-base font-medium pt-7">
              Hesabınız yok mu?
              <a href="register.php" class="font-semibold underline">Üye Ol</a>
            </p>
            <nav
              class="flex items-center justify-center flex-wrap gap-x-11 pt-24"
            >
            </nav>
            <p class="text-bgray-600 dark:text-white text-center text-sm mt-6">
              © 2025 TuranEcom. Tüm Hakları Saklıdır.
            </p>
          </div>
        </div>
        <!-- Sağ Kısım -->
        <div class="lg:w-1/2 lg:block hidden bg-[#F6FAFF] dark:bg-darkblack-600 p-20 relative">
          <ul>
            <li class="absolute top-10 left-8">
              <img src="assets/images/shapes/square.svg" alt="" />
            </li>
            <li class="absolute right-12 top-14">
              <img src="assets/images/shapes/vline.svg" alt="" />
            </li>
            <li class="absolute bottom-7 left-8">
              <img src="assets/images/shapes/dotted.svg" alt="" />
            </li>
          </ul>
          <div class="" style="
    margin-top: 100px;
">
            <img
              src="https://zib.com.ua/files/articles_photos/161924.jpg"
              alt="" style="
    border-radius: 17px;
"
            />
          </div>
          <div>
            <div class="text-center max-w-lg px-1.5 m-auto">
              <h3
                class="text-bgray-900 dark:text-white font-semibold font-popins text-4xl mb-4"
              >
              Uluslararası Şirket Kurma Hizmetlerimiz
              </h3>
              <p class="text-bgray-600 dark:text-bgray-50 text-sm font-medium">
              Ülke bazlı özel çözümlerimizle, dünyanın farklı bölgelerinde şirket kurmanın avantajlarından yararlanın.
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Şifre Sıfırlama Modal -->
    <div
      class="modal hidden fixed inset-0 z-50 overflow-y-auto flex items-center justify-center"
      id="multi-step-modal"
    >
      <div class="modal-overlay absolute inset-0 bg-gray-500 opacity-75 dark:bg-bgray-900 dark:opacity-50"></div>
      <div class="modal-content w-full max-w-lg mx-auto px-4">
        <div class="step-content step-1">
          <!-- My Content -->
          <div
            class="relative max-w-[492px] transform overflow-hidden rounded-lg bg-white dark:bg-darkblack-600 p-8 text-left transition-all"
          >
            <div class="absolute top-0 right-0 pt-5 pr-5">
              <button
                type="button"
                id="step-1-cancel"
                class="rounded-md bg-white dark:bg-darkblack-500 focus:outline-none"
              >
                <span class="sr-only">Kapat</span>
                <!-- Cross Icon -->
                <svg
                  class="stroke-darkblack-300"
                  width="24"
                  height="24"
                  viewBox="0 0 24 24"
                  fill="none"
                  xmlns="http://www.w3.org/2000/svg"
                >
                  <path
                    d="M6 6L18 18M6 18L18 6L6 18Z"
                    
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  />
                </svg>
              </button>
            </div>
            <div>
              <a href="giris.php" class="block mb-7">
                <img src="assets/images/logo/logo-color.svg" class="block dark:hidden" alt="" />
                <img src="assets/images/logo/logo-white.svg" class="hidden dark:block" alt="" />
              </a>
              <h3 class="text-2xl font-bold text-bgray-900 dark:text-white mb-3">
                Şifrenizi sıfırlayın
              </h3>
              <p class="text-base font-medium text-bgray-600 dark:text-darkblack-300 mb-7">
                Hesabınızla ilişkili e-posta adresini girin, size şifre sıfırlama bağlantısı göndereceğiz.
              </p>
              <form action="">
                <div class="mb-8">
                  <input
                    type="email"
                    class="rounded-lg bg-[#F5F5F5] dark:bg-darkblack-500 dark:text-white p-4 border-0 focus:border focus:ring-0 focus:border-success-300 w-full placeholder:font-medium text-base h-14"
                    placeholder="E-posta"
                    required
                  />
                </div>
                <a
                  href="giris.php"
                  class="block text-sm font-bold text-success-300 mb-8 underline"
                  >Giriş sayfasına dön</a
                >
                <button
                  type="button"
                  id="step-1-next"
                  class="flex w-full py-4 text-white bg-success-300 hover:bg-success-400 transition-all justify-center text-base font-medium rounded-lg"
                >
                  Devam Et
                </button>
              </form>
            </div>
          </div>
        </div>
        <!-- Step 2 -->
        <div class="step-content step-2 hidden">
          <div
            class="relative max-w-lg transform overflow-hidden rounded-lg bg-white dark:bg-darkblack-600 p-8 text-left transition-all"
          >
            <div class="absolute top-0 right-0 pt-5 pr-5">
              <button
                type="button"
                class="rounded-md bg-white dark:bg-darkblack-500 focus:outline-none"
                id="step-2-cancel"
              >
                <span class="sr-only">Kapat</span>
                <!-- Cross Icon -->
                <svg
                  width="24"
                  height="24"
                  viewBox="0 0 24 24"
                  fill="none"
                  xmlns="http://www.w3.org/2000/svg"
                >
                  <path
                    d="M6 6L18 18M6 18L18 6L6 18Z"
                    stroke="#747681"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  />
                </svg>
              </button>
            </div>
            <div>
              <a href="giris.php" class="block mb-7">
                <img src="assets/images/logo/logo-color.svg" class="block dark:hidden" alt="" />
                <img src="assets/images/logo/logo-white.svg" class="hidden dark:block" alt="" />
              </a>
              <h3 class="text-2xl font-bold text-bgray-900 dark:text-white mb-3">
                Doğrulama kodunu girin
              </h3>
              <p class="text-base font-medium text-bgray-600 dark:text-darkblack-300 mb-7">
                ornek***@mail.com adresine doğrulama kodu gönderdik
              </p>
              <form>
                <div class="flex space-x-6 mb-8">
                  <input
                    type="text"
                    class="px-5 py-3 rounded-xl text-2xl border border-transparent focus:ring-0 focus:border focus:border-success-300 font-bold text-bgray-900 bg-[#F5F5F5] dark:bg-darkblack-500 dark:text-white w-14 h-14"
                    placeholder=""
                    maxlength="1"
                  />
                  <input
                    type="text"
                    class="px-5 py-3 rounded-xl text-2xl border border-transparent focus:ring-0 focus:border focus:border-success-300 font-bold text-bgray-900 bg-[#F5F5F5] dark:bg-darkblack-500 dark:text-white w-14 h-14"
                    placeholder=""
                    maxlength="1"
                  />
                  <input
                    type="text"
                    class="px-5 py-3 rounded-xl text-2xl border border-transparent focus:ring-0 focus:border focus:border-success-300 font-bold text-bgray-900 bg-[#F5F5F5] dark:bg-darkblack-500 dark:text-white w-14 h-14"
                    placeholder=""
                    maxlength="1"
                  />
                  <input
                    type="text"
                    class="px-5 py-3 rounded-xl text-2xl border border-transparent focus:ring-0 focus:border focus:border-success-300 font-bold text-bgray-900 bg-[#F5F5F5] dark:bg-darkblack-500 dark:text-white w-14 h-14"
                    placeholder=""
                    maxlength="1"
                  />
                  <input
                    type="text"
                    class="px-5 py-3 rounded-xl text-2xl border border-transparent focus:ring-0 focus:border focus:border-success-300 font-bold text-bgray-900 bg-[#F5F5F5] dark:bg-darkblack-500 dark:text-white w-14 h-14"
                    placeholder=""
                    maxlength="1"
                  />
                </div>
                <button class="block text-sm font-bold text-success-300 mb-8">
                  Kodu tekrar gönder
                </button>
                <button
                  type="button"
                  id="step-2-next"
                  class="flex w-full py-4 text-white bg-success-300 transition-all justify-center text-base font-medium rounded-lg"
                >
                  Doğrula
                </button>
              </form>
            </div>
          </div>
        </div>
        <!-- Step 3 -->
        <div class="step-content step-3 hidden">
          <!-- Step 3 Content Here -->
          <div
            class="relative transform overflow-hidden rounded-lg bg-white dark:bg-darkblack-600 p-8 text-left transition-all"
          >
            <div class="absolute top-0 right-0 pt-5 pr-5">
              <button
                type="button"
                id="step-3-cancel"
                class="rounded-md bg-white dark:bg-darkblack-500 focus:outline-none"
              >
                <span class="sr-only">Kapat</span>
                <!-- Cross Icon -->
                <svg
                  width="24"
                  height="24"
                  viewBox="0 0 24 24"
                  fill="none"
                  xmlns="http://www.w3.org/2000/svg"
                >
                  <path
                    d="M6 6L18 18M6 18L18 6L6 18Z"
                    stroke="#747681"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  />
                </svg>
              </button>
            </div>
            <div>
              <a href="giris.php" class="block mb-7">
                <img src="assets/images/logo/logo-color.svg" class="block dark:hidden" alt="" />
                <img src="assets/images/logo/logo-white.svg" class="hidden dark:block" alt="" />
              </a>
              <h3 class="text-2xl font-bold text-bgray-900 dark:text-white mb-3">
                Yeni şifre oluştur
              </h3>
              <p class="text-base font-medium text-bgray-600 dark:text-darkblack-300 mb-7">
                Lütfen yeni bir şifre girin. Yeni şifreniz önceki şifrelerinizden farklı olmalıdır.
              </p>
              <form action="">
                <div class="mb-6 relative">
                  <input
                    type="password"
                    class="text-bgray-800 text-base border border-bgray-300 h-14 w-full 
                    focus:border focus:border-success-300 focus:ring-0 rounded-lg px-4 py-3.5 placeholder:text-bgray-500 placeholder:text-base dark:text-white dark:bg-darkblack-500 dark:border-0"
                    placeholder="Şifre"
                  />
                  <button type="button" class="absolute top-4 right-4 bottom-4 password-toggle">
                    <svg
                      width="22"
                      height="20"
                      viewBox="0 0 22 20"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path
                        d="M2 1L20 19"
                        stroke="#718096"
                        stroke-width="1.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      />
                      <path
                        d="M9.58445 8.58704C9.20917 8.96205 8.99823 9.47079 8.99805 10.0013C8.99786 10.5319 9.20844 11.0408 9.58345 11.416C9.95847 11.7913 10.4672 12.0023 10.9977 12.0024C11.5283 12.0026 12.0372 11.7921 12.4125 11.417"
                        stroke="#718096"
                        stroke-width="1.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      />
                      <path
                        d="M8.363 3.36506C9.22042 3.11978 10.1082 2.9969 11 3.00006C15 3.00006 18.333 5.33306 21 10.0001C20.222 11.3611 19.388 12.5241 18.497 13.4881M16.357 15.3491C14.726 16.4491 12.942 17.0001 11 17.0001C7 17.0001 3.667 14.6671 1 10.0001C2.369 7.60506 3.913 5.82506 5.632 4.65906"
                        stroke="#718096"
                        stroke-width="1.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      />
                    </svg>
                  </button>
                </div>
                <div class="mb-8 relative">
                  <input
                    type="password"
                    class="text-bgray-800 text-base border border-bgray-300 h-14 w-full focus:border-success-300 focus:ring-0 rounded-lg px-4 py-3.5 placeholder:text-bgray-500 placeholder:text-base dark:bg-darkblack-500 dark:border-0"
                    placeholder="Yeni şifreyi onaylayın"
                  />
                  <button type="button" class="absolute top-4 right-4 bottom-4 password-toggle">
                    <svg
                      width="22"
                      height="20"
                      viewBox="0 0 22 20"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path
                      d="M2 1L20 19"
                        stroke="#718096"
                        stroke-width="1.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      />
                      <path
                        d="M9.58445 8.58704C9.20917 8.96205 8.99823 9.47079 8.99805 10.0013C8.99786 10.5319 9.20844 11.0408 9.58345 11.416C9.95847 11.7913 10.4672 12.0023 10.9977 12.0024C11.5283 12.0026 12.0372 11.7921 12.4125 11.417"
                        stroke="#718096"
                        stroke-width="1.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      />
                      <path
                        d="M8.363 3.36506C9.22042 3.11978 10.1082 2.9969 11 3.00006C15 3.00006 18.333 5.33306 21 10.0001C20.222 11.3611 19.388 12.5241 18.497 13.4881M16.357 15.3491C14.726 16.4491 12.942 17.0001 11 17.0001C7 17.0001 3.667 14.6671 1 10.0001C2.369 7.60506 3.913 5.82506 5.632 4.65906"
                        stroke="#718096"
                        stroke-width="1.5"
                        stroke-linecap="round"
                        stroke-linejoin="round"
                      />
                    </svg>
                  </button>
                </div>
                <button
                  type="button"
                  id="step-3-next"
                  class="flex w-full py-4 text-white bg-success-300 hover:bg-success-400 transition-all justify-center text-base font-medium rounded-lg"
                >
                  Şifreyi Onayla
                </button>
              </form>
            </div>
          </div>
        </div>
        <!-- Step 4 -->
        <div class="step-content step-4 hidden">
          <div
            class="relative transform overflow-hidden rounded-lg bg-white dark:bg-darkblack-600 p-8 text-left transition-all"
          >
            <div class="absolute top-0 right-0 pt-5 pr-5">
              <button
                type="button"
                id="step-4-cancel"
                class="rounded-md bg-white dark:bg-darkblack-500 focus:outline-none"
              >
                <span class="sr-only">Kapat</span>
                <!-- Cross Icon -->
                <svg
                  width="24"
                  height="24"
                  viewBox="0 0 24 24"
                  fill="none"
                  xmlns="http://www.w3.org/2000/svg"
                >
                  <path
                    d="M6 6L18 18M6 18L18 6L6 18Z"
                    stroke="#747681"
                    stroke-width="2"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                  />
                </svg>
              </button>
            </div>
            <div class="text-center mt-4">
              <h3 class="text-2xl font-bold text-bgray-900 dark:text-white mb-3">
                Şifreniz başarıyla değiştirildi
              </h3>
              <p class="text-base font-medium text-bgray-600 dark:text-darkblack-300 mb-7">
                Artık yeni şifrenizle giriş yapabilirsiniz. Güvenliğiniz için şifrenizi kimseyle paylaşmayın.
              </p>
              <a
                href="#"
                id="step-4-cancel"
                class="flex w-full py-4 text-white bg-success-300 hover:bg-success-400 transition-all justify-center text-base font-semibold rounded-lg"
              >
                Giriş Sayfasına Dön
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!--scripts -->
    <script src="./assets/js/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    // Step 1 - E-posta doğrulama ve sıfırlama kodu gönderme
    $('#step-1-next').click(function() {
        const email = $(this).closest('form').find('input[type="email"]').val();
        
        if (!email) {
            alert('Lütfen e-posta adresinizi girin');
            return;
        }
        
        // AJAX ile e-posta gönderme isteği
        $.ajax({
            url: 'reset_password.php',
            type: 'POST',
            data: {
                action: 'send_reset_email',
                email: email
            },
            dataType: 'json',
            beforeSend: function() {
                $('#step-1-next').prop('disabled', true).text('İşlem Yapılıyor...');
            },
            success: function(response) {
                $('#step-1-next').prop('disabled', false).text('Devam Et');
                
                if (response.success) {
                    // E-posta metnini maskele (gizlilik için)
                    const maskedEmail = maskEmail(email);
                    $('.step-2 p').text(maskedEmail + ' adresine doğrulama kodu gönderdik');
                    
                    // Bir sonraki adıma geç
                    $('.step-1').addClass('hidden');
                    $('.step-2').removeClass('hidden');
                } else {
                    alert(response.message || 'Bir hata oluştu, lütfen tekrar deneyin');
                }
            },
            error: function() {
                $('#step-1-next').prop('disabled', false).text('Devam Et');
                alert('Bir hata oluştu, lütfen daha sonra tekrar deneyin');
            }
        });
    });
    
    // Step 2 - Doğrulama kodunu kontrol et
    $('#step-2-next').click(function() {
        // Tüm kodları topla
        const digit0 = $('.step-2 input').eq(0).val();
        const digit1 = $('.step-2 input').eq(1).val();
        const digit2 = $('.step-2 input').eq(2).val();
        const digit3 = $('.step-2 input').eq(3).val();
        const digit4 = $('.step-2 input').eq(4).val();
        
        if (!digit0 || !digit1 || !digit2 || !digit3 || !digit4) {
            alert('Lütfen tüm doğrulama kodunu girin');
            return;
        }
        
        // AJAX ile doğrulama kodu kontrolü
        $.ajax({
            url: 'reset_password.php',
            type: 'POST',
            data: {
                action: 'verify_code',
                digit_0: digit0,
                digit_1: digit1,
                digit_2: digit2,
                digit_3: digit3,
                digit_4: digit4
            },
            dataType: 'json',
            beforeSend: function() {
                $('#step-2-next').prop('disabled', true).text('Doğrulanıyor...');
            },
            success: function(response) {
                $('#step-2-next').prop('disabled', false).text('Doğrula');
                
                if (response.success) {
                    // Bir sonraki adıma geç
                    $('.step-2').addClass('hidden');
                    $('.step-3').removeClass('hidden');
                } else {
                    alert(response.message || 'Doğrulama kodu hatalı');
                }
            },
            error: function() {
                $('#step-2-next').prop('disabled', false).text('Doğrula');
                alert('Bir hata oluştu, lütfen daha sonra tekrar deneyin');
            }
        });
    });
    
    // Step 3 - Yeni şifre belirleme
    $('#step-3-next').click(function() {
        const password = $('.step-3 input').eq(0).val();
        const confirmPassword = $('.step-3 input').eq(1).val();
        
        if (!password) {
            alert('Lütfen yeni şifrenizi girin');
            return;
        }
        
        if (password.length < 6) {
            alert('Şifre en az 6 karakter olmalıdır');
            return;
        }
        
        if (password !== confirmPassword) {
            alert('Şifreler eşleşmiyor');
            return;
        }
        
        // AJAX ile şifre güncelleme
        $.ajax({
            url: 'reset_password.php',
            type: 'POST',
            data: {
                action: 'reset_password',
                password: password,
                confirm_password: confirmPassword
            },
            dataType: 'json',
            beforeSend: function() {
                $('#step-3-next').prop('disabled', true).text('İşlem Yapılıyor...');
            },
            success: function(response) {
                $('#step-3-next').prop('disabled', false).text('Şifreyi Onayla');
                
                if (response.success) {
                    // Son adıma geç
                    $('.step-3').addClass('hidden');
                    $('.step-4').removeClass('hidden');
                } else {
                    alert(response.message || 'Şifre değiştirme sırasında bir hata oluştu');
                }
            },
            error: function() {
                $('#step-3-next').prop('disabled', false).text('Şifreyi Onayla');
                alert('Bir hata oluştu, lütfen daha sonra tekrar deneyin');
            }
        });
    });
    
    // E-posta adresini maskele (gizlilik için)
    function maskEmail(email) {
        const parts = email.split('@');
        if (parts.length !== 2) return email;
        
        const name = parts[0];
        const domain = parts[1];
        
        const maskedName = name.substring(0, 3) + '***';
        return maskedName + '@' + domain;
    }
    
    // Kodu tekrar gönder
    $('.step-2 button:contains("Kodu tekrar gönder")').click(function(e) {
        e.preventDefault();
        $('#step-1-next').click();
    });
});
</script>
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
      // Modal işlemleri
      $(document).ready(function() {
        // Şifre göster/gizle butonları
        $('.password-toggle').click(function() {
          var input = $(this).prev('input');
          if (input.attr('type') === 'password') {
            input.attr('type', 'text');
            $(this).html(`
              <svg width="22" height="20" viewBox="0 0 22 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M11 4C14.79 4 18.17 6.13 19.82 9.5C18.17 12.87 14.79 15 11 15C7.21 15 3.83 12.87 2.18 9.5C3.83 6.13 7.21 4 11 4ZM11 2C6 2 1.73 5.11 0 9.5C1.73 13.89 6 17 11 17C16 17 20.27 13.89 22 9.5C20.27 5.11 16 2 11 2ZM11 7C12.38 7 13.5 8.12 13.5 9.5C13.5 10.88 12.38 12 11 12C9.62 12 8.5 10.88 8.5 9.5C8.5 8.12 9.62 7 11 7ZM11 5C8.52 5 6.5 7.02 6.5 9.5C6.5 11.98 8.52 14 11 14C13.48 14 15.5 11.98 15.5 9.5C15.5 7.02 13.48 5 11 5Z" fill="#718096"/>
              </svg>
            `);
          } else {
            input.attr('type', 'password');
            $(this).html(`
              <svg width="22" height="20" viewBox="0 0 22 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M2 1L20 19" stroke="#718096" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M9.58445 8.58704C9.20917 8.96205 8.99823 9.47079 8.99805 10.0013C8.99786 10.5319 9.20844 11.0408 9.58345 11.416C9.95847 11.7913 10.4672 12.0023 10.9977 12.0024C11.5283 12.0026 12.0372 11.7921 12.4125 11.417" stroke="#718096" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                <path d="M8.363 3.36506C9.22042 3.11978 10.1082 2.9969 11 3.00006C15 3.00006 18.333 5.33306 21 10.0001C20.222 11.3611 19.388 12.5241 18.497 13.4881M16.357 15.3491C14.726 16.4491 12.942 17.0001 11 17.0001C7 17.0001 3.667 14.6671 1 10.0001C2.369 7.60506 3.913 5.82506 5.632 4.65906" stroke="#718096" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            `);
          }
        });

        // Modal açma
        $('.modal-open').click(function() {
          var targetModal = $(this).data('target');
          $(targetModal).removeClass('hidden');
          // İlk adımı göster, diğerlerini gizle
          $('.step-content').addClass('hidden');
          $('.step-1').removeClass('hidden');
        });

        // Modal kapatma
        $('#step-1-cancel, #step-2-cancel, #step-3-cancel, #step-4-cancel').click(function() {
          $(this).closest('.modal').addClass('hidden');
        });

        // Adım 1'den Adım 2'ye geçiş
        $('#step-1-next').click(function() {
          $('.step-1').addClass('hidden');
          $('.step-2').removeClass('hidden');
        });

        // Adım 2'den Adım 3'e geçiş
        $('#step-2-next').click(function() {
          $('.step-2').addClass('hidden');
          $('.step-3').removeClass('hidden');
        });

        // Adım 3'ten Adım 4'e geçiş
        $('#step-3-next').click(function() {
          $('.step-3').addClass('hidden');
          $('.step-4').removeClass('hidden');
        });

        // Doğrulama kodu için otomatik odak
        $('input[maxlength="1"]').on('keyup', function() {
          if ($(this).val().length === $(this).attr('maxlength')) {
            $(this).next('input').focus();
          }
        });
      });
    </script>
  </body>
</html>