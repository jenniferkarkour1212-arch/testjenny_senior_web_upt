// Global variables
let currentUser = null;

// API base URL
const API_URL = '../php/admin_api.php';

// Helper functions
const byId = (id) => document.getElementById(id);

function showMessage(elementId, message, type = 'error') {
	const el = byId(elementId);
	el.innerHTML = `<div class="${type}">${message}</div>`;
	setTimeout(() => el.innerHTML = '', 5000);
}

function setLoading(element, loading) {
	if (loading) {
		element.classList.add('loading');
	} else {
		element.classList.remove('loading');
	}
}

// API functions
async function apiCall(url, options = {}) {
	try {
		const response = await fetch(url, {
			headers: {
				'Content-Type': 'application/json',
				...options.headers
			},
			...options
		});

		const responseText = await response.text();

		let data;
		try {
			data = JSON.parse(responseText);
		} catch (parseError) {
			throw new Error('Server returned invalid JSON.');
		}

		if (!response.ok) {
			throw new Error(data.error || 'Request failed');
		}

		return data;
	} catch (error) {
		throw error;
	}
}

// Login functionality
function initLogin() {
	const loginForm = byId('admin-login-form');
	loginForm.addEventListener('submit', async (e) => {
		e.preventDefault();

		const submitBtn = e.target.querySelector('button[type="submit"]');
		setLoading(submitBtn, true);

		try {
			const email = byId('admin-email').value.trim();
			const password = byId('admin-password').value;

			const admin = await apiCall(`${API_URL}?action=login`, {
				method: 'POST',
				body: JSON.stringify({ email, password })
			});

			currentUser = admin;
			byId('whoami').textContent = `Logged in as ${admin.name} (${admin.role})`;

			byId('login-panel').style.display = 'none';
			byId('dashboard-menu').style.display = 'block';

		} catch (error) {
			showMessage('login-message', error.message, 'error');
		} finally {
			setLoading(submitBtn, false);
		}
	});
}

// Navigation functions
function showAdminPanel() {
	byId('dashboard-menu').style.display = 'none';
	byId('manage-admins-panel').style.display = 'block';
	renderAdminsTable();
}

function showUsersPanel() {
	byId('dashboard-menu').style.display = 'none';
	byId('manage-users-panel').style.display = 'block';
	renderUsersTable();
}

function showReservationsPanel() {
	byId('dashboard-menu').style.display = 'none';
	byId('reservations-panel').style.display = 'block';
	renderReservationsTable();
}

function showParkingPanel() {
	byId('dashboard-menu').style.display = 'none';
	byId('parking-panel').style.display = 'block';
	renderParkingTable();
}

function backToDashboard() {
	byId('manage-admins-panel').style.display = 'none';
	byId('manage-users-panel').style.display = 'none';
	byId('reservations-panel').style.display = 'none';
	byId('parking-panel').style.display = 'none';
	byId('dashboard-menu').style.display = 'block';
}

// Render admins table
async function renderAdminsTable() {
	try {
		const admins = await apiCall(`${API_URL}?action=admins`);

		let html = `<table>
		  <thead>
			<tr>
			  <th>Name</th>
			  <th>Email</th>
			  <th>Role</th>
			  <th>Status</th>
			  <th>Actions</th>
			</tr>
		  </thead>
		  <tbody>`;

		admins.forEach(admin => {
			html += `<tr>
			  <td>${admin.name}</td>
			  <td>${admin.email}</td>
			  <td>
				<select data-id="${admin.id}" class="role-change">
				  <option value="admin" ${admin.role === 'admin' ? 'selected' : ''}>Admin</option>
				  <option value="superAdmin" ${admin.role === 'superAdmin' ? 'selected' : ''}>Super Admin</option>
				</select>
			  </td>
			  <td>${admin.active ? '<span class="badge ok">Active</span>' : '<span class="badge no">Disabled</span>'}</td>
			  <td>
				<button data-id="${admin.id}" class="toggle small-btn">${admin.active ? 'Disable' : 'Enable'}</button>
				<button data-id="${admin.id}" class="reset small-btn btn-ghost">Reset PW</button>
				<button data-id="${admin.id}" class="remove small-btn btn-danger">Remove</button>
			  </td>
			</tr>`;
		});

		html += '</tbody></table>';
		byId('admins-table').innerHTML = html;

		// Add event listeners
		attachAdminTableEvents();

	} catch (error) {
		byId('admins-table').innerHTML = `<div class="error">Failed to load admins: ${error.message}</div>`;
	}
}

