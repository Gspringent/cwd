// JavaScript Document

/*
	2022-12-15
		Added "email@gmail.com" & "emails@gmail.com" to known bads list in verifyEmail().
	2022-11-09
		Dropped test for all-numeric domain name in verifyEmail().
	2022-07-22
		Droped test for all-numeric local name in verifyEmail().
	2021-09-28
		Coding error in verifyEmail(). Had single "=" vs. "==" in Fidelity's special trap.
	2021-09-13
		Added "fake" and "faked" to bad domains list.
	2021-08-31
		Function parseInt() only looks at first character, not whole string. This was causing
		  emails to be rejected when local name just began with a number. Changed to scan 
		  through each character.
	2021-08-05
		Added "n/a" to faked local names.
	2021-08-01
		Due to complaint from Fidelity, removed fidelitylv@yahoo.com from known bad.
		We need to program to accept it UNLESS it is for buyer. (That has been done.)
	2021-07-26
		Added fidelitlv@yahoo.com & fidelitylv@yahoo.com to known bad emails.
	2021-06-01
		Added condoprojectsolutions@covius.com to known bad emails.
	2021-05-31
		Fixed extra space in verifyPhone.
	2021-05-28
		Added "cwtitle.com" to ".com vs .net" test.
	2021-05-11
		Allow for non-North American phone numbers. These are identified by leading 0 followed
			by +, -, or space, or by + being found within first 6 characters.
		Verify first digit of area code not being 0 or 1.
		Verify 2nd digit of area code not being 9.
		Verify first digit of exchange ("central office") not being 0 or 1._
		Added block of phone numbers with 555-1212 (directory assistance).
	2021-04-30
		Dropped test for numeric first character of email address.
	2021-04-13
		Added hoademands1@yahoo.com to know bad emails.
	2021-04-06
		Added teamamd@wfgnationaltitle.com to known bad emails. (Was changed to plain "amd".)
	2021-03-22
		Added lexie@lakeunionescrow.com to known bad emails in verifyEmail().
	2021-03-03
		Allow for Fifth Third Bank domain of "53.com".
	2021-02-26
		Added array of known-bad emails to verifyEmail(). This array is for emails
		  that are formatted correctly but known to be bad. If included, that email
		  is rejected. Currently only contains one entry, hoademands@yahoo.com.
	2021-01-23
		Added logic to verifyEmail() to trap for all-numeric local or domain names.
	2020-12-08
		Added new function FetchControlValues(). It returns a JavaScript array
		  containing the field name as index and the value.
	2020-11-18
		Added test for att.com and comcast.com to verifyEmail().
	2020-01-20
		Added function SendEmail().
	2019-10-18
		Added "unkwn" to both bad lists in verifyEmail().
	2019-10-10
		Added "idk" to both bad emails list in verifyEmail().
	2019-09-26
		Added more bads to verifyEmail().
	2019-09-22
		Final revisions to verifyEmail(). Includes breaking apart both local name
		  and domain by dots, and testing each part.
	2019-09-17
		Added "no" as either domain or local part to rejections in verifyEmail().
	2019-09-14
		MIT call is not going to work for us. Plus, it's unreliable. Removed that logic 
		  from verifyEmail().
		NOTE: This will require going back to old domains table and using PHP to run that 
		  test as part of data validation.
	2019-09-06
		In verifyEmail(), added "abc", "123", and "tbd" to invalid local/domain tests.
		That function now returns blank (if email is good) or reason for being bad 
		  instead of true/false.
		Added verification that domain was not temp account by using GetHub/MIT
		  real-time lookup. This is triggered by "true" as a second param.
	2018-03-17
		Return true or false for SelectItemAdd().  True if new item was
		 added, false if already there and not replaced.
		Added 4th param to SelectItemAdd(). If true, and item already 
		 exists in list, it is deleted and replaced. Note that test
		 is done on both value and text.  If either matches, both value
		 and text are replaced with new values.
	2018-02-19
		Removed block for "info@" from verifyEmail().
	2017-10-06
		Added "info" & "@noreply.com" to bad list in verifyEmail().
	2017-09-28
		Added function Today. Should date in Mmm dd, yyyy format but, when
		 called, results in "undefined" error. Code runs fine when part of 
		 a function on a page.
			
		function Today()
		{
			// returns today's date formatted Mmm dd, yyyy
			tday = new Date();
			td = tday.toDateString();	// removes the time part
			ary = td.split(" ");
			txt = ary[1] + " " + ary[2] + ", " + ary[3];
			return txt;	
		}

	2017-08-21
		Removed functions AddSID() and GoToPage(). No longer needed.
	2017-08-04
		Removed function AddSessionParam(). No longer required.
	2017-07-29
		Added new function GoToPage(). If no SID is present in link, it adds it.
	2016-09-01
		Added further invalid tests for verifyEmail().
		Corrected bug in that return that was not catching invalids.
	2016-03-24
		Added tests for "none.com", "unknown.com" and "nonegiven.com" to verifyEmail().
	2016-03-17
		Added function NumTest(). Returns true if input is number, false if not.
	2016-02-19
		Fixed bug in VerifyDate().
		Changed VerifyDate() to use passed value instead of control, to return 
		"Date cannot be in the future." and "Date cannot be in the past."
		instead of "Future Date" and "Past Date". 
		If date won't validate it returns "Invalid".
	2016-02-12
		Removed email block for CoreLogic.
	2015-12-19
		Added function AddSessionParam.
	2015-11-06
		Edited all functions to gracefully handle undefined parameter.
	2015-08-18
		Added function GetRegDelDate() [from adiNewOrder3]
	2015-06-07
		Reworked number parsing and formatting functions:
		NumFloat, NumInt, NumFormat, NumRound
		Added function NumPrep. It removes any alpha characters and returns a float.
		Removed function FormatNumber.  (No longer called anywhere, and NumFloat is better.)
		
*/

var ctlChanged = false;

if (typeof window.event != 'undefined') // IE
  document.onkeydown = function() // IE
    {
    var kc	=	event.keyCode;
    var t	=	event.srcElement.type;
	var ro	=	event.srcElement.readonly;
	var n	=	event.srcElement.name;
	
	// let tabs through no matter what.
	if (kc == 9) return true;
	
	// let all characters through for password fields.
	if (t == 'password') return true;
	
	// enter
	if (kc == 13) {
		if (t == 'button' || t == 'submit' || t == 'textarea' || n == "searchFor") {
			// allow enter for search and password, textarea or button.
			return true;
		} else {
			// convert enter to tab
			event.keyCode = 9;
			return true;
		}
	}
	
	// don't allow backspace on read-only fields
	if (kc == 8 && ro === true) event.keyCode = 0;
	
	return true;
	} // end of function
	
else

  document.onkeypress = function(e)  // FireFox/Others 
    {
    var t	=	e.target.type;
	var ro	=	e.target.readonly;
    var kc	=	e.keyCode;
	var nm	=	e.target.name;
	
	// let all keys for passwords and searchFor through.
	if (t == 'password' || nm == "searchFor") {
		return true;
	}
	
	// always let tabs go through.
	if (kc == 9) {
		return true;
	}
	
	// backspaces not allowed for read-only
	if (kc == 8 && ro === true) {
		return false;
	}
	
	// enter key
	if (kc == 13) {
		if (t == 'button' || t == 'submit' || t == 'textarea') {
			// allow enter for search and password, textarea or button.
			return true;
			
		} else if (t == 'text') {
			if (nm == "uname") {
				e.target.ownerDocument.getElementById('pwd').focus();
				return false;
			} else {
				return false;
			}
		}
	}
    return true;
}

