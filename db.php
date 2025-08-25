<?php
$servername = "sql208.infinityfree.com";
$username = "if0_39786031";
$password = "juOP3J6M7slGll";
$dbname = "if0_39786031_otp_db";

$con = new mysqli($servername, $username, $password, $dbname);

if ($con->connect_error) {
    die("conection failed: " . $con->connect_error);
}
?>