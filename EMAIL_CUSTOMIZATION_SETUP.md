# Email Customization - ACF Field Setup

## Overview

Version 1.7 adds email customization features that allow:
1. **Site-wide default email message** (managed in Settings)
2. **Per-training custom email message** (overrides default)
3. **Per-training Reply-To email address** (optional)

## Required ACF Fields

Add these fields to your **Training** field group:

### Field 1: Certificate Email Message

**Field Details:**
- **Field Label:** Certificate Email Message
- **Field Name:** `certificate_email_message`
- **Field Type:** Textarea
- **Required:** No
- **Instructions:** Custom email message for this training. Leave blank to use the site-wide default message. You can use placeholders: {course_name}, {course_center}, {attendee_name}
- **Rows:** 8
- **New Lines:** Automatically add paragraphs

**Why This Field:**
Allows trainers to customize the email message sent with certificates for their specific training, overriding the site-wide default.

---

### Field 2: Certificate Reply-To Email Address

**Field Details:**
- **Field Label:** Certificate Reply-To Email Address
- **Field Name:** `certificate_reply-to_email_address`
- **Field Type:** Email
- **Required:** No
- **Instructions:** Optional: If you want replies to certificate emails to go to a specific address, enter it here. Must be a valid email address.
- **Placeholder:** trainer@example.com

**Why This Field:**
Allows trainers to receive replies directly when attendees respond to certificate emails, rather than replies going to the default system address.

---

## How It Works

### Email Message Priority:

```
1. Training-specific message (certificate_email_message field)
   ↓ (if empty)
2. Site-wide default (Settings → Email Settings)
   ↓ (if empty - shouldn't happen)
3. Hard-coded fallback
```

### Available Placeholders:

When writing custom messages, these placeholders are automatically replaced:

| Placeholder | Replaced With | Example |
|------------|---------------|---------|
| `{course_name}` | Training title | "Motivational Interviewing Basics" |
| `{course_center}` | Regional center | "Great Lakes ATTC" |
| `{attendee_name}` | Recipient's name | "John Smith" |

### Example Custom Messages:

**Professional & Formal:**
```
Dear {attendee_name},

Thank you for completing {course_name} with {course_center}.

Your certificate of completion is attached to this email. Please retain this document for your professional records.

Should you have any questions about the training or certificate, please don't hesitate to reach out.

Best regards,
The Training Team
```

**Casual & Friendly:**
```
Hi {attendee_name}!

Congrats on completing {course_name}! 🎉

Your certificate is attached. Keep it for your records, and feel free to reach out if you have any questions.

Thanks for participating!
```

**With Next Steps:**
```
Hello {attendee_name},

Thank you for attending {course_name}, presented by {course_center}.

Attached is your certificate of completion. 

Next steps:
- Complete the evaluation survey: [link]
- Join our community forum: [link]
- Register for advanced training: [link]

Questions? Reply to this email or contact us at [phone/email].
```

---

## Configuration Steps

### Step 1: Add ACF Fields

1. Go to **Custom Fields → Field Groups**
2. Find your **Training** field group
3. Add the two new fields listed above
4. Save the field group

### Step 2: Configure Site Default

1. Go to **Certificate Generator → Settings**
2. Click the **Email Settings** tab
3. Edit the **Default Email Message**
4. Use placeholders as needed
5. Click **Save Settings**

### Step 3: Test

1. Edit a training post
2. Leave the new fields empty (to test default)
3. Send a test certificate
4. Verify the default message was used

5. Now add a custom message to the training
6. Send another test certificate
7. Verify the custom message was used

### Step 4: Set Reply-To (Optional)

1. Edit a training post
2. Enter trainer's email in **Certificate Reply-To Email Address**
3. Send a test certificate
4. Reply to the test email
5. Verify it goes to the trainer's address

---

## User Workflows

### Site Administrator:

**Set the default message once:**
1. Certificate Generator → Settings → Email Settings
2. Write a professional default message
3. Use placeholders for personalization
4. Save settings

**Result:** All trainings use this message unless trainers customize it.

