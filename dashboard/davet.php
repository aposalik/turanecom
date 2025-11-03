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
$userQuery = "SELECT id, first_name, last_name, email FROM users WHERE id = ?";
$userStmt = $conn->prepare($userQuery);
$userStmt->bind_param("i", $user_id);
$userStmt->execute();
$userResult = $userStmt->get_result();
$user = $userResult->fetch_assoc();

// Referans kodu kontrolü ve oluşturma
$referralCode = null;
$referralCodeQuery = "SELECT id, code, bonus_amount FROM referral_codes WHERE user_id = ?";
$referralCodeStmt = $conn->prepare($referralCodeQuery);
$referralCodeStmt->bind_param("i", $user_id);
$referralCodeStmt->execute();
$referralCodeResult = $referralCodeStmt->get_result();

if ($referralCodeResult->num_rows === 0) {
    // Kullanıcı için davet kodu oluştur
    $uniqueCode = generateUniqueCode();
    $insertCodeQuery = "INSERT INTO referral_codes (user_id, code, created_at) VALUES (?, ?, NOW())";
    $insertCodeStmt = $conn->prepare($insertCodeQuery);
    $insertCodeStmt->bind_param("is", $user_id, $uniqueCode);
    $insertCodeStmt->execute();
    
    // Oluşturulan kodu al
    $referralCodeStmt->execute();
    $referralCodeResult = $referralCodeStmt->get_result();
}

$referralCode = $referralCodeResult->fetch_assoc();

// Davet edilen kullanıcıları getir
$referralsQuery = "SELECT r.*, u.first_name, u.last_name, u.email, u.created_at as register_date 
                  FROM referrals r 
                  JOIN users u ON r.referred_id = u.id 
                  WHERE r.referrer_id = ? 
                  ORDER BY r.created_at DESC";
$referralsStmt = $conn->prepare($referralsQuery);
$referralsStmt->bind_param("i", $user_id);
$referralsStmt->execute();
$referralsResult = $referralsStmt->get_result();
$referrals = [];

while ($referral = $referralsResult->fetch_assoc()) {
    $referrals[] = $referral;
}

// Toplam kazanılan bonusu getir
$totalBonusQuery = "SELECT IFNULL(SUM(bonus_amount), 0) as total_bonus FROM referrals WHERE referrer_id = ? AND status = 'completed'";
$totalBonusStmt = $conn->prepare($totalBonusQuery);
$totalBonusStmt->bind_param("i", $user_id);
$totalBonusStmt->execute();
$totalBonusResult = $totalBonusStmt->get_result();
$totalBonus = $totalBonusResult->fetch_assoc()['total_bonus'];

// Benzersiz davet kodu oluştur
function generateUniqueCode($length = 8) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $charactersLength = strlen($characters);
    $randomString = '';
    
    for ($i = 0; $i < $length; $i++) {
        $randomString .= $characters[rand(0, $charactersLength - 1)];
    }
    
    // Benzersizliği kontrol et
    global $conn;
    $checkQuery = "SELECT id FROM referral_codes WHERE code = ?";
    $checkStmt = $conn->prepare($checkQuery);
    $checkStmt->bind_param("s", $randomString);
    $checkStmt->execute();
    $checkResult = $checkStmt->get_result();
    
    if ($checkResult->num_rows > 0) {
        return generateUniqueCode($length); // Tekrar dene
    }
    
    return $randomString;
}

// Davet Statüsü
function getReferralStatusBadge($status) {
    $badges = [
        'pending' => '<span class="inline-flex items-center rounded-md bg-yellow-50 px-2 py-1 text-xs font-medium text-yellow-700">Beklemede</span>',
        'registered' => '<span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700">Kayıt Oldu</span>',
        'completed' => '<span class="inline-flex items-center rounded-md bg-green-50 px-2 py-1 text-xs font-medium text-green-700">Tamamlandı</span>',
        'cancelled' => '<span class="inline-flex items-center rounded-md bg-red-50 px-2 py-1 text-xs font-medium text-red-700">İptal</span>'
    ];
    
    return isset($badges[$status]) ? $badges[$status] : '<span class="inline-flex items-center rounded-md bg-gray-50 px-2 py-1 text-xs font-medium text-gray-700">Bilinmiyor</span>';
}

// Sayfa başlığı
$pageTitle = "Davet Et Kazan";

include "header.php";
?>

