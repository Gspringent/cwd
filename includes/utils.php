<?php

function BrowserVerify($nodie=false)
{

/*
	If parameter nodie is true the browsername is returned even when the
	  function would normally die.

	2022-08-19
	  Reduced Chrome requirement to version 90.
	2022-08-18
	  Require, at least, version 100 for Chrome.
	2022-04-20
	  Dropped error logging for non-standard browser.
	2019-07-13
	  Added Mozilla Firebird to "too old" list.
	2018-08-15
	  Payeezy is no longer supporting IE 10 for hosted checkout, which we use
	    for Approvals.  Changed BrowserVerify accordingly.
	2018-08-08
	  Some browsers are not sending HTTP_USER_AGENT info. This is, apparently,
	    becoming more common due to tightening security.
	  Set to blank if missing.
	2018-04-07
		Blocked faceebookexternalhit.
	2018-04-05
		Added AOL Shield to accepted browsers.  NOTE: NOT TESTED.
	2018-03-29
		Blocked Python-urllib.
	2018-03-15
		Blocked lua-resty.
	2018-01-26
		Blocked HubSpot.
	2017-12-15
		Blocked Apache-HttpClient.
	2017-10-29
		Added DotBot.
		Dropped "/" from "crawler/" to pick up any "crawler", e.g. "IAS Crawler".
		Dropped "/" from bingbot test because they were still getting by.
	2017-10-06
		Added more bots to list.
	2017-10-01
		Added "qwant" to bot list.
	2017-09-26
		Added nodie parameter.
	2017-09-16
		Now called ONLY by SessionSet with AllowNoCurrentSession option.
		No longer sets global. Now returns string with name or (unknown).
		SessionSet loads session var and global.
		Triggers error if bad or unknown.
		Dies if bot or bad.

  NOTE! As of 04/04/2017 this routine no longer verifies the OS.
  Examples of HTTP_USER_AGENT as of 2017-04-03:

	Chrome: 	Mozilla/5.0 (Windows NT 10.0; WOW64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/57.0.2987.133 Safari/537.36

	Firefox:	Mozilla/5.0 (Windows NT 10.0; WOW64; rv:52.0) Gecko/20100101 Firefox/52.0

	Mozilla Firebird: Outdated

	Edge:		Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/51.0.2704.79 Safari/537.36 Edge/14.14393

	Safari:		Mozilla/5.0 (Macintosh; Intel Mac OS X 10_10_5) AppleWebKit/602.4.8 (KHTML, like Gecko) Version/10.0.3 Safari/602.4.8

	iPhone:		Mozilla/5.0 (iPhone; CPU iPhone OS 10_3_3 like Mac OS X) AppleWebKit/603.3.8 (KHTML, like Gecko) Version/10.0 Mobile/14G60 Safari/602.1

	Win7/IE11:	Mozilla/5.0 (Windows NT 6.1; WOW64; Trident/7.0; rv:11.0) like Gecko

	Andriod:	Dalvik/2.1.0 (Linux; U; Android 7.0; SM-G920V Build/NRD90M)

	AOL Shield: Mozilla/5.0 (Windows NT 6.0; rv:52.0) Gecko/20100101 AOLShield/52.4.2   (Added 2018-04-05)

	.NET CLR:	Mozilla/4.0 (compatible; MSIE 8.0; Windows NT 5.1; .NET CLR 2.0.50727; .NET CLR 1.1.4322; .NET CLR 3.0.04506.30; .NET CLR 3.0.04506.648)

*/

	global $browsername;

	if (empty($_SERVER['HTTP_USER_AGENT'])) {
		$browsername = '(unknown)';
		return $browsername;
	}
	$u = $_SERVER['HTTP_USER_AGENT'];
	$bad = false;
	$browser = '';
	$ver = '';

	if (stripos($u, "ahrefs.com") !== false
	 || stripos($u, "bot/") !== false
	 || stripos($u, "chimebot") !== false
	 || stripos($u, "compatible; bingbot") !== false
	 || stripos($u, "compatible; DotBot") !== false
	 || stripos($u, "crawler") !== false
	 || stripos($u, "centurybot") !== false
	 || stripos($u, "facebookexternalhit") !== false
	 || stripos($u, "hubspot") !== false
	 || stripos($u, "ia_archiver") !== false
	 || stripos($u, "ias_crawler") !== false
	 || stripos($u, "lua-resty") !== false
	 || stripos($u, "Mediapartners-Google") !== false
	 || stripos($u, "msnbot-media") !== false
	 || stripos($u, "opensiteexplorer.org") !== false
	 || stripos($u, "python-urllib") !== false
	 || stripos($u, "python-requests") !== false
	 || stripos($u, "qwant") !== false
	 || stripos($u, "slackbot") !== false
	 || stripos($u, "slurp") !== false
	 || stripos($u, "s~virustotalcloud") !== false
	 || stripos($u, "webclient/") !== false
	 || stripos($u, "Wget/") !== false
	 || stripos($u, "yahoo preview") !== false
	 || stripos($u, "yahoo link preview") !== false) {
		$txt = '<div style="margin-top:15px; margin-left:15px>'
			.	'<span style="font-size:150%; color:red; font-weight:bold">Bot Detected</span><br><br>'
			.	'<span style="color:rgb(0,0,248); font-weight:bold; font-size:110%">'
			.	'We have identified your browser as a bot.</span><br><br>'
			.	'If you are an actual user, please contact Tech Support at (877) 278-5188. If not, '
			.	'please remove our site from your scans.</div>';
		if ($nodie) return "bot/crawler";
		else die($txt);
	}

	if (stripos($u, "Apache-HttpClient") !== false) {
		$txt = '<div style="margin-top:15px; margin-left:15px>'
			.	'<span style="font-size:150%; color:red; font-weight:bold">Blocked Browser</span><br><br>'
			.	'<span style="color:rgb(0,0,248); font-weight:bold; font-size:110%">'
			.	'This browser is blocked from use on our site.</span><br><br>'
			.	'If you are an actual user, please contact Tech Support at (877) 278-5188. If not, '
			.	'please remove our site from your scans.</div>';
		if ($nodie) return "blocked browser";
		else die($txt);
	}

	if (stripos($u, "Fiddler") !== false) {
		$txt = '<div style="margin-top:15px; margin-left:15px>'
			.	'<span style="font-size:150%; color:red; font-weight:bold">Blocked Browser</span><br><br>'
			.	'<span style="color:rgb(0,0,248); font-weight:bold; font-size:110%">'
			.	'Fiddler is blocked from use on our site.</span></div>';
		if ($nodie) return "blocked browser";
		else die($txt);
	}

	if (stripos($u,"Edge/") !== false) {
		// if Edge is there, any version is good.
		$b = stripos($u, "Edge/") + 5;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		$browser = "Edge " . $ver;

	} elseif (stripos($u, "Mozilla Firebird") !== false) {
		// Way too old. Flag it bad.
		$browser = "Firebird (all)";
		$ver = "(all)";
		$bad = true;

	} elseif (stripos($u, ".NET CLR") !== false) {
		// This is MSIE, but the tag has space versus slash.
		// Verify MSIE tab is there.
		if (stripos($u, "MSIE ") === false) {
			// flag it bad
			$browser = ".NET CLR (unknown)";
			$ver = "(unknown)";
			$bad = true;
		} else {
			$b = stripos($u, "MSIE ") + 5;
			$e = stripos($u, ".", $b);
			$ver = substr($u, $b, $e-$b);
			$browser = ".NET CLR/IE " . $ver;
			if ($ver == "11") {
				// it's OK
			} else {
				$bad = true;
			}
		}

	} elseif (stripos($u, "MSIE/") !== false) {
		// Version 32 or higher.
		$b = stripos($u, "MSIE/") + 5;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		$browser = "Internet Explorer " . $ver;
		if ($ver == "10" || $ver == "11") {
			// it's OK
		} else {
			$bad = true;
		}

	} elseif (stripos($u, "Trident/") !== false) {
		// Version 6 or higher.
		$b = stripos($u, "Trident/") + 8;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		$browser = "Trident " . $ver;
		if ($ver < "6") $bad = true;

	} elseif (stripos($u, "Firefox/") !== false) {
		// Version 32 or higher.
		$b = stripos($u, "Firefox/") + 8;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		$browser = "Firefox " . $ver;
		if ($ver < "32") $bad = true;

	} elseif (stripos($u, "Chrome/") !== false) {
		// Version 40 or higher.
		$b = stripos($u, "Chrome/") + 7;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);

		$browser = "Chrome " . $ver;
		if (intval($ver) < 90) {
//			trigger_error($browser . " - Version was less than 90.");
			$bad = true;
		}

	} elseif (stripos($u, "Linux") !== false && stripos($u, "Android") !== false) {
// Linux; U; Android 7.0;
		$b = stripos($u, "Android") + 8;
		$e = stripos($u, ";", $b);
		$val = intval(substr($u, $b, $e-$b));
		if ($val < 10) $bad = true;
		$ver = '' . $val;
		$browser = "Android " . $ver;

	} elseif (stripos($u, "iPhone OS ") !== false) {
//		iPhone; CPU iPhone OS 10_3_3
		$b = stripos($u, "iPhone OS") + 10;
		$e = stripos($u, "_", $b);
		$val = intval(substr($u, $b, $e-$b));
		if ($val < 7) $bad = true;
		$ver = '' . $val;
		$browser = "iPhone " . $ver;

	} elseif (stripos($u, "Safari/") !== false) {
		// Version 500 or higher.
		$b = stripos($u, "Safari/") + 7;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		$browser = "Safari " . $ver;
		if ($ver < "500") $bad = true;

	} elseif (stripos($u, "Netscape/") !== false) {
		// None allowed.
		$browser = "Netscape (any)";
		$ver = "(Any)";
		$bad = true;

	} elseif (stripos($u, "AppleWebKit/") !== false) {
		// Mac without Safari tag. (??)
		// Version 600 or higher.
		$b = stripos($u, "AppleWebKit/") + 12;
		$e = stripos($u, ".", $b);
		$ver = substr($u, $b, $e-$b);
		$browser = "AppleWebKit " . $ver;
		if ($ver < "600") $bad = true;

	} elseif (stripos($u, "Microsoft Office Excel") !== false) {
		// Excel's built-in browser (??)
		$b = stripos($u, "Microsoft Office Excel");
		$ver = substr($u, $b + 24, 4);
		$browser = "Excel " . $ver;

	} elseif (stripos($u, "AOLShield") !== false) {
		$b = stripos($u, "AOLShield");
		$ver = substr($u, $b + 9, 2);
		$browser = "AOL Shield " . $ver;
	}

	if ($bad) {
		$txt = '<span style="color:rgb(0,0,242); font-size:120%; font-weight:bold">'
			.	"Browser Too Old<br><br></span>"
			.	"<b>Browser Detected: " . $browser . '<br><br></b>'
			.	"We're sorry, but your browser appears to be too old to use with our site."
			.	" Please upgrade to the latest version and try again.<br><br>"
			.	"We support Internet Explorer 11 or higher, all versions of Edge, Trident 6 or higher, "
			.	"Firefox 32 or higher, Chrome 90 or higher, and Safari version 7 or higher.<br><br>"
			.	"If you are using one of these browsers/versions and see this message, please "
			.	'<a href="mailto:support@resaledocpro.com?subject=Browser%20Too%20Old%20Message'
			.	'&body=Browser%20Detected:%20' . $browser . '%20%20Ver.%20' . $ver .'">email us</a> '
			.	"and we'll look into it immediately.<br>";

		if (!$nodie) die($txt);
	}

	if (stripos($u, "Go-http-client") !== false) {
		$b = stripos($u, "Go-http-client");
		$ver = substr($u, $b + 14, 3);
		$browser = "Go-http " . $ver;
	}

	if (!$browser > '' || !$ver > '') {
		$txt = "BrowserVerify() - Non-standard browser. User agent was " . $u;
		$txt .= ".  IP was " . UserIP();
//		trigger_error($txt);
	}

	if (!$browser > '') $browser = "(unknown)";
	$browsername = $browser;
	if ($nodie) $browser .= " " . $ver;
	return $browser;
}

