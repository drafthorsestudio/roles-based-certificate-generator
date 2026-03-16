# Certificate Generator Plugin - Version History

## Version 1.7.9 (January 6, 2026)
**Role-Based Filtering Now Fully Optional**

### Enhancement
- ✅ Role-based filtering is now completely optional via Settings
- ✅ Unified version works for both use cases (filtered and non-filtered)
- ✅ No need to maintain separate plugin versions

### The Change
**Previous behavior:**
- "Enable Network Filtering" checkbox existed but configuration was always visible
- Unchecking only disabled filtering logic, didn't hide unnecessary settings
- Confusing for users who don't need role-based filtering

**New behavior:**
- ☑️ **Checked:** Show role mapping configuration, apply filtering logic
- ☐️ **Unchecked:** Hide all role/taxonomy settings, show ALL trainings to ALL users

### UI Improvements
**Checkbox renamed:** "Enable Role-Based Filtering"  
**Better description:**
- Clear instructions on when to check/uncheck
- Explains what happens in each mode
- Notes that role mapping settings are ignored when disabled

**Dynamic visibility:**
- Filtering configuration sections hidden when checkbox unchecked
- Smooth slide animation when toggling
- Only shows relevant settings for current mode

**Affected sections (shown/hidden):**
1. "Role-Based Filtering Configuration" header
2. "Taxonomy for Filtering" dropdown
3. "Role to Group Mappings" table
4. Add Mapping button
5. Configuration notes

### Use Cases

**Use Case 1: No Filtering Needed**
- Uncheck "Enable Role-Based Filtering"
- All users see all trainings
- No role configuration needed
- Perfect for: Small organizations, single-team use, open access

**Use Case 2: Role-Based Filtering**
- Check "Enable Role-Based Filtering"  
- Configure taxonomy and role mappings
- Users only see trainings for their assigned groups
- Perfect for: Multi-region organizations, network partnerships, restricted access

### Technical Implementation

**Settings page (Lines ~1095-1210):**
```php
// Checkbox with clear labeling
<input type="checkbox" name="enable_network_filtering" id="enable_network_filtering">

// Sections wrapped in filtering-config-section class
<tr class="filtering-config-section" style="<?php echo $filtering_enabled ? '' : 'display:none;'; ?>">
```

**JavaScript toggle (Lines ~1402-1408):**
```javascript
$('#enable_network_filtering').on('change', function() {
    if ($(this).is(':checked')) {
        $('.filtering-config-section').slideDown();
    } else {
        $('.filtering-config-section').slideUp();
    }
});
```

**Existing filtering logic (unchanged):**
```php
// get_current_user_attc_groups() already checks enable_network_filtering
if (!$settings['enable_network_filtering']) {
    return array(); // No filtering - user sees all trainings
}
```

### Benefits

**Single Codebase:**
- ✅ One version for all users
- ✅ Bug fixes apply to everyone
- ✅ Features benefit both modes
- ✅ Easier to maintain and support

**Clear User Experience:**
- ✅ Obvious what the checkbox does
- ✅ Only shows relevant settings
- ✅ Less confusion for simple use cases
- ✅ Still powerful for complex needs

**No Breaking Changes:**
- ✅ Existing filtered setups continue working
- ✅ Checkbox already existed (just improved)
- ✅ All features work in both modes

### Migration

**From separate "no filtering" version:**
1. Install v1.7.9
2. Go to Settings → Certificate Generator → Settings
3. Uncheck "Enable Role-Based Filtering"
4. Save
5. Done! Works exactly like non-filtering version

**From previous filtered version:**
- No action needed
- If checkbox was checked before, behavior unchanged
- If it was unchecked, now the UI is cleaner

### Recommended Settings

**For organizations WITHOUT role-based needs:**
```
☐ Enable Role-Based Filtering (unchecked)
→ All users see all trainings
→ Simple, straightforward operation
```

**For organizations WITH role-based needs:**
```
☑ Enable Role-Based Filtering (checked)
Taxonomy for Filtering: [your taxonomy]
Role Mappings: [configure as needed]
→ Users see only their assigned trainings
→ Filtered by role/group membership
```

---