function Blank(val)
{
	if (val == undefined) return "";
	else return val;
}

function ChecksValueGet(ctl)
{
	if (ctl == undefined) {
		alert("ChecksValueGet: undefined control.");
		return '';
	}
	var txt = '';
	if (ctl.length == undefined) {
		return ctl.value;
	} else {
		for (var i=0; i<ctl.length; i++) {
			if (ctl[i].checked == true) {
				txt = txt + "|" + ctl[i].value;
			}
		}
	}
	return txt;
}

function ChecksValueSave(ctl, fld)
{
	if (ctl == undefined) {
		alert("ChecksValueSave: undefined control.");
		return;
	}
	var txt = '';
	if (ctl.length == undefined) {
		txt = ctl.value;
	} else {
		for (var i=0; i<ctl.length; i++) {
			if (ctl[i].checked == true) {
				txt = txt + "|" + ctl[i].value;
			}
		}
		if (txt > '') txt = txt.substring(1);
	}
	fld.value = txt;
}

function DisableAll(ctl, dfltvalue, dfltenabled)	// For Radio or Checkbox
{
	if (ctl == undefined) {
		alert("DisableAll: undefined control.");
		return;
	}
	if (!(dfltvalue > '')) dfltvalue = "";
	if (!(dfltenabled > '')) dfltenabled = "N";
	
	if (ctl.length == undefined) {
		ctl.disabled = true;
	} else {
		for (i=0; i < ctl.length; i++) {
			// if default value is provided, check that item.
			if (dfltvalue > '') {
				if (ctl[i].value == dfltvalue) {
					if (ctl[i].checked === false) {
						ctl[i].checked = true;
						ctlChanged = true;
					}
					// If requested, enable that default.
					if (dfltenabled == 'Y')	ctl[i].disabled = false;
					else ctl[i].disabled = true;
				} else {
					// This is not the requested default.  Uncheck and disable.
					if (ctl[i].checked === true) {
						ctl[i].checked = false;
						ctlChanged = true;
					}
					ctl[i].disabled = true;
				}
			} else {
				// No default was provided.  Disable all options.
				ctl[i].disabled = true;
			}
		}
	}
}

function DisableAllControls(frm)					// For entire form.
{
	if (frm == undefined) {
		alert("DisableAllControls: form not defined.");
		return;
	}
	
	var elem = frm.elements;
	for(var i = 0; i < elem.length; i++) {
		
		if (elem[i].type == "checkbox" || elem[i].type == "radio") {
			if (elem[i].length == undefined) {
				elem[i].disabled = true;
			} else {
				var ctl = frm[elem[i].name];
				for (x = 0; x < ctl.length; x++) {
					ctl[x].disabled = true;
				}
			}
		} else {
			if (elem[i].type == "text" || elem[i].type == "select-one" || elem[i].type == "textarea") {
				elem[i].disabled = true;
			}
		}
	} 
}

function DisableOne(ctl, valtodisable)
{
	if (ctl == undefined) {
		alert("DisableOne: undefined control.");
		return;
	}
	if (ctl.length == undefined) {
		ctl.disabled = true;
	} else {
		for (i=0; i < ctl.length; i++) {
			if (ctl[i].value == valtodisable) {
				ctl[i].disabled = true;
			}
		}
	}
}

function SendEmail()
{
/*
  window.showModalDialog() has been deprecated.
	var txt = '';
	var type = "<?php echo $type;?>";
	var id = "<?php echo $id;?>";
	var reason = "<?php echo urlencode($reason);?>";
	var addrs = "<?php echo urlencode($addrs);?>";
	var voided = "<?php echo $voided;?>";
	
	if (type == '') {
		txt = "No email type provided.";
	} else {
		id = parseInt(id);
		if (isNaN(id) || id < 1) txt = 'Invalid record ID provided for email.';
	}
	if (txt > '') return txt;
	
	var params = '?type=' + type + '&id=' + id;
	if (reason > '') params = params + '&reason=' + reason;
	if (addrs > '')  params = params + '&addrs=' + addrs;
	if (voided > '') params = params + '&voided=' + voided;
	
	// Note that specs are structured like CSS styles, not like as done in window.open().
	var specs = "dialogHeight:250;dialogWidth:500;dialogCenter:yes;resizeable:no;scroll:no";
	
	var url = "adiEmailDialog.php" + params;
	rtn = showModalDialog(url, 'EmailDialog', specs, false);
	if (rtn) return rtn;
	return "Email was aborted by user.";
*/
	return "Deprecated function.";
}

function EnableAll(ctl, dsblvalue, dfltvalue)
{
	if (ctl == undefined) {
		alert("EnableAll: undefined control.");
		return;
	}
	if (!(dfltvalue > '')) dfltvalue = "none";
	
	if (ctl.length == undefined) {
		ctl.disabled = false;
	} else {
		for (i=0; i < ctl.length; i++) {
			// this allows it to be changed
			ctl[i].disabled = false;

			// if the value to be disabled is checked, uncheck it.
			if (ctl[i].value == dsblvalue && ctl[i].checked === true) {
				ctl[i].checked = false;
				ctlChanged = true;
				
			} else if (dfltvalue == 'none') {
				// don't set a default or further change the setting.
			
			} else if (ctl[i].value == dfltvalue && ctl[i].checked === false) {
				ctl[i].checked = true;
				ctlChanged = true;
			}
			
			if (ctl[i].value == dsblvalue) ctl[i].disabled = true;
		}
	}
}

function EnableAllControls(frm)
{

	var elem = frm.elements;
	for (var i = 0; i < elem.length; i++)
	{
		if (elem[i].type == "checkbox" || elem[i].type == "radio") {
			if (elem[i].length == undefined) {
				elem[i].disabled = false;
			} else {
				var ctl = frm[elem[i].name];
				for (x = 0; x < ctl.length; x++) {
					ctl[x].disabled = false;
				}
			}
		} else if (elem[i].type == "text" || elem[i].type == "select-one" || 
				   elem[i].type == "textarea") {
			elem[i].disabled = false;
		}
	} 
}

