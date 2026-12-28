<?php
	$adminpath="/enjftfxb/www.enjoyliving.at";
if ($HTTP_HOST=="www.indigo-kids.net") {
	html_start();
	echo"<meta http-equiv=\"refresh\" content=\"0; URL=/ind/index.php\" />";
	html_end();
}
elseif ($HTTP_HOST=="www.guenta.at") {
	html_start();
	include ("$adminpath/telering/count.php"); 
	echo"<meta http-equiv=\"refresh\" content=\"0; URL=http://www.telering.at\" />";
        html_end();
}
elseif ($HTTP_HOST=="www.tsrm.at") {
	html_start();
	echo"<meta http-equiv=\"refresh\" content=\"0; URL=http://www.trmr.at\" />";
        html_end();
}

elseif ($HTTP_HOST=="www.günta.at") {
	html_start();
	include ("$adminpath/telering/count.php"); 
	echo"<meta http-equiv=\"refresh\" content=\"0; URL=http://www.telering.at\" />";
        html_end();
}
elseif ($HTTP_HOST=="www.tonninger.eu") {
	header("HTTP/1.1 301 Moved Permanently"); 
	header("Location: http://www.trmr.at"); 
	header("Connection: close"); 
}

elseif ($HTTP_HOST=="www.enjoyliving.at") {
	header("HTTP/1.1 301 Moved Permanently"); 
	header("Location: http://www.enjoyliving.at/page/start.php"); 
	header("Connection: close"); 
}
elseif ($HTTP_HOST=="www.virag-keg.com") {
	html_start();
	echo"<meta http-equiv=\"refresh\" content=\"0; URL=/mangoo/index.php\" />";
        html_end();
}
elseif ($HTTP_HOST=="www.gesundeseiten.at") {
	header("HTTP/1.1 301 Moved Permanently"); 
	header("Location: http://www.gesundeseiten.at/gesundeseiten/"); 
	header("Connection: close"); 
}
elseif ($HTTP_HOST=="www.gesundheitsverzeichnis.at") {
	header("HTTP/1.1 301 Moved Permanently"); 
	header("Location: http://www.gesundeseiten.at/gesundeseiten/"); 
	header("Connection: close"); 
}
elseif ($HTTP_HOST=="www.gesundheitsverzeichnis.com") {
	header("HTTP/1.1 301 Moved Permanently"); 
	header("Location: http://www.gesundeseiten.at/gesundeseiten/"); 
	header("Connection: close"); 
}
elseif ($HTTP_HOST=="www.gesundeseiten.com") {
	header("HTTP/1.1 301 Moved Permanently"); 
	header("Location: http://www.gesundeseiten.at/gesundeseiten/"); 
	header("Connection: close"); 
}
elseif ($HTTP_HOST=="www.gesundheitskalender.at") {
	header("HTTP/1.1 301 Moved Permanently"); 
	header("Location: http://www.gesundeseiten.at/gesundeseiten-kalender"); 
	header("Connection: close"); 
}
elseif ($HTTP_HOST=="www.gesundheitsangebote.at") {
	header("HTTP/1.1 301 Moved Permanently"); 
	header("Location: http://www.gesundeseiten.at/gesundeseiten-angebote"); 
	header("Connection: close"); 
}
else {
$vari = str_replace ( ".enjoyliving.at", "", $HTTP_HOST );
if ($vari=="http://" or $vari=="$HTTP_HOST")
#echo"$vari $HTTP_HOST";
{


$vari1 = str_replace ( ".gesundeseiten.at", "", $HTTP_HOST );
if ($vari1=="http://" or $vari1=="$HTTP_HOST")
{
header("HTTP/1.1 301 Moved Permanently"); 
header("Location: /page/start.php"); 
header("Connection: close"); 
}else{
header("HTTP/1.1 301 Moved Permanently"); 
header("Location: /page/guide/basic.php?page=1&fid=$vari1"); 
header("Connection: close"); 
}

}else{
header("HTTP/1.1 301 Moved Permanently"); 
header("Location: /page/guide/basic.php?page=1&fid=$vari"); 
header("Connection: close"); 
}
}

function html_start() {
?>

<html>
<head>
<TITLE>Gesundheitsportal für Alternativmedizin und Wohlbefinden</TITLE>
<META name="verify-v1" content="HuD6zJMdof0N29smdF5IIdaFsQR0UAJsfPy7Y0pzUeY=" /> 
<META NAME="robots" CONTENT="index,follow">
<META NAME="revisit-after" CONTENT="3 Days">
<meta property="fb:admins" content="1175946733" />
</head><body bgcolor="#FFFFFF" text="#000000">

<?php
}

function html_end() {

?>

</body>
</html>

<?php

exit;

}
?>
