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

?>
<?php
include "header.php";
?>
          <main
            class="w-full px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12"
          >
            <!-- write your code here-->
            <div class="2xl:flex 2xl:space-x-[48px]">
              <section class="mb-6 2xl:mb-0 2xl:flex-1">
<!-- Şirket Kurma İşlem Adımları -->
<div class="w-full bg-white rounded-lg shadow-sm">
<?php
include "form.php";
?>
</div>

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
    <script src="./assets/js/chart.js"></script>
<script>
  // Form iyileştirmeleri için ek JavaScript

document.addEventListener('DOMContentLoaded', function() {
  // Input alanları animasyonu
  const inputFields = document.querySelectorAll('.uscompany-form-group input, .uscompany-form-group select');
  
  inputFields.forEach(input => {
    // Focus animasyonu
    input.addEventListener('focus', function() {
      this.closest('.uscompany-form-group').classList.add('active-field');
    });
    
    input.addEventListener('blur', function() {
      this.closest('.uscompany-form-group').classList.remove('active-field');
    });
    
    // Input değiştiğinde label'ı daha belirgin hale getir
    input.addEventListener('input', function() {
      if (this.value.trim() !== '') {
        this.classList.add('has-value');
      } else {
        this.classList.remove('has-value');
      }
    });
    
    // Sayfa yüklendiğinde değeri olan alanlar için sınıf ekle
    if (input.value.trim() !== '') {
      input.classList.add('has-value');
    }
  });
  
  // Şirket türü kartları için hover ve seçim efektleri
  const typeCards = document.querySelectorAll('.uscompany-type-card');
  typeCards.forEach(card => {
    card.addEventListener('mouseenter', function() {
      this.classList.add('card-hover');
    });
    
    card.addEventListener('mouseleave', function() {
      this.classList.remove('card-hover');
    });
    
    card.addEventListener('click', function() {
      typeCards.forEach(c => c.classList.remove('card-selected'));
      this.classList.add('card-selected');
    });
  });
  
  // Eyalet kartları için hover ve seçim efektleri
  const stateCards = document.querySelectorAll('.uscompany-state-card');
  stateCards.forEach(card => {
    card.addEventListener('mouseenter', function() {
      this.classList.add('card-hover');
    });
    
    card.addEventListener('mouseleave', function() {
      this.classList.remove('card-hover');
    });
    
    card.addEventListener('click', function() {
      stateCards.forEach(c => c.classList.remove('card-selected'));
      this.classList.add('card-selected');
    });
  });
  
  // Checkbox ve radiobutton görsellerini iyileştir
  const checkboxes = document.querySelectorAll('.uscompany-checkbox');
  checkboxes.forEach(checkbox => {
    checkbox.addEventListener('change', function() {
      const parentCard = this.closest('.uscompany-form-card');
      if (parentCard) {
        if (this.checked) {
          parentCard.classList.add('card-checked');
        } else {
          parentCard.classList.remove('card-checked');
        }
      }
    });
    
    // Sayfa yüklendiğinde seçili olanları kontrol et
    if (checkbox.checked) {
      const parentCard = checkbox.closest('.uscompany-form-card');
      if (parentCard) {
        parentCard.classList.add('card-checked');
      }
    }
  });
  
  // Adım geçişlerinde animasyon
  const nextButtons = document.querySelectorAll('[id^="uscompany-step-"][id$="-next"]');
  nextButtons.forEach(button => {
    button.addEventListener('click', function() {
      const currentStep = parseInt(this.id.match(/step-(\d+)-next/)[1]);
      
      // Animasyon için mevcut adımı gizle
      document.getElementById(`uscompany-step-${currentStep}`).classList.add('step-exit');
      
      // Animasyon tamamlandıktan sonra varsayılan adım geçişini gerçekleştir
      setTimeout(() => {
        document.getElementById(`uscompany-step-${currentStep}`).classList.remove('step-exit');
      }, 300);
    });
  });
  
  // Telefon numarası giriş formatı iyileştirmesi
  const phoneInput = document.getElementById('uscompany-phone');
  if (phoneInput) {
    phoneInput.addEventListener('input', function(e) {
      let input = e.target.value.replace(/\D/g, '').substring(0, 10);
      let formatted = '';
      
      if (input.length > 0) {
        formatted = input.match(/(\d{0,3})(\d{0,3})(\d{0,4})/).slice(1).filter(Boolean).join(' ');
      }
      
      e.target.value = formatted;
    });
  }
  
  // Kredi kartı formatı iyileştirmesi
  const cardInput = document.getElementById('uscompany-card-number');
  if (cardInput) {
    cardInput.addEventListener('input', function(e) {
      let input = e.target.value.replace(/\D/g, '').substring(0, 16);
      let formatted = '';
      
      for (let i = 0; i < input.length; i++) {
        if (i > 0 && i % 4 === 0) {
          formatted += ' ';
        }
        formatted += input[i];
      }
      
      e.target.value = formatted;
      
      // Kart tipini belirle
      const firstDigit = input.charAt(0);
      const firstTwoDigits = parseInt(input.substring(0, 2));
      
      // Visa, Mastercard, Amex vs. için özel sınıflar eklenebilir
      cardInput.className = 'w-full h-11 px-4 rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all';
      
      if (firstDigit === '4') {
        cardInput.classList.add('card-visa');
      } else if (firstDigit === '5' && firstTwoDigits >= 51 && firstTwoDigits <= 55) {
        cardInput.classList.add('card-mastercard');
      } else if (firstDigit === '3' && (input.charAt(1) === '4' || input.charAt(1) === '7')) {
        cardInput.classList.add('card-amex');
      }
    });
  }
  
  // Tarih formatı iyileştirmesi
  const dateInput = document.getElementById('uscompany-card-expiry');
  if (dateInput) {
    dateInput.addEventListener('input', function(e) {
      let input = e.target.value.replace(/\D/g, '').substring(0, 4);
      let formatted = '';
      
      if (input.length > 0) {
        if (input.length <= 2) {
          formatted = input;
        } else {
          // Ay kontrol ediliyor
          let month = parseInt(input.substring(0, 2));
          if (month > 12) {
            month = 12;
          }
          if (month === 0) {
            month = 1;
          }
          
          month = month.toString().padStart(2, '0');
          const year = input.substring(2);
          
          formatted = month + '/' + year;
        }
      }
      
      e.target.value = formatted;
    });
  }
  
  // Genel UI iyileştirmeleri
  // İlerleme çubuğunu daha belirgin hale getir
  const progressBar = document.querySelector('.uscompany-progress');
  if (progressBar) {
    progressBar.style.height = '4px';
  }
  
  // Ek sınıf ve iyileştirmeler
  document.querySelectorAll('.uscompany-form-card').forEach(card => {
    card.classList.add('form-card-enhanced');
  });
  
  // Özel form doğrulamaları
  document.querySelectorAll('.uscompany-form-group input[required]').forEach(input => {
    input.addEventListener('blur', function() {
      if (this.value.trim() === '') {
        this.classList.add('input-error');
        
        // Hata mesajı göster
        let errorMsg = this.parentElement.querySelector('.error-message');
        if (!errorMsg) {
          errorMsg = document.createElement('p');
          errorMsg.className = 'error-message text-red-500 text-xs mt-1';
          errorMsg.textContent = 'Bu alan zorunludur';
          this.parentElement.appendChild(errorMsg);
        }
      } else {
        this.classList.remove('input-error');
        
        // Hata mesajını kaldır
        const errorMsg = this.parentElement.querySelector('.error-message');
        if (errorMsg) {
          errorMsg.remove();
        }
      }
    });
  });
});
</script>
<script>
  // Sayfayı otomatik olarak yukarı kaydırmak için daha basit çözüm
