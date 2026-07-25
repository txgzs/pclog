<?php
date_default_timezone_set('Asia/Shanghai');
header("Content-Type:text/html;charset=utf-8");
$db_host = 'localhost';
$db_user = 'root';// 本地mysql用户名自行修改
$db_pwd = 'root';// 本地mysql密码自行修改
$db_name = 'pclog';//数据库名称自行修改

$conn = mysqli_connect($db_host,$db_user,$db_pwd,$db_name);
if(!$conn){
    die("数据库连接失败：".mysqli_connect_error());
}
mysqli_set_charset($conn,"utf8mb4");

// 生成随机分享密钥
function getShareKey(){
    return substr(md5(uniqid(mt_rand(),true)),0,16);
}
// 生成工单编号
function getOrderSn(){
    return date('Ymd').mt_rand(1000,9999);
}

/**
 * 修正图片旋转EXIF
 */
function fixImageOrientation($imageResource, $srcFile)
{
    if(!function_exists('exif_read_data')) return $imageResource;
    $exif = @exif_read_data($srcFile);
    if(empty($exif['Orientation'])) return $imageResource;
    switch ($exif['Orientation']) {
        case 3:
            $imageResource = imagerotate($imageResource, 180, 0);
            break;
        case 6:
            $imageResource = imagerotate($imageResource, -90, 0);
            break;
        case 8:
            $imageResource = imagerotate($imageResource, 90, 0);
            break;
    }
    return $imageResource;
}

/**
 * 图片压缩函数（GD库），目标文件不超过1MB
 */
function compressImage($srcFile, $dstFile, $maxFileSize = 1048576)
{
    $info = getimagesize($srcFile);
    if(!$info) return false;
    $mime = $info['mime'];
    $width = $info[0];
    $height = $info[1];

    switch ($mime) {
        case 'image/jpeg':
        case 'image/jpg':
            $img = imagecreatefromjpeg($srcFile);
            break;
        case 'image/png':
            $img = imagecreatefrompng($srcFile);
            break;
        case 'image/gif':
            copy($srcFile, $dstFile);
            return true;
        default:
            return false;
    }

    // 修复手机图片旋转
    $img = fixImageOrientation($img, $srcFile);

    // 最大长边限制 1920px
    $maxLong = 1920;
    if($width > $maxLong || $height > $maxLong){
        if($width >= $height){
            $newW = $maxLong;
            $newH = intval($height * $maxLong / $width);
        }else{
            $newH = $maxLong;
            $newW = intval($width * $maxLong / $height);
        }
        $newImg = imagecreatetruecolor($newW, $newH);
        if($mime === 'image/png'){
            imagealphablending($newImg, false);
            imagesavealpha($newImg, true);
        }
        imagecopyresampled($newImg, $img, 0,0,0,0,$newW,$newH,$width,$height);
        imagedestroy($img);
        $img = $newImg;
    }

    $quality = 90;
    do {
        if($mime === 'image/png'){
            imagepng($img, $dstFile, min(9, intval($quality/10)));
        }else{
            imagejpeg($img, $dstFile, $quality);
        }
        $size = filesize($dstFile);
        $quality -= 8;
    } while ($size > $maxFileSize && $quality >= 20);

    imagedestroy($img);
    return true;
}

/**
 * 上传图片函数
 */
function uploadImg($file){
    $allow = ['image/jpeg','image/jpg','image/png','image/gif'];
    if(!in_array(strtolower($file['type']),$allow)){
        return ['code'=>0,'msg'=>'仅支持jpg/png/gif图片'];
    }
    $maxOriginSize = 10*1024*1024;
    if($file['size'] > $maxOriginSize){
        return ['code'=>0,'msg'=>'原图不能超过4M'];
    }

    $year = date('Y');
    $month = date('m');
    $saveDir = "upload/{$year}/{$month}/";
    if(!file_exists($saveDir)){
        mkdir($saveDir, 0755, true);
    }

    $ext = pathinfo($file['name'],PATHINFO_EXTENSION);
    $fileName = date('YmdHis').mt_rand(1000,9999).".".$ext;
    $tempPath = $saveDir."tmp_".$fileName;
    $targetPath = $saveDir.$fileName;

    if(!move_uploaded_file($file['tmp_name'],$tempPath)){
        return ['code'=>0,'msg'=>'移动临时文件失败'];
    }

    // 关键：压缩失败，直接返回错误，不再假装成功
    $compressOk = compressImage($tempPath, $targetPath);
    if(!$compressOk){
        unlink($tempPath);
        return ['code'=>0,'msg'=>'图片压缩失败，图片格式异常'];
    }
    unlink($tempPath);

    if(file_exists($targetPath)){
        return ['code'=>1,'path'=>$targetPath];
    }else{
        return ['code'=>0,'msg'=>'目标文件生成失败'];
    }
}

/**
 * 安全删除图片文件
 */
function safeDeleteImage($filePath)
{
    $baseDir = realpath(__DIR__ . '/upload');
    $realFile = realpath(__DIR__ . '/' . $filePath);
    if(strpos($realFile, $baseDir) !== 0){
        return false;
    }
    if(is_file($realFile)){
        return unlink($realFile);
    }
    return false;
}
?>
