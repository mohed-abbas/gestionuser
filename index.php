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
 * Main user management interface for local_gestionuser plugin.
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_gestionuser\controller\user_controller;

global $CFG, $PAGE, $OUTPUT, $USER, $DB;

// Check login and capabilities
require_login();
require_capability('local/gestionuser:view', \context_system::instance());

// Set up page
$PAGE->set_url('/local/gestionuser/index.php');
$PAGE->set_context(\context_system::instance());
$PAGE->set_title(get_string('pluginname', 'local_gestionuser'));
$PAGE->set_heading(get_string('pluginname', 'local_gestionuser'));
$PAGE->navbar->add(get_string('administrationsite'));
$PAGE->navbar->add(get_string('plugins', 'admin'));
$PAGE->navbar->add(get_string('localplugins', 'admin'));
$PAGE->navbar->add(get_string('pluginname', 'local_gestionuser'));

// Include required JavaScript and CSS for enhanced UI
$PAGE->requires->css('/local/gestionuser/styles.css');

echo $OUTPUT->header();

try {
    // Get controller instance
    $controller = new user_controller();

    // Handle different actions
    $action = optional_param('action', '', PARAM_ALPHA);
    $username = optional_param('username', '', PARAM_TEXT);
    $page = optional_param('page', 0, PARAM_INT);

    switch ($action) {
        case 'add':
            if (has_capability('local/gestionuser:manage', \context_system::instance())) {
                // Check if form was submitted (Moodle form submission)
                $result = $controller->handle_add_form_display_and_submission();
                if ($result['form_submitted']) {
                    if ($result['success']) {
                        redirect($PAGE->url, $result['message'], 3, \core\output\notification::NOTIFY_SUCCESS);
                    } else {
                        // Form will be redisplayed with errors
                        echo $result['form_html'];
                    }
                } else {
                    // Just display the form
                    echo $result['form_html'];
                }
            } else {
                throw new moodle_exception('nopermissions', 'error', '', 'add user');
            }
            break;

        case 'edit':
            if (has_capability('local/gestionuser:manage', \context_system::instance()) && !empty($username)) {
                // Check if form was submitted (Moodle form submission)
                $result = $controller->handle_edit_form_display_and_submission($username);
                if ($result['form_submitted']) {
                    if ($result['success']) {
                        redirect($PAGE->url, $result['message'], 3, \core\output\notification::NOTIFY_SUCCESS);
                    } else {
                        // Form will be redisplayed with errors
                        echo $result['form_html'];
                    }
                } else {
                    // Just display the form
                    echo $result['form_html'];
                }
            } else {
                throw new moodle_exception('nopermissions', 'error', '', 'edit user');
            }
            break;

        case 'del':
            if (has_capability('local/gestionuser:manage', \context_system::instance()) && !empty($username)) {
                $result = $controller->delete_user($username);
                if ($result['success']) {
                    redirect($PAGE->url, $result['message'], 3, \core\output\notification::NOTIFY_SUCCESS);
                } else {
                    echo $OUTPUT->notification($result['message'], \core\output\notification::NOTIFY_ERROR);
                    echo $controller->render_main_interface();
                }
            } else {
                throw new moodle_exception('nopermissions', 'error', '', 'delete user');
            }
            break;

        case 'submit_add':
        case 'submit_edit':
            // These cases are now handled within the add/edit cases above
            // Redirect to appropriate action to avoid URL confusion
            if ($action === 'submit_add') {
                redirect(new \moodle_url('/local/gestionuser/index.php', ['action' => 'add']));
            } else {
                redirect(new \moodle_url('/local/gestionuser/index.php', ['action' => 'edit', 'username' => $username]));
            }
            break;

        default:
            // Display user list with navigation tabs and pagination
            echo $controller->render_main_interface($page);
            break;
    }

} catch (Exception $e) {
    echo $OUTPUT->notification('Error: ' . $e->getMessage(), \core\output\notification::NOTIFY_ERROR);
    // Show basic interface if controller fails
    echo \html_writer::tag('h2', get_string('pluginname', 'local_gestionuser'));
    echo \html_writer::tag('p', 'An error occurred while loading the user management interface.');
}

echo $OUTPUT->footer();