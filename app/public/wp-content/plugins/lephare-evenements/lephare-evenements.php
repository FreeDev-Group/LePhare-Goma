<?php
/**
 * Plugin Name:       LePhare – Liste des événements
 * Description:       Shortcode [lephare_evenements] qui affiche les événements de The Events Calendar (à la une, à venir, passés) pour la page Événements construite avec Elementor.
 * Version:           3.13.1
 * Requires at least: 6.4
 * Requires PHP:      8.0
 * Requires Plugins:  the-events-calendar
 * Author:            FREEDEV – LePhare/Goma
 * License:           GPL-2.0-or-later
 * Text Domain:       lephare-evenements
 *
 * Utilisation (widget « Shortcode » d'Elementor) :
 *   [lephare_evenements quand="a-la-une" style="vertical"]           Prochain événement (photo en haut, panneau bleu nuit).
 *   [lephare_evenements quand="a-la-une"]                            Prochain événement (photo + panneau bleu nuit).
 *   [lephare_evenements quand="a-venir" decaler="1" style="mini"]    Liste « À suivre » (colonne latérale).
 *   [lephare_evenements quand="a-venir" decaler="1"]                 Événements suivants : programme, une ligne par événement.
 *   [lephare_evenements quand="passes" style="cartes"]               Événements passés : cartes blanches, la plus récente en grand.
 *   [lephare_evenements quand="dates"]                               Bouton « Choisir une date » et son calendrier (bannière).
 *   [lephare_evenements quand="passes" style="compact"]              Événements passés, liste compacte.
 *
 * Page de détail d'un événement : modele-evenement.php remplace l'affichage de The Events Calendar
 * (textes et dates en français, style de la page Événements). Aucun réglage n'est nécessaire.
 *
 * Les événements sont gérés par les admins dans « Événements » (The Events Calendar) :
 * titre, date, heure, lieu, description, image à la une. Rien n'est écrit en dur ici.
 *
 * La mise en page (sections, titres, couleurs, boutons, animations d'entrée) est faite avec les
 * réglages natifs d'Elementor. Ce plugin ne met en forme que le contenu généré par le shortcode.
 * Les cartes apparaissent en cascade au défilement (assets/lephare-evenements.js), sauf si
 * l'utilisateur a demandé moins de mouvements (prefers-reduced-motion) ou sans JavaScript.
 */

defined( 'ABSPATH' ) || exit;

const LEPHARE_EVTS_VERSION = '3.13.1';

/**
 * Feuille de style + script d'animation : chargés uniquement sur les pages qui utilisent le shortcode.
 */
add_action(
	'wp_enqueue_scripts',
	static function () {
		wp_register_style(
			'lephare-evenements',
			plugins_url( 'assets/lephare-evenements.css', __FILE__ ),
			array(),
			LEPHARE_EVTS_VERSION
		);
		wp_register_script(
			'lephare-evenements',
			plugins_url( 'assets/lephare-evenements.js', __FILE__ ),
			array(),
			LEPHARE_EVTS_VERSION,
			array( 'in_footer' => true, 'strategy' => 'defer' )
		);

		if ( is_singular( 'tribe_events' ) ) {
			wp_enqueue_style(
				'lephare-evenement-detail',
				plugins_url( 'assets/lephare-evenement-detail.css', __FILE__ ),
				array( 'lephare-evenements' ),
				LEPHARE_EVTS_VERSION
			);
			wp_enqueue_script(
				'lephare-evenement-detail',
				plugins_url( 'assets/lephare-evenement-detail.js', __FILE__ ),
				array(),
				LEPHARE_EVTS_VERSION,
				array( 'in_footer' => true, 'strategy' => 'defer' )
			);
		} elseif ( is_singular() ) {
			$post_id = get_queried_object_id();
			$content = (string) get_post_field( 'post_content', $post_id ) . (string) get_post_meta( $post_id, '_elementor_data', true );
			if ( false !== strpos( $content, 'lephare_evenements' ) ) {
				wp_enqueue_style( 'lephare-evenements' );
				wp_enqueue_script( 'lephare-evenements' );
			}
		}
	}
);

add_shortcode( 'lephare_evenements', 'lephare_evts_shortcode' );

/* -------------------------------------------------------------------------
 * Page de détail d'un événement
 * ---------------------------------------------------------------------- */
add_filter( 'template_include', 'lephare_evts_modele', 99 ); // Après The Events Calendar (50).
add_filter( 'document_title_parts', 'lephare_evts_titre_onglet', 99 );

// La page attend sa grande photo avant le premier affichage : la photo de la carte peut glisser jusqu'à elle
// (transition entre pages, voir assets/lephare-evenements.js). Les autres navigateurs ignorent cette ligne.
add_action(
	'wp_head',
	static function () {
		if ( is_singular( 'tribe_events' ) && has_post_thumbnail() && ! post_password_required() ) {
			echo '<link rel="expect" href="#lph-photo" blocking="render">' . "\n";
		}
	},
	1
);

/**
 * Modèle de page du plugin pour un événement seul.
 *
 * @param string $modele Chemin du modèle choisi par WordPress.
 * @return string
 */
function lephare_evts_modele( $modele ) {
	if ( ! is_singular( 'tribe_events' ) || is_embed() || ! function_exists( 'tribe_events' ) ) {
		return $modele;
	}
	return __DIR__ . '/modele-evenement.php';
}

/**
 * Titre de l'onglet : le nom de l'événement (The Events Calendar affiche « Events for December 2026 »).
 *
 * @param array $parties Parties du titre.
 * @return array
 */
function lephare_evts_titre_onglet( $parties ) {
	if ( is_singular( 'tribe_events' ) ) {
		$parties['title'] = wp_strip_all_tags( get_the_title( get_queried_object_id() ) );
	}
	return $parties;
}

/**
 * Adresse de la page Événements (à défaut : l'agenda de The Events Calendar).
 *
 * @return string
 */
function lephare_evts_page() {
	$page = get_page_by_path( 'evenements' );
	return $page && 'publish' === $page->post_status ? get_permalink( $page ) : tribe_get_events_link();
}

/**
 * État d'un événement : annulé, reporté, terminé ou à venir (avec le compte à rebours).
 *
 * @param int                    $id    Événement.
 * @param DateTimeImmutable|null $debut Début.
 * @return array{type:string,texte:string,raison:string}
 */
function lephare_evts_statut( $id, $debut ) {
	$statut = get_post_meta( $id, '_tribe_events_status', true );
	$raison = wp_strip_all_tags( (string) get_post_meta( $id, '_tribe_events_status_reason', true ) );

	if ( 'canceled' === $statut ) {
		return array( 'type' => 'annule', 'texte' => 'Événement annulé', 'raison' => $raison );
	}
	if ( 'postponed' === $statut ) {
		return array( 'type' => 'reporte', 'texte' => 'Événement reporté', 'raison' => $raison );
	}
	if ( tribe_is_past_event( get_post( $id ) ) ) {
		$depuis = lephare_evts_depuis( $debut );
		return array( 'type' => 'termine', 'texte' => 'Terminé' === $depuis ? $depuis : 'Terminé · ' . $depuis, 'raison' => '' );
	}
	$rebours = lephare_evts_rebours( $debut );
	return array( 'type' => 'a-venir', 'texte' => $rebours ? $rebours : 'À venir', 'raison' => '' );
}