document.addEventListener('DOMContentLoaded', function() {
  // Tüm ileri ve geri butonlarını seç
  const allButtons = document.querySelectorAll('[id^="uscompany-step-"][id$="-next"], [id^="uscompany-step-"][id$="-prev"]');
  
  // Her butona tıklama olayı ekle
  allButtons.forEach(button => {
    button.addEventListener('click', function() {
      // Kısa bir gecikme ile sayfayı yukarı kaydır (animasyonların tamamlanması için)
      setTimeout(function() {
        // Form container'ını bul
        const formContainer = document.querySelector('.uscompany-form-container');
        
        if (formContainer) {
          // Form container'ına kaydır
          formContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
          // Form container bulunamazsa sayfanın üstüne kaydır
          window.scrollTo({ top: 0, behavior: 'smooth' });
        }
      }, 300); // Animasyonların tamamlanması için 300ms bekle
    });
  });
  
  // Mevcut goToStep fonksiyonunu genişletme (eğer varsa)
  if (typeof window.goToStep === 'function') {
    // Orijinal fonksiyonu sakla
    const originalGoToStep = window.goToStep;
    
    // Fonksiyonu üzerine yaz
    window.goToStep = function(step) {
      // Orijinal fonksiyonu çağır
      originalGoToStep(step);
      
      // Sayfayı yukarı kaydır
      setTimeout(function() {
        const formContainer = document.querySelector('.uscompany-form-container');
        if (formContainer) {
          formContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
      }, 300);
    };
  }
});
</script>
  <script>
// Amerika Şirket Kurma Formu - JavaScript
// Amerika Şirket Kurma Formu - JavaScript
document.addEventListener('DOMContentLoaded', function() {
  // Form verileri
  const formData = {
    personal: {
      first_name: '',
      last_name: '',
      phone: '',
      birth_date: ''
    },
    company: {
      type: '',
      partner_count: 1,
      state: 'wyoming',
      company_name: ''
    },
    services: {
      tax_package: false,
      itin_service: false,
      ein_application: false,
      express_itin: false,
      address_package: false,
      consulting_service: false,
      consulting_30_min: false,
      accounting_service: false,
      fincen_boi_report: false,
      state_report: false,
      us_phone_number: false,
      website_setup: false,
      mail_forwarding: false,
      // Ek paket servisleri
      stripe: false,
      paypal: false,
      payoneer: false,
      mercury: false,
      wise: false
    },
    partners: [], // Ortak bilgileri için dizi
    payment: {
      method: 'credit_card',
      terms_accepted: false
    },
    pricing: {
      subtotal: 0,
      state_fee: 100, // Default Wyoming state fee
      total: 0
    },
    referral: {
    has_referral: <?php echo $hasReferral ? 'true' : 'false'; ?>,
    referral_id: <?php echo $hasReferral ? $referralInfo['id'] : 'null'; ?>
  }
  };

  // DOM Elemanları
  const currentStepIndicator = document.getElementById('uscompany-current-step');
  const progressBar = document.querySelector('.uscompany-progress');
  const steps = document.querySelectorAll('.uscompany-step');
  const stepContents = document.querySelectorAll('.uscompany-step-content');
  
  // Butonlar
  const step1NextBtn = document.getElementById('uscompany-step-1-next');
  const step2PrevBtn = document.getElementById('uscompany-step-2-prev');
  const step2NextBtn = document.getElementById('uscompany-step-2-next');
  const step3PrevBtn = document.getElementById('uscompany-step-3-prev');
  const step3NextBtn = document.getElementById('uscompany-step-3-next');
  const step4PrevBtn = document.getElementById('uscompany-step-4-prev');
  const step4NextBtn = document.getElementById('uscompany-step-4-next');
  const step4_5PrevBtn = document.getElementById('uscompany-step-4-5-prev');
  const step4_5NextBtn = document.getElementById('uscompany-step-4-5-next');
  const step5PrevBtn = document.getElementById('uscompany-step-5-prev');
  
  // Form elemanları
  const firstNameInput = document.getElementById('uscompany-first-name');
  const lastNameInput = document.getElementById('uscompany-last-name');
  const phoneInput = document.getElementById('uscompany-phone');
  const birthDateInput = document.getElementById('uscompany-birth-date');
  const partnerCount = document.getElementById('uscompany-partner-count');
  const stateCards = document.querySelectorAll('.uscompany-state-card');
  const companyTypeCards = document.querySelectorAll('.uscompany-type-card');
  const companyNameInput = document.getElementById('uscompany-company-name');
  
  // Ödeme elemanları
  const paymentMethodRadios = document.querySelectorAll('input[name="uscompany-payment-method"]');
  const creditCardForm = document.querySelector('.uscompany-creditcard-form');
  const bankTransferInfo = document.querySelector('.uscompany-banktransfer-info');
  
  // Checkboxes
  const taxPackageCheckbox = document.getElementById('uscompany-tax-package');
  const itinServiceCheckbox = document.getElementById('uscompany-itin-application');
  const einApplicationCheckbox = document.getElementById('uscompany-ein-application');
  const addressPackageCheckbox = document.getElementById('uscompany-address-package');
  const fincenBoiCheckbox = document.getElementById('uscompany-fincen-boi');
  const consultingCheckbox = document.getElementById('uscompany-consulting');
  const expressItinCheckbox = document.getElementById('uscompany-express-itin');
  const accountingCheckbox = document.getElementById('uscompany-accounting');
  const consulting30Checkbox = document.getElementById('uscompany-consulting-30');
  const stateReportCheckbox = document.getElementById('uscompany-state-report');
  const termsCheckbox = document.getElementById('uscompany-terms');
  
  // Ek hizmet checkboxları
  const stripeCheckbox = document.getElementById('uscompany-stripe');
  const payoneerCheckbox = document.getElementById('uscompany-payoneer');
  const mercuryCheckbox = document.getElementById('uscompany-mercury');
  const wiseCheckbox = document.getElementById('uscompany-wise');
  const paypalCheckbox = document.getElementById('uscompany-paypal');
  const websiteCheckbox = document.getElementById('uscompany-website');
  
  // Partnerler için gerekli dom elemanları
  const partnersPopup = document.getElementById('partners-popup');
  const partnerForms = document.getElementById('partner-forms');
  const closePopupButton = document.getElementById('close-popup');
  const savePartnersButton = document.getElementById('save-partners');
  
  // Popuplar
  const packageWarningPopup = document.getElementById('uscompany-package-warning');
  const warningBackBtn = document.getElementById('uscompany-warning-back');
  const warningContinueBtn = document.getElementById('uscompany-warning-continue');
  const successPopup = document.getElementById('uscompany-success-popup');
  
  // Özet alanları
  const summaryName = document.getElementById('uscompany-summary-name');
  const summaryPhone = document.getElementById('uscompany-summary-phone');
  const summaryType = document.getElementById('uscompany-summary-type');
  const summaryState = document.getElementById('uscompany-summary-state');
  const summaryPartners = document.getElementById('uscompany-summary-partners');
  const summaryCompanyName = document.getElementById('uscompany-summary-companyname');
  const summaryServices = document.getElementById('uscompany-summary-services');
  const summarySubtotal = document.getElementById('uscompany-summary-subtotal');
  const summaryStateFee = document.getElementById('uscompany-summary-statefee');
  const summaryTotal = document.getElementById('uscompany-summary-total');
  
  // Diğer elemanlar
  const completeOrderBtn = document.getElementById('uscompany-complete-order');
  const referenceNumber = document.getElementById('uscompany-reference-number');
  
  // =================== ADIM GEÇİŞ BUTONLARI ===================
  
  // Adım 1 Next Butonu
  if (step1NextBtn) {
    step1NextBtn.addEventListener('click', function() {
      if (validateStep1()) {
        goToStep(2);
      }
    });
  }
  
  // Adım 2 Prev Butonu
  if (step2PrevBtn) {
    step2PrevBtn.addEventListener('click', function() {
      goToStep(1);
    });
  }
  
  // Adım 2 Next Butonu
  if (step2NextBtn) {
    step2NextBtn.addEventListener('click', function() {
      if (validateStep2()) {
        goToStep(3);
      }
    });
  }
  
  // Adım 3 Prev Butonu
  if (step3PrevBtn) {
    step3PrevBtn.addEventListener('click', function() {
      goToStep(2);
    });
  }
  
  // Adım 3 Next Butonu
  if (step3NextBtn) {
    step3NextBtn.addEventListener('click', function() {
      if (validateStep3()) {
        goToStep(4);
      }
    });
  }
  
  // Adım 4 Prev Butonu
  if (step4PrevBtn) {
    step4PrevBtn.addEventListener('click', function() {
      goToStep(3);
    });
  }
  
  // Adım 4 Next Butonu
// Adım 4 Next Butonu
if (step4NextBtn) {
  step4NextBtn.addEventListener('click', function() {
    if (validateStep4()) {
      // Servislerin doğru kaydedildiğini kontrol et
      console.log("Adım 4'ten 4.5'e geçerken servisler:", formData.services);
      
      // En az bir servis seçilip seçilmediğini kontrol et
      if (!anyServiceSelected()) {
        // Hiçbir hizmet seçilmemiş, uyarı göster
        packageWarningPopup.classList.remove('hidden');
      } else {
        // Ek Hizmetler adımına geç (4.5)
        goToStep(4.5);
      }
    }
  });
}
  
  // Adım 4.5 Prev Butonu
  if (step4_5PrevBtn) {
    step4_5PrevBtn.addEventListener('click', function() {
      goToStep(4);
    });
  }
  
  // Adım 4.5 Next Butonu
  if (step4_5NextBtn) {
    step4_5NextBtn.addEventListener('click', function() {
      // Son adıma geç
      goToStep(5);
    });
  }
  
  // Adım 5 Prev Butonu
  if (step5PrevBtn) {
    step5PrevBtn.addEventListener('click', function() {
      goToStep(4.5);
    });
  }
  
  // =================== ADIMA GEÇİŞ FONKSİYONU ===================
  
  // Adıma geçiş fonksiyonu
  function goToStep(step) {
    // Adım numarasını sakla
    currentStep = step;
    
    // Görünen adım numarasını ayarla (4.5 adımını 4 olarak göster)
    let displayStep = Math.floor(step);
    if (displayStep > 5) displayStep = 5;
    currentStepIndicator.textContent = displayStep;
    
    // Progress bar güncelle
    let progress;
    if (step === 4.5) {
      // Adım 4.5 için ilerleme çubuğunu %87.5 olarak göster
      progress = 87.5;
    } else {
      // Normal adımlar için ilerleme yüzdesi
      progress = ((displayStep - 1) / 4) * 100;
    }
    progressBar.style.width = `${progress}%`;
    
    // Adım göstergelerini güncelle
    steps.forEach((stepEl, index) => {
      const stepNum = index + 1;
      const stepCircle = stepEl.querySelector('.uscompany-step-circle');
      const stepNumber = stepEl.querySelector('.uscompany-step-number');
      const stepCheck = stepEl.querySelector('.uscompany-step-check');
      const stepText = stepEl.querySelector('p');
      
      if (stepNum < displayStep || (step === 4.5 && stepNum === 4)) {
        // Tamamlanmış adım
        stepCircle.classList.remove('bg-gray-200', 'text-gray-600');
        stepCircle.classList.add('bg-black', 'text-black');
        stepNumber.classList.add('hidden');
        stepCheck.classList.remove('hidden');
        stepText.classList.remove('text-gray-500');
        stepText.classList.add('text-black');
      } else if (stepNum === displayStep && step !== 4.5) {
        // Aktif adım
        stepCircle.classList.remove('bg-gray-200', 'text-gray-600');
        stepCircle.classList.add('bg-black', 'text-white');
        stepNumber.classList.remove('hidden');
        stepCheck.classList.add('hidden');
        stepText.classList.remove('text-gray-500');
        stepText.classList.add('text-black-500');
      } else {
        // Henüz tamamlanmamış adım
        stepCircle.classList.remove('bg-emerald-500', 'text-white');
        stepCircle.classList.add('bg-gray-200', 'text-gray-600');
        stepNumber.classList.remove('hidden');
        stepCheck.classList.add('hidden');
        stepText.classList.remove('text-emerald-500');
        stepText.classList.add('text-gray-500');
      }
    });
    
    // Adım içeriklerini güncelle - önce hepsini gizle
    stepContents.forEach((content) => {
      content.classList.add('hidden');
    });
    
    // Gösterilecek adım içeriğini belirle
    if (step === 4.5) {
      // 4.5 adımı için özel durum - gizli adım
      document.getElementById('uscompany-step-4-5').classList.remove('hidden');
    } else {
      // Normal adımlar
      document.getElementById(`uscompany-step-${displayStep}`).classList.remove('hidden');
    }
    
    // Adım 5'e geçildiğinde özeti güncelle
    if (step === 5) {
      updateSummary();
    }
  }
  
  // =================== FORM VALİDASYON ===================
  
  // Adım 1 doğrulama
  function validateStep1() {
    const firstName = firstNameInput.value.trim();
    const lastName = lastNameInput.value.trim();
    const phone = phoneInput.value.trim();
    const birthDate = birthDateInput.value;
    
    let isValid = true;
    let errorMessage = '';
    
    if (!firstName) {
      errorMessage += 'Ad alanı boş bırakılamaz.\n';
      isValid = false;
    }
    
    if (!lastName) {
      errorMessage += 'Soyad alanı boş bırakılamaz.\n';
      isValid = false;
    }
    
    if (!phone) {
      errorMessage += 'Telefon alanı boş bırakılamaz.\n';
      isValid = false;
    }
    
    if (!birthDate) {
      errorMessage += 'Doğum tarihi alanı boş bırakılamaz.\n';
      isValid = false;
    }
    
    if (!isValid) {
      alert(errorMessage);
      return false;
    }
    
    // Form verilerini güncelle
    formData.personal.first_name = firstName;
    formData.personal.last_name = lastName;
    formData.personal.phone = phone;
    formData.personal.birth_date = birthDate;
    
    return true;
  }
  
  // Adım 2 doğrulama
  function validateStep2() {
    // Şirket tipi seçilmesi zorunlu
    if (!formData.company.type) {
      alert('Lütfen bir şirket tipi seçin.');
      return false;
    }
    return true;
  }
  
  // Adım 3 doğrulama
  function validateStep3() {
    // Şirket ismi opsiyonel
    formData.company.company_name = companyNameInput ? companyNameInput.value.trim() : '';
    return true;
  }
  
// Adım 4'deki tüm checkbox'lar için kontrol
function validateStep4() {
  // Checkbox durumlarını kontrol et ve formData'ya yansıt
  if (taxPackageCheckbox) {
    formData.services.tax_package = taxPackageCheckbox.checked;
    console.log("Tax package: ", formData.services.tax_package);
  }
  
  if (itinServiceCheckbox) {
    formData.services.itin_service = itinServiceCheckbox.checked;
    console.log("ITIN service: ", formData.services.itin_service);
  }
  
  if (einApplicationCheckbox) {
    formData.services.ein_application = einApplicationCheckbox.checked;
    console.log("EIN application: ", formData.services.ein_application);
  }
  
  if (addressPackageCheckbox) {
    formData.services.address_package = addressPackageCheckbox.checked;
  }
  
  // Diğer checkbox'ları da kontrol et
  if (expressItinCheckbox) formData.services.express_itin = expressItinCheckbox.checked;
  if (consultingCheckbox) formData.services.consulting_service = consultingCheckbox.checked;
  if (consulting30Checkbox) formData.services.consulting_30_min = consulting30Checkbox.checked;
  if (accountingCheckbox) formData.services.accounting_service = accountingCheckbox.checked;
  if (fincenBoiCheckbox) formData.services.fincen_boi_report = fincenBoiCheckbox.checked;
  if (stateReportCheckbox) formData.services.state_report = stateReportCheckbox.checked;
  
  // Ek servisler
  if (stripeCheckbox) formData.services.stripe = stripeCheckbox.checked;
  if (payoneerCheckbox) formData.services.payoneer = payoneerCheckbox.checked;
  if (mercuryCheckbox) formData.services.mercury = mercuryCheckbox.checked;
  if (wiseCheckbox) formData.services.wise = wiseCheckbox.checked;
  if (paypalCheckbox) formData.services.paypal = paypalCheckbox.checked;
  if (websiteCheckbox) formData.services.website_setup = websiteCheckbox.checked;
  
  updatePricing();
  return true;
}
  
  // Hizmet seçimi kontrolü
  function anyServiceSelected() {
    return formData.services.tax_package || 
           formData.services.itin_service || 
           formData.services.ein_application || 
           formData.services.address_package ||
           formData.services.consulting_service ||
           formData.services.consulting_30_min ||
           formData.services.accounting_service ||
           formData.services.fincen_boi_report ||
           formData.services.state_report ||
           formData.services.express_itin;
  }
  
  // Servis bağımlılık kontrolü
 // Servis bağımlılık kontrolü
function checkServiceDependency(serviceKey, requiredService) {
  // Debug için - formData'daki servis değerlerini kontrol et
  console.log("EIN durumu:", formData.services.ein_application);
  console.log("ITIN durumu:", formData.services.itin_service);
  
  // requiredService bir dizi olabilir: ['ein_application', 'itin_service'] gibi
  if (Array.isArray(requiredService)) {
    for (const service of requiredService) {
      if (!formData.services[service]) {
        const serviceName = getServiceDisplayName(service);
        alert(`Bu hizmeti seçebilmek için önce ${serviceName} seçeneğini eklemelisiniz.`);
        return false;
      }
    }
    return true;
  } else {
    // Tekil servis kontrolü
    if (!formData.services[requiredService]) {
      const serviceName = getServiceDisplayName(requiredService);
      alert(`Bu hizmeti seçebilmek için önce ${serviceName} seçeneğini eklemelisiniz.`);
      return false;
    }
    return true;
  }
}
  
  // Servis adını görüntülenebilir formatta döndür
  function getServiceDisplayName(serviceKey) {
    const serviceNames = {
      'ein_application': 'EIN (Employer Identification Number)',
      'itin_service': 'ITIN (Individual Taxpayer Identification Number)'
    };
    
    return serviceNames[serviceKey] || serviceKey;
  }
  
  // =================== CHECKBOX EVENTS ===================
  
  // Vergi Paketi seçildiğinde ITIN ve EIN için özel durum
  if (taxPackageCheckbox) {
    taxPackageCheckbox.addEventListener('change', function() {
      formData.services.tax_package = this.checked;
      updatePricing();
    });
  }
  
  // ITIN Başvurusu
  if (itinServiceCheckbox) {
    itinServiceCheckbox.addEventListener('change', function() {
      formData.services.itin_service = this.checked;
      updatePricing();
    });
  }
  
  // EIN Başvurusu
// EIN Başvurusu
if (einApplicationCheckbox) {
  einApplicationCheckbox.addEventListener('change', function() {
    formData.services.ein_application = this.checked;
    console.log("EIN değişti:", formData.services.ein_application); // Debug için
    updatePricing();
  });
}
  
  // Adres Paketi
  if (addressPackageCheckbox) {
    addressPackageCheckbox.addEventListener('change', function() {
      formData.services.address_package = this.checked;
      updatePricing();
    });
  }
  
  // FinCEN BOI Raporu
  if (fincenBoiCheckbox) {
    fincenBoiCheckbox.addEventListener('change', function() {
      formData.services.fincen_boi_report = this.checked;
      updatePricing();
    });
  }
  
  // Danışmanlık
  if (consultingCheckbox) {
    consultingCheckbox.addEventListener('change', function() {
      formData.services.consulting_service = this.checked;
      updatePricing();
    });
  }
  
  // Ekspres ITIN
  if (expressItinCheckbox) {
    expressItinCheckbox.addEventListener('change', function() {
      formData.services.express_itin = this.checked;
      updatePricing();
    });
  }
  
  // Muhasebe Hizmeti
  if (accountingCheckbox) {
    accountingCheckbox.addEventListener('change', function() {
      formData.services.accounting_service = this.checked;
      updatePricing();
    });
  }
  
  // Danışmanlık (30 dk)
  if (consulting30Checkbox) {
    consulting30Checkbox.addEventListener('change', function() {
      formData.services.consulting_30_min = this.checked;
      updatePricing();
    });
  }
  
  // Eyalet Yıllık Rapor
  if (stateReportCheckbox) {
    stateReportCheckbox.addEventListener('change', function() {
      formData.services.state_report = this.checked;
      updatePricing();
    });
  }
  
  // =================== EK HİZMET BAĞIMLILIKLARI ===================
  
  // Stripe Hesap Açılışı (EIN gerektirir)
  if (stripeCheckbox) {
    stripeCheckbox.addEventListener('change', function() {
      if (this.checked && !checkServiceDependency('stripe', 'ein_application')) {
        this.checked = false;
        return;
      }
      
      formData.services.stripe = this.checked;
      updatePricing();
    });
  }
  
  // Payoneer (EIN gerektirir)
  if (payoneerCheckbox) {
    payoneerCheckbox.addEventListener('change', function() {
      if (this.checked && !checkServiceDependency('payoneer', 'ein_application')) {
        this.checked = false;
        return;
      }
      
      formData.services.payoneer = this.checked;
      updatePricing();
    });
  }
  
  // Mercury Bank (EIN gerektirir)
  if (mercuryCheckbox) {
    mercuryCheckbox.addEventListener('change', function() {
      if (this.checked && !checkServiceDependency('mercury', 'ein_application')) {
        this.checked = false;
        return;
      }
      
      formData.services.mercury = this.checked;
      updatePricing();
    });
  }
  
  // Wise (EIN gerektirir)
  if (wiseCheckbox) {
    wiseCheckbox.addEventListener('change', function() {
      if (this.checked && !checkServiceDependency('wise', 'ein_application')) {
        this.checked = false;
        return;
      }
      
      formData.services.wise = this.checked;
      updatePricing();
    });
  }
  
  // PayPal (EIN ve ITIN gerektirir)
  if (paypalCheckbox) {
    paypalCheckbox.addEventListener('change', function() {
      if (this.checked && !checkServiceDependency('paypal', ['ein_application', 'itin_service'])) {
        this.checked = false;
        return;
      }
      
      formData.services.paypal = this.checked;
      updatePricing();
    });
  }
  
  // Web Site (bağımlılık yok)
  if (websiteCheckbox) {
    websiteCheckbox.addEventListener('change', function() {
      formData.services.website_setup = this.checked;
      updatePricing();
    });
  }
  
  // =================== ŞİRKET BİLGİLERİ ===================
  
  // Şirket tipi seçimi
  if (companyTypeCards && companyTypeCards.length > 0) {
    companyTypeCards.forEach(card => {
      card.addEventListener('click', function() {
        const type = this.dataset.type;
        
        // Help butonu kontrolü
        if (type === 'help') {
          // Şirket tipi yardım popup'ını göster
          document.getElementById('company-type-help-popup').classList.remove('hidden');
          return;
        }
        
        // Diğer kartların seçimini kaldır
        companyTypeCards.forEach(c => {
          c.classList.remove('border-emerald-500');
          c.classList.add('border-transparent');
        });
        
        // Bu kartı seç
        this.classList.remove('border-transparent');
        this.classList.add('border-emerald-500');
        
        // Form verisini güncelle
        formData.company.type = type;
        updatePricing();
      });
    });
  }
  
  // Eyalet kartları seçimi
  if (stateCards && stateCards.length > 0) {
    stateCards.forEach(card => {
      card.addEventListener('click', function() {
        const state = this.dataset.state;
        
        // Diğer kartların seçimini kaldır
        stateCards.forEach(c => {
          c.classList.remove('border-emerald-500', 'bg-emerald-50');
          c.classList.add('border-transparent');
        });
        
        // Bu kartı seç
        this.classList.remove('border-transparent');
        this.classList.add('border-emerald-500', 'bg-emerald-50');
        
        // Form verisini güncelle
        formData.company.state = state;
        updateStateFee(state);
      });
    });
  }
  
  // Eyalet ücretini güncelle
 // Eyalet ücretini güncelle
function updateStateFee(state) {
  switch (state) {
    case 'wyoming':
      formData.pricing.state_fee = servicePrices.wyomingStateFee;
      break;
    case 'delaware':
      formData.pricing.state_fee = servicePrices.delawareStateFee;
      break;
    case 'nevada':
      formData.pricing.state_fee = servicePrices.nevadaStateFee;
      break;
    default:
      formData.pricing.state_fee = servicePrices.wyomingStateFee;
  }
  
  updatePricing();
}
  
  // Ortak sayısı değişikliği
  if (partnerCount) {
    partnerCount.addEventListener('change', function() {
      const partnerCountValue = parseInt(this.value);
      formData.company.partner_count = partnerCountValue;
      
      // Eğer 1'den fazla ortak seçildiyse popup'ı göster
      if (partnerCountValue > 1) {
        // Form alanlarını oluştur
        createPartnerForms(partnerCountValue);
        // Popup'ı göster
        if (partnersPopup) partnersPopup.classList.remove('hidden');
      }
    });
  }
  
  // Ortak formlarını oluştur
  function createPartnerForms(count) {
    if (!partnerForms) return;
    
    // İlk ortağı saymıyoruz (kendisi)
    const additionalPartners = count - 1;
    
    // Form içeriğini temizle
    partnerForms.innerHTML = '';
    
    // Her ortak için form alanları oluştur
    for (let i = 0; i < additionalPartners; i++) {
      const partnerNumber = i + 2; // 2. ortaktan başlat
      
      const partnerForm = document.createElement('div');
      partnerForm.className = 'mb-5 pb-5 border-b border-gray-200';
      partnerForm.innerHTML = `
        <div class="font-medium text-gray-700 mb-3">${partnerNumber}. Ortak Bilgileri</div>
        
        <div class="grid grid-cols-2 gap-4 mb-4">
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Ad *</label>
            <input type="text" name="partner-${i}-firstname" class="w-full h-10 px-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all" required>
          </div>
          <div>
            <label class="block text-xs font-medium text-gray-700 mb-1">Soyad *</label>
            <input type="text" name="partner-${i}-lastname" class="w-full h-10 px-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all" required>
          </div>
        </div>
        
        <div class="mb-4">
          <label class="block text-xs font-medium text-gray-700 mb-1">E-posta *</label>
          <input type="email" name="partner-${i}-email" class="w-full h-10 px-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all" required>
        </div>
        
        <div class="mb-4">
          <label class="block text-xs font-medium text-gray-700 mb-1">Telefon *</label>
          <input type="tel" name="partner-${i}-phone" class="w-full h-10 px-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all" required>
        </div>
        
        <div class="mb-2">
          <label class="block text-xs font-medium text-gray-700 mb-1">Hisse Oranı (%) *</label>
          <input type="number" name="partner-${i}-share" min="1" max="99" class="w-full h-10 px-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 transition-all" required>
        </div>
      `;
      
      partnerForms.appendChild(partnerForm);
    }
  }
  
  // Form validasyonu
  function validatePartnerForms() {
    if (!partnerForms) return true;
    
    // Burada form alanlarının doğruluğu kontrol edilebilir
    // Basit bir örnek:
    const requiredInputs = partnerForms.querySelectorAll('input[required]');
    let isValid = true;
    
    requiredInputs.forEach(input => {
      if (!input.value.trim()) {
        input.classList.add('border-red-500');
        isValid = false;
      } else {
        input.classList.remove('border-red-500');
      }
    });
    
    return isValid;
  }
  
  // Partner popup kapatma
  if (closePopupButton) {
    closePopupButton.addEventListener('click', function() {
      if (partnersPopup) partnersPopup.classList.add('hidden');
      // Eğer iptal edilirse tek ortak seçeneğine geri dön
      if (partnerCount) partnerCount.value = '1';
      formData.company.partner_count = 1;
    });
  }
  
  // Partner bilgilerini kaydet
  if (savePartnersButton) {
    savePartnersButton.addEventListener('click', function() {
      // Form validasyonu
      const isValid = validatePartnerForms();
      
      if (isValid && partnerForms) {
        // Partner bilgilerini formData'ya ekle
        formData.partners = [];
        
        // Tüm partner form satırlarını topla
        const partnerRows = partnerForms.querySelectorAll('div.mb-5');
        
        partnerRows.forEach((row, index) => {
          const firstName = row.querySelector('input[name$="firstname"]').value;
          const lastName = row.querySelector('input[name$="lastname"]').value;
          const email = row.querySelector('input[name$="email"]').value;
          const phone = row.querySelector('input[name$="phone"]').value;
          const share = row.querySelector('input[name$="share"]').value;
          
          // Partner bilgilerini ekle
          formData.partners.push({
            first_name: firstName,
            last_name: lastName,
            email: email,
            phone: phone,
            share: share
          });
        });
        
        // Popup'ı kapat
        if (partnersPopup) partnersPopup.classList.add('hidden');
        
        // Başarı mesajı göster
        showSuccessMessage('Ortak bilgileri başarıyla kaydedildi.');
      }
    });
  }
  
  // Başarı mesajı
  function showSuccessMessage(message) {
    const messageDiv = document.createElement('div');
    messageDiv.className = 'fixed top-4 right-4 bg-emerald-100 border-l-4 border-emerald-500 text-emerald-700 p-4 rounded shadow-md z-50';
    messageDiv.innerHTML = `
      <div class="flex">
        <div class="flex-shrink-0">
          <svg class="h-5 w-5 text-emerald-500" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
          </svg>
        </div>
        <div class="ml-3">
          <p class="text-sm">${message}</p>
        </div>
      </div>
    `;
    
    document.body.appendChild(messageDiv);
    
    // 3 saniye sonra mesajı kaldır
    setTimeout(() => {
      messageDiv.remove();
    }, 3000);
  }
  
  // =================== ÖDEME İŞLEMLERİ ===================
  
  // Ödeme metodu değişikliği
  if (paymentMethodRadios.length > 0) {
    paymentMethodRadios.forEach(radio => {
      radio.addEventListener('change', function() {
        formData.payment.method = this.value;
        
        if (this.value === 'credit_card') {
          if (creditCardForm) creditCardForm.classList.remove('hidden');
          if (bankTransferInfo) bankTransferInfo.classList.add('hidden');
        } else {
          if (creditCardForm) creditCardForm.classList.add('hidden');
          if (bankTransferInfo) bankTransferInfo.classList.remove('hidden');
        }
      });
    });
  }
  
  // Kullanım koşulları onayı
  if (termsCheckbox) {
    termsCheckbox.addEventListener('change', function() {
      formData.payment.terms_accepted = this.checked;
      if (completeOrderBtn) completeOrderBtn.disabled = !this.checked;
    });
  }
  
  // Siparişi tamamla butonu
  if (completeOrderBtn) {
    completeOrderBtn.addEventListener('click', function() {
      // Form doğrulama 
      if (!formData.payment.terms_accepted) {
        alert('Lütfen kullanım koşullarını kabul edin.');
        return;
      }
      
      // Form verilerini gönder
      submitForm();
    });
  }
  
  // Form gönderimi
  function submitForm() {
  // Form verilerini FormData nesnesine dönüştür
  const formDataObj = new FormData();
  
  // Kişisel bilgiler
  formDataObj.append('first_name', formData.personal.first_name);
  formDataObj.append('last_name', formData.personal.last_name);
  formDataObj.append('phone', formData.personal.phone);
  formDataObj.append('birth_date', formData.personal.birth_date);
  
  // Şirket bilgileri
  formDataObj.append('company_type', formData.company.type);
  formDataObj.append('partner_count', formData.company.partner_count);
  formDataObj.append('state', formData.company.state);
  formDataObj.append('company_name', formData.company.company_name);
  
  // Hizmetler - veritabanı sütun adlarıyla eşleştirme
  formDataObj.append('tax_package', formData.services.tax_package ? '1' : '0');
  formDataObj.append('itin_service', formData.services.itin_service ? '1' : '0');
  formDataObj.append('ein_application', formData.services.ein_application ? '1' : '0');
  formDataObj.append('express_itin', formData.services.express_itin ? '1' : '0');
  formDataObj.append('address_package', formData.services.address_package ? '1' : '0');
  formDataObj.append('consulting_service', formData.services.consulting_service ? '1' : '0');
  formDataObj.append('consulting_30_min', formData.services.consulting_30_min ? '1' : '0');
  formDataObj.append('accounting_service', formData.services.accounting_service ? '1' : '0');
  formDataObj.append('fincen_boi_report', formData.services.fincen_boi_report ? '1' : '0');
  formDataObj.append('state_report', formData.services.state_report ? '1' : '0');
  formDataObj.append('us_phone_number', formData.services.us_phone_number ? '1' : '0');
  formDataObj.append('website_setup', formData.services.website_setup ? '1' : '0');
  formDataObj.append('mail_forwarding', formData.services.mail_forwarding ? '1' : '0');
  
// Ek servisler
formDataObj.append('stripe', formData.services.stripe ? '1' : '0');
formDataObj.append('payoneer', formData.services.payoneer ? '1' : '0');
formDataObj.append('mercury', formData.services.mercury ? '1' : '0');
formDataObj.append('wise', formData.services.wise ? '1' : '0');
formDataObj.append('paypal', formData.services.paypal ? '1' : '0');
  
  // Fiyatlandırma
  formDataObj.append('state_fee', formData.pricing.state_fee);
  formDataObj.append('total_amount', formData.pricing.total);
  
  // Ödeme bilgileri
  formDataObj.append('payment_method', formData.payment.method);
  
  // Ortak bilgileri - eğer birden fazla ortak varsa
  if (formData.company.partner_count > 1 && formData.partners.length > 0) {
    formDataObj.append('partners', JSON.stringify(formData.partners));
  }
  
  if (formData.referral.has_referral) {
    formDataObj.append('referral_id', formData.referral.referral_id);
  }
  
  // Debug için form verilerini kontrol et
  console.log("Gönderilecek form verileri:");
  for (let [key, value] of formDataObj.entries()) {
    console.log(key + ': ' + value);
  }
    
    // AJAX ile form gönderimi
    fetch('save_company_registration.php', {
      method: 'POST',
      body: formDataObj
    })
    .then(response => {
      if (!response.ok) {
        throw new Error('Sunucu hatası: ' + response.status);
      }
      return response.json();
    })
    .then(data => {
      if (data.success) {
        // Başarılı popup'ı göster
        if (successPopup) successPopup.classList.remove('hidden');
        
        // 3 saniye sonra başvuru detay sayfasına yönlendir
        setTimeout(() => {
          window.location.href = `./`;
        }, 3000);
      } else {
        // Hata mesajını göster
        alert('İşlem başarısız: ' + data.message);
        if (completeOrderBtn) {
          completeOrderBtn.disabled = false;
          completeOrderBtn.textContent = 'Ödeme Yap ve Tamamla';
        }
      }
    })
    .catch(error => {
      console.error('Hata:', error);
      alert('Bir hata oluştu: ' + error.message);
      if (completeOrderBtn) {
        completeOrderBtn.disabled = false;
        completeOrderBtn.textContent = 'Ödeme Yap ve Tamamla';
      }
    });
  }
  
  // =================== POPUP KONTROLÜ ===================
  
  // Uyarı popup kontrolü
  if (warningBackBtn) {
    warningBackBtn.addEventListener('click', function() {
      if (packageWarningPopup) packageWarningPopup.classList.add('hidden');
    });
  }
  
  if (warningContinueBtn) {
    warningContinueBtn.addEventListener('click', function() {
      if (packageWarningPopup) packageWarningPopup.classList.add('hidden');
      goToStep(4.5);
    });
  }
  
  // Popup dışına tıklama ile kapatma
  if (packageWarningPopup) {
    packageWarningPopup.addEventListener('click', function(e) {
      if (e.target === this) {
        this.classList.add('hidden');
      }
    });
  }
  
  // Başarı popup dışına tıklama ile kapatma
  if (successPopup) {
    successPopup.addEventListener('click', function(e) {
      if (e.target === this) {
        this.classList.add('hidden');
      }
    });
  }
  
  // Partner popup dışına tıklama ile kapatma
  if (partnersPopup) {
    partnersPopup.addEventListener('click', function(e) {
      if (e.target === this) {
        this.classList.add('hidden');
        // Eğer iptal edilirse tek ortak seçeneğine geri dön
        if (partnerCount) partnerCount.value = '1';
        formData.company.partner_count = 1;
      }
    });
  }
  
  // ESC tuşu ile popup kapatma
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      if (packageWarningPopup) packageWarningPopup.classList.add('hidden');
      if (successPopup) successPopup.classList.add('hidden');
      if (partnersPopup) {
        partnersPopup.classList.add('hidden');
        // Eğer iptal edilirse tek ortak seçeneğine geri dön
        if (partnerCount) partnerCount.value = '1';
        formData.company.partner_count = 1;
      }
    }
  });
  
  // =================== FİYATLANDIRMA VE ÖZET ===================


