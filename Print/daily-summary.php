<?php

require_once('../tcpdf/tcpdf.php');
if (session_status() === PHP_SESSION_NONE)
{
    session_start();
}

date_default_timezone_set('Asia/Colombo');

require_once '../Includes/config.php';

class DailySummaryPrintDb extends Dbh
{
    public function getConnection()
    {
        return $this->connect();
    }
}

function escapePdfHtml($value)
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function money($amount)
{
    return 'Rs. ' . number_format((float)$amount, 2);
}

function percent($value)
{
    return number_format((float)$value, 1) . '%';
}

function signedPercent($value)
{
    $value = (float)$value;
    return ($value > 0 ? '+' : '') . number_format($value, 1) . '%';
}

function qty($value)
{
    $value = (float)$value;

    if (floor($value) == $value)
    {
        return number_format($value, 0);
    }

    return rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');
}

function ordinalSuffix($day)
{
    $day = (int)$day;

    if ($day >= 11 && $day <= 13)
    {
        return 'th';
    }

    switch ($day % 10)
    {
        case 1:
            return 'st';
        case 2:
            return 'nd';
        case 3:
            return 'rd';
        default:
            return 'th';
    }
}

function displayDate($date)
{
    $dt = DateTime::createFromFormat('Y-m-d', $date);

    if (!$dt)
    {
        return $date;
    }

    $day = (int)$dt->format('j');

    return $day . ordinalSuffix($day) . ' ' . $dt->format('M Y');
}

function getAppBaseUrl()
{
    $https = false;

    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    {
        $https = true;
    }
    elseif (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
    {
        $https = true;
    }

    $scheme = $https ? 'https' : 'http';
    $host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
    $appBasePath = preg_replace('#/Print$#i', '', $scriptDir);

    if ($appBasePath === '/' || $appBasePath === '.')
    {
        $appBasePath = '';
    }

    return $scheme . '://' . $host . $appBasePath;
}

function fetchDailySummaryEndpoint($baseUrl, $endpoint, $selectedDate, $sessionName, $sessionId)
{
    if (!function_exists('curl_init'))
    {
        throw new Exception('PHP cURL extension is required for the daily summary PDF.');
    }

    $url = rtrim($baseUrl, '/') . '/AJAX/DailySummary/' . $endpoint;

    $ch = curl_init($url);

    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array(
        'date' => $selectedDate
    )));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_COOKIE, $sessionName . '=' . rawurlencode($sessionId));
    curl_setopt($ch, CURLOPT_HTTPHEADER, array(
        'Accept: application/json',
        'X-Requested-With: XMLHttpRequest'
    ));

    $raw = curl_exec($ch);

    if ($raw === false)
    {
        $error = curl_error($ch);
        curl_close($ch);
        throw new Exception($endpoint . ' request failed: ' . $error);
    }

    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode < 200 || $httpCode >= 300)
    {
        throw new Exception($endpoint . ' returned HTTP ' . $httpCode . '.');
    }

    $json = json_decode($raw, true);

    if (!is_array($json))
    {
        throw new Exception($endpoint . ' did not return valid JSON. Response: ' . substr(strip_tags($raw), 0, 250));
    }

    if (!isset($json['status']) || (int)$json['status'] !== 1 || !isset($json['data']))
    {
        $message = isset($json['message']) ? $json['message'] : 'Unknown endpoint error.';
        throw new Exception($endpoint . ': ' . $message);
    }

    return $json['data'];
}

// =========================================================
// Validate shop + date
// =========================================================

if (!isset($_SESSION['shop_id']) || (int)$_SESSION['shop_id'] <= 0)
{
    die('Invalid shop session.');
}

$shopId = (int)$_SESSION['shop_id'];

$selectedDate = '';

if (isset($_GET['start_date']))
{
    $selectedDate = trim($_GET['start_date']);
}
elseif (isset($_GET['date']))
{
    $selectedDate = trim($_GET['date']);
}

$dateObject = DateTime::createFromFormat('Y-m-d', $selectedDate);

if (!$dateObject || $dateObject->format('Y-m-d') !== $selectedDate)
{
    die('Invalid report date.');
}

// =========================================================
// Shop information
// =========================================================

try
{
    $database = new DailySummaryPrintDb();
    $db = $database->getConnection();

    if (!$db)
    {
        throw new Exception('Database connection failed.');
    }

    $shopStmt = $db->prepare("SELECT ShopName, ShopLogo, AddressLineOne, AddressLineTwo, City, PhoneNumber FROM shop WHERE SHID = :shop_id LIMIT 1");
    $shopStmt->execute(array(':shop_id' => $shopId));
    $shop = $shopStmt->fetch(PDO::FETCH_ASSOC);

    if (!$shop)
    {
        throw new Exception('Shop information not found.');
    }
}
catch (Throwable $e)
{
    error_log('Daily Summary PDF Shop Error: ' . $e->getMessage());
    die('Unable to load shop information.');
}

// =========================================================
// Reuse the same Daily Summary AJAX calculations.
// Important: release session lock before loopback requests.
// =========================================================

