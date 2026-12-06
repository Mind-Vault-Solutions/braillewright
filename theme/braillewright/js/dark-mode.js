/**
 * Braillewright dark mode: the reader's switch, and the colors a post sets for itself.
 *
 * Loaded only when the site shows the switch (inc/dark-mode.php). The reader's choice is kept in their own browser,
 * localStorage "braillewright-dark" ("on" or "off"); the early script in the head has already applied it before this runs.
 * With no choice made, the page follows the device's own setting (prefers-color-scheme), also when the device changes it
 * while the page is open, until the reader presses the switch (2.0.29). On a phone a copy of the switch stands beside the
 * menu button (inc/dark-mode.php); every copy says the same and each one switches.
 *
 * Once the page is dark, two passes run over the content area:
 * 1. Boxes a post paints white or light gray itself (a newsletter's sections, a table's cells, a callout) turn dark too:
 *    white ones the color of the article box, light gray ones a step lighter, so a gray box inside a white one still
 *    shows. Colored boxes (a yellow label) keep their color, and pictures are never touched.
 * 2. Every element that holds words of its own is measured against what is really behind it (its own background and those
 *    of the boxes around it, see-through layers mixed in). Words under 4.5 to 1, or 3 to 1 when large (24 pixels, or
 *    18.66 bold), get the dark page's own color (light blue for a link, white for a heading, light gray for the rest)
 *    where that reads well there, and otherwise white or near-black, whichever reads better. Words over a picture are left
 *    alone, since a picture's colors cannot be read.
 * Everything changed goes back as it was when the reader switches dark mode off.
 */
