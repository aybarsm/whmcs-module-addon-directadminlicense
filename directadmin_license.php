<?php
if ( !defined( "WHMCS" ) )
    die( "Bu dosyaya doğrudan erişim izni bulunmamaktadır." );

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

 function directadmin_license_between($beg, $end, $str) {
    $a = explode($beg, $str, 2);
    $b = explode($end, $a[1]);
    return $b[0]; 
}

function directadmin_license_config() {
    $configarray = array(
        "name" => "Directadmin License API",
        "description" => "DirectAdmin - WHMCS Lisans Otomasyonu",
        "version" => "1.0",
        "author" => "bilrom.com",
        "language" => "turkish",
        "fields" => array(
			"cid" => array ( "FriendlyName" => "Client ID", "Type" => "text", "Size" => "30" ),
			"password" => array ( "FriendlyName" => "Client Password", "Type" => "password", "Size" => "30" ),
            "apiurl" => array ( "FriendlyName" => "API URL", "Type" => "text", "Size" => "50" ),
			"externalapikey" => array ( "FriendlyName" => "API Key for External Use", "Type" => "password", "Size" => "50" ),
        ) );
    return $configarray;
}

function directadmin_license_activate() {
	$query = "CREATE TABLE IF NOT EXISTS `directadmin_license_list`(
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `lid` varchar(15) NOT NULL,
  `ip` varchar(30) NOT NULL,
  `active` enum('Y','N') NOT NULL DEFAULT 'N',
  `verified` enum('Y','N') NOT NULL DEFAULT 'N',
  `productname` text,
  `licensetype` varchar(15) NULL,
  `os` varchar(30) NOT NULL,
  `nameinlicense` text,
  `canmakepayment` enum('Y','N') NOT NULL DEFAULT 'Y',
  `expiry` date DEFAULT NULL,
  `updates` date DEFAULT NULL,
  `start` date DEFAULT NULL,
  `hidden` enum('0','1') NOT NULL DEFAULT '0',
  `licensestatus` enum('0','1','2') NOT NULL DEFAULT '0')";
	full_query($query);
}

function directadmin_license_apicall($CallPage, $method='', $data='', $referer=''){
	$result=mysql_fetch_assoc(mysql_query("select * from tbladdonmodules where module='directadmin_license' and setting='cid'"));
	$modulesettings["cid"]=$result["value"];
	$result=mysql_fetch_assoc(mysql_query("select * from tbladdonmodules where module='directadmin_license' and setting='password'"));
	$modulesettings["cid_password"]=$result["value"];
	$result=mysql_fetch_assoc(mysql_query("select * from tbladdonmodules where module='directadmin_license' and setting='apiurl'"));
	$modulesettings["apiurl"]=$result["value"];
	$ch = curl_init();
	if ($CallPage == "CreateLicense"){
		$data.="&id=" . $modulesettings["cid"] . "&password=" . $modulesettings["cid_password"];
		curl_setopt($ch, CURLOPT_URL, "https://www.directadmin.com/cgi-bin/createlicense");
	}else {
		curl_setopt($ch, CURLOPT_URL, $modulesettings["apiurl"] . $CallPage);
		curl_setopt($ch, CURLOPT_USERPWD, $modulesettings["cid"] . ":" . $modulesettings["cid_password"]);
	}
	
	curl_setopt($ch, CURLOPT_TIMEOUT, 100);
	curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
	if ($referer != ""){
		curl_setopt($ch, CURLOPT_REFERER, $referer);
	}
	if ($method == "POST"){
		curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
		curl_setopt($ch, CURLOPT_POST, 1);
	}
	$sonuc=curl_exec($ch);
	if (!empty($sonuc)){
		curl_close($ch);
	}else {
		$sonuc="HATA: " . curl_error($ch);
	}
	return $sonuc;
}

function directadmin_license_deactivate() {
}

function directadmin_license_upgrade( $vars ) {
}

