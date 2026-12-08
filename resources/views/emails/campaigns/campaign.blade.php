<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $campaign->subject }}</title>
</head>

<body style="margin:0;padding:0;background:#f4f5f7;font-family:Arial,Helvetica,sans-serif;">

    <table width="100%" cellpadding="0" cellspacing="0"
        style="background:#f4f5f7;padding:35px 12px;">

        <tr>
            <td align="center">

                <table width="600" cellpadding="0" cellspacing="0"
                    style="max-width:600px;width:100%;background:#ffffff;border-radius:10px;overflow:hidden;">

                    <tr>
                        <td style="background:#171717;padding:28px 30px;text-align:center;">
                            <h1 style="margin:0;color:#ffffff;font-size:25px;">
                                PriceTag
                            </h1>
                            <p style="margin:8px 0 0;color:#d1d5db;font-size:12px;">
                                {{ $campaign->type === 'offer' ? 'Special Offer' : 'Website Update' }}
                            </p>
                        </td>
                    </tr>

                    @if($campaign->banner_image)
                    <tr>
                        <td>
                            <img
                                src="{{ asset('storage/' . $campaign->banner_image) }}"
                                alt="{{ $campaign->name }}"
                                width="600"
                                style="display:block;width:100%;max-width:600px;height:auto;border:0;">
                        </td>
                    </tr>
                    @endif

                    <tr>
                        <td style="padding:35px 30px;color:#333333;">

                            <h2 style="margin:0 0 20px;font-size:23px;color:#222222;">
                                {{ $campaign->name }}
                            </h2>

                            <p style="font-size:15px;line-height:1.7;">
                                Hello {{ $customerName }},
                            </p>

                            <div style="font-size:15px;line-height:1.8;color:#444444;">
                                {!! nl2br(e($campaign->body)) !!}
                            </div>

                            @if($campaign->cta_label && $campaign->cta_url)
                            <table cellpadding="0" cellspacing="0"
                                style="margin:28px 0;">
                                <tr>
                                    <td style="background:#171717;border-radius:5px;">
                                        <a href="{{ $campaign->cta_url }}"
                                            style="display:inline-block;padding:13px 25px;color:#ffffff;text-decoration:none;font-size:14px;font-weight:bold;">
                                            {{ $campaign->cta_label }}
                                        </a>
                                    </td>
                                </tr>
                            </table>
                            @endif

                            <p style="font-size:14px;line-height:1.7;margin-top:28px;">
                                Best regards,<br>
                                <strong>PriceTag Team</strong>
                            </p>

                        </td>
                    </tr>

                    <tr>
                        <td style="background:#f8f8f8;padding:22px 25px;text-align:center;border-top:1px solid #eeeeee;">

                            <p style="font-size:12px;color:#888888;line-height:1.7;">
                                You are receiving this email because you opted in to receive
                                promotional emails from PriceTag.
                            </p>

                            <p style="font-size:12px;margin:15px 0;">
                                <a href="{{ $unsubscribeUrl }}"
                                    style="color:#555555;text-decoration:underline;">
                                    Unsubscribe from promotional emails
                                </a>
                            </p>

                            <p style="margin:12px 0 0;font-size:12px;color:#aaaaaa;">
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