function FetchControlValues(frm, exclude)
{
	// returns an array input field names and their current values on the passed form.
	// for checkboxes of same name, if values are provided the values of the checked items (only)
	//	are recorded as a comma-delimited array of the values. If no values are provided, the 
	//	comma-delimited array contains the index and either Y or N, if checked or not.
	//	Example: 0:Y,1:N,2:N  Note that it could be mixed: 0:Y,"This checkbox's value",2:N
	
	if (frm == undefined) {
		alert("FetchControlValues: Form is undefined.");
		return '';
	}
	
	if (exclude == undefined) exclude = new Array();
	
	var elem = frm.elements;
	var vals = [];
	var last = '';
	
	for(i = 0; i < elem.length; i++) {
		
		if (elem[i].id == undefined) {
			if (elem[i].name == undefined) {
				return "No ID for element of type" + elem[i].type + ".";
			} else {
				elem[i].id = elem[i].name;
			}
		}
		if (exclude.includes(elem[i].id)) {
			// skip this one
			 
		} else if (elem[i].type == "text" || elem[i].type == "textarea" || elem[i].type == "select-one") {
			var dis = elem[i].disabled;
			elem[i].disabled = false;
			vals[elem[i].id] = elem[i].value;
			elem[i].disabled = dis;

		} else if (elem[i].type == "radio") {
		
			if (elem[i].name == undefined) elem[i].name = elem[i].id;
			
			if (elem[i].name == last) {
				// don't reprocess
			} else {
				vals[elem[i].id] = '';
				var radios = frm.elements[elem[i].name];
				for(var y = 0; y < radios.length; y++) {
				if(radios[y].checked) {
						vals[elem[i].id] = radios[y].value;
						break;
					}
				}
			}
			last = elem[i].name;
			
		} else if (elem[i].type == "checkbox") {
		
			if (elem[i].name == undefined) elem[i].name = elem[i].id;
			
			if (elem[i].name == last) {
				// don't reprocess
			} else {
				var str = '';
				var ckboxes = frm.elements[elem[i].name];
				if (ckboxes.length == undefined) {
					// there's only one checkbox
					if (elem[i].value == undefined || elem[i].value == "on") {
						// there's no 'value="xxx"' in the <input> tag.
						if (elem[i].checked) vals[elem[i].id] = 'Y';
						else vals[elem[i].id] = 'N';
					} else {
						if (elem[i].checked) vals[elem[i].id] = elem[i].value;
						else vals[elem[i].id] = '';
					}	
				} else {	
					for(var y = 0; y < ckboxes.length; y++) {
						if (ckboxes[y].value == undefined || ckboxes[y].value == "on") {
							// there's no 'value="xxx"' in the <input> tag.
							if(ckboxes[y].checked) {
								str = str + ',' + y + ':Y';
							} else {
								str = str + ',' + y + ':N';
							}
						} else {
							if(ckboxes[y].checked) {
								str = str + ',"' + ckboxes[y].value + '"';
							}
						}
					}
					vals[elem[i].id] = str.substring(1);
				}
			}
			last = elem[i].name;
			
		} else {
			// not a control we're looking for
		} // end of element types test
	} // end of load for
	
	return vals;
}


function FormatZip(zip, ctry)
{
	if (zip == undefined) return '';
	if (ctry == undefined) ctry = 0;
	
	zip = zip.toUpperCase();
	if (ctry == 840 || ctry == 124) {
		zip = zip.replace(" ", "");
		zip = zip.replace("-", "");
		if (ctry == 840) {
			if (zip.length == 5) {
				return zip;
			} else {
				zip = zip.substr(0,5) + "-" + zip.substr(5,4); 
				return zip;
			}
		} else {
			zip = zip.substr(0,3) + " " + zip.substr(3,3);
			return zip;
		}
	} else return zip;
}

function GetRegDelDate(txt)
{
	// returns outside regular delivery date
	if (txt == undefined) return '';
	if (!(txt > '')) return '';
	
	var num1 = 0;
	var num2 = 0;
	var c = '';
	for (x=0; x < txt.length; x++) {
		c = txt.substr(x,1);
		if (c >= "0" && c <= "9") {
			// see if 2 digits
			d = txt.substr(x+1, 1);
			if (d >= "0" && d <= "9") {
				// it's 2 digits
				if (num1 > "0") {
					num2 = c + "" + d;
					break;
				} else {
					num1 = c + "" + d;
				}
				x++;
			} else {
				if (num1 > "0") {
					num2 = c;
					break;
				} else {
					num1 = c;
				}
			}
		}
	}
	num1 = parseInt('' + num1);
	num2 = parseInt('' + num2);
	if (num1 > num2) num = num1;
	else num = num2;
	
	dte = new Date();
	dte.setHours(0,0,0,0);

	// see if it's hours, not days.
	if (txt.indexOf("hours") > -1 && num >= 24) {
		num = Math.round(num / 24);
	}
	
	var cnt = 0;
	while (num > 0 && cnt < 15) {
		cnt ++;
		dte.setDate(dte.getDate() + 1);
		if (dte.getDay() > 1) num = num - 1;
	}	
	return dte;
}

function HighlightBlankControls(frm, color)
{
	if (frm == undefined) {
		alert("HighlightBlankControls: Form is undefined.");
		return;
	}
	
	if (color == undefined) color = "yellow";
	
	var elem = frm.elements;
	for(var i = 0; i < elem.length; i++) {
		
		if (!(elem[i].readOnly == undefined) && elem[i].readOnly) {
				// do nothing
			
		} else if (elem[i].disabled) {
			// control is disabled.
			if (elem[i].type == "text" || elem[i].type == "textarea" || elem[i].type == "select-one") {
				elem[i].style.backgroundColor = "white";
			}
			
		} else {
		
			if (elem[i].type == "radio" || elem[i].type == "checkbox") {
				// skip over - background can only be changed using complicated CSS
/*
				var nam = elem[i].name;
				var cked = false;
				var radiobuttons = document.getElementsByName(nam);
				for (y = 0; y < radiobuttons.length; y++) {
					if (radiobuttons[y].checked) cked = true;
				}
				
				for (y = 0; y < radiobuttons.length; y++) {
					if (cked) {
						radiobuttons[y].style.backgroundColor = "white";
					} else {
						radiobuttons[y].style.backgroundColor = color;
					}
				}
				i = i + radiobuttons.length - 1;
*/				
			} else if (elem[i].type == "text" || elem[i].type == "textarea") {
				if (!(elem[i].name == "verytop")) {
					elem[i].style.backgroundColor = "white";
					if (elem[i].value.length == 0) {
						elem[i].style.backgroundColor = color;
					}
				}
			
			} else if (elem[i].type == "select-one") {
				if (elem[i].value.length == 0) { 
					elem[i].style.backgroundColor = color;
//					alert(elem[i].name + " has zero length");				
				} else {
					var selectedIdx = elem[i].selectedIndex;
					var tst = elem[i].options[selectedIdx].innerHTML;
					if (tst == "" || tst == "(Select)" || tst == "Select" || tst == "(select)" || tst == "-" ||
						tst == "--" || tst == "---" || tst == "----" || tst == "-----" || tst == "??") {
						elem[i].style.backgroundColor = color;
//						alert(elem[i].name + " failed validity test.");				
					} else {
						elem[i].style.backgroundColor = "white";
//						alert(elem[i].name + " passed validity test.");				
					}
				}
			} // end of is select-one
		} // end of not readonly or disabled
	} // end of for
}

function IsChecked(ctl, vlu)
{
	if (ctl == undefined) {
		alert("IsChecked: undefined control.");
		return false;
	}
	for (i=0; i < ctl.length; i++) {
		if (ctl[i].value == vlu) {
			if (ctl[i].checked == true) return true;
			else return false;
		}
	}
	return false;
}
		
function IsNumeric(n)
{
	if (n == undefined) return false;
	return !isNaN(parseFloat(n)) && isFinite(n); 	
}

// Removes leading whitespaces
function LTrim( value ) {

	if (value == undefined) return '';	
	var re = /\s*((\S+\s*)*)/;
	return value.replace(re, "$1");
	
}

function NumDollars(num, test)
{
	if (num == undefined) 	num = 0;
	if (test == undefined)	test = '';
	if (test > '') {
		alert("NumDollars: Value passed contained commas not enclosed in quotes.");
		return "$0.00";
	}
	return "$" + NumFormat(num);
}

function NumFloat(num1, num2, num3, num4, num5)
{
	// Returns float value of passed data.  
	// Multiple parameters are in case input is formatted with commas but not enclosed in quotes.
	
	var num = '';
	if (num1 == undefined) num = "0";
	else if (num2 == undefined) num = '' + num1;
	else if (num3 == undefined) num = '' + num1 + '' + num2;
	else if (num4 == undefined) num = '' + num1 + '' + num2 + '' + num3;
	else if (num5 == undefined) num = '' + num1 + '' + num2 + '' + num3 + '' + num4;
	else num = '' + num1 + '' + num2 + '' + num3 + '' + num4 + '' + num5;
		
	num = NumPrep(num);
	if (isNaN(parseFloat(num))) return 0;
	return parseFloat(num);
}
	
