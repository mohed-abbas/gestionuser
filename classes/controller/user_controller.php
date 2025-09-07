<?php
namespace local_gestionuser\controller;

use local_gestionuser\repository\user_repository;
use local_gestionuser\repository\moodle_repository;
use local_gestionuser\service\user_service;
use local_gestionuser\exception\database_exception;
use local_gestionuser\exception\validation_exception;


defined('MOODLE_INTERNAL') || die();
/**
 * User Controller
 * 
 * Handles all user-related operations (CRUD).
 * Separates business logic from presentation layer.
 *
 * @package    local_gestionuser
 * @subpackage controller
 */
class user_controller
{

    /** @var user_repository External database repository */
    private $user_repository;

    /** @var moodle_repository Moodle database repository */
    private $moodle_repository;

    /** @var user_service User business logic service */
    private $user_service;

    /** @var array Available user functions */
    private $available_functions;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->user_repository = new user_repository();
        $this->moodle_repository = new moodle_repository();
        $this->user_service = new user_service();

        // Define available functions (from original code)
        $this->available_functions = [
            'Assistant-e PI',
            'Responsable PI',
            'Juriste PI',
            'Ingénieur-e',
            'Cadre innovation, R&D',
            'Cadre commercial, marketing',
            'Avocat-e',
            'Mandataire formaliste',
            'Juriste',
            'Chercheur, Enseignant'
        ];
    }

    /**
     * List users for current user's establishments with pagination
     * 
     * @param int $page Current page number (0-based)
     * @param int $perpage Number of users per page
     * @return array Template data for user listing
     */
    public function list_users($page = 0, $perpage = 10)
    {
        global $USER, $OUTPUT;

        // Get current user's establishment SIRET
        $current_user_data = $this->get_current_user_data();

        if (empty($current_user_data['siret_etablissement'])) {
            return [
                'users' => [],
                'user_count' => 0,
                'total_users' => 0,
                'error_message' => get_string('no_establishment', 'local_gestionuser'),
                'current_user' => $current_user_data,
                'pagination' => null
            ];
        }

        // Parse establishment names from SIRET
        $establishment_names = explode(',', $current_user_data['siret_etablissement']);

        // Calculate offset
        $offset = $page * $perpage;

        // Get total count of users
        $total_users = $this->user_repository->count_users_by_establishments(
            $establishment_names,
            $USER->username
        );

        // Get paginated users for these establishments
        $users = $this->user_repository->get_users_by_establishments_paginated(
            $establishment_names,
            $USER->username,
            $perpage,
            $offset
        );

        // Process users for display
        $processed_users = [];
        foreach ($users as $user) {
            $processed_users[] = $this->process_user_for_display($user);
        }

        // Calculate pagination data
        $pagination_data = $this->calculate_pagination_data($page, $perpage, $total_users);

        return [
            'users' => $processed_users,
            'user_count' => count($processed_users),
            'total_users' => $total_users,
            'current_user' => $current_user_data,
            'can_add_users' => $this->can_current_user_add_users(),
            'success_message' => $this->get_session_message(),
            'pagination' => $pagination_data
        ];
    }

    /**
     * Get user for editing
     * 
     * @param string $username Username to edit
     * @return array|false User data or false if not found/no permission
     */
    public function get_user_for_edit($username)
    {
        if (!$this->can_current_user_edit_user($username)) {
            return false;
        }

        $user = $this->user_repository->find_by_username($username);

        if (!$user) {
            return false;
        }

        return [
            'user' => $user,
            'available_functions' => $this->available_functions,
            'current_user' => $this->get_current_user_data()
        ];
    }

    /**
     * Add new user with enhanced error handling
     * 
     * @param array $form_data Form data from user input
     * @return array Result with success/error status and detailed error information
     */
    public function add_user($form_data)
    {
        try {
            // Use service layer for validation (includes email uniqueness check)
            $this->user_service->validate_user_data($form_data);

            // Prepare user data using service layer
            $user_data = $this->user_service->prepare_user_data($form_data, 'create');

            // Create user (throws DatabaseException on failure)  
            $success = $this->user_repository->create_user($user_data);

            if ($success) {
                $this->set_session_message(get_string('user_created_success', 'local_gestionuser'));
                return [
                    'success' => true,
                    'user_data' => [
                        'username' => $user_data['username'],
                        'email' => $user_data['email'],
                        'firstname' => $user_data['firstname'],
                        'lastname' => $user_data['lastname']
                    ]
                ];
            }

        } catch (validation_exception $e) {
            return [
                'success' => false,
                'error_type' => 'validation',
                'message' => $e->get_user_friendly_message(),
                'field_errors' => $e->get_formatted_field_errors(),
                'errors' => [$e->get_user_friendly_message()] // Backward compatibility
            ];

        } catch (database_exception $e) {
            return [
                'success' => false,
                'error_type' => 'database',
                'message' => $e->get_user_friendly_message(),
                'severity' => $e->get_severity(),
                'errors' => [$e->get_user_friendly_message()] // Backward compatibility
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error_type' => 'system',
                'message' => get_string('error_system_failure', 'local_gestionuser'),
                'errors' => [get_string('error_system_failure', 'local_gestionuser')]
            ];
        }

        return [
            'success' => false,
            'error_type' => 'unknown',
            'message' => get_string('error_unknown_failure', 'local_gestionuser'),
            'errors' => [get_string('error_unknown_failure', 'local_gestionuser')]
        ];
    }

    /**
     * DEBUGGING: Simple user creation method that mimics the working test
     * This bypasses prepare_user_data to isolate the issue
     */
    public function add_user_simple($form_data)
    {
        global $USER;

        // Create minimal data array like the working test
        $simple_data = [
            'civilite' => $form_data['civilite'] ?? 'M.',
            'username' => $form_data['username'],
            'password' => 'temp123', // Simple password
            'firstname' => $form_data['firstname'],
            'lastname' => $form_data['lastname'],
            'email' => $form_data['email'],
            'fonction' => $form_data['fonction'],
            'telephone' => $form_data['telephone'] ?? '',
            'nom_etab' => $form_data['nom_etab'] ?? '', // Use form data, not current user's SIRET
            'rh_inv' => 'Non',
            'rh_delegue' => !empty($form_data['rh_delegue']) ? 'Oui' : 'Non',
            'account_type' => 'Stagiaire',
            'rgpd' => 'Oui'
        ];

        try {
            $result = $this->user_repository->create_user($simple_data);

            if ($result) {
                return [
                    'success' => true,
                    'message' => 'User created successfully with simple method'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Repository create_user returned false'
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Exception in simple method: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Update existing user with enhanced error handling
     * 
     * @param string $username Username to update
     * @param array $form_data Form data from user input
     * @return array Result with success/error status and detailed error information
     */
    public function update_user($username, $form_data)
    {
        if (!$this->can_current_user_edit_user($username)) {
            return [
                'success' => false,
                'error_type' => 'permission',
                'message' => get_string('no_permission_edit', 'local_gestionuser'),
                'errors' => [get_string('no_permission_edit', 'local_gestionuser')]
            ];
        }

        try {
            // Use service layer for validation (throws ValidationException)
            $this->user_service->validate_user_data($form_data, $username);

            // Prepare user data using service layer
            $user_data = $this->user_service->prepare_user_data($form_data, 'update');

            // Update user (throws DatabaseException on failure)
            $success = $this->user_repository->update_user($username, $user_data);

            if ($success) {
                $this->set_session_message(get_string('user_updated_success', 'local_gestionuser'));
                return [
                    'success' => true,
                    'user_data' => [
                        'username' => $username,
                        'email' => $user_data['email'] ?? '',
                        'firstname' => $user_data['firstname'] ?? '',
                        'lastname' => $user_data['lastname'] ?? ''
                    ]
                ];
            }

        } catch (validation_exception $e) {
            return [
                'success' => false,
                'error_type' => 'validation',
                'message' => $e->get_user_friendly_message(),
                'field_errors' => $e->get_formatted_field_errors(),
                'errors' => [$e->get_user_friendly_message()] // Backward compatibility
            ];

        } catch (database_exception $e) {
            return [
                'success' => false,
                'error_type' => 'database',
                'message' => $e->get_user_friendly_message(),
                'severity' => $e->get_severity(),
                'errors' => [$e->get_user_friendly_message()] // Backward compatibility
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'error_type' => 'system',
                'message' => get_string('error_system_failure', 'local_gestionuser'),
                'errors' => [get_string('error_system_failure', 'local_gestionuser')]
            ];
        }

        // Fallback return (should not reach here)
        return [
            'success' => false,
            'error_type' => 'unknown',
            'message' => get_string('error_unknown_failure', 'local_gestionuser'),
            'errors' => [get_string('error_unknown_failure', 'local_gestionuser')]
        ];
    }

    /**
     * Delete user
     * 
     * @param string $username Username to delete
     * @return array Result with success/error status
     */
    public function delete_user($username)
    {
        if (!$this->can_current_user_delete_user($username)) {
            return [
                'success' => false,
                'errors' => [get_string('no_permission_delete', 'local_gestionuser')]
            ];
        }

        $success = $this->user_repository->delete_user($username);

        if ($success) {
            $this->set_session_message(get_string('user_deleted_success', 'local_gestionuser'));
            return ['success' => true];
        } else {
            return [
                'success' => false,
                'errors' => [get_string('user_delete_failed', 'local_gestionuser')]
            ];
        }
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
            'codepostal' => $USER->profile['codepostal'] ?? '',
            'city' => $USER->profile['city'] ?? '',
            'country' => $USER->profile['country'] ?? '',

            // SIRET establishments (for form select options)
            'siret_etablissement' => $USER->profile['siret_etablissement'] ?? '',

            // Additional profile fields for legacy compatibility
            'address_comp' => $USER->profile['address_comp'] ?? '',
            'activity' => $USER->profile['activity'] ?? '',
            'address_facture' => $USER->profile['address_facture'] ?? '',
            'codepostal_facture' => $USER->profile['codepostal_facture'] ?? '',
            'city_facture' => $USER->profile['city_facture'] ?? '',
            'country_facture' => $USER->profile['country_facture'] ?? '',
            'address_comp_facture' => $USER->profile['address_comp_facture'] ?? '',
            'raison' => $USER->profile['raison'] ?? '',
            'conv_remise' => $USER->profile['conv_remise'] ?? '',
            'raison_facture' => $USER->profile['raison_facture'] ?? '',
            'datefin_remise' => $USER->profile['datefin_remise'] ?? '',
            'remise_eligible' => $USER->profile['remise_eligible'] ?? ''
        ];
    }

    /**
     * Process user data for display
     * 
     * @param array $user User data from database
     * @return array Processed user data
     */
    private function process_user_for_display($user)
    {
        // Process establishment names for display
        $establishment_names = [];
        if (!empty($user['nom_etab'])) {
            $names = explode(',', $user['nom_etab']);
            foreach ($names as $index => $name) {
                $establishment_names[] = [
                    'name' => trim($name),
                    'class' => ($index % 2 == 0) ? 'establishment-even' : 'establishment-odd'
                ];
            }
        }

        return [
            'username' => $user['username'],
            'civilite' => $user['civilite'],
            'firstname' => $user['firstname'],
            'lastname' => $user['lastname'],
            'email' => $user['email'],
            'fonction' => $user['fonction'],
            'telephone' => $user['telephone'],
            'establishment_names' => $establishment_names,
            'region' => $user['region'],
            'can_edit' => $this->can_current_user_edit_user($user['username']),
            'can_delete' => $this->can_current_user_delete_user($user['username']),
            'rh_inv' => $user['rh_inv']
        ];
    }

    /**
     * Validate user form data
     * 
     * @param array $data Form data
     * @param string $exclude_username Username to exclude from email check
     * @return array Validation result
     */
    private function validate_user_data($data, $exclude_username = '')
    {
        $errors = [];

        // Required fields
        $required_fields = ['civilite', 'firstname', 'lastname', 'email', 'username', 'fonction'];

        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                $errors[] = get_string('field_required', 'local_gestionuser', $field);
            }
        }

        // Email validation
        if (!empty($data['email']) && !$this->user_service->validate_email_format($data['email'])) {
            $errors[] = get_string('invalid_email', 'local_gestionuser');
        }

        // Email and username must match
        if (!empty($data['email']) && !empty($data['username']) && $data['email'] !== $data['username']) {
            $errors[] = get_string('email_username_mismatch', 'local_gestionuser');
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    /**
     * Prepare user data for database save
     * 
     * @param array $form_data Form data
     * @param string $operation 'create' or 'update'
     * @return array Prepared data
     */
    private function prepare_user_data_for_save($form_data, $operation)
    {
        $current_user = $this->get_current_user_data();

        // Generate password from name and SIREN (as in original code)
        $password = $this->user_service->generate_secure_password(
            $form_data['firstname'],
            $form_data['lastname'],
            $current_user['siren'] ?? ''
        );

        return [
            'civilite' => $form_data['civilite'],
            'username' => strtolower($form_data['username']),
            'password' => $password,
            'firstname' => $form_data['firstname'],
            'lastname' => $form_data['lastname'],
            'email' => strtolower($form_data['email']),
            'fonction' => $form_data['fonction'],
            'telephone' => $form_data['telephone'] ?? '',
            'nom_etab' => $form_data['nom_etab'] ?? $current_user['nom_etab'],
            'siren' => $form_data['siren'] ?? $current_user['siren'],
            'region' => $form_data['region'] ?? $current_user['region'],
            'segmentation' => $form_data['segmentation'] ?? $current_user['segmentation'],
            'branche_app' => $form_data['branche_app'] ?? $current_user['branche_app'],
            'num_adherent' => $form_data['num_adherent'] ?? $current_user['num_adherent'],
            'rh_inv' => 'Non',
            'rh_delegue' => isset($form_data['rh_delegue']) ? 'Oui' : 'Non',
            'account_type' => 'Stagiaire',
            'rgpd' => 'Oui',
            'ref_id' => $current_user['id'],
            // Use form data or current user data as fallback
            'address' => $form_data['address'] ?? $current_user['address'],
            'codepostal' => $form_data['codepostal'] ?? $current_user['codepostal'],
            'city' => $form_data['city'] ?? $current_user['city'],
            'country' => $form_data['country'] ?? $current_user['country'],
            'address_comp' => $current_user['address_comp'] ?? '',
            'activity' => $current_user['activity'] ?? '',
            'address_facture' => $current_user['address_facture'] ?? '',
            'codepostal_facture' => $current_user['codepostal_facture'] ?? '',
            'city_facture' => $current_user['city_facture'] ?? '',
            'country_facture' => $current_user['country_facture'] ?? '',
            'address_comp_facture' => $current_user['address_comp_facture'] ?? '',
            'raison' => $current_user['raison'] ?? '',
            'prenom_refclient' => $current_user['firstname'],
            'nom_refclient' => $current_user['lastname'],
            'email_refclient' => $current_user['email'],
            'conv_remise' => $current_user['conv_remise'] ?? '',
            'raison_facture' => $current_user['raison_facture'] ?? '',
            'datefin_remise' => $current_user['datefin_remise'] ?? '',
            'remise_eligible' => $current_user['remise_eligible'] ?? ''
        ];
    }

    /**
     * Check if current user can add users
     * 
     * @return bool
     */
    private function can_current_user_add_users()
    {
        // Basic permission check - can be enhanced
        return isloggedin() && !isguestuser();
    }

    /**
     * Check if current user can edit specific user
     * 
     * @param string $username Username to check
     * @return bool
     */
    private function can_current_user_edit_user($username)
    {
        $user = $this->user_repository->find_by_username($username);

        // Cannot edit OPCO users
        if ($user && $user['rh_inv'] === 'Oui') {
            return false;
        }

        return $this->can_current_user_add_users();
    }

    /**
     * Check if current user can delete specific user
     * 
     * @param string $username Username to check
     * @return bool
     */
    private function can_current_user_delete_user($username)
    {
        return $this->can_current_user_edit_user($username);
    }

    /**
     * Get available functions for forms
     * 
     * @return array Available functions
     */
    public function get_available_functions()
    {
        return $this->available_functions;
    }

    /**
     * Get current user context data (public method)
     * 
     * @return array Current user data
     */
    public function get_current_user_context()
    {
        return $this->get_current_user_data();
    }

    /**
     * Set session message
     * 
     * @param string $message Message to set
     */
    private function set_session_message($message)
    {
        $_SESSION['gestionuser_message'] = $message;
    }

    /**
     * Get and clear session message
     * 
     * @return string|null Session message
     */
    private function get_session_message()
    {
        if (isset($_SESSION['gestionuser_message'])) {
            $message = $_SESSION['gestionuser_message'];
            unset($_SESSION['gestionuser_message']);
            return $message;
        }
        return null;
    }

    /**
     * Render add user form
     * 
     * @return string HTML form
     */
    public function add_user_form()
    {
        global $OUTPUT, $USER;

        // For CREATE mode: Use current user's profile as defaults (except nom_etab which should be blank)
        $current_user_data = [
            'nom_etab' => '', // Leave blank - user must select from SIRET options
            'siren' => $USER->profile['siren'] ?? '',
            'region' => $USER->profile['region'] ?? '',
            'segmentation' => $USER->profile['segmentation'] ?? '',
            'branche_app' => $USER->profile['branche_app'] ?? '',
            'num_adherent' => $USER->profile['num_adherent'] ?? '',
            'address' => $USER->profile['address'] ?? '',
            'codepostal' => $USER->profile['codepostal'] ?? '',
            'city' => $USER->profile['city'] ?? '',
            'country' => $USER->profile['country'] ?? ''
        ];

        $customdata = [
            'functions' => $this->available_functions,
            'current_user' => $current_user_data
        ];

        $actionurl = new \moodle_url('/local/gestionuser/index.php', ['action' => 'submit_add']);

        $mform = new \local_gestionuser\form\user_form($actionurl, $customdata);

        ob_start();
        $mform->display();
        $form_html = ob_get_clean();

        $template_data = [
            'moodle_form_html' => $form_html,
            'current_user_info' => [
                'firstname' => $USER->firstname,
                'lastname' => $USER->lastname,
                'establishment_name' => $current_user_data['nom_etab']
            ],
            'available_functions' => [
                'functions' => $this->available_functions
            ],
            'show_instructions' => true
        ];

        return $OUTPUT->render_from_template('local_gestionuser/user_form', $template_data);
    }

    /**
     * Render edit user form
     * 
     * @param string $username Username to edit
     * @return string HTML form
     */
    public function edit_user_form($username)
    {
        global $OUTPUT, $USER;

        $user_data = $this->get_user_for_edit($username);

        if (!$user_data) {
            return $OUTPUT->notification(get_string('user_not_found', 'local_gestionuser'), \core\output\notification::NOTIFY_ERROR);
        }

        // For EDIT mode: Use target user's data as defaults, fallback to current user profile
        $target_user = $user_data['user']; // This is the user being edited
        $current_user_data = [
            'nom_etab' => $target_user['nom_etab'] ?? ($USER->profile['nom_etab'] ?? ''),
            'siren' => $target_user['siren'] ?? ($USER->profile['siren'] ?? ''),
            'region' => $target_user['region'] ?? ($USER->profile['region'] ?? ''),
            'segmentation' => $target_user['segmentation'] ?? ($USER->profile['segmentation'] ?? ''),
            'branche_app' => $target_user['branche_app'] ?? ($USER->profile['branche_app'] ?? ''),
            'num_adherent' => $target_user['num_adherent'] ?? ($USER->profile['num_adherent'] ?? ''),
            'address' => $target_user['address'] ?? ($USER->profile['address'] ?? ''),
            'codepostal' => $target_user['codepostal'] ?? ($USER->profile['codepostal'] ?? ''),
            'city' => $target_user['city'] ?? ($USER->profile['city'] ?? ''),
            'country' => $target_user['country'] ?? ($USER->profile['country'] ?? '')
        ];

        $customdata = [
            'user' => $user_data['user'],
            'functions' => $this->available_functions,
            'current_user' => $current_user_data
        ];

        $actionurl = new \moodle_url('/local/gestionuser/index.php', ['action' => 'submit_edit', 'username' => $username]);

        $mform = new \local_gestionuser\form\user_form($actionurl, $customdata);

        // Set form data for editing
        $mform->set_data($user_data['user']);

        ob_start();
        $mform->display();
        $form_html = ob_get_clean();

        $template_data = [
            'moodle_form_html' => $form_html,
            'edit_mode' => true,
            'current_user_info' => [
                'firstname' => $USER->firstname,
                'lastname' => $USER->lastname,
                'establishment_name' => $current_user_data['nom_etab']
            ],
            'available_functions' => [
                'functions' => $this->available_functions
            ],
            'show_instructions' => true
        ];

        return $OUTPUT->render_from_template('local_gestionuser/user_form', $template_data);
    }

    /**
     * Handle form submission
     * 
     * @param string $action Action type (submit_add or submit_edit)
     * @param string $username Username for edit operations
     * @return array Result with success/error status and message
     */
    public function handle_form_submission($action, $username = '')
    {
        global $USER;
        
        // Determine if this is edit mode
        $is_edit_mode = ($action === 'submit_edit' && !empty($username));
        
        if ($is_edit_mode) {
            // For EDIT mode: Get target user data and use as defaults
            $user_data = $this->get_user_for_edit($username);
            if ($user_data) {
                $target_user = $user_data['user'];
                $current_user_data = [
                    'nom_etab' => $target_user['nom_etab'] ?? ($USER->profile['nom_etab'] ?? ''),
                    'siren' => $target_user['siren'] ?? ($USER->profile['siren'] ?? ''),
                    'region' => $target_user['region'] ?? ($USER->profile['region'] ?? ''),
                    'segmentation' => $target_user['segmentation'] ?? ($USER->profile['segmentation'] ?? ''),
                    'branche_app' => $target_user['branche_app'] ?? ($USER->profile['branche_app'] ?? ''),
                    'num_adherent' => $target_user['num_adherent'] ?? ($USER->profile['num_adherent'] ?? ''),
                    'address' => $target_user['address'] ?? ($USER->profile['address'] ?? ''),
                    'codepostal' => $target_user['codepostal'] ?? ($USER->profile['codepostal'] ?? ''),
                    'city' => $target_user['city'] ?? ($USER->profile['city'] ?? ''),
                    'country' => $target_user['country'] ?? ($USER->profile['country'] ?? '')
                ];
            } else {
                // Fallback if user not found
                $current_user_data = [
                    'nom_etab' => '', 'siren' => '', 'region' => '', 'segmentation' => '',
                    'branche_app' => '', 'num_adherent' => '', 'address' => '', 
                    'codepostal' => '', 'city' => '', 'country' => ''
                ];
            }
        } else {
            // For CREATE mode: Use current user's profile as defaults (except nom_etab which should be blank)
            $current_user_data = [
                'nom_etab' => '', // Leave blank - user must select from SIRET options
                'siren' => $USER->profile['siren'] ?? '',
                'region' => $USER->profile['region'] ?? '',
                'segmentation' => $USER->profile['segmentation'] ?? '',
                'branche_app' => $USER->profile['branche_app'] ?? '',
                'num_adherent' => $USER->profile['num_adherent'] ?? '',
                'address' => $USER->profile['address'] ?? '',
                'codepostal' => $USER->profile['codepostal'] ?? '',
                'city' => $USER->profile['city'] ?? '',
                'country' => $USER->profile['country'] ?? ''
            ];
        }

        $customdata = [
            'functions' => $this->available_functions,
            'current_user' => $current_user_data
        ];

        if ($is_edit_mode && isset($user_data)) {
            $customdata['user'] = $user_data['user'];
        }

        $actionurl = new \moodle_url('/local/gestionuser/index.php', [
            'action' => $action,
            'username' => $username
        ]);

        $mform = new \local_gestionuser\form\user_form($actionurl, $customdata);

        if ($mform->is_cancelled()) {
            return [
                'success' => true,
                'message' => get_string('cancelled'),
                'redirect' => true
            ];
        }

        if ($form_data = $mform->get_data()) {
            // Convert form data to array
            $data_array = (array) $form_data;

            if ($action === 'submit_add') {
                return $this->add_user($data_array);
            } elseif ($action === 'submit_edit' && !empty($username)) {
                return $this->update_user($username, $data_array);
            }
        }

        return [
            'success' => false,
            'message' => get_string('invalid_action', 'local_gestionuser')
        ];
    }

    /**
     * Handle add user form display and submission in one method
     * 
     * @return array Result with form_submitted, success, message, and form_html
     */
    public function handle_add_form_display_and_submission()
    {
        global $OUTPUT, $USER;

        // For CREATE mode: Use current user's profile as defaults (except nom_etab which should be blank)
        $current_user_data = [
            'nom_etab' => '', // Leave blank - user must select from SIRET options
            'siren' => $USER->profile['siren'] ?? '',
            'region' => $USER->profile['region'] ?? '',
            'segmentation' => $USER->profile['segmentation'] ?? '',
            'branche_app' => $USER->profile['branche_app'] ?? '',
            'num_adherent' => $USER->profile['num_adherent'] ?? '',
            'address' => $USER->profile['address'] ?? '',
            'codepostal' => $USER->profile['codepostal'] ?? '',
            'city' => $USER->profile['city'] ?? '',
            'country' => $USER->profile['country'] ?? ''
        ];

        $customdata = [
            'functions' => $this->available_functions,
            'current_user' => $current_user_data
        ];

        $actionurl = new \moodle_url('/local/gestionuser/index.php', ['action' => 'add']);
        $mform = new \local_gestionuser\form\user_form($actionurl, $customdata);

        // Check if form was cancelled
        if ($mform->is_cancelled()) {
            return [
                'form_submitted' => true,
                'success' => true,
                'message' => get_string('cancelled'),
                'form_html' => ''
            ];
        }

        // Check if form was submitted with data
        if ($form_data = $mform->get_data()) {
            // Convert form data to array
            $data_array = (array) $form_data;

            // Process the user creation
            $result = $this->add_user($data_array);

            if ($result['success']) {
                return [
                    'form_submitted' => true,
                    'success' => true,
                    'message' => get_string('user_created_success', 'local_gestionuser'),
                    'form_html' => ''
                ];
            } else {
                // Form submission failed, redisplay form with errors
                ob_start();
                if (isset($result['field_errors'])) {
                    foreach ($result['field_errors'] as $field => $error) {
                        echo $OUTPUT->notification($error, \core\output\notification::NOTIFY_ERROR);
                    }
                }
                if (isset($result['message'])) {
                    echo $OUTPUT->notification($result['message'], \core\output\notification::NOTIFY_ERROR);
                }
                $mform->display();
                $form_html = ob_get_clean();

                $template_data = [
                    'moodle_form_html' => $form_html,
                    'current_user_info' => [
                        'firstname' => $USER->firstname,
                        'lastname' => $USER->lastname,
                        'establishment_name' => $current_user_data['nom_etab']
                    ],
                    'available_functions' => [
                        'functions' => $this->available_functions
                    ],
                    'show_instructions' => true
                ];

                return [
                    'form_submitted' => true,
                    'success' => false,
                    'message' => $result['message'] ?? 'Form validation failed',
                    'form_html' => $OUTPUT->render_from_template('local_gestionuser/user_form', $template_data)
                ];
            }
        }

        // Form not submitted, just display it
        ob_start();
        $mform->display();
        $form_html = ob_get_clean();

        $template_data = [
            'moodle_form_html' => $form_html,
            'current_user_info' => [
                'firstname' => $USER->firstname,
                'lastname' => $USER->lastname,
                'establishment_name' => $current_user_data['nom_etab']
            ],
            'available_functions' => [
                'functions' => $this->available_functions
            ],
            'show_instructions' => true
        ];

        return [
            'form_submitted' => false,
            'success' => false,
            'message' => '',
            'form_html' => $OUTPUT->render_from_template('local_gestionuser/user_form', $template_data)
        ];
    }

    /**
     * Handle edit user form display and submission in one method
     * 
     * @param string $username Username to edit
     * @return array Result with form_submitted, success, message, and form_html
     */
    public function handle_edit_form_display_and_submission($username)
    {
        global $OUTPUT, $USER;

        $user_data = $this->get_user_for_edit($username);

        if (!$user_data) {
            return [
                'form_submitted' => false,
                'success' => false,
                'message' => 'User not found',
                'form_html' => $OUTPUT->notification(get_string('user_not_found', 'local_gestionuser'), \core\output\notification::NOTIFY_ERROR)
            ];
        }

        // For EDIT mode: Use target user's data as defaults, fallback to current user profile
        $target_user = $user_data['user']; // This is the user being edited
        $current_user_data = [
            'nom_etab' => $target_user['nom_etab'] ?? ($USER->profile['nom_etab'] ?? ''),
            'siren' => $target_user['siren'] ?? ($USER->profile['siren'] ?? ''),
            'region' => $target_user['region'] ?? ($USER->profile['region'] ?? ''),
            'segmentation' => $target_user['segmentation'] ?? ($USER->profile['segmentation'] ?? ''),
            'branche_app' => $target_user['branche_app'] ?? ($USER->profile['branche_app'] ?? ''),
            'num_adherent' => $target_user['num_adherent'] ?? ($USER->profile['num_adherent'] ?? ''),
            'address' => $target_user['address'] ?? ($USER->profile['address'] ?? ''),
            'codepostal' => $target_user['codepostal'] ?? ($USER->profile['codepostal'] ?? ''),
            'city' => $target_user['city'] ?? ($USER->profile['city'] ?? ''),
            'country' => $target_user['country'] ?? ($USER->profile['country'] ?? '')
        ];

        $customdata = [
            'user' => $user_data['user'],
            'functions' => $this->available_functions,
            'current_user' => $current_user_data
        ];

        $actionurl = new \moodle_url('/local/gestionuser/index.php', ['action' => 'edit', 'username' => $username]);
        $mform = new \local_gestionuser\form\user_form($actionurl, $customdata);

        // Set form data for editing
        $mform->set_data($user_data['user']);

        // Check if form was cancelled
        if ($mform->is_cancelled()) {
            return [
                'form_submitted' => true,
                'success' => true,
                'message' => get_string('cancelled'),
                'form_html' => ''
            ];
        }

        // Check if form was submitted with data
        if ($form_data = $mform->get_data()) {
            // Convert form data to array
            $data_array = (array) $form_data;

            // Process the user update
            $result = $this->update_user($username, $data_array);

            if ($result['success']) {
                return [
                    'form_submitted' => true,
                    'success' => true,
                    'message' => get_string('user_updated_success', 'local_gestionuser'),
                    'form_html' => ''
                ];
            } else {
                // Form submission failed, redisplay form with errors
                ob_start();
                if (isset($result['field_errors'])) {
                    foreach ($result['field_errors'] as $field => $error) {
                        echo $OUTPUT->notification($error, \core\output\notification::NOTIFY_ERROR);
                    }
                }
                if (isset($result['message'])) {
                    echo $OUTPUT->notification($result['message'], \core\output\notification::NOTIFY_ERROR);
                }
                $mform->display();
                $form_html = ob_get_clean();

                $template_data = [
                    'moodle_form_html' => $form_html,
                    'edit_mode' => true,
                    'current_user_info' => [
                        'firstname' => $USER->firstname,
                        'lastname' => $USER->lastname,
                        'establishment_name' => $current_user_data['nom_etab']
                    ],
                    'available_functions' => [
                        'functions' => $this->available_functions
                    ],
                    'show_instructions' => true
                ];

                return [
                    'form_submitted' => true,
                    'success' => false,
                    'message' => $result['message'] ?? 'Form validation failed',
                    'form_html' => $OUTPUT->render_from_template('local_gestionuser/user_form', $template_data)
                ];
            }
        }

        // Form not submitted, just display it
        ob_start();
        $mform->display();
        $form_html = ob_get_clean();

        $template_data = [
            'moodle_form_html' => $form_html,
            'edit_mode' => true,
            'current_user_info' => [
                'firstname' => $USER->firstname,
                'lastname' => $USER->lastname,
                'establishment_name' => $current_user_data['nom_etab']
            ],
            'available_functions' => [
                'functions' => $this->available_functions
            ],
            'show_instructions' => true
        ];

        return [
            'form_submitted' => false,
            'success' => false,
            'message' => '',
            'form_html' => $OUTPUT->render_from_template('local_gestionuser/user_form', $template_data)
        ];
    }

    /**
     * Calculate pagination data for template
     * 
     * @param int $current_page Current page (0-based)
     * @param int $perpage Items per page
     * @param int $total_items Total items
     * @return array|null Pagination data or null if not needed
     */
    private function calculate_pagination_data($current_page, $perpage, $total_items)
    {
        if ($total_items <= $perpage) {
            return null; // No pagination needed
        }

        $total_pages = ceil($total_items / $perpage);
        $current_page_1based = $current_page + 1; // Convert to 1-based for display

        // Generate page links
        $pages = [];
        $base_url = new \moodle_url('/local/gestionuser/index.php');

        // Show up to 5 pages around current page
        $start_page = max(1, $current_page_1based - 2);
        $end_page = min($total_pages, $current_page_1based + 2);

        for ($i = $start_page; $i <= $end_page; $i++) {
            $pages[] = [
                'page' => $i,
                'url' => new \moodle_url($base_url, ['page' => $i - 1]), // Convert back to 0-based
                'current' => ($i == $current_page_1based)
            ];
        }

        return [
            'current_page' => $current_page_1based,
            'total_pages' => $total_pages,
            'total_items' => $total_items,
            'per_page' => $perpage,
            'has_previous' => $current_page > 0,
            'has_next' => $current_page < ($total_pages - 1),
            'previous_url' => $current_page > 0 ? new \moodle_url($base_url, ['page' => $current_page - 1]) : null,
            'next_url' => $current_page < ($total_pages - 1) ? new \moodle_url($base_url, ['page' => $current_page + 1]) : null,
            'first_url' => new \moodle_url($base_url, ['page' => 0]),
            'last_url' => new \moodle_url($base_url, ['page' => $total_pages - 1]),
            'pages' => $pages,
            'show_first' => $start_page > 1,
            'show_last' => $end_page < $total_pages,
            'start_item' => ($current_page * $perpage) + 1,
            'end_item' => min(($current_page + 1) * $perpage, $total_items)
        ];
    }

    /**
     * Render main interface with tabs and user list
     * 
     * @param int $page Current page number (0-based)
     * @return string HTML interface
     */
    public function render_main_interface($page = 0)
    {
        global $OUTPUT, $PAGE;

        $user_list_data = $this->list_users($page);

        // Add navigation tabs
        $tabs = [
            [
                'name' => get_string('user_list', 'local_gestionuser'),
                'url' => $PAGE->url,
                'active' => true
            ]
        ];

        if (has_capability('local/gestionuser:export', \context_system::instance())) {
            $tabs[] = [
                'name' => get_string('export', 'local_gestionuser'),
                'url' => new \moodle_url('/local/gestionuser/export.php'),
                'active' => false
            ];
        }

        if (has_capability('local/gestionuser:import', \context_system::instance())) {
            $tabs[] = [
                'name' => get_string('import', 'local_gestionuser'),
                'url' => new \moodle_url('/local/gestionuser/csv_upload.php'),
                'active' => false
            ];
        }

        $template_data = array_merge($user_list_data, [
            'tabs' => $tabs,
            'can_manage' => has_capability('local/gestionuser:manage', \context_system::instance()),
            'add_user_url' => new \moodle_url('/local/gestionuser/index.php', ['action' => 'add'])
        ]);

        return $OUTPUT->render_from_template('local_gestionuser/user_list', $template_data);
    }
}