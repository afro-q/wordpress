<?php
/**
 * Plugin Name: My Email Secretary Localisation
 * Description: Language selection for the myemailsecretary.com landing pages: localised chrome, hreflang and the document language.
 * Version: 1.0.0
 */

defined('ABSPATH') || exit;

/*
 * Translated landing pages carry a `_mes_lang` meta value and their own fully
 * translated body copy. This plugin handles the parts that are shared, because
 * the header, footer, signup form and cookie notice come from template parts
 * and other plugins rather than from the page content: the chrome strings, the
 * in-page anchors, the document language and the hreflang set.
 */

const MES_I18N_LANGS = ['es', 'fr', 'de'];

/** Home path for each language; English lives at the site root. */
function mes_i18n_home(string $lang): string
{
    return 'en' === $lang ? '/' : "/{$lang}/";
}

/** Language of the page being rendered, derived from the queried page's meta. */
function mes_i18n_current(): string
{
    static $cached = null;
    if (null !== $cached) {
        return $cached;
    }

    $cached = 'en';
    if (is_singular()) {
        $lang = get_post_meta((int) get_queried_object_id(), '_mes_lang', true);
        if (is_string($lang) && in_array($lang, MES_I18N_LANGS, true)) {
            $cached = $lang;
        }
    }

    return $cached;
}

/**
 * Chrome strings. Keys are the English text that the shared templates and the
 * signup plugin emit; values are per language.
 */
