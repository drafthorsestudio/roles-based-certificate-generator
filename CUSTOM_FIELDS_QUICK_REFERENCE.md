# Certificate Generator - Custom Post Type & Fields Quick Reference

## 🎯 One-Page Setup Reference (v1.7.9)

---

## Custom Post Type Required

### Post Type: `training`

**Minimum Configuration:**
```
Slug: training
Plural: Trainings
Singular: Training
Public: Yes
Supports: title, editor
```

**How to Register:**
- Use **Custom Post Type UI** plugin, OR
- Add code to `functions.php` (see COMPLETE_SETUP_GUIDE.md)

---

## ACF Field Groups Required

### Field Group: Certificate Configuration
**Location:** Post Type is equal to `training`

---

## 📋 Minimum Required Fields

These 3 fields are **absolutely required** for the plugin to work:

### 1. Certificate Background
```
Field Name: certificate_background
Type: Image
Required: Yes
```

### 2. Training Date
```
Field Name: training_date
Type: Text
Required: Yes
Format: "February 8, 2025"
```

### 3. Attendees Repeater
```
Field Name: attendees
Type: Repeater
Required: Yes
```

**Attendees Sub-Fields (Required):**
```
attendee                    | Text  | Attendee name
attendee_email_address      | Email | Email address
```

**That's it!** With these 3 fields, the plugin will generate basic certificates.

---

## 🎨 Recommended Optional Fields

### Attendee Sub-Fields (Add to attendees repeater)

```
Field Name                  | Type   | Purpose
----------------------------|--------|----------------------------------
attendee_hours              | Number | Hours/credits earned
attendee_credentials        | Text   | Professional credentials (MPH, etc.)
attendee_ches               | Text   | CHES certification number
certificate_status          | Select | Tracking (pending/sent/failed)
certificate_status_details  | Text   | Error messages
successfully_sent_on        | Text   | Auto-filled send timestamp
```

### Training-Level Optional Fields

```
Field Name                         | Type   | Purpose
-----------------------------------|--------|---------------------------
certificate_misc_text              | Text   | Extra text on certificate
hours_field_prefix                 | Text   | Custom hours label
certificate_email_message          | Textarea | Custom email per training
certificate_reply-to_email_address | Email  | Reply-To address
```

### Certificate Positioning (Advanced)

```
Field Name                      | Type   | Default | Purpose
--------------------------------|--------|---------|------------------
certificate_name_position       | Number | 105     | Name Y position
certificate_course_position     | Number | 128     | Course Y position
certificate_date_position       | Number | 138     | Date Y position
certificate_ches_position       | Number | 153     | CHES Y position
certificate_hours_position      | Number | 160     | Hours Y position
certificate_misc_text_position  | Number | 180     | Misc text Y position
```

---

## 🔐 Taxonomy Setup (Only if Using Role-Based Filtering)

**Skip this if you disabled "Enable Role-Based Filtering" in settings!**

### Custom Taxonomy for Filtering

```
Taxonomy Slug: group (or your choice)
Plural: Groups
Singular: Group
Hierarchical: Yes
Attach to: training
```

**Example Terms:**
- mid-america-pttc
- great-lakes-pttc
- region-1

---

## 📊 Certificate Status Field Values

If using the `certificate_status` field, these are the valid choices:

```
Value           | Label
----------------|----------------
pending         | Pending
sent            | Sent
failed          | Failed
invalid_email   | Invalid Email
domain_error    | Domain Error
no_mailbox      | No Mailbox
rate_limited    | Rate Limited
spam_blocked    | Spam Blocked
bounced         | Bounced
duplicate       | Duplicate
skipped         | Skipped
manually_sent   | Manually Sent
unknown_error   | Unknown Error
```

---

## 🚀 Quick Start: 5-Minute Setup

### Step 1: Register Post Type (2 min)
```
Install Custom Post Type UI plugin
Create post type 'training'
```

### Step 2: Create ACF Fields (3 min)
```
Create field group for training post type
Add 3 required fields:
  - certificate_background (Image)
  - training_date (Text)
  - attendees (Repeater)
    - attendee (Text)
    - attendee_email_address (Email)
```

### Step 3: Test
```
Create a training
Upload background image
Add training date
Add one attendee
Generate certificate
```

**Done!** You have a working certificate generator.

---

## 📈 Recommended Setup (Production-Ready)

Add these fields for a complete, professional setup:

**In attendees repeater:**
```
✅ attendee_hours
✅ attendee_credentials
✅ attendee_ches
✅ certificate_status
✅ certificate_status_details
✅ successfully_sent_on
```

**On training post:**
```
✅ certificate_misc_text
✅ hours_field_prefix
✅ certificate_email_message
✅ certificate_reply-to_email_address
```

**Benefits:**
- ✅ Full status tracking
- ✅ Custom emails per training
- ✅ Professional credentials display
- ✅ Audit trail with send dates
- ✅ Detailed error reporting

---

## 🔍 Field Name Verification

**Critical:** ACF field names must match EXACTLY. Use these exact names:

```
✅ certificate_background       (not: cert_background)
✅ training_date                 (not: date or training-date)
✅ attendees                     (not: attendee_list)
✅ attendee                      (not: attendee_name)
✅ attendee_email_address        (not: email or attendee_email)
✅ attendee_hours                (not: hours)
✅ certificate_status            (not: status)
```

**How to Check:**
1. Go to ACF → Field Groups
2. Edit your Training field group
3. Check "Field Name" column matches above exactly

---

## 📝 ACF Export/Import

### Export Your Fields (Backup)
1. ACF → Field Groups
2. Select your Training field group
3. Tools → Export Field Groups
4. Choose PHP or JSON
5. Save file

### Import Fields (New Site)
1. ACF → Tools → Import Field Groups
2. Upload your export file
3. Import

**Recommended:** Use ACF JSON sync feature for automatic field syncing between environments.

---

## 🛠️ Debugging Field Issues

### Certificate not generating?
```bash
Check WordPress debug.log for:
"Certificate background field not found"
→ Verify certificate_background field exists

"No attendees found"
→ Verify attendees repeater exists

"Attendee name or email missing"
→ Check attendee and attendee_email_address sub-fields
```

### Email not sending?
```bash
Check status field for error codes:
invalid_email → Bad email format
domain_error → Domain doesn't exist
no_mailbox → Email address doesn't exist
```

### Fields not showing in admin?
```bash
Check:
1. Field group location rule = "Post Type is equal to training"
2. Field group is Active (not draft)
3. Cleared WordPress cache
```

---

## 📚 Full Documentation

For complete setup instructions, see:
- **COMPLETE_SETUP_GUIDE.md** - Step-by-step installation
- **ACF_FIELDS_REFERENCE.md** - Detailed field reference
- **VERSION_HISTORY.md** - Feature changelog

---

## Version: 1.7.9

Last Updated: January 6, 2026
