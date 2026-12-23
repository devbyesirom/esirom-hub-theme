<?php
/** Download button for one stock `item`, and the logged confirmation once it has been used. */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="space-y-1.5">
    <button type="button" class="hub-btn hub-btn--secondary hub-btn--sm hub-btn--block" :disabled="!!item.busy || stockLimitReached()" :aria-label="'Download ' + item.title" @click="downloadStock(item)" data-testid="mg-stock-download">
        <span x-show="item.busy === 'download'" class="hub-spinner hub-spinner--sm"></span>
        <span x-text="item.busy === 'download' ? 'Preparing…' : item.file ? 'Download again' : 'Download'"></span>
    </button>
    <p x-show="item.logged" x-cloak class="text-xs text-emerald-700 dark:text-emerald-300" data-testid="mg-stock-logged">
        Download logged.
        <a x-show="item.file" :href="item.file ? item.file.url : null" :download="item.file ? item.file.name : ''" target="_blank" rel="noopener" class="underline">Open the file</a>
    </p>
</div>