function Capitalize($txt)
{
// Add logic to upper letters following a dash and to remove trailing period.

// remove extra spaces.
	$txt = trim($txt);
	while(strpos($txt, "  ") !== false) {
		$txt = str_replace("  ", " ", $txt);
	}
	if($txt == "") return "";

	$txt = ucwords($txt);

/*
	Replace improperly capitalized, imbedded words with lower case version.
	Do all multi-word groups first.
*/
	// 3-word groups
    $txt = str_ireplace(" As Far As ", " as far as ", $txt);
    $txt = str_ireplace(" As Well As ", " as well as ", $txt);
    $txt = str_ireplace(" By Means Of ", " by means of ", $txt);
    $txt = str_ireplace(" In Accordance With ", " in accordance with ", $txt);
    $txt = str_ireplace(" In Addition To ", " in addition to ", $txt);
    $txt = str_ireplace(" In Front Of ", " in front of ", $txt);
    $txt = str_ireplace(" In Place Of ", " in place of ", $txt);
    $txt = str_ireplace(" In Spite Of ", " in spite of ", $txt);
    $txt = str_ireplace(" On Account Of ", " on account of ", $txt);
    $txt = str_ireplace(" On Behalf Of ", " on behalf of ", $txt);
    $txt = str_ireplace(" On Top Of ", " on top of ", $txt);
    $txt = str_ireplace(" With Regard To ", " with regard to ", $txt);
    $txt = str_ireplace(" In Case Of ", " in case of ", $txt);
    $txt = str_ireplace(" In Lieu Of ", " in lieu of ", $txt);
    $txt = str_ireplace(" In Leiu Of ", " in lieu of ", $txt);      //Common spelling mistake.
    $txt = str_ireplace(" Vis A Vis ", " vis-a-vis ", $txt);
    $txt = str_ireplace(" Vis-a-vis ", " vis-a-vis ", $txt);
    $txt = str_ireplace(" Vis-A-Vis ", " vis-a-vis ", $txt);

    // 2-word groups
    $txt = str_ireplace(" Even If ", " even if ", $txt);
    $txt = str_ireplace(" Not Only ", " not only ", $txt);
    $txt = str_ireplace(" But Also ", " but also ", $txt);
    $txt = str_ireplace(" According To ", " according to ", $txt);
    $txt = str_ireplace(" Ahead Of ", " ahead of ", $txt);
    $txt = str_ireplace(" As To ", " as to ", $txt);
    $txt = str_ireplace(" Aside From ", " aside from ", $txt);
    $txt = str_ireplace(" Because Of ", " because of ", $txt);
    $txt = str_ireplace(" Close To ", " close to ", $txt);
    $txt = str_ireplace(" Due To ", " due to ", $txt);
    $txt = str_ireplace(" Far From ", " far from ", $txt);
    $txt = str_ireplace(" In To ", " in to ", $txt);
    $txt = str_ireplace(" Inside Of ", " inside of ", $txt);
    $txt = str_ireplace(" Instead Of ", " instead of ", $txt);
    $txt = str_ireplace(" Near To ", " near to ", $txt);
    $txt = str_ireplace(" Next To ", " next to ", $txt);
    $txt = str_ireplace(" On To ", " on to ", $txt);
    $txt = str_ireplace(" Out Of ", " out of ", $txt);
    $txt = str_ireplace(" Outside Of ", " outside of ", $txt);
    $txt = str_ireplace(" Owing To ", " owing to ", $txt);
    $txt = str_ireplace(" Prior To ", " prior to ", $txt);
    $txt = str_ireplace(" Subsequent To ", " subsequent to ", $txt);

    // Single words.
    $txt = str_ireplace(" A ", " a ", $txt);
    $txt = str_ireplace(" An ", " an ", $txt);
    $txt = str_ireplace(" The ", " the ", $txt);
    $txt = str_ireplace(" And ", " and ", $txt);
    $txt = str_ireplace(" But ", " but ", $txt);
    $txt = str_ireplace(" Or ", " or ", $txt);
    $txt = str_ireplace(" So ", " so ", $txt);
    $txt = str_ireplace(" After ", " after ", $txt);
    $txt = str_ireplace(" Before ", " before ", $txt);
    $txt = str_ireplace(" When ", " when ", $txt);
    $txt = str_ireplace(" While ", " while ", $txt);
    $txt = str_ireplace(" Since ", " since ", $txt);
    $txt = str_ireplace(" Until ", " until ", $txt);
    $txt = str_ireplace(" Although ", " although ", $txt);
    $txt = str_ireplace(" Because ", " because ", $txt);
    $txt = str_ireplace(" Both ", " both ", $txt);
    $txt = str_ireplace(" Either ", " either ", $txt);
    $txt = str_ireplace(" Neither ", " neither ", $txt);
    $txt = str_ireplace(" Nor ", " nor ", $txt);

    $txt = str_ireplace(" Aboard ", " aboard ", $txt);
    $txt = str_ireplace(" About ", " about ", $txt);
    $txt = str_ireplace(" Across ", " across ", $txt);
    $txt = str_ireplace(" After ", " after ", $txt);
    $txt = str_ireplace(" Against ", " against ", $txt);
    $txt = str_ireplace(" Along ", " along ", $txt);
    $txt = str_ireplace(" Alongside ", " alongside ", $txt);
    $txt = str_ireplace(" Amid ", " amid ", $txt);
    $txt = str_ireplace(" Amidst ", " amidst ", $txt);
    $txt = str_ireplace(" Among ", " among ", $txt);
    $txt = str_ireplace(" Amongst ", " amongst ", $txt);
    $txt = str_ireplace(" Around ", " around ", $txt);
    $txt = str_ireplace(" As ", " as ", $txt);
    $txt = str_ireplace(" Aslant ", " aslant ", $txt);
    $txt = str_ireplace(" Astride ", " astride ", $txt);
    $txt = str_ireplace(" At ", " at ", $txt);
    $txt = str_ireplace(" Atop ", " atop ", $txt);
    $txt = str_ireplace(" Before ", " before ", $txt);
    $txt = str_ireplace(" Behind ", " behind ", $txt);
    $txt = str_ireplace(" Below ", " below ", $txt);
    $txt = str_ireplace(" Beneath ", " beneath ", $txt);
    $txt = str_ireplace(" Beside ", " beside ", $txt);
    $txt = str_ireplace(" Besides ", " besides ", $txt);
    $txt = str_ireplace(" Between ", " between ", $txt);
    $txt = str_ireplace(" Beyond ", " beyond ", $txt);
    $txt = str_ireplace(" But ", " but ", $txt);
    $txt = str_ireplace(" By ", " by ", $txt);
    $txt = str_ireplace(" Despite ", " despite ", $txt);
    $txt = str_ireplace(" Down ", " down ", $txt);
    $txt = str_ireplace(" During ", " during ", $txt);
    $txt = str_ireplace(" Except ", " except ", $txt);
    $txt = str_ireplace(" Following ", " following ", $txt);
    $txt = str_ireplace(" For ", " for ", $txt);
    $txt = str_ireplace(" From ", " from ", $txt);
    $txt = str_ireplace(" In ", " in ", $txt);
    $txt = str_ireplace(" Inside ", " inside ", $txt);
    $txt = str_ireplace(" Into ", " into ", $txt);
    $txt = str_ireplace(" Like ", " like ", $txt);
    $txt = str_ireplace(" Near ", " near ", $txt);
    $txt = str_ireplace(" Next ", " next ", $txt);
    $txt = str_ireplace(" Notwithstanding ", " notwithstanding ", $txt);
    $txt = str_ireplace(" Of ", " of ", $txt);
    $txt = str_ireplace(" Off ", " off ", $txt);
    $txt = str_ireplace(" On ", " on ", $txt);
    $txt = str_ireplace(" Onto ", " onto ", $txt);
    $txt = str_ireplace(" Over ", " over ", $txt);
    $txt = str_ireplace(" Since ", " since ", $txt);
    $txt = str_ireplace(" Than ", " than ", $txt);
    $txt = str_ireplace(" Through ", " through ", $txt);
    $txt = str_ireplace(" Throughout ", " throughout ", $txt);
    $txt = str_ireplace(" Till ", " till ", $txt);
    $txt = str_ireplace(" To ", " to ", $txt);
    $txt = str_ireplace(" Toward ", " toward ", $txt);
    $txt = str_ireplace(" Towards ", " towards ", $txt);
    $txt = str_ireplace(" Under ", " under ", $txt);
    $txt = str_ireplace(" Underneath ", " underneath ", $txt);
    $txt = str_ireplace(" Unlike ", " unlike ", $txt);
    $txt = str_ireplace(" Until ", " until ", $txt);
    $txt = str_ireplace(" Up ", " up ", $txt);
    $txt = str_ireplace(" Upon ", " upon ", $txt);
    $txt = str_ireplace(" Via ", " via ", $txt);
    $txt = str_ireplace(" With ", " with ", $txt);
    $txt = str_ireplace(" Within ", " within ", $txt);
    $txt = str_ireplace(" Without ", " without ", $txt);

    $txt = str_ireplace(" Betwixt ", " betwixt ", $txt);
    $txt = str_ireplace(" Circa ", " circa ", $txt);
    $txt = str_ireplace(" Cum ", " cum ", $txt);
    $txt = str_ireplace(" Per ", " per ", $txt);
    $txt = str_ireplace(" Sans ", " sans ", $txt);
    $txt = str_ireplace(" Unto ", " unto ", $txt);
    $txt = str_ireplace(" Versus ", " versus ", $txt);

	// force upper case for article following a dash + space.
	$txt = str_ireplace("- a ", "- A ", $txt);
	$txt = str_ireplace("- an ", "- An ", $txt);
	$txt = str_ireplace("- the ", "- The ", $txt);

	// force upper case for any character immediately following a dash.
	for ($i = 1; $i <= strlen($txt) -1 ; $i++) {
	if (substr($txt, $i, 1) == "-")
		$txt = substr($txt, 0, $i) . ucfirst(substr($txt, $i+1));
	}

	// special for court cases.
	$txt = str_ireplace(" V. ", " v. ", $txt);
	$txt = str_ireplace(" V ", " v. ", $txt);

	// special for Spanish.
	$txt = str_ireplace(" De ", " de ", $txt);
	$txt = str_ireplace(" Del ", " del ", $txt);
	$txt = str_ireplace(" El ", " el ", $txt);
	$txt = str_ireplace(" La ", " la ", $txt);

	// force upper case for first letter.
	$txt = ucfirst($txt);
	return $txt;
} // end of function Capitalize()