$sessionName = session_name();
$sessionId = session_id();
session_write_close();

try
{
    $baseUrl = getAppBaseUrl();

    $stats = fetchDailySummaryEndpoint($baseUrl, 'getDailySummaryStats.php', $selectedDate, $sessionName, $sessionId);
    $salesPerformance = fetchDailySummaryEndpoint($baseUrl, 'getSalesPerformance.php', $selectedDate, $sessionName, $sessionId);
    $invoiceSummary = fetchDailySummaryEndpoint($baseUrl, 'getInvoiceSummary.php', $selectedDate, $sessionName, $sessionId);
    $paymentCollection = fetchDailySummaryEndpoint($baseUrl, 'getPaymentCollection.php', $selectedDate, $sessionName, $sessionId);
    $inventory = fetchDailySummaryEndpoint($baseUrl, 'getInventoryActivity.php', $selectedDate, $sessionName, $sessionId);
    $topProducts = fetchDailySummaryEndpoint($baseUrl, 'getTopSellingProducts.php', $selectedDate, $sessionName, $sessionId);
    $customerCredit = fetchDailySummaryEndpoint($baseUrl, 'getCustomerCredit.php', $selectedDate, $sessionName, $sessionId);
    $additional = fetchDailySummaryEndpoint($baseUrl, 'getAdditionalSummary.php', $selectedDate, $sessionName, $sessionId);
    $expenseSummary = fetchDailySummaryEndpoint($baseUrl, 'getExpenseSummary.php', $selectedDate, $sessionName, $sessionId);
    $cashCounterSummary = fetchDailySummaryEndpoint($baseUrl, 'getCashCounterSummary.php', $selectedDate, $sessionName,$sessionId);
}
catch (Throwable $e)
{
    error_log('Daily Summary PDF Data Error: ' . $e->getMessage());
    die('Unable to generate daily summary PDF. ' . escapePdfHtml($e->getMessage()));
}

// =========================================================
// PDF
// =========================================================

class DailySummaryPDF extends TCPDF
{
    public $shopName = '';
    public $ShopLogo = '';
    public $reportDate = '';

    public function Header()
    {
        // ==========================================
        // Shop Logo
        // ==========================================

        $logoPath = __DIR__ . '/../Assets/Images/shop_images/';


        $defaultLogo = __DIR__ . '/../Assets/pdf/logo.png';


        $logo = $defaultLogo;


        $shopLogo = basename( trim( (string)$this->ShopLogo ) );


        if ( !empty($shopLogo) && file_exists( $logoPath . $shopLogo ) )
        {
            $logo = $logoPath . $shopLogo;
        }


        // ==========================================
        // Header HTML
        // ==========================================

        $html = '

            <table
                cellpadding="2"
                cellspacing="0"
                border="0"
                width="100%"
            >

                <tr>

                    <td
                        width="10%"
                        valign="middle"
                    >

                        <img
                            src="' . escapePdfHtml($logo) . '"
                            style="height:45px; border-radius:10px;"
                        >

                    </td>


                    <td
                        width="55%"
                        valign="middle"
                        style="
                            font-size:9px;
                            color:#667085;
                        "
                    >

                        <strong
                            style="
                                font-size:13px;
                                color:#101828;
                            "
                        >
                            ' . escapePdfHtml(
                                $this->shopName
                            ) . '
                        </strong>

                        <br>

                        Smart Edge POS -
                        Daily Business Summary

                    </td>


                    <td
                        width="30%"
                        align="right"
                        valign="middle"
                        style="
                            font-size:9px;
                            color:#667085;
                        "
                    >

                        Report Date

                        <br>

                        <strong
                            style="
                                font-size:11px;
                                color:#6941C6;
                            "
                        >

                            ' . escapePdfHtml(
                                $this->reportDate
                            ) . '

                        </strong>

                    </td>

                </tr>

            </table>
        ';


        $this->writeHTMLCell(
            0,
            0,
            '',
            6,
            $html,
            0,
            1,
            0,
            true,
            'L',
            true
        );
        $this->SetDrawColor(
            228,
            231,
            236
        );


        $this->SetLineWidth(
            0.2
        );


        $this->Line(
            10,
            25,
            287,
            25
        );
    }

    public function Footer()
    {
        $this->SetY(-8);


        $html = '<div
                style="
                    text-align:center;
                    font-size:8px;
                    color:#98A2B3;
                "
            >

                Generated by Smart Edge POS

                &nbsp; | &nbsp;

                Powered by

                <a
                    href="https://next-edge.lk"
                    target="_blank"
                    style="
                        color:#6941C6;
                        text-decoration:none;
                    "
                >
                    Next Edge Solutions (Pvt) Ltd
                </a>

                &nbsp; | &nbsp;

                Page ' .
                $this->getAliasNumPage() .
                ' / ' .
                $this->getAliasNbPages() .

            '</div>

        ';


        $this->writeHTMLCell(
            0,
            6,
            '',
            '',
            $html,
            0,
            0,
            0,
            true,
            'C',
            true
        );
    }
}

