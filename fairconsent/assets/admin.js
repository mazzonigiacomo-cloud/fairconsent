( function ( d ) {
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
		save.hidden = tab === 'panoramica' || tab === 'versioni';
		d.querySelectorAll( '#fairconsent-form, .fc-action' ).forEach( function ( f ) {
			f.setAttribute( 'action', f.getAttribute( 'action' ).split( '#' )[ 0 ] + '#fc-' + tab );
		} );
		if ( tab === 'banner' ) {
			if ( ! frame.src ) show();
			fit();
		}
	}

	var LOOK = [ 'colors', 'accent', 'bg', 'fg', 'layout', 'position', 'corners', 'radius', 'font' ];
	function show() {
		var url = new URL( preview.dataset.home );
		url.searchParams.set( 'fairconsent_preview', '1' );
		LOOK.forEach( function ( n ) {
			var f = field( n );
			url.searchParams.set( 'fairconsent_settings[' + n + ']', f.type === 'checkbox' ? + f.checked : f.value );
		} );
		frame.src = url;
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
		save.querySelector( '[role=status]' ).textContent = 'Ci sono modifiche non salvate.';
		conditions();
		if ( LOOK.some( function ( n ) { return field( n ) === e.target; } ) ) {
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
	conditions();
	open();
} )( document );
