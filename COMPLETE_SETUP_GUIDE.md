# Certificate Generator - Complete Setup Guide

## Version: 1.7.9

This guide will walk you through setting up the Certificate Generator plugin from scratch, including all required custom post types, ACF fields, and configuration.

---

## Table of Contents
1. [Requirements](#requirements)
2. [Custom Post Type Setup](#custom-post-type-setup)
3. [Taxonomy Setup (Optional)](#taxonomy-setup-optional)
4. [ACF Field Groups](#acf-field-groups)
5. [Plugin Settings](#plugin-settings)
6. [Testing Your Setup](#testing-your-setup)
7. [Troubleshooting](#troubleshooting)

---

## Requirements

### WordPress Environment
- WordPress 5.0 or higher
- PHP 7.4 or higher
- PHP extensions: `iconv` (for character encoding), `GD` or `Imagick` (for PDF generation)

### Required Plugins
- **Advanced Custom Fields (ACF) Pro** - For custom fields
- **Certificate Generator** - This plugin

### Optional Plugins
- **PublishPress** - For advanced group/role management (not required as of v1.7.1)
- **Post SMTP** - For enhanced email tracking and delivery

---

## Custom Post Type Setup

### Step 1: Register 'training' Post Type

The plugin requires a custom post type called **`training`**. You can register this using a plugin like **Custom Post Type UI** or by adding code to your theme's `functions.php`.

#### Option A: Using Custom Post Type UI Plugin
1. Install **Custom Post Type UI** plugin
2. Go to **CPT UI → Add/Edit Post Types**
3. Configure:
   ```
   Post Type Slug: training
   Plural Label: Trainings
   Singular Label: Training
   
   Supports:
   ☑ Title
   ☑ Editor
   ☐ Excerpt (optional)
   ☐ Custom Fields (handled by ACF)
   
   Settings:
   ☑ Public: Yes
   ☑ Show in Menu: Yes
   Menu Icon: dashicons-welcome-learn-more (or your choice)
   ```

#### Option B: Code in functions.php
Add this to your theme's `functions.php`:

```php
function register_training_post_type() {
    $args = array(
        'labels' => array(
            'name' => 'Trainings',
            'singular_name' => 'Training',
            'add_new' => 'Add New Training',
            'add_new_item' => 'Add New Training',
            'edit_item' => 'Edit Training',
            'new_item' => 'New Training',
            'view_item' => 'View Training',
            'search_items' => 'Search Trainings',
            'not_found' => 'No trainings found',
            'not_found_in_trash' => 'No trainings found in Trash'
        ),
        'public' => true,
        'has_archive' => true,
        'show_in_menu' => true,
        'menu_icon' => 'dashicons-welcome-learn-more',
        'supports' => array('title', 'editor'),
        'rewrite' => array('slug' => 'training'),
    );
    
    register_post_type('training', $args);
}
add_action('init', 'register_training_post_type');
```

### Step 2: Verify Post Type
1. Go to WordPress admin
2. You should see **Trainings** in the left menu
3. Try creating a test training to verify it works

---

## Taxonomy Setup (Optional)

**Only needed if using role-based filtering!** Skip this section if you disabled "Enable Role-Based Filtering" in plugin settings.

### Register Taxonomy for Filtering

You need a taxonomy to group trainings. Common names: `group`, `region`, `network`, `group-programs`.

#### Option A: Using Custom Post Type UI
1. Go to **CPT UI → Add/Edit Taxonomies**
2. Configure:
   ```
   Taxonomy Slug: group (or your preferred name)
   Plural Label: Groups
   Singular Label: Group
   
   Attach to Post Type:
   ☑ training
   
   Settings:
   ☑ Hierarchical: Yes
   ☑ Show in Menu: Yes
   ```

#### Option B: Code in functions.php
```php
function register_training_taxonomy() {
    $args = array(
        'labels' => array(
            'name' => 'Groups',
            'singular_name' => 'Group',
            'search_items' => 'Search Groups',
            'all_items' => 'All Groups',
            'edit_item' => 'Edit Group',
            'update_item' => 'Update Group',
            'add_new_item' => 'Add New Group',
            'new_item_name' => 'New Group Name',
        ),
        'hierarchical' => true,
        'show_in_menu' => true,
        'show_admin_column' => true,
    );
    
    register_taxonomy('group', array('training'), $args);
}
add_action('init', 'register_training_taxonomy');
```

### Add Taxonomy Terms

Create the terms (groups/regions) you need:
1. Go to **Trainings → Groups** (or your taxonomy name)
2. Add terms like:
   - Mid America PTTC
   - Great Lakes PTTC
   - Region 1
   - etc.

---

## ACF Field Groups

You need to create ACF field groups for the Training post type. Below are the minimum required fields and recommended optional fields.

### Field Group 1: Certificate Configuration

**Location Rule:** Post Type is equal to Training

#### Required Fields

##### 1. Certificate Background
```
Field Label: Certificate Background
Field Name: certificate_background
Field Type: Image
Required: Yes
Return Format: Image Array (recommended) or Image URL
Instructions: Upload the certificate template background image
```

##### 2. Training Date
```
Field Label: Training Date
Field Name: training_date
Field Type: Text
Required: Yes
Instructions: Enter date in format: "February 8, 2025"
Placeholder: Month Day, Year
```

##### 3. Attendees
```
Field Label: Attendees
Field Name: attendees
Field Type: Repeater
Required: Yes
Button Label: Add Attendee
Layout: Table or Block
```

**Attendee Sub-Fields (within repeater):**

**Required:**
```
1. Attendee Name
   Field Label: Attendee
   Field Name: attendee
   Field Type: Text
   Required: Yes

2. Email Address
   Field Label: Email Address
   Field Name: attendee_email_address
   Field Type: Email
   Required: Yes
```

**Recommended:**
```
3. Hours
   Field Label: Hours
   Field Name: attendee_hours
   Field Type: Number
   
4. Credentials
   Field Label: Credentials
   Field Name: attendee_credentials
   Field Type: Text
   Instructions: e.g., "MPH, CHES"
   
5. CHES Number
   Field Label: CHES Number
   Field Name: attendee_ches
   Field Type: Text
   
6. Certificate Status
   Field Label: Certificate Status
   Field Name: certificate_status
   Field Type: Select
   Choices:
      pending : Pending
      sent : Sent
      failed : Failed
      invalid_email : Invalid Email
      domain_error : Domain Error
      no_mailbox : No Mailbox
      rate_limited : Rate Limited
      spam_blocked : Spam Blocked
      bounced : Bounced
      duplicate : Duplicate
      skipped : Skipped
      manually_sent : Manually Sent
      unknown_error : Unknown Error
   Default: pending
   
7. Status Details
   Field Label: Status Details
   Field Name: certificate_status_details
   Field Type: Text
   
8. Successfully Sent On (v1.7.6+)
   Field Label: Successfully Sent On
   Field Name: successfully_sent_on
   Field Type: Text
   Instructions: Auto-filled when certificate sent
   Readonly: Yes (optional)
```

#### Optional Fields

##### Certificate Positioning
```
Field Label: Certificate Name Position
Field Name: certificate_name_position
Field Type: Number
Default: 105
Instructions: Y-axis position for attendee name

Field Label: Certificate Course Position
Field Name: certificate_course_position
Field Type: Number
Default: 128

Field Label: Certificate Date Position
Field Name: certificate_date_position
Field Type: Number
Default: 138

Field Label: Certificate CHES Position
Field Name: certificate_ches_position
Field Type: Number
Default: 153

Field Label: Certificate Hours Position
Field Name: certificate_hours_position
Field Type: Number
Default: 160

Field Label: Certificate Misc Text Position
Field Name: certificate_misc_text_position
Field Type: Number
Default: 180
```

##### Certificate Content
```
Field Label: Certificate Miscellaneous Text
Field Name: certificate_misc_text
Field Type: Text
Instructions: Additional text for certificate (e.g., accreditation info)

Field Label: Hours Field Prefix (v1.7.2+)
Field Name: hours_field_prefix
Field Type: Text
Default: Hours
Instructions: Text before hours value. Leave blank for "Hours"
Placeholder: Hours
```

##### Email Customization (v1.7+)
```
Field Label: Certificate Email Message
Field Name: certificate_email_message
Field Type: Textarea
Instructions: Custom email for this training. Placeholders: {course_name}, {course_center}, {attendee_name}

Field Label: Reply-To Email Address
Field Name: certificate_reply-to_email_address
Field Type: Email
Instructions: Reply-To address for certificate emails
```

---

## Plugin Settings

After installing the plugin and setting up ACF fields:

### Access Settings
1. Go to **Certificate Generator → Settings**

### Tab 1: Role & Access Control

#### Enable Role-Based Filtering (Optional)
```
☐ Uncheck if all users should see all trainings (simple setup)
☑ Check if you want role-based filtering
```

**If filtering enabled:**

##### Taxonomy for Filtering
```
Select the taxonomy you created earlier (e.g., "group")
```

##### Role to Group Mappings
```
Map WordPress roles or PublishPress groups to taxonomy terms

Example:
User Role: editor → Maps to: mid-america-pttc
User Role: great_lakes_coordinator → Maps to: great-lakes-pttc
```

**Click "+ Add Mapping"** to add more mappings

### Tab 2: Email Settings

```
Default Email Message:
Enter your default message template

Available Placeholders:
{course_name} - Training title
{course_center} - Regional center
{attendee_name} - Recipient name

Example:
Thank you for participating in {course_name}, hosted by the {course_center}.
Attached is your certificate, awarded to {attendee_name}.
```

### Save Settings
Click **"Save Settings"** button at bottom

---

## Testing Your Setup

### Test 1: Create a Training
1. Go to **Trainings → Add New**
2. Enter title: "Test Training"
3. Fill in required fields:
   - Certificate Background: Upload test image
   - Training Date: "March 8, 2026"
   - Add one attendee:
     - Name: "Test User"
     - Email: your-email@example.com
     - Hours: 5

4. Publish the training

### Test 2: Generate Certificate
1. Go to **Certificate Generator**
2. Select your test training from dropdown
3. Select "All" attendees
4. Click "Generate & Send Certificates"
5. Check your email for the certificate

### Test 3: Verify Certificate Content
Open the PDF and verify:
- ✅ Background image displays
- ✅ Attendee name appears correctly
- ✅ Training title appears
- ✅ Date is correct
- ✅ Hours display with prefix (e.g., "Hours: 5")

---

## Troubleshooting

### "No trainings found"
- Check that 'training' post type is registered
- Verify you have published trainings (not drafts)
- If using filtering, check role mappings are correct

### "No attendees found"
- Check ACF field `attendees` exists and is named correctly
- Verify field is a Repeater type
- Check sub-fields `attendee` and `attendee_email_address` exist

### "Certificate background not showing"
- Verify image is uploaded to `certificate_background` field
- Check image file is accessible
- Look in debug.log for image loading errors

### "Emails not sending"
- Check email addresses are valid
- Verify WordPress email is configured correctly
- Consider installing Post SMTP plugin for better email delivery
- Check status field for error details

### "Diacritics not displaying"
- Verify server has `iconv` PHP extension
- Check PHP version is 7.4 or higher
- See CHARACTER_HANDLING_FIX.md for details

### "Status filter not working"
- Verify you're using plugin v1.7.8 or later
- Check `certificate_status` field exists in attendees repeater
- Try refreshing the page after selecting filter

---

## Quick Setup Checklist

Use this checklist to ensure everything is configured:

### WordPress Setup
- ☐ WordPress 5.0+ installed
- ☐ PHP 7.4+ with iconv extension
- ☐ ACF Pro plugin activated

### Post Type
- ☐ 'training' custom post type registered
- ☐ Can create new trainings in admin

### Taxonomy (if using filtering)
- ☐ Taxonomy registered (e.g., 'group')
- ☐ Taxonomy terms created
- ☐ Taxonomy assigned to 'training' post type

### ACF Fields
- ☐ Field group for Training post type created
- ☐ certificate_background (Image) - Required
- ☐ training_date (Text) - Required
- ☐ attendees (Repeater) - Required
  - ☐ attendee (Text) - Required
  - ☐ attendee_email_address (Email) - Required
  - ☐ attendee_hours (Number) - Recommended
  - ☐ attendee_credentials (Text) - Optional
  - ☐ certificate_status (Select) - Recommended
  - ☐ successfully_sent_on (Text) - Recommended

### Plugin Configuration
- ☐ Plugin activated
- ☐ Settings configured (Certificate Generator → Settings)
- ☐ Role-based filtering enabled/disabled as needed
- ☐ Default email message configured

### Testing
- ☐ Test training created with all fields
- ☐ Test certificate generated successfully
- ☐ Certificate received via email
- ☐ PDF displays correctly with all content

---

## Additional Resources

- **ACF_FIELDS_REFERENCE.md** - Complete field reference
- **VERSION_HISTORY.md** - Plugin changelog
- **CHARACTER_HANDLING_FIX.md** - Diacritic support guide
- **SENT_DATE_TRACKING.md** - Send date tracking feature
- **STATUS_FILTERING_GUIDE.md** - Status filter usage

---

## Support

For issues:
1. Check this setup guide
2. Review troubleshooting section
3. Check debug.log for error messages
4. Verify all requirements are met
5. Review version-specific documentation

---

## Version Notes

This setup guide is for version **1.7.9** of the Certificate Generator plugin.

### Recent Version Features:
- v1.7.9 - Role-based filtering now optional
- v1.7.8 - Status filter actually filters generation
- v1.7.7 - Character handling & diacritic support
- v1.7.6 - Send date tracking
- v1.7.2 - Customizable hours prefix

For complete version history, see VERSION_HISTORY.md
