<?php

header('Content-Type: application/json');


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


class TopSellingProductsDb extends Dbh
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
        'Unable to load top selling products.',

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
    // Database Connection
    // =====================================================

    $database =
        new TopSellingProductsDb();


    $db =
        $database->getConnection();


    if (!$db)
    {
        throw new Exception(
            'Database connection failed.'
        );
    }


    // =====================================================
    // TOP SELLING PRODUCTS
    //
    // Qty
    // = SUM(SellQty)
    //
    // Revenue
    // = SUM(SoldAmount)
    //
    // Cost
    // = SUM(total_cost)
    //
    // Profit
    // = Revenue - Cost
    //
    // Sorted by Revenue DESC
    // =====================================================

    $sql = "

        SELECT

            d.products_PDID
                AS product_id,


            COALESCE(
                NULLIF(
                    MAX(p.ItemName),
                    ''
                ),
                MAX(d.Item_Name),
                CONCAT(
                    'Product #',
                    d.products_PDID
                )
            ) AS product_name,


            MAX(
                p.Barcode
            ) AS barcode,


            COALESCE(
                SUM(
                    d.SellQty
                ),
                0
            ) AS qty,


            COALESCE(
                SUM(
                    d.SoldAmount
                ),
                0
            ) AS revenue,


            COALESCE(
                SUM(
                    d.total_cost
                ),
                0
            ) AS total_cost,


            (
                COALESCE(
                    SUM(
                        d.SoldAmount
                    ),
                    0
                )

                -

                COALESCE(
                    SUM(
                        d.total_cost
                    ),
                    0
                )
            ) AS profit


        FROM invoicedetails d


        INNER JOIN invoiceheader h

            ON h.IHID =
               d.InvoiceHeader_IHID


        LEFT JOIN products p

            ON p.PDID =
               d.products_PDID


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

            AND

            d.products_PDID > 0


        GROUP BY

            d.products_PDID


        HAVING

            SUM(
                COALESCE(
                    d.SellQty,
                    0
                )
            ) > 0


        ORDER BY

            revenue DESC,

            qty DESC,

            product_name ASC


        LIMIT 5

    ";


    // =====================================================
    // Execute
    // =====================================================

    $stmt =
        $db->prepare(
            $sql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $rows =
        $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );


    // =====================================================
    // Build Products
    // =====================================================

    $products = [];


    foreach ($rows as $row)
    {

        $revenue =
            (float)$row['revenue'];


        $cost =
            (float)$row['total_cost'];


        $profit =
            (float)$row['profit'];


        // =============================================
        // Profit Margin
        // Useful later if we want to show it
        // =============================================

        $profitMargin = 0;


        if ($revenue > 0)
        {
            $profitMargin =
                (
                    $profit /
                    $revenue
                )
                *
                100;
        }


        $products[] = [

            'productId' =>
                (int)$row['product_id'],

            'barcode' =>
                $row['barcode'] !== null
                    ? $row['barcode']
                    : '',

            'name' =>
                $row['product_name'],

            'qty' =>
                round(
                    (float)$row['qty'],
                    3
                ),

            'revenue' =>
                round(
                    $revenue,
                    2
                ),

            'cost' =>
                round(
                    $cost,
                    2
                ),

            'profit' =>
                round(
                    $profit,
                    2
                ),

            'profitMargin' =>
                round(
                    $profitMargin,
                    2
                )

        ];

    }


    // =====================================================
    // Success Response
    // =====================================================

    $response = [

        'status' => 1,

        'message' =>
            'Top selling products loaded successfully.',

        'data' => [

            'selectedDate' =>
                $selectedDate,

            'products' =>
                $products

        ]

    ];

}
catch (Throwable $e)
{

    // =====================================================
    // Log Actual Error
    // =====================================================

    error_log(

        'Top Selling Products Error: '
        .
        $e->getMessage()

    );


    // =====================================================
    // Safe Response
    // =====================================================

    $response = [

        'status' => 0,

        'message' =>
            'Unable to load top selling products.',

        'data' => null

    ];

}


// =========================================================
// JSON
// =========================================================

echo json_encode(
    $response
);

exit;