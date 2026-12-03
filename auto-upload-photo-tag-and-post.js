jQuery( document ).ready( function($){

	
	// UI JS for the clickable tags to use custom attributes. (%filename% %posttitle% etc.)
	$( '#AUPTAP-CSS .AUPTAP-custom-attribute-tags button' ).on( 'click', function() {
		
		$attribute       = $( this ).attr( 'data-attribute' );
		$customAttribute = $( '#AUPTAP_text_custom_attribute_' + $attribute );
		
		var customAttributeValue    = $customAttribute.val(),
		    selectionStart          = $customAttribute[ 0 ].selectionStart,
		    selectionEnd            = $customAttribute[ 0 ].selectionEnd,
		    textToAppend            = $( this ).text().trim(),
		    newSelectionStart;

		$( '#AUPTAP_image_' + $attribute +'_settings' ).prop( 'checked', true );

		// Insert structure tag at the specified position.
		$customAttribute.val( customAttributeValue.substr( 0, selectionStart ) + textToAppend + customAttributeValue.substr( selectionEnd ) );

		// Give focus back with cursor right after appended text.
		if ( $customAttribute[0].setSelectionRange ) {
			newSelectionStart = ( customAttributeValue.substr( 0, selectionStart ) + textToAppend ).length;
			$customAttribute[0].setSelectionRange( newSelectionStart, newSelectionStart );
			$customAttribute.trigger( 'focus' );
		}
	});
	
	// Check the radio button on clicking the textbox for custom attribute tags.
	$( '.AUPTAP_text_custom_attribute' ).on( 'click input', function() {
		$attribute = $( this ).attr( 'data-attribute' );
		$( '#AUPTAP_image_' + $attribute +'_settings'  ).prop( 'checked', true );
	});


	
});