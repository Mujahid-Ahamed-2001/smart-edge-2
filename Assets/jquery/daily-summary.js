var app_status = $(document).find("#app_status").val();
var query = $(document).find("#query").val();
console.log("App Status "+app_status);
let $table = $('#tbl_products');
let ShopID = $("#shop_id").val();
let print_access = parseInt($("#print_access").val()) || 0;
let verify_access = parseInt($("#verify_access").val()) || 0;
let edit_access = parseInt($("#edit_access").val()) || 0;
let delete_access  = parseInt($("#delete_access ").val()) || 0;
let userType = parseInt($("#userType").val()) || 0;
function TableLoading($table, TableName = "Data") {
    let colCount = $table.find('thead th').length;
    let loaderHtml = `
        <tr class="table-loading">
            <td colspan="${colCount}" class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <div class="mt-2 fw-semibold">Loading ${TableName}...</div>
            </td>
        </tr>
    `;
    $table.find('tbody').html(loaderHtml);
}
function setCustomerCreditLoading(isLoading)
{
    let $section =
        $(".customer-credit-card");


    if (!$section.length)
    {
        return;
    }


    if (isLoading)
    {
        $section.addClass(
            "is-loading"
        );


        if (
            !$section.find(
                ".customer-credit-loading-overlay"
            ).length
        )
        {
            $section.append(`

                <div class="customer-credit-loading-overlay">

                    <div class="customer-credit-loading-content">

                        <div
                            class="spinner-border text-primary"
                            role="status"
                        ></div>

                        <span>
                            Loading customer summary...
                        </span>

                    </div>

                </div>

            `);
        }
    }
    else
    {
        $section.removeClass(
            "is-loading"
        );


        $section.find(
            ".customer-credit-loading-overlay"
        ).remove();
    }
}

let customerCreditRequest = null;


function getCustomerCredit()
{
    let selectedDate =
        $("#daily_summary_date").val();


    if (!selectedDate)
    {
        toastr.warning(
            "Please select a date."
        );


        return $.Deferred()
            .reject()
            .promise();
    }


    if (
        customerCreditRequest &&
        customerCreditRequest.readyState !== 4
    )
    {
        customerCreditRequest.abort();
    }


    setCustomerCreditLoading(
        true
    );


    customerCreditRequest =
        $.ajax({

            url:
                "../AJAX/DailySummary/getCustomerCredit.php",

            type:
                "POST",

            dataType:
                "json",

            data: {

                date:
                    selectedDate

            },


            success:
                function (response)
                {

                    console.log(
                        "Customer Credit:",
                        response
                    );


                    if (
                        response.status == 1 &&
                        response.data
                    )
                    {
                        renderCustomerCredit(
                            response.data
                        );
                    }
                    else
                    {
                        resetCustomerCredit();


                        toastr.error(
                            response.message ||
                            "Unable to load customer and credit summary."
                        );
                    }

                },


            error:
                function (
                    xhr,
                    status,
                    error
                )
                {

                    if (status === "abort")
                    {
                        return;
                    }


                    console.error(
                        "Customer Credit Error:",
                        error
                    );


                    console.error(
                        xhr.responseText
                    );


                    resetCustomerCredit();


                    toastr.error(
                        "Something went wrong while loading customer and credit summary."
                    );

                },


            complete:
                function ()
                {

                    setCustomerCreditLoading(
                        false
                    );

                }

        });


    return customerCreditRequest;
}

function renderCustomerCredit(data)
{
    $("#walk_in_sales").text(
        Number(
            data.walkInSales
        ) || 0
    );


    $("#registered_customers").text(
        Number(
            data.registeredCustomers
        ) || 0
    );


    $("#credit_given_today").text(
        formatCurrency(
            data.creditGivenToday
        )
    );


    $("#credit_collected").text(
        formatCurrency(
            data.creditCollected
        )
    );


    $("#outstanding_customer_credit").text(
        formatCurrency(
            data.outstandingCredit
        )
    );
}

function resetCustomerCredit()
{
    $("#walk_in_sales").text(
        0
    );


    $("#registered_customers").text(
        0
    );


    $("#credit_given_today").text(
        formatCurrency(0)
    );


    $("#credit_collected").text(
        formatCurrency(0)
    );


    $("#outstanding_customer_credit").text(
        formatCurrency(0)
    );
}

let additionalSummaryRequest = null;


function setAdditionalSummaryLoading(isLoading)
{
    const $section =
        $(".additional-summary-column");


    if (!$section.length)
    {
        return;
    }


    if (isLoading)
    {
        $section.addClass(
            "is-loading"
        );


        if (
            !$section.find(
                ".additional-summary-loading-overlay"
            ).length
        )
        {
            $section.append(`

                <div class="additional-summary-loading-overlay">

                    <div class="additional-summary-loading-content">

                        <div
                            class="spinner-border text-primary"
                            role="status"
                        ></div>

                        <span>
                            Loading summary...
                        </span>

                    </div>

                </div>

            `);
        }
    }
    else
    {
        $section.removeClass(
            "is-loading"
        );


        $section.find(
            ".additional-summary-loading-overlay"
        ).remove();
    }
}

function getAdditionalSummary()
{
    let selectedDate =
        $("#daily_summary_date").val();


    if (!selectedDate)
    {
        toastr.warning(
            "Please select a date."
        );


        return $.Deferred()
            .reject()
            .promise();
    }


    if (
        additionalSummaryRequest &&
        additionalSummaryRequest.readyState !== 4
    )
    {
        additionalSummaryRequest.abort();
    }


    setAdditionalSummaryLoading(
        true
    );


    additionalSummaryRequest =
        $.ajax({

            url:
                "../AJAX/DailySummary/getAdditionalSummary.php",

            type:
                "POST",

            dataType:
                "json",

            data: {
                date: selectedDate
            },


            success:
                function (response)
                {

                    console.log(
                        "Additional Summary:",
                        response
                    );


                    if (
                        response.status == 1 &&
                        response.data
                    )
                    {
                        renderAdditionalSummary(
                            response.data
                        );
                    }
                    else
                    {
                        resetAdditionalSummary();


                        toastr.error(
                            response.message ||
                            "Unable to load additional summary."
                        );
                    }

                },


            error:
                function (
                    xhr,
                    status,
                    error
                )
                {

                    if (status === "abort")
                    {
                        return;
                    }


                    console.error(
                        "Additional Summary Error:",
                        error
                    );


                    console.error(
                        xhr.responseText
                    );


                    resetAdditionalSummary();


                    toastr.error(
                        "Something went wrong while loading additional summary."
                    );

                },


            complete:
                function ()
                {

                    setAdditionalSummaryLoading(
                        false
                    );

                }

        });


    return additionalSummaryRequest;
}

function renderAdditionalSummary(data)
{
    if (!data)
    {
        resetAdditionalSummary();
        return;
    }


    // ==========================================
    // Sales Returns
    // ==========================================

    if (data.salesReturns)
    {
        $("#sales_returns_amount").text(
            formatCurrency(
                data.salesReturns.amount
            )
        );


        $("#sales_returns_count").text(
            Number(
                data.salesReturns.count
            ) || 0
        );
    }
    else
    {
        $("#sales_returns_amount").text(
            formatCurrency(0)
        );

        $("#sales_returns_count").text(
            0
        );
    }


    // ==========================================
    // Supplier Payments
    // ==========================================

    if (data.supplierPayments)
    {
        $("#supplier_payment_amount").text(
            formatCurrency(
                data.supplierPayments.amount
            )
        );


        $("#supplier_payment_count").text(
            Number(
                data.supplierPayments.count
            ) || 0
        );
    }
    else
    {
        $("#supplier_payment_amount").text(
            formatCurrency(0)
        );

        $("#supplier_payment_count").text(
            0
        );
    }


    // ==========================================
    // Discounts Given
    // ==========================================

    if (data.discounts)
    {
        $("#discount_given_amount").text(
            formatCurrency(
                data.discounts.amount
            )
        );


        $("#discount_percentage").text(
            formatPercentage(
                data.discounts.percentage
            )
        );
    }
    else
    {
        $("#discount_given_amount").text(
            formatCurrency(0)
        );

        $("#discount_percentage").text(
            "0%"
        );
    }
}