( function () {
	'use strict';

	var KEY = 'braillewright-dark';
	var TEXT = [ 230, 230, 230, 1 ];
	var LINK = [ 138, 180, 248, 1 ];
	var WHITE = [ 255, 255, 255, 1 ];
	var INK = [ 17, 17, 17, 1 ];
	var LEAVE = 'svg, script, style, noscript, img, picture, video, audio, iframe, canvas, object, embed, button, input, select, textarea, .dark-mode-toggle';
	var root = document.documentElement;
	var buttons = Array.prototype.slice.call( document.querySelectorAll( '.dark-mode-toggle' ) );
	var area = document.getElementById( 'primary-container' ) || document.body;
	var device = window.matchMedia ? window.matchMedia( '(prefers-color-scheme: dark)' ) : null;
	var changed = [];

	function remember( on ) {
		try {
			window.localStorage.setItem( KEY, on ? 'on' : 'off' );
		} catch ( e ) {
			// Storage refused (a private window in some browsers): the switch still works on this page.
		}
	}

	// The reader's own choice, "on" or "off", or null while they have made none.
	function chosen() {
		try {
			var v = window.localStorage.getItem( KEY );
			return 'on' === v || 'off' === v ? v : null;
		} catch ( e ) {
			return null;
		}
	}

	function parse( value ) {
		var m = value && value.match( /rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)(?:[\s,\/]+([\d.]+)(%?))?/ );
		if ( ! m ) {
			return null;
		}
		var alpha = undefined === m[ 4 ] ? 1 : parseFloat( m[ 4 ] ) / ( '%' === m[ 5 ] ? 100 : 1 );
		return [ +m[ 1 ], +m[ 2 ], +m[ 3 ], alpha ];
	}

	function luminance( c ) {
		var v = [ c[ 0 ], c[ 1 ], c[ 2 ] ].map( function ( x ) {
			x /= 255;
			return x <= 0.03928 ? x / 12.92 : Math.pow( ( x + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * v[ 0 ] + 0.7152 * v[ 1 ] + 0.0722 * v[ 2 ];
	}

	function ratio( a, b ) {
		var x = luminance( a );
		var y = luminance( b );
		return ( Math.max( x, y ) + 0.05 ) / ( Math.min( x, y ) + 0.05 );
	}

	function over( top, bottom ) {
		var a = top[ 3 ];
		return [ top[ 0 ] * a + bottom[ 0 ] * ( 1 - a ), top[ 1 ] * a + bottom[ 1 ] * ( 1 - a ), top[ 2 ] * a + bottom[ 2 ] * ( 1 - a ), 1 ];
	}

	function hex( c ) {
		return '#' + [ c[ 0 ], c[ 1 ], c[ 2 ] ].map( function ( x ) {
			return ( '0' + Math.round( x ).toString( 16 ) ).slice( -2 );
		} ).join( '' );
	}

	// What is behind an element: null when a picture is, since its colors cannot be read.
	function behind( el ) {
		var layers = [];
		var base = [ 255, 255, 255, 1 ];
		for ( var n = el; n && 1 === n.nodeType; n = n.parentElement ) {
			var style = window.getComputedStyle( n );
			if ( 'none' !== style.backgroundImage ) {
				return null;
			}
			var c = parse( style.backgroundColor );
			if ( c && c[ 3 ] > 0 ) {
				if ( c[ 3 ] >= 1 ) {
					base = c;
					break;
				}
				layers.push( c );
			}
		}
		for ( var i = layers.length - 1; i >= 0; i-- ) {
			base = over( layers[ i ], base );
		}
		return base;
	}

	function holdsWords( el ) {
		for ( var n = el.firstChild; n; n = n.nextSibling ) {
			if ( 3 === n.nodeType && n.nodeValue.trim() ) {
				return true;
			}
		}
		return false;
	}

	function large( style ) {
		var px = parseFloat( style.fontSize );
		return px >= 24 || ( px >= 18.66 && ( parseInt( style.fontWeight, 10 ) || 400 ) >= 700 );
	}

	// Each change is decided first and made afterwards, so the page's styles are worked out once rather than after every change.
	function apply( todo ) {
		todo.forEach( function ( t ) {
			changed.push( [ t[ 0 ], t[ 1 ], t[ 0 ].style.getPropertyValue( t[ 1 ] ), t[ 0 ].style.getPropertyPriority( t[ 1 ] ) ] );
			t[ 0 ].style.setProperty( t[ 1 ], t[ 2 ], 'important' );
		} );
	}

	// 1. White and light gray boxes a post paints itself: gray, not tinted (no channel more than 24 apart), and light.
	function darken() {
		var todo = [];
		var all = area.querySelectorAll( '*' );
		for ( var i = 0; i < all.length && i < 8000; i++ ) {
			var el = all[ i ];
			if ( el.closest( LEAVE ) ) {
				continue;
			}
			var style = window.getComputedStyle( el );
			var c = 'none' === style.backgroundImage ? parse( style.backgroundColor ) : null;
			if ( ! c || c[ 3 ] < 1 || Math.max( c[ 0 ], c[ 1 ], c[ 2 ] ) - Math.min( c[ 0 ], c[ 1 ], c[ 2 ] ) > 24 ) {
				continue;
			}
			var light = luminance( c );
			if ( light >= 0.5 ) {
				todo.push( [ el, 'background-color', light >= 0.9 ? '#1e1e1e' : '#2a2a2a' ] );
			}
		}
		apply( todo );
	}

	// 2. Words that no longer read well on what is behind them.
	function guard() {
		var todo = [];
		var all = area.querySelectorAll( '*' );
		for ( var i = 0; i < all.length && i < 8000; i++ ) {
			var el = all[ i ];
			if ( ! holdsWords( el ) || el.closest( 'svg, script, style, noscript, .dark-mode-toggle' ) ) {
				continue;
			}
			var style = window.getComputedStyle( el );
			var color = parse( style.color );
			var bg = color && 'none' !== style.display && 'hidden' !== style.visibility ? behind( el ) : null;
			if ( ! bg ) {
				continue;
			}
			if ( color[ 3 ] < 1 ) {
				color = over( color, bg );
			}
			var need = large( style ) ? 3 : 4.5;
			if ( ratio( color, bg ) >= need ) {
				continue;
			}
			var own = el.closest( 'a' ) ? LINK : ( el.closest( 'h1, h2, h3, h4, h5, h6' ) ? WHITE : TEXT );
			if ( ratio( own, bg ) < need ) {
				own = ratio( WHITE, bg ) >= ratio( INK, bg ) ? WHITE : INK;
			}
			todo.push( [ el, 'color', hex( own ) ] );
		}
		apply( todo );
	}

	function undo() {
		for ( var i = changed.length - 1; i >= 0; i-- ) {
			var c = changed[ i ];
			if ( c[ 2 ] ) {
				c[ 0 ].style.setProperty( c[ 1 ], c[ 2 ], c[ 3 ] );
			} else {
				c[ 0 ].style.removeProperty( c[ 1 ] );
			}
		}
		changed = [];
	}

	function set( on, keep ) {
		root.classList.toggle( 'braillewright-dark', on );
		buttons.forEach( function ( b ) {
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );
		if ( keep ) {
			remember( on );
		}
		undo();
		if ( on ) {
			darken();
			guard();
		}
	}

	buttons.forEach( function ( b ) {
		b.addEventListener( 'click', function () {
			set( ! root.classList.contains( 'braillewright-dark' ), true );
		} );
	} );
	set( root.classList.contains( 'braillewright-dark' ), false );

	// A device that changes its own setting while the page is open (many switch at sunset): the page follows it, as long as
	// the reader has not pressed the switch and the page is not a ?braillewright_dark=1 preview.
	if ( device ) {
		var follow = function () {
			if ( null === chosen() && ! /[?&]braillewright_dark=1(&|$)/.test( window.location.search ) ) {
				set( device.matches, false );
			}
		};
		if ( device.addEventListener ) {
			device.addEventListener( 'change', follow );
		} else if ( device.addListener ) {
			device.addListener( follow );
		}
	}

	// Stories that arrive later (infinite scroll, "load more") are measured too, while the page is dark.
	if ( window.MutationObserver ) {
		var waiting = false;
		new MutationObserver( function ( records ) {
			if ( waiting || ! root.classList.contains( 'braillewright-dark' ) ) {
				return;
			}
			for ( var i = 0; i < records.length; i++ ) {
				if ( records[ i ].addedNodes.length ) {
					waiting = true;
					window.setTimeout( function () {
						waiting = false;
						darken();
						guard();
					}, 300 );
					return;
				}
			}
		} ).observe( area, { childList: true, subtree: true } );
	}
}() );
