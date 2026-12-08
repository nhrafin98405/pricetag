<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Email Preferences | PriceTag</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px 15px;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f4f6f9;
            font-family: Arial, Helvetica, sans-serif;
            color: #333;
        }

        .unsubscribe-card {
            width: 100%;
            max-width: 520px;
            padding: 40px 30px;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0, 0, 0, 0.07);
            text-align: center;
        }

        .unsubscribe-card h1 {
            margin: 0 0 15px;
            font-size: 25px;
        }

        .unsubscribe-card p {
            color: #666;
            line-height: 1.7;
            margin-bottom: 22px;
        }

        .unsubscribe-card button {
            border: 0;
            border-radius: 6px;
            padding: 12px 24px;
            background: #dc3545;
            color: #fff;
            font-size: 15px;
            cursor: pointer;
        }

        .unsubscribe-card button:hover {
            background: #bb2d3b;
        }

        .brand {
            margin-top: 28px;
            color: #888;
            font-size: 13px;
        }

        .success {
            color: #198754 !important;
        }
    </style>
</head>

<body>

    <div class="unsubscribe-card">

        @if (!empty($unsubscribed))
        <h1 class="success">Unsubscribe Successful</h1>

        <p>
            Your email address has been unsubscribed from
            PriceTag promotional emails.
        </p>

        <p>
            You will no longer receive promotional campaigns
            unless you subscribe again.
        </p>

        @elseif ($alreadyUnsubscribed)
        <h1>Email Preferences</h1>

        <p>
            This email address is already unsubscribed from
            PriceTag promotional emails, or its subscription
            is no longer available.
        </p>

        @else
        <h1>Unsubscribe from Promotional Emails?</h1>

        <p>
            Please confirm if you want to stop receiving
            promotional emails and marketing updates from PriceTag.
        </p>

        <form method="POST" action="{{ request()->fullUrl() }}">
            @csrf

            <button type="submit">
                Confirm Unsubscribe
            </button>
        </form>
        @endif

        <div class="brand">
            PriceTag
        </div>

    </div>

</body>

</html>