// Özet güncelleme
function updateSummary() {
  if (!summaryName || !summaryPhone || !summaryType || !summaryState || 
      !summaryPartners || !summaryCompanyName || !summaryServices || 
      !summarySubtotal || !summaryStateFee || !summaryTotal) {
    console.warn('Özet alanlarından biri veya birkaçı bulunamadı.');
    return;
  }
  
  // Kişisel bilgiler
  summaryName.textContent = `${formData.personal.first_name} ${formData.personal.last_name}`;
  summaryPhone.textContent = formData.personal.phone;
  
  // Şirket bilgileri
  summaryType.textContent = getCompanyTypeName(formData.company.type);
  summaryState.textContent = getStateName(formData.company.state);
  summaryPartners.textContent = `${formData.company.partner_count} Ortak`;
  summaryCompanyName.textContent = formData.company.company_name || '-';
  
  // Hizmetleri göster
  summaryServices.innerHTML = '';
  let hasServices = false;
  
  // Şirket kurulum ücreti
  const setupFeeItem = document.createElement('div');
  setupFeeItem.className = 'flex justify-between items-center mb-2';
  setupFeeItem.innerHTML = `
    <span class="text-sm text-gray-600">Şirket Kurulum (${getCompanyTypeName(formData.company.type)})</span>
    <span class="text-sm font-medium text-gray-800">$${getCompanySetupFee(formData.company.type)}</span>
  `;
  summaryServices.appendChild(setupFeeItem);
  
  // Vergi Paketi
  if (formData.services.tax_package) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">Vergi Paketi</span>
      <span class="text-sm font-medium text-gray-800">$${servicePrices.taxPackage}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  // ITIN Başvurusu
  if (formData.services.itin_service) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">ITIN Başvurusu</span>
      <span class="text-sm font-medium text-gray-800">${formData.services.tax_package ? 'Ücretsiz' : '$' + servicePrices.itinService}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  // EIN Başvurusu
  if (formData.services.ein_application) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">EIN Başvurusu</span>
      <span class="text-sm font-medium text-gray-800">${formData.services.tax_package ? 'Ücretsiz' : '$' + servicePrices.einApplication}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  // Adres Paketi
  if (formData.services.address_package) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">Adres Paketi</span>
      <span class="text-sm font-medium text-gray-800">$${servicePrices.addressPackage}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  // FinCEN BOI Raporu
  if (formData.services.fincen_boi_report) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">FinCEN BOI Raporu</span>
      <span class="text-sm font-medium text-gray-800">$69</span>
    `;
    summaryServices.appendChild(item);
  }
  
  // Danışmanlık
  if (formData.services.consulting_service) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">Danışmanlık (1 Saat)</span>
      <span class="text-sm font-medium text-gray-800">$${servicePrices.consultingService}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  // Ekspres ITIN
  if (formData.services.express_itin) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">Ekspres ITIN</span>
      <span class="text-sm font-medium text-gray-800">$${servicePrices.expressItin}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  // Muhasebe Hizmeti
  if (formData.services.accounting_service) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">Ön Muhasebe Hizmeti</span>
      <span class="text-sm font-medium text-gray-800">$1,999</span>
    `;
    summaryServices.appendChild(item);
  }
  
  // Danışmanlık (30 dk)
  if (formData.services.consulting_30_min) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">Danışmanlık (30 dk.)</span>
      <span class="text-sm font-medium text-gray-800">$${servicePrices.consulting30Min}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  // Eyalet Yıllık Rapor
  if (formData.services.state_report) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">Eyalet Yıllık Rapor</span>
      <span class="text-sm font-medium text-gray-800">$${servicePrices.stateReport}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  // Ek servisler için
  if (formData.services.stripe) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">Stripe Hesap Açılışı</span>
      <span class="text-sm font-medium text-gray-800">$${servicePrices.stripeSetup}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  if (formData.services.payoneer) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">Payoneer Hesap Açılışı</span>
      <span class="text-sm font-medium text-gray-800">$${servicePrices.payoneerSetup}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  if (formData.services.mercury) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">Mercury Bank Hesap Açılışı</span>
      <span class="text-sm font-medium text-gray-800">$${servicePrices.mercurySetup}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  if (formData.services.wise) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">Wise Hesap Açılışı</span>
      <span class="text-sm font-medium text-gray-800">$${servicePrices.wiseSetup}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  if (formData.services.paypal) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">PayPal Hesap Açılışı</span>
      <span class="text-sm font-medium text-gray-800">$${servicePrices.paypalSetup}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  if (formData.services.website_setup) {
    hasServices = true;
    const item = document.createElement('div');
    item.className = 'flex justify-between items-center mb-2';
    item.innerHTML = `
      <span class="text-sm text-gray-600">Kurumsal Web Site Hizmeti</span>
      <span class="text-sm font-medium text-gray-800">$${servicePrices.websiteSetup}</span>
    `;
    summaryServices.appendChild(item);
  }
  
  // Toplam bilgileri
  summarySubtotal.textContent = `$${formData.pricing.subtotal.toFixed(2)}`;
  summaryStateFee.textContent = `$${formData.pricing.state_fee.toFixed(2)}`;
  summaryTotal.textContent = `$${formData.pricing.total.toFixed(2)}`;
}

