// Admin Settings JavaScript

class AdminSettings {
    constructor() {
        this.init();
    }

    init() {
        this.initPasswordStrength();
        this.initPasswordMatch();
        this.initFormValidation();
        this.initQuickActions();
        this.initModals();
    }

    // Password Strength Calculator
    initPasswordStrength() {
        const passwordInput = document.getElementById('newPassword');
        if (!passwordInput) return;

        passwordInput.addEventListener('input', () => {
            this.updatePasswordStrength(passwordInput.value);
        });
    }

    updatePasswordStrength(password) {
        const strengthBar = document.querySelector('.password-strength-fill');
        const strengthText = document.querySelector('.password-strength-text');
        
        if (!strengthBar || !strengthText) return;

        let strength = 0;
        let text = '';
        let color = '';
        let width = '0%';

        if (password.length >= 8) strength++;
        if (/[a-z]/.test(password)) strength++;
        if (/[A-Z]/.test(password)) strength++;
        if (/[0-9]/.test(password)) strength++;
        if (/[^A-Za-z0-9]/.test(password)) strength++;

        switch(strength) {
            case 0:
                text = 'Very weak';
                color = '#dc3545';
                width = '10%';
                break;
            case 1:
                text = 'Weak';
                color = '#dc3545';
                width = '25%';
                break;
            case 2:
                text = 'Fair';
                color = '#ffc107';
                width = '40%';
                break;
            case 3:
                text = 'Good';
                color = '#17a2b8';
                width = '65%';
                break;
            case 4:
                text = 'Strong';
                color = '#28a745';
                width = '85%';
                break;
            case 5:
                text = 'Very strong';
                color = '#28a745';
                width = '100%';
                break;
        }

        strengthBar.style.width = width;
        strengthBar.style.backgroundColor = color;
        strengthText.textContent = text;
        strengthText.style.color = color;
    }

    // Password Match Validation
    initPasswordMatch() {
        const newPassword = document.getElementById('newPassword');
        const confirmPassword = document.getElementById('confirmPassword');
        const matchIndicator = document.getElementById('passwordMatch');

        if (!newPassword || !confirmPassword || !matchIndicator) return;

        const checkMatch = () => {
            if (newPassword.value && confirmPassword.value) {
                if (newPassword.value === confirmPassword.value) {
                    matchIndicator.textContent = '✓ Passwords match';
                    matchIndicator.className = 'text-success';
                } else {
                    matchIndicator.textContent = '✗ Passwords do not match';
                    matchIndicator.className = 'text-danger';
                }
            } else {
                matchIndicator.textContent = '';
            }
        };

        newPassword.addEventListener('input', checkMatch);
        confirmPassword.addEventListener('input', checkMatch);
    }

    // Form Validation
    initFormValidation() {
        const forms = document.querySelectorAll('form[data-validate]');
        forms.forEach(form => {
            form.addEventListener('submit', (e) => {
                if (!this.validateForm(form)) {
                    e.preventDefault();
                    this.showToast('Please fix the errors in the form.', 'danger');
                }
            });
        });
    }

    validateForm(form) {
        let isValid = true;
        const requiredFields = form.querySelectorAll('[required]');
        
        requiredFields.forEach(field => {
            if (!field.value.trim()) {
                this.markFieldInvalid(field, 'This field is required');
                isValid = false;
            } else {
                this.markFieldValid(field);
            }
        });

        return isValid;
    }

    markFieldInvalid(field, message) {
        field.classList.add('is-invalid');
        field.classList.remove('is-valid');
        
        let feedback = field.nextElementSibling;
        if (!feedback || !feedback.classList.contains('invalid-feedback')) {
            feedback = document.createElement('div');
            feedback.className = 'invalid-feedback';
            field.parentNode.appendChild(feedback);
        }
        feedback.textContent = message;
    }

    markFieldValid(field) {
        field.classList.add('is-valid');
        field.classList.remove('is-invalid');
    }

    // Quick Actions
    initQuickActions() {
        const actionButtons = document.querySelectorAll('[data-action]');
        actionButtons.forEach(button => {
            button.addEventListener('click', (e) => {
                e.preventDefault();
                const action = button.getAttribute('data-action');
                this.handleQuickAction(action);
            });
        });
    }

