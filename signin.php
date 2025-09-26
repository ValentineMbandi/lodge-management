<?php
include("includes/header.php");
include('connection.php');


if (isset($_GET['error'])) {
    $error = $_GET['error'];
    $message = '';
    switch ($error) {
        case 'empty_fields':
            $message = 'Please fill in all fields.';
            break;
        case 'user_not_found':
            $message = 'User not found.';
            break;
        case 'invalid_password':
            $message = 'Incorrect password.';
            break;
        case 'account_inactive':
            $message = 'Your account is inactive.';
            break;
        default:
            $message = 'An error occurred.';
    }
    echo "<script>
        document.addEventListener('DOMContentLoaded', function() {
            Swal.fire({
                title: 'Error!',
                text: '$message',
                icon: 'error',
                confirmButtonText: 'OK'
            });
        });
    </script>";
}

?>

    <!-- Hero Section Begin -->
    <section class="hero-section">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <div class="hero-text">
                        <h1>SONAK Lodge Booking</h1>
                        <p>Here are the best lodge booking sites, including recommendations for international travel and for finding low-priced lodge rooms.</p>
                        <a href="#" class="primary-btn">Discover Now</a>
                    </div>
                </div>
                <div class="col-xl-4 col-lg-5 offset-xl-2 offset-lg-1">
                    <div class="booking-form">
                        <h3>Sign In</h3>
                        <form  action="submitsignin.php" method="POST">
                            <div class="check-date">
                                <label for="username">Username:</label>
                                <input type="text" id="userName" name="username" required>
                            </div>
                            <div class="check-date">
                                <label for="password">Password:</label>
                                <input type="password" id="userPassword" name="password" required>
                            </div>
                            <button type="submit" name="signInBTN" class="btn btn-primary" style="background-color: #dfa974; border: none; color: white;">Sign In</button>
                            <button type="button" onclick="window.location.href='lodgereg.php'" class="btn btn-secondary mt-2">Register New Lodge</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div class="hero-slider owl-carousel">
            <div class="hs-item set-bg" data-setbg="img/hero/hero-1.jpg"></div>
            <div class="hs-item set-bg" data-setbg="img/hero/hero-2.jpg"></div>
            <div class="hs-item set-bg" data-setbg="img/hero/hero-3.jpg"></div>
        </div>
    </section>
    <!-- Hero Section End -->


<?php include('includes/footer.php'); ?>
<!-- SweetAlert Script -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php if (isset($_GET['error'])): ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    let message = '';
    switch ('<?= $_GET['error'] ?>') {
        case 'empty_fields':
            message = 'Please fill in all fields.';
            break;
        case 'user_not_found':
            message = 'User not found.';
            break;
        case 'invalid_password':
            message = 'Incorrect password.';
            break;
        case 'account_inactive':
            message = 'Your account is inactive.';
            break;
        default:
            message = 'An unexpected error occurred.';
    }

    Swal.fire({
        title: 'Login Failed!',
        text: message,
        icon: 'error',
        confirmButtonText: 'OK'
    }).then(() => {
        // Optional: focus the username field after closing
        document.getElementById('userName').focus();
    });
});
</script>
<?php endif; ?>