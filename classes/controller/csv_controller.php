<?php
namespace local_gestionuser\controller;

use local_gestionuser\service\csv_service;
use local_gestionuser\service\user_deletion_service;
use local_gestionuser\form\csv_upload_form;

defined('MOODLE_INTERNAL') || die();

/**
 * CSV Controller - Handles CSV upload and processing operations
 * 
 * Secure replacement for the uploadcsvfile functionality.
 * Manages CSV file upload, validation, and processing workflows.
 *
 * @package    local_gestionuser
 * @subpackage controller
 */
class csv_controller
{

    /** @var csv_service */
    private $csv_service;

    /** @var user_deletion_service */
    private $deletion_service;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->csv_service = new csv_service();
        $this->deletion_service = new user_deletion_service();
    }

    /**
     * Handle CSV upload form display and processing
     * 
     * @return array Result data for view
     */
    public function handle_upload()
    {
        global $USER;

        $result = [
            'success' => false,
            'errors' => [],
            'warnings' => [],
            'form_html' => '',
            'processed_data' => null,
            'redirect_url' => null
        ];

        // Create form
        $mform = new csv_upload_form();

        if ($mform->is_cancelled()) {
            // Redirect to main page
            $result['redirect_url'] = new \moodle_url('/local/gestionuser/index.php');
            return $result;
        }

        if ($form_data = $mform->get_data()) {
            // Process form submission
            $upload_result = $this->process_upload($form_data);

            $result['success'] = $upload_result['success'];
            $result['errors'] = $upload_result['errors'];
            $result['warnings'] = $upload_result['warnings'];
            $result['processed_data'] = $upload_result['processed_data'];

            if ($upload_result['success'] && !$upload_result['preview_mode']) {
                // Redirect to success page
                $result['redirect_url'] = new \moodle_url(
                    '/local/gestionuser/csv_upload.php',
                    ['action' => 'success']
                );
            }
        }

        // Get form HTML for display
        ob_start();
        $mform->display();
        $result['form_html'] = ob_get_clean();

        return $result;
    }

    /**
     * Process CSV upload
     * 
     * @param stdClass $form_data Form data from upload form
     * @return array Processing result
     */
    private function process_upload($form_data)
    {
        global $USER;

        $result = [
            'success' => false,
            'errors' => [],
            'warnings' => [],
            'processed_data' => null,
            'preview_mode' => !empty($form_data->preview_mode)
        ];

        try {
            // Get uploaded file
            $file = $this->get_uploaded_file($form_data->csvfile);
            if (!$file) {
                $result['errors'][] = get_string('no_file_uploaded', 'local_gestionuser');
                return $result;
            }

            // Process CSV file
            $processing_result = $this->csv_service->process_csv_file(
                $file,
                !empty($form_data->preview_mode),
                !empty($form_data->overwrite)
            );

            $result['success'] = $processing_result['success'];
            $result['errors'] = $processing_result['errors'];
            $result['warnings'] = $processing_result['warnings'];
            $result['processed_data'] = [
                'processed_count' => $processing_result['processed_count'],
                'preview_data' => $processing_result['preview_data'],
                'file_saved' => $processing_result['file_saved']
            ];

        } catch (\Exception $e) {
            $result['errors'][] = get_string('upload_processing_error', 'local_gestionuser', $e->getMessage());
        }

        return $result;
    }

    /**
     * Get uploaded file from file manager
     * 
     * @param int $draftid Draft file area ID
     * @return stored_file|false File object or false if not found
     */
    private function get_uploaded_file($draftid)
    {
        global $USER;

        $fs = get_file_storage();
        $context = \context_user::instance($USER->id);

        $files = $fs->get_area_files($context->id, 'user', 'draft', $draftid, 'filename', false);

        if (!empty($files)) {
            return reset($files);
        }

        return false;
    }

    /**
     * Handle deletion preview (dry run)
     * 
     * @return array Deletion preview data
     */
    public function get_deletion_preview()
    {
        try {
            $validation = $this->deletion_service->validate_deletion_prerequisites();
            if (!$validation['valid']) {
                return [
                    'success' => false,
                    'errors' => $validation['errors'],
                    'warnings' => $validation['warnings'],
                    'preview_data' => []
                ];
            }

            $preview = $this->deletion_service->get_deletion_preview();

            return [
                'success' => true,
                'errors' => $preview['errors'],
                'warnings' => $preview['warnings'],
                'preview_data' => [
                    'users_to_delete' => $preview['users_to_delete'],
                    'delete_count' => $preview['delete_count']
                ]
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'errors' => [get_string('preview_error', 'local_gestionuser', $e->getMessage())],
                'warnings' => [],
                'preview_data' => []
            ];
        }
    }

    /**
     * Execute user deletions
     * 
     * @param bool $confirmed Whether deletion is confirmed
     * @return array Deletion result
     */
    public function execute_deletions($confirmed = false)
    {
        if (!$confirmed) {
            return [
                'success' => false,
                'errors' => [get_string('deletion_not_confirmed', 'local_gestionuser')],
                'deleted_count' => 0
            ];
        }

        try {
            $result = $this->deletion_service->process_user_deletions(false); // Not a dry run

            return [
                'success' => $result['success'],
                'errors' => $result['errors'],
                'warnings' => $result['warnings'],
                'deleted_count' => $result['deleted_count'],
                'debug_log' => $result['debug_log']
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'errors' => [get_string('deletion_execution_error', 'local_gestionuser', $e->getMessage())],
                'deleted_count' => 0
            ];
        }
    }

    /**
     * Get CSV template for download
     * 
     * @return array Template data
     */
    public function get_csv_template()
    {
        return $this->csv_service->get_csv_template();
    }

    /**
     * Generate CSV template file for download
     * 
     * @return array File generation result
     */
    public function generate_template_file()
    {
        try {
            $template = $this->csv_service->get_csv_template();

            // Create CSV content
            $csv_content = $this->generate_csv_content($template);

            // Create temporary file
            $temp_file = tempnam(sys_get_temp_dir(), 'gestionuser_template_');
            file_put_contents($temp_file, $csv_content);

            return [
                'success' => true,
                'file_path' => $temp_file,
                'filename' => 'gestionuser_template_' . date('Y-m-d') . '.csv',
                'content_type' => 'text/csv'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'errors' => [get_string('template_generation_error', 'local_gestionuser', $e->getMessage())]
            ];
        }
    }

    /**
     * Generate CSV content from template data
     * 
     * @param array $template Template data
     * @return string CSV content
     */
    private function generate_csv_content($template)
    {
        $csv_lines = [];

        // Add headers
        $csv_lines[] = implode(';', $template['headers']);

        // Add sample data
        foreach ($template['sample_data'] as $row) {
            $csv_row = [];
            foreach ($template['headers'] as $header) {
                $csv_row[] = isset($row[$header]) ? $row[$header] : '';
            }
            $csv_lines[] = implode(';', $csv_row);
        }

        return implode("\n", $csv_lines);
    }

    /**
     * Display CSV upload form
     * 
     * @return string HTML form
     */
    public function display_upload_form()
    {
        global $OUTPUT;

        $mform = new csv_upload_form();

        ob_start();
        $mform->display();
        $form_html = ob_get_clean();

        $template_data = [
            'form_html' => $form_html,
            'instructions' => get_string('csv_upload_instructions', 'local_gestionuser'),
            'template_download_url' => new \moodle_url('/local/gestionuser/csv_upload.php', ['action' => 'template'])
        ];

        return $OUTPUT->render_from_template('local_gestionuser/csv_upload', $template_data);
    }

    /**
     * Display CSV preview data
     * 
     * @param array $preview_data Preview data to display
     * @return string HTML preview
     */
    public function display_preview($preview_data)
    {
        global $OUTPUT;

        if (empty($preview_data) || empty($preview_data['preview_data'])) {
            return $OUTPUT->notification(get_string('no_preview_data', 'local_gestionuser'), \core\output\notification::NOTIFY_INFO);
        }

        $template_data = [
            'preview_data' => $preview_data['preview_data'],
            'processed_count' => $preview_data['processed_count'] ?? 0,
            'file_saved' => $preview_data['file_saved'] ?? false,
            'has_data' => !empty($preview_data['preview_data'])
        ];

        return $OUTPUT->render_from_template('local_gestionuser/csv_preview', $template_data);
    }

    /**
     * Validate current user permissions for CSV operations
     * 
     * @return array Validation result
     */
    public function validate_permissions()
    {
        global $USER;

        $errors = [];

        // Check if user is logged in
        if (!isloggedin()) {
            $errors[] = get_string('not_logged_in', 'local_gestionuser');
        }

        // Check if user is not a guest
        if (isguestuser()) {
            $errors[] = get_string('guest_not_allowed', 'local_gestionuser');
        }

        // Additional permission checks can be added here
        // For example: site admin, specific capability, etc.

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }
}