<!-- includes/payment-modal.php -->
<div id="paymentModal" class="fixed inset-0 z-50 hidden overflow-y-auto">
    <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
        <!-- Arkaplan overlay -->
        <div class="fixed inset-0 transition-opacity bg-gray-900 bg-opacity-75" onclick="closePaymentModal()"></div>

        <!-- Modal içeriği -->
        <div class="inline-block overflow-hidden text-left align-bottom transition-all transform bg-white rounded-2xl shadow-xl sm:my-8 sm:align-middle sm:max-w-2xl sm:w-full">
            <div class="bg-white">
                <div class="bg-gradient-to-r from-[#56c0c1] to-[#1278b7] px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xl font-bold text-white">Ödeme Yap</h3>
                        <button onclick="closePaymentModal()" class="text-white hover:text-gray-200">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="px-6 py-4">
                    <!-- Ödeme yöntemi sekmeleri -->
                    <div class="border-b border-gray-200 mb-6">
                        <nav class="-mb-px flex space-x-8">
                            <button id="tab-bank" class="payment-tab active border-b-2 border-[#1278b7] pb-2 px-1 text-sm font-medium text-[#1278b7]">
                                Banka Havalesi/EFT
                            </button>
                            <button id="tab-card" class="payment-tab border-b-2 border-transparent pb-2 px-1 text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300" disabled>
                                Kredi Kartı (Yakında)
                            </button>
                            <button id="tab-crypto" class="payment-tab border-b-2 border-transparent pb-2 px-1 text-sm font-medium text-gray-500 hover:text-gray-700 hover:border-gray-300" disabled>
                                Kripto Para (Yakında)
                            </button>
                        </nav>
                    </div>

                    <!-- Paket bilgileri -->
                    <div id="packageInfo" class="bg-gray-50 rounded-xl p-4 mb-6">
                        <!-- Dinamik olarak doldurulacak -->
                    </div>

                    <!-- Banka Havalesi Tab İçeriği -->
                    <div id="bank-content" class="payment-content">
                        <h4 class="text-lg font-semibold mb-4">Banka Hesap Bilgileri</h4>
                        <div id="bankAccounts" class="space-y-4">
                            <!-- Dinamik olarak doldurulacak -->
                        </div>
                        
                        <div class="mt-6 bg-yellow-50 border border-yellow-200 rounded-lg p-4">
                            <h5 class="font-medium text-yellow-800 mb-2">Önemli Bilgiler:</h5>
                            <ul class="text-sm text-yellow-700 space-y-1">
                                <li>• Açıklama kısmına sipariş numaranızı yazmayı unutmayın</li>
                                <li>• Ödeme sonrası dekont yüklemeyi unutmayın</li>
                                <li>• Ödemeler 1-2 iş günü içinde onaylanır</li>
                            </ul>
                        </div>

                        <div class="mt-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Dekont Yükle</label>
                            <input type="file" id="receiptFile" accept="image/*,.pdf" class="hidden">
                            <div id="uploadArea" class="border-2 border-dashed border-gray-300 rounded-lg p-6 text-center cursor-pointer hover:border-gray-400">
                                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>
                                </svg>
                                <p class="mt-2 text-sm text-gray-600">Dekont dosyasını yüklemek için tıklayın</p>
                                <p class="text-xs text-gray-500">PNG, JPG, PDF - Maks 5MB</p>
                            </div>
                            <div id="receiptPreview" class="mt-4 hidden">
                                <!-- Yüklenen dosya önizlemesi -->
                            </div>
                        </div>
                    </div>

                    <!-- Diğer tab içerikleri (şimdilik boş) -->
                    <div id="card-content" class="payment-content hidden">
                        <div class="text-center py-8 text-gray-500">
                            Kredi kartı ile ödeme sistemi yakında aktif olacaktır.
                        </div>
                    </div>

                    <div id="crypto-content" class="payment-content hidden">
                        <div class="text-center py-8 text-gray-500">
                            Kripto para ile ödeme sistemi yakında aktif olacaktır.
                        </div>
                    </div>
                </div>

                <div class="px-6 py-4 bg-gray-50">
                    <div class="flex justify-end space-x-3">
                        <button onclick="closePaymentModal()" class="px-4 py-2 text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50">
                            İptal
                        </button>
                        <button id="confirmPayment" class="px-6 py-2 bg-gradient-to-r from-[#56c0c1] to-[#1278b7] text-white rounded-lg hover:shadow-lg">
                            Ödemeyi Onayla
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let selectedPackage = null;
let selectedReceipt = null;

