# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is `local_gestionuser`, a Moodle local plugin for managing INPI (Institut National de la Propriété Industrielle) training collaborators and trainees. The plugin integrates with external OPCO systems and provides user management capabilities with CSV import/export functionality.

## Architecture

### MVC Pattern Structure
- **Controllers** (`classes/controller/`): Handle HTTP requests and user interactions
  - `user_controller.php`: Main user management operations
  - `csv_controller.php`: CSV import/export operations
  - `export_controller.php`: Data export functionality

- **Services** (`classes/service/`): Business logic layer
  - `user_service.php`: Core user management operations
  - `csv_service.php`: CSV processing and validation
  - `user_deletion_service.php`: Safe user deletion with transaction support
  - `database_migration_service.php`: External database operations

- **Repositories** (`classes/repository/`): Data access layer
  - `user_repository.php`: User data operations
  - `moodle_repository.php`: Moodle-specific database operations

- **Database** (`classes/database/`): Connection management
  - `connection_manager.php`: Handles external database connections with fallback support

### Dual Database Architecture
The plugin operates with two databases:
- **Moodle Database**: Standard Moodle user tables for authentication and course access
- **External Database**: `users_opco` table with extended profile fields for INPI training management

External database configuration is managed through Moodle admin settings (Site Administration > Plugins > Local plugins > User Management).

### Field Orchestration System
The plugin includes a planned Field Orchestration System (see `field_orchestration_spec.md`) designed to:
- Leverage existing Moodle custom profile fields instead of creating new ones
- Provide admin control over field visibility, auto-population, and validation
- Maintain compatibility with Moodle's native field management

## Development Commands

### Testing
Run tests using Moodle's PHPUnit framework:
```bash
# Run all plugin tests
php admin/tool/phpunit/cli/util.php --buildconfig
vendor/bin/phpunit local/gestionuser/tests/

# Run specific test
vendor/bin/phpunit local/gestionuser/tests/sprint3_comprehensive_test.php

# Run with coverage
vendor/bin/phpunit --coverage-html coverage/ local/gestionuser/tests/
```

### Code Quality
This is a Moodle plugin, so follow Moodle coding standards:
```bash
# Check coding standards (if codechecker is installed)
php local/codechecker/phing/bin/phing -f local/codechecker/phpcs.xml

# Validate plugin structure
php admin/tool/plugin/cli/validate.php --plugin=local_gestionuser
```

## Key Files and Entry Points

- `index.php`: Main user interface entry point
- `csv_upload.php`: CSV import interface
- `export.php`: Data export interface
- `delete_users.php`: Bulk user deletion interface
- `settings.php`: Plugin configuration settings
- `version.php`: Plugin version and requirements

## Database Schema

### External Database Table: `users_opco`
Contains extended user profile data specific to INPI training management including:
- Personal information (nom, prenom, email)
- Professional details (fonction, entreprise, secteur_activite)
- Training context (type_stagiaire, organisme_financeur)
- Administrative data (departement, region, code_postal)

### Moodle Integration
The plugin syncs with standard Moodle user tables (`mdl_user`) and custom profile fields (`mdl_user_info_data`).

## Permissions System

Four capability levels defined in `db/access.php`:
- `local/gestionuser:manage`: Full user management access
- `local/gestionuser:view`: View user lists and data
- `local/gestionuser:export`: Export user data to CSV
- `local/gestionuser:import`: Import users via CSV

## Configuration

### External Database Settings
Configure in Site Administration > Plugins > Local plugins > User Management:
- Database Host: External database server
- Database Name: External database name  
- Database User/Password: Authentication credentials

### CSV Upload Settings  
- CSV Upload Path: Directory for file uploads (default: `../../../deposecsv/`)

## Testing Strategy

The plugin includes comprehensive PHPUnit tests:
- `sprint3_comprehensive_test.php`: End-to-end functionality testing
- `transaction_support_test.php`: Database transaction validation
- `data_validation_test.php`: Input validation testing
- Exception handling tests for `validation_exception` and `database_exception`

## Language Support

Multilingual support via standard Moodle language files:
- `lang/en/local_gestionuser.php`: English strings
- `lang/fr/local_gestionuser.php`: French strings (primary language for INPI)

## Templates

Mustache templates in `templates/` directory:
- `user_list.mustache`: User listing interface
- `user_form.mustache`: User add/edit forms
- `csv_upload.mustache`: CSV import interface
- `csv_preview.mustache`: CSV preview before import

## Development Notes

- Always use Moodle's database API (`$DB`) for Moodle database operations
- Use the `connection_manager` class for external database connections
- Follow Moodle's capability checking patterns for security
- Use transaction support for operations affecting multiple records
- Validate all user inputs using the validation exception system
- Maintain compatibility with Moodle 4.1+ and PHP 7.4+