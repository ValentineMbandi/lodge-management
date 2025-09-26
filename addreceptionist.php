<?php
// Start session
session_start();
require 'connection.php';
$conn = db_connection();

if (!$conn) {
    die("Database connection failed: " . mysqli_connect_error());
}

// Check if user is logged in and has manager role
if (!isset($_SESSION['userUid'])) {
    header('Location: signin.php');
    exit;
}

// Define user avatar variables with fallback
$userName = isset($_SESSION['userName']) ? htmlspecialchars($_SESSION['userName']) : 'Guest';
$initials = strtoupper(substr($userName, 0, 2));

// Fetch lodgeUid for the user
$userId = $conn->real_escape_string($_SESSION['userUid']);
$lodgeUid = null;
$stmt = $conn->prepare("SELECT lodgeUid FROM lodge WHERE lodgeCreatedBy = ?");
$stmt->bind_param("s", $userId);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $lodgeUid = $result->fetch_assoc()['lodgeUid'];
} else {
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
          <script>
              document.addEventListener('DOMContentLoaded', function() {
                  Swal.fire({
                      title: 'Error',
                      text: 'No lodge found for this user.',
                      icon: 'error',
                      confirmButtonText: 'OK',
                      confirmButtonColor: '#d33'
                  }).then(() => {
                      window.location.href = 'logmanager.php';
                  });
              });
          </script>";
    exit;
}
$stmt->close();

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_receptionist'])) {
    $userFirstName = $conn->real_escape_string(trim($_POST['userFirstName']));
    $userLastName = $conn->real_escape_string(trim($_POST['userLastName']));
    $userNameInput = $conn->real_escape_string(trim($_POST['userName']));
    $userPhoneNumber = $conn->real_escape_string(trim($_POST['userPhoneNumber']));
    $userEmail = $conn->real_escape_string(trim($_POST['userEmail']));
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];

    // Validate input
    if (empty($userFirstName) || empty($userLastName) || empty($userNameInput) || empty($userPhoneNumber) || empty($userEmail) || empty($password) || empty($confirmPassword)) {
        $response['message'] = 'All fields are required.';
        outputResponse($response, 'addreceptionist.php');
    }

    if ($password !== $confirmPassword) {
        $response['message'] = 'Passwords do not match.';
        outputResponse($response, 'addreceptionist.php');
    }

    // Check if username or email exists
    $stmt = $conn->prepare("SELECT userUid FROM user WHERE userName = ? OR userEmail = ?");
    $stmt->bind_param("ss", $userNameInput, $userEmail);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $response['message'] = 'Username or email already exists.';
        outputResponse($response, 'addreceptionist.php');
    }
    $stmt->close();

    // Hash password
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Insert receptionist
    $userUid = uniqid('user_');
    $userRole = '1';
    $userStatus = 'active';
    $userLoginStatus = 0;
    $userCreatedAt = date('Y-m-d H:i:s');
    $stmt = $conn->prepare("INSERT INTO user (userUid, userFirstName, userLastName, userName, userPhoneNumber, userEmail, userPassword, userRole, userStatus, userLoginStatus, userCreatedAt, lodgeUid) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssssssiss", $userUid, $userFirstName, $userLastName, $userNameInput, $userPhoneNumber, $userEmail, $hashedPassword, $userRole, $userStatus, $userLoginStatus, $userCreatedAt, $lodgeUid);
    if ($stmt->execute()) {
        $response = ['status' => 'success', 'message' => 'Receptionist added successfully.'];
    } else {
        $response['message'] = 'Failed to add receptionist: ' . $conn->error;
    }
    $stmt->close();

    outputResponse($response, 'addreceptionist.php');
}

$conn->close();
session_write_close();

// Function to output SweetAlert and redirect
function outputResponse($response, $redirectUrl)
{
    $jsMessage = json_encode($response['message'], JSON_HEX_QUOT | JSON_HEX_APOS);
    $jsStatus = $response['status'] === 'success' ? 'success' : 'error';
    $jsButtonColor = $response['status'] === 'success' ? '#3085d6' : '#d33';
    echo "<script src='https://cdn.jsdelivr.net/npm/sweetalert2@11'></script>
          <script>
              document.addEventListener('DOMContentLoaded', function() {
                  Swal.fire({
                      title: '$jsStatus',
                      text: $jsMessage,
                      icon: '$jsStatus',
                      confirmButtonText: 'OK',
                      confirmButtonColor: '$jsButtonColor'
                  }).then(() => {
                      window.location.href = '$redirectUrl';
                  });
              });
          </script>";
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
    <title>Sona | Add Receptionist</title>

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
    <link rel="stylesheet" href="css/style.css" type="text/css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">

    <style>
        body,
        html {
            margin: 0;
            padding: 0;
            height: 100%;
        }

        .header-section {
            position: relative;
            z-index: 1000;
            /* Ensure header is above carousel */
            background: #fff;
            /* Solid background to avoid carousel overlap */
        }

        .hero-section {
            position: absolute;
            top: 80px;
            /* Reduced to minimize gap below header, matching report.php */
            left: 0;
            width: 100%;
            height: calc(100vh - 80px);
            /* Cover content area below header */
            z-index: 0;
            /* Place carousel behind content */
        }

        .hero-slider.owl-carousel {
            height: 100%;
        }

        .hero-slider .hs-item {
            height: calc(100vh - 80px);
            background-size: cover;
            background-position: center;
        }

        .content-wrapper {
            position: relative;
            z-index: 1;
            /* Ensure content is above carousel */
            background: rgba(255, 255, 255, 0.9);
            /* Semi-transparent white for readability */
            padding: 20px;
            margin: 20px auto;
            max-width: 900px;
            border-radius: 8px;
        }

        .add-receptionist-section {
            margin: 20px 0;
        }

        .add-receptionist-section form {
            max-width: 500px;
            margin: 0 auto;
        }

        .add-receptionist-section label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }

        .add-receptionist-section input {
            width: 100%;
            padding: 8px;
            margin-bottom: 10px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }

        .add-receptionist-section button {
            width: 100%;
            padding: 10px;
        }

        #signoutBtn {
            display: inline-block;
            padding: 10px 20px;
            background-color: transparent;
            /* No background */
            color: #000;
            /* Black text */
            text-decoration: none;
            /* Remove underline */
            font-weight: bold;
            border: 1px solid #dfa974;
            /* Optional: border to make it look like a button */
            border-radius: 5px;
            transition: background 0.3s ease, color 0.3s ease;
        }

        #signoutBtn:hover {
            background-color: #dfa974;
            /* Black background on hover */
            color: #fff;
            /* White text on hover */
        }
        /* Section title styling */
