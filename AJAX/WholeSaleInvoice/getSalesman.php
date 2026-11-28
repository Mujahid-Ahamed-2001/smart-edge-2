<?php 
session_start();
include "../../Includes/config.php";
include "../../Model/DB_Class.php";


   // $sql = "SELECT * FROM products WHERE concat(Barcode, ItemName) LIKE '%".$txt_search."%' AND shop_SHID=".$shop_id.";";
    $sql = "SELECT * FROM salesmans WHERE SalesmanStat = 1 OR SLID = 1;";
    
    $dbObj = new DBTransactions();
    $itemData = $dbObj->getData($sql);

    if(!empty($itemData))
    {
        $itemResult = array();
        foreach($itemData as $row)
        {
            $data['id'] = $row['SLID'];
            $data['text'] = $row["SalesmanNo"]." - ".$row['SalesmansName'] ." - ". $row['SalesmansContact'];

            array_push($itemResult, $data);
        }//foreach

    }//has items
    echo json_encode($itemResult);