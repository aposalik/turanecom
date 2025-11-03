<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>Adding Missing Packages</h2>";

try {
    require_once 'includes/db_config.php';
    echo "<p>✓ Database connected</p>";
    
    // Check current packages
    $stmt = $pdo->prepare("SELECT name FROM packages WHERE country_code = 'US'");
    $stmt->execute();
    $existing = $stmt->fetchAll(PDO::FETCH_COLUMN);
    echo "<p>Current packages: " . implode(', ', $existing) . "</p>";
    
    // Add missing packages
    $packages = [
        // Required packages
        ['US', 'Şirket Kuruluş Paketi', 'Beneficial Owner Information (BOI) raporlama hizmeti.', 99.00, '["BOI form hazırlama", "FinCEN dosyalama", "Yıllık güncelleme hatırlatması", "Uyumluluk danışmanlığı"]', null, 1],
        ['US', 'Adres & Yasal Temsilci Paketi', 'Kayıtlı ofis adresi ve yasal temsilcilik hizmeti.', 99.99, '["Prestijli iş adresi", "Posta alım hizmeti", "Yasal bildirim kabulü", "Posta tarama ve iletme", "Dijital posta bildirimi"]', null, 2],
        
        // Basic packages (EIN, ITIN, etc.)
        ['US', 'ITIN Başvurusu', 'Individual Taxpayer Identification Number (ITIN) başvuru hizmeti.', 299.00, '["ITIN form hazırlama", "IRS başvuru takibi", "Belge doğrulama"]', null, 3],
        ['US', 'EIN Başvurusu', 'Employer Identification Number (EIN) başvuru hizmeti.', 99.00, '["EIN form doldurma", "IRS başvurusu", "Anında onay takibi"]', null, 4],
        ['US', 'Ekspres ITIN', 'Hızlandırılmış ITIN başvuru hizmeti.', 399.00, '["Öncelikli işlem", "Ekspres başvuru", "7-10 iş günü sonuç"]', null, 5],
        ['US', 'Vergi Paketi', 'ABD vergi sistemi uyumluluğu için komple paket.', 699.00, '["Federal vergi kimlik numarası", "Eyalet vergi kaydı", "Yıllık vergi takvimi"]', null, 6],
        
        // Additional services
        ['US', 'Banka Hesabı Açma', 'ABD banka hesabı açma desteği', 499.00, '["Banka seçimi danışmanlığı", "Başvuru desteği", "Belge hazırlama"]', null, 7],
        ['US', 'Stripe Hesabı', 'Stripe ödeme sistemi kurulumu', 199.00, '["Stripe hesap açma", "Entegrasyon desteği", "Test işlemleri"]', null, 8],
        ['US', 'PayPal Business', 'PayPal business hesabı kurulumu', 149.00, '["PayPal hesap açma", "Doğrulama desteği", "Entegrasyon"]', null, 9]
    ];
    
    $stmt = $pdo->prepare("INSERT IGNORE INTO packages (country_code, name, description, price, features, logo, display_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
    
    $added = 0;
    foreach ($packages as $package) {
        $result = $stmt->execute($package);
        if ($stmt->rowCount() > 0) {
            $added++;
            echo "<p>✓ Added: {$package[1]}</p>";
        }
    }
    
    echo "<hr>";
    echo "<h3>✓ Added $added new packages!</h3>";
    echo "<p><a href='company-form.php?country=US'>Try Company Form Now</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color:red'>Error: " . $e->getMessage() . "</p>";
}
?>