<?php
/**
 * Custom Field Management Service - Business logic for custom profile field orchestration
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gestionuser\service;

use local_gestionuser\exception\validation_exception;
use local_gestionuser\exception\database_exception;

defined('MOODLE_INTERNAL') || die();

/**
 * Custom Field Management Service class
 * 
 * Handles business logic for managing Moodle custom profile fields through plugin configuration.
 * This service orchestrates existing Moodle fields rather than creating new ones,
 * providing admin control over visibility, auto-population, and validation.
 */
class custom_field_management_service
{

    /**
     * Retrieve all Moodle custom profile fields organized by category
     * 
     * @return array Associative array with category names as keys and field arrays as values
     * @throws database_exception if database query fails
     */
    public static function get_all_profile_fields_by_category(): array
    {
        global $DB;

        try {
            // Get all custom profile fields with their categories
            $sql = "SELECT uif.id, uif.shortname, uif.name, uif.datatype, uif.description, 
                           uif.categoryid, uif.sortorder, uif.required, uif.locked,
                           uif.visible, uif.forceunique, uif.signup, uif.defaultdata,
                           uic.name as category_name, uic.sortorder as category_sortorder
                    FROM {user_info_field} uif
                    JOIN {user_info_category} uic ON uif.categoryid = uic.id
                    ORDER BY uic.sortorder, uif.sortorder";

            $fields = $DB->get_records_sql($sql);

            // Group fields by category
            $categorized_fields = [];
            foreach ($fields as $field) {
                $category_name = $field->category_name;
                
                if (!isset($categorized_fields[$category_name])) {
                    $categorized_fields[$category_name] = [
                        'categoryid' => $field->categoryid,
                        'category_sortorder' => $field->category_sortorder,
                        'fields' => []
                    ];
                }

                // Add plugin configuration if exists
                $plugin_config = self::get_field_config($field->id);
                $field->plugin_config = $plugin_config;

                $categorized_fields[$category_name]['fields'][] = $field;
            }

            return $categorized_fields;

        } catch (\dml_exception $e) {
            throw new database_exception(
                'Failed to retrieve custom profile fields by category',
                ['error' => $e->getMessage()],
                database_exception::CONTEXT_SELECT,
                database_exception::SEVERITY_ERROR,
                ['sql' => $sql ?? '']
            );
        }
    }

    /**
     * Get plugin-specific configuration for a custom profile field
     * 
     * @param int $fieldid The user_info_field.id to lookup
     * @return \stdClass|null Configuration object or null if not found
     * @throws \invalid_parameter_exception if fieldid is invalid
     */
    public static function get_field_config(int $fieldid): ?\stdClass
    {
        global $DB;

        if ($fieldid <= 0) {
            throw new \invalid_parameter_exception('Field ID must be a positive integer');
        }

        try {
            $record = $DB->get_record('local_gestionuser_field_config', ['fieldid' => $fieldid]);
            return $record === false ? null : $record;
        } catch (\dml_exception $e) {
            throw new database_exception(
                'Failed to retrieve field configuration',
                ['fieldid' => $fieldid, 'error' => $e->getMessage()],
                database_exception::CONTEXT_SELECT,
                database_exception::SEVERITY_WARNING
            );
        }
    }

