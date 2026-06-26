<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600&display=swap" rel="stylesheet">
    <title>Artisan Application Approved</title>
</head>
<body style="margin: 0;">
    <table style="width: 100%; max-width: 700px; margin: auto; border-spacing: 0;">
        <tr>
            <td style="background-color: #000; padding: 30px; text-align: center;">
                <img src="https://ai.takshila.co/assets/images/3d-logo-tak.png" width="110" alt="Takshila" />
            </td>
        </tr>
        <tr>
            <td style="background-color: #000; padding: 17px; border-top: 1px solid #414141;">
                <h5 style="margin: 0; font-family: 'Montserrat', sans-serif; color: #fff; font-size: 19px; text-align: center; text-transform: uppercase;">
                    Artisan Application Approved
                </h5>
            </td>
        </tr>
        <tr>
            <td style="background-color: #cfcbc6; padding: 24px 20px;">
                <p style="font-family: 'Montserrat', sans-serif; line-height: 1.6; font-size: 15px; color: #222; margin: 0 0 16px;">
                    Hi {{ $user->name ?? 'there' }},
                </p>
                <p style="font-family: 'Montserrat', sans-serif; line-height: 1.6; font-size: 15px; color: #222; margin: 0 0 16px;">
                    Great news — your artisan application
                    <strong>{{ $application->application_number }}</strong>
                    has been approved. You can now access the Takshila artisan portal to manage your work.
                </p>
                @if ($portalUrl !== '')
                    <p style="font-family: 'Montserrat', sans-serif; line-height: 1.6; font-size: 15px; color: #222; margin: 0 0 20px;">
                        <a href="{{ $portalUrl }}" target="_blank" style="color: #537d7f; font-weight: 600;">
                            Open Artisan Portal
                        </a>
                    </p>
                @endif
                <p style="font-family: 'Montserrat', sans-serif; font-size: 14px; color: #222; margin: 0;">
                    Welcome to the Takshila maker community.<br><br>
                    Team Takshila
                </p>
            </td>
        </tr>
        <tr>
            <td style="background-color: #000; text-align: center; padding: 14px; border-top: 1px solid #414141; color: #fff; font-family: 'Montserrat', sans-serif; font-size: 13px;">
                &copy; {{ date('Y') }} Takshila
            </td>
        </tr>
    </table>
</body>
</html>
