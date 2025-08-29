document.addEventListener('DOMContentLoaded', () => {
    const togglePassword = document.querySelector('#togglePassword');
    const password = document.querySelector('#password');

    togglePassword.addEventListener('click', function (e) {
        // Toggle the type attribute
        const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
        password.setAttribute('type', type);

        // Toggle the icon
        this.classList.toggle('fa-eye');
        this.classList.toggle('fa-eye-slash');
    });

    // You can add form validation here as well
    const loginForm = document.querySelector('#loginForm');
    loginForm.addEventListener('submit', function(e) {
        // Prevent default form submission
        e.preventDefault();
        
        // Example validation
        const badgeNumber = document.querySelector('#badge_n').value;
        const passwordValue = document.querySelector('#password').value;
        
        if (badgeNumber === '' || passwordValue === '') {
            alert('Please fill in both fields.');
        } else {
return false;

        }
    });
});