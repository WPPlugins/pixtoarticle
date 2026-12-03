=== PixToArticle – Easy Photo To Post As Article With Metadata ===
Contributors: dufour_l
Tags: photography, media-library, exif, image-tags, auto-post
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 2.4.1
License: GPLv2
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Turn uploaded photos into WordPress articles using EXIF metadata, smart tags, local image analysis and optional AI assistance.

== Description ==

PixToArticle helps photographers turn media uploads into organized WordPress posts. When an image is uploaded to the WordPress Media Library, the plugin can create a post and automatically prepare its title, image attributes, categories and tags using the settings you choose.

The plugin combines traditional photo metadata processing with optional local image analysis and optional remote AI image analysis.

= Main features =

* Automatically create a WordPress post when a photo is uploaded to the Media Library.
* Support single and multiple image uploads.
* Use image filename and EXIF metadata to help generate titles and tags.
* Read photographic metadata such as capture date, camera, lens, focal length, dimensions and, when available and enabled, GPS information.
* Detect image dimensions, orientation, brightness, saturation, grayscale/colour characteristics and dominant colours using the server's GD image library.
* Support digital and analog photography metadata, including formats, film-related information and long exposure options.
* Configure post status, post format, default content, image title, ALT text, caption, description and HREF behavior.
* Set a global limit for automatically generated tags while preserving manually assigned tags and categories.
* Optionally analyse photos with the OpenAI API to generate scene descriptions, photographic observations, title ideas, suggested tags and categories.
* Review the local and remote analysis results from the Media Library attachment screen.
* Track API token usage and display indicative cost estimates when remote AI analysis is used.
* Export and restore plugin settings using the built-in backup tools.
* Includes translations for several languages; the administration interface includes French localization.

= Local image analysis =

Local analysis runs on your WordPress server and uses the PHP GD extension. It can calculate image dimensions, orientation, luminance, saturation, grayscale/colour characteristics and a palette of dominant colours. Local analysis does not require an external AI service.

= Optional OpenAI image analysis =

Remote AI analysis is optional and disabled by default. To use it, an administrator must enable remote analysis, provide their own OpenAI API key and explicitly confirm that images may be sent to the OpenAI API.

When enabled, the plugin sends a temporary, metadata-stripped copy of the uploaded image to the OpenAI Responses API at api.openai.com for analysis. The original WordPress media file is not modified. The API key is stored separately from ordinary plugin settings exports. The plugin records limited API usage information, such as model, request status, token counts and estimated cost; it does not store the image bytes, API key, prompt or generated model response in the usage ledger.

Use of the OpenAI service is subject to OpenAI's terms and privacy policies. API access, model availability and charges are managed by the site owner through their own OpenAI account. See https://openai.com/policies/terms-of-use/ and https://openai.com/policies/privacy-policy/.

= Optional Google Maps integration =

Some GPS-related features can display a location using Google Maps when the site administrator configures a Google Maps API key and enables the relevant option. In that case, the visitor's browser may contact Google Maps services. Google terms and privacy policy apply: https://policies.google.com/privacy.

== Installation ==

1. Upload the `pixtoarticle` folder to the `/wp-content/plugins/` directory, or install the ZIP file through Plugins > Add New > Upload Plugin.
2. Activate the plugin through the Plugins menu in WordPress.
3. Open Settings > PixToArticle.
4. Review the General, Media, Photography, Digital Photography, Analog Photography, Filename Keywords, Backup and AI Analysis settings.
5. Configure the post author, publication status and metadata behavior before uploading photos.
6. Upload one or more images through Media > Add New. The plugin will process eligible images according to your settings and create posts automatically.

For remote AI analysis, install/enable PHP GD for local image analysis, configure your own OpenAI API key in the AI Analysis tab, enable remote analysis and explicitly accept image transmission. Keep the generated post status set to Draft while testing your configuration.

== Frequently Asked Questions ==

= Does the plugin create a post for every uploaded image? =

The plugin is designed to create posts from eligible image uploads. The post author, status, format and content behavior can be configured in the settings.

= Does it work with multiple image uploads? =