function Clean($txt)
{
	// Changes double quotes to single quotes.
	$txt = trim($txt);
	if ($txt == '') return '';
	$txt = str_replace('\\"',"'",$txt);
	$txt = str_replace("\\'","'",$txt);
	return $txt;
}

function CleanFileName($f='', $extn=true)
{
/*
	Removes all special & unprintable characters from the input string.
	This is mainly an issue with files being uploaded by a Mac.
	Use ONLY for the file name.  Including the path will result in the path separators being removed.

		< (less than)
        > (greater than)
        : (colon)
        " (double quote)
        / (forward slash)
        \ (backslash)
        | (vertical bar or pipe)
        ? (question mark)
        * (asterisk)

    - Integer value zero, sometimes referred to as the ASCII NUL character.
    - Characters whose integer representations are in the range from 1 through
      31, except for alternate data streams where these characters are
      allowed. For more information about file streams, see File Streams.
    - Any other character that the target file system does not allow.

    - Do not use the following reserved names for the name of a file:
        CON, PRN, AUX, NUL, COM1, COM2, COM3, COM4, COM5, COM6, COM7, COM8,
        COM9, LPT1, LPT2, LPT3, LPT4, LPT5, LPT6, LPT7, LPT8, and LPT9.
*/
	$f .= '';  										// forces to be string
	if (strlen($f) == 0) return '';

	$f = urldecode($f);								// Some of the file names have "%20", etc.

	$orig = $f;

	$bads = array("<", ">", ":", ";", ",", '"', "/", "\\", "|", "?", "*");
	// / must be doubled for PHP to find.
	// don't do "." right now

	foreach($bads as $c) {
		while (strpos($f, $c) !== false) {
			$f = str_replace($c, " ", $f);
		}
	}

	// remove all double spaces
	while(strpos($f, "  ") !== false) {
		$f = str_replace("  ", " ", $f);
	}
	$f = trim($f);

	if ($extn) {
		// Verify file extension is present.  If found, force to lower case.  If not, return.
		$e = strrpos($f, ".");
		if ($e !== false) {
			// Remember: 0 relative.  $e is the locaiton of the "."
			$ext = strtolower(substr($f, $e));
			$f = substr($f, 0, $e);
		} else {
			return $f;
		}
	} else {
		// no extension
		$ext = '';
	}

	while (strpos($f, '.') !== false) {			// replace any periods in the file name with a space.
		$f = str_replace(".", " ", $f);
	}
	while (strpos($f, '  ') !== false) {			// Remove multiple spaces.
		$f = str_replace("  ", " ", $f);
	}
	while (strpos($f, '--') !== false) {			// Remove multiple dashes.
		$f = str_replace("--", "-", $f);
	}
	while (strpos($f, '__') !== false) {			// Remove multiple underscores.
		$f = str_replace("__", "_", $f);
	}
	while (strpos($f, ' - ') !== false) {			// Remove leading/trailing spaces around dash.
		$f = str_replace(" - ", "-", $f);
	}
	while(strpos($f, "+") !== false) {				// Replace any "+" with "&"
		$f = str_replace("+", "&", $f);
	}

	$f = trim($f, "-");								// Remove leading and trailing dashes
	$f = trim($f, "&");
	$f = trim($f);
	if (strlen($f) == 0 || $f == '_') return '';

	$f2 = '';
	for ($i = 0; $i < strlen($f); $i++) {
		$drop = false;
		$v = ord(substr($f, $i, 1));
		if ($v < 48 && $v != 32 && $v != 38 && $v != 45)	$drop = true;
			// anything before zero except for a space, &, or dash.
		if ($v > 57 && $v < 65) 							$drop = true;
			// > "9" and less than "A"
		if ($v > 90 && $v < 97 && $v != 95) 				$drop = true;
			// > "Z" and less than "a" except for underscore.
		if ($v > 122)										$drop = true;
			// anything after "z"

		if ($drop) {
			str_replace(chr($v), " ", $f);
		}
	}
	while (strpos($f, '  ') !== false) {			// Remove resulting multiple spaces.
		$f = str_replace("  ", " ", $f);
	}
	$f = trim($f, "-");
	$f = trim($f);

	$bads = array("CON", "PRN", "AUX", "NUL", "COM1", "COM2", "COM3", "COM4", "COM5", "COM6", "COM7",
		"COM8", "COM9", "LPT1", "LPT2", "LPT3", "LPT4", "LPT5", "LPT6", "LPT7", "LPT8", "LPT9");
	$tst = strtoupper($f);
	foreach($bads as $t) {
		if ($tst == $t) return '';
	}

//	if (stripos($orig, "*") !== false) {
//		trigger_error("Modified file name from '" . $orig . "' to '" . $f . "'");
//	}
	return $f . $ext;
}

function CleanPost($controlname='', $dflt='')
{
	if ($controlname == '') return '';
	if (isset($_POST[$controlname])) return CleanText($_POST[$controlname]);
	else return $dflt;
}

function CleanText($str='', $leaveCRLFs='N')
{
	$str = trim($str);
	if ($str == '') return '';
	if (is_numeric($str)) return $str;

	$str = str_replace("\\", "", $str);
	$str = str_replace("\0", "", $str);
	$str = str_replace("\xla", "", $str);
	$str = str_replace('"', "'", $str);
	if (strlen($str) == 0) return '';

	while (!strpos($str, "''") === false) {
		$str = str_replace("''", "'", $str);
	}
	if ($leaveCRLFs == 'N') {
		$str = str_replace("\n", " ", $str);
		$str = str_replace("\r", " ", $str);
		$str = str_ireplace("<br>", " ", $str);
	}
	return trim($str);
}

function delTree($dir='')
{
	if (!$dir > '') return false;
	$files = array_diff(scandir($dir), array('.','..'));
    foreach ($files as $file) {
      (is_dir("$dir/$file") && !is_link($dir)) ? delTree("$dir/$file") : unlink("$dir/$file");
    }
    return rmdir($dir);
}

function DollarAmount($num=0)
{
	if (!is_numeric($num)) $num = 0;
	if ($num < 0) return "- $" . number_format(($num * -1), 2);
	else return "$" . number_format($num, 2);
}

function EmailArray($eml='', $ary='', $name='')
{
// NOTE: if more than 1 address is found, $name will not be used.

	if (!is_array($ary)) {
		trigger_error("Function EmailArray: Variable for array is not an array.");
		return array();
	}

	$eml = EmailPrep($eml);
	if (!$eml > '') return $ary;

	$a = explode(";", $eml);
	if (count($a) == 1) {
		$ary[$eml] = $name;
		return $ary;
	}

	foreach ($a as $e) {
		$ary[$e] = '';
	}
	return $ary;
}

function EmailPrep($e='')
{
	// Removes all trash from a string of emails and returns corrected string.
	// Tests for and removes any duplicate emails from the string.
	if ($e == '') return '';

	$e = strtolower($e);

	// remove all mailto:
	$e = str_replace("mailto:", "", $e);

	// address may be "John Jones <john.jones@abc.com>"
	// below would create "John;Jones;<john.jones@abc.com>", which is wrong.
	// added filter to be sure that "..@..[period]" pattern exists before
	//	address is added to temporary array, and also removed any "<" and ">".

	// remove > and <
	$e = str_replace("<", "", $e);
	$e = str_replace(">", "", $e);

	// replace all spaces, commas and CR/LF with ";"
	$e = str_replace(",", ";", $e);
	$e = str_replace(" ", ";", $e);
	$e = str_replace('\r', ";", $e);
	$e = str_replace('\n', ";", $e);

	// replace all pairs of ; with single ;
	while (strpos($e, ";;") > -1) {
		$e = str_replace(";;", ";", $e);
	}

	// remove leading and trailing ";"
	$e = trim($e, ";");

	if (!$e > '') return '';

	// Remove any duplicates by writing to an indexed array.
	$ary1 = explode(";", $e);
	$ary2 = array();
	foreach ($ary1 as $v) {
		if (strpos($v, "@") !== false) {
			$at = strpos($v, "@");
			if (strpos($v, ".", $at) !== false) {
				$ary2[$v] = $v;
			}
		}
	}

	// rebuild the string
	$e = '';
	foreach ($ary2 as $key => $v) {
		$e .= ";" . $v;
	}
	$e = trim($e, ";");
	return $e;
}

function FormatDollars($txt)
{
	// remove dollars and commas.
	$txt = str_replace("$", "", $txt);
	$txt = str_replace(",", "", $txt);

	if (strlen($txt) == 0) return '';
	elseif (!is_numeric($txt)) return $txt;
	else return number_format($txt, 2);
}

function FormatPhone($txt)
{
	// remove all non-numeric characters.
	$txt = trim($txt);
	if ($txt == '') return '';
	$out = '';
	for ($i=0; $i < strlen($txt); $i++) {
		if (substr($txt, $i, 1) < "0" || substr($txt, $i, 1) > "9") {
			// don't transfer character
		} else {
			$out .= substr($txt,$i,1);
		}
	}
	$txt = $out;

	// test remaining length.
	if (strlen($txt) < 10) return $txt;

	// reformat.
	if (strlen($txt) == 10)
		$txt = "(" . substr($txt, 0, 3) . ") " . substr($txt, 3, 3) . "-" . substr($txt, 6);
	else
		$txt = "(" . substr($txt, 0, 3) . ") " . substr($txt, 3, 3) . "-" . substr($txt, 6, 4)
		. " x " . substr($txt, 10);

	return($txt);
}