function updatePricing() {
  let subtotal = getCompanySetupFee(formData.company.type);
  
  // Vergi paketi
  if (formData.services.tax_package) {
    subtotal += servicePrices.taxPackage;
  }
  
  // ITIN Başvurusu - vergi paketi yoksa ücretli
  if (formData.services.itin_service && !formData.services.tax_package) {
    subtotal += servicePrices.itinService;
  }
  
  // EIN Başvurusu - vergi paketi yoksa ücretli
  if (formData.services.ein_application && !formData.services.tax_package) {
    subtotal += servicePrices.einApplication;
  }
  
  // Adres Paketi
  if (formData.services.address_package) {
    subtotal += servicePrices.addressPackage;
  }
  
  // FinCEN BOI Raporu
  if (formData.services.fincen_boi_report) {
    subtotal += 0; // Bu fiyatı da veritabanına ekleyip buraya dahil edebiliriz
  }
  
  // Danışmanlık
  if (formData.services.consulting_service) {
    subtotal += servicePrices.consultingService;
  }
  
  // Ekspres ITIN
  if (formData.services.express_itin) {
    subtotal += servicePrices.expressItin;
  }
  
  // Muhasebe Hizmeti
  if (formData.services.accounting_service) {
    subtotal += 0; // Bu fiyatı da veritabanına ekleyip buraya dahil edebiliriz
  }
  
  // Danışmanlık (30 dk)
  if (formData.services.consulting_30_min) {
    subtotal += servicePrices.consulting30Min;
  }
  
  // Eyalet Yıllık Rapor
  if (formData.services.state_report) {
    subtotal += servicePrices.stateReport;
  }
  
  // Ek servisler
  if (formData.services.stripe) subtotal += servicePrices.stripeSetup;
  if (formData.services.payoneer) subtotal += servicePrices.payoneerSetup;
  if (formData.services.mercury) subtotal += servicePrices.mercurySetup;
  if (formData.services.wise) subtotal += servicePrices.wiseSetup;
  if (formData.services.paypal) subtotal += servicePrices.paypalSetup;
  if (formData.services.website_setup) subtotal += servicePrices.websiteSetup;
  if (formData.services.us_phone_number) subtotal += 0; // Bu fiyatı da veritabanına ekleyip buraya dahil edebiliriz
  if (formData.services.mail_forwarding) subtotal += 0; // Bu fiyatı da veritabanına ekleyip buraya dahil edebiliriz
  
  formData.pricing.subtotal = subtotal;
  formData.pricing.total = subtotal + formData.pricing.state_fee;
}
  // =================== YARDIMCI FONKSİYONLAR ===================
  
  // Şirket tipi adı
  function getCompanyTypeName(type) {
    switch (type) {
      case 'llc':
        return 'Limited Liability Company (LLC)';
      case 'c-corp':
        return 'General Corporation (C-Corp)';
      default:
        return 'Belirtilmemiş';
    }
  }
  
  // Eyalet adı
  function getStateName(state) {
    switch (state) {
      case 'wyoming':
        return 'Wyoming';
      case 'delaware':
        return 'Delaware';
      case 'nevada':
        return 'Nevada';
      default:
        return state.charAt(0).toUpperCase() + state.slice(1);
    }
  }
  
  // Şirket kurulum ücreti
