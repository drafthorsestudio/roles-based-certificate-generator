# Certificate Generator — Complete ACF Fields Reference

## Overview

All ACF fields used by the Certificate Generator plugin (**v1.8.0**, roles-based line).

Field names and types below were verified two ways for v1.8.0: every `get_field()` call
and attendee sub-key in `course-certificate-generator.php` was enumerated, and the result
was compared against the field groups actually configured on a live production-clone
site. Where the two disagree it is called out explicitly.

**If you are setting up a new site, the "Quick Setup Checklist" at the bottom is the
authoritative list.**

---

## Training Post Type Fields

### Required

#### Training Name
- **Field Name:** `training_name`
- **Field Type:** Text
- **Required:** Yes
- **Description:** Name of the training, printed on the certificate and used in emails.
- **Note:** Falls back to the post title when empty.

#### Training Date
- **Field Name:** `training_date`
- **Field Type:** Date Picker
- **Required:** Yes
- **Description:** Date of the training. Appears on the certificate and in file naming.

#### Certificate Background
- **Field Name:** `certificate_background`
- **Field Type:** Image
- **Required:** Yes
- **Description:** Background image for the certificate (the template artwork).
- **Return Format:** Image Array or Image URL.
- **Note:** When cloning a training programmatically, copy the **attachment ID**.
  `get_fields()` returns a formatted URL, which `update_field()` will not accept.

#### Attendees Repeater
- **Field Name:** `attendees`
- **Field Type:** Repeater
- **Required:** Yes
- **Description:** All attendees for this training. See "Attendee Sub-Fields" below.

### Certificate Positioning Fields (Optional)

Y-axis positions for certificate text. All optional; the code applies the default when
the field is empty or absent.

| Field Name | Type | Default |
|---|---|---|
| `certificate_name_position` | Number | 105 |
| `certificate_course_position` | Number | 128 |
| `certificate_date_position` | Number | 138 |
| `certificate_ches_position` | Number | 153 |
| `certificate_hours_position` | Number | 160 |
| `certificate_misc_text_position` | Number | 180 |
| `certificate_credentials_position` | Number | 146 — **DEPRECATED** |

`certificate_credentials_position` has been deprecated since v1.7.4, when credentials
moved inline with the attendee name. The code still reads it for backward compatibility
but the value is unused. It is not configured on the reference site and does not need to
be created on new sites.

### Certificate Content Fields (Optional)

#### Misc Text
- **Field Name:** `certificate_misc_text`
- **Field Type:** Text
- **Required:** No
- **Description:** Extra text on the certificate, e.g. accreditation information.

#### Hours Field Prefix
- **Field Name:** `hours_field_prefix`
- **Field Type:** Text
- **Required:** No
- **Default:** `Hours` when empty
- **Description:** Label printed before the hours value.
- **Example Values:** "CE Hours", "Contact Hours", "CPE Credits", "CEU Credits"

### Email Customization Fields (Optional)

#### Email Subject
- **Field Name:** `email_subject`
- **Field Type:** Text
- **Required:** No
- **Description:** Per-training subject line for the certificate email.

#### Email Message
- **Field Name:** `certificate_email_message`
- **Field Type:** WYSIWYG
- **Required:** No
- **Description:** Per-training email body, overriding the site-wide default.
- **Placeholders:** `{course_name}`, `{course_administrator}`, `{attendee_name}`
- **Note:** `{course_center}` was **renamed to `{course_administrator}` in v1.7.12**.
  Any message body still containing `{course_center}` will render the literal text
  instead of substituting a value, and must be updated by hand.

#### Reply-To Email
- **Field Name:** `certificate_reply-to_email_address`
- **Field Type:** Email
- **Required:** No
- **Description:** Reply-To address for certificate emails from this training.
- **Note:** The hyphen in the field name is intentional and must be reproduced exactly.

### Role/Group Filtering (roles-based line only)

**The plugin does not read any ACF field for role filtering.** It reads the post's terms
directly, via `wp_get_post_terms($course_id, 'group')`, and filters the training dropdown
with a `tax_query`. The taxonomy is configurable — it defaults to `group` and is set by
`taxonomy_for_filtering` in the plugin config. Which roles may see which terms is stored
in the `role_group_mappings` option, edited on the plugin's Role & Access Control
settings page.

#### Training Group (site-level convenience field)
- **Field Name:** `pttcgroup_for_training`
- **Field Type:** Taxonomy
- **Required:** No — **not read by the plugin**
- **Description:** Present on the reference site as an editor-friendly way to assign the
  training's group term from the training edit screen. The plugin sees the resulting
  **term assignment**, never this field's name, so the field may be named anything or
  omitted entirely as long as the terms themselves get assigned.

