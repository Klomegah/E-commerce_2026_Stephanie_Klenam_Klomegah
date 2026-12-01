<?php

/**
 * classes/OrderEmail.php - the receipt emailed after a verified payment.
 *
 * A failure here must not undo the order. shop_send_mail() returns false
 * instead of throwing, and the payment action still shows the invoice.
 */

require_once __DIR__ . '/../core/mailer.php';

class OrderEmail
{
    /**
     * Email the customer their invoice. $order is the array from getOrderById().
     */
    public static function sendConfirmation(array $order, $toEmail, $toName, $reference = '')
    {
        $toEmail = trim((string) $toEmail);

        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $built = self::compose($order, $toName, $reference);

        return shop_send_mail($toEmail, $toName, $built['subject'], $built['html'], $built['text']);
    }

    /**
     * Email the customer after an admin changes the order status.
     */
    public static function sendStatusUpdate(array $order, $toEmail, $toName)
    {
        $toEmail = trim((string) $toEmail);

        if ($toEmail === '' || !filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $orderId = (int) ($order['order_id'] ?? 0);
        $status  = (string) ($order['order_status'] ?? '');
        $first   = self::firstName($toName);

        $messages = [
            'processing' => [
                'We are preparing your Shoppn order #' . $orderId,
                'Hello ' . $first . ', we are preparing your order. We will email you again when it leaves us.',
            ],
            'shipped' => [
                'Your Shoppn order #' . $orderId . ' is on its way',
                'Hello ' . $first . ', your order has been shipped.',
            ],
            'delivered' => [
                'Your Shoppn order #' . $orderId . ' has been delivered',
                'Hello ' . $first . ', your order has been delivered. We hope you enjoy it.',
            ],
            'paid' => [
                'Your Shoppn order #' . $orderId . ' is marked paid',
                'Hello ' . $first . ', your order is marked as paid.',
            ],
        ];

        if (!isset($messages[$status])) {
            return false;
        }

        [$subject, $intro] = $messages[$status];
        $built = self::compose($order, $toName, '', $subject, $intro);

        return shop_send_mail($toEmail, $toName, $built['subject'], $built['html'], $built['text']);
    }

    /**
     * Subject, HTML, and plain text for one order.
     */
    private static function compose(array $order, $toName, $reference, $subject = null, $intro = null)
    {
        $orderId   = (int) ($order['order_id'] ?? 0);
        $invoice   = (string) ($order['invoice_no'] ?? '');
        $status    = ucfirst(str_replace('_', ' ', (string) ($order['order_status'] ?? 'paid')));
        $firstName = self::firstName($toName);
        $dateLabel = self::dateLabel((string) ($order['order_date'] ?? ''));
        $lines     = self::lines($order['order_details'] ?? []);
        $total     = self::money($lines['total']);
        $orderUrl  = shop_public_url('views/payment_success.php?order_id=' . $orderId);

        if ($subject === null) {
            $subject = 'We received your Shoppn order #' . $orderId;
        }

        $details = [
            ['Order', '#' . $orderId],
            ['Invoice', $invoice],
            ['Date', $dateLabel],
            ['Status', $status],
        ];

        $reference = trim((string) $reference);

        if ($reference !== '') {
            $details[] = ['Payment reference', $reference];
        }

        $details[] = ['Total paid', $total];

        if ($intro === null) {
            $intro = 'Hello ' . $firstName . ', we have received your payment and your order is confirmed. '
                . 'A copy of the invoice is below. You can open it any time from My Orders.';
        }

        $html = self::html($subject, $intro, $lines['rows'], $details, $orderUrl);
        $text = self::text($intro, $lines['rows'], $details, $orderUrl);

        return [
            'subject' => $subject,
            'html'    => $html,
            'text'    => $text,
        ];
    }

    private static function html($subject, $intro, array $rows, array $details, $orderUrl)
    {
        $e = function ($value) {
            return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
        };

        $itemRows = '';

        foreach ($rows as $row) {
            $itemRows .= '<tr>'
                . '<td style="padding:12px 0;border-top:1px solid #d9dee5;color:#1f2933;font-size:14px;">' . $e($row[0]) . '</td>'
                . '<td style="padding:12px 0;border-top:1px solid #d9dee5;color:#1f2933;font-size:14px;font-weight:bold;text-align:right;white-space:nowrap;">' . $e($row[1]) . '</td>'
                . '</tr>';
        }

        $detailRows = '';

        foreach ($details as $detail) {
            $detailRows .= '<tr>'
                . '<td style="padding:8px 0;color:#6b7280;font-size:14px;">' . $e($detail[0]) . '</td>'
                . '<td style="padding:8px 0;color:#1f2933;font-size:14px;font-weight:bold;text-align:right;">' . $e($detail[1]) . '</td>'
                . '</tr>';
        }

        return '<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $e($subject) . '</title></head>
<body style="margin:0;padding:0;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6f9;">
<tr><td align="center" style="padding:32px 16px;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border:1px solid #d9dee5;border-radius:8px;">
    <tr><td style="padding:22px 32px;background:#2d6cdf;border-radius:8px 8px 0 0;">
      <p style="margin:0;font-size:22px;font-weight:bold;color:#ffffff;">Shoppn</p>
    </td></tr>
    <tr><td style="padding:28px 32px 8px;">
      <p style="margin:0 0 8px;font-size:12px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#15803d;">Order confirmed</p>
      <h1 style="margin:0 0 14px;font-size:24px;line-height:1.3;color:#1f2933;">Payment received</h1>
      <p style="margin:0 0 8px;font-size:15px;line-height:1.6;color:#1f2933;">' . $e($intro) . '</p>
    </td></tr>
    <tr><td style="padding:8px 32px 0;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $detailRows . '</table>
    </td></tr>
    <tr><td style="padding:16px 32px 0;">
      <p style="margin:0;font-size:13px;font-weight:bold;letter-spacing:1px;text-transform:uppercase;color:#6b7280;">Items</p>
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0">' . $itemRows . '</table>
    </td></tr>
    <tr><td style="padding:22px 32px 28px;">
      <a href="' . $e($orderUrl) . '" style="display:inline-block;padding:12px 22px;border-radius:6px;background:#2d6cdf;color:#ffffff;font-size:15px;font-weight:bold;text-decoration:none;">View your invoice</a>
      <p style="margin:18px 0 0;font-size:13px;line-height:1.5;color:#6b7280;">If the button does not open, copy this link into your browser:<br>' . $e($orderUrl) . '</p>
    </td></tr>
  </table>
  <p style="margin:16px 0 0;font-size:12px;color:#6b7280;">Shoppn. This email confirms a payment we have already received.</p>
</td></tr>
</table>
</body>
</html>';
    }

    private static function text($intro, array $rows, array $details, $orderUrl)
    {
        $lines = ['Payment received', '', $intro, ''];

        foreach ($details as $detail) {
            $lines[] = $detail[0] . ': ' . $detail[1];
        }

        $lines[] = '';
        $lines[] = 'Items';

        foreach ($rows as $row) {
            $lines[] = $row[0] . ': ' . $row[1];
        }

        $lines[] = '';
        $lines[] = 'View your invoice: ' . $orderUrl;
        $lines[] = '';
        $lines[] = 'Shoppn';

        return implode("\n", $lines);
    }

    private static function lines(array $items)
    {
        $rows  = [];
        $total = 0.0;

        foreach ($items as $item) {
            $title = trim(str_replace(["\r", "\n"], ' ', (string) ($item['product_title'] ?? '')));

            if ($title === '') {
                $title = 'Product';
            }

            $qty      = (int) ($item['qty'] ?? 0);
            $price    = (float) ($item['product_price'] ?? 0);
            $subtotal = $qty * $price;
            $total   += $subtotal;

            $rows[] = [$title . ' × ' . $qty, self::money($subtotal)];
        }

        if ($rows === []) {
            $rows[] = ['No items recorded', self::money(0)];
        }

        return ['rows' => $rows, 'total' => $total];
    }

    private static function firstName($name)
    {
        $name  = trim((string) $name);
        $first = $name === '' ? '' : strtok($name, ' ');

        return is_string($first) && $first !== '' ? $first : 'there';
    }

    private static function dateLabel($date)
    {
        $timestamp = strtotime($date);

        return $timestamp !== false ? date('j M Y', $timestamp) : $date;
    }

    private static function money($amount)
    {
        return 'GH¢ ' . number_format((float) $amount, 2);
    }
}
