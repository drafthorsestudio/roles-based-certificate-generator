<?php
/*
Plugin Name: Course Certificate Generator
Plugin URI: https://kcwebprogrammers.com/plugins/
Description: Generate and email course completion certificates for custom post type "training".
Version: 1.9.0
Author: KC Web Programmers
Author URI: https://kcwebprogrammers.com/
License: GPL2
*/

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Usage tracking log and the admin-only Usage Reports page.
require_once plugin_dir_path(__FILE__) . 'includes/usage-reports.php';

function log_memory_usage($location) {
    $memory_usage = memory_get_usage(true);
    $memory_peak = memory_get_peak_usage(true);
    error_log("Memory at {$location}: Current=" . size_format($memory_usage) . ", Peak=" . size_format($memory_peak));
}

// Get plugin settings with defaults
function certificate_generator_get_settings() {
    $defaults = array(
        'role_group_mappings' => array(),
        'taxonomy_for_filtering' => 'group',
        'enable_network_filtering' => true,
        'email_sender_name' => '',
        'email_sender_email' => get_option('admin_email'),
    
        'default_email_message' => "Hello {attendee_name}\nThank you for participating in {course_name}, hosted by the {course_administrator}.\nAttached is your certificate, awarded for attending the training.\nPlease keep this certificate for your records.\nIf you have any questions or require additional support, feel free to reach out to us.",
    );
    $settings = get_option('certificate_generator_settings', $defaults);
    
    // Ensure defaults are set if option exists but is missing keys
    return wp_parse_args($settings, $defaults);
}

// Get role to group mappings
function certificate_generator_get_role_mappings() {
    $settings = certificate_generator_get_settings();
    return $settings['role_group_mappings'];
}

// ACF Filter: Populate default email message from site settings
add_filter('acf/load_value/name=certificate_email_message', 'populate_default_email_message', 10, 3);

function populate_default_email_message($value, $post_id, $field) {
    // Only populate if the field is empty (no custom message set yet)
    if (empty($value) || $value === false) {
        $settings = certificate_generator_get_settings();
        $value = $settings['default_email_message'];
    }
    
    return $value;
}

// Include FPDF library
function course_certificate_include_fpdf() {
    require_once plugin_dir_path(__FILE__) . 'includes/fpdf.php';
}
add_action('plugins_loaded', 'course_certificate_include_fpdf');

// Helper function to convert UTF-8 text to FPDF-compatible encoding
// FPDF uses ISO-8859-1 (Latin-1) which supports most European diacritics
function fpdf_encode_text($text) {
    if (empty($text)) {
        return $text;
    }
    
    // Convert from UTF-8 to ISO-8859-1 (supports French, Spanish, Portuguese, etc. diacritics)
    // Use transliteration for characters that don't exist in ISO-8859-1
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
}

