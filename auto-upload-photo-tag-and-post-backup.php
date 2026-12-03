<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

/** Initialize and return the WordPress filesystem API for private backup operations.
 * Uses the direct transport when available; no plugin files are modified.
 * @return WP_Filesystem_Base|false
 */
function AUPTAP_get_backup_filesystem() {
    global $wp_filesystem;
    if (!function_exists('WP_Filesystem')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
    }
    if (!function_exists('WP_Filesystem')) { return false; }
    if (!is_object($wp_filesystem) && !WP_Filesystem()) { return false; }
    return is_object($wp_filesystem) ? $wp_filesystem : false;
}



## ===================================
## ### AUPTAP_get_backup_file_name
## ===================================


/**
 * Returns a unique name of a new backup file
 *
 * @param	int			$AUPTAP_data_type	1: settings|2: Tags based on filename|3: groups	
 * @param	int			$AUPTAP_file_format	1: json|2: csv
 * @return	string|bool
 */
function AUPTAP_get_backup_file_name($AUPTAP_data_type, $AUPTAP_file_format){
    global $AUPTAP_backup_file_name_csv_suffix, $AUPTAP_backup_file_name_json_suffix, $AUPTAP_backup_dir_rel_path,
        $AUPTAP_backup_file_name_prefix_plugin_settings, $AUPTAP_backup_file_name_prefix_tags_based_on_filename_settings;

    if (!is_string($AUPTAP_backup_dir_rel_path) || $AUPTAP_backup_dir_rel_path === ''
        || !in_array($AUPTAP_data_type, array(1, 2), true) || !in_array($AUPTAP_file_format, array(1, 2), true)) {
        return false;
    }

    $prefix = ($AUPTAP_data_type === 1) ? $AUPTAP_backup_file_name_prefix_plugin_settings : $AUPTAP_backup_file_name_prefix_tags_based_on_filename_settings;
    $suffix = ($AUPTAP_file_format === 1) ? $AUPTAP_backup_file_name_json_suffix : $AUPTAP_backup_file_name_csv_suffix;

    if (!wp_mkdir_p($AUPTAP_backup_dir_rel_path)) { return false; }
    $filesystem = AUPTAP_get_backup_filesystem();
    if (!$filesystem) { return false; }
    $filesystem->chmod($AUPTAP_backup_dir_rel_path, 0750);

    // Defense in depth for Apache/IIS. Downloads are also served through a capability-checked endpoint.
    $deny_file = trailingslashit($AUPTAP_backup_dir_rel_path) . '.htaccess';
    if (!file_exists($deny_file)) { $filesystem->put_contents($deny_file, "Require all denied\nDeny from all\n", FS_CHMOD_FILE); }
    $index_file = trailingslashit($AUPTAP_backup_dir_rel_path) . 'index.php';
    if (!file_exists($index_file)) { $filesystem->put_contents($index_file, "<?php\n// Silence is golden.\n", FS_CHMOD_FILE); }
    $web_config = trailingslashit($AUPTAP_backup_dir_rel_path) . 'web.config';
    if (!file_exists($web_config)) { $filesystem->put_contents($web_config, '<?xml version="1.0"?><configuration><system.webServer><security><authorization><remove users="*" roles="" verbs="" /><add accessType="Deny" users="*" /></authorization></security></system.webServer></configuration>', FS_CHMOD_FILE); }

    $existing = glob(trailingslashit($AUPTAP_backup_dir_rel_path) . $prefix . '-*_v*' . $suffix);
    $highest_id = 0;
    if (is_array($existing)) {
        foreach ($existing as $path) {
            if (preg_match('/' . preg_quote($prefix, '/') . '-(\d+)_v/', basename($path), $matches)) {
                $highest_id = max($highest_id, (int) $matches[1]);
            }
        }
    }

    return $prefix . '-' . ($highest_id + 1) . '_v' . str_replace('.', '-', AUPTAP_get_plugin_version()) . '_' . time() . $suffix;
}




## ===================================
## ### AUPTAP_export_plugin_data
## ===================================

/** Remove credentials from portable settings backups. */
function AUPTAP_backup_strip_local_secrets($settings) {
    if (!is_array($settings)) { return array(); }
    unset($settings['AUPTAP_default_google_maps_api_key']);
    return $settings;
}

/** Restore portable settings while retaining credentials configured locally. */
function AUPTAP_backup_keep_local_secrets($imported_settings, $local_settings) {
    if (!is_array($imported_settings)) { return array(); }
    $local_key = (is_array($local_settings) && isset($local_settings['AUPTAP_default_google_maps_api_key']) && is_scalar($local_settings['AUPTAP_default_google_maps_api_key']))
        ? (string) $local_settings['AUPTAP_default_google_maps_api_key'] : '';
    if ($local_key !== '') {
        $imported_settings['AUPTAP_default_google_maps_api_key'] = $local_key;
    } else {
        unset($imported_settings['AUPTAP_default_google_maps_api_key']);
    }
    return $imported_settings;
}