function resetAdditionalSummary()
{
    $("#sales_returns_amount").text(
        formatCurrency(0)
    );

    $("#sales_returns_count").text(
        0
    );


    $("#supplier_payment_amount").text(
        formatCurrency(0)
    );

    $("#supplier_payment_count").text(
        0
    );


    $("#discount_given_amount").text(
        formatCurrency(0)
    );

    $("#discount_percentage").text(
        "0%"
    );
}

function setDailySummaryStatsLoading(
    isLoading
)
{

    let $section =
        $(".daily-summary-stats");


    if (!$section.length)
    {
        return;
    }


    if (isLoading)
    {

        $section.addClass(
            "is-loading"
        );


        $("#daily_summary_refresh")
            .prop(
                "disabled",
                true
            );


        // Prevent duplicate loaders
        if (
            !$section.find(
                ".daily-stats-loading-overlay"
            ).length
        )
        {

            $section.append(`

                <div class="daily-stats-loading-overlay">

                    <div class="daily-stats-loading-content">

                        <div
                            class="spinner-border text-primary"
                            role="status"
                        ></div>

                        <span>
                            Loading summary...
                        </span>

                    </div>

                </div>

            `);

        }

    }
    else
    {

        $section.removeClass(
            "is-loading"
        );


        $section.find(
            ".daily-stats-loading-overlay"
        ).remove();


        $("#daily_summary_refresh")
            .prop(
                "disabled",
                false
            );

    }

}

function setSalesPerformanceLoading(isLoading)
{
    let $section =
        $(".sales-performance-card");


    if (!$section.length)
    {
        return;
    }


    if (isLoading)
    {
        $section.addClass(
            "is-loading"
        );


        // Prevent duplicate loader
        if (
            !$section.find(
                ".sales-performance-loading-overlay"
            ).length
        )
        {
            $section.append(`

                <div class="sales-performance-loading-overlay">

                    <div class="sales-performance-loading-content">

                        <div
                            class="spinner-border text-primary"
                            role="status"
                        ></div>

                        <span>
                            Loading sales performance...
                        </span>

                    </div>

                </div>

            `);
        }
    }
    else
    {
        $section.removeClass(
            "is-loading"
        );


        $section.find(
            ".sales-performance-loading-overlay"
        ).remove();
    }
}

// =========================================================
// Sales Performance AJAX
// =========================================================

let salesPerformanceRequest = null;


function getSalesPerformance()
{
    let selectedDate =
        $("#daily_summary_date").val();


    // ==========================================
    // Validate Date
    // ==========================================

    if (!selectedDate)
    {
        toastr.warning(
            "Please select a date."
        );


        return $.Deferred()
            .reject()
            .promise();
    }


    // ==========================================
    // Abort Previous Request
    // ==========================================

    if (
        salesPerformanceRequest &&
        salesPerformanceRequest.readyState !== 4
    )
    {
        salesPerformanceRequest.abort();
    }


    // ==========================================
    // Show Loader
    // ==========================================

    setSalesPerformanceLoading(
        true
    );


    // ==========================================
    // AJAX
    // ==========================================

    salesPerformanceRequest =
        $.ajax({

            url:
                "../AJAX/DailySummary/getSalesPerformance.php",

            type:
                "POST",

            dataType:
                "json",

            data: {

                date:
                    selectedDate

            },


            success:
                function (response)
                {

                    console.log(
                        "Sales Performance:",
                        response
                    );


                    if (
                        response.status == 1 &&
                        response.data
                    )
                    {
                        renderSalesPerformance(
                            response.data
                        );
                    }
                    else
                    {
                        resetSalesPerformance();


                        toastr.error(
                            response.message ||
                            "Unable to load sales performance."
                        );
                    }

                },


            error:
                function (
                    xhr,
                    status,
                    error
                )
                {

                    // Ignore request aborted
                    // because another date was selected

                    if (
                        status === "abort"
                    )
                    {
                        return;
                    }


                    console.error(
                        "Sales Performance Error:",
                        error
                    );


                    console.error(
                        xhr.responseText
                    );


                    resetSalesPerformance();


                    toastr.error(
                        "Something went wrong while loading sales performance."
                    );

                },


            complete:
                function ()
                {

                    setSalesPerformanceLoading(
                        false
                    );

                }

        });


    return salesPerformanceRequest;
}

function renderSalesPerformance(data)
{
    // ==========================================
    // Average Bill
    // ==========================================

    $("#average_bill").text(
        formatCurrency(
            data.averageBill
        )
    );


    // ==========================================
    // Hourly Sales Chart
    // ==========================================

    renderSalesPerformanceChart(
        Array.isArray(
            data.hourlySales
        )
            ? data.hourlySales
            : []
    );
}

function resetSalesPerformance()
{
    // Average Bill
    $("#average_bill").text(
        formatCurrency(0)
    );


    // Empty chart
    renderSalesPerformanceChart(
        []
    );
}
// =========================================================
// Chart Variable
// =========================================================

let salesPerformanceChart = null;
// =========================================================
// Daily Summary Stats AJAX Request
// =========================================================

