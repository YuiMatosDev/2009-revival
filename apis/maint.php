<?php
$input = urldecode($_POST['ctl00$cphRoblox$Textbox1']);
$actualpassword = "LimboBypassPass";
if($input === $actualpassword){
setcookie("BypassMaintenance", $actualpassword, time() + (86400), "/", '.chloeyscience.cc.cd');
header("Location: https://chloeyscience.cc.cd");
}else{
header("Location: https://chloeyscience.cc.cd/maintenance");
}