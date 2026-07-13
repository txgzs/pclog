<?php
session_start();
if(!isset($_SESSION['admin'])){header("Location:login.html");exit;}
include 'config.php';
$admin = $_SESSION['admin'];

// ===================== 周期统计&工单统一筛选参数 =====================
$stat_start = trim($_GET['stat_start'] ?? '');
$stat_end = trim($_GET['stat_end'] ?? '');
$keyword = trim($_GET['keyword'] ?? '');
$quick_cycle = trim($_GET['cycle'] ?? '');
$isExport = isset($_GET['export']); // 判断是否导出Excel

$today = date("Y-m-d");
$week_start = date("Y-m-d", strtotime("this week monday"));
$month_start = date("Y-m-01");
$quarter = ceil(date("m")/3);
$quarter_start = date("Y-" . sprintf("%02d", ($quarter - 1) * 3 + 1) . "-01");
$year_start = date("Y-01-01");

// 快捷周期赋值
if($quick_cycle == "week"){
    $stat_start = $week_start;
    $stat_end = $today;
}elseif($quick_cycle == "month"){
    $stat_start = $month_start;
    $stat_end = $today;
}elseif($quick_cycle == "quarter"){
    $stat_start = $quarter_start;
    $stat_end = $today;
}elseif($quick_cycle == "year"){
    $stat_start = $year_start;
    $stat_end = $today;
}

// ===================== 统一WHERE条件（统计、工单列表、导出共用） =====================
$base_where = "admin_id = " . $admin['id'];
// 日期条件同时作用统计+工单+导出
if(!empty($stat_start)) $base_where .= " AND create_time >= '$stat_start 00:00:00'";
if(!empty($stat_end)) $base_where .= " AND create_time <= '$stat_end 23:59:59'";
// 全局关键词筛选
if(!empty($keyword)){
    $kw = mysqli_real_escape_string($conn, $keyword);
    $base_where .= " AND (
        order_sn LIKE '%$kw%' 
        OR cust_name LIKE '%$kw%' 
        OR cust_phone LIKE '%$kw%' 
        OR cust_addr LIKE '%$kw%' 
        OR pc_model LIKE '%$kw%'
        OR fault_desc LIKE '%$kw%'
        OR repair_plan LIKE '%$kw%'
    )";
}
$stat_where = $base_where;

// 收入汇总计算
$stat_sql = "SELECT 
    SUM(parts_cost) AS sum_parts, 
    SUM(work_cost) AS sum_work, 
    SUM(cost) AS sum_cost,
    SUM(visit_fee) AS sum_visit
    FROM repair_order WHERE $stat_where";
$stat_data = mysqli_fetch_assoc(mysqli_query($conn, $stat_sql));
$sum_parts = floatval($stat_data['sum_parts']);
$sum_work = floatval($stat_data['sum_work']);
$sum_cost = floatval($stat_data['sum_cost']); // 总成本
$sum_visit = floatval($stat_data['sum_visit']); // 总上门费

// 修正：真实总收入 = 配件费合计 + 手工费合计 + 上门费合计
$sum_total = $sum_parts + $sum_work + $sum_visit;
// 利润 = 总收入 - 配件成本
$sum_profit = $sum_total - $sum_cost;