let dailySummaryStatsRequest = null;
function getDailySummaryStats()
{
    let selectedDate = $("#daily_summary_date").val();

    if (!selectedDate)
    {
        toastr.warning("Please select a date.");

        return $.Deferred().reject().promise();
    }


    // Cancel previous request
    if (
        dailySummaryStatsRequest &&
        dailySummaryStatsRequest.readyState !== 4
    )
    {
        dailySummaryStatsRequest.abort();
    }


    setDailySummaryStatsLoading(true);


    dailySummaryStatsRequest = $.ajax({

        url: "../AJAX/DailySummary/getDailySummaryStats.php",

        type: "POST",

        dataType: "json",

        data: {
            date: selectedDate
        },


        success: function (response)
        {
            console.log(
                "Daily Summary Stats:",
                response
            );


            if (
                response.status == 1 &&
                response.data
            )
            {
                renderDailySummaryStats(
                    response.data
                );
            }
            else
            {
                resetDailySummaryStats();

                toastr.error(
                    response.message ||
                    "Unable to load daily summary."
                );
            }
        },


        error: function (xhr, status, error)
        {
            if (status === "abort")
            {
                return;
            }


            console.error(
                "Daily Summary Error:",
                error
            );


            console.error(
                xhr.responseText
            );


            resetDailySummaryStats();


            toastr.error(
                "Something went wrong while loading the daily summary."
            );
        },


        complete: function ()
        {
            setDailySummaryStatsLoading(false);
        }

    });


    // IMPORTANT
    return dailySummaryStatsRequest;
}
function renderDailySummaryStats(data)
{

    // ==========================================
    // Net Revenue
    // ==========================================

    $("#net_revenue").text(
        formatCurrency(
            data.netRevenue
        )
    );


    $("#completed_invoice_count").text(
        Number(
            data.completedInvoices
        ) || 0
    );


    // ==========================================
    // Gross Profit
    // ==========================================

    $("#gross_profit").text(
        formatCurrency(
            data.grossProfit
        )
    );


    $("#gross_margin").text(
        formatPercentage(
            data.grossMargin
        )
    );


    // ==========================================
    // Expenses
    // ==========================================

    $("#total_expenses").text(
        formatCurrency(
            data.totalExpenses
        )
    );


    $("#expense_entry_count").text(
        Number(
            data.expenseCount
        ) || 0
    );


    // ==========================================
    // Net Profit
    // ==========================================

    $("#net_profit").text(
        formatCurrency(
            data.netProfit
        )
    );


    // ==========================================
    // Percentage Changes
    // ==========================================

    updateSummaryPercentage(
        "#revenue_percentage",
        data.revenuePercentageChange
    );


    updateSummaryPercentage(
        "#profit_percentage_change",
        data.profitPercentageChange
    );


    // Expense is special:
    // Increasing expense = bad/red
    // Decreasing expense = good/green

    updateSummaryPercentage(
        "#expense_percentage_change",
        data.expensePercentageChange,
        true
    );


    updateSummaryPercentage(
        "#net_profit_percentage_change",
        data.netProfitPercentageChange
    );

}
function resetDailySummaryStats()
{

    $("#net_revenue").text(
        formatCurrency(0)
    );


    $("#completed_invoice_count").text(
        0
    );


    $("#gross_profit").text(
        formatCurrency(0)
    );


    $("#gross_margin").text(
        "0%"
    );


    $("#total_expenses").text(
        formatCurrency(0)
    );


    $("#expense_entry_count").text(
        0
    );


    $("#net_profit").text(
        formatCurrency(0)
    );


    updateSummaryPercentage(
        "#revenue_percentage",
        0
    );


    updateSummaryPercentage(
        "#profit_percentage_change",
        0
    );


    updateSummaryPercentage(
        "#expense_percentage_change",
        0,
        true
    );


    updateSummaryPercentage(
        "#net_profit_percentage_change",
        0
    );

}
function formatPercentage(value)
{

    value =
        Number(value) || 0;


    return (
        value.toFixed(1)
        .replace(
            ".0",
            ""
        ) + "%"
    );

}
function updateSummaryPercentage(
    selector,
    percentage,
    reverseColor = false
)
{

    let $percentage =
        $(selector);


    if (!$percentage.length)
    {
        return;
    }


    percentage =
        Number(percentage) || 0;


    let $container =
        $percentage.closest(
            ".summary-stat-change"
        );


    let $icon =
        $container.find("i");


    $container.removeClass(
        "positive negative"
    );


    // ==========================================
    // Positive Change
    // ==========================================

    if (percentage > 0)
    {

        $icon
            .removeClass(
                "ti-arrow-down"
            )
            .removeClass(
                "ti-minus"
            )
            .addClass(
                "ti-arrow-up"
            );


        if (reverseColor)
        {

            $container.addClass(
                "negative"
            );

        }
        else
        {

            $container.addClass(
                "positive"
            );

        }

    }


    // ==========================================
    // Negative Change
    // ==========================================

    else if (percentage < 0)
    {

        $icon
            .removeClass(
                "ti-arrow-up"
            )
            .removeClass(
                "ti-minus"
            )
            .addClass(
                "ti-arrow-down"
            );


        if (reverseColor)
        {

            $container.addClass(
                "positive"
            );

        }
        else
        {

            $container.addClass(
                "negative"
            );

        }

    }


    // ==========================================
    // No Change
    // ==========================================

    else
    {

        $icon
            .removeClass(
                "ti-arrow-down"
            )
            .addClass(
                "ti-arrow-down"
            );


        $container.addClass(
            "positive"
        );

    }


    $percentage.text(
        Math.abs(percentage)
            .toFixed(1)
            .replace(".0", "")
        +
        "%"
    );

}

const operationSummaryData = {

    paymentCollection: {

        total: 286450,

        payments: [

            {
                name: "Cash",
                amount: 148700,
                color: "green"
            },

            {
                name: "Card",
                amount: 83250,
                color: "blue"
            },

            {
                name: "Bank / QR",
                amount: 39500,
                color: "purple"
            },

            {
                name: "Customer Credit",
                amount: 15000,
                color: "orange"
            }

        ]

    },


    cashCounter: {

        openingCash: 15000,

        cashSales: 148700,

        cashExpenses: 9250,

        systemCash: 154450,

        physicalClosing: 154200,

        difference: -250

    },


    inventory: {

        itemsSold: 376,

        grnReceived: 124,

        lowStock: 18,

        expiringSoon: 7,

        stockValue: 3842900

    }

};
function setTopSellingProductsLoading(isLoading)
{
    let $section =
        $(".top-products-card");


    if (!$section.length)
    {
        return;
    }


    if (isLoading)
    {
        $section.addClass(
            "is-loading"
        );


        if (
            !$section.find(
                ".top-products-loading-overlay"
            ).length
        )
        {
            $section.append(`

                <div class="top-products-loading-overlay">

                    <div class="top-products-loading-content">

                        <div
                            class="spinner-border text-primary"
                            role="status"
                        ></div>

                        <span>
                            Loading top products...
                        </span>

                    </div>

                </div>

            `);
        }
    }
    else
    {
        $section.removeClass(
            "is-loading"
        );


        $section.find(
            ".top-products-loading-overlay"
        ).remove();
    }
}
let topSellingProductsRequest = null;


