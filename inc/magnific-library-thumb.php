<?php
/**
 * Square preview of one stock or history `item`, which opens it in the viewer.
 * Set $mg_viewer_source to 'stock' or 'history' first.
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<button type="button" class="group relative block w-full aspect-square overflow-hidden rounded-lg bg-gray-100 dark:bg-gray-900" @click="openViewer('<?php echo esc_attr($mg_viewer_source); ?>', item)" :aria-label="'Preview ' + (item.title || item.prompt || 'this item')" data-testid="mg-library-preview">
    <template x-if="item.thumbnail && !item.broken">
        <img :src="item.thumbnail" alt="" loading="lazy" referrerpolicy="no-referrer" class="h-full w-full transition-transform group-hover:scale-[1.03]" :class="item.type === 'icon' ? 'object-contain p-6 dark:bg-gray-200' : 'object-cover'" @error="item.broken = true">
    </template>
    <span x-show="!item.thumbnail || item.broken" class="absolute inset-0 flex items-center justify-center px-2 text-center text-xs text-gray-500 dark:text-gray-400" x-text="item.media === 'audio' ? 'Play audio' : item.media === 'video' ? 'Play video' : 'No preview'"></span>
    <span x-show="item.media === 'video' && item.thumbnail && !item.broken" class="absolute inset-0 flex items-center justify-center" aria-hidden="true">
        <span class="flex h-11 w-11 items-center justify-center rounded-full bg-black/60 text-white"><svg class="ml-0.5 h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg></span>
    </span>
</button>