$pdf = new DailySummaryPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);
$pdf->SetCreator('Smart Edge POS');
$pdf->SetAuthor('Next Edge Solutions (Pvt) Ltd');
$pdf->SetTitle('Daily Business Summary - ' . $selectedDate);
$pdf->SetSubject('Daily Business Summary');
$pdf->SetMargins(10, 32, 10);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(8);
$pdf->SetAutoPageBreak(true, 15);
$pdf->SetFont('helvetica', '', 9);
$pdf->shopName = isset($shop['ShopName']) ? $shop['ShopName'] : 'Smart Edge';
$pdf->ShopLogo = isset($shop['ShopLogo']) ? $shop['ShopLogo'] : '';
$pdf->reportDate = displayDate($selectedDate);
$pdf->AddPage();

$shopAddressParts = array();

foreach (array('AddressLineOne', 'AddressLineTwo', 'City') as $field)
{
    if (!empty($shop[$field]))
    {
        $shopAddressParts[] = trim($shop[$field]);
    }
}

$shopAddress = implode(', ', $shopAddressParts);
$shopPhone = isset($shop['PhoneNumber']) ? trim($shop['PhoneNumber']) : '';
$generatedAt = date('d M Y, h:i A');

// =========================================================
// Report heading
// =========================================================

$html = '
<table cellpadding="4" cellspacing="0" border="0" width="100%">
    <tr>
        <td width="70%">
            <span style="font-size:20px;font-weight:bold;color:#101828;">Daily Business Summary</span><br>
            <span style="font-size:9px;color:#667085;">' . escapePdfHtml($shopAddress) . ($shopPhone !== '' ? ' | ' . escapePdfHtml($shopPhone) : '') . '</span>
        </td>
        <td width="30%" align="right" style="font-size:8px;color:#98A2B3;">
            Generated<br><strong style="color:#475467;">' . escapePdfHtml($generatedAt) . '</strong>
        </td>
    </tr>
</table>
<br>
';

// KPI cards
$html .= '
<table cellpadding="6" cellspacing="3" border="0" width="100%">
    <tr>
        <td width="25%" bgcolor="#ECFDF3" style="border:1px solid #D1FADF;color:#027A48;">
            <span style="font-size:8px;color:#475467;">NET REVENUE</span><br>
            <strong style="font-size:15px;color:#101828;">' . money(isset($stats['netRevenue']) ? $stats['netRevenue'] : 0) . '</strong><br>
            <span style="font-size:8px;color:#667085;">' . (int)(isset($stats['completedInvoices']) ? $stats['completedInvoices'] : 0) . ' completed invoices | ' . signedPercent(isset($stats['revenuePercentageChange']) ? $stats['revenuePercentageChange'] : 0) . '</span>
        </td>
        <td width="25%" bgcolor="#F4F3FF" style="border:1px solid #E9D7FE;color:#6941C6;">
            <span style="font-size:8px;color:#475467;">GROSS PROFIT</span><br>
            <strong style="font-size:15px;color:#101828;">' . money(isset($stats['grossProfit']) ? $stats['grossProfit'] : 0) . '</strong><br>
            <span style="font-size:8px;color:#667085;">' . percent(isset($stats['grossMargin']) ? $stats['grossMargin'] : 0) . ' margin | ' . signedPercent(isset($stats['profitPercentageChange']) ? $stats['profitPercentageChange'] : 0) . '</span>
        </td>
        <td width="25%" bgcolor="#FEF3F2" style="border:1px solid #FEE4E2;color:#B42318;">
            <span style="font-size:8px;color:#475467;">TOTAL EXPENSES</span><br>
            <strong style="font-size:15px;color:#101828;">' . money(isset($stats['totalExpenses']) ? $stats['totalExpenses'] : 0) . '</strong><br>
            <span style="font-size:8px;color:#667085;">' . (int)(isset($stats['expenseCount']) ? $stats['expenseCount'] : 0) . ' entries | ' . signedPercent(isset($stats['expensePercentageChange']) ? $stats['expensePercentageChange'] : 0) . '</span>
        </td>
        <td width="25%" bgcolor="#EFF8FF" style="border:1px solid #D1E9FF;color:#175CD3;">
            <span style="font-size:8px;color:#475467;">NET PROFIT</span><br>
            <strong style="font-size:15px;color:#101828;">' . money(isset($stats['netProfit']) ? $stats['netProfit'] : 0) . '</strong><br>
            <span style="font-size:8px;color:#667085;">After recorded expenses | ' . signedPercent(isset($stats['netProfitPercentageChange']) ? $stats['netProfitPercentageChange'] : 0) . '</span>
        </td>
    </tr>
</table>
<br>
';

// Sales performance + invoice summary
$html .= '
<table cellpadding="5" cellspacing="3" border="0" width="100%">
    <tr>
        <td width="64%" style="border:1px solid #E4E7EC;">
            <strong style="font-size:11px;color:#101828;">Sales Performance</strong>
            <span style="font-size:8px;color:#667085;"> - Hourly sales distribution</span><br>
            <span style="font-size:8px;color:#667085;">Average Bill: </span>
            <strong style="color:#175CD3;">' . money(isset($salesPerformance['averageBill']) ? $salesPerformance['averageBill'] : 0) . '</strong><br><br>
            <table cellpadding="4" cellspacing="0" border="1" width="100%" style="border-color:#EAECF0;">
                <tr bgcolor="#F9FAFB">
                    <th width="30%"><strong>Time</strong></th>
                    <th width="70%" align="right"><strong>Sales</strong></th>
                </tr>';

