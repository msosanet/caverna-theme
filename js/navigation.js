/**
 * Mobile menu disclosure and current-page state for the persistent header.
 */
( function() {
	'use strict';

	const header = document.getElementById( 'masthead' );
	const button = document.getElementById( 'caverna-menu-toggle' );
	const panel = document.getElementById( 'caverna-menu-panel' );

	if ( ! header || ! button || ! panel || ! window.matchMedia ) {
		return;
	}

	const navigation = panel.querySelector( '#primary-menu' );
	if ( ! navigation || ! navigation.querySelector( 'a' ) ) {
		return;
	}

	const mobile = window.matchMedia( '(max-width: 47.9375em)' );
	header.classList.add( 'is-menu-ready' );

	function setOpen( open, returnFocus ) {
		header.classList.toggle( 'is-menu-open', open );
		button.setAttribute( 'aria-expanded', String( open ) );

		if ( returnFocus ) {
			button.focus( { preventScroll: true } );
		}
	}

	function isOpen() {
		return mobile.matches && button.getAttribute( 'aria-expanded' ) === 'true';
	}

	function updateCurrentLink() {
		const current = new URL( window.location.href );
		const currentPath = current.pathname.replace( /\/+$/, '' );

		navigation.querySelectorAll( 'a[href]' ).forEach( function( link ) {
			const target = new URL( link.href, current );
			const sameQuery = target.search === current.search ||
				( ! target.search && ! current.searchParams.has( 's' ) );
			const isCurrent = target.origin === current.origin &&
				target.pathname.replace( /\/+$/, '' ) === currentPath &&
				! target.hash && sameQuery;

			if ( isCurrent ) {
				link.setAttribute( 'aria-current', 'page' );
			} else if ( link.getAttribute( 'aria-current' ) === 'page' ) {
				link.removeAttribute( 'aria-current' );
			}
		} );
	}

	button.addEventListener( 'click', function() {
		setOpen( ! isOpen() );
	} );

	panel.addEventListener( 'click', function( event ) {
		if ( isOpen() && event.target.closest( 'a[href]' ) && ! event.ctrlKey && ! event.metaKey && ! event.shiftKey ) {
			setOpen( false, panel.contains( document.activeElement ) );
		}
	} );

	panel.addEventListener( 'submit', function() {
		if ( isOpen() ) {
			setOpen( false, panel.contains( document.activeElement ) );
		}
	} );

	document.addEventListener( 'click', function( event ) {
		if ( isOpen() && ! panel.contains( event.target ) && ! button.contains( event.target ) ) {
			setOpen( false, panel.contains( document.activeElement ) );
		}
	} );

	document.addEventListener( 'keydown', function( event ) {
		if ( event.key === 'Escape' && isOpen() ) {
			event.preventDefault();
			setOpen( false, true );
		}
	} );

	function resetMenu() {
		setOpen( false, mobile.matches && panel.contains( document.activeElement ) );
	}

	if ( mobile.addEventListener ) {
		mobile.addEventListener( 'change', resetMenu );
	} else {
		mobile.addListener( resetMenu );
	}

	document.addEventListener( 'caverna:page-load', function() {
		resetMenu();
		// AJAX navigation updates browser history immediately after replacing the view.
		window.requestAnimationFrame( updateCurrentLink );
	} );

	updateCurrentLink();
}() );
