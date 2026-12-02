// Produit les fichiers compactés chargés par le site, à partir des sources lisibles de assets/.
// Usage (depuis le dossier du plugin) :  node outils/compacter.mjs
// Aucune dépendance. À relancer après chaque modification d'un fichier .css ou .js de assets/.
import { readFileSync, writeFileSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { dirname, join } from 'node:path';

const assets = join( dirname( fileURLToPath( import.meta.url ) ), '..', 'assets' );

const compacterCss = ( s ) => s
	.replace( /\/\*[\s\S]*?\*\//g, '' ) // commentaires
	.replace( /\s+/g, ' ' ) // espaces multiples (on garde l'espace avant « : » : « .a ::placeholder » ≠ « .a::placeholder »)
	.replace( /\s*([{};])\s*/g, '$1' )
	.replace( /,\s+/g, ',' )
	.replace( /;}/g, '}' )
	.trim();

const compacterJs = ( s ) => s
	.replace( /\/\*[\s\S]*?\*\//g, '' )
	.split( '\n' )
	.map( ( l ) => l.trim() )
	.filter( ( l ) => l && ! l.startsWith( '//' ) )
	.join( '\n' );

for ( const [ source, f ] of [ [ 'lephare-formulaires.css', compacterCss ], [ 'lephare-contact.css', compacterCss ], [ 'lephare-formulaires.js', compacterJs ] ] ) {
	const sortie = source.replace( /\.(css|js)$/, '.min.$1' );
	const contenu = `/* ${ source } compacté */${ source.endsWith( '.js' ) ? '\n' : '' }` + f( readFileSync( join( assets, source ), 'utf8' ) ) + '\n';
	writeFileSync( join( assets, sortie ), contenu );
	console.log( sortie.padEnd( 28 ), Buffer.byteLength( contenu ), 'octets' );
}