// Generate PDF certificate
function generate_course_certificate($name, $course_name, $course_id, $attendee_hours = '', $attendee_credentials = '', $attendee_ches = '') {

    log_memory_usage('start_certificate_generation');

    // Clear any existing FPDF instances
    if (isset($pdf)) {
        unset($pdf);
    }
    
    // Force garbage collection before creating PDF
    if (function_exists('gc_collect_cycles')) {
        gc_collect_cycles();
    }

	//get fields
	$course_name = str_replace("&#8217;", "'", $course_name);
    
    // Decode HTML entities in name (handles &amp;, &quot;, etc.)
    $name = html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    
    // Decode HTML entities in credentials for display
    if (!empty($attendee_credentials)) {
        $attendee_credentials = html_entity_decode($attendee_credentials, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
    
    // Create a safe version of the name for file paths (remove problematic characters)
    $safe_name = sanitize_file_name($name); // WordPress function - removes /, \, and other filesystem-unsafe chars
    
    // Page dimensions and margins
    $page_width = 279.4;  // Letter size in landscape (11" = 279.4mm)
    $page_height = 215.9; // Letter size in landscape (8.5" = 215.9mm)
    $left_margin = 15;
    $right_margin = 15;
    
    // Text width and centering calculations
    $available_width = $page_width - $left_margin - $right_margin; // 249.4mm
	$text_limit = 239.4;  // Slightly narrower than available width for safety
    $centered_x = ($page_width - $text_limit) / 2; // 20mm - centers the text block

    $certificate_misc_text = get_field('certificate_misc_text', $course_id);
    $training_date = get_field('training_date', $course_id); // February 8, 2025
    $date_object = DateTime::createFromFormat('F j, Y', $training_date);
    if ($date_object) {
        $formatted_date = $date_object->format('Ymd');  // Format as "20250208"
    } else {
        $formatted_date = '';
    }

    // Get certificate Y positions
    $name_position = get_field('certificate_name_position', $course_id) ?: 105; // Default if not set
    $course_position = get_field('certificate_course_position', $course_id) ?: 128; // Default if not set
    $date_position = get_field('certificate_date_position', $course_id) ?: 138; // Default if not set

    $credentials_position = get_field('certificate_credentials_position', $course_id) ?: 146; // DEPRECATED: Credentials now shown inline with name
    $ches_position = get_field('certificate_ches_position', $course_id) ?: 153; // Default if not set
    $hours_position = get_field('certificate_hours_position', $course_id) ?: 160; // Default if not set
    $misc_text_position = get_field('certificate_misc_text_position', $course_id) ?: 180; // Default if not set
    
    // Get customizable hours field prefix (default to "CE Hours" if not set)
    $hours_field_prefix = get_field('hours_field_prefix', $course_id);
    if (empty($hours_field_prefix)) {
        $hours_field_prefix = 'Hours'; // Default value
    }
    
    $certificate_background = get_field('certificate_background', $course_id);

    course_certificate_include_fpdf();
    
    $pdf = new FPDF('L', 'mm', 'Letter');
	$pdf->SetLeftMargin($left_margin);
	$pdf->SetRightMargin($right_margin);
    $pdf->AddPage();

    // FIXED: Better background image handling
    if (!empty($certificate_background)) {
        // Handle both URL and local path formats
        if (is_array($certificate_background)) {
            // ACF returns array format
            $image_url = $certificate_background['url'];
            $image_path = isset($certificate_background['path']) ? $certificate_background['path'] : '';
        } else {
            // ACF returns URL string
            $image_url = $certificate_background;
            $image_path = '';
        }
        
        // Try local path first (faster), then URL
        if (!empty($image_path) && file_exists($image_path) && is_readable($image_path)) {
            $pdf->Image($image_path, 0, 0, $page_width, $page_height);
            error_log('Certificate background added from local path: ' . $image_path);
        } elseif (!empty($image_url)) {
            // Convert URL to local path if it's a WordPress upload
            $upload_dir = wp_upload_dir();
            $local_path = str_replace($upload_dir['baseurl'], $upload_dir['basedir'], $image_url);
            
            if (file_exists($local_path) && is_readable($local_path)) {
                $pdf->Image($local_path, 0, 0, $page_width, $page_height);
                error_log('Certificate background added from converted URL path: ' . $local_path);
            } else {
                // Fallback to URL (requires allow_url_fopen)
                if (ini_get('allow_url_fopen')) {
                    $pdf->Image($image_url, 0, 0, $page_width, $page_height);
                    error_log('Certificate background added from URL: ' . $image_url);
                } else {
                    error_log('Certificate background image not accessible and allow_url_fopen disabled: ' . $image_url);
                }
            }
        } else {
            error_log('Certificate background field is empty or invalid');
        }
    }

    $pdf->SetFont('Arial', 'B', 24);
    $pdf->SetXY(0, $name_position);
    // Include credentials with name if present (e.g., "John Smith, Ph.D.")
    $name_with_credentials = $name;
    if (!empty($attendee_credentials)) {
        $name_with_credentials .= ', ' . $attendee_credentials;
    }
    // Convert to FPDF-compatible encoding (handles diacritics)
    $pdf->Cell($page_width, 0, fpdf_encode_text($name_with_credentials), 0, 1, 'C');

    $pdf->SetFont('Arial', '', 16);
    // Use calculated centered X position for proper MultiCell centering
    $pdf->SetXY($centered_x, $course_position);
    $pdf->MultiCell($text_limit, 6, !empty($course_name) ? fpdf_encode_text($course_name) : "", 0, 'C', false);

    $pdf->SetXY(0, $ches_position);
    $pdf->SetFont('Arial', '', 16);
    $pdf->Cell($page_width, 0, !empty($attendee_ches) ? fpdf_encode_text("CHES #: ".$attendee_ches) : "", 0, 1, 'C');

    $pdf->SetXY(0, $hours_position);
    $pdf->SetFont('Arial', '', 16);
    $pdf->Cell($page_width, 0, !empty($attendee_hours) ? fpdf_encode_text($hours_field_prefix.": ".$attendee_hours) : "", 0, 1, 'C');

    $pdf->SetXY($centered_x, $misc_text_position);
    $pdf->SetFont('Arial', '', 12);
    $pdf->MultiCell($text_limit, 5, !empty($certificate_misc_text) ? fpdf_encode_text($certificate_misc_text) : "", 0, 'C', false);

    $pdf->SetXY(0, $date_position);
    $pdf->SetFont('Arial', '', 16);
    $pdf->Cell($page_width, 0, fpdf_encode_text($training_date), 0, 1, 'C');

    
    // Get the post publish date to determine the correct upload directory
    $post = get_post($course_id);
    $post_date = $post->post_date;
    
    // Get upload directory for the specific post publish date
    $upload_dir = wp_upload_dir($post_date);
    
    // Find and delete any existing certificate files for this person to avoid duplicates.
    // Use $safe_name for file path (removes problematic characters like /)
    $search_pattern = $upload_dir['path'] . "/certificate_".$formatted_date."__".$safe_name."_".$course_id.".pdf";
    $existing_files = glob($search_pattern);
    
    if (is_array($existing_files)) {
        foreach ($existing_files as $file) {
            unlink($file);
        }
    }
    
    // Define the new file path and create the certificate.
    // Use $safe_name for file path, but $name (with diacritics) on the actual certificate
    $file_path = $upload_dir['path'] . "/certificate_".$formatted_date."__".$safe_name."_".$course_id.".pdf";

    $pluginlog = plugin_dir_path(__FILE__).'debug.log';
    $message = '$file_path: ' . $file_path . PHP_EOL;
    error_log($message, 3, $pluginlog);

    $pdf->Output('F', $file_path);

    // Explicitly clean up
    unset($pdf);
    if (function_exists('gc_collect_cycles')) {
        gc_collect_cycles();
    }

    log_memory_usage('end_certificate_generation');

    return $file_path;

}

// Send the certificate via email
function send_certificate_email($name, $email, $course_name, $course_id, $course_center, $attendee_hours = '', $attendee_credentials = '', $attendee_ches = '') {

    $pdf_path = generate_course_certificate($name, $course_name, $course_id, $attendee_hours, $attendee_credentials, $attendee_ches);

    // Get email subject from ACF field, fallback to default if not set
    $subject = get_field('email_subject', $course_id);
    if (empty($subject)) {
        $subject = 'Your Course Completion Certificate';
    }
	
    // Get custom email message from training, or use site default
    $custom_message = get_field('certificate_email_message', $course_id);
    
    if (!empty($custom_message)) {
        // Use training-specific message
        $message = $custom_message;
    } else {
        // Use site-wide default message from settings
        $settings = certificate_generator_get_settings();
        $message = $settings['default_email_message'];
    }
    
    // Replace placeholders in message
    $message = str_replace('{course_name}', $course_name, $message);
    $message = str_replace('{course_administrator}', $course_center, $message);
    $message = str_replace('{attendee_name}', $name, $message);
    
    // NOTE: nl2br() is intentionally omitted here. The certificate_email_message
    // field is a WYSIWYG editor that already outputs HTML (<br>/<p> tags).
    // Calling nl2br() on HTML doubles up line breaks. The plain-text default
    // fallback message uses \n which email clients handle adequately in HTML mode.

    // Set up headers
    $headers = array('Content-Type: text/html; charset=UTF-8');
    
    // Add Reply-To if specified (use the exact field name you specified)
    $reply_to = get_field('certificate_reply-to_email_address', $course_id);
    if (!empty($reply_to) && filter_var($reply_to, FILTER_VALIDATE_EMAIL)) {
        $headers[] = 'Reply-To: ' . $reply_to;
        error_log("Setting Reply-To header: " . $reply_to);
    }
    
    $attachments = array($pdf_path);

    error_log("Attempting to send email to: " . $email . " with subject: " . $subject);
    
    // Get sender info from settings
    $settings = certificate_generator_get_settings();
    $sender_name  = !empty($settings['email_sender_name'])  ? $settings['email_sender_name']  : get_bloginfo('name');
    $sender_email = !empty($settings['email_sender_email']) ? $settings['email_sender_email'] : get_option('admin_email');

    // Pass the From address directly in the headers array.
    // This is the correct wp_mail() approach and is fully compatible with
    // SMTP plugins such as Post SMTP / WP Mail SMTP — they read this header
    // and forward it to SendGrid without conflict.
    // IMPORTANT: Do NOT use add_filter('wp_mail_from') here — those filters
    // are not removed cleanly between batch sends and can strip the From
    // address that Post SMTP has configured, causing SendGrid to silently
    // drop messages that appear "sent" on the WordPress side.
    $headers[] = 'From: ' . $sender_name . ' <' . $sender_email . '>';

    // Reset PHPMailer errors before sending
    global $phpmailer;
    if (isset($phpmailer)) {
        $phpmailer->clearAllRecipients();
        $phpmailer->clearAttachments();
    }

    // Capture any PHP errors during wp_mail
    $mail_errors = array();
    set_error_handler(function($errno, $errstr) use (&$mail_errors) {
        $mail_errors[] = $errstr;
    });

    $result = wp_mail($email, $subject, $message, $headers, $attachments);

    restore_error_handler();
    
    // Check for SMTP or PHPMailer errors even if result is true
    $has_errors = false;
    $error_details = '';
    
    if (isset($phpmailer) && is_object($phpmailer)) {
        if (!empty($phpmailer->ErrorInfo)) {
            $has_errors = true;
            $error_details = $phpmailer->ErrorInfo;
            error_log("PHPMailer error for {$email}: " . $error_details);
        }
    }
    
    if (!empty($mail_errors)) {
        $has_errors = true;
        $error_details .= (!empty($error_details) ? '; ' : '') . implode('; ', $mail_errors);
        error_log("PHP mail errors for {$email}: " . implode('; ', $mail_errors));
    }

    if ($result && !$has_errors) {
        error_log("Successfully sent certificate to: " . $email);
    } else {
        error_log("Failed to send certificate to: " . $email . ($error_details ? " - " . $error_details : ""));
        $result = false; // Override result if we detected errors
    }
    
    // NOTE: PDF files are kept permanently on server for user retrieval
    // The generate_course_certificate() function handles duplicate cleanup
    // Memory management during batch processing is handled by:
    //   - Garbage collection after each PDF generation
    //   - PHP memory limit increases
    //   - Processing one certificate at a time via AJAX

    return $result;
}

function add_certificate_capabilities() {
    $roles = ['administrator', 'editor'];
    
    foreach ($roles as $role_name) {
        $role = get_role($role_name);
        if ($role) {
            $role->add_cap('manage_certificates');
        }
    }
}
add_action('init', 'add_certificate_capabilities');

// Admin interface
function add_certificate_generator_admin_page() {
    add_menu_page(
        'Certificate Generator',
        'Certificate Generator', 
        'manage_certificates',
        'certificate-generator',
        'certificate_generator_admin_page_content',
        'dashicons-awards',
        23
    );
    
    // Add Settings submenu (admin only)
    add_submenu_page(
        'certificate-generator',
        'Settings',
        'Settings',
        'manage_options',
        'certificate-generator-settings',
        'certificate_generator_settings_page_content'
    );
    
    // Add Email Settings submenu (accessible to role-based users)
    add_submenu_page(
        'certificate-generator',
        'Email Settings',
        'Email Settings',
        'manage_certificates',
        'certificate-generator-email-settings',
        'certificate_generator_email_settings_page_content'
    );
}
add_action('admin_menu', 'add_certificate_generator_admin_page');

function certificate_generator_admin_page_content() {
    ?>
    <script>
    var certGenNonce = '<?php echo wp_create_nonce('cert_gen_ajax'); ?>';
    </script>
    <div class="wrap">
        <h1>Course Certificate Manager</h1>
        
        <div class="card" style="max-width: 800px; margin-bottom: 20px; padding: 20px;">
            <div class="course-selection">
                <label for="course_id"><strong>Select Training Course:</strong></label>
                <select name="course_id" id="course_id" required style="margin: 10px 0; display: block; min-width: 300px;">
                    <option value="">-- Select a Training Course --</option>
                    <?php
                    $current_user_groups = get_current_user_attc_groups();
                    $settings = certificate_generator_get_settings();
                    $taxonomy = $settings['taxonomy_for_filtering'];

                    $args = array(
                        'post_type'      => 'training',
                        'posts_per_page' => -1,
                        'meta_key'       => 'training_date',
                        'orderby'        => 'meta_value',
                        'order'          => 'DESC',
                        'meta_type'      => 'DATE',
                    );

                    if (!empty($current_user_groups) && $settings['enable_network_filtering']) {
                        $term_ids = [];
                        foreach ($current_user_groups as $slug) {
                            $term = get_term_by('slug', $slug, $taxonomy);
                            if ($term) {
                                $term_ids[] = $term->term_id;
                            }
                        }

                        if (!empty($term_ids)) {
                            $args['tax_query'] = array(
                                array(
                                    'taxonomy' => $taxonomy,
                                    'field'    => 'term_id',
                                    'terms'    => $term_ids,
                                    'operator' => 'IN',
                                ),
                            );
                        } else {
                            // If user has groups but no matching terms found, show no trainings.
                            $args['post__in'] = array(0);
                        }
                    }

                    $trainings = get_posts($args);

                    foreach ($trainings as $training) {
                        $training_date = get_field('training_date', $training->ID);
                        $attendees = get_field('attendees', $training->ID);
                        $misc_text = get_field('certificate_misc_text', $training->ID);
                        $attendee_count = is_array($attendees) ? count($attendees) : 0;
                        
                        $option_text = sprintf(
                            '%s (%s) - %d Attendees',
                            $training->post_title,
                            $training_date,
                            $attendee_count
                        );
                        ?>
                        <option value="<?php echo esc_attr($training->ID); ?>">
                            <?php echo esc_html($option_text); ?>
                        </option>
                        <?php
                    }
                    ?>
                </select>
                <?php

                if (isset($_GET['debug']) && $_GET['debug'] == '1') {
                    echo 'Current user roles/groups: ';
                    foreach ( $current_user_groups as $item ) {
                        echo $item . ', ';
                    }
                    $user = wp_get_current_user();
                    echo '<p>Has manage_certificates role: ' . (current_user_can('manage_certificates') ? 'YES' : 'NO') . '</p>';
                }
                ?>
            </div>

            <!-- Upload Section -->
            <div class="upload-section" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
                <h3>Upload Attendees</h3>
                <p>Upload a CSV file with attendee information. The CSV should contain these columns: "attendee, attendee_hours, attendee_email_address, attendee_credentials, attendee_ches". <a href="<?php echo plugin_dir_url(__FILE__) . 'sample.csv'; ?>">Download sample.csv</a>. Uploading a CSV will replace any existing attendee rows.</p>
                <form id="upload-attendees-form" method="post" enctype="multipart/form-data">
                    <input type="file" name="attendees_csv" id="attendees_csv" accept=".csv" required style="margin-bottom: 10px; display: block;">
                    <button type="button" id="upload-attendees-btn" class="button button-secondary">Upload Attendees</button>
                </form>
                <div id="upload-progress" style="margin-top: 10px; display: none;">
                    <p id="upload-message"></p>
                </div>
            </div>

            <!-- Certificate Generation Section -->
            <div class="generate-section" style="margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
                <h3>Generate Certificates</h3>
                <p>Select 'All' or a specific attendee to generate and email certificates.</p>
                
                <div class="notice notice-info" style="margin: 15px 0; padding: 10px;">
                    <p><strong>📧 Email Delivery Note:</strong> The plugin validates email format and domain existence before sending. However, some invalid emails (like non-existent mailboxes on valid domains) may still show as "successful" because they're accepted by the mail server.</p>
                    <p>To verify actual delivery and see bounce details, check <strong>Post SMTP → Email Log</strong> for complete delivery status.</p>
                </div>
                
                <!-- Status Filter -->
                <div class="status-filter" style="margin-bottom: 15px; padding: 15px; background: #f9f9f9; border: 1px solid #ddd; border-radius: 4px;">
                    <label for="status_filter"><strong>Filter by Certificate Status:</strong></label>
                    <select name="status_filter" id="status_filter" style="margin: 10px 0; display: block; min-width: 300px;">
                        <option value="all">All Attendees</option>
                        <option value="pending">Pending (Not Sent Yet)</option>
                        <option value="sent">Sent Successfully</option>
                        <option value="no_sent_date">No Sent On Date</option>
                        <option value="failed">Failed (All Types)</option>
                        <option value="invalid_format">Invalid Email Format</option>
                        <option value="domain_not_exist">Domain Does Not Exist</option>
                        <option value="send_failed">Failed to Send</option>
                        <option value="smtp_error">SMTP Connection Error</option>
                        <option value="smtp_auth_failed">SMTP Authentication Failed</option>
                        <option value="recipient_rejected">Recipient Rejected</option>
                        <option value="mailbox_full">Mailbox Full</option>
                        <option value="spam_rejected">Spam Filter Rejection</option>
                        <option value="rate_limited">Rate Limit Exceeded</option>
                        <option value="attachment_too_large">Attachment Too Large</option>
                        <option value="temporary_failure">Temporary Failure</option>
                    </select>
                    <p class="description">Filter attendee list by certificate status. "No Sent On Date" shows attendees without a successful send date recorded.</p>
                </div>
                
                <div class="attendee-selection" style="margin-bottom: 15px;">
                    <label for="attendee_select"><strong>Select Attendee:</strong></label>
                    <select name="attendee_select" id="attendee_select" style="margin: 10px 0; display: block; min-width: 300px;">
                        <option value="">-- Select a course first --</option>
                    </select>
                    <div id="attendee-stats" style="margin-top: 10px; padding: 10px; background: #fff; border: 1px solid #ddd; border-radius: 4px; display: none;">
                        <strong>Attendee Summary:</strong>
                        <span style="margin-left: 10px;">Total: <strong id="stat-total">0</strong></span>
                        <span style="margin-left: 15px; color: #46b450;">✅ Sent: <strong id="stat-sent">0</strong></span>
                        <span style="margin-left: 15px; color: #999;">⏳ Pending: <strong id="stat-pending">0</strong></span>
                        <span style="margin-left: 15px; color: #dc3232;">❌ Failed: <strong id="stat-failed">0</strong></span>
                    </div>
                    <p class="description">Select "All" to generate certificates for all attendees (or filtered subset), or select a specific attendee.</p>
                </div>
                
                <button type="button" id="start-sending-certificates" class="button button-primary">Generate & Send Certificates</button>
                <div id="progress-area" style="margin-top: 10px; display: none;">
                    <p id="progress-message">Sending certificates...</p>
                    <div class="progress-details">
                        <p><strong>Emails sent:</strong> <span id="emails-sent-count">0</span></p>
                        <p id="current-recipient"></p>
                    </div>
                </div>
                
                <!-- Results Table Section -->
                <div id="results-section" style="margin-top: 20px; display: none;">
                    <h3>Certificate Generation Results</h3>
                    <div style="margin-bottom: 10px;">
                        <button type="button" id="download-results-csv" class="button button-secondary">
                            📥 Download Results as CSV
                        </button>
                    </div>
                    <div style="max-height: 400px; overflow-y: auto; border: 1px solid #ddd; background: #fff;">
                        <table id="results-table" class="wp-list-table widefat fixed striped" style="margin: 0;">
                            <thead>
                                <tr>
                                    <th style="width: 5%; padding: 8px;">#</th>
                                    <th style="width: 30%; padding: 8px;">Name</th>
                                    <th style="width: 35%; padding: 8px;">Email Address</th>
                                    <th style="width: 15%; padding: 8px;">Status</th>
                                    <th style="width: 15%; padding: 8px;">Details</th>
                                </tr>
                            </thead>
                            <tbody id="results-table-body">
                                <!-- Results will be populated here -->
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    jQuery(document).ready(function($) {
        var resultsData = []; // Store all results for CSV export
        
        // Shared course validation
        function validateCourseSelection() {
            var courseId = $('#course_id').val();
            if (!courseId) {
                alert('Please select a training course first.');
                return false;
            }
            return courseId;
        }
        
        // Load attendees when course is selected
        $('#course_id').on('change', function() {
            var courseId = $(this).val();
            if (!courseId) {
                // Reset attendee dropdown if no course selected
                $('#attendee_select').html('<option value="">-- Select a course first --</option>');
                $('#attendee-stats').hide();
                return;
            }
            
            loadAttendees(courseId);
        });
        
        // Reload attendees when status filter changes
        $('#status_filter').on('change', function() {
            var courseId = $('#course_id').val();
            if (courseId) {
                loadAttendees(courseId);
            }
        });
        
        // Function to get status icon and label
        function getStatusBadge(status) {
            var badges = {
                'pending': '⏳ Pending',
                'sent': '✅ Sent',
                'invalid_format': '❌ Invalid Format',
                'domain_not_exist': '❌ Bad Domain',
                'send_failed': '❌ Failed',
                'smtp_error': '🔧 SMTP Error',
                'smtp_auth_failed': '🔧 Auth Failed',
                'recipient_rejected': '📫 Rejected',
                'mailbox_full': '📫 Mailbox Full',
                'spam_rejected': '🚫 Spam Block',
                'rate_limited': '🚫 Rate Limited',
                'attachment_too_large': '📎 Too Large',
                'temporary_failure': '⚠️ Temp Failure'
            };
            return badges[status] || '❓ Unknown';
        }
        
        // Function to load attendees
        function loadAttendees(courseId) {
            // Show loading state
            $('#attendee_select').html('<option value="">Loading attendees...</option>');
            $('#attendee-stats').hide();
            
            var statusFilter = $('#status_filter').val();
            
            // Fetch attendees for the selected course
            $.post(ajaxurl, {
                action: 'get_course_attendees',
                course_id: courseId,
                status_filter: statusFilter,
                nonce: certGenNonce
            }, function(response) {
                if (response.success && response.data.attendees) {
                    var attendees = response.data.attendees;
                    var stats = response.data.stats || {};
                    
                    // Update stats display
                    $('#stat-total').text(stats.total || 0);
                    $('#stat-sent').text(stats.sent || 0);
                    $('#stat-pending').text(stats.pending || 0);
                    $('#stat-failed').text(stats.failed || 0);
                    $('#attendee-stats').show();
                    
                    // Build options
                    var options = '<option value="all">All (' + attendees.length + ' attendees)</option>';
                    $.each(attendees, function(_, attendee) {
                        var statusBadge = getStatusBadge(attendee.status || 'pending');
                        options += '<option value="' + attendee.index + '">' + 
                                   attendee.name + ' (' + attendee.email + ') - ' + statusBadge + 
                                   '</option>';
                    });
                    $('#attendee_select').html(options);
                    
                    // Show message if filtered list is empty
                    if (attendees.length === 0) {
                        $('#attendee_select').html('<option value="">No attendees match this filter</option>');
                    }
                } else {
                    $('#attendee_select').html('<option value="">No attendees found</option>');
                    $('#attendee-stats').hide();
                }
            }).fail(function() {
                $('#attendee_select').html('<option value="">Error loading attendees</option>');
                $('#attendee-stats').hide();
            });
        }

        // Handle CSV Upload
        $('#upload-attendees-btn').on('click', function() {
            var courseId = validateCourseSelection();
            if (!courseId) return;
            
            var fileInput = $('#attendees_csv')[0];
            if (!fileInput.files.length) {
                alert('Please select a CSV file.');
                return;
            }
            
            var formData = new FormData();
            formData.append('action', 'upload_attendees_csv');
            formData.append('course_id', courseId);
            formData.append('attendees_csv', fileInput.files[0]);
            formData.append('nonce', certGenNonce);
            
            $('#upload-progress').show();
            $('#upload-message').text('Uploading and processing CSV...');
            $(this).prop('disabled', true);
            
            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: formData,
                processData: false,
                contentType: false,
                success: function(response) {
                    if (response.success) {
                        var msg = 'Success! Added ' + response.data.count + ' attendees.<br>' +
                                  'Updated training: ' + response.data.course_name;
                        if (response.data.flagged_message) {
                            msg += '<br><strong style="color:#d63638;">⚠ ' + response.data.flagged_message + '</strong>';
                        }
                        $('#upload-message').html(msg);
                        setTimeout(function() {
                            location.reload();
                        }, response.data.flagged_message ? 5000 : 2000);
                    } else {
                        $('#upload-message').text('Error: ' + response.data);
                    }
                },
                error: function() {
                    $('#upload-message').text('Upload failed. Please try again.');
                },
                complete: function() {
                    $('#upload-attendees-btn').prop('disabled', false);
                }
            });
        });

        // Handle Certificate Generation with improved timeout handling
        $('#start-sending-certificates').on('click', function() {
            var courseId = validateCourseSelection();
            if (!courseId) return;
            
            var attendeeSelection = $('#attendee_select').val();
            if (!attendeeSelection) {
                alert('Please select an attendee or "All".');
                return;
            }
            
            // Get the current status filter
            var statusFilter = $('#status_filter').val();

            $(this).prop('disabled', true);
            $('#progress-area').show();
            $('#results-section').show();
            $('#progress-message').text('Starting to send certificates...');
            $('#emails-sent-count').text('0');
            $('#current-recipient').text('');
            
            // Clear previous results
            resultsData = [];
            $('#results-table-body').empty();

            // Build an ordered list of ACF indices from the current dropdown.
            // This is the authoritative send order — we pass it to the PHP handler
            // on every request so both sides always agree on which attendee is
            // which, regardless of sort order or status filtering.
            var orderedIndices = [];
            if (attendeeSelection === 'all') {
                $('#attendee_select option').each(function() {
                    var val = $(this).val();
                    if (val !== 'all' && val !== '') {
                        orderedIndices.push(parseInt(val, 10));
                    }
                });
            } else {
                orderedIndices.push(parseInt(attendeeSelection, 10));
            }

            sendNextCertificate(courseId, 0, attendeeSelection, statusFilter, orderedIndices);
        });
        
        // Function to add row to results table
        function addResultRow(index, name, email, status, details) {
            var statusClass = '';
            var statusIcon = '';
            var statusText = '';
            
            if (status === 'sent') {
                statusClass = 'success';
                statusIcon = '✅';
                statusText = 'Sent';
            } else if (status === 'skipped') {
                statusClass = 'warning';
                statusIcon = '⚠️';
                statusText = 'Skipped';
            } else {
                statusClass = 'error';
                statusIcon = '❌';
                statusText = 'Failed';
            }
            
            var row = '<tr style="background-color: ' + 
                      (statusClass === 'success' ? '#f0f9ff' : 
                       statusClass === 'warning' ? '#fffbf0' : '#fff0f0') + ';">' +
                      '<td style="padding: 8px;">' + index + '</td>' +
                      '<td style="padding: 8px;">' + $('<div>').text(name).html() + '</td>' +
                      '<td style="padding: 8px;">' + $('<div>').text(email).html() + '</td>' +
                      '<td style="padding: 8px;"><strong>' + statusIcon + ' ' + statusText + '</strong></td>' +
                      '<td style="padding: 8px; font-size: 11px; color: #666;">' + 
                      $('<div>').text(details || '-').html() + '</td>' +
                      '</tr>';
            
            $('#results-table-body').append(row);
            
            // Store in resultsData for CSV export
            resultsData.push({
                index: index,
                name: name,
                email: email,
                status: statusText,
                details: details || ''
            });
            
            // Auto-scroll to bottom of table
            var resultsTable = $('#results-section > div')[0];
            if (resultsTable) {
                resultsTable.scrollTop = resultsTable.scrollHeight;
            }
        }
        
        // CSV Download function
        $('#download-results-csv').on('click', function() {
            if (resultsData.length === 0) {
                alert('No results to download.');
                return;
            }
            
            // Create CSV content
            var csv = 'Number,Name,Email Address,Status,Details\n';
            resultsData.forEach(function(row) {
                csv += row.index + ',';
                csv += '"' + row.name.replace(/"/g, '""') + '",';
                csv += '"' + row.email.replace(/"/g, '""') + '",';
                csv += row.status + ',';
                csv += '"' + row.details.replace(/"/g, '""') + '"\n';
            });
            
            // Create download link
            var blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
            var link = document.createElement('a');
            var url = URL.createObjectURL(blob);
            
            var courseId = $('#course_id').val();
            var courseName = $('#course_id option:selected').text();
            // Extract just the course name before the first parenthesis (before date/attendee count)
            courseName = courseName.split('(')[0].trim();
            // Replace non-alphanumeric with hyphen, then remove consecutive hyphens
            courseName = courseName.replace(/[^a-z0-9]+/gi, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
            var timestamp = new Date().toISOString().slice(0, 10);
            var filename = 'certificate-results_' + courseName + '_' + timestamp + '.csv';
            
            link.setAttribute('href', url);
            link.setAttribute('download', filename);
            link.style.visibility = 'hidden';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });

        function sendNextCertificate(courseId, startIndex, attendeeSelection, statusFilter, orderedIndices) {
            // Determine the actual ACF index for this position in the send queue.
            // orderedIndices is the authoritative list built from the dropdown at
            // click time — it matches exactly what the user sees, in display order.
            var acfIndex = (attendeeSelection === 'all')
                ? orderedIndices[startIndex]
                : orderedIndices[0];

            var totalToSend = orderedIndices.length;

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: 'send_certificates',
                    course_id: courseId,
                    start_index: startIndex,
                    acf_index: acfIndex,
                    total_to_send: totalToSend,
                    attendee_selection: attendeeSelection,
                    status_filter: statusFilter,
                    nonce: certGenNonce
                },
                timeout: 60000, // 60 second timeout per request
                success: function(response) {
                    if (response.success) {
                        var data = response.data;
                        
                        // Update sent count
                        $('#emails-sent-count').text(data.emails_sent || 0);
                        
                        // Add row to results table if we have recipient info
                        if (data.current_recipient_name && data.current_recipient_email) {
                            var status = data.current_status || 'sent';
                            var details = data.current_details || 'Certificate sent successfully';
                            
                            addResultRow(
                                data.emails_sent,
                                data.current_recipient_name,
                                data.current_recipient_email,
                                status,
                                details
                            );
                        }
                        
                        if (data.is_complete) {
                            // Show completion message with success/failure summary
                            var successCount = data.emails_succeeded || data.emails_sent;
                            var failedCount = data.failed_count || 0;
                            var totalCount = data.total_attendees;
                            
                            var message = '<strong>Certificate generation complete!</strong><br>';
                            message += '✅ ' + successCount + ' of ' + totalCount + ' certificates sent successfully.';
                            
                            if (failedCount > 0) {
                                message += '<br><strong style="color: #d63638;">⚠ ' + failedCount + ' failed:</strong>';
                            }
                            
                            message += '<br><br>📊 <em>See detailed results in the table below. Download as CSV for your records.</em>';
                            
                            $('#progress-message').html(message);
                            $('#current-recipient').text('');
                            $('#start-sending-certificates').prop('disabled', false);
                        } else {
                            // Show progress with success count
                            var successCount = data.emails_succeeded || data.emails_sent;
                            var failedSoFar = data.emails_sent - successCount;
                            
                            var progressText = 'Sending certificates... ' + 
                                             data.emails_sent + ' of ' + 
                                             data.total_attendees + ' processed';
                            
                            if (failedSoFar > 0) {
                                progressText += ' (' + failedSoFar + ' failed)';
                            }
                            
                            $('#progress-message').text(progressText);
                            $('#current-recipient').text(
                                'Currently sending to: ' + data.current_recipient_email
                            );
                            // Continue with next certificate
                            sendNextCertificate(courseId, startIndex + 1, attendeeSelection, statusFilter, orderedIndices);
                        }
                    } else {
                        $('#progress-message').text('Error: ' + response.data);
                        $('#start-sending-certificates').prop('disabled', false);
                    }
                },
                error: function(xhr, status, error) {
                    if (status === 'timeout') {
                        $('#progress-message').text('Request timed out. Please check your server settings and try again with fewer attendees.');
                    } else {
                        $('#progress-message').text('Error: Failed to email certificates. ' + error);
                    }
                    $('#start-sending-certificates').prop('disabled', false);
                }
            });
        }
    });
    </script>
    
    <style>
    #results-table {
        border-collapse: collapse;
    }
    #results-table thead th {
        position: sticky;
        top: 0;
        background: #f0f0f1;
        font-weight: 600;
        border-bottom: 2px solid #c3c4c7;
        z-index: 1;
    }
    #results-table tbody tr:hover {
        background-color: #f6f7f7 !important;
    }
    #results-table td {
        border-bottom: 1px solid #e0e0e0;
    }
    .results-summary {
        display: inline-block;
        padding: 5px 10px;
        margin: 0 5px;
        border-radius: 3px;
        font-weight: 600;
    }
    .results-summary.success {
        background: #d4edda;
        color: #155724;
    }
    .results-summary.error {
        background: #f8d7da;
        color: #721c24;
    }
    .status-filter {
        transition: border-color 0.2s;
    }
    .status-filter:hover {
        border-color: #0073aa;
    }
    #attendee-stats {
        font-size: 14px;
        line-height: 1.8;
    }
    #attendee-stats strong {
        font-size: 16px;
    }
    #attendee_select option {
        padding: 5px;
    }
    </style>
    <?php
}

