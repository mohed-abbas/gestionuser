# Custom Field Management System - Technical Specification

**Project**: Moodle Custom Profile Field Management Enhancement  
**Plugin**: local_gestionuser  
**Date**: 2025-09-05  
**Version**: 2.1 (Simplified Approach)

## Executive Summary

Transform the plugin from hardcoded field definitions to a simple, manageable system that orchestrates existing Moodle custom profile fields. Administrators control visibility, auto-population, and validation rules through a native Moodle admin form with a single "Save Changes" button.

## Core Architecture

### Custom Field Management Principle
- **NO field creation** - leverage existing Moodle custom profile fields
- **Simple admin interface** using native Moodle form patterns
- **Single form submission** - no AJAX, no individual field updates
- **Basic functionality first** - advanced features for future releases
- **Respect Moodle settings** while adding plugin-specific controls

## Technical Requirements

### 1. Database Schema

**New Table: `local_gestionuser_field_config`**
```sql
CREATE TABLE local_gestionuser_field_config (
    id INT PRIMARY KEY AUTO_INCREMENT,
    fieldid INT NOT NULL,                    -- FK to user_info_field.id
    visible TINYINT(1) DEFAULT 1,           -- Show in user_form.php
    auto_populate TINYINT(1) DEFAULT 0,     -- Pre-fill with user/default data
    required TINYINT(1) DEFAULT 0,          -- Plugin-level required override
    timemodified INT(10) UNSIGNED NOT NULL DEFAULT 0,
    FOREIGN KEY (fieldid) REFERENCES user_info_field(id) ON DELETE CASCADE,
    UNIQUE KEY unique_field (fieldid)
);
```

### 2. Service Layer Architecture

**New Service: `classes/service/custom_field_management_service.php`**
```php
class custom_field_management_service {
    // Get all Moodle custom profile fields grouped by category
    public static function get_all_profile_fields_by_category()
    
    // Get plugin configuration for specific field
    public static function get_field_config($fieldid)
    
    // Update all field configurations at once
    public static function save_all_field_configs($configdata)
    
    // Get fields configured for user_form.php display
    public static function get_visible_fields_for_form()
    
    // Resolve field value (user data → Moodle default → empty)
    public static function resolve_field_value($fieldid, $userid)
    
    // Validate field against plugin + Moodle rules
    public static function validate_field_value($fieldid, $value)
}
```

### 3. Admin Interface Architecture

**New Admin Page: `custom_field_config.php`**
- **Native Moodle admin_settingpage** pattern
- **Single form submission** with "Save Changes" button
- **No AJAX** - uses standard Moodle form processing
- **Category-based organization** with simple layout

**Interface Structure:**
```
Custom Field Management Settings
├── Information du compte
│   ├── ☐ fonction (Show in form) ☐ Auto-populate ☐ Required
│   ├── ☐ département (Show in form) ☐ Auto-populate ☐ Required  
│   └── ☐ téléphone (Show in form) ☐ Auto-populate ☐ Required
├── Informations personnelles
│   ├── ☐ date_naissance (Show in form) ☐ Auto-populate ☐ Required
│   └── ...
└── [Save Changes] (Single button for entire form)
```

## Implementation Phases

### Phase 1: Database Foundation (Week 1)
**Goal**: Create database structure and basic service layer  
**Testable Outcome**: Database table exists, service methods work

**Tasks**:
1. Create `db/install.xml` entry for field_config table
2. Implement basic `custom_field_management_service.php`
3. Add database installation/upgrade scripts
4. Create unit tests for service methods

**Browser Testing**:
- Verify plugin installs without errors
- Check database table is created correctly
- Test service methods via debugging/logging

### Phase 2: Admin Configuration Interface (Week 2)  
**Goal**: Create working admin settings page  
**Testable Outcome**: Admin can view and configure field settings

**Tasks**:
1. Create `custom_field_config.php` admin page
2. Implement native Moodle form with checkboxes for each field
3. Add form processing and data persistence
4. Update `settings.php` to include link to configuration page
5. Add basic CSS styling

**Browser Testing**:
- Navigate to Site Admin → Plugins → Local plugins → User Management → Custom Field Configuration
- See all existing Moodle custom profile fields listed by category
- Toggle visibility, auto-populate, and required settings
- Click "Save Changes" - settings persist across page refreshes

### Phase 3: Dynamic User Form Integration (Week 3)
**Goal**: Update user_form.php to use configured fields  
**Testable Outcome**: User form shows only configured fields with proper behavior

**Tasks**:
1. Rewrite `classes/form/user_form.php` to load fields dynamically
2. Implement auto-population logic using `resolve_field_value()`
3. Use standard Moodle field validation (respects existing field rules)
4. Update form rendering to respect visibility settings
4. Update form rendering to respect visibility settings