function GenerateRandomPassword() {
    $length = 8;
    $pickfrom = "23456789abcdefghjkmnpqrstuvwxyzABCDEFGHJKMNPQRSTUVWXYZ";
    $pwd = "";

    for ($p = 0; $p < $length; $p++) {
		$rn = mt_rand(0, strlen($pickfrom)-1);
        $pwd .= substr($pickfrom, $rn, 1);
    }

    return $pwd;
}

function GetFirstChunk($inp='', $maxsize=0)
{
	// returns position of last space before character count reaches $maxsize
	if (!$inp > '' || $maxsize == 0) return '';
	$pos = 0;
	$x = 0;
	while ($pos < $maxsize && $x < $maxsize) {
		if (strpos($inp, " ", $pos) === false) {
			if ($pos == 0) return substr($inp, 0, $maxsize);
			else return substr($inp, 0, $pos);
		} else {
			$new = strpos($inp, " ", $pos + 1);
			if ($new > $maxsize) return substr($inp, 0, $pos);
			$pos = $new;
		}
		$x++;
	}
	return $inp;
}

function GoodDate($dt='', $tst2000=true)
{
	if (!$dt > '') return false;
	if (date('Y-m-d', strtotime($dt)) == '1969-12-31') {
		// the passed date was invalid
		return false;
	}
	if ($tst2000) {
		if (date('Y', strtotime($dt)) > '1999') return true;
		else return false;
	}
	return true;
}

function HTMLPrep($txt='')
{
	// Re-converts data prepped by ReadPrep for HTML display.
	// Special logic forces copyright & registered to be superscripted.
	if (!$txt > '') return '';
	$txt = SavePrep($txt, false);
	$txt = str_replace("&copy;", '<span style="font-size:smaller"><sup>&copy;</sup></span>', $txt);
	$txt = str_replace("&reg;", '<span style="font-size:smaller"><sup>&reg;</sup></span>', $txt);
	return $txt;
}

function HTMLtoPlainText($t='', $calledby="(Unknown)")
{
	if (strlen($t) == 0) return '';

	if (strpos('<table', $t) !== false) {
		trigger_error("Function HTMLtoPlainText does not process tables. Called by " . $calledby);
		die("Table found in text to be converted by HTMLtoPlainText().");
	}

	$t = str_replace("<br>", "\r\n", $t);
	$t = str_replace("&nbsp;", " ", $t);
	$t = str_replace("&thinsp;", " ", $t);
	$t = str_replace("&ensp;", " ", $t);
	$t = str_replace("&emsp;", "  ", $t);
	$t = str_replace("</ol>", "\r\n</ol>", $t);
	$t = str_replace("</ul>", "\r\n</ul>", $t);
	$t = str_replace("<li", "\r\n - <li", $t);
	$t = strip_tags($t);
	$t = html_entity_decode($t, ENT_QUOTES, "UTF-8");

	return $t;
}

function is_alpha($str='')
{
	// returns true unless a digit is found.
	if (strlen($str) == 0) return true;
	for ($x = 0; $x < strlen($str); $x++) {
		$s = substr($str, $x, 1);
		if ($s >= "0" && $s <= "9") return false;
	}
	return true;
}

function is_letter($str='')
{
	// returns false if anything other than a letter is found.
	if (strlen($str) == 0) return false;
	for ($x = 0; $x < strlen($str); $x++) {
		$s = substr($str, $x, 1);
		if (($s >= "A" && $s <= "Z") || ($s >= "a" && $s <= "z")) {
			// do nothing
		} else {
			return false;
		}
	}
	return true;
}

function is_number($str='')
{
	// returns false if anything other than a digit is found.
	if (strlen($str) == 0) return false;
	for ($x = 0; $x < strlen($str); $x++) {
		$s = substr($str, $x, 1);
		if ($s < "0" || $s > "9") return false;
	}
	return true;
}

function KillFolder($path)
{
    if (is_dir($path) === true)
    {
        $files = array_diff(scandir($path), array('.', '..'));

        foreach ($files as $file)
        {
            KillFolder(realpath($path) . '/' . $file);
        }
		clearstatcache(true);
        return rmdir($path);
    }

    else if (is_file($path) === true)
    {
	clearstatcache(true);
        return unlink($path);
    }

    return false;
}

function KillHTML($txt)
{
	// Removes all carrots and characters between them.
	// NOTE: PHP function html_entity_decode only removes
	// 	encoded CHARACTERS.  This one also remove tags.
	$c = true;
	while ($c)
	{
		if (strpos($txt,"<") === false) $c = false;
		else {
			$pos1 = strpos($txt,"<");
			if (strpos($txt,">") === false) $c = false;
			else {
				$pos2 = strpos($txt,">");
				if ($pos1 == 0) $left = '';
				else $left = substr($txt,0,$pos1);

				if ($pos2 == strlen($txt) + 1) $right = '';
				else $right = substr($txt,$pos2+1);

				$txt = $left . $right;
			}
		}
	}

	// Replaces all &..; with proper character.
	// html_entity_decode converts $nbsp; to ASCII 160,
	//	not ASCII 20, so do it separately.
	$txt = str_replace('&nbsp;', " ", $txt);
	$txt = html_entity_decode($txt, ENT_QUOTES, "UTF-8");

	// Any other &..; are removed.
	$c = true;
	while ($c)
	{
		if (strpos($txt,"&") === false) $c = false;
		else {
			$pos1 = strpos($txt,"&");
			if (strpos($txt,";") === false) $c = false;
			else {
				$pos2 = strpos($txt,";");
				// must be no more than 7 long.
				if ($pos2 - $pos1 < 8) {
					if ($pos1 == 0) $left = '';
					else $left = substr($txt,0,$pos1);

					if ($pos2 == strlen($txt) + 1) $right = '';
					else $right = substr($txt,$pos2+1);

					$txt = $left . $right;
				}
			}
		}
	}

	return $txt;
}

function LinkEncrypt($n="", $type="")
{
	global $aryEncrypt;
	$div = array(89, 59, 96, 72, 97, 63);
	$seq = array(3,1,5,0,2,4);
	$typ = 0;

	foreach($aryEncrypt as $i => $t) {
		if ($t == $type) {
			$typ = $i;
			break;
		}
	}

	if ($n > '' && is_numeric($n)) {
		// fill to 6 digits
		$n = str_pad($n, 6, "0", STR_PAD_LEFT);
		// divide into 6 digits
		$digits = str_split($n);
		// shuffle the digits
		$a = array();
		foreach ($seq as $oldpos => $newpos) {
			$a[] = $digits[$newpos];
		}

		$tot = 0;
		$out = "";
		for ($x=0; $x<6; $x++) {
			$item = intval($a[$x]) * $div[$x];
			$tot += $item;
			$item = str_pad($item, 3, "0", STR_PAD_LEFT);
			$out .= $item;
		}

		$ck = "" . $tot;
		$ck = substr($ck, strlen($ck) - 1);
		return $typ . substr($out, 0, 10) . $ck . substr($out, 10);

	} else {
		return "Invalid ID.";
	}
}

function LinkDecrypt($lnk="")
{
	$div = array(89, 59, 96, 72, 97, 63);
	$seq = array(3,1,5,0,2,4);

	// Remove ">" and any following info from link. Needed for bad copy/paste.
	if (stripos($lnk, ">") !== false) $lnk = substr($lnk, 0, 20);

	// Test length and content
	if (strlen($lnk) != 20 || !is_numeric($lnk)) return "Invalid link.";

	// Remove first digit (the type indicator - no longer needed)
	$lnk = substr($lnk, 1);

	// remove and save check digit.
	$cko = substr($lnk, 10, 1);
	$str = substr($lnk, 0, 10) . substr($lnk, 11);

	// split into groups of 3 and get total. Last digit of total is checkdigit.
	$ary = str_split($str, 3);
	$tot = 0;
	foreach ($ary as $val) {
		$tot += intval($val);
	}
	$ckn = "" . $tot;
	$ckn = substr($ckn, strlen($ckn)-1);

	if ($cko != $ckn) return "Invalid link.";

	// divide each group of 3 by amount from array and build
	//	single-digit string of results.
	$str = '';
	for ($x=0; $x<6; $x++) {
		$d = intval($ary[$x]) / $div[$x];
		$str .= $d;
	}

	// put digit back into proper order.
	$a = str_split($str);
	$o = array();
	$x = 0;
	$str = '';
	for ($x=0; $x<6; $x++) {
		$o[$seq[$x]] = $a[$x];
	}
	ksort($o);
	foreach($o as $c) {
		$str .= $c;
	}

	// remove any leading zeros.
	while(substr($str, 0, 1) == "0") { $str = substr($str, 1); }

	return $str;
}

