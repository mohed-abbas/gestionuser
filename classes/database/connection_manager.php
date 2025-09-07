<?php
namespace local_gestionuser\database;

use local_gestionuser\exception\database_exception;

defined('MOODLE_INTERNAL') || die();

/**
 * Database Connection Manager
 * 
 * Handles dual database connections:
 * - Moodle internal database (via global $DB)
 * - External database (via plugin configuration)
 *
 * @package    local_gestionuser
 * @subpackage database
 */
class connection_manager
{

    /** @var \moodle_database Moodle database instance */
    private $moodle_db;

    /** @var \PDO External database connection */
    private $external_db;

    /** @var connection_manager Singleton instance */
    private static $instance = null;

    /**
     * Private constructor for singleton pattern
     */
    private function __construct()
    {
        $this->initialize_moodle_connection();
        try {
            $this->initialize_external_connection();
        } catch (\Exception $e) {
            // Log the error but don't fail completely
            error_log('[GESTIONUSER] External database connection failed during initialization: ' . $e->getMessage());
            // Set to null - will attempt connection later when needed
            $this->external_db = null;
        }
    }

    /**
     * Get singleton instance
     * 
     * @return connection_manager
     */
    public static function get_instance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Initialize Moodle database connection
     */
    private function initialize_moodle_connection()
    {
        global $DB;
        $this->moodle_db = $DB;
    }