---

## Attendee Sub-Fields (in the `attendees` Repeater)

### Required

#### Attendee Name
- **Field Name:** `attendee`
- **Field Type:** Text
- **Required:** Yes
- **Description:** Full name of the attendee, as printed on the certificate.

#### Email Address
- **Field Name:** `attendee_email_address`
- **Field Type:** Email
- **Required:** Yes
- **Description:** Address the certificate is sent to.
- **⚠️ Name change:** Older revisions of this document called this sub-field
  `email_address`. **That name is wrong** and appears nowhere in the plugin. The correct
  name is `attendee_email_address`. A repeater configured with `email_address` will
  silently deliver nothing, because the send path reads
  `$attendee['attendee_email_address']`.

### Optional

#### Credentials
- **Field Name:** `attendee_credentials`
- **Field Type:** Text
- **Description:** Professional credentials, e.g. "MPH, CHES", "Ph.D.", "MSW".
- **Display:** Inline with the name since v1.7.4 — "John Smith, Ph.D." The comma is added
  automatically, and nothing is printed when the field is empty.

#### CHES Number
- **Field Name:** `attendee_ches`
- **Field Type:** Text

#### Hours
- **Field Name:** `attendee_hours`
- **Field Type:** **Text** (not Number)
- **Description:** Hours/credits earned, printed after `hours_field_prefix`.
- **Note:** Text, so values such as "1.5" or "3 (partial)" survive unchanged.

### Status Tracking Sub-Fields

#### Certificate Status
- **Field Name:** `certificate_status`
- **Field Type:** Select
- **Required:** No
- **Default:** empty (treated as "pending")
- **Options** — these are the **only** values v1.8.0 writes or filters on, and they match
  the plugin's status-filter dropdown one for one:

| Value | Label | Written when |
|---|---|---|
| `pending` | Pending | Set manually; an empty value is also treated as pending |
| `sent` | Certificate Sent Successfully | Send succeeded |
| `invalid_format` | Invalid Email Format | Address fails `FILTER_VALIDATE_EMAIL`, or flagged at CSV import |
| `domain_not_exist` | Domain Does Not Exist | Domain has no MX/A record, or its TLD has no NS record |
| `send_failed` | Failed to Send Certificate | Send failed, no more specific pattern matched |
| `smtp_error` | SMTP Connection Error | Error text matched "smtp" + "connect" |
| `smtp_auth_failed` | SMTP Authentication Failed | Error text matched "smtp" + "auth" |
| `recipient_rejected` | Recipient Rejected | 550 / "user not found" / "no such user" |
| `mailbox_full` | Mailbox Full | 552 / "mailbox full" / "quota exceeded" |
| `spam_rejected` | Spam Filter Rejection | 554 / "spam" / "blocked" / "blacklist" |
| `rate_limited` | Rate Limit Exceeded | 421 / "too many" / "rate limit" |
| `attachment_too_large` | Attachment Too Large | "too large" / "size" |
| `temporary_failure` | Temporary Failure - Retry Later | 4xx / "temporary" / "try again" |

**Removed from this document in v1.8.0.** Earlier revisions listed `failed`,
`invalid_email`, `domain_error`, `no_mailbox`, `spam_blocked`, `bounced`, `duplicate`,
`skipped`, `manually_sent`, and `unknown_error`. The plugin has never written any of
them; they were documentation-only and are not valid choices.

`failed` and `no_sent_date` do appear in the **status-filter dropdown**, but they are
filter pseudo-statuses, not stored values — `failed` matches any status that is not
`sent`, `pending`, or empty, and `no_sent_date` matches attendees with no
`successfully_sent_on` value. Do not add either as a select choice.

#### Successfully Sent On
- **Field Name:** `successfully_sent_on`
- **Field Type:** Text
- **Required:** No
- **Format:** `Y-m-d H:i:s`, in site time
- **Description:** Timestamp written when a certificate is sent successfully. Drives the
  "No Sent On Date" filter. Written only on success — never on a failure.

#### Status Details — REMOVED in v1.8.0
- **Field Name:** `certificate_status_details`
- **Status:** **Removed. Do not create this sub-field.**
- **History:** Present in the documentation since v1.5 and written by the plugin, but it
  was write-only — nothing ever read it back. No site was found to have it defined, and
  ACF silently discards writes to undefined sub-fields, so it never stored a value
  anywhere. v1.8.0 removes the writes.
