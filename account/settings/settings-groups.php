<?php
header('Content-Type: application/json');

$data = [
    [ 'title' => 'Account Info', 'url' => 'https://chloeyscience.cc.cd/my/account#!/info', 'suffix' => 'info' ],
    [ 'title' => 'Security', 'url' => 'https://chloeyscience.cc.cd/my/account#!/security', 'suffix' => 'security' ],
    [ 'title' => 'Privacy', 'url' => 'https://chloeyscience.cc.cd/my/account#!/privacy', 'suffix' => 'privacy' ],
    [ 'title' => 'Billing', 'url' => 'https://chloeyscience.cc.cd/my/account#!/billing', 'suffix' => 'billing' ],
    [ 'title' => 'Notifications', 'url' => 'https://chloeyscience.cc.cd/my/account#!/notifications', 'suffix' => 'notifications' ]
];

echo json_encode($data);
?>
