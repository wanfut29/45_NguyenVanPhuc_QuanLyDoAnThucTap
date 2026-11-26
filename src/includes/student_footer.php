<?php
declare(strict_types=1);
/**
 * Unified Student Portal Footer (BUG-REG-066)
 * Keeps body/html closing tags in the host view for legacy template compatibility.
 */
?>
<footer class="st-shared-footer st-student-footer mt-12 pb-28 lg:pb-10 px-6">
    <div class="max-w-[1400px] mx-auto pt-6 border-t border-slate-200 dark:border-slate-800">
        <div class="flex flex-col md:flex-row justify-between items-center gap-3">
            <div class="flex items-center gap-2.5">
                <div class="w-7 h-7 bg-blue-700 rounded-md flex items-center justify-center text-white shrink-0">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">verified</span>
                </div>
                <p class="text-xs font-medium text-slate-600 dark:text-slate-300 m-0">
                    Smart-Thesis <span class="text-slate-400 dark:text-slate-500">·</span> <span class="font-semibold text-slate-900 dark:text-white">Cổng sinh viên CTUT</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-4 sm:gap-6">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400 m-0 tabular-nums">
                    © 2026 Smart-Thesis Ecosystem
                </p>
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-600 dark:bg-emerald-400 shrink-0" aria-hidden="true"></span>
                    <span class="text-xs font-medium text-emerald-700 dark:text-emerald-300">Hệ thống hoạt động</span>
                </div>
            </div>
        </div>
    </div>
</footer>