// Ödeme modalını aç
// Ödeme modalını aç
function openPaymentModal(packageId) {
    console.log('Opening payment modal for package:', packageId);
    
    // AJAX URL'sini kontrol et
    const url = `ajax/get_package_info.php?id=${packageId}`;
    console.log('Fetching from:', url);
    
    // Paket bilgilerini getir
    fetch(url)
        .then(response => {
            console.log('Response status:', response.status);
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            console.log('Received data:', data);
            
            if (data.success) {
                selectedPackage = data.package;
                document.getElementById('packageInfo').innerHTML = `
                    <div class="flex justify-between items-center">
                        <div>
                            <h5 class="font-semibold">${data.package.name}</h5>
                            <p class="text-sm text-gray-600">${data.package.description || ''}</p>
                        </div>
                        <div class="text-right">
                            <div class="text-2xl font-bold text-gray-900">$${parseFloat(data.package.price).toFixed(2)}</div>
                            <div class="text-sm text-gray-500">Tek seferlik</div>
                        </div>
                    </div>
                `;
                
                // Banka hesaplarını getir
                loadBankAccounts(data.package.country_code || 'US');
                
                document.getElementById('paymentModal').classList.remove('hidden');
            } else {
                alert(data.message || 'Paket bilgileri getirilemedi');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Bir hata oluştu: ' + error.message);
        });
}
// Ödeme modalını kapat
function closePaymentModal() {
    document.getElementById('paymentModal').classList.add('hidden');
    selectedPackage = null;
    selectedReceipt = null;
    document.getElementById('receiptFile').value = '';
    document.getElementById('receiptPreview').classList.add('hidden');
}

// Banka hesaplarını yükle
function loadBankAccounts(countryCode) {
    console.log('Loading bank accounts for country:', countryCode);
    
    fetch(`ajax/get_bank_accounts.php?country=${countryCode}`)
        .then(response => {
            console.log('Bank accounts response:', response);
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            console.log('Bank accounts data:', data);
            
            if (data.success && data.accounts) {
                let html = '';
                data.accounts.forEach(account => {
                    html += `
                        <div class="border border-gray-200 rounded-lg p-4">
                            <h5 class="font-semibold mb-2">${account.bank_name}</h5>
                            <div class="grid grid-cols-2 gap-2 text-sm">
                                <div>
                                    <span class="text-gray-500">Hesap Adı:</span>
                                    <p class="font-medium">${account.account_name}</p>
                                </div>
                                ${account.iban ? `
                                <div>
                                    <span class="text-gray-500">IBAN:</span>
                                    <p class="font-medium">${account.iban}</p>
                                </div>
                                ` : ''}
                                ${account.swift ? `
                                <div>
                                    <span class="text-gray-500">SWIFT:</span>
                                    <p class="font-medium">${account.swift}</p>
                                </div>
                                ` : ''}
                                <div>
                                    <span class="text-gray-500">Para Birimi:</span>
                                    <p class="font-medium">${account.currency}</p>
                                </div>
                            </div>
                        </div>
                    `;
                });
                document.getElementById('bankAccounts').innerHTML = html || '<p class="text-gray-500">Bu ülke için banka hesabı bulunamadı.</p>';
            } else {
                document.getElementById('bankAccounts').innerHTML = '<p class="text-gray-500">Banka hesapları yüklenemedi.</p>';
            }
        })
        .catch(error => {
            console.error('Error loading bank accounts:', error);
            document.getElementById('bankAccounts').innerHTML = '<p class="text-red-500">Banka hesapları yüklenirken hata oluştu.</p>';
        });
}
// Tab değiştirme
document.querySelectorAll('.payment-tab').forEach(tab => {
    tab.addEventListener('click', function() {
        if (this.disabled) return;
        
        // Aktif tabı güncelle
        document.querySelectorAll('.payment-tab').forEach(t => {
            t.classList.remove('active', 'border-[#1278b7]', 'text-[#1278b7]');
            t.classList.add('border-transparent', 'text-gray-500');
        });
        this.classList.add('active', 'border-[#1278b7]', 'text-[#1278b7]');
        this.classList.remove('border-transparent', 'text-gray-500');
        
        // İçeriği güncelle
        const tabId = this.id.replace('tab-', '');
        document.querySelectorAll('.payment-content').forEach(content => {
            content.classList.add('hidden');
        });
        document.getElementById(`${tabId}-content`).classList.remove('hidden');
    });
});

// Dosya yükleme
document.getElementById('uploadArea').addEventListener('click', () => {
    document.getElementById('receiptFile').click();
});

document.getElementById('receiptFile').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        if (file.size > 5 * 1024 * 1024) {
            alert('Dosya boyutu 5MB\'dan büyük olamaz!');
            return;
        }
        
        selectedReceipt = file;
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('receiptPreview').innerHTML = `
                <div class="flex items-center space-x-3 p-3 bg-gray-50 rounded-lg">
                    <svg class="w-10 h-10 text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div class="flex-1">
                        <p class="font-medium">${file.name}</p>
                        <p class="text-sm text-gray-500">${(file.size / 1024).toFixed(2)} KB</p>
                    </div>
                    <button onclick="removeReceipt()" class="text-red-500 hover:text-red-700">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            `;
            document.getElementById('receiptPreview').classList.remove('hidden');
        };
        reader.readAsDataURL(file);
    }
});

// Dekont kaldırma
function removeReceipt() {
    selectedReceipt = null;
    document.getElementById('receiptFile').value = '';
    document.getElementById('receiptPreview').classList.add('hidden');
}

document.getElementById('confirmPayment').addEventListener('click', function() {
    if (!selectedPackage) {
        alert('Lütfen bir paket seçin!');
        return;
    }
    
    const activeTab = document.querySelector('.payment-tab.active').id;
    
    if (activeTab === 'tab-bank' && !selectedReceipt) {
        alert('Lütfen dekont yükleyin!');
        return;
    }
    
    console.log('Processing payment for package:', selectedPackage.id);
    
    const formData = new FormData();
    formData.append('package_id', selectedPackage.id);
    formData.append('payment_method', 'bank_transfer');
    if (selectedReceipt) {
        formData.append('receipt', selectedReceipt);
    }
    
    this.disabled = true;
    this.innerHTML = 'İşleniyor...';
    
    fetch('ajax/process_payment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        console.log('Process payment response:', response);
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        console.log('Process payment data:', data);
        
        if (data.success) {
            alert('Ödeme işleminiz alındı. En kısa sürede onaylanacaktır.');
            closePaymentModal();
            // Sayfayı yenile veya işlemleri güncelle
            window.location.reload();
        } else {
            alert(data.message || 'Bir hata oluştu!');
        }
    })
    .catch(error => {
        console.error('Payment error:', error);
        alert('Ödeme işlemi sırasında hata oluştu: ' + error.message);
    })
    .finally(() => {
        this.disabled = false;
        this.innerHTML = 'Ödemeyi Onayla';
    });
});


</script>