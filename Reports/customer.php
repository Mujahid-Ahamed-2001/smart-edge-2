<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

$cid = filter_input(INPUT_GET, 'cid');
$layout = !isset($_GET['layout']) ? 1 : (int) filter_input(INPUT_GET, 'layout');
$today_date = date("l, d F y ");

include '../connect.php';
include '../ticket/functions/get-calculation.php';

$get_calculation_details = get_calculation($conn, $cid);

$main_prices = $get_calculation_details['main_prices'];
$deposit = $get_calculation_details['deposit'];
$total_fitting_charge = $get_calculation_details['total_fitting_charge'];
$calc_acc_price = $get_calculation_details['calc_acc_price'];
$calc_fit_cha_price = $get_calculation_details['calc_fit_cha_price'];
$calc_per_met_price = $get_calculation_details['calc_per_met_price'];
$total_1 = $get_calculation_details['total_1'];
$extras = $get_calculation_details['extras'];
$extras_amount = $get_calculation_details['extras_amount'];
$sub_total = $get_calculation_details['sub_total'];
$tax = $get_calculation_details['tax'];
//$tax_name = $get_calculation_details['tax_name'];
$total_2 = $get_calculation_details['total_2'];
$discount_1 = $get_calculation_details['discount_1'];
$discount_1_val = $get_calculation_details['discount_1_val'];
$discount_2 = $get_calculation_details['discount_2'];
$grand_total = $get_calculation_details['grand_total'];
$balance = $get_calculation_details['balance'];
$calculations = $get_calculation_details['calculations'];
$records = $get_calculation_details['records'];

include './../cPanel/connect.php';

include_once __DIR__ . '/functions.php'; // get_sub_option_text();

include_once __DIR__ . '/../ticket/functions/business-details.php'; // business_details();

$business_details = business_details();

$business_address_1 = $business_details['address_1'];
$business_address_2 = $business_details['address_2'];
$business_suburb = $business_details['suburb'];
$business_postcode = $business_details['postcode'];
$business_country = $business_details['country'];
$business_email = $business_details['email'];
$business_web = $business_details['web'];
$business_phone = $business_details['phone'];
$business_mobile = $business_details['mobile'];
$business_fax = $business_details['fax'];
$business_abn = $business_details['abn'];
$bank_account_name = $business_details['bank_account_name'];
$bank_account_no = $business_details['bank_account_no'];
$bsb_no = $business_details['bsb_no'];
$tax_name = $business_details['tax_name'];
$tax_percentage = $business_details['tax_percentage'];
$currency_sign = $business_details['currency_sign'];

$queryt_2 = "SELECT q_name_1, q_name_2, q_address_1, q_address_2, q_suburb, q_postcode, q_email, q_phone, q_mobile, q_fax, c_ref, c_hdfu, DATE_FORMAT(created_date,'%d/%m/%Y'), user_id, customer_id FROM quotes WHERE quote_no = ?";

$stmtt_2 = $mysqli->prepare($queryt_2);
$stmtt_2->bind_param('s', $cid);
$stmtt_2->execute();
$stmtt_2->bind_result($q_name_1, $q_name_2, $q_address_1, $q_address_2, $q_suburb, $q_postcode, $q_email, $q_phone, $q_mobile, $q_fax, $c_ref, $c_hdfu, $q_created_date, $user_id, $customer_id);
$stmtt_2->fetch();
$stmtt_2->close();

$quote_address = $q_address_1 . ' ' . $q_address_2;

$query_3 = "SELECT c_contact_name, c_name_1, c_name_2, c_address_1, c_address_2, c_suburb, c_postcode, c_email, c_phone, c_mobile, c_discount FROM customers WHERE id = ?";

$stmt_3 = $mysqli->prepare($query_3);
$stmt_3->bind_param('i', $customer_id);
$stmt_3->execute();
$stmt_3->bind_result($c_contact_name, $c_name_1, $c_name_2, $c_address_1, $c_address_2, $c_suburb, $c_postcode, $c_email, $c_phone, $c_mobile, $c_discount);
$stmt_3->fetch();
$stmt_3->close();

$customer_address = $c_address_1 . ' ' . $c_address_2;


$query_4 = "SELECT job_no FROM jobs WHERE quote_no = ?";

$stmt_4 = $mysqli->prepare($query_4);
$stmt_4->bind_param('s', $cid);
$stmt_4->execute();
$stmt_4->bind_result($job_no);
$stmt_4->fetch();
$stmt_4->close();

$query_5 = "SELECT staff_id, DATE_FORMAT(assign_date,'%d/%m/%Y') FROM quote_assign WHERE quote_no = ?";

