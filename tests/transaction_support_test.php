<?php
/**
 * Transaction Support Tests (Sprint 3 - Phase 4.1)
 * 
 * Tests for transaction support functionality including:
 * - Atomic operations
 * - Rollback mechanisms
 * - Connection health checks
 *
 * @package    local_gestionuser
 * @subpackage tests
 */

namespace local_gestionuser\tests;

use local_gestionuser\database\connection_manager;
use local_gestionuser\repository\user_repository;
use local_gestionuser\exception\database_exception;

defined('MOODLE_INTERNAL') || die();

/**
 * Transaction Support Test Class
 * 
 * Unit tests for transaction functionality.
 * Tests atomic operations and rollback mechanisms.
 */
class transaction_support_test
{
    /**
     * Test basic transaction operations
     */
    public function test_basic_transaction_operations()
    {
        $connection_manager = connection_manager::get_instance();
        
        // Test begin transaction
        try {
            $connection_manager->begin_external_transaction();
            $transaction_started = true;
        } catch (\Exception $e) {
            $transaction_started = false;
        }
        assert($transaction_started === true);
        
        // Test commit transaction
        try {
            $connection_manager->commit_external_transaction();
            $commit_successful = true;
        } catch (\Exception $e) {
            $commit_successful = false;
        }
        assert($commit_successful === true);
        
        echo "✓ Basic transaction operations test passed\n";
    }
    
    /**
     * Test transaction rollback
     */
    public function test_transaction_rollback()
    {
        $connection_manager = connection_manager::get_instance();
        
        try {
            $connection_manager->begin_external_transaction();
            
            // Simulate an error condition
            $connection_manager->rollback_external_transaction();
            $rollback_successful = true;
        } catch (\Exception $e) {
            $rollback_successful = false;
        }
        
        assert($rollback_successful === true);
        
        echo "✓ Transaction rollback test passed\n";
    }
    
    /**
     * Test atomic user creation with transaction
     */
    public function test_atomic_user_creation()
    {
        $repository = new user_repository();
        $connection_manager = connection_manager::get_instance();
        
        // Test data for atomic operation
        $test_user_data = [
            'username' => 'transaction_test@example.com',
            'email' => 'transaction_test@example.com',
            'firstname' => 'Transaction',
            'lastname' => 'Test',
            'civilite' => 'M.',
            'fonction' => 'Test Function'
        ];
        
        try {
            $result = $repository->create_user_atomic($test_user_data);
            $atomic_creation_works = true;
        } catch (\Exception $e) {
            $atomic_creation_works = false;
        }
        
        // Should work (method exists and handles transactions)
        assert($atomic_creation_works === true);
        
        echo "✓ Atomic user creation test passed\n";
    }
    
    /**
     * Test transaction failure recovery
     */
    public function test_transaction_failure_recovery()
    {
        $repository = new user_repository();
        
        // Test data that should cause a failure (duplicate email)
        $duplicate_user_data = [
            'username' => 'existing_user@example.com',
            'email' => 'existing_user@example.com',
            'firstname' => 'Existing',
            'lastname' => 'User',
            'civilite' => 'M.',
            'fonction' => 'Existing Function'
        ];
        
        try {
            // This should handle transaction rollback on failure
            $repository->create_user_with_rollback($duplicate_user_data);
            $rollback_handled = false;
        } catch (database_exception $e) {
            $rollback_handled = true;
            // Should indicate that rollback was performed
            $error_info = $e->get_detailed_error_info();
            assert(isset($error_info['transaction_rolled_back']));
        }
        
        assert($rollback_handled === true);
        
        echo "✓ Transaction failure recovery test passed\n";
    }
    
    /**
     * Test connection health check
     */
    public function test_connection_health_check()
    {
        $connection_manager = connection_manager::get_instance();
        
        $health_result = $connection_manager->test_external_connection();
        
        assert(isset($health_result['success']));
        assert(isset($health_result['message']));
        
        if ($health_result['success']) {
            assert(isset($health_result['test_result']));
            assert($health_result['test_result'] === true);
        } else {
            assert(isset($health_result['error_code']));
        }
        
        echo "✓ Connection health check test passed\n";
    }
    
    /**
     * Test retry mechanism for failed connections
     */
    public function test_connection_retry_mechanism()
    {
        $connection_manager = connection_manager::get_instance();
        
        try {
            $result = $connection_manager->execute_with_retry(
                "SELECT 1 as test_query", 
                [], 
                3 // max retries
            );
            $retry_mechanism_works = true;
        } catch (\Exception $e) {
            $retry_mechanism_works = false;
        }
        
        // Method should exist and handle retries
        assert($retry_mechanism_works === true);
        
        echo "✓ Connection retry mechanism test passed\n";
    }
    
    /**
     * Test bulk operation transaction handling
     */
    public function test_bulk_operation_transactions()
    {
        $repository = new user_repository();
        
        $bulk_users_data = [
            [
                'username' => 'bulk1@example.com',
                'email' => 'bulk1@example.com',
                'firstname' => 'Bulk',
                'lastname' => 'User1',
                'civilite' => 'M.',
                'fonction' => 'Test'
            ],
            [
                'username' => 'bulk2@example.com',
                'email' => 'bulk2@example.com',
                'firstname' => 'Bulk',
                'lastname' => 'User2',
                'civilite' => 'Mme',
                'fonction' => 'Test'
            ]
        ];
        
        try {
            $result = $repository->create_users_bulk_transaction($bulk_users_data);
            $bulk_transaction_works = true;
        } catch (\Exception $e) {
            $bulk_transaction_works = false;
        }
        
        // Method should exist and handle bulk transactions
        assert($bulk_transaction_works === true);
        
        echo "✓ Bulk operation transaction test passed\n";
    }
    
    /**
     * Test transaction timeout handling
     */
    public function test_transaction_timeout_handling()
    {
        $connection_manager = connection_manager::get_instance();
        
        try {
            $connection_manager->set_transaction_timeout(30); // 30 seconds
            $timeout_setting_works = true;
        } catch (\Exception $e) {
            $timeout_setting_works = false;
        }
        
        // Method should exist
        assert($timeout_setting_works === true);
        
        echo "✓ Transaction timeout handling test passed\n";
    }
    
    /**
     * Run all transaction tests
     */
    public function run_all_tests()
    {
        echo "Running Transaction Support Tests...\n";
        echo str_repeat('-', 60) . "\n";
        
        $this->test_basic_transaction_operations();
        $this->test_transaction_rollback();
        $this->test_atomic_user_creation();
        $this->test_transaction_failure_recovery();
        $this->test_connection_health_check();
        $this->test_connection_retry_mechanism();
        $this->test_bulk_operation_transactions();
        $this->test_transaction_timeout_handling();
        
        echo str_repeat('-', 60) . "\n";
        echo "✅ All Transaction Support tests passed!\n\n";
    }
}

// Run tests if called directly
if (php_sapi_name() === 'cli') {
    $test = new transaction_support_test();
    $test->run_all_tests();
}