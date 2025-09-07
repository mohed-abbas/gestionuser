<?php
namespace local_gestionuser\service;

use local_gestionuser\repository\user_repository;

defined('MOODLE_INTERNAL') || die();

/**
 * User Deletion Service - Handles bulk user deletion operations
 * 
 * Secure replacement for the deleteusers functionality.
 * Manages the comparison between existing users and CSV imports
 * to determine which users should be deleted.
 *
 * @package    local_gestionuser
 * @subpackage service
 */
class user_deletion_service
{

    /** @var user_repository */
    private $user_repository;

    /** @var bool Enable debug logging */
    private $debug_enabled;

    /** @var array Debug log buffer */
    private $debug_log = [];

    /**
     * Constructor
     * 
     * @param bool $debug_enabled Whether to enable debug logging
     */
    public function __construct($debug_enabled = false)
    {
        $this->user_repository = new user_repository();
        $this->debug_enabled = $debug_enabled;
    }

    /**
     * Process user deletions based on CSV import comparison
     * 
     * This method compares existing OPCO users with users from CSV import
     * and marks users for deletion if they're not in the new CSV data.
     * 
     * @param bool $dry_run Whether to perform a dry run (no actual deletions)
     * @return array Processing result
     */
    public function process_user_deletions($dry_run = true)
    {
        $result = [
            'success' => false,
            'deleted_count' => 0,
            'errors' => [],
            'warnings' => [],
            'debug_log' => [],
            'users_to_delete' => []
        ];

        try {
            $this->log_debug('Starting user deletion process');

            // Get existing OPCO users
            $existing_users = $this->get_existing_opco_users();
            $this->log_debug('Found ' . count($existing_users) . ' existing OPCO users');

            // Get users from CSV import (temporary table)
            $csv_users = $this->get_csv_import_users();
            $this->log_debug('Found ' . count($csv_users) . ' users from CSV import');

            if (empty($csv_users)) {
                $result['warnings'][] = get_string('no_csv_users_found', 'local_gestionuser');
                $result['success'] = true;
                $result['debug_log'] = $this->debug_log;
                return $result;
            }

            // Compare users and determine deletions
            $users_to_delete = $this->compare_users_for_deletion($existing_users, $csv_users);
            $result['users_to_delete'] = $users_to_delete;

            $this->log_debug('Users marked for deletion: ' . count($users_to_delete));

            // Perform deletions if not in dry run mode
            if (!$dry_run && !empty($users_to_delete)) {
                $deletion_result = $this->delete_users($users_to_delete);
                $result['deleted_count'] = $deletion_result['deleted_count'];
                $result['errors'] = array_merge($result['errors'], $deletion_result['errors']);

                // Clean up temporary table
                $this->cleanup_temp_table();
            }

            $result['success'] = true;
            $result['debug_log'] = $this->debug_log;

        } catch (\Exception $e) {
            $result['errors'][] = get_string('deletion_process_error', 'local_gestionuser', $e->getMessage());
            $this->log_debug('Error: ' . $e->getMessage());
            $result['debug_log'] = $this->debug_log;
        }

        return $result;
    }

