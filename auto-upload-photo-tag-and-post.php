<?php
/**
 * @package PixToArticle
 * @version 2.4.1
 */
/*
Plugin Name: PixToArticle – Easy Photo To Post As Article With Metadata
Description: Turn uploaded photos into WordPress articles with EXIF metadata, smart tags, local image analysis and optional AI assistance.
Author: Laurent Dufour
Version: 2.4.1
Author URI: https://www.laurentdufour.net/
Text Domain: pixtoarticle
Domain Path: /languages
Requires at least: 6.0
Requires PHP: 7.4
License: GPLv2
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
*/

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/*
 * PixToArticle is free software: you can redistribute it
 * and/or modify it under the terms of the GNU General Public License as
 * published by the Free Software Foundation, version 2 of the License.
 *
 * This plugin is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or
 * FITNESS FOR A PARTICULAR PURPOSE. See the GNU General Public License for
 * more details.
 *
 * You should have received a copy of the GNU General Public License along
 * with this plugin. If not, see https://www.gnu.org/licenses/old-licenses/gpl-2.0.html.
 */

define( 'AUPTAP_VERSION', '2.4.1');
define( 'AUPTAP_KEYWORDS_COLS', '200');

/** Return a French label for legacy admin screens while preserving English fallback. */
if (!function_exists('AUPTAP_admin_legacy_label')) {
    function AUPTAP_admin_legacy_label($english, $french) {
        $locale = function_exists('determine_locale') ? determine_locale() : get_locale();
        if ($locale === 'fr_FR' || get_user_locale() === 'fr_FR' || get_locale() === 'fr_FR') {
            return $french;
        }
        return $english;
    }
}



// WordPress 4.6+ automatically loads translations for plugins hosted on WordPress.org.

// French admin UI compatibility layer for legacy hard-coded markup.
// Translate the rendered DOM on selected screens; never keep a PHP output buffer
// open across WordPress hooks or shutdown.
function AUPTAP_enqueue_french_legacy_translation( $hook_suffix ) {
    if ( ! is_admin() ) { return; }
    $screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
    $screen_id = ( $screen && isset( $screen->id ) ) ? (string) $screen->id : '';
    $is_plugin_settings = false !== strpos( $screen_id, 'settings_page_pixtoarticle' );
    $is_attachment_editor = $screen && isset( $screen->base, $screen->post_type )
        && 'post' === $screen->base && 'attachment' === $screen->post_type;
    $is_plugins_list = 'plugins.php' === $hook_suffix;
    if ( ! $is_plugin_settings && ! $is_attachment_editor && ! $is_plugins_list ) { return; }
    if ( function_exists( 'determine_locale' ) ) {
        $locale = determine_locale();
    } else {
        $locale = get_locale();
    }
    if ( 'fr_FR' !== $locale && 'fr_FR' !== get_user_locale() && 'fr_FR' !== get_locale() ) { return; }
    $map_file = __DIR__ . '/languages/auxtap-fr_FR-map.json';
    if ( ! is_readable( $map_file ) ) { return; }
    $map = json_decode( file_get_contents( $map_file ), true );
    if ( ! is_array( $map ) || empty( $map ) ) { return; }
    wp_enqueue_script(
        'pixtoarticle-legacy-admin-translation',
        plugins_url( 'assets/js/admin-translation.js', __FILE__ ),
        array(),
        AUPTAP_VERSION,
        true
    );
    wp_add_inline_script(
        'pixtoarticle-legacy-admin-translation',
        'window.PixToArticleLegacyTranslationMap = ' . wp_json_encode( $map ) . ';',
        'before'
    );
}
add_action( 'admin_enqueue_scripts', 'AUPTAP_enqueue_french_legacy_translation', 20 );

## =========================================================================
## ### BASIC DECLARATIONS
## =========================================================================

global $wpdb; //variables used in activation/uninstall functions HAVE TO be declared as global in order to work - see http://codex.wordpress.org/Function_Reference/register_activation_hook#A_Note_on_Variable_Scope

$AUPTAP_settings = get_option('auto_upload_photo_tag_and_post');

$AUPTAP_plugin_url = WP_PLUGIN_URL . "/" . basename(dirname(__FILE__)) . "/";
$AUPTAP_plugin_dir = WP_PLUGIN_DIR . "/" . basename(dirname(__FILE__)) . "/";
$AUPTAP_plugin_basename = plugin_basename(__FILE__); //auto-upload-photo-tag-and-post/auto-upload-photo-tag-and-post.php

$AUPTAP_message_html_prefix_updated = '<div id="message" class="updated"><p>';
$AUPTAP_message_html_prefix_error = '<div id="message" class="error"><p>';
$AUPTAP_message_html_prefix_warning = '<div id="message" class="updated warning"><p>';
$AUPTAP_message_html_prefix_note = '<div id="message" class="updated note"><p>';
$AUPTAP_message_html_suffix = '</p></div>';
$AUPTAP_invalid_nonce_message = $AUPTAP_message_html_prefix_error .'<strong>Error:</strong> Sorry, your nonce did not verify, your request couldn\'t be executed. Please try again.'. $AUPTAP_message_html_suffix;


$AUPTAP_backup_file_name_prefix_plugin_settings = 'AUPTAP-plugin-settings';
$AUPTAP_backup_file_name_prefix_tags_based_on_filename_settings = 'AUPTAP-tags-based-on-filename-settings';
$AUPTAP_backup_file_name_json_suffix = '.json';
$AUPTAP_backup_file_name_csv_suffix = '.csv';
// Store generated backups outside the plugin package and serve them only through an authenticated admin endpoint.
$AUPTAP_uploads = wp_upload_dir( null, false );
$AUPTAP_backup_base_dir = ( is_array( $AUPTAP_uploads ) && ! empty( $AUPTAP_uploads['basedir'] ) && is_string( $AUPTAP_uploads['basedir'] ) )
    ? $AUPTAP_uploads['basedir']
    : '';
// Fail closed if WordPress cannot resolve its uploads directory. Never guess
// a writable backup path under WP_CONTENT_DIR.
$AUPTAP_backup_dir_rel_path = $AUPTAP_backup_base_dir !== ''
    ? trailingslashit( $AUPTAP_backup_base_dir ) . 'pixtoarticle-private-backups/'
    : '';


//add_filter('wp_read_image_metadata', 'AUPTAP_add_exif','',3);

include('auto-upload-photo-tag-and-post-misc.php');
include('auto-upload-photo-tag-and-post-backup.php');
include('auto-upload-photo-tag-and-post-images.php');
include('auto-upload-photo-tag-and-post-colors.php');
include('auto-upload-photo-tag-and-post-database.php');
include('auto-upload-photo-tag-and-post-custom-attributes.php');
include('auto-upload-photo-tag-and-post-upload.php');
include_once('auto-upload-photo-tag-and-post-ai-analysis.php');


## ===================================
## ### ACTIVATE FUNCTION
## ===================================

function AUPTAP_install_plugin(){ //runs only after MANUAL activation! (also used for restoring settings)
	if(get_option('auto_upload_photo_tag_and_post') == false){ //create the option only if it doesn't exist yet
		$AUPTAP_default_settings = array(
			'AUPTAP_plugin_version' => AUPTAP_get_plugin_version(),
			'AUPTAP_filename_keyword_default_group_size' => '2',
			'AUPTAP_filename_keyword_default_group_number' => '30',
			'AUPTAP_export_plugin_data_after_update' => 'Y',
			'AUPTAP_export_plugin_data_after_update' => 'Y',
			'AUPTAP_backup_limit' => '30',
			'AUPTAP_authors' => '',
			'AUPTAP_status' => '1',
			'AUPTAP_format' => '5',
			'AUPTAP_use_autodetect_colors_from_exif' => 'Y',
			'AUPTAP_use_autodetect_dominant_color' => 'Y',
			'AUPTAP_use_autodetect_palette_colors' => 'Y',
			'AUPTAP_use_autodetect_number_of_colors' => '5',
			'AUPTAP_use_exif_date' => 'Y',
			'AUPTAP_use_year_from_date' => 'Y',
			'AUPTAP_use_daynight_from_date' => 'Y',
			'AUPTAP_use_season_from_date' => 'Y',
			'AUPTAP_use_long_exposure_from_exif' => 'Y',
			'AUPTAP_use_exif_camera_in_tags' => 'Y',
			'AUPTAP_use_exif_focal_in_tags' => 'Y',
			'AUPTAP_use_exif_width' => 'Y',
			'AUPTAP_use_exif_height' => 'Y',
			'AUPTAP_use_exif_gps' => 'Y',
			'AUPTAP_use_gps_google_maps' => 'N',
			'AUPTAP_default_google_maps_api_key' => '',
			'AUPTAP_use_image_name_as_title' => 'Y',
			'AUPTAP_capitalization' => '1',
			'AUPTAP_remove_hyphens_to_title' => 'Y',
			'AUPTAP_remove_underscores_to_title' => 'Y',
			'AUPTAP_remove_fullstop_to_title' => 'Y',
			'AUPTAP_remove_commas_to_title' => 'Y',
			'AUPTAP_remove_apostrophe_to_title' => 'Y',
			'AUPTAP_remove_tilde_to_title' => 'Y',
			'AUPTAP_remove_plus_to_title' => 'Y',
			'AUPTAP_remove_pound_to_title' => 'Y',
			'AUPTAP_remove_ampersand_to_title' => 'Y',
			'AUPTAP_remove_numbers_to_title' => 'Y',
			'AUPTAP_remove_round_brackets_to_title' => 'Y',
			'AUPTAP_remove_square_brackets_to_title' => 'Y',
			'AUPTAP_remove_curly_brackets_to_title' => 'Y',
			'AUPTAP_remove_custom_filter_to_title' => '',
			'AUPTAP_image_title_settings' => '1',
			'AUPTAP_image_alt_text_settings' => '1',
			'AUPTAP_image_caption_settings' => '1',
			'AUPTAP_image_description_settings_settings' => '1',
			'AUPTAP_text_custom_attribute_title' => '',
			'AUPTAP_text_custom_attribute_alt_text' => '',
			'AUPTAP_text_custom_attribute_caption' => '',
			'AUPTAP_text_custom_attribute_description' => '',
			'AUPTAP_default_title' => '',
			'AUPTAP_add_title_to_alt' => 'Y',
			'AUPTAP_add_alt_from_image_to_alt' => 'Y',
			'AUPTAP_add_image_title_to_post_html' => 'Y',
			'AUPTAP_generate_title' => 'Y',
			'AUPTAP_generate_title_with_identity' => 'Y',
			'AUPTAP_generate_title_identity_based_on_order_of_automatic_detection' => 'group-couple-child-individual',
			'AUPTAP_generate_title_identity_based_on_gender' => 'Y',
			'AUPTAP_generate_title_identity_based_on_speech_community' => 'Y',
			'AUPTAP_generate_title_identity_speech_community' => '',
			'AUPTAP_generate_title_identity_with_lastname' => 'Y',
			'AUPTAP_generate_title_identity_male_gender_tags' => '',
			'AUPTAP_generate_title_identity_female_gender_tags' => '',
			'AUPTAP_generate_title_identity_group_of_people_tags' => '',
			'AUPTAP_generate_title_identity_group_of_people_male_amount' => '0',
			'AUPTAP_generate_title_identity_group_of_people_female_amount' => '0',
			'AUPTAP_generate_title_identity_couple_tags' => '',
			'AUPTAP_generate_title_identity_child_tags' => '',
			'AUPTAP_generate_title_identity_child_male_front_text' => '',
			'AUPTAP_generate_title_identity_child_female_front_text' => '',
			'AUPTAP_generate_title_identity_child_male_post_text' => '',
			'AUPTAP_generate_title_identity_child_female_post_text' => '',
			'AUPTAP_generate_title_identity_gender_of_couple' => 'heterosexual',
			'AUPTAP_generate_title_identity_gender_of_child' => 'boy',
			'AUPTAP_generate_title_identity_first_letter_in_firstname' => '',
			'AUPTAP_generate_title_identity_min_letters_in_firstname' => '',
			'AUPTAP_generate_title_identity_max_letters_in_firstname' => '',
			'AUPTAP_generate_title_identity_popularity_of_firstname' => 'random',
			'AUPTAP_generate_title_identity_first_letter_in_lastname' => '',
			'AUPTAP_generate_title_identity_min_letters_in_lastname' => '',
			'AUPTAP_generate_title_identity_max_letters_in_lastname' => '',
			'AUPTAP_generate_title_identity_popularity_of_lastname' => 'random',
			'AUPTAP_default_text_content' => '',
			'AUPTAP_add_exif_to_default_content' => 'Y',
			'AUPTAP_default_long_exposure_categories' => '',
			'AUPTAP_default_colors_categories' => '',
			'AUPTAP_default_bw_categories' => '',
			'AUPTAP_default_analog_categories' => '',
			'AUPTAP_default_analog_medium_format_categories' => '',
			'AUPTAP_default_analog_colors_categories' => '',
			'AUPTAP_default_analog_bw_categories' => '',
			'AUPTAP_default_square_categories' => '',
			'AUPTAP_default_24x36_categories' => '',
			'AUPTAP_default_6x5_categories' => '',
			'AUPTAP_default_6x7_categories' => '',
			'AUPTAP_default_6x17_categories' => '',
			'AUPTAP_default_XPAN_categories' => '',
			'AUPTAP_default_categories' => '',
			'AUPTAP_default_ultra_wide_angle_tags' => '',
			'AUPTAP_default_wide_angle_tags' => '',
			'AUPTAP_default_standard_tags' => '',
			'AUPTAP_default_telephoto_tags' => '',
			'AUPTAP_default_super_telephoto_tags' => '',
			'AUPTAP_default_square_tags' => '',
			'AUPTAP_default_24x36_tags' => '',
			'AUPTAP_default_6x5_tags' => '',
			'AUPTAP_default_6x7_tags' => '',
			'AUPTAP_default_6x17_tags' => '',
			'AUPTAP_default_XPAN_tags' => '',
			'AUPTAP_default_long_exposure_tags' => '',
			'AUPTAP_default_portrait_tags' => '',
			'AUPTAP_default_landscape_tags' => '',
			'AUPTAP_default_spring_tags' => '',
			'AUPTAP_default_summer_tags' => '',
			'AUPTAP_default_autumn_tags' => '',
			'AUPTAP_default_winter_tags' => '',
			'AUPTAP_default_morning_tags' => '',
			'AUPTAP_default_afternoon_tags' => '',
			'AUPTAP_default_night_tags' => '',
			'AUPTAP_default_colors_tags' => '',
			'AUPTAP_default_bw_tags' => '',
			'AUPTAP_default_analog_tags' => '',
			'AUPTAP_default_analog_medium_format_tags' => '',
			'AUPTAP_default_analog_bw_tags' => '',
			'AUPTAP_default_analog_colors_tags' => '',
			'AUPTAP_default_tags' => ''
		);

		add_option('auto_upload_photo_tag_and_post', $AUPTAP_default_settings, '', 'no'); //single option for storing default settings
	}


// Seed data is bundled and idempotent (INSERT IGNORE). If a previous activation
// stopped midway, retry the seed when the table row count is incomplete.
if ( ! AUPTAP_TableExists( AUPTAP_FAMILYNAME_DB ) || AUPTAP_TableRowCount( AUPTAP_FAMILYNAME_DB ) < 5492 ) {
    AUPTAP_CreateDBFamilyNameTables( AUPTAP_FAMILYNAME_DB );
}
if ( ! AUPTAP_TableExists( AUPTAP_FIRSTNAME_DB ) || AUPTAP_TableRowCount( AUPTAP_FIRSTNAME_DB ) < 34044 ) {
    AUPTAP_CreateDBFirstNameTables( AUPTAP_FIRSTNAME_DB );
}





}





