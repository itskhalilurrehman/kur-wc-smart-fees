( function( $ ) {
	'use strict';

	$( document.body ).on( 'change', '#kur_wcsf_priority_toggle', function() {
		var $toggle = $( this );
		var isChecked = $toggle.is( ':checked' );

		function onError() {
			$toggle.prop( 'checked', ! isChecked );
			$( '<p class="kur-wcsf-error" role="alert"></p>' )
				.text( kurWcsfParams.error )
				.appendTo( $toggle.closest( 'td' ) );
		}

		$( '.kur-wcsf-error' ).remove();
		$toggle.prop( 'disabled', true );

		$.ajax( {
			type: 'POST',
			url: kurWcsfParams.ajaxUrl,
			data: {
				action: 'kur_wcsf_toggle_priority',
				nonce: kurWcsfParams.nonce,
				checked: isChecked ? '1' : '0'
			}
		} ).done( function( response ) {
			if ( response && response.success ) {
				$( document.body ).trigger( 'update_checkout' );
			} else {
				onError();
			}
		} ).fail( onError ).always( function() {
			$toggle.prop( 'disabled', false );
		} );
	} );
} )( jQuery );
