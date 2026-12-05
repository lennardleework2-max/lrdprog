<?php 
require "includes/main_header.php";

// $select_db_salesfile1='SELECT * FROM users WHERE usercode=?';
// $stmt_salesfile1	= $link->prepare($select_db_salesfile1);
// $stmt_salesfile1->execute(array($_POST["usercode_hidden"]));
// while($rs_salesfile1 = $stmt_salesfile1->fetch()){
    
//     $username   = $rs_salesfile1['userdesc'];
//     $full_name  = $rs_salesfile1['full_name'];
//     $password   = $rs_salesfile1['password'];
//     // loop here
// }
$header_usercode = '';
$is_edit_mode = false;

if(isset($_POST['recid_hidden']) && !empty($_POST['recid_hidden'])){
    $is_edit_mode = true;

    $select_db_docnum1='SELECT * FROM salesorderfile1 WHERE recid=?';
    $stmt_docnum1	= $link->prepare($select_db_docnum1);
    $stmt_docnum1->execute(array($_POST["recid_hidden"]));

    while($rs_docnum1 = $stmt_docnum1->fetch()){

        if(!empty($rs_docnum1['trndte'])){
            $rs_docnum1['trndte'] = date("m-d-Y",strtotime($rs_docnum1['trndte']));
            $rs_docnum1['trndte'] = str_replace('-','/',$rs_docnum1['trndte']);
        }else{
            $rs_docnum1['trndte'] = NULL;
        }

        if(!empty($rs_docnum1['paydate'])){
            $rs_docnum1['paydate'] = date("m-d-Y",strtotime($rs_docnum1['paydate']));
            $rs_docnum1['paydate'] = str_replace('-','/',$rs_docnum1['paydate']);
        }else{
            $rs_docnum1['paydate'] = NULL;
        }

        if(isset($rs_docnum1['trntot'])){
            $rs_docnum1['trntot'] = number_format($rs_docnum1['trntot'],2);
        }


        if(isset($rs_docnum1['order_status'])){
            
            $order_status_pending  = "";
            $order_status_cancelled = "";
            $order_status_completed = "";

            if($rs_docnum1['order_status'] == 'pending'){
                $order_status_pending  = "selected";
            }else if($rs_docnum1['order_status'] == 'cancelled'){
                $order_status_cancelled  = "selected";
            }else if($rs_docnum1['order_status'] == 'completed'){
                $order_status_completed  = "selected";
            }

        }else{
            $order_status_pending  = "";
            $order_status_cancelled = "";
            $order_status_completed = "";
        }

        $docnum  = $rs_docnum1['docnum'];
        $orderby  = $rs_docnum1['orderby'];
        
        $trndate  = $rs_docnum1['trndte'];
        $trntot  = $rs_docnum1['trntot'];
        $shipto  = $rs_docnum1['shipto'];
        $cuscde  = $rs_docnum1['cuscde'];
        $paydate  = $rs_docnum1['paydate'];
        // $payment_details  = $rs_docnum1['paydetails'];
        $remarks  = $rs_docnum1['remarks'];
        $order_num  = $rs_docnum1['ordernum'];
        $waybill_num  = $rs_docnum1['waybill_number'];
        $buyer_id  = $rs_docnum1['buyer_id'];
        $header_usercode = isset($rs_docnum1['usercode']) ? trim((string)$rs_docnum1['usercode']) : '';
        //$ordernum  = $rs_docnum1['ordernum'];

        $file_created_date = $rs_docnum1['file_created_date'];
        $date_file_created = new DateTime($file_created_date);
        $file_created_date = $date_file_created->format('m/d/Y');
    }
}else{

    $select_db_docnum="SELECT * FROM salesorderfile1 WHERE trncde='".$_POST['trncde_hidden']."' AND salesorderfile1.docnum NOT LIKE '%BOM%' ORDER BY docnum DESC LIMIT 1";
    $stmt_docnum	= $link->prepare($select_db_docnum);
    $stmt_docnum->execute();
    $rs_docnum = $stmt_docnum->fetch();
    
    $docnum  = Lnexts($rs_docnum['docnum']);
    if(empty($rs_docnum)){
        $docnum  = "SOR-00001";
    }

    date_default_timezone_set('Asia/Manila');

    $trndate = date('m/d/Y');
    $trntot = '';
    $customer_name = '';
    $orderby = '';
    $shipto = '';
    $paydate  = NULL;
    $payment_details  = '';
    $remarks  = '';
    $ordernum = '';
    $file_created_date = NULL;
    $order_num  = '';
    $waybill_num  = '';
    $order_status_pending  = "";
    $order_status_cancelled = "";
    $order_status_completed = "";
    $buyer_id  = "";
    //$ordernum  = "";
}

$session_usercode = '';
if(isset($_SESSION['usercode']) && trim((string)$_SESSION['usercode']) !== ''){
    $session_usercode = trim((string)$_SESSION['usercode']);
}else if(isset($_POST["usercode_hidden"]) && trim((string)$_POST["usercode_hidden"]) !== ''){
    $session_usercode = trim((string)$_POST["usercode_hidden"]);
}

$display_usercode = $is_edit_mode ? $header_usercode : $session_usercode;
$display_userdesc = '';
if($display_usercode !== ''){
    $select_user = "SELECT userdesc FROM users WHERE usercode = ? LIMIT 1";
    $stmt_user = $link->prepare($select_user);
    $stmt_user->execute(array($display_usercode));
    $rs_user = $stmt_user->fetch();
    if(!empty($rs_user) && isset($rs_user['userdesc'])){
        $display_userdesc = $rs_user['userdesc'];
    }
}


// Fetch all Unit of Measure options
$uom_options = array();
$stmt_uom = $link->prepare("SELECT unmcde, unmdsc FROM itemunitmeasurefile ORDER BY unmdsc ASC");
$stmt_uom->execute();
while($rs_uom = $stmt_uom->fetch()){
    $uom_options[] = array(
        'unmcde' => $rs_uom['unmcde'],
        'unmdsc' => $rs_uom['unmdsc']
    );
}
$default_uom_code = '';
$default_uom_desc = '';
$ordered_uom_options = array();
foreach($uom_options as $uom_option){
    $uom_code = trim((string)$uom_option['unmcde']);
    $uom_desc = strtolower(trim((string)$uom_option['unmdsc']));
    if($default_uom_code === '' && ($uom_desc === 'pcs' || strtolower($uom_code) === 'pcs')){
        $default_uom_code = $uom_code;
        $default_uom_desc = trim((string)$uom_option['unmdsc']);
        array_unshift($ordered_uom_options, $uom_option);
        continue;
    }

    $ordered_uom_options[] = $uom_option;
}

