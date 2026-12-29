/**
 * Apex Inventory Management System
 * Phase 1 — Secure Authentication Login Handler
 */

document.addEventListener('DOMContentLoaded', () => {
    const loginForm = document.getElementById('login-form');
    if (loginForm) {
        loginForm.addEventListener('submit', handleLoginSubmit);
    }
    initPasswordToggle();
});

function initPasswordToggle() {
    const toggleBtn = document.getElementById('toggle-login-password');
    const passwordInput = document.getElementById('login-password');
    if (!toggleBtn || !passwordInput) return;

    toggleBtn.addEventListener('click', (e) => {
        e.preventDefault();
        e.stopPropagation();

        const isPassword = passwordInput.getAttribute('type') === 'password';
        passwordInput.setAttribute('type', isPassword ? 'text' : 'password');

        toggleBtn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
        toggleBtn.setAttribute('title', isPassword ? 'Hide password' : 'Show password');

        const eyeIcon = toggleBtn.querySelector('.eye-icon');
        const eyeOffIcon = toggleBtn.querySelector('.eye-off-icon');

        if (eyeIcon && eyeOffIcon) {
            eyeIcon.style.display = isPassword ? 'none' : 'block';
            eyeOffIcon.style.display = isPassword ? 'block' : 'none';
        }

        passwordInput.focus();
    });
}

async function handleLoginSubmit(e) {
    e.preventDefault();
    const loginForm = document.getElementById('login-form');
    const emailInput = document.getElementById('login-email');
    const passInput = document.getElementById('login-password');
    const csrfInput = document.getElementById('login-csrf-token');
    const errAlert = document.getElementById('login-error');
    const submitBtn = loginForm ? loginForm.querySelector('button[type="submit"]') : null;

    const email = emailInput ? emailInput.value.trim() : '';
    const password = passInput ? passInput.value : '';
    const csrfToken = csrfInput ? csrfInput.value : '';

    if (errAlert) errAlert.classList.add('hide');

    if (!email || !password) {
        if (errAlert) {
            errAlert.textContent = 'Please enter both email and password.';
            errAlert.classList.remove('hide');
        }
        return;
    }

    if (submitBtn) {
        submitBtn.disabled = true;
        submitBtn.textContent = 'Signing In...';
    }

    try {
        const resp = await fetch(`${state.apiUrl}/login`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken
            },
            body: JSON.stringify({ email, password })
        });

        const data = await resp.json();

        if (resp.ok && data.success) {
            sessionStorage.setItem('apex_user', JSON.stringify(data.user));
            if (data.csrf_token) {
                sessionStorage.setItem('apex_csrf_token', data.csrf_token);
            }
            if (data.redirect) {
                window.location.href = data.redirect;
            } else if (data.user && data.user.is_temporary_recovery) {
                window.location.href = 'mandatory_change_password.php';
            } else if (data.user && data.user.role === 'super_admin') {
                window.location.href = 'admin_dashboard.php';
            } else {
                window.location.href = 'dashboard.php';
            }
        } else {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Sign In';
            }
            if (errAlert) {
                errAlert.textContent = data.message || 'Invalid email or password.';
                errAlert.classList.remove('hide');
            }
        }
    } catch (err) {
        console.error('Authentication request error:', err);
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Sign In';
        }
        // Fallback to standard HTTP POST form submission to index.php
        if (loginForm) {
            loginForm.submit();
        } else if (errAlert) {
            errAlert.textContent = 'Authentication service is currently unreachable. Please try again.';
            errAlert.classList.remove('hide');
        }
    }
}
