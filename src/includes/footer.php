<?php
?>
    </div> <!-- End of flex-1 from sidebar.php -->
</main> <!-- End of main-content -->

<!-- Gỡ Floating Notification UI theo yêu cầu để tránh xung đột -->

<!-- Bootstrap JS (Self-hosted local bundle) -->
<script src="<?= BASE_URL ?>/assets/vendor/bootstrap/bootstrap.bundle.min.js?v=<?= (int) @filemtime(__DIR__ . '/../assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= BASE_URL ?>/assets/js/main.js?v=2.0"></script>


    <!-- Institutional Ink Footer -->
    <footer class="st-shared-footer mt-16 pb-10 px-6">
        <div class="max-w-[1400px] mx-auto pt-8 border-t border-slate-200 dark:border-slate-800">
            <div class="flex flex-col md:flex-row justify-between items-center gap-6">
                <div class="flex items-center gap-3">
                    <div class="w-7 h-7 bg-blue-700 rounded-md flex items-center justify-center text-white shadow-sm">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified</span>
                    </div>
                    <p class="text-xs font-medium text-slate-600 dark:text-slate-300 m-0">
                        Smart-Thesis · <span class="font-semibold text-slate-900 dark:text-white">Khoa Công nghệ thông tin — CTUT</span>
                    </p>
                </div>
                
                <div class="flex items-center gap-6">
                    <p class="text-xs font-medium text-slate-600 dark:text-slate-300 m-0">
                        © 2026 Smart-Thesis Ecosystem
                    </p>
                    <div class="flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400" aria-hidden="true"></span>
                        <p class="text-xs font-medium text-emerald-700 dark:text-emerald-400 m-0">Hệ thống hoạt động</p>
                    </div>
                </div>
            </div>
        </div>
    </footer>
<?php if (!empty($GLOBALS['__st_has_sidebar_shell'])): ?>
</div> <!-- End of #stMainColumn -->
</div> <!-- End of #stAppShell -->
<?php endif; ?>
</body>
</html>
