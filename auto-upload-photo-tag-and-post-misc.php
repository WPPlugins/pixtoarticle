<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

## ===================================
## ### GET PLUGIN VERSION
## ===================================

function AUPTAP_get_plugin_version(){ //return plugin version
	if(!function_exists('get_plugin_data')){
		require_once(ABSPATH .'wp-admin/includes/plugin.php');
	}

	$AUPTAP_main_plugin_file = dirname(__FILE__) . '/auto-upload-photo-tag-and-post.php';
	$AUPTAP_plugin_data = get_plugin_data($AUPTAP_main_plugin_file, false, false);
	if (!empty($AUPTAP_plugin_data['Version'])) {
		return $AUPTAP_plugin_data['Version'];
	}
	return defined('AUPTAP_VERSION') ? AUPTAP_VERSION : '';
}


## ===================================
## ### CONVERT TO FLOAT
## ===================================

function AUPTAP_ConvertToFloat($s)
{
	$p="Unable to convert ".$s." value";
	if(preg_match('/(\d+)(?:\s*)([\+\-\*\/])(?:\s*)(\d+)/', $s, $matches) !== FALSE){
		$operator = $matches[2];

		switch($operator){
			case '+':
				$p = $matches[1] + $matches[3];
				break;
			case '-':
				$p = $matches[1] - $matches[3];
				break;
			case '*':
				$p = $matches[1] * $matches[3];
				break;
			case '/':
				$p = $matches[1] / $matches[3];
				break;
		}

    
	}

return $p;

}


## ===================================
## ### AUPTAP_get_list_of_catID
## ===================================

function AUPTAP_get_list_of_catID($list_of_categories)
{
    $list_of_catID = array();

    if (empty($list_of_categories)) {
        return $list_of_catID;
    }

    // Older settings store a comma-separated string; newer/imported settings
    // may already be arrays. Normalize both formats without passing an array
    // to explode() (which is fatal on PHP 8+).
    $category_elements = array();

    $append_category_values = static function ($value) use (&$category_elements, &$append_category_values) {
        if (is_array($value)) {
            foreach ($value as $nested_value) {
                $append_category_values($nested_value);
            }
            return;
        }

        if (!is_string($value) && !is_int($value) && !is_float($value)) {
            return;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return;
        }

        foreach (explode(',', $value) as $category_name) {
            $category_name = trim($category_name);
            if ($category_name !== '') {
                $category_elements[] = $category_name;
            }
        }
    };

    $append_category_values($list_of_categories);

    foreach ($category_elements as $category_element) {
        // Accept an existing category ID as well as the legacy category name.
        if (ctype_digit($category_element)) {
            $category_id = absint($category_element);
            $existing_category = $category_id ? get_term($category_id, 'category') : null;
            if ($existing_category && !is_wp_error($existing_category)) {
                $list_of_catID[] = $category_id;
                continue;
            }
        }

        $cat_ID = get_cat_ID($category_element);
        if ($cat_ID > 0) {
            $list_of_catID[] = (int) $cat_ID;
        }
    }

    return array_values(array_unique($list_of_catID));
}

## ===================================
## ### AUPTAP_EmptyYesOrNo
## ===================================

function AUPTAP_EmptyYesOrNo($Attribute,$AttributeDefault)
{ 

	if (empty($Attribute)) $Attribute=$AttributeDefault;
	if ($Attribute!='Y') $Attribute='N';
	return $Attribute;

}

## ===================================
## ### AUPTAP_EmptyFillValue
## ===================================

function AUPTAP_EmptyFillValue($Attribute,$AttributeDefault)
{ 

	if (empty($Attribute)) $Attribute=$AttributeDefault;
	return $Attribute;

}




## ===================================
## ### AUPTAP_AddTags
## ===================================

function AUPTAP_AddTags($post_id,$TagsToAdd)
{
    $post_id = absint($post_id);
    if (!$post_id || empty($TagsToAdd)) { return; }
    if (is_array($TagsToAdd)) { $image_post_tags = $TagsToAdd; }
    else { $image_post_tags = explode(',', (string) $TagsToAdd); }
    $image_post_tags = array_values(array_filter(array_map('trim', $image_post_tags), 'strlen'));
    if (!$image_post_tags) { return; }

    // During the initial upload, collect candidates instead of applying each
    // source independently. Outside this context retain the legacy behavior.
    if (!empty($GLOBALS['AUPTAP_TAG_COLLECTION_CONTEXT'])
        && (int) $GLOBALS['AUPTAP_TAG_COLLECTION_CONTEXT'] === $post_id) {
        if (!isset($GLOBALS['AUPTAP_TAG_COLLECTION_CANDIDATES']) || !is_array($GLOBALS['AUPTAP_TAG_COLLECTION_CANDIDATES'])) {
            $GLOBALS['AUPTAP_TAG_COLLECTION_CANDIDATES'] = array();
        }
        $GLOBALS['AUPTAP_TAG_COLLECTION_CANDIDATES'] = array_merge($GLOBALS['AUPTAP_TAG_COLLECTION_CANDIDATES'], $image_post_tags);
        return;
    }
    wp_set_post_terms($post_id, $image_post_tags, 'post_tag', true);
}

