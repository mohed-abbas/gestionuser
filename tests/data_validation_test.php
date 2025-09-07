<?php
/**
 * Data Validation Tests (Sprint 3)
 * 
 * Tests for advanced data validation functionality including:
 * - Data type validation (email, phone, dates)
 * - Smart default values
 * - Pre-operation validation checks
 *
 * @package    local_gestionuser
 * @subpackage tests
 */

namespace local_gestionuser\tests;

use local_gestionuser\service\user_service;
use local_gestionuser\exception\validation_exception;

defined('MOODLE_INTERNAL') || die();

/**
 * Data Validation Test Class
 * 
 * Unit tests for Sprint 3 data validation functionality.
 * Tests advanced validation rules and smart defaults.
 */
class data_validation_test
{
    /**
     * Test email format validation
     */
    public function test_email_format_validation()
    {
        $service = new user_service();
        
        // Valid emails should pass
        assert($service->validate_email_format('test@example.com') === true);
        assert($service->validate_email_format('user.name+tag@domain.co.uk') === true);
        assert($service->validate_email_format('simple@domain.fr') === true);
        
        // Invalid emails should fail
        assert($service->validate_email_format('invalid-email') === false);
        assert($service->validate_email_format('missing@') === false);
        assert($service->validate_email_format('@missing-local.com') === false);
        assert($service->validate_email_format('spaces @domain.com') === false);
        assert($service->validate_email_format('') === false);
        
        echo "✓ Email format validation test passed\n";
    }
    
    /**
     * Test phone number validation
     */
    public function test_phone_validation()
    {
        $service = new user_service();
        
        // Valid French phone numbers
        assert($service->validate_phone_number('01 23 45 67 89') === true);
        assert($service->validate_phone_number('0123456789') === true);
        assert($service->validate_phone_number('+33 1 23 45 67 89') === true);
        assert($service->validate_phone_number('+33123456789') === true);
        assert($service->validate_phone_number('06.12.34.56.78') === true);
        
        // Invalid phone numbers
        assert($service->validate_phone_number('123') === false);
        assert($service->validate_phone_number('abcd') === false);
        assert($service->validate_phone_number('00 12 34 56 78') === false); // Invalid prefix
        assert($service->validate_phone_number('') === false);
        
        echo "✓ Phone number validation test passed\n";
    }
    
    /**
     * Test date validation
     */
    public function test_date_validation()
    {
        $service = new user_service();
        
        // Valid dates
        assert($service->validate_date('2024-01-15') === true);
        assert($service->validate_date('2024-12-31') === true);
        assert($service->validate_date('2024-02-29') === true); // Leap year
        
        // Invalid dates
        assert($service->validate_date('2024-13-01') === false); // Invalid month
        assert($service->validate_date('2024-02-30') === false); // Invalid day
        assert($service->validate_date('2023-02-29') === false); // Not leap year
        assert($service->validate_date('invalid-date') === false);
        assert($service->validate_date('') === false);
        
        echo "✓ Date validation test passed\n";
    }
    
    /**
     * Test smart default values
     */
    public function test_smart_default_values()
    {
        $service = new user_service();
        
        // Test business logic defaults
        $user_data = [
            'username' => 'test@example.com',
            'email' => 'test@example.com',
            'firstname' => 'John',
            'lastname' => 'Doe'
        ];
        
        $defaults = $service->apply_smart_defaults($user_data);
        
        // Should apply business logic defaults
        assert($defaults['account_type'] === 'Stagiaire');
        assert($defaults['rh_inv'] === 'Non');
        assert($defaults['rgpd'] === 'Oui');
        assert($defaults['rh_delegue'] === 'Non');
        
        // Should preserve existing values
        assert($defaults['username'] === 'test@example.com');
        assert($defaults['firstname'] === 'John');
        
        // Should set NULL for optional empty fields
        assert($defaults['telephone'] === null);
        assert($defaults['address'] === null);
        
        echo "✓ Smart default values test passed\n";
    }
    
    /**
     * Test required field validation
     */
    public function test_required_field_validation()
    {
        $service = new user_service();
        
        // Complete valid data
        $valid_data = [
            'civilite' => 'M.',
            'username' => 'test@example.com',
            'email' => 'test@example.com',
            'firstname' => 'John',
            'lastname' => 'Doe',
            'fonction' => 'Developer'
        ];
        
        try {
            $service->validate_required_fields($valid_data);
            $valid_passed = true;
        } catch (validation_exception $e) {
            $valid_passed = false;
        }
        assert($valid_passed === true);
        
        // Missing required fields
        $invalid_data = [
            'username' => 'test@example.com',
            'email' => 'test@example.com'
            // Missing: civilite, firstname, lastname, fonction
        ];
        
        try {
            $service->validate_required_fields($invalid_data);
            $invalid_passed = false;
        } catch (validation_exception $e) {
            $invalid_passed = true;
            $field_errors = $e->get_field_errors();
            assert(isset($field_errors['civilite']));
            assert(isset($field_errors['firstname']));
            assert(isset($field_errors['lastname']));
            assert(isset($field_errors['fonction']));
        }
        assert($invalid_passed === true);
        
        echo "✓ Required field validation test passed\n";
    }
    
