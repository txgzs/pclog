<?php
session_start();
include 'config.php';
$user = $_POST['username'] ?? '';
$pwd = $_POST['pwd'] ?? '';
if(empty($user)||empty($pwd)){
    echo "<script>alert('账号密码不能为空');history.back()</script>";exit;
}
$md5pwd = md5($pwd);
$sql = "SELECT * FROM admin WHERE username='$user' AND password='$md5pwd'";
$res = mysqli_query($conn,$sql);
if(mysqli_num_rows($res)>0){
    $row = mysqli_fetch_assoc($res);
    $_SESSION['admin'] = $row;
    header("Location: admin.php");
}else{
    echo "<script>alert('账号或密码错误');history.back()</script>";
}
?>