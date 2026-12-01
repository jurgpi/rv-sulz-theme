/**
 * Großes Karussell auf der Startseite.
 *
 * Grundlage ist die Beitragsliste des Query-Blocks: per CSS eine waagrechte, einrastende
 * Scroll-Leiste (funktioniert auch ohne Skript per Wischen). Dieses Skript ergänzt
 * Pfeile, Punkte, Tastatur und – falls eingeschaltet – automatisches Weiterblättern
 * mit Pause-Knopf. Bei „Bewegung reduzieren“ im System wird ohne Gleit-Animation gewechselt.
 */
( function () {
	'use strict';

	var ICONS = {
		prev: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M15 18l-6-6 6-6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		next: '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path d="M9 6l6 6-6 6" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>',
		pause: '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M8 5v14M16 5v14" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round"/></svg>',
		play: '<svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path d="M8 5.5v13l10.5-6.5z" fill="currentColor"/></svg>'
	};

	function button( cls, label, icon ) {
		var b = document.createElement( 'button' );
		b.type = 'button';
		b.className = 'rv-slider__btn ' + cls;
		b.setAttribute( 'aria-label', label );
		b.innerHTML = icon;
		return b;
	}

	function init( root ) {
		var track = root.querySelector( '.wp-block-post-template' );
		if ( ! track ) { return; }
		var slides = Array.prototype.slice.call( track.children );
		if ( slides.length < 2 ) { return; }

		var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
		var auto = root.getAttribute( 'data-rv-auto' ) === '1'; // bei „Bewegung reduzieren“: trotzdem weiter, aber ohne Gleiten
		var delay = Math.max( 3, parseInt( root.getAttribute( 'data-rv-speed' ), 10 ) || 6 ) * 1000;
		var current = 0;
		var timer = null;
		var userPaused = false;
		var hold = false;

		root.classList.add( 'is-rv-slider' );
		track.setAttribute( 'aria-live', auto ? 'off' : 'polite' );
		slides.forEach( function ( s, i ) {
			s.setAttribute( 'role', 'group' );
			s.setAttribute( 'aria-roledescription', 'Beitrag' );
			s.setAttribute( 'aria-label', ( i + 1 ) + ' von ' + slides.length );
		} );

		// Bedienleiste: zurück · Punkte · weiter · Pause.
		var bar = document.createElement( 'div' );
		bar.className = 'rv-slider__bar';
		var prev = button( 'rv-slider__prev', 'Vorheriger Beitrag', ICONS.prev );
		var next = button( 'rv-slider__next', 'Nächster Beitrag', ICONS.next );
		var dots = document.createElement( 'div' );
		dots.className = 'rv-slider__dots';
		var dotBtns = slides.map( function ( s, i ) {
			var d = document.createElement( 'button' );
			d.type = 'button';
			d.className = 'rv-slider__dot';
			d.setAttribute( 'aria-label', 'Beitrag ' + ( i + 1 ) + ' anzeigen' );
			d.addEventListener( 'click', function () { go( i ); restart(); } );
			dots.appendChild( d );
			return d;
		} );
		bar.appendChild( prev );
		bar.appendChild( dots );
		bar.appendChild( next );
		var toggle = null;
		if ( auto ) {
			toggle = button( 'rv-slider__toggle', 'Automatisches Weiterblättern anhalten', ICONS.pause );
			bar.appendChild( toggle );
		}
		root.appendChild( bar );

		function mark( i ) {
			current = i;
			dotBtns.forEach( function ( d, k ) {
				if ( k === i ) { d.setAttribute( 'aria-current', 'true' ); } else { d.removeAttribute( 'aria-current' ); }
			} );
		}

		function go( i ) {
			var n = ( i + slides.length ) % slides.length;
			track.scrollTo( { left: slides[ n ].offsetLeft, behavior: reduce ? 'auto' : 'smooth' } );
			mark( n );
		}

		// Aktuellen Beitrag beim Wischen/Scrollen erkennen.
		var raf = 0;
		track.addEventListener( 'scroll', function () {
			cancelAnimationFrame( raf );
			raf = requestAnimationFrame( function () {
				var x = track.scrollLeft, best = 0, dist = Infinity;
				slides.forEach( function ( s, k ) {
					var d = Math.abs( s.offsetLeft - x );
					if ( d < dist ) { dist = d; best = k; }
				} );
				if ( best !== current ) { mark( best ); }
			} );
		}, { passive: true } );

		prev.addEventListener( 'click', function () { go( current - 1 ); restart(); } );
		next.addEventListener( 'click', function () { go( current + 1 ); restart(); } );

		// Tastatur: Pfeiltasten, wenn der Fokus im Karussell ist.
		root.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'ArrowRight' ) { e.preventDefault(); go( current + 1 ); restart(); }
			if ( e.key === 'ArrowLeft' ) { e.preventDefault(); go( current - 1 ); restart(); }
		} );

		// Fokus auf einen Link in einem anderen Beitrag: dorthin blättern.
		track.addEventListener( 'focusin', function ( e ) {
			var k = slides.indexOf( e.target.closest( '.wp-block-post-template > *' ) );
			if ( k > -1 && k !== current ) { go( k ); }
		} );

		// Automatisch weiterblättern.
		function stop() { clearInterval( timer ); timer = null; }
		function start() {
			stop();
			if ( auto && ! userPaused && ! hold && ! document.hidden ) {
				timer = setInterval( function () { go( current + 1 ); }, delay );
			}
		}
		function restart() { start(); }

		if ( auto ) {
			toggle.addEventListener( 'click', function () {
				userPaused = ! userPaused;
				toggle.innerHTML = userPaused ? ICONS.play : ICONS.pause;
				toggle.setAttribute( 'aria-label', userPaused ? 'Automatisches Weiterblättern starten' : 'Automatisches Weiterblättern anhalten' );
				if ( userPaused ) { stop(); } else { start(); }
			} );
			// Nur bei Tastaturbedienung anhalten (Fokus mit Tab im Karussell) – ein Mausklick auf
			// Pfeil oder Punkt soll das Weiterblättern nicht dauerhaft stoppen.
			root.addEventListener( 'focusin', function ( e ) {
				var kb = false;
				try { kb = e.target.matches( ':focus-visible' ); } catch ( err ) {}
				if ( kb ) { hold = true; stop(); }
			} );
			root.addEventListener( 'focusout', function ( e ) {
				if ( hold && ! root.contains( e.relatedTarget ) ) { hold = false; start(); }
			} );
			// Wischen am Handy: während der Berührung anhalten, danach normal weiter.
			track.addEventListener( 'touchstart', stop, { passive: true } );
			track.addEventListener( 'touchend', function () { start(); }, { passive: true } );
			document.addEventListener( 'visibilitychange', function () { if ( document.hidden ) { stop(); } else { start(); } } );
		}

		// Endlos wischen: am letzten Beitrag weiter nach links wischen → zurück zum ersten,
		// am ersten nach rechts wischen → zum letzten (die Scroll-Leiste selbst kann nicht umbrechen).
		var tx = 0, ty = 0, from = 0;
		track.addEventListener( 'touchstart', function ( e ) {
			tx = e.touches[ 0 ].clientX;
			ty = e.touches[ 0 ].clientY;
			from = current;
		}, { passive: true } );
		track.addEventListener( 'touchend', function ( e ) {
			var t = e.changedTouches[ 0 ];
			var dx = t.clientX - tx, dy = t.clientY - ty;
			if ( Math.abs( dx ) < 40 || Math.abs( dx ) < Math.abs( dy ) ) { return; }
			var last = slides.length - 1;
			if ( dx < 0 && from === last && current === last ) { go( 0 ); }
			if ( dx > 0 && from === 0 && current === 0 ) { go( last ); }
		}, { passive: true } );

		mark( 0 );
		start();
	}

	function boot() {
		document.querySelectorAll( '[data-rv-slider]' ).forEach( init );
	}
	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', boot );
	} else {
		boot();
	}
} )();
