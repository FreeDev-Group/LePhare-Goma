/* LePhare – Formulaires 1.1.0 — SOURCE LISIBLE (le site charge lephare-formulaires.min.js).
   Amélioration progressive : sans ce script, tout reste utilisable. */
( function () {
	'use strict';
	var calme = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

	// 1. Liens vers #contact-formulaire et #carte : défilement doux, puis focus sur le premier élément utile.
	//    Phase de capture : passe avant le défilement automatique du thème.
	document.addEventListener( 'click', function ( e ) {
		var lien = e.target.closest && e.target.closest( 'a[href$="#contact-formulaire"], a[href$="#carte"]' );
		if ( ! lien ) { return; }
		var id = lien.getAttribute( 'href' ).split( '#' ).pop();
		var cible = document.getElementById( id );
		if ( ! cible ) { return; }
		e.preventDefault();
		e.stopPropagation();
		cible.scrollIntoView( { behavior: calme ? 'auto' : 'smooth', block: 'start' } );
		var focus = cible.querySelector( '.lephare-form input:not([type="hidden"]):not([tabindex="-1"]), .lephare-carte__bouton:not([hidden]), .lephare-carte__lien' );
		if ( focus ) { focus.focus( { preventScroll: true } ); }
		if ( history.replaceState ) { history.replaceState( null, '', '#' + id ); }
	}, true );

	// 1 bis. Envoi sans rechargement (AJAX) seulement quand JavaScript fonctionne : le formulaire est enregistré en envoi
	//        classique (utilisable sans JavaScript) et le script active ici l'envoi AJAX de WPForms (classe wpforms-ajax-form).
	document.querySelectorAll( '.lephare-form form.wpforms-form' ).forEach( function ( f ) { f.classList.add( 'wpforms-ajax-form' ); } );

	// 2. Carte Google chargée seulement après un clic (aucune requête vers Google avant, §23).
	document.querySelectorAll( '[data-lephare-carte]' ).forEach( function ( bloc ) {
		var bouton = bloc.querySelector( '.lephare-carte__bouton' );
		if ( ! bouton ) { return; }
		bouton.hidden = false;
		bouton.addEventListener( 'click', function () {
			var cadre = document.createElement( 'iframe' );
			cadre.src = bloc.getAttribute( 'data-lephare-carte' );
			cadre.title = bloc.getAttribute( 'data-titre' ) || 'Carte Google Maps';
			cadre.setAttribute( 'referrerpolicy', 'strict-origin-when-cross-origin' );
			cadre.setAttribute( 'allowfullscreen', '' );
			bloc.querySelector( '.lephare-carte__contenu' ).hidden = true;
			bloc.appendChild( cadre );
			cadre.focus();
		} );
	} );

	// 3. Objet « Autre » : le champ « Précisez votre objet » (classe lephare-objet-autre) n'apparaît que si « Autre » est choisi.
	//    Il devient alors obligatoire. Sans JavaScript, il reste simplement visible et facultatif.
	document.querySelectorAll( '.lephare-form' ).forEach( function ( form ) {
		var liste = form.querySelector( '.lephare-objet select' );
		var bloc = form.querySelector( '.lephare-objet-autre' );
		var champ = bloc && bloc.querySelector( 'input, textarea' );
		if ( ! liste || ! champ ) { return; }
		var majAutre = function () {
			var autre = /^autre$/i.test( ( liste.value || '' ).trim() );
			bloc.hidden = ! autre;
			bloc.classList.toggle( 'lephare-requis', autre );
			champ.required = autre;
			champ.setAttribute( 'aria-required', autre ? 'true' : 'false' );
			if ( ! autre ) { champ.value = ''; }
		};
		// Pas de déplacement automatique du focus : au clavier, les flèches changent l'objet sans ouvrir le menu.
		// Le champ apparaît juste en dessous : la touche Tab y mène directement.
		liste.addEventListener( 'change', majAutre );
		majAutre();
	} );

	// 4. Envoi réussi : la carte du formulaire passe en mode « succès », le focus va sur la confirmation.
	if ( window.jQuery ) {
		// Juste avant l'envoi AJAX (données déjà prêtes) : bouton désactivé ; WPForms le réactive à la fin.
		window.jQuery( document ).on( 'wpformsAjaxBeforeSubmit', function ( e ) {
			var bouton = e.target && e.target.querySelector ? e.target.querySelector( '.wpforms-submit' ) : null;
			if ( bouton ) { bouton.disabled = true; e.target.setAttribute( 'aria-busy', 'true' ); }
		} );
		window.jQuery( document ).on( 'wpformsAjaxSubmitCompleted', function ( e ) {
			if ( e.target && e.target.removeAttribute ) { e.target.removeAttribute( 'aria-busy' ); }
		} );
		window.jQuery( document ).on( 'wpformsAjaxSubmitSuccess', function ( e ) {
			var carte = e.target && e.target.closest ? e.target.closest( '.lephare-carte-formulaire' ) : null;
			if ( carte ) { carte.classList.add( 'lephare-envoye' ); }
			setTimeout( function () {
				var conf = document.querySelector( '.wpforms-confirmation-container' );
				if ( conf ) { conf.setAttribute( 'role', 'status' ); conf.focus( { preventScroll: calme } ); }
			}, 60 );
		} );
	}
}() );
