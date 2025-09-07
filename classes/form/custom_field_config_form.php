<?php
/**
 * Custom field configuration form for local_gestionuser plugin
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

namespace local_gestionuser\form;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once "$CFG->libdir/formslib.php";

use local_gestionuser\service\custom_field_management_service;

/**
 * Form for configuring custom profile fields visibility and behavior
 */
class custom_field_config_form extends \moodleform {

    /**
     * Form definition
     */
    public function definition() {
        global $DB;
        
        $mform = $this->_form;

        // Add enhanced form description with summary statistics
        $this->add_form_header($mform);

        try {
            // Get all profile fields grouped by category
            $fields_by_category = custom_field_management_service::get_all_profile_fields_by_category();
            
            if (empty($fields_by_category)) {
                $mform->addElement('html', '<div class="alert alert-warning">' . 
                    get_string('no_custom_fields_found', 'local_gestionuser') . '</div>');
                return;
            }

            // Add bulk actions section
            $this->add_bulk_actions($mform);

            // Add field configuration table header
            $this->add_table_header($mform);

            // Create sections for each category
            foreach ($fields_by_category as $category_name => $category_data) {
                // Add enhanced category header with statistics
                $this->add_category_header($mform, $category_name, $category_data);
                
                // Add fields configuration for this category
                foreach ($category_data['fields'] as $field) {
                    $this->add_field_configuration($mform, $field);
                }
            }

            // Add global save button with additional options
            $this->add_enhanced_action_buttons($mform);

        } catch (Exception $e) {
            $mform->addElement('html', '<div class="alert alert-danger">' . 
                get_string('error_loading_fields', 'local_gestionuser') . ': ' . 
                htmlspecialchars($e->getMessage()) . '</div>');
        }
    }

    /**
     * Add enhanced form header with statistics
     */
    private function add_form_header($mform) {
        try {
            $summary = custom_field_management_service::get_configuration_summary();
            
            $stats_html = '<div class="row mb-3">';
            $stats_html .= '<div class="col-md-12">';
            $stats_html .= '<div class="alert alert-info">';
            $stats_html .= '<h5>' . get_string('custom_field_config_description', 'local_gestionuser') . '</h5>';
            $stats_html .= '<div class="row mt-3">';
            $stats_html .= '<div class="col-md-3"><strong>' . $summary['total_moodle_fields'] . '</strong><br><small>Total Fields</small></div>';
            $stats_html .= '<div class="col-md-3"><strong>' . $summary['configured_fields'] . '</strong><br><small>Configured</small></div>';
            $stats_html .= '<div class="col-md-3"><strong>' . $summary['visible_fields'] . '</strong><br><small>Visible</small></div>';
            $stats_html .= '<div class="col-md-3"><strong>' . $summary['plugin_required_fields'] . '</strong><br><small>Required</small></div>';
            $stats_html .= '</div></div></div></div>';
            
            $mform->addElement('html', $stats_html);
        } catch (Exception $e) {
            $mform->addElement('html', '<div class="alert alert-info">' . 
                get_string('custom_field_config_description', 'local_gestionuser') . '</div>');
        }
    }

