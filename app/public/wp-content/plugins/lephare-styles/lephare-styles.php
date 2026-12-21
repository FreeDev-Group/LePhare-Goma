<?php
/**
 * Plugin Name:       LePhare – Styles du site
 * Description:       Règles CSS communes du site LePhare/Goma (lisibilité des titres d'articles sur fond sombre, pas de majuscules automatiques sur les boutons et titres).
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Author:            FREEDEV – LePhare/Goma
 * License:           GPL-2.0-or-later
 * Text Domain:       lephare-styles
 *
 * Ces règles étaient dans « Personnaliser → CSS additionnel ». Une fois ce plugin activé
 * sur le site, vider ce champ pour ne pas les avoir en double.
 */

defined( 'ABSPATH' ) || exit;

add_action(
'wp_enqueue_scripts',
static function () {
wp_register_style( 'lephare-styles', false, array(), '1.0.0' );
wp_enqueue_style( 'lephare-styles' );
wp_add_inline_style(
'lephare-styles',
'
/* Accueil : titres des articles lisibles sur fond sombre */
.home .kb-posts .entry-title,
.home .kb-posts .entry-title a { color: #ffffff !important; }
.home .kb-posts .entry-title a:hover { color: #f8b4d0 !important; }

/* Textes en français : pas de majuscules automatiques sur les boutons et titres */
.kb-button, .kb-btn-wrap a, .wp-block-button__link, .button, a.kt-button,
.entry-content h1, .entry-content h2, .entry-content h3, .entry-content h4 { text-transform: none !important; }
'
);
}
);
