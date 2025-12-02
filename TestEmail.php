<?php

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require 'D:/wwwroot/composer/vendor/phpmailer/phpmailer/src/Exception.php';
require 'D:/wwwroot/composer/vendor/PHPMailer/phpmailer/src/PHPMailer.php';
require 'D:/wwwroot/composer/vendor/PHPMailer/phpmailer/src/SMTP.php';

//Import PHPMailer classes into the global namespace
//These must be at the top of your script, not inside a function
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

//Load Composer's autoloader
require 'D:/wwwroot/composer/vendor/autoload.php';

//Create an instance; passing `true` enables exceptions
$mail = new PHPMailer(true);


try {
    //Server settings
    $mail->SMTPDebug = SMTP::DEBUG_SERVER;                      //Enable verbose debug output
    $mail->isSMTP();                                            //Send using SMTP
    $mail->Host       = 'smtp.office365.com';                   //Set the SMTP server to send through
    $mail->SMTPAuth   = true;                                   //Enable SMTP authentication
    $mail->Username   = 'support@resaledocpro.com';          	//SMTP username
    $mail->Password   = 'ynfdngtxsvvzzbzk';     				//SMTP password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;         //Enable implicit TLS encryption
    $mail->Port       = 587;                                    //TCP port to connect to; use 587 if you have 
																// set `SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS`

    //Recipients
    $mail->setFrom('support@resaledocpro.com', 'Resale Doc Pro');
    $mail->addAddress('bruce@springthorpe.org', 'Bruce');     	//Add a recipient
//    $mail->addAddress('wcdesign68@gmail.com', 'Glenn');       //Name is optional
    $mail->addReplyTo('support@resaledocpro.com', 'Support');
    $mail->addCC('wcdesign68@gmail.com', 'Glenn');
//    $mail->addBCC('bcc@example.com');

//	Attachments
//    $mail->addAttachment('/var/tmp/file.tar.gz');         //Add attachments
//    $mail->addAttachment('/tmp/image.jpg', 'new.jpg');    //Optional name

    //Content
    $mail->isHTML(true);                                  //Set email format to HTML
    $mail->Subject = 'Test Email';
    $mail->Body    = 'This is the HTML message body <b>in bold!</b>';
    $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';

    $mail->send();
    echo 'Message has been sent';
} catch (Exception $e) {
    echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
}

exit;

try {
    //Server settings
    $mail->SMTPDebug = SMTP::DEBUG_SERVER;                      //Enable verbose debug output
    $mail->isSMTP();                                            //Send using SMTP
    $mail->Host       = 'smtp.office365.com';                   //Set the SMTP server to send through
    $mail->SMTPAuth   = true;                                   //Enable SMTP authentication
    $mail->Username   = 'escrowservices@cwdgroup.com';          //SMTP username
    $mail->Password   = 'gf1$8&]kTJOVphEkMSU>xL8GXK]YrZu)';     //SMTP password
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;         //Enable implicit TLS encryption
    $mail->Port       = 587;                                    //TCP port to connect to; use 587 if you have 
																// set `SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS`

    //Recipients
    $mail->setFrom('support@resaledocpro.com', 'Resale Doc Pro');
    $mail->addAddress('bruce@springthorpe.org', 'Bruce');     	//Add a recipient
//    $mail->addAddress('wcdesign68@gmail.com', 'Glenn');         //Name is optional
    $mail->addReplyTo('support@resaledocpro.com', 'Support');
//    $mail->addCC('bruce@resaledocpro.com');
//    $mail->addBCC('bcc@example.com');

//	Attachments
//    $mail->addAttachment('/var/tmp/file.tar.gz');         //Add attachments
//    $mail->addAttachment('/tmp/image.jpg', 'new.jpg');    //Optional name

    //Content
    $mail->isHTML(true);                                  //Set email format to HTML
    $mail->Subject = 'Test Email';
    $mail->Body    = 'This is the HTML message body <b>in bold!</b>';
    $mail->AltBody = 'This is the body in plain text for non-HTML mail clients';

    $mail->send();
    echo 'Message has been sent';
} catch (Exception $e) {
    echo "Message could not be sent. Mailer Error: {$mail->ErrorInfo}";
}