## Version 1.7.8 (January 6, 2026)
**Status Filter Actually Filters Certificate Generation**

### Bug Fix
- 🐛 **CRITICAL:** Status filter now properly filters which certificates are generated/sent
- Previously, filter only affected dropdown display but ALL attendees received certificates
- Now respects selected status filter during actual certificate generation

### The Problem
When filtering by status (e.g., "Pending"), the dropdown would correctly show only pending attendees, but clicking "Generate & Send Certificates" would send to ALL attendees regardless of filter.

**Example:**
- Training has 2 attendees: one "sent", one "pending"  
- Filter by "Pending"
- Dropdown shows only the pending attendee ✅
- Click send → BOTH attendees got certificates ❌

### The Fix
**JavaScript Changes:**
- Pass `status_filter` value in AJAX request
- Include filter in recursive certificate generation calls

**PHP Changes:**
- Receive and sanitize `status_filter` parameter
- Apply filter logic BEFORE generating certificates
- Preserve original array indices for ACF status updates
- Only process attendees matching the selected filter

**Code Flow:**
```php
1. Get all attendees from ACF
2. Store with original indices
3. Apply status filter (if not "all")
   - Filter by exact status match
   - OR "no_sent_date" filter
   - OR "failed" (all non-sent/pending)
4. Process only filtered attendees
5. Update correct attendee using original index
```

### Technical Details
```php
// Store attendees with original indices
$attendees_with_indices = array(
    'data' => $attendee,
    'original_index' => $index
);

// Apply status filter
if ($status_filter !== 'all') {
    // Filter logic matches get_course_attendees_via_ajax
}

// Use original_index for status updates
update_attendee_certificate_status($course_id, $original_index, 'sent', ...);
```

### Now Works Correctly
✅ Filter "Pending" → Only sends to pending attendees  
✅ Filter "Sent" → Only sends to already-sent attendees (for resend)  
✅ Filter "No Sent On Date" → Only sends to attendees without send date  
✅ Filter "Failed" → Only sends to failed attendees (for retry)  
✅ Filter "All" → Sends to all attendees (unchanged behavior)

### Use Cases Now Fixed
1. **Retry failed sends:** Filter "Failed", send only to those
2. **Send to new attendees:** Filter "Pending", send only to new ones
3. **Resend missing:** Filter "No Sent On Date", catch any missed
4. **Specific status:** Any status filter now properly limits generation

### Benefits
- ✅ No accidental duplicate sends
- ✅ Filter works as expected
- ✅ Precise control over who receives certificates
- ✅ Efficient retry of failed sends

---

## Version 1.7.7 (January 6, 2026)
**Character Handling & Diacritic Support**

### Bug Fixes  
- 🐛 Fixed slash character (`/`) in names breaking file path generation
- 🐛 Added diacritic support for French, Spanish, Portuguese names (é, ñ, ç, etc.)
- 🐛 HTML entity decoding for all special characters
- 🐛 Safe filename generation to prevent path injection

### Character Handling Implementation
**Name Sanitization:**
- `html_entity_decode()` converts HTML entities to proper characters
- `sanitize_file_name()` creates filesystem-safe filenames
- Original name with diacritics preserved on certificate
- Safe name used for file paths only

**Diacritic Support:**
- Added `fpdf_encode_text()` helper function
- Converts UTF-8 to ISO-8859-1 for FPDF compatibility
- Supports French: é, è, ê, ç, etc.
- Supports Spanish: á, é, í, ó, ú, ñ, etc.
- Supports Portuguese, German, Italian, and other European characters

**Applied to all certificate text:**
- Attendee names and credentials
- Course/training names
- CHES numbers
- Hours field
- Miscellaneous text
- Training dates

### Technical Implementation
```php
// HTML decode and create safe filename
$name = html_entity_decode($name, ENT_QUOTES | ENT_HTML5, 'UTF-8');
$safe_name = sanitize_file_name($name);

// FPDF encoding helper
function fpdf_encode_text($text) {
    return iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
}

// Use safe name for file path, encoded name for display
$file_path = $upload_dir['path'] . "/certificate__".$safe_name."_".$course_id.".pdf";
$pdf->Cell($width, 0, fpdf_encode_text($name_with_credentials), 0, 1, 'C');
```