$hourlySales = isset($salesPerformance['hourlySales']) && is_array($salesPerformance['hourlySales']) ? $salesPerformance['hourlySales'] : array();

if (count($hourlySales) === 0)
{
    $html .= '<tr><td colspan="2" align="center" style="color:#98A2B3;">No hourly sales for this date.</td></tr>';
}
else
{
    foreach ($hourlySales as $item)
    {
        $html .= '
            <tr>
                <td>' . escapePdfHtml(isset($item['time']) ? $item['time'] : '') . '</td>
                <td align="right">' . money(isset($item['amount']) ? $item['amount'] : 0) . '</td>
            </tr>';
    }
}

$html .= '
            </table>
        </td>
        <td width="36%" style="border:1px solid #E4E7EC;">
            <strong style="font-size:11px;color:#101828;">Invoice Summary</strong><br><br>
            <table cellpadding="5" cellspacing="0" border="0" width="100%">
                <tr><td>Completed</td><td align="right"><strong>' . (int)(isset($invoiceSummary['completed']) ? $invoiceSummary['completed'] : 0) . '</strong></td></tr>';

$showCashSales = !isset($invoiceSummary['showCashSales']) || $invoiceSummary['showCashSales'];
$showCardSales = !isset($invoiceSummary['showCardSales']) || $invoiceSummary['showCardSales'];

if ($showCashSales)
{
    $html .= '<tr bgcolor="#F9FAFB"><td>Cash Sales</td><td align="right"><strong style="color:#027A48;">' . (int)(isset($invoiceSummary['cashSales']) ? $invoiceSummary['cashSales'] : 0) . '</strong></td></tr>';
}

if ($showCardSales)
{
    $html .= '<tr><td>Card Sales</td><td align="right"><strong style="color:#175CD3;">' . (int)(isset($invoiceSummary['cardSales']) ? $invoiceSummary['cardSales'] : 0) . '</strong></td></tr>';
}

$html .= '
                <tr bgcolor="#F9FAFB"><td>Credit Sales</td><td align="right"><strong style="color:#B54708;">' . (int)(isset($invoiceSummary['creditSales']) ? $invoiceSummary['creditSales'] : 0) . '</strong></td></tr>
                <tr><td>Mixed Payments</td><td align="right"><strong style="color:#6941C6;">' . (int)(isset($invoiceSummary['mixedPayments']) ? $invoiceSummary['mixedPayments'] : 0) . '</strong></td></tr>
                <tr bgcolor="#F9FAFB"><td>Items Sold</td><td align="right"><strong>' . qty(isset($invoiceSummary['itemsSold']) ? $invoiceSummary['itemsSold'] : 0) . '</strong></td></tr>
            </table>
        </td>
    </tr>
</table>
<br>
';

// Payment collection + inventory
$html .= '
<table cellpadding="5" cellspacing="3" border="0" width="100%">
    <tr>
        <td width="58%" style="border:1px solid #E4E7EC;">
            <strong style="font-size:11px;color:#101828;">Payment Collection</strong>
            <span style="font-size:8px;color:#667085;"> - Total: </span>
            <strong style="color:#6941C6;">' . money(isset($paymentCollection['total']) ? $paymentCollection['total'] : 0) . '</strong><br><br>
            <table cellpadding="4" cellspacing="0" border="1" width="100%" style="border-color:#EAECF0;">
                <tr bgcolor="#F9FAFB">
                    <th width="50%"><strong>Payment Method</strong></th>
                    <th width="30%" align="right"><strong>Amount</strong></th>
                    <th width="20%" align="right"><strong>Share</strong></th>
                </tr>';

$paymentTotal = (float)(isset($paymentCollection['total']) ? $paymentCollection['total'] : 0);
$payments = isset($paymentCollection['payments']) && is_array($paymentCollection['payments']) ? $paymentCollection['payments'] : array();

if (count($payments) === 0)
{
    $html .= '<tr><td colspan="3" align="center" style="color:#98A2B3;">No payments recorded.</td></tr>';
}
else
{
    foreach ($payments as $payment)
    {
        $amount = (float)(isset($payment['amount']) ? $payment['amount'] : 0);
        $share = $paymentTotal > 0 ? ($amount / $paymentTotal) * 100 : 0;

        $html .= '
            <tr>
                <td>' . escapePdfHtml(isset($payment['name']) ? $payment['name'] : '') . '</td>
                <td align="right">' . money($amount) . '</td>
                <td align="right">' . percent($share) . '</td>
            </tr>';
    }
}

