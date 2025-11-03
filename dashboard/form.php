<!-- Stil ve Script Etiketleri Eklemeleri (head veya form.php dosyasının başına) -->
<style>
  /* Modern Form Stilleri buraya gömülecek */
  @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');
  
  .uscompany-form-container {
    font-family: 'Inter', sans-serif;
  }
  
  /* Diğer CSS dosyadan buraya dahil edilecek */
</style>

<?php
// Fiyat bilgilerini yükle
require_once 'pricing.php';


// Form.php dosyasının başında, diğer veritabanı sorgularından sonra
// Kullanıcının referans bilgisini kontrol et
$user_id = $_SESSION['user_id'];
$referralQuery = "SELECT r.*, u.first_name, u.last_name 
                  FROM referrals r 
                  JOIN referral_codes rc ON r.code_used = rc.code
                  JOIN users u ON rc.user_id = u.id
                  WHERE r.referred_id = ? AND r.status != 'cancelled' LIMIT 1";
$referralStmt = $conn->prepare($referralQuery);
$referralStmt->bind_param("i", $user_id);
$referralStmt->execute();
$referralResult = $referralStmt->get_result();
$hasReferral = $referralResult->num_rows > 0;
$referralInfo = $hasReferral ? $referralResult->fetch_assoc() : null;


?>

<!-- Form Yapısı (form.php dosyasını tamamen değiştirin) -->
<div class="uscompany-form-container w-full bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden">
  <!-- Form Başlık ve Adım Göstergeleri -->
  <div class="uscompany-header p-6 border-b border-gray-100">
    <div class="flex flex-wrap items-center justify-between mb-8">
      <h2 class="text-2xl font-bold text-gray-800">Amerika'da Şirket Kurma</h2>
      <div class="text-sm font-medium text-gray-600 bg-gray-100 px-4 py-2 rounded-full">Adım <span id="uscompany-current-step" class="font-bold">1</span>/5</div>
    </div>
    
    <!-- Adım Göstergeleri -->
    <div class="uscompany-steps flex items-center justify-between relative">
      <!-- İlerleme Çubuğu -->
      <div class="uscompany-progress-bar absolute top-1/2 -translate-y-1/2 left-0 w-full h-1 bg-gray-200">
        <div class="uscompany-progress h-full bg-black transition-all duration-300" style="width: 0%"></div>
      </div>
      
      <!-- Adım 1 -->
      <div class="uscompany-step relative z-10 text-center" data-step="1">
        <div class="uscompany-step-circle w-10 h-10 rounded-full bg-black text-white flex items-center justify-center mx-auto mb-2 transition-all duration-300">
          <span class="uscompany-step-number">1</span>
          <svg class="uscompany-step-check w-5 h-5 hidden" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
          </svg>
        </div>
        <p class="text-xs font-medium text-black transition-colors duration-300">Kişisel Bilgiler</p>
      </div>
      
      <!-- Diğer adımlar (aynı yapı tekrarlanacak) -->
      <!-- Adım 2 -->
      <div class="uscompany-step relative z-10 text-center" data-step="2">
        <div class="uscompany-step-circle w-10 h-10 rounded-full bg-gray-200 text-gray-600 flex items-center justify-center mx-auto mb-2 transition-all duration-300">
          <span class="uscompany-step-number">2</span>
          <svg class="uscompany-step-check w-5 h-5 hidden" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
          </svg>
        </div>
        <p class="text-xs font-medium text-gray-500 transition-colors duration-300">Şirket Tipi</p>
      </div>
      
      <!-- Adım 3 -->
      <div class="uscompany-step relative z-10 text-center" data-step="3">
        <div class="uscompany-step-circle w-10 h-10 rounded-full bg-gray-200 text-gray-600 flex items-center justify-center mx-auto mb-2 transition-all duration-300">
          <span class="uscompany-step-number">3</span>
          <svg class="uscompany-step-check w-5 h-5 hidden" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
          </svg>
        </div>
        <p class="text-xs font-medium text-gray-500 transition-colors duration-300">Şirket Bilgileri</p>
      </div>
      
      <!-- Adım 4 -->
      <div class="uscompany-step relative z-10 text-center" data-step="4">
        <div class="uscompany-step-circle w-10 h-10 rounded-full bg-gray-200 text-gray-600 flex items-center justify-center mx-auto mb-2 transition-all duration-300">
          <span class="uscompany-step-number">4</span>
          <svg class="uscompany-step-check w-5 h-5 hidden" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
          </svg>
        </div>
        <p class="text-xs font-medium text-gray-500 transition-colors duration-300">Temel Hizmetler</p>
      </div>
      
      <!-- Adım 5 -->
      <div class="uscompany-step relative z-10 text-center" data-step="5">
        <div class="uscompany-step-circle w-10 h-10 rounded-full bg-gray-200 text-gray-600 flex items-center justify-center mx-auto mb-2 transition-all duration-300">
          <span class="uscompany-step-number">5</span>
          <svg class="uscompany-step-check w-5 h-5 hidden" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
          </svg>
        </div>
        <p class="text-xs font-medium text-gray-500 transition-colors duration-300">Onay ve Ödeme</p>
      </div>
    </div>
  </div>
  
  <!-- Form Adımları -->
  <!-- Adım 1: Kişisel Bilgiler -->
  <div class="uscompany-step-content active p-6" id="uscompany-step-1">
    <div class="mb-8">
      <h3 class="text-xl font-bold text-gray-800 mb-2">Kişisel bilgilerinizi girin</h3>
      <p class="text-sm text-gray-600">Şirketiniz hakkında bilgilendirme amaçlı iletişim kanalı olarak kullanılacak telefon numaranızı ve hizmet alabilmeniz için gerekli bilgilerinizi paylaşın.</p>
    </div>
    
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
      <!-- Ad -->
      <div class="uscompany-form-group">
        <label for="uscompany-first-name" class="block text-sm font-medium text-gray-700 mb-2">Ad</label>
        <input type="text" id="uscompany-first-name" name="first_name" class="w-full h-12 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all" placeholder="Adınız" required>
      </div>
      
      <!-- Soyad -->
      <div class="uscompany-form-group">
        <label for="uscompany-last-name" class="block text-sm font-medium text-gray-700 mb-2">Soyad</label>
        <input type="text" id="uscompany-last-name" name="last_name" class="w-full h-12 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all" placeholder="Soyadınız" required>
      </div>
      
      <!-- Telefon -->
      <div class="uscompany-form-group">
  <label for="uscompany-phone-input-new" class="block text-sm font-medium text-gray-700 mb-2">Telefon Numarası</label>
  <div class="flex">
    <!-- Bayraklı alan kodu -->
    <div>
      <select id="country-code" class="bg-white text-sm text-gray-700 focus:outline-none" style="width: 114px;">
        <option value="+90" data-country="tr">🇹🇷 +90</option>
        <option value="+994" data-country="az">🇦🇿 +994</option>
        <option value="+993" data-country="tm">🇹🇲 +993</option>
        <option value="+996" data-country="kg">🇰🇬 +996</option>
        <option value="+7" data-country="kz">🇰🇿 +7</option>
        <option value="+998" data-country="uz">🇺🇿 +998</option>
        <option value="+1" data-country="us">🇺🇸 +1</option>
        <option value="+49" data-country="de">🇩🇪 +49</option>
        <option value="+44" data-country="gb">🇬🇧 +44</option>
        <option value="+33" data-country="fr">🇫🇷 +33</option>
        <option value="+39" data-country="it">🇮🇹 +39</option>
        <option value="+34" data-country="es">🇪🇸 +34</option>
        <option value="+31" data-country="nl">🇳🇱 +31</option>
        <option value="+32" data-country="be">🇧🇪 +32</option>
        <option value="+43" data-country="at">🇦🇹 +43</option>
        <option value="+41" data-country="ch">🇨🇭 +41</option>
        <option value="+46" data-country="se">🇸🇪 +46</option>
        <option value="+45" data-country="dk">🇩🇰 +45</option>
        <option value="+47" data-country="no">🇳🇴 +47</option>
        <option value="+358" data-country="fi">🇫🇮 +358</option>
        <option value="+30" data-country="gr">🇬🇷 +30</option>
        <option value="+48" data-country="pl">🇵🇱 +48</option>
        <option value="+36" data-country="hu">🇭🇺 +36</option>
        <option value="+420" data-country="cz">🇨🇿 +420</option>
        <option value="+7" data-country="ru">🇷🇺 +7</option>
        <option value="+86" data-country="cn">🇨🇳 +86</option>
        <option value="+81" data-country="jp">🇯🇵 +81</option>
        <option value="+82" data-country="kr">🇰🇷 +82</option>
        <option value="+91" data-country="in">🇮🇳 +91</option>
        <option value="+92" data-country="pk">🇵🇰 +92</option>
        <option value="+966" data-country="sa">🇸🇦 +966</option>
        <option value="+971" data-country="ae">🇦🇪 +971</option>
        <option value="+972" data-country="il">🇮🇱 +972</option>
        <option value="+20" data-country="eg">🇪🇬 +20</option>
        <option value="+27" data-country="za">🇿🇦 +27</option>
        <option value="+55" data-country="br">🇧🇷 +55</option>
        <option value="+52" data-country="mx">🇲🇽 +52</option>
        <option value="+1" data-country="ca">🇨🇦 +1</option>
        <option value="+61" data-country="au">🇦🇺 +61</option>
        <option value="+64" data-country="nz">🇳🇿 +64</option>
      </select>
    </div>

    <!-- Kullanıcının sadece numara gireceği input -->
    <input
      type="tel"
      id="uscompany-phone-input-new"
      class="w-full h-12 px-4 rounded-r-lg border-t border-b border-r border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all"
      placeholder="5__ ___ ____"
      maxlength="10"
      pattern="[0-9]{10}"
      oninput="this.value = this.value.replace(/[^0-9]/g, '').substring(0, 10);"
      required
    >
  </div>

  <!-- Gizli input: Formda asıl gönderilecek birleşik numara -->
  <input type="hidden" id="uscompany-phone" name="phone">
</div>

<script>
  const countryCodeSelect = document.getElementById('country-code');
  const visibleInput = document.getElementById('uscompany-phone-input-new');
  const hiddenInput = document.getElementById('uscompany-phone');

  // Her input veya select değiştiğinde gizli inputu güncelle
  function updateHiddenPhone() {
    hiddenInput.value = countryCodeSelect.value + ' ' + visibleInput.value.trim();
  }

  visibleInput.addEventListener('input', updateHiddenPhone);
  countryCodeSelect.addEventListener('change', updateHiddenPhone);