    /**
     * Save all field configurations from admin form submission
     * 
     * @param \stdClass $configdata Form data containing field configuration settings
     * @return bool Success status
     * @throws database_exception if save operation fails
     * @throws validation_exception if configuration data is invalid
     */
    public static function save_all_field_configs(\stdClass $configdata): bool
    {
        global $DB;

        // Validate input data
        if (empty($configdata)) {
            throw new validation_exception(
                'Configuration data cannot be empty',
                [],
                validation_exception::CONTEXT_REQUIRED_FIELD,
                validation_exception::SEVERITY_ERROR
            );
        }

        // Handle form data format with field_configs array
        if (isset($configdata->field_configs) && is_array($configdata->field_configs)) {
            return self::save_field_configs_array($configdata->field_configs);
        }

        // Handle legacy format or direct property format
        $transaction = $DB->start_delegated_transaction();

        try {
            $field_configs = [];
            
            // Extract field configurations from form data
            foreach ($configdata as $property => $value) {
                if (preg_match('/^(visible|auto_populate|required)_(\d+)$/', $property, $matches)) {
                    $setting_type = $matches[1];
                    $fieldid = (int)$matches[2];
                    
                    if (!isset($field_configs[$fieldid])) {
                        $field_configs[$fieldid] = [
                            'fieldid' => $fieldid,
                            'visible' => 1,
                            'auto_populate' => 0,
                            'required' => 0
                        ];
                    }
                    
                    $field_configs[$fieldid][$setting_type] = (int)$value;
                }
            }

            // Save each field configuration
            foreach ($field_configs as $fieldid => $config) {
                self::save_single_field_config($fieldid, $config);
            }

            $transaction->allow_commit();
            return true;

        } catch (\Exception $e) {
            $transaction->rollback($e);
            
            if ($e instanceof validation_exception) {
                throw $e;
            }
            
            throw new database_exception(
                'Failed to save field configurations',
                ['error' => $e->getMessage()],
                database_exception::CONTEXT_UPDATE,
                database_exception::SEVERITY_ERROR
            );
        }
    }

    /**
     * Save field configurations from array format
     * 
     * @param array $field_configs Array of field configuration objects
     * @return bool Success status
     */
    private static function save_field_configs_array(array $field_configs): bool
    {
        global $DB;
        
        $transaction = $DB->start_delegated_transaction();

        try {
            foreach ($field_configs as $config) {
                if (isset($config->fieldid)) {
                    $fieldid = (int)$config->fieldid;
                    $config_array = [
                        'fieldid' => $fieldid,
                        'visible' => isset($config->visible) ? (int)$config->visible : 1,
                        'auto_populate' => isset($config->auto_populate) ? (int)$config->auto_populate : 0,
                        'required' => isset($config->required) ? (int)$config->required : 0
                    ];
                    
                    self::save_single_field_config($fieldid, $config_array);
                }
            }

            $transaction->allow_commit();
            return true;

        } catch (\Exception $e) {
            $transaction->rollback($e);
            throw $e;
        }
    }

    /**
     * Save configuration for a single field
     * 
     * @param int $fieldid Field ID
     * @param array $config Configuration array
     */
    private static function save_single_field_config(int $fieldid, array $config): void
    {
        global $DB;

        // Validate field exists in Moodle
        if (!self::validate_field_exists($fieldid)) {
            throw new validation_exception(
                "Field ID {$fieldid} does not exist in Moodle custom profile fields",
                ["field_{$fieldid}" => [['message' => 'Field not found', 'type' => 'invalid_field']]],
                validation_exception::CONTEXT_CONSTRAINT,
                validation_exception::SEVERITY_ERROR
            );
        }

        // Get or create field configuration record
        $field_config = $DB->get_record('local_gestionuser_field_config', ['fieldid' => $fieldid]);
        
        if (!$field_config) {
            $field_config = new \stdClass();
            $field_config->fieldid = $fieldid;
        }

        // Update configuration properties
        $field_config->visible = isset($config['visible']) ? (int)$config['visible'] : 1;
        $field_config->auto_populate = isset($config['auto_populate']) ? (int)$config['auto_populate'] : 0;
        $field_config->required = isset($config['required']) ? (int)$config['required'] : 0;
        $field_config->timemodified = time();

        // Insert or update record
        if (isset($field_config->id)) {
            $DB->update_record('local_gestionuser_field_config', $field_config);
        } else {
            $DB->insert_record('local_gestionuser_field_config', $field_config);
        }
    }

