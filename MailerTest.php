<?php 
require_once "D:/wwwroot/phpmyadmin/vendor/autoload.php"; 
$mail = new PHPMailer; 
$mail->From = "escrowservices@cwdgroup.com"; 
$mail->FromName = "CWD Escrow Services"; 
$mail->addAddress("bruce@springthorpe.org", "Bruce Springthorpe"); 
//Provide file path and name of the attachments 
//$mail->addAttachment("file.txt", "File.txt");    
//$mail->addAttachment("images/profile.png"); //Filename is optional 
$mail->isHTML(true); 
$mail->Subject = "Test Email"; 
$mail->Body = "<i>Mail body in HTML</i>"; 
$mail->AltBody = "This is the plain text version of the email content"; 
if(!$mail->send()) 
{ 
echo "Mailer Error: " . $mail->ErrorInfo;
} 
else 
{ 
echo "Message has been sent successfully"; 
}