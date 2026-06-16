<?php
require_once dirname(__DIR__).'/includes/functions.php';
header('Content-Type: application/json');
if(!isLogin()){echo json_encode(['ok'=>false]);exit;}

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if($action === 'read'){
    $id = (int)($_GET['id'] ?? 0);
    DB::exec("UPDATE notifikasi SET is_read=1 WHERE id=? AND user_id=?", [$id, $_SESSION['uid']]);
    echo json_encode(['ok'=>true]);
}
elseif($action === 'read_all'){
    $uid = (int)($_POST['user_id'] ?? $_SESSION['uid']);
    if($uid === (int)$_SESSION['uid']){
        DB::exec("UPDATE notifikasi SET is_read=1 WHERE user_id=?", [$uid]);
        echo json_encode(['ok'=>true]);
    } else {
        echo json_encode(['ok'=>false]);
    }
}
else {
    echo json_encode(['ok'=>false,'msg'=>'Action tidak dikenal']);
}