    /**
     * Get fields marked as visible for display in user forms
     * 
     * @param string $context Optional context filter (default: 'user_form')
     * @return array Array of field objects configured for visibility
     */
    public static function get_visible_fields_for_form(string $context = 'user_form'): array
    {
        global $DB;

        try {
            // Get visible fields with their Moodle configuration
            $sql = "SELECT uif.id, uif.shortname, uif.name, uif.datatype, uif.description,
                           uif.categoryid, uif.sortorder, uif.required as moodle_required, 
                           uif.defaultdata, uif.param1, uif.param2, uif.param3, uif.param4, uif.param5,
                           lgfc.visible, lgfc.auto_populate, lgfc.required as plugin_required,
                           uic.name as category_name, uic.sortorder as category_sortorder
                    FROM {user_info_field} uif
                    JOIN {user_info_category} uic ON uif.categoryid = uic.id
                    JOIN {local_gestionuser_field_config} lgfc ON uif.id = lgfc.fieldid
                    WHERE lgfc.visible = 1
                      AND uif.visible = 1  -- Respect Moodle's visibility setting
                    ORDER BY uic.sortorder, uif.sortorder";

            $fields = $DB->get_records_sql($sql);

            // Add resolved field values and processing info
            foreach ($fields as $field) {
                $field->context = $context;
                $field->effective_required = $field->moodle_required || $field->plugin_required;
            }

            return array_values($fields);

        } catch (\dml_exception $e) {
            throw new database_exception(
                'Failed to retrieve visible fields for form',
                ['context' => $context, 'error' => $e->getMessage()],
                database_exception::CONTEXT_SELECT,
                database_exception::SEVERITY_WARNING
            );
        }
    }

    /**
     * Resolve field value using hierarchical priority system
     * Priority: existing user data > Moodle field default > empty
     * 
     * @param int $fieldid The field to resolve value for
     * @param int $userid The target user (0 for new users)
     * @return mixed Resolved field value or null
     * @throws \invalid_parameter_exception if parameters are invalid
     */
    public static function resolve_field_value(int $fieldid, int $userid = 0)
    {
        global $DB;

        if ($fieldid <= 0) {
            throw new \invalid_parameter_exception('Field ID must be a positive integer');
        }

        try {
            // Priority 1: Get existing user data if userid provided
            if ($userid > 0) {
                $user_data = $DB->get_field('user_info_data', 'data', 
                    ['userid' => $userid, 'fieldid' => $fieldid]);
                
                if ($user_data !== false && $user_data !== null && $user_data !== '') {
                    return $user_data;
                }
            }

            // Priority 2: Get Moodle field default
            $default_data = $DB->get_field('user_info_field', 'defaultdata', ['id' => $fieldid]);
            if ($default_data !== false && $default_data !== null && $default_data !== '') {
                return $default_data;
            }

            // Priority 3: Return empty (let user fill)
            return null;

        } catch (\dml_exception $e) {
            throw new database_exception(
                'Failed to resolve field value',
                ['fieldid' => $fieldid, 'userid' => $userid, 'error' => $e->getMessage()],
                database_exception::CONTEXT_SELECT,
                database_exception::SEVERITY_WARNING
            );
        }
    }

