<?php
include "../Includes/includes.php";
header('Content-Type: application/json; charset=utf-8');
$wholesale=new wholesale_invoice();
// $dbObj = new DBTransactions();
if (empty($_SESSION["user_id"])) {
    echo json_encode([
        "status" => 0,
        "message" => "Your session has expired. Please log in again."
    ]);
    exit;
}

$user_USID=$_SESSION["user_id"];
$response = [
    "status" => 0,
    "message" => "Something went wrong."
];
if(isset($_GET['condition']))
{
    $condition = $_GET['condition'];
    switch ($condition) {
        case 'new':
            try {
                
                $customers_CTID = !empty($_POST["customers_CTID"]) ? $_POST["customers_CTID"] : ""; // required field
                $Inv_Type = !empty($_POST["Inv_Type"]) ? $_POST["Inv_Type"] : ""; // required field
                $EffectiveDate = !empty($_POST["EffectiveDate"]) ? $_POST["EffectiveDate"] : ""; // required field
                $shop_SHID = !empty($_POST["shop_SHID"]) ? $_POST["shop_SHID"] : ""; // required field
                $price_type = !empty($_POST["price_type"]) ? $_POST["price_type"] : ""; // required field
                $due_date = !empty($_POST["due_date"]) ? $_POST["due_date"] : "";
                $Salesmans_SLID = !empty($_POST["Salesmans_SLID"]) ? $_POST["Salesmans_SLID"] : "1";
                $reference_no = !empty($_POST["reference_no"]) ? $_POST["reference_no"] : "";
                $sales_source = !empty($_POST["sales_source"]) ? $_POST["sales_source"] : "";
                $remarks = !empty($_POST["remarks"]) ? $_POST["remarks"] : "";
                $invoice_remarks = !empty($_POST["invoice_remarks"]) ? $_POST["invoice_remarks"] : "";
                $is_delivery = !empty($_POST["is_delivery"]) ? $_POST["is_delivery"] : 0;
                $deliveryPartner = ($is_delivery == 1 && !empty($_POST["deliveryPartner"])) ? $_POST["deliveryPartner"] : "";
                if(empty($customers_CTID) || empty($Inv_Type) || empty($EffectiveDate) || empty($shop_SHID) || empty($price_type))
                {
                    $response = [
                        "status" => 0,
                        "message" => "Error: Please fill all the required fields."
                    ];
                    // print_r($_POST);
                    echo json_encode($response);
                    exit();
                }
                else
                {
                    $Inv_Type = (int)$Inv_Type;
                    $price_type = (int)$price_type;

                    if (
                        !in_array($Inv_Type, [1, 2], true) ||
                        !in_array($price_type, [1, 2], true) ||
                        $Inv_Type !== $price_type
                    ) {
                        $response = [
                            "status" => 0,
                            "message" => "Invalid invoice type or price type."
                        ];
                        echo json_encode($response);
                        exit;
                    }
                    $dateObj = DateTime::createFromFormat('!Y-m-d', $EffectiveDate);

                    if (!$dateObj || $dateObj->format('Y-m-d') !== $EffectiveDate) {
                        $response = [
                            "status" => 0,
                            "message" => "Error: Invalid invoice date."
                        ];
                        echo json_encode($response);
                        exit;
                    }
                    $formattedDate = $dateObj->format("dmY");
                    $InvStartTime = date("Y-m-d H:i:s");
                    $InvEndTime = $InvStartTime;
                    $InvItemCount = 0;
                    $InvStat = 1;
                    $HIID = 0;
                    $print_count = 0;
                    $CashCounter_CCID =0;
                    $ReturnHeader_RHID =0;
                    $deliveryCharge =0;
                    $otherCharge =0;
                    $excessAmount =0;
                    $returnAmount =0;
                    $NetAmount =0;
                    $CustPayment =0;
                    $CustBalance =0;
                    $discountType =1;
                    $GrossAmount =0;
                    $lineDiscount =0;
                    $PercentDiscount =0;
                    $FixedDiscount =0;
                    $DiscountAmount =0;
                    $dataParams = [
                        "customers_CTID" => $customers_CTID,
                        "Inv_Type" => $Inv_Type,
                        "EffectiveDate" => $EffectiveDate,
                        "shop_SHID" => $shop_SHID,
                        "price_type" => $price_type,
                        "due_date" => $due_date,
                        "Salesmans_SLID" => $Salesmans_SLID,
                        "reference_no" => $reference_no,
                        "sales_source" => $sales_source,
                        "remarks" => $remarks,
                        "is_delivery" => $is_delivery,
                        "deliveryPartner" => $deliveryPartner,
                        "InvStartTime" => $InvStartTime,
                        "InvEndTime" => $InvEndTime,
                        "InvItemCount" => $InvItemCount,
                        "InvStat" => $InvStat,
                        "HIID" => $HIID,
                        "print_count" => $print_count,
                        "CashCounter_CCID" => $CashCounter_CCID,
                        "ReturnHeader_RHID" => $ReturnHeader_RHID,
                        "deliveryCharge" => $deliveryCharge,
                        "otherCharge" => $otherCharge,
                        "excessAmount" => $excessAmount,
                        "returnAmount" => $returnAmount,
                        "NetAmount" => $NetAmount,
                        "CustPayment" => $CustPayment,
                        "CustBalance" => $CustBalance,
                        "discountType" => $discountType,
                        "GrossAmount" => $GrossAmount,
                        "lineDiscount" => $lineDiscount,
                        "PercentDiscount" => $PercentDiscount,
                        "FixedDiscount" => $FixedDiscount,
                        "DiscountAmount" => $DiscountAmount,
                        "user_USID" => $user_USID
                    ];
                    // $table = "invoiceheader";
                    $result = $wholesale->createInvoiceWithSequence(
                        $shop_SHID,
                        $dataParams,
                        $formattedDate,
                        $invoice_remarks
                    );

                    $response = [
                        "status" => 1,
                        "message" => "Invoice " . $result["BillNo"] . " created successfully",
                        "invData" => $result["invData"]
                    ];
                }

            } catch (Throwable $e) {

                error_log(
                    "Wholesale Invoice Error: " .
                    $e->getMessage() .
                    " | File: " . $e->getFile() .
                    " | Line: " . $e->getLine()
                );

                $response = [
                    "status" => 0,
                    "message" => "Unable to create invoice. Please try again."
                ];
            }
            // echo json_encode($response);
            break;
        case 'edit':
            
            // echo json_encode($response);
            break;
        case 'fetch1':
            
            // echo json_encode($response);
            break;
        case 'fetchall':
            
            // echo json_encode($response);
            break;
        default:
            $response = [
                "status" => 0,
                "message" => "Error: Invalid condition"
            ];
            // echo json_encode($response);
            break;
    }
}
else
{
    $response = [
        "status" => 0,
        "message" => "Error: Condition undefined"
    ];
}
echo json_encode($response);
exit;
?>