<?php
require_once "../../../init.php";
require_once "../../../includes/modulefunctions.php";
require_once "directadmin_license.php";

$result=mysql_fetch_assoc(mysql_query("select * from tbladdonmodules where module='directadmin_license' and setting='externalapikey'"));
$apikey=$result["value"];

function InitializeAPIGlobals(){
	$systemurl = mysql_fetch_assoc(mysql_query("SELECT * FROM tblconfiguration WHERE setting = 'SystemURL'"));
	$GLOBALS['WHMCS_SYSTEMURL']=$systemurl["value"];
	$systemsslurl = mysql_fetch_assoc(mysql_query("SELECT * FROM tblconfiguration WHERE setting = 'SystemSSLURL'"));
	$GLOBALS['WHMCS_SYSTEMURL']=$systemurl["value"];
	if (strstr($GLOBALS['WHMCS_SYSTEMURL'], 'bilrom')) {
		$GLOBALS['WHMCS_SYSTEM']='bilrom';
	}
	elseif (strstr($GLOBALS['WHMCS_SYSTEMURL'], 'alastyr')) {
		$GLOBALS['WHMCS_SYSTEM']='alastyr';
	
	}
}

function GetProductID($licensetype){
	$sonuc=directadmin_license_apicall("products.php", "GET");
	$sonuc=trim($sonuc);
	$sonucarr=explode(PHP_EOL, $sonuc);
	foreach($sonucarr as $value){
		if (stristr($value, $licensetype)){
			$pidarr=explode("=", $value);
			$pid=$pidarr[0];
		}
	}
	return $pid;
}

if ($apikey == $_GET["apikey"]){
	InitializeAPIGlobals();
	$p=$_GET["p"];
	if ($p == "new_license"){
		$licensetype=$_POST["licensetype"];
		$os=$_POST["os"];
		$hostname=$_POST["hostname"];
		$name=$GLOBALS['WHMCS_SYSTEM'];
		$serviceid=$_POST["serviceid"];
		$licenseip=$_POST["ip"];
		$params=ModuleBuildParams($serviceid);
		$pid=GetProductID($licensetype);
		$sorgu=mysql_query("select * from directadmin_license_list where licensestatus='0' limit 1");
		if (mysql_num_rows($sorgu) > 0){
			$license=mysql_fetch_assoc($sorgu);
				$sonuc=directadmin_license_updateip($license["lid"], $licenseip, "1");
			if (strstr($sonuc, "result=OK")){
				mysql_query("update directadmin_license_list set licensestatus='1' where lid='" . $license["lid"] . "'");
				$sonuc=directadmin_license_updateos($license["lid"], $os, "1");
			}
		}else{
			$sonuc=directadmin_license_createlicense($licenseip, $hostname, $os, $pid, $name, "1");
		}
		$lisansson=mysql_fetch_assoc(mysql_query("select * from directadmin_license_list where ip='" . $licenseip . "'"));
		$sonuc.="result=OK&reason=success&p=$p&licensetype=$licensetype&serviceid=$serviceid&licenseip=$licenseip&lid=" . $lisansson["lid"];
		print $sonuc;
	}
}else {
	echo 'Wrong api key!';
}
?>