/**
 * Apply a related set of options as one logical restore operation.
 * WordPress options are not transactional; on a failed write, restore every
 * option already attempted, including the option whose write may have
 * partially succeeded before returning false.
 *
 * @param array $options Map of option name to new value.
 * @return array {success: bool, rollback_success: bool}
 */
function AUPTAP_restore_options_atomically($options) {
    if (!is_array($options) || !$options) {
        return array('success' => false, 'rollback_success' => true);
    }

    $missing = new stdClass();
    $before = array();
    foreach ($options as $name => $value) {
        if (!is_string($name) || $name === '' || strlen($name) > 191) {
            return array('success' => false, 'rollback_success' => true);
        }
        $before[$name] = get_option($name, $missing);
    }

    $attempted = array();
    foreach ($options as $name => $value) {
        // Record before writing: update_option() may partially mutate storage
        // and still report false (or a database error).
        $attempted[] = $name;
        update_option($name, $value, false);
        $stored = get_option($name, $missing);
        if ($stored !== $value) {
            $rollback_success = true;
            foreach (array_reverse($attempted) as $rollback_name) {
                $previous = $before[$rollback_name];
                if ($previous === $missing) {
                    delete_option($rollback_name);
                    if (get_option($rollback_name, $missing) !== $missing) {
                        $rollback_success = false;
                    }
                } else {
                    update_option($rollback_name, $previous, false);
                    if (get_option($rollback_name, $missing) !== $previous) {
                        $rollback_success = false;
                    }
                }
            }
            return array('success' => false, 'rollback_success' => $rollback_success);
        }
    }

    return array('success' => true, 'rollback_success' => true);
}

/**
 * Exports plugin data to a file
 *
 * @param	int		$AUPTAP_data_type			Data type (1: settings|2: Tags based on filename|3: groups)
 * @param	int		$AUPTAP_file_format		Export type (1: JSON|2: CSV)
 * @param	int		$AUPTAP_display_messages	Display messages (optional, displayed by default)
 * @param	string	$AUPTAP_option_name		Option name (optional)
 * @param	int		$AUPTAP_backup_limit		Backup limit (optional)
 * @return	bool							Export result (true|false)
 */
