<?php
/**
 * Page de détail d'un événement (The Events Calendar), en français et au style de la page Événements.
 *
 * Chargé par lephare_evts_modele(). Toutes les informations viennent de la fiche de l'événement :
 * une ligne sans information n'est pas affichée.
 *
 * @package lephare-evenements
 */

defined( 'ABSPATH' ) || exit;

get_header();

if ( function_exists( 'Kadence\kadence' ) ) {
	\Kadence\kadence()->print_styles( 'kadence-content' );
}

$evenement = get_queried_object();
global $post;
$post = $evenement; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
setup_postdata( $post );

$id       = $evenement->ID;
$d        = lephare_evts_donnees( $evenement );
$statut   = lephare_evts_statut( $id, $d['debut'] );
$protege  = post_password_required( $evenement );
$adresse  = wp_strip_all_tags( (string) tribe_get_address( $id ) );
$prix     = wp_strip_all_tags( (string) tribe_get_formatted_cost( $id ) );
$site     = (string) tribe_get_event_website_url( $id );
$ical     = in_array( $statut['type'], array( 'a-venir', 'reporte' ), true ) ? (string) tribe_get_single_ical_link( $id ) : '';
$orgas    = array_filter( array_map( 'get_the_title', (array) tribe_get_organizer_ids( $id ) ) );
$familles = get_the_terms( $id, 'tribe_events_cat' );
$surtitre = is_array( $familles ) ? implode( ' · ', wp_list_pluck( $familles, 'name' ) ) : 'Événement';
$autres   = lephare_evts_autres( $id );
$photo    = has_post_thumbnail( $id ) && ! $protege;
?>
<div id="primary" class="content-area lph-detail">
	<article id="post-<?php echo (int) $id; ?>" <?php post_class( 'lph-detail__article' ); ?>>

		<header class="lph-detail__tete<?php echo $photo ? ' lph-detail__tete--photo' : ''; ?>">
			<?php
			if ( $photo ) {
				// Ordinateur : fond de l'en-tête. Tablette et téléphone : la photo de l'événement, tout en haut.
				echo get_the_post_thumbnail(
					$id,
					'large',
					array(
						'class'         => 'lph-detail__fond',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'sizes'         => '100vw',
					)
				);
			}
			?>
			<div class="lph-detail__cadre lph-detail__haut">
				<p class="lph-detail__retour"><a href="<?php echo esc_url( lephare_evts_page() ); ?>"><?php echo lephare_evts_icone( 'retour' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>Tous les événements</a></p>
			</div>
			<div class="lph-detail__cadre lph-detail__intro">
				<div class="lph-detail__tuile lph-date--tuile" aria-hidden="true"><?php echo lephare_evts_grande_date( $d ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></div>
				<p class="lph-detail__surtitre"><?php echo esc_html( $surtitre ); ?></p>
				<h1 class="lph-detail__titre"><?php echo esc_html( wp_strip_all_tags( $d['titre'] ) ); ?></h1>
				<p class="lph-detail__statut lph-detail__statut--<?php echo esc_attr( $statut['type'] ); ?>"><?php echo esc_html( $statut['texte'] ); ?></p>
				<?php if ( $statut['raison'] ) : ?>
					<p class="lph-detail__raison"><?php echo esc_html( $statut['raison'] ); ?></p>
				<?php endif; ?>
			</div>
		</header>

		<div class="lph-detail__cadre lph-detail__corps">
			<aside class="lph-detail__infos" aria-labelledby="lph-detail-infos">
				<h2 id="lph-detail-infos" class="lph-detail__infos-titre">Informations pratiques</h2>
				<dl class="lph-detail__liste">
					<?php
					lephare_evts_info( 'calendrier', 'Date', $d['jour_complet'] );
					lephare_evts_info( 'horloge', 'Heure', $d['heure'] );
					// « Lieu à confirmer » n'a plus de sens une fois l'événement terminé.
					$sans_lieu = 'termine' === $statut['type'] ? '' : 'Lieu à confirmer';
					lephare_evts_info( 'repere', 'Lieu', $d['lieu'] ? $d['lieu'] : $sans_lieu, $adresse );
					lephare_evts_info( 'personnes', count( $orgas ) > 1 ? 'Organisateurs' : 'Organisateur', implode( ', ', $orgas ) );
					lephare_evts_info( 'billet', 'Participation', $prix );
					?>
				</dl>
				<div class="lph-detail__actions">
					<a class="lph-btn" href="<?php echo esc_url( home_url( '/contact/' ) ); ?>">Nous contacter</a>
					<?php if ( $ical ) : ?>
						<a class="lph-btn-secondaire" href="<?php echo esc_url( $ical ); ?>"><?php echo lephare_evts_icone( 'calendrier' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>Ajouter à l’agenda<span class="screen-reader-text"> (fichier iCal)</span></a>
					<?php endif; ?>
					<?php if ( $site ) : ?>
						<a class="lph-btn-secondaire" href="<?php echo esc_url( $site ); ?>">Site de l’événement</a>
					<?php endif; ?>
				</div>
				<?php echo $protege ? '' : lephare_evts_partage( $d ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</aside>

			<div class="lph-detail__principal">
				<?php if ( $photo ) : ?>
					<div class="lph-detail__image" id="lph-photo">
						<?php
						echo get_the_post_thumbnail(
							$id,
							'large',
							array(
								'alt'     => '', // Même photo que dans l'en-tête, où elle est décrite.
								'loading' => 'eager',
								'sizes'   => '(max-width: 1024px) 100vw, 780px',
							)
						);
						?>
					</div>
				<?php endif; ?>
				<div class="lph-detail__texte entry-content single-content">
					<?php echo $protege ? get_the_password_form( $evenement ) : lephare_evts_contenu(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		</div>

		<?php if ( $autres ) : ?>
			<section class="lph-detail__autres" aria-labelledby="lph-detail-autres">
				<div class="lph-detail__cadre single-content">
					<h2 id="lph-detail-autres" class="lph-detail__autres-titre">Autres événements</h2>
					<?php echo $autres; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( tribe_get_option( 'showComments', false ) ) : ?>
			<div class="lph-detail__cadre"><?php comments_template(); ?></div>
		<?php endif; ?>
	</article>
</div>
<?php
wp_reset_postdata();
get_footer();
