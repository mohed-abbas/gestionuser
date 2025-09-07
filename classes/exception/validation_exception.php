<?php
namespace local_gestionuser\exception;

defined('MOODLE_INTERNAL') || die();

/**
 * Validation Exception Class
 * 
 * Custom exception for data validation errors with field-specific
 * error handling and user-friendly message generation.
 *
 * @package    local_gestionuser
 * @subpackage exception
 */
class validation_exception extends \Exception
{
    /** @var array Field-specific validation errors */
    private $field_errors;

    /** @var string Validation context (REQUIRED_FIELD, FORMAT, CONSTRAINT) */
    private $validation_context;

    /** @var string Error severity level */
    private $severity;

    /** @var array Additional validation context */
    private $validation_context_data;

    // Severity levels
    const SEVERITY_WARNING = 'warning';
    const SEVERITY_ERROR = 'error';
    const SEVERITY_CRITICAL = 'critical';

    // Validation contexts
    const CONTEXT_REQUIRED_FIELD = 'REQUIRED_FIELD';
    const CONTEXT_FORMAT = 'FORMAT';
    const CONTEXT_CONSTRAINT = 'CONSTRAINT';
    const CONTEXT_DUPLICATE = 'DUPLICATE';
    const CONTEXT_LENGTH = 'LENGTH';
    const CONTEXT_TYPE = 'TYPE';
    const CONTEXT_COMPREHENSIVE = 'COMPREHENSIVE';

    /**
     * Constructor
     * 
     * @param string $message Error message
     * @param array $field_errors Field-specific errors
     * @param string $validation_context Validation context
     * @param string $severity Error severity level
     * @param array $validation_context_data Additional context data
     * @param int $code Error code
     * @param \Throwable|null $previous Previous exception
     */
    public function __construct(
        $message = "",
        $field_errors = [],
        $validation_context = "",
        $severity = self::SEVERITY_ERROR,
        $validation_context_data = [],
        $code = 0,
        \Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
        
        $this->field_errors = $field_errors;
        $this->validation_context = $validation_context;
        $this->severity = $severity;
        $this->validation_context_data = $validation_context_data;
    }

    /**
     * Get field-specific validation errors
     * 
     * @return array Field errors
     */
    public function get_field_errors()
    {
        return $this->field_errors;
    }

