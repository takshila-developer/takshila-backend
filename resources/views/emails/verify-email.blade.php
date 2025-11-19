<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link href="https://fonts.googleapis.com/css2?family=Montserrat:ital,wght@0,100..900;1,100..900&display=swap" rel="stylesheet">
	<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
	<title> Takshila Email </title>
</head>
<body style="margin: 0px;">


	<table style="display: table; width: 100%; max-width: 700px; margin: auto; border-spacing: 0px;">
		<tr>
			<td style="background-color: #000; padding: 30px; text-align: center;"> <img src="{{ env('ASSET_URL') }}/assets/images/3d-logo-tak.png" width="110" />
		</tr>
		<tr>
			<td style="background-color: #000; padding: 17px; border-top: 1px solid #414141;"> <h5 style="margin: 0px; font-family: 'Montserrat', sans-serif; color: #fff; font-size: 19px; text-align: center; text-transform: uppercase;"> Verify Email Address </h5></td>
		</tr>
		<tr>
			<td><img src="https://takshila.co/cdn/shop/files/ai-poster-banner.jpg?v=1752958102" width="100%" style="margin-bottom: -5px;"></td>
		</tr>
		<tr>
			<td style="background-color: #cfcbc6; padding: 10px 20px;"><p style="font-family: 'Montserrat', sans-serif; line-height:1.6; display: inline-block; font-size: 15px;"> <span> {{ $notifiable->name }},</span> <br/><br/>
			To complete your registration and access all features, please verify your email address by clicking the button below: <br/><br/>
			<a href="{{ $verificationUrl }}" style="background: linear-gradient(90deg, rgb(24 51 55) 16%, rgb(83 125 127) 80%); font-weight: 600; border: 1px solid #406a6c; border-radius: 30px 30px; padding: 7px 20px; text-decoration: none; color: #fff; margin-top: 5px; margin-bottom: 5px; display: inline-block; font-size: 16px; "> Verify Your Email </a> <br/><br/> If the button above doesn't work, you can copy and paste this link into your browser: <br/>
			<a href="{{ $verificationUrl }}" style="color:#537d7f;"> {{ $verificationUrl }} </a> </p>
			<p> Hope you have a great day!<br/><br/> Thanks, <br/> Team Takshila  </p></td>
		</tr>


		<tr>
			<td style="background-color: #000; text-align: center; padding: 15px 12px;">
				<a href="https://www.facebook.com/profile.php?id=61573803892092" target="_blank" style="color: #333; background-color: #cfcbc6; border: 1px solid #cfcbc6; display: inline-block; padding: 11px; border-radius: 50% 50%; width: 16px; height: 16px; font-size: 16px; line-height: 1;"><i class="fa fa-facebook"></i></a>
				<a href="https://www.instagram.com/takshila.co/?igsh=NWZudm9lbWx4OGRn&utm_source=qr#" target="_blank" style="color: #333; background-color: #cfcbc6;  border: 1px solid #cfcbc6; display: inline-block; padding: 11px; border-radius: 50% 50%; width: 16px; height: 16px; font-size: 16px; margin: 0px 6px;line-height: 1;"><i class="fa fa-instagram"></i></a>
				<a href="https://www.linkedin.com/company/takshila-inc/abou t/?viewAsMember=true" target="_blank" style="color: #333;background-color: #cfcbc6; border: 1px solid #cfcbc6; display: inline-block; padding: 11px; border-radius: 50% 50%; width: 16px; height: 16px; font-size: 16px; line-height: 1;"><i class="fa fa-linkedin"></i></a>
			</td>
		</tr>
		<tr>
			<td style="text-align: center; background-color: #000; padding: 14px; border-top: 1px solid #414141; color: #fff; font-family: 'Montserrat', sans-serif;"><a href="#" style="color: #fff; text-decoration: none; font-family: 'Montserrat', sans-serif; font-size: 13px; margin-right: 5px;"> Privacy Policy</a> | <a href="#" style="color: #fff; text-decoration: none; font-size: 13px; margin-left: 5px;"> Terms & Conditions </a>  </td>
		</tr>
	</table>

</body>
</html>