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


class AdditionalSummaryDb extends Dbh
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
        'Unable to load additional summary.',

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
        new AdditionalSummaryDb();


    $db =
        $database->getConnection();


    if (!$db)
    {
        throw new Exception(
            'Database connection failed.'
        );
    }



    // =====================================================
    // 1. SALES RETURNS
    //
    // return_header_stat = 1
    // means completed / processed return.
    //
    // We include:
    //
    // return_type = 1 -> Cash Refund
    // return_type = 2 -> Exchange
    //
    // because this card represents ALL sales returns.
    //
    // Amount = SUM(return_amount)
    // Count  = Number of return records
    // =====================================================

    $salesReturnSql = "

        SELECT

            COALESCE(
                SUM(
                    COALESCE(
                        r.return_amount,
                        0
                    )
                ),
                0
            ) AS return_amount,


            COUNT(
                r.RIHID
            ) AS return_count


        FROM retrun_invoice_header r


        WHERE

            r.shopID =
                :shop_id

            AND

            r.EffectiveDate =
                :selected_date

            AND

            r.return_header_stat = 1

    ";


    $stmt =
        $db->prepare(
            $salesReturnSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $salesReturnRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $salesReturnAmount =
        isset(
            $salesReturnRow['return_amount']
        )
            ? (float)$salesReturnRow['return_amount']
            : 0;


    $salesReturnCount =
        isset(
            $salesReturnRow['return_count']
        )
            ? (int)$salesReturnRow['return_count']
            : 0;



    // =====================================================
    // 2. DIRECT SUPPLIER PAYMENTS
    //
    // suppliertransactions
    //
    // Only transactions belonging to a GRN where:
    //
    // GRNStat = 3
    //
    // PMID 9 is excluded because it represents supplier
    // credit, not an actual payment.
    // =====================================================

    $directSupplierPaymentSql = "

        SELECT

            COALESCE(
                SUM(
                    COALESCE(
                        st.TransferAmount,
                        0
                    )
                ),
                0
            ) AS payment_amount,


            COUNT(
                st.TRID
            ) AS payment_count


        FROM suppliertransactions st


        INNER JOIN grnheader gh

            ON gh.GHID =
            st.GRNHeader_GHID


        WHERE

            gh.shop_SHID =
                :shop_id

            AND

            gh.GRNStat = 3

            AND

            st.TransactionStat = 1

            AND

            st.paymethod_PMID <> 9

            AND

            COALESCE(
                st.TransferAmount,
                0
            ) > 0

            AND

            COALESCE(
                DATE(st.tran_date),
                gh.EffectiveDate
            ) =
                :selected_date

    ";


    $stmt =
        $db->prepare(
            $directSupplierPaymentSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $directSupplierPaymentRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $directSupplierPaymentAmount =
        isset(
            $directSupplierPaymentRow['payment_amount']
        )
            ? (float)$directSupplierPaymentRow['payment_amount']
            : 0;


    $directSupplierPaymentCount =
        isset(
            $directSupplierPaymentRow['payment_count']
        )
            ? (int)$directSupplierPaymentRow['payment_count']
            : 0;



    // =====================================================
    // 3. SUPPLIER CREDIT PAYMENTS
    //
    // supcredittransactions
    //
    // These are repayments made later against supplier
    // credit.
    //
    // We join grnheader using grn_GHI so:
    // - shop is verified
    // - related GRN must be GRNStat = 3
    // =====================================================

    $supplierCreditPaymentSql = "

        SELECT

            COALESCE(
                SUM(
                    COALESCE(
                        sct.supcreditTransactionAmount,
                        0
                    )
                ),
                0
            ) AS payment_amount,


            COUNT(
                sct.SCTID
            ) AS payment_count


        FROM supcredittransactions sct


        INNER JOIN grnheader gh

            ON gh.GHID =
            sct.grn_GHI


        WHERE

            gh.shop_SHID =
                :shop_id

            AND

            gh.GRNStat = 3

            AND

            sct.createDate =
                :selected_date

            AND

            sct.supcreditTransactionStat = 1

            AND

            COALESCE(
                sct.supcreditTransactionAmount,
                0
            ) > 0

    ";


    $stmt =
        $db->prepare(
            $supplierCreditPaymentSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $supplierCreditPaymentRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $supplierCreditPaymentAmount =
        isset(
            $supplierCreditPaymentRow['payment_amount']
        )
            ? (float)$supplierCreditPaymentRow['payment_amount']
            : 0;


    $supplierCreditPaymentCount =
        isset(
            $supplierCreditPaymentRow['payment_count']
        )
            ? (int)$supplierCreditPaymentRow['payment_count']
            : 0;



    // =====================================================
    // 4. TOTAL SUPPLIER PAYMENTS
    //
    // suppliertransactions
    // +
    // supcredittransactions
    // =====================================================

    $supplierPaymentAmount =
        $directSupplierPaymentAmount
        +
        $supplierCreditPaymentAmount;


    $supplierPaymentCount =
        $directSupplierPaymentCount
        +
        $supplierCreditPaymentCount;

    // =====================================================
    // 5. DISCOUNTS GIVEN
    //
    // DiscountAmount already contains:
    // Line Discount + Invoice Discount
    //
    // Only active invoices with invoice details.
    // =====================================================

    $discountSql = "

        SELECT

            COALESCE(
                SUM(
                    COALESCE(
                        h.DiscountAmount,
                        0
                    )
                ),
                0
            ) AS discount_amount,


            COALESCE(
                SUM(
                    COALESCE(
                        h.GrossAmount,
                        0
                    )
                ),
                0
            ) AS gross_sales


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
            $discountSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $discountRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $discountAmount =
        isset(
            $discountRow['discount_amount']
        )
            ? (float)$discountRow['discount_amount']
            : 0;


    $grossSales =
        isset(
            $discountRow['gross_sales']
        )
            ? (float)$discountRow['gross_sales']
            : 0;


    // =====================================================
    // Discount Percentage
    // =====================================================

    $discountPercentage = 0;


    if ($grossSales > 0)
    {
        $discountPercentage =
            (
                $discountAmount /
                $grossSales
            )
            *
            100;
    }
    // =====================================================
    // Success Response
    // =====================================================

    $response = [

        'status' => 1,

        'message' =>
            'Additional summary loaded successfully.',

        'data' => [

            'selectedDate' =>
                $selectedDate,


            // =========================================
            // Sales Returns
            // =========================================

            'salesReturns' => [

                'amount' =>
                    round(
                        $salesReturnAmount,
                        2
                    ),

                'count' =>
                    $salesReturnCount

            ],


            // =========================================
            // Supplier Payments
            // =========================================

            'supplierPayments' => [

                'amount' =>
                    round(
                        $supplierPaymentAmount,
                        2
                    ),

                'count' =>
                    $supplierPaymentCount,


                // Useful while testing
                'directAmount' =>
                    round(
                        $directSupplierPaymentAmount,
                        2
                    ),

                'directCount' =>
                    $directSupplierPaymentCount,

                'creditPaymentAmount' =>
                    round(
                        $supplierCreditPaymentAmount,
                        2
                    ),

                'creditPaymentCount' =>
                    $supplierCreditPaymentCount

            ],


            // =========================================
            // Discounts
            // =========================================

            'discounts' => [

                'amount' =>
                    round(
                        $discountAmount,
                        2
                    ),

                'grossSales' =>
                    round(
                        $grossSales,
                        2
                    ),

                'percentage' =>
                    round(
                        $discountPercentage,
                        2
                    )

            ]

        ]

    ];

}
catch (Throwable $e)
{

    // =====================================================
    // Log Actual Error
    // =====================================================

    error_log(

        'Additional Summary Error: '
        .
        $e->getMessage()

    );


    // =====================================================
    // Safe Response
    // =====================================================

    $response = [

        'status' => 0,

        'message' =>
            'Unable to load additional summary.',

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