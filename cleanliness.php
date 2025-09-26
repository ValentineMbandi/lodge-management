<?php
session_start();
require 'connection.php';
date_default_timezone_set('Africa/Dar_es_Salaam');
$conn = db_connection();

// Only receptionist
if (!isset($_SESSION['userUid']) || $_SESSION['userRole'] != 1) {
    header('Location: signin.php');
    exit;
}

// Get lodge info for the receptionist
$userId = $_SESSION['userUid'];
$stmt = $conn->prepare("SELECT lodgeUid FROM user WHERE userUid=? LIMIT 1");
if (!$stmt) {
    error_log("cleanliness.php: Prepare user query failed: " . $conn->error);
}
$stmt->bind_param("s", $userId);
$stmt->execute();
$result = $stmt->get_result();
$lodgeUid = ($result && $result->num_rows > 0) ? $result->fetch_assoc()['lodgeUid'] : null;
$stmt->close();

// Lodge name for display
$lodgeName = "Your Lodge";
if ($lodgeUid) {
    $stmt = $conn->prepare("SELECT lodgeName FROM lodge WHERE lodgeUid=? LIMIT 1");
    if (!$stmt) {
        error_log("cleanliness.php: Prepare lodge query failed: " . $conn->error);
    }
    $stmt->bind_param("s", $lodgeUid);
    $stmt->execute();
    $res = $stmt->get_result();
    if ($res && $res->num_rows > 0) {
        $lodgeName = htmlspecialchars($res->fetch_assoc()['lodgeName']);
    }
    $stmt->close();
}