function NameParse($n='')
{
/*
	Takes input and splits into 2 fields, first & last.
	Returns bar-delimited string.

	* This does not currently alter case of letters. Add if needed. *

	First test is for business. If found, all goes into last.
	Next, test for multiple "&":					Joe Smith & Roger Jones & Dwight Baker
		No reliable way to parse, so put all in last name.
	Test for single "&"								Joe & Betty Smith, Joe Smith & Betty Jones, Jones & Smith
		One word on both sides, all last.			Smith & Jones
		If one word to left, double first.			Joe & Betty		Smith
		More, double both.							Joe/Betty		Smith/Jones
	Finally, handle single person					Joe Smith

	What about "John & Betty & Joe Smith"?  No, will probably be "John, Betty[,] & Joe Smith".
*/

	if (strlen($n) == 0) return "|";

	$prefixes = array(
		"MR" 	=> "Mr.",
		"MS" 	=> "Ms.",
		"MRS"	=> "Mrs.",
		"MISS"	=> "Miss",
		"DR"	=> "Dr.",
		"REV"	=> "Rev."
	);

	$suffixes = array(
		"I"		=> "I",
		"II"	=> "II",
		"III"	=> "III",
		"IV"	=> "IV",
		"V"		=> "V",
		"JR"	=> "Jr.",
		"SR"	=> "Sr.",
		"MD"	=> "M.D.",
		"PHD"	=> "Phd.",
		"ESQ"	=> "Esq.",
		"TRUSTEE"	=> "Trustee"	// John Smith, Trustee
	);

	$businesses = array(
		"CO"	=> "Co.",
		"INC"	=> "Inc.",
		"LLC"	=> "LLC",
		"LLP"	=> "LLP",
		"PC"	=> "PC",
		"PLLC"	=> "PLLC",
		"TRUST"	=> "Trust",			// Joeseph Jones Trust
		"FIRM"	=> "Firm"			// Baker Law Firm
	);

	$names = array();
	$first = '';
	$last = '';
	$counts = array();

	// replace double quotes
	$n = str_replace('"', "'", $n);

	$a = explode(" ", $n);
	$e = count($a);

	if ($e == 1) return "|" . $n;

	// test last element for business
	$tst = strtoupper(str_replace(".", "", $a[$e-1]));
	if (array_key_exists($tst, $businesses)) {
		return "|" . $n;
	}

	$ands = substr_count($n, "&");
	if ($ands > 1) {
		// put all in last
		return ("|" . $n);

	} elseif ($ands == 1) {
		// break into parts
		$pass = 0;
		$fixed = array();
		$fulls = explode("&", $n);

		foreach ($fulls as $side) {	// words has one element for each word within a group of &
			$side = trim($side);
			$words = explode(' ', $side);

			// if last word in words is a suffix, add it to previous one and remove last one
			if (count($words) > 1) {
				for($x=1; $x<count($words); $x++) {		// start with 2nd element
					$tst = strtoupper(str_replace(".", "", $words[$x]));
					if (array_key_exists($tst, $suffixes)) {
						$words[$x-1] .= ' ' . $words[$x];
						unset($words[$x]);
						$x--;
					}
				}
			}

			// now look for initials
			if (count($words) > 1) {
				for($x=1; $x<count($words); $x++) {		// start with 2nd element
					if (strlen($words[$x]) == 1 ||
							(strlen($words[$x]) == 2 && substr($words[$x],1,1) == ".") ) {
						$words[$x-1] .= ' ' . $words[$x];
						unset($words[$x]);
						$x--;
					}
				}
			}

			$fixed[$pass] = $words;
			$counts[$pass] = count($words);
			$pass++;
		} // end of fulls loop

		$l = $fixed[0];
		$r = $fixed[1];

		if ($counts[0] == 1 && $counts[1] == 1) {
			// Smith & Jones
			return "|" . trim(implode(' ', $l)) . " & " . trim(implode(" ", $r));
		}

		if ($counts[0] == 1) {
			// John | Betty Ann Smith
			$last = $r[count($r)-1];
			$r[count($r)-1] = '';
			$first = trim(implode(' ', $l)) . " & " . trim(implode(" ", $r));
			return $first . "|" . $last;
			$join = " & ";
		} else {
			$join = " / ";
		}

		$last = $l[count($l)-1] . " / " . $r[count($r)-1];
		unset($l[count($l)-1]);
		unset($r[count($r)-1]);
		$first = trim(implode(' ', $l)) . $join . trim(implode(" ", $r));
		return $first . "|" . $last;
	}

	// no "&"
	$words = explode(" ", $n);
	// if last word in words is a suffix, add it to previous one and remove last one
	if (count($words) == 1) {
		return "|" . $n;
	} else {
		$tst = strtoupper(str_replace(".", "", $words[count($words)-1]));
		if (array_key_exists($tst, $suffixes)) {
			$last = $words[count($words)-2] . ' ' . $words[count($words)-1];
			unset($words[count($words)-1]);
			unset($words[count($words)-1]);
		} else {
			$last = $words[count($words)-1];
			unset($words[count($words)-1]);
		}
		$last = trim($last);
		$first = trim(implode(" ", $words));
		return $first . "|" . $last;
	}
	return "ERROR|";
} // end of function NameParse()

function NullPost($controlname='', $dflt='')
{
	if ($controlname == '') return $dflt;
	if (isset($_POST[$controlname])) return $_POST[$controlname];
	else return $dflt;
}

function NumberFromText($txt="", $zero="Y")
{
	if ($txt == '') return '';

	if ($zero == "N" || $zero == "n") $zero = "N";
	else $zero = "Y";

	// remove dollars, commas and spaces.
	$txt = str_replace("$", "", $txt);
	$txt = str_replace(",", "", $txt);
	$txt = str_replace(" ", "", $txt);

	if (strlen($txt) == 0) {
		if ($zero == 'Y') return 0;
		else return '';
	}

	$txt = strtolower($txt);
	if ($txt == "(n/a)" || $txt == "(none)" || $txt == "(no data)" || $txt == "--" || $txt == "-") {
		if ($zero == 'Y') return 0;
		else return '';
	}

	$txt = str_replace("(", "-", $txt);
	$txt = str_replace(")", "", $txt);

	if (substr($txt, strlen($txt)-1, 1) == "-") {
		$txt = "-" . substr($txt, 0, strlen($txt) -1);
	}

	if (is_numeric($txt)) return $txt;
	elseif ($zero == 'Y') return 0;
	else return '';
}

function NumPost($fld='', $dflt=0)
{
	if ($fld == '') return $dflt;
	$txt = CleanPost($fld, $dflt);
	return TextToNumber($txt);
}

function NumberPrint($num, $dec=0, $zero="Y")
{
	if (strlen($num) == 0) {
		if ($zero == 'Y') return number_format(0, $dec);
		else return '';
	}
	return number_format($num, $dec);
}

function paren_amount($amt=0, $dolsign=true, $dashesforzero=false)
{
	if (!is_numeric($amt)) $amt = 0;
	$txt = number_format($amt, 2);
	if ($amt < 0) {
		$txt = substr($txt, 1);
		if ($dolsign) $txt = "$" . $txt;
		$txt = "(" . $txt . ")";
	} else {
		if ($dolsign) $txt = "$". $txt . "&nbsp;";
	}
	if ($dashesforzero && $amt == 0) $txt = "--&nbsp;";
	return $txt;
}

function PCase($str)
{
	// forces first letter of each word of string to upper case.
	$str = ucfirst(strtolower($str));

	return($str);
}

function PDFPageCount($document='')
{
	if (strlen($document) == 0) return 0;
	if (!is_file($document)) {
		clearstatcache();
		return 0;
	}
	clearstatcache();

//	if (!is_dir("D:/WWWRoot/adi/software/PDF_Page_Counter")) return 0;

    // Surround with double quotes in case file name has spaces
	$document = '"' . $document . '"';

    $cmd = "D:\\WWWRoot\\adi\\software\\PDF_Page_Counter\\bin64\\pdfinfo.exe";  // Windows

	$exe = "$cmd " . $document;

    // Parse entire output
    exec($exe, $output);

    if (!is_array($output) || count($output) == 0) return 0;

    // Iterate through lines
    $pagecount = 0;
    foreach($output as $op)
    {
        // Extract the number
        if(preg_match("/Pages:\s*(\d+)/i", $op, $matches) === 1)
        {
            $pagecount = intval($matches[1]);
            break;
        }
    }
    return $pagecount;
}

function PDFPrep($rec)
{
/*
	Converts HTML characters in input record back to text for display
		in text boxes and textareas.  Use this function after retrieving
		records from the database.
	Input can be single item with output of single item or array of fields
		retrieved by a query with output array with same indexes.

	If array, all fields in the array will be processed.  If field is to be
		displayed as HTML on the page, it must be converted back
		using SavePrep() before doing so.

	From Experts Exchange: $str = preg_replace('/(\\\r)?\\\n/', "\n", $str);

	2017-02-01 - Created from ReadPrep().  This version converts the character
		set from UTF-8 to ISO-8859-1.
*/
	if (is_null($rec)) return '';
	$ary = array();

	if (is_array($rec)) $ary = $rec;
	else $ary['val'] = $rec;

	foreach($ary as $i => $v) {
		// set nulls to blank
		if (is_null($v)) $v = '';
		// don't change numeric data
		if (!is_numeric($v)) {
			// nl2br() outputs '<br />'. It must be retained.
			$v = str_ireplace('<br />', '<br>', $v);
			$v = str_ireplace('<br >', '<br>', $v);
			$v = html_entity_decode($v, ENT_QUOTES, 'ISO-8859-1');
			$v = preg_replace('/<br>/', "\n", $v);
		}
		$ary[$i] = $v;
	}
	if (is_array($rec)) return $ary;
	else return $ary['val'];
}

function ReadPrep($rec='')
{
/*
	Converts HTML characters in input record back to text for display
		in text boxes and textareas.  Use this function after retrieving
		records from the database.
	Input can be single item with output of single item or array of fields
		retrieved by a query with output array with same indexes.

	If array, all fields in the array will be processed.  If field is to be
		displayed as HTML on the page, it must be converted back
		using SavePrep() before doing so.

	From Experts Exchange: $str = preg_replace('/(\\\r)?\\\n/', "\n", $str);

	2019-08-31 - Replace html spaces codes with proper space(s).
	2015-07-25 - Fixed bug where single-item number was being returned as blank.
		This was because default for parameter was set to ''.  Left off default
		and added test for Null, instead.
*/
	if (is_null($rec)) return '';
	$ary = array();

	if (is_array($rec)) $ary = $rec;
	else $ary['val'] = $rec;

	foreach($ary as $i => $v) {
		// set nulls to blank
		if (is_null($v)) $v = '';
		// don't change numeric data
		if (!is_numeric($v)) {
			// these are to handle old data that used the expanded <br>.
			// nl2br() outputs '<br />'.
			$v = nl2br($v);
			while (strpos($v, "<br />") !== false) {
				$v = str_ireplace('<br />', '<br>', $v);
			}
			while (strpos($v, "<br >") !== false) {
				$v = str_ireplace('<br >', '<br>', $v);
			}

			$v = preg_replace('/&nbsp;/', " ", $v);
			$v = preg_replace('/&ensp;/', " ", $v);
			$v = preg_replace('/&emsp;/', "  ", $v);
			$v = html_entity_decode($v, ENT_QUOTES, 'UTF-8');
			while (strpos($v, "<br>") !== false) {
				$v = str_ireplace('<br>', "\n", $v);
			}
		}
		$ary[$i] = $v;
	}
	if (is_array($rec)) return $ary;
	else return $ary['val'];
}

function ReadText($t='')
{
	// Only replaces <br>'s with \n's
	if (strlen($t) == 0) return '';
	$t = str_ireplace("<br />", "<br>", $t);
	$t = str_ireplace("<br/>", "<br>", $t);
	$t = str_ireplace("<br >", "<br>", $t);
	$t = str_ireplace("<br>", "\n", $t);
	return $t;
}

