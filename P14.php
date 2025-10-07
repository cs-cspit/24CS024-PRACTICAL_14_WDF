<?php
    session_start();
    $_SESSION['role'] = 'admin';
    
    $db = new mysqli('localhost', 'root', '');
    $dbname = 'project_admin_dashboard';

    $db->query("CREATE DATABASE IF NOT EXISTS $dbname");
    $db->select_db($dbname);

    $db->query("CREATE TABLE IF NOT EXISTS users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(32) UNIQUE NOT NULL,
                password VARCHAR(255) NOT NULL
                )");

    $result = $db->query("SHOW COLUMNS FROM users LIKE 'status'");
    
    if ($result->num_rows === 0)
    {
        $db->query("ALTER TABLE users ADD COLUMN status ENUM('active','inactive') NOT NULL DEFAULT 'active'");
    }

    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') 
    {
        echo "<h2 style='color:#c62828;font-family:cursive;text-align:center;'>Access denied: Admins only.</h2>";
        exit;
    }

    if (isset($_GET['delete']) && is_numeric($_GET['delete'])) 
    {
        $id = intval($_GET['delete']);
        $query = $db->prepare("DELETE FROM users WHERE id=?");
        $query->bind_param("i", $id);
        $query->execute();
        $query->close();
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }

    if (!empty($_GET['toggle']) && is_numeric($_GET['toggle'])) 
    {
        $id = intval($_GET['toggle']);
        $cur = $db->query("SELECT status FROM users WHERE id=$id")->fetch_assoc()['status'];
        $next = ($cur === "active") ? "inactive" : "active";
        $q = $db->prepare("UPDATE users SET status=? WHERE id=?");
        $q->bind_param("si", $next, $id);
        $q->execute();
        $q->close();
        header("Location: ".$_SERVER['PHP_SELF']);
        exit;
    }
    
    $msg = "";

    if ($_SERVER['REQUEST_METHOD']=="POST" && isset($_POST['update'])) 
    {
        $id = intval($_POST['user_id']);
        $username = trim($_POST['username']);
        
        if (preg_match('/^[A-Za-z ]{3,}$/', $username))
        {
            $q = $db->prepare("UPDATE users SET username=? WHERE id=?");
            $q->bind_param("si", $username, $id);
            $q->execute();
            $msg = "Username updated!";
            $q->close();
        }
        else 
        {
            $msg = "Invalid username!";
        }
    }
    
    $users = $db->query("SELECT id, username, status FROM users ORDER BY id ASC")->fetch_all(MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <title>Admin Dashboard</title>
        <style>
            body 
            {
                margin:0;
                background:#fff5f5;
                font-family:cursive;
            }
            h2 
            { 
                color:#c62828; 
                font-family:cursive; 
                text-align:center; 
                margin-top:36px; 
            }
            #admin-card 
            {
                background:#c62828; 
                color:#fff; 
                border-radius:17px; 
                width:750px; 
                margin:40px auto;
                box-shadow:0 0 34px rgba(198,40,40,0.10); 
                padding:36px 46px 28px 46px;
                font-family:cursive;
            }
            table 
            {
                width: 100%;
                border-collapse: collapse;
                font-family:cursive;
                margin-top:16px;
                background: #fff5f5;
                color:#c62828;
                border-radius: 10px;
            }
            th, td 
            {
                padding: 16px 10px;
                text-align: left;
                font-size: 18px;
                border-bottom: 1px solid #c62828;
                font-family: cursive;
            }
            th 
            { 
                background: #fff; 
                color: #c62828; 
            }
            tr:last-child td 
            { 
                border-bottom:none; 
            }
            button, .btn 
            {
                padding:9px 22px;
                border-radius:6px;
                border:none;
                font-size:16px;
                font-family:cursive;
                background:rgb(25,255,255);
                color:#c62828; cursor:pointer;
                margin-right:8px;
            }
            button:hover, .btn:hover 
            {
                background:rgb(0,200,200);
                color:#fff;
            }
            .status-active 
            {
                background: #90ee90; 
                color: #333; 
                border-radius:5px; 
                padding:3px 11px; 
                margin-right:4px;
            }
            .status-inactive 
            {
                background: #ffcccb; 
                color:#c62828; 
                border-radius:5px; 
                padding:3px 11px; 
                margin-right:4px;
            }
            input.upin 
            { 
                font-family:cursive; 
                font-size:16px; 
                border-radius:5px; 
                border:1px solid #c62828; 
                margin-right:8px; 
                padding:4px 10px; 
                background:#fff5f5; 
                color:#c62828;
            }
            .succ 
            { 
                color:#90ee90; 
                text-align:center; 
                font-family:cursive; 
                margin-bottom:8px;
            }
            .err 
            { 
                color:#ffb3b3; 
                text-align:center; 
                font-family:cursive; 
                margin-bottom:8px;
            }
        </style>
    </head>
    <body>
        <h2>Admin User Management Dashboard</h2>
        <div id="admin-card">
            <?php if ($msg): ?>
                <div class="succ"><?= htmlspecialchars($msg) ?></div>
            <?php endif; ?>
            <table>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Status</th>
                    <th>Update Username</th>
                    <th>Actions</th>
                </tr>
                <?php foreach($users as $user): ?>
                <tr>
                    <td><?= $user['id'] ?></td>
                    <td><?= htmlspecialchars($user['username']) ?></td>
                    <td>
                        <span class="status-<?= $user['status'] ?>"><?= ucfirst($user['status']) ?></span>
                        <a class="btn" href="?toggle=<?= $user['id'] ?>">Toggle</a>
                    </td>
                    <td>
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="user_id" value="<?= $user['id'] ?>">
                        <input class="upin" type="text" name="username" required placeholder="New name">
                        <button type="submit" name="update">Update</button>
                    </form>
                    </td>
                    <td>
                        <a class="btn" href="?delete=<?= $user['id'] ?>" onclick="return confirm('Delete this user?');">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if (count($users) < 1): ?>
                <tr><td colspan="5" style="text-align:center;color:#c62828;">No users found.</td></tr>
                <?php endif; ?>
            </table>
        </div>
    </body>
</html>