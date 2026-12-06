<?php 
include '../Includes/includes.php';
include '../Includes/authcheck.php';
?>

<!doctype html>
<html lang="en">

<head>
  <?php 
  include '../View/head.php';
  // include '../View/loader.php';
  ?>
  <style>
    .sup_code {
        width: 150px !important;
    }

    .sup_code:focus,
    .sup_code:hover {
        border: 2px solid;
    }

    .submit {
        display: none;
    }
  </style>
</head>

<body>
<!--  Body Wrapper -->
<div class="h-100vh">
<div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <!-- Sidebar Start -->
    <?php 
    include '../View/sidebar.php';
    $feature_id=17;
    include '../Includes/viewPermission.php';
    ?>
    <!--  Sidebar End -->
    <!--  Main wrapper -->
    <div class="body-wrapper">
        <!--  Header Start -->
        <?php 
        include '../View/header.php';
        include "../View/modals/Suppliermodel.php";
        ?>
        <!--  Header End -->

        <div class="container-fluid">
            <!-- messages -->
        <div class="container">
        <?php 
            if(isset($_SESSION['supplier_update']))
            {
                if($_SESSION['supplier_update'] == 0)
                {
                    ?>
                    <div class="alert alert-danger alert-dismissible bg-danger text-white border-0 fade show" role="alert">
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                        Please enter <strong>Distributer Name.</strong>
                    </div>
                    <?php 
                }//no entry
                else if($_SESSION['supplier_update'] == 1)
                {
                    ?>
                        <div class="alert alert-warning alert-dismissible bg-warning text-white border-0 fade show" role="alert">
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                            Please enter <strong>Supplier Name</strong>.
                        </div>
                        <?php
                }//duplicate entry
                else if($_SESSION['supplier_update'] == 2)
                {
                    ?>
                    <div class="alert alert-warning alert-dismissible bg-warning text-white border-0 fade show" role="alert">
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                        Please enter Supplier <strong>Contact</strong>
                    </div>
                    <?php
                }//save success
                else if($_SESSION['supplier_update'] == 3)
                {
                    ?>
                    <div class="alert alert-success alert-dismissible bg-success text-white border-0 fade show" role="alert">
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                        Supplier <strong>created </strong>successfully!
                    </div>
                    <?php
                }//update success
                else if($_SESSION['supplier_update'] == 4)
                {
                    ?>
                    <div class="alert alert-success alert-dismissible bg-success text-white border-0 fade show" role="alert">
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                        Supplier <strong>updated </strong>successfully!
                    </div>
                    <?php
                }//update success
                else if($_SESSION['supplier_update'] == 5)
                {
                    ?>
                    <div class="alert alert-success alert-dismissible bg-success text-white border-0 fade show" role="alert">
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                        Supplier <strong>Deleted </strong>successfully!
                    </div>
                    <?php
                }//update success
                else if($_SESSION['supplier_update'] == 6)
                {
                    ?>
                    <div class="alert alert-danger alert-dismissible bg-danger text-white border-0 fade show" role="alert">
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                        Supplier cannot <strong>Delete, </strong>there are items purchased from this supplier.
                    </div>
                    <?php
                }//update success
                else
                {
                    ?>
                    <div class="alert alert-danger">
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="alert" aria-label="Close"></button>
                        <strong>Oops! </strong>something went wrong!
                    </div>
                    <?php 
                }//else
                unset($_SESSION['supplier_update']);
            }//session set
            ?>

        </div>
            
            
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title" style="margin-top: 0px;">
                        Suppliers
                        <?php 
                        if($userType==1 || $create==1)
                        {
                            ?>
                            <button class="btn btn-primary rounded-pill float-end" id="btn_open_supplier"><small>Add Supplier</small></button>
                            <?php
                        }
                        ?>
                    </h5> 
                </div>
                <div class="card-body">
               
                <div class="container-fluid">
                    <table class="table table-hover" id="tbl_supplier">
                        <thead>
                            <tr>
                                <th>Supplier No</th>
                                <th>Supplier Code.</th>
                                <th>Distributer</th>
                                <th>Supplier Name</th>
                                <th>Contact</th>
                                <th>StatUS</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php 
                            $supObj = new Supplier();
                            $supData = $supObj->getAllSuppliers($shop_id);
                            foreach($supData as $row)
                            {
                                ?>
                                <tr data-id="<?php echo $row['SPID'];?>">
                                    <td><?php echo $row['SupplierNo'];?></td>
                                    <td>
                                        <form class="form_update_sup_code">
                                            <input type="text"
                                                class="form-control sup_code"
                                                value="<?= htmlspecialchars($row['sup_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                data-original="<?= htmlspecialchars($row['sup_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                                                autocomplete="off">

                                            <input type="hidden"
                                                class="SPID"
                                                value="<?= (int)$row['SPID'] ?>">

                                            <button type="submit"
                                                    class="btn btn-primary submit mt-2"
                                                    style="display:none;">
                                                Save
                                            </button>
                                        </form>
                                    </td>
                                    <td><?php echo $row['Distributer'];?></td>
                                    <td><?php echo $row['SupplierName'];?></td>
                                    <td><?php echo $row['Contact'];?></td>
                                    <td>
                                        <?php
                                        $sup_stat = $row['SupplierStat'];
                                        if($sup_stat == '1')
                                        {
                                            ?>
                                            <p class="text-success" style="font-weight: bold;"><i class="ti ti-check"></i>Active</p>
                                            <?php 
                                        }
                                        else
                                        {
                                            ?>
                                            <p class="text-warning" style="font-weight: bold;"><i class="ti ti-x"></i>Inactive</p>
                                            <?php
                                        }
                                        ?>
                                    </td>
                                    <td>
                                        <?php 
                                        if($userType==1 || $edit==1)
                                        {
                                            ?>
                                            <button type="button" class="btn border border-primary btn_edit_supplier"><i class="ti ti-edit"></i></button>
                                            <?php
                                        }
                                        if($userType==1 || $delete==1)
                                        {
                                            ?>
                                            <button type="button" class="btn border border-danger btn_delete_supplier"><i class="ti ti-x"></i></button>
                                            <?php
                                        }
                                        ?>
                                    </td>
                                </tr>
                                <?php 
                            }//foreach
                        ?>
                        </tbody>
                    </table>
                </div>

                </div>
            </div>
        </div>
    </div>
</div>
</div>
<!--  Body Wrapper End -->

    <!-- footer Start  -->
    <?php include '../View/footer.php';?> 
    <!-- footer End  -->

    <script src="../Assets/jquery/Supplier.js"></script>

    <script>
        $(document).ready(function(){
            $("#tbl_supplier").DataTable({
                paging: true,
                lengthChange: true,
                searching: true,
                // pageLength: 50,
            });


        });


        $(document).ready(function () {

            // Show Save button when supplier code changes
            $(document).on('input keyup keydown', '.sup_code', function () {

                let input = $(this);
                let form = input.closest('.form_update_sup_code');
                let originalValue = input.attr('data-original');
                let currentValue = input.val();

                let submitBtn = form.find('.submit');

                submitBtn.stop(true, true).fadeIn(100);
            });


            // AJAX supplier code update
            $(document).on('submit', '.form_update_sup_code', function (e) {

                e.preventDefault();

                let form = $(this);

                let input = form.find('.sup_code');
                let submitBtn = form.find('.submit');

                let supCode = $.trim(input.val());
                let SPID = form.find('.SPID').val();



                submitBtn.prop('disabled', true).text('Saving...');

                
                $.ajax({
                    url: '../Controller/updateSupplierCode.php',
                    type: 'POST',
                    dataType: 'json',

                    data: {
                        SPID: SPID,
                        supCode: supCode
                    },

                    beforeSend: function () {

                        submitBtn
                            .prop('disabled', true)
                            .html('<span class="spinner-border spinner-border-sm me-1"></span> Saving...');
                    },

                    success: function (response) {
                        var message = response.message;

                        if (response.status === 1) {

                            input.attr('data-original', supCode);

                            submitBtn
                                .html('<i class="ti ti-check"></i> Saved')
                                .removeClass('btn-primary')
                                .addClass('btn-success');
                            toastr.success(message, "Success");

                            setTimeout(function () {
                                submitBtn.fadeOut(150, function () {
                                    submitBtn
                                        .html('Save')
                                        .removeClass('btn-success')
                                        .addClass('btn-primary');
                                });
                            }, 700);

                        } else {

                            // alert(response.message || 'Unable to update supplier code.');
                            toastr.error(message, "Error");

                            submitBtn.html('Save');
                        }
                    },

                    error: function (xhr, status, error) {

                        console.error(error);

                        // alert('Something went wrong. Please try again.');
                        toastr.error("Something went wrong. Please try again.", "Error");

                        submitBtn.html('Save');
                    },

                    complete: function () {

                        submitBtn.prop('disabled', false);
                    }
                });


            });

        });

    </script>
</body>
</html>