    /**
     * Add bulk actions section with toggle buttons
     */
    private function add_bulk_actions($mform) {
        $bulk_html = '<div class="card mb-3">';
        $bulk_html .= '<div class="card-header">';
        $bulk_html .= '<h6 class="mb-0"><i class="fa fa-magic"></i> Bulk Actions</h6>';
        $bulk_html .= '</div>';
        $bulk_html .= '<div class="card-body">';
        $bulk_html .= '<div class="row">';
        
        // Visibility toggle
        $bulk_html .= '<div class="col-md-6 col-lg-3 mb-2">';
        $bulk_html .= '<label class="form-label small mb-1"><i class="fa fa-eye"></i> Visibility</label><br>';
        $bulk_html .= '<div class="btn-group" role="group">';
        $bulk_html .= '<button type="button" class="btn btn-sm btn-outline-primary" onclick="bulkToggle(\'visible\', true)">Show All</button>';
        $bulk_html .= '<button type="button" class="btn btn-sm btn-outline-secondary" onclick="bulkToggle(\'visible\', false)">Hide All</button>';
        $bulk_html .= '</div>';
        $bulk_html .= '</div>';
        
        // Auto-populate toggle
        $bulk_html .= '<div class="col-md-6 col-lg-3 mb-2">';
        $bulk_html .= '<label class="form-label small mb-1"><i class="fa fa-fill-drip"></i> Auto-populate</label><br>';
        $bulk_html .= '<div class="btn-group" role="group">';
        $bulk_html .= '<button type="button" class="btn btn-sm btn-outline-warning toggle-btn" data-type="auto_populate" onclick="bulkToggleState(this, \'auto_populate\')">Enable All</button>';
        $bulk_html .= '</div>';
        $bulk_html .= '</div>';
        
        // Required toggle
        $bulk_html .= '<div class="col-md-6 col-lg-3 mb-2">';
        $bulk_html .= '<label class="form-label small mb-1"><i class="fa fa-exclamation-circle"></i> Required</label><br>';
        $bulk_html .= '<div class="btn-group" role="group">';
        $bulk_html .= '<button type="button" class="btn btn-sm btn-outline-info toggle-btn" data-type="required" onclick="bulkToggleState(this, \'required\')">Enable All</button>';
        $bulk_html .= '</div>';
        $bulk_html .= '</div>';
        
        // Reset action
        $bulk_html .= '<div class="col-md-6 col-lg-3 mb-2">';
        $bulk_html .= '<label class="form-label small mb-1"><i class="fa fa-undo"></i> Reset</label><br>';
        $bulk_html .= '<button type="button" class="btn btn-sm btn-outline-danger" onclick="bulkReset()">Reset All</button>';
        $bulk_html .= '</div>';
        
        $bulk_html .= '</div></div></div>';
        
        $mform->addElement('html', $bulk_html);
    }

    /**
     * Add enhanced visual separator for field configurations
     */
    private function add_table_header($mform) {
        $header_html = '<div class="config-table-header d-none d-lg-block">';
        $header_html .= '<div class="row align-items-center">';
        $header_html .= '<div class="col-xl-4"><strong><i class="fa fa-tag me-2"></i>Field Information</strong></div>';
        $header_html .= '<div class="col-xl-6 text-center"><strong><i class="fa fa-cogs me-2"></i>Configuration Options</strong></div>';
        $header_html .= '<div class="col-xl-2 text-center"><strong><i class="fa fa-info-circle me-2"></i>Status</strong></div>';
        $header_html .= '</div>';
        $header_html .= '</div>';
        
        // Add a visual guide for better UX
        $guide_html = '<div class="alert alert-info mb-4 d-lg-none">';
        $guide_html .= '<div class="d-flex align-items-center">';
        $guide_html .= '<i class="fa fa-info-circle me-2"></i>';
        $guide_html .= '<div>';
        $guide_html .= '<strong>Field Configuration Guide</strong><br>';
        $guide_html .= '<small>Each field card shows configuration options. Use bulk actions above for quick changes.</small>';
        $guide_html .= '</div>';
        $guide_html .= '</div>';
        $guide_html .= '</div>';
        
        $mform->addElement('html', $header_html . $guide_html);
    }

