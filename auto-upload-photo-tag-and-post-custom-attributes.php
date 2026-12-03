<?php
/**
 * Functions to handle custom attributes.
 * 
 * All functions are named in the format AUPTAP_get_custom_attribute_tag_{%tagname%}
 *
 * @since 2.0 
 */

// Exit if accessed directly
if ( ! defined('ABSPATH') ) exit;

## ===========================================================================================================================
## ### Extract the custom attribute structure and decode it. 
## 
## ### @param $attribute (String) The attribute that the bulk updater is trying to update prefixed with $bu_prefix.
## ### @param $image_id (Integer) The ID of the image that is being updated. 
## ### @param $parent_post_id (Integer) The post to which the image is attached (uploaded) to. 0 if the image is not attached to any post. 
## ### @param $args (array) An array containing additional arguments. See notes below. 
## 
## ### $args array:
## ### - bulk (boolean) True when called from Bulk Updater. False by default.
## ### - image_url (string) Optionally pass image url. Used when generating attributes for external images.
## ### - attribute (string) Attribute setting requested.
## 
## ### @return String The decoded custom attribute.
## ===========================================================================================================================
function AUPTAP_decode_custom_attribute( $attribute, $attribute_value, $image_id, $parent_post_id = 0, $args = array() ) {
	
	// Read custom attribute
	$custom_patterns = $attribute_value ;
	
	preg_match_all( '/%(.+?)%/', $custom_patterns, $tags );
	
	foreach( $tags[1] as $tagname ) {
		
		/**
		 * PHP supports variable functions!
		 * 
		 * Using variable functions will allow users to define their own tagnames and write custom functions.
		 * If a tag %my_custom_tag% is added, all they have to do is create a function name `iaffpro_get_custom_attribute_tag_my_custom_tag`.
		 */
		$decoder_function = 'AUPTAP_get_custom_attribute_tag_' . $tagname;
		
		if ( function_exists( $decoder_function ) ) {

			$decoded_tag 		= $decoder_function( $image_id, $parent_post_id, $args );
			$custom_patterns 	= str_ireplace( '%' . $tagname . '%', $decoded_tag, $custom_patterns );
		}
	}

	/**
	 * Filter characters to trim.
	 * 
	 * @since 4.3
	 * 
	 * @param (string) Default list of characters to trim include space, pipe symbol (|) and hyphen (-).
	 */
	$trim_list = apply_filters( 'AUPTAP_custom_attribute_tag_trim_list', ' |-' );
	
	return trim( $custom_patterns, $trim_list );
}

## ===========================================================================================================================
## ### Return Image Filename.
## ### For %filename%
## 
## ### This is a wrapper to AUPTAP_image_name_from_filename()
## 
## ### @param $image_id (Integer) The ID of the image that is being updated. 
## ### @param $parent_post_id (Integer) The post to which the image is attached (uploaded) to. 0 if the image is not attached to any post. 
## ### @param $args (array) An array containing additional arguments.
## 
## ### @return String Name of the image extracted from filename
## ===========================================================================================================================
function AUPTAP_get_custom_attribute_tag_filename( $image_id, $parent_post_id, $args = array() ) {

	$bulk 		= isset( $args['bulk'] ) ? $args['bulk'] : false;
	$image_url 	= isset( $args['image_url'] ) ? $args['image_url'] : '';

	return AUPTAP_image_name_from_filename( $image_id, $bulk, $image_url );
}

## ===========================================================================================================================
## ### Return title of the post where the image is uploaded to. 
## ### For %posttitle%
##  
## ### This is a wrapper to AUPTAP_image_name_from_filename()
## 
## ### @param $image_id The ID of the image that is being updated. 
## ### @param $parent_post_id The post to which the image is attached (uploaded) to. 0 if the image is not attached to any post. 
## ### @param $args (array) An array containing additional arguments.
##  
## ### @return String Title of the post where the image is uploaded to. 
## ===========================================================================================================================
function AUPTAP_get_custom_attribute_tag_posttitle( $image_id, $parent_post_id, $args = array() ) {
	
	if ( (int) $parent_post_id === 0 ) {
		return '';
	}

	$post = get_post( $parent_post_id );
	return $post->post_title;
}

## ===========================================================================================================================
## ### Return Site Title defined in WordPress General Settings.
## ### For %sitetitle%
## 
## ### @param $image_id The ID of the image that is being updated. 
## ### @param $parent_post_id The post to which the image is attached (uploaded) to. 0 if the image is not attached to any post. 
## ### @param $args (array) An array containing additional arguments.
##
## ### @return String Site Title from WordPress General Settings. 
## ===========================================================================================================================
function AUPTAP_get_custom_attribute_tag_sitetitle( $image_id, $parent_post_id, $args = array() ) {
	return get_bloginfo( 'name' );
}