    /**
     * Validate field value against both plugin and Moodle rules
     * 
     * @param int $fieldid Field to validate against
     * @param mixed $value Value to validate
     * @return bool Validation success status
     * @throws validation_exception if validation fails with detailed error message
     */
    public static function validate_field_value(int $fieldid, $value): bool
    {
        global $DB;

        try {
            // Get field configuration
            $field = $DB->get_record('user_info_field', ['id' => $fieldid]);
            if (!$field) {
                throw new validation_exception(
                    'Field not found for validation',
                    ["field_{$fieldid}" => [['message' => 'Field not found', 'type' => 'invalid_field']]],
                    validation_exception::CONTEXT_CONSTRAINT,
                    validation_exception::SEVERITY_ERROR
                );
            }

            $field_config = self::get_field_config($fieldid);
            $validation_errors = [];

            // Check required field validation (plugin takes precedence)
            $is_required = ($field_config && $field_config->required) || $field->required;
            if ($is_required && (empty($value) && $value !== '0')) {
                $validation_errors["field_{$fieldid}"][] = [
                    'message' => 'Field is required',
                    'type' => 'required'
                ];
            }

            // Validate based on Moodle field data type
            if (!empty($value)) {
                switch ($field->datatype) {
                    case 'text':
                        // Text field validation - check length if specified
                        if (!empty($field->param1) && strlen($value) > $field->param1) {
                            $validation_errors["field_{$fieldid}"][] = [
                                'message' => "Text too long (max {$field->param1} characters)",
                                'type' => 'length'
                            ];
                        }
                        break;

                    case 'menu':
                        // Menu field validation - check if value is in allowed options
                        if (!empty($field->param1)) {
                            $allowed_options = explode("\n", $field->param1);
                            $allowed_options = array_map('trim', $allowed_options);
                            if (!in_array($value, $allowed_options)) {
                                $validation_errors["field_{$fieldid}"][] = [
                                    'message' => 'Invalid menu selection',
                                    'type' => 'constraint'
                                ];
                            }
                        }
                        break;

                    case 'checkbox':
                        // Checkbox validation - should be 0 or 1
                        if (!in_array($value, [0, 1, '0', '1'])) {
                            $validation_errors["field_{$fieldid}"][] = [
                                'message' => 'Invalid checkbox value',
                                'type' => 'format'
                            ];
                        }
                        break;

                    case 'datetime':
                        // Date validation - check if valid timestamp
                        if (!is_numeric($value) || $value < 0) {
                            $validation_errors["field_{$fieldid}"][] = [
                                'message' => 'Invalid date format',
                                'type' => 'format'
                            ];
                        }
                        break;
                }
            }

            // If validation errors exist, throw exception
            if (!empty($validation_errors)) {
                throw new validation_exception(
                    'Field validation failed',
                    $validation_errors,
                    validation_exception::CONTEXT_FORMAT,
                    validation_exception::SEVERITY_ERROR,
                    ['fieldid' => $fieldid, 'value' => $value]
                );
            }

            return true;

        } catch (\dml_exception $e) {
            throw new database_exception(
                'Failed to validate field value',
                ['fieldid' => $fieldid, 'error' => $e->getMessage()],
                database_exception::CONTEXT_SELECT,
                database_exception::SEVERITY_ERROR
            );
        }
    }

    /**
     * Validate that a field exists in Moodle's custom profile fields
     * 
     * @param int $fieldid Field ID to validate
     * @return bool True if field exists
     */
    private static function validate_field_exists(int $fieldid): bool
    {
        global $DB;
        
        return $DB->record_exists('user_info_field', ['id' => $fieldid]);
    }

    /**
     * Get summary statistics about field configurations
     * 
     * @return array Summary statistics
     */
    public static function get_configuration_summary(): array
    {
        global $DB;

        try {
            $total_fields = $DB->count_records('user_info_field');
            $configured_fields = $DB->count_records('local_gestionuser_field_config');
            $visible_fields = $DB->count_records('local_gestionuser_field_config', ['visible' => 1]);
            $auto_populate_fields = $DB->count_records('local_gestionuser_field_config', ['auto_populate' => 1]);
            $required_fields = $DB->count_records('local_gestionuser_field_config', ['required' => 1]);

            return [
                'total_moodle_fields' => $total_fields,
                'configured_fields' => $configured_fields,
                'visible_fields' => $visible_fields,
                'auto_populate_fields' => $auto_populate_fields,
                'plugin_required_fields' => $required_fields,
                'unconfigured_fields' => $total_fields - $configured_fields
            ];

        } catch (\dml_exception $e) {
            throw new database_exception(
                'Failed to retrieve configuration summary',
                ['error' => $e->getMessage()],
                database_exception::CONTEXT_SELECT,
                database_exception::SEVERITY_WARNING
            );
        }
    }

