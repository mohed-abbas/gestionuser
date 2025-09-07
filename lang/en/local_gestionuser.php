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
 * Language strings for local_gestionuser plugin.
 *
 * @package    local_gestionuser
 * @copyright  2024 INPI
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Plugin information
$string['pluginname'] = 'User Management';
$string['gestionuser'] = 'User Management';
$string['manage_users'] = 'Manage Users';

// Settings
$string['externaldbsettings'] = 'External Database Settings';
$string['externaldbsettings_desc'] = 'Configuration for the external database connection used by the user management system.';
$string['external_db_host'] = 'Database Host';
$string['external_db_host_desc'] = 'The hostname or IP address of the external database server.';
$string['external_db_name'] = 'Database Name';
$string['external_db_name_desc'] = 'The name of the external database.';
$string['external_db_user'] = 'Database User';
$string['external_db_user_desc'] = 'Username for the external database connection.';
$string['external_db_password'] = 'Database Password';
$string['external_db_password_desc'] = 'Password for the external database connection.';
$string['csvsettings'] = 'CSV Upload Settings';
$string['csvsettings_desc'] = 'Configuration for CSV file upload and processing.';
$string['csv_upload_path'] = 'CSV Upload Path';
$string['csv_upload_path_desc'] = 'Directory path where CSV files will be uploaded (relative to Moodle root).';

// Navigation and page titles
$string['user_list'] = 'List of my collaborators';
$string['add_user'] = 'Add a collaborator';
$string['edit_user'] = 'Edit collaborator';
$string['export_users'] = 'Export users';
$string['user_management'] = 'User Management';

// Form labels
$string['civilite'] = 'Title';
$string['firstname'] = 'First name';
$string['lastname'] = 'Last name';
$string['email'] = 'Email';
$string['email_confirmation'] = 'Email confirmation';
$string['fonction'] = 'Function';
$string['telephone'] = 'Phone number';
$string['establishment_name'] = 'Establishment name';
$string['siret_number'] = 'SIRET number';
$string['region'] = 'Region';

// Form values
$string['select_function'] = 'Select a function';
$string['mr'] = 'Mr.';
$string['mrs'] = 'Mrs.';
$string['default_branche_app'] = 'E-commerce';

// User functions
$string['assistant_pi'] = 'Assistant PI';
$string['responsable_pi'] = 'Responsible PI';
$string['juriste_pi'] = 'PI Lawyer';
$string['ingenieur'] = 'Engineer';
$string['cadre_innovation'] = 'Innovation/R&D Manager';
$string['cadre_commercial'] = 'Commercial/Marketing Manager';
$string['avocat'] = 'Lawyer';
$string['mandataire_formaliste'] = 'Formalist Representative';
$string['juriste'] = 'Lawyer';
$string['chercheur_enseignant'] = 'Researcher/Teacher';

// Actions
$string['create_account'] = 'Create Account';
$string['modify_save'] = 'Modify and Save';
$string['delete_user'] = 'Delete User';
$string['modify_user'] = 'Modify this collaborator';
$string['export_csv'] = 'Export to CSV';
$string['download_csv'] = 'Download CSV';

// Messages
$string['user_created_success'] = 'User has been successfully created';
$string['user_updated_success'] = 'User has been successfully updated';
$string['user_deleted_success'] = 'User has been successfully deleted';
$string['user_create_failed'] = 'Failed to create user';
$string['user_update_failed'] = 'Failed to update user';
$string['user_delete_failed'] = 'Failed to delete user';

// Errors
$string['no_establishment'] = 'No establishment found in your profile';
$string['no_users_found'] = 'No users found';
$string['email_already_exists'] = 'This email is already used by another user';
$string['email_username_mismatch'] = 'Email and username must match';
$string['invalid_email'] = 'Invalid email format';
$string['field_required'] = 'Field {$a} is required';
$string['no_permission_edit'] = 'You do not have permission to edit this user';
$string['no_permission_delete'] = 'You do not have permission to delete this user';
$string['user_not_found_or_no_permission'] = 'User not found or you do not have permission to access this user';

