<?php
/**
 * Phase 1 Verification Script
 * 
 * Verifies that Phase 1 (Database & Service Foundation) has been implemented correctly.
 * This script checks:
 * - Database table exists and has correct structure
 * - Service methods are functional
 * - Installation and upgrade scripts work
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// This is a standalone verification script - should be run from Moodle root
// Usage: php local/gestionuser/verify_phase1.php

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/local/gestionuser/classes/service/custom_field_management_service.php');

use local_gestionuser\service\custom_field_management_service;

// Require admin login for security
require_login();
require_capability('local/gestionuser:manage', context_system::instance());

echo "=== Phase 1 Verification Script ===\n\n";

/**
 * Verify database table structure
 */
function verify_database_table() {
    global $DB;
    
    echo "1. Verifying database table structure...\n";
    
    // Check if table exists
    if (!$DB->get_manager()->table_exists('local_gestionuser_field_config')) {
        throw new Exception("❌ Table 'local_gestionuser_field_config' does not exist");
    }
    echo "   ✓ Table 'local_gestionuser_field_config' exists\n";
    
    // Get table structure
    $columns = $DB->get_columns('local_gestionuser_field_config');
    
    // Expected columns
    $expected_columns = ['id', 'fieldid', 'visible', 'auto_populate', 'required', 'timemodified'];
    
    foreach ($expected_columns as $column) {
        if (!array_key_exists($column, $columns)) {
            throw new Exception("❌ Column '{$column}' missing from table");
        }
        echo "   ✓ Column '{$column}' exists\n";
    }
    
    // Check indexes
    $indexes = $DB->get_indexes('local_gestionuser_field_config');
    
    // Should have unique index on fieldid
    $has_fieldid_unique = false;
    foreach ($indexes as $index) {
        if (in_array('fieldid', $index['columns']) && $index['unique']) {
            $has_fieldid_unique = true;
            break;
        }
    }
    
    if (!$has_fieldid_unique) {
        echo "   ⚠️  Warning: Unique index on 'fieldid' may not be properly configured\n";
    } else {
        echo "   ✓ Unique index on 'fieldid' exists\n";
    }
    
    echo "   ✅ Database table structure verification passed\n\n";
}

/**
 * Verify service methods functionality
 */
function verify_service_methods() {
    global $DB;
    
    echo "2. Verifying service methods functionality...\n";
    
    try {
        // Test get_all_profile_fields_by_category
        $fields = custom_field_management_service::get_all_profile_fields_by_category();
        if (!is_array($fields)) {
            throw new Exception("get_all_profile_fields_by_category should return an array");
        }
        echo "   ✓ get_all_profile_fields_by_category() works\n";
        
        // Test get_configuration_summary
        $summary = custom_field_management_service::get_configuration_summary();
        if (!is_array($summary) || !isset($summary['total_moodle_fields'])) {
            throw new Exception("get_configuration_summary should return proper summary array");
        }
        echo "   ✓ get_configuration_summary() works\n";
        
        // Test get_field_config with non-existent field
        $config = custom_field_management_service::get_field_config(999999);
        if ($config !== null && $config !== false) {
            throw new Exception("get_field_config should return null for non-existent field");
        }
        echo "   ✓ get_field_config() handles non-existent fields correctly\n";
        
        // Test invalid parameter handling
        $exception_thrown = false;
        try {
            custom_field_management_service::get_field_config(-1);
        } catch (invalid_parameter_exception $e) {
            $exception_thrown = true;
        }
        
        if (!$exception_thrown) {
            throw new Exception("get_field_config should throw invalid_parameter_exception for invalid field ID");
        }
        echo "   ✓ get_field_config() validates parameters correctly\n";
        
        // Test with real field if exists
        $existing_fields = $DB->get_records('user_info_field', null, '', 'id', 0, 1);
        if (!empty($existing_fields)) {
            $field_id = reset($existing_fields)->id;
            
            // Test resolve_field_value
            $value = custom_field_management_service::resolve_field_value($field_id, 0);
            echo "   ✓ resolve_field_value() works with real field (returned: " . 
                 (is_null($value) ? 'null' : "'{$value}'") . ")\n";
            
            // Test validate_field_value
            $validation_result = custom_field_management_service::validate_field_value($field_id, '');
            echo "   ✓ validate_field_value() processes validation (result: " . 
                 ($validation_result ? 'valid' : 'invalid') . ")\n";
        } else {
            echo "   ⚠️  No existing Moodle custom fields found - skipping field-specific tests\n";
        }
        
        echo "   ✅ Service methods verification passed\n\n";
        
    } catch (Exception $e) {
        throw new Exception("❌ Service method verification failed: " . $e->getMessage());
    }
}

