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
 * User export interface for local_gestionuser plugin.
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_gestionuser\controller\export_controller;

global $CFG, $PAGE, $OUTPUT, $USER;

// Check login and capabilities
require_login();
require_capability('local/gestionuser:export', \context_system::instance());

// Set up page
$PAGE->set_url('/local/gestionuser/export.php');
$PAGE->set_context(\context_system::instance());
$PAGE->set_title(get_string('export_users_title', 'local_gestionuser'));
$PAGE->set_heading(get_string('export_users_title', 'local_gestionuser'));
$PAGE->navbar->add(get_string('administrationsite'));
$PAGE->navbar->add(get_string('plugins', 'admin'));
$PAGE->navbar->add(get_string('localplugins', 'admin'));
$PAGE->navbar->add(get_string('pluginname', 'local_gestionuser'), new moodle_url('/local/gestionuser/index.php'));
$PAGE->navbar->add(get_string('export_users_title', 'local_gestionuser'));

// Handle direct download action
$download = optional_param('download', 0, PARAM_INT);
if ($download) {
    try {
        $controller = new export_controller();
        $controller->download_csv();
        exit; // Download should exit directly
    } catch (Exception $e) {
        // If download fails, continue to show the page with error
        echo $OUTPUT->header();
        echo $OUTPUT->notification('Export failed: ' . $e->getMessage(), \core\output\notification::NOTIFY_ERROR);
        echo $OUTPUT->footer();
        exit;
    }
}

echo $OUTPUT->header();

try {
    // Get controller instance
    $controller = new export_controller();

    // Display export interface
    echo $controller->display_export_interface();

} catch (Exception $e) {
    echo $OUTPUT->notification('Error: ' . $e->getMessage(), \core\output\notification::NOTIFY_ERROR);
    echo \html_writer::tag('p', 'An error occurred while loading the export interface.');
}

echo $OUTPUT->footer();