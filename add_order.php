<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
if(!isset($_SESSION['admin'])){header("Location:login.html");exit;}
include 'config.php';
$admin = $_SESSION['admin'];

if($_POST){
    $sn = getOrderSn();
    $key = getShareKey();
    $cust_name = mysqli_real_escape_string($conn, trim($_POST['cust_name']));
    $cust_phone = mysqli_real_escape_string($conn, trim($_POST['cust_phone']));
    $cust_addr = mysqli_real_escape_string($conn, trim($_POST['cust_addr']));
    $pc_model = mysqli_real_escape_string($conn, trim($_POST['pc_model']));
    $repair_plan = mysqli_real_escape_string($conn, trim($_POST['repair_plan']));
    $fault = mysqli_real_escape_string($conn, trim($_POST['fault_desc']));
    
    // 新增接收成本、上门费
    $cost = floatval(trim($_POST['cost'] ?? 0));
    $visit_fee = floatval(trim($_POST['visit_fee'] ?? 0));
    $parts_cost = floatval($_POST['parts_cost']);
    $work_cost = floatval($_POST['work_cost']);
    // 修正总价：配件费+工时费+上门费
    $total = $parts_cost + $work_cost + $visit_fee;
    
    // 修复取机时间：为空则赋值NULL，不填空字符串
    $gettime = trim($_POST['get_time']);
    if(empty($gettime)){
        $gettime_val = "NULL";
    }else{
        $gettime_val = "'".mysqli_real_escape_string($conn, $gettime)."'";
    }

    $status = intval($_POST['status']);
    $create_time = date("Y-m-d H:i:s");

    // 处理维修配件：按行分割数组，转json存储
    $itemRaw = trim($_POST['item'] ?? '');
    $itemLines = explode("\n", $itemRaw);
    $itemArr = [];
    foreach($itemLines as $line){
        $line = trim($line);
        if(!empty($line)) $itemArr[] = $line;
    }
    $repair_json = json_encode($itemArr, JSON_UNESCAPED_UNICODE);

    // 从隐藏input获取图片路径
    $img_list = mysqli_real_escape_string($conn,trim($_POST['img_list']));

    // 插入数据库：补充 cost、visit_fee、create_time 字段
    $sql = "INSERT INTO repair_order(
        admin_id,order_sn,share_key,cust_name,cust_phone,cust_addr,pc_model,repair_plan,
        fault_desc,img_list,repair_items,parts_cost,work_cost,cost,visit_fee,total,get_time,status,remark,create_time
    ) VALUES(
        {$admin['id']},'$sn','$key','$cust_name','$cust_phone','$cust_addr','$pc_model','$repair_plan',
        '$fault','$img_list','$repair_json',$parts_cost,$work_cost,$cost,$visit_fee,$total,$gettime_val,$status,'".mysqli_real_escape_string($conn, $_POST['remark'])."','$create_time'
    )";
    $queryResult = mysqli_query($conn,$sql);

    // 打印数据库错误，提交失败直接显示原因
    if(!$queryResult){
        echo "<h3>创建失败，SQL错误：</h3>";
        echo mysqli_error($conn);
        exit;
    }

    echo "<script>alert('工单创建成功！');location.href='admin.php'</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>新建维修工单</title>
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
    <h2>新建维修工单</h2>
    <!-- 表单移除 enctype，图片异步上传 -->
    <form method="post">
        <!-- 图片路径隐藏存储域 -->
        <input type="hidden" name="img_list" id="img_list_input">

        <div class="form-item">
            <label>客户姓名</label>
            <input type="text" name="cust_name" required>
        </div>
        <div class="form-item">
            <label>客户电话</label>
            <input type="text" name="cust_phone" required>
        </div>
        <div class="form-item">
            <label>客户地址</label>
            <input type="text" name="cust_addr">
        </div>
        <div class="form-item">
            <label>设备型号</label>
            <input type="text" name="pc_model" required>
        </div>
        <div class="form-item">
            <label>故障描述</label>
            <textarea name="fault_desc" rows="3" required placeholder="详细描述故障现象"></textarea>
        </div>
        <div class="form-item">
            <label>上传维修照片（选择图片自动上传）｜点击×删除图片</label>
            <input type="file" id="file_upload" multiple accept="image/*">
            <small>支持相册多选、手机弹窗拍照；图片自动压缩至1MB以内</small>
            <div class="img-box" id="preview_box"></div>
        </div>
        <div class="form-item">
            <label>维修方案</label>
            <textarea name="repair_plan" rows="3" placeholder="填写检测后的维修处理方案"></textarea>
        </div>
        <div class="form-item">
            <label>维修配件（每行一条配件）</label>
            <textarea name="item" rows="3" placeholder="例如：
固态硬盘 350元
系统重装 80元"></textarea>
            <small>一行一个配件，保存后自动分行展示，不会出现代码文本</small>
        </div>
        <div class="row">
            <div class="form-item">
                <label>配件费用</label>
                <input type="number" step="0.01" min="0" name="parts_cost" value="0">
            </div>
            <div class="form-item">
                <label>手工工时费</label>
                <input type="number" step="0.01" min="0" name="work_cost" value="0">
            </div>
        </div>
        <!-- 新增配件成本、上门费输入框 -->
        <div class="row">
            <div class="form-item">
                <label>配件成本（商家内部，客户不可见）</label>
                <input type="number" step="0.01" min="0" name="cost" value="0.00" required>
            </div>
            <div class="form-item">
                <label>上门服务费</label>
                <input type="number" step="0.01" min="0" name="visit_fee" value="0.00" required>
            </div>
        </div>
        <div class="form-item">
            <label>取机时间（可留空）</label>
            <input type="date" name="get_time">
        </div>
        <div class="form-item">
            <label>工单状态(0待修/1维修中/2已完成/3已取走)</label>
            <input type="number" min="0" max="3" name="status" value="0">
        </div>
        <div class="form-item">
            <label>商家内部备注（客户不可见）</label>
            <textarea name="remark" rows="3" placeholder="仅商家后台可见，客户查询页面不展示"></textarea>
        </div>
        <button type="submit">保存工单</button>
    </form>
</div>

<!-- 图片全屏放大遮罩层 -->
<div class="img-mask" id="imgMask" onclick="closeImg()">
    <img id="bigImg" src="">
</div>

<script>
// 存储所有已上传图片路径
let imageList = [];
const previewBox = document.getElementById('preview_box');
const inputImgList = document.getElementById('img_list_input');

// 渲染预览图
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

// 文件选中自动异步上传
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
            credentials: 'include',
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

// 删除图片（调用删除接口，删除服务器文件）
async function deleteImg(imgPath){
    if(!confirm('确定删除这张图片？删除后无法恢复！')) return;
    const fd = new FormData();
    fd.append('imgpath', imgPath);
    try{
        const res = await fetch('del_img_ajax.php',{
            method:'POST',
            credentials: 'include',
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
        alert('请求失败');
    }
}

// 大图预览弹窗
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
