<?php
/**
 * Live credit estimate for the current Magnific selection. Requires the parent
 * Alpine.js component to merge HubMagnific.composer().
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="rounded-xl border px-4 py-3 text-sm" aria-live="polite" data-testid="mg-estimate"
     :class="wouldExceedCap() ? 'border-red-300 bg-red-50 dark:border-red-800 dark:bg-red-950/40' : 'border-indigo-200 bg-indigo-50 dark:border-indigo-800 dark:bg-indigo-950/40'">
    <div class="flex items-center justify-between gap-3">
        <span class="font-medium text-gray-700 dark:text-gray-200">Estimated cost</span>
        <span class="font-semibold tabular-nums text-gray-900 dark:text-white"
              x-text="estimateText()"></span>
    </div>
    <p x-show="estimateBreakdown()" class="mt-1 text-xs text-gray-600 dark:text-gray-300" x-text="estimateBreakdown()"></p>
    <p x-show="estimate && estimate.userCap !== null" class="mt-1 text-xs text-gray-600 dark:text-gray-300"
       x-text="estimate && estimate.userCap !== null ? 'You have used ' + formatCredits(estimate.userUsed) + ' of your ' + formatCredits(estimate.userCap) + ' credits this month.' : ''"></p>
    <p x-show="wouldExceedCap()" x-cloak class="mt-1 text-xs font-medium text-red-700 dark:text-red-300">This would take you over your monthly cap. Ask an admin to raise it, or choose a cheaper option.</p>
    <p x-show="estimateError" x-cloak class="mt-1 text-xs text-red-700 dark:text-red-300" x-text="estimateError"></p>
</div>
