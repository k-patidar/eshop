<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'your_database_username');
define('DB_PASS', 'your_database_password');
define('DB_NAME', 'ma_umiya_engineering');

// Simple authentication
$ADMIN_USERNAME = 'admin';
$ADMIN_PASSWORD = 'admin123'; // CHANGE THIS!

// Handle login
if (isset($_POST['login'])) {
    if ($_POST['username'] === $ADMIN_USERNAME && $_POST['password'] === $ADMIN_PASSWORD) {
        $_SESSION['admin_logged_in'] = true;
        header('Location: admin_panel.php');
        exit;
    } else {
        $login_error = 'Invalid credentials';
    }
}

// Handle logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin_panel.php');
    exit;
}

// Check if logged in
if (!isset($_SESSION['admin_logged_in'])) {
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Admin Login - Ma Umiya Engineering</title>
        <style>
            * { margin: 0; padding: 0; box-sizing: border-box; }
            body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #2563eb, #1d4ed8); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
            .login-container { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); width: 100%; max-width: 400px; }
            h1 { color: #2563eb; margin-bottom: 30px; text-align: center; }
            .form-group { margin-bottom: 20px; }
            label { display: block; margin-bottom: 5px; color: #333; font-weight: 500; }
            input { width: 100%; padding: 12px; border: 2px solid #e2e8f0; border-radius: 5px; font-size: 16px; }
            input:focus { outline: none; border-color: #2563eb; }
            button { width: 100%; padding: 12px; background: #2563eb; color: white; border: none; border-radius: 5px; font-size: 16px; font-weight: 600; cursor: pointer; }
            button:hover { background: #1d4ed8; }
            .error { background: #fee; color: #c00; padding: 10px; border-radius: 5px; margin-bottom: 20px; }
        </style>
    </head>
    <body>
        <div class="login-container">
            <h1>🔐 Admin Login</h1>
            <?php if (isset($login_error)): ?>
                <div class="error"><?php echo $login_error; ?></div>
            <?php endif; ?>
            <form method="POST">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" name="login">Login</button>
            </form>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Connect to database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('Connection failed: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

// Handle status update
if (isset($_POST['update_status'])) {
    $id = intval($_POST['submission_id']);
    $status = $_POST['status'];
    $notes = $_POST['notes'];
    
    $stmt = $conn->prepare("UPDATE contact_submissions SET status = ?, notes = ? WHERE id = ?");
    $stmt->bind_param('ssi', $status, $notes, $id);
    $stmt->execute();
    $stmt->close();
    
    header('Location: admin_panel.php?updated=1');
    exit;
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM contact_submissions WHERE id = ?");
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
    
    header('Location: admin_panel.php?deleted=1');
    exit;
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';
$service_filter = isset($_GET['service']) ? $_GET['service'] : 'all';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT cs.*, s.service_name FROM contact_submissions cs LEFT JOIN services s ON cs.service = s.service_code WHERE 1=1";
$params = [];
$types = '';

if ($status_filter !== 'all') {
    $query .= " AND cs.status = ?";
    $params[] = $status_filter;
    $types .= 's';
}

if ($service_filter !== 'all') {
    $query .= " AND cs.service = ?";
    $params[] = $service_filter;
    $types .= 's';
}

if (!empty($search)) {
    $query .= " AND (cs.name LIKE ? OR cs.phone LIKE ? OR cs.email LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

$query .= " ORDER BY cs.submitted_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

// Get statistics
$stats_query = "SELECT 
    COUNT(*) as total,
    COUNT(CASE WHEN status = 'new' THEN 1 END) as new_count,
    COUNT(CASE WHEN status = 'contacted' THEN 1 END) as contacted_count,
    COUNT(CASE WHEN status = 'completed' THEN 1 END) as completed_count
FROM contact_submissions";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel - Ma Umiya Engineering</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: Arial, sans-serif; background: #f5f5f5; }
        .header { background: #2563eb; color: white; padding: 20px; display: flex; justify-content: space-between; align-items: center; }
        .header h1 { font-size: 24px; }
        .logout-btn { background: white; color: #2563eb; padding: 8px 20px; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; }
        .container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .stat-card h3 { color: #666; font-size: 14px; margin-bottom: 10px; }
        .stat-card .number { font-size: 32px; font-weight: bold; color: #2563eb; }
        .filters { background: white; padding: 20px; border-radius: 10px; margin-bottom: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        .filters form { display: flex; gap: 15px; flex-wrap: wrap; align-items: end; }
        .filter-group { flex: 1; min-width: 200px; }
        .filter-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .filter-group select, .filter-group input { width: 100%; padding: 8px; border: 2px solid #e2e8f0; border-radius: 5px; }
        .filter-btn { padding: 8px 20px; background: #2563eb; color: white; border: none; border-radius: 5px; cursor: pointer; }
        .submissions { background: white; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; min-width: 800px; }
        th { background: #f8fafc; padding: 15px; text-align: left; font-weight: 600; color: #333; border-bottom: 2px solid #e2e8f0; }
        td { padding: 15px; border-bottom: 1px solid #e2e8f0; }
        .status-badge { padding: 5px 10px; border-radius: 20px; font-size: 12px; font-weight: 600; }
        .status-new { background: #fef3c7; color: #92400e; }
        .status-contacted { background: #dbeafe; color: #1e40af; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .action-btn { padding: 5px 10px; margin: 0 5px; border: none; border-radius: 5px; cursor: pointer; font-size: 12px; }
        .view-btn { background: #2563eb; color: white; }
        .delete-btn { background: #ef4444; color: white; }
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; }
        .modal-content { background: white; max-width: 600px; margin: 50px auto; padding: 30px; border-radius: 10px; max-height: 80vh; overflow-y: auto; }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .close-modal { font-size: 30px; cursor: pointer; color: #999; }
        .detail-row { margin-bottom: 15px; }
        .detail-row label { font-weight: 600; color: #666; display: block; margin-bottom: 5px; }
        .detail-row .value { color: #333; }
        .success-msg { background: #d1fae5; color: #065f46; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        @media (max-width: 768px) {
            .filters form { flex-direction: column; }
            .stat-card .number { font-size: 24px; }
            .header h1 { font-size: 18px; }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>📊 Ma Umiya Engineering - Admin Panel</h1>
        <a href="?logout=1" class="logout-btn">Logout</a>
    </div>

    <div class="container">
        <?php if (isset($_GET['updated'])): ?>
            <div class="success-msg">✓ Submission updated successfully!</div>
        <?php endif; ?>
        
        <?php if (isset($_GET['deleted'])): ?>
            <div class="success-msg">✓ Submission deleted successfully!</div>
        <?php endif; ?>

        <div class="stats">
            <div class="stat-card">
                <h3>Total Submissions</h3>
                <div class="number"><?php echo $stats['total']; ?></div>
            </div>
            <div class="stat-card">
                <h3>New</h3>
                <div class="number"><?php echo $stats['new_count']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Contacted</h3>
                <div class="number"><?php echo $stats['contacted_count']; ?></div>
            </div>
            <div class="stat-card">
                <h3>Completed</h3>
                <div class="number"><?php echo $stats['completed_count']; ?></div>
            </div>
        </div>

        <div class="filters">
            <form method="GET">
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="new" <?php echo $status_filter === 'new' ? 'selected' : ''; ?>>New</option>
                        <option value="contacted" <?php echo $status_filter === 'contacted' ? 'selected' : ''; ?>>Contacted</option>
                        <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Service</label>
                    <select name="service">
                        <option value="all">All Services</option>
                        <option value="fan">Fan Repair</option>
                        <option value="cooler">Cooler Repair</option>
                        <option value="iron">Iron Repair</option>
                        <option value="charger">Charger Repair</option>
                        <option value="submersible">Submersible Pump</option>
                        <option value="tubewell">Tubewell Pump</option>
                        <option value="openwell">Openwell Pump</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label>Search</label>
                    <input type="text" name="search" placeholder="Name, phone, email..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <button type="submit" class="filter-btn">Filter</button>
            </form>
        </div>

        <div class="submissions">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Service</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><?php echo htmlspecialchars($row['name']); ?></td>
                        <td><a href="tel:<?php echo $row['phone']; ?>"><?php echo $row['phone']; ?></a></td>
                        <td><?php echo htmlspecialchars($row['service_name']); ?></td>
                        <td><span class="status-badge status-<?php echo $row['status']; ?>"><?php echo ucfirst($row['status']); ?></span></td>
                        <td><?php echo date('d M Y, h:i A', strtotime($row['submitted_at'])); ?></td>
                        <td>
                            <button class="action-btn view-btn" onclick="viewSubmission(<?php echo $row['id']; ?>)">View</button>
                            <button class="action-btn delete-btn" onclick="if(confirm('Delete this submission?')) location.href='?delete=<?php echo $row['id']; ?>'">Delete</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="modal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Submission Details</h2>
                <span class="close-modal" onclick="closeModal()">&times;</span>
            </div>
            <div id="modal-body"></div>
        </div>
    </div>

    <script>
        function viewSubmission(id) {
            fetch('get_submission.php?id=' + id)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const s = data.submission;
                        document.getElementById('modal-body').innerHTML = `
                            <div class="detail-row">
                                <label>Name:</label>
                                <div class="value">${s.name}</div>
                            </div>
                            <div class="detail-row">
                                <label>Phone:</label>
                                <div class="value"><a href="tel:${s.phone}">${s.phone}</a> | <a href="https://wa.me/91${s.phone}" target="_blank">WhatsApp</a></div>
                            </div>
                            <div class="detail-row">
                                <label>Email:</label>
                                <div class="value">${s.email || 'N/A'}</div>
                            </div>
                            <div class="detail-row">
                                <label>Service:</label>
                                <div class="value">${s.service_name}</div>
                            </div>
                            <div class="detail-row">
                                <label>Message:</label>
                                <div class="value">${s.message}</div>
                            </div>
                            <div class="detail-row">
                                <label>Submitted:</label>
                                <div class="value">${new Date(s.submitted_at).toLocaleString()}</div>
                            </div>
                            <form method="POST" style="margin-top: 20px;">
                                <input type="hidden" name="submission_id" value="${s.id}">
                                <div class="detail-row">
                                    <label>Status:</label>
                                    <select name="status" style="width: 100%; padding: 8px; border: 2px solid #e2e8f0; border-radius: 5px;">
                                        <option value="new" ${s.status === 'new' ? 'selected' : ''}>New</option>
                                        <option value="contacted" ${s.status === 'contacted' ? 'selected' : ''}>Contacted</option>
                                        <option value="completed" ${s.status === 'completed' ? 'selected' : ''}>Completed</option>
                                        <option value="cancelled" ${s.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                                    </select>
                                </div>
                                <div class="detail-row">
                                    <label>Notes:</label>
                                    <textarea name="notes" rows="3" style="width: 100%; padding: 8px; border: 2px solid #e2e8f0; border-radius: 5px;">${s.notes || ''}</textarea>
                                </div>
                                <button type="submit" name="update_status" style="width: 100%; padding: 12px; background: #2563eb; color: white; border: none; border-radius: 5px; cursor: pointer; font-weight: 600;">Update</button>
                            </form>
                        `;
                        document.getElementById('modal').style.display = 'block';
                    }
                });
        }

        function closeModal() {
            document.getElementById('modal').style.display = 'none';
        }

        window.onclick = function(event) {
            const modal = document.getElementById('modal');
            if (event.target === modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>
<?php
$conn->close();
?>