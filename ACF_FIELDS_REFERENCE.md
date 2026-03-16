# Certificate Generator - Complete ACF Fields Reference

## Overview
This document lists ALL ACF fields required and optional for the Certificate Generator plugin (v1.7.2).

## Training Post Type Fields

### Required Certificate Fields

#### Certificate Background
- **Field Name:** `certificate_background`
- **Field Type:** Image
- **Required:** Yes
- **Description:** Background image for the certificate (typically a template)
- **Return Format:** Image Array or Image URL

#### Training Date
- **Field Name:** `training_date`
- **Field Type:** Text
- **Required:** Yes
- **Description:** Date of the training (format: "February 8, 2025")
- **Note:** Used in certificate and for file naming

#### Attendees Repeater
- **Field Name:** `attendees`
- **Field Type:** Repeater
- **Required:** Yes
- **Description:** List of all attendees for this training
- **Sub-fields:** See "Attendee Sub-Fields" section below

### Certificate Positioning Fields (Optional)

These fields control where text appears on the certificate. All are optional with sensible defaults.

#### Name Position
- **Field Name:** `certificate_name_position`
- **Field Type:** Number
- **Default:** 105
- **Description:** Y-axis position for attendee name

#### Course Position
- **Field Name:** `certificate_course_position`
- **Field Type:** Number
- **Default:** 128
- **Description:** Y-axis position for course/training name

#### Date Position
- **Field Name:** `certificate_date_position`
- **Field Type:** Number
- **Default:** 138
- **Description:** Y-axis position for training date

#### Credentials Position
- **Field Name:** `certificate_credentials_position`
- **Field Type:** Number
- **Default:** 146
- **Description:** Y-axis position for attendee credentials
- **Status:** DEPRECATED as of v1.7.4 (credentials now display inline with name)
- **Note:** Field kept for backward compatibility but no longer used

#### CHES Position
- **Field Name:** `certificate_ches_position`
- **Field Type:** Number
- **Default:** 153
- **Description:** Y-axis position for CHES number

#### Hours Position
- **Field Name:** `certificate_hours_position`
- **Field Type:** Number
- **Default:** 160
- **Description:** Y-axis position for hours/credits

#### Misc Text Position
- **Field Name:** `certificate_misc_text_position`
- **Field Type:** Number
- **Default:** 180
- **Description:** Y-axis position for miscellaneous text

### Certificate Content Fields (Optional)

#### Misc Text
- **Field Name:** `certificate_misc_text`
- **Field Type:** Text
- **Required:** No
- **Description:** Additional text to appear on certificate (e.g., accreditation info)

#### Hours Field Prefix (v1.7.2)
- **Field Name:** `hours_field_prefix`
- **Field Type:** Text
- **Required:** No
- **Default:** "Hours" (if empty)
- **Description:** Customizable prefix for hours value (e.g., "CE Hours", "Contact Hours", "CPE Credits")
- **Instructions:** "Enter text to display before hours. Leave blank for default 'Hours'."
- **Example Values:** 
  - "CE Hours"
  - "Contact Hours"
  - "CPE Credits"
  - "Training Hours"
  - "CEU Credits"

### Email Customization Fields (v1.7, Optional)

#### Email Message
- **Field Name:** `certificate_email_message`
- **Field Type:** Textarea
- **Required:** No
- **Description:** Custom email message for this training (overrides site-wide default)
- **Default Behavior (v1.7.3+):** Automatically populates with site-wide default message from Settings
- **Instructions:** "Customize the email message for this training. Placeholders: {course_name}, {course_center}, {attendee_name}. Leave as-is to use site default, or customize for this training."
- **Placeholders:** `{course_name}`, `{course_center}`, `{attendee_name}`
- **Note:** Field shows default on empty/new posts; custom messages override site default

#### Reply-To Email
- **Field Name:** `certificate_reply-to_email_address`
- **Field Type:** Email
- **Required:** No
- **Description:** Reply-To address for certificate emails from this training

---

## Attendee Sub-Fields (in Repeater)

### Required Sub-Fields

#### Attendee Name
- **Field Name:** `attendee`
- **Field Type:** Text
- **Required:** Yes
- **Description:** Full name of the attendee (appears on certificate)

#### Email Address
- **Field Name:** `email_address`
- **Field Type:** Email
- **Required:** Yes
- **Description:** Email address to send certificate to

