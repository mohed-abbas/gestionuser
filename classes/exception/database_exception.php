<?php
namespace local_gestionuser\exception;

defined('MOODLE_INTERNAL') || die();

/**
 * Database Exception Class
 * 
 * Custom exception for database-related errors with enhanced context
 * and error classification capabilities.
 *
 * @package    local_gestionuser
 * @subpackage exception
 */
class database_exception extends \Exception
{
    /** @var string Operation context (CREATE, UPDATE, DELETE, SELECT) */
    private $operation_context;

    /** @var string SQL query that caused the error */
    private $sql_query;

    /** @var array Parameters used in the query */
    private $query_parameters;

    /** @var string Error severity level */
    private $severity;

    /** @var array Additional error context */
    private $error_context;

    // Severity levels
    const SEVERITY_WARNING = 'warning';
    const SEVERITY_ERROR = 'error';
    const SEVERITY_CRITICAL = 'critical';

    // Operation contexts
    const CONTEXT_CREATE = 'CREATE';
    const CONTEXT_UPDATE = 'UPDATE';
    const CONTEXT_DELETE = 'DELETE';
    const CONTEXT_SELECT = 'SELECT';
    const CONTEXT_TRANSACTION = 'TRANSACTION';

    /**
     * Constructor
     * 
     * @param string $message Error message
     * @param string $operation_context Operation context (CREATE, UPDATE, etc.)
     * @param string $sql_query SQL query that failed
     * @param array $query_parameters Query parameters
     * @param string $severity Error severity level
     * @param int $code Error code
     * @param \Throwable|null $previous Previous exception
     */
    public function __construct(
        $message = "",
        $operation_context = "",
        $sql_query = "",
        $query_parameters = [],
        $severity = self::SEVERITY_ERROR,
        $code = 0,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        
        $this->operation_context = $operation_context;
        $this->sql_query = $sql_query;
        $this->query_parameters = $query_parameters;
        $this->severity = $severity;
        $this->error_context = [
            'timestamp' => date('Y-m-d H:i:s'),
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'CLI',
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'CLI'
        ];
    }

    /**
     * Get operation context
     * 
     * @return string Operation context
     */
    public function get_operation_context()
    {
        return $this->operation_context;
    }

    /**
     * Get SQL query that caused the error
     * 
     * @return string SQL query
     */
    public function get_sql_query()
    {
        return $this->sql_query;
    }

    /**
     * Get query parameters
     * 
     * @return array Query parameters
     */
    public function get_query_parameters()
    {
        return $this->query_parameters;
    }

    /**
     * Get error severity level
     * 
     * @return string Severity level
     */
    public function get_severity()
    {
        return $this->severity;
    }

    /**
     * Get additional error context
     * 
     * @return array Error context
     */
    public function get_error_context()
    {
        return $this->error_context;
    }

    /**
     * Check if error is critical
     * 
     * @return bool True if critical error
     */
    public function is_critical()
    {
        return $this->severity === self::SEVERITY_CRITICAL;
    }

    /**
     * Check if error is a warning
     * 
     * @return bool True if warning
     */
    public function is_warning()
    {
        return $this->severity === self::SEVERITY_WARNING;
    }

    /**
     * Get user-friendly error message based on context
     * 
     * @return string User-friendly error message
     */
    public function get_user_friendly_message()
    {
        switch ($this->operation_context) {
            case self::CONTEXT_CREATE:
                return get_string('error_user_creation_failed', 'local_gestionuser');
            case self::CONTEXT_UPDATE:
                return get_string('error_user_update_failed', 'local_gestionuser');
            case self::CONTEXT_DELETE:
                return get_string('error_user_deletion_failed', 'local_gestionuser');
            case self::CONTEXT_SELECT:
                return get_string('error_data_retrieval_failed', 'local_gestionuser');
            case self::CONTEXT_TRANSACTION:
                return get_string('error_transaction_failed', 'local_gestionuser');
            default:
                return get_string('error_database_operation_failed', 'local_gestionuser');
        }
    }

    /**
     * Get detailed error information for logging
     * 
     * @return array Detailed error information
     */
    public function get_detailed_error_info()
    {
        return [
            'message' => $this->getMessage(),
            'operation_context' => $this->operation_context,
            'sql_query' => $this->sql_query,
            'query_parameters' => $this->query_parameters,
            'severity' => $this->severity,
            'error_context' => $this->error_context,
            'code' => $this->getCode(),
            'file' => $this->getFile(),
            'line' => $this->getLine(),
            'trace' => $this->getTraceAsString()
        ];
    }

    /**
     * Create exception from PDOException
     * 
     * @param \PDOException $pdo_exception Original PDO exception
     * @param string $operation_context Operation context
     * @param string $sql_query SQL query that failed
     * @param array $query_parameters Query parameters
     * @return database_exception
     */
    public static function from_pdo_exception(
        \PDOException $pdo_exception,
        $operation_context = "",
        $sql_query = "",
        $query_parameters = []
    ) {
        // Determine severity based on error code
        $severity = self::SEVERITY_ERROR;
        $error_code = $pdo_exception->getCode();
        
        // Critical errors that indicate system issues
        if (in_array($error_code, ['2002', '2003', 'HY000'])) {
            $severity = self::SEVERITY_CRITICAL;
        }
        // Warning for duplicate entries, etc.
        elseif (in_array($error_code, ['23000'])) {
            $severity = self::SEVERITY_WARNING;
        }

        return new self(
            $pdo_exception->getMessage(),
            $operation_context,
            $sql_query,
            $query_parameters,
            $severity,
            $pdo_exception->getCode(),
            $pdo_exception
        );
    }
}