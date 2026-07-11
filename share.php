<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
header("Content-Type:text/html;charset=utf-8");
include 'config.php';
$searchVal = trim($_GET['key'] ?? '');

if(empty($searchVal)){
    echo '<div style="text-align:center;padding:60px 10px;font-size:18px;color:#333;">查询参数缺失，请返回首页输入工单编号</div>';
    echo '<div style="text-align:center"><a href="index.php" style="color:#0066cc;font-size:16px;">返回首页</a></div>';
    exit;
}
$safeVal = mysqli_real_escape_string($conn, $searchVal);

// 支持工单编号 / share_key 双查询
$sql = "SELECT o.*, a.shop_name, a.shop_tel, a.shop_addr, a.shop_time 
FROM repair_order o 
LEFT JOIN admin a ON o.admin_id = a.id 
WHERE o.share_key = '$safeVal' OR o.order_sn = '$safeVal'
LIMIT 1";
$res = mysqli_query($conn, $sql);
$order = mysqli_fetch_assoc($res);

if(!$order){
    echo '<div style="text-align:center;padding:60px 10px;font-size:18px;color:#333;">未找到对应工单，请核对工单编号</div>';
    echo '<div style="text-align:center;margin-top:20px"><a href="index.php" style="color:#0066cc;font-size:16px;">返回首页查询</a></div>';
    exit;
}

// 配件解析容错
$items = json_decode($order['repair_items'], true);
if(!is_array($items)) $items = [];

// 转换状态文字
$statusText = "未知";
if($order['status'] == 0) $statusText = "待维修";
if($order['status'] == 1) $statusText = "维修中";
if($order['status'] == 2) $statusText = "已完成";
if($order['status'] == 3) $statusText = "已取走";

// 客户提交留言
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $oldData = json_encode([
        'cust_note' => $order['cust_note']
    ], JSON_UNESCAPED_UNICODE);

    $cust_note = mysqli_real_escape_string($conn, $_POST['cust_note'] ?? '');
    $newData = json_encode(['cust_note' => $cust_note], JSON_UNESCAPED_UNICODE);

    $updateSql = "UPDATE repair_order SET cust_note = '$cust_note' WHERE id = {$order['id']}";
    mysqli_query($conn, $updateSql);
    $logSql = "INSERT INTO edit_log(order_id, old_data, new_data) VALUES ({$order['id']}, '$oldData', '$newData')";
    mysqli_query($conn, $logSql);

    echo '<script>alert("留言保存成功！");window.location.href = "share.php?key=' . rawurlencode($safeVal) . '";</script>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/png" href="logo.png">
