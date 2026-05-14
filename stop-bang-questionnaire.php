<?php
/**
 * Plugin Name: STOP-Bang Sleep Apnea Screener
 * Description: Clinically validated STOP-Bang Questionnaire with scoring, one-click GHL field setup, and GitHub auto-updates.
 * Version:     1.0.0
 * Plugin URI:  https://upwork.com/freelancers/adelsherif8
 * Author:      Adel Emad
 * Author URI:  https://upwork.com/freelancers/adelsherif8
 * License:     GPL-2.0+
 * GitHub Plugin URI: adelsherif8/stop-bang-questionnaire
 */

defined('ABSPATH') || exit;

define('SBQ_VERSION',     '1.0.0');
define('SBQ_DIR',         plugin_dir_path(__FILE__));
define('SBQ_URL',         plugin_dir_url(__FILE__));
define('SBQ_GITHUB_REPO', 'adelsherif8/stop-bang-questionnaire');

/* ── Field definitions ──────────────────────────────────── */

function sbq_field_list(): array {
    return [
        'snoring'     => ['label' => 'S — Snoring Loudly',            'dataType' => 'TEXT'],
        'tired'       => ['label' => 'T — Tired / Fatigued',          'dataType' => 'TEXT'],
        'observed'    => ['label' => 'O — Observed Stop Breathing',   'dataType' => 'TEXT'],
        'pressure'    => ['label' => 'P — High Blood Pressure',       'dataType' => 'TEXT'],
        'bmi_over35'  => ['label' => 'B — BMI > 35',                  'dataType' => 'TEXT'],
        'age_over50'  => ['label' => 'A — Age > 50',                  'dataType' => 'TEXT'],
        'neck_large'  => ['label' => 'N — Neck Large (>=16" / 40cm)', 'dataType' => 'TEXT'],
        'gender_male' => ['label' => 'G — Male Gender',               'dataType' => 'TEXT'],
        'age'         => ['label' => 'Age (years)',                    'dataType' => 'NUMERICAL'],
        'bmi'         => ['label' => 'BMI Value',                     'dataType' => 'NUMERICAL'],
        'height'      => ['label' => 'Height',                        'dataType' => 'TEXT'],
        'weight'      => ['label' => 'Weight',                        'dataType' => 'TEXT'],
        'stop_score'  => ['label' => 'STOP Score (0-4)',              'dataType' => 'NUMERICAL'],
        'bang_score'  => ['label' => 'BANG Score (0-4)',              'dataType' => 'NUMERICAL'],
        'total_score' => ['label' => 'Total STOP-Bang Score (0-8)',   'dataType' => 'NUMERICAL'],
        'risk_level'  => ['label' => 'Risk Level',                    'dataType' => 'TEXT'],
    ];
}

/* ── Colour helper ──────────────────────────────────────── */

function sbq_primary_css(string $hex): string {
    $hex = ltrim($hex, '#');
    if (strlen($hex) !== 6) $hex = '1e40af';
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $dark  = sprintf('#%02x%02x%02x', max(0, (int)($r * .80)), max(0, (int)($g * .80)), max(0, (int)($b * .80)));
    $light = "rgba($r,$g,$b,0.10)";
    return "--sbq-primary:#{$hex};--sbq-primary-dark:{$dark};--sbq-primary-light:{$light}";
}

/* ── Admin menu ─────────────────────────────────────────── */

add_action('admin_menu', function () {
    add_options_page('STOP-Bang Screener', 'STOP-Bang Screener', 'manage_options', 'sbq-settings', 'sbq_render_settings');
});

/* ── Settings page ──────────────────────────────────────── */

