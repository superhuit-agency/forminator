/* global forminatorPreview, SUI */
jQuery( function( $ ) {
	'use strict';

	var $dialog = $( '#forminator-dialog--preview' );

	if ( ! $dialog.length || 'undefined' === typeof forminatorPreview ) {
		return;
	}

	var preview = {
		type: '',
		id: 0,
		iframeWindow: null,

		open: function( type, id, name, trigger ) {
			id = parseInt( id, 10 );

			if ( ! type || ! id ) {
				return;
			}

			this.type = type;
			this.id = id;
			$dialog.find( '#forminator-dialog--preview-description' ).text( name || '' );
			this.setDevice( 'desktop' );
			this.ensureIframe();

			if ( 'undefined' !== typeof SUI ) {
				SUI.openModal( 'forminator-dialog--preview', trigger, 'forminator-dialog--preview-title', false, true );
			}
		},

		ensureIframe: function() {
			var self = this,
				$iframe = $dialog.find( '#forminator-preview-iframe' ),
				$container = $dialog.find( '#forminator-preview-iframe-container' ),
				$loader = $dialog.find( '#forminator-preview-loader' );

			$container.hide().attr( 'aria-hidden', 'true' );
			$loader.show();

			if ( this.iframeWindow ) {
				this.talk( 'open' );
				return;
			}

			$iframe.off( 'load.forminatorPreview' ).on( 'load.forminatorPreview', function() {
				self.iframeWindow = $iframe[ 0 ].contentWindow;
				self.talk( 'open' );
			} );

			$iframe.attr( 'src', forminatorPreview.url );
		},

		talk: function( action ) {
			if ( ! this.iframeWindow ) {
				return;
			}

			this.iframeWindow.postMessage(
				{
					action: action,
					type: this.type,
					id: this.id,
					previewData: this.getPreviewData(),
				},
				window.location.origin
			);
		},

		getPreviewData: function() {
			var state = window.forminatorPreviewState;

			if ( ! state || state.type !== this.type || parseInt( state.id, 10 ) !== this.id ) {
				return null;
			}

			return state.data || null;
		},

		setDevice: function( device ) {
			var $buttons = $dialog.find( '.forminator-preview-device-button' ),
				$button = $buttons.filter( '[data-device="' + device + '"]' );

			$buttons.removeClass( 'sui-active' );
			$button.addClass( 'sui-active' );
			$dialog.find( '#forminator-preview-selected-device' ).text( $button.attr( 'data-selected' ) || '' );

			$dialog.removeClass( 'forminator-preview-desktop forminator-preview-mobile' );
			$dialog.addClass( 'desktop' === device ? 'forminator-preview-desktop' : 'forminator-preview-mobile' );
		},
	};

	window.addEventListener( 'message', function( event ) {
		if ( event.origin !== window.location.origin || ! preview.iframeWindow || event.source !== preview.iframeWindow ) {
			return;
		}

		if ( event.data && 'rendered' === event.data.action ) {
			$dialog.find( '#forminator-preview-loader' ).hide();
			$dialog.find( '#forminator-preview-iframe-container' ).show().attr( 'aria-hidden', 'false' );
		}
	} );

	$( document ).on( 'click', '.forminator-open-preview', function( event ) {
		event.preventDefault();

		preview.open( $( this ).attr( 'data-type' ), $( this ).attr( 'data-id' ), $( this ).attr( 'data-name' ), this );
	} );

	$dialog.on( 'click', '.forminator-preview-device-button', function() {
		preview.setDevice( $( this ).attr( 'data-device' ) );
	} );

	$dialog.on( 'click', '#forminator-preview-reload', function() {
		var $loader = $dialog.find( '#forminator-preview-loader' ),
			$container = $dialog.find( '#forminator-preview-iframe-container' );

		if ( ! preview.id || ! preview.iframeWindow ) {
			return;
		}

		$container.hide().attr( 'aria-hidden', 'true' );
		$loader.show();
		preview.talk( 'reload' );
	} );
} );
