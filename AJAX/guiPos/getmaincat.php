<?php
session_start();

include "../../Includes/config.php";
include "../../Model/DB_Class.php";
$dbObj = new DBTransactions();

    $sql = "SELECT * FROM `categories` ORDER BY CategoryName;";
    $catData = $dbObj->getData($sql); 

echo json_encode($catData);
