<?php
header("Content-Type:text/html;charset=utf-8");
include 'config.php';

// 获取店铺基础信息
$shopSql = "SELECT shop_name,shop_tel,shop_addr,shop_time FROM admin LIMIT 1";
$shopRes = mysqli_query($conn,$shopSql);
$shop = mysqli_fetch_assoc($shopRes);

// ========== 兼容低版本PHP工具函数 ==========
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool {
        return substr($haystack, 0, strlen($needle)) === $needle;
    }
}

// 1. 获取真实IP
function getVisitorIP(){
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    } else {
        return $_SERVER['REMOTE_ADDR'];
    }
}
$ip = getVisitorIP();

// 2. 判断设备类型
function getDeviceType(){
    $ua = strtolower($_SERVER['HTTP_USER_AGENT']);
    if(strpos($ua, 'android') || strpos($ua, 'iphone') || strpos($ua, 'ipad') || strpos($ua, 'ipod')){
        if(strpos($ua, 'ipad')) return "平板";
        return "手机";
    }
    return "电脑";
}
$device = getDeviceType();

// 3. 判断操作系统
function getOS(){
    $ua = strtolower($_SERVER['HTTP_USER_AGENT']);
    if(strpos($ua, 'android')) return "Android";
    if(strpos($ua, 'iphone') || strpos($ua, 'ipad') || strpos($ua, 'ipod')) return "iOS";
    if(strpos($ua, 'win10') || strpos($ua, 'windows nt 10')) return "Windows 10/11";
    if(strpos($ua, 'windows nt 6.3')) return "Windows 8.1";
    if(strpos($ua, 'windows nt 6.2')) return "Windows 8";
    if(strpos($ua, 'windows nt 6.1')) return "Windows 7";
    if(strpos($ua, 'mac os x')) return "MacOS";
    if(strpos($ua, 'linux')) return "Linux";
    return "未知系统";
}
$os = getOS();

// 外网IP城市查询接口（联网生效）
if(!in_array($ip,['127.0.0.1','::1']) && !str_starts_with($ip, '192.168.') && !str_starts_with($ip, '10.') && !str_starts_with($ip, '172.')){
    $json = @file_get_contents("http://ip-api.com/json/{$ip}?lang=zh-CN");
    if($json){
        $ipData = json_decode($json,true);
        if($ipData['status'] == 'success'){
            $location = $ipData['country']." ".$ipData['regionName']." ".$ipData['city'];
        }
    }else{
        $location = "公网IP，获取城市失败";
    }
}else{
    $location = "内网本地访问";
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?=htmlspecialchars($shop['shop_name'])?> - 工单查询</title>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:system-ui}
body{background:#f5f7fa;padding:20px;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center}
.wrap{width:100%;max-width:520px}
.box-shop{background:#fff;padding:24px;border-radius:12px;box-shadow:0 2px 14px #e2e6ee;margin-bottom:20px;text-align:center}
.box-search{width:100%;background:#fff;padding:30px;border-radius:12px;box-shadow:0 2px 14px #e2e6ee}
.shop-name{font-size:26px;color:#0066cc;font-weight:bold;margin-bottom:12px}
.shop-info{color:#333;line-height:1.8;font-size:15px}
.split{height:1px;background:#eee;margin:20px 0}
h1{text-align:center;color:#222;margin-bottom:8px;font-size:22px}
.desc{text-align:center;color:#666;margin-bottom:28px}
.form-item{margin-bottom:20px}
label{display:block;margin-bottom:8px;font-weight:500;color:#333}
input{width:100%;padding:14px 16px;border:1px solid #ddd;border-radius:8px;font-size:16px}
.search-btn{width:100%;padding:14px;background:#0066cc;color:#fff;border:none;border-radius:8px;font-size:16px;cursor:pointer}
.back-admin{margin-top:24px;text-align:center}
.back-admin a{color:#0066cc;text-decoration:none;font-size:15px}
.tip{margin-top:12px;font-size:13px;color:#999;text-align:center}
/* 访客信息底部栏 */
.visitor-info{
    margin-top:30px;
    font-size:12px;
    color:#999;
    text-align:center;
    line-height:1.6;
}
</style>
</head>
<body>
<div class="wrap">
    <!-- 店铺信息展示区域 -->
    <div class="box-shop">
        <div class="shop-name"><?=htmlspecialchars($shop['shop_name'])?></div>
        <div class="shop-info">
            <p>联系电话：<?=htmlspecialchars($shop['shop_tel'])?></p>
            <?php if(!empty($shop['shop_addr'])): ?>
            <p>店铺地址：<?=htmlspecialchars($shop['shop_addr'])?></p>
            <?php endif; ?>
            <?php if(!empty($shop['shop_time'])): ?>
            <p>营业时间：<?=htmlspecialchars($shop['shop_time'])?></p>
            <?php endif; ?>
        </div>
    </div>

    <!-- 工单查询区域 -->
    <div class="box-search">
        <h1>维修工单查询</h1>
        <p class="desc">输入工单编号，查看、修改您的维修信息</p>
        <form action="share.php" method="get">
            <div class="form-item">
                <label>工单编号</label>
                <input type="text" name="key" placeholder="请输入工单编号" required>
            </div>
            <button class="search-btn" type="submit">查询工单</button>
        </form>
        <p class="tip">如找不到工单，请核对编号或联系本店</p>
        <div class="back-admin">
            <a href="login.html">商家后台管理登录</a>
        </div>
    </div>

    <!-- 访客探测信息 -->
    <div class="visitor-info">
        设备：<?=htmlspecialchars($device)?>
        &nbsp;|&nbsp;
        系统：<?=htmlspecialchars($os)?>
        &nbsp;|&nbsp;
        IP：<?=htmlspecialchars($ip)?>
        &nbsp;|&nbsp;
        属地：<?=htmlspecialchars($location)?>
    </div>
</div>
</body>
</html>