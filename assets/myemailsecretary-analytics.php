<?php
/**
 * Plugin Name: My Email Secretary Server-side Analytics
 * Description: Aggregate, cookieless page-view counts (per day, per language) with bot filtering. No cookies, no identifiers, no third-party requests.
 * Version: 1.0.0
 */

defined('ABSPATH') || exit;

/**
 * Per-blog counter table name. On the myemailsecretary.com blog this is
 * {prefix}mes_page_views (wp_3_mes_page_views), so counts stay isolated per site.
 */
function mes_analytics_table(): string
{
    global $wpdb;

    return $wpdb->prefix . 'mes_page_views';
}

/**
 * Create the counter table once. Guarded by an option so it does not run on
 * every request.
 */
function mes_analytics_ensure_table(): void
{
    if (get_option('mes_analytics_schema') === '1') {
        return;
    }

    global $wpdb;
    $table   = mes_analytics_table();
    $charset = $wpdb->get_charset_collate();

    $wpdb->query(
        "CREATE TABLE IF NOT EXISTS {$table} (
            view_date DATE NOT NULL,
            lang VARCHAR(8) NOT NULL,
            views BIGINT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (view_date, lang)
        ) {$charset}"
    );

    update_option('mes_analytics_schema', '1');
}

/**
 * Bot detection from the User-Agent. The UA is read transiently and never
 * stored, so this remains cookieless and identifier-free.
 */
function mes_analytics_is_bot(): bool
{
    $ua = isset($_SERVER['HTTP_USER_AGENT']) ? (string) $_SERVER['HTTP_USER_AGENT'] : '';

    if ('' === $ua) {
        return true;
    }

    static $patterns = [
        'bot', 'crawler', 'crawl', 'spider', 'slurp', 'scanner',
        'googlebot', 'bingbot', 'duckduckbot', 'yandex', 'baidu', 'sogou',
        'facebot', 'facebookexternalhit', 'twitterbot', 'linkedinbot',
        'whatsapp', 'telegrambot', 'discordbot', 'slackbot',
        'ahrefs', 'semrush', 'mj12', 'dotbot', 'petalbot', 'bytespider',
        'headless', 'phantomjs', 'puppeteer', 'playwright',
        'curl', 'wget', 'python', 'httpclient', 'java/',
        'monitoring', 'uptime', 'pingdom', 'newrelic', 'datadog',
        'archive.org', 'ia_archiver',
    ];

    foreach ($patterns as $pattern) {
        if (false !== stripos($ua, $pattern)) {
            return true;
        }
    }

    return false;
}

/**
 * Only count real front-end page renders: no admin, no AJAX/cron/feed/robots,
 * no embeds/previews/404s, no REST, and no bots.
 */
function mes_analytics_should_count(): bool
{
    if (
        is_admin()
        || wp_doing_ajax()
        || wp_doing_cron()
        || is_feed()
        || is_robots()
        || is_trackback()
        || is_embed()
        || is_preview()
        || is_404()
        || (defined('REST_REQUEST') && REST_REQUEST)
    ) {
        return false;
    }

    return !mes_analytics_is_bot();
}

/**
 * Increment the aggregate counter for the current day and language.
 */
function mes_analytics_record_view(): void
{
    if (!mes_analytics_should_count()) {
        return;
    }

    $lang = function_exists('mes_i18n_current') ? mes_i18n_current() : 'en';
    if (!in_array($lang, ['en', 'es', 'fr', 'de'], true)) {
        $lang = 'en';
    }

    global $wpdb;
    $table = mes_analytics_table();
    $date  = current_time('Y-m-d');

    $wpdb->query($wpdb->prepare(
        "INSERT INTO {$table} (view_date, lang, views) VALUES (%s, %s, 1)
         ON DUPLICATE KEY UPDATE views = views + 1",
        $date,
        $lang
    ));
}

add_action('init', 'mes_analytics_ensure_table');
add_action('template_redirect', 'mes_analytics_record_view', 20);
