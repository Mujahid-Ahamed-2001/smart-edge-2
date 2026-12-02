<?php
session_start();

include "../../Includes/config.php";
include "../../Model/DB_Class.php";
$shop_id = $_SESSION['shop_id'];
$dbObj = new DBTransactions();
//shop data
$sql="SELECT * FROM shop WHERE SHID='$shop_id'";
$shopdata = $dbObj->getData($sql);

//company data
$company_id=$shopdata[0]["Company_CMID"];
$sql="SELECT * FROM company WHERE CMID='$company_id' ";
$companydata = $dbObj->getData($sql);
$is_multicategory = $companydata[0]["is_multicategory"];
$is_commonStock = $companydata[0]["is_commonStock"];
$is_minus=$shopdata[0]["is_minus"];
$add="";
$is_expire = $shopdata[0]["is_expire"] ?? false;
$date=date("Y-m-d");
// Product listing: all products, category filtering, and text search.
// Inventory is displayed for the selected shop only. No stock/expiry validation
// is applied here; product visibility is controlled by ProductStat.
$isAllProducts = isset($_GET["allproducts"]);
$isProductListing = $isAllProducts || (
    !isset($_GET["product_id"]) &&
    (isset($_GET["subcat"]) || isset($_GET["value"]))
);

if ($isProductListing) {

    $shopId = (int) $shop_id;
    $where = "";

    if (!$isAllProducts && !empty($_GET["subcat"])) {
        $subcatId = (int) $_GET["subcat"];
        $where .= " AND p.Subcategories_SCID = $subcatId ";
    }

    if (!$isAllProducts && isset($_GET["value"]) && trim($_GET["value"]) !== "") {
        // Escape the search text for the existing getData() query interface.
        $searchText = addslashes(trim($_GET["value"]));
        $where .= " AND CONCAT(COALESCE(p.Barcode, ''), COALESCE(p.ItemName, '')) LIKE '%$searchText%' ";
    }

    $orderBy = $isAllProducts
        ? "p.ItemName ASC, p.ItemType ASC"
        : "p.ProdImage DESC";

    // Both subqueries are independent:
    // 1. Quantity sums all inventory rows belonging to this shop/product.
    // 2. Price takes the latest price history row belonging to this shop/product.
    // If no inventory/price history exists, use products.ProdSellPrice.
    $sql = "SELECT
                p.*,
                sc.SCID AS SCID,
                sc.SubCatName,

                COALESCE(
                    (
                        SELECT SUM(i.CurrentQty)
                        FROM inventory i
                        WHERE i.products_PDID = p.PDID
                        AND i.shop_SHID = $shopId
                    ),
                    0
                ) AS CurrentQty,

                COALESCE(
                    (
                        SELECT ph.SellingPrice
                        FROM inventory i2
                        INNER JOIN pricehistory ph
                            ON ph.Inventory_INID = i2.INID
                        WHERE i2.products_PDID = p.PDID
                        AND i2.shop_SHID = $shopId
                        ORDER BY ph.EffectiveDate DESC, ph.PHID DESC
                        LIMIT 1
                    ),
                    p.ProdSellPrice,
                    0
                ) AS SellingPrice

            FROM products p
            LEFT JOIN subcategories sc
                ON sc.SCID = p.Subcategories_SCID
            WHERE p.ProductStat = 1
            $where
            ORDER BY $orderBy";

    $productData = $dbObj->getData($sql);
    $procount = 0;

    if (!empty($productData)) {
        foreach ($productData as $row) {

            $productId = (int) $row['PDID'];
            $isProduct = ($row['ItemType'] === 'P');

            // Apply the product's unit conversion to the displayed quantity,
            // matching the previous all-products listing behaviour.
            $unitConversion = (float) ($row['UnitConversion'] ?? 1);
            if ($unitConversion <= 0) {
                $unitConversion = 1;
            }

            $CurrentQty = (float) ($row['CurrentQty'] ?? 0) * $unitConversion;
            $CurrentQty2 = number_format($CurrentQty, 2, ".", ",");

            $ProdSellPrice = (float) ($row['SellingPrice'] ?? $row['ProdSellPrice'] ?? 0);
            $ProdSellPrice2 = number_format($ProdSellPrice, 2, ".", ",");

            // Product image fallback.
            $filepath = '../Assets/no-image-2.jpg';

            if (!empty($row['ProdImage'])) {
                $productImage = '../Assets/Images/prod_images/' . $row['ProdImage'];
                if (file_exists('../' . $productImage)) {
                    $filepath = $productImage;
                }
            }

            $procount++;

            $itemName = htmlspecialchars($row['ItemName'] ?? '', ENT_QUOTES, 'UTF-8');
            $barcode = htmlspecialchars($row['Barcode'] ?? '', ENT_QUOTES, 'UTF-8');
            $subCatName = htmlspecialchars($row['SubCatName'] ?? '', ENT_QUOTES, 'UTF-8');
            $safeImagePath = htmlspecialchars($filepath, ENT_QUOTES, 'UTF-8');
            ?>
            <div class="product-card product mb-2 subcat-<?= (int) ($row['SCID'] ?? 0) ?>">
                <div class="d-none">
                    <input type="hidden" id="productid" value="<?= $productId ?>">
                </div>

                <div class="product-image">
                    <img src="<?= $safeImagePath ?>" class="pro-image">
                </div>

                <div class="product-body">
                    <h6 class="product-title" title="<?= $itemName ?>"><?= $itemName ?></h6>

                    <div class="product-meta">
                        <div>
                            <span>Barcode</span>
                            <strong><?= $barcode ?></strong>
                        </div>
                        <div>
                            <span>Sub Category</span>
                            <strong><?= $subCatName ?></strong>
                        </div>
                        <div>
                            <span>Type</span>
                            <strong><?= $isProduct ? 'Product' : 'Service' ?></strong>
                        </div>
                        <div>
                            <span>Selling Price:</span>
                            <strong><?= $ProdSellPrice2 ?></strong>
                        </div>
                        <div>
                            <span>Available Qty:</span>
                            <strong><?= $CurrentQty2 ?></strong>
                        </div>
                    </div>
                </div>
            </div>
            <?php
        }
    }
    ?>
    <script>
        $("#procount").text("<?= $procount ?>");
    </script>
    <?php
}
elseif (isset($_GET["product_id"])) {

    $product_id = $_GET["product_id"];
    $shopie = 0;
    
    // Fetch product data
    $sql = "SELECT * FROM `products` p WHERE p.PDID='$product_id' AND p.ProductStat=1 ORDER BY p.ItemName, p.ItemType ASC";
    $sql .= " ";
    
    $productData = $dbObj->getData($sql);
    if (!$productData) returnError("00004", "Product not found");
    
    $row = $productData[0];

   
    
    if ($row["ItemType"] == "P") {
        $stockType = $shopdata[0]["StockTypes_STID"];
        $is_minus = $shopdata[0]["is_minus"] ?? false;
        $is_expire = $shopdata[0]["is_expire"] ?? false;
        
        $inventoryData = fetchInventoryData(product_id: $product_id, shop_id: $shop_id, company_id: $company_id, is_commonStock: $is_commonStock, stockType: $stockType, is_default: false,is_expire: $is_expire, is_minus : false);
        
        if (!$inventoryData && $is_minus) {
            $inventoryData = fetchInventoryData(product_id: $product_id, shop_id: $shop_id, company_id: $company_id, is_commonStock: $is_commonStock, stockType: $stockType, is_default: true,is_expire: $is_expire,is_minus : true);
        }
        
        if (!$inventoryData) returnError("00003", "No Stock Available");
        
        // Calculate discount
        list($discountType, $discount, $subtotal) = calculateDiscount($inventoryData[0]["SellingPrice"], $row);
        if($row['UnitConversion']==0.000 || $row['UnitConversion']==0 || $row['UnitConversion']=="0.000")
        {
            $row['UnitConversion']=1.000;
        }
        $inventoryData[0]["TotalCurrentQty"]=$inventoryData[0]["TotalCurrentQty"]*$row["UnitConversion"];
        // Return response
        echo json_encode([
            "product" => $row,
            "discountType" => $discountType,
            "discount" => $discount,
            "unitPrice" => $inventoryData[0]["SellingPrice"],
            "cost" => $inventoryData[0]["PurchasePrice"],
            "inventory" => $inventoryData
        ]);
    }
    else
    {
        $stockType = $shopdata[0]["StockTypes_STID"];
        $is_minus = $shopdata[0]["is_minus"] ?? false;
        
        $inventoryData = fetchInventoryData(product_id: $product_id, shop_id: $shop_id, company_id: $company_id, is_commonStock: $is_commonStock, stockType: $stockType, is_default: true,is_expire: false,is_minus:0);
        
        if (!$inventoryData) returnError("00003", "No Stock Available");
        
        // Calculate discount
        list($discountType, $discount, $subtotal) = calculateDiscount($inventoryData[0]["SellingPrice"], $row);
        if($row['UnitConversion']==0.000 || $row['UnitConversion']==0 || $row['UnitConversion']=="0.000")
        {
            $row['UnitConversion']=1.000;
        }
        $inventoryData[0]["TotalCurrentQty"]=$inventoryData[0]["TotalCurrentQty"]*1;
        // Return response
        echo json_encode([
            "product" => $row,
            "discountType" => $discountType,
            "discount" => $discount,
            "unitPrice" => $inventoryData[0]["SellingPrice"],
            "cost" => $inventoryData[0]["PurchasePrice"],
            "inventory" => $inventoryData
        ]);
    }
}

