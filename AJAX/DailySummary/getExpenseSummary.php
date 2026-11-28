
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


class ExpenseSummaryDb extends Dbh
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
        'Unable to load expense summary.',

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
        $dateObject->format('Y-m-d') !== $selectedDate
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
        new ExpenseSummaryDb();


    $db =
        $database->getConnection();


    if (!$db)
    {
        throw new Exception(
            'Database connection failed.'
        );
    }


    // =====================================================
    // Common Expense Conditions
    //
    // status = 1       -> Active expenses
    // is_deleted = 0   -> Not deleted
    //
    // EffectiveDate   -> Selected date
    // shop_SHID       -> Current shop
    // =====================================================


    // =====================================================
    // 1. EXPENSE OVERVIEW
    //
    // Total Expenses
    // Expense Count
    // Daily Expenses
    // Monthly Expenses
    //
    // IMPORTANT:
    // We use expenses.ExpenseAmount directly.
    //
    // We do NOT join expensetransactions here because
    // one expense can have multiple payment transactions.
    // =====================================================

    $expenseOverviewSql = "

        SELECT

            COALESCE(
                SUM(
                    COALESCE(
                        e.ExpenseAmount,
                        0
                    )
                ),
                0
            ) AS total_expenses,


            COUNT(
                e.EPID
            ) AS expense_count,


            COALESCE(
                SUM(
                    CASE

                        WHEN LOWER(
                            TRIM(et.expense_type)
                        ) = 'daily'

                        THEN COALESCE(
                            e.ExpenseAmount,
                            0
                        )

                        ELSE 0

                    END
                ),
                0
            ) AS daily_total,


            COALESCE(
                SUM(
                    CASE

                        WHEN LOWER(
                            TRIM(et.expense_type)
                        ) = 'monthly'

                        THEN COALESCE(
                            e.ExpenseAmount,
                            0
                        )

                        ELSE 0

                    END
                ),
                0
            ) AS monthly_total


        FROM expenses e


        LEFT JOIN expensecategory ec

            ON ec.ECID =
               e.expensecategory_id


        LEFT JOIN expensetype et

            ON et.ETID =
               ec.expense_ETID


        WHERE

            e.shop_SHID =
                :shop_id

            AND

            e.EffectiveDate =
                :selected_date

            AND

            e.status = 1

            AND

            e.is_deleted = 0

    ";


    $stmt =
        $db->prepare(
            $expenseOverviewSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $expenseOverviewRow =
        $stmt->fetch(
            PDO::FETCH_ASSOC
        );


    $totalExpenses =
        isset(
            $expenseOverviewRow['total_expenses']
        )
            ? (float)$expenseOverviewRow['total_expenses']
            : 0;


    $expenseCount =
        isset(
            $expenseOverviewRow['expense_count']
        )
            ? (int)$expenseOverviewRow['expense_count']
            : 0;


    $dailyTotal =
        isset(
            $expenseOverviewRow['daily_total']
        )
            ? (float)$expenseOverviewRow['daily_total']
            : 0;


    $monthlyTotal =
        isset(
            $expenseOverviewRow['monthly_total']
        )
            ? (float)$expenseOverviewRow['monthly_total']
            : 0;



    // =====================================================
    // 2. EXPENSE CATEGORY BREAKDOWN
    //
    // Group expenses by category.
    //
    // Amount = SUM(ExpenseAmount)
    //
    // Categories without a matching record will be
    // displayed as Uncategorized.
    // =====================================================

    $expenseCategorySql = "

        SELECT

            COALESCE(
                ec.ECID,
                0
            ) AS category_id,


            COALESCE(
                NULLIF(
                    TRIM(ec.expense_ctg),
                    ''
                ),
                'Uncategorized'
            ) AS category_name,


            COALESCE(
                SUM(
                    COALESCE(
                        e.ExpenseAmount,
                        0
                    )
                ),
                0
            ) AS category_amount,


            COUNT(
                e.EPID
            ) AS expense_count


        FROM expenses e


        LEFT JOIN expensecategory ec

            ON ec.ECID =
               e.expensecategory_id


        WHERE

            e.shop_SHID =
                :shop_id

            AND

            e.EffectiveDate =
                :selected_date

            AND

            e.status = 1

            AND

            e.is_deleted = 0


        GROUP BY

            ec.ECID,

            ec.expense_ctg


        ORDER BY

            category_amount DESC

    ";


    $stmt =
        $db->prepare(
            $expenseCategorySql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $expenseCategoryRows =
        $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );


    $categories = [];


    foreach ($expenseCategoryRows as $row)
    {

        $categories[] = [

            'id' =>
                (int)$row['category_id'],

            'name' =>
                $row['category_name'],

            'amount' =>
                round(
                    (float)$row['category_amount'],
                    2
                ),

            'count' =>
                (int)$row['expense_count']

        ];

    }



    // =====================================================
    // 3. RECENT EXPENSES
    //
    // Get the latest 5 expenses for the selected date.
    //
    // EPID DESC -> Latest inserted expense first.
    // =====================================================

    $recentExpensesSql = "

        SELECT

            e.EPID AS expense_id,


            COALESCE(
                NULLIF(
                    TRIM(e.ExpenseReason),
                    ''
                ),
                'No description'
            ) AS expense_description,


            COALESCE(
                NULLIF(
                    TRIM(ec.expense_ctg),
                    ''
                ),
                'Uncategorized'
            ) AS category_name,


            COALESCE(
                e.ExpenseAmount,
                0
            ) AS expense_amount,


            e.EffectiveDate AS effective_date,


            et.expense_type AS expense_type


        FROM expenses e


        LEFT JOIN expensecategory ec

            ON ec.ECID =
               e.expensecategory_id


        LEFT JOIN expensetype et

            ON et.ETID =
               ec.expense_ETID


        WHERE

            e.shop_SHID =
                :shop_id

            AND

            e.EffectiveDate =
                :selected_date

            AND

            e.status = 1

            AND

            e.is_deleted = 0


        ORDER BY

            e.EPID DESC


        LIMIT 5

    ";


    $stmt =
        $db->prepare(
            $recentExpensesSql
        );


    $stmt->execute([

        ':shop_id' =>
            $shopId,

        ':selected_date' =>
            $selectedDate

    ]);


    $recentExpenseRows =
        $stmt->fetchAll(
            PDO::FETCH_ASSOC
        );


    $recentExpenses = [];


    foreach ($recentExpenseRows as $row)
    {

        $recentExpenses[] = [

            'id' =>
                (int)$row['expense_id'],

            'description' =>
                $row['expense_description'],

            'category' =>
                $row['category_name'],

            'amount' =>
                round(
                    (float)$row['expense_amount'],
                    2
                ),

            'date' =>
                $row['effective_date'],

            'type' =>
                $row['expense_type']

        ];

    }



    // =====================================================
    // 4. SUCCESS RESPONSE
    // =====================================================

    $response = [

        'status' => 1,

        'message' =>
            'Expense summary loaded successfully.',

        'data' => [

            'selectedDate' =>
                $selectedDate,


            // =========================================
            // Expense Overview
            // =========================================

            'totalExpenses' =>
                round(
                    $totalExpenses,
                    2
                ),


            'expenseCount' =>
                $expenseCount,


            'dailyTotal' =>
                round(
                    $dailyTotal,
                    2
                ),


            'monthlyTotal' =>
                round(
                    $monthlyTotal,
                    2
                ),


            // =========================================
            // Category Breakdown
            // =========================================

            'categories' =>
                $categories,


            // =========================================
            // Recent Expenses
            // =========================================

            'recentExpenses' =>
                $recentExpenses

        ]

    ];

}
catch (Throwable $e)
{

    // =====================================================
    // Log Actual Error
    // =====================================================

    error_log(

        'Expense Summary Error: '
        .
        $e->getMessage()

    );


    // =====================================================
    // Safe Response
    // =====================================================

    $response = [

        'status' => 0,

        'message' =>
            'Unable to load expense summary.',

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

