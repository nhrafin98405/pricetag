<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $emailHeading }}</title>
</head>

<body style="margin:0; padding:0; background-color:#f4f5f7; font-family:Arial,Helvetica,sans-serif;">

    <table width="100%" cellpadding="0" cellspacing="0" border="0"
        style="background-color:#f4f5f7; padding:35px 12px;">

        <tr>
            <td align="center">

                <table width="600" cellpadding="0" cellspacing="0" border="0"
                    style="max-width:600px; width:100%; background:#ffffff; border-radius:10px; overflow:hidden;">

                    <tr>
                        <td style="background:#171717; padding:28px 30px; text-align:center;">
                            <h1 style="margin:0; color:#ffffff; font-size:25px; letter-spacing:1px;">
                                PriceTag
                            </h1>
                            <p style="margin:8px 0 0; color:#d1d5db; font-size:12px;">
                                Membership Notification
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:35px 30px; color:#333333;">

                            <h2 style="margin:0 0 20px; font-size:23px; color:#222222;">
                                {{ $emailHeading }}
                            </h2>

                            <p style="font-size:15px; line-height:1.7;">
                                Hello {{ $customerName }},
                            </p>

                            <p style="font-size:15px; line-height:1.7;">
                                {{ $reminderMessage }}
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0"
                                style="margin:25px 0; background:#f8f8f8; border:1px solid #eeeeee; border-radius:7px;">

                                <tr>
                                    <td style="padding:15px 18px; font-size:14px; color:#666666;">
                                        Membership Tier
                                    </td>
                                    <td align="right" style="padding:15px 18px; font-size:14px; font-weight:bold; color:#222222;">
                                        {{ $tierName }}
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:15px 18px; font-size:14px; color:#666666; border-top:1px solid #eeeeee;">
                                        Expiry Date
                                    </td>
                                    <td align="right" style="padding:15px 18px; font-size:14px; font-weight:bold; color:#222222; border-top:1px solid #eeeeee;">
                                        {{ $expiryDate }}
                                    </td>
                                </tr>

                                <tr>
                                    <td style="padding:15px 18px; font-size:14px; color:#666666; border-top:1px solid #eeeeee;">
                                        Membership Status
                                    </td>
                                    <td align="right" style="padding:15px 18px; font-size:14px; font-weight:bold; border-top:1px solid #eeeeee; color:{{ $isExpired ? '#dc2626' : '#15803d' }};">
                                        {{ $isExpired ? 'Expired' : 'Active' }}
                                    </td>
                                </tr>

                            </table>

                            <p style="font-size:14px; line-height:1.7; color:#555555;">
                                {{ $isExpired
                                    ? 'You may contact our support team for assistance with membership renewal.'
                                    : 'Thank you for being a valued PriceTag member.' }}
                            </p>

                            <p style="font-size:14px; line-height:1.7; margin-top:28px;">
                                Best regards,<br>
                                <strong>PriceTag Team</strong>
                            </p>

                        </td>
                    </tr>

                    <tr>
                        <td style="background:#f8f8f8; padding:20px 25px; text-align:center; border-top:1px solid #eeeeee;">

                            <p style="margin:0; font-size:12px; color:#888888; line-height:1.6;">
                                This is a transactional membership notification.<br>
                                You are receiving this email because you have a PriceTag membership.
                            </p>

                            <p style="margin:12px 0 0; font-size:12px; color:#aaaaaa;">
                                &copy; {{ date('Y') }} PriceTag. All rights reserved.
                            </p>

                        </td>
                    </tr>

                </table>

            </td>
        </tr>

    </table>

</body>

</html>