$stmt_5 = $mysqli->prepare($query_5);
$stmt_5->bind_param('s', $cid);
$stmt_5->execute();
$stmt_5->bind_result($assinged_staff_id, $assign_date);
$stmt_5->fetch();
$stmt_5->close();

$query_6 = "SELECT instruction FROM quote_istaller_instructions WHERE cid = ?";

$stmt_6 = $mysqli->prepare($query_6);
$stmt_6->bind_param('s', $cid);
$stmt_6->execute();
$stmt_6->bind_result($instruction);
$stmt_6->fetch();
$stmt_6->close();

$query_9 = "INSERT INTO quotation_print (cid, prints) VALUES (?, 1) ON DUPLICATE KEY UPDATE prints = prints+1";

$stmt_9 = $mysqli->prepare($query_9);
$stmt_9->bind_param('s', $cid);
$stmt_9->execute();
$stmt_9->close();

$deposit_details = '<table border="0" cellspacing="0" cellpadding="5"><tr><td style="width: 190; font-weight: bold;">DEPOSIT HISTORY</td></tr></table>';

$query_10 = "SELECT description, amount, DATE_FORMAT(date_time, '%d/%m/%Y') AS date FROM deposit_details WHERE cid = ?";

$stmt_10 = $mysqli->prepare($query_10);
$stmt_10->bind_param('s', $cid);
$stmt_10->execute();
$stmt_10->bind_result($deposit_detail_description, $deposit_detail_amount, $deposit_detail_date);
while ($stmt_10->fetch()) {
    $deposit_details .= '<table border="0" cellspacing="0" cellpadding="5"><tr><td style="width: 140; border-top: 1px solid #000000; text-align: left;">' . $deposit_detail_description . '<br>' . $deposit_detail_date . '</td><td style="width: 50; border-top: 1px solid #000000; text-align: right; line-height: 22px;">' . number_format($deposit_detail_amount, 2) . '</td></tr></table>';
}
$stmt_10->close();

$payment_credit_card_text = '';
$deposit_payment_button = '';
$balance_payment_button = '';

$query_11 = "DESCRIBE stripe_payment_profile"; // Check stripe_payment_profile exist or not

$stmt_11 = $mysqli->prepare($query_11);

if ($stmt_11->execute()) {

    $stmt_11->close();

    $query_11_1 = "SELECT stripe_account_id, stripe_account_country, status FROM stripe_payment_profile WHERE 1";

    $stmt_11_1 = $mysqli->prepare($query_11_1);
    $stmt_11_1->execute();
    $stmt_11_1->bind_result($stripe_account_id, $stripe_account_country, $payment_status);
    $stmt_11_1->store_result();
    $stmt_11_1->fetch();

    if ($stmt_11_1->num_rows === 1 && !empty($stripe_account_id) && !empty($stripe_account_country) && $payment_status === 1) {

        $payment_credit_card_text = '<strong>We charge the below percentage to accept a credit or debit card payment.<br>1.9% for domestic cards / 2.75% for all other cards.</strong><br><img src="https://www.blinq.com.au/payment/img/card-logos.png" width="140">';

        // Getting clients account folder
        $path = __FILE__;
        $path_var = explode('/', $path);
        $account = $path_var[6];

        if ($deposit !== '0') {
            $deposit_payment_button = '<a href="https://www.blinq.com.au/payment/' . $account . '/' . $cid . '/' . $stripe_account_id . '/' . $stripe_account_country . '/deposit/' . $deposit * 100 . '/"><img src="/var/www/vhosts/blinq.com.au/clients.blinq.com.au/images/stripe-pay-button.png"></a>';
        }
        if ($balance !== '0') {
            $balance_payment_button = '<a href="https://www.blinq.com.au/payment/' . $account . '/' . $cid . '/' . $stripe_account_id . '/' . $stripe_account_country . '/balance/' . $balance * 100 . '/"><img src="/var/www/vhosts/blinq.com.au/clients.blinq.com.au/images/stripe-pay-button.png"></a>';
        }
    }

    $stmt_11_1->close();
} else {
    $stmt_11->close();
}

$signature_file = __DIR__ . '/../signatures/' . $cid . '.png';
if (file_exists($signature_file)) {
    $signature = '<img src="' . $signature_file . '" style="height: 75px; width: auto;">';
} else {
    $path = __FILE__;
    $path_var = explode('/', $path);
    $account = $path_var[6];
    $signature = '<a href="https://clients.blinq.com.au/' . $account . '/signature.php?cid=' . $cid . '&user_id=' . $user_id . '&ref=pdf"><img src="/var/www/vhosts/blinq.com.au/clients.blinq.com.au/images/click-to-sign-btn.png" style="height:50px;"></a>';
}

$mysqli->close();


include('/var/www/vhosts/blinq.com.au/control.blinq.com.au/scripts/connect.php');

