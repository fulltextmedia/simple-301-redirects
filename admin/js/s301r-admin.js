/**
 * Simple 301 Redirects - Admin JavaScript
 *
 * @package Simple_301_Redirects
 */

( function( $ ) {
	'use strict';

	/**
	 * Toggle redirect status via AJAX.
	 */
	$( document ).on( 'click', '.s301r-toggle-status', function( e ) {
		e.preventDefault();

		var $button = $( this );
		var redirectId = $button.data( 'id' );

		if ( $button.hasClass( 's301r-loading' ) ) {
			return;
		}

		$button.addClass( 's301r-loading' );

		$.ajax( {
			url: s301r.ajax_url,
			type: 'POST',
			data: {
				action: 's301r_toggle_redirect',
				nonce: s301r.nonce,
				id: redirectId
			},
			success: function( response ) {
				if ( response.success ) {
					$button
						.removeClass( 's301r-status-enabled s301r-status-disabled' )
						.addClass( response.data.new_status ? 's301r-status-enabled' : 's301r-status-disabled' )
						.text( response.data.label );
				} else {
					alert( response.data.message || 'An error occurred.' );
				}
			},
			error: function() {
				alert( 'An error occurred. Please try again.' );
			},
			complete: function() {
				$button.removeClass( 's301r-loading' );
			}
		} );
	} );

	/**
	 * Delete redirect via AJAX (inline).
	 */
	$( document ).on( 'click', '.s301r-delete', function( e ) {
		e.preventDefault();

		if ( ! confirm( s301r.confirm_delete ) ) {
			return;
		}

		var $link = $( this );
		var redirectId = $link.data( 'id' );
		var $row = $link.closest( 'tr' );

		$row.addClass( 's301r-loading' );

		$.ajax( {
			url: s301r.ajax_url,
			type: 'POST',
			data: {
				action: 's301r_delete_redirect',
				nonce: s301r.nonce,
				id: redirectId
			},
			success: function( response ) {
				if ( response.success ) {
					$row.fadeOut( 300, function() {
						$( this ).remove();

						// Update count if visible.
						var $count = $( '.displaying-num' );
						if ( $count.length ) {
							var num = parseInt( $count.text(), 10 ) - 1;
							$count.text( num + ' items' );
						}
					} );
				} else {
					alert( response.data.message || 'An error occurred.' );
					$row.removeClass( 's301r-loading' );
				}
			},
			error: function() {
				alert( 'An error occurred. Please try again.' );
				$row.removeClass( 's301r-loading' );
			}
		} );
	} );

	/**
	 * Reset hit counter via AJAX.
	 */
	$( document ).on( 'click', '.s301r-reset-hits', function( e ) {
		e.preventDefault();

		if ( ! confirm( s301r.confirm_reset_hits ) ) {
			return;
		}

		var $button = $( this );
		var redirectId = $button.data( 'id' );
		var $count = $button.siblings( '.s301r-hit-count' );

		$button.addClass( 's301r-loading' );

		$.ajax( {
			url: s301r.ajax_url,
			type: 'POST',
			data: {
				action: 's301r_reset_hits',
				nonce: s301r.nonce,
				id: redirectId
			},
			success: function( response ) {
				if ( response.success ) {
					$count.text( '0' );
				} else {
					alert( response.data.message || 'An error occurred.' );
				}
			},
			error: function() {
				alert( 'An error occurred. Please try again.' );
			},
			complete: function() {
				$button.removeClass( 's301r-loading' );
			}
		} );
	} );

	/**
	 * Confirm bulk delete action.
	 */
	$( document ).on( 'click', '#doaction, #doaction2', function( e ) {
		var action = $( this ).prev( 'select' ).val();

		if ( 'bulk_delete' === action ) {
			var checked = $( 'input[name="redirect[]"]:checked' ).length;

			if ( checked > 0 && ! confirm( s301r.confirm_bulk_delete ) ) {
				e.preventDefault();
				return false;
			}
		}
	} );

	/**
	 * Validate import file.
	 */
	$( '#s301r-import-form' ).on( 'submit', function( e ) {
		var $file = $( '#s301r-import-file' );

		if ( ! $file.val() ) {
			alert( 'Please select a CSV file to import.' );
			e.preventDefault();
			return false;
		}

		var filename = $file.val().toLowerCase();
		if ( filename.indexOf( '.csv' ) === -1 ) {
			alert( 'Please select a valid CSV file.' );
			e.preventDefault();
			return false;
		}
	} );

	/**
	 * Form validation for add/edit redirect.
	 */
	$( '.s301r-redirect-form' ).on( 'submit', function( e ) {
		var source = $( '#source_url' ).val().trim();
		var destination = $( '#destination_url' ).val().trim();

		if ( ! source ) {
			alert( 'Source URL is required.' );
			$( '#source_url' ).focus();
			e.preventDefault();
			return false;
		}

		if ( ! destination ) {
			alert( 'Destination URL is required.' );
			$( '#destination_url' ).focus();
			e.preventDefault();
			return false;
		}

		// Warn if source and destination are the same.
		if ( source === destination ) {
			if ( ! confirm( 'Warning: Source and destination URLs are the same. This may cause a redirect loop. Continue anyway?' ) ) {
				e.preventDefault();
				return false;
			}
		}
	} );

	/**
	 * Auto-add leading slash to source URL.
	 */
	$( '#source_url' ).on( 'blur', function() {
		var val = $( this ).val().trim();

		if ( val && val.indexOf( '/' ) !== 0 && val.indexOf( 'http' ) !== 0 ) {
			$( this ).val( '/' + val );
		}
	} );

	/**
	 * Search debouncing (optional enhancement).
	 */
	var searchTimeout;

	$( '#s301r_search-search-input' ).on( 'keyup', function() {
		clearTimeout( searchTimeout );

		var $input = $( this );

		searchTimeout = setTimeout( function() {
			// Allow instant search on Enter key, otherwise wait.
		}, 500 );
	} );

} )( jQuery );
