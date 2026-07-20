<?php
session_start();
if(!isset($_SESSION['admin'])){header("Location:login.html");exit;}
include 'config.php';
$admin = $_SESSION['admin'];
$id = intval($_GET['id']);

// 读取工单
$row = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM repair_order WHERE id=$id AND admin_id=".$admin['id']));
if(!$row){
    echo "<script>alert('无权编辑该工单');location.href='admin.php'</script>";
    exit;
}

if($_POST){
    $cust_name = mysqli_real_escape_string($conn, trim($_POST['cust_name']));
    $cust_phone = mysqli_real_escape_string($conn, trim($_POST['cust_phone']));
    $cust_addr = mysqli_real_escape_string($conn, trim($_POST['cust_addr']));
    $pc_model = mysqli_real_escape_string($conn, trim($_POST['pc_model']));
    $repair_plan = mysqli_real_escape_string($conn, trim($_POST['repair_plan']));
    $fault = mysqli_real_escape_string($conn, trim($_POST['fault_desc']));
    $parts_cost = floatval($_POST['parts_cost']);
    $work_cost = floatval($_POST['work_cost']);
    $cost = floatval(trim($_POST['cost']));
    $visit_fee = floatval(trim($_POST['visit_fee']));
    $total = $parts_cost + $work_cost + $visit_fee;
    $gettime = trim($_POST['get_time']);
    $status = intval($_POST['status']);

    // 处理配件，换行转数组JSON
    $itemRaw = trim($_POST['item'] ?? '');
    $itemLines = explode("\n", $itemRaw);
    $itemArr = [];
    foreach($itemLines as $line){
        $line = trim($line);
        if(!empty($line)) $itemArr[] = $line;
    }
    $repair_json = json_encode($itemArr, JSON_UNESCAPED_UNICODE);

    // 图片上传追加
    $imgList = $row['img_list'];
    if(!empty($_FILES['img']['name'][0])){
        $imgArrOld = explode(',',$imgList);
        foreach($_FILES['img']['name'] as $k=>$v){
            $singleFile = [
                'name' => $_FILES['img']['name'][$k],
                'type' => $_FILES['img']['type'][$k],
                'tmp_name' => $_FILES['img']['tmp_name'][$k],
                'size' => $_FILES['img']['size'][$k]
            ];
            $res = uploadImg($singleFile);
            if($res['code'] == 1){
                $imgArrOld[] = $res['path'];
            }
        }
        $imgList = implode(',',$imgArrOld);
    }

    $sql = "UPDATE repair_order SET 
            cust_name='$cust_name',
            cust_phone='$cust_phone',
            cust_addr='$cust_addr',
            pc_model='$pc_model',
            repair_plan='$repair_plan',
            fault_desc='$fault',
            img_list='$imgList',
            repair_items='$repair_json',
            parts_cost='$parts_cost',
            work_cost='$work_cost',
            cost='$cost',
            visit_fee='$visit_fee',
            total=$total,
            get_time='$gettime',
            status=$status,
            remark='".mysqli_real_escape_string($conn, $_POST['remark'])."'
            WHERE id=$id AND admin_id=$admin[id]";
    mysqli_query($conn,$sql);

    echo "<script>alert('修改成功');location.href='admin.php'</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/png" href="logo.png">
<title>编辑工单</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:system-ui}
body{background:#f5f7fa;padding:15px}
.box{max-width:700px;margin:0 auto;background:#fff;padding:25px;border-radius:10px}
h2{margin-bottom:20px}
.form-item{margin-bottom:16px}
label{display:block;margin-bottom:6px;font-weight:500}
input,textarea{width:100%;padding:11px;border:1px solid #ddd;border-radius:6px;font-size:16px}
small{color:#666;font-size:13px}
button{padding:12px 30px;background:#0066cc;color:#fff;border:none;border-radius:6px;font-size:16px;cursor:pointer}
.back{display:inline-block;margin-bottom:15px;color:#0066cc;text-decoration:none}
.row{display:flex;gap:10px}
.row .form-item{flex:1}
.img-box{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}
/* 缩略图放大交互样式 */
.img-box img{
    width:100px;
    height:100px;
    object-fit:cover;
    border:1px solid #eee;
    cursor:zoom-in;
    transition: transform 0.2s ease;
}
.img-box img:hover{
    transform: scale(1.05);
}
/* 全屏图片遮罩弹窗 */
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
    .img-mask{display:none !important;}
}
</style>
</head>
<body>
<div class="box">
    <a href="admin.php" class="back">← 返回工单列表</a>
    <h2>编辑维修工单</h2>
    <form method="post" enctype="multipart/form-data">
        <div class="form-item">
            <label>客户姓名</label>
            <input type="text" name="cust_name" value="<?=htmlspecialchars($row['cust_name'])?>" required>
        </div>
        <div class="form-item">
            <label>客户电话</label>
            <input type="text" name="cust_phone" value="<?=htmlspecialchars($row['cust_phone'])?>" required>
        </div>
        <div class="form-item">
            <label>客户地址</label>
            <input type="text" name="cust_addr" value="<?=htmlspecialchars($row['cust_addr'])?>">
        </div>
        <div class="form-item">
            <label>设备型号</label>
            <input type="text" name="pc_model" value="<?=htmlspecialchars($row['pc_model'])?>" required>
        </div>
        <div class="form-item">
            <label>故障描述</label>
            <textarea name="fault_desc" rows="3" required><?=htmlspecialchars($row['fault_desc'])?></textarea>
        </div>
        <div class="form-item">
            <label>新增照片（相册/拍照双入口）｜原有图片点击放大</label>
            <!-- 相册选择，支持多选 -->
            <div style="margin-bottom:10px;">
                <input type="file" name="img[]" multiple accept="image/*">
                <small>从手机相册选择多张图片</small>
            </div>
            <!-- 直接启动相机拍摄 -->
            <div>
                <input type="file" name="img[]" accept="image/*" capture="environment">
                <small>直接打开后置相机现场拍照</small>
            </div>
            <small>原有图片自动保留，仅新增本次上传图片；单张最大4M</small>
            <?php
            $imgs = explode(',',$row['img_list']);
            if(!empty($imgs[0])){
                echo '<div class="img-box">';
                foreach($imgs as $img){
                    $imgTrim = trim($img);
                    if($imgTrim){
                        echo "<img src='".htmlspecialchars($imgTrim)."' onclick='openImg(\"".htmlspecialchars($imgTrim)."\")'>";
                    }
                }
                echo '</div>';
            }
            ?>
        </div>
        <div class="form-item">
            <label>维修方案</label>
            <textarea name="repair_plan" rows="3"><?=htmlspecialchars($row['repair_plan'])?></textarea>
        </div>
        <div class="form-item">
            <label>维修配件（每行一条配件）</label>
            <textarea name="item" rows="3" placeholder="一行一个配件"><?php
                $editItems = json_decode($row['repair_items'], true);
                if(!is_array($editItems)) $editItems = [];
                echo htmlspecialchars(implode("\n", $editItems));
                ?></textarea>
            <small>一行一个配件，保存后自动分行展示，不会出现代码文本</small>
        </div>
        <div class="row">
            <div class="form-item">
                <label>配件费用</label>
                <input type="number" step="0.01" min="0" name="parts_cost" value="<?=htmlspecialchars($row['parts_cost'])?>">
            </div>
            <div class="form-item">
                <label>手工工时费</label>
                <input type="number" step="0.01" min="0" name="work_cost" value="<?=htmlspecialchars($row['work_cost'])?>">
            </div>
        </div>
        <div class="row">
            <div class="form-item">
                <label>配件成本（商家内部，客户不可见）</label>
                <input type="number" step="0.01" min="0" name="cost" value="<?=htmlspecialchars($row['cost'] ?? '0.00')?>" required>
            </div>
            <div class="form-item">
                <label>上门服务费</label>
                <input type="number" step="0.01" min="0" name="visit_fee" value="<?=htmlspecialchars($row['visit_fee'] ?? '0.00')?>" required>
            </div>
        </div>
        <div class="form-item">
            <label>取机时间</label>
            <input type="date" name="get_time" value="<?=htmlspecialchars($row['get_time'])?>">
        </div>
        <div class="form-item">
            <label>工单状态(0待修/1维修中/2已完成/3已取走)</label>
            <input type="number" min="0" max="3" name="status" value="<?=htmlspecialchars($row['status'])?>">
        </div>
        <div class="form-item">
            <label>商家内部备注（客户不可见）</label>
            <textarea name="remark" rows="3" placeholder="仅商家后台可见"><?=htmlspecialchars($row['remark'] ?? '')?></textarea>
        </div>
        <button type="submit">保存修改</button>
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
