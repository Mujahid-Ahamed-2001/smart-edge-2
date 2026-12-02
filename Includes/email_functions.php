
<?php

require_once __DIR__ . '/email_config.php';
require_once dirname(__DIR__) . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;


function send_email($recipient, $subject, $message, $attachments = [], $cc = [], $bcc = [])
{
    try
    {
        $mail = new PHPMailer(true);

        // SMTP Configuration
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_ENCRYPTION;
        $mail->Port       = SMTP_PORT;

        // Sender
        $mail->setFrom(
            SMTP_USERNAME,
            'Next Edge Solutions'
        );

        // Recipient
        $mail->addAddress($recipient);
        if (!empty($cc))
        {
            $ccEmails = is_array($cc) ? $cc : [$cc];

            foreach ($ccEmails as $email)
            {
                $email = trim($email);

                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL))
                {
                    $mail->addCC($email);
                }
            }
        }
        if (!empty($bcc))
        {
            $bccEmails = is_array($bcc) ? $bcc : [$bcc];

            foreach ($bccEmails as $email)
            {
                $email = trim($email);

                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL))
                {
                    $mail->addBCC($email);
                }
            }
        }

        // Email Content
        $mail->isHTML(true);
        $mail->CharSet = 'UTF-8';

        $mail->Subject = $subject;
        $mail->Body    = $message;

        // Plain Text Alternative
        $mail->AltBody = strip_tags(
            str_replace(
                ['<br>', '<br/>', '<br />', '</p>'],
                "\n",
                $message
            )
        );

        // Attachments
        if (!empty($attachments))
        {
            foreach ($attachments as $attachment)
            {
                if (is_string($attachment))
                {
                    if (!file_exists($attachment) || !is_file($attachment))
                    {
                        throw new Exception(
                            'Attachment file not found: ' . basename($attachment)
                        );
                    }

                    $mail->addAttachment($attachment);
                }
                elseif (is_array($attachment) && isset($attachment['path']))
                {
                    $path = $attachment['path'];

                    if (!file_exists($path) || !is_file($path))
                    {
                        throw new Exception(
                            'Attachment file not found: ' . basename($path)
                        );
                    }

                    $name = $attachment['name'] ?? '';

                    if ($name !== '')
                    {
                        $mail->addAttachment($path, $name);
                    }
                    else
                    {
                        $mail->addAttachment($path);
                    }
                }
                elseif ( is_array($attachment) && isset($attachment['content']) && isset($attachment['name']))
                {
                    $mail->addStringAttachment(
                        $attachment['content'],
                        $attachment['name'],
                        'base64',
                        'application/pdf'
                    );
                }
            }
        }

        // Send Email
        $mail->send();

        return [
            'status' => 1,
            'message' => 'Email sent successfully.'
        ];
    }
    catch (\Throwable $e)
    {
        error_log(
            'Email Sending Error: ' . $e->getMessage()
        );

        return [
            'status' => 0,
            'message' => 'Unable to send email.'
        ];
    }
}

?>