---

### Trainer (Editing Training):

**Use default message:**
- Leave "Certificate Email Message" field blank
- Certificates will use the site default

**Customize for this training:**
1. Fill in "Certificate Email Message" field
2. Use placeholders if desired
3. Add training-specific details
4. Save training

**Add Reply-To:**
1. Fill in "Certificate Reply-To Email Address"
2. Enter your email address
3. Save training
4. Replies will come directly to you

---

## Tips & Best Practices

### Writing Effective Messages:

✅ **Do:**
- Keep it professional but friendly
- Use placeholders for personalization
- Include next steps or resources
- Mention what to do with questions
- Keep it concise (3-5 short paragraphs)

❌ **Don't:**
- Write overly long messages
- Include attachments (certificate is auto-attached)
- Use all caps or excessive punctuation
- Forget to proofread before saving

### Placeholder Usage:

**Good:**
```
Thank you for completing {course_name} with {course_center}.
```

**Avoid:**
```
Thank you for completing {course_name} {course_name} {course_name}
```
(Don't repeat the same placeholder unnecessarily)

### Reply-To Best Practices:

✅ **Use Reply-To when:**
- You want direct communication with attendees
- You're the primary contact for the training
- You want to build relationships with participants

❌ **Skip Reply-To when:**
- You don't want to receive replies
- A general support email should handle inquiries
- You're not the main contact

---

## Troubleshooting

### Message not updating:

**Problem:** Changed default message but emails still show old message

**Solution:**
1. Clear browser cache
2. Log out and back in
3. Verify you clicked "Save Settings"
4. Check for PHP errors in debug log

---

### Placeholders not replaced:

**Problem:** Email shows `{course_name}` instead of actual name

**Solution:**
1. Verify you're using exact placeholder syntax: `{course_name}`
2. Check for typos (placeholders are case-sensitive)
3. Make sure you're using curly braces `{}`, not parentheses `()`

---

### Reply-To not working:

**Problem:** Replies go to wrong address

**Solution:**
1. Verify email address is valid
2. Check for typos in the field
3. Ensure field name is exactly: `certificate_reply-to_email_address`
4. Check email headers in sent email to confirm Reply-To was set

---

### Line breaks not showing:

**Problem:** Email appears as one long paragraph

**Solution:**
- Line breaks are automatically converted to HTML `<br>` tags
- If using HTML in custom message, use `<p>` tags for paragraphs
- Double line breaks create paragraph spacing

---

## Advanced Usage

### HTML in Messages:

You can use basic HTML in custom messages:

```html
Dear {attendee_name},

<strong>Congratulations!</strong> on completing {course_name}.

<ul>
<li>Certificate attached</li>
<li>Valid for 2 years</li>
<li>6 CE hours awarded</li>
</ul>

Visit <a href="https://example.com">our website</a> for more resources.
```

**Allowed HTML tags:**
- `<strong>`, `<b>` - Bold text
- `<em>`, `<i>` - Italic text
- `<a href="">` - Links
- `<ul>`, `<ol>`, `<li>` - Lists
- `<p>` - Paragraphs
- `<br>` - Line breaks

---

## Migration Notes

### Upgrading from v1.6 or earlier:

**What happens:**
- A default message is automatically created in settings
- Existing trainings will use this default (they have no custom message)
- No action required unless you want to customize

**Recommended actions:**
1. Review the default message in Settings
2. Customize it for your organization
3. Inform trainers they can now customize messages
4. Provide training on using placeholders

---

## Support

### Common Questions:

**Q: Can I use different defaults for different regions?**
A: No, there's one site-wide default. However, trainers can customize per training.

**Q: What if I delete the default message?**
A: The plugin will use a hard-coded fallback message.

**Q: Can placeholders be used in the subject line?**
A: Not yet - that's a potential future feature.

**Q: Can attendees see the trainer's reply-to email?**
A: Yes, it's in the email header. Only use if you want it visible.

**Q: Is HTML required in custom messages?**
A: No - plain text with line breaks works fine. HTML is optional for advanced formatting.
