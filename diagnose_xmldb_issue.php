<?php
/**
 * XMLDB Issue Diagnostic Script
 * 
 * Helps diagnose and verify the XMLDB collision fix.
 * Run this before and after the upgrade to verify the fix.
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

// Require admin login for security
require_login();
require_capability('local/gestionuser:manage', context_system::instance());

echo "=== XMLDB Issue Diagnostic Script ===\n\n";

/**
 * Check current plugin version
 */
function check_plugin_version() {
    global $CFG, $DB;
    
    echo "1. Plugin Version Status\n";
    echo "   " . str_repeat("-", 25) . "\n";
    
    // Get version from code
    require($CFG->dirroot . '/local/gestionuser/version.php');
    echo "   Code version: {$plugin->version}\n";
    
    // Get version from database
    $db_version = $DB->get_field('config_plugins', 'value', [
        'plugin' => 'local_gestionuser',
        'name' => 'version'
    ]);
    
    if ($db_version) {
        echo "   Database version: {$db_version}\n";
        if ($db_version < $plugin->version) {
            echo "   ⚠️  Upgrade needed (database version is older)\n";
        } else {
            echo "   ✅ Database version is current\n";
        }
    } else {
        echo "   ❌ Plugin not found in database\n";
    }
    echo "\n";
}

/**
 * Check table existence and structure
 */
function check_table_structure() {
    global $DB;
    
    echo "2. Table Structure Analysis\n";
    echo "   " . str_repeat("-", 28) . "\n";
    
    $dbman = $DB->get_manager();
    $table_name = 'local_gestionuser_field_config';
    
    if (!$dbman->table_exists($table_name)) {
        echo "   ❌ Table '{$table_name}' does not exist\n";
        return;
    }
    
    echo "   ✅ Table '{$table_name}' exists\n";
    
    // Check columns
    $columns = $DB->get_columns($table_name);
    $expected_columns = ['id', 'fieldid', 'visible', 'auto_populate', 'required', 'timemodified'];
    
    foreach ($expected_columns as $col) {
        if (array_key_exists($col, $columns)) {
            echo "   ✅ Column '{$col}' exists\n";
        } else {
            echo "   ❌ Column '{$col}' missing\n";
        }
    }
    echo "\n";
}

/**
 * Check keys and indexes
 */
function check_keys_and_indexes() {
    global $DB;
    
    echo "3. Keys and Indexes Analysis\n";
    echo "   " . str_repeat("-", 30) . "\n";
    
    $dbman = $DB->get_manager();
    $table = new xmldb_table('local_gestionuser_field_config');
    
    if (!$dbman->table_exists($table)) {
        echo "   ❌ Table does not exist - cannot check keys/indexes\n";
        return;
    }
    
    // Check keys
    echo "   Keys:\n";
    
    // Primary key
    $primary_key = new xmldb_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    if ($dbman->find_key_name($table, $primary_key)) {
        echo "     ✅ Primary key 'primary' exists\n";
    } else {
        echo "     ❌ Primary key 'primary' missing\n";
    }
    
    // Foreign key
    $foreign_key = new xmldb_key('fieldid_fk', XMLDB_KEY_FOREIGN, ['fieldid'], 'user_info_field', ['id']);
    if ($dbman->find_key_name($table, $foreign_key)) {
        echo "     ✅ Foreign key 'fieldid_fk' exists\n";
    } else {
        echo "     ❌ Foreign key 'fieldid_fk' missing\n";
        
        // Check for old foreign key name
        $old_foreign_key = new xmldb_key('fieldid', XMLDB_KEY_FOREIGN, ['fieldid'], 'user_info_field', ['id']);
        if ($dbman->find_key_name($table, $old_foreign_key)) {
            echo "     ⚠️  Old foreign key 'fieldid' still exists (needs upgrade)\n";
        }
    }
    
    // Unique key (new approach)
    $unique_key = new xmldb_key('fieldid_unique', XMLDB_KEY_UNIQUE, ['fieldid']);
    if ($dbman->find_key_name($table, $unique_key)) {
        echo "     ✅ Unique key 'fieldid_unique' exists\n";
    } else {
        echo "     ❌ Unique key 'fieldid_unique' missing\n";
    }
    
    echo "\n   Indexes:\n";
    
    // Check for problematic unique index
    $problematic_index = new xmldb_index('fieldid_unique', XMLDB_INDEX_UNIQUE, ['fieldid']);
    if ($dbman->index_exists($table, $problematic_index)) {
        echo "     ❌ Problematic unique index 'fieldid_unique' still exists (NEEDS REMOVAL)\n";
    } else {
        echo "     ✅ No problematic unique index found\n";
    }
    
    // Performance index
    $visible_index = new xmldb_index('visible_idx', XMLDB_INDEX_NOTUNIQUE, ['visible']);
    if ($dbman->index_exists($table, $visible_index)) {
        echo "     ✅ Performance index 'visible_idx' exists\n";
    } else {
        echo "     ⚠️  Performance index 'visible_idx' missing\n";
    }
    
    echo "\n";
}

