<?php include ($_SERVER['DOCUMENT_ROOT'].'/config/includes.php');
$logged = false;
if (isset($_COOKIE['password']) || isset($_COOKIE['_ROBLOSECURITY'])) {
$password = filter_input(INPUT_COOKIE, 'password', FILTER_SANITIZE_FULL_SPECIAL_CHARS, FILTER_FLAG_NO_ENCODE_QUOTES);
$roblosec = filter_input(INPUT_COOKIE, '_ROBLOSECURITY', FILTER_SANITIZE_FULL_SPECIAL_CHARS, FILTER_FLAG_NO_ENCODE_QUOTES);
$stmt = $con->prepare("SELECT * FROM `users` WHERE `password` = :password OR `ROBLOSECURITY` = :roblosec");
$stmt->bindParam(':password', $password);
$stmt->bindParam(':roblosec', $roblosec);
$stmt->execute();
$usr = $stmt->fetch(PDO::FETCH_ASSOC);
if ($usr) {
$logged = true;
$username = $usr['username'];
}else{
echo "Not authenticated";
http_response_code(403);
exit();
}
}
if($usr['banned'] > 0){
echo "Not authenticated";
http_response_code(403);
exit();
}
$uID = $usr['id'];
$placeId = (int)$_GET['placeId'];
$name = filter_input(INPUT_POST, 'Name', FILTER_SANITIZE_FULL_SPECIAL_CHARS, FILTER_FLAG_NO_ENCODE_QUOTES);
$description = filter_input(INPUT_POST, 'Description', FILTER_SANITIZE_FULL_SPECIAL_CHARS, FILTER_FLAG_NO_ENCODE_QUOTES);
$gamequery = $con->prepare("SELECT * FROM `library` WHERE `creatorid` = :creatorid AND `id` = :id");
$gamequery->execute(['creatorid' => $uID, 'id' => $placeId]);
$games = $gamequery->fetch();
function getFreeId(){
global $con;
// Get the maximum value from the library table
$libraryQuery = $con->prepare("SELECT MAX(id) AS max_id FROM library");
$libraryQuery->execute();
$libraryMaxId = $libraryQuery->fetch(PDO::FETCH_ASSOC)['max_id'];
// Get the maximum value from the games table
$gamesQuery = $con->prepare("SELECT MAX(id) AS max_id FROM games");
$gamesQuery->execute();
$gamesMaxId = $gamesQuery->fetch(PDO::FETCH_ASSOC)['max_id'];
// Find the maximum of the two maximum values
$maxId = max($libraryMaxId, $gamesMaxId);
// Increment the maximum value until no rows exist in library or games with that id
$nextId = $maxId + 1;
while (true) {
$libraryCheckQuery = $con->prepare("SELECT COUNT(*) AS count FROM library WHERE id = :id OR fileid = :fileid OR realfileid = :realfileid");
$libraryCheckQuery->execute(array(':id' => $nextId, ':fileid' => $nextId, ':realfileid' => $nextId));
$libraryCount = $libraryCheckQuery->fetch(PDO::FETCH_ASSOC)['count'];
$gamesCheckQuery = $con->prepare("SELECT COUNT(*) AS count FROM games WHERE id = :id");
$gamesCheckQuery->execute(array(':id' => $nextId));
$gamesCount = $gamesCheckQuery->fetch(PDO::FETCH_ASSOC)['count'];
if ($libraryCount == 0 && $gamesCount == 0) {
// No rows found in both library and games, use $nextId as the new ID
break;
}
$nextId++;
}
return $nextId;
}
if(!is_array($games)){
if($placeId == 0){
$date = time();
$key = getFreeId();
$sql2 = "INSERT INTO `library` (`type`, `type2`, `created`, `updated`, `approved`, `name`, `icon`, `port`, `description`, `creatorid`, `creatorname`, `ip`, `visits`)
VALUES (:type, :type2, :created, :updated, :approved, :name, :icon, :port, :description, :creatorid, :creatorname, :ip, :visits)";
$stmt2 = $con->prepare($sql2);
$stmt2->execute([
':type' => 'item2',
':type2' => 'Model',
':created' => $date,
':updated' => $date,
':approved' => '1',
':name' => $name,
':icon' => '-5',
':port' => '53640',
':description' => $description,
':creatorid' => $uID,
':creatorname' => $username,
':ip' => 'localhost',
':visits' => '0'
]);
$startquery = $con->prepare("SELECT * FROM `library` WHERE `creatorid` = :creatorid AND `type` = 'item2' AND `name`= :name AND `icon` = '-5'");
$startquery->execute(['creatorid' => $uID, 'name' => $name]);
$start = $startquery->fetch();
$notfinal = $start['id'];
$key = getFreeId();
$placeidupdate = "UPDATE `library` SET `id` = '$key' WHERE `id`='$notfinal'";
$con->exec($placeidupdate);
$iconidupdate = "UPDATE `library` SET `icon` = '0' WHERE `id`='$notfinal'";
$con->exec($iconidupdate);
$startPlaceId = $key;
$audioId = getFreeId();
$sql = "INSERT INTO `owneditems` (`userid`, `itemid`, `item`) VALUES ('$uID', '$startPlaceId', 'Model')";
$con->exec($sql);
$audioidupdate = "UPDATE `library` SET `fileid` = '$audioId' WHERE `id`='$startPlaceId' AND `type`='item2'";
$con->exec($audioidupdate);
$icoidupdate = "UPDATE `library` SET `icon` = '0' WHERE `id`='$startPlaceId' AND `type`='item2'";
$con->exec($icoidupdate);
}
$gamequery = $con->prepare("SELECT * FROM `library` WHERE `creatorid` = :creatorid AND `id` = :id");
$gamequery->execute(['creatorid' => $uID, 'id' => $startPlaceId]);
$games = $gamequery->fetch();
$placeId = $games['id'];
}
$placeName = $games['name'];
$fileid = $placeId;
$ExperimentalTheme = $usr['ExperimentalTheme'];
?>
<!DOCTYPE html
PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" xmlns:fb="http://www.facebook.com/2008/fbml">
<head data-machine-id="WEB1262">
<?php if($ExperimentalTheme == "Dark"){
?>
<link rel="stylesheet" href="https://chloeyscience.cc.cd/css/main.css"/>
<?php
}elseif($ExperimentalTheme == "Light"){
?>
<link rel="stylesheet" href="https://chloeyscience.cc.cd/css/main2.css"/>
<link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600" rel="stylesheet" type="text/css">
<?php
}elseif($ExperimentalTheme == "2016E"){
?>
<link rel="stylesheet" href="https://chloeyscience.cc.cd/css/2016e.css"/>
<?
}elseif($ExperimentalTheme == "AprilFools"){
?>
<link rel="stylesheet" href="https://chloeyscience.cc.cd/css/aprilfools.css"/>
<?
}elseif($ExperimentalTheme == "newtheme"){
?>
<link rel="stylesheet" href="https://chloeyscience.cc.cd/css/newtheme.css"/>
<?
}else{
?>
<link rel="stylesheet" href="https://chloeyscience.cc.cd/css/main2.css"/>
<link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,600" rel="stylesheet" type="text/css">
<?
}
?>
<title>Uploading</title>
<meta http-equiv="X-UA-Compatible" content="IE=edge,requiresActiveX=true" />
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="author" content="Roblox Corporation" />
<meta name="description" content="Roblox is a global platform that brings people together through play." />
<meta name="keywords" content="free games, online games, building games, virtual worlds, free mmo, gaming cloud, physics engine" />
<meta name="apple-itunes-app" content="app-id=431946152" />
<meta ng-csp="no-unsafe-eval">
<link onerror='Roblox.BundleDetector && Roblox.BundleDetector.reportBundleError(this)' rel='stylesheet' href='https://chloeyscience.cc.cd/css/uploadedit.css' />
<link onerror='Roblox.BundleDetector && Roblox.BundleDetector.reportBundleError(this)' rel='stylesheet' href='https://chloeyscience.cc.cd/css/upload.css' />
<script>
//Set if it browser's do not track flag is enabled
var Roblox = Roblox || {};
(function () {
var dnt = navigator.doNotTrack || window.doNotTrack || navigator.msDoNotTrack;
if (typeof window.external !== "undefined" &&
typeof window.external.msTrackingProtectionEnabled !== "undefined") {
dnt = dnt || window.external.msTrackingProtectionEnabled();
}
Roblox.browserDoNotTrack = dnt == "1" || dnt == "yes" || dnt === true;
})();
</script>
<script onerror='Roblox.BundleDetector && Roblox.BundleDetector.reportBundleError(this)' data-monitor='true' data-bundlename='studio' type='text/javascript' src='https://chloeyscience.cc.cd/js/3719f3fb35135d05cf6b72d5b0f46333.js'>
</script>
<script type='text/javascript'>
Roblox.config.externalResources = [];
Roblox.config.paths['Pages.Catalog'] = 'https://chloeyscience.cc.cd/js/109d883fe3988fca757e26e341ed0fe8.js';
Roblox.config.paths['Pages.CatalogShared'] = 'https://chloeyscience.cc.cd/js/33126cd3e259a404a2563594f55a3f06.js';
Roblox.config.paths['Widgets.AvatarImage'] = 'https://chloeyscience.cc.cd/js/7d49ac94271bd506077acc9d0130eebb.js';
Roblox.config.paths['Widgets.DropdownMenu'] = 'https://chloeyscience.cc.cd/js/da553e6b77b3d79bec37441b5fb317e7.js';
Roblox.config.paths['Widgets.HierarchicalDropdown'] = 'https://chloeyscience.cc.cd/js/4a0af9989732810851e9e12809aeb8ad.js';
Roblox.config.paths['Widgets.ItemImage'] = 'https://chloeyscience.cc.cd/js/61a0490ba23afa17f9ecca2a079a6a57.js';
Roblox.config.paths['Widgets.PlaceImage'] = 'https://chloeyscience.cc.cd/js/a6df74a754523e097cab747621643c98.js';
</script>
<script onerror='Roblox.BundleDetector && Roblox.BundleDetector.reportBundleError(this)' data-monitor='true' data-bundlename='page' type='text/javascript' src='https://chloeyscience.cc.cd/js/8954c11526342f34c1d4684694cd84de.js'>
</script>
<script type="text/javascript">
if (typeof (Roblox) === "undefined") {
Roblox = {};
}
Roblox.Endpoints = Roblox.Endpoints || {};
Roblox.Endpoints.Urls = Roblox.Endpoints.Urls || {};
Roblox.Endpoints.Urls['/api/item.ashx'] = 'https://chloeyscience.cc.cd/api/item.ashx';
Roblox.Endpoints.Urls['/asset/'] = 'https://chloeyscience.cc.cd/asset/';
Roblox.Endpoints.Urls['/client-status/set'] = 'https://chloeyscience.cc.cd/client-status/set';
Roblox.Endpoints.Urls['/client-status'] = 'https://chloeyscience.cc.cd/client-status';
Roblox.Endpoints.Urls['/game/'] = 'https://chloeyscience.cc.cd/game/';
Roblox.Endpoints.Urls['/game-auth/getauthticket'] = 'https://chloeyscience.cc.cd/game-auth/getauthticket';
Roblox.Endpoints.Urls['/game/edit.ashx'] = 'https://chloeyscience.cc.cd/game/edit.ashx';
Roblox.Endpoints.Urls['/game/getauthticket'] = 'https://chloeyscience.cc.cd/game/getauthticket';
Roblox.Endpoints.Urls['/game/placelauncher.ashx'] = 'https://chloeyscience.cc.cd/game/placelauncher.ashx';
Roblox.Endpoints.Urls['/game/preloader'] = 'https://chloeyscience.cc.cd/game/preloader';
Roblox.Endpoints.Urls['/game/report-stats'] = 'https://chloeyscience.cc.cd/game/report-stats';
Roblox.Endpoints.Urls['/game/report-event'] = 'https://chloeyscience.cc.cd/game/report-event';
Roblox.Endpoints.Urls['/game/updateprerollcount'] = 'https://chloeyscience.cc.cd/game/updateprerollcount';
Roblox.Endpoints.Urls['/login/default.aspx'] = 'https://chloeyscience.cc.cd/login/default.aspx';
Roblox.Endpoints.Urls['/my/character.aspx'] = 'https://chloeyscience.cc.cd/my/character.aspx';
Roblox.Endpoints.Urls['/my/money.aspx'] = 'https://chloeyscience.cc.cd/my/money.aspx';
Roblox.Endpoints.Urls['/chat/chat'] = 'https://chloeyscience.cc.cd/chat/chat';
Roblox.Endpoints.Urls['/presence/users'] = 'https://chloeyscience.cc.cd/presence/users';
Roblox.Endpoints.Urls['/presence/user'] = 'https://chloeyscience.cc.cd/presence/user';
Roblox.Endpoints.Urls['/friends/list'] = 'https://chloeyscience.cc.cd/friends/list';
Roblox.Endpoints.Urls['/navigation/getCount'] = 'https://chloeyscience.cc.cd/navigation/getCount';
Roblox.Endpoints.Urls['/catalog/browse.aspx'] = 'https://chloeyscience.cc.cd/catalog/browse.aspx';
Roblox.Endpoints.Urls['/catalog/html'] = 'https://chloeyscience.cc.cd/catalog/html';
Roblox.Endpoints.Urls['/catalog/json'] = 'https://chloeyscience.cc.cd/catalog/json';
Roblox.Endpoints.Urls['/catalog/contents'] = 'https://chloeyscience.cc.cd/catalog/contents';
Roblox.Endpoints.Urls['/catalog/lists.aspx'] = 'https://chloeyscience.cc.cd/catalog/lists.aspx';
Roblox.Endpoints.Urls['/asset-hash-thumbnail/image'] = 'https://chloeyscience.cc.cd/asset-hash-thumbnail/image';
Roblox.Endpoints.Urls['/asset-hash-thumbnail/json'] = 'https://chloeyscience.cc.cd/asset-hash-thumbnail/json';
Roblox.Endpoints.Urls['/asset-thumbnail-3d/json'] = 'https://chloeyscience.cc.cd/asset-thumbnail-3d/json';
Roblox.Endpoints.Urls['/asset-thumbnail/image'] = 'https://chloeyscience.cc.cd/asset-thumbnail/image';
Roblox.Endpoints.Urls['/asset-thumbnail/json'] = 'https://chloeyscience.cc.cd/asset-thumbnail/json';
Roblox.Endpoints.Urls['/asset-thumbnail/url'] = 'https://chloeyscience.cc.cd/asset-thumbnail/url';
Roblox.Endpoints.Urls['/asset/request-thumbnail-fix'] = 'https://chloeyscience.cc.cd/asset/request-thumbnail-fix';
Roblox.Endpoints.Urls['/avatar-thumbnail-3d/json'] = 'https://chloeyscience.cc.cd/avatar-thumbnail-3d/json';
Roblox.Endpoints.Urls['/avatar-thumbnail/image'] = 'https://chloeyscience.cc.cd/avatar-thumbnail/image';
Roblox.Endpoints.Urls['/avatar-thumbnail/json'] = 'https://chloeyscience.cc.cd/avatar-thumbnail/json';
Roblox.Endpoints.Urls['/avatar-thumbnails'] = 'https://chloeyscience.cc.cd/avatar-thumbnails';
Roblox.Endpoints.Urls['/avatar/request-thumbnail-fix'] = 'https://chloeyscience.cc.cd/avatar/request-thumbnail-fix';
Roblox.Endpoints.Urls['/bust-thumbnail/json'] = 'https://chloeyscience.cc.cd/bust-thumbnail/json';
Roblox.Endpoints.Urls['/group-thumbnails'] = 'https://chloeyscience.cc.cd/group-thumbnails';
Roblox.Endpoints.Urls['/groups/getprimarygroupinfo.ashx'] = 'https://chloeyscience.cc.cd/groups/getprimarygroupinfo.ashx';
Roblox.Endpoints.Urls['/headshot-thumbnail/json'] = 'https://chloeyscience.cc.cd/headshot-thumbnail/json';
Roblox.Endpoints.Urls['/item-thumbnails'] = 'https://chloeyscience.cc.cd/item-thumbnails';
Roblox.Endpoints.Urls['/outfit-thumbnail/json'] = 'https://chloeyscience.cc.cd/outfit-thumbnail/json';
Roblox.Endpoints.Urls['/place-thumbnails'] = 'https://chloeyscience.cc.cd/place-thumbnails';
Roblox.Endpoints.Urls['/thumbnail/asset/'] = 'https://chloeyscience.cc.cd/thumbnail/asset/';
Roblox.Endpoints.Urls['/thumbnail/avatar-headshot'] = 'https://chloeyscience.cc.cd/thumbnail/avatar-headshot';
Roblox.Endpoints.Urls['/thumbnail/avatar-headshots'] = 'https://chloeyscience.cc.cd/thumbnail/avatar-headshots';
Roblox.Endpoints.Urls['/thumbnail/user-avatar'] = 'https://chloeyscience.cc.cd/thumbnail/user-avatar';
Roblox.Endpoints.Urls['/thumbnail/resolve-hash'] = 'https://chloeyscience.cc.cd/thumbnail/resolve-hash';
Roblox.Endpoints.Urls['/thumbnail/place'] = 'https://chloeyscience.cc.cd/thumbnail/place';
Roblox.Endpoints.Urls['/thumbnail/get-asset-media'] = 'https://chloeyscience.cc.cd/thumbnail/get-asset-media';
Roblox.Endpoints.Urls['/thumbnail/remove-asset-media'] = 'https://chloeyscience.cc.cd/thumbnail/remove-asset-media';
Roblox.Endpoints.Urls['/thumbnail/set-asset-media-sort-order'] = 'https://chloeyscience.cc.cd/thumbnail/set-asset-media-sort-order';
Roblox.Endpoints.Urls['/thumbnail/place-thumbnails'] = 'https://chloeyscience.cc.cd/thumbnail/place-thumbnails';
Roblox.Endpoints.Urls['/thumbnail/place-thumbnails-partial'] = 'https://chloeyscience.cc.cd/thumbnail/place-thumbnails-partial';
Roblox.Endpoints.Urls['/thumbnail_holder/g'] = 'https://chloeyscience.cc.cd/thumbnail_holder/g';
Roblox.Endpoints.Urls['/users/{id}/profile'] = 'https://chloeyscience.cc.cd/users/{id}/profile';
Roblox.Endpoints.Urls['/service-workers/push-notifications'] = 'https://chloeyscience.cc.cd/service-workers/push-notifications';
Roblox.Endpoints.Urls['/notification-stream/notification-stream-data'] = 'https://chloeyscience.cc.cd/notification-stream/notification-stream-data';
Roblox.Endpoints.Urls['/api/friends/acceptfriendrequest'] = 'https://chloeyscience.cc.cd/api/friends/acceptfriendrequest';
Roblox.Endpoints.Urls['/api/friends/declinefriendrequest'] = 'https://chloeyscience.cc.cd/api/friends/declinefriendrequest';
Roblox.Endpoints.addCrossDomainOptionsToAllRequests = true;
</script>
<script type="text/javascript">
if (typeof (Roblox) === "undefined") {
Roblox = {};
}
Roblox.Endpoints = Roblox.Endpoints || {};
Roblox.Endpoints.Urls = Roblox.Endpoints.Urls || {};
</script>
</head>
<body>
<script type="text/javascript">
if (typeof Roblox === "undefined") {
Roblox = {};
}
if (typeof Roblox.Studio === "undefined") {
Roblox.Studio = {};
}
Roblox.Studio.Resources = {
errorMSG: 'Error: Upload may have failed, check on develop to see if it worked.',
inappropriateTextError: 'Error: Inappropriate name or description.'
};
</script>
<div class="boxed-body">
<h3>Uploading to "<?echo NoXSSPlz($placeName);?>"</h3>
<div id="progressBarWrapper">
<div id="uploadProgressBar" data-upload-url="https://chloeyscience.cc.cd/Data/Upload.ashx?assetid=<?=$placeId;?>&type=Model&ispublic=False" data-previous-url="https://chloeyscience.cc.cd/ide/publish/newmodel" data-newupload="True" data-assetid="<?=$placeId;?>" data-isplace="False" data-ispackage="False">
<div id="progressAmount" class="progress-blue-bar" style="width:0%;">
</div>
</div>
<a class="btn-medium btn-negative uploadCancel" id="cancelButton">Cancel</a>
<a style="display: none;" class="btn-medium btn-neutral uploadOK" id="okButton">OK</a>
<a style="display: none;" class="btn-medium blue-arrow uploadNext" id="nextButton">Next</a>
</div>
<p id="errorMessageContainer"><span id="uploadProgressCounter">0%</span> Completed</p>
<div id="shareWithFriends" class="divider-top">
<h3>Share your Model with friends</h3>
<input class="form-text-box" id="gameLink" name="gameLink" type="text" value="https://chloeyscience.cc.cd/library/?id=<?=$placeId;?>" />
</div>
</div>
<script type="text/javascript">
function urchinTracker() {}
</script>
<div class="ConfirmationModal modalPopup unifiedModal smallModal" data-modal-handle="confirmation" style="display:none;">
<a class="genericmodal-close ImageButton closeBtnCircle_20h"></a>
<div class="Title"></div>
<div class="GenericModalBody">
<div class="TopBody">
<div class="ImageContainer roblox-item-image" data-image-size="small" data-no-overlays data-no-click>
<img class="GenericModalImage" alt="generic image" />
</div>
<div class="Message"></div>
</div>
<div class="ConfirmationModalButtonContainer GenericModalButtonContainer">
<a href id="roblox-confirm-btn"><span></span></a>
<a href id="roblox-decline-btn"><span></span></a>
</div>
<div class="ConfirmationModalFooter">
</div>
</div>
<script type="text/javascript">
Roblox = Roblox || {};
Roblox.Resources = Roblox.Resources || {};
Roblox.Resources.GenericConfirmation = {
yes: "Yes",
No: "No",
Confirm: "Confirm",
Cancel: "Cancel"
};
</script>
</div>
</body>
</html>