/** Collect tags whose origin is intrinsically technical (for example named palette colours). */
function AUPTAP_AddTechnicalTags($post_id, $tags)
{
    $post_id = absint($post_id);
    if (!$post_id || empty($tags)) { return; }
    $items = is_array($tags) ? $tags : explode(',', (string) $tags);
    $items = array_values(array_filter(array_map('trim', $items), 'strlen'));
    if (!$items) { return; }
    if (!empty($GLOBALS['AUPTAP_TAG_COLLECTION_CONTEXT']) && (int) $GLOBALS['AUPTAP_TAG_COLLECTION_CONTEXT'] === $post_id) {
        if (!isset($GLOBALS['AUPTAP_TAG_COLLECTION_TECHNICAL']) || !is_array($GLOBALS['AUPTAP_TAG_COLLECTION_TECHNICAL'])) {
            $GLOBALS['AUPTAP_TAG_COLLECTION_TECHNICAL'] = array();
        }
        $GLOBALS['AUPTAP_TAG_COLLECTION_TECHNICAL'] = array_merge($GLOBALS['AUPTAP_TAG_COLLECTION_TECHNICAL'], $items);
        AUPTAP_AddTags($post_id, $items);
        return;
    }
    AUPTAP_AddTags($post_id, $items);
}

/** Merge all AUPTAP-managed automatic tag sources under one global policy. */
function AUPTAP_auto_tags_finalize($attachment_id, $post_id, $new_candidates = array(), $merge_candidates = true)
{
    $attachment_id = absint($attachment_id); $post_id = absint($post_id);
    if (!$attachment_id || !$post_id) { return; }
    $candidates = get_post_meta($attachment_id, '_auxtap_auto_tag_candidates', true);
    if (!is_array($candidates)) { $candidates = array(); }
    if ($merge_candidates && is_array($new_candidates)) { $candidates = array_merge($candidates, $new_candidates); }
    elseif (!$merge_candidates) { $candidates = is_array($new_candidates) ? $new_candidates : array(); }

    $settings = function_exists('AUPTAP_ai_get_settings') ? AUPTAP_ai_get_settings() : array();
    $ai_tags = get_post_meta($attachment_id, '_auxtap_ai_applied_tags', true);
    if (!is_array($ai_tags)) { $ai_tags = array(); }
    $technical_candidates = get_post_meta($attachment_id, '_auxtap_auto_technical_tag_candidates', true);
    if (!is_array($technical_candidates)) { $technical_candidates = array(); }
    if (!empty($GLOBALS['AUPTAP_TAG_COLLECTION_TECHNICAL']) && is_array($GLOBALS['AUPTAP_TAG_COLLECTION_TECHNICAL'])) {
        $technical_candidates = array_merge($technical_candidates, $GLOBALS['AUPTAP_TAG_COLLECTION_TECHNICAL']);
    }
    $limit = isset($settings['max_ai_tags']) ? (int) $settings['max_ai_tags'] : 12;
    $strategy = isset($settings['tag_strategy']) ? $settings['tag_strategy'] : 'balanced';
    $enabled = !isset($settings['tag_limit_enabled']) || $settings['tag_limit_enabled'] === 'Y';

    // Source-aware ordering matters when the global limit is reached. For
    // editorial-oriented strategies, AI visual descriptions must be considered
    // before legacy metadata/filename candidates; otherwise early EXIF tags can
    // occupy every slot and silently exclude all AI suggestions. Technical-first
    // keeps the legacy/EXIF candidates first so camera data retains precedence.
    if (in_array($strategy, array('editorial', 'balanced', 'no_technical'), true)) {
        $ordered_candidates = array_merge($ai_tags, $candidates);
    } else {
        $ordered_candidates = array_merge($candidates, $ai_tags);
    }

    if (function_exists('AUPTAP_ai_clean_editorial_tags')) {
        $selected = AUPTAP_ai_clean_editorial_tags($ordered_candidates, $limit, $strategy, $enabled, $technical_candidates);
    } else { $selected = array_values(array_unique(array_filter(array_map('sanitize_text_field', $ordered_candidates)))); if ($enabled) { $selected = array_slice($selected, 0, max(1, $limit)); } }

    // Preserve every current term not previously recorded as AUPTAP-managed.
    $previous_auto = get_post_meta($attachment_id, '_auxtap_auto_generated_tag_names', true);
    if (!is_array($previous_auto)) { $previous_auto = array(); }
    $previous_keys = array();
    foreach ($previous_auto as $name) { $previous_keys[function_exists('mb_strtolower') ? mb_strtolower((string) $name, 'UTF-8') : strtolower((string) $name)] = true; }
    $current_terms = wp_get_post_terms($post_id, 'post_tag', array('fields' => 'all'));
    $preserved = array();
    if (!is_wp_error($current_terms)) {
        foreach ($current_terms as $term) {
            $key = function_exists('mb_strtolower') ? mb_strtolower($term->name, 'UTF-8') : strtolower($term->name);
            if (!isset($previous_keys[$key])) { $preserved[] = $term->name; }
        }
    }
    $final_names = array_values(array_unique(array_merge($preserved, $selected)));
    $result = wp_set_post_terms($post_id, $final_names, 'post_tag', false);
    if (!is_wp_error($result)) {
        update_post_meta($attachment_id, '_auxtap_auto_tag_candidates', array_values($candidates));
        update_post_meta($attachment_id, '_auxtap_auto_technical_tag_candidates', array_values(array_unique($technical_candidates)));
        update_post_meta($attachment_id, '_auxtap_auto_generated_tag_names', $selected);
    }
    return $result;
}