    /**
     * Add collapsible category header with statistics (Moodle-style)
     */
    private function add_category_header($mform, $category_name, $category_data) {
        $field_count = count($category_data['fields']);
        $configured_count = 0;
        $visible_count = 0;
        
        foreach ($category_data['fields'] as $field) {
            if (isset($field->plugin_config) && $field->plugin_config) {
                $configured_count++;
                if ($field->plugin_config->visible) {
                    $visible_count++;
                }
            }
        }
        
        $category_id = 'category_' . preg_replace('/[^a-zA-Z0-9_]/', '_', $category_name);
        
        // Moodle-style collapsible fieldset
        $mform->addElement('header', $category_id, 
            '<i class="fa fa-folder"></i> ' . format_string($category_name) . 
            ' <small class="text-muted">(' . $field_count . ' fields, ' . $visible_count . ' visible)</small>');
            
        // Set expanded by default
        $mform->setExpanded($category_id, true);
        
        // Add category statistics info
        $stats_html = '<div class="alert alert-light border mb-3">';
        $stats_html .= '<div class="row text-center">';
        $stats_html .= '<div class="col-md-3">';
        $stats_html .= '<div class="stats-number">' . $field_count . '</div>';
        $stats_html .= '<div class="stats-label"><i class="fa fa-list"></i> Total Fields</div>';
        $stats_html .= '</div>';
        $stats_html .= '<div class="col-md-3">';
        $stats_html .= '<div class="stats-number">' . $configured_count . '</div>';
        $stats_html .= '<div class="stats-label"><i class="fa fa-cog"></i> Configured</div>';
        $stats_html .= '</div>';
        $stats_html .= '<div class="col-md-3">';
        $stats_html .= '<div class="stats-number">' . $visible_count . '</div>';
        $stats_html .= '<div class="stats-label"><i class="fa fa-eye"></i> Visible</div>';
        $stats_html .= '</div>';
        $stats_html .= '<div class="col-md-3">';
        $stats_html .= '<div class="stats-number">' . ($field_count - $configured_count) . '</div>';
        $stats_html .= '<div class="stats-label"><i class="fa fa-question-circle"></i> Unconfigured</div>';
        $stats_html .= '</div>';
        $stats_html .= '</div></div>';
        
        $mform->addElement('html', $stats_html);
    }


    /**
     * Add enhanced action buttons with proper container closure
     */
    private function add_enhanced_action_buttons($mform) {
        // Add final container closure and action buttons
        $mform->addElement('html', '<div class="form-actions-container mt-4 p-4 bg-light rounded">');
        
        // Add JavaScript for bulk actions
        $this->add_bulk_actions_javascript($mform);
        
        // Close the actions container
        $mform->addElement('html', '</div>');
        
        // Add spacer before buttons
        $mform->addElement('html', '<div class="form-buttons-spacer mb-4"></div>');
        
        // Add the save buttons
        $this->add_action_buttons(true, get_string('savechanges'));
    }

    private function add_bulk_actions_javascript($mform) {
        $js = '<script>
        function bulkToggle(type, value) {
            var checkboxes = document.querySelectorAll("input[name*=\'" + type + "_\']");
            checkboxes.forEach(function(checkbox) {
                checkbox.checked = value;
            });
        }
        
        function bulkReset() {
            if (confirm("Are you sure you want to reset all field configurations to defaults?")) {
                var visibleCheckboxes = document.querySelectorAll("input[name*=\'visible_\']");
                var autoPopulateCheckboxes = document.querySelectorAll("input[name*=\'auto_populate_\']");
                var requiredCheckboxes = document.querySelectorAll("input[name*=\'required_\']");
                
                visibleCheckboxes.forEach(function(checkbox) {
                    checkbox.checked = true;
                });
                
                autoPopulateCheckboxes.forEach(function(checkbox) {
                    checkbox.checked = false;
                });
                
                requiredCheckboxes.forEach(function(checkbox) {
                    checkbox.checked = false;
                });
            }
        }
        </script>';
        
        $mform->addElement('html', $js);
    }

