<?php
/**
 * Plugin Name: My Email Secretary Search Metadata
 * Description: Search metadata, social cards and structured data for the myemailsecretary.com Multisite blog.
 * Version: 1.2.0
 */

defined('ABSPATH') || exit;

const MES_SEO_DEFAULT_DESCRIPTION = 'My Email Secretary turns your inbox into a short daily audio digest. It reads, sorts and summarises your email so you can listen instead of scroll. Private by default, 14 days free.';

/** Open Graph locale per site language. */
const MES_SEO_LOCALES = [
    'en' => 'en_GB',
    'es' => 'es_ES',
    'fr' => 'fr_FR',
    'de' => 'de_DE',
];

/** Document language per site language; the copy is British English. */
const MES_SEO_LANG_TAGS = [
    'en' => 'en-GB',
    'es' => 'es',
    'fr' => 'fr',
    'de' => 'de',
];

function mes_seo_lang(): string
{
    return function_exists('mes_i18n_current') ? mes_i18n_current() : 'en';
}

/**
 * Resolves a media URL by file name, so content and metadata reference real
 * attachments rather than paths guessed from the year/month upload folders.
 */
function mes_seo_attachment_id(string $filename): int
{
    $found = get_posts([
        'post_type'      => 'attachment',
        'post_status'    => 'inherit',
        'posts_per_page' => 1,
        'fields'         => 'ids',
        'meta_query'     => [[
            'key'     => '_wp_attached_file',
            'value'   => $filename,
            'compare' => 'LIKE',
        ]],
    ]);

    return $found ? (int) $found[0] : 0;
}

function mes_seo_attachment_url(string $filename): string
{
    $id = mes_seo_attachment_id($filename);

    return $id ? (string) wp_get_attachment_url($id) : '';
}

/** True on the pages that describe the product (front page and localised copies). */
function mes_seo_is_landing(): bool
{
    if (is_front_page()) {
        return true;
    }

    if (is_singular()) {
        $lang = get_post_meta((int) get_queried_object_id(), '_mes_lang', true);

        return is_string($lang) && in_array($lang, ['es', 'fr', 'de'], true);
    }

    return false;
}

/** Social card for the current language, falling back to English then the icon. */
function mes_seo_social_image(): array
{
    $candidates = [
        'mes-social-' . mes_seo_lang() . '.png',
        'mes-social-en.png',
        'my-email-secretary-icon.png',
    ];

    foreach ($candidates as $filename) {
        $id = mes_seo_attachment_id($filename);
        if (!$id) {
            continue;
        }
        $url = wp_get_attachment_url($id);
        if (!$url) {
            continue;
        }
        $meta = wp_get_attachment_metadata($id);
        $alt = get_post_meta($id, '_wp_attachment_image_alt', true);

        return [
            'url'    => (string) $url,
            'width'  => isset($meta['width']) ? (int) $meta['width'] : 0,
            'height' => isset($meta['height']) ? (int) $meta['height'] : 0,
            'alt'    => $alt ? (string) $alt : 'My Email Secretary',
        ];
    }

    return [];
}

function mes_seo_description(): string
{
    if (is_singular()) {
        $post_id = (int) get_queried_object_id();

        $custom = get_post_meta($post_id, '_mes_seo_description', true);
        if ($custom) {
            return wp_strip_all_tags($custom);
        }

        /*
         * Only a hand-written excerpt is trustworthy here. get_the_excerpt() on a
         * page without one synthesises text from the whole block content, which
         * makes a meta description that reads like the entire page.
         */
        if (has_excerpt($post_id)) {
            return wp_strip_all_tags(get_the_excerpt($post_id));
        }
    }

    return MES_SEO_DEFAULT_DESCRIPTION;
}

add_filter('document_title_parts', static function (array $parts): array {
    if (is_singular()) {
        $custom = get_post_meta((int) get_queried_object_id(), '_mes_seo_title', true);
        if ($custom) {
            $parts['title'] = wp_strip_all_tags($custom);
            unset($parts['site'], $parts['tagline']);
        }
    }
    return $parts;
});