## ===================================
## ### AUPTAP_AddCategories
## ===================================

function AUPTAP_AddCategories($post_id, $CategoriesToAdd)
{
    $post_id = absint($post_id);
    if (!$post_id || empty($CategoriesToAdd)) {
        return;
    }

    $image_post_categories_id = AUPTAP_get_list_of_catID($CategoriesToAdd);
    if (!empty($image_post_categories_id)) {
        wp_set_post_terms($post_id, $image_post_categories_id, 'category', true);
    }
}



## ===================================
## ### UNINSTALL FUNCTION
## ===================================

function AUPTAP_uninstall() {
	if(!current_user_can('manage_options')) {
		die('Access Denied');
	}
	
	global $wpdb;
  
    $firstname_table = AUPTAP_db_table_identifier( AUPTAP_FIRSTNAME_DB );
    $familyname_table = AUPTAP_db_table_identifier( AUPTAP_FAMILYNAME_DB );
    if ( false !== $firstname_table ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Validated plugin table identifier.
        $wpdb->query( 'DROP TABLE IF EXISTS ' . esc_sql( $firstname_table ) );
    }
    if ( false !== $familyname_table ) {
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange -- Validated plugin table identifier.
        $wpdb->query( 'DROP TABLE IF EXISTS ' . esc_sql( $familyname_table ) );
    }        
	
	delete_option('auto_upload_photo_tag_and_post');

    // Remove credentials and AI accounting data introduced by the 2.4 series.
    // Keep generated posts and attachment analysis metadata: those are editorial
    // content, not plugin configuration, and may still be useful after uninstall.
    foreach (array(
        'auxtap_ai_settings',
        'auxtap_ai_api_key',
        'auxtap_ai_usage_ledger',
        'auxtap_ai_usage_monthly_rollup',
        'auxtap_ai_usage_rollup_version',
    ) as $option_name) {
        delete_option($option_name);
    }

    // Clear retry events from both the current and legacy development hooks.
    if (function_exists('wp_clear_scheduled_hook')) {
        wp_clear_scheduled_hook('AUPTAP_ai_retry_analysis');
        wp_clear_scheduled_hook('AUPTAP_ai_run_analysis');
    }

    // Remove any orphaned per-attachment atomic locks left by an interrupted request.
    // Use delete_option() so persistent object-cache entries are invalidated too.
    foreach (array('auxtap_ai_lock_', 'auxtap_upload_lock_') as $lock_prefix) {
        $lock_pattern = $wpdb->esc_like($lock_prefix) . '%';
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- The statement is intentionally issued through wpdb after preparation; direct SQL is required for this schema, bulk-seed, or atomic-lock operation.
        $lock_option_names = $wpdb->get_col($wpdb->prepare(
            "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
            $lock_pattern
        ));
        if (is_array($lock_option_names)) {
            foreach ($lock_option_names as $lock_option_name) {
                if (is_string($lock_option_name) && strpos($lock_option_name, $lock_prefix) === 0) {
                    delete_option($lock_option_name);
                }
            }
        }
    }

	return;
}


## ===================================
## ### ACTION + META LINKS
## ===================================

function AUPTAP_plugin_action_links($AUPTAP_action_links){
   global $AUPTAP_plugin_basename;
   $settings_url = add_query_arg('page', 'pixtoarticle', admin_url('options-general.php'));
   $AUPTAP_action_links[] = '<a href="' . esc_url($settings_url) . '">' . esc_html__('Settings', 'pixtoarticle') . '</a>';
   return $AUPTAP_action_links;
}

function AUPTAP_plugin_meta_links($AUPTAP_meta_links, $AUPTAP_file){
	global $AUPTAP_plugin_basename;

	if($AUPTAP_file == $AUPTAP_plugin_basename){
		$AUPTAP_meta_links[] = '<a href="https://wordpress.org/support/plugin/pixtoarticle">Support forum</a>';
		$AUPTAP_meta_links[] = '<a href="https://wordpress.org/plugins/pixtoarticle/">FAQ</a>';
	}
	return $AUPTAP_meta_links;
}

function AUPTAP_admin_init_actions(){
	global $pagenow,
	$AUPTAP_plugin_basename;

	if($pagenow == 'plugins.php'){ //page plugins.php is being displayed
		add_filter('plugin_action_links_'. $AUPTAP_plugin_basename, 'AUPTAP_plugin_action_links', 10, 1);
		add_filter('plugin_row_meta', 'AUPTAP_plugin_meta_links', 10, 2);
	}
	
	
}



?>
