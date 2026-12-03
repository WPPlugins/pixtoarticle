<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

?>

		<div id="photo_options" style="<?php echo esc_attr($display_photo_options);?>">
			<h3>All options below are only available for a photo</h3>
			<p>Title will be automatically generated from informations below if they are available.</p>
			<p>It will not be used if <i>Use image filename as title</i> is checked.</p>
			<hr/>

			<p><br><br></p>
			
			<table cellpadding="2" style="<?php echo esc_attr($display_photo_options);?>">
			
			<tr>
				<td>Use an auto-generated title</td>
				<td><input type="checkbox" <?php if ($AUPTAP_generate_title=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_generate_title"></td>
				<td>Check the box if you want to use it.<br />If not checked, no automatic title will be used.<br/>If <i>Use image filename as title</i> is checked, this option will not be used.</p>
				</td>
			</tr>

			<tr>
				<td>Generate title based on an identity ( Firstname ) </td>
				<td><input type="checkbox" <?php if ($AUPTAP_generate_title_with_identity=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_generate_title_with_identity"></td>
				<td>Check the box if you want to use it.<br /><i>Use an auto-generated title</i> should be active also.
				</td>
			</tr>

			<tr>
				<td>Generate title based on Firstname and Lastname  </td>
				<td><input type="checkbox" <?php if ($AUPTAP_generate_title_identity_with_lastname=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_generate_title_identity_with_lastname"></td>
				<td>Check the box if you want to use it.<br /><i>Use an auto-generated title</i> should be active also as well as <i>Generate title based on an identity ( Firstname )</i>.
				</td>
			</tr>
			

			<tr>
				<td align="top">Order of detection of the number of persons on the photo</td>
				<td align="top">
					<select name="AUPTAP_generate_title_identity_based_on_order_of_automatic_detection" >
					<option value="">Select order</option>
					<option value="group-couple-child-individual"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_based_on_order_of_automatic_detection'] == 'group-couple-child-individual') echo ' SELECTED'; ?>>Group, couple, child, individual</option>
					<option value="couple-group-child-individual"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_based_on_order_of_automatic_detection'] == 'couple-group-child-individual') echo ' SELECTED'; ?>>Couple, group, child, individual</option>
					<option value="couple-child-individual-group"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_based_on_order_of_automatic_detection'] == 'couple-child-individual-group') echo ' SELECTED'; ?>>Couple, child, individual, group</option>
					<option value="group-child-individual-couple"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_based_on_order_of_automatic_detection'] == 'group-child-individual-couple') echo ' SELECTED'; ?>>Group, child, individual, couple</option>
					<option value="child-individual-group-couple"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_based_on_order_of_automatic_detection'] == 'child-individual-group-couple') echo ' SELECTED'; ?>>Child, individual, group, couple</option>
					<option value="child-individual-couple-group"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_based_on_order_of_automatic_detection'] == 'child-individual-couple-group') echo ' SELECTED'; ?>>Child, individual, couple, group</option>
				  </select>
				</td>
				<td>If none is choosen, "Group, couple, child, individual" will be used.<br/>
				</td>
			</tr>
			
			
			<tr>
				<td>Generate title based on gender</td>
				<td><input type="checkbox" <?php if ($AUPTAP_generate_title_identity_based_on_gender=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_generate_title_identity_based_on_gender"></td>
				<td>Check the box if you want to use it.<br />Firstname will be based on gender. <i>Use an auto-generated title</i> should be active also as well as <i>Generate title based on an identity ( Firstname )</i>.
				</td>
			</tr>
			
			
			<tr>
				<td align="top">If title based on male gender use those tags to detect</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_male_gender_tags" size="50" value="<?php echo esc_attr($AUPTAP_generate_title_identity_male_gender_tags); ?>"></td>
				<td>Tag(s) used to detect male gender ( Eg : Boy, Male, Men, Man, etc.. ) . <br/>
				</td>
			</tr>

			<tr>
				<td align="top">If title based on female gender use those tags to detect</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_female_gender_tags" size="50" value="<?php echo esc_attr($AUPTAP_generate_title_identity_female_gender_tags); ?>"></td>
				<td>Tag(s) used to detect female gender ( Eg : Female, Woman, Women, Girl, etc.. ) . <br/>
				</td>
			</tr>

			<tr>
				<td align="top">If title based on group of person use those tags to detect</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_group_of_people_tags" size="50" value="<?php echo esc_attr($AUPTAP_generate_title_identity_group_of_people_tags); ?>"></td>
				<td>Tag(s) used to detect group ( Eg : Group, Friends, Sisters, Brothers, etc.. ) . <br/>
				</td>
			</tr>

			<tr>
				<td align="top">If title based on group of person, set amount of men</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_group_of_people_male_amount" size="2" value="<?php echo esc_attr($AUPTAP_generate_title_identity_group_of_people_male_amount); ?>"></td>
				<td><br/>
				</td>
			</tr>

			<tr>
				<td align="top">If title based on group of person, set amount of women</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_group_of_people_female_amount" size="2" value="<?php echo esc_attr($AUPTAP_generate_title_identity_group_of_people_female_amount); ?>"></td>
				<td><br/>
				</td>
			</tr>


			<tr>
				<td align="top">If title based on couple use those tags to detect</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_couple_tags" size="50" value="<?php echo esc_attr($AUPTAP_generate_title_identity_couple_tags); ?>"></td>
				<td>Tag(s) used to detect couple ( Eg : Couple, Lovers, etc.. ) . <br/>
				</td>
			</tr>

			<tr>
				<td>If couple, choose gender</td>
				<td>
					<input type="radio" name="AUPTAP_generate_title_identity_gender_of_couple" value="heterosexual" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_gender_of_couple'] == 'heterosexual') echo 'checked="checked"'; ?>> <label>Heterosexual</label><br />
					<input type="radio" name="AUPTAP_generate_title_identity_gender_of_couple" value="gay" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_gender_of_couple'] == 'gay') echo 'checked="checked"'; ?>> <label>Gay</label><br />
					<input type="radio" name="AUPTAP_generate_title_identity_gender_of_couple" value="lesbian" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_gender_of_couple'] == 'lesbian') echo 'checked="checked"'; ?>> <label>Lesbian</label><br />
				</td>
			</tr>

			<tr>
				<td align="top">If title based on child use those tags to detect</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_child_tags" size="50" value="<?php echo esc_attr($AUPTAP_generate_title_identity_child_tags); ?>"></td>
				<td>Tag(s) used to detect child ( Eg : Child, Childhood, etc.. ) . <br/>
				</td>
			</tr>

			<tr>
				<td>If child, choose gender</td>
				<td>
					<input type="radio" name="AUPTAP_generate_title_identity_gender_of_child" value="boy" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_gender_of_child'] == 'boy') echo 'checked="checked"'; ?>> <label>Boy</label><br />
					<input type="radio" name="AUPTAP_generate_title_identity_gender_of_child" value="girl" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_gender_of_child'] == 'girl') echo 'checked="checked"'; ?>> <label>Girl</label><br />
				</td>
			</tr>

			<tr>
				<td align="top">If title based on male child use this text in front of title</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_child_male_front_text" size="50" value="<?php echo esc_attr($AUPTAP_generate_title_identity_child_male_front_text); ?>"></td>
				<td>Text used in front of title ( Eg : The little, etc.. ) . <br/>
				</td>
			</tr>


			<tr>
				<td align="top">If title based on female child use this text in front of title</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_child_female_front_text" size="50" value="<?php echo esc_attr($AUPTAP_generate_title_identity_child_female_front_text); ?>"></td>
				<td>Text used in front of title ( Eg : The little, etc.. ) . <br/>
				</td>
			</tr>

			<tr>
				<td align="top">If title based on male child use this text after the title</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_child_male_post_text" size="50" value="<?php echo esc_attr($AUPTAP_generate_title_identity_child_male_post_text); ?>"></td>
				<td>Text used after title ( Eg : Aka the best, etc.. ) . <br/>
				</td>
			</tr>


			<tr>
				<td align="top">If title based on female child use this text after the title</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_child_female_post_text" size="50" value="<?php echo esc_attr($AUPTAP_generate_title_identity_child_female_post_text); ?>"></td>
				<td>Text used in after title ( Eg : The prettiest, etc.. ) . <br/>
				</td>
			</tr>



			<tr>
				<td align="top">If title based on firstname</td>
				<td align="top">
					<select name="AUPTAP_generate_title_identity_first_letter_in_firstname" >
					<option value="">Select first letter of firstname</option>
					<option value="A"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'A') echo ' SELECTED'; ?>>A</option>
					<option value="B"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'B') echo ' SELECTED'; ?>>B</option>
					<option value="C"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'C') echo ' SELECTED'; ?>>C</option>
					<option value="D"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'D') echo ' SELECTED'; ?>>D</option>
					<option value="E"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'E') echo ' SELECTED'; ?>>E</option>
					<option value="F"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'F') echo ' SELECTED'; ?>>F</option>
					<option value="G"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'G') echo ' SELECTED'; ?>>G</option>
					<option value="H"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'H') echo ' SELECTED'; ?>>H</option>
					<option value="I"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'I') echo ' SELECTED'; ?>>I</option>
					<option value="J"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'J') echo ' SELECTED'; ?>>J</option>
					<option value="K"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'K') echo ' SELECTED'; ?>>K</option>
					<option value="L"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'L') echo ' SELECTED'; ?>>L</option>
					<option value="M"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'M') echo ' SELECTED'; ?>>M</option>
					<option value="N"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'N') echo ' SELECTED'; ?>>N</option>
					<option value="O"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'O') echo ' SELECTED'; ?>>O</option>
					<option value="P"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'P') echo ' SELECTED'; ?>>P</option>
					<option value="Q"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'Q') echo ' SELECTED'; ?>>Q</option>
					<option value="R"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'R') echo ' SELECTED'; ?>>R</option>
					<option value="S"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'S') echo ' SELECTED'; ?>>S</option>
					<option value="T"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'T') echo ' SELECTED'; ?>>T</option>
					<option value="U"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'U') echo ' SELECTED'; ?>>U</option>
					<option value="V"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'V') echo ' SELECTED'; ?>>V</option>
					<option value="W"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'W') echo ' SELECTED'; ?>>W</option>
					<option value="X"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'X') echo ' SELECTED'; ?>>X</option>
					<option value="Y"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'Y') echo ' SELECTED'; ?>>Y</option>
					<option value="Z"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_firstname'] == 'Z') echo ' SELECTED'; ?>>Z</option>
				  </select>
				</td>
				<td>If none is choosen, a random letter will be used.<br/>
				</td>
			</tr>

			<tr>
				<td align="top">Minimum firstname length</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_min_letters_in_firstname" size="2" value="<?php echo esc_attr($AUPTAP_generate_title_identity_min_letters_in_firstname); ?>"></td>
				<td><br/>
				</td>
			</tr>

			<tr>
				<td align="top">Maximum firstname length</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_max_letters_in_firstname" size="2" value="<?php echo esc_attr($AUPTAP_generate_title_identity_max_letters_in_firstname); ?>"></td>
				<td><br/>
				</td>
			</tr>
		
			<tr>
				<td>Popularity of firstname</td>
				<td>
					<input type="radio" name="AUPTAP_generate_title_identity_popularity_of_firstname" value="random" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_popularity_of_firstname'] == 'random') echo 'checked="checked"'; ?>> <label>Random</label><br />
					<input type="radio" name="AUPTAP_generate_title_identity_popularity_of_firstname" value="high" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_popularity_of_firstname'] == 'high') echo 'checked="checked"'; ?>> <label>High</label><br />
					<input type="radio" name="AUPTAP_generate_title_identity_popularity_of_firstname" value="medium" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_popularity_of_firstname'] == 'medium') echo 'checked="checked"'; ?>> <label>Medium</label><br />
					<input type="radio" name="AUPTAP_generate_title_identity_popularity_of_firstname" value="low" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_popularity_of_firstname'] == 'low') echo 'checked="checked"'; ?>> <label>Low</label><br />
				</td>
			</tr>


			<tr>
				<td align="top">If title based on lastname</td>
				<td align="top">
					<select name="AUPTAP_generate_title_identity_first_letter_in_lastname" >
					<option value="">Select first letter of lastname</option>
					<option value="A"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'A') echo ' SELECTED'; ?>>A</option>
					<option value="B"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'B') echo ' SELECTED'; ?>>B</option>
					<option value="C"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'C') echo ' SELECTED'; ?>>C</option>
					<option value="D"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'D') echo ' SELECTED'; ?>>D</option>
					<option value="E"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'E') echo ' SELECTED'; ?>>E</option>
					<option value="F"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'F') echo ' SELECTED'; ?>>F</option>
					<option value="G"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'G') echo ' SELECTED'; ?>>G</option>
					<option value="H"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'H') echo ' SELECTED'; ?>>H</option>
					<option value="I"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'I') echo ' SELECTED'; ?>>I</option>
					<option value="J"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'J') echo ' SELECTED'; ?>>J</option>
					<option value="K"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'K') echo ' SELECTED'; ?>>K</option>
					<option value="L"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'L') echo ' SELECTED'; ?>>L</option>
					<option value="M"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'M') echo ' SELECTED'; ?>>M</option>
					<option value="N"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'N') echo ' SELECTED'; ?>>N</option>
					<option value="O"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'O') echo ' SELECTED'; ?>>O</option>
					<option value="P"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'P') echo ' SELECTED'; ?>>P</option>
					<option value="Q"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'Q') echo ' SELECTED'; ?>>Q</option>
					<option value="R"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'R') echo ' SELECTED'; ?>>R</option>
					<option value="S"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'S') echo ' SELECTED'; ?>>S</option>
					<option value="T"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'T') echo ' SELECTED'; ?>>T</option>
					<option value="U"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'U') echo ' SELECTED'; ?>>U</option>
					<option value="V"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'V') echo ' SELECTED'; ?>>V</option>
					<option value="W"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'W') echo ' SELECTED'; ?>>W</option>
					<option value="X"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'X') echo ' SELECTED'; ?>>X</option>
					<option value="Y"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'Y') echo ' SELECTED'; ?>>Y</option>
					<option value="Z"<?php if($AUPTAP_settings['AUPTAP_generate_title_identity_first_letter_in_lastname'] == 'Z') echo ' SELECTED'; ?>>Z</option>
				  </select>
				</td>
				<td>If none is choosen, a random letter will be used.<br/>
				</td>
			</tr>

			<tr>
				<td align="top">Minimum lastname length</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_min_letters_in_lastname" size="2" value="<?php echo esc_attr($AUPTAP_generate_title_identity_min_letters_in_lastname); ?>"></td>
				<td><br/>
				</td>
			</tr>

			<tr>
				<td align="top">Maximum lastname length</td>
				<td align="top"><input type="text" name="AUPTAP_generate_title_identity_max_letters_in_lastname" size="2" value="<?php echo esc_attr($AUPTAP_generate_title_identity_max_letters_in_lastname); ?>"></td>
				<td><br/>
				</td>
			</tr>


			<tr>
				<td>Popularity of lastname</td>
				<td>
					<input type="radio" name="AUPTAP_generate_title_identity_popularity_of_lastname" value="random" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_popularity_of_lastname'] == 'random') echo 'checked="checked"'; ?>> <label>Random</label><br />
					<input type="radio" name="AUPTAP_generate_title_identity_popularity_of_lastname" value="high" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_popularity_of_lastname'] == 'high') echo 'checked="checked"'; ?>> <label>High</label><br />
					<input type="radio" name="AUPTAP_generate_title_identity_popularity_of_lastname" value="medium" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_popularity_of_lastname'] == 'medium') echo 'checked="checked"'; ?>> <label>Medium</label><br />
					<input type="radio" name="AUPTAP_generate_title_identity_popularity_of_lastname" value="low" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_popularity_of_lastname'] == 'low') echo 'checked="checked"'; ?>> <label>Low</label><br />
				</td>
			</tr>


			
			<tr>
				<td>Generate title based on speech community</td>
				<td><input type="checkbox" <?php if ($AUPTAP_generate_title_identity_based_on_speech_community=='Y') {echo 'checked="true"';} ?>value="Y" name="AUPTAP_generate_title_identity_based_on_speech_community"></td>
				<td>Check the box if you want to use it. Firstname and Lastname will be based on speech community. Auto-generated title should be active also as well as title based on identity.
				</td>
			</tr>
			
			<tr>
				<td>Speech community</td>
				<td>
					<input type="radio" name="AUPTAP_generate_title_identity_speech_community" value="" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_speech_community'] == '') echo 'checked="checked"'; ?>> <label>All communities</label></br>
					<input type="radio" name="AUPTAP_generate_title_identity_speech_community" value="0" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_speech_community'] == '0') echo 'checked="checked"'; ?>> <label>English</label></br>
					<input type="radio" name="AUPTAP_generate_title_identity_speech_community" value="1" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_speech_community'] == '1') echo 'checked="checked"'; ?>> <label>French</label></br>
					<input type="radio" name="AUPTAP_generate_title_identity_speech_community" value="2" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_speech_community'] == '2') echo 'checked="checked"'; ?>> <label>Arabic</label></br>
					<input type="radio" name="AUPTAP_generate_title_identity_speech_community" value="3" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_speech_community'] == '3') echo 'checked="checked"'; ?>> <label>Spanish</label></br>
					<input type="radio" name="AUPTAP_generate_title_identity_speech_community" value="4" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_speech_community'] == '4') echo 'checked="checked"'; ?>> <label>Italian</label></br>
					<input type="radio" name="AUPTAP_generate_title_identity_speech_community" value="5" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_speech_community'] == '5') echo 'checked="checked"'; ?>> <label>Japanese</label></br>
					<input type="radio" name="AUPTAP_generate_title_identity_speech_community" value="6" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_speech_community'] == '6') echo 'checked="checked"'; ?>> <label>Korean</label></br>
					<input type="radio" name="AUPTAP_generate_title_identity_speech_community" value="7" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_speech_community'] == '7') echo 'checked="checked"'; ?>> <label>Chinese</label></br>
					<input type="radio" name="AUPTAP_generate_title_identity_speech_community" value="8" <?php if($AUPTAP_settings['AUPTAP_generate_title_identity_speech_community'] == '8') echo 'checked="checked"'; ?>> <label>Portuguese</label></br>				</td>
			</tr>
			
			
			
			</table>
			
					
			
			<p><br><br></p>
		</div>


<?php

?>