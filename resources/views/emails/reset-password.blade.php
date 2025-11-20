<!DOCTYPE html>
<html>

<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title>Takshila Email</title>
</head>

<body style="margin: 0; padding: 0; font-family: 'Montserrat', Arial, sans-serif; background-color: #f5f5f5;">
	<!-- Main container -->
	<table width="100%" border="0" cellspacing="0" cellpadding="0" style="background-color: #f5f5f5;">
		<tr>
			<td align="center">
				<!-- Email content table -->
				<table width="100%" border="0" cellspacing="0" cellpadding="0"
					style="max-width: 700px; margin: 0 auto; border-spacing: 0;">
					<!-- Header with logo -->
					<tr>
						<td style="background-color: #000000; padding: 30px; text-align: center;">
							<img src="{{ env('ASSET_URL') }}/assets/images/3d-logo-tak.png" width="110"
								alt="Takshila Logo" style="display: block; margin: 0 auto;" />
						</td>
					</tr>

					<!-- Title section -->
					<tr>
						<td style="background-color: #000000; padding: 17px; border-top: 1px solid #414141;">
							<h5
								style="margin: 0; font-family: 'Montserrat', Arial, sans-serif; color: #ffffff; font-size: 19px; text-align: center; text-transform: uppercase; font-weight: 500;">
								Verify Your Email
							</h5>
						</td>
					</tr>

					<!-- Banner image -->
					<tr>
						<td>
							<img src="https://takshila.co/cdn/shop/files/ai-poster-banner.jpg?v=1752958102" width="100%"
								alt="Takshila Banner" style="display: block; margin-bottom: -5px;" />
						</td>
					</tr>

					<!-- Content section -->
					<tr>
						<td style="background-color: #cfcbc6; padding: 20px 30px;">
							<p
								style="font-family: 'Montserrat', Arial, sans-serif; line-height: 1.6; font-size: 15px; margin: 0 0 15px 0;">
								<strong style="font-size: 19px;">{{ $notifiable->name }},</strong>
							</p>
							<p
								style="font-family: 'Montserrat', Arial, sans-serif; line-height: 1.6; font-size: 15px; margin: 0 0 20px 0;">
								You are receiving this email because we received a password reset request for your
								Takshila account.
							</p>
							<div style="text-align: center; margin: 20px 0;">
								<a href="{{ $url }}"
									style="background: linear-gradient(90deg, rgb(24, 51, 55) 16%, rgb(83, 125, 127) 80%); font-weight: 600; border: 1px solid #406a6c; border-radius: 30px; padding: 12px 30px; text-decoration: none; color: #ffffff; font-size: 16px; display: inline-block;">
									Reset Password
								</a>
							</div>
							<p
								style="font-family: 'Montserrat', Arial, sans-serif; line-height: 1.6; font-size: 15px; margin: 20px 0 0 0;">
								If the button above doesn't work, you can copy and paste this link into your browser:
							</p>
							<p
								style="font-family: 'Montserrat', Arial, sans-serif; line-height: 1.6; font-size: 15px; margin: 10px 0 0 0;">
								<a href="{{ $url }}" style="color: #537d7f; word-break: break-all;">
									{{ $url }}
								</a>
							</p>
						</td>
					</tr>

					<!-- Social media section -->
					<tr>
						<td style="background-color: #000000; text-align: center; padding: 25px 12px;">
							<a href="#" target="_blank"
								style="color: #333333; background-color: #cfcbc6; border: 1px solid #cfcbc6; display: inline-block; padding: 11px; border-radius: 50%; width: 16px; height: 16px; font-size: 16px; text-decoration: none;">
								<span style="font-family: Arial, sans-serif; font-weight: bold;">f</span>
							</a>
							<a href="https://www.instagram.com/takshila.co/?igsh=NWZudm9lbWx4OGRn&utm_source=qr#"
								target="_blank"
								style="color: #333333; background-color: #cfcbc6; border: 1px solid #cfcbc6; display: inline-block; padding: 11px; border-radius: 50%; width: 16px; height: 16px; font-size: 16px; text-decoration: none; margin: 0 6px;">
								<span style="font-family: Arial, sans-serif; font-weight: bold;">in</span>
							</a>
							<a href="https://www.linkedin.com/company/takshila-inc/about/?viewAsMember=true"
								target="_blank"
								style="color: #333333; background-color: #cfcbc6; border: 1px solid #cfcbc6; display: inline-block; padding: 11px; border-radius: 50%; width: 16px; height: 16px; font-size: 16px; text-decoration: none;">
								<span style="font-family: Arial, sans-serif; font-weight: bold;">in</span>
							</a>
						</td>
					</tr>

					<!-- Footer section -->
					<tr>
						<td
							style="text-align: center; background-color: #000000; padding: 20px; border-top: 1px solid #414141;">
							<a href="#"
								style="color: #ffffff; text-decoration: none; font-family: 'Montserrat', Arial, sans-serif; font-size: 13px; margin-right: 10px;">
								Privacy Policy
							</a>
							<span style="color: #ffffff; margin: 0 5px;">|</span>
							<a href="#"
								style="color: #ffffff; text-decoration: none; font-family: 'Montserrat', Arial, sans-serif; font-size: 13px; margin-left: 10px;">
								Terms & Conditions
							</a>
						</td>
					</tr>
				</table>
			</td>
		</tr>
	</table>
</body>

</html>