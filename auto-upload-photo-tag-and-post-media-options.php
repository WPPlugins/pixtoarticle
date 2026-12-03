<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

?>

		<div id="media_options" style="<?php echo esc_attr($display_media_options);?>">
			<h3>Media options </h3>
			<hr/>
			
			<table cellpadding="15" style="<?php echo esc_attr($display_media_options);?>">

	
			<tr>
				<td>Image Title Settings</td>
				<td>
					<input type="radio" name="AUPTAP_image_title_settings" value="1" <?php if(($AUPTAP_settings['AUPTAP_image_title_settings'] ?? '1') == '1') echo 'checked="checked"'; ?>> <label>Use image filename as title text</label><br />
					<input type="radio" name="AUPTAP_image_title_settings" value="2" <?php if(($AUPTAP_settings['AUPTAP_image_title_settings'] ?? '1') == '2') echo 'checked="checked"'; ?>> <label>Use post title as title text</label><br />
					<input type="radio" name="AUPTAP_image_title_settings" value="3" <?php if(($AUPTAP_settings['AUPTAP_image_title_settings'] ?? '1') == '3') echo 'checked="checked"'; ?>> <label>Leave unchanged</label><br />
					<input type="radio" id="AUPTAP_image_title_settings" name="AUPTAP_image_title_settings" class="AUPTAP_image_title_settings" data-attribute="title" value="4" <?php if(($AUPTAP_settings['AUPTAP_image_title_settings'] ?? '1') == '4') echo 'checked="checked"'; ?>> <label>Use custom attribute</label><br />
					&nbsp;<input type="text" id="AUPTAP_text_custom_attribute_title" class="AUPTAP_text_custom_attribute regular-text code" data-attribute="title" name="AUPTAP_text_custom_attribute_title" placeholder="Example : %posttitle% - %sitetitle%" value="<?php echo esc_attr($AUPTAP_text_custom_attribute_title); ?>"> <br />
					
					<?php AUPTAP_custom_patterns_ui_buttons( 'title' ); ?>
				</td>
			</tr>
			
			<tr>
				<td>Image Alt Text Settings</td>
				<td>
					<input type="radio" name="AUPTAP_image_alt_text_settings" value="1" <?php if(($AUPTAP_settings['AUPTAP_image_alt_text_settings'] ?? '1') == '1') echo 'checked="checked"'; ?>> <label>Use image filename as alt text</label><br />
					<input type="radio" name="AUPTAP_image_alt_text_settings" value="2" <?php if(($AUPTAP_settings['AUPTAP_image_alt_text_settings'] ?? '1') == '2') echo 'checked="checked"'; ?>> <label>Use post title as alt text</label><br />
					<input type="radio" name="AUPTAP_image_alt_text_settings" value="3" <?php if(($AUPTAP_settings['AUPTAP_image_alt_text_settings'] ?? '1') == '3') echo 'checked="checked"'; ?>> <label>Leave unchanged</label><br />
					<input type="radio" id="AUPTAP_image_alt_text_settings" name="AUPTAP_image_alt_text_settings" class="AUPTAP_image_alt_text_settings" data-attribute="alt_text" value="4" <?php if(($AUPTAP_settings['AUPTAP_image_alt_text_settings'] ?? '1') == '4') echo 'checked="checked"'; ?>> <label>Use custom attribute</label><br />
					&nbsp;<input type="text" id="AUPTAP_text_custom_attribute_alt_text" class="AUPTAP_text_custom_attribute regular-text code" data-attribute="alt_text" name="AUPTAP_text_custom_attribute_alt_text" placeholder="Example : %posttitle% - %excerpt%" value="<?php echo esc_attr($AUPTAP_text_custom_attribute_alt_text); ?>"> <br />
					
					<?php AUPTAP_custom_patterns_ui_buttons( 'alt_text' ); ?>
				</td>
			</tr>
			
			<tr>
				<td>Image Caption Settings</td>
				<td>
					<input type="radio" name="AUPTAP_image_caption_settings" value="1" <?php if(($AUPTAP_settings['AUPTAP_image_caption_settings'] ?? '1') == '1') echo 'checked="checked"'; ?>> <label>Use image filename as caption</label><br />
					<input type="radio" name="AUPTAP_image_caption_settings" value="2" <?php if(($AUPTAP_settings['AUPTAP_image_caption_settings'] ?? '1') == '2') echo 'checked="checked"'; ?>> <label>Use post title as caption</label><br />
					<input type="radio" name="AUPTAP_image_caption_settings" value="3" <?php if(($AUPTAP_settings['AUPTAP_image_caption_settings'] ?? '1') == '3') echo 'checked="checked"'; ?>> <label>Leave unchanged</label><br />
					<input type="radio" id="AUPTAP_image_caption_settings" name="AUPTAP_image_caption_settings" class="AUPTAP_image_caption_settings" data-attribute="caption" value="4" <?php if(($AUPTAP_settings['AUPTAP_image_caption_settings'] ?? '1') == '4') echo 'checked="checked"'; ?>> <label>Use custom attribute</label>
					&nbsp;<input type="text" id="AUPTAP_text_custom_attribute_caption" class="AUPTAP_text_custom_attribute regular-text code" data-attribute="caption" name="AUPTAP_text_custom_attribute_caption" placeholder="Example : Photo credit %author% - %posttitle%" value="<?php echo esc_attr($AUPTAP_text_custom_attribute_caption); ?>"> <br />
					
					<?php AUPTAP_custom_patterns_ui_buttons( 'caption' ); ?>
					
					
				</td>
			</tr>
		
			<tr>
				<td>Image Description Settings</td>
				<td>
					<input type="radio" name="AUPTAP_image_description_settings" value="1" <?php if(($AUPTAP_settings['AUPTAP_image_description_settings'] ?? '1') == '1') echo 'checked="checked"'; ?>> <label>Use image filename as description</label><br />
					<input type="radio" name="AUPTAP_image_description_settings" value="2" <?php if(($AUPTAP_settings['AUPTAP_image_description_settings'] ?? '1') == '2') echo 'checked="checked"'; ?>> <label>Use post title as description</label><br />
					<input type="radio" name="AUPTAP_image_description_settings" value="3" <?php if(($AUPTAP_settings['AUPTAP_image_description_settings'] ?? '1') == '3') echo 'checked="checked"'; ?>> <label>Leave unchanged</label><br />
					<input type="radio" id="AUPTAP_image_description_settings" name="AUPTAP_image_description_settings" class="AUPTAP_image_description_settings" data-attribute="description" value="4" <?php if(($AUPTAP_settings['AUPTAP_image_description_settings'] ?? '1') == '4') echo 'checked="checked"'; ?>> <label>Use custom attribute</label><br />
					&nbsp;<input type="text" id="AUPTAP_text_custom_attribute_description" class="AUPTAP_text_custom_attribute regular-text code" data-attribute="description" name="AUPTAP_text_custom_attribute_description" placeholder="Example : %filename% - %posttitle%" value="<?php echo esc_attr($AUPTAP_text_custom_attribute_description); ?>"> <br />
					
					<?php AUPTAP_custom_patterns_ui_buttons( 'description' ); ?>
				</td>
			</tr>
			
			
			</table>
			
			
			<p><br><br></p>
		</div>


<?php

?>