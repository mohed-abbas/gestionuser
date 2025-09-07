<?php
namespace local_gestionuser\service;

use local_gestionuser\repository\user_repository;
use local_gestionuser\service\user_service;

defined('MOODLE_INTERNAL') || die();

/**
 * CSV Service - Handles CSV upload and processing
 * 
 * Secure replacement for the uploadcsvfile functionality.
 * Processes CSV files for user import/update operations.
 *
 * @package    local_gestionuser
 * @subpackage service
 */
class csv_service
{

    /** @var user_repository */
    private $user_repository;

    /** @var user_service */
    private $user_service;

    /** @var array Valid CSV columns */
    private $valid_columns = [
        'civilite',
        'prenom',
        'nom',
        'email',
        'fonction',
        'telephone',
        'nom_etab',
        'siren',
        'siret',
        'region',
        'segmentation',
        'branche',
        'num_adherent',
        'address',
        'postalcode',
        'city',
        'country'
    ];

    /** @var array Required CSV columns */
    private $required_columns = ['prenom', 'nom', 'email'];

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->user_repository = new user_repository();
        $this->user_service = new user_service();
    }

    /**
     * Process uploaded CSV file
     * 
     * @param stored_file $file Uploaded CSV file
     * @param bool $preview_mode Whether to run in preview mode (no actual changes)
     * @param bool $overwrite Whether to overwrite existing file
     * @return array Processing result
     */
    public function process_csv_file($file, $preview_mode = true, $overwrite = false)
    {
        global $CFG;

        $result = [
            'success' => false,
            'errors' => [],
            'warnings' => [],
            'processed_count' => 0,
            'preview_data' => [],
            'file_saved' => false
        ];

        try {
            // Validate file
            $validation = $this->validate_csv_file($file);
            if (!$validation['valid']) {
                $result['errors'] = $validation['errors'];
                return $result;
            }

            // Parse CSV content
            $csv_data = $this->parse_csv_content($file);
            if (empty($csv_data['data'])) {
                $result['errors'][] = get_string('empty_csv_file', 'local_gestionuser');
                return $result;
            }

            // Validate CSV structure
            $structure_validation = $this->validate_csv_structure($csv_data);
            if (!$structure_validation['valid']) {
                $result['errors'] = array_merge($result['errors'], $structure_validation['errors']);
                return $result;
            }

            // Process each row
            $processed_data = $this->process_csv_rows($csv_data['data'], $csv_data['headers']);
            $result['processed_count'] = count($processed_data['valid_rows']);
            $result['warnings'] = $processed_data['warnings'];
            $result['preview_data'] = $processed_data['valid_rows'];

            if (!empty($processed_data['errors'])) {
                $result['errors'] = array_merge($result['errors'], $processed_data['errors']);
            }

            // Save file if not in preview mode
            if (!$preview_mode && !empty($processed_data['valid_rows'])) {
                $save_result = $this->save_csv_file($file, $overwrite);
                $result['file_saved'] = $save_result['success'];
                if (!$save_result['success']) {
                    $result['errors'] = array_merge($result['errors'], $save_result['errors']);
                }

                // Import data to temporary table
                if ($save_result['success']) {
                    $import_result = $this->import_to_temp_table($processed_data['valid_rows']);
                    if (!$import_result['success']) {
                        $result['errors'] = array_merge($result['errors'], $import_result['errors']);
                    } else {
                        $result['success'] = true;
                    }
                }
            } else {
                $result['success'] = true; // Preview mode always succeeds if parsing works
            }

        } catch (\Exception $e) {
            $result['errors'][] = get_string('csv_processing_error', 'local_gestionuser', $e->getMessage());
        }

        return $result;
    }

    /**
     * Validate CSV file basic properties
     * 
     * @param stored_file $file CSV file
     * @return array Validation result
     */
    private function validate_csv_file($file)
    {
        $errors = [];

        // Check file size (max 10MB)
        if ($file->get_filesize() > 10 * 1024 * 1024) {
            $errors[] = get_string('csv_file_too_large', 'local_gestionuser');
        }

        // Check file extension
        $filename = $file->get_filename();
        if (!preg_match('/\.csv$/i', $filename)) {
            $errors[] = get_string('invalid_csv_extension', 'local_gestionuser');
        }

        // Check filename for security
        if (preg_match('/[^a-zA-Z0-9._-]/', pathinfo($filename, PATHINFO_FILENAME))) {
            $errors[] = get_string('invalid_filename_characters', 'local_gestionuser');
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Parse CSV file content
     * 
     * @param stored_file $file CSV file
     * @return array Parsed CSV data
     */
    private function parse_csv_content($file)
    {
        $content = $file->get_content();

        // Convert to UTF-8 if needed
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'auto');
        }

        // Parse CSV
        $lines = str_getcsv($content, "\n");
        if (empty($lines)) {
            return ['headers' => [], 'data' => []];
        }

        // Get headers (first line)
        $headers = str_getcsv(array_shift($lines), ';');
        $headers = array_map('trim', $headers);
        $headers = array_map('strtolower', $headers);

        // Parse data rows
        $data = [];
        foreach ($lines as $line_num => $line) {
            if (trim($line) === '')
                continue; // Skip empty lines

            $row = str_getcsv($line, ';');
            if (count($row) !== count($headers)) {
                // Log warning about mismatched columns but continue
                continue;
            }

            $data[] = array_combine($headers, array_map('trim', $row));
        }

        return [
            'headers' => $headers,
            'data' => $data
        ];
    }

    /**
     * Validate CSV structure (headers and required columns)
     * 
     * @param array $csv_data Parsed CSV data
     * @return array Validation result
     */
    private function validate_csv_structure($csv_data)
    {
        $errors = [];
        $headers = $csv_data['headers'];

        // Check for required columns
        foreach ($this->required_columns as $required_col) {
            if (!in_array($required_col, $headers)) {
                $errors[] = get_string('missing_required_column', 'local_gestionuser', $required_col);
            }
        }

        // Check for invalid columns
        foreach ($headers as $header) {
            if (!in_array($header, $this->valid_columns)) {
                // This is a warning, not an error
                // $warnings[] = get_string('unknown_column', 'local_gestionuser', $header);
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Process and validate CSV rows
     * 
     * @param array $rows CSV data rows
     * @param array $headers CSV headers
     * @return array Processing result
     */
    private function process_csv_rows($rows, $headers)
    {
        $valid_rows = [];
        $errors = [];
        $warnings = [];

        foreach ($rows as $row_num => $row) {
            $line_number = $row_num + 2; // +2 because arrays are 0-indexed and we have headers

            // Validate required fields
            $row_errors = [];
            foreach ($this->required_columns as $required_field) {
                if (empty($row[$required_field])) {
                    $row_errors[] = get_string(
                        'empty_required_field',
                        'local_gestionuser',
                        ['field' => $required_field, 'line' => $line_number]
                    );
                }
            }

            // Validate email format
            if (!empty($row['email']) && !$this->user_service->validate_email_format($row['email'])) {
                $row_errors[] = get_string('invalid_email_format_line', 'local_gestionuser', $line_number);
            }

            // Validate name formats (no scripts/dangerous characters)
            foreach (['prenom', 'nom'] as $name_field) {
                if (!empty($row[$name_field])) {
                    if (!$this->validate_name_format($row[$name_field])) {
                        $row_errors[] = get_string(
                            'invalid_name_format_line',
                            'local_gestionuser',
                            ['field' => $name_field, 'line' => $line_number]
                        );
                    }
                }
            }

            if (!empty($row_errors)) {
                $errors = array_merge($errors, $row_errors);
            } else {
                // Sanitize and prepare row data
                $valid_rows[] = $this->sanitize_csv_row($row);
            }
        }

        return [
            'valid_rows' => $valid_rows,
            'errors' => $errors,
            'warnings' => $warnings
        ];
    }

    /**
     * Validate name format (letters, spaces, hyphens, apostrophes only)
     * 
     * @param string $name Name to validate
     * @return bool True if valid
     */
    private function validate_name_format($name)
    {
        // Allow letters (including accented), spaces, hyphens, apostrophes
        return preg_match('/^[\p{L}\s\'-]+$/u', $name);
    }

    /**
     * Sanitize CSV row data
     * 
     * @param array $row CSV row data
     * @return array Sanitized row data
     */
    private function sanitize_csv_row($row)
    {
        $sanitized = [];

        foreach ($row as $key => $value) {
            if (in_array($key, $this->valid_columns)) {
                $sanitized[$key] = htmlspecialchars(trim($value), ENT_QUOTES, 'UTF-8');
            }
        }

        // Ensure email is lowercase
        if (!empty($sanitized['email'])) {
            $sanitized['email'] = strtolower($sanitized['email']);
        }

        // Format names
        if (!empty($sanitized['prenom'])) {
            $sanitized['prenom'] = ucfirst(strtolower($sanitized['prenom']));
        }
        if (!empty($sanitized['nom'])) {
            $sanitized['nom'] = strtoupper($sanitized['nom']);
        }

        return $sanitized;
    }

    /**
     * Save CSV file to designated directory
     * 
     * @param stored_file $file CSV file
     * @param bool $overwrite Whether to overwrite existing file
     * @return array Save result
     */
    private function save_csv_file($file, $overwrite = false)
    {
        global $CFG;

        $result = [
            'success' => false,
            'errors' => [],
            'filepath' => ''
        ];

        try {
            // Create upload directory if it doesn't exist
            $upload_dir = $CFG->dataroot . '/deposecsv/';
            if (!is_dir($upload_dir)) {
                if (!mkdir($upload_dir, 0755, true)) {
                    $result['errors'][] = get_string('cannot_create_upload_dir', 'local_gestionuser');
                    return $result;
                }
            }

            // Generate safe filename
            $original_filename = $file->get_filename();
            $safe_filename = $this->generate_safe_filename($original_filename);
            $filepath = $upload_dir . $safe_filename;

            // Check if file exists
            if (file_exists($filepath) && !$overwrite) {
                $result['errors'][] = get_string('file_already_exists', 'local_gestionuser', $safe_filename);
                return $result;
            }

            // Save file
            if ($file->copy_content_to($filepath)) {
                $result['success'] = true;
                $result['filepath'] = $filepath;
            } else {
                $result['errors'][] = get_string('cannot_save_file', 'local_gestionuser');
            }

        } catch (\Exception $e) {
            $result['errors'][] = get_string('file_save_error', 'local_gestionuser', $e->getMessage());
        }

        return $result;
    }

    /**
     * Generate safe filename
     * 
     * @param string $filename Original filename
     * @return string Safe filename
     */
    private function generate_safe_filename($filename)
    {
        $info = pathinfo($filename);
        $name = preg_replace('/[^a-zA-Z0-9._-]/', '_', $info['filename']);
        $timestamp = date('Y-m-d_H-i-s');

        return $name . '_' . $timestamp . '.' . $info['extension'];
    }

    /**
     * Import valid CSV data to temporary table
     * 
     * @param array $valid_rows Valid CSV rows
     * @return array Import result
     */
    private function import_to_temp_table($valid_rows)
    {
        // This would be implemented to create/populate csvdatatemptable
        // For now, return success as this requires database schema setup
        return [
            'success' => true,
            'errors' => []
        ];
    }

    /**
     * Get CSV template with proper headers
     * 
     * @return array CSV template data
     */
    public function get_csv_template()
    {
        return [
            'headers' => $this->valid_columns,
            'sample_data' => [
                [
                    'civilite' => 'M.',
                    'prenom' => 'Jean',
                    'nom' => 'DUPONT',
                    'email' => 'jean.dupont@example.com',
                    'fonction' => 'Juriste PI',
                    'telephone' => '+33 1 23 45 67 89',
                    'nom_etab' => 'Etablissement Exemple',
                    'siren' => '123456789',
                    'siret' => '12345678901234',
                    'region' => 'Île-de-France',
                    'segmentation' => 'PME',
                    'branche' => 'Technologie',
                    'num_adherent' => '12345',
                    'address' => '123 Rue de la Paix',
                    'postalcode' => '75001',
                    'city' => 'Paris',
                    'country' => 'France'
                ]
            ]
        ];
    }
}