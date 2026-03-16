# Quick Setup: Hours Field Prefix

## 🎯 What This Does
Lets you customize the text before the hours value on certificates.  
Default: "CE Hours: 5" → Can be changed to: "Contact Hours: 5" or anything you want!

## 📋 Quick Setup (5 minutes)

### Step 1: Add ACF Field
1. Go to: **Custom Fields** → Edit your Training field group
2. Click **Add Field**
3. Configure:
   - **Field Label:** `Hours Field Prefix`
   - **Field Name:** `hours_field_prefix`
   - **Field Type:** `Text`
   - **Required:** `No`
   - **Instructions:** "Enter text to display before hours (e.g., Contact Hours, CPE Credits). Leave blank for default 'CE Hours'."
4. Click **Update**

### Step 2: Use It
1. Edit any **Training** post
2. Find the new **Hours Field Prefix** field
3. Enter your desired text (e.g., "Contact Hours")
4. Leave blank to use default "CE Hours"
5. **Update** the post

### Step 3: Test
1. Generate a certificate for that training
2. Check the PDF - you should see your custom prefix!

## 💡 Common Examples

| Field Value | Certificate Shows |
|------------|-------------------|
| `Contact Hours` | Contact Hours: 5 |
| `CPE Credits` | CPE Credits: 3.5 |
| `Training Hours` | Training Hours: 8 |
| `CEU Credits` | CEU Credits: 2 |
| (empty) | CE Hours: 5 |

## ⚠️ Important Notes

- **DON'T include the colon** - it's added automatically
- **Applies to all attendees** in that training
- **Empty = default** "CE Hours"
- **Per-training** - each training can have different prefix

## 🐛 Troubleshooting

**Not showing on certificate?**
- ✅ Check ACF field exists and is assigned to Training post type
- ✅ Verify you saved the training after entering prefix
- ✅ Make sure attendee has hours value in repeater field
- ✅ Try regenerating the certificate

**Still shows "CE Hours"?**
- Field is probably empty (which is fine - that's the default!)
- Check you're editing the correct training post

## 📚 Full Documentation
See `HOURS_FIELD_PREFIX.md` for complete details, examples, and troubleshooting.