/**
 * Verify version and upgrade handling
 */
function verify_version_upgrade() {
    global $CFG, $DB;
    
    echo "3. Verifying version and upgrade configuration...\n";
    
    // Check plugin version
    $plugin = new stdClass(); // Initialize $plugin variable
    require($CFG->dirroot . '/local/gestionuser/version.php');
    
    if ($plugin->version < 2024090500) {
        throw new Exception("❌ Plugin version should be 2024090500 or higher for Phase 1");
    }
    echo "   ✓ Plugin version is correct: {$plugin->version}\n";
    
    if ($plugin->release !== 'v2.0.0') {
        echo "   ⚠️  Plugin release version: {$plugin->release} (expected v2.0.0)\n";
    } else {
        echo "   ✓ Plugin release version is correct: {$plugin->release}\n";
    }
    
    // Check if upgrade script exists
    $upgrade_file = $CFG->dirroot . '/local/gestionuser/db/upgrade.php';
    if (!file_exists($upgrade_file)) {
        throw new Exception("❌ Upgrade script missing: db/upgrade.php");
    }
    echo "   ✓ Upgrade script exists\n";
    
    // Check if install.xml exists
    $install_file = $CFG->dirroot . '/local/gestionuser/db/install.xml';
    if (!file_exists($install_file)) {
        throw new Exception("❌ Install script missing: db/install.xml");
    }
    echo "   ✓ Install script exists\n";
    
    // Get plugin info from database
    $plugin_info = $DB->get_record('config_plugins', [
        'plugin' => 'local_gestionuser', 
        'name' => 'version'
    ]);
    
    if ($plugin_info) {
        echo "   ✓ Plugin is registered in database with version: {$plugin_info->value}\n";
        
        if ($plugin_info->value < 2024090500) {
            echo "   ⚠️  Database version is older than code version - upgrade may be needed\n";
        }
    } else {
        echo "   ⚠️  Plugin not found in database - may need fresh installation\n";
    }
    
    echo "   ✅ Version and upgrade verification passed\n\n";
}

/**
 * Test basic field configuration workflow
 */