function NumInt(num1, num2, num3, num4, num5)
{
	// Returns integer value of passed data.
	// Multiple parameters are in case input is formatted with commas but not enclosed in quotes.
	
	var num = '';
	if (num1 == undefined) num = "0";
	else if (num2 == undefined) num = '' + num1;
	else if (num3 == undefined) num = '' + num1 + '' + num2;
	else if (num4 == undefined) num = '' + num1 + '' + num2 + '' + num3;
	else if (num5 == undefined) num = '' + num1 + '' + num2 + '' + num3 + '' + num4;
	else num = '' + num1 + '' + num2 + '' + num3 + '' + num4 + '' + num5;

	num = NumPrep('' + num);
	return parseInt('' + num);
}
		
function NumFormat(num, decm, test) 
{   
	// Formats a number with thousands commas and to specified decimal places.
	// NO rounding is done.  Any digits right of decm decimal place are truncated.
	
	// IF num CONTAINS COMMAS AND IS NOT ENCLOSED IN QUOTES THE RETURN WILL BE INVALID.
	// Always call this fuction with either NumFloat or NumInt on the data, e.g. 
	//	x = NumFormat(NumFloat(value));
	
	if (num == undefined) {
		num = "0";
		decm = 2;
	} else if (decm == undefined) {
		 decm = 2;
	} else if (test == undefined) {
		test = '';
	}
	
	if (test > '') {
		alert("NumFormat: Value passed contained commas not enclosed in quotes.");
		return 0;
	}
	
	num = '' + NumPrep('' + num);
	
	// Save negative value
	if (num.substr(0,1) == "-") {
		var neg = "-";
		num = num.substr(1);
	} else {
		var neg = "";
	}
	
	// split into left and right.
	var dec = num.indexOf(".");
	if (dec == -1) {
		lft = num;
		rgt = "";
	} else {
		lft = num.substr(0, dec);
		rgt = num.substr(dec + 1);
	}
	
	// Add commas to left side.
	var x1 = lft;		// force it to be a string
	var rgx = /(\d+)(\d{3})/;
	while (rgx.test(x1)) {
		x1 = x1.replace(rgx, '$1' + ',' + '$2');
	}
	lft = x1;
	
	// Set number of decimal points.
	if (decm == 0) rgt = "";
	else if (rgt.length > decm) rgt = rgt.substr(0, decm);
	else {
		while (rgt.length < decm) { rgt += "0"; }
	}
	
	// Put it back together.
	num = neg + lft;
	if (decm > 0) num += "." + rgt;
	return num;
	
}

function NumPrep(num)
{
	// returns a validated float number for inp, or zero if it won't convert.
	
	if (num == undefined) return 0;
	numorig = num;
	
	// Convert to string.
	num = '' + num;
	
	// Clean the string of valid non-numeric characters.
	while (num.indexOf('$') > -1) { num = num.replace('$', ''); }
	while (num.indexOf(',') > -1) { num = num.replace(',', ''); }
	while (num.indexOf(' ') > -1) { num = num.replace(' ', ''); }
	while (num.indexOf('%') > -1) { num = num.replace('%', ''); }
	while (num.indexOf('+') > -1) { num = num.replace('+', ''); }
	if (num == '') return 0;
	
	neg = false;
	
	// Test for parens, replacing with minus sign.
	if (num.indexOf("(") > -1 || num.indexOf(")") > -1 || num.indexOf("-") > -1) {
		neg = true;
		while (num.indexOf('(') > -1) { num = num.replace('(', ''); }
		while (num.indexOf(')') > -1) { num = num.replace(')', ''); }
		while (num.indexOf('-') > -1) { num = num.replace('-', ''); }
	}
	
	// Validate characters. Only 0-9, period and minus are allowed.
	for (var x=1; x < num.length; x++) {
		var y = x-1;
		var c = num.substr(y,1);
		if (c == "-" || c == ".") {
			// OK
		} else if (!(c < "0") && !(c > "9")) {
			// OK
		} else {
			alert("'" + numorig + "' is not a valid number.");
			return 0;
		}
	}
	
	if (neg) num = "-" + num;
	if (isNaN(parseFloat(num))) {
		alert("Could not convert '" + numorig + "' to a number.");
		return 0;
	} else {
		return parseFloat(num);
	} 
}

function NumRound(inp, dcmls, test)
{
	// Rounds inp to dcmls decimal places.
	
	if (inp == undefined) 	inp = 0;
	if (dcmls == undefined) dcmls = 0;
	if (test == undefined)	test = '';
	
	if (test > '') {
		alert("NumRound: Value passed contained commas not enclosed in quotes.");
		return 0;
	}
	
	var num = '' + NumPrep(inp);
	
	// Set flag for negative number.  Remove sign if there.
	if ( num.substr(0,1) == "-" ) {
		var neg = "-";
		num = num.substr(1);
	} else {
		var neg = "";
	}
	
	// split into 2 numbers, left and right of decimal.
	var nLeft 	= 0;
	var nRight 	= 0;
	var sLeft 	= '';
	var sRight 	= '';
	
	dec = num.indexOf(".");
	if (dec == -1) {						// no decimal
		nLeft = parseInt(num);
	} else if (dec == 0) {					// in first position
		num = num.substr(1);
		nRight = parseInt(num);
	} else if (dec == (num.length - 1)) {	// in last position
		num = num.replace(".", "");
		nLeft = parseInt(num);
	} else {								// somewhere in between
		nLeft = parseInt(num.substr(0, dec));
		nRight = parseInt(num.substr(dec + 1));
	}
	
	// Round right of decimal first, then do left.
	if (dcmls < 1) {
		nRight = Math.round(parseFloat('0.' + nRight));
		nLeft = nLeft + nRight;
		// sRight is left blank.
		if (dcmls == 0) {
			sLeft = '' + nLeft;
		} else {
			dcmls = dcmls * -1;
			nLeft = nLeft / Math.pow(10, dcmls);
			nLeft = Math.round(nLeft);
			nLeft = nLeft * Math.pow(10, dcmls);
			sLeft = '' + nLeft;
		}
	} else {
		sRight = '' + nRight;
		while(sRight.length < dcmls) {
			sRight = sRight + "0";
		}
		var len = sRight.length;
		var fact = Math.pow(10, len - dcmls);
		nRight = nRight / fact;
		nRight = Math.round(nRight);
		sRight = "." + nRight;
		sLeft = '' + nLeft;
	}
	// Combine and create numeric output.
	return parseFloat(neg + sLeft + sRight);
}

function NumTest(num)
{
	// returns true if input is a number, false if not.
	
	if (num == undefined) return false;
	
	// Convert to string.
	num = '' + num;
	
	// Clean the string of valid number-related, non-numeric characters.
	while (num.indexOf('$') > -1) { num = num.replace('$', ''); }
	while (num.indexOf('.') > -1) { num = num.replace('.', ''); }
	while (num.indexOf(',') > -1) { num = num.replace(',', ''); }
	while (num.indexOf(' ') > -1) { num = num.replace(' ', ''); }
	while (num.indexOf('%') > -1) { num = num.replace('%', ''); }
	while (num.indexOf('+') > -1) { num = num.replace('+', ''); }
	while (num.indexOf('-') > -1) { num = num.replace('-', ''); }
	while (num.indexOf('(') > -1) { num = num.replace('(', ''); }
	while (num.indexOf(')') > -1) { num = num.replace(')', ''); }
	if (num == '') return false;
		
	// Validate characters. Only 0-9, period and minus are allowed.
	for (var x=1; x < num.length; x++) {
		var y = x-1;
		var c = num.substr(y,1);
		if (!(c < "0") && !(c > "9")) {
			// OK
		} else {
			return false;
		}
	}
	return true;
}

