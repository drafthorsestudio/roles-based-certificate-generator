# Credentials Display Change - v1.7.4 Migration Guide

## What Changed

In version 1.7.4, attendee credentials moved from a separate line to inline with the attendee name.

### Visual Comparison

**Before (v1.7.3 and earlier):**
```
─────────────────────────────
      John Smith
        Ph.D.
   Introduction to Public Health
─────────────────────────────
```

**After (v1.7.4):**
```
─────────────────────────────
   John Smith, Ph.D.
Introduction to Public Health
─────────────────────────────
```

## Benefits

### Professional Appearance
- Matches standard certificate formatting
- Credentials visually connected to name
- More polished look

### Space Efficiency
- Saves one line of vertical space
- Allows for better spacing of other elements
- More room for course name or other content

### Consistency
- Similar to how credentials appear on business cards
- Follows academic and professional norms
- Universal format recognized across industries

## Technical Details

### Code Change
```php
// Old way (separate line):
$pdf->Cell($page_width, 0, $name, 0, 1, 'C');
$pdf->Cell($page_width, 0, $attendee_credentials, 0, 1, 'C');

// New way (inline):
$name_with_credentials = $name;
if (!empty($attendee_credentials)) {
    $name_with_credentials .= ', ' . $attendee_credentials;
}
$pdf->Cell($page_width, 0, $name_with_credentials, 0, 1, 'C');
```

### Font & Styling
- **Font:** Arial Bold, 24pt (same as before for name)
- **Alignment:** Center
- **Separator:** Comma and space (`, `)
- **Conditional:** Only shows comma if credentials present

## Migration Steps

### Automatic Migration
✅ **No action required!** 

The change is automatic:
- Existing certificates will render with new format
- No database changes needed
- No ACF field updates required
- Works immediately after plugin update

### Optional Cleanup

#### Remove Deprecated Field (Optional)
The `certificate_credentials_position` ACF field is no longer used:

1. **Keep it** (recommended for backward compatibility)
   - Doesn't hurt anything
   - Allows rollback if needed
   - No user impact

2. **Remove it** (if you want to clean up)
   - Go to Custom Fields in WordPress admin
   - Find your Training field group
   - Delete `certificate_credentials_position` field
   - Save field group

### Adjusting Certificate Layout

Since credentials no longer use a separate line, you may want to adjust positions of elements below the name:

**Example adjustments:**
```php
certificate_name_position: 105 (unchanged)
certificate_course_position: 128 → 125 (move up 3 points)
certificate_date_position: 138 → 135 (move up 3 points)
certificate_ches_position: 153 → 150 (move up 3 points)
certificate_hours_position: 160 → 157 (move up 3 points)
```

These are optional - adjust based on your certificate template!

## Examples

### Example 1: With Credentials
**Input:**
- Name: "Sarah Johnson"
- Credentials: "MPH, CHES"

**Output on Certificate:**
```
Sarah Johnson, MPH, CHES
```

### Example 2: Multiple Credentials
**Input:**
- Name: "Dr. Michael Chen"
- Credentials: "Ph.D., MBA"

**Output on Certificate:**
```
Dr. Michael Chen, Ph.D., MBA
```

### Example 3: No Credentials
**Input:**
- Name: "Emily Rodriguez"
- Credentials: (empty)

**Output on Certificate:**
```
Emily Rodriguez
```
(No comma, just the name)

### Example 4: Single Credential
**Input:**
- Name: "James Wilson"
- Credentials: "RN"

**Output on Certificate:**
```
James Wilson, RN
```

## Best Practices

### For Attendee Data Entry

**DO:**
- ✅ Use standard credential abbreviations: "Ph.D.", "MPH", "RN"
- ✅ Include multiple credentials if relevant: "MPH, CHES"
- ✅ Use proper punctuation in credentials field
- ✅ Leave credentials field empty if attendee has none

**DON'T:**
- ❌ Include "Mr.", "Mrs.", "Dr." in credentials (put in name if needed)
- ❌ Add comma in credentials field (comma is automatic)
- ❌ Use full words: "Doctor of Philosophy" (use "Ph.D.")
- ❌ Add extra spaces before/after credentials

### Credential Format Examples

| Type | Correct Format |
|------|---------------|
| Degree | Ph.D., MPH, MBA, Ed.D. |
| Certification | CHES, RN, CPA, PMP |
| License | MD, JD, PE, LCSW |
| Multiple | MPH, CHES |
| Multiple | Ph.D., LICSW |

## Testing

### After Update
1. Generate a certificate for an attendee WITH credentials
2. Verify format: "Name, Credentials"
3. Generate a certificate for an attendee WITHOUT credentials
4. Verify format: "Name" (no comma)

### Quality Checks
- ✅ Credentials appear on same line as name
- ✅ Comma and space between name and credentials
- ✅ No comma if credentials field is empty
- ✅ Font is bold 24pt
- ✅ Text is centered

## Troubleshooting

### "Credentials still on separate line"
- Verify you're using plugin v1.7.4 or later
- Clear any cached certificates
- Check plugin file has the updated code

### "Comma shows even without credentials"
- This shouldn't happen - check code on line ~161
- Should have: `if (!empty($attendee_credentials))`
- Report as bug if occurring

### "Credentials cut off or don't fit"
- Use standard abbreviations (shorter)
- Check certificate template width
- Consider smaller font if needed (custom modification)

### "Want old layout back"
- Revert to v1.7.3
- Or modify line ~161 to separate the display again
- Contact support for assistance

## Rollback Instructions

If you need to revert to the old separate-line display:

1. **Option A: Revert Plugin Version**
   - Re-install v1.7.3
   - Previous behavior restored

2. **Option B: Code Modification**
   ```php
   // Change line ~161 from:
   $name_with_credentials = $name;
   if (!empty($attendee_credentials)) {
       $name_with_credentials .= ', ' . $attendee_credentials;
   }
   $pdf->Cell($page_width, 0, $name_with_credentials, 0, 1, 'C');
   
   // Back to:
   $pdf->Cell($page_width, 0, $name, 0, 1, 'C');
   
   // And uncomment/re-add the credentials line:
   $pdf->SetXY(0, $credentials_position);
   $pdf->SetFont('Arial', '', 16);
   $pdf->Cell($page_width, 0, $attendee_credentials, 0, 1, 'C');
   ```

## Support

If you encounter issues with this change:
- Check VERSION_HISTORY.md for full changelog
- Review ACF_FIELDS_REFERENCE.md for field details
- Test with sample data to isolate issues
- Consider posting-processing adjustments to certificate positions

## Related Changes

This change affects:
- Certificate PDF generation (line ~161)
- `certificate_credentials_position` field (deprecated)
- Certificate layout vertical spacing

This change does NOT affect:
- Email sending
- CSV import/export
- Status tracking
- Any other plugin features
