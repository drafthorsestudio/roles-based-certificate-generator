# v1.7.12 Deployment Guide - Separate Email Settings Menu

## What's New

1. **Separate Email Settings Menu Item** - Better permission management
2. **New Placeholder:** `{course_administrator}` (replaces `{course_center}`)
3. **Global Email Configuration** - Sender name and email address

## 5-Minute Deployment

### Step 1: Upload Plugin
- Download: `course-certificate-generator-v1.7.12.php`
- Upload to: `/wp-content/plugins/course-certificate-generator/`
- Replace existing file
- No deactivation needed

### Step 2: Verify Menu Items
1. Go to: **Certificate Generator** menu
2. You should see:
   - Certificate Generator (main generator)
   - Settings (admin only)
   - Email Settings (new menu item)

### Step 3: Configure Email Settings
**As Administrator:**
1. Go to: **Certificate Generator → Email Settings**
2. Fill in:
   - **Email Sender Name** (optional - defaults to site name)
   - **Email Sender Email** (optional - defaults to admin email)
   - Verify **Default Email Message** uses `{course_administrator}`
3. Click: **Save Email Settings**

### Step 4: Test
1. Generate a test certificate
2. Verify email appears from correct sender
3. Check placeholder shows correct taxonomy value

---

## Menu Structure (After v1.7.12)

**For Administrators:**
```
Certificate Generator
├─ Certificate Generator (main page)
├─ Settings (Role & Access Control - admin only)
└─ Email Settings (email configuration - shared)
```

**For Role-Based Users:**
```
Certificate Generator
├─ Certificate Generator (main page)
└─ Email Settings (view configuration)
```

---

## Capability Assignments

| Menu Item | Capability | Who Sees It |
|---|---|---|
| Certificate Generator | manage_certificates | Admins + role-based users |
| Settings | manage_options | Admins only |
| Email Settings | manage_certificates | Admins + role-based users |

---

## Configuration Guide

### Email Settings Menu (Visible to All Users)

**Location:** Certificate Generator → Email Settings

**Fields:**
1. **Default Email Message**
   - Main email body sent with certificates
   - Use placeholders: {course_name}, {course_administrator}, {attendee_name}
   - HTML supported

2. **Email Sender Name**
   - Display name for emails (e.g., "Training Department")
   - Falls back to site name if blank

3. **Email Sender Email**
   - SendGrid-authorized address or custom email
   - Falls back to admin email if blank

### Settings Menu (Admin Only)

**Location:** Certificate Generator → Settings

**Contains:**
- Role-based filtering setup
- Taxonomy configuration
- Role-to-group mappings

---

## SendGrid Integration

1. Verify SendGrid sender address is authorized
2. Enter in **Email Sender Email** field
3. Emails will be sent from that address
4. No additional configuration needed

**Example:**
- Email Sender Name: "Training Department"
- Email Sender Email: `certificates@sendgrid.example.com`

---

## User Workflow Examples

### Administrator Setup
```
1. Go to Certificate Generator → Settings
   └─ Configure role mappings and taxonomy

2. Go to Certificate Generator → Email Settings
   └─ Configure sender name/email and message

3. All trainings use these global settings
```

### Role-Based User Review
```
1. Go to Certificate Generator → Email Settings
   └─ View what sender and message are configured

2. Cannot modify these settings (admin only)

3. Can see what will be sent to attendees
```

---

## Placeholders Available

| Placeholder | What It Shows |
|---|---|
| {course_name} | Training course title |
| {course_administrator} | Taxonomy term (your configured grouping) |
| {attendee_name} | Person receiving the certificate |

### Example Message
```
Hello {attendee_name}

Thank you for participating in {course_name}, 
hosted by the {course_administrator}.

Attached is your certificate...
```

**Results in:**
```
Hello John Smith

Thank you for participating in Health Training 2025, 
hosted by the Northeast Regional Center.

Attached is your certificate...
```

---

## Fallback Behavior

**If Email Sender Name is blank:**
- Emails appear from: [Site Name] <email@example.com>

**If Email Sender Email is blank:**
- Emails appear from: [Custom Name] <admin@example.com>

**If both blank:**
- Emails appear from: [Site Name] <admin@example.com>

---

## Troubleshooting

### Email Settings Menu Not Visible to Role-Based User
**Check:**
- User has `manage_certificates` capability
- Plugin is activated
- No capability filters in other plugins

### Settings Not Saving
**Check:**
- You're on the correct "Email Settings" page (not Settings)
- Form has proper nonce (should be automatic)
- No admin notices blocking the form

### Placeholder Not Showing Taxonomy Value
**Check:**
- Placeholder is `{course_administrator}` (not {course_center})
- Taxonomy is properly configured in Settings tab
- Training post is assigned to a taxonomy term

---

## Migration Notes

**From v1.7.11 to v1.7.12:**
- No configuration changes needed
- Settings automatically transfer
- Two separate menu items now instead of tabs

**Existing Email Messages:**
- Still use `{course_administrator}` placeholder
- No changes required

---

## Common Questions

**Q: Can role-based users modify email settings?**
A: No, they can view but not edit. Only admins can modify.

**Q: Will old certificates still work?**
A: Yes, they're unaffected. Only new emails use new configuration.

**Q: What if I want different senders for different groups?**
A: Currently global only. Per-group senders could be added in a future version.

**Q: Can trainers override the sender name?**
A: No, it's global. Per-training overrides could be added if needed.

---

## Files in This Release

1. **course-certificate-generator-v1.7.12.php** - Main plugin
2. **VERSION_HISTORY_v1.7.12.md** - Change details
3. **DEPLOYMENT_v1.7.12.md** - This guide

---

**Version:** 1.7.12  
**Deployment Time:** 5 minutes  
**Risk Level:** Very Low  
**Breaking Changes:** Placeholder name only ({course_center} → {course_administrator})
