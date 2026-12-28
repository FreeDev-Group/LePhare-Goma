/**
 * LePhare – Liste des événements : animations d'apparition au défilement.
 *
 * - Ajoute la classe « lph-visible » aux éléments [data-lph-reveal] quand ils entrent à l'écran.
 * - Sans JavaScript, ou si l'utilisateur a demandé moins de mouvements, tout reste visible
 *   (les styles d'animation ne s'appliquent que sous html.lph-anim).
 */
( function () {
	'use strict';

	var reduit = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	if ( reduit || ! ( 'IntersectionObserver' in window ) ) {
		return;
	}

	var racine = document.documentElement;
	racine.classList.add( 'lph-anim' );

	function preparer() {
		// Éléments générés par le shortcode (les widgets Elementor utilisent leurs propres animations d'entrée).
		var cibles = document.querySelectorAll( '[data-lph-reveal]' );

		var observateur = new IntersectionObserver(
			function ( entrees ) {
				entrees.forEach( function ( entree ) {
					if ( entree.isIntersecting ) {
						entree.target.classList.add( 'lph-visible' );
						observateur.unobserve( entree.target );
					}
				} );
			},
			{ rootMargin: '0px 0px -40px 0px', threshold: 0.05 }
		);

		Array.prototype.forEach.call( cibles, function ( el, i ) {
			el.classList.add( 'lph-reveal' );
			// Décalage en cascade pour les cartes d'une même liste.
			var rang = el.getAttribute( 'data-lph-rang' );
			if ( rang !== null ) {
				el.style.setProperty( '--lph-delai', ( Math.min( parseInt( rang, 10 ), 6 ) * 90 ) + 'ms' );
			}
			observateur.observe( el );
		} );

		// Impression : tout afficher.
		window.addEventListener( 'beforeprint', function () {
			Array.prototype.forEach.call( cibles, function ( el ) {
				el.classList.add( 'lph-visible' );
			} );
		} );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', preparer );
	} else {
		preparer();
	}
}() );

/**
 * « Choisir une date » : calendrier des événements dans une fenêtre <dialog>.
 *
 * Sans JavaScript, le bouton reste un lien vers les événements passés. La fenêtre native gère le focus,
 * la touche Échap et l'arrière-plan. Les textes sont posés avec textContent : jamais de HTML venu des données.
 */
