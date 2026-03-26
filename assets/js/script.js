// Main JavaScript for Heal2Rise Book

$(document).ready(function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });

    // Auto-dismiss alerts after 5 seconds
    setTimeout(function() {
        $('.alert').fadeOut('slow');
    }, 5000);

    // Form validation
    $('form').submit(function(e) {
        var password = $('input[name="password"]');
        var confirmPassword = $('input[name="confirm_password"]');
        
        if (password.length && confirmPassword.length) {
            if (password.val() !== confirmPassword.val()) {
                e.preventDefault();
                alert('Passwords do not match!');
                return false;
            }
        }
    });

    // Contact form submission
    $('#contactForm').submit(function(e) {
        e.preventDefault();
        alert('Thank you for your message! We will get back to you soon.');
        this.reset();
    });

    // Password strength indicator
    $('input[name="password"]').on('keyup', function() {
        var password = $(this).val();
        var strength = 0;
        
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]/)) strength++;
        if (password.match(/[A-Z]/)) strength++;
        if (password.match(/[0-9]/)) strength++;
        if (password.match(/[^a-zA-Z0-9]/)) strength++;
        
        var strengthText = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong'];
        var colors = ['#dc3545', '#ff6b6b', '#ffc107', '#17a2b8', '#28a745', '#20c997'];
        
        $('#passwordStrength').remove();
        $(this).after('<div id="passwordStrength" class="mt-2 small"></div>');
        
        if (password.length > 0) {
            $('#passwordStrength').html(
                'Strength: <span class="fw-bold" style="color:' + colors[strength] + '">' + 
                strengthText[strength] + '</span>'
            );
        }
    });
});

// Function to update case status
function updateCaseStatus(caseId, status) {
    if (confirm('Are you sure you want to update the case status?')) {
        $.ajax({
            url: 'ajax/update_case_status.php',
            method: 'POST',
            data: { case_id: caseId, status: status },
            success: function(response) {
                location.reload();
            }
        });
    }
}

// Function to load user details via AJAX
function loadUserDetails(userId) {
    $.ajax({
        url: 'ajax/get_user_details.php',
        method: 'GET',
        data: { user_id: userId },
        success: function(data) {
            $('#userDetailsModal .modal-body').html(data);
            new bootstrap.Modal($('#userDetailsModal')).show();
        }
    });
}

// Real-time notification check
function checkNotifications() {
    $.ajax({
        url: 'ajax/check_notifications.php',
        method: 'GET',
        success: function(data) {
            if (data.count > 0) {
                $('#notificationBadge').text(data.count).show();
            } else {
                $('#notificationBadge').hide();
            }
        }
    });
}

// Check notifications every 30 seconds
setInterval(checkNotifications, 30000);