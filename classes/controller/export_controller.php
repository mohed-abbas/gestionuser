<?php
namespace local_gestionuser\controller;

use local_gestionuser\repository\user_repository;
use local_gestionuser\repository\moodle_repository;

defined('MOODLE_INTERNAL') || die();

/**
 * Export Controller
 * 
 * Handles CSV export functionality for user data.
 * Replaces the old CSV import system with export-only functionality.
 *
 * @package    local_gestionuser
 * @subpackage controller
 */
class export_controller
{

    /** @var user_repository External database repository */
    private $user_repository;

    /** @var moodle_repository Moodle database repository */
    private $moodle_repository;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->user_repository = new user_repository();
        $this->moodle_repository = new moodle_repository();
    }

    /**
     * Export users to CSV format
     * 
     * @param array $filters Optional filters for export
     * @return array Export result with success status and file info
     */
    public function export_users_csv($filters = [])
    {
        try {
            // Get current user's establishment data
            $current_user_data = $this->get_current_user_data();

            if (empty($current_user_data['siret_etablissement'])) {
                return [
                    'success' => false,
                    'error' => get_string('no_establishment_for_export', 'local_gestionuser')
                ];
            }

            // Get users to export
            $establishment_names = explode(',', $current_user_data['siret_etablissement']);
            $users = $this->user_repository->get_users_by_establishments(
                $establishment_names,
                $current_user_data['username']
            );

            if (empty($users)) {
                return [
                    'success' => false,
                    'error' => get_string('no_users_to_export', 'local_gestionuser')
                ];
            }

            // Apply additional filters if provided
            $filtered_users = $this->apply_export_filters($users, $filters);

            // Generate CSV content
            $csv_content = $this->generate_csv_content($filtered_users);

            // Generate filename
            $filename = $this->generate_csv_filename($current_user_data);

            return [
                'success' => true,
                'csv_content' => $csv_content,
                'filename' => $filename,
                'user_count' => count($filtered_users)
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => get_string('export_failed', 'local_gestionuser') . ': ' . $e->getMessage()
            ];
        }
    }

    /**
     * Send CSV file to browser for download
     * 
     * @param array $filters Optional filters for export
     */
    public function download_csv($filters = [])
    {
        $export_result = $this->export_users_csv($filters);

        if (!$export_result['success']) {
            // Handle error - could redirect with error message
            throw new \Exception($export_result['error']);
        }

        // Set headers for CSV download
        $this->set_csv_download_headers($export_result['filename']);

        // Output CSV content
        echo $export_result['csv_content'];
        exit;
    }

    /**
     * Display export interface
     * 
     * @return string HTML content for export interface
     */
    public function display_export_interface()
    {
        global $OUTPUT;

        $html = '';

        // Get preview data
        $preview_result = $this->get_export_preview();

        if (!$preview_result['success']) {
            $html .= $OUTPUT->notification($preview_result['error'], \core\output\notification::NOTIFY_ERROR);
            return $html;
        }

        // Display export summary
        $html .= \html_writer::tag('h3', get_string('export_users', 'local_gestionuser'));
        $html .= \html_writer::tag('p', get_string('export_description', 'local_gestionuser'));

        // Display user count
        $html .= $OUTPUT->notification(
            get_string('users_available_for_export', 'local_gestionuser', $preview_result['total_count']),
            \core\output\notification::NOTIFY_INFO
        );

        // Preview table
        if (!empty($preview_result['users'])) {
            $html .= \html_writer::tag('h4', get_string('export_preview', 'local_gestionuser'));

            $table = new \html_table();
            $table->head = array_slice($this->get_csv_headers(), 0, 6); // Show first 6 columns

            foreach ($preview_result['users'] as $user) {
                $row_data = array_slice($this->user_to_csv_row($user), 0, 6);
                $table->data[] = $row_data;
            }

            $html .= \html_writer::table($table);

            if ($preview_result['total_count'] > $preview_result['preview_count']) {
                $html .= \html_writer::tag(
                    'p',
                    get_string('showing_preview_of_total', 'local_gestionuser', [
                        'preview' => $preview_result['preview_count'],
                        'total' => $preview_result['total_count']
                    ]),
                    ['class' => 'text-muted']
                );
            }
        }

        // Export form
        $html .= \html_writer::start_tag('form', ['method' => 'get', 'action' => '']);
        $html .= \html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'download', 'value' => '1']);
        $html .= \html_writer::start_div('form-group mt-3');
        $html .= \html_writer::empty_tag('input', [
            'type' => 'submit',
            'value' => get_string('download_csv', 'local_gestionuser'),
            'class' => 'btn btn-primary'
        ]);
        $html .= \html_writer::end_div();
        $html .= \html_writer::end_tag('form');

        // Back link
        $html .= \html_writer::link(
            new \moodle_url('/local/gestionuser/index.php'),
            get_string('back_to_user_management', 'local_gestionuser'),
            ['class' => 'btn btn-secondary ml-2']
        );

        return $html;
    }

    /**
     * Get export preview data
     * 
     * @param array $filters Optional filters
     * @param int $limit Preview limit
     * @return array Preview data
     */
    public function get_export_preview($filters = [], $limit = 10)
    {
        // Get current user's establishment data
        $current_user_data = $this->get_current_user_data();

        if (empty($current_user_data['siret_etablissement'])) {
            return [
                'success' => false,
                'error' => get_string('no_establishment_for_export', 'local_gestionuser')
            ];
        }

        // Get users for preview
        $establishment_names = explode(',', $current_user_data['siret_etablissement']);
        $users = $this->user_repository->get_users_by_establishments(
            $establishment_names,
            $current_user_data['username']
        );

        // Apply filters
        $filtered_users = $this->apply_export_filters($users, $filters);

        // Limit for preview
        $preview_users = array_slice($filtered_users, 0, $limit);

        return [
            'success' => true,
            'users' => $preview_users,
            'total_count' => count($filtered_users),
            'preview_count' => count($preview_users),
            'csv_headers' => $this->get_csv_headers()
        ];
    }

    /**
     * Generate CSV content from user data
     * 
     * @param array $users User data array
     * @return string CSV content
     */
    private function generate_csv_content($users)
    {
        $csv_lines = [];

        // Add CSV headers
        $headers = $this->get_csv_headers();
        $csv_lines[] = $this->array_to_csv_line($headers);

        // Add user data
        foreach ($users as $user) {
            $user_row = $this->user_to_csv_row($user);
            $csv_lines[] = $this->array_to_csv_line($user_row);
        }

        return implode("\n", $csv_lines);
    }

    /**
     * Get CSV headers
     * 
     * @return array CSV column headers
     */
    private function get_csv_headers()
    {
        return [
            'Username',
            'Civilité',
            'Prénom',
            'Nom',
            'Email',
            'Fonction',
            'Téléphone',
            'Nom Établissement',
            'SIREN',
            'Région',
            'Segmentation',
            'Branche Applicable',
            'Numéro Adhérent',
            'RH Délegué',
            'Type de Compte',
            'Date Création'
        ];
    }

    /**
     * Convert user data to CSV row
     * 
     * @param array $user User data
     * @return array CSV row data
     */
    private function user_to_csv_row($user)
    {
        return [
            $user['username'] ?? '',
            $user['civilite'] ?? '',
            $user['firstname'] ?? '',
            $user['lastname'] ?? '',
            $user['email'] ?? '',
            $user['fonction'] ?? '',
            $user['telephone'] ?? '',
            $user['nom_etab'] ?? '',
            $user['siren'] ?? '',
            $user['region'] ?? '',
            $user['segmentation'] ?? '',
            $user['branche_app'] ?? '',
            $user['num_adherent'] ?? '',
            $user['rh_delegue'] ?? '',
            $user['account_type'] ?? '',
            date('Y-m-d H:i:s') // Current timestamp as creation date
        ];
    }

    /**
     * Convert array to CSV line
     * 
     * @param array $data Array data
     * @return string CSV line
     */
    private function array_to_csv_line($data)
    {
        $escaped_data = [];

        foreach ($data as $field) {
            // Escape double quotes and wrap in quotes if needed
            $field = str_replace('"', '""', $field);

            // Wrap in quotes if contains comma, newline, or double quote
            if (
                strpos($field, ',') !== false ||
                strpos($field, "\n") !== false ||
                strpos($field, '"') !== false
            ) {
                $field = '"' . $field . '"';
            }

            $escaped_data[] = $field;
        }

        return implode(',', $escaped_data);
    }

    /**
     * Apply filters to user list
     * 
     * @param array $users User array
     * @param array $filters Filter criteria
     * @return array Filtered users
     */
    private function apply_export_filters($users, $filters)
    {
        if (empty($filters)) {
            return $users;
        }

        $filtered_users = [];

        foreach ($users as $user) {
            $include_user = true;

            // Filter by function
            if (!empty($filters['fonction']) && $user['fonction'] !== $filters['fonction']) {
                $include_user = false;
            }

            // Filter by region
            if (!empty($filters['region']) && $user['region'] !== $filters['region']) {
                $include_user = false;
            }

            // Filter by RH delegate status
            if (isset($filters['rh_delegue']) && $user['rh_delegue'] !== $filters['rh_delegue']) {
                $include_user = false;
            }

            // Filter by establishment (partial match)
            if (
                !empty($filters['establishment']) &&
                strpos($user['nom_etab'], $filters['establishment']) === false
            ) {
                $include_user = false;
            }

            if ($include_user) {
                $filtered_users[] = $user;
            }
        }

        return $filtered_users;
    }

    /**
     * Generate CSV filename
     * 
     * @param array $current_user_data Current user data
     * @return string Filename
     */
    private function generate_csv_filename($current_user_data)
    {
        $date = date('Y-m-d_H-i-s');
        $establishment_part = '';

        if (!empty($current_user_data['siret_etablissement'])) {
            $first_establishment = explode(',', $current_user_data['siret_etablissement'])[0];
            $establishment_part = '_' . preg_replace('/[^a-zA-Z0-9]/', '', substr($first_establishment, 0, 10));
        }

        return 'users_export' . $establishment_part . '_' . $date . '.csv';
    }

    /**
     * Set HTTP headers for CSV download
     * 
     * @param string $filename Filename for download
     */
    private function set_csv_download_headers($filename)
    {
        // Clear any previous output
        if (ob_get_level()) {
            ob_clean();
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-cache, must-revalidate');
        header('Expires: 0');

        // Add BOM for proper UTF-8 handling in Excel
        echo "\xEF\xBB\xBF";
    }

    /**
     * Get current user data with external database info
     * 
     * @return array Current user data
     */
    private function get_current_user_data()
    {
        global $USER;

        return [
            // Basic Moodle fields
            'id' => $USER->id,
            'username' => $USER->username,
            'firstname' => $USER->firstname,
            'lastname' => $USER->lastname,
            'email' => $USER->email,
            
            // Company fields from $USER->profile
            'nom_etab' => $USER->profile['nom_etab'] ?? '',
            'siren' => $USER->profile['siren'] ?? '',
            'region' => $USER->profile['region'] ?? '',
            'segmentation' => $USER->profile['segmentation'] ?? '',
            'branche_app' => $USER->profile['branche_app'] ?? '',
            'num_adherent' => $USER->profile['num_adherent'] ?? '',
            
            // Address fields from $USER->profile
            'address' => $USER->profile['address'] ?? '',
            'postalcode' => $USER->profile['postalcode'] ?? '',
            'city' => $USER->profile['city'] ?? '',
            'country' => $USER->profile['country'] ?? '',
            
            // SIRET establishments (for export filtering)
            'siret_etablissement' => $USER->profile['siret_etablissement'] ?? ''
        ];
    }

    /**
     * Get available export filters
     * 
     * @return array Available filter options
     */
    public function get_available_filters()
    {
        // Get current user's users to build filter options
        $current_user_data = $this->get_current_user_data();

        if (empty($current_user_data['siret_etablissement'])) {
            return [];
        }

        $establishment_names = explode(',', $current_user_data['siret_etablissement']);
        $users = $this->user_repository->get_users_by_establishments(
            $establishment_names,
            $current_user_data['username']
        );

        // Extract unique values for filters
        $functions = [];
        $regions = [];
        $establishments = [];

        foreach ($users as $user) {
            if (!empty($user['fonction']) && !in_array($user['fonction'], $functions)) {
                $functions[] = $user['fonction'];
            }

            if (!empty($user['region']) && !in_array($user['region'], $regions)) {
                $regions[] = $user['region'];
            }

            if (!empty($user['nom_etab'])) {
                $user_establishments = explode(',', $user['nom_etab']);
                foreach ($user_establishments as $est) {
                    $est = trim($est);
                    if (!empty($est) && !in_array($est, $establishments)) {
                        $establishments[] = $est;
                    }
                }
            }
        }

        sort($functions);
        sort($regions);
        sort($establishments);

        return [
            'functions' => $functions,
            'regions' => $regions,
            'establishments' => $establishments,
            'rh_delegue_options' => [
                'Oui' => get_string('yes'),
                'Non' => get_string('no')
            ]
        ];
    }
}