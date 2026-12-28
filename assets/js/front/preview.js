/* global forminatorPreviewFront */
( function( $ ) {
	'use strict';

	var $container = $( '#forminator-preview-inline' );

	if ( ! $container.length || 'undefined' === typeof forminatorPreviewFront ) {
		return;
	}

	if ( $container[ 0 ].scrollIntoView ) {
		$container[ 0 ].scrollIntoView();
	}

	function notifyParent() {
		window.parent.postMessage( { action: 'rendered' }, window.location.origin );
	}

	function render( type, id, previewData ) {
		id = parseInt( id, 10 );

		if ( ! type || ! id ) {
			notifyParent();
			return;
		}

		$.ajax( {
			url: forminatorPreviewFront.ajaxurl,
			type: 'POST',
			data: {
				action: 'forminator_preview',
				nonce: forminatorPreviewFront.nonce,
				type: type,
				id: id,
				previewData: previewData ? JSON.stringify( previewData ) : '',
			},
		} ).done( function( response ) {
			if ( response.success ) {
				$container.html( response.data.html );
			} else {
				$container.text( response.data || forminatorPreviewFront.error );
			}
		} ).fail( function() {
			$container.text( forminatorPreviewFront.error );
		} ).always( notifyParent );
	}

	window.addEventListener( 'message', function( event ) {
		if ( event.origin !== window.location.origin || event.source !== window.parent || ! event.data ) {
			return;
		}

		if ( 'open' === event.data.action || 'reload' === event.data.action ) {
			render( event.data.type, event.data.id, event.data.previewData );
		}
	} );
}( jQuery ) );
