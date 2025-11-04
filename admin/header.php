<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - Amerika\'da Şirket' : 'Admin Panel - Amerika\'da Şirket'; ?></title>
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Tailwind Eklentileri ve Özelleştirmeler -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        bgray: {
                            50: '#F9FAFB',
                            100: '#F3F4F6',
                            200: '#E5E7EB',
                            300: '#D1D5DB',
                            400: '#9CA3AF',
                            500: '#6B7280',
                            600: '#4B5563',
                            700: '#374151',
                            800: '#1F2937',
                            900: '#111827',
                        },
                        success: {
                            50: '#ECFDF5',
                            100: '#D1FAE5',
                            200: '#A7F3D0',
                            300: '#6EE7B7',
                            400: '#34D399',
                            500: '#10B981',
                            600: '#059669',
                            700: '#047857',
                            800: '#065F46',
                            900: '#064E3B',
                        },
                        info: {
                            50: '#EFF6FF',
                            100: '#DBEAFE',
                            200: '#BFDBFE',
                            300: '#93C5FD',
                            400: '#60A5FA',
                            500: '#3B82F6',
                            600: '#2563EB',
                            700: '#1D4ED8',
                            800: '#1E40AF',
                            900: '#1E3A8A',
                        }
                    }
                }
            }
        }
    </script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <style>
        /* Özel Stiller */
        .sidebar-scrollbar::-webkit-scrollbar {
            width: 3px;
        }
        
        .sidebar-scrollbar::-webkit-scrollbar-track {
            background: #f1f1f1;
        }
        
        .sidebar-scrollbar::-webkit-scrollbar-thumb {
            background: #888;
            border-radius: 10px;
        }
        
        .sidebar-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #555;
        }
        
        /* Aktif Menü Öğesi */
        .active-menu-item {
            color: #10B981;
            background-color: #ECFDF5;
            border-left: 3px solid #10B981;
        }
        
        /* Sidebar tüm yüksekliği kaplasın */
        html, body {
            height: 100%;
        }
        
        .main-wrapper {
            display: flex;
            min-height: 100vh;
            flex-direction: column;
        }
        
        .content-wrapper {
            display: flex;
            flex: 1;
        }
        
        .content-area {
            flex: 1;
        }
    </style>