// Export
$string['export_users_title'] = 'Export Users to CSV';
$string['no_establishment_for_export'] = 'No establishment found for export';
$string['no_users_to_export'] = 'No users to export';
$string['export_failed'] = 'Export failed';
$string['export_preview'] = 'Export Preview';
$string['export_filters'] = 'Export Filters';
$string['filter_by_function'] = 'Filter by function';
$string['filter_by_region'] = 'Filter by region';
$string['filter_by_establishment'] = 'Filter by establishment';
$string['users_to_export'] = '{$a} users will be exported';

// General
$string['loading'] = 'Loading...';
$string['confirm_delete'] = 'Are you sure you want to delete this user?';
$string['yes'] = 'Yes';
$string['no'] = 'No';
$string['all'] = 'All';
$string['none'] = 'None';

// User info display
$string['user_count'] = 'There are {$a} user(s) in the user list';
$string['no_users_registered'] = 'No users registered yet';
$string['current_user_info'] = 'Current user: {$a->firstname} {$a->lastname}';

// OPCO integration
$string['rh_delegate'] = 'Training Manager';
$string['opco_user_warning'] = 'This account was created from OPCO Health information systems and cannot be modified. Please contact your OPCO contact to modify it.';
$string['user_known_system'] = 'This learner is known in the system, do you want to associate them with your SIRET establishment?';
$string['assign_to_siret'] = 'Assign to my SIRET establishment';
$string['create_new_collaborator'] = 'Create a new collaborator';

// Validation messages
$string['phone_placeholder'] = '+33 x xx xx xx xx';
$string['required_field'] = 'This field is required';
$string['account_created'] = 'The account has been created';
$string['account_modified'] = 'The user has been modified and saved';
$string['user_registered_siret'] = 'The user is registered in my SIRET establishment';

// Database field errors
$string['database_field_empty'] = 'Database field empty!!!';
$string['message_placeholder'] = 'Message...';

// Form specific strings
$string['userform_header'] = 'User Information';
$string['rh_delegue'] = 'Training Manager';
$string['telephone_help'] = 'Enter phone number in format: +33 x xx xx xx xx';
$string['invalid_email_format'] = 'Invalid email format';
$string['function_required'] = 'Please select a function';
$string['invalid_telephone_format'] = 'Invalid telephone format. Use: +33 x xx xx xx xx';
$string['update_user'] = 'Update User';
$string['invalid_name_format'] = 'Invalid format for {$a}. Only letters, spaces, hyphens and apostrophes are allowed';
$string['invalid_characters_detected'] = 'Invalid characters detected in {$a}';
$string['invalid_civilite'] = 'Please select a valid title (M. or Mme)';

// Template specific strings
$string['context_info'] = 'Context Information';
$string['establishment_context'] = 'Your establishment:';
$string['form_instructions'] = 'Form Instructions';
$string['required_fields'] = 'Required Fields';
$string['form_notes'] = 'Important Notes';
$string['email_username_note'] = 'Email and username must be identical';
$string['password_generation_note'] = 'Password is automatically generated from name and SIREN';
$string['establishment_inheritance_note'] = 'New user will inherit your establishment information';
$string['rh_delegue_note'] = 'Check if user should have training management privileges';
$string['available_functions'] = 'Available Functions';
$string['actions'] = 'Actions';

// CSV Export specific
$string['csv_username'] = 'Username';
$string['csv_civilite'] = 'Title';
$string['csv_firstname'] = 'First Name';
$string['csv_lastname'] = 'Last Name';
$string['csv_email'] = 'Email';
$string['csv_fonction'] = 'Function';
$string['csv_telephone'] = 'Phone';
$string['csv_nom_etab'] = 'Establishment Name';
$string['csv_siren'] = 'SIREN';
$string['csv_region'] = 'Region';
$string['csv_segmentation'] = 'Segmentation';
$string['csv_branche_app'] = 'Applicable Branch';
$string['csv_num_adherent'] = 'Member Number';
$string['csv_rh_delegue'] = 'HR Delegate';
$string['csv_account_type'] = 'Account Type';
$string['csv_creation_date'] = 'Creation Date';

