<?php

header('Content-Type: application/json');


// =========================================================
// Timezone
// =========================================================

date_default_timezone_set(
    'Asia/Colombo'
);


// =========================================================
// Session
// =========================================================

if (session_status() === PHP_SESSION_NONE)
{
    session_start();
}


// =========================================================
// Database
// =========================================================

require_once '../../Includes/config.php';


class InventoryActivityDb extends Dbh
{
    public function getConnection()
    {
        return $this->connect();
    }
}


// =========================================================
// Default Response
// =========================================================

$response = [

    'status' => 0,

    'message' =>
        'Unable to load inventory activity.',

    'data' => null

];


try
{

    // =====================================================
    // Validate Shop
    // =====================================================

    if (
        !isset($_SESSION['shop_id']) ||
        (int)$_SESSION['shop_id'] <= 0
    )
    {
        throw new Exception(
            'Invalid shop session.'
        );
    }


    $shopId =
        (int)$_SESSION['shop_id'];


    // =====================================================
    // Selected Date
    // =====================================================

    $selectedDate =
        isset($_POST['date'])
            ? trim($_POST['date'])
            : '';


    if ($selectedDate === '')
    {
        throw new Exception(
            'Please select a date.'
        );
    }


    // =====================================================
    // Validate Date
    // =====================================================

    $dateObject =
        DateTime::createFromFormat(
            'Y-m-d',
            $selectedDate
        );


    if (
        !$dateObject ||
        $dateObject->format('Y-m-d')
            !==
        $selectedDate
    )
    {
        throw new Exception(
            'Invalid date format.'
        );
    }


    // =====================================================
    // Expiring Soon End Date
    //
    // Selected date + 30 days
    // =====================================================

    $expiryEndDate =
        clone $dateObject;


    $expiryEndDate->modify(
        '+30 days'
    );


    $expiryEnd =
        $expiryEndDate->format(
            'Y-m-d'
        );


    // =====================================================
    // Connection
    // =====================================================

    $database =
        new InventoryActivityDb();


    $db =
        $database->getConnection();


    if (!$db)
    {
        throw new Exception(
            'Database connection failed.'
        );
    }


    // =====================================================
    // 1. ITEMS SOLD
    //
    // Active invoices only.
    // Products only.
    // Selected date only.
    // =====================================================

    $itemsSoldSql = "SELECT

            COALESCE(
                SUM(
                    COALESCE(
                        d.SellQty,
                        0
                    )
                ),
                0
            ) AS items_sold


        FROM invoicedetails d


        INNER JOIN invoiceheader h

            ON h.IHID =
               d.InvoiceHeader_IHID


        WHERE

            h.shop_SHID =
                :shop_id

            AND

            h.EffectiveDate =
                :selected_date

            AND

            h.InvStat = 1

            AND

            d.ItemType = 1

    ";


    $stmt =
        $db->prepare(
            $itemsSoldSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $itemsSoldRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $itemsSold =
        isset($itemsSoldRow['items_sold'])
            ? (float)$itemsSoldRow['items_sold']
            : 0;


    // =====================================================
    // 2. GRN RECEIVED
    //
    // GRNStat = 2 is treated as verified/completed.
    //
    // Quantity priority:
    //
    // 1. InitQty
    // 2. TotalPurchasePrice / UnitPurchasePrice
    // 3. CurrentQty
    //
    // This is needed because some existing verified GRNs
    // have InitQty = NULL.
    // =====================================================

    $grnReceivedSql = "SELECT

            COALESCE(
                SUM(

                    CASE

                        /* Normal GRN */

                        WHEN gd.InitQty IS NOT NULL

                        THEN gd.InitQty


                        /* Recover original quantity
                           from line total */

                        WHEN
                            gd.UnitPurchasePrice IS NOT NULL
                            AND
                            gd.UnitPurchasePrice > 0
                            AND
                            gd.TotalPurchasePrice IS NOT NULL

                        THEN
                            gd.TotalPurchasePrice
                            /
                            gd.UnitPurchasePrice


                        /* Final fallback */

                        ELSE
                            COALESCE(
                                gd.CurrentQty,
                                0
                            )

                    END

                ),
                0
            ) AS grn_received


        FROM grnheader gh


        INNER JOIN grndetails gd

            ON gd.GRNHeader_GHID =
               gh.GHID


        WHERE

            gh.shop_SHID =
                :shop_id

            AND

            gh.EffectiveDate =
                :selected_date

            AND

            gh.GRNStat = 2

    ";


    $stmt =
        $db->prepare(
            $grnReceivedSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $grnReceivedRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $grnReceived =
        isset(
            $grnReceivedRow['grn_received']
        )
            ? (float)$grnReceivedRow['grn_received']
            : 0;


    // =====================================================
    // 3. LOW STOCK
    //
    // IMPORTANT:
    // One product may have several inventory/batch rows.
    //
    // Therefore:
    //
    // SUM(CurrentQty) per product
    // then compare against low_stock_qty.
    //
    // We count PRODUCTS, not inventory rows.
    // =====================================================

    $lowStockSql = "SELECT

            COUNT(*)
                AS low_stock


        FROM
        (

            SELECT

                p.PDID,

                p.low_stock_qty,

                COALESCE(
                    SUM(
                        i.CurrentQty
                    ),
                    0
                ) AS total_current_qty


            FROM products p


            INNER JOIN inventory i

                ON i.products_PDID =
                   p.PDID


            WHERE

                i.shop_SHID =
                    :shop_id

                AND

                p.ProductStat = 1

                AND

                p.ItemType = 'P'

                AND

                p.is_lowStock = 1


            GROUP BY

                p.PDID,

                p.low_stock_qty


            HAVING

                total_current_qty
                    <=
                p.low_stock_qty

        ) low_stock_products

    ";


    $stmt =
        $db->prepare(
            $lowStockSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId

    ]);


    $lowStockRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $lowStock =
        isset($lowStockRow['low_stock'])
            ? (int)$lowStockRow['low_stock']
            : 0;


    // =====================================================
    // Latest Price History
    //
    // We reuse this structure for:
    //
    // - Expiring Soon
    // - Stock Value
    //
    // Latest PHID per Inventory_INID prevents duplicated
    // inventory when price history has multiple records.
    // =====================================================


    // =====================================================
    // 4. EXPIRING SOON
    //
    // Count INVENTORY/BATCH rows with:
    //
    // CurrentQty > 0
    // valid expiry date
    // expiry between selected date and +30 days
    //
    // =====================================================

    $expiringSoonSql = "SELECT

            COUNT(
                DISTINCT i.INID
            ) AS expiring_soon


        FROM inventory i


        INNER JOIN products p

            ON p.PDID =
               i.products_PDID


        INNER JOIN
        (

            SELECT

                ph.Inventory_INID,

                ph.ExpDate


            FROM pricehistory ph


            INNER JOIN
            (

                SELECT

                    Inventory_INID,

                    MAX(PHID)
                        AS max_phid


                FROM pricehistory


                GROUP BY
                    Inventory_INID

            ) latest

                ON latest.max_phid =
                   ph.PHID

        ) ph

            ON ph.Inventory_INID =
               i.INID


        WHERE

            i.shop_SHID =
                :shop_id

            AND

            p.ProductStat = 1

            AND

            p.ItemType = 'P'

            AND

            COALESCE(
                i.CurrentQty,
                0
            ) > 0

            AND

            ph.ExpDate IS NOT NULL

            AND

            ph.ExpDate <> '0000-00-00'

            AND

            ph.ExpDate >=
                :selected_date

            AND

            ph.ExpDate <=
                :expiry_end

    ";


    $stmt =
        $db->prepare(
            $expiringSoonSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate,

        ':expiry_end' =>
            $expiryEnd

    ]);


    $expiringSoonRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $expiringSoon =
        isset(
            $expiringSoonRow['expiring_soon']
        )
            ? (int)$expiringSoonRow['expiring_soon']
            : 0;


    // =====================================================
    // 5. STOCK VALUE
    //
    // Current physical stock value at purchase cost.
    //
    // CurrentQty × latest PurchasePrice
    //
    // If pricehistory is missing, fall back to
    // products.ProdPurchasePrice.
    //
    // Only positive stock is included.
    // =====================================================

    // =====================================================
// 5. STOCK VALUE
//
// Each inventory row represents a batch.
//
// Stock Value =
// Batch CurrentQty × Batch PurchasePrice
//
// We use the FIRST pricehistory record belonging to
// the Inventory_INID because that represents the
// purchase cost assigned when that batch was created.
//
// Later selling/purchase price changes should not
// revalue an already existing batch.
// =====================================================

// =====================================================
// 5. STOCK VALUE
//
// Each inventory/batch has its own PurchasePrice
// in pricehistory.
//
// Stock Value =
// SUM(CurrentQty × respective PurchasePrice)
// =====================================================

$stockValueSql = "SELECT

        COALESCE(
            SUM(
                COALESCE(
                    i.CurrentQty,
                    0
                )
                *
                COALESCE(
                    ph.PurchasePrice,
                    0
                )

            ),
            0
        ) AS stock_value


    FROM inventory i


    INNER JOIN pricehistory ph

        ON ph.Inventory_INID =
           i.INID


    INNER JOIN products p ON p.PDID = i.products_PDID

    WHERE

        i.shop_SHID =
            :shop_id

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

";


    $stmt =
        $db->prepare(
            $stockValueSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId

    ]);


    $stockValueRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $stockValue =
        isset(
            $stockValueRow['stock_value']
        )
            ? (float)$stockValueRow['stock_value']
            : 0;


    // =====================================================
    // Success
    // =====================================================

    $response = [

        'status' => 1,

        'message' =>
            'Inventory activity loaded successfully.',

        'data' => [

            'selectedDate' =>
                $selectedDate,


            // Activity for selected date
            'itemsSold' =>
                round(
                    $itemsSold,
                    3
                ),

            'grnReceived' =>
                round(
                    $grnReceived,
                    3
                ),


            // Current inventory condition
            'lowStock' =>
                $lowStock,

            'expiringSoon' =>
                $expiringSoon,

            'stockValue' =>
                round(
                    $stockValue,
                    2
                ),


            // Useful for debugging / future UI
            'expiryUntil' =>
                $expiryEnd,

            'inventorySnapshotDate' =>
                date('Y-m-d')

        ]

    ];

}
catch (Throwable $e)
{

    // =====================================================
    // Log Real Error
    // =====================================================

    error_log(

        'Inventory Activity Error: '
        .
        $e->getMessage()

    );


    // =====================================================
    // Safe Response
    // =====================================================

    $response = [

        'status' => 0,

        'message' =>
            'Unable to load inventory activity.',

        'data' => null

    ];

}


// =========================================================
// JSON Response
// =========================================================

echo json_encode(
    $response
);

exit;