    /**
     * Export all field configurations to JSON format
     * 
     * @return array Configuration data with metadata
     * @throws database_exception if export fails
     */
    public static function export_field_configurations(): array
    {
        global $DB;

        try {
            $export_data = [
                'version' => '1.0',
                'export_date' => date('Y-m-d H:i:s'),
                'plugin_version' => get_config('local_gestionuser', 'version'),
                'configurations' => []
            ];

            // Get all field configurations
            $configs = $DB->get_records('local_gestionuser_field_config');
            
            foreach ($configs as $config) {
                // Get field details for reference
                $field = $DB->get_record('user_info_field', ['id' => $config->fieldid]);
                
                if ($field) {
                    $export_data['configurations'][] = [
                        'field_id' => $config->fieldid,
                        'field_shortname' => $field->shortname,
                        'field_name' => $field->name,
                        'field_datatype' => $field->datatype,
                        'visible' => (bool)$config->visible,
                        'auto_populate' => (bool)$config->auto_populate,
                        'required' => (bool)$config->required,
                        'timemodified' => $config->timemodified
                    ];
                }
            }

            return $export_data;

        } catch (\dml_exception $e) {
            throw new database_exception(
                'Failed to export field configurations',
                ['error' => $e->getMessage()],
                database_exception::CONTEXT_SELECT,
                database_exception::SEVERITY_ERROR
            );
        }
    }

    /**
     * Import field configurations from JSON data
     * 
     * @param array $import_data Configuration data to import
     * @param bool $overwrite Whether to overwrite existing configurations
     * @return array Import results with statistics
     * @throws validation_exception if import data is invalid
     * @throws database_exception if import fails
     */
    public static function import_field_configurations(array $import_data, bool $overwrite = false): array
    {
        global $DB;

        // Validate import data structure
        if (empty($import_data['configurations']) || !is_array($import_data['configurations'])) {
            throw new validation_exception(
                'Invalid import data structure',
                ['import_data' => [['message' => 'Missing or invalid configurations array', 'type' => 'structure']]],
                validation_exception::CONTEXT_FORMAT,
                validation_exception::SEVERITY_ERROR
            );
        }

        $results = [
            'imported' => 0,
            'skipped' => 0,
            'updated' => 0,
            'errors' => [],
            'warnings' => []
        ];

        $transaction = $DB->start_delegated_transaction();

        try {
            foreach ($import_data['configurations'] as $config_data) {
                // Validate required fields
                if (!isset($config_data['field_shortname']) || !isset($config_data['visible'])) {
                    $results['errors'][] = 'Missing required fields in configuration';
                    continue;
                }

                // Find field by shortname
                $field = $DB->get_record('user_info_field', ['shortname' => $config_data['field_shortname']]);
                
                if (!$field) {
                    $results['warnings'][] = "Field '{$config_data['field_shortname']}' not found - skipping";
                    $results['skipped']++;
                    continue;
                }

                // Check if configuration already exists
                $existing_config = $DB->get_record('local_gestionuser_field_config', ['fieldid' => $field->id]);
                
                if ($existing_config && !$overwrite) {
                    $results['warnings'][] = "Configuration for '{$config_data['field_shortname']}' exists - skipping";
                    $results['skipped']++;
                    continue;
                }

                // Prepare configuration data
                $field_config = new \stdClass();
                $field_config->fieldid = $field->id;
                $field_config->visible = isset($config_data['visible']) ? (int)$config_data['visible'] : 1;
                $field_config->auto_populate = isset($config_data['auto_populate']) ? (int)$config_data['auto_populate'] : 0;
                $field_config->required = isset($config_data['required']) ? (int)$config_data['required'] : 0;
                $field_config->timemodified = time();

                if ($existing_config) {
                    // Update existing configuration
                    $field_config->id = $existing_config->id;
                    $DB->update_record('local_gestionuser_field_config', $field_config);
                    $results['updated']++;
                } else {
                    // Create new configuration
                    $DB->insert_record('local_gestionuser_field_config', $field_config);
                    $results['imported']++;
                }
            }

            $transaction->allow_commit();
            return $results;

        } catch (\Exception $e) {
            $transaction->rollback($e);
            throw new database_exception(
                'Failed to import field configurations',
                ['error' => $e->getMessage()],
                database_exception::CONTEXT_UPDATE,
                database_exception::SEVERITY_ERROR
            );
        }
    }

