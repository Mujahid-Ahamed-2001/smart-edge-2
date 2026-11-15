<?php 
require_once('../tcpdf/tcpdf.php');
session_start();
include "../Includes/config.php";
include "../Model/DB_Class.php";
include __DIR__."/../Model/shop_class.php";
$start_date = !empty($_GET["start_date"]) ? trim($_GET["start_date"]) : "";
$shopObj = new Shop();
$shopData = $shopObj->getOneShop($_SESSION['shop_id']);      
$receipt_logo_name = $shopData[0]['ShopLogo'];
$logo_path = __DIR__."/../Assets/Images/shop_images/";
$logo = __DIR__.'/../Assets/pdf/logo.png';
if(!empty($receipt_logo_name) && file_exists($logo_path.$receipt_logo_name))
{
    $logo = $logo_path.$receipt_logo_name;
}
else
{
    $logo = __DIR__.'/../Assets/pdf/logo.png';
}


if (empty($start_date) || !$dateObject || $dateObject->format('Y-m-d') !== $start_date)
{
    header("Location: ../Reports/daily-summary.php?error=" .urlencode("Please select a valid date"));

    exit();
}
?>