</script>


      
      <!-- Doğum Tarihi -->
      <div class="uscompany-form-group">
        <label for="uscompany-birth-date" class="block text-sm font-medium text-gray-700 mb-2">Doğum Tarihi</label>
        <input type="date" id="uscompany-birth-date" name="birth_date" class="w-full h-12 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all" required>
      </div>
    </div>
    
    <!-- Düğmeler -->
    <div class="flex items-center justify-between mt-10">
      <a href="" type="button" class="uscompany-support-btn flex items-center gap-2 px-5 py-3 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-all">
        <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
          <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"></path>
        </svg>
        Ekibimizle Toplantı Planlayın
      </a>
      <div class="flex items-center gap-3">
        <button type="button" id="uscompany-step-1-next" class="uscompany-next-btn flex items-center gap-2 px-6 py-3 text-white font-medium bg-black hover:bg-gray-800 rounded-lg transition-all">
          İleri
          <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M12.293 5.293a1 1 0 011.414 0l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd"></path>
          </svg>
        </button>
      </div>
    </div>
  </div>
  
  <!-- Adım 2: Şirket Tipi -->
  <div class="uscompany-step-content hidden p-6" id="uscompany-step-2">
    <div class="mb-8">
      <h3 class="text-xl font-bold text-gray-800 mb-2">Şirket Tipini Seçiniz</h3>
      <p class="text-sm text-gray-600">Amerika'da kurmak istediğiniz şirket tipini seçin. Eğer kararsız kaldıysanız yardım seçeneğini kullanabilirsiniz.</p>
    </div>
    
    <div class="grid grid-cols-3 md:grid-cols-3 gap-6">
      <!-- LLC -->
      <div class="uscompany-type-card cursor-pointer border-2 border-transparent hover:border-black rounded-lg overflow-hidden transition-all" data-type="llc">
        <div class="p-5">
          <div class="flex items-center mb-4">
            <svg class="w-6 h-6 text-gray-800" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
            </svg>
            <h4 class="text-lg font-bold text-gray-800 ml-2">Limited Liability Company (LLC)</h4>
          </div>
          <div class="flex flex-wrap gap-2 mb-4">
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800">En Çok Tercih Edilen</span>
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-800">E-Ticaret İçin Uygun</span>
          </div>
          <p class="text-sm text-gray-600 leading-relaxed mb-3">LLC, işletme sahiplerine kişisel varlık koruması sağlayan ve esnek yönetim sunan bir şirket türüdür.</p>
          <p class="text-sm text-gray-600 leading-relaxed">Kurumsal formaliteleri azdır ve yönetim yapısı serbesttir. Küçük ve orta ölçekli işletmeler için idealdir.</p>
          
          <!-- Platform logoları -->
          <div class="mt-5 pt-4 border-t border-gray-100">
            <div class="flex items-center justify-around">
              <div class="w-16 opacity-70 hover:opacity-100 transition-all">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/a/a9/Amazon_logo.svg/320px-Amazon_logo.svg.png" alt="Amazon" />
              </div>
              <div class="w-16 opacity-70 hover:opacity-100 transition-all">
                <img src="https://cdn.worldvectorlogo.com/logos/shopify.svg" alt="Shopify"  style="width: 80%;"/>
              </div>
              <div class="w-16 opacity-70 hover:opacity-100 transition-all">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/b/ba/Stripe_Logo%2C_revised_2016.svg/320px-Stripe_Logo%2C_revised_2016.svg.png" alt="Stripe" />
              </div>
              <div class="w-16 opacity-70 hover:opacity-100 transition-all">
                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/b/b5/PayPal.svg/320px-PayPal.svg.png" alt="PayPal" />
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <!-- C-Corp -->
      <div class="uscompany-type-card cursor-pointer border-2 border-transparent hover:border-black rounded-lg overflow-hidden transition-all" data-type="c-corp">
        <div class="p-5">
          <div class="flex items-center mb-4">
            <svg class="w-6 h-6 text-gray-800" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
            </svg>
            <h4 class="text-lg font-bold text-gray-800 ml-2">General Corporation (C-Corp)</h4>
          </div>
          <p class="text-sm text-gray-600 leading-relaxed mb-4">C-Corp, sınırsız hissedar kabul edebilen ve yatırımcılar için en uygun şirket yapılarından biridir. Şirket kendi başına vergilendirilir ve hissedarlara dağıtılan temettüler ayrıca kişisel vergilendirmeye tabidir.</p>
          <p class="text-sm text-gray-600 leading-relaxed">Kurumsal bir yapı ve belirli yasal gereklilikler gerektirir. Büyük ölçekli işletmeler ve büyüme hedefleyen girişimler için uygundur.</p>
        </div>
      </div>

      <!-- S-Corp -->
      <div class="uscompany-type-card cursor-pointer border-2 border-transparent hover:border-black rounded-lg overflow-hidden transition-all" data-type="s-corp">
        <div class="p-5">
          <div class="flex items-center mb-4">
            <svg class="w-6 h-6 text-gray-800" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
            </svg>
            <h4 class="text-lg font-bold text-gray-800 ml-2">S-Corporation (S-Corp)</h4>
          </div>
          <p class="text-sm text-gray-600 leading-relaxed mb-4">S-Corp, çifte vergilendirmeden kaçınmak için kazançları doğrudan hissedarlara geçiren bir yapıdır. Hissedarlar, şirketin kazancını kişisel gelirleri olarak beyan eder ve böylece yalnızca bireysel düzeyde vergilendirilirler.</p>
          <p class="text-sm text-gray-600 leading-relaxed">Maksimum 100 hissedar sınırı vardır ve yalnızca ABD vatandaşları veya oturum sahipleri hissedar olabilir. Küçük ve orta ölçekli işletmeler için vergi avantajı sağlar.</p>
        </div>
      </div>
    </div>
    
    <!-- Şirket tipi yardım kartı -->
    <div class="uscompany-type-help cursor-pointer border-2 border-dashed border-gray-300 hover:border-black rounded-lg overflow-hidden transition-all transform hover:-translate-y-1 hover:shadow-lg mt-6 p-5" data-type="help">
      <div class="flex flex-col justify-between h-full">
        <div>
          <div class="flex items-center mb-3">
            <svg class="w-6 h-6 text-gray-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
            </svg>
            <h4 class="text-lg font-bold text-gray-800 ml-2">Hangi Şirket Türünü Seçmeliyim?</h4>
          </div>
          <p class="text-sm text-gray-600 leading-relaxed">Şirketinize en uygun türü seçmek için yardıma mı ihtiyacınız var?</p>
        </div>
        <button class="mt-4 w-full py-3 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg transition-all">
          Karşılaştırmayı Göster
        </button>
      </div>
    </div>
    
    <!-- Düğmeler -->
    <div class="flex items-center justify-between mt-10">
      <button type="button" class="uscompany-support-btn flex items-center gap-2 px-5 py-3 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-all">
        <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
          <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"></path>
        </svg>
        Ekibimizle Toplantı Planlayın
      </button>
      <div class="flex items-center gap-3">
        <button type="button" id="uscompany-step-2-prev" class="uscompany-next-btn flex items-center gap-2 px-6 py-3 text-white font-medium bg-black hover:bg-gray-800 rounded-lg transition-all">
        <svg class="w-5 h-5" viewBox="0 0 20 20" fill="white">
  <path fill-rule="evenodd" d="M7.707 14.707a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l2.293 2.293a1 1 0 010 1.414z" clip-rule="evenodd"></path>
</svg>

        </button>
        <button type="button" id="uscompany-step-2-next" class="uscompany-next-btn flex items-center gap-2 px-6 py-3 text-white font-medium bg-black hover:bg-gray-800 rounded-lg transition-all">
          İleri
          <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M12.293 5.293a1 1 0 011.414 0l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd"></path>
          </svg>
        </button>
      </div>
    </div>
  </div>
  
  <!-- Adım 3: Şirket Bilgileri -->
  <div class="uscompany-step-content hidden p-6" id="uscompany-step-3">
    <div class="mb-8">
      <h3 class="text-xl font-bold text-gray-800 mb-2">Şirket Bilgileri</h3>
      <p class="text-sm text-gray-600">Şirketiniz için gereken temel bilgileri doldurun.</p>
    </div>
    
    <!-- Ortak Sayısı -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <h4 class="text-base font-semibold text-gray-800 mb-4">Ortak Sayısını Seçiniz</h4>
      
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="col-span-1">
          <div class="relative">
            <select id="uscompany-partner-count" class="w-full h-12 px-4 pr-10 rounded-lg border border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all appearance-none bg-white">
              <option value="1">1 Ortak (Yalnızca Ben)</option>
              <option value="2">2 Ortak</option>
              <option value="3">3 Ortak</option>
              <option value="4">4 Ortak</option>
              <option value="5">5+ Ortak</option>
            </select>
            <div class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none">
              <svg class="w-5 h-5 text-gray-500" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd"></path>
              </svg>
            </div>
          </div>
        </div>
        
        <div class="col-span-2">
          <div class="flex items-center p-4 bg-amber-50 rounded-lg border-l-4 border-amber-500">
            <svg class="w-5 h-5 text-amber-600 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
            </svg>
            <p class="text-sm text-amber-800">Ortak sayısı verilmesi gereken beyan sayısını etkilemektedir. Fiyatlar ortak sayısına göre değişkenlik gösterebilir.</p>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Eyalet Seçimi -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <h4 class="text-base font-semibold text-gray-800 mb-4">Eyalet Seçiniz</h4>
      
      <div class="grid grid-cols-3 md:grid-cols-3 gap-6">
        <!-- Wyoming -->
        <div class="uscompany-state-card cursor-pointer border-2 border-black bg-gray-50 rounded-lg overflow-hidden transition-all" data-state="wyoming">
          <div class="p-5">
            <div class="flex justify-between items-start mb-3">
              <h5 class="text-base font-semibold text-gray-800">Wyoming</h5>
              <span class="px-3 py-1 text-xs font-semibold bg-emerald-100 text-emerald-800 rounded-full">Önerilen</span>
            </div>
            
            <div class="space-y-3">
              <div class="flex justify-between items-center">
                <span class="text-sm text-gray-600">Tek Seferlik:</span>
                <span class="text-sm font-medium text-gray-800"><?php echo '$' . $prices['wyoming_state_fee']; ?></span>
                </div>
              <div class="flex justify-between items-center">
                <span class="text-sm text-gray-600">Yıllık:</span>
                <span class="text-sm font-medium text-gray-800">$99</span>
              </div>
              <p class="text-xs text-gray-500 mt-2">*İmtiyaz vergisi yıllık olarak eyalete ödenir.</p>
            </div>
            
            <div class="mt-4 pt-3 border-t border-gray-200">
              <a href="https://wyobiz.wyo.gov/business/filingsearch.aspx" target="_blank" class="flex items-center justify-center text-xs text-black hover:text-black/70 font-medium transition-all">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 21h7a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v11m0 5l4.879-4.879m0 0a3 3 0 104.243-4.242 3 3 0 00-4.243 4.242z"></path>
                </svg>
                Şirket İsmi Sorgula
              </a>
            </div>
          </div>
        </div>
        
        <!-- Delaware -->
        <div class="uscompany-state-card cursor-pointer border-2 border-transparent hover:border-black rounded-lg overflow-hidden transition-all" data-state="delaware">
          <div class="p-5">
            <div class="flex justify-between items-start mb-3">
              <h5 class="text-base font-semibold text-gray-800">Delaware</h5>
            </div>
            
            <div class="space-y-3">
              <div class="flex justify-between items-center">
                <span class="text-sm text-gray-600">Tek Seferlik:</span>
                <span class="text-sm font-medium text-gray-800"><?php echo '$' . $prices['delaware_state_fee']; ?></span>

