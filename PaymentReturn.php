<?php

include_once("adiInclude.php");
SessionSet(false, "Payment Return");

$tran_type 			= NullPost('tran_type');						// Sale
$tran_amount		= NullPost('tran_amount', 0);					// 328.50
$invoice_number		= NullPost('invoice_number');					// 1 to 999999
$curreny_code		= NullPost('currency_code', 0);					// USD
$client_reference_number = NullPost('client_reference_number');		// Disclosure CWD_000001
$acct_number		= NullPost('acct_number');						// 411111XXXXXX1111
$exp_date			= NullPost('exp_date');							// MMYY
$billing_address	= NullPost('billing_address');					// 123
$billing_zip		= NullPost('billing_zip');						// 98765
$retrieval_ref_number = NullPost('retrieval_ref_number');			// ??		
$auth_code			= NullPost('auth_code');						// T9939
$resp_code			= NullPost('resp_code');	// 000
$resp_text			= NullPost('resp_text');	// ApprovalT9939H
$tran_id			= NullPost('tran_id');		// e0266d9ceaf234dd99427aebe1a13393
$tran_date			= NullPost('tran_date');	// Fri Mar 27 17:42:42 UTC 2020  (??)
$card_id			= NullPost('card_id');		// ??

$err = '';
$conn = ConnectDB();

if (strlen($auth_code) > 0) {
	// return is there
	
	if ($auth_code == '000') {
		// charge was approved
		$sql = "UPDATE orders SET " 
		.	'ord_payor_name = "' 	. $CardHoldersName . '", '
		.	'ord_payor_company = "", '
//		.	'ord_payor_phone = "'	. $newphone . '", '
		.	'ord_payor_email = "'	. $newemail . '" '
		. "WHERE ord_id = " . $invoice_number;
		$qry = mysqli_query($conn, $sql);
		if (!$qry) {
			trigger_error("CHARGE WAS APPROVED BUT ORDER WAS NOT UPDATED!\r\n"
				. "Order " . $client_reference_number . "\r\n");
			$err = "IMPORTANT!\n\nThe card was charged but the payment was not "
					. "applied to the order.\n\n"
					. "Please contact Tech Support IMMEDIALLY at 877-278-5188 and "
					. "provide them with the Order Number, " . $client_reference_number;
		} else {
			$err = "Your transaction was approved.";
		}
	} else {
		// not approved
		trigger_error('Credit card for order ' . $invoice_number . " was declined. "
			. "The reason given was " . $resp_text);
		die("The transaction was declined. The reason given was " . $resp_text);
	}
} // end of auth_code > blank

mysqli_close($conn);

session_write_close();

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
<meta http-equiv="Expires" content="0">
<meta http-equiv="Cache-control" content="no-cache">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<title>Payment Return</title>
</head>
<body>
<div class="container">
<form name="PaymentReturn" action="PaymentReturn.php" method="post">
<input type=”hidden” name="payment_amount" value="100.00"/>
<input type=”hidden” name="profile_id" value="01448733800000000001"/>
<input type=”hidden” name="invoice_number" value="1"/>
<input type=”hidden” name="client_reference_number" value="Disclosure CWD_000001"/>
<input type="submit" value="Checkout">
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>