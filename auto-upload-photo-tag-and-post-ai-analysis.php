<?php
/**
 * Optional image analysis pipeline for PixToArticle.
 * Local analysis uses GD when available. Remote vision is opt-in and sends the
 * uploaded image to the configured OpenAI API account.
 */
if (!defined('ABSPATH')) { exit; }

function AUPTAP_ai_defaults() {
    return array(
        'local_enabled' => 'N',
        'remote_enabled' => 'N',
        'remote_consent' => 'N',
        'model' => 'gpt-4.1-mini',
        'max_remote_bytes' => 8388608,
        'detail' => 'high',
        'auto_apply_title' => 'N',
        'auto_add_object_tags' => 'Y',
        'max_ai_tags' => 12,
        'tag_limit_enabled' => 'Y',
        'tag_strategy' => 'balanced',
        'auto_add_description' => 'N',
        'auto_add_categories' => 'Y',
        'title_strategy' => 'mixed',
        'editorial_style' => 'documentary',
        'fictional_name_fallback' => 'mixed',
        'ai_language' => 'en',
        'title_focus_main_subject' => 'N',
        'usage_input_rate' => '0.40',
        'usage_cached_rate' => '0.10',
        'usage_output_rate' => '1.60',
        'usage_monthly_budget' => '10.00',
    );
}

function AUPTAP_ai_get_settings() {
    $saved = get_option('auxtap_ai_settings', array());
    if (!is_array($saved)) { $saved = array(); }
    // Migrate the alpha3 legacy location once, then keep credentials isolated
    // from ordinary plugin settings and all existing settings-backup exports.
    if (!empty($saved['api_key'])) {
        $legacy_key = (string) $saved['api_key'];
        if (!get_option('auxtap_ai_api_key', '')) { update_option('auxtap_ai_api_key', $legacy_key, false); }
        unset($saved['api_key']);
        update_option('auxtap_ai_settings', $saved, false);
    }
    // One-time defaults for the General-tab tag controls; alpha24's former default was 8.
    if (!array_key_exists('tag_limit_enabled', $saved)) {
        $saved['tag_limit_enabled'] = 'Y';
        $saved['max_ai_tags'] = 12;
        $saved['tag_strategy'] = 'balanced';
        update_option('auxtap_ai_settings', $saved, false);
    }
    $saved['api_key'] = (string) get_option('auxtap_ai_api_key', '');
    return array_merge(AUPTAP_ai_defaults(), $saved);
}

/**
 * Update a privacy-minimal monthly aggregate. Unlike the recent-event ledger,
 * this rollup is not truncated, so monthly totals remain accurate after 500 calls.
 */
function AUPTAP_ai_usage_rollup_add_event(&$rollup, $event) {
    if (!is_array($rollup)) { $rollup = array(); }
    $time = (string) ($event['time'] ?? '');
    $month = substr($time, 0, 7);
    $day = substr($time, 0, 10);
    if (!preg_match('/^\d{4}-\d{2}$/', $month) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $day)) { return; }
    if (!isset($rollup[$month]) || !is_array($rollup[$month])) {
        $rollup[$month] = array('calls'=>0,'failures'=>0,'input_tokens'=>0,'output_tokens'=>0,'cached_tokens'=>0,'cost'=>0.0,'models'=>array(),'daily'=>array());
    }
    $entry = &$rollup[$month];
    $entry['calls']++;
    if (($event['status'] ?? 'success') !== 'success') { $entry['failures']++; }
    $entry['input_tokens'] += max(0, (int) ($event['input_tokens'] ?? 0));
    $entry['output_tokens'] += max(0, (int) ($event['output_tokens'] ?? 0));
    $entry['cached_tokens'] += max(0, (int) ($event['cached_tokens'] ?? 0));
    $cost = max(0, (float) ($event['estimated_cost_usd'] ?? 0));
    $entry['cost'] += $cost;
    $model = (string) ($event['model'] ?? 'unknown');
    $entry['models'][$model] = (int) ($entry['models'][$model] ?? 0) + 1;
    if (!isset($entry['daily'][$day])) { $entry['daily'][$day] = array('calls'=>0,'cost'=>0.0); }
    $entry['daily'][$day]['calls']++;
    $entry['daily'][$day]['cost'] += $cost;
    unset($entry);
}

/** One-time migration from the bounded recent ledger to cumulative month totals. */
function AUPTAP_ai_usage_rollup_migrate() {
    if (get_option('auxtap_ai_usage_rollup_version', '') === '1') { return; }
    $rollup = get_option('auxtap_ai_usage_monthly_rollup', array());
    if (!is_array($rollup)) { $rollup = array(); }
    $events = get_option('auxtap_ai_usage_ledger', array());
    if (is_array($events)) {
        foreach ($events as $event) {
            if (is_array($event)) { AUPTAP_ai_usage_rollup_add_event($rollup, $event); }
        }
    }
    update_option('auxtap_ai_usage_monthly_rollup', $rollup, false);
    update_option('auxtap_ai_usage_rollup_version', '1', false);
}

/** Append a privacy-minimal usage event; keep only the latest 500 entries. */
function AUPTAP_ai_record_usage($usage, $model, $status = 'success') {
    if (!is_array($usage)) { $usage = array(); }
    $input = max(0, (int) ($usage['input_tokens'] ?? 0));
    $output = max(0, (int) ($usage['output_tokens'] ?? 0));
    // Cached input is a subset of input tokens; clamp malformed provider usage defensively.
    $cached = min($input, max(0, (int) ($usage['input_tokens_details']['cached_tokens'] ?? 0)));
    $settings = AUPTAP_ai_get_settings();
    $input_rate = max(0, (float) ($settings['usage_input_rate'] ?? 0.40));
    $cached_rate = max(0, (float) ($settings['usage_cached_rate'] ?? 0.10));
    $output_rate = max(0, (float) ($settings['usage_output_rate'] ?? 1.60));
    $billable_input = max(0, $input - $cached);
    $cost = (($billable_input * $input_rate) + ($cached * $cached_rate) + ($output * $output_rate)) / 1000000;
    $events = get_option('auxtap_ai_usage_ledger', array());
    if (!is_array($events)) { $events = array(); }
    $event = array(
        'time' => gmdate('c'), 'model' => sanitize_text_field((string) $model),
        'status' => sanitize_key($status), 'input_tokens' => $input,
        'cached_tokens' => min($cached, $input), 'output_tokens' => $output,
        'total_tokens' => max(0, (int) ($usage['total_tokens'] ?? ($input + $output))),
        'estimated_cost_usd' => round($cost, 8),
        'pricing' => array('input' => $input_rate, 'cached' => $cached_rate, 'output' => $output_rate)
    );
    AUPTAP_ai_usage_rollup_migrate();
    $rollup = get_option('auxtap_ai_usage_monthly_rollup', array());
    if (!is_array($rollup)) { $rollup = array(); }
    AUPTAP_ai_usage_rollup_add_event($rollup, $event);
    update_option('auxtap_ai_usage_monthly_rollup', $rollup, false);
    $events[] = $event;
    if (count($events) > 500) { $events = array_slice($events, -500); }
    update_option('auxtap_ai_usage_ledger', $events, false);
}

/** Render usage dashboard and editable indicative pricing. */
function AUPTAP_ai_render_usage_dashboard($settings) {
    if (!current_user_can('manage_options')) { return; }
    $events = get_option('auxtap_ai_usage_ledger', array());
    if (!is_array($events)) { $events = array(); }
    AUPTAP_ai_usage_rollup_migrate();
    $month = gmdate('Y-m');
    $rollup = get_option('auxtap_ai_usage_monthly_rollup', array());
    $month_data = is_array($rollup) && isset($rollup[$month]) && is_array($rollup[$month]) ? $rollup[$month] : array();
    $month_cost = (float) ($month_data['cost'] ?? 0);
    $month_calls = (int) ($month_data['calls'] ?? 0);
    $month_input = (int) ($month_data['input_tokens'] ?? 0);
    $month_output = (int) ($month_data['output_tokens'] ?? 0);
    $month_cached = (int) ($month_data['cached_tokens'] ?? 0);
    $month_failures = (int) ($month_data['failures'] ?? 0);
    $models = is_array($month_data['models'] ?? null) ? $month_data['models'] : array();
    $daily = is_array($month_data['daily'] ?? null) ? $month_data['daily'] : array();
    $budget = max(0, (float) ($settings['usage_monthly_budget'] ?? 10));
    $percent = $budget > 0 ? min(100, ($month_cost / $budget) * 100) : 0;
    ?>
    <p><?php echo esc_html(AUPTAP_admin_legacy_label('Current month (UTC):', 'Mois en cours (UTC) :')); ?> <strong><?php echo esc_html($month); ?></strong> · <?php echo esc_html(AUPTAP_admin_legacy_label('API calls:', 'Appels API :')); ?> <strong><?php echo esc_html(number_format_i18n($month_calls)); ?></strong> · <?php echo esc_html(AUPTAP_admin_legacy_label('Estimated cost:', 'Coût estimé :')); ?> <strong><?php echo esc_html('$'.number_format_i18n($month_cost, 4)); ?></strong></p>
    <p><?php echo esc_html(AUPTAP_admin_legacy_label('Models:', 'Modèles :')); ?> <?php echo esc_html(implode(', ', array_map(function($name, $count) { return $name . ' (' . $count . ')'; }, array_keys($models), array_values($models)))); ?> · <?php echo esc_html(AUPTAP_admin_legacy_label('Failed/incomplete calls:', 'Appels échoués/incomplets :')); ?> <?php echo esc_html(number_format_i18n($month_failures)); ?> · <?php echo esc_html(AUPTAP_admin_legacy_label('Input tokens:', 'Jetons en entrée :')); ?> <?php echo esc_html(number_format_i18n($month_input)); ?> · <?php echo esc_html(AUPTAP_admin_legacy_label('Cached input:', 'Entrée mise en cache :')); ?> <?php echo esc_html(number_format_i18n($month_cached)); ?> · <?php echo esc_html(AUPTAP_admin_legacy_label('Output tokens:', 'Jetons en sortie :')); ?> <?php echo esc_html(number_format_i18n($month_output)); ?></p>
    <?php if ($budget > 0) : ?><p><?php echo esc_html(AUPTAP_admin_legacy_label('Budget indicatif :', 'Budget indicatif :')); ?> $<?php echo esc_html(number_format_i18n($budget, 2)); ?> · <?php echo esc_html(number_format_i18n($percent, 1)); ?>% <?php echo esc_html(AUPTAP_admin_legacy_label('used', 'utilisé')); ?></p><div style="max-width:520px;height:12px;background:#e5e5e5;border-radius:8px;overflow:hidden"><div style="height:12px;width:<?php echo esc_attr((string) $percent); ?>%;background:<?php echo $percent >= 90 ? '#d63638' : ($percent >= 75 ? '#dba617' : '#2271b1'); ?>"></div></div><?php if ($budget > 0 && $percent >= 90) : ?><p class="notice notice-error inline"><strong><?php echo esc_html(AUPTAP_admin_legacy_label('Budget alert:', 'Alerte budget :')); ?></strong> <?php echo esc_html(AUPTAP_admin_legacy_label('90% or more of the indicative monthly budget has been reached.', '90 % ou plus du budget mensuel indicatif a été atteint.')); ?></p><?php elseif ($budget > 0 && $percent >= 75) : ?><p class="notice notice-warning inline"><?php echo esc_html(AUPTAP_admin_legacy_label('Budget alert: 75% or more of the indicative monthly budget has been reached.', 'Alerte budget : 75 % ou plus du budget mensuel indicatif a été atteint.')); ?></p><?php elseif ($budget > 0 && $percent >= 50) : ?><p class="notice notice-info inline"><?php echo esc_html(AUPTAP_admin_legacy_label('Budget notice: 50% or more of the indicative monthly budget has been reached.', 'Information budget : 50 % ou plus du budget mensuel indicatif a été atteint.')); ?></p><?php endif; ?><?php endif; ?>
    <p class="description"><?php echo esc_html(AUPTAP_admin_legacy_label('Costs are estimates calculated from the token usage returned by the API and the rates below. Image billing, account-specific discounts, taxes and price changes may cause differences. This is not your OpenAI account balance.', 'Les coûts sont estimés à partir de la consommation de jetons renvoyée par l’API et des tarifs ci-dessous. La facturation des images, les remises propres au compte, les taxes et les changements de tarifs peuvent entraîner des écarts. Il ne s’agit pas du solde de votre compte OpenAI.')); ?></p>
    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
      <input type="hidden" name="action" value="auxtap_ai_save_settings"><input type="hidden" name="usage_only" value="1"><?php wp_nonce_field('auxtap_ai_save_settings', 'auxtap_ai_nonce'); ?>
      <p><label><?php echo esc_html(AUPTAP_admin_legacy_label('Input price / 1M tokens (USD)', 'Prix des jetons en entrée / million (USD)')); ?> <input type="number" step="0.0001" min="0" name="usage_input_rate" value="<?php echo esc_attr((string) ($settings['usage_input_rate'] ?? '0.40')); ?>"></label> &nbsp;
      <label><?php echo esc_html(AUPTAP_admin_legacy_label('Cached input / 1M', 'Entrée mise en cache / million')); ?> <input type="number" step="0.0001" min="0" name="usage_cached_rate" value="<?php echo esc_attr((string) ($settings['usage_cached_rate'] ?? '0.10')); ?>"></label> &nbsp;
      <label><?php echo esc_html(AUPTAP_admin_legacy_label('Output / 1M', 'Sortie / million')); ?> <input type="number" step="0.0001" min="0" name="usage_output_rate" value="<?php echo esc_attr((string) ($settings['usage_output_rate'] ?? '1.60')); ?>"></label></p>
      <p><label><?php echo esc_html(AUPTAP_admin_legacy_label('Monthly indicative budget (USD)', 'Budget mensuel indicatif (USD)')); ?> <input type="number" step="0.01" min="0" name="usage_monthly_budget" value="<?php echo esc_attr((string) ($settings['usage_monthly_budget'] ?? '10.00')); ?>"></label></p>
      <?php submit_button(AUPTAP_admin_legacy_label('Save usage pricing and budget', 'Enregistrer les tarifs et le budget API'), 'secondary', 'submit', false); ?>
    </form>
    <h3><?php echo esc_html(AUPTAP_admin_legacy_label('Daily history (current month, UTC)', 'Historique quotidien (mois en cours, UTC)')); ?></h3><table class="widefat striped"><thead><tr><th><?php echo esc_html(AUPTAP_admin_legacy_label('Date', 'Date')); ?></th><th><?php echo esc_html(AUPTAP_admin_legacy_label('Calls', 'Appels')); ?></th><th><?php echo esc_html(AUPTAP_admin_legacy_label('Estimated USD', 'Coût estimé (USD)')); ?></th></tr></thead><tbody><?php if (!$daily) : ?><tr><td colspan="3"><?php echo esc_html(AUPTAP_admin_legacy_label('No daily usage yet.', 'Aucune consommation quotidienne pour le moment.')); ?></td></tr><?php else : ksort($daily); foreach ($daily as $day => $totals) : ?><tr><td><?php echo esc_html($day); ?></td><td><?php echo esc_html(number_format_i18n($totals['calls'])); ?></td><td><?php echo esc_html(number_format_i18n($totals['cost'], 6)); ?></td></tr><?php endforeach; endif; ?></tbody></table>
    <h3><?php echo esc_html(AUPTAP_admin_legacy_label('Recent API calls', 'Appels API récents')); ?></h3>
    <table class="widefat striped"><thead><tr><th>Date (UTC)</th><th>Modèle</th><th>Statut</th><th>Entrée</th><th>Cache</th><th>Sortie</th><th>Coût estimé (USD)</th></tr></thead><tbody>
    <?php $recent = array_slice(array_reverse($events), 0, 20); if (!$recent) : ?><tr><td colspan="7"><?php echo esc_html(AUPTAP_admin_legacy_label('No API usage recorded yet. A successful remote analysis will populate this table.', 'Aucune consommation API enregistrée. Une analyse distante réussie alimentera ce tableau.')); ?></td></tr><?php else : foreach ($recent as $event) : ?><tr><td><?php echo esc_html((string) ($event['time'] ?? '')); ?></td><td><?php echo esc_html((string) ($event['model'] ?? '')); ?></td><td><?php echo esc_html((string) ($event['status'] ?? '')); ?></td><td><?php echo esc_html(number_format_i18n((int) ($event['input_tokens'] ?? 0))); ?></td><td><?php echo esc_html(number_format_i18n((int) ($event['cached_tokens'] ?? 0))); ?></td><td><?php echo esc_html(number_format_i18n((int) ($event['output_tokens'] ?? 0))); ?></td><td><?php echo esc_html(number_format_i18n((float) ($event['estimated_cost_usd'] ?? 0), 6)); ?></td></tr><?php endforeach; endif; ?>
    </tbody></table>
    <p><a href="https://platform.openai.com/usage" target="_blank" rel="noopener noreferrer" ><?php echo esc_html(AUPTAP_admin_legacy_label('Open OpenAI API usage dashboard', 'Ouvrir le tableau de bord d’utilisation de l’API OpenAI')); ?></a> · <a href="https://developers.openai.com/api/docs/pricing" target="_blank" rel="noopener noreferrer" ><?php echo esc_html(AUPTAP_admin_legacy_label('Official API pricing', 'Tarifs officiels de l’API')); ?></a></p>
    <?php
}