function OptionSet(ctl, vlu, msg)
{
	if (ctl == undefined) {
		alert("Function OptionSet: ctl value is undefined.");
		return;
	}
	if (ctl.length == undefined) {
		ctl.value = vlu;
		return;
	}
	
	// checks the option passed and unchecks all others.
	for (var i=0; i < ctl.length; i++) {
		if (ctl[i].value == vlu) {
			if (ctl[i].checked === false) {
				ctl[i].checked = true;
				ctlChanged = true;
				if (msg == "Y") alert(ctl.name + " changed to " + vlu);
			}
		} else {
			if (ctl[i].checked === true) {
				ctl[i].checked = false;
				ctlChanged = true;
				if (msg == "Y") alert(ctl.name + " was " + vlu);
			}
		}
	}
}


function OptionsLoad(ctl, optStr, optDef)
{

// optStr is a comma-separated string that becomes optAry.  Array elements can contain a bar to separate
//	value from text.  First element is the value, second is the text.
// If no bar, entire string element is used for both value and text.
	
	if (ctl == undefined) {
		alert("Function OptionsLoad: ctl is undefined.");
		return;
	}
	if (ctl.length == undefined) {
		alert("Function OptionsLoad: ctl is not an option list.");
		return;
	}
	if (optStr == undefined) {
		alert("Function OptionsLoad: Option list for control " + ctl.name + " is missing.");
		return;
	}
	if (!(optStr > '')) {
		alert("Function OptionsLoad: No options provided for control " + ctl.name);
		return;
	}
	
// remove all current options.
	while (ctl.length > 0) {
		ctl.remove(0);
	}

// create array from string.
	var optAry = optStr.split(",");	
// add new options from that array
	for (x=0; x < optAry.length; x++) {
		var opt = document.createElement("option");
		var txt = optAry[x];
		var txtAry = txt.split("|");
		if (txtAry.length > 1) {
			opt.value = txtAry[0];
			opt.text = txtAry[1];
		} else {
			opt.value = txtAry[0];
			opt.text = txtAry[0];
		}
		ctl.add(opt, null);
	}
	
	if (optDef == undefined) {
		ctl.value = "";
	} else {
		ctl.value = optDef;
	}
	
}	

function PCase(s)
{
	if (s == undefined) return '';
	
	s = s.toLowerCase().replace(/^(.)|\s(.)/g, function($1) { return $1.toUpperCase(); });
	s = s.replace(" To ", " to ");
	s = s.replace(" For ", " for ");
	s = s.replace(" Of ", " of ");
	s = s.replace(" The ", " the ");
	return s;
}

function RadioClear(radioObj)
{
	if (radioObj == undefined) {
		alert("RadioClear(): No object.");
		return;
	}
	var radioLength = radioObj.length;
	for(var i = 0; i < radioLength; i++) {
		radioObj[i].checked = false;
	}

}

function RadioGet(radioObj)
{
	
//	if (typeof radioObj.length == "undefined") {
//		return radioObj.value;
//	}
	if (radioObj == undefined) {
		alert("RadioGet(): No object.");
		return;
	}
	var radioLength = radioObj.length;
	for(var i = 0; i < radioLength; i++) {
		if(radioObj[i].checked) {
			return radioObj[i].value;
		}
	}
	return '';
}

function RadioSet(radioObj, newValue) {
	if (radioObj == undefined) {
		alert("RadioSet(): No object.");
		return;
	}
	if (newValue == undefined) newValue = '';
	
	var radioLength = radioObj.length;
	if(radioLength == undefined) {
		alert("RadioSet(): No choices.");
		radioObj.checked = (radioObj.value == newValue.toString());
		return;
	}
	
	for(var i = 0; i < radioLength; i++) {
		radioObj[i].checked = false;
		if(radioObj[i].value == newValue.toString()) {
			radioObj[i].checked = true;
		}
	}
}

function ReadOnlyAllControls(frm)
{
	if (frm == undefined) {
		alert("ReadOnlyAllControls: form is undefined.");
		return;
	}
	
	var elem = frm.elements;
	for (var i = 0; i < elem.length; i++)
	{
		if (elem[i].type == "radio" || elem[i].type == "checkbox") {
//			alert(elem[i].name);
//			for(x=0; x<elem[i].length; x++) {
//				elem[i][x].disabled = true;
//			}
//			DisableAll(frm.[elem[i].name]);
			elem[i].disabled = true;
			
		} else if (elem[i].type == "text" || elem[i].type == "select-one" || 
				   elem[i].type == "textarea") {
			elem[i].disabled = true;
		}
	} 
}

function RemoveDups(a)
{
//Adds new uniqueArr values to temp array
 temp = new Array();
 if (a == undefined) return temp;
 
 for(i=0;i<a.length;i++){
  if(!contains(temp, a[i])){
   temp.length+=1;
   temp[temp.length-1]=a[i];
  }
 }
 return temp;
}
 
// needed by RemoveDups()
function contains(a, e) 
{
	for(j=0;j<a.length;j++)if(a[j]==e)return true;
	return false;
}

function Replace(str, search, replacement)
{
	if (str == undefined || search == undefined || replacement == undefined) {
		alert("Function Replace() requires 3 parameters.");
		if (str == undefined) return "";
		else return str;
	}
	if (!(search > '')) {
		alert("Function Replace() requires a 'search for' value.");
		return str;
	}
	return str.split(search).join(replacement)
}

// Removes ending whitespaces
function RTrim( value ) {

	if (value == undefined) return '';
		
	var re = /((\s*\S+)*)\s*/;
	return value.replace(re, "$1");
	
}

function SelectGetText(ctl)
{
	if (ctl == undefined) {
		alert("SelectGetText: undefined control.");
		return '';
	}
	if (ctl.selectedIndex) {
		var i = ctl.selectedIndex;
		return ctl[i].text;
	} else {
		return '';
	}
}
		
function SelectGetValue(ctl)
{
	if (ctl == undefined) {
		alert("SelectGetValue: undefined control.");
		return '';
	}
	if (ctl.selectedIndex) {
		var i = ctl.selectedIndex;
		return ctl[i].value
	} else {
		return '';
	}
}

