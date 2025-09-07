<?php
/**
 * Validation Exception Tests
 * 
 * Tests for the ValidationException class functionality.
 * These tests verify proper validation error handling and field-specific errors.
 *
 * @package    local_gestionuser
 * @subpackage tests
 */

namespace local_gestionuser\tests;

use local_gestionuser\exception\validation_exception;

defined('MOODLE_INTERNAL') || die();

/**
 * Validation Exception Test Class
 * 
 * Unit tests for validation exception functionality.
 * Tests field-specific validation and error message generation.
 */
class validation_exception_test
{
    /**
     * Test basic validation exception creation
     */
    public function test_basic_exception_creation()
    {
        $field_errors = [
            'email' => [
                ['message' => 'Invalid email format', 'type' => 'format']
            ]
        ];

        $exception = new validation_exception(
            'Validation failed',
            $field_errors,
            validation_exception::CONTEXT_FORMAT,
            validation_exception::SEVERITY_ERROR,
            ['test_data' => 'value']
        );

        assert($exception->getMessage() === 'Validation failed');
        assert($exception->get_field_errors() === $field_errors);
        assert($exception->get_validation_context() === validation_exception::CONTEXT_FORMAT);
        assert($exception->get_severity() === validation_exception::SEVERITY_ERROR);
        assert(!$exception->is_critical());
        assert(!$exception->is_warning());

        echo "✓ Basic validation exception creation test passed\n";
    }

    /**
     * Test field error management
     */
    public function test_field_error_management()
    {
        $exception = new validation_exception('Test validation error');

        // Add field errors
        $exception->add_field_error('username', 'Username is required', 'required');
        $exception->add_field_error('email', 'Invalid email format', 'format');
        $exception->add_field_error('email', 'Email already exists', 'duplicate');

        // Test field error checking
        assert($exception->has_field_error('username'));
        assert($exception->has_field_error('email'));
        assert(!$exception->has_field_error('firstname'));

        // Test getting specific field errors
        $username_errors = $exception->get_field_error('username');
        assert(count($username_errors) === 1);
        assert($username_errors[0]['message'] === 'Username is required');
        assert($username_errors[0]['type'] === 'required');

        $email_errors = $exception->get_field_error('email');
        assert(count($email_errors) === 2);

        echo "✓ Field error management test passed\n";
    }

    /**
     * Test severity levels
     */
    public function test_severity_levels()
    {
        $critical_exception = new validation_exception(
            'Critical validation error',
            [],
            validation_exception::CONTEXT_CONSTRAINT,
            validation_exception::SEVERITY_CRITICAL
        );

        $warning_exception = new validation_exception(
            'Warning validation error',
            [],
            validation_exception::CONTEXT_DUPLICATE,
            validation_exception::SEVERITY_WARNING
        );

        assert($critical_exception->is_critical());
        assert(!$critical_exception->is_warning());

        assert($warning_exception->is_warning());
        assert(!$warning_exception->is_critical());

        echo "✓ Severity levels test passed\n";
    }

    /**
     * Test user-friendly message generation
     */
    public function test_user_friendly_messages()
    {
        $required_exception = new validation_exception(
            'Required fields missing',
            [],
            validation_exception::CONTEXT_REQUIRED_FIELD
        );

        $format_exception = new validation_exception(
            'Format error',
            [],
            validation_exception::CONTEXT_FORMAT
        );

        $duplicate_exception = new validation_exception(
            'Duplicate error',
            [],
            validation_exception::CONTEXT_DUPLICATE
        );

        // Messages should be different for different contexts
        $required_msg = $required_exception->get_user_friendly_message();
        $format_msg = $format_exception->get_user_friendly_message();
        $duplicate_msg = $duplicate_exception->get_user_friendly_message();

        assert($required_msg !== $format_msg);
        assert($format_msg !== $duplicate_msg);
        assert(!empty($required_msg));

        echo "✓ User-friendly message generation test passed\n";
    }

    /**
     * Test detailed error information
     */
    public function test_detailed_error_info()
    {
        $field_errors = [
            'email' => [
                ['message' => 'Invalid format', 'type' => 'format']
            ]
        ];

        $exception = new validation_exception(
            'Validation failed',
            $field_errors,
            validation_exception::CONTEXT_FORMAT,
            validation_exception::SEVERITY_ERROR,
            ['input_fields' => ['email', 'username']]
        );

        $info = $exception->get_detailed_error_info();

        assert(isset($info['message']));
        assert(isset($info['field_errors']));
        assert(isset($info['validation_context']));
        assert(isset($info['severity']));
        assert(isset($info['validation_context_data']));

        assert($info['message'] === 'Validation failed');
        assert($info['field_errors'] === $field_errors);
        assert($info['validation_context'] === validation_exception::CONTEXT_FORMAT);

        echo "✓ Detailed error information test passed\n";
    }

