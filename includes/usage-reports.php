<?php
/**
 * Usage tracking and reporting for Course Certificate Generator.
 *
 * Every certificate send attempt (success, failure or validation skip) is written to a
 * permanent log table. The attendee repeater only holds the latest status and send date
 * per row, and a CSV re-upload replaces the rows entirely, so it cannot serve as a
 * billing record. This log can: rows are never updated or deleted by the plugin.
 *
 * The admin-only "Usage Reports" page reads from this table.
 */

if (!defined('ABSPATH')) {
    exit;
}

define('CCG_USAGE_DB_VERSION', '1.0');
define('CCG_USAGE_PER_PAGE', 50);

function ccg_usage_table() {
    global $wpdb;
    return $wpdb->prefix . 'ccg_certificate_log';
}

/* -------------------------------------------------------------------------
 * Install / upgrade
 * ---------------------------------------------------------------------- */

function ccg_usage_install() {
    global $wpdb;
    require_once ABSPATH . 'wp-admin/includes/upgrade.php';

    $table   = ccg_usage_table();
    $charset = $wpdb->get_charset_collate();

    // created_at is site-local time (matches successfully_sent_on and what admins
    // expect when filtering by date); created_gmt is kept for unambiguous ordering.
    $sql = "CREATE TABLE {$table} (
  id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  created_at datetime NOT NULL,
  created_gmt datetime NOT NULL,
  training_id bigint(20) unsigned NOT NULL DEFAULT 0,
  training_title varchar(255) NOT NULL DEFAULT '',
  training_date varchar(50) NOT NULL DEFAULT '',
  org_slug varchar(200) NOT NULL DEFAULT '',
  org_name varchar(200) NOT NULL DEFAULT '',
  sender_id bigint(20) unsigned NOT NULL DEFAULT 0,
  sender_login varchar(60) NOT NULL DEFAULT '',
  sender_role varchar(100) NOT NULL DEFAULT '',
  attendee_name varchar(255) NOT NULL DEFAULT '',
  attendee_email varchar(255) NOT NULL DEFAULT '',
  attendee_hours decimal(10,2) DEFAULT NULL,
  status varchar(40) NOT NULL DEFAULT '',
  is_resend tinyint(1) NOT NULL DEFAULT 0,
  details text NULL,
  source varchar(20) NOT NULL DEFAULT 'send',
  PRIMARY KEY  (id),
  KEY created_at (created_at),
  KEY training_email (training_id,attendee_email(100)),
  KEY org_slug (org_slug(100)),
  KEY sender_id (sender_id),
  KEY status (status)
) {$charset};";

    dbDelta($sql);
    update_option('ccg_usage_db_version', CCG_USAGE_DB_VERSION);
}

function ccg_usage_maybe_install() {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    if (get_option('ccg_usage_db_version') !== CCG_USAGE_DB_VERSION) {
        ccg_usage_install();
    }

    // One-time import of sends that happened before logging existed. Runs before any
    // live event can be logged (the logger calls this function first), so a send is
    // never counted twice. Waits for ACF, which holds the attendee data.
    if (!get_option('ccg_usage_backfilled') && function_exists('get_field')) {
        $imported = ccg_usage_backfill();
        update_option('ccg_usage_backfilled', array(
            'at'    => current_time('mysql'),
            'count' => $imported,
        ));
    }
}
// admin_init also fires for admin-ajax.php, so the table exists before the first send.
add_action('admin_init', 'ccg_usage_maybe_install');

/**
 * Import historical sends from the attendee repeaters.
 *
 * Only the most recent successful send per attendee row is recoverable (its
 * successfully_sent_on date). Earlier sends, failed attempts and the sending user were
 * never stored, so imported rows carry source 'backfill' and sender_id 0.
 */
function ccg_usage_backfill() {
    global $wpdb;
    $table = ccg_usage_table();
    $count = 0;

    $trainings = get_posts(array(
        'post_type'      => 'training',
        'post_status'    => array('publish', 'draft', 'pending', 'private', 'future', 'trash'),
        'posts_per_page' => -1,
        'fields'         => 'ids',
    ));

    foreach ($trainings as $training_id) {
        $attendees = get_field('attendees', $training_id);
        if (!is_array($attendees)) {
            continue;
        }
        $training = ccg_usage_training_snapshot($training_id);

        foreach ($attendees as $attendee) {
            $sent_on = isset($attendee['successfully_sent_on']) ? (string) $attendee['successfully_sent_on'] : '';
            $ts      = $sent_on !== '' ? strtotime($sent_on) : false;
            if (!$ts) {
                continue;
            }
            $local = gmdate('Y-m-d H:i:s', $ts);

            $wpdb->insert($table, array(
                'created_at'     => $local,
                'created_gmt'    => get_gmt_from_date($local),
                'training_id'    => $training_id,
                'training_title' => $training['title'],
                'training_date'  => $training['date'],
                'org_slug'       => $training['org_slug'],
                'org_name'       => $training['org_name'],
                'sender_id'      => 0,
                'sender_login'   => '',
                'sender_role'    => '',
                'attendee_name'  => isset($attendee['attendee']) ? (string) $attendee['attendee'] : '',
                'attendee_email' => isset($attendee['attendee_email_address']) ? strtolower(trim((string) $attendee['attendee_email_address'])) : '',
                'attendee_hours' => ccg_usage_parse_hours(isset($attendee['attendee_hours']) ? $attendee['attendee_hours'] : ''),
                'status'         => 'sent',
                'is_resend'      => 0,
                'details'        => 'Imported from attendee record (send date only)',
                'source'         => 'backfill',
            ));
            $count++;
        }
    }

    return $count;
}