/**
 * Texte de l'événement, sans les blocs de The Events Calendar (date, lieu, image…) : ces
 * informations sont déjà affichées, en français, par le modèle.
 *
 * @return string
 */
function lephare_evts_contenu() {
	$masquer = static function ( $rendu, $bloc ) {
		$blocs = array( 'event-datetime', 'featured-image', 'event-links', 'classic-event-details', 'event-venue', 'event-organizer', 'event-price', 'event-website', 'event-category', 'event-tags' );
		return in_array( $bloc['blockName'], preg_filter( '/^/', 'tribe/', $blocs ), true ) ? '' : $rendu;
	};
	add_filter( 'pre_render_block', $masquer, 10, 2 );
	$html = apply_filters( 'the_content', get_the_content() );
	remove_filter( 'pre_render_block', $masquer, 10 );
	return $html;
}

/**
 * Cartes « Autres événements » : d'abord ceux à venir, puis les passés les plus récents.
 *
 * @param int $id     Événement affiché (exclu).
 * @param int $nombre Nombre de cartes.
 * @return string
 */
function lephare_evts_autres( $id, $nombre = 3 ) {
	$events = array_merge( lephare_evts_requete( false, $nombre + 1, 0 ), lephare_evts_requete( true, $nombre + 1, 0 ) );
	$events = array_filter( $events, static fn( $event ) => (int) $event->ID !== (int) $id );
	return $events ? lephare_evts_fiches( array_slice( array_values( $events ), 0, $nombre ) ) : '';
}

/**
 * Logos officiels de WhatsApp et Facebook.
 * Tracés : Font Awesome Free 5.15 (CC BY 4.0, https://fontawesome.com), déjà fourni avec Elementor.
 *
 * @param string $nom whatsapp | facebook.
 * @return string
 */
function lephare_evts_logo( $nom ) {
	$logos = array(
		'whatsapp' => array( '0 0 448 512', 'M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.5-6.6z' ),
		'facebook' => array( '0 0 512 512', 'M504 256C504 119 393 8 256 8S8 119 8 256c0 123.78 90.69 226.38 209.25 245V327.69h-63V256h63v-54.64c0-62.15 37-96.48 93.67-96.48 27.14 0 55.52 4.84 55.52 4.84v61h-31.28c-30.8 0-40.41 19.12-40.41 38.73V256h68.78l-11 71.69h-57.78V501C413.31 482.38 504 379.78 504 256z' ),
	);
	return isset( $logos[ $nom ] ) ? '<svg class="lph-logo lph-logo--' . $nom . '" viewBox="' . $logos[ $nom ][0] . '" fill="currentColor" aria-hidden="true" focusable="false"><path d="' . $logos[ $nom ][1] . '"/></svg>' : '';
}

/**
 * Partage de l'événement : simples liens (aucun script extérieur, aucun suivi des visiteurs).
 * « Copier le lien » et « Autres » (menu de partage du téléphone) sont affichés par le script s'ils sont possibles.
 *
 * @param array $d Données de l'événement.
 * @return string
 */
