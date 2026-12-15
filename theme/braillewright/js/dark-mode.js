/**
 * Braillewright dark mode: the reader's switch, and the colors a post sets for itself.
 *
 * Loaded only when the site shows the switch (inc/dark-mode.php). The reader's choice is kept in their own browser,
 * localStorage "braillewright-dark" ("on" or "off"); the early script in the head has already applied it before this runs.
 * With no choice made, the page follows the device's own setting (prefers-color-scheme), also when the device changes it
 * while the page is open, until the reader presses the switch (2.0.29). On a phone a copy of the switch stands beside the
 * menu button (inc/dark-mode.php); every copy says the same and each one switches.
 *
 * Once the page is dark, these passes run over the content area:
 * 1. Boxes a post paints white or light gray itself (a newsletter's sections, a table's cells, a callout) turn dark too:
 *    white ones the color of the article box, light gray ones a step lighter, so a gray box inside a white one still
 *    shows. Colored boxes (a yellow label) keep their color, and pictures are never touched.
 * 2. Every element that holds words of its own is measured against what is really behind it (its own background and those
 *    of the boxes around it, see-through layers mixed in). Words under 4.5 to 1, or 3 to 1 when large (24 pixels, or
 *    18.66 bold), get the dark page's own color (light blue for a link, white for a heading, light gray for the rest)
 *    where that reads well there, and otherwise white or near-black, whichever reads better. Words over a picture are left
 *    alone, since a picture's colors cannot be read. A list item's bullet, drawn in the item's own color, is measured the same
 *    way, also when the item holds only a link (2.0.32).
 * 3. Links inside a sentence get an underline (class bw-dark-in-text), since on a dark page the colors that set a link apart
 *    from the words around it are gone. A link that stands alone keeps the look it has on a light page: one drawn as a
 *    button or a bar (its own background, edge or block shape) or one with nothing else written beside it (a title, a list
 *    of links, a numbered line). Until 2.0.31 every link in a post was underlined, buttons and bars included (Aaron,
 *    December 6, 2026, on toptechtidbits.com/directories/: "the numbers are underlined, and they shouldn't be").
 * 4. A focus ring a page draws for its own buttons in a dark color (made for a white page) all but vanishes on a dark one: when
 *    a control in the content gets keyboard focus and its ring measures under 3 to 1 against what is behind it, the ring is
 *    drawn white (or near-black on a light box) until focus moves on (2.0.31; toptechtidbits.com's Audience page, rings
 *    of 1.3 to 2 to 1).
 * 5. A small icon drawn in one color for a white page (an SVG of 64 pixels or less, every shape the same color) that measures
 *    under 3 to 1 against what is behind it is drawn in the dark page's text color, or white or near-black, whichever reads
 *    (2.0.31; the Braillewright page's card icons on toptechtidbits.com, near-black on the dark cards). An SVG of several
 *    colors (a logo, a drawing) is left alone, like a picture.
 * 6. A dividing line a post draws for a white page (an <hr> or a separator, most often black) that measures under 3 to 1
 *    against what is behind it is drawn in the dark page's line color, #8a8a8a (2.0.32; drkirkadams.com, 177 black rules on
 *    32 pages, 1.26 to 1 on the dark box: the sections of its Media, Press and Calendar pages ran together). A line that
 *    still reads (a blue rule) keeps its color. On a light box a post keeps, where that gray does not read either, the line
 *    is drawn near-black or white, whichever reads (2.0.34; webfriendlyhelp.com's turquoise price cards).
 * A link under the mouse or with keyboard focus is left out of passes 1, 2 and 5 while it is, since its colors then are the
 * state's (a tag button's light fill), and measured once the mouse or focus moves on (2.0.34; measured in passing, a focused
 * tag button's fill was painted dark for good when a late story arrived).
 * While the theme measures, page fades are switched off (class braillewright-dark-busy): a box a page gives a color fade
 * still reads as its old color for the length of the fade, so words were once judged against white and painted near-black
 * on what became a dark box (2.0.31; the Audience page's chips and the Braillewright page's cards on toptechtidbits.com).
 * Everything changed goes back as it was when the reader switches dark mode off.
 */