### Examples That Now Work
```
✅ José García (Spanish)
✅ François Lefèvre (French)
✅ João Silva (Portuguese)
✅ María José López (Spanish)
✅ John Smith / Jane Doe (slash in name)
✅ José/María García-López (combination)
```

### Benefits
- ✅ No more broken file paths from special characters
- ✅ International names display correctly
- ✅ HTML entities properly decoded
- ✅ Safe filesystem operations

### Documentation
- 📄 CHARACTER_HANDLING_FIX.md - Complete character handling guide

---

## Version 1.7.6 (January 6, 2026)
**Send Date Tracking & Filtering**

### New Features
- ✅ Automatic send date tracking with `successfully_sent_on` field
- ✅ Records timestamp when certificate successfully sent
- ✅ New filter option: "No Sent On Date"
- ✅ Easy identification of unsent certificates

### New ACF Field
- **Field Name:** `successfully_sent_on`
- **Type:** Text (auto-populated)
- **Location:** Attendee repeater
- **Format:** Y-m-d H:i:s (e.g., "2026-01-15 14:30:45")
- **Purpose:** Internal tracking only

### Filter Enhancement
Added "No Sent On Date" to status filter dropdown

### Documentation
- 📄 SENT_DATE_TRACKING.md - Send date tracking guide

---

## Version 1.7.5 (January 6, 2026)
**Certificate Layout & Centering Fix**

### Bug Fixes
- 🐛 Fixed course name centering (was slightly left-aligned)
- 🐛 Fixed miscellaneous text centering (was flush left)
- 🐛 Corrected MultiCell positioning for proper text centering

### Technical Changes
- Added calculated centering variables for clarity
- Proper X position calculation: `$centered_x = ($page_width - $text_limit) / 2`
- Course name now uses $centered_x (20mm) instead of left margin (15mm)
- Misc text now uses $centered_x for true centering
- Improved code documentation with margin/width calculations

### Code Improvements
```php
// New variables for better maintainability
$page_width = 279.4;
$left_margin = 15;
$right_margin = 15;
$text_limit = 239.4;
$centered_x = 20;  // Calculated for perfect centering
```

### Visual Result
- Course name perfectly centered
- Miscellaneous text perfectly centered
- Equal 20mm margins on left and right
- Professional certificate appearance

### Documentation
- 📄 CERTIFICATE_CENTERING_FIX.md - Complete centering guide with FPDF best practices

---

## Version 1.7.4 (January 6, 2026)
**Credentials Display Update**

### Changes
- ✅ Attendee credentials now display inline with name
- ✅ Format: "John Smith, Ph.D." instead of separate line
- ✅ Cleaner certificate layout
- ✅ Only shows comma and credentials if credentials field has value

### Technical Details
- Credentials concatenated with name: `$name . ', ' . $credentials`
- Conditional display: Only adds comma if credentials present
- Font remains bold 24pt (same as name)
- Centered alignment maintained

### Deprecated
- `certificate_credentials_position` field no longer used (kept for backward compatibility)
- Can be removed from ACF field groups if desired

### Certificate Layout
**Before:**
```
John Smith           (line 1, bold 24pt)
Ph.D.                (line 2, regular 16pt)
Introduction to...   (course name)
```

**After:**
```
John Smith, Ph.D.    (line 1, bold 24pt)
Introduction to...   (course name)
```

### Benefits
- More professional appearance
- Saves vertical space on certificate
- Credentials visually connected to name
- Matches common certificate formatting standards

---

## Version 1.7.3 (January 6, 2026)
**Email Message Default Population**

### New Features
- ✅ Email message field automatically populates with site-wide default
- ✅ Users can see the default message before customizing
- ✅ Placeholders visible in ACF field for easy editing
- ✅ Clear field to revert to site default

### User Experience
- **New trainings:** Default message appears in field automatically
- **Empty field:** Shows site default when editing
- **Custom message:** Preserved and displayed
- **Clear and save:** Reverts to showing default

### Implementation
- ACF `load_value` filter for `certificate_email_message`
- Only populates when field is empty
- No database changes - works with existing data
- Site default pulled from Settings on load