function lephare_evts_partage( $d ) {
	$titre = html_entity_decode( wp_strip_all_tags( $d['titre'] ), ENT_QUOTES, 'UTF-8' );
	$texte = $titre . ( $d['jour_complet'] ? ' – ' . $d['jour_complet'] : '' );
	$liens = array(
		'whatsapp' => array( 'WhatsApp', 'https://wa.me/?text=' . rawurlencode( $texte . ' ' . $d['url'] ) ),
		'facebook' => array( 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u=' . rawurlencode( $d['url'] ) ),
	);

	$out = '<div class="lph-partage" role="group" aria-labelledby="lph-partage-titre"><p class="lph-partage__titre" id="lph-partage-titre">Partager cet événement</p><div class="lph-partage__liens">';
	foreach ( $liens as $cle => $lien ) {
		$out .= '<a class="lph-partage__lien lph-partage__lien--' . $cle . '" href="' . esc_url( $lien[1] ) . '" target="_blank" rel="noopener noreferrer"><span class="lph-partage__icone">' . lephare_evts_logo( $cle ) . '</span><span><span class="screen-reader-text">Partager sur </span>' . esc_html( $lien[0] ) . '<span class="screen-reader-text"> (nouvel onglet)</span></span></a>';
	}
	$out .= '<button type="button" class="lph-partage__lien" data-lph-copier="' . esc_url( $d['url'] ) . '" hidden><span class="lph-partage__icone">' . lephare_evts_icone( 'lien' ) . lephare_evts_icone( 'coche' ) . '</span><span>Copier le lien</span></button>';
	$out .= '<button type="button" class="lph-partage__lien" data-lph-partager="' . esc_attr( $texte ) . '" hidden><span class="lph-partage__icone">' . lephare_evts_icone( 'partager' ) . '</span><span>Autres</span></button>';
	return $out . '</div><p class="lph-partage__message" role="status" data-lph-copie-message></p></div>';
}

/**
 * Ligne de la carte « Informations pratiques ». Rien n'est affiché si la valeur est vide.
 *
 * @param string $icone     Icône.
 * @param string $nom       Nom de l'information.
 * @param string $valeur    Valeur.
 * @param string $precision Deuxième ligne (adresse).
 */
function lephare_evts_info( $icone, $nom, $valeur, $precision = '' ) {
	if ( '' === (string) $valeur ) {
		return;
	}
	echo '<div class="lph-detail__info"><dt>' . lephare_evts_icone( $icone ) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		. esc_html( $nom ) . '</dt><dd>' . esc_html( $valeur )
		. ( $precision ? '<span class="lph-detail__precision">' . esc_html( $precision ) . '</span>' : '' ) . '</dd></div>';
}

/**
 * Rendu du shortcode.
 *
 * @param array|string $atts Attributs.
 * @return string
 */
function lephare_evts_shortcode( $atts ) {
	if ( ! function_exists( 'tribe_events' ) ) {
		return '';
	}

	$atts = shortcode_atts(
		array(
			'quand'   => 'a-venir', // a-la-une | a-venir | passes.
			'nombre'  => 9,
			'decaler' => 0,
			'style'   => 'grille', // grille | compact | mini | vertical (à la une).
			'titre'   => 'h3',     // Niveau des titres des cartes de la grille (h3 | h4).
		),
		$atts,
		'lephare_evenements'
	);

	wp_enqueue_style( 'lephare-evenements' );
	wp_enqueue_script( 'lephare-evenements' );

	$quand   = sanitize_key( $atts['quand'] );
	$style   = sanitize_key( $atts['style'] );
	$nombre  = max( 1, min( 50, (int) $atts['nombre'] ) );
	$decaler = max( 0, (int) $atts['decaler'] );

	if ( 'a-la-une' === $quand ) {
		$events = lephare_evts_requete( false, 1, 0 );
		return $events
			? lephare_evts_carte_une( $events[0], 'vertical' === $style )
			: lephare_evts_attente();
	}

	if ( 'dates' === $quand ) {
		return lephare_evts_dates();
	}

	if ( 'apercu' === $quand ) {
		return lephare_evts_apercu();
	}

	if ( 'resume' === $quand ) {
		return 'passes' === $style ? lephare_evts_resume_passes() : lephare_evts_resume();
	}

	// Rien après l'événement à la une : on laisse un simple repère, et la feuille de style
	// masque tout le bloc « À suivre » (titre compris).
	$suite_vide = '<span class="lph-suite-vide" hidden></span>';

	if ( 'mini' === $style && 'passes' !== $quand ) {
		$events = lephare_evts_requete( false, $nombre, $decaler );
		if ( empty( $events ) ) {
			return $decaler > 0 ? $suite_vide : lephare_evts_vide( 'Aucun événement à venir pour le moment.', true );
		}
		$html = '<ul class="lph-mini" role="list">';
		foreach ( $events as $rang => $event ) {
			$html .= lephare_evts_mini( $event, $rang );
		}
		return $html . '</ul>';
	}

	$passes = ( 'passes' === $quand );
	$events = lephare_evts_requete( $passes, $nombre, $decaler );

	if ( empty( $events ) ) {
		if ( ! $passes && $decaler > 0 ) {
			return $suite_vide;
		}
		return lephare_evts_vide( $passes ? 'Aucun événement passé pour le moment.' : 'Aucun événement à venir pour le moment.' );
	}

	// Événements passés (style « cartes ») : cartes blanches, la plus récente sur toute la largeur.
	if ( $passes && 'cartes' === $style ) {
		return lephare_evts_fiches( $events, sanitize_key( $atts['titre'] ) );
	}

	if ( $passes || 'compact' === $atts['style'] ) {
		$html = '<ul class="lph-liste" role="list">';
		foreach ( $events as $rang => $event ) {
			$html .= lephare_evts_ligne( $event, $passes, $rang );
		}
		return $html . '</ul>';
	}

	// Suite du programme, après l'événement à la une.
	if ( $decaler > 0 && 'grille' === $style ) {
		return lephare_evts_programme( $events, sanitize_key( $atts['titre'] ) );
	}

	$html = '<ul class="lph-grille" role="list">';
	foreach ( $events as $rang => $event ) {
		$html .= lephare_evts_carte( $event, $rang, sanitize_key( $atts['titre'] ) );
	}
	return $html . '</ul>';
}

add_filter( 'elementor/frontend/the_content', 'lephare_evts_bouton_sans_avenir' );

/**
 * Page Événements : dans les paragraphes simples, « : » et « ? » ne commencent jamais une ligne
 * et « rejoignez-nous » n'est jamais coupé en deux. Le texte réglé dans Elementor n'est pas modifié.
 *
 * @param string $content HTML de la page.
 * @return string
 */
function lephare_evts_typographie( $content ) {
	if ( ! is_string( $content ) || false === strpos( $content, 'lph-hero' ) ) {
		return $content;
	}
	$resultat = preg_replace_callback(
		'~<p>[^<]+</p>~u',
		static function ( $m ) {
			$texte = preg_replace( '~ ([:;?!])~u', "\u{00A0}$1", $m[0] );
			return preg_replace( '~(\p{L})-(nous|vous)\b~u', "$1-\u{2060}$2", $texte );
		},
		$content
	);
	return is_string( $resultat ) ? $resultat : $content;
}
add_filter( 'elementor/frontend/the_content', 'lephare_evts_typographie', 100 );

/**
 * Bouton de la bannière « Voir le prochain événement » (lien #prochain-evenement) : quand aucun
 * événement n'est à venir, il mène aux événements passés (section Elementor de classe « lph-passes »).
 *
 * Le texte et le lien réglés dans Elementor ne sont pas modifiés : ils reviennent dès qu'un
 * événement est programmé. Ce filtre passe après le cache d'Elementor, donc à chaque affichage.
 *
 * @param string $content HTML de la page.
 * @return string
 */
function lephare_evts_bouton_sans_avenir( $content ) {
	if (
		! is_string( $content )
		|| false === strpos( $content, 'href="#prochain-evenement"' )
		|| ! function_exists( 'tribe_events' )
		|| lephare_evts_requete( false, 1, 0 )
		|| ! lephare_evts_requete( true, 1, 0 )
	) {
		return $content;
	}

	// Ancre de la section « Événements passés » (on garde l'identifiant choisi dans Elementor s'il existe).
	$html = new WP_HTML_Tag_Processor( $content );
	if ( ! $html->next_tag( array( 'class_name' => 'lph-passes' ) ) ) {
		return $content;
	}
	$ancre = $html->get_attribute( 'id' );
	if ( ! is_string( $ancre ) || '' === $ancre ) {
		$ancre = 'evenements-passes';
		$html->set_attribute( 'id', $ancre );
	}

	$resultat = preg_replace_callback(
		'~<a\b[^>]*\shref="#prochain-evenement"[^>]*>.*?</a>~s',
		static function ( $m ) use ( $ancre ) {
			$lien = str_replace( 'href="#prochain-evenement"', 'href="#' . esc_attr( $ancre ) . '"', $m[0] );
			return preg_replace( '~(<span class="elementor-button-text">)[^<]*(</span>)~', '$1Voir les événements passés$2', $lien );
		},
		$html->get_updated_html()
	);

	return is_string( $resultat ) ? $resultat : $content;
}

/**
 * Récupère les événements publiés.
 *
 * @param bool $passes  Événements passés ?
 * @param int  $nombre  Nombre maximum.
 * @param int  $decaler Nombre d'événements à sauter.
 * @return WP_Post[]
 */
function lephare_evts_requete( $passes, $nombre, $decaler ) {
	$query = tribe_events()->where( 'status', 'publish' )->per_page( $nombre + $decaler );
	if ( $passes ) {
		$query = $query->where( 'ends_before', 'now' )->order_by( 'event_date', 'DESC' );
	} else {
		$query = $query->where( 'ends_after', 'now' )->order_by( 'event_date', 'ASC' );
	}
	return array_slice( (array) $query->all(), $decaler, $nombre );
}

/**
 * Données d'un événement prêtes à afficher.
 *
 * @param WP_Post $event Événement.
 * @return array
 */
function lephare_evts_donnees( $event ) {
	$id      = $event->ID;
	$debut   = lephare_evts_date( get_post_meta( $id, '_EventStartDate', true ) );
	$fin     = lephare_evts_date( get_post_meta( $id, '_EventEndDate', true ) );
	$journee = function_exists( 'tribe_event_is_all_day' ) && tribe_event_is_all_day( $id );

	$heure = '';
	if ( $journee ) {
		$heure = 'Toute la journée';
	} elseif ( $debut ) {
		$heure = lephare_evts_heure( $debut );
		if ( $fin && $fin > $debut && $fin->format( 'Y-m-d' ) === $debut->format( 'Y-m-d' ) ) {
			$heure .= ' – ' . lephare_evts_heure( $fin );
		}
	}

	$jour_complet = $debut ? lephare_evts_jour( $debut ) : '';
	if ( $debut && $fin && $fin->format( 'Y-m-d' ) !== $debut->format( 'Y-m-d' ) ) {
		$jour_complet = 'Du ' . $jour_complet . ' au ' . lephare_evts_jour( $fin );
	}

	$lieu = function_exists( 'tribe_get_venue' ) ? wp_strip_all_tags( (string) tribe_get_venue( $id ) ) : '';
	if ( $lieu && function_exists( 'tribe_get_city' ) ) {
		$ville = wp_strip_all_tags( (string) tribe_get_city( $id ) );
		if ( $ville && false === strpos( $lieu, $ville ) ) {
			$lieu .= ', ' . $ville;
		}
	}

	$extrait = has_excerpt( $id ) ? get_the_excerpt( $id ) : wp_strip_all_tags( strip_shortcodes( $event->post_content ) );

	return array(
		'id'           => $id,
		'url'          => get_permalink( $id ),
		'titre'        => get_the_title( $id ),
		'titre_id'     => 'lph-evt-' . $id . '-' . wp_unique_id(),
		'debut'        => $debut,
		'jour_complet' => $jour_complet ? lephare_evts_majuscule( $jour_complet ) : '',
		'datetime'     => $debut ? $debut->format( $journee ? 'Y-m-d' : 'Y-m-d\TH:i' ) : '',
		'heure'        => $heure,
		'lieu'         => $lieu,
		'extrait'      => wp_trim_words( $extrait, 30, '…' ),
	);
}

/**
 * Badge date (« 22 » + « NOV »). Masqué aux lecteurs d'écran : la date complète est donnée en texte.
 *
 * @param DateTimeImmutable|null $debut Début.
 * @param string                 $class Classe supplémentaire.
 * @return string
 */
function lephare_evts_badge( $debut, $class = '' ) {
	if ( ! $debut ) {
		return '';
	}
	$mois = array( 1 => 'JANV', 'FÉVR', 'MARS', 'AVR', 'MAI', 'JUIN', 'JUIL', 'AOÛT', 'SEPT', 'OCT', 'NOV', 'DÉC' );
	return '<span class="lph-badge ' . esc_attr( $class ) . '" aria-hidden="true">'
		. '<span class="lph-badge__jour">' . esc_html( $debut->format( 'j' ) ) . '</span>'
		. '<span class="lph-badge__mois">' . esc_html( $mois[ (int) $debut->format( 'n' ) ] ) . '</span>'
		. '</span>';
}

/**
 * Lignes « icône + texte » (date, heure, lieu).
 *
 * @param array $d       Données.
 * @param array $champs  Champs à afficher.
 * @return string
 */
function lephare_evts_meta( $d, $champs ) {
	$out = '<ul class="lph-meta" role="list">';
	foreach ( $champs as $champ ) {
		if ( 'date' === $champ && $d['jour_complet'] ) {
			$out .= '<li>' . lephare_evts_icone( 'calendrier' ) . '<time datetime="' . esc_attr( $d['datetime'] ) . '">' . esc_html( $d['jour_complet'] ) . '</time></li>';
		} elseif ( 'date-sr' === $champ && $d['jour_complet'] ) {
			$out .= '<li class="screen-reader-text"><time datetime="' . esc_attr( $d['datetime'] ) . '">' . esc_html( $d['jour_complet'] ) . '</time></li>';
		} elseif ( 'heure' === $champ && $d['heure'] ) {
			$out .= '<li>' . lephare_evts_icone( 'horloge' ) . '<span>' . esc_html( $d['heure'] ) . '</span></li>';
		} elseif ( 'lieu' === $champ && $d['lieu'] ) {
			$out .= '<li>' . lephare_evts_icone( 'repere' ) . '<span>' . esc_html( $d['lieu'] ) . '</span></li>';
		} elseif ( 'lieu-toujours' === $champ ) {
			// Ligne « Lieu » toujours affichée : lieu de l'événement, ou « Lieu à confirmer » si aucun lieu n'est renseigné.
			$out .= '<li class="lph-meta__lieu' . ( $d['lieu'] ? '' : ' lph-meta__lieu--a-confirmer' ) . '">' . lephare_evts_icone( 'repere' )
				. '<span><span class="screen-reader-text">Lieu : </span>' . esc_html( $d['lieu'] ? $d['lieu'] : 'Lieu à confirmer' ) . '</span></li>';
		}
	}
	return $out . '</ul>';
}

/**
 * Image à la une (texte alternatif issu de la Médiathèque).
 *
 * @param int    $id     Événement.
 * @param string $taille Taille.
 * @param string $sizes  Attribut sizes.
 * @return string
 */
function lephare_evts_image( $id, $taille, $sizes ) {
	if ( ! has_post_thumbnail( $id ) ) {
		return '<span class="lph-image-vide" aria-hidden="true">' . lephare_evts_icone( 'calendrier' ) . '</span>';
	}
	return get_the_post_thumbnail( $id, $taille, array( 'loading' => 'lazy', 'decoding' => 'async', 'sizes' => $sizes ) );
}

/**
 * Grande date de la page Événements : « 13 » en très grand, « déc. 2026 » à côté.
 * Lue « 13 déc. 2026 » par les lecteurs d'écran.
 *
 * @param array  $d      Données de l'événement.
 * @param string $classe Classe supplémentaire (lph-date--grande).
 * @return string
 */
function lephare_evts_grande_date( $d, $classe = '' ) {
	if ( ! $d['debut'] ) {
		return '';
	}
	$mois = array( 1 => 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.' );
	return '<p class="lph-date ' . esc_attr( $classe ) . '"><time datetime="' . esc_attr( $d['datetime'] ) . '">'
		. '<span class="lph-date__jour">' . esc_html( $d['debut']->format( 'j' ) ) . '</span> '
		. '<span class="lph-date__mois"><span>' . esc_html( $mois[ (int) $d['debut']->format( 'n' ) ] ) . '</span> <span>' . esc_html( $d['debut']->format( 'Y' ) ) . '</span></span></time></p>';
}

/**
 * Catégories de l'événement (The Events Calendar). Rien n'est affiché s'il n'y en a pas.
 *
 * @param int $id Événement.
 * @return string
 */
function lephare_evts_categories( $id ) {
	$termes = get_the_terms( $id, 'tribe_events_cat' );
	return is_array( $termes ) ? '<p class="lph-cat">' . esc_html( implode( ', ', wp_list_pluck( $termes, 'name' ) ) ) . '</p>' : '';
}

/**
 * Moment de l'événement, sans répéter la grande date : « Samedi, 15 h 00 – 18 h 00 ».
 * Sur plusieurs jours : « Du jeudi 24 décembre 2026 au samedi 26 décembre 2026, 8 h 00 ».
 *
 * @param array $d Données de l'événement.
 * @return string
 */
function lephare_evts_quand( $d ) {
	$jour  = str_starts_with( $d['jour_complet'], 'Du ' ) ? $d['jour_complet'] : strtok( $d['jour_complet'], ' ' );
	$heure = 'Toute la journée' === $d['heure'] ? 'toute la journée' : $d['heure'];
	// L'heure ne se coupe jamais en fin de ligne : espaces insécables, et jonction invisible après le tiret.
	$heure = str_replace( array( ' ', '–' ), array( "\u{00A0}", "–\u{2060}" ), (string) $heure );
	return implode( ', ', array_filter( array( (string) $jour, $heure ) ) );
}

/**
 * Prochain événement : grande photo et panneau bleu nuit avec la date en très grand.
 *
 * @param WP_Post $event    Événement.
 * @param bool    $vertical Image au-dessus du texte ?
 * @return string
 */
function lephare_evts_carte_une( $event, $vertical = false ) {
	$d       = lephare_evts_donnees( $event );
	$rebours = lephare_evts_rebours( $d['debut'] );
	$ical    = function_exists( 'tribe_get_single_ical_link' ) ? tribe_get_single_ical_link( $d['id'] ) : '';

	$out  = '<article class="lph-une' . ( $vertical ? ' lph-une--vertical' : '' ) . '" aria-labelledby="' . esc_attr( $d['titre_id'] ) . '" data-lph-anime>';
	$out .= '<div class="lph-une__media">' . lephare_evts_image( $d['id'], 'large', $vertical ? '(max-width: 1024px) 100vw, 780px' : '(max-width: 767px) 100vw, 725px' ) . '</div>';
	$out .= '<div class="lph-une__contenu">';
	if ( $rebours ) {
		$out .= '<p class="lph-une__rebours">' . esc_html( $rebours ) . '</p>';
	}
	$out .= lephare_evts_grande_date( $d, 'lph-date--grande' ) . lephare_evts_categories( $d['id'] );
	$out .= '<h3 class="lph-une__titre" id="' . esc_attr( $d['titre_id'] ) . '">' . esc_html( $d['titre'] ) . '</h3>';
	$out .= '<p class="lph-une__infos">' . esc_html( lephare_evts_quand( $d ) ) . '<br>' . esc_html( $d['lieu'] ? $d['lieu'] : 'Lieu à confirmer' ) . '</p>';
	if ( $d['extrait'] ) {
		$out .= '<p class="lph-une__extrait">' . esc_html( $d['extrait'] ) . '</p>';
	}
	$out .= '<div class="lph-une__actions">';
	$out .= '<a class="lph-btn" href="' . esc_url( $d['url'] ) . '">Voir les détails<span class="screen-reader-text"> : ' . esc_html( $d['titre'] ) . '</span></a>';
	if ( $ical ) {
		$out .= '<a class="lph-btn-secondaire" href="' . esc_url( $ical ) . '">Ajouter à l’agenda<span class="screen-reader-text"> : ' . esc_html( $d['titre'] ) . ' (fichier iCal)</span></a>';
	}
	return $out . '</div></div></article>';
}

/**
 * Programme « À suivre » : une ligne par événement. Un seul lien, étendu à toute la ligne.
 *
 * @param WP_Post[] $events Événements.
 * @param string    $niveau Balise des titres (h3 | h4).
 * @return string
 */
function lephare_evts_programme( $events, $niveau = 'h3' ) {
	$niveau = in_array( $niveau, array( 'h2', 'h3', 'h4' ), true ) ? $niveau : 'h3';
	$out    = '<ul class="lph-programme" role="list">';
	foreach ( $events as $event ) {
		$d    = lephare_evts_donnees( $event );
		$out .= '<li class="lph-programme__ligne" data-lph-anime>' . lephare_evts_grande_date( $d );
		$out .= '<div class="lph-programme__texte">' . lephare_evts_categories( $d['id'] ) . '<' . $niveau . ' class="lph-programme__titre"><a class="lph-lien-etendu" href="' . esc_url( $d['url'] ) . '">' . esc_html( $d['titre'] ) . '</a></' . $niveau . '></div>';
		$out .= '<p class="lph-programme__infos">' . esc_html( lephare_evts_quand( $d ) ) . '<br>' . esc_html( $d['lieu'] ? $d['lieu'] : 'Lieu à confirmer' ) . '</p>';
		$out .= '<span class="lph-suite" aria-hidden="true">Voir les détails <span class="lph-fleche">' . lephare_evts_icone( 'fleche' ) . '</span></span></li>';
	}
	return $out . '</ul>';
}

/**
 * Largeur de chaque carte sur une grille de 12 colonnes, sans case vide en fin de rangée :
 * si possible une première carte sur toute la largeur, puis des rangées de 3, puis des rangées de 4.
 *
 * @param int $n Nombre de cartes.
 * @return int[] 12, 6, 4 ou 3 pour chaque carte.
 */
function lephare_evts_largeurs( $n ) {
	foreach ( array( 1, 0 ) as $grande ) {
		for ( $trois = 0; $trois < 4; $trois++ ) {
			$reste = $n - $grande - 3 * $trois;
			if ( $reste >= 0 && 0 === $reste % 4 ) {
				return array_merge( array_fill( 0, $grande, 12 ), array_fill( 0, 3 * $trois, 4 ), array_fill( 0, $reste, 3 ) );
			}
		}
	}
	return array_fill( 0, $n, 6 ); // Deux cartes : une moitié chacune.
}

/**
 * Événements passés : cartes blanches, de la plus récente à la plus ancienne.
 *
 * @param WP_Post[] $events Événements, du plus récent au plus ancien.
 * @param string    $niveau Balise des titres.
 * @return string
 */
function lephare_evts_fiches( $events, $niveau = 'h3' ) {
	$niveau   = in_array( $niveau, array( 'h2', 'h3', 'h4' ), true ) ? $niveau : 'h3';
	$largeurs = lephare_evts_largeurs( count( $events ) );
	$petites  = count( array_filter( $largeurs, static fn( $l ) => $l < 12 ) );

	$out = '<ul class="lph-fiches' . ( $petites % 2 ? ' lph-fiches--impair' : '' ) . '" role="list">';
	foreach ( array_values( $events ) as $rang => $event ) {
		$d       = lephare_evts_donnees( $event );
		$largeur = $largeurs[ $rang ];
		$quand   = lephare_evts_quand( $d );

		$out .= '<li class="lph-fiches__item lph-fiches__item--' . (int) $largeur . '" data-lph-anime><article class="lph-fiche" aria-labelledby="' . esc_attr( $d['titre_id'] ) . '">';
		$out .= '<div class="lph-fiche__photo">' . lephare_evts_image( $d['id'], $largeur > 4 ? 'large' : 'medium_large', '(max-width: 767px) 100vw, (max-width: 1024px) 50vw, ' . ( $largeur > 4 ? '600px' : '400px' ) ) . lephare_evts_grande_date( $d, 'lph-date--tuile' ) . '</div>';
		$out .= '<div class="lph-fiche__corps">' . lephare_evts_categories( $d['id'] );
		$out .= '<' . $niveau . ' class="lph-fiche__titre" id="' . esc_attr( $d['titre_id'] ) . '"><a class="lph-lien-etendu" href="' . esc_url( $d['url'] ) . '">' . esc_html( $d['titre'] ) . '</a></' . $niveau . '>';
		$out .= '<ul class="lph-meta" role="list">';
		$out .= $quand ? '<li>' . lephare_evts_icone( 'horloge' ) . '<span>' . esc_html( $quand ) . '</span></li>' : '';
		$out .= $d['lieu'] ? '<li>' . lephare_evts_icone( 'repere' ) . '<span>' . esc_html( $d['lieu'] ) . '</span></li>' : '';
		$out .= '</ul>';
		$out .= $d['extrait'] ? '<p class="lph-fiche__extrait">' . esc_html( $d['extrait'] ) . '</p>' : '';
		$out .= '<span class="lph-fiche__bouton" aria-hidden="true">' . ( tribe_is_past_event( $event ) ? 'Revoir cet événement' : 'Voir les détails' ) . ' <span class="lph-fleche">' . lephare_evts_icone( 'fleche' ) . '</span></span></div></article></li>';
	}
	return $out . '</ul>';
}

/**
 * Aucun événement à venir : invitation avec deux actions utiles.
 *
 * @return string
 */
function lephare_evts_attente() {
	$predications = get_page_by_path( 'predications-ressources' );
	$out  = '<div class="lph-attente" data-lph-anime><span class="lph-attente__icone" aria-hidden="true">' . lephare_evts_icone( 'calendrier' ) . '</span>';
	$out .= '<div class="lph-attente__texte"><p class="lph-attente__titre">De nouveaux rendez-vous arrivent bientôt</p>';
	$out .= '<p>Les prochaines dates seront annoncées ici. En attendant, écrivez-nous : nous serons heureux de vous répondre.</p></div>';
	$out .= '<div class="lph-attente__actions"><a class="lph-btn" href="' . esc_url( home_url( '/contact/' ) ) . '">Nous écrire</a>';
	if ( $predications && 'publish' === $predications->post_status ) {
		$out .= '<a class="lph-btn-secondaire" href="' . esc_url( get_permalink( $predications ) ) . '">Voir les prédications</a>';
	}
	return $out . '</div></div>';
}

/* -------------------------------------------------------------------------
 * « Choisir une date » : calendrier des événements passés et à venir
 *
 * Le bouton est un lien vers les événements passés : il reste utile sans JavaScript. Le script
 * (assets/lephare-evenements.js) ouvre à la place un calendrier construit avec les données ci-dessous.
 * ---------------------------------------------------------------------- */

/**
 * Bouton + données du calendrier.
 *
 * @return string
 */
function lephare_evts_dates() {
	$events = tribe_events()->where( 'status', 'publish' )->order_by( 'event_date', 'DESC' )->per_page( 300 )->all();
	if ( ! $events ) {
		return '';
	}
	$donnees = array();
	foreach ( $events as $event ) {
		$d     = lephare_evts_donnees( $event );
		$debut = substr( (string) get_post_meta( $d['id'], '_EventStartDate', true ), 0, 10 );
		if ( ! $debut ) {
			continue;
		}
		$donnees[] = array(
			'debut' => $debut,
			'fin'   => max( $debut, substr( (string) get_post_meta( $d['id'], '_EventEndDate', true ), 0, 10 ) ),
			'titre' => html_entity_decode( wp_strip_all_tags( $d['titre'] ), ENT_QUOTES, 'UTF-8' ),
			'infos' => implode( ' · ', array_filter( array( $d['heure'], $d['lieu'] ) ) ),
			'url'   => $d['url'],
		);
	}
	wp_enqueue_style( 'lephare-evenements' );
	wp_enqueue_script( 'lephare-evenements' );
	return '<div class="lph-dates" data-lph-dates data-lph-jour="' . esc_attr( current_time( 'Y-m-d' ) ) . '"><a class="lph-dates__bouton scroll-ignore" href="#evenements-passes">' . lephare_evts_icone( 'calendrier' ) . 'Choisir une date</a>'
		. '<script type="application/json">' . wp_json_encode( $donnees, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . '</script></div>';
}

/**
 * Résumé pour l'en-tête de section : nombre d'événements à venir.
 * Le nombre n'est pas affiché quand il vaut 0 : le message « Aucun événement » juste en dessous suffit.
 *
 * @return string
 */
function lephare_evts_resume() {
	$total = (int) tribe_events()->where( 'status', 'publish' )->where( 'ends_after', 'now' )->count();
	if ( ! $total ) {
		return '';
	}
	return '<div class="lph-resume"><p class="lph-resume__total">' . lephare_evts_icone( 'calendrier' ) . '<span><strong>' . $total . '</strong> ' . ( $total > 1 ? 'événements à venir' : 'événement à venir' ) . '</span></p></div>';
}

/**
 * Résumé pour l'en-tête « Événements passés » : nombre d'événements passés publiés.
 *
 * @return string
 */
function lephare_evts_resume_passes() {
	$total = (int) tribe_events()->where( 'status', 'publish' )->where( 'ends_before', 'now' )->count();
	return '<div class="lph-resume"><p class="lph-resume__total">' . lephare_evts_icone( 'horloge' ) . '<span><strong>' . $total . '</strong> ' . ( $total > 1 ? 'événements passés' : 'événement passé' ) . '</span></p></div>';
}

/**
 * Carte « Prochain rendez-vous » pour la bannière (fond sombre) : prochain événement réel
 * + nombre d'événements à venir. Un seul lien, étendu à toute la carte.
 *
 * @return string
 */
function lephare_evts_apercu() {
	$total  = (int) tribe_events()->where( 'status', 'publish' )->where( 'ends_after', 'now' )->count();
	$events = lephare_evts_requete( false, 1, 0 );

	$out = '<div class="lph-apercu" data-lph-reveal>';
	$out .= '<p class="lph-apercu__etiquette"><span class="lph-apercu__point" aria-hidden="true"></span>Prochain rendez-vous</p>';

	if ( $events ) {
		$d       = lephare_evts_donnees( $events[0] );
		$rebours = lephare_evts_rebours( $d['debut'] );
		$out    .= '<div class="lph-apercu__corps">';
		if ( $rebours ) {
			$out .= '<span class="lph-apercu__rebours">' . esc_html( $rebours ) . '</span>';
		}
		$out .= '<p class="lph-apercu__titre"><a class="lph-lien-etendu" href="' . esc_url( $d['url'] ) . '">' . esc_html( $d['titre'] ) . '</a></p>';
		$out .= lephare_evts_meta( $d, array( 'date', 'heure', 'lieu' ) );
		$out .= '</div>';
		$out .= '<div class="lph-apercu__pied">';
		$out .= '<span class="lph-apercu__total"><strong>' . $total . '</strong> ' . ( $total > 1 ? 'événements à venir' : 'événement à venir' ) . '</span>';
		$out .= '<span class="lph-apercu__suite" aria-hidden="true">Voir <span class="lph-fleche">' . lephare_evts_icone( 'fleche' ) . '</span></span>';
		$out .= '</div>';
	} else {
		$out .= '<p class="lph-apercu__vide">Aucun événement n’est programmé pour le moment.</p>';
	}

	return $out . '</div>';
}

/**
 * Carte de la grille. Toute la carte est cliquable via un seul lien (celui du titre).
 *
 * @param WP_Post $event  Événement.
 * @param int     $rang   Position dans la liste (décalage de l'animation).
 * @param string  $niveau Balise du titre (h3 par défaut, h4 sous un titre h3 comme « À suivre »).
 * @param bool    $passe  Événement passé (carte plus discrète, « Il y a N jours », bouton à contour).
 * @return string
 */
function lephare_evts_carte( $event, $rang = 0, $niveau = 'h3', $passe = false ) {
	$d      = lephare_evts_donnees( $event );
	$niveau = in_array( $niveau, array( 'h2', 'h3', 'h4' ), true ) ? $niveau : 'h3';

	$out  = '<li class="lph-carte' . ( $passe ? ' lph-carte--passe' : '' ) . '" data-lph-reveal data-lph-rang="' . (int) $rang . '"><article class="lph-carte__inner" aria-labelledby="' . esc_attr( $d['titre_id'] ) . '">';
	$out .= '<div class="lph-carte__media">' . lephare_evts_image( $d['id'], 'medium_large', '(max-width: 767px) 100vw, 380px' ) . lephare_evts_badge( $d['debut'] );
	if ( $passe ) {
		$out .= '<span class="lph-carte__statut">Terminé</span>';
	}
	$out .= '</div>';
	$out .= '<div class="lph-carte__contenu">';
	$out .= '<' . $niveau . ' class="lph-carte__titre" id="' . esc_attr( $d['titre_id'] ) . '"><a class="lph-lien-etendu" href="' . esc_url( $d['url'] ) . '">' . esc_html( $d['titre'] ) . '</a></' . $niveau . '>';
	$out .= lephare_evts_meta( $d, $passe ? array( 'date', 'lieu' ) : array( 'date-sr', 'heure', 'lieu' ) );
	if ( $d['extrait'] ) {
		$out .= '<p class="lph-carte__extrait">' . esc_html( $d['extrait'] ) . '</p>';
	}
	$out .= '</div>';
	// Pied de carte : compte à rebours (ou « Il y a N jours ») + bouton visuel (toute la carte est déjà le lien).
	$out .= '<div class="lph-carte__pied">';
	$out .= '<span class="lph-carte__rebours">' . esc_html( $passe ? lephare_evts_depuis( $d['debut'] ) : lephare_evts_rebours( $d['debut'] ) ) . '</span>';
	$out .= '<span class="lph-carte__suite' . ( $passe ? ' lph-carte__suite--contour' : '' ) . '" aria-hidden="true">' . ( $passe ? 'Revoir' : 'Voir les détails' ) . ' <span class="lph-fleche">' . lephare_evts_icone( 'fleche' ) . '</span></span>';
	$out .= '</div></article></li>';

	return $out;
}

/**
 * Élément de la liste « À suivre » : bloc date, titre, heure et lieu. Un seul lien, étendu.
 * Le titre est un h4 : la liste est placée sous un titre h3 « À suivre ».
 *
 * @param WP_Post $event Événement.
 * @param int     $rang  Position dans la liste.
 * @return string
 */
function lephare_evts_mini( $event, $rang = 0 ) {
	$d    = lephare_evts_donnees( $event );
	$mois = array( 1 => 'JANV', 'FÉVR', 'MARS', 'AVR', 'MAI', 'JUIN', 'JUIL', 'AOÛT', 'SEPT', 'OCT', 'NOV', 'DÉC' );

	$out  = '<li class="lph-mini__item" data-lph-reveal data-lph-rang="' . (int) $rang . '"><article class="lph-mini__inner" aria-labelledby="' . esc_attr( $d['titre_id'] ) . '">';
	if ( $d['debut'] ) {
		$out .= '<span class="lph-mini__date" aria-hidden="true"><span class="lph-mini__jour">' . esc_html( $d['debut']->format( 'j' ) ) . '</span><span class="lph-mini__mois">' . esc_html( $mois[ (int) $d['debut']->format( 'n' ) ] ) . '</span></span>';
	}
	$out .= '<div class="lph-mini__contenu">';
	$out .= '<h4 class="lph-mini__titre" id="' . esc_attr( $d['titre_id'] ) . '"><a class="lph-lien-etendu" href="' . esc_url( $d['url'] ) . '">' . esc_html( $d['titre'] ) . '</a></h4>';
	$out .= lephare_evts_meta( $d, array( 'date-sr', 'heure', 'lieu' ) );
	$out .= '</div>';
	$out .= '<span class="lph-mini__fleche lph-fleche" aria-hidden="true">' . lephare_evts_icone( 'fleche' ) . '</span>';
	$out .= '</article></li>';

	return $out;
}

/**
 * Ligne compacte (événements passés). Un seul lien, étendu à toute la ligne.
 *
 * @param WP_Post $event  Événement.
 * @param bool    $passes Événement passé ?
 * @param int     $rang   Position dans la liste (décalage de l'animation).
 * @return string
 */
function lephare_evts_ligne( $event, $passes, $rang = 0 ) {
	$d = lephare_evts_donnees( $event );

	$out  = '<li class="lph-ligne' . ( $passes ? ' lph-ligne--passe' : '' ) . '" data-lph-reveal data-lph-rang="' . (int) $rang . '"><article class="lph-ligne__inner" aria-labelledby="' . esc_attr( $d['titre_id'] ) . '">';
	$out .= '<div class="lph-ligne__media">' . lephare_evts_image( $d['id'], 'thumbnail', '120px' ) . '</div>';
	$out .= '<div class="lph-ligne__contenu">';
	if ( $d['jour_complet'] ) {
		$out .= '<p class="lph-ligne__date"><time datetime="' . esc_attr( $d['datetime'] ) . '">' . esc_html( $d['jour_complet'] ) . '</time></p>';
	}
	$out .= '<h3 class="lph-ligne__titre" id="' . esc_attr( $d['titre_id'] ) . '"><a class="lph-lien-etendu" href="' . esc_url( $d['url'] ) . '">' . esc_html( $d['titre'] ) . '</a></h3>';
	$out .= lephare_evts_meta( $d, array( 'lieu' ) );
	$out .= '</div>';
	$out .= '<span class="lph-ligne__suite" aria-hidden="true">Voir <span class="lph-fleche">' . lephare_evts_icone( 'fleche' ) . '</span></span>';
	$out .= '</article></li>';

	return $out;
}

/**
 * État vide.
 *
 * @param string $message Message.
 * @param bool   $petit   Version compacte (colonne latérale).
 * @return string
 */
function lephare_evts_vide( $message, $petit = false ) {
	return '<div class="lph-vide' . ( $petit ? ' lph-vide--petit' : '' ) . '" data-lph-reveal>'
		. '<p class="lph-vide__texte">' . esc_html( $message ) . '</p>'
		. '<p class="lph-vide__lien">Une question ? <a href="' . esc_url( home_url( '/contact/' ) ) . '">Contactez-nous</a></p>'
		. '</div>';
}

/**
 * Icônes SVG décoratives (masquées aux lecteurs d'écran).
 *
 * @param string $nom horloge | repere | calendrier.
 * @return string
 */
function lephare_evts_icone( $nom ) {
	$chemins = array(
		'horloge'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'repere'     => '<path d="M12 21s-7-6.1-7-11.5A7 7 0 0 1 19 9.5C19 14.9 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
		'calendrier' => '<rect x="3.5" y="5" width="17" height="15.5" rx="2.5"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
		'fleche'      => '<path d="M5 12h14M13 6l6 6-6 6"/>',
		'retour'      => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
		'lien'        => '<path d="M10 13.5a4 4 0 0 0 6 .4l3-3a4 4 0 0 0-5.7-5.7l-1.6 1.6"/><path d="M14 10.5a4 4 0 0 0-6-.4l-3 3a4 4 0 0 0 5.7 5.7l1.6-1.6"/>',
		'coche'       => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'partager'    => '<circle cx="18" cy="5" r="2.5"/><circle cx="6" cy="12" r="2.5"/><circle cx="18" cy="19" r="2.5"/><path d="M8.2 10.8l7.6-4.5M8.2 13.2l7.6 4.5"/>',
		'personnes'   => '<circle cx="9" cy="8.5" r="3.5"/><path d="M2.5 20c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6M16 5.3a3.5 3.5 0 0 1 0 6.4M18 14.4c2.1.8 3.5 2.8 3.5 5.6"/>',
		'billet'      => '<path d="M3.5 7.5h17v3a1.8 1.8 0 0 0 0 3.5v2.5h-17V14a1.8 1.8 0 0 0 0-3.5zM14 7.5v9"/>',
	);
	if ( ! isset( $chemins[ $nom ] ) ) {
		return '';
	}
	return '<svg class="lph-icone" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $chemins[ $nom ] . '</svg>';
}

/**
 * Convertit une date TEC ("Y-m-d H:i:s", heure locale de l'événement).
 *
 * @param string $value Date.
 * @return DateTimeImmutable|null
 */
function lephare_evts_date( $value ) {
	if ( ! $value ) {
		return null;
	}
	$d = DateTimeImmutable::createFromFormat( 'Y-m-d H:i:s', $value );
	return $d ?: null;
}

/**
 * « dimanche 22 novembre 2026 », en français quelle que soit la langue du site.
 *
 * @param DateTimeImmutable $d Date.
 * @return string
 */
function lephare_evts_jour( DateTimeImmutable $d ) {
	if ( class_exists( 'IntlDateFormatter' ) ) {
		$f = new IntlDateFormatter( 'fr_FR', IntlDateFormatter::NONE, IntlDateFormatter::NONE, $d->getTimezone(), IntlDateFormatter::GREGORIAN, 'EEEE d MMMM y' );
		$s = $f->format( $d );
		if ( $s ) {
			return $s;
		}
	}
	$jours = array( 'dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi' );
	$mois  = array( 1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
	return $jours[ (int) $d->format( 'w' ) ] . ' ' . $d->format( 'j' ) . ' ' . $mois[ (int) $d->format( 'n' ) ] . ' ' . $d->format( 'Y' );
}

/**
 * Compte à rebours : « Aujourd'hui », « Demain », « Dans 17 jours ».
 *
 * @param DateTimeImmutable|null $debut Début.
 * @return string
 */
function lephare_evts_rebours( $debut ) {
	if ( ! $debut ) {
		return '';
	}
	$aujourdhui = DateTimeImmutable::createFromFormat( 'Y-m-d', current_time( 'Y-m-d' ) );
	if ( ! $aujourdhui ) {
		return '';
	}
	$jours = (int) $aujourdhui->setTime( 0, 0 )->diff( $debut->setTime( 0, 0 ) )->format( '%r%a' );
	if ( $jours < 0 ) {
		return 'En cours';
	}
	if ( 0 === $jours ) {
		return 'Aujourd’hui';
	}
	if ( 1 === $jours ) {
		return 'Demain';
	}
	return 'Dans ' . $jours . ' jours';
}

/**
 * Temps écoulé depuis un événement passé : « Hier », « Il y a 18 jours », « Il y a 3 mois ».
 *
 * @param DateTimeImmutable|null $debut Début.
 * @return string
 */
function lephare_evts_depuis( $debut ) {
	if ( ! $debut ) {
		return 'Terminé';
	}
	$aujourdhui = DateTimeImmutable::createFromFormat( 'Y-m-d', current_time( 'Y-m-d' ) );
	if ( ! $aujourdhui ) {
		return 'Terminé';
	}
	$jours = (int) $debut->setTime( 0, 0 )->diff( $aujourdhui->setTime( 0, 0 ) )->format( '%r%a' );
	if ( $jours <= 0 ) {
		return 'Aujourd’hui';
	}
	if ( 1 === $jours ) {
		return 'Hier';
	}
	if ( $jours < 60 ) {
		return 'Il y a ' . $jours . ' jours';
	}
	$mois = (int) floor( $jours / 30 );
	return $mois < 12 ? 'Il y a ' . $mois . ' mois' : 'Il y a plus d’un an';
}

/**
 * « 10 h 00 ».
 *
 * @param DateTimeImmutable $d Date.
 * @return string
 */
function lephare_evts_heure( DateTimeImmutable $d ) {
	return $d->format( 'G' ) . ' h ' . $d->format( 'i' );
}

/**
 * Majuscule initiale (UTF-8).
 *
 * @param string $s Texte.
 * @return string
 */
function lephare_evts_majuscule( $s ) {
	return mb_strtoupper( mb_substr( $s, 0, 1 ) ) . mb_substr( $s, 1 );
}
