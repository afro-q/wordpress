<?php
/**
 * Plugin Name: My Email Secretary Server-side Analytics
 * Description: Aggregate, cookieless page-view counts (per day, per language) with bot filtering. No cookies, no identifiers, no third-party requests.
 * Version: 1.1.0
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

/**
 * Language codes shown in the reporting screens.
 */
function mes_analytics_languages(): array
{
    return [
        'en' => 'English',
        'es' => 'Spanish',
        'fr' => 'French',
        'de' => 'German',
    ];
}

/**
 * Whether the current site has created its counter table yet.
 */
function mes_analytics_table_exists(): bool
{
    global $wpdb;

    $table = mes_analytics_table();

    return $wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s', $table)) === $table;
}

/**
 * Local calendar date bounds used by the summary queries.
 */
function mes_analytics_date_bounds(): array
{
    $now = new DateTimeImmutable('now', wp_timezone());

    return [
        'today' => $now->format('Y-m-d'),
        'week'  => $now->modify('-6 days')->format('Y-m-d'),
        'month' => $now->modify('-29 days')->format('Y-m-d'),
    ];
}

/**
 * Totals for the current site (or whichever site is active via
 * switch_to_blog()).
 */
function mes_analytics_site_summary(): array
{
    $empty = [
        'total'  => 0,
        'today'  => 0,
        'last7'  => 0,
        'last30' => 0,
        'exists' => false,
    ];

    if (!mes_analytics_table_exists()) {
        return $empty;
    }

    global $wpdb;
    $table  = mes_analytics_table();
    $bounds = mes_analytics_date_bounds();

    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT
            COALESCE(SUM(views), 0) AS total,
            COALESCE(SUM(CASE WHEN view_date = %s THEN views ELSE 0 END), 0) AS today,
            COALESCE(SUM(CASE WHEN view_date >= %s THEN views ELSE 0 END), 0) AS last7,
            COALESCE(SUM(CASE WHEN view_date >= %s THEN views ELSE 0 END), 0) AS last30
         FROM {$table}",
        $bounds['today'],
        $bounds['week'],
        $bounds['month']
    ), ARRAY_A);

    if (!$row) {
        return $empty;
    }

    return [
        'total'  => (int) $row['total'],
        'today'  => (int) $row['today'],
        'last7'  => (int) $row['last7'],
        'last30' => (int) $row['last30'],
        'exists' => true,
    ];
}

/**
 * Daily per-language rows for the current site, newest first. Rows are grouped
 * by date: ['total' => n, 'en' => n, ...].
 *
 * @param int $days Calendar days to include, counting back from today.
 */
function mes_analytics_daily_rows(int $days = 90): array
{
    if (!mes_analytics_table_exists()) {
        return [];
    }

    global $wpdb;
    $table = mes_analytics_table();
    $since = (new DateTimeImmutable('now', wp_timezone()))
        ->modify('-' . max(0, $days - 1) . ' days')
        ->format('Y-m-d');

    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT view_date, lang, views
         FROM {$table}
         WHERE view_date >= %s
         ORDER BY view_date DESC, lang ASC",
        $since
    ), ARRAY_A);

    $grouped = [];
    foreach ($rows as $row) {
        $date = (string) $row['view_date'];
        $lang = (string) $row['lang'];
        $views = (int) $row['views'];

        if (!isset($grouped[$date])) {
            $grouped[$date] = ['total' => 0];
            foreach (array_keys(mes_analytics_languages()) as $code) {
                $grouped[$date][$code] = 0;
            }
        }

        $grouped[$date]['total'] += $views;
        if (isset($grouped[$date][$lang])) {
            $grouped[$date][$lang] += $views;
        }
    }

    return $grouped;
}

/**
 * Render the four headline totals.
 */
function mes_analytics_render_summary_cards(array $summary): void
{
    $cards = [
        'All-time views' => $summary['total'],
        'Today'          => $summary['today'],
        'Last 7 days'    => $summary['last7'],
        'Last 30 days'   => $summary['last30'],
    ];

    echo '<div style="display:flex;flex-wrap:wrap;gap:12px;margin:16px 0;">';
    foreach ($cards as $label => $value) {
        echo '<div style="min-width:150px;padding:12px 16px;border:1px solid #c3c4c7;border-radius:4px;background:#fff;">';
        echo '<div style="font-size:12px;color:#646970;text-transform:uppercase;letter-spacing:.04em;">' . esc_html($label) . '</div>';
        echo '<div style="font-size:24px;font-weight:600;line-height:1.3;">' . esc_html(number_format_i18n((int) $value)) . '</div>';
        echo '</div>';
    }
    echo '</div>';
}

/**
 * Render a daily table with one column per language.
 */
function mes_analytics_render_daily_table(array $rows): void
{
    $languages = mes_analytics_languages();
    $columns   = 2 + count($languages);
    ?>
    <table class="widefat striped">
        <thead>
            <tr>
                <th>Date</th>
                <?php foreach ($languages as $label) : ?>
                    <th><?php echo esc_html($label); ?></th>
                <?php endforeach; ?>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows) : ?>
                <tr>
                    <td colspan="<?php echo esc_attr((string) $columns); ?>">No page views recorded in this period.</td>
                </tr>
            <?php else : ?>
                <?php foreach ($rows as $date => $counts) : ?>
                    <tr>
                        <td><?php echo esc_html((string) $date); ?></td>
                        <?php foreach ($languages as $code => $label) : ?>
                            <td><?php echo esc_html(number_format_i18n((int) ($counts[$code] ?? 0))); ?></td>
                        <?php endforeach; ?>
                        <td><strong><?php echo esc_html(number_format_i18n((int) ($counts['total'] ?? 0))); ?></strong></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
    <?php
}

