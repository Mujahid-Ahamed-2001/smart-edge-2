<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if ((isset($_COOKIE['LogedInToMblind']) && isset($_COOKIE['cid'])) || (isset($_POST['user_id']) && isset($_POST['quote_no']))) {

        if (isset($_COOKIE['LogedInToMblind']) && isset($_COOKIE['cid'])) {
            $userid = $_COOKIE['LogedInToMblind'];
            $cid = $_COOKIE['cid'];
        }

        if (isset($_POST['user_id']) && isset($_POST['quote_no'])) {
            $userid = $_POST['user_id'];
            $cid = $_POST['quote_no'];
        }

        include('/var/www/vhosts/blinq.com.au/control.blinq.com.au/scripts/connect.php');
        include("../connect.php");

        $query_1 = "SELECT first_name, last_name, account FROM blinq_users WHERE id = ?";

        $stmt_1 = $mysqli->prepare($query_1);
        $stmt_1->bind_param('i', $userid);
        $stmt_1->execute();
        $stmt_1->bind_result($user_first_name, $user_last_name, $account);
        $stmt_1->fetch();
        $stmt_1->close();
        $mysqli->close();

        $doc_type = filter_input(INPUT_POST, 'doc_type'); // Doc name now
        $send_as = filter_input(INPUT_POST, 'send_as');

        if (isset($_POST['user_id']) && isset($_POST['quote_no'])) {

            $doc = file_get_contents('https://clients.blinq.com.au/' . $account . '/print/' . $doc_type . '-' . $cid . '-1?email=true');
        } else {

            $doc = file_get_contents('https://clients.blinq.com.au/' . $account . '/print/' . $doc_type . '?email=true');
        }


        // if ($doc_type === 'invoice') {
        if (substr($doc_type, 0, strlen('invoice')) === 'invoice') {
            $doc_no = 'INV' . preg_replace('/[^0-9]/', '', $cid);
            // $doc_name = $doc_type . '-' . $doc_no . '.pdf';
            $doc_name = $doc_type . '.pdf';
            $doc_header = 'Invoice';
            $subject =  " | Invoice (" . $doc_no . ") on - " . date('d/m/Y');
            // } else if ($doc_type === 'receipt') {
        } else if (substr($doc_type, 0, strlen('receipt')) === 'receipt') {
            $doc_no = 'R' . preg_replace('/[^0-9]/', '', $cid);
            // $doc_name = $doc_type . '-' . $doc_no . '.pdf';
            $doc_name = $doc_type . '.pdf';
            $doc_header = 'Receipt';
            $subject =  " | Receipt (" . $doc_no . ") on - " . date('d/m/Y');
            // } else if ($doc_type === 'office') {
        } else if (substr($doc_type, 0, strlen('office')) === 'office') {
            $doc_no = $cid;
            // $doc_name = $doc_type . '-' . $doc_no . '.pdf';
            $doc_name = $doc_type . '.pdf';
            $doc_header = 'Office Quote';
            $subject =  " | Quote (" . $doc_no . ") on - " . date('d/m/Y');
            // } else if ($doc_type === 'customer') {
        } else if (substr($doc_type, 0, strlen('customer')) === 'customer') {
            $doc_no = $cid;
            // $doc_name = $doc_type . '-' . $doc_no . '.pdf';
            $doc_name = $doc_type . '.pdf';
            $doc_header = 'Customer Quote';
            $subject =  " | Quote (" . $doc_no . ") on - " . date('d/m/Y');
            // } else if ($doc_type === 'check-measure') {
        } else if (substr($doc_type, 0, strlen('check-measure')) === 'check-measure') {
            $doc_no = 'CM' . preg_replace('/[^0-9]/', '', $cid);
            // $doc_name = $doc_type . '-' . $doc_no . '.pdf';
            $doc_name = $doc_type . '.pdf';
            $doc_header = 'Check Measure';
            $subject =  " | Check Measure (" . $doc_no . ") on - " . date('d/m/Y');
            // } else if ($doc_type === 'installer') {
        } else if (substr($doc_type, 0, strlen('installer')) === 'installer') {
            $doc_no = 'I' . preg_replace('/[^0-9]/', '', $cid);
            // $doc_name = $doc_type . '-' . $doc_no . '.pdf';
            $doc_name = $doc_type . '.pdf';
            $doc_header = 'Installer';
            $subject =  " | Installer (" . $doc_no . ") on - " . date('d/m/Y');
        } else {
            die('Please select a document type');
        }

        $query_2 = mysql_query("SELECT business_name, business_contact_person, business_contact_person_designation, business_address_1, business_address_2, business_suburb, business_postcode, business_country, business_email, business_web, business_phone, business_mobile, business_fax, business_abn, from_email, from_email_name, cc_email, bcc_email, default_email_wording, sms_senders_mobile_no FROM profile WHERE 1") or die(mysql_error());
        $get_profile_details = mysql_fetch_array($query_2);

        $business_name = $get_profile_details['business_name'];
        $business_contact_person = $get_profile_details['business_contact_person'];
        $business_contact_person_designation = $get_profile_details['business_contact_person_designation'];
        $business_address_1 = $get_profile_details['business_address_1'];
        $business_address_2 = $get_profile_details['business_address_2'];
        $business_suburb = $get_profile_details['business_suburb'];
        $business_postcode = $get_profile_details['business_postcode'];
        $business_country = $get_profile_details['business_country'];
        $business_email = $get_profile_details['business_email'];
        $business_web = $get_profile_details['business_web'];
        $business_phone = $get_profile_details['business_phone'];
        $business_mobile = $get_profile_details['business_mobile'];
        $business_fax = $get_profile_details['business_fax'];
        $business_abn = $get_profile_details['business_abn'];
        $from_email = $get_profile_details['from_email'];
        $from_email_name = $cid . ' ' . $get_profile_details['from_email_name'];
        $cc_email = $get_profile_details['cc_email'];
        $bcc_email = $get_profile_details['bcc_email'];
        $default_email_wording = nl2br($get_profile_details['default_email_wording']);
        $sms_senders_mobile_no = nl2br($get_profile_details['sms_senders_mobile_no']);

        $business_address = $business_address_1 . ' ' . $business_address_2 . ' ' . $business_postcode . ' ' . $business_suburb;

        $query_3 = mysql_query("SELECT q_name_2, q_email, q_phone FROM quotes WHERE quote_no = '$cid'") or die(mysql_error());

        $get_quotes = mysql_fetch_array($query_3);
        $customer_name = $get_quotes['q_name_2'];
        $customer_email = $get_quotes['q_email'];
        $customer_phone = $get_quotes['q_phone'];

        $attachment = filter_input(INPUT_POST, 'attachment');
        $message = filter_input(INPUT_POST, 'message');
        // $message = nl2br(trim(preg_replace("/[[:blank:]]+/", " ", $message)));
        $message = preg_replace('/[^(\x20-\x7F)\x0A\x0D]*/', '', $message);
        $story_text = addslashes($message);

        $date = filter_input(INPUT_POST, 'date');
        $time = filter_input(INPUT_POST, 'time');
        $send_as = filter_input(INPUT_POST, 'send_as');

        $newTime = str_replace(' ', '%20', $time);
        $quote_no = $cid;
        $submitted_name = $user_first_name;
        $created_date = date("Y-m-d");

        if (!empty($message)) {
            $query_4 = mysql_query("INSERT INTO quote_stories VALUES (null, '$quote_no', '$submitted_name', '$created_date', '$story_text', '$userid')") or die(mysql_error());
        }

        if ($send_as === "as-email" || $send_as==="as-email-schedule") {
            if(isset($customer_email) && !empty($customer_email))
            {
                $email_body = str_replace(
                    ["[Customer name]"],
                    [$customer_name],
                    $message
                );
                $message_customer = '<html>'
                . '<head>'
                . '</head>'
                . '<body style="font-family: Arial, Helvetica, sans-serif;font-size: 12px;">'
                . '<center>'
                . '<table width="510" height="510" border="0" align="center" cellpadding="0" cellspacing="0" style="border:solid 1px #000; font-family: Arial, Helvetica, sans-serif;font-size: 12px; padding:5px;">'
                . '<tr>'
                . '<td width="540" height="151" valign="top" style="font-family: Arial, Helvetica, sans-serif;font-size: 12px;color: #717275;"><blockquote>'
                . '<p>'
                . '<br>'
                . '<img src="http://clients.blinq.com.au/' . $account . '/profile/banner.php?quote_no=' . $cid . '&user_id=' . $userid . '&ref=quote_email_viewed&doc_type=' . $doc_type . '&id=' . uniqid() . '" alt="' .  '" width="510" style="display:block"><br>'
                . '<br>'
                . 'Address: ' . $business_address . '<br>'
                . 'Phone: ' . $business_phone . '</p>'
                . '</blockquote>' . '</td>'
                . '</tr>'
                . '<tr>'
                . '<td height="103" valign="middle" style="font-family: Arial, Helvetica, sans-serif;font-size: 12px;color: #000;">'
                . '<blockquote>' . $default_email_wording . '</blockquote>'
                . '<blockquote>' . $email_body . '</blockquote>'
                . '</td>'
                . '</tr>'
                . '<tr>'
                . '<td height="77" align="left" valign="middle" style="font-family: Arial, Helvetica, sans-serif;font-size: 12px;color: #000;">'
                . '<blockquote>'
                . '<p>If you have any questions or concerns regarding your ' . $doc_type . ', please contact us on ' . $business_phone . ' or ' . $from_email . '</p>'
                . '</blockquote>' . '</td>'
                . '</tr>'
                . '<tr>'
                . '<td height="177" style="font-family: Arial, Helvetica, sans-serif;font-size: 10px;color: #717275;">'
                . '<blockquote>'
                . '<p>IMPORTANT.<br>'
                . 'This email and all its attachments are intended solely for the named addressee. It is private and confidential and may contain legally privileged material.<br>'
                . 'If you receive it in error, please advise by return email. Once you have notified us, you should delete it from your system and destroy any copies that you may have made. This email and all its attachments may be subject to copyright. No part of it may be reproduced, adapted or transmitted without the written consent of the copyright owner. Emails may be interfered with or contain computer viruses. No warranty or indemnity is provided in relation to any damage that may be caused due to these matters.</p>'
                . '</blockquote>' . '</td>'
                . '</tr>'
                . '</table>'
                . '</center>'
                . '</body>'
                . '</html>';
                $business_code = explode('-', $account);
                $business_code_x = end($business_code);
                $system_email = $cid . '-' . $business_code_x . '@blinq.com.au';

                //$story_email = 'fu2c-' . $quote_no . '-' . $user_id . '-' . $user_account . '@story.blinq.com.au'; // fu2c = from user to client
                $story_email = 'fu2c-' . $cid . '-' . $userid . '-' . $account . '@story.blinq.com.au'; // fu2c = from user to client
                if(isset($_POST["index"]) && count($_POST["index"]) > 0)
                {

                    // Get user's timezone from the form
                    // $userTimezone = !empty($_POST['timezone']) ? $_POST['timezone'] : 'UTC';
                    for ($i=0; $i < count($_POST['index']); $i++) 
                    { 
                        $days= isset($_POST["noDays"][$i]) ? $_POST["noDays"][$i] : 1;
                        $date = new DateTime();

                        // Add days to today
                        $date->modify("+{$days} days");

                        // Assign to another variable
                        $new_message = $_POST["mail_quote_body"][$i];
                        $dateToStop = $date->format('Y-m-d');

                        $email_body = str_replace(
                            ["[Customer name]"],
                            [$customer_name],
                            $new_message
                        );

                        $email_body = '<html>'
                        . '<head>'
                        . '</head>'
                        . '<body style="font-family: Arial, Helvetica, sans-serif;font-size: 12px;">'
                        . '<center>'
                        . '<table width="510" height="510" border="0" align="center" cellpadding="0" cellspacing="0" style="border:solid 1px #000; font-family: Arial, Helvetica, sans-serif;font-size: 12px; padding:5px;">'
                        . '<tr>'
                        . '<td width="540" height="151" valign="top" style="font-family: Arial, Helvetica, sans-serif;font-size: 12px;color: #717275;"><blockquote>'
                        . '<p>'
                        . '<br>'
                        . '<img src="http://clients.blinq.com.au/' . $account . '/profile/banner.php?quote_no=' . $cid . '&user_id=' . $userid . '&ref=quote_email_viewed&doc_type=' . $doc_type . '&id=' . uniqid() . '" alt="' .  '" width="510" style="display:block"><br>'
                        . '<br>'
                        . 'Address: ' . $business_address . '<br>'
                        . 'Phone: ' . $business_phone . '</p>'
                        . '</blockquote>' . '</td>'
                        . '</tr>'
                        . '<tr>'
                        . '<td height="103" valign="middle" style="font-family: Arial, Helvetica, sans-serif;font-size: 12px;color: #000;">'
                        . '<blockquote>' . $default_email_wording . '</blockquote>'
                        . '<blockquote>' . $email_body . '</blockquote>'
                        . '</td>'
                        . '</tr>'
                        . '<tr>'
                        . '<td height="77" align="left" valign="middle" style="font-family: Arial, Helvetica, sans-serif;font-size: 12px;color: #000;">'
                        . '<blockquote>'
                        . '<p>If you have any questions or concerns regarding your ' . $doc_type . ', please contact us on ' . $business_phone . ' or ' . $from_email . '</p>'
                        . '</blockquote>' . '</td>'
                        . '</tr>'
                        . '<tr>'
                        . '<td height="177" style="font-family: Arial, Helvetica, sans-serif;font-size: 10px;color: #717275;">'
                        . '<blockquote>'
                        . '<p>IMPORTANT.<br>'
                        . 'This email and all its attachments are intended solely for the named addressee. It is private and confidential and may contain legally privileged material.<br>'
                        . 'If you receive it in error, please advise by return email. Once you have notified us, you should delete it from your system and destroy any copies that you may have made. This email and all its attachments may be subject to copyright. No part of it may be reproduced, adapted or transmitted without the written consent of the copyright owner. Emails may be interfered with or contain computer viruses. No warranty or indemnity is provided in relation to any damage that may be caused due to these matters.</p>'
                        . '</blockquote>' . '</td>'
                        . '</tr>'
                        . '</table>'
                        . '</center>'
                        . '</body>'
                        . '</html>';

                        // Output
                        // echo "After {$days} days: " . $newDate;
                        $story_id=1;
                        $quote_id = $cid;
                        $quote_no = $cid;
                        $q_mobile="0";
                        $subject="";
                        $NoInterval=$days;
                        $query_6= mysql_query("INSERT INTO `email_cronjob`(`status`, `story_id`, `quote_id`, `quote_no`, `quote_email`, `quote_mobile`, `from_email`,`subject`, `body`, `interval_days`, `end_date`, `type`, `created_date`, `created_by`, `follow_up`) VALUES ('1','$story_id','$quote_id', '$quote_no','$customer_email','$q_mobile','$story_email','$subject','$email_body','$NoInterval','$dateToStop','1', now(), '$userid', '1')") or die(mysql_error());
                        $story_text_3 = "<div style='display:flex; width:100%;'>
                                            <div style='width:50%;'>
                                                <h1>This email has been scheduled</h1>
                                            </div>
                                            <div style='width:50%; text-align:right;'>
                                                <span>".$dateToStop."</span>
                                            </div>
                                        </div>
                                        <br>".$_POST["mail_quote_body"][$i];
                        $story_text_3_esc = mysql_real_escape_string($story_text_3);
                        $query_2 = mysql_query("INSERT INTO quote_stories VALUES(null, '$quote_no', '$submitted_name', '$created_date', '$story_text_3_esc', '$userid')") or die(mysql_error()); 
                        
                    }
                }

                include '/var/www/vhosts/blinq.com.au/php-email-client/phpmailer/PHPMailerAutoload.php'; // create_phpmailer() inside
                $mail = create_phpmailer();

                // $mail->SMTPDebug = 1; // 0, 1, 2

                //From email address and name
                //$mail->From = $system_email;
                $mail->From = $story_email;
                //$mail->From = $from_email;
                $mail->FromName = $from_email_name;

                //To address and name
                $mail->addAddress($customer_email, $customer_name); // Customer email
                //Address to which recipient will reply
                $mail->addReplyTo($story_email, $from_email_name);

                //CC and BCC
                $cc_email_array = explode(',', $cc_email);
                foreach ($cc_email_array as $cc_email_address) {
                    if (!empty($cc_email_address)) {
                        $mail->addCC($cc_email_address);
                    }
                }

                $bcc_email_array = explode(',', $bcc_email);
                foreach ($bcc_email_array as $bcc_email_address) {
                    if (!empty($bcc_email_address)) {
                        $mail->addBCC($bcc_email_address);
                    }
                }

                //Send HTML or Plain Text email
                $mail->isHTML(true);

                $mail->Subject = $business_name . $subject;
                $mail->Body = $message_customer;
                //$mail->addAttachment('../quote/customer-copy-' . $cid . '.pdf');
                $mail->addStringAttachment($doc, $doc_name);

                $query_4_1 = mysql_query("SELECT id, file, DATE_FORMAT(date_time, '%d/%m/%Y') AS date FROM quote_attachments WHERE quote_no = '$quote_no'");

                while ($get_quote_attachments = mysql_fetch_array($query_4_1)) {
                    $attachment_file = $get_quote_attachments['file'];
                    if (file_exists('../../quote-attachments/' . $attachment_file)) {
                        $mail->addAttachment('../../quote-attachments/' . $attachment_file);
                    }

                                            // if ((file_exists('../../quote-attachments/' . $attachment_file)) === false) {
                                            //         die("Attachment generation failed");
                                            //     }else{
                                            //         die(file_exists('../../quote-attachments/' . $attachment_file));
                                            //     }
                }

                $att_file = "../../email-attachments/" . $attachment;




                if (file_exists($att_file)) {
                    $mail->addAttachment($att_file);
                }

                //$mail->AltBody = "";

                $mail->XMailer = ' ';

                if ($mail->send()) {

                    echo '1'; // Success
                    $query_5 = mysql_query("UPDATE quotes SET email_status = 1 WHERE quote_no = '$cid'") or die(mysql_error());

                    //$story_text = '<span style="color:#ed1e24;">Quote emailed at ' . date("h:i:s A") . '</span>';
                    $story_text = $doc_header . ' emailed at ' . date("h:i:s A");
                    $query_4 = mysql_query("INSERT INTO quote_stories VALUES (null, '$quote_no', '$submitted_name', '$created_date', '$story_text', '$userid')") or die(mysql_error());
                } else {
                    echo $mail->ErrorInfo . "\r\n";
                    echo '0'; // Error
                }
            }
            else
            {
                echo "0 ";
                echo "No Email Address Found";
            }
                
            

            

            
        }

        if ($send_as === "as-sms"  || $send_as === "as-sms-schedule") {

            $url = "https://clients.blinq.com.au/" . $account . "/profile/logo.php?ref=sms_quote&doc_type=" . $doc_type . "&user_id=" . $userid . "&account=" . $account . "&quote_no=" . $cid . '&id=' . uniqid();
            $sms_text = substr(strip_tags(trim($message)), 0, 130);
            // $quote_link = file_get_contents("http://tinyurl.com/api-create.php?url=" . $url);

            include_once __DIR__ . '/../ticket/functions/tinyurl.php'; // tinyurl($link)
            $quote_link = shorten_url($url);



            // include('/var/www/vhosts/blinq.com.au/smsbroadcast-php-sdk/send.php');

            $query_1 = mysql_query("SELECT q_mobile FROM quotes WHERE quote_no = '$cid'") or die(mysql_error());
            $get_quote_details = mysql_fetch_array($query_1);

            $q_mobile = $get_quote_details['q_mobile'];

            $destination = preg_replace("/[^0-9]/", "", $q_mobile); //Multiple numbers can be entered, separated by a comma
            // $source = $sms_senders_mobile_no;
            $text = $sms_text . " " . $quote_link;
            // $ref = $cid;
            if(!empty($q_mobile))
            {
                include_once __DIR__ . '/../ticket/functions/sms.php';
                $sms_result = send_sms($destination, $sms_senders_mobile_no, $text, $ref = '');
                if(isset($_POST["index"]) && count($_POST["index"]) > 0)
                {
                    // Get user's timezone from the form
                    // $userTimezone = !empty($_POST['timezone']) ? $_POST['timezone'] : 'UTC';
                    for ($i=0; $i < count($_POST['index']); $i++) 
                    { 
                        $days= isset($_POST["noDays"][$i]) ? $_POST["noDays"][$i] : 1;
                        $date = new DateTime();

                        // Add days to today
                        $date->modify("+{$days} days");

                        // Assign to another variable
                        $new_message = $_POST["mail_quote_body"][$i];
                        $dateToStop = $date->format('d/m/Y');

                        $email_body = str_replace(
                            ["[Customer name]"],
                            [$customer_name],
                            $new_message
                        );

                        // Output
                        // echo "After {$days} days: " . $newDate;
                        $story_id=1;
                        $quote_id = $cid;
                        $quote_no = $cid;
                        $subject="";
                        $NoInterval=$days;
                        $q_email="";
                        $story_email="";
                        $query_6= mysql_query("INSERT INTO `email_cronjob`(`status`, `story_id`, `quote_id`, `quote_no`, `quote_email`, `quote_mobile`, `from_email`,`subject`, `body`, `interval_days`, `end_date`, `type`, `created_date`, `created_by`, `follow_up`) VALUES ('1','$story_id','$quote_id', '$quote_no','$q_email','$destination','$sms_senders_mobile_no','$subject','$text','$NoInterval','$dateToStop','2', now(), '$userid', '1')") or die(mysql_error());
                        $story_text_3 = "<div style='display:flex; width:100%;'>
                                                    <div style='width:50%;'>
                                                        <h1>This sms has been scheduled</h1>
                                                    </div>
                                                    <div style='width:50%; text-align:right;'>
                                                        <span>".$dateToStop."</span>
                                                    </div>
                                                </div>
                                                <br>".$_POST["mail_quote_body"][$i];
                        $story_text_3_esc = mysql_real_escape_string($story_text_3);
                        $query_2 = mysql_query("INSERT INTO quote_stories VALUES(null, '$quote_no', '$submitted_name', '$created_date', '$story_text_3_esc', '$userid')") or die(mysql_error());  

                    }
                }
                if ($sms_result[0] == 'AU') {

                    // SMS Broadcast
                    $message_data = $sms_result[1];

                    if ($message_data[0] == "OK") {

                        $story_text = '<span style="color:#27AE60;">Quote SMS at ' . date("h:i:s A") . '</span>';
                        $story_text = $doc_header . ' SMS at ' . date("h:i:s A");
                        $query_4 = mysql_query("INSERT INTO quote_stories VALUES (null, '$quote_no', '$submitted_name', '$created_date', '$story_text', '$userid')") or die(mysql_error());
                        echo '1';

                    } elseif ($message_data[0] == "BAD") {
                        echo "The message to " . $message_data[1] . " was NOT successful. Reason: " . $message_data[2] . "\n";
                        // print json_encode(array(2, "Error:" . $message_data[1]));
                    } elseif ($message_data[0] == "ERROR") {
                        echo "There was an error with this request. Reason: " . $message_data[1] . "\n";
                        // print json_encode(array(2, "Error:" . $message_data[1]));
                    }
                } else {
                    print json_encode(array(1, "SMS sent successfully."));
                }
            }
            else
            {
                echo "0 ";
                echo "No Mobile No Found";
            }
            
            
            

            // $content = 'username=' . rawurlencode($username) .
            //     '&password=' . rawurlencode($password) .
            //     '&to=' . rawurlencode($destination) .
            //     '&from=' . rawurlencode($source) .
            //     '&message=' . rawurlencode($text) .
            //     '&ref=' . rawurlencode($ref);

            // $smsbroadcast_response = sendSMS($content);
            // $response_lines = explode("\n", $smsbroadcast_response);

            // foreach ($response_lines as $data_line) {
            //     $message_data = "";
            //     $message_data = explode(':', $data_line);

            //     if ($message_data[0] == "OK") {
            //         //echo "The message to " . $message_data[1] . " was successful, with reference " . $message_data[2] . "\n";
            //         //print json_encode(array(1, "Email sent successfully."));
            //         //                    $story_text = '<span style="color:#27AE60;">Quote SMS at ' . date("h:i:s A") . '</span>';
            //         $story_text = $doc_header . ' SMS at ' . date("h:i:s A");
            //         $query_4 = mysql_query("INSERT INTO quote_stories VALUES (null, '$quote_no', '$submitted_name', '$created_date', '$story_text', '$userid')") or die(mysql_error());
            //         echo '1';
            //     } elseif ($message_data[0] == "BAD") {
            //         echo '0';
            //         echo "The message to " . $message_data[1] . " was NOT successful. Reason: " . $message_data[2] . "\n";
            //         //print json_encode(array(2, "Error:" . $message_data[1]));
            //     } elseif ($message_data[0] == "ERROR") {
            //         echo '0';
            //         echo "There was an error with this request. Reason: " . $message_data[1] . "\n";
            //         //print json_encode(array(2, "Error:" . $message_data[1]));
            //     }
            // }
        }

        mysql_close($conn);
    }
}
