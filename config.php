<?php
// === APP CONFIG ===
define('APP_ENV', 'development'); // 'development' | 'production'
// In development we STILL USE the real API first; if it fails (e.g., credit exhausted), we fallback to onscreen OTP automatically.

// === DB CONFIG ===
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'register');
define('DB_PORT', 3307);

// === OTP CONFIG ===
define('OTP_EXP_MINUTES', 5);
define('OTP_LENGTH', 6);

// === SMS PROVIDER ===
define('SMS_PROVIDER', 'fast2sms'); // fast2sms | msg91 | textlocal | twilio (only fast2sms is active below)

// === FAST2SMS ===
define('FAST2SMS_API_KEY', 'z8RA2HQyeKdCtrYklZhcWDSfN9B65O7uqVawIGvsPb1mUEjFip8lYrsb3OMWFIpRUCmVvX0i1tfK4uhN'); // put real key
define('FAST2SMS_SENDER_ID', 'FSTSMS'); // or your DLT-approved sender id

// === MSG91 (for future, commented in send_otp.php) ===
define('MSG91_AUTHKEY', 'YOUR_MSG91_AUTH_KEY');
define('MSG91_SENDER_ID', 'MSGIND');

// === TEXTLOCAL (for future) ===
define('TEXTLOCAL_API_KEY', 'YOUR_TEXTLOCAL_API_KEY');
define('TEXTLOCAL_SENDER', 'TXTLCL');

// === TWILIO (for future) ===
define('TWILIO_SID', 'YOUR_TWILIO_SID');
define('TWILIO_TOKEN', 'YOUR_TWILIO_TOKEN');
define('TWILIO_FROM', '+1XXXXXXXXXX'); // Verified Twilio number