function getTopSellingProducts()
{
    let selectedDate =
        $("#daily_summary_date").val();


    if (!selectedDate)
    {
        toastr.warning(
            "Please select a date."
        );


        return $.Deferred()
            .reject()
            .promise();
    }


    if (
        topSellingProductsRequest &&
        topSellingProductsRequest.readyState !== 4
    )
    {
        topSellingProductsRequest.abort();
    }


    setTopSellingProductsLoading(
        true
    );


    topSellingProductsRequest =
        $.ajax({

            url:
                "../AJAX/DailySummary/getTopSellingProducts.php",

            type:
                "POST",

            dataType:
                "json",

            data: {

                date:
                    selectedDate

            },


            success:
                function (response)
                {

                    console.log(
                        "Top Selling Products:",
                        response
                    );


                    if (
                        response.status == 1 &&
                        response.data
                    )
                    {
                        renderTopSellingProducts(
                            response.data.products
                        );
                    }
                    else
                    {
                        resetTopSellingProducts();


                        toastr.error(
                            response.message ||
                            "Unable to load top selling products."
                        );
                    }

                },


            error:
                function (
                    xhr,
                    status,
                    error
                )
                {

                    if (
                        status === "abort"
                    )
                    {
                        return;
                    }


                    console.error(
                        "Top Selling Products Error:",
                        error
                    );


                    console.error(
                        xhr.responseText
                    );


                    resetTopSellingProducts();


                    toastr.error(
                        "Something went wrong while loading top selling products."
                    );

                },


            complete:
                function ()
                {

                    setTopSellingProductsLoading(
                        false
                    );

                }

        });


    return topSellingProductsRequest;
}
function renderTopSellingProducts(products)
{
    const $tbody =
        $("#top_products_body");


    $tbody.empty();


    if (
        !Array.isArray(products) ||
        products.length === 0
    )
    {
        $tbody.html(`

            <tr>

                <td
                    colspan="5"
                    class="text-center text-muted py-4"
                >

                    No product sales
                    for this date.

                </td>

            </tr>

        `);


        return;
    }


    products.forEach(
        function (product, index)
        {

            const qty =
                Number(
                    product.qty
                ) || 0;


            const revenue =
                Number(
                    product.revenue
                ) || 0;


            const profit =
                Number(
                    product.profit
                ) || 0;


            const html = `

                <tr>

                    <td>
                        ${index + 1}
                    </td>


                    <td class="product-name">

                        ${escapeHtml(
                            product.name
                        )}

                    </td>


                    <td class="text-center">

                        ${formatQty(qty)}

                    </td>


                    <td class="text-right">

                        ${formatCurrency(
                            revenue
                        )}

                    </td>


                    <td class="text-right">

                        ${formatCurrency(
                            profit
                        )}

                    </td>

                </tr>

            `;


            $tbody.append(
                html
            );

        }
    );
}
function formatQty(qty)
{
    qty =
        Number(qty) || 0;


    return qty.toLocaleString(
        "en-LK",
        {
            minimumFractionDigits: 0,
            maximumFractionDigits: 3
        }
    );
}
function resetTopSellingProducts()
{
    $("#top_products_body").html(`

        <tr>

            <td
                colspan="5"
                class="text-center text-muted py-4"
            >

                No product sales
                for this date.

            </td>

        </tr>

    `);
}
function setInventoryActivityLoading(isLoading)
{
    let $section =
        $(".inventory-activity-card");


    if (!$section.length)
    {
        return;
    }


    if (isLoading)
    {
        $section.addClass(
            "is-loading"
        );


        if (
            !$section.find(
                ".inventory-activity-loading-overlay"
            ).length
        )
        {
            $section.append(`

                <div class="inventory-activity-loading-overlay">

                    <div class="inventory-activity-loading-content">

                        <div
                            class="spinner-border text-primary"
                            role="status"
                        ></div>

                        <span>
                            Loading inventory activity...
                        </span>

                    </div>

                </div>

            `);
        }
    }
    else
    {
        $section.removeClass(
            "is-loading"
        );


        $section.find(
            ".inventory-activity-loading-overlay"
        ).remove();
    }
}

let inventoryActivityRequest = null;


function getInventoryActivity()
{
    let selectedDate =
        $("#daily_summary_date").val();


    if (!selectedDate)
    {
        toastr.warning(
            "Please select a date."
        );


        return $.Deferred()
            .reject()
            .promise();
    }


    if (
        inventoryActivityRequest &&
        inventoryActivityRequest.readyState !== 4
    )
    {
        inventoryActivityRequest.abort();
    }


    setInventoryActivityLoading(
        true
    );


    inventoryActivityRequest =
        $.ajax({

            url:
                "../AJAX/DailySummary/getInventoryActivity.php",

            type:
                "POST",

            dataType:
                "json",

            data: {

                date:
                    selectedDate

            },


            success:
                function (response)
                {

                    console.log(
                        "Inventory Activity:",
                        response
                    );


                    if (
                        response.status == 1 &&
                        response.data
                    )
                    {
                        renderInventoryActivity(
                            response.data
                        );
                    }
                    else
                    {
                        resetInventoryActivity();


                        toastr.error(
                            response.message ||
                            "Unable to load inventory activity."
                        );
                    }

                },


            error:
                function (
                    xhr,
                    status,
                    error
                )
                {

                    if (status === "abort")
                    {
                        return;
                    }


                    console.error(
                        "Inventory Activity Error:",
                        error
                    );


                    console.error(
                        xhr.responseText
                    );


                    resetInventoryActivity();


                    toastr.error(
                        "Something went wrong while loading inventory activity."
                    );

                },


            complete:
                function ()
                {

                    setInventoryActivityLoading(
                        false
                    );

                }

        });


    return inventoryActivityRequest;
}   

function renderInventoryActivity(data)
{
    $("#inventory_items_sold").text(
        Number(data.itemsSold) || 0
    );


    $("#inventory_grn_received").text(
        Number(data.grnReceived) || 0
    );


    $("#inventory_low_stock").text(
        Number(data.lowStock) || 0
    );


    $("#inventory_expiring_soon").text(
        Number(data.expiringSoon) || 0
    );


    $("#inventory_stock_value").text(
        formatCurrency(
            data.stockValue
        )
    );
}
function resetInventoryActivity()
{
    $("#inventory_items_sold").text(0);

    $("#inventory_grn_received").text(0);

    $("#inventory_low_stock").text(0);

    $("#inventory_expiring_soon").text(0);

    $("#inventory_stock_value").text(
        formatCurrency(0)
    );
}
// =========================================================
// Render Sales + Invoice Summary
// =========================================================

function renderDailySalesSummary(data)
{

    // =====================================================
    // Average Bill
    // =====================================================

    $("#average_bill").text(

        formatCurrency(data.averageBill)

    );


    // =====================================================
    // Invoice Summary
    // =====================================================

    $("#invoice_completed").text(
        data.invoiceSummary.completed
    );


    $("#invoice_cash_sales").text(
        data.invoiceSummary.cashSales
    );


    $("#invoice_credit_sales").text(
        data.invoiceSummary.creditSales
    );


    $("#invoice_mixed_payments").text(
        data.invoiceSummary.mixedPayments
    );


    $("#invoice_items_sold").text(
        data.invoiceSummary.itemsSold
    );


    // =====================================================
    // Chart
    // =====================================================

    renderSalesPerformanceChart(
        data.hourlySales
    );

}
function renderSalesPerformanceChart(hourlySales)
{

    const canvas = document.getElementById(
        "salesPerformanceChart"
    );


    if (!canvas)
    {
        return;
    }


    const labels = hourlySales.map(function (item)
    {

        return item.time;

    });


    const values = hourlySales.map(function (item)
    {

        return Number(item.amount) || 0;

    });



    // =====================================================
    // Destroy previous chart
    // Important when refresh AJAX runs
    // =====================================================

    if (salesPerformanceChart)
    {

        salesPerformanceChart.destroy();

    }



    const context = canvas.getContext("2d");


    // =====================================================
    // Gradient
    // =====================================================

    const gradient = context.createLinearGradient(
        0,
        0,
        0,
        250
    );


    gradient.addColorStop(
        0,
        "#2E90FA"
    );


    gradient.addColorStop(
        1,
        "#53B1FD"
    );



    // =====================================================
    // Create Chart
    // =====================================================

    salesPerformanceChart = new Chart(
        context,
        {

            type: "bar",


            data: {

                labels: labels,


                datasets: [

                    {

                        data: values,

                        backgroundColor: gradient,

                        borderColor: "#2E90FA",

                        borderWidth: 0,

                        borderRadius: 5,

                        borderSkipped: false,

                        maxBarThickness: 48

                    }

                ]

            },


            options: {

                responsive: true,

                maintainAspectRatio: false,


                animation: {

                    duration: 500

                },


                plugins: {

                    legend: {

                        display: false

                    },


                    tooltip: {

                        displayColors: false,


                        callbacks: {

                            label: function (context)
                            {

                                return formatCurrency(
                                    context.raw
                                );

                            }

                        }

                    }

                },


                scales: {

                    x: {

                        grid: {

                            display: true,

                            color: "#F2F4F7",

                            drawBorder: false

                        },


                        border: {

                            display: false

                        },


                        ticks: {

                            color: "#667085",

                            font: {

                                size: 11,

                                weight: "500"

                            }

                        }

                    },


                    y: {

                        beginAtZero: true,


                        grid: {

                            color: "#EAECF0",

                            drawBorder: false

                        },


                        border: {

                            display: false

                        },


                        ticks: {

                            color: "#667085",

                            stepSize: 10000,


                            callback: function (value)
                            {

                                if (value >= 1000)
                                {

                                    return (
                                        value / 1000
                                    ) + "K";

                                }


                                return value;

                            },


                            font: {

                                size: 11

                            }

                        }

                    }

                }

            }

        }
    );

}
function formatCurrency(amount)
{

    amount = Number(amount) || 0;


    return "Rs. " + amount.toLocaleString(
        "en-LK",
        {

            maximumFractionDigits: 2

        }
    );

}
function renderOperationSummary(data)
{

    if (!data)
    {
        return;
    }


    // ==========================================
    // Payment Collection
    // ==========================================

    if (data.paymentCollection)
    {

        renderPaymentCollection(
            data.paymentCollection
        );

    }


    


    // ==========================================
    // Inventory
    // ==========================================

    if (data.inventory)
    {

        renderInventoryActivity(
            data.inventory
        );

    }

}

