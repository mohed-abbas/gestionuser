<?php
/**
 * Database Exception Tests
 * 
 * Tests for the DatabaseException class functionality.
 * These tests verify proper exception handling and error reporting.
 *
 * @package    local_gestionuser
 * @subpackage tests
 */

namespace local_gestionuser\tests;

use local_gestionuser\exception\database_exception;

defined('MOODLE_INTERNAL') || die();

/**
 * Database Exception Test Class
 * 
 * Unit tests for database exception functionality.
 * Tests various scenarios including PDO exception conversion.
 */
class database_exception_test
{
    /**
     * Test basic database exception creation
     */
    public function test_basic_exception_creation()
    {
        $exception = new database_exception(
            'Test error message',
            database_exception::CONTEXT_CREATE,
            'INSERT INTO test VALUES (?)',
            ['test_value'],
            database_exception::SEVERITY_ERROR
        );

        assert($exception->getMessage() === 'Test error message');
        assert($exception->get_operation_context() === database_exception::CONTEXT_CREATE);
        assert($exception->get_sql_query() === 'INSERT INTO test VALUES (?)');
        assert($exception->get_query_parameters() === ['test_value']);
        assert($exception->get_severity() === database_exception::SEVERITY_ERROR);
        assert(!$exception->is_critical());
        assert(!$exception->is_warning());

        echo "✓ Basic database exception creation test passed\n";
    }

    /**
     * Test critical error detection
     */
    public function test_critical_error_detection()
    {
        $critical_exception = new database_exception(
            'Connection failed',
            database_exception::CONTEXT_SELECT,
            'SELECT * FROM users',
            [],
            database_exception::SEVERITY_CRITICAL
        );

        assert($critical_exception->is_critical());
        assert(!$critical_exception->is_warning());

        echo "✓ Critical error detection test passed\n";
    }

    /**
     * Test warning error detection
     */
    public function test_warning_error_detection()
    {
        $warning_exception = new database_exception(
            'Duplicate entry',
            database_exception::CONTEXT_CREATE,
            'INSERT INTO users VALUES (?)',
            ['test@example.com'],
            database_exception::SEVERITY_WARNING
        );

        assert($warning_exception->is_warning());
        assert(!$warning_exception->is_critical());

        echo "✓ Warning error detection test passed\n";
    }

    /**
     * Test user-friendly message generation
     */
    public function test_user_friendly_messages()
    {
        $create_exception = new database_exception(
            'SQL Error',
            database_exception::CONTEXT_CREATE
        );
        
        $update_exception = new database_exception(
            'SQL Error',
            database_exception::CONTEXT_UPDATE
        );
        
        $delete_exception = new database_exception(
            'SQL Error',
            database_exception::CONTEXT_DELETE
        );

        // These would normally return language strings, but for testing we'll check they're different
        $create_msg = $create_exception->get_user_friendly_message();
        $update_msg = $update_exception->get_user_friendly_message();
        $delete_msg = $delete_exception->get_user_friendly_message();

        assert($create_msg !== $update_msg);
        assert($update_msg !== $delete_msg);
        assert(!empty($create_msg));

        echo "✓ User-friendly message generation test passed\n";
    }

    /**
     * Test detailed error information
     */
    public function test_detailed_error_info()
    {
        $exception = new database_exception(
            'Test error',
            database_exception::CONTEXT_UPDATE,
            'UPDATE users SET name = ? WHERE id = ?',
            ['John', 123],
            database_exception::SEVERITY_ERROR
        );

        $info = $exception->get_detailed_error_info();

        assert(isset($info['message']));
        assert(isset($info['operation_context']));
        assert(isset($info['sql_query']));
        assert(isset($info['query_parameters']));
        assert(isset($info['severity']));
        assert(isset($info['error_context']));

        assert($info['message'] === 'Test error');
        assert($info['operation_context'] === database_exception::CONTEXT_UPDATE);
        assert($info['sql_query'] === 'UPDATE users SET name = ? WHERE id = ?');
        assert($info['query_parameters'] === ['John', 123]);

        echo "✓ Detailed error information test passed\n";
    }

    /**
     * Test PDO exception conversion
     */
    public function test_pdo_exception_conversion()
    {
        // Simulate a PDO exception
        $pdo_exception = new \PDOException('Connection refused');
        $pdo_exception->errorInfo = ['2002', 2002, 'Connection refused'];

        $db_exception = database_exception::from_pdo_exception(
            $pdo_exception,
            database_exception::CONTEXT_SELECT,
            'SELECT * FROM users',
            []
        );

        assert($db_exception instanceof database_exception);
        assert($db_exception->getMessage() === 'Connection refused');
        assert($db_exception->get_operation_context() === database_exception::CONTEXT_SELECT);
        assert($db_exception->get_sql_query() === 'SELECT * FROM users');

        echo "✓ PDO exception conversion test passed\n";
    }

    /**
     * Test severity determination from PDO error codes
     */
    public function test_severity_determination()
    {
        // Test critical error (connection issue)
        $critical_pdo = new \PDOException('Connection refused');
        $critical_pdo->errorInfo = ['2002', 2002, 'Connection refused'];
        
        $critical_exception = database_exception::from_pdo_exception($critical_pdo);
        assert($critical_exception->is_critical());

        // Test warning (duplicate entry)
        $warning_pdo = new \PDOException('Duplicate entry');
        $warning_pdo->errorInfo = ['23000', 1062, 'Duplicate entry'];
        
        $warning_exception = database_exception::from_pdo_exception($warning_pdo);
        assert($warning_exception->is_warning());

        echo "✓ Severity determination test passed\n";
    }

    /**
     * Test error context information
     */
    public function test_error_context()
    {
        $exception = new database_exception('Test error');
        $context = $exception->get_error_context();

        assert(isset($context['timestamp']));
        assert(isset($context['user_agent']));
        assert(isset($context['request_uri']));

        // Timestamp should be recent (within last minute)
        $timestamp = strtotime($context['timestamp']);
        $now = time();
        assert(($now - $timestamp) < 60);

        echo "✓ Error context test passed\n";
    }

    /**
     * Run all tests
     */
    public function run_all_tests()
    {
        echo "Running Database Exception Tests...\n";
        echo str_repeat('-', 50) . "\n";

        $this->test_basic_exception_creation();
        $this->test_critical_error_detection();
        $this->test_warning_error_detection();
        $this->test_user_friendly_messages();
        $this->test_detailed_error_info();
        $this->test_pdo_exception_conversion();
        $this->test_severity_determination();
        $this->test_error_context();

        echo str_repeat('-', 50) . "\n";
        echo "✅ All Database Exception tests passed!\n\n";
    }
}

// Run tests if called directly
if (php_sapi_name() === 'cli') {
    $test = new database_exception_test();
    $test->run_all_tests();
}