// Email Settings page for role-based users
function certificate_generator_email_settings_page_content() {
    // Check user capabilities
    if (!current_user_can('manage_certificates')) {
        return;
    }

    // Handle form submission
    if (isset($_POST['certificate_settings_nonce']) && wp_verify_nonce($_POST['certificate_settings_nonce'], 'save_certificate_settings')) {
        
        // Save only email settings
        $settings = certificate_generator_get_settings();
        $settings['email_sender_name'] = sanitize_text_field($_POST['email_sender_name'] ?? '');
        $settings['email_sender_email'] = sanitize_email($_POST['email_sender_email'] ?? get_option('admin_email'));
        $settings['default_email_message'] = wp_kses_post($_POST['default_email_message']);
        
        update_option('certificate_generator_settings', $settings);
        
        echo '<div class="notice notice-success"><p>Email settings saved successfully!</p></div>';
    }
    
    // Load current settings
    $settings = certificate_generator_get_settings();
    $email_sender_name = $settings['email_sender_name'];
    $email_sender_email = $settings['email_sender_email'];
    $default_email_message = $settings['default_email_message'];
    
    ?>
    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
        
        <form method="post" action="">
            <?php wp_nonce_field('save_certificate_settings', 'certificate_settings_nonce'); ?>
            
            <table class="form-table">
                <tr>
                    <th scope="row">
                        <label for="default_email_message">Default Email Message</label>
                    </th>
                    <td>
                        <textarea name="default_email_message" id="default_email_message" rows="10" class="large-text code"><?php echo esc_textarea($default_email_message); ?></textarea>
                        <p class="description">
                            <strong>Available placeholders:</strong><br>
                            <code>{course_name}</code> - Training course title<br>
                            <code>{course_administrator}</code> - Taxonomy term (center/organization name)<br>
                            <code>{attendee_name}</code> - Recipient's name<br>
                            <br>
                            <strong>Note:</strong> Line breaks will be automatically converted to HTML. Basic HTML tags are allowed.
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="email_sender_name">Email Sender Name</label>
                    </th>
                    <td>
                        <input type="text" name="email_sender_name" id="email_sender_name" value="<?php echo esc_attr($email_sender_name); ?>" class="regular-text" />
                        <p class="description">
                            Name to display as the sender of emails (e.g., "Training Department" or "John Smith"). If left blank, your site name will be used.
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="email_sender_email">Email Sender Address</label>
                    </th>
                    <td>
                        <input type="email" name="email_sender_email" id="email_sender_email" value="<?php echo esc_attr($email_sender_email); ?>" class="regular-text" />
                        <p class="description">
                            The email address that certificates will be sent from. This should be a SendGrid-authorized sender address. If left blank, your admin email will be used.
                        </p>
                    </td>
                </tr>
            </table>
            
            <div class="notice notice-info inline" style="margin-top: 20px;">
                <p><strong>Per-Training Customization:</strong> Trainers can override this message by filling in the "Certificate Email Message" field when editing a training post. They can also add a custom Reply-To email address.</p>
            </div>
            
            <?php submit_button('Save Email Settings'); ?>
        </form>
    </div>
    <?php
}