/**
 * Fetch inventory data based on stock type.
 */
function fetchInventoryData($product_id, $shop_id, $company_id, $is_commonStock, $stockType, $is_default, $is_expire, $is_minus) {
    global $dbObj;
    $condition = " ";
    $date = date("Y-m-d");

    $condition .= $is_default ? " AND i.is_default=1" : " AND i.CurrentQty > 0";

    if ($is_expire) {
        $condition .= " AND (ph.ExpDate IS NULL OR ph.ExpDate = '0000-00-00' OR ph.ExpDate > '$date')";
    }

    $order = ($stockType == 3) ? "DESC" : "ASC"; // LIFO vs FIFO
    
    $sql = "SELECT i.INID, SUM(i.CurrentQty) AS TotalCurrentQty, ph.SellingPrice AS SellingPrice, (CASE WHEN ph.PurchasePrice = 0 THEN SellingPrice ELSE ph.PurchasePrice END) AS PurchasePrice 
            FROM `inventory` i
            INNER JOIN pricehistory ph ON ph.Inventory_INID = i.INID ";

    if ($is_commonStock == 1) {
        $sql .= "INNER JOIN shop s ON s.SHID = i.shop_SHID 
                 WHERE i.products_PDID = '$product_id' 
                 AND s.Company_CMID = '$company_id' $condition ";
    } else {
        $sql .= "WHERE i.products_PDID = '$product_id' 
                 AND i.shop_SHID = '$shop_id' $condition ";
    }

    $sql .= "GROUP BY ph.SellingPrice ORDER BY i.INID $order ";
    
    return $dbObj->getData($sql); // Return all records
      
}


/**
 * Calculate discount based on percentage or flat amount.
 */
function calculateDiscount($unitPrice, $row) {
    $discount = 0;
    $discountType = 0;
    
    if (!empty($row["prodDiscount"]) && $row["prodDiscount"] != "0.00") {
        //$discount = ($unitPrice * $row["prodDiscount"]) / 100;
        $discount = $row["prodDiscount"];
        $discountType = 1;
    } elseif (!empty($row["prodFlatDiscount"]) && $row["prodFlatDiscount"] != "0.00") {
        $discount = $row["prodFlatDiscount"];
        $discountType = 2;
    }
    
    return [$discountType, $discount, $unitPrice - $discount];
}

/**
 * Return JSON error response and exit script.
 */
function returnError($code, $message) {
    echo json_encode(["error" => true, "code" => $code, "message" => $message]);
    exit;
}

?>