$html .= '
            </table>
        </td>
        <td width="42%" style="border:1px solid #E4E7EC;">
            <strong style="font-size:11px;color:#101828;">Inventory Activity</strong><br><br>
            <table cellpadding="5" cellspacing="0" border="0" width="100%">
                <tr bgcolor="#ECFDF3"><td>Items Sold</td><td align="right"><strong>' . qty(isset($inventory['itemsSold']) ? $inventory['itemsSold'] : 0) . '</strong></td></tr>
                <tr><td>GRN Received</td><td align="right"><strong>' . qty(isset($inventory['grnReceived']) ? $inventory['grnReceived'] : 0) . '</strong></td></tr>
                <tr bgcolor="#FFFAEB"><td>Low Stock</td><td align="right"><strong>' . (int)(isset($inventory['lowStock']) ? $inventory['lowStock'] : 0) . '</strong></td></tr>
                <tr><td>Expiring Soon</td><td align="right"><strong>' . (int)(isset($inventory['expiringSoon']) ? $inventory['expiringSoon'] : 0) . '</strong></td></tr>
                <tr bgcolor="#F4F3FF"><td><strong>Stock Value</strong></td><td align="right"><strong style="color:#6941C6;">' . money(isset($inventory['stockValue']) ? $inventory['stockValue'] : 0) . '</strong></td></tr>
            </table>
        </td>
    </tr>
</table>
';

$pdf->writeHTML($html, true, false, true, false, '');

// =========================================================
// Page 2 - products, customers, additional summary
// =========================================================

$pdf->AddPage();

$html = '
<table cellpadding="5" cellspacing="0" border="0" width="100%">
    <tr>
        <td>
            <strong style="font-size:13px;color:#101828;">Top Selling Products</strong>
            <span style="font-size:8px;color:#667085;"> - By sales value</span>
        </td>
    </tr>
</table>
<br>
<table cellpadding="5" cellspacing="0" border="1" width="100%" style="border-color:#EAECF0;">
    <tr bgcolor="#F9FAFB">
        <th width="6%" align="center"><strong>#</strong></th>
        <th width="42%"><strong>Product</strong></th>
        <th width="12%" align="right"><strong>Qty</strong></th>
        <th width="20%" align="right"><strong>Revenue</strong></th>
        <th width="20%" align="right"><strong>Profit</strong></th>
    </tr>';

$products = isset($topProducts['products']) && is_array($topProducts['products']) ? $topProducts['products'] : array();

if (count($products) === 0)
{
    $html .= '<tr><td colspan="5" align="center" style="color:#98A2B3;">No product sales for this date.</td></tr>';
}
else
{
    $index = 1;

    foreach ($products as $product)
    {
        $html .= '
            <tr>
                <td align="center">' . $index . '</td>
                <td>' . escapePdfHtml(isset($product['name']) ? $product['name'] : '') . '</td>
                <td align="right">' . qty(isset($product['qty']) ? $product['qty'] : 0) . '</td>
                <td align="right">' . money(isset($product['revenue']) ? $product['revenue'] : 0) . '</td>
                <td align="right">' . money(isset($product['profit']) ? $product['profit'] : 0) . '</td>
            </tr>';
        $index++;
    }
}

$html .= '
</table>
';

$pdf->writeHTML(
    $html,
    true,
    false,
    true,
    false,
    ''
);

// =========================================================
// Cash Counter Summary - Page 2
// =========================================================

$cashCounters = isset($cashCounterSummary['counters']) &&
    is_array($cashCounterSummary['counters'])
        ? $cashCounterSummary['counters']
        : array();

$cashTotals = isset($cashCounterSummary['totals']) &&
    is_array($cashCounterSummary['totals'])
        ? $cashCounterSummary['totals']
        : array();