### Optional Sub-Fields

#### Credentials
- **Field Name:** `attendee_credentials`
- **Field Type:** Text
- **Required:** No
- **Description:** Professional credentials (e.g., "MPH, CHES", "Ph.D.", "MSW")
- **Display:** Shows inline with name on certificate: "John Smith, Ph.D." (v1.7.4+)
- **Note:** Only displays if field has value; comma automatically added

#### CHES Number
- **Field Name:** `attendee_ches`
- **Field Type:** Text
- **Required:** No
- **Description:** CHES certification number

#### Hours
- **Field Name:** `attendee_hours`
- **Field Type:** Number
- **Required:** No
- **Description:** Number of hours/credits earned (appears with prefix on certificate)

### Status Tracking Sub-Fields (v1.5)

#### Certificate Status
- **Field Name:** `certificate_status`
- **Field Type:** Select
- **Required:** No
- **Default:** "pending"
- **Options:**
  - pending
  - sent
  - failed
  - invalid_email
  - domain_error
  - no_mailbox
  - rate_limited
  - spam_blocked
  - bounced
  - duplicate
  - skipped
  - manually_sent
  - unknown_error

#### Status Details
- **Field Name:** `certificate_status_details`
- **Field Type:** Text
- **Required:** No
- **Description:** Additional details or error message about status

---

## Quick Setup Checklist

### Minimum Required Fields
- ✅ `certificate_background` (Image) - on Training
- ✅ `training_date` (Text) - on Training
- ✅ `attendees` (Repeater) - on Training
  - ✅ `attendee` (Text) - in repeater
  - ✅ `email_address` (Email) - in repeater

### Recommended Optional Fields
- 📋 `certificate_status` (Select) - for tracking
- 📋 `certificate_status_details` (Text) - for error details
- 📋 `hours_field_prefix` (Text) - for custom hours label (default: "Hours")
- 📋 `attendee_hours` (Number) - in repeater

### Full Feature Set
Add all fields listed above for complete functionality.

---

## Field Groups Organization

### Suggested Structure

**Field Group: "Certificate Configuration"**
- certificate_background
- certificate_misc_text
- training_date
- hours_field_prefix (v1.7.2)
- certificate_email_message (v1.7)
- certificate_reply-to_email_address (v1.7)

**Field Group: "Certificate Layout Positions"**
- certificate_name_position
- certificate_course_position
- certificate_date_position
- certificate_credentials_position
- certificate_ches_position
- certificate_hours_position
- certificate_misc_text_position

**Field Group: "Training Attendees"**
- attendees (Repeater)
  - attendee
  - email_address
  - attendee_credentials
  - attendee_ches
  - attendee_hours
  - certificate_status
  - certificate_status_details

---

## Version-Specific Fields

### Added in v1.5 (Status Tracking)
- certificate_status
- certificate_status_details

### Added in v1.7 (Email Customization)
- certificate_email_message
- certificate_reply-to_email_address

### Added in v1.7.2 (Hours Prefix)
- hours_field_prefix

---

## Import/Export

### ACF Export Format
You can export these field groups as PHP or JSON for easy setup on new sites.

### Field Keys
When importing, ensure field keys are unique. ACF generates these automatically when creating fields via the UI.

---

## Troubleshooting

### "Certificate not generating"
- Verify `certificate_background` has an image
- Check `training_date` is filled in
- Ensure at least one attendee exists

### "Email not sending"
- Verify `email_address` in attendee repeater
- Check `certificate_status` field exists for tracking

### "Hours not showing on certificate"
- Verify `attendee_hours` has a value
- Check `hours_field_prefix` (optional, defaults to "Hours")
- Confirm `certificate_hours_position` is reasonable (default 160)

### "Custom email not working"
- Add `certificate_email_message` field (v1.7+)
- Configure default in Settings page
- Use placeholders: {course_name}, {course_center}, {attendee_name}

---

## Related Documentation
- HOURS_FIELD_PREFIX.md - Hours prefix customization details
- HOURS_FIELD_PREFIX_QUICK_SETUP.md - Quick setup for hours prefix
- EMAIL_CUSTOMIZATION_SETUP.md - Email customization guide
- STATUS_FILTERING_GUIDE.md - Status tracking guide
- VERSION_HISTORY.md - Complete changelog
