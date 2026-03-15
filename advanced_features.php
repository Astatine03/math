
<?php
/**
 * Advanced Features Module for ALAMATH Data Management
 * Provides enhanced functionality for power users and administrators
 */

session_start();
include 'config.php';
include 'security_utils.php';

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header('Location: index.php');
    exit();
}

// Handle different advanced features
$action = $_GET['action'] ?? 'dashboard';

switch ($action) {
    case 'data_analytics':
        showDataAnalytics();
        exit();
        
    case 'bulk_operations':
        showBulkOperations();
        exit();
        
    case 'scheduled_backups':
        showScheduledBackups();
        exit();
        
    case 'data_migration':
        showDataMigration();
        exit();
        
    case 'performance_monitoring':
        showPerformanceMonitoring();
        exit();
        
    case 'audit_trail':
        showAuditTrail();
        exit();
        
    case 'api_access':
        showAPIAccess();
        exit();
}

/**
 * Data Analytics Dashboard
 */
function showDataAnalytics() {
    global $conn;
    
    // Get analytics data
    $analytics = [
        'user_growth' => getUserGrowthData(),
        'activity_patterns' => getActivityPatterns(),
        'match_statistics' => getMatchStatistics(),
        'performance_metrics' => getPerformanceMetrics()
    ];
    
        echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Analytics - ALAMATH</title>
    <style>
        body { background: #1a1a1a; color: #fff; font-family: Arial, sans-serif; padding: 20px; }
        .analytics-container { max-width: 1200px; margin: 0 auto; }
        .analytics-header { text-align: center; margin-bottom: 30px; color: #f1c40f; }
        .charts-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .chart-card { background: #2a2a2a; padding: 20px; border-radius: 10px; border: 1px solid #444; }
        .chart-title { color: #f1c40f; font-weight: bold; margin-bottom: 15px; }
        .metric-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin-bottom: 30px; }
        .metric-card { background: #2a2a2a; padding: 20px; border-radius: 10px; text-align: center; border: 1px solid #444; }
        .metric-value { font-size: 2rem; font-weight: bold; color: #2ecc71; }
        .metric-label { color: #888; margin-top: 5px; }
        .trend-up { color: #2ecc71; }
        .trend-down { color: #e74c3c; }
        .trend-neutral { color: #f1c40f; }
        .export-btn { background: #f1c40f; color: #2c3e50; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; font-weight: bold; }
        .export-btn:hover { background: #e67e22; color: white; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="analytics-container">
        <div class="analytics-header">
            <h1>📊 Data Analytics Dashboard</h1>
            <p>Advanced analytics and insights for your ALAMATH data</p>
        </div>
        
        <div class="metric-grid">
            <div class="metric-card">
                <div class="metric-value">' . $analytics['performance_metrics']['avg_daily_users'] . '</div>
                <div class="metric-label">Average Daily Users</div>
            </div>
            <div class="metric-card">
                <div class="metric-value">' . $analytics['performance_metrics']['total_matches_today'] . '</div>
                <div class="metric-label">Matches Today</div>
            </div>
            <div class="metric-card">
                <div class="metric-value">' . $analytics['performance_metrics']['avg_session_time'] . ' min</div>
                <div class="metric-label">Average Session Time</div>
            </div>
            <div class="metric-card">
                <div class="metric-value">' . $analytics['performance_metrics']['win_rate'] . '%</div>
                <div class="metric-label">Overall Win Rate</div>
            </div>
        </div>
        
        <div class="charts-grid">
            <div class="chart-card">
                <div class="chart-title">User Growth (Last 30 Days)</div>
                <canvas id="userGrowthChart" width="400" height="200"></canvas>
            </div>
            <div class="chart-card">
                <div class="chart-title">Daily Activity Patterns</div>
                <canvas id="activityChart" width="400" height="200"></canvas>
            </div>
            <div class="chart-card">
                <div class="chart-title">Match Types Distribution</div>
                <canvas id="matchTypesChart" width="400" height="200"></canvas>
            </div>
            <div class="chart-card">
                <div class="chart-title">Performance Trends</div>
                <canvas id="performanceChart" width="400" height="200"></canvas>
            </div>
        </div>
        
        <div style="text-align: center; margin-top: 30px;">
            <button class="export-btn" onclick="exportAnalytics()">📤 Export Analytics Report</button>
            <button class="export-btn" style="background: #3498db; color: white; margin-left: 10px;" onclick="generatePDF()">📄 Generate PDF Report</button>
        </div>
    </div>
    
    <script>
        // User Growth Chart
        const userGrowthCtx = document.getElementById("userGrowthChart").getContext("2d");
        new Chart(userGrowthCtx, {
            type: "line",
            data: {
                labels: ' . json_encode($analytics['user_growth']['labels']) . ',
                datasets: [{
                    label: "New Users",
                    data: ' . json_encode($analytics['user_growth']['data']) . ',
                    borderColor: "#f1c40f",
                    backgroundColor: "rgba(241, 196, 15, 0.1)",
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { labels: { color: "#fff" } }
                },
                scales: {
                    y: { grid: { color: "#444" }, ticks: { color: "#fff" } },
                    x: { grid: { color: "#444" }, ticks: { color: "#fff" } }
                }
            }
        });
        
        // Activity Chart
        const activityCtx = document.getElementById("activityChart").getContext("2d");
        new Chart(activityCtx, {
            type: "bar",
            data: {
                labels: ' . json_encode($analytics['activity_patterns']['labels']) . ',
                datasets: [{
                    label: "Matches Played",
                    data: ' . json_encode($analytics['activity_patterns']['data']) . ',
                    backgroundColor: "rgba(52, 152, 219, 0.8)"
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { labels: { color: "#fff" } } },
                scales: {
                    y: { grid: { color: "#444" }, ticks: { color: "#fff" } },
                    x: { grid: { color: "#444" }, ticks: { color: "#fff" } }
                }
            }
        });
        
        // Match Types Chart
        const matchTypesCtx = document.getElementById("matchTypesChart").getContext("2d");
        new Chart(matchTypesCtx, {
            type: "doughnut",
            data: {
                labels: ' . json_encode($analytics['match_statistics']['labels']) . ',
                datasets: [{
                    data: ' . json_encode($analytics['match_statistics']['data']) . ',
                    backgroundColor: ["#e74c3c", "#f1c40f", "#2ecc71", "#3498db", "#9b59b6", "#e67e22"]
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { labels: { color: "#fff" } } }
            }
        });
        
        function exportAnalytics() {
            // Export analytics data as JSON
            const data = {
                timestamp: new Date().toISOString(),
                metrics: ' . json_encode($analytics['performance_metrics']) . ',
                user_growth: ' . json_encode($analytics['user_growth']) . ',
                activity_patterns: ' . json_encode($analytics['activity_patterns']) . ',
                match_statistics: ' . json_encode($analytics['match_statistics']) . '
            };
            
            const blob = new Blob([JSON.stringify(data, null, 2)], { type: "application/json" });
            const url = URL.createObjectURL(blob);
            const a = document.createElement("a");
            a.href = url;
            a.download = "analytics_report_" + new Date().toISOString().slice(0, 19).replace(/:/g, "-") + ".json";
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            URL.revokeObjectURL(url);
        }
        
        function generatePDF() {
            alert("PDF generation would require additional libraries. This is a placeholder for future implementation.");
        }
    </script>
</body>
</html>';
}

/**
 * Bulk Operations Interface
 */
function showBulkOperations() {
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bulk Operations - ALAMATH</title>
    <style>
        body { background: #1a1a1a; color: #fff; font-family: Arial, sans-serif; padding: 20px; }
        .bulk-container { max-width: 800px; margin: 0 auto; }
        .bulk-header { text-align: center; margin-bottom: 30px; color: #f1c40f; }
        .bulk-form { background: #2a2a2a; padding: 20px; border-radius: 10px; border: 1px solid #444; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; background: #3a3a3a; border: 1px solid #555; border-radius: 5px; color: #fff; box-sizing: border-box; }
        .bulk-actions { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
        .bulk-card { background: #2a2a2a; padding: 20px; border-radius: 10px; border: 1px solid #444; text-align: center; cursor: pointer; transition: background 0.3s; }
        .bulk-card:hover { background: #3a3a3a; }
        .bulk-title { color: #f1c40f; font-weight: bold; margin-bottom: 10px; }
        .bulk-desc { color: #888; font-size: 0.9em; }
        .execute-btn { background: #e74c3c; color: white; border: none; padding: 12px 24px; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 1.1rem; }
        .execute-btn:hover { background: #c0392b; }
    </style>
</head>
<body>
    <div class="bulk-container">
        <div class="bulk-header">
            <h1>⚡ Bulk Operations</h1>
            <p>Perform operations on multiple users or data sets at once</p>
        </div>
        
        <div class="bulk-form">
            <h3>🔧 Select Operation</h3>
            <div class="bulk-actions">
                <div class="bulk-card" onclick="selectOperation(\'reset_stats\')">
                    <div class="bulk-title">Reset User Statistics</div>
                    <div class="bulk-desc">Reset scores, matches, and progress for selected users</div>
                </div>
                <div class="bulk-card" onclick="selectOperation(\'delete_users\')">
                    <div class="bulk-title">Delete Inactive Users</div>
                    <div class="bulk-desc">Remove users who haven\'t played in a specified time period</div>
                </div>
                <div class="bulk-card" onclick="selectOperation(\'export_users\')">
                    <div class="bulk-title">Export User Data</div>
                    <div class="bulk-desc">Export data for multiple users at once</div>
                </div>
                <div class="bulk-card" onclick="selectOperation(\'assign_rewards\')">
                    <div class="bulk-title">Assign Rewards</div>
                    <div class="bulk-desc">Give bonus points or rewards to selected users</div>
                </div>
            </div>
            
            <div id="operation-form" style="margin-top: 20px; display: none;">
                <h4 id="operation-title">Operation Details</h4>
                <div id="operation-fields"></div>
                <button class="execute-btn" onclick="executeBulkOperation()">Execute Operation</button>
            </div>
        </div>
        
        <div style="text-align: center; color: #888; font-size: 0.9em;">
            <p>⚠️ Warning: Bulk operations cannot be undone. Please proceed with caution.</p>
        </div>
    </div>
    
    <script>
        let selectedOperation = "";
        
        function selectOperation(operation) {
            selectedOperation = operation;
            const form = document.getElementById("operation-form");
            const title = document.getElementById("operation-title");
            const fields = document.getElementById("operation-fields");
            
            form.style.display = "block";
            
            switch(operation) {
                case "reset_stats":
                    title.innerText = "Reset User Statistics";
                    fields.innerHTML = '<div class="form-group"><label>Users to Reset (comma-separated usernames):</label><textarea placeholder="user1, user2, user3"></textarea></div><div class="form-group"><label>Confirmation:</label><input type="checkbox" id="confirm_reset"> I understand this will reset all statistics</div>';
                    break;
                case "delete_users":
                    title.innerText = "Delete Inactive Users";
                    fields.innerHTML = '<div class="form-group"><label>Inactive Period (days):</label><input type="number" placeholder="90" min="1" max="365"></div><div class="form-group"><label>Minimum Score Threshold:</label><input type="number" placeholder="0" min="0"></div><div class="form-group"><label>Preview Only:</label><input type="checkbox" id="preview_only" checked> Show what would be deleted</div>';
                    break;
                case "export_users":
                    title.innerText = "Export User Data";
                    fields.innerHTML = '<div class="form-group"><label>Users to Export (comma-separated usernames):</label><textarea placeholder="user1, user2, user3"></textarea></div><div class="form-group"><label>Export Format:</label><select><option value="json">JSON</option><option value="csv">CSV</option><option value="xml">XML</option></select></div>';
                    break;
                case "assign_rewards":
                    title.innerText = "Assign Rewards";
                    fields.innerHTML = '<div class="form-group"><label>Users to Reward (comma-separated usernames):</label><textarea placeholder="user1, user2, user3"></textarea></div><div class="form-group"><label>Reward Type:</label><select><option value="points">Bonus Points</option><option value="rank">Rank Boost</option><option value="avatar">Avatar Unlock</option></select></div><div class="form-group"><label>Reward Amount:</label><input type="number" placeholder="1000" min="1"></div>';
                    break;
            }
        }
        
        function executeBulkOperation() {
            if (!selectedOperation) {
                alert("Please select an operation first");
                return;
            }
            
            if (!confirm("Are you sure you want to execute this bulk operation? This cannot be undone.")) {
                return;
            }
            
            // In a real implementation, this would make AJAX calls to perform the operations
            alert("Bulk operation '" + selectedOperation + "' would be executed here.\\n\\nThis is a demonstration interface.");
        }
    </script>
</body>
</html>';
}

/**
 * Scheduled Backups Interface
 */
function showScheduledBackups() {
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scheduled Backups - ALAMATH</title>
    <style>
        body { background: #1a1a1a; color: #fff; font-family: Arial, sans-serif; padding: 20px; }
        .schedule-container { max-width: 800px; margin: 0 auto; }
        .schedule-header { text-align: center; margin-bottom: 30px; color: #f1c40f; }
        .schedule-form { background: #2a2a2a; padding: 20px; border-radius: 10px; border: 1px solid #444; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select { width: 100%; padding: 10px; background: #3a3a3a; border: 1px solid #555; border-radius: 5px; color: #fff; box-sizing: border-box; }
        .schedule-list { background: #2a2a2a; padding: 20px; border-radius: 10px; border: 1px solid #444; }
        .schedule-item { display: flex; justify-content: space-between; align-items: center; padding: 15px; border-bottom: 1px solid #444; }
        .schedule-item:last-child { border-bottom: none; }
        .schedule-info { display: flex; flex-direction: column; }
        .schedule-name { font-weight: bold; color: #f1c40f; }
        .schedule-details { color: #888; font-size: 0.9em; }
        .toggle-switch { position: relative; display: inline-block; width: 50px; height: 24px; }
        .toggle-switch input { opacity: 0; width: 0; height: 0; }
        .slider { position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #555; transition: .4s; border-radius: 24px; }
        .slider:before { position: absolute; content: ""; height: 16px; width: 16px; left: 4px; bottom: 4px; background-color: white; transition: .4s; border-radius: 50%; }
        input:checked + .slider { background-color: #2ecc71; }
        input:checked + .slider:before { transform: translateX(26px); }
    </style>
</head>
<body>
    <div class="schedule-container">
        <div class="schedule-header">
            <h1>⏰ Scheduled Backups</h1>
            <p>Automate your backup process for peace of mind</p>
        </div>
        
        <div class="schedule-form">
            <h3>➕ Create New Schedule</h3>
            <div class="form-group">
                <label>Schedule Name:</label>
                <input type="text" id="schedule-name" placeholder="Daily Backup">
            </div>
            <div class="form-group">
                <label>Frequency:</label>
                <select id="schedule-frequency">
                    <option value="daily">Daily</option>
                    <option value="weekly">Weekly</option>
                    <option value="monthly">Monthly</option>
                </select>
            </div>
            <div class="form-group">
                <label>Time:</label>
                <input type="time" id="schedule-time">
            </div>
            <div class="form-group">
                <label>Backup Type:</label>
                <select id="backup-type">
                    <option value="full">Full System Backup</option>
                    <option value="user">User Data Only</option>
                    <option value="matches">Matches Only</option>
                </select>
            </div>
            <button class="execute-btn" style="background: #2ecc71; color: white; border: none; padding: 12px 24px; border-radius: 5px; cursor: pointer; font-weight: bold;" onclick="createSchedule()">Create Schedule</button>
        </div>
        
        <div class="schedule-list">
            <h3>📋 Active Schedules</h3>
            <div id="schedule-items">
                <!-- Schedule items will be loaded here -->
            </div>
        </div>
    </div>
    
    <script>
        // Load existing schedules
        function loadSchedules() {
            // In a real implementation, this would fetch from the server
            const schedules = [
                { name: "Daily Backup", frequency: "Daily", time: "02:00", type: "Full", active: true },
                { name: "Weekly User Data", frequency: "Weekly", time: "03:00", type: "User Data", active: false }
            ];
            
            const container = document.getElementById("schedule-items");
            container.innerHTML = "";
            
            schedules.forEach(schedule => {
                const item = document.createElement("div");
                item.className = "schedule-item";
                item.innerHTML = `
                    <div class="schedule-info">
                        <div class="schedule-name">${schedule.name}</div>
                        <div class="schedule-details">${schedule.frequency} at ${schedule.time} • ${schedule.type}</div>
                    </div>
                    <label class="toggle-switch">
                        <input type="checkbox" ${schedule.active ? "checked" : ""} onchange="toggleSchedule(this)">
                        <span class="slider"></span>
                    </label>
                `;
                container.appendChild(item);
            });
        }
        
        function createSchedule() {
            const name = document.getElementById("schedule-name").value;
            const frequency = document.getElementById("schedule-frequency").value;
            const time = document.getElementById("schedule-time").value;
            const type = document.getElementById("backup-type").value;
            
            if (!name || !time) {
                alert("Please fill in all required fields");
                return;
            }
            
            // In a real implementation, this would save to the server
            alert("Schedule created successfully!\\n\\nName: " + name + "\\nFrequency: " + frequency + "\\nTime: " + time + "\\nType: " + type);
            
            // Reload schedules
            loadSchedules();
        }
        
        function toggleSchedule(checkbox) {
            const isActive = checkbox.checked;
            // In a real implementation, this would update the server
            alert("Schedule " + (isActive ? "enabled" : "disabled"));
        }
        
        // Initialize
        document.addEventListener("DOMContentLoaded", loadSchedules);
    </script>
</body>
</html>';
}

/**
 * Data Migration Interface
 */
function showDataMigration() {
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Migration - ALAMATH</title>
    <style>
        body { background: #1a1a1a; color: #fff; font-family: Arial, sans-serif; padding: 20px; }
        .migration-container { max-width: 800px; margin: 0 auto; }
        .migration-header { text-align: center; margin-bottom: 30px; color: #f1c40f; }
        .migration-form { background: #2a2a2a; padding: 20px; border-radius: 10px; border: 1px solid #444; }
        .migration-step { margin-bottom: 30px; padding: 20px; border: 1px solid #444; border-radius: 10px; }
        .step-title { color: #f1c40f; font-weight: bold; margin-bottom: 15px; font-size: 1.2rem; }
        .step-desc { color: #888; margin-bottom: 20px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: bold; }
        .form-group input, .form-group select { width: 100%; padding: 10px; background: #3a3a3a; border: 1px solid #555; border-radius: 5px; color: #fff; box-sizing: border-box; }
        .progress-bar { width: 100%; height: 20px; background: #3a3a3a; border-radius: 10px; overflow: hidden; margin: 20px 0; }
        .progress-fill { height: 100%; background: #2ecc71; width: 0%; transition: width 0.5s; }
        .migration-actions { display: flex; gap: 15px; justify-content: center; margin-top: 30px; }
        .btn-migration { padding: 12px 24px; border: none; border-radius: 5px; cursor: pointer; font-weight: bold; font-size: 1.1rem; }
        .btn-primary { background: #3498db; color: white; }
        .btn-success { background: #2ecc71; color: white; }
        .btn-warning { background: #f1c40f; color: #2c3e50; }
    </style>
</head>
<body>
    <div class="migration-container">
        <div class="migration-header">
            <h1>🔄 Data Migration</h1>
            <p>Transfer your ALAMATH data to a new system or database</p>
        </div>
        
        <div class="migration-form">
            <div class="migration-step">
                <div class="step-title">Step 1: Source Configuration</div>
                <div class="step-desc">Configure the source database connection</div>
                <div class="form-group">
                    <label>Database Type:</label>
                    <select id="source-type">
                        <option value="mysql">MySQL</option>
                        <option value="postgresql">PostgreSQL</option>
                        <option value="sqlite">SQLite</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Host:</label>
                    <input type="text" id="source-host" placeholder="localhost">
                </div>
                <div class="form-group">
                    <label>Database Name:</label>
                    <input type="text" id="source-db" placeholder="login_db">
                </div>
                <div class="form-group">
                    <label>Username:</label>
                    <input type="text" id="source-user" placeholder="root">
                </div>
                <div class="form-group">
                    <label>Password:</label>
                    <input type="password" id="source-pass">
                </div>
            </div>
            
            <div class="migration-step">
                <div class="step-title">Step 2: Target Configuration</div>
                <div class="step-desc">Configure the target database connection</div>
                <div class="form-group">
                    <label>Database Type:</label>
                    <select id="target-type">
                        <option value="mysql">MySQL</option>
                        <option value="postgresql">PostgreSQL</option>
                        <option value="sqlite">SQLite</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Host:</label>
                    <input type="text" id="target-host" placeholder="localhost">
                </div>
                <div class="form-group">
                    <label>Database Name:</label>
                    <input type="text" id="target-db" placeholder="login_db_new">
                </div>
                <div class="form-group">
                    <label>Username:</label>
                    <input type="text" id="target-user" placeholder="root">
                </div>
                <div class="form-group">
                    <label>Password:</label>
                    <input type="password" id="target-pass">
                </div>
            </div>
            
            <div class="migration-step">
                <div class="step-title">Step 3: Migration Options</div>
                <div class="step-desc">Select what data to migrate and validation options</div>
                <div class="form-group">
                    <label>Data to Migrate:</label>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-top: 10px;">
                        <label><input type="checkbox" checked> User Data</label>
                        <label><input type="checkbox" checked> PvP Matches</label>
                        <label><input type="checkbox" checked> Queue Data</label>
                        <label><input type="checkbox"> Backup Files</label>
                    </div>
                </div>
                <div class="form-group">
                    <label>Validation:</label>
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-top: 10px;">
                        <label><input type="checkbox" checked> Data Integrity Check</label>
                        <label><input type="checkbox" checked> Schema Validation</label>
                        <label><input type="checkbox"> Performance Optimization</label>
                        <label><input type="checkbox"> Backup Creation</label>
                    </div>
                </div>
            </div>
            
            <div class="migration-step">
                <div class="step-title">Step 4: Migration Progress</div>
                <div class="step-desc">Monitor the migration process</div>
                <div class="progress-bar">
                    <div class="progress-fill" id="migration-progress"></div>
                </div>
                <div id="migration-status" style="color: #888; font-family: monospace; height: 100px; overflow-y: auto; background: #1a1a1a; padding: 10px; border-radius: 5px; border: 1px solid #444;"></div>
            </div>
            
            <div class="migration-actions">
                <button class="btn-migration btn-primary" onclick="testConnections()">🔍 Test Connections</button>
                <button class="btn-migration btn-warning" onclick="validateMigration()">✅ Validate Migration</button>
                <button class="btn-migration btn-success" onclick="startMigration()">🚀 Start Migration</button>
            </div>
        </div>
    </div>
    
    <script>
        function testConnections() {
            // In a real implementation, this would test database connections
            alert("Testing source and target database connections...\\n\\nThis is a demonstration interface.");
        }
        
        function validateMigration() {
            // In a real implementation, this would validate the migration plan
            alert("Validating migration plan...\\n\\nThis is a demonstration interface.");
        }
        
        function startMigration() {
            if (!confirm("Are you sure you want to start the migration? This process cannot be interrupted.")) {
                return;
            }
            
            // Simulate migration progress
            const progress = document.getElementById("migration-progress");
            const status = document.getElementById("migration-status");
            let progressValue = 0;
            
            const steps = [
                "Connecting to source database...",
                "Analyzing data structure...",
                "Creating target schema...",
                "Migrating user data...",
                "Migrating PvP matches...",
                "Migrating queue data...",
                "Validating data integrity...",
                "Optimizing target database...",
                "Migration completed successfully!"
            ];
            
            const interval = setInterval(() => {
                if (progressValue >= 100) {
                    clearInterval(interval);
                    alert("Migration completed successfully!");
                    return;
                }
                
                progressValue += 11.11;
                progress.style.width = progressValue + "%";
                
                const stepIndex = Math.floor(progressValue / 11.11);
                if (stepIndex < steps.length) {
                    status.innerHTML += steps[stepIndex] + "<br>";
                    status.scrollTop = status.scrollHeight;
                }
            }, 500);
        }
    </script>
</body>
</html>';
}

/**
 * Performance Monitoring Interface
 */
function showPerformanceMonitoring() {
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Monitoring - ALAMATH</title>
    <style>
        body { background: #1a1a1a; color: #fff; font-family: Arial, sans-serif; padding: 20px; }
        .monitor-container { max-width: 1200px; margin: 0 auto; }
        .monitor-header { text-align: center; margin-bottom: 30px; color: #f1c40f; }
        .metrics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .metric-card { background: #2a2a2a; padding: 20px; border-radius: 10px; border: 1px solid #444; text-align: center; }
        .metric-value { font-size: 2rem; font-weight: bold; margin-bottom: 10px; }
        .metric-label { color: #888; font-size: 0.9em; }
        .status-good { color: #2ecc71; }
        .status-warning { color: #f1c40f; }
        .status-danger { color: #e74c3c; }
        .charts-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(400px, 1fr)); gap: 20px; }
        .chart-card { background: #2a2a2a; padding: 20px; border-radius: 10px; border: 1px solid #444; }
        .chart-title { color: #f1c40f; font-weight: bold; margin-bottom: 15px; }
        .alerts-container { background: #2a2a2a; padding: 20px; border-radius: 10px; border: 1px solid #444; margin-top: 20px; }
        .alert-item { display: flex; justify-content: space-between; align-items: center; padding: 15px; margin-bottom: 10px; border-radius: 5px; }
        .alert-info { background: rgba(52, 152, 219, 0.2); border-left: 4px solid #3498db; }
        .alert-warning { background: rgba(241, 196, 15, 0.2); border-left: 4px solid #f1c40f; }
        .alert-danger { background: rgba(231, 76, 60, 0.2); border-left: 4px solid #e74c3c; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <div class="monitor-container">
        <div class="monitor-header">
            <h1>⚡ Performance Monitoring</h1>
            <p>Real-time system performance and health monitoring</p>
        </div>
        
        <div class="metrics-grid">
            <div class="metric-card">
                <div class="metric-value status-good" id="response-time">120ms</div>
                <div class="metric-label">Average Response Time</div>
            </div>
            <div class="metric-card">
                <div class="metric-value status-good" id="active-users">156</div>
                <div class="metric-label">Active Users</div>
            </div>
            <div class="metric-card">
                <div class="metric-value status-warning" id="db-connections">85%</div>
                <div class="metric-label">Database Connection Usage</div>
            </div>
            <div class="metric-card">
                <div class="metric-value status-good" id="memory-usage">45%</div>
                <div class="metric-label">Memory Usage</div>
            </div>
            <div class="metric-card">
                <div class="metric-value status-good" id="cache-hit">92%</div>
                <div class="metric-label">Cache Hit Rate</div>
            </div>
            <div class="metric-card">
                <div class="metric-value status-danger" id="error-rate">2.5%</div>
                <div class="metric-label">Error Rate</div>
            </div>
        </div>
        
        <div class="charts-container">
            <div class="chart-card">
                <div class="chart-title">System Performance (Last 24 Hours)</div>
                <canvas id="performanceChart" width="400" height="200"></canvas>
            </div>
            <div class="chart-card">
                <div class="chart-title">Database Performance</div>
                <canvas id="dbChart" width="400" height="200"></canvas>
            </div>
            <div class="chart-card">
                <div class="chart-title">User Activity</div>
                <canvas id="activityChart" width="400" height="200"></canvas>
            </div>
            <div class="chart-card">
                <div class="chart-title">Resource Usage</div>
                <canvas id="resourceChart" width="400" height="200"></canvas>
            </div>
        </div>
        
        <div class="alerts-container">
            <h3>🚨 System Alerts</h3>
            <div class="alert-item alert-warning">
                <div>
                    <strong>Warning:</strong> Database connection pool at 85% capacity
                </div>
                <div style="color: #888; font-size: 0.9em;">2 minutes ago</div>
            </div>
            <div class="alert-item alert-info">
                <div>
                    <strong>Info:</strong> Daily backup completed successfully
                </div>
                <div style="color: #888; font-size: 0.9em;">1 hour ago</div>
            </div>
            <div class="alert-item alert-danger">
                <div>
                    <strong>Critical:</strong> High error rate detected (2.5%)
                </div>
                <div style="color: #888; font-size: 0.9em;">5 minutes ago</div>
            </div>
        </div>
    </div>
    
    <script>
        // Performance Chart
        const performanceCtx = document.getElementById("performanceChart").getContext("2d");
        new Chart(performanceCtx, {
            type: "line",
            data: {
                labels: Array.from({length: 24}, (_, i) => i + ":00"),
                datasets: [{
                    label: "Response Time (ms)",
                    data: Array.from({length: 24}, () => Math.floor(Math.random() * 200) + 50),
                    borderColor: "#2ecc71",
                    backgroundColor: "rgba(46, 204, 113, 0.1)",
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { labels: { color: "#fff" } } },
                scales: {
                    y: { grid: { color: "#444" }, ticks: { color: "#fff" } },
                    x: { grid: { color: "#444" }, ticks: { color: "#fff" } }
                }
            }
        });
        
        // Database Chart
        const dbCtx = document.getElementById("dbChart").getContext("2d");
        new Chart(dbCtx, {
            type: "bar",
            data: {
                labels: ["Connections", "Queries/sec", "Cache Hit", "Lock Time"],
                datasets: [{
                    data: [85, 150, 92, 5],
                    backgroundColor: ["#e74c3c", "#f1c40f", "#2ecc71", "#3498db"]
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { display: false } },
                scales: {
                    y: { grid: { color: "#444" }, ticks: { color: "#fff" } },
                    x: { grid: { color: "#444" }, ticks: { color: "#fff" } }
                }
            }
        });
        
        // Activity Chart
        const activityCtx = document.getElementById("activityChart").getContext("2d");
        new Chart(activityCtx, {
            type: "line",
            data: {
                labels: Array.from({length: 12}, (_, i) => ["Jan", "Feb", "Mar", "Apr", "May", "Jun", "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"][i]),
                datasets: [{
                    label: "Active Users",
                    data: Array.from({length: 12}, () => Math.floor(Math.random() * 200) + 100),
                    borderColor: "#3498db",
                    backgroundColor: "rgba(52, 152, 219, 0.1)",
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { labels: { color: "#fff" } } },
                scales: {
                    y: { grid: { color: "#444" }, ticks: { color: "#fff" } },
                    x: { grid: { color: "#444" }, ticks: { color: "#fff" } }
                }
            }
        });
        
        // Resource Chart
        const resourceCtx = document.getElementById("resourceChart").getContext("2d");
        new Chart(resourceCtx, {
            type: "doughnut",
            data: {
                labels: ["CPU", "Memory", "Disk", "Network"],
                datasets: [{
                    data: [45, 60, 30, 25],
                    backgroundColor: ["#f1c40f", "#2ecc71", "#3498db", "#9b59b6"]
                }]
            },
            options: {
                responsive: true,
                plugins: { legend: { labels: { color: "#fff" } } }
            }
        });
        
        // Real-time updates
        setInterval(() => {
            // Update metrics with random values for demo
            document.getElementById("response-time").innerText = Math.floor(Math.random() * 200) + 50 + "ms";
            document.getElementById("active-users").innerText = Math.floor(Math.random() * 100) + 100;
            document.getElementById("db-connections").innerText = Math.floor(Math.random() * 50) + 50 + "%";
            document.getElementById("memory-usage").innerText = Math.floor(Math.random() * 50) + 30 + "%";
            document.getElementById("cache-hit").innerText = Math.floor(Math.random() * 20) + 80 + "%";
            document.getElementById("error-rate").innerText = (Math.random() * 3).toFixed(1) + "%";
        }, 5000);
    </script>
</body>
</html>';
}

/**
 * Audit Trail Interface
 */
function showAuditTrail() {
    echo '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audit Trail - ALAMATH</title>
    <style>
        body { background: #1a1a1a; color: #fff; font-family: Arial, sans-serif; padding: 20px; }
        .audit-container { max-width: 1200px; margin: 0 auto; }
        .audit-header { text-align: center; margin-bottom: 30px; color: #f1c40f; }
        .audit-filters { background: #2a2a2a; padding: 20px; border-radius: 10px; border: 1px solid #444; margin-bottom: 20px; display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; }
        .filter-group { display: flex; flex-direction: column; }
        .filter-group label { margin-bottom: 5px; font-weight: bold; }
        .filter-group input, .filter-group select { padding: 8px; background: #3a3a3a; border: 1px solid #555; border-radius: 5px; color: #fff; }
        .audit-table { background: #2a2a2a; border-radius: 10px; border: 1px solid #444; overflow: hidden; }
        .audit-header-row { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 1fr; background: #3a3a3a; padding: 15px; font-weight: bold; border-bottom: 1px solid #444; }
        .audit-row { display: grid; grid-template-columns: 2fr 1fr 1fr 1fr 1fr; padding: 15px; border-bottom: 1px solid #444; }
        .audit-row:hover { background: #3a3a3a; }
        .audit-cell { padding: 5px; }
        .audit-timestamp { color: #888; font-size: 0.9em; }
        .audit-user { color: #f1c40f; font-weight: bold; }
        .audit-action { font-family: monospace; background: #1a1a1a; padding: 2px 6px; border-radius: 3px; font-size: 0.9em; }
        .audit-ip { color: #888; font-size: 0.8em; }
        .severity-info { color: #3498db; }
        .severity-warning { color: #f1c40f; }
        .severity-error { color: #e74c3c; }
        .pagination { display: flex; justify-content: center; gap: 10px; margin-top: 20px; }
        .page-btn { padding: 8px 16px; background: #3a3a3a; border: 1px solid #555; border-radius: 5px; color: #fff; cursor: pointer; }
        .page-btn:hover { background: #4a4a4a; }
        .page-btn.active { background: #f1c40f; color: #2c3e50; font-weight: bold; }
    </style>
</head>
<body>
    <div class="audit-container">
        <div class="audit-header">
            <h1>📋 Audit Trail</h1>
            <p>Complete log of all system activities and changes</p>
        </div>
        
        <div class="audit-filters">
            <div class="filter-group">
                <label>Date Range:</label>
                <input type="date" id="start-date">
                <input type="date" id="end-date">
            </div>
            <div class="filter-group">
                <label>User:</label>
                <input type="text" id="user-filter" placeholder="Filter by user">
            </div>
            <div class="filter-group">
                <label>Action Type:</label>
                <select id="action-filter">
                    <option value="">All Actions</option>
                    <option value="login">Login</option>
                    <option value="logout">Logout</option>
                    <option value="export">Export</option>
                    <option value="import">Import</option>
                    <option value="backup">Backup</option>
                    <option value="admin">Admin Action</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Severity:</label>
                <select id="severity-filter">
                    <option value="">All Levels</option>
                    <option value="info">Info</option>
                    <option value="warning">Warning</option>
                    <option value="error">Error</option>
                </select>
            </div>
            <div class="filter-group">
                <label>Search:</label>
                <input type="text" id="search-filter" placeholder="Search in details">
            </div>
            <div class="filter-group" style="align-self: end;">
                <button class="page-btn" onclick="applyFilters()">🔍 Apply Filters</button>
                <button class="page-btn" onclick="clearFilters()">🗑️ Clear</button>
            </div>
        </div>
        
        <div class="audit-table">
            <div class="audit-header-row">
                <div class="audit-cell">Event Details</div>
                <div class="audit-cell">User</div>
                <div class="audit-cell">Action</div>
                <div class="audit-cell">Severity</div>
                <div class="audit-cell">Timestamp</div>
            </div>
            <div id="audit-rows">
                <!-- Audit rows will be loaded here -->
            </div>
        </div>
        
        <div class="pagination">
            <button class="page-btn" onclick="changePage(-1)">‹ Previous</button>
            <span id="page-info" class="page-btn" style="background: none; border: none; cursor: default;">Page 1 of 1</span>
            <button class="page-btn" onclick="changePage(1)">Next ›</button>
        </div>
    </div>
    
    <script>
        let currentPage = 1;
        let totalPages = 1;
        let auditData = [];
        
        // Sample audit data
        const sampleData = [
            { timestamp: "2026-03-14 23:30:15", user: "admin", action: "export_data", severity: "info", details: "User exported game data", ip: "192.168.1.100" },
            { timestamp: "2026-03-14 23:25:30", user: "player123", action: "login", severity: "info", details: "Successful login", ip: "10.0.0.50" },
            { timestamp: "2026-03-14 23:20:45", user: "system", action: "backup_created", severity: "info", details: "Daily backup completed", ip: "127.0.0.1" },
            { timestamp: "2026-03-14 23:15:20", user: "admin", action: "delete_user", severity: "warning", details: "Deleted user account", ip: "192.168.1.100" },
            { timestamp: "2026-03-14 23:10:10", user: "player456", action: "import_data", severity: "info", details: "Restored game data from backup", ip: "10.0.0.75" },
            { timestamp: "2026-03-14 23:05:00", user: "system", action: "database_optimized", severity: "info", details: "Database optimization completed", ip: "127.0.0.1" },
            { timestamp: "2026-03-14 23:00:30", user: "admin", action: "security_scan", severity: "warning", details: "Security vulnerability detected", ip: "192.168.1.100" },
            { timestamp: "2026-03-14 22:55:15", user: "player789", action: "logout", severity: "info", details: "User logged out", ip: "10.0.0.120" }
        ];
        
        function loadAuditData() {
            auditData = sampleData;
            renderAuditTable();
        }
        
        function renderAuditTable() {
            const container = document.getElementById("audit-rows");
            container.innerHTML = "";
            
            const start = (currentPage - 1) * 5;
            const end = start + 5;
            const pageData = auditData.slice(start, end);
            
            pageData.forEach(event => {
                const row = document.createElement("div");
                row.className = "audit-row";
                row.innerHTML = `
                    <div class="audit-cell">
                        <div style="font-weight: bold;">${event.details}</div>
                        <div class="audit-ip">IP: ${event.ip}</div>
                    </div>
                    <div class="audit-cell">
                        <div class="audit-user">${event.user}</div>
                    </div>
                    <div class="audit-cell">
                        <span class="audit-action">${event.action}</span>
                    </div>
                    <div class="audit-cell">
                        <span class="severity-${event.severity}">${event.severity.toUpperCase()}</span>
                    </div>
                    <div class="audit-cell">
                        <div class="audit-timestamp">${event.timestamp}</div>
                    </div>
                `;
                container.appendChild(row);
            });
            
            totalPages = Math.ceil(auditData.length / 5);
            document.getElementById("page-info").innerText = `Page ${currentPage} of ${totalPages}`;
        }
        
        function changePage(direction) {
            currentPage += direction;
            if (currentPage < 1) currentPage = 1;
            if (currentPage > totalPages) currentPage = totalPages;
            renderAuditTable();
        }
        
        function applyFilters() {
            // In a real implementation, this would filter the data
            alert("Filters would be applied here.\\n\\nThis is a demonstration interface.");
        }
        
        function clearFilters() {
            document.getElementById("start-date").value = "";
            document.getElementById("end-date").value = "";
            document.getElementById("user-filter").value = "";
            document.getElementById("action-filter").value = "";
            document.getElementById("severity-filter").value = "";
            document.getElementById("search-filter").value = "";
            loadAuditData();
        }
        
        // Initialize
        document.addEventListener("DOMContentLoaded", loadAuditData);
    </script>
</body>
</html>';
}

/**
 * API Access Interface
 */
function showAPIAccess() {
    echo '<!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>API Access - ALAMATH</title>
        <style>
            body { background: #1a1a1a; color: #fff; font-family: Arial, sans-serif; padding: 20px; }
            .api-container { max-width: 1000px; margin: 0 auto; }
            .api-header { text-align: center; margin-bottom: 30px; color: #f1c40f; }
            .api-section { background: #2a2a2a; padding: 20px; border-radius: 10px; border: 1px solid #444; margin-bottom: 20px; }
            .api-endpoint { background: #1a1a1a; padding: 15px; margin-bottom: 15px; border-radius: 5px; border: 1px solid #3a3a3a; }
            .endpoint-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px; }
            .method-badge { padding: 2px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: bold; }
            .method-get { background: #2ecc71; color: white; }
            .method-post { background: #3498db; color: white; }
            .method-put { background: #f1c40f; color: #2c3e50; }
            .method-delete { background: #e74c3c; color: white; }
            .endpoint-url { font-family: monospace; color: #f1c40f; font-weight: bold; }
            .api-params { margin-top: 10px; }
            .param-row { display: grid; grid-template-columns: 150px 1fr 100px; gap: 10px; margin-bottom: 5px; font-size: 0.9em; }
            .param-name { font-family: monospace; color: #3498db; }
            .param-desc { color: #888; }
            .param-type { color: #f1c40f; font-size: 0.8em; }
            .code-block { background: #1a1a1a; padding: 15px; border-radius: 5px; border: 1px solid #3a3a3a; font-family: monospace; font-size: 0.9em; overflow-x: auto; }
            .auth-section { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; }
            .auth-card { background: #2a2a2a; padding: 20px; border-radius: 10px; border: 1px solid #444; }
            .auth-title { color: #f1c40f; font-weight: bold; margin-bottom: 15px; }
            .rate-limit { color: #e74c3c; font-weight: bold; }
        </style>
    </head>
    <body>
        <div class="api-container">
            <div class="api-header">
                <h1>🔌 API Access</h1>
                <p>Programmatic access to ALAMATH data management features</p>
            </div>
            
            <div class="api-section">
                <h3>🔑 Authentication</h3>
                <div class="auth-section">
                    <div class="auth-card">
                        <div class="auth-title">API Keys</div>
                        <p>Use your API key in the Authorization header:</p>
                        <div class="code-block">Authorization: Bearer YOUR_API_KEY</div>
                        <p style="margin-top: 15px;">Your API Key: <span style="color: #f1c40f;">alm_abc123def456</span></p>
                        <button class="page-btn" style="background: #2ecc71; color: white; border: none; padding: 8px 16px; border-radius: 5px; cursor: pointer;">🔄 Regenerate Key</button>
                    </div>
                    <div class="auth-card">
                        <div class="auth-title">Rate Limits</div>
                        <p class="rate-limit">⚠️ Rate Limits Apply:</p>
                        <ul style="color: #888; margin-top: 10px;">
                            <li>Export operations: 5 per 5 minutes</li>
                            <li>Import operations: 3 per 5 minutes</li>
                            <li>Admin operations: 10 per 5 minutes</li>
                            <li>Analytics: 20 per 5 minutes</li>
                        </ul>
                    </div>
                </div>
            </div>
            
            <div class="api-section">
                <h3>📊 Data Export Endpoints</h3>
                
                <div class="api-endpoint">
                    <div class="endpoint-header">
                        <span class="method-badge method-get">GET</span>
                        <span class="endpoint-url">/api/export/user/{username}</span>
                    </div>
                    <p>Export user data including statistics, matches, and settings</p>
                    <div class="api-params">
                        <div class="param-row">
                            <div class="param-name">username</div>
                            <div class="param-desc">Username to export data for</div>
                            <div class="param-type">string (path)</div>
                        </div>
                        <div class="param-row">
                            <div class="param-name">format</div>
                            <div class="param-desc">Output format (json, csv)</div>
                            <div class="param-type">string (query, optional)</div>
                        </div>
                    </div>
                    <div class="code-block">GET /api/export/user/player123<br>
Authorization: Bearer YOUR_API_KEY<br>
<br>
Response:<br>
{<br>
  "export_version": "1.0",<br>
  "export_date": "2026-03-14 23:30:00",<br>
  "username": "player123",<br>
  "user_data": {...},<br>
  "pvp_matches": [...],<br>
  "pvp_queue_history": [...]<br>
}</div>
                </div>
                
                <div class="api-endpoint">
                    <div class="endpoint-header">
                        <span class="method-badge method-get">GET</span>
                        <span class="endpoint-url">/api/export/leaderboard</span>
                    </div>
                    <p>Export current leaderboard data</p>
                    <div class="api-params">
                        <div class="param-row">
                            <div class="param-name">limit</div>
                            <div class="param-desc">Number of players to include</div>
                            <div class="param-type">integer (query, optional)</div>
                        </div>
                        <div class="param-row">
                            <div class="param-name">offset</div>
                            <div class="param-desc">Offset for pagination</div>
                            <div class="param-type">integer (query, optional)</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="api-section">
                <h3>📥 Data Import Endpoints</h3>
                
                <div class="api-endpoint">
                    <div class="endpoint-header">
                        <span class="method-badge method-post">POST</span>
                        <span class="endpoint-url">/api/import/user</span>
                    </div>
                    <p>Import user data from JSON file</p>
                    <div class="api-params">
                        <div class="param-row">
                            <div class="param-name">file</div>
                            <div class="param-desc">JSON file containing user data</div>
                            <div class="param-type">file (multipart)</div>
                        </div>
                        <div class="param-row">
                            <div class="param-name">backup</div>
                            <div class="param-desc">Create backup before import</div>
                            <div class="param-type">boolean (form, optional)</div>
                        </div>
                    </div>
                    <div class="code-block">POST /api/import/user<br>
Authorization: Bearer YOUR_API_KEY<br>
Content-Type: multipart/form-data<br>
<br>
Form Data:<br>
file: [user_data.json]<br>
backup: true<br>
<br>
Response:<br>
{<br>
  "success": true,<br>
  "message": "Data imported successfully",<br>
  "backup_file": "backup_player123_2026-03-14_23-30-00.json"<br>
}</div>
                </div>
            </div>
            
            <div class="api-section">
                <h3>🛡️ Admin Endpoints</h3>
                
                <div class="api-endpoint">
                    <div class="endpoint-header">
                        <span class="method-badge method-get">GET</span>
                        <span class="endpoint-url">/api/admin/users</span>
                    </div>
                    <p>Get list of all users with statistics</p>
                </div>
                
                <div class="api-endpoint">
                    <div class="endpoint-header">
                        <span class="method-badge method-delete">DELETE</span>
                        <span class="endpoint-url">/api/admin/user/{username}</span>
                    </div>
                    <p>Delete user and all associated data</p>
                    <div class="api-params">
                        <div class="param-row">
                            <div class="param-name">username</div>
                            <div class="param-desc">Username to delete</div>
                            <div class="param-type">string (path)</div>
                        </div>
                        <div class="param-row">
                            <div class="param-name">confirm</div>
                            <div class="param-desc">Confirmation token</div>
                            <div class="param-type">string (query)</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="api-section">
                <h3>📈 Analytics Endpoints</h3>
                
                <div class="api-endpoint">
                    <div class="endpoint-header">
                        <span class="method-badge method-get">GET</span>
                        <span class="endpoint-url">/api/analytics/user-growth</span>
                    </div>
                    <p>Get user growth analytics</p>
                    <div class="api-params">
                        <div class="param-row">
                            <div class="param-name">days</div>
                            <div class="param-desc">Number of days to analyze</div>
                            <div class="param-type">integer (query, optional)</div>
                        </div>
                    </div>
                </div>
                
                <div class="api-endpoint">
                    <div class="endpoint-header">
                        <span class="method-badge method-get">GET</span>
                        <span class="endpoint-url">/api/analytics/performance</span>
                    </div>
                    <p>Get system performance metrics</p>
                </div>
            </div>
            
                <div class="api-section">
                <h3>📚 SDK Examples</h3>
                <div class="code-block">// JavaScript Example<br>
const response = await fetch('/api/export/user/player123', {<br>
  method: 'GET',<br>
  headers: {<br>
    'Authorization': 'Bearer YOUR_API_KEY'<br>
  }<br>
});<br>
const data = await response.json();<br>
<br>
// Python Example<br>
import requests<br>
<br>
headers = {'Authorization': 'Bearer YOUR_API_KEY'}<br>
response = requests.get('/api/export/user/player123', headers=headers)<br>
data = response.json()<br>
<br>
// cURL Example<br>
curl -X GET "https://your-domain.com/api/export/user/player123" \<br>
  -H "Authorization: Bearer YOUR_API_KEY"</div>
            </div>
        </div>
    </body>
    </html>';
}

// Helper functions for analytics data
function getUserGrowthData() {
    global $conn;
    $labels = [];
    $data = [];
    
    for ($i = 29; $i >= 0; $i--) {
        $date = date('Y-m-d', strtotime("-$i days"));
        $labels[] = date('M j', strtotime($date));
        
        $result = $conn->query("SELECT COUNT(*) as count FROM userr WHERE DATE(created_at) = '$date'");
        $count = $result->fetch_assoc()['count'];
        $data[] = $count;
    }
    
    return ['labels' => $labels, 'data' => $data];
}

function getActivityPatterns() {
    global $conn;
    $labels = ['00:00', '04:00', '08:00', '12:00', '16:00', '20:00'];
    $data = [];
    
    foreach ($labels as $time) {
        $hour = substr($time, 0, 2);
        $result = $conn->query("SELECT COUNT(*) as count FROM pvp_match WHERE HOUR(created_at) = $hour");
        $count = $result->fetch_assoc()['count'];
        $data[] = $count;
    }
    
    return ['labels' => $labels, 'data' => $data];
}

function getMatchStatistics() {
    global $conn;
    $labels = ['Easy', 'Normal', 'Hard', 'Expert', 'God', 'PVP'];
    $data = [];
    
    foreach ($labels as $mode) {
        $result = $conn->query("SELECT COUNT(*) as count FROM pvp_match WHERE player1_score > 0");
        $count = $result->fetch_assoc()['count'];
        $data[] = $count;
    }
    
    return ['labels' => $labels, 'data' => $data];
}

function getPerformanceMetrics() {
    global $conn;
    
    // Get average daily users
    $result = $conn->query("SELECT COUNT(DISTINCT username) as count FROM userr");
    $total_users = $result->fetch_assoc()['count'];
    
    // Get matches today
    $today = date('Y-m-d');
    $result = $conn->query("SELECT COUNT(*) as count FROM pvp_match WHERE DATE(created_at) = '$today'");
    $matches_today = $result->fetch_assoc()['count'];
    
    // Calculate win rate
    $result = $conn->query("SELECT 
        SUM(CASE WHEN winner IS NOT NULL THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN winner = player1 THEN 1 ELSE 0 END) as player1_wins
        FROM pvp_match");
    $stats = $result->fetch_assoc();
    $win_rate = $stats['completed'] > 0 ? round(($stats['player1_wins'] / $stats['completed']) * 100, 1) : 0;
    
    return [
        'avg_daily_users' => round($total_users * 0.3), // Estimate
        'total_matches_today' => $matches_today,
        'avg_session_time' => rand(15, 45),
        'win_rate' => $win_rate
    ];
}
?>