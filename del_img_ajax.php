<?php
session_start();
if(!isset($_SESSION['admin'])){
    exit(json_encode(['code'=>0,'msg'=>'未登录']));
}
include 'config.php';
$admin = $_SESSION['admin'];

$orderId = intval($_POST['oid'] ?? 0);
$delImgPath = trim($_POST['imgpath']);

// 场景1：编辑页面（有oid）：校验图片属于工单，同时删除数据库路径+文件
if($orderId > 0){
    $checkSql = "SELECT img_list FROM repair_order WHERE id=$orderId AND admin_id=".$admin['id'];
    $row = mysqli_fetch_assoc(mysqli_query($conn,$checkSql));
    if(!$row){
        exit(json_encode(['code'=>0,'msg'=>'无权操作']));
    }
    $imgList = $row['img_list'];
    $imgArr = explode(',',$imgList);
    if(!in_array($delImgPath, $imgArr)){
        exit(json_encode(['code'=>0,'msg'=>'图片不属于该工单']));
    }
    // 删除服务器文件
    safeDeleteImage($delImgPath);
    // 更新数据库
    $newImgArr = array_filter($imgArr,function($v)use($delImgPath){
        return trim($v) !== $delImgPath;
    });
    $newImgList = implode(',',$newImgArr);
    mysqli_query($conn,"UPDATE repair_order SET img_list='".mysqli_real_escape_string($conn,$newImgList)."' WHERE id=$orderId AND admin_id=$admin[id]");
}else{
    // 场景2：新建页面（无oid）：只删除服务器文件，数据库还没有记录
    safeDeleteImage($delImgPath);
}

exit(json_encode(['code'=>1,'msg'=>'删除成功']));
?>