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
 * User deletion interface for local_gestionuser plugin.
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_gestionuser\service\user_deletion_service;

global $CFG, $PAGE, $OUTPUT, $USER;

// Check login and capabilities
require_login();
require_capability('local/gestionuser:manage', \context_system::instance());

// Set up page
$PAGE->set_url('/local/gestionuser/delete_users.php');
$PAGE->set_context(\context_system::instance());
$PAGE->set_title(get_string('deletion_preview', 'local_gestionuser'));
$PAGE->set_heading(site_fullname());
$PAGE->navbar->add(get_string('administrationsite'));
$PAGE->navbar->add(get_string('plugins', 'admin'));
$PAGE->navbar->add(get_string('localplugins', 'admin'));
$PAGE->navbar->add(get_string('pluginname', 'local_gestionuser'), new moodle_url('/local/gestionuser/index.php'));
$PAGE->navbar->add(get_string('deletion_preview', 'local_gestionuser'));

echo $OUTPUT->header();

try {
    // Get service instance
    $deletion_service = new user_deletion_service();

    // Handle actions
    $action = optional_param('action', '', PARAM_ALPHA);
    $confirm = optional_param('confirm', 0, PARAM_INT);

    switch ($action) {
        case 'execute':
            if ($confirm) {
                $result = $deletion_service->execute_deletions();
                if ($result['success']) {
                    echo $OUTPUT->notification($result['message'], \core\output\notification::NOTIFY_SUCCESS);
                    echo \html_writer::link(
                        new moodle_url('/local/gestionuser/index.php'),
                        get_string('user_management', 'local_gestionuser'),
                        ['class' => 'btn btn-primary']
                    );
                } else {
                    echo $OUTPUT->notification($result['message'], \core\output\notification::NOTIFY_ERROR);
                    echo $deletion_service->display_preview_interface();
                }
            } else {
                echo $OUTPUT->notification(
                    get_string('deletion_not_confirmed', 'local_gestionuser'),
                    \core\output\notification::NOTIFY_ERROR
                );
                echo $deletion_service->display_preview_interface();
            }
            break;

        case 'preview':
        default:
            echo $deletion_service->display_preview_interface();
            break;
    }

} catch (Exception $e) {
    echo $OUTPUT->notification('Error: ' . $e->getMessage(), \core\output\notification::NOTIFY_ERROR);
    echo \html_writer::tag('p', 'An error occurred while processing user deletions.');
}

echo $OUTPUT->footer();