</head>
<body class="bg-bgray-50">
    <div class="main-wrapper">
        <!-- Navigasyon Çubuğu -->
        <header class="fixed left-0 right-0 top-0 z-[999] bg-white shadow-sm">
            <div class="flex h-[70px] items-center justify-between gap-4 px-6 xl:px-12">
                <!-- Sol Logolar ve Menü Butonu -->
                <div class="flex items-center space-x-4">
                    <!-- Mobil Menü Açma Butonu -->
                    <button type="button" class="toggle-sidebar block lg:hidden">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="3" y1="12" x2="21" y2="12"></line>
                            <line x1="3" y1="6" x2="21" y2="6"></line>
                            <line x1="3" y1="18" x2="21" y2="18"></line>
                        </svg>
                    </button>
                    
                    <!-- Logo -->
                    <a href="index.php" class="flex-shrink-0">
                        <h1 class="text-xl font-bold text-bgray-900">Amerika<span class="text-success-500">Şirket</span></h1>
                    </a>
                </div>
                
                <!-- Sağ Arama, Bildirimler ve Profil -->
                <div class="flex items-center justify-end space-x-6">
                    <!-- Arama Butonu -->
                    <div class="relative">
                        <button type="button" class="flex h-10 w-10 items-center justify-center rounded-full border border-bgray-200 bg-bgray-50">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                        </button>
                    </div>
                    
                    <!-- Bildirimler -->
                    <div class="relative">
                        <button type="button" class="flex h-10 w-10 items-center justify-center rounded-full border border-bgray-200 bg-bgray-50 relative" id="notification-button">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                                <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                            </svg>
                            <span class="absolute -right-1 -top-1 h-5 w-5 rounded-full bg-red-500 text-xs font-medium text-white flex items-center justify-center">3</span>
                        </button>
                    </div>
                    
                    <!-- Kullanıcı Profili -->
                    <div class="relative">
                        <button type="button" class="flex items-center gap-2" id="profile-button">
                            <div class="h-10 w-10 rounded-full bg-bgray-50 border border-bgray-200">
                                <img class="h-full w-full rounded-full object-cover object-center" src="../assets/images/user-avatar.png" alt="Avatar" onerror="this.src='https://ui-avatars.com/api/?name=Admin&background=10B981&color=fff';">
                            </div>
                            <div class="hidden md:block text-left">
                                <h6 class="text-sm font-medium text-bgray-900"><?php echo isset($_SESSION['first_name']) ? $_SESSION['first_name'] . ' ' . $_SESSION['last_name'] : 'Admin Kullanıcı'; ?></h6>
                                <p class="text-xs font-medium text-bgray-500">Yönetici</p>
                            </div>
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="hidden md:block">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>
                        
                        <!-- Profil Dropdown -->
                        <div class="absolute right-0 top-full z-10 hidden w-full min-w-[180px] mt-2 overflow-hidden rounded-lg bg-white shadow-lg border border-bgray-200" id="profile-dropdown">
                            <ul>
                                <li>
                                    <a href="admin_profile.php" class="flex items-center px-4 py-2 hover:bg-bgray-50 text-sm font-medium text-bgray-700">
                                        <span class="w-8">
                                            <i class="fa-regular fa-user"></i>
                                        </span>
                                        Profilim
                                    </a>
                                </li>
                                <li>
                                    <a href="admin_settings.php" class="flex items-center px-4 py-2 hover:bg-bgray-50 text-sm font-medium text-bgray-700">
                                        <span class="w-8">
                                            <i class="fa-solid fa-gear"></i>
                                        </span>
                                        Ayarlar
                                    </a>
                                </li>
                                <li class="border-t border-bgray-200">
                                    <a href="logout.php" class="flex items-center px-4 py-2 hover:bg-red-50 text-sm font-medium text-red-500">
                                        <span class="w-8">
                                            <i class="fa-solid fa-sign-out-alt"></i>
                                        </span>
                                        Çıkış Yap
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </header>
        
        <!-- Ana İçerik Bölümü (Sidebar + İçerik) -->
        <div class="content-wrapper pt-[70px]">
            <!-- Sidebar -->
            <aside id="sidebar" class="w-[250px] fixed left-0 top-[70px] bottom-0 h-[calc(100vh-70px)] overflow-y-auto bg-white shadow-sm z-30 transition-all duration-300 sidebar-scrollbar lg:translate-x-0 -translate-x-full">
                <div class="px-4 py-6">
                    <!-- Sidebar Menü -->
                    <ul>
                          <!-- Dashboard - Tüm roller görebilir -->
                          <li class="px-2 py-1 mb-1">
                            <a href="index.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Gösterge Paneli</span>
                            </a>
                        </li>
                        
                        <!-- Başvurular - Tüm roller görebilir -->
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_orders.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo (basename($_SERVER['PHP_SELF']) == 'admin_orders.php' || basename($_SERVER['PHP_SELF']) == 'admin_order_detail.php') ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Başvurular</span>
                            </a>
                        </li>
                        
                        <!-- Müşteriler - Sadece admin ve manager görebilir -->
                        <?php if (in_array($_SESSION['user_role'], ['admin', 'manager'])): ?>
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_customers.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo (basename($_SERVER['PHP_SELF']) == 'admin_customers.php' || basename($_SERVER['PHP_SELF']) == 'admin_customer_detail.php' || basename($_SERVER['PHP_SELF']) == 'admin_customer_edit.php') ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Müşteriler</span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if (in_array($_SESSION['user_role'], ['admin', 'manager'])): ?>
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_users.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_users.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">İstatistik</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <!-- Belgeler - admin, manager ve dealer görebilir -->
                        <?php if (in_array($_SESSION['user_role'], ['admin', 'manager', 'dealer'])): ?>
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_documents.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_documents.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Belgeler</span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if (in_array($_SESSION['user_role'], ['admin', 'manager', 'dealer'])): ?>
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_popup.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_popup.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Popup</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <!-- Ödemeler - admin, accountant görebilir -->
                        <?php if (in_array($_SESSION['user_role'], ['admin', 'accountant'])): ?>
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_payments.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_payments.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Ödemeler</span>
                            </a>
                        </li>
                        <?php endif; ?>

                        <?php if (in_array($_SESSION['user_role'], ['admin', 'accountant'])): ?>
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_site_credentials.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_payments.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 0 0-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 0 1-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 0 0 3 15h-.75M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Zm3 0h.008v.008H18V10.5Zm-12 0h.008v.008H6V10.5Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Subsites</span>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <!-- Destek -->
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_tickets.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_tickets.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Destek Talepleri</span>
                            </a>
                        </li>
                        
                        <li class="mt-6 border-t border-bgray-200 pt-4 px-2">
                            <h6 class="text-sm font-medium text-bgray-600 px-3 mb-3">İçerik Yönetimi</h6>
                        </li>

                        <li class="px-2 py-1 mb-1">
                            <a href="admin_pages.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_customers.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Sayfalar</span>
                            </a>
                        </li>

                        <li class="px-2 py-1 mb-1">
                            <a href="admin_media.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_customers.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Media</span>
                            </a>
                        </li>

                        <!-- Gerekli Döküman Tipleri -->
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_required_documents.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_required_documents.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6M3.75 5.25A2.25 2.25 0 0 1 6 3h8.25A2.25 2.25 0 0 1 16.5 5.25v13.5A2.25 2.25 0 0 1 14.25 21H6A2.25 2.25 0 0 1 3.75 18.75V5.25Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Gerekli Dökümanlar</span>
                            </a>
                        </li>

                        <li class="px-2 py-1 mb-1">
                            <a href="admin_marka_tescil.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_customers.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Marka Tescil</span>
                            </a>
                        </li>
                        
                        
                        
                        <!-- Blog Yazıları -->
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_blog.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_blog.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5M6 7.5h3v3H6v-3Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Blog Yazıları</span>
                            </a>
                        </li>
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_banner_slides.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_blog.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5M6 7.5h3v3H6v-3Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Sliders</span>
                            </a>
                        </li>
                        
                        <!-- Kategoriler ve Etiketler -->
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_categories.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_categories.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 6h.008v.008H6V6Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Kategoriler & Etiketler</span>
                            </a>
                        </li>
                        
                        <li class="mt-6 border-t border-bgray-200 pt-4 px-2">
                            <h6 class="text-sm font-medium text-bgray-600 px-3 mb-3">Sistem</h6>
                        </li>
                        
                        <!-- Kullanıcılar -->
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_users_management.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_users.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Kullanıcılar</span>
                            </a>
                        </li>
                        
                        <!-- Ayarlar -->
                        <li class="px-2 py-1 mb-1">
                            <a href="admin_settings.php" class="flex items-center px-3 py-3 rounded-md hover:bg-success-50 <?php echo basename($_SERVER['PHP_SELF']) == 'admin_settings.php' ? 'active-menu-item' : ''; ?>">
                                <span class="w-6 mr-3">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.325.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 0 1 1.37.49l1.296 2.247a1.125 1.125 0 0 1-.26 1.431l-1.003.827c-.293.241-.438.613-.43.992a7.723 7.723 0 0 1 0 .255c-.008.378.137.75.43.991l1.004.827c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 0 1-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.47 6.47 0 0 1-.22.128c-.331.183-.581.495-.644.869l-.213 1.281c-.09.543-.56.94-1.11.94h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 0 1-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 0 1-1.369-.49l-1.297-2.247a1.125 1.125 0 0 1 .26-1.431l1.004-.827c.292-.24.437-.613.43-.991a6.932 6.932 0 0 1 0-.255c.007-.38-.138-.751-.43-.992l-1.004-.827a1.125 1.125 0 0 1-.26-1.43l1.297-2.247a1.125 1.125 0 0 1 1.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                </span>
                                <span class="text-base font-medium">Ayarlar</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </aside>
            
            <!-- Mobil Sidebar Arkaplanı -->
            <div id="sidebar-overlay" class="fixed inset-0 bg-black bg-opacity-50 z-20 hidden lg:hidden"></div>
            
            <!-- İçerik Alanı -->
            <div class="content-area lg:pl-[250px] w-full">