function mes_i18n_strings(): array
{
    static $map = null;
    if (null !== $map) {
        return $map;
    }

    $map = [
        'es' => [
            'Audio demo' => 'Demostración de audio',
            'Pricing' => 'Precios',
            'Privacy Policy' => 'Política de privacidad',
            'Get started' => 'Empezar',
            'Home' => 'Inicio',
            'Early access' => 'Acceso anticipado',
            'Your inbox, read aloud, interactive.' => 'Tu bandeja, leída en voz alta e interactiva.',
            'Copyright © 2026 My Email Secretary - All Rights Reserved.' => 'Copyright © 2026 My Email Secretary - Todos los derechos reservados.',
            'One email when your invite is ready. No marketing, ever.' => 'Un correo cuando tu invitación esté lista. Nunca marketing.',
            'Your email' => 'Tu correo electrónico',
            'Join the list' => 'Unirme a la lista',
            'By signing up you agree to our' => 'Al apuntarte aceptas nuestra',
            'privacy policy' => 'política de privacidad',
            '. Unsubscribe any time in one click.' => '. Date de baja con un clic cuando quieras.',
            'One cookie, nothing else.' => 'Una cookie y nada más.',
            'This site stores a single first-party cookie so it can remember that you dismissed this notice. There is no analytics, no advertising tracker, and no third-party request on this page.' => 'Este sitio guarda una única cookie propia para recordar que has cerrado este aviso. No hay analítica, ni rastreadores publicitarios, ni peticiones a terceros en esta página.',
            'Got it' => 'Entendido',
            'Learn more' => 'Saber más',
            'You are on the beta list. We will email you the moment a build is ready for you.' => 'Estás en la lista beta. Te escribiremos en cuanto haya una versión lista para ti.',
            'That address is already on the beta list — nothing more to do.' => 'Esa dirección ya está en la lista beta: no tienes que hacer nada más.',
            'That email address did not look valid. Please check it and try again.' => 'Esa dirección de correo no parece válida. Revísala e inténtalo de nuevo.',
            'Several signups have already come from this connection. Please try again later.' => 'Ya se han hecho varios registros desde esta conexión. Inténtalo de nuevo más tarde.',
            'The form session expired. Please submit again.' => 'La sesión del formulario ha caducado. Envíalo de nuevo.',
            'Something went wrong saving your signup. Please try again.' => 'Algo ha fallado al guardar tu registro. Inténtalo de nuevo.',
        ],
        'fr' => [
            'Audio demo' => 'Démo audio',
            'Pricing' => 'Tarifs',
            'Privacy Policy' => 'Politique de confidentialité',
            'Get started' => 'Commencer',
            'Home' => 'Accueil',
            'Early access' => 'Accès anticipé',
            'Your inbox, read aloud, interactive.' => 'Votre boîte, lue à voix haute et interactive.',
            'Copyright © 2026 My Email Secretary - All Rights Reserved.' => 'Copyright © 2026 My Email Secretary - Tous droits réservés.',
            'One email when your invite is ready. No marketing, ever.' => 'Un courriel quand votre invitation est prête. Aucun marketing, jamais.',
            'Your email' => 'Votre courriel',
            'Join the list' => 'Rejoindre la liste',
            'By signing up you agree to our' => 'En vous inscrivant, vous acceptez notre',
            'privacy policy' => 'politique de confidentialité',
            '. Unsubscribe any time in one click.' => '. Désinscription en un clic à tout moment.',
            'One cookie, nothing else.' => 'Un cookie, rien d’autre.',
            'This site stores a single first-party cookie so it can remember that you dismissed this notice. There is no analytics, no advertising tracker, and no third-party request on this page.' => 'Ce site stocke un unique cookie interne pour se souvenir que vous avez fermé cet avis. Aucune analyse, aucun traceur publicitaire, aucune requête tierce sur cette page.',
            'Got it' => 'Compris',
            'Learn more' => 'En savoir plus',
            'You are on the beta list. We will email you the moment a build is ready for you.' => 'Vous êtes sur la liste bêta. Nous vous écrirons dès qu’une version sera prête pour vous.',
            'That address is already on the beta list — nothing more to do.' => 'Cette adresse est déjà sur la liste bêta — rien de plus à faire.',
            'That email address did not look valid. Please check it and try again.' => 'Cette adresse e-mail ne semble pas valide. Vérifiez-la et réessayez.',
            'Several signups have already come from this connection. Please try again later.' => 'Plusieurs inscriptions sont déjà venues de cette connexion. Veuillez réessayer plus tard.',
            'The form session expired. Please submit again.' => 'La session du formulaire a expiré. Veuillez soumettre à nouveau.',
            'Something went wrong saving your signup. Please try again.' => 'Une erreur s’est produite lors de l’enregistrement de votre inscription. Veuillez réessayer.',
        ],
        'de' => [
            'Audio demo' => 'Audio-Demo',
            'Pricing' => 'Preise',
            'Privacy Policy' => 'Datenschutz',
            'Get started' => 'Loslegen',
            'Home' => 'Start',
            'Early access' => 'Früher Zugang',
            'Your inbox, read aloud, interactive.' => 'Ihr Posteingang, vorgelesen und interaktiv.',
            'Copyright © 2026 My Email Secretary - All Rights Reserved.' => 'Copyright © 2026 My Email Secretary - Alle Rechte vorbehalten.',
            'One email when your invite is ready. No marketing, ever.' => 'Eine E-Mail, wenn Ihre Einladung bereit ist. Kein Marketing, nie.',
            'Your email' => 'Ihre E-Mail-Adresse',
            'Join the list' => 'Auf die Liste',
            'By signing up you agree to our' => 'Mit der Anmeldung akzeptieren Sie unsere',
            'privacy policy' => 'Datenschutzerklärung',
            '. Unsubscribe any time in one click.' => '. Jederzeit mit einem Klick abbestellbar.',
            'One cookie, nothing else.' => 'Ein Cookie, sonst nichts.',
            'This site stores a single first-party cookie so it can remember that you dismissed this notice. There is no analytics, no advertising tracker, and no third-party request on this page.' => 'Diese Website speichert ein einziges First-Party-Cookie, um sich zu merken, dass Sie diesen Hinweis geschlossen haben. Keine Analyse, kein Werbetracker, keine Anfrage an Dritte auf dieser Seite.',
            'Got it' => 'Verstanden',
            'Learn more' => 'Mehr erfahren',
            'You are on the beta list. We will email you the moment a build is ready for you.' => 'Sie sind auf der Beta-Liste. Wir schreiben Ihnen, sobald eine Version für Sie bereit ist.',
            'That address is already on the beta list — nothing more to do.' => 'Diese Adresse steht bereits auf der Beta-Liste – nichts weiter zu tun.',
            'That email address did not look valid. Please check it and try again.' => 'Diese E-Mail-Adresse scheint nicht gültig zu sein. Bitte prüfen und erneut versuchen.',
            'Several signups have already come from this connection. Please try again later.' => 'Von dieser Verbindung sind bereits mehrere Anmeldungen eingegangen. Bitte versuchen Sie es später erneut.',
            'The form session expired. Please submit again.' => 'Die Formularsitzung ist abgelaufen. Bitte erneut absenden.',
            'Something went wrong saving your signup. Please try again.' => 'Beim Speichern Ihrer Anmeldung ist etwas schiefgegangen. Bitte versuchen Sie es erneut.',
        ],
    ];

    return $map;
}