function AUPTAP_ai_render_settings_page($embedded = false) {
    if (!current_user_can('manage_options')) { return; }
    $settings = AUPTAP_ai_get_settings();
    $notice = '';
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only redirect status flag; no state change occurs.
    $AUPTAP_ai_updated_flag = isset($_GET['updated']) ? sanitize_text_field(wp_unslash($_GET['updated'])) : '';
    if ($AUPTAP_ai_updated_flag === '1') {
        $notice = '<div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>';
    }
    $languages = array(
        'fr' => 'French', 'en' => 'English', 'es' => 'Spanish', 'de' => 'German',
        'it' => 'Italian', 'pt' => 'Portuguese', 'nl' => 'Dutch', 'ja' => 'Japanese', 'zh' => 'Chinese'
    );
    ?>
    <?php if (!$embedded) : ?><div class="wrap"><h1>PixToArticle – Analyse IA (<?php echo esc_html( AUPTAP_VERSION ); ?>)</h1><?php endif; ?>
      <?php echo wp_kses_post($notice); ?>
      <p>AI analysis is stored with the attachment. Automatically applying AI titles, descriptions, tags and categories remains optional and can be controlled independently.</p>
      <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <input type="hidden" name="action" value="auxtap_ai_save_settings">
        <?php wp_nonce_field('auxtap_ai_save_settings', 'auxtap_ai_nonce'); ?>
        <h2>Local analysis</h2>
        <p><label><input type="checkbox" name="local_enabled" value="Y" <?php checked($settings['local_enabled'], 'Y'); ?>> Enable local analysis (no image is sent to a third party).</label></p>
        <p class="description">The local engine calculates dimensions, luminance, saturation, an estimated B&amp;W/colour classification and a colour palette. GD is required. It does not recognize people or objects.</p>
        <hr>
        <h2>Automatic use of AI suggestions</h2>
        <p><label><input type="checkbox" name="auto_apply_title" value="Y" <?php checked($settings['auto_apply_title'], 'Y'); ?>> Automatically replace the generated post title with an AI suggestion.</label></p>
        <p><label for="auxtap_ai_title_strategy">Automatic title style</label> <select id="auxtap_ai_title_strategy" name="title_strategy">
          <option value="mixed" <?php selected($settings['title_strategy'], 'mixed'); ?>>Mixed: recommended title from both styles</option>
          <option value="descriptive" <?php selected($settings['title_strategy'], 'descriptive'); ?>>Descriptive</option>
          <option value="artistic" <?php selected($settings['title_strategy'], 'artistic'); ?>>Artistic</option>
          <option value="fictional_name" <?php selected($settings['title_strategy'], 'fictional_name'); ?>>Fictional first and last name (editorial creation)</option>
        </select></p>
        <p><label for="auxtap_ai_fictional_fallback">Fallback title style when no main-subject people are detected</label> <select id="auxtap_ai_fictional_fallback" name="fictional_name_fallback">
          <option value="mixed" <?php selected($settings['fictional_name_fallback'], 'mixed'); ?>>Mixed</option>
          <option value="descriptive" <?php selected($settings['fictional_name_fallback'], 'descriptive'); ?>>Descriptive</option>
          <option value="artistic" <?php selected($settings['fictional_name_fallback'], 'artistic'); ?>>Artistic</option>
        </select></p>
        <p class="description">The fictional-name style is used only when at least one person is detected as part of the main photographic subject and a fictional name is available. Otherwise, this fallback style is used. People in the background do not count.</p>
        <p><label for="auxtap_ai_editorial_style">Editorial writing style</label> <select id="auxtap_ai_editorial_style" name="editorial_style">
          <option value="documentary" <?php selected($settings['editorial_style'], 'documentary'); ?>>Documentary – factual and neutral</option>
          <option value="narrative" <?php selected($settings['editorial_style'], 'narrative'); ?>>Narrative – human and contextual</option>
          <option value="poetic" <?php selected($settings['editorial_style'], 'poetic'); ?>>Poetic – evocative but restrained</option>
          <option value="concise" <?php selected($settings['editorial_style'], 'concise'); ?>>Concise – short and direct</option>
        </select></p>
        <p class="description">This setting guides generated descriptions, observations and title wording. It does not change what the image analysis can reliably establish.</p>
        <p><label for="auxtap_ai_language">Language for AI-generated content</label> <select id="auxtap_ai_language" name="ai_language">
          <?php foreach ($languages as $code => $label) : ?><option value="<?php echo esc_attr($code); ?>" <?php selected($settings['ai_language'], $code); ?>><?php echo esc_html($label); ?></option><?php endforeach; ?>
        </select></p>
        <p class="description">This language is used for generated titles, scene descriptions, tags, categories and other textual suggestions. Technical values used by the plugin remain language-independent.</p>
        <p><label><input type="checkbox" name="title_focus_main_subject" value="Y" <?php checked($settings['title_focus_main_subject'], 'Y'); ?>> Focus AI titles on the main subject (ignore secondary people in the background).</label></p>
        <p class="description">When enabled, titles prioritize the main photographic subject rather than the entire scene. The analysis also distinguishes secondary subjects and background elements, and reports a confidence level. When disabled, title generation considers the overall scene.</p>
        <p><label><input type="checkbox" name="auto_add_object_tags" value="Y" <?php checked($settings['auto_add_object_tags'], 'Y'); ?>> Automatically add AI-suggested visual tags to the post.</label></p>
        <p class="description">The number and selection strategy for automatic tags are configured in the General tab. The selected AI language is used for all generated tag labels. Technical photographic tags can be retained according to the selected strategy.</p>
        <p><label><input type="checkbox" name="auto_add_description" value="Y" <?php checked($settings['auto_add_description'], 'Y'); ?>> Automatically add the AI scene description to the post content.</label></p>
        <p><label><input type="checkbox" name="auto_add_categories" value="Y" <?php checked($settings['auto_add_categories'], 'Y'); ?>> Automatically assign one or more of the eight AUPTAP editorial categories.</label></p>
        <p class="description">When this option is saved, AUPTAP creates any missing categories from the approved editorial set: Street Photography, Architecture, Landscapes &amp; Nature, Portraits, Events &amp; Crowds, Urban Details &amp; Objects, Night Photography, and Fine Art &amp; Abstract. AI can assign multiple relevant categories. New AI-suggested tags are created when needed; existing tags and manually assigned categories are preserved. “Uncategorized” is removed when at least one editorial category is assigned. These options apply after a successful remote analysis.</p>
        <hr>
        <h2>Remote analysis – OpenAI</h2>
        <p><strong>Privacy:</strong> when enabled, a copy of the image is sent to the OpenAI API for analysis. Remote analysis is disabled by default.</p>
        <p><label><input type="checkbox" name="remote_enabled" value="Y" <?php checked($settings['remote_enabled'], 'Y'); ?>> Enable remote analysis for new uploads.</label></p>
        <p><label><input type="checkbox" name="remote_consent" value="Y" <?php checked($settings['remote_consent'], 'Y'); ?>> I confirm that I authorize sending images to the OpenAI API when remote analysis is enabled.</label></p>
        <table class="form-table" role="presentation">
          <tr><th scope="row"><label for="auxtap_ai_api_key">API key</label></th><td><input type="password" autocomplete="new-password" class="regular-text" id="auxtap_ai_api_key" name="api_key" value="" placeholder="<?php echo $settings['api_key'] ? esc_attr('Key already stored – leave blank to keep it') : esc_attr('sk-…'); ?>"><p class="description">The key is stored separately and is not included in AUPTAP settings exports. Leave blank to keep the current key.</p><label><input type="checkbox" name="clear_api_key" value="1"> Delete the stored key</label></td></tr>
          <tr><th scope="row"><label for="auxtap_ai_model">Vision model</label></th><td><input type="text" class="regular-text" id="auxtap_ai_model" name="model" value="<?php echo esc_attr($settings['model']); ?>"><p class="description">A model compatible with the Responses API, for example gpt-4.1-mini. Availability and pricing depend on your API account.</p></td></tr>
          <tr><th scope="row">Maximum upload size</th><td>8 MB (fixed limit in this alpha)</td></tr>
        </table>
        <?php submit_button(); ?>
      </form>
      <hr>
      <h2>API usage and estimated costs</h2>
      <?php AUPTAP_ai_render_usage_dashboard($settings); ?>
      <hr>
      <h2>Technical status</h2>
      <ul>
        <li>GD: <strong><?php echo extension_loaded('gd') ? 'available' : 'not available'; ?></strong></li>
        <li>Local analysis: <strong><?php echo $settings['local_enabled'] === 'Y' ? 'enabled' : 'disabled'; ?></strong></li>
        <li>Remote analysis: <strong><?php echo ($settings['remote_enabled'] === 'Y' && $settings['remote_consent'] === 'Y' && !empty($settings['api_key'])) ? 'ready (key configured)' : 'disabled or incomplete'; ?></strong></li>
      </ul>
    <?php if (!$embedded) : ?></div><?php endif; ?>
    <?php
}

