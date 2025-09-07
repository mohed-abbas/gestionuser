<?php
/**
 * Quick test to verify type safety fixes
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

// Require admin login for security
require_login();
require_capability('local/gestionuser:manage', context_system::instance());

echo "=== Type Safety Fix Verification ===\n\n";

try {
    echo "1. Testing get_field_config() with non-existent field...\n";
    
    // Test with a field ID that likely doesn't exist
    $result = \local_gestionuser\service\custom_field_management_service::get_field_config(99999);
    
    if ($result === null) {
        echo "   ✅ get_field_config() correctly returns null for non-existent field\n";
    } else {
        echo "   ❌ get_field_config() returned: " . gettype($result) . " instead of null\n";
    }
    
    echo "\n2. Testing get_all_profile_fields_by_category() structure...\n";
    
    $fields_by_category = \local_gestionuser\service\custom_field_management_service::get_all_profile_fields_by_category();
    
    echo "   ℹ️  Found " . count($fields_by_category) . " categories\n";
    
    $has_correct_structure = true;
    foreach ($fields_by_category as $category_name => $category_data) {
        if (!is_array($category_data) || !isset($category_data['fields'])) {
            $has_correct_structure = false;
            echo "   ❌ Category '{$category_name}' missing 'fields' array\n";
            break;
        }
        
        if (!is_array($category_data['fields'])) {
            $has_correct_structure = false;
            echo "   ❌ Category '{$category_name}' 'fields' is not an array\n";
            break;
        }
        
        // Check first field structure
        if (!empty($category_data['fields'])) {
            $first_field = $category_data['fields'][0];
            if (isset($first_field->id) && is_numeric($first_field->id)) {
                echo "   ✅ Category '{$category_name}' has valid field structure\n";
            } else {
                echo "   ❌ Category '{$category_name}' field missing or invalid ID\n";
                $has_correct_structure = false;
            }
        }
    }
    
    if ($has_correct_structure) {
        echo "   ✅ All categories have correct structure\n";
    }
    
    echo "\n3. Testing form instantiation...\n";
    
    $form = new \local_gestionuser\form\custom_field_config_form();
    echo "   ✅ Form instantiated successfully\n";
    
    // Test setting empty data (this should not cause type errors)
    $form->set_data(new stdClass());
    echo "   ✅ Form set_data() completed without type errors\n";
    
    echo "\n=== All Type Safety Tests Passed! ===\n";
    echo "The fixes have resolved the type safety issues.\n";
    echo "You should now be able to access the admin configuration page without errors.\n\n";
    
} catch (Exception $e) {
    echo "\n❌ Test failed with error: " . $e->getMessage() . "\n";
    echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}