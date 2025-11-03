</div>
        </div>
    
        <!-- Footer -->
        <footer class="px-6 py-4 mt-6 bg-white border-t border-bgray-200">
            <div class="flex flex-col md:flex-row md:justify-between items-center lg:pl-[250px]">
                <p class="text-sm text-bgray-500 mb-4 md:mb-0">
                    &copy; <?php echo date('Y'); ?> Amerika'da Şirket. Tüm hakları saklıdır.
                </p>
                <div class="flex items-center gap-4">
                    <a href="#" class="text-xs text-bgray-500 hover:text-bgray-900">Gizlilik Politikası</a>
                    <a href="#" class="text-xs text-bgray-500 hover:text-bgray-900">Kullanım Koşulları</a>
                    <a href="#" class="text-xs text-bgray-500 hover:text-bgray-900">Destek</a>
                </div>
            </div>
        </footer>
    </div>
    
    <!-- JavaScript -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Sidebar Toggle (Mobile)
            const toggleSidebar = document.querySelector('.toggle-sidebar');
            const sidebar = document.getElementById('sidebar');
            const sidebarOverlay = document.getElementById('sidebar-overlay');
            
            if (toggleSidebar && sidebar && sidebarOverlay) {
                toggleSidebar.addEventListener('click', function() {
                    sidebar.classList.toggle('-translate-x-full');
                    sidebarOverlay.classList.toggle('hidden');
                    document.body.classList.toggle('overflow-hidden');
                });
                
                sidebarOverlay.addEventListener('click', function() {
                    sidebar.classList.add('-translate-x-full');
                    sidebarOverlay.classList.add('hidden');
                    document.body.classList.remove('overflow-hidden');
                });
            }
            
            // Profil Dropdown
            const profileButton = document.getElementById('profile-button');
            const profileDropdown = document.getElementById('profile-dropdown');
            
            if (profileButton && profileDropdown) {
                profileButton.addEventListener('click', function() {
                    profileDropdown.classList.toggle('hidden');
                });
                
                // Dropdown dışında bir yere tıklama
                document.addEventListener('click', function(event) {
                    if (!profileButton.contains(event.target) && !profileDropdown.contains(event.target)) {
                        profileDropdown.classList.add('hidden');
                    }
                });
            }
            
            // Bildirim Dropdown
            const notificationButton = document.getElementById('notification-button');
            const notificationDropdown = document.getElementById('notification-dropdown');
            
            if (notificationButton && notificationDropdown) {
                notificationButton.addEventListener('click', function() {
                    notificationDropdown.classList.toggle('hidden');
                });
                
                // Dropdown dışında bir yere tıklama
                document.addEventListener('click', function(event) {
                    if (!notificationButton.contains(event.target) && !notificationDropdown.contains(event.target)) {
                        notificationDropdown.classList.add('hidden');
                    }
                });
            }
        });
    </script>
</body>
</html>