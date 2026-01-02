<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital Dashboard - RBAC</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
    <div class="dashboard-container">
        <aside class="sidebar">
            <h2>Hospital Dashboard</h2>
            <nav>
                <ul>
                    <li><a href="#" data-page="api-tester">API Tester</a></li>
                    <li><a href="#" data-page="roles">Roles</a></li>
                    <li><a href="#" data-page="permissions">Permissions</a></li>
                    <li><a href="#" data-page="groups">Groups</a></li>
                    <li><a href="#" data-page="users">Users</a></li>
                </ul>
            </nav>
            <div class="auth-section">
                <div id="login-form">
                    <h3>Login</h3>
                    <input type="email" id="login-email" placeholder="Email" value="alice@hospital.com">
                    <input type="password" id="login-password" placeholder="Password" value="password">
                    <button onclick="login()">Login</button>
                </div>
                <div id="user-info" style="display: none;">
                    <p><strong id="current-user-name"></strong></p>
                    <p><small id="current-user-role"></small></p>
                    <button onclick="logout()">Logout</button>
                </div>
            </div>
        </aside>
        
        <main class="main-content">
            <div id="page-content">
                <h1>Welcome to Hospital Dashboard</h1>
                <p>Please select a page from the sidebar.</p>
            </div>
        </main>
    </div>
    
    <script src="js/app.js"></script>
</body>
</html>





