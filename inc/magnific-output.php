<?php
/**
 * Preview of one generated output `o` ({ url, kind, poster }). Requires the
 * parent Alpine.js component to expose zoom(url).
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="relative overflow-hidden rounded-lg bg-gray-100 dark:bg-gray-900">
    <template x-if="o.kind === 'image'">
        <button type="button" class="block w-full" @click="zoom(o.url)" aria-label="View full size">
            <img :src="o.url" alt="Generated result" loading="lazy" class="w-full max-h-96 object-contain">
        </button>
    </template>
    <template x-if="o.kind === 'video'">
        <video :src="o.url" :poster="o.poster || null" controls playsinline preload="metadata" class="w-full max-h-96 bg-black"></video>
    </template>
    <template x-if="o.kind === 'audio'">
        <div class="p-3">
            <audio :src="o.url" controls preload="metadata" class="w-full"></audio>
        </div>
    </template>
</div>
