<?php
$offline = false;
if($offline){
if($_COOKIE['BypassMaintenance'] != "lois"){
header("Location: https://yourdomain.com/maintenance");
exit;
}
}
?>
