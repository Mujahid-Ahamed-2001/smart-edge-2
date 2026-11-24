
<?php

session_start();

header('Content-Type: application/json; charset=utf-8');

include '../../Includes/config.php';
include "../../Model/DB_Class.php";

$response = [
    'status' => 0,
    'message' => 'Unable to retrieve customer information.'
];

try {

    // Validate session
    if (
        !isset($_SESSION['shop_id']) ||
        !isset($_SESSION['user_id'])
    ) {
        throw new Exception('Session expired. Please login again.');
    }

    $shop_id = (int) $_SESSION['shop_id'];

    // Validate customer ID
    $CTID = isset($_GET['CTID']) ? (int) $_GET['CTID'] : 0;

    if ($CTID <= 0) {
        throw new Exception('Invalid customer selected.');
    }

    $dbObj = new DBTransactions();

    /*
    |--------------------------------------------------------------------------
    | Customer Information + Outstanding Balance
    |--------------------------------------------------------------------------
    |
    | 1. Creditcustomer:
    |    GUI POS credit sales, repayments and adjustments.
    |
    | 2. Wholesale invoices:
    |    NetAmount - total successful transactions.
    |
    |    Only include invoices:
    |    - Inv_Type = 1
    |    - InvStat = 1
    |    - Have at least one invoice detail
    |    - Do not exist in creditcustomer
    |
    */

    $sql = "SELECT

            c.CTID,

            COALESCE(c.MaxCreditAmount, 0) AS MaxCreditAmount,

            (
                /* GUI POS / Customer Credit Ledger */

                COALESCE(
                    (
                        SELECT SUM(
                            COALESCE(cc.CreditAmount, 0) -
                            COALESCE(cc.DebitAmount, 0)
                        )

                        FROM creditcustomer cc

                        WHERE cc.Customers_CTID = c.CTID
                        AND cc.shop_SHID = c.shop_SHID
                        AND cc.CreditStat = 1

                    ), 0
                )

                +

                /* Wholesale Invoice Outstanding */

                COALESCE(
                    (
                        SELECT SUM(
                            GREATEST(
                                COALESCE(ih.NetAmount, 0) -
                                COALESCE(
                                    (
                                        SELECT SUM(
                                            COALESCE(tr.TransferAmount, 0)
                                        )

                                        FROM transactions tr

                                        WHERE tr.InvoiceHeader_IHID = ih.IHID
                                        AND tr.TransactionStat = 1

                                    ), 0
                                ),
                                0
                            )
                        )

                        FROM invoiceheader ih

                        WHERE ih.customers_CTID = c.CTID

                        AND ih.shop_SHID = c.shop_SHID

                        AND ih.Inv_Type = 1

                        AND ih.InvStat = 1

                        /* Invoice must have at least one item */

                        AND EXISTS (
                            SELECT 1

                            FROM invoicedetails id

                            WHERE id.InvoiceHeader_IHID = ih.IHID
                            AND id.shop_id = ih.shop_SHID
                        )

                        /* Exclude invoices already recorded in creditcustomer */

                        AND NOT EXISTS (
                            SELECT 1

                            FROM creditcustomer cc2

                            WHERE cc2.invoice_header_id = ih.IHID
                            AND cc2.shop_SHID = ih.shop_SHID
                        )

                    ), 0
                )

            ) AS OutstandingBalance

        FROM customers c

        WHERE c.CTID = ?
        AND c.shop_SHID = ?
        AND c.CustStat = 1

        LIMIT 1
    ";

    $customerData = $dbObj->getMultipleData(
        $sql,
        [
            $CTID,
            $shop_id
        ]
    );

    if (empty($customerData)) {
        throw new Exception('Customer not found or inactive.');
    }

    $customer = $customerData[0];

    $response = [
        'status' => 1,
        'message' => 'Customer information retrieved successfully.',

        'customer' => [
            'CTID' => (int) $customer['CTID'],

            'MaxCreditAmount' => (float) $customer['MaxCreditAmount'],

            'OutstandingBalance' => (float) $customer['OutstandingBalance']
        ]
    ];

} catch (Exception $e) {

    $response = [
        'status' => 0,
        'message' => $e->getMessage()
    ];

} catch (Throwable $e) {

    error_log('Wholesale Customer Info Error: ' . $e->getMessage());

    $response = [
        'status' => 0,
        'message' => 'An unexpected error occurred while retrieving customer information.'
    ];

}

echo json_encode($response, JSON_INVALID_UTF8_SUBSTITUTE);

?>