<title>维修工单-<?=htmlspecialchars($order['order_sn'])?></title>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:system-ui}
body{background:#f5f7fa;padding:15px}
.wrap{max-width:700px;margin:0 auto;background:#fff;padding:20px;border-radius:10px}
.shop{text-align:center;padding-bottom:15px;border-bottom:1px solid #eee;margin-bottom:20px}
.status-tag{display:inline-block;padding:4px 12px;background:#0066cc;color:#fff;border-radius:6px;margin-bottom:10px;font-weight:bold}
.form-item{margin-bottom:16px}
label{display:block;margin-bottom:6px;font-weight:bold}
input,textarea{width:100%;padding:11px;border:1px solid #ddd;border-radius:6px;font-size:16px}
.readonly{background:#f8f8f8;color:#666;text-align:left;white-space:pre-line;}
.total{font-size:20px;color:#c00;font-weight:bold;margin:15px 0}
button{width:100%;padding:13px;background:#0066cc;color:#fff;border:none;border-radius:6px;font-size:16px;margin-top:10px;cursor:pointer}
.print{margin-top:10px;background:#333}
.img-box{display:flex;gap:10px;flex-wrap:wrap;margin-top:8px}
/* 缩略图样式优化，点击放大标识 */
.img-box img{
    max-width:120px;
    border:1px solid #ddd;
    object-fit:cover;
    cursor:zoom-in;
    transition: transform 0.2s;
}
.img-box img:hover{
    transform: scale(1.05);
}
/* 图片全屏遮罩弹窗 */
.img-mask{
    position: fixed;
    top:0;
    left:0;
    width:100vw;
    height:100vh;
    background: rgba(0,0,0,0.85);
    z-index:9999;
    display:none;
    align-items:center;
    justify-content:center;
    padding:20px;
}
.img-mask img{
    max-width:100%;
    max-height:100%;
    object-fit:contain;
    cursor:zoom-out;
}
@media print{
    .print{display:none}
    .img-mask{display:none !important;}
}
</style>
</head>
<body>
<div class="wrap">
    <div class="shop">
        <div class="status-tag">当前工单状态：<?=htmlspecialchars($statusText)?></div>
        <h2><?=htmlspecialchars($order['shop_name'])?></h2>
        <p>联系电话：<?=htmlspecialchars($order['shop_tel'])?></p>
        <?php if(!empty($order['shop_addr'])): ?>
        <p>店铺地址：<?=htmlspecialchars($order['shop_addr'])?></p>
        <?php endif; ?>
        <?php if(!empty($order['shop_time'])): ?>
        <p>营业时间：<?=htmlspecialchars($order['shop_time'])?></p>
        <?php endif; ?>
        <p>工单编号：<?=htmlspecialchars($order['order_sn'])?></p>
        <!-- 新增工单创建时间 -->
        <p>工单创建时间：<?=htmlspecialchars($order['create_time'])?></p>
    </div>
    <form method="post" action="">
        <div class="form-item">
            <label>客户姓名</label>
            <input class="readonly" value="<?=htmlspecialchars($order['cust_name'])?>" readonly>
        </div>
        <div class="form-item">
            <label>客户电话</label>
            <input class="readonly" value="<?=htmlspecialchars($order['cust_phone'])?>" readonly>
        </div>
        <div class="form-item">
            <label>客户地址</label>
            <input class="readonly" value="<?=htmlspecialchars($order['cust_addr'])?>" readonly>
        </div>
        <div class="form-item">
            <label>设备型号</label>
            <input class="readonly" value="<?=htmlspecialchars($order['pc_model'])?>" readonly>
        </div>
        <div class="form-item">
            <label>故障描述</label>
            <textarea class="readonly" rows="2" readonly><?=htmlspecialchars($order['fault_desc'])?></textarea>
        </div>
        <?php
        $imgList = explode(',', $order['img_list']);
        $validImg = [];
        foreach($imgList as $img){
            $img = trim($img);
            if(!empty($img)) $validImg[] = $img;
        }
        if(count($validImg) > 0):
        ?>
        <div class="form-item">
            <label>维修实拍图片（点击放大）</label>
            <div class="img-box">
                <?php foreach($validImg as $img): ?>
                <img src="<?=htmlspecialchars($img)?>" onclick="openImg('<?=htmlspecialchars($img)?>')">
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        <div class="form-item">
            <label>维修方案</label>
            <textarea class="readonly" rows="2" readonly><?=htmlspecialchars($order['repair_plan'])?></textarea>
        </div>
        <div class="form-item">
            <label>维修项目/配件</label>
            <textarea class="readonly" rows="3" readonly>
            <?php
            if(count($items) > 0){
                echo htmlspecialchars(implode("\n", $items));
            }else{
                echo "暂无维修项目";
            }
            ?>
            </textarea>
        </div>
        <div class="form-item">
            <?php
            // 重新计算客户可见总价：配件费+工时费+上门费
            $showTotal = $order['parts_cost'] + $order['work_cost'] + $order['visit_fee'];
            ?>
            <label>
                配件费用：¥<?=number_format($order['parts_cost'],2)?> 
                工时费：¥<?=number_format($order['work_cost'],2)?> 
                上门服务费：¥<?=number_format($order['visit_fee'] ?? 0,2)?>
            </label>
            <div class="total">合计总价：¥<?=number_format($showTotal,2)?></div>
        </div>
        <div class="form-item">
            <label>您的补充留言</label>
            <textarea name="cust_note" rows="3"><?=htmlspecialchars($order['cust_note'])?></textarea>
        </div>
        <button type="submit">保存我的修改信息</button>
        <button class="print" type="button" onclick="window.print()">打印工单</button>
    </form>
</div>

<!-- 图片全屏放大遮罩层 -->
<div class="img-mask" id="imgMask" onclick="closeImg()">
    <img id="bigImg" src="">
</div>

<script>
// 打开大图弹窗
function openImg(src){
    const mask = document.getElementById('imgMask');
    const bigImg = document.getElementById('bigImg');
    bigImg.src = src;
    mask.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
// 关闭大图弹窗
function closeImg(){
    const mask = document.getElementById('imgMask');
    mask.style.display = 'none';
    document.body.style.overflow = '';
}
</script>
</body>
</html>
