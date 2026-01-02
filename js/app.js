// Global state
let currentToken = localStorage.getItem('auth_token') || null;
let currentUser = null;

// Helper function to get AJAX headers with authentication
function getAuthHeaders() {
    const headers = {
        'Content-Type': 'application/json'
    };
    if (currentToken) {
        headers['Authorization'] = 'Bearer ' + currentToken;
    }
    return headers;
}

// Helper function to handle AJAX errors (401/403)
function handleAuthError(xhr, callback) {
    let response = {};
    try {
        if (xhr.responseText) {
            response = JSON.parse(xhr.responseText);
        }
    } catch (e) {
        response = { message: xhr.statusText || 'Unknown error' };
    }
    
    if (xhr.status === 401) {
        alert('Session expired. Please login again.');
        logout();
    } else if (xhr.status === 403) {
        alert('Access denied: ' + (response.error || response.message || 'Insufficient permissions'));
        if (callback) callback();
    } else {
        alert('Error: ' + (response.message || response.error || 'Unknown error'));
        if (callback) callback();
    }
}

// Initialize app
$(document).ready(function() {
    checkAuth();
    loadPage('api-tester');
    
    // Navigation
    $('.sidebar nav a').on('click', function(e) {
        e.preventDefault();
        const page = $(this).data('page');
        loadPage(page);
        $('.sidebar nav a').removeClass('active');
        $(this).addClass('active');
    });
});

// Authentication
function checkAuth() {
    if (currentToken) {
        $.ajax({
            url: 'api/auth.php?action=me',
            method: 'GET',
            headers: {
                'Authorization': 'Bearer ' + currentToken
            },
            success: function(response) {
                if (response.status === 200) {
                    currentUser = response.user;
                    showUserInfo();
                } else {
                    logout();
                }
            },
            error: function() {
                logout();
            }
        });
    } else {
        showLoginForm();
    }
}

function login() {
    const email = $('#login-email').val();
    const password = $('#login-password').val();
    
    $.ajax({
        url: 'api/auth.php?action=login',
        method: 'POST',
        contentType: 'application/json',
        data: JSON.stringify({ email, password }),
        success: function(response) {
            if (response.status === 200) {
                currentToken = response.token;
                currentUser = response.user;
                localStorage.setItem('auth_token', currentToken);
                showUserInfo();
                alert('Login successful!');
            } else {
                alert('Login failed: ' + response.message);
            }
        },
        error: function(xhr) {
            const response = JSON.parse(xhr.responseText);
            alert('Login failed: ' + response.message);
        }
    });
}

function logout() {
    if (currentToken) {
        $.ajax({
            url: 'api/auth.php?action=logout',
            method: 'POST',
            data: { token: currentToken }
        });
    }
    currentToken = null;
    currentUser = null;
    localStorage.removeItem('auth_token');
    showLoginForm();
}

function showLoginForm() {
    $('#login-form').show();
    $('#user-info').hide();
}

function showUserInfo() {
    $('#login-form').hide();
    $('#user-info').show();
    $('#current-user-name').text(currentUser.name);
    $('#current-user-role').text('Roles: ' + currentUser.roles.join(', '));
}

// Page loading
function loadPage(page) {
    switch(page) {
        case 'api-tester':
            loadAPITester();
            break;
        case 'roles':
            loadRoles();
            break;
        case 'permissions':
            loadPermissions();
            break;
        case 'groups':
            loadGroups();
            break;
        case 'users':
            loadUsers();
            break;
    }
}