if (count($cashCounters) > 0)
{
    $cashHtml = '

    <br><br>

    <table cellpadding="5" cellspacing="0" border="0" width="100%">

        <tr>
            <td>
                <strong style="font-size:13px;color:#101828;">
                    Cash Counter Summary
                </strong>

                <span style="font-size:8px;color:#667085;">
                    - Daily cash position across all counters
                </span>
            </td>

            <td align="right">
                <span style="font-size:8px;color:#6941C6;">
                    ' . count($cashCounters) . ' Counters
                </span>
            </td>
        </tr>

    </table>

    <br>

    <!-- Combined Overview -->

    <table cellpadding="7" cellspacing="3" border="0" width="100%">

        <tr>

            <td width="25%" bgcolor="#F8F9FC"
                style="border:1px solid #EAECF0;">

                <span style="font-size:8px;color:#667085;">
                    OPENING CASH
                </span>

                <br>

                <strong style="font-size:12px;color:#101828;">
                    ' . money($cashTotals['openingCash'] ?? 0) . '
                </strong>

            </td>

            <td width="25%" bgcolor="#F8F9FC"
                style="border:1px solid #EAECF0;">

                <span style="font-size:8px;color:#667085;">
                    CASH SALES
                </span>

                <br>

                <strong style="font-size:12px;color:#027A48;">
                    ' . money($cashTotals['cashSales'] ?? 0) . '
                </strong>

            </td>

            <td width="25%" bgcolor="#F8F9FC"
                style="border:1px solid #EAECF0;">

                <span style="font-size:8px;color:#667085;">
                    CASH EXPENSES
                </span>

                <br>

                <strong style="font-size:12px;color:#B42318;">
                    ' . money($cashTotals['cashExpenses'] ?? 0) . '
                </strong>

            </td>

            <td width="25%" bgcolor="#F8F9FC"
                style="border:1px solid #EAECF0;">

                <span style="font-size:8px;color:#667085;">
                    CASH REFUNDS
                </span>

                <br>

                <strong style="font-size:12px;color:#B54708;">
                    ' . money($cashTotals['cashRefunds'] ?? 0) . '
                </strong>

            </td>

        </tr>

    </table>

    <br>

    <!-- Individual Counter Details -->

    <table cellpadding="5" cellspacing="0" border="1"
           width="100%" style="border-color:#EAECF0;">

        <tr bgcolor="#F2F4F7">

            <th width="13%"><strong>Counter</strong></th>
            <th width="12%"><strong>Time</strong></th>
            <th width="11%" align="right"><strong>Opening</strong></th>
            <th width="11%" align="right"><strong>Sales</strong></th>
            <th width="11%" align="right"><strong>Expenses</strong></th>
            <th width="11%" align="right"><strong>Refunds</strong></th>
            <th width="11%" align="right"><strong>Expected</strong></th>
            <th width="10%" align="right"><strong>Physical</strong></th>
            <th width="10%" align="right"><strong>Difference</strong></th>

        </tr>';

    foreach ($cashCounters as $counter)
    {
        $counterName = $counter['counterName'] ?? 'Counter';

        $userName = $counter['userName'] ?? '';

        $startTime = $counter['startTime'] ?? '';

        $endTime = $counter['endTime'] ?? '';

        $timeRange = $startTime !== ''
            ? $startTime . ($endTime !== '' ? ' - ' . $endTime : ' - Open')
            : 'N/A';

        $physicalClosing = $counter['physicalClosing'] ?? null;

        $difference = $counter['difference'] ?? null;

        $differenceColor = '#667085';

        if ($difference !== null)
        {
            $differenceColor = (float)$difference < 0
                ? '#B42318'
                : ((float)$difference > 0 ? '#027A48' : '#667085');
        }

        $cashHtml .= '

        <tr>

            <td>
                <strong>' . escapePdfHtml($counterName) . '</strong>
                <br>
                <span style="font-size:7px;color:#667085;">
                    ' . escapePdfHtml($userName) . '
                </span>
            </td>

            <td style="font-size:7px;">
                ' . escapePdfHtml($timeRange) . '
            </td>

            <td align="right">
                ' . money($counter['openingCash'] ?? 0) . '
            </td>

            <td align="right">
                ' . money($counter['cashSales'] ?? 0) . '
            </td>

            <td align="right">
                ' . money($counter['cashExpenses'] ?? 0) . '
            </td>

            <td align="right">
                ' . money($counter['cashRefunds'] ?? 0) . '
            </td>

            <td align="right">
                <strong>' . money($counter['systemCash'] ?? 0) . '</strong>
            </td>

            <td align="right">
                ' . ($physicalClosing !== null
                    ? money($physicalClosing)
                    : 'Not closed') . '
            </td>

            <td align="right">
                <strong style="color:' . $differenceColor . ';">
                    ' . ($difference !== null
                        ? money($difference)
                        : 'Pending') . '
                </strong>
            </td>

        </tr>';
    }

    $cashHtml .= '

    </table>

    <br>

    <!-- Combined Closing Summary -->

    <table cellpadding="6" cellspacing="0" border="0" width="100%"
           bgcolor="#F8F9FC">

        <tr>

            <td width="33%">
                <span style="font-size:8px;color:#667085;">
                    EXPECTED CLOSING CASH
                </span>

                <br>

                <strong style="font-size:11px;color:#175CD3;">
                    ' . money($cashTotals['systemCash'] ?? 0) . '
                </strong>
            </td>

            <td width="33%">
                <span style="font-size:8px;color:#667085;">
                    PHYSICAL CLOSING CASH
                </span>

                <br>

                <strong style="font-size:11px;color:#101828;">
                    ' . (
                        ($cashTotals['physicalClosing'] ?? null) !== null
                            ? money($cashTotals['physicalClosing'])
                            : 'Not fully closed'
                    ) . '
                </strong>
            </td>

            <td width="34%">
                <span style="font-size:8px;color:#667085;">
                    OVERALL DIFFERENCE
                </span>

                <br>

                <strong style="font-size:11px;color:' .
                    (
                        ($cashTotals['difference'] ?? null) !== null &&
                        (float)$cashTotals['difference'] < 0
                            ? '#B42318'
                            : '#027A48'
                    ) . ';">
                    ' . (
                        ($cashTotals['difference'] ?? null) !== null
                            ? money($cashTotals['difference'])
                            : 'Pending'
                    ) . '
                </strong>
            </td>

        </tr>

    </table>

    ';

    $pdf->writeHTML(
        $cashHtml,
        true,
        false,
        true,
        false,
        ''
    );
}