// Settings page content
function certificate_generator_settings_page_content() {
    // Check user capabilities
    if (!current_user_can('manage_options')) {
        return;
    }

    // Handle form submission
    if (isset($_POST['certificate_settings_nonce']) && wp_verify_nonce($_POST['certificate_settings_nonce'], 'save_certificate_settings')) {
        
        error_log('========================================');
        error_log('Certificate Settings: Form submitted at ' . current_time('mysql'));
        error_log('Certificate Settings: Raw $_POST[role_mappings] = ' . print_r($_POST['role_mappings'], true));
        
        // Process role mappings
        $role_mappings = array();
        if (isset($_POST['role_mappings']) && is_array($_POST['role_mappings'])) {
            error_log('Certificate Settings: Processing ' . count($_POST['role_mappings']) . ' mapping entries');
            
            // The POST data structure is: role_mappings[unique_id][role] and role_mappings[unique_id][group]
            foreach ($_POST['role_mappings'] as $unique_id => $mapping) {
                error_log("Certificate Settings: Processing entry {$unique_id}: " . print_r($mapping, true));
                
                if (is_array($mapping) && !empty($mapping['role']) && !empty($mapping['group'])) {
                    $role_key = sanitize_text_field($mapping['role']);
                    $group_value = sanitize_text_field($mapping['group']);
                    $role_mappings[$role_key] = $group_value;
                    error_log("Certificate Settings: ✓ Added mapping - {$role_key} => {$group_value}");
                } else {
                    error_log("Certificate Settings: ✗ Skipped entry {$unique_id} - empty role or group");
                }
            }
        } else {
            error_log('Certificate Settings: No role_mappings in POST data');
        }
        
        error_log('Certificate Settings: Final processed mappings (' . count($role_mappings) . ' total): ' . print_r($role_mappings, true));
        
        // Save settings
        $settings = array(
            'role_group_mappings' => $role_mappings,
            'taxonomy_for_filtering' => sanitize_text_field($_POST['taxonomy_for_filtering']),
            'enable_network_filtering' => isset($_POST['enable_network_filtering']),
        );
        
        // Preserve existing email settings
        $existing_settings = get_option('certificate_generator_settings', array());
        if (!empty($existing_settings['email_sender_name'])) {
            $settings['email_sender_name'] = $existing_settings['email_sender_name'];
        }
        if (!empty($existing_settings['email_sender_email'])) {
            $settings['email_sender_email'] = $existing_settings['email_sender_email'];
        }
        if (!empty($existing_settings['default_email_message'])) {
            $settings['default_email_message'] = $existing_settings['default_email_message'];
        }
        
        error_log('Certificate Settings: Saving full settings array: ' . print_r($settings, true));
        
        $update_result = update_option('certificate_generator_settings', $settings);
        
        error_log('Certificate Settings: Update result = ' . ($update_result ? 'SUCCESS' : 'FAILED (or no change)'));
        error_log('Certificate Settings: Verification - retrieving saved data: ' . print_r(get_option('certificate_generator_settings'), true));
        error_log('========================================');
        
        echo '<div class="notice notice-success is-dismissible"><p>Settings saved successfully! (' . count($role_mappings) . ' mappings)</p></div>';
    }
    
    // Get current settings
    $settings = certificate_generator_get_settings();
    $role_mappings = $settings['role_group_mappings'];
    $selected_taxonomy = $settings['taxonomy_for_filtering'];
    $filtering_enabled = $settings['enable_network_filtering'];
    
    // Get available taxonomies for 'training' post type
    $taxonomies = get_object_taxonomies('training', 'objects');
    
    // Get all terms from the selected taxonomy
    $taxonomy_terms = array();
    if (!empty($selected_taxonomy) && taxonomy_exists($selected_taxonomy)) {
        $terms = get_terms(array(
            'taxonomy' => $selected_taxonomy,
            'hide_empty' => false,
        ));
        if (!is_wp_error($terms)) {
            $taxonomy_terms = $terms;
        }
    }
    
    // Get PublishPress roles/groups if available
    $available_roles = array();
    if (function_exists('pp_get_all_groups')) {
        $pp_groups = pp_get_all_groups();
        foreach ($pp_groups as $group) {
            if (isset($group->metagroup_id)) {
                $available_roles[$group->metagroup_id] = $group->label;
            }
        }
    }
    
    // Fallback to WordPress roles if PublishPress not available
    if (empty($available_roles)) {
        global $wp_roles;
        $available_roles = $wp_roles->get_names();
    }
    
    ?>
    <div class="wrap">
        <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
        
        <form method="post" action="">
            <?php wp_nonce_field('save_certificate_settings', 'certificate_settings_nonce'); ?>
            
            <h2 class="nav-tab-wrapper">
                <a href="#role-access" class="nav-tab nav-tab-active">Role & Access Control</a>
            </h2>
            
            <div id="role-access" class="tab-content">
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label>Enable Role-Based Filtering</label>
                        </th>
                        <td>
                            <label>
                                <input type="checkbox" name="enable_network_filtering" id="enable_network_filtering" value="1" <?php checked($filtering_enabled, true); ?>>
                                <strong>Enable role-based training filtering</strong>
                            </label>
                            <p class="description">
                                <strong>Check this box</strong> if you want to restrict which trainings users can see based on their role/group assignments.<br>
                                <strong>Uncheck this box</strong> if all users should see all trainings (no filtering).<br>
                                <em>When disabled, the role mapping and taxonomy settings below are ignored.</em>
                            </p>
                        </td>
                    </tr>
                    
                    <!-- Filtering Configuration Section (hidden when filtering disabled) -->
                    <tr class="filtering-config-section" style="<?php echo $filtering_enabled ? '' : 'display:none;'; ?>">
                        <td colspan="2">
                            <div style="background: #f0f0f1; padding: 15px; margin: 10px 0; border-left: 4px solid #2271b1;">
                                <h4 style="margin-top: 0;">Role-Based Filtering Configuration</h4>
                                <p style="margin-bottom: 0;">Configure how users are mapped to trainings based on their roles and taxonomy terms.</p>
                            </div>
                        </td>
                    </tr>
                    
                    <tr class="filtering-config-section" style="<?php echo $filtering_enabled ? '' : 'display:none;'; ?>">
                        <th scope="row">
                            <label for="taxonomy_for_filtering">Taxonomy for Filtering</label>
                        </th>
                        <td>
                            <select name="taxonomy_for_filtering" id="taxonomy_for_filtering">
                                <option value="">-- Select Taxonomy --</option>
                                <?php foreach ($taxonomies as $taxonomy): ?>
                                    <option value="<?php echo esc_attr($taxonomy->name); ?>" <?php selected($selected_taxonomy, $taxonomy->name); ?>>
                                        <?php echo esc_html($taxonomy->label); ?> (<?php echo esc_html($taxonomy->name); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description">
                                Select which taxonomy to use for grouping trainings. 
                                <strong>The "Maps to Taxonomy Term" options below will populate based on this selection.</strong>
                            </p>
                        </td>
                    </tr>
                </table>
                
                <div class="filtering-config-section" style="<?php echo $filtering_enabled ? '' : 'display:none;'; ?>">
                <hr>
                
                <h3>Role to Group Mappings</h3>
                <p class="description">
                    Map user roles/groups to taxonomy terms. Users with these roles will only see trainings tagged with their corresponding group term.
                    <br><strong>Important:</strong> Select a taxonomy above first - the term options below depend on your taxonomy selection.
                    <br><em>Note: Works with both PublishPress groups and standard WordPress roles.</em>
                </p>
                
                <?php if (empty($taxonomy_terms)): ?>
                <div class="notice notice-warning inline" style="margin: 15px 0;">
                    <p><strong>No taxonomy terms available.</strong> Please select a taxonomy in the dropdown above to see available terms for mapping.</p>
                </div>
                <?php endif; ?>
                
                <table class="wp-list-table widefat fixed striped" id="role-mappings-table">
                    <thead>
                        <tr>
                            <th style="width: 40%;">User Role/Group</th>
                            <th style="width: 40%;">Maps to Taxonomy Term</th>
                            <th style="width: 20%;">Action</th>
                        </tr>
                    </thead>
                    <tbody id="role-mappings-tbody">
                        <?php 
                        $has_mappings = !empty($role_mappings);
                        $mappings_to_display = $has_mappings ? $role_mappings : array('' => ''); // At least one empty row
                        
                        foreach ($mappings_to_display as $role => $group): 
                            $row_id = uniqid(); // Generate ONCE per row, use for both selects
                        ?>
                            <tr class="mapping-row">
                                <td>
                                    <select name="role_mappings[<?php echo esc_attr($row_id); ?>][role]" class="regular-text">
                                        <option value="">-- Select Role --</option>
                                        <?php foreach ($available_roles as $role_key => $role_label): ?>
                                            <option value="<?php echo esc_attr($role_key); ?>" <?php selected($role, $role_key); ?>>
                                                <?php echo esc_html($role_label); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <select name="role_mappings[<?php echo esc_attr($row_id); ?>][group]" class="regular-text">
                                        <option value="">-- Select Group Term --</option>
                                        <?php foreach ($taxonomy_terms as $term): ?>
                                            <option value="<?php echo esc_attr($term->slug); ?>" <?php selected($group, $term->slug); ?>>
                                                <?php echo esc_html($term->name); ?> (<?php echo esc_html($term->slug); ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </td>
                                <td>
                                    <button type="button" class="button remove-mapping">Remove</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <p style="margin-top: 15px;">
                    <button type="button" id="add-mapping" class="button">+ Add Mapping</button>
                </p>
                
                <div class="notice notice-info inline" style="margin-top: 20px;">
                    <p><strong>Note:</strong> After changing taxonomy or mappings, users may need to log out and back in for changes to take effect.</p>
                </div>
                </div> <!-- End filtering-config-section -->
            </div>
            <?php submit_button('Save Settings'); ?>
        </form>
    </div>
    
    <script>
    jQuery(document).ready(function($) {
        // Store the available roles and terms as data for creating new rows
        var availableRoles = <?php echo json_encode($available_roles); ?>;
        var taxonomyTerms = <?php echo json_encode(array_map(function($term) {
            return array('slug' => $term->slug, 'name' => $term->name);
        }, $taxonomy_terms)); ?>;
        
        // Debug: Log initial state
        console.log('Initial taxonomy terms count:', taxonomyTerms.length);
        console.log('Initial taxonomy terms:', taxonomyTerms);
        
        // Check if we have terms on page load
        if (taxonomyTerms.length === 0 && $('#taxonomy_for_filtering').val() !== '') {
            console.warn('Taxonomy selected but no terms loaded. Attempting to reload...');
            // Trigger a reload
            $('#taxonomy_for_filtering').trigger('change');
        }
        
        // Function to update all group dropdowns with current terms
        function updateGroupDropdowns(preserveValues) {
            $('select[name^="role_mappings"][name$="[group]"]').each(function() {
                var currentValue = preserveValues ? $(this).val() : '';
                var options = '<option value="">-- Select Group Term --</option>';
                
                if (taxonomyTerms.length === 0) {
                    options += '<option value="" disabled>No terms available - select taxonomy above</option>';
                } else {
                    $.each(taxonomyTerms, function(i, term) {
                        var selected = (currentValue === term.slug) ? ' selected' : '';
                        options += '<option value="' + $('<div>').text(term.slug).html() + '"' + selected + '>' + 
                                  $('<div>').text(term.name).html() + ' (' + 
                                  $('<div>').text(term.slug).html() + ')</option>';
                    });
                }
                
                $(this).html(options);
            });
        }
        
        // Reload taxonomy terms when taxonomy selection changes
        $('#taxonomy_for_filtering').on('change', function() {
            var selectedTaxonomy = $(this).val();
            
            if (!selectedTaxonomy) {
                // Clear terms if no taxonomy selected
                taxonomyTerms = [];
                updateGroupDropdowns(false);
                return;
            }
            
            // Show loading indicator
            $('#role-mappings-table').css('opacity', '0.5');
            
            // Fetch terms for the selected taxonomy
            $.post(ajaxurl, {
                action: 'get_taxonomy_terms',
                taxonomy: selectedTaxonomy
            }, function(response) {
                console.log('AJAX response:', response);
                
                if (response.success && response.data.terms) {
                    // Update taxonomyTerms variable
                    taxonomyTerms = response.data.terms;
                    console.log('Loaded terms:', taxonomyTerms);
                    
                    // Update all existing group dropdowns
                    updateGroupDropdowns(true);
                    
                    // Remove any existing warning
                    $('.taxonomy-warning-notice').remove();
                    
                    // Show success message
                    var notice = $('<div class="notice notice-success is-dismissible taxonomy-warning-notice" style="margin: 10px 0;"><p>Loaded ' + taxonomyTerms.length + ' terms from "' + selectedTaxonomy + '" taxonomy. You can now map roles to these terms.</p></div>');
                    $('#role-mappings-table').before(notice);
                    setTimeout(function() {
                        notice.fadeOut(function() { $(this).remove(); });
                    }, 5000);
                } else {
                    console.error('Error loading terms:', response);
                    alert('Error loading taxonomy terms: ' + (response.data || 'Unknown error'));
                }
            }).fail(function(jqXHR, textStatus, errorThrown) {
                console.error('AJAX failed:', textStatus, errorThrown);
                alert('Failed to load taxonomy terms. Please try again. Error: ' + textStatus);
            }).always(function() {
                $('#role-mappings-table').css('opacity', '1');
            });
        });
        
        // Function to create a new mapping row
        function createMappingRow() {
            var uniqueId = 'new_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
            
            var roleOptions = '<option value="">-- Select Role --</option>';
            $.each(availableRoles, function(key, label) {
                roleOptions += '<option value="' + $('<div>').text(key).html() + '">' + 
                              $('<div>').text(label).html() + '</option>';
            });
            
            var groupOptions = '<option value="">-- Select Group Term --</option>';
            if (taxonomyTerms.length === 0) {
                groupOptions += '<option value="" disabled>No terms available - select taxonomy above</option>';
            } else {
                $.each(taxonomyTerms, function(i, term) {
                    groupOptions += '<option value="' + $('<div>').text(term.slug).html() + '">' + 
                                   $('<div>').text(term.name).html() + ' (' + 
                                   $('<div>').text(term.slug).html() + ')</option>';
                });
            }
            
            var newRow = $('<tr class="mapping-row">' +
                '<td>' +
                    '<select name="role_mappings[' + uniqueId + '][role]" class="regular-text">' +
                        roleOptions +
                    '</select>' +
                '</td>' +
                '<td>' +
                    '<select name="role_mappings[' + uniqueId + '][group]" class="regular-text">' +
                        groupOptions +
                    '</select>' +
                '</td>' +
                '<td>' +
                    '<button type="button" class="button remove-mapping">Remove</button>' +
                '</td>' +
            '</tr>');
            
            return newRow;
        }
        
        // Add new mapping row
        $('#add-mapping').on('click', function() {
            if (taxonomyTerms.length === 0) {
                alert('Please select a taxonomy first to see available terms for mapping.');
                return;
            }
            var newRow = createMappingRow();
            $('#role-mappings-tbody').append(newRow);
        });
        
        // Remove mapping row
        $(document).on('click', '.remove-mapping', function() {
            if ($('#role-mappings-tbody tr').length > 1) {
                $(this).closest('tr').remove();
            } else {
                alert('At least one mapping row must remain. Clear the values instead of removing.');
            }
        });
        
        // Tab switching (for future tabs)
        $('.nav-tab').on('click', function(e) {
            e.preventDefault();
            $('.nav-tab').removeClass('nav-tab-active');
            $(this).addClass('nav-tab-active');
            $('.tab-content').hide();
            $($(this).attr('href')).show();
        });
        
        // Toggle filtering configuration sections when checkbox changes
        $('#enable_network_filtering').on('change', function() {
            if ($(this).is(':checked')) {
                $('.filtering-config-section').slideDown();
            } else {
                $('.filtering-config-section').slideUp();
            }
        });
    });
    </script>
    
    <style>
    .tab-content {
        background: #fff;
        padding: 20px;
        border: 1px solid #ccd0d4;
        border-top: none;
        margin-bottom: 20px;
    }
    #role-mappings-table {
        margin-top: 15px;
    }
    #role-mappings-table td {
        padding: 10px;
    }
    .mapping-row select {
        width: 100%;
    }
    </style>
    <?php
}