    /**
     * Get validation context
     * 
     * @return string Validation context
     */
    public function get_validation_context()
    {
        return $this->validation_context;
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
     * Get validation context data
     * 
     * @return array Context data
     */
    public function get_validation_context_data()
    {
        return $this->validation_context_data;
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
     * Add field error
     * 
     * @param string $field_name Field name
     * @param string $error_message Error message for the field
     * @param string $error_type Type of error (required, format, length, etc.)
     */
    public function add_field_error($field_name, $error_message, $error_type = 'general')
    {
        if (!isset($this->field_errors[$field_name])) {
            $this->field_errors[$field_name] = [];
        }
        
        $this->field_errors[$field_name][] = [
            'message' => $error_message,
            'type' => $error_type
        ];
    }

    /**
     * Check if specific field has errors
     * 
     * @param string $field_name Field name
     * @return bool True if field has errors
     */
    public function has_field_error($field_name)
    {
        return isset($this->field_errors[$field_name]) && !empty($this->field_errors[$field_name]);
    }

    /**
     * Get errors for specific field
     * 
     * @param string $field_name Field name
     * @return array Field errors
     */
    public function get_field_error($field_name)
    {
        return $this->field_errors[$field_name] ?? [];
    }

    /**
     * Get user-friendly error message based on context
     * 
     * @return string User-friendly error message
     */
    public function get_user_friendly_message()
    {
        switch ($this->validation_context) {
            case self::CONTEXT_REQUIRED_FIELD:
                return get_string('error_required_fields_missing', 'local_gestionuser');
            case self::CONTEXT_FORMAT:
                return get_string('error_invalid_field_format', 'local_gestionuser');
            case self::CONTEXT_CONSTRAINT:
                return get_string('error_constraint_violation', 'local_gestionuser');
            case self::CONTEXT_DUPLICATE:
                return get_string('error_duplicate_entry', 'local_gestionuser');
            case self::CONTEXT_LENGTH:
                return get_string('error_field_length_invalid', 'local_gestionuser');
            case self::CONTEXT_TYPE:
                return get_string('error_invalid_field_type', 'local_gestionuser');
            default:
                return get_string('error_validation_failed', 'local_gestionuser');
        }
    }

    /**
     * Get detailed validation error information for logging
     * 
     * @return array Detailed error information
     */
    public function get_detailed_error_info()
    {
        return [
            'message' => $this->getMessage(),
            'field_errors' => $this->field_errors,
            'validation_context' => $this->validation_context,
            'severity' => $this->severity,
            'validation_context_data' => $this->validation_context_data,
            'code' => $this->getCode(),
            'file' => $this->getFile(),
            'line' => $this->getLine(),
            'trace' => $this->getTraceAsString()
        ];
    }

    /**
     * Get formatted field errors for display
     * 
     * @return array Formatted field errors
     */
    public function get_formatted_field_errors()
    {
        $formatted_errors = [];
        
        foreach ($this->field_errors as $field_name => $errors) {
            $field_label = $this->get_field_display_name($field_name);
            $formatted_errors[$field_name] = [
                'label' => $field_label,
                'errors' => $errors
            ];
        }
        
        return $formatted_errors;
    }

    /**
     * Get human-readable field display name
     * 
     * @param string $field_name Technical field name
     * @return string Display name
     */
    private function get_field_display_name($field_name)
    {
        $field_mapping = [
            'username' => get_string('username', 'local_gestionuser'),
            'email' => get_string('email', 'local_gestionuser'),
            'firstname' => get_string('firstname', 'local_gestionuser'),
            'lastname' => get_string('lastname', 'local_gestionuser'),
            'civilite' => get_string('civility', 'local_gestionuser'),
            'fonction' => get_string('function', 'local_gestionuser'),
            'nom_etab' => get_string('establishment_name', 'local_gestionuser'),
            'telephone' => get_string('telephone', 'local_gestionuser'),
            'address' => get_string('address', 'local_gestionuser'),
            'postalcode' => get_string('postalcode', 'local_gestionuser'),
            'city' => get_string('city', 'local_gestionuser'),
            'country' => get_string('country', 'local_gestionuser')
        ];
        
        return $field_mapping[$field_name] ?? ucfirst(str_replace('_', ' ', $field_name));
    }

    /**
     * Create validation exception for required fields
     * 
     * @param array $missing_fields Array of missing required field names
     * @return validation_exception
     */
    public static function for_required_fields($missing_fields)
    {
        $field_errors = [];
        foreach ($missing_fields as $field) {
            $field_errors[$field][] = [
                'message' => get_string('error_field_required', 'local_gestionuser'),
                'type' => 'required'
            ];
        }
        
        return new self(
            'Required fields are missing',
            $field_errors,
            self::CONTEXT_REQUIRED_FIELD,
            self::SEVERITY_ERROR,
            ['missing_fields' => $missing_fields]
        );
    }

    /**
     * Create validation exception for format errors
     * 
     * @param string $field_name Field with format error
     * @param string $expected_format Expected format description
     * @param string $provided_value Provided value (sanitized)
     * @return validation_exception
     */
    public static function for_format_error($field_name, $expected_format, $provided_value = '')
    {
        $field_errors[$field_name][] = [
            'message' => get_string('error_invalid_format', 'local_gestionuser', $expected_format),
            'type' => 'format'
        ];
        
        return new self(
            "Field {$field_name} has invalid format",
            $field_errors,
            self::CONTEXT_FORMAT,
            self::SEVERITY_ERROR,
            [
                'field' => $field_name,
                'expected_format' => $expected_format,
                'provided_value' => $provided_value
            ]
        );
    }

    /**
     * Create validation exception for duplicate entries
     * 
     * @param string $field_name Field with duplicate value
     * @param string $duplicate_value Duplicate value (sanitized)
     * @return validation_exception
     */
    public static function for_duplicate_entry($field_name, $duplicate_value = '')
    {
        $field_errors[$field_name][] = [
            'message' => get_string('error_duplicate_value', 'local_gestionuser'),
            'type' => 'duplicate'
        ];
        
        return new self(
            "Duplicate value found for {$field_name}",
            $field_errors,
            self::CONTEXT_DUPLICATE,
            self::SEVERITY_WARNING,
            [
                'field' => $field_name,
                'duplicate_value' => $duplicate_value
            ]
        );
    }
}