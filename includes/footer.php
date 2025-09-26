

    <!-- Js Plugins -->
    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.magnific-popup.min.js"></script>
    <script src="js/jquery.nice-select.min.js"></script>
    <script src="js/jquery-ui.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>
    <script src="js/page_dynamics.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            console.log('Signin page loaded at', new Date().toISOString());
            const signinForm = document.getElementById('signinForm');
            if (signinForm) {
                console.log('Signin form found');
            } else {
                console.error('Signin form not found');
            }
        });
        window.addEventListener('load', function() {
            console.log('Window fully loaded at', new Date().toISOString());
            const signinForm = document.getElementById('signinForm');
            if (signinForm) {
                console.log('Signin form found after window load');
            } else {
                console.error('Signin form not found after window load');
            }
        });
        document.getElementById('signinForm')?.addEventListener('submit', function(e) {
            const username = document.getElementById('username').value;
            const password = document.getElementById('password').value;
            console.log('Form submitted with:', { username, password });
        });
        document.getElementById('signinButton')?.addEventListener('click', function() {
            console.log('Sign In button clicked');
        });
    </script>
    <!-- Include SweetAlert JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.0.18/dist/sweetalert2.all.min.js"></script>
</body>
</html>