function SavePrep($txt='', $remove_linefeeds=true)
{
/*
	This function replaces special characters and linefeeds with their
		HTML equivalents. It strips out any HTML tags, as well as
		removing sql injection attempts. Use this function before writing
		any user input text fields to the database.
	Input is value be prepped and flag indicating if
		carriage return codes should be removed or retained.
	Output is HTML value of input.

*/
	if ($txt == '') 		return '';
	if (is_numeric($txt)) 	return $txt;

	// check for connection
	global $conn, $conn2, $connE;

	// Remove html tag pairs. Do before converting to '<br>' or they will be removed.
	$txt = strip_tags($txt);

	// If no linefeeds allowed (text box versus textarea) remove them.
	if ($remove_linefeeds) {
		while(stripos($txt, "\r\n") !== false) {
			$txt = str_ireplace("\r\n", " ", $txt);
		}
		while(stripos($txt, "\r") !== false) {
			$txt = str_ireplace("\r", " ", $txt);
		}
		while(stripos($txt, "\n") !== false) {
			$txt = str_ireplace("\n", " ", $txt);
		}

	} else {
		// Replace line feed characters with '<br>'.

		// Remove blanks from end of lines.
		while (stripos($txt, " \r\n") !== false) {
			$txt = str_ireplace(" \r\n", "\r\n", $txt);
		}
		// Replace all EOL with <br>.
		while (stripos($txt, "\r\n") !== false) {
			$txt = str_ireplace("\r\n", "<br>", $txt);
		}
		while (stripos($txt, "\r") !== false) {
			$txt = str_ireplace("\r", "<br>", $txt);
		}
		while (stripos($txt, "\n") !== false) {
			$txt = str_ireplace("\n", "<br>", $txt);
		}
		// Only one blank line allowed between two lines.
		while (stripos($txt, "<br><br><br>") !== false) {
			$txt = str_ireplace("<br><br><br>", "<br><br>", $txt);
		}
		// Don't allow blank line at beginning.
		while(substr($txt, 0, 4) == "<br>") {
			$txt = substr($txt, 4);
		}
		// Don't allow <br> at the end. (Can mess up some of the value tests.)
		while (substr($txt, strlen($txt) - 4) == "<br>") {
			$txt = substr($txt, 0, strlen($txt) - 4);
		}
	}

	// Replace db incompatible characters with HTML values.  This
	//	is mainly "special" characters in the "extended" set, but
	//	does include some from the standard set.
	// NOTE! Include the last two parameters or it will add '&Acirc;'
	//	before special characters like reg and cw!

	$txt = htmlentities($txt, ENT_QUOTES, 'UTF-8', false);

	// htmlentities replaces the "<" & ">" with "&lt;" and "&gt;".
	//	We must put them back for "<br>" to work.
	$txt = str_ireplace("&lt;br&gt;", "<br>", $txt);

	return $txt;
}

function SaveText($t='') {
	if (strlen($t) == 0) return '';
	$t = str_ireplace("\r\n", "\n", $t);
	$t = str_ireplace("\n", '<br>', $t);
	return $t;
}

function SplitCSZ ($combined)
{
	// Not foolproof, but adequate.  Only works with US addresses.
	$n = "" . $combined;
	if ($n == "") return "||";

	$city = '';
	$state = '';
	$zip = '';

	$ary = explode(' ', $n);
	$c = count($ary);

	$zip = $ary[$c - 1];
	$zip = trim(str_replace("-", "", $zip));
	if (is_numeric($zip)) {
		$zip = $ary[$c - 1];
		$c = $c - 1;
	} else {
		$zip = "";
	}
	if ($c == 0) return "||" . $zip;

	$state = $ary[$c - 1];
	if (strlen($state) == 2) {
		$state = strtoupper($ary[$c - 1]);
		$c = $c - 1;
	} else {
		$state = "";
	}
	if ($c == 0) return "|" . $state . "|" . $zip;

	for ($i = 0; $i < $c - 1; $i++) {
		$city .= $ary[$i] . " ";
	}
	$city = trim(str_replace(",", "", $city));

	return $city . "|" . $state . "|" . $zip;
}

function SplitFullName ($combined_name='')
{
	// Returns 5 elements: Sal|First|Middle|Last|Gen

	$n = $combined_name;
	$n = trim(str_replace("  ", " ", $n));
	if ($n == "") return "||||";

	$sal = '';
	$gen = '';

	$ary = explode(' ', $n);

	// Check first element for salutation.
	$tst = strtoupper(trim(str_replace(".", "", $ary[0])));
	if ($tst == "MR" || $tst == "MS" || $tst == "MRS" || $tst == "DR" || $tst == "REV") {
		// First is sal.  Save it and blank the element.
		$sal = $ary[0];
		$ary[0] = '';
	}

	// Check for next to last element ending with comma.
	// If so, last element is generation/profession to be saved and blanked.
	$i = count($ary);
	if ($i > 1) {
		$tst = $ary[$i - 2];
		$tst = substr($tst, strlen($tst) -1, 1);
		if ($tst == ",") {
			// last element is gen/profession
			$gen = $ary[$i - 1];
			$ary[$i - 1] = '';
			$txt = $ary[$i - 2];
			$txt = substr($txt, 0, strlen($txt) - 1);
			$ary[$i - 2] = $txt;
		}
	}

	// reload array, removing blank elements.
	$ary2 = array();
	for ($i = 0; $i < count($ary); $i++) {
		if ($ary[$i] > '') $ary2[] = $ary[$i];
	}
	$ary = $ary2;
	if (count($ary) == 0) return $sal . "||||" . $gen;
	if (count($ary) == 1) return $sal . "|||" . $ary[0] . "|" . $gen;

	if (count($ary) == 2) {					// Assume 2 names: "John Doe".
		$name_first 	= $ary[0];
		$name_middle 	= '';
		$name_last  	= $ary[1];

	} elseif (count($ary) == 3) {			// Assume first, middle, last.
		$name_first 	= $ary[0];
		$name_middle 	= $ary[1];
		$name_last  	= $ary[2];

	} elseif (count($ary) == 4) {			// Assume combined first: "Mary Ann P. Doe"
		$name_first 	= $ary[0] . " " . $ary[1];
		$name_middle 	= $ary[2];
		$name_last  	= $ary[3];

	} else {
		// Unlikely, but split 2, 2, all the rest.
		$name_first		= $ary[0] . " " . $ary[1];
		$name_middle	= $ary[2] . " " . $ary[3];
		$name_last		= '';
		for ($i = 4; $i < count($ary) - 1; $i++) {
			$name_last = $ary[$i] . " ";
		}
		$name_last = trim($name_last);
	}

	return $sal . "|" . $name_first . "|" . $name_middle . "|" . $name_last . "|" . $gen;
}

function br2nl($str)
{
	// converts html new lines to plain text newlines.
	if (strlen($str) == 0) return '';
	while (strpos($str, "<br>") !== false) {
		$str = str_replace("<br>", "\r\n", $str);
	}
	while (strpos($str, "<br >") !== false) {
		$str = str_replace("<br >", "\r\n", $str);
	}
	while (strpos($str, "<br />") !== false) {
		$str = str_replace("<br />", "\r\n", $str);
	}
	while (strpos($str, "<br/>") !== false) {
		$str = str_replace("<br/>", "\r\n", $str);
	}
	return $str;
}


