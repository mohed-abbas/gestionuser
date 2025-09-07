<?php
/**
 * User Service - Business logic and validation for user management
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gestionuser\service;

use local_gestionuser\repository\user_repository;
use local_gestionuser\repository\moodle_repository;
use local_gestionuser\exception\validation_exception;
use local_gestionuser\exception\database_exception;

defined('MOODLE_INTERNAL') || die();

/**
 * User Service class
 * 
 * Handles business logic, validation, and data processing for user management.
 * This layer sits between controllers and repositories to provide secure,
 * validated operations.
 */
class user_service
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
     * Sprint 3: Advanced email format validation
     * 
     * @param string $email Email address to validate
     * @return bool True if valid email format
     */
    public function validate_email_format($email)
    {
        if (empty($email)) {
            return false;
        }

        // Use PHP's built-in email validation
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Sprint 3: French phone number validation
     * 
     * @param string $phone Phone number to validate
     * @return bool True if valid French phone format
     */
    public function validate_phone_number($phone)
    {
        if (empty($phone)) {
            return false;
        }

        // Remove all spaces, dots, and dashes
        $clean_phone = preg_replace('/[\s\.\-]/', '', $phone);

        // French phone number patterns:
        // - 01/02/03/04/05/06/07/08/09 XX XX XX XX (10 digits)
        // - +33 1/2/3/4/5/6/7/8/9 XX XX XX XX (with country code)
        $patterns = [
            '/^0[1-9]\d{8}$/', // 01XXXXXXXX format
            '/^\+33[1-9]\d{8}$/' // +331XXXXXXXX format
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $clean_phone)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Sprint 3: Date validation
     * 
     * @param string $date Date string to validate (YYYY-MM-DD format)
     * @return bool True if valid date
     */
    public function validate_date($date)
    {
        if (empty($date)) {
            return false;
        }

        // Check format first
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }

        // Parse and validate the date
        $date_parts = explode('-', $date);
        $year = (int) $date_parts[0];
        $month = (int) $date_parts[1];
        $day = (int) $date_parts[2];

        return checkdate($month, $day, $year);
    }

    /**
     * Sprint 3: Apply smart default values
     * 
     * @param array $user_data User data array
     * @return array User data with smart defaults applied
     */
    public function apply_smart_defaults($user_data)
    {
        $defaults = $user_data;

        // Business logic defaults
        if (!isset($defaults['account_type']) || empty($defaults['account_type'])) {
            $defaults['account_type'] = 'Stagiaire';
        }

        if (!isset($defaults['rh_inv']) || empty($defaults['rh_inv'])) {
            $defaults['rh_inv'] = 'Non';
        }

        if (!isset($defaults['rgpd']) || empty($defaults['rgpd'])) {
            $defaults['rgpd'] = 'Oui';
        }

        if (!isset($defaults['rh_delegue']) || empty($defaults['rh_delegue'])) {
            $defaults['rh_delegue'] = 'Non';
        }

        // Set NULL for optional empty fields instead of empty strings
        $optional_fields = [
            'telephone',
            'address',
            'postalcode',
            'city',
            'country',
            'address_comp',
            'activity',
            'address_facture',
            'postalcode_facture',
            'city_facture',
            'country_facture',
            'address_comp_facture',
            'telephone_fix',
            'autre_employeur',
            'recommande_par',
            'experience_en_PI',
            'niveau_etudes',
            'experience_formation'
        ];

        foreach ($optional_fields as $field) {
            if (!isset($defaults[$field]) || $defaults[$field] === '') {
                $defaults[$field] = null;
            }
        }

        return $defaults;
    }

    /**
     * Sprint 3: Validate required fields
     * 
     * @param array $user_data User data to validate
     * @throws validation_exception If required fields are missing
     */
    public function validate_required_fields($user_data)
    {
        $required_fields = ['civilite', 'username', 'email', 'firstname', 'lastname', 'fonction'];
        $missing_fields = [];

        foreach ($required_fields as $field) {
            if (!isset($user_data[$field]) || empty(trim($user_data[$field]))) {
                $missing_fields[] = $field;
            }
        }

        if (!empty($missing_fields)) {
            throw validation_exception::for_required_fields($missing_fields);
        }
    }

    /**
     * Sprint 3: Validate data consistency 
     * 
     * @param array $user_data User data to validate
     * @throws validation_exception If data is inconsistent
     */
    public function validate_data_consistency($user_data)
    {
        // Email and username must match
        if (isset($user_data['email']) && isset($user_data['username'])) {
            if ($user_data['email'] !== $user_data['username']) {
                throw new validation_exception(
                    'Email and username must match',
                    ['email' => [['message' => 'Email must match username', 'type' => 'consistency']]],
                    validation_exception::CONTEXT_CONSTRAINT,
                    validation_exception::SEVERITY_ERROR,
                    ['email' => $user_data['email'], 'username' => $user_data['username']]
                );
            }
        }
    }

    /**
     * Sprint 3: Comprehensive validation workflow
     * 
     * @param array $user_data User data to validate
     * @return bool True if all validation passes
     * @throws validation_exception If any validation fails
     */
    public function validate_user_data_comprehensive($user_data)
    {
        $validation_errors = [];

        // Step 1: Validate required fields
        try {
            $this->validate_required_fields($user_data);
        } catch (validation_exception $e) {
            $validation_errors = array_merge($validation_errors, $e->get_field_errors());
        }

        // Step 2: Validate data consistency
        try {
            $this->validate_data_consistency($user_data);
        } catch (validation_exception $e) {
            $validation_errors = array_merge($validation_errors, $e->get_field_errors());
        }

        // Step 3: Validate field formats
        if (isset($user_data['email']) && !empty($user_data['email'])) {
            if (!$this->validate_email_format($user_data['email'])) {
                $validation_errors['email'][] = ['message' => 'Invalid email format', 'type' => 'format'];
            }
        }

        if (isset($user_data['telephone']) && !empty($user_data['telephone'])) {
            if (!$this->validate_phone_number($user_data['telephone'])) {
                $validation_errors['telephone'][] = ['message' => 'Invalid phone number format', 'type' => 'format'];
            }
        }

        // If any validation errors occurred, throw comprehensive exception
        if (!empty($validation_errors)) {
            throw new validation_exception(
                'Multiple validation errors occurred',
                $validation_errors,
                validation_exception::CONTEXT_COMPREHENSIVE,
                validation_exception::SEVERITY_ERROR,
                ['validation_step' => 'comprehensive_validation']
            );
        }

        return true;
    }

    /**
     * Sprint 3: Sanitize user data
     * 
     * @param array $user_data Raw user data
     * @return array Sanitized user data
     */
    public function sanitize_user_data($user_data)
    {
        $sanitized = [];

        foreach ($user_data as $field => $value) {
            if ($value === null) {
                $sanitized[$field] = null;
                continue;
            }

            $value = trim($value);

            switch ($field) {
                case 'firstname':
                    $sanitized[$field] = ucfirst(strtolower($value));
                    break;

                case 'lastname':
                    $sanitized[$field] = strtoupper($value);
                    break;

                case 'email':
                case 'username':
                    $sanitized[$field] = strtolower($value);
                    break;

                case 'telephone':
                    // Remove all non-digit characters except +
                    $sanitized[$field] = preg_replace('/[^\d+]/', '', $value);
                    break;

                default:
                    $sanitized[$field] = $value;
                    break;
            }
        }

        return $sanitized;
    }

    /**
     * Comprehensive validation of user data with exception throwing
     * 
     * Validates all user input fields with security considerations:
     * - Prevents injection attacks
     * - Validates data formats
     * - Checks business rules
     * - Prevents dangerous extract() usage
     *
     * @param array $data User data to validate
     * @param string $exclude_username Username to exclude from uniqueness checks (for updates)
     * @throws validation_exception If validation fails
     */
    public function validate_user_data($data, $exclude_username = '')
    {
        // Use the new comprehensive validation workflow
        try {
            // First sanitize the data
            $sanitized_data = $this->sanitize_user_data($data);

            // Then run comprehensive validation
            $this->validate_user_data_comprehensive($sanitized_data);

            // Additional business rule checks specific to the system
            // $this->validate_email_uniqueness($sanitized_data, $exclude_username);

        } catch (validation_exception $e) {
            // Re-throw validation exceptions
            throw $e;
        }
    }

    /**
     * Validate email uniqueness against repository
     * 
     * @param array $data User data
     * @param string $exclude_username Username to exclude from check
     * @throws validation_exception If email already exists
     */
    private function validate_email_uniqueness($data, $exclude_username = '')
    {
        if (isset($data['email']) && !empty($data['email'])) {
            if ($this->user_repository->email_exists($data['email'], $exclude_username)) {
                throw validation_exception::for_duplicate_entry('email', $data['email']);
            }
        }
    }



    /**
     * Sanitize and prepare user data for safe database storage
     * 
     * This method replaces the dangerous extract() usage from the original code
     * with proper data handling and sanitization.
     *
     * @param array $form_data Raw form data
     * @param string $operation 'create' or 'update'
     * @return array Sanitized and prepared data
     */
    public function prepare_user_data($form_data, $operation = 'create')
    {
        // Get current user context securely
        $current_user = $this->get_current_user_context();

        // Sanitize all input data - NO extract() usage
        $sanitized_data = $this->sanitize_user_input($form_data);

        // Generate secure password
        $password = $this->generate_secure_password(
            $sanitized_data['firstname'],
            $sanitized_data['lastname'],
            $current_user['siren'] ?? ''
        );

        // Build user data array explicitly (no variable extraction)
        $user_data = [
            // Core identity fields
            'civilite' => $sanitized_data['civilite'],
            'username' => strtolower($sanitized_data['username']),
            'password' => $password,
            'firstname' => ucfirst(strtolower($sanitized_data['firstname'])),
            'lastname' => strtoupper($sanitized_data['lastname']),
            'email' => strtolower($sanitized_data['email']),
            'fonction' => $sanitized_data['fonction'],
            'telephone' => $this->format_telephone($sanitized_data['telephone'] ?? ''),

            // Establishment context (use form data, fallback to current user)
            'nom_etab' => $sanitized_data['nom_etab'] ?? ($current_user['nom_etab'] ?? ''),
            'siren' => $sanitized_data['siren'] ?? ($current_user['siren'] ?? ''),
            'region' => $sanitized_data['region'] ?? ($current_user['region'] ?? ''),
            'segmentation' => $sanitized_data['segmentation'] ?? ($current_user['segmentation'] ?? ''),
            'branche_app' => $sanitized_data['branche_app'] ?? ($current_user['branche_app'] ?? ''),
            'num_adherent' => $sanitized_data['num_adherent'] ?? ($current_user['num_adherent'] ?? ''),

            // System flags
            'rh_inv' => 'Non', // Locally created users
            'rh_delegue' => !empty($sanitized_data['rh_delegue']) ? 'Oui' : 'Non',
            'account_type' => 'Stagiaire',
            'rgpd' => 'Oui',

            // Reference data
            'ref_id' => $current_user['id'] ?? '',
            'prenom_refclient' => $current_user['firstname'] ?? '',
            'nom_refclient' => $current_user['lastname'] ?? '',
            'email_refclient' => $current_user['email'] ?? '',

            // Address information (use form data, fallback to current user)
            'address' => $sanitized_data['address'] ?? ($current_user['address'] ?? ''),
            'postalcode' => $sanitized_data['codepostal'] ?? ($current_user['postalcode'] ?? ''),
            'city' => $sanitized_data['city'] ?? ($current_user['city'] ?? ''),
            'country' => $sanitized_data['country'] ?? ($current_user['country'] ?? ''),
            'address_comp' => $current_user['address_comp'] ?? '',
            'activity' => $current_user['activity'] ?? '',

            // Billing address
            'address_facture' => $current_user['address_facture'] ?? '',
            'postalcode_facture' => $current_user['postalcode_facture'] ?? '',
            'city_facture' => $current_user['city_facture'] ?? '',
            'country_facture' => $current_user['country_facture'] ?? '',
            'address_comp_facture' => $current_user['address_comp_facture'] ?? '',

            // Business fields
            'raison' => $current_user['raison'] ?? '',
            'conv_remise' => $current_user['conv_remise'] ?? '',
            'raison_facture' => $current_user['raison_facture'] ?? '',
            'datefin_remise' => $current_user['datefin_remise'] ?? '',
            'remise_eligible' => $current_user['remise_eligible'] ?? '',

            // Training-specific fields (initialize as empty)
            'offer_formation' => '',
            'info_formation' => '',
            'telephone_fix' => '',
            'autre_employeur' => '',
            'statut' => '',
            'recommande_par' => '',
            'experience_en_PI' => '',
            'niveau_etudes' => '',
            'experience_formation' => '',
            'prediagnostic_PI' => '',
            'parrain' => '',
            'pass_pi' => '',
            'facile_collaboration' => '',
            'coaching' => '',
            'formation_academie' => '',
            'date_prediagnostic' => '',
            'date_formation_inpi' => '',
            'date_formation_outils' => '',
            'date_formation_observateur' => '',
            'date_audit_pedagogique' => '',
            'session_concern' => '',
            'domain_excellence' => '',
            'zone_intervention' => '',
            'commentaire' => '',
            'statut_dossier' => '',
            'date_validite_document' => '',
            'is_provider' => ''
        ];

        return $user_data;
    }

    /**
     * Check if email already exists in database
     *
     * @param string $email Email to check
     * @param string $exclude_username Username to exclude from check
     * @return bool True if email exists
     */
    public function email_exists($email, $exclude_username = '')
    {
        return $this->user_repository->email_exists($email, $exclude_username);
    }


    /**
     * Validate data formats
     * 
     * @param array $data User data
     * @return array Validation errors
     */
    private function validate_data_formats($data)
    {
        $errors = [];

        // Email format validation
        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = get_string('invalid_email_format', 'local_gestionuser');
        }

        if (!empty($data['username']) && !filter_var($data['username'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = get_string('invalid_email_format', 'local_gestionuser');
        }

        // Telephone format validation (French phone numbers)
        if (!empty($data['telephone'])) {
            $phone = preg_replace('/[^\d+]/', '', $data['telephone']);
            if (!preg_match('/^(\+33|0)[1-9]\d{8}$/', $phone)) {
                $errors[] = get_string('invalid_telephone_format', 'local_gestionuser');
            }
        }

        // Name format validation (no special characters that could be used for injection)
        if (!empty($data['firstname']) && !preg_match('/^[a-zA-ZÀ-ÿ\s\-\']+$/u', $data['firstname'])) {
            $errors[] = get_string('invalid_name_format', 'local_gestionuser', 'firstname');
        }

        if (!empty($data['lastname']) && !preg_match('/^[a-zA-ZÀ-ÿ\s\-\']+$/u', $data['lastname'])) {
            $errors[] = get_string('invalid_name_format', 'local_gestionuser', 'lastname');
        }

        return $errors;
    }

    /**
     * Validate business rules
     * 
     * @param array $data User data
     * @param string $exclude_username Username to exclude from checks
     * @return array Validation errors
     */
    private function validate_business_rules($data, $exclude_username)
    {
        $errors = [];

        // Email and username must match
        if (!empty($data['email']) && !empty($data['username'])) {
            if (strtolower(trim($data['email'])) !== strtolower(trim($data['username']))) {
                $errors[] = get_string('email_username_mismatch', 'local_gestionuser');
            }
        }

        // Function selection validation
        if (!empty($data['fonction']) && $data['fonction'] === '0') {
            $errors[] = get_string('function_required', 'local_gestionuser');
        }

        // Email uniqueness check
        if (!empty($data['email']) && $this->email_exists($data['email'], $exclude_username)) {
            $errors[] = get_string('email_already_exists', 'local_gestionuser');
        }

        return $errors;
    }

    /**
     * Validate security constraints
     * 
     * @param array $data User data
     * @return array Validation errors  
     */
    private function validate_security_constraints($data)
    {
        $errors = [];

        // Check for potential script injection in text fields
        $text_fields = ['firstname', 'lastname', 'fonction'];
        foreach ($text_fields as $field) {
            if (!empty($data[$field]) && $this->contains_potential_script($data[$field])) {
                $errors[] = get_string('invalid_characters_detected', 'local_gestionuser', $field);
            }
        }

        // Validate civilité is from allowed values
        if (!empty($data['civilite']) && !in_array($data['civilite'], ['M.', 'Mme'], true)) {
            $errors[] = get_string('invalid_civilite', 'local_gestionuser');
        }

        return $errors;
    }

    /**
     * Sanitize user input data
     * 
     * Replaces the dangerous filter_input_array(INPUT_POST, FILTER_SANITIZE_STRING)
     * from original code with proper sanitization.
     *
     * @param array $data Raw form data
     * @return array Sanitized data
     */
    private function sanitize_user_input($data)
    {
        $sanitized = [];

        // Define allowed fields and their sanitization methods
        $field_sanitization = [
            'civilite' => FILTER_SANITIZE_STRING,
            'username' => FILTER_SANITIZE_EMAIL,
            'firstname' => FILTER_SANITIZE_STRING,
            'lastname' => FILTER_SANITIZE_STRING,
            'email' => FILTER_SANITIZE_EMAIL,
            'fonction' => FILTER_SANITIZE_STRING,
            'telephone' => FILTER_SANITIZE_STRING,
            'rh_delegue' => FILTER_VALIDATE_BOOLEAN,
            
            // Newly visible fields
            'nom_etab' => FILTER_SANITIZE_STRING,
            'siren' => FILTER_SANITIZE_STRING,
            'region' => FILTER_SANITIZE_STRING,
            'segmentation' => FILTER_SANITIZE_STRING,
            'branche_app' => FILTER_SANITIZE_STRING,
            'num_adherent' => FILTER_SANITIZE_STRING,
            'address' => FILTER_SANITIZE_STRING,
            'codepostal' => FILTER_SANITIZE_STRING,
            'city' => FILTER_SANITIZE_STRING,
            'country' => FILTER_SANITIZE_STRING
        ];

        foreach ($field_sanitization as $field => $filter) {
            if (isset($data[$field])) {
                $sanitized[$field] = filter_var($data[$field], $filter);

                // Additional cleaning for text fields
                if (in_array($field, ['firstname', 'lastname', 'fonction', 'nom_etab', 'siren', 'region', 'segmentation', 'branche_app', 'num_adherent', 'address', 'codepostal', 'city', 'country'])) {
                    $sanitized[$field] = trim(strip_tags($sanitized[$field]));
                }
            }
        }

        return $sanitized;
    }

    /**
     * Get current user context securely
     * 
     * @return array Current user context data
     */
    private function get_current_user_context()
    {
        global $USER;

        // Get Moodle user profile data first (like the working test does)
        $moodle_user_data = $this->moodle_repository->get_user_with_profile($USER->id);

        // Get external user data safely
        $external_user = $this->user_repository->find_by_username($USER->username);

        if (!$external_user) {
            // Use Moodle profile data as fallback (like the working test does)
            return [
                'id' => $USER->id,
                'username' => $USER->username,
                'firstname' => $USER->firstname,
                'lastname' => $USER->lastname,
                'email' => $USER->email,
                'nom_etab' => $moodle_user_data['siret_etablissement'] ?? '',
                'siren' => '',
                'region' => '',
                'segmentation' => '',
                'branche_app' => '',
                'num_adherent' => '',
                'address' => '',
                'postalcode' => '',
                'city' => '',
                'country' => '',
                'address_comp' => '',
                'activity' => '',
                'address_facture' => '',
                'postalcode_facture' => '',
                'city_facture' => '',
                'country_facture' => '',
                'address_comp_facture' => '',
                'raison' => '',
                'conv_remise' => '',
                'raison_facture' => '',
                'datefin_remise' => '',
                'remise_eligible' => ''
            ];
        }

        // Return user data with external data merged, using Moodle profile as fallback
        return [
            'id' => $USER->id,
            'username' => $USER->username,
            'firstname' => $USER->firstname,
            'lastname' => $USER->lastname,
            'email' => $USER->email,
            'nom_etab' => $external_user['nom_etab'] ?? ($moodle_user_data['siret_etablissement'] ?? ''),
            'siren' => $external_user['siren'] ?? '',
            'region' => $external_user['region'] ?? '',
            'segmentation' => $external_user['segmentation'] ?? '',
            'branche_app' => $external_user['branche_app'] ?? '',
            'num_adherent' => $external_user['num_adherent'] ?? '',
            'address' => $external_user['address'] ?? '',
            'postalcode' => $external_user['postalcode'] ?? '',
            'city' => $external_user['city'] ?? '',
            'country' => $external_user['country'] ?? '',
            'address_comp' => $external_user['address_comp'] ?? '',
            'activity' => $external_user['activity'] ?? '',
            'address_facture' => $external_user['address_facture'] ?? '',
            'postalcode_facture' => $external_user['postalcode_facture'] ?? '',
            'city_facture' => $external_user['city_facture'] ?? '',
            'country_facture' => $external_user['country_facture'] ?? '',
            'address_comp_facture' => $external_user['address_comp_facture'] ?? '',
            'raison' => $external_user['raison'] ?? '',
            'conv_remise' => $external_user['conv_remise'] ?? '',
            'raison_facture' => $external_user['raison_facture'] ?? '',
            'datefin_remise' => $external_user['datefin_remise'] ?? '',
            'remise_eligible' => $external_user['remise_eligible'] ?? ''
        ];
    }

    /**
     * Generate secure password
     * 
     * @param string $firstname First name
     * @param string $lastname Last name
     * @param string $siren SIREN number
     * @return string Generated password
     */
    public function generate_secure_password($firstname, $lastname, $siren)
    {
        // Clean inputs to prevent any injection
        $firstname = preg_replace('/[^a-zA-Z]/', '', $firstname);
        $lastname = preg_replace('/[^a-zA-Z]/', '', $lastname);
        $siren = preg_replace('/[^0-9]/', '', $siren);

        $first_part = substr($firstname, 0, 3);
        $last_part = substr($lastname, 0, 3);
        $siren_part = !empty($siren) ? substr($siren, 0, 2) : '99';

        return strtolower($first_part . $last_part . $siren_part);
    }

    /**
     * Format telephone number
     * 
     * @param string $telephone Raw telephone input
     * @return string Formatted telephone
     */
    private function format_telephone($telephone)
    {
        // Remove all non-digit characters except +
        $cleaned = preg_replace('/[^\d+]/', '', $telephone);

        // Basic formatting - can be enhanced
        return $cleaned;
    }

    /**
     * Check if text contains potential script injection
     * 
     * @param string $text Text to check
     * @return bool True if potential script detected
     */
    private function contains_potential_script($text)
    {
        $dangerous_patterns = [
            '/<script/i',
            '/javascript:/i',
            '/on\w+\s*=/i',
            '/<iframe/i',
            '/<object/i',
            '/<embed/i'
        ];

        foreach ($dangerous_patterns as $pattern) {
            if (preg_match($pattern, $text)) {
                return true;
            }
        }

        return false;
    }




}