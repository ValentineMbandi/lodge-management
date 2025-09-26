<?php
// Start session and connect to database at the top
session_start();
require 'connection.php';

// Check if user is logged in
if (!isset($_SESSION['userUid'])) {
    header("Location: signin.php");
    exit();
}

$conn = db_connection();
if (!$conn) {
    $error_message = "Database connection failed.";
} else {
    // Get lodgeUid for the user
    $userId = $_SESSION['userUid'];
    $stmt = $conn->prepare("SELECT lodgeUid FROM lodge WHERE lodgeCreatedBy = ? LIMIT 1");
    $stmt->bind_param("s", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $lodge = $result->num_rows > 0 ? $result->fetch_assoc() : null;
    $lodgeUid = $lodge ? $lodge['lodgeUid'] : '';
    $stmt->close();
    $conn->close();
}

// If no lodge found, set error message
if (!$lodgeUid) {
    $error_message = "No lodge found. Please create a lodge first.";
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
    <title>Sona | Update Info</title>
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
        body {
            font-family: 'Cabin', sans-serif;
            background: #f5f5f5;
            color: #333;
        }
        .mainmenu ul {
            list-style: none;
            display: flex;
            align-items: center;
            gap: 20px;
            padding-left: 0;
        }
        .mainmenu li {
            position: relative;
        }
        .mainmenu a {
            text-decoration: none;
            color: #333;
            font-weight: 600;
            padding: 8px 15px;
            border-radius: 5px;
            transition: all 0.3s ease;
        }
        .header-section {
            position: relative;
            z-index: 1000;
            background: #fff;
        }
        .hero-section {
            position: absolute;
            top: 80px;
            left: 0;
            width: 100%;
            height: calc(100vh - 80px);
            z-index: 0;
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
            background: rgba(255, 255, 255, 0.95);
            padding: 30px;
            margin: 20px auto;
            max-width: 1200px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        /* Form Styling */
        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        .form-field-container {
            flex: 1;
            min-width: 150px;
            display: flex;
            flex-direction: column;
            min-height: 90px;
        }
        .field-label {
            font-weight: 500;
            font-size: 14px;
            color: #333;
            margin-bottom: 8px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .input-field {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            font-family: 'Cabin', sans-serif;
            box-sizing: border-box;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
            background: #fff;
        }
        .input-field:focus {
            outline: none;
            border-color: #dfa974;
            box-shadow: 0 0 5px rgba(223, 169, 116, 0.3);
        }
        .input-field::placeholder {
            color: #999;
        }
        .btn-row {
            display: flex;
            justify-content: center;
            margin-top: 10px;
        }
        form button, .btn {
            padding: 12px 20px;
            font-size: 16px;
            font-weight: 600;
            font-family: 'Cabin', sans-serif;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            transition: all 0.3s ease;
            width: 100%;
            max-width: 200px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .btn-primary {
            background-color: #dfa974;
            color: #fff;
        }
        .btn-primary:hover {
            background-color: #c18c56;
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        .btn-primary:focus {
            outline: none;
            box-shadow: 0 0 8px rgba(223, 169, 116, 0.4);
        }
        .btn-success {
            background-color: #28a745;
            color: #fff;
            max-width: 200px;
            margin: 0 auto;
            display: block;
        }
        .btn-success:hover {
            background-color: #218838;
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        .btn-success:focus {
            outline: none;
            box-shadow: 0 0 8px rgba(40, 167, 69, 0.4);
        }
        /* Action Buttons Styling */
        .action-buttons {
            display: flex;
            flex-direction: row;
            gap: 8px;
            justify-content: center;
            align-items: center;
        }
        .btn-action {
            padding: 8px 16px;
            font-size: 14px;
            font-weight: 500;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            min-width: 90px;
            justify-content: center;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .btn-action-edit {
            background-color: #dfa974;
            color: #fff;
            border: none;
        }
        .btn-action-edit:hover {
            background-color: #c18c56;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }
        .btn-action-edit:focus {
            outline: none;
            box-shadow: 0 0 8px rgba(223, 169, 116, 0.5);
        }
        .btn-action-edit i {
            font-size: 14px;
        }
        .btn-action-delete {
            background-color: #dc3545;
            color: #fff;
            border: none;
        }
        .btn-action-delete:hover {
            background-color: #c82333;
            transform: translateY(-2px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }
        .btn-action-delete:focus {
            outline: none;
            box-shadow: 0 0 8px rgba(220, 53, 69, 0.5);
        }
        .btn-action-delete i {
            font-size: 14px;
        }
        /* Table Styling */
        .table-container {
            margin-top: 20px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            overflow-x: auto;
        }
        .info-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
            font-size: 14px;
            font-family: 'Cabin', sans-serif;
        }
        .info-table th, .info-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e0e0e0;
        }
        .info-table th {
            background-color: #dfa974;
            color: #fff;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
            position: sticky;
            top: 0;
            z-index: 10;
        }
        .info-table td {
            background-color: #fff;
            color: #333;
        }
        .info-table tr:nth-child(even) td {
            background-color: #f8f9fa;
        }
        .info-table tr:hover td {
            background-color: #f1f3f5;
            transition: background-color 0.3s ease;
        }
        .info-table th:first-child,
        .info-table td:first-child {
            border-top-left-radius: 8px;
            border-bottom-left-radius: 8px;
        }
        .info-table th:last-child,
        .info-table td:last-child {
            border-top-right-radius: 8px;
            border-bottom-right-radius: 8px;
        }
        .info-table .numeric {
            text-align: center;
        }
        .info-table img {
            max-width: 100px;
            height: auto;
            border-radius: 6px;
            display: none; /* Hidden by default */
        }
        .btn-toggle-images {
            background: none;
            border: none;
            color: #dfa974;
            font-size: 16px;
            cursor: pointer;
            padding: 5px;
            transition: color 0.3s ease;
            position: relative;
        }
        .btn-toggle-images:hover {
            color: #c18c56;
        }
        .btn-toggle-images[title="Hide Images"] {
            color: #dc3545;
        }
        .btn-toggle-images[title="Hide Images"]:hover {
            color: #c82333;
        }
        .image-cell {
            display: flex;
            flex-direction: column;
            gap: 10px;
            align-items: center;
        }
        #signoutBtn {
            display: inline-block;
            padding: 10px 20px;
            background-color: transparent;
            color: #000;
            text-decoration: none;
            font-weight: bold;
            border: 1px solid #dfa974;
            border-radius: 5px;
            transition: background 0.3s ease, color 0.3s ease;
        }
        #signoutBtn:hover {
            background-color: #dfa974;
            color: #fff;
        }
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.6);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            overflow-y: auto;
        }
        .modal-content {
            background: #fff;
            width: 90%;
            max-width: 500px;
            max-height: 90vh;
            overflow-y: auto;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2);
            padding: 15px;
            position: relative;
            animation: fadeIn 0.3s ease-in-out;
        }
        .modal-content h4 {
            margin: 0 0 15px;
            font-family: 'Cabin', sans-serif;
            font-size: 20px;
            font-weight: 600;
            color: #333;
            text-align: center;
        }
        .modal-close {
            position: absolute;
            top: 10px;
            right: 10px;
            font-size: 18px;
            color: #666;
            cursor: pointer;
            transition: color 0.3s ease;
        }
        .modal-close:hover {
            color: #dfa974;
        }
        .modal-form .form-group {
            margin-bottom: 15px;
            display: flex;
            flex-direction: column;
            min-height: 70px;
        }
        .modal-form .field-label {
            font-size: 14px;
            font-weight: 500;
            color: #333;
            margin-bottom: 6px;
        }
        .modal-form .input-field {
            width: 100%;
            padding: 8px 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            font-family: 'Cabin', sans-serif;
            box-sizing: border-box;
            transition: border-color 0.3s ease, box-shadow 0.3s ease;
        }
        .modal-form .input-field:focus {
            outline: none;
            border-color: #dfa974;
            box-shadow: 0 0 5px rgba(223, 169, 116, 0.3);
        }
        .modal-form .btn-container {
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        .modal-form button {
            flex: 1;
            padding: 10px;
            font-size: 14px;
            font-weight: 600;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            transition: background-color 0.3s ease, transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        .modal-form .btn-primary {
            background-color: #dfa974;
            color: #fff;
        }
        .modal-form .btn-primary:hover {
            background-color: #c18c56;
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        .modal-form .btn-primary:focus {
            outline: none;
            box-shadow: 0 0 8px rgba(223, 169, 116, 0.4);
        }
        .modal-form .btn-secondary {
            background-color: #6c757d;
            color: #fff;
        }
        .modal-form .btn-secondary:hover {
            background-color: #5a6268;
            transform: scale(1.05);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        .modal-form .btn-secondary:focus {
            outline: none;
            box-shadow: 0 0 8px rgba(108, 117, 125, 0.4);
        }
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
                gap: 10px;
            }
            .form-field-container {
                min-width: 100%;
            }
            .btn-row {
                justify-content: stretch;
            }
            form button, .btn {
                max-width: 100%;
            }
            .action-buttons {
                flex-direction: column;
                gap: 6px;
            }
            .btn-action {
                min-width: 100%;
                padding: 10px 12px;
            }
            .table-container {
                overflow-x: auto;
            }
            .info-table {
                font-size: 12px;
            }
            .info-table th, .info-table td {
                padding: 8px 10px;
            }
            .info-table img {
                max-width: 80px;
            }
        }
        @media (max-width: 576px) {
            .modal-content {
                width: 95%;
                padding: 10px;
                max-height: 85vh;
            }
            .modal-content h4 {
                font-size: 18px;
            }
            .modal-form .form-group {
                min-height: auto;
                margin-bottom: 10px;
            }
            .modal-form .input-field {
                padding: 6px 8px;
                font-size: 13px;
            }
            .modal-form .btn-container {
                flex-direction: column;
                gap: 6px;
            }
            .modal-form button {
                width: 100%;
                max-width: 100%;
                padding: 8px;
                font-size: 13px;
            }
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
                                    <li><a href="./report.php">Report</a></li>
                                    <li><a href="./addreceptionist.php">Add Receptionist</a></li>
                                    <li class="active"><a href="./updateinfo.php">Update info</a></li>
                                    <li><a href="./signin.php" id="signoutBtn" class="primary-pin">Logout</a></li>
                                </ul>
                            </nav>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>
    <!-- Hero Section Begin -->
    <section class="hero-section">
        <div class="hero-slider owl-carousel">
            <div class="hs-item set-bg" data-setbg="img/hero/hero-1.jpg"></div>
            <div class="hs-item set-bg" data-setbg="img/hero/hero-2.jpg"></div>
            <div class="hs-item set-bg" data-setbg="img/hero/hero-3.jpg"></div>
        </div>
    </section>
    <!-- Content Wrapper Begin -->
    <div class="content-wrapper">
        <section class="booking-section">
            <div class="container">
                <h3>Update Lodge Information</h3>
                <?php if (isset($error_message)): ?>
                    <p style="color: red;"><?php echo htmlspecialchars($error_message); ?></p>
                <?php else: ?>
                    <h4>Lodge Images</h4>
                    <form id="photoUploadForm" method="POST" action="submitupdate.php" enctype="multipart/form-data">
                        <input type="hidden" name="lodgeUid" value="<?php echo htmlspecialchars($lodgeUid); ?>">
                        <div class="form-field-container">
                            <label class="field-label">Outside View Photo:</label>
                            <input type="file" name="outside_photo" accept="image/*" class="input-field">
                        </div>
                        <div class="form-field-container">
                            <label class="field-label">Inside View Photo:</label>
                            <input type="file" name="inside_photo" accept="image/*" class="input-field">
                        </div>
                        <button type="submit" name="upload" class="btn btn-primary">Upload Photos</button>
                    </form>
                    <h4>Add Rooms</h4>
                    <form id="roomForm" method="POST" action="submitupdate.php" enctype="multipart/form-data">
                        <input type="hidden" name="lodgeUid" value="<?php echo htmlspecialchars($lodgeUid); ?>">
                        <div class="row-container">
                            <div class="form-row">
                                <div class="form-field-container">
                                    <label class="field-label">Room Number:</label>
                                    <input type="text" name="roomName[]" placeholder="Enter Room number/description" oninput="convertToUpperCase(this)" required class="input-field">
                                </div>
                                <div class="form-field-container">
                                    <label class="field-label">Room Type:</label>
                                    <select name="roomType[]" required class="input-field">
                                        <option value="" selected disabled>--Select Room Type--</option>
                                        <option value="Single">Single</option>
                                        <option value="Double">Double</option>
                                        <option value="Deluxe">Deluxe</option>
                                    </select>
                                </div>
                                <div class="form-field-container">
                                    <label class="field-label">Room Price (TZS):</label>
                                    <input type="number" name="roomPrice[]" placeholder="Enter Room Price (TZS)" min="0" step="0.01" required class="input-field">
                                </div>
                            </div>
                            <div class="form-row">
                                <div class="form-field-container">
                                    <label class="field-label">Room Image 1:</label>
                                    <input type="file" name="roomImage1[]" accept="image/*" class="input-field">
                                </div>
                                <div class="form-field-container">
                                    <label class="field-label">Room Image 2:</label>
                                    <input type="file" name="roomImage2[]" accept="image/*" class="input-field">
                                </div>
                                <div class="form-field-container">
                                    <label class="field-label">Capacity (Max Guests):</label>
                                    <input type="number" name="capacity[]" placeholder="Enter max guests" min="1" required class="input-field">
                                </div>
                                <div class="form-field-container">
                                    <label class="field-label">Number of Beds:</label>
                                    <input type="number" name="bed[]" placeholder="Enter number of beds" min="1" required class="input-field">
                                </div>
                                <div class="form-field-container">
                                    <label class="field-label">Services:</label>
                                    <input type="text" name="services[]" placeholder="Enter services (e.g., Wi-Fi,TV,Minibar)" required class="input-field">
                                </div>
                                <div class="form-field-container">
                                    <label class="field-label">Size (sqm):</label>
                                    <input type="number" name="size[]" placeholder="Enter room size (sqm)" min="1" required class="input-field">
                                </div>
                            </div>
                            <div class="btn-row">
                                <input type="button" value="Add" onclick="addRow()" class="btn btn-primary">
                            </div>
                        </div>
                        <button type="submit" name="addingDpComponentBTN" class="btn btn-success mt-3">Submit Rooms</button>
                    </form>
                    <!-- Button to Show Current Information -->
                    <button id="showInfoBtn" class="btn btn-primary mt-3">View Updated Information</button>
                <?php endif; ?>
                    <!-- Lodge and Room Information -->
                    <div id="infoSection" style="display: none; margin-top: 20px;">
                        <?php
                        $conn = db_connection();
                        if (!$conn) {
                            echo "<p>Error: Database connection failed.</p>";
                        } else {
                            // Fetch lodge images
                            $stmt = $conn->prepare("SELECT picture, insideView FROM lodge WHERE lodgeUid = ?");
                            $stmt->bind_param("s", $lodgeUid);
                            $stmt->execute();
                            $lodgeResult = $stmt->get_result();
                            $lodge = $lodgeResult->num_rows > 0 ? $lodgeResult->fetch_assoc() : [];
                            $stmt->close();

                            if ($lodge) {
                                echo "<h4>Lodge Images</h4>";
                                echo "<div style='display: flex; gap: 20px;'>";
                                if ($lodge['picture']) {
                                    echo "<div><strong>Outside View:</strong><br><img src='" . htmlspecialchars($lodge['picture']) . "' alt='Outside View' style='max-width: 200px; height: auto; border-radius: 6px;'></div>";
                                } else {
                                    echo "<div><strong>Outside View:</strong><br>No image available.</div>";
                                }
                                if ($lodge['insideView']) {
                                    echo "<div><strong>Inside View:</strong><br><img src='" . htmlspecialchars($lodge['insideView']) . "' alt='Inside View' style='max-width: 200px; height: auto; border-radius: 6px;'></div>";
                                } else {
                                    echo "<div><strong>Inside View:</strong><br>No image available.</div>";
                                }
                                echo "</div>";

                                // Fetch rooms
                                $stmt = $conn->prepare("SELECT roomUid, roomNumber, roomType, roomPrice, image1, image2, capacity, bed, services, size FROM room WHERE lodgeUid = ?");
                                $stmt->bind_param("s", $lodgeUid);
                                $stmt->execute();
                                $roomResult = $stmt->get_result();
                                $rooms = $roomResult->fetch_all(MYSQLI_ASSOC);
                                $stmt->close();

                                if ($rooms) {
                                    echo "<h4>Rooms</h4>";
                                    echo "<div class='table-container'>";
                                    echo "<table class='info-table'>";
                                    echo "<thead><tr><th>Room Number</th><th>Room Type</th><th class='numeric'>Price (TZS)</th><th class='numeric'>Capacity</th><th class='numeric'>Beds</th><th>Services</th><th class='numeric'>Size (sqm)</th><th>Images</th><th>Actions</th></tr></thead>";
                                    echo "<tbody>";
                                    foreach ($rooms as $index => $room) {
                                        echo "<tr>";
                                        echo "<td>" . htmlspecialchars($room['roomNumber'] ?? '') . "</td>";
                                        echo "<td>" . htmlspecialchars($room['roomType'] ?? '') . "</td>";
                                        echo "<td class='numeric'>TZS " . number_format($room['roomPrice'] ?? 0, 2) . "</td>";
                                        echo "<td class='numeric'>" . ($room['capacity'] ?? 0) . "</td>";
                                        echo "<td class='numeric'>" . ($room['bed'] ?? 0) . "</td>";
                                        echo "<td>" . (htmlspecialchars($room['services'] ?? '') ?: "None") . "</td>";
                                        echo "<td class='numeric'>" . ($room['size'] ? htmlspecialchars($room['size']) . " sqm" : "0 sqm") . "</td>";
                                        echo "<td class='image-cell'>";
                                        echo "<button class='btn-toggle-images' data-row='$index' title='Show Images'><i class='fa fa-eye'></i></button>";
                                        if ($room['image1']) {
                                            echo "<img src='" . htmlspecialchars($room['image1']) . "' alt='Image 1'>";
                                        } else {
                                            echo "<img src='' alt='No Image 1' style='display: none;'>";
                                        }
                                        if ($room['image2']) {
                                            echo "<img src='" . htmlspecialchars($room['image2']) . "' alt='Image 2'>";
                                        } else {
                                            echo "<img src='' alt='No Image 2' style='display: none;'>";
                                        }
                                        echo "</td>";
                                        echo "<td><div class='action-buttons'>
                                            <button class='btn btn-action-edit' onclick=\"openEditModal('" . htmlspecialchars($room['roomUid'] ?? '') . "', '" . htmlspecialchars($room['roomNumber'] ?? '') . "', '" . htmlspecialchars($room['roomType'] ?? '') . "', '" . ($room['roomPrice'] ?? '') . "', '" . ($room['capacity'] ?? '') . "', '" . ($room['bed'] ?? '') . "', '" . htmlspecialchars($room['services'] ?? '') . "', '" . ($room['size'] ?? '') . "')\" title='Edit this room'><i class='fa fa-edit'></i> Edit</button>
                                            <button class='btn btn-action-delete' onclick=\"deleteRoom('" . htmlspecialchars($room['roomUid'] ?? '') . "')\" title='Delete this room'><i class='fa fa-trash'></i> Delete</button>
                                        </div></td>";
                                        echo "</tr>";
                                    }
                                    echo "</tbody></table>";
                                    echo "</div>";
                                } else {
                                    echo "<p>No rooms found.</p>";
                                }
                            } else {
                                echo "<p>No lodge found for this user.</p>";
                            }
                            $conn->close();
                        }
                        ?>
                    </div>
            </div>
        </section>
    </div>
    <!-- Edit Room Modal -->
    <div id="editRoomModal" class="modal-overlay">
        <div class="modal-content">
            <span class="modal-close" onclick="closeEditModal()">&times;</span>
            <h4>Edit Room</h4>
            <form id="editRoomForm" class="modal-form" enctype="multipart/form-data">
                <input type="hidden" name="roomUid" id="editRoomUid">
                <div class="form-group">
                    <label class="field-label" for="editRoomNumber">Room Number:</label>
                    <input type="text" name="roomNumber" id="editRoomNumber" placeholder="Enter Room Number" oninput="this.value = this.value.toUpperCase()" required class="input-field">
                </div>
                <div class="form-group">
                    <label class="field-label" for="editRoomType">Room Type:</label>
                    <select name="roomType" id="editRoomType" required class="input-field">
                        <option value="Single">Single</option>
                        <option value="Double">Double</option>
                        <option value="Deluxe">Deluxe</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="field-label" for="editRoomPrice">Room Price (TZS):</label>
                    <input type="number" name="roomPrice" id="editRoomPrice" min="0" step="0.01" required class="input-field">
                </div>
                <div class="form-group">
                    <label class="field-label" for="editRoomImage1">Room Image 1:</label>
                    <input type="file" name="image1" id="editRoomImage1" accept="image/*" class="input-field">
                </div>
                <div class="form-group">
                    <label class="field-label" for="editRoomImage2">Room Image 2:</label>
                    <input type="file" name="image2" id="editRoomImage2" accept="image/*" class="input-field">
                </div>
                <div class="form-group">
                    <label class="field-label" for="editCapacity">Capacity (Max Guests):</label>
                    <input type="number" name="capacity" id="editCapacity" placeholder="Enter max guests" min="1" required class="input-field">
                </div>
                <div class="form-group">
                    <label class="field-label" for="editBed">Number of Beds:</label>
                    <input type="number" name="bed" id="editBed" placeholder="Enter number of beds" min="1" required class="input-field">
                </div>
                <div class="form-group">
                    <label class="field-label" for="editServices">Services:</label>
                    <input type="text" name="services" id="editServices" placeholder="Enter services (e.g., Wi-Fi,TV,Minibar)" required class="input-field">
                </div>
                <div class="form-group">
                    <label class="field-label" for="editSize">Size (sqm):</label>
                    <input type="number" name="size" id="editSize" placeholder="Enter room size (sqm)" min="1" required class="input-field">
                </div>
                <div class="btn-container">
                    <button type="submit" name="editRoom" class="btn-primary">Save Changes</button>
                    <button type="button" class="btn-secondary" onclick="closeEditModal()">Cancel</button>
                </div>
            </form>
        </div>
    </div>
    <!-- Search model Begin -->
    <div class="search-model">
        <div class="h-100 d-flex align-items-center justify-content-center">
            <div class="search-close-switch"><i class="icon_close"></i></div>
            <form class="search-model-form">
                <input type="text" id="search-input" placeholder="Search here.....">
            </form>
        </div>
    </div>
    <!-- Search model end -->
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
    <script src="js/page_dynamics.js"></script>
    <script>
        $(document).ready(function() {
            $('.mainmenu a').click(function(e) {
                console.log('Clicked link: ' + $(this).attr('href'));
            });
            $('#showInfoBtn').click(function() {
                $('#infoSection').toggle();
            });

            // Toggle images in table
            $('.info-table').on('click', '.btn-toggle-images', function() {
                const rowIndex = $(this).data('row');
                const images = $(this).closest('.image-cell').find('img');
                const isVisible = images.is(':visible');
                images.toggle(!isVisible);
                $(this).find('i').toggleClass('fa-eye fa-eye-slash');
                $(this).attr('title', isVisible ? 'Show Images' : 'Hide Images');
            });

            // Handle edit form submission
            $('#editRoomForm').on('submit', function(e) {
                e.preventDefault();
                const formData = new FormData(this);
                formData.append('editRoom', true);

                fetch('update_room.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    Swal.fire({
                        title: data.status.charAt(0).toUpperCase() + data.status.slice(1),
                        text: data.message,
                        icon: data.status,
                        confirmButtonText: 'OK',
                        confirmButtonColor: data.status === 'success' ? '#dfa974' : '#d33'
                    }).then(() => {
                        if (data.redirect) {
                            window.location.href = data.redirect;
                        }
                    });
                })
                .catch(error => {
                    Swal.fire({
                        title: 'Error',
                        text: 'Failed to process request: ' + error.message,
                        icon: 'error',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#d33'
                    });
                });
            });
        });

        let rowCount = 1;
        function addRow() {
            const container = document.querySelector('.row-container');
            const newRowGroup = document.createElement('div');
            newRowGroup.className = 'row-group';
            newRowGroup.innerHTML = `
                <div class="form-row">
                    <div class="form-field-container">
                        <label class="field-label">Room Number:</label>
                        <input type="text" name="roomName[]" placeholder="Enter Room number/description" oninput="convertToUpperCase(this)" required class="input-field">
                    </div>
                    <div class="form-field-container">
                        <label class="field-label">Room Type:</label>
                        <select name="roomType[]" required class="input-field">
                            <option value="" selected disabled>--Select Room Type--</option>
                            <option value="Single">Single</option>
                            <option value="Double">Double</option>
                            <option value="Deluxe">Deluxe</option>
                        </select>
                    </div>
                    <div class="form-field-container">
                        <label class="field-label">Room Price (TZS):</label>
                        <input type="number" name="roomPrice[]" placeholder="Enter Room Price (TZS)" min="0" step="0.01" required class="input-field">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-field-container">
                        <label class="field-label">Room Image 1:</label>
                        <input type="file" name="roomImage1[]" accept="image/*" class="input-field">
                    </div>
                    <div class="form-field-container">
                        <label class="field-label">Room Image 2:</label>
                        <input type="file" name="roomImage2[]" accept="image/*" class="input-field">
                    </div>
                    <div class="form-field-container">
                        <label class="field-label">Capacity (Max Guests):</label>
                        <input type="number" name="capacity[]" placeholder="Enter max guests" min="1" required class="input-field">
                    </div>
                    <div class="form-field-container">
                        <label class="field-label">Number of Beds:</label>
                        <input type="number" name="bed[]" placeholder="Enter number of beds" min="1" required class="input-field">
                    </div>
                    <div class="form-field-container">
                        <label class="field-label">Services:</label>
                        <input type="text" name="services[]" placeholder="Enter services (e.g., Wi-Fi,TV,Minibar)" required class="input-field">
                    </div>
                    <div class="form-field-container">
                        <label class="field-label">Size (sqm):</label>
                        <input type="number" name="size[]" placeholder="Enter room size (sqm)" min="1" required class="input-field">
                    </div>
                </div>
                <div class="btn-row">
                    <input type="button" value="Remove" onclick="removeRow(this)" class="btn btn-danger">
                </div>
            `;
            container.appendChild(newRowGroup);
            rowCount++;
        }

        function removeRow(button) {
            button.closest('.row-group').remove();
        }

        function validateForm() {
            const priceInputs = document.querySelectorAll('input[name="roomPrice[]"]');
            const capacityInputs = document.querySelectorAll('input[name="capacity[]"]');
            const bedInputs = document.querySelectorAll('input[name="bed[]"]');
            const servicesInputs = document.querySelectorAll('input[name="services[]"]');
            const sizeInputs = document.querySelectorAll('input[name="size[]"]');

            for (let input of priceInputs) {
                const value = parseFloat(input.value);
                if (isNaN(value) || value <= 0) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Room price must be a positive number.',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#d33'
                    });
                    return false;
                }
            }

            for (let input of capacityInputs) {
                const value = parseInt(input.value);
                if (isNaN(value) || value < 1) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Capacity must be a positive number.',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#d33'
                    });
                    return false;
                }
            }

            for (let input of bedInputs) {
                const value = parseInt(input.value);
                if (isNaN(value) || value < 1) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Number of beds must be a positive number.',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#d33'
                    });
                    return false;
                }
            }

            for (let input of servicesInputs) {
                if (!input.value.trim()) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Services cannot be empty.',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#d33'
                    });
                    return false;
                }
            }

            for (let input of sizeInputs) {
                const value = parseInt(input.value);
                if (isNaN(value) || value < 1) {
                    Swal.fire({
                        title: 'Error',
                        text: 'Room size must be a positive number.',
                        icon: 'error',
                        confirmButtonText: 'OK',
                        confirmButtonColor: '#d33'
                    });
                    return false;
                }
            }

            return true;
        }

        function openEditModal(roomUid, roomNumber, roomType, roomPrice, capacity, bed, services, size) {
            document.getElementById('editRoomUid').value = roomUid;
            document.getElementById('editRoomNumber').value = roomNumber;
            document.getElementById('editRoomType').value = roomType;
            document.getElementById('editRoomPrice').value = roomPrice;
            document.getElementById('editCapacity').value = capacity;
            document.getElementById('editBed').value = bed;
            document.getElementById('editServices').value = services;
            document.getElementById('editSize').value = size;
            document.getElementById('editRoomModal').style.display = 'flex';
        }

        function closeEditModal() {
            document.getElementById('editRoomModal').style.display = 'none';
        }

        function deleteRoom(roomUid) {
            Swal.fire({
                title: 'Are you sure?',
                text: "This will permanently delete the room.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dfa974',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it'
            }).then((result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('roomUid', roomUid);
                    formData.append('deleteRoom', true);

                    fetch('update_room.php', {
                        method: 'POST',
                        body: formData
                    })
                    .then(response => response.json())
                    .then(data => {
                        Swal.fire({
                            title: data.status.charAt(0).toUpperCase() + data.status.slice(1),
                            text: data.message,
                            icon: data.status,
                            confirmButtonText: 'OK',
                            confirmButtonColor: data.status === 'success' ? '#dfa974' : '#d33'
                        }).then(() => {
                            if (data.redirect) {
                                window.location.href = data.redirect;
                            }
                        });
                    })
                    .catch(error => {
                        Swal.fire({
                            title: 'Error',
                            text: 'Failed to delete room: ' + error.message,
                            icon: 'error',
                            confirmButtonText: 'OK',
                            confirmButtonColor: '#d33'
                        });
                    });
                }
            });
        }

        document.getElementById('signoutBtn').addEventListener('click', function(e) {
            e.preventDefault();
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
                    window.location.href = 'logout.php';
                }
            });
        });

        // Set background images for hero items
        $('.hs-item.set-bg').each(function() {
            const bg = $(this).data('setbg');
            $(this).css('background-image', 'url(' + bg + ')');
        });
    </script>
</body>
</html>