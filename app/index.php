<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Turan Ecom - Giriş Yap</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/css/intlTelInput.css">
        <!-- intl-tel-input JS -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/intlTelInput.min.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/17.0.8/js/utils.js"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>
</head>
<body class="bg-gray-50">
    <div class="flex min-h-screen">
        <!-- Sol Panel - Mavi Arka Plan -->
        <div class="hidden lg:flex lg:w-1/2 bg-gradient-to-br from-blue-900 to-indigo-900 p-12 items-center justify-center relative overflow-hidden">
            <!-- Dekoratif Elementler -->
            <div class="absolute top-0 left-0 w-full h-full">
                <svg class="absolute top-10 left-10 text-blue-400 opacity-10" width="404" height="384" fill="none" viewBox="0 0 404 384">
                    <defs>
                        <pattern id="pattern1" x="0" y="0" width="20" height="20" patternUnits="userSpaceOnUse">
                            <rect x="0" y="0" width="4" height="4" class="text-blue-400" fill="currentColor" />
                        </pattern>
                    </defs>
                    <rect width="404" height="384" fill="url(#pattern1)" />
                </svg>
            </div>
            
            <div class="relative z-10 text-white">
                <h1 class="text-5xl font-bold mb-6">Giriş<br>Bilgileriniz</h1>
                <p class="text-xl opacity-90">Sisteme kayıtlı e-posta adresinizi ve şifrenizi giriniz.</p>
            </div>
        </div>

        <!-- Sağ Panel - Giriş Formu -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-8 bg-white">
            <div class="w-full max-w-md">
                <!-- Logo -->
                <div class="mb-8">
                    <img src="assets/images/logo.png" alt="Turan Ecom" class="h-20">
                </div>

                <!-- Tab Başlıkları -->
                <div class="flex border-b border-gray-200 mb-8">
                    <button id="loginTab" class="py-2 px-4 text-lg font-medium text-gray-900 border-b-2 border-blue-600 focus:outline-none">
                        Giriş Yap
                    </button>
                    <button id="registerTab" class="py-2 px-4 text-lg font-medium text-gray-500 hover:text-gray-700 focus:outline-none">
                        Kayıt Ol
                    </button>
                </div>

                <!-- Login Form -->
                <div id="loginForm" class="space-y-6">
                    <div>
                        <label for="loginEmail" class="block text-sm font-medium text-gray-700 mb-2">E-posta Adresi</label>
                        <input type="email" id="loginEmail" name="email" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="E-posta adresinizi girin...">
                    </div>
                    
                    <div>
                        <label for="loginPassword" class="block text-sm font-medium text-gray-700 mb-2">Şifre</label>
                        <input type="password" id="loginPassword" name="password" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="Şifrenizi girin...">
                    </div>

                    <div class="flex items-center justify-between">
                        <div class="text-sm">
                            <a href="#" class="text-blue-600 hover:text-blue-500">Şifremi Unuttum</a>
                        </div>
                    </div>

                    <button id="loginBtn" class="w-full bg-gray-900 text-white py-3 px-4 rounded-lg hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-gray-900 font-medium">
                        Giriş Yap
                    </button>
                </div>

                <!-- Register Form -->
                <div id="registerForm" class="space-y-6 hidden">
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="firstName" class="block text-sm font-medium text-gray-700 mb-2">Ad</label>
                            <input type="text" id="firstName" name="first_name" 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   placeholder="Adınız">
                        </div>
                        <div>
                            <label for="lastName" class="block text-sm font-medium text-gray-700 mb-2">Soyad</label>
                            <input type="text" id="lastName" name="last_name" 
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                                   placeholder="Soyadınız">
                        </div>
                    </div>

                    <div>
                        <label for="registerEmail" class="block text-sm font-medium text-gray-700 mb-2">E-posta Adresi</label>
                        <input type="email" id="registerEmail" name="email" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="E-posta adresinizi girin...">
                    </div>
                    <div style="
    width: 100%;
">
                        <label for="phone" class="block text-sm font-medium text-gray-700 mb-2">Telefon</label>
                        <input type="tel" id="phone" name="phone" 
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                            placeholder="">
                    </div>
                    
                    <div>
                        <label for="registerPassword" class="block text-sm font-medium text-gray-700 mb-2">Şifre</label>
                        <input type="password" id="registerPassword" name="password" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="Şifrenizi oluşturun...">
                    </div>

                    <div>
                        <label for="confirmPassword" class="block text-sm font-medium text-gray-700 mb-2">Şifre Tekrar</label>
                        <input type="password" id="confirmPassword" name="confirm_password" 
                               class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
                               placeholder="Şifrenizi tekrar girin...">
                    </div>

                    <button id="registerBtn" class="w-full bg-gray-900 text-white py-3 px-4 rounded-lg hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-gray-900 font-medium">
                        Kayıt Ol
                    </button>
                </div>

                <!-- Footer -->
                <div class="mt-8 text-center text-sm text-gray-500">
                    © 2025 Turan Ecom A.Ş. Tüm hakları saklıdır.
                    <div class="mt-2">
                        <a href="ajax/logout_process.php" class="text-blue-600 hover:text-blue-500">Çıkış Yap</a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Toast Bildirim -->
    <div id="toast" class="fixed bottom-4 right-4 transform translate-x-full transition-transform duration-300 ease-in-out">
        <div class="bg-white rounded-lg shadow-lg p-4 flex items-center space-x-3">
            <div id="toastIcon"></div>
            <div>
                <p id="toastTitle" class="font-medium text-gray-900"></p>
                <p id="toastMessage" class="text-sm text-gray-500"></p>
            </div>
        </div>
    </div>

    <script src="assets/js/auth.js"></script>
</body>
</html>