<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

?>

		<div id="general_options" style="<?php echo esc_attr($display_general_options);?>">
			<h3>General options </h3>
			<hr/>
			
			<table cellpadding="15" style="<?php echo esc_attr($display_general_options);?>">
			<tr valign="top">
			<td>Post as</td>
			<td>
					<?php 
					
					$AUPTAP_authors = $AUPTAP_settings['AUPTAP_authors'];
					$AUPTAP_user_query_args = apply_filters( 'AUPTAP_get_users_args', array( 'capability' => array( 'edit_posts' ), 'fields' => array( 'ID', 'display_name' ) ) ); 
					$AUPTAP_user_query = new WP_User_Query( $AUPTAP_user_query_args );

					$AUPTAP_users = $AUPTAP_user_query->get_results();
					$AUPTAP_authors = explode( ",", $AUPTAP_authors );
					?>
				<select name="AUPTAP_authors" >
				<?php foreach ( $AUPTAP_users as $AUPTAP_post_user ) { ?>
					<option value="<?php echo esc_attr($AUPTAP_post_user->ID);?>" <?php echo ( in_array( $AUPTAP_post_user->ID, $AUPTAP_authors ) ) ? "SELECTED" : "" ?>><?php echo esc_html($AUPTAP_post_user->display_name); ?></option>
				<?php } ?>
				</select>
			</td>
			</tr>

			
			
			
			
			<tr>
				<td>Status to post to</td>
				<td>
					<input type="radio" name="AUPTAP_status" value="1" <?php if($AUPTAP_settings['AUPTAP_status'] == '1') echo 'checked="checked"'; ?>> <label>Publish</label>
					<input type="radio" name="AUPTAP_status" value="2" <?php if($AUPTAP_settings['AUPTAP_status'] == '2') echo 'checked="checked"'; ?>> <label>Pending</label>
					<input type="radio" name="AUPTAP_status" value="3" <?php if($AUPTAP_settings['AUPTAP_status'] == '3') echo 'checked="checked"'; ?>> <label>Draft</label>
				</td>
			</tr>
			<tr>
				<td align="top">Use a default content for your article</td>
				<td align="top"><textarea name="AUPTAP_default_text_content" rows="5" cols="50"><?php echo esc_textarea($AUPTAP_default_text_content);?></textarea></td>
				<td>If you want to add some text then put it here.<br/>
				</td>
			</tr>
			<tr>
				<td>Add EXIF data before your default content</td>
				<td><input type="checkbox" <?php if ($AUPTAP_add_exif_to_default_content=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_add_exif_to_default_content"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use HREF</i> is not checked</p>
				</td>
			</tr>
			<tr>
				<td>Format to post to</td>
				<td>
					<input type="radio" name="AUPTAP_format" value="1" <?php if($AUPTAP_settings['AUPTAP_format'] == '1') echo 'checked="checked"'; ?>> <label>Standard</label><br />
					<input type="radio" name="AUPTAP_format" value="2" <?php if($AUPTAP_settings['AUPTAP_format'] == '2') echo 'checked="checked"'; ?>> <label>Aside</label><br />
					<input type="radio" name="AUPTAP_format" value="3" <?php if($AUPTAP_settings['AUPTAP_format'] == '3') echo 'checked="checked"'; ?>> <label>Gallery</label><br />
					<input type="radio" name="AUPTAP_format" value="4" <?php if($AUPTAP_settings['AUPTAP_format'] == '4') echo 'checked="checked"'; ?>> <label>Link</label><br />
					<input type="radio" name="AUPTAP_format" value="5" <?php if($AUPTAP_settings['AUPTAP_format'] == '5') echo 'checked="checked"'; ?>> <label>Image</label><br />
					<input type="radio" name="AUPTAP_format" value="6" <?php if($AUPTAP_settings['AUPTAP_format'] == '6') echo 'checked="checked"'; ?>> <label>Quote</label><br />
					<input type="radio" name="AUPTAP_format" value="7" <?php if($AUPTAP_settings['AUPTAP_format'] == '7') echo 'checked="checked"'; ?>> <label>Status</label><br />
					<input type="radio" name="AUPTAP_format" value="8" <?php if($AUPTAP_settings['AUPTAP_format'] == '8') echo 'checked="checked"'; ?>> <label>Video</label><br />
					<input type="radio" name="AUPTAP_format" value="9" <?php if($AUPTAP_settings['AUPTAP_format'] == '9') echo 'checked="checked"'; ?>> <label>Audio</label><br />
					<input type="radio" name="AUPTAP_format" value="10" <?php if($AUPTAP_settings['AUPTAP_format'] == '10') echo 'checked="checked"'; ?>> <label>Chat</label><br />
				</td>
			</tr>
			<tr>
				<td>Use HREF</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_href=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_href"></td>
				<td>Check the box if you want to use it.<br />If not checked, img src only will be used</td>
			</tr>
			
			<tr>
				<td align="top">Class to use if HREF is selected</td>
				<td align="top"><input type="text" name="AUPTAP_default_href_class" size="50" value="<?php echo esc_attr($AUPTAP_default_href_class); ?>"></td>
				<td>If you want to add some alternate class then put it here.<br/>
				</td>
			</tr>

			

			
			<tr>
				<td align="top">Use an alternate default title</td>
				<td align="top"><input type="text" name="AUPTAP_default_title" size="50" value="<?php echo esc_attr($AUPTAP_default_title); ?>"></td>
				<td>If you want to add an alternate default title then put it here.<br/>If <i>Use image filename as title</i> is checked, this option will not be used</p>
				</td>
			</tr>
			
			
			
			<tr>
				<td>Add title to ALT in HREF</td>
				<td><input type="checkbox" <?php if ($AUPTAP_add_title_to_alt=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_add_title_to_alt"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use HREF</i> is not checked</p>Neither if <i>Add ALT from attached image to ALT in HREF</i> is used</p>
				</td>
			</tr>
			
			<tr>
				<td>Add ALT from attached image to ALT in HREF</td>
				<td><input type="checkbox" <?php if ($AUPTAP_add_alt_from_image_to_alt=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_add_alt_from_image_to_alt"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use HREF</i> is not checked</p>
				</td>
			</tr>
			
			
			<tr>
				<td>Add image title into post HTML</td>
				<td><input type="checkbox" <?php if ($AUPTAP_add_image_title_to_post_html=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_add_image_title_to_post_html"></td>
				<td>Check the box if you want to use it.<br/>This will add <i>title="Image Title"</i> in the &lt;img&gt; tag</p>
				</td>
			</tr>
			

            <?php
            $AUPTAP_ai_general = function_exists('AUPTAP_ai_get_settings') ? AUPTAP_ai_get_settings() : array();
            $AUPTAP_tag_limit_enabled = isset($AUPTAP_ai_general['tag_limit_enabled']) ? $AUPTAP_ai_general['tag_limit_enabled'] : 'Y';
            $AUPTAP_tag_limit = isset($AUPTAP_ai_general['max_ai_tags']) ? (int) $AUPTAP_ai_general['max_ai_tags'] : 12;
            $AUPTAP_tag_strategy = isset($AUPTAP_ai_general['tag_strategy']) ? $AUPTAP_ai_general['tag_strategy'] : 'balanced';
            ?>
            <tr><td colspan="3"><h3>Automatic tag management</h3><hr></td></tr>
            <tr>
                <td><label for="auxtap_tag_limit_enabled">Limit the number of automatic tags</label></td>
                <td><input type="checkbox" id="auxtap_tag_limit_enabled" name="auxtap_tag_limit_enabled" value="Y" <?php checked($AUPTAP_tag_limit_enabled, 'Y'); ?>></td>
                <td>When enabled, one global maximum applies to all automatically generated tags: AI, digital/analog photo metadata, colors, formats, exposure and filename keywords. Existing manual and historical tags are preserved.</td>
            </tr>
            <tr>
                <td><label for="auxtap_max_ai_tags">Maximum number of automatic tags</label></td>
                <td><select id="auxtap_max_ai_tags" name="auxtap_max_ai_tags">
                    <?php foreach (array(5,8,10,12,15,20,30) as $AUPTAP_limit) : ?>
                    <option value="<?php echo esc_attr($AUPTAP_limit); ?>" <?php selected($AUPTAP_tag_limit, $AUPTAP_limit); ?>><?php echo esc_html($AUPTAP_limit); ?></option>
                    <?php endforeach; ?>
                </select></td>
                <td>Recommended value: 12. If the limit is disabled, all validated automatic tags from the enabled sources can be used.</td>
            </tr>
            <tr>
                <td><label for="auxtap_tag_strategy">Tag selection strategy</label></td>
                <td><select id="auxtap_tag_strategy" name="auxtap_tag_strategy">
                    <option value="balanced" <?php selected($AUPTAP_tag_strategy, 'balanced'); ?>>Balanced (recommended)</option>
                    <option value="editorial" <?php selected($AUPTAP_tag_strategy, 'editorial'); ?>>Editorial first</option>
                    <option value="technical" <?php selected($AUPTAP_tag_strategy, 'technical'); ?>>Technical first</option>
                    <option value="no_technical" <?php selected($AUPTAP_tag_strategy, 'no_technical'); ?>>Exclude technical tags</option>
                    <option value="random" <?php selected($AUPTAP_tag_strategy, 'random'); ?>>Random selection</option>
                </select></td>
                <td>The selected strategy applies globally to editorial and technical tags from every automatic source, including AI, EXIF, analog/digital settings, colors and filename keywords.</td>
            </tr>
			<tr>
				<td align="top">Use an alternate tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_tags); ?>"></td>
				<td>If you want to add some alternate tags then put them here.<br/>
				</td>
			</tr>

			<tr>
				<td align="top">Use an alternate categories</td>
				<td align="top"><input type="text" name="AUPTAP_default_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_categories); ?>"></td>
				<td>If you want to add some alternate categories then put them here.<br/>
				</td>
			</tr>
			
			
			</table>
			
			
			<p><br><br></p>
		</div>


<?php

?>