function SelectItemAdd(ctl, txt, vlu, pos, rpl)
{
	// match to either txt or vlu, if provided, results in "already in list".
	
	if (ctl == undefined) {
		alert("SelectItemAdd(): Control '" + ctl + "' is undefined.");
		return false;
	}
	if (txt == undefined) {
		alert("SelectItemAdd(): " + ctl.name + ": No text value provided.");
		return false;
	}
	if (vlu == undefined) vlu = txt;
	if (pos == undefined) pos = -1;
	if (rpl == undefined) rpl = false;
	
	// See if it's already there
	var currentidx = -1;
	
	if (ctl.length > 0) {
		for (i=0; i < ctl.length; i++) {
			// quit loop when first one is found.
			if (vlu > "") {
				if (ctl.options[i].value == vlu || ctl.options[i].text == txt) {
					currentidx = i;
					break;
				}
			} else {
				if (ctl.options[i].text == txt) {
					currentidx = i;
					break;
				}
			}
		}		
	} 
	
	if (currentidx > -1) {
		// It's aready in the list
		if (rpl) {
			pos = currentidx;
			ctl.remove(currentidx);
		} else {
			return false;
		}
	}
	
	// Create the Option object                
	var opt = document.createElement("option");
	
	// Assign text and value to Option object
	opt.value = vlu;
	opt.text = txt;
	
	// Add the Option object to Drop Down/List Box
	if (ctl.length == 0 || pos == -1 || pos > ctl.length) {
		ctl.add(opt);
	} else {
		ctl.add(opt, pos);	
	}	
	return true;
}

function SelectItemRemove(ctl, txt, vlu)
{
	// entire list is scanned so that any duplicates are removed.
	// match to either txt or vlu results in removal.
	
	if (ctl == undefined) {
		alert("SelectItemRemove(): Control '" + ctl + "' is undefined.");
		return;
	}
	if (txt == undefined) {
		alert("SelectItemRemove(): " + ctl.name + ": No text value provided.");
		return;
	}
	if (vlu == undefined) vlu = txt;
	
	var removedidx = -1;
	for (i = 0; i < ctl.length; i++) {
		if (vlu > '') {
			if (ctl[i].value == vlu || ctl[i].text == txt) {
				ctl.remove(i);
				removedidx = i;
			}
		} else {
			if (ctl[i].text == txt) {
				ctl.remove(i);
				removedidx = i;
			}
		}
	}
	
	
//	alert("Removed " + removed + " occurrances of " + txt + ".");
	return removedidx;
}

function SelectItemSetText(ctl, vlu, newtext)
{
	if (ctl == undefined) {
		alert("SelectItemSetText: undefined control.");
		return;
	}
	if (vlu == undefined) return;
	if (newtext == undefined) return;
	
	for (i = 0; i < ctl.length; i++) {
		if (ctl[i].value == vlu) {
			ctl[i].text = newtext;
			return;
		}
	}
}

function SelectItemThere(ctl, vlu)
{
	if (ctl == undefined) {
		alert("SelectItemThere(): Control is undefined.");
		return false;
	}
	
	if (vlu == undefined) {
		alert("SelectItemThere(): No search value provided.");
		return false;
	}
	
	vlu = "" + vlu;
	
	var IsItem = false;
	for (i = 0; i < ctl.length; i++) {
		if (ctl[i].value == vlu) {
     		IsItem = true;
		}
	}
	return IsItem;
}
				
function SelectSet(ctl, vlu)
{   
	if (ctl == undefined) {
		alert("SelectSet: undefined control.");
		return '';
	}
	for (i = 0; i < ctl.length; i++) {
		if (ctl[i].value == vlu) {
			if (!(ctl.selectedIndex == i)) {
				ctl.selectedIndex = i;
				ctlChanged = true;
			}
		}
	}
}

function NumberFromString(txt)
{
	if (txt == undefined) 	return 0;
	if (txt.length == 0)	return 0;
	txt += '';
	
	while (txt.indexOf("$") > -1) { txt = txt.replace("$", ""); }
	while (txt.indexOf("%") > -1) { txt = txt.replace("%", ""); }
	while (txt.indexOf(",") > -1) { txt = txt.replace(",", ""); }
	while (txt.indexOf("+") > -1) { txt = txt.replace("+", ""); }
	while (txt.indexOf(" ") > -1) { txt = txt.replace(" ", ""); }
	
	// Test for negative.
	var neg = false;
	if (txt.indexOf("(") > -1 || txt.indexOf(")") > -1) {
		txt = txt.replace("(", "");
		txt = txt.replace(")", "");
		neg = true;
	}
	if (txt.indexOf("-") > -1) {
		txt = txt.replace("-", "");
		neg = true;
	}
	
	if (txt.length == 0) return 0;
	
	if (neg) txt = "-" + txt;
	
	if (isNaN(parseFloat(txt))) return 0;
	else return parseFloat(txt);
	
}

function StringToNumber(txt, dcmlPlaces, retnBlankForZero)
{
	if (txt == undefined) 				txt = '';
	if (dcmlPlaces == undefined)		dcmlPlaces = 0;
	if (retnBlankForZero == undefined)	retnBlankForZero = "N";
	if (!(dcmlPlaces > '')) 			dcmlPlaces = 0;
	if (!(retnBlankForZero) > '') 		retnBlankForZero = "N";
	
	var zero = 0;
	if (retnBlankForZero == "Y") zero = "";
	else zero = zero.toFixed(dcmlPlaces);
	
	var num = NumberFromString(txt);
	if (num == 0) return zero;
	else return num.toFixed(dcmlPlaces);
}

// Strips quotes from text value.
function NoQuotes(ctl)
{
	if (ctl == undefined) {
		alert("NoQuotes: undefined control.");
		return '';
	}
	txt = ctl.value;
	while (txt.indexOf('"') > -1) { txt = txt.replace('"', "'"); }
	return txt;
}


// Removes leading and ending whitespaces
function trim( value ) {
	
	if (value == undefined) return "";
	return LTrim(RTrim(value));
	
}


function UncheckOne(ctl, vlu)
{
	if (ctl == undefined) {
		alert("UncheckOne: undefined control.");
		return;
	}
	if (vlu == undefined) vlu = '';
	
	for (i = 0; i < ctl.length; i++) {
		if (ctl[i].value == vlu) {
     		if (ctl[i].checked === true) {
				ctl[i].checked = false;
				ctlChanged = true;
			}
		}
	}
}