**Browser Testing**:
- Create/edit users through plugin interface
- Verify only "visible" fields appear in form
- Test auto-population works for configured fields
- Confirm standard Moodle field validation works
- Ensure form submission saves data correctly

### Phase 4: Integration & Polish (Week 4)
**Goal**: Complete integration with existing controllers  
**Testable Outcome**: Full workflow from admin config to user management works seamlessly

**Tasks**:
1. Update `user_controller.php` to use new form system
2. Add proper capability checks for configuration page
3. Implement basic error handling and user feedback
4. Add language strings for new interface elements
5. Create basic documentation

**Browser Testing**:
- Test complete workflow: Admin configures fields → Staff creates users
- Verify permissions work correctly for different user roles
- Test error scenarios (invalid configurations, missing data)
- Confirm language strings display correctly

## Technical Implementation Details

### Native Moodle Form Pattern
```php
// In custom_field_config.php
$mform = new custom_field_config_form();
if ($mform->is_cancelled()) {
    redirect($returnurl);
} else if ($data = $mform->get_data()) {
    custom_field_management_service::save_all_field_configs($data);
    redirect($returnurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
}
```

### Form Processing
- **Single submission** handles all field configurations
- **Validation** occurs server-side using Moodle form API
- **Data persistence** through service layer
- **User feedback** via Moodle's notification system

### Value Resolution Logic
**Hierarchy (implemented in resolve_field_value()):**
1. **Current user data** (from user_info_data table)
2. **Moodle field defaults** (from user_info_field.defaultdata)
3. **Empty value** (user must fill)

## File Structure

```
local/gestionuser/
├── custom_field_config.php                    # NEW: Admin configuration page
├── classes/
│   ├── service/
│   │   ├── custom_field_management_service.php # NEW: Core management service
│   │   └── existing services...
│   ├── form/
│   │   ├── user_form.php                       # REPLACE: Dynamic field loading
│   │   └── custom_field_config_form.php       # NEW: Admin configuration form
│   └── controller/
│       └── existing controllers...              # UPDATE: Use new form system
├── db/
│   ├── install.xml                             # UPDATE: Add field_config table
│   ├── upgrade.php                             # UPDATE: Add upgrade steps
│   └── access.php                              # UPDATE: Add config capabilities
├── lang/
│   ├── en/local_gestionuser.php                # UPDATE: Add new language strings
│   └── fr/local_gestionuser.php                # UPDATE: Add new language strings
└── templates/
    └── custom_field_config.mustache           # NEW: Configuration interface template
```

## Quality Gates

### Phase Completion Criteria
- **Phase 1**: All unit tests pass, database installs cleanly
- **Phase 2**: Admin interface accessible, form submits successfully, data persists
- **Phase 3**: User form displays configured fields, validation works, data saves
- **Phase 4**: Complete workflow functional, error handling works, documentation complete

### Testing Strategy
- **Manual Testing**: Browser-based testing after each phase
- **Unit Tests**: Service layer methods and data operations
- **Integration Tests**: Form processing and controller integration
- **User Acceptance**: Admin and staff workflow testing

## Future Enhancements (Post-MVP)

### Phase 5: Enhanced Validation System (High Priority)
- **Hybrid validation**: Plugin-specific rules + Moodle data type validation
- **Custom validation rules**: Min/max length, regex patterns, custom validators
- **Field dependency validation**: Required field chains, conditional validation
- **Real-time validation feedback**: Client-side validation hints

### Phase 6: Advanced Field Management (Future)
- Bulk field operations (enable/disable multiple fields)
- Field ordering and custom grouping
- Import/export field configurations
- Advanced validation rules (regex, custom validators)

### Phase 6: Enhanced User Experience (Future)
- AJAX-based field toggling for real-time feedback
- Field dependency management (conditional fields)
- Custom field templates and presets
- Advanced auto-population rules

### Phase 7: Reporting & Analytics (Future)
- Field usage analytics
- Configuration audit logs
- User completion rate tracking
- Custom field data reporting

## Technical Benefits

✅ **Simplified Implementation:**
- Native Moodle patterns throughout
- Single form submission model
- No AJAX complexity initially
- Clear phase-by-phase testing

✅ **Maintainability:**
- Standard Moodle architecture
- Service layer separation
- Clean form processing
- Comprehensive testing strategy

✅ **User Experience:**
- Familiar Moodle admin interface
- Clear feedback and error handling
- Progressive enhancement capability
- Intuitive configuration workflow

## Success Metrics

- **Phase 1**: Database and service layer functional
- **Phase 2**: Admin can configure field settings and save changes
- **Phase 3**: Dynamic user forms work with configured settings
- **Phase 4**: Complete admin-to-staff workflow operational

**Implementation Timeline**: 4 weeks with clear weekly milestones and browser-testable deliverables.