// =========================================================
// Expense Summary - Page 2
// =========================================================

$expenseTotal =
    (float)($expenseSummary['totalExpenses'] ?? 0);

$expenseCount =
    (int)($expenseSummary['expenseCount'] ?? 0);

$dailyExpenseTotal =
    (float)($expenseSummary['dailyTotal'] ?? 0);

$monthlyExpenseTotal =
    (float)($expenseSummary['monthlyTotal'] ?? 0);

$expenseCategories =
    isset($expenseSummary['categories']) &&
    is_array($expenseSummary['categories'])
        ? $expenseSummary['categories']
        : array();

$recentExpenses =
    isset($expenseSummary['recentExpenses']) &&
    is_array($expenseSummary['recentExpenses'])
        ? $expenseSummary['recentExpenses']
        : array();


// =========================================================
// Expense Summary Heading + Overview
// =========================================================

$expenseHtml = '

<br>

<table cellpadding="6" cellspacing="3" border="0" width="100%">

    <tr>

        <td colspan="3">

            <strong style="font-size:13px;color:#101828;">
                Expense Summary
            </strong>

            <span style="font-size:8px;color:#667085;">
                - Daily expense breakdown and transactions
            </span>

        </td>

    </tr>


    <tr>

        <td width="34%"
            bgcolor="#FEF3F2"
            style="border:1px solid #FEE4E2;">

            <span style="font-size:8px;color:#667085;">
                TOTAL EXPENSES
            </span>

            <br>

            <strong style="font-size:14px;color:#101828;">
                ' . money($expenseTotal) . '
            </strong>

        </td>


        <td width="33%"
            bgcolor="#EFF8FF"
            style="border:1px solid #D1E9FF;">

            <span style="font-size:8px;color:#667085;">
                DAILY EXPENSES
            </span>

            <br>

            <strong style="font-size:14px;color:#175CD3;">
                ' . money($dailyExpenseTotal) . '
            </strong>

        </td>


        <td width="33%"
            bgcolor="#F4F3FF"
            style="border:1px solid #E9D7FE;">

            <span style="font-size:8px;color:#667085;">
                MONTHLY EXPENSES
            </span>

            <br>

            <strong style="font-size:14px;color:#6941C6;">
                ' . money($monthlyExpenseTotal) . '
            </strong>

            <br>

            <span style="font-size:7px;color:#667085;">
                ' . $expenseCount . ' expense entries
            </span>

        </td>

    </tr>

</table>


<br>


<table cellpadding="5" cellspacing="3" border="0" width="100%">

    <tr>

        <!-- =========================================
             Category Breakdown
        ========================================== -->

        <td width="50%"
            valign="top"
            style="border:1px solid #E4E7EC;">

            <strong style="font-size:10px;color:#101828;">
                Expense Breakdown
            </strong>

            <br>

            <span style="font-size:8px;color:#667085;">
                By category
            </span>

            <br><br>

            <table cellpadding="5" cellspacing="0"
                   border="1" width="100%"
                   style="border-color:#EAECF0;">

                <tr bgcolor="#F9FAFB">

                    <th width="48%">
                        <strong>Category</strong>
                    </th>

                    <th width="32%" align="right">
                        <strong>Amount</strong>
                    </th>

                    <th width="20%" align="right">
                        <strong>Share</strong>
                    </th>

                </tr>';


// =========================================================
// Category Rows
// =========================================================

if (count($expenseCategories) === 0)
{
    $expenseHtml .= '

        <tr>

            <td colspan="3" align="center"
                style="color:#98A2B3;">

                No expenses recorded.

            </td>

        </tr>';

}
else
{

    foreach ($expenseCategories as $category)
    {

        $categoryAmount =
            (float)($category['amount'] ?? 0);


        $categoryPercentage =
            $expenseTotal > 0
                ? ($categoryAmount / $expenseTotal) * 100
                : 0;


        $expenseHtml .= '

            <tr>

                <td>
                    ' . escapePdfHtml(
                        $category['name'] ?? ''
                    ) . '
                </td>

                <td align="right">
                    ' . money($categoryAmount) . '
                </td>

                <td align="right">
                    ' . percent($categoryPercentage) . '
                </td>

            </tr>';

    }

}


$expenseHtml .= '

            </table>

        </td>


        <!-- =========================================
             Recent Expenses
        ========================================== -->

        <td width="50%"
            valign="top"
            style="border:1px solid #E4E7EC;">

            <strong style="font-size:10px;color:#101828;">
                Recent Expenses
            </strong>

            <br>

            <span style="font-size:8px;color:#667085;">
                Latest recorded expenses
            </span>

            <br><br>

            <table cellpadding="5" cellspacing="0"
                   border="1" width="100%"
                   style="border-color:#EAECF0;">

                <tr bgcolor="#F9FAFB">

                    <th width="40%">
                        <strong>Description</strong>
                    </th>

                    <th width="30%">
                        <strong>Category</strong>
                    </th>

                    <th width="30%" align="right">
                        <strong>Amount</strong>
                    </th>

                </tr>';


// =========================================================
// Recent Expense Rows
// =========================================================