/* -------------------------------------------------------------------------
 * Logging
 * ---------------------------------------------------------------------- */

function ccg_usage_parse_hours($value) {
    $value = trim((string) $value);
    return is_numeric($value) ? round((float) $value, 2) : null;
}

/**
 * Title, date and organization of a training, captured at send time so reports stay
 * correct if the training is later renamed, re-tagged or deleted.
 */
function ccg_usage_training_snapshot($training_id) {
    $settings = certificate_generator_get_settings();
    $taxonomy = $settings['taxonomy_for_filtering'];

    $title = function_exists('get_field') ? get_field('training_name', $training_id) : '';
    if (empty($title)) {
        $title = get_the_title($training_id);
    }

    $org_slug = '';
    $org_name = '';
    if (taxonomy_exists($taxonomy)) {
        $terms = wp_get_post_terms($training_id, $taxonomy);
        if (!is_wp_error($terms) && !empty($terms)) {
            $org_slug = $terms[0]->slug;
            $org_name = $terms[0]->name;
        }
    }

    return array(
        'title'    => (string) $title,
        'date'     => function_exists('get_field') ? (string) get_field('training_date', $training_id) : '',
        'org_slug' => $org_slug,
        'org_name' => $org_name,
    );
}

/**
 * The sending user's role for reporting: a role that is mapped to an organization in
 * the plugin settings wins (that is the billing-relevant one), else the first role.
 */
function ccg_usage_user_role($user) {
    if (!$user || empty($user->roles)) {
        return '';
    }
    $mappings = certificate_generator_get_role_mappings();
    foreach ($user->roles as $role) {
        if (isset($mappings[$role])) {
            return $role;
        }
    }
    return reset($user->roles);
}

/**
 * Record one certificate send attempt. Never throws or blocks the send flow.
 *
 * @param int    $training_id Training post ID.
 * @param array  $attendee    Attendee repeater row.
 * @param string $status      'sent' or one of the plugin's failure status codes.
 * @param string $details     Error message or note.
 */
function ccg_usage_log_attempt($training_id, $attendee, $status, $details = '') {
    global $wpdb;

    ccg_usage_maybe_install();
    $table = ccg_usage_table();

    $email    = isset($attendee['attendee_email_address']) ? strtolower(trim((string) $attendee['attendee_email_address'])) : '';
    $training = ccg_usage_training_snapshot($training_id);
    $user     = wp_get_current_user();

    // A resend is a successful send to an address that already successfully received
    // this training's certificate.
    $is_resend = 0;
    if ($status === 'sent' && $email !== '') {
        $is_resend = (int) (bool) $wpdb->get_var($wpdb->prepare(
            "SELECT 1 FROM {$table} WHERE training_id = %d AND attendee_email = %s AND status = 'sent' LIMIT 1",
            $training_id,
            $email
        ));
    }

    $ok = $wpdb->insert($table, array(
        'created_at'     => current_time('mysql'),
        'created_gmt'    => current_time('mysql', true),
        'training_id'    => (int) $training_id,
        'training_title' => $training['title'],
        'training_date'  => $training['date'],
        'org_slug'       => $training['org_slug'],
        'org_name'       => $training['org_name'],
        'sender_id'      => (int) $user->ID,
        'sender_login'   => $user->ID ? $user->user_login : '',
        'sender_role'    => ccg_usage_user_role($user),
        'attendee_name'  => isset($attendee['attendee']) ? (string) $attendee['attendee'] : '',
        'attendee_email' => $email,
        'attendee_hours' => ccg_usage_parse_hours(isset($attendee['attendee_hours']) ? $attendee['attendee_hours'] : ''),
        'status'         => (string) $status,
        'is_resend'      => $is_resend,
        'details'        => (string) $details,
        'source'         => 'send',
    ));

    if ($ok === false) {
        error_log('Certificate usage log insert failed: ' . $wpdb->last_error);
    }
}

