<aside id="mobileMenu" class="mobile-menu fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-gray-100 transform transition-transform duration-200 ease-in-out lg:relative lg:translate-x-0">
    <div class="flex items-center justify-between h-16 px-4 border-b border-gray-100">
        <a href="/admin" class="flex items-center">
            <span class="text-xl font-bold text-gray-900">Admin Panel</span>
        </a>
        <button class="lg:hidden p-2 rounded-lg hover:bg-gray-100" onclick="toggleMobileMenu()">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    <nav class="mt-4 px-3">
        <?php
        
        $menu_items = [
            [
                'title' => 'Dashboard',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>',
                'href' => 'index.php',
                'active' => $current_page == 'dashboard'
            ],
            [
                'title' => 'Başvurular',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>',
                'href' => 'applications.php',
                'active' => $current_page == 'applications'
            ],
            [
                'title' => 'Manuel Başvuru',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>',
                'href' => 'form.php',
                'active' => $current_page == 'applications'
            ],
            [
                'title' => 'Paket Satışları',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>',
                'href' => 'package-sales.php',
                'active' => $current_page == 'package-sales'
            ],
            [
                'title' => 'Paketler',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>',
                'href' => '/admin/packages.php',
                'active' => $current_page == 'packages'
            ],
            [
                'title' => 'Ödemeler',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path>',
                'href' => 'payments.php',
                'active' => $current_page == 'payments'
            ],
            [
                'title' => 'Belgeler',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path>',
                'href' => 'admin/documents.php',
                'active' => $current_page == 'documents'
            ],
            [
                'title' => 'Kullanıcılar',
                'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>',
                'href' => 'admin/users.php',
                'active' => $current_page == 'users'
            ]
        ];
        ?>

        <?php foreach ($menu_items as $item): ?>
        <a href="<?= $item['href'] ?>" 
           class="flex items-center px-3 py-2 mb-1 text-sm font-medium rounded-lg transition-colors
                  <?= $item['active'] 
                      ? 'bg-gradient-to-r from-blue-50 to-indigo-50 text-blue-700 border border-blue-100' 
                      : 'text-gray-600 hover:bg-gray-50 hover:text-gray-900' ?>">
            <svg class="w-5 h-5 mr-3 <?= $item['active'] ? 'text-blue-600' : 'text-gray-400' ?>" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <?= $item['icon'] ?>
            </svg>
            <?= $item['title'] ?>
        </a>
        <?php endforeach; ?>
    </nav>
</aside>