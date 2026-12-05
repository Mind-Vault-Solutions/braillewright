/**
 * Braillewright dark mode: the reader's switch, and the contrast guard for words a post colors itself.
 *
 * Loaded only when the site shows the switch (inc/dark-mode.php). The reader's choice is kept in their own browser,
 * localStorage "braillewright-dark" ("on" or "off"); the early script in the head has already applied it before this runs.
 *
 * The guard: once the page is dark, every element in the content area that holds words of its own is measured against what
 * is really behind it (its own background and those of the boxes around it, see-through layers mixed in). Words under
 * 4.5 to 1, or 3 to 1 when large (24 pixels, or 18.66 bold), get white or near-black, whichever reads better there. Words
 * over a picture are left alone, since a picture's colors cannot be read. Everything changed goes back as it was when the
 * reader switches dark mode off.
 */
( function () {
	'use strict';

	var KEY = 'braillewright-dark';
	var root = document.documentElement;
	var button = document.getElementById( 'dark-mode-toggle' );
	var area = document.getElementById( 'primary-container' ) || document.body;
	var changed = [];

	function remember( on ) {
		try {
			window.localStorage.setItem( KEY, on ? 'on' : 'off' );
		} catch ( e ) {
			// Storage refused (a private window in some browsers): the switch still works on this page.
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

	function guard() {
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
			if ( ratio( color, bg ) >= ( large( style ) ? 3 : 4.5 ) ) {
				continue;
			}
			changed.push( [ el, el.style.getPropertyValue( 'color' ), el.style.getPropertyPriority( 'color' ) ] );
			el.style.setProperty( 'color', ratio( [ 255, 255, 255, 1 ], bg ) >= ratio( [ 17, 17, 17, 1 ], bg ) ? '#ffffff' : '#111111', 'important' );
		}
	}

	function unguard() {
		changed.forEach( function ( c ) {
			if ( c[ 1 ] ) {
				c[ 0 ].style.setProperty( 'color', c[ 1 ], c[ 2 ] );
			} else {
				c[ 0 ].style.removeProperty( 'color' );
			}
		} );
		changed = [];
	}

	function set( on, keep ) {
		root.classList.toggle( 'braillewright-dark', on );
		if ( button ) {
			button.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		}
		if ( keep ) {
			remember( on );
		}
		unguard();
		if ( on ) {
			guard();
		}
	}

	if ( button ) {
		button.addEventListener( 'click', function () {
			set( ! root.classList.contains( 'braillewright-dark' ), true );
		} );
	}
	set( root.classList.contains( 'braillewright-dark' ), false );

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
						guard();
					}, 300 );
					return;
				}
			}
		} ).observe( area, { childList: true, subtree: true } );
	}
}() );
