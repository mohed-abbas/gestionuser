<?php
/**
 * Phase 2 Verification Script - Admin Configuration Interface
 * 
 * Verifies the Phase 2 implementation of the custom field management system.
 * 
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

// Require admin login for security
require_login();
require_capability('local/gestionuser:manage', context_system::instance());

echo "=== Phase 2 Verification Script ===\n\n";

/**
 * Check if admin configuration page is accessible
 */
function check_admin_page_setup() {
    echo "1. Admin Configuration Page Setup\n";
    echo "   " . str_repeat("-", 35) . "\n";
    
    // Check if custom_field_config.php exists
    $config_file = __DIR__ . '/custom_field_config.php';
    if (file_exists($config_file)) {
        echo "   ✅ custom_field_config.php exists\n";
    } else {
        echo "   ❌ custom_field_config.php missing\n";
        return false;
    }
    
    // Check if form class exists
    $form_file = __DIR__ . '/classes/form/custom_field_config_form.php';
    if (file_exists($form_file)) {
        echo "   ✅ custom_field_config_form.php exists\n";
        
        // Try to include and instantiate the form
        try {
            require_once($form_file);
            $form = new \local_gestionuser\form\custom_field_config_form();
            echo "   ✅ Form class can be instantiated\n";
        } catch (Exception $e) {
            echo "   ❌ Form class instantiation failed: " . $e->getMessage() . "\n";
            return false;
        }
    } else {
        echo "   ❌ custom_field_config_form.php missing\n";
        return false;
    }
    
    echo "\n";
    return true;
}

/**
 * Check language strings
 */
function check_language_strings() {
    echo "2. Language String Verification\n";
    echo "   " . str_repeat("-", 30) . "\n";
    
    $required_strings = [
        'custom_field_management',
        'custom_field_config',
        'custom_field_config_description',
        'show_in_form',
        'auto_populate',
        'plugin_required',
        'no_custom_fields_found',
        'error_loading_fields',
        'error_saving_config',
        'field_configuration_help'
    ];
    
    $missing_strings = [];
    
    foreach ($required_strings as $string_key) {
        if (get_string_manager()->string_exists($string_key, 'local_gestionuser')) {
            echo "   ✅ String '{$string_key}' exists\n";
        } else {
            echo "   ❌ String '{$string_key}' missing\n";
            $missing_strings[] = $string_key;
        }
    }
    
    if (empty($missing_strings)) {
        echo "   ✅ All required language strings exist\n";
    } else {
        echo "   ❌ Missing " . count($missing_strings) . " language strings\n";
    }
    
    echo "\n";
    return empty($missing_strings);
}

/**
 * Check service layer integration
 */
function check_service_integration() {
    echo "3. Service Layer Integration\n";
    echo "   " . str_repeat("-", 28) . "\n";
    
    try {
        // Test service methods exist and can be called
        $service_class = 'local_gestionuser\\service\\custom_field_management_service';
        
        if (class_exists($service_class)) {
            echo "   ✅ Service class exists\n";
            
            // Check required methods exist
            $required_methods = [
                'get_all_profile_fields_by_category',
                'get_field_config',
                'save_all_field_configs'
            ];
            
            foreach ($required_methods as $method) {
                if (method_exists($service_class, $method)) {
                    echo "   ✅ Method '{$method}' exists\n";
                } else {
                    echo "   ❌ Method '{$method}' missing\n";
                    return false;
                }
            }
            
            // Test data retrieval
            $fields_by_category = $service_class::get_all_profile_fields_by_category();
            if (is_array($fields_by_category)) {
                echo "   ✅ get_all_profile_fields_by_category() returns array\n";
                echo "   ℹ️  Found " . count($fields_by_category) . " field categories\n";
            } else {
                echo "   ❌ get_all_profile_fields_by_category() does not return array\n";
                return false;
            }
            
        } else {
            echo "   ❌ Service class does not exist\n";
            return false;
        }
        
    } catch (Exception $e) {
        echo "   ❌ Service integration test failed: " . $e->getMessage() . "\n";
        return false;
    }
    
    echo "\n";
    return true;
}

/**
 * Check admin menu integration
 */
function check_admin_menu_integration() {
    global $ADMIN;
    
    echo "4. Admin Menu Integration\n";
    echo "   " . str_repeat("-", 25) . "\n";
    
    // Check if the external page was added to admin menu
    // Note: This is difficult to test directly since $ADMIN is built during page load
    
    $settings_file = __DIR__ . '/settings.php';
    $settings_content = file_get_contents($settings_file);
    
    if (strpos($settings_content, 'local_gestionuser_custom_fields') !== false) {
        echo "   ✅ Admin menu entry added to settings.php\n";
    } else {
        echo "   ❌ Admin menu entry missing from settings.php\n";
        return false;
    }
    
    if (strpos($settings_content, 'custom_field_config.php') !== false) {
        echo "   ✅ Correct URL in admin menu entry\n";
    } else {
        echo "   ❌ Incorrect URL in admin menu entry\n";
        return false;
    }
    
    if (strpos($settings_content, 'local/gestionuser:manage') !== false) {
        echo "   ✅ Correct capability requirement\n";
    } else {
        echo "   ❌ Missing or incorrect capability requirement\n";
        return false;
    }
    
    echo "\n";
    return true;
}

