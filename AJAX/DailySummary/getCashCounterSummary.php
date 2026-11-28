
<?php
if (session_status() === PHP_SESSION_NONE)
{
    session_start();
}
require_once '../../Includes/config.php';
require_once '../../Model/DB_Class.php';

header('Content-Type: application/json; charset=utf-8');

date_default_timezone_set("Asia/Colombo");

try
{
    // =====================================================
    // Session
    // =====================================================

    if (
        !isset($_SESSION['shop_id']) ||
        empty($_SESSION['shop_id'])
    )
    {
        throw new Exception("Invalid shop session.");
    }

    $shop_id = (int) $_SESSION['shop_id'];


    // =====================================================
    // Validate Selected Date
    // =====================================================

    $selectedDate = $_POST['date'] ?? '';

    if (
        !preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)
    )
    {
        throw new Exception("Invalid date.");
    }

    $dateParts = explode('-', $selectedDate);

    if (
        !checkdate(
            (int) $dateParts[1],
            (int) $dateParts[2],
            (int) $dateParts[0]
        )
    )
    {
        throw new Exception("Invalid date.");
    }


    // =====================================================
    // Database
    // =====================================================

    $dbObj = new DBTransactions();


    // =====================================================
    // Get All Counters For Selected Date
    // Include Both Open And Closed Counters
    // =====================================================

    $sql = "

        SELECT

            cc.CCID,
            cc.CounterDate,
            cc.CounterStartTime,
            cc.CounterEndTime,
            cc.StartBalance,
            cc.EndBalance,

            u.UserName,

            IFNULL(
                (
                    SELECT
                        SUM(
                            t.TransferAmount -
                            IFNULL(ih.CustBalance, 0)
                        )

                    FROM invoiceheader ih

                    INNER JOIN transactions t
                        ON t.InvoiceHeader_IHID = ih.IHID

                    INNER JOIN paymethod pm
                        ON pm.PMID = t.paymethod_PMID

                    WHERE
                        ih.CashCounter_CCID = cc.CCID
                        AND pm.PMID = 1

                ),
                0
            ) AS CashSales,


            IFNULL(
                (
                    SELECT
                        SUM(rih.return_amount)

                    FROM retrun_invoice_header rih

                    WHERE
                        rih.CashCounter_CCID = cc.CCID
                        AND rih.return_type = 1
                        AND rih.return_header_stat = 1

                ),
                0
            ) AS CashRefunds,


            IFNULL(
                (
                    SELECT
                        SUM(et.expTransactionAmount)

                    FROM expensetransactions et

                    INNER JOIN expenses e
                        ON e.EPID = et.expense_id

                    WHERE
                        e.EffectiveDate = cc.CounterDate
                        AND e.counter_id = cc.CCID
                        AND e.status = 1
                        AND e.is_deleted = 0
                        AND et.paymethod_id = 1
                        AND et.expTransactionStat = 1

                ),
                0
            ) AS CashExpenses


        FROM cashcounter cc

        INNER JOIN user u
            ON u.USID = cc.user_USID

        WHERE
            cc.shop_SHID = $shop_id
            AND cc.CounterDate = '$selectedDate'

        ORDER BY
            cc.CounterStartTime ASC,
            cc.CCID ASC

    ";


    $counterData = $dbObj->getData($sql);


    // =====================================================
    // Initialize Totals
    // =====================================================

    $totals = [

        "openingCash" => 0,
        "cashSales" => 0,
        "cashExpenses" => 0,
        "cashRefunds" => 0,

        "systemCash" => 0,
        "physicalClosing" => 0,
        "difference" => 0

    ];


    $counters = [];

    $allCountersClosed = true;


    // =====================================================
    // Process Individual Counters
    // =====================================================

    if (!empty($counterData))
    {
        foreach ($counterData as $row)
        {
            $counterId = (int) $row['CCID'];

            $openingCash = (float) $row['StartBalance'];

            $cashSales = (float) $row['CashSales'];

            $cashExpenses = (float) $row['CashExpenses'];

            $cashRefunds = (float) $row['CashRefunds'];


            // =================================================
            // Calculate Expected System Cash
            // =================================================

            $systemCash =
                $openingCash
                + $cashSales
                - $cashExpenses
                - $cashRefunds;


            // =================================================
            // Check Counter Closing Status
            // =================================================

            $physicalClosing = null;

            $difference = null;

            $isClosed =
                $row['EndBalance'] !== null &&
                $row['CounterEndTime'] !== null &&
                $row['CounterEndTime'] !== '';


            if ($isClosed)
            {
                $physicalClosing = (float) $row['EndBalance'];

                // Expected Cash - Actual Physical Cash
                $difference =
                    $systemCash - $physicalClosing;
            }
            else
            {
                $allCountersClosed = false;
            }


            // =================================================
            // Format Counter Times
            // =================================================

            $startTime = !empty($row['CounterStartTime'])
                ? date(
                    "h:i A",
                    strtotime($row['CounterStartTime'])
                )
                : null;


            $endTime = !empty($row['CounterEndTime'])
                ? date(
                    "h:i A",
                    strtotime($row['CounterEndTime'])
                )
                : null;


            // =================================================
            // Individual Counter Data
            // =================================================

            $counters[] = [

                "counterId" => $counterId,

                "counterName" => "Counter #" . $counterId,

                "userName" => $row['UserName'],

                "startTime" => $startTime,

                "endTime" => $endTime,

                "openingCash" => round($openingCash, 2),

                "cashSales" => round($cashSales, 2),

                "cashExpenses" => round($cashExpenses, 2),

                "cashRefunds" => round($cashRefunds, 2),

                "systemCash" => round($systemCash, 2),

                "physicalClosing" => $physicalClosing !== null
                    ? round($physicalClosing, 2)
                    : null,

                "difference" => $difference !== null
                    ? round($difference, 2)
                    : null

            ];


            // =================================================
            // Add To Combined Totals
            // =================================================

            $totals['openingCash'] += $openingCash;

            $totals['cashSales'] += $cashSales;

            $totals['cashExpenses'] += $cashExpenses;

            $totals['cashRefunds'] += $cashRefunds;

            $totals['systemCash'] += $systemCash;


            if ($isClosed)
            {
                $totals['physicalClosing'] += $physicalClosing;

                $totals['difference'] += $difference;
            }

        }
    }


    // =====================================================
    // Finalize Combined Totals
    // =====================================================

    $totals['openingCash'] =
        round($totals['openingCash'], 2);

    $totals['cashSales'] =
        round($totals['cashSales'], 2);

    $totals['cashExpenses'] =
        round($totals['cashExpenses'], 2);

    $totals['cashRefunds'] =
        round($totals['cashRefunds'], 2);

    $totals['systemCash'] =
        round($totals['systemCash'], 2);


    // Only show combined physical closing and difference
    // when every counter has been closed.

    if ($allCountersClosed && !empty($counters))
    {
        $totals['physicalClosing'] =
            round($totals['physicalClosing'], 2);

        $totals['difference'] =
            round($totals['difference'], 2);
    }
    else
    {
        $totals['physicalClosing'] = null;

        $totals['difference'] = null;
    }


    // =====================================================
    // JSON Response
    // =====================================================

    echo json_encode([

        "status" => 1,

        "data" => [

            "totals" => $totals,

            "counters" => $counters

        ]

    ]);

}
catch (Throwable $e)
{
    error_log(
        "Cash Counter Summary Error: " .
        $e->getMessage() .
        " in " . $e->getFile() .
        " on line " . $e->getLine()
    );

    http_response_code(500);

    echo json_encode([
        "status" => 0,
        "message" => $e->getMessage(),
        "file" => basename($e->getFile()),
        "line" => $e->getLine()
    ]);
}
?>
