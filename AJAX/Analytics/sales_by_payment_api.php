<?php

session_start();

include "../../Includes/config.php";
include "../../Model/DB_Class.php";

$dbObj = new DBTransactions();

$shop_id = $_SESSION["shop_id"] ?? 0;


// Get date range or default to current month
$start = !empty($_GET['start'])
    ? $_GET['start']
    : date('Y-m-01');

$end = !empty($_GET['end'])
    ? $_GET['end']
    : date('Y-m-t');


$PaymethodName = [];
$TotalAmount = [];


// =========================================================
// Payment Collection
//
// Cash:
// Cash Transactions
// - Customer Balance / Change
// - Cash Refunds
//
// Other payment methods:
// Actual transaction amount
// =========================================================

$sql = "SELECT

        pm.PaymethodName,

        SUM(x.amount) AS TotalAmount


    FROM
    (

        /* ===============================================
           SALES PAYMENTS
        =============================================== */

        SELECT

            p.paymethod_PMID,

            CASE

                WHEN p.paymethod_PMID = 1

                THEN GREATEST(

                    p.payment_amount
                    -
                    IFNULL(
                        h.CustBalance,
                        0
                    ),

                    0
                )


                ELSE
                    p.payment_amount

            END AS amount


        FROM
        (

            /* Aggregate payment method per invoice first */

            SELECT

                InvoiceHeader_IHID,

                paymethod_PMID,

                SUM(
                    IFNULL(
                        TransferAmount,
                        0
                    )
                ) AS payment_amount


            FROM transactions


            WHERE
                TransactionStat = 1


            GROUP BY

                InvoiceHeader_IHID,

                paymethod_PMID

        ) p


        INNER JOIN invoiceheader h

            ON h.IHID =
               p.InvoiceHeader_IHID


        WHERE

            h.InvStat = 1

            AND

            h.shop_SHID = ?

            AND

            h.EffectiveDate
                BETWEEN ? AND ?

            AND EXISTS
            (
                SELECT 1

                FROM invoicedetails d

                WHERE
                    d.InvoiceHeader_IHID =
                    h.IHID
            )


        /* ===============================================
           CASH REFUNDS

           return_type = 1
           return_header_stat = 1

           Refund is negative Cash Collection
        =============================================== */

        UNION ALL


        SELECT

            1 AS paymethod_PMID,

            -SUM(
                IFNULL(
                    r.return_amount,
                    0
                )
            ) AS amount


        FROM retrun_invoice_header r


        WHERE

            r.shopID = ?

            AND

            r.EffectiveDate
                BETWEEN ? AND ?

            AND

            r.return_type = 1

            AND

            r.return_header_stat = 1


        HAVING
            SUM(
                IFNULL(
                    r.return_amount,
                    0
                )
            ) > 0

    ) x


    INNER JOIN paymethod pm

        ON pm.PMID =
           x.paymethod_PMID


    GROUP BY

        pm.PMID,

        pm.PaymethodName


    ORDER BY

        TotalAmount DESC

";


$params = [

    // Invoice payments
    $shop_id,
    $start,
    $end,

    // Cash refunds
    $shop_id,
    $start,
    $end

];


$paymentCollection =
    $dbObj->getMultipleData(
        $sql,
        $params
    );


$i = 1;


if (!empty($paymentCollection))
{
    foreach ($paymentCollection as $row)
    {
        $PaymethodName[] =
            $i . ". " . $row['PaymethodName'];

        $TotalAmount[] =
            (float)$row['TotalAmount'];

        $i++;
    }
}


echo json_encode([

    "PaymethodName" =>
        $PaymethodName,

    "TotalAmount" =>
        $TotalAmount

]);