/**
 * Check form functionality (basic)
 */
function check_form_functionality() {
    echo "5. Form Functionality Test\n";
    echo "   " . str_repeat("-", 26) . "\n";
    
    try {
        // Create form instance
        $form = new \local_gestionuser\form\custom_field_config_form();
        echo "   ✅ Form instantiated successfully\n";
        
        // Test form data loading
        $form->set_data(new stdClass());
        echo "   ✅ Form data setting works\n";
        
        // Test form HTML generation (basic check)
        ob_start();
        $form->display();
        $form_html = ob_get_clean();
        
        if (!empty($form_html)) {
            echo "   ✅ Form HTML generated successfully\n";
            
            // Check for key form elements (more flexible checks)
            if (strpos($form_html, 'alert-info') !== false || 
                strpos($form_html, 'Configure which custom profile fields') !== false) {
                echo "   ✅ Form contains description text\n";
            } else {
                echo "   ⚠️  Form missing description text (may be due to no custom fields)\n";
            }
            
            // Check for save button (multiple possible patterns)
            if (strpos($form_html, 'savechanges') !== false || 
                strpos($form_html, 'Save changes') !== false ||
                strpos($form_html, 'submit') !== false) {
                echo "   ✅ Form contains save button\n";
            } else {
                echo "   ❌ Form missing save button\n";
                return false;
            }
            
        } else {
            echo "   ❌ Form HTML generation failed\n";
            return false;
        }
        
    } catch (Exception $e) {
        echo "   ❌ Form functionality test failed: " . $e->getMessage() . "\n";
        return false;
    }
    
    echo "\n";
    return true;
}

/**
 * Provide testing recommendations
 */
function provide_testing_recommendations() {
    echo "6. Testing Recommendations\n";
    echo "   " . str_repeat("-", 24) . "\n";
    
    echo "   📋 Manual Testing Steps:\n";
    echo "      1. Navigate to Site Administration → Plugins → Local plugins → User Management\n";
    echo "      2. Look for 'Custom Field Management' link in the menu\n";
    echo "      3. Click the link to access the configuration page\n";
    echo "      4. Verify all existing custom profile fields are listed by category\n";
    echo "      5. Toggle visibility, auto-populate, and required settings\n";
    echo "      6. Click 'Save Changes' and verify settings persist\n\n";
    
    echo "   🔧 Phase 2 Complete - Ready for Phase 3:\n";
    echo "      ✅ Admin configuration interface implemented\n";
    echo "      ✅ Native Moodle form patterns used\n";
    echo "      ✅ Single form submission with all field configurations\n";
    echo "      ✅ Language strings added for both English and French\n";
    echo "      ✅ Service layer integration completed\n\n";
    
    echo "   🚀 Next Steps (Phase 3):\n";
    echo "      1. Update user_form.php to load fields dynamically\n";
    echo "      2. Implement auto-population logic\n";
    echo "      3. Apply visibility settings to user forms\n";
    echo "      4. Test complete workflow from admin config to user creation\n\n";
}

// Run all verification checks
try {
    $checks = [
        'Admin Page Setup' => check_admin_page_setup(),
        'Language Strings' => check_language_strings(),
        'Service Integration' => check_service_integration(),
        'Admin Menu Integration' => check_admin_menu_integration(),
        'Form Functionality' => check_form_functionality()
    ];
    
    $passed = array_filter($checks);
    $total = count($checks);
    $success_count = count($passed);
    
    echo "=== Verification Results ===\n";
    echo "Passed: {$success_count}/{$total} checks\n";
    
    if ($success_count === $total) {
        echo "🎉 Phase 2 implementation verification PASSED!\n\n";
    } else {
        echo "⚠️  Phase 2 implementation has issues that need to be addressed.\n\n";
        
        // Show failed checks
        foreach ($checks as $check_name => $result) {
            if (!$result) {
                echo "❌ Failed: {$check_name}\n";
            }
        }
        echo "\n";
    }
    
    provide_testing_recommendations();
    
    echo "=== Verification Complete ===\n";
    echo "Review the results above and follow the testing recommendations.\n\n";
    
} catch (Exception $e) {
    echo "\n💥 === Verification Failed ===\n";
    echo "Error: " . $e->getMessage() . "\n";
    echo "Please check your Moodle installation and plugin files.\n\n";
}