$query_1xx = "SELECT first_name, last_name FROM blinq_users WHERE id = ?";

$stmt_1xx = $mysqli->prepare($query_1xx);
$stmt_1xx->bind_param('i', $assinged_staff_id);
$stmt_1xx->execute();
$stmt_1xx->bind_result($user_first_name_x, $user_last_name_x);
$stmt_1xx->fetch();
$stmt_1xx->close();
$mysqli->close();

$assinged_staff_name = $user_first_name_x . ' ' . $user_last_name_x;


require_once('/var/www/vhosts/blinq.com.au/tcpdf/tcpdf.php');

// Extend the TCPDF class to create custom Header and Footer
class MYPDF extends TCPDF
{

    //Page header
    public function Header()
    {

        global $cid;
        global $assinged_staff_name;

        global $business_address_1;
        global $business_address_2;
        global $business_suburb;
        global $business_postcode;
        global $business_email;
        global $business_web;
        global $business_phone;


        $html = '<table border="0" cellspacing="6" cellpadding="0" style="font-size: 0.9em; color: #666; line-height: 10px;">'
            . '<tr>'
            . '<td style="width: 160px;">'
            . '<div>'
            . '<img src="../profile/logo.jpg" style="height: 48px; width: auto;">'
            . '</div>'
            . '</td>'
            . '<td style="border: 1px solid #000000; background-color: #F2F2F2; text-align: center; width: 280px;">'
            . '<div>'
            . '<div style="font-weight: bold;">' . $business_phone . '</div>'
            . '<div>' . $business_address_1 . ' ' . $business_address_2 . ' ' . $business_postcode . ' ' . $business_suburb . '</div>'
            . '</div>'
            . '</td>'
            . '<td style="border: 1px solid #000000; background-color: #F2F2F2; text-align: center; width: 240px;">'
            . '<div>'
            . '<div style="font-weight: bold;">' . $business_web . '</div>'
            . '<div>' . $business_email . '</div>'
            . '</div>'
            . '</td>'
            . '<td style="border: 1px solid #000000; text-align: center; width: 150px;">'
            . '<div>'
            . '<div style="font-weight: bold;">Salesperson</div>'
            . '<div>' . $assinged_staff_name . '</div>'
            . '</div>'
            . '</td>'
            . '<td style="border: 1px solid #000000; text-align: center; width: 151px;">'
            . '<div>'
            . '<div style="font-weight: bold;">Quotation No</div>'
            . '<div>' . $cid . '</div>'
            . '</div>'
            . '</td>'
            . '</tr>'
            . '</table>';
        $this->writeHTMLCell($w = 0, $h = 10, $x = '', $y = '', $html, $border = 0, $ln = 1, $fill = 0, $reseth = true, $align = 'M', $autopadding = FALSE);
    }

