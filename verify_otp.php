<?php
require_once 'db.php';
require_once 'send_otp.php';
session_start();

// must have pending phone
if (empty($_SESSION['pending_phone'])) {
    header("Location: registration.php");
    exit();
}

$phone = $_SESSION['pending_phone'];
$infoNote = '';

if (!empty($_SESSION['fallback_otp'])) {
    $infoNote = "SMS provider issue (" . htmlspecialchars($_SESSION['fallback_reason'] ?? 'unknown') . "). Showing OTP for verification: <b>" . htmlspecialchars($_SESSION['fallback_otp']) . "</b>";
    // clear fallback show after first render
    unset($_SESSION['fallback_reason']);
    // keep fallback_otp for this page display only (we won't verify using session value; DB is source of truth)
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $otp = trim($_POST['otp'] ?? '');

    $stmt = mysqli_prepare($con, "SELECT id, otp, otp_expiry, is_verified, FName FROM member WHERE phone=? LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $phone);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$user) {
        $error = "User not found. Please register again.";
    } elseif ((int) $user['is_verified'] === 1) {
        // Already verified
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['FName'] = $user['FName'];
        unset($_SESSION['pending_phone'], $_SESSION['fallback_otp']);
        header("Location: dashboard.php");
        exit();
    } else {
        $now = new DateTime();
        $exp = new DateTime($user['otp_expiry']);
        if ($otp !== $user['otp']) {
            $error = "Invalid OTP.";
        } elseif ($now > $exp) {
            $error = "OTP expired. Please resend.";
        } else {
            // verify
            $stmt = mysqli_prepare($con, "UPDATE member SET is_verified=1, otp=NULL, otp_expiry=NULL WHERE id=?");
            mysqli_stmt_bind_param($stmt, "i", $user['id']);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['FName'] = $user['FName'];
            unset($_SESSION['pending_phone'], $_SESSION['fallback_otp']);
            header("Location: dashboard.php");
            exit();
        }
    }
}

// Resend OTP
if (isset($_GET['resend']) && $_GET['resend'] === '1') {
    $otp = generate_otp();
    $expiry = date('Y-m-d H:i:s', time() + OTP_EXP_MINUTES * 60);

    $stmt = mysqli_prepare($con, "UPDATE member SET otp=?, otp_expiry=? WHERE phone=?");
    mysqli_stmt_bind_param($stmt, "sss", $otp, $expiry, $phone);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    $send = sendOTP($phone, $otp);

    if ($send['ok']) {
        $infoNote = "A new OTP has been sent to your phone.";
        unset($_SESSION['fallback_otp']);
    } else {
        $_SESSION['fallback_otp'] = $send['fallback_otp'];
        $infoNote = "SMS provider issue (" . htmlspecialchars($send['reason']) . "). Showing OTP for verification: <b>" . htmlspecialchars($_SESSION['fallback_otp']) . "</b>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <title>Verify OTP</title>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="images/icons/favicon.ico" />
    <link rel="stylesheet" type="text/css" href="vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" type="text/css" href="fonts/font-awesome-4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" type="text/css" href="vendor/animate/animate.css">
    <link rel="stylesheet" type="text/css" href="vendor/css-hamburgers/hamburgers.min.css">
    <link rel="stylesheet" type="text/css" href="vendor/select2/select2.min.css">
    <link rel="stylesheet" type="text/css" href="css/util.css">
    <link rel="stylesheet" type="text/css" href="css/main.css">
</head>

<body>
    <div class="limiter">
        <div class="container-login100">
            <div class="wrap-login100">
                <div class="login100-pic js-tilt" data-tilt>
                    <img src="images/logo.png" alt="IMG">
                </div>

                <form class="login100-form validate-form" method="post">
                    <span class="login100-form-title">Verify OTP</span>

                    <div class="alert alert-info">
                        We sent an OTP to <b>+91 <?php echo htmlspecialchars($phone); ?></b>.
                    </div>

                    <div class="alert alert-warning">
                        <?php if (!empty($infoNote)): ?>
                            <?php echo $infoNote; ?>
                        <?php else: ?>
                            An OTP has been sent to your phone.
                        <?php endif; ?>
                    </div>


                    <?php if (!empty($error)): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <div class="wrap-input100 validate-input" data-validate="OTP is required">
                        <input class="input100" type="text" name="otp" placeholder="Enter 4-digit OTP" required>
                        <span class="focus-input100"></span>
                        <span class="symbol-input100"><i class="fa fa-key" aria-hidden="true"></i></span>
                    </div>

                    <div class="container-login100-form-btn">
                        <button class="login100-form-btn">Verify</button>
                    </div>

                    <div class="text-center p-t-12">
                        <a class="txt2" href="verify_otp.php?resend=1">Resend OTP</a>
                    </div>

                    <div class="text-center p-t-12">
                        <a class="txt2" href="index.php">Back to Login</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="vendor/jquery/jquery-3.2.1.min.js"></script>
    <script src="vendor/bootstrap/js/popper.js"></script>
    <script src="vendor/bootstrap/js/bootstrap.min.js"></script>
    <script src="vendor/select2/select2.min.js"></script>
    <script src="vendor/tilt/tilt.jquery.min.js"></script>
    <script>$('.js-tilt').tilt({ scale: 1.1 })</script>
    <script src="js/main.js"></script>
</body>

</html>