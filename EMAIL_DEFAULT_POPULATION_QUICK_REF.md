# Email Default Population - Quick Reference

## 🎯 What's New in v1.7.3

The email message field now **automatically shows** the site-wide default message!

## 📋 How It Works

### Before (v1.7.0 - v1.7.2)
```
1. User creates new Training
2. Email message field is EMPTY
3. User doesn't know what default message says
4. User might not know to customize it
5. Site default used when sending (invisible to user)
```

### After (v1.7.3)
```
1. User creates new Training
2. Email message field shows DEFAULT MESSAGE with placeholders
3. User can see exactly what will be sent
4. User can customize or leave as-is
5. Clear understanding of email content
```

## 💡 User Scenarios

### Scenario 1: Use Default (Most Common)
```
1. Create new Training
2. See default message in field: "Thank you for participating in {course_name}..."
3. Think: "This looks good!"
4. Leave it as-is
5. Save post
6. ✅ Default message will be used
```

### Scenario 2: Customize for This Training
```
1. Create new Training
2. See default message in field
3. Edit text: Add "This training was sponsored by XYZ Foundation"
4. Keep placeholders like {course_name}
5. Save post
6. ✅ Custom message stored and will be used
```

### Scenario 3: Revert to Default
```
1. Edit Training with custom message
2. Delete all text from email field
3. Save post
4. Reopen the post
5. ✅ Default message appears again
```

## 🔧 For Administrators

### Setting the Default Message
1. Go to: **Certificate Generator → Settings → Email Settings**
2. Edit: "Default Email Message" textarea
3. Include placeholders: `{course_name}`, `{course_center}`, `{attendee_name}`
4. Click: **Save Settings**

### Effect on Existing Posts
- Posts with **custom messages**: No change
- Posts with **empty field**: Will show new default when edited
- New posts: Show new default immediately

## 📝 Field Behavior Reference

| Field State | What You See | What Gets Sent |
|------------|--------------|----------------|
| New post | Site default | Site default |
| Empty field | Site default | Site default |
| Custom text | Custom text | Custom text |
| Cleared then saved | Site default | Site default |

## 🎨 Placeholder Examples

### What You Type in Field
```
Thank you for participating in {course_name}, hosted by the {course_center}.
Your certificate is attached, {attendee_name}.
```

### What Attendee Receives
```
Thank you for participating in Introduction to Public Health, hosted by the Mid-America PTTC.
Your certificate is attached, John Smith.
```

## ⚡ Quick Tips

### DO:
- ✅ Keep placeholders in the message
- ✅ Review default when creating new trainings
- ✅ Customize only when needed
- ✅ Clear field to revert to site default

### DON'T:
- ❌ Remove all placeholders (makes message generic)
- ❌ Forget to save after editing
- ❌ Assume old default still applies after changing Settings
- ❌ Over-customize (defeats purpose of having a default)

## 🐛 Quick Troubleshooting

**Q: Field is empty, not showing default**
- Check if ACF field exists and is named correctly: `certificate_email_message`
- Verify Settings has a default message configured
- Try re-saving the Settings page

**Q: Seeing old default message**
- Update Settings → Email Settings with new message
- Edit the training post and save to refresh

**Q: Custom message disappeared**
- Someone may have cleared the field
- Check post revisions to recover
- Set the custom message again

**Q: Placeholders not replacing**
- Placeholders only replace in SENT emails, not in admin
- Test by actually sending a certificate
- Check syntax: `{course_name}` not `{{course_name}}`

## 🔄 Migration Notes

### Upgrading from v1.7.2 → v1.7.3
- ✅ No database changes needed
- ✅ No user action required
- ✅ Existing custom messages preserved
- ✅ New behavior works immediately

### What Changes
- Empty fields now show default on load
- Better UX for editors
- More transparent about email content

### What Doesn't Change
- Email sending logic (same)
- Placeholder replacement (same)
- Settings page (same)
- Database structure (same)

## 📚 Related Documentation
- EMAIL_DEFAULT_POPULATION.md - Full technical details
- EMAIL_CUSTOMIZATION_SETUP.md - Email feature guide
- ACF_FIELDS_REFERENCE.md - All field details
