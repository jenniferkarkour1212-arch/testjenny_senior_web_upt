// loginUser.js
// Frontend JavaScript to securely integrate with loginUser.php backend

(() => {
  const API_BASE = 'php/loginUser.php';

  // Store current user info and CSRF token in memory
  let currentUser = null;
  let csrfToken = null;

  // Utils
  function byId(id) {
    return document.getElementById(id);
  }

  function showMessage(elementId, message, type = 'error') {
    const el = byId(elementId);
    el.innerHTML = `<div class="${type}-message">${message}</div>`;
    setTimeout(() => (el.innerHTML = ''), 5000);
  }

  function setLoading(button, loading) {
    if (loading) {
      button.disabled = true;
      button.classList.add('loading');
    } else {
      button.disabled = false;
      button.classList.remove('loading');
    }
  }

  // Basic validation regex and checks
  function isValidEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
  }

  function isValidPhone(phone) {
    // Accept +9613xxxxxx or 03xxxxxx formats (simple)
    const re = /^(\+961|0)(3|70|71|72|76|78|79|81|82)\d{6}$/;
    return re.test(phone);
  }

  function isValidLicensePlate(lp) {
    return /^\d{1,6}$/.test(lp);
  }

  function passwordsMatch(p1, p2) {
    return p1 === p2;
  }

  // Generic API call helper
  async function apiCall(action, method = 'GET', data = null, useCsrf = false) {
    const headers = { 'Content-Type': 'application/json' };
    if (useCsrf && csrfToken) {
      headers['X-CSRF-Token'] = csrfToken;
    }
    const options = { method, headers };
    if (data) {
      options.body = JSON.stringify(data);
    }

    const response = await fetch(`${API_BASE}?action=${action}`, options);

    if (!response.ok) {
      let errMsg = `Request failed (${response.status})`;
      try {
        const errData = await response.json();
        errMsg = errData.error || errMsg;
      } catch {}
      throw new Error(errMsg);
    }

    return response.json();
  }

  // Handle login form submission
  async function handleLogin(event) {
    event.preventDefault();
    const btn = event.target.querySelector('button[type="submit"]');
    setLoading(btn, true);

    const email = event.target.email.value.trim();
    const password = event.target.password.value;

    if (!isValidEmail(email)) {
      showMessage('login-message', 'Invalid email format');
      setLoading(btn, false);
      return;
    }
    if (!password) {
      showMessage('login-message', 'Password cannot be empty');
      setLoading(btn, false);
      return;
    }

    try {
      const result = await apiCall('login', 'POST', { email, password }, false);
      if (result.status === 'success') {
        currentUser = result.data;
        csrfToken = result.data.csrfToken;
        showMessage('login-message', 'Login successful', 'success');
        updateUIForLoggedIn();
      } else {
        showMessage('login-message', result.error || 'Login failed');
      }
    } catch (error) {
      showMessage('login-message', error.message);
    } finally {
      setLoading(btn, false);
    }
  }

  // Handle registration form submission
  async function handleRegister(event) {
    event.preventDefault();
    const btn = event.target.querySelector('button[type="submit"]');
    setLoading(btn, true);

    const name = event.target.name.value.trim();
    const email = event.target.email.value.trim();
    const phone = event.target.phone.value.trim();
    const licensePlate = event.target.licensePlate.value.trim();
    const password = event.target.password.value;
    const confirmPassword = event.target.confirmPassword.value;

    if (name.length < 2) {
      showMessage('register-message', 'Name must be at least 2 characters');
      setLoading(btn, false);
      return;
    }
    if (!isValidEmail(email)) {
      showMessage('register-message', 'Invalid email address');
      setLoading(btn, false);
      return;
    }
    if (!isValidPhone(phone)) {
      showMessage('register-message', 'Invalid Lebanese phone number');
      setLoading(btn, false);
      return;
    }
    if (!isValidLicensePlate(licensePlate)) {
      showMessage('register-message', 'License plate must be 1-6 digits');
      setLoading(btn, false);
      return;
    }
    if (password.length < 6) {
      showMessage('register-message', 'Password must be at least 6 characters');
      setLoading(btn, false);
      return;
    }
    if (!passwordsMatch(password, confirmPassword)) {
      showMessage('register-message', 'Passwords do not match');
      setLoading(btn, false);
      return;
    }

    try {
      const result = await apiCall('register', 'POST', {
        name, email, phone, licensePlate, password, confirmPassword,
        csrfToken // send current CSRF token if available otherwise server can allow for first registration
      }, csrfToken !== null);

      if (result.status === 'success') {
        showMessage('register-message', 'Registration successful! You can now log in.', 'success');
        event.target.reset();
      } else {
        showMessage('register-message', result.error || 'Registration failed');
      }
    } catch (error) {
      showMessage('register-message', error.message);
    } finally {
      setLoading(btn, false);
    }
  }

  // Logout user
  async function logoutUser() {
    try {
      await apiCall('logout', 'POST', null, true);
    } catch {}
    currentUser = null;
    csrfToken = null;
    updateUIForLoggedOut();
  }

  // Update UI to logged in state
  function updateUIForLoggedIn() {
    // For example, hide login/register forms, show user dashboard or welcome
    document.body.classList.add('logged-in');
    // Display user details or redirect as needed
    // Clear messages
    showMessage('login-message', '');
    showMessage('register-message', '');
  }

  // Update UI to logged out state
  function updateUIForLoggedOut() {
    document.body.classList.remove('logged-in');
    showMessage('login-message', '');
    showMessage('register-message', '');
  }

  // Handle tab switching (login/register)
  window.switchTab = function(tab) {
    const loginForm = byId('login-form');
    const registerForm = byId('register-form');
    const loginBtn = document.querySelector('.tab-button:nth-child(1)');
    const registerBtn = document.querySelector('.tab-button:nth-child(2)');

    if (tab === 'login') {
      loginForm.classList.add('active');
      registerForm.classList.remove('active');
      loginBtn.classList.add('active');
      registerBtn.classList.remove('active');
    } else {
      loginForm.classList.remove('active');
      registerForm.classList.add('active');
      loginBtn.classList.remove('active');
      registerBtn.classList.add('active');
    }
  };

  // Attach listeners after DOM ready
  document.addEventListener('DOMContentLoaded', () => {
    const loginForm = byId('login-form').querySelector('form');
    const registerForm = byId('register-form').querySelector('form');

    loginForm.addEventListener('submit', handleLogin);
    registerForm.addEventListener('submit', handleRegister);

    updateUIForLoggedOut();
  });

  // Optional placeholders for social login and forgot password
  window.socialLogin = function(provider) {
    alert(`Social login with ${provider} not implemented.`);
  };

  window.forgotPassword = function() {
    alert('Password reset flow not implemented.');
  };

  window.checkRegistrationStatus = function() {
    alert('Check registration status not implemented.');
  };
})();