// Pending Cleanliness: all rooms without a housekeeper code for today
$pendingClean = [];
if ($lodgeUid) {
    $stmt = $conn->prepare("
        SELECT r.roomUid, r.roomNumber, r.roomType, r.roomPrice
        FROM room r
        LEFT JOIN code c ON r.roomUid = c.roomUid
                        AND c.codeType = 'housekeeper' 
                        AND DATE(c.validFrom) = CURDATE()
        WHERE r.lodgeUid = ? 
          AND c.codeUid IS NULL
        GROUP BY r.roomUid
    ");
    if (!$stmt) {
        error_log("cleanliness.php: Prepare pending clean query failed: " . $conn->error);
    }
    $stmt->bind_param("s", $lodgeUid);
    if (!$stmt->execute()) {
        error_log("cleanliness.php: Execute pending clean query failed: " . $stmt->error);
    }
    $pendingClean = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Cleaning Today: codes currently valid
$cleaningToday = [];
if ($lodgeUid) {
    $stmt = $conn->prepare("
        SELECT r.roomNumber, r.roomType, c.accessCode, c.validFrom, c.validTo
        FROM code c
        JOIN room r ON c.roomUid = r.roomUid
        WHERE r.lodgeUid = ?
          AND c.codeType = 'housekeeper'
          AND c.validTo >= NOW()
        ORDER BY c.validFrom ASC
    ");
    if (!$stmt) {
        error_log("cleanliness.php: Prepare cleaning today query failed: " . $conn->error);
    }
    $stmt->bind_param("s", $lodgeUid);
    if (!$stmt->execute()) {
        error_log("cleanliness.php: Execute cleaning today query failed: " . $stmt->error);
    }
    $cleaningToday = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="zxx">

<head>
    <meta charset="UTF-8">
    <meta name="description" content="Sona Template">
    <meta name="keywords" content="Sona, unica, creative, html">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>Sona | Cleanliness</title>

    <!-- Google Font -->
    <link href="https://fonts.googleapis.com/css?family=Lora:400,700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Cabin:400,500,600,700&display=swap" rel="stylesheet">

    <!-- Css Styles -->
    <link rel="stylesheet" href="css/bootstrap.min.css" type="text/css">
    <link rel="stylesheet" href="css/font-awesome.min.css" type="text/css">
    <link rel="stylesheet" href="css/elegant-icons.css" type="text/css">
    <link rel="stylesheet" href="css/flaticon.css" type="text/css">
    <link rel="stylesheet" href="css/owl.carousel.min.css" type="text/css">
    <link rel="stylesheet" href="css/nice-select.css" type="text/text">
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
    font-family: 'Cabin', sans-serif;
    color: #000;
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
    background: rgba(255, 255, 255, 0.9);
    padding: 20px;
    margin: 20px auto;
    max-width: 1200px;
    border-radius: 8px;
}

/* Headings */
h2, h4 {
    color: #dfa974;
    margin-bottom: 20px;
}

/* Tables */
.rooms-table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
    font-family: Arial, sans-serif;
}

.rooms-table th,
.rooms-table td {
    padding: 12px;
    border: 1px solid #dfa974;
    text-align: center;
    color: #000;
}

.rooms-table th {
    background: #dfa974;
    color: #fff;
    font-size: 16px;
}

.rooms-table td {
    font-size: 15px;
}

.rooms-table tr:nth-child(even) {
    background-color: #fdf9f6;
}

.rooms-table tr:hover {
    background-color: #f7e7d8;
    transition: background-color 0.3s ease;
}

/* Buttons */
.btn-generate {
    background: green;
    color: #fff;
    padding: 6px 12px;
    border: none;
    cursor: pointer;
    border-radius: 4px;
    font-weight: bold;
}

.btn-generate:hover {
    background: #c6894f;
}

.btn-generate-all {
    background: #dfa974;
    color: #fff;
    padding: 10px 20px;
    border: none;
    cursor: pointer;
    border-radius: 4px;
    font-weight: bold;
    margin-bottom: 20px;
}

.btn-generate-all:hover {
    background: #c6894f;
}

/* Logout Button */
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
                <div class="tn-right"></div>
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
                                    <li><a href="logreceptionist.php">Home</a></li>
                                    <li><a href="roomreceptionist.php">Rooms</a></li>
                                    <li><a href="checkin-checkout.php">Check-ins and Check-outs</a></li>
                                    <li class="active"><a href="cleanliness.php">Cleanliness</a></li>
                                    <li><a href="bookreceptionist.php">Booking</a></li>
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
        <section class="rooms-section">
            <div class="container mt-4">
                <h2>Cleanliness Dashboard - <?= $lodgeName ?></h2>

                <button id="generateAllBtn" class="btn-generate-all">Generate Codes for All Rooms</button>

                <h4>Pending Cleanliness</h4>
                <table class="rooms-table" id="pendingTable">
                    <thead>
                        <tr>
                            <th>Room Number</th>
                            <th>Room Type</th>
                            <th>Room Price</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pendingClean)): ?>
                            <tr>
                                <td colspan="4">No rooms pending cleaning.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pendingClean as $room): ?>
                                <tr>
                                    <td><?= htmlspecialchars($room['roomNumber']); ?></td>
                                    <td><?= htmlspecialchars($room['roomType']); ?></td>
                                    <td><?= htmlspecialchars($room['roomPrice']); ?></td>
                                    <td>
                                        <form class="generate-code-form" method="POST">
                                            <input type="hidden" name="roomUid" value="<?= htmlspecialchars($room['roomUid']); ?>">
                                            <button type="submit" class="btn-generate">Generate Code</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <h4 class="mt-5">Cleaning Today (10:00 → 15:00)</h4>
                <table class="rooms-table" id="cleaningTodayTable">
                    <thead>
                        <tr>
                            <th>Room Number</th>
                            <th>Room Type</th>
                            <th>Cleaning Code</th>
                            <th>Valid From</th>
                            <th>Valid To</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($cleaningToday)): ?>
                            <tr>
                                <td colspan="5">No rooms with cleaning codes currently.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($cleaningToday as $room): ?>
                                <tr>
                                    <td><?= htmlspecialchars($room['roomNumber']); ?></td>
                                    <td><?= htmlspecialchars($room['roomType']); ?></td>
                                    <td><?= htmlspecialchars($room['accessCode']); ?></td>
                                    <td><?= htmlspecialchars($room['validFrom']); ?></td>
                                    <td><?= htmlspecialchars($room['validTo']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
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

        $(document).ready(function(){
            // Single generate code
            $('.generate-code-form').on('submit', function(e){
                e.preventDefault();
                var form = $(this);
                var row = form.closest('tr');
                console.log('Sending single form data:', form.serialize());

                $.ajax({
                    url: 'cleaning-code.php',
                    method: 'POST',
                    data: form.serialize(),
                    dataType: 'json',
                    success: function(response){
                        console.log('Success response:', response);
                        if(response.status === 'success'){
                            Swal.fire({
                                title: 'Cleaning Code Generated!',
                                html: 'Room: <b>' + response.roomNumber + '</b><br>Code: <b>' + response.code + '</b><br>Valid From: ' + response.validFrom + '<br>Valid To: ' + response.validTo,
                                icon: 'success'
                            });

                            // Remove from pending
                            row.remove();
                            updatePendingPlaceholder();

                            // Remove placeholder in Cleaning Today if exists
                            var cleaningTableBody = $('#cleaningTodayTable tbody');
                            var placeholder = cleaningTableBody.find('tr td[colspan="5"]');
                            if (placeholder.length) {
                                placeholder.parent().remove();
                            }

                            // Add to Cleaning Today
                            var newRow = '<tr>' +
                                '<td>' + response.roomNumber + '</td>' +
                                '<td>' + response.roomType + '</td>' +
                                '<td>' + response.code + '</td>' +
                                '<td>' + response.validFrom + '</td>' +
                                '<td>' + response.validTo + '</td>' +
                                '</tr>';
                            cleaningTableBody.append(newRow);
                        } else {
                            Swal.fire('Error', response.message || 'Failed to generate code', 'error');
                        }
                    },
                    error: function(xhr, status, error){
                        console.log('AJAX Single Error:', xhr.status, status, error, xhr.responseText);
                        Swal.fire('Error', 'Request failed: ' + (xhr.responseText || 'Unknown server error'), 'error');
                    }
                });
            });

            // Generate all codes
            $('#generateAllBtn').on('click', function(){
                var pendingRows = $('#pendingTable tbody tr').has('form');
                if(pendingRows.length === 0){
                    Swal.fire('Info', 'No rooms pending cleaning.', 'info');
                    return;
                }

                var generated = [];
                var errors = [];

                pendingRows.each(function(index){
                    var form = $(this).find('form');
                    var row = $(this);
                    console.log('Sending bulk form data for room ' + (index + 1) + ':', form.serialize());

                    $.ajax({
                        url: 'cleaning-code.php',
                        method: 'POST',
                        data: form.serialize(),
                        dataType: 'json',
                        success: function(response){
                            console.log('Bulk success response for room ' + (index + 1) + ':', response);
                            if(response.status === 'success'){
                                generated.push({
                                    roomNumber: response.roomNumber,
                                    roomType: response.roomType,
                                    code: response.code,
                                    validFrom: response.validFrom,
                                    validTo: response.validTo
                                });

                                // Remove from pending
                                row.remove();
                            } else {
                                errors.push('Room ' + (response.roomNumber || 'unknown') + ': ' + (response.message || 'Unknown error'));
                            }

                            // On last request
                            if(index === pendingRows.length - 1){
                                handleGenerateAllResponse(generated, errors);
                            }
                        },
                        error: function(xhr, status, error){
                            console.log('AJAX Bulk Error for room ' + (index + 1) + ':', xhr.status, status, error, xhr.responseText);
                            try {
                                var response = JSON.parse(xhr.responseText);
                                errors.push('Room ' + (response.roomNumber || 'unknown') + ': ' + (response.message || 'Unknown server error'));
                            } catch (e) {
                                errors.push('Request failed for a room: ' + (xhr.responseText || 'Unknown server error'));
                            }
                            if(index === pendingRows.length - 1){
                                handleGenerateAllResponse(generated, errors);
                            }
                        }
                    });
                });
            });

            function handleGenerateAllResponse(generated, errors){
                updatePendingPlaceholder();

                if(generated.length > 0){
                    var html = 'Generated codes:<br><ul>';
                    generated.forEach(function(item){
                        html += '<li>Room ' + item.roomNumber + ' (' + item.roomType + '): <b>' + item.code + '</b> (Valid: ' + item.validFrom + ' to ' + item.validTo + ')</li>';
                    });
                    html += '</ul>';

                    Swal.fire({
                        title: 'Cleaning Codes Generated!',
                        html: html,
                        icon: 'success'
                    });

                    // Update Cleaning Today table
                    var cleaningTableBody = $('#cleaningTodayTable tbody');
                    var placeholder = cleaningTableBody.find('tr td[colspan="5"]');
                    if (placeholder.length) {
                        placeholder.parent().remove();
                    }

                    generated.forEach(function(item){
                        var newRow = '<tr>' +
                            '<td>' + item.roomNumber + '</td>' +
                            '<td>' + item.roomType + '</td>' +
                            '<td>' + item.code + '</td>' +
                            '<td>' + item.validFrom + '</td>' +
                            '<td>' + item.validTo + '</td>' +
                            '</tr>';
                        cleaningTableBody.append(newRow);
                    });
                }

                if(errors.length > 0){
                    Swal.fire('Errors', 'Some codes failed to generate: <br>' + errors.join('<br>'), 'error');
                }
            }

            function updatePendingPlaceholder(){
                if($('#pendingTable tbody tr').length === 0){
                    $('#pendingTable tbody').append('<tr><td colspan="4">No rooms pending cleaning.</td></tr>');
                }
            }
        });
    </script>
</body>

</html>