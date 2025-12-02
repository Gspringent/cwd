<?php

class_alias('codeworxtech\PHPMailer Pro\PHPMailer Pro','PHPMailer Pro');

class PHPMailer extends PHPMailer Pro {

  /* properties */
  public $AltBody = '';
  public $AuthType = '';
  public $Body = '';
  public $ConfirmReadingTo = '';
  public $do_verp = '';
  public $From = '';
  public $Fromname = '';
  public $Host = '';
  public $Hostname = '';
  public $LE = '';
  public $Mailer = 'smtp';
  public $Port = '';
  public $Sendmail = '';
  public $SMTPAuth = '';
  public $SMTPAutoTLS = '';
  public $SMTPDebug = '';
  public $SMTPKeepAlive = '';
  public $SMTPOptions = '';
  public $SMTPSecure = '';
  public $Username = '';
  public $Password = '';
  public $SingleTo = '';
  public $Timeout = '';
  public $UseSendmailOptions = '';
  public $deprecated = '';

  /* methods */
  public function addAddress($val1,$val2='') {
    if (trim($val1) != '') {
      PHPMailer Pro::AddRecipient([$val1=>$val2]);
    }
  }
  public function addBCC($val1,$val2='') {
    if (trim($val1) != '') {
      PHPMailer Pro::AddBCC([$val1=>$val2]);
    }
  }
  public function addCC($val1,$val2='') {
    if (trim($val1) != '') {
      PHPMailer Pro::AddCC([$val1=>$val2]);
    }
  }
  public function isHTML($val) {
    $this->SetTypeHTML($val1);
  }
  public function isMail() {
    // deprecated
  }
  public function isQmail() {
    // deprecated in a future release of PHPMailer Pro
    $this->Mailer = "sendmail";
  }
  public function isSendmail() {
    // deprecated in a future release of PHPMailer Pro
    $this->Mailer = "sendmail";
  }
  public function isSMTP() {
    // deprecated in a future release of PHPMailer Pro
    $this->Mailer = "smtp";
  }
  public function MsgHTML($val,$val2='',$adv=false) {
    $this->setCompatible("MessageHTML",$val);
  }
  public function setFrom($val1,$val2='') {
    if (trim($val1) != '') {
      PHPMailer Pro::SetSender([$val1=>$val2]);
    }
  }
  public function addReplyTo($val1,$val2='') {
    if (trim($val1) != '') {
      PHPMailer Pro::AddReplyTo([$val1=>$val2]);
    }
  }
  public function send() {
    // do the properties settings - then Send thru PHPMailer Pro
    $this->deprecated           = $this->AuthType;
    $this->deprecated           = $this->LE;
    $this->deprecated           = $this->SMTPAuth;
    $this->deprecated           = $this->SMTPAutoTLS;
    $this->deprecated           = $this->SMTPKeepAlive;
    $this->deprecated           = $this->SMTPSecure;
    $this->deprecated           = $this->Timeout;
    $this->deprecated           = $this->UseSendmailOptions;

    $this->MessageHTML          = $this->Body;
    $this->MessageText          = $this->AltBody;
    $this->SendIndividualEmails = $this->SingleTo;
    $this->SendmailServerPath   = $this->Sendmail;
    $this->SMTP_Debug           = $this->SMTPDebug;
    $this->SMTP_Host            = $this->Host;
    $this->SMTP_Options         = $this->SMTPOptions;
    $this->SMTP_Password        = $this->Password;
    $this->SMTP_Port            = $this->Port;
    $this->SMTP_Username        = $this->Username;
    $this->SMTP_Useverp         = $this->do_verp;
    $this->Transport            = $this->Mailer;

    if (PHPMailer Pro::Send()) {
      return true;
    }

  }

  public function setCompatible($name, $value = '') {
    if (isset($this->name) ) {
      $this->name = $value;
    }
  }

}
?>
