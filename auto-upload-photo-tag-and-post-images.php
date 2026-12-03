<?php

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) exit;

## ===================================
## ### EXIF GET FLOAT
## ===================================

function AUPTAP_exif_get_float($value) { 
  $pos = strpos($value, '/'); 
  if ($pos === false) return (float) $value; 
  $a = (float) substr($value, 0, $pos); 
  $b = (float) substr($value, $pos+1); 
  return ($b == 0) ? ($a) : ($a / $b); 
} 


## ===================================
## ### READ GPS LOCATION
## ===================================
 /**
     * Returns an array of latitude and longitude from the Image file
     * @param image $file
     * @return multitype:number |boolean
     */
//See: http://stackoverflow.com/a/19420991/1288109
//See: http://stackoverflow.com/questions/37167942/how-to-retrive-geolocation-information-from-jpeg-exif-data

function AUPTAP_read_gps_location($file){
    if (!is_string($file) || !is_file($file) || !is_readable($file) || !function_exists('exif_read_data')) {
        return false;
    }

    $info = @exif_read_data($file, 'GPS', true, false);
    if (!is_array($info) || empty($info['GPS']) || !is_array($info['GPS'])) {
        // Some EXIF implementations return GPS fields at the top level.
        $info = @exif_read_data($file, null, true, false);
        if (!is_array($info)) { return false; }
        $gps = isset($info['GPS']) && is_array($info['GPS']) ? $info['GPS'] : $info;
    } else {
        $gps = $info['GPS'];
    }

    if (empty($gps['GPSLatitude']) || empty($gps['GPSLongitude']) ||
        empty($gps['GPSLatitudeRef']) || empty($gps['GPSLongitudeRef']) ||
        !is_array($gps['GPSLatitude']) || !is_array($gps['GPSLongitude']) ||
        count($gps['GPSLatitude']) < 3 || count($gps['GPSLongitude']) < 3) {
        return false;
    }

    $lat_ref = strtolower(trim((string) $gps['GPSLatitudeRef']));
    $lng_ref = strtolower(trim((string) $gps['GPSLongitudeRef']));
    if (!in_array($lat_ref, array('n', 's'), true) || !in_array($lng_ref, array('e', 'w'), true)) {
        return false;
    }

    $parts_to_decimal = function($parts) {
        $values = array();
        foreach (array_slice($parts, 0, 3) as $part) {
            if (is_string($part) && strpos($part, '/') !== false) {
                $fraction = explode('/', $part, 2);
                if (count($fraction) !== 2 || !is_numeric($fraction[0]) || !is_numeric($fraction[1]) || (float) $fraction[1] == 0.0) { return false; }
                $value = (float) $fraction[0] / (float) $fraction[1];
            } elseif (is_numeric($part)) {
                $value = (float) $part;
            } else {
                return false;
            }
            if (!is_finite((float) $value)) { return false; }
            $values[] = (float) $value;
        }
        if (count($values) !== 3 || $values[0] < 0 || $values[1] < 0 || $values[2] < 0) { return false; }
        return $values[0] + ($values[1] / 60) + ($values[2] / 3600);
    };

    $lat = $parts_to_decimal($gps['GPSLatitude']);
    $lng = $parts_to_decimal($gps['GPSLongitude']);
    if ($lat === false || $lng === false || $lat > 90 || $lng > 180) { return false; }
    if ($lat_ref === 's') { $lat *= -1; }
    if ($lng_ref === 'w') { $lng *= -1; }

    return array('lat' => $lat, 'lng' => $lng);
}

## ===================================
## ### FSTOP NUMBER FUNCTIONS
## ===================================

function AUPTAP_exif_get_fstop($aperture_to_convert) { 
  if (!isset($aperture_to_convert)) return false; 
  $apex  = AUPTAP_exif_get_float($aperture_to_convert); 
  $fstop = pow(2, $apex/2); 
  if ($fstop == 0) return false; 
  return 'f/' . round($fstop,1); 
} 



