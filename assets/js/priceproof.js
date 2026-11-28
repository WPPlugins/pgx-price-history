( function ( $ ) {
	'use strict';

	var $form = $( '.variations_form' );
	var $target = $( '[data-pgxprh-variable]' );

	if ( ! $form.length || ! $target.length ) {
		return;
	}

	$form.on( 'found_variation', function ( event, variation ) {
		$target.html( variation && variation.pgxprh_html ? variation.pgxprh_html : '' );
	} );

	$form.on( 'reset_data hide_variation', function () {
		$target.empty();
	} );
} )( jQuery );
