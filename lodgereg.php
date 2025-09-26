<?php
include('connection.php');

// Handle GET request for autocomplete
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['term'])) {
    header('Content-Type: application/json');
    $conn = db_connection();
    if (!$conn) {
        echo json_encode(['error' => 'Database connection failed']);
        error_log("Database connection failed in lodgereg.php");
        exit;
    }

    $term = trim($_GET['term']);
    if (empty($term)) {
        echo json_encode([]);
        exit;
    }

    // Search districts only
    $term = '%' . $conn->real_escape_string($term) . '%';
    $stmt = $conn->prepare("
        SELECT locationUid, district
        FROM location
        WHERE district LIKE ?
        ORDER BY district
        LIMIT 20
    ");
    if (!$stmt) {
        error_log("Prepare failed: " . $conn->error);
        echo json_encode(['error' => 'Query preparation failed']);
        $conn->close();
        exit;
    }
    $stmt->bind_param("s", $term);
    $stmt->execute();
    $result = $stmt->get_result();

    $locationData = [];
    while ($row = $result->fetch_assoc()) {
        $locationData[] = [
            'label' => $row['district'],
            'value' => $row['locationUid']
        ];
    }
    $stmt->close();
    $conn->close();

    echo json_encode($locationData, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    exit;
}
?>
<!DOCTYPE html>
<html lang="zxx">
<head>
  <meta charset="UTF-8">
  <meta name="description" content="Sona Template">
  <meta name="keywords" content="Sona, unica, creative, html">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta http-equiv="X-UA-Compatible" content="ie=edge">
  <title>Sona | Register Lodge</title>
  <!-- Prevent caching -->
  <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
  <!-- Google Font -->
  <link href="https://fonts.googleapis.com/css?family=Lora:400,700&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css?family=Cabin:400,500,600,700&display=swap" rel="stylesheet">
  <!-- Css Styles -->
  <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
  <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
  <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
  <link rel="stylesheet" href="css/flaticon.css" type="text/css">
  <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
  <link rel="stylesheet" href="css/nice-select.css" type="text/css">
  <link rel="stylesheet" href="css/jquery-ui.min.css" type="text/css">
  <link rel="stylesheet" href="css/magnific-popup.css" type="text/css">
  <link rel="stylesheet" href="css/slicknav.min.css" type="text/css">
  <link rel="stylesheet" href="css/mystyle.css" type="text/css">
  <link rel="stylesheet" href="css/style.css" type="text/css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    .form-step { display: none; }
    .form-step.active { display: block; }
    .is-invalid { border-color: red; }
    .invalid-feedback { color: red; font-size: 0.8em; }
    .stepwizard-step { position: relative; }
    .btn-circle { width: 30px; height: 30px; text-align: center; padding: 6px 0; font-size: 12px; line-height: 1.428571429; border-radius: 15px; }
    .step-active { background-color: #dfa974; color: white; }
    .step-inactive { background-color: #ccc; color: white; }
    .check-date { position: relative; }
    .check-date i { position: absolute; right: 10px; top: 38px; font-size: 1.2em; color: #555; }
    .ui-autocomplete { max-height: 200px; overflow-y: auto; overflow-x: hidden; }
  </style>
</head>
<body>
  <!-- Page Preloder -->
  <div id="preloder">
    <div class="loader"></div>
  </div>

  <!-- Header Section Begin -->
  <header class="header-section">
    <div class="menu-item">
      <div class="container">
        <div class="row">
          <div class="col-lg-2">
            <div class="logo">
              <a href="./index.php">
                <img src="sonaklogo.jpg" alt="">
              </a>
            </div>
          </div>
          <div class="col-lg-10">
            <div class="nav-menu">
              <nav class="mainmenu"></nav>
            </div>
          </div>
        </div>
      </div>
    </div>
  </header>
  <!-- Header End -->

  <!-- Hero Section Begin -->
  <section class="hero-section">
    <div class="container">
      <div class="row justify-content-center">
        <div class="col-lg-6">
          <div class="hero-text">
            <h1>SONAK Lodge Booking</h1>
            <p>Here are the best lodge booking sites, including recommendations for international travel and for finding low-priced lodge rooms.</p>
            <a href="#" class="primary-btn">Discover Now</a>
          </div>
        </div>
        <div class="col-lg-6">
          <div class="booking-form">
            <h2 class="text-center mb-4">Lodge Registration</h2>
            <form id="lodgeForm" action="submitlodgereg.php" method="POST" enctype="multipart/form-data" class="needs-validation" novalidate>
              <!-- Step Wizard Navigation -->
              <div class="stepwizard d-flex justify-content-center mb-4">
                <div class="stepwizard-step text-center flex-fill">
                  <button type="button" class="btn-circle step-active" disabled>1</button>
                  <p class="mt-2">Manager Info</p>
                </div>
                <div class="stepwizard-step text-center flex-fill">
                  <button type="button" class="btn-circle step-inactive" disabled>2</button>
                  <p class="mt-2">Lodge Info</p>
                </div>
              </div>

              <!-- STEP 1: Manager Information -->
              <div class="form-step active" id="step1" data-step="1">
                <div class="form-group mb-3">
                  <label>First Name</label>
                  <input type="text" name="first_name" class="form-control uppercase-input" oninput="convertToUpperCase(this)" required>
                  <div class="invalid-feedback">Please enter a first name.</div>
                </div>
                <div class="form-group mb-3">
                  <label>Last Name</label>
                  <input type="text" name="last_name" class="form-control uppercase-input" oninput="convertToUpperCase(this)" required>
                  <div class="invalid-feedback">Please enter a last name.</div>
                </div>
                <div class="form-group mb-3">
                  <label>Username</label>
                  <input type="text" name="username" id="username" class="form-control uppercase-input" oninput="convertToUpperCase(this)" required>
                  <div class="invalid-feedback">Please enter a username.</div>
                </div>
                <div class="form-group mb-3">
                  <label>Manager's Contact</label>
                  <input type="tel" name="contact" class="form-control" placeholder="Enter your phone number 0..." pattern="0\d{9}" maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0,10)" required>
                  <div class="invalid-feedback">Please enter a valid phone number starting with 0.</div>
                </div>
                <div class="form-group mb-3">
                  <label>Manager's Email</label>
                  <input type="email" name="email" class="form-control" required>
                  <div class="invalid-feedback">Please enter a valid email.</div>
                </div>
                <div class="form-group mb-3">
                  <label>Manager's Password</label>
                  <input type="password" name="password" id="password" class="form-control" required>
                  <div class="invalid-feedback">Please enter a password.</div>
                </div>
                <div class="form-group mb-3">
                  <label>Confirm Password</label>
                  <input type="password" name="confirm_password" id="confirm_password" class="form-control" required>
                  <div class="invalid-feedback">Please confirm your password.</div>
                </div>
                <button type="button" class="btn btn-warning mt-3" onclick="nextStep()">Next</button>
              </div>

              <!-- STEP 2: Lodge Information -->
              <div class="form-step" id="step2" data-step="2">
                <div class="form-group mb-3">
                  <label for="lodge_name">Name of Lodge</label>
                  <input type="text" name="lodge_name" id="lodge_name" class="form-control uppercase-input" oninput="convertToUpperCase(this)" required>
                  <div class="invalid-feedback">Please enter a lodge name.</div>
                </div>
                <div class="form-group mb-3 check-date">
                  <label for="location">District</label>
                  <input type="text" id="location" name="location" class="form-control location-input" required placeholder="Enter district">
                  <input type="hidden" id="district" name="district" required>
                  <i class="fa fa-map-marker"></i>
                  <div class="invalid-feedback">Please select a district from the list.</div>
                </div>
                <div class="form-group mb-3">
                  <label for="lodge_description">Lodge Description</label>
                  <textarea name="lodge_description" id="lodge_description" class="form-control" placeholder="Enter description"></textarea>
                </div>
                <div class="form-group mb-3">
                  <label for="rooms">Number of Rooms</label>
                  <input type="number" name="rooms" id="rooms" min="1" class="form-control" required>
                  <div class="invalid-feedback">Please enter the number of rooms.</div>
                </div>
                <button type="button" class="btn btn-secondary mt-3" onclick="prevStep()">Back</button>
                <button type="submit" class="btn btn-success mt-3">Register Lodge</button>
              </div>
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

  <script src="js/jquery-3.3.1.min.js"></script>
  <script src="js/bootstrap.min.js"></script>
  <script src="js/jquery.magnific-popup.min.js"></script>
  <script src="js/jquery.nice-select.min.js"></script>
  <script src="js/jquery-ui.min.js"></script>
  <script src="js/jquery.slicknav.js"></script>
  <script src="js/owl.carousel.min.js"></script>
  <script src="js/main.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="js/page_dynamics.js"></script>
  <script>
    function convertToUpperCase(input) {
      input.value = input.value.toUpperCase();
    }

    function nextStep() {
      // Validate Step 1 before moving to Step 2
      const form = document.getElementById('lodgeForm');
      const step1 = document.getElementById('step1');
      const inputs = step1.querySelectorAll('input[required]');
      let valid = true;

      inputs.forEach(input => {
        if (!input.checkValidity()) {
          valid = false;
          input.classList.add('is-invalid');
        } else {
          input.classList.remove('is-invalid');
        }
      });

      // Check password match before moving to Step 2
      const password = document.getElementById('password').value;
      const confirmPassword = document.getElementById('confirm_password').value;
      if (password !== confirmPassword) {
        valid = false;
        document.getElementById('confirm_password').classList.add('is-invalid');
        Swal.fire({
          icon: 'error',
          title: 'Password Mismatch',
          text: 'The password confirmation is incorrect.',
          confirmButtonColor: '#d33'
        });
      } else {
        document.getElementById('confirm_password').classList.remove('is-invalid');
      }

      if (valid) {
        document.getElementById('step1').style.display = 'none';
        document.getElementById('step2').style.display = 'block';
        document.querySelector('.stepwizard-step:nth-child(1) .btn-circle').classList.remove('step-active');
        document.querySelector('.stepwizard-step:nth-child(1) .btn-circle').classList.add('step-inactive');
        document.querySelector('.stepwizard-step:nth-child(2) .btn-circle').classList.remove('step-inactive');
        document.querySelector('.stepwizard-step:nth-child(2) .btn-circle').classList.add('step-active');
      } else {
        form.classList.add('was-validated');
      }
    }

    function prevStep() {
      document.getElementById('step2').style.display = 'none';
      document.getElementById('step1').style.display = 'block';
      document.querySelector('.stepwizard-step:nth-child(2) .btn-circle').classList.remove('step-active');
      document.querySelector('.stepwizard-step:nth-child(2) .btn-circle').classList.add('step-inactive');
      document.querySelector('.stepwizard-step:nth-child(1) .btn-circle').classList.remove('step-inactive');
      document.querySelector('.stepwizard-step:nth-child(1) .btn-circle').classList.add('step-active');
    }

    document.addEventListener('DOMContentLoaded', function() {
      console.log('Lodge registration page loaded at', new Date().toISOString());
      const lodgeForm = document.getElementById('lodgeForm');
      if (lodgeForm) {
        console.log('Lodge form found');
        const steps = document.querySelectorAll('.form-step');
        console.log(`Found ${steps.length} form steps`);
        steps.forEach(step => {
          console.log(`Step ${step.dataset.step || step.id}:`, step.style.display);
        });
      } else {
        console.error('Lodge form not found');
      }
    });

    // Form submission with AJAX and SweetAlert2
    (function () {
      'use strict';
      const form = document.getElementById('lodgeForm');
      form.addEventListener('submit', function(event) {
        event.preventDefault();
        event.stopPropagation();

        // Check Bootstrap validation
        if (!form.checkValidity()) {
          form.classList.add('was-validated');
          return;
        }

        // Check password match
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        if (password !== confirmPassword) {
          document.getElementById('confirm_password').classList.add('is-invalid');
          Swal.fire({
            icon: 'error',
            title: 'Password Mismatch',
            text: 'The password confirmation is incorrect.',
            confirmButtonColor: '#d33'
          });
          return;
        } else {
          document.getElementById('confirm_password').classList.remove('is-invalid');
        }

        // Check district selection
        const district = document.getElementById('district').value;
        if (!district || district === '0') {
          document.getElementById('location').classList.add('is-invalid');
          Swal.fire({
            icon: 'error',
            title: 'Invalid District',
            text: 'Please select a valid district from the list.',
            confirmButtonColor: '#d33'
          });
          return;
        } else {
          document.getElementById('location').classList.remove('is-invalid');
        }

        // Log form data for debugging
        const formData = new FormData(form);
        console.log('Form data:', Object.fromEntries(formData));

        // Submit form via AJAX
        $.ajax({
          url: 'submitlodgereg.php',
          type: 'POST',
          data: formData,
          contentType: false,
          processData: false,
          dataType: 'json',
          success: function(response) {
            console.log('AJAX success response:', response);
            if (response.status === 'success') {
              Swal.fire({
                icon: 'success',
                title: 'Success',
                text: response.message || 'Lodge registered successfully!',
                confirmButtonColor: '#28a745'
              }).then(() => {
                if (response.redirect) {
                  window.location.href = response.redirect;
                }
              });
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Error',
                text: response.message || 'Registration failed. Please try again.',
                confirmButtonColor: '#d33'
              });
            }
          },
          error: function(xhr, status, error) {
            console.error('AJAX error:', {
              status: status,
              error: error,
              responseText: xhr.responseText,
              statusCode: xhr.status
            });
            Swal.fire({
              icon: 'error',
              title: 'Error',
              text: 'An error occurred while submitting the form: ' + (xhr.responseText || error),
              confirmButtonColor: '#d33'
            });
          }
        });

        form.classList.add('was-validated');
      }, false);
    })();

    // jQuery UI Autocomplete
    $(function() {
      $("#location").autocomplete({
        source: "lodgereg.php",
        minLength: 2,
        select: function(event, ui) {
          $("#location").val(ui.item.label);
          $("#district").val(ui.item.value);
          console.log('Selected district:', { label: ui.item.label, value: ui.item.value });
          return false;
        }
      });
    });
  </script>
</body>
</html>