// API Tester Page
function loadAPITester() {
    const endpoints = [
        { id: 'get_all_appointments', name: 'Get All Appointments', role: 'Admin', description: 'Retrieve all appointments in the system' },
        { id: 'get_my_appointments', name: 'Get My Appointments', role: 'Clinician', description: 'Retrieve appointments assigned to the current clinician' },
        { id: 'create_appointment', name: 'Create Appointment', role: 'Clinician', description: 'Create a new appointment' },
        { id: 'update_appointment', name: 'Update Appointment', role: 'Clinician', description: 'Update an existing appointment' },
        { id: 'delete_appointment', name: 'Delete Appointment', role: 'Admin', description: 'Delete an appointment from the system' },
        { id: 'view_patients', name: 'View Patients', role: 'Nurse', description: 'View patient information' },
        { id: 'generate_reports', name: 'Generate Reports', role: 'Admin', description: 'Generate system reports' }
    ];
    
    let html = '<h1>API Tester</h1>';
    html += '<p>Test API endpoints and see responses. Each endpoint can return 200 (success), 401 (unauthorized), or 403 (forbidden).</p>';
    
    endpoints.forEach(endpoint => {
        html += `
            <div class="api-endpoint">
                <h3>${endpoint.name}</h3>
                <p style="color: #7f8c8d; margin-bottom: 10px; font-size: 14px;">${endpoint.description}</p>
                <div class="endpoint-info">
                    <span class="required-role">Required Role: ${endpoint.role}</span>
                </div>
                <button class="btn btn-primary" onclick="callEndpoint('${endpoint.id}', '${endpoint.role}')">Call</button>
                <div class="response-area" id="response-${endpoint.id}"></div>
            </div>
        `;
    });
    
    $('#page-content').html(html);
}

function callEndpoint(endpointId, requiredRole) {
    const responseArea = $('#response-' + endpointId);
    responseArea.removeClass('show success error-401 error-403');
    responseArea.addClass('show');
    responseArea.html('<div>Loading...</div>');
    
    // Prepare headers
    const headers = {};
    if (currentToken) {
        headers['Authorization'] = 'Bearer ' + currentToken;
    }
    
    // Make actual API call - backend will return appropriate status codes
    $.ajax({
        url: 'api/demo.php',
        method: 'GET',
        data: { endpoint: endpointId },
        headers: headers,
        success: function(response) {
            responseArea.removeClass('error-401 error-403');
            responseArea.addClass('success');
            responseArea.html(`
                <div><strong>Status ${response.status}: Success</strong></div>
                <pre>${JSON.stringify(response)}</pre>
            `);
        },
        error: function(xhr) {
            let response;
            try {
                response = JSON.parse(xhr.responseText);
            } catch (e) {
                response = { status: xhr.status, message: 'Error', error: xhr.statusText };
            }
            
            responseArea.removeClass('success');
            if (xhr.status === 401) {
                responseArea.addClass('error-401');
            } else if (xhr.status === 403) {
                responseArea.addClass('error-403');
            } else {
                responseArea.addClass('error-401');
            }
            
            responseArea.html(`
                <div><strong>Status ${response.status}: ${response.message || 'Error'}</strong></div>
                <pre>${JSON.stringify(response)}</pre>
            `);
        }
    });
}

// Roles Page
function loadRoles() {
    $.ajax({
        url: 'api/roles.php',
        method: 'GET',
        success: function(response) {
            let html = '<h1>Roles</h1>';
            html += '<table><thead><tr><th>ID</th><th>Role Name</th><th>Description</th></tr></thead><tbody>';
            
            response.data.forEach(role => {
                html += `<tr>
                    <td>${role.id}</td>
                    <td>${role.name}</td>
                    <td>${role.description || ''}</td>
                </tr>`;
            });
            
            html += '</tbody></table>';
            $('#page-content').html(html);
        }
    });
}

// Permissions Page
function loadPermissions() {
    $.ajax({
        url: 'api/permissions.php',
        method: 'GET',
        success: function(response) {
            let html = '<h1>Permissions</h1>';
            html += '<table><thead><tr><th>ID</th><th>Permission</th><th>Description</th></tr></thead><tbody>';
            
            response.data.forEach(permission => {
                html += `<tr>
                    <td>${permission.id}</td>
                    <td><code>${permission.name}</code></td>
                    <td>${permission.description || ''}</td>
                </tr>`;
            });
            
            html += '</tbody></table>';
            $('#page-content').html(html);
        }
    });
}

// Groups Page
function loadGroups() {
    $.ajax({
        url: 'api/groups.php',
        method: 'GET',
        success: function(response) {
            let html = '<h1>Groups</h1>';
            html += '<p>Groups can be assigned to users as a convenience. Each group can have multiple permissions.</p>';
            html += '<table><thead><tr><th>ID</th><th>Group Name</th><th>Description</th><th>Permissions</th><th>Actions</th></tr></thead><tbody>';
            
            response.data.forEach(group => {
                const permissions = group.permissions.map(p => p.name).join(', ') || 'None';
                html += `<tr>
                    <td>${group.id}</td>
                    <td>${group.name}</td>
                    <td>${group.description || ''}</td>
                    <td>${permissions}</td>
                    <td><button class="btn btn-primary" onclick="editGroup(${group.id})">Edit Permissions</button></td>
                </tr>`;
            });
            
            html += '</tbody></table>';
            $('#page-content').html(html);
        }
    });
}

