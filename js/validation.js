// Form validation functions
function validateEmail(email) {
    const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return re.test(email);
}

function validatePassword(password) {
    return password.length >= 6;
}

function validateStudentId(studentId) {
    return studentId.length >= 3;
}

// Real-time validation
document.addEventListener('DOMContentLoaded', function() {
    // Email validation
    const emailInputs = document.querySelectorAll('input[type="email"]');
    emailInputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (!validateEmail(this.value)) {
                this.style.borderColor = 'red';
                this.setCustomValidity('Please enter a valid email address');
            } else {
                this.style.borderColor = '';
                this.setCustomValidity('');
            }
        });
    });

    // Password validation
    const passwordInputs = document.querySelectorAll('input[type="password"]');
    passwordInputs.forEach(input => {
        input.addEventListener('blur', function() {
            if (!validatePassword(this.value)) {
                this.style.borderColor = 'red';
                this.setCustomValidity('Password must be at least 6 characters long');
            } else {
                this.style.borderColor = '';
                this.setCustomValidity('');
            }
        });
    });
});