if (count($recentExpenses) === 0)
{
    $expenseHtml .= '

        <tr>

            <td colspan="3" align="center"
                style="color:#98A2B3;">

                No recent expenses.

            </td>

        </tr>';

}
else
{

    foreach ($recentExpenses as $expense)
    {

        $expenseHtml .= '

            <tr>

                <td>
                    ' . escapePdfHtml(
                        $expense['description'] ?? ''
                    ) . '
                </td>

                <td>
                    ' . escapePdfHtml(
                        $expense['category'] ?? ''
                    ) . '
                </td>

                <td align="right">
                    ' . money(
                        $expense['amount'] ?? 0
                    ) . '
                </td>

            </tr>';

    }

}


$expenseHtml .= '

            </table>

        </td>

    </tr>

</table>

<br>
';


$pdf->writeHTML(
    $expenseHtml,
    true,
    false,
    true,
    false,
    ''
);


// =========================================================
// Customers & Credit + Additional Summary
// =========================================================

$html = '
<br><br>
<table cellpadding="5" cellspacing="3" border="0" width="100%">
    <tr>
        <td width="60%" style="border:1px solid #E4E7EC;">
            <strong style="font-size:11px;color:#101828;">Customers &amp; Credit</strong><br><br>
            <table cellpadding="5" cellspacing="0" border="0" width="100%">
                <tr bgcolor="#ECFDF3"><td>Walk-in Sales</td><td align="right"><strong>' . (int)(isset($customerCredit['walkInSales']) ? $customerCredit['walkInSales'] : 0) . '</strong></td></tr>
                <tr><td>Registered Customers</td><td align="right"><strong>' . (int)(isset($customerCredit['registeredCustomers']) ? $customerCredit['registeredCustomers'] : 0) . '</strong></td></tr>
                <tr bgcolor="#FFFAEB"><td>Credit Given Today</td><td align="right"><strong>' . money(isset($customerCredit['creditGivenToday']) ? $customerCredit['creditGivenToday'] : 0) . '</strong></td></tr>
                <tr><td>Credit Collected</td><td align="right"><strong>' . money(isset($customerCredit['creditCollected']) ? $customerCredit['creditCollected'] : 0) . '</strong></td></tr>
                <tr bgcolor="#F4F3FF"><td><strong>Outstanding Customer Credit</strong></td><td align="right"><strong style="color:#6941C6;">' . money(isset($customerCredit['outstandingCredit']) ? $customerCredit['outstandingCredit'] : 0) . '</strong></td></tr>
            </table>
        </td>
        <td width="40%" style="border:1px solid #E4E7EC;">
            <strong style="font-size:11px;color:#101828;">Additional Summary</strong><br><br>
            <table cellpadding="5" cellspacing="0" border="0" width="100%">
                <tr bgcolor="#FEF3F2">
                    <td>Sales Returns<br><span style="font-size:7px;color:#667085;">' . (int)(isset($additional['salesReturns']['count']) ? $additional['salesReturns']['count'] : 0) . ' returned invoices</span></td>
                    <td align="right"><strong>' . money(isset($additional['salesReturns']['amount']) ? $additional['salesReturns']['amount'] : 0) . '</strong></td>
                </tr>
                <tr>
                    <td>Supplier Payments<br><span style="font-size:7px;color:#667085;">' . (int)(isset($additional['supplierPayments']['count']) ? $additional['supplierPayments']['count'] : 0) . ' settlements</span></td>
                    <td align="right"><strong>' . money(isset($additional['supplierPayments']['amount']) ? $additional['supplierPayments']['amount'] : 0) . '</strong></td>
                </tr>
                <tr bgcolor="#F4F3FF">
                    <td>Discounts Given<br><span style="font-size:7px;color:#667085;">' . percent(isset($additional['discounts']['percentage']) ? $additional['discounts']['percentage'] : 0) . ' of gross sales</span></td>
                    <td align="right"><strong>' . money(isset($additional['discounts']['amount']) ? $additional['discounts']['amount'] : 0) . '</strong></td>
                </tr>
            </table>
        </td>
    </tr>
</table>
<br><br>
<table cellpadding="6" cellspacing="0" border="0" width="100%" bgcolor="#F9FAFB">
    <tr>
        <td align="center" style="color:#667085;font-size:8px;">
            Day closing snapshot for <strong style="color:#344054;">' . escapePdfHtml(displayDate($selectedDate)) . '</strong>.
            Values are generated from the same Smart Edge daily-summary calculations used by the dashboard.
        </td>
    </tr>
</table>
';

// =========================================================
// Print Customers & Credit + Additional Summary
// =========================================================

$pdf->writeHTML(
    $html,
    true,
    false,
    true,
    false,
    ''
);


$fileName = 'daily-summary-' . $selectedDate . '.pdf';

// Return PDF content for email attachment
if (isset($_GET['output']) && $_GET['output'] === 'string')
{
    header('Content-Type: application/pdf');
    echo $pdf->Output($fileName, 'S');
    exit;
}

// Normal browser PDF output
$pdf->Output($fileName, 'I');
exit;
