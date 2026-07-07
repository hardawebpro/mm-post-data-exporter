( function ( $ ) {
	'use strict';

	var config = window.mmPdeData || {};
	var $status = $( '.mm-pde-status' );
	var $buttons = $( '#mm-pde-export-all, #mm-pde-export-selected' );

	/**
	 * Show status message.
	 *
	 * @param {string} message Message text.
	 * @param {string} type    success|error|loading
	 */
	function showStatus( message, type ) {
		$status
			.removeClass( 'is-success is-error is-loading' )
			.addClass( type ? 'is-' + type : '' )
			.text( message );
	}

	/**
	 * Parse current edit.php query string into a plain object.
	 *
	 * @return {Object}
	 */
	function getListFilters() {
		var params = new URLSearchParams( window.location.search );
		var allowed = [ 'tag', 'category_name', 'author', 'post_type', 's', 'post_status', 'm' ];
		var filters = {};

		allowed.forEach( function ( key ) {
			var value = params.get( key );
			if ( value !== null && value !== '' ) {
				filters[ key ] = value;
			}
		} );

		return filters;
	}

	/**
	 * Collect checked post IDs from the list table.
	 *
	 * @return {number[]}
	 */
	function getSelectedPostIds() {
		var ids = [];

		$( 'input[name="post[]"]:checked' ).each( function () {
			var id = parseInt( this.value, 10 );
			if ( id > 0 ) {
				ids.push( id );
			}
		} );

		return ids;
	}

	/**
	 * Strip HTML tags for plain-text clipboard fallback.
	 *
	 * @param {string} html HTML string.
	 * @return {string}
	 */
	function htmlToPlainText( html ) {
		var div = document.createElement( 'div' );
		div.innerHTML = html;
		return div.textContent || div.innerText || '';
	}

	/**
	 * Copy text to clipboard with fallback for older browsers.
	 *
	 * @param {string} text   Text to copy.
	 * @param {string} format Output format slug.
	 * @return {Promise<void>}
	 */
	function copyToClipboard( text, format ) {
		format = format || config.outputFormat || 'text';

		if ( 'html' === format && navigator.clipboard && window.ClipboardItem && window.isSecureContext ) {
			var htmlBlob = new Blob( [ text ], { type: 'text/html' } );
			var textBlob = new Blob( [ htmlToPlainText( text ) ], { type: 'text/plain' } );

			return navigator.clipboard.write( [
				new ClipboardItem( {
					'text/html': htmlBlob,
					'text/plain': textBlob,
				} ),
			] );
		}

		if ( navigator.clipboard && window.isSecureContext ) {
			return navigator.clipboard.writeText( text );
		}

		return new Promise( function ( resolve, reject ) {
			var textarea = document.createElement( 'textarea' );
			textarea.value = text;
			textarea.setAttribute( 'readonly', '' );
			textarea.style.position = 'fixed';
			textarea.style.left = '-9999px';
			document.body.appendChild( textarea );
			textarea.select();

			try {
				var ok = document.execCommand( 'copy' );
				document.body.removeChild( textarea );
				if ( ok ) {
					resolve();
				} else {
					reject( new Error( 'execCommand failed' ) );
				}
			} catch ( err ) {
				document.body.removeChild( textarea );
				reject( err );
			}
		} );
	}

	/**
	 * Toggle button disabled state during AJAX.
	 *
	 * @param {boolean} disabled Whether buttons should be disabled.
	 */
	function setButtonsDisabled( disabled ) {
		$buttons.prop( 'disabled', disabled );
	}

	/**
	 * Send export AJAX request and copy result to clipboard.
	 *
	 * @param {Object} data POST payload.
	 */
	function runExport( data ) {
		setButtonsDisabled( true );
		showStatus( config.strings.copying || 'Copying…', 'loading' );

		$.post( config.ajaxUrl, data )
			.done( function ( response ) {
				if ( ! response || ! response.success || ! response.data || ! response.data.text ) {
					var msg = response && response.data && response.data.message
						? response.data.message
						: config.strings.error;
					showStatus( msg, 'error' );
					return;
				}

				copyToClipboard( response.data.text, response.data.format )
					.then( function () {
						var copied = config.strings.copied || 'Copied to clipboard!';
						if ( response.data.count ) {
							copied += ' (' + response.data.count + ')';
						}
						showStatus( copied, 'success' );
					} )
					.catch( function () {
						showStatus( config.strings.error, 'error' );
					} );
			} )
			.fail( function () {
				showStatus( config.strings.error, 'error' );
			} )
			.always( function () {
				setButtonsDisabled( false );
			} );
	}

	$( document ).on( 'click', '#mm-pde-export-all', function ( e ) {
		e.preventDefault();

		runExport( {
			action: 'mm_pde_export_all',
			nonce: config.nonce,
			filters: getListFilters(),
		} );
	} );

	$( document ).on( 'click', '#mm-pde-export-selected', function ( e ) {
		e.preventDefault();

		var postIds = getSelectedPostIds();

		if ( ! postIds.length ) {
			showStatus( config.strings.empty, 'error' );
			return;
		}

		runExport( {
			action: 'mm_pde_export_selected',
			nonce: config.nonce,
			post_ids: postIds,
		} );
	} );
}( jQuery ) );
