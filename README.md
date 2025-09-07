# INPI User Management Plugin (local_gestionuser)

A Moodle local plugin for managing INPI training collaborators and trainees with external database integration.

## Features

- User creation, editing, and deletion
- CSV bulk import/export functionality
- Integration with external OPCO systems
- Establishment-based user management
- Multi-level permissions system
- French intellectual property training focus

## Installation

1. Copy the plugin to `/local/gestionuser/` in your Moodle installation
2. Visit Site Administration > Notifications to complete the installation
3. Configure external database settings at Site Administration > Plugins > Local plugins > User Management

## Configuration

### External Database Settings

Configure the connection to your external database:

- **Database Host**: Your external database server
- **Database Name**: External database name
- **Database User**: Database username
- **Database Password**: Database password

### CSV Upload Settings

- **CSV Upload Path**: Directory for CSV file uploads (default: `../../../deposecsv/`)

## Permissions

The plugin defines four capabilities:

- `local/gestionuser:manage` - Full user management access
- `local/gestionuser:view` - View user lists and data
- `local/gestionuser:export` - Export user data to CSV
- `local/gestionuser:import` - Import users via CSV

## Usage

### Main Interface

Access via Site Administration > Plugins > Local plugins > Manage Users

Features include:
- User listing with filtering
- Add/edit user forms
- Quick actions for user management

### CSV Operations

- **Import**: Upload CSV files via the import interface
- **Export**: Download user data in CSV format
- **Bulk Operations**: Process multiple users at once

## Database Schema

The plugin works with two databases:

### External Database (users_opco table)
Primary user data storage with extensive profile fields for INPI training management.

### Moodle Database
Standard Moodle user tables for authentication and course access.

## Support

This plugin is specifically designed for INPI (Institut National de la Propriété Industrielle) training platforms and integrates with their OPCO systems.

## Version

- **Version**: 1.0.0
- **Requires**: Moodle 4.1+
- **Supported PHP**: 7.4+

## License

GNU GPL v3 or later