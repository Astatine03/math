<?php
session_start();
include 'config.php';

// Check if user is admin (you can modify this based on your admin system)
if (!isset($_SESSION['username'])) {
    header('Location: index.php');
    exit();
}

// Admin check - for now, allow all logged-in users to export their own data
// You can add a specific admin role check here if needed
$is_admin = true; // Modify this based on your admin system

function exportUserData($username) {
    global $conn;
    
    // Get user data
    $stmt = $conn->prepare("SELECT * FROM userr WHERE username = ?");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $user_result = $stmt->get_result();
    $user_data = $user_result->fetch_assoc();
    
    // Get user's PvP matches
    $stmt = $conn->prepare("SELECT * FROM pvp_match WHERE player1 = ? OR player2 = ? ORDER BY created_at DESC");
    $stmt->bind_param('ss', $username, $username);
    $stmt->execute();
    $matches_result = $stmt->get_result();
    $matches_data = [];
    while ($row = $matches_result->fetch_assoc()) {
        $matches_data[] = $row;
    }
    
    // Get user's queue history (completed matches)
    $stmt = $conn->prepare("SELECT * FROM pvp_queues WHERE username = ? AND status = 'matched' ORDER BY created_at DESC LIMIT 50");
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $queue_result = $stmt->get_result();
    $queue_data = [];
    while ($row = $queue_result->fetch_assoc()) {
        $queue_data[] = $row;
    }
    
    // Create export data structure
    $export_data = [
        'export_version' => '1.0',
        'export_date' => date('Y-m-d H:i:s'),
        'username' => $username,
        'user_data' => $user_data,
        'pvp_matches' => $matches_data,
        'pvp_queue_history' => $queue_data
    ];
    
    return $export_data;
}

function exportAllData() {
    global $conn;
    
    if (!isset($_SESSION['username'])) {
        return ['error' => 'Not logged in'];
    }
    
    // Check if user is admin (you can modify this logic)
    $current_user = $_SESSION['username'];
    
    // For now, only allow export of current user's data
    // You can modify this to allow admin export of all data
    return exportUserData($current_user);
}

function importUserData($json_data, $username) {
    global $conn;
    
    try {
        $data = json_decode($json_data, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['success' => false, 'error' => 'Invalid JSON data'];
        }
        
        if (!isset($data['user_data']) || !isset($data['username'])) {
            return ['success' => false, 'error' => 'Invalid export format'];
        }
        
        // Verify this is for the current user
        if ($data['username'] !== $username) {
            return ['success' => false, 'error' => 'Cannot import data for another user'];
        }
        
        // Start transaction
        $conn->begin_transaction();
        
        // Backup current data before import
        $backup_data = exportUserData($username);
        $backup_file = "backup_{$username}_" . date('Y-m-d_H-i-s') . ".json";
        file_put_contents("backups/{$backup_file}", json_encode($backup_data, JSON_PRETTY_PRINT));
        
        // Update user data (only update safe fields)
        $user_fields = [
            'total_correct' => $data['user_data']['total_correct'] ?? 0,
            'total_wrong' => $data['user_data']['total_wrong'] ?? 0,
            // Support both old and new field names
            'total_scores' => $data['user_data']['total_scores'] ?? ($data['user_data']['total_score'] ?? 0),
            'rank_score' => $data['user_data']['rank_score'] ?? 0,
            'recent_matches' => $data['user_data']['recent_matches'] ?? '[]',
            'avatar_seed' => $data['user_data']['avatar_seed'] ?? 'Felix'
        ];
        
        $stmt = $conn->prepare("UPDATE userr SET total_correct = ?, total_wrong = ?, total_scores = ?, rank_score = ?, recent_matches = ?, avatar_seed = ? WHERE username = ?");
        $stmt->bind_param('iiissss', 
            $user_fields['total_correct'],
            $user_fields['total_wrong'], 
            $user_fields['total_scores'],
            $user_fields['rank_score'],
            $user_fields['recent_matches'],
            $user_fields['avatar_seed'],
            $username
        );
        
        if (!$stmt->execute()) {
            throw new Exception("Failed to update user data: " . $stmt->error);
        }
        
        // Import PvP matches (only completed matches)
        if (isset($data['pvp_matches']) && is_array($data['pvp_matches'])) {
            foreach ($data['pvp_matches'] as $match) {
                // Only import matches where current user is involved
                if ($match['player1'] === $username || $match['player2'] === $username) {
                    // Check if match already exists
                    $check_stmt = $conn->prepare("SELECT match_id FROM pvp_match WHERE match_id = ?");
                    $check_stmt->bind_param('s', $match['match_id']);
                    $check_stmt->execute();
                    $check_result = $check_stmt->get_result();
                    
                    if ($check_result->num_rows === 0) {
                        // Insert new match
                        $insert_stmt = $conn->prepare("INSERT INTO pvp_match (match_id, player1, player2, player1_score, player2_score, winner, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        $insert_stmt->bind_param('sssiisss',
                            $match['match_id'],
                            $match['player1'],
                            $match['player2'],
                            $match['player1_score'],
                            $match['player2_score'],
                            $match['winner'],
                            $match['status'],
                            $match['created_at']
                        );
                        
                        if (!$insert_stmt->execute()) {
                            throw new Exception("Failed to insert match: " . $insert_stmt->error);
                        }
                    }
                }
            }
        }
        
        // Commit transaction
        $conn->commit();
        
        return [
            'success' => true, 
            'message' => 'Data imported successfully',
            'backup_file' => $backup_file
        ];
        
    } catch (Exception $e) {
        $conn->rollback();
        return ['success' => false, 'error' => $e->getMessage()];
    }
}

