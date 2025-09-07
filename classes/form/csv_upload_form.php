<?php
namespace local_gestionuser\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/formslib.php');

/**
 * Secure CSV Upload Form
 * 
 * Replaces the insecure uploadcsvfile functionality with proper validation
 * and security measures.
 *
 * @package    local_gestionuser
 * @subpackage form
 */
class csv_upload_form extends \moodleform
{

    /**
     * Form definition
     */
    public function definition()
    {
        $mform = $this->_form;

        // Header
        $mform->addElement('header', 'upload_header', get_string('csv_upload_header', 'local_gestionuser'));

        // Instructions
        $mform->addElement('static', 'instructions', '', get_string('csv_upload_instructions', 'local_gestionuser'));

        // File picker for CSV files only
        $mform->addElement('filepicker', 'csvfile', get_string('csv_file', 'local_gestionuser'), null, [
            'maxbytes' => 10 * 1024 * 1024, // 10MB max
            'accepted_types' => ['.csv'],
            'return_types' => FILE_INTERNAL
        ]);
        $mform->addRule('csvfile', get_string('required'), 'required', null, 'client');
        $mform->addHelpButton('csvfile', 'csv_file', 'local_gestionuser');

        // Overwrite existing file option
        $mform->addElement(
            'advcheckbox',
            'overwrite',
            get_string('overwrite_existing', 'local_gestionuser'),
            get_string('overwrite_existing_help', 'local_gestionuser')
        );

        // Preview mode option
        $mform->addElement(
            'advcheckbox',
            'preview_mode',
            get_string('preview_mode', 'local_gestionuser'),
            get_string('preview_mode_help', 'local_gestionuser')
        );
        $mform->setDefault('preview_mode', 1);

        // Submit buttons
        $this->add_action_buttons(true, get_string('upload_csv', 'local_gestionuser'));
    }

    /**
     * Form validation
     * 
     * @param array $data Form data
     * @param array $files Uploaded files
     * @return array Validation errors
     */
    public function validation($data, $files)
    {
        $errors = parent::validation($data, $files);

        // Validate file if uploaded
        if (!empty($data['csvfile'])) {
            $file_info = $this->get_file_info($data['csvfile']);

            if ($file_info) {
                // Check file size
                if ($file_info->get_filesize() > 10 * 1024 * 1024) {
                    $errors['csvfile'] = get_string('file_too_large', 'local_gestionuser');
                }

                // Check file extension
                $filename = $file_info->get_filename();
                if (!preg_match('/\.csv$/i', $filename)) {
                    $errors['csvfile'] = get_string('invalid_file_type', 'local_gestionuser');
                }

                // Validate filename characters (security)
                if (preg_match('/[^a-zA-Z0-9._-]/', pathinfo($filename, PATHINFO_FILENAME))) {
                    $errors['csvfile'] = get_string('invalid_filename_chars', 'local_gestionuser');
                }
            }
        }

        return $errors;
    }

    /**
     * Get file info for uploaded file
     * 
     * @param int $draftid Draft file area ID
     * @return stored_file|false File object or false if not found
     */
    private function get_file_info($draftid)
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
}