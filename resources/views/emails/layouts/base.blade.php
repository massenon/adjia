<!doctype html>
<html lang="fr" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="x-apple-disable-message-reformatting">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>{{ $subject }}</title>
    <style>
        body { margin: 0; padding: 0; width: 100% !important; -webkit-text-size-adjust: 100%; }
        @media only screen and (max-width: 620px) {
            .container { width: 100% !important; }
            .px { padding-left: 20px !important; padding-right: 20px !important; }
            .btn a { display: block !important; }
            h1 { font-size: 24px !important; line-height: 30px !important; }
        }
        @media (prefers-color-scheme: dark) {
            body, .bg-page { background-color: #12141f !important; }
            .bg-card { background-color: #1c1f2e !important; }
            .bg-soft { background-color: #252a40 !important; }
            .txt { color: #e8eaf4 !important; }
            .txt-soft { color: #aeb3c9 !important; }
            .line { border-color: #333a57 !important; }
            .brand-link { color: #aab2ff !important; }
        }
    </style>
</head>
<body style="margin:0;padding:0;background-color:#f3f4fa;">
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;color:transparent;">{{ $preheader }}&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;</div>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" class="bg-page" style="background-color:#f3f4fa;">
        <tr>
            <td align="center" style="padding:24px 12px;">
                <table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" class="container" style="width:600px;max-width:600px;">
                    <tr>
                        <td align="center" style="padding:8px 0 20px;">
                            <a href="{{ $brand->siteUrl }}" style="text-decoration:none;">
                                @if ($brand->logoUrl)
                                    <img src="{{ $brand->logoUrl }}" alt="{{ $brand->name }}" height="72" style="display:block;height:72px;width:auto;border:0;">
                                @else
                                    <span style="font:700 22px Arial,Helvetica,sans-serif;color:#986848;">{{ $brand->name }}</span>
                                @endif
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td class="bg-card" style="background-color:#ffffff;border-radius:12px;border-top:4px solid #986848;">
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
                                <tr>
                                    <td class="px txt" style="padding:32px 36px;font:16px/26px Arial,Helvetica,sans-serif;color:#1d2033;">
                                        @yield('content')
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                    <tr>
                        <td class="px txt-soft" align="center" style="padding:24px 36px 8px;font:13px/21px Arial,Helvetica,sans-serif;color:#6b7089;">
                            <strong class="txt" style="color:#1d2033;">{{ $brand->name }}</strong><br>
                            @if ($brand->address){{ $brand->address }}<br>@endif
                            @if ($brand->phone)Téléphone : {{ $brand->phone }}<br>@endif
                            @if ($brand->whatsappUrl())WhatsApp : <a class="brand-link" href="{{ $brand->whatsappUrl() }}" style="color:#986848;">nous écrire</a><br>@endif
                            @if ($brand->email)<a class="brand-link" href="mailto:{{ $brand->email }}" style="color:#986848;">{{ $brand->email }}</a>@endif
                        </td>
                    </tr>
                    <tr>
                        <td class="px txt-soft" align="center" style="padding:8px 36px 24px;font:12px/19px Arial,Helvetica,sans-serif;color:#8a8fa8;">
                            @if ($unsubscribeUrl)
                                Vous recevez ce message car vous avez accepté d’être contacté par {{ $brand->name }}.<br>
                                <a class="brand-link" href="{{ $unsubscribeUrl }}" style="color:#986848;">Me désinscrire</a>
                            @else
                                Message de service lié à votre commande ou à votre demande.
                            @endif
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