    /**
     * Test formatted field errors
     */
    public function test_formatted_field_errors()
    {
        $field_errors = [
            'username' => [
                ['message' => 'Required field', 'type' => 'required']
            ],
            'email' => [
                ['message' => 'Invalid format', 'type' => 'format'],
                ['message' => 'Already exists', 'type' => 'duplicate']
            ]
        ];

        $exception = new validation_exception('Test error', $field_errors);
        $formatted = $exception->get_formatted_field_errors();

        assert(isset($formatted['username']));
        assert(isset($formatted['email']));

        assert(isset($formatted['username']['label']));
        assert(isset($formatted['username']['errors']));
        assert($formatted['username']['errors'] === $field_errors['username']);

        assert(count($formatted['email']['errors']) === 2);

        echo "✓ Formatted field errors test passed\n";
    }

    /**
     * Test required fields exception factory
     */
    public function test_required_fields_factory()
    {
        $missing_fields = ['username', 'email', 'firstname'];
        $exception = validation_exception::for_required_fields($missing_fields);

        assert($exception instanceof validation_exception);
        assert($exception->get_validation_context() === validation_exception::CONTEXT_REQUIRED_FIELD);
        assert($exception->get_severity() === validation_exception::SEVERITY_ERROR);

        $field_errors = $exception->get_field_errors();
        assert(isset($field_errors['username']));
        assert(isset($field_errors['email']));
        assert(isset($field_errors['firstname']));

        foreach ($missing_fields as $field) {
            assert($exception->has_field_error($field));
        }

        echo "✓ Required fields factory test passed\n";
    }

    /**
     * Test format error exception factory
     */
    public function test_format_error_factory()
    {
        $exception = validation_exception::for_format_error(
            'email',
            'Valid email address',
            'invalid-email'
        );

        assert($exception instanceof validation_exception);
        assert($exception->get_validation_context() === validation_exception::CONTEXT_FORMAT);
        assert($exception->has_field_error('email'));

        $email_errors = $exception->get_field_error('email');
        assert(count($email_errors) === 1);
        assert($email_errors[0]['type'] === 'format');

        $context_data = $exception->get_validation_context_data();
        assert($context_data['field'] === 'email');
        assert($context_data['expected_format'] === 'Valid email address');

        echo "✓ Format error factory test passed\n";
    }

    /**
     * Test duplicate entry exception factory
     */
    public function test_duplicate_entry_factory()
    {
        $exception = validation_exception::for_duplicate_entry(
            'email',
            'test@example.com'
        );

        assert($exception instanceof validation_exception);
        assert($exception->get_validation_context() === validation_exception::CONTEXT_DUPLICATE);
        assert($exception->get_severity() === validation_exception::SEVERITY_WARNING);
        assert($exception->has_field_error('email'));

        $email_errors = $exception->get_field_error('email');
        assert($email_errors[0]['type'] === 'duplicate');

        $context_data = $exception->get_validation_context_data();
        assert($context_data['field'] === 'email');
        assert($context_data['duplicate_value'] === 'test@example.com');

        echo "✓ Duplicate entry factory test passed\n";
    }

    /**
     * Test validation context data
     */
    public function test_validation_context_data()
    {
        $context_data = [
            'attempted_operation' => 'user_creation',
            'user_id' => 123,
            'timestamp' => date('Y-m-d H:i:s')
        ];

        $exception = new validation_exception(
            'Validation error',
            [],
            validation_exception::CONTEXT_CONSTRAINT,
            validation_exception::SEVERITY_ERROR,
            $context_data
        );

        $retrieved_data = $exception->get_validation_context_data();
        assert($retrieved_data === $context_data);
        assert($retrieved_data['attempted_operation'] === 'user_creation');
        assert($retrieved_data['user_id'] === 123);

        echo "✓ Validation context data test passed\n";
    }

    /**
     * Run all tests
     */
    public function run_all_tests()
    {
        echo "Running Validation Exception Tests...\n";
        echo str_repeat('-', 50) . "\n";

        $this->test_basic_exception_creation();
        $this->test_field_error_management();
        $this->test_severity_levels();
        $this->test_user_friendly_messages();
        $this->test_detailed_error_info();
        $this->test_formatted_field_errors();
        $this->test_required_fields_factory();
        $this->test_format_error_factory();
        $this->test_duplicate_entry_factory();
        $this->test_validation_context_data();

        echo str_repeat('-', 50) . "\n";
        echo "✅ All Validation Exception tests passed!\n\n";
    }
}

// Run tests if called directly
if (php_sapi_name() === 'cli') {
    $test = new validation_exception_test();
    $test->run_all_tests();
}