# ALAMATH Data Export/Import System

## Overview

The ALAMATH Data Export/Import System provides comprehensive tools for backing up, restoring, and managing game data. This system ensures data security and allows for easy migration between installations.

## Features

### 📤 Data Export
- **User Data Export**: Export individual user statistics, PvP matches, and settings
- **System Export**: Export all user data for administrative purposes
- **Leaderboard Export**: Export current leaderboard data for analysis
- **Match History Export**: Export all PvP match data

### 📥 Data Import
- **User Data Import**: Restore user data from exported JSON files
- **Automatic Backup**: Creates backup before importing
- **Validation**: Comprehensive data validation and security checks
- **Conflict Resolution**: Handles duplicate data gracefully

### 💾 Backup Management
- **Automatic Backups**: System creates backups during critical operations
- **Manual Backups**: Users can create backups on demand
- **Backup Cleanup**: Automatic cleanup of old backup files
- **Backup Validation**: Verify backup file integrity

### 🛡️ Security Features
- **Data Validation**: Comprehensive validation of all imported data
- **Rate Limiting**: Prevents abuse of export/import operations
- **CSRF Protection**: Protects against cross-site request forgery
- **File Validation**: Validates uploaded files for security
- **Audit Logging**: Logs all security events and operations

### 👮 Admin Tools
- **User Management**: View, delete, and reset user statistics
- **System Monitoring**: Monitor system health and database integrity
- **Database Tools**: Optimize database and clean old entries
- **Security Dashboard**: View security events and system logs

## Usage

### For Users

#### Exporting Your Data
1. Log in to your ALAMATH account
2. Navigate to the Data Export/Import Center
3. Click on the "📤 Export Data" tab
4. Click "Download Export File" to export your data
5. Your data will be downloaded as a JSON file

#### Importing Data
1. Navigate to the Data Export/Import Center
2. Click on the "📥 Import Data" tab
3. Upload your exported JSON file or paste the data
4. Preview the import to see what will be changed
5. Confirm the import (⚠️ This will overwrite your current data)

#### Backup Management
1. Go to the "💾 Backup Manager" tab
2. View all your existing backups
3. Create new backups manually
4. Download or delete existing backups

### For Administrators

#### Accessing Admin Panel
1. Log in to any ALAMATH account
2. Navigate to `admin_panel.php`
3. Access system-wide management tools

#### User Management
- **View Users**: See all registered users and their statistics
- **Search Users**: Filter users by username
- **View Details**: See detailed user statistics and match history
- **Reset Stats**: Reset a user's statistics (with confirmation)
- **Delete User**: Remove a user and all their data (with confirmation)

#### System Management
- **System Dashboard**: View system statistics and health
- **Database Tools**: Optimize database and check integrity
- **Data Export**: Export all user data for analysis
- **Security Monitoring**: View security events and logs

## Data Structure

### Export Format
```json
{
  "export_version": "1.0",
  "export_date": "2026-03-14 23:30:00",
  "username": "player123",
  "user_data": {
    "id": 1,
    "username": "player123",
    "email": "player@example.com",
    "bday": "1990-01-01",
    "total_correct": 150,
    "total_wrong": 25,
    "total_scores": 7500,
    "rank_score": 7500,
    "recent_matches": "[...]",
    "avatar_seed": "Felix"
  },
  "pvp_matches": [
    {
      "match_id": "pvp_abc123",
      "player1": "player123",
      "player2": "opponent456",
      "player1_score": 85,
      "player2_score": 72,
      "winner": "player123",
      "status": "completed",
      "created_at": "2026-03-14 23:25:00"
    }
  ],
  "pvp_queue_history": [
    {
      "id": 1,
      "username": "player123",
      "created_at": "2026-03-14 23:20:00",
      "status": "matched",
      "opponent_username": "opponent456",
      "match_id": "pvp_abc123"
    }
  ]
}
```

### Security Validation
All imported data is validated for:
- Correct JSON structure
- Required fields presence
- Data type validation
- Username format validation
- Numeric value validation
- Date format validation
- File size and type limits

## Security Measures

### Input Validation
- All user inputs are sanitized and validated
- File uploads are checked for type and size
- JSON data is validated against schema
- Malicious content is filtered out

### Rate Limiting
- Export operations: 5 per 5 minutes per session
- Import operations: 3 per 5 minutes per session
- Admin operations: 10 per 5 minutes per session

### Audit Logging
All operations are logged with:
- Timestamp
- User information
- IP address
- Operation details
- Success/failure status

### Backup Safety
- Automatic backups before imports
- Backup file validation
- Old backup cleanup (7 days retention)
- Backup integrity verification

## File Locations

### Core Files
- `database_export_import.php` - Main export/import functionality
- `admin_panel.php` - Administrative interface
- `security_utils.php` - Security utilities and validation

### Data Storage
- `backups/` - User backup files (created automatically)
- `security.log` - Security event logs
- Database tables:
  - `login_db.userr` - User information
  - `login_db.pvp_match` - PvP match history
  - `login_db.pvp_queues` - Match queue data

## Troubleshooting

### Common Issues

#### Import Failed: Invalid JSON
- Ensure the file is valid JSON format
- Check for syntax errors in the JSON file
- Verify the file wasn't corrupted during download

#### Import Failed: Invalid Username
- The exported data is for a different user
- Usernames must match the current logged-in user
- Check for typos in the username

#### Export Failed: Permission Denied
- Ensure you're logged in to your account
- Check if your session has expired
- Contact administrator if issue persists

#### Backup File Not Found
- Check if the backup directory exists
- Verify the backup file wasn't deleted
- Ensure proper file permissions

### Error Codes
- `E001`: Invalid JSON format
- `E002`: Missing required fields
- `E003`: Invalid username format
- `E004`: File too large
- `E005`: Invalid file type
- `E006`: Rate limit exceeded
- `E007`: Unauthorized access
- `E008`: Database error

## Best Practices

### For Users
1. **Regular Backups**: Create backups regularly, especially before major updates
2. **Secure Storage**: Store backup files in a secure location
3. **Verify Backups**: Periodically verify backup files can be imported
4. **Update Frequency**: Don't export/import too frequently to avoid rate limits

### For Administrators
1. **Monitor Logs**: Regularly check security logs for suspicious activity
2. **Database Maintenance**: Use database tools to optimize performance
3. **User Management**: Monitor user activity and statistics
4. **Security Updates**: Keep the system updated with latest security patches

### For System Maintenance
1. **Backup Cleanup**: Regularly clean old backup files
2. **Database Optimization**: Run optimization tools periodically
3. **Security Audits**: Review security logs and events
4. **Performance Monitoring**: Monitor system performance and usage

## Support

For technical support or questions about the export/import system:

1. Check the troubleshooting section above
2. Review the security logs for error details
3. Contact your system administrator
4. Report security issues immediately

## Version History

### v1.0 (Current)
- Initial release of export/import system
- Complete user data export/import functionality
- Admin panel with user management
- Comprehensive security measures
- Backup management system

---

**⚠️ Important Security Notice**: Always verify the source of any data you import. Only import data from trusted sources to prevent security risks.