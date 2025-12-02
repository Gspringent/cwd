<?php

/*
	To test new JavaScript validEmail() function.
*/

if (isset($_POST['email']) $email = $_POST['email'];
else email = '';

?>
<!DOCTYPE html>
<html lang="en">

<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



<meta content="text/html; charset=utf-8" http-equiv="Content-Type">
<meta http-equiv="Cache-control" content="no-cache">
<title>Code Test</title>

<script type="text/javascript">
var txt = '';

function verifyEmail(testEmail)
{
	// NOTE: This does NOT verify DNS entry.
	
/*
	MIT License
	
	Copyright (c) 2018 synappio
	
	Permission is hereby granted, free of charge, to any person obtaining a copy
	of this software and associated documentation files (the "Software"), to deal
	in the Software without restriction, including without limitation the rights
	to use, copy, modify, merge, publish, distribute, sublicense, and/or sell
	copies of the Software, and to permit persons to whom the Software is
	furnished to do so, subject to the following conditions:
	
	The above copyright notice and this permission notice shall be included in all
	copies or substantial portions of the Software.
	
	THE SOFTWARE IS PROVIDED "AS IS", WITHOUT WARRANTY OF ANY KIND, EXPRESS OR
	IMPLIED, INCLUDING BUT NOT LIMITED TO THE WARRANTIES OF MERCHANTABILITY,
	FITNESS FOR A PARTICULAR PURPOSE AND NONINFRINGEMENT. IN NO EVENT SHALL THE
	AUTHORS OR COPYRIGHT HOLDERS BE LIABLE FOR ANY CLAIM, DAMAGES OR OTHER
	LIABILITY, WHETHER IN AN ACTION OF CONTRACT, TORT OR OTHERWISE, ARISING FROM,
	OUT OF OR IN CONNECTION WITH THE SOFTWARE OR THE USE OR OTHER DEALINGS IN THE
	SOFTWARE.
*/
	
	if (testEmail == undefined) return "";

	var emailRegEx = 	
/^(([^<>()\[\]\\.,;:\s@"]+(\.[^<>()\[\]\\.,;:\s@"]+)*)|(".+"))@((\[[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}\.[0-9]{1,3}])|(([a-zA-Z\-0-9]+\.)+[a-zA-Z]{2,}))$/;	

	var ln = '';
	var dn = '';
	var dp = '';	
	var dt = '';
	var email = '';
	var at = 0;
	var dot = 0;
	
	// Bad content arrays - add to these lists for repeat offenders
	// If these are changed, be sure to also change validEmail() in adiInclude.php
	var baddoms = [
		"123",				// valid but used as spoof
		"abc",				// valid but used as spoof
		"any",
		"anyemail",
		"anywhere",
		"buyer",
		"buyers",			// valid but used as spoof
		"dummy",
		"email",
		"emails",
		"noemail",
		"noinfo",
		"noone",
		"none",
		"nonegiven",
		"notgiven",
		"noreply",
		"notsure",
		"owner",
		"tbd",				// valid but used as spoof
		"ukn",
		"unknown",
		"xyz"				// valid but used as spoof
	];
	var badlocals = [
		"abc",	
		"anybody",		
		"anyone",	
		"buyer",
		"buyers",
		"dummy",
		"nobody",
		"noemail",
		"noinfo",
		"none",
		"nonegiven",
		"noone",
		"noreply",
		"notgiven",
		"notsure",
		"owner",
		"tbd",				
		"ukn",
		"unknown",
		"xyz"
	];
	
	var ary = testEmail.split(";");
	for (var i=0; i < ary.length; i++) {
		email = trim(ary[i]);
		
		if (email.search(emailRegEx) == -1) {
			return "Invalid email format.";
		}
		
		// Split out local and domain names
		at = email.indexOf("@");
		ln = email.substr(0, at);
		dn = email.substr(at + 1, 128);
		dot = dn.lastIndexOf(".");
		dp = dn.substr(0, dot);
		dt = dn.substr(dot + 1, 128);
		// for multi-part domains
		dot = dp.lastIndexOf(".");
		if (dot > -1) dp = dp.substr(dot + 1, 128);
		
		// elimiate faked domains and local names.
		if (baddoms.includes(dp)) 	return "Fake domain.";
		if (badlocals.includes(ln))	return "Fake local name.";
	
		async function kickboxEmail(email) {
			if (email == "unassigned") {
				txt = 'No email.';
			} else {
			    var response;
			    var jsondata;
			    try {
			    	response = await fetch("https://open.kickbox.com/v1/disposable/" + email);
			    	alert("status: " + response.status); // Should be 200
			    	jsondata = await response.json();
			 		alert("jsondata: " + jsondata); // Should be [object Object]
			    	alert(email + " is disposable? " + jsondata.disposable);
					txt = jsondata.disposable;
/*					
			    	if (jsondata.disposable === true) {
			    	    txt = 'Bad';
			    	} else if (jsondata.disposable === false) {
			    	    txt = "Good";
			    	} else {
			    		txt = "(Unknown)";
			    	}
*/			    	
			    } catch(err) {
			        alert("err: " + err);
			        txt = 'Error';
			//      kbinfo.innerHTML = email + " is not usable (error)";
			    }
			} // end of email not blank
		}
		
		kickboxEmail(email);
		
		alert("Past call.");
		alert(txt);
		if (txt == 'Bad') return 'Temporary email account.';
		if (txt == 'Error') return 'Call error.';
		return txt;
//		return "";
	} // end of foreach
} 


function CheckEmail()
{
	var email = document.getElementById('email').value;
	var r = '';
	r = verifyEmail(email);
	if (r == '') r = "Email is OK.";
	
	alert (r);
}

</script>

</head>
<body>
<div class="container">
<form name="Test3" action="Test3.php" method="post">
<br><input type="text" name="email" id="email" size="60" value="<?php echo $email;?>"
	onchange="CheckEmail()" />
</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
