<?php
// Session is not started until after successful login or just before
// beginning registration.

// uncomment the following when doing maintenance:
// header("Location: maintenance.html");

include_once("adiInclude.php");
include_once("adiIncludeEmails.php");

$maxAttempts= 3;
$autologin   = 0;
$badboys     = "N";
$cam_header = '';
$disabled    = '';
$success     = '';
$err         = '';
$msg         = '';
$publicUser = true;
$publicText = "email address";
$nojs        = false;
$user_relationship    = '';
$user_terms_accepted= '';

$action    = NullPost('action');
$uname     = NullPost('uname');
$qryname   = '';
$pwd       = NullPost('pwd');
$attempts  = NullPost('attempts', 0);
$ord_number = NullPost('ord_number');
$ord_id     = NullPost('ord_id', -1);

// Tells which client was used to link to our site.  This is sent by the forwarding page.
if (isset($_GET['via'])) $via = $_GET['via'];
else $via = NullPost('via', -1);

// To check for invalid $via.
if ($via != 6 && $via != 999) $via = -1;

if ($action == 'register') {
    ini_set('session.gc_maxlifetime', 60 * 60);  // 1 hour
    SessionSet(true, 'adiLogin(register)');
    $_SESSION['sn_via'] = $via;
    session_write_close();
    header("location: adiRegister.php");
    die("Past redirect to registration page.");
}

try {
    $conn = ConnectDB();
}
catch (exception $e) {
    trigger_error("DB connection failed: " . $e);
    die($e);
}

// If Pay button was clicked and ord_id > -1, set session vars and go to adiPaymentTerms
// Note that cookie 'test' is set at end of PHP.
if ($action == 'pay') {
    if (strlen($ord_id) == 0 || $ord_id == -1) {
        $msg = "Please enter an order number.";
    } else {
        if (strlen($ord_number) == 12) {
            $orig_ord = $ord_number;
            $ord_number = '';
        } else {
            $orig_ord = '';
            $ord_number = '';
        }
        $sql = 'SELECT ord_payment_received, ord_cc_last4, ord_status, ord_status_next, '
            .   'ord_payment_method, ord_cancelled_time, ord_number '
            .   'FROM orders WHERE ord_id = ' . $ord_id;
        $qry = mysqli_query($conn, $sql);
        if (!$qry) {
            $msg = "Order number not found.";
        } else {
            $row = mysqli_fetch_assoc($qry);
            $_SESSION['sn_payment_received'] = $row['ord_payment_received'];
            $_SESSION['sn_cc_last4'] = $row['ord_cc_last4'];
            $_SESSION['sn_ord_id'] = $ord_id;
            $_SESSION['sn_ord_number'] = $ord_number;
            $_SESSION['sn_via'] = $via;
            session_write_close();
            header("location: adiPaymentTerms.php");
            die("Past redirect to payment terms page.");
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Page</title>
    <!-- Bootstrap CSS -->
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container">
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header text-center">
                    <h4>Login</h4>
                </div>
                <div class="card-body">
                    <form action="adiLogin.php" method="POST">
                        <div class="form-group">
                            <label for="uname">Username</label>
                            <input type="text" class="form-control" id="uname" name="uname" placeholder="Enter username" required>
                        </div>
                        <div class="form-group">
                            <label for="pwd">Password</label>
                            <input type="password" class="form-control" id="pwd" name="pwd" placeholder="Enter password" required>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Login</button>
                    </form>
                </div>
                <div class="card-footer text-center">
                    <small>Don't have an account? <a href="adiRegister.php">Register here</a></small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS and dependencies -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.0.7/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
