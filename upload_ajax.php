<?php
session_start();
if(!isset($_SESSION['admin'])){
    exit(json_encode(['code'=>0,'msg'=>'未登录']));
}
include 'config.php';

if(empty($_FILES['img'])){
    exit(json_encode(['code'=>0,'msg'=>'没有选择图片']));
}

$resList = [];
foreach ($_FILES['img']['tmp_name'] as $k => $tmpPath) {
    if ($_FILES['img']['error'][$k] !== UPLOAD_ERR_OK) continue;
    $fileItem = [
        'name' => $_FILES['img']['name'][$k],
        'type' => $_FILES['img']['type'][$k],
        'tmp_name' => $_FILES['img']['tmp_name'][$k],
        'size' => $_FILES['img']['size'][$k]
    ];
    $up = uploadImg($fileItem);
    if($up['code'] === 1){
        $resList[] = $up['path'];
    }
}

exit(json_encode([
    'code' => 1,
    'data' => $resList
]));
?>