## ===========================================================================================================================
## ### Return Category name for Posts.
## ###  For %category%
##
## ### Can be extended to other post types using 'AUPTAP_custom_attribute_tag_category_taxonomy' filter. 
## ### Returns first category name by default. Can be altered using 'AUPTAP_custom_attribute_tag_category_names' filter. 
##
## ### @param $image_id The ID of the image that is being updated. 
## ### @param $parent_post_id The post to which the image is attached (uploaded) to. 0 if the image is not attached to any post. 
## ### @param $args (array) An array containing additional arguments.
## 
## ### @return (string) The first category of the post. Can be modified using iaffpro_custom_attribute_tag_category_names filter. Empty string otherwise.
## ===========================================================================================================================
function AUPTAP_get_custom_attribute_tag_category( $image_id, $parent_post_id, $args = array() ) {

	// Check post type of parent post where the image is used. 
	$post_type = get_post_type( $parent_post_id );

	if ( $post_type === false ) {
		return '';
	}

	switch ( $post_type ) {
		
		// WordPress posts.
		case 'post':
			$category_taxonomy_name = 'category';
			break;
			
		default:
			$category_taxonomy_name = false;
			break;
	}

	/**
	 * Filter $category_taxonomy_name to extend %category% custom attribute tag to other post types. 
	 * 
	 * For example, if you have a custom post type named 'library' where the category taxnomy name is 'genre',
	 * You can return the category taxonomy name so that the name of the genre can be retrieved. 
	 * 
	 * Refer 3rd-party/woocommerce.php for example code.
	 * 
	 * @since 3.0
	 * 
	 * @param $category_taxonomy_name (string) Name of the taxonomy.
	 * @param $post_type (string) will have the post type of the parent post where the image is used.
	 */
	$category_taxonomy_name = apply_filters( 'AUPTAP_custom_attribute_tag_category_taxonomy', $category_taxonomy_name, $post_type );

	if ( $category_taxonomy_name === false ) {
		return '';
	}
	
	// Extract the names of categories associated with the post or product.
	$terms = get_the_terms( $parent_post_id, $category_taxonomy_name );

	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return '';
	}
	
	$categories = wp_list_pluck( $terms, 'name' );

	/**
	 * Filter the list of categories returned by %category% custom attribute tag. 
	 * Default value is first category name.
	 * 
	 * @since 3.0
	 * 
	 * @param $categories[0] (string) The first category available. This is the default value.
	 * @param $categories (array) Contains the names of all categories associated with $parent_post_id.
	 */
	return apply_filters( 'AUPTAP_custom_attribute_tag_category_names', $categories[0], $categories );
}

## ===========================================================================================================================
## ### Return Tag name for Posts.
## ### For %tag%
##
## ### Can be extended to other post types using 'iaffpro_custom_attribute_tag_tag_taxonomy' filter. 
## ### Returns first tag name by default. Can be altered using 'AUPTAP_custom_attribute_tag_tag_names' filter. 
## 
## ### @param $image_id The ID of the image that is being updated. 
## ### @param $parent_post_id The post to which the image is attached (uploaded) to. 0 if the image is not attached to any post. 
## ### @param $args (array) An array containing additional arguments.
## 
## ### @return (string) The first tag of the post. Can be modified using AUPTAP_custom_attribute_tag_tag_names filter. Empty string otherwise.
## ===========================================================================================================================
function AUPTAP_get_custom_attribute_tag_tag( $image_id, $parent_post_id, $args = array() ) {

	// Check post type of parent post where the image is used. 
	$post_type = get_post_type( $parent_post_id );

	if ( $post_type === false ) {
		return '';
	}

	switch ( $post_type ) {
		
		// WordPress posts.
		case 'post':
			$tag_taxonomy_name = 'post_tag';
			break;
			
		default:
			$tag_taxonomy_name = false;
			break;
	}

	/**
	 * Filter $tag_taxonomy_name to extend %tag% custom attribute tag to other post types. 
	 * 
	 * Refer 3rd-party/woocommerce.php for example code.
	 * 
	 * @since 3.0
	 * 
	 * @param $tag_taxonomy_name (string) Name of the taxonomy.
	 * @param $post_type (string) will have the post type of the parent post where the image is used. 
	 */
	$tag_taxonomy_name = apply_filters( 'AUPTAP_custom_attribute_tag_tag_taxonomy', $tag_taxonomy_name, $post_type );

	if ( $tag_taxonomy_name === false ) {
		return '';
	}
	
	// Extract the names of categories associated with the post or product.
	$terms = get_the_terms( $parent_post_id, $tag_taxonomy_name );

	if ( empty( $terms ) || is_wp_error( $terms ) ) {
		return '';
	}
	
	$tags = wp_list_pluck( $terms, 'name' );

	/**
	 * Filter the list of tags returned by %tag% custom attribute tag. 
	 * Default value is first tag name.
	 * 
	 * @since 3.0
	 * 
	 * @param $tags[0] (string) The first tag available. This is the default value.
	 * @param $tags (array) Contains the names of all tags associated with $parent_post_id.
	 */
	return apply_filters( 'AUPTAP_custom_attribute_tag_tag_names', $tags[0], $tags );
}