function SplitLine($str='', $maxlen=36, $use="html", $addleadingspace=true, $indent=false)
{
/*
	By far, the easiest way to limit line length for html output is to simply limit
	  the width of the control where it is displayed. Browsers will automatically
	  adjust the output to fit that width.
	The only practical use of this function's html output is to convert plain text
	  for that purpose. Only hard returns in the input are retained. It depends upon
	  the browser to otherwise limit line length.

	If the input contains HTML, function will force line feeds after </p>'s, </table>'s,
	  and other appropriate tags. All line feeds are converted to '\n's, all entities
	  are converted to the text equivalents, then all tags are stripped.
	THIS RESULTS IN LOSS OF ALMOST ALL HTML FORMATTING, EVEN IF HTML OUTPUT IS SELECTED.

	$use determines output format. Can be html, pdf, or something else.
	  If html, all line feeds are converted to '<br>', double-spaces to '&emsp;', and single
	    spaces to '&ensp;. Other entities are then converted to their html equivalents.
	  If pdf, output is plain text lines terminated by chr(13) + chr(10).
	  For everything else, output will be plain text with lines terminated by /n.

	$addleadingspace adds 2 blanks to beginning of 2nd and following lines.
	$indent adds 4 blanks to beginning of first line only.

	For html output, left and right padding and margins specified by styles are NOT
	  considered in the overall line length. There's just no easy way to do that.
	  If it's needed, see routine function PrintTable() in adiArchive.php. It contains
	  a way to convert an html table to plain text while maintaining the spacing. That
	  text can then be processed through this routine as "text", with $use set to html.
	  As of 09-02-2019, we do not have a routine to properly space the styles of <p>'s,
	  <ul>'s, <ol>'s, or <li>'s.
*/
	$use = strtolower($use);

	// Note that ReadPrep() does not strip tags. It only replaces html entities.
	// htmlentities ( string $string [, int $flags = ENT_COMPAT | ENT_HTML401
	//	[, string $encoding = ini_get("default_charset") [, bool $double_encode = TRUE ]]] ) : string

	$str = trim($str);
	if (strlen($str) == 0) return '';

	// Convert any html input to plain text.

	// Certain tags result in next line without a <br> being included.
	// This adds the <br> so that we add the break.
	while(strpos($str, "</div>") !== false) {
		$str = str_replace("</div>", "<br>", $str); }
	while(strpos($str, "</table>") !== false) {
		$str = str_replace("</table>", "<br>", $str); }
	while(strpos($str, "</tr>") !== false) {
		$str = str_replace("</tr>", "<br>", $str); }
	while(strpos($str, "</td>") !== false) {			// adds space after table cell so that
		$str = str_replace("</td>", " ", $str); } 		// line break can occur if needed
	while(strpos($str, "</p>") !== false) {
		$str = str_replace("</p>", "<br>", $str); }
	while(strpos($str, "</li>") !== false) {
		$str = str_replace("</li>", "<br>", $str); }
	while(strpos($str, "</ol>") !== false) {
		$str = str_replace("</ol>", "<br>", $str); }
	while(strpos($str, "</ul>") !== false) {
		$str = str_replace("</ul>", "<br>", $str); }

// NOTE: html_entities_decode(), called by ReadPrep, does not properly
//	convert &nbsp; so ReadPrep does it manually.

	$str = ReadPrep($str);
    $str = strip_tags($str);

	$a = explode("\n", $str);
	foreach ($a as $i => $v) {
		if (strlen(trim($v)) == 0) $a[$i] = '';
	}

	// remove any blank lines at top;
	$n = array();
	$beg = true;
	for($i=0; $i < count($a); $i++) {
		if ($beg && strlen($a[$i]) == 0) {
			// skip the line
		} else {
			$n[] = $a[$i];
			$beg = false;
		}
	}
	$a = $n;

	// remove any blank lines at bottom.
	$last = count($a);
	for ($i=count($a) - 1; $i > -1; $i--) {
		if (strlen($a[$i]) == 0) {
			$last = $i;
		} else {
			break;
		}
	}
	$n = array();
	for ($i = 0; $i < $last; $i++) {
		$n[] = $a[$i];
	}
	$a = $n;

	$hold = '';
	$n = array();
	for ($i = 0; $i < count($a); $i++) {
		if (strlen($a[$i]) == 0 && strlen($hold) == 0) {
			// don't copy, don't update hold
		} else {
			$n[] = $a[$i];
			$hold = $a[$i];
		}
	}
	$a = $n;

	foreach($a as $i => $ln) {
		$ln = trim($ln);
		if (strlen($ln) > $maxlen) {
			// break the line apart starting at maxlen and working backwards.
			$t = '';
			while (strlen($ln) > $maxlen) {
				// back up until space or punctuation mark is found
				for ($p=$maxlen; $p>-1; $p--) {
					$tst = substr($ln, $p, 1);
					if ($p == 0) {
						if ($addleadingspace && strlen($t) > 0) $t .= ' ';
						if ($indent && strlen($t) == 0) $t .= '  ';
						$t .= substr($ln, 0, $maxlen) . "\n";
						$ln = ltrim(substr($ln, $maxlen));
						break;
					} elseif ($tst == ' ') {
						if ($addleadingspace && strlen($t) > 0) $t .= ' ';
						if ($indent && strlen($t) == 0) $t .= '  ';
						$t .= rtrim(substr($ln, 0, $p)) . "\n";
						$ln = ltrim(substr($ln, $p+1));
						break;
					} elseif ($tst == ',' || $tst == '.' || $tst == ';' || $tst == ":") {
						if ($addleadingspace && strlen($t) > 0) $t .= ' ';
						if ($indent && strlen($t) == 0) $t .= '  ';
						$t .= rtrim(substr($ln, 0, $p+1)) . "\n";
						$ln = ltrim(substr($ln, $p+1));
						break;
					} // end of p = 0 or char is blank or punct.
				} // end of for
			} // end of while
			// add what's left in line.
			if ($addleadingspace && strlen($t) > 0) $t .= ' ';
			$a[$i] = $t . $ln;
		// end of line > max

		} else {
			if ($indent && strlen($a[$i]) > 0) $a[$i] = '  ' . $a[$i];
		}
	} // end of foreach line


	$str = implode("\n", $a);

	if ($use == "html") {
		while (strpos($str, "\n") !== false) {
			$str = str_replace("\n", "<br>", $str);
		}
		while (strpos($str, "  ") !== false) {
			$str = str_replace("  ", "&emsp;", $str);
		}
		while (strpos($str, " ") !== false) {
			$str = str_replace(" ", "&ensp;", $str);
		}
// CAUSES LOOP!
//		while (strpos($str, "&") !== false) {
//			$str = str_replace("&", "&amp;", $str);
//		}

		$str = htmlentities($str, ENT_QUOTES, "UTF-8", false);

	} else if ($use == "pfd") {
		while (strpos($str, "\n") !== false) {
			$str = str_replace("\n", chr(13) . chr(10), $str);
		}
	}
	return $str;
}

function SplitName ($combined_name='')
{
	// Returns 3 elements: First|Middle|Last

	$n = $combined_name;
	$n = trim(str_replace("  ", " ", $n));
	if ($n == "") return "||";

	$ary = explode(' ', $n);

	// Check first element for salutation.  If found, remove.
	$tst = strtoupper(trim(str_replace(".", "", $ary[0])));
	if ($tst == "MR" || $tst == "MS" || $tst == "MRS" || $tst == "DR" || $tst == "REV") {
		$ary[0] = '';
	}

	// Check the next-to-last element for ending with comma.
	// If so, last element is generation/profession to be removed.
	$i = count($ary);
	if ($i > 1) {
		$tst = $ary[$i - 2];
		if (strlen($tst) > 0) {
			$tst = substr($tst, strlen($tst) -1, 1);
			if ($tst == ",") $ary[$i -1] = '';
		}
	}

	// reload array, removing blank elements.
	$ary2 = array();
	for ($i = 0; $i < count($ary); $i++) {
		if ($ary[$i] > '') $ary2[] = $ary[$i];
	}
	$ary = $ary2;
	if (count($ary) == 0) return "||";
	if (count($ary) == 1) return "||" . $ary[0];

	if (count($ary) == 2) {					// Assume 2 names: "John Doe".
		$name_first 	= $ary[0];
		$name_middle 	= '';
		$name_last  	= $ary[1];

	} elseif (count($ary) == 3) {			// Assume first, middle, last.
		$name_first 	= $ary[0];
		$name_middle 	= $ary[1];
		$name_last  	= $ary[2];

	} elseif (count($ary) == 4) {			// Assume combined first: "Mary Ann P. Doe"
		$name_first 	= $ary[0] . " " . $ary[1];
		$name_middle 	= $ary[2];
		$name_last  	= $ary[3];

	} else {
		// Unlikely, but split 2, 2, all the rest.
		$name_first		= $ary[0] . " " . $ary[1];
		$name_middle	= $ary[2] . " " . $ary[3];
		$name_last		= '';
		for ($i = 4; $i < count($ary) - 1; $i++) {
			$name_last = $ary[$i] . " ";
		}
		$name_last = trim($name_last);
	}

	return $name_first . "|" . $name_middle . "|" . $name_last;
}

function TextToNumber($inp='')
{	// Use this function before writing form input values to database.

	if (!$inp > '')				return 0;
	$inp = '' . $inp;			// force to be a string.
	$inp = strtolower($inp);	// force to lower case.

	if ($inp == "(n/a)")		return 0;
	if ($inp == "(none)")		return 0;
	if ($inp == "(no data)")	return 0;

	$inp = str_replace('$', '', $inp);			// remove dollar sign
	$inp = str_replace(',', '', $inp);			// remove commas
	$inp = str_replace(' ', '', $inp);			// remove embedded blanks
	$inp = str_replace(')', '', $inp);			// replace paren negative notation
	$inp = str_replace('(', '-', $inp);			//   with leading minus sign
	$inp = trim($inp);							// remove leading/trailing blanks
	// Minus sign must be leading, never trailing.
	if (substr($inp, strlen($inp) - 1, 1) == "-") {
		$inp = "-" . substr($inp, 0, strlen($inp) - 1);
	}
//	$val = floatval($inp);

	if (is_numeric($inp)) return $inp;
	else return 0;

//	if (is_numeric($inp)) return strval($inp);  // DOES THIS WORK WITH NEGATIVE NUMBERS?
//	else return 0;								// any non-numeric characters cause return to be zero
}

function UserIP()
{
	if (getenv("HTTP_CLIENT_IP"))
		$ip = getenv("HTTP_CLIENT_IP");
	elseif(getenv("HTTP_X_FORWARDED_FOR"))
		$ip = getenv("HTTP_X_FORWARDED_FOR");
	elseif(getenv("REMOTE_ADDR"))
		$ip = getenv("REMOTE_ADDR");
	else $ip = "(Unknown)";
	return $ip;
}