function editGroup(groupId) {
    // Load group details
    $.ajax({
        url: 'api/groups.php?id=' + groupId,
        method: 'GET',
        headers: getAuthHeaders(),
        success: function(groupResponse) {
            const group = groupResponse.data;
            
            // Load all permissions
            $.ajax({
                url: 'api/permissions.php',
                method: 'GET',
                success: function(permsResponse) {
                    const permissions = permsResponse.data;
                    
                    // Build modal
                    let html = `
                        <div class="modal show" id="edit-group-modal">
                            <div class="modal-content">
                                <div class="modal-header">
                                    <h2>Edit Group Permissions</h2>
                                    <button class="modal-close" onclick="closeGroupModal()">&times;</button>
                                </div>
                                <p style="margin-bottom: 20px;"><strong>Group:</strong> ${group.name}</p>
                                
                                <div class="modal-section">
                                    <h3>Permissions</h3>
                    `;
                    
                    permissions.forEach(permission => {
                        const checked = group.permissions.some(p => p.id === permission.id) ? 'checked' : '';
                        html += `
                            <div class="toggle-item">
                                <label>${permission.name}</label>
                                <label class="switch">
                                    <input type="checkbox" class="permission-toggle" data-id="${permission.id}" ${checked}>
                                    <span class="slider"></span>
                                </label>
                            </div>
                        `;
                    });
                    
                    html += `
                                </div>
                                <div style="margin-top: 20px; text-align: right;">
                                    <button class="btn btn-primary" onclick="saveGroupPermissions(${groupId})">Save Changes</button>
                                    <button class="btn" onclick="closeGroupModal()" style="margin-left: 10px; background-color: #95a5a6; color: white;">Close</button>
                                </div>
                            </div>
                        </div>
                    `;
                    
                    $('body').append(html);
                }
            });
        },
        error: function(xhr) {
            handleAuthError(xhr);
        }
    });
}

function saveGroupPermissions(groupId) {
    const permissions = [];
    
    $('.permission-toggle:checked').each(function() {
        permissions.push(parseInt($(this).data('id')));
    });
    
    $.ajax({
        url: 'api/groups.php',
        method: 'PUT',
        headers: getAuthHeaders(),
        contentType: 'application/json',
        data: JSON.stringify({
            id: groupId,
            permissions: permissions
        }),
        success: function(response) {
            alert('Group permissions updated successfully!');
            closeGroupModal();
            loadGroups();
        },
        error: function(xhr) {
            let response = {};
            try {
                response = JSON.parse(xhr.responseText);
            } catch (e) {
                response = { message: xhr.statusText || 'Unknown error' };
            }
            
            if (xhr.status === 401) {
                alert('Session expired. Please login again.');
                logout();
            } else if (xhr.status === 403) {
                alert('Access denied: Only Admin can modify groups.');
            } else {
                alert('Error: ' + (response.message || 'Unknown error'));
            }
        }
    });
}

function closeGroupModal() {
    $('#edit-group-modal').remove();
}

// Users Page
function loadUsers() {
    $.ajax({
        url: 'api/users.php',
        method: 'GET',
        headers: getAuthHeaders(),
        success: function(response) {
            let html = '<h1>Users</h1>';
            html += '<table><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Actions</th></tr></thead><tbody>';
            
            response.data.forEach(user => {
                const roles = user.roles || 'None';
                html += `<tr>
                    <td>${user.id}</td>
                    <td>${user.name}</td>
                    <td>${user.email}</td>
                    <td>${roles}</td>
                    <td><button class="btn btn-primary" onclick="editUser(${user.id})">Edit</button></td>
                </tr>`;
            });
            
            html += '</tbody></table>';
            $('#page-content').html(html);
        }
    });
}

