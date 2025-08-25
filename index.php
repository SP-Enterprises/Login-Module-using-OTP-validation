<?php
require_once 'db.php';
session_start();

if (isset($_POST['identifier'])) {
	$identifier = trim($_POST['identifier'] ?? '');
	$pass = $_POST['pass'] ?? '';

	// Lookup by phone or email, but only verified users
	$stmt = mysqli_prepare($con, "SELECT id, FName, pass FROM member WHERE (phone=? OR email=?) AND is_verified=1 LIMIT 1");
	mysqli_stmt_bind_param($stmt, "ss", $identifier, $identifier);
	mysqli_stmt_execute($stmt);
	$res = mysqli_stmt_get_result($stmt);
	$user = mysqli_fetch_assoc($res);
	mysqli_stmt_close($stmt);

	if ($user && password_verify($pass, $user['pass'])) {
		$_SESSION['user_id'] = $user['id'];
		$_SESSION['FName'] = $user['FName'];
		header("Location: dashboard.php");
		exit();
	} else {
		header("Location: incorrect.php");
		exit();
	}
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
	<title>Login</title>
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

				<form class="login100-form validate-form" action="" method="post" name="login">
					<span class="login100-form-title">Member Login</span>

					<div class="wrap-input100 validate-input" data-validate="Phone or Email is required">
						<input class="input100" type="text" name="identifier" placeholder="Phone or Email" required>
						<span class="focus-input100"></span>
						<span class="symbol-input100"><i class="fa fa-user" aria-hidden="true"></i></span>
					</div>

					<div class="wrap-input100 validate-input" data-validate="Password is required">
						<input class="input100" type="password" name="pass" placeholder="Password" required>
						<span class="focus-input100"></span>
						<span class="symbol-input100"><i class="fa fa-lock" aria-hidden="true"></i></span>
					</div>

					<div class="container-login100-form-btn">
						<button class="login100-form-btn">Login</button>
					</div>

					<div class="text-center p-t-12">
						<a class="txt2" href="registration.php">Create your Account</a>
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