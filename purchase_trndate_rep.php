<?php
require "includes/main_header.php";
$trncde = "PUR";
?>

    <style>
        @media only screen and (max-width: 768px) {
            #docnum_table{
                width:350px!important;
            }
        }
    </style>

    <form name='myforms' id="myforms" method="post" target="_self" style="height:calc(100vh - 85px)"> 
        <table class='big_table'> 
            <tr colspan=1>
                <td colspan=1 class='td_bl'>
                    <?php
                        require 'includes/main_menu.php';
                    ?>
                </td>

                <td colspan=1 class="td_br" id="td_br">
                    <div class="container-fluid w-100 h-100">
                        <div class="row h-100 w-100 justify-content-center align-items-center">
                            <table style='height:80%;background-color:white;width:40%' id='docnum_table'>
                                <tr>
                                    <td colspan="2" class="text-center">
                                        <h3>Date</h3>
                                    </td>
                                </tr>

                                <tr style='height:20%'>
                                    <td colspan="1">
                                        <div class="w-100 h-100 d-flex justify-content-end align-items-top pe-1">
                                            <div style="width:80%">
                                                <label for="">Date From:</label>
                                                <input type="text" class="form-control date_picker" name="date_from" id="date_from" autocomplete="off" readonly>
                                            </div>
                                        </div>
                                    </td>

                                    <td colspan="1">
                                        <div class="w-100 h-100 d-flex justify-content-start align-items-top ps-1">
                                            <div style="width:80%">
                                                <label for="">Date To:</label>
                                                <input type="text" class="form-control date_picker" name="date_to" id="date_to" autocomplete="off" readonly>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                <tr style='height:20%'>
                                    <td colspan="2">
                                        <div class="w-100 h-100 d-flex justify-content-center align-items-top">
                                            <div class="m-2" style='width:80%'>
                                                <label for="">Supplier:</label>
                                                <select class="form-select" id="cus_search" name="cus_search" autocomplete="off">

                                                    <?php
                                                        $select_db_customerfile="SELECT * FROM supplierfile ORDER BY suppdsc";
                                                        $stmt_customerfile	= $link->prepare($select_db_customerfile);
                                                        $stmt_customerfile->execute();

                                                            echo "<option></option>";
                                                        while($rs_customerfile = $stmt_customerfile->fetch()){

                                                            echo "<option value='".$rs_customerfile['suppdsc']."'>".$rs_customerfile['suppdsc']."</option>";
                                                        }
                                                    ?>
                                                </select>
                                            </div>
                                        </div>

                                        
                                    </td>
                                </tr>

                                <tr style='height:20%'>
                                    <td colspan="2">
                                        <div class="w-100 h-100 d-flex justify-content-center align-items-top">
                                        <div class="m-2" style='width:80%'>
                                        <label for="">Order By Ordernum:</label>
                                                <select class="form-select" id="orderby_ordernum" name="orderby_ordernum" autocomplete="off">
                                                    <option value="ASC">ASC</option>
                                                    <option value="DESC">DESC</option>
                                                </select>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                <tr style='height:7.5%'>

                                    <td colspan="2">
                                        <div class="w-100 h-100 d-flex justify-content-center align-items-top">
                                            <div class="m-2" style='width:80%'>
                                                <input type='checkbox' name='paid_chk' id='paid_chk' checked> paid
                                            </div>
                                        </div>

                                    </td>

                                </tr>

                                <tr>
                                    <td colspan="2">
                                        <div class="row d-flex justify-content-center align-items-center">
                                            <div class="col-4">
                                                <input type="button" name="flexRadioDefault" id="flexRadioDefault1" class="btn btn-primary" value="Export to PDF" onclick="exp_pdf()">
                                            </div>
                                            
                                            <div class="col-4">
                                                <input type="button" name="flexRadioDefault" id="flexRadioDefault1"  class="btn btn-primary" value="Export to XLS" onclick="exp_txt()">
                                            </div>
                                        </div>
                                    </td>
                                </tr>

          
                            </table>
                        </div>
                    
                    </div>
                </td>

            </tr>
        </table>
        <input type="hidden" name="trncde_hidden" id="trncde_hidden" value="<?php echo $trncde; ?>">
        <input type="hidden" name="txt_output_type" id="txt_output_type">
    </form>


    <script>
            function exp_pdf(){

                $("#txt_output_type").val("");

                document.forms.myforms.target = "_blank";
                document.forms.myforms.method = "post";
                document.forms.myforms.action = "trndate_rep_purchase.php";
                //document.forms.myforms.action = "var_dump.php";
                pdf_export(document.forms.myforms);
            }

            function exp_txt(){

                $("#txt_output_type").val("tab");

                document.forms.myforms.target = "_blank";
                document.forms.myforms.method = "post";
                document.forms.myforms.action = "trndate_rep_purchase.php";
                pdf_export(document.forms.myforms);
            }
    </script>

<?php 
require "includes/main_footer.php";
?>

