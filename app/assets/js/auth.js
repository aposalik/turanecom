// Tab değiştirme
document.getElementById('loginTab').addEventListener('click', function() {
    showLogin();
});

document.getElementById('registerTab').addEventListener('click', function() {
    showRegister();
});
// Telefon input'u için intl-tel-input başlat
let phoneInput;
document.addEventListener('DOMContentLoaded', function() {
    const input = document.querySelector("#phone");
    phoneInput = window.intlTelInput(input, {
        preferredCountries: ['tr', 'az', 'kz', 'kg', 'tm', 'uz'], // Türk devletleri önce
        separateDialCode: true,
        formatOnDisplay: true,
        autoPlaceholder: "polite",
        utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js",
    });
});

function showLogin() {
    // Tab stillerini güncelle
    document.getElementById('loginTab').classList.add('text-gray-900', 'border-b-2', 'border-blue-600');
    document.getElementById('loginTab').classList.remove('text-gray-500');
    
    document.getElementById('registerTab').classList.add('text-gray-500');
    document.getElementById('registerTab').classList.remove('text-gray-900', 'border-b-2', 'border-blue-600');
    
    // Formları göster/gizle
    document.getElementById('loginForm').classList.remove('hidden');
    document.getElementById('registerForm').classList.add('hidden');
}

function showRegister() {
    // Tab stillerini güncelle
    document.getElementById('registerTab').classList.add('text-gray-900', 'border-b-2', 'border-blue-600');
    document.getElementById('registerTab').classList.remove('text-gray-500');
    
    document.getElementById('loginTab').classList.add('text-gray-500');
    document.getElementById('loginTab').classList.remove('text-gray-900', 'border-b-2', 'border-blue-600');
    
    // Formları göster/gizle
    document.getElementById('registerForm').classList.remove('hidden');
    document.getElementById('loginForm').classList.add('hidden');
}

// Toast bildirimi
function showToast(title, message, type) {
    const toast = document.getElementById('toast');
    const toastTitle = document.getElementById('toastTitle');
    const toastMessage = document.getElementById('toastMessage');
    const toastIcon = document.getElementById('toastIcon');
    
    toastTitle.textContent = title;
    toastMessage.textContent = message;
    
    // İkon tipine göre ayarla
    if (type === 'success') {
        toastIcon.innerHTML = '<svg class="w-6 h-6 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
    } else if (type === 'error') {
        toastIcon.innerHTML = '<svg class="w-6 h-6 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>';
    }
    
    // Toast'ı göster
    toast.classList.remove('translate-x-full');
    
    // 3 saniye sonra kaldır
    setTimeout(() => {
        toast.classList.add('translate-x-full');
    }, 3000);
}

// Login işlemi
document.getElementById('loginBtn').addEventListener('click', function() {
    const email = document.getElementById('loginEmail').value;
    const password = document.getElementById('loginPassword').value;
    
    if (!email || !password) {
        showToast('Hata', 'Lütfen tüm alanları doldurun.', 'error');
        return;
    }
    
    // AJAX isteği
    fetch('ajax/login_process.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            email: email,
            password: password
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Başarılı', 'Giriş yapıldı, yönlendiriliyorsunuz...', 'success');
            setTimeout(() => {
                window.location.href = 'dashboard.php';
            }, 1500);
        } else {
            showToast('Hata', data.message || 'Giriş başarısız.', 'error');
        }
    })
    .catch(error => {
        showToast('Hata', 'Bir hata oluştu.', 'error');
    });
});

// Register işlemi
document.getElementById('registerBtn').addEventListener('click', function() {
    const firstName = document.getElementById('firstName').value;
    const lastName = document.getElementById('lastName').value;
    const email = document.getElementById('registerEmail').value;
    const phone = phoneInput.getNumber(); // Uluslararası formatta telefon numarası
    const password = document.getElementById('registerPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;
    
    if (!firstName || !lastName || !email || !password) {
        showToast('Hata', 'Lütfen zorunlu alanları doldurun.', 'error');
        return;
    }
    
    // Password kontrolünden önce ekleyin:
if (phone && !phoneInput.isValidNumber()) {
    showToast('Hata', 'Geçerli bir telefon numarası girin.', 'error');
    return;
}

    if (password !== confirmPassword) {
        showToast('Hata', 'Şifreler eşleşmiyor.', 'error');
        return;
    }
    
    // AJAX isteği
    fetch('../../ajax/register_process.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            first_name: firstName,
            last_name: lastName,
            email: email,
            phone: phone,
            password: password
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showToast('Başarılı', 'Kayıt başarılı! Giriş yapabilirsiniz.', 'success');
            setTimeout(() => {
                showLogin();
            }, 1500);
        } else {
            showToast('Hata', data.message || 'Kayıt başarısız.', 'error');
        }
    })
    .catch(error => {
        showToast('Hata', 'Bir hata oluştu.', 'error');
    });
});