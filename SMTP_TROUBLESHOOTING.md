# v1.7.12 SMTP & Email Delivery Troubleshooting

## Issue: Emails Report as Sent but Don't Arrive

This is typically a **sender authentication** issue when using a custom email address. The fix is to use WordPress filters instead of direct headers so Post SMTP and other SMTP plugins work properly.

## What Changed in v1.7.12

**Before:** Direct From header (may conflict with SMTP plugins)
```php
$headers[] = 'From: ' . $sender_name . ' <' . $sender_email . '>';
```

**After:** WordPress filters (SMTP plugins can intercept and handle properly)
```php
add_filter('wp_mail_from', function() use ($sender_email) {
    return $sender_email;
});
add_filter('wp_mail_from_name', function() use ($sender_name) {
    return $sender_name;
});
```

This allows Post SMTP and similar plugins to:
- Properly authenticate the custom sender address
- Apply their own header handling
- Work with their configured SMTP credentials

## Quick Troubleshooting

### Step 1: Check Post SMTP Configuration
1. Go to **Email** → **Settings** (Post SMTP menu)
2. Verify:
   - ✅ SMTP server is configured
   - ✅ Authentication credentials are correct
   - ✅ "From Email" matches a verified sender address
   - ✅ Status shows "Connected" or "Authorized"
3. Send a test email from Post SMTP directly
   - If that doesn't work, the SMTP setup itself is the issue

