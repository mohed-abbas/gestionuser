<?php
/**
 * User management form for INPI user management system
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gestionuser\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once "$CFG->libdir/formslib.php";

/**
 * Form for adding and editing users in the INPI user management system
 */
class user_form extends \moodleform
{

    /**
     * Form definition
     */
    public function definition()
    {
        global $USER;
        $mform = $this->_form;

        // Custom data passed to form
        $customdata = $this->_customdata;
        $editmode = !empty($customdata['user']);
        $current_user_data = $customdata['current_user'];

        $functions = $customdata['functions'] ?? [];

        // Parse SIRET establishments from user profile - always use current user for options
        $siret_options = ['0' => 'Sélectionnez un établissement'];
        if (!empty($USER->profile['siret_etablissement'])) {
            $sirets = explode(',', $USER->profile['siret_etablissement']);
            foreach ($sirets as $siret) {
                $siret = trim($siret);
                if (!empty($siret)) {
                    $siret_options[$siret] = $siret;
                }
            }
        }

        // Load regions from XML data
        $region_options = $this->load_regions();

        // Personal Information Section
        $mform->addElement('header', 'personal_header', get_string('personal_information', 'local_gestionuser'));

        // Civilité (required radio buttons)
        $civilite_options = [
            'M.' => 'M.',
            'Mme' => 'Mme'
        ];
        $mform->addElement('select', 'civilite', get_string('civilite', 'local_gestionuser'), $civilite_options);
        $mform->setType('civilite', PARAM_TEXT);
        $mform->addRule('civilite', get_string('required'), 'required', null, 'client');

        // Username/Email (primary identifier)
        $mform->addElement('text', 'username', get_string('email', 'local_gestionuser'));
        $mform->setType('username', PARAM_EMAIL);
        $mform->addRule('username', get_string('required'), 'required', null, 'client');
        $mform->addRule('username', get_string('email'), 'email', null, 'client');
        if ($editmode) {
            $mform->hardFreeze('username'); // Don't allow changing username in edit mode
        }

        // First name
        $mform->addElement('text', 'firstname', get_string('firstname', 'local_gestionuser'));
        $mform->setType('firstname', PARAM_TEXT);
        $mform->addRule('firstname', get_string('required'), 'required', null, 'client');

        // Last name
        $mform->addElement('text', 'lastname', get_string('lastname', 'local_gestionuser'));
        $mform->setType('lastname', PARAM_TEXT);
        $mform->addRule('lastname', get_string('required'), 'required', null, 'client');

        // Email confirmation
        $mform->addElement('text', 'email', get_string('email_confirmation', 'local_gestionuser'));
        $mform->setType('email', PARAM_EMAIL);
        $mform->addRule('email', get_string('required'), 'required', null, 'client');
        $mform->addRule('email', get_string('email'), 'email', null, 'client');

        // Function/Role selection
        if (!empty($functions)) {
            $function_options = ['0' => get_string('select_function', 'local_gestionuser')];
            foreach ($functions as $function) {
                $function_options[$function] = $function;
            }
            $mform->addElement('select', 'fonction', get_string('fonction', 'local_gestionuser'), $function_options);
            $mform->setType('fonction', PARAM_TEXT);
            $mform->addRule('fonction', get_string('required'), 'required', null, 'client');
        }

        // Telephone
        $mform->addElement('text', 'telephone', get_string('telephone', 'local_gestionuser'));
        $mform->setType('telephone', PARAM_TEXT);
        $mform->addRule('telephone', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('telephone', 'telephone_help', 'local_gestionuser');

        // Company Information Section
        $mform->addElement('header', 'company_header', get_string('company_information', 'local_gestionuser'));

        // Establishment Name - SELECT field with SIRET options
        $mform->addElement('select', 'nom_etab', get_string('establishment_name', 'local_gestionuser'), $siret_options);
        $mform->setType('nom_etab', PARAM_TEXT);
        $mform->addRule('nom_etab', get_string('required'), 'required', null, 'client');
        // In edit mode, use target user's stored value; in create mode, leave as default selection
        if ($editmode && !empty($current_user_data['nom_etab'])) {
            $mform->setDefault('nom_etab', $current_user_data['nom_etab']);
        }

        // SIREN - Required text field
        $mform->addElement('text', 'siren', get_string('siren', 'local_gestionuser'));
        $mform->setType('siren', PARAM_TEXT);
        $mform->addRule('siren', get_string('required'), 'required', null, 'client');
        if (!empty($current_user_data['siren'])) {
            $mform->setDefault('siren', $current_user_data['siren']);
        }

        // Region - SELECT field with regions from XML
        $mform->addElement('select', 'region', get_string('region', 'local_gestionuser'), $region_options);
        $mform->setType('region', PARAM_TEXT);
        $mform->addRule('region', get_string('required'), 'required', null, 'client');
        if (!empty($current_user_data['region'])) {
            $mform->setDefault('region', $current_user_data['region']);
        }

        // Segmentation - Required text field
        $mform->addElement('text', 'segmentation', get_string('segmentation', 'local_gestionuser'));
        $mform->setType('segmentation', PARAM_TEXT);
        $mform->addRule('segmentation', get_string('required'), 'required', null, 'client');
        if (!empty($current_user_data['segmentation'])) {
            $mform->setDefault('segmentation', $current_user_data['segmentation']);
        }

        // Application Branch - Required text field
        $mform->addElement('text', 'branche_app', get_string('branche_app', 'local_gestionuser'));
        $mform->setType('branche_app', PARAM_TEXT);
        $mform->addRule('branche_app', get_string('required'), 'required', null, 'client');
        $defaultbranch = get_string('default_branche_app', 'local_gestionuser');
        if (!empty($current_user_data['branche_app'])) {
            $mform->setDefault('branche_app', $current_user_data['branche_app']);
        } else {
            $mform->setDefault('branche_app', $defaultbranch);
        }

        // Member Number - Required text field
        $mform->addElement('text', 'num_adherent', get_string('num_adherent', 'local_gestionuser'));
        $mform->setType('num_adherent', PARAM_TEXT);
        $mform->addRule('num_adherent', get_string('required'), 'required', null, 'client');
        if (!empty($current_user_data['num_adherent'])) {
            $mform->setDefault('num_adherent', $current_user_data['num_adherent']);
        }

        // Address Information Section
        $mform->addElement('header', 'address_header', get_string('address_information', 'local_gestionuser'));

        // Address - Required text field
        $mform->addElement('text', 'address', get_string('address', 'local_gestionuser'));
        $mform->setType('address', PARAM_TEXT);
        $mform->addRule('address', get_string('required'), 'required', null, 'client');
        $mform->setDefault('address', $USER->profile['contact_address'] ?? $current_user_data['address']);

        // Postal Code - Required text field
        $mform->addElement('text', 'codepostal', get_string('postalcode', 'local_gestionuser'));
        $mform->setType('codepostal', PARAM_TEXT);
        $mform->addRule('codepostal', get_string('required'), 'required', null, 'client');
        if (!empty($current_user_data['codepostal'])) {
            $mform->setDefault('codepostal', $current_user_data['codepostal']);
        }

        // City - Required text field
        $mform->addElement('text', 'city', get_string('city', 'local_gestionuser'));
        $mform->setType('city', PARAM_TEXT);
        $mform->addRule('city', get_string('required'), 'required', null, 'client');
        $mform->setDefault('city', $USER->profile['contact_city'] ?? $current_user_data['city']);

        // Country - Required text field
        $mform->addElement('text', 'country', get_string('country', 'local_gestionuser'));
        $mform->setType('country', PARAM_TEXT);
        $mform->addRule('country', get_string('required'), 'required', null, 'client');
        $mform->setDefault('country', $USER->profile['contact_country'] ?? $current_user_data['country']);

        // RH Delegue checkbox (for delegation rights)
        $mform->addElement('advcheckbox', 'rh_delegue', get_string('rh_delegue', 'local_gestionuser'));
        $mform->setType('rh_delegue', PARAM_BOOL);

        // Hidden system fields with defaults
        $mform->addElement('hidden', 'account_type', 'Stagiaire');
        $mform->setType('account_type', PARAM_TEXT);

        $mform->addElement('hidden', 'rh_inv', 'Non');
        $mform->setType('rh_inv', PARAM_TEXT);

        $mform->addElement('hidden', 'rgpd', 'Oui');
        $mform->setType('rgpd', PARAM_TEXT);

        // Action buttons
        $this->add_action_buttons(true, $editmode ? get_string('update_user', 'local_gestionuser') : get_string('add_user', 'local_gestionuser'));
    }

    /**
     * Custom validation for the form
     *
     * @param array $data array of ("fieldname"=>value) of submitted data
     * @param array $files array of uploaded files "element_name"=>tmp_file_path
     * @return array of "element_name"=>"error_description" if there are errors
     */
    public function validation($data, $files)
    {
        $errors = parent::validation($data, $files);

        // Validate that username and email match
        if (!empty($data['username']) && !empty($data['email'])) {
            if (strtolower(trim($data['username'])) !== strtolower(trim($data['email']))) {
                $errors['email'] = get_string('email_username_mismatch', 'local_gestionuser');
            }
        }

        // Validate email format more strictly
        if (!empty($data['username']) && !filter_var($data['username'], FILTER_VALIDATE_EMAIL)) {
            $errors['username'] = get_string('invalid_email_format', 'local_gestionuser');
        }

        if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = get_string('invalid_email_format', 'local_gestionuser');
        }

        // Validate function selection
        if (!empty($data['fonction']) && $data['fonction'] === '0') {
            $errors['fonction'] = get_string('function_required', 'local_gestionuser');
        }

        // Validate establishment selection
        if (!empty($data['nom_etab']) && $data['nom_etab'] === '0') {
            $errors['nom_etab'] = get_string('establishment_required', 'local_gestionuser');
        }

        // Validate region selection  
        if (!empty($data['region']) && $data['region'] === '0') {
            $errors['region'] = get_string('region_required', 'local_gestionuser');
        }

        // Validate telephone format (basic French phone number validation)
        if (!empty($data['telephone'])) {
            $phone = preg_replace('/[^0-9+]/', '', $data['telephone']);
            if (!preg_match('/^(\+33|0)[1-9](\d{8})$/', $phone)) {
                $errors['telephone'] = get_string('invalid_telephone_format', 'local_gestionuser');
            }
        }

        return $errors;
    }