</div>
              <div class="flex justify-between items-center">
                <span class="text-sm text-gray-600">Yıllık:</span>
                <span class="text-sm font-medium text-gray-800">$125</span>
              </div>
              <p class="text-xs text-gray-500 mt-2">*İmtiyaz vergisi yıllık olarak eyalete ödenir.</p>
            </div>
            
            <div class="mt-4 pt-3 border-t border-gray-200">
              <a href="https://icis.corp.delaware.gov/ecorp/entitysearch/namesearch.aspx" target="_blank" class="flex items-center justify-center text-xs text-black hover:text-black/70 font-medium transition-all">
                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 21h7a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v11m0 5l4.879-4.879m0 0a3 3 0 104.243-4.242 3 3 0 00-4.243 4.242z"></path>
                </svg>
                Şirket İsmi Sorgula
              </a>
            </div>
          </div>
        </div>
        
        <!-- Diğer Eyaletler (dropdown) -->
        <div class="uscompany-state-card cursor-pointer border-2 border-transparent hover:border-black rounded-lg overflow-hidden transition-all" data-state="other">
          <div class="p-5">
            <div class="flex justify-between items-start mb-3">
              <h5 class="text-base font-semibold text-gray-800">Diğer Eyaletler</h5>
            </div>
            
            <div class="mb-3">
              <select class="w-full h-12 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all appearance-none bg-white text-sm">
                <option value="" disabled selected>Eyalet seçiniz</option>
                <option value="nevada">Nevada</option>
                <option value="arizona">Arizona</option>
                <option value="colorado">Colorado</option>
                <option value="new-york">New York</option>
                <option value="florida">Florida</option>
                <option value="california">California</option>
                <option value="texas">Texas</option>
              </select>
            </div>
            
            <div class="text-xs text-gray-600">
              Seçilen eyalete göre ücretler ve yasal gereklilikler farklılık gösterebilir. Detaylı bilgi için lütfen ekibimizle iletişime geçin.
            </div>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Şirket İsmi (Opsiyonel) -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 hover:shadow-md transition-all">
      <div class="flex items-center justify-between mb-4">
        <h4 class="text-base font-semibold text-gray-800">Şirket İsmi</h4>
        <span class="px-3 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded-full">Opsiyonel</span>
      </div>
      
      <div class="grid grid-cols-3 md:grid-cols-3 gap-4">
        <div>
          <input type="text" id="uscompany-company-name" class="w-full h-12 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all" placeholder="1. Tercih şirket isminizi girin">
        </div>
        
        <div>
          <input type="text" id="uscompany-company-name-2" class="w-full h-12 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all" placeholder="2. Tercih şirket isminizi girin">
        </div>
        
        <div>
          <input type="text" id="uscompany-company-name-3" class="w-full h-12 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all" placeholder="3. Tercih şirket isminizi girin">
        </div>
      </div>
      
      <p class="text-xs text-gray-600 mt-4">Şirket isminiz uygunluğuna göre sırayla seçilecektir. Eğer şirket ismi uygunluğu yok ise ekibimiz sizinle iletişime geçecektir.</p>
    </div>
    
    <!-- Düğmeler -->
    <div class="flex items-center justify-between mt-10">
      <button type="button" class="uscompany-support-btn flex items-center gap-2 px-5 py-3 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-all">
      <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
          <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"></path>
        </svg>
        Ekibimizle Toplantı Planlayın
      </button>
      <div class="flex items-center gap-3">
        <button type="button" id="uscompany-step-3-prev" class="uscompany-next-btn flex items-center gap-2 px-6 py-3 text-white font-medium bg-black hover:bg-gray-800 rounded-lg transition-all"">
        <svg class="w-5 h-5" viewBox="0 0 20 20" fill="white">
  <path fill-rule="evenodd" d="M7.707 14.707a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l2.293 2.293a1 1 0 010 1.414z" clip-rule="evenodd"></path>
</svg>

        </button>
        <button type="button" id="uscompany-step-3-next" class="uscompany-next-btn flex items-center gap-2 px-6 py-3 text-white font-medium bg-black hover:bg-gray-800 rounded-lg transition-all">
          İleri
          <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M12.293 5.293a1 1 0 011.414 0l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd"></path>
          </svg>
        </button>
      </div>
    </div>
  </div>
  
  <!-- Adım 4: Temel Hizmetler -->
  <div class="uscompany-step-content hidden p-6" id="uscompany-step-4">
    <div class="mb-8">
      <h3 class="text-xl font-bold text-gray-800 mb-2">Temel Hizmetler</h3>
      <p class="text-sm text-gray-600">Şirketiniz için temel hizmet ve paketleri seçin.</p>
    </div>
    
    <!-- Temel Şirket Kuruluş Paketi -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-start gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-basic-package" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black" checked disabled>
        </div>
        <div class="flex-grow">
          <label for="uscompany-basic-package" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-2">
            Temel Şirket Kuruluş Paketi
            <span class="px-3 py-1 text-xs font-semibold bg-indigo-100 text-indigo-800 rounded-full">Zorunlu</span>
          </label>
          <p class="text-sm text-gray-600 mb-4">Şirketinizi hızlı ve yasal olarak kurun. ABD'de zorunlu olan BOI raporu bu pakete dahildir.</p>
          
          <div class="mt-5 pt-4 border-t border-gray-100">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-black mt-0.5 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                </svg>
                <div>
                  <h5 class="text-sm font-medium text-gray-800">Şirket Kuruluşu</h5>
                  <p class="text-xs text-gray-600">LLC veya C-Corp kaydı</p>
                </div>
              </div>
              
              <div class="flex items-start gap-3">
                <svg class="w-5 h-5 text-black mt-0.5 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                  <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                </svg>
                <div class="flex items-center">
                  <h5 class="text-sm font-medium text-gray-800">BOI Raporu</h5>
                  <button id="boi-info-button" class="ml-1 text-gray-400 hover:text-gray-600">
                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                      <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
                    </svg>
                  </button>
                  <p class="text-xs text-gray-600 ml-2">ABD'deki şirketler için zorunlu beyan</p>
                </div>
              </div>
            </div>
          </div>
        </div>
        
        <div class="text-right flex flex-col items-end">
          <p class="line-through text-sm text-gray-500">$898/Yıl</p>
          <p class="text-xl font-bold text-gray-800"><?php echo '$' . $prices['company_setup_llc']; ?><span class="text-sm font-normal">/Yıl</span></p>