Yes. The plugin supports the WordPress Media Library's multiple-file upload workflow and can create posts for uploaded images.

= Is an OpenAI API key required? =

No. Local metadata and image analysis features can be used without OpenAI. Remote AI analysis is optional, disabled by default and requires the site owner to provide their own API key and explicitly consent to sending image copies to OpenAI.

= Are images sent to OpenAI automatically? =

No. Remote analysis is disabled by default. It only runs after an administrator enables the feature, supplies an API key and confirms consent. The plugin sends a temporary copy with embedded metadata removed; it does not replace the original Media Library file.

= Does local analysis require GD? =

Yes. The server needs the PHP GD extension for local image analysis, including dimensions, luminance, saturation and colour palette calculations. Other plugin features may still be used without GD, but local image analysis will not be available.

= Does the plugin modify the original photo? =

No. Image preparation for remote AI analysis uses a temporary copy. The original image stored in the WordPress Media Library remains unchanged.

= Can I preserve my manually assigned tags? =

The plugin includes logic to preserve manually assigned tags and categories while managing its automatically generated metadata. Review the settings and test the behavior with your site's taxonomy workflow before enabling automatic publication.

= Where can I get support? =

Please use the WordPress.org support forum for this plugin after it is approved and listed in the Plugin Directory.

== Privacy ==

The plugin processes uploaded image files and their metadata on the WordPress site. Depending on enabled settings, EXIF fields may include capture dates, camera information and GPS coordinates. GPS information can be used to generate location-related metadata or map links.

Remote AI image analysis is an explicit opt-in feature. When enabled and consented to by an administrator, a temporary image copy is sent to OpenAI's API. The site owner must provide and pay for their own API access. API usage statistics are stored locally in WordPress; the usage ledger is designed not to store image bytes, API keys, prompts or generated responses.

If Google Maps features are enabled and configured, the browser may load Google Maps resources. The site owner is responsible for informing site visitors as appropriate under their privacy obligations and for configuring the relevant third-party services.

== Screenshots ==

1. General settings: configure automatic post creation, publication status, image attributes and automatic tag limits.
2. AI analysis settings: configure optional local and remote photo analysis, writing preferences and API usage reporting.
3. Photo analysis panel: review local image measurements, colour palette and AI-generated photographic observations.
4. API usage dashboard: review token usage, estimated costs, configured budget and recent remote analysis requests.

== Changelog ==

= 2.4.1 =
* Synchronize the AI-applied article title with the matching image HTML title attribute, while preserving a manually edited image title.
* Improve Google Maps privacy handling: do not expose old map API keys from post content, and remove legacy map scripts, embeds and placeholders from disabled-map views, feeds and excerpts.
* Keep Google Maps loading limited to an explicit administrator opt-in with a currently configured key.
* Verify administrator capability and request nonces before processing settings, upload metadata, imports and exports.
* Prevent settings-page visits from triggering backup rotation; run automatic backups only after a completed update of PixToArticle and when the setting is enabled.
* Validate imported settings against the known option schema and reject unknown keys.
* Keep the OpenAI API key out of ordinary settings exports and preserve its separate credential storage.

= 2.4.0 =
* Stable release consolidating the qualified 2.4.0 development series through dev4.28.
* Improves the reliability of scheduled AI retries when an attachment analysis lock is temporarily held, with a separate bounded retry counter.
* Applies JPEG EXIF orientation to temporary AI analysis copies and limits their longest edge to 2048 pixels to reduce memory usage.
* Removes embedded metadata from the temporary remote-analysis copy while leaving the original Media Library image unchanged.
* Adds shutdown-time fallback cleanup for private temporary image files.
* Retains per-attachment locking, token-owned lock release, idempotent successful analysis and bounded API retry behavior.
* Includes settings backup and restore improvements from the 2.4.0 development series.

= 2.3.0 =
* Applies a global limit and selection strategy to automatically generated tags.
* Preserves manually assigned tags and categories when automatic metadata is recalculated.
* Uses a validated EXIF capture date for generated post dates, with a safe fallback.
* Keeps remote AI image analysis optional and consent-based.