// Şirket kurulum ücreti
function getCompanySetupFee(type) {
  switch (type) {
    case 'llc':
      return servicePrices.companySetupLLC;
    case 'c-corp':
      return servicePrices.companySetupCCorp;
    default:
      return servicePrices.companySetupLLC;
  }
}
  
  // Referans numarası oluştur
  function generateReferenceNumber() {
    const date = new Date();
    const year = date.getFullYear().toString().substr(-2);
    const month = (date.getMonth() + 1).toString().padStart(2, '0');
    const day = date.getDate().toString().padStart(2, '0');
    const random = Math.floor(Math.random() * 10000).toString().padStart(4, '0');
    
    return `${year}${month}${day}${random}`;
  }
  
  // =================== FORMAT FONKSİYONLARI ===================
  
  // Telefon formatı
  if (phoneInput) {
    phoneInput.addEventListener('input', function(e) {
      let input = e.target.value.replace(/\D/g, '');
      let formatted = '';
      
      if (input.length > 0) {
        if (input.length <= 3) {
          formatted = input;
        } else if (input.length <= 6) {
          formatted = input.slice(0, 3) + ' ' + input.slice(3);
        } else if (input.length <= 8) {
          formatted = input.slice(0, 3) + ' ' + input.slice(3, 6) + ' ' + input.slice(6);
        } else {
          formatted = input.slice(0, 3) + ' ' + input.slice(3, 6) + ' ' + input.slice(6, 8) + ' ' + input.slice(8, 10);
        }
      }
      
      e.target.value = formatted;
    });
  }
  
  // Kredi kartı formatı
  const cardNumberInput = document.getElementById('uscompany-card-number');
  if (cardNumberInput) {
    cardNumberInput.addEventListener('input', function(e) {
      let input = e.target.value.replace(/\D/g, '');
      let formatted = '';
      
      for (let i = 0; i < input.length; i++) {
        if (i > 0 && i % 4 === 0) {
          formatted += ' ';
        }
        formatted += input[i];
      }
      
      e.target.value = formatted;
    });
  }
  
  // Kredi kartı son kullanma tarihi formatı
  const cardExpiryInput = document.getElementById('uscompany-card-expiry');
  if (cardExpiryInput) {
    cardExpiryInput.addEventListener('input', function(e) {
      let input = e.target.value.replace(/\D/g, '');
      let formatted = '';
      
      if (input.length > 0) {
        if (input.length <= 2) {
          formatted = input;
        } else {
          formatted = input.slice(0, 2) + ' / ' + input.slice(2, 4);
        }
      }
      
      e.target.value = formatted;
    });
  }
  
  // =================== ŞİRKET TÜRÜ YARDIM POPUP ===================
  
  // Şirket türü yardım butonları
  document.getElementById('uscompany-select-llc')?.addEventListener('click', function() {
    // LLC seçimini yap
    const llcCard = document.querySelector('.uscompany-type-card[data-type="llc"]');
    if (llcCard) {
      llcCard.click();
    }
    
    // Popup'ı kapat
    document.getElementById('uscompany-type-help-popup').classList.add('hidden');
  });
  
  document.getElementById('uscompany-select-ccorp')?.addEventListener('click', function() {
    // C-Corp seçimini yap
    const ccorpCard = document.querySelector('.uscompany-type-card[data-type="c-corp"]');
    if (ccorpCard) {
      ccorpCard.click();
    }
    
    // Popup'ı kapat
    document.getElementById('uscompany-type-help-popup').classList.add('hidden');
  });
  
  document.getElementById('uscompany-type-help-close')?.addEventListener('click', function() {
    document.getElementById('uscompany-type-help-popup').classList.add('hidden');
  });
  
  // =================== POPUP INFO BUTONLARI ===================
  
  // Tüm info butonlarını bul
  const infoButtons = document.querySelectorAll('[id$="-info-button"]');
  
  // Info butonlarına tıklama olayı ekle
  infoButtons.forEach(button => {
    button.addEventListener('click', function(e) {
      e.preventDefault();
      e.stopPropagation();
      
      const buttonId = this.id;
      const serviceType = buttonId.replace('-info-button', '');
      const popupId = `${serviceType}-popup`;
      
      const popup = document.getElementById(popupId);
      if (popup) {
        popup.classList.remove('hidden');
      }
    });
  });
  
  // Tüm popupların kapatma butonlarına olay ekle
  const closePopupButtons = document.querySelectorAll('.close-popup');
  closePopupButtons.forEach(button => {
    button.addEventListener('click', function() {
      // En yakın popup container'ı bul ve gizle
      const popup = this.closest('[id$="-popup"]');
      if (popup) {
        popup.classList.add('hidden');
      }
    });
  });
  
  // Form başlangıç durumu
  goToStep(1);
  
  // Referans numarası oluştur
  if (referenceNumber) {
    referenceNumber.textContent = generateReferenceNumber();
  }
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
      // Şirket Kurma Form - Popup Düzeltmeleri