function directadmin_license_updateip($lid, $newip, $api) {
	$apiresult="";
	$license=mysql_fetch_assoc(mysql_query("select * from directadmin_license_list where lid='" . $lid . "'"));
	if ($newip == $license["ip"]){
		$apiresult="result=ERR&reason=ip_is_same";
		$GLOBALS["donusmesaji"]="HATA - IP Guncelleme: Girilen IP bilgisi, eski IP bilgisi ile ayni. Degisiklik gerceklestirilmedi!";
	}
	$checkip=explode(".", $newip);
	if (!is_array($checkip)){
		$apiresult="result=ERR&reason=invalid_ip";
		$GLOBALS["donusmesaji"]="HATA - IP Guncelleme: Gecersiz IP bilgisi. Degisiklik gerceklestirilmedi!";
	}elseif (count($checkip) != 4){
		$apiresult="result=ERR&reason=invalid_ip";
		$GLOBALS["donusmesaji"]="HATA - IP Guncelleme: Gecersiz IP bilgisi. Degisiklik gerceklestirilmedi!";
	}
	
	if (empty($GLOBALS["donusmesaji"])){
		$sonuc=directadmin_license_apicall("special.php?lid=" . $lid, "POST", "saveip=PleaseUpdateIP&ip=" . $newip);
		if (strstr($sonuc, "error=0")){
			$GLOBALS["donusmesaji"]="OK : " . $lid . " ID'li lisans IP'si " . $newip . " olarak degistirildi.";
			$apiresult="result=OK&reason=success";
			mysql_query("update directadmin_license_list set ip='" . $newip . "' where lid='" . $lid . "'");
		}else {
			$apiresult="result=ERR&reason=api_error-" . $sonuc;
			$GLOBALS["donusmesaji"]="HATA - API HATASI: " . $sonuc;
		}
	}
	
	if ($api == "1"){
		return $apiresult;
	}else {
		return $GLOBALS["donusmesaji"];
	}
}

function directadmin_license_updateos($lid, $os, $api) {
	$apiresult="";
	
	if (empty($GLOBALS["donusmesaji"])){
		$sonuc=directadmin_license_apicall("special.php?lid=" . $lid, "POST", "saveos=PleaseUpdateOS&os=" . $os);
		if (strstr($sonuc, "error=0")){
			$GLOBALS["donusmesaji"]="OK : " . $lid . " ID'li lisans OS bilgisi " . $os . " olarak degistirildi.";
			$apiresult="result=OK&reason=success";
			mysql_query("update directadmin_license_list set os='" . $os . "' where lid='" . $lid . "'");
		}else {
			$apiresult="result=ERR&reason=api_error-" . $sonuc;
			$GLOBALS["donusmesaji"]="HATA - API HATASI: " . $sonuc;
		}
	}
	
	if ($api == "1"){
		return $apiresult;
	}else {
		return $GLOBALS["donusmesaji"];
	}
}

function directadmin_license_createlicense($ip, $hostname, $os, $pid, $name, $api) {
	$apiresult="";
	if ($ip == "" || $hostname == "" || $os == "" || $pid == ""){
		$apiresult="result=ERR&reason=parameters_are_wrong";
		$GLOBALS["donusmesaji"]="HATA - Yeni Lisans: Parametreler hatali!";
	}else{
		$checkip=explode(".", $ip);
		if (!is_array($checkip)){
			$apiresult="result=ERR&reason=invalid_ip";
			$GLOBALS["donusmesaji"]="HATA - Yeni Lisans: Gecersiz IP bilgisi. Yeni lisans olusuturulmadi!";
		}elseif (count($checkip) != 4){
			$apiresult="result=ERR&reason=invalid_ip";
			$GLOBALS["donusmesaji"]="HATA - Yeni Lisans: Gecersiz IP bilgisi. Yeni lisans olusuturulmadi!";
		}else {
			$license=mysql_query("select * from directadmin_license_list where ip='" . $ip . "' and expiry > NOW() - INTERVAL 2 DAY");
			if (mysql_num_rows($license) != 0){
				$apiresult="result=ERR&reason=license_exists_for_ip";
				$GLOBALS["donusmesaji"]="HATA - Yeni Lisans: $ip ye tanımlı lisans mevcut!";
			}
		}
	}
	
	if ($name=""){
		$name=$GLOBALS['WHMCS_SYSTEM'];
	}
		
	if (empty($GLOBALS["donusmesaji"])){
		$postdata="api=1&payment=balance&pass1=Pass&pass2=Pass&username=admin&email=admin@" . $GLOBALS['WHMCS_SYSTEM']. ".com&admin_pass1=Pass&admin_pass2=Pass";
		$postdata.="&ns1=ns1." . $GLOBALS['WHMCS_SYSTEM']. ".com&ns2=ns2." . $GLOBALS['WHMCS_SYSTEM']. ".com&ns_on_server=yes&ns1ip=0.0.0.0&ns2ip=0.0.0.0";
		$postdata.="&ip=" . $ip . "&domain=" . $hostname . "&os=" . $os . "&pid=" . $pid . "&name=" . $name;
		$sonuc=directadmin_license_apicall("CreateLicense", "POST", $postdata, "https://www.directadmin.com/clients/createlicense.php");
		if (strstr($sonuc, "error=0")){
			$apiresult="result=OK&reason=success";
			directadmin_license_synchronizelicenses();
		}else {
			$apiresult="result=ERR&reason=api_error-" . $sonuc;
			$GLOBALS["donusmesaji"]="HATA - API HATASI: " . $sonuc;
		}
		directadmin_license_synchronizelicenses();
	}
	if ($api == "1"){
		return $apiresult;
	}else {
		return $GLOBALS["donusmesaji"];
	}
}

