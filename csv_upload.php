<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * CSV upload interface for local_gestionuser plugin.
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_gestionuser\controller\csv_controller;

global $CFG, $PAGE, $OUTPUT, $USER;

// Check login and capabilities
require_login();
require_capability('local/gestionuser:import', \context_system::instance());

// Set up page
$PAGE->set_url('/local/gestionuser/csv_upload.php');
$PAGE->set_context(\context_system::instance());
$PAGE->set_title(get_string('csv_upload_title', 'local_gestionuser'));
$PAGE->set_heading(get_string('csv_upload_title', 'local_gestionuser'));
$PAGE->navbar->add(get_string('administrationsite'));
$PAGE->navbar->add(get_string('plugins', 'admin'));
$PAGE->navbar->add(get_string('localplugins', 'admin'));
$PAGE->navbar->add(get_string('pluginname', 'local_gestionuser'), new moodle_url('/local/gestionuser/index.php'));
$PAGE->navbar->add(get_string('csv_upload_title', 'local_gestionuser'));

echo $OUTPUT->header();

try {
    // Get controller instance
    $controller = new csv_controller();
    
    // Handle different actions
    $action = optional_param('action', '', PARAM_ALPHA);

    switch ($action) {
        case 'template':
            // Generate and download template
            $template_result = $controller->generate_template_file();
            if ($template_result['success']) {
                send_file($template_result['file_path'], $template_result['filename'], null, 0, false, true, $template_result['content_type']);
                exit;
            } else {
                echo $OUTPUT->notification(get_string('template_generation_failed', 'local_gestionuser'), \core\output\notification::NOTIFY_ERROR);
            }
            break;
            
        default:
            // Handle form submission
            $result = $controller->handle_upload();
            
            if (isset($result['redirect_url'])) {
                redirect($result['redirect_url']);
            }
            
            if (!empty($result['errors'])) {
                foreach ($result['errors'] as $error) {
                    echo $OUTPUT->notification($error, \core\output\notification::NOTIFY_ERROR);
                }
            }
            
            if (!empty($result['warnings'])) {
                foreach ($result['warnings'] as $warning) {
                    echo $OUTPUT->notification($warning, \core\output\notification::NOTIFY_WARNING);
                }
            }
            
            if ($result['success'] && !empty($result['processed_data'])) {
                echo $controller->display_preview($result['processed_data']);
            }
            
            break;
    }

    // Always show the upload form unless redirecting
    if ($action !== 'template') {
        echo $controller->display_upload_form();
    }

} catch (Exception $e) {
    echo $OUTPUT->notification('Error: ' . $e->getMessage(), \core\output\notification::NOTIFY_ERROR);
    echo \html_writer::tag('p', 'An error occurred while processing the CSV upload.');
}

echo $OUTPUT->footer();