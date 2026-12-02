/**
 * LisEdu - Client Interaction Scripts
 */

document.addEventListener('DOMContentLoaded', function () {
  // 1. Password Visibility Toggle
  const togglePasswordBtns = document.querySelectorAll('.password-toggle-btn');
  togglePasswordBtns.forEach((btn) => {
    btn.addEventListener('click', function () {
      const targetInputId = this.getAttribute('data-target') || 'password';
      const targetInput = document.getElementById(targetInputId);
      const icon = this.querySelector('i');

      if (targetInput) {
        if (targetInput.type === 'password') {
          targetInput.type = 'text';
          if (icon) {
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
          }
        } else {
          targetInput.type = 'password';
          if (icon) {
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
          }
        }
      }
    });
  });

  // 2. Demo Credential Quick Auto-Fill (from login.png)
  const demoPills = document.querySelectorAll('.demo-pill-btn');
  demoPills.forEach((pill) => {
    pill.addEventListener('click', function () {
      const usernameInput = document.getElementById('login-username');
      const passwordInput = document.getElementById('login-password');
      const roleSelect = document.getElementById('login-role');

      const userVal = this.getAttribute('data-user');
      const passVal = this.getAttribute('data-pass') || 'password123';
      const roleVal = this.getAttribute('data-role');

      if (usernameInput) usernameInput.value = userVal;
      if (passwordInput) passwordInput.value = passVal;
      if (roleSelect && roleVal) roleSelect.value = roleVal;

      // Subtle animation feedback
      this.style.transform = 'scale(0.96)';
      setTimeout(() => {
        this.style.transform = '';
      }, 150);
    });
  });

  // 3. Mobile Sidebar Drawer Toggle
  const sidebarToggle = document.getElementById('sidebar-toggle');
  const sidebarClose = document.getElementById('sidebar-close');
  const sidebar = document.querySelector('.sidebar-container');
  const sidebarOverlay = document.getElementById('sidebar-overlay');

  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', function () {
      sidebar.classList.add('show');
      if (sidebarOverlay) sidebarOverlay.classList.remove('d-none');
    });
  }

  function closeSidebar() {
    if (sidebar) sidebar.classList.remove('show');
    if (sidebarOverlay) sidebarOverlay.classList.add('d-none');
  }

  if (sidebarClose) sidebarClose.addEventListener('click', closeSidebar);
  if (sidebarOverlay) sidebarOverlay.addEventListener('click', closeSidebar);

  // 4. Client Search Filter Helper for Data Tables
  const searchInput = document.getElementById('tableSearchInput');
  if (searchInput) {
    searchInput.addEventListener('input', function () {
      const filter = this.value.toLowerCase();
      const rows = document.querySelectorAll('.table-lisedu tbody tr');
      rows.forEach((row) => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(filter) ? '' : 'none';
      });
    });
  }
});

/**
 * Confirm Action Helper
 */
function confirmAction(message, callback) {
  if (confirm(message || 'Apakah Anda yakin ingin melakukan tindakan ini?')) {
    if (typeof callback === 'function') {
      callback();
    }
    return true;
  }
  return false;
}

