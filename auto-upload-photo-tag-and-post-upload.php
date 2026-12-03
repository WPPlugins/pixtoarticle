<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;



## ===================================
## ### UPLOAD IMAGE FUNCTION
## ===================================


/**
 * Acquire an atomic per-attachment upload lock. The legacy post-meta marker is
 * honored temporarily so an update does not overlap a process from an older
 * plugin version.
 */
function AUPTAP_upload_acquire_lock($attachment_id, $ttl = 3600) {
    global $wpdb;
    $attachment_id = absint($attachment_id);
    if (!$attachment_id) { return false; }

    $legacy_started = (int) get_post_meta($attachment_id, '_auxtap_processing', true);
    if ($legacy_started > 0 && $legacy_started > (time() - max(600, (int) $ttl))) { return false; }
    if ($legacy_started > 0) { delete_post_meta($attachment_id, '_auxtap_processing'); }

    $option_name = 'auxtap_upload_lock_' . $attachment_id;
    $token = wp_generate_password(32, false, false);
    $value = $token . '|' . (time() + max(60, (int) $ttl));
    if (add_option($option_name, $value, '', false)) { return $token; }

    $existing = get_option($option_name, '');
    if (is_string($existing) && strpos($existing, '|') !== false) {
        $parts = explode('|', $existing, 2);
        $expires = isset($parts[1]) ? (int) $parts[1] : 0;
        if ($expires > 0 && $expires <= time()) {
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- The statement is intentionally issued through wpdb after preparation; direct SQL is required for this schema, bulk-seed, or atomic-lock operation.
            $wpdb->query($wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
                $option_name,
                $existing
            ));
            wp_cache_delete($option_name, 'options');
            if (add_option($option_name, $value, '', false)) { return $token; }
        }
    }
    return false;
}

/** Release only the upload lock still owned by this request. */
function AUPTAP_upload_release_lock($attachment_id, $token) {
    global $wpdb;
    $attachment_id = absint($attachment_id);
    if (!$attachment_id || !is_string($token) || $token === '') { return false; }
    $option_name = 'auxtap_upload_lock_' . $attachment_id;
    $current = get_option($option_name, '');
    if (!is_string($current) || strpos($current, $token . '|') !== 0) { return false; }
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- The statement is intentionally issued through wpdb after preparation; direct SQL is required for this schema, bulk-seed, or atomic-lock operation.
    $deleted = $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
        $option_name,
        $current
    ));
    wp_cache_delete($option_name, 'options');
    return $deleted === 1;
}