- **Where the information went instead:** the failure reason is still reported live in the
  send progress UI (`current_details` in the AJAX response, which is built from local
  state and never read this field), and it is written to the PHP error log alongside
  every status change, e.g.
  `Updated certificate status for Bob Brown to: invalid_format (Invalid email format)`.
  For send failures the logged text includes PHPMailer's raw `ErrorInfo`.
- **If your site does have this sub-field defined:** it is now inert and can be deleted.
  Any historical values remain in the database until removed; nothing reads them.

---

## Quick Setup Checklist

### Minimum Required
- ✅ `training_name` (Text) — on Training
- ✅ `training_date` (Date Picker) — on Training
- ✅ `certificate_background` (Image) — on Training
- ✅ `attendees` (Repeater) — on Training
  - ✅ `attendee` (Text)
  - ✅ `attendee_email_address` (Email) — **not** `email_address`

### Strongly Recommended
- 📋 `certificate_status` (Select) — status tracking and filtering
- 📋 `successfully_sent_on` (Text) — send timestamp
- 📋 `attendee_hours` (Text) + `hours_field_prefix` (Text)

### Full Feature Set
Add every field listed above.

---

## Field Groups Organization

Structure on the reference site, which works well:

**Field Group: "Training Fields"**
- training_name, training_date, pttcgroup_for_training, certificate_misc_text,
  certificate_background, hours_field_prefix, certificate_reply-to_email_address,
  email_subject, certificate_email_message
- attendees (Repeater)
  - attendee, attendee_hours, attendee_email_address, attendee_credentials,
    attendee_ches, certificate_status, successfully_sent_on

**Field Group: "Training Fields > Certificate Layout"**
- certificate_name_position, certificate_course_position, certificate_date_position,
  certificate_ches_position, certificate_hours_position, certificate_misc_text_position

---

## Version-Specific Fields

- **v1.5** — certificate_status, certificate_status_details (the latter removed in v1.8.0)
- **v1.7** — certificate_email_message, certificate_reply-to_email_address
- **v1.7.2** — hours_field_prefix
- **v1.7.4** — certificate_credentials_position deprecated (credentials moved inline)
- **v1.7.12** — `{course_center}` placeholder renamed to `{course_administrator}`
- **v1.8.0** — no new fields. Documentation corrected: `email_address` →
  `attendee_email_address`, `successfully_sent_on` documented, status choices corrected
  to the set the code actually uses. **certificate_status_details removed** as a
  write-only field that no site had defined and nothing read.

---

## Import/Export

Field groups can be exported as PHP or JSON for setup on new sites. Ensure field keys are
unique on import; ACF generates them automatically when fields are created via the UI.

---

## Troubleshooting

### "Certificate not generating"
- Verify `certificate_background` has an image.
- Check `training_date` is filled in.
- Ensure at least one attendee exists.

### "Email not sending"
- Verify the sub-field is named `attendee_email_address`, **not** `email_address`.
- Confirm `certificate_status` exists, for tracking.

### "Where do I see why a send failed?"
- The reason appears live in the send progress UI as each attendee is processed, and is
  written to the PHP error log next to the status change. There is no stored per-attendee
  detail field — `certificate_status_details` was removed in v1.8.0. The
  `certificate_status` value itself identifies the cause in all but the generic
  `send_failed` case; for that one, check the error log for the SMTP response.

### "Attendees are missing from the Pending filter"
- Rows never populated return boolean `false` from ACF rather than an empty string.
  v1.8.0 normalises this; earlier versions excluded such rows from Pending.

### "Every attendee is flagged Domain Does Not Exist"
- A pre-v1.8.0 TLD check via `checkdnsrr($tld, 'NS')` fails on any host with a DNS search
  domain configured, because single-label names get the search domain appended. v1.8.0
  queries the TLD with a trailing dot to force an absolute lookup.

### "Hours not showing on certificate"
- Verify `attendee_hours` has a value.
- Check `hours_field_prefix` (optional, defaults to "Hours").
- Confirm `certificate_hours_position` is reasonable (default 160).

### "Custom email not working"
- Add `certificate_email_message` (WYSIWYG) and configure the default on the Settings page.
- Use `{course_name}`, `{course_administrator}`, `{attendee_name}`. If a saved message
  still contains `{course_center}`, update it — that placeholder was retired in v1.7.12.

---

## Related Documentation
- `release_log_v1.8.0.txt` — v1.8.0 changelog and verification notes
- `merge-analysis.md` — v1.8.0 merge analysis and live-site findings
- `SMTP_TROUBLESHOOTING.md` — mail delivery troubleshooting
- `DEPLOYMENT_v1.7.12.md` — deployment notes
- `VERSION_HISTORY_v1.7.12.md` — earlier changelog