function directadmin_license_getoslist() {
	$sonuc=directadmin_license_apicall("os_list.php?active=yes", "GET");
	$sonucarr=explode(PHP_EOL, $sonuc);
	$oslist='<select name="os" id="os">';
	foreach($sonucarr as $value){
		if (!empty($value)){
			$osdet=explode("=", $value);
			$oslist.='<option value="' . $osdet[0] . '">' . $osdet[1] . '</option>';
		}
	}
	$oslist.='</select>';
	return $oslist;
}

function directadmin_license_productlist() {
	$sonuc=directadmin_license_apicall("products.php", "GET");
	$sonuc=trim($sonuc);
	$sonucarr=explode(PHP_EOL, $sonuc);
	$productlist='<select name="pid" id="pid">';
	foreach($sonucarr as $value){
		if (!empty($value)){
			$productdet=explode("=", $value);
			$productlist.='<option value="' . $productdet[0] . '">' . $productdet[1] . '</option>';
		}
	}
	$productlist.='</select>';
	return $productlist;
}

function directadmin_license_synchronizelicenses() {
	$sonuc=directadmin_license_apicall("list.php", "GET");
	$sonucarr=explode(PHP_EOL, $sonuc);
		for ($i = 0, $size = count($sonucarr)-1; $i < $size; $i++) {
			$licensearr=explode("&", $sonucarr[$i]);
				foreach ($licensearr as $licensedet) {
					$licensedetarr=explode("=", $licensedet);
					$license[$licensedetarr[0]]=$licensedetarr[1];
				}
			$result=mysql_query("select * from directadmin_license_list where lid='" . $license["lid"] . "'");
				if (!mysql_num_rows($result) > 0){
					$sorgu="INSERT INTO directadmin_license_list (lid, ip, active, verified, productname, expiry, updates, start, os, nameinlicense, canmakepayment, licensestatus) VALUES 
					(
					'" . $license["lid"] . "', 
					'" . $license["ip"] . "', 
					'" . $license["active"] . "', 
					'" . $license["verified"] . "', 
					'" . $license["productname"] . "', 
					'" . date("Y-m-d", $license["expiry"]) . "', 
					'" . date("Y-m-d", $license["updates"]) . "', 
					'" . date("Y-m-d", $license["start"]) . "', 
					'" . $license["os"] . "', 
					'" . $license["nameinlicense"] . "', 
					'" . $license["canmakepayment"] . "', 
					'1'
					)";
				}else {
					$sorgu="UPDATE directadmin_license_list SET
					ip='" . $license["ip"] . "', 
					active='" . $license["active"] . "', 
					verified='" . $license["verified"] . "', 
					productname='" . $license["productname"] . "', 
					expiry='" . date("Y-m-d", $license["expiry"]) . "', 
					updates='" . date("Y-m-d", $license["updates"]) . "', 
					start='" . date("Y-m-d", $license["start"]) . "', 
					os='" . $license["os"] . "', 
					nameinlicense='" . $license["nameinlicense"] . "', 
					canmakepayment='" . $license["canmakepayment"] . "'
					where lid='" . $license["lid"] . "'";
				}
				mysql_query($sorgu);
		}
}

