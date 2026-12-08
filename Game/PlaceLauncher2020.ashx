<?php
require($_SERVER['DOCUMENT_ROOT']."/config/includes.php");
$usr = getUserData($con);
$roblosec = $usr['ROBLOSECURITY'];
$placeId = (int)$_GET['placeId'];
header("Content-Type: text/plain");
$data = array(
"jobId" => "Test",
"status" => 2,
"joinScriptUrl" => "https://chloeyscience.cc.cd/game/join2020.ashx?serverPort=53640&gameid=".$placeId."&jobid=Test",
"authenticationUrl" => "https://chloeyscience.cc.cd/Login/Negotiate.ashx",
"authenticationTicket" => $roblosec,
"message" => null
);
$jsonData = json_encode($data);
echo $jsonData;
?>