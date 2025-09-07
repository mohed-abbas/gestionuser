# Field Orchestration System - Technical Specification

**Project**: Moodle Custom Profile Field Management Enhancement
**Plugin**: local_gestionuser
**Date**: 2025-09-02
**Version**: 2.0 (Field Orchestration Approach)

## Executive Summary

Transform the plugin from creating custom fields to orchestrating existing Moodle custom profile fields. Admins control visibility, auto-population, and validation rules for all Moodle custom profile fields within the plugin's user creation form.

## Core Architecture

### Field Orchestration Principle
- **NO field creation** - leverage existing Moodle custom profile fields
- **Plugin acts as controller layer** for field behavior in user_form.php
- **Respect Moodle settings** while adding plugin-specific controls
- **Dynamic form generation** based on admin configurations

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
    min_length INT NULL,                     -- Plugin validation rules
    max_length INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (fieldid) REFERENCES user_info_field(id) ON DELETE CASCADE,
    UNIQUE KEY unique_field (fieldid)
);
```

### 2. Service Layer Architecture

**New Service: `classes/service/field_orchestration_service.php`**
```php
class field_orchestration_service {
    // Get all Moodle custom profile fields grouped by category
    public static function get_all_profile_fields_by_category()
    
    // Get plugin configuration for specific field
    public static function get_field_config($fieldid)
    
    // Update field configuration
    public static function update_field_config($fieldid, $config)
    
    // Get fields configured for user_form.php display
    public static function get_visible_fields_for_form()
    
    // Resolve field value (user data → Moodle default → empty)
    public static function resolve_field_value($fieldid, $userid)
    
    // Validate field against plugin + Moodle rules
    public static function validate_field_value($fieldid, $value)
}
```

### 3. Form Integration

**Completely Replace: `classes/form/user_form.php`**
- Remove hardcoded field definitions
- **Dynamic field loading** from field_orchestration_service
- **Auto-population logic** at form render time
- **Hybrid validation**: Moodle data types + plugin business rules

**Form Generation Flow:**
```
1. Load all configured visible fields from field_orchestration_service
2. Group by Moodle categories (maintain category structure)
3. For each field: resolve_field_value() for auto-population
4. Apply plugin validation rules + inherit Moodle data type validation
5. Render using Moodle form API with dynamic field definitions
```

### 4. Admin Interface

**New Page: `field_config.php`**
- **Mirror Moodle's user profile field management UI**
- **Category-based organization** with collapsible sections
- **Per-field action buttons**: Show/Hide, Auto-populate On/Off, Required/Optional
- **Alert messages** for fields marked "not visible" in Moodle settings

**Interface Components:**
```
Category: "Information du compte" [▼ Expand/Collapse]
├── Field: "fonction" [Show/Hide] [Auto-populate] [Required] [⚠️ Not visible in Moodle]
├── Field: "département" [Show/Hide] [Auto-populate] [Required]
└── Field: "téléphone" [Show/Hide] [Auto-populate] [Optional]

Category: "Informations personnelles" [▼ Expand/Collapse]
├── Field: "date_naissance" [Show/Hide] [Auto-populate] [Required]
└── ...
```

### 5. Value Resolution Logic

**Hierarchy (implemented in resolve_field_value()):**
1. **Current user data** (from user_info_data table)
2. **Moodle field defaults** (from user_info_field.defaultdata)
3. **Empty value** (let user fill)

**Auto-population Timing:**
- **Form render time** when user opens the form
- **Pre-filled but editable** - users can modify values
- **Save submitted values** regardless of auto-population

### 6. Validation Strategy

**Hybrid Validation Model:**
- **Data Types**: Inherit from Moodle (text, textarea, select, date, etc.)
- **Required Rules**: Plugin-controlled (override Moodle required settings)
- **Length/Range Rules**: Plugin-controlled (min_length, max_length)
- **Format Rules**: Inherit from Moodle (email format, etc.)

## Implementation Phases

### Phase 1: Database & Service Foundation
1. Create `local_gestionuser_field_config` table via install.xml
2. Implement `field_orchestration_service.php`
3. Add migration logic for existing plugin settings

### Phase 2: Form System Replacement
1. Rewrite `user_form.php` for dynamic field loading
2. Implement auto-population logic
3. Add hybrid validation system

### Phase 3: Admin Interface
1. Create `field_config.php` admin page
2. Implement category-based field management UI
3. Add action buttons and configuration controls

### Phase 4: Integration & Polish
1. Update existing controllers to use new form system
2. Add capability checks and permissions
3. Test with various Moodle custom profile field configurations

## Technical Benefits

✅ **Architectural Improvements:**
- Eliminates field mapping complexity
- Leverages Moodle's native field system
- Cleaner separation of concerns
- More maintainable and extensible

✅ **User Experience:**
- Familiar Moodle-style admin interface
- Consistent with Moodle field management patterns
- Flexible field control without breaking Moodle conventions

✅ **Maintainability:**
- No custom field creation logic to maintain
- Plugin settings auto-sync with Moodle field changes
- Clear service layer for field orchestration logic

## File Structure Changes

```
local/gestionuser/
├── field_config.php                          # NEW: Admin field management page
├── classes/
│   ├── service/
│   │   ├── field_orchestration_service.php   # NEW: Core field management
│   │   └── existing services...
│   ├── form/
│   │   ├── user_form.php                     # REPLACE: Dynamic field loading
│   │   └── field_config_form.php             # NEW: Admin configuration form
│   └── controller/
│       ├── field_config_controller.php       # NEW: Admin page controller
│       └── existing controllers...
├── db/
│   ├── install.xml                           # UPDATE: Add field_config table
│   └── access.php                            # UPDATE: Add field config capabilities
└── templates/
    ├── field_config_page.mustache            # NEW: Admin interface template
    └── existing templates...
```

## Next Steps

This specification provides a complete roadmap for implementing the field orchestration system. The approach respects Moodle architecture while providing the flexibility you need for custom user management workflows.

**Ready for implementation** - Would you like to proceed with Phase 1 (Database & Service Foundation)?