<?php
/**
 * Plugin Name:       LePhare – Formulaires
 * Description:       Style sobre et accessible des formulaires WPForms (classe .lephare-form), design de la page Contact (classe .lephare-page) et carte Google chargée seulement après un clic. Les fichiers ne sont chargés que sur les pages qui en ont besoin.
 * Version:           1.1.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            FREEDEV (DieuMerci, pour Arnold – issue #11)
 * License:           GPL-2.0-or-later
 * Text Domain:       lephare-formulaires
 *
 * Réutilisable : ajouter la classe « lephare-form » à un formulaire (WPForms > Réglages > Général >
 * Avancé > Classes CSS du formulaire) suffit pour lui donner ce style (PFP, prière, sites Bukavu / Bujumbura).
 * Couleurs et polices : variables globales Kadence (--global-palette1…13, --global-body-font-family).
 * Sources lisibles dans assets/*.css|js ; le site charge les versions .min (node outils/compacter.mjs),
 * sauf si SCRIPT_DEBUG est activé.
 */

defined( 'ABSPATH' ) || exit;

const LEPHARE_FORMULAIRES_VERSION = '1.1.0';

/**
 * Contenu de la page affichée (texte + données Elementor), pour savoir quels fichiers charger.
 */
function lephare_formulaires_contenu_page(): array {
	if ( ! is_singular() ) {
		return [ '', '' ];
	}
	$id = get_queried_object_id();
	return [ (string) get_post_field( 'post_content', $id ), (string) get_post_meta( $id, '_elementor_data', true ) ];
}

/**
 * Ajoute un fichier du plugin (version compactée sauf en mode débogage).
 */
function lephare_formulaires_fichier( string $nom, string $type, array $deps = [] ): void {
	$dossier = plugin_dir_path( __FILE__ ) . 'assets/';
	$fichier = ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) || ! file_exists( $dossier . $nom . '.min.' . $type ) ? $nom . '.' . $type : $nom . '.min.' . $type;
	$url     = plugin_dir_url( __FILE__ ) . 'assets/' . $fichier;
	$version = LEPHARE_FORMULAIRES_VERSION . '.' . filemtime( $dossier . $fichier );
	if ( 'css' === $type ) {
		wp_enqueue_style( $nom, $url, $deps, $version );
	} else {
		wp_enqueue_script( $nom, $url, $deps, $version, [ 'in_footer' => true, 'strategy' => 'defer' ] );
	}
}

function lephare_formulaires_ajouter_fichiers(): void {
	if ( wp_style_is( 'lephare-formulaires', 'enqueued' ) ) {
		return;
	}
	lephare_formulaires_fichier( 'lephare-formulaires', 'css' );
	lephare_formulaires_fichier( 'lephare-formulaires', 'js' );
}

add_action(
	'wp_enqueue_scripts',
	static function () {
		[ $contenu, $elementor ] = lephare_formulaires_contenu_page();
		$a_un_formulaire = has_shortcode( $contenu, 'wpforms' ) || has_block( 'wpforms/form-selector', $contenu )
			|| false !== strpos( $elementor, '[wpforms' ) || false !== strpos( $elementor, '"widgetType":"wpforms"' );
		if ( $a_un_formulaire ) {
			lephare_formulaires_ajouter_fichiers();
		}
		// Design de la page Contact : seulement si la page utilise la classe « lephare-page ».
		if ( false !== strpos( $elementor, 'lephare-page' ) ) {
			lephare_formulaires_ajouter_fichiers();
			lephare_formulaires_fichier( 'lephare-contact', 'css', [ 'lephare-formulaires' ] );
		}
	},
	20
);

// Filet de sécurité : formulaire ajouté ailleurs (widget, modèle…) → fichiers ajoutés au moment où il s'affiche.
add_action( 'wpforms_frontend_output_before', 'lephare_formulaires_ajouter_fichiers' );
