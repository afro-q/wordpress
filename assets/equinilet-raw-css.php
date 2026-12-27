<?php
/**
 * Plugin Name: Equinilet Additional CSS
 * Description: Prints the equinilet.com Additional CSS verbatim instead of HTML-escaped.
 * Version: 1.0.0
 */

defined('ABSPATH') || exit;

/*
 * WordPress renders Additional CSS through WP_HTML_Tag_Processor::set_modifiable_text(),
 * which escapes `<` and `>` to HTML entities. A `<style>` element is raw text, so those
 * entities are not decoded back: every child combinator (`a > b`) reaches the browser as
 * `a &gt; b` and is discarded as an invalid selector.
 *
 * equinilet.com's theme shares one content column across bands with child combinators, so
 * the stylesheet is printed unchanged here. The CSS is still edited and stored as
 * Additional CSS; only the printing differs.
 */

add_action('wp', static function (): void {
    if (2 !== get_current_blog_id() || is_admin()) {
        return;
    }

    remove_action('wp_head', 'wp_custom_css_cb', 101);

    add_action('wp_head', static function (): void {
        $css = wp_get_custom_css(get_stylesheet());
        if ('' === trim($css)) {
            return;
        }

        echo "<style id=\"wp-custom-css\">\n" . $css . "\n</style>\n";
    }, 101);
}, 0);
