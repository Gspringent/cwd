<?php
include_once("adiInclude.php");

/*
	08-08-2024 - Replaced ADI emails with new ones.
*/

$max = $_GET['max'];

?>

<!DOCTYPE HTML>
<html lang="en">
<head>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Mulish:ital,wght@0,200..1000;1,200..1000&display=swap" rel="stylesheet">
<meta name="viewport" content="width=device-width, initial-scale=1">
 <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">



<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
<meta http-equiv="Expires" content="0">
<meta name="ROBOTS" content="NOINDEX,NOFOLLOW">
<meta http-equiv="Cache-control" content="no-cache">

<title>Uploading Help</title>

<link rel="stylesheet" href="adi.css?random=<?php echo rand();?>" type="text/css">

</head>

<body>
<div class="container">
<form action="adiDocUploadHelp.php" method="POST">
<?php PageHeader("Document Uploading Help", "N");?>

<p>Not all customers have all programs, so it is strongly suggested that only .pdf files be uploaded.  You can, however, upload any of the following types:</p>
<table style="width: 99%; border-style: none; border-spacing: 5px; padding: 0px">
<tr><td style="width: 20px">&nbsp;</td><td>.pdf</td><td>Adobe<sup>&reg;</sup> PDF (recommended)</td></tr>
<tr><td>&nbsp;</td><td>.jpg or .jpeg</td><td>JPEG Files</td></tr>
<tr><td>&nbsp;</td><td>.tif or .tiff</td><td>Tag Image Format</td></tr>
<tr><td>&nbsp;</td><td>.doc or .docx</td><td>Microsoft Word<sup>&reg;</sup></td></tr>
<tr><td>&nbsp;</td><td>.xls or .xlsx</td><td>Microsoft Excel<sup>&reg;</sup></td></tr>
<tr><td>&nbsp;</td><td>.rtf</td><td>Rich Text Format (WordPad)</td></tr>
<tr><td>&nbsp;</td><td>.txt</td><td>Plain Text (Notepad)</td></tr>
</table>

<p>All other types must be converted to one of the above formats.  Free software that can "print" to a .pdf file is available online.  We recommend <a href="http://www.pdf995.com" target="_blank">PDF995</a>.</p>
<p>No file larger than <?php echo number_format($max, 1);?> megabytes can be uploaded.  This should be adequate for documents up to approximately 500 pages.  If your file is larger than that, see if it can be re-scanned or re-created at a lower resolution.  If this cannot be done, try splitting the document into two or three parts.</p>
<p><b><i>Check the size of large document files before trying to upload them.</i></b>&nbsp;The system must upload the file before it can determine the size.  If it's too large, it will be a waste of time because it will cause an error.</p>
<p>Email <a href="mailto: support@resaledocpro.com?subject=Question%20regarding%20uploading%20files.">Tech Support</a> if you have issues or questions.</p>
<p style="text-align:center"><input type="button" value="Close" onclick="window.close()" /></p>

</form>
 <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</div>
</body>

</html>
