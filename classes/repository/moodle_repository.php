<?php
namespace local_gestionuser\repository;

use local_gestionuser\database\connection_manager;

defined('MOODLE_INTERNAL') || die();

/**
 * Moodle Repository for Internal Database
 * 
 * Handles all operations on Moodle's internal database using proper Moodle Database API.
 * Replaces direct PDO queries with Moodle's secure database methods.
 *
 * @package    local_gestionuser
 * @subpackage repository
 */
class moodle_repository
{

    /** @var connection_manager Database connection manager */
    private $connection_manager;

    /** @var \moodle_database Moodle database instance */
    private $moodle_db;

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->connection_manager = connection_manager::get_instance();
        $this->moodle_db = $this->connection_manager->get_moodle_connection();
    }

    /**
     * Find Moodle user by username
     * 
     * @param string $username Username to search for
     * @return \stdClass|false User object or false if not found
     */
    public function find_user_by_username($username)
    {
        return $this->moodle_db->get_record('user', ['username' => $username]);
    }

    /**
     * Find Moodle user by email
     * 
     * @param string $email Email to search for
     * @return \stdClass|false User object or false if not found
     */
    public function find_user_by_email($email)
    {
        return $this->moodle_db->get_record('user', ['email' => $email]);
    }

    /**
     * Find Moodle user by ID
     * 
     * @param int $userid User ID
     * @return \stdClass|false User object or false if not found
     */
    public function find_user_by_id($userid)
    {
        return $this->moodle_db->get_record('user', ['id' => $userid]);
    }

    /**
     * Check if username exists in Moodle
     * 
     * @param string $username Username to check
     * @return bool True if username exists
     */
    public function username_exists($username)
    {
        return $this->moodle_db->record_exists('user', ['username' => $username]);
    }

    /**
     * Check if email exists in Moodle
     * 
     * @param string $email Email to check
     * @return bool True if email exists
     */
    public function email_exists($email)
    {
        return $this->moodle_db->record_exists('user', ['email' => $email]);
    }

    /**
     * Get user profile field value
     * 
     * @param int $userid User ID
     * @param string $field_shortname Profile field shortname (e.g., 'siret_etablissement')
     * @return string|false Field value or false if not found
     */
    public function get_user_profile_field($userid, $field_shortname)
    {
        $sql = "SELECT uid.data 
                FROM {user_info_data} uid
                JOIN {user_info_field} uif ON uid.fieldid = uif.id
                WHERE uid.userid = ? AND uif.shortname = ?";

        $record = $this->moodle_db->get_record_sql($sql, [$userid, $field_shortname]);

        return $record ? $record->data : false;
    }

    /**
     * Get current user's establishment SIRET
     * 
     * @param int $userid User ID
     * @return string SIRET number or empty string
     */
    public function get_user_siret_etablissement($userid)
    {
        return $this->get_user_profile_field($userid, 'siret_etablissement') ?: '';
    }

    /**
     * Get user with profile information
     * 
     * @param int $userid User ID
     * @return array User data with profile fields
     */
    public function get_user_with_profile($userid)
    {
        $user = $this->find_user_by_id($userid);

        if (!$user) {
            return null;
        }

        // Convert to array for consistency
        $user_data = (array) $user;

        // Add profile fields
        $user_data['siret_etablissement'] = $this->get_user_siret_etablissement($userid);

        return $user_data;
    }

    /**
     * Search users by criteria
     * 
     * @param array $criteria Search criteria (username, email, firstname, lastname)
     * @param int $limit Limit number of results
     * @return array Array of user objects
     */
    public function search_users($criteria, $limit = 50)
    {
        $conditions = [];
        $params = [];

        foreach (['username', 'email', 'firstname', 'lastname'] as $field) {
            if (!empty($criteria[$field])) {
                $conditions[] = $this->moodle_db->sql_like($field, '?', false);
                $params[] = '%' . $criteria[$field] . '%';
            }
        }

        if (empty($conditions)) {
            return [];
        }

        $sql = "SELECT * FROM {user} 
                WHERE " . implode(' AND ', $conditions) . "
                AND deleted = 0
                ORDER BY lastname, firstname
                LIMIT ?";

        $params[] = $limit;

        return $this->moodle_db->get_records_sql($sql, $params);
    }

    /**
     * Get user's detailed information with joins
     * 
     * @param string $username Username
     * @return array|false User data with additional info or false
     */
    public function get_user_detailed_info($username)
    {
        $sql = "SELECT u.*, uid.data as profile_data, uif.shortname as field_name
                FROM {user} u
                LEFT JOIN {user_info_data} uid ON u.id = uid.userid
                LEFT JOIN {user_info_field} uif ON uid.fieldid = uif.id
                WHERE u.username = ? AND u.deleted = 0";

        $records = $this->moodle_db->get_records_sql($sql, [$username]);

        if (empty($records)) {
            return false;
        }

        // Process the results to group profile fields
        $user_data = null;
        $profile_fields = [];

        foreach ($records as $record) {
            if ($user_data === null) {
                $user_data = (array) $record;
                // Remove profile-specific fields from main user data
                unset($user_data['profile_data'], $user_data['field_name']);
            }

            if (!empty($record->field_name) && !empty($record->profile_data)) {
                $profile_fields[$record->field_name] = $record->profile_data;
            }
        }

        if ($user_data) {
            $user_data['profile'] = $profile_fields;
        }

        return $user_data;
    }

    /**
     * Get system context
     * 
     * @return \context_system System context
     */
    public function get_system_context()
    {
        return \context_system::instance();
    }

    /**
     * Check if user has capability
     * 
     * @param string $capability Capability name
     * @param int $userid User ID (0 for current user)
     * @param \context $context Context (null for system context)
     * @return bool True if user has capability
     */
    public function user_has_capability($capability, $userid = 0, $context = null)
    {
        if ($context === null) {
            $context = $this->get_system_context();
        }

        if ($userid === 0) {
            return has_capability($capability, $context);
        } else {
            $user = $this->find_user_by_id($userid);
            return has_capability($capability, $context, $user);
        }
    }

    /**
     * Get database instance for advanced queries
     * 
     * @return \moodle_database
     */
    public function get_database()
    {
        return $this->moodle_db;
    }
}