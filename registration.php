<?php
require_once 'db.php';
require_once 'send_otp.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$FName = trim($_POST['FName'] ?? '');
	$EID = trim($_POST['EID'] ?? '');
	$email = trim($_POST['email'] ?? '');
	$phone = trim($_POST['phone'] ?? '');
	$pass = $_POST['pass'] ?? '';

	// Basic validations
	if ($FName === '' || $EID === '' || $email === '' || $phone === '' || $pass === '') {
		$error = "All fields are required.";
	} elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
		$error = "Invalid email address.";
	} elseif (!is_valid_indian_phone($phone)) {
		$error = "Invalid Indian phone number.";
	}

	if (empty($error)) {
		// Check duplicates
		$stmt = mysqli_prepare($con, "SELECT id FROM member WHERE email=? OR phone=? OR EID=? LIMIT 1");
		mysqli_stmt_bind_param($stmt, "sss", $email, $phone, $EID);
		mysqli_stmt_execute($stmt);
		mysqli_stmt_store_result($stmt);
		if (mysqli_stmt_num_rows($stmt) > 0) {
			$error = "Email/Phone/EID already registered.";
		}
		mysqli_stmt_close($stmt);
	}

	if (empty($error)) {
		$hash = password_hash($pass, PASSWORD_BCRYPT);
		$otp = generate_otp();
		$expiry = date('Y-m-d H:i:s', time() + OTP_EXP_MINUTES * 60);

		$stmt = mysqli_prepare($con, "INSERT INTO member (FName, EID, email, phone, pass, otp, otp_expiry, is_verified) VALUES (?,?,?,?,?,?,?,0)");
		mysqli_stmt_bind_param($stmt, "sssssss", $FName, $EID, $email, $phone, $hash, $otp, $expiry);
		$ok = mysqli_stmt_execute($stmt);
		$dbErr = mysqli_stmt_error($stmt);
		mysqli_stmt_close($stmt);

		if ($ok) {
			// try sending OTP (API first, fallback to on-screen if API fails)
			$send = sendOTP($phone, $otp);

			// Store pending phone in session to verify
			$_SESSION['pending_phone'] = $phone;

			if ($send['ok']) {
				header("Location: verify_otp.php");
				exit();
			} else {
				// In both development & production we show fallback OTP ONLY if API failed (e.g., credits out).
				$fallbackOtp = htmlspecialchars($send['fallback_otp']);
				$apiReason = htmlspecialchars($send['reason']);
				$_SESSION['fallback_otp'] = $fallbackOtp;
				$_SESSION['fallback_reason'] = $apiReason;
				header("Location: verify_otp.php");
				exit();
			}
		} else {
			$error = "Registration failed: " . htmlspecialchars($dbErr);
		}
	}
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<title>Register</title>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="icon" type="image/png" href="images/icons/reg.ico" />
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
				<form class="login100-form validate-form" action="" method="post">
					<span class="login100-form-title">Member Registration</span>

					<?php if (!empty($error)): ?>
						<div class="alert alert-danger" role="alert"><?php echo $error; ?></div>
					<?php endif; ?>

					<div class="wrap-input100 validate-input" data-validate="Full Name is required">
						<input class="input100" type="text" name="FName" placeholder="Full Name" required>
						<span class="focus-input100"></span>
						<span class="symbol-input100"><i class="fa fa-user" aria-hidden="true"></i></span>
					</div>

					<div class="wrap-input100 validate-input" data-validate="Enrollment Id is required">
						<input class="input100" type="text" name="EID" placeholder="Enrollment-ID" required>
						<span class="focus-input100"></span>
						<span class="symbol-input100"><i class="fa fa-id-card" aria-hidden="true"></i></span>
					</div>

					<div class="wrap-input100 validate-input" data-validate="Valid email is required: ex@abc.xyz">
						<input class="input100" type="email" name="email" placeholder="Email" required>
						<span class="focus-input100"></span>
						<span class="symbol-input100"><i class="fa fa-envelope" aria-hidden="true"></i></span>
					</div>

					<div class="wrap-input100 validate-input" data-validate="Valid Indian phone is required">
						<input class="input100" type="text" name="phone" placeholder="Phone (10 digits)" required>
						<span class="focus-input100"></span>
						<span class="symbol-input100"><i class="fa fa-phone" aria-hidden="true"></i></span>
					</div>

					<div class="wrap-input100 validate-input" data-validate="Password is required">
						<input class="input100" type="password" name="pass" placeholder="Password" required>
						<span class="focus-input100"></span>
						<span class="symbol-input100"><i class="fa fa-lock" aria-hidden="true"></i></span>
					</div>

					<div class="container-login100-form-btn">
						<button class="login100-form-btn">Register</button>
					</div>

					<div class="text-center p-t-12">
						<a class="txt2" href="index.php">Already have an account? Login</a>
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