<main class="w-full px-4 md:px-6 pb-6 pt-[100px] sm:pt-[156px] xl:px-12 xl:pb-12">
    <div class="2xl:flex 2xl:space-x-[48px]">
        <div class="w-full">
            <!-- Üst Başlık -->
            <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold text-bgray-900 dark:text-white"><?php echo $pageTitle; ?></h2>
                    <p class="text-sm font-medium text-bgray-600 dark:text-bgray-50 mt-1">
                        Arkadaşlarını davet et, kazanmaya başla
                    </p>
                </div>
            </div>
            
            <!-- Davet Bilgileri ve Özet -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 md:gap-6 mb-8">
                <!-- Toplam Kazanç -->
                <div class="bg-white dark:bg-darkblack-600 rounded-xl shadow-sm p-5">
                    <h3 class="text-base font-medium text-bgray-500 dark:text-bgray-50 mb-3">Toplam Kazanç</h3>
                    <div class="flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 text-success-600 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="text-2xl font-bold text-bgray-900 dark:text-white"><?php echo number_format($totalBonus, 2); ?> ₺</span>
                    </div>
                </div>
                
                <!-- Toplam Davet -->
                <div class="bg-white dark:bg-darkblack-600 rounded-xl shadow-sm p-5">
                    <h3 class="text-base font-medium text-bgray-500 dark:text-bgray-50 mb-3">Toplam Davet</h3>
                    <div class="flex items-center">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 text-success-600 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                        <span class="text-2xl font-bold text-bgray-900 dark:text-white"><?php echo count($referrals); ?></span>
                    </div>
                </div>
                
                <!-- Davet Kodu -->
                <div class="bg-white dark:bg-darkblack-600 rounded-xl shadow-sm p-5">
                    <h3 class="text-base font-medium text-bgray-500 dark:text-bgray-50 mb-3">Davet Kodunuz</h3>
                    <div class="flex items-center justify-between">
                        <div class="bg-gray-100 dark:bg-darkblack-500 rounded-lg px-3 py-2 text-lg font-mono font-bold text-bgray-900 dark:text-white flex-grow mr-2"><?php echo $referralCode['code']; ?></div>
                        <button id="copyCodeBtn" class="flex-shrink-0 text-success-600 hover:text-success-700 p-1 rounded-md hover:bg-success-50" data-code="<?php echo $referralCode['code']; ?>">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
   
            
            <!-- Davet Edilen Kişiler -->
            <div class="bg-white dark:bg-darkblack-600 rounded-xl shadow-sm">
                <div class="px-5 md:px-6 py-4 border-b border-bgray-200 dark:border-darkblack-400">
                    <h3 class="text-xl font-bold text-bgray-900 dark:text-white">Davet Ettiğiniz Kişiler</h3>
                    <p class="text-sm text-bgray-600 dark:text-bgray-50 mt-1">Davet ettiğiniz kullanıcıların listesi ve durumları</p>
                </div>
                
                <?php if (count($referrals) > 0): ?>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[540px]">
                        <thead>
                            <tr class="border-b border-bgray-300 dark:border-darkblack-400">
                                <th scope="col" class="py-3 pl-5 md:pl-6 pr-3 text-left text-sm font-medium text-bgray-500 dark:text-bgray-50">Adı</th>
                                <th scope="col" class="px-3 py-3 text-left text-sm font-medium text-bgray-500 dark:text-bgray-50">Email</th>
                                <th scope="col" class="px-3 py-3 text-left text-sm font-medium text-bgray-500 dark:text-bgray-50">Kayıt Tarihi</th>
                                <th scope="col" class="px-3 py-3 text-left text-sm font-medium text-bgray-500 dark:text-bgray-50">Durum</th>
                                <th scope="col" class="px-3 py-3 text-left text-sm font-medium text-bgray-500 dark:text-bgray-50">Kazanç</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($referrals as $referral): ?>
                            <tr class="border-b border-bgray-300 dark:border-darkblack-400">
                                <td class="py-3 pl-5 md:pl-6 pr-3 text-sm">
                                    <div class="flex items-center gap-3">
                                        <div class="h-9 w-9 rounded-full bg-bgray-100 dark:bg-darkblack-500 flex items-center justify-center text-base font-medium uppercase text-bgray-900 dark:text-bgray-50">
                                            <?php echo substr($referral['first_name'], 0, 1) . substr($referral['last_name'], 0, 1); ?>
                                        </div>
                                        <span class="font-medium text-bgray-900 dark:text-white"><?php echo htmlspecialchars($referral['first_name'] . ' ' . $referral['last_name']); ?></span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-sm text-bgray-500 dark:text-bgray-50"><?php echo htmlspecialchars($referral['email']); ?></td>
                                <td class="px-3 py-3 text-sm text-bgray-500 dark:text-bgray-50"><?php echo date('d.m.Y', strtotime($referral['register_date'])); ?></td>
                                <td class="px-3 py-3 text-sm"><?php echo getReferralStatusBadge($referral['status']); ?></td>
                                <td class="px-3 py-3 text-sm">
                                    <?php if ($referral['status'] === 'completed'): ?>
                                    <span class="font-medium text-success-600"><?php echo number_format($referral['bonus_amount'], 2); ?> ₺</span>
                                    <?php elseif ($referral['status'] === 'pending' || $referral['status'] === 'registered'): ?>
                                    <span class="text-bgray-500 dark:text-bgray-50">Beklemede</span>
                                    <?php else: ?>
                                    <span class="text-red-500">-</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="p-5 md:p-6 text-center">
                    <div class="py-8">
                        <svg class="w-16 h-16 mx-auto text-bgray-300 dark:text-bgray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                        </svg>
                        <h4 class="mt-4 text-lg font-semibold text-bgray-900 dark:text-white">Henüz Kimseyi Davet Etmediniz</h4>
                        <p class="mt-2 text-sm text-bgray-600 dark:text-bgray-50">Yukarıdaki kodunuzu paylaşarak arkadaşlarınızı davet edin ve bonus kazanmaya başlayın.</p>
                    </div>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Sıkça Sorulan Sorular -->
            <div class="mt-8 bg-white dark:bg-darkblack-600 rounded-xl shadow-sm">
                <div class="px-5 md:px-6 py-4 border-b border-bgray-200 dark:border-darkblack-400">
                    <h3 class="text-xl font-bold text-bgray-900 dark:text-white">Sıkça Sorulan Sorular</h3>
                </div>
                
                <div class="p-5 md:p-6">
                    <div class="space-y-3">
                        <!-- Soru 1 -->
                        <div class="border border-bgray-200 dark:border-darkblack-400 rounded-lg overflow-hidden">
                            <button class="faq-question w-full flex justify-between items-center px-4 py-3 text-left">
                                <span class="text-base font-medium text-bgray-900 dark:text-white">Davet bonusu nasıl kazanılır?</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="faq-arrow h-5 w-5 text-bgray-500 dark:text-bgray-300 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div class=" px-4 pb-4 hidden">
                                <p class="text-sm text-bgray-600 dark:text-bgray-50">
                                    Davet bonusu kazanmak için referans kodunuzu paylaşın. Arkadaşınız bu kodla sitemize kayıt olup bir şirket kurduğunda, hesabınıza otomatik olarak 100 ₺ bonus yüklenir. Davet ettiğiniz kişi sayısına göre daha fazla bonus kazanabilirsiniz.
                                </p>
                            </div>
                        </div>
                        
                        <!-- Soru 2 -->
                        <div class="border border-bgray-200 dark:border-darkblack-400 rounded-lg overflow-hidden">
                            <button class="faq-question w-full flex justify-between items-center px-4 py-3 text-left">
                                <span class="text-base font-medium text-bgray-900 dark:text-white">Kazandığım bonusları nasıl kullanabilirim?</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="faq-arrow h-5 w-5 text-bgray-500 dark:text-bgray-300 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div class=" px-4 pb-4 hidden">
                                <p class="text-sm text-bgray-600 dark:text-bgray-50">
                                    Kazandığınız bonuslar, şirket kuruluşunda veya sunduğumuz diğer hizmetlerde indirim olarak kullanılabilir. Ayrıca, talep ettiğiniz takdirde banka hesabınıza da aktarılabilir. Kazandığınız bonusları nakit olarak çekmek için destek ekibimizle iletişime geçmeniz yeterlidir.
                                </p>
                            </div>
                        </div>
                        
                        <!-- Soru 3 -->
                        <div class="border border-bgray-200 dark:border-darkblack-400 rounded-lg overflow-hidden">
                            <button class="faq-question w-full flex justify-between items-center px-4 py-3 text-left">
                                <span class="text-base font-medium text-bgray-900 dark:text-white">Davet edebileceğim kişi sayısında bir sınır var mı?</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="faq-arrow h-5 w-5 text-bgray-500 dark:text-bgray-300 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div class=" px-4 pb-4 hidden">
                                <p class="text-sm text-bgray-600 dark:text-bgray-50">
                                    Hayır, davet edebileceğiniz kişi sayısında herhangi bir sınır yoktur. Ne kadar çok kişiyi davet ederseniz, o kadar çok bonus kazanabilirsiniz. Her başarılı davet için 100 ₺ bonus kazanmaya devam edersiniz.
                                </p>
                            </div>
                        </div>
                        
                        <!-- Soru 4 -->
                        <div class="border border-bgray-200 dark:border-darkblack-400 rounded-lg overflow-hidden">
                            <button class="faq-question w-full flex justify-between items-center px-4 py-3 text-left">
                                <span class="text-base font-medium text-bgray-900 dark:text-white">Davet ettiğim kişinin şirket kurması ne kadar sürer?</span>
                                <svg xmlns="http://www.w3.org/2000/svg" class="faq-arrow h-5 w-5 text-bgray-500 dark:text-bgray-300 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div class=" px-4 pb-4 hidden">
                                <p class="text-sm text-bgray-600 dark:text-bgray-50">
                                    Amerika'da şirket kuruluş süresi genellikle 1-3 iş günü içerisinde tamamlanır. Davet ettiğiniz kişinin şirket kurulum işlemi tamamlandıktan sonra, bonusunuz hesabınıza otomatik olarak yüklenir. Bu süreç, belge onayları ve ödemelere bağlı olarak değişiklik gösterebilir.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Bilgi ve Şartlar -->
            <div class="mt-8 bg-white dark:bg-darkblack-600 rounded-xl shadow-sm p-5 md:p-6">
                <h3 class="text-lg font-bold text-bgray-900 dark:text-white mb-4">Davet Programı Şartları</h3>
                <ul class="list-disc pl-5 space-y-2 text-sm text-bgray-600 dark:text-bgray-50">
                    <li>Referans kodu ile kaydolan kullanıcı, başarıyla şirket kurulum işlemini tamamlamalıdır.</li>
                    <li>Davet bonusu, şirket kurulum onayından sonra 24 saat içinde hesabınıza yüklenir.</li>
                    <li>Aynı kişiyi birden fazla kez davet ederek bonus kazanamazsınız.</li>
                    <li>Amerika'da Şirket, herhangi bir zamanda davet programı kurallarını değiştirme hakkını saklı tutar.</li>
                    <li>Kötüye kullanım tespit edilmesi durumunda, kazanılan bonusların iptal edilme hakkı saklıdır.</li>
                </ul>
            </div>
        </div>
    </div>