document.addEventListener('DOMContentLoaded', function() {
  // DOM Elemanları
  const typeHelpCard = document.querySelector('.uscompany-type-help');
  const companyTypeHelpPopup = document.createElement('div');
  
  // Popup HTML'ini oluştur ve ekle
  companyTypeHelpPopup.id = 'uscompany-type-help-popup';
  companyTypeHelpPopup.className = 'fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center hidden';
  companyTypeHelpPopup.innerHTML = `
    <div class="bg-white rounded-lg max-w-3xl w-full mx-4 p-6 shadow-xl">
      <div class="flex justify-between items-center mb-4">
        <h3 class="text-xl font-bold text-gray-800">Şirket Türü Seçim Rehberi</h3>
        <button id="uscompany-type-help-close" class="text-gray-500 hover:text-gray-700">
          <svg class="w-6 h-6" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"></path>
          </svg>
        </button>
      </div>
      
      <div class="overflow-y-auto max-h-[70vh]">
        <div class="space-y-6">
          <!-- LLC Bilgisi -->
          <div class="border-b border-gray-200 pb-5">
            <h4 class="text-lg font-medium text-gray-800 mb-2">Limited Liability Company (LLC)</h4>
            <p class="text-gray-600 mb-4">LLC, kuruluşu ve işletilmesi en kolay şirket türüdür. Kişisel varlıklarınızı korur ve vergi konusunda esneklik sağlar.</p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
          
          <!-- C-Corp Bilgisi -->
          <div class="border-b border-gray-200 pb-5">
            <h4 class="text-lg font-medium text-gray-800 mb-2">General Corporation (C-Corp)</h4>
            <p class="text-gray-600 mb-4">C-Corp, hisse senedi ihraç edebilen, halka açılmaya uygun, daha karmaşık bir yapıya sahip şirket türüdür.</p>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
                  <li>Büyüme odaklı teknoloji şirketleri</li>
                  <li>Uluslararası iş yapan şirketler</li>
                  <li>Birden fazla hisse sınıfı isteyen şirketler</li>
                </ul>
              </div>
            </div>
          </div>
          
          <!-- Karşılaştırma -->
          <div>
            <h4 class="text-lg font-medium text-gray-800 mb-2">Hızlı Karşılaştırma</h4>
            <div class="overflow-x-auto">
              <table class="w-full border-collapse border border-gray-200 text-sm">
                <thead>
                  <tr class="bg-gray-50">
                    <th class="py-2 px-4 border border-gray-200 text-left">Özellik</th>
                    <th class="py-2 px-4 border border-gray-200 text-left">LLC</th>
                    <th class="py-2 px-4 border border-gray-200 text-left">C-Corp</th>
                  </tr>
                </thead>
                <tbody>
                  <tr>
                    <td class="py-2 px-4 border border-gray-200 font-medium">Vergilendirme</td>
                    <td class="py-2 px-4 border border-gray-200">Pass-through (Gelir sahibin vergi beyanında)</td>
                    <td class="py-2 px-4 border border-gray-200">Çifte vergilendirme</td>
                  </tr>
                  <tr>
                    <td class="py-2 px-4 border border-gray-200 font-medium">Yönetim</td>
                    <td class="py-2 px-4 border border-gray-200">Esnek, az resmi gereklilik</td>
                    <td class="py-2 px-4 border border-gray-200">Resmi, yönetim kurulu gerekli</td>
                  </tr>
                  <tr>
                    <td class="py-2 px-4 border border-gray-200 font-medium">Sermaye</td>
                    <td class="py-2 px-4 border border-gray-200">Sınırlı seçenekler</td>
                    <td class="py-2 px-4 border border-gray-200">Hisse senedi ihracı</td>
                  </tr>
                  <tr>
                    <td class="py-2 px-4 border border-gray-200 font-medium">Raporlama</td>
                    <td class="py-2 px-4 border border-gray-200">Daha az evrak işi</td>
                    <td class="py-2 px-4 border border-gray-200">Daha fazla raporlama</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
        
        <div class="mt-6 text-center">
          <button id="uscompany-select-llc" class="px-5 py-2 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 transition-all mr-3">
            LLC Seç
          </button>
          <button id="uscompany-select-ccorp" class="px-5 py-2 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 transition-all">
            C-Corp Seç
          </button>
        </div>
      </div>
    </div>
  `;
  
  document.body.appendChild(companyTypeHelpPopup);
  
  // Şirket tipi yardım popup olayı
  if (typeHelpCard) {
    typeHelpCard.addEventListener('click', function() {
      document.getElementById('uscompany-type-help-popup').classList.remove('hidden');
    });
  }
  
  // Karşılaştırmayı göster butonu
  const compareButton = document.querySelector('.uscompany-type-help button');
  if (compareButton) {
    compareButton.addEventListener('click', function(e) {
      e.stopPropagation();
      document.getElementById('uscompany-type-help-popup').classList.remove('hidden');
    });
  }
  
  // Popup kapatma düğmesi
  document.getElementById('uscompany-type-help-close')?.addEventListener('click', function() {
    document.getElementById('uscompany-type-help-popup').classList.add('hidden');
  });
  
  // LLC seçim düğmesi
  document.getElementById('uscompany-select-llc')?.addEventListener('click', function() {
    // LLC seçimini yap
    const llcCard = document.querySelector('.uscompany-type-card[data-type="llc"]');
    if (llcCard) {
      llcCard.click();
    }
    
    // Popup'ı kapat
    document.getElementById('uscompany-type-help-popup').classList.add('hidden');
  });
  
  // C-Corp seçim düğmesi
  document.getElementById('uscompany-select-ccorp')?.addEventListener('click', function() {
    // C-Corp seçimini yap
    const ccorpCard = document.querySelector('.uscompany-type-card[data-type="c-corp"]');
    if (ccorpCard) {
      ccorpCard.click();
    }
    
    // Popup'ı kapat
    document.getElementById('uscompany-type-help-popup').classList.add('hidden');
  });
  
  // Popup dışına tıklama ile kapatma
  document.getElementById('uscompany-type-help-popup')?.addEventListener('click', function(e) {
    if (e.target === this) {
      this.classList.add('hidden');
    }
  });
  
  // Paket uyarısı popup dışına tıklama ile kapatma
  document.getElementById('uscompany-package-warning')?.addEventListener('click', function(e) {
    if (e.target === this) {
      this.classList.add('hidden');
    }
  });
  
  // Başarı popup dışına tıklama ile kapatma
  document.getElementById('uscompany-success-popup')?.addEventListener('click', function(e) {
    if (e.target === this) {
      this.classList.add('hidden');
    }
  });
  
  // ESC tuşu ile popup kapatma
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
      document.getElementById('uscompany-type-help-popup')?.classList.add('hidden');
      document.getElementById('uscompany-package-warning')?.classList.add('hidden');
      document.getElementById('uscompany-success-popup')?.classList.add('hidden');
    }
  });
});
    </script>
    </body>
</html>