add_action('wp_head', static function (): void {
    if (is_admin() || is_feed() || is_robots()) {
        return;
    }

    $description = mes_seo_description();
    $url = is_singular() ? get_permalink((int) get_queried_object_id()) : home_url('/');
    $title = wp_get_document_title();
    $lang = mes_seo_lang();
    $image = mes_seo_social_image();

    echo "\n<!-- My Email Secretary search metadata -->\n";
    printf("<meta name=\"description\" content=\"%s\" />\n", esc_attr($description));
    printf("<meta property=\"og:type\" content=\"website\" />\n");
    printf("<meta property=\"og:title\" content=\"%s\" />\n", esc_attr($title));
    printf("<meta property=\"og:description\" content=\"%s\" />\n", esc_attr($description));
    printf("<meta property=\"og:url\" content=\"%s\" />\n", esc_url($url));
    echo "<meta property=\"og:site_name\" content=\"My Email Secretary\" />\n";

    // Locale plus the other available languages, so regional variants are linked.
    printf("<meta property=\"og:locale\" content=\"%s\" />\n", esc_attr(MES_SEO_LOCALES[$lang] ?? 'en_GB'));
    foreach (MES_SEO_LOCALES as $code => $locale) {
        if ($code !== $lang) {
            printf("<meta property=\"og:locale:alternate\" content=\"%s\" />\n", esc_attr($locale));
        }
    }

    if ($image) {
        printf("<meta property=\"og:image\" content=\"%s\" />\n", esc_url($image['url']));
        printf("<meta property=\"og:image:alt\" content=\"%s\" />\n", esc_attr($image['alt']));
        if ($image['width'] > 0 && $image['height'] > 0) {
            printf("<meta property=\"og:image:width\" content=\"%d\" />\n", $image['width']);
            printf("<meta property=\"og:image:height\" content=\"%d\" />\n", $image['height']);
        }
        echo "<meta name=\"twitter:card\" content=\"summary_large_image\" />\n";
        printf("<meta name=\"twitter:image\" content=\"%s\" />\n", esc_url($image['url']));
    } else {
        echo "<meta name=\"twitter:card\" content=\"summary\" />\n";
    }

    printf("<meta name=\"theme-color\" content=\"%s\" />\n", esc_attr('#2f4f4f'));

    /*
     * The hero is a CSS background, so the browser only discovers it after it
     * parses the stylesheet. Preloading it makes it the LCP it looks like.
     */
    if (mes_seo_is_landing()) {
        $hero = mes_seo_attachment_url('my-email-secretary-hero.jpg');
        if ($hero) {
            printf(
                "<link rel=\"preload\" as=\"image\" href=\"%s\" fetchpriority=\"high\" />\n",
                esc_url($hero)
            );
        }
    }

    // Organisation and site entities belong on every page.
    $logo = mes_seo_social_image();
    $org = [
        '@context'    => 'https://schema.org',
        '@type'       => 'Organization',
        'name'        => 'My Email Secretary',
        'url'         => home_url('/'),
        'description' => MES_SEO_DEFAULT_DESCRIPTION,
    ];
    $logo_id = mes_seo_attachment_id('my-email-secretary-icon.png');
    if ($logo_id) {
        $logo_url = wp_get_attachment_url($logo_id);
        $logo_meta = wp_get_attachment_metadata($logo_id);
        if ($logo_url) {
            $org['logo'] = array_filter([
                '@type'  => 'ImageObject',
                'url'    => $logo_url,
                'width'  => $logo_meta['width'] ?? null,
                'height' => $logo_meta['height'] ?? null,
            ], static fn ($v) => null !== $v);
        }
    }

    $site = [
        '@context'   => 'https://schema.org',
        '@type'      => 'WebSite',
        'name'       => 'My Email Secretary',
        'url'        => home_url('/'),
        'inLanguage' => MES_SEO_LANG_TAGS[$lang] ?? 'en-GB',
    ];

    foreach ([$org, $site] as $node) {
        printf(
            "<script type=\"application/ld+json\">%s</script>\n",
            wp_json_encode($node, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }

    // The app entity belongs on the pages that actually describe the product.
    if (mes_seo_is_landing()) {
        $app = [
            '@context'            => 'https://schema.org',
            '@type'               => 'MobileApplication',
            'name'                => 'My Email Secretary',
            'url'                 => $url,
            'description'         => $description,
            'inLanguage'          => MES_SEO_LANG_TAGS[$lang] ?? 'en-GB',
            'applicationCategory' => 'ProductivityApplication',
            'operatingSystem'     => 'iOS, Android',
            'offers'              => [
                '@type'         => 'AggregateOffer',
                'lowPrice'      => '9.99',
                'highPrice'     => '24.99',
                'priceCurrency' => 'USD',
                'offerCount'    => '2',
                'description'   => '14-day free trial with full Pro access and no card up front.',
                'availability'  => 'https://schema.org/PreOrder',
            ],
        ];

        // Feature list is authored in English; keep it off localised pages rather
        // than ship untranslated copy inside their structured data.
        if ('en' === $lang) {
            $app['featureList'] = [
                'Daily audio digest of your inbox',
                'On-device classification and speech by default',
                'Opt-in cloud summaries for more detail',
                'Ask your inbox a question, on the Max plan',
            ];
        }

        printf(
            "<script type=\"application/ld+json\">%s</script>\n",
            wp_json_encode($app, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }
}, 2);

/**
 * Indexability: search results, feeds and 404s are crawlable duplicates with no
 * value of their own, and the rest of the site should show large image previews.
 */
add_filter('wp_robots', static function (array $robots): array {
    if (is_search() || is_feed() || is_404()) {
        $robots['noindex'] = true;
        $robots['follow'] = true;
        unset($robots['index'], $robots['max-image-preview']);

        return $robots;
    }

    if (is_front_page() || is_singular()) {
        $robots['max-image-preview'] = 'large';
    }

    return $robots;
});

/**
 * Feeds are rendered as XML and never call wp_head, so the robots meta above
 * cannot reach them. An HTTP header is the only way to keep them out of the index.
 */
add_action('template_redirect', static function (): void {
    if (is_feed()) {
        header('X-Robots-Tag: noindex, nofollow', true);
    }
}, 0);

add_filter('robots_txt', static function (string $output, bool $public): string {
    if (!$public) {
        return $output;
    }

    if (!str_contains($output, 'Sitemap:')) {
        $output .= "\nSitemap: " . home_url('/wp-sitemap.xml') . "\n";
    }
    return $output;
}, 10, 2);

/**
 * Keep the empty /blog/ page out of the core XML sitemap for now. With no
 * published posts it renders a "nothing was found" message at 200 OK, which
 * Search Console treats as a Soft 404. The page itself stays live while the
 * blog is being prepared.
 */
add_filter('wp_sitemaps_posts_query_args', static function (array $args, string $post_type): array {
    if ('page' !== $post_type) {
        return $args;
    }

    $blog_page = get_page_by_path('blog', OBJECT, 'page');
    if ($blog_page instanceof WP_Post) {
        $args['post__not_in'] = array_values(array_unique(array_merge(
            (array) ($args['post__not_in'] ?? []),
            [(int) $blog_page->ID]
        )));
    }

    return $args;
}, 10, 2);