// =========================================================
// CASH COUNTER SUMMARY
// =========================================================

let cashCounterSummaryRequest = null;


// =========================================================
// Loading
// =========================================================

function setCashCounterSummaryLoading(isLoading)
{
    const $section = $("#cash_counter_card");

    if (!$section.length)
    {
        return;
    }

    if (isLoading)
    {
        $section.addClass("is-loading");

        if (!$section.find(".cash-counter-loading-overlay").length)
        {
            $section.append(`
                <div class="cash-counter-loading-overlay">
                    <div class="cash-counter-loading-content">
                        <div
                            class="spinner-border text-primary"
                            role="status"
                        ></div>

                        <span>Loading cash counter summary...</span>
                    </div>
                </div>
            `);
        }
    }
    else
    {
        $section.removeClass("is-loading");

        $section.find(
            ".cash-counter-loading-overlay"
        ).remove();
    }
}


// =========================================================
// AJAX
// =========================================================

function getCashCounterSummary()
{
    // Do not execute when Cash Counter is disabled.
    const cashCounterEnabled =
        Number($("#cash_counter_enabled").val()) === 1;

    if (!cashCounterEnabled)
    {
        return $.Deferred().resolve().promise();
    }

    // Do not execute if the card does not exist.
    if (!$("#cash_counter_card").length)
    {
        return $.Deferred().resolve().promise();
    }

    const selectedDate =
        $("#daily_summary_date").val();

    if (!selectedDate)
    {
        resetCashCounterSummary();

        return $.Deferred().reject().promise();
    }

    // Abort previous request.
    if (
        cashCounterSummaryRequest &&
        cashCounterSummaryRequest.readyState !== 4
    )
    {
        cashCounterSummaryRequest.abort();
    }

    setCashCounterSummaryLoading(true);

    cashCounterSummaryRequest = $.ajax({

        url: "../AJAX/DailySummary/getCashCounterSummary.php",

        type: "POST",

        dataType: "json",

        data: {
            date: selectedDate
        },

        success: function(response)
        {
            console.log("Cash Counter Summary:", response);

            if (
                response.status == 1 &&
                response.data
            )
            {
                renderCashCounterSummary(response.data);
            }
            else
            {
                resetCashCounterSummary();

                toastr.error(
                    response.message ||
                    "Unable to load cash counter summary."
                );
            }
        },

        error: function(xhr, status, error)
        {
            if (status === "abort")
            {
                return;
            }

            console.error(
                "Cash Counter Summary Error:",
                error
            );

            console.error(xhr.responseText);

            resetCashCounterSummary();

            toastr.error(
                "Something went wrong while loading cash counter summary."
            );
        },

        complete: function()
        {
            setCashCounterSummaryLoading(false);
        }

    });

    return cashCounterSummaryRequest;
}


// =========================================================
// Render Main Summary
// =========================================================

function renderCashCounterSummary(data)
{
    if (!data)
    {
        resetCashCounterSummary();
        return;
    }

    const totals = data.totals || {};

    // Counter count
    const counters = Array.isArray(data.counters)
        ? data.counters
        : [];

    $("#cash_counter_count").text(
        counters.length +
        (counters.length === 1 ? " Counter" : " Counters")
    );

    // Combined overview
    $("#counter_total_opening").text(
        formatCurrency(totals.openingCash)
    );

    $("#counter_total_sales").text(
        formatCurrency(totals.cashSales)
    );

    $("#counter_total_expenses").text(
        formatCurrency(totals.cashExpenses)
    );

    $("#counter_total_refunds").text(
        formatCurrency(totals.cashRefunds)
    );

    // Combined closing position
    $("#counter_total_system_cash").text(
        formatCurrency(totals.systemCash)
    );

    $("#counter_total_physical_cash").text(
        totals.physicalClosing === null ||
        totals.physicalClosing === undefined
            ? "Not fully closed"
            : formatCurrency(totals.physicalClosing)
    );

    renderCashCounterTotalDifference(
        totals.difference
    );

    // Individual counters
    renderCashCounterList(counters);
}


// =========================================================
// Render Individual Counter List
// =========================================================

function renderCashCounterList(counters)
{
    const $container = $("#cash_counter_list");

    $container
        .addClass("cash-counter-list")
        .empty();

    if (!Array.isArray(counters) || counters.length === 0)
    {
        $container.html(`
            <div class="cash-counter-empty">
                <i class="ti ti-cash-off"></i>
                <span>No cash counter records available</span>
            </div>
        `);

        return;
    }

    counters.forEach(function(counter)
    {
        const counterId =
            Number(counter.counterId) || 0;

        const counterName =
            counter.counterName ||
            ("Counter #" + counterId);

        const startTime =
            counter.startTime || "Not available";

        const endTime =
            counter.endTime || "Not closed";

        const openingCash =
            Number(counter.openingCash) || 0;

        const cashSales =
            Number(counter.cashSales) || 0;

        const cashExpenses =
            Number(counter.cashExpenses) || 0;

        const cashRefunds =
            Number(counter.cashRefunds) || 0;

        const systemCash =
            Number(counter.systemCash) || 0;

        const physicalClosing =
            counter.physicalClosing === null ||
            counter.physicalClosing === undefined
                ? null
                : Number(counter.physicalClosing);

        const difference =
            counter.difference === null ||
            counter.difference === undefined
                ? null
                : Number(counter.difference);

        const isClosed =
            physicalClosing !== null;

        let differenceHtml = "";

        if (difference === null)
        {
            differenceHtml = `
                <strong>Pending</strong>
            `;
        }
        else
        {
            const differenceClass =
                difference < 0 ? "negative" :
                difference > 0 ? "positive" : "equal";

            const differenceText =
                difference > 0
                    ? "+ " + formatCurrency(difference)
                    : difference < 0
                        ? "- " + formatCurrency(Math.abs(difference))
                        : formatCurrency(0);

            differenceHtml = `
                <strong class="${differenceClass}">
                    ${differenceText}
                </strong>
            `;
        }

        const html = `
            <div class="cash-counter-item">

                <div class="cash-counter-item-header">

                    <div class="cash-counter-item-title">

                        <strong>
                            ${escapeHtml(counterName)}
                        </strong>

                        <span>
                            Counter ID: ${counterId}
                            &nbsp; | &nbsp;
                            ${escapeHtml(startTime)}
                            - ${escapeHtml(endTime)}
                        </span>

                    </div>

                    <span class="cash-counter-status"
                          style="${isClosed ? "" : "background:#fff4e5;color:#b76b00;"}">
                        ${isClosed ? "Closed" : "Open"}
                    </span>

                </div>


                <div class="cash-counter-item-grid">

                    <div class="cash-counter-item-value">
                        <span>Opening Cash</span>
                        <strong>
                            ${formatCurrency(openingCash)}
                        </strong>
                    </div>

                    <div class="cash-counter-item-value">
                        <span>Cash Sales</span>
                        <strong>
                            ${formatCurrency(cashSales)}
                        </strong>
                    </div>

                    <div class="cash-counter-item-value">
                        <span>Cash Expenses</span>
                        <strong>
                            ${formatCurrency(cashExpenses)}
                        </strong>
                    </div>

                    <div class="cash-counter-item-value">
                        <span>Cash Refunds</span>
                        <strong>
                            ${formatCurrency(cashRefunds)}
                        </strong>
                    </div>

                    <div class="cash-counter-item-value">
                        <span>System Cash</span>
                        <strong>
                            ${formatCurrency(systemCash)}
                        </strong>
                    </div>

                    <div class="cash-counter-item-value">
                        <span>Physical Closing</span>
                        <strong>
                            ${physicalClosing === null
                                ? "Not closed"
                                : formatCurrency(physicalClosing)}
                        </strong>
                    </div>

                    <div class="cash-counter-item-value">
                        <span>Difference</span>
                        ${differenceHtml}
                    </div>

                </div>

            </div>
        `;

        $container.append(html);
    });
}


