async function handleRegister(event) {
    event.preventDefault();

    const form = event.target;
    const formData = new FormData(form);

    try {
        const response = await fetch('register.php', {
            method: 'POST',
            body: formData,
        });

        const data = await response.json();

        if (data.success) {
            alert(data.message);
            form.reset();
            // Optional: Switch to login tab or redirect
        } else {
            alert('Registration failed: ' + data.message);
        }
    } catch (error) {
        alert('An error occurred during registration. Please try again.');
        console.error('Register Error:', error);
    }
}

// Attach event listener
document.querySelector('#register-form form').addEventListener('submit', handleRegister);