function AUPTAP_auto_upload_photo_tag_and_post_upload($attachId)
{

	$AUPTAP_settings = get_option('auto_upload_photo_tag_and_post');

	$is_digital='N';
	
	$ratio_24x36='1.46';
	$ratio_XPAN='2.71';
	$ratio_6x5='1.25';
	$ratio_6x7='1.16';
	$ratio_6x17='2.83';
	
	if (empty($AUPTAP_settings)||!is_array($AUPTAP_settings)) $AUPTAP_settings=array();
	
	
	
	$AUPTAP_authors='';
	$AUPTAP_status='1';
	$AUPTAP_format='5';
	$AUPTAP_use_href='Y';
	$AUPTAP_use_autodetect_colors_from_exif='Y';
	$AUPTAP_use_autodetect_dominant_color='Y';
	$AUPTAP_use_autodetect_palette_colors='Y';
	$AUPTAP_use_autodetect_number_of_colors='5';
	$AUPTAP_use_exif_date='Y';
	$AUPTAP_use_year_from_date='Y';
	$AUPTAP_use_daynight_from_date='Y';
	$AUPTAP_use_season_from_date='Y';
	$AUPTAP_use_long_exposure_from_exif='Y';
	$AUPTAP_use_exif_camera_in_tags='Y';
	$AUPTAP_use_exif_focal_in_tags='Y';
	$AUPTAP_use_exif_width='Y';
	$AUPTAP_use_exif_height='Y';
	$AUPTAP_use_exif_gps='Y';
	$AUPTAP_use_gps_google_maps='N';
	$AUPTAP_default_google_maps_api_key='';
	$AUPTAP_use_image_name_as_title='Y';
	$AUPTAP_capitalization="1";
	$AUPTAP_remove_hyphens_to_title='Y';
	$AUPTAP_remove_underscores_to_title='Y';
	$AUPTAP_remove_fullstop_to_title='Y';
	$AUPTAP_remove_commas_to_title='Y';
	$AUPTAP_remove_apostrophe_to_title='Y';
	$AUPTAP_remove_tilde_to_title='Y';
	$AUPTAP_remove_plus_to_title='Y';
	$AUPTAP_remove_pound_to_title='Y';
	$AUPTAP_remove_ampersand_to_title='Y';
	$AUPTAP_remove_numbers_to_title='Y';
	$AUPTAP_remove_round_brackets_to_title='Y';
	$AUPTAP_remove_square_brackets_to_title='Y';
	$AUPTAP_remove_curly_brackets_to_title='Y';
	$AUPTAP_remove_custom_filter_to_title='';
	$AUPTAP_image_title_settings='1';
	$AUPTAP_image_alt_text_settings='1';
	$AUPTAP_image_caption_settings='1';
	$AUPTAP_image_description_settings='1';
	
	$AUPTAP_text_custom_attribute_title='';
	$AUPTAP_text_custom_attribute_alt_text='';
	$AUPTAP_text_custom_attribute_caption='';
	$AUPTAP_text_custom_attribute_description='';
	
	
	$AUPTAP_default_title='';
	$AUPTAP_add_title_to_alt='Y';
	$AUPTAP_add_alt_from_image_to_alt='Y';
	$AUPTAP_add_image_title_to_post_html='Y';
	$AUPTAP_generate_title='Y';
	$AUPTAP_generate_title_with_identity='Y';
	$AUPTAP_generate_title_identity_based_on_gender='Y';
    $AUPTAP_generate_title_identity_based_on_order_of_automatic_detection='group-couple-child-individual';
	$AUPTAP_generate_title_identity_based_on_speech_community='Y';
	$AUPTAP_generate_title_identity_speech_community='';
	$AUPTAP_generate_title_identity_with_lastname='Y';
	$AUPTAP_generate_title_identity_male_gender_tags='';
	$AUPTAP_generate_title_identity_female_gender_tags='';
	$AUPTAP_generate_title_identity_group_of_people_tags='';
	$AUPTAP_generate_title_identity_group_of_people_male_amount='0';
	$AUPTAP_generate_title_identity_group_of_people_female_amount='0';
	$AUPTAP_generate_title_identity_couple_tags='';
	$AUPTAP_generate_title_identity_gender_of_couple='heterosexual';
	$AUPTAP_generate_title_identity_child_tags='';
	$AUPTAP_generate_title_identity_child_male_front_text='';
	$AUPTAP_generate_title_identity_child_female_front_text='';
	$AUPTAP_generate_title_identity_child_male_post_text='';
	$AUPTAP_generate_title_identity_child_female_post_text='';
	$AUPTAP_generate_title_identity_gender_of_child='boy';
	$AUPTAP_generate_title_identity_first_letter_in_firstname='';
	$AUPTAP_generate_title_identity_min_letters_in_firstname='';
	$AUPTAP_generate_title_identity_max_letters_in_firstname='';
	$AUPTAP_generate_title_identity_popularity_of_firstname='random';
	$AUPTAP_generate_title_identity_first_letter_in_lastname='';
	$AUPTAP_generate_title_identity_min_letters_in_lastname='';
	$AUPTAP_generate_title_identity_max_letters_in_lastname='';
	$AUPTAP_generate_title_identity_popularity_of_lastname='random';
	$AUPTAP_default_text_content='';
	$AUPTAP_add_exif_to_default_content='Y';
	$AUPTAP_default_long_exposure_categories='';
	$AUPTAP_default_colors_categories='';
	$AUPTAP_default_bw_categories='';
	$AUPTAP_default_analog_categories='';
	$AUPTAP_default_analog_medium_format_categories='';
	$AUPTAP_default_analog_colors_categories='';
	$AUPTAP_default_analog_bw_categories='';
	$AUPTAP_default_square_categories='';
	$AUPTAP_default_24x36_categories='';
	$AUPTAP_default_6x5_categories='';
	$AUPTAP_default_6x7_categories='';
	$AUPTAP_default_6x17_categories='';
	$AUPTAP_default_XPAN_categories='';
	$AUPTAP_default_categories='';
	$AUPTAP_default_ultra_wide_angle_tags='';
	$AUPTAP_default_wide_angle_tags='';
	$AUPTAP_default_standard_tags='';
	$AUPTAP_default_telephoto_tags='';
	$AUPTAP_default_super_telephoto_tags='';
	$AUPTAP_default_square_tags='';
	$AUPTAP_default_24x36_tags='';
	$AUPTAP_default_6x5_tags='';
	$AUPTAP_default_6x7_tags='';
	$AUPTAP_default_6x17_tags='';
	$AUPTAP_default_XPAN_tags='';
	$AUPTAP_default_long_exposure_tags='';
	$AUPTAP_default_portrait_tags='';
	$AUPTAP_default_landscape_tags='';
	$AUPTAP_default_spring_tags='';
	$AUPTAP_default_summer_tags='';
	$AUPTAP_default_autumn_tags='';
	$AUPTAP_default_winter_tags='';
	$AUPTAP_default_morning_tags='';
	$AUPTAP_default_afternoon_tags='';
	$AUPTAP_default_night_tags='';
	$AUPTAP_default_colors_tags='';
	$AUPTAP_default_bw_tags='';
	$AUPTAP_default_analog_tags='';
	$AUPTAP_default_analog_medium_format_tags='';
	$AUPTAP_default_analog_bw_tags='';
	$AUPTAP_default_analog_colors_tags='';
	$AUPTAP_default_tags='';
	$AUPTAP_default_href_class='';
	
	extract($AUPTAP_settings);
	
	if (empty($AUPTAP_authors)) $AUPTAP_authors='1';
	
	if (empty($AUPTAP_status)) $AUPTAP_status='1';
	
	if (empty($AUPTAP_format)) $AUPTAP_format='5';
	
	$AUPTAP_use_href=AUPTAP_EmptyYesOrNo($AUPTAP_use_href,'Y');
	$AUPTAP_use_autodetect_colors_from_exif=AUPTAP_EmptyYesOrNo($AUPTAP_use_autodetect_colors_from_exif,'Y');
	$AUPTAP_use_autodetect_dominant_color_from_exif=AUPTAP_EmptyYesOrNo($AUPTAP_use_autodetect_dominant_color,'Y');
	$AUPTAP_use_autodetect_palette_colors=AUPTAP_EmptyYesOrNo($AUPTAP_use_autodetect_palette_colors,'Y');
	
	
	$AUPTAP_use_autodetect_number_of_colors=AUPTAP_EmptyFillValue($AUPTAP_use_autodetect_number_of_colors,'5');
	
	$AUPTAP_use_exif_date=AUPTAP_EmptyYesOrNo($AUPTAP_use_exif_date,'Y');
	$AUPTAP_use_year_from_date=AUPTAP_EmptyYesOrNo($AUPTAP_use_year_from_date,'Y');
	$AUPTAP_use_daynight_from_date=AUPTAP_EmptyYesOrNo($AUPTAP_use_daynight_from_date,'Y');
	$AUPTAP_use_season_from_date=AUPTAP_EmptyYesOrNo($AUPTAP_use_season_from_date,'Y');
	$AUPTAP_use_long_exposure_from_exif=AUPTAP_EmptyYesOrNo($AUPTAP_use_long_exposure_from_exif,'Y');
	$AUPTAP_use_exif_camera_in_tags=AUPTAP_EmptyYesOrNo($AUPTAP_use_exif_camera_in_tags,'Y');
	$AUPTAP_use_exif_focal_in_tags=AUPTAP_EmptyYesOrNo($AUPTAP_use_exif_focal_in_tags,'Y');
	$AUPTAP_use_exif_height=AUPTAP_EmptyYesOrNo($AUPTAP_use_exif_height,'Y');
	$AUPTAP_use_exif_width=AUPTAP_EmptyYesOrNo($AUPTAP_use_exif_width,'Y');
	$AUPTAP_use_exif_gps=AUPTAP_EmptyYesOrNo($AUPTAP_use_exif_gps,'Y');
	$AUPTAP_use_gps_google_maps=AUPTAP_EmptyYesOrNo($AUPTAP_use_gps_google_maps,'N');
	$AUPTAP_use_image_name_as_title=AUPTAP_EmptyYesOrNo($AUPTAP_use_image_name_as_title,'Y');
	
	if (empty($AUPTAP_capitalization)) $AUPTAP_capitalization='1';
	
	$AUPTAP_remove_hyphens_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_hyphens_to_title,'Y');
	$AUPTAP_remove_underscores_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_underscores_to_title,'Y');
	$AUPTAP_remove_fullstop_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_fullstop_to_title,'Y');
	$AUPTAP_remove_commas_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_commas_to_title,'Y');
	$AUPTAP_remove_apostrophe_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_apostrophe_to_title,'Y');
	$AUPTAP_remove_tilde_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_tilde_to_title,'Y');
	$AUPTAP_remove_plus_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_plus_to_title,'Y');
	$AUPTAP_remove_pound_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_pound_to_title,'Y');
	$AUPTAP_remove_ampersand_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_ampersand_to_title,'Y');
	$AUPTAP_remove_numbers_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_numbers_to_title,'Y');
	$AUPTAP_remove_round_brackets_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_round_brackets_to_title,'Y');
	$AUPTAP_remove_square_brackets_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_square_brackets_to_title,'Y');
	$AUPTAP_remove_curly_brackets_to_title=AUPTAP_EmptyYesOrNo($AUPTAP_remove_curly_brackets_to_title,'Y');
	$AUPTAP_remove_custom_filter_to_title=AUPTAP_EmptyFillValue($AUPTAP_remove_custom_filter_to_title,'');
	
	if (empty($AUPTAP_image_title_settings)) $AUPTAP_image_title_settings='1';
	if (empty($AUPTAP_image_alt_text_settings)) $AUPTAP_image_alt_text_settings='1';
	if (empty($AUPTAP_image_caption_settings)) $AUPTAP_image_caption_settings='1';
	if (empty($AUPTAP_image_description_settings)) $AUPTAP_image_description_settings='1';

	
	
	$AUPTAP_add_title_to_alt=AUPTAP_EmptyYesOrNo($AUPTAP_add_title_to_alt,'Y');
	$AUPTAP_add_alt_from_image_to_alt=AUPTAP_EmptyYesOrNo($AUPTAP_add_alt_from_image_to_alt,'Y');
	$AUPTAP_add_image_title_to_post_html=AUPTAP_EmptyYesOrNo($AUPTAP_add_image_title_to_post_html,'Y');
	$AUPTAP_add_exif_to_default_content=AUPTAP_EmptyYesOrNo($AUPTAP_add_exif_to_default_content,'Y');
	$AUPTAP_generate_title=AUPTAP_EmptyYesOrNo($AUPTAP_generate_title,'Y');
	$AUPTAP_generate_title_with_identity=AUPTAP_EmptyYesOrNo($AUPTAP_generate_title_with_identity,'Y');
	$AUPTAP_generate_title_identity_based_on_gender=AUPTAP_EmptyYesOrNo($AUPTAP_generate_title_identity_based_on_gender,'Y');
	$AUPTAP_generate_title_identity_based_on_speech_community=AUPTAP_EmptyYesOrNo($AUPTAP_generate_title_identity_based_on_speech_community,'Y');
	$AUPTAP_generate_title_identity_with_lastname=AUPTAP_EmptyYesOrNo($AUPTAP_generate_title_identity_with_lastname,'Y');



	$AUPTAP_generate_title_identity_based_on_order_of_automatic_detection=AUPTAP_EmptyFillValue($AUPTAP_generate_title_identity_based_on_order_of_automatic_detection,'group-couple-child-individual');
	$AUPTAP_generate_title_identity_gender_of_couple=AUPTAP_EmptyFillValue($AUPTAP_generate_title_identity_gender_of_couple,'heterosexual');
	$AUPTAP_generate_title_identity_gender_of_child=AUPTAP_EmptyFillValue($AUPTAP_generate_title_identity_gender_of_child,'boy');
	
	$AUPTAP_generate_title_identity_child_male_front_text=AUPTAP_EmptyFillValue($AUPTAP_generate_title_identity_child_male_front_text,'');
	$AUPTAP_generate_title_identity_child_female_front_text=AUPTAP_EmptyFillValue($AUPTAP_generate_title_identity_child_female_front_text,'');
	$AUPTAP_generate_title_identity_child_male_post_text=AUPTAP_EmptyFillValue($AUPTAP_generate_title_identity_child_male_post_text,'');
	$AUPTAP_generate_title_identity_child_female_post_text=AUPTAP_EmptyFillValue($AUPTAP_generate_title_identity_child_female_post_text,'');

	$AUPTAP_generate_title_identity_speech_community=AUPTAP_EmptyFillValue($AUPTAP_generate_title_identity_speech_community,'');
	
	
	$pic_date = function_exists('current_time') ? current_time('mysql') : gmdate('Y-m-d H:i:s');
	$pic_date_gmt = function_exists('current_time') ? current_time('mysql', true) : gmdate('Y-m-d H:i:s');
	$pic_year = substr($pic_date, 0, 4);
	$pic_hour = substr($pic_date, 11, 2);
	$pic_day = substr($pic_date, 8, 2);
	$pic_month = substr($pic_date, 5, 2);
		

	
    $attachment = get_post($attachId);
    if (!$attachment || 'attachment' !== $attachment->post_type || !wp_attachment_is_image($attachId)) {
        return;
    }
	
	$image = array();
    $image = wp_get_attachment_image_src( $attachId, 'full');
	
    if( is_array($image) ) {
		// Avoid duplicate posts and concurrent processing for the same attachment.
		$existing_generated_post = (int) get_post_meta($attachId, '_auxtap_generated_post_id', true);
		if ($existing_generated_post > 0 && get_post($existing_generated_post)) { return; }
		if ($existing_generated_post > 0) { delete_post_meta($attachId, '_auxtap_generated_post_id'); }
        $upload_lock_token = AUPTAP_upload_acquire_lock($attachId, 3600);
        if ($upload_lock_token === false) { return; }

	$nfocal_length = "";
	$exif_result = "";
	$pic_width = $image[1];
	$pic_height= $image[2];
	
	
	
	
	
	
	$imagemeta = array();
	$image_data = array ();
	
	//$image_data = wp_get_attachment_metadata( $attachId);
	//$imagemeta = $image_data['image_meta'];
	
	
	$image_post_title=$attachment->post_title;
	$original_post_title=$attachment->post_title;
	
	$pics_path_and_filename=get_attached_file( $attachId);
	
	$photo_is_in_colors = 'Y'; // Safe neutral default if image decoding is unavailable.
	$origimg = AUPTAP_create_image_resource($pics_path_and_filename);
	if ($origimg) {
		$result_bw_or_color = AUPTAP_calculateColorSpaceValue($origimg);
		if ($result_bw_or_color !== false && $result_bw_or_color < 10) {
			$photo_is_in_colors = 'N';
		}
		imagedestroy($origimg);
	}
	
	
	
	$imagemeta=AUPTAP_read_exif($pics_path_and_filename);
	
	
	// list values in array

	
	// Is there any exif ?
	
	
		
	
		if ($AUPTAP_use_exif_width=='Y')	
		 { $pic_width = $imagemeta['width']; }
	

		if ($AUPTAP_use_exif_height=='Y') 
		 { $pic_height = $imagemeta['height']; }
	
		if( isset($imagemeta['make']) )         $pmake = $imagemeta['make'];
        else                                                $pmake = "";
	
		if( isset($imagemeta['model']) ) 	$pcamera = $imagemeta['model']; 
		else 												$pcamera = "";

		if( isset($imagemeta['shutter_speed']) ) 	
		{
			$pshutter_speed = AUPTAP_exif_get_shutter($imagemeta['shutter_speed']);
			$is_digital='Y';
		}	
		else 												$pshutter_speed = "";

		if( isset($imagemeta['aperture']) ) 	
		{
			$paperture = AUPTAP_exif_get_fstop($imagemeta['aperture']);
			$is_digital='Y';
		}	
		else 												$paperture = "";
		
        
        if( isset($imagemeta['focal_length']) ) 
		{ 
			 $nfocal_length = AUPTAP_exif_get_float($imagemeta['focal_length']);
			 $pfocal_length = $nfocal_length . "mm";
			 $is_digital='Y';
		}
        else                                                $pfocal_length = "";
        
        if( isset($imagemeta['iso']) )          { $piso = "ISO " . $imagemeta['iso']; $is_digital='Y'; }
        else                                                $piso = "";

		if( isset($imagemeta['copyright']) )          $pcopyright = "Copyright : " . $imagemeta['copyright'];
        else                                                $pcopyright = "";

		
        // eliminate long make names like "NIKON CORPORATION"
        if( strlen($pmake)>12 && strcasecmp(substr($pmake, strlen($pmake)-12), " CORPORATION")==0 )
            $pmake = substr($pmake, 0, strlen($pmake)-12);
        
        if( strlen($pmake)==20 && strcasecmp($pmake, "PENTAX RICOH IMAGING")==0 )
            $pmake = "RICOH";
        
        // eliminate duplicate brand names in make and model field, like "Canon Canon EOS 5D"
        if( $pmake!="" &&  strcasecmp( substr($pcamera, 0, strlen($pmake)), $pmake)==0 )
            $pcamera = substr($pcamera, strlen($pmake)+1);
        
		
        if( isset($imagemeta['latitude']) )          { $platitude = "Latitude " . $imagemeta['latitude'][0].' '. $imagemeta['latitude'][1].' '. $imagemeta['latitude'][2]; $is_digital='Y'; }
        else                                                $platitude = "";
		
        if( isset($imagemeta['longitude']) )         { $plongitude = "Longitude " . $imagemeta['longitude'][0] .' '. $imagemeta['longitude'][1].' '. $imagemeta['longitude'][2]; $is_digital='Y'; }
        else                                                $plongitude = "";
		
		
		if( isset($imagemeta['latitude_ref']) )          $platitude_ref = $imagemeta['latitude_ref'];
        else                                                $platitude_ref = "";
		
		if( isset($imagemeta['longitude_ref']) )          $plongitude_ref = $imagemeta['longitude_ref'];
        else                                                $plongitude_ref = "";
		
		
		
        // prevent code injections
        $pmake = htmlspecialchars($pmake, ENT_QUOTES);
        $pcamera = htmlspecialchars($pcamera, ENT_QUOTES);
        $pfocal_length = htmlspecialchars($pfocal_length, ENT_QUOTES);
        $piso = htmlspecialchars($piso, ENT_QUOTES);
		$pshutter_speed = htmlspecialchars($pshutter_speed, ENT_QUOTES);
		$paperture = htmlspecialchars($paperture, ENT_QUOTES);
		
		$platitude = htmlspecialchars($platitude, ENT_QUOTES);
		$plongitude = htmlspecialchars($plongitude, ENT_QUOTES);
		$platitude_ref = htmlspecialchars($platitude_ref, ENT_QUOTES);
		$plongitude_ref = htmlspecialchars($plongitude_ref, ENT_QUOTES);
		
/*		 
		$aperture          = $imagemeta['aperture'];
		$credit            = $imagemeta['credit'];
		$pcamera           = $imagemeta['camera'];
		$caption           = $imagemeta['caption'];
		$created_timestamp = $imagemeta['created_timestamp'];
		$copyright         = $imagemeta['copyright'];
		$focal_length      = $imagemeta['focal_length'];
		$iso               = $imagemeta['iso'];
		$shutter_speed     = $imagemeta['shutter_speed'];
		$title             = $imagemeta['title'];
*/

		if ($AUPTAP_use_exif_date === 'Y' && !empty($imagemeta['created_timestamp'])
            && is_string($imagemeta['created_timestamp']) && function_exists('wp_timezone')) {
            $exif_date = trim($imagemeta['created_timestamp']);
            $site_timezone = wp_timezone();
            $capture_date = false;
            // EXIF DateTimeOriginal has no timezone in the common case. Interpret
            // that wall-clock time in the site's timezone; honor OffsetTimeOriginal
            // when the camera supplied it.
            $offset = isset($imagemeta['offset_time_original']) ? trim((string) $imagemeta['offset_time_original']) : '';
            if ($offset !== '' && preg_match('/^[+-](?:0[0-9]|1[0-4]):[0-5][0-9]$/', $offset)) {
                $capture_date = DateTimeImmutable::createFromFormat('!Y:m:d H:i:s P', $exif_date . ' ' . $offset);
                if ($capture_date instanceof DateTimeImmutable) { $capture_date = $capture_date->setTimezone($site_timezone); }
            } else {
                $capture_date = DateTimeImmutable::createFromFormat('!Y:m:d H:i:s', $exif_date, $site_timezone);
            }
            $date_errors = DateTimeImmutable::getLastErrors();
            if ($capture_date instanceof DateTimeImmutable
                && ($date_errors === false || ($date_errors['warning_count'] === 0 && $date_errors['error_count'] === 0))) {
                $pic_date = $capture_date->format('Y-m-d H:i:s');
                $pic_date_gmt = $capture_date->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
                $pic_year = $capture_date->format('Y');
                $pic_hour = $capture_date->format('H');
                $pic_day = $capture_date->format('d');
                $pic_month = $capture_date->format('m');
            }
        }
	
	
		$exif_result =  $pmake . ' ' . $pcamera . ' (' . $pfocal_length . ', ' . $piso. ', ' . $pshutter_speed . ', ' . $paperture .') - '.$pcopyright.'';
	
	
	
	 
	
	
	
	
	// prevent code injections
	$AUPTAP_default_text_content = htmlspecialchars($AUPTAP_default_text_content, ENT_QUOTES);
	$AUPTAP_default_title = htmlspecialchars($AUPTAP_default_title, ENT_QUOTES);
	
	$AUPTAP_text_custom_attribute_title = htmlspecialchars($AUPTAP_text_custom_attribute_title, ENT_QUOTES);
	$AUPTAP_text_custom_attribute_alt_text = htmlspecialchars($AUPTAP_text_custom_attribute_alt_text, ENT_QUOTES);
	$AUPTAP_text_custom_attribute_caption = htmlspecialchars($AUPTAP_text_custom_attribute_caption, ENT_QUOTES);
	$AUPTAP_text_custom_attribute_description = htmlspecialchars($AUPTAP_text_custom_attribute_description, ENT_QUOTES);
	
	$this_pic_ratio=AUPTAP_get_image_format_ratio($pic_width,$pic_height);
	
	//Title based on filename has precedence on generated identity
	
	if ($AUPTAP_use_image_name_as_title=='Y') {
		
		$filter_chars = array();	
			
			
			
		 
		 
		 
		 if ($AUPTAP_remove_hyphens_to_title=='Y') { $filter_chars[] = '-';	} // Hyphen 
		 if ($AUPTAP_remove_underscores_to_title=='Y') { $filter_chars[] = '_';	} // Underscores 
		 if ($AUPTAP_remove_fullstop_to_title=='Y') { $filter_chars[] = '.'; }	// Full stop 
		 if ($AUPTAP_remove_commas_to_title=='Y') { $filter_chars[] = ',';	} // Commas 
		 if ($AUPTAP_remove_apostrophe_to_title=='Y') { $filter_chars[] = "'";	} // Apostrophe 
		 if ($AUPTAP_remove_tilde_to_title=='Y') { $filter_chars[] = '~';	} // Tilde 
		 if ($AUPTAP_remove_plus_to_title=='Y') { $filter_chars[] = '+'; }	// Plus
		 if ($AUPTAP_remove_pound_to_title=='Y') { $filter_chars[] = '#'; 	} // Pound 
		 if ($AUPTAP_remove_ampersand_to_title=='Y') { $filter_chars[] = '&'; }	// Ampersand 
		 if ($AUPTAP_remove_round_brackets_to_title=='Y') { $filter_chars[] = '(';	$filter_chars[] = ')'; } // Round brackets  
		 if ($AUPTAP_remove_square_brackets_to_title=='Y') { $filter_chars[] = '['; $filter_chars[] = ']'; }	// Square brackets  	  
		 if ($AUPTAP_remove_curly_brackets_to_title=='Y') { $filter_chars[] = '{';	$filter_chars[] = '}'; } // Curly brackets  
		 
		 
		
		 // Remove characters
		// if ( ! empty( $filter_chars ) ) {
			$image_post_title = str_replace( $filter_chars, ' ', $image_post_title );
		// }
		 
		 //Remove custom filters
		 if (strlen($AUPTAP_remove_custom_filter_to_title) > 0){
			 $custom_filter_list=explode(',',$AUPTAP_remove_custom_filter_to_title);
			 foreach($custom_filter_list as $untrimed_element){
				
						$trimed_element=trim($untrimed_element);
						$image_post_title = str_replace($trimed_element, "", $image_post_title);
			 }
		 }
		 
		 //Remove numbers
		 
		 if ($AUPTAP_remove_numbers_to_title=='Y') { $image_post_title = preg_replace( '/[0-9]+/', '', $image_post_title ); }	// Numbers 
		 
		 
		 // Final cleanup
			$image_post_title = preg_replace( '/\s\s+/', ' ', $image_post_title ); // Replace multiple spaces with a single spaces
			$image_post_title = trim($image_post_title );		// Remove white spaces from both ends
		 
		 	// Add capitalization
	
			switch ($AUPTAP_capitalization) {
			case '2':
				$image_post_title = strtolower($image_post_title);
				break;
			case '3':
				$image_post_title = strtoupper($image_post_title);
				break;
			case '4':
				$image_post_title = ucwords(strtolower($image_post_title));
				break;
			case '5':
				$image_post_title = ucfirst(strtolower($image_post_title));
				break;
			default :	
				
			}
			
		
	}
	else
	{

		$image_post_title=$AUPTAP_default_title;

		// Genarate Title
		
		if ($AUPTAP_generate_title=='Y') {


		// Generate identity in Title

			if (($AUPTAP_generate_title_with_identity=='Y') && ($AUPTAP_use_image_name_as_title=='N') ) {
				
				$firstLetter=$AUPTAP_generate_title_identity_first_letter_in_firstname;
				$minLen=$AUPTAP_generate_title_identity_min_letters_in_firstname;
				$maxLen=$AUPTAP_generate_title_identity_max_letters_in_firstname;
				$popularity=$AUPTAP_generate_title_identity_popularity_of_firstname;
				$popularity_of_lastname=$AUPTAP_generate_title_identity_popularity_of_lastname;
				$maleFemale='0';
				$group_of_people_male_amount=$AUPTAP_generate_title_identity_group_of_people_male_amount;
				$group_of_people_female_amount=$AUPTAP_generate_title_identity_group_of_people_female_amount;
				$res_image_post_title=''; 
				
				if ($AUPTAP_generate_title_identity_based_on_gender=='Y') {
				
					if (empty($AUPTAP_generate_title_identity_male_gender_tags)) 
							$malegender_tags_list=array('');
						else
							$malegender_tags_list=explode(',',$AUPTAP_generate_title_identity_male_gender_tags);
					
					
					if (empty($AUPTAP_generate_title_identity_female_gender_tags)) 
							$femalegender_tags_list=array('');
						else
							$femalegender_tags_list=explode(',',$AUPTAP_generate_title_identity_female_gender_tags);

					if (empty($AUPTAP_generate_title_identity_couple_tags)) 
							$couple_tags_list=array('');
						else
							$couple_tags_list=explode(',',$AUPTAP_generate_title_identity_couple_tags);

					if (empty($AUPTAP_generate_title_identity_child_tags)) 
							$child_tags_list=array('');
						else
							$child_tags_list=explode(',',$AUPTAP_generate_title_identity_child_tags);


					if (empty($AUPTAP_generate_title_identity_group_of_people_tags)) 
							$group_of_people_tags_list=array('');
						else
							$group_of_people_tags_list=explode(',',$AUPTAP_generate_title_identity_group_of_people_tags);
					
					
					if (empty($AUPTAP_default_tags)) 
						$default_image_post_tags_list=array('');
					else
						$default_image_post_tags_list=explode(',',$AUPTAP_default_tags);

					
					//compare each gender tags with default tags of the photo
					
					$maleFemale=AUPTAP_MaleOrFemale($malegender_tags_list,$default_image_post_tags_list,AUPTAP_FIRSTNAME_MALE);
				
					// if no male tag found, try female tag

					if ( trim($maleFemale) == '' ) {

					$maleFemale=AUPTAP_MaleOrFemale($femalegender_tags_list,$default_image_post_tags_list,AUPTAP_FIRSTNAME_FEMALE);
					
					}


					// test if couple
					$IsCouple='';
					$IsCouple=AUPTAP_IsCouple($couple_tags_list,$default_image_post_tags_list);


					// test if child
					$IsChild='';
					$IsChild=AUPTAP_IsChild($child_tags_list,$default_image_post_tags_list);

					// test if group of persons
					$IsGroup='';
					$IsGroup=AUPTAP_IsGroup($group_of_people_tags_list,$default_image_post_tags_list);

					
				}
				
				
				if ($AUPTAP_generate_title_identity_based_on_speech_community=='Y') {
					
					$speechCommunity=$AUPTAP_generate_title_identity_speech_community;
					
				} else {
					
					$speechCommunity='';
				}
				
				
					
				$first_order='';
				$second_order='';
				$third_order='';
				$last_order='';
				
				$winning_order='';
				
				switch($AUPTAP_generate_title_identity_based_on_order_of_automatic_detection) { 

				case 'group-couple-child-individual':
					$first_order='group';
					$second_order='couple';
					$third_order='child';
					$last_order='individual';
					
					if ( ($IsGroup==AUPTAP_IS_GROUP) && ($first_order=='group') ) {
						$winning_order='group';
					} elseif  (($IsCouple==AUPTAP_IS_COUPLE) && ($second_order=='couple') ) {
						$winning_order='couple';
					} elseif ( ($IsChild==AUPTAP_IS_CHILD) && ($third_order=='child') ) {
						$winning_order='child';
					} elseif ( (trim($maleFemale) <> '') && ($last_order=='individual') ) {
						$winning_order='individual';
					}
					
								break; 
				case 'couple-group-child-individual':
					$first_order='couple';
					$second_order='group';
					$third_order='child';
					$last_order='individual';
					
					if ( ($IsCouple==AUPTAP_IS_COUPLE) && ($first_order=='couple') ) {
						$winning_order='couple';
					} elseif ( ($IsGroup==AUPTAP_IS_GROUP) && ($second_order=='group') ) {
						$winning_order='group';
					} elseif ( ($IsChild==AUPTAP_IS_CHILD) && ($third_order=='child') ) {
						$winning_order='child';
					} elseif ( (trim($maleFemale) <> '') && ($last_order=='individual') ) {
						$winning_order='individual';
					}					
					
								break; 
				case 'couple-child-individual-group':
					$first_order='couple';
					$second_order='child';
					$third_order='individual';
					$last_order='group';
					
					if ( ($IsCouple==AUPTAP_IS_COUPLE) && ($first_order=='couple') ) {
						$winning_order='couple';
					} elseif ( ($IsChild==AUPTAP_IS_CHILD) && ($second_order=='child') ) {
						$winning_order='child';
					} elseif ( (trim($maleFemale) <> '') && ($third_order=='individual') ) {
						$winning_order='individual';
					} elseif ( ($IsGroup==AUPTAP_IS_GROUP) && ($last_order=='group') ) {
						$winning_order='group';
					}

								break; 
				case 'group-child-individual-couple':
					$first_order='group';
					$second_order='child';
					$third_order='individual';
					$last_order='couple';
					
					if ( ($IsGroup==AUPTAP_IS_GROUP) && ($first_order=='group') ) {
						$winning_order='group';
					} elseif ( ($IsChild==AUPTAP_IS_CHILD) && ($second_order=='child') ) {
						$winning_order='child';
					} elseif ( (trim($maleFemale) <> '') && ($third_order=='individual') ) {
						$winning_order='individual';
					} elseif ( ($IsCouple==AUPTAP_IS_COUPLE) && ($last_order=='couple') ) {
						$winning_order='couple';
					}
					
					
					
					
								break; 
				case 'child-individual-group-couple':
					$first_order='child';
					$second_order='individual';
					$third_order='group';
					$last_order='couple';
					
					if ( ($IsChild==AUPTAP_IS_CHILD) && ($first_order=='child') ) {
						$winning_order='child';
					} elseif ( (trim($maleFemale) <> '') && ($second_order=='individual') ) {
						$winning_order='individual';
					} elseif ( ($IsGroup==AUPTAP_IS_GROUP) && ($third_order=='group') ) {
						$winning_order='group';
					} elseif ( ($IsCouple==AUPTAP_IS_COUPLE) && ($last_order=='couple') ) {
						$winning_order='couple';
					}
					
					

								break; 
				case 'child-individual-couple-group':
					$first_order='child';
					$second_order='individual';
					$third_order='couple';
					$last_order='group';
					
					if ( ($IsChild==AUPTAP_IS_CHILD) && ($first_order=='child') ) {
						$winning_order='child';
					} elseif ( (trim($maleFemale) <> '') && ($second_order=='individual') ) {
						$winning_order='individual';
					} elseif ( ($IsCouple==AUPTAP_IS_COUPLE) && ($third_order=='couple') ) {
						$winning_order='couple';
					} elseif ( ($IsGroup==AUPTAP_IS_GROUP) && ($last_order=='group') ) {
						$winning_order='group';
					}
					
					
					
								break; 
				default:			
					$first_order='group';
					$second_order='couple';
					$third_order='child';
					$last_order='individual';
					
					if ( ($IsGroup==AUPTAP_IS_GROUP) && ($first_order=='group') ) {
						$winning_order='group';
					} elseif ( ($IsCouple==AUPTAP_IS_COUPLE) && ($second_order=='couple') ) {
						$winning_order='couple';
					} elseif ( ($IsChild==AUPTAP_IS_CHILD) && ($third_order=='child') ) {
						$winning_order='child';
					} elseif ( (trim($maleFemale) <> '') && ($last_order=='individual')  ) {
						$winning_order='individual';
					}
					
				}
				
				if ( ($IsCouple==AUPTAP_IS_COUPLE) && ($winning_order=='couple') ) {// Generate one Male&Woman First Name 
				
					if ($AUPTAP_generate_title_identity_gender_of_couple=='heterosexual') {
						
					// Generate Male First Name
					$res_firstname=AUPTAP_getRandomFirstName(AUPTAP_FIRSTNAME_MALE,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
					$res_image_post_title=$res_firstname;

					// Generate Woman First Name
					$res_firstname=AUPTAP_getRandomFirstName(AUPTAP_FIRSTNAME_FEMALE,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
					$res_image_post_title.=' & '.$res_firstname;

					} elseif ($AUPTAP_generate_title_identity_gender_of_couple=='gay') {
					
					// Generate 1st Male First Name
					$res_firstname=AUPTAP_getRandomFirstName(AUPTAP_FIRSTNAME_MALE,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
					$res_image_post_title=$res_firstname;

					// Generate 2nd Male First Name
					$res_firstname=AUPTAP_getRandomFirstName(AUPTAP_FIRSTNAME_MALE,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
					$res_image_post_title.=' & '.$res_firstname;
					
					} else {
						
					// Generate 1st Woman First Name
					$res_firstname=AUPTAP_getRandomFirstName(AUPTAP_FIRSTNAME_FEMALE,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
					$res_image_post_title=$res_firstname;

					// Generate 2nd Woman First Name
					$res_firstname=AUPTAP_getRandomFirstName(AUPTAP_FIRSTNAME_FEMALE,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
					$res_image_post_title.=' & '.$res_firstname;
					
					}
					
					
					
				}
				elseif ( ($IsChild==AUPTAP_IS_CHILD) && ($winning_order=='child') ) {// Generate Boy or Girl First Name
				
					if ($AUPTAP_generate_title_identity_gender_of_child=='boy') {
						
					// Generate Male First Name
					$res_firstname=AUPTAP_getRandomFirstName(AUPTAP_FIRSTNAME_MALE,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
					
					if (!empty($AUPTAP_generate_title_identity_child_male_front_text)) { $res_image_post_title=$AUPTAP_generate_title_identity_child_male_front_text.' '; }
					$res_image_post_title.=$res_firstname;
					if (!empty($AUPTAP_generate_title_identity_child_male_post_text)) { $res_image_post_title.=' '.$AUPTAP_generate_title_identity_child_male_post_text; }

					
					}
					else {

					// Generate Woman First Name 
					$res_firstname=AUPTAP_getRandomFirstName(AUPTAP_FIRSTNAME_FEMALE,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
					if (!empty($AUPTAP_generate_title_identity_child_female_front_text)) { $res_image_post_title=$AUPTAP_generate_title_identity_child_female_front_text.' '; }
					$res_image_post_title.=$res_firstname;
					if (!empty($AUPTAP_generate_title_identity_child_female_post_text)) { $res_image_post_title.=' '.$AUPTAP_generate_title_identity_child_female_post_text; }
					
					}
				
				}
				
				elseif ( ($IsGroup==AUPTAP_IS_GROUP) && ($winning_order=='group') ) {// Generate group of persons
				
					$counter_male=1;
					$counter_female=1;
					$res_firstname='';
					
					if ( $group_of_people_male_amount > 0 ) {
						
						while ($counter_male <= $group_of_people_male_amount ) 
						{
							
							if ($counter_male==1) {
							// Generate Male First Name
							$res_firstname=AUPTAP_getRandomFirstName(AUPTAP_FIRSTNAME_MALE,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
							} else {
								// Generate Male First Name
							$res_firstname.=' & '.AUPTAP_getRandomFirstName(AUPTAP_FIRSTNAME_MALE,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
							}

							$counter_male++;
						}
						
						
						
					}
				
					if ( $group_of_people_female_amount > 0 ) {
						
						if ( $group_of_people_male_amount > 0 ) { $liaise_people=' & ';} else { $liaise_people='';}
						
						
						
						while ($counter_female <= $group_of_people_female_amount ) 
						{
							
							if ($counter_female==1) {
							// Generate Female First Name
							$res_firstname.=$liaise_people.AUPTAP_getRandomFirstName(AUPTAP_FIRSTNAME_FEMALE,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
							} else {
								// Generate Female First Name
							$res_firstname.=' & '.AUPTAP_getRandomFirstName(AUPTAP_FIRSTNAME_FEMALE,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
							}

							$counter_female++;
						}
						
						
						
					}
				
					$res_image_post_title=$res_firstname;
					
				
				} elseif ($winning_order=='individual') {
				
					// Generate First Name
					$res_firstname=AUPTAP_getRandomFirstName($maleFemale,$speechCommunity,$firstLetter,$minLen,$maxLen,$popularity);
					$res_image_post_title='';
					$res_image_post_title.=$res_firstname;
					
					if ($AUPTAP_generate_title_identity_with_lastname=='Y') { // Generate Last Name
						
						$firstLetter=$AUPTAP_generate_title_identity_first_letter_in_lastname;
						$minLen=$AUPTAP_generate_title_identity_min_letters_in_lastname;
						$maxLen=$AUPTAP_generate_title_identity_max_letters_in_lastname;

						$res_familyname=AUPTAP_getRandomLastName($speechCommunity,$firstLetter,$minLen,$maxLen,$popularity_of_lastname);
						$res_image_post_title.=' '.$res_familyname;
					}
				
				}
				
				$image_post_title=''.$res_image_post_title.'';
			}
		}
	}
	



	
	
	if ($AUPTAP_use_href=='Y')	 
	{
		
		$image_alt='';
		if ($AUPTAP_add_alt_from_image_to_alt=='Y')
		{
			$image_alt='';
			
			// Meta details: Alt, Caption and Image title
			$post_thumbnail_id = get_post_thumbnail_id($attachId);
			$alt_from_attached_img  = get_post_meta($post_thumbnail_id,'_wp_attachment_image_alt', true); 

			$image_alt=$alt_from_attached_img;
		}
		else {
			if ($AUPTAP_add_title_to_alt=='Y')
			 $image_alt=$image_post_title;
			else
			 $image_alt='';	
		}

		if ($AUPTAP_add_image_title_to_post_html=='Y')
		 $image_image_title_to_post_html=$image_post_title;
		else
		 $image_image_title_to_post_html='';	


		
		// Escape values for their HTML context and emit a valid paired anchor.
		$image_url = esc_url($image[0]);
		$image_class = esc_attr($AUPTAP_default_href_class);
		$image_title_attr = esc_attr($image_image_title_to_post_html);
		$image_alt_attr = esc_attr($image_alt);
		$image_tag = '<a href="' . $image_url . '" class="' . $image_class . '"><img src="' . $image_url . '" title="' . $image_title_attr . '" alt="' . $image_alt_attr . '" width="' . absint($pic_width) . '" height="' . absint($pic_height) . '" class="alignleft size-full wp-image-' . absint($attachId) . '" /></a>';
		
		if ($AUPTAP_add_exif_to_default_content=='Y')
		{
			if  ( strlen($exif_result)>6) 
				{
					$image_tag .= '<div class="auxtap-exif-details" style="clear:both;display:block;padding-top:10px;margin:10px 0 16px;"><p><strong>Photo details:</strong> ' . esc_html(trim($exif_result)) . '</p></div>';
				}
		
		}
		
		$image_tag = $image_tag . wp_kses_post($AUPTAP_default_text_content);
	} 
	else	
      $image_tag = '<p><img src="' . esc_url($image[0]) . '" alt="" /></p>' . wp_kses_post($AUPTAP_default_text_content);

  
	// Add GPS Location
	
	if ($AUPTAP_use_exif_gps=='Y')	 
	{
	
		
	
		$gpsLocation = AUPTAP_read_gps_location($pics_path_and_filename);            
		if ($gpsLocation !== false) {
			$gpsInfo  = 'GPS Lat : ' . esc_html((string) (float) $gpsLocation['lat']) . '<br />';
			$gpsInfo  = $gpsInfo . 'GPS Lon : ' . esc_html((string) (float) $gpsLocation['lng']) . '<br />';
			$image_tag = $image_tag . $gpsInfo;
		} 
		
		
		if ( ($AUPTAP_use_gps_google_maps=='Y') && !empty($AUPTAP_default_google_maps_api_key) ) {
            if($gpsLocation !== false){
                // See: https://www.w3schools.com/graphics/google_maps_basic.asp
                $result = '<div class="AUPTAP-google-map" data-lat="' . esc_attr((string) (float) $gpsLocation['lat']) . '" data-lng="' . esc_attr((string) (float) $gpsLocation['lng']) . '" style="width:500px;height:380px"></div>';
				 
				 
				 $image_tag = $image_tag . $result;
				 
            }
        }
		
		
		
		
		
		
		
		
		
		
		
		
		
		
		
		
		
		
		
		
		
	}
	
	
	
	// Add status
	
	switch ($AUPTAP_status) {
    case '1':
        $post_status='publish';
        break;
    case '2':
        $post_status='pending';
        break;
    case '3':
        $post_status='draft';
        break;
	default :	
		$post_status='publish';	
	}
	
    $postData = array(
        'post_title' => $image_post_title,
		'post_date' => $pic_date,
        'post_date_gmt' => $pic_date_gmt,
        'post_type' => 'post',
        'post_content' => $image_tag,
    //  'post_content' => $image_tag . $attachment->post_title, 
        'post_category' => array('0'),
		'post_author'   => $AUPTAP_authors,
        'post_status' => $post_status

    );

    $post_id = wp_insert_post($postData, true);

    if (is_wp_error($post_id) || !$post_id) {
        AUPTAP_upload_release_lock($attachId, $upload_lock_token);
        return;
    }

    $GLOBALS['AUPTAP_TAG_COLLECTION_CONTEXT'] = (int) $post_id;
    $GLOBALS['AUPTAP_TAG_COLLECTION_CANDIDATES'] = array();
    $GLOBALS['AUPTAP_TAG_COLLECTION_TECHNICAL'] = array();
    delete_post_meta($attachId, '_auxtap_auto_tag_candidates');
    delete_post_meta($attachId, '_auxtap_auto_technical_tag_candidates');
    delete_post_meta($attachId, '_auxtap_auto_generated_tag_names');
    update_post_meta($attachId, '_auxtap_generated_post_id', (int) $post_id);
    $stored_generated_post_id = (int) get_post_meta($attachId, '_auxtap_generated_post_id', true);
    if ($stored_generated_post_id !== (int) $post_id) {
        // Do not leave an untracked generated post that could be duplicated on retry.
        wp_delete_post((int) $post_id, true);
        unset($GLOBALS['AUPTAP_TAG_COLLECTION_CONTEXT'], $GLOBALS['AUPTAP_TAG_COLLECTION_CANDIDATES'], $GLOBALS['AUPTAP_TAG_COLLECTION_TECHNICAL']);
        AUPTAP_upload_release_lock($attachId, $upload_lock_token);
        return;
    }
    update_post_meta($attachId, '_auxtap_ai_initial_post_title', (string) $image_post_title);

    // attach media to post
    wp_update_post(array(
        'ID' => $attachId,
        'post_parent' => $post_id
    ));

   
    	// Add thumbnail
	
    set_post_thumbnail($post_id, $attachId);
			
		
   
   
   // Add exif tags
	
	if ($AUPTAP_use_exif_camera_in_tags=='Y') { 
		if ($AUPTAP_use_exif_focal_in_tags=='Y') {
			$image_post_tags=array($pmake,$pcamera,$pfocal_length);
		}
		else 
		{
			$image_post_tags=array($pmake,$pcamera);
		}			
	}
	else 
	 $image_post_tags=array('');


	
    AUPTAP_AddTags($post_id, $image_post_tags);
	

	
	
	// add colors or bw tags
	
	
	
	if ($AUPTAP_use_autodetect_colors_from_exif=='Y') {
		
		if (strcasecmp($photo_is_in_colors, "Y")==0)
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_colors_tags);
			AUPTAP_AddCategories($post_id,$AUPTAP_default_colors_categories);
			
			
			if ($AUPTAP_use_autodetect_dominant_color=='Y') {

			
			// Get Dominant Colors
			$AUPTAP_DominantColor = AUPTAP_dominant_color($pics_path_and_filename);
			//AUPTAP_AddTags($post_id,"CouleurAfterDominantColor");
			
			$AUPTAP_colors_tag_name="";
			if ($AUPTAP_DominantColor !== false) {
				$AUPTAP_colors_tag_name=AUPTAP_NameTheClosestColor($AUPTAP_DominantColor,2);
				AUPTAP_AddTechnicalTags($post_id,$AUPTAP_colors_tag_name);
			}
			//AUPTAP_AddTags($post_id,"CouleurAfterDominantColorTag==>".$AUPTAP_DominantColor." ==>".$AUPTAP_colors_tag_name);


			}


			if ($AUPTAP_use_autodetect_palette_colors=='Y') {

				if ( $AUPTAP_use_autodetect_number_of_colors > 1)
				{
					$AUPTAP_palette = AUPTAP_colorPalette($pics_path_and_filename, $AUPTAP_use_autodetect_number_of_colors, 15);
				} else { 
					$AUPTAP_palette = AUPTAP_colorPalette($pics_path_and_filename, 5, 15);
				}	
				//AUPTAP_AddTags($post_id,"CouleurAfterColorPalette");
				
				
				
				
				if (is_array($AUPTAP_palette)) foreach($AUPTAP_palette as $AUPTAP_SingleDominantColors) 
				{ 
				   $AUPTAP_colors_tag_name="";	
				   $AUPTAP_colors_tag_name=AUPTAP_NameTheClosestColor($AUPTAP_SingleDominantColors,3);
				   AUPTAP_AddTechnicalTags($post_id,$AUPTAP_colors_tag_name);
				  // AUPTAP_AddTags($post_id,"CouleurAfterPaletteColorTag==>".$AUPTAP_SingleDominantColors." ==>".$AUPTAP_colors_tag_name);
				} 

			}
		
				
			
		}
		else {
			AUPTAP_AddTags($post_id,$AUPTAP_default_bw_tags);
			AUPTAP_AddCategories($post_id,$AUPTAP_default_bw_categories);	
		}
		
		
	}
	
	
	
	if ($is_digital=='N') {

			AUPTAP_AddTags($post_id,$AUPTAP_default_analog_tags);
			AUPTAP_AddCategories($post_id,$AUPTAP_default_analog_categories);
		

		if ($AUPTAP_use_autodetect_colors_from_exif=='Y') {
			
			if (strcasecmp($photo_is_in_colors, "Y")==0)
			{
				AUPTAP_AddTags($post_id,$AUPTAP_default_analog_colors_tags);
				AUPTAP_AddCategories($post_id,$AUPTAP_default_analog_colors_categories);
			}
			else {
							
				AUPTAP_AddTags($post_id,$AUPTAP_default_analog_bw_tags);
				AUPTAP_AddCategories($post_id,$AUPTAP_default_analog_bw_categories);
			}
			
			
		}

	}
	
	
	
		// Add year of post or photo as a tag

	if ($AUPTAP_use_year_from_date=='Y') 
	 $image_post_tags=array($pic_year);
	else 
	 $image_post_tags=array('');
	
	// Add new tags
	
    AUPTAP_AddTags($post_id, $image_post_tags);



	

	// now add tags and categories based on filename

	$AUPTAP_filename_keyword_tag_var = get_option('AUPTAP_filename_keyword_tag_var');
	
	extract($AUPTAP_filename_keyword_tag_var);
	
	
	for ($row = 1; $row <= $AUPTAP_settings['AUPTAP_filename_keyword_default_group_number'] ; $row++)
						{
							$fkht="AUPTAP_fk_head_text".$row;
							$fktt="AUPTAP_fk_tag_text".$row;
							$fkct="AUPTAP_fk_cat_text".$row;
							
							$filename_keyword=$AUPTAP_filename_keyword_tag_var[$fkht];
							
							$image_post_tags=$AUPTAP_filename_keyword_tag_var[$fktt];
							$image_post_categories=$AUPTAP_filename_keyword_tag_var[$fkct];
							
							if (!empty($filename_keyword)) {
								if (strpos($pics_path_and_filename, $filename_keyword) !== false) {
								
									AUPTAP_AddTags($post_id,$image_post_tags);
									AUPTAP_AddCategories($post_id,$image_post_categories);
								}
							}
						}				
	
	
	
	

	
	
	// Add long exposure tags & categories if autodetect is selected

	if ( ($AUPTAP_use_long_exposure_from_exif=='Y') && !empty($imagemeta['shutter_speed']) ){
		
		$local_apex    = AUPTAP_exif_get_float($imagemeta['shutter_speed']); 
		$local_shutter_value = pow(2, -$local_apex); 

		$image_post_tags=array('');
		$image_post_categories=array('');

		// Add new tags & categories associted with long exposure

		
		if ($local_shutter_value >= 1) {
											
			if (empty($AUPTAP_default_long_exposure_tags)) 
				$image_post_tags=array('');
			else
			{   
				$image_post_tags=explode(',',$AUPTAP_default_long_exposure_tags,0);
				AUPTAP_AddTags($post_id, $image_post_tags);
			}

			
			if (empty($AUPTAP_default_long_exposure_categories)) 
				$image_post_categories=array('');
			else
			{
				$image_post_categories=$AUPTAP_default_long_exposure_categories;
				$image_post_categories_id=array('');
				$image_post_categories_id=AUPTAP_get_list_of_catID($image_post_categories);
				wp_set_post_terms( $post_id, $image_post_categories_id, 'category',true );
			}
			
		}	

	}	
	else 
	{ $image_post_tags=array(''); $image_post_categories=array(''); }
	

		// Add default tags & categories
	
	
	AUPTAP_AddTags($post_id,$AUPTAP_default_tags);
	AUPTAP_AddCategories($post_id,$AUPTAP_default_categories);



	
	// Photo ratio
	
	if ( ($pic_width > 0) && ( $pic_height > 0 ) ) 
	{
		
		
		$is_medium_format='N';
		
		
		if ( ( $this_pic_ratio >= $ratio_XPAN ) && ( $this_pic_ratio <= ($ratio_XPAN+0.05) ) )
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_XPAN_tags);
			AUPTAP_AddCategories($post_id,$AUPTAP_default_XPAN_categories);
		
			if ($is_digital=='N') { $is_medium_format='Y'; }
			
		}
		elseif ( ( $this_pic_ratio >= $ratio_6x5 ) && ( $this_pic_ratio <= ($ratio_6x5+0.1) ) )
		{
			
			AUPTAP_AddTags($post_id,$AUPTAP_default_6x5_tags);
			AUPTAP_AddCategories($post_id,$AUPTAP_default_6x5_categories);
			
			if ($is_digital=='N') { $is_medium_format='Y'; }
			
		}	
		elseif ( ( $this_pic_ratio >= $ratio_6x7 ) && ( $this_pic_ratio <= ($ratio_6x7+0.1) ) )
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_6x7_tags);
			AUPTAP_AddCategories($post_id,$AUPTAP_default_6x7_categories);
			
			if ($is_digital=='N') { $is_medium_format='Y'; }
			
		}	
		elseif ( ( $this_pic_ratio >= $ratio_6x17 ) && ( $this_pic_ratio <= ($ratio_6x17+0.1) ) )
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_6x17_tags);
			AUPTAP_AddCategories($post_id,$AUPTAP_default_6x17_categories);
			
			if ($is_digital=='N') { $is_medium_format='Y'; }
			
			
		}
		elseif ( ( $this_pic_ratio >= $ratio_24x36 ) && ( $this_pic_ratio <= ($ratio_24x36+0.1) ) )
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_24x36_tags);
			AUPTAP_AddCategories($post_id,$AUPTAP_default_24x36_categories);
		}
		else 
		{
			
		}			
		
		
	
		
	
	
	
	
	
	
		// Photo is a square, so add tags related to a square
		if ( ($pic_width == $pic_height) && ($pic_width > 0) && ( $pic_height > 0 ) ) 
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_square_tags);
			AUPTAP_AddCategories($post_id,$AUPTAP_default_square_categories);
			
			if ($is_digital=='N') { $is_medium_format='Y'; }
			
		}
		
		// Photo is a portrait, so add tags related to a square
		if ( ($pic_width < $pic_height) && ($pic_width > 0) && ( $pic_height > 0 ) ) 
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_portrait_tags);
			
		}
		
		
		
		
		// Photo is a landscape, so add tags related to a square
		if ( ($pic_width > $pic_height) && ($pic_width > 0) && ( $pic_height > 0 ) ) 
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_landscape_tags);
		}
	
	
		if ($is_medium_format=='Y') { // add medium format tags  & categories
			
			AUPTAP_AddTags($post_id,$AUPTAP_default_analog_medium_format_tags);
			AUPTAP_AddCategories($post_id,$AUPTAP_default_analog_medium_format_categories);
			
		}
		
	
	
	}
	
	
	
	
	if ($AUPTAP_use_daynight_from_date == 'Y') {
	
	
	
		// Photo is shot in winter, so add tags related to winter
		if ( ( ($pic_month == 12) && ($pic_day > 20) ) || ($pic_month == 1 ) || ($pic_month == 2 ) || ( ( $pic_month == 3 ) && ($pic_day < 21) ) ) 
		{
		
			// Photo is shot in the morning, so add tags related to morning
			if ( ($pic_hour > 6 ) && ($pic_hour < 12 )  ) 
			{
				AUPTAP_AddTags($post_id,$AUPTAP_default_morning_tags);
			}
			
			// Photo is shot in the afternoon, so add tags related to afternoon
			if ( ($pic_hour >= 12 ) && ($pic_hour < 18 )  ) 
			{
				AUPTAP_AddTags($post_id,$AUPTAP_default_afternoon_tags);
			}
			
			// Photo is shot in the night, so add tags related to night
			if ( ($pic_hour >= 18 ) || ($pic_hour < 6 ) ) 
			{
				AUPTAP_AddTags($post_id,$AUPTAP_default_night_tags);
			}
		
		
		
		} else { //Photo is not shot in winter
			

			// Photo is shot in the morning, so add tags related to morning
			if ( ($pic_hour > 5 ) && ($pic_hour < 12 )  ) 
			{
				AUPTAP_AddTags($post_id,$AUPTAP_default_morning_tags);
			}
			
			// Photo is shot in the afternoon, so add tags related to afternoon
			if ( ($pic_hour >= 12 ) && ($pic_hour < 21 )  ) 
			{
				AUPTAP_AddTags($post_id,$AUPTAP_default_afternoon_tags);
			}
			
			// Photo is shot in the night, so add tags related to night
			if ( ($pic_hour >= 21 ) || ($pic_hour < 5 ) ) 
			{
				AUPTAP_AddTags($post_id,$AUPTAP_default_night_tags);
			}
			
			
		}
	
	
	
	}
	
	
	if ($AUPTAP_use_season_from_date == 'Y') {
	
		// Photo is shot in spring, so add tags related to spring
		if ( ( ($pic_month == 3) && ($pic_day > 20) ) || ($pic_month == 4 ) || ($pic_month == 5 ) || ( ( $pic_month == 6 ) && ($pic_day < 21) ) ) 
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_spring_tags);
		}
		
		// Photo is shot in summer, so add tags related to summer
		if ( ( ($pic_month == 6) && ($pic_day > 20) ) || ($pic_month == 7 ) || ($pic_month == 8 ) || ( ( $pic_month == 9 ) && ($pic_day < 21) ) ) 
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_summer_tags);
		}
		
		// Photo is shot in autumn, so add tags related to autumn
		if ( ( ($pic_month == 9) && ($pic_day > 20) ) || ($pic_month == 10 ) || ($pic_month == 11 ) || ( ( $pic_month == 12 ) && ($pic_day < 21) ) ) 
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_autumn_tags);
		}
		
		// Photo is shot in winter, so add tags related to winter
		if ( ( ($pic_month == 12) && ($pic_day > 20) ) || ($pic_month == 1 ) || ($pic_month == 2 ) || ( ( $pic_month == 3 ) && ($pic_day < 21) ) ) 
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_winter_tags);
		}
		
		
	
	
	}
	
	
	// Lense is Ultra Wide Angle ( 1mm to 20mm )
		if ( ($nfocal_length > 0 ) && ($nfocal_length <= 20 ) ) 
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_ultra_wide_angle_tags);
		}
	
	// Lense is Wide Angle ( 21mm to 49mm )
		if ( ($nfocal_length > 20 ) && ($nfocal_length < 50 ) ) 
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_wide_angle_tags);
		}

	// Lense is Standard ( 50 to 100 mm )
		if ( ($nfocal_length >=50 ) && ($nfocal_length <= 100 ) ) 
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_standard_tags);
		}
		
	// Lense is Telephoto ( 101 to 300 mm )
		if ( ($nfocal_length > 100 ) && ($nfocal_length <= 300 ) ) 
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_telephoto_tags);
		}
	
	// Lense is Super Telephoto ( 300 to 1200 mm )
		if ( ($nfocal_length > 300 ) && ($nfocal_length <= 1200 ) ) 
		{
			AUPTAP_AddTags($post_id,$AUPTAP_default_super_telephoto_tags);
		}
	
	
	
	// Complete image title, Alt-text, Caption & description settings
	
	
			
			
			// Start from the attachment's current metadata. If a legacy or invalid
			// setting has no matching switch case, preserve the existing value
			// rather than passing an undefined/null value to wp_update_post().
			$attached_image_post_title = (string) ($attachment->post_title ?? $original_post_title);
			$attached_image_post_excerpt = (string) ($attachment->post_excerpt ?? '');
			$attached_image_post_content = (string) ($attachment->post_content ?? '');
			$attached_image_alt_text = (string) get_post_meta($attachId, '_wp_attachment_image_alt', true);

			switch ($AUPTAP_image_title_settings) { // Image Title
			case '1':
				$attached_image_post_title = $original_post_title;
				break;
			case '2':
				$attached_image_post_title = $image_post_title;
				break;
			case '4':
				$attached_image_post_title = AUPTAP_decode_custom_attribute( 'title', $AUPTAP_text_custom_attribute_title, $attachId, $post_id);
				break;
			default :	
				
			}
			
			switch ($AUPTAP_image_caption_settings) { // Image Caption
			case '1':
				$attached_image_post_excerpt = $original_post_title;
				break;
			case '2':
				$attached_image_post_excerpt = $image_post_title;
				break;
			case '4':
				$attached_image_post_excerpt = AUPTAP_decode_custom_attribute( 'caption', $AUPTAP_text_custom_attribute_caption, $attachId, $post_id);
				break;
			default :	
				
			}

            // Remember the exact caption generated by AUPTAP. If the AI later
            // replaces the article title, the caption can be refreshed safely
            // without overwriting a caption edited manually by the user.
            if ((string) $AUPTAP_image_caption_settings === '4'
                && stripos((string) $AUPTAP_text_custom_attribute_caption, '%posttitle%') !== false) {
                update_post_meta($attachId, '_auxtap_generated_caption_template', (string) $AUPTAP_text_custom_attribute_caption);
                update_post_meta($attachId, '_auxtap_generated_caption_value', (string) $attached_image_post_excerpt);
            }
			
			switch ($AUPTAP_image_description_settings) { // Image Description
			case '1':
				$attached_image_post_content = $original_post_title;
				break;
			case '2':
				$attached_image_post_content = $image_post_title;
				break;
			case '4':
				$attached_image_post_content = AUPTAP_decode_custom_attribute( 'description', $AUPTAP_text_custom_attribute_description, $attachId, $post_id);
				break;
			default :	
				
			}
			
			switch ($AUPTAP_image_alt_text_settings) { // Image Alt Text
			case '1':
				$attached_image_alt_text = $original_post_title;
				break;
			case '2':
				$attached_image_alt_text = $image_post_title;
				break;
			case '4':
				$attached_image_alt_text = AUPTAP_decode_custom_attribute( 'alt_text', $AUPTAP_text_custom_attribute_alt_text, $attachId, $post_id);
				break;
			default :	
				
			}
			
			
			
			
			  // attach media to post
			wp_update_post(array(
				'ID' => $attachId,
				'post_parent' => $post_id,
				'post_title' => $attached_image_post_title,
				'post_excerpt' => $attached_image_post_excerpt,
				'post_content' => $attached_image_post_content
			));
			
			update_post_meta( $attachId, '_wp_attachment_image_alt', $attached_image_alt_text ); // Image Alt Text
	
	
	
	
	
	
	
	
	
	
	
	
	// Add format
	
	switch ($AUPTAP_format) {
    case '1':
        $post_format='standard';
        break;
    case '2':
        $post_format='aside';
        break;
    case '3':
        $post_format='gallery';
        break;
    case '4':
        $post_format='link';
        break;
    case '5':
        $post_format='image';
        break;
    case '6':
        $post_format='quote';
        break;
    case '7':
        $post_format='status';
        break;
    case '8':
        $post_format='video';
        break;
    case '9':
        $post_format='audio';
        break;
    case '10':
        $post_format='chat';
        break;
	default :	
	 $post_format='image';
 	}
	
	
	set_post_format( $post_id, $post_format );

    // Enforce one global policy across EXIF, digital/analog, filename and
    // other legacy automatic tag sources. AI candidates are merged later.
    if (function_exists('AUPTAP_auto_tags_finalize')) {
        AUPTAP_auto_tags_finalize($attachId, $post_id, (array) ($GLOBALS['AUPTAP_TAG_COLLECTION_CANDIDATES'] ?? array()), false);
    }
    unset($GLOBALS['AUPTAP_TAG_COLLECTION_CONTEXT'], $GLOBALS['AUPTAP_TAG_COLLECTION_CANDIDATES'], $GLOBALS['AUPTAP_TAG_COLLECTION_TECHNICAL']);

    // Hold the lock through attachment updates, metadata, tags and post format.
    AUPTAP_upload_release_lock($attachId, $upload_lock_token);
	


}	

    return $attachId;
}


?>