// =========================================================
// Overall Difference
// Expected Cash - Physical Cash
// =========================================================

function renderCashCounterTotalDifference(difference)
{
    const $element =
        $("#counter_total_difference");

    $element.removeClass(
        "negative positive equal"
    );

    if (difference === null || difference === undefined)
    {
        $element
            .text("Pending")
            .removeClass("negative positive equal");

        return;
    }

    difference = Number(difference) || 0;

    if (difference < 0)
    {
        $element.addClass("negative");

        $element.text(
            "- " + formatCurrency(Math.abs(difference))
        );
    }
    else if (difference > 0)
    {
        $element.addClass("positive");

        $element.text(
            "+ " + formatCurrency(difference)
        );
    }
    else
    {
        $element.addClass("equal");

        $element.text(formatCurrency(0));
    }
}


// =========================================================
// Reset
// =========================================================

function resetCashCounterSummary()
{
    $("#cash_counter_count").text("0 Counters");

    $("#counter_total_opening").text(formatCurrency(0));

    $("#counter_total_sales").text(formatCurrency(0));

    $("#counter_total_expenses").text(formatCurrency(0));

    $("#counter_total_refunds").text(formatCurrency(0));

    $("#counter_total_system_cash").text(formatCurrency(0));

    $("#counter_total_physical_cash").text(formatCurrency(0));

    renderCashCounterTotalDifference(0);

    $("#cash_counter_list").html(`
        <div class="cash-counter-empty">
            <i class="ti ti-cash-off"></i>
            <span>No cash counter records available</span>
        </div>
    `);
}

function resetPaymentCollection()
{
    $("#payment_collection_total").text(
        formatCurrency(0)
    );


    $("#payment_collection_list").html(`

        <div class="text-muted py-3 text-center">

            No payments collected
            for this date.

        </div>

    `);
}
function getPaymentColorClass(color)
{
    switch (color)
    {
        case "green":
            return "payment-bar-green";

        case "blue":
            return "payment-bar-blue";

        case "purple":
            return "payment-bar-purple";

        case "orange":
            return "payment-bar-orange";

        case "red":
            return "payment-bar-red";

        default:
            return "payment-bar-blue";
    }
}
function renderPaymentCollection(data)
{

    const total =
        Number(data.total) || 0;


    $("#payment_collection_total").text(
        formatCurrency(total)
    );


    const container =
        $("#payment_collection_list");


    container.empty();


    if (
        !Array.isArray(data.payments) ||
        data.payments.length === 0
    )
    {

        container.html(`
            <div class="text-muted py-3">
                No payments recorded.
            </div>
        `);

        return;
    }


    data.payments.forEach(function (payment)
    {

        const amount =
            Number(payment.amount) || 0;


        let percentage = 0;


        if (total > 0)
        {

            percentage =
                (amount / total) * 100;

        }


        percentage =
            Math.min(
                Math.max(
                    percentage,
                    0
                ),
                100
            );


        const colorClass =
            getPaymentColorClass(
                payment.color
            );


        const html = `

            <div class="payment-collection-item">

                <div class="payment-row-header">

                    <span class="payment-name">
                        ${escapeHtml(payment.name)}
                    </span>

                    <span class="payment-amount">
                        ${formatCurrency(amount)}
                    </span>

                </div>


                <div class="payment-progress-wrapper">

                    <div class="payment-progress">

                        <div
                            class="payment-progress-bar ${colorClass}"
                            style="width: ${percentage.toFixed(1)}%;"
                        ></div>

                    </div>


                    <span class="payment-percentage">

                        ${Math.round(percentage)}%

                    </span>

                </div>

            </div>

        `;


        container.append(html);

    });

}
function getPaymentColorClass(color)
{

    switch (color)
    {

        case "green":

            return "payment-bar-green";


        case "blue":

            return "payment-bar-blue";


        case "purple":

            return "payment-bar-purple";


        case "orange":

            return "payment-bar-orange";


        case "red":

            return "payment-bar-red";


        default:

            return "payment-bar-blue";

    }

}
function renderInventoryActivity(data)
{

    $("#inventory_items_sold").text(
        Number(
            data.itemsSold
        ) || 0
    );


    $("#inventory_grn_received").text(
        Number(
            data.grnReceived
        ) || 0
    );


    $("#inventory_low_stock").text(
        Number(
            data.lowStock
        ) || 0
    );


    $("#inventory_expiring_soon").text(
        Number(
            data.expiringSoon
        ) || 0
    );


    $("#inventory_stock_value").text(
        formatCurrency(
            data.stockValue
        )
    );

}
function escapeHtml(value)
{

    return $("<div>")
        .text(value ?? "")
        .html();

}
function setInvoiceSummaryLoading(isLoading)
{
    let $section =
        $(".invoice-summary-card");


    if (!$section.length)
    {
        return;
    }


    if (isLoading)
    {
        $section.addClass(
            "is-loading"
        );


        if (
            !$section.find(
                ".invoice-summary-loading-overlay"
            ).length
        )
        {
            $section.append(`

                <div class="invoice-summary-loading-overlay">

                    <div class="invoice-summary-loading-content">

                        <div
                            class="spinner-border text-primary"
                            role="status"
                        ></div>

                        <span>
                            Loading invoice summary...
                        </span>

                    </div>

                </div>

            `);
        }
    }
    else
    {
        $section.removeClass(
            "is-loading"
        );


        $section.find(
            ".invoice-summary-loading-overlay"
        ).remove();
    }
}
// =========================================================
// Invoice Summary AJAX
// =========================================================

let invoiceSummaryRequest = null;