## ===================================
## ### ADMIN TABS
## ===================================


function AUPTAP_admin_tabs($current = "general_options") { 
	global $AUPTAP_plugin_basename;

	$tabs = array('general_options' => 'General', 'media_options' => 'Media', 'image_filename_options' => 'Title from media filename', 'photo_options' => 'Photography', 'digital_photo_options' => 'Digital Photography', 'analog_photo_options' => 'Analog Photography', 'filename_keywords_photo_options' => 'Keywords based on media filename','backup_options' => 'Backup','ai_analysis' => 'AI Analysis');
	$links = array();
	//echo '<div id="icon-themes" class="icon32"><br></div>';
	echo '<h1 class="nav-tab-wrapper">';
	foreach($tabs as $tab => $name) {
		$class = ($tab == $current) ? ' nav-tab-active' : '';
		$tab_url = add_query_arg(array('page' => 'pixtoarticle', 'tab' => $tab), admin_url('options-general.php'));
		echo '<a class="nav-tab' . esc_attr($class) . '" href="' . esc_url($tab_url) . '">' . esc_html($name) . '</a>';
	}
	echo '</h1>';

}



## ===================================
## ### INIT FUNCTION
## ===================================




function AUPTAP_control_ui()  {
    // Verify the request nonce and capability before unslashing or processing
    // any submitted settings or upload metadata.
    $AUPTAP_valid_form_request = false;
    if ( current_user_can( 'manage_options' ) && isset( $_POST['AUPTAP_nonce'] ) && is_string( $_POST['AUPTAP_nonce'] ) ) {
        $AUPTAP_submitted_nonce = sanitize_text_field( wp_unslash( $_POST['AUPTAP_nonce'] ) );
        $AUPTAP_valid_form_request = (bool) wp_verify_nonce( $AUPTAP_submitted_nonce, 'auto_upload_photo_tag_and_post' );
    }
    $AUPTAP_post_data = $AUPTAP_valid_form_request && isset( $_POST ) && is_array( $_POST )
        ? wp_unslash( $_POST )
        : array();
    // File metadata is not read until the capability and nonce checks pass.
    $AUPTAP_files_data = $AUPTAP_valid_form_request && isset( $_FILES ) && is_array( $_FILES ) ? $_FILES : array();
	$AUPTAP_settings=get_option('auto_upload_photo_tag_and_post');
	if (empty($AUPTAP_settings)||!is_array($AUPTAP_settings)) $AUPTAP_settings=array();
	
	$AUPTAP_filename_keyword_tag_var = get_option('AUPTAP_filename_keyword_tag_var');
	
	$AUPTAP_filename_keyword_default_group_size='2';
	$AUPTAP_filename_keyword_default_group_number='30';
	$AUPTAP_export_plugin_data_after_update='Y';
	$AUPTAP_backup_limit='30';
	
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
	$AUPTAP_use_season_date='Y';
	$AUPTAP_use_long_exposure_from_exif='Y';
	$AUPTAP_use_exif_camera_in_tags='Y';
	$AUPTAP_use_exif_focal_in_tags='Y';
	$AUPTAP_use_exif_width='Y';
	$AUPTAP_use_exif_height='Y';
	$AUPTAP_use_exif_gps='Y';
	$AUPTAP_use_gps_google_maps='N';
	$AUPTAP_default_google_maps_api_key='';
	$AUPTAP_use_image_name_as_title='Y';
	$AUPTAP_capitalization='1';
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
	$AUPTAP_default_title='';
	$AUPTAP_text_custom_attribute_title='';
	$AUPTAP_text_custom_attribute_alt_text='';
	$AUPTAP_text_custom_attribute_caption='';
	$AUPTAP_text_custom_attribute_description='';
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
	$AUPTAP_generate_title_identity_first_letter_in_firstname='';
	$AUPTAP_generate_title_identity_min_letters_in_firstname='';
	$AUPTAP_generate_title_identity_max_letters_in_firstname='';
	$AUPTAP_generate_title_identity_popularity_of_firstname='random';
	$AUPTAP_generate_title_identity_first_letter_in_lastname='';
	$AUPTAP_generate_title_identity_min_letters_in_lastname='';
	$AUPTAP_generate_title_identity_max_letters_in_lastname='';
	$AUPTAP_generate_title_identity_popularity_of_lastname='random';
	$AUPTAP_generate_title_identity_child_tags='';
	$AUPTAP_generate_title_identity_child_male_front_text='';
	$AUPTAP_generate_title_identity_child_female_front_text='';
	$AUPTAP_generate_title_identity_child_male_post_text='';
	$AUPTAP_generate_title_identity_child_female_post_text='';
    $AUPTAP_generate_title_identity_gender_of_child='boy';

	$AUPTAP_default_text_content='';
	$AUPTAP_add_exif_to_default_content='Y';
	$AUPTAP_default_categories='';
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
	$AUPTAP_default_tags='';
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
	$AUPTAP_default_analog_colors_tags='';
	$AUPTAP_default_analog_bw_tags='';
	$AUPTAP_default_href_class='';
	extract($AUPTAP_settings);
	
	
	if (empty($AUPTAP_filename_keyword_default_group_size)) $AUPTAP_filename_keyword_default_group_size='2';
	if (empty($AUPTAP_filename_keyword_default_group_number)) $AUPTAP_filename_keyword_default_group_number='30';
	

	if (empty($AUPTAP_export_plugin_data_after_update)) $AUPTAP_export_plugin_data_after_update='Y';
	if ($AUPTAP_export_plugin_data_after_update!='Y') $AUPTAP_export_plugin_data_after_update='N';
	
	
	if (empty($AUPTAP_backup_limit)) $AUPTAP_backup_limit='30';
	


	if (empty($AUPTAP_authors)) $AUPTAP_authors='1';
	
	if (empty($AUPTAP_status)) $AUPTAP_status='1';
	
	
	

	$AUPTAP_use_href=AUPTAP_EmptyYesOrNo($AUPTAP_use_href,'Y');
	$AUPTAP_use_autodetect_colors_from_exif=AUPTAP_EmptyYesOrNo($AUPTAP_use_autodetect_colors_from_exif,'Y');
	$AUPTAP_use_autodetect_dominant_color=AUPTAP_EmptyYesOrNo($AUPTAP_use_autodetect_dominant_color,'Y');
	$AUPTAP_use_autodetect_palette_colors=AUPTAP_EmptyYesOrNo($AUPTAP_use_autodetect_palette_colors,'Y');
	
	if (empty($AUPTAP_use_autodetect_number_of_colors)) $AUPTAP_use_autodetect_number_of_colors='5';
	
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

	
	if ( $AUPTAP_valid_form_request ) { 
		// need to update replace
		if (array_key_exists('AUPTAP_filename_keyword_default_group_size',$AUPTAP_post_data)) {
			$AUPTAP_filename_keyword_default_group_size=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_filename_keyword_default_group_size']);
			
			
			switch ($AUPTAP_filename_keyword_default_group_size) {
			case '0':
				$AUPTAP_filename_keyword_default_group_number='5';
				break;
			case '1':
				$AUPTAP_filename_keyword_default_group_number='10';
				break;
			case '2':
				$AUPTAP_filename_keyword_default_group_number='30';
				break;
			case '3':
				$AUPTAP_filename_keyword_default_group_number='50';
				break;
			case '4':
				$AUPTAP_filename_keyword_default_group_number='100';
				break;
			case '5':
				$AUPTAP_filename_keyword_default_group_number='250';
				break;
			case '6':
				$AUPTAP_filename_keyword_default_group_number='500';
				break;
			default :	
			 $AUPTAP_filename_keyword_default_group_number='30';
			}
			
			
			
		} else {
			$AUPTAP_filename_keyword_default_group_size='2';
			$AUPTAP_filename_keyword_default_group_number='30';
		}
		
	
		if (empty($AUPTAP_filename_keyword_default_group_size)) 
		{
			$AUPTAP_filename_keyword_default_group_size='2';
			$AUPTAP_filename_keyword_default_group_number='30';
		}
	
	
		if (empty($AUPTAP_filename_keyword_default_group_number)) $AUPTAP_filename_keyword_default_group_number='30';
	
		$AUPTAP_settings['AUPTAP_filename_keyword_default_group_size']=$AUPTAP_filename_keyword_default_group_size;
		$AUPTAP_settings['AUPTAP_filename_keyword_default_group_number']=$AUPTAP_filename_keyword_default_group_number;
		
		
		
		$AUPTAP_settings['AUPTAP_export_plugin_data_after_update']=$AUPTAP_export_plugin_data_after_update;
		$AUPTAP_settings['AUPTAP_backup_limit']=$AUPTAP_backup_limit;
		
		
		
		for ($row = 1; $row <= $AUPTAP_settings['AUPTAP_filename_keyword_default_group_number'] ; $row++)
						{
							$fkht="AUPTAP_fk_head_text".$row;
							$fktt="AUPTAP_fk_tag_text".$row;
							$fkct="AUPTAP_fk_cat_text".$row;
							
							$AUPTAP_filename_keyword_tag_var[$fkht] = isset($AUPTAP_post_data[$fkht]) ? sanitize_text_field((string) $AUPTAP_post_data[$fkht]) : '';
							$AUPTAP_filename_keyword_tag_var[$fktt] = isset($AUPTAP_post_data[$fktt]) ? sanitize_text_field((string) $AUPTAP_post_data[$fktt]) : '';
							$AUPTAP_filename_keyword_tag_var[$fkct] = isset($AUPTAP_post_data[$fkct]) ? sanitize_text_field((string) $AUPTAP_post_data[$fkct]) : '';

						}				
					 
        update_option('AUPTAP_filename_keyword_tag_var', $AUPTAP_filename_keyword_tag_var);
		
		
		
        $AUPTAP_authors_input = isset($AUPTAP_post_data['AUPTAP_authors']) ? $AUPTAP_post_data['AUPTAP_authors'] : '';
		if (is_array($AUPTAP_authors_input)) {
			$AUPTAP_author_ids = array_values(array_unique(array_filter(array_map('absint', $AUPTAP_authors_input))));
			$AUPTAP_authors = implode(',', $AUPTAP_author_ids);
		} else {
			$AUPTAP_authors = (string) absint($AUPTAP_authors_input);
		}
        update_option('AUPTAP_authors', $AUPTAP_authors );

		
		
		
	
		if (array_key_exists('AUPTAP_export_plugin_data_after_update',$AUPTAP_post_data)) {
			$AUPTAP_export_plugin_data_after_update=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_export_plugin_data_after_update']);
		} else {
			$AUPTAP_export_plugin_data_after_update='N';
		}
		
		
		if (array_key_exists('AUPTAP_backup_limit',$AUPTAP_post_data)) {
			$AUPTAP_backup_limit=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_backup_limit']);
		} else {
			$AUPTAP_backup_limit='30';
		}
		
	
		if (array_key_exists('AUPTAP_status',$AUPTAP_post_data)) {
			$AUPTAP_status=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_status']);
		} else {
			$AUPTAP_status='1';
		}

	
		if (array_key_exists('AUPTAP_format',$AUPTAP_post_data)) {
			$AUPTAP_format=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_format']);
		} else {
			$AUPTAP_format='5';
		}

		
		if (array_key_exists('AUPTAP_use_href',$AUPTAP_post_data)) {
			$AUPTAP_use_href=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_href']);
		} else {
			$AUPTAP_use_href='N';
		}


		if (array_key_exists('AUPTAP_use_autodetect_colors_from_exif',$AUPTAP_post_data)) {
			$AUPTAP_use_autodetect_colors_from_exif=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_autodetect_colors_from_exif']);
		} else {
			$AUPTAP_use_autodetect_colors_from_exif='N';
		}

		if (array_key_exists('AUPTAP_use_autodetect_dominant_color',$AUPTAP_post_data)) {
			$AUPTAP_use_autodetect_dominant_color=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_autodetect_dominant_color']);
		} else {
			$AUPTAP_use_autodetect_dominant_color='N';
		}

		if (array_key_exists('AUPTAP_use_autodetect_palette_colors',$AUPTAP_post_data)) {
			$AUPTAP_use_autodetect_palette_colors=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_autodetect_palette_colors']);
		} else {
			$AUPTAP_use_autodetect_palette_colors='N';
		}

		if (array_key_exists('AUPTAP_use_autodetect_number_of_colors',$AUPTAP_post_data)) {
			$AUPTAP_use_autodetect_number_of_colors=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_autodetect_number_of_colors']);
		} else {
			$AUPTAP_use_autodetect_number_of_colors='5';
		}



		if (array_key_exists('AUPTAP_use_exif_date',$AUPTAP_post_data)) {
			$AUPTAP_use_exif_date=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_exif_date']);
		} else {
			$AUPTAP_use_exif_date='N';
		}

		if (array_key_exists('AUPTAP_use_year_from_date',$AUPTAP_post_data)) {
			$AUPTAP_use_year_from_date=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_year_from_date']);
		} else {
			$AUPTAP_use_year_from_date='N';
		}

		
		
		
		
		if (array_key_exists('AUPTAP_use_daynight_from_date',$AUPTAP_post_data)) {
			$AUPTAP_use_daynight_from_date=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_daynight_from_date']);
		} else {
			$AUPTAP_use_daynight_from_date='N';
		}

		if (array_key_exists('AUPTAP_use_season_from_date',$AUPTAP_post_data)) {
			$AUPTAP_use_season_from_date=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_season_from_date']);
		} else {
			$AUPTAP_use_season_from_date='N';
		}

		if (array_key_exists('AUPTAP_use_long_exposure_from_exif',$AUPTAP_post_data)) {
			$AUPTAP_use_long_exposure_from_exif=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_long_exposure_from_exif']);
		} else {
			$AUPTAP_use_long_exposure_from_exif='N';
		}


		
		if (array_key_exists('AUPTAP_use_exif_camera_in_tags',$AUPTAP_post_data)) {
			$AUPTAP_use_exif_camera_in_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_exif_camera_in_tags']);
		} else {
			$AUPTAP_use_exif_camera_in_tags='N';
		}

		if (array_key_exists('AUPTAP_use_exif_focal_in_tags',$AUPTAP_post_data)) {
			$AUPTAP_use_exif_focal_in_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_exif_focal_in_tags']);
		} else {
			$AUPTAP_use_exif_focal_in_tags='N';
		}





		
		if (array_key_exists('AUPTAP_use_exif_width',$AUPTAP_post_data)) {
			$AUPTAP_use_exif_width=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_exif_width']);
		} else {
			$AUPTAP_use_exif_width='N';
		}
		
		if (array_key_exists('AUPTAP_use_exif_height',$AUPTAP_post_data)) {
			$AUPTAP_use_exif_height=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_exif_height']);
		} else {
			$AUPTAP_use_exif_height='N';
		}
		
		
		if (array_key_exists('AUPTAP_use_exif_gps',$AUPTAP_post_data)) {
			$AUPTAP_use_exif_gps=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_exif_gps']);
		} else {
			$AUPTAP_use_exif_gps='N';
		}
		
		if (array_key_exists('AUPTAP_use_gps_google_maps',$AUPTAP_post_data)) {
			$AUPTAP_use_gps_google_maps=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_gps_google_maps']);
		} else {
			$AUPTAP_use_gps_google_maps='N';
		}
		
		if (array_key_exists('AUPTAP_default_google_maps_api_key', $AUPTAP_post_data)) {
			$submitted_google_maps_key = sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_google_maps_api_key']);
			$AUPTAP_default_google_maps_api_key = ($submitted_google_maps_key !== '')
				? $submitted_google_maps_key
				: (isset($AUPTAP_settings['AUPTAP_default_google_maps_api_key']) ? (string) $AUPTAP_settings['AUPTAP_default_google_maps_api_key'] : '');
		} else {
			$AUPTAP_default_google_maps_api_key = isset($AUPTAP_settings['AUPTAP_default_google_maps_api_key'])
				? (string) $AUPTAP_settings['AUPTAP_default_google_maps_api_key'] : '';
		}
		
		
		
		
		
		if (array_key_exists('AUPTAP_use_image_name_as_title',$AUPTAP_post_data)) {
			$AUPTAP_use_image_name_as_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_use_image_name_as_title']);
		} else {
			$AUPTAP_use_image_name_as_title='N';
		}
		
		if (array_key_exists('AUPTAP_capitalization',$AUPTAP_post_data)) {
			$AUPTAP_capitalization=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_capitalization']);
		} else {
			$AUPTAP_capitalization='1';
		}
		
		if (array_key_exists('AUPTAP_remove_hyphens_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_hyphens_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_hyphens_to_title']);
		} else {
			$AUPTAP_remove_hyphens_to_title='N';
		}
		
		if (array_key_exists('AUPTAP_remove_underscores_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_underscores_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_underscores_to_title']);
		} else {
			$AUPTAP_remove_underscores_to_title='N';
		}
		if (array_key_exists('AUPTAP_remove_fullstop_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_fullstop_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_fullstop_to_title']);
		} else {
			$AUPTAP_remove_fullstop_to_title='N';
		}
		if (array_key_exists('AUPTAP_remove_commas_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_commas_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_commas_to_title']);
		} else {
			$AUPTAP_remove_commas_to_title='N';
		}
		if (array_key_exists('AUPTAP_remove_apostrophe_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_apostrophe_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_apostrophe_to_title']);
		} else {
			$AUPTAP_remove_apostrophe_to_title='N';
		}
		
		
		if (array_key_exists('AUPTAP_remove_tilde_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_tilde_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_tilde_to_title']);
		} else {
			$AUPTAP_remove_tilde_to_title='N';
		}
		
		if (array_key_exists('AUPTAP_remove_plus_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_plus_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_plus_to_title']);
		} else {
			$AUPTAP_remove_plus_to_title='N';
		}
		
		if (array_key_exists('AUPTAP_remove_pound_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_pound_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_pound_to_title']);
		} else {
			$AUPTAP_remove_pound_to_title='N';
		}
		
		if (array_key_exists('AUPTAP_remove_ampersand_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_ampersand_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_ampersand_to_title']);
		} else {
			$AUPTAP_remove_ampersand_to_title='N';
		}
		
		if (array_key_exists('AUPTAP_remove_numbers_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_numbers_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_numbers_to_title']);
		} else {
			$AUPTAP_remove_numbers_to_title='N';
		}
		
		if (array_key_exists('AUPTAP_remove_round_brackets_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_round_brackets_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_round_brackets_to_title']);
		} else {
			$AUPTAP_remove_round_brackets_to_title='N';
		}
		
		if (array_key_exists('AUPTAP_remove_square_brackets_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_square_brackets_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_square_brackets_to_title']);
		} else {
			$AUPTAP_remove_square_brackets_to_title='N';
		}
		
		if (array_key_exists('AUPTAP_remove_curly_brackets_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_curly_brackets_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_curly_brackets_to_title']);
		} else {
			$AUPTAP_remove_curly_brackets_to_title='N';
		}
		
		if (array_key_exists('AUPTAP_remove_custom_filter_to_title',$AUPTAP_post_data)) {
			$AUPTAP_remove_custom_filter_to_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_remove_custom_filter_to_title']);
		} else {
			$AUPTAP_remove_custom_filter_to_title='';
		}
		
		if (array_key_exists('AUPTAP_image_title_settings',$AUPTAP_post_data)) {
			$AUPTAP_image_title_settings=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_image_title_settings']);
		} else {
			$AUPTAP_image_title_settings='1';
		}
		
		if (array_key_exists('AUPTAP_image_alt_text_settings',$AUPTAP_post_data)) {
			$AUPTAP_image_alt_text_settings=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_image_alt_text_settings']);
		} else {
			$AUPTAP_image_alt_text_settings='1';
		}
		
		if (array_key_exists('AUPTAP_image_caption_settings',$AUPTAP_post_data)) {
			$AUPTAP_image_caption_settings=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_image_caption_settings']);
		} else {
			$AUPTAP_image_caption_settings='1';
		}
		
		if (array_key_exists('AUPTAP_image_description_settings',$AUPTAP_post_data)) {
			$AUPTAP_image_description_settings=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_image_description_settings']);
		} else {
			$AUPTAP_image_description_settings='1';
		}
		
		
		if (array_key_exists('AUPTAP_default_title',$AUPTAP_post_data)) {
			$AUPTAP_default_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_title']);
		} else {
			$AUPTAP_default_title='';
		}

		if (array_key_exists('AUPTAP_text_custom_attribute_title',$AUPTAP_post_data)) {
			$AUPTAP_text_custom_attribute_title=sanitize_textarea_field((string) $AUPTAP_post_data['AUPTAP_text_custom_attribute_title']);
		} else {
			$AUPTAP_text_custom_attribute_title='';
		}


		if (array_key_exists('AUPTAP_text_custom_attribute_alt_text',$AUPTAP_post_data)) {
			$AUPTAP_text_custom_attribute_alt_text=sanitize_textarea_field((string) $AUPTAP_post_data['AUPTAP_text_custom_attribute_alt_text']);
		} else {
			$AUPTAP_text_custom_attribute_alt_text='';
		}

		if (array_key_exists('AUPTAP_text_custom_attribute_caption',$AUPTAP_post_data)) {
			$AUPTAP_text_custom_attribute_caption=sanitize_textarea_field((string) $AUPTAP_post_data['AUPTAP_text_custom_attribute_caption']);
		} else {
			$AUPTAP_text_custom_attribute_caption='';
		}


		if (array_key_exists('AUPTAP_text_custom_attribute_description',$AUPTAP_post_data)) {
			$AUPTAP_text_custom_attribute_description=sanitize_textarea_field((string) $AUPTAP_post_data['AUPTAP_text_custom_attribute_description']);
		} else {
			$AUPTAP_text_custom_attribute_description='';
		}

		if (array_key_exists('AUPTAP_add_title_to_alt',$AUPTAP_post_data)) {
			$AUPTAP_add_title_to_alt=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_add_title_to_alt']);
		} else {
			$AUPTAP_add_title_to_alt='N';
		}
		
		if (array_key_exists('AUPTAP_add_alt_from_image_to_alt',$AUPTAP_post_data)) {
			$AUPTAP_add_alt_from_image_to_alt=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_add_alt_from_image_to_alt']);
		} else {
			$AUPTAP_add_alt_from_image_to_alt='N';
		}

		if (array_key_exists('AUPTAP_add_image_title_to_post_html',$AUPTAP_post_data)) {
			$AUPTAP_add_image_title_to_post_html=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_add_image_title_to_post_html']);
		} else {
			$AUPTAP_add_image_title_to_post_html='N';
		}


		if (array_key_exists('AUPTAP_generate_title',$AUPTAP_post_data)) {
			$AUPTAP_generate_title=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title']);
		} else {
			$AUPTAP_generate_title='N';
		}

		if (array_key_exists('AUPTAP_generate_title_with_identity',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_with_identity=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_with_identity']);
		} else {
			$AUPTAP_generate_title_with_identity='N';
		}

		if (array_key_exists('AUPTAP_generate_title_identity_based_on_gender',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_based_on_gender=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_based_on_gender']);
		} else {
			$AUPTAP_generate_title_identity_based_on_gender='N';
		}

		if (array_key_exists('AUPTAP_generate_title_identity_based_on_order_of_automatic_detection',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_based_on_order_of_automatic_detection=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_based_on_order_of_automatic_detection']);
			} else {
			$AUPTAP_generate_title_identity_based_on_order_of_automatic_detection='';
		}	

		if (array_key_exists('AUPTAP_generate_title_identity_based_on_speech_community',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_based_on_speech_community=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_based_on_speech_community']);
		} else {
			$AUPTAP_generate_title_identity_based_on_speech_community='N';
		}
		
		if (array_key_exists('AUPTAP_generate_title_identity_speech_community',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_speech_community=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_speech_community']);
			} else {
			$AUPTAP_generate_title_identity_speech_community='';
		}	


		if (array_key_exists('AUPTAP_generate_title_identity_with_lastname',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_with_lastname=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_with_lastname']);
		} else {
			$AUPTAP_generate_title_identity_with_lastname='N';
		}

		if (array_key_exists('AUPTAP_generate_title_identity_male_gender_tags',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_male_gender_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_male_gender_tags']);
			} else {
			$AUPTAP_generate_title_identity_male_gender_tags='';
		}	

		if (array_key_exists('AUPTAP_generate_title_identity_female_gender_tags',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_female_gender_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_female_gender_tags']);
			} else {
			$AUPTAP_generate_title_identity_female_gender_tags='';
		}	


		if (array_key_exists('AUPTAP_generate_title_identity_group_of_people_tags',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_group_of_people_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_group_of_people_tags']);
			} else {
			$AUPTAP_generate_title_identity_group_of_people_tags='';
		}	
		
		if (array_key_exists('AUPTAP_generate_title_identity_group_of_people_male_amount',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_group_of_people_male_amount=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_group_of_people_male_amount']);
			} else {
			$AUPTAP_generate_title_identity_group_of_people_male_amount='';
		}	

		if (array_key_exists('AUPTAP_generate_title_identity_group_of_people_female_amount',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_group_of_people_female_amount=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_group_of_people_female_amount']);
			} else {
			$AUPTAP_generate_title_identity_group_of_people_female_amount='';
		}	

		if (array_key_exists('AUPTAP_generate_title_identity_couple_tags',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_couple_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_couple_tags']);
			} else {
			$AUPTAP_generate_title_identity_couple_tags='';
		}	
		
		if (array_key_exists('AUPTAP_generate_title_identity_gender_of_couple',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_gender_of_couple=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_gender_of_couple']);
			} else {
			$AUPTAP_generate_title_identity_gender_of_couple='heterosexual';
		}	
				
		if (array_key_exists('AUPTAP_generate_title_identity_child_tags',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_child_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_child_tags']);
			} else {
			$AUPTAP_generate_title_identity_child_tags='';
		}	
		
		if (array_key_exists('AUPTAP_generate_title_identity_gender_of_child',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_gender_of_child=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_gender_of_child']);
			} else {
			$AUPTAP_generate_title_identity_gender_of_child='boy';
		}	
			
		
		if (array_key_exists('AUPTAP_generate_title_identity_child_male_front_text',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_child_male_front_text=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_child_male_front_text']);
			} else {
			$AUPTAP_generate_title_identity_child_male_front_text='';
		}	
		
		if (array_key_exists('AUPTAP_generate_title_identity_child_female_front_text',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_child_female_front_text=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_child_female_front_text']);
			} else {
			$AUPTAP_generate_title_identity_child_female_front_text='';
		}	

		if (array_key_exists('AUPTAP_generate_title_identity_child_male_post_text',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_child_male_post_text=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_child_male_post_text']);
			} else {
			$AUPTAP_generate_title_identity_child_male_post_text='';
		}	
		
		if (array_key_exists('AUPTAP_generate_title_identity_child_female_front_text',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_child_female_post_text=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_child_female_post_text']);
			} else {
			$AUPTAP_generate_title_identity_child_female_post_text='';
		}	

						
		if (array_key_exists('AUPTAP_generate_title_identity_first_letter_in_firstname',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_first_letter_in_firstname=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_first_letter_in_firstname']);
			} else {
				$AUPTAP_generate_title_identity_first_letter_in_firstname='';
		}	

		if (array_key_exists('AUPTAP_generate_title_identity_min_letters_in_firstname',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_min_letters_in_firstname=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_min_letters_in_firstname']);
			} else {
			$AUPTAP_generate_title_identity_min_letters_in_firstname='';
		}	

		if (array_key_exists('AUPTAP_generate_title_identity_max_letters_in_firstname',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_max_letters_in_firstname=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_max_letters_in_firstname']);
			} else {
			$AUPTAP_generate_title_identity_max_letters_in_firstname='';
		}	

		if (array_key_exists('AUPTAP_generate_title_identity_popularity_of_firstname',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_popularity_of_firstname=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_popularity_of_firstname']);
			} else {
			$AUPTAP_generate_title_identity_popularity_of_firstname='';
		}	


		if (array_key_exists('AUPTAP_generate_title_identity_first_letter_in_lastname',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_first_letter_in_lastname=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_first_letter_in_lastname']);
			} else {
			$AUPTAP_generate_title_identity_first_letter_in_lastname='';
		}	




		if (array_key_exists('AUPTAP_generate_title_identity_min_letters_in_lastname',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_min_letters_in_lastname=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_min_letters_in_lastname']);
			} else {
			$AUPTAP_generate_title_identity_min_letters_in_lastname='';
		}	

		if (array_key_exists('AUPTAP_generate_title_identity_max_letters_in_lastname',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_max_letters_in_lastname=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_max_letters_in_lastname']);
			} else {
			$AUPTAP_generate_title_identity_max_letters_in_lastname='';
		}

		if (array_key_exists('AUPTAP_generate_title_identity_popularity_of_lastname',$AUPTAP_post_data)) {
			$AUPTAP_generate_title_identity_popularity_of_lastname=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_generate_title_identity_popularity_of_lastname']);
			} else {
			$AUPTAP_generate_title_identity_popularity_of_lastname='';
		}	

		
		if (array_key_exists('AUPTAP_default_text_content',$AUPTAP_post_data)) {
			$AUPTAP_default_text_content=wp_kses_post((string) $AUPTAP_post_data['AUPTAP_default_text_content']);
		} else {
			$AUPTAP_default_text_content='';
		}
		
		if (array_key_exists('AUPTAP_add_exif_to_default_content',$AUPTAP_post_data)) {
			$AUPTAP_add_exif_to_default_content=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_add_exif_to_default_content']);
		} else {
			$AUPTAP_add_exif_to_default_content='N';
		}

		if (array_key_exists('AUPTAP_default_long_exposure_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_long_exposure_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_long_exposure_categories']);
		} else {
			$AUPTAP_default_long_exposure_categories='';
		}
		
		if (array_key_exists('AUPTAP_default_colors_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_colors_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_colors_categories']);
		} else {
			$AUPTAP_default_colors_categories='';
		}

		if (array_key_exists('AUPTAP_default_bw_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_bw_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_bw_categories']);
		} else {
			$AUPTAP_default_bw_categories='';
		}

		if (array_key_exists('AUPTAP_default_analog_colors_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_analog_colors_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_analog_colors_categories']);
		} else {
			$AUPTAP_default_analog_colors_categories='';
		}

		if (array_key_exists('AUPTAP_default_analog_bw_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_analog_bw_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_analog_bw_categories']);
		} else {
			$AUPTAP_default_analog_bw_categories='';
		}


		
		if (array_key_exists('AUPTAP_default_analog_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_analog_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_analog_categories']);
		} else {
			$AUPTAP_default_analog_categories='';
		}

		if (array_key_exists('AUPTAP_default_analog_medium_format_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_analog_medium_format_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_analog_medium_format_categories']);
		} else {
			$AUPTAP_default_analog_medium_format_categories='';
		}



		
		
		if (array_key_exists('AUPTAP_default_square_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_square_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_square_categories']);
		} else {
			$AUPTAP_default_square_categories='';
		}

		if (array_key_exists('AUPTAP_default_24x36_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_24x36_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_24x36_categories']);
		} else {
			$AUPTAP_default_24x36_categories='';
		}

		
		
		if (array_key_exists('AUPTAP_default_6x5_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_6x5_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_6x5_categories']);
		} else {
			$AUPTAP_default_6x5_categories='';
		}

		if (array_key_exists('AUPTAP_default_6x7_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_6x7_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_6x7_categories']);
		} else {
			$AUPTAP_default_6x7_categories='';
		}

		if (array_key_exists('AUPTAP_default_6x17_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_6x17_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_6x17_categories']);
		} else {
			$AUPTAP_default_6x17_categories='';
		}

		if (array_key_exists('AUPTAP_default_XPAN_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_XPAN_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_XPAN_categories']);
		} else {
			$AUPTAP_default_XPAN_categories='';
		}

		
		
		if (array_key_exists('AUPTAP_default_categories',$AUPTAP_post_data)) {
			$AUPTAP_default_categories=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_categories']);
		} else {
			$AUPTAP_default_categories='';
		}
		
		
		if (array_key_exists('AUPTAP_default_ultra_wide_angle_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_ultra_wide_angle_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_ultra_wide_angle_tags']);
		} else {
			$AUPTAP_default_ultra_wide_angle_tags='';
		}

		if (array_key_exists('AUPTAP_default_wide_angle_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_wide_angle_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_wide_angle_tags']);
		} else {
			$AUPTAP_default_wide_angle_tags='';
		}

		if (array_key_exists('AUPTAP_default_standard_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_standard_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_standard_tags']);
		} else {
			$AUPTAP_default_standard_tags='';
		}

		if (array_key_exists('AUPTAP_default_telephoto_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_telephoto_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_telephoto_tags']);
		} else {
			$AUPTAP_default_telephoto_tags='';
		}

		if (array_key_exists('AUPTAP_default_super_telephoto_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_super_telephoto_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_super_telephoto_tags']);
		} else {
			$AUPTAP_default_super_telephoto_tags='';
		}

		
		if (array_key_exists('AUPTAP_default_square_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_square_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_square_tags']);
		} else {
			$AUPTAP_default_square_tags='';
		}

		if (array_key_exists('AUPTAP_default_6x5_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_6x5_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_6x5_tags']);
		} else {
			$AUPTAP_default_6x5_tags='';
		}

		if (array_key_exists('AUPTAP_default_24x36_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_24x36_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_24x36_tags']);
		} else {
			$AUPTAP_default_24x36_tags='';
		}

		
		
		if (array_key_exists('AUPTAP_default_6x7_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_6x7_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_6x7_tags']);
		} else {
			$AUPTAP_default_6x7_tags='';
		}

		if (array_key_exists('AUPTAP_default_6x17_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_6x17_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_6x17_tags']);
		} else {
			$AUPTAP_default_6x17_tags='';
		}

		if (array_key_exists('AUPTAP_default_XPAN_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_XPAN_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_XPAN_tags']);
		} else {
			$AUPTAP_default_XPAN_tags='';
		}

		
		
		if (array_key_exists('AUPTAP_default_long_exposure_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_long_exposure_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_long_exposure_tags']);
		} else {
			$AUPTAP_default_long_exposure_tags='';
		}

		
		
		if (array_key_exists('AUPTAP_default_portrait_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_portrait_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_portrait_tags']);
		} else {
			$AUPTAP_default_portrait_tags='';
		}

		if (array_key_exists('AUPTAP_default_landscape_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_landscape_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_landscape_tags']);
		} else {
			$AUPTAP_default_landscape_tags='';
		}
		
		
		if (array_key_exists('AUPTAP_default_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_tags']);
		} else {
			$AUPTAP_default_tags='';
		}

		
		
		if (array_key_exists('AUPTAP_default_spring_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_spring_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_spring_tags']);
		} else {
			$AUPTAP_default_spring_tags='';
		}

		if (array_key_exists('AUPTAP_default_summer_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_summer_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_summer_tags']);
		} else {
			$AUPTAP_default_summer_tags='';
		}

		if (array_key_exists('AUPTAP_default_autumn_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_autumn_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_autumn_tags']);
		} else {
			$AUPTAP_default_autumn_tags='';
		}

		if (array_key_exists('AUPTAP_default_winter_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_winter_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_winter_tags']);
		} else {
			$AUPTAP_default_winter_tags='';
		}


		if (array_key_exists('AUPTAP_default_morning_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_morning_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_morning_tags']);
		} else {
			$AUPTAP_default_morning_tags='';
		}


		if (array_key_exists('AUPTAP_default_afternoon_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_afternoon_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_afternoon_tags']);
		} else {
			$AUPTAP_default_afternoon_tags='';
		}


		if (array_key_exists('AUPTAP_default_night_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_night_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_night_tags']);
		} else {
			$AUPTAP_default_night_tags='';
		}
		
		if (array_key_exists('AUPTAP_default_colors_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_colors_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_colors_tags']);
		} else {
			$AUPTAP_default_colors_tags='';
		}

		if (array_key_exists('AUPTAP_default_bw_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_bw_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_bw_tags']);
		} else {
			$AUPTAP_default_bw_tags='';
		}
		
		if (array_key_exists('AUPTAP_default_analog_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_analog_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_analog_tags']);
		} else {
			$AUPTAP_default_analog_tags='';
		}

		if (array_key_exists('AUPTAP_default_analog_medium_format_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_analog_medium_format_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_analog_medium_format_tags']);
		} else {
			$AUPTAP_default_analog_medium_format_tags='';
		}

		
		
		if (array_key_exists('AUPTAP_default_analog_colors_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_analog_colors_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_analog_colors_tags']);
		} else {
			$AUPTAP_default_analog_colors_tags='';
		}

		if (array_key_exists('AUPTAP_default_analog_bw_tags',$AUPTAP_post_data)) {
			$AUPTAP_default_analog_bw_tags=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_analog_bw_tags']);
		} else {
			$AUPTAP_default_analog_bw_tags='';
		}




		
		if (array_key_exists('AUPTAP_default_href_class',$AUPTAP_post_data)) {
			$AUPTAP_default_href_class=sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_default_href_class']);
		} else {
			$AUPTAP_default_href_class='';
		}
		

			
		

		if (empty($AUPTAP_export_plugin_data_after_update)) $AUPTAP_export_plugin_data_after_update='Y';
		if ($AUPTAP_export_plugin_data_after_update!='Y') $AUPTAP_export_plugin_data_after_update='N';
		
		if (empty($AUPTAP_backup_limit)) $AUPTAP_backup_limit='30';
			
		
		if (empty($AUPTAP_status)) $AUPTAP_status='1';
		
		if (empty($AUPTAP_format)) $AUPTAP_format='5';
		
		
		
		$AUPTAP_use_href=AUPTAP_EmptyYesOrNo($AUPTAP_use_href,'Y');
		$AUPTAP_use_autodetect_colors_from_exif=AUPTAP_EmptyYesOrNo($AUPTAP_use_autodetect_colors_from_exif,'Y');
		$AUPTAP_use_autodetect_dominant_color=AUPTAP_EmptyYesOrNo($AUPTAP_use_autodetect_dominant_color,'Y');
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


		
		$AUPTAP_settings['AUPTAP_export_plugin_data_after_update']=$AUPTAP_export_plugin_data_after_update;
		$AUPTAP_settings['AUPTAP_backup_limit']=$AUPTAP_backup_limit;
		
		
		$AUPTAP_settings['AUPTAP_authors']=$AUPTAP_authors;
		$AUPTAP_settings['AUPTAP_status']=$AUPTAP_status;
		$AUPTAP_settings['AUPTAP_format']=$AUPTAP_format;
		$AUPTAP_settings['AUPTAP_use_href']=$AUPTAP_use_href;
		$AUPTAP_settings['AUPTAP_use_autodetect_colors_from_exif']=$AUPTAP_use_autodetect_colors_from_exif;
		$AUPTAP_settings['AUPTAP_use_autodetect_dominant_color']=$AUPTAP_use_autodetect_dominant_color;
		$AUPTAP_settings['AUPTAP_use_autodetect_palette_colors']=$AUPTAP_use_autodetect_palette_colors;
		$AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors']=$AUPTAP_use_autodetect_number_of_colors;
		$AUPTAP_settings['AUPTAP_use_exif_date']=$AUPTAP_use_exif_date;
		$AUPTAP_settings['AUPTAP_use_year_from_date']=$AUPTAP_use_year_from_date;
		$AUPTAP_settings['AUPTAP_use_daynight_from_date']=$AUPTAP_use_daynight_from_date;
		$AUPTAP_settings['AUPTAP_use_season_from_date']=$AUPTAP_use_season_from_date;
		$AUPTAP_settings['AUPTAP_use_long_exposure_from_exif']=$AUPTAP_use_long_exposure_from_exif;
		$AUPTAP_settings['AUPTAP_use_exif_camera_in_tags']=$AUPTAP_use_exif_camera_in_tags;
		$AUPTAP_settings['AUPTAP_use_exif_focal_in_tags']=$AUPTAP_use_exif_focal_in_tags;
		$AUPTAP_settings['AUPTAP_use_exif_height']=$AUPTAP_use_exif_height;
		$AUPTAP_settings['AUPTAP_use_exif_width']=$AUPTAP_use_exif_width;
		$AUPTAP_settings['AUPTAP_use_exif_gps']=$AUPTAP_use_exif_gps;
		$AUPTAP_settings['AUPTAP_use_gps_google_maps']=$AUPTAP_use_gps_google_maps;
		$AUPTAP_settings['AUPTAP_default_google_maps_api_key']=$AUPTAP_default_google_maps_api_key;
		$AUPTAP_settings['AUPTAP_use_image_name_as_title']=$AUPTAP_use_image_name_as_title;
		$AUPTAP_settings['AUPTAP_capitalization']=$AUPTAP_capitalization;
		$AUPTAP_settings['AUPTAP_remove_hyphens_to_title']=$AUPTAP_remove_hyphens_to_title;
		$AUPTAP_settings['AUPTAP_remove_underscores_to_title']=$AUPTAP_remove_underscores_to_title;
		$AUPTAP_settings['AUPTAP_remove_fullstop_to_title']=$AUPTAP_remove_fullstop_to_title;
		$AUPTAP_settings['AUPTAP_remove_commas_to_title']=$AUPTAP_remove_commas_to_title;
		$AUPTAP_settings['AUPTAP_remove_apostrophe_to_title']=$AUPTAP_remove_apostrophe_to_title;
		$AUPTAP_settings['AUPTAP_remove_tilde_to_title']=$AUPTAP_remove_tilde_to_title;
		$AUPTAP_settings['AUPTAP_remove_plus_to_title']=$AUPTAP_remove_plus_to_title;
		$AUPTAP_settings['AUPTAP_remove_pound_to_title']=$AUPTAP_remove_pound_to_title;
		$AUPTAP_settings['AUPTAP_remove_ampersand_to_title']=$AUPTAP_remove_ampersand_to_title;
		$AUPTAP_settings['AUPTAP_remove_numbers_to_title']=$AUPTAP_remove_numbers_to_title;
		$AUPTAP_settings['AUPTAP_remove_round_brackets_to_title']=$AUPTAP_remove_round_brackets_to_title;
		$AUPTAP_settings['AUPTAP_remove_square_brackets_to_title']=$AUPTAP_remove_square_brackets_to_title;
		$AUPTAP_settings['AUPTAP_remove_curly_brackets_to_title']=$AUPTAP_remove_curly_brackets_to_title;
		$AUPTAP_settings['AUPTAP_remove_custom_filter_to_title']=$AUPTAP_remove_custom_filter_to_title;
		$AUPTAP_settings['AUPTAP_image_title_settings']=$AUPTAP_image_title_settings;
		$AUPTAP_settings['AUPTAP_image_alt_text_settings']=$AUPTAP_image_alt_text_settings;
		$AUPTAP_settings['AUPTAP_image_caption_settings']=$AUPTAP_image_caption_settings;
		$AUPTAP_settings['AUPTAP_image_description_settings']=$AUPTAP_image_description_settings;	
		
		
		
		$AUPTAP_settings['AUPTAP_default_title']=$AUPTAP_default_title;
		
		$AUPTAP_settings['AUPTAP_text_custom_attribute_title']=$AUPTAP_text_custom_attribute_title;
		$AUPTAP_settings['AUPTAP_text_custom_attribute_alt_text']=$AUPTAP_text_custom_attribute_alt_text;
		$AUPTAP_settings['AUPTAP_text_custom_attribute_caption']=$AUPTAP_text_custom_attribute_caption;
		$AUPTAP_settings['AUPTAP_text_custom_attribute_description']=$AUPTAP_text_custom_attribute_description;
		
		$AUPTAP_settings['AUPTAP_add_alt_from_image_to_alt']=$AUPTAP_add_alt_from_image_to_alt;
		$AUPTAP_settings['AUPTAP_add_image_title_to_post_html']=$AUPTAP_add_image_title_to_post_html;
		$AUPTAP_settings['AUPTAP_generate_title']=$AUPTAP_generate_title;
		$AUPTAP_settings['AUPTAP_generate_title_with_identity']=$AUPTAP_generate_title_with_identity;
		$AUPTAP_settings['AUPTAP_generate_title_identity_based_on_gender']=$AUPTAP_generate_title_identity_based_on_gender;
		$AUPTAP_settings['AUPTAP_generate_title_identity_based_on_order_of_automatic_detection']=$AUPTAP_generate_title_identity_based_on_order_of_automatic_detection;
		$AUPTAP_settings['AUPTAP_generate_title_identity_based_on_speech_community']=$AUPTAP_generate_title_identity_based_on_speech_community;
		$AUPTAP_settings['AUPTAP_generate_title_identity_speech_community']=$AUPTAP_generate_title_identity_speech_community;
		$AUPTAP_settings['AUPTAP_generate_title_identity_with_lastname']=$AUPTAP_generate_title_identity_with_lastname;
		$AUPTAP_settings['AUPTAP_generate_title_identity_male_gender_tags']=$AUPTAP_generate_title_identity_male_gender_tags;
		$AUPTAP_settings['AUPTAP_generate_title_identity_female_gender_tags']=$AUPTAP_generate_title_identity_female_gender_tags;
		$AUPTAP_settings['AUPTAP_generate_title_identity_group_of_people_tags']=$AUPTAP_generate_title_identity_group_of_people_tags;
		$AUPTAP_settings['AUPTAP_generate_title_identity_group_of_people_male_amount']=$AUPTAP_generate_title_identity_group_of_people_male_amount;
		$AUPTAP_settings['AUPTAP_generate_title_identity_group_of_people_female_amount']=$AUPTAP_generate_title_identity_group_of_people_female_amount;
		$AUPTAP_settings['AUPTAP_generate_title_identity_couple_tags']=$AUPTAP_generate_title_identity_couple_tags;
		$AUPTAP_settings['AUPTAP_generate_title_identity_gender_of_couple']=$AUPTAP_generate_title_identity_gender_of_couple;
		$AUPTAP_settings['AUPTAP_generate_title_identity_child_tags']=$AUPTAP_generate_title_identity_child_tags;
		$AUPTAP_settings['AUPTAP_generate_title_identity_gender_of_child']=$AUPTAP_generate_title_identity_gender_of_child;
		$AUPTAP_settings['AUPTAP_generate_title_identity_child_male_front_text']=$AUPTAP_generate_title_identity_child_male_front_text;
		$AUPTAP_settings['AUPTAP_generate_title_identity_child_female_front_text']=$AUPTAP_generate_title_identity_child_female_front_text;
		$AUPTAP_settings['AUPTAP_generate_title_identity_child_male_post_text']=$AUPTAP_generate_title_identity_child_male_post_text;
		$AUPTAP_settings['AUPTAP_generate_title_identity_child_female_post_text']=$AUPTAP_generate_title_identity_child_female_post_text;
		$AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname']=$AUPTAP_generate_title_identity_first_letter_in_firstname;
		$AUPTAP_settings['AUPTAP_generate_title_identity_min_letters_in_firstname']=$AUPTAP_generate_title_identity_min_letters_in_firstname;
		$AUPTAP_settings['AUPTAP_generate_title_identity_max_letters_in_firstname']=$AUPTAP_generate_title_identity_max_letters_in_firstname;
		$AUPTAP_settings['AUPTAP_generate_title_identity_popularity_of_firstname']=$AUPTAP_generate_title_identity_popularity_of_firstname;
		$AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname']=$AUPTAP_generate_title_identity_first_letter_in_lastname;
		$AUPTAP_settings['AUPTAP_generate_title_identity_min_letters_in_lastname']=$AUPTAP_generate_title_identity_min_letters_in_lastname;
		$AUPTAP_settings['AUPTAP_generate_title_identity_max_letters_in_lastname']=$AUPTAP_generate_title_identity_max_letters_in_lastname;
		$AUPTAP_settings['AUPTAP_generate_title_identity_popularity_of_lastname']=$AUPTAP_generate_title_identity_popularity_of_lastname;
		$AUPTAP_settings['AUPTAP_default_text_content']=$AUPTAP_default_text_content;
		$AUPTAP_settings['AUPTAP_add_exif_to_default_content']=$AUPTAP_add_exif_to_default_content;
		$AUPTAP_settings['AUPTAP_default_long_exposure_categories']=$AUPTAP_default_long_exposure_categories;
		$AUPTAP_settings['AUPTAP_default_colors_categories']=$AUPTAP_default_colors_categories;
		$AUPTAP_settings['AUPTAP_default_bw_categories']=$AUPTAP_default_bw_categories;
		$AUPTAP_settings['AUPTAP_default_analog_categories']=$AUPTAP_default_analog_categories;
		$AUPTAP_settings['AUPTAP_default_analog_medium_format_categories']=$AUPTAP_default_analog_medium_format_categories;
		$AUPTAP_settings['AUPTAP_default_analog_colors_categories']=$AUPTAP_default_analog_colors_categories;
		$AUPTAP_settings['AUPTAP_default_analog_bw_categories']=$AUPTAP_default_analog_bw_categories;
		$AUPTAP_settings['AUPTAP_default_square_categories']=$AUPTAP_default_square_categories;
		$AUPTAP_settings['AUPTAP_default_24x36_categories']=$AUPTAP_default_24x36_categories;
		$AUPTAP_settings['AUPTAP_default_6x5_categories']=$AUPTAP_default_6x5_categories;
		$AUPTAP_settings['AUPTAP_default_6x7_categories']=$AUPTAP_default_6x7_categories;
		$AUPTAP_settings['AUPTAP_default_6x17_categories']=$AUPTAP_default_6x17_categories;
		$AUPTAP_settings['AUPTAP_default_XPAN_categories']=$AUPTAP_default_XPAN_categories;
		$AUPTAP_settings['AUPTAP_default_categories']=$AUPTAP_default_categories;
		$AUPTAP_settings['AUPTAP_default_ultra_wide_angle_tags']=$AUPTAP_default_ultra_wide_angle_tags;
		$AUPTAP_settings['AUPTAP_default_wide_angle_tags']=$AUPTAP_default_wide_angle_tags;
		$AUPTAP_settings['AUPTAP_default_standard_tags']=$AUPTAP_default_standard_tags;
		$AUPTAP_settings['AUPTAP_default_telephoto_tags']=$AUPTAP_default_telephoto_tags;
		$AUPTAP_settings['AUPTAP_default_super_telephoto_tags']=$AUPTAP_default_super_telephoto_tags;
		$AUPTAP_settings['AUPTAP_default_square_tags']=$AUPTAP_default_square_tags;
		$AUPTAP_settings['AUPTAP_default_24x36_tags']=$AUPTAP_default_24x36_tags;
		$AUPTAP_settings['AUPTAP_default_6x5_tags']=$AUPTAP_default_6x5_tags;
		$AUPTAP_settings['AUPTAP_default_6x7_tags']=$AUPTAP_default_6x7_tags;
		$AUPTAP_settings['AUPTAP_default_6x17_tags']=$AUPTAP_default_6x17_tags;
		$AUPTAP_settings['AUPTAP_default_XPAN_tags']=$AUPTAP_default_XPAN_tags;
		$AUPTAP_settings['AUPTAP_default_long_exposure_tags']=$AUPTAP_default_long_exposure_tags;
		$AUPTAP_settings['AUPTAP_default_portrait_tags']=$AUPTAP_default_portrait_tags;
		$AUPTAP_settings['AUPTAP_default_landscape_tags']=$AUPTAP_default_landscape_tags;
		$AUPTAP_settings['AUPTAP_default_spring_tags']=$AUPTAP_default_spring_tags;
		$AUPTAP_settings['AUPTAP_default_summer_tags']=$AUPTAP_default_summer_tags;
		$AUPTAP_settings['AUPTAP_default_autumn_tags']=$AUPTAP_default_autumn_tags;
		$AUPTAP_settings['AUPTAP_default_winter_tags']=$AUPTAP_default_winter_tags;
		$AUPTAP_settings['AUPTAP_default_morning_tags']=$AUPTAP_default_morning_tags;
		$AUPTAP_settings['AUPTAP_default_afternoon_tags']=$AUPTAP_default_afternoon_tags;
		$AUPTAP_settings['AUPTAP_default_night_tags']=$AUPTAP_default_night_tags;
		$AUPTAP_settings['AUPTAP_default_colors_tags']=$AUPTAP_default_colors_tags;
		$AUPTAP_settings['AUPTAP_default_bw_tags']=$AUPTAP_default_bw_tags;
		$AUPTAP_settings['AUPTAP_default_analog_tags']=$AUPTAP_default_analog_tags;
		$AUPTAP_settings['AUPTAP_default_analog_medium_format_tags']=$AUPTAP_default_analog_medium_format_tags;
		$AUPTAP_settings['AUPTAP_default_analog_colors_tags']=$AUPTAP_default_analog_colors_tags;
		$AUPTAP_settings['AUPTAP_default_analog_bw_tags']=$AUPTAP_default_analog_bw_tags;
		$AUPTAP_settings['AUPTAP_default_tags']=$AUPTAP_default_tags;
		$AUPTAP_settings['AUPTAP_default_href_class']=$AUPTAP_default_href_class;
		
		update_option('auto_upload_photo_tag_and_post', $AUPTAP_settings);
        if (isset($AUPTAP_post_data['auxtap_tag_strategy']) || isset($AUPTAP_post_data['auxtap_max_ai_tags']) || isset($AUPTAP_post_data['auxtap_tag_limit_enabled'])) {
            $ai_general = get_option('auxtap_ai_settings', array());
            if (!is_array($ai_general)) { $ai_general = array(); }
            $ai_general['tag_limit_enabled'] = isset($AUPTAP_post_data['auxtap_tag_limit_enabled']) ? 'Y' : 'N';
            $requested_limit = isset($AUPTAP_post_data['auxtap_max_ai_tags']) ? absint($AUPTAP_post_data['auxtap_max_ai_tags']) : 12;
            $ai_general['max_ai_tags'] = in_array($requested_limit, array(5,8,10,12,15,20,30), true) ? $requested_limit : 12;
            $requested_strategy = isset($AUPTAP_post_data['auxtap_tag_strategy']) ? sanitize_key((string) $AUPTAP_post_data['auxtap_tag_strategy']) : 'balanced';
            $ai_general['tag_strategy'] = in_array($requested_strategy, array('balanced','editorial','technical','no_technical','random'), true) ? $requested_strategy : 'balanced';
            update_option('auxtap_ai_settings', $ai_general, false);
        }


	}
