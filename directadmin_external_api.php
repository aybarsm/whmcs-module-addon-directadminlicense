<?php
require_once "../../../init.php";
require_once "../../../includes/modulefunctions.php";
require_once "directadmin_license.php";

$result=mysql_fetch_assoc(mysql_query("select * from tbladdonmodules where module='directadmin_license' and setting='externalapikey'"));