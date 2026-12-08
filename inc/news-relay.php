<?php
/**
 * Latest News relay.
 *
 * esirom.com's host (SiteGround) answers the Hub backend on Railway with a bot-check page
 * instead of the WordPress REST JSON, so Latest News in the Hub came back empty. This
 * server is not challenged, so every 30 minutes (WP-Cron) it reads the latest posts from
 * esirom.com and pushes a trimmed copy to the backend's POST /api/news/ingest.
 *
 * Only esirom.com's Marketing category (slug `marketing`, id 12, "Online Marketing" in the Hub) is relayed:
 * Latest News in the Hub is Esirom marketing news only. Override with the option `esirom_news_category_ids`.
 *
 * Needs the option `esirom_news_ingest_key` (same value as NEWS_INGEST_KEY on the backend).
 * Nothing is public: there is no front-end endpoint here.
 */
if (!defined('ABSPATH')) exit;

const ESIROM_NEWS_RELAY_HOOK = 'esirom_hub_news_relay';
const ESIROM_NEWS_SOURCE = 'https://esirom.com/wp-json/wp/v2/posts';

add_filter('cron_schedules', function ($schedules) {
    if (!isset($schedules['esirom_half_hour'])) {
        $schedules['esirom_half_hour'] = array('interval' => 30 * MINUTE_IN_SECONDS, 'display' => 'Every 30 minutes');
    }
    return $schedules;
});

add_action('init', function () {
    if (!wp_next_scheduled(ESIROM_NEWS_RELAY_HOOK)) {
        wp_schedule_event(time() + 60, 'esirom_half_hour', ESIROM_NEWS_RELAY_HOOK);
    }
});

/** Keep only what the Hub shows, so the push stays small. */
function esirom_news_relay_trim_post($post) {
    $media = isset($post['_embedded']['wp:featuredmedia'][0]) ? $post['_embedded']['wp:featuredmedia'][0] : null;
    $trimmed_media = array();
    if (is_array($media) && empty($media['code'])) {
        $sizes = isset($media['media_details']['sizes']) && is_array($media['media_details']['sizes']) ? $media['media_details']['sizes'] : array();
        $keep = array();
        foreach (array('medium_large', 'large') as $size) {
            if (!empty($sizes[$size]['source_url'])) $keep[$size] = array('source_url' => $sizes[$size]['source_url']);
        }
        $trimmed_media[] = array('source_url' => isset($media['source_url']) ? $media['source_url'] : null, 'media_details' => array('sizes' => $keep));
    }
    $terms = array();
    if (!empty($post['_embedded']['wp:term']) && is_array($post['_embedded']['wp:term'])) {
        foreach ($post['_embedded']['wp:term'] as $group) {
            $row = array();
            foreach ((array) $group as $t) {
                if (is_array($t) && isset($t['taxonomy']) && $t['taxonomy'] === 'category') {
                    $row[] = array('id' => $t['id'], 'slug' => $t['slug'], 'name' => $t['name'], 'taxonomy' => 'category');
                }
            }
            if ($row) $terms[] = $row;
        }
    }
    return array(
        'id' => $post['id'],
        'date' => isset($post['date']) ? $post['date'] : null,
        'date_gmt' => isset($post['date_gmt']) ? $post['date_gmt'] : null,
        'link' => isset($post['link']) ? $post['link'] : null,
        'title' => array('rendered' => isset($post['title']['rendered']) ? $post['title']['rendered'] : ''),
        'excerpt' => array('rendered' => isset($post['excerpt']['rendered']) ? $post['excerpt']['rendered'] : ''),
        'categories' => isset($post['categories']) ? array_map('intval', (array) $post['categories']) : array(),
        '_embedded' => array('wp:featuredmedia' => $trimmed_media, 'wp:term' => $terms),
    );
}

/**
 * Read esirom.com and push to the backend. Returns a short status array (also stored in
 * the `esirom_news_relay_last` option for troubleshooting).
 */
function esirom_news_relay_run() {
    $key = (string) get_option('esirom_news_ingest_key', '');
    $api = rtrim((string) get_option('esirom_api_url', 'https://esirom-hub-backend-production.up.railway.app/api'), '/');
    $status = array('at' => gmdate('c'), 'ok' => false);
    if (strlen($key) < 24) {
        $status['error'] = 'esirom_news_ingest_key is not set';
        update_option('esirom_news_relay_last', $status, false);
        return $status;
    }
    $url = add_query_arg(array(
        'per_page' => 40,
        'orderby' => 'date',
        'order' => 'desc',
        'categories' => preg_replace('/[^0-9,]/', '', (string) get_option('esirom_news_category_ids', '12')) ?: '12',
        'categories_exclude' => '6,7',
        '_embed' => 'wp:featuredmedia,wp:term',
        '_fields' => 'id,date,date_gmt,link,title,excerpt,categories,_links,_embedded',
    ), ESIROM_NEWS_SOURCE);
    $res = wp_remote_get($url, array('timeout' => 20, 'headers' => array('Accept' => 'application/json')));
    if (is_wp_error($res)) {
        $status['error'] = 'esirom.com: ' . $res->get_error_message();
        update_option('esirom_news_relay_last', $status, false);
        return $status;
    }
    $code = (int) wp_remote_retrieve_response_code($res);
    $posts = json_decode(wp_remote_retrieve_body($res), true);
    if ($code !== 200 || !is_array($posts)) {
        $status['error'] = 'esirom.com returned HTTP ' . $code . ' without post JSON';
        update_option('esirom_news_relay_last', $status, false);
        return $status;
    }
    $payload = array('posts' => array_values(array_map('esirom_news_relay_trim_post', $posts)), 'complete' => true);
    $push = wp_remote_post($api . '/news/ingest', array(
        'timeout' => 20,
        'headers' => array('Content-Type' => 'application/json', 'X-News-Ingest-Key' => $key),
        'body' => wp_json_encode($payload),
    ));
    if (is_wp_error($push)) {
        $status['error'] = 'backend: ' . $push->get_error_message();
    } else {
        $pcode = (int) wp_remote_retrieve_response_code($push);
        $body = json_decode(wp_remote_retrieve_body($push), true);
        $status['ok'] = $pcode === 200 && !empty($body['success']);
        $status['sent'] = count($payload['posts']);
        $status['stored'] = isset($body['stored']) ? (int) $body['stored'] : null;
        if (!$status['ok']) $status['error'] = 'backend HTTP ' . $pcode;
    }
    update_option('esirom_news_relay_last', $status, false);
    return $status;
}
add_action(ESIROM_NEWS_RELAY_HOOK, 'esirom_news_relay_run');
