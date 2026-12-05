<?php
    //var_dump($_POST);

    session_start();
    require_once("resources/db_init.php") ;
	require_once("resources/connect4.php");
    require_once("resources/lx2.pdodb.php");
    require_once('ezpdfclass/class/class.ezpdf.php');
    require_once __DIR__ . '/resources/func_pdf_logo.php';
    require_once __DIR__ . '/resources/func_pdf_limit.php';
	require_once('resources/func_pdf2tab.php');

    ob_start();

    $xreport_title = "List of items";
		

    if ($_POST['txt_output_type']=='tab')
	{
		$pdf = new tab_ezpdf('Letter','landscape');

	}
	else
	{
		$pdf = new Cezpdf('Letter','landscape');

	}
    pdf_add_logo($pdf);

    $pdf ->selectFont("ezpdfclass/fonts/Helvetica.afm");

		
	$pdf->ezStartPageNumbers(500,15,8,'right','Page {PAGENUM}  of  {TOTALPAGENUM}',1);
    date_default_timezone_set('Asia/Manila');
    $date_printed = date("F j, Y h:i:s A");
	
	$xtop = 580;
    $xleft = 25;
    $xheader_check = false;
    /**header**/
    
    //getting header fields
    $fields_count = 0;
    $fields = '';

        $progname_hidden ='';
        if($_POST['trncde_hidden'] == 'SAL'){
            $progname_hidden = "Sales";
        }
        else if($_POST['trncde_hidden'] == 'SRT'){
            $progname_hidden = "Sales Return";
        }
        else if($_POST['trncde_hidden'] == 'PUR'){
            $progname_hidden = "Purchases";
        }

		$xheader = $pdf->openObject();
        $pdf->saveState();


        if($_POST['txt_output_type'] == 'tab'){
            $pdf->ezPlaceData($xleft, $xtop, '', 10, 'left' );
        }else{
            $pdf->ezPlaceData($xleft, $xtop,"<b>Purchase Order Matching</b>", 15, 'left' );
            $xtop   -= 15;
            $pdf->ezPlaceData($xleft, $xtop,"<b>Pdf Report by: ".$_SESSION['userdesc']."</b>", 9, 'left' );
            $xtop   -= 15;
            $pdf->ezPlaceData($xleft, $xtop, 'Date Printed : '.$date_printed, 10, 'left' );
            $xtop   -= 20;
        }        

        $pdf->restoreState();
		$pdf->closeObject();
		$pdf->addObject($xheader,'all');


        $xfilter = '';
        $xorder = '';

        $xdate_from_filter = "";
        $xdate_to_filter = "";
    
        if(!(isset($_POST['date_from']) && !empty($_POST['date_from']))){
            $xdate_from_filter = "2000-01-01";
        }
    
        if(!(isset($_POST['date_to']) && !empty($_POST['date_to']))){
            $xdate_to_filter = date('Y-m-d');
        }
    
        if($xdate_from_filter == ''){
            $xdate_from_filter = date("Y-m-d", strtotime($_POST['date_from']));
        }
    
        if($xdate_to_filter == ''){
            $xdate_to_filter = date("Y-m-d", strtotime($_POST['date_to']));
        }
    
        $xfilter .= " AND purchasesorderfile1.trndte>='".$xdate_from_filter."' AND purchasesorderfile1.trndte<='".$xdate_to_filter."'";
    
    
        if(isset($_POST['cus_search']) && !empty($_POST['cus_search'])){
            $xfilter .= " AND supplierfile.suppdsc='".$_POST['cus_search']."'";
        }        


        $xheader_first_page = $pdf->openObject();
        $pdf->saveState();

        $xdate_from_display = $xdate_from_filter;
        $xdate_from_display = new DateTime($xdate_from_display);
        $xdate_from_display = $xdate_from_display->format('m/d/Y');

        $xdate_to_display = $xdate_to_filter;
        $xdate_to_display = new DateTime($xdate_to_display);
        $xdate_to_display = $xdate_to_display->format('m/d/Y');

        if($_POST['txt_output_type'] != 'tab'){
            // if((isset($_POST['date_from']) && !empty($_POST['date_from'])) || 
            //    (isset($_POST['date_to']) && !empty($_POST['date_to'])) || 
            //    (isset($_POST['cus_search'])) && !empty($_POST['cus_search'])){
                $pdf->ezPlaceData($xleft,$xtop,"<b>FILTER:</b>",10,'left');
                $xtop-=15; 
                  
                $pdf->ezPlaceData($xleft,$xtop,"<b>Date From:</b>",10,'left');
                $pdf->ezPlaceData($xleft+=60,$xtop,$xdate_from_display,10,'left');
                $pdf->ezPlaceData($xleft+=60,$xtop,"<b>Date To:</b>",10,'left');
                $pdf->ezPlaceData($xleft+=50,$xtop,$xdate_to_display,10,'left');
                $pdf->ezPlaceData($xleft+=60,$xtop,"<b>Supplier:</b>",10,'left');
                $pdf->ezPlaceData($xleft+=55,$xtop,$_POST['cus_search'],10,'left');

                $xtop-=15;

            // }   
        }else{

            echo "Purchase Order Matching\t\n"; // Use \t for column separation and \n for new rows
            echo "Pdf Report by: " . $_SESSION['userdesc'] . "\t\n";
            echo "Date Printed : " . $date_printed . "\t\n";
            echo "\n"; // Blank line for spacing

            // if((isset($_POST['date_from']) && !empty($_POST['date_from'])) || 
            //    (isset($_POST['date_to']) && !empty($_POST['date_to'])) || 
            //    (isset($_POST['cus_search'])) && !empty($_POST['cus_search'])){
                echo "FILTER:\n"; // Use \t for column separation and \n for new rows
                echo "Date From: ".$xdate_from_display."\t";
                echo "Date To: ".$xdate_to_display."\t";
                echo "Supplier: ".$_POST['cus_search']."\t\n";
            // }           
                
            $tab_headers = "PO. Num.\tDate\tSupplier\tItem\tUOM\tOrdered\tReceived\tUndelivered\tMatched Pur. Num";
            echo $tab_headers;
        }     
        

        $xleft = 25;
        $pdf->setLineStyle(.5);
		$pdf->line($xleft, $xtop+12, 770, $xtop+12);
        $pdf->line($xleft, $xtop-12, 770, $xtop-12);

        if($_POST['txt_output_type'] !='tab'){
            $pdf->ezPlaceData($xleft,$xtop,"<b>PO. Num.</b>",9,'left');
            $pdf->ezPlaceData($xleft+=65,$xtop,"<b>Date</b>",9,'left');
            $pdf->ezPlaceData($xleft+=60,$xtop,"<b>Supplier</b>",9,'left');
            $pdf->ezPlaceData($xleft+=65,$xtop,"<b>Item</b>",9,'left');
            $pdf->ezPlaceData($xleft+=95,$xtop,"<b>UOM</b>",9,'left');
            $pdf->ezPlaceData($xleft+=60,$xtop,"<b>Ordered</b>",9,'right');
            $pdf->ezPlaceData($xleft+=55,$xtop,"<b>Received</b>",9,'right');
            $pdf->ezPlaceData($xleft+=60,$xtop,"<b>Undeli-</b>",9,'right');
            $pdf->ezPlaceData($xleft,$xtop-9,"<b>vered</b>",9,'right');
            $pdf->ezPlaceData($xleft+=65,$xtop,"<b>Matched</b>",9,'left');
            $pdf->ezPlaceData($xleft,$xtop-9,"<b>Pur. Num</b>",9,'left');
        }

		$xtop -= 24;

		$pdf->restoreState();
		$pdf->closeObject();
		$pdf->addObject($xheader_first_page,'add');

	/***header**/

    #region DO YOU LOOP HERE

    // Performance optimization: Pre-fetch lookup data to eliminate N+1 queries
    // 1. Get all tranfile2_recids from the main query first
    $select_recids = "SELECT DISTINCT purchasesorderfile2.tranfile2_recid
        FROM purchasesorderfile1 LEFT JOIN purchasesorderfile2 ON
        purchasesorderfile1.docnum = purchasesorderfile2.docnum LEFT JOIN supplierfile ON
        purchasesorderfile1.suppcde = supplierfile.suppcde
        WHERE true ".$xfilter." AND purchasesorderfile2.tranfile2_recid IS NOT NULL";
    $stmt_recids = $link->prepare($select_recids);
    $stmt_recids->execute();
    $tranfile2_recids = array();
    while($row = $stmt_recids->fetch(PDO::FETCH_ASSOC)){
        if(!empty($row['tranfile2_recid'])){
            $tranfile2_recids[] = $row['tranfile2_recid'];
        }
    }

    // 2. Pre-fetch tranfile2 records by recid
    $tranfile2_by_recid = array();
    if(!empty($tranfile2_recids)){
        $placeholders = implode(',', array_fill(0, count($tranfile2_recids), '?'));
        $stmt_tf2 = $link->prepare("SELECT * FROM tranfile2 WHERE recid IN ($placeholders)");
        $stmt_tf2->execute($tranfile2_recids);
        while($row = $stmt_tf2->fetch(PDO::FETCH_ASSOC)){
            $tranfile2_by_recid[$row['recid']] = $row;
        }
    }

    // 3. Pre-fetch purchasesorderfile2 records grouped by tranfile2_recid
    $po2_by_tranfile2_recid = array();
    if(!empty($tranfile2_recids)){
        $placeholders = implode(',', array_fill(0, count($tranfile2_recids), '?'));
        $stmt_po2 = $link->prepare("SELECT * FROM purchasesorderfile2 WHERE tranfile2_recid IN ($placeholders)");
        $stmt_po2->execute($tranfile2_recids);
        while($row = $stmt_po2->fetch(PDO::FETCH_ASSOC)){
            $tf2_recid = $row['tranfile2_recid'];
            if(!isset($po2_by_tranfile2_recid[$tf2_recid])){
                $po2_by_tranfile2_recid[$tf2_recid] = array();
            }
            $po2_by_tranfile2_recid[$tf2_recid][] = $row;
        }
    }

    // 4. Pre-fetch item counts per docnum
    $select_counts = "SELECT purchasesorderfile2.docnum, COUNT(*) as xcount
        FROM purchasesorderfile1 LEFT JOIN purchasesorderfile2 ON
        purchasesorderfile1.docnum = purchasesorderfile2.docnum LEFT JOIN supplierfile ON
        purchasesorderfile1.suppcde = supplierfile.suppcde
        WHERE true ".$xfilter." GROUP BY purchasesorderfile2.docnum";
    $stmt_counts = $link->prepare($select_counts);
    $stmt_counts->execute();
    $docnum_item_counts = array();
    while($row = $stmt_counts->fetch(PDO::FETCH_ASSOC)){
        $docnum_item_counts[$row['docnum']] = (int)$row['xcount'];
    }

    $select_db="SELECT *, purchasesorderfile1.trndte as 'trndte',
                          purchasesorderfile1.docnum as 'docnum',
                          purchasesorderfile2.itmqty as 'itmqty',
                          purchasesorderfile2.recid as 'pornum_recid',
                          purchasesorderfile2.tranfile2_recid as 'tranfile2_recid',
                          supplierfile.suppdsc as 'suppdsc',
                          itemfile.itmdsc as 'itmdsc',
                          itemunitmeasurefile.unmdsc as 'unmdsc'
     FROM purchasesorderfile1 LEFT JOIN purchasesorderfile2 ON
    purchasesorderfile1.docnum = purchasesorderfile2.docnum LEFT JOIN supplierfile ON
    purchasesorderfile1.suppcde = supplierfile.suppcde LEFT JOIN itemfile ON
    purchasesorderfile2.itmcde = itemfile.itmcde LEFT JOIN itemunitmeasurefile ON
    purchasesorderfile2.unmcde = itemunitmeasurefile.unmcde WHERE true ".$xfilter." ORDER BY purchasesorderfile2.docnum";
    $stmt_main	= $link->prepare($select_db);
    $stmt_main->execute();
    pdf_export_check($stmt_main->rowCount());
    $xmain_count = 1;
    $previous_docnum = '';
    $xarr_checker = array();
    while($rs_main = $stmt_main->fetch()){   
        
        if($previous_docnum !== $rs_main["docnum"]){
            $xmain_count = 1;
        }

        $xleft = 25;

        if(isset($rs_main["trndte"]) && !empty($rs_main["trndte"])){
            $rs_main["trndte"] = date("m-d-Y",strtotime($rs_main["trndte"]));
            $rs_main["trndte"] = str_replace('-','/',$rs_main["trndte"]);
        }

        // Use pre-fetched tranfile2 data instead of querying
        $rs_main2 = isset($tranfile2_by_recid[$rs_main['tranfile2_recid']])
            ? $tranfile2_by_recid[$rs_main['tranfile2_recid']]
            : null;

        if(!empty($rs_main2)){

            $matched_ponum = $rs_main2['docnum'];

            if(isset($xarr_checker[$matched_ponum]['value'])){
                $received = $xarr_checker[$matched_ponum]['value'];
            }else{
                $received = $rs_main2['itmqty'];
                $xarr_checker[$matched_ponum]['xcounter'] = 0;
            }

            $balance = $rs_main["itmqty"] - $received;

            // Use pre-fetched purchasesorderfile2 data instead of querying
            $rs_main_totcheck = isset($po2_by_tranfile2_recid[$rs_main2['recid']])
                ? $po2_by_tranfile2_recid[$rs_main2['recid']]
                : array();

            if(count($rs_main_totcheck) > 1){
                
                if($balance < 0){

                    if(isset($xarr_checker[$matched_ponum])){

                        $xarr_checker[$matched_ponum]['xcounter'] += 1;
                        $xarr_checker[$matched_ponum]['value'] = ($rs_main["itmqty"] - $received) * -1;


                        if(count($rs_main_totcheck) == $xarr_checker[$matched_ponum]['xcounter']){
                            // $received = $rs_main["itmqty"];
                            $balance = $rs_main["itmqty"] - $received;

                        }else{
                            $balance = 0;
                            $received = $rs_main["itmqty"];
                        }

                        $xarr_checker[$matched_ponum]['recid'] = $rs_main2['recid'];

                    }else{

                        $xarr_checker[$matched_ponum]['xcounter'] += 1;

                        $balance = 0;
                        $received = $rs_main['itmqty'];
                        $xarr_checker[$matched_ponum]['value'] = ($rs_main["itmqty"] - $rs_main2['itmqty']) * -1;
                        $xarr_checker[$matched_ponum]['recid'] = $rs_main2['recid'];

                    }


                }else{

                    if(isset($xarr_checker[$matched_ponum])){
                        $xarr_checker[$matched_ponum]['xcounter'] += 1;
                        //$received = $xarr_checker[$matched_ponum]['value'];
                        $balance = $rs_main["itmqty"] - $received;
                    }else{

                        $xarr_checker[$matched_ponum]['xcounter'] += 1;
                        $received = $rs_main2['itmqty'];
                        $matched_ponum = $rs_main2['docnum']; 
                        $balance = $rs_main["itmqty"] - $received;

                        $xarr_checker[$matched_ponum]['value'] = '';
                    }
                }
            }else{

                $xarr_checker[$matched_ponum]['xcounter'] += 1;
                $received = $rs_main2['itmqty'];
                $matched_ponum = $rs_main2['docnum']; 
                $balance = $rs_main["itmqty"] - $rs_main2['itmqty'];
            }

        }else{
            $received = '';
            $matched_ponum = '';
            $balance = $rs_main["itmqty"];
        }



        // Use pre-fetched item count instead of querying
        $xcount = isset($docnum_item_counts[$rs_main['docnum']])
            ? $docnum_item_counts[$rs_main['docnum']]
            : 0;

        $docnum = $rs_main["docnum"];
        $trndte = $rs_main["trndte"];
        $suppdsc = $rs_main["suppdsc"];
        if($xmain_count <= $xcount && $xmain_count != 1){
            $docnum = '';
            $trndte = '';
            $suppdsc =  '';
        }



        $pdf->ezPlaceData($xleft,$xtop,$docnum,9,"left");
        $pdf->ezPlaceData($xleft+=65,$xtop,$trndte,9,"left");
        $xleft+=60; // Move to Supplier position (130)

        $uom_value = isset($rs_main["unmdsc"]) ? $rs_main["unmdsc"] : '';

        if($_POST['txt_output_type'] == 'tab'){

            $pdf->ezPlaceData($xleft,$xtop,xls_safe_text($suppdsc),9,"left");
            $pdf->ezPlaceData($xleft+=65,$xtop,xls_safe_text($rs_main["itmdsc"]),9,"left");
            $pdf->ezPlaceData($xleft+=95,$xtop,xls_safe_text($uom_value),9,"left");
            $xleft = 130; // Reset to after Supplier position
            $xcount_total_itmheight = 0;
        }else{

            $fontSize = 9;

            // Supplier text wrapping - max width 58 to leave gap before Item column
            $supplierMaxWidth = 58;
            $supplierLines = breakTextIntoLines($pdf, $suppdsc, $supplierMaxWidth, $fontSize);
            $supplierLineCount = count($supplierLines);
            $supplierHeight = ($supplierLineCount > 1) ? 12 * ($supplierLineCount - 1) : 0;

            // Render Supplier lines
            $supplierYPos = $xtop;
            foreach ($supplierLines as $supplierLine) {
                $pdf->addText($xleft, $supplierYPos, $fontSize, $supplierLine);
                $supplierYPos -= 12;
            }

            // Item text wrapping - max width 85
            $itemMaxWidth = 85;
            $itemLines = breakTextIntoLines($pdf, $rs_main["itmdsc"], $itemMaxWidth, $fontSize);

            $xcounter_item_newline = 0;
            $xchecker = false;
            $xcount_total_itmheight = 0;
            foreach ($itemLines as $line) {

                if($xcounter_item_newline != 0){
                    $xtop -= 12; // Adjust for line spacing
                    $xchecker = true;
                }

                $pdf->addText($xleft+68, $xtop, $fontSize, $line); // Item at position 198 (130+68) - increased gap
                $xcounter_item_newline++;
            }

            if($xchecker == true){
                $xcount_total_itmheight = 12 * ($xcounter_item_newline - 1);
            }

            // If Supplier has more lines than Item, adjust xtop accordingly
            if($supplierHeight > $xcount_total_itmheight){
                $xtop -= ($supplierHeight - $xcount_total_itmheight);
                $xcount_total_itmheight = $supplierHeight;
            }

            // Add UOM data
            $pdf->addText($xleft+163, $xtop+$xcount_total_itmheight, $fontSize, $uom_value); // UOM at position 293 (130+163)
        }

        $pdf->ezPlaceData($xleft+=220,$xtop+$xcount_total_itmheight,$rs_main["itmqty"],9,"right");
        $pdf->ezPlaceData($xleft+=55,$xtop+$xcount_total_itmheight,$received,9,"right");
        $pdf->ezPlaceData($xleft+=60,$xtop+$xcount_total_itmheight,$balance,9,"right");
        $pdf->ezPlaceData($xleft+=65,$xtop+$xcount_total_itmheight,$matched_ponum,9,"left");
        if($xmain_count == $xcount){
            $pdf->line(25, $xtop-10, 770, $xtop-10);
            $xtop -= 5;
        }
        $xtop -= 15;


        

        if($xtop <= 60)
        {
    
            $pdf->ezNewPage();
            $xtop = 530;

            if($_POST['txt_output_type'] !='tab' && $xheader_check == false){

                $xheader = $pdf->openObject();
                $pdf->saveState();
    
                $xleft = 25;
                $pdf->setLineStyle(.5);
                $pdf->line($xleft, $xtop+12, 770, $xtop+12);
                $pdf->line($xleft, $xtop-12, 770, $xtop-12);

                $pdf->ezPlaceData($xleft,$xtop,"<b>PO. Num.</b>",9,'left');
                $pdf->ezPlaceData($xleft+=65,$xtop,"<b>Date</b>",9,'left');
                $pdf->ezPlaceData($xleft+=60,$xtop,"<b>Supplier</b>",9,'left');
                $pdf->ezPlaceData($xleft+=65,$xtop,"<b>Item</b>",9,'left');
                $pdf->ezPlaceData($xleft+=95,$xtop,"<b>UOM</b>",9,'left');
                $pdf->ezPlaceData($xleft+=60,$xtop,"<b>Ordered</b>",9,'right');
                $pdf->ezPlaceData($xleft+=55,$xtop,"<b>Received</b>",9,'right');
                $pdf->ezPlaceData($xleft+=60,$xtop,"<b>Undeli-</b>",9,'right');
                $pdf->ezPlaceData($xleft,$xtop-9,"<b>vered</b>",9,'right');
                $pdf->ezPlaceData($xleft+=65,$xtop,"<b>Matched</b>",9,'left');
                $pdf->ezPlaceData($xleft,$xtop-9,"<b>Pur. Num</b>",9,'left');

                $xleft = 25;

                $pdf->restoreState();
                $pdf->closeObject();
                $pdf->addObject($xheader,'all'); 

                $xheader_check = true;
            }

            $xtop -= 24;
        }

        $xmain_count++;

        $previous_docnum = $rs_main["docnum"];
        
    }

       
    // $pdf->line(25, $xtop-10, 770, $xtop-10); 
    // $pdf->ezPlaceData(700,$xtop-18,"<b>Grand total:</b>",9 ,'right');
    // $pdf->ezPlaceData(765,$xtop-18,"<b>".number_format($grand_total,2)."</b>",9 ,'right');

   
    // $pdf->line(25, $xtop-10, 770, $xtop-10); 
	$pdf->addText(30,15,8,"Date Printed : ".date("F j, Y, g:i A"),$angle=0,$wordspaceadjust=1);
	$pdf->ezStream();
    ob_end_flush();

    function trim_str($string,$max_wid,$fsize)
    {   
        global $pdf;
        if(  get_class($pdf) == 'tab_ezpdf')
        {
            return $string;
        }
        $xarr_str = str_split($string);
        $max_wid -= 5;
        $xxstr = "";
        $xcut = false;
        foreach ($xarr_str as $value) {
            $xstr_wid = $pdf->getTextWidth($fsize,$xxstr.$value);
            if($xstr_wid > $max_wid)
            {   
                $xcut = true;
                break;
            }
            $xxstr = $xxstr.$value;
        }
        if($xcut)
        {   
            $xxstr = $xxstr.'...';
        }
        return $xxstr;
    }

    //returns dynamic width
    function dynamic_width($xstr_chk, $xleft , $spaces ,$xalign_chk){

        if($xalign_chk == "right"){
            $str_count = strlen($xstr_chk);
            $xleft_new = $xleft + ($str_count * 4.2) - ($spaces * 4.2);
            return $xleft_new+5;
        }else if($xalign_chk == "left"){

            $xleft_new = $xleft + ($spaces * 4.2);
            return $xleft_new;
        }

        else if($xalign_chk == "cus_left"){
            $str_count = strlen($xstr_chk);
            $xleft_new = $xleft + ($str_count * 4.2) + ($spaces * 4.2);
            return $xleft_new;
        }
        


    }


    // Function to break text into lines based on width
    function breakTextIntoLines($pdf, $text, $maxLineWidth, $fontSize) {
        $lines = [];
        $words = explode(' ', $text);
        $currentLine = '';

        foreach ($words as $word) {
            $testLine = $currentLine === '' ? $word : $currentLine . ' ' . $word;
            $lineWidth = $pdf->getTextWidth($fontSize, $testLine);

            if ($lineWidth <= $maxLineWidth) {
                $currentLine = $testLine; // Add the word to the current line
            } else {
                $lines[] = $currentLine; // Save the current line
                $currentLine = $word;    // Start a new line with the word
            }
        }

        // Add the last line
        if (!empty($currentLine)) {
            $lines[] = $currentLine;
        }

        return $lines;
    }

    // XLS-safe text encoding: sanitizes text for tab-separated XLS output
    function xls_safe_text($string)
    {
        global $pdf;

        $string = (string)$string;
        if(get_class($pdf) != 'tab_ezpdf'){
            return $string;
        }

        if(function_exists('mb_check_encoding') && !mb_check_encoding($string, 'UTF-8')){
            $string = mb_convert_encoding($string, 'UTF-8', 'UTF-8, Windows-1252, ISO-8859-1');
        }

        if(function_exists('iconv')){
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $string);
            if($converted !== false && $converted !== ''){
                $string = $converted;
            } else {
                $string = preg_replace('/[^\x20-\x7E]/', '', $string);
            }
        } else {
            $string = preg_replace('/[^\x20-\x7E]/', '', $string);
        }

        $string = str_replace(array("\t", "\r", "\n", "\0"), ' ', $string);
        $string = preg_replace('/[\x00-\x1F\x7F]/', ' ', $string);
        $string = preg_replace('/\s{2,}/', ' ', $string);

        return trim($string);
    }


?>