// AJAX handler for sending certificates - FIXED for proper batch processing
add_action('wp_ajax_send_certificates', 'send_certificates_via_ajax');

// Helper function to update certificate status in attendee repeater
function update_attendee_certificate_status($course_id, $attendee_index, $status, $details = '') {
    $attendees = get_field('attendees', $course_id);
    
    if (!$attendees || !isset($attendees[$attendee_index])) {
        error_log("Could not update status for attendee index {$attendee_index} in course {$course_id}");
        return false;
    }
    
    // Update the certificate_status field for this attendee.
    // NOTE: We write these keys unconditionally — do NOT use isset() guards here.
    // CSV-imported attendees are built without these keys, so an isset() check
    // would silently skip writing the status/date for those attendees.
    $attendees[$attendee_index]['certificate_status'] = $status;

    if ($status === 'sent') {
        $attendees[$attendee_index]['successfully_sent_on'] = current_time('Y-m-d H:i:s');
        error_log("Recorded send date for {$attendees[$attendee_index]['attendee']}: " . $attendees[$attendee_index]['successfully_sent_on']);
    }

    // NOTE: certificate_status_details is deliberately NOT written. It was a
    // write-only field — nothing in the plugin ever read it back, no site had it
    // defined as an ACF sub-field, and ACF silently discards writes to undefined
    // sub-fields. $details is preserved as a parameter and recorded in the log
    // below, which is where the failure reason was already being captured.

    // Save back to ACF
    update_field('attendees', $attendees, $course_id);
    
    error_log("Updated certificate status for {$attendees[$attendee_index]['attendee']} to: {$status}"
        . (!empty($details) ? " ({$details})" : ''));
    
    return true;
}