// Render users table
async function renderUsersTable() {
	try {
		const users = await apiCall(`${API_URL}?action=users`);

		let html = `<table>
		  <thead>
			<tr>
			  <th>ID</th>
			  <th>Name</th>
			  <th>Email</th>
			  <th>Phone</th>
			  <th>License Plate</th>
			  <th>Created</th>
			  <th>Actions</th>
			</tr>
		  </thead>
		  <tbody>`;

		users.forEach(user => {
			const createdDate = new Date(user.created_at).toLocaleDateString();
			html += `<tr>
			  <td>${user.id}</td>
			  <td>${user.name}</td>
			  <td>${user.email}</td>
			  <td>${user.phone || '-'}</td>
			  <td>${user.license_plate || '-'}</td>
			  <td>${createdDate}</td>
			  <td>
				<button data-id="${user.id}" class="delete-user small-btn btn-danger">Delete</button>
			  </td>
			</tr>`;
		});

		html += '</tbody></table>';
		byId('users-table').innerHTML = html;

		// Add delete user event listeners
		byId('users-table').querySelectorAll('.delete-user').forEach(btn => {
			btn.addEventListener('click', async (e) => {
				const userId = e.target.dataset.id;
				if (confirm('Are you sure you want to delete this user?')) {
					try {
						await apiCall(`${API_URL}?action=user&id=${userId}`, { method: 'DELETE' });
						renderUsersTable();
					} catch (error) {
						alert('Failed to delete user: ' + error.message);
					}
				}
			});
		});

	} catch (error) {
		byId('users-table').innerHTML = `<div class="error">Failed to load users: ${error.message}</div>`;
	}
}

// Render reservations table
async function renderReservationsTable() {
	try {
		const reservations = await apiCall(`${API_URL}?action=reservations`);

		let html = `<table>
		  <thead>
			<tr>
			  <th>ID</th>
			  <th>Spot</th>
			  <th>Customer</th>
			  <th>Phone</th>
			  <th>Email</th>
			  <th>Start Time</th>
			  <th>End Time</th>
			  <th>Status</th>
			  <th>Amount</th>
			</tr>
		  </thead>
		  <tbody>`;

		reservations.forEach(reservation => {
			const startTime = new Date(reservation.start_time).toLocaleString();
			const endTime = reservation.end_time ? new Date(reservation.end_time).toLocaleString() : '-';
			const statusBadge = reservation.status === 'active' ? 'ok' : reservation.status === 'completed' ? 'badge' : 'no';

			html += `<tr>
			  <td>${reservation.id}</td>
			  <td>${reservation.spot_number}</td>
			  <td>${reservation.customer_name}</td>
			  <td>${reservation.customer_phone || '-'}</td>
			  <td>${reservation.customer_email || '-'}</td>
			  <td>${startTime}</td>
			  <td>${endTime}</td>
			  <td><span class="badge ${statusBadge}">${reservation.status}</span></td>
			  <td>${reservation.amount ? '$' + reservation.amount : '-'}</td>
			</tr>`;
		});

		html += '</tbody></table>';
		byId('reservations-table').innerHTML = html;

	} catch (error) {
		byId('reservations-table').innerHTML = `<div class="error">Failed to load reservations: ${error.message}</div>`;
	}
}