    /**
     * Test data consistency validation
     */
    public function test_data_consistency_validation()
    {
        $service = new user_service();
        
        // Consistent data (email matches username)
        $consistent_data = [
            'username' => 'test@example.com',
            'email' => 'test@example.com',
            'firstname' => 'John',
            'lastname' => 'Doe'
        ];
        
        try {
            $service->validate_data_consistency($consistent_data);
            $consistent_passed = true;
        } catch (validation_exception $e) {
            $consistent_passed = false;
        }
        assert($consistent_passed === true);
        
        // Inconsistent data (email doesn't match username)
        $inconsistent_data = [
            'username' => 'test@example.com',
            'email' => 'different@example.com',
            'firstname' => 'John',
            'lastname' => 'Doe'
        ];
        
        try {
            $service->validate_data_consistency($inconsistent_data);
            $inconsistent_passed = false;
        } catch (validation_exception $e) {
            $inconsistent_passed = true;
            assert($e->get_validation_context() === validation_exception::CONTEXT_CONSTRAINT);
        }
        assert($inconsistent_passed === true);
        
        echo "✓ Data consistency validation test passed\n";
    }
    
    /**
     * Test comprehensive validation workflow
     */
    public function test_comprehensive_validation_workflow()
    {
        $service = new user_service();
        
        // Valid complete user data
        $valid_user_data = [
            'civilite' => 'M.',
            'username' => 'john.doe@example.com',
            'email' => 'john.doe@example.com',
            'firstname' => 'John',
            'lastname' => 'Doe',
            'fonction' => 'Developer',
            'telephone' => '01 23 45 67 89'
        ];
        
        try {
            $result = $service->validate_user_data_comprehensive($valid_user_data);
            assert($result === true);
            $comprehensive_valid_passed = true;
        } catch (validation_exception $e) {
            $comprehensive_valid_passed = false;
        }
        assert($comprehensive_valid_passed === true);
        
        // Invalid user data (multiple issues)
        $invalid_user_data = [
            'civilite' => '', // Missing required
            'username' => 'john.doe@example.com',
            'email' => 'different@example.com', // Doesn't match username
            'firstname' => 'John',
            'lastname' => '', // Missing required
            'fonction' => 'Developer',
            'telephone' => 'invalid-phone' // Invalid format
        ];
        
        try {
            $service->validate_user_data_comprehensive($invalid_user_data);
            $comprehensive_invalid_passed = false;
        } catch (validation_exception $e) {
            $comprehensive_invalid_passed = true;
            $field_errors = $e->get_field_errors();
            
            // Should catch all validation issues
            assert(isset($field_errors['civilite'])); // Required field
            assert(isset($field_errors['lastname'])); // Required field
            assert(isset($field_errors['telephone'])); // Invalid format
            // Username/email mismatch should be caught in consistency check
        }
        assert($comprehensive_invalid_passed === true);
        
        echo "✓ Comprehensive validation workflow test passed\n";
    }
    
    /**
     * Test field sanitization
     */
    public function test_field_sanitization()
    {
        $service = new user_service();
        
        $raw_data = [
            'firstname' => '  john  ',
            'lastname' => '  DOE  ',
            'email' => '  Test@Example.COM  ',
            'username' => '  Test@Example.COM  ',
            'telephone' => ' 01.23.45.67.89 '
        ];
        
        $sanitized = $service->sanitize_user_data($raw_data);
        
        // Should trim and format correctly
        assert($sanitized['firstname'] === 'John'); // Capitalize first letter
        assert($sanitized['lastname'] === 'DOE'); // Keep uppercase
        assert($sanitized['email'] === 'test@example.com'); // Lowercase
        assert($sanitized['username'] === 'test@example.com'); // Lowercase
        assert($sanitized['telephone'] === '0123456789'); // Clean phone format
        
        echo "✓ Field sanitization test passed\n";
    }
    
    /**
     * Run all Sprint 3 tests
     */
    public function run_all_tests()
    {
        echo "Running Sprint 3 Data Validation Tests...\n";
        echo str_repeat('-', 60) . "\n";
        
        $this->test_email_format_validation();
        $this->test_phone_validation();
        $this->test_date_validation();
        $this->test_smart_default_values();
        $this->test_required_field_validation();
        $this->test_data_consistency_validation();
        $this->test_comprehensive_validation_workflow();
        $this->test_field_sanitization();
        
        echo str_repeat('-', 60) . "\n";
        echo "✅ All Sprint 3 Data Validation tests passed!\n\n";
    }
}

// Run tests if called directly
if (php_sapi_name() === 'cli') {
    $test = new data_validation_test();
    $test->run_all_tests();
}