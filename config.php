<?php
date_default_timezone_set('Asia/Shanghai');
header("Content-Type:text/html;charset=utf-8");
$db_host = 'localhost';
$db_user = 'pclog';// 本地mysql用户名自行修改
$db_pwd = 'hn1Ds83ftGmB1xdm';// 本地mysql密码自行修改
$db_name = 'pclog';//数据库名称自行修改

$conn = mysqli_connect($db_host,$db_user,$db_pwd,$db_name);
if(!$conn){
    die("数据库连接失败：".mysqli_connect_error());
}
mysqli_set_charset($conn,"utf8mb4");

// 生成随机分享密钥
function getShareKey(){
    return substr(md5(uniqid(mt_rand(),true)),0,16);
}
// 生成工单编号
function getOrderSn(){
    return date('Ymd').mt_rand(1000,9999);
}
// 上传图片函数
function uploadImg($file){
    $allow = ['image/jpeg','image/jpg','image/png','image/gif'];
    if(!in_array($file['type'],$allow)){
        return ['code'=>0,'msg'=>'仅支持jpg/png/gif图片'];
    }
    $maxSize = 4*1024*1024;
    if($file['size'] > $maxSize){
        return ['code'=>0,'msg'=>'图片不能超过4M'];
    }
    $ext = pathinfo($file['name'],PATHINFO_EXTENSION);
    $fileName = date('YmdHis').mt_rand(1000,9999).".".$ext;
    $savePath = "upload/".$fileName;
    if(move_uploaded_file($file['tmp_name'],$savePath)){
        return ['code'=>1,'path'=>$savePath];
    }else{
        return ['code'=>0,'msg'=>'上传失败'];
    }
}
?>