// CSV Upload functionality
$string['csv_upload_title'] = 'CSV File Upload';
$string['csv_upload_header'] = 'Upload CSV File';
$string['csv_upload_instructions'] = 'Upload a CSV file to import or update user data. Please ensure your file follows the required format.';
$string['csv_file'] = 'CSV File';
$string['csv_file_help'] = 'Select a CSV file with user data. Maximum file size is 10MB.';
$string['overwrite_existing'] = 'Overwrite existing file';
$string['overwrite_existing_help'] = 'Check this option to overwrite an existing file with the same name.';
$string['preview_mode'] = 'Preview mode';
$string['preview_mode_help'] = 'Process the file without making actual changes (recommended for first upload).';
$string['upload_csv'] = 'Upload CSV';
$string['file_too_large'] = 'File is too large. Maximum allowed size is 10MB.';
$string['invalid_file_type'] = 'Invalid file type. Only CSV files are allowed.';
$string['invalid_filename_chars'] = 'Filename contains invalid characters. Only letters, numbers, dots, underscores and hyphens are allowed.';
$string['no_file_uploaded'] = 'No file was uploaded.';
$string['upload_processing_error'] = 'Error processing upload: {$a}';
$string['csv_processed_successfully'] = 'CSV file processed successfully.';
$string['csv_uploaded_successfully'] = 'CSV file uploaded successfully.';

// CSV Processing
$string['empty_csv_file'] = 'The CSV file is empty or contains no valid data.';
$string['csv_file_too_large'] = 'CSV file is too large (maximum 10MB allowed).';
$string['invalid_csv_extension'] = 'File must have .csv extension.';
$string['invalid_filename_characters'] = 'Filename contains invalid characters.';
$string['missing_required_column'] = 'Missing required column: {$a}';
$string['empty_required_field'] = 'Empty required field \'{$a->field}\' on line {$a->line}';
$string['invalid_email_format_line'] = 'Invalid email format on line {$a}';
$string['invalid_name_format_line'] = 'Invalid {$a->field} format on line {$a->line}';
$string['cannot_create_upload_dir'] = 'Cannot create upload directory.';
$string['file_already_exists'] = 'File {$a} already exists. Check overwrite option to replace it.';
$string['cannot_save_file'] = 'Cannot save uploaded file.';
$string['file_save_error'] = 'Error saving file: {$a}';
$string['csv_processing_error'] = 'CSV processing error: {$a}';

// User Deletion functionality
$string['deletion_preview'] = 'Deletion Preview';
$string['preview_deletions'] = 'Preview Deletions';
$string['execute_deletions'] = 'Execute Deletions';
$string['download_template'] = 'Download Template';
$string['no_csv_users_found'] = 'No users found from CSV import data.';
$string['deletion_process_error'] = 'Error during deletion process: {$a}';
$string['no_csv_data_for_deletion'] = 'No CSV import data found. Please upload and process a CSV file first.';
$string['no_opco_users_found'] = 'No OPCO users found in the system.';
$string['validation_error'] = 'Validation error: {$a}';
$string['preview_error'] = 'Error generating preview: {$a}';
$string['deletion_not_confirmed'] = 'Deletion operation was not confirmed.';
$string['deletion_execution_error'] = 'Error executing deletions: {$a}';
$string['deletions_completed'] = '{$a} user(s) have been successfully deleted.';
$string['users_will_be_deleted'] = '{$a} user(s) will be deleted from the system.';
$string['no_users_to_delete'] = 'No users need to be deleted based on the current CSV data.';
$string['confirm_deletion_checkbox'] = 'I understand that this action will permanently delete the listed users and cannot be undone.';
$string['confirm_execute_deletions'] = 'Are you sure you want to execute the deletion? This action cannot be undone.';

// Template and instructions
$string['instructions'] = 'Instructions';
$string['csv_format_info'] = 'CSV file must use semicolon (;) as separator and UTF-8 encoding.';
$string['csv_encoding_info'] = 'Ensure your file is saved in UTF-8 encoding to avoid character issues.';
$string['csv_separator_info'] = 'Use semicolons (;) to separate columns, not commas.';
$string['csv_preview_info'] = 'Use preview mode first to check your data before importing.';
$string['processing_results'] = 'Processing Results';
$string['processed_rows_count'] = '{$a} rows were processed successfully.';
$string['data_preview'] = 'Data Preview';
$string['showing_first_rows'] = 'Showing first {$a} rows.';
$string['upload_csv_file'] = 'Upload CSV File';
$string['template_generation_error'] = 'Error generating template: {$a}';