/* -------------------------------------------------------------------------
 * Report queries
 * ---------------------------------------------------------------------- */

function ccg_usage_valid_date($value) {
    if (!is_string($value) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
        return false;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

/**
 * Read and sanitize report filters from a request array ($_GET).
 */
function ccg_usage_get_filters($source) {
    $today       = current_time('Y-m-d');
    $month_start = current_time('Y-m-01');

    $from = isset($source['from']) ? sanitize_text_field(wp_unslash($source['from'])) : '';
    $to   = isset($source['to']) ? sanitize_text_field(wp_unslash($source['to'])) : '';

    $filters = array(
        'from'        => ccg_usage_valid_date($from) ? $from : $month_start,
        'to'          => ccg_usage_valid_date($to) ? $to : $today,
        'org'         => isset($source['org']) ? sanitize_text_field(wp_unslash($source['org'])) : '',
        'training'    => isset($source['training']) ? absint($source['training']) : 0,
        'sender_role' => isset($source['sender_role']) ? sanitize_key(wp_unslash($source['sender_role'])) : '',
        'sender'      => isset($source['sender']) ? sanitize_text_field(wp_unslash($source['sender'])) : '',
    );

    if ($filters['from'] > $filters['to']) {
        $swap            = $filters['from'];
        $filters['from'] = $filters['to'];
        $filters['to']   = $swap;
    }

    return $filters;
}

/**
 * WHERE clause (with placeholders) and its arguments for a filter set.
 */
function ccg_usage_where($f) {
    $sql  = array('created_at >= %s', 'created_at <= %s');
    $args = array($f['from'] . ' 00:00:00', $f['to'] . ' 23:59:59');

    if ($f['org'] === '__none') {
        $sql[] = "org_slug = ''";
    } elseif ($f['org'] !== '') {
        $sql[]  = 'org_slug = %s';
        $args[] = $f['org'];
    }
    if ($f['training']) {
        $sql[]  = 'training_id = %d';
        $args[] = $f['training'];
    }
    if ($f['sender_role'] !== '') {
        $sql[]  = 'sender_role = %s';
        $args[] = $f['sender_role'];
    }
    if ($f['sender'] !== '') {
        $sql[]  = 'sender_id = %d';
        $args[] = (int) $f['sender'];
    }

    return array('WHERE ' . implode(' AND ', $sql), $args);
}

/**
 * Metric columns shared by the summary and every breakdown, so the numbers always agree.
 * "First-time" sends exclude resends; CE hours count first-time sends only.
 */
function ccg_usage_metric_columns() {
    return "SUM(status = 'sent') AS sent,
        SUM(status = 'sent' AND is_resend = 0) AS first_time,
        SUM(status = 'sent' AND is_resend = 1) AS resends,
        SUM(status <> 'sent') AS failed,
        COUNT(DISTINCT CASE WHEN status = 'sent' THEN attendee_email END) AS recipients,
        COUNT(DISTINCT CASE WHEN status = 'sent' THEN training_id END) AS trainings,
        COALESCE(SUM(CASE WHEN status = 'sent' AND is_resend = 0 THEN attendee_hours END), 0) AS hours";
}

function ccg_usage_summary($f) {
    global $wpdb;
    $table = ccg_usage_table();
    list($where, $args) = ccg_usage_where($f);
    $cols = ccg_usage_metric_columns();

    return $wpdb->get_row($wpdb->prepare("SELECT {$cols} FROM {$table} {$where}", $args), ARRAY_A);
}

/**
 * Breakdown grouped by one dimension.
 *
 * @param string $dimension organization|training|month|sender
 */
function ccg_usage_breakdown($dimension, $f) {
    global $wpdb;
    $table = ccg_usage_table();
    list($where, $args) = ccg_usage_where($f);
    $cols = ccg_usage_metric_columns();

    switch ($dimension) {
        case 'organization':
            $select = "org_slug, MAX(org_name) AS org_name";
            $group  = 'org_slug';
            $order  = 'sent DESC';
            break;
        case 'training':
            $select = "training_id, MAX(training_title) AS training_title, MAX(training_date) AS training_date,
                MAX(org_name) AS org_name, MAX(CASE WHEN status = 'sent' THEN created_at END) AS last_sent";
            $group  = 'training_id';
            $order  = 'last_sent DESC';
            break;
        case 'month':
            // %% because the statement goes through $wpdb->prepare().
            $select = "DATE_FORMAT(created_at, '%%Y-%%m') AS month";
            $group  = 'month';
            $order  = 'month DESC';
            break;
        case 'sender':
            $select = "sender_id, MAX(sender_login) AS sender_login, MAX(sender_role) AS sender_role";
            $group  = 'sender_id';
            $order  = 'sent DESC';
            break;
        default:
            return array();
    }

    return $wpdb->get_results(
        $wpdb->prepare("SELECT {$select}, {$cols} FROM {$table} {$where} GROUP BY {$group} ORDER BY {$order}", $args),
        ARRAY_A
    );
}

function ccg_usage_detail($f, $limit = null, $offset = 0) {
    global $wpdb;
    $table = ccg_usage_table();
    list($where, $args) = ccg_usage_where($f);

    $sql = "SELECT * FROM {$table} {$where} ORDER BY created_at DESC, id DESC";
    if ($limit !== null) {
        $sql   .= ' LIMIT %d OFFSET %d';
        $args[] = (int) $limit;
        $args[] = (int) $offset;
    }
    return $wpdb->get_results($wpdb->prepare($sql, $args), ARRAY_A);
}

function ccg_usage_detail_count($f) {
    global $wpdb;
    $table = ccg_usage_table();
    list($where, $args) = ccg_usage_where($f);
    return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$table} {$where}", $args));
}

/* -------------------------------------------------------------------------
 * Labels
 * ---------------------------------------------------------------------- */

function ccg_usage_status_label($status) {
    $labels = array(
        'sent'                 => 'Sent',
        'invalid_format'       => 'Invalid email format',
        'domain_not_exist'     => 'Domain does not exist',
        'send_failed'          => 'Failed to send',
        'smtp_error'           => 'SMTP connection error',
        'smtp_auth_failed'     => 'SMTP authentication failed',
        'recipient_rejected'   => 'Recipient rejected',
        'mailbox_full'         => 'Mailbox full',
        'spam_rejected'        => 'Spam filter rejection',
        'rate_limited'         => 'Rate limit exceeded',
        'attachment_too_large' => 'Attachment too large',
        'temporary_failure'    => 'Temporary failure',
    );
    return isset($labels[$status]) ? $labels[$status] : ucwords(str_replace('_', ' ', $status));
}

function ccg_usage_role_label($role) {
    if ($role === '') {
        return '—';
    }
    $names = wp_roles()->get_names();
    return isset($names[$role]) ? translate_user_role($names[$role]) : $role;
}

function ccg_usage_sender_label($sender_id, $login) {
    if (!(int) $sender_id) {
        return 'Not recorded (before tracking)';
    }
    $user = get_userdata((int) $sender_id);
    if ($user) {
        return $user->display_name . ' (' . $user->user_login . ')';
    }
    return $login !== '' ? $login . ' (deleted user)' : 'User #' . (int) $sender_id;
}

function ccg_usage_org_label($slug, $name) {
    if ($slug === '') {
        return 'No organization';
    }
    return $name !== '' ? $name : $slug;
}

function ccg_usage_hours($value) {
    $value = (float) $value;
    return rtrim(rtrim(number_format($value, 2, '.', ','), '0'), '.');
}

/* -------------------------------------------------------------------------
 * Admin page
 * ---------------------------------------------------------------------- */

function ccg_usage_add_menu() {
    add_submenu_page(
        'certificate-generator',
        'Usage Reports',
        'Usage Reports',
        'manage_options',
        'certificate-generator-usage',
        'ccg_usage_page'
    );
}
// After the parent menu (priority 10) exists.
add_action('admin_menu', 'ccg_usage_add_menu', 20);

/**
 * Filter dropdown choices, drawn from the log itself so deleted trainings, removed
 * roles and departed users remain selectable for past periods.
 */
function ccg_usage_filter_choices() {
    global $wpdb;
    $table = ccg_usage_table();

    return array(
        'orgs'      => $wpdb->get_results("SELECT org_slug, MAX(org_name) AS org_name FROM {$table} GROUP BY org_slug ORDER BY org_name", ARRAY_A),
        'trainings' => $wpdb->get_results("SELECT training_id, MAX(training_title) AS training_title, MAX(created_at) AS last_at FROM {$table} GROUP BY training_id ORDER BY last_at DESC", ARRAY_A),
        'roles'     => $wpdb->get_col("SELECT DISTINCT sender_role FROM {$table} WHERE sender_role <> '' ORDER BY sender_role"),
        'senders'   => $wpdb->get_results("SELECT sender_id, MAX(sender_login) AS sender_login FROM {$table} GROUP BY sender_id ORDER BY sender_login", ARRAY_A),
        'first'     => $wpdb->get_var("SELECT MIN(created_at) FROM {$table}"),
    );
}

function ccg_usage_page() {
    if (!current_user_can('manage_options')) {
        wp_die('You do not have permission to view this page.');
    }

    ccg_usage_maybe_install();

    $f       = ccg_usage_get_filters($_GET);
    $choices = ccg_usage_filter_choices();
    $summary = ccg_usage_summary($f);
    $paged   = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
    $total   = ccg_usage_detail_count($f);
    $pages   = max(1, (int) ceil($total / CCG_USAGE_PER_PAGE));
    $paged   = min($paged, $pages);
    $detail  = ccg_usage_detail($f, CCG_USAGE_PER_PAGE, ($paged - 1) * CCG_USAGE_PER_PAGE);

    $base_url = admin_url('admin.php?page=certificate-generator-usage');
    $filter_args = array_filter(array(
        'from'        => $f['from'],
        'to'          => $f['to'],
        'org'         => $f['org'],
        'training'    => $f['training'] ? $f['training'] : '',
        'sender_role' => $f['sender_role'],
        'sender'      => $f['sender'],
    ), 'strlen');

    $export_url = function ($type) use ($filter_args) {
        return wp_nonce_url(
            add_query_arg(array_merge($filter_args, array('action' => 'ccg_usage_export', 'type' => $type)), admin_url('admin-post.php')),
            'ccg_usage_export'
        );
    };

    // Date presets.
    $now        = current_time('timestamp');
    $first_date = $choices['first'] ? substr($choices['first'], 0, 10) : current_time('Y-m-d');
    $presets    = array(
        'This month'   => array(gmdate('Y-m-01', $now), gmdate('Y-m-d', $now)),
        'Last month'   => array(gmdate('Y-m-01', strtotime('first day of last month', $now)), gmdate('Y-m-t', strtotime('first day of last month', $now))),
        'This quarter' => array(gmdate('Y', $now) . '-' . sprintf('%02d', (int) (floor((gmdate('n', $now) - 1) / 3) * 3 + 1)) . '-01', gmdate('Y-m-d', $now)),
        'This year'    => array(gmdate('Y-01-01', $now), gmdate('Y-m-d', $now)),
        'Last 12 months' => array(gmdate('Y-m-d', strtotime('-12 months +1 day', $now)), gmdate('Y-m-d', $now)),
        'All time'     => array($first_date, gmdate('Y-m-d', $now)),
    );

    $backfill = get_option('ccg_usage_backfilled');
    $sent     = (int) $summary['sent'];
    $failed   = (int) $summary['failed'];
    $attempts = $sent + $failed;
    ?>
    <div class="wrap ccg-usage">
        <h1>Usage Reports</h1>
        <p class="description">Certificate activity for tracking and billing. Visible to administrators only.</p>

        <form method="get" class="ccg-usage-filters">
            <input type="hidden" name="page" value="certificate-generator-usage">
            <div class="ccg-usage-filter-row">
                <label>From<br><input type="date" name="from" value="<?php echo esc_attr($f['from']); ?>"></label>
                <label>To<br><input type="date" name="to" value="<?php echo esc_attr($f['to']); ?>"></label>
                <label>Organization<br>
                    <select name="org">
                        <option value="">All organizations</option>
                        <?php foreach ($choices['orgs'] as $o) :
                            $val = $o['org_slug'] === '' ? '__none' : $o['org_slug']; ?>
                            <option value="<?php echo esc_attr($val); ?>" <?php selected($f['org'], $val); ?>><?php echo esc_html(ccg_usage_org_label($o['org_slug'], $o['org_name'])); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Sender role<br>
                    <select name="sender_role">
                        <option value="">All roles</option>
                        <?php foreach ($choices['roles'] as $r) : ?>
                            <option value="<?php echo esc_attr($r); ?>" <?php selected($f['sender_role'], $r); ?>><?php echo esc_html(ccg_usage_role_label($r)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Sent by<br>
                    <select name="sender">
                        <option value="">All users</option>
                        <?php foreach ($choices['senders'] as $s) : ?>
                            <option value="<?php echo esc_attr($s['sender_id']); ?>" <?php selected($f['sender'], (string) $s['sender_id']); ?>><?php echo esc_html(ccg_usage_sender_label($s['sender_id'], $s['sender_login'])); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Training<br>
                    <select name="training" class="ccg-usage-training">
                        <option value="">All trainings</option>
                        <?php foreach ($choices['trainings'] as $t) : ?>
                            <option value="<?php echo esc_attr($t['training_id']); ?>" <?php selected($f['training'], (int) $t['training_id']); ?>><?php echo esc_html(($t['training_title'] !== '' ? $t['training_title'] : '(untitled)') . ' — #' . $t['training_id']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <div class="ccg-usage-filter-actions">
                    <button type="submit" class="button button-primary">Apply</button>
                    <a class="button" href="<?php echo esc_url($base_url); ?>">Reset</a>
                </div>
            </div>
            <p class="ccg-usage-presets">Quick ranges:
                <?php foreach ($presets as $label => $range) :
                    $url = add_query_arg(array_merge($filter_args, array('from' => $range[0], 'to' => $range[1])), $base_url); ?>
                    <a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a>
                <?php endforeach; ?>
            </p>
        </form>

        <p class="ccg-usage-period">
            Showing <strong><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($f['from']))); ?></strong>
            to <strong><?php echo esc_html(date_i18n(get_option('date_format'), strtotime($f['to']))); ?></strong>, by date sent.
            &nbsp;Export:
            <a href="<?php echo esc_url($export_url('training')); ?>">by training (CSV)</a> ·
            <a href="<?php echo esc_url($export_url('organization')); ?>">by organization (CSV)</a> ·
            <a href="<?php echo esc_url($export_url('detail')); ?>">every send (CSV)</a>
        </p>

        <div class="ccg-usage-cards">
            <?php
            $cards = array(
                array('Certificates sent', number_format_i18n($sent), 'All successful sends, including resends'),
                array('First-time certificates', number_format_i18n((int) $summary['first_time']), 'Excludes resends to the same person for the same training'),
                array('Resends', number_format_i18n((int) $summary['resends']), 'Repeat sends to someone who already received it'),
                array('Unique recipients', number_format_i18n((int) $summary['recipients']), 'Distinct email addresses that received a certificate'),
                array('Trainings', number_format_i18n((int) $summary['trainings']), 'Trainings with at least one certificate sent'),
                array('CE hours certified', ccg_usage_hours($summary['hours']), 'Sum of attendee hours on first-time certificates'),
                array('Failed / skipped', number_format_i18n($failed), 'Invalid addresses and delivery errors (not sent)'),
                array('Success rate', $attempts ? round($sent / $attempts * 100, 1) . '%' : '—', 'Successful sends out of all attempts'),
            );
            foreach ($cards as $c) : ?>
                <div class="ccg-usage-card">
                    <div class="ccg-usage-card-value"><?php echo esc_html($c[1]); ?></div>
                    <div class="ccg-usage-card-label"><?php echo esc_html($c[0]); ?></div>
                    <div class="ccg-usage-card-help"><?php echo esc_html($c[2]); ?></div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php
        ccg_usage_render_breakdown('By organization', 'organization', ccg_usage_breakdown('organization', $f), $filter_args, $base_url);
        ccg_usage_render_breakdown('By training', 'training', ccg_usage_breakdown('training', $f), $filter_args, $base_url);
        ccg_usage_render_breakdown('By month', 'month', ccg_usage_breakdown('month', $f), $filter_args, $base_url);
        ccg_usage_render_breakdown('By sender', 'sender', ccg_usage_breakdown('sender', $f), $filter_args, $base_url);
        ?>

        <h2>Send log <span class="count">(<?php echo esc_html(number_format_i18n($total)); ?>)</span></h2>
        <?php if ($detail) : ?>
            <table class="widefat striped ccg-usage-table">
                <thead><tr>
                    <th>Date sent</th><th>Training</th><th>Organization</th><th>Attendee</th><th>Email</th>
                    <th class="num">Hours</th><th>Result</th><th>Sent by</th><th>Role</th>
                </tr></thead>
                <tbody>
                <?php foreach ($detail as $row) : ?>
                    <tr>
                        <td><?php echo esc_html(date_i18n(get_option('date_format') . ' ' . get_option('time_format'), strtotime($row['created_at']))); ?></td>
                        <td><?php echo esc_html($row['training_title']); ?></td>
                        <td><?php echo esc_html(ccg_usage_org_label($row['org_slug'], $row['org_name'])); ?></td>
                        <td><?php echo esc_html($row['attendee_name']); ?></td>
                        <td><?php echo esc_html($row['attendee_email']); ?></td>
                        <td class="num"><?php echo $row['attendee_hours'] !== null ? esc_html(ccg_usage_hours($row['attendee_hours'])) : '—'; ?></td>
                        <td>
                            <span class="ccg-usage-status ccg-usage-status-<?php echo $row['status'] === 'sent' ? 'ok' : 'bad'; ?>"><?php echo esc_html(ccg_usage_status_label($row['status'])); ?></span>
                            <?php if ((int) $row['is_resend']) : ?><span class="ccg-usage-tag">resend</span><?php endif; ?>
                            <?php if ($row['source'] === 'backfill') : ?><span class="ccg-usage-tag" title="Imported from the attendee record when tracking began">imported</span><?php endif; ?>
                            <?php if ($row['status'] !== 'sent' && $row['details'] !== '') : ?><div class="ccg-usage-details"><?php echo esc_html($row['details']); ?></div><?php endif; ?>
                        </td>
                        <td><?php echo esc_html(ccg_usage_sender_label($row['sender_id'], $row['sender_login'])); ?></td>
                        <td><?php echo esc_html(ccg_usage_role_label($row['sender_role'])); ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($pages > 1) : ?>
                <div class="tablenav"><div class="tablenav-pages">
                    <?php echo paginate_links(array(
                        'base'    => add_query_arg('paged', '%#%', add_query_arg($filter_args, $base_url)),
                        'format'  => '',
                        'current' => $paged,
                        'total'   => $pages,
                    )); ?>
                </div></div>
            <?php endif; ?>
        <?php else : ?>
            <p>No certificate activity in this period.</p>
        <?php endif; ?>

        <?php if (is_array($backfill)) : ?>
            <p class="description ccg-usage-note">
                Tracking began <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($backfill['at']))); ?>.
                <?php echo esc_html(number_format_i18n((int) $backfill['count'])); ?> earlier sends were imported from attendee records, marked <em>imported</em>.
                For those, only each attendee's most recent successful send is known: earlier resends, failed attempts and the sending user were not recorded before tracking began.
            </p>
        <?php endif; ?>
    </div>

    <style>
        .ccg-usage-filter-row { display: flex; flex-wrap: wrap; gap: 12px; align-items: flex-end; margin-top: 12px; }
        .ccg-usage-filter-row label { font-weight: 600; }
        .ccg-usage-filter-row select, .ccg-usage-filter-row input { font-weight: normal; margin-top: 4px; }
        .ccg-usage-training { max-width: 320px; }
        .ccg-usage-presets a { margin-right: 10px; }
        .ccg-usage-period { margin-top: 4px; }
        .ccg-usage-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 12px; margin: 16px 0 24px; }
        .ccg-usage-card { background: #fff; border: 1px solid #c3c4c7; border-radius: 4px; padding: 14px 16px; }
        .ccg-usage-card-value { font-size: 26px; font-weight: 600; line-height: 1.2; }
        .ccg-usage-card-label { font-weight: 600; margin-top: 4px; }
        .ccg-usage-card-help { color: #646970; font-size: 12px; margin-top: 4px; }
        .ccg-usage h2 { margin-top: 28px; }
        .ccg-usage-table th.num, .ccg-usage-table td.num { text-align: right; }
        .ccg-usage-status-ok { color: #00712e; }
        .ccg-usage-status-bad { color: #b32d2e; }
        .ccg-usage-tag { display: inline-block; font-size: 11px; background: #f0f0f1; border-radius: 3px; padding: 0 5px; margin-left: 4px; }
        .ccg-usage-details { color: #646970; font-size: 12px; }
        .ccg-usage-note { margin-top: 24px; max-width: 900px; }
    </style>
    <?php
}

/**
 * Render one breakdown table. Row labels link to the same report narrowed to that row.
 */
function ccg_usage_render_breakdown($title, $dimension, $rows, $filter_args, $base_url) {
    echo '<h2>' . esc_html($title) . '</h2>';
    if (!$rows) {
        echo '<p>No certificate activity in this period.</p>';
        return;
    }

    $first_col = array(
        'organization' => 'Organization',
        'training'     => 'Training',
        'month'        => 'Month',
        'sender'       => 'Sent by',
    );
    ?>
    <table class="widefat striped ccg-usage-table">
        <thead><tr>
            <th><?php echo esc_html($first_col[$dimension]); ?></th>
            <?php if ($dimension === 'training') : ?><th>Training date</th><th>Organization</th><?php endif; ?>
            <?php if ($dimension === 'sender') : ?><th>Role</th><?php endif; ?>
            <th class="num">Sent</th><th class="num">First-time</th><th class="num">Resends</th>
            <th class="num">Recipients</th><th class="num">CE hours</th><th class="num">Failed</th>
            <?php if ($dimension === 'training') : ?><th>Last sent</th><?php endif; ?>
        </tr></thead>
        <tbody>
        <?php foreach ($rows as $r) :
            switch ($dimension) {
                case 'organization':
                    $label = ccg_usage_org_label($r['org_slug'], $r['org_name']);
                    $url   = add_query_arg(array_merge($filter_args, array('org' => $r['org_slug'] === '' ? '__none' : $r['org_slug'])), $base_url);
                    break;
                case 'training':
                    $label = $r['training_title'] !== '' ? $r['training_title'] : '(untitled #' . $r['training_id'] . ')';
                    $url   = add_query_arg(array_merge($filter_args, array('training' => $r['training_id'])), $base_url);
                    break;
                case 'month':
                    $label = date_i18n('F Y', strtotime($r['month'] . '-01'));
                    $url   = add_query_arg(array_merge($filter_args, array('from' => $r['month'] . '-01', 'to' => gmdate('Y-m-t', strtotime($r['month'] . '-01')))), $base_url);
                    break;
                default:
                    $label = ccg_usage_sender_label($r['sender_id'], $r['sender_login']);
                    $url   = add_query_arg(array_merge($filter_args, array('sender' => $r['sender_id'])), $base_url);
            }
            ?>
            <tr>
                <td><a href="<?php echo esc_url($url); ?>"><?php echo esc_html($label); ?></a></td>
                <?php if ($dimension === 'training') : ?>
                    <td><?php echo esc_html($r['training_date']); ?></td>
                    <td><?php echo esc_html($r['org_name'] !== '' ? $r['org_name'] : 'No organization'); ?></td>
                <?php endif; ?>
                <?php if ($dimension === 'sender') : ?><td><?php echo esc_html(ccg_usage_role_label($r['sender_role'])); ?></td><?php endif; ?>
                <td class="num"><?php echo esc_html(number_format_i18n((int) $r['sent'])); ?></td>
                <td class="num"><?php echo esc_html(number_format_i18n((int) $r['first_time'])); ?></td>
                <td class="num"><?php echo esc_html(number_format_i18n((int) $r['resends'])); ?></td>
                <td class="num"><?php echo esc_html(number_format_i18n((int) $r['recipients'])); ?></td>
                <td class="num"><?php echo esc_html(ccg_usage_hours($r['hours'])); ?></td>
                <td class="num"><?php echo esc_html(number_format_i18n((int) $r['failed'])); ?></td>
                <?php if ($dimension === 'training') : ?>
                    <td><?php echo $r['last_sent'] ? esc_html(date_i18n(get_option('date_format'), strtotime($r['last_sent']))) : '—'; ?></td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php
}

/* -------------------------------------------------------------------------
 * CSV export
 * ---------------------------------------------------------------------- */

/**
 * Neutralize spreadsheet formula injection: attendee names and emails come from
 * uploaded CSVs, so a cell starting with = + - @ must not be evaluated by Excel.
 */
function ccg_usage_csv_cell($value) {
    $value = (string) $value;
    if ($value !== '' && in_array($value[0], array('=', '+', '-', '@', "\t", "\r"), true)) {
        $value = "'" . $value;
    }
    return $value;
}

function ccg_usage_export() {
    if (!current_user_can('manage_options')) {
        wp_die('You do not have permission to export this report.', 403);
    }
    check_admin_referer('ccg_usage_export');

    ccg_usage_maybe_install();
    $f    = ccg_usage_get_filters($_GET);
    $type = isset($_GET['type']) ? sanitize_key($_GET['type']) : 'detail';

    $metric_headers = array('Sent', 'First-time', 'Resends', 'Recipients', 'CE hours', 'Failed');
    $metrics        = function ($r) {
        return array((int) $r['sent'], (int) $r['first_time'], (int) $r['resends'], (int) $r['recipients'], ccg_usage_hours($r['hours']), (int) $r['failed']);
    };

    if ($type === 'training') {
        $headers = array_merge(array('Training ID', 'Training', 'Training date', 'Organization'), $metric_headers, array('Last sent'));
        $rows    = array();
        foreach (ccg_usage_breakdown('training', $f) as $r) {
            $rows[] = array_merge(array($r['training_id'], $r['training_title'], $r['training_date'], $r['org_name']), $metrics($r), array($r['last_sent']));
        }
    } elseif ($type === 'organization') {
        $headers = array_merge(array('Organization'), $metric_headers);
        $rows    = array();
        foreach (ccg_usage_breakdown('organization', $f) as $r) {
            $rows[] = array_merge(array(ccg_usage_org_label($r['org_slug'], $r['org_name'])), $metrics($r));
        }
    } else {
        $type    = 'detail';
        $headers = array('Date sent', 'Training ID', 'Training', 'Training date', 'Organization', 'Attendee', 'Email', 'Hours', 'Result', 'Resend', 'Sent by', 'Sender role', 'Source', 'Details');
        $rows    = array();
        foreach (ccg_usage_detail($f) as $r) {
            $rows[] = array(
                $r['created_at'], $r['training_id'], $r['training_title'], $r['training_date'],
                ccg_usage_org_label($r['org_slug'], $r['org_name']), $r['attendee_name'], $r['attendee_email'],
                $r['attendee_hours'] !== null ? ccg_usage_hours($r['attendee_hours']) : '',
                ccg_usage_status_label($r['status']), (int) $r['is_resend'] ? 'yes' : 'no',
                ccg_usage_sender_label($r['sender_id'], $r['sender_login']), ccg_usage_role_label($r['sender_role']),
                $r['source'] === 'backfill' ? 'imported' : 'logged', $r['details'],
            );
        }
    }

    $filename = sprintf('certificate-usage-%s-%s-to-%s.csv', $type, $f['from'], $f['to']);
    nocache_headers();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel reads accented names correctly.
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, array_map('ccg_usage_csv_cell', $row));
    }
    fclose($out);
    exit;
}
add_action('admin_post_ccg_usage_export', 'ccg_usage_export');