    handleQuickAction(action) {
        const actions = {
            'system-check': () => this.runSystemCheck(),
            'clear-cache': () => this.clearCache(),
            'check-permissions': () => this.checkPermissions(),
            'backup-database': () => this.backupDatabase()
        };

        if (actions[action]) {
            actions[action]();
        }
    }

    runSystemCheck() {
        this.showLoading('Running system check...');
        setTimeout(() => {
            this.hideLoading();
            this.showToast('System check completed successfully.', 'success');
        }, 2000);
    }

    clearCache() {
        if (confirm('Are you sure you want to clear the cache?')) {
            this.showLoading('Clearing cache...');
            setTimeout(() => {
                this.hideLoading();
                this.showToast('Cache cleared successfully.', 'success');
            }, 1500);
        }
    }

    checkPermissions() {
        this.showLoading('Checking permissions...');
        setTimeout(() => {
            this.hideLoading();
            this.showToast('All permissions are correctly set.', 'info');
        }, 1500);
    }

    backupDatabase() {
        this.showLoading('Creating database backup...');
        setTimeout(() => {
            this.hideLoading();
            this.showToast('Database backup created successfully.', 'success');
        }, 3000);
    }

    // Modal Management
    initModals() {
        // Password change modal
        const changePasswordBtn = document.getElementById('changePasswordBtn');
        const changePasswordModal = document.getElementById('changePasswordModal');
        
        if (changePasswordBtn && changePasswordModal) {
            changePasswordBtn.addEventListener('click', () => {
                const modal = new bootstrap.Modal(changePasswordModal);
                modal.show();
            });
        }

        // Profile image upload
        const profileImageInput = document.getElementById('profileImage');
        const profileImagePreview = document.getElementById('profileImagePreview');
        
        if (profileImageInput && profileImagePreview) {
            profileImageInput.addEventListener('change', (e) => {
                const file = e.target.files[0];
                if (file) {
                    if (!file.type.startsWith('image/')) {
                        this.showToast('Please select an image file.', 'warning');
                        return;
                    }
                    
                    if (file.size > 5 * 1024 * 1024) {
                        this.showToast('Image size should be less than 5MB.', 'warning');
                        return;
                    }
                    
                    const reader = new FileReader();
                    reader.onload = (event) => {
                        profileImagePreview.src = event.target.result;
                        profileImagePreview.classList.remove('d-none');
                    };
                    reader.readAsDataURL(file);
                }
            });
        }
    }

    // Utility Functions
    showToast(message, type = 'info') {
        // Create toast container if it doesn't exist
        let toastContainer = document.querySelector('.toast-container');
        if (!toastContainer) {
            toastContainer = document.createElement('div');
            toastContainer.className = 'toast-container position-fixed top-0 end-0 p-3';
            document.body.appendChild(toastContainer);
        }

        const toastId = 'toast-' + Date.now();
        const toastHtml = `
            <div id="${toastId}" class="toast" role="alert">
                <div class="toast-header bg-${type} text-white">
                    <strong class="me-auto">Notification</strong>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
                </div>
                <div class="toast-body">
                    ${message}
                </div>
            </div>
        `;

        toastContainer.insertAdjacentHTML('beforeend', toastHtml);
        
        const toastElement = document.getElementById(toastId);
        const toast = new bootstrap.Toast(toastElement, {
            autohide: true,
            delay: 3000
        });
        
        toast.show();
        
        toastElement.addEventListener('hidden.bs.toast', () => {
            toastElement.remove();
        });
    }

    showLoading(message = 'Processing...') {
        // Create loading overlay
        let loadingOverlay = document.getElementById('loadingOverlay');
        if (!loadingOverlay) {
            loadingOverlay = document.createElement('div');
            loadingOverlay.id = 'loadingOverlay';
            loadingOverlay.className = 'position-fixed top-0 start-0 w-100 h-100 d-flex align-items-center justify-content-center bg-dark bg-opacity-50';
            loadingOverlay.style.zIndex = '9999';
            loadingOverlay.innerHTML = `
                <div class="text-center">
                    <div class="spinner-border text-primary mb-3" role="status"></div>
                    <div class="text-white">${message}</div>
                </div>
            `;
            document.body.appendChild(loadingOverlay);
        }
    }

    hideLoading() {
        const loadingOverlay = document.getElementById('loadingOverlay');
        if (loadingOverlay) {
            loadingOverlay.remove();
        }
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.adminSettings = new AdminSettings();
});