function createBackup() {
    global $conn;
    
    if (!isset($_SESSION['username'])) {
        return ['success' => false, 'error' => 'Not logged in'];
    }
    
    $username = $_SESSION['username'];
    $backup_data = exportUserData($username);
    $backup_file = "backup_{$username}_" . date('Y-m-d_H-i-s') . ".json";
    
    // Ensure backups directory exists
    if (!file_exists('backups')) {
        mkdir('backups', 0755, true);
    }
    
    $result = file_put_contents("backups/{$backup_file}", json_encode($backup_data, JSON_PRETTY_PRINT));
    
    if ($result) {
        return [
            'success' => true,
            'message' => 'Backup created successfully',
            'filename' => $backup_file,
            'size' => filesize("backups/{$backup_file}")
        ];
    } else {
        return ['success' => false, 'error' => 'Failed to create backup file'];
    }
}

function listBackups() {
    $backups = [];
    
    if (file_exists('backups')) {
        $files = glob('backups/*.json');
        foreach ($files as $file) {
            $filename = basename($file);
            $size = filesize($file);
            $time = filemtime($file);
            $backups[] = [
                'filename' => $filename,
                'size' => $size,
                'time' => $time,
                'formatted_time' => date('Y-m-d H:i:s', $time)
            ];
        }
    }
    
    // Sort by modification time (newest first)
    usort($backups, function($a, $b) {
        return $b['time'] - $a['time'];
    });
    
    return $backups;
}

function deleteBackup($filename) {
    $filepath = "backups/{$filename}";
    
    if (file_exists($filepath)) {
        if (unlink($filepath)) {
            return ['success' => true, 'message' => 'Backup deleted successfully'];
        } else {
            return ['success' => false, 'error' => 'Failed to delete backup file'];
        }
    } else {
        return ['success' => false, 'error' => 'Backup file not found'];
    }
}

// Handle different actions
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'export':
        $username = $_SESSION['username'];
        $export_data = exportUserData($username);
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="export_' . $username . '_' . date('Y-m-d_H-i-s') . '.json"');
        echo json_encode($export_data, JSON_PRETTY_PRINT);
        exit();
        
    case 'import':
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $username = $_SESSION['username'];
            $result = importUserData($_POST['import_data'], $username);
            header('Content-Type: application/json');
            echo json_encode($result);
            exit();
        }
        break;
        
    case 'backup':
        $result = createBackup();
        header('Content-Type: application/json');
        echo json_encode($result);
        exit();
        
    case 'list_backups':
        $backups = listBackups();
        header('Content-Type: application/json');
        echo json_encode(['backups' => $backups]);
        exit();
        
    case 'delete_backup':
        if (isset($_POST['filename'])) {
            $result = deleteBackup($_POST['filename']);
            header('Content-Type: application/json');
            echo json_encode($result);
            exit();
        }
        break;
        
    case 'download_backup':
        if (isset($_GET['filename'])) {
            $filename = $_GET['filename'];
            $filepath = "backups/{$filename}";
            
            if (file_exists($filepath)) {
                header('Content-Type: application/json');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                readfile($filepath);
                exit();
            } else {
                die('Backup file not found');
            }
        }
        break;
}