## ===================================
## ### SHUTTER SPEED FUNCTIONS
## ===================================

function AUPTAP_exif_get_shutter($shutter_speed_to_convert) { 
  if (!isset($shutter_speed_to_convert)) return false; 
  $apex    = AUPTAP_exif_get_float($shutter_speed_to_convert); 
  $shutter = pow(2, -$apex); 
  if ($shutter == 0) return false; 
  if ($shutter >= 1) return round($shutter) . 's'; 
  return '1/' . round(1 / $shutter) . 's'; 
} 



## ===================================
## ### GET IMAGE FORMAT RATIO
## ===================================

function AUPTAP_get_image_format_ratio($fpwidth, $fpheight)
{ 
 if ( ( $fpwidth > 0 ) && ($fpheight > 0) ) {
	  
	  if ( $fpwidth > $fpheight ) {
		  
		  return round( ($fpwidth / $fpheight) ,2);
	  }
	  else {
		    return round( ($fpheight / $fpwidth) ,2);
	  }		  
  } else {
    return 0;
  }

}


## =========================================================================
## ### READ EXIF FIELD
## =========================================================================

function AUPTAP_read_exif($file) {
    $meta = array();
    if (!is_string($file) || $file === '' || !is_file($file) || !is_readable($file)) {
        return $meta;
    }

    if (function_exists('exif_read_data')) {
        $exif = @exif_read_data($file, 'ANY_TAG');
        if (is_array($exif)) {
            $field_map = array(
                'GPSLatitude' => 'latitude',
                'GPSLatitudeRef' => 'latitude_ref',
                'GPSLongitude' => 'longitude',
                'GPSLongitudeRef' => 'longitude_ref',
                'ExposureBiasValue' => 'exposure_bias',
                'Flash' => 'flash',
                'Make' => 'make',
                'Model' => 'model',
                'Camera' => 'camera',
                'FNumber' => 'aperture',
                'ApertureValue' => 'aperture',
                'ShutterSpeedValue' => 'shutter_speed',
                'FocalLength' => 'focal_length',
                'DateTimeOriginal' => 'created_timestamp',
                'OffsetTimeOriginal' => 'offset_time_original',
                'Copyright' => 'copyright',
                'Credit' => 'credit',
                'LensModel' => 'lens_model',
                'ExposureProgram' => 'exposure_program',
                'MeteringMode' => 'metering_mode',
                'WhiteBalance' => 'white_balance',
                'SceneCaptureType' => 'scene_capture_type',
                'LightSource' => 'light_source',
                'Artist' => 'artist',
                'ImageDescription' => 'image_description'
            );
            foreach ($field_map as $source_key => $target_key) {
                if (isset($exif[$source_key]) && is_scalar($exif[$source_key])) {
                    $meta[$target_key] = trim((string) $exif[$source_key]);
                }
            }
            // GPS DMS values are arrays of three rational components and must stay arrays.
            if (isset($exif['GPSLatitude']) && is_array($exif['GPSLatitude'])) { $meta['latitude'] = $exif['GPSLatitude']; }
            if (isset($exif['GPSLongitude']) && is_array($exif['GPSLongitude'])) { $meta['longitude'] = $exif['GPSLongitude']; }
            if (isset($exif['ISOSpeedRatings'])) {
                $iso = $exif['ISOSpeedRatings'];
                if (is_array($iso)) { $iso = reset($iso); }
                if (is_scalar($iso)) { $meta['iso'] = trim((string) $iso); }
            }
        }
    }

    // Pixel dimensions are useful even when EXIF support is disabled or stripped.
    $image_size = @getimagesize($file);
    if (is_array($image_size)) {
        if (!empty($image_size[0])) { $meta['width'] = (int) $image_size[0]; }
        if (!empty($image_size[1])) { $meta['height'] = (int) $image_size[1]; }
    }

    return $meta;
}



?>
