<?php
session_start();
if(!isset($_SESSION['admin'])){header("Location:login.html");exit;}
include 'config.php';
$admin = $_SESSION['admin'];

$msg = '';
if($_POST){
    $username = trim($_POST['username']);
    $shop_name = trim($_POST['shop_name']);
    $shop_tel = trim($_POST['shop_tel']);
    $shop_addr = trim($_POST['shop_addr']);
    $shop_time = trim($_POST['shop_time']);
    $oldPwd = $_POST['old_pwd'];
    $newPwd = trim($_POST['new_pwd']);
    $rePwd = trim($_POST['re_pwd']);

    // 基础校验
    if(empty($username) || empty($shop_name)){
        $msg = '账号、店铺名称不能为空';
    }
    elseif(md5($oldPwd) != $admin['password']){
        $msg = '原密码输入错误，无法保存修改';
    }
    elseif(!empty($newPwd) && strlen($newPwd) < 4){
        $msg = '新密码至少4位，不修改密码留空即可';
    }
    elseif(!empty($newPwd) && $newPwd != $rePwd){
        $msg = '两次新密码输入不一致';
    }
    else{
        // 判断是否修改密码
        if(!empty($newPwd)){
            $newMd5 = md5($newPwd);
            $sql = "UPDATE admin SET 
                username='$username',
                shop_name='$shop_name',
                shop_tel='$shop_tel',
                shop_addr='$shop_addr',
                shop_time='$shop_time',
                password='$newMd5' 
            WHERE id=".$admin['id'];
        }else{
            // 仅更新店铺信息，不修改密码
            $sql = "UPDATE admin SET 
                username='$username',
                shop_name='$shop_name',
                shop_tel='$shop_tel',
                shop_addr='$shop_addr',
                shop_time='$shop_time' 
            WHERE id=".$admin['id'];
        }
        mysqli_query($conn,$sql);

        // 更新session，页面实时生效
        $_SESSION['admin']['username'] = $username;
        $_SESSION['admin']['shop_name'] = $shop_name;
        $_SESSION['admin']['shop_tel'] = $shop_tel;
        $_SESSION['admin']['shop_addr'] = $shop_addr;
        $_SESSION['admin']['shop_time'] = $shop_time;

        if(!empty($newPwd)){
            echo "<script>alert('账号/店铺信息+密码修改成功，请重新登录');location.href='logout.php'</script>";
        }else{
            echo "<script>alert('账号、店铺信息修改成功');location.href='admin.php'</script>";
        }
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>店铺管理员信息设置</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:system-ui}
body{background:#f5f7fa;padding:15px}
.box{max-width:520px;margin:30px auto;background:#fff;padding:25px;border-radius:10px}
h2{margin-bottom:20px}
.msg{color:red;margin-bottom:15px;padding:8px;background:#fff2f2;border-radius:6px}
.form-item{margin-bottom:16px}
label{display:block;margin-bottom:6px;font-weight:500}
input{width:100%;padding:11px;border:1px solid #ddd;border-radius:6px;font-size:16px}
.tip{font-size:13px;color:#888;margin-top:4px}
button{padding:12px 30px;background:#0066cc;color:#fff;border:none;border-radius:6px;font-size:16px}
.back{display:inline-block;margin-bottom:15px;color:#0066cc;text-decoration:none}
.split{margin:20px 0;border-top:1px solid #eee;padding-top:20px}
</style>
</head>
<body>
<div class="box">
    <a href="admin.php" class="back">← 返回工单列表</a>
    <h2>店铺管理员信息设置</h2>
    <?php if($msg): ?>
        <div class="msg"><?=$msg?></div>
    <?php endif; ?>
    <form method="post">
        <div class="form-item">
            <label>店铺名称</label>
            <input type="text" name="shop_name" value="<?=htmlspecialchars($admin['shop_name'])?>" required>
        </div>
        <div class="form-item">
            <label>店铺联系电话</label>
            <input type="text" name="shop_tel" value="<?=htmlspecialchars($admin['shop_tel'])?>">
        </div>
        <div class="form-item">
            <label>店铺详细地址</label>
            <input type="text" name="shop_addr" value="<?=htmlspecialchars($admin['shop_addr'] ?? '')?>">
        </div>
        <div class="form-item">
            <label>店铺营业时间</label>
            <input type="text" name="shop_time" placeholder="例：周一至周日 9:00-19:00" value="<?=htmlspecialchars($admin['shop_time'] ?? '')?>">
        </div>

        <div class="split"></div>
        <h3 style="margin-bottom:12px">密码修改（无需修改请留空）</h3>
        <div class="form-item">
            <label>管理员登录账号</label>
            <input type="text" name="username" value="<?=htmlspecialchars($admin['username'])?>" required>
            <div class="tip">修改后下次登录使用新账号</div>
        </div>
        <div class="form-item">
            <label>当前登录密码（必填，验证身份）</label>
            <input type="password" name="old_pwd" required>
        </div>
        <div class="form-item">
            <label>新登录密码</label>
            <input type="password" name="new_pwd">
            <div class="tip">不修改密码此项留空</div>
        </div>
        <div class="form-item">
            <label>确认新密码</label>
            <input type="password" name="re_pwd">
        </div>

        <button type="submit">保存全部修改</button>
    </form>
</div>
</body>
</html>