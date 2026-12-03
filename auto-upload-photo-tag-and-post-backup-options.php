<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

?>

<div id="backup_options" style="<?php echo esc_attr($display_backup_options);?>">
			<h3>All options below are related to backup of options of this plugin</h3>
			<p>You can either choose to save the setttings of the tags based on filename separatly.</p>
			<hr/>
			
			<table cellpadding="15" style="<?php echo esc_attr($display_backup_options);?>">
			<tr valign="top">
			<td>Export plugin settings</td>
			<td>
				<input class="button" type="submit" name="AUPTAP_export_plugin_settings_json_button" value=" Export to JSON ">
			</td>
			</tr>
			<tr valign="top">
			<td>Export tags based on filename settings</td>
			<td>
				<input class="button" type="submit" name="AUPTAP_export_tags_based_on_filename_settings_json_button" value=" Export to JSON ">
			</td>
			</tr>
			
			
			
			<tr valign="top">
			<td>Import plugin settings</td>
			<td>
				<input type="file" size="1" name="AUPTAP_import_plugin_settings_file"> <input class="button" type="submit" name="AUPTAP_import_plugin_settings_from_file_button" value=" Import " onClick="return confirm('Do you really want to import the contents of this file?\nIf you\'re importing JSON files, your data will be overwritten.')">
			</td>	
			</tr>
			
			<tr valign="top">
			<td>Import tags based on filename sets</td>
			<td>
				<input type="file" size="1" name="AUPTAP_import_tags_based_on_filename_sets_file"> <input class="button" type="submit" name="AUPTAP_import_tags_based_on_filenametags_based_on_filename_sets_from_file_button" value=" Import "  onClick="return confirm('Do you really want to import the contents of this file?\nIf you\'re importing JSON files, your data will be overwritten.')">
			</td>
			</tr>

			
			
			
			<tr valign="top">
				<td>Use automatic backups after plugin updates</td>
				<td><input type="checkbox" <?php if ($AUPTAP_export_plugin_data_after_update=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_export_plugin_data_after_update"></td>
				<td>Check the box if you want to use it.<br />If not checked, your data will NOT be automatically backed up</td>
			</tr>


			<tr valign="top">
				<td align="top">Backup limit</td>
				<td align="top"><input type="text" name="AUPTAP_backup_limit" maxlength="10" size="3" value="<?php echo esc_attr($AUPTAP_backup_limit); ?>"></td>
				<td>The maximum number of generated backups.<br/>
				</td>
			</tr>
			
			</table>
			
			<p><br><br></p>
		</div>


<?php

?>