<span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-800 mt-1">
            %22 indirimli
          </span>
        </div>
      </div>
    </div>
    
    <!-- Adres & Yasal Temsilci Paketi -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-start gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-address-package" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black" checked disabled>
        </div>
        <div class="flex-grow">
          <label for="uscompany-address-package" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-2">
            Adres & Yasal Temsilci Paketi
            <span class="px-3 py-1 text-xs font-semibold bg-indigo-100 text-indigo-800 rounded-full">Zorunlu</span>
          </label>
          <p class="text-sm text-gray-600 mb-4">ABD'de yasal olarak bir şirket kurmak için bir yasal temsilci ve iş adresi zorunludur.</p>
          
          <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="flex items-start gap-3">
              <svg class="w-5 h-5 text-black mt-0.5 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <div>
                <h5 class="text-sm font-medium text-gray-800">Yasal Temsilcilik Hizmeti</h5>
                <p class="text-xs text-gray-600">ABD'de şirketiniz için zorunludur</p>
              </div>
            </div>
            
            <div class="flex items-start gap-3">
              <svg class="w-5 h-5 text-black mt-0.5 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <div>
                <h5 class="text-sm font-medium text-gray-800">ABD İş Adresi</h5>
                <p class="text-xs text-gray-600">Resmi belgelerde kullanılacak adres</p>
              </div>
            </div>
          </div>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800"><?php echo '$' . $prices['address_package']; ?><span class="text-sm font-normal">/Yıl</span></p>
              </div>
      </div>
    </div>
    
    <!-- EIN Numarası -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-start gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-ein-application" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black">
        </div>
        <div class="flex-grow">
          <label for="uscompany-ein-application" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-2">
            EIN Numarası
            <button id="ein-info-button" class="ml-1 text-gray-400 hover:text-gray-600">
              <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
              </svg>
            </button>
          </label>
          <p class="text-sm text-gray-600 mb-3">ABD Vergi Kimlik Numarası (EIN), şirketinizin vergi işlemlerini yürütmesi için gereklidir. Banka hesap açılışları, ödeme sistemleri ve e-ticaret platformlarında hesap oluşturmak için EIN numarası şarttır.</p>
          
          <p class="text-sm text-gray-700 mb-4">Bu hizmet, Amazon, Etsy, Stripe, Payoneer, Wise gibi platformlarda hesap açılışı ve uluslararası ödeme sistemlerine erişim için gereklidir.</p>
          
          <div class="flex flex-wrap items-center gap-5 mt-4 opacity-85">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/a/a9/Amazon_logo.svg/320px-Amazon_logo.svg.png" alt="Amazon" class="h-7 object-contain grayscale hover:grayscale-0 transition-all" style="width: 7%;">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/b/ba/Stripe_Logo%2C_revised_2016.svg/320px-Stripe_Logo%2C_revised_2016.svg.png" alt="Stripe" class="h-7 object-contain grayscale hover:grayscale-0 transition-all" style="width: 7%;">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/e/e7/Payoneer_logo.svg/1024px-Payoneer_logo.svg.png?20210623225321" alt="Payoneer" class="h-7 object-contain grayscale hover:grayscale-0 transition-all" style="width: 7%;">
            <img src="https://cdn.prod.website-files.com/64c7a317aea92912392c0420/64e7962774748cd500c4d0de_mercury-logo-horizontal__1_.webp" alt="Mercury Bank" class="h-7 object-contain grayscale hover:grayscale-0 transition-all" style="width: 7%;">
            <img src="https://brandlogos.net/wp-content/uploads/2023/08/wise-logo_2023-brandlogos.net_5ynjd.png" alt="Wise" class="h-7 object-contain grayscale hover:grayscale-0 transition-all" style="width: 7%;">
          </div>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800" id="ein-price-display"><?php echo '$' . $prices['ein_application']; ?></p>
        </div>
      </div>
    </div>
    
    <!-- ITIN Başvurusu -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-start gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-itin-application" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black">
        </div>
        <div class="flex-grow">
          <label for="uscompany-itin-application" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-2">
            ITIN (Individual Taxpayer Identification Number)
            <button id="itin-info-button" class="ml-1 text-gray-400 hover:text-gray-600">
              <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
              </svg>
            </button>
          </label>
          <p class="text-sm text-gray-600 mb-3">ABD'de bireysel vergi işlemleri, e-ticaret platformlarında satış ve ödeme sistemlerinde hesap açılışı için ITIN numarası gereklidir.</p>
          <p class="text-sm text-gray-700 mb-4">Amazon, PayPal, Stripe, Payoneer, Wise gibi platformlarda işlem yapabilmek ve ABD'de finansal işlemler gerçekleştirmek için ITIN numaranızın olması gerekir.</p>
          
          <div class="flex flex-wrap items-center gap-5 mt-4 opacity-85">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/a/a9/Amazon_logo.svg/320px-Amazon_logo.svg.png" alt="Amazon" class="h-7 object-contain grayscale hover:grayscale-0 transition-all" style="width: 7%;">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/b/ba/Stripe_Logo%2C_revised_2016.svg/320px-Stripe_Logo%2C_revised_2016.svg.png" alt="Stripe" class="h-7 object-contain grayscale hover:grayscale-0 transition-all" style="width: 7%;">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/e/e7/Payoneer_logo.svg/1024px-Payoneer_logo.svg.png?20210623225321" alt="Payoneer" class="h-7 object-contain grayscale hover:grayscale-0 transition-all" style="width: 7%;">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/b/b5/PayPal.svg/320px-PayPal.svg.png" alt="PayPal" class="h-7 object-contain grayscale hover:grayscale-0 transition-all" style="width: 7%;">
            <img src="https://brandlogos.net/wp-content/uploads/2023/08/wise-logo_2023-brandlogos.net_5ynjd.png" alt="Wise" class="h-7 object-contain grayscale hover:grayscale-0 transition-all " style="width: 7%;">
          </div>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800" id="itin-price-display"><?php echo '$' . $prices['itin_service']; ?></p>
        </div>
      </div>
    </div>
    
    <!-- Vergi Paketi -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-start gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-tax-package" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black">
        </div>
        <div class="flex-grow">
          <label for="uscompany-tax-package" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-2">
            Vergi Paketi
            <button id="tax-info-button" class="ml-1 text-gray-400 hover:text-gray-600">
              <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
              </svg>
            </button>
          </label>
          <p class="text-sm text-gray-600 mb-3">ABD'de şirketinizin yıllık vergi beyannamesi ve yasal yükümlülükleri sizin adınıza hazırlanır ve IRS'e sunulur.</p>
          <p class="text-sm text-gray-700 mb-4">Şirketinizin ABD vergi mevzuatına uygun şekilde bildirimde bulunmasını sağlamak için vergi paketimizi tercih edebilirsiniz.</p>
          
          <div class="mt-4 grid grid-cols-3 md:grid-cols-2 gap-4">
            <div class="flex items-start gap-3">
              <svg class="w-5 h-5 text-black mt-0.5 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <p class="text-sm text-gray-700">5472-1120 Formu – Yabancı ortaklı LLC'ler için yıllık zorunlu beyanname</p>
            </div>
            
            <div class="flex items-start gap-3">
              <svg class="w-5 h-5 text-black mt-0.5 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <p class="text-sm text-gray-700">1040-NR Formu – ABD'de yerleşik olmayan yabancıların gelir beyanı için</p>
            </div>
            
            <div class="flex items-start gap-3">
              <svg class="w-5 h-5 text-black mt-0.5 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <p class="text-sm text-gray-700">Vergi dosyalama ve danışmanlık hizmeti</p>
            </div>
          </div>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800"><?php echo '$' . $prices['tax_package']; ?><span class="text-sm font-normal">/Yıl</span></p>
        </div>
      </div>
    </div>
    
    <!-- Düğmeler -->
    <div class="flex items-center justify-between mt-10">
      <button type="button" class="uscompany-support-btn flex items-center gap-2 px-5 py-3 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-all">
        <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
          <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"></path>
        </svg>
        Ekibimizle Toplantı Planlayın
      </button>
      <div class="flex items-center gap-3">
        <button type="button" id="uscompany-step-4-prev" class="uscompany-next-btn flex items-center gap-2 px-6 py-3 text-white font-medium bg-black hover:bg-gray-800 rounded-lg transition-all"">
        <svg class="w-5 h-5" viewBox="0 0 20 20" fill="white">
  <path fill-rule="evenodd" d="M7.707 14.707a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l2.293 2.293a1 1 0 010 1.414z" clip-rule="evenodd"></path>