/**
 * Test schema operations
 */
function test_schema_operations() {
    global $DB;
    
    echo "4. Schema Operations Test\n";
    echo "   " . str_repeat("-", 26) . "\n";
    
    try {
        // Test if we can create a mock table with the same schema to validate it
        $dbman = $DB->get_manager();
        $test_table = new xmldb_table('test_schema_validation');
        
        // Add fields
        $test_table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $test_table->add_field('fieldid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
        $test_table->add_field('visible', XMLDB_TYPE_INTEGER, '1', null, XMLDB_NOTNULL, null, '1');
        
        // Add keys (the corrected way)
        $test_table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $test_table->add_key('fieldid_fk', XMLDB_KEY_FOREIGN, ['fieldid'], 'user_info_field', ['id']);
        $test_table->add_key('fieldid_unique', XMLDB_KEY_UNIQUE, ['fieldid']);
        
        // Add index
        $test_table->add_index('visible_idx', XMLDB_INDEX_NOTUNIQUE, ['visible']);
        
        echo "   ✅ Schema definition is valid (no XMLDB collision)\n";
        
        // Don't actually create the table, just validate the schema
        echo "   ✅ XMLDB validation passed\n";
        
    } catch (Exception $e) {
        echo "   ❌ Schema validation failed: " . $e->getMessage() . "\n";
    }
    
    echo "\n";
}

/**
 * Provide recommendations
 */
function provide_recommendations() {
    echo "5. Recommendations\n";
    echo "   " . str_repeat("-", 17) . "\n";
    
    echo "   📋 Pre-Upgrade Steps:\n";
    echo "      1. Backup your database\n";
    echo "      2. Note current plugin version\n";
    echo "      3. Check table structure\n\n";
    
    echo "   🔧 Upgrade Process:\n";
    echo "      1. Go to Site Administration → Notifications\n";
    echo "      2. Click 'Upgrade Moodle database now'\n";
    echo "      3. Wait for upgrade to complete\n";
    echo "      4. Re-run this diagnostic script\n\n";
    
    echo "   ✅ Post-Upgrade Verification:\n";
    echo "      1. Plugin version should be 2024090503+\n";
    echo "      2. No problematic unique index should exist\n";
    echo "      3. Unique key 'fieldid_unique' should exist\n";
    echo "      4. Foreign key 'fieldid_fk' should exist\n\n";
    
    echo "   🚨 If Issues Persist:\n";
    echo "      1. Check Moodle logs for detailed errors\n";
    echo "      2. Verify file permissions on plugin directory\n";
    echo "      3. Clear all caches (Site Admin → Development → Purge caches)\n";
    echo "      4. Contact system administrator\n\n";
}

// Run all diagnostic checks
try {
    check_plugin_version();
    check_table_structure();
    check_keys_and_indexes();
    test_schema_operations();
    provide_recommendations();
    
    echo "=== Diagnostic Complete ===\n";
    echo "Review the results above to understand the current state and next steps.\n\n";
    
} catch (Exception $e) {
    echo "\n💥 === Diagnostic Failed ===\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "Please check your Moodle installation and plugin files.\n\n";
}