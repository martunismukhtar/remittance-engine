<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transfer Completed</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            line-height: 1.6;
            color: #333;
            max-width: 600px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background-color: #4CAF50;
            color: white;
            padding: 20px;
            text-align: center;
            border-radius: 5px 5px 0 0;
        }
        .content {
            background-color: #f9f9f9;
            padding: 30px;
            border: 1px solid #ddd;
            border-top: none;
            border-radius: 0 0 5px 5px;
        }
        .success-icon {
            font-size: 48px;
            text-align: center;
            margin: 20px 0;
        }
        .details {
            background-color: white;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
            border: 1px solid #e0e0e0;
        }
        .detail-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #eee;
        }
        .detail-row:last-child {
            border-bottom: none;
        }
        .label {
            font-weight: bold;
            color: #666;
        }
        .value {
            color: #333;
        }
        .amount {
            font-weight: bold;
            color: #4CAF50;
        }
        .fee {
            color: #f44336;
        }
        .footer {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            color: #999;
            font-size: 12px;
        }
        .button {
            display: inline-block;
            background-color: #4CAF50;
            color: white;
            padding: 12px 24px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>✓ Transfer Completed Successfully!</h1>
    </div>

    <div class="content">
        <div class="success-icon">✅</div>

        <p>Dear User,</p>

        <p>Your money transfer has been completed successfully. The funds have been sent to <strong>{{ $receiverName }}</strong>.</p>

        <div class="details">
            <h3 style="margin-top: 0; color: #4CAF50;">Transaction Details</h3>

            <div class="detail-row">
                <span class="label">Transaction Reference:</span>
                <span class="value">{{ $transactionReference }}</span>
            </div>

            <div class="detail-row">
                <span class="label">Transfer Reference:</span>
                <span class="value">#{{ $transferReference }}</span>
            </div>

            <div class="detail-row">
                <span class="label">From Currency:</span>
                <span class="value">{{ $fromCurrency }}</span>
            </div>

            <div class="detail-row">
                <span class="label">To Currency:</span>
                <span class="value">{{ $toCurrency }}</span>
            </div>

            <div class="detail-row">
                <span class="label">Amount Sent:</span>
                <span class="value amount">{{ number_format($fromAmount, 2) }} {{ $fromCurrency }}</span>
            </div>

            <div class="detail-row">
                <span class="label">Amount Received:</span>
                <span class="value amount">{{ number_format($toAmount, 2) }} {{ $toCurrency }}</span>
            </div>

            <div class="detail-row">
                <span class="label">Exchange Rate:</span>
                <span class="value">{{ number_format($exchangeRate, 6) }}</span>
            </div>

            <div class="detail-row">
                <span class="label">Transaction Fee:</span>
                <span class="value fee">{{ number_format($fee, 2) }} {{ $fromCurrency }}</span>
            </div>

            <div class="detail-row">
                <span class="label">Date & Time:</span>
                <span class="value">{{ \Carbon\Carbon::parse($createdAt)->format('M d, Y - H:i:s') }}</span>
            </div>
        </div>

        <p style="text-align: center; margin: 30px 0;">
            <strong>Total Deducted: {{ number_format($fromAmount + $fee, 2) }} {{ $fromCurrency }}</strong>
        </p>

        <p style="font-size: 12px; color: #999;">
            Please keep this email for your records. If you have any questions or concerns about this transaction, please contact our support team.
        </p>
    </div>

    <div class="footer">
        <p>This is an automated email. Please do not reply.</p>
        <p>&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
    </div>
</body>
</html>