</svg>

        </button>
        <button type="button" id="uscompany-step-4-next" class="uscompany-next-btn flex items-center gap-2 px-6 py-3 text-white font-medium bg-black hover:bg-gray-800 rounded-lg transition-all">
          İleri
          <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M12.293 5.293a1 1 0 011.414 0l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd"></path>
          </svg>
        </button>
      </div>
    </div>
  </div>
  <!-- Adım 4.5: Ek Hizmetler -->
  <div class="uscompany-step-content hidden p-6" id="uscompany-step-4-5">
    <div class="mb-8">
      <h3 class="text-xl font-bold text-gray-800 mb-2">Ek Hizmetler</h3>
      <p class="text-sm text-gray-600">Şirketiniz için özel hizmet ve paketleri seçin.</p>
    </div>
    
    <!-- Stripe Hesap Açılışı -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-start gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-stripe" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black">
        </div>
        <div class="flex-grow">
          <label for="uscompany-stripe" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-2">
            Stripe Hesap Açılışı
            <button id="stripe-info-button" class="ml-1 text-gray-400 hover:text-gray-600">
              <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
              <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
              </svg>
            </button>
          </label>
          <p class="text-sm text-gray-600 mb-3">ABD şirketiniz adına Stripe hesap açılışı ve doğrulama sürecini tamamlamanıza yardımcı oluyoruz.</p>
          <p class="text-sm text-gray-700 mb-4">E-ticaret ve online ödeme alabilmek için Stripe hesabınızı güvenle oluşturun.</p>
          
          <div class="flex items-center mt-3">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/b/ba/Stripe_Logo%2C_revised_2016.svg/320px-Stripe_Logo%2C_revised_2016.svg.png" alt="Stripe Logo" class="h-8 object-contain">
          </div>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800"><?php echo '$' . $prices['stripe_setup']; ?></p>
        </div>
      </div>
    </div>
    
    <!-- Business Payoneer Hesap Açılışı -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-start gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-payoneer" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black">
        </div>
        <div class="flex-grow">
          <label for="uscompany-payoneer" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-2">
            Business Payoneer Hesap Açılışı
            <button id="payoneer-info-button" class="ml-1 text-gray-400 hover:text-gray-600">
              <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
              </svg>
            </button>
          </label>
          <p class="text-sm text-gray-600 mb-3">ABD şirketiniz adına Business Payoneer hesabınızı açıyor ve doğrulama sürecinizi tamamlamanıza yardımcı oluyoruz.</p>
          <p class="text-sm text-gray-700 mb-4">Uluslararası ödeme almak ve döviz hesaplarına erişmek için güvenli bir çözüm!</p>
          
          <div class="flex items-center mt-3">
            <img src="https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcT7bhEPscvF04kYc6DFv_ZWNNK93T9iczAQ6Q&s" alt="Payoneer Logo" class="h-8 object-contain">
          </div>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800"><?php echo '$' . $prices['payoneer_setup']; ?></p>
        </div>
      </div>
    </div>
    
    <!-- Mercury Bank Hesap Açılışı -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-start gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-mercury" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black">
        </div>
        <div class="flex-grow">
          <label for="uscompany-mercury" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-2">
            Mercury Bank Hesap Açılışı
            <button id="mercury-info-button" class="ml-1 text-gray-400 hover:text-gray-600">
              <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
              </svg>
            </button>
          </label>
          <p class="text-sm text-gray-600 mb-3">ABD şirketiniz için Mercury Bank hesabınızı açıyor ve doğrulama sürecinizi tamamlamanıza yardımcı oluyoruz.</p>
          <p class="text-sm text-gray-700 mb-4">ABD'de şirket banka hesabı açarak global finansal işlemlerinizi yönetin!</p>
          
          <div class="flex items-center mt-3">
            <img src="https://cdn.dribbble.com/uploads/13567/original/data?1576794918" alt="Mercury Bank Logo" class="h-8 object-contain">
          </div>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800"><?php echo '$' . $prices['mercury_setup']; ?></p>
        </div>
      </div>
    </div>
    
    <!-- Business Wise Hesap Açılışı -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-start gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-wise" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black">
        </div>
        <div class="flex-grow">
          <label for="uscompany-wise" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-2">
            Business Wise Hesap Açılışı
            <button id="wise-info-button" class="ml-1 text-gray-400 hover:text-gray-600">
              <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
              </svg>
            </button>
          </label>
          <p class="text-sm text-gray-600 mb-3">ABD şirketiniz adına Business Wise hesabınızı açıyor ve doğrulama sürecinizi tamamlamanıza yardımcı oluyoruz.</p>
          <p class="text-sm text-gray-700 mb-4">Uluslararası ödemeleri düşük maliyetlerle alın ve dünya çapında finansal işlemlerinizi yönetin!</p>
          
          <div class="flex items-center mt-3">
            <img src="https://brandlogos.net/wp-content/uploads/2023/08/wise-logo_2023-brandlogos.net_5ynjd.png" alt="Wise Logo" class="h-8 object-contain">
          </div>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800"><?php echo '$' . $prices['wise_setup']; ?></p>
        </div>
      </div>
    </div>
    
    <!-- PayPal Business Hesap Açılışı -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-start gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-paypal" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black">
        </div>
        <div class="flex-grow">
          <label for="uscompany-paypal" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-2">
            PayPal Business Hesap Açılışı
            <button id="paypal-info-button" class="ml-1 text-gray-400 hover:text-gray-600">
              <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
              </svg>
            </button>
          </label>
          <p class="text-sm text-gray-600 mb-3">ABD şirketiniz adına PayPal Business hesabınızı açıyor ve doğrulama sürecinizi tamamlamanıza yardımcı oluyoruz.</p>
          <p class="text-sm text-gray-700 mb-4">Dünya çapında ödeme alabilmek ve müşterilerinize güvenilir bir ödeme yöntemi sunmak için PayPal hesabınızı oluşturun!</p>
          
          <div class="flex items-center mt-3">
            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/b/b5/PayPal.svg/320px-PayPal.svg.png" alt="PayPal Logo" class="h-8 object-contain">
          </div>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800"><?php echo '$' . $prices['paypal_setup']; ?></p>
        </div>
      </div>
    </div>
    
    <!-- Kurumsal Web Site Hizmeti -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-start gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-website" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black">
        </div>
        <div class="flex-grow">
          <label for="uscompany-website" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-2">
            Kurumsal Web Site Hizmeti
            <button id="website-info-button" class="ml-1 text-gray-400 hover:text-gray-600">
              <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
              </svg>
            </button>
          </label>
          <p class="text-sm text-gray-600 mb-3">Şirketinizin sektörel ihtiyaçlarına uygun profesyonel bir kurumsal web sitesi oluşturuyoruz.</p>
          <p class="text-sm text-gray-700 mb-4">Markanızı dijital dünyada güçlendirin ve müşterilerinize profesyonel bir imaj sunun!</p>
          
          <div class="mt-4 grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="flex items-start gap-3">
              <svg class="w-5 h-5 text-black mt-0.5 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <p class="text-sm text-gray-700">Şirketinizin sektörüne uygun modern tasarım</p>
            </div>
            
            <div class="flex items-start gap-3">
              <svg class="w-5 h-5 text-black mt-0.5 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <p class="text-sm text-gray-700">Mobil uyumlu, hızlı ve SEO optimizasyonlu yapı</p>
            </div>
          </div>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800"><?php echo '$' . $prices['website_setup']; ?></p>
        </div>
      </div>
    </div>
    
    <!-- Ek Hizmetler Başlık -->
    <div class="flex items-center my-8">
      <div class="grow h-px bg-gray-200"></div>
      <h4 class="mx-4 text-base font-medium text-gray-600">Diğer Ek Hizmetler</h4>
      <div class="grow h-px bg-gray-200"></div>
    </div>
    
    <!-- Danışmanlık Hizmetleri -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-center gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-consulting" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black">
        </div>
        <div class="flex-grow">
          <label for="uscompany-consulting" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-1">
            Danışmanlık Hizmetleri
          </label>
          <p class="text-sm text-gray-600">Amerika'daki şirketiniz için uzmanlardan 1 saatlik danışmanlık.</p>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800"><?php echo '$' . $prices['consulting_service']; ?></p>
        </div>
      </div>
    </div>
    
    <!-- Danışmanlık (30 dk) -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-center gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-consulting-30" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black">
        </div>
        <div class="flex-grow">
          <label for="uscompany-consulting-30" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-1">
            Hızlı Danışmanlık (30 dk.)
          </label>
          <p class="text-sm text-gray-600">Amerika'daki şirketiniz için 30 dakikalık danışmanlık.</p>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800"><?php echo '$' . $prices['consulting_30_min']; ?></p>
        </div>
      </div>
    </div>
    
    <!-- Eyalet Yıllık Rapor -->
    <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
      <div class="flex flex-col md:flex-row md:items-center gap-4">
        <div class="flex-shrink-0">
          <input type="checkbox" id="uscompany-state-report" class="uscompany-checkbox w-6 h-6 rounded border-gray-300 text-black focus:ring-black">
        </div>
        <div class="flex-grow">
          <label for="uscompany-state-report" class="flex items-center gap-2 text-lg font-semibold text-gray-800 mb-1">
            Eyalet Yıllık Rapor Hizmeti
          </label>
          <p class="text-sm text-gray-600">Eyalet yıllık rapor ve ödeme takip hizmeti.</p>
        </div>
        
        <div class="text-right">
        <p class="text-xl font-bold text-gray-800"><?php echo '$' . $prices['state_report']; ?></p>

</div>
      </div>
    </div>
    
    <!-- Düğmeler -->
    <div class="flex items-center justify-between mt-10">
      <button type="button" class="uscompany-support-btn flex items-center gap-2 px-5 py-3 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-all">
        <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
          <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"></path>
        </svg>
        Ekibimizle Toplantı Planlayın
      </button>
      <div class="flex items-center gap-3">
        <button type="button" id="uscompany-step-4-5-prev" class="uscompany-next-btn flex items-center gap-2 px-6 py-3 text-white font-medium bg-black hover:bg-gray-800 rounded-lg transition-all">
        <svg class="w-5 h-5" viewBox="0 0 20 20" fill="white">
  <path fill-rule="evenodd" d="M7.707 14.707a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l2.293 2.293a1 1 0 010 1.414z" clip-rule="evenodd"></path>
</svg>

        </button>
        
        <button type="button" id="uscompany-step-4-5-next" class="uscompany-next-btn flex items-center gap-2 px-6 py-3 text-white font-medium bg-black hover:bg-gray-800 rounded-lg transition-all">
          İleri
          <svg class="w-5 h-5" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M12.293 5.293a1 1 0 011.414 0l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414-1.414L14.586 11H3a1 1 0 110-2h11.586l-2.293-2.293a1 1 0 010-1.414z" clip-rule="evenodd"></path>
          </svg>
        </button>
      </div>
    </div>
  </div>

  <!-- Adım 5: Onay ve Ödeme -->
  <div class="uscompany-step-content hidden p-6" id="uscompany-step-5">
    <div class="mb-8">
      <h3 class="text-xl font-bold text-gray-800 mb-2">Onay ve Ödeme</h3>
      <p class="text-sm text-gray-600">Siparişinizi gözden geçirin ve ödeme bilgilerinizi girin.</p>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
      <!-- Sipariş Özeti -->
      <div>
        <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
          <h4 class="text-lg font-semibold text-gray-800 mb-5">Sipariş Özeti</h4>
          
          <!-- Kişisel Bilgiler -->
          <div class="mb-5 pb-5 border-b border-gray-100">
            <h5 class="text-sm font-medium text-gray-700 mb-3">Kişisel Bilgiler</h5>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <p class="text-xs text-gray-500 mb-1">Ad Soyad</p>
                <p class="text-sm font-medium text-gray-800" id="uscompany-summary-name">-</p>
              </div>
              <div>
                <p class="text-xs text-gray-500 mb-1">Telefon</p>
                <p class="text-sm font-medium text-gray-800" id="uscompany-summary-phone">-</p>
              </div>
            </div>
          </div>
          
          <!-- Şirket Bilgileri -->
          <div class="mb-5 pb-5 border-b border-gray-100">
            <h5 class="text-sm font-medium text-gray-700 mb-3">Şirket Bilgileri</h5>
            <div class="grid grid-cols-2 gap-4">
              <div>
                <p class="text-xs text-gray-500 mb-1">Şirket Tipi</p>
                <p class="text-sm font-medium text-gray-800" id="uscompany-summary-type">-</p>
              </div>
              <div>
                <p class="text-xs text-gray-500 mb-1">Eyalet</p>
                <p class="text-sm font-medium text-gray-800" id="uscompany-summary-state">-</p>
              </div>
              <div>
                <p class="text-xs text-gray-500 mb-1">Ortak Sayısı</p>
                <p class="text-sm font-medium text-gray-800" id="uscompany-summary-partners">-</p>
              </div>
              <div>
                <p class="text-xs text-gray-500 mb-1">Şirket İsmi</p>
                <p class="text-sm font-medium text-gray-800" id="uscompany-summary-companyname">-</p>
              </div>
            </div>
          </div>
          
          <!-- Seçilen Hizmetler -->
          <div>
            <h5 class="text-sm font-medium text-gray-700 mb-3">Seçilen Hizmetler</h5>
            <div class="space-y-3" id="uscompany-summary-services">
              <!-- Burası JS ile doldurulacak -->
              <div class="flex justify-between items-center text-gray-500 text-sm italic">
                <span>Henüz hizmet seçilmedi</span>
              </div>
            </div>
            
            <!-- Toplam -->
            <div class="mt-5 pt-5 border-t border-gray-200">
              <div class="flex justify-between items-center mb-2">
                <span class="text-sm text-gray-600">Ara Toplam:</span>
                <span class="text-sm font-medium text-gray-800" id="uscompany-summary-subtotal">$0.00</span>
              </div>
              <div class="flex justify-between items-center mb-2">
                <span class="text-sm text-gray-600">Eyalet Harcı:</span>
                <span class="text-sm font-medium text-gray-800" id="uscompany-summary-statefee">$0.00</span>
              </div>
              <div class="flex justify-between items-center pt-2 border-t border-gray-100">
                <span class="text-base font-semibold text-gray-800">Toplam:</span>
                <span class="text-lg font-bold text-gray-800" id="uscompany-summary-total">$0.00</span>
              </div>
            </div>
            <!-- Sipariş Özeti kısmının hemen altına ekleyin -->
