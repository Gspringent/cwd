// ... existing PHP code remains the same ...

// Update the HTML/CSS portion:
?>
<!DOCTYPE HTML>
<html lang="en">
<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <meta http-equiv="Refresh" content="300;url=adiLogout.php">
    <meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
    <meta http-equiv="Expires" content="0">
    <meta http-equiv="Cache-control" content="no-cache">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Resale Log In</title>

    <script type="text/javascript" src="adiInclude.js?random=<?php echo rand();?>"></script>
    
    <!-- Add modern CSS framework -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

    <style>
        .login-container {
            max-width: 900px;
            margin: 40px auto;
            padding: 20px;
        }
        
        .login-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
            padding: 30px;
        }

        .form-control:focus {
            box-shadow: 0 0 0 0.2rem rgba(0,123,255,.25);
        }

        .btn-primary {
            background-color: #0056b3;
            border: none;
            padding: 10px 25px;
        }

        .btn-primary:hover {
            background-color: #003d82;
        }

        .divider {
            border-left: 1px solid #dee2e6;
            height: 100%;
        }

        .info-section {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 30px;
        }
    </style>

    <!-- ... existing JavaScript remains the same ... -->
</head>
<body class="bg-light">

<div class="login-container">
    <form name="adiLogin" action="adiLogin.php" method="post">
        <input type="hidden" name="action" id="action" value="<?php echo $action;?>" />
        <input type="hidden" name="via" id="via" value="<?php echo $via;?>" />
        <input type="hidden" name="ord_id" id="ord_id" value="<?php echo $ord_id;?>" />

        <?php PageHeader('Please Log In'); ?>
        
        <?php if ($cam_header > '') { ?>
            <h2 class="text-primary mb-4"><?php echo $cam_header;?></h2>
        <?php } ?>

        <?php if ($err > '') { /* ... error handling ... */ } ?>

        <div class="info-section">
            <h5 class="mb-3">Browser Requirements</h5>
            <ul class="list-unstyled">
                <li>✓ JavaScript enabled</li>
                <li>✓ Cookies allowed</li>
                <li>✓ Pop-ups allowed</li>
            </ul>
            <p class="small mt-2">
                Test your settings at <a href="https://www.whatismybrowser.com/detect" target="_blank">whatismybrowser.com</a>
            </p>
        </div>

        <div class="login-card">
            <div class="row">
                <!-- Login Section -->
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Email Address</label>
                        <input type="email" class="form-control" name="uname" id="uname" 
                               value="<?php echo $uname;?>" onchange="ChangedInput()" />
                    </div>
                    
                    <div class="mb-4">
                        <label class="form-label">Password</label>
                        <input type="password" class="form-control" name="pwd" id="pwd" 
                               value="<?php echo $pwd;?>" onchange="ChangedInput()" />
                    </div>

                    <div class="d-grid gap-2">
                        <button type="button" class="btn btn-primary" name="cmdSubmit" id="cmdSubmit" 
                                onclick="SubmitIt('login')">Log In</button>
                    </div>

                    <div class="mt-4 text-center">
                        <p class="small mb-2">
                            <strong>Forgotten your password?</strong><br>
                            Enter your email address above and 
                            <a href="javascript: SendPwd()">click here</a>
                        </p>
                        
                        <p class="small mb-2">
                            <strong>Account Disabled?</strong><br>
                            Enter your email above, then 
                            <a id="activateLink" href="">click here</a>
                        </p>
                        
                        <p class="small">
                            <a href="javascript: ShowPrivacy()">Privacy Policy</a>
                        </p>
                    </div>
                </div>

                <!-- Payment Section -->
                <div class="col-md-6">
                    <div class="ps-md-4">
                        <h5 class="mb-3">Quick Payment</h5>
                        <p class="text-muted">
                            No registration needed. Simply enter your order number below.
                        </p>
                        
                        <div class="input-group mb-3">
                            <input type="text" class="form-control" name="ord_number" id="ord_number"
                                   placeholder="Order Number" value="<?php echo $ord_number;?>" 
                                   onchange="VerifyOrderNum()" />
                            <button class="btn btn-primary" type="button" name="PayBtn" id="PayBtn" 
                                    onclick="SubmitIt('pay')" disabled>Pay</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- ... existing JavaScript remains the same ... -->

 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>