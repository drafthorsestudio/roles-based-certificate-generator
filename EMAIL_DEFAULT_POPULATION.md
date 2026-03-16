# Email Message Default Population

## Overview
As of v1.7.3, the `certificate_email_message` field automatically populates with the site-wide default message from Settings. This makes it easier for users to see what the default message says and customize it per-training.

## How It Works

### Initial State
When you create a **new Training** post or view an existing one without a custom message:
1. The `certificate_email_message` field will show the site-wide default
2. Users can see the placeholders: `{course_name}`, `{course_center}`, `{attendee_name}`
3. Users can edit/customize the message for this specific training
4. Users can also clear it completely to fall back to the site default

### After Customization
Once a user edits and saves the field:
1. That custom message is stored for this training
2. The field shows the custom message (not the site default)
3. The custom message overrides the site default when certificates are sent

## Technical Implementation

### ACF Filter Hook
```php
add_filter('acf/load_value/name=certificate_email_message', 'populate_default_email_message', 10, 3);

function populate_default_email_message($value, $post_id, $field) {
    // Only populate if the field is empty (no custom message set yet)
    if (empty($value) || $value === false) {
        $settings = certificate_generator_get_settings();
        $value = $settings['default_email_message'];
    }
    
    return $value;
}
```

### When It Populates
- **New posts:** Always shows default
- **Existing posts with empty field:** Shows default
- **Existing posts with custom message:** Shows custom message
- **After clearing the field and saving:** Shows default again

## User Experience

### Scenario 1: New Training
1. Admin creates new Training post
2. Scrolls to "Certificate Email Message" field
3. Field already contains default message with placeholders
4. Admin can leave as-is or customize
5. Saves post

### Scenario 2: Customizing Message
1. Admin edits Training post
2. Sees default message in field
3. Edits text (e.g., adds specific instructions for this training)
4. Keeps placeholders like `{course_name}` in place
5. Saves post
6. Custom message now stored

### Scenario 3: Reverting to Default
1. Admin edits Training post with custom message
2. Deletes all text from field
3. Saves post
4. Next time they open the post, default message appears again

## Placeholders

### Available Placeholders
- `{course_name}` - Training post title
- `{course_center}` - Regional center name
- `{attendee_name}` - Individual recipient's name

### How Placeholders Work
1. **In the ACF field:** Placeholders appear as-is (e.g., `{course_name}`)
2. **When email is sent:** Placeholders are replaced with actual values
3. **Users should keep placeholders:** They're meant to be there!

### Example Flow
**What user sees in field:**
```
Thank you for participating in {course_name}, hosted by the {course_center}.
Attached is your certificate, awarded to {attendee_name}.
```

**What attendee receives:**
```
Thank you for participating in Introduction to Public Health, hosted by the Mid-America PTTC.
Attached is your certificate, awarded to John Smith.
```

## Settings Integration

### Changing the Site-Wide Default
1. Go to Certificate Generator → Settings → Email Settings tab
2. Edit "Default Email Message"
3. Save settings

### Effect on Existing Trainings
- **Trainings with custom messages:** No change (custom message preserved)
- **Trainings with no custom message (empty field):** Will show new default on next edit
- **New trainings:** Will show new default immediately

## Best Practices

### For Site Admins
1. Set a good default message in Settings that works for most trainings
2. Include all three placeholders for flexibility
3. Keep the default message professional and generic
4. Update Settings when organizational messaging changes

### For Training Editors
1. Review the default message when creating a new training
2. Customize only if this training needs different messaging
3. Don't remove placeholders unless you have a specific reason
4. Leave field as-is if default message is appropriate

### For Both
- The default message should be the "80% case" - works for most trainings
- Customization is for the 20% that need something special
- Placeholders are your friends - they make messages personal

## Troubleshooting

### "Field shows old default after I changed Settings"
- Edit the training post and **save it** to refresh the default
- Or, clear the field content and save to pull in new default

### "I customized a message but now it's gone"
- Check if someone cleared the field (which reverts to default)
- Check your post revisions if you need to recover the custom message
- The custom message was likely deleted/cleared

### "Placeholders aren't being replaced"
- Make sure you're testing by actually sending a certificate
- Placeholders only replace in the sent email, not in the admin field
- Check that you have the correct placeholder syntax: `{course_name}` not `{{course_name}}`

### "I want all trainings to use the new default"
- You'll need to clear the custom message field on each training post
- Or use a database update query (advanced - backup first!)
- There's no "reset all to default" button currently

## Database Behavior

### Field Storage
- **Empty/null:** ACF filter provides default on load (not stored in DB)
- **Has value:** Custom message stored in post meta
- **User clears field:** Stored as empty, triggers default on next load

### Performance
- Default population happens during ACF field load (fast)
- No database queries for posts without custom messages
- Minimal performance impact

## Version History
- **v1.7.3** - Added automatic default population
- **v1.7** - Introduced per-training email customization
- **v1.6** - Added site-wide default email settings

## Related Documentation
- EMAIL_CUSTOMIZATION_SETUP.md - Original email customization docs
- ACF_FIELDS_REFERENCE.md - Complete field reference