// Helper function to determine status code from error message
function parse_email_error_to_status($error_message) {
    $error_lower = strtolower($error_message);
    
    // Check for specific error patterns
    if (strpos($error_lower, 'smtp') !== false && strpos($error_lower, 'auth') !== false) {
        return 'smtp_auth_failed';
    } elseif (strpos($error_lower, 'smtp') !== false && strpos($error_lower, 'connect') !== false) {
        return 'smtp_error';
    } elseif (strpos($error_lower, '550') !== false || strpos($error_lower, 'user not found') !== false || 
              strpos($error_lower, 'no such user') !== false || strpos($error_lower, 'does not exist') !== false) {
        return 'recipient_rejected';
    } elseif (strpos($error_lower, '552') !== false || strpos($error_lower, 'mailbox full') !== false || 
              strpos($error_lower, 'quota exceeded') !== false) {
        return 'mailbox_full';
    } elseif (strpos($error_lower, '554') !== false || strpos($error_lower, 'spam') !== false || 
              strpos($error_lower, 'blocked') !== false || strpos($error_lower, 'blacklist') !== false) {
        return 'spam_rejected';
    } elseif (strpos($error_lower, '421') !== false || strpos($error_lower, 'too many') !== false || 
              strpos($error_lower, 'rate limit') !== false) {
        return 'rate_limited';
    } elseif (strpos($error_lower, 'too large') !== false || strpos($error_lower, 'size') !== false) {
        return 'attachment_too_large';
    } elseif (strpos($error_lower, '4') === 0 || strpos($error_lower, 'temporary') !== false || 
              strpos($error_lower, 'try again') !== false) {
        return 'temporary_failure';
    } else {
        return 'send_failed';
    }
}

