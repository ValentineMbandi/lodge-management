<?php

DEFINE('HOSTNAME', 'localhost');
DEFINE('USERNAME', 'root');
DEFINE('PASSWORD', '');
DEFINE('DATABASE', 'lodgemanagement');



function db_connection() {
    $conn = mysqli_connect(HOSTNAME, USERNAME, PASSWORD, DATABASE) or die('Connection Timeout!!!');
    return $conn;
}