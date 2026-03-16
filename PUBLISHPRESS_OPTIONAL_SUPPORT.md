# PublishPress Optional Support

## Overview
As of v1.7.1, the Certificate Generator plugin no longer **requires** PublishPress to function. It now works with both PublishPress groups AND standard WordPress roles.

## How It Works

### Automatic Detection
The plugin detects whether PublishPress is installed and active:

**With PublishPress:**
```php
if (function_exists('pp_get_all_groups')) {
    // Use PublishPress groups
    $pp_groups = pp_get_all_groups();
}
```

**Without PublishPress:**
```php
// Fallback to WordPress roles
global $wp_roles;
$available_roles = $wp_roles->get_names();
```

## Settings Page

### Role Selection Dropdown
- **With PublishPress:** Shows PublishPress groups (e.g., "Mid America Editor", "Great Lakes Coordinator")
- **Without PublishPress:** Shows standard WP roles (e.g., "Administrator", "Editor", "Author")

### User Group Detection
**With PublishPress:**
```php
$user_groups = pp_get_groups_for_user($user_id);
// Returns PublishPress group objects
```

**Without PublishPress:**
```php
$user = get_userdata($user_id);
$user_groups = []; // Convert roles to objects
foreach ($user->roles as $role) {
    $user_groups[] = (object) [
        'metagroup_id' => $role,
        'label' => ucwords(str_replace('_', ' ', $role))
    ];
}
```

## Configuration Examples

### Example 1: PublishPress Groups to Taxonomy
```
Role/Group: mid_america_editor
Maps to: mid-america-pttc (from 'group' taxonomy)
```

### Example 2: WordPress Roles to Taxonomy
```
Role/Group: editor
Maps to: region-1 (from 'region' taxonomy)
```

## Migration from PublishPress-Only

If you previously had the plugin working with PublishPress and now want to use standard WordPress roles:

1. **Backup existing mappings** - Note your current role → group mappings
2. **Go to Settings** - Certificate Generator → Settings
3. **Clear existing mappings** - Remove PublishPress group mappings
4. **Add new mappings** - Map WordPress roles to your taxonomy terms
5. **Save** - Settings will now use WordPress roles

## User Experience

### For Administrators
No change - the settings interface looks the same, it just shows different roles in the dropdown.

### For End Users
No change - they still only see trainings tagged with their assigned group/taxonomy term.

### For Certificate Generation
No change - the same filtering logic applies regardless of whether using PublishPress or WP roles.

## Technical Details

### Functions Modified
1. **certificate_generator_settings_page()** - Settings interface
   - Checks for PublishPress availability
   - Falls back to WP roles if needed

2. **get_current_user_attc_groups()** - User group detection
   - Tries PublishPress first
   - Falls back to WP roles
   - Normalizes data structure for consistency

3. **get_matching_role_mappings()** - Role matching
   - Works with both data structures
   - Uses 'metagroup_id' property (consistent for both)

### Data Structure Consistency
Both PublishPress groups and WP roles are converted to this structure:
```php
(object) [
    'metagroup_id' => 'role_key',
    'label' => 'Display Name'
]
```

This ensures the rest of the plugin code works identically regardless of source.

## Troubleshooting

### "No roles showing in dropdown"
- Check if PublishPress is activated (if you're expecting PP groups)
- Verify WordPress roles exist: Dashboard → Users → Add New (see role dropdown)
- Check debug.log for errors

### "Filtering not working"
- Verify role mappings are saved: Settings → Certificate Generator → Settings
- Check user has the correct role: Dashboard → Users → Edit User
- Enable debug mode: Add `?debug=1` to URL to see current roles
- Check taxonomy terms are assigned to training posts

### "Fatal error: pp_get_groups_for_user"
- This should no longer happen in v1.7.1+
- Verify you're using the latest plugin version
- Check the function is wrapped in `function_exists()` check

## Benefits

### Flexibility
- Works with OR without PublishPress
- No forced dependency on premium plugins
- Easier to set up on new sites

### Backward Compatibility
- Existing PublishPress configurations continue to work
- No breaking changes for current users
- Smooth transition path if removing PublishPress

### Simplicity
- Standard WordPress roles are simpler for small teams
- PublishPress groups available for complex organizations
- Same interface for both approaches

## Version History
- **v1.7.1** - Added PublishPress optional support
- **v1.7** - Email customization features
- **v1.6** - Admin settings page
- **v1.5** - Status tracking system
- **v1.0-v1.4** - Core functionality and batch processing