function VerifyDate(val, outfmt, allowpast, allowfuture)
{
/*
	VerifyDate(val, outfmt[, allowpast[, allowfuture]])
	
	Modified 2016-02-19:
		Changed to use passed value instead of control, to return 
		"Date cannot be in the future." and "Date cannot be in the past."
		instead of "Future Date" and "Past Date". 
		If date won't validate it returns "Invalid".
	
	Verifies that input is a valid date and returns it in one of 3 passed formats.
	If output format is missing or invalid, default of Mmm dd, yyyy is returned.
	
	Input can be formatted m[m]-d[d]-yy[yy], d[d]-m[m]-yy[yy], yyyy-m[m]-d[d], yyyy-d[d]-m[m]
		m[m]/d[d]/yy[yy], d[d]/m[m]/yy[yy], yyyy/m[m]/d[d], or Mmm d[d], yyyy.
	
	If conflict exists between mm-dd and dd-mm formats, mm-dd will be used.
	
	Input is cleaned of extra spaces to handle user typos.
	
	If allowpast is true or missing, date can be before today's date.  If false, "Date cannot be in the past." is returned.
	If allowfuture is true or missing, date can be after today's date.  If false, "Date cannot be in the future." is returned.
*/

	if (val == undefined) 			return ("Invalid");
	if (!(val > ''))				return ("Invalid");
	
	if (outfmt == undefined) 		outfmt = "Mmm dd, yyyy";
	if (allowpast == undefined)		allowpast = true;
	if (allowfuture == undefined)	allowfuture = true;
	
	if (!(outfmt == "mm/dd/yyyy") && !(outfmt == "yyyy-mm-dd") && !(outfmt == "mm-dd-yyyy")) {
		outfmt = "Mmm dd, yyyy";
	}
	
	var txt = val;
	var tst = '';
	var mm = "00";
	var dd = "00";
	var yy = "00";
	
	// Clean up the input.  Replace commas with spaces, then double spaces with single.
	while (txt.indexOf(",") > -1) 	{ txt = txt.replace(",", " "); }
	while (txt.indexOf("  ") > -1) 	{ txt = txt.replace("  ", " "); }
	txt = trim(txt);
	if (!(txt > "")) return "Invalid";		// Change to "Invalid" if blank dates are not allowed.
	else txt = txt.toUpperCase();
	
/*
	JavaScript will convert m[m]/d[d]/yy[yy], yyyy/m[m]/d[d], yyyy-mm-dd, Mmm d[d][,] yy[yy], 
		and d[d] Mmm[,] yy[yy], but not m[m]-d[d]-yy[yy].  
	For slash formats, year must be 4 digits to	be in first position or it is assumed to be last.
		If last and 2 digits, it is assumed to be 1900.
	Dash format requires that 4-digit year be first. If last, it must be moved to first before
		converting.
	Alpha month format can have either month or day first, but year must be last.  Again, 2 digits
		is assumed be 1900.
*/
	
	// Check for slashes with 2-digit year.  JS will assume 1900 for those.  Convert year to 4 digits.
	// Assume 2-digit year > 50 is 1900, else 2000.
	
	
	if (txt.indexOf("/") > -1) {
		var ary = txt.split("/");
	} else if (txt.indexOf("-") > -1) {
		var ary = txt.split("-");
	} else {
		var ary = txt.split(" ");
	}
	if (!(ary.length == 3)) return "Invalid";

	// Remove all spaces from elements and test lengths.
	for (x=0; x<3; x++) { 
		while(ary[x].indexOf(" ") > -1) { ary[x] = ary[x].replace(" ", ""); }
		if (ary[x].length == 0) return "Invalid";
		if (ary[x].length == 3 || ary[x].length > 4) {
			ary[x] = ary[x].substring(0,3);
		}
	}
	
	// check for alpha month.
	if (isNaN(ary[0])) {
		// alpha month in first (correct) position.
	} else if (isNaN(ary[1])) {
		// format is 21 Sep 1999
		x = ary[1];
		ary[1] = ary[0];
		ary[0] = x;
	}
	
	// add leading zeros if needed
	for (x=0; x<3; x++) { 	
		if (ary[x].length == 1) ary[x] = "0" + ary[x];
	}
	
	// check for 2-digit year and test for proper location.
	// if it can't be determined, assume last position.
	if (ary[0].length == 2 && ary[2].length == 2) {
		// 2-digit year. See if year is at beginning and, if so, move to end.
		if (ary[0] > "12") {
			x = ary[0];
			ary[0] = ary[1];
			ary[1] = ary[2];
			ary[2] = x;
		}
		// add first 2 digits to last element.
		if (ary[2] > "50") ary[2] = "19" + ary[2];
		else ary[2] = "20" + ary[2];
	}
	
	// rebuild date
	if (ary[0].length == 3) {
		txt = ary[0] + " " + ary[1] + " " + ary[2];
	} else {
		txt = ary[0] + "/" + ary[1] + "/" + ary[2];
	}
		
	// See if JS can convert the date.			
	var dte = new Date(txt);
	if (isNaN(dte)) return "Invalid";
	
	// A valid date should now be in dte.
	// Do the range tests.
	tday = new Date();
	tday = new Date(tday.toDateString());	// removes the time part
	
	if (!(allowpast) && dte < tday) 	return "Date is in the past";
	if (!(allowfuture) && dte > tday)	return "Date is in the future";
	 
	// format for return. 
	if (outfmt == "Mmm dd, yyyy") {
		dtestr = dte.toDateString();
		ary = dtestr.split(" ");
		return ary[1] + " " + ary[2] + ", " + ary[3];
	}
	mm = dte.getMonth() + 1;
	dd = dte.getDate();
	yy = dte.getFullYear();
	
	mm = '' + mm;
	if (mm.length == 1) mm = "0" + mm;
	dd = '' + dd;
	if (dd.length == 1) dd = "0" + dd;
	
	if (outfmt == "mm/dd/yyyy") 		return mm + "/" + dd + "/" + yy;
	else if (outfmt == "yyyy-mm-dd") 	return yy + "-" + mm + "-" + dd;
	else if (outfmt == "mm-dd-yyyy")	return mm + "-" + dd + "-" + yy;
	
	return "Invalid";
}

function verifyEmail(testEmail)
{
	// NOTE: This does NOT verify DNS entry or temporary email accounts. PHP must
	//		be used for that.
	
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
	var tst = '';
	
	// Bad content arrays - add to these lists for repeat offenders
	// If these are changed, be sure to also change validEmail() in adiInclude.php
	
	var knownbads = [
		"hoademands@yahoo.com",
		"hoademands1@yahoo.com",
//		"lexie@lakeunionescrow.com",
		"teamamd@wfgnationaltitle.com",
		"condoprojectsolutions@covius.com",
		"fidelitylv@yahoo.com",
		"email@gmail.com",
		"emails@gmail.com"
	];
	
	var baddoms = [
		"123",				// valid but used as spoof
		"abc",				// valid but used as spoof
		"any",
		"anyemail",
		"anywhere",
		"buyer",
		"buyers",			// valid but used as spoof
		"dummy",
		"email",			// These two are only valid if used in combination
		"emails",			//  with something else. See below.
		"fake",
		"faked",
		"idk",
		"lender",
		"na",
		"no",
		"noemail",
		"noinfo",
		"noone",
		"none",
		"nonegiven",
		"notapplicable",
		"notgiven",
		"notknown",
		"noreply",
		"notsure",
		"owner",
		"tbd",				// valid but used as spoof
		"ukn",
		"unknown",
		"unkwn",
		"xyz"				// valid but used as spoof
	];
	
	var badlocals = [
		"123",
		"abc",
		"any",
		"anybody",	
		"anyone",			
		"buyer",
		"buyers",
		"dummy",
		"idk",
		"lender",
		"na",
		"n/a",
		"no",
		"nobody",
		"noemail",
		"noinfo",
		"none",
		"nonegiven",
		"noone",
		"noreply",
		"notapplicable",
		"notknown",
		"notgiven",
		"notsure",
		"owner",
		"tbd",				
		"ukn",
		"unknown",
		"unkwn",
		"xyz"
	];
	
	var ary = testEmail.split(";");
	
	
	for (var i=0; i < ary.length; i++) {
		email = trim(ary[i]);
		
		if (email.search(emailRegEx) == -1) {
			return "Invalid email format.";
		}
		
		// TEST KNOWN BAD
		if (knownbads.includes(email)) {
			return "Email '" + email + "' is known to be bad.";
		}
		
		// Split out local and domain names
		// dp is domain part
		// ln is local name (user)
		at = email.indexOf("@");
		
		// TEST DOMAIN
		dn = email.substr(at + 1, 128);
		if (dn == "att.com" || dn == "comcast.com") {
			return "Shouldn't address should be '.net', not '.com'?";
		}
		
/*
	This test dropped 10/09/2022
		// check for all-numeric domain
		doms = dn.split(".");
		cnt = doms.length;
		if (cnt == 2) {
			if (doms[0] == "53") {
				// Fifth Third Bank - It's OK.
			} else if (!(isNaN(parseInt(doms[0])))) {
				return "Faked domain.";
			}
		}
*/
		doms = dn.split(".");
		cnt = doms.length;
		
		for (d=0; d<cnt-1; d++) {
			tst = doms[d];
			if(tst == "email" || tst == "emails") {
				if (cnt > 2) {
					// let it go through
				} else {
					return "Faked domain.";
				}
			} else if (baddoms.includes(tst)) {
				return "Faked domain.";
			}
		}
		
		// TEST LOCAL NAME
		ln = email.substr(0, at);
		lns = ln.split(".");
		cnt = lns.length;
/*
	Dropped test for all-numeric local name on 2022-07-22.
		if (cnt == 1) {
			var allnums = true;
			var tst = lns[0].split("");
			for(x=0;x<tst.length;x++) {
				if (isNaN(parseInt(tst[x]))) {
					allnums = false;
					break;
				}
			}		
			if (allnums) return "Faked local name.";
		}
*/		
		for (x=0; x<cnt; x++) {
			tst = lns[x];
			if (badlocals.includes(tst))	return "Faked local name.";
		} // end of local names for
		
		// Block all "fidelity" local names + "yahoo" or "gmail" domains.
		if (ln.includes("fidelit")) {
			if (dn == "yahoo.com" || dn == "gmail.com") {
				return "That is a BOGUS email address!";
			}
		}
	} // end of main for
	
	return '';
} 