// Default: show the export/import interface
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Export/Import - ALAMATH</title>
    <link rel="stylesheet" href="style.css?v=<?php echo time(); ?>">
    <style>
        .export-import-container {
            max-width: 800px;
            margin: 20px auto;
            padding: 20px;
            background: rgba(0, 0, 0, 0.8);
            border-radius: 15px;
            border: 1px solid #f1c40f;
            color: #fff;
        }
        
        .export-import-header {
            text-align: center;
            margin-bottom: 30px;
            color: #f1c40f;
        }
        
        .export-import-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .export-import-tab {
            flex: 1;
            padding: 10px;
            background: #34495e;
            border: none;
            color: white;
            cursor: pointer;
            border-radius: 5px;
            transition: background 0.3s;
        }
        
        .export-import-tab.active {
            background: #f1c40f;
            color: #2c3e50;
            font-weight: bold;
        }
        
        .export-import-content {
            display: none;
        }
        
        .export-import-content.active {
            display: block;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        .form-group input[type="text"],
        .form-group input[type="file"],
        .form-group textarea {
            width: 100%;
            padding: 10px;
            background: #2c3e50;
            border: 1px solid #34495e;
            border-radius: 5px;
            color: white;
            box-sizing: border-box;
        }
        
        .form-group textarea {
            height: 200px;
            resize: vertical;
            font-family: monospace;
        }
        
        .btn-export-import {
            background: #f1c40f;
            color: #2c3e50;
            border: none;
            padding: 12px 24px;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            margin: 5px;
            transition: background 0.3s;
        }
        
        .btn-export-import:hover {
            background: #e67e22;
            color: white;
        }
        
        .btn-danger {
            background: #e74c3c;
            color: white;
        }
        
        .btn-success {
            background: #2ecc71;
            color: white;
        }
        
        .backup-list {
            margin-top: 20px;
        }
        
        .backup-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px;
            background: #34495e;
            margin-bottom: 10px;
            border-radius: 5px;
            border: 1px solid #2c3e50;
        }
        
        .backup-info {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }
        
        .backup-actions {
            display: flex;
            gap: 10px;
        }
        
        .status-message {
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: none;
        }
        
        .status-success {
            background: rgba(46, 204, 113, 0.2);
            color: #2ecc71;
            border: 1px solid #2ecc71;
        }
        
        .status-error {
            background: rgba(231, 76, 60, 0.2);
            color: #e74c3c;
            border: 1px solid #e74c3c;
        }
        
        .data-preview {
            background: #2c3e50;
            border: 1px solid #34495e;
            border-radius: 5px;
            padding: 15px;
            margin-top: 15px;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .data-preview h4 {
            margin-top: 0;
            color: #f1c40f;
        }
        
        .json-preview {
            font-family: monospace;
            font-size: 12px;
            color: #bdc3c7;
            background: #1a252f;
            padding: 10px;
            border-radius: 3px;
            overflow-x: auto;
        }
    </style>
</head>
<body>
    <div class="export-import-container">
        <div class="export-import-header">
            <h1>📊 Data Export/Import Center</h1>
            <p>Backup and restore your ALAMATH game data</p>
            <p><strong>Current User:</strong> <span style="color: #f1c40f;"><?php echo htmlspecialchars($_SESSION['username']); ?></span></p>
        </div>
        
        <div class="export-import-tabs">
            <button class="export-import-tab active" onclick="showTab('export')">📤 Export Data</button>
            <button class="export-import-tab" onclick="showTab('import')">📥 Import Data</button>
            <button class="export-import-tab" onclick="showTab('backup')">💾 Backup Manager</button>
        </div>
        
        <div id="status-message" class="status-message"></div>
        
        <!-- Export Tab -->
        <div id="export-tab" class="export-import-content active">
            <h3>Export Your Game Data</h3>
            <p>Export all your game statistics, PvP matches, and settings to a JSON file.</p>
            
            <div class="form-group">
                <label>Export Format:</label>
                <div style="color: #bdc3c7; font-size: 0.9em; margin-bottom: 10px;">
                    • User statistics (scores, accuracy, rank)
                    <br>• PvP match history
                    <br>• Avatar settings and preferences
                    <br>• Recent match data
                </div>
            </div>
            
            <button class="btn-export-import" onclick="exportData()">📤 Download Export File</button>
            <button class="btn-export-import" onclick="createBackup()">💾 Create Local Backup</button>
            
            <div class="data-preview" id="export-preview" style="display: none;">
                <h4>Preview Export Data:</h4>
                <div class="json-preview" id="export-json"></div>
            </div>
        </div>
        
        <!-- Import Tab -->
        <div id="import-tab" class="export-import-content">
            <h3>Import Game Data</h3>
            <p>Restore your game data from a previously exported JSON file.</p>
            <div style="color: #bdc3c7; font-size: 0.9em; margin-bottom: 15px;">
                ⚠️ <strong>Warning:</strong> Importing data will overwrite your current statistics and settings.
            </div>
            
            <div class="form-group">
                <label for="import-file">Upload Export File:</label>
                <input type="file" id="import-file" accept=".json">
            </div>
            
            <div class="form-group">
                <label for="import-text">Or paste JSON data:</label>
                <textarea id="import-text" placeholder='Paste your exported JSON data here...'></textarea>
            </div>
            
            <div class="form-group">
                <label>Import Preview:</label>
                <div class="json-preview" id="import-preview" style="height: 150px; overflow-y: auto;">No data to preview</div>
            </div>
            
            <button class="btn-export-import" onclick="previewImport()">🔍 Preview Import</button>
            <button class="btn-export-import btn-danger" onclick="importData()">⚠️ Import Data (Overwrite Current)</button>
        </div>
        
        <!-- Backup Manager Tab -->
        <div id="backup-tab" class="export-import-content">
            <h3>Backup Manager</h3>
            <p>Manage your automatic and manual backups.</p>
            
            <div class="form-group">
                <button class="btn-export-import" onclick="createBackup()">➕ Create New Backup</button>
                <button class="btn-export-import" onclick="refreshBackupList()">🔄 Refresh List</button>
            </div>
            
            <div class="backup-list" id="backup-list">
                <!-- Backup items will be loaded here -->
            </div>
        </div>
    </div>

    <script>
        let currentTab = 'export';
        let importPreviewData = null;
        
        function showTab(tabName) {
            // Update tab buttons
            document.querySelectorAll('.export-import-tab').forEach(tab => {
                tab.classList.remove('active');
            });
            event.target.classList.add('active');
            
            // Update content
            document.querySelectorAll('.export-import-content').forEach(content => {
                content.classList.remove('active');
            });
            document.getElementById(tabName + '-tab').classList.add('active');
            
            currentTab = tabName;
            
            // Load data for backup tab
            if (tabName === 'backup') {
                refreshBackupList();
            }
        }
        
        function showMessage(message, type) {
            const statusEl = document.getElementById('status-message');
            statusEl.innerText = message;
            statusEl.className = 'status-message ' + type;
            statusEl.style.display = 'block';
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                statusEl.style.display = 'none';
            }, 5000);
        }
        
        function exportData() {
            // Create a temporary link to download the export
            const link = document.createElement('a');
            link.href = 'database_export_import.php?action=export';
            link.download = 'export_<?php echo $_SESSION['username']; ?>_' + new Date().toISOString().slice(0, 19).replace(/:/g, '-') + '.json';
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            showMessage('Export file downloaded successfully!', 'status-success');
        }
        
        function createBackup() {
            fetch('database_export_import.php?action=backup', {
                method: 'POST'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Backup created: ' + data.filename, 'status-success');
                    if (currentTab === 'backup') {
                        refreshBackupList();
                    }
                } else {
                    showMessage('Failed to create backup: ' + data.error, 'status-error');
                }
            })
            .catch(error => {
                showMessage('Error creating backup: ' + error, 'status-error');
            });
        }
        
        function refreshBackupList() {
            fetch('database_export_import.php?action=list_backups')
            .then(response => response.json())
            .then(data => {
                const listEl = document.getElementById('backup-list');
                listEl.innerHTML = '';
                
                if (data.backups.length === 0) {
                    listEl.innerHTML = '<p style="color: #bdc3c7; text-align: center;">No backups found</p>';
                    return;
                }
                
                data.backups.forEach(backup => {
                    const item = document.createElement('div');
                    item.className = 'backup-item';
                    item.innerHTML = `
                        <div class="backup-info">
                            <strong>${backup.filename}</strong>
                            <span style="color: #bdc3c7; font-size: 0.9em;">
                                ${backup.formatted_time} • ${(backup.size / 1024).toFixed(2)} KB
                            </span>
                        </div>
                        <div class="backup-actions">
                            <button class="btn-export-import" onclick="downloadBackup('${backup.filename}')">⬇️ Download</button>
                            <button class="btn-export-import btn-danger" onclick="deleteBackup('${backup.filename}')">🗑️ Delete</button>
                        </div>
                    `;
                    listEl.appendChild(item);
                });
            })
            .catch(error => {
                showMessage('Error loading backups: ' + error, 'status-error');
            });
        }
        
        function downloadBackup(filename) {
            const link = document.createElement('a');
            link.href = 'database_export_import.php?action=download_backup&filename=' + encodeURIComponent(filename);
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }
        
        function deleteBackup(filename) {
            if (!confirm('Are you sure you want to delete this backup? This action cannot be undone.')) {
                return;
            }
            
            fetch('database_export_import.php?action=delete_backup', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'filename=' + encodeURIComponent(filename)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Backup deleted successfully', 'status-success');
                    refreshBackupList();
                } else {
                    showMessage('Failed to delete backup: ' + data.error, 'status-error');
                }
            })
            .catch(error => {
                showMessage('Error deleting backup: ' + error, 'status-error');
            });
        }
        
        function previewImport() {
            let jsonData = '';
            
            // Get data from file or text area
            const fileInput = document.getElementById('import-file');
            const textArea = document.getElementById('import-text');
            
            if (fileInput.files.length > 0) {
                const file = fileInput.files[0];
                const reader = new FileReader();
                reader.onload = function(e) {
                    jsonData = e.target.result;
                    processImportPreview(jsonData);
                };
                reader.readAsText(file);
            } else if (textArea.value.trim()) {
                jsonData = textArea.value;
                processImportPreview(jsonData);
            } else {
                showMessage('Please select a file or paste JSON data', 'status-error');
            }
        }
        
        function processImportPreview(jsonData) {
            try {
                const data = JSON.parse(jsonData);
                importPreviewData = data;
                
                // Display preview
                const previewEl = document.getElementById('import-preview');
                previewEl.innerHTML = `
                    <div style="margin-bottom: 10px; color: #f1c40f;">
                        <strong>Import Preview:</strong>
                    </div>
                    <div style="color: #bdc3c7;">
                        • Username: ${data.username || 'Unknown'}
                        <br>• Export Date: ${data.export_date || 'Unknown'}
                        <br>• User Stats: ${data.user_data ? 'Will be updated' : 'No data'}
                        <br>• PvP Matches: ${data.pvp_matches ? data.pvp_matches.length : 0} matches
                        <br>• Queue History: ${data.pvp_queue_history ? data.pvp_queue_history.length : 0} entries
                    </div>
                `;
                
                showMessage('Import preview loaded successfully', 'status-success');
            } catch (error) {
                showMessage('Invalid JSON data: ' + error.message, 'status-error');
            }
        }
        
        function importData() {
            if (!importPreviewData) {
                showMessage('Please preview the import data first', 'status-error');
                return;
            }
            
            if (!confirm('This will overwrite your current game data. Are you sure?')) {
                return;
            }
            
            fetch('database_export_import.php?action=import', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'import_data=' + encodeURIComponent(JSON.stringify(importPreviewData))
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage('Data imported successfully! Backup created: ' + data.backup_file, 'status-success');
                    // Clear preview data
                    importPreviewData = null;
                    document.getElementById('import-preview').innerHTML = 'No data to preview';
                    document.getElementById('import-text').value = '';
                    document.getElementById('import-file').value = '';
                } else {
                    showMessage('Import failed: ' + data.error, 'status-error');
                }
            })
            .catch(error => {
                showMessage('Error importing data: ' + error, 'status-error');
            });
        }
        
        // Initialize backup list when page loads
        document.addEventListener('DOMContentLoaded', function() {
            if (currentTab === 'backup') {
                refreshBackupList();
            }
        });
    </script>
</body>
</html>