<?php
session_start();
if(!isset($_SESSION['admin'])){header("Location:login.html");exit;}
include 'config.php';
$admin = $_SESSION['admin'];
$order_id = intval($_GET['oid']);
// 校验工单归属
$chk = mysqli_fetch_assoc(mysqli_query($conn,"SELECT order_sn FROM repair_order WHERE id=$order_id AND admin_id=".$admin['id']));
if(!$chk){
    echo "无权限查看";exit;
}
$logList = mysqli_query($conn,"SELECT * FROM edit_log WHERE order_id=$order_id ORDER BY edit_time DESC");
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>工单修改日志-<?=$chk['order_sn']?></title>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:system-ui}
body{background:#f5f7fa;padding:15px}
.box{max-width:900px;margin:0 auto;background:#fff;padding:20px;border-radius:10px}
h2{margin-bottom:20px}
.back{display:inline-block;margin-bottom:15px;padding:8px 14px;background:#0066cc;color:#fff;text-decoration:none;border-radius:6px}
.item{border:1px solid #eee;padding:12px;margin-bottom:12px;border-radius:8px}
.time{color:#888;margin-bottom:8px}
pre{background:#f5f5f5;padding:10px;white-space:pre-wrap}
</style>
</head>
<body>
<div class="box">
    <a href="admin.php" class="back">← 返回工单列表</a>
    <h2>工单 <?=$chk['order_sn']?> 客户修改记录</h2>
    <?php if(mysqli_num_rows($logList)==0): ?>
        <p>暂无客户修改记录</p>
    <?php else: ?>
        <?php while($log=mysqli_fetch_assoc($logList)):
            $old = json_decode($log['old_data'],true);
            $new = json_decode($log['new_data'],true);
        ?>
        <div class="item">
            <div class="time">修改时间：<?=$log['edit_time']?></div>
            <div>修改前数据：</div>
            <pre><?php print_r($old) ?></pre>
            <div style="margin-top:8px">修改后数据：</div>
            <pre><?php print_r($new) ?></pre>
        </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>
</body>
</html>