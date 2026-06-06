@php
    $locale = app()->getLocale();
    $isRtl = $locale === 'ar';
    $direction = $isRtl ? 'rtl' : 'ltr';
    $textAlign = $isRtl ? 'right' : 'left';
    $cabinetName = $cabinet['nom'] ?? 'Cabinet Dentaire';
    $cabinetSlogan = $cabinet['slogan'] ?? 'Soins et suivi patient';
    $cabinetInitials = $cabinet['initiales'] ?? 'CD';
    $cabinetLogo = $cabinet['logo_url'] ?? null;
    $contactItems = array_filter([
        $cabinet['telephone'] ?? null,
        $cabinet['email'] ?? null,
        $cabinet['adresse'] ?? null,
    ]);
@endphp

<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title>{{ $notification['subject'] }}</title>
    <style>
        @media only screen and (max-width: 620px) {
            .email-shell { padding: 16px !important; }
            .email-card { width: 100% !important; border-radius: 18px !important; }
            .email-header,
            .email-body,
            .email-footer { padding-right: 22px !important; padding-left: 22px !important; }
            .email-brand { display: block !important; }
            .email-brand-text { display: block !important; margin-top: 12px !important; }
            .email-status { display: block !important; margin-top: 14px !important; }
            .email-detail-label,
            .email-detail-value { display: block !important; width: 100% !important; text-align: {{ $textAlign }} !important; }
        }

        @media (prefers-color-scheme: dark) {
            .email-page { background: #07111d !important; }
            .email-card { background: #101827 !important; border-color: #233245 !important; }
            .email-body,
            .email-title,
            .email-detail-value { color: #e5edf7 !important; }
            .email-muted,
            .email-detail-label,
            .email-footer { color: #a7b3c6 !important; }
            .email-panel,
            .email-detail-table { background: #0d1320 !important; border-color: #233245 !important; }
        }
    </style>
</head>
<body class="email-page" style="margin:0; padding:0; background:#eef7fa; color:#102033; font-family:Inter, Arial, sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0" role="presentation" style="background:#eef7fa;">
        <tr>
            <td align="center" class="email-shell" style="padding:28px 16px;">
                <table width="620" cellpadding="0" cellspacing="0" role="presentation" class="email-card" style="width:620px; max-width:100%; overflow:hidden; border:1px solid #d8e8ef; border-radius:24px; background:#ffffff; box-shadow:0 18px 48px rgba(16,32,51,0.10);">
                    <tr>
                        <td class="email-header" style="padding:28px 32px; background:linear-gradient(135deg,#e8faff,#f8fffd); border-bottom:1px solid #d8e8ef; text-align:{{ $textAlign }};">
                            <table width="100%" cellpadding="0" cellspacing="0" role="presentation">
                                <tr>
                                    <td class="email-brand" style="vertical-align:middle;">
                                        @if($cabinetLogo)
                                            <img src="{{ $cabinetLogo }}" width="54" height="54" alt="{{ $cabinetName }}" style="display:inline-block; width:54px; height:54px; border-radius:16px; object-fit:cover; vertical-align:middle; border:1px solid #c9e5ef;">
                                        @else
                                            <span style="display:inline-block; width:54px; height:54px; border-radius:16px; background:#06b6d4; color:#ffffff; font-size:18px; font-weight:800; line-height:54px; text-align:center; vertical-align:middle;">
                                                {{ $cabinetInitials }}
                                            </span>
                                        @endif
                                        <span class="email-brand-text" style="display:inline-block; vertical-align:middle; margin-{{ $isRtl ? 'right' : 'left' }}:14px;">
                                            <strong class="email-title" style="display:block; color:#102033; font-size:20px; line-height:1.25;">{{ $cabinetName }}</strong>
                                            <span class="email-muted" style="display:block; margin-top:4px; color:#607488; font-size:13px;">{{ $cabinetSlogan }}</span>
                                        </span>
                                    </td>
                                    <td class="email-status" align="{{ $isRtl ? 'left' : 'right' }}" style="vertical-align:middle;">
                                        <span style="display:inline-block; border:1px solid #9be7f5; border-radius:999px; background:#e8faff; color:#087ea4; font-size:12px; font-weight:800; letter-spacing:.04em; padding:9px 13px;">
                                            {{ $notification['event'] }}
                                        </span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td class="email-body" style="padding:32px; text-align:{{ $textAlign }}; color:#102033;">
                            <p class="email-muted" style="margin:0 0 8px; color:#607488; font-size:14px;">
                                {{ __('messages.notifications.mail.greeting', ['first_name' => $rdv->patient->prenom, 'last_name' => $rdv->patient->nom]) }}
                            </p>

                            <h1 class="email-title" style="margin:0; color:#102033; font-size:26px; line-height:1.2; letter-spacing:0;">
                                {{ $notification['headline'] }}
                            </h1>

                            <p class="email-muted" style="margin:16px 0 0; color:#465d73; font-size:15px; line-height:1.7;">
                                {{ $notification['intro'] }}
                            </p>

                            <div class="email-panel" style="margin-top:24px; border:1px solid #d8e8ef; border-radius:18px; background:#f7fbfc; padding:18px;">
                                <table width="100%" cellpadding="0" cellspacing="0" role="presentation" class="email-detail-table" style="background:#ffffff; border:1px solid #e3eef3; border-radius:14px;">
                                    <tr>
                                        <td class="email-detail-label" style="width:42%; padding:14px 16px; color:#607488; font-size:13px; font-weight:700; border-bottom:1px solid #edf4f7;">
                                            {{ __('messages.notifications.mail.appointment_date') }}
                                        </td>
                                        <td class="email-detail-value" style="padding:14px 16px; color:#102033; font-size:14px; font-weight:800; border-bottom:1px solid #edf4f7; text-align:{{ $isRtl ? 'left' : 'right' }};">
                                            {{ $notification['date'] }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="email-detail-label" style="width:42%; padding:14px 16px; color:#607488; font-size:13px; font-weight:700; border-bottom:1px solid #edf4f7;">
                                            {{ __('messages.notifications.mail.current_status') }}
                                        </td>
                                        <td class="email-detail-value" style="padding:14px 16px; color:#102033; font-size:14px; font-weight:800; border-bottom:1px solid #edf4f7; text-align:{{ $isRtl ? 'left' : 'right' }};">
                                            {{ $notification['statut'] }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="email-detail-label" style="width:42%; padding:14px 16px; color:#607488; font-size:13px; font-weight:700; border-bottom:1px solid #edf4f7;">
                                            {{ __('messages.notifications.mail.payment') }}
                                        </td>
                                        <td class="email-detail-value" style="padding:14px 16px; color:#102033; font-size:14px; font-weight:800; border-bottom:1px solid #edf4f7; text-align:{{ $isRtl ? 'left' : 'right' }};">
                                            {{ $notification['paiement'] }}
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="email-detail-label" style="width:42%; padding:14px 16px; color:#607488; font-size:13px; font-weight:700; {{ empty($notification['motif']) && empty($notification['reduction']) && empty($notification['refund']) && empty($notification['reprogramming_deadline']) ? '' : 'border-bottom:1px solid #edf4f7;' }}">
                                            {{ __('messages.notifications.mail.presence') }}
                                        </td>
                                        <td class="email-detail-value" style="padding:14px 16px; color:#102033; font-size:14px; font-weight:800; {{ empty($notification['motif']) && empty($notification['reduction']) && empty($notification['refund']) && empty($notification['reprogramming_deadline']) ? '' : 'border-bottom:1px solid #edf4f7;' }} text-align:{{ $isRtl ? 'left' : 'right' }};">
                                            {{ $notification['presence'] }}
                                        </td>
                                    </tr>
                                    @if(!empty($notification['motif']))
                                        <tr>
                                            <td class="email-detail-label" style="width:42%; padding:14px 16px; color:#607488; font-size:13px; font-weight:700; {{ empty($notification['reduction']) && empty($notification['refund']) && empty($notification['reprogramming_deadline']) ? '' : 'border-bottom:1px solid #edf4f7;' }}">
                                                {{ __('messages.notifications.mail.reason') }}
                                            </td>
                                            <td class="email-detail-value" style="padding:14px 16px; color:#102033; font-size:14px; font-weight:800; {{ empty($notification['reduction']) && empty($notification['refund']) && empty($notification['reprogramming_deadline']) ? '' : 'border-bottom:1px solid #edf4f7;' }} text-align:{{ $isRtl ? 'left' : 'right' }};">
                                                {{ $notification['motif'] }}
                                            </td>
                                        </tr>
                                    @endif
                                    @if(!empty($notification['reduction']))
                                        <tr>
                                            <td class="email-detail-label" style="width:42%; padding:14px 16px; color:#607488; font-size:13px; font-weight:700; {{ empty($notification['refund']) && empty($notification['reprogramming_deadline']) ? '' : 'border-bottom:1px solid #edf4f7;' }}">
                                                {{ __('messages.notifications.mail.reduction') }}
                                            </td>
                                            <td class="email-detail-value" style="padding:14px 16px; color:#102033; font-size:14px; font-weight:800; {{ empty($notification['refund']) && empty($notification['reprogramming_deadline']) ? '' : 'border-bottom:1px solid #edf4f7;' }} text-align:{{ $isRtl ? 'left' : 'right' }};">
                                                {{ $notification['reduction'] }}%
                                            </td>
                                        </tr>
                                    @endif
                                    @if(!empty($notification['refund']))
                                        <tr>
                                            <td class="email-detail-label" style="width:42%; padding:14px 16px; color:#607488; font-size:13px; font-weight:700; {{ empty($notification['reprogramming_deadline']) ? '' : 'border-bottom:1px solid #edf4f7;' }}">
                                                {{ __('messages.notifications.mail.deposit_refund') }}
                                            </td>
                                            <td class="email-detail-value" style="padding:14px 16px; color:#102033; font-size:14px; font-weight:800; {{ empty($notification['reprogramming_deadline']) ? '' : 'border-bottom:1px solid #edf4f7;' }} text-align:{{ $isRtl ? 'left' : 'right' }};">
                                                {{ $notification['refund'] }}
                                            </td>
                                        </tr>
                                    @endif
                                    @if(!empty($notification['reprogramming_deadline']))
                                        <tr>
                                            <td class="email-detail-label" style="width:42%; padding:14px 16px; color:#607488; font-size:13px; font-weight:700;">
                                                {{ __('messages.notifications.mail.reprogramming_deadline') }}
                                            </td>
                                            <td class="email-detail-value" style="padding:14px 16px; color:#102033; font-size:14px; font-weight:800; text-align:{{ $isRtl ? 'left' : 'right' }};">
                                                {{ $notification['reprogramming_deadline'] }}
                                            </td>
                                        </tr>
                                    @endif
                                </table>
                            </div>

                            <p class="email-muted" style="margin:22px 0 0; color:#465d73; font-size:14px; line-height:1.7;">
                                {{ $notification['footer'] }}
                            </p>
                        </td>
                    </tr>

                    <tr>
                        <td class="email-footer" style="padding:22px 32px; background:#f7fbfc; border-top:1px solid #d8e8ef; color:#607488; font-size:12px; line-height:1.6; text-align:center;">
                            <strong style="display:block; color:#102033; font-size:13px;">{{ $cabinetName }}</strong>
                            @if($contactItems !== [])
                                <span>{{ implode(' / ', $contactItems) }}</span>
                            @endif
                            <span style="display:block; margin-top:8px;">
                                &copy; {{ date('Y') }} {{ $cabinetName }}. {{ __('messages.notifications.mail.copyright') }}
                            </span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
