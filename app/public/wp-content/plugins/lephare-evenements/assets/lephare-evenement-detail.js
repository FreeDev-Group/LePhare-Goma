/**
 * LePhare – Page de détail d'un événement : « Autres » (menu de partage du téléphone) et « Copier le lien ».
 *
 * Les deux boutons sont masqués dans le HTML et n'apparaissent que s'ils peuvent fonctionner.
 */
( function () {
	'use strict';

	var bouton = document.querySelector( '[data-lph-partager]' );
	if ( ! bouton || ! navigator.share ) {
		return;
	}
	bouton.hidden = false;
	bouton.addEventListener( 'click', function () {
		// Menu fermé sans choisir : rien à signaler.
		navigator.share( { title: document.title, text: bouton.getAttribute( 'data-lph-partager' ), url: window.location.href.split( '#' )[ 0 ] } ).catch( function () {} );
	} );
}() );

( function () {
	'use strict';

	var bouton = document.querySelector( '[data-lph-copier]' );
	if ( ! bouton ) {
		return;
	}
	var message = document.querySelector( '[data-lph-copie-message]' );

	// Secours pour les sites sans HTTPS (site local) et les anciens navigateurs.
	function copierAncien( texte ) {
		var champ = document.createElement( 'textarea' );
		champ.value = texte;
		champ.setAttribute( 'readonly', '' );
		champ.style.cssText = 'position:fixed;top:0;left:-9999px';
		document.body.appendChild( champ );
		champ.select();
		var ok = false;
		try {
			ok = document.execCommand( 'copy' );
		} catch ( e ) {}
		champ.remove();
		bouton.focus();
		return ok ? Promise.resolve() : Promise.reject();
	}

	function dire( texte ) {
		message.textContent = texte;
		window.setTimeout( function () {
			message.textContent = '';
		}, 4000 );
	}

	bouton.hidden = false;
	bouton.addEventListener( 'click', function () {
		var lien = bouton.getAttribute( 'data-lph-copier' );
		var copie = navigator.clipboard && window.isSecureContext
			? navigator.clipboard.writeText( lien ).catch( function () {
				return copierAncien( lien );
			} )
			: copierAncien( lien );
		copie.then(
			function () {
				dire( 'Lien copié.' );
				bouton.classList.add( 'lph-copie' );
				window.setTimeout( function () {
					bouton.classList.remove( 'lph-copie' );
				}, 2500 );
			},
			function () {
				dire( 'Copie impossible : copiez l’adresse de la page.' );
			}
		);
	} );
}() );