function AUPTAP_ai_save_settings() {
    if (!current_user_can('manage_options')) { wp_die(esc_html__('Permission denied.', 'pixtoarticle'), 403); }
    check_admin_referer('auxtap_ai_save_settings', 'auxtap_ai_nonce');
    // The request is unslashed only after capability and nonce verification.
    $AUPTAP_ai_post_data = ( isset( $_POST ) && is_array( $_POST ) ) ? wp_unslash( $_POST ) : array();
    $old = AUPTAP_ai_get_settings();
    $new = $old;
    if (isset($AUPTAP_ai_post_data['usage_only'])) {
        foreach (array('usage_input_rate','usage_cached_rate','usage_output_rate','usage_monthly_budget') as $rate_key) {
            $raw = isset($AUPTAP_ai_post_data[$rate_key]) ? str_replace(',', '.', sanitize_text_field((string) $AUPTAP_ai_post_data[$rate_key])) : (string) ($old[$rate_key] ?? '0');
            $old[$rate_key] = is_numeric($raw) ? (string) max(0, min(100000, (float) $raw)) : (string) ($old[$rate_key] ?? '0');
        }
        unset($old['api_key']); update_option('auxtap_ai_settings', $old, false);
        wp_safe_redirect(add_query_arg(array('page' => 'pixtoarticle', 'tab' => 'ai_analysis', 'updated' => '1'), admin_url('options-general.php')));
        exit;
    }
    $new['local_enabled'] = isset($AUPTAP_ai_post_data['local_enabled']) ? 'Y' : 'N';
    $new['remote_enabled'] = isset($AUPTAP_ai_post_data['remote_enabled']) ? 'Y' : 'N';
    $new['remote_consent'] = isset($AUPTAP_ai_post_data['remote_consent']) ? 'Y' : 'N';
    $new['auto_apply_title'] = isset($AUPTAP_ai_post_data['auto_apply_title']) ? 'Y' : 'N';
    $new['auto_add_object_tags'] = isset($AUPTAP_ai_post_data['auto_add_object_tags']) ? 'Y' : 'N';
    // Tag limit and strategy are intentionally managed in the General tab. Preserve their values here.
    $new['max_ai_tags'] = isset($old['max_ai_tags']) ? (int) $old['max_ai_tags'] : 12;
    $new['auto_add_description'] = isset($AUPTAP_ai_post_data['auto_add_description']) ? 'Y' : 'N';
    $new['auto_add_categories'] = isset($AUPTAP_ai_post_data['auto_add_categories']) ? 'Y' : 'N';
    $new['title_focus_main_subject'] = isset($AUPTAP_ai_post_data['title_focus_main_subject']) ? 'Y' : 'N';
    $strategy = isset($AUPTAP_ai_post_data['title_strategy']) ? sanitize_key((string) $AUPTAP_ai_post_data['title_strategy']) : 'mixed';
    $new['title_strategy'] = in_array($strategy, array('mixed','descriptive','artistic','fictional_name'), true) ? $strategy : 'mixed';
    $editorial_style = isset($AUPTAP_ai_post_data['editorial_style']) ? sanitize_key((string) $AUPTAP_ai_post_data['editorial_style']) : 'documentary';
    $new['editorial_style'] = in_array($editorial_style, array('documentary','narrative','poetic','concise'), true) ? $editorial_style : 'documentary';
    $fallback = isset($AUPTAP_ai_post_data['fictional_name_fallback']) ? sanitize_key((string) $AUPTAP_ai_post_data['fictional_name_fallback']) : 'mixed';
    $new['fictional_name_fallback'] = in_array($fallback, array('mixed','descriptive','artistic'), true) ? $fallback : 'mixed';
    $language = isset($AUPTAP_ai_post_data['ai_language']) ? sanitize_key((string) $AUPTAP_ai_post_data['ai_language']) : 'en';
    $new['ai_language'] = in_array($language, array('fr','en','es','de','it','pt','nl','ja','zh'), true) ? $language : 'en';
    $new['model'] = isset($AUPTAP_ai_post_data['model']) ? sanitize_text_field((string) $AUPTAP_ai_post_data['model']) : $old['model'];
    if (strlen($new['model']) > 100 || !preg_match('/^[A-Za-z0-9._-]+$/', $new['model'])) { $new['model'] = 'gpt-4.1-mini'; }
    foreach (array('usage_input_rate','usage_cached_rate','usage_output_rate','usage_monthly_budget') as $rate_key) {
        $raw = isset($AUPTAP_ai_post_data[$rate_key]) ? str_replace(',', '.', sanitize_text_field((string) $AUPTAP_ai_post_data[$rate_key])) : (string) ($old[$rate_key] ?? '0');
        $new[$rate_key] = is_numeric($raw) ? (string) max(0, min(100000, (float) $raw)) : (string) ($old[$rate_key] ?? '0');
    }
    $api_key = (string) get_option('auxtap_ai_api_key', '');
    if (isset($AUPTAP_ai_post_data['clear_api_key'])) { $api_key = ''; }
    elseif (isset($AUPTAP_ai_post_data['api_key']) && trim((string) $AUPTAP_ai_post_data['api_key']) !== '') {
        $candidate = trim((string) $AUPTAP_ai_post_data['api_key']);
        if (strlen($candidate) <= 300 && preg_match('/^[A-Za-z0-9_\-\.]+$/', $candidate)) { $api_key = $candidate; }
    }
    update_option('auxtap_ai_api_key', $api_key, false);
    unset($new['api_key']);
    if ($new['remote_enabled'] !== 'Y' || $new['remote_consent'] !== 'Y' || $api_key === '') { $new['remote_enabled'] = 'N'; }
    update_option('auxtap_ai_settings', $new, false);
    if ($new['auto_add_categories'] === 'Y') { AUPTAP_ai_ensure_editorial_categories(); }
    wp_safe_redirect(add_query_arg(array('page' => 'pixtoarticle', 'tab' => 'ai_analysis', 'updated' => '1'), admin_url('options-general.php')));
    exit;
}
add_action('admin_post_auxtap_ai_save_settings', 'AUPTAP_ai_save_settings');

/** Run the lightweight local analysis synchronously; it must not depend on WP-Cron. */
function AUPTAP_ai_run_local_now($attachment_id) {
    $attachment_id = absint($attachment_id);
    $path = get_attached_file($attachment_id);
    if (!$attachment_id || !$path || !is_file($path) || !wp_attachment_is_image($attachment_id)) {
        return new WP_Error('auxtap_invalid_attachment', 'The attachment could not be found or does not contain a valid image.');
    }
    $settings = AUPTAP_ai_get_settings();
    if ($settings['local_enabled'] !== 'Y') {
        return new WP_Error('auxtap_local_disabled', 'Local analysis is disabled.');
    }
    $result = get_post_meta($attachment_id, '_auxtap_ai_analysis', true);
    if (!is_array($result)) { $result = array('schema_version' => 1, 'local' => null, 'remote' => null); }
    $result['schema_version'] = 1;
    $result['analyzed_at'] = gmdate('c');
    $result['local'] = AUPTAP_ai_analyze_local($path);
    update_post_meta($attachment_id, '_auxtap_ai_analysis', $result);
    return $result['local'];
}


/**
 * Acquire an atomic per-attachment lock shared by upload, cron and manual runs.
 *
 * add_option() relies on the unique option_name index in wp_options, so only
 * one concurrent request can acquire a given lock. Expired locks are removed
 * with a compare-and-delete query to avoid deleting a newer owner's lock.
 */
function AUPTAP_ai_acquire_lock($attachment_id, $ttl = 300) {
    global $wpdb;
    $attachment_id = absint($attachment_id);
    if (!$attachment_id) { return false; }

    $option_name = 'auxtap_ai_lock_' . $attachment_id;
    $token = wp_generate_password(32, false, false);
    $expires = time() + max(30, (int) $ttl);
    $value = $token . '|' . $expires;

    if (add_option($option_name, $value, '', false)) {
        return $token;
    }

    $existing = get_option($option_name, '');
    if (is_string($existing) && strpos($existing, '|') !== false) {
        $parts = explode('|', $existing, 2);
        $old_expiry = isset($parts[1]) ? (int) $parts[1] : 0;
        if ($old_expiry > 0 && $old_expiry <= time()) {
            // Delete only the exact stale value we observed; never remove a
            // replacement lock acquired by another request in the meantime.
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- The statement is intentionally issued through wpdb after preparation; direct SQL is required for this schema, bulk-seed, or atomic-lock operation.
            $wpdb->query($wpdb->prepare(
                "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
                $option_name,
                $existing
            ));
            wp_cache_delete($option_name, 'options');
            if (add_option($option_name, $value, '', false)) {
                return $token;
            }
        }
    }
    return false;
}

/** Release a lock only when the caller still owns its token. */
function AUPTAP_ai_release_lock($attachment_id, $token) {
    global $wpdb;
    $attachment_id = absint($attachment_id);
    if (!$attachment_id || !is_string($token) || $token === '') { return false; }
    $option_name = 'auxtap_ai_lock_' . $attachment_id;
    $current = get_option($option_name, '');
    if (!is_string($current) || strpos($current, $token . '|') !== 0) { return false; }
    // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.NotPrepared -- The statement is intentionally issued through wpdb after preparation; direct SQL is required for this schema, bulk-seed, or atomic-lock operation.
    $deleted = $wpdb->query($wpdb->prepare(
        "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value = %s",
        $option_name,
        $current
    ));
    wp_cache_delete($option_name, 'options');
    return $deleted === 1;
}

/** Decide whether an AI failure is transient enough to retry automatically. */
function AUPTAP_ai_is_retryable_error($remote_result) {
    if (!is_array($remote_result) || ($remote_result['status'] ?? '') !== 'error') { return false; }
    $reason = isset($remote_result['reason']) ? sanitize_key($remote_result['reason']) : '';
    if (in_array($reason, array('api_transport_error', 'api_response_incomplete', 'invalid_model_json'), true)) { return true; }
    if ($reason === 'api_response_error') {
        $http_status = isset($remote_result['http_status']) ? (int) $remote_result['http_status'] : 0;
        return ($http_status === 408 || $http_status === 409 || $http_status === 425 || $http_status === 429 || $http_status >= 500);
    }
    return false;
}

/** Schedule at most three transient retries: 1, 5, then 15 minutes. */
function AUPTAP_ai_schedule_retry_if_needed($attachment_id, $remote_result) {
    $attachment_id = absint($attachment_id);
    if (!$attachment_id) { return false; }
    if (!AUPTAP_ai_is_retryable_error($remote_result)) {
        delete_post_meta($attachment_id, '_auxtap_ai_retry_count');
        if (is_array($remote_result) && ($remote_result['status'] ?? '') === 'ok') {
            delete_post_meta($attachment_id, '_auxtap_ai_last_error');
        } elseif (is_array($remote_result) && ($remote_result['status'] ?? '') === 'error') {
            update_post_meta($attachment_id, '_auxtap_ai_last_error', array(
                'reason' => sanitize_key($remote_result['reason'] ?? 'unknown'),
                'http_status' => isset($remote_result['http_status']) ? (int) $remote_result['http_status'] : 0,
                'recorded_at' => gmdate('c'),
            ));
        }
        return false;
    }

    $attempts = (int) get_post_meta($attachment_id, '_auxtap_ai_retry_count', true);
    if ($attempts >= 3 || wp_next_scheduled('AUPTAP_ai_retry_analysis', array($attachment_id))) {
        update_post_meta($attachment_id, '_auxtap_ai_last_error', array(
            'reason' => sanitize_key($remote_result['reason'] ?? 'unknown'),
            'http_status' => isset($remote_result['http_status']) ? (int) $remote_result['http_status'] : 0,
            'recorded_at' => gmdate('c'),
            'automatic_retries' => $attempts,
        ));
        return false;
    }

    $delays = array(60, 300, 900);
    $delay = $delays[$attempts];
    update_post_meta($attachment_id, '_auxtap_ai_retry_count', $attempts + 1);
    update_post_meta($attachment_id, '_auxtap_ai_last_error', array(
        'reason' => sanitize_key($remote_result['reason'] ?? 'unknown'),
        'http_status' => isset($remote_result['http_status']) ? (int) $remote_result['http_status'] : 0,
        'recorded_at' => gmdate('c'),
        'automatic_retries' => $attempts + 1,
        'next_retry_in' => $delay,
    ));
    $scheduled = wp_schedule_single_event(time() + $delay, 'AUPTAP_ai_retry_analysis', array($attachment_id));
    if (is_wp_error($scheduled) || !$scheduled) {
        update_post_meta($attachment_id, '_auxtap_ai_retry_count', $attempts);
        return false;
    }
    return true;
}

/**
 * Preserve a cron retry when another request temporarily owns the attachment lock.
 * Lock-contention retries do not consume the API retry budget because no API call
 * has been made. They are bounded separately to avoid an endless cron loop.
 */
function AUPTAP_ai_reschedule_lock_contention($attachment_id) {
    $attachment_id = absint($attachment_id);
    if (!$attachment_id || !wp_attachment_is_image($attachment_id)) { return false; }
    if (wp_next_scheduled('AUPTAP_ai_retry_analysis', array($attachment_id))) { return true; }

    $contention_attempts = (int) get_post_meta($attachment_id, '_auxtap_ai_lock_contention_count', true);
    if ($contention_attempts >= 5) {
        update_post_meta($attachment_id, '_auxtap_ai_last_error', array(
            'reason' => 'analysis_lock_busy',
            'http_status' => 0,
            'recorded_at' => gmdate('c'),
            'lock_contention_retries' => $contention_attempts,
        ));
        return false;
    }

    $scheduled = wp_schedule_single_event(time() + 60, 'AUPTAP_ai_retry_analysis', array($attachment_id));
    if (is_wp_error($scheduled) || !$scheduled) { return false; }
    update_post_meta($attachment_id, '_auxtap_ai_lock_contention_count', $contention_attempts + 1);
    return true;
}

/** Cron retry entry point: acquire the same lock before calling the worker. */
function AUPTAP_ai_retry_analysis($attachment_id) {
    $attachment_id = absint($attachment_id);
    if (!$attachment_id || !wp_attachment_is_image($attachment_id)) { return; }
    $token = AUPTAP_ai_acquire_lock($attachment_id);
    if ($token === false) {
        AUPTAP_ai_reschedule_lock_contention($attachment_id);
        return;
    }
    delete_post_meta($attachment_id, '_auxtap_ai_lock_contention_count');
    try {
        $result = AUPTAP_ai_run_analysis($attachment_id);
    } finally {
        AUPTAP_ai_release_lock($attachment_id, $token);
    }
    AUPTAP_ai_schedule_retry_if_needed($attachment_id, $result);
    return $result;
}

function AUPTAP_ai_schedule_analysis($attachment_id) {
    $attachment_id = absint($attachment_id);
    if (!$attachment_id || !wp_attachment_is_image($attachment_id)) { return; }
    $settings = AUPTAP_ai_get_settings();

    // Local analysis is fast, bounded, and runs immediately. This avoids silent
    // failures on hosts where WP-Cron/loopback requests are disabled or delayed.
    if ($settings['local_enabled'] === 'Y') {
        AUPTAP_ai_run_local_now($attachment_id);
    }

    // Start remote analysis during the upload request: this avoids waiting for
    // the next five-minute cPanel cron. The HTTP timeout is bounded; failures
    // are persisted and retried by WP-Cron as a safety net.
    $existing_result = get_post_meta($attachment_id, '_auxtap_ai_analysis', true);
    $existing_remote = (is_array($existing_result) && isset($existing_result['remote']) && is_array($existing_result['remote']))
        ? $existing_result['remote'] : array();
    // add_attachment can be fired again by plugins, imports or administrative
    // retries. A completed result is immutable for this upload: do not spend
    // another API request or re-apply the same suggestions.
    if (!empty($existing_remote['status']) && $existing_remote['status'] === 'ok') {
        AUPTAP_ai_apply_to_generated_post($attachment_id, $existing_remote, $settings);
        return;
    }

    $remote_ready = ($settings['remote_enabled'] === 'Y' && $settings['remote_consent'] === 'Y' && !empty($settings['api_key']));
    if ($remote_ready) {
        $lock_token = AUPTAP_ai_acquire_lock($attachment_id);
        if ($lock_token !== false) {
            try {
                $remote_result = AUPTAP_ai_run_analysis($attachment_id);
            } finally {
                AUPTAP_ai_release_lock($attachment_id, $lock_token);
            }
            AUPTAP_ai_schedule_retry_if_needed($attachment_id, $remote_result);
        }
    }
}
add_action('AUPTAP_ai_retry_analysis', 'AUPTAP_ai_retry_analysis', 10, 1);
// Backward compatibility: drain retry events scheduled by earlier 2.4.0 dev builds.
add_action('AUPTAP_ai_run_analysis', 'AUPTAP_ai_retry_analysis', 10, 1);