( function () {
	'use strict';

	var zone = document.querySelector( '[data-lph-dates]' );
	if ( ! zone || typeof window.HTMLDialogElement !== 'function' ) {
		return;
	}
	var bouton = zone.querySelector( '.lph-dates__bouton' );
	var aujourdhui = zone.getAttribute( 'data-lph-jour' );
	var MOIS = [ 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' ];
	var JOURS = [ 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche' ];
	var parJour = {};
	var evenements;

	try {
		evenements = JSON.parse( zone.querySelector( 'script' ).textContent );
	} catch ( e ) {
		return;
	}

	function deux( n ) {
		return ( n < 10 ? '0' : '' ) + n;
	}

	function cle( date ) {
		return date.getFullYear() + '-' + deux( date.getMonth() + 1 ) + '-' + deux( date.getDate() );
	}

	function lire( texte ) {
		var p = texte.split( '-' );
		return new Date( +p[ 0 ], p[ 1 ] - 1, +p[ 2 ], 12 );
	}

	// Un événement sur plusieurs jours est marqué chaque jour (62 jours au plus).
	evenements.forEach( function ( ev ) {
		var jour = lire( ev.debut );
		for ( var i = 0; i < 62 && cle( jour ) <= ev.fin; i++ ) {
			( parJour[ cle( jour ) ] = parJour[ cle( jour ) ] || [] ).push( ev );
			jour.setDate( jour.getDate() + 1 );
		}
	} );
	var jours = Object.keys( parJour ).sort();
	if ( ! jours.length ) {
		return;
	}

	function el( balise, attributs, contenu ) {
		var e = document.createElement( balise );
		Object.keys( attributs || {} ).forEach( function ( nom ) {
			e.setAttribute( nom, attributs[ nom ] );
		} );
		if ( contenu !== undefined ) {
			e.textContent = contenu;
		}
		return e;
	}

	// Icônes en SVG, les mêmes que dans la page (lephare_evts_icone).
	function icone( trace ) {
		var ns = 'http://www.w3.org/2000/svg';
		var svg = document.createElementNS( ns, 'svg' );
		var chemin = document.createElementNS( ns, 'path' );
		var a = { 'class': 'lph-icone', viewBox: '0 0 24 24', width: 20, height: 20, fill: 'none', stroke: 'currentColor', 'stroke-width': 1.8, 'stroke-linecap': 'round', 'stroke-linejoin': 'round', 'aria-hidden': 'true', focusable: 'false' };
		Object.keys( a ).forEach( function ( nom ) {
			svg.setAttribute( nom, a[ nom ] );
		} );
		chemin.setAttribute( 'd', trace );
		svg.appendChild( chemin );
		return svg;
	}
	var DROITE = 'M5 12h14M13 6l6 6-6 6';
	var GAUCHE = 'M19 12H5M11 6l-6 6 6 6';

	function nomJour( texte ) {
		var d = lire( texte );
		return JOURS[ ( d.getDay() + 6 ) % 7 ] + ' ' + d.getDate() + ' ' + MOIS[ d.getMonth() ] + ' ' + d.getFullYear();
	}

	// Jour proposé à l'ouverture : le prochain événement, sinon le plus récent.
	var choisi = jours.filter( function ( j ) {
		return j >= aujourdhui;
	} )[ 0 ] || jours[ jours.length - 1 ];
	var mois = choisi.slice( 0, 7 );

	var fenetre = el( 'dialog', { 'class': 'lph-calendrier', 'aria-labelledby': 'lph-calendrier-titre' } );
	var tete = el( 'div', { 'class': 'lph-calendrier__tete' } );
	var fermer = el( 'button', { type: 'button', 'aria-label': 'Fermer le calendrier' } );
	fermer.appendChild( icone( 'M6 6l12 12M18 6L6 18' ) );
	tete.appendChild( el( 'h2', { id: 'lph-calendrier-titre' }, 'Choisir une date' ) );
	tete.appendChild( fermer );

	var gauche = el( 'div' );
	var nav = el( 'div', { 'class': 'lph-calendrier__nav' } );
	var avant = el( 'button', { type: 'button', 'aria-label': 'Mois précédent' } );
	var apres = el( 'button', { type: 'button', 'aria-label': 'Mois suivant' } );
	avant.appendChild( icone( GAUCHE ) );
	apres.appendChild( icone( DROITE ) );
	var titreMois = el( 'p', { 'aria-live': 'polite' } );
	nav.appendChild( avant );
	nav.appendChild( titreMois );
	nav.appendChild( apres );
	var table = el( 'table' );
	var entete = el( 'tr' );
	JOURS.forEach( function ( nom ) {
		entete.appendChild( el( 'th', { scope: 'col', 'aria-label': nom }, nom.charAt( 0 ).toUpperCase() ) );
	} );
	table.appendChild( el( 'thead' ) ).appendChild( entete );
	var corpsTable = table.appendChild( el( 'tbody' ) );
	gauche.appendChild( nav );
	gauche.appendChild( table );

	var droite = el( 'div', { 'class': 'lph-calendrier__jour', 'aria-live': 'polite' } );
	var corps = el( 'div', { 'class': 'lph-calendrier__corps' } );
	corps.appendChild( gauche );
	corps.appendChild( droite );
	fenetre.appendChild( tete );
	fenetre.appendChild( corps );

	function afficherJour() {
		var liste = el( 'ul', { role: 'list' } );
		var nom = nomJour( choisi );
		droite.textContent = '';
		droite.appendChild( el( 'h3', {}, nom.charAt( 0 ).toUpperCase() + nom.slice( 1 ) ) );
		parJour[ choisi ].forEach( function ( ev ) {
			var lien = el( 'a', { href: ev.url } );
			lien.appendChild( el( 'strong', {}, ev.titre ) );
			if ( ev.infos ) {
				lien.appendChild( el( 'span', {}, ev.infos ) );
			}
			lien.appendChild( el( 'span', { 'class': 'lph-calendrier__voir' }, ev.fin < aujourdhui ? 'Revoir cet événement' : 'Voir les détails' ) ).appendChild( icone( DROITE ) );
			liste.appendChild( el( 'li' ) ).appendChild( lien );
		} );
		droite.appendChild( liste );
	}

	function afficherMois() {
		var annee = +mois.slice( 0, 4 );
		var m = mois.slice( 5 ) - 1;
		var vides = ( new Date( annee, m, 1, 12 ).getDay() + 6 ) % 7;
		var total = new Date( annee, m + 1, 0, 12 ).getDate();
		var ligne;
		titreMois.textContent = MOIS[ m ] + ' ' + annee;
		avant.disabled = mois <= jours[ 0 ].slice( 0, 7 );
		apres.disabled = mois >= jours[ jours.length - 1 ].slice( 0, 7 );
		corpsTable.textContent = '';
		// Toujours 6 semaines : la fenêtre ne change pas de hauteur d'un mois à l'autre.
		for ( var i = 0; i < 42; i++ ) {
			if ( i % 7 === 0 ) {
				ligne = corpsTable.appendChild( el( 'tr' ) );
			}
			var n = i - vides + 1;
			var cellule = ligne.appendChild( el( 'td' ) );
			if ( n < 1 || n > total ) {
				cellule.appendChild( el( 'span', { 'aria-hidden': 'true' } ) );
				continue;
			}
			var jour = mois + '-' + deux( n );
			if ( parJour[ jour ] ) {
				var nb = parJour[ jour ].length;
				cellule.appendChild( el( 'button', {
					type: 'button',
					'data-jour': jour,
					'aria-pressed': String( jour === choisi ),
					'aria-label': nomJour( jour ) + ', ' + nb + ( nb > 1 ? ' événements' : ' événement' )
				}, n ) );
			} else {
				cellule.appendChild( el( 'span', jour === aujourdhui ? { 'class': 'lph-aujourdhui' } : {}, n ) );
			}
		}
	}

	// Passe au mois précédent ou suivant qui a au moins un événement (pas de mois vide à traverser).
	function changer( sens ) {
		var liste = jours.map( function ( j ) {
			return j.slice( 0, 7 );
		} ).filter( function ( v, i, t ) {
			return t.indexOf( v ) === i;
		} );
		var cible = liste[ liste.indexOf( mois ) + sens ];
		if ( ! cible ) {
			return;
		}
		mois = cible;
		choisi = jours.filter( function ( j ) {
			return j.slice( 0, 7 ) === mois;
		} )[ 0 ];
		afficherMois();
		afficherJour();
		if ( corpsTable.animate && ! window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
			corpsTable.animate( [ { opacity: 0, transform: 'translateX(' + 16 * sens + 'px)' }, { opacity: 1, transform: 'none' } ], { duration: 220, easing: 'cubic-bezier(0.22, 1, 0.36, 1)' } );
		}
		// Un bouton désactivé perd le focus : on le donne à l'autre flèche.
		if ( sens < 0 && avant.disabled ) {
			apres.focus();
		} else if ( sens > 0 && apres.disabled ) {
			avant.focus();
		}
	}

	avant.addEventListener( 'click', function () {
		changer( -1 );
	} );
	apres.addEventListener( 'click', function () {
		changer( 1 );
	} );
	corpsTable.addEventListener( 'click', function ( e ) {
		var b = e.target.closest( 'button' );
		if ( ! b ) {
			return;
		}
		choisi = b.getAttribute( 'data-jour' );
		Array.prototype.forEach.call( corpsTable.querySelectorAll( 'button' ), function ( x ) {
			x.setAttribute( 'aria-pressed', String( x === b ) );
		} );
		afficherJour();
	} );
	fermer.addEventListener( 'click', function () {
		fenetre.close();
	} );
	// Clic en dehors de la fenêtre.
	fenetre.addEventListener( 'click', function ( e ) {
		var r = fenetre.getBoundingClientRect();
		if ( e.target === fenetre && ( e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom ) ) {
			fenetre.close();
		}
	} );
	fenetre.addEventListener( 'close', function () {
		bouton.focus();
	} );

	document.body.appendChild( fenetre );
	bouton.setAttribute( 'role', 'button' );
	bouton.setAttribute( 'aria-haspopup', 'dialog' );
	function ouvrir( e ) {
		e.preventDefault();
		afficherMois();
		afficherJour();
		fenetre.showModal();
		( corpsTable.querySelector( '[aria-pressed="true"]' ) || fermer ).focus();
	}
	bouton.addEventListener( 'click', ouvrir );
	bouton.addEventListener( 'keydown', function ( e ) {
		if ( e.key === ' ' ) {
			ouvrir( e );
		}
	} );
}() );

/**
 * Entrée des blocs au défilement et passage vers la page d'un événement.
 *
 * Le contenu n'est jamais masqué d'avance : un bloc est animé seulement au moment où il entre à l'écran.
 * Sans JavaScript, sur un appareil lent ou avec « réduire les animations », tout est visible tout de suite.
 */
( function () {
	'use strict';

	if ( window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches ) {
		return;
	}

	if ( 'IntersectionObserver' in window && Element.prototype.animate ) {
		var premier = true;
		var observateur = new IntersectionObserver( function ( entrees ) {
			var rang = 0;
			entrees.forEach( function ( entree ) {
				if ( ! entree.isIntersecting ) {
					return;
				}
				observateur.unobserve( entree.target );
				// Déjà à l'écran au chargement, ou déjà dépassé par un défilement rapide : pas d'animation.
				if ( premier || entree.boundingClientRect.top < window.innerHeight * 0.5 ) {
					return;
				}
				entree.target.animate(
					[ { opacity: 0, transform: 'translateY(24px)' }, { opacity: 1, transform: 'none' } ],
					{ duration: 500, delay: Math.min( rang++, 4 ) * 70, easing: 'cubic-bezier(0.22, 1, 0.36, 1)', fill: 'backwards' }
				);
			} );
			premier = false;
		} );
		Array.prototype.forEach.call( document.querySelectorAll( '[data-lph-anime]' ), function ( bloc ) {
			observateur.observe( bloc );
		} );
	}

	// La photo de la carte ouverte glisse vers celle de la page de l'événement (navigateurs récents).
	window.addEventListener( 'pageswap', function ( e ) {
		if ( ! e.viewTransition || ! e.activation || ! e.activation.entry || ! e.activation.entry.url ) {
			return;
		}
		var cible = e.activation.entry.url.split( '#' )[ 0 ];
		Array.prototype.some.call( document.querySelectorAll( '.lph-fiche' ), function ( fiche ) {
			var photo = fiche.querySelector( '.lph-fiche__photo img' );
			if ( ! photo || fiche.querySelector( 'a.lph-lien-etendu' ).href !== cible ) {
				return false;
			}
			photo.style.viewTransitionName = 'lph-photo';
			// Page suivante trop lente : le navigateur abandonne la transition, on remet simplement la photo en état.
			function ranger() {
				photo.style.viewTransitionName = '';
			}
			e.viewTransition.finished.then( ranger, ranger );
			return true;
		} );
	} );
}() );
