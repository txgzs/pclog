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
    $status = intval($_POST['status']);

    // 处理取机时间
    $gettime_input = trim($_POST['get_time']);
    if(empty($gettime_input)){
        $gettime_sqlval = "NULL";
    }else{
        $gettime_sqlval = "'" . mysqli_real_escape_string($conn, $gettime_input) . "'";
    }

    // 处理配件，换行转数组JSON
    $itemRaw = trim($_POST['item'] ?? '');
    $itemLines = explode("\n", $itemRaw);
    $itemArr = [];
    foreach($itemLines as $line){
        $line = trim($line);
        if(!empty($line)) $itemArr[] = $line;
    }
    $repair_json = json_encode($itemArr, JSON_UNESCAPED_UNICODE);

    // 接收前端传递的全部图片路径字符串
    $imgList = mysqli_real_escape_string($conn,trim($_POST['img_list']));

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
            get_time=$gettime_sqlval,
            status=$status,
            remark='".mysqli_real_escape_string($conn, $_POST['remark'])."'
            WHERE id=$id AND admin_id=$admin[id]";
    $queryResult = mysqli_query($conn,$sql);
    
    if(!$queryResult){
        echo "<h3>更新失败 SQL错误：</h3>".mysqli_error($conn);
        exit;
    }

    echo "<script>alert('修改成功');location.href='admin.php'</script>";
    exit;
}

// 初始化图片数组
$initImgArray = [];
if(!empty($row['img_list'])){
    $temp = explode(',',$row['img_list']);
    foreach($temp as $p){
        $p = trim($p);
        if($p!=='') $initImgArray[] = $p;
    }
}
$initJson = json_encode($initImgArray);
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
.img-item{
    position:relative;
    width:100px;
    height:100px;
}
.img-box img{
    width:100%;
    height:100%;
    object-fit:cover;
    border:1px solid #eee;
    cursor:zoom-in;
    transition: transform 0.2s ease;
}
.img-box img:hover{
    transform: scale(1.05);
}
.del-img-btn{
    position:absolute;
    top:-6px;
    right:-6px;
    width:22px;
    height:22px;
    background:#f44336;
    color:#fff;
    border-radius:50%;
    text-align:center;
    line-height:22px;
    font-weight:bold;
    cursor:pointer;
    font-size:16px;
}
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
    .del-img-btn{display:none !important;}
}
</style>
</head>
<body>
<div class="box">
    <a href="admin.php" class="back">← 返回工单列表</a>
    <h2>编辑维修工单</h2>
    <form method="post">
        <!-- 关键隐藏域：存放所有图片路径逗号分隔字符串 -->
        <input type="hidden" name="img_list" id="img_list_input">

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
            <label>新增照片（相册多选/拍照，选中自动上传）｜点击×删除图片</label>
            <input type="file" id="file_upload" multiple accept="image/*">
            <small>选择图片后自动上传，等待图片显示即为上传成功</small>
            <div class="img-box" id="preview_box"></div>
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
            <small>一行一个配件，保存后自动分行展示</small>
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
            <label>取机时间（可留空）</label>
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

<div class="img-mask" id="imgMask" onclick="closeImg()">
    <img id="bigImg" src="">
</div>

<script>
const orderId = <?= $id ?>;
// 图片路径数组
let imageList = <?= $initJson ?>;
const previewBox = document.getElementById('preview_box');
const inputImgList = document.getElementById('img_list_input');

// 刷新预览界面
function renderPreview(){
    previewBox.innerHTML = '';
    imageList.forEach(path=>{
        const wrap = document.createElement('div');
        wrap.className = 'img-item';
        wrap.innerHTML = `
            <img src="${path}" onclick='openImg("${path}")'>
            <span class="del-img-btn" onclick="deleteImg('${path}')">×</span>
        `;
        previewBox.appendChild(wrap);
    });
    inputImgList.value = imageList.join(',');
}

// 初始化渲染
renderPreview();

// 文件选中自动异步上传【修复：增加 credentials: 'include'】
document.getElementById('file_upload').addEventListener('change',async function(e){
    const files = e.target.files;
    if(files.length === 0) return;
    const fd = new FormData();
    for(let i=0;i<files.length;i++){
        fd.append('img[]',files[i]);
    }
    try{
        const res = await fetch('upload_ajax.php',{
            method:'POST',
            credentials: 'include', // ✅关键：携带Cookie维持session
            body:fd
        });
        const json = await res.json();
        if(json.code === 1){
            imageList = imageList.concat(json.data);
            renderPreview();
            let tip = '图片上传完成！';
            if(json.msg) tip += " 警告：" + json.msg;
            alert(tip);
        }else{
            alert('上传失败：'+json.msg);
        }
    }catch(err){
        console.error(err);
        alert('网络请求失败，请检查服务器/网络');
    }
    this.value = '';
});

// 删除图片（调用原有删除接口）
async function deleteImg(imgPath){
    if(!confirm('确定删除这张图片？删除后无法恢复！')) return;
    const fd = new FormData();
    fd.append('oid', orderId);
    fd.append('imgpath', imgPath);
    try{
        const res = await fetch('del_img_ajax.php',{
            method:'POST',
            credentials: 'include', // ✅同样增加凭证
            body:fd
        });
        const json = await res.json();
        if(json.code === 1){
            imageList = imageList.filter(p=>p!==imgPath);
            renderPreview();
            alert('删除成功');
        }else{
            alert(json.msg);
        }
    }catch(e){
        console.error(e);
        alert('请求失败');
    }
}

function openImg(src){
    const mask = document.getElementById('imgMask');
    const bigImg = document.getElementById('bigImg');
    bigImg.src = src;
    mask.style.display = 'flex';
    document.body.style.overflow = 'hidden';
}
function closeImg(){
    const mask = document.getElementById('imgMask');
    mask.style.display = 'none';
    document.body.style.overflow = '';
}
</script>
</body>
</html>