    /**
     * Reset all field configurations to defaults
     * 
     * @param bool $confirm_reset Safety confirmation flag
     * @return bool Success status
     * @throws database_exception if reset fails
     */
    public static function reset_all_configurations(bool $confirm_reset = false): bool
    {
        global $DB;

        if (!$confirm_reset) {
            throw new validation_exception(
                'Reset operation requires confirmation',
                ['confirm' => [['message' => 'Reset not confirmed', 'type' => 'safety']]],
                validation_exception::CONTEXT_CONSTRAINT,
                validation_exception::SEVERITY_WARNING
            );
        }

        try {
            $DB->delete_records('local_gestionuser_field_config');
            return true;
        } catch (\dml_exception $e) {
            throw new database_exception(
                'Failed to reset field configurations',
                ['error' => $e->getMessage()],
                database_exception::CONTEXT_DELETE,
                database_exception::SEVERITY_ERROR
            );
        }
    }

    /**
     * Get field configuration template for common setups
     * 
     * @param string $template_name Template name (e.g., 'all_visible', 'required_only')
     * @return array Template configuration data
     * @throws validation_exception if template not found
     */
    public static function get_configuration_template(string $template_name): array
    {
        $templates = [
            'all_visible' => [
                'name' => 'All Fields Visible',
                'description' => 'Make all custom profile fields visible in user forms',
                'defaults' => ['visible' => 1, 'auto_populate' => 0, 'required' => 0]
            ],
            'required_only' => [
                'name' => 'Required Fields Only',
                'description' => 'Show only Moodle-required fields',
                'defaults' => ['visible' => 0, 'auto_populate' => 0, 'required' => 0],
                'conditions' => ['moodle_required' => 1]
            ],
            'auto_populate_all' => [
                'name' => 'Auto-populate All',
                'description' => 'Enable auto-population for all visible fields',
                'defaults' => ['visible' => 1, 'auto_populate' => 1, 'required' => 0]
            ]
        ];

        if (!isset($templates[$template_name])) {
            throw new validation_exception(
                'Configuration template not found',
                ['template' => [['message' => "Template '{$template_name}' not found", 'type' => 'not_found']]],
                validation_exception::CONTEXT_CONSTRAINT,
                validation_exception::SEVERITY_ERROR
            );
        }

        return $templates[$template_name];
    }

    /**
     * Apply configuration template to all fields
     * 
     * @param string $template_name Template to apply
     * @return array Application results with statistics
     * @throws validation_exception if template not found
     * @throws database_exception if application fails
     */
    public static function apply_configuration_template(string $template_name): array
    {
        $template = self::get_configuration_template($template_name);
        $fields = self::get_all_profile_fields_by_category();
        
        $results = ['applied' => 0, 'skipped' => 0, 'errors' => []];
        
        foreach ($fields as $category_data) {
            foreach ($category_data['fields'] as $field) {
                try {
                    // Check template conditions
                    if (isset($template['conditions'])) {
                        $should_apply = true;
                        
                        if (isset($template['conditions']['moodle_required']) && 
                            $template['conditions']['moodle_required'] && !$field->required) {
                            $should_apply = false;
                        }
                        
                        if (!$should_apply) {
                            $results['skipped']++;
                            continue;
                        }
                    }
                    
                    // Apply template defaults
                    self::save_single_field_config($field->id, $template['defaults']);
                    $results['applied']++;
                    
                } catch (\Exception $e) {
                    $results['errors'][] = "Failed to apply template to field {$field->shortname}: " . $e->getMessage();
                }
            }
        }
        
        return $results;
    }
}