function directadmin_license_output( $vars ) {
	if ($_POST["islem"] == "LisansSenkron"){
		directadmin_license_synchronizelicenses();
	}elseif ($_POST["islem"] == "DurumGuncelle"){
		$sorgu="update directadmin_license_list set licensestatus='" . $_POST["licensestatus"] . "' where lid='" . $_POST["lid"] . "'";
		mysql_query($sorgu);
	}elseif ($_POST["islem"] == "IPGuncelle"){
		echo '
		<div align="center"><table width="25%" border="0">
		<form action="addonmodules.php?module=directadmin_license" method="post">
  <tr>
    <td width="30%" align="left">LID</td>
    <td align="left">' . $_POST["lid"] . '</td>
  </tr>
  <tr>
    <td width="30%" align="left">IP</td>
    <td align="left"><input name="ip" type="text" size="30" value="' . $_POST["ip"] . '"/></td>
  </tr>
    <tr>
    <td width="30%" align="left">&nbsp;</td>
    <td align="left"><input type="submit" name="button" id="button" value="Update IP" /></td>
  </tr>
</table>
<input name="lid" id="lid" type="hidden" value="' . $_POST["lid"] . '" />
<input name="islem" id="islem" type="hidden" value="IPGuncelleAPI" />
</form>
</div><br><br>';
	} elseif ($_POST["islem"] == "IPGuncelleAPI"){
		directadmin_license_updateip($_POST["lid"], $_POST["ip"]);
	}elseif ($_POST["islem"] == "YeniLisans"){
	echo '
		<div align="center"><table width="25%" border="0">
		<form action="addonmodules.php?module=directadmin_license" method="post">
  <tr>
    <td width="30%" align="left">IP</td>
    <td align="left"><input name="ip" type="text" size="30"/></td>
  </tr>
    <tr>
    <td width="30%" align="left">Hostname</td>
    <td align="left"><input name="hostname"" type="text" size="30"/></td>
  </tr>
  <tr>
    <td width="30%" align="left">License Name</td>
    <td align="left"><input name="licensename"" type="text" size="30"/></td>
  </tr>
      <tr>
    <td width="30%" align="left">OS</td>
    <td align="left">' . directadmin_license_getoslist() . '</td>
  </tr>
  <tr>
    <td width="30%" align="left">Product Type</td>
    <td align="left">' . directadmin_license_productlist() . '</td>
  </tr>
  <tr>
    <td width="30%" align="left">&nbsp;</td>
    <td align="left">&nbsp;</td>
  </tr>
    <tr>
    <td width="30%" align="left">&nbsp;</td>
    <td align="left"><input type="submit" name="button" id="button" value="Yeni Lisans Oluştur" /></td>
  </tr>
</table>
<input name="islem" id="islem" type="hidden" value="YeniLisansAPI" />
</form>
</div><br><br>';
	}elseif ($_POST["islem"] == "YeniLisansAPI"){
		directadmin_license_createlicense($_POST["ip"], $_POST["hostname"], $_POST["os"], $_POST["pid"], $_POST["licensename"]);
	}
	
	
	if (!empty($GLOBALS["donusmesaji"])){
		echo '<div align="center"><font color="#FF0000"><b>' . $GLOBALS["donusmesaji"] . '</b></font></div><br><br>';
		$GLOBALS["donusmesaji"]="";
	}
	echo '
	<script type="text/javascript">
	function FormSubmit(action, lid, ip) {
		document.islemgonder.islem.value = action;
		document.islemgonder.lid.value = lid;
		document.islemgonder.ip.value = ip;
		document.islemgonder.submit();
		}
	</script>
	<table width="100%" border="0">
      <tr>
        <td align="center"><table width="30%" border="0">
      <tr>
        <td align="center"><input name="" type="button" value="Lisansları Senkronize Et" onClick="FormSubmit(\'LisansSenkron\', \'\');" /></td>
        <td align="center"><input name="" type="button" value="Yeni Lisans" onClick="FormSubmit(\'YeniLisans\');" /></td>
        <td align="center">&nbsp;</td>
      </tr>
    </table>
    </td>
      </tr>
	   <tr>
        <td align="center">&nbsp;</td>
      </tr>
      <tr>
        <td align="center"><table width="100%" border="0">
  <tr>
	<td align="left"><b>ID</b></td>
    <td align="left"><b>LID</b></td>
    <td align="left"><b>IP</b></td>
    <td align="left"><b>Active</b></td>
    <td align="left"><b>Verified</b></td>
    <td align="left"><b>Product Name</b></td>
    <td align="left"><b>Expiry</b></td>
    <td align="left"><b>Updates</b></td>
    <td align="left"><b>Start</b></td>
    <td align="left"><b>OS</b></td>
	<td align="left"><b>Name</b></td>
    <td align="left"><b>Payable</b></td>
	<td align="center"><b>Change Status</b></td>
	<td align="center"><b>Process</b></td>
  </tr>';
  $result=mysql_query("select * from directadmin_license_list where hidden='0' order by expiry asc");
  if (mysql_num_rows($result) == 0){
	  echo '<tr align="center"><td align="center"><b>Kayıtlı lisans bulunamadı.</b></td></tr>';
  } else {
	  $bgsay=0;
	   while($row = mysql_fetch_array($result)) {
       echo '
  <tr ' . ($bgsay == 1 ? 'style="background-color: #CCC;" onclick="this.style.backgroundColor=\'#CCC\'"' : 'onclick="this.style.backgroundColor=\'\'"') . ' ondblclick="this.style.backgroundColor=\'#D9DAFF\';">
	<td align="left">' . $row["id"] . '</td>
    <td align="left">' . $row["lid"] . '</td>
    <td align="left">' . $row["ip"] . '</td>
    <td align="left">' . ($row["active"] == "Y" ? 'Yes' : 'No') . '</td>
    <td align="left">' . ($row["verified"] == "Y" ? 'Yes' : 'No') . '</td>
    <td align="left">';
	if (strstr($row["productname"], "per month Internal")){
		echo "Dedicated - Monthly";
	} elseif (strstr($row["productname"], "Code 500")){ 
		echo "VPS/VDS - Monthly";
	} elseif (strstr($row["productname"], "Internal Lifetime")){ 
		echo "Lifetime";
	} elseif (strstr($row["productname"], "Suspended")){ 
		echo "Suspended";
	} else {
		echo $row["productname"];
	}
	echo '</td>
    <td align="left">' . date("d.m.Y", strtotime($row["expiry"])) . '</td>
    <td align="left">' . date("d.m.Y", strtotime($row["updates"])) . '</td>
    <td align="left">' . date("d.m.Y", strtotime($row["start"])) . '</td>
    <td align="left">' . $row["os"] . '</td>
	<td align="left">' . $row["nameinlicense"] . '</td>
    <td align="left">' . ($row["canmakepayment"] == "Y" ? 'Yes' : 'No') . '</td>
	<form action="addonmodules.php?module=directadmin_license&p=islem&method=post" method="post">
	<td align="center"><select name="licensestatus" id="licensestatus" onchange="this.form.submit()">
    <option value="0"' . ($row["licensestatus"] == "0" ? 'selected="selected"' : "") . '>Free</option>
    <option value="1"' . ($row["licensestatus"] == "1" ? 'selected="selected"' : "") . '>In Use</option>
    <option value="2"' . ($row["licensestatus"] == "2" ? 'selected="selected"' : "") . '>Reserved</option>
    </select></td>
	<input name="lid" id="lid" type="hidden" value="' . $row["lid"] . '" />
	<input name="islem" id="islem" type="hidden" value="DurumGuncelle" />
	</form>
	<td align="center"><select name="lidislem" id="lidislem" onChange="FormSubmit(this.options[this.selectedIndex].value, \'' . $row["lid"] . '\', \'' . $row["ip"] . '\');">
    <option value="">&nbsp;</option>
    <option value="IPGuncelle">Update IP</option>
    </select></td>
  </tr>';
	if ($bgsay == 1) {
		$bgsay=0;
	}else {
		$bgsay=1;
	}
	   }
  }
  echo'
  </table></td>
      </tr>
    </table>
	<form action="addonmodules.php?module=directadmin_license" method="post" name="islemgonder"><input name="islem" id="islem" type="hidden" value="" /><input name="lid" id="lid" type="hidden" value="" /><input name="ip" id="ip" type="hidden" value="" /></form>';
}
