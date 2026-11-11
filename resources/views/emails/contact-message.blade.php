<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>New contact message</title>
</head>
<body style="margin:0;background:#F5EFE7;">
    <table style="width:100%;max-width:640px;margin:0 auto;border-spacing:0;font-family:Arial,Helvetica,sans-serif;color:#2B1016;">
        <tr>
            <td style="padding:28px 24px 8px;">
                <p style="margin:0;font-size:13px;letter-spacing:1.5px;text-transform:uppercase;color:#8C6322;">Takshila contact</p>
                <h1 style="margin:8px 0 0;font-size:28px;font-weight:500;">{{ $contact->subject }}</h1>
            </td>
        </tr>
        <tr>
            <td style="padding:8px 24px 24px;">
                <table style="width:100%;border-spacing:0;background:#ffffff;border:1px solid #EADFD3;border-radius:12px;">
                    <tr>
                        <td style="padding:20px 22px;font-size:15px;line-height:1.6;">
                            <p style="margin:0 0 14px;"><strong>Name</strong><br>{{ $contact->name }}</p>
                            <p style="margin:0 0 14px;"><strong>Email</strong><br><a href="mailto:{{ $contact->email }}" style="color:#2B1016;">{{ $contact->email }}</a></p>
                            <p style="margin:0 0 14px;"><strong>Topic</strong><br>{{ $contact->topic }}</p>
                            @if ($contact->order_number)
                                <p style="margin:0 0 14px;"><strong>Order number</strong><br>{{ $contact->order_number }}</p>
                            @endif
                            <p style="margin:0 0 6px;"><strong>Message</strong></p>
                            <p style="margin:0;white-space:pre-wrap;">{{ $contact->message }}</p>
                            @if ($contact->page_url)
                                <p style="margin:18px 0 0;font-size:13px;color:#7A5D63;">Sent from {{ $contact->page_url }}</p>
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
