<?php

/**
 * Email settings for the order confirmation sent after payment.
 *
 * Copy this file to mail_config.php (in this same core folder) and fill in
 * the Gmail address and app password of the Shoppn account that sends the emails.
 * mail_config.php is ignored by Git, so the password is never committed.
 *
 * Gmail app password: turn on 2-Step Verification for the Google account, then
 * create one at https://myaccount.google.com/apppasswords (16 letters, spaces
 * are stripped automatically).
 *
 * With Gmail, MAIL_FROM must be the same address as SMTP_USER.
 */

/* Set to false to stop sending emails. The order is still saved. */

define('MAIL_ENABLED', true);

define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'your.shoppn.account@gmail.com');
define('SMTP_PASS', '');

define('MAIL_FROM', 'your.shoppn.account@gmail.com');
define('MAIL_FROM_NAME', 'Shoppn');

/* Where customer replies go. */
define('MAIL_REPLY_TO', 'your.shoppn.account@gmail.com');

/* Live shop address used for links inside the email. No trailing slash.
   Example: https://yourname.infinityfreeapp.com/shoppn
   Leave empty while the shop only runs on this computer. */
define('MAIL_PUBLIC_URL', '');

/* Uncomment to write emails to a file instead of sending them. Useful on
   XAMPP before the Gmail app password is filled in. */
// define('MAIL_DEV_LOG', __DIR__ . '/../error/mail.log');
