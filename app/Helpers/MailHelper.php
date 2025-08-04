<?php

namespace App\Helpers;

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

class MailHelper
{
    public static function sendOtpEmail($toEmail, $otp)
    {
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host       = 'smtp.gmail.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'prince.anantkamalstudios@gmail.com';
            $mail->Password   = 'zxpcdodnvptcvuxu';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = 587;

            $mail->setFrom('prince.anantkamalstudios@gmail.com', 'HappyWedz');
            $mail->addAddress($toEmail);

            $mail->isHTML(true);
            $mail->Subject = 'Your OTP Code';
            $mail->Body    = "Your OTP is: <b>{$otp}</b>";

            $mail->send();
            \Log::info("PHPMailer: OTP sent to {$toEmail}");
            return true;

        } catch (Exception $e) {
            \Log::error("PHPMailer Error: " . $mail->ErrorInfo);
            return false;
        }
    }
}