function verifyPhone(testPhone)
{
	// "5754578787 ext 21" should be returned as "(575) 457-8787 x 21".
	// Numbers outside of North America have too many varying formats to reliably test.
	
	if (testPhone == undefined) return '';
	
	var prefix = testPhone.substr(0,2);
	if (prefix == "1+" || prefix == "1-" || prefix == "1 " ) testPhone = testPhone.substr(2);
	
	// Non-North American tests.
	if (prefix == "0-" || prefix == "0+" || prefix == "0 " ) {
		return testPhone;
	}
	tst = testPhone.indexOf("+");
	if (tst > -1 && tst < 10) {
		// Some people may flag extension with "+", so limit search accordingly.
		return testPhone;
	}

/*	
	// Remove all "(", ")", "-", and spaces...
	testPhone = testPhone.replace(/\(/g, '');
	testPhone = testPhone.replace(/\)/g, '');
	testPhone = testPhone.replace(/\-/g, '');
	testPhone = testPhone.replace(/\s+/g, '')
*/	
	// remove all non-numeric characters.
	var nums = '';
   	var ValidChars = "0123456789";
	for (i = 0; i < testPhone.length; i++) { 
		Char = testPhone.charAt(i); 
		if (ValidChars.indexOf(Char) > -1) {
			nums = nums + testPhone.charAt(i);
		}
	}
	
	testPhone = nums;

	if ( testPhone.length < 10 ) return "bad";												// incomplete
	
	if ( testPhone.substr(0,1) == "1" || testPhone.substr(0,1) == "0" ) return "bad";		// first digit of area code cannot be 0 or 1
	
	if ( testPhone.substr(1,1) == "9" ) return "bad";										// second digit of area code cannot be 9
	
	if ( testPhone.substr(3,1) == "0" || testPhone.substr(3,1) == "1" ) return "bad";		// first digit of exchange cannot be 0 or 1
	
	if ( testPhone.substr(3,7) == "5551212" ) return "bad";									// directory assistance
	
	if ( testPhone.length == 10 ) {
		// no extension
		testPhone = '(' + testPhone.substr(0, 3) + ') ' + testPhone.substr(3, 3) + '-' + testPhone.substr(6);
	} else {
		// anything following 10th digit of number will become extension
		testPhone = '(' + testPhone.substr(0, 3) + ') ' + testPhone.substr(3, 3) + '-' + testPhone.substr(6, 4) + ' x ' + testPhone.substr(10);	
	}
	return testPhone;	
}

function verifyZip(value, ctry) 
{
	if (value == undefined) return true;
	if (ctry == undefined)	return false;
										
	if (ctry == 840) 		var regex = /^\d{5}([\-]?\d{4})?$/;
	else if (ctry == 124)	var regex = /^([ABCEGHJKLMNPRSTVXY]\d[ABCEGHJKLMNPRSTVWXYZ])\ {0,1}(\d[ABCEGHJKLMNPRSTVWXYZ]\d)$/;
	else return true;
	
	if (value.search(regex) == -1) return false;
	else return true;
}

// The following functions are for Select lists to add or remove options or
//	option groups.  Copied from www.dyn-web.com/tutorials/forms/demos/dom-add-remove.html.

// arguments: reference to select list, option text, option value (optional)
// optional obj to hold prop: idx, el, grp, lbl

function addOptionToSelect(sel, txt, val, obj) {
	if (sel == undefined) {
		alert("addOptionToSelect: control is undefined.");
		return;
	}
	if (txt == undefined) txt = '';
	if (val == undefined) val = '';
	
    var opt = document.createElement('option');
    opt.appendChild( document.createTextNode(txt) );
    
    if ( typeof val === 'string' ) {
        opt.value = val;
    }
    
    if ( !obj ) {
        sel.appendChild(opt);
        return;
    }
    
    var group;
    var el = (typeof obj.el === 'object')? obj.el: (typeof obj.idx === 'number')? sel.options[ obj.idx ]: null;
    
    if (el) {
        // not sel.insertBefore in case optgroup contains
        el.parentNode.insertBefore(opt, el);
        return;
    }
    
    var groups = sel.getElementsByTagName('optgroup');
    
    if ( typeof obj.grp === 'number' ) {
        group = groups[ obj.grp ];
    } else if ( typeof obj.lbl === 'string' ) {
        
        for (var i=0, len=groups.length; i<len; i++) {
            if ( groups[i].label === obj.lbl ) {
                group = groups[i];
                break;
            }
        }
    }
    
    if ( group ) {
        group.appendChild(opt);
    }
    return;
}

// removes all option elements in select list 
// removeGrp (optional) boolean to remove optgroups
function removeAllOptions(sel, removeGrp) {
	if (sel == undefined) {
		alert("removeAllOptions: undefined control.");
		return;
	}
	if (removeGrp == undefined) removeGrp = false;
	
    var len, groups, par;
    if (removeGrp) {
        groups = sel.getElementsByTagName('optgroup');
        len = groups.length;
        for (var i=len; i; i--) {
            sel.removeChild( groups[i-1] );
        }
        
    }
    
    len = sel.options.length;
    for (var i=len; i; i--) {
        par = sel.options[i-1].parentNode;
        par.removeChild( sel.options[i-1] );
    }
}

// opt is element ref or index
function removeOption(sel, opt) 
{
	if (sel == undefined) {
		alert("removeOption: undefined control.");
		return;
	}

    var el = (typeof opt === 'object')? opt: (typeof opt === 'number')? sel.options[ opt ]: null;
    
    if (el) {
        // not sel.removeChild in case optgroup contains
        el.parentNode.removeChild(el);
    }
    
}

// grp is index or label
function removeOptGroup(sel, grp) 
{
	if (sel == undefined) {
		alert("removeOptGroup: undefined control.");
		return;
	}
	if (grp == undefined) {
		alert("removeOptGroup: Group not specified.");
		return;
	}
	
    var group;
    var groups = sel.getElementsByTagName('optgroup');
    
    if ( typeof grp === 'number' ) {
        group = groups[ grp ];
    } else if ( typeof grp === 'string' ) {
        
        for (var i=0, len=groups.length; i<len; i++) {
            if ( groups[i].label === grp ) {
                group = groups[i];
                break;
            }
        }
    }
    
    if ( group ) {
        sel.removeChild(group);
    }
    
}

// end of functions