<?php

if ($hasReferral): ?>
<div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
  <div class="flex items-start">
    <div class="flex-shrink-0">
      <svg class="w-5 h-5 text-green-500 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
      </svg>
    </div>
    <div class="ml-3">
      <h5 class="text-base font-medium text-gray-800">Referans Kodu İle Kayıt Oldunuz</h5>
      <p class="text-sm text-gray-600 mt-1">
        <span class="font-medium"><?php echo htmlspecialchars($referralInfo['first_name'] . ' ' . $referralInfo['last_name']); ?></span> tarafından davet edildiniz.
        <span class="text-black font-medium">Davet kodu: <?php echo htmlspecialchars($referralInfo['code_used']); ?></span>
      </p>
      <input type="hidden" id="referral-id" name="referral_id" value="<?php echo $referralInfo['id']; ?>">
    </div>
  </div>
</div>
<?php endif; ?>
          </div>
        </div>
      </div>
      
      <!-- Ödeme Formu -->
      <div>
        <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
          <h4 class="text-lg font-semibold text-gray-800 mb-5">Ödeme Bilgileri</h4>
          
          <!-- Ödeme Yöntemi -->
          <div class="mb-5">
            <label class="block text-sm font-medium text-gray-700 mb-3">Ödeme Yöntemi</label>
            <div class="flex space-x-6">
              <label class="flex items-center">
                <input type="radio" name="uscompany-payment-method" value="credit_card" class="uscompany-radio w-5 h-5 text-black focus:ring-black border-gray-300" checked>
                <span class="ml-2 text-sm text-gray-800">Kredi Kartı</span>
              </label>
              <label class="flex items-center">
                <input type="radio" name="uscompany-payment-method" value="bank_transfer" class="uscompany-radio w-5 h-5 text-black focus:ring-black border-gray-300">
                <span class="ml-2 text-sm text-gray-800">Banka Transferi</span>
              </label>
            </div>
          </div>
          
          <!-- Kredi Kartı Formu -->