### Benefits
- Users know what the default message says
- Easier to customize (starts with working template)
- Placeholders visible for reference
- Less confusion about email content

### Documentation
- 📄 EMAIL_DEFAULT_POPULATION.md - Complete guide to new feature

---

## Version 1.7.2 (January 6, 2026)
**Customizable Hours Field Prefix**

### New Features
- ✅ Customizable prefix for hours field on certificates
- ✅ New ACF field: `hours_field_prefix` (text field)
- ✅ Per-training customization (each training can have different prefix)
- ✅ Default fallback to "Hours" when field is empty (generic, works for all use cases)

### Usage Examples
- "CE Hours: 5"
- "Contact Hours: 5"
- "CPE Credits: 3.5"
- "Training Hours: 8"
- "CEU Credits: 2"
- "Hours: 5" (default)

### Implementation
- Single text field per training post
- Automatic `: ` appended after prefix
- Only displays if attendee has hours value
- Default changed from hardcoded "CE Hours" to generic "Hours"

### Other Updates
- Plugin author updated to "KC Web Programmers"
- Plugin URI updated to kcwebprogrammers.com

### Documentation
- 📄 HOURS_FIELD_PREFIX.md - Full documentation
- 📄 HOURS_FIELD_PREFIX_QUICK_SETUP.md - Quick 5-minute setup guide

---

## Version 1.7.1 (January 6, 2026)
**PublishPress Optional Support + Bug Fixes**

### New Features
- ✅ PublishPress is now **optional** - plugin works with standard WordPress roles
- ✅ Automatic detection and fallback between PublishPress groups and WP roles
- ✅ Dynamic taxonomy term loading in Settings page (AJAX-based)
- ✅ Neutral "Select Taxonomy" default in dropdown

### Bug Fixes
- 🐛 Fixed fatal error when PublishPress not installed (`pp_get_groups_for_user()`)
- 🐛 Fixed taxonomy terms not loading when taxonomy changed in Settings
- 🐛 Fixed empty "Maps to..." dropdowns on new installations

### Improvements
- 📝 Clearer UI messaging about taxonomy dependency
- 📝 Better error handling and user feedback
- 📝 Warning notices when no taxonomy selected
- 📝 Console logging for debugging taxonomy loading

### Documentation
- 📄 Added PUBLISHPRESS_OPTIONAL_SUPPORT.md
- 📄 Updated UI text to be more generic (not PublishPress-specific)

---

## Version 1.7 (December 2025)
**Email Customization**

### New Features
- ✅ Site-wide default email message (configurable in Settings)
- ✅ Per-training custom email message override (ACF field)
- ✅ Per-training Reply-To email address (ACF field)
- ✅ Email placeholder system: `{course_name}`, `{course_center}`, `{attendee_name}`

### Settings
- New "Email Settings" tab in admin Settings page
- Large textarea for default message
- HTML support with wp_kses_post sanitization
- Inline placeholder documentation

### ACF Fields Required
```
certificate_email_message (textarea, optional)
certificate_reply-to_email_address (email, optional)
```

### Documentation
- 📄 EMAIL_CUSTOMIZATION_SETUP.md

---

## Version 1.6 (December 2025)
**Admin Settings Page**

### New Features
- ✅ Database-driven configuration (no more hardcoded arrays)
- ✅ Admin Settings page: Certificate Generator → Settings
- ✅ Visual role-to-taxonomy mapping interface
- ✅ Dynamic taxonomy selection
- ✅ Add/remove mapping rows with JavaScript

### Configuration
- Moved `$role_group_mapping` from code to wp_options
- Moved taxonomy selection from code to database
- Settings stored in: `certificate_generator_settings`

### Settings Structure
```php
array(
    'role_group_mappings' => array('role_key' => 'taxonomy_slug'),
    'taxonomy_for_filtering' => 'group',
    'enable_network_filtering' => true,
    'default_email_message' => '...'
)
```

### Security
- Three-layer protection: menu capability, function check, nonce verification
- Capability required: `manage_options` (administrator only)

### Bug Fixes
- 🐛 Fixed uniqid() called twice per row (splitting role/group into separate entries)

### Documentation
- 📄 v1.6_SETTINGS_MIGRATION_GUIDE.md
- 📄 v1.6-release-notes.txt

