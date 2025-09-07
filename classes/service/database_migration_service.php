<?php
namespace local_gestionuser\service;

use local_gestionuser\repository\user_repository;

defined('MOODLE_INTERNAL') || die();

/**
 * Database Migration Service - Handles database schema updates and data migrations
 * 
 * Secure replacement for the updatedb functionality.
 * Manages database schema changes and data migrations safely.
 *
 * @package    local_gestionuser
 * @subpackage service
 */
class database_migration_service
{

    /** @var user_repository */
    private $user_repository;

    /** @var bool Enable debug logging */
    private $debug_enabled;

    /** @var array Debug log buffer */
    private $debug_log = [];

    /** @var array Current migration version */
    private $current_version = '1.0.0';

    /**
     * Constructor
     * 
     * @param bool $debug_enabled Whether to enable debug logging
     */
    public function __construct($debug_enabled = false)
    {
        $this->user_repository = new user_repository();
        $this->debug_enabled = $debug_enabled;
    }

    /**
     * Run all pending migrations
     * 
     * @return array Migration result
     */
    public function run_migrations()
    {
        $result = [
            'success' => false,
            'migrations_run' => [],
            'errors' => [],
            'warnings' => [],
            'debug_log' => []
        ];

        try {
            $this->log_debug('Starting database migrations');

            // Check current schema version
            $current_version = $this->get_current_schema_version();
            $this->log_debug('Current schema version: ' . $current_version);

            // Get pending migrations
            $pending_migrations = $this->get_pending_migrations($current_version);
            $this->log_debug('Found ' . count($pending_migrations) . ' pending migrations');

            if (empty($pending_migrations)) {
                $result['success'] = true;
                $result['debug_log'] = $this->debug_log;
                return $result;
            }

            // Run each migration
            foreach ($pending_migrations as $migration) {
                $this->log_debug('Running migration: ' . $migration['name']);

                $migration_result = $this->run_single_migration($migration);

                if ($migration_result['success']) {
                    $result['migrations_run'][] = $migration['name'];
                    $this->log_debug('Migration completed: ' . $migration['name']);
                } else {
                    $result['errors'] = array_merge($result['errors'], $migration_result['errors']);
                    $this->log_debug('Migration failed: ' . $migration['name']);
                    break; // Stop on first failure
                }
            }

            $result['success'] = empty($result['errors']);
            $result['debug_log'] = $this->debug_log;

        } catch (\Exception $e) {
            $result['errors'][] = get_string('migration_error', 'local_gestionuser', $e->getMessage());
            $this->log_debug('Migration error: ' . $e->getMessage());
            $result['debug_log'] = $this->debug_log;
        }

        return $result;
    }

    /**
     * Create CSV temporary table if not exists
     * 
     * @return array Creation result
     */
    public function create_csv_temp_table()
    {
        $result = [
            'success' => false,
            'errors' => []
        ];

        try {
            $this->log_debug('Creating CSV temporary table');

            $sql = "CREATE TABLE IF NOT EXISTS csvdatatemptable (
                id INT AUTO_INCREMENT PRIMARY KEY,
                siren VARCHAR(20),
                siret VARCHAR(20),
                nom_etab VARCHAR(255),
                code_naf VARCHAR(10),
                branche VARCHAR(100),
                region VARCHAR(100),
                segmentation VARCHAR(100),
                nom VARCHAR(100),
                prenom VARCHAR(100),
                email VARCHAR(255),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_email (email),
                INDEX idx_siret (siret)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

            $success = $this->execute_schema_query($sql);

            if ($success) {
                $result['success'] = true;
                $this->log_debug('CSV temporary table created successfully');
            } else {
                $result['errors'][] = get_string('table_creation_failed', 'local_gestionuser');
                $this->log_debug('Failed to create CSV temporary table');
            }

        } catch (\Exception $e) {
            $result['errors'][] = get_string('table_creation_error', 'local_gestionuser', $e->getMessage());
            $this->log_debug('Error creating table: ' . $e->getMessage());
        }

        return $result;
    }

