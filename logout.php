<?php
session_start();
// 清空登录会话
unset($_SESSION['admin']);
session_destroy();
// 跳转登录页
echo "<script>alert('已安全退出');location.href='login.html'</script>";
?>