// ===================== 修复后Excel导出逻辑（解决长数字科学计数法） =====================
if($isExport){
    set_time_limit(0);
    // 14列表头
    $header = [
        "工单编号",
        "客户姓名",
        "客户电话",
        "客户地址",
        "设备型号",
        "故障描述",
        "维修方案",
        "维修配件",
        "配件成本",
        "配件费用",
        "上门服务费",
        "手工费用",
        "合计金额",
        "取机时间",
        "工单状态",
        "商家备注"
    ];
    $exportSql = "SELECT * FROM repair_order WHERE $base_where ORDER BY create_time DESC";
    $exportRes = mysqli_query($conn, $exportSql);

    header('Content-Type: application/vnd.ms-excel;charset=utf-8');
    header('Content-Disposition: attachment;filename="工单报表_'.date("YmdHis").'.csv"');
    header('Cache-Control: max-age=0');
    echo "\xEF\xBB\xBF";
    $fp = fopen('php://output','w');

    fputcsv($fp, $header, ',', '"');
    $statusMap = ["待修","维修中","已修好","已取走"];

    while($row = mysqli_fetch_assoc($exportRes)){
        $items = json_decode($row['repair_items'],true);
        if(!is_array($items)) $items = [];
        $itemText = implode("\n",$items);

        // 关键：工单编号、电话套上 ="""" 强制Excel文本格式，避免科学计数
        $orderSnText = '="' . $row['order_sn'] . '"';
        $phoneText = '="' . $row['cust_phone'] . '"';

        $rowData = [
        $orderSnText,
        $row['cust_name'],
        $phoneText,
        $row['cust_addr'],
        $row['pc_model'],
        $row['fault_desc'],
        $row['repair_plan'],
        $itemText,
        number_format($row['cost'],2), // 新增配件成本
        number_format($row['parts_cost'],2),
        number_format($row['visit_fee'],2), // 新增上门费
        number_format($row['work_cost'],2),
        number_format($row['total'],2),
        $row['get_time'],
        $statusMap[$row['status']] ?? "未知",
        empty($row['remark']) ? "无" : $row['remark']
    ];
        fputcsv($fp, $rowData, ',', '"');
    }

    // 汇总行：
    $sumRow = [
        "汇总统计", // 第1列：工单编号
        "", // 客户姓名
        "", // 客户电话
        "", // 客户地址
        "", // 设备型号
        "", // 故障描述
        "", // 维修方案
        "", // 维修配件
        "配件成本总金额：".number_format($sum_cost,2), // 配件成本列
        "配件总金额：".number_format($sum_parts,2), // 配件费用列
        "上门费总金额：".number_format($sum_visit,2), // 上门服务费列
        "手工费总金额：".number_format($sum_work,2), // 手工费用列
        "总收入：".number_format($sum_total,2), // 合计金额列
        "", // 取机时间
        "", // 工单状态
        "利润总金额：".number_format($sum_profit,2) // 商家备注列放最终利润
    ];
    fputcsv($fp, $sumRow, ',', '"');

    fclose($fp);
    exit;
}
// ===================== 工单分页列表（共用统一筛选条件） =====================
$page = isset($_GET['p'])?intval($_GET['p']):1;
$limit = 15;
$offset = ($page-1)*$limit;
$sql = "SELECT * FROM repair_order WHERE $base_where ORDER BY create_time DESC LIMIT $offset,$limit";
$list = mysqli_query($conn,$sql);
$count_sql = "SELECT count(id) FROM repair_order WHERE $base_where";
$total = mysqli_fetch_row(mysqli_query($conn,$count_sql))[0];
$total_page = ceil($total/$limit);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="icon" type="image/png" href="logo.png">
<title><?=$admin['shop_name']?>-维修工单管理</title>
<style>
/* 原有全部样式 一丝未动 */
*{margin:0;padding:0;box-sizing:border-box;font-family:system-ui}
body{background:#f5f7fa;padding:12px}
.top{background:#0066cc;color:#fff;padding:14px;border-radius:8px;display:flex;justify-content:space-between;align-items:center}
.btns{margin:16px 0;display:flex;gap:12px;align-items:center}
a.btn{display:inline-block;padding:10px 16px;background:#0066cc;color:#fff;text-decoration:none;border-radius:6px}
a.btn-export{background:#009944;}
table{width:100%;border-collapse:collapse;background:#fff;border-radius:8px;overflow:hidden}
th,td{padding:12px 8px;border:1px solid #eee;text-align:center;font-size:14px}
th{background:#f0f5ff}
/* 新增：备注单元格保留换行 */
td[data-label="备注"]{
    white-space: pre-wrap;
}
@media(max-width:768px){
    table thead{display:none}
    table tr{display:block;margin-bottom:16px;border:1px solid #ddd;border-radius:8px}
    table td{display:block;text-align:right;padding:10px;position:relative}
    table td::before{content:attr(data-label);position:absolute;left:8px;font-weight:bold;text-align:left}
}
.pages{margin-top:20px;text-align:center}
.pages a{padding:6px 12px;border:1px solid #ddd;text-decoration:none;margin:0 3px}
/* 仅新增统计模块内联样式，不修改原有任何样式 */
.stat-box{background:#fff;border-radius:8px;padding:16px;margin:12px 0;box-shadow:0 1px 3px #eee;}
.stat-title{font-size:16px;font-weight:bold;margin-bottom:12px;color:#333;}
.stat-row{display:flex;gap:12px;flex-wrap:wrap;align-items:center;margin-bottom:12px;}
.stat-input{padding:8px;border:1px solid #ddd;border-radius:6px;}
.stat-card{padding:12px 20px;background:#f0f5ff;border-radius:6px;text-align:center;min-width:140px;}
.stat-card h4{font-size:22px;color:#0066cc;margin-top:4px;}
.stat-btn{padding:8px 14px;background:#0066cc;color:#fff;border:none;border-radius:6px;cursor:pointer;}
.stat-btn-gray{background:#999;}

/* 工单状态单元格背景色 */
.status-0 { background-color: #ffdddd; } /* 待修 淡红 */
.status-1 { background-color: #fff7cc; } /* 维修中 淡黄 */
.status-2 { background-color: #ddffdd; } /* 已修好 淡绿 */
.status-3 { background-color: #ddeeff; } /* 已取走 淡蓝 */
</style>
</head>
<body>
<div class="top">
    <h3><?=$admin['shop_name']?> 工单后台</h3>
    <div style="font-size:14px;">
        <a href="change_pwd.php" style="margin-left:12px;color:#fff;text-decoration:underline;">修改店铺/账号信息</a>
        <a href="logout.php" style="margin-left:12px;color:#fff;text-decoration:underline;">退出登录</a>
    </div>
</div>

<!-- 统一合并搜索表单：统计筛选 + 工单关键词 共用一个提交按钮，同步更新金额+工单列表 -->
<div class="stat-box">
    <div class="stat-title">收入周期汇总统计 + 工单统一查询</div>
    <form method="get" action="" class="stat-row">
        <input type="hidden" name="p" value="<?=htmlspecialchars($page)?>">
        <label>起止日期：</label>
        <input type="date" name="stat_start" class="stat-input" value="<?=htmlspecialchars($stat_start)?>">
        <span>至</span>
        <input type="date" name="stat_end" class="stat-input" value="<?=htmlspecialchars($stat_end)?>">

        <label>全局工单搜索：</label>
        <input type="text" name="keyword" class="stat-input" style="width:260px;" placeholder="编号/姓名/电话/机型/故障" value="<?=htmlspecialchars($keyword)?>">

        <!-- 唯一统一搜索按钮 -->
        <button type="submit" class="stat-btn">执行查询（同步更新金额+工单）</button>
        <a href="admin.php" class="stat-btn stat-btn-gray">重置全部条件</a>

        <div style="margin-left:8px;">
            <a href="?cycle=week&keyword=<?=urlencode($keyword)?>" class="stat-btn">本周</a>
            <a href="?cycle=month&keyword=<?=urlencode($keyword)?>" class="stat-btn">本月</a>
            <a href="?cycle=quarter&keyword=<?=urlencode($keyword)?>" class="stat-btn">本季度</a>
            <a href="?cycle=year&keyword=<?=urlencode($keyword)?>" class="stat-btn">本年</a>
        </div>
    </form>
    <div class="stat-row">
        <div class="stat-card">
            <div>配件总收入</div>
            <h4>¥<?=number_format($sum_parts,2)?></h4>
        </div>
        <div class="stat-card">
            <div>工时总收入</div>
            <h4>¥<?=number_format($sum_work,2)?></h4>
        </div>
        <div class="stat-card">
            <div>合计总收入</div>
            <h4>¥<?=number_format($sum_total,2)?></h4>
        </div>
        <div class="stat-card">
        <div>配件总成本</div>
            <h4 style="color:#c00;">¥<?=number_format($sum_cost,2)?></h4>
        </div>
        <div class="stat-card">
            <div>总上门服务费</div>
            <h4 style="color:#009944;">¥<?=number_format($sum_visit,2)?></h4>
        </div>
        <div class="stat-card">
            <div>总利润（收入-成本）</div>
            <h4 style="color:#0066cc;">¥<?=number_format($sum_profit,2)?></h4>
        </div>
    </div>
</div>

<!-- 新建工单 + 导出Excel按钮 -->
<div class="btns">
    <a href="add_order.php" class="btn">新建维修工单</a>
    <?php
    // 拼接导出链接，携带当前所有筛选参数
    $exportUrl = "admin.php?export=1";
    if(!empty($keyword)) $exportUrl .= "&keyword=".urlencode($keyword);
    if(!empty($stat_start)) $exportUrl .= "&stat_start=".urlencode($stat_start);
    if(!empty($stat_end)) $exportUrl .= "&stat_end=".urlencode($stat_end);
    if(!empty($quick_cycle)) $exportUrl .= "&cycle=".urlencode($quick_cycle);
    ?>
    <a href="<?=$exportUrl?>" class="btn btn-export">导出当前筛选结果Excel</a>
</div>

<!-- 表格、表头、循环、操作栏 一字未改，仅备注增加换行样式 -->
<table>
    <thead>
        <tr>
            <th>工单编号</th>
            <th>客户</th>
            <th>设备</th>
            <th>总价</th>
            <th>状态</th>
            <th>备注</th>
            <th>操作</th>
        </tr>
    </thead>
    <tbody>
    <?php while($row=mysqli_fetch_assoc($list)): ?>
        <tr>
            <td data-label="工单号"><?=$row['order_sn']?></td>
            <td data-label="客户"><?=$row['cust_name']?> <?=$row['cust_phone']?></td>
            <td data-label="设备"><?=$row['pc_model']?></td>
            <td data-label="金额">¥<?=$row['total']?></td>
            <td data-label="状态" class="status-<?=$row['status']?>">
                <?php
                $status = ['待修','维修中','已修好','已取走'];
                echo $status[$row['status']];
                ?>
            </td>
            <!-- 备注自动保留录入换行 -->
            <td data-label="备注"><?=empty($row['remark']) ? '无' : htmlspecialchars($row['remark'])?></td>
            <td data-label="操作">
                <a href="edit_order.php?id=<?=$row['id']?>">编辑</a>
                 | <span onclick="copyLink('<?php echo "https://".$_SERVER['HTTP_HOST']."/share.php?key=".$row['share_key']; ?>')" style="color:#0066cc;cursor:pointer;">复制分享链接</span>
                 | <a href="share.php?key=<?=$row['share_key']?>" target="_blank">预览</a>
                 | <a href="log_view.php?oid=<?=$row['id']?>">客户修改记录</a>
                 | <a href="del_order.php?id=<?=$row['id']?>" onclick="return confirm('确定删除这条工单？删除后无法恢复！')" style="color:red;">删除</a>
            </td>
        </tr>
    <?php endwhile; ?>
    </tbody>
</table>

<!-- 原有分页代码原样保留 -->
<div class="pages">
    <?php 
    $queryStr = '';
    // 分页携带全部筛选参数，切换页码不丢失条件
    if(!empty($keyword)) $queryStr .= "&keyword=".urlencode($keyword);
    if(!empty($stat_start)) $queryStr .= "&stat_start=".urlencode($stat_start);
    if(!empty($stat_end)) $queryStr .= "&stat_end=".urlencode($stat_end);

    for($i=1;$i<=$total_page;$i++): 
    ?>
        <a href="?p=<?=$i?><?=$queryStr?>"><?=$i?></a>
    <?php endfor; ?>
</div>

<!-- 原有复制链接JS完全不变 -->
<script>
function copyLink(url){
    let input = document.createElement('input');
    input.value = url;
    document.body.appendChild(input);
    input.select();
    document.execCommand('copy');
    document.body.removeChild(input);
    alert('链接已复制，可以发给客户！');
}
</script>
</body>
</html>
