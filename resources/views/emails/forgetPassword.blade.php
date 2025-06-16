<!DOCTYPE html>
<html>
  <head>
    <title>Password Recovery</title>
    <style>
      /* Set overall styles */
      body {
        font-family: Arial, sans-serif;
        line-height: 1.5;
        margin: 0;
        padding: 0;
      }
    </style>
  </head>
  <body>
    <table
      style="
        width: 100%;
        max-width: 600px;
        margin: 20px auto;
        background-color: #ffffff;
        border-collapse: collapse;
      "
    >
      <tr>
        <th colspan="2" style="background-color: #f8f8f8; padding: 20px">
          <h1 style="text-align: center; font-size: 24px; color: #fff">
            <img
              src="https://fullstro.com/assets/auth-service/images/default/color_full_logo.png"
              alt=""
            />
          </h1>
        </th>
      </tr>
      <tr>
        <td colspan="2" class="content" style="padding: 20px">
          <p style="margin: 0; margin-bottom: 10px">Trouble signing in?</p>
          <p style="margin: 0; margin-bottom: 15px">
            Resetting your password is easy.
          </p>
          <p style="margin: 0; margin-bottom: 15px">
            Just press the button below and follow the instructions. We’ll have
            you up and running in no time.
          </p>
          <div style="text-align: center; padding-bottom: 15px">
            <?php
                $rest_password_link = $resetPasswordUser->user_type == 'tenant_admin' ? 'https://' . $resetPasswordUser->tenant->id . '.' . env('APP_DOMAIN') . '/set-new-password/' . $token.'?email='.$resetPasswordUser->email : env('APP_URL') . '/app/set-new-password/' . $token.'?email='.$resetPasswordUser->email;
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
              >Click Me</a
              >

          </div>

            <p style="margin-top: 4px">
                Button not working? Copy and paste the following link into your browser: <br>
                <a href="{{ $rest_password_link }}">{{ $rest_password_link }}</a>
            </p>
          <p style="margin: 0; margin-bottom: 15px">
            If you did not make this request then please ignore this email.
          </p>
        </td>
      </tr>
      @include('email.partials.footer')
    </table>
  </body>
</html>
