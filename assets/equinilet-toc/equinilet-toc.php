<?php
/**
 * Plugin Name: Equinilet Table of Contents
 * Description: Optional sticky "On this page" navigation for individual equinilet.com posts via the [equinilet_toc] shortcode.
 * Version: 1.0.0
 */

defined('ABSPATH') || exit;

const EQ_TOC_BLOG_ID = 2;
const EQ_TOC_SHORTCODE = 'equinilet_toc';

/**
 * The generated nav is stashed here by the content filter and picked up by the
 * shortcode callback when do_shortcode runs later in the_content.
 */
function eq_toc_html(?string $html = null): string
{
    static $current = '';

    if ($html !== null) {
        $current = $html;
    }

    return $current;
}

/**
 * Whether this post has opted in and has enough headings for a TOC.
 */
function eq_toc_post_enabled(WP_Post $post): bool
{
    if (!has_shortcode($post->post_content, EQ_TOC_SHORTCODE)) {
        return false;
    }

    return preg_match_all('/<h[23]\b/i', $post->post_content) >= 3;
}

/**
 * Build the TOC and add stable IDs to the post's H2/H3 headings.
 *
 * @return array{0: string, 1: string} The filtered content and the TOC HTML.
 */
function eq_toc_build(string $content): array
{
    $entries = [];
    $used_ids = [];

    $content = preg_replace_callback(
        '#<(h[23])\b([^>]*)>(.*?)</\1>#is',
        static function (array $matches) use (&$entries, &$used_ids): string {
            $tag = strtolower($matches[1]);
            $attributes = $matches[2];
            $inner = $matches[3];

            $text = trim(html_entity_decode(wp_strip_all_tags($inner), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($text === '') {
                return $matches[0];
            }

            if (preg_match('/\bid\s*=\s*(["\'])(.*?)\1/i', $attributes, $id_match)) {
                $id = $id_match[2];
            } else {
                $base = 'eq-toc-' . sanitize_title($text);
                $base = rtrim($base, '-');
                if ($base === 'eq-toc') {
                    $base = 'eq-toc-section';
                }

                $id = $base;
                $suffix = 2;
                while (isset($used_ids[$id])) {
                    $id = $base . '-' . $suffix;
                    $suffix++;
                }

                $attributes .= ' id="' . esc_attr($id) . '"';
            }

            $used_ids[$id] = true;
            $entries[] = [
                'tag'  => $tag,
                'id'   => $id,
                'text' => $text,
            ];

            return '<' . $matches[1] . $attributes . '>' . $inner . '</' . $matches[1] . '>';
        },
        $content
    );

    if (count($entries) < 3) {
        return [$content, ''];
    }

    $html = '<nav class="eq-toc" aria-label="On this page">'
        . '<p class="eq-toc__title">On this page</p>'
        . '<ul class="eq-toc__list">';

    foreach ($entries as $entry) {
        $html .= '<li class="eq-toc__item eq-toc__item--' . esc_attr($entry['tag']) . '">'
            . '<a href="#' . esc_attr($entry['id']) . '">' . esc_html($entry['text']) . '</a>'
            . '</li>';
    }

    $html .= '</ul></nav>';

    return [$content, $html];
}

add_filter('the_content', static function (string $content): string {
    if (
        EQ_TOC_BLOG_ID !== get_current_blog_id()
        || is_admin()
        || is_feed()
        || !is_singular('post')
        || !in_the_loop()
        || !is_main_query()
        || !str_contains($content, '[' . EQ_TOC_SHORTCODE . ']')
    ) {
        return $content;
    }

    [$content, $toc_html] = eq_toc_build($content);
    eq_toc_html($toc_html);

    return $content;
}, 10);

/**
 * The content filter builds the TOC before do_shortcode runs. Returning the
 * stashed HTML here lets the shortcode block render the nav in place.
 */
add_shortcode(EQ_TOC_SHORTCODE, static function (): string {
    return eq_toc_html();
});

add_filter('body_class', static function (array $classes): array {
    if (EQ_TOC_BLOG_ID !== get_current_blog_id() || !is_singular('post')) {
        return $classes;
    }

    $post = get_queried_object();
    if ($post instanceof WP_Post && eq_toc_post_enabled($post)) {
        $classes[] = 'eq-toc-enabled';
    }

    return $classes;
});

add_action('wp_enqueue_scripts', static function (): void {
    if (EQ_TOC_BLOG_ID !== get_current_blog_id() || !is_singular('post')) {
        return;
    }

    $post = get_queried_object();
    if (!$post instanceof WP_Post || !eq_toc_post_enabled($post)) {
        return;
    }

    $base_path = __DIR__ . '/assets/';
    $base_url = plugins_url('assets/', __FILE__);

    wp_enqueue_style(
        'equinilet-toc',
        $base_url . 'equinilet-toc.css',
        [],
        (string) filemtime($base_path . 'equinilet-toc.css')
    );

    wp_enqueue_script(
        'equinilet-toc',
        $base_url . 'equinilet-toc.js',
        [],
        (string) filemtime($base_path . 'equinilet-toc.js'),
        true
    );
});
