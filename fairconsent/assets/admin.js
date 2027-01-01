( function ( d ) {
	var T = window.fairconsentAdmin;
	/* Riempie i segnaposto delle traduzioni: %s, %d, %1$d. */
	function put( text, ...values ) {
		return text.replace( /%(?:(\d)\$)?[sd]/g, function ( m, n ) { return values[ n ? n - 1 : 0 ]; } );
	}
	var form = d.getElementById( 'fairconsent-form' );
	var links = d.querySelectorAll( '.fc-nav a' );
	var sections = d.querySelectorAll( '.fc section' );
	var save = d.querySelector( '.fc-save' );
	var preview = d.querySelector( '.fc-preview' );
	var stage = preview.querySelector( '.fc-stage' );
	var frame = stage.querySelector( 'iframe' );
	var width = 1200, timer, dirty = false;

	function field( name ) { return form.elements[ 'fairconsent_settings[' + name + ']' ]; }

	/* La scheda sta nell'indirizzo: funzionano Indietro, i segnalibri e il ritorno dopo il salvataggio. */
	function open() {
		var tab = location.hash.replace( '#fc-', '' );
		if ( ! d.querySelector( '[data-tab="' + CSS.escape( tab ) + '"]' ) ) tab = 'panoramica';
		sections.forEach( function ( s ) { s.hidden = s.dataset.tab !== tab; } );
		links.forEach( function ( a ) {
			if ( a.hash === '#fc-' + tab ) a.setAttribute( 'aria-current', 'page' );
			else a.removeAttribute( 'aria-current' );
		} );
		save.hidden = [ 'panoramica', 'guida', 'versioni' ].indexOf( tab ) > -1;
		d.querySelectorAll( '#fairconsent-form, .fc-action' ).forEach( function ( f ) {
			f.setAttribute( 'action', f.getAttribute( 'action' ).split( '#' )[ 0 ] + '#fc-' + tab );
		} );
		if ( tab === 'banner' ) {
			if ( ! frame.src ) show();
			fit();
		}
	}

	var LOOK = [ 'colors', 'accent', 'bg', 'fg', 'layout', 'position', 'corners', 'radius', 'font' ];
	var autos = d.querySelectorAll( '[data-auto]' );
	autos.forEach( function ( a ) { LOOK.push( a.dataset.auto ); } );
	function show() {
		var url = new URL( preview.dataset.home );
		url.searchParams.set( 'fairconsent_preview', '1' );
		LOOK.forEach( function ( n ) {
			var f = field( n );
			url.searchParams.set( 'fairconsent_settings[' + n + ']', f.type === 'checkbox' ? + f.checked : f.disabled ? '' : f.value );
		} );
		frame.src = url;
	}
	/* L'anteprima dice quali colori ha calcolato e quali si leggono male. */
	function peek() {
		try { return frame.contentWindow.fairconsent.look; } catch ( e ) { return null; }
	}
	frame.addEventListener( 'load', function () {
		var look = peek();
		if ( ! look ) return;
		autos.forEach( function ( a ) { if ( a.checked ) field( a.dataset.auto ).value = look.colors[ a.dataset.auto ]; } );
		d.querySelector( '.fc-colors' ).textContent = field( 'colors' ).value !== 'manual' ? '' : [ 'ignored', 'faint' ].map( function ( type ) {
			var names = look[ type ].map( function ( n ) { return d.querySelector( 'label[for="cc-' + n + '"]' ).textContent; } );
			return names.length ? T[ type ].replace( '%s', names.join( ', ' ) ) : '';
		} ).join( ' ' ).trim();
	} );
	autos.forEach( function ( a ) { field( a.dataset.auto ).disabled = a.checked; } );
	/* La prima volta che si passa ai colori scelti si parte da quelli che il banner ha già. */
	function seed() {
		var basic = { accent: '#1f2937', bg: '#ffffff', fg: '#1a1a1a' };
		/* Se l'anteprima non è ancora pronta bastano i colori letti l'ultima volta dal sito. */
		var look = peek(), now = look ? look.colors : JSON.parse( preview.dataset.site );
		if ( ! now.accent || Object.keys( basic ).some( function ( n ) { return field( n ).value !== basic[ n ]; } ) ) return;
		Object.keys( basic ).forEach( function ( n ) { field( n ).value = now[ n ]; } );
	}
	/* La home si vede alla larghezza reale del dispositivo, rimpicciolita quanto basta. */
	function fit() {
		var scale = Math.min( 1, stage.clientWidth / width );
		var height = width === 375 ? 700 : 820;
		frame.style.width = width + 'px';
		frame.style.height = height + 'px';
		frame.style.transform = 'scale(' + scale + ')';
		frame.style.marginLeft = Math.max( 0, ( stage.clientWidth - width * scale ) / 2 ) + 'px';
		stage.style.height = height * scale + 'px';
	}
	function conditions() {
		d.querySelectorAll( '[data-when]' ).forEach( function ( row ) {
			var rule = row.dataset.when.split( '=' );
			row.hidden = field( rule[ 0 ] ).value !== rule[ 1 ];
		} );
	}

	preview.querySelectorAll( '[data-width]' ).forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			width = + b.dataset.width;
			preview.querySelectorAll( '[data-width]' ).forEach( function ( x ) {
				x.classList.toggle( 'active', x === b );
				x.setAttribute( 'aria-pressed', x === b );
			} );
			fit();
		} );
	} );
	form.addEventListener( 'input', function ( e ) {
		dirty = true;
		save.querySelector( '[role=status]' ).textContent = T.unsaved;
		conditions();
		var auto = e.target.dataset.auto;
		if ( auto ) field( auto ).disabled = e.target.checked;
		if ( e.target === field( 'colors' ) && e.target.value === 'manual' ) seed();
		if ( auto || LOOK.some( function ( n ) { return field( n ) === e.target; } ) ) {
			clearTimeout( timer );
			timer = setTimeout( show, 500 );
		}
	} );
	/* Un valore non valido in una scheda nascosta bloccherebbe il salvataggio senza spiegazioni. */
	form.addEventListener( 'invalid', function ( e ) {
		location.hash = '#fc-' + e.target.closest( 'section' ).dataset.tab;
		open();
	}, true );
	form.addEventListener( 'submit', function () { dirty = false; } );
	window.addEventListener( 'beforeunload', function ( e ) { if ( dirty ) e.preventDefault(); } );
	window.addEventListener( 'hashchange', open );
	window.addEventListener( 'resize', fit );

	/* Ricerca tra i servizi: l'elenco è già nella pagina, quindi si filtra senza chiamare il server. */
	var search = d.getElementById( 'fc-search' );
	function plain( text ) { return text.normalize( 'NFD' ).replace( /[\u0300-\u036f]/g, '' ).toLowerCase().trim(); }
	search.addEventListener( 'input', function ( e ) {
		e.stopPropagation(); // Cercare non è una modifica da salvare.
		var found = 0;
		search.closest( 'details' ).querySelectorAll( 'tbody tr' ).forEach( function ( row ) {
			row.hidden = ! plain( row.cells[ 0 ].textContent ).includes( plain( search.value ) );
			if ( ! row.hidden ) found++;
		} );
		var status = search.nextElementSibling;
		status.textContent = found ? '' : status.dataset.none;
	} );
	/* Invio salverebbe le impostazioni. */
	search.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Enter' ) e.preventDefault(); } );

	/* Scansione: apre le pagine nascoste e raccoglie ciò che banner.js vi trova. */
	var scan = d.querySelector( '.fc-scan' );
	var report = scan.querySelector( '[role=status]' );
	/* Pagine e salvataggi passano dal server uno alla volta: due insieme si cancellerebbero i dati a vicenda. */
	var line = Promise.resolve();
	function inLine( job ) { return line = line.then( job, job ); }
	function wait( ms ) { return new Promise( function ( r ) { setTimeout( r, ms ); } ); }

	/* Vero se la pagina è stata letta e i dati salvati. */
	async function read( url ) {
		var page = d.createElement( 'iframe' ), listen;
		/* Niente invii di moduli, finestre, avvisi o cambi di pagina. */
		page.setAttribute( 'sandbox', 'allow-scripts allow-same-origin' );
		page.name = 'fairconsent-scan';
		page.inert = true;
		page.style.cssText = 'position:fixed;top:0;left:0;width:1200px;height:900px;opacity:0;pointer-events:none;z-index:-1';
		var answer = new Promise( function ( resolve ) {
			listen = function ( e ) {
				if ( e.source === page.contentWindow && e.data && typeof e.data.fairconsent === 'string' ) resolve( e.data.fairconsent );
			};
			window.addEventListener( 'message', listen );
		} );
		await inLine( function () {
			var loaded = new Promise( function ( r ) { page.onload = r; } );
			page.src = url;
			d.body.append( page );
			return Promise.race( [ loaded, wait( 20000 ) ] );
		} );
		var body = await Promise.race( [ answer, wait( 10000 ) ] );
		window.removeEventListener( 'message', listen );
		page.remove();
		if ( ! body ) return body === '';
		return inLine( function () {
			return fetch( window.ajaxurl, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams( body ) } ).then( function ( r ) { return r.ok; }, function () { return false; } );
		} );
	}
	var start = scan.querySelector( 'button' );
	start.disabled = false;
	start.addEventListener( 'click', async function () {
		var urls = JSON.parse( scan.dataset.urls ), next = 0, done = 0, failed = [];
		var label = start.textContent;
		start.disabled = true;
		start.classList.add( 'fc-busy' );
		start.textContent = put( T.scanning, 0, urls.length );
		async function worker() {
			while ( next < urls.length ) {
				var url = urls[ next++ ];
				if ( ! await read( url ) ) failed.push( url.replace( /^https?:\/\/[^/]+/, '' ) );
				report.textContent = put( T.progress, ++done, urls.length );
				start.textContent = put( T.scanning, done, urls.length );
			}
		}
		report.textContent = put( T.started, urls.length );
		await Promise.all( [ worker(), worker(), worker(), worker() ] );
		var text = put( T.done, urls.length - failed.length, urls.length ) + ( failed.length ? ' ' + put( T.failed, failed.join( ', ' ) ) : '' );
		if ( dirty ) {
			report.textContent = text + ' ' + T.save;
			start.textContent = label;
			start.classList.remove( 'fc-busy' );
			start.disabled = false;
			return;
		}
		sessionStorage.setItem( 'fairconsent_scan', text );
		location.reload();
	} );
	report.textContent = sessionStorage.getItem( 'fairconsent_scan' ) || '';
	sessionStorage.removeItem( 'fairconsent_scan' );

	conditions();
	open();
} )( document );
