<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

?>

		<div id="image_filename_options" style="<?php echo esc_attr($display_image_filename_options);?>">
			<h3>All options below are related to title based on image filename</h3>
			<p>Title will be automatically generated from informations below if they are available.</p>
			<hr/>

			<p><br><br></p>
			
			<table cellpadding="15" style="<?php echo esc_attr($display_image_filename_options);?>">		
			
			
					<tr>
				<td>Use image filename as title</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_image_name_as_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_image_name_as_title"></td>
				<td>Check the box if you want to use it.
				</td>
			</tr>

			<tr>
				<td>Title capitalization settings</td>
				<td>
					<input type="radio" name="AUPTAP_capitalization" value="1" <?php if($AUPTAP_settings['AUPTAP_capitalization'] == '1') echo 'checked="checked"'; ?>> <label>Leave unchanged</label><br />
					<input type="radio" name="AUPTAP_capitalization" value="2" <?php if($AUPTAP_settings['AUPTAP_capitalization'] == '2') echo 'checked="checked"'; ?>> <label>convert to lowercase</label><br />
					<input type="radio" name="AUPTAP_capitalization" value="3" <?php if($AUPTAP_settings['AUPTAP_capitalization'] == '3') echo 'checked="checked"'; ?>> <label>CONVERT TO UPPERCASE</label><br />
					<input type="radio" name="AUPTAP_capitalization" value="4" <?php if($AUPTAP_settings['AUPTAP_capitalization'] == '4') echo 'checked="checked"'; ?>> <label>Use title casing. First Letter Of Each Word Will Be Capitalized.</label><br />
					<input type="radio" name="AUPTAP_capitalization" value="5" <?php if($AUPTAP_settings['AUPTAP_capitalization'] == '5') echo 'checked="checked"'; ?>> <label>Use sentence casing. First letter of a sentence will be capitalized.</label><br />
				</td>
				<td>Only used when using <i>Use image filename as title</i> option is checked.
				</td>
			</tr>

			<tr>
				<td>Remove hyphens ( - ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_hyphens_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_hyphens_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>

			<tr>
				<td>Remove underscores ( _ ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_underscores_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_underscores_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>

			<tr>
				<td>Remove full stops ( . ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_fullstop_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_fullstop_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>
			
			<tr>
				<td>Remove commas ( , ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_commas_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_commas_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>
			
			<tr>
				<td>Remove apostrophe ( ' ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_apostrophe_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_apostrophe_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>
			
			<tr>
				<td>Remove tilde ( ~ ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_tilde_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_tilde_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>

			<tr>
				<td>Remove plus ( + ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_plus_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_plus_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>

			<tr>
				<td>Remove pound ( # ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_pound_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_pound_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>

			<tr>
				<td>Remove ampersand ( & ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_ampersand_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_ampersand_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>

			<tr>
				<td>Remove numbers ( 0123456789 ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_numbers_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_numbers_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>


			
			<tr>
				<td>Remove round brackets ( ( ) ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_round_brackets_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_round_brackets_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>
			
			<tr>
				<td>Remove square brackets ( [ ] ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_square_brackets_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_square_brackets_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>
			
			<tr>
				<td>Remove curly brackets ( { } ) from filename</td>
				<td><input type="checkbox" <?php if ($AUPTAP_remove_curly_brackets_to_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_remove_curly_brackets_to_title"></td>
				<td>Check the box if you want to use it.<br/>It will not be used if <i>Use image filename as title</i> is not checked.</p>
				</td>
			</tr>

			<tr>
				<td align="top">Custom remove filter</td>
				<td align="top"><input type="text" placeholder="e.g. DCIM, img" name="AUPTAP_remove_custom_filter_to_title" size="50" value="<?php echo esc_attr($AUPTAP_remove_custom_filter_to_title); ?>"></td>
				<td>Enter words or characters to filter separated by commas. Filter is case sensitive.<br/>
				</td>
			</tr>


			
			
			</table>
			
			<p><br><br></p>
		</div>


<?php

?>