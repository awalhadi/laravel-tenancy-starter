<!DOCTYPE html>
<html>
<head>
    <style>
        /* Set overall styles */
        body {
            font-family: Arial, sans-serif;
            line-height: 1.5;
            background-color: #f2f2f2;
            margin: 0;
            padding: 0;
        }
    </style>
</head>
<body>
<table style="width: 100%;
  max-width: 600px;
  margin: 20px auto;
  background-color: #ffffff;
  border-collapse: collapse;">
    <tr>
        <th colspan="2" style="background-color: #f8f8f8; padding: 20px;">
            <h1 style="text-align: center; font-size: 24px; color: #fff;"><img src="https://fullstro.com/assets/auth-service/images/default/color_full_logo.png" alt=""></h1>
        </th>
    </tr>
    <tr>
        <td colspan="2" class="content" style="padding: 20px;">
            <p style="margin: 0;
      margin-bottom: 10px;">Dear {{ $data['first_name'] . ' ' . $data['last_name'] }},</p>

            <p style="margin: 0;
      margin-bottom: 10px;">Thank you for completing your registration with QuickBite.</p>
            <p style="margin: 0;margin-bottom: 10px;">Please click the link below to activate your email.</p>
            <div style="text-align: center; padding-bottom: 15px">
                <?php
                $rest_password_link = 'https://' . tenant()->id . '.' . env('APP_DOMAIN') . '/app/verify/'.tenant()->user_id.'/' . $data['verification_token'];
                ?>
                <a
                    href="{{ $rest_password_link }}"
                    style="
                display: inline-block;
                border-radius: 5px;
                padding: 14px 20px;
                background-color: #0bb0ee;
                color: #fff;
                text-decoration: none;
              "
                >Verify</a
                >
            </div>

            <p style="margin: 0;
      margin-bottom: 2px;">Warm regards,</p>
            <p style="margin: 0;
       margin-bottom: 2px;">QuickBite Team</p>
        </td>
    </tr>
    @include('emails.partials.footer')
</table>
</body>
</html>