function getInvoiceSummary()
{
    let selectedDate =
        $("#daily_summary_date").val();


    // ==========================================
    // Validate Date
    // ==========================================

    if (!selectedDate)
    {
        toastr.warning(
            "Please select a date."
        );


        return $.Deferred()
            .reject()
            .promise();
    }


    // ==========================================
    // Abort Previous Request
    // ==========================================

    if (
        invoiceSummaryRequest &&
        invoiceSummaryRequest.readyState !== 4
    )
    {
        invoiceSummaryRequest.abort();
    }


    // ==========================================
    // Show Loader
    // ==========================================

    setInvoiceSummaryLoading(
        true
    );


    // ==========================================
    // AJAX
    // ==========================================

    invoiceSummaryRequest =
        $.ajax({

            url:
                "../AJAX/DailySummary/getInvoiceSummary.php",

            type:
                "POST",

            dataType:
                "json",

            data: {

                date:
                    selectedDate

            },


            success:
                function (response)
                {

                    console.log(
                        "Invoice Summary:",
                        response
                    );


                    if (
                        response.status == 1 &&
                        response.data
                    )
                    {
                        renderInvoiceSummary(
                            response.data
                        );
                    }
                    else
                    {
                        resetInvoiceSummary();


                        toastr.error(
                            response.message ||
                            "Unable to load invoice summary."
                        );
                    }

                },


            error:
                function (
                    xhr,
                    status,
                    error
                )
                {

                    if (
                        status === "abort"
                    )
                    {
                        return;
                    }


                    console.error(
                        "Invoice Summary Error:",
                        error
                    );


                    console.error(
                        xhr.responseText
                    );


                    resetInvoiceSummary();


                    toastr.error(
                        "Something went wrong while loading invoice summary."
                    );

                },


            complete:
                function ()
                {

                    setInvoiceSummaryLoading(
                        false
                    );

                }

        });


    return invoiceSummaryRequest;
}
function setPaymentCollectionLoading(isLoading)
{
    let $section =
        $(".payment-collection-card");


    if (!$section.length)
    {
        return;
    }


    if (isLoading)
    {
        $section.addClass(
            "is-loading"
        );


        if (
            !$section.find(
                ".payment-collection-loading-overlay"
            ).length
        )
        {
            $section.append(`

                <div class="payment-collection-loading-overlay">

                    <div class="payment-collection-loading-content">

                        <div
                            class="spinner-border text-primary"
                            role="status"
                        ></div>

                        <span>
                            Loading payments...
                        </span>

                    </div>

                </div>

            `);
        }
    }
    else
    {
        $section.removeClass(
            "is-loading"
        );


        $section.find(
            ".payment-collection-loading-overlay"
        ).remove();
    }
}
let paymentCollectionRequest = null;


function getPaymentCollection()
{
    let selectedDate =
        $("#daily_summary_date").val();


    if (!selectedDate)
    {
        toastr.warning(
            "Please select a date."
        );


        return $.Deferred()
            .reject()
            .promise();
    }


    // Cancel previous request
    if (
        paymentCollectionRequest &&
        paymentCollectionRequest.readyState !== 4
    )
    {
        paymentCollectionRequest.abort();
    }


    setPaymentCollectionLoading(
        true
    );


    paymentCollectionRequest =
        $.ajax({

            url:
                "../AJAX/DailySummary/getPaymentCollection.php",

            type:
                "POST",

            dataType:
                "json",

            data: {

                date:
                    selectedDate

            },


            success:
                function (response)
                {

                    console.log(
                        "Payment Collection:",
                        response
                    );


                    if (
                        response.status == 1 &&
                        response.data
                    )
                    {
                        renderPaymentCollection(
                            response.data
                        );
                    }
                    else
                    {
                        resetPaymentCollection();


                        toastr.error(
                            response.message ||
                            "Unable to load payment collection."
                        );
                    }

                },


            error:
                function (
                    xhr,
                    status,
                    error
                )
                {

                    if (
                        status === "abort"
                    )
                    {
                        return;
                    }


                    console.error(
                        "Payment Collection Error:",
                        error
                    );


                    console.error(
                        xhr.responseText
                    );


                    resetPaymentCollection();


                    toastr.error(
                        "Something went wrong while loading payment collection."
                    );

                },


            complete:
                function ()
                {

                    setPaymentCollectionLoading(
                        false
                    );

                }

        });


    return paymentCollectionRequest;
}
function renderInvoiceSummary(data)
{

    // ==========================================
    // Completed
    // ==========================================

    $("#invoice_completed").text(
        Number(data.completed) || 0
    );


    // ==========================================
    // Cash
    // ==========================================

    if (data.showCashSales)
    {

        $("#invoice_cash_sales_row")
            .show();


        $("#invoice_cash_sales").text(
            Number(data.cashSales) || 0
        );

    }
    else
    {

        $("#invoice_cash_sales_row")
            .hide();

    }


    // ==========================================
    // Card
    // ==========================================

    if (data.showCardSales)
    {

        $("#invoice_card_sales_row")
            .show();


        $("#invoice_card_sales").text(
            Number(data.cardSales) || 0
        );

    }
    else
    {

        $("#invoice_card_sales_row")
            .hide();

    }


    // ==========================================
    // Credit
    // ==========================================

    $("#invoice_credit_sales").text(
        Number(data.creditSales) || 0
    );


    // ==========================================
    // Mixed
    // ==========================================

    $("#invoice_mixed_payments").text(
        Number(data.mixedPayments) || 0
    );


    // ==========================================
    // Items Sold
    // ==========================================

    $("#invoice_items_sold").text(
        Number(data.itemsSold) || 0
    );

}
function resetInvoiceSummary()
{

    $("#invoice_completed").text(0);

    $("#invoice_cash_sales").text(0);

    $("#invoice_card_sales").text(0);

    $("#invoice_credit_sales").text(0);

    $("#invoice_mixed_payments").text(0);

    $("#invoice_items_sold").text(0);

}
function getOrdinalSuffix(day)
{
    if (day >= 11 && day <= 13)
    {
        return "th";
    }

    switch (day % 10)
    {
        case 1:
            return "st";

        case 2:
            return "nd";

        case 3:
            return "rd";

        default:
            return "th";
    }
}