if($default_uom_desc === '' && !empty($ordered_uom_options)){
    $default_uom_desc = trim((string)$ordered_uom_options[0]['unmdsc']);
}

$base_uom_display = strtolower($default_uom_desc) === 'pcs' ? 'pc' : $default_uom_desc;

$salesprice_type_options = array();
$stmt_salesprice_type = $link->prepare("SELECT salesprice_id, salesprice_desc FROM mf_salespricetype ORDER BY salesprice_id ASC");
$stmt_salesprice_type->execute();
while($rs_salesprice_type = $stmt_salesprice_type->fetch()){
    if($rs_salesprice_type['salesprice_id'] === 'SID-00002' && $hide_cost_price_crud){
        continue;
    }
    if($rs_salesprice_type['salesprice_id'] === 'SID-00001' && $hide_distri_price_crud){
        continue;
    }
    $salesprice_type_options[] = array(
        'salesprice_id' => $rs_salesprice_type['salesprice_id'],
        'salesprice_desc' => $rs_salesprice_type['salesprice_desc']
    );
}
$default_salesprice_id = 'SID-00003';

?>

        <style>
    
        @media only screen and (min-width: 576px) {

            #btns_useraccess{
                display:flex;
                align-items:center;
                justify-content:flex-end;
            }
        }
        @media only screen and (max-width: 576px) {
            #btns_useraccess{
                justify-content:center;
            }
        }


        @media (max-width: 768px) {
            #file2_table {
                flex: 1 1 auto;
            }
