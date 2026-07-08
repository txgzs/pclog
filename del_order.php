<?php
session_start();
if(!isset($_SESSION['admin'])){header("Location:login.html");exit;}
include 'config.php';
$admin = $_SESSION['admin'];
$id = intval($_GET['id']);

// 校验工单归属，同时取出图片路径
$checkSql = "SELECT img_list FROM repair_order WHERE id=$id AND admin_id=".$admin['id'];
$checkRes = mysqli_query($conn,$checkSql);
if(mysqli_num_rows($checkRes) <= 0){
    echo "<script>alert('无权删除该工单');history.back()</script>";
    exit;
}
$orderData = mysqli_fetch_assoc($checkRes);
$imgStr = $orderData['img_list'];

// 删除服务器本地图片文件
if(!empty($imgStr)){
    $imgArr = explode(',', $imgStr);
    foreach($imgArr as $imgPath){
        $imgPath = trim($imgPath);
        if(!empty($imgPath) && file_exists($imgPath) && substr($imgPath,0,7) === 'upload/'){
            unlink($imgPath);
        }
    }
}

// 删除日志、工单数据
mysqli_query($conn,"DELETE FROM edit_log WHERE order_id=$id");
mysqli_query($conn,"DELETE FROM repair_order WHERE id=$id AND admin_id=".$admin['id']);

echo "<script>alert('工单及配套图片已全部删除');location.href='admin.php'</script>";
?>