<?php

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 0);

function get_main_calculations($conn)
{

    $calculations = [];

    $sql_1 = "SELECT code, name, folder, total_column FROM calculations ORDER BY position ASC";
    $query_1 = mysql_query($sql_1, $conn);

    while ($row_1 = mysql_fetch_assoc($query_1)) {

        $calculations[] = [
            "code" => $row_1['code'],
            "name" => $row_1['name'],
            "folder" => $row_1['folder'],
            "total_column" => $row_1['total_column']
        ];
    }

    return $calculations;
}

function get_calculation($conn, $quote_no)
{

    $result = [];

    // Centralize Calculations
    $calculation_price_total = 0;
    $calculation_accessory_price = 0;
    $calculation_fitting_charge_price = 0;
    $calculation_per_meter_price = 0;

    $calculations = [];
    $the_calculation_name = [];
    $the_calculations = [];
    $quoted_calculations = [];

    $sql_1 = "SELECT folder, total_column FROM calculations ORDER BY position ASC";
    $query_1 = mysql_query($sql_1, $conn);

    while ($row_1 = mysql_fetch_assoc($query_1)) {

        $calculations[] = [$row_1['folder']];

        $calculation_folder = str_replace('-', '_', $row_1['folder']);
        $total_column = $row_1['total_column'];

        // Price Total
        // $sql_1_1 = "SELECT sum(" . $total_column . " - (" . $total_column . " * discount / 100)) AS total FROM " . $calculation_folder . "_quote_items WHERE cid = '$quote_no'";

        // $total_column won't be use hereafter because all  " . $calculation_folder . "_quote_items have total coloumn

        // echo $calculation_folder . '<br>';


        if($calculation_folder === 'window_shutter_6_calculation' || $calculation_folder === 'window_shutter_7_calculation'){
            $sql_1_1 = "SELECT sum(" . $total_column . " - (" . $total_column . " * discount / 100))AS total FROM " . $calculation_folder . "_quote_items WHERE cid = '$quote_no'";   
        }else{
        $sql_1_1 = "SELECT sum(IFNULL(total, price * qty) - (IFNULL(total, price * qty) * discount / 100)) AS total FROM " . $calculation_folder . "_quote_items WHERE cid = '$quote_no'";
        }
        $query_1_1 = mysql_query($sql_1_1, $conn);
        $row_1_1 = mysql_fetch_assoc($query_1_1);
        $calculation_price = (float) $row_1_1['total'];
        $calculation_price_total = $calculation_price + $calculation_price_total;

        $sql_1_1_x = "SELECT " . $calculation_folder . "_code AS the_calculation_code FROM " . $calculation_folder . "_quote_items WHERE cid = '$quote_no' GROUP BY the_calculation_code";
        $query_1_1_x = mysql_query($sql_1_1_x, $conn);
        while ($row_1_1_x = mysql_fetch_assoc($query_1_1_x)) {
            // Getting the calculation secondary name
            $the_calculation_code = $row_1_1_x['the_calculation_code'];

            $sql_1_2 = "SELECT name FROM " . $calculation_folder . "s WHERE code = '$the_calculation_code'";
            $query_1_2 = mysql_query($sql_1_2, $conn);
            $row_1_2 = mysql_fetch_assoc($query_1_2);

            if (!empty($row_1_2['name'])) {

                $the_calculation_name[] = $row_1_2['name'];

                $the_calculations[] = [
                    "code" => $the_calculation_code,
                    "name" => $row_1_2['name']
                ];
                $quoted_calculations[] = $row_1['folder'];
            }
            // End of getting the calculation secondary name
        }

        // Accessory Price Total
        $sql_1_3 = "SELECT sum(price*qty) as total FROM " . $calculation_folder . "_quote_item_accessories WHERE cid = '$quote_no'";
        $query_1_3 = mysql_query($sql_1_3, $conn);
        $row_1_3 = mysql_fetch_assoc($query_1_3);
        $calculation_accessory_price = (float) $row_1_3['total'] + $calculation_accessory_price;

        // Per Meter Price Total
        $sql_1_4 = "SELECT sum(price*width) as total FROM " . $calculation_folder . "_quote_item_per_meters WHERE cid = '$quote_no'";
        $query_1_4 = mysql_query($sql_1_4, $conn);
        $row_1_4 = mysql_fetch_assoc($query_1_4);
        $calculation_per_meter_price = (float) $row_1_4['total'] + $calculation_per_meter_price;

        // Fitting Charge Price Total
        $sql_1_5 = "SELECT sum(price) FROM " . $calculation_folder . "_quote_item_fitting_charges WHERE cid = '$quote_no'";
        $query_1_5 = mysql_query($sql_1_5, $conn);
        $row_1_5 = mysql_fetch_assoc($query_1_5);
        $calculation_fitting_charge_price = (float) $row_1_5['sum(price)'] + $calculation_fitting_charge_price;
    }

    //// new update for twc
$sql_1_4 = "SELECT id as quote_id FROM quotes WHERE quote_no = '$quote_no'";
$query_1_4 = mysql_query($sql_1_4, $conn);
$row_1_4 = mysql_fetch_assoc($query_1_4);
$quote_id = $row_1_4['quote_id'];

$sql_1_5 = "SELECT sum(total) AS quote_section_totals FROM quote_section_summary WHERE quote_id = $quote_id";
$query_1_5 = mysql_query($sql_1_5, $conn);
$row_1_5 = mysql_fetch_assoc($query_1_5);
$quote_section_totals = (float) $row_1_5['quote_section_totals'];
// end of twc calculation
//
$main_prices = $calculation_price_total + $quote_section_totals;
    $main_prices_x = number_format($main_prices, 2);
    $result['main_prices'] = (float) $main_prices;

    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    $sql_2 = "SELECT tax_name, tax_percentage FROM profile WHERE 1";
    $query_2 = mysql_query($sql_2, $conn);
    $row_2 = mysql_fetch_assoc($query_2);
    $tax_name = $row_2['tax_name'];
    $tax_percentage = $row_2['tax_percentage'];

    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    $sql_3 = "SELECT records, tfcharge, discount1, discount2, extras, deposit FROM qDetails WHERE cid = '$quote_no'";
    $query_3 = mysql_query($sql_3, $conn);
    $row_3 = mysql_fetch_assoc($query_3);

    $total_fitting_charge = $row_3['tfcharge'];
    // $result['total_fitting_charge'] = number_format($total_fitting_charge, 2);
    $result['total_fitting_charge'] = (float) $total_fitting_charge;

    $result['records'] = $row_3['records'];

    $discount_1 = $row_3['discount1'];
    $result['discount_1'] = $discount_1;

    $discount_2 = $row_3['discount2'];
    $discount_2_x = number_format($discount_2, 2);
    $result['discount_2'] = (float) $discount_2;

    $extras = $row_3['extras'];
    $result['extras'] = $extras;

    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    $sql_4 = "SELECT SUM(amount) AS deposit  FROM deposit_details WHERE cid = '$quote_no'";
    $query_4 = mysql_query($sql_4, $conn);
    $row_4 = mysql_fetch_assoc($query_4);

    $deposit = $row_4['deposit'];
    $deposit_x = number_format($deposit, 2);
    $result['deposit'] = (float) $deposit;

    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    $sql_5 = "SELECT SUM(price) AS extra_services  FROM quote_extra_services WHERE quote_no = '$quote_no'";
    $query_5 = mysql_query($sql_5, $conn);
    $row_5 = mysql_fetch_assoc($query_5);

    $extra_services = $row_5['extra_services'];
    $extra_services_x = number_format($extra_services, 2);
    $result['extra_services'] = (float) $extra_services;

    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    $calculation_accessory_price_x = number_format($calculation_accessory_price, 2);
    $result['calc_acc_price'] = (float) $calculation_accessory_price;

    $calculation_fitting_charge_price_x = number_format($calculation_fitting_charge_price, 2);
    $result['calc_fit_cha_price'] = (float) $calculation_fitting_charge_price;

    $calculation_per_meter_price_x = number_format($calculation_per_meter_price, 2);
    $result['calc_per_met_price'] = (float) $calculation_per_meter_price;

    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    $total_1 = $main_prices + $total_fitting_charge + $calculation_accessory_price + $calculation_fitting_charge_price + $calculation_per_meter_price;
    $total_1_x = number_format($total_1, 2);
    $result['total_1'] = (float) $total_1;

    //////////////////////////////////////////////////////////////////////////////////////////////////////// Markup
    $extras_amount = $extras * $total_1 * 0.01;
    $result['extras_amount'] = $extras_amount;

    ///////////////////////////////////////////////////////////////////////////////////////////////////////

    $sub_total = $extras_amount + $total_1 + $extra_services;
    $sub_total_x = number_format($sub_total, 2);
    $result['sub_total'] = (float) $sub_total;

    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    $tax = round($sub_total * $tax_percentage / 100, 0);
    $tax_x = number_format($tax, 2);
    $result['tax_name'] = $tax_name;
    $result['tax'] = (float) $tax;

    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    $total_2 = $tax + $sub_total;
    $total_2_x = number_format($total_2, 2);
    $result['total_2'] = $total_2;
    // $result['grand_total'] = (float) $total_2;

    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    $discount_1x = round($total_2 * $discount_1 / 100, 2);
    $result['discount_1_val'] = $discount_1x;

    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    $grand_total = round($total_2 - $discount_1x - $discount_2, 0);
    $grand_total_x = number_format($grand_total, 2);
    $result['grand_total'] = (float) $grand_total;

    ///////////////////////////////////////////////////////////////////////////////////////////////////////
    $balance = $grand_total - $deposit;
    $balance_x = number_format(round($balance, 2), 2);
    $result['balance'] = (float)  $balance;

    $result['calculations'] = $calculations;
    $result['the_calculation_names'] = $the_calculation_name;
    $result['the_calculations'] = $the_calculations;
    $result['quoted_calculations'] = array_unique($quoted_calculations);

    return $result;
}

function get_trader_calculations($conn, $customer_id)
{

    $sql_1 = "SELECT calc_codes FROM trader_calc_selection WHERE customer_id = '$customer_id'";
    $query_1 = mysql_query($sql_1, $conn);
    $row_1 = mysql_fetch_assoc($query_1);

    return explode(',', $row_1['calc_codes']);
}

function get_trader_calc($conn, $customer_id)
{

    $calculation_names = [];

    $sql_1 = "SELECT calc_codes FROM trader_calc_selection WHERE customer_id = '$customer_id'";
    $query_1 = mysql_query($sql_1, $conn);
    $row_1 = mysql_fetch_assoc($query_1);

    $calc_codes = explode(',', $row_1['calc_codes']);

    foreach ($calc_codes as $calc_code) {

        $sql_1 = "SELECT name FROM calculations WHERE code = '$calc_code'";
        $query_1 = mysql_query($sql_1, $conn);
        $row_1 = mysql_fetch_assoc($query_1);

        $calculation_names[] = $row_1['name'];
    }

    return $calculation_names;
}
