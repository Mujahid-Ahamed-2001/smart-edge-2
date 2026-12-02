<?php 
include '../Includes/authcheck.php';
  $IHID=!empty($_GET["IHID"]) ? $_GET["IHID"] : "";
  if(empty($IHID))
    {
        $_SESSION["error"] = "Invlid invoice";
        header("location: ../Public/home.php");
    }
  $BillNo=!empty($_GET["BillNo"]) ? $_GET["BillNo"] : "";
  if(empty($BillNo))
    {
        $_SESSION["error"] = "Invlid invoice no";
        header("location: ../Public/home.php");
    }
?>
<!doctype html>
<html lang="en">

<head>

  
<link href="../bootstrap_502/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../Assets/css/edit-invoice.css">
    <?php 
  include '../View/head.php';
  // include '../View/loader.php';
  ?>
  
  <script>
    const IHID = <?= json_encode($IHID) ?>;
  </script>
</head>

<body>
    <div id="modal"></div>
    <div id="modal2"></div>
    <div id="modal3"></div>
    <div class="h-100vh">
        <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full" data-sidebar-position="fixed" data-header-position="fixed">
            <div class="body-wrapper">
                <?php 
                    include '../View/gui-header2.php';
                ?>
                
                <!-- Main Invoice Card -->
                <div class="invoice-main-card">

                    <!-- Invoice Header -->
                    <div class="invoice-main-header">

                        <!-- Left: Title -->
                        <div class="invoice-header-left">

                            <div class="invoice-header-icon">
                                <i class="ti ti-file-invoice"></i>
                            </div>

                            <div class="invoice-header-title">
                                <h2>Invoice</h2>
                                <p>Create and manage invoice sales</p>
                            </div>

                        </div>

                        <!-- Right: Actions -->
                        <div class="invoice-header-actions">

                            <a href="../View/modals/add-new-wholesaleinvoice.php?condition=new&ref=header" class="invoice-action-btn invoice-new-btn open-modal2" id="newInvoiceBtn">
                                <i class="ti ti-plus"></i>
                                New Invoice
                            </a>

                            <a href="../Print/invoice-<?=$BillNo?>" class="invoice-action-btn invoice-print-btn" id="printInvoiceBtn" target="_blank">
                                <i class="ti ti-printer"></i>
                                Print
                            </a>

                            <button type="button" class="invoice-action-btn invoice-save-btn" id="saveInvoiceBtn">
                                <i class="ti ti-device-floppy"></i>
                                Save
                            </button>

                            <button type="button" class="invoice-action-btn invoice-close-btn" id="closeInvoiceBtn">
                                <i class="ti ti-x"></i>
                                Close
                            </button>

                        </div>

                    </div>

                    <!-- Invoice Body - We will add the Invoice Details Card here -->

                    <div class="invoice-main-body">                        
                        <!-- Invoice Details Card -->
                        <div class="invoice-details-card">

                            <!-- Section Header -->
                            <div class="invoice-details-card-header">
                                <div class="invoice-details-card-title">
                                    <i class="ti ti-user"></i>
                                    <span>Invoice Details</span>
                                </div>
                            </div>

                            <!-- Card Body -->
                            <div class="invoice-details-card-body">

                                <div class="row g-3">

                                    <!-- Bill Number -->
                                    <div class="col-lg-3 col-md-6">
                                        <label for="bill_no" class="form-label">
                                            Bill No.
                                        </label>
                                        <input type="text"
                                            id="bill_no"
                                            name="BillNo"
                                            class="form-control invoice-readonly"
                                            value="WS25012026-0001"
                                            readonly>
                                    </div>

                                    <!-- Invoice Date -->
                                    <div class="col-lg-3 col-md-6">
                                        <label for="invoice_date" class="form-label required">
                                            Invoice Date
                                        </label>
                                        <input type="date"
                                            id="invoice_date"
                                            name="EffectiveDate"
                                            class="form-control"
                                            value="<?= date('Y-m-d') ?>"
                                            required>
                                    </div>

                                    <!-- Due Date -->
                                    <div class="col-lg-3 col-md-6">
                                        <label for="due_date" class="form-label">
                                            Due Date
                                        </label>
                                        <input type="date"
                                            id="due_date"
                                            name="due_date"
                                            class="form-control">
                                    </div>

                                    <!-- Reference Number -->
                                    <div class="col-lg-3 col-md-6">
                                        <label for="reference_no" class="form-label">
                                            Reference No.
                                        </label>
                                        <input type="text"
                                            id="reference_no"
                                            name="reference_no"
                                            class="form-control"
                                            placeholder="Enter reference number">
                                    </div>

                                    <!-- Customer -->
                                    <div class="col-lg-3 col-md-6">
                                        <label for="cmb_customer" class="form-label required">
                                            Customer
                                        </label>
                                        <select name="customers_CTID"
                                                id="cmb_customer"
                                                class="form-select"
                                                required>
                                        </select>
                                    </div>

                                    <!-- Salesperson -->
                                    <div class="col-lg-2 col-md-6">
                                        <label for="salesperson" class="form-label">
                                            Salesperson
                                        </label>
                                        <select name="Salesmans_SLID"
                                                id="salesperson"
                                                class="form-select">
                                            <option value="">Select salesperson</option>
                                        </select>
                                    </div>

                                    <!-- Warehouse / Branch -->
                                    <div class="col-lg-2 col-md-6">
                                        <label for="warehouse_id" class="form-label required">
                                            Shop 
                                        </label>
                                        <select name="shop_SHID"
                                                id="warehouse_id"
                                                class="form-select"
                                                required>
                                            <?php foreach ($shops as $row) { ?>
                                                <option value="<?= $row['SHID'] ?>"
                                                    <?= $row['SHID'] == $shop_id ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($row['ShopName']) ?>
                                                </option>
                                            <?php } ?>
                                        </select>
                                    </div>

                                    <!-- Price Type -->
                                    <div class="col-lg-2 col-md-6">
                                        <label for="price_type" class="form-label required">
                                            Price Type
                                        </label>
                                        <select name="price_type"
                                                id="price_type"
                                                class="form-select"
                                                required>
                                            <option value="1" selected>Wholesale</option>
                                            <option value="2">Retail</option>
                                        </select>
                                    </div>

                                    <!-- Sales Source -->
                                    <div class="col-lg-3 col-md-6">
                                        <label for="salessource" class="form-label">
                                            Sales Source
                                        </label>
                                        <select name="sales_source"
                                                id="salessource"
                                                class="form-select">
                                            <option value="">Select sales source</option>
                                        </select>
                                    </div>
                                    <div class="col-lg-3 col-md-6">
                                        <label for="deliveryPartner" class="form-label">
                                            Return No
                                        </label>
                                        <select name="deliveryPartner"
                                                id="deliveryPartner"
                                                class="form-select">
                                            <option value="">Return No</option>
                                        </select>
                                    </div>
                                    <!-- Delivery -->
                                    <div class="col-lg-1 col-md-3">
                                        <div class="invoice-delivery-wrapper form-check form-switch">
                                            <input class="form-check-input" type="checkbox" role="switch" name="is_delivery" id="is_delivery" value="1">
                                            <label class="form-check-label" for="is_delivery">
                                                Delivery
                                            </label>
                                        </div>
                                    </div>

                                    <!-- Delivery Partner -->
                                    <div class="col-lg-3 col-md-6">
                                        <label for="deliveryPartner" class="form-label">
                                            Delivery Partner
                                        </label>
                                        <select name="deliveryPartner"
                                                id="deliveryPartner"
                                                class="form-select">
                                            <option value="">Select delivery partner</option>
                                        </select>
                                    </div>
                                    

                                </div>

                                <!-- Sales Details Card -->
                                <div class="invoice-sales-details-card">

                                    <!-- Section Header -->
                                    <div class="invoice-sales-details-header">
                                        <div class="invoice-sales-details-title">
                                            <i class="ti ti-notes"></i>
                                            <span>Sales Details</span>
                                        </div>
                                    </div>

                                    <!-- CKEditor -->
                                    <div class="invoice-sales-details-body">
                                        <textarea
                                            name="remarks"
                                            id="sales_details"
                                            class="form-control"
                                            rows="6"
                                            placeholder="Enter sales details..."></textarea>
                                    </div>

                                </div>




                            </div>
                        </div>
                        <!-- Invoice Items and Summary -->                        
                        <div class="invoice-workspace">

                            <!-- =====================================
                                LEFT: ITEMS AND INVOICE REMARKS
                            ====================================== -->
                            <div class="invoice-items-card">

                                <!-- MAIN TABS -->
                                <div class="invoice-tabs-wrapper">

                                    <div class="invoice-tabs-header" role="tablist">

                                        <button type="button"
                                                class="invoice-tab-btn active"
                                                id="itemsTabBtn"
                                                data-tab="itemsPanel"
                                                role="tab"
                                                aria-controls="itemsPanel"
                                                aria-selected="true">

                                            <i class="ti ti-box"></i>
                                            <span>Items</span>

                                        </button>

                                        <button type="button"
                                                class="invoice-tab-btn"
                                                id="remarksTabBtn"
                                                data-tab="remarksPanel"
                                                role="tab"
                                                aria-controls="remarksPanel"
                                                aria-selected="false">

                                            <i class="ti ti-message-circle"></i>
                                            <span>Invoice Remarks</span>

                                            <span class="invoice-remarks-count" id="remarksCount">3</span>

                                        </button>

                                    </div>


                                    <!-- TAB CONTENT -->
                                    <div class="invoice-tab-content">

                                        <!-- =====================================
                                            ITEMS TAB
                                        ====================================== -->
                                        <div class="invoice-tab-panel active"
                                            id="itemsPanel"
                                            role="tabpanel"
                                            aria-labelledby="itemsTabBtn">

                                            <!-- PRODUCT ENTRY -->
                                            <div class="invoice-product-entry">

                                                <div class="invoice-product-field product-search-field">
                                                    <label>Product (Item Code / Name)</label>

                                                    <select name="product_search"
                                                            id="product_search"
                                                            class="form-select">

                                                        <option value="">Search product by code or name...</option>

                                                    </select>
                                                </div>


                                                <div class="invoice-product-field serial-field">
                                                    <label>Serial No</label>

                                                    <input type="number"
                                                        id="serial"
                                                        class="form-control"
                                                        value="1"
                                                        min="0.001"
                                                        step="0.001">
                                                </div>
                                                <div class="invoice-product-field qty-field">
                                                    <label>Qty</label>

                                                    <input type="number"
                                                        id="product_qty"
                                                        class="form-control"
                                                        value="1"
                                                        min="0.001"
                                                        step="0.001">
                                                </div>


                                                <div class="invoice-product-field unit-field">
                                                    <label>Unit</label>

                                                    <select id="product_unit" class="form-select">
                                                        <option value="1">Pcs</option>
                                                    </select>
                                                </div>


                                                <div class="invoice-product-field price-field">
                                                    <label>Price</label>

                                                    <input type="number"
                                                        id="product_price"
                                                        class="form-control"
                                                        value="0.00"
                                                        min="0"
                                                        step="0.01">
                                                </div>


                                                <div class="invoice-product-field discount-field">
                                                    <label>Discount</label>

                                                    <div class="invoice-discount-input">

                                                        <input type="number"
                                                            id="product_discount"
                                                            class="form-control"
                                                            value="0.00"
                                                            min="0"
                                                            step="0.01">

                                                        <select id="product_discount_type" class="form-select">
                                                            <option value="1">%</option>
                                                            <option value="2">Rs.</option>
                                                        </select>

                                                    </div>
                                                </div>


                                                <div class="invoice-product-field amount-field">
                                                    <label>Amount</label>

                                                    <input type="text"
                                                        id="product_amount"
                                                        class="form-control invoice-readonly"
                                                        value="0.00"
                                                        readonly>
                                                </div>


                                                <div class="invoice-product-field add-product-field">
                                                    <label>&nbsp;</label>

                                                    <button type="button"
                                                            class="invoice-add-item-btn"
                                                            id="addInvoiceItem">

                                                        <i class="ti ti-plus"></i>
                                                        Add

                                                    </button>
                                                </div>

                                            </div>


                                            <!-- SERIAL NUMBER TOGGLE -->
                                            <div class="d-flex justify-content-end align-items-center mb-2">

                                                <label class="d-flex align-items-center gap-2 mb-0">

                                                    <input type="checkbox" id="toggleSerialNo">

                                                    <span>Include Serial No</span>

                                                </label>

                                            </div>


                                            <!-- PRODUCT TABLE -->
                                            <div class="invoice-table-wrapper">

                                                <table class="invoice-items-table">

                                                    <thead>
                                                        <tr>
                                                            <th>#</th>
                                                            <th>Item Code</th>
                                                            <th>Item Name</th>
                                                            <th class="serial-column d-none">Serial No</th>
                                                            <th>Unit</th>
                                                            <th>Qty</th>
                                                            <th>Price</th>
                                                            <th>Discount Type</th>
                                                            <th>Discount</th>
                                                            <th>Amount</th>
                                                            <th>Action</th>
                                                        </tr>
                                                    </thead>


                                                    <tbody id="invoiceItemsBody">

                                                        <!-- EXAMPLE ROW - REPLACE WITH DYNAMIC DATA -->
                                                        <tr>

                                                            <td>1</td>

                                                            <td>
                                                                <input type="text"
                                                                    class="w-100"
                                                                    value="P1001">
                                                            </td>

                                                            <td>
                                                                <input type="text"
                                                                    class="w-100"
                                                                    value="Rice (25 Kg)">
                                                            </td>

                                                            <td class="serial-column d-none">
                                                                <input type="text"
                                                                    class="w-100"
                                                                    placeholder="Serial No">
                                                            </td>

                                                            <td>
                                                                <select>
                                                                    <option value="Bag">Bag</option>
                                                                </select>
                                                            </td>

                                                            <td>
                                                                <input type="text"
                                                                    class="w-100"
                                                                    value="10">
                                                            </td>

                                                            <td>
                                                                <input type="text"
                                                                    class="w-100"
                                                                    value="1,250.00">
                                                            </td>

                                                            <td>
                                                                <select class="w-100">
                                                                    <option value="percentage">Percentage (%)</option>
                                                                    <option value="fixed">Fixed Amount</option>
                                                                </select>
                                                            </td>

                                                            <td>
                                                                <input type="text"
                                                                    class="w-100"
                                                                    value="0.00">
                                                            </td>

                                                            <td>
                                                                <input type="text"
                                                                    class="w-100"
                                                                    value="12,500.00"
                                                                    readonly>
                                                            </td>

                                                            <td>
                                                                <button type="button" class="invoice-row-edit">
                                                                    <i class="ti ti-pencil"></i>
                                                                </button>

                                                                <button type="button" class="invoice-row-delete">
                                                                    <i class="ti ti-trash"></i>
                                                                </button>
                                                            </td>

                                                        </tr>

                                                    </tbody>

                                                </table>

                                            </div>


                                            <!-- ITEM TOTALS -->
                                            <div class="invoice-items-footer">

                                                <div>
                                                    Total Items: <strong id="totalItems">3</strong>
                                                </div>

                                                <div>
                                                    Total Qty: <strong id="totalQty">35</strong>
                                                </div>

                                            </div>

                                        </div>


                                        <!-- =====================================
                                            INVOICE REMARKS TAB
                                        ====================================== -->
                                        <div class="invoice-tab-panel" id="remarksPanel" role="tabpanel" aria-labelledby="remarksTabBtn" hidden>

                                            <div class="invoice-remarks-list" id="invoiceRemarksList">
                                                <!-- User Remark -->
                                                <div class="invoice-remark-item user-remark">

                                                    <div class="invoice-remark-meta">
                                                        <span>Current User - November 28, 2026</span>
                                                    </div>

                                                    <div class="invoice-remark-bubble">
                                                        <div class="invoice-remark-content">
                                                            <p>Customer requested a special discount on bulk quantity.</p>
                                                            <p>Updated the pricing after discussing with the sales team.</p>
                                                        </div>

                                                        <button type="button"
                                                                class="invoice-remark-expand"
                                                                aria-label="Expand remark"
                                                                aria-expanded="false">
                                                            <i class="ti ti-chevron-down"></i>
                                                        </button>
                                                    </div>

                                                </div>


                                                <!-- System Remark -->
                                                <div class="invoice-remark-item system-remark">

                                                    <div class="invoice-remark-meta">
                                                        <span>System - November 28, 2026</span>
                                                    </div>

                                                    <div class="invoice-remark-bubble">
                                                        <div class="invoice-remark-content">
                                                            <strong>Invoice created</strong>
                                                            <p>Invoice created and items added successfully.</p>
                                                        </div>

                                                        <button type="button"
                                                                class="invoice-remark-expand"
                                                                aria-label="Expand remark"
                                                                aria-expanded="false">
                                                            <i class="ti ti-chevron-down"></i>
                                                        </button>
                                                    </div>

                                                </div>


                                                <!-- Another User Remark -->
                                                <div class="invoice-remark-item user-remark">

                                                    <div class="invoice-remark-meta">
                                                        <span>Tharindu M. - November 28, 2026</span>
                                                    </div>

                                                    <div class="invoice-remark-bubble">
                                                        <div class="invoice-remark-content">
                                                            Updated item price as per latest supplier rate.
                                                            Delivery to be done on 22 Jan 2026.
                                                        </div>

                                                        <button type="button"
                                                                class="invoice-remark-expand"
                                                                aria-label="Expand remark"
                                                                aria-expanded="false">
                                                            <i class="ti ti-chevron-down"></i>
                                                        </button>
                                                    </div>

                                                </div>

                                            </div>

                                            <!-- ADD NEW REMARK SECTION -->
                                            <div class="invoice-add-remark-card">

                                                <!-- Section Header -->
                                                <!-- <div class="invoice-add-remark-header">
                                                    <div class="invoice-add-remark-title">
                                                        <i class="ti ti-message-plus"></i>

                                                        <div>
                                                            <h5>Add New Remark</h5>
                                                            <p>Add a note or update to this invoice</p>
                                                        </div>
                                                    </div>
                                                </div> -->

                                                <!-- Editor Body -->
                                                <div class="invoice-add-remark-body">

                                                    <textarea
                                                        id="invoice_remark_note"
                                                        name="invoice_remark_note"
                                                        placeholder="Type your remark here..."></textarea>

                                                    <!-- Footer Buttons -->
                                                    <div class="invoice-remark-form-footer">

                                                        <button type="button"
                                                                class="invoice-remark-clear-btn"
                                                                id="clearRemarkBtn">
                                                            <i class="ti ti-eraser"></i>
                                                            Clear
                                                        </button>

                                                        <button type="button"
                                                                class="invoice-remark-submit-btn"
                                                                id="addRemarkBtn">
                                                            <i class="ti ti-plus"></i>
                                                            Add Remark
                                                        </button>

                                                    </div>

                                                </div>

                                            </div>
                                            <!-- END ADD NEW REMARK SECTION -->


                                        </div>

                                    </div>

                                </div>

                            </div>


                            <!-- =====================================
                                RIGHT: AMOUNT SUMMARY
                            ====================================== -->
                            <div class="invoice-summary-card">

                                <!-- HEADER -->
                                <div class="invoice-summary-header">

                                    <i class="ti ti-stack-2"></i>
                                    <span>Amount Summary</span>

                                </div>


                                <!-- AMOUNT DETAILS -->
                                <div class="invoice-summary-body">


                                    <div class="invoice-summary-row">

                                        <span>Sub Total Amount</span>

                                        <strong id="grossAmount">18,990.00</strong>

                                    </div>


                                    <div class="invoice-summary-row">

                                        <span>Line Discount</span>

                                        <strong id="lineDiscount">0.00</strong>

                                    </div>


                                    <div class="invoice-summary-row">

                                        <span>Invoice Discount</span>

                                        <div class="invoice-summary-input-group">

                                            <input type="number" id="discVal" value="0.00" step="0.01">
                                            <select name="" id="discType" class="form-select">
                                                <option value="1">%</option>
                                                <option value="2">Rs.</option>
                                            </select>

                                            <strong id="percentDiscountAmount">0.00</strong>

                                        </div>

                                    </div>


                                    <div class="invoice-summary-row">

                                        <span>Total Discount</span>

                                        <strong id="fixedDiscount">0.00</strong>

                                    </div>


                                    <div class="invoice-summary-row">

                                        <span>Return Amount</span>

                                        <strong id="discountAmount">0.00</strong>

                                    </div>


                                    <div class="invoice-summary-row">

                                        <span>Other Charge</span>

                                        <input type="number"
                                            id="otherCharge"
                                            value="0.00"
                                            step="0.01">

                                    </div>


                                    <div class="invoice-summary-row">

                                        <span>Delivery Charge</span>

                                        <input type="number"
                                            id="deliveryCharge"
                                            value="0.00"
                                            step="0.01">

                                    </div>


                                    <!-- NET AMOUNT -->
                                    <div class="invoice-net-amount">

                                        <span>Net Amount</span>

                                        <strong id="netAmount">18,990.00</strong>

                                    </div>


                                    <!-- PAYMENTS -->
                                    <div class="invoice-payments-section">

                                        <div class="invoice-payments-heading">

                                            <strong>Payments</strong>

                                            <button type="button" id="addPaymentBtn">

                                                <i class="ti ti-plus"></i>
                                                Add Payment

                                            </button>

                                        </div>


                                        <div id="invoicePaymentsList">

                                            <!-- EXAMPLE PAYMENT ROW -->
                                            <div class="invoice-payment-row">

                                                <select name="payment_method[]" class="form-select">

                                                    <option value="1">Cash</option>
                                                    <option value="2">Card</option>
                                                    <option value="3">Bank Transfer</option>

                                                </select>


                                                <input type="number"
                                                    name="payment_amount[]"
                                                    class="form-control"
                                                    value="0.00"
                                                    min="0"
                                                    step="0.01"
                                                    placeholder="Amount">
                                                <input type="date"
                                                    name="payment_amount[]"
                                                    class="form-control"
                                                    value="0.00">


                                                <button type="button"
                                                        class="invoice-remove-payment"
                                                        title="Remove payment">

                                                    <i class="ti ti-x"></i>

                                                </button>

                                            </div>

                                        </div>


                                        <div class="invoice-summary-row invoice-total-payment">

                                            <span>Total Paid</span>

                                            <strong id="totalPaid">0.00</strong>

                                        </div>

                                    </div>


                                    <!-- CUSTOMER BALANCE -->
                                    <div class="invoice-customer-balance">

                                        <span>Customer Balance</span>

                                        <strong id="customerBalance">18,990.00</strong>

                                    </div>

                                </div>

                            </div>

                        </div>


                    </div>

                </div>

            </div>
        </div>
    </div>
  <?php 
  include "../View/footer.php";
  ?>
    <script src="../Assets/jquery/edit-invoice.js"></script>
</body>
</html>