function editUser(userId) {
    // Load user details
    $.ajax({
        url: 'api/users.php?id=' + userId,
        method: 'GET',
        headers: getAuthHeaders(),
        success: function(userResponse) {
            const user = userResponse.data;
            
            // Load all roles, permissions, and groups
            $.when(
                $.ajax({ url: 'api/roles.php', method: 'GET' }),
                $.ajax({ url: 'api/permissions.php', method: 'GET' }),
                $.ajax({ url: 'api/groups.php', method: 'GET' })
            ).done(function(rolesRes, permsRes, groupsRes) {
                const roles = rolesRes[0].data;
                const permissions = permsRes[0].data;
                const groups = groupsRes[0].data;
                
                // Build modal
                let html = `
                    <div class="modal show" id="edit-user-modal">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2>Edit User Access</h2>
                                <button class="modal-close" onclick="closeModal()">&times;</button>
                            </div>
                            <p style="margin-bottom: 20px;"><strong>User:</strong> ${user.name}</p>
                            
                            <div class="modal-section">
                                <h3>Roles</h3>
                `;
                
                roles.forEach(role => {
                    const checked = user.roles.some(r => r.id === role.id) ? 'checked' : '';
                    html += `
                        <div class="toggle-item">
                            <label>${role.name}</label>
                            <label class="switch">
                                <input type="checkbox" class="role-toggle" data-id="${role.id}" ${checked}>
                                <span class="slider"></span>
                            </label>
                        </div>
                    `;
                });
                
                html += '</div><div class="modal-section"><h3>Permissions</h3>';
                
                permissions.forEach(permission => {
                    const checked = user.permissions.some(p => p.id === permission.id) ? 'checked' : '';
                    html += `
                        <div class="toggle-item">
                            <label>${permission.name}</label>
                            <label class="switch">
                                <input type="checkbox" class="permission-toggle" data-id="${permission.id}" ${checked}>
                                <span class="slider"></span>
                            </label>
                        </div>
                    `;
                });
                
                html += '</div><div class="modal-section"><h3>Groups</h3>';
                
                groups.forEach(group => {
                    const checked = user.groups.some(g => g.id === group.id) ? 'checked' : '';
                    html += `
                        <div class="toggle-item">
                            <label>${group.name}</label>
                            <label class="switch">
                                <input type="checkbox" class="group-toggle" data-id="${group.id}" ${checked}>
                                <span class="slider"></span>
                            </label>
                        </div>
                    `;
                });
                
                html += `
                            </div>
                            <div style="margin-top: 20px; text-align: right;">
                                <button class="btn btn-primary" onclick="saveUserAccess(${userId})">Save Changes</button>
                                <button class="btn" onclick="closeModal()" style="margin-left: 10px; background-color: #95a5a6; color: white;">Close</button>
                            </div>
                        </div>
                    </div>
                `;
                
                $('body').append(html);
            });
        }
    });
}

function saveUserAccess(userId) {
    const roles = [];
    const permissions = [];
    const groups = [];
    
    $('.role-toggle:checked').each(function() {
        roles.push(parseInt($(this).data('id')));
    });
    
    $('.permission-toggle:checked').each(function() {
        permissions.push(parseInt($(this).data('id')));
    });
    
    $('.group-toggle:checked').each(function() {
        groups.push(parseInt($(this).data('id')));
    });
    
    $.ajax({
        url: 'api/users.php',
        method: 'PUT',
        headers: getAuthHeaders(),
        contentType: 'application/json',
        data: JSON.stringify({
            id: userId,
            roles: roles,
            permissions: permissions,
            groups: groups
        }),
        success: function(response) {
            alert('User access updated successfully!');
            closeModal();
            loadUsers();
        },
        error: function(xhr) {
            let response = {};
            try {
                response = JSON.parse(xhr.responseText);
            } catch (e) {
                response = { message: xhr.statusText || 'Unknown error' };
            }
            
            if (xhr.status === 401) {
                alert('Session expired. Please login again.');
                logout();
            } else if (xhr.status === 403) {
                alert('Access denied: Only Admin can modify users.');
            } else {
                alert('Error: ' + (response.message || 'Unknown error'));
            }
        }
    });
}

function closeModal() {
    $('#edit-user-modal').remove();
}