</main>

<!-- Bildirim toastı -->
<div id="notificationToast" class="fixed top-4 right-4 z-50 hidden">
    <div class="bg-success-500 text-white px-4 py-3 rounded-lg shadow-lg flex items-center">
        <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
        </svg>
        <span id="notificationText"></span>
    </div>
</div>

<script src="./assets/js/jquery-3.6.0.min.js"></script>
<script src="./assets/js/aos.js"></script>
<script src="./assets/js/slick.min.js"></script>
<script>
    AOS.init();
</script>
<script src="./assets/js/quill.min.js"></script>
<script src="./assets/js/main.js"></script>
<script src="./assets/js/chart.js"></script>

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
        
        // Kopyalama butonları
        const copyCodeBtn = document.getElementById('copyCodeBtn');
        const copyLinkBtn = document.getElementById('copyLinkBtn');
        
        if (copyCodeBtn) {
            copyCodeBtn.addEventListener('click', function() {
                const code = this.getAttribute('data-code');
                copyToClipboard(code);
                showNotification('Davet kodu kopyalandı!');
            });
        }
        
        if (copyLinkBtn) {
            copyLinkBtn.addEventListener('click', function() {
                const link = this.getAttribute('data-link');
                copyToClipboard(link);
                showNotification('Davet bağlantısı kopyalandı!');
            });
        }
        
        // Kopyalama fonksiyonu
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(() => {
                // Başarılı
            }).catch(err => {
                // Fallback yöntemi
                const tempInput = document.createElement('input');
                tempInput.value = text;
                document.body.appendChild(tempInput);
                tempInput.select();
                document.execCommand('copy');
                document.body.removeChild(tempInput);
            });
        }
        
        // Bildirim gösterme fonksiyonu
        function showNotification(message) {
            const toast = document.getElementById('notificationToast');
            const text = document.getElementById('notificationText');
            
            text.textContent = message;
            toast.classList.remove('hidden');
            
            setTimeout(() => {
                toast.classList.add('hidden');
            }, 3000);
        }
        
        // SSS Açılıp Kapanma İşlevi
        const faqQuestions = document.querySelectorAll('.faq-question');
        
        faqQuestions.forEach(question => {
            question.addEventListener('click', function() {
                const answer = this.nextElementSibling;
                const arrow = this.querySelector('.faq-arrow');
                
                // Açma/kapama işlemi
                if (answer.classList.contains('hidden')) {
                    answer.classList.remove('hidden');
                    arrow.classList.add('rotate-180');
                } else {
                    answer.classList.add('hidden');
                    arrow.classList.remove('rotate-180');
                }
            });
        });
    });
</script>

<?php include "footer.php"; ?>
<?php
include "script.php";
?>