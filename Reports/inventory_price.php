<?php 
// require_once '../Includes/includes.php';

include "../Includes/includes.php";
require_once '../Includes/authcheck.php';

$shopObj = new Shop();
$shop_id = $_SESSION['shop_id'];
?>
<!doctype html>
<html lang="en">
<head>
  <?php 
  require_once '../View/head.php';
  require_once '../View/loader.php';
  require_once '../View/datatables.php';
  ?>
</head>
<body>
<!--  Body Wrapper -->
<div class="h-100vh">
<div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <!-- Sidebar Start -->
    <?php 
    require_once '../View/sidebar.php';
    $feature_id=38;
    include '../Includes/viewPermission.php';
    if($userType==1 || $print==1)
    {
        
    }
    else
    {
        ?>
        <script>
            setInterval(function(){
                $(".dt-buttons").addClass("d-none");  
            }, 100);
            
        </script>
        <?php
    }
    ?>
    <!--  Sidebar End -->
    <!--  Main wrapper -->
    <div class="body-wrapper">
        <?php 
        require_once '../View/header.php';
        $shops= new Shop();
        $shop=$shops->getOneShop($shop_id);
        ?>
        <div class="container-fluid">
            <input type="hidden" name="" id="shop_name" value="<?=$shop[0]['ShopName']?>">
            <input type="hidden" name="" id="shop_address_one" value="<?=$shop[0]['AddressLineOne']?> ">
            <input type="hidden" name="" id="shop_address_two" value="<?=$shop[0]['AddressLineTwo']?>">
            <input type="hidden" name="" id="shop_city" value="<?=$shop[0]['City']?>">
            <input type="hidden" name="" id="shop_number" value="<?=$shop[0]['PhoneNumber']?> ">
            <input type="hidden" name="" id="title" value="Inventory Summary Report">
         <h5 class="card-title fw-semibold mb-2" style="margin-top: 0px;">Inventory Price Summary</h5>
            <div class="container-fluid">
                <div class="card">
                    <div class="card-body">
                        <div class="dt-buttons">
                            <!-- <button class="buttons-pdf buttons-html5 btn btn-default w-10" tabindex="">

                            </button> -->

                        </div>
                    <table class="table table-hover" id="tbl_category">
                    <thead>
                        <tr> 
                            <th>No</th>
                            <th>Item</th>
                            <th>Current Quantity</th>
                            <th>Purchase Price</th>
                            <th>Selling Price</th>
                            <th>Total Purchase</th>
                            <th>Total Selling</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php

                        $total_purchase_sum = 0;
                        $total_selling_sum = 0;

                        $dbObj = new DBTransactions();


                        // =========================================================
                        // INVENTORY VALUE
                        //
                        // IMPORTANT:
                        // Each inventory row represents its own stock/batch.
                        //
                        // Each batch uses its respective PurchasePrice and
                        // SellingPrice from pricehistory.
                        //
                        // This calculation is the SAME as Daily Business Summary.
                        // =========================================================

                        $sql = "SELECT

                                i.INID,

                                i.BatchID,

                                i.products_PDID,

                                i.CurrentQty,

                                p.Barcode,

                                p.ItemName,

                                ph.PurchasePrice,

                                ph.SellingPrice


                            FROM inventory i


                            INNER JOIN products p

                                ON p.PDID =
                                i.products_PDID


                            INNER JOIN pricehistory ph

                                ON ph.Inventory_INID =
                                i.INID


                            WHERE

                                i.shop_SHID =
                                    " . (int)$shop_id . "

                                AND

                                p.ProductStat = 1

                                AND

                                p.ItemType = 'P'

                                AND

                                i.is_default != 1

                                AND

                                COALESCE(
                                    i.CurrentQty,
                                    0
                                ) > 0


                            ORDER BY

                                p.ItemName ASC,

                                i.BatchID ASC

                        ";


                        $invData =
                            $dbObj->getData(
                                $sql
                            );


                        $row_count = 0;


                        if (!empty($invData))
                        {
                            foreach ($invData as $row)
                            {

                                $row_count++;


                                // =============================================
                                // Inventory / Batch Information
                                // =============================================

                                $barcode =
                                    $row['Barcode'];

                                $item_name =
                                    $row['ItemName'];

                                $batch_id =
                                    $row['BatchID'];


                                // =============================================
                                // Quantity
                                // =============================================

                                $current_qty =
                                    (float)$row['CurrentQty'];


                                // =============================================
                                // Respective Batch Prices
                                // =============================================

                                $unit_purchase_price =
                                    (float)$row['PurchasePrice'];

                                $unit_selling_price =
                                    (float)$row['SellingPrice'];


                                // =============================================
                                // Batch Values
                                // =============================================

                                $total_purchase_price =
                                    $current_qty
                                    *
                                    $unit_purchase_price;


                                $total_selling_price =
                                    $current_qty
                                    *
                                    $unit_selling_price;


                                // =============================================
                                // Grand Totals
                                // =============================================

                                $total_purchase_sum +=
                                    $total_purchase_price;

                                $total_selling_sum +=
                                    $total_selling_price;

                                ?>

                                <tr>

                                    <td>
                                        <?= $row_count ?>
                                    </td>


                                    <td>

                                        <?= htmlspecialchars($barcode) ?>

                                        <br>

                                        <?= htmlspecialchars($item_name) ?>

                                        <br>

                                        <small class="text-muted">
                                            Batch: <?= htmlspecialchars($batch_id) ?>
                                        </small>

                                    </td>


                                    <td>

                                        <?= number_format(
                                            $current_qty,
                                            3,
                                            '.',
                                            ','
                                        ) ?>

                                    </td>


                                    <td>

                                        <?= number_format(
                                            $unit_purchase_price,
                                            2,
                                            '.',
                                            ','
                                        ) ?>

                                    </td>


                                    <td>

                                        <?= number_format(
                                            $unit_selling_price,
                                            2,
                                            '.',
                                            ','
                                        ) ?>

                                    </td>


                                    <td>

                                        <?= number_format(
                                            $total_purchase_price,
                                            2,
                                            '.',
                                            ','
                                        ) ?>

                                    </td>


                                    <td>

                                        <?= number_format(
                                            $total_selling_price,
                                            2,
                                            '.',
                                            ','
                                        ) ?>

                                    </td>

                                </tr>

                                <?php

                            }
                        }

                        ?>
                    </tbody>
                    <tfoot>

                        <tr>

                            <td colspan="5"></td>

                            <td>
                                <strong>
                                    Total Selling Price:
                                </strong>
                            </td>

                            <td>

                                <strong>
                                    <?= number_format(
                                        $total_selling_sum,
                                        2,
                                        '.',
                                        ','
                                    ) ?>
                                </strong>

                                <input
                                    type="hidden"
                                    name="total_selling_sum"
                                    id="total_selling_sum"
                                    value="<?= $total_selling_sum ?>"
                                >

                            </td>

                        </tr>


                        <tr>

                            <td colspan="5"></td>

                            <td>
                                <strong>
                                    Total Purchase Price:
                                </strong>
                            </td>

                            <td>

                                <strong>
                                    <?= number_format(
                                        $total_purchase_sum,
                                        2,
                                        '.',
                                        ','
                                    ) ?>
                                </strong>

                                <input
                                    type="hidden"
                                    name="total_purchase_sum"
                                    id="total_purchase_sum"
                                    value="<?= $total_purchase_sum ?>"
                                >

                            </td>

                        </tr>

                    </tfoot>
                </table>
                </div>
                </div>
                <!-- 
                <div id="checkListStockList_filter" class="dataTables_filter">
                    <label>
                        Search:
                        <input type="search" id="searchInput" class="form-control input-sum" placeholder="Search" aria-controls="checkListStockList">
                    </label>
                </div> -->
            </div>
        </div>
    </div>
</div>
</div>
<?php require_once '../View/footer.php';?> 
<script src="../Assets/jquery/inventory_price.js"></script>
<!-- <script src="../Assets/libs/jquery/dist/jquery.min.js"></script> -->
</body>
</html>