---

## Version 1.5 (December 2025)
**Status Tracking System**

### New Features
- ✅ 13 comprehensive status codes for certificate delivery tracking
- ✅ ACF field integration for status storage
- ✅ Filtering interface by status
- ✅ CSV export with status information

### Status Codes
```
pending, sent, failed, invalid_email, 
domain_error, no_mailbox, rate_limited, 
spam_blocked, bounced, duplicate, 
skipped, manually_sent, unknown_error
```

### ACF Fields Required
```
certificate_status (select, 13 options)
certificate_status_details (text, optional)
```

### Documentation
- 📄 STATUS_FILTERING_GUIDE.md

---

## Version 1.4 (December 2025)
**Batch Processing Fixes**

### Bug Fixes
- 🐛 Fixed batch processing to properly handle all attendees
- 🐛 Fixed email validation
- 🐛 Improved error handling

### Improvements
- Better logging
- More reliable batch operations

### Documentation
- Full details in transcript: /mnt/transcripts/2025-12-19-21-59-05-certificate-plugin-batch-fix-v14.txt

---

## Version 1.0-1.3 (Earlier)
**Core Functionality**

### Features
- Certificate generation from templates
- Email delivery with attachments
- ACF integration for attendee management
- Course/training custom post type support
- Basic admin interface

---

## Migration Paths

### From v1.6 to v1.7
1. Add two new ACF fields to Training post type
2. Configure default email message in Settings → Email Settings
3. Optionally customize per-training messages

### From v1.5 to v1.6
1. Note existing hardcoded role mappings (if any)
2. Install v1.6
3. Go to Settings and recreate mappings via UI
4. Select appropriate taxonomy
5. Save settings

### From v1.7 to v1.7.1
- No migration needed
- Plugin will automatically detect PublishPress presence
- Existing PublishPress configurations continue to work
- Can optionally switch to WordPress roles if desired

---

## Key Files & Locations

### Main Plugin
- `course-certificate-generator-fixed.php` (1,976 lines)

### Documentation
- `VERSION_HISTORY.md` (this file)
- `PUBLISHPRESS_OPTIONAL_SUPPORT.md`
- `EMAIL_CUSTOMIZATION_SETUP.md`
- `v1.6_SETTINGS_MIGRATION_GUIDE.md`
- `STATUS_FILTERING_GUIDE.md`
- `release_log.txt`

### Transcripts
- `/mnt/transcripts/2026-01-06-20-57-45-certificate-plugin-v16-settings-email-customization.txt`
- `/mnt/transcripts/2025-12-19-21-59-05-certificate-plugin-batch-fix-v14.txt`

---

## Known Limitations

### Email Validation
- Cannot detect non-existent mailboxes on valid domains
- Requires Post SMTP logs for detailed delivery tracking

### Settings Interface
- Single large file (future: refactor to classes)
- Placeholders not yet available in subject line

### Performance
- Settings cached in wp_options (fast)
- No impact on certificate generation speed
- Taxonomy terms queried only on settings page

---

## System Requirements

### WordPress
- WordPress 5.0 or higher
- Custom post type: `training`

### Required Plugins
- Advanced Custom Fields (ACF) Pro

### Optional Plugins
- PublishPress (for group-based filtering)
- Post SMTP (for enhanced email tracking)

### PHP
- PHP 7.4 or higher recommended
- Extensions: GD or Imagick (for PDF generation)

---

## Support & Troubleshooting

### Debug Mode
Add `?debug=1` to URL to see:
- Current user roles/groups
- Role-based filtering status
- Certificate generation details

### Common Issues

**"No roles showing in dropdown"**
- Check PublishPress activation (if using PP groups)
- Verify WordPress roles exist
- Check debug.log for errors

**"Filtering not working"**
- Verify role mappings saved
- Check user has correct role
- Verify taxonomy terms assigned to posts

**"Fatal error: pp_get_groups_for_user"**
- Should not occur in v1.7.1+
- Update to latest version
- Verify function wrapped in function_exists()

---

## Contributors
- Adam Murray (Draft Horse Studio)
- Development assistance: Claude (Anthropic)

---

## License
GPL2
