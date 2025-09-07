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
 * Settings for local_gestionuser plugin.
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    // Create the settings page.
    $settings = new admin_settingpage('local_gestionuser', get_string('pluginname', 'local_gestionuser'));

    // Add external database configuration.
    $settings->add(new admin_setting_heading('local_gestionuser/externaldbheading',
        get_string('externaldbsettings', 'local_gestionuser'),
        get_string('externaldbsettings_desc', 'local_gestionuser')));

    $settings->add(new admin_setting_configtext('local_gestionuser/external_db_host',
        get_string('external_db_host', 'local_gestionuser'),
        get_string('external_db_host_desc', 'local_gestionuser'),
        'inpi-prod-sql1'));

    $settings->add(new admin_setting_configtext('local_gestionuser/external_db_name',
        get_string('external_db_name', 'local_gestionuser'),
        get_string('external_db_name_desc', 'local_gestionuser'),
        'inpi-moodle-preprod-ext'));

    $settings->add(new admin_setting_configtext('local_gestionuser/external_db_user',
        get_string('external_db_user', 'local_gestionuser'),
        get_string('external_db_user_desc', 'local_gestionuser'),
        ''));

    $settings->add(new admin_setting_configpasswordunmask('local_gestionuser/external_db_password',
        get_string('external_db_password', 'local_gestionuser'),
        get_string('external_db_password_desc', 'local_gestionuser'),
        ''));

    // Add CSV upload settings.
    $settings->add(new admin_setting_heading('local_gestionuser/csvheading',
        get_string('csvsettings', 'local_gestionuser'),
        get_string('csvsettings_desc', 'local_gestionuser')));

    $settings->add(new admin_setting_configtext('local_gestionuser/csv_upload_path',
        get_string('csv_upload_path', 'local_gestionuser'),
        get_string('csv_upload_path_desc', 'local_gestionuser'),
        '../../../deposecsv/'));

    // Add the settings page to the admin menu.
    $ADMIN->add('localplugins', $settings);

    // Add direct access link to the admin menu.
    $ADMIN->add('localplugins', new admin_externalpage('local_gestionuser_manage',
        get_string('manage_users', 'local_gestionuser'),
        new moodle_url('/local/gestionuser/index.php'),
        'local/gestionuser:view'));

    // Add custom field configuration page.
    $ADMIN->add('localplugins', new admin_externalpage('local_gestionuser_custom_fields',
        get_string('custom_field_management', 'local_gestionuser'),
        new moodle_url('/local/gestionuser/custom_field_config.php'),
        'local/gestionuser:manage'));
}