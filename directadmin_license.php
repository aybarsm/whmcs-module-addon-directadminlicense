<?php
if ( !defined( "WHMCS" ) )
    die( "Bu dosyaya doğrudan erişim izni bulunmamaktadır." );

	$systemurl = mysql_fetch_assoc(mysql_query("SELECT * FROM tblconfiguration WHERE setting = 'SystemURL'"));
	$GLOBALS['WHMCS_SYSTEMURL']=$systemurl["value"];
	$systemsslurl = mysql_fetch_assoc(mysql_query("SELECT * FROM tblconfiguration WHERE setting = 'SystemSSLURL'"));
	$GLOBALS['WHMCS_SYSTEMURL']=$systemurl["value"];
	if (strstr($GLOBALS['WHMCS_SYSTEMURL'], 'bilrom')) {
		$GLOBALS['WHMCS_SYSTEM']='bilrom';