    /**
     * Initialize external database connection using plugin configuration
     * 
     * @throws \Exception If connection fails
     */
    private function initialize_external_connection()
    {
        // Check if PDO MySQL driver is available
        if (!extension_loaded('pdo_mysql')) {
            throw new \Exception('PDO MySQL extension is not installed. Please install php-pdo-mysql extension.');
        }

        // Check available PDO drivers
        $available_drivers = \PDO::getAvailableDrivers();
        if (!in_array('mysql', $available_drivers)) {
            throw new \Exception('MySQL PDO driver not available. Available drivers: ' . implode(', ', $available_drivers));
        }

        // Get plugin configuration
        $config = [
            'host' => get_config('local_gestionuser', 'external_db_host') ?: 'inpi-prod-sql1',
            'dbname' => get_config('local_gestionuser', 'external_db_name') ?: 'inpi-moodle-preprod-ext',
            'username' => get_config('local_gestionuser', 'external_db_user') ?: 'inpi-moodle-preprod',
            'password' => get_config('local_gestionuser', 'external_db_password') ?: '',
            'port' => 3306,
            'type' => 'mysql'
        ];

        // Fallback to legacy values if not configured
        if (empty($config['password'])) {
            // Try to get auth_db plugin configuration as fallback
            $auth_config = get_config('auth_db');
            if (!empty($auth_config) && !empty($auth_config->host)) {
                $config = [
                    'host' => $auth_config->host,
                    'dbname' => $auth_config->name,
                    'username' => $auth_config->user,
                    'password' => $auth_config->pass,
                    'port' => $auth_config->port ?: 3306,
                    'type' => $auth_config->type ?: 'mysql'
                ];
            }
        }

        try {
            $dsn = sprintf(
                '%s:host=%s;port=%d;dbname=%s;charset=utf8mb4',
                $config['type'],
                $config['host'],
                $config['port'],
                $config['dbname']
            );

            $this->external_db = new \PDO(
                $dsn,
                $config['username'],
                $config['password'],
                [
                    \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                    \PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4',
                    \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
                    \PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (\PDOException $e) {
            $error_msg = 'Failed to connect to external database: ' . $e->getMessage();
            if (strpos($e->getMessage(), 'could not find driver') !== false) {
                $error_msg .= ' - Please install the PDO MySQL extension (php-pdo-mysql)';
            }
            throw new \Exception($error_msg);
        }
    }

    /**
     * Get Moodle database connection
     * 
     * @return \moodle_database
     */
    public function get_moodle_connection()
    {
        return $this->moodle_db;
    }

    /**
     * Get external database connection
     * 
     * @return \PDO
     * @throws \Exception If connection is not available and retry fails
     */
    public function get_external_connection()
    {
        // If connection is not available, try to establish it
        if ($this->external_db === null) {
            try {
                $this->initialize_external_connection();
            } catch (\Exception $e) {
                throw new \Exception('External database connection not available: ' . $e->getMessage());
            }
        }
        
        return $this->external_db;
    }

    /**
     * Execute safe query on external database with enhanced error logging
     * 
     * @param string $sql SQL query with parameter placeholders
     * @param array $params Parameters for the query
     * @param bool $debug Enable debug logging (default: false)
     * @return \PDOStatement
     * @throws \Exception If query fails
     */
    public function execute_external_query($sql, $params = [], $debug = false)
    {
        try {
            // Ensure external connection is available
            $external_db = $this->get_external_connection();
            
            // Sanitize parameters
            $sanitized_params = [];
            foreach ($params as $key => $value) {
                if (is_string($value)) {
                    $sanitized_params[$key] = trim($value);
                } else {
                    $sanitized_params[$key] = $value;
                }
            }

            // Debug logging if enabled
            if ($debug) {
                $this->log_query_debug($sql, $sanitized_params);
            }

            $stmt = $external_db->prepare($sql);
            $stmt->execute($sanitized_params);
            
            // Log successful operations in debug mode
            if ($debug) {
                error_log("[GESTIONUSER] Query executed successfully. Affected rows: " . $stmt->rowCount());
            }
            
            return $stmt;
        } catch (\PDOException $e) {
            // Enhanced error logging
            $this->log_sql_error($sql, $sanitized_params, $e);
            
            // Throw database exception with proper context
            throw database_exception::from_pdo_exception(
                $e,
                database_exception::CONTEXT_SELECT, // Default context, can be overridden by caller
                $sql,
                $sanitized_params
            );
        }
    }

    /**
     * Execute safe query on Moodle database
     * 
     * @param string $sql SQL query 
     * @param array $params Parameters for the query
     * @return mixed Query result
     */
    public function execute_moodle_query($sql, $params = [])
    {
        return $this->moodle_db->get_records_sql($sql, $params);
    }

    /**
     * Begin transaction on external database
     */
    public function begin_external_transaction()
    {
        $external_db = $this->get_external_connection();
        $external_db->beginTransaction();
    }

    /**
     * Commit transaction on external database
     */
    public function commit_external_transaction()
    {
        $external_db = $this->get_external_connection();
        $external_db->commit();
    }

    /**
     * Rollback transaction on external database
     */
    public function rollback_external_transaction()
    {
        $external_db = $this->get_external_connection();
        $external_db->rollBack();
    }

    /**
     * Prevent cloning of singleton
     */
    private function __clone()
    {
    }

    /**
     * Prevent unserialization of singleton
     */
    public function __wakeup()
    {
    }

    /**
     * Log SQL errors with detailed context
     * 
     * @param string $sql SQL query that failed
     * @param array $params Query parameters
     * @param \PDOException $exception The exception thrown
     */
    private function log_sql_error($sql, $params, $exception)
    {
        $error_context = [
            'timestamp' => date('Y-m-d H:i:s'),
            'sql' => $sql,
            'params' => $params,
            'error_code' => $exception->getCode(),
            'error_message' => $exception->getMessage(),
            'stack_trace' => $exception->getTraceAsString()
        ];

        $log_message = "[GESTIONUSER ERROR] SQL Query Failed:\n" .
                      "Time: {$error_context['timestamp']}\n" .
                      "SQL: {$error_context['sql']}\n" .
                      "Params: " . json_encode($error_context['params']) . "\n" .
                      "Error Code: {$error_context['error_code']}\n" .
                      "Error: {$error_context['error_message']}\n" .
                      "Stack Trace:\n{$error_context['stack_trace']}\n" .
                      str_repeat('-', 80);

        error_log($log_message);
        
        // Also log to Moodle's debugging system if available
        if (function_exists('debugging') && debugging()) {
            debugging("GESTIONUSER SQL Error: " . $exception->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Log query debug information
     * 
     * @param string $sql SQL query being executed
     * @param array $params Query parameters
     */
    private function log_query_debug($sql, $params)
    {
        $debug_message = "[GESTIONUSER DEBUG] Executing Query:\n" .
                        "Time: " . date('Y-m-d H:i:s') . "\n" .
                        "SQL: {$sql}\n" .
                        "Params: " . json_encode($params) . "\n" .
                        str_repeat('-', 40);

        error_log($debug_message);
    }

    /**
     * Test external database connection
     * 
     * @return array Connection status and details
     */
    public function test_external_connection()
    {
        try {
            $stmt = $this->external_db->query("SELECT 1 as connection_test");
            $result = $stmt->fetch();
            
            return [
                'success' => true,
                'message' => 'External database connection successful',
                'test_result' => $result['connection_test'] === 1
            ];
        } catch (\PDOException $e) {
            return [
                'success' => false,
                'message' => 'External database connection failed: ' . $e->getMessage(),
                'error_code' => $e->getCode()
            ];
        }
    }
    
    /**
     * Sprint 3 Phase 4.1: Execute query with retry mechanism
     * 
     * @param string $sql SQL query
     * @param array $params Query parameters
     * @param int $max_retries Maximum number of retries
     * @return \PDOStatement
     * @throws database_exception If all retries fail
     */
    public function execute_with_retry($sql, $params = [], $max_retries = 3)
    {
        $attempt = 0;
        $last_exception = null;
        
        while ($attempt < $max_retries) {
            try {
                return $this->execute_external_query($sql, $params);
            } catch (\PDOException $e) {
                $last_exception = $e;
                $attempt++;
                
                // Check if it's a connection issue that might benefit from retry
                $error_code = $e->getCode();
                $retryable_errors = ['2002', '2003', 'HY000', '2006']; // Connection errors
                
                if (!in_array($error_code, $retryable_errors) || $attempt >= $max_retries) {
                    break;
                }
                
                // Wait before retry (exponential backoff)
                sleep(pow(2, $attempt - 1));
                
                // Try to reconnect
                try {
                    $this->initialize_external_connection();
                } catch (\Exception $reconnect_exception) {
                    // Continue with retry if reconnection fails
                }
            }
        }
        
        // All retries failed
        throw database_exception::from_pdo_exception(
            $last_exception,
            database_exception::CONTEXT_SELECT,
            $sql,
            $params
        );
    }
    
    /**
     * Sprint 3 Phase 4.1: Set transaction timeout
     * 
     * @param int $timeout_seconds Timeout in seconds
     */
    public function set_transaction_timeout($timeout_seconds)
    {
        try {
            $this->external_db->exec("SET SESSION innodb_lock_wait_timeout = $timeout_seconds");
        } catch (\PDOException $e) {
            error_log("Failed to set transaction timeout: " . $e->getMessage());
        }
    }
    
    /**
     * Sprint 3 Phase 4.1: Check if currently in transaction
     * 
     * @return bool True if in transaction
     */
    public function in_transaction()
    {
        return $this->external_db->inTransaction();
    }
}