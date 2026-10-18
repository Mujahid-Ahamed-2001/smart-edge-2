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


class PaymentCollectionDb extends Dbh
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
        'Unable to load payment collection.',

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
        new PaymentCollectionDb();


    $db =
        $database->getConnection();


    if (!$db)
    {
        throw new Exception(
            'Database connection failed.'
        );
    }


    // =====================================================
    // Payment Collection Query
    //
    // / transaction amounts are never duplicated because
    // of multiple invoice detail rows.
    //
    // TransactionStat = 1
    // InvStat = 1
    // =====================================================

    $sql = "SELECT

            p.paymethod_PMID AS pmid,

            COALESCE(
                pm.PaymethodName,
                CONCAT(
                    'Payment Method ',
                    p.paymethod_PMID
                )
            ) AS payment_name,


            COALESCE(
                SUM(

                    CASE

                        /* ==============================
                        CASH

                        Amount handed over
                        - change returned
                        ============================== */

                        WHEN p.paymethod_PMID = 1

                        THEN GREATEST(

                            p.payment_amount
                            -
                            COALESCE(
                                h.CustBalance,
                                0
                            ),

                            0
                        )


                        /* ==============================
                        OTHER PAYMENT METHODS
                        ============================== */

                        ELSE
                            p.payment_amount

                    END

                ),
                0
            ) AS amount


        FROM
        (

            /* =========================================
            Aggregate transactions per invoice
            and payment method first.

            This means CustBalance will only be
            deducted once from the cash payment
            of an invoice.
            ========================================= */

            SELECT

                InvoiceHeader_IHID,

                paymethod_PMID,

                SUM(
                    COALESCE(
                        TransferAmount,
                        0
                    )
                ) AS payment_amount


            FROM transactions


            WHERE

                TransactionStat = 1

                AND

                COALESCE(
                    TransferAmount,
                    0
                ) > 0


            GROUP BY

                InvoiceHeader_IHID,

                paymethod_PMID

        ) p


        INNER JOIN invoiceheader h

            ON h.IHID =
            p.InvoiceHeader_IHID


        LEFT JOIN paymethod pm

            ON pm.PMID =
            p.paymethod_PMID


        WHERE

            h.shop_SHID =
                :shop_id

            AND

            h.EffectiveDate =
                :selected_date

            AND

            h.InvStat = 1

            AND EXISTS
            (
                SELECT 1

                FROM invoicedetails d

                WHERE
                    d.InvoiceHeader_IHID =
                    h.IHID
            )


        GROUP BY

            p.paymethod_PMID,

            pm.PaymethodName


        ORDER BY

            p.paymethod_PMID ASC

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
    // Cash Refunds
    //
    // return_type = 1       => Cash Refund
    // return_header_stat = 1 => Active Return
    // =====================================================

    $refundSql = "SELECT

            COALESCE(
                SUM(return_amount),
                0
            ) AS cash_refund

        FROM retrun_invoice_header

        WHERE

            shopID =
                :shop_id

            AND

            EffectiveDate =
                :selected_date

            AND

            return_type = 1

            AND

            return_header_stat = 1

    ";


    $refundStmt =
        $db->prepare(
            $refundSql
        );


    $refundStmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $refundRow =
        $refundStmt->fetch(
            PDO::FETCH_ASSOC
        );


    $cashRefund =
        isset($refundRow['cash_refund'])
            ? (float)$refundRow['cash_refund']
            : 0;
    // =====================================================
    // Build Payment Amount Map
    // =====================================================

    $paymentAmounts = [];

    $paymentNames = [];


    foreach ($rows as $row)
    {

        $pmid =
            (int)$row['pmid'];


        $paymentAmounts[$pmid] =
            (float)$row['amount'];


        $paymentNames[$pmid] =
            $row['payment_name'];

    }
    // =====================================================
    // Apply Cash Refund
    // =====================================================

    if ($cashRefund > 0)
    {

        if (!isset($paymentAmounts[1]))
        {
            $paymentAmounts[1] = 0;

            $paymentNames[1] =
                'Cash';
        }


        $paymentAmounts[1] -=
            $cashRefund;

    }

    // =====================================================
    // Build Final Payment Collection
    // =====================================================

    $payments = [];

    $totalCollection = 0;


    foreach ($paymentAmounts as $pmid => $amount)
    {

        $pmid =
            (int)$pmid;


        $amount =
            (float)$amount;


        $totalCollection +=
            $amount;


        $payments[] = [

            'pmid' =>
                $pmid,

            'name' =>
                isset($paymentNames[$pmid])
                    ? $paymentNames[$pmid]
                    : 'Payment Method ' . $pmid,

            'amount' =>
                round(
                    $amount,
                    2
                ),

            'color' =>
                getPaymentColor(
                    $pmid
                )

        ];

    }


    // =====================================================
    // Success Response
    // =====================================================

    $response = [

        'status' => 1,

        'message' =>
            'Payment collection loaded successfully.',

        'data' => [

            'selectedDate' =>
                $selectedDate,

            'total' =>
                round(
                    $totalCollection,
                    2
                ),

            'cashRefund' =>
                round(
                    $cashRefund,
                    2
                ),

            'payments' =>
                $payments

        ]

    ];

}
catch (Throwable $e)
{

    // =====================================================
    // Log Actual Error
    // =====================================================

    error_log(

        'Payment Collection Error: '
        .
        $e->getMessage()

    );


    // =====================================================
    // Safe Response
    // =====================================================

    $response = [

        'status' => 0,

        'message' =>
            'Unable to load payment collection.',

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


// =========================================================
// Payment Method Colour
// =========================================================

function getPaymentColor($pmid)
{

    $pmid =
        (int)$pmid;


    switch ($pmid)
    {

        // Cash
        case 1:
            return 'green';


        // Card
        case 2:
            return 'blue';


        // Bank Transfer
        case 3:
            return 'purple';


        // Cheque
        case 5:
            return 'orange';


        // MintPay
        case 7:
            return 'purple';


        // OnePay
        case 8:
            return 'blue';


        // COD
        case 10:
            return 'orange';


        // Koko
        case 11:
            return 'purple';


        // Vouchers
        case 12:
            return 'green';


        default:
            return 'blue';

    }

}