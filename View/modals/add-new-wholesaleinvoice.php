<?php 
session_start();
$shop_id = $_SESSION['shop_id'];
include "../../Includes/config.php";
include "../../Model/DB_Class.php";
$dbObj = new DBTransactions(); 
$sql="SELECT * FROM countries";
$country_codes = $dbObj->getData($sql);
$UserType = isset($_SESSION['UserType']) ? $_SESSION['UserType'] : 0;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Smart Edge | Powered By Next Edge</title>
    <link rel="shortcut icon" type="image/png" href="../../Assets/Images/SystemLogo/favicon.png" />
    <link rel="stylesheet" href="../../Assets/css/styles.min.css" />

    <script src="../../JQuery_361.js"></script>

    <script src="../../Assets/jquery/jquery.min.js"></script>
    <!-- Toastr CSS -->
    <link rel="stylesheet" href="../../Assets/css/toastr.min.css">
    <!-- jQuery (Required for Toastr) -->
    <script src="../../Assets/js/jquery-3.6.0.min.js"></script>
    <!-- Toastr JS -->
    <script src="../../Assets/jquery/toastr.min.js"></script>


    <script src="../../Assets/ckeditor/ckeditor.js"></script>

    <link rel="stylesheet" href="../../Assets/css/styles.css">
    <link rel="stylesheet" href="../../Assets/css/head.css">
    <link rel="stylesheet" href="../../Assets/css/modal.css">
    <link rel="stylesheet" href="../../Assets/css/create-invoice-modal.css">

    <link rel="stylesheet" href="../../vendor/select2-develop/dist/css/select2.min.css">
    <script src="../../vendor/select2-develop/dist/js/select2.min.js"></script>
    <script src="../../Assets/jquery/toast.js"></script>
</head>
<body>
<?php 
$condition = $_GET["condition"];
if(!isset($condition) || empty($condition)) {
    ?>
    <script>
        parent.toastr.error("Error: Condition is missing.", "Error");
        parent.$("#modal2").iziModal("close");
    </script>
    <?php
}
$title ="";
$subtitle ="";
$CTID ="";
$action ="../../Controller/wholesaleinvoice-Controller.php";
$btnText ="<i class='ti ti-device-floppy'></i> Create Invoice";
if($condition=="new")
{
    $title ="Create New Invoice ";
    $subtitle ="Select customer and set up the invoice details to continue";
    $btnText ="<i class='ti ti-arrow-narrow-right'></i> Continue to Invoice";
    $action .="?condition=$condition";
}
else if($condition=="edit")
{
    
}
else
{
    ?>
    <script>
        parent.toastr.error("Error: Invalid condition.", "Error");
        parent.$("#modal2").iziModal("close");
    </script>
    <?php
}
?>