function AUPTAP_export_plugin_data($AUPTAP_data_type, $AUPTAP_file_format, $AUPTAP_display_messages = 1, $AUPTAP_option_name = false, $AUPTAP_backup_limit = false){
    global $AUPTAP_message_html_prefix_error, $AUPTAP_message_html_prefix_updated, $AUPTAP_message_html_suffix,
        $AUPTAP_backup_dir_rel_path, $AUPTAP_backup_file_name_prefix_plugin_settings, $AUPTAP_backup_file_name_prefix_tags_based_on_filename_settings,
        $AUPTAP_backup_file_name_json_suffix;

    if (!current_user_can('manage_options') || !is_string($AUPTAP_backup_dir_rel_path) || $AUPTAP_backup_dir_rel_path === ''
        || !in_array($AUPTAP_data_type, array(1, 2), true) || $AUPTAP_file_format !== 1) {
        return false;
    }

    $option_name = ($AUPTAP_option_name === false)
        ? (($AUPTAP_data_type === 1) ? 'auto_upload_photo_tag_and_post' : 'AUPTAP_filename_keyword_tag_var')
        : $AUPTAP_option_name;
    $data = get_option($option_name, false);
    // A fresh WordPress installation may not have any filename-to-tag rules yet.
    // An absent/empty rule set is a valid empty state and must not abort the
    // settings page or the automatic backup sequence. Keep missing core settings
    // as a hard failure because those are required for a meaningful recovery.
    if ($AUPTAP_data_type === 2 && (!is_array($data) || empty($data))) {
        $data = array();
    } elseif (!is_array($data) || empty($data)) {
        if ($AUPTAP_display_messages == 1) { echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> No valid settings were available to export.' . $AUPTAP_message_html_suffix); }
        return false;
    }

    // Version 2 backups preserve the legacy settings while also capturing the
    // non-secret AI configuration and usage aggregates. API credentials are
    // deliberately excluded and remain local to the WordPress installation.
    if ($AUPTAP_data_type === 1) {
        // Google Maps keys are legacy credentials stored in the main settings
        // option. Never serialize them into a downloadable backup.
        $data = AUPTAP_backup_strip_local_secrets($data);
        $ai_settings = get_option('auxtap_ai_settings', array());
        if (!is_array($ai_settings)) { $ai_settings = array(); }
        unset($ai_settings['api_key']);
        $data = array(
            '_auxtap_backup' => array('format_version' => 2, 'plugin_version' => AUPTAP_get_plugin_version(), 'created_utc' => gmdate('c'), 'contains_api_key' => false),
            'plugin_settings' => $data,
            'ai_settings' => $ai_settings,
            'ai_usage_ledger' => get_option('auxtap_ai_usage_ledger', array()),
            'ai_usage_monthly_rollup' => get_option('auxtap_ai_usage_monthly_rollup', array()),
            'ai_usage_rollup_version' => get_option('auxtap_ai_usage_rollup_version', ''),
        );
    }

    $filename = AUPTAP_get_backup_file_name($AUPTAP_data_type, 1);
    if (!$filename) { return false; }
    $directory = trailingslashit($AUPTAP_backup_dir_rel_path);
    $path = $directory . $filename;
    $json = function_exists('wp_json_encode') ? wp_json_encode($data) : json_encode($data);
    if (!is_string($json) || $json === '') {
        if ($AUPTAP_display_messages == 1) { echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> The backup data could not be encoded.' . $AUPTAP_message_html_suffix); }
        return false;
    }

    // Write in the same directory, verify byte count and JSON round-trip, then
    // atomically publish the final filename. Interrupted writes never appear
    // as valid backups and cannot replace an existing backup.
    $temporary_path = @tempnam($directory, '.auxtap-backup-');
    if (!$temporary_path) {
        if ($AUPTAP_display_messages == 1) { echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> A temporary backup file could not be created.' . $AUPTAP_message_html_suffix); }
        return false;
    }
    $filesystem = AUPTAP_get_backup_filesystem();
    $written = $filesystem ? $filesystem->put_contents($temporary_path, $json, FS_CHMOD_FILE) : false;
    $readback = ($written && $filesystem) ? $filesystem->get_contents($temporary_path) : false;
    $verified = is_string($readback) && strlen($readback) === strlen($json);
    if ($verified) {
        $decoded = json_decode($readback, true);
        // An empty filename-to-tag ruleset is a legitimate state on a fresh
        // installation. Its JSON representation is [], which must pass the
        // integrity check just like a non-empty settings array.
        $allow_empty_rules = ($AUPTAP_data_type === 2 && is_array($data) && empty($data));
        $verified = (json_last_error() === JSON_ERROR_NONE && is_array($decoded) && (!empty($decoded) || $allow_empty_rules));
    }
    if (!$verified || !$filesystem || !$filesystem->move($temporary_path, $path, false)) {
        if ($filesystem) { $filesystem->delete($temporary_path); } else { wp_delete_file($temporary_path); }
        if ($AUPTAP_display_messages == 1) { echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> The backup failed its integrity check and was not saved.' . $AUPTAP_message_html_suffix); }
        return false;
    }
    $filesystem->chmod($path, 0640);

    $prefix = ($AUPTAP_data_type === 1) ? $AUPTAP_backup_file_name_prefix_plugin_settings : $AUPTAP_backup_file_name_prefix_tags_based_on_filename_settings;
    $current_settings = get_option('auto_upload_photo_tag_and_post', array());
    $configured_limit = (is_array($current_settings) && isset($current_settings['AUPTAP_backup_limit'])) ? (int) $current_settings['AUPTAP_backup_limit'] : 30;
    $limit = ($AUPTAP_backup_limit !== false) ? max(1, (int) $AUPTAP_backup_limit) : max(1, $configured_limit);
    $files = glob($directory . $prefix . '-*_v*' . $AUPTAP_backup_file_name_json_suffix);
    if (is_array($files) && count($files) > $limit) {
        usort($files, function($a, $b) { return filemtime($a) - filemtime($b); });
        foreach (array_slice($files, 0, count($files) - $limit) as $old_file) { wp_delete_file($old_file); }
    }

    if ($AUPTAP_display_messages == 1) {
        $download_url = add_query_arg(array('action' => 'auxtap_download_backup', 'file' => rawurlencode($filename)), admin_url('admin-post.php'));
        $download_url = wp_nonce_url($download_url, 'auxtap_download_backup_' . $filename);
        echo wp_kses_post($AUPTAP_message_html_prefix_updated . 'Backup created. <a href="' . esc_url($download_url) . '">Download the backup file &raquo;</a>' . $AUPTAP_message_html_suffix);
    }
    return true;
}

/**
 * Migrate backups created by older releases into the WordPress uploads-based
 * private store. The legacy location is read only for this one-time migration;
 * all new backups use wp_upload_dir() and the protected destination.
 */
function AUPTAP_migrate_legacy_private_backups() {
    if ( ! current_user_can( 'manage_options' ) || get_option( 'pixtoarticle_private_backup_migration_v1' ) ) { return; }
    $legacy_directory = trailingslashit( WP_CONTENT_DIR ) . 'auxtap-private-backups/'; // Read-only source from pre-migration releases.
    if ( empty( $GLOBALS['AUPTAP_backup_dir_rel_path'] ) || ! is_string( $GLOBALS['AUPTAP_backup_dir_rel_path'] ) ) { return; }
    $private_directory = trailingslashit( $GLOBALS['AUPTAP_backup_dir_rel_path'] );
    if ( ! is_dir( $legacy_directory ) ) {
        update_option( 'pixtoarticle_private_backup_migration_v1', 1, false );
        return;
    }
    if ( ! wp_mkdir_p( $private_directory ) ) { return; }
    $filesystem = AUPTAP_get_backup_filesystem();
    if ( ! $filesystem ) { return; }
    // Install directory-level deny rules before moving any user backup bytes.
    $guards = array(
        '.htaccess' => "Require all denied\nDeny from all\n",
        'index.php' => "<?php\n// Silence is golden.\n",
        'web.config' => '<?xml version="1.0"?><configuration><system.webServer><security><authorization><remove users="*" roles="" verbs="" /><add accessType="Deny" users="*" /></authorization></security></system.webServer></configuration>',
    );
    foreach ( $guards as $guard_name => $guard_contents ) {
        $guard_path = $private_directory . $guard_name;
        if ( ! file_exists( $guard_path ) ) { $filesystem->put_contents( $guard_path, $guard_contents, FS_CHMOD_FILE ); }
    }
    $legacy_files = glob( $legacy_directory . 'AUPTAP-*' );
    $migration_complete = true;
    if ( is_array( $legacy_files ) ) {
        foreach ( $legacy_files as $source ) {
            if ( is_link( $source ) || ! is_file( $source ) || ! is_readable( $source ) ) { continue; }
            $filename = sanitize_file_name( basename( $source ) );
            if ( ! preg_match( '/^AUPTAP-(?:plugin-settings|tags-based-on-filename-settings)-[0-9]+_v[A-Za-z0-9-]*_[0-9]+\.(?:json|csv)$/', $filename ) ) { continue; }
            $target = $private_directory . $filename;
            if ( file_exists( $target ) || is_link( $target ) ) {
                $source_hash = @hash_file( 'sha256', $source );
                $target_hash = ( is_file( $target ) && ! is_link( $target ) ) ? @hash_file( 'sha256', $target ) : false;
                if ( is_string( $source_hash ) && is_string( $target_hash ) && hash_equals( $target_hash, $source_hash ) ) {
                    $filesystem->delete( $source );
                    continue;
                }
                // Preserve both copies while retaining the established filename
                // format so the authenticated download endpoint can recognize it.
                if ( ! preg_match( '/^(AUPTAP-(?:plugin-settings|tags-based-on-filename-settings))-(\d+)_v([A-Za-z0-9-]*)_(\d+)\.(json|csv)$/', $filename, $name_parts ) ) {
                    $migration_complete = false;
                    continue;
                }
                $next_id = (int) $name_parts[2] + 1;
                do {
                    $new_filename = $name_parts[1] . '-' . $next_id . '_v' . $name_parts[3] . '_' . $name_parts[4] . '.' . $name_parts[5];
                    $target = $private_directory . $new_filename;
                    $next_id++;
                } while ( file_exists( $target ) || is_link( $target ) );
            }
            if ( ! $filesystem->move( $source, $target, false ) ) {
                $migration_complete = false;
                continue;
            }
            if ( is_file( $target ) ) { $filesystem->chmod( $target, 0640 ); }
            else { $migration_complete = false; }
        }
    }
    if ( $migration_complete ) { update_option( 'pixtoarticle_private_backup_migration_v1', 1, false ); }
}
add_action( 'admin_init', 'AUPTAP_migrate_legacy_private_backups', 5 );

/**
 * Serve a generated backup only to an administrator who has a valid nonce.
 */
function AUPTAP_download_backup_file() {
    if (!current_user_can('manage_options')) { wp_die(esc_html__('You are not allowed to download this backup.', 'pixtoarticle')); }
    $filename = isset($_GET['file']) ? sanitize_file_name(wp_unslash($_GET['file'])) : '';
    if (!$filename || !preg_match('/^AUPTAP-(?:plugin-settings|tags-based-on-filename-settings)-[0-9]+_v[A-Za-z0-9-]*_[0-9]+\.json$/', $filename)) {
        wp_die(esc_html__('Invalid backup filename.', 'pixtoarticle'));
    }
    check_admin_referer('auxtap_download_backup_' . $filename);
    $directory = realpath(trailingslashit($GLOBALS['AUPTAP_backup_dir_rel_path']));
    $path = realpath(trailingslashit($GLOBALS['AUPTAP_backup_dir_rel_path']) . $filename);
    if (!$directory || !$path || strpos($path, $directory . DIRECTORY_SEPARATOR) !== 0 || !is_file($path) || !is_readable($path)) {
        wp_die(esc_html__('Backup file not found.', 'pixtoarticle'));
    }
    nocache_headers();
    header('Content-Type: application/json; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($path));
    $filesystem = AUPTAP_get_backup_filesystem();
    $backup_contents = $filesystem ? $filesystem->get_contents($path) : false;
    if (!is_string($backup_contents)) { wp_die(esc_html__('Unable to read the backup file.', 'pixtoarticle')); }
    // This endpoint sends a JSON attachment (Content-Type: application/json), not HTML.
    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- raw JSON download payload.
    echo $backup_contents;
    exit;
}
add_action('admin_post_auxtap_download_backup', 'AUPTAP_download_backup_file');

/**
 * Protect and migrate backups left by older releases in the publicly addressable
 * plugin directory. This also supports manual/FTP upgrades that do not remove
 * the previous backup directory.
 */
function AUPTAP_secure_legacy_backup_directory() {
    $legacy_directory = trailingslashit(dirname(__FILE__)) . 'backup/';
    $private_directory = trailingslashit($GLOBALS['AUPTAP_backup_dir_rel_path']);
    if (!is_dir($legacy_directory)) { return; }

    // Never create or modify files in the plugin installation directory.
    // Older releases already shipped access-denial files in this legacy folder;
    // the current release only migrates backup payloads out of it. The private
    // destination is protected independently by AUPTAP_get_backup_file_name().
    if (!wp_mkdir_p($private_directory)) { return; }
    $filesystem = AUPTAP_get_backup_filesystem();
    if (!$filesystem) { return; }
    foreach (glob($legacy_directory . 'AUPTAP-*') as $legacy_file) {
        // Do not follow symbolic links: a legacy entry must be a regular file
        // physically contained in the old backup directory.
        if (is_link($legacy_file) || !is_file($legacy_file) || !is_readable($legacy_file)) { continue; }

        $target = $private_directory . basename($legacy_file);
        if (file_exists($target) || is_link($target)) {
            // Preserve a same-name collision instead of silently leaving the
            // public copy behind or overwriting the private backup.
            $source_hash = @hash_file('sha256', $legacy_file);
            $target_hash = (is_file($target) && !is_link($target)) ? @hash_file('sha256', $target) : false;
            if (is_string($source_hash) && is_string($target_hash) && hash_equals($target_hash, $source_hash)) {
                // Exact duplicate: the private copy already preserves these bytes.
                $filesystem->delete($legacy_file);
                continue;
            }

            $path_info = pathinfo(basename($legacy_file));
            $stem = isset($path_info['filename']) ? $path_info['filename'] : basename($legacy_file);
            $extension = isset($path_info['extension']) ? '.' . $path_info['extension'] : '';
            $suffix = is_string($source_hash) ? substr($source_hash, 0, 12) : (string) time();
            $target = $private_directory . $stem . '-legacy-' . $suffix . $extension;
            $counter = 1;
            while (file_exists($target) || is_link($target)) {
                $target = $private_directory . $stem . '-legacy-' . $suffix . '-' . $counter . $extension;
                $counter++;
            }
        }

        if ($filesystem->move($legacy_file, $target, false)) {
            $filesystem->chmod($target, 0640);
        }
    }
    $legacy_log = $legacy_directory . 'error_log';
    if (is_file($legacy_log) && !is_link($legacy_log)) {
        $log_target = $private_directory . 'legacy-error-log';
        if (file_exists($log_target)) {
            $log_hash = @hash_file('sha256', $legacy_log);
            $existing_log_hash = (is_file($log_target) && !is_link($log_target)) ? @hash_file('sha256', $log_target) : false;
            if (is_string($log_hash) && is_string($existing_log_hash) && hash_equals($existing_log_hash, $log_hash)) {
                $filesystem->delete($legacy_log);
            } else {
                $log_target = $private_directory . 'legacy-error-log-' . (is_string($log_hash) ? substr($log_hash, 0, 12) : (string) time());
            }
        }
        if (is_file($legacy_log) && !file_exists($log_target) && $filesystem->move($legacy_log, $log_target, false)) {
            $filesystem->chmod($log_target, 0640);
        }
    }
}
add_action('plugins_loaded', 'AUPTAP_secure_legacy_backup_directory', 20);

## ===================================
## ### AUPTAP_import_plugin_data_from_file
## ===================================

/**
 * Sanitize values from a user-supplied JSON backup before storing them.
 * Rich post-template content is the only setting that intentionally accepts
 * a restricted subset of HTML; all other strings are plain text.
 *
 * @param mixed  $value       Imported value.
 * @param string $setting_key Current setting key, when available.
 * @return mixed
 */
function AUPTAP_backup_sanitize_import_value( $value, $setting_key = '' ) {
    if ( is_array( $value ) ) {
        $sanitized = array();
        foreach ( $value as $key => $child ) {
            // Preserve validated option/rule keys, but never accept object-like
            // keys or oversized names from a portable backup.
            if ( ! is_int( $key ) && ( ! is_string( $key ) || '' === $key || strlen( $key ) > 160 ) ) {
                continue;
            }
            $sanitized[ $key ] = AUPTAP_backup_sanitize_import_value( $child, (string) $key );
        }
        return $sanitized;
    }

    if ( is_string( $value ) ) {
        if ( 'AUPTAP_default_text_content' === $setting_key ) {
            return wp_kses_post( $value );
        }
        return sanitize_textarea_field( $value );
    }

    if ( is_float( $value ) && ! is_finite( $value ) ) {
        return 0;
    }

    return is_scalar( $value ) || is_null( $value ) ? $value : '';
}

/**
 * Validate imported setting names against the settings schema already installed
 * by this plugin. This prevents a crafted backup from adding arbitrary option
 * keys while allowing portable backups to restore the site's known settings.
 *
 * @param array  $settings   Imported settings.
 * @param string $option_name WordPress option containing the current schema.
 * @return array|false Sanitized key/value map, or false when unsupported keys exist.
 */
function AUPTAP_backup_validate_known_setting_keys( $settings, $option_name = 'auto_upload_photo_tag_and_post' ) {
    if ( ! is_array( $settings ) || ! is_string( $option_name ) || '' === $option_name ) {
        return false;
    }

    $current_settings = get_option( $option_name, array() );
    if ( ! is_array( $current_settings ) || empty( $current_settings ) ) {
        // An activated installation should already have its defaults. Refuse
        // import rather than treating an uninitialized schema as permissive.
        return false;
    }

    // Accept settings currently stored, plus legitimate built-in settings
    // that may be absent from a freshly initialized or partially migrated
    // option array. Keep the dynamic filename-keyword slots bounded to 1-100.
    $allowed_keys = array_fill_keys( array_keys( $current_settings ), true );
    $known_static_keys = array(
        'AUPTAP_default_href_class',
        'AUPTAP_image_description_settings',
        'AUPTAP_use_href',
    );
    foreach ( $known_static_keys as $known_key ) {
        $allowed_keys[ $known_key ] = true;
    }

    foreach ( $settings as $key => $value ) {
        if ( ! is_string( $key ) ) {
            return false;
        }
        if ( isset( $allowed_keys[ $key ] ) ) {
            continue;
        }
        if ( preg_match( '/^AUPTAP_fk_(?:head|tag|cat)_text(?:[1-9]|[1-9][0-9]|100)$/', $key ) ) {
            continue;
        }
        return false;
    }

    return $settings;
}

/**
 * Imports plugin data from a file
 *
 * @param	string	$AUPTAP_imported_file		Imported file data
 * @param	string	$AUPTAP_imported_data_type	Plugin settings| Tags based on filename|configuration groups
 */
function AUPTAP_import_plugin_data_from_file($AUPTAP_imported_file, $AUPTAP_imported_data_type){
    global $AUPTAP_message_html_prefix_error, $AUPTAP_message_html_prefix_updated, $AUPTAP_message_html_suffix;

    if (!current_user_can('manage_options')) {
        wp_die(esc_html__('You are not allowed to import plugin settings.', 'pixtoarticle'));
    }
    if (!in_array($AUPTAP_imported_data_type, array(1, 2), true) || !is_array($AUPTAP_imported_file) ||
        !isset($AUPTAP_imported_file['tmp_name'], $AUPTAP_imported_file['name'], $AUPTAP_imported_file['error'], $AUPTAP_imported_file['size']) ||
        (int) $AUPTAP_imported_file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($AUPTAP_imported_file['tmp_name']) ||
        (int) $AUPTAP_imported_file['size'] < 1 || (int) $AUPTAP_imported_file['size'] > 10 * 1024 * 1024 ||
        strtolower(pathinfo($AUPTAP_imported_file['name'], PATHINFO_EXTENSION)) !== 'json') {
        echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> Import rejected. Please provide a valid JSON backup smaller than 10 MB.' . $AUPTAP_message_html_suffix);
        return false;
    }

    $contents = file_get_contents($AUPTAP_imported_file['tmp_name']);
    if (!is_string($contents) || $contents === '') {
        echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> The uploaded backup could not be read.' . $AUPTAP_message_html_suffix);
        return false;
    }
    $data = json_decode($contents, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($data) || empty($data)) {
        echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> The imported JSON is invalid or incomplete.' . $AUPTAP_message_html_suffix);
        return false;
    }

    // Bound nested structures before accepting the file (tag maps and AI usage
    // history legitimately contain arrays). Reject objects, resources and huge trees.
    $validate_value = function($value, $depth = 0) use (&$validate_value) {
        if ($depth > 8) { return false; }
        if (is_null($value) || is_scalar($value)) { return !(is_string($value) && strlen($value) > 20000); }
        if (!is_array($value) || count($value) > 5000) { return false; }
        foreach ($value as $key => $child) {
            if (!(is_int($key) || (is_string($key) && strlen($key) <= 160)) || !$validate_value($child, $depth + 1)) { return false; }
        }
        return true;
    };

    if ($AUPTAP_imported_data_type === 1 && isset($data['_auxtap_backup'])) {
        $meta = $data['_auxtap_backup'];
        $plugin_settings = $data['plugin_settings'] ?? null;
        $ai_settings = $data['ai_settings'] ?? array();
        $ledger = $data['ai_usage_ledger'] ?? array();
        $rollup = $data['ai_usage_monthly_rollup'] ?? array();
        $rollup_version = $data['ai_usage_rollup_version'] ?? '';
        if (!is_array($meta) || (int) ($meta['format_version'] ?? 0) !== 2 ||
            !is_array($plugin_settings) || empty($plugin_settings) || count($plugin_settings) > 1000 ||
            !is_array($ai_settings) || !$validate_value($ai_settings) ||
            !is_array($ledger) || !$validate_value($ledger) ||
            !is_array($rollup) || !$validate_value($rollup) ||
            !is_scalar($rollup_version)) {
            echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> The combined backup is malformed or unsupported.' . $AUPTAP_message_html_suffix);
            return false;
        }
        foreach ($plugin_settings as $key => $value) {
            if (!is_string($key) || !preg_match('/^AUPTAP_[A-Za-z0-9_]+$/', $key) || !$validate_value($value, 0)) {
                echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> The plugin settings section is invalid.' . $AUPTAP_message_html_suffix);
                return false;
            }
        }
        $plugin_settings = AUPTAP_backup_validate_known_setting_keys( $plugin_settings );
        if ( false === $plugin_settings ) {
            echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> The backup contains settings not supported by this installed version.' . $AUPTAP_message_html_suffix);
            return false;
        }
        if (function_exists('AUPTAP_ai_defaults')) {
            $allowed_ai_keys = array_keys(AUPTAP_ai_defaults());
            foreach ($ai_settings as $key => $value) {
                if (!is_string($key) || !in_array($key, $allowed_ai_keys, true) || !$validate_value($value, 0)) {
                    echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> The AI settings section contains an unsupported value.' . $AUPTAP_message_html_suffix);
                    return false;
                }
            }
        }
        // Sanitize every imported value before it reaches the options table.
        // This preserves scalar types and the restricted HTML allowed in the
        // generated-post template while treating all other strings as text.
        $plugin_settings = AUPTAP_backup_sanitize_import_value( $plugin_settings );
        $ai_settings = AUPTAP_backup_sanitize_import_value( $ai_settings );
        $ledger = AUPTAP_backup_sanitize_import_value( $ledger );
        $rollup = AUPTAP_backup_sanitize_import_value( $rollup );

        // Older combined backups may omit settings introduced in later
        // releases. Fill those from the current schema before restoring.
        if (function_exists('AUPTAP_ai_defaults')) {
            $ai_settings = array_merge(AUPTAP_ai_defaults(), $ai_settings);
            // Re-apply the same strict value domains used by the AI settings UI.
            foreach (array('local_enabled', 'remote_enabled', 'remote_consent', 'auto_apply_title', 'auto_add_object_tags', 'tag_limit_enabled', 'auto_add_description', 'auto_add_categories', 'title_focus_main_subject') as $toggle_key) {
                $ai_settings[$toggle_key] = (isset($ai_settings[$toggle_key]) && 'Y' === $ai_settings[$toggle_key]) ? 'Y' : 'N';
            }
            $ai_settings['model'] = (isset($ai_settings['model']) && is_string($ai_settings['model']) && preg_match('/\A[A-Za-z0-9._-]{1,100}\z/', $ai_settings['model'])) ? $ai_settings['model'] : 'gpt-4.1-mini';
            $ai_settings['detail'] = in_array($ai_settings['detail'] ?? 'high', array('low', 'high', 'auto'), true) ? $ai_settings['detail'] : 'high';
            $ai_settings['max_remote_bytes'] = max(262144, min(20971520, absint($ai_settings['max_remote_bytes'] ?? 8388608)));
            $ai_settings['max_ai_tags'] = max(1, min(30, absint($ai_settings['max_ai_tags'] ?? 12)));
            $ai_settings['tag_strategy'] = in_array($ai_settings['tag_strategy'] ?? 'balanced', array('balanced', 'editorial', 'technical', 'no_technical', 'random'), true) ? $ai_settings['tag_strategy'] : 'balanced';
            $ai_settings['title_strategy'] = in_array($ai_settings['title_strategy'] ?? 'mixed', array('mixed', 'descriptive', 'artistic', 'fictional_name'), true) ? $ai_settings['title_strategy'] : 'mixed';
            $ai_settings['editorial_style'] = in_array($ai_settings['editorial_style'] ?? 'documentary', array('documentary', 'narrative', 'poetic', 'concise'), true) ? $ai_settings['editorial_style'] : 'documentary';
            $ai_settings['fictional_name_fallback'] = in_array($ai_settings['fictional_name_fallback'] ?? 'mixed', array('mixed', 'descriptive', 'artistic'), true) ? $ai_settings['fictional_name_fallback'] : 'mixed';
            $ai_settings['ai_language'] = in_array($ai_settings['ai_language'] ?? 'en', array('fr', 'en', 'es', 'de', 'it', 'pt', 'nl', 'ja', 'zh'), true) ? $ai_settings['ai_language'] : 'en';
            foreach (array('usage_input_rate', 'usage_cached_rate', 'usage_output_rate', 'usage_monthly_budget') as $rate_key) {
                $rate = str_replace(',', '.', (string) ($ai_settings[$rate_key] ?? '0'));
                $ai_settings[$rate_key] = is_numeric($rate) ? (string) max(0, min(100000, (float) $rate)) : '0';
            }
        }
        // Never import a credential from a backup, even if a hand-crafted file
        // attempts to inject one. The API key is stored in its separate local option.
        unset($ai_settings['api_key']);
        // Keep the credential already configured on this installation. A
        // backup is portable configuration, not a credential transfer.
        $local_plugin_settings = get_option('auto_upload_photo_tag_and_post', array());
        if (!is_array($local_plugin_settings)) { $local_plugin_settings = array(); }
        $plugin_settings = AUPTAP_backup_keep_local_secrets($plugin_settings, $local_plugin_settings);
        $restore_result = AUPTAP_restore_options_atomically(array(
            'auto_upload_photo_tag_and_post' => $plugin_settings,
            'auxtap_ai_settings' => $ai_settings,
            'auxtap_ai_usage_ledger' => $ledger,
            'auxtap_ai_usage_monthly_rollup' => $rollup,
            'auxtap_ai_usage_rollup_version' => sanitize_text_field((string) $rollup_version),
        ));
        if (empty($restore_result['success'])) {
            $message = !empty($restore_result['rollback_success'])
                ? 'Import failed. The previous settings were restored.'
                : 'Import failed and the automatic rollback was incomplete. Please verify the plugin settings before continuing.';
            echo wp_kses_post($AUPTAP_message_html_prefix_error . $message . $AUPTAP_message_html_suffix);
            return false;
        }
        echo wp_kses_post($AUPTAP_message_html_prefix_updated . 'Import complete. Plugin and AI settings have been restored. The existing API key was left unchanged.' . $AUPTAP_message_html_suffix);
        return true;
    }

    // Backward compatibility: accept the original flat AUPTAP JSON exports.
    // Tag rules may contain nested values, so use the bounded validator above.
    if (count($data) > 1000) {
        echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> The imported settings contain too many entries.' . $AUPTAP_message_html_suffix);
        return false;
    }
    foreach ($data as $key => $value) {
        if (!is_string($key) || $key === '' || strlen($key) > 160 ||
            !preg_match('/^AUPTAP_[A-Za-z0-9_]+$/', $key) || !$validate_value($value, 0)) {
            echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> The imported settings structure is not supported.' . $AUPTAP_message_html_suffix);
            return false;
        }
    }

    $option = ($AUPTAP_imported_data_type === 1) ? 'auto_upload_photo_tag_and_post' : 'AUPTAP_filename_keyword_tag_var';
    $data = AUPTAP_backup_validate_known_setting_keys( $data, $option );
    if ( false === $data ) {
        echo wp_kses_post($AUPTAP_message_html_prefix_error . '<strong>Error:</strong> The backup contains settings not supported by this installed version.' . $AUPTAP_message_html_suffix);
        return false;
    }
    $data = AUPTAP_backup_sanitize_import_value( $data );
    if ($AUPTAP_imported_data_type === 1) {
        // Legacy flat backups may contain a Google Maps key. Ignore it and
        // retain only the credential configured locally, if any.
        $local_plugin_settings = get_option($option, array());
        $data = AUPTAP_backup_keep_local_secrets($data, $local_plugin_settings);
    }
    $restore_result = AUPTAP_restore_options_atomically(array($option => $data));
    if (empty($restore_result['success'])) {
        echo wp_kses_post($AUPTAP_message_html_prefix_error . 'Import failed. The previous settings were preserved.' . $AUPTAP_message_html_suffix);
        return false;
    }
    echo wp_kses_post($AUPTAP_message_html_prefix_updated . 'Import complete. Settings have been imported.' . $AUPTAP_message_html_suffix);
    return true;
}

?>