.section-title {
    text-align: center;
    margin: 30px 0;
}

.section-title h3 {
    font-size: 28px;
    font-weight: 700;
    color: #dfa974;
    border-bottom: 3px solid #dfa974;
    display: inline-block;
    padding-bottom: 8px;
    letter-spacing: 1px;
}
    </style>
</head>

<body>
    <!-- Page Preloder -->
    <div id="preloder">
        <div class="loader"></div>
    </div>

    <!-- Header Section Begin -->
    <header class="header-section">
        <div class="top-nav">
            <div class="col-lg-12">
                <div class="tn-right">
                    <!-- <div class="user-avatar">
                        <span class="avatar-circle"><?php echo htmlspecialchars($initials); ?></span>
                        <span class="username"><?php echo htmlspecialchars($userName); ?></span>
                    </div> -->
                </div>
            </div>
        </div>
        <div class="menu-item">
            <div class="container">
                <div class="row">
                    <div class="col-lg-2">
                        <div class="logo">
                            <a href="./logmanager.php">
                                <img src="sonaklogo.jpg" alt="">
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-10">
                        <div class="nav-menu">
                            <nav class="mainmenu">
                                <ul>
                                    <li><a href="logmanager.php">Home</a></li>
                                    <li><a href="./rooms.php">Rooms</a></li>
                                    <li><a href="./report.php">Report</a>

                                    </li>
                                    <li class="active"><a href="./addreceptionist.php">Add Receptionist</a></li>
                                    <li><a href="./updateinfo.php">Update info</a></li>
                                    <a href="./signin.php" id="signoutBtn" class="primary-pin">Logout</a>
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <!-- Header End -->

    <!-- Hero Section Begin -->
    <section class="hero-section">
        <div class="hero-slider owl-carousel">
            <div class="hs-item set-bg" data-setbg="img/hero/hero-1.jpg"></div>
            <div class="hs-item set-bg" data-setbg="img/hero/hero-2.jpg"></div>
            <div class="hs-item set-bg" data-setbg="img/hero/hero-3.jpg"></div>
        </div>
    </section>
    <!-- Hero Section End -->

    <!-- Content Wrapper Begin -->
    <div class="content-wrapper">
        <section class="add-receptionist-section">
            <div class="container">
                <div class="section-title">
                    <h3>Add Receptionist</h3>
                </div>
                <form method="POST">
                    <label>First Name:</label>
                    <input type="text" name="userFirstName" oninput="this.value = this.value.toUpperCase()" required>

                    <label>Last Name:</label>
                    <input type="text" name="userLastName" oninput="this.value = this.value.toUpperCase()" required>

                    <label>Username:</label>
                    <input type="text" name="userName" oninput="this.value = this.value.toUpperCase()" required>

                    <label>Phone Number:</label>
                    <input type="number" name="userPhoneNumber" pattern="0\d{9}" maxlength="10" oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0,10)" required>
                    <div class="invalid-feedback">Please enter a valid phone number starting with 0.</div>


                    <label>Email:</label>
                    <input type="email" name="userEmail" required>

                    <label>Password:</label>
                    <input type="password" name="password" required>

                    <label>Confirm Password:</label>
                    <input type="password" name="confirm_password" required>

                    <button type="submit" name="add_receptionist" class="btn btn-primary" style="background-color: #dfa974; border: none; color: white;">Add Receptionist</button>
                </form>
            </div>
        </section>
    </div>
    <!-- Content Wrapper End -->

    <!-- Js Plugins -->
    <script src="js/jquery-3.3.1.min.js"></script>
    <script src="js/bootstrap.min.js"></script>
    <script src="js/jquery.magnific-popup.min.js"></script>
    <script src="js/jquery.nice-select.min.js"></script>
    <script src="js/jquery-ui.min.js"></script>
    <script src="js/jquery.slicknav.js"></script>
    <script src="js/owl.carousel.min.js"></script>
    <script src="js/main.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

    <script>
        document.getElementById('signoutBtn').addEventListener('click', function(e) {
            e.preventDefault(); // Prevent default link behavior

            Swal.fire({
                title: 'Are you sure?',
                text: "Do you really want to log out?",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dfa974',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, log me out',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    // Redirect to logout page or perform logout action
                    window.location.href = 'logout.php'; // Change to your logout file
                }
            });
        });
    </script>
</body>

</html>