    /**
     * Get existing OPCO users from database
     * 
     * @return array Array of existing OPCO users
     */
    private function get_existing_opco_users()
    {
        $this->log_debug('Fetching existing OPCO users');

        try {
            $users = $this->user_repository->get_opco_users();
            $this->log_debug('Successfully retrieved ' . count($users) . ' OPCO users');
            return $users;
        } catch (\Exception $e) {
            $this->log_debug('Error fetching OPCO users: ' . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Get users from CSV import temporary table
     * 
     * @return array Array of users from CSV import
     */
    private function get_csv_import_users()
    {
        $this->log_debug('Fetching users from CSV import');

        try {
            $users = $this->user_repository->get_csv_temp_users();
            $this->log_debug('Successfully retrieved ' . count($users) . ' CSV users');
            return $users;
        } catch (\Exception $e) {
            $this->log_debug('Error fetching CSV users: ' . $e->getMessage());
            // If temp table doesn't exist, return empty array
            return [];
        }
    }

    /**
     * Compare existing users with CSV users to determine deletions
     * 
     * @param array $existing_users Existing OPCO users
     * @param array $csv_users Users from CSV import
     * @return array Users marked for deletion
     */
    private function compare_users_for_deletion($existing_users, $csv_users)
    {
        $this->log_debug('Starting user comparison for deletion determination');

        $users_to_delete = [];
        $csv_emails = array_column($csv_users, 'email');
        $csv_emails = array_map('strtolower', $csv_emails);

        $found_count = 0;
        $not_found_count = 0;

        foreach ($existing_users as $existing_user) {
            $existing_email = strtolower($existing_user['email']);

            if (in_array($existing_email, $csv_emails)) {
                // User found in CSV, keep them
                $found_count++;
                $this->log_debug('User found in CSV, keeping: ' . $existing_email);
            } else {
                // User not found in CSV, mark for deletion
                $users_to_delete[] = [
                    'username' => $existing_user['username'],
                    'email' => $existing_user['email'],
                    'firstname' => $existing_user['firstname'],
                    'lastname' => $existing_user['lastname'],
                    'rh_inv' => $existing_user['rh_inv']
                ];
                $not_found_count++;
                $this->log_debug('User not found in CSV, marking for deletion: ' . $existing_email);
            }
        }

        $this->log_debug("Comparison complete - Found: $found_count, To delete: $not_found_count");

        return $users_to_delete;
    }

    /**
     * Delete marked users from database
     * 
     * @param array $users_to_delete Users to delete
     * @return array Deletion result
     */
    private function delete_users($users_to_delete)
    {
        $result = [
            'deleted_count' => 0,
            'errors' => []
        ];

        $this->log_debug('Starting user deletion process for ' . count($users_to_delete) . ' users');

        foreach ($users_to_delete as $user) {
            try {
                // Only delete OPCO users (rh_inv = 'Oui')
                if ($user['rh_inv'] === 'Oui') {
                    $success = $this->user_repository->delete_user($user['username']);

                    if ($success) {
                        $result['deleted_count']++;
                        $this->log_debug('Successfully deleted user: ' . $user['username']);
                    } else {
                        $error_msg = 'Failed to delete user: ' . $user['username'];
                        $result['errors'][] = $error_msg;
                        $this->log_debug($error_msg);
                    }
                } else {
                    $this->log_debug('Skipping deletion of non-OPCO user: ' . $user['username']);
                }
            } catch (\Exception $e) {
                $error_msg = 'Error deleting user ' . $user['username'] . ': ' . $e->getMessage();
                $result['errors'][] = $error_msg;
                $this->log_debug($error_msg);
            }
        }

        $this->log_debug('User deletion complete - Deleted: ' . $result['deleted_count']);

        return $result;
    }

    /**
     * Clean up temporary CSV import table
     * 
     * @return bool Success status
     */
    private function cleanup_temp_table()
    {
        $this->log_debug('Cleaning up temporary CSV table');

        try {
            $success = $this->user_repository->drop_csv_temp_table();
            if ($success) {
                $this->log_debug('Successfully cleaned up temporary table');
            } else {
                $this->log_debug('Failed to clean up temporary table');
            }
            return $success;
        } catch (\Exception $e) {
            $this->log_debug('Error cleaning up temporary table: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get deletion preview (dry run results)
     * 
     * @return array Preview of users that would be deleted
     */
    public function get_deletion_preview()
    {
        $result = $this->process_user_deletions(true); // Dry run

        return [
            'users_to_delete' => $result['users_to_delete'],
            'delete_count' => count($result['users_to_delete']),
            'warnings' => $result['warnings'],
            'errors' => $result['errors']
        ];
    }

    /**
     * Validate deletion prerequisites
     * 
     * @return array Validation result
     */
    public function validate_deletion_prerequisites()
    {
        $result = [
            'valid' => true,
            'errors' => [],
            'warnings' => []
        ];

        try {
            // Check if CSV temp table exists and has data
            $csv_users = $this->get_csv_import_users();
            if (empty($csv_users)) {
                $result['errors'][] = get_string('no_csv_data_for_deletion', 'local_gestionuser');
                $result['valid'] = false;
            }

            // Check if we have OPCO users to process
            $opco_users = $this->get_existing_opco_users();
            if (empty($opco_users)) {
                $result['warnings'][] = get_string('no_opco_users_found', 'local_gestionuser');
            }

        } catch (\Exception $e) {
            $result['errors'][] = get_string('validation_error', 'local_gestionuser', $e->getMessage());
            $result['valid'] = false;
        }

        return $result;
    }

    /**
     * Log debug message
     * 
     * @param string $message Debug message
     */
    private function log_debug($message)
    {
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = "[$timestamp] $message";

        $this->debug_log[] = $log_entry;

        if ($this->debug_enabled) {
            error_log("GESTIONUSER_DEBUG: $log_entry");
        }
    }

    /**
     * Get debug log
     * 
     * @return array Debug log entries
     */
    public function get_debug_log()
    {
        return $this->debug_log;
    }

    /**
     * Clear debug log
     */
    public function clear_debug_log()
    {
        $this->debug_log = [];
    }

    /**
     * Display preview interface for user deletions
     * 
     * @return string HTML content for deletion preview
     */
    public function display_preview_interface()
    {
        global $OUTPUT;

        // Get preview data
        $preview = $this->get_deletion_preview();

        if (!empty($preview['errors'])) {
            $html = $OUTPUT->notification(implode('<br>', $preview['errors']), \core\output\notification::NOTIFY_ERROR);
            return $html;
        }

        $html = '';

        // Display warnings if any
        if (!empty($preview['warnings'])) {
            $html .= $OUTPUT->notification(implode('<br>', $preview['warnings']), \core\output\notification::NOTIFY_WARNING);
        }

        // Display users to delete
        if (empty($preview['users_to_delete'])) {
            $html .= $OUTPUT->notification(get_string('no_users_to_delete', 'local_gestionuser'), \core\output\notification::NOTIFY_INFO);
            return $html;
        }

        $html .= \html_writer::tag('h3', get_string('users_to_delete', 'local_gestionuser') . ' (' . $preview['delete_count'] . ')');

        // Create table of users to delete
        $table = new \html_table();
        $table->head = [
            get_string('email', 'local_gestionuser'),
            get_string('firstname', 'local_gestionuser'),
            get_string('lastname', 'local_gestionuser'),
            get_string('status', 'local_gestionuser')
        ];

        foreach ($preview['users_to_delete'] as $user) {
            $table->data[] = [
                $user['email'],
                $user['firstname'],
                $user['lastname'],
                $user['rh_inv'] === 'Oui' ? get_string('opco_user', 'local_gestionuser') : get_string('local_user', 'local_gestionuser')
            ];
        }

        $html .= \html_writer::table($table);

        // Add confirmation form
        $html .= \html_writer::start_tag('form', ['method' => 'post', 'action' => '']);
        $html .= \html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'action', 'value' => 'execute']);
        $html .= \html_writer::start_div('form-group');
        $html .= \html_writer::tag('label', \html_writer::empty_tag('input', ['type' => 'checkbox', 'name' => 'confirm', 'value' => '1', 'required' => 'required']) . ' ' . get_string('confirm_deletion', 'local_gestionuser'));
        $html .= \html_writer::end_div();
        $html .= \html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('execute_deletion', 'local_gestionuser'), 'class' => 'btn btn-danger']);
        $html .= \html_writer::end_tag('form');

        return $html;
    }

    /**
     * Execute user deletions
     * 
     * @return array Execution result
     */
    public function execute_deletions()
    {
        return $this->process_user_deletions(false); // Not a dry run
    }
}