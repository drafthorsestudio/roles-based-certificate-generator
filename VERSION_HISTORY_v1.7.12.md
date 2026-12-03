# Version 1.7.12 Update - January 6, 2026

## New Features & Improvements

### 1. ✅ New Placeholder: {course_administrator}
Replaces `{course_center}` with a more flexible placeholder that works with any taxonomy term.

### 2. ✅ Global Email Settings (Separate Menu Item)
Email Settings are now accessible via a **dedicated menu item** with proper permission controls:

**Located at:** Certificate Generator → Email Settings

**Contains:**
- Email Sender Name (e.g., "Training Department")
- Email Sender Email (SendGrid-authorized or custom address)
- Default Email Message (with {course_name}, {course_administrator}, {attendee_name} placeholders)

### 3. ✅ Separate Menu Items for Better Permissions
Instead of tabs on one page, Email Settings is now its own menu item:

**Menu Structure:**
```
Certificate Generator (manage_certificates)
├─ Certificate Generator (main generator)
├─ Settings (manage_options - admin only)
└─ Email Settings (manage_certificates - admins + role-based users)
```

**Who Sees What:**
- **Administrator:** Both Settings and Email Settings menu items
- **Role-Based User:** Only Email Settings menu item
- **Other Users:** Neither (no access)

## How It Works

### Administrator Workflow
1. **Certificate Generator → Settings** (admin only)
   - Configure role mappings and taxonomy filtering
2. **Certificate Generator → Email Settings**
   - Configure email sender name and address
   - Set default email message

### Role-Based User Workflow
1. **Certificate Generator** (main menu)
2. **Certificate Generator → Email Settings**
   - View/verify email configuration
   - Cannot modify Settings (admin only)

## Access Control

```php
Settings menu item:
  capability: 'manage_options' (admin only)

Email Settings menu item:
  capability: 'manage_certificates' (admins + role-based users)
```

## Technical Details

### Settings Structure
```php
$settings = array(
    'email_sender_name' => 'Training Department',
    'email_sender_email' => 'certificates@example.com',
    'default_email_message' => '...',
    'role_group_mappings' => array(...),  // Admin only
    'taxonomy_for_filtering' => 'group',  // Admin only
    'enable_network_filtering' => true,   // Admin only
);
```

### Sender Email Logic
```php
$sender_name = !empty($settings['email_sender_name']) 
    ? $settings['email_sender_name'] 
    : get_bloginfo('name');  // Fallback: site name

$sender_email = !empty($settings['email_sender_email']) 
    ? $settings['email_sender_email'] 
    : get_option('admin_email');  // Fallback: admin email

// Email appears from:
// "Training Department <certificates@example.com>"
```

## Email Customization Hierarchy

**Global** (Email Settings menu):
- Email Sender Name
- Email Sender Email
- Default Email Message

**Per-Training** (optional overrides):
- Certificate Email Subject
- Certificate Email Message
- Reply-To Email

**Priority:** Per-training overrides use global settings as fallback

## Available Placeholders

| Placeholder | Purpose |
|---|---|
| `{course_name}` | Training course title |
| `{course_administrator}` | Taxonomy term (center/region/office/organization) |
| `{attendee_name}` | Recipient's name |

## Migration from v1.7.11

**No action needed** - everything transfers automatically:

1. Upload v1.7.12 file
2. Two separate menu items now appear (instead of tabs)
3. All settings preserved
4. Done!

## Benefits of Separate Menu Items

✅ **Cleaner UX** - Admin settings separate from email settings  
✅ **Better permissions** - Uses WordPress capabilities properly  
✅ **Role-based access** - Clear distinction between admin-only and shared settings  
✅ **No tabs needed** - More intuitive for different user types  
✅ **Easier navigation** - Each menu item has a single purpose  

## What's the Same

- ✅ All other features unchanged
- ✅ Role-based filtering still works
- ✅ Per-training customization options unchanged
- ✅ PDF generation and delivery unchanged
- ✅ All ACF fields still supported

## Version Comparison

| Feature | v1.7.10 | v1.7.12 |
|---------|---------|---------|
| PDFs persistent | ✅ | ✅ |
| Role-based filtering | ✅ | ✅ |
| {course_administrator} placeholder | ❌ | ✅ |
| Global email sender settings | ❌ | ✅ |
| Separate email settings menu | ❌ | ✅ |
| Role-based user access | ❌ | ✅ |

---

**Version:** 1.7.12  
**Date:** January 6, 2026  
**Author:** KC Web Programmers