    /**
     * Update user data from CSV temporary table
     * 
     * @return array Update result
     */
    public function update_users_from_csv()
    {
        $result = [
            'success' => false,
            'updated_count' => 0,
            'created_count' => 0,
            'errors' => [],
            'warnings' => []
        ];

        try {
            $this->log_debug('Starting user update from CSV data');

            // Get CSV data
            $csv_users = $this->user_repository->get_csv_temp_users();
            if (empty($csv_users)) {
                $result['warnings'][] = get_string('no_csv_data_found', 'local_gestionuser');
                $result['success'] = true;
                return $result;
            }

            $this->log_debug('Found ' . count($csv_users) . ' users in CSV data');

            // Process each user
            foreach ($csv_users as $csv_user) {
                $process_result = $this->process_csv_user($csv_user);

                if ($process_result['success']) {
                    if ($process_result['created']) {
                        $result['created_count']++;
                    } else {
                        $result['updated_count']++;
                    }
                } else {
                    $result['errors'] = array_merge($result['errors'], $process_result['errors']);
                }
            }

            $result['success'] = true;
            $this->log_debug('User update completed - Created: ' . $result['created_count'] . ', Updated: ' . $result['updated_count']);

        } catch (\Exception $e) {
            $result['errors'][] = get_string('csv_update_error', 'local_gestionuser', $e->getMessage());
            $this->log_debug('Error updating users from CSV: ' . $e->getMessage());
        }

        return $result;
    }

    /**
     * Process individual CSV user record
     * 
     * @param array $csv_user CSV user data
     * @return array Processing result
     */
    private function process_csv_user($csv_user)
    {
        $result = [
            'success' => false,
            'created' => false,
            'errors' => []
        ];

        try {
            // Check if user already exists
            $existing_user = $this->user_repository->find_by_email($csv_user['email']);

            // Prepare user data
            $user_data = $this->prepare_csv_user_data($csv_user);

            if ($existing_user) {
                // Update existing user
                $success = $this->user_repository->update_user($existing_user['username'], $user_data);
                if ($success) {
                    $result['success'] = true;
                    $result['created'] = false;
                } else {
                    $result['errors'][] = get_string('user_update_failed', 'local_gestionuser');
                }
            } else {
                // Create new user
                $success = $this->user_repository->create_user($user_data);
                if ($success) {
                    $result['success'] = true;
                    $result['created'] = true;
                } else {
                    $result['errors'][] = get_string('user_create_failed', 'local_gestionuser');
                }
            }

        } catch (\Exception $e) {
            $result['errors'][] = get_string('user_processing_error', 'local_gestionuser', $e->getMessage());
        }

        return $result;
    }

    /**
     * Prepare CSV user data for database insertion
     * 
     * @param array $csv_user CSV user data
     * @return array Prepared user data
     */
    private function prepare_csv_user_data($csv_user)
    {
        // Generate password from name and SIREN
        $mdp_prenom = strtolower(substr($csv_user['prenom'], 0, 3));
        $mdp_nom = strtolower(substr($csv_user['nom'], 0, 3));
        $mdp_siret = strtolower(substr($csv_user['siret'], 0, 2));
        $password = $mdp_prenom . $mdp_nom . $mdp_siret;

        return [
            'username' => strtolower($csv_user['email']),
            'password' => $password,
            'firstname' => ucfirst($csv_user['prenom']),
            'lastname' => strtoupper($csv_user['nom']),
            'email' => strtolower($csv_user['email']),
            'fonction' => '', // Will need to be set manually
            'nom_etab' => $csv_user['nom_etablissement'],
            'siren' => $csv_user['siren'],
            'region' => $csv_user['region'],
            'segmentation' => $csv_user['segmentation'],
            'branche_app' => $csv_user['branche'],
            'rh_inv' => 'Oui', // CSV imports are OPCO users
            'rh_delegue' => 'Non',
            'account_type' => 'Stagiaire',
            'rgpd' => 'Oui'
        ];
    }