    private function add_field_configuration($mform, $field) {
        $field_id = $field->id;
        $field_name = $field->name;
        $field_shortname = $field->shortname;
        $field_type = $field->datatype ?? 'text';

        // Get current configuration
        $config = custom_field_management_service::get_field_config($field_id);
        $visible = $config ? $config->visible : 1;
        $auto_populate = $config ? $config->auto_populate : 0;
        $required = $config ? $config->required : 0;

        // Field information row
        $field_info = "<strong>{$field_name}</strong> ({$field_shortname}) - {$field_type}";
        $mform->addElement('html', '<div class="field-row" style="margin-bottom: 1rem; padding: 1rem; border: 1px solid #ddd; border-radius: 4px;">');
        $mform->addElement('html', '<div class="row align-items-center">');
        $mform->addElement('html', "<div class=\"col-md-4\"><h6>{$field_info}</h6></div>");
        $mform->addElement('html', '<div class="col-md-8">');

        // Create form group for checkboxes
        $group = [];
        
        // Visible checkbox
        $group[] = $mform->createElement('advcheckbox', "visible_{$field_id}", '', 'Show in Form', null, [0, 1]);
        
        // Auto-populate checkbox  
        $group[] = $mform->createElement('advcheckbox', "auto_populate_{$field_id}", '', 'Auto-populate', null, [0, 1]);
        
        // Required checkbox
        $group[] = $mform->createElement('advcheckbox', "required_{$field_id}", '', 'Required', null, [0, 1]);

        $mform->addGroup($group, "field_config_{$field_id}", '', ' &nbsp; ', false);
        
        // Set default values
        $mform->setDefault("visible_{$field_id}", $visible);
        $mform->setDefault("auto_populate_{$field_id}", $auto_populate);
        $mform->setDefault("required_{$field_id}", $required);
        
        $mform->addElement('html', '</div></div></div>');
        
        // Set help text for the configuration
        $mform->addHelpButton("field_config_{$field_id}", 'field_configuration_help', 'local_gestionuser');
    }

    /**
     * Load existing configuration data
     *
     * @return stdClass
     */
    public function get_data() {
        $data = parent::get_data();
        
        if ($data) {
            // Process the form data to extract field configurations
            $processed_data = new \stdClass();
            $processed_data->field_configs = [];

            foreach ($data as $key => $value) {
                if (preg_match('/^(visible|auto_populate|required)_(\d+)$/', $key, $matches)) {
                    $setting_type = $matches[1];
                    $field_id = (int)$matches[2];
                    
                    if (!isset($processed_data->field_configs[$field_id])) {
                        $processed_data->field_configs[$field_id] = new \stdClass();
                        $processed_data->field_configs[$field_id]->fieldid = $field_id;
                    }
                    
                    $processed_data->field_configs[$field_id]->{$setting_type} = (int)$value;
                }
            }
            
            return $processed_data;
        }
        
        return null;
    }

    /**
     * Set form data with current field configurations
     */
    public function set_data($data) {
        // Load current configurations and convert to form format
        try {
            $fields_by_category = custom_field_management_service::get_all_profile_fields_by_category();
            $form_data = new \stdClass();

            foreach ($fields_by_category as $category_name => $category_data) {
                foreach ($category_data['fields'] as $field) {
                    $field_config = custom_field_management_service::get_field_config($field->id);
                    
                    if ($field_config) {
                        $form_data->{"visible_{$field->id}"} = $field_config->visible;
                        $form_data->{"auto_populate_{$field->id}"} = $field_config->auto_populate;
                        $form_data->{"required_{$field->id}"} = $field_config->required;
                    } else {
                        // Default values for fields without configuration
                        $form_data->{"visible_{$field->id}"} = 1; // Visible by default
                        $form_data->{"auto_populate_{$field->id}"} = 0; // No auto-populate by default
                        $form_data->{"required_{$field->id}"} = 0; // Not required by default
                    }
                }
            }

            parent::set_data($form_data);
        } catch (Exception $e) {
            // If we can't load existing data, just proceed with empty form
            debugging('Could not load existing field configurations: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Validation function
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);

        // Add any custom validation logic here if needed
        // For now, the form is quite simple and doesn't require extensive validation

        return $errors;
    }
}