<div class="modal-form-wrapper">

    <!-- Header -->
    <div class="modal-form-header">
        <div class="modal-header-icon">
            <i class="ti ti-receipt-2"></i>
        </div>

        <div>
            <h3 class="modal-form-title"><?=$title?></h3>
            <p class="modal-form-subtitle">
                <?=$subtitle?>
            </p>
        </div>
    </div>
    <form action="<?=$action?>" id="modal2Form" method="post" enctype="multipart/form-data">
        <!-- Form Card -->
        <div class="modal-form-card">

            <!-- Customer Details Section -->
            <div class="customer-details-section">

                <!-- Section Header -->
                <div class="customer-section-header">
                    <div class="customer-section-title">
                        <i class="ti ti-user"></i>
                        <span>Customer Details</span>
                    </div>

                    <a href="../../View/modals/customer-modal.php?condition=new&ref=createInvoice" type="button" class="btn-add-customer modal3-open" id="btnAddCustomer">
                        <i class="ti ti-plus"></i>
                        Add New Customer
                    </a>
                </div>

                <!-- Customer Fields -->
                <div class="row g-3 align-items-end customer-fields">

                    <!-- Customer Selection -->
                    <div class="col-lg-6 col-md-12">
                        <label for="cmb_customer" class="form-label required">
                            Customer
                        </label>

                        <select name="cmb_customer" id="cmb_customer" class="form-select" required>
                        </select>
                    </div>

                    <!-- Customer Credit Limit -->
                    <div class="col-lg-3 col-md-6">
                        <label for="customer_credit_limit" class="form-label">
                            Customer Credit Limit
                        </label>
                        <input type="text" id="customer_credit_limit" class="form-control customer-info-input" value="Rs. 0.00" readonly>
                    </div>

                    <!-- Outstanding Balance -->
                    <div class="col-lg-3 col-md-6">
                        <label for="customer_outstanding" class="form-label">
                            Outstanding Balance
                        </label>

                        <input type="text" id="customer_outstanding" class="form-control customer-info-input" value="Rs. 0.00" readonly>
                    </div>
                    <div class="col-lg-12 col-md-12">
                        <div id="p_customer"></div>
                    </div>
                </div>
            </div>
            <!-- Invoice Details Section -->
            <div class="invoice-details-section">

                <!-- Section Header -->
                <div class="invoice-section-header">
                    <div class="invoice-section-title">
                        <i class="ti ti-file-invoice"></i>
                        <span>Invoice Details</span>
                    </div>
                </div>

                <!-- Invoice Fields -->
                <div class="invoice-fields">
                    <div class="row g-3">

                        <!-- Invoice Type -->
                        <div class="col-lg-3 col-md-6">
                            <label for="invoice_type" class="form-label required">
                                Invoice Type
                            </label>
                            <select name="invoice_type" id="invoice_type"
                                    class="form-select" required>
                                <option value="1" selected>Wholesale Invoice</option>
                                <option value="2">GUI POS Invoice</option>
                            </select>
                        </div>

                        <!-- Invoice Date -->
                        <div class="col-lg-3 col-md-6">
                            <label for="invoice_date" class="form-label required">
                                Invoice Date
                            </label>
                            <input type="date" name="invoice_date" id="invoice_date"
                                class="form-control"
                                value="<?= date('Y-m-d') ?>" required>
                        </div>

                        <!-- Due Date -->
                        <div class="col-lg-3 col-md-6">
                            <label for="due_date" class="form-label">
                                Due Date
                            </label>
                            <input type="date" name="due_date" id="due_date"
                                class="form-control">
                        </div>

                        <!-- Warehouse / Branch -->
                        <div class="col-lg-3 col-md-6">
                            <label for="warehouse_id" class="form-label required">
                                Warehouse / Branch
                            </label>
                            <select name="warehouse_id" id="warehouse_id"
                                    class="form-select" required>
                                <option value="">Select Warehouse / Branch</option>
                                <option value="1" selected>Main Warehouse</option>
                            </select>
                        </div>

                        <!-- Price Type -->
                        <div class="col-lg-3 col-md-6">
                            <label for="price_type" class="form-label required">
                                Price Type
                            </label>
                            <select name="price_type" id="price_type"
                                    class="form-select" required>
                                <option value="1" selected>Wholesale Price</option>
                                <option value="2">Retail Price</option>
                            </select>
                        </div>

                        <!-- Salesperson -->
                        <div class="col-lg-3 col-md-6">
                            <label for="salesperson" class="form-label">
                                Salesperson
                            </label>
                            <select name="salesperson" id="salesperson"
                                    class="form-select">
                                <option value="">Select salesperson</option>
                            </select>
                        </div>

                        <!-- Reference Number -->
                        <div class="col-lg-6 col-md-12">
                            <label for="reference_no" class="form-label">
                                Reference No.
                            </label>
                            <input type="text" name="reference_no" id="reference_no"
                                class="form-control"
                                placeholder="Enter reference number">
                        </div>

                    </div>
                </div>

            </div>


        </div>

        <!-- Footer -->
        <div class="modal-form-footer">
            <button type="button" class="btn btn-danger modal-btn-cancel">
                <i class="ti ti-x"></i>
                Cancel
            </button>

            <button type="submit" class="btn modal-btn-save" id="submitBtn">
                <?=$btnText?>
            </button>

        </div>    
    </form>
    <script>
        let $condition = "<?=$condition?>";
        let ref = "<?=$_GET['ref']?>";
        let $UserType = "<?=$UserType?>";
        function initializegrnCustomerSelect2() {    
            $("#cmb_customer").select2({
                ajax: {
                    url: '../../AJAX/guiPos/getCustomers.php',
                    dataType: 'json',
                    delay: 250,
                    cache: true,
                    data: function (params) {
                        return {
                            search: params.term,
                            type: 'item_search'
                        };
                    },
                    processResults: function (data) {
                        return { results: data };
                    }
                },
                placeholder: 'Select Customer',
                minimumInputLength: 1,
                width: '100%'
            }).on('select2:open', function () {
                setTimeout(function () {
                    document.querySelector('.select2-search__field')?.focus();
                }, 0);
            });
        }
        window.setPredefinedCustomer = function(customerId, customerName) {
            var option = new Option( customerName, customerId, true, true);
            $("#cmb_customer").append(option).trigger("change");
        };

        let customerInfoRequest = null;

        function formatCurrency(amount) {
            return 'Rs. ' + Number(amount || 0).toLocaleString(
                'en-LK',
                {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }
            );
        }

        // Customer selection event
        $("#cmb_customer").on("change", function () {

            let CTID = $(this).val();

            // Reset values
            $("#customer_credit_limit").val("Rs. 0.00");
            $("#customer_outstanding").val("Rs. 0.00");

            // No customer selected
            if (!CTID) {
                return;
            }

            // Cancel previous request if still running
            if (customerInfoRequest) {
                customerInfoRequest.abort();
            }

            customerInfoRequest = $.ajax({
                url: '../../AJAX/WholeSaleInvoice/getCustomerInfo.php',
                method: 'GET',
                dataType: 'json',
                data: {
                    CTID: CTID
                },

                beforeSend: function () {
                    $("#customer_credit_limit, #customer_outstanding")
                        .val("Loading...");
                },

                success: function (response) {

                    if (response.status === 1) {

                        let customer = response.customer;
                        var color = "green";
                        var MaxCreditAmount = parseFloat(customer.MaxCreditAmount) || 0;
                        var OutstandingBalance = parseFloat(customer.OutstandingBalance) || 0;

                        var color = "green";

                        if (OutstandingBalance == 0) {
                            color = "#263247";
                        } else if (OutstandingBalance >= MaxCreditAmount) {
                            color = "red";
                        }

                        $("#customer_credit_limit").val(
                            formatCurrency(customer.MaxCreditAmount)
                        );

                        $("#customer_outstanding").val(
                            formatCurrency(customer.OutstandingBalance)
                        ).css("color", color);
                        var txt = "";
                        if(CTID!=1)
                        {
                            txt += `
                                <div class="customer-action-links">
                                    <a href="../../Public/customerProfile.php?cus_id=${CTID}&ref=guipos"
                                    class="customer-action-btn profile-btn modal3-open">
                                        <i class="ti ti-user-circle"></i>
                                        <span>View Profile</span>
                                        <i class="ti ti-external-link profile-arrow"></i>
                                    </a>

                                    <a href="../../View/modals/customer-modal.php?CTID=${CTID}&condition=edit&ref=createInvoice"
                                    data-title="Edit Customer"
                                    class="customer-action-btn edit-btn modal3-open">
                                        <i class="ti ti-edit"></i>
                                        <span>Edit Customer</span>
                                    </a>
                                </div>
                            `;
                        }
                        $("#p_customer").html(txt);

                    } else {

                        $("#customer_credit_limit, #customer_outstanding")
                            .val("Rs. 0.00");

                        parent.toastr.error(
                            response.message || "Unable to load customer information.",
                            "Error"
                        );
                    }
                },

                error: function (xhr, status, error) {

                    if (status !== "abort") {

                        console.error(xhr.responseText);

                        $("#customer_credit_limit, #customer_outstanding")
                            .val("Rs. 0.00");

                        parent.toastr.error(
                            "Unable to retrieve customer information.",
                            "Error"
                        );
                    }
                },

                complete: function () {
                    customerInfoRequest = null;
                }
            });

        });

        if($condition=="new")
        {
            initializegrnCustomerSelect2();
        }        
        $(".modal-btn-cancel").on("click", function() {
            parent.$("#modal2").iziModal("close");
        });
        
        $(document).on("click", "a.modal3-open", function (e) {

            e.preventDefault();
            e.stopPropagation();

            let url = $(this).attr("href");
            let title = $(this).data("title") || "Company";

            // Resolve relative URL using the iframe's URL
            let absoluteUrl = new URL(url, window.location.href).href;

            // Explicitly open modal3 in the parent window
            parent.openModal3(absoluteUrl, title);

        });

        if($condition==="edit")
        {
            if($UserType != 1 && is_default == 1) 
            {
                parent.toastr.warning("You do not have permission to edit the default expense type.", "Warning");
                parent.$("#modal2").iziModal("close");
            }
        }
        
        $("#modal2Form").on("submit", function(e){
            e.preventDefault();
            var url = $(this).attr("action")
            var formData = new FormData(this);
            let submitter = e.originalEvent.submitter;
            let btnID = submitter ? submitter.id : (clickedBtn ? clickedBtn.attr("id") : null);
            var btnHTML1= $("#submitBtn").html();
            $.ajax({
                url: url,
                method: 'POST',
                dataType: 'json',
                data: formData,
                processData: false,
                contentType: false,
                beforeSend: function () {
                    if($condition==="new")
                    {
                        $("#submitBtn").prop("disabled", true).html("Saving.....")
                    }
                    if($condition==="edit")
                    {
                        $("#submitBtn").prop("disabled", true).html("Updating.....")
                    }
                },
                success: function(response){

                    if(response.status === 1)
                    {
                        parent.toastr.success(response.message, "Success");

                        // Optional
                        setTimeout(() => {
                            if(ref=="AddExpense")
                            {
                                parent.fetchExpenseData();    
                                parent.fetchExpenseSummary();    
                                parent.fetchExpenseCharts();    
                            }
                            parent.$("#modal2").iziModal("close");
                        }, 300);
                        
                    }
                    else
                    {
                        parent.toastr.error(response.message, "Error");
                    }

                },
                complete: function(response){
                    $("#submitBtn").prop("disabled", false).html(btnHTML1);
                },
                error: function (xhr, status, error) {
                    $("#submitBtn").prop("disabled", false).html(btnHTML1);
                    console.log("AJAX Error:", status, error);
                    console.log("Response:", xhr.responseText);
                    parent.toastr.error("An error occurred while creating Expense Type.","Error");
                }
            })
        });
        
    </script>

</div>  
</body>
</html>

