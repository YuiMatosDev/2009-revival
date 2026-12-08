<?php
$offline = false;
if($offline){
if($_COOKIE['BypassMaintenance'] != "lois"){
header("Location: https://chloeyscience.cc.cd/maintenance");
exit;
}
}
?>
