<?php
namespace local_gestionuser\repository;

use local_gestionuser\database\connection_manager;
use local_gestionuser\exception\database_exception;

defined('MOODLE_INTERNAL') || die();

/**
 * User Repository for External Database
 * 
 * Handles all operations on the users_opco table in external database.
 * Replaces the dangerous SQL injection queries from the original code.
 *
 * @package    local_gestionuser
 * @subpackage repository
 */
class user_repository
{

    /** @var connection_manager Database connection manager */
    private $connection_manager;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->connection_manager = connection_manager::get_instance();
    }

    /**
     * Find user by username
     * 
     * @param string $username User username/email
     * @return array|false User data or false if not found
     */
    public function find_by_username($username)
    {
        $sql = "SELECT * FROM users_opco WHERE username = ?";
        $stmt = $this->connection_manager->execute_external_query($sql, [$username]);
        return $stmt->fetch();
    }

    /**
     * Find user by email
     * 
     * @param string $email User email
     * @return array|false User data or false if not found
     */
    public function find_by_email($email)
    {
        $sql = "SELECT * FROM users_opco WHERE email = ?";
        $stmt = $this->connection_manager->execute_external_query($sql, [$email]);
        return $stmt->fetch();
    }

    /**
     * Get all users for specific establishments
     * 
     * @param array $establishment_names Array of establishment names
     * @param string $current_username Current user's username to exclude
     * @return array Array of user records
     */
    public function get_users_by_establishments($establishment_names, $current_username = '')
    {
        if (empty($establishment_names)) {
            return [];
        }

        // Build LIKE conditions for each establishment
        $like_conditions = [];
        $params = [];

        foreach ($establishment_names as $index => $establishment) {
            $like_conditions[] = "nom_etab LIKE ?";
            $params[] = '%' . $establishment . '%';
        }

        $sql = "SELECT * FROM users_opco 
                WHERE (" . implode(" OR ", $like_conditions) . ") 
                AND rh_inv = 'Non'";

        if (!empty($current_username)) {
            $sql .= " AND username != ?";
            $params[] = $current_username;
        }

        $sql .= " ORDER BY lastname, firstname";

        $stmt = $this->connection_manager->execute_external_query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Get paginated users for specific establishments
     * 
     * @param array $establishment_names Array of establishment names
     * @param string $current_username Current user's username to exclude
     * @param int $limit Number of records per page
     * @param int $offset Starting record offset
     * @return array Array of user records
     */
    public function get_users_by_establishments_paginated($establishment_names, $current_username = '', $limit = 15, $offset = 0)
    {
        if (empty($establishment_names)) {
            return [];
        }

        // Build LIKE conditions for each establishment
        $like_conditions = [];
        $params = [];

        foreach ($establishment_names as $index => $establishment) {
            $like_conditions[] = "nom_etab LIKE ?";
            $params[] = '%' . $establishment . '%';
        }

        $sql = "SELECT * FROM users_opco 
                WHERE (" . implode(" OR ", $like_conditions) . ") 
                AND rh_inv = 'Non'";

        if (!empty($current_username)) {
            $sql .= " AND username != ?";
            $params[] = $current_username;
        }

        $sql .= " ORDER BY lastname, firstname LIMIT ? OFFSET ?";
        $params[] = $limit;
        $params[] = $offset;

        $stmt = $this->connection_manager->execute_external_query($sql, $params);
        return $stmt->fetchAll();
    }

    /**
     * Count total users for specific establishments
     * 
     * @param array $establishment_names Array of establishment names
     * @param string $current_username Current user's username to exclude
     * @return int Total count of users
     */
    public function count_users_by_establishments($establishment_names, $current_username = '')
    {
        if (empty($establishment_names)) {
            return 0;
        }

        // Build LIKE conditions for each establishment
        $like_conditions = [];
        $params = [];

        foreach ($establishment_names as $index => $establishment) {
            $like_conditions[] = "nom_etab LIKE ?";
            $params[] = '%' . $establishment . '%';
        }

        $sql = "SELECT COUNT(*) as total FROM users_opco 
                WHERE (" . implode(" OR ", $like_conditions) . ") 
                AND rh_inv = 'Non'";

        if (!empty($current_username)) {
            $sql .= " AND username != ?";
            $params[] = $current_username;
        }

        $stmt = $this->connection_manager->execute_external_query($sql, $params);
        $result = $stmt->fetch();
        return (int) $result['total'];
    }

    /**
     * Create new user with dynamic query building
     * 
     * @param array $user_data User data (only populated fields)
     * @return bool Success status
     * @throws database_exception If database operation fails
     */
    public function create_user($user_data)
    {
        // Filter out empty values and sanitize data
        $clean_data = $this->sanitize_user_data($user_data);

        // Build dynamic INSERT query
        $query_result = $this->build_insert_query($clean_data);

        try {
            $stmt = $this->connection_manager->execute_external_query($query_result['sql'], $query_result['params']);
            return true;
        } catch (\PDOException $e) {
            throw database_exception::from_pdo_exception(
                $e,
                database_exception::CONTEXT_CREATE,
                $query_result['sql'],
                $query_result['params']
            );
        } catch (\Exception $e) {
            throw new database_exception(
                'User creation failed: ' . $e->getMessage(),
                database_exception::CONTEXT_CREATE,
                $query_result['sql'],
                $query_result['params'],
                database_exception::SEVERITY_ERROR,
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Update existing user with proper UPDATE query
     * 
     * @param string $username Username to update
     * @param array $user_data Updated user data
     * @return bool Success status
     * @throws database_exception If database operation fails
     */
    public function update_user($username, $user_data)
    {
        // Filter out empty values and sanitize data
        $clean_data = $this->sanitize_user_data($user_data);

        // Remove username from update data (it shouldn't be updated)
        unset($clean_data['username']);

        if (empty($clean_data)) {
            throw new database_exception(
                'No data provided for update operation',
                database_exception::CONTEXT_UPDATE,
                '',
                [],
                database_exception::SEVERITY_WARNING
            );
        }

        // Build dynamic UPDATE query
        $query_result = $this->build_update_query($username, $clean_data);

        try {
            $stmt = $this->connection_manager->execute_external_query($query_result['sql'], $query_result['params']);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            throw database_exception::from_pdo_exception(
                $e,
                database_exception::CONTEXT_UPDATE,
                $query_result['sql'],
                $query_result['params']
            );
        } catch (\Exception $e) {
            throw new database_exception(
                'User update failed: ' . $e->getMessage(),
                database_exception::CONTEXT_UPDATE,
                $query_result['sql'],
                $query_result['params'],
                database_exception::SEVERITY_ERROR,
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Delete user by username
     * 
     * @param string $username Username to delete
     * @return bool Success status
     * @throws database_exception If database operation fails
     */
    public function delete_user($username)
    {
        $sql = "DELETE FROM users_opco WHERE username = ?";

        try {
            $stmt = $this->connection_manager->execute_external_query($sql, [$username]);
            return $stmt->rowCount() > 0;
        } catch (\PDOException $e) {
            throw database_exception::from_pdo_exception(
                $e,
                database_exception::CONTEXT_DELETE,
                $sql,
                [$username]
            );
        } catch (\Exception $e) {
            throw new database_exception(
                'User deletion failed: ' . $e->getMessage(),
                database_exception::CONTEXT_DELETE,
                $sql,
                [$username],
                database_exception::SEVERITY_ERROR,
                $e->getCode(),
                $e
            );
        }
    }

    /**
     * Check if email is already used by another user
     * 
     * @param string $email Email to check
     * @param string $exclude_username Username to exclude from check (for updates)
     * @return bool True if email exists
     */
    public function email_exists($email, $exclude_username = '')
    {
        $sql = "SELECT COUNT(*) as count FROM users_opco WHERE email = ?";
        $params = [$email];

        if (!empty($exclude_username)) {
            $sql .= " AND username != ?";
            $params[] = $exclude_username;
        }

        $stmt = $this->connection_manager->execute_external_query($sql, $params);
        $result = $stmt->fetch();
        
        return ($result['count'] > 0);
    }


    /**
     * Get all OPCO users (rh_inv = 'Oui')
     * 
     * @return array Array of OPCO users
     */
    public function get_opco_users()
    {
        $sql = "SELECT * FROM users_opco WHERE rh_inv = 'Oui' ORDER BY lastname, firstname";

        try {
            $stmt = $this->connection_manager->execute_external_query($sql, []);
            return $stmt->fetchAll();
        } catch (\Exception $e) {
            throw new \Exception('Failed to retrieve OPCO users: ' . $e->getMessage());
        }
    }

    /**
     * Get users from CSV temporary table
     * 
     * @return array Array of users from CSV import
     */
    public function get_csv_temp_users()
    {
        $sql = "SELECT siren, siret, 
                GROUP_CONCAT(nom_etab, ' ', siret, ' ', code_naf) AS nom_etablissement,
                branche, region, segmentation, nom, prenom, email 
                FROM csvdatatemptable 
                GROUP BY email";

        try {
            $stmt = $this->connection_manager->execute_external_query($sql, []);
            return $stmt->fetchAll();
        } catch (\Exception $e) {
            // If table doesn't exist, return empty array
            if (strpos($e->getMessage(), "doesn't exist") !== false) {
                return [];
            }
            throw new \Exception('Failed to retrieve CSV temp users: ' . $e->getMessage());
        }
    }

    /**
     * Drop CSV temporary table
     * 
     * @return bool Success status
     */
    public function drop_csv_temp_table()
    {
        $sql = "DROP TABLE IF EXISTS csvdatatemptable";

        try {
            $stmt = $this->connection_manager->execute_external_query($sql, []);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Build dynamic INSERT query for provided fields only
     * 
     * @param array $data Sanitized user data
     * @return array Query with SQL and parameters
     */
    private function build_insert_query($data)
    {
        $fields = array_keys($data);
        $placeholders = array_fill(0, count($fields), '?');

        $sql = "INSERT INTO users_opco (" . implode(', ', $fields) . ") VALUES (" . implode(', ', $placeholders) . ")";

        return [
            'sql' => $sql,
            'params' => array_values($data)
        ];
    }

    /**
     * Build dynamic UPDATE query for provided fields only
     * 
     * @param string $username Username to update
     * @param array $data Sanitized user data (excluding username)
     * @return array Query with SQL and parameters
     */
    private function build_update_query($username, $data)
    {
        $fields = array_keys($data);
        $set_clauses = array_map(function ($field) {
            return "$field = ?"; }, $fields);

        $sql = "UPDATE users_opco SET " . implode(', ', $set_clauses) . " WHERE username = ?";

        $params = array_values($data);
        $params[] = $username; // Add username as the WHERE parameter

        return [
            'sql' => $sql,
            'params' => $params
        ];
    }

    /**
     * Sanitize and filter user data
     * 
     * @param array $user_data Raw user data
     * @return array Cleaned data with proper formatting
     */
    private function sanitize_user_data($user_data)
    {
        $clean_data = [];

        // Define allowed fields to prevent SQL injection
        $allowed_fields = [
            'civilite',
            'username',
            'password',
            'firstname',
            'lastname',
            'email',
            'fonction',
            'nom_etab',
            'siren',
            'region',
            'segmentation',
            'branche_app',
            'num_adherent',
            'rh_inv',
            'rh_delegue',
            'account_type',
            'address',
            'postalcode',
            'city',
            'country',
            'address_comp',
            'activity',
            'offer_formation',
            'info_formation',
            'address_facture',
            'postalcode_facture',
            'city_facture',
            'country_facture',
            'address_comp_facture',
            'rgpd',
            'raison',
            'prenom_refclient',
            'nom_refclient',
            'email_refclient',
            'conv_remise',
            'telephone',
            'raison_facture',
            'datefin_remise',
            'ref_id',
            'remise_eligible',
            'telephone_fix',
            'autre_employeur',
            'statut',
            'recommande_par',
            'experience_en_PI',
            'niveau_etudes',
            'experience_formation',
            'prediagnostic_PI',
            'parrain',
            'pass_pi',
            'facile_collaboration',
            'coaching',
            'formation_academie',
            'date_prediagnostic',
            'date_formation_inpi',
            'date_formation_outils',
            'date_formation_observateur',
            'date_audit_pedagogique',
            'session_concern',
            'domain_excellence',
            'zone_intervention',
            'commentaire',
            'statut_dossier',
            'date_validite_document',
            'is_provider'
        ];

        foreach ($user_data as $field => $value) {
            // Only process allowed fields
            if (!in_array($field, $allowed_fields)) {
                continue;
            }

            // Skip empty values (let database handle defaults)
            if ($value === '' || $value === null) {
                continue;
            }

            // Apply field-specific formatting
            switch ($field) {
                case 'username':
                case 'email':
                case 'password':
                    $clean_data[$field] = strtolower(trim($value));
                    break;

                case 'firstname':
                    $clean_data[$field] = ucfirst(trim($value));
                    break;

                case 'lastname':
                    $clean_data[$field] = strtoupper(trim($value));
                    break;

                case 'ref_id':
                    $clean_data[$field] = (int) $value;
                    break;
                default:
                    $clean_data[$field] = trim($value);
            }
        }

        return $clean_data;
    }
    
    /**
     * Sprint 3 Phase 4.1: Create user with atomic transaction
     * 
     * @param array $user_data User data
     * @return bool Success status
     * @throws database_exception If operation fails
     */
    public function create_user_atomic($user_data)
    {
        $this->connection_manager->begin_external_transaction();
        
        try {
            $result = $this->create_user($user_data);
            $this->connection_manager->commit_external_transaction();
            return $result;
        } catch (\Exception $e) {
            $this->connection_manager->rollback_external_transaction();
            throw $e;
        }
    }
    
    /**
     * Sprint 3 Phase 4.1: Create user with rollback on failure
     * 
     * @param array $user_data User data
     * @return bool Success status
     * @throws database_exception If operation fails (with rollback info)
     */
    public function create_user_with_rollback($user_data)
    {
        $this->connection_manager->begin_external_transaction();
        
        try {
            $result = $this->create_user($user_data);
            $this->connection_manager->commit_external_transaction();
            return $result;
        } catch (\Exception $e) {
            $this->connection_manager->rollback_external_transaction();
            
            // Add rollback information to the exception
            if ($e instanceof database_exception) {
                $error_info = $e->get_detailed_error_info();
                $error_info['transaction_rolled_back'] = true;
                
                throw new database_exception(
                    $e->getMessage(),
                    $e->get_operation_context(),
                    $e->get_sql_query(),
                    $e->get_query_parameters(),
                    $e->get_severity(),
                    $e->getCode(),
                    $e
                );
            }
            
            throw $e;
        }
    }
    
    /**
     * Sprint 3 Phase 4.1: Create multiple users in bulk transaction
     * 
     * @param array $users_data Array of user data arrays
     * @return int Number of users created
     * @throws database_exception If operation fails
     */
    public function create_users_bulk_transaction($users_data)
    {
        if (empty($users_data)) {
            return 0;
        }
        
        $this->connection_manager->begin_external_transaction();
        $created_count = 0;
        
        try {
            foreach ($users_data as $user_data) {
                $this->create_user($user_data);
                $created_count++;
            }
            
            $this->connection_manager->commit_external_transaction();
            return $created_count;
        } catch (\Exception $e) {
            $this->connection_manager->rollback_external_transaction();
            
            throw new database_exception(
                "Bulk user creation failed after creating $created_count users: " . $e->getMessage(),
                database_exception::CONTEXT_CREATE,
                '',
                ['users_processed' => $created_count, 'total_users' => count($users_data)],
                database_exception::SEVERITY_ERROR,
                $e->getCode(),
                $e
            );
        }
    }
    
    /**
     * Sprint 3 Phase 4.1: Update user with atomic transaction
     * 
     * @param string $username Username to update
     * @param array $user_data Updated user data
     * @return bool Success status
     * @throws database_exception If operation fails
     */
    public function update_user_atomic($username, $user_data)
    {
        $this->connection_manager->begin_external_transaction();
        
        try {
            $result = $this->update_user($username, $user_data);
            $this->connection_manager->commit_external_transaction();
            return $result;
        } catch (\Exception $e) {
            $this->connection_manager->rollback_external_transaction();
            throw $e;
        }
    }
    
    /**
     * Sprint 3 Phase 4.1: Delete user with atomic transaction
     * 
     * @param string $username Username to delete
     * @return bool Success status
     * @throws database_exception If operation fails
     */
    public function delete_user_atomic($username)
    {
        $this->connection_manager->begin_external_transaction();
        
        try {
            $result = $this->delete_user($username);
            $this->connection_manager->commit_external_transaction();
            return $result;
        } catch (\Exception $e) {
            $this->connection_manager->rollback_external_transaction();
            throw $e;
        }
    }
}