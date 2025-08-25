<?php
if (!function_exists('generate_otp')) {
    function generate_otp($length = 4)
    {
        return str_pad(random_int(0, pow(10, $length) - 1), $length, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('is_valid_indian_phone')) {
    function is_valid_indian_phone($phone)
    {
        // Remove spaces & +91 if user enters it
        $phone = preg_replace('/\s+/', '', $phone);
        if (substr($phone, 0, 3) === '+91') {
            $phone = substr($phone, 3);
        }
        // Must be exactly 10 digits, starting 6-9
        return preg_match('/^[6-9]\d{9}$/', $phone);
    }
}


function sendOTP($mobile, $otp)
{
    $infoNote = "";
    $status = false;

    // --- CONFIG ---
    $mode = "2factor"; // "authkey", "2factor", or "mock"
    $authkey_api = "5b8cfe7fe6836cb1"; // get from authkey.io
    $twofactor_api = "d7b697bc-819e-11f0-a562-0200cd936042"; // get from 2factor.in

    try {
        if ($mode === "authkey") {
            // ✅ Primary: Authkey.io
            $url = "https://api.authkey.io/request";
            $data = [
                "authkey" => $authkey_api,
                "mobile" => $mobile,
                "country_code" => "91",
                "sid" => "YOUR_SENDER_ID",
                "otp" => $otp,
                "company" => "YourApp"
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            $response = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);

            if ($err) {
                $infoNote = "Authkey Error: $err (Fallback OTP shown below)";
                $mode = "mock"; // fallback
            } else {
                $resp = json_decode($response, true);
                if (isset($resp['success']) && $resp['success'] == true) {
                    $status = true;
                } else {
                    $infoNote = "Authkey Response Error (Fallback OTP below)";
                    $mode = "mock";
                }
            }
        }

        if ($mode === "2factor") {
            // ✅ Secondary: 2Factor.in with template variables
            $templateName = "SMSTemplate1"; // <-- use EXACT template name from 2Factor dashboard
            $FName = isset($_SESSION['fname']) ? $_SESSION['fname'] : "User";

            $url = "https://2factor.in/API/V1/$twofactor_api/ADDON_SERVICES/SEND/TSMS";
            $data = [
                "From" => "SPEDTE",              // must be your registered DLT Sender ID
                "To" => $mobile,
                "TemplateName" => $templateName, // EXACT approved template name
                "VAR1" => $FName,
                "VAR2" => $otp
            ];

            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
            $response = curl_exec($ch);
            $err = curl_error($ch);
            curl_close($ch);

            if ($err) {
                $infoNote = "2Factor Error: $err (Fallback OTP below)";
                $mode = "mock";
            } else {
                $resp = json_decode($response, true);
                if (isset($resp['Status']) && $resp['Status'] == "Success") {
                    $status = true;
                } else {
                    $infoNote = "2Factor Response Error: " . $response . " (Fallback OTP below)";
                    $mode = "mock";
                }
            }
        }



        if ($mode === "mock") {
            // ✅ Dev fallback: Show OTP on screen
            $infoNote = "Dev Fallback: Your OTP is <b>$otp</b>";
            $status = true;
        }

    } catch (Exception $e) {
        $infoNote = "Exception: " . $e->getMessage() . " (Fallback OTP below)";
        $infoNote .= "<br>Dev Fallback: Your OTP is <b>$otp</b>";
        $status = true;
    }

    return [$status, $infoNote];
}

/*
---------------------------------
 FUTURE ENHANCEMENTS (commented)
---------------------------------

// MSG91 (Scalable Indian OTP API)
// $url = "https://api.msg91.com/api/v5/otp?template_id=YOUR_TEMPLATE&mobile=$mobile&otp=$otp&authkey=YOUR_KEY";

// Twilio (Global API)
// $client = new Twilio\Rest\Client($sid, $token);
// $message = $client->messages->create(
//     "+91$mobile",
//     ["from" => $twilio_number, "body" => "Your OTP is $otp"]
// );
*/
?>