## ===========================================================================================================================
## ### Return post excerpt.
## ### For %excerpt%
##
## ### @param $image_id The ID of the image that is being updated. 
## ### @param $parent_post_id The post to which the image is attached (uploaded) to. 0 if the image is not attached to any post. 
## ### @param $args (array) An array containing additional arguments.
## 
## ### @return String Post excerpt.
## ===========================================================================================================================
function AUPTAP_get_custom_attribute_tag_excerpt( $image_id, $parent_post_id, $args = array() ) {
	
	if ( $parent_post_id === 0 ) {
		return '';
	}

	/**
	 * Fetching post_excerpt directly instead of get_the_excerpt().
	 * get_the_excerpt() checks for post_password_required() and also filters the retrieved post excerpt.
	 */
	$post = get_post( $parent_post_id );

	if ( $post === NULL ) {
		return '';
	}
	
	return $post->post_excerpt;
}

## ===========================================================================================================================
## ### Return post author.
## ### For %author%
##
## ### @param $image_id The ID of the image that is being updated. 
## ### @param $parent_post_id The post to which the image is attached (uploaded) to. 0 if the image is not attached to any post. 
## ### @param $args (array) An array containing additional arguments.
##
## ### @return String Post Author.
## ===========================================================================================================================
function AUPTAP_get_custom_attribute_tag_author( $image_id, $parent_post_id, $args = array() ) {
	
	if ( $parent_post_id === 0 ) {
		return '';
	}

	$post = get_post( $parent_post_id );

	if ( $post === NULL ) {
		return '';
	}
	
	$author_name = get_the_author_meta('display_name', get_post_field('post_author', $parent_post_id));
	
	
	
	return $author_name;
}




## ===========================================================================================================================
## ### Return the image title that is present in the media library.
## ### For %imagetitle%
##
## ### @param $image_id The ID of the image that is being updated. 
## ### @param $parent_post_id The post to which the image is attached (uploaded) to. 0 if the image is not attached to any post. 
## ### @param $args (array) An array containing additional arguments.
##
## ### @return (string) The image title from the media library.
## ===========================================================================================================================
function AUPTAP_get_custom_attribute_tag_imagetitle( $image_id, $parent_post_id, $args = array() ) {

	// Retrieve the image object.
	$attachment = get_post( $image_id );
	
	if ( ! is_object( $attachment ) ) {
		return '';
	}

	return $attachment->post_title;
}

## ===========================================================================================================================
## ### Return the image alt text that is present in the media library.
## ### For %imagealttext%
##
## ### @since 4.3
##
## ### @param $image_id The ID of the image that is being updated. 
## ### @param $parent_post_id The post to which the image is attached (uploaded) to. 0 if the image is not attached to any post. 
## ### @param $args (array) An array containing additional arguments.
##
## ### @return (string) The image alt text from the media library.
## ===========================================================================================================================
function AUPTAP_get_custom_attribute_tag_imagealttext( $image_id, $parent_post_id, $args = array() ) {
	$alt_text = get_post_meta( $image_id, '_wp_attachment_image_alt', true );
	return $alt_text !== false ? $alt_text : '';
}

## ===========================================================================================================================
## ### Return the image caption that is present in the media library.
## ### For %imagecaption%
## 
## ### @param $image_id The ID of the image that is being updated. 
## ### @param $parent_post_id The post to which the image is attached (uploaded) to. 0 if the image is not attached to any post. 
## ### @param $args (array) An array containing additional arguments.
##
## ### @return (string) The image caption from the media library.
## ===========================================================================================================================
function AUPTAP_get_custom_attribute_tag_imagecaption( $image_id, $parent_post_id, $args = array() ) {

	// Retrieve the image object.
	$attachment = get_post( $image_id );
	
	if ( ! is_object( $attachment ) ) {
		return '';
	}
	
	return $attachment->post_excerpt;
}

## ===========================================================================================================================
## ### Return the image description that is present in the media library.
## ### For %imagedescription%
##
## ### @param $image_id The ID of the image that is being updated. 
## ### @param $parent_post_id The post to which the image is attached (uploaded) to. 0 if the image is not attached to any post. 
## ### @param $args (array) An array containing additional arguments.
##
## ### @return (string) The image description from the media library.
## ===========================================================================================================================
function AUPTAP_get_custom_attribute_tag_imagedescription( $image_id, $parent_post_id, $args = array() ) {

	// Retrieve the image object.
	$attachment = get_post( $image_id );
	
	if ( ! is_object( $attachment ) ) {
		return '';
	}
	
	return $attachment->post_content;
}