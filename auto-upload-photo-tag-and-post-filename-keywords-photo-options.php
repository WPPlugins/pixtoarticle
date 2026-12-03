<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

?>

		<div id="analog_photo_options" style="<?php echo esc_attr($display_analog_photo_options);?>">
			<h3>All options below are only available for analog photography</h3>
			<p>Informations from the filename of your photo can be used if they are available.</p>
			<hr/>

			<p><br><br></p>
			
			<table cellpadding="2" style="<?php echo esc_attr($display_analog_photo_options);?>">
			
			
			<tr>
				<td align="top">If photo is in analog colors use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_analog_colors_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_analog_colors_tags); ?>"></td>
				<td>If you want to add some analog colors tags then put them here. Eg : Color Film<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is in analog colors use those categories</td>
				<td align="top"><input type="text" name="AUPTAP_default_analog_colors_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_analog_colors_categories); ?>"></td>
				<td>If you want to add some analog_colors categories then put them here. Eg : Color Film<br/>
				</td>
			</tr>

			

			<tr>
				<td align="top">If photo is in analog black and white use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_analog_bw_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_analog_bw_tags); ?>"></td>
				<td>If you want to add some analog black and white tags then put them here. Eg : Black and White Film<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is in analog black and white use those categories</td>
				<td align="top"><input type="text" name="AUPTAP_default_analog_bw_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_analog_bw_categories); ?>"></td>
				<td>If you want to add some analog black and white categories ID then put them here. Eg : Analog Black and White Photography<br/>
				</td>
			</tr>


			
			
			<tr>
				<td align="top">If photo is analog use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_analog_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_analog_tags); ?>"></td>
				<td>If you want to add some analog tags then put them here. Eg : Film Photography, I Shoot Film, etc...<br/>
				</td>
			</tr>
			
			<tr>
				<td align="top">If photo is analog use those categories</td>
				<td align="top"><input type="text" name="AUPTAP_default_analog_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_analog_categories); ?>"></td>
				<td>If you want to add some analog categories then put them here. Eg : Analog Photography<br/>
				</td>
			</tr>
			
			
			<tr>
				<td align="top">If photo is analog and in medium format use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_analog_medium_format_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_analog_medium_format_tags); ?>"></td>
				<td>If you want to add some analog medium format tags then put them here. Eg : Medium Format, etc...<br/>
				</td>
			</tr>
			
			<tr>
				<td align="top">If photo is analog and in medium format use those categories</td>
				<td align="top"><input type="text" name="AUPTAP_default_analog_medium_format_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_analog_medium_format_categories); ?>"></td>
				<td>If you want to add some analog medium format categories then put them here. Eg : Medium Format<br/>
				</td>
			</tr>
			
			
			</table>
			
			
			
			<p><br><br></p>
		</div>
			<div id="filename_keywords_photo_options" style="<?php echo esc_attr($display_filename_keywords_photo_options);?>">
				<h3><?php echo esc_html(AUPTAP_admin_legacy_label('How many filename keywords do you need ?', 'Combien de mots-clés souhaitez-vous utiliser à partir du nom de fichier ?')); ?></h3>
				<?php
                    $AUPTAP_used_filename_keywords = 0;
                    for ($AUPTAP_row = 1; $AUPTAP_row <= (int) $AUPTAP_settings['AUPTAP_filename_keyword_default_group_number']; $AUPTAP_row++) {
                        $AUPTAP_fkht = "AUPTAP_fk_head_text" . $AUPTAP_row;
                        if (strlen($AUPTAP_filename_keyword_tag_var[$AUPTAP_fkht] ?? '' ?? '') > 1) { $AUPTAP_used_filename_keywords++; }
                    }
                    $AUPTAP_total_filename_keywords = (int) $AUPTAP_settings['AUPTAP_filename_keyword_default_group_number'];
                    $AUPTAP_available_filename_keywords = max(0, $AUPTAP_total_filename_keywords - $AUPTAP_used_filename_keywords);
                    if (AUPTAP_admin_legacy_label('en', 'fr') === 'fr') {
                        $AUPTAP_keyword_status = sprintf('Vous disposez actuellement de %1$s mots-clés de nom de fichier : %2$s utilisés et %3$s encore disponibles.', number_format_i18n($AUPTAP_total_filename_keywords), number_format_i18n($AUPTAP_used_filename_keywords), number_format_i18n($AUPTAP_available_filename_keywords));
                    } else {
                        $AUPTAP_keyword_status = sprintf('You currently have %1$s filename keywords: %2$s used and %3$s still available.', number_format_i18n($AUPTAP_total_filename_keywords), number_format_i18n($AUPTAP_used_filename_keywords), number_format_i18n($AUPTAP_available_filename_keywords));
                    }
                    ?>
                    <p><?php echo esc_html($AUPTAP_keyword_status); ?></p>
			</div>	
			 <table class="form-table" style="<?php echo esc_attr($display_filename_keywords_photo_options);?>">
				<tr valign="top">
				<td></td>
				<td>
					<input type="radio" name="AUPTAP_filename_keyword_default_group_size" value="0" <?php if($AUPTAP_settings['AUPTAP_filename_keyword_default_group_size'] == '0') echo 'checked="checked"'; ?>> <label>XXS (5)</label><br>
					<input type="radio" name="AUPTAP_filename_keyword_default_group_size" value="1" <?php if($AUPTAP_settings['AUPTAP_filename_keyword_default_group_size'] == '1') echo 'checked="checked"'; ?>> <label>Extra Small (10)</label><br>
					<input type="radio" name="AUPTAP_filename_keyword_default_group_size" value="2" <?php if($AUPTAP_settings['AUPTAP_filename_keyword_default_group_size'] == '2') echo 'checked="checked"'; ?>> <label>Small (30)</label><br>
					<input type="radio" name="AUPTAP_filename_keyword_default_group_size" value="3" <?php if($AUPTAP_settings['AUPTAP_filename_keyword_default_group_size'] == '3') echo 'checked="checked"'; ?>> <label>Medium (50)</label><br>
					<input type="radio" name="AUPTAP_filename_keyword_default_group_size" value="4" <?php if($AUPTAP_settings['AUPTAP_filename_keyword_default_group_size'] == '4') echo 'checked="checked"'; ?>> <label>Large (100)</label><br>
					<input type="radio" name="AUPTAP_filename_keyword_default_group_size" value="5" <?php if($AUPTAP_settings['AUPTAP_filename_keyword_default_group_size'] == '5') echo 'checked="checked"'; ?>> <label>Extra Large (250)</label><br>
					<input type="radio" name="AUPTAP_filename_keyword_default_group_size" value="6" <?php if($AUPTAP_settings['AUPTAP_filename_keyword_default_group_size'] == '6') echo 'checked="checked"'; ?>> <label>XXL (500)</label><br>
				</td>
				<td></td>
				</tr>
				<tr></tr>
				<?php
				for ($AUPTAP_row = 1; $AUPTAP_row <= $AUPTAP_settings['AUPTAP_filename_keyword_default_group_number'] ; $AUPTAP_row++)
					{
						$AUPTAP_fkht="AUPTAP_fk_head_text".$AUPTAP_row;
						$AUPTAP_fktt="AUPTAP_fk_tag_text".$AUPTAP_row;
						$AUPTAP_fkct="AUPTAP_fk_cat_text".$AUPTAP_row;
						
						echo "<tr valign=\"top\">\n";
						echo '<th scope="row" style="vertical-align:bottom">Keyword ' . esc_html((string) $AUPTAP_row) . "</th>\n";
						?>
						<td style="vertical-align:top"><input type="text" size="25" maxlength="50" name="<?php echo esc_attr($AUPTAP_fkht); ?>" value="<?php echo esc_attr($AUPTAP_filename_keyword_tag_var[$AUPTAP_fkht] ?? ''); ?>" /></td>
						<td style="vertical-align:top">Tags </td><td><textarea rows="1" cols="<?php echo esc_attr((string) AUPTAP_KEYWORDS_COLS); ?>" name="<?php echo esc_attr($AUPTAP_fktt); ?>"><?php echo esc_textarea($AUPTAP_filename_keyword_tag_var[$AUPTAP_fktt] ?? ''); ?></textarea></td>
						</tr>
						<tr valign="top">
						<td style="vertical-align:top">&nbsp;</td><td style="vertical-align:top">&nbsp;</td>
						<td style="vertical-align:top">Categories </td><td><textarea rows="1" cols="<?php echo esc_attr((string) AUPTAP_KEYWORDS_COLS); ?>" name="<?php echo esc_attr($AUPTAP_fkct); ?>"><?php echo esc_textarea($AUPTAP_filename_keyword_tag_var[$AUPTAP_fkct] ?? ''); ?></textarea></td>
						<?php
						
						echo "</tr>\n";
						
					}
				?>
				</table>
		</div>

<?php
?>