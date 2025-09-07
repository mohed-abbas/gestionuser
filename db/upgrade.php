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
 * Upgrade script for local_gestionuser plugin.
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Execute local_gestionuser upgrade from the given old version.
 *
 * @param int $oldversion
 * @return bool
 */
function xmldb_local_gestionuser_upgrade($oldversion) {
    global $DB;

    $dbman = $DB->get_manager();

    // Upgrade to version 2024090500 - Add custom field management table.
    if ($oldversion < 2024090500) {

        // Define table local_gestionuser_field_config to be created.
        $table = new xmldb_table('local_gestionuser_field_config');

        // Adding fields to table local_gestionuser_field_config.
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('fieldid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $table->add_field('visible', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        $table->add_field('auto_populate', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('required', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');

        // Adding keys to table local_gestionuser_field_config.
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_key('fieldid_fk', XMLDB_KEY_FOREIGN, ['fieldid'], 'user_info_field', ['id']);
        $table->add_key('fieldid_unique', XMLDB_KEY_UNIQUE, ['fieldid']);

        // Adding indexes to table local_gestionuser_field_config.
        $table->add_index('visible_idx', XMLDB_INDEX_NOTUNIQUE, ['visible']);

        // Conditionally launch create table for local_gestionuser_field_config.
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Initialize default configurations for existing fields.
        // This creates configuration records for all existing Moodle custom profile fields
        // with default settings (visible=1, auto_populate=0, required=0).
        $existing_fields = $DB->get_records('user_info_field', null, '', 'id');
        
        foreach ($existing_fields as $field) {
            // Check if configuration already exists (in case of re-run)
            if (!$DB->record_exists('local_gestionuser_field_config', ['fieldid' => $field->id])) {
                $config = new stdClass();
                $config->fieldid = $field->id;
                $config->visible = 1;  // Show all fields by default
                $config->auto_populate = 0;  // Don't auto-populate by default
                $config->required = 0;  // Use Moodle's required setting
                $config->timemodified = time();
                
                $DB->insert_record('local_gestionuser_field_config', $config);
            }
        }

        // Gestionuser savepoint reached.
        upgrade_plugin_savepoint(true, 2024090500, 'local', 'gestionuser');
    }

    // Upgrade to version 2024090502 - Fix XMLDB naming collision.
    if ($oldversion < 2024090502) {
        
        // Get the table definition
        $table = new xmldb_table('local_gestionuser_field_config');
        
        // Check if table exists and has the old foreign key name
        if ($dbman->table_exists($table)) {
            
            // Drop the old foreign key if it exists (with old name 'fieldid')
            $old_key = new xmldb_key('fieldid', XMLDB_KEY_FOREIGN, ['fieldid'], 'user_info_field', ['id']);
            if ($dbman->find_key_name($table, $old_key)) {
                $dbman->drop_key($table, $old_key);
            }
            
            // Add the new foreign key with proper name 'fieldid_fk'
            $new_key = new xmldb_key('fieldid_fk', XMLDB_KEY_FOREIGN, ['fieldid'], 'user_info_field', ['id']);
            $dbman->add_key($table, $new_key);
        }

        // Gestionuser savepoint reached.
        upgrade_plugin_savepoint(true, 2024090502, 'local', 'gestionuser');
    }

    // Upgrade to version 2024090503 - Fix XMLDB collision by using unique key instead of unique index.
    if ($oldversion < 2024090503) {
        
        // Get the table definition
        $table = new xmldb_table('local_gestionuser_field_config');
        
        // Check if table exists
        if ($dbman->table_exists($table)) {
            
            // Drop the problematic unique index if it exists
            $old_index = new xmldb_index('fieldid_unique', XMLDB_INDEX_UNIQUE, ['fieldid']);
            if ($dbman->index_exists($table, $old_index)) {
                $dbman->drop_index($table, $old_index);
            }
            
            // Add the unique key instead (no collision with foreign key)
            $unique_key = new xmldb_key('fieldid_unique', XMLDB_KEY_UNIQUE, ['fieldid']);
            if (!$dbman->find_key_name($table, $unique_key)) {
                $dbman->add_key($table, $unique_key);
            }
        }

        // Gestionuser savepoint reached.
        upgrade_plugin_savepoint(true, 2024090503, 'local', 'gestionuser');
    }

    return true;
}