/**
 * Rewrites the rendered page for its language. Runs only on localised pages, so
 * the English site is byte-identical to what WordPress would print unaided.
 */
function mes_i18n_filter_html(string $html, string $lang): string
{
    /*
     * The flag block is protected first. Its links point deliberately at other
     * languages, so the generic "href=\"/\"" rewrite below would otherwise send
     * the English flag to the localised home.
     */
    $flags = '';
    if (preg_match('#<div class="mes-langs">.*?</div>#s', $html, $match)) {
        $flags = $match[0];
        $html = str_replace($flags, '@@MES_LANGS@@', $html);
    }

    $strings = mes_i18n_strings()[$lang] ?? [];
    if ($strings) {
        // Longest first: "Privacy Policy" must win over any shorter overlap.
        uksort($strings, static fn ($a, $b) => strlen($b) <=> strlen($a));
        $html = str_replace(array_keys($strings), array_values($strings), $html);
    }

    // In-page anchors and the logo link must stay inside the current language.
    $prefix = mes_i18n_home($lang);
    if ('en' !== $lang) {
        foreach (['/#hear', '/#pricing', '/#get-started'] as $fragment) {
            $html = str_replace('href="' . $fragment . '"', 'href="' . $prefix . ltrim($fragment, '/') . '"', $html);
        }
        $html = str_replace('href="/"', 'href="' . $prefix . '"', $html);
    }

    if ('' !== $flags) {
        $flags = str_replace(
            'data-lang="' . $lang . '"',
            'data-lang="' . $lang . '" aria-current="page"',
            $flags
        );
        $html = str_replace('@@MES_LANGS@@', $flags, $html);
    }

    return $html;
}

add_action('template_redirect', static function (): void {
    if (is_admin() || is_feed() || is_robots() || is_404()) {
        return;
    }
    if (defined('DOING_AJAX') && DOING_AJAX) {
        return;
    }

    // Runs on English too, if only to mark the English flag as current.
    $lang = mes_i18n_current();
    ob_start(static fn (string $html): string => mes_i18n_filter_html($html, $lang));
}, 0);

/** Document language, so screen readers and hyphenation follow the page. */
add_filter('language_attributes', static function (string $output): string {
    // The copy is British English, so the document language says so rather than
    // inheriting the en-US WordPress default.
    $tags = ['en' => 'en-GB', 'es' => 'es', 'fr' => 'fr', 'de' => 'de'];
    $tag = $tags[mes_i18n_current()] ?? null;
    if (null === $tag) {
        return $output;
    }

    return preg_replace('/lang="[^"]*"/', 'lang="' . esc_attr($tag) . '"', $output) ?: $output;
});

/** hreflang set, plus x-default for the English original. */
add_action('wp_head', static function (): void {
    if (!is_front_page() && 'en' === mes_i18n_current()) {
        return;
    }

    $set = ['en' => '/'] + array_combine(MES_I18N_LANGS, array_map('mes_i18n_home', MES_I18N_LANGS));
    foreach ($set as $code => $path) {
        printf(
            "<link rel=\"alternate\" hreflang=\"%s\" href=\"%s\" />\n",
            esc_attr($code),
            esc_url(home_url($path))
        );
    }
    printf(
        "<link rel=\"alternate\" hreflang=\"x-default\" href=\"%s\" />\n",
        esc_url(home_url('/'))
    );
}, 1);