function send_certificates_via_ajax() {
    check_ajax_referer('cert_gen_ajax', 'nonce');

    // Increase execution time and memory limits
    set_time_limit(300); // 5 minutes
    
    $current_memory = ini_get('memory_limit');
    if (wp_convert_hr_to_bytes($current_memory) < wp_convert_hr_to_bytes('256M')) {
        ini_set('memory_limit', '256M');
    }

    $course_id          = intval($_POST['course_id']);
    $start_index        = isset($_POST['start_index'])        ? intval($_POST['start_index'])                : 0;
    $attendee_selection = isset($_POST['attendee_selection']) ? $_POST['attendee_selection']                 : 'all';
    $status_filter      = isset($_POST['status_filter'])      ? sanitize_text_field($_POST['status_filter']) : 'all';

    // acf_index: the exact ACF repeater index for this attendee, supplied by the
    // JS from the dropdown. This is the fix for the sort-order mismatch bug — the
    // PHP no longer derives which attendee to process from start_index; it uses
    // the index the UI already knows about.
    $acf_index     = isset($_POST['acf_index'])     ? intval($_POST['acf_index'])     : null;
    $total_to_send = isset($_POST['total_to_send']) ? intval($_POST['total_to_send']) : null;

    // Log the filter being applied
    error_log("Certificate generation: course_id={$course_id}, start_index={$start_index}, acf_index={$acf_index}, attendee_selection={$attendee_selection}, status_filter={$status_filter}");
    
    // Use transient for lock with timestamp
    $lock_key = 'cert_lock_' . $course_id;
    
    // Only check/set lock on first request (start_index = 0)
    if ($start_index === 0) {
        $existing_lock = get_transient($lock_key);
        if ($existing_lock) {
            // Check if lock is stale (more than 10 minutes old)
            if ((time() - $existing_lock) < 600) {
                wp_send_json_error('Certificate generation already in progress for this course');
                return;
            }
            // Lock is stale, delete it
            delete_transient($lock_key);
        }
        // Set new lock with current timestamp (10 minute expiration)
        set_transient($lock_key, time(), 600);
    }
    
    // Memory check before processing
    $memory_usage = memory_get_usage(true);
    $memory_limit = wp_convert_hr_to_bytes(ini_get('memory_limit'));
    
    if ($memory_usage > ($memory_limit * 0.8)) {
        delete_transient($lock_key);
        error_log("Memory usage critical: " . size_format($memory_usage) . " of " . size_format($memory_limit));
        wp_send_json_error('Memory usage too high. Please contact your administrator to increase PHP memory_limit.');
        return;
    }
    
    $attendees = get_field('attendees', $course_id);
    
    if (!$attendees) {
        delete_transient($lock_key);
        wp_send_json_error('No attendees found for this training.');
        return;
    }
    
    // Completion check first: the JS signals the end of a batch by calling with
    // start_index === total_to_send, at which point acf_index is undefined. This
    // must be evaluated before the index guard below, or a batch whose ACF array
    // has no index 0 would terminate with a spurious "attendee not found" error.
    if ($total_to_send !== null && $start_index >= $total_to_send) {
        delete_transient($lock_key);
        wp_send_json_success(array(
            'is_complete' => true,
            'emails_sent' => $total_to_send,
        ));
        return;
    }

    // Guard: acf_index must exist in the ACF array.
    if ($acf_index === null || !isset($attendees[$acf_index])) {
        delete_transient($lock_key);
        wp_send_json_error('Selected attendee not found (index ' . $acf_index . ').');
        return;
    }

    // Use the exact ACF index supplied by the JS — no re-fetching, no re-sorting,
    // no re-filtering here. The dropdown was already sorted and filtered by
    // get_course_attendees_via_ajax(); reproducing that logic on this side is what
    // caused the sort-order mismatch in the first place.
    $attendee        = $attendees[$acf_index];
    $original_index  = $acf_index;
    $total_attendees = ($total_to_send !== null) ? $total_to_send : 1;

    $name        = $attendee['attendee'];
    $email       = $attendee['attendee_email_address'];
    $hours       = isset($attendee['attendee_hours'])       ? $attendee['attendee_hours']       : '';
    $credentials = isset($attendee['attendee_credentials']) ? $attendee['attendee_credentials'] : '';
    $ches        = isset($attendee['attendee_ches'])        ? $attendee['attendee_ches']        : '';
    
    // Validate email format and basic domain check
    $email_validation_error = null;
    $validation_status = null;
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $email_validation_error = "Invalid email format";
        $validation_status      = 'invalid_format';
    } else {
        $domain = substr(strrchr($email, "@"), 1);

        // Two-stage domain check:
        // 1. Verify the full domain has MX or A records (catches dead domains).
        // 2. Verify the TLD itself has NS records (catches fake TLDs like .xyg
        //    that some resolvers answer positively for at the full-domain level).
        $domain_ok = checkdnsrr($domain, 'MX') || checkdnsrr($domain, 'A');

        if ($domain_ok) {
            $parts = explode('.', $domain);
            $tld   = end($parts);

            // The trailing dot is REQUIRED. checkdnsrr() resolves through
            // res_search(), which appends the system's DNS search domain to any
            // single-label name — so a bare 'com' is looked up as 'com.<search>'
            // and fails, which would reject every legitimate address on any host
            // that has a search domain configured. The trailing dot marks the name
            // as fully qualified and skips the search list.
            $domain_ok = checkdnsrr($tld . '.', 'NS');
        }

        if (!$domain_ok) {
            $email_validation_error = "Domain does not exist or cannot receive email";
            $validation_status      = 'domain_not_exist';
        }
    }
    
    // If email validation failed, log and skip
    if ($email_validation_error) {
        error_log("Skipping certificate for {$name} ({$email}): {$email_validation_error}");
        
        // Update status in ACF repeater using original index
        update_attendee_certificate_status($course_id, $original_index, $validation_status, $email_validation_error);
        ccg_usage_log_attempt($course_id, $attendee, $validation_status, $email_validation_error);
        
        // Track validation failure
        $failed_emails = get_transient('cert_failed_' . $course_id) ?: array();
        $failed_emails[] = array(
            'name' => $name,
            'email' => $email,
            'error' => $email_validation_error,
            'index' => $start_index + 1
        );
        set_transient('cert_failed_' . $course_id, $failed_emails, 3600);
        
        // Calculate success count and continue
        $success_count = ($start_index + 1) - count(get_transient('cert_failed_' . $course_id) ?: array());
        
        // Check if we've processed all attendees
        $is_complete = ($start_index + 1 >= $total_attendees);
        
        $response_data = array(
            'is_complete' => $is_complete,
            'emails_sent' => $start_index + 1,
            'emails_succeeded' => $success_count,
            'total_attendees' => $total_attendees,
            'current_recipient_name' => $name,
            'current_recipient_email' => $email,
            'current_recipient' => $email . ' (SKIPPED)',
            'current_status' => 'skipped',
            'current_details' => $email_validation_error
        );
        
        if ($is_complete) {
            $failed_emails_final = get_transient('cert_failed_' . $course_id);
            if (!empty($failed_emails_final)) {
                $response_data['failed_count'] = count($failed_emails_final);
                $response_data['failed_emails'] = $failed_emails_final;
            }
            delete_transient($lock_key);
            delete_transient('cert_failed_' . $course_id);
            
            $failed_count = isset($response_data['failed_count']) ? $response_data['failed_count'] : 0;
            error_log("Certificate batch complete: {$success_count} succeeded, {$failed_count} failed/skipped out of {$total_attendees} for course ID {$course_id}");
        }
        
        wp_send_json_success($response_data);
        return;
    }
    
    global $phpmailer;
    // Use training_name ACF field if available, otherwise fall back to post title.
    // The fallback is deliberate: a training with an empty training_name would
    // otherwise send a blank course name in the email body and on the PDF. This
    // also keeps this path consistent with handle_attendees_csv_upload().
    $course_name = get_field('training_name', $course_id) ?: get_the_title($course_id);
	//get the center (group) applied to the course:
	$group_terms = wp_get_post_terms($course_id, 'group');
	$course_center = '';
	if (!is_wp_error($group_terms) && !empty($group_terms)) {
    	$course_center = $group_terms[0]->name;
	}
    
    error_log("Processing certificate " . ($start_index + 1) . " of {$total_attendees} for {$name} ({$email})");
    
    $send_result = send_certificate_email($name, $email, $course_name, $course_id, $course_center, $hours, $credentials, $ches);
    
    // Force garbage collection after each email
    if (function_exists('gc_collect_cycles')) {
        gc_collect_cycles();
    }

    // Determine status and update ACF using original index
    if ($send_result) {
        // Success - update status to 'sent'
        update_attendee_certificate_status($course_id, $original_index, 'sent', 'Certificate sent successfully');
        ccg_usage_log_attempt($course_id, $attendee, 'sent');
        $current_status = 'sent';
        $current_details = 'Certificate sent successfully';
    } else {
        // Failed - determine specific error type
        $error_message = "Failed to send certificate to {$email}";
        if (isset($phpmailer) && is_object($phpmailer) && !empty($phpmailer->ErrorInfo)) {
            $error_message .= ": " . $phpmailer->ErrorInfo;
        }
        
        $error_status = parse_email_error_to_status($error_message);
        update_attendee_certificate_status($course_id, $original_index, $error_status, $error_message);
        ccg_usage_log_attempt($course_id, $attendee, $error_status, $error_message);
        
        error_log($error_message);
        
        $current_status = 'failed';
        $current_details = $error_message;
    }

    // Track failed emails but continue processing
    if (!$send_result) {
        // Store failed email in transient for reporting at end
        $failed_emails = get_transient('cert_failed_' . $course_id) ?: array();
        $failed_emails[] = array(
            'name' => $name,
            'email' => $email,
            'error' => $error_message,
            'index' => $start_index + 1
        );
        set_transient('cert_failed_' . $course_id, $failed_emails, 3600); // Store for 1 hour
        
        // CONTINUE PROCESSING - don't stop the batch!
    }

    // Success/failure count tracking
    $success_count = ($start_index + 1) - count(get_transient('cert_failed_' . $course_id) ?: array());
    
    // Responses - continue regardless of individual email failure
    if ($attendee_selection !== 'all') {
        delete_transient($lock_key);
        
        $response_data = array(
            'is_complete' => true,
            'emails_sent' => 1,
            'emails_succeeded' => $send_result ? 1 : 0,
            'total_attendees' => 1,
            'current_recipient_name' => $name,
            'current_recipient_email' => $email,
            'current_recipient' => $email,
            'current_status' => $current_status,
            'current_details' => $current_details
        );
        
        if (!$send_result) {
            $response_data['warning'] = $current_details;
        }
        
        wp_send_json_success($response_data);
    } else {
        // Check if we've processed all attendees
        $is_complete = ($start_index + 1 >= $total_attendees);
        
        $response_data = array(
            'is_complete' => $is_complete,
            'emails_sent' => $start_index + 1,
            'emails_succeeded' => $success_count,
            'total_attendees' => $total_attendees,
            'current_recipient_name' => $name,
            'current_recipient_email' => $email,
            'current_recipient' => $email,
            'current_status' => $current_status,
            'current_details' => $current_details
        );
        
        // Add failure summary if complete
        if ($is_complete) {
            $failed_emails = get_transient('cert_failed_' . $course_id);
            if (!empty($failed_emails)) {
                $response_data['failed_count'] = count($failed_emails);
                $response_data['failed_emails'] = $failed_emails;
            }
            
            delete_transient($lock_key);
            delete_transient('cert_failed_' . $course_id); // Clean up after reporting
            
            $failed_count = isset($response_data['failed_count']) ? $response_data['failed_count'] : 0;
            error_log("Certificate batch complete: {$success_count} succeeded, {$failed_count} failed out of {$total_attendees} for course ID {$course_id}");
        }
        
        wp_send_json_success($response_data);
    }
}

// Add AJAX handler for CSV upload
add_action('wp_ajax_upload_attendees_csv', 'handle_attendees_csv_upload');