function updateTextDate()
{
    const dateValue =
        $("#daily_summary_date").val();


    if (!dateValue)
    {
        $("#summary_generated_date").html("");
        return;
    }


    const date =
        new Date( 
            dateValue + "T00:00:00"
        );


    const day =
        date.getDate();


    const month =
        date.toLocaleDateString(
            "en-GB",
            {
                month: "short"
            }
        );


    const year =
        date.getFullYear();


    const suffix =
        getOrdinalSuffix(day);


    const formattedDate = year + "<sup>" + suffix + "</sup> " + month + " " + day;

    var href = "../Print/daily-summary-"+dateValue;
    $("#summary_generated_date").html(formattedDate);
    $("#btn_print_daily_summary").attr("href",href);
}
function checkError()
{
    const error = $("#error").val();
    if(!error)
    {
        return
    }
    toastr.error(error, "Error");
}
$(document).ready(function(){

    // =========================================================
    // Expense Summary
    // =========================================================

    let expenseSummaryRequest = null;


    // =========================================================
    // Expense Summary Loading
    // =========================================================

    function setExpenseSummaryLoading(isLoading)
    {
        let $section = $(".expense-summary-card");

        if (!$section.length)
        {
            return;
        }

        if (isLoading)
        {
            $section.addClass("is-loading");

            if (!$section.find(".expense-summary-loading-overlay").length)
            {
                $section.append(`

                    <div class="expense-summary-loading-overlay">

                        <div class="expense-summary-loading-content">

                            <div
                                class="spinner-border text-primary"
                                role="status"
                            ></div>

                            <span>
                                Loading expense summary...
                            </span>

                        </div>

                    </div>

                `);
            }
        }
        else
        {
            $section.removeClass("is-loading");

            $section.find(
                ".expense-summary-loading-overlay"
            ).remove();
        }
    }


    // =========================================================
    // Expense Summary AJAX
    // =========================================================

    function getExpenseSummary()
    {
        let selectedDate = $("#daily_summary_date").val();

        if (!selectedDate)
        {
            toastr.warning("Please select a date.");

            return $.Deferred().reject().promise();
        }


        // Cancel previous request

        if (
            expenseSummaryRequest &&
            expenseSummaryRequest.readyState !== 4
        )
        {
            expenseSummaryRequest.abort();
        }


        // Show Loader

        setExpenseSummaryLoading(true);


        // AJAX Request

        expenseSummaryRequest = $.ajax({

            url: "../AJAX/DailySummary/getExpenseSummary.php",

            type: "POST",

            dataType: "json",

            data: {
                date: selectedDate
            },


            success: function(response)
            {
                console.log(
                    "Expense Summary:",
                    response
                );


                if (
                    response.status == 1 &&
                    response.data
                )
                {
                    renderExpenseSummary(response.data);
                }
                else
                {
                    resetExpenseSummary();

                    toastr.error(
                        response.message ||
                        "Unable to load expense summary."
                    );
                }
            },


            error: function(xhr, status, error)
            {
                if (status === "abort")
                {
                    return;
                }


                console.error(
                    "Expense Summary Error:",
                    error
                );


                console.error(xhr.responseText);


                resetExpenseSummary();


                toastr.error(
                    "Something went wrong while loading expense summary."
                );
            },


            complete: function()
            {
                setExpenseSummaryLoading(false);
            }

        });


        return expenseSummaryRequest;
    }


    // =========================================================
    // Render Expense Summary
    // =========================================================

    function renderExpenseSummary(data)
    {
        if (!data)
        {
            resetExpenseSummary();
            return;
        }


        // =====================================================
        // Overview
        // =====================================================

        $("#expense_summary_total").text(
            formatCurrency(data.totalExpenses)
        );


        $("#expense_summary_count").text(
            Number(data.expenseCount) || 0
        );


        $("#expense_daily_total").text(
            formatCurrency(data.dailyTotal)
        );


        $("#expense_monthly_total").text(
            formatCurrency(data.monthlyTotal)
        );


        // =====================================================
        // Category Breakdown
        // =====================================================

        renderExpenseCategories(
            Array.isArray(data.categories)
                ? data.categories
                : [],
            Number(data.totalExpenses) || 0
        );


        // =====================================================
        // Recent Expenses
        // =====================================================

        renderRecentExpenses(
            Array.isArray(data.recentExpenses)
                ? data.recentExpenses
                : []
        );
    }


    // =========================================================
    // Render Expense Categories
    // =========================================================

    function renderExpenseCategories(categories, total)
    {
        const $container = $("#expense_category_list");

        $container.empty();


        if (!categories.length)
        {
            $container.html(`

                <div class="text-center text-muted py-4">

                    No expenses recorded for this date.

                </div>

            `);

            return;
        }


        const progressColors = [
            "expense-progress-green",
            "expense-progress-blue",
            "expense-progress-purple",
            "expense-progress-orange"
        ];


        categories.forEach(function(category, index)
        {
            const amount = Number(category.amount) || 0;


            let percentage = total > 0
                ? (amount / total) * 100
                : 0;


            percentage = Math.min(
                Math.max(percentage, 0),
                100
            );


            const colorClass =
                progressColors[index % progressColors.length];


            const html = `

                <div class="expense-category-item">

                    <div class="expense-category-info">

                        <span class="expense-category-name">

                            ${escapeHtml(category.name)}

                        </span>


                        <strong>

                            ${formatCurrency(amount)}

                        </strong>

                    </div>


                    <div class="expense-category-progress">

                        <div class="expense-category-progress-bar">

                            <div
                                class="expense-progress-fill ${colorClass}"
                                style="width: ${percentage.toFixed(2)}%;"
                            ></div>

                        </div>


                        <span>

                            ${percentage.toFixed(1)}%

                        </span>

                    </div>

                </div>

            `;


            $container.append(html);

        });
    }


    // =========================================================
    // Render Recent Expenses
    // =========================================================

    function renderRecentExpenses(expenses)
    {
        const $tbody = $("#expense_recent_body");

        $tbody.empty();


        if (!expenses.length)
        {
            $tbody.html(`

                <tr>

                    <td
                        colspan="3"
                        class="text-center text-muted py-4"
                    >

                        No expenses recorded for this date.

                    </td>

                </tr>

            `);

            return;
        }


        expenses.forEach(function(expense)
        {
            const html = `

                <tr>

                    <td class="expense-description">

                        ${escapeHtml(expense.description)}

                    </td>


                    <td>

                        <span class="expense-category-badge">

                            ${escapeHtml(expense.category)}

                        </span>

                    </td>


                    <td class="text-right">

                        ${formatCurrency(expense.amount)}

                    </td>

                </tr>

            `;


            $tbody.append(html);

        });
    }


    // =========================================================
    // Reset Expense Summary
    // =========================================================

    function resetExpenseSummary()
    {
        $("#expense_summary_total").text(
            formatCurrency(0)
        );


        $("#expense_summary_count").text(0);


        $("#expense_daily_total").text(
            formatCurrency(0)
        );


        $("#expense_monthly_total").text(
            formatCurrency(0)
        );


        $("#expense_category_list").html(`

            <div class="text-center text-muted py-4">

                No expenses recorded for this date.

            </div>

        `);


        $("#expense_recent_body").html(`

            <tr>

                <td
                    colspan="3"
                    class="text-center text-muted py-4"
                >

                    No expenses recorded for this date.

                </td>

            </tr>

        `);
    }

    $("#headerCollapse2").trigger("click");
    checkError();
    getDailySummaryStats();
    getSalesPerformance();
    getInvoiceSummary();
    getPaymentCollection();
    getCashCounterSummary();
    getInventoryActivity();
    getTopSellingProducts();
    getCustomerCredit();
    getAdditionalSummary();
    getExpenseSummary();
    updateTextDate();
    $(document).on("click", "#daily_summary_refresh", function ()
        {


            getDailySummaryStats();
            getSalesPerformance();
            getInvoiceSummary();
            getPaymentCollection();
            getCashCounterSummary();
            getInventoryActivity();
            getTopSellingProducts();
            getCustomerCredit();
            getAdditionalSummary();
            getExpenseSummary();
            updateTextDate();

        }
    );
    $("#refresh").on("click",
        function ()
        {
            let $btn =
                $(this);

            let $icon =
                $btn.find("i");


            if (
                $btn.hasClass(
                    "refresh-loading"
                )
            )
            {
                return;
            }

            // ==========================================
            // Reset Date To Today
            // ==========================================

            const today =
                new Date()
                    .toLocaleDateString(
                        "en-CA"
                    );


            $("#daily_summary_date").val(
                today
            );


            $btn.addClass(
                "refresh-loading"
            );


            $icon.css({

                "animation":
                    "spin 0.8s linear infinite",

                "display":
                    "inline-block"

            });


            $.when(
                getDailySummaryStats(),
                getSalesPerformance(),
                getInvoiceSummary(),
                getPaymentCollection(),
                getCashCounterSummary(),
                getInventoryActivity(),
                getCustomerCredit(),
                getAdditionalSummary(),
                getExpenseSummary(),
                updateTextDate(),
                getTopSellingProducts()
            )
            .always(
                function ()
                {
                    $btn.removeClass(
                        "refresh-loading"
                    );


                    $icon.css(
                        "animation",
                        "none"
                    );
                }
            );
        }
    );



});