### Step 2: Verify Sender Email Configuration
1. Go to **Certificate Generator** → **Email Settings**
2. Check:
   - **Email Sender Email:** Should match the verified sender in Post SMTP
   - **Email Sender Name:** Can be any name (doesn't need to match)
3. Example:
   ```
   Email Sender Name: "Training Department"
   Email Sender Email: certificates@sendgrid.example.com
   ```

### Step 3: Check Email Logs
1. Go to **Email** → **Email Log** (Post SMTP)
2. Look for your test certificate email
3. Check the status:
   - ✅ **Sent** = Successfully delivered to SMTP server
   - ❌ **Failed** = SMTP rejected the email
   - ⚠️ **Queued** = Waiting to be sent

### Step 4: Read Error Messages
If Post SMTP shows "Failed," click the email to see error details. Common issues:

**"Sender not authorized"**
- The Email Sender Email isn't verified in your SMTP provider
- Contact your SMTP provider to authorize the address

**"Authentication failed"**
- Post SMTP credentials are wrong
- Double-check username/password in Email Settings

**"Relay access denied"**
- The SMTP server won't send from that address for your account
- Check SMTP provider's sender restrictions

**"Invalid from address"**
- Email format is wrong (missing @, spaces, etc.)
- Verify the sender email is a valid email format

### Step 5: Test with WordPress Default
Temporarily test if it's a sender email issue:

1. Go to **Certificate Generator** → **Email Settings**
2. Leave **Email Sender Email** blank (will use admin email)
3. Try sending a certificate
4. If it works, the issue is with your custom sender email authorization

If it STILL doesn't work:
- The issue is with Post SMTP itself, not the custom sender
- Check Post SMTP troubleshooting (they have their own guides)

## Common SMTP Issues

### Issue: "Email sent but not received" (Most Common)

**Root Cause:** Sender email not authorized with SMTP provider

**Solution:**
1. Log into your SMTP provider (SendGrid, AWS SES, etc.)
2. Find "Sender Verification" or "Authorized Senders" 
3. Add and verify the email address you're using
4. Wait for verification email
5. Confirm in Email Settings

**Example for SendGrid:**
1. Go to sendgrid.com → Settings → Sender Authentication
2. Add your email (e.g., certificates@example.com)
3. Verify ownership
4. Use that email in Certificate Generator → Email Settings

### Issue: Emails going to SPAM

**Possible Causes:**
- Missing SPF/DKIM records
- Sender reputation is low
- Email content triggers spam filters
- Headers aren't properly formatted

**Solutions:**
1. Check your domain's SPF/DKIM records
2. Contact your SMTP provider for guidance
3. Check SPAM folder first (it might be there)
4. Try removing HTML from message (test with plain text)

### Issue: Post SMTP shows "Connected" but emails don't send

**Possible Causes:**
- Sender email not verified with SMTP provider
- From address doesn't match SMTP authentication
- Account quota exceeded

**Solutions:**
1. Go to Email → Settings in Post SMTP
2. Click "Send Test Email" directly
   - If that fails, Post SMTP itself has the problem
3. Check SMTP provider's email limits (quota)
4. Verify the From Email in Post SMTP settings

## Email Sending Checklist

Before troubleshooting, verify:

- [ ] Post SMTP plugin is activated
- [ ] Post SMTP shows "Connected" status
- [ ] Email Sender Email is authorized with your SMTP provider
- [ ] Email Sender Email matches a verified sender in SMTP provider
- [ ] No admin notices blocking the certificate generator
- [ ] PHP error logs don't show issues
- [ ] The test email address is correct and can receive mail

## WordPress Email Logs

Check WordPress error logs for clues:

1. Enable WordPress debugging (if not already enabled):
   ```php
   define('WP_DEBUG', true);
   define('WP_DEBUG_LOG', true);
   define('WP_DEBUG_DISPLAY', false);
   ```

2. Check `/wp-content/debug.log` for errors

3. Look for lines like:
   - "Attempting to send email to: user@example.com"
   - "Setting Reply-To header:"
   - Any PHP errors

## Testing Email Delivery

### Test 1: Post SMTP Direct Test
1. Go to **Email** → **Settings**
2. Under "Test Email" section, enter your email
3. Click "Send Test Email"
4. Check if you receive it

### Test 2: WordPress Notification Email
1. Go to **Settings** → **General**
2. Edit the "WordPress Address" field (don't change it, just click it)
3. WordPress sends a test email
4. Check if you receive it

### Test 3: Certificate Generator
1. Go to **Certificate Generator**
2. Select a training and attendee
3. Click "Send Certificate" for one person
4. Wait 30 seconds
5. Check inbox and SPAM folder

## If STILL Having Issues

### Gather Information:
1. Post SMTP email log (what does it say?)
2. WordPress debug log (any errors?)
3. Test email from Post SMTP (does it work?)
4. SMTP provider's documentation (sender restrictions?)
5. Your domain's SPF/DKIM records (are they correct?)

### Try These:
1. Test with admin email only (leave custom sender blank)
2. Send from different email address (change Email Sender Email)
3. Contact your SMTP provider with error details
4. Check if there's a firewall blocking outbound SMTP

### Contact Support:
If none of the above works:
1. Note the exact error from Post SMTP
2. Check error logs for PHP errors
3. Contact your SMTP provider with:
   - Error message
   - Sender email being used
   - Recipient addresses tried
   - Whether test emails from other sources work

## How to Verify It's Working

✅ **Success looks like:**
1. Post SMTP email log shows "Sent"
2. Email received in your inbox (within 1-5 minutes)
3. From address shows as configured sender
4. No error messages

✅ **Test verification:**
- Have sender (using admin email) send to themselves
- Have sender send to a colleague
- Check both inbox and SPAM folder
- Wait 5 minutes before assuming it didn't arrive

---

## Key Points

1. **Custom sender emails MUST be authorized** with your SMTP provider
2. **Post SMTP needs proper setup** - use their test email feature first
3. **Use filters, not headers** - the v1.7.12 fix uses proper WordPress filters
4. **SPF/DKIM matters** - if your domain lacks these, emails get marked as spam
5. **Check SPAM folder** - even successful emails might land there

---

**Version:** 1.7.12  
**Date:** January 6, 2026  
**Related:** Email Sender Email and Email Sender Name settings
