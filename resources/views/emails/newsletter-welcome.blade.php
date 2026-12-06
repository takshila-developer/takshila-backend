<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="x-apple-disable-message-reformatting">
<title>Welcome to the Takshila Journal</title>
<!--
  Takshila: Newsletter subscription (welcome) email
  Images point to live takshila.co / S3 files. For lighter loading, upload images/*.jpg (email-sized copies) and swap them in.
  Blade values are supplied by NewsletterWelcomeMail.
  Fonts: Cormorant Garamond 500 (headings) + Afacad Flux (everything else), Georgia / Arial fallbacks.
-->
<link href="https://fonts.googleapis.com/css2?family=Afacad+Flux:wght@400;600&family=Cormorant+Garamond:wght@500&display=swap" rel="stylesheet">
<style>
  body { margin:0; padding:0; background:#F5EFE7; }
  a { color:#6D3B54; }
  .btn:hover { background:#A87A2C !important; }
  @media (max-width:620px) {
    .wrap { width:100% !important; }
    .pad { padding-left:24px !important; padding-right:24px !important; }
    .h1 { font-size:38px !important; line-height:44px !important; }
    .col { display:block !important; width:100% !important; padding:0 0 16px 0 !important; }
  }
</style>
</head>
<body style="margin:0;padding:0;background:#F5EFE7;">

<div style="display:none;max-height:0;overflow:hidden;opacity:0;color:#F5EFE7;">
  You're in. New rings, styling notes and early access, straight to your inbox.
</div>

<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background:#F5EFE7;">
<tr><td align="center" style="padding:32px 12px;">

  <table role="presentation" class="wrap" width="600" cellpadding="0" cellspacing="0" border="0" style="width:600px;max-width:600px;">

    <tr><td align="center" style="padding:8px 0 28px;">
      <a href="https://takshila.co" style="text-decoration:none;"><img src="https://takshila.co/assets/Takshila.png" width="160" alt="Takshila" style="display:block;width:160px;height:auto;border:0;"></a>
    </td></tr>

    <tr><td style="background:#EFE5D8;border-radius:16px;overflow:hidden;">
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr><td style="padding:0;line-height:0;font-size:0;">
          <a href="https://takshila.co/shop?utm_source=newsletter&amp;utm_medium=email&amp;utm_campaign=welcome"><img src="https://ai-takshila-co-images.s3.eu-north-1.amazonaws.com/cms/new-home/hero/220aa359-dcb7-4094-9a6c-1571d276485f.png" width="600" alt="Fine jewelry crafted by hand" style="display:block;width:100%;max-width:600px;height:auto;border:0;border-radius:16px 16px 0 0;"></a>
        </td></tr>
        <tr><td class="pad" align="center" style="padding:48px 56px 16px;">
          <p style="margin:0 0 18px;font-family:'Afacad Flux',Arial,sans-serif;font-size:11px;font-weight:600;letter-spacing:2.5px;text-transform:uppercase;color:#6D3B54;">Welcome to the Journal</p>
          <h1 class="h1" style="margin:0 0 20px;font-family:'Cormorant Garamond',Georgia,serif;font-weight:500;font-size:48px;line-height:54px;color:#2B1016;">You're on the list, {{ $firstName }}.</h1>
          <p style="margin:0;font-family:'Afacad Flux',Arial,sans-serif;font-size:16px;line-height:26px;color:#7A5D63;">
            Thank you for subscribing. Every so often we'll send you the pieces we're proudest of: new ring designs, styling notes and first access to new collections, before anyone else sees them.
          </p>
        </td></tr>
        <tr><td align="center" style="padding:24px 56px 56px;">
          <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
            <td class="btn" align="center" style="background:#C09435;border-radius:5px;">
              <a href="https://takshila.co/shop?utm_source=newsletter&amp;utm_medium=email&amp;utm_campaign=welcome" style="display:inline-block;padding:17px 34px;font-family:'Afacad Flux',Arial,sans-serif;font-size:12px;font-weight:600;letter-spacing:1.9px;text-transform:uppercase;color:#FFFFFF;text-decoration:none;">Explore the collection</a>
            </td>
          </tr></table>
        </td></tr>
      </table>
    </td></tr>

    <tr><td class="pad" style="padding:48px 24px 8px;">
      <p style="margin:0 0 24px;text-align:center;font-family:'Afacad Flux',Arial,sans-serif;font-size:11px;font-weight:600;letter-spacing:2.5px;text-transform:uppercase;color:#6D3B54;">What you'll receive</p>
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
          <td class="col" width="33%" valign="top" style="padding:0 8px;">
            <h2 style="margin:0 0 8px;font-family:'Cormorant Garamond',Georgia,serif;font-weight:500;font-size:22px;color:#2B1016;">New designs first</h2>
            <p style="margin:0;font-family:'Afacad Flux',Arial,sans-serif;font-size:14px;line-height:22px;color:#7A5D63;">Early access to new rings before they go live on the site.</p>
          </td>
          <td class="col" width="33%" valign="top" style="padding:0 8px;">
            <h2 style="margin:0 0 8px;font-family:'Cormorant Garamond',Georgia,serif;font-weight:500;font-size:22px;color:#2B1016;">Styling notes</h2>
            <p style="margin:0;font-family:'Afacad Flux',Arial,sans-serif;font-size:14px;line-height:22px;color:#7A5D63;">How to stack, pair and choose the right ring for every moment.</p>
          </td>
          <td class="col" width="33%" valign="top" style="padding:0 8px;">
            <h2 style="margin:0 0 8px;font-family:'Cormorant Garamond',Georgia,serif;font-weight:500;font-size:22px;color:#2B1016;">From the Journal</h2>
            <p style="margin:0;font-family:'Afacad Flux',Arial,sans-serif;font-size:14px;line-height:22px;color:#7A5D63;">Guides on metals, stones and care, written by our team.</p>
          </td>
        </tr>
      </table>
    </td></tr>

    <tr><td class="pad" style="padding:48px 24px 0;">
      <p style="margin:0 0 8px;text-align:center;font-family:'Afacad Flux',Arial,sans-serif;font-size:11px;font-weight:600;letter-spacing:2.5px;text-transform:uppercase;color:#6D3B54;">Handpicked for you</p>
      <h2 style="margin:0 0 24px;text-align:center;font-family:'Cormorant Garamond',Georgia,serif;font-weight:500;font-size:32px;line-height:38px;color:#2B1016;">Pieces we love</h2>
      <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
        <tr>
          <td class="col" width="33%" valign="top" style="padding:0 6px;">
            <a href="https://takshila.co/product/3802-pave-diamond-heart-necklace-2?utm_source=newsletter&amp;utm_medium=email&amp;utm_campaign=welcome"><img src="https://ai-takshila-co-images.s3.eu-north-1.amazonaws.com/designs/uploaded/uploaded/img_6afdbae66a8ac_1795013350.jpg" width="184" alt="Pave Diamond Heart Necklace in 14K yellow gold" style="display:block;width:100%;height:auto;border:0;border-radius:16px;"></a>
            <p style="margin:12px 0 2px;font-family:'Cormorant Garamond',Georgia,serif;font-weight:500;font-size:19px;line-height:24px;"><a href="https://takshila.co/product/3802-pave-diamond-heart-necklace-2?utm_source=newsletter&amp;utm_medium=email&amp;utm_campaign=welcome" style="color:#2B1016;text-decoration:none;">Pave Diamond Heart Necklace</a></p>
            <p style="margin:0;font-family:'Afacad Flux',Arial,sans-serif;font-size:14px;line-height:20px;color:#7A5D63;">$1,084.74</p>
          </td>
          <td class="col" width="33%" valign="top" style="padding:0 6px;">
            <a href="https://takshila.co/product/3794-green-sapphire-vine-ring?utm_source=newsletter&amp;utm_medium=email&amp;utm_campaign=welcome"><img src="https://ai-takshila-co-images.s3.eu-north-1.amazonaws.com/designs/uploaded/uploaded/img_6afdb4c609daf_1795011782.jpg" width="184" alt="Green Sapphire Vine Ring in 14K yellow gold" style="display:block;width:100%;height:auto;border:0;border-radius:16px;"></a>
            <p style="margin:12px 0 2px;font-family:'Cormorant Garamond',Georgia,serif;font-weight:500;font-size:19px;line-height:24px;"><a href="https://takshila.co/product/3794-green-sapphire-vine-ring?utm_source=newsletter&amp;utm_medium=email&amp;utm_campaign=welcome" style="color:#2B1016;text-decoration:none;">Green Sapphire Vine Ring</a></p>
            <p style="margin:0;font-family:'Afacad Flux',Arial,sans-serif;font-size:14px;line-height:20px;color:#7A5D63;">$1,996.85</p>
          </td>
          <td class="col" width="33%" valign="top" style="padding:0 6px;">
            <a href="https://takshila.co/product/3785-classic-diamond-tennis-bracelet?utm_source=newsletter&amp;utm_medium=email&amp;utm_campaign=welcome"><img src="https://ai-takshila-co-images.s3.eu-north-1.amazonaws.com/designs/uploaded/uploaded/img_6afdb347c78c8_1795011399.jpg" width="184" alt="Classic Diamond Tennis Bracelet in 14K yellow gold" style="display:block;width:100%;height:auto;border:0;border-radius:16px;"></a>
            <p style="margin:12px 0 2px;font-family:'Cormorant Garamond',Georgia,serif;font-weight:500;font-size:19px;line-height:24px;"><a href="https://takshila.co/product/3785-classic-diamond-tennis-bracelet?utm_source=newsletter&amp;utm_medium=email&amp;utm_campaign=welcome" style="color:#2B1016;text-decoration:none;">Classic Diamond Tennis Bracelet</a></p>
            <p style="margin:0;font-family:'Afacad Flux',Arial,sans-serif;font-size:14px;line-height:20px;color:#7A5D63;">$2,069.13</p>
          </td>
        </tr>
      </table>
    </td></tr>

    <tr><td style="padding:32px 24px 0;"><div style="height:1px;line-height:1px;background:#EADFD3;">&nbsp;</div></td></tr>

    <tr><td align="center" class="pad" style="padding:32px 24px 8px;">
      <p style="margin:0 0 20px;font-family:'Afacad Flux',Arial,sans-serif;font-size:16px;line-height:26px;color:#7A5D63;">Start with a read while you're here.</p>
      <table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>
        <td align="center" style="border:1px solid #2B1016;border-radius:5px;">
          <a href="https://takshila.co/blogs?utm_source=newsletter&amp;utm_medium=email&amp;utm_campaign=welcome" style="display:inline-block;padding:16px 32px;font-family:'Afacad Flux',Arial,sans-serif;font-size:12px;font-weight:600;letter-spacing:1.9px;text-transform:uppercase;color:#2B1016;text-decoration:none;">Read the Journal</a>
        </td>
      </tr></table>
    </td></tr>

    <tr><td align="center" class="pad" style="padding:48px 24px 16px;">
      <p style="margin:0 0 10px;font-family:'Afacad Flux',Arial,sans-serif;font-size:12px;line-height:20px;color:#7A5D63;">
        <a href="https://takshila.co" style="color:#6D3B54;text-decoration:none;">takshila.co</a>
        &nbsp;·&nbsp;
        <a href="https://x.com/Takshilaco" style="color:#6D3B54;text-decoration:none;">X @Takshilaco</a>
      </p>
      <p style="margin:0 0 10px;font-family:'Afacad Flux',Arial,sans-serif;font-size:12px;line-height:20px;color:#7A5D63;">
        You're receiving this because you subscribed at takshila.co.<br>
        <a href="{{ $preferencesUrl }}" style="color:#7A5D63;">Email preferences</a> &nbsp;·&nbsp; <a href="{{ $unsubscribeUrl }}" style="color:#7A5D63;">Unsubscribe</a>
      </p>
      <p style="margin:0;font-family:'Afacad Flux',Arial,sans-serif;font-size:12px;line-height:18px;color:#7A5D63;">© 2026 Takshila, Inc. All rights reserved.<br>Takshila, Inc. · Zephyrhills, FL, United States</p>
    </td></tr>

  </table>

</td></tr>
</table>
</body>
</html>