( function () {
	'use strict';

	var KEY = 'braillewright-dark';
	var TEXT = [ 230, 230, 230, 1 ];
	var LINK = [ 138, 180, 248, 1 ];
	var WHITE = [ 255, 255, 255, 1 ];
	var INK = [ 17, 17, 17, 1 ];
	var LINE = [ 138, 138, 138, 1 ];
	var LEAVE = 'svg, script, style, noscript, img, picture, video, audio, iframe, canvas, object, embed, button, input, select, textarea, .dark-mode-toggle';
	var root = document.documentElement;
	var buttons = Array.prototype.slice.call( document.querySelectorAll( '.dark-mode-toggle' ) );
	var area = document.getElementById( 'primary-container' ) || document.body;
	var device = window.matchMedia ? window.matchMedia( '(prefers-color-scheme: dark)' ) : null;
	var changed = [];
	var IN_TEXT = 'bw-dark-in-text';
	var BUSY = 'braillewright-dark-busy';
	var marked = [];
	// A letter in any of the scripts a post is likely to be written in: words beside a link make it a link inside a sentence.
	var LETTER = /[A-Za-zÀ-ɏͰ-ϿЀ-ӿ֐-ۿऀ-ॿ぀-ヿ一-鿿가-힯]/;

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
	// A link under the mouse or with keyboard focus wears its passing colors (a tag button's light fill, a hover color), so the
	// passes leave it alone and measure it again once the mouse or focus moves on (2.0.34). Measured as it was, a tag button that
	// had focus while a late story arrived kept its focus fill painted dark for good, its dark focus words on it at 1.31 to 1
	// (webfriendlyhelp.com, December 14, 2026).
	function passing( el ) {
		var a = el.closest( 'a' );
		var now = false;
		if ( ! a ) {
			return false;
		}
		try {
			now = a.matches( ':hover, :focus' );
		} catch ( err ) {
			now = false;
		}
		if ( now && ! a.bwAgain ) {
			a.bwAgain = function () {
				a.removeEventListener( 'mouseleave', a.bwAgain );
				a.removeEventListener( 'focusout', a.bwAgain );
				a.bwAgain = null;
				window.setTimeout( function () {
					if ( root.classList.contains( 'braillewright-dark' ) ) {
						measure();
					}
				}, 50 );
			};
			a.addEventListener( 'mouseleave', a.bwAgain );
			a.addEventListener( 'focusout', a.bwAgain );
		}
		return now;
	}

	function darken() {
		var todo = [];
		var all = area.querySelectorAll( '*' );
		for ( var i = 0; i < all.length && i < 8000; i++ ) {
			var el = all[ i ];
			if ( el.closest( LEAVE ) || passing( el ) ) {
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

	// A list item's bullet is drawn in the item's own color, so it is measured like words, also when the item holds nothing but a
	// link (2.0.32: on toptechtidbits.com/braillewright/ a list of links kept near-black bullets on a dark box, 1.04 to 1).
	function drawsMarker( el, style ) {
		return 'LI' === el.tagName && 'list-item' === style.display && 'none' !== style.listStyleType;
	}

	// 2. Words that no longer read well on what is behind them.
	function guard() {
		var todo = [];
		var all = area.querySelectorAll( '*' );
		for ( var i = 0; i < all.length && i < 8000; i++ ) {
			var el = all[ i ];
			var words = holdsWords( el );
			if ( ( ! words && 'LI' !== el.tagName ) || el.closest( 'svg, script, style, noscript, .dark-mode-toggle' ) || passing( el ) ) {
				continue;
			}
			var style = window.getComputedStyle( el );
			if ( ! words && ! drawsMarker( el, style ) ) {
				continue;
			}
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

	// The block a link's words sit in: its nearest ancestor that is not drawn inline.
	function blockOf( el ) {
		for ( var n = el.parentElement; n && n !== area; n = n.parentElement ) {
			var d = window.getComputedStyle( n ).display;
			if ( 0 !== d.indexOf( 'inline' ) || 'inline-block' === d || 'inline-flex' === d ) {
				return n;
			}
		}
		return area;
	}

	// Whether a block has words of its own, outside every link in it. Worked out once per block.
	function wordsBeside( block, seen ) {
		for ( var k = 0; k < seen.length; k++ ) {
			if ( seen[ k ][ 0 ] === block ) {
				return seen[ k ][ 1 ];
			}
		}
		var found = false;
		var walk = document.createTreeWalker( block, NodeFilter.SHOW_TEXT, null );
		for ( var t = walk.nextNode(); t && ! found; t = walk.nextNode() ) {
			var p = t.parentElement;
			if ( p && ! p.closest( 'a' ) && ! p.closest( 'script, style, noscript, .screen-reader-text' ) && LETTER.test( t.nodeValue ) ) {
				found = true;
			}
		}
		seen.push( [ block, found ] );
		return found;
	}

	// 3. Links inside a sentence: an underline. A link drawn as a button or a bar, or with nothing written beside it, keeps its look.
	function underline() {
		var links = area.querySelectorAll( '.post-content a, .comment-content a' );
		var seen = [];
		for ( var i = 0; i < links.length && i < 4000; i++ ) {
			var a = links[ i ];
			if ( a.classList.contains( IN_TEXT ) || a.matches( '.wp-block-button__link, .wp-element-button, .more-link' ) ) {
				continue;
			}
			var style = window.getComputedStyle( a );
			var bg = parse( style.backgroundColor );
			var edged = [ 'Top', 'Right', 'Bottom', 'Left' ].some( function ( side ) {
				return ( parseFloat( style[ 'border' + side + 'Width' ] ) || 0 ) > 0 && 'none' !== style[ 'border' + side + 'Style' ];
			} );
			if ( ( bg && bg[ 3 ] > 0.05 ) || edged || 'inline' !== style.display || ! wordsBeside( blockOf( a ), seen ) ) {
				continue;
			}
			a.classList.add( IN_TEXT );
			marked.push( a );
		}
	}

	// 5. Small one-color icons that vanish on what is behind them: the dark page's text color, or white or near-black.
	function icons() {
		var todo = [];
		var svgs = area.querySelectorAll( 'svg' );
		for ( var i = 0; i < svgs.length && i < 400; i++ ) {
			var svg = svgs[ i ];
			var box = svg.getBoundingClientRect();
			if ( ! box.width || box.width > 64 || box.height > 64 || svg.closest( '.dark-mode-toggle' ) || ( svg.parentElement && svg.parentElement.closest( 'svg' ) ) || passing( svg ) ) {
				continue;
			}
			var paint = [];
			var one = null;
			var many = false;
			var seeColor = function ( c, target, prop ) {
				if ( ! c || c[ 3 ] <= 0 ) {
					return;
				}
				if ( one && hex( one ) !== hex( c ) ) {
					many = true;
				}
				one = one || c;
				paint.push( [ target, prop ] );
			};
			var shapes = svg.querySelectorAll( 'path, circle, rect, ellipse, polygon, polyline, line, text' );
			for ( var k = 0; k < shapes.length && k < 200 && ! many; k++ ) {
				var style = window.getComputedStyle( shapes[ k ] );
				if ( 'none' !== style.fill ) {
					seeColor( parse( style.fill ), shapes[ k ], 'fill' );
				}
				if ( 'none' !== style.stroke && parseFloat( style.strokeWidth ) > 0 ) {
					seeColor( parse( style.stroke ), shapes[ k ], 'stroke' );
				}
			}
			// A shared symbol (<use href="#icon">): its shapes are not this icon's, so read how they are painted. One painted in
			// currentColor takes this icon's own color; one with no paint of its own takes the <use>'s; any other color is the
			// symbol's own and cannot be changed from here, so the icon is left alone.
			var uses = svg.querySelectorAll( 'use' );
			for ( var u = 0; u < uses.length && ! many; u++ ) {
				var ref = uses[ u ].getAttribute( 'href' ) || uses[ u ].getAttribute( 'xlink:href' ) || '';
				var symbol = 0 === ref.indexOf( '#' ) ? document.getElementById( ref.slice( 1 ) ) : null;
				var parts = symbol ? symbol.querySelectorAll( 'path, circle, rect, ellipse, polygon, polyline, line, text' ) : [];
				if ( ! parts.length ) {
					many = true;
				}
				for ( var q = 0; q < parts.length && q < 200 && ! many; q++ ) {
					[ 'fill', 'stroke' ].forEach( function ( prop ) {
						// Paint is often set once on the symbol itself (fill="none" stroke="currentColor"): the nearest one counts.
						var raw = '';
						for ( var n = parts[ q ]; n && ! raw; n = n === symbol ? null : n.parentElement ) {
							raw = ( n.style.getPropertyValue( prop ) || n.getAttribute( prop ) || '' ).trim().toLowerCase();
							raw = 'inherit' === raw ? '' : raw;
						}
						if ( 'none' === raw || ( 'stroke' === prop && ! raw ) ) {
							return;
						}
						if ( 'currentcolor' === raw ) {
							seeColor( parse( window.getComputedStyle( svg ).color ), svg, 'color' );
						} else if ( ! raw ) {
							seeColor( parse( window.getComputedStyle( uses[ u ] )[ prop ] ), uses[ u ], prop );
						} else {
							many = true;
						}
					} );
				}
			}
			var bg = one && ! many ? behind( svg ) : null;
			if ( ! bg || ratio( over( one, bg ), bg ) >= 3 ) {
				continue;
			}
			var own = ratio( TEXT, bg ) >= 3 ? TEXT : ( ratio( WHITE, bg ) >= ratio( INK, bg ) ? WHITE : INK );
			paint.forEach( function ( p ) {
				todo.push( [ p[ 0 ], p[ 1 ], hex( own ) ] );
			} );
		}
		apply( todo );
	}

	// 6. Dividing lines that vanish on what is behind them: the edge or the fill that draws the line, in the dark page's line color.
	function rules() {
		var todo = [];
		var lines = area.querySelectorAll( 'hr, .wp-block-separator, [role="separator"]' );
		for ( var i = 0; i < lines.length && i < 2000; i++ ) {
			var el = lines[ i ];
			var style = window.getComputedStyle( el );
			var bg = 'none' !== style.display && 'hidden' !== style.visibility && el.parentElement && ! el.closest( LEAVE ) ? behind( el.parentElement ) : null;
			if ( ! bg ) {
				continue;
			}
			var faint = function ( c ) {
				return c && c[ 3 ] > 0 && ratio( over( c, bg ), bg ) < 3;
			};
			// The dark page's line color where it reads, else white or near-black (2.0.34: on a light box a post keeps, such as
			// webfriendlyhelp.com's turquoise price cards, #8a8a8a measured 1.18 to 2.7 to 1, so the redrawn lines still vanished).
			var line = hex( ratio( LINE, bg ) >= 3 ? LINE : ( ratio( WHITE, bg ) >= ratio( INK, bg ) ? WHITE : INK ) );
			if ( [ 'Top', 'Right', 'Bottom', 'Left' ].some( function ( side ) {
				return ( parseFloat( style[ 'border' + side + 'Width' ] ) || 0 ) >= 1 && 'none' !== style[ 'border' + side + 'Style' ] && 'hidden' !== style[ 'border' + side + 'Style' ] && faint( parse( style[ 'border' + side + 'Color' ] ) );
			} ) ) {
				todo.push( [ el, 'border-color', line ] );
			}
			if ( faint( parse( style.backgroundColor ) ) ) {
				todo.push( [ el, 'background-color', line ] );
			}
		}
		apply( todo );
	}

	// Every measuring pass, with page fades off (2.0.31): a color a page fades in still reads as the old one until the fade ends.
	function measure() {
		root.classList.add( BUSY );
		darken();
		guard();
		underline();
		icons();
		rules();
		void root.offsetHeight;
		root.classList.remove( BUSY );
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
		marked.forEach( function ( a ) {
			a.classList.remove( IN_TEXT );
		} );
		marked = [];
	}

	function set( on, keep ) {
		root.classList.add( BUSY );
		root.classList.toggle( 'braillewright-dark', on );
		buttons.forEach( function ( b ) {
			b.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
		} );
		if ( keep ) {
			remember( on );
		}
		undo();
		if ( on ) {
			measure();
		}
		void root.offsetHeight;
		root.classList.remove( BUSY );
	}

	// 4. A focus ring that does not show on the dark page: drawn white, or near-black on a light box, until focus moves on.
	var ringed = null;
	function ringBack() {
		if ( ringed ) {
			if ( ringed[ 1 ] ) {
				ringed[ 0 ].style.setProperty( 'outline-color', ringed[ 1 ], ringed[ 2 ] );
			} else {
				ringed[ 0 ].style.removeProperty( 'outline-color' );
			}
			ringed = null;
		}
	}
	document.addEventListener( 'focusin', function ( e ) {
		ringBack();
		var el = e.target;
		if ( ! root.classList.contains( 'braillewright-dark' ) || ! el || 1 !== el.nodeType || ! area.contains( el ) || el.closest( 'svg, iframe, object, embed, .dark-mode-toggle' ) ) {
			return;
		}
		var visible = false;
		try {
			visible = el.matches( ':focus-visible' );
		} catch ( err ) {
			visible = true;
		}
		// Fades off while measuring: a ring a page fades in still reads as its old color at this moment (Audience page chips).
		root.classList.add( BUSY );
		var style = window.getComputedStyle( el );
		var drawn = 'none' !== style.outlineStyle && ( parseFloat( style.outlineWidth ) || 0 ) >= 1;
		var ring = parse( style.outlineColor );
		var bg = el.parentElement ? behind( el.parentElement ) : null;
		void root.offsetHeight;
		root.classList.remove( BUSY );
		if ( ! visible || ! drawn || ! ring || ! bg ) {
			return;
		}
		if ( ratio( over( ring, bg ), bg ) >= 3 ) {
			return;
		}
		ringed = [ el, el.style.getPropertyValue( 'outline-color' ), el.style.getPropertyPriority( 'outline-color' ) ];
		el.style.setProperty( 'outline-color', hex( ratio( WHITE, bg ) >= ratio( INK, bg ) ? WHITE : INK ), 'important' );
	} );
	document.addEventListener( 'focusout', ringBack );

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
						measure();
					}, 300 );
					return;
				}
			}
		} ).observe( area, { childList: true, subtree: true } );
	}
}() );