// Automatic backups are handled by AUPTAP_backup_after_plugin_upgrade() on
// WordPress's completed plugin-upgrade event. Never create/rotate backups as a
// side effect of viewing or repeatedly submitting this settings screen.


## ===================================
## ### PLUGIN DATA IMPORT
## ===================================
 

if($AUPTAP_valid_form_request && isset($AUPTAP_post_data['AUPTAP_import_plugin_settings_from_file_button'])){ //import plugin settings
	if(current_user_can('manage_options') && isset($AUPTAP_post_data['AUPTAP_export_import_plugin_data_hash']) && wp_verify_nonce(sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_export_import_plugin_data_hash']), 'AUPTAP_export_import_plugin_data_nonce')){
		AUPTAP_import_plugin_data_from_file(isset($AUPTAP_files_data['AUPTAP_import_plugin_settings_file']) && is_array($AUPTAP_files_data['AUPTAP_import_plugin_settings_file']) ? $AUPTAP_files_data['AUPTAP_import_plugin_settings_file'] : array(), 1);
		header("Refresh: 5"); // here 0 is in seconds
	} //-nonce check
	else{ //the nonce is invalid
		wp_die(esc_html($AUPTAP_invalid_nonce_message));
	}

}

if($AUPTAP_valid_form_request && isset($AUPTAP_post_data['AUPTAP_import_tags_based_on_filenametags_based_on_filename_sets_from_file_button'])){ //import tags based on filename settings
	if(current_user_can('manage_options') && isset($AUPTAP_post_data['AUPTAP_export_import_plugin_data_hash']) && wp_verify_nonce(sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_export_import_plugin_data_hash']), 'AUPTAP_export_import_plugin_data_nonce')){
		AUPTAP_import_plugin_data_from_file(isset($AUPTAP_files_data['AUPTAP_import_tags_based_on_filename_sets_file']) && is_array($AUPTAP_files_data['AUPTAP_import_tags_based_on_filename_sets_file']) ? $AUPTAP_files_data['AUPTAP_import_tags_based_on_filename_sets_file'] : array(), 2);
		header("Refresh: 5"); // here 0 is in seconds
	} //-nonce check
	else{ //the nonce is invalid
		wp_die(esc_html($AUPTAP_invalid_nonce_message));
	}

}





## ===================================
## ### PLUGIN DATA EXPORT
## ===================================

if($AUPTAP_valid_form_request && isset($AUPTAP_post_data['AUPTAP_export_plugin_settings_json_button'])){ //export plugin settings - JSON
	if(current_user_can('manage_options') && isset($AUPTAP_post_data['AUPTAP_export_import_plugin_data_hash']) && wp_verify_nonce(sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_export_import_plugin_data_hash']), 'AUPTAP_export_import_plugin_data_nonce')){
		AUPTAP_export_plugin_data(1, 1);
	} //-nonce check
	else{ //the nonce is invalid
		wp_die(esc_html($AUPTAP_invalid_nonce_message));
	}
}

if($AUPTAP_valid_form_request && isset($AUPTAP_post_data['AUPTAP_export_tags_based_on_filename_settings_json_button'])){ //export tags based on filename settings - JSON
	if(current_user_can('manage_options') && isset($AUPTAP_post_data['AUPTAP_export_import_plugin_data_hash']) && wp_verify_nonce(sanitize_text_field((string) $AUPTAP_post_data['AUPTAP_export_import_plugin_data_hash']), 'AUPTAP_export_import_plugin_data_nonce')){
		AUPTAP_export_plugin_data(2, 1);
	} //-nonce check
	else{ //the nonce is invalid
		wp_die(esc_html($AUPTAP_invalid_nonce_message));
	}
}



?>


<div id="AUPTAP-CSS" class="wrap">
	

	
	
	  <h1>PixToArticle&nbsp;<?php echo esc_html(AUPTAP_VERSION); ?></h1>
	 
	  
	  <h3>PixToArticle is installed and working correctly.</h3>
	  <p>This plugin will save you time when uploading a photo, it will automagically add categories and tags as you wish it for each photography sent to your media gallery. Each time after uploading a media file, one post will be created with attached this uploaded photo. </p>
	  <p>This is a major revision in the way the plugin works. <a href="mailto:dufour_l@hotmail.com">Please report all bugs</a> as soon as possible. </p>
	  <p><br><br></p>


<?php
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only settings-tab selector; no data is changed.
            $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'general_options';
            AUPTAP_admin_tabs($tab);
            if ($tab === 'ai_analysis') {
                AUPTAP_ai_render_settings_page(true);
                echo '</div>';
                return;
            }
?>
	  
	  
	  <div id="poststuff">
	  <form method="post" action="" enctype="multipart/form-data" >
	  
<?php	  
	  // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only settings-tab selector; no data is changed.
	  if(isset($_GET['tab'])) {
						$tab = sanitize_key(wp_unslash($_GET['tab'])); 
					}
					else {
						$tab = 'general_options'; 
					}
		
?>	  

		

	  
	  <div class="auxtap-settings-panels">
	  
<?php

switch($tab) {
					

						case 'general_options':

						$display_general_options="display: bloc;";
						$display_media_options="display: none;";
						$display_image_filename_options="display: none;";
						$display_photo_options="display: none;";
						$display_digital_photo_options="display: none;";
						$display_analog_photo_options="display: none;";
						$display_filename_keywords_photo_options="display: none;";
						$display_backup_options="display: none;";
						
						
						break;

						case 'media_options':
						
						$display_media_options="display: bloc;";
						$display_general_options="display: none;";
						$display_image_filename_options="display: none;";
						$display_photo_options="display: none;";
						$display_digital_photo_options="display: none;";
						$display_analog_photo_options="display: none;";
						$display_filename_keywords_photo_options="display: none;";
						$display_backup_options="display: none;";
						
						
						
						break;



						case 'backup_options':
						
						$display_general_options="display: none;";
						$display_media_options="display: none;";
						$display_image_filename_options="display: none;";
						$display_photo_options="display: none;";
						$display_digital_photo_options="display: none;";
						$display_analog_photo_options="display: none;";
						$display_filename_keywords_photo_options="display: none;";
						$display_backup_options="display: bloc;";
						
						
						
						break;


						case 'image_filename_options':
						
						$display_general_options="display: none;";
						$display_media_options="display: none;";
						$display_image_filename_options="display: bloc;";
						$display_photo_options="display: none;";
						$display_digital_photo_options="display: none;";
						$display_analog_photo_options="display: none;";
						$display_filename_keywords_photo_options="display: none;";
						$display_backup_options="display: none;";						
						
						break;

						case 'photo_options':
												
						$display_general_options="display: none;";
						$display_media_options="display: none;";
						$display_image_filename_options="display: none;";
						$display_photo_options="display: bloc;";
						$display_digital_photo_options="display: none;";
						$display_analog_photo_options="display: none;";
						$display_filename_keywords_photo_options="display: none;";
						$display_backup_options="display: none;";
						
						break;

						case 'digital_photo_options':
						
						$display_general_options="display: none;";
						$display_media_options="display: none;";
						$display_image_filename_options="display: none;";
						$display_photo_options="display: none;";
						$display_digital_photo_options="display: bloc;";
						$display_analog_photo_options="display: none;";
						$display_filename_keywords_photo_options="display: none;";
						$display_backup_options="display: none;";
						
						break;


						case 'analog_photo_options':
						
						$display_general_options="display: none;";
						$display_media_options="display: none;";
						$display_image_filename_options="display: none;";
						$display_photo_options="display: none;";
						$display_digital_photo_options="display: none;";
						$display_analog_photo_options="display: bloc;";
						$display_filename_keywords_photo_options="display: none;";
						$display_backup_options="display: none;";
						
						break;


						case 'filename_keywords_photo_options':
						
						$display_general_options="display: none;";
						$display_media_options="display: none;";
						$display_image_filename_options="display: none;";
						$display_photo_options="display: none;";
						$display_digital_photo_options="display: none;";
						$display_analog_photo_options="display: none;";
						$display_filename_keywords_photo_options="display: bloc;";
						$display_backup_options="display: none;";
						
						break;

					}


?>	  
	  
	  
	  
		<input type="hidden" name="action" value="update" />
		<?php wp_nonce_field( 'auto_upload_photo_tag_and_post', 'AUPTAP_nonce' ); ?>
		

		<?php include('auto-upload-photo-tag-and-post-general-options.php'); ?>
		
		<?php include('auto-upload-photo-tag-and-post-media-options.php'); ?>

		<?php include('auto-upload-photo-tag-and-post-backup-options.php'); ?>
	
		<?php include('auto-upload-photo-tag-and-post-image-filename-options.php'); ?>
		
		<?php include('auto-upload-photo-tag-and-post-digital-photo-options.php'); ?>
		
		<?php include('auto-upload-photo-tag-and-post-analog-photo-options.php'); ?>
		
		<?php include('auto-upload-photo-tag-and-post-filename-keywords-photo-options.php'); ?>
		

		
		
		
		
		
		
		
	  <?php wp_nonce_field('AUPTAP_export_import_plugin_data_nonce','AUPTAP_export_import_plugin_data_hash'); ?>
	  
	  </div>
	  <p>
		  <input type="submit" name="Submit" class="button-primary" value="<?php echo esc_attr__('Save Changes', 'pixtoarticle'); ?>" />
		</p>
	  
	  </form>
  </div>

<?php
}


## ===================================
## ### AUPTAP_custom_patterns_list
##
## Patterns for custom attribute
##
## =================================== 

function AUPTAP_custom_patterns_list() {
	
	$available_patterns = array(
		'filename'			=> __( 'Image filename', 'pixtoarticle' ),
		'posttitle'			=> __( 'Title of the post, page where the image is used', 'pixtoarticle' ),
		'sitetitle'			=> __( 'Site Title defined in WordPress General Settings', 'pixtoarticle' ),
		'category'			=> __( 'Post Category', 'pixtoarticle' ),
		'tag'				=> __( 'Post Tag', 'pixtoarticle' ),
		'excerpt'			=> __( 'Excerpt short description', 'pixtoarticle' ),
		'author'	=> __( 'Copy the author name from the option Post As', 'pixtoarticle' ),
	);
	
	/**
	 * Filter the custom attribute tags. 
	 * Used to add custom tags like %yoastfocuskw% and %rankmathfocuskw% dynamically. 
	 * 
	 * @since 3.1
	 * 
	 * @param $available_patterns (array) Array containing all custom attribute patterns.
	 */
	return apply_filters( 'AUPTAP_custom_attribute_patterns_list', $available_patterns );
}


## ===================================
## ### AUPTAP_custom_patterns_ui_buttons
##
## @param $data_attribute string The attribute for which the UI will be used for.data-attribute will be different for each attribute.
##
## =================================== 
function AUPTAP_custom_patterns_ui_buttons( $data_attribute ) {
	?>
<div class="AUPTAP-custom-attribute-tags">
	<?php
	$available_patterns = AUPTAP_custom_patterns_list();

	if ( ! empty( $available_patterns ) ) :
		?>
		<p><?php echo 'Available patterns:' ; ?></p>
		<p><?php echo 'The following patterns when used in a custom attribute will be replaced with their corresponding value.'; ?></p>
		<ul class="AUPTAP-available-custom-attribute-tags" role="list">
			<?php
			foreach ( $available_patterns as $pattern => $explanation ) {
				?>
				<li>
					<button type="button"
						class="button button-secondary"
						data-attribute="<?php echo esc_attr($data_attribute); ?>"
						title ="<?php echo esc_attr( $explanation ); ?>"
						aria-label="<?php echo esc_attr( $explanation ); ?>">
						<?php echo esc_html('%' . $pattern . '%'); ?>
					</button>
				</li>
				<?php
			}
			?>
		</ul>
		<p><?php echo esc_html(AUPTAP_admin_legacy_label('For example, if you set this custom pattern: Copyright %author% - %posttitle%, %posttitle% will be replaced by the title of the post containing the image, and the copyright will use the name specified in the Post as option.', 'Par exemple, avec le motif personnalisé « Copyright %author% - %posttitle% », %posttitle% sera remplacé par le titre de l’article contenant l’image et le crédit photo utilisera le nom indiqué dans l’option « Publier en tant que ».')); ?></p>
	<?php endif; ?>
</div>
	<?php
}










## ===================================
## ### MENU LINK
## ===================================

function AUPTAP_menu_link() {
   $settings_page = add_options_page('PixToArticle', 'PixToArticle', 'manage_options', 'pixtoarticle', 'AUPTAP_control_ui');
   //add_action("load-{$settings_page}", 'AUPTAP_load_settings_page'); // Add action for tab submitting and saving
}

/**
 * Create the configured safety backups only when WordPress actually completes
 * an update of this plugin. This prevents visits/forged requests to the
 * settings page from rotating the backup retention set.
 *
 * @param WP_Upgrader $upgrader   Upgrader instance.
 * @param array      $hook_extra Upgrade context supplied by WordPress.
 */
function AUPTAP_backup_after_plugin_upgrade( $upgrader, $hook_extra ) {
    if ( ! is_array( $hook_extra ) || 'update' !== ( $hook_extra['action'] ?? '' ) || 'plugin' !== ( $hook_extra['type'] ?? '' ) ) {
        return;
    }
    $plugin_basename = plugin_basename( __FILE__ );
    $updated_plugins = array();
    if ( isset( $hook_extra['plugins'] ) && is_array( $hook_extra['plugins'] ) ) {
        $updated_plugins = $hook_extra['plugins'];
    } elseif ( isset( $hook_extra['plugin'] ) && is_string( $hook_extra['plugin'] ) ) {
        $updated_plugins = array( $hook_extra['plugin'] );
    }
    if ( ! in_array( $plugin_basename, $updated_plugins, true ) || ! current_user_can( 'manage_options' ) ) {
        return;
    }
    $settings = get_option( 'auto_upload_photo_tag_and_post', array() );
    if ( ! is_array( $settings ) || 'Y' !== ( $settings['AUPTAP_export_plugin_data_after_update'] ?? 'N' ) ) {
        return;
    }
    $settings_backup = AUPTAP_export_plugin_data( 1, 1, 0 );
    $filename_rules_backup = AUPTAP_export_plugin_data( 2, 1, 0 );
    if ( false === $settings_backup || false === $filename_rules_backup ) {
        update_option( 'pixtoarticle_last_upgrade_backup_status', array( 'success' => false, 'timestamp' => time() ), false );
        return;
    }
    update_option( 'pixtoarticle_last_upgrade_backup_status', array( 'success' => true, 'timestamp' => time() ), false );
}
add_action( 'upgrader_process_complete', 'AUPTAP_backup_after_plugin_upgrade', 10, 2 );


## ===================================
## ### AUPTAP_enqueue_js_and_css
##
## Used for styling the plugin
##
### ===================================


/**
 * Read the site's explicit Google Maps opt-in and locally configured API key.
 * The key is not stored in generated post content; it is supplied at render
 * time only after the administrator has enabled Maps and configured a key.
 */
function AUPTAP_google_maps_frontend_settings() {
    $settings = get_option( 'auto_upload_photo_tag_and_post', array() );
    if ( ! is_array( $settings ) ) {
        $settings = array();
    }

    $enabled = isset( $settings['AUPTAP_use_gps_google_maps'] )
        && 'Y' === (string) $settings['AUPTAP_use_gps_google_maps'];
    $api_key = isset( $settings['AUPTAP_default_google_maps_api_key'] )
        && is_scalar( $settings['AUPTAP_default_google_maps_api_key'] )
        ? trim( (string) $settings['AUPTAP_default_google_maps_api_key'] )
        : '';

    return array( 'enabled' => $enabled, 'api_key' => $api_key );
}

/** Detect legacy inline Maps code saved by older plugin versions. */
function AUPTAP_has_legacy_google_maps_code( $content ) {
    if ( ! is_string( $content ) ) { return false; }
    $prefix = '(?:apaiu|apaui|apiau|AUPTAP)';
    $has_initializer = preg_match( '/(?:function\s+)?' . $prefix . '_InitializeGoogleMaps\s*\(/i', $content );
    $has_loader = preg_match( '/' . $prefix . '_LoadGoogleMapsScript\b/i', $content );
    return (bool) ( $has_initializer && $has_loader );
}

/** Remove legacy executable code and map placeholders whenever Maps is off. */
function AUPTAP_google_maps_content_gate( $content, $force_disabled = false ) {
    if ( is_admin() || ! is_string( $content ) ) { return $content; }
    $settings = AUPTAP_google_maps_frontend_settings();
    // Never execute third-party map resources in feeds or excerpts. A feed or
    // excerpt is not a full map view and should not trigger a Google request.
    $maps_allowed = ! $force_disabled && ! is_feed() && $settings['enabled'] && $settings['api_key'] !== '';
    if ( $maps_allowed ) { return $content; }

    // Remove inline or directly embedded Google Maps resources in both single
    // posts and archive excerpts/content. The previous is_singular() guard left
    // legacy scripts executable on category, tag, date and home archives.
    $clean = preg_replace( '/<script\b(?=[^>]*\bsrc\s*=\s*["\'][^"\']*(?:maps\.googleapis\.com|maps\.gstatic\.com|maps\.google\.com|google\.com\/maps))[^>]*>[\s\S]*?<\/script\s*>/i', '', $content );
    if ( ! is_string( $clean ) ) { $clean = $content; }
    // Remove script blocks that call the Maps API or contain old plugin map
    // initializers, even when the API URL is assembled dynamically.
    $clean = preg_replace( '/<script\b[^>]*>[\s\S]*?(?:maps\.googleapis\.com|google\.maps\.|(?:apaiu|apaui|apiau|AUPTAP)_(?:InitializeGoogleMaps|LoadGoogleMapsScript))[\s\S]*?<\/script\s*>/i', '', $clean );
    if ( ! is_string( $clean ) ) { $clean = $content; }
    // Also suppress Google Maps iframe/static-map embeds while opt-out is active.
    $clean = preg_replace( '/<iframe\b(?=[^>]*src=["\'][^"\']*(?:google\.[^"\']*\/maps|maps\.googleapis\.com))[^>]*>[\s\S]*?<\/iframe\s*>/i', '', $clean );
    $clean = preg_replace( '/<(?:img|source)\b(?=[^>]*src=["\'][^"\']*maps\.googleapis\.com\/maps\/api\/staticmap)[^>]*\/?\s*>/i', '', $clean );
    if ( ! is_string( $clean ) ) { $clean = $content; }
    // Remove the legacy loader/initializer and the map containers but preserve
    // the surrounding photograph and article text.
    $prefix = '(?:apaiu|apaui|apiau|AUPTAP)';
    $legacy_script = '/(?:<script\b[^>]*>\s*|&lt;script\b[^&]*&gt;\s*)?(?:function\s+)?' . $prefix . '_InitializeGoogleMaps\s*\(.*?window\.onload\s*=\s*' . $prefix . '_LoadGoogleMapsScript\s*;?\s*(?:<\/script>|&lt;\/script&gt;)?/is';
    $clean = preg_replace( $legacy_script, '', $clean );
    if ( ! is_string( $clean ) ) { $clean = $content; }
    $clean = preg_replace( '/<div\b(?=[^>]*(?:class=["\'][^"\']*AUPTAP-google-map|id=["\'](?:apaiu|apaui|apiau|AUPTAP)_googleMapDiv))[^>]*>\s*<\/div>/i', '', $clean );
    if ( ! is_string( $clean ) ) { $clean = $content; }
    // A map placeholder in a teaser has no useful interactive context. Remove
    // it too, so archives and manually supplied excerpts remain clean.
    if ( $force_disabled ) {
        $clean = preg_replace( '/<div\b(?=[^>]*class=["\'][^"\']*AUPTAP-google-map)[^>]*>[\s\S]*?<\/div\s*>/i', '', $clean );
    }
    return is_string( $clean ) ? $clean : $content;
}
add_filter( 'the_content', 'AUPTAP_google_maps_content_gate', 8 );

/** Remove legacy Google Maps code from excerpts even when full maps are enabled. */
function AUPTAP_google_maps_excerpt_gate( $excerpt ) {
    return AUPTAP_google_maps_content_gate( $excerpt, true );
}
add_filter( 'the_excerpt', 'AUPTAP_google_maps_excerpt_gate', 8 );

/** Convert old map JavaScript into a safe, key-free map placeholder. */
function AUPTAP_legacy_google_maps_content_compat( $content ) {
    if ( is_admin() || ! is_string( $content ) ) { return $content; }
    if ( ! AUPTAP_has_legacy_google_maps_code( $content ) ) { return $content; }

    $settings = AUPTAP_google_maps_frontend_settings();
    $replacement = '';
    if ( $settings['enabled'] && $settings['api_key'] !== ''
        && preg_match( '/new\s+google\.maps\.LatLng\s*\(\s*(-?(?:\d+(?:\.\d*)?|\.\d+))\s*,\s*(-?(?:\d+(?:\.\d*)?|\.\d+))\s*\)/i', $content, $coordinates ) ) {
        $latitude = (float) $coordinates[1];
        $longitude = (float) $coordinates[2];
        if ( $latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180 ) {
            $replacement = '<div class="AUPTAP-google-map" data-lat="' . esc_attr( (string) $latitude ) . '" data-lng="' . esc_attr( (string) $longitude ) . '" style="width:100%;max-width:500px;height:380px" role="region" aria-label="' . esc_attr__( 'Photo location map', 'pixtoarticle' ) . '"></div>';
        }
    }

    $prefix = '(?:apaiu|apaui|apiau|AUPTAP)';
    $pattern = '/(?:<script\b[^>]*>\s*|&lt;script\b[^&]*&gt;\s*)?(?:function\s+)?' . $prefix . '_InitializeGoogleMaps\s*\(.*?window\.onload\s*=\s*' . $prefix . '_LoadGoogleMapsScript\s*;?\s*(?:<\/script>|&lt;\/script&gt;)?/is';
    $updated = preg_replace( $pattern, $replacement, $content, 1 );
    if ( ! is_string( $updated ) ) { return $content; }
    // The old map div is not needed after conversion; avoid duplicate maps.
    $updated = preg_replace( '/<div\b(?=[^>]*id=["\'](?:apaiu|apaui|apiau|AUPTAP)_googleMapDiv)[^>]*>\s*<\/div>/i', '', $updated );
    return is_string( $updated ) ? $updated : $content;
}
add_filter( 'the_content', 'AUPTAP_legacy_google_maps_content_compat', 9 );

/** Enqueue Maps only for queried content containing a map, with explicit opt-in and key. */
function AUPTAP_enqueue_google_maps_frontend() {
    if ( ! ( is_singular() || is_home() || is_archive() || is_search() ) ) { return; }
    $settings = AUPTAP_google_maps_frontend_settings();
    if ( ! $settings['enabled'] || $settings['api_key'] === '' ) { return; }

    $has_map = false;
    if ( is_singular() ) {
        $current_post = get_post();
        if ( $current_post && is_string( $current_post->post_content ) ) {
            $has_map = false !== strpos( $current_post->post_content, 'AUPTAP-google-map' )
                || AUPTAP_has_legacy_google_maps_code( $current_post->post_content );
        }
    } else {
        global $wp_query;
        if ( isset( $wp_query->posts ) && is_array( $wp_query->posts ) ) {
            foreach ( $wp_query->posts as $query_post ) {
                if ( is_object( $query_post ) && isset( $query_post->post_content ) && is_string( $query_post->post_content )
                    && ( false !== strpos( $query_post->post_content, 'AUPTAP-google-map' ) || AUPTAP_has_legacy_google_maps_code( $query_post->post_content ) ) ) {
                    $has_map = true;
                    break;
                }
            }
        }
    }
    if ( ! $has_map ) { return; }
    wp_enqueue_script( 'auxtap-google-maps', plugins_url( 'assets/js/google-maps.js', __FILE__ ), array(), AUPTAP_VERSION, true );
    wp_localize_script( 'auxtap-google-maps', 'AUPTAPGoogleMaps', array( 'apiKey' => $settings['api_key'] ) );
}
add_action( 'wp_enqueue_scripts', 'AUPTAP_enqueue_google_maps_frontend' );

function AUPTAP_enqueue_js_and_css() {
	
	// Load files only on plugin screens
	$screen = get_current_screen();
//	if ( $screen->id !== "settings_page_image-attributes-from-filename" ) {
//		return;
//	}
	
	// Custom AUPTAP Styling
    wp_enqueue_style( 'AUPTAP-style', plugins_url( '/auto-upload-photo-tag-and-post-style.css', __FILE__ ), '', AUPTAP_VERSION );
	
	// Custom AUPTAP JS
	wp_enqueue_script( 'AUPTAP-js', plugins_url('/auto-upload-photo-tag-and-post.js', __FILE__), array( 'jquery', 'jquery-ui-dialog' ), AUPTAP_VERSION, true );
	
	// jQuery Dialog CSS
	wp_enqueue_style( 'wp-jquery-ui-dialog' );
	

}




  
## ===================================
## ### INIT FUNCTION
## ===================================

if(is_admin()){  
	add_action('admin_menu', 'AUPTAP_menu_link');
	add_action('add_attachment', 'AUPTAP_auto_upload_photo_tag_and_post_upload'); // Wordpress Hook
	add_action('add_attachment', 'AUPTAP_ai_schedule_analysis', 20, 1);
	add_action('admin_init', 'AUPTAP_admin_init_actions');
	add_action('admin_enqueue_scripts', 'AUPTAP_enqueue_js_and_css' );
	}
  // Plugin added to Wordpress plugin architecture





## =========================================================================
## ### HOOKS
## =========================================================================

if ( function_exists('register_activation_hook') ) {
    register_activation_hook(__FILE__, 'AUPTAP_install_plugin');
}


if ( function_exists('register_uninstall_hook') ) {
	register_uninstall_hook(__FILE__, 'AUPTAP_uninstall');
}