<!-- Kredi Kartı Formu -->
<div class="uscompany-creditcard-form uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all">
            <div class="mb-4">
              <label for="uscompany-card-number" class="block text-sm font-medium text-gray-700 mb-2">Kart Numarası</label>
              <div class="relative">
                <input type="text" id="uscompany-card-number" class="w-full h-12 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all" placeholder="1234 5678 9012 3456">
                <div class="absolute right-3 top-1/2 transform -translate-y-1/2 flex space-x-2">
                  <img src="https://upload.wikimedia.org/wikipedia/commons/5/5e/Visa_Inc._logo.svg" alt="Visa" class="h-5">
                  <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2a/Mastercard-logo.svg/1200px-Mastercard-logo.svg.png" alt="Mastercard" class="h-5">
                </div>
              </div>
            </div>
            
            <div class="grid grid-cols-2 gap-4 mb-4">
              <div>
                <label for="uscompany-card-expiry" class="block text-sm font-medium text-gray-700 mb-2">Son Kullanma Tarihi</label>
                <input type="text" id="uscompany-card-expiry" class="w-full h-12 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all" placeholder="AA / YY">
              </div>
              <div>
                <label for="uscompany-card-cvv" class="block text-sm font-medium text-gray-700 mb-2">CVV</label>
                <input type="text" id="uscompany-card-cvv" class="w-full h-12 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all" placeholder="123">
              </div>
            </div>
            
            <div>
              <label for="uscompany-card-name" class="block text-sm font-medium text-gray-700 mb-2">Kart Üzerindeki İsim</label>
              <input type="text" id="uscompany-card-name" class="w-full h-12 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-black focus:border-black transition-all" placeholder="AD SOYAD">
            </div>
          </div>
          
          <!-- Banka Transfer Bilgileri (Gizli) -->
          <div class="uscompany-banktransfer-info uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 mb-6 hover:shadow-md transition-all hidden">
            <div class="flex p-4 bg-blue-50 rounded-lg mb-4 border-l-4 border-blue-500">
              <svg class="w-5 h-5 text-blue-600 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
              </svg>
              <p class="text-sm text-blue-800">
                Banka transferi seçeneğini işaretlediyseniz, işleminizi tamamladıktan sonra ödeme bilgileriniz e-posta adresinize gönderilecektir.
              </p>
            </div>
            
            <div class="mb-6">
              <h5 class="text-sm font-medium text-gray-800 mb-4">Banka Bilgileri</h5>
              <div class="space-y-3 text-sm">
                <p><span class="font-medium">Banka:</span> US Bank N.A.</p>
                <p><span class="font-medium">Hesap Sahibi:</span> TuranEcom LLC</p>
                <p><span class="font-medium">IBAN:</span> US00 0000 0000 0000 0000 0000 00</p>
                <p><span class="font-medium">Swift/BIC:</span> USBKUS44XXX</p>
                <p><span class="font-medium">Açıklama:</span> <span class="font-mono bg-gray-100 px-2 py-1 rounded">USCompany-<span id="uscompany-reference-number">1234567</span></span></p>
              </div>
            </div>
          </div>
          
          <!-- Kullanım Koşulları ve Tamamla Butonu -->
          <div class="uscompany-form-card bg-white border border-gray-200 rounded-lg p-6 hover:shadow-md transition-all">
            <div class="mb-5">
              <label class="flex items-start">
                <input type="checkbox" id="uscompany-terms" class="uscompany-checkbox w-5 h-5 rounded border-gray-300 text-black focus:ring-black mt-0.5">
                <span class="ml-3 text-sm text-gray-600">
                  <a href="#" class="text-black hover:text-black/70 underline">Kullanım Koşullarını</a> ve <a href="#" class="text-black hover:text-black/70 underline">Gizlilik Politikasını</a> okudum ve kabul ediyorum.
                </span>
              </label>
            </div>
            
            <button type="button" id="uscompany-complete-order" class="w-full py-4 bg-black hover:bg-gray-800 text-white font-medium text-base rounded-lg transition-all disabled:opacity-50 disabled:cursor-not-allowed" disabled>
              Ödeme Yap ve Tamamla
            </button>
          </div>
        </div>
      </div>
    </div>
    
    <!-- Düğmeler -->
    <div class="flex items-center justify-between mt-10">
      <button type="button" class="uscompany-support-btn flex items-center gap-2 px-5 py-3 text-sm font-medium text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-all">
        <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
          <path d="M2 3a1 1 0 011-1h2.153a1 1 0 01.986.836l.74 4.435a1 1 0 01-.54 1.06l-1.548.773a11.037 11.037 0 006.105 6.105l.774-1.548a1 1 0 011.059-.54l4.435.74a1 1 0 01.836.986V17a1 1 0 01-1 1h-2C7.82 18 2 12.18 2 5V3z"></path>
        </svg>
        Ekibimizle Toplantı Planlayın
      </button>
      <div>
        <button type="button" id="uscompany-step-5-prev" class="uscompany-next-btn flex items-center gap-2 px-6 py-3 text-white font-medium bg-black hover:bg-gray-800 rounded-lg transition-all"">
          <svg class="w-5 h-5" viewBox="0 0 20 20" fill="white">
            <path fill-rule="evenodd" d="M7.707 14.707a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l2.293 2.293a1 1 0 010 1.414z" clip-rule="evenodd"></path>
          </svg>
        </button>
      </div>
    </div>
  </div>
  
  <!-- Popuplar -->
  <!-- BOI Popup -->
  <div id="boi-popup" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-2xl max-h-90vh overflow-y-auto">
      <div class="p-6 border-b border-gray-200 flex justify-between items-center">
        <h3 class="text-lg font-semibold text-gray-800">BOI (Beneficial Ownership Information) Raporu Nedir?</h3>
        <button class="close-popup text-gray-400 hover:text-gray-600 transition-all">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
        </button>
      </div>
      <div class="p-6">
        <p class="text-gray-600 mb-5">BOI Raporu (Beneficial Ownership Information Report), Amerika'daki şirketler için zorunlu bir beyannamedir. BOI raporu, 2021 yılında yürürlüğe giren CTA (Corporate Transparency Act) kapsamında şirketlerin gerçek sahiplerinin kimlik bilgilerini ABD hazinesine bildirmek için kullanılır.</p>
        
        <div class="mb-5">
          <h4 class="font-medium text-gray-800 mb-3">BOI Raporu Neden Zorunludur?</h4>
          <p class="text-gray-600">Amerika'da kara para aklama ve finansal suçlarla mücadele etmek amacıyla, tüm yeni kurulan şirketlerin gerçek sahiplerini (beneficial owners) bildirmesi şart koşulmuştur. Bu, şirketinizin yasal uyumluluğu için kritik bir gerekliliktir.</p>
        </div>
        
        <div class="mb-5">
          <h4 class="font-medium text-gray-800 mb-3">BOI Raporu Neleri İçerir?</h4>
          <ul class="list-disc pl-6 text-gray-600 space-y-2">
            <li>Şirket sahiplerinin tam adı</li>
            <li>Doğum tarihi</li>
            <li>Adres bilgileri</li>
            <li>Kimlik numarası (pasaport veya diğer kimlik belgesi)</li>
            <li>İlgili şirketteki payı ve kontrol gücü</li>
          </ul>
        </div>
        
        <div class="bg-amber-50 border-l-4 border-amber-500 p-5 rounded-lg">
          <h4 class="font-medium text-gray-800 mb-2">Bildirmemenin Sonuçları</h4>
          <p class="text-gray-600 mb-2">BOI raporunu bildirmemek veya yanlış bilgi vermek ciddi para cezalarına (günlük 500$ ceza) veya hapis cezasına neden olabilir. Şirketinizin yasal uyumluluğu için, BOI raporunun zamanında ve doğru şekilde sunulması kritik önem taşır.</p>
          <p class="text-gray-600">Kuruluş paketimiz, BOI raporunun hazırlanması ve sunulması sürecini sizin adınıza profesyonel şekilde yönetir.</p>
        </div>
      </div>
    </div>
  </div>
  
  <!-- EIN Popup -->
  <div id="ein-popup" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-2xl max-h-90vh overflow-y-auto">
      <div class="p-6 border-b border-gray-200 flex justify-between items-center">
        <h3 class="text-lg font-semibold text-gray-800">EIN (Employer Identification Number) Nedir ve Neden Alınmalıdır?</h3>
        <button class="close-popup text-gray-400 hover:text-gray-600 transition-all">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
        </button>
      </div>
      <div class="p-6">
        <p class="text-gray-600 mb-5">EIN (Employer Identification Number), ABD Gelir İdaresi (IRS) tarafından işletmelere verilen bir vergi kimlik numarasıdır. ABD'de şirket kuran herkesin, vergi beyannamesi vermek, çalışan çalıştırmak ve resmi iş faaliyetlerini yürütmek için bu numaraya ihtiyacı vardır. ABD'de LLC veya C-Corp gibi bir şirket kuruyorsanız, EIN numarası almak işletmenizin resmiyet kazanması için önemli bir adımdır.</p>
        
        <div class="mb-5">
          <h4 class="font-medium text-gray-800 mb-3">EIN Numarası Hangi Durumlarda Gereklidir?</h4>
          <p class="text-gray-600 mb-3">EIN numarası, özellikle aşağıdaki işlemler için zorunludur:</p>
          
          <div class="space-y-4 mb-5 ml-3">
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <div>
                <h5 class="text-sm font-medium text-gray-800">Amazon, Etsy ve eBay gibi e-ticaret platformlarında hesap açılışı</h5>
                <p class="text-sm text-gray-600">ABD merkezli bir şirket olarak Amazon, Etsy veya eBay gibi platformlarda satış yapmak istiyorsanız, EIN numaranız olmadan işletme hesabı açamazsınız.</p>
              </div>
            </div>
            
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <div>
                <h5 class="text-sm font-medium text-gray-800">Stripe, Payoneer, Wise, Mercury Bank gibi ödeme sistemleri için hesap oluşturma</h5>
                <p class="text-sm text-gray-600">ABD şirketiniz adına bir Stripe hesabı açmak ve uluslararası ödeme almak için EIN numaranız gereklidir. Ayrıca, Payoneer ve Wise gibi finansal platformlar da ABD şirketiniz adına bir işletme hesabı açabilmeniz için EIN numaranızı talep eder.</p>
              </div>
            </div>
            
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <div>
                <h5 class="text-sm font-medium text-gray-800">ABD banka hesabı açılışı</h5>
                <p class="text-sm text-gray-600">ABD'de bir işletme banka hesabı açmak istiyorsanız, EIN numarası olmadan bu işlemi gerçekleştiremezsiniz. Mercury, Relay ve diğer ABD bankaları, şirket hesaplarını yalnızca EIN numarasına sahip işletmelere açar.</p>
              </div>
            </div>
          </div>
        </div>
        
        <div class="flex items-center p-5 bg-blue-50 rounded-lg border-l-4 border-blue-500">
          <svg class="w-5 h-5 text-blue-600 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
          </svg>
          <div>
            <p class="text-sm text-blue-800 font-medium">ABD'de iş yapmayı planlayan e-ticaret satıcıları için EIN numarası bir zorunluluktur. Eğer EIN numaranız yoksa, işinizi büyütmek ve global ödeme sistemlerine erişmek konusunda ciddi kısıtlamalar yaşayabilirsiniz.</p>
          </div>
        </div>
        
        <p class="text-center text-black font-medium mt-5">Hemen EIN numaranızı alın ve işletmenizi global pazara açın! 🚀</p>
      </div>
    </div>
  </div>
  <!-- ITIN Popup -->
  <div id="itin-popup" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-2xl max-h-90vh overflow-y-auto">
      <div class="p-6 border-b border-gray-200 flex justify-between items-center">
        <h3 class="text-lg font-semibold text-gray-800">ITIN (Individual Taxpayer Identification Number) Nedir ve Neden Alınmalıdır?</h3>
        <button class="close-popup text-gray-400 hover:text-gray-600 transition-all">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
        </button>
      </div>
      <div class="p-6">
        <p class="text-gray-600 mb-5">ITIN (Individual Taxpayer Identification Number), ABD Gelir İdaresi (IRS) tarafından ABD vatandaşı olmayan bireylere verilen bir vergi kimlik numarasıdır. ABD'de sosyal güvenlik numarası (SSN) olmayan bireylerin vergi beyannamesi vermesi, finansal işlemler yapması ve belirli platformlarda işlem gerçekleştirebilmesi için ITIN gereklidir.</p>
        
        <div class="mb-5">
          <h4 class="font-medium text-gray-800 mb-3">ITIN Numarası Hangi Durumlarda Gereklidir?</h4>
          
          <div class="space-y-4 mb-5 ml-3">
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <div>
                <h5 class="text-sm font-medium text-gray-800">ABD'de vergi beyannamesi vermek isteyen bireyler için zorunludur.</h5>
                <p class="text-sm text-gray-600">ABD'de gelir elde eden ancak ABD vatandaşı veya yerleşik olmayan kişiler için gereklidir.</p>
              </div>
            </div>
            
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <div>
                <h5 class="text-sm font-medium text-gray-800">ABD'de yatırım yapmak ve finansal hesap açmak için gereklidir.</h5>
                <p class="text-sm text-gray-600">ABD'de hisse senedi, gayrimenkul veya farklı yatırım araçlarına yönelmek istiyorsanız, vergi yükümlülüklerinizi yerine getirmek adına ITIN numaranız olmalıdır.</p>
              </div>
            </div>
            
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <div>
                <h5 class="text-sm font-medium text-gray-800">Stripe, PayPal, Payoneer ve Wise gibi platformlarda belirli işlemleri gerçekleştirmek için gerekebilir.</h5>
                <p class="text-sm text-gray-600">Bazı ödeme platformları, ABD'de işlem yapmak isteyen bireylerden ITIN numarası talep edebilir. Özellikle yüksek hacimli işlemler ve ABD'de şirketi olmayan bireyler için ITIN gerekliliği olabilir.</p>
              </div>
            </div>
            
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <div>
                <h5 class="text-sm font-medium text-gray-800">Amazon ve Etsy gibi e-ticaret platformlarında bireysel satıcı olarak faaliyet göstermek için gerekebilir.</h5>
                <p class="text-sm text-gray-600">Şirket kurmadan bireysel olarak ABD'de satış yapmayı planlıyorsanız, Amazon ve Etsy gibi platformlar vergi uyumluluğunuzu sağlamak adına ITIN talep edebilir.</p>
              </div>
            </div>
          </div>
        </div>
        
        <div class="flex items-center p-5 bg-blue-50 rounded-lg border-l-4 border-blue-500">
          <svg class="w-5 h-5 text-blue-600 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
          </svg>
          <div>
            <p class="text-sm text-blue-800 font-medium">ABD'de bireysel olarak finansal işlemler yapmak, e-ticaret faaliyetlerine katılmak veya yatırım yapmak isteyen kişiler için ITIN numarası kritik bir gerekliliktir.</p>
          </div>
        </div>
        
        <p class="text-center text-black font-medium mt-5">Hemen ITIN numaranızı alın ve ABD'de finansal işlemler yapmaya başlayın! 🚀</p>
      </div>
    </div>
  </div>
  
  <!-- Vergi Paketi Popup -->
  <div id="tax-popup" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-2xl max-h-90vh overflow-y-auto">
      <div class="p-6 border-b border-gray-200 flex justify-between items-center">
        <h3 class="text-lg font-semibold text-gray-800">Vergi Paketi Hakkında Detaylı Bilgi</h3>
        <button class="close-popup text-gray-400 hover:text-gray-600 transition-all">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
        </button>
      </div>
      <div class="p-6">
        <p class="text-gray-600 mb-5">Vergi paketi, ABD'de şirketinizin yasal yükümlülüklerini yerine getirerek IRS'e vergi beyannamesi sunmanızı sağlar. ABD'de şirketi olan yabancı ortaklar, yıllık vergi raporlamasını yapmakla yükümlüdür. Bu paket, vergi cezalarından kaçınmanıza ve uyumluluğunuzu sağlamanıza yardımcı olur.</p>
        
        <div class="mb-5">
          <h4 class="font-medium text-gray-800 mb-3">Vergi Paketinin İçeriği</h4>
          
          <div class="space-y-4 mb-5 ml-3">
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <div>
                <h5 class="text-sm font-medium text-gray-800">5472-1120 Formu</h5>
                <p class="text-sm text-gray-600">Yabancı ortaklı LLC'ler için yıllık zorunlu beyanname. Bu form, ABD'deki şirketinizin yabancı ortakları ve yabancı ilişkili taraflarla işlemleri hakkında bilgi verir.</p>
              </div>
            </div>
            
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <div>
                <h5 class="text-sm font-medium text-gray-800">1040-NR Formu</h5>
                <p class="text-sm text-gray-600">ABD'de yerleşik olmayan yabancıların (Non-Resident Aliens) gelir beyanı için kullanılan formdur. ABD'de gelir elde eden ancak ABD vatandaşı veya yerleşik olmayan kişiler için gereklidir.</p>
              </div>
            </div>
            
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <div>
                <h5 class="text-sm font-medium text-gray-800">Vergi Dosyalama ve Danışmanlık Hizmeti</h5>
                <p class="text-sm text-gray-600">ABD vergi sistemine uyum sağlamanız için uzman danışmanlık desteği. Tüm vergi formlarınızın doğru ve zamanında doldurulmasını sağlar.</p>
              </div>
            </div>
          </div>
        </div>
        
        <div class="mb-5">
          <h4 class="font-medium text-gray-800 mb-3">Vergi Paketinin Avantajları</h4>
          
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3 mb-5">
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <p class="text-sm text-gray-700">Vergi cezalarından kaçınma</p>
            </div>
            
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <p class="text-sm text-gray-700">IRS ile tam uyumluluk</p>
            </div>
            
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <p class="text-sm text-gray-700">Profesyonel danışmanlık desteği</p>
            </div>
            
            <div class="flex items-start">
              <svg class="w-5 h-5 text-black mt-0.5 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
              </svg>
              <p class="text-sm text-gray-700">Zaman tasarrufu ve kolaylık</p>
            </div>
          </div>
        </div>
        
        <div class="flex items-center p-5 bg-blue-50 rounded-lg border-l-4 border-blue-500">
          <svg class="w-5 h-5 text-blue-600 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
          </svg>
          <div>
            <p class="text-sm text-blue-800 font-medium">Vergi yükümlülüklerinizi kolayca yerine getirin ve işletmenizi IRS ile tam uyumlu hale getirin!</p>
          </div>
        </div>
      </div>
    </div>
  </div>
  
  <!-- Paket Seçim Uyarı Popup -->
  <div id="uscompany-package-warning" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl max-w-md w-full mx-4 p-6 shadow-xl">
      <div class="mb-5 text-center">
        <svg class="w-16 h-16 text-amber-500 mx-auto mb-4" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-2 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
        </svg>
        <h3 class="text-xl font-bold text-gray-800 mb-2">Ek Paket Seçilmedi</h3>
        <p class="text-gray-600 mt-2">Şirketiniz için hiçbir ek paket seçmediniz. Vergi paketi, şirketinizin yasal yükümlülüklerini yerine getirmenize yardımcı olur.</p>
      </div>
      
      <div class="bg-amber-50 border-l-4 border-amber-500 p-4 mb-5">
        <div class="flex">
          <svg class="h-5 w-5 text-amber-600 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
          </svg>
          <p class="text-sm text-amber-800">
            Vergi paketi ve ITIN başvurusu gibi hizmetler, şirket kuruluşu sonrası yasal süreçlerde size yardımcı olur ve olası cezaları önler.
          </p>
        </div>
      </div>
      
      <div class="flex justify-end space-x-3">
        <button id="uscompany-warning-back" class="px-4 py-2 text-gray-700 bg-gray-100 hover:bg-gray-200 rounded-lg transition-all">
          Geri Dön
        </button>
        <button id="uscompany-warning-continue" class="px-4 py-2 text-white bg-black hover:bg-gray-800 rounded-lg transition-all">
          Devam Et
        </button>
      </div>
    </div>
  </div>
  
  <!-- Başarılı Kayıt Popup -->
  <div id="uscompany-success-popup" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl max-w-md w-full mx-4 p-6 shadow-xl text-center">
      <svg class="w-20 h-20 text-green-500 mx-auto mb-4" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
      </svg>
      <h3 class="text-xl font-bold text-gray-800 mb-2">Kayıt İşleminiz Tamamlandı</h3>
      <p class="text-gray-600 mb-5">Şirket kurma talebiniz başarıyla alındı. Ekibimiz en kısa sürede sizinle iletişime geçecektir.</p>
      
      <div class="bg-green-50 border-l-4 border-green-500 p-4 mb-6 text-left">
        <div class="flex">
          <svg class="h-5 w-5 text-green-600 mr-3 flex-shrink-0" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path>
          </svg>
          <p class="text-sm text-green-800">
            Kayıt detaylarınız e-posta adresinize gönderilmiştir. Destek ekibimiz işlemlerin ilerleyişi hakkında sizi bilgilendirecektir.
          </p>
        </div>
      </div>
      
      <a href="./" class="inline-block w-full py-3 bg-black text-white font-medium rounded-lg hover:bg-gray-800 transition-all">
        Ana Sayfaya Dön
      </a>
    </div>
  </div>
  
  <!-- Şirket Tipi Yardım Popup -->
  <div id="company-type-help-popup" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-xl shadow-lg w-full max-w-3xl mx-4 p-6">
      <div class="flex justify-between items-center mb-5">
        <h3 class="text-xl font-bold text-gray-800">Şirket Türü Seçim Rehberi</h3>
        <button id="company-type-help-close" class="text-gray-400 hover:text-gray-600">
          <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
          </svg>
        </button>
      </div>
      
      <div class="overflow-y-auto max-h-[70vh] pr-2">
        <div class="space-y-6">
          <div class="border-b border-gray-200 pb-6">
            <h4 class="text-lg font-medium text-gray-800 mb-3">Limited Liability Company (LLC)</h4>
            <p class="text-gray-600 mb-4">LLC, kuruluşu ve işletilmesi en kolay şirket türüdür. Kişisel varlıklarınızı korur ve vergi konusunda esneklik sağlar.</p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-4">
              <div>
                <h5 class="font-medium text-gray-800 mb-2">Avantajları:</h5>
                <ul class="list-disc list-inside space-y-1 text-sm text-gray-600">
                  <li>Sınırlı sorumluluk koruması</li>
                  <li>Basit yönetim yapısı</li>
                  <li>Pass-through vergilendirme</li>
                  <li>Daha az kağıt işi ve raporlama</li>
                  <li>Ortaklık yapısında esneklik</li>
                </ul>
              </div>
              <div>
                <h5 class="font-medium text-gray-800 mb-2">En uygun olduğu durumlar:</h5>
                <ul class="list-disc list-inside space-y-1 text-sm text-gray-600">
                  <li>Küçük ve orta ölçekli işletmeler</li>
                  <li>Gayrimenkul yatırımları</li>
                  <li>Aile işletmeleri</li>
                  <li>Tek kişilik işletmeler</li>
                  <li>Yeni başlayan girişimler</li>
                </ul>
              </div>
            </div>
          </div>
          
          <div class="border-b border-gray-200 pb-6">
            <h4 class="text-lg font-medium text-gray-800 mb-3">General Corporation (C-Corp)</h4>
            <p class="text-gray-600 mb-4">C-Corp, hisse senedi ihraç edebilen, halka açılmaya uygun, daha karmaşık bir yapıya sahip şirket türüdür.</p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-4">
              <div>
                <h5 class="font-medium text-gray-800 mb-2">Avantajları:</h5>
                <ul class="list-disc list-inside space-y-1 text-sm text-gray-600">
                  <li>Sermaye toplama kolaylığı</li>
                  <li>Hisse senedi dağıtımı</li>
                  <li>Yabancı ortaklar için daha uygun</li>
                  <li>Potansiyel halka arz</li>
                  <li>Bazı durumlarda vergi avantajı</li>
                </ul>
              </div>
              <div>
                <h5 class="font-medium text-gray-800 mb-2">En uygun olduğu durumlar:</h5>
                <ul class="list-disc list-inside space-y-1 text-sm text-gray-600">
                  <li>Halka açılmayı planlayan şirketler</li>
                  <li>Yatırımcılardan sermaye toplamayı hedefleyenler</li>
                  <li>Birden fazla hisse sınıfı oluşturmak isteyenler</li>
                  <li>Büyüme odaklı teknoloji şirketleri</li>
                  <li>Uluslararası iş yapan şirketler</li>
                </ul>
              </div>
            </div>
          </div>
          
          <div class="border-b border-gray-200 pb-6">
            <h4 class="text-lg font-medium text-gray-800 mb-3">Karşılaştırma Tablosu</h4>
            <div class="overflow-x-auto">
              <table class="min-w-full border border-gray-200 text-sm">
                <thead>
                  <tr class="bg-gray-50">
                    <th class="py-2 px-4 border-b text-left font-semibold">Özellik</th>
                    <th class="py-2 px-4 border-b text-left font-semibold">LLC</th>
                    <th class="py-2 px-4 border-b text-left font-semibold">C-Corp</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td class="py-3 px-4 border-b font-medium">Vergilendirme</td>
                    <td class="py-3 px-4 border-b">Pass-through (Gelir sahibin vergi beyanında)</td>
                    <td class="py-3 px-4 border-b">Çifte vergilendirme (Şirket ve hissedar seviyesinde)</td>
                  </tr>
                  <tr>
                    <td class="py-3 px-4 border-b font-medium">Yönetim Yapısı</td>
                    <td class="py-3 px-4 border-b">Esnek, resmi gereklilikler az</td>
                    <td class="py-3 px-4 border-b">Resmi, yönetim kurulu ve yıllık toplantılar gerekli</td>
                  </tr>
                  <tr>
                    <td class="py-3 px-4 border-b font-medium">Sermaye Toplama</td>
                    <td class="py-3 px-4 border-b">Sınırlı</td>
                    <td class="py-3 px-4 border-b">Geniş imkanlar (Hisse senedi ihracı)</td>
                  </tr>
                  <tr>
                    <td class="py-3 px-4 border-b font-medium">Yabancı Yatırımcı</td>
                    <td class="py-3 px-4 border-b">Bazı sınırlamalar</td>
                    <td class="py-3 px-4 border-b">Daha uygun</td>
                  </tr>
                  <tr>
                    <td class="py-3 px-4 border-b font-medium">Raporlama</td>
                    <td class="py-3 px-4 border-b">Daha az evrak işi</td>
                    <td class="py-3 px-4 border-b">Kapsamlı raporlama gereklilikleri</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
          
          <div class="text-center">
            <button id="uscompany-select-llc" class="px-6 py-3 bg-black text-white rounded-lg hover:bg-gray-800 transition-all mr-3">
              LLC Seç
            </button>
            <button id="uscompany-select-ccorp" class="px-6 py-3 bg-black text-white rounded-lg hover:bg-gray-800 transition-all">
              C-Corp Seç
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Veritabanından gelen fiyatları JavaScript tarafında kullanabilmek için
var servicePrices = {
    companySetupLLC: <?php echo $prices['company_setup_llc']; ?>,
    companySetupCCorp: <?php echo $prices['company_setup_ccorp']; ?>,
    taxPackage: <?php echo $prices['tax_package']; ?>,
    itinService: <?php echo $prices['itin_service']; ?>,
    einApplication: <?php echo $prices['ein_application']; ?>,
    addressPackage: <?php echo $prices['address_package']; ?>,
    expressItin: <?php echo $prices['express_itin']; ?>,
    consultingService: <?php echo $prices['consulting_service']; ?>,
    consulting30Min: <?php echo $prices['consulting_30_min']; ?>,
    stateReport: <?php echo $prices['state_report']; ?>,
    wyomingStateFee: <?php echo $prices['wyoming_state_fee']; ?>,
    delawareStateFee: <?php echo $prices['delaware_state_fee']; ?>,
    nevadaStateFee: <?php echo $prices['nevada_state_fee']; ?>,
    stripeSetup: <?php echo $prices['stripe_setup']; ?>,
    payoneerSetup: <?php echo $prices['payoneer_setup']; ?>,
    mercurySetup: <?php echo $prices['mercury_setup']; ?>,
    wiseSetup: <?php echo $prices['wise_setup']; ?>,
    paypalSetup: <?php echo $prices['paypal_setup']; ?>,
    websiteSetup: <?php echo $prices['website_setup']; ?>
};
</script>