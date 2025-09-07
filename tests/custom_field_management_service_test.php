<?php
/**
 * Custom Field Management Service Tests (Phase 1)
 * 
 * Tests for custom field management service functionality including:
 * - Database operations and CRUD functionality
 * - Business logic validation and error handling
 * - Field configuration management
 * - Value resolution and validation logic
 *
 * @package    local_gestionuser
 * @subpackage tests
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gestionuser\tests;

use local_gestionuser\service\custom_field_management_service;
use local_gestionuser\exception\validation_exception;
use local_gestionuser\exception\database_exception;

defined('MOODLE_INTERNAL') || die();

/**
 * Custom Field Management Service Test Class
 * 
 * Unit tests for Phase 1 custom field management service functionality.
 * Tests service layer methods, database operations, and business logic validation.
 */
class custom_field_management_service_test
{
    /** @var array Test field data for testing */
    private $test_fields = [];
    
    /** @var array Test categories for field organization */
    private $test_categories = [];

    /**
     * Set up test data before running tests
     * Creates test custom profile fields and categories
     */
    public function setUp()
    {
        global $DB;
        
        echo "Setting up test data...\n";
        
        // Create test category
        $category = new \stdClass();
        $category->name = 'Test Category';
        $category->sortorder = 1;
        $category_id = $DB->insert_record('user_info_category', $category);
        $this->test_categories[] = $category_id;
        
        // Create test text field
        $field1 = new \stdClass();
        $field1->shortname = 'test_text_field';
        $field1->name = 'Test Text Field';
        $field1->datatype = 'text';
        $field1->description = 'Test text field for unit testing';
        $field1->categoryid = $category_id;
        $field1->sortorder = 1;
        $field1->required = 0;
        $field1->locked = 0;
        $field1->visible = 1;
        $field1->forceunique = 0;
        $field1->signup = 1;
        $field1->defaultdata = 'Default Value';
        $field1->param1 = '255'; // Max length
        $field1_id = $DB->insert_record('user_info_field', $field1);
        $this->test_fields[] = $field1_id;
        
        // Create test menu field
        $field2 = new \stdClass();
        $field2->shortname = 'test_menu_field';
        $field2->name = 'Test Menu Field';
        $field2->datatype = 'menu';
        $field2->description = 'Test menu field for unit testing';
        $field2->categoryid = $category_id;
        $field2->sortorder = 2;
        $field2->required = 1;
        $field2->locked = 0;
        $field2->visible = 1;
        $field2->forceunique = 0;
        $field2->signup = 1;
        $field2->defaultdata = 'Option1';
        $field2->param1 = "Option1\nOption2\nOption3"; // Menu options
        $field2_id = $DB->insert_record('user_info_field', $field2);
        $this->test_fields[] = $field2_id;
        
        // Create test checkbox field
        $field3 = new \stdClass();
        $field3->shortname = 'test_checkbox_field';
        $field3->name = 'Test Checkbox Field';
        $field3->datatype = 'checkbox';
        $field3->description = 'Test checkbox field for unit testing';
        $field3->categoryid = $category_id;
        $field3->sortorder = 3;
        $field3->required = 0;
        $field3->locked = 0;
        $field3->visible = 1;
        $field3->forceunique = 0;
        $field3->signup = 1;
        $field3->defaultdata = '0';
        $field3_id = $DB->insert_record('user_info_field', $field3);
        $this->test_fields[] = $field3_id;
        
        echo "✓ Test data created successfully\n";
    }
    
    /**
     * Clean up test data after running tests
     */
    public function tearDown()
    {
        global $DB;
        
        echo "Cleaning up test data...\n";
        
        // Remove test field configurations
        foreach ($this->test_fields as $field_id) {
            $DB->delete_records('local_gestionuser_field_config', ['fieldid' => $field_id]);
        }
        
        // Remove test fields
        foreach ($this->test_fields as $field_id) {
            $DB->delete_records('user_info_field', ['id' => $field_id]);
        }
        
        // Remove test categories
        foreach ($this->test_categories as $category_id) {
            $DB->delete_records('user_info_category', ['id' => $category_id]);
        }
        
        echo "✓ Test data cleaned up successfully\n";
    }

