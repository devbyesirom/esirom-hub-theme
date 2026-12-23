<?php
/** Badges for one stock `item`. */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="flex flex-wrap gap-1">
    <span class="hub-badge hub-badge--brand" x-text="stockTypeLabel(item.type, item.contentType)"></span>
    <span x-show="item.ai" class="hub-badge hub-badge--info">AI-generated</span>
    <span x-show="item.license" class="hub-badge" x-text="item.license === 'premium' ? 'Premium' : 'Free'"></span>
    <span x-show="item.duration" class="hub-badge tabular-nums" x-text="item.duration"></span>
</div>