// Additional CSV fields
$string['csv_prenom'] = 'First Name';
$string['csv_nom'] = 'Last Name';

// Permissions and access
$string['not_logged_in'] = 'You must be logged in to access this feature.';
$string['guest_not_allowed'] = 'Guest users cannot access this feature.';

// Database migration functionality
$string['migration_error'] = 'Migration error: {$a}';
$string['table_creation_failed'] = 'Failed to create database table.';
$string['table_creation_error'] = 'Error creating table: {$a}';
$string['no_csv_data_found'] = 'No CSV data found for processing.';
$string['csv_update_error'] = 'Error updating users from CSV: {$a}';
$string['user_processing_error'] = 'Error processing user: {$a}';
$string['migration_sql_failed'] = 'Migration SQL execution failed.';
$string['migration_execution_error'] = 'Error executing migration: {$a}';
$string['missing_table'] = 'Missing required table: {$a}';
$string['csv_temp_table_missing'] = 'CSV temporary table does not exist.';
$string['schema_validation_error'] = 'Schema validation error: {$a}';

// Additional strings for user deletion interface
$string['users_to_delete'] = 'Users to Delete';
$string['status'] = 'Status';
$string['opco_user'] = 'OPCO User';
$string['local_user'] = 'Local User';
$string['confirm_deletion'] = 'I confirm that I want to delete these users';
$string['execute_deletion'] = 'Execute Deletion';

// Export interface strings
$string['export_users'] = 'Export Users';
$string['export_description'] = 'Export user data to CSV format for analysis or backup purposes.';
$string['export_preview'] = 'Export Preview';
$string['users_available_for_export'] = '{$a} users available for export';
$string['showing_preview_of_total'] = 'Showing {$a->preview} of {$a->total} users';
$string['download_csv'] = 'Download CSV';
$string['back_to_user_management'] = 'Back to User Management';
$string['no_establishment_for_export'] = 'No establishment data found for export';
$string['no_users_to_export'] = 'No users found to export';
$string['export_failed'] = 'Export failed';

// Additional validation strings
$string['invalid_email_format'] = 'Invalid email format';
$string['invalid_telephone_format'] = 'Invalid telephone format';
$string['invalid_name_format'] = 'Invalid name format for {$a}';
$string['function_required'] = 'Function selection is required';
$string['invalid_characters_detected'] = 'Invalid characters detected in {$a}';
$string['invalid_civilite'] = 'Invalid civility value';

// CSV processing strings
$string['empty_csv_file'] = 'CSV file is empty';
$string['csv_file_too_large'] = 'CSV file is too large';
$string['invalid_csv_extension'] = 'Invalid CSV file extension';
$string['invalid_filename_characters'] = 'Filename contains invalid characters';
$string['missing_required_column'] = 'Missing required column: {$a}';
$string['invalid_email_format_line'] = 'Invalid email format on line {$a}';
$string['empty_required_field'] = 'Empty required field "{$a->field}" on line {$a->line}';
$string['invalid_name_format_line'] = 'Invalid name format for "{$a->field}" on line {$a->line}';
$string['cannot_create_upload_dir'] = 'Cannot create upload directory';
$string['file_already_exists'] = 'File already exists: {$a}';
$string['cannot_save_file'] = 'Cannot save file';
$string['file_save_error'] = 'File save error: {$a}';

// Additional missing strings
$string['user_not_found'] = 'User not found';
$string['invalid_action'] = 'Invalid action specified';
$string['cancelled'] = 'Operation cancelled';
$string['import'] = 'Import';
$string['export'] = 'Export';
$string['actions'] = 'Actions';

// Additional CSV template-specific strings
$string['template_download'] = 'Template Download';
$string['template_download_help'] = 'Download a CSV template with the correct format for importing user data.';
$string['upload_requirements'] = 'Upload Requirements';
$string['csv_format_only'] = 'CSV format only';
$string['max_file_size'] = 'Maximum file size';
$string['semicolon_separator'] = 'Semicolon separator (;)';
$string['utf8_encoding'] = 'UTF-8 encoding';
$string['csv_preview_title'] = 'CSV Preview';
$string['processed_count'] = '{$a} rows processed';
$string['row_number'] = 'Row #';
$string['valid'] = 'Valid';
$string['csv_file_saved'] = 'CSV file has been saved and is ready for processing.';
$string['process_csv'] = 'Process CSV File';
$string['preview_mode_notice'] = 'This is a preview only. No data has been saved to the database.';
$string['back_to_upload'] = 'Back to Upload';
$string['no_valid_data'] = 'No valid data found in the CSV file.';