// Render parking spots table
async function renderParkingTable() {
	try {
		const spots = await apiCall(`${API_URL}?action=parking_spots`);

		let html = `<table>
		  <thead>
			<tr>
			  <th>ID</th>
			  <th>Spot Number</th>
			  <th>Status</th>
			  <th>Floor</th>
			  <th>Section</th>
			  <th>Type</th>
			  <th>Rate/Hour</th>
			  <th>Actions</th>
			</tr>
		  </thead>
		  <tbody>`;

		spots.forEach(spot => {
			const statusOptions = ['available', 'occupied', 'reserved', 'maintenance'];
			const typeOptions = ['regular', 'handicapped', 'electric', 'compact'];

			let statusClass = 'badge ';
			switch(spot.status) {
				case 'available': statusClass += 'ok'; break;
				case 'occupied': statusClass += 'no'; break;
				case 'reserved': statusClass += 'badge'; break;
				case 'maintenance': statusClass += 'no'; break;
			}

			html += `<tr>
			  <td>${spot.id}</td>
			  <td><strong>${spot.spot_number}</strong></td>
			  <td>
				<select data-id="${spot.id}" data-field="status" class="spot-update">
				  ${statusOptions.map(status => 
					`<option value="${status}" ${spot.status === status ? 'selected' : ''}>${status}</option>`
				  ).join('')}
				</select>
			  </td>
			  <td>${spot.floor_level || '-'}</td>
			  <td>${spot.section || '-'}</td>
			  <td>
				<select data-id="${spot.id}" data-field="spot_type" class="spot-update">
				  ${typeOptions.map(type => 
					`<option value="${type}" ${spot.spot_type === type ? 'selected' : ''}>${type}</option>`
				  ).join('')}
				</select>
			  </td>
			  <td>
				<input type="number" step="0.01" min="0" value="${spot.hourly_rate}" 
				       data-id="${spot.id}" data-field="hourly_rate" class="spot-rate" 
				       style="width:80px;padding:4px;border:1px solid #ccc;border-radius:4px">
			  </td>
			  <td>
				<button data-id="${spot.id}" class="save-spot small-btn">Save</button>
			  </td>
			</tr>`;
		});

		html += '</tbody></table>';
		byId('parking-table').innerHTML = html;

		// Add event listeners for parking spot updates
		attachParkingTableEvents();

	} catch (error) {
		byId('parking-table').innerHTML = `<div class="error">Failed to load parking spots: ${error.message}</div>`;
	}
}

// Attach parking table event listeners
function attachParkingTableEvents() {
	// Auto-update on status and type change
	byId('parking-table').querySelectorAll('.spot-update').forEach(select => {
		select.addEventListener('change', async (e) => {
			const spotId = e.target.dataset.id;
			const field = e.target.dataset.field;
			const value = e.target.value;

			try {
				await apiCall(`${API_URL}?action=parking_spot`, {
					method: 'PUT',
					body: JSON.stringify({ id: spotId, [field]: value })
				});

				// Show success briefly
				e.target.style.backgroundColor = '#dcfce7';
				setTimeout(() => e.target.style.backgroundColor = '', 1000);

			} catch (error) {
				alert('Failed to update spot: ' + error.message);
				// Revert the change
				renderParkingTable();
			}
		});
	});

	// Save button for rate changes
	byId('parking-table').querySelectorAll('.save-spot').forEach(btn => {
		btn.addEventListener('click', async (e) => {
			const spotId = e.target.dataset.id;
			const rateInput = byId('parking-table').querySelector(`input[data-id="${spotId}"]`);
			const newRate = parseFloat(rateInput.value);

			if (isNaN(newRate) || newRate < 0) {
				alert('Please enter a valid rate');
				return;
			}

			try {
				await apiCall(`${API_URL}?action=parking_spot`, {
					method: 'PUT',
					body: JSON.stringify({ id: spotId, hourly_rate: newRate })
				});

				// Show success
				e.target.style.backgroundColor = '#dcfce7';
				e.target.textContent = 'Saved!';
				setTimeout(() => {
					e.target.style.backgroundColor = '';
					e.target.textContent = 'Save';
				}, 1500);

			} catch (error) {
				alert('Failed to update rate: ' + error.message);
			}
		});
	});
}