function AUPTAP_ai_run_analysis($attachment_id, $force = false) {
    $attachment_id = absint($attachment_id);
    $path = get_attached_file($attachment_id);
    if (!$attachment_id || !$path || !is_file($path) || !wp_attachment_is_image($attachment_id)) { return; }
    $settings = AUPTAP_ai_get_settings();
    $result = get_post_meta($attachment_id, '_auxtap_ai_analysis', true);
    if (!is_array($result)) { $result = array('schema_version' => 1, 'local' => null, 'remote' => null); }
    // The single-event retry and any repeated hook invocation share this
    // idempotency guard. Successful remote analyses are never billed twice.
    if (!$force && !empty($result['remote']['status']) && $result['remote']['status'] === 'ok') {
        AUPTAP_ai_apply_to_generated_post($attachment_id, $result['remote'], $settings);
        return $result['remote'];
    }
    // A deliberate administrator-triggered rerun bypasses the successful-result
    // idempotency guard. The old remote result is cleared before the request so
    // a failed retry cannot be mistaken for a fresh successful analysis.
    if ($force) {
        $result['remote'] = null;
        // Persist invalidation before network I/O. If PHP is interrupted or the
        // request times out, the attachment must not keep displaying stale data
        // as though it were the result of the administrator's latest rerun.
        update_post_meta($attachment_id, '_auxtap_ai_analysis', $result);
    }
    $result['schema_version'] = 1;
    $result['analyzed_at'] = gmdate('c');
    if ($settings['local_enabled'] === 'Y' && empty($result['local']['status'])) {
        $result['local'] = AUPTAP_ai_analyze_local($path);
    }
    if ($settings['remote_enabled'] === 'Y' && $settings['remote_consent'] === 'Y' && !empty($settings['api_key'])) {
        $result['remote'] = AUPTAP_ai_analyze_remote($path, $settings, $attachment_id);
    }
    update_post_meta($attachment_id, '_auxtap_ai_analysis', $result);
    if (!empty($result['remote']) && is_array($result['remote'])) {
        AUPTAP_ai_apply_to_generated_post($attachment_id, $result['remote'], $settings);
        return $result['remote'];
    }
    return array('status' => 'not_configured');
}

/** Secure manual retry for attachments uploaded before local analysis was enabled. */
function AUPTAP_ai_manual_analysis() {
    $attachment_id = isset($_GET['attachment_id']) ? absint(wp_unslash($_GET['attachment_id'])) : 0;
    if (!$attachment_id || !current_user_can('edit_post', $attachment_id)) {
        wp_die(esc_html__('Permission denied.', 'pixtoarticle'), 403);
    }
    check_admin_referer('auxtap_ai_manual_analysis_' . $attachment_id);
    $analysis = AUPTAP_ai_run_local_now($attachment_id);
    $status = is_wp_error($analysis) ? 'error' : (isset($analysis['status']) ? sanitize_key($analysis['status']) : 'unknown');
    $url = add_query_arg(array('post' => $attachment_id, 'action' => 'edit', 'auxtap_ai_result' => $status), admin_url('post.php'));
    wp_safe_redirect($url . '#auxtap-ai-analysis');
    exit;
}
add_action('admin_post_auxtap_ai_manual_analysis', 'AUPTAP_ai_manual_analysis');

/** Explicitly rerun the remote AI analysis for an existing media item. */
function AUPTAP_ai_manual_rerun() {
    $attachment_id = isset($_GET['attachment_id']) ? absint(wp_unslash($_GET['attachment_id'])) : 0;
    if (!$attachment_id || !current_user_can('edit_post', $attachment_id)) {
        wp_die(esc_html__('Permission denied.', 'pixtoarticle'), 403);
    }
    check_admin_referer('auxtap_ai_manual_rerun_' . $attachment_id);

    $settings = AUPTAP_ai_get_settings();
    if (empty($settings['remote_enabled']) || $settings['remote_enabled'] !== 'Y'
        || empty($settings['remote_consent']) || $settings['remote_consent'] !== 'Y'
        || empty($settings['api_key'])) {
        $status = 'not_configured';
    } elseif (get_post_type($attachment_id) !== 'attachment' || !wp_attachment_is_image($attachment_id)) {
        $status = 'invalid_attachment';
    } else {
        // Share the same per-attachment lock used by the upload/cron path so a
        // double-click or overlapping scheduled run cannot trigger parallel API
        // requests for the same image.
        $lock_token = AUPTAP_ai_acquire_lock($attachment_id);
        if ($lock_token === false) {
            $status = 'already_running';
        } else {
            // An administrator-initiated rerun starts a fresh retry budget and
            // supersedes any pending automatic retry for this attachment.
            wp_clear_scheduled_hook('AUPTAP_ai_retry_analysis', array($attachment_id));
            wp_clear_scheduled_hook('AUPTAP_ai_run_analysis', array($attachment_id));
            delete_post_meta($attachment_id, '_auxtap_ai_retry_count');
            delete_post_meta($attachment_id, '_auxtap_ai_lock_contention_count');
            delete_post_meta($attachment_id, '_auxtap_ai_last_error');
            try {
                $analysis = AUPTAP_ai_run_analysis($attachment_id, true);
                AUPTAP_ai_schedule_retry_if_needed($attachment_id, $analysis);
                $status = is_array($analysis) && isset($analysis['status'])
                    ? sanitize_key($analysis['status'])
                    : (is_wp_error($analysis) ? 'error' : 'unknown');
            } finally {
                AUPTAP_ai_release_lock($attachment_id, $lock_token);
            }
        }
    }

    $url = add_query_arg(array(
        'post' => $attachment_id,
        'action' => 'edit',
        'auxtap_ai_result' => $status,
    ), admin_url('post.php'));
    wp_safe_redirect($url . '#auxtap-ai-analysis');
    exit;
}
add_action('admin_post_auxtap_ai_manual_rerun', 'AUPTAP_ai_manual_rerun');

/** Render a nonce-protected link outside the attachment editor form. */
function AUPTAP_ai_render_manual_rerun_button($attachment_id) {
    if (!current_user_can('edit_post', $attachment_id)) {
        return;
    }
    $settings = AUPTAP_ai_get_settings();
    if (empty($settings['remote_enabled']) || $settings['remote_enabled'] !== 'Y'
        || empty($settings['remote_consent']) || $settings['remote_consent'] !== 'Y'
        || empty($settings['api_key'])) {
        return;
    }
    $url = add_query_arg(array(
        'action' => 'auxtap_ai_manual_rerun',
        'attachment_id' => (int) $attachment_id,
    ), admin_url('admin-post.php'));
    $url = wp_nonce_url($url, 'auxtap_ai_manual_rerun_' . $attachment_id);
    echo '<p><a class="button button-secondary" href="' . esc_url($url) . '">'
        . esc_html(AUPTAP_admin_legacy_label('Re-run AI analysis (API)', 'Relancer l’analyse IA (API)'))
        . '</a></p>';
}

/** Decode a supported raster image directly from disk, avoiding a second full-file PHP string copy. */
function AUPTAP_ai_decode_image_file($path, $mime = '') {
    if (!is_string($path) || !is_file($path) || !is_readable($path) || !extension_loaded('gd')) { return false; }
    if ($mime === '') {
        $info = @getimagesize($path);
        $mime = is_array($info) && !empty($info['mime']) ? strtolower((string) $info['mime']) : '';
    }
    $decoder = array(
        'image/jpeg' => 'imagecreatefromjpeg',
        'image/png'  => 'imagecreatefrompng',
        'image/webp' => 'imagecreatefromwebp',
        'image/gif'  => 'imagecreatefromgif',
        'image/bmp'  => 'imagecreatefrombmp',
        'image/avif' => 'imagecreatefromavif',
    );
    if (isset($decoder[$mime]) && function_exists($decoder[$mime])) {
        return @$decoder[$mime]($path);
    }
    // Preserve local-analysis compatibility with other GD-supported formats.
    if (function_exists('imagecreatefromstring')) {
        $raw = @file_get_contents($path);
        if (!is_string($raw) || $raw === '') { return false; }
        $image = @imagecreatefromstring($raw);
        unset($raw);
        return $image ?: false;
    }
    return false;
}

/** Apply the JPEG EXIF orientation to a GD image. Other formats are already pixel-oriented. */
function AUPTAP_ai_apply_exif_orientation($image, $path) {
    if (!$image || !is_string($path) || !function_exists('exif_read_data')) { return $image; }
    $exif = @exif_read_data($path, 'IFD0', true, false);
    $orientation = 1;
    if (is_array($exif)) {
        $orientation = (int) ($exif['IFD0']['Orientation'] ?? $exif['Orientation'] ?? 1);
    }
    $rotate = function($source, $angle) {
        $rotated = @imagerotate($source, $angle, 0);
        if ($rotated) { imagedestroy($source); return $rotated; }
        return $source;
    };
    switch ($orientation) {
        case 2:
            if (function_exists('imageflip')) { @imageflip($image, IMG_FLIP_HORIZONTAL); }
            break;
        case 3:
            $image = $rotate($image, 180);
            break;
        case 4:
            if (function_exists('imageflip')) { @imageflip($image, IMG_FLIP_VERTICAL); }
            break;
        case 5:
            $image = $rotate($image, 90);
            if (function_exists('imageflip')) { @imageflip($image, IMG_FLIP_HORIZONTAL); }
            break;
        case 6:
            $image = $rotate($image, -90);
            break;
        case 7:
            $image = $rotate($image, -90);
            if (function_exists('imageflip')) { @imageflip($image, IMG_FLIP_HORIZONTAL); }
            break;
        case 8:
            $image = $rotate($image, 90);
            break;
    }
    return $image;
}

function AUPTAP_ai_analyze_local($path) {
    if (!extension_loaded('gd') || !function_exists('imagecreatefromstring')) {
        return array('status' => 'unavailable', 'reason' => 'gd_extension_missing');
    }
    $size = @filesize($path);
    if (!$size || $size > 25000000) { return array('status' => 'skipped', 'reason' => 'file_size_limit'); }
    $info = @getimagesize($path);
    if (!is_array($info) || empty($info[0]) || empty($info[1])) { return array('status' => 'unsupported', 'reason' => 'invalid_image_header'); }
    $width = (int) $info[0]; $height = (int) $info[1];
    if ($width < 1 || $height < 1 || ($width * $height) > 12000000) { return array('status' => 'skipped', 'reason' => 'pixel_count_limit', 'width' => $width, 'height' => $height); }
    $image = AUPTAP_ai_decode_image_file($path, strtolower((string) ($info['mime'] ?? '')));
    if (!$image) { return array('status' => 'unsupported', 'reason' => 'image_decode_failed'); }
    if (strtolower((string) ($info['mime'] ?? '')) === 'image/jpeg') {
        $image = AUPTAP_ai_apply_exif_orientation($image, $path);
    }
    $width = imagesx($image); $height = imagesy($image);
    if ($width < 1 || $height < 1) { imagedestroy($image); return array('status' => 'error', 'reason' => 'invalid_dimensions'); }
    $sample = imagecreatetruecolor(32, 32);
    if (!$sample) { imagedestroy($image); return array('status' => 'error', 'reason' => 'sample_allocation_failed'); }
    imagecopyresampled($sample, $image, 0, 0, 0, 0, 32, 32, $width, $height);
    imagedestroy($image);
    $sum_luma = 0.0; $sum_sat = 0.0; $pixels = 0; $achromatic = 0; $bins = array(); $min_luma = 1.0; $max_luma = 0.0;
    for ($y=0; $y<32; $y++) { for ($x=0; $x<32; $x++) {
        $rgb = imagecolorat($sample, $x, $y);
        $r = ($rgb >> 16) & 255; $g = ($rgb >> 8) & 255; $b = $rgb & 255;
        $max = max($r,$g,$b); $min = min($r,$g,$b);
        $luma = (0.2126*$r + 0.7152*$g + 0.0722*$b) / 255;
        $sum_luma += $luma; $min_luma = min($min_luma, $luma); $max_luma = max($max_luma, $luma);
        $sat = $max === 0 ? 0 : ($max-$min)/$max;
        $sum_sat += $sat;
        if ($sat < 0.08) { $achromatic++; }
        $key = 'c' . sprintf('%X%X%X', (int)round($r/17), (int)round($g/17), (int)round($b/17));
        $bins[$key] = ($bins[$key] ?? 0) + 1; $pixels++;
    }}
    imagedestroy($sample);
    arsort($bins); $palette = array();
    foreach (array_slice($bins, 0, 5, true) as $key => $count) {
        $rgb_key = substr((string) $key, 1);
        $hex = sprintf('#%02X%02X%02X', hexdec($rgb_key[0])*17, hexdec($rgb_key[1])*17, hexdec($rgb_key[2])*17);
        $palette[] = array('hex' => $hex, 'share' => round($count/$pixels, 4));
    }
    $avg_sat = $pixels ? $sum_sat/$pixels : 0;
    $achromatic_ratio = $pixels ? $achromatic/$pixels : 0;
    return array(
        'status' => 'ok', 'width' => $width, 'height' => $height,
        'orientation' => $width > $height ? 'landscape' : ($height > $width ? 'portrait' : 'square'),
        'mean_luminance' => round($pixels ? $sum_luma/$pixels : 0, 4),
        'sampled_luminance_range' => round($max_luma - $min_luma, 4),
        'mean_saturation' => round($avg_sat, 4),
        'achromatic_pixel_ratio' => round($achromatic_ratio, 4),
        'color_mode_estimate' => ($avg_sat < 0.075 || $achromatic_ratio >= 0.92) ? 'monochrome_or_nearly_monochrome' : 'color',
        'palette' => $palette,
    );
}

function AUPTAP_ai_clean_string_list($value, $limit) {
    if (!is_array($value)) { return array(); }
    $clean = array();
    foreach ($value as $item) {
        if (!is_scalar($item)) { continue; }
        $item = sanitize_text_field((string) $item);
        if ($item !== '') { $clean[] = $item; }
        if (count($clean) >= (int) $limit) { break; }
    }
    return $clean;
}

/** Keep editorial pseudonyms aligned with the estimated number of people in the main subject. */
function AUPTAP_ai_normalize_fictional_names($names, $subject_count, $subject_type) {
    if (!is_int($subject_count) || $subject_count < 1 || !in_array($subject_type, array('person', 'people', 'mixed'), true)) {
        return array();
    }
    return AUPTAP_ai_clean_string_list($names, min(3, $subject_count));
}