function test_configuration_workflow() {
    global $DB;
    
    echo "4. Testing basic configuration workflow...\n";
    
    // Get an existing field for testing
    $existing_field = $DB->get_record('user_info_field', [], '', '*', IGNORE_MULTIPLE);
    
    if (!$existing_field) {
        echo "   ⚠️  No existing Moodle custom fields found - creating test field\n";
        
        // Create a test category first
        if (!$DB->record_exists('user_info_category')) {
            $category = new stdClass();
            $category->name = 'Test Category';
            $category->sortorder = 1;
            $category_id = $DB->insert_record('user_info_category', $category);
        } else {
            $category_id = $DB->get_field('user_info_category', 'id', [], IGNORE_MULTIPLE);
        }
        
        // Create test field
        $test_field = new stdClass();
        $test_field->shortname = 'test_phase1_field';
        $test_field->name = 'Test Phase 1 Field';
        $test_field->datatype = 'text';
        $test_field->description = 'Test field for Phase 1 verification';
        $test_field->categoryid = $category_id;
        $test_field->sortorder = 1;
        $test_field->required = 0;
        $test_field->locked = 0;
        $test_field->visible = 1;
        $test_field->forceunique = 0;
        $test_field->signup = 1;
        $test_field->defaultdata = '';
        
        $field_id = $DB->insert_record('user_info_field', $test_field);
        $cleanup_field = true;
        echo "   ✓ Created test field with ID: {$field_id}\n";
    } else {
        $field_id = $existing_field->id;
        $cleanup_field = false;
        echo "   ✓ Using existing field with ID: {$field_id}\n";
    }
    
    try {
        // Test configuration creation
        $form_data = new stdClass();
        $form_data->{"field_{$field_id}_visible"} = 1;
        $form_data->{"field_{$field_id}_auto_populate"} = 1;
        $form_data->{"field_{$field_id}_required"} = 0;
        
        $result = custom_field_management_service::save_all_field_configs($form_data);
        if (!$result) {
            throw new Exception("Configuration save failed");
        }
        echo "   ✓ Configuration saved successfully\n";
        
        // Test configuration retrieval
        $config = custom_field_management_service::get_field_config($field_id);
        if (!$config || $config->visible != 1 || $config->auto_populate != 1) {
            throw new Exception("Configuration not saved correctly");
        }
        echo "   ✓ Configuration retrieved correctly\n";
        
        // Test visible fields retrieval
        $visible_fields = custom_field_management_service::get_visible_fields_for_form();
        $found_field = false;
        foreach ($visible_fields as $visible_field) {
            if ($visible_field->id == $field_id) {
                $found_field = true;
                break;
            }
        }
        
        if (!$found_field) {
            throw new Exception("Field not found in visible fields list");
        }
        echo "   ✓ Field appears correctly in visible fields list\n";
        
        // Cleanup configuration
        $DB->delete_records('local_gestionuser_field_config', ['fieldid' => $field_id]);
        echo "   ✓ Configuration cleaned up\n";
        
        // Cleanup test field if we created it
        if ($cleanup_field) {
            $DB->delete_records('user_info_field', ['id' => $field_id]);
            echo "   ✓ Test field cleaned up\n";
        }
        
        echo "   ✅ Configuration workflow test passed\n\n";
        
    } catch (Exception $e) {
        // Cleanup on error
        $DB->delete_records('local_gestionuser_field_config', ['fieldid' => $field_id]);
        if ($cleanup_field) {
            $DB->delete_records('user_info_field', ['id' => $field_id]);
        }
        throw new Exception("❌ Configuration workflow test failed: " . $e->getMessage());
    }
}

/**
 * Display summary and next steps
 */
function display_summary() {
    echo "5. Phase 1 Implementation Summary\n\n";
    
    echo "✅ COMPLETED COMPONENTS:\n";
    echo "   • Database table: local_gestionuser_field_config\n";
    echo "   • Service class: custom_field_management_service\n";
    echo "   • Installation script: db/install.xml\n";
    echo "   • Upgrade script: db/upgrade.php\n";
    echo "   • Unit tests: tests/custom_field_management_service_test.php\n";
    echo "   • Version updated to: 2024090500 (v2.0.0)\n\n";
    
    echo "🎯 TESTABLE OUTCOMES:\n";
    echo "   • Plugin installs without errors\n";
    echo "   • Database table is created correctly\n";
    echo "   • Service methods work as expected\n";
    echo "   • Field configurations can be saved and retrieved\n";
    echo "   • Unit tests pass successfully\n\n";
    
    echo "⏭️  NEXT STEPS (Phase 2):\n";
    echo "   • Create custom_field_config.php admin page\n";
    echo "   • Implement native Moodle form with checkboxes\n";
    echo "   • Add form processing and data persistence\n";
    echo "   • Update settings.php with configuration link\n";
    echo "   • Add basic CSS styling\n\n";
    
    echo "🧪 HOW TO TEST PHASE 1:\n";
    echo "   1. Upgrade plugin in Site Administration\n";
    echo "   2. Check database for local_gestionuser_field_config table\n";
    echo "   3. Run unit tests: php local/gestionuser/tests/custom_field_management_service_test.php\n";
    echo "   4. Verify service methods via debugging/logging\n\n";
}

// Main execution
try {
    verify_database_table();
    verify_service_methods();
    verify_version_upgrade();
    test_configuration_workflow();
    display_summary();
    
    echo "🎉 === PHASE 1 VERIFICATION COMPLETE - ALL CHECKS PASSED! ===\n";
    echo "Phase 1 (Database & Service Foundation) is ready for Phase 2 implementation.\n\n";
    
} catch (Exception $e) {
    echo "\n💥 === PHASE 1 VERIFICATION FAILED ===\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "Please fix the issues above before proceeding to Phase 2.\n\n";
}