    /**
     * Test get_all_profile_fields_by_category method
     */
    public function test_get_all_profile_fields_by_category()
    {
        echo "Testing get_all_profile_fields_by_category...\n";
        
        try {
            $result = custom_field_management_service::get_all_profile_fields_by_category();
            
            // Should return array
            assert(is_array($result), 'Result should be an array');
            
            // Should contain our test category
            $found_test_category = false;
            foreach ($result as $category_name => $category_data) {
                if ($category_name === 'Test Category') {
                    $found_test_category = true;
                    
                    // Check category structure
                    assert(isset($category_data['categoryid']), 'Category should have categoryid');
                    assert(isset($category_data['fields']), 'Category should have fields array');
                    assert(is_array($category_data['fields']), 'Fields should be an array');
                    
                    // Should have our test fields
                    assert(count($category_data['fields']) >= 3, 'Should have at least 3 test fields');
                    
                    // Check field structure
                    foreach ($category_data['fields'] as $field) {
                        assert(isset($field->id), 'Field should have id');
                        assert(isset($field->shortname), 'Field should have shortname');
                        assert(isset($field->name), 'Field should have name');
                        assert(isset($field->datatype), 'Field should have datatype');
                        assert(isset($field->plugin_config), 'Field should have plugin_config');
                    }
                    break;
                }
            }
            
            assert($found_test_category, 'Test category should be found in results');
            
            echo "✓ get_all_profile_fields_by_category test passed\n";
            
        } catch (\Exception $e) {
            echo "✗ get_all_profile_fields_by_category test failed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    /**
     * Test get_field_config method with valid field
     */
    public function test_get_field_config_valid_field()
    {
        echo "Testing get_field_config with valid field...\n";
        
        try {
            $field_id = $this->test_fields[0];
            
            // Initially should return null (no config exists)
            $config = custom_field_management_service::get_field_config($field_id);
            assert($config === null || $config === false, 'Config should be null for unconfigured field');
            
            // Create a configuration
            global $DB;
            $config_data = new \stdClass();
            $config_data->fieldid = $field_id;
            $config_data->visible = 1;
            $config_data->auto_populate = 0;
            $config_data->required = 0;
            $config_data->timemodified = time();
            $DB->insert_record('local_gestionuser_field_config', $config_data);
            
            // Now should return the configuration
            $config = custom_field_management_service::get_field_config($field_id);
            assert($config !== null, 'Config should not be null after creation');
            assert($config->fieldid == $field_id, 'Config should have correct fieldid');
            assert($config->visible == 1, 'Config should have correct visible setting');
            assert($config->auto_populate == 0, 'Config should have correct auto_populate setting');
            assert($config->required == 0, 'Config should have correct required setting');
            
            echo "✓ get_field_config valid field test passed\n";
            
        } catch (\Exception $e) {
            echo "✗ get_field_config valid field test failed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    /**
     * Test get_field_config method with invalid field
     */
    public function test_get_field_config_invalid_field()
    {
        echo "Testing get_field_config with invalid field...\n";
        
        try {
            // Test with invalid field ID
            $exception_thrown = false;
            try {
                custom_field_management_service::get_field_config(-1);
            } catch (\invalid_parameter_exception $e) {
                $exception_thrown = true;
            }
            
            assert($exception_thrown, 'Should throw invalid_parameter_exception for invalid field ID');
            
            // Test with non-existent field ID
            $config = custom_field_management_service::get_field_config(999999);
            assert($config === null || $config === false, 'Should return null for non-existent field');
            
            echo "✓ get_field_config invalid field test passed\n";
            
        } catch (\Exception $e) {
            echo "✗ get_field_config invalid field test failed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    /**
     * Test save_all_field_configs method with success scenario
     */
    public function test_save_all_field_configs_success()
    {
        echo "Testing save_all_field_configs success scenario...\n";
        
        try {
            $field_id1 = $this->test_fields[0];
            $field_id2 = $this->test_fields[1];
            
            // Create form data
            $form_data = new \stdClass();
            $form_data->{"field_{$field_id1}_visible"} = 1;
            $form_data->{"field_{$field_id1}_auto_populate"} = 1;
            $form_data->{"field_{$field_id1}_required"} = 0;
            $form_data->{"field_{$field_id2}_visible"} = 0;
            $form_data->{"field_{$field_id2}_auto_populate"} = 0;
            $form_data->{"field_{$field_id2}_required"} = 1;
            $form_data->other_property = 'should be ignored'; // Non-field property
            
            // Save configurations
            $result = custom_field_management_service::save_all_field_configs($form_data);
            assert($result === true, 'save_all_field_configs should return true on success');
            
            // Verify configurations were saved
            $config1 = custom_field_management_service::get_field_config($field_id1);
            assert($config1 !== null, 'Config1 should exist after save');
            assert($config1->visible == 1, 'Config1 visible should be 1');
            assert($config1->auto_populate == 1, 'Config1 auto_populate should be 1');
            assert($config1->required == 0, 'Config1 required should be 0');
            
            $config2 = custom_field_management_service::get_field_config($field_id2);
            assert($config2 !== null, 'Config2 should exist after save');
            assert($config2->visible == 0, 'Config2 visible should be 0');
            assert($config2->auto_populate == 0, 'Config2 auto_populate should be 0');
            assert($config2->required == 1, 'Config2 required should be 1');
            
            echo "✓ save_all_field_configs success test passed\n";
            
        } catch (\Exception $e) {
            echo "✗ save_all_field_configs success test failed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    /**
     * Test save_all_field_configs method with validation failure
     */
    public function test_save_all_field_configs_validation_failure()
    {
        echo "Testing save_all_field_configs validation failure...\n";
        
        try {
            // Test with empty data
            $exception_thrown = false;
            try {
                custom_field_management_service::save_all_field_configs(new \stdClass());
            } catch (validation_exception $e) {
                $exception_thrown = true;
                assert($e->get_validation_context() === validation_exception::CONTEXT_REQUIRED_FIELD,
                    'Should have correct validation context');
            }
            
            assert($exception_thrown, 'Should throw validation_exception for empty data');
            
            // Test with invalid field ID
            $form_data = new \stdClass();
            $form_data->field_999999_visible = 1; // Non-existent field
            
            $exception_thrown = false;
            try {
                custom_field_management_service::save_all_field_configs($form_data);
            } catch (validation_exception $e) {
                $exception_thrown = true;
                assert($e->get_validation_context() === validation_exception::CONTEXT_CONSTRAINT,
                    'Should have constraint validation context');
            }
            
            assert($exception_thrown, 'Should throw validation_exception for invalid field ID');
            
            echo "✓ save_all_field_configs validation failure test passed\n";
            
        } catch (\Exception $e) {
            echo "✗ save_all_field_configs validation failure test failed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    /**
     * Test get_visible_fields_for_form method
     */
    public function test_get_visible_fields_for_form()
    {
        echo "Testing get_visible_fields_for_form...\n";
        
        try {
            global $DB;
            
            // Create configurations - some visible, some not
            $field_id1 = $this->test_fields[0];
            $field_id2 = $this->test_fields[1];
            
            $config1 = new \stdClass();
            $config1->fieldid = $field_id1;
            $config1->visible = 1; // Visible
            $config1->auto_populate = 0;
            $config1->required = 1;
            $config1->timemodified = time();
            $DB->insert_record('local_gestionuser_field_config', $config1);
            
            $config2 = new \stdClass();
            $config2->fieldid = $field_id2;
            $config2->visible = 0; // Not visible
            $config2->auto_populate = 1;
            $config2->required = 0;
            $config2->timemodified = time();
            $DB->insert_record('local_gestionuser_field_config', $config2);
            
            // Get visible fields
            $visible_fields = custom_field_management_service::get_visible_fields_for_form();
            
            assert(is_array($visible_fields), 'Result should be an array');
            
            // Should contain field1 (visible=1) but not field2 (visible=0)
            $found_field1 = false;
            $found_field2 = false;
            
            foreach ($visible_fields as $field) {
                if ($field->id == $field_id1) {
                    $found_field1 = true;
                    assert($field->visible == 1, 'Field should be marked as visible');
                    assert($field->effective_required == 1, 'Field should be effective required (plugin override)');
                }
                if ($field->id == $field_id2) {
                    $found_field2 = true;
                }
            }
            
            assert($found_field1, 'Visible field should be in results');
            assert(!$found_field2, 'Non-visible field should not be in results');
            
            echo "✓ get_visible_fields_for_form test passed\n";
            
        } catch (\Exception $e) {
            echo "✗ get_visible_fields_for_form test failed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    /**
     * Test resolve_field_value method priority order
     */
    public function test_resolve_field_value_priority_order()
    {
        echo "Testing resolve_field_value priority order...\n";
        
        try {
            global $DB;
            
            $field_id = $this->test_fields[0];
            
            // Create a test user
            $user = new \stdClass();
            $user->username = 'testuser_' . time();
            $user->firstname = 'Test';
            $user->lastname = 'User';
            $user->email = 'testuser@example.com';
            $user->confirmed = 1;
            $user->mnethostid = 1;
            $user_id = $DB->insert_record('user', $user);
            
            // Test Priority 3: Empty value (no user data, no default)
            // Update field to have no default
            $DB->set_field('user_info_field', 'defaultdata', '', ['id' => $field_id]);
            $value = custom_field_management_service::resolve_field_value($field_id, $user_id);
            assert($value === null, 'Should return null when no user data and no default');
            
            // Test Priority 2: Moodle field default
            $DB->set_field('user_info_field', 'defaultdata', 'Moodle Default', ['id' => $field_id]);
            $value = custom_field_management_service::resolve_field_value($field_id, $user_id);
            assert($value === 'Moodle Default', 'Should return Moodle default when no user data');
            
            // Test Priority 1: User data (highest priority)
            $user_data = new \stdClass();
            $user_data->userid = $user_id;
            $user_data->fieldid = $field_id;
            $user_data->data = 'User Value';
            $DB->insert_record('user_info_data', $user_data);
            
            $value = custom_field_management_service::resolve_field_value($field_id, $user_id);
            assert($value === 'User Value', 'Should return user value when it exists (highest priority)');
            
            // Test with userid = 0 (new user)
            $value = custom_field_management_service::resolve_field_value($field_id, 0);
            assert($value === 'Moodle Default', 'Should return Moodle default for new user (userid=0)');
            
            // Cleanup
            $DB->delete_records('user_info_data', ['userid' => $user_id]);
            $DB->delete_records('user', ['id' => $user_id]);
            
            echo "✓ resolve_field_value priority order test passed\n";
            
        } catch (\Exception $e) {
            echo "✗ resolve_field_value priority order test failed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    /**
     * Test validate_field_value method success scenarios
     */
    public function test_validate_field_value_success()
    {
        echo "Testing validate_field_value success scenarios...\n";
        
        try {
            global $DB;
            
            // Test text field validation (valid)
            $text_field_id = $this->test_fields[0]; // Text field
            $result = custom_field_management_service::validate_field_value($text_field_id, 'Valid text');
            assert($result === true, 'Valid text should pass validation');
            
            // Test menu field validation (valid option)
            $menu_field_id = $this->test_fields[1]; // Menu field
            $result = custom_field_management_service::validate_field_value($menu_field_id, 'Option1');
            assert($result === true, 'Valid menu option should pass validation');
            
            // Test checkbox field validation (valid)
            $checkbox_field_id = $this->test_fields[2]; // Checkbox field
            $result = custom_field_management_service::validate_field_value($checkbox_field_id, '1');
            assert($result === true, 'Valid checkbox value should pass validation');
            
            $result = custom_field_management_service::validate_field_value($checkbox_field_id, '0');
            assert($result === true, 'Valid checkbox value (0) should pass validation');
            
            echo "✓ validate_field_value success test passed\n";
            
        } catch (\Exception $e) {
            echo "✗ validate_field_value success test failed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    /**
     * Test validate_field_value method failure scenarios
     */
    public function test_validate_field_value_failure()
    {
        echo "Testing validate_field_value failure scenarios...\n";
        
        try {
            global $DB;
            
            // Test invalid field ID
            $exception_thrown = false;
            try {
                custom_field_management_service::validate_field_value(999999, 'test');
            } catch (validation_exception $e) {
                $exception_thrown = true;
                assert($e->get_validation_context() === validation_exception::CONTEXT_CONSTRAINT,
                    'Should have constraint validation context for invalid field');
            }
            assert($exception_thrown, 'Should throw validation_exception for invalid field ID');
            
            // Test required field validation
            $menu_field_id = $this->test_fields[1]; // Menu field (required=1)
            $exception_thrown = false;
            try {
                custom_field_management_service::validate_field_value($menu_field_id, '');
            } catch (validation_exception $e) {
                $exception_thrown = true;
                $errors = $e->get_field_errors();
                assert(!empty($errors), 'Should have field errors for required validation');
            }
            assert($exception_thrown, 'Should throw validation_exception for empty required field');
            
            // Test menu field with invalid option
            $exception_thrown = false;
            try {
                custom_field_management_service::validate_field_value($menu_field_id, 'InvalidOption');
            } catch (validation_exception $e) {
                $exception_thrown = true;
                assert($e->get_validation_context() === validation_exception::CONTEXT_FORMAT,
                    'Should have format validation context for invalid menu option');
            }
            assert($exception_thrown, 'Should throw validation_exception for invalid menu option');
            
            // Test checkbox field with invalid value
            $checkbox_field_id = $this->test_fields[2]; // Checkbox field
            $exception_thrown = false;
            try {
                custom_field_management_service::validate_field_value($checkbox_field_id, 'invalid_checkbox_value');
            } catch (validation_exception $e) {
                $exception_thrown = true;
            }
            assert($exception_thrown, 'Should throw validation_exception for invalid checkbox value');
            
            echo "✓ validate_field_value failure test passed\n";
            
        } catch (\Exception $e) {
            echo "✗ validate_field_value failure test failed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    /**
     * Test get_configuration_summary method
     */
    public function test_get_configuration_summary()
    {
        echo "Testing get_configuration_summary...\n";
        
        try {
            global $DB;
            
            // Create some configurations for testing
            $field_id1 = $this->test_fields[0];
            $field_id2 = $this->test_fields[1];
            
            $config1 = new \stdClass();
            $config1->fieldid = $field_id1;
            $config1->visible = 1;
            $config1->auto_populate = 1;
            $config1->required = 0;
            $config1->timemodified = time();
            $DB->insert_record('local_gestionuser_field_config', $config1);
            
            $config2 = new \stdClass();
            $config2->fieldid = $field_id2;
            $config2->visible = 0;
            $config2->auto_populate = 0;
            $config2->required = 1;
            $config2->timemodified = time();
            $DB->insert_record('local_gestionuser_field_config', $config2);
            
            $summary = custom_field_management_service::get_configuration_summary();
            
            assert(is_array($summary), 'Summary should be an array');
            assert(isset($summary['total_moodle_fields']), 'Summary should have total_moodle_fields');
            assert(isset($summary['configured_fields']), 'Summary should have configured_fields');
            assert(isset($summary['visible_fields']), 'Summary should have visible_fields');
            assert(isset($summary['auto_populate_fields']), 'Summary should have auto_populate_fields');
            assert(isset($summary['plugin_required_fields']), 'Summary should have plugin_required_fields');
            assert(isset($summary['unconfigured_fields']), 'Summary should have unconfigured_fields');
            
            // Check specific counts based on our test data
            assert($summary['configured_fields'] >= 2, 'Should have at least 2 configured fields');
            assert($summary['visible_fields'] >= 1, 'Should have at least 1 visible field');
            assert($summary['auto_populate_fields'] >= 1, 'Should have at least 1 auto_populate field');
            assert($summary['plugin_required_fields'] >= 1, 'Should have at least 1 plugin required field');
            
            echo "✓ get_configuration_summary test passed\n";
            
        } catch (\Exception $e) {
            echo "✗ get_configuration_summary test failed: " . $e->getMessage() . "\n";
            throw $e;
        }
    }

    /**
     * Run all tests
     */
    public function run_all_tests()
    {
        echo "=== Custom Field Management Service Tests ===\n\n";
        
        try {
            $this->setUp();
            
            // Database operation tests
            $this->test_get_all_profile_fields_by_category();
            $this->test_get_field_config_valid_field();
            $this->test_get_field_config_invalid_field();
            
            // Business logic tests
            $this->test_save_all_field_configs_success();
            $this->test_save_all_field_configs_validation_failure();
            $this->test_get_visible_fields_for_form();
            
            // Value resolution and validation tests
            $this->test_resolve_field_value_priority_order();
            $this->test_validate_field_value_success();
            $this->test_validate_field_value_failure();
            
            // Summary and reporting tests
            $this->test_get_configuration_summary();
            
            $this->tearDown();
            
            echo "\n=== All Custom Field Management Service Tests Passed! ===\n";
            return true;
            
        } catch (\Exception $e) {
            $this->tearDown();
            echo "\n=== Test Failed: " . $e->getMessage() . " ===\n";
            return false;
        }
    }
}

// Run tests if called directly
if (defined('MOODLE_INTERNAL') && basename(__FILE__) == basename($_SERVER['PHP_SELF'])) {
    $test = new custom_field_management_service_test();
    $test->run_all_tests();
}