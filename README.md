# Hospital Dashboard - RBAC System

A simple Role-Based Access Control (RBAC) dashboard demonstrating authentication, role/permission/group management, and API endpoint testing.

## Features

- **5 Main Pages:**
  1. **API Tester** - Test 7 demo API endpoints with 200/401/403 responses
  2. **Roles** - View and manage user roles
  3. **Permissions** - View and manage permissions
  4. **Groups** - View groups and their assigned permissions
  5. **Users** - View users and edit their roles, permissions, and groups

- **Authentication System** - Login/logout with token-based sessions
- **RBAC Management** - Assign roles, permissions, and groups to users
- **API Testing** - Interactive testing of endpoints with visual response display

## Setup Instructions

### 1. Database Setup

1. Open phpMyAdmin or MySQL command line
2. Import the `database.sql` file:
   ```sql
   mysql -u root -p < database.sql
   ```
   Or use phpMyAdmin's import feature

### 2. Configuration

The database configuration is in `config.php`. Default settings:
- Host: `localhost`
- Database: `rbac_dashboard`
- User: `root`
- Password: (empty)

Modify these if needed.

### 3. Web Server

Since you're using XAMPP:
1. Place the project in `C:\xampp1\htdocs\BrokenAccessControll\`
2. Start Apache and MySQL from XAMPP Control Panel
3. Access the application at: `http://localhost/BrokenAccessControll/`

## Default Users

The database includes 3 sample users (password for all: `password`):

1. **Dr. Alice** (`alice@hospital.com`)
   - Role: Clinician
   - Can test Clinician endpoints

2. **Bob Admin** (`bob@hospital.com`)
   - Role: Admin
   - Can test Admin endpoints

3. **Nurse Carol** (`carol@hospital.com`)
   - Role: Nurse
   - Can test Nurse endpoints

## API Endpoints

### Demo Endpoints (Page 1 - API Tester)

All endpoints are accessible via `api/demo.php?endpoint={endpoint_name}`:

1. `get_all_appointments` - Requires: Admin
2. `get_my_appointments` - Requires: Clinician
3. `create_appointment` - Requires: Clinician
4. `update_appointment` - Requires: Clinician
5. `delete_appointment` - Requires: Admin
6. `view_patients` - Requires: Nurse
7. `generate_reports` - Requires: Admin

**Response Codes:**
- **200 OK** - User is authenticated and has required role
- **401 Unauthorized** - User is not logged in or token is invalid
- **403 Forbidden** - User is logged in but doesn't have required role

### Backend API Endpoints

- `api/auth.php?action=login` - POST - Login
- `api/auth.php?action=logout` - POST - Logout
- `api/auth.php?action=me` - GET - Get current user
- `api/roles.php` - GET/POST/PUT/DELETE - Manage roles
- `api/permissions.php` - GET/POST/PUT/DELETE - Manage permissions
- `api/groups.php` - GET/POST/PUT/DELETE - Manage groups
- `api/users.php` - GET/PUT - Manage users

## Testing Scenarios

### Testing 200/401/403 Responses

1. **401 Unauthorized:**
   - Logout (or don't login)
   - Click "Send Request" on any endpoint
   - Should see red/orange response with 401 status

2. **403 Forbidden:**
   - Login as "Dr. Alice" (Clinician)
   - Try to access "Get All Appointments" (requires Admin)
   - Should see red response with 403 status

3. **200 Success:**
   - Login as "Bob Admin" (Admin)
   - Access "Get All Appointments"
   - Should see green response with 200 status

## Project Structure

```
BrokenAccessControll/
├── api/
│   ├── auth.php          # Authentication endpoints
│   ├── demo.php          # Demo API endpoints
│   ├── roles.php         # Roles CRUD
│   ├── permissions.php   # Permissions CRUD
│   ├── groups.php        # Groups CRUD
│   └── users.php         # Users management
├── css/
│   └── style.css         # Main stylesheet
├── js/
│   └── app.js            # Main JavaScript application
├── config.php            # Database configuration
├── database.sql          # Database schema and sample data
├── index.php             # Main dashboard page
└── README.md             # This file
```

## Technologies Used

- **Backend:** PHP 7.4+ with PDO
- **Frontend:** HTML5, CSS3, JavaScript (jQuery)
- **Database:** MySQL/MariaDB
- **Authentication:** Token-based sessions

## Notes

- The application uses localStorage to persist authentication tokens
- All API responses are in JSON format
- The UI is designed to be simple and functional, focusing on demonstrating RBAC concepts
- Toggle switches are used for assigning roles/permissions/groups to users