/**
 * Register the per-site reporting screen under Tools.
 */
function mes_analytics_register_admin_menu(): void
{
    add_management_page(
        'Page Views',
        'Page Views',
        'manage_options',
        'mes-page-views',
        'mes_analytics_render_site_page'
    );
}

/**
 * Render Tools > Page Views for the current site.
 */
function mes_analytics_render_site_page(): void
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $summary = mes_analytics_site_summary();
    $rows    = mes_analytics_daily_rows(90);
    ?>
    <div class="wrap">
        <h1>Page Views</h1>
        <p>
            Bot-filtered, cookieless page views for
            <strong><?php echo esc_html(get_bloginfo('name')); ?></strong>.
            Counts are aggregate page views per day and language, not unique visitors.
        </p>
        <?php mes_analytics_render_summary_cards($summary); ?>
        <h2>Last 90 days</h2>
        <?php mes_analytics_render_daily_table($rows); ?>
    </div>
    <?php
}

/**
 * Register the network-wide reporting screen under Network Admin > Dashboard.
 */
function mes_analytics_register_network_admin_menu(): void
{
    add_submenu_page(
        'index.php',
        'Page Views',
        'Page Views',
        'manage_network',
        'mes-network-page-views',
        'mes_analytics_render_network_page'
    );
}

/**
 * Render Network Admin > Dashboard > Page Views, summing every site's own
 * counter table.
 */
function mes_analytics_render_network_page(): void
{
    if (!current_user_can('manage_network')) {
        return;
    }

    $sites   = get_sites([
        'number'  => 0,
        'orderby' => 'blog_id',
        'order'   => 'ASC',
    ]);
    $combined = [
        'total'  => 0,
        'today'  => 0,
        'last7'  => 0,
        'last30' => 0,
    ];
    $combined_daily = [];
    $site_rows      = [];
    $languages      = mes_analytics_languages();

    foreach ($sites as $site) {
        $blog_id = (int) $site->blog_id;
        switch_to_blog($blog_id);

        $name    = get_bloginfo('name');
        $url     = home_url('/');
        $admin   = get_admin_url($blog_id, 'tools.php?page=mes-page-views');
        $summary = mes_analytics_site_summary();
        $rows    = mes_analytics_daily_rows(30);

        foreach (array_keys($combined) as $key) {
            $combined[$key] += (int) $summary[$key];
        }

        foreach ($rows as $date => $counts) {
            if (!isset($combined_daily[$date])) {
                $combined_daily[$date] = ['total' => 0];
                foreach (array_keys($languages) as $code) {
                    $combined_daily[$date][$code] = 0;
                }
            }

            $combined_daily[$date]['total'] += (int) ($counts['total'] ?? 0);
            foreach (array_keys($languages) as $code) {
                $combined_daily[$date][$code] += (int) ($counts[$code] ?? 0);
            }
        }

        restore_current_blog();

        $site_rows[] = [
            'name'    => $name,
            'url'     => $url,
            'admin'   => $admin,
            'summary' => $summary,
        ];
    }

    krsort($combined_daily);
    ?>
    <div class="wrap">
        <h1>Page Views</h1>
        <p>
            Bot-filtered, cookieless page views across every site in the network.
            Each site stores its own counts; this screen adds them together.
            Counts are aggregate page views, not unique visitors.
        </p>
        <?php mes_analytics_render_summary_cards($combined); ?>
        <h2>Sites</h2>
        <table class="widefat striped">
            <thead>
                <tr>
                    <th>Site</th>
                    <th>URL</th>
                    <th>All-time</th>
                    <th>Today</th>
                    <th>Last 7 days</th>
                    <th>Last 30 days</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($site_rows as $row) : ?>
                    <tr>
                        <td>
                            <a href="<?php echo esc_url($row['admin']); ?>">
                                <?php echo esc_html($row['name'] ?: $row['url']); ?>
                            </a>
                        </td>
                        <td><?php echo esc_html($row['url']); ?></td>
                        <td><?php echo esc_html(number_format_i18n((int) $row['summary']['total'])); ?></td>
                        <td><?php echo esc_html(number_format_i18n((int) $row['summary']['today'])); ?></td>
                        <td><?php echo esc_html(number_format_i18n((int) $row['summary']['last7'])); ?></td>
                        <td><?php echo esc_html(number_format_i18n((int) $row['summary']['last30'])); ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$site_rows) : ?>
                    <tr>
                        <td colspan="6">No sites found.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
        <h2>Combined last 30 days</h2>
        <?php mes_analytics_render_daily_table($combined_daily); ?>
    </div>
    <?php
}

add_action('init', 'mes_analytics_ensure_table');
add_action('template_redirect', 'mes_analytics_record_view', 20);
add_action('admin_menu', 'mes_analytics_register_admin_menu');
add_action('network_admin_menu', 'mes_analytics_register_network_admin_menu');