function validEmail($email='', $calledby="(unknown)")
{
/*
	Validates an email address.
	Returns true if the email address is in proper format, is not a "faked" domain or
	  local name, the domain exists, and the domain is not for temporary email addresses.
	If email is bad, reason is loaded into sn_error.
*/
	$_SESSION['sn_error'] = '';
	$email = trim(strtolower($email));
	$isValid = true;
	if (strlen($email) == 0) return true;

	$atIndex = strrpos($email, "@");
	if (is_bool($atIndex) && !$atIndex) {
	$_SESSION['sn_error'] = "No '@'.";
	return false;
    }

	// Normally, these next tests are done by JavaScript onchange events. They
	//	are included here just to be sure.
	// Bad content arrays - add to these lists for repeat offenders.
	// If changes are made to these arrays, be sure that the same changes are
	//	 made to verifyEmail() in adiInclude.js.
	$baddoms = array(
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
	);
	$badlocals = array(
		// don't include "email" or "emails" in this list.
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
	);

// DOMAIN TESTS
	// everything after the "@"
	$domain = substr($email, $atIndex+1);
	$domainLen = strlen($domain);

	$loc = strrpos($domain, ".");
	if ($loc === false) {
		$_SESSION['sn_error'] = "No dot in domain.";
		return false;
	} else {
		$tst = substr($domain, 0, $loc);
/*
	This test was dropped on 11/09/2022
		if ($tst == "53") {
			// this is valid for Fifth Third bank.
		} elseif (is_numeric($tst)) {
			// trap "123", "9876", etc.
			$_SESSION['sn_error'] = "Probably faked domain. "
				. "Contact Tech Support if you know it to be accurate.";
			return false;
		}
*/
	}

	if (strpos($domain, "..") !== false) {
		// domain part has two consecutive dots
		$_SESSION['sn_error'] = "Domain has consecutive dots.";
		return false;
	}
	if ($domainLen < 1 || $domainLen > 255) {
	// domain part length error
	    if ($domainLen < 1) $_SESSION['sn_error'] = "Domain name missing.";
		else $_SESSION['sn_error'] = "Domain name too long.";
	    return false;
	}
	if ($domain == "resaledocpro.com") {
		if (isset($_SESSION['sn_user_email'])
		 && strpos($_SESSION['sn_user_email'], "resaledocpro.com") === false) {
			$_SESSION['sn_error'] = "That email cannot be used here.";
			return false;
		}
	}

	// test for comcast and att
	if ($domain == "att.com" || $domain == "comcast.com") {
		$_SESSION['sn_error'] = "That address should be '.net', not '.com'.";
		return false;
	}

    // test each dotted part of domain, except for last, for being in faked domain list.
	$a = explode(".", $domain);
	$c = count($a);
	for ($i = 0; $i < $c-1; $i++) {
		$tst = $a[$i];
		if ($tst == "email" || $tst == "emails") {
			if ($c > 2) {
				// let it go through.
				// "no.email", "ukn.email", etc. will be caught by other dot part.
			} else {
			$_SESSION['sn_error'] = "Faked domain.";
			return false;
			}
		} elseif (in_array($tst, $baddoms)) {
		$_SESSION['sn_error'] = "Faked domain.";
		return false;
		}
    } // end of for

// LOCAL NAME TESTS
    $local = substr($email, 0, $atIndex);
	$localLen = strlen($local);

	if ($localLen < 1 || $localLen > 64) {
    // local part length error
        if ($localLen < 1) $_SESSION['sn_error'] = "Local name missing.";
	else $_SESSION['sn_error'] = "Local name too long.";
        return false;
    }
	if ($local[0] == '.' || $local[$localLen-1] == '.') {
	// local part starts or ends with '.'
		$_SESSION['sn_error'] = "Local part starts or ends with '.'";
		return false;
    }
    if (preg_match('/\\.\\./', $local)) {
		// local part has two consecutive dots
		$_SESSION['sn_error'] = "Local part has consecutive dots.";
		return false;
    }
    if (!preg_match('/^[A-Za-z0-9\\-\\.]+$/', $domain)) {
		// character not valid in domain part
		$_SESSION['sn_error'] = "Invalid character in local part.";
		return false;
    }
    if (!preg_match('/^(\\\\.|[A-Za-z0-9!#%&`_=\\/$\'*+?^{}|~.-])+$/',
                 str_replace("\\\\","",$local))
     && !preg_match('/^"(\\\\"|[^"])+"$/', str_replace("\\\\","",$local))) {
		// character not valid in local part unless local part is quoted
		$_SESSION['sn_error'] = "Local part has characters that must be quoted.";
		return false;
	}

	// test for local part being numeric. (faked)
/*	 dropped 2022-07-22
	if (is_numeric($local)) {
	$_SESSION['sn_error'] = "Faked local name.";
	return false;
	}
*/
    // test each dotted part of local name for being in faked local names list.
	$a = explode(".", $local);
	foreach ($a as $tst) {
		if (in_array($tst, $badlocals)) {
		$_SESSION['sn_error'] = "Faked local name.";
		return false;
	    }
	}

    if (!checkdnsrr($domain, "MX")) {
		// no MX record found for domain in DNS
		$_SESSION['sn_error'] = "Domain does not handle email.";
		return false;
	}

    // validate not temp or blocked email domain
    $conn2 = ConnectDB();
    $sql2 = 'SELECT domain_type FROM domains '
	.	'WHERE domain = "' . $domain . '"';
    $qry2 = mysqli_query($conn2, $sql2);
    if (!$qry2) {
	trigger_error("Failed when checking for temporary email domain:\n"
		. "  Error: " . mysqli_error($conn2) . "\n  SQL: " . $sql2 . "\n"
		. "Called by " . $calledby);
	mysqli_close($conn2);
	return true;
    }
    if (mysqli_num_rows($qry2) == 0) {
	// not a public, blocked, or temp domain.
	mysqli_free_result($qry2);
	    mysqli_close($conn2);
	return true;

    } else {
        $row2 = mysqli_fetch_row($qry2);
	mysqli_free_result($qry2);
	    mysqli_close($conn2);
	if ($row2[0] == "T") {
		$_SESSION['sn_error'] = "Temporary/disposable email accounts are not allowed.";
	} elseif ($row2[0] == "B") {
		$_SESSION['sn_error'] = "Emails to domain '" . $dom . "' are blocked.";
	}
	if (strlen($_SESSION['sn_error']) > 0) {
		return false;
	    } else {
		return true;
	    }
    } // end of row returned
} // end of validEmail()

function validPhone($txt)
{
	// Convert this to a regular expression test with preg_match($, re)
	$reg = '/^([\(]{1}[2-9]{1}[0-9]{2}[\)]{1}[ ]{1}[2-9]{1}[0-9]{2}[\-]{1}[0-9]{4})$/';
	$test = substr($txt,0,14);
	$ln = strlen($txt);

	if ($ln < 14) return false;
	if ($ln == 14) {
		if (preg_match($reg, $test) > 0) return true;
		else return false;
	}
	if ($ln < 18) return false;

	if (preg_match($reg, $test) == 0) return false;
	if (substr($txt, 14, 3) == " x " && is_numeric(substr($txt, 18))) return true;

	return false;
}


function validZip($zip_postal='', $country_code=840)
{

	if ($zip_postal == '') 	return false;
	$zip_postal = strtoupper($zip_postal);

	if ($country_code == 0)	return false;

	$ZIPREG=array(
		840 =>"^\d{5}([\-]?\d{4})?$",							// USA
		826 =>"^(GIR|[A-Z]\d[A-Z\d]??|[A-Z]{2}\d[A-Z\d]??)[ ]??(\d[A-Z]{2})$",	// United Kingdom
		276 =>"\b((?:0[1-46-9]\d{3})|(?:[1-357-9]\d{4})|(?:[4][0-24-9]\d{3})|(?:[6][013-9]\d{3}))\b",	// Germany
		124 =>"^([ABCEGHJKLMNPRSTVXY]\d[ABCEGHJKLMNPRSTVWXYZ])\ {0,1}(\d[ABCEGHJKLMNPRSTVWXYZ]\d)$",	// Canada
		250 =>"^(F-)?((2[A|B])|[0-9]{2})[0-9]{3}$",				// France
		380 =>"^(V-|I-)?[0-9]{5}$",								// Italy
		 36 =>"^(0[289][0-9]{2})|([1345689][0-9]{3})|(2[0-8][0-9]{2})|(290[0-9])|(291[0-4])|(7[0-4][0-9]{2})|(7[8-9][0-9]{2})$",	// Australia
		528 =>"^[1-9][0-9]{3}\s?([a-zA-Z]{2})?$",				// Netherlands
		724 =>"^([1-9]{2}|[0-9][1-9]|[1-9][0-9])[0-9]{3}$",		// Spain
		208 =>"^([D-d][K-k])?( |-)?[1-9]{1}[0-9]{3}$",			// Denmark
		752 =>"^(s-|S-){0,1}[0-9]{3}\s?[0-9]{2}$",				// Sweden
		 56 =>"^[1-9]{1}[0-9]{3}$"								// Belguim
	);

	if ($ZIPREG[$country_code]) {

		if (!preg_match("/".$ZIPREG[$country_code]."/i",$zip_postal)){
			//Validation failed, provided zip/postal code is not valid.
			return false;
		} else {
			//Validation passed, provided zip/postal code is valid.
			return true;
		}

	} else {
		// Validation not available.  We must assume it is correct
		return true;
	}
}

function YNU($val='')
{
	if (strlen($val) == 0) return "(No Data)";

	switch ($val) {
		case "Y": return "Yes";
		case "N": return "No";
		case "U": return "No Representation";
		case "A": return "Not Applicable";
		default:  return "ERROR!";
	}
}

function ZipContents($f="")
{
	// returns an array containg the file names and sizes in a .zip file, or false.
	// file size is returned in Kb.

	global $err;

	if (!$f > '') {
		$err = "Function ZipContents: No zip file provided.";
		return false;
	}

	if (!is_file($f)) {
		$err = "Function ZipContents: Zip file " . $f . " does not exist.";
		clearstatcache(true);
		return false;
	}
	clearstatcache(true);

	$a = array();
	$za = new ZipArchive();
	$res = $za->open($f);
	if ($res) {
		$i=0;
		while(!empty($za->statIndex($i)['name'])) {
		   $a[] = array($za->statIndex($i)['name'], round($za->statIndex($i)['size'] / 1024, 1));
		   $i++;
		}
	} else {
		$err = "Function ZipContents: Could not open zip file " . $f . ".";
		return false;
	}

//	die(print_r($a, true));

	$za->close();
	return $a;
}

function ZipExtract($infile="", $outpath="", $delfiles=false)
{
/*
	Extracts the files in zip file $infile to folder $outpath.  If $outpath
	does not exist, it is recursively created.  $outpath must NOT end in "/".

	IF $delfiles IS TRUE, ALL FILES AND SUBFOLDERS IN THE OUTPUT PATH ARE DELETED!
	USE TRUE HERE VERY CAREFULLY! (That's why the default is false.)  Logic tests
	for path being at least 3 levels from the root or deletion is not allowed.

	Returns true if successful, false if not. If unsuccessful, $err contains reason.
*/
	global $err;

	if (!$infile > '') {
		$err = "Function ZipExtract: No zip file provided.";
		return false;
	}
	if (!$outpath > '') {
		$err = "Function ZipExtract: No output path provided.";
		return false;
	}
	if (!file_exists($infile)) {
		trigger_error("Function ZipExtract: File " . $infile . " does not exist. "
			. "Outpath was " . $outpath);
		$err = "Function ZipExtract: File " . $infile . " does not exist.";
		clearstatcache(true);
		return false;
	}
	clearstatcache(true);

	if ($delfiles && file_exists($outpath)) {
		if (!is_dir($outpath)) {
			$err = "Function ZipExtract: Output path " . $outpath . " is not a folder.";
			trigger_error($err . " Infile was " . $infile);
			clearstatcache(true);
			return false;
		}

		$c = explode("/", $outpath);
		if ($c < 4 || strlen($outpath) < 10) {
			$err = "Function ZipExtract: Output folder " . $outpath . " is too close to drive root.";
			trigger_error($err);
			return false;
		}

		$files = glob($outpath . '/*'); 	// get all file names
		foreach($files as $file) { 			// iterate files & delete them
			if (is_file($file)) {
				if (!unlink($file)) {
					$err = "Function ZipExtract: Could not delete old file " . $file . " from output folder.";
					trigger_error($err);
					return false;
				}
			}
			clearstatcache(true);
		}
	}
	clearstatcache(true);

	if (!is_dir($outpath)) {
		if (!mkdir($outpath, 0777, true)) {
			$err = "Function ZipExtract: Could not create output folder " . $outpath . ".";
			trigger_error($err . " Input file was " . $infile);
			return false;
		}
	}

	if (!file_exists($outpath)) {
		$err = "Function ZipExtract: Output folder " . $outpath . " does not exist.";
		trigger_error($err . " Input file was " . $infile);
		return false;
	}
	clearstatcache(true);

	$zip = new ZipArchive;
	$resource = $zip->open($infile);
	if ($resource !== TRUE) {
		$err = "Function ZipExtract: Could not open zip file " . $infile . ".";
		trigger_error($err);
		return false;
	}

	if ($zip->extractTo($outpath) !== TRUE) {
		$err = "Function ZipExtract: Failed to extract files from " . $infile . " to " . $outpath . ".";
		trigger_error($err);
		$zip->close();
		return false;
	} else {
		$zip->close();
		return true;
	}
}

?>