/** Re-encode with GD before remote transfer to remove EXIF/IPTC/XMP/GPS metadata. */
function AUPTAP_ai_prepare_private_image($path, $mime) {
    if (!extension_loaded('gd') || !function_exists('imagecreatetruecolor')) { return false; }
    $info = @getimagesize($path);
    if (!is_array($info) || empty($info[0]) || empty($info[1])) { return false; }
    $width = (int) $info[0]; $height = (int) $info[1];
    if ($width < 1 || $height < 1 || ($width * $height) > 24000000) { return false; }
    $image = AUPTAP_ai_decode_image_file($path, $mime);
    if (!$image) { return false; }
    if ($mime === 'image/jpeg') { $image = AUPTAP_ai_apply_exif_orientation($image, $path); }
    $source_width = imagesx($image); $source_height = imagesy($image);
    if ($source_width < 1 || $source_height < 1) { imagedestroy($image); return false; }

    // AI vision does not need the camera's full resolution. Bound the working
    // canvas to 2048 px on its longest edge to avoid a second full-size GD image.
    $max_edge = 2048;
    $scale = min(1, $max_edge / max($source_width, $source_height));
    $target_width = max(1, (int) round($source_width * $scale));
    $target_height = max(1, (int) round($source_height * $scale));
    $output = imagecreatetruecolor($target_width, $target_height);
    if (!$output) { imagedestroy($image); return false; }

    if ($mime === 'image/png' || $mime === 'image/webp') {
        imagealphablending($output, false);
        imagesavealpha($output, true);
        $transparent = imagecolorallocatealpha($output, 0, 0, 0, 127);
        imagefill($output, 0, 0, $transparent);
    } else {
        $white = imagecolorallocate($output, 255, 255, 255);
        imagefill($output, 0, 0, $white);
    }
    imagecopyresampled($output, $image, 0, 0, 0, 0, $target_width, $target_height, $source_width, $source_height);
    imagedestroy($image);

    $tmp = @tempnam(sys_get_temp_dir(), 'auxtap-private-');
    if (!$tmp) { imagedestroy($output); return false; }
    // Register a shutdown cleanup immediately after creating the private file.
    // The normal request path still deletes it explicitly; this is a safety net
    // for PHP fatal errors or unexpected early termination after creation.
    register_shutdown_function(static function () use ($tmp) {
        if (is_file($tmp)) { wp_delete_file($tmp); }
    });
    if ($mime === 'image/jpeg') {
        $ok = @imagejpeg($output, $tmp, 88);
    } elseif ($mime === 'image/png') {
        $ok = @imagepng($output, $tmp, 6);
    } elseif ($mime === 'image/webp' && function_exists('imagewebp')) {
        $ok = @imagewebp($output, $tmp, 86);
    } else {
        $ok = false;
    }
    imagedestroy($output);
    if (!$ok || !is_file($tmp) || filesize($tmp) <= 0) { wp_delete_file($tmp); return false; }
    return $tmp;
}

function AUPTAP_ai_analyze_remote($path, $settings, $attachment_id = 0) {
    if (!function_exists('wp_remote_post')) { return array('status'=>'unavailable','reason'=>'wordpress_http_unavailable'); }
    $size = @filesize($path);
    $max_bytes = isset($settings['max_remote_bytes']) ? (int) $settings['max_remote_bytes'] : 8388608;
    if (!$size || $size > $max_bytes) { return array('status'=>'skipped','reason'=>'remote_file_size_limit'); }
    $info = @getimagesize($path);
    if (!is_array($info) || empty($info['mime'])) { return array('status'=>'skipped','reason'=>'invalid_image_header'); }
    $mime = strtolower((string) $info['mime']);
    // GIF is intentionally excluded: animated files can contain multiple scenes/frames.
    $allowed = array('image/jpeg','image/png','image/webp');
    if (!in_array($mime, $allowed, true)) { return array('status'=>'skipped','reason'=>'unsupported_remote_mime'); }
    // Never transmit the original: GD re-encoding removes EXIF GPS and other metadata.
    $private_path = AUPTAP_ai_prepare_private_image($path, $mime);
    if (!$private_path) { return array('status'=>'skipped','reason'=>'safe_metadata_stripping_unavailable'); }
    $private_size = @filesize($private_path);
    if (!$private_size || $private_size > $max_bytes) { wp_delete_file($private_path); return array('status'=>'skipped','reason'=>'sanitized_file_size_limit'); }
    $bytes = @file_get_contents($private_path);
    wp_delete_file($private_path);
    if (!is_string($bytes) || $bytes === '') { return array('status'=>'error','reason'=>'file_read_failed'); }
    $data_url = 'data:' . $mime . ';base64,' . base64_encode($bytes);
    unset($bytes);
    $title_focus_instruction = ($settings['title_focus_main_subject'] === 'Y')
        ? 'For descriptive, artistic and recommended titles, focus exclusively on the main photographic subject: identify it through composition, sharpness, relative size, isolation, lighting and likely visual intent. Do not treat passers-by, customers, silhouettes or blurred background people as part of the main subject unless they are clearly co-subjects. If the main subject is a person, separately estimate how many people are part of it; do not count secondary people in the surroundings. '
        : 'For titles, consider the scene as a whole, including its environment and relevant secondary elements. ';
    $language_names = array('fr'=>'French','en'=>'English','es'=>'Spanish','de'=>'German','it'=>'Italian','pt'=>'Portuguese','nl'=>'Dutch','ja'=>'Japanese','zh'=>'Simplified Chinese');
    $response_language = isset($language_names[$settings['ai_language'] ?? 'en']) ? $language_names[$settings['ai_language']] : 'English';
    $editorial_style = $settings['editorial_style'] ?? 'documentary';
    $editorial_style_instruction = 'Use a documentary editorial voice: precise, neutral, concrete and free of invented narrative. Descriptions should explain the visible scene naturally without repeating the title or listing tags. ';
    if ($editorial_style === 'narrative') {
        $editorial_style_instruction = 'Use a restrained narrative editorial voice: make the visible action and relationships easy to understand, with a natural sense of context, but never invent a backstory, motive, event or emotion that cannot be seen. ';
    } elseif ($editorial_style === 'poetic') {
        $editorial_style_instruction = 'Use a poetic but restrained editorial voice: favor precise visual imagery, rhythm and atmosphere while staying anchored in visible details. Avoid clichés, melodrama and invented context. ';
    } elseif ($editorial_style === 'concise') {
        $editorial_style_instruction = 'Use a concise editorial voice: short, clear sentences, one idea per sentence, no redundant adjectives and no repeated information. ';
    }
    $tag_strategy = $settings['tag_strategy'] ?? 'balanced';
    $tag_strategy_instruction = 'Select a balanced mix of useful editorial keywords and relevant photographic technical tags. Technical tags may include camera/lens model, focal length, ISO, aperture, shutter speed, photographic process or format when clearly supported by image metadata.';
    if ($tag_strategy === 'editorial') { $tag_strategy_instruction = 'Prioritize editorial keywords (subjects, themes, actions, visual motifs, mood and photographic genres). Add only a small number of highly relevant technical photographic tags if useful.'; }
    elseif ($tag_strategy === 'technical') { $tag_strategy_instruction = 'Prioritize relevant photographic technical tags (camera/lens model, focal length, ISO, aperture, shutter speed, process and format) when available, then add editorial keywords.'; }
    elseif ($tag_strategy === 'no_technical') { $tag_strategy_instruction = 'Use editorial keywords only. Never include camera/lens brands or models, focal lengths, ISO, aperture, shutter speed, dimensions, ratios, dates/years, GPS or raw colour values.'; }
    elseif ($tag_strategy === 'random') { $tag_strategy_instruction = 'Choose a varied selection from both editorial and relevant technical photographic keywords; the plugin will randomize the final selection.'; }
    $prompt = 'You are analyzing a photograph for a photographic journal. Write ALL human-readable textual values in ' . $response_language . ' (scene descriptions, subject descriptions, tags, titles, fictional editorial names, composition and mood). ' . $editorial_style_instruction . 'Keep the JSON keys and technical enum values exactly as specified. Describe only what is visually supported. Estimate the total number of visible people (integer or null if uncertain) and the number of people who constitute the main subject (integer or null if uncertain). The main subject may be one person, several people, an animal, an object, architecture, a landscape or a combination: do not force a human count when it is not relevant. Strictly distinguish the main subject (what framing, sharpness, scale, light and likely visual intent emphasize), secondary subjects (distinct elements that genuinely contribute to the action or meaning without dominating), and background/atmosphere (incidental passers-by, scenery, buildings). For one isolated person in the foreground with passers-by behind, the main-subject person count should normally be 1. For an obvious interacting duo photographed as such, it may be 2. For a crowd or collective scene where no subject dominates, describe a collective subject and lower confidence rather than choosing arbitrarily. If the image shows an object or animal with no person as the main subject, subject_person_count must be 0. Set main_subject_type to one of person, people, animal, object, architecture, landscape, mixed or unclear. Set subject_confidence to high, medium, low or uncertain and briefly explain the visual clues or ambiguities. ' . 'Analyze photographic craft separately from scene recognition. Describe framing/crop, visual balance, leading or dominant lines, foreground-background depth and viewpoint. Assess light direction, light quality (hard/soft, natural/artificial only when visually evident), tonal contrast and apparent exposure without claiming exact camera settings. Explain what creates visual interest. Provide up to three optional, constructive improvement suggestions only when a plausible alternative is visible; never label the photograph good or bad, never imply the photographer made an error, and state uncertainty rather than guessing. Separate observations from subjective interpretation. ' . $title_focus_instruction . 'Do not infer sex, gender, identity, origin, age, health status or any other sensitive characteristic. Do not recognize or name real people. Do not invent a location, context or event. Tags must be short, concrete and useful keywords for classifying the photograph (maximum 30). ' . $tag_strategy_instruction . ' Do not include unsupported technical values or metadata that is not available from the image or its attached metadata. Avoid generic duplicates, near-synonyms and words already fully represented by the selected editorial categories. Choose up to three editorial categories ONLY by returning these stable machine IDs (never localized names): street_photography, architecture, landscapes_nature, portraits, events_crowds, urban_details_objects, night_photography, fine_art_abstract. Return IDs exactly as written; never invent other IDs. The website resolves these IDs to category names in its own site language. Provide three distinct descriptive titles and three distinct artistic titles. Titles must be genuinely different in wording and angle, not minor rewrites of one another; avoid generic formulas, repeated nouns and unnecessary punctuation. Keep titles natural in the selected language and suitable for a photographic journal. Suggest entirely fictional first and last names, usable only as editorial pseudonyms, solely for people who are part of the main subject: exactly one distinct name per person when subject_person_count is a positive integer (up to three), so the fictional_names array length must equal min(3, subject_person_count); never return only one name for a two-person main subject. Return no names if subject_person_count is 0 or null, and never a name for secondary passers-by. They must never be presented as the real identity of a photographed person. The recommended title must be selected verbatim from the six descriptive or artistic titles. The scene description should normally be one to three fluent sentences, should not repeat the title, and should not simply enumerate objects. Editorial observations should distinguish visible facts from interpretation. Do not add hashtags, markdown, quotation marks around titles or promotional language.';
    $schema = array(
        'type' => 'object', 'additionalProperties' => false,
        'properties' => array(
            'scene_description' => array('type'=>'string'),
            'objects' => array('type'=>'array','items'=>array('type'=>'string')),
            'suggested_tags' => array('type'=>'array','items'=>array('type'=>'string')),
            'suggested_categories' => array('type'=>'array','items'=>array('type'=>'string','enum'=>array('street_photography','architecture','landscapes_nature','portraits','events_crowds','urban_details_objects','night_photography','fine_art_abstract'))),
            'person_count' => array('type'=>array('integer','null')),
            'subject_person_count' => array('type'=>array('integer','null')),
            'main_subject_description' => array('type'=>'string'),
            'main_subject_type' => array('type'=>'string','enum'=>array('person','people','animal','object','architecture','landscape','mixed','unclear')),
            'secondary_subjects_description' => array('type'=>'string'),
            'background_description' => array('type'=>'string'),
            'subject_confidence' => array('type'=>'string','enum'=>array('high','medium','low','uncertain')),
            'subject_confidence_reason' => array('type'=>'string'),
            'composition' => array('type'=>'array','items'=>array('type'=>'string')),
            'composition_framing' => array('type'=>'string'),
            'composition_balance' => array('type'=>'string'),
            'composition_lines' => array('type'=>'string'),
            'composition_depth' => array('type'=>'string'),
            'viewpoint' => array('type'=>'string'),
            'light_direction' => array('type'=>'string'),
            'light_quality' => array('type'=>'string'),
            'light_contrast' => array('type'=>'string'),
            'exposure_assessment' => array('type'=>'string'),
            'visual_interest' => array('type'=>'string'),
            'editorial_observations' => array('type'=>'array','items'=>array('type'=>'string')),
            'improvement_suggestions' => array('type'=>'array','items'=>array('type'=>'string')),
            'mood' => array('type'=>'string'),
            'descriptive_titles' => array('type'=>'array','items'=>array('type'=>'string')),
            'artistic_titles' => array('type'=>'array','items'=>array('type'=>'string')),
            'recommended_title' => array('type'=>'string'),
            'fictional_names' => array('type'=>'array','items'=>array('type'=>'string'))
        ),
        'required' => array('scene_description','main_subject_description','main_subject_type','secondary_subjects_description','background_description','subject_confidence','subject_confidence_reason','objects','suggested_tags','suggested_categories','person_count','subject_person_count','composition','composition_framing','composition_balance','composition_lines','composition_depth','viewpoint','light_direction','light_quality','light_contrast','exposure_assessment','visual_interest','editorial_observations','improvement_suggestions','mood','descriptive_titles','artistic_titles','recommended_title','fictional_names')
    );
    $body = array(
        'model' => $settings['model'],
        'store' => false,
        'max_output_tokens' => 1200,
        'text' => array('format'=>array('type'=>'json_schema','name'=>'auxtap_photo_analysis','strict'=>true,'schema'=>$schema)),
        'input' => array(array('role'=>'user','content'=>array(
            array('type'=>'input_text','text'=>$prompt),
            array('type'=>'input_image','image_url'=>$data_url,'detail'=>isset($settings['detail']) ? $settings['detail'] : 'high')
        )))
    );
    $response = wp_remote_post('https://api.openai.com/v1/responses', array(
        'timeout'=>30, 'redirection'=>0, 'sslverify'=>true,
        'headers'=>array('Authorization'=>'Bearer '.$settings['api_key'],'Content-Type'=>'application/json'),
        'body'=>wp_json_encode($body), 'data_format'=>'body'
    ));
    if (is_wp_error($response)) { AUPTAP_ai_record_usage(array(), $settings['model'], 'transport_error'); return array('status'=>'error','reason'=>'api_transport_error'); }
    $code = (int) wp_remote_retrieve_response_code($response);
    $payload = json_decode(wp_remote_retrieve_body($response), true);
    if ($code < 200 || $code >= 300 || !is_array($payload)) { AUPTAP_ai_record_usage(array(), $settings['model'], 'http_error'); return array('status'=>'error','reason'=>'api_response_error','http_status'=>$code); }
    if (isset($payload['status']) && $payload['status'] !== 'completed') { AUPTAP_ai_record_usage($payload['usage'] ?? array(), $settings['model'], 'incomplete'); return array('status'=>'error','reason'=>'api_response_incomplete'); }
    // Record usage metadata only: never store prompts, image bytes, API keys or model output.
    // The final status is recorded after parsing so refusals and malformed outputs
    // are not incorrectly counted as successful analyses.
    $usage = isset($payload['usage']) && is_array($payload['usage']) ? $payload['usage'] : array();
    $text = '';
    if (!empty($payload['output']) && is_array($payload['output'])) {
        foreach ($payload['output'] as $item) {
            if (!empty($item['content']) && is_array($item['content'])) {
                foreach ($item['content'] as $part) {
                    if (($part['type'] ?? '') === 'output_text') { $text .= (string) ($part['text'] ?? ''); }
                    if (($part['type'] ?? '') === 'refusal') {
                        AUPTAP_ai_record_usage($usage, $settings['model'], 'refused');
                        return array('status'=>'refused','reason'=>'model_refusal');
                    }
                }
            }
        }
    }
    $decoded = json_decode(trim($text), true);
    if (!is_array($decoded)) {
        AUPTAP_ai_record_usage($usage, $settings['model'], 'invalid_model_json');
        return array('status'=>'error','reason'=>'invalid_model_json');
    }
    AUPTAP_ai_record_usage($usage, $settings['model'], 'success');
    $clean_list = function($value, $limit, $max_length) {
        if (!is_array($value)) { return array(); }
        $out = array();
        foreach ($value as $item) {
            if (!is_string($item)) { continue; }
            $item = sanitize_text_field($item);
            if ($item === '' || strlen($item) > $max_length) { continue; }
            $out[] = $item;
            if (count($out) >= $limit) { break; }
        }
        return array_values(array_unique($out));
    };
    $descriptive = $clean_list($decoded['descriptive_titles'] ?? array(), 3, 120);
    $artistic = $clean_list($decoded['artistic_titles'] ?? array(), 3, 120);
    $recommended = isset($decoded['recommended_title']) && is_string($decoded['recommended_title']) ? sanitize_text_field($decoded['recommended_title']) : '';
    $fictional_names_raw = $clean_list($decoded['fictional_names'] ?? array(), 3, 80);
    $all_titles = array_merge($descriptive, $artistic);
    if ($recommended !== '' && !in_array($recommended, $all_titles, true)) { $recommended = ''; }
    $count = $decoded['person_count'] ?? null;
    if (!is_int($count) || $count < 0 || $count > 1000) { $count = null; }
    $subject_count = $decoded['subject_person_count'] ?? null;
    if (!is_int($subject_count) || $subject_count < 0 || $subject_count > 1000) { $subject_count = null; }
    $main_subject_type = isset($decoded['main_subject_type']) && is_string($decoded['main_subject_type']) ? $decoded['main_subject_type'] : 'unclear';
    if (!in_array($main_subject_type, array('person','people','animal','object','architecture','landscape','mixed','unclear'), true)) { $main_subject_type = 'unclear'; }
    $fictional_names = AUPTAP_ai_normalize_fictional_names($fictional_names_raw, $subject_count, $main_subject_type);
    // A generated pseudonym must not silently repeat the photographer's existing media title.
    $source_attachment_id = absint($attachment_id);
    if ($source_attachment_id && $fictional_names) {
        $media_title = trim((string)get_the_title($source_attachment_id));
        if ($media_title !== '') {
            $fictional_names = array_values(array_filter($fictional_names, function($name) use ($media_title) {
                return function_exists('mb_strtolower')
                    ? mb_strtolower(trim((string)$name), 'UTF-8') !== mb_strtolower($media_title, 'UTF-8')
                    : strtolower(trim((string)$name)) !== strtolower($media_title);
            }));
        }
    }
    $subject_confidence = isset($decoded['subject_confidence']) && is_string($decoded['subject_confidence']) ? $decoded['subject_confidence'] : 'uncertain';
    if (!in_array($subject_confidence, array('high','medium','low','uncertain'), true)) { $subject_confidence = 'uncertain'; }
    $clean = array(
        'scene_description'=>isset($decoded['scene_description']) ? sanitize_text_field($decoded['scene_description']) : '',
        'objects'=>$clean_list($decoded['objects'] ?? array(), 20, 60),
        'suggested_tags'=>$clean_list($decoded['suggested_tags'] ?? array(), 30, 40),
        'suggested_categories'=>$clean_list($decoded['suggested_categories'] ?? array(), 5, 60),
        'person_count'=>$count,
        'subject_person_count'=>$subject_count,
        'main_subject_description'=>isset($decoded['main_subject_description']) ? sanitize_text_field($decoded['main_subject_description']) : '',
        'main_subject_type'=>$main_subject_type,
        'secondary_subjects_description'=>isset($decoded['secondary_subjects_description']) ? sanitize_text_field($decoded['secondary_subjects_description']) : '',
        'background_description'=>isset($decoded['background_description']) ? sanitize_text_field($decoded['background_description']) : '',
        'subject_confidence'=>$subject_confidence,
        'subject_confidence_reason'=>isset($decoded['subject_confidence_reason']) ? sanitize_text_field($decoded['subject_confidence_reason']) : '',
        'composition'=>$clean_list($decoded['composition'] ?? array(), 12, 60),
        'composition_framing'=>isset($decoded['composition_framing']) ? sanitize_text_field($decoded['composition_framing']) : '',
        'composition_balance'=>isset($decoded['composition_balance']) ? sanitize_text_field($decoded['composition_balance']) : '',
        'composition_lines'=>isset($decoded['composition_lines']) ? sanitize_text_field($decoded['composition_lines']) : '',
        'composition_depth'=>isset($decoded['composition_depth']) ? sanitize_text_field($decoded['composition_depth']) : '',
        'viewpoint'=>isset($decoded['viewpoint']) ? sanitize_text_field($decoded['viewpoint']) : '',
        'light_direction'=>isset($decoded['light_direction']) ? sanitize_text_field($decoded['light_direction']) : '',
        'light_quality'=>isset($decoded['light_quality']) ? sanitize_text_field($decoded['light_quality']) : '',
        'light_contrast'=>isset($decoded['light_contrast']) ? sanitize_text_field($decoded['light_contrast']) : '',
        'exposure_assessment'=>isset($decoded['exposure_assessment']) ? sanitize_text_field($decoded['exposure_assessment']) : '',
        'visual_interest'=>isset($decoded['visual_interest']) ? sanitize_text_field($decoded['visual_interest']) : '',
        'editorial_observations'=>$clean_list($decoded['editorial_observations'] ?? array(), 5, 240),
        'improvement_suggestions'=>$clean_list($decoded['improvement_suggestions'] ?? array(), 3, 240),
        'mood'=>isset($decoded['mood']) ? sanitize_text_field($decoded['mood']) : '',
        'descriptive_titles'=>$descriptive,
        'artistic_titles'=>$artistic,
        'recommended_title'=>$recommended,
        'fictional_names'=>$fictional_names
    );
    return array('status'=>'ok','data'=>$clean,'model'=>sanitize_text_field($settings['model']));
}

/** Select a title while safely falling back when no main-subject person is detected. */
function AUPTAP_ai_join_fictional_names($names, $language = 'fr') {
    $names = AUPTAP_ai_clean_string_list($names, 3);
    $names = array_values(array_unique($names));
    $count = count($names);
    if ($count === 0) { return ''; }
    if ($count === 1) { return $names[0]; }
    // Japanese and Chinese do not use the French fallback conjunction or
    // Western spacing when combining fictional editorial names.
    if ((string) $language === 'ja') {
        if ($count === 2) { return $names[0] . 'と' . $names[1]; }
        $last = array_pop($names);
        return implode('、', $names) . '、' . $last;
    }
    if ((string) $language === 'zh') {
        if ($count === 2) { return $names[0] . '和' . $names[1]; }
        $last = array_pop($names);
        return implode('、', $names) . '和' . $last;
    }
    $conjunction = (string) $language === 'en' ? 'and' : ((string) $language === 'es' ? 'y' : ((string) $language === 'de' ? 'und' : ((string) $language === 'it' ? 'e' : ((string) $language === 'pt' ? 'e' : ((string) $language === 'nl' ? 'en' : 'et')))));
    if ($count === 2) { return $names[0] . ' ' . $conjunction . ' ' . $names[1]; }
    $last = array_pop($names);
    return implode(', ', $names) . ' ' . $conjunction . ' ' . $last;
}

/** Select a title and use every available pseudonym for the main-subject people. */
function AUPTAP_ai_choose_title($data, $settings) {
    $strategy = isset($settings['title_strategy']) ? $settings['title_strategy'] : 'mixed';
    if ($strategy === 'fictional_name') {
        $subject_count = isset($data['subject_person_count']) && is_int($data['subject_person_count']) ? $data['subject_person_count'] : null;
        $names = isset($data['fictional_names']) && is_array($data['fictional_names']) ? array_values(array_unique(AUPTAP_ai_clean_string_list($data['fictional_names'], 3))) : array();
        // Use fictional names only when the model supplied one distinct pseudonym per main-subject person.
        $has_complete_names = ($subject_count !== null && $subject_count > 0 && count($names) === min(3, $subject_count));
        if ($has_complete_names) {
            $language = isset($settings['ai_language']) ? $settings['ai_language'] : 'fr';
            return AUPTAP_ai_join_fictional_names($names, $language);
        }
        $strategy = isset($settings['fictional_name_fallback']) ? $settings['fictional_name_fallback'] : 'mixed';
    }
    if ($strategy === 'descriptive') { return !empty($data['descriptive_titles'][0]) ? $data['descriptive_titles'][0] : ''; }
    if ($strategy === 'artistic') { return !empty($data['artistic_titles'][0]) ? $data['artistic_titles'][0] : ''; }
    return !empty($data['recommended_title']) ? $data['recommended_title'] : (!empty($data['descriptive_titles'][0]) ? $data['descriptive_titles'][0] : '');
}

/** Avoid identical automatically generated post titles for different photographs. */
function AUPTAP_ai_make_title_unique($title, $data, $post_id) {
    $title = sanitize_text_field((string) $title);
    if ($title === '') { return ''; }

    // Fetch a small set of exact-title matches, then exclude the current post
    // in PHP. This avoids post__not_in while still detecting another collision
    // when the current post itself is among the returned IDs.
    $find_existing_title = static function ($candidate_title) use ($post_id) {
        $matches = get_posts(array(
            'post_type' => 'post',
            'post_status' => array('publish', 'draft', 'pending', 'future', 'private'),
            'posts_per_page' => 2,
            'fields' => 'ids',
            'title' => $candidate_title,
        ));
        return array_values(array_filter(array_map('intval', (array) $matches), static function ($matched_id) use ($post_id) {
            return $matched_id !== (int) $post_id;
        }));
    };

    if (!$find_existing_title($title)) { return $title; }
    // Preserve the requested name-based title and add a distinct AI scene title only on collision.
    foreach (array_merge((array) ($data['descriptive_titles'] ?? array()), (array) ($data['artistic_titles'] ?? array())) as $candidate) {
        $candidate = sanitize_text_field((string) $candidate);
        if ($candidate === '') { continue; }
        $combined = $title . ' — ' . $candidate;
        if (!$find_existing_title($combined)) { return $combined; }
    }
    // Last-resort deterministic suffix if all AI alternatives are already in use.
    $base = $title;
    for ($i = 2; $i < 100; $i++) {
        $candidate = $base . ' (' . $i . ')';
        if (!$find_existing_title($candidate)) { return $candidate; }
    }
    return $base . ' — ' . wp_generate_password(6, false, false);
}

/** Keep only concise editorial tags; EXIF and technical metadata belong in photo details, not WordPress tags. */
function AUPTAP_ai_clean_editorial_tags($values, $limit = 12, $strategy = 'balanced', $limit_enabled = true, $forced_technical_values = array()) {
    $limit = max(1, min(30, absint($limit)));
    if (!is_array($values)) { return array(); }
    $strategy = in_array($strategy, array('balanced','editorial','technical','no_technical','random'), true) ? $strategy : 'balanced';
    $out = array(); $seen = array(); $technical_items = array(); $editorial_items = array();
    $forced_technical = array();
    foreach ((array) $forced_technical_values as $forced_value) {
        if (is_string($forced_value)) { $forced_key = function_exists('mb_strtolower') ? mb_strtolower(trim($forced_value), 'UTF-8') : strtolower(trim($forced_value)); if ($forced_key !== '') { $forced_technical[$forced_key] = true; } }
    }
    $technical_patterns = array(
        '/\b(?:iso|asa)\s*[-:]?\s*\d+\b/i', '/\b\d+(?:\.\d+)?\s*mm\b/i',
        '/\bf\s*\/\s*\d+(?:\.\d+)?\b/i', '/\b(?:1\/)?\d+(?:\.\d+)?\s*s(?:ec)?\b/i',
        '/\b\d{3,5}\s*[x×]\s*\d{3,5}\b/u', '/\b(?:19|20)\d{2}\b/',
        '/\b(?:canon|nikon|sony|fujifilm|fuji|panasonic|olympus|om system|leica|pentax|hasselblad|sigma|tamron|tokina|iphone|lumix|eos|alpha|argentique|analog(?:ue)?|digital(?:e)?|full.?frame|plein format|medium format|moyen format|aps.?c|micro four thirds|raw|jpeg|black and white|noir et blanc|red|green|blue|yellow|orange|purple|violet|pink|magenta|cyan|brown|black|white|grey|gray|rouge|vert|bleu|jaune|violet|rose|noir|blanc|gris|marron|orange)\b/i',
        '/\b(?:x-[a-z0-9]{2,}|[a-z]{1,3}[- ]?\d{1,4}[a-z]?)\b/i',
        '/^#[0-9a-f]{3,8}$/i', '/\b(?:rgb|rgba|hex)\s*[:(]/i', '/\b\d+\s*[:\/]\s*\d+\b/'
    );
    foreach ($values as $value) {
        if (!is_string($value)) { continue; }
        $tag = trim(sanitize_text_field($value));
        if ($tag === '' || strlen($tag) > 40) { continue; }
        $tag_key = function_exists('mb_strtolower') ? mb_strtolower($tag, 'UTF-8') : strtolower($tag);
        $is_technical = isset($forced_technical[$tag_key]);
        foreach ($technical_patterns as $pattern) { if (preg_match($pattern, $tag)) { $is_technical = true; break; } }
        if ($strategy === 'no_technical' && $is_technical) { continue; }
        if (preg_match('/^[\d\s.,:_\-\/×x]+$/u', $tag)) { continue; }
        $key = function_exists('mb_strtolower') ? mb_strtolower($tag, 'UTF-8') : strtolower($tag);
        if (isset($seen[$key])) { continue; }
        $seen[$key] = true;
        if ($is_technical) { $technical_items[] = $tag; } else { $editorial_items[] = $tag; }
    }
    if ($strategy === 'technical') { $out = array_merge($technical_items, $editorial_items); }
    elseif ($strategy === 'random') { $out = array_merge($technical_items, $editorial_items); if (count($out) > 1) { shuffle($out); } }
    elseif ($strategy === 'editorial') { $out = array_merge($editorial_items, $technical_items); }
    else { // Balanced: alternate editorial and technical terms where available.
        while ($editorial_items || $technical_items) {
            if ($editorial_items) { $out[] = array_shift($editorial_items); }
            if ($technical_items) { $out[] = array_shift($technical_items); }
        }
    }
    if ($limit_enabled) { $out = array_slice($out, 0, $limit); }
    return $out;
}

/** Apply optional AI output to the article generated for this attachment. */
/** Stable editorial taxonomy: machine IDs never depend on the display language. */
function AUPTAP_ai_editorial_category_catalog() {
    return array(
        'street_photography' => array('slug'=>'street-photography','description'=>'Street scenes, candid moments and everyday urban life.','names'=>array('en'=>'Street Photography','fr'=>'Photographie de rue','es'=>'Fotografía callejera','it'=>'Fotografia di strada','pt'=>'Fotografia de rua','nl'=>'Straatfotografie','de'=>'Straßenfotografie','ja'=>'ストリートフォトグラフィー','zh'=>'街头摄影')),
        'architecture' => array('slug'=>'architecture','description'=>'Buildings, monuments, architectural details and urban structures.','names'=>array('en'=>'Architecture','fr'=>'Architecture','es'=>'Arquitectura','it'=>'Architettura','pt'=>'Arquitetura','nl'=>'Architectuur','de'=>'Architektur','ja'=>'建築','zh'=>'建筑')),
        'landscapes_nature' => array('slug'=>'landscapes-nature','description'=>'Landscapes, plants, trees, water and natural environments.','names'=>array('en'=>'Landscapes & Nature','fr'=>'Paysages & Nature','es'=>'Paisajes y naturaleza','it'=>'Paesaggi e natura','pt'=>'Paisagens e natureza','nl'=>'Landschappen & natuur','de'=>'Landschaften & Natur','ja'=>'風景・自然','zh'=>'风景与自然')),
        'portraits' => array('slug'=>'portraits','description'=>'Individual portraits, groups and human expressions.','names'=>array('en'=>'Portraits','fr'=>'Portraits','es'=>'Retratos','it'=>'Ritratti','pt'=>'Retratos','nl'=>'Portretten','de'=>'Porträts','ja'=>'ポートレート','zh'=>'人像')),
        'events_crowds' => array('slug'=>'events-crowds','description'=>'Public events, gatherings, demonstrations and crowd scenes.','names'=>array('en'=>'Events & Crowds','fr'=>'Événements & Foule','es'=>'Eventos y multitudes','it'=>'Eventi e folle','pt'=>'Eventos e multidões','nl'=>'Evenementen & menigten','de'=>'Veranstaltungen & Menschenmengen','ja'=>'イベント・群衆','zh'=>'活动与人群')),
        'urban_details_objects' => array('slug'=>'urban-details-objects','description'=>'Urban objects, textures, industrial details and found compositions.','names'=>array('en'=>'Urban Details & Objects','fr'=>'Détails urbains & Objets','es'=>'Detalles urbanos y objetos','it'=>'Dettagli urbani e oggetti','pt'=>'Detalhes urbanos e objetos','nl'=>'Stedelijke details & objecten','de'=>'Urbane Details & Objekte','ja'=>'都市のディテール・オブジェクト','zh'=>'城市细节与物件')),
        'night_photography' => array('slug'=>'night-photography','description'=>'Night scenes, artificial lighting, dusk and illuminated places.','names'=>array('en'=>'Night Photography','fr'=>'Photographie nocturne','es'=>'Fotografía nocturna','it'=>'Fotografia notturna','pt'=>'Fotografia noturna','nl'=>'Nachtfotografie','de'=>'Nachtfotografie','ja'=>'夜景写真','zh'=>'夜景摄影')),
        'fine_art_abstract' => array('slug'=>'fine-art-abstract','description'=>'Fine-art, abstract, minimalist and experimental photography.','names'=>array('en'=>'Fine Art & Abstract','fr'=>'Photographie d’art & Abstrait','es'=>'Arte y fotografía abstracta','it'=>'Fine art e astratto','pt'=>'Arte e abstrato','nl'=>'Fine art & abstract','de'=>'Kunstfotografie & Abstrakt','ja'=>'ファインアート・抽象','zh'=>'艺术与抽象摄影')),
    );
}

function AUPTAP_ai_site_language_key() {
    $locale = function_exists('get_locale') ? (string) get_locale() : 'en_US';
    $prefix = strtolower(substr(str_replace('-', '_', $locale), 0, 2));
    return in_array($prefix, array('fr','es','it','pt','nl','de','ja','zh'), true) ? $prefix : 'en';
}

function AUPTAP_ai_editorial_category_name($id, $locale = null) {
    $catalog = AUPTAP_ai_editorial_category_catalog();
    if (!isset($catalog[$id])) { return ''; }
    if ($locale === null) { $locale = AUPTAP_ai_site_language_key(); }
    return $catalog[$id]['names'][$locale] ?? $catalog[$id]['names']['en'];
}

/** Create/retrieve canonical terms and localize only terms still managed by AUPTAP. */
function AUPTAP_ai_ensure_editorial_categories() {
    $catalog = AUPTAP_ai_editorial_category_catalog();
    $locale = AUPTAP_ai_site_language_key();
    $terms = array();
    foreach ($catalog as $id => $definition) {
        $slug = $definition['slug'];
        $target_name = AUPTAP_ai_editorial_category_name($id, $locale);
        $term = get_term_by('slug', $slug, 'category');
        if (!$term) {
            $created = wp_insert_term($target_name, 'category', array('slug'=>$slug,'description'=>$definition['description']));
            if (!is_wp_error($created) && !empty($created['term_id'])) {
                $term = get_term((int)$created['term_id'], 'category');
                if ($term && !is_wp_error($term)) {
                    update_term_meta($term->term_id, '_auxtap_editorial_id', $id);
                    update_term_meta($term->term_id, '_auxtap_managed', '1');
                    update_term_meta($term->term_id, '_auxtap_locale', $locale);
                    update_term_meta($term->term_id, '_auxtap_last_name', $target_name);
                }
            } elseif (is_wp_error($created) && $created->get_error_code() === 'term_exists') {
                $term = get_term((int)$created->get_error_data('term_exists'), 'category');
            }
        }
        if (!$term || is_wp_error($term)) { continue; }
        $term_id = (int)$term->term_id;
        $previous_name = (string)get_term_meta($term_id, '_auxtap_last_name', true);
        $managed = get_term_meta($term_id, '_auxtap_managed', true) === '1';
        $known_canonical_name = in_array((string)$term->name, array_values($definition['names']), true);
        // Existing canonical English terms are safely adopted; customized terms are not renamed.
        if (!$managed && $known_canonical_name) {
            $managed = true;
            update_term_meta($term_id, '_auxtap_managed', '1');
            update_term_meta($term_id, '_auxtap_editorial_id', $id);
            $previous_name = (string)$term->name;
        }
        if ($managed && ((string)$term->name === $previous_name || $known_canonical_name) && (string)$term->name !== $target_name) {
            $updated = wp_update_term($term_id, 'category', array('name'=>$target_name));
            if (!is_wp_error($updated)) { $term = get_term($term_id, 'category'); }
        }
        if ($managed) {
            update_term_meta($term_id, '_auxtap_editorial_id', $id);
            update_term_meta($term_id, '_auxtap_locale', $locale);
            update_term_meta($term_id, '_auxtap_last_name', (string)$term->name);
        }
        $terms[$id] = $term_id;
    }
    return $terms;
}

/** Refresh an automatically generated media caption after the AI title is applied.
 * A caption manually changed in the Media Library is deliberately preserved.
 */
function AUPTAP_ai_refresh_generated_media_caption($attachment_id, $post_id) {
    $legacy = get_option('auto_upload_photo_tag_and_post', array());
    if (!is_array($legacy)
        || (string) ($legacy['AUPTAP_image_caption_settings'] ?? '') !== '4') {
        return;
    }

    $template = (string) ($legacy['AUPTAP_text_custom_attribute_caption'] ?? '');
    if ($template === '' || stripos($template, '%posttitle%') === false
        || !function_exists('AUPTAP_decode_custom_attribute')) {
        return;
    }

    $attachment = get_post($attachment_id);
    $parent = get_post($post_id);
    if (!$attachment || !$parent || $attachment->post_type !== 'attachment') {
        return;
    }

    $current_caption = (string) $attachment->post_excerpt;
    $expected_previous = get_post_meta($attachment_id, '_auxtap_generated_caption_value', true);

    // Compatibility for attachments created before the tracking marker existed:
    // reconstruct the original generated value using the title AUPTAP initially set.
    if (!is_string($expected_previous) || $expected_previous === '') {
        $initial_title = get_post_meta($attachment_id, '_auxtap_ai_initial_post_title', true);
        $previous_template = str_ireplace('%posttitle%', (string) $initial_title, $template);
        $expected_previous = AUPTAP_decode_custom_attribute('caption', $previous_template, $attachment_id, $post_id);
    }

    if ($current_caption !== (string) $expected_previous) {
        return; // The caption no longer matches AUPTAP's generated value: treat it as a manual edit.
    }

    $updated_caption = AUPTAP_decode_custom_attribute('caption', $template, $attachment_id, $post_id);
    if ($updated_caption === $current_caption) {
        return;
    }

    $updated = wp_update_post(array(
        'ID' => $attachment_id,
        'post_excerpt' => $updated_caption,
    ), true);

    if (!is_wp_error($updated) && $updated) {
        update_post_meta($attachment_id, '_auxtap_generated_caption_template', $template);
        update_post_meta($attachment_id, '_auxtap_generated_caption_value', (string) $updated_caption);
    }
}

/**
 * Synchronize the AI-generated article title with the corresponding image's
 * HTML title attribute. Only update an empty or plugin-generated value so a
 * manually edited image title remains untouched.
 */
function AUPTAP_ai_sync_generated_image_title($attachment_id, $post_id, $title, $initial_title) {
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'post') {
        return false;
    }

    $attachment_id = absint($attachment_id);
    if (!$attachment_id) {
        return false;
    }

    $previous_ai_title = (string) get_post_meta($attachment_id, '_auxtap_ai_applied_image_title', true);
    $allowed_values = array_unique(array(
        '',
        (string) $initial_title,
        $previous_ai_title,
    ));

    $content = (string) $post->post_content;
    $changed = false;
    $image_class_token = 'wp-image-' . $attachment_id;

    $updated_content = preg_replace_callback(
        '/<img\\b[^>]*>/i',
        function ($matches) use ($image_class_token, $allowed_values, $title, &$changed) {
            $tag = $matches[0];
            if (!preg_match('/\\bclass\\s*=\\s*(["\\\'])(.*?)\\1/i', $tag, $class_match)
                || !preg_match('/(?:^|\\s)' . preg_quote($image_class_token, '/') . '(?:\\s|$)/', $class_match[2])) {
                return $tag;
            }

            $safe_title = esc_attr((string) $title);
            if (preg_match('/\\btitle\\s*=\\s*(["\\\'])(.*?)\\1/i', $tag, $title_match)) {
                $current_title = html_entity_decode($title_match[2], ENT_QUOTES, get_bloginfo('charset') ?: 'UTF-8');
                if (!in_array($current_title, $allowed_values, true)) {
                    return $tag; // Preserve a title manually changed in the article.
                }
                $new_tag = preg_replace(
                    '/\\btitle\\s*=\\s*(["\\\'])(.*?)\\1/i',
                    'title="' . $safe_title . '"',
                    $tag,
                    1
                );
            } else {
                // The image may have been inserted with the title option disabled.
                $new_tag = preg_replace('/\\s*\\/?>$/', ' title="' . $safe_title . '"/>', $tag, 1);
            }

            if (is_string($new_tag) && $new_tag !== $tag) {
                $changed = true;
                return $new_tag;
            }
            return $tag;
        },
        $content
    );

    if (!$changed || !is_string($updated_content)) {
        return false;
    }

    $result = wp_update_post(array(
        'ID' => $post_id,
        'post_content' => $updated_content,
    ), true);

    if (is_wp_error($result) || !$result) {
        return false;
    }

    update_post_meta($attachment_id, '_auxtap_ai_applied_image_title', (string) $title);
    return true;
}

function AUPTAP_ai_apply_to_generated_post($attachment_id, $remote, $settings) {
    if (empty($remote['status']) || $remote['status'] !== 'ok' || empty($remote['data'])) { return; }
    $post_id = absint(get_post_meta($attachment_id, '_auxtap_generated_post_id', true));
    if (!$post_id || get_post_type($post_id) !== 'post') { return; }
    $data = $remote['data'];
    if (!empty($settings['auto_apply_title'])) {
        $current = get_post_field('post_title', $post_id);
        $initial = get_post_meta($attachment_id, '_auxtap_ai_initial_post_title', true);
        // Only replace the exact title originally created by AUPTAP; preserve manual edits.
        if (is_string($initial) && (string) $current === (string) $initial) {
            $title = AUPTAP_ai_choose_title($data, $settings);
            $title = AUPTAP_ai_make_title_unique($title, $data, $post_id);
            if (is_string($title) && $title !== '') {
                $updated_post = wp_update_post(array('ID'=>$post_id,'post_title'=>$title), true);
                if (!is_wp_error($updated_post) && $updated_post) {
                    update_post_meta($attachment_id, '_auxtap_ai_applied_title', $title);
                    AUPTAP_ai_sync_generated_image_title($attachment_id, $post_id, $title, (string) $initial);
                    AUPTAP_ai_refresh_generated_media_caption($attachment_id, $post_id);

                    // The legacy Media setting is applied during initial upload,
                    // before the remote AI title is available. Keep the media
                    // title in sync only when the user explicitly selected
                    // "Use post title as title text" (value 2).
                    $legacy_settings = get_option('auto_upload_photo_tag_and_post', array());
                    if (is_array($legacy_settings)
                        && isset($legacy_settings['AUPTAP_image_title_settings'])
                        && (string) $legacy_settings['AUPTAP_image_title_settings'] === '2') {
                        wp_update_post(array(
                            'ID' => $attachment_id,
                            'post_title' => sanitize_text_field($title),
                        ));
                    }
                }
            }
        }
    }
    // Append the scene description once, without replacing the existing post body.
    if (isset($settings['auto_add_description']) && $settings['auto_add_description'] === 'Y' && !empty($data['scene_description'])) {
        $marker = '<!-- auxtap-ai-scene-description -->';
        $post = get_post($post_id);
        if ($post && strpos((string) $post->post_content, $marker) === false) {
            $description = '<p>' . esc_html($data['scene_description']) . '</p>';
            $updated = wp_update_post(array(
                'ID' => $post_id,
                'post_content' => rtrim((string) $post->post_content) . "\n\n" . $marker . $description,
            ), true);
            if (!is_wp_error($updated) && $updated) {
                update_post_meta($attachment_id, '_auxtap_ai_applied_description', '1');
            }
        }
    }

    // Apply only the approved AUPTAP editorial categories. The category set is
    // provisioned when the administrator enables this feature; no arbitrary AI
    // category names are ever created.
    if (!empty($settings['auto_add_categories']) && !empty($data['suggested_categories']) && function_exists('wp_set_post_terms')) {
        $editorial_terms = AUPTAP_ai_ensure_editorial_categories();
        $legacy_aliases = array(
            'street-photography'=>'street_photography','street'=>'street_photography','urban-life'=>'street_photography','street-scenes'=>'street_photography','photographie-de-rue'=>'street_photography',
            'architecture'=>'architecture',
            'landscapes-nature'=>'landscapes_nature','landscape'=>'landscapes_nature','nature'=>'landscapes_nature','landscape-nature'=>'landscapes_nature','paysage'=>'landscapes_nature',
            'portraits'=>'portraits','people'=>'portraits','portrait-photography'=>'portraits',
            'events-crowds'=>'events_crowds','public-events'=>'events_crowds','crowds'=>'events_crowds','public-gatherings'=>'events_crowds','events'=>'events_crowds',
            'urban-details-objects'=>'urban_details_objects','urban-details'=>'urban_details_objects','objects'=>'urban_details_objects','urban-exploration'=>'urban_details_objects','industrial'=>'urban_details_objects',
            'night-photography'=>'night_photography','night'=>'night_photography',
            'fine-art-abstract'=>'fine_art_abstract','abstract'=>'fine_art_abstract','fine-art'=>'fine_art_abstract','minimalism'=>'fine_art_abstract','black-and-white'=>'fine_art_abstract'
        );
        $matched_ids = array();
        foreach ((array)$data['suggested_categories'] as $suggestion) {
            $raw_key = trim((string)$suggestion);
            $key = isset($editorial_terms[$raw_key]) ? $raw_key : sanitize_title($raw_key);
            if (isset($legacy_aliases[$key])) { $key = $legacy_aliases[$key]; }
            if (isset($editorial_terms[$key])) { $matched_ids[] = (int)$editorial_terms[$key]; }
        }
        $matched_ids = array_values(array_unique(array_filter($matched_ids)));
        if ($matched_ids) {
            $existing_ids = wp_get_post_terms($post_id, 'category', array('fields' => 'ids'));
            if (is_wp_error($existing_ids)) { $existing_ids = array(); }
            $uncategorized = get_term_by('slug', 'uncategorized', 'category');
            if ($uncategorized) {
                $existing_ids = array_diff(array_map('intval', $existing_ids), array((int) $uncategorized->term_id));
            }
            $assigned = wp_set_post_terms($post_id, array_values(array_unique(array_merge($existing_ids, $matched_ids))), 'category', false);
            if (!is_wp_error($assigned)) {
                update_post_meta($attachment_id, '_auxtap_ai_applied_categories', $matched_ids);
            }
        }
    }

    if (!empty($settings['auto_add_object_tags']) && !empty($data['suggested_tags']) && function_exists('wp_set_post_terms')) {
        $tag_limit = isset($settings['max_ai_tags']) ? (int) $settings['max_ai_tags'] : 12;
        $tag_strategy = isset($settings['tag_strategy']) ? $settings['tag_strategy'] : 'balanced';
        $tag_limit_enabled = !isset($settings['tag_limit_enabled']) || $settings['tag_limit_enabled'] === 'Y';
        // Keep the full normalized AI candidate set for the shared global
        // strategy/limit; the finalizer also includes all EXIF and legacy tags.
        $tags = AUPTAP_ai_clean_editorial_tags((array) $data['suggested_tags'], 30, $tag_strategy, false);
        update_post_meta($attachment_id, '_auxtap_ai_applied_tags', $tags);
        if (function_exists('AUPTAP_auto_tags_finalize')) {
            AUPTAP_auto_tags_finalize($attachment_id, $post_id, array(), true);
        } else if ($tags) {
            $limited = AUPTAP_ai_clean_editorial_tags($tags, $tag_limit, $tag_strategy, $tag_limit_enabled);
            wp_set_post_terms($post_id, $limited, 'post_tag', true);
        }
    }
}

/** Display the analysis on the attachment edit screen. */
function AUPTAP_ai_add_attachment_metabox() {
    add_meta_box('auxtap-ai-analysis', 'AUPTAP – Photo Analysis', 'AUPTAP_ai_render_attachment_metabox', 'attachment', 'normal', 'default');
}
add_action('add_meta_boxes_attachment', 'AUPTAP_ai_add_attachment_metabox');

function AUPTAP_ai_render_attachment_metabox($post) {
    $result = get_post_meta($post->ID, '_auxtap_ai_analysis', true);
    if (!is_array($result)) {
        echo '<p>No analysis is available for this photograph.</p>';
        if (current_user_can('edit_post', $post->ID)) {
            // The attachment editor already contains a form. Do not nest another
            // form here: browsers ignore nested forms and submit the WordPress
            // editor instead. Use a nonce-protected admin-post URL.
            $manual_url = add_query_arg(array(
                'action' => 'auxtap_ai_manual_analysis',
                'attachment_id' => (int) $post->ID,
            ), admin_url('admin-post.php'));
            $manual_url = wp_nonce_url($manual_url, 'auxtap_ai_manual_analysis_' . $post->ID);
            echo '<a class="button button-secondary" href="' . esc_url($manual_url) . '">Run local analysis now</a>';
            AUPTAP_ai_render_manual_rerun_button($post->ID);
        }
        return;
    }
    $remote = isset($result['remote']) && is_array($result['remote']) ? $result['remote'] : array();
    $local = isset($result['local']) && is_array($result['local']) ? $result['local'] : array();
    echo '<p><strong>Local analysis:</strong> ' . esc_html(isset($local['status']) ? $local['status'] : 'not run') . '</p>';
    if (!empty($local['status']) && $local['status'] === 'ok') {
        $mode_labels = array('color' => AUPTAP_admin_legacy_label('colour', 'couleur'), 'monochrome_or_nearly_monochrome' => AUPTAP_admin_legacy_label('black and white or near-monochrome', 'noir et blanc ou presque monochrome'));
        $orientation_labels = array('portrait' => AUPTAP_admin_legacy_label('portrait', 'portrait'), 'landscape' => AUPTAP_admin_legacy_label('landscape', 'paysage'), 'square' => AUPTAP_admin_legacy_label('square', 'carré'));
        $mode = $mode_labels[$local['color_mode_estimate'] ?? ''] ?? AUPTAP_admin_legacy_label('undetermined', 'indéterminé');
        $orientation = $orientation_labels[$local['orientation'] ?? ''] ?? AUPTAP_admin_legacy_label('undetermined', 'indéterminé');
        echo '<p>' . esc_html($local['width'].' × '.$local['height'].' – '.$mode.' – '.AUPTAP_admin_legacy_label('orientation', 'orientation').' '.$orientation.' – '.AUPTAP_admin_legacy_label('mean saturation', 'saturation moyenne').' '.($local['mean_saturation'] ?? 'n/a')) . '</p>';
        if (isset($local['mean_luminance'])) {
            echo '<p>' . esc_html(AUPTAP_admin_legacy_label('Mean luminance:', 'Luminance moyenne :') . ' ' . (string) $local['mean_luminance'] . ' ; ' . AUPTAP_admin_legacy_label('achromatic pixels:', 'pixels achromatiques :') . ' ' . (string) ($local['achromatic_pixel_ratio'] ?? 'n/a') . ' ; ' . AUPTAP_admin_legacy_label('sampled luminance range:', 'plage de luminance échantillonnée :') . ' ' . (string) ($local['sampled_luminance_range'] ?? 'n/a')) . '</p>';
        }
        if (!empty($local['palette']) && is_array($local['palette'])) {
            echo '<p><strong>Estimated local palette:</strong></p><div style="display:flex;flex-wrap:wrap;gap:10px;margin:6px 0 12px">';
            foreach ($local['palette'] as $swatch) {
                $hex = isset($swatch['hex']) && is_string($swatch['hex']) && preg_match('/^#[0-9A-Fa-f]{6}$/', $swatch['hex']) ? strtoupper($swatch['hex']) : '';
                if ($hex === '') { continue; }
                $share = isset($swatch['share']) && is_numeric($swatch['share']) ? max(0, min(1, (float) $swatch['share'])) : null;
                $share_label = $share === null ? '' : ' · ' . number_format_i18n($share * 100, 1) . '%';
                echo '<span style="display:inline-flex;align-items:center;gap:5px;border:1px solid #ccd0d4;padding:4px 6px;background:#fff"><span aria-hidden="true" style="display:inline-block;width:22px;height:22px;background:' . esc_attr($hex) . ';border:1px solid #777"></span><code>' . esc_html($hex) . esc_html($share_label) . '</code></span>';
            }
            echo '</div>';
        }
    }
    echo '<p><strong>Remote analysis:</strong> ' . esc_html(isset($remote['status']) ? $remote['status'] : 'not run') . '</p>';
    if (!empty($remote['data']) && is_array($remote['data'])) {
        $d = $remote['data'];
        if (!empty($d['main_subject_description'])) { echo '<p><strong>Main subject:</strong> ' . esc_html($d['main_subject_description']) . '</p>'; }
        if (!empty($d['main_subject_type'])) {
            $subject_type_labels = array('person'=>'Person','people'=>'Group of people','animal'=>'Animal','object'=>'Object','architecture'=>'Architecture','landscape'=>'Landscape','mixed'=>'Mixed subject','unclear'=>'Undetermined');
            echo '<p><strong>Main subject type:</strong> ' . esc_html($subject_type_labels[$d['main_subject_type']] ?? 'Undetermined') . '</p>';
        }
        if (!empty($d['secondary_subjects_description'])) { echo '<p><strong>Secondary subjects:</strong> ' . esc_html($d['secondary_subjects_description']) . '</p>'; }
        if (!empty($d['background_description'])) { echo '<p><strong>Background:</strong> ' . esc_html($d['background_description']) . '</p>'; }
        if (!empty($d['subject_confidence'])) {
            $confidence_labels = array('high'=>'High','medium'=>'Medium','low'=>'Low','uncertain'=>'Uncertain');
            $confidence = $confidence_labels[$d['subject_confidence']] ?? 'Uncertain';
            echo '<p><strong>Subject boundary confidence:</strong> ' . esc_html($confidence) . '</p>';
        }
        if (!empty($d['subject_confidence_reason'])) { echo '<p><strong>Rationale:</strong> ' . esc_html($d['subject_confidence_reason']) . '</p>'; }
        if (!empty($d['scene_description'])) { echo '<p><strong>Scene description:</strong> ' . esc_html($d['scene_description']) . '</p>'; }
        $craft_fields = array(
            'composition_framing'=>'Framing and crop', 'composition_balance'=>'Visual balance',
            'composition_lines'=>'Lines and visual direction', 'composition_depth'=>'Depth and spatial layers',
            'viewpoint'=>'Viewpoint', 'light_direction'=>'Light direction', 'light_quality'=>'Light quality',
            'light_contrast'=>'Light and tonal contrast', 'exposure_assessment'=>'Apparent exposure',
            'visual_interest'=>'What creates visual interest'
        );
        $has_craft = false;
        foreach ($craft_fields as $key=>$label) { if (!empty($d[$key])) { $has_craft = true; break; } }
        if ($has_craft || !empty($d['editorial_observations']) || !empty($d['improvement_suggestions'])) {
            echo '<h4>Photographic reading</h4>';
            foreach ($craft_fields as $key=>$label) {
                if (!empty($d[$key])) { echo '<p><strong>' . esc_html($label) . ':</strong> ' . esc_html($d[$key]) . '</p>'; }
            }
            foreach (array('editorial_observations'=>'Editorial observations','improvement_suggestions'=>'Optional creative alternatives') as $key=>$label) {
                if (empty($d[$key]) || !is_array($d[$key])) { continue; }
                echo '<p><strong>' . esc_html($label) . '</strong></p><ul>';
                foreach ($d[$key] as $observation) { echo '<li>' . esc_html($observation) . '</li>'; }
                echo '</ul>';
            }
            echo '<p class="description">These are visual interpretations and optional suggestions, not objective quality scores or instructions. The photographer retains the final editorial decision.</p>';
        }
        foreach (array('descriptive_titles'=>'Descriptive titles','artistic_titles'=>'Artistic titles','fictional_names'=>'Fictional first and last names (editorial pseudonyms – not real identities)') as $key=>$label) {
            if (empty($d[$key])) { continue; }
            echo '<p><strong>' . esc_html($label) . '</strong></p><ul>';
            foreach ($d[$key] as $title) { echo '<li>' . esc_html($title) . '</li>'; }
            echo '</ul>';
        }
        if (!empty($d['suggested_tags'])) { echo '<p><strong>Suggested tags:</strong> ' . esc_html(implode(', ', $d['suggested_tags'])) . '</p>'; }
        if (!empty($d['suggested_categories'])) { $category_labels = array(); foreach ((array)$d['suggested_categories'] as $category_id) { $category_label = AUPTAP_ai_editorial_category_name((string)$category_id); if ($category_label !== '') { $category_labels[] = $category_label; } } if ($category_labels) { echo '<p><strong>Suggested categories:</strong> ' . esc_html(implode(', ', $category_labels)) . '</p>'; } }
        if (isset($d['person_count'])) { echo '<p><strong>Visible people (estimated total):</strong> ' . esc_html((string) $d['person_count']) . '</p>'; }
        if (isset($d['subject_person_count'])) { echo '<p><strong>People forming the main subject (estimate):</strong> ' . esc_html((string) $d['subject_person_count']) . '</p>'; }
    }
    $generated = absint(get_post_meta($post->ID, '_auxtap_generated_post_id', true));
    if ($generated && get_post($generated)) { echo '<p><a href="' . esc_url(get_edit_post_link($generated, '')) . '">Open generated post</a></p>'; }
    AUPTAP_ai_render_manual_rerun_button($post->ID);
}
