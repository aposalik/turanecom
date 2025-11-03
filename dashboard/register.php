<?php
// Veritabanı bağlantısı
require_once '../includes/db_connect.php';
session_start();

// Hata mesajlarını depolamak için dizi
$errors = [];
$success = '';

// Form gönderildi mi kontrolü
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Form verilerini alma
    $ad = trim($_POST['ad']);
    $soyad = trim($_POST['soyad']);
    $email = trim($_POST['email']);
    $telefon = trim($_POST['telefon']);
    $sifre = $_POST['sifre'];
    $sifre_tekrar = $_POST['sifre_tekrar'];
    
    // Boş alan kontrolü
    if (empty($ad)) $errors[] = "Ad alanı boş bırakılamaz";
    if (empty($soyad)) $errors[] = "Soyad alanı boş bırakılamaz";
    if (empty($email)) $errors[] = "E-posta alanı boş bırakılamaz";
    if (empty($telefon)) $errors[] = "Telefon alanı boş bırakılamaz";
    if (empty($sifre)) $errors[] = "Şifre alanı boş bırakılamaz";
    
    // E-posta formatı kontrolü
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Geçerli bir e-posta adresi giriniz";
    }
    
    // Telefon formatı kontrolü (basit)
    if (!preg_match("/^[0-9]{10,11}$/", preg_replace("/\D/", "", $telefon))) {
        $errors[] = "Geçerli bir telefon numarası giriniz";
    }
    
    // Şifre eşleşme kontrolü
    if ($sifre !== $sifre_tekrar) {
        $errors[] = "Şifreler eşleşmiyor";
    }
    
    // Şifre uzunluğu kontrolü
    if (strlen($sifre) < 6) {
        $errors[] = "Şifre en az 6 karakter olmalıdır";
    }
    
    // E-posta benzersizlik kontrolü
    $email_check_query = "SELECT * FROM users WHERE email=? LIMIT 1";
    $stmt = $conn->prepare($email_check_query);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $errors[] = "Bu e-posta adresi ile daha önce kayıt yapılmış";
    }
    
    // Hata yoksa kayıt işlemini gerçekleştir
    if (empty($errors)) {
        // Şifreyi hashle
        $password_hash = password_hash($sifre, PASSWORD_DEFAULT);
        
        // Doğrulama token'ı oluştur
        $verification_token = bin2hex(random_bytes(32));
        
        // Kullanıcıyı veritabanına ekle
        $query = "INSERT INTO users (first_name, last_name, email, phone, password, verification_token, role, status) 
                 VALUES (?, ?, ?, ?, ?, ?, 'customer', 'active')";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("ssssss", $ad, $soyad, $email, $telefon, $password_hash, $verification_token);
        
        if ($stmt->execute()) {
            // Doğrulama e-postası gönder
            $verification_link = "https://yourwebsite.com/verify.php?token=" . $verification_token;
            
            // Email gönderme işlemi burada yapılır (PHPMailer vb. kullanılabilir)
            // ...
            
            // Başarılı mesajı
            $success = "Kayıt işlemi başarılı! E-posta adresinize doğrulama bağlantısı gönderildi.";
            
            // Form verilerini temizle
            $ad = $soyad = $email = $telefon = "";
        } else {
            $errors[] = "Kayıt oluşturulurken bir hata oluştu: " . $stmt->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="tr">
  <head>
    <meta charset="UTF-8" />
    <meta
      name="viewport"
      content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0"
    />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>Üye Ol - TuranEcom</title>
    <link rel="stylesheet" href="./assets/css/slick.css" />
    <link rel="stylesheet" href="./assets/css/aos.css" />
    <link rel="stylesheet" href="./assets/css/output.css" />
    <link rel="stylesheet" href="./assets/css/style.css" />
    <link rel="icon" href="favicon.png" type="image/x-icon">
    <link rel="shortcut icon" href="turanecomicon.png" type="image/x-icon">
  </head>
  <body>
    <section class="bg-white dark:bg-darkblack-500">
      <div class="flex flex-col lg:flex-row justify-between min-h-screen">
        <!-- Sol Kısım -->
        <div class="lg:w-1/2 px-5 xl:pl-12 pt-10">
          <header>
            <a href="index.html" class="">
            <img src="turanecom-08.png" style="width: 25%;" class="block dark:hidden" alt="Logo" />
            <img src="../img/turanecom-08.png" style="width: 20%;" class="hidden dark:block" alt="Logo" />
            </a>
          </header>
          <div class="max-w-[450px] m-auto pt-20 pb-16">
            <header class="text-center mb-8">
              <h2
                class="text-bgray-900 dark:text-white text-4xl font-semibold font-poppins mb-2"
              >
                Hemen Üye Ol
              </h2>
              <p class="font-urbanis text-base font-medium text-bgray-600 dark:text-bgray-50">
                Fırsatlar sizi bekliyor
              </p>
            </header>
            
            <!-- Hata ve Başarı mesajları için HTML kodu -->
<!-- Formun üstüne eklenecek -->
            <?php if (!empty($errors) || !empty($success)): ?>
            <div class="mb-6 mt-2 mx-auto max-w-[450px]">
                <?php if (!empty($errors)): ?>
                <div class="bg-red-50 border border-red-200 text-red-800 rounded-lg p-4 mb-4" style="
                background-color: indianred;
                color: white;
            ">
                    <div class="flex items-start">
                        <svg class="w-5 h-5 mr-2 mt-0.5 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <div>
                            <h3 class="font-semibold">Lütfen aşağıdaki hataları düzeltin:</h3>
                            <ul class="mt-1.5 ml-4 list-disc list-inside text-sm">
                                <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
                
                <?php if (!empty($success)): ?>
                <div class="bg-green-50 border border-green-200 text-green-800 rounded-lg p-4" style="
                background-color: darkseagreen;
                color: white;
            ">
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
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                <div>
                  <input
                    type="text"
                    name="ad"
                    value="<?php echo isset($ad) ? htmlspecialchars($ad) : ''; ?>"
                    class="text-bgray-800 text-base border border-bgray-300 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white h-14 w-full focus:border-success-300 focus:ring-0 rounded-lg px-4 py-3.5 placeholder:text-bgray-500 placeholder:text-base"
                    placeholder="Ad"
                    required
                  />
                </div>
                <div>
                  <input
                    type="text"
                    name="soyad"
                    value="<?php echo isset($soyad) ? htmlspecialchars($soyad) : ''; ?>"

                    class="text-bgray-800 text-base border border-bgray-300 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white h-14 w-full focus:border-success-300 focus:ring-0 rounded-lg px-4 py-3.5 placeholder:text-bgray-500 placeholder:text-base"
                    placeholder="Soyad"
                    required
                  />
                </div>
              </div>
              
              <div class="mb-4">
                <input
                  type="email"
                  value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>"

                  name="email"
                  class="text-bgray-800 text-base border border-bgray-300 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white h-14 w-full focus:border-success-300 focus:ring-0 rounded-lg px-4 py-3.5 placeholder:text-bgray-500 placeholder:text-base"
                  placeholder="E-posta"
                  required
                />
              </div>
              
              <div class="mb-4">
      <!-- Telefon alanı için yeni kod - yan yana görünüm -->
<div>
  <label for="telefon_display" class="block text-sm font-medium text-bgray-600 dark:text-bgray-50 mb-1.5">
    Telefon Numaranız
  </label>
  <div class="flex">
    <div class="relative">
      <button type="button" id="country-selector" class="flex items-center justify-between h-12 px-3 text-left border border-r-0 border-bgray-300 dark:border-darkblack-400 rounded-l-lg dark:bg-darkblack-500 focus:outline-none">
        <div class="flex items-center">
          <img id="selected-flag" src="https://flagcdn.com/w20/tr.png" alt="TR" class="w-5 h-auto mr-2">
          <span id="selected-code" class="text-bgray-800 dark:text-white">+90</span>
        </div>
        <svg class="w-4 h-4 text-bgray-500 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
        </svg>
      </button>
      <div id="country-dropdown" class="absolute z-10 hidden w-64 mt-1 bg-white border border-bgray-300 rounded-lg shadow-lg dark:bg-darkblack-500 dark:border-darkblack-400" style="max-height: 250px;">
        <div class="p-2 sticky top-0 bg-white dark:bg-darkblack-500 border-b border-bgray-300 dark:border-darkblack-400">
          <input type="text" id="country-search" class="w-full px-3 py-2 text-sm border border-bgray-300 rounded-lg dark:border-darkblack-400 dark:bg-darkblack-600 dark:text-white focus:outline-none focus:border-success-300" placeholder="Ülke ara...">
        </div>
        <div class="overflow-y-auto" style="max-height: 200px;">
          <ul id="country-list" class="py-1">
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+90" data-country="tr">
              <img src="https://flagcdn.com/w20/tr.png" alt="TR" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Türkiye (+90)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+1" data-country="us">
              <img src="https://flagcdn.com/w20/us.png" alt="US" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">ABD (+1)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+49" data-country="de">
              <img src="https://flagcdn.com/w20/de.png" alt="DE" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Almanya (+49)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+61" data-country="au">
              <img src="https://flagcdn.com/w20/au.png" alt="AU" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Avustralya (+61)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+43" data-country="at">
              <img src="https://flagcdn.com/w20/at.png" alt="AT" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Avusturya (+43)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+994" data-country="az">
              <img src="https://flagcdn.com/w20/az.png" alt="AZ" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Azerbaycan (+994)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+32" data-country="be">
              <img src="https://flagcdn.com/w20/be.png" alt="BE" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Belçika (+32)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+44" data-country="gb">
              <img src="https://flagcdn.com/w20/gb.png" alt="GB" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Birleşik Krallık (+44)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+55" data-country="br">
              <img src="https://flagcdn.com/w20/br.png" alt="BR" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Brezilya (+55)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+1" data-country="ca">
              <img src="https://flagcdn.com/w20/ca.png" alt="CA" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Kanada (+1)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+86" data-country="cn">
              <img src="https://flagcdn.com/w20/cn.png" alt="CN" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Çin (+86)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+357" data-country="cy">
              <img src="https://flagcdn.com/w20/cy.png" alt="CY" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Kıbrıs (+357)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+45" data-country="dk">
              <img src="https://flagcdn.com/w20/dk.png" alt="DK" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Danimarka (+45)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+358" data-country="fi">
              <img src="https://flagcdn.com/w20/fi.png" alt="FI" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Finlandiya (+358)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+33" data-country="fr">
              <img src="https://flagcdn.com/w20/fr.png" alt="FR" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Fransa (+33)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+30" data-country="gr">
              <img src="https://flagcdn.com/w20/gr.png" alt="GR" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Yunanistan (+30)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+36" data-country="hu">
              <img src="https://flagcdn.com/w20/hu.png" alt="HU" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Macaristan (+36)</span>
            </li>
            <li class="country-item flex items-center px-3 py-2 cursor-pointer hover:bg-bgray-100 dark:hover:bg-darkblack-600" data-code="+91" data-country="in">
              <img src="https://flagcdn.com/w20/in.png" alt="IN" class="w-5 h-auto mr-2">
              <span class="text-bgray-800 dark:text-white">Hindistan (+91)</span>
            </li>
          </ul>
        </div>
      </div>
    </div>
    <input
      type="tel"
      id="telefon_display"
      class="text-bgray-800 text-base border border-l-0 border-bgray-300 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white h-12 flex-1 focus:border-success-300 focus:ring-0 rounded-r-lg px-4 py-3 placeholder:text-bgray-500 placeholder:text-base"
      placeholder="5XX XXX XX XX"
      value="<?php echo isset($telefon) ? preg_replace('/^\+\d+\s*/', '', htmlspecialchars($telefon)) : ''; ?>"
    />
    
    <!-- Gerçek form alanı (gizli) -->
    <input 
      type="hidden" 
      id="telefon" 
      name="telefon" 
      value="<?php echo isset($telefon) ? htmlspecialchars($telefon) : ''; ?>"
    />
  </div>
</div>

<!-- Telefon alanı için JavaScript -->
<script>
  document.addEventListener('DOMContentLoaded', function() {
    const countrySelector = document.getElementById('country-selector');
    const countryDropdown = document.getElementById('country-dropdown');
    const countryList = document.getElementById('country-list');
    const countryItems = document.querySelectorAll('.country-item');
    const countrySearch = document.getElementById('country-search');
    const selectedFlag = document.getElementById('selected-flag');
    const selectedCode = document.getElementById('selected-code');
    const phoneInput = document.getElementById('telefon_display');
    const hiddenPhoneInput = document.getElementById('telefon');
    
    // Sayfa dışına tıklandığında dropdown'ı kapat
    document.addEventListener('click', function(e) {
      if (!countrySelector.contains(e.target) && !countryDropdown.contains(e.target)) {
        countryDropdown.classList.add('hidden');
      }
    });
    
    // Dropdown'ı aç/kapat
    countrySelector.addEventListener('click', function() {
      countryDropdown.classList.toggle('hidden');
      if (!countryDropdown.classList.contains('hidden')) {
        countrySearch.focus();
      }
    });
    
    // Ülke arama
    countrySearch.addEventListener('input', function() {
      const searchText = this.value.toLowerCase();
      document.querySelectorAll('.country-item').forEach(item => {
        const text = item.textContent.toLowerCase();
        if (text.includes(searchText)) {
          item.style.display = '';
        } else {
          item.style.display = 'none';
        }
      });
    });
    
    // Ülke seçimi
    countryItems.forEach(item => {
      item.addEventListener('click', function() {
        const code = this.getAttribute('data-code');
        const country = this.getAttribute('data-country');
        selectedFlag.src = `https://flagcdn.com/w20/${country}.png`;
        selectedFlag.alt = country.toUpperCase();
        selectedCode.textContent = code;
        
        // Drop-down'ı kapat
        countryDropdown.classList.add('hidden');
        
        // Gizli input değerini güncelle
        updatePhoneValue();
      });
    });
    
    // Telefon numarası formatı
    phoneInput.addEventListener('input', function(e) {
      let input = e.target.value.replace(/\D/g, '');
      
      // Türk telefon numarası formatı için (5XX XXX XX XX)
      if (input.length > 0) {
        if (input.length <= 10) {
          // 5XX XXX XX XX formatı
          if (input.length > 3) input = input.substring(0, 3) + ' ' + input.substring(3);
          if (input.length > 7) input = input.substring(0, 7) + ' ' + input.substring(7);
          if (input.length > 9) input = input.substring(0, 9) + ' ' + input.substring(9);
        }
      }
      
      e.target.value = input;
      updatePhoneValue();
    });
    
    // Gizli input değerini güncelle
    function updatePhoneValue() {
      const code = selectedCode.textContent;
      const number = phoneInput.value;
      hiddenPhoneInput.value = `${code} ${number}`.trim();
    }
    
    // Sayfa yüklendiğinde mevcut telefon numarasını kontrol et
    if (hiddenPhoneInput.value) {
      const matches = hiddenPhoneInput.value.match(/^\+(\d+)\s*(.*)/);
      if (matches) {
        const code = '+' + matches[1];
        const number = matches[2];
        
        // Ülke kodunu seç
        const countryItem = document.querySelector(`.country-item[data-code="${code}"]`);
        if (countryItem) {
          const country = countryItem.getAttribute('data-country');
          selectedFlag.src = `https://flagcdn.com/w20/${country}.png`;
          selectedFlag.alt = country.toUpperCase();
          selectedCode.textContent = code;
        }
        
        // Telefon numarasını ayarla
        phoneInput.value = number;
      }
    }
  });
</script>
              </div>
              
              <div class="mb-4 relative">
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
              
              <div class="mb-4 relative">
                <input
                  type="password"
                  name="sifre_tekrar"
                  class="text-bgray-800 text-base border border-bgray-300 dark:border-darkblack-400 dark:bg-darkblack-500 dark:text-white h-14 w-full focus:border-success-300 focus:ring-0 rounded-lg px-4 py-3.5 placeholder:text-bgray-500 placeholder:text-base"
                  placeholder="Şifre Tekrar"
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
              
              <div class="flex items-center space-x-3 mb-7">
                <input
                  type="checkbox"
                  name="kosul_kabul"
                  class="w-5 h-5 dark:bg-darkblack-500 focus:ring-transparent rounded-full border border-bgray-300 focus:accent-success-300 text-success-300"
                  id="kosul_kabul"
                  required
                />
                <label
                  for="kosul_kabul"
                  class="text-bgray-900 dark:text-white text-base"
                  ><span class="font-medium">Kullanım koşullarını</span> ve <span class="font-medium">gizlilik politikasını</span> okudum ve kabul ediyorum.</label
                >
              </div>
              
              <button
                type="submit"
                class="py-3.5 flex items-center justify-center text-white font-bold bg-success-300 hover:bg-success-400 transition-all rounded-lg w-full"
              >
                Hesap Oluştur
              </button>
            </form>
            <p class="text-center text-bgray-900 dark:text-bgray-50 text-base font-medium pt-7">
              Zaten bir hesabınız var mı?
              <a href="login.php" class="font-semibold underline">Giriş Yap</a>
            </p>
            <nav
              class="flex items-center justify-center flex-wrap gap-x-11 pt-24"
            >
       
            </nav>
            <p class="text-bgray-600 dark:text-white text-center text-sm mt-6">
              2025 TuranEcom. Tüm Hakları Saklıdır.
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


    <!--scripts -->
    <script src="./assets/js/jquery-3.6.0.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const registerForm = document.querySelector('form');
    const emailInput = document.querySelector('input[name="email"]');
    const telefonInput = document.querySelector('input[name="telefon"]');
    const sifreInput = document.querySelector('input[name="sifre"]');
    const sifreTekrarInput = document.querySelector('input[name="sifre_tekrar"]');
    
    // Telefon numarası formatı
    telefonInput.addEventListener('input', function(e) {
        let input = e.target.value.replace(/\D/g, '');
        if (input.length > 0) {
            if (input.length <= 10) {
                // 5XX XXX XX XX formatı
                if (input.length > 3) input = input.substring(0, 3) + ' ' + input.substring(3);
                if (input.length > 7) input = input.substring(0, 7) + ' ' + input.substring(7);
                if (input.length > 9) input = input.substring(0, 9) + ' ' + input.substring(9);
            }
        }
        e.target.value = input;
    });
    
    // Form gönderilmeden önce doğrulama
    registerForm.addEventListener('submit', function(e) {
        let hasError = false;
        let errorMsg = '';
        
        // E-posta doğrulama
        const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailPattern.test(emailInput.value)) {
            errorMsg += '• Geçerli bir e-posta adresi giriniz\n';
            hasError = true;
        }
        
        // Telefon doğrulama
        const phoneDigits = telefonInput.value.replace(/\D/g, '');
        if (phoneDigits.length < 10) {
            errorMsg += '• Geçerli bir telefon numarası giriniz\n';
            hasError = true;
        }
        
        // Şifre uzunluk kontrolü
        if (sifreInput.value.length < 6) {
            errorMsg += '• Şifre en az 6 karakter olmalıdır\n';
            hasError = true;
        }
        
        // Şifre eşleşme kontrolü
        if (sifreInput.value !== sifreTekrarInput.value) {
            errorMsg += '• Şifreler eşleşmiyor\n';
            hasError = true;
        }
        
        // Hata varsa formu durdur ve uyarı göster
        if (hasError) {
            e.preventDefault();
            alert('Lütfen aşağıdaki hataları düzeltin:\n' + errorMsg);
        }
    });
    
    // Şifre göster/gizle butonlarını yeniden düzenle
    document.querySelectorAll('.password-toggle').forEach(function(button) {
        button.addEventListener('click', function() {
            const input = this.previousElementSibling;
            const type = input.getAttribute('type') === 'password' ? 'text' : 'password';
            input.setAttribute('type', type);
            
            // İkon değiştirme
            if (type === 'text') {
                this.innerHTML = `
                    <svg width="22" height="20" viewBox="0 0 22 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M11 4C14.79 4 18.17 6.13 19.82 9.5C18.17 12.87 14.79 15 11 15C7.21 15 3.83 12.87 2.18 9.5C3.83 6.13 7.21 4 11 4ZM11 2C6 2 1.73 5.11 0 9.5C1.73 13.89 6 17 11 17C16 17 20.27 13.89 22 9.5C20.27 5.11 16 2 11 2ZM11 7C12.38 7 13.5 8.12 13.5 9.5C13.5 10.88 12.38 12 11 12C9.62 12 8.5 10.88 8.5 9.5C8.5 8.12 9.62 7 11 7ZM11 5C8.52 5 6.5 7.02 6.5 9.5C6.5 11.98 8.52 14 11 14C13.48 14 15.5 11.98 15.5 9.5C15.5 7.02 13.48 5 11 5Z" fill="#718096"/>
                    </svg>
                `;
            } else {
                this.innerHTML = `
                    <svg width="22" height="20" viewBox="0 0 22 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M2 1L20 19" stroke="#718096" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M9.58445 8.58704C9.20917 8.96205 8.99823 9.47079 8.99805 10.0013C8.99786 10.5319 9.20844 11.0408 9.58345 11.416C9.95847 11.7913 10.4672 12.0023 10.9977 12.0024C11.5283 12.0026 12.0372 11.7921 12.4125 11.417" stroke="#718096" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                        <path d="M8.363 3.36506C9.22042 3.11978 10.1082 2.9969 11 3.00006C15 3.00006 18.333 5.33306 21 10.0001C20.222 11.3611 19.388 12.5241 18.497 13.4881M16.357 15.3491C14.726 16.4491 12.942 17.0001 11 17.0001C7 17.0001 3.667 14.6671 1 10.0001C2.369 7.60506 3.913 5.82506 5.632 4.65906" stroke="#718096" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                `;
            }
        });
    });
});
</script>
    <script>
      AOS.init();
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