function handle_attendees_csv_upload() {
    check_ajax_referer('cert_gen_ajax', 'nonce');

    if (!current_user_can('manage_certificates')) {
        wp_send_json_error('Insufficient permissions');
        return;
    }

    $course_id = intval($_POST['course_id']);
    
    if (!$course_id) {
        wp_send_json_error('Invalid course ID');
        return;
    }

    if (!isset($_FILES['attendees_csv'])) {
        wp_send_json_error('No file uploaded');
        return;
    }

    $file = $_FILES['attendees_csv'];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        wp_send_json_error('File upload error');
        return;
    }

    // Read CSV content and remove BOM if present
    $csv_content = file_get_contents($file['tmp_name']);
    if ($csv_content === false) {
        wp_send_json_error('Failed to read CSV file');
        return;
    }

    // Remove BOM if present
    $bom = pack('H*','EFBBBF');
    $csv_content = preg_replace("/^$bom/", '', $csv_content);

    // Normalize line endings
    $csv_content = str_replace(array("\r\n", "\r"), "\n", $csv_content);
    
    // Split into rows and clean up empty rows
    $rows = array_filter(explode("\n", $csv_content), 'strlen');
    
    // Parse first row for headers
    $headers = array_map(function($header) {
        return trim(strtolower($header));
    }, str_getcsv($rows[0]));

    // Debug headers
    error_log('CSV Headers after BOM removal: ' . print_r($headers, true));
    
    $required_columns = array('attendee', 'attendee_email_address');
    $optional_columns = array('attendee_hours', 'attendee_credentials', 'attendee_ches');
    
    foreach ($required_columns as $column) {
        if (!in_array($column, $headers)) {
            wp_send_json_error("Missing required column: $column (Found: " . implode(', ', $headers) . ")");
            return;
        }
    }

    $name_index = array_search('attendee', $headers);
    $email_index = array_search('attendee_email_address', $headers);
    $hours_index = array_search('attendee_hours', $headers);
    $credentials_index = array_search('attendee_credentials', $headers);
    $ches_index = array_search('attendee_ches', $headers);

    $attendees = array();
    $skipped   = array();
    // Start from index 1 to skip headers
    for ($i = 1; $i < count($rows); $i++) {
        $row = str_getcsv($rows[$i]);
        if (isset($row[$name_index], $row[$email_index])) {
            $name = trim($row[$name_index]);
            $email = trim($row[$email_index]);
            $hours = ($hours_index !== false && isset($row[$hours_index])) ? trim($row[$hours_index]) : '';
            $credentials = ($credentials_index !== false && isset($row[$credentials_index])) ? trim($row[$credentials_index]) : '';
            $ches = ($ches_index !== false && isset($row[$ches_index])) ? trim($row[$ches_index]) : '';

            if (empty($name)) {
                continue; // Skip rows with no name entirely
            }

            // Import every row that has a name, even if the email looks bad.
            // Bad emails are flagged with certificate_status = 'invalid_format' so
            // they appear in the UI and can be corrected, rather than disappearing
            // silently. The send handler will skip them at send time with a proper
            // error status.
            $email_ok = !empty($email) && filter_var($email, FILTER_VALIDATE_EMAIL);

            $attendees[] = array(
                'attendee'                   => $name,
                'attendee_email_address'     => $email,
                'attendee_hours'             => $hours,
                'attendee_credentials'       => $credentials,
                'attendee_ches'              => $ches,
                // Pre-flag bad emails so they're visible immediately after import
                'certificate_status'         => $email_ok ? '' : 'invalid_format',
            );

            if (!$email_ok) {
                $skipped[] = $name . ' (' . $email . ')';
                error_log("CSV import: invalid email for {$name}: {$email}");
            }
        }
    }

    if (empty($attendees)) {
        wp_send_json_error('No valid attendees found in CSV');
        return;
    }

    update_field('attendees', $attendees, $course_id);

    $response = array(
        'count'       => count($attendees),
        'course_name' => get_field('training_name', $course_id) ?: get_the_title($course_id),
    );

    if (!empty($skipped)) {
        $response['flagged_count']   = count($skipped);
        $response['flagged_message'] = count($skipped) . ' attendee(s) imported with invalid email addresses and flagged — please correct before sending: ' . implode('; ', $skipped);
    }

    wp_send_json_success($response);
}

// AJAX handler for getting course attendees
add_action('wp_ajax_get_course_attendees', 'get_course_attendees_via_ajax');

// AJAX handler to get taxonomy terms for settings page
add_action('wp_ajax_get_taxonomy_terms', 'get_taxonomy_terms_via_ajax');

function get_taxonomy_terms_via_ajax() {
    // Check permissions
    if (!current_user_can('manage_options')) {
        wp_send_json_error('Insufficient permissions');
        return;
    }
    
    $taxonomy = isset($_POST['taxonomy']) ? sanitize_text_field($_POST['taxonomy']) : '';
    
    if (empty($taxonomy) || !taxonomy_exists($taxonomy)) {
        wp_send_json_error('Invalid taxonomy');
        return;
    }
    
    $terms = get_terms(array(
        'taxonomy' => $taxonomy,
        'hide_empty' => false,
    ));
    
    if (is_wp_error($terms)) {
        wp_send_json_error('Error loading terms: ' . $terms->get_error_message());
        return;
    }
    
    $formatted_terms = array();
    foreach ($terms as $term) {
        $formatted_terms[] = array(
            'slug' => $term->slug,
            'name' => $term->name
        );
    }
    
    wp_send_json_success(array('terms' => $formatted_terms));
}

function get_course_attendees_via_ajax() {
    check_ajax_referer('cert_gen_ajax', 'nonce');

    $course_id = intval($_POST['course_id']);
    $status_filter = isset($_POST['status_filter']) ? sanitize_text_field($_POST['status_filter']) : 'all';
    
    if (!$course_id) {
        wp_send_json_error('Invalid course ID');
        return;
    }
    
    $attendees = get_field('attendees', $course_id);
    
    if (!$attendees || !is_array($attendees)) {
        wp_send_json_error('No attendees found for this training.');
        return;
    }
    
    // Calculate statistics
    $stats = array(
        'total' => count($attendees),
        'sent' => 0,
        'pending' => 0,
        'failed' => 0
    );
    
    // Collect attendees with their original indices
    $formatted_attendees = array();
    foreach ($attendees as $index => $attendee) {
        // Normalise the raw value before comparing. ACF returns boolean false —
        // not '' and not an absent key — for a repeater subfield that was never
        // populated, which is the shape left behind by imports predating v1.8.0.
        // Casting to string collapses false/null to '' so the strict comparisons
        // below behave for every historical row shape.
        $status = isset($attendee['certificate_status']) ? (string) $attendee['certificate_status'] : '';

        // Update statistics — treat blank/empty status as pending. Freshly
        // CSV-imported attendees have '' here, not 'pending'.
        if ($status === 'sent') {
            $stats['sent']++;
        } elseif ($status === 'pending' || $status === '') {
            $stats['pending']++;
        } else {
            $stats['failed']++;
        }
        
        // Apply status filter
        $include_attendee = false;
        
        if ($status_filter === 'all') {
            $include_attendee = true;
        } elseif ($status_filter === 'no_sent_date') {
            // Show attendees without a successfully_sent_on date
            $sent_date = isset($attendee['successfully_sent_on']) ? $attendee['successfully_sent_on'] : '';
            $include_attendee = empty($sent_date);
        } elseif ($status_filter === 'failed') {
            // "Failed" includes all non-sent, non-pending statuses.
            // Blank status is treated as pending (freshly imported, never sent).
            $include_attendee = ($status !== 'sent' && $status !== 'pending' && $status !== '');
        } else {
            // Exact match for specific status.
            // Blank certificate_status means never-sent (equivalent to 'pending').
            $effective_status = ($status === '') ? 'pending' : $status;
            $include_attendee = ($effective_status === $status_filter);
        }
        
        if ($include_attendee) {
            $formatted_attendees[$index] = array(
                'name' => $attendee['attendee'],
                'email' => $attendee['attendee_email_address'],
                'hours' => isset($attendee['attendee_hours']) ? $attendee['attendee_hours'] : '',
                'credentials' => isset($attendee['attendee_credentials']) ? $attendee['attendee_credentials'] : '',
                'ches' => isset($attendee['attendee_ches']) ? $attendee['attendee_ches'] : '',
                'status' => $status
            );
        }
    }
    
    // Sort attendees by name (A to Z)
    uasort($formatted_attendees, function($a, $b) {
        return strcasecmp($a['name'], $b['name']);
    });
    
    // Debug log to verify sorting
    error_log('Filtered attendees (' . $status_filter . '): ' . count($formatted_attendees) . ' of ' . $stats['total']);
    
    // Convert to numerically indexed array while preserving original indices
    $indexed_attendees = [];
    foreach ($formatted_attendees as $index => $attendee) {
        $indexed_attendees[] = [
            'index' => $index,  // Store original index as a value
            'name' => $attendee['name'],
            'email' => $attendee['email'],
            'hours' => $attendee['hours'],
            'credentials' => $attendee['credentials'],
            'ches' => $attendee['ches'],
            'status' => $attendee['status']
        ];
    }
    
    wp_send_json_success(array(
        'attendees' => $indexed_attendees,
        'stats' => $stats
    ));
}

function get_current_user_attc_groups( $user_id = null ) {
    $settings = certificate_generator_get_settings();
    
    // Check if filtering is enabled
    if (!$settings['enable_network_filtering']) {
        return array(); // No filtering - user sees all trainings
    }
    
    $role_group_mapping = $settings['role_group_mappings'];
    
    // Use current user if no user ID provided
    if ( ! $user_id ) {
        $user_id = get_current_user_id();
    }
    
    // Return empty array if no user ID
    if ( ! $user_id ) {
        return array();
    }
    
    // Get user's groups/roles
    $user_groups = array();
    
    if (function_exists('pp_get_groups_for_user')) {
        // PublishPress is available - use it
        $user_groups = pp_get_groups_for_user( $user_id );
    } else {
        // Fallback to WordPress roles
        $user = get_userdata($user_id);
        if ($user && !empty($user->roles)) {
            // Convert WP roles to objects that match PublishPress structure
            foreach ($user->roles as $role) {
                $user_groups[] = (object) array(
                    'metagroup_id' => $role,
                    'label' => ucwords(str_replace('_', ' ', $role))
                );
            }
        }
    }
    
    if ( empty( $user_groups ) ) {
        return array();
    }

    $matching_roles = get_matching_role_mappings($user_groups, $role_group_mapping);

    return $matching_roles;
}

// Function to get matching role mappings
// Returns a flat, numerically-indexed array of taxonomy term slugs for the current user.
function get_matching_role_mappings($user_groups, $role_group_mapping) {
    $matching_slugs = array();

    foreach ($user_groups as $group) {
        if (isset($group->metagroup_id) && isset($role_group_mapping[$group->metagroup_id])) {
            $matching_slugs[] = $role_group_mapping[$group->metagroup_id];
        }
    }

    return $matching_slugs;
}
