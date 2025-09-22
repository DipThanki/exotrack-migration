<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        @import url("https://fonts.googleapis.com/css?family=Poppins:300,400,500,600,700&display=swap");

        html,
        body {
            max-width: 100%;
            margin: 0 auto;
        }

        body {
            margin: 0;
            padding: 0;
            background: #ccc;
            font-size: 15px;
            line-height: normal;
            color: #000;
            font-family: "Poppins", sans-serif;
        }
    </style>
</head>

<body>
    <table align="center" cellpadding="0" cellspacing="0" width="100%">
        <tbody>
            <tr>
                <td align="center">
                    <table align="center" cellpadding="0" cellspacing="0" style="background: #fff;" width="640">
                        <tbody>
                            <tr>
                                <td align="center" style="padding:15px 45px 5px; background: #00A3AD;" width="540">
                                    <a href="javascript:;" style="display: inline-block;" target="_blank"><img
                                            alt="{{ config('general_settings.SITE_NAME') }} logo"
                                            src="{{ checkFileExist(config('general_settings.SITE_LOGO')) }}"
                                            style="width: 300px;" />
                                    </a>
                                </td>
                            </tr>
                            @yield('content')
                        </tbody>
                    </table>
                </td>
            </tr>
            <tr>
                <td align="center">
                    <table align="center" cellpadding="0" cellspacing="0" style="background: #fff;" width="640">
                        <tbody>
                            <tr>
                                <td align="center" style="padding:15px 45px 5px; background: #00A3AD;" width="540">
                                    <p
                                        style="font-family: 'Poppins', sans-serif; font-size: 14px; color: #fff; margin: 0;">
                                        Cordialement,
                                    </p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </td>
            </tr>
        </tbody>
    </table>
</body>

</html>
