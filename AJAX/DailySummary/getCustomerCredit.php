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


class CustomerCreditDb extends Dbh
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
        'Unable to load customer and credit summary.',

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
    // Connection
    // =====================================================

    $database =
        new CustomerCreditDb();


    $db =
        $database->getConnection();


    if (!$db)
    {
        throw new Exception(
            'Database connection failed.'
        );
    }


    // =====================================================
    // 1. CUSTOMER SALES
    //
    // Customer ID 1 = Walk-in Customer
    //
    // Walk-in Sales
    // = Number of invoices for customer 1
    //
    // Registered Customers
    // = Number of DISTINCT customers who purchased
    //
    // Only:
    // InvStat = 1
    // invoices having invoice details
    // =====================================================

    $customerSalesSql = "SELECT

            COALESCE(
                SUM(
                    CASE
                        WHEN h.customers_CTID = 1
                        THEN 1
                        ELSE 0
                    END
                ),
                0
            ) AS walk_in_sales,


            COUNT(
                DISTINCT
                CASE

                    WHEN
                        h.customers_CTID IS NOT NULL
                        AND
                        h.customers_CTID <> 1

                    THEN
                        h.customers_CTID

                    ELSE
                        NULL

                END
            ) AS registered_customers


        FROM invoiceheader h


        WHERE

            h.shop_SHID =
                :shop_id

            AND

            h.EffectiveDate =
                :selected_date

            AND

            h.InvStat = 1

            AND

            EXISTS
            (
                SELECT 1

                FROM invoicedetails d

                WHERE
                    d.InvoiceHeader_IHID =
                    h.IHID
            )

    ";


    $stmt =
        $db->prepare(
            $customerSalesSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $customerSalesRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $walkInSales =
        isset(
            $customerSalesRow['walk_in_sales']
        )
            ? (int)$customerSalesRow['walk_in_sales']
            : 0;


    $registeredCustomers =
        isset(
            $customerSalesRow['registered_customers']
        )
            ? (int)$customerSalesRow['registered_customers']
            : 0;



    // =====================================================
    // 2. CREDIT GIVEN TODAY
    //
    // paymentMode = 1
    // = Credit created by a sale
    //
    // Customer 1 is excluded because it is walk-in.
    //
    // We also verify that the related invoice is still
    // active and contains invoice details.
    // =====================================================

    $creditGivenSql = "

        SELECT

            COALESCE(
                SUM(
                    cc.CreditAmount
                ),
                0
            ) AS credit_given


        FROM creditcustomer cc


        INNER JOIN invoiceheader h

            ON h.IHID =
               cc.invoice_header_id

            AND h.shop_SHID =
                cc.shop_SHID


        WHERE

            cc.shop_SHID =
                :shop_id

            AND

            cc.EffectiveDate =
                :selected_date

            AND

            cc.paymentMode = 1

            AND

            cc.CreditStat = 1

            AND

            cc.Customers_CTID <> 1

            AND

            COALESCE(
                cc.CreditAmount,
                0
            ) > 0

            AND

            h.InvStat = 1

            AND

            EXISTS
            (
                SELECT 1

                FROM invoicedetails d

                WHERE
                    d.InvoiceHeader_IHID =
                    h.IHID
            )

    ";


    $stmt =
        $db->prepare(
            $creditGivenSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $creditGivenRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $creditGivenToday =
        isset(
            $creditGivenRow['credit_given']
        )
            ? (float)$creditGivenRow['credit_given']
            : 0;



    // =====================================================
    // 3. CREDIT COLLECTED
    //
    // Credit repayments are stored inside
    // cuscredittransactions.
    //
    // We join creditcustomer so that the transaction
    // belongs to the currently logged-in shop.
    //
    // IMPORTANT:
    // We do NOT filter cc.CreditStat here.
    //
    // A credit may become fully settled after a payment,
    // but the payment must still appear in today's
    // collection total.
    // =====================================================

    $creditCollectedSql = "

        SELECT

            COALESCE(
                SUM(
                    cct.cuscreditTransactionAmount
                ),
                0
            ) AS credit_collected


        FROM cuscredittransactions cct


        INNER JOIN creditcustomer cc

            ON cc.CCID =
               cct.CreditCustomer_CCID


        WHERE

            cc.shop_SHID =
                :shop_id

            AND

            cc.Customers_CTID <> 1

            AND

            cct.createDate =
                :selected_date

            AND

            cct.cuscreditTransactionStat = 1

            AND

            COALESCE(
                cct.cuscreditTransactionAmount,
                0
            ) > 0

    ";


    $stmt =
        $db->prepare(
            $creditCollectedSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $creditCollectedRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $creditCollected =
        isset(
            $creditCollectedRow['credit_collected']
        )
            ? (float)$creditCollectedRow['credit_collected']
            : 0;



    // =====================================================
    // 4. OUTSTANDING CUSTOMER CREDIT
    //
    // This is CURRENT outstanding credit,
    // not historical outstanding for selected date.
    //
    // paymentMode:
    //
    // 1 = Sale / Increase
    // 2 = Cheque Bounce / Increase
    //
    // We only sum positive remaining balances from
    // credit-increasing records.
    //
    // Customer 1 is excluded.
    // =====================================================

    $outstandingSql = "

        SELECT

            COALESCE(
                SUM(
                    CASE

                        WHEN
                            cc.Balance > 0

                        THEN
                            cc.Balance

                        ELSE
                            0

                    END
                ),
                0
            ) AS outstanding_credit


        FROM creditcustomer cc


        WHERE

            cc.shop_SHID =
                :shop_id

            AND

            cc.Customers_CTID <> 1

            AND

            cc.CreditStat = 1

            AND

            cc.paymentMode IN (1, 2)

    ";


    $stmt =
        $db->prepare(
            $outstandingSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId

    ]);


    $outstandingRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $outstandingCredit =
        isset(
            $outstandingRow['outstanding_credit']
        )
            ? (float)$outstandingRow['outstanding_credit']
            : 0;



    // =====================================================
    // Success
    // =====================================================

    $response = [

        'status' => 1,

        'message' =>
            'Customer and credit summary loaded successfully.',

        'data' => [

            'selectedDate' =>
                $selectedDate,

            'walkInSales' =>
                $walkInSales,

            'registeredCustomers' =>
                $registeredCustomers,

            'creditGivenToday' =>
                round(
                    $creditGivenToday,
                    2
                ),

            'creditCollected' =>
                round(
                    $creditCollected,
                    2
                ),

            'outstandingCredit' =>
                round(
                    $outstandingCredit,
                    2
                )

        ]

    ];

}
catch (Throwable $e)
{

    error_log(
        'Customer Credit Summary Error: '
        .
        $e->getMessage()
    );


    $response = [

        'status' => 0,

        'message' =>
            'Unable to load customer and credit summary.',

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