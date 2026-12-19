<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Pricetag</title>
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
                                Pricetag
                            </h1>
                            <p style="margin:8px 0 0; color:#d1d5db; font-size:12px;">
                                Welcome to Pricetag
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:35px 30px; color:#333333;">

                            <h2 style="margin:0 0 20px; font-size:23px; color:#222222;">
                                Welcome to Pricetag!
                            </h2>

                            <p style="font-size:15px; line-height:1.7;">
                                Hello {{ $customerName }},
                            </p>

                            <p style="font-size:15px; line-height:1.7;">
                                Thank you for creating your Pricetag account.
                                We are delighted to welcome you to our community.
                            </p>

                            <h3 style="margin:25px 0 12px; font-size:18px; color:#222222;">
                                Complete Your Membership Preference
                            </h3>

                            <p style="font-size:15px; line-height:1.7;">
                                Pricetag offers membership benefits and exclusive
                                privileges to eligible customers. To become eligible
                                for membership assignment and upgrades, you must
                                enable <strong>Membership Opt-in</strong> from your
                                account settings.
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0"
                                style="margin:22px 0; background:#f8f8f8; border:1px solid #eeeeee; border-radius:7px;">

                                <tr>
                                    <td style="padding:20px;">

                                        <p style="margin:0 0 12px; font-size:14px; font-weight:bold; color:#222222;">
                                            How to enable Membership Opt-in:
                                        </p>

                                        <ol style="margin:0; padding-left:20px; font-size:14px; line-height:1.9; color:#555555;">
                                            <li>Log in to your Pricetag account.</li>
                                            <li>Open your Profile / Account Settings.</li>
                                            <li>Find the Membership Preferences section.</li>
                                            <li>Turn on Membership Opt-in.</li>
                                            <li>Click Save Preferences.</li>
                                        </ol>

                                    </td>
                                </tr>

                            </table>

                            <p style="font-size:14px; line-height:1.7; color:#555555;">
                                <strong>Important:</strong> Membership Opt-in is
                                optional. If you do not enable it, new membership
                                assignments, tier changes, renewals, reactivations
                                and automatic upgrades will not be available.
                            </p>

                            <table cellpadding="0" cellspacing="0" border="0"
                                style="margin:28px auto;">

                                <tr>
                                    <td align="center" style="background:#171717; border-radius:6px;">
                                        <a href="{{ $profileUrl }}"
                                            style="display:inline-block; padding:14px 28px; color:#ffffff; font-size:14px; font-weight:bold; text-decoration:none;">
                                            Open Account Settings
                                        </a>
                                    </td>
                                </tr>

                            </table>

                            <p style="font-size:14px; line-height:1.7; margin-top:28px;">
                                Thank you for choosing Pricetag.<br>
                                We look forward to serving you.
                            </p>

                            <p style="font-size:14px; line-height:1.7;">
                                Best regards,<br>
                                <strong>Pricetag Team</strong>
                            </p>

                        </td>
                    </tr>

                    <tr>
                        <td style="background:#f8f8f8; padding:20px 25px; text-align:center; border-top:1px solid #eeeeee;">

                            <p style="margin:0; font-size:12px; color:#888888; line-height:1.6;">
                                This is a transactional account registration email.
                                It is not a promotional marketing email.
                            </p>

                            <p style="margin:12px 0 0; font-size:12px; color:#aaaaaa;">
                                &copy; {{ date('Y') }} Pricetag. All rights reserved.
                            </p>

                        </td>
                    </tr>

                </table>

            </td>
        </tr>

    </table>

</body>

</html>