// Database exception error strings
$string['error_user_creation_failed'] = 'Failed to create user';
$string['error_user_update_failed'] = 'Failed to update user';
$string['error_user_deletion_failed'] = 'Failed to delete user';
$string['error_data_retrieval_failed'] = 'Failed to retrieve data';
$string['error_transaction_failed'] = 'Database transaction failed';
$string['error_database_operation_failed'] = 'Database operation failed';

// Validation exception error strings
$string['error_required_fields_missing'] = 'Required fields are missing';
$string['error_invalid_field_format'] = 'Invalid field format';
$string['error_constraint_violation'] = 'Constraint violation';
$string['error_duplicate_entry'] = 'Duplicate entry found';
$string['error_field_length_invalid'] = 'Invalid field length';
$string['error_invalid_field_type'] = 'Invalid field type';
$string['error_validation_failed'] = 'Validation failed';
$string['error_system_failure'] = 'System failure occurred';
$string['error_unknown_failure'] = 'Unknown error occurred';

// Additional validation strings
$string['error_field_required'] = 'This field is required';
$string['error_invalid_format'] = 'Invalid format: {$a}';
$string['error_duplicate_value'] = 'This value already exists';

// Additional user-related strings
$string['user_created_success'] = 'User created successfully';
$string['user_updated_success'] = 'User updated successfully';
$string['user_deleted_success'] = 'User deleted successfully';
$string['user_create_failed'] = 'Failed to create user';
$string['user_update_failed'] = 'Failed to update user';
$string['user_delete_failed'] = 'Failed to delete user';
$string['no_permission_edit'] = 'You do not have permission to edit this user';
$string['no_permission_delete'] = 'You do not have permission to delete this user';

// Field name strings for validation
$string['username'] = 'Username';
$string['email'] = 'Email';
$string['firstname'] = 'First Name';
$string['lastname'] = 'Last Name';
$string['civility'] = 'Title';
$string['function'] = 'Function';
$string['establishment_name'] = 'Establishment Name';
$string['telephone'] = 'Telephone';
$string['address'] = 'Address';
$string['postalcode'] = 'Postal Code';
$string['city'] = 'City';
$string['country'] = 'Country';

// Form section headers
$string['personal_information'] = 'Personal Information';
$string['company_information'] = 'Company Information';
$string['address_information'] = 'Address Information';

// New form field labels
$string['siren'] = 'SIREN';
$string['region'] = 'Region';
$string['segmentation'] = 'Segmentation';
$string['branche_app'] = 'Application Branch';
$string['num_adherent'] = 'Member Number';

// Validation strings
$string['establishment_required'] = 'Please select an establishment';
$string['region_required'] = 'Please select a region';

// Pagination strings
$string['showing_entries'] = 'Showing {$a->start} to {$a->end} of {$a->total} entries';
$string['pagination_navigation'] = 'Pagination Navigation';
$string['first_page'] = 'First page';
$string['previous_page'] = 'Previous page';
$string['next_page'] = 'Next page';
$string['last_page'] = 'Last page';

// Custom Field Management strings
$string['custom_field_management'] = 'Custom Field Management';
$string['custom_field_config'] = 'Field Configuration';
$string['custom_field_config_description'] = 'Configure which custom profile fields are visible in user forms and their behavior.';
$string['show_in_form'] = 'Show in form';
$string['auto_populate'] = 'Auto-populate';
$string['plugin_required'] = 'Required';
$string['no_custom_fields_found'] = 'No custom profile fields have been created in this Moodle site.';
$string['error_loading_fields'] = 'Error loading custom profile fields';
$string['error_saving_config'] = 'Error saving field configuration';
$string['field_configuration_help'] = 'Configure field behavior: Show in form (visible to users), Auto-populate (pre-fill with existing data), Required (validation)';
$string['changessaved'] = 'Changes saved successfully';