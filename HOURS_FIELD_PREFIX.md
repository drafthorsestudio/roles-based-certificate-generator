# Hours Field Prefix Customization

## Overview
The certificate generator allows you to customize the text that precedes the attendee hours value on certificates. By default, it displays "CE Hours: 5" (or whatever the hours value is), but you can now customize "CE Hours" to any text you want.

## ACF Field Setup

### Field Name
`hours_field_prefix`

### Field Configuration
- **Field Label:** Hours Field Prefix
- **Field Name:** `hours_field_prefix`
- **Field Type:** Text
- **Instructions:** Enter the text to display before the hours value (e.g., "Contact Hours", "Training Hours", "CPE Credits"). Leave blank to use default "CE Hours".
- **Required:** No
- **Default Value:** (leave empty - code defaults to "CE Hours")
- **Placeholder Text:** CE Hours

### Field Location
Add this field to your **Training** post type, typically in the same field group as your other certificate-related fields.

## Usage Examples

### Example 1: Continuing Education Hours
**ACF Field Value:** `Continuing Education Hours`  
**Certificate Display:** `Continuing Education Hours: 5`

### Example 2: CPE Credits
**ACF Field Value:** `CPE Credits`  
**Certificate Display:** `CPE Credits: 3.5`

### Example 3: Contact Hours
**ACF Field Value:** `Contact Hours`  
**Certificate Display:** `Contact Hours: 8`

### Example 4: Default (Empty Field)
**ACF Field Value:** (empty)  
**Certificate Display:** `CE Hours: 5`

## Behavior

### When Field is Set
If the `hours_field_prefix` field contains any text, that text will be used exactly as entered, followed by `: ` and the hours value.

### When Field is Empty
If the field is empty or not set, the system defaults to `CE Hours`.

### When Hours Value is Empty
If the `attendee_hours` field (in the attendee repeater) is empty, nothing is displayed on the certificate - not even the prefix.

## Implementation Details

### Code Location
The prefix is retrieved and used in the `generate_certificate()` function:

```php
// Get customizable hours field prefix (default to "CE Hours" if not set)
$hours_field_prefix = get_field('hours_field_prefix', $course_id);
if (empty($hours_field_prefix)) {
    $hours_field_prefix = 'CE Hours'; // Default value
}

// Later in the PDF generation:
$pdf->Cell($page_width, 0, !empty($attendee_hours) ? $hours_field_prefix.": ".$attendee_hours : "", 0, 1, 'C');
```

### Field Scope
This is a **per-training** field, meaning:
- Each training post can have its own custom prefix
- Different trainings can use different prefixes
- The prefix applies to ALL attendees in that specific training

## Best Practices

### Consistency
- Use the same prefix across similar types of trainings
- Consider creating a style guide for your organization

### Length
- Keep prefixes reasonably short (under 30 characters)
- Very long prefixes may affect certificate layout

### Formatting
- The system automatically adds `: ` after your prefix
- Don't include the colon in your field value
- Use proper capitalization as it appears exactly as entered

### Common Prefixes by Industry

**Healthcare:**
- CE Hours
- Continuing Education Hours
- Contact Hours
- CME Credits

**Accounting:**
- CPE Credits
- CPE Hours

**Education:**
- Professional Development Hours
- Training Hours
- PD Credits

**Legal:**
- CLE Credits
- Continuing Legal Education Hours

**Social Work:**
- CEU Credits
- Continuing Education Units

## Troubleshooting

### Prefix Not Showing on Certificate
1. Verify the ACF field `hours_field_prefix` exists and is assigned to the Training post type
2. Check that you've entered a value in the field for that specific training
3. Confirm the attendee has hours entered in the `attendee_hours` field
4. Check debug.log for any errors during certificate generation

### Prefix Shows But Hours Don't
- Verify the `attendee_hours` field in the attendee repeater has a value
- Check for any PHP errors in debug.log
- Ensure the hours position (`certificate_hours_position`) is set correctly

### Wrong Prefix Appearing
- You may be looking at an old/cached certificate
- Delete existing certificates and regenerate
- Verify you're editing the correct training post

## Migration from Previous Version

### If You Had Hardcoded "CE Hours"
No action needed - "CE Hours" is now the default. Your existing certificates will continue to work the same way.

### If You Want to Customize
1. Add the `hours_field_prefix` ACF field to your Training post type
2. Edit each training where you want a different prefix
3. Enter your desired prefix text
4. Regenerate certificates for those trainings

## Related Fields

### Required Attendee Fields
- `attendee` - Name of the attendee
- `attendee_hours` - Number of hours (the value that appears after the prefix)
- `attendee_email` - Email address for delivery

### Optional Certificate Position Fields
- `certificate_hours_position` - Y-axis position for the hours line (default: 160)

## Version History
- **v1.7.2** - Added customizable hours field prefix
- **v1.0-v1.7.1** - Hardcoded "CE Hours" prefix

## Support Notes

When supporting users with this feature:
1. Remind them the colon is added automatically
2. Show them examples of common prefixes
3. Explain that empty field = default "CE Hours"
4. Clarify it's per-training, not per-attendee
