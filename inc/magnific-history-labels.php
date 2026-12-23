<?php
/** Where one history `item` came from, and what made it. */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="flex flex-wrap gap-1">
    <span class="hub-badge hub-badge--info">Made on magnific.com</span>
    <span x-show="item.tool" class="hub-badge" x-text="item.tool"></span>
    <span x-show="item.model" class="hub-badge" x-text="item.model"></span>
</div>
<p class="text-xs text-gray-500 dark:text-gray-400"><span x-text="formatDateTime(item.createdAt)"></span><br>Not assigned to a staff member</p>