    // Page footer
    public function Footer()
    {

        //$this->cropMark(6, 6, 5, 5, 'TL');
        //$this->cropMark(291, 6, 5, 5, 'TR');
        //$this->cropMark(6, 204, 5, 5, 'BL');
        //$this->cropMark(291, 204, 5, 5, 'BR');
        // Position at 15 mm from bottom
        $this->SetY(-15);
        // Set font
        $this->SetFont('helvetica', 'I', 8);
        // Page number
        $this->Cell(0, 10, 'Page ' . $this->getAliasNumPage() . '/' . $this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

// create new PDF document
$pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// set document information
$pdf->SetCreator(PDF_CREATOR);
$pdf->SetAuthor('');
$pdf->SetTitle('Customer Copy - ' . $cid);
$pdf->SetSubject('');
$pdf->SetKeywords('');

// set default header data
$pdf->SetHeaderData(PDF_HEADER_LOGO, PDF_HEADER_LOGO_WIDTH, PDF_HEADER_TITLE, PDF_HEADER_STRING, array(0, 64, 255), array(0, 64, 128));
$pdf->setFooterData(array(0, 64, 0), array(0, 64, 128));

// set header and footer fonts
$pdf->setHeaderFont(array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// set margins
//$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
//$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
//$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);
// By THAS
$pdf->SetMargins(5, 25, 5);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(5);

$pdf->SetPrintHeader(TRUE);
$pdf->SetPrintFooter(TRUE);

// set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_FOOTER);

// set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// set some language-dependent strings (optional)
if (@file_exists(dirname(__FILE__) . '/lang/eng.php')) {
    require_once(dirname(__FILE__) . '/lang/eng.php');
    $pdf->setLanguageArray($l);
}

// ---------------------------------------------------------
// set font
$pdf->SetFont('helvetica', '', 10);

// add a page
$pdf->AddPage('L', 'A4');

include_once __DIR__ . '/../ticket/functions/get-staff.php';
$staff = get_staff($user_id);
$user_account_type = $staff['account_type'];

if ($user_account_type === '1' || substr($user_account_type, 0, 2) === '22') { //If Pro Account

    $html = '<table border="0" cellspacing="6" cellpadding="0">'
        . '<tr>'
        . '<td>'
        . '<table cellspacing="0" cellpadding="3">'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 100px; text-align: center; line-height: 12px;"><strong>Date:</strong><br>' . $q_created_date . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 100px; text-align: center; line-height: 12px;"><strong>Appointment:</strong><br>' . $assign_date . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 150px; text-align: center; line-height: 12px;"><strong>Lead Source:</strong><br>' . $c_hdfu . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Office Use:</td>'
        . '<td style="font-size: 1.3em; border: 1px solid #000000; width: 305px; text-align: center; line-height: 22px;"><strong>CUSTOMER COPY</strong></td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;"><strong>Customer Details:</strong> ' . $c_contact_name . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;"><strong>Location Details:</strong> ' . $q_name_1 . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 305px; text-align: left;" rowspan="6"><strong>Records:</strong><br><br>' . nl2br($records) . '</td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Name: ' . $c_name_1 . ' ' . $c_name_2 . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Name: ' . $q_name_2 . '</td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Address: ' . $customer_address . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Address: ' . $quote_address . '</td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 175px; text-align: left;">Suburb: ' . $c_suburb . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 175px; text-align: left;">Postcode: ' . $c_postcode . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 175px; text-align: left;">Suburb: ' . $q_suburb . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 175px; text-align: left;">Postcode: ' . $q_postcode . '</td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Email: ' . $c_email . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Email: ' . $q_email . '</td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 116.66px; text-align: left;">Phone: ' . $c_phone . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 116.66px; text-align: left;">Mobile: ' . $c_mobile . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 116.66px; text-align: left;">Fax: </td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 116.66px; text-align: left;">Phone: ' . $q_phone . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 116.66px; text-align: left;">Mobile: ' . $q_mobile . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 116.66px; text-align: left;">Fax:</td>'
        . '</tr>'
        . '</table>'
        . '</td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em;">';
} else {

    $html = '<table border="0" cellspacing="6" cellpadding="0">'
        . '<tr>'
        . '<td>'
        . '<table cellspacing="0" cellpadding="3">'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 100px; text-align: center; line-height: 12px;"><strong>Date:</strong><br>' . $q_created_date . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 100px; text-align: center; line-height: 12px;"><strong>Appointment:</strong><br>' . $assign_date . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 150px; text-align: center; line-height: 12px;"><strong>Lead Source:</strong><br>' . $c_hdfu . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Office Use:</td>'
        . '<td style="font-size: 1.3em; border: 1px solid #000000; width: 305px; text-align: center; line-height: 22px;"><strong>CUSTOMER COPY</strong></td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 700px; text-align: left;"><strong>Location Details:</strong> ' . $q_name_1 . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 305px; text-align: left;" rowspan="6"><strong>Records:</strong><br><br>' . nl2br($records) . '</td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 700px; text-align: left;">Name: ' . $q_name_2 . '</td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 700px; text-align: left;">Address: ' . $quote_address . '</td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Suburb: ' . $q_suburb . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Postcode: ' . $q_postcode . '</td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 700px; text-align: left;">Email: ' . $q_email . '</td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 233.333333px; text-align: left;">Phone: ' . $q_phone . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 233.333333px; text-align: left;">Mobile: ' . $q_mobile . '</td>'
        . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 233.333333px; text-align: left;">Fax:</td>'
        . '</tr>'
        . '</table>'
        . '</td>'
        . '</tr>'
        . '<tr>'
        . '<td style="font-size: 0.8em;">';
}

// $html = '<table border="0" cellspacing="6" cellpadding="0">'
//     . '<tr>'
//     . '<td>'
//     . '<table cellspacing="0" cellpadding="3">'
//     . '<tr>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 100px; text-align: center; line-height: 12px;"><strong>Date:</strong><br>' . $q_created_date . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 100px; text-align: center; line-height: 12px;"><strong>Appointment:</strong><br>' . $assign_date . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 150px; text-align: center; line-height: 12px;"><strong>Lead Source:</strong><br>' . $c_hdfu . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Office Use:</td>'
//     . '<td style="font-size: 1.3em; border: 1px solid #000000; width: 305px; text-align: center; line-height: 22px;"><strong>CUSTOMER COPY</strong></td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;"><strong>Customer Details:</strong> ' . $c_contact_name . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;"><strong>Location Details:</strong> ' . $q_name_1 . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 305px; text-align: left;" rowspan="6"><strong>Records:</strong><br><br>' . nl2br($records) . '</td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Name: ' . $c_name_1 . ' ' . $c_name_2 . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Name: ' . $q_name_2 . '</td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Address: ' . $customer_address . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Address: ' . $quote_address . '</td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 175px; text-align: left;">Suburb: ' . $c_suburb . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 175px; text-align: left;">Postcode: ' . $c_postcode . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 175px; text-align: left;">Suburb: ' . $q_suburb . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 175px; text-align: left;">Postcode: ' . $q_postcode . '</td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Email: ' . $c_email . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 350px; text-align: left;">Email: ' . $q_email . '</td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 116.66px; text-align: left;">Phone: ' . $c_phone . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 116.66px; text-align: left;">Mobile: ' . $c_mobile . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 116.66px; text-align: left;">Fax: </td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 116.66px; text-align: left;">Phone: ' . $q_phone . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 116.66px; text-align: left;">Mobile: ' . $q_mobile . '</td>'
//     . '<td style="font-size: 0.8em; border: 1px solid #000000; width: 116.66px; text-align: left;">Fax: ' . $q_fax . '</td>'
//     . '</tr>'
//     . '</table>'
//     . '</td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="font-size: 0.8em;">';

$print_file = $layout == 2 ? 'print-customer-copy-2.php' : 'print-customer-copy.php';

foreach ($calculations as $calculation) {
    foreach ($calculation as $calculation_x) {
        include_once '../' . $calculation_x . '/' . $print_file;
        $html .= ${str_replace('-', '_', $calculation_x) . "_quote_tables"};
    }
}

$html .= '</td>'
    . '</tr>'
    . '</table>';

$rowspan = 6;
$ex_tr = '';

if (!empty($calc_acc_price)) {

    $ex_tr .= '<tr>'
        . '<td style="border: 1px solid #000000; width: 115px;"><strong>ACCESSORIES</strong></td>'
        . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($calc_acc_price, 2) . '</td>'
        . '</tr>';

    $rowspan++;
}

if (!empty($calc_per_met_price)) {

    $ex_tr .= '<tr>'
        . '<td style="border: 1px solid #000000; width: 115px;"><strong>PER METERS</strong></td>'
        . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($calc_per_met_price, 2) . '</td>'
        . '</tr>';

    $rowspan++;
}

if (!empty($calc_fit_cha_price) || !empty($total_fitting_charge)) {

    $ex_tr .= '<tr>'
        . '<td style="border: 1px solid #000000; width: 115px;"><strong>FITTING CHARGE</strong></td>'
        . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($calc_fit_cha_price + $total_fitting_charge, 2) . '</td>'
        . '</tr>';

    $rowspan++;
}

if (!empty($ex_tr)) {

    $ex_tr .= '<tr>'
        . '<td style="border: 1px solid #000000; width: 115px;"><strong>SUB TOTAL</strong></td>'
        . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($total_1, 2) . '</td>'
        . '</tr>';

    $rowspan++;
}

$ex_tr_2 = '';

if (!empty($discount_1_val)) {

    $ex_tr_2 .= '<tr>'
        . '<td style="border: 1px solid #000000; width: 115px;"><strong>DISCOUNT (' . $discount_1 . '%)</strong></td>'
        . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($discount_1_val, 2) . '</td>'
        . '</tr>';

    $rowspan++;
}

if (!empty($discount_2)) {

    $ex_tr_2 .= '<tr>'
        . '<td style="border: 1px solid #000000; width: 115px;"><strong>DISCOUNT ( ' . $currency_sign . ' )</strong></td>'
        . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($discount_2, 2) . '</td>'
        . '</tr>';

    $rowspan++;
}

$bottom_rowspan = 0;

$deposit_tr = '<td style="border: 1px solid #000000; width: 115px; font-size: 18px;"><br><br><strong>BALANCE</strong></td>'
    . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px; font-size: 18px;"><br><br><strong>' . number_format(round($balance, 2), 2) . '</strong></td>';

$balance_tr = '';

if (!empty($deposit)) {

    $bottom_rowspan = 'rowspan="2"';

    $deposit_tr = '<td style="border: 1px solid #000000; width: 115px;"><strong>DEPOSIT</strong></td>'
        . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($deposit, 2) . '</td>';

    $balance_tr = '<tr>'
        . '<td style="border: 1px solid #000000; width: 115px; font-size: 18px;"><br><br><strong>BALANCE</strong></td>'
        . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px; font-size: 18px;"><br><br><strong>' . number_format(round($balance, 2), 2) . '</strong></td>'
        . '</tr>';
}

$html .= '<table cellspacing="6" cellpadding="0" style="font-size: 0.8em;" nobr="true">'
    . '<tr>'
    . '<td>'
    . '<table cellpadding="5" style="border: 1px solid #000000;">'
    . '<tr>'
    . '<td style="border: 1px solid #000000; width: 500px; text-align: left;" rowspan="' . $rowspan . '"><strong>Instructions:</strong><br><br>' . nl2br($instruction) . '</td>'
    . '<td style="border: 1px solid #000000; width: 200px; text-align: center; font-size: 0.9em;" rowspan="' . $rowspan . '">' . $payment_credit_card_text . '<br>' . $deposit_details . '</td>'
    . '<td style="border-right: 1px solid #000000; text-align: center; width: 305px;"><strong>Direct Deposit Bank Details (EFT)</strong></td>'
    . '</tr>'
    . '<tr>'
    . '<td style="border-right: 1px solid #000000; text-align: center; width: 305px;" colspan="2">' . $bank_account_name . '<br>' . $bank_account_no . '<br>' . $bsb_no . '</td>'
    . '</tr>'
    . '<tr>'
    . '<td style="border: 1px solid #000000; text-align: center; background-color: #F2F2F2; width: 305px;"><strong>Quote No. Required with electronic deposits</strong></td>'
    . '</tr>'
    . '<tr>'
    . '<td style="border: 1px solid #000000; width: 115px;"><strong>TOTAL PRICE</strong></td>'
    . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($main_prices, 2) . '</td>'
    . '</tr>'
    . $ex_tr
    // . '<tr>'
    // . '<td style="border: 1px solid #000000; width: 115px;"><strong>MARKUP ( ' . $extras . '% )</strong></td>'
    // . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($extras_amount, 2) . '</td>'
    // . '</tr>'
    // . '<tr>'
    // . '<td style="border: 1px solid #000000; width: 115px;"><strong>TOTAL + MARKUP</strong></td>'
    // . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($sub_total, 2) . '</td>'
    // . '</tr>'
    . '<tr>'
    . '<td style="border: 1px solid #000000; width: 115px;"><strong>' . $tax_name . '</strong></td>'
    . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($tax, 2) . '</td>'
    . '</tr>'
    . $ex_tr_2
    . '<tr>'
    . '<td style="border: 1px solid #000000; width: 115px;"><strong>GRAND TOTAL</strong></td>'
    . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($grand_total, 2) . '</td>'
    . '</tr>'

    . '<tr>'
    . '<td style="border-top: 1px solid #000000; border-right: 1px solid #000000; width: 250px; text-align: center;" ' . $bottom_rowspan . '><strong>ACCEPTANCE OF QUOTATION</strong><br>' . $signature . '</td>'
    . '<td style="border-top: 1px solid #000000; width: 250px; text-align: left;" ' . $bottom_rowspan . '><strong>FITTED & OPERATING TO MY SATISFACTION</strong><br><br>NAME:<br><br>SIGNATURE:</td>'
    . '<td style="border: 1px solid #000000; width: 200px;" ' . $bottom_rowspan . '><strong>FITTER:<br><br>DATE FITTED:</strong></td>'
    . $deposit_tr
    . '</tr>'

    . $balance_tr

    . '</table>'
    . '</td>'
    . '</tr>'
    . '</table>';


$html .= ""
            ."<br><br><br>"
            ."<div>
                <strong>SMART BLINDS AND SHUTTERS</strong><br>
                <strong>Terms & Conditions</strong> (Including Privacy Policy, Installation Disclaimer, Care & Maintenance Guide, and Safety & Child Safety Compliance Statement)<br>
                <strong>ABN:</strong> 88398032601 | <strong>Address:</strong> 4 Nitro Drive, Melton, Victoria 3336 | <strong>Phone:</strong> 0370316697 | <strong>Email:</strong> info@smartblindsandshutters.com.au
                <br>
            </div>"
            ."<table cellspacing='5' cellpadding='5' style='border: 1px solid #000000;'>"
                ."<tr>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>1. Introduction<br></strong>"
                        ."Smart Blinds and Shutters provides custom blinds, shutters, and window furnishing products and installation services. By purchasing our products or services, the customer agrees to the terms outlined in this document."
                    ."</td>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>2. Quotes and Pricing<br></strong>"
                        ."All quotes are valid for 30 days from the date issued.<br>Pricing may change if product specifications, measurements, or installation requirements differ from the original quote.<br>Additional charges may apply for difficult access, special installation requirements, or unforeseen site conditions.<br>
                        "
                    ."</td>"
                ."</tr>"
                ."<tr>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>3. Orders and Payments<br></strong>"
                        ." A 50% deposit is required to confirm all orders.<br>Remaining balance is due upon completion of installation.<br>Orders are considered final once the deposit is received.<br>Payments must be made via approved payment methods only.<br>
                        "
                    ."</td>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>4. Measurements and Installation<br></strong>"
                        ."Smart Blinds and Shutters will take final measurements before manufacturing.<br>Installation dates are estimates and may vary due to supplier delays or unforeseen circumstances.<br>Customers must ensure access to the installation area on the scheduled date.<br>Customers are responsible for ensuring the installation area is free from obstructions.<br>Smart Blinds and Shutters is not responsible for delays caused by unsafe or inaccessible work areas.<br>
                        "
                    ."</td>"
                ."</tr>"
                ."<tr>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>5. Product Warranty<br></strong>"
                        ."Manufacturer warranty covers defects in materials and workmanship."
                        ."<br>Warranty periods vary by product type and manufacturer.<br>Warranty does not cover damage caused by misuse, accidents, improper maintenance, or unauthorised repairs.<br>Normal wear and tear, fading, and environmental damage are not covered.<br>
                        "
                    ."</td>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>6. Cancellations and Refunds<br></strong>"
                        ."Custom-made products cannot be cancelled once manufacturing has begun.<br>Deposits are non-refundable for custom orders.<br>Refunds are only provided where required under Australian Consumer Law.<br>
                        "
                    ."</td>"
                ."</tr>"
                ."<tr>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>7. Liability<br></strong>"
                        ."Not liable for damage caused by structural issues, pre-existing defects, or customer-installed hardware.<br>Customers must ensure walls/frames/mounting surfaces are suitable for installation.<br>Not responsible for damage caused by pets, children, or environmental conditions.<br>
                        "
                    ."</td>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>8. Product Care and Maintenance<br></strong>"
                        ."Follow care instructions provided for each product.<br>Failure to maintain correctly may void warranty.<br>Motorised blinds require regular charging or battery replacement depending on model.<br>
                        "
                    ."</td>"
                ."</tr>"
                ."<tr>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>9. Privacy<br></strong>"
                        ."Customer information is used solely for order processing and service delivery.<br>Personal information will not be shared with third parties except where required for manufacturing or installation.<br>
                        "
                    ."</td>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>10. Insurance and Risk<br></strong>"
                        ."Customers must notify Smart Blinds and Shutters of any known risks or hazards at the installation site.<br>Smart Blinds and Shutters holds appropriate public liability insurance for installation work.<br>Customers are responsible for securing valuables and fragile items prior to installation.<br>
                        "
                    ."</td>"
                ."</tr>"

                ."<tr>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>11. Governing Law<br></strong>"
                        ."These terms are governed by the laws of Victoria, Australia.<br>
                        "
                    ."</td>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>12. Contact Information<br></strong>"
                        ."Smart Blinds and Shutters<br>ABN: 88398032601<br>Address: 4 Nitro Drive, Melton, Victoria 3336<br>Phone: 0370316697<br>Email: info@smartblindsandshutters.com.au
                        "
                    ."</td>"
                ."</tr>"

                ."<tr>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>13. Privacy Policy<br></strong>"
                        ."<strong>Information We Collect<br></strong>"
                        ."Contact details such as name, address, phone number, and email.<br>Payment information processed securely by third-party providers.<br>Images or photos supplied for quoting, design, or installation.<br>Measurement data collected during site visits.<br>
                        
                        <strong>How We Use Information</strong><br>
                        Preparing quotes and processing orders.<br>Manufacturing and installing products.<br>Customer communication and after-sales support.<br>
                        "
                    ."</td>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<br><strong>Storage and Security</strong>"
                        ."Personal information is stored securely with restricted staff access.<br>Payment details are handled by secure processors; full card details are not stored.<br><strong>Sharing of Information</strong><br>Manufacturers and suppliers.<br>Installers and service contractors.<br>Payment processing providers.<br>We do not sell or trade personal information."
                    ."</td>"
                ."</tr>"

                ."<tr>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>14. Installation Disclaimer<br></strong>"
                        ."Not responsible for structural issues, weak plaster, damaged frames, or pre-existing defects.<br>Installers may refuse to proceed if the work area is unsafe.<br>Motorised products require access to suitable power or charging points.<br>Minor alignment variations and light gaps are not defects.<br>
                        "
                    ."</td>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>Customer Responsibilities</strong>"
                        ."Ensure safe and unobstructed access to installation areas.<br>Remove fragile items, furniture, and valuables prior to installation.<br>Additional service calls for customer-requested adjustments may incur charges.<br>
                        "
                    ."</td>"
                ."</tr>"

                ."<tr>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>15. Care and Maintenance Guide<br></strong>"
                        ."Dust regularly using a soft cloth or vacuum with brush attachment.<br>Do not use harsh chemicals or abrasive cleaners.<br>Fabric blinds should be spot cleaned only.<br>Timber shutters should not be exposed to excess moisture.<br>Motorised blinds must be charged as per manufacturer guidelines.<br>
                        "
                    ."</td>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>Warranty Considerations</strong>"
                        ."Failure to follow care instructions may void warranty.<br>Damage caused by pets, children, or misuse is not covered.<br>
                        "
                    ."</td>"
                ."</tr>"

                ."<tr>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>16. Safety and Child Safety Compliance<br></strong>"
                        ."All window furnishings comply with ACCC mandatory safety standards.<br>Corded products are installed with compliant safety devices.<br>Loose cords are never left hanging freely.<br>
                        "
                    ."</td>"
                    ."<td style='border: 1px solid #000;'>"
                        ."<strong>Customer Obligations</strong>"
                        ."Do not remove or tamper with installed safety devices.<br>Keep furniture and climbable objects away from blinds.<br>Motorised blinds are recommended for homes with children or pets.<br>No liability for injury caused by tampering or misuse.<br>
                        "
                    ."</td>"
                ."</tr>"

            ."</table>"
            ."";
// $html .= '<table cellspacing="6" cellpadding="0" style="font-size: 0.8em;" nobr="true">'
//     . '<tr>'
//     . '<td>'
//     . '<table cellpadding="5" style="border: 1px solid #000000;">'
//     . '<tr>'
//     . '<td style="border: 1px solid #000000; width: 500px; text-align: left;" rowspan="4"><strong>Instructions:</strong><br><br>' . nl2br($instruction) . '</td>'
//     . '<td style="border: 1px solid #000000; width: 200px; text-align: center; font-size: 0.9em;" rowspan="4">' . $payment_credit_card_text . '<br>' . $deposit_details . '</td>'
//     . '<td style="border-right: 1px solid #000000; text-align: center; width: 305px;"><strong>Direct Deposit Bank Details (EFT)</strong></td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="border-right: 1px solid #000000; text-align: center; width: 305px;">' . $bank_account_name . '<br>' . $bank_account_no . '<br>' . $bsb_no . '</td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="border: 1px solid #000000; text-align: center; background-color: #F2F2F2; width: 305px;"><strong>Quote No. Required with electronic deposits</strong></td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="border: 1px solid #000000; width: 115px;"><strong>DISCOUNT (' . $discount_1 . '%)</strong></td>'
//     . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($discount_1_val, 2) . '</td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="border-top: 1px solid #000000; border-right: 1px solid #000000; width: 250px; text-align: center;" rowspan="4"><strong>ACCEPTANCE OF QUOTATION</strong><br>' . $signature . '</td>'
//     . '<td style="border-top: 1px solid #000000; width: 250px; text-align: center;"><strong>FITTED & OPERATING TO MY SATISFACTION</strong></td>'
//     . '<td style="border: 1px solid #000000; width: 200px;" rowspan="2"><strong>FITTER:</strong></td>'
//     . '<td style="border: 1px solid #000000; width: 115px;"><strong>DISCOUNT ( ' . $currency_sign . ' )</strong></td>'
//     . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($discount_2, 2) . '</td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="width: 250px; font-size: 0.9em;">NAME:</td>'
//     . '<td style="border: 1px solid #000000; width: 115px;"><strong>TOTAL (INC. ' . $tax_name . ')</strong></td>'
//     . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 190px;">' . number_format($grand_total, 2) . '</td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="width: 250px; font-size: 0.9em;" rowspan="2">SIGNATURE:</td>'
//     . '<td style="border: 1px solid #000000; width: 200px;" rowspan="2"><strong>DATE FITTED:</strong></td>'
//     . '<td style="border: 1px solid #000000; width: 115px;"><strong>DEPOSIT</strong></td>'
//     . '<td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; text-align: center; width: 50px;">' . $deposit_payment_button . '</td>'
//     . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 140px;">' . number_format($deposit, 2) . '</td>'
//     . '</tr>'
//     . '<tr>'
//     . '<td style="border: 1px solid #000000; width: 115px;"><strong>BALANCE</strong></td>'
//     . '<td style="border-bottom: 1px solid #000000; border-right: 1px solid #000000; text-align: center; width: 50px;">' . $balance_payment_button . '</td>'
//     . '<td style="border-bottom: 1px solid #000000; text-align: right; width: 140px;">' . number_format(round($balance, 2), 2) . '</td>'
//     . '</tr>'
//     . '</table>'
//     . '</td>'
//     . '</tr>'
//     . '</table>';

// output the HTML content
$pdf->writeHTML($html, true, false, true, false, '');

// - - - - - - - - - - - - - - - - - - - - - - - - - - - - -
// reset pointer to the last page
$pdf->lastPage();

// ---------------------------------------------------------
//Close and output PDF document

if (!isset($_GET['email'])) {
    $pdf->Output('customer-copy-' . $cid . '.pdf', 'I');
} else {
    print $pdf->Output('customer-copy-' . $cid . '.pdf', 'S');
}

//============================================================+
// END OF FILE
//============================================================+