// Attach admin table event listeners
function attachAdminTableEvents() {
	// Toggle admin status
	byId('admins-table').querySelectorAll('.toggle').forEach(btn => {
		btn.addEventListener('click', async (e) => {
			const adminId = e.target.dataset.id;
			const currentStatus = e.target.textContent === 'Disable';

			try {
				await apiCall(`${API_URL}?action=admin_status`, {
					method: 'PUT',
					body: JSON.stringify({ id: adminId, active: !currentStatus })
				});
				renderAdminsTable();
			} catch (error) {
				alert('Failed to update admin status: ' + error.message);
			}
		});
	});

	// Change admin role
	byId('admins-table').querySelectorAll('.role-change').forEach(select => {
		select.addEventListener('change', async (e) => {
			const adminId = e.target.dataset.id;
			const newRole = e.target.value;

			if (!currentUser || currentUser.role !== 'superAdmin') {
				alert('Only Super Admins can change roles');
				e.target.value = e.target.dataset.originalValue || 'admin';
				return;
			}

			try {
				await apiCall(`${API_URL}?action=admin_role`, {
					method: 'PUT',
					body: JSON.stringify({ id: adminId, role: newRole })
				});
			} catch (error) {
				alert('Failed to update admin role: ' + error.message);
				renderAdminsTable();
			}
		});

		// Store original value for rollback
		select.dataset.originalValue = select.value;
	});

	// Reset admin password
	byId('admins-table').querySelectorAll('.reset').forEach(btn => {
		btn.addEventListener('click', async (e) => {
			const adminId = e.target.dataset.id;
			const newPassword = prompt('Enter new password:');

			if (newPassword && newPassword.trim()) {
				try {
					await apiCall(`${API_URL}?action=admin_password`, {
						method: 'PUT',
						body: JSON.stringify({ id: adminId, password: newPassword.trim() })
					});
					alert('Password updated successfully');
				} catch (error) {
					alert('Failed to update password: ' + error.message);
				}
			}
		});
	});

	// Remove admin
	byId('admins-table').querySelectorAll('.remove').forEach(btn => {
		btn.addEventListener('click', async (e) => {
			const adminId = e.target.dataset.id;

			if (confirm('Are you sure you want to remove this admin?')) {
				try {
					await apiCall(`${API_URL}?action=admin&id=${adminId}`, { method: 'DELETE' });
					renderAdminsTable();
				} catch (error) {
					alert('Failed to remove admin: ' + error.message);
				}
			}
		});
	});
}

// Add admin form
function initAddAdminForm() {
	byId('add-admin-form').addEventListener('submit', async (e) => {
		e.preventDefault();

		if (!currentUser || currentUser.role !== 'superAdmin') {
			showMessage('add-admin-message', 'Only Super Admins can add admins', 'error');
			return;
		}

		const submitBtn = e.target.querySelector('button[type="submit"]');
		setLoading(submitBtn, true);

		try {
			const name = byId('new-name').value.trim();
			const email = byId('new-email').value.trim();
			const password = byId('new-pass').value.trim();
			const role = byId('new-role').value;

			await apiCall(`${API_URL}?action=add_admin`, {
				method: 'POST',
				body: JSON.stringify({ name, email, password, role })
			});

			showMessage('add-admin-message', 'Admin added successfully!', 'success');
			e.target.reset();
			renderAdminsTable();

		} catch (error) {
			showMessage('add-admin-message', error.message, 'error');
		} finally {
			setLoading(submitBtn, false);
		}
	});
}

// Logout functionality
function initLogout() {
	byId('logout').addEventListener('click', () => {
		currentUser = null;
		byId('login-panel').style.display = 'block';
		byId('dashboard-menu').style.display = 'none';
		byId('manage-admins-panel').style.display = 'none';
		byId('manage-users-panel').style.display = 'none';
		byId('reservations-panel').style.display = 'none';
		byId('parking-panel').style.display = 'none';
		byId('admin-login-form').reset();
	});
}

// Initialize the application
document.addEventListener('DOMContentLoaded', () => {
	initLogin();
	initAddAdminForm();
	initLogout();
});

// Expose navigation to global scope for inline handlers (optional)
window.showAdminPanel = showAdminPanel;
window.showUsersPanel = showUsersPanel;
window.showReservationsPanel = showReservationsPanel;
window.showParkingPanel = showParkingPanel;
window.backToDashboard = backToDashboard;