    /**
     * Get submitted data with proper sanitization
     *
     * @return object|null
     */
    public function get_data()
    {
        $data = parent::get_data();

        if ($data) {
            // Sanitize and format data according to business rules
            $data->username = strtolower(trim($data->username));
            $data->email = strtolower(trim($data->email));
            $data->firstname = ucfirst(trim($data->firstname));
            $data->lastname = strtoupper(trim($data->lastname));

            // Generate password from name and SIREN (if available)
            if (!empty($data->firstname) && !empty($data->lastname)) {
                $siren_part = !empty($data->siren) ? substr($data->siren, 0, 2) : '99';
                $data->password = strtolower(
                    substr($data->firstname, 0, 3) .
                    substr($data->lastname, 0, 3) .
                    $siren_part
                );
            }

            // Set RH delegue based on checkbox
            $data->rh_delegue = !empty($data->rh_delegue) ? 'Oui' : 'Non';
        }

        return $data;
    }

    /**
     * Load regions from XML data file
     *
     * @return array Array of region options
     */
    private function load_regions()
    {
        $regions = ['0' => 'Sélectionnez une région'];

        // Path to the XML file
        $xml_file = __DIR__ . '/../../data/departements-region.xml';

        if (file_exists($xml_file)) {
            try {
                $xml = simplexml_load_file($xml_file);
                if ($xml !== false) {
                    foreach ($xml->element as $element) {
                        $region_name = trim((string) $element->region_name);
                        if (!empty($region_name)) {
                            $regions[$region_name] = $region_name;
                        }
                    }
                }
            } catch (Exception $e) {
                // If XML parsing fails, fall back to basic regions
                $regions = array_merge($regions, [
                    'Auvergne-Rhône-Alpes' => 'Auvergne-Rhône-Alpes',
                    'Bourgogne-Franche-Comté' => 'Bourgogne-Franche-Comté',
                    'Bretagne' => 'Bretagne',
                    'Centre-Val de Loire' => 'Centre-Val de Loire',
                    'Corse' => 'Corse',
                    'Grand Est' => 'Grand Est',
                    'Hauts-de-France' => 'Hauts-de-France',
                    'Île-de-France' => 'Île-de-France',
                    'Normandie' => 'Normandie',
                    'Nouvelle-Aquitaine' => 'Nouvelle-Aquitaine',
                    'Occitanie' => 'Occitanie',
                    'Pays de la Loire' => 'Pays de la Loire',
                    "Provence-Alpes-Côte d'Azur" => "Provence-Alpes-Côte d'Azur"
                ]);
            }
        } else {
            // If XML file doesn't exist, use default French regions
            $regions = array_merge($regions, [
                'Auvergne-Rhône-Alpes' => 'Auvergne-Rhône-Alpes',
                'Bourgogne-Franche-Comté' => 'Bourgogne-Franche-Comté',
                'Bretagne' => 'Bretagne',
                'Centre-Val de Loire' => 'Centre-Val de Loire',
                'Corse' => 'Corse',
                'Grand Est' => 'Grand Est',
                'Hauts-de-France' => 'Hauts-de-France',
                'Île-de-France' => 'Île-de-France',
                'Normandie' => 'Normandie',
                'Nouvelle-Aquitaine' => 'Nouvelle-Aquitaine',
                'Occitanie' => 'Occitanie',
                'Pays de la Loire' => 'Pays de la Loire',
                "Provence-Alpes-Côte d'Azur" => "Provence-Alpes-Côte d'Azur"
            ]);
        }

        return $regions;
    }
}