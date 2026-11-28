<?php 
session_start();
include "../../Includes/config.php";
include "../../Model/DB_Class.php";


   // $sql = "SELECT * FROM products WHERE concat(Barcode, ItemName) LIKE '%".$txt_search."%' AND shop_SHID=".$shop_id.";";
    $type = !empty($_POST["type"]) ? $_POST["type"] : "All";
    $sql = "SELECT * FROM salessources WHERE 1=1 ";
    if($type=="Active")
    {
        $sql .=" AND status=1";
    }
    else if($type=="User")
    {
        $sql .=" AND status IN (1,0)";
    }
    
    $dbObj = new DBTransactions();
    $itemData = $dbObj->getData($sql);

    if(!empty($itemData))
    {
        $itemResult = array();
        foreach($itemData as $row)
        {
            $data['id'] = $row['SSUID'];
            $data['source_name'] = $row["source_name"];
            $data['status'] = $row["status"];
            $data['created_by'] = $row["created_by"];
            $data['created_date'] = $row["created_date"];

            array_push($itemResult, $data);
        }//foreach

    }//has items
    echo json_encode($itemResult);