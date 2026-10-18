<?php
if (isset($_COOKIE['LogedInToMblind'])) {

    $quote_no = $_GET['quote_no'];
    $po_no = $_GET['po_no'];
    $supplier_no = $_GET['supplier_no'];
}
?>

<!DOCTYPE html>
<html>
    <head>
        <meta charset="UTF-8">
        <title>Add New Product</title>
        <!--<link href="css/popup-supplier-product.css" rel="stylesheet" type="text/css" />-->
        <script>
            $(document).ready(function (e) {
                $('a.button[rel*=facebox]').facebox({
                    loadingImage: '../facebox/loading.gif',
                    closeImage: '../facebox/closelabel.png'
                });
                if (!$.cookie("LogedInToMblind")) {
                    //jQuery.facebox({ajax: 'logmssg.php'});
                }
            });
        </script>
    </head>
    <body>
        <div class="ans-wrapper"> 
            <div class="ans-header">Add New Product</div>
            <form id="add-new-product" action="scripts/add-new-supplier-product.php">
                <div class="ans-left">
                    <input type="text" class="ans-text-field" id="p_name" placeholder="Product Name" required autocomplete="off">
                    <textarea style="width: 300px; margin-bottom: -5px;" class="ans-text-area" id="p_description" placeholder="Description"></textarea>
                    <input style="width: 40px;" type="number" class="ans-text-field" id="p_qty" placeholder="Qty" required autocomplete="off" min="1">
                    <input style="width: 98px;" type="text" class="ans-text-field" id="p_unit_type" placeholder="Unit Type" autocomplete="off">
                    <label for="p_unit_price" style="margin-left: 10px;">
                        $<input style="margin-left: 6px;width: 98px;" type="text" class="ans-text-field" id="p_unit_price" placeholder="Unit Price" pattern="^\\$?(([1-9](\\d*|\\d{0,2}(,\\d{3})*))|0)(\\.\\d{1,2})?$" autocomplete="off">
                    </label>
                    <textarea style="width: 300px; height:25px; margin-bottom: -5px;" class="ans-text-area" id="p_note" placeholder="Note"></textarea>
                </div>

                <div class="supplier-wrapper">
                    <button type="submit" class="button">Add Product</button>
                    <button type="reset" class="button">Reset</button>
                    <!-- <a href="view-supplier-po.php?po_no=<?php echo $po_no; ?>&supplier_no=<?php echo $supplier_no; ?>&quote_no=<?php echo $quote_no; ?>" rel="facebox" class="button" >Back</a> -->
                    <div class="supplier-message"></div>
                </div>

            </form>

            <a href="view-supplier-po.php?po_no=<?php echo $po_no; ?>&supplier_no=<?php echo $supplier_no; ?>&quote_no=<?php echo $quote_no; ?>" rel="facebox" class="button view-pod-button modal-close-btn" style="box-shadow: none;"><i class="fa fa-reply" aria-hidden="true"></i></a>
        </div>

        <script>
            $("#add-new-product").submit(function (event) {
                event.preventDefault();

                var $form = $(this),
                        po_no = "<?php echo $po_no; ?>",
                        supplier_no = "<?php echo $supplier_no; ?>",
                        p_name = $form.find("#p_name").val(),
                        p_description = $form.find("#p_description").val(),
                        p_qty = $form.find("#p_qty").val(),
                        p_unit_type = $form.find("#p_unit_type").val(),
                        p_unit_price = $form.find("#p_unit_price").val(),
                        p_note = $form.find("#p_note").val(),
                        url = $form.attr("action");

                $.ajax(url, {data: {
                        po_no: po_no,
                        supplier_no: supplier_no,
                        p_name: p_name,
                        p_description: p_description,
                        p_qty: p_qty,
                        p_unit_type: p_unit_type,
                        p_unit_price: p_unit_price,
                        p_note: p_note
                    },
                    type: "POST",
                    //dataType: 'json',
                    cache: false,
                    beforeSend: function () {
                        if (p_name == "") {
                            $(".supplier-message").html("Please add product name");
                            return false;
                        } else {
                            $(".supplier-message").html("<img src=\"images/loading.gif\" >");
                        }
                    },
                    success: function (result) {
                        if (result === '0') {
                            $(".supplier-message").html("Oops! Something went wrong.");
                        } else
                        if (result === '1') {
                            jQuery.facebox({ajax: 'view-supplier-po.php?po_no=<?php echo $po_no; ?>&supplier_no=<?php echo $supplier_no; ?>&quote_no=<?php echo $quote_no; ?>'});
                        }
                    },
                    error: function () {
                        $(".supplier-message").html("Oops! Something went wrong...");
                    }
                });
            });
        </script>

    </body>
</html>
