<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

?>

		<div id="digital_photo_options" style="<?php echo esc_attr($display_digital_photo_options);?>">
			<h3>All options below are only available for a digital photo</h3>
			<p>Informations from the exif of your photo can be used if they are available.</p>
			<hr/>

			<p><br><br></p>
			
			<table cellpadding="2" style="<?php echo esc_attr($display_digital_photo_options);?>">

			
			<tr>
				<td>Autodetect if photo is in colors or in black and white</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_autodetect_colors_from_exif=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_autodetect_colors_from_exif"></td>
				<td><p>Check the box if you want to use it.<br />If not checked, no automatic tagging based on colors or black and white will be used</p>
				</td>
			</tr>

			<tr>
				<td>Autodetect dominant color if photo is in colors</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_autodetect_dominant_color=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_autodetect_dominant_color"></td>
				<td><p>Check the box if you want to use it.<br />If not checked, no automatic tagging based on dominant color will be used</p>
				</td>
			</tr>


			<tr>
				<td>Autodetect palette of colors if photo is in colors</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_autodetect_palette_colors=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_autodetect_palette_colors"></td>
				<td><p>Check the box if you want to use it.<br />If not checked, no automatic tagging based on palette of colors will be used</p>
				</td>
			</tr>


			<tr>
				<td align="top">Number of colors to autodetect if photo is in colors</td>
				<td align="top">
					<select name="AUPTAP_use_autodetect_number_of_colors" >
					<option value="">Select how many colors you want to detect</option>
					<option value="2"<?php if($AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors'] == '2') echo ' SELECTED'; ?>>2</option>
					<option value="3"<?php if($AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors'] == '3') echo ' SELECTED'; ?>>3</option>
					<option value="4"<?php if($AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors'] == '4') echo ' SELECTED'; ?>>4</option>
					<option value="5"<?php if($AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors'] == '5') echo ' SELECTED'; ?>>5</option>
					<option value="6"<?php if($AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors'] == '6') echo ' SELECTED'; ?>>6</option>
					<option value="7"<?php if($AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors'] == '7') echo ' SELECTED'; ?>>7</option>
					<option value="8"<?php if($AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors'] == '8') echo ' SELECTED'; ?>>8</option>
					<option value="9"<?php if($AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors'] == '9') echo ' SELECTED'; ?>>9</option>
					<option value="10"<?php if($AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors'] == '10') echo ' SELECTED'; ?>>10</option>
					<option value="15"<?php if($AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors'] == '15') echo ' SELECTED'; ?>>15</option>
					<option value="20"<?php if($AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors'] == '20') echo ' SELECTED'; ?>>20</option>
					<option value="25"<?php if($AUPTAP_settings['AUPTAP_use_autodetect_number_of_colors'] == '25') echo ' SELECTED'; ?>>25</option>
				  </select>
				</td>
				<td>If none is choosen, 5 colors will be used.<br/>
				</td>
			</tr>

			<tr>
				<td>Autodetect period of day from date</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_daynight_from_date=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_daynight_from_date"></td>
				<td><p>Check the box if you want to use it.<br />If not checked, no period of day tagging will be used</p>
				</td>
			</tr>

			<tr>
				<td>Autodetect season from date</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_season_from_date=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_season_from_date"></td>
				<td><p>Check the box if you want to use it.<br />If not checked, no season tagging will be used</p>
				</td>
			</tr>

			<tr>
				<td>Autodetect long exposure</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_long_exposure_from_exif=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_long_exposure_from_exif"></td>
				<td><p>Check the box if you want to use it.<br />If not checked, no long exposure tagging will be used</p>
				</td>
			</tr>




			
			<tr>
				<td>Use EXIF capture date</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_exif_date=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_exif_date"></td>
				<td><p>Use the photo’s DateTimeOriginal EXIF value for the article date and date-based tags. If it is missing or invalid, the current WordPress date is used.</p>
				</td>
			</tr>
			<tr>
				<td>Use your camera brand in tags</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_exif_camera_in_tags=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_exif_camera_in_tags"></td>
				<td>Check the box if you want to use it.</td>
			</tr>
			<tr>
				<td>Use your focal length in tags</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_exif_focal_in_tags=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_exif_focal_in_tags"></td>
				<td>Check the box if you want to use it.</td>
			</tr>
			<tr>
				<td>Use width</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_exif_width=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_exif_width"></td>
				<td>Check the box if you want to use it.
				</td>
			</tr>
			
			<tr>
				<td>Use height</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_exif_height=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_exif_height"></td>
				<td>Check the box if you want to use it.
				</td>
			</tr>
			
			<tr>
				<td>Autodetect GPS Location</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_exif_gps=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_exif_gps"></td>
				<td>Check the box if you want to use it.
				</td>
			</tr>


			<tr>
				<td>Use Google Maps to show the GPS Location</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_gps_google_maps=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_gps_google_maps"></td>
				<td>Check the box if you want to use it.<br/>If <i>Autodetect GPS Location</i> is checked, this option be used</p>
				</td>
			</tr>
			
			<tr>
				<td align="top">Google Maps API Key</td>
				<td align="top"><input type="password" name="AUPTAP_default_google_maps_api_key" size="50" value="" autocomplete="new-password" placeholder="Leave blank to keep the existing key"></td>
				<td>If you want to use Google Maps, this key is mandatory. <br/><b>Free Google API Key</b> - Google allows a website to call any Google API for free, thousands of times a day.</br>Go to <a href="https://console.developers.google.com" target="_blank">https://console.developers.google.com</a> to get a free API key.</br>
				</td>
			</tr>
			
			<tr>
				<td>If photo, use year as a tag from date</td>
				<td><input type="checkbox" <?php if ($AUPTAP_use_year_from_date=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_use_year_from_date"></td>
				<td><p>Check the box if you want to use it.<br />If not checked, no year tagging will be used</p>
				</td>
			</tr>
			
			
			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo use an ultra wide angle lense add those tags', 'Si la photo utilise un objectif ultra grand-angle, ajouter ces étiquettes')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_ultra_wide_angle_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_ultra_wide_angle_tags); ?>"></td>
				<td>If you want to add some tags based on ULTRA WIDE ANGLE then put them here. <br/>
				</td>
			</tr>

			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo use a wide angle lense add those tags', 'Si la photo utilise un objectif grand-angle, ajouter ces étiquettes')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_wide_angle_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_wide_angle_tags); ?>"></td>
				<td>If you want to add some tags based on WIDE ANGLE then put them here. <br/>
				</td>
			</tr>

			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo use a standard lense add those tags', 'Si la photo utilise un objectif standard, ajouter ces étiquettes')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_standard_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_standard_tags); ?>"></td>
				<td>If you want to add some tags based on STANDARD then put them here. <br/>
				</td>
			</tr>

			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo use a telephoto lense add those tags', 'Si la photo utilise un téléobjectif, ajouter ces étiquettes')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_telephoto_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_telephoto_tags); ?>"></td>
				<td>If you want to add some tags based on TELEPHOTO then put them here. <br/>
				</td>
			</tr>

			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo use a super telephoto lense add those tags', 'Si la photo utilise un super téléobjectif, ajouter ces étiquettes')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_super_telephoto_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_super_telephoto_tags); ?>"></td>
				<td>If you want to add some tags based on SUPER TELEPHOTO then put them here. <br/>
				</td>
			</tr>

			
			
			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo is a square use those tags', 'Si la photo est au format carré, ajouter ces étiquettes')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_square_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_square_tags); ?>"></td>
				<td>If you want to add some square tags then put them here. Eg : 6x6<br/>
				</td>
			</tr>

			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo is a square use those categories', 'Si la photo est au format carré, ajouter ces catégories')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_square_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_square_categories); ?>"></td>
				<td>If you want to add some square categories then put them here. Eg : Square<br/>
				</td>
			</tr>

			
			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo is a 24x36 format use those tags', 'Si la photo est au format 24×36, ajouter ces étiquettes')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_24x36_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_24x36_tags); ?>"></td>
				<td>If you want to add some 24x36 tags then put them here. Eg : 24x36<br/>
				</td>
			</tr>

			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo is a 24x36 format use those categories', 'Si la photo est au format 24×36, ajouter ces catégories')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_24x36_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_24x36_categories); ?>"></td>
				<td>If you want to add some 24x36 categories then put them here. Eg : 24x36<br/>
				</td>
			</tr>


			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo is a 6x5 format use those tags', 'Si la photo est au format 6×5, ajouter ces étiquettes')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_6x5_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_6x5_tags); ?>"></td>
				<td>If you want to add some 6x5 tags then put them here. Eg : 6x5<br/>
				</td>
			</tr>

			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo is a 6x5 format use those categories', 'Si la photo est au format 6×5, ajouter ces catégories')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_6x5_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_6x5_categories); ?>"></td>
				<td>If you want to add some 6x5 categories then put them here. Eg : 6x5<br/>
				</td>
			</tr>

			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo is a 6x7 format use those tags', 'Si la photo est au format 6×7, ajouter ces étiquettes')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_6x7_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_6x7_tags); ?>"></td>
				<td>If you want to add some 6x7 tags then put them here. Eg : 6x7<br/>
				</td>
			</tr>

			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo is a 6x7 format use those categories', 'Si la photo est au format 6×7, ajouter ces catégories')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_6x7_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_6x7_categories); ?>"></td>
				<td>If you want to add some 6x7 categories then put them here. Eg : 6x7<br/>
				</td>
			</tr>

			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo is a 6x17 format use those tags', 'Si la photo est au format 6×17, ajouter ces étiquettes')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_6x17_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_6x17_tags); ?>"></td>
				<td>If you want to add some 6x17 tags then put them here. Eg : 6x17, Panoramic, Medium Format<br/>
				</td>
			</tr>

			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo is a 6x17 format use those categories', 'Si la photo est au format 6×17, ajouter ces catégories')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_6x17_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_6x17_categories); ?>"></td>
				<td>If you want to add some 6x17 categories then put them here. Eg : 6x17<br/>
				</td>
			</tr>
			
				<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo is a XPAN format use those tags', 'Si la photo est au format XPan, ajouter ces étiquettes')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_XPAN_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_XPAN_tags); ?>"></td>
				<td><?php echo esc_html(AUPTAP_admin_legacy_label('If you want to add some XPAN tags then put them here. Eg : 24x65, XPAN, Panoramic', 'Saisissez ici les étiquettes à ajouter pour le format XPan (ex. : 24×65, XPan, panoramique).')); ?><br/>
				</td>
			</tr>

			<tr>
				<td align="top"><?php echo esc_html(AUPTAP_admin_legacy_label('If photo is a XPAN format use those categories', 'Si la photo est au format XPan, ajouter ces catégories')); ?></td>
				<td align="top"><input type="text" name="AUPTAP_default_XPAN_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_XPAN_categories); ?>"></td>
				<td><?php echo esc_html(AUPTAP_admin_legacy_label('If you want to add some XPAN categories then put them here. Eg : XPAN', 'Saisissez ici les catégories à ajouter pour le format XPan (ex. : XPan).')); ?><br/>
				</td>
			</tr>

			
			
			<tr>
				<td align="top">If photo is a long exposure use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_long_exposure_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_long_exposure_tags); ?>"></td>
				<td>If you want to add some long exposure tags then put them here. Eg : Long Exposure<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is a long exposure use those categories</td>
				<td align="top"><input type="text" name="AUPTAP_default_long_exposure_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_long_exposure_categories); ?>"></td>
				<td>If you want to add some long exposure categories then put them here. Eg : Long Exposure<br/>
				</td>
			</tr>
			
			
			<tr>
				<td align="top">If photo is a portrait use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_portrait_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_portrait_tags); ?>"></td>
				<td>If you want to add some portrait tags then put them here. Eg : 3x2, Portrait<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is a landscape use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_landscape_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_landscape_tags); ?>"></td>
				<td>If you want to add some landscape tags then put them here. Eg : 3x2, Landscape, Urban Landscape<br/>
				</td>
			</tr>


			<tr>
				<td align="top">If photo is shot between 6am and noon use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_morning_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_morning_tags); ?>"></td>
				<td>If you want to add some morning tags then put them here. Eg : Morning<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is shot after noon and before 6pm use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_afternoon_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_afternoon_tags); ?>"></td>
				<td>If you want to add some afternoon tags then put them here. Eg : Afternoon<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is shot after 6pm and before 6am use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_night_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_night_tags); ?>"></td>
				<td>If you want to add some night tags then put them here. Eg : Night<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is during spring use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_spring_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_spring_tags); ?>"></td>
				<td>If you want to add some spring tags then put them here. Eg : Spring<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is during summer use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_summer_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_summer_tags); ?>"></td>
				<td>If you want to add some summer tags then put them here. Eg : Summer<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is during autumn use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_autumn_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_autumn_tags); ?>"></td>
				<td>If you want to add some autumn tags then put them here. Eg : Autumn<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is during winter use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_winter_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_winter_tags); ?>"></td>
				<td>If you want to add some winter tags then put them here. Eg : Winter<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is in colors use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_colors_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_colors_tags); ?>"></td>
				<td>If you want to add some colors tags then put them here. Eg : Colors<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is in colors use those categories</td>
				<td align="top"><input type="text" name="AUPTAP_default_colors_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_colors_categories); ?>"></td>
				<td>If you want to add some colors categories then put them here. Eg : Colors<br/>
				</td>
			</tr>


			<tr>
				<td align="top">If photo is in black and white use those tags</td>
				<td align="top"><input type="text" name="AUPTAP_default_bw_tags" size="50" value="<?php echo esc_attr($AUPTAP_default_bw_tags); ?>"></td>
				<td>If you want to add some black and white tags then put them here. Eg : Black and White<br/>
				</td>
			</tr>

			<tr>
				<td align="top">If photo is in black and white use those categories</td>
				<td align="top"><input type="text" name="AUPTAP_default_bw_categories" size="50" value="<?php echo esc_attr($AUPTAP_default_bw_categories); ?>"></td>
				<td>If you want to add some black and white categories then put them here. Eg : Black and White Photography<br/>
				</td>
			</tr>

			</table>
			
					
			
			
			
			<p><br><br></p>
		</div>


<?php

?>