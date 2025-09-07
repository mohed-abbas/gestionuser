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
 * Custom field configuration page for local_gestionuser plugin.
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/adminlib.php');

// Require admin login and capability check.
admin_externalpage_setup('local_gestionuser_custom_fields');
require_capability('local/gestionuser:manage', context_system::instance());

// Create the form.
$form = new \local_gestionuser\form\custom_field_config_form();
$returnurl = new moodle_url('/local/gestionuser/custom_field_config.php');

// Load existing configuration data into the form
$form->set_data(new stdClass());

// Handle form submission.
if ($form->is_cancelled()) {
    redirect($returnurl);
} else if ($data = $form->get_data()) {
    // Save the configuration data.
    try {
        \local_gestionuser\service\custom_field_management_service::save_all_field_configs($data);
        redirect($returnurl, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (Exception $e) {
        redirect($returnurl, get_string('error_saving_config', 'local_gestionuser') . ': ' . $e->getMessage(), 
                 null, \core\output\notification::NOTIFY_ERROR);
    }
}

// Set up the page.
$PAGE->set_title(get_string('custom_field_management', 'local_gestionuser'));
$PAGE->set_heading(get_string('custom_field_management', 'local_gestionuser'));
$PAGE->navbar->add(get_string('custom_field_management', 'local_gestionuser'));

// Font Awesome is already included in Moodle core themes

// Add Phase 3 enhanced CSS
$PAGE->requires->css(new moodle_url('/local/gestionuser/styles.css'));

// Output the page.
echo $OUTPUT->header();

// Add form container wrapper with enhanced styling
echo '<div class="form-container local-gestionuser-admin">';
echo '<div class="container-fluid">';

echo $OUTPUT->heading(get_string('custom_field_management', 'local_gestionuser'));

// Display the form.
$form->display();

echo '</div>'; // Close container-fluid
echo '</div>'; // Close form-container

echo $OUTPUT->footer();