function sbq_render_settings() {
    if (isset($_POST['sbq_nonce']) && wp_verify_nonce($_POST['sbq_nonce'], 'sbq_save')) {
        update_option('sbq_ghl_api_key',     sanitize_text_field($_POST['sbq_ghl_api_key']     ?? ''));
        update_option('sbq_ghl_location_id', sanitize_text_field($_POST['sbq_ghl_location_id'] ?? ''));
        update_option('sbq_booking_url',     sanitize_text_field($_POST['sbq_booking_url']     ?? ''));
        update_option('sbq_primary_color',   sanitize_hex_color($_POST['sbq_primary_color']    ?? '#1e40af') ?: '#1e40af');
        echo '<div class="notice notice-success is-dismissible"><p><strong>Settings saved.</strong></p></div>';
    }

    $api_key     = get_option('sbq_ghl_api_key',     '');
    $location_id = get_option('sbq_ghl_location_id', '');
    $booking_url = get_option('sbq_booking_url',     '');
    $primary     = get_option('sbq_primary_color',   '#1e40af');
    $fields      = sbq_field_list();
    ?>
    <style>
        .sbq-wrap{max-width:900px;margin-top:20px;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif}
        .sbq-card{background:#fff;border:1px solid #e2e8f0;border-radius:10px;padding:24px 28px;margin-bottom:22px;box-shadow:0 1px 3px rgba(0,0,0,.04)}
        .sbq-card-title{margin:0 0 16px;font-size:13px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:#64748b;padding-bottom:12px;border-bottom:1px solid #f1f5f9}
        .sbq-sc-row{display:flex;align-items:center;gap:12px;background:#f8fafb;border:1px solid #e2e8f0;border-radius:7px;padding:13px 16px;font-family:monospace;font-size:15px;font-weight:700;color:<?php echo esc_attr($primary); ?>}
        .sbq-ft{width:100%;border-collapse:collapse;margin-top:16px}
        .sbq-ft th{text-align:left;padding:7px 12px;background:#f8fafb;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b;border-bottom:2px solid #e2e8f0}
        .sbq-ft td{padding:8px 12px;border-bottom:1px solid #f1f5f9;vertical-align:middle;font-size:13px}
        .sbq-ft td code{background:#f1f5f9;padding:2px 7px;border-radius:4px;font-size:11px;color:#475569}
        .sbq-dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:6px;vertical-align:middle}
        .sbq-dot--on{background:#22c55e}.sbq-dot--off{background:#94a3b8}
        #sbq-log{background:#0f172a;color:#94a3b8;border-radius:8px;padding:14px;font-family:monospace;font-size:12px;line-height:1.7;max-height:220px;overflow-y:auto;margin-top:16px;display:none}
        #sbq-log .ok{color:#4ade80}#sbq-log .err{color:#f87171}#sbq-log .info{color:#60a5fa}
    </style>

    <div class="sbq-wrap">
        <h1 style="display:flex;align-items:center;gap:10px;margin-bottom:4px">
            <span style="background:<?php echo esc_attr($primary); ?>;color:#fff;width:34px;height:34px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0">&#128564;</span>
            STOP-Bang Sleep Apnea Screener
        </h1>
        <p style="color:#64748b;margin:0 0 22px">Configure the screener, GHL connection, and auto-create custom fields.</p>

        <form method="post">
            <?php wp_nonce_field('sbq_save', 'sbq_nonce'); ?>

            <!-- Shortcode -->
            <div class="sbq-card">
                <p class="sbq-card-title">Shortcode</p>
                <div class="sbq-sc-row">
                    <span>[stopbang_questionnaire]</span>
                    <button type="button" class="button" onclick="navigator.clipboard.writeText('[stopbang_questionnaire]');this.textContent='Copied ✓';setTimeout(()=>this.textContent='Copy',2000)">Copy</button>
                </div>
            </div>

            <!-- Appearance -->
            <div class="sbq-card">
                <p class="sbq-card-title">Appearance</p>
                <table class="form-table" style="margin-top:0">
                    <tr>
                        <th style="width:180px"><label for="sbq_primary_color">Primary Colour</label></th>
                        <td>
                            <input type="color" id="sbq_primary_color" name="sbq_primary_color"
                                   value="<?php echo esc_attr($primary); ?>"
                                   style="height:38px;width:60px;cursor:pointer;border:1px solid #e2e8f0;border-radius:6px;padding:2px" />
                            <span style="margin-left:8px;font-size:13px;color:#475569">Used for the header, buttons, and active selections.</span>
                        </td>
                    </tr>
                </table>
            </div>

            <!-- GHL Connection -->
            <div class="sbq-card">
                <p class="sbq-card-title">GoHighLevel Connection</p>
                <table class="form-table" style="margin-top:0">
                    <tr>
                        <th style="width:180px"><label for="sbq_ghl_api_key">API Key</label></th>
                        <td>
                            <input type="password" id="sbq_ghl_api_key" name="sbq_ghl_api_key"
                                   value="<?php echo esc_attr($api_key); ?>" class="regular-text"
                                   placeholder="eyJ..." autocomplete="off" />
                            <p class="description">GHL &rarr; Settings &rarr; Private Integrations &rarr; Create Key &rarr; enable Contacts: Read + Write</p>
                        </td>
                    </tr>
                    <tr>
                        <th><label for="sbq_ghl_location_id">Location ID</label></th>
                        <td>
                            <input type="text" id="sbq_ghl_location_id" name="sbq_ghl_location_id"
                                   value="<?php echo esc_attr($location_id); ?>" class="regular-text"
                                   placeholder="xxxxxxxxxxxxxxxxxxxxxxxx" />
                        </td>
                    </tr>
                    <tr>
                        <th><label for="sbq_booking_url">Booking Page URL</label></th>
                        <td>
                            <input type="text" id="sbq_booking_url" name="sbq_booking_url"
                                   value="<?php echo esc_attr($booking_url); ?>" class="regular-text"
                                   placeholder="/book-appointment" />
                        </td>
                    </tr>
                </table>
                <?php submit_button('Save Settings', 'primary', 'submit', false); ?>
            </div>
        </form>

        <!-- GHL Custom Field Auto-Setup (outside form) -->
        <div class="sbq-card">
            <p class="sbq-card-title">GHL Custom Fields &mdash; One-Click Setup</p>
            <p style="color:#475569;font-size:13px;margin:0 0 18px">
                Three steps: <strong>1)</strong> Fetch your GHL folders &rarr; <strong>2)</strong> Create all STOP-Bang fields (IDs saved automatically) &rarr; <strong>3)</strong> Move them into the chosen folder.<br>
                <em>Save your API Key and Location ID first.</em>
            </p>

            <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:16px">
                <button type="button" class="button button-secondary" id="sbq-fetch-folders">&#128194; Step 1 &mdash; Fetch GHL Folders</button>
                <select id="sbq-folder-select" style="display:none;padding:7px 12px;border:1px solid #e2e8f0;border-radius:6px;font-size:13px;min-width:240px">
                    <option value="">&#8212; select target folder &#8212;</option>
                </select>
            </div>

            <div id="sbq-step2" style="display:none;gap:10px;flex-wrap:wrap;margin-bottom:16px">
                <button type="button" class="button button-primary" id="sbq-create-fields">&#10024; Step 2 &mdash; Create Fields in GHL</button>
                <button type="button" class="button button-secondary" id="sbq-move-fields" disabled>&#128193; Step 3 &mdash; Move to Selected Folder</button>
            </div>

            <div id="sbq-log"></div>

            <table class="sbq-ft" style="margin-top:20px">
                <thead>
                    <tr>
                        <th>Field</th>
                        <th>GHL Data Type</th>
                        <th>Status</th>
                        <th>GHL Field ID (auto-saved)</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($fields as $key => $meta):
                    $fid = get_option('sbq_cf_' . $key, '');
                ?>
                    <tr id="sbq-row-<?php echo esc_attr($key); ?>">
                        <td><?php echo esc_html($meta['label']); ?></td>
                        <td><code><?php echo esc_html($meta['dataType']); ?></code></td>
                        <td id="sbq-status-<?php echo esc_attr($key); ?>">
                            <span class="sbq-dot <?php echo $fid ? 'sbq-dot--on' : 'sbq-dot--off'; ?>"></span>
                            <?php echo $fid ? 'Created' : 'Not yet'; ?>
                        </td>
                        <td>
                            <code id="sbq-fid-<?php echo esc_attr($key); ?>" style="font-size:11px;word-break:break-all">
                                <?php echo $fid ? esc_html($fid) : '&#8212;'; ?>
                            </code>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    (function () {
        var ajaxUrl = '<?php echo admin_url('admin-ajax.php'); ?>';
        var nonce   = '<?php echo wp_create_nonce('sbq_admin'); ?>';
        var logEl   = document.getElementById('sbq-log');

        function log(msg, type) {
            logEl.style.display = 'block';
            var d = document.createElement('div');
            d.className = type || 'info';
            d.textContent = '[' + new Date().toLocaleTimeString() + '] ' + msg;
            logEl.appendChild(d);
            logEl.scrollTop = logEl.scrollHeight;
        }

        function post(action, extra, cb) {
            var fd = new FormData();
            fd.append('action', action);
            fd.append('nonce', nonce);
            if (extra) { Object.keys(extra).forEach(function (k) { fd.append(k, extra[k]); }); }
            fetch(ajaxUrl, { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(cb)
                .catch(function (e) { log('Network error: ' + e.message, 'err'); });
        }

        // Step 1
        document.getElementById('sbq-fetch-folders').addEventListener('click', function () {
            var btn = this;
            btn.disabled = true; btn.textContent = 'Fetching...';
            log('Fetching folders from GHL...', 'info');
            post('sbq_ghl_fetch_folders', null, function (res) {
                btn.disabled = false; btn.innerHTML = '&#128194; Step 1 &mdash; Fetch GHL Folders';
                var step2 = document.getElementById('sbq-step2');
                step2.style.display = 'flex';
                if (res.success && res.data && res.data.length) {
                    var sel = document.getElementById('sbq-folder-select');
                    sel.innerHTML = '<option value="">&#8212; select target folder &#8212;</option>';
                    res.data.forEach(function (f) {
                        var o = document.createElement('option');
                        o.value = f.id; o.textContent = f.name;
                        sel.appendChild(o);
                    });
                    sel.style.display = '';
                    log('Found ' + res.data.length + ' folder(s). Select one then continue.', 'ok');
                } else {
                    var msg = (res.data && res.data.message) ? res.data.message : JSON.stringify(res.data);
                    log('No folders found: ' + msg, 'err');
                    log('You can still create fields without a folder.', 'info');
                }
            });
        });

        document.getElementById('sbq-folder-select').addEventListener('change', function () {
            document.getElementById('sbq-move-fields').disabled = !this.value;
        });

        // Step 2 — IDs auto-saved server-side
        document.getElementById('sbq-create-fields').addEventListener('click', function () {
            if (!confirm('Create all STOP-Bang custom fields in GHL?\n\nAlready-created fields will be skipped.')) return;
            var btn = this;
            btn.disabled = true; btn.textContent = 'Creating...';
            log('Creating fields in GHL...', 'info');
            post('sbq_ghl_create_fields', null, function (res) {
                btn.disabled = false; btn.innerHTML = '&#10024; Step 2 &mdash; Create Fields in GHL';
                if (res.success) {
                    res.data.forEach(function (item) {
                        var dot   = document.querySelector('#sbq-row-' + item.key + ' .sbq-dot');
                        var fidEl = document.getElementById('sbq-fid-' + item.key);
                        var stEl  = document.getElementById('sbq-status-' + item.key);
                        if (item.success) {
                            if (dot)   dot.className = 'sbq-dot sbq-dot--on';
                            if (stEl)  stEl.innerHTML = '<span class="sbq-dot sbq-dot--on"></span>Created';
                            if (fidEl) fidEl.textContent = item.id;
                            log('OK ' + item.label + (item.skipped ? ' (already existed)' : ' -> ' + item.id), 'ok');
                        } else {
                            log('FAIL ' + item.label + ': ' + (item.error || 'failed'), 'err');
                        }
                    });
                    document.getElementById('sbq-move-fields').disabled = !document.getElementById('sbq-folder-select').value;
                } else {
                    var msg = (res.data && res.data.message) ? res.data.message : JSON.stringify(res.data);
                    log('Error: ' + msg, 'err');
                }
            });
        });

        // Step 3
        document.getElementById('sbq-move-fields').addEventListener('click', function () {
            var folderId = document.getElementById('sbq-folder-select').value;
            if (!folderId) { alert('Please select a folder first.'); return; }
            if (!confirm('Move all created fields into the selected folder?')) return;
            var btn = this;
            btn.disabled = true; btn.textContent = 'Moving...';
            log('Moving fields to folder ' + folderId + '...', 'info');
            post('sbq_ghl_move_fields', { folder_id: folderId }, function (res) {
                btn.disabled = false; btn.innerHTML = '&#128193; Step 3 &mdash; Move to Selected Folder';
                if (res.success) {
                    res.data.forEach(function (item) {
                        log((item.success ? 'OK ' : 'FAIL ') + item.label + (item.success ? ' moved' : ': ' + (item.error || 'failed')), item.success ? 'ok' : 'err');
                    });
                } else {
                    var msg = (res.data && res.data.message) ? res.data.message : JSON.stringify(res.data);
                    log('Error: ' + msg, 'err');
                }
            });
        });
    })();
    </script>
    <?php
}

/* ── AJAX: Fetch GHL folders ────────────────────────────── */

add_action('wp_ajax_sbq_ghl_fetch_folders', 'sbq_ajax_fetch_folders');
function sbq_ajax_fetch_folders() {
    check_ajax_referer('sbq_admin', 'nonce');
    if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);

    $key = get_option('sbq_ghl_api_key', '');
    $loc = get_option('sbq_ghl_location_id', '');
    if (!$key || !$loc) wp_send_json_error(['message' => 'Save API Key and Location ID first.']);

    $r = wp_remote_get("https://services.leadconnectorhq.com/locations/{$loc}/customFieldsFolders", [
        'timeout' => 15,
        'headers' => [
            'Authorization' => 'Bearer ' . $key,
            'Version'       => '2021-07-28',
            'Accept'        => 'application/json',
        ],
    ]);

    if (is_wp_error($r)) wp_send_json_error(['message' => $r->get_error_message()]);

    $code = wp_remote_retrieve_response_code($r);
    $body = json_decode(wp_remote_retrieve_body($r), true);
    if ($code !== 200) wp_send_json_error(['message' => "GHL HTTP {$code}: " . ($body['message'] ?? wp_remote_retrieve_body($r))]);

    $folders = [];
    $raw = $body['folders'] ?? $body['customFieldsFolders'] ?? $body['data'] ?? [];
    foreach ((array) $raw as $f) {
        $folders[] = ['id' => $f['id'], 'name' => $f['name'] ?? $f['folderName'] ?? $f['id']];
    }

    if (empty($folders)) wp_send_json_error(['message' => 'No folders in response: ' . wp_remote_retrieve_body($r)]);

    wp_send_json_success($folders);
}

/* ── AJAX: Create GHL custom fields (auto-saves IDs) ────── */

add_action('wp_ajax_sbq_ghl_create_fields', 'sbq_ajax_create_fields');
function sbq_ajax_create_fields() {
    check_ajax_referer('sbq_admin', 'nonce');
    if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);

    $key = get_option('sbq_ghl_api_key', '');
    $loc = get_option('sbq_ghl_location_id', '');
    if (!$key || !$loc) wp_send_json_error(['message' => 'Save API Key and Location ID first.']);

    $results = [];
    foreach (sbq_field_list() as $slug => $meta) {
        $existing = get_option('sbq_cf_' . $slug, '');
        if ($existing) {
            $results[] = ['key' => $slug, 'label' => $meta['label'], 'success' => true, 'id' => $existing, 'skipped' => true];
            continue;
        }

        $r = wp_remote_post("https://services.leadconnectorhq.com/locations/{$loc}/customFields", [
            'timeout' => 15,
            'headers' => [
                'Authorization' => 'Bearer ' . $key,
                'Version'       => '2021-07-28',
                'Content-Type'  => 'application/json',
            ],
            'body' => wp_json_encode([
                'name'     => 'SBQ: ' . $meta['label'],
                'dataType' => $meta['dataType'],
                'model'    => 'contact',
            ]),
        ]);

        if (is_wp_error($r)) {
            $results[] = ['key' => $slug, 'label' => $meta['label'], 'success' => false, 'error' => $r->get_error_message()];
            continue;
        }

        $code = wp_remote_retrieve_response_code($r);
        $body = json_decode(wp_remote_retrieve_body($r), true);

        if ($code === 200 || $code === 201) {
            $fid = $body['customField']['id'] ?? $body['id'] ?? '';
            if ($fid) {
                update_option('sbq_cf_' . $slug, $fid);
                $results[] = ['key' => $slug, 'label' => $meta['label'], 'success' => true, 'id' => $fid];
            } else {
                $results[] = ['key' => $slug, 'label' => $meta['label'], 'success' => false, 'error' => 'No ID in response'];
            }
        } else {
            $results[] = ['key' => $slug, 'label' => $meta['label'], 'success' => false, 'error' => "HTTP {$code}: " . ($body['message'] ?? 'Unknown')];
        }
    }

    wp_send_json_success($results);
}

/* ── AJAX: Move fields to folder ────────────────────────── */

add_action('wp_ajax_sbq_ghl_move_fields', 'sbq_ajax_move_fields');
function sbq_ajax_move_fields() {
    check_ajax_referer('sbq_admin', 'nonce');
    if (!current_user_can('manage_options')) wp_send_json_error(['message' => 'Unauthorized']);

    $key    = get_option('sbq_ghl_api_key', '');
    $loc    = get_option('sbq_ghl_location_id', '');
    $folder = sanitize_text_field($_POST['folder_id'] ?? '');
    if (!$key || !$loc || !$folder) wp_send_json_error(['message' => 'Missing credentials or folder ID.']);

    $results = [];
    foreach (sbq_field_list() as $slug => $meta) {
        $fid = get_option('sbq_cf_' . $slug, '');
        if (!$fid) {
            $results[] = ['key' => $slug, 'label' => $meta['label'], 'success' => false, 'error' => 'Field not yet created'];
            continue;
        }

        $r = wp_remote_request("https://services.leadconnectorhq.com/locations/{$loc}/customFields/{$fid}", [
            'method'  => 'PUT',
            'timeout' => 15,
            'headers' => [
                'Authorization' => 'Bearer ' . $key,
                'Version'       => '2021-07-28',
                'Content-Type'  => 'application/json',
            ],
            'body' => wp_json_encode(['folderId' => $folder]),
        ]);

        if (is_wp_error($r)) {
            $results[] = ['key' => $slug, 'label' => $meta['label'], 'success' => false, 'error' => $r->get_error_message()];
            continue;
        }

        $code      = wp_remote_retrieve_response_code($r);
        $success   = ($code === 200 || $code === 201);
        $results[] = ['key' => $slug, 'label' => $meta['label'], 'success' => $success, 'error' => $success ? '' : "HTTP {$code}"];
    }

    wp_send_json_success($results);
}

/* ── Shortcode ──────────────────────────────────────────── */

add_shortcode('stopbang_questionnaire', function () {
    wp_enqueue_style('sbq',  SBQ_URL . 'assets/sbq-style.css',  [], SBQ_VERSION);
    wp_enqueue_script('sbq', SBQ_URL . 'assets/sbq-script.js', [], SBQ_VERSION, true);
    wp_localize_script('sbq', 'SBQ', [
        'ajax_url'    => admin_url('admin-ajax.php'),
        'nonce'       => wp_create_nonce('sbq_submit'),
        'booking_url' => get_option('sbq_booking_url', ''),
    ]);
    $primary = get_option('sbq_primary_color', '#1e40af');
    ob_start();
    echo '<style>#sbq-wrap{' . sbq_primary_css($primary) . '}</style>';
    include SBQ_DIR . 'templates/questionnaire.php';
    return ob_get_clean();
});

/* ── AJAX: Form submit ──────────────────────────────────── */

add_action('wp_ajax_sbq_submit',        'sbq_handle_submit');
add_action('wp_ajax_nopriv_sbq_submit', 'sbq_handle_submit');

function sbq_handle_submit() {
    check_ajax_referer('sbq_submit', 'nonce');
    $raw = isset($_POST['data']) && is_array($_POST['data']) ? $_POST['data'] : [];
    $d   = array_map('sanitize_text_field', $raw);

    if (!empty($d['_hp']))                 { wp_send_json_success([]); return; }
    if (intval($d['_elapsed'] ?? 0) < 5)  { wp_send_json_success([]); return; }

    $score = sbq_score($d);
    if (get_option('sbq_ghl_api_key') && get_option('sbq_ghl_location_id')) {
        sbq_send_ghl($d, $score);
    }
    wp_send_json_success($score);
}

/* ── Scoring ────────────────────────────────────────────── */

function sbq_score(array $d): array {
    $s = ($d['snoring']  ?? '') === 'yes' ? 1 : 0;
    $t = ($d['tired']    ?? '') === 'yes' ? 1 : 0;
    $o = ($d['observed'] ?? '') === 'yes' ? 1 : 0;
    $p = ($d['pressure'] ?? '') === 'yes' ? 1 : 0;

    $bmi = round(floatval($d['bmi'] ?? 0), 1);
    $b   = $bmi > 35 ? 1 : 0;
    $age = intval($d['age'] ?? 0);
    $a   = $age > 50 ? 1 : 0;
    $n   = ($d['neck_large'] ?? '') === 'yes' ? 1 : 0;
    $g   = ($d['gender']     ?? '') === 'male' ? 1 : 0;

    $stop  = $s + $t + $o + $p;
    $bang  = $b + $a + $n + $g;
    $total = $stop + $bang;

    if ($total >= 5 || ($stop >= 2 && ($g || $b || $a))) {
        $risk = 'High';
    } elseif ($total >= 3) {
        $risk = 'Intermediate';
    } else {
        $risk = 'Low';
    }

    return [
        '_s' => $s, '_t' => $t, '_o' => $o, '_p' => $p,
        '_b' => $b, '_a' => $a, '_n' => $n, '_g' => $g,
        'snoring'     => $s ? 'Yes' : 'No',
        'tired'       => $t ? 'Yes' : 'No',
        'observed'    => $o ? 'Yes' : 'No',
        'pressure'    => $p ? 'Yes' : 'No',
        'bmi_over35'  => $b ? 'Yes' : 'No',
        'age_over50'  => $a ? 'Yes' : 'No',
        'neck_large'  => $n ? 'Yes' : 'No',
        'gender_male' => $g ? 'Yes' : 'No',
        'age'         => $age,
        'bmi'         => $bmi,
        'height'      => $d['height_display'] ?? '',
        'weight'      => $d['weight_display'] ?? '',
        'stop_score'  => $stop,
        'bang_score'  => $bang,
        'total_score' => $total,
        'risk_level'  => $risk,
    ];
}

/* ── GHL send ───────────────────────────────────────────── */

function sbq_send_ghl(array $d, array $score): void {
    $key = get_option('sbq_ghl_api_key', '');
    $loc = get_option('sbq_ghl_location_id', '');
    if (!$key || !$loc) return;

    $parts = explode(' ', trim($d['full_name'] ?? ''), 2);

    $field_values = [
        'snoring'     => $score['snoring'],
        'tired'       => $score['tired'],
        'observed'    => $score['observed'],
        'pressure'    => $score['pressure'],
        'bmi_over35'  => $score['bmi_over35'],
        'age_over50'  => $score['age_over50'],
        'neck_large'  => $score['neck_large'],
        'gender_male' => $score['gender_male'],
        'age'         => (string) $score['age'],
        'bmi'         => (string) $score['bmi'],
        'height'      => $score['height'],
        'weight'      => $score['weight'],
        'stop_score'  => (string) $score['stop_score'],
        'bang_score'  => (string) $score['bang_score'],
        'total_score' => (string) $score['total_score'],
        'risk_level'  => $score['risk_level'] . ' Risk',
    ];

    $cf = [];
    foreach ($field_values as $slug => $val) {
        $fid = get_option('sbq_cf_' . $slug, '');
        if ($fid && $val !== '') $cf[] = ['id' => $fid, 'field_value' => $val];
    }

    $payload = [
        'firstName'  => $parts[0] ?? '',
        'lastName'   => $parts[1] ?? '',
        'email'      => $d['email'] ?? '',
        'phone'      => $d['phone'] ?? '',
        'locationId' => $loc,
        'source'     => 'STOP-Bang Questionnaire',
        'tags'       => ['sleep-apnea-screening', 'stopbang-' . strtolower($score['risk_level']) . '-risk'],
    ];
    if ($cf) $payload['customFields'] = $cf;

    wp_remote_post('https://services.leadconnectorhq.com/contacts/', [
        'headers'  => ['Authorization' => 'Bearer ' . $key, 'Version' => '2021-07-28', 'Content-Type' => 'application/json'],
        'body'     => wp_json_encode($payload),
        'timeout'  => 15,
        'blocking' => false,
    ]);
}

/* ── GitHub auto-updater ────────────────────────────────── */

add_filter('pre_set_site_transient_update_plugins', 'sbq_check_for_update');
function sbq_check_for_update($transient) {
    if (empty($transient->checked)) return $transient;
    $rel = sbq_get_github_release();
    if (!$rel || empty($rel->tag_name)) return $transient;
    $nv = ltrim($rel->tag_name, 'v');
    if (!version_compare($nv, SBQ_VERSION, '>')) return $transient;
    $dl = '';
    foreach (($rel->assets ?? []) as $a) {
        if (substr($a->name, -4) === '.zip') { $dl = $a->browser_download_url; break; }
    }
    if ($dl) {
        $transient->response[plugin_basename(__FILE__)] = (object)[
            'slug'        => dirname(plugin_basename(__FILE__)),
            'plugin'      => plugin_basename(__FILE__),
            'new_version' => $nv,
            'url'         => $rel->html_url,
            'package'     => $dl,
        ];
    }
    return $transient;
}

add_filter('plugins_api', 'sbq_plugin_info', 20, 3);
function sbq_plugin_info($result, $action, $args) {
    if ($action !== 'plugin_information' || $args->slug !== dirname(plugin_basename(__FILE__))) return $result;
    $rel = sbq_get_github_release();
    if (!$rel) return $result;
    return (object)[
        'name'          => 'STOP-Bang Sleep Apnea Screener',
        'slug'          => dirname(plugin_basename(__FILE__)),
        'version'       => ltrim($rel->tag_name ?? '', 'v'),
        'author'        => 'Adel Emad',
        'homepage'      => 'https://github.com/' . SBQ_GITHUB_REPO,
        'sections'      => ['description' => $rel->body ?? ''],
        'download_link' => !empty($rel->assets[0]) ? $rel->assets[0]->browser_download_url : '',
    ];
}

add_filter('auto_update_plugin', function ($update, $item) {
    return (isset($item->plugin) && $item->plugin === plugin_basename(__FILE__)) ? true : $update;
}, 10, 2);

function sbq_get_github_release() {
    $cached = get_transient('sbq_github_release');
    if ($cached !== false) return $cached;
    $r = wp_remote_get('https://api.github.com/repos/' . SBQ_GITHUB_REPO . '/releases/latest', [
        'timeout' => 10,
        'headers' => ['Accept' => 'application/vnd.github.v3+json', 'User-Agent' => 'WordPress/' . get_bloginfo('version')],
    ]);
    if (is_wp_error($r) || wp_remote_retrieve_response_code($r) !== 200) return false;
    $rel = json_decode(wp_remote_retrieve_body($r));
    set_transient('sbq_github_release', $rel, 12 * HOUR_IN_SECONDS);
    return $rel;
}