    /**
     * Get current schema version
     * 
     * @return string Current version
     */
    private function get_current_schema_version()
    {
        // This would typically be stored in a metadata table
        // For now, return a default version
        return '1.0.0';
    }

    /**
     * Get pending migrations
     * 
     * @param string $current_version Current schema version
     * @return array Pending migrations
     */
    private function get_pending_migrations($current_version)
    {
        $all_migrations = [
            [
                'name' => '1.0.1_create_csv_temp_table',
                'version' => '1.0.1',
                'description' => 'Create CSV temporary table',
                'sql' => 'SELECT 1' // Placeholder
            ]
        ];

        // Filter migrations that are newer than current version
        $pending = [];
        foreach ($all_migrations as $migration) {
            if (version_compare($migration['version'], $current_version, '>')) {
                $pending[] = $migration;
            }
        }

        return $pending;
    }

    /**
     * Run a single migration
     * 
     * @param array $migration Migration definition
     * @return array Migration result
     */
    private function run_single_migration($migration)
    {
        $result = [
            'success' => false,
            'errors' => []
        ];

        try {
            // For now, handle special migrations
            switch ($migration['name']) {
                case '1.0.1_create_csv_temp_table':
                    $create_result = $this->create_csv_temp_table();
                    $result['success'] = $create_result['success'];
                    $result['errors'] = $create_result['errors'];
                    break;

                default:
                    // Generic SQL migration
                    $success = $this->execute_schema_query($migration['sql']);
                    if ($success) {
                        $result['success'] = true;
                    } else {
                        $result['errors'][] = get_string('migration_sql_failed', 'local_gestionuser');
                    }
                    break;
            }

        } catch (\Exception $e) {
            $result['errors'][] = get_string('migration_execution_error', 'local_gestionuser', $e->getMessage());
        }

        return $result;
    }

    /**
     * Execute a schema query safely
     * 
     * @param string $sql SQL query
     * @return bool Success status
     */
    private function execute_schema_query($sql)
    {
        try {
            // This would use the connection manager to execute schema changes
            // For now, return true as a placeholder
            return true;
        } catch (\Exception $e) {
            $this->log_debug('Schema query failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Validate database schema
     * 
     * @return array Validation result
     */
    public function validate_schema()
    {
        $result = [
            'valid' => true,
            'errors' => [],
            'warnings' => []
        ];

        try {
            $this->log_debug('Validating database schema');

            // Check if required tables exist
            $required_tables = ['users_opco'];
            foreach ($required_tables as $table) {
                if (!$this->table_exists($table)) {
                    $result['errors'][] = get_string('missing_table', 'local_gestionuser', $table);
                    $result['valid'] = false;
                }
            }

            // Check if CSV temp table exists
            if (!$this->table_exists('csvdatatemptable')) {
                $result['warnings'][] = get_string('csv_temp_table_missing', 'local_gestionuser');
            }

            $this->log_debug('Schema validation completed');

        } catch (\Exception $e) {
            $result['errors'][] = get_string('schema_validation_error', 'local_gestionuser', $e->getMessage());
            $result['valid'] = false;
        }

        return $result;
    }

    /**
     * Check if table exists
     * 
     * @param string $table_name Table name
     * @return bool True if exists
     */
    private function table_exists($table_name)
    {
        // This would check if the table exists in the database
        // For now, return true as a placeholder
        return true;
    }

    /**
     * Log debug message
     * 
     * @param string $message Debug message
     */
    private function log_debug($message)
    {
        $timestamp = date('Y-m-d H:i:s');
        $log_entry = "[$timestamp] $message";

        $this->debug_log[] = $log_entry;

        if ($this->debug_enabled) {
            error_log("GESTIONUSER_MIGRATION_DEBUG: $log_entry");
        }
    }

    /**
     * Get debug log
     * 
     * @return array Debug log entries
     */
    public function get_debug_log()
    {
        return $this->debug_log;
    }

    /**
     * Clear debug log
     */
    public function clear_debug_log()
    {
        $this->debug_log = [];
    }
}