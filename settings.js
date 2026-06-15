document.addEventListener('DOMContentLoaded', function() {
    const profileForm = document.getElementById('profileForm');
    const passwordForm = document.getElementById('passwordForm');
    const currencyForm = document.getElementById('currencyForm');
    const notificationForm = document.getElementById('notificationForm');
    const exportDataButton = document.querySelector('.data-management .button:first-child');
    const deleteAccountButton = document.querySelector('.data-management .button.danger');

    // Only add event listeners if elements exist
    if (profileForm) profileForm.addEventListener('submit', handleProfileSubmit);
    if (passwordForm) passwordForm.addEventListener('submit', handlePasswordSubmit);
    if (currencyForm) currencyForm.addEventListener('submit', handleCurrencySubmit);
    if (notificationForm) notificationForm.addEventListener('submit', handleNotificationSubmit);
    
    if (exportDataButton) {
        exportDataButton.addEventListener('click', handleExportData);
    } else {
        console.warn('Export data button not found');
    }

    if (deleteAccountButton) {
        deleteAccountButton.addEventListener('click', handleDeleteAccount);
    } else {
        console.warn('Delete account button not found');
    }

    // Function to handle profile update submission
    // Example for profile form - update others similarly
    profileForm.addEventListener('submit', function(event) {
        event.preventDefault();
        const formData = new FormData(profileForm);
        const profileData = Object.fromEntries(formData.entries());

        fetch('settings.php/profile', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(profileData),
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => { throw err; });
            }
            return response.json();
        })
        .then(data => {
            alert('Profile updated successfully!');
        })
        .catch(error => {
            alert(error.error || 'Failed to update profile');
        }); 
    });

    // Function to handle password change submission
    passwordForm.addEventListener('submit', function(event) {
        event.preventDefault();
        const formData = new FormData(passwordForm);
        const passwordData = Object.fromEntries(formData.entries());

        // Make an AJAX request to your backend to change password
        fetch('settings.php/password', { // Replace with your actual API endpoint
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(passwordData),
        })
        .then(response => response.json())
        .then(data => {
            console.log('Password changed:', data);
            // Optionally display a success message or error message
            passwordForm.reset();
        })
        .catch(error => console.error('Error changing password:', error));
    });

    // Function to handle default currency update
    currencyForm.addEventListener('submit', function(event) {
        event.preventDefault();
        const formData = new FormData(currencyForm);
        const currencyData = {
            default_currency: formData.get('default_currency').toUpperCase()
        };
    
        fetch('settings.php/currency', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(currencyData),
        })
        .then(/* ... */);
    });

    // Function to handle notification preferences update
    notificationForm.addEventListener('submit', function(event) {
        event.preventDefault();
        const notificationData = {
            email_notifications: document.getElementById('email_notifications').checked,
            push_notifications: document.getElementById('push_notifications').checked
        };
    
        fetch('settings.php/notifications', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(notificationData),
        })
        .then(/* ... */);
    });
    // Functionality for exporting data (you'll need to implement the actual download)
    exportDataButton.addEventListener('click', function() {
        fetch('settings.php/export_data', {
            method: 'POST',
        })
        .then(response => {
            if (!response.ok) {
                return response.json().then(err => { throw err; });
            }
            return response.json();
        })
        .then(data => {
            alert(data.message);
            // For actual export, you would handle the file download here
        })
        .catch(error => {
            alert(error.error || 'Failed to export data');
        });
    });
    // Functionality for deleting account (requires confirmation)
    deleteAccountButton.addEventListener('click', function() {
        if (confirm('Are you sure you want to delete your account? This action cannot be undone.')) {
            fetch('settings.php/delete_account', {
                method: 'POST',
            })
            .then(response => {
                if (!response.ok) {
                    return response.json().then(err => { throw err; });
                }
                return response.json();
            })
            .then(data => {
                alert(data.message);
                window.location.href = 'logout.php'; // Redirect to logout
            })
            .catch(error => {
                alert(error.error || 'Failed to delete account');
            });
        }
    });

    // Load initial user data
fetch('settings.php', {
    method: 'GET',
    headers: {
        'Content-Type': 'application/json',
    }
})
.then(response => response.json())
.then(data => {
    if (!data.error) {
        // Pre-fill form fields
        document.getElementById('name').value = data.name;
        document.getElementById('email').value = data.email;
        document.getElementById('phone').value = data.phone;
        document.getElementById('default_currency').value = data.default_currency.toLowerCase();
        document.getElementById('email_notifications').checked = data.email_notifications;
        document.getElementById('push_notifications').checked = data.push_notifications;
    } else {
        console.error('Error loading user data:', data.error);
    }
})
.catch(error => console.error('Error fetching user data:', error));

    // Initial data loading (e.g., pre-filling form fields) would go here
    // Example:
    // document.getElementById('name').value = currentUser.name;
    // document.getElementById('email').value = currentUser.email;
});