/* 
            #tbody_main_mobile {
                display: block!important;
            } */

            #tbody_main{
                display: none;
            }

        }    
        
        #tbody_main tr {
            border: none;       /* Remove borders from the rows */
            outline: none;      /* Remove outlines from the rows */
        }

        #tbody_main td {
            border: none;       /* Remove borders from the cells */
            outline: none;      /* Remove outlines from the cells */
        }

        .btn_search_item:hover{
            cursor:pointer;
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

                    <td colspan=1 style="height:100%" class='td_br' id='td_br'>

                        <div class="h-100 d-flex justify-content-center" style='max-width:100vw;flex-wrap:wrap;padding-left:15px;padding-right:15px;box-sizing:border-box'>
                         
                                <table class="bg-white w-75 shadow rounded user_access_tbl my-4" id="file2_table" style="border-radius: 0.75rem!important;border-collapse:collapse;height:400px;min-width:0">

                                    <tr class="m-1 salesfile1" style="border-bottom:3px solid #cccccc">
                                        <td colspan="3"> 

                                            <div class="row">

                                                <div class="col-md-4 col-6">
                                                    <div class="m-2">
                                                        <h2>Sales Order</h2>
                                                    </div>
                                                </div>

                                                <div class="col-md-8 col-12 d-flex align-items-center justify-content-end">

                                                    <div class="m-2 row">
                                                        <div class="col-md-3 col-4 d-flex justify-content-start ps-0 pe-1">
                                                                <input type="button" class="btn btn-danger fw-bold" style="width:100px;" value="Back" onclick="back_page()">                                           
                                                        </div>

                                                        <div class="col-md-4 col-4 d-flex justify-content-start ps-0 pe-0">
                                                            <input type="button" class="btn btn-success fw-bold" style="width:150px;" value="Save and Exit" onclick="salesfile2('save_exit')">
                                                        </div>

                                                        <div class="col-md-5 col-5 d-flex justify-content-start justify-content-md-end ps-md-1 ps-0 pe-1 mt-1 mt-md-0">
                                                            <input type="button" class="btn btn-success fw-bold" style="width:175px;" value="Save and Add Next" onclick="salesfile2('save_new')">
                                                        </div>
                                                    </div>
                                                </div>

                                            </div>

                                        </td>
                                    </tr>

                                    <tr class="m-1 edit_row salesfile1" style="border-bottom:3px solid #cccccc ">
                                       <td>
                                            <div class='row mx-2'>
                                                <div class="col-md-4 col-6 p-3">
                                                    <label for="" style="font-weight:bold">Doc. Num:</label>
                                                    <input type="text" class="form-control" name="docnum_1" style="font-weight:bold" id="docnum_1" value="<?php echo $docnum;?>" readonly>
                                                </div>
                                        
                                                <div class="col-md-4 col-6 p-3">
                                                    <label for="" style="font-weight:bold">Date Ordered:<span style="color:red">*</span></label>
                                                    <input type="text" class="form-control date_picker"  name="trndte_1" id="trndte_1" value="<?php echo $trndate;?>" readonly>
                                                </div>
                                
                                                <div class="col-md-4 col-6 p-md-3 pt-0 p-3">
                                                    <label for="" style="font-weight:bold">Total:</label>
                                                    <input type="text" class="form-control" name="trntot_1" id="trntot_1" value="<?php echo $trntot;?>" autocomplete="off" readonly>
                                                </div>

                                            </div>
                             
                                        </td>                                    
                                    </tr>

                                    <tr class="m-1 edit_row salesfile1" style="border-bottom:3px solid #cccccc ">
                                        <td>
                                            <div class='row mx-2'>
                                                <div class="col-md-4 col-6 p-3">                                                    
                                                    <label for="" style="font-weight:bold">Platform:</label>
                                                    <select name="cusname_1" id="cusname_1" class="form-control">

                                                        <?php
                                                            // $none_selected = "";

                                                            // if($cuscde == null || empty($cuscde)){
                                                            //     $none_selected = "selected";
                                                            // }

                                                            // echo "<option ".$none_selected." disabled >Not yet set</option>";
                                                        ?>

                                                        <?php
                                                            $select_cuscde='SELECT * FROM customerfile ORDER BY cusdsc ASC';
                                                            $stmt_cuscde	= $link->prepare($select_cuscde);
                                                            $stmt_cuscde->execute();
                                                            while($rs_cuscde = $stmt_cuscde->fetch()):
                                                        ?>
                                                        <?php
                                                        $selected = '';
                                                        if($cuscde == $rs_cuscde['cuscde']){
                                                            $selected = 'selected';
                                                        }
                                                        ?>
                                                        <option value="<?php echo $rs_cuscde['cuscde'];?>" <?php echo $selected;?>><?php echo $rs_cuscde['cusdsc'];?></option>
                                                        <?php endwhile; ?>
                                                    </select>                                                        
                                                </div>
                            
                                                <div class="col-md-8 col-6 p-3">
                                                    <label for="" style="font-weight:bold">Order By:</label>
                                                    <select name="orderby_1" id="orderby_1" class="form-control">
                                                        <?php
                                                            $select_itemfile='SELECT * FROM mf_buyers ORDER BY buyer_name ASC';
                                                            $stmt_itemfile	= $link->prepare($select_itemfile);
                                                            $stmt_itemfile->execute();
                                                        
                                                            while($rs_itemfile = $stmt_itemfile->fetch()):
                                                        ?>

                                                        <?php
                                                            $selected_orderby = '';
                                                            if($buyer_id == $rs_itemfile['buyer_id']){
                                                                $selected_orderby = 'selected';
                                                            }
             
                                                        ?>

                                                        <option value="<?php echo $rs_itemfile['buyer_id'];?>" <?php echo $selected_orderby;?>><?php echo $rs_itemfile['buyer_name'];?></option>
                                                        <?php endwhile; ?>
                                                    </select>
                                                </div>

                                                <!-- <div class="col-md-4 col-8 p-md-3 pt-0 p-3">
                                                    <label for="" style="font-weight:bold">Ordered Date:<span style='font-weight:normal'> (View only)</span></label>
                                                    <input type="text" class="form-control" name="ordered_date_1" id="ordered_date_1" value="<?php echo $file_created_date;?>" autocomplete="off" disabled>
                                                </div> -->
                                            </div>
                                  
                                        </td>
                                    </tr>

                                    <tr class="m-1 edit_row salesfile1" style="border-bottom:3px solid #cccccc ">
                                        <td>
                                            <div class="row mx-2">
                                                <div class="col-md-8 col-6 p-3">
                                                    <label for="" style="font-weight:bold">Ship To:</label>
                                                    <input type="text" class="form-control" name="shipto_1" id="shipto_1" value="<?php echo $shipto;?>" autocomplete="off">
                                                </div>

                                                <div class="col-md-4 col-6 p-3">
                                                    <label for="" style="font-weight:bold">Order Num.<span style='font-weight:normal'></span></label>
                                                    <input type="text" class="form-control" name="order_num_1" id="order_num_1" value="<?php echo $order_num;?>" autocomplete="off">
                                                </div>
                                            </div>

                                        </td>
                                    </tr>

                                    <tr class="m-1 edit_row salesfile1" style="border-bottom:3px solid #cccccc ">
                                        <td>
                                            <div class="row mx-2">
                                                <div class="col-md-8 col-6 p-3">
                                                    <label style="font-weight:bold">Remarks:</label>
                                                    <textarea name="remarks_1" id="remarks_1" rows="3" class="form-control"><?php echo $remarks; ?></textarea>
                                                </div>

                                                <div class="col-md-4 col-6 p-3">
                                                    
                                                    <!-- <div>
                                                        <label style="font-weight:bold">Waybill Number:<span style='font-weight:normal'>(View Only)</span></label>
                                                        <input type="text" class="form-control" name="waybillnum" id="waybillnum" value="<?php echo $waybill_num;?>" autocomplete="off" disabled>
                                                    </div> -->

                                                    <div class='mt-2'>
                                                        <label style="font-weight:bold">Order Status:</label>
                                                        <select name="order_status1" id="order_status1" class="form-control">
                                                            <option <?php echo $order_status_pending; ?>>pending</option>
                                                            <option <?php echo $order_status_completed; ?>>completed</option>
                                                            <option <?php echo $order_status_cancelled; ?>>cancelled</option>
                                                        </select>  
                                                        
                                                    </div>
                                                    
                                                </div>                                                
                                            </div>
                                        </td>   
                                        
                                        
                                    </tr>

                                    <tr class="m-1 edit_row salesfile1" style="border-bottom:3px solid #cccccc ">
                                        <td colspan="3">
                                            <div class="m-3" style="max-width:33.333333%;min-width:260px;">
                                                <div>
                                                    <label for="userdesc_display" style="font-weight:bold">User:</label>
                                                    <input type="text" class="form-control" name="userdesc_display" id="userdesc_display" value="<?php echo htmlspecialchars($display_userdesc, ENT_QUOTES); ?>" readonly>
                                                    <input type="hidden" name="usercode_1" id="usercode_1" value="<?php echo htmlspecialchars($display_usercode, ENT_QUOTES); ?>">
                                                </div>
                                            </div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <span class="error_msg_span" id="error_msg_span">
                                        </td>
                                    </tr>

                                    <tr class="m-1 salesfile1" id="tr_access_data">
                                        <td id="main_chk_div">
                                            <div class='w-100 d-flex justify-content-center'>
                                                <div style='width:100%'>

                                                    <div class='w-100 d-flex justify-content-center'>
                                                        <div style='width:90%'>
                                                            <button type='button' class='btn btn-success my-2' value='Add Record' onclick="salesfile2('open_add')">
                                                                <span style='font-weight:bold'>
                                                                    Add Record
                                                                </span>
                                                                <i class='fas fa-plus' style='margin-left: 3px'></i>
                                                            </button>
                                                        </div>
                                                    </div>
                                    
                                                    <div class='w-100 d-flex justify-content-center'>
                                                        <table class='table table-striped' id='data_table' style='width:90%'>

                                                            <tbody id="tbody_main" class="tbody_main">

                                                            </tbody>

                                                            <tbody id="tbody_main_mobile" class="tbody_main_mobile">

                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                            
                                </table>
                      
                        </div>

                    </td>

                </tr>
            </table>

            <div class='modal fade' id='alert_modal_system' tabindex='-1'>
                <div class='modal-dialog'>
                    <div class='modal-content'>
                        <div class='modal-header'>
                            <h5 class='modal-title'> <img src="<?php echo $logo_dir ;?>" style="<?php echo 'width:'.$logo_width.';height:'.$logo_height.';';?>">&nbsp;<?php echo $system_name;?> Says: </h5>
                            <button type='button' class='btn-close' data-bs-dismiss='modal' aria-label='Close'></button>
                        </div>
                    
                        <div class='modal-body alert_modal_body_system' id="alert_modal_body_system">
                            <b>Successfully Saved.</b>
                        </div>

                    </div>
               
                </div>
            </div>

            <!-- HIDDEN -->
            <input type="hidden" name="event_action" id="event_action">
            <input type="hidden" name="usercode_access_hidden" id="usercode_access_hidden" value="<?php if(isset($_POST["usercode_hidden"])){echo $_POST["usercode_hidden"];}?>">
            <input type="hidden" name='docnum_hidden' id="docnum_hidden" value="<?php echo $docnum; ?>">

            <div class="modal fade" id="insert_modal_sales" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="exampleModalLabel">Add Sales Order</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Item</label>
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="itmcde_add" id="itmcde_add"  autocomplete="off" placeholder="Enter item to search" aria-label="Recipient's username" aria-describedby="basic-addon2">
                                        <div class="input-group-append">
                                            <span class="input-group-text bg-success btn_search_item" onclick="search_itm_func('add')" style='color:white;height:100%;border-top-left-radius: 0;border-bottom-left-radius: 0' id="basic-addon2"><i class="fas fa-search"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Quantity</label>
                                    <input type="text" name="itmqty_add" id="itmqty_add" class="form-control" autocomplete="off" oninput="calcTotal('add')">
                                </div>
                            </div>

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Unit of Measure</label>
                                    <select name="unmcde_add" id="unmcde_add" class="form-select" disabled>
                                        <?php if($default_uom_code === ''): ?>
                                            <option value="">Select Unit of Measure</option>
                                        <?php endif; ?>
                                        <?php foreach($ordered_uom_options as $uom_option): ?>
                                            <option value="<?php echo htmlspecialchars($uom_option['unmcde'], ENT_QUOTES); ?>" data-default-label="<?php echo htmlspecialchars($uom_option['unmdsc'], ENT_QUOTES); ?>" <?php echo ($default_uom_code !== '' && $uom_option['unmcde'] === $default_uom_code) ? 'selected' : ''; ?>><?php echo htmlspecialchars($uom_option['unmdsc'], ENT_QUOTES); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Select Pricing</label>
                                    <select name="salesprice_id_add" id="salesprice_id_add" class="form-select">
                                        <option value="">Select Pricing</option>
                                        <?php foreach($salesprice_type_options as $salesprice_type_option): ?>
                                            <option value="<?php echo htmlspecialchars($salesprice_type_option['salesprice_id'], ENT_QUOTES); ?>" <?php echo ($salesprice_type_option['salesprice_id'] === $default_salesprice_id) ? 'selected' : ''; ?>><?php echo htmlspecialchars($salesprice_type_option['salesprice_desc'], ENT_QUOTES); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Price per unit</label>
                                    <input type="text" name="price_add" id="price_add" class="form-control" autocomplete="off" oninput="calcTotal('add')">
                                </div>
                            </div>

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Amount</label>
                                    <input type="text" name="amount_add" id="amount_add" class="form-control" autocomplete="off" readonly>
                                </div>
                            </div>

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Wholesale Price:</label>
                                    <input type="number" name="wholesaleprc_add" id="wholesaleprc_add" class="form-control" autocomplete="off">
                                </div>
                            </div>                            

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Current Stock:</label>
                                    <input type="text" style='color:red' name="current_stock_add" id="current_stock_add" class="form-control" autocomplete="off" readonly>
                                </div>
                            </div>



                            <input type="hidden" name="itmcde_add_hidden" id="itmcde_add_hidden">
                            <div class="row m-2">
                                <div class="error_msg_add_modal"></div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-primary" onclick="salesfile2('insert')">Save</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="edit_modal_sales" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="exampleModalLabel">Edit Sales Order</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Item</label>

                                    <!-- <input type="text" name="itmcde_edit" id="itmcde_edit" class="form-control" autocomplete="off"> -->
                                    <div class="input-group">
                                        <input type="text" class="form-control" name="itmcde_edit" id="itmcde_edit" readonly placeholder="Enter item to search" aria-label="Recipient's username" aria-describedby="basic-addon2">
                                        <div class="input-group-append">
                                            <span class="input-group-text bg-success btn_search_item" onclick="search_itm_func('edit')" style='color:white;height:100%;border-top-left-radius: 0;border-bottom-left-radius: 0' id="basic-addon2"><i class="fas fa-search"></i></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Quantity</label>
                                    <input type="text" name="itmqty_edit" id="itmqty_edit" class="form-control" autocomplete="off" oninput="calcTotal('edit')">
                                </div>
                            </div>

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Unit of Measure</label>
                                    <select name="unmcde_edit" id="unmcde_edit" class="form-select" disabled>
                                        <?php if($default_uom_code === ''): ?>
                                            <option value="">Select Unit of Measure</option>
                                        <?php endif; ?>
                                        <?php foreach($ordered_uom_options as $uom_option): ?>
                                            <option value="<?php echo htmlspecialchars($uom_option['unmcde'], ENT_QUOTES); ?>" data-default-label="<?php echo htmlspecialchars($uom_option['unmdsc'], ENT_QUOTES); ?>" <?php echo ($default_uom_code !== '' && $uom_option['unmcde'] === $default_uom_code) ? 'selected' : ''; ?>><?php echo htmlspecialchars($uom_option['unmdsc'], ENT_QUOTES); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Select Pricing</label>
                                    <select name="salesprice_id_edit" id="salesprice_id_edit" class="form-select">
                                        <option value="">Select Pricing</option>
                                        <?php foreach($salesprice_type_options as $salesprice_type_option): ?>
                                            <option value="<?php echo htmlspecialchars($salesprice_type_option['salesprice_id'], ENT_QUOTES); ?>"><?php echo htmlspecialchars($salesprice_type_option['salesprice_desc'], ENT_QUOTES); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Price per unit</label>
                                    <input type="text" name="price_edit" id="price_edit" class="form-control" autocomplete="off" oninput="calcTotal('edit')">
                                </div>
                            </div>

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Amount</label>
                                    <input type="text" name="amount_edit" id="amount_edit" class="form-control" autocomplete="off" readonly>
                                </div>
                            </div>

                            <div class="row m-3">
                                <div class="col-12">
                                    <label for="">Wholesale Price</label>
                                    <input type="text" name="wholesaleprc_edit" id="wholesaleprc_edit" class="form-control" autocomplete="off">
                                </div>
                            </div>

                            <input type="hidden" name="itmcde_edit_hidden" id="itmcde_edit_hidden">
                            <div class="row m-2">
                                <div class="error_msg_edit_modal"></div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Cancel</button>
                            <button type="button" class="btn btn-primary" onclick="salesfile2('submitEdit')">Save</button>
                        </div>
                    </div>
                </div>

                <input type="hidden" name="salesfile2_recid_hidden" id="salesfile2_recid_hidden">
            </div>

            <div class="modal fade view_itm_search" id="view_itm_search" tabindex="-1">
                <div class="modal-dialog">
                    <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Search Item</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class='modal_view_item'>
                            <div class="input-group mb-3">
                                <input type="text" class="form-control" name="itm_view" id="itm_view" placeholder="" autocomplete="off">
                                <div class="input-group-append">
                                    <span class="input-group-text bg-success btn_search_item" onclick="search_itm_func_inmodal()" style='color:white;height:100%;border-top-left-radius: 0;border-bottom-left-radius: 0' id="basic-addon2"><i class="fas fa-search"></i></span>
                                </div>
                            </div>
                            
                            <div class="error_msg_itm_view">
                                 
                            </div>
                        </div>

                        <div class='html_itm_view_data' style='max-height:70vh;overflow:auto'>
                                
                        </div>
                    </div>
                    <div class="modal-footer back_btn_modal_footer">

                    </div>
                    </div>
                </div>
            </div>         
            
            <input type="hidden" name="xevent_itmsearch_hidden" id="xevent_itmsearch_hidden">

            <input type='hidden' name='txt_pager_totalrec' id='txt_pager_totalrec'  value="<?php if(isset($_POST['txt_pager_totalrec'])){echo $_POST['txt_pager_totalrec'];}?>">
            <input type='hidden' name='txt_pager_maxpage' id='txt_pager_maxpage'  value="<?php if(isset($_POST['txt_pager_maxpage'])){echo $_POST['txt_pager_maxpage'];}?>" >
            <input type='hidden' name='txt_pager_pageno_h' id='txt_pager_pageno_h'  value="<?php if(isset($_POST['txt_pager_pageno_h'])){echo $_POST['txt_pager_pageno_h'];}?>">
                
            <input type="hidden" name="orderby_search_h" id="orderby_search_h" value="<?php if(isset($_POST['orderby_search_h'])){echo $_POST['orderby_search_h'];}?>">
            <input type="hidden" name="ordernum_search_h" id="ordernum_search_h" value="<?php if(isset($_POST['ordernum_search_h'])){echo $_POST['ordernum_search_h'];}?>">
            <input type="hidden" name="docnum_search_h" id="docnum_search_h" value="<?php if(isset($_POST['docnum_search_h'])){echo $_POST['docnum_search_h'];}?>">
            <input type="hidden" name="from_search_h" id="from_search_h" value="<?php if(isset($_POST['from_search_h'])){echo $_POST['from_search_h'];}?>">
            <input type="hidden" name="to_search_h" id="to_search_h" value="<?php if(isset($_POST['to_search_h'])){echo $_POST['to_search_h'];}?>">
            <input type="hidden" name="from_ordered_search_h" id="from_ordered_search_h" value="<?php if(isset($_POST['from_ordered_search_h'])){echo $_POST['from_ordered_search_h'];}?>">
            <input type="hidden" name="to_ordered_search_h" id="to_ordered_search_h" value="<?php if(isset($_POST['to_ordered_search_h'])){echo $_POST['to_ordered_search_h'];}?>">            
            <input type="hidden" name="ordernum_file_search_h" id="ordernum_file_search_h" value="<?php if(isset($_POST['ordernum_file_search_h'])){echo $_POST['ordernum_file_search_h'];}?>">
            <input type="hidden" name="waybill_num_search_h" id="waybill_num_search_h" value="<?php if(isset($_POST['waybill_num_search_h'])){echo $_POST['waybill_num_search_h'];}?>">
            <input type="hidden" name="cusname_search_h" id="cusname_search_h" value="<?php if(isset($_POST['cusname_search_h'])){echo $_POST['cusname_search_h'];}?>">
            <input type="hidden" name="unpaid_search_h" id="unpaid_search_h" value="<?php if(isset($_POST['unpaid_search_h'])){echo $_POST['unpaid_search_h'];}?>">
            <input type="hidden" name="sortby_1_order_h" id="sortby_1_order_h" value="<?php if(isset($_POST['sortby_1_order_h'])){echo $_POST['sortby_1_order_h'];}?>">
            <input type="hidden" name="sortby_1_field_h" id="sortby_1_field_h" value="<?php if(isset($_POST['sortby_1_field_h'])){echo $_POST['sortby_1_field_h'];}?>">
            <input type="hidden" name="sortby_2_order_h" id="sortby_2_order_h" value="<?php if(isset($_POST['sortby_2_order_h'])){echo $_POST['sortby_2_order_h'];}?>">
            <input type="hidden" name="sortby_2_field_h" id="sortby_2_field_h" value="<?php if(isset($_POST['sortby_2_field_h'])){echo $_POST['sortby_2_field_h'];}?>">
            <input type="hidden" name="crud_msg_h" id="crud_msg_h" value="<?php if(isset($_POST['crud_msg_h'])){echo $_POST['crud_msg_h'];}?>">
            <input type="hidden" name="crud_msg_h2" id="crud_msg_h2">
            <input type="hidden" name="trncde_hidden" id="trncde_hidden" value="<?php if(isset($_POST['trncde_hidden'])){echo $_POST['trncde_hidden'];}?>">
            <input type="hidden" name="scrolly_hidden" id="scrolly_hidden" value="<?php if(isset($_POST['scrolly_hidden'])){echo $_POST['scrolly_hidden'];}?>">
            <input type="hidden" name="scrolly_hidden2" id="scrolly_hidden2" value="Y">
        </form>

        <script>

        var trncde = $("#trncde_hidden").val();
        var defaultUomCode = <?php echo json_encode($default_uom_code); ?>;
        var baseUomDisplay = <?php echo json_encode($base_uom_display); ?>;
        var defaultSalesPriceId = <?php echo json_encode($default_salesprice_id); ?>;
        var editPriceIsRestricted = false;

        $(document).ready(function(){
            var docnum = $("#docnum_hidden").val();
            xdata = "docnum="+docnum+"&trncde="+trncde;

            jQuery.ajax({    
                data:xdata,
                dataType:"json",
                type:"post",
                url:"trn_salesorderfile2_ajax.php", 
                    success: function(xdata){  


                        if(xdata["matched_checked"] == true){
                            $("#cusname_1").prop("disabled", true);
                            $("#trndte_1").prop("disabled", true);
                        }else{
                            $("#trndte_1").prop("disabled", false);
                        }
                        
                        $("#tbody_main").html(xdata["html"]);
                        $("#tbody_main_mobile").html(xdata["html_mobile"]);
                        
                    }

            })
        });


        function matched_alert(xevent, matched_s){

            if(xevent == "disabled"){
                alert("Cannot edit or delete already matched by "+matched_s);
            }

        }


        function calcTotal(event){

            if(event == "edit" && editPriceIsRestricted){
                return;
            }

            if(event == "add"){
                var price=$("#price_add").val();
                var qty=$("#itmqty_add").val();
            }

            if(event == "edit"){
                var price=$("#price_edit").val();
                var qty=$("#itmqty_edit").val();
            }

            price = price.replaceAll(",","");
            qty = qty.replaceAll(",","");

            var amount=(price*qty).toFixed(2);

            if(event == "add"){
                $("#amount_add").val(amount);
            }
            if(event == "edit"){
                $("#amount_edit").val(amount);
            }
            
        }

        function formatUomConversionValue(conversion){
            var numericConversion = Number(conversion);

            if(!isFinite(numericConversion)){
                return "";
            }

            return numericConversion.toString();
        }

        function resetUomOptionLabels(selectSelector){
            $(selectSelector).find("option").each(function(){
                var defaultLabel = $(this).data("default-label");
                if(typeof defaultLabel !== "undefined"){
                    $(this).text(defaultLabel);
                }
                $(this).show();
            });
        }

        function applyItemUomLabels(selectSelector, uomLabels, filterByItem){
            resetUomOptionLabels(selectSelector);

            $(selectSelector).find("option").each(function(){
                var optionValue = $(this).val();
                var defaultLabel = $(this).data("default-label");

                if(typeof defaultLabel === "undefined" || optionValue === ""){
                    return;
                }

                // If filtering by item, hide options not in uomLabels (but always show pcs)
                if(filterByItem){
                    if(optionValue === defaultUomCode){
                        $(this).show();
                    } else if(!uomLabels || !uomLabels[optionValue]){
                        $(this).hide();
                        return;
                    } else {
                        $(this).show();
                    }
                }

                if(
                    uomLabels &&
                    uomLabels[optionValue] &&
                    uomLabels[optionValue].conversion !== null &&
                    uomLabels[optionValue].conversion !== ""
                ){
                    var formattedConversion = formatUomConversionValue(uomLabels[optionValue].conversion);
                    if(formattedConversion !== ""){
                        $(this).text(defaultLabel + " (" + formattedConversion + " " + baseUomDisplay + ")");
                    }
                }
            });
        }

        function updateItemUomDropdown(selectSelector, itmcde, selectedUomCode, preserveSelectedUom){
            var $select = $(selectSelector);
            var strictEditSelection = preserveSelectedUom === true;
            var normalizedSelectedUomCode = $.trim(selectedUomCode || "");

            $select.data("current-itmcde", itmcde || "");
            resetUomOptionLabels(selectSelector);
            $select.find("option").show();

            if(!itmcde){
                if(typeof selectedUomCode !== "undefined"){
                    $select.val(strictEditSelection ? normalizedSelectedUomCode : (normalizedSelectedUomCode || defaultUomCode || ""));
                }else{
                    $select.val(defaultUomCode || "");
                }
                $select.prop("disabled", true);
                return;
            }

            $select.val(strictEditSelection ? normalizedSelectedUomCode : (normalizedSelectedUomCode || defaultUomCode || ""));
            $select.prop("disabled", false);

            $.ajax({
                data: {
                    event_action: "get_item_uom_labels",
                    itmcde: itmcde
                },
                dataType: "json",
                type: "post",
                url: "trn_salesorderfile2_ajax.php",
                success: function(xdata){
                    if($select.data("current-itmcde") !== itmcde){
                        return;
                    }

                    var uomLabels = xdata["uom_labels"] || {};
                    applyItemUomLabels(selectSelector, uomLabels, true);

                    var nextUomCode = "";
                    if(strictEditSelection){
                        $select.find("option").each(function(){
                            if($.trim($(this).val()) === normalizedSelectedUomCode){
                                nextUomCode = normalizedSelectedUomCode;
                                return false;
                            }
                        });
                    }else{
                        $select.find("option:visible").each(function(){
                            if($(this).val() !== ""){
                                nextUomCode = $(this).val();
                                return false;
                            }
                        });
                    }
                    var finalUomCode = strictEditSelection ? nextUomCode : (nextUomCode || defaultUomCode || "");
                    $select.find("option").prop("selected", false);
                    (strictEditSelection ? $select.find("option") : $select.find("option:visible")).each(function(){
                        if($.trim($(this).val()) === $.trim(finalUomCode)){
                            $(this).prop("selected", true);
                            return false;
                        }
                    });
                    if(finalUomCode !== ""){
                        $select.val(finalUomCode).trigger("change");
                    }
                    $select.prop("disabled", false);
                }
            });
        }

        function setInitialUomDropdownState(selectSelector){
            var $select = $(selectSelector);

            $select.data("current-itmcde", "");
            resetUomOptionLabels(selectSelector);
            $select.find("option").show();
            $select.val(defaultUomCode || "");
            $select.prop("disabled", true);
        }

        function updateItemSalesPrice(mode){
            var priceSelector = mode === "edit" ? "#price_edit" : "#price_add";
            var itmcdeSelector = mode === "edit" ? "#itmcde_edit_hidden" : "#itmcde_add_hidden";
            var salespriceSelector = mode === "edit" ? "#salesprice_id_edit" : "#salesprice_id_add";

            var itmcde = $.trim($(itmcdeSelector).val() || "");
            var salespriceId = $.trim($(salespriceSelector).val() || "");

            if(itmcde === "" || salespriceId === ""){
                return;
            }

            $.ajax({
                data: {
                    event_action: "get_item_sales_price",
                    itmcde: itmcde,
                    salesprice_id: salespriceId
                },
                dataType: "json",
                type: "post",
                url: "trn_salesorderfile2_ajax.php",
                success: function(xdata){
                    if($.trim($(itmcdeSelector).val() || "") !== itmcde){
                        return;
                    }
                    if($.trim($(salespriceSelector).val() || "") !== salespriceId){
                        return;
                    }
                    if(xdata["price"] === null || typeof xdata["price"] === "undefined"){
                        return;
                    }
                    $(priceSelector).val(xdata["price"]);
                    calcTotal(mode);
                }
            });
        }

        function print_pdf(){

            document.forms.myforms.target = "_blank";
            document.forms.myforms.method = "post";
            document.forms.myforms.action = "pdf_test.php";
            pdf_export(document.forms.myforms);
        }

        var back_check = false;

        function back_page(){

            if(back_check == false){
                $("#crud_msg_h").val("same_page");
            }

            // var check =   $("#crud_msg_h2").val();
            // if(check == "insert_new"){
            //     $("#crud_msg_h").val("save_exit");
            // }

            localStorage.setItem("scroll_check", "Y");

            document.forms.myforms.target = "_self";
            document.forms.myforms.method = "post";
            document.forms.myforms.action = "trn_salesorderfile1.php";
            document.forms.myforms.submit();
        }

        var save_new = false;


        // $('#itmcde_add').on('change', function() {

        //     xdata = "event_action=change_itmprice&xitmcde="+this.value;

        //     jQuery.ajax({    
        //         data:xdata,
        //         dataType:"json",
        //         type:"post",
        //         url:"trn_salesorderfile2_ajax.php", 
        //         success: function(xdata){  
        //             $("#price_add").val(xdata['retEdit']['xprice']);
        //             var xqty = $("#itmqty_add").val();
        //             var xtotal = xqty * xdata['retEdit']['xprice'];
        //             $("#amount_add").val(xtotal);
        //         }
        //     })  
        // });


        function select_item_modal(xitmcde, xitmdsc, xcurrent_stock, xwholesaleprc, xevent_action){

            if(xevent_action == 'add'){

                $(".error_msg_add_modal").html("");

                $("#itmcde_add_hidden").val(xitmcde);
                $("#itmcde_add").val(xitmdsc);

                $("#wholesaleprc_add").val(xwholesaleprc);

                //$("#price_add").val(xuntprc);
                var xqty = $("#itmqty_add").val();
                //var xtotal = xqty * xuntprc;
                //$("#amount_add").val(xtotal);

                $("#view_itm_search").modal("hide");
                $("#itmcde_add").prop("readonly", true);
                $("#insert_modal_sales").modal("show");
                $("#current_stock_add").val(xcurrent_stock);
                updateItemUomDropdown("#unmcde_add", xitmcde, $("#unmcde_add").val() || defaultUomCode);

                $("#salesprice_id_add").val(defaultSalesPriceId);
                updateItemSalesPrice("add");
            }else if(xevent_action == 'edit'){

                $(".error_msg_edit_modal").html("");

                $("#itmcde_edit_hidden").val(xitmcde);
                $("#itmcde_edit").val(xitmdsc);

                //$("#price_edit").val(xuntprc);
                var xqty = $("#itmqty_edit").val();
                //var xtotal = xqty * xuntprc;
                //$("#amount_edit").val(xtotal);
                
                $("#wholesaleprc_edit").val(xwholesaleprc);

                $("#view_itm_search").modal("hide");
                $("#edit_modal_sales").modal("show");
                updateItemUomDropdown("#unmcde_edit", xitmcde, $("#unmcde_edit").val() || defaultUomCode);
                $("#salesprice_id_edit").val(defaultSalesPriceId);
                updateItemSalesPrice("edit");
            }

            $(".error_msg_itm_view").html("");

    
        }

        function back_from_view_func(xevent){

            $("#view_itm_search").modal("hide");

            if(xevent == "add"){
                $(".error_msg_add_modal").html("");
                $("#insert_modal_sales").modal("show");
            } else if(xevent == "edit"){
                $(".error_msg_edit_modal").html("");
                $("#edit_modal_sales").modal("show");
            }

        }

        $(document).ready(function(){
            $('#itm_view').on('keypress', function(event) {
                if (event.key === 'Enter' || event.keyCode === 13) {
                    search_itm_func_inmodal();
                }
            });

            $('#itmcde_add').on('keypress', function(event) {
                if (event.key === 'Enter' || event.keyCode === 13) {
                    search_itm_func('add');
                }
            });

            $("#salesprice_id_add").on("change", function(){
                updateItemSalesPrice("add");
            });

            $("#salesprice_id_edit").on("change", function(){
                updateItemSalesPrice("edit");
            });
        });

        function search_itm_func_inmodal(){

            var xevent_itmsearch_hidden_val = $("#xevent_itmsearch_hidden").val();


            var search_itm  = $("#itm_view").val();

            xdata = "event_action=search_itm&search_itm="+search_itm+"&event_action_itmsearch="+xevent_itmsearch_hidden_val;

            jQuery.ajax({    
                data:xdata,
                dataType:"json",
                type:"post",
                url:"trn_salesorderfile2_ajax.php", 
                success: function(xdata){  

                    if(xdata['status'] == 1){
                        $(".html_itm_view_data").html(xdata['html']);
                        $(".error_msg_itm_view").html('');
                    }else{
                        $(".error_msg_itm_view").html(`
                            <div class='alert alert-danger m-2' role='alert'>${xdata['msg']} </div>
                        `);
    
                    }
                    
                }
            })      
        }

        function search_itm_func(xevent){

            if(xevent == 'add'){
                var search_itm  = $("#itmcde_add").val();
                $(".back_btn_modal_footer").html(`<button type="button" class="btn btn-danger" onclick="back_from_view_func('add')">Back</button>`);

            }else if (xevent == 'edit'){
                var search_itm  = $("#itmcde_edit").val();  
                $(".back_btn_modal_footer").html(`<button type="button" class="btn btn-danger" onclick="back_from_view_func('edit')">Back</button>`);      

            }

            $('#xevent_itmsearch_hidden').val(xevent);

            xdata = "event_action=search_itm&search_itm="+search_itm+"&event_action_itmsearch="+xevent;
            
            jQuery.ajax({    
                data:xdata,
                dataType:"json",
                type:"post",
                url:"trn_salesorderfile2_ajax.php", 
                success: function(xdata){  

                    if(xdata['status'] == 0){
                        if(xevent == 'add'){
                            $(".error_msg_add_modal").html(`
                                    <div class='alert alert-danger m-2' role='alert'>${xdata['msg']} </div>
                                `);
                        }else if (xevent == 'edit'){    
                            $(".error_msg_edit_modal").html(`
                                    <div class='alert alert-danger m-2' role='alert'>${xdata['msg']} </div>
                            `);   
                        }

                    }else{

                        $(".html_itm_view_data").html(xdata['html']);
                        $("#itm_view").val(xdata['itm_search']);
                        if(xevent == 'add'){

                            $("#insert_modal_sales").modal("hide");
                        }else if(xevent == 'edit'){
                            $("#edit_modal_sales").modal("hide");
                        }

                        $(".error_msg_itm_view").html("");
                        $("#view_itm_search").modal("show");
                    }



                }
            })      
        }

        $('#itmcde_edit').on('change', function() {

            xdata = "event_action=change_itmprice&xitmcde="+this.value;

            jQuery.ajax({    
                data:xdata,
                dataType:"json",
                type:"post",
                url:"trn_salesorderfile2_ajax.php", 
                success: function(xdata){  
                    $("#price_edit").val(xdata['retEdit']['xprice']);
                    var xqty = $("#itmqty_edit").val();
                    var xtotal = xqty * xdata['retEdit']['xprice'];
                    $("#amount_edit").val(xtotal);
                }
            })  
        });        


        function salesfile2(event,xrecid){

            var docnum = $("#docnum_hidden").val();
            back_check = true;

            switch(event){
                case "save_exit":
                    var trndte_1_val = $("#trndte_1").val();
                    var cusname1_val = $("#cusname_1").val();
                    var xdata = $(".salesfile1 *").serialize()+"&event_action=save_exit&docnum="+docnum+"&xtrndte_1="+trndte_1_val+"&xcusname_1="+cusname1_val;
                    break;
                case "save_new":
                    var trndte_1_val = $("#trndte_1").val();
                    var cusname1_val = $("#cusname_1").val();
                    var xdata = $(".salesfile1 *").serialize()+"&event_action=save_new&docnum="+docnum+"&xtrndte_1="+trndte_1_val+"&xcusname_1="+cusname1_val;
                    break;
                case "open_add":

                    $("#itmcde_add").prop("readonly", false);
                    $("#price_add").val('');
                    $("#amount_add").val('');
                    $("#itmqty_add").val('');
                    setInitialUomDropdownState("#unmcde_add");
                    $("#salesprice_id_add").val(defaultSalesPriceId);
                    $("#itmcde_add").val('');
                    $("#itmcde_add_hidden").val('');
                    $(".error_msg_add_modal").html('');
                    $("#insert_modal_sales").modal("show");

                    return;
                break;
                case "insert":
                    var trndte_1_val = $("#trndte_1").val();
                    var cusname1_val = $("#cusname_1").val();
                    var xdata  = $("#insert_modal_sales *").serialize()+"&event_action="+event+"&docnum="+docnum+"&xtrndte_1="+trndte_1_val+"&xcusname_1="+cusname1_val+"&"+$(".salesfile1 *").serialize();
                break;
                case "submitEdit":
                    var recid = $("#salesfile2_recid_hidden").val();
                    var trndte_1_val = $("#trndte_1").val();
                    var cusname1_val = $("#cusname_1").val();
                    var xdata  = $("#edit_modal_sales *").serialize()+"&event_action="+event+"&docnum="+docnum+"&recid="+recid+"&xtrndte_1="+trndte_1_val+"&xcusname_1="+cusname1_val;
                    if(editPriceIsRestricted){
                        xdata += "&price_edit=__RESTRICTED__&amount_edit=__RESTRICTED__";
                    }
                break;
                case "getEdit": 
                    var xdata = "event_action=getEdit&recid="+xrecid+"&docnum="+docnum;
                    break;
                case "delete":

                    let userInput = confirm("Are you sure you want to delete?");

                    //cancelled delete
                    if (!userInput) {
                        return
                    }                    
                    var xdata = "event_action=delete&recid="+xrecid+"&docnum="+docnum;
                    break;
            }

            var xdata = xdata+"&trncde="+trncde;

            jQuery.ajax({    
                data:xdata,
                dataType:"json",
                type:"post",
                url:"trn_salesorderfile2_ajax.php", 
                success: function(xdata){  

                        if(xdata["status"] == 0){

                            if(event == "insert"){
                                $(".error_msg_add_modal").html(`
                                    <div class='alert alert-danger m-2' role='alert'>${xdata['msg']} </div>
                                `);
                            }else if(event == "submitEdit"){
                                $(".error_msg_edit_modal").html(`
                                    <div class='alert alert-danger m-2' role='alert'>${xdata['msg']} </div>
                                `);
                            }else{
                                $("#alert_modal_body_system").html(xdata["msg"]);
                                $("#alert_modal_system").modal("show");
                            }

                            return;

                        }
 
                        if(xdata["msg"] == "insert_new"){
                            $("#crud_msg_h2").val("save_exit");
                            $("#crud_msg_h").val("save_exit");
                        }
                        if(xdata["msg"] == "insert_old"){
                            $("#crud_msg_h2").val("edit_exit");
                            $("#crud_msg_h").val("edit_exit");
                        }

                        var crud_msg_h =   $("#crud_msg_h").val();
                        var crud_msg_h2 =   $("#crud_msg_h2").val();

                        if(xdata["msg"] == "save_new_last" || xdata["msg"] == "save_new_same"){

                            $("#docnum_1").attr('value',xdata["new_docnum"]);
                            $("#docnum_hidden").attr('value',xdata["new_docnum"]);
                            // $("#trndte_1").val('');
                            $("#trntot_1").val('');
                            $("#cusname_1").val($("#cusname_1 option:first").val());
                            $("#order_status1").val($("#order_status1 option:first").val());
                            $("#orderby_1").val($("#orderby_1 option:first").val());
                            $("#order_num_1").val('');
                            $("#shipto_1").val('');
                            $("#paydate_1").val('');
                            $("#payment_details_1").val('');
                            $("#remarks_1").val('');
                            $("#ordernum_1").val('');

                            if(xdata["msg"] == "save_new_same"){
                                $("#crud_msg_h").val("same_page");
                            }else{
                                $("#crud_msg_h").val("save_exit");
                            }

                        }

                        if(xdata["msg"] == "save_exit" || xdata["msg"] == "edit_exit"){

                            localStorage.setItem("scroll_check", "Y");

                            if(crud_msg_h2 == "save_exit"){
                                $("#crud_msg_h").val("save_exit");
                            }else if(crud_msg_h2 == "insert_old"){
                                $("#crud_msg_h").val("edit_exit");
                            }else{
                                $("#crud_msg_h").val(xdata["msg"]);
                            }

                            document.forms.myforms.target = "_self";
                            document.forms.myforms.method = "post";
                            document.forms.myforms.action = "trn_salesorderfile1.php";
                            document.forms.myforms.submit();
                            return;
                        }

                        if(xdata["msg"] == "retEdit"){
                            
                            $("#itmcde_edit_hidden").val(xdata["retEdit"]["itmcde"]);
                            $("#itmcde_edit").val(xdata["retEdit"]["itmdsc"]);
                            editPriceIsRestricted = xdata["retEdit"]["untprc"] === "__RESTRICTED__";
                            $("#price_edit").val(editPriceIsRestricted ? "Restricted" : xdata["retEdit"]["untprc"]);
                            $("#price_edit").prop('readonly', editPriceIsRestricted);
                            $("#amount_edit").val(editPriceIsRestricted ? "Restricted" : xdata["retEdit"]["extprc"]);
                            $("#itmqty_edit").val(xdata["retEdit"]["itmqty"]);
                            updateItemUomDropdown("#unmcde_edit", xdata["retEdit"]["itmcde"], xdata["retEdit"]["unmcde"], true);
                            $("#wholesaleprc_edit").val(xdata["retEdit"]["wholesaleprc"]);
                            var editSalesPriceId = xdata["retEdit"]["salesprice_id"] || defaultSalesPriceId;
                            if(editSalesPriceId === "__RESTRICTED__"){
                                $("#salesprice_id_edit option[value='__RESTRICTED__']").remove();
                                $("#salesprice_id_edit").prepend("<option value='__RESTRICTED__'>Restricted pricing — current unit price retained</option>");
                            }
                            $("#salesprice_id_edit").val(editSalesPriceId);
                            $(".error_msg_edit_modal").html('');

                            $("#salesfile2_recid_hidden").val(xdata["retEdit"]["recid"]);
                            $("#edit_modal_sales").modal("show");
                        }
                        if(xdata["msg"] == "submitEdit"){
                            $("#edit_modal_sales").modal("hide");
                        }

                        $("#insert_modal_sales").modal("hide");

                        $("#tbody_main").html(xdata["html"]);
                        $("#tbody_main_mobile").html(xdata["html_mobile"]);
                        $("#trntot_1").val(xdata["trntot"]);
                }
            })

    
        }
    
        </script>


<?php
    require "includes/main_footer.php";
?>
