<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>{{ $otherCase->direction === 'receiving' ? 'Receiving Note' : 'Delivery Note' }} - {{ $otherCase->dn_number }}</title>
    <style>
        @page { margin: 28px 32px; }
        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, Helvetica, Arial, sans-serif; font-size: 11px; color: #222; }
        table { border-collapse: collapse; width: 100%; }
        .muted { color: #666; }
        .bold { font-weight: bold; }
        .center { text-align: center; }
        .right { text-align: right; }
        .header-table td { vertical-align: top; }
        .title { text-align: center; margin: 18px 0 12px; }
        .title h2 { margin: 0; font-size: 16px; letter-spacing: 2px; text-decoration: underline; }
        .title .sub { margin: 2px 0 0; color: #555; font-size: 10px; font-style: italic; }
        .badge { display: inline-block; margin-top: 6px; padding: 3px 10px; border: 1px solid #6a5acd; color: #4b3fa8; font-size: 9px; letter-spacing: 2px; }
        .party-table td { vertical-align: top; padding-top: 10px; }
        .party-name { font-weight: bold; font-size: 11px; margin: 0 0 2px; }
        .party-box { border-left: 2px solid #ddd; padding-left: 8px; }
        .items { margin-top: 16px; }
        .items th, .items td { border: 1px solid #000; padding: 5px 6px; }
        .items th { background: #f2f2f2; text-transform: uppercase; font-size: 9.5px; }
        .items td { font-size: 10px; }
        .reference { margin-top: 12px; border: 1px solid #ccc; background: #f7f7f7; padding: 6px 8px; font-weight: bold; }
        .note { margin-top: 8px; color: #555; font-style: italic; font-size: 9.5px; max-width: 90%; }
        .sign-table { margin-top: 18px; }
        .sign-table td { vertical-align: top; width: 50%; }
        .sign-box { border: 1px solid #222; border-radius: 4px; padding: 8px; min-height: 130px; }
        .sign-line { border-top: 1px solid #222; margin-top: 52px; padding-top: 4px; }
        .footer { margin-top: 18px; border-top: 1px solid #ccc; padding-top: 8px; }
        .footer .company { font-weight: bold; margin: 0; }
        .footer .addr { color: #666; font-size: 9.5px; margin: 2px 0 0; }
    </style>
</head>

<body>
    @php $isReceiving = $otherCase->direction === 'receiving'; @endphp
    <table class="header-table">
        <tr>
            <td style="width: 60%;">
                <div>{{ $isReceiving ? 'RN NO' : 'DN NO' }} : {{ $otherCase->dn_number }}</div>
                <div>DATE &nbsp;: {{ $otherCase->outbound_date ? date('d-m-Y', strtotime($otherCase->outbound_date)) : '-' }}</div>
            </td>
            <td class="right">
                <img src="{{ public_path('assets/image/ntt-data.png') }}" alt="NTT DATA" style="height: 34px;">
            </td>
        </tr>
    </table>

    <div class="title">
        <h2>{{ $isReceiving ? 'RECEIVING NOTE' : 'DELIVERY NOTE' }}</h2>
        <p class="sub">Services Department</p>
        <span class="badge">OTHER CASE - {{ strtoupper($otherCase->case_type) }}</span>
    </div>

    <table class="party-table">
        <tr>
            <td style="width: 58%; padding-right: 14px;">
                <p class="bold" style="margin: 0 0 4px;">{{ $isReceiving ? 'RECEIVED FROM :' : 'FROM :' }}</p>
                <div class="party-box">
                    <p class="party-name" style="margin: 0 0 2px;">{{ $isReceiving ? $otherCase->recipient_name : 'PT NTT DATA Indonesia' }}</p>
                    @if ($isReceiving && $otherCase->client)
                        <div class="bold" style="margin-bottom: 2px;">{{ $otherCase->client->name }}</div>
                    @elseif (! $isReceiving)
                        <div class="bold" style="margin-bottom: 2px;">Warehouse</div>
                    @endif
                    <p class="muted" style="margin: 0; white-space: pre-line;">
                        {{ $isReceiving ? ($otherCase->recipient_address ?? '-') : 'Warehouse Spare Part' }}
                    </p>
                </div>
            </td>
            <td style="width: 42%;">
                <p class="bold" style="margin: 0 0 4px;">{{ $isReceiving ? 'DELIVERED TO :' : 'DELIVER / SHIP TO :' }}</p>
                <div class="party-box">
                    <p class="party-name" style="margin: 0 0 2px;">{{ $isReceiving ? 'PT NTT DATA Indonesia' : $otherCase->recipient_name }}</p>
                    @if ($isReceiving)
                        <div class="bold" style="margin-bottom: 2px;">Warehouse</div>
                        <p class="muted" style="margin: 0;">Warehouse Spare Part</p>
                    @else
                        @if ($otherCase->client)
                            <div class="bold" style="margin-bottom: 2px;">{{ $otherCase->client->name }}</div>
                        @endif
                        <p class="muted" style="margin: 0; white-space: pre-line;">{{ $otherCase->recipient_address ?? '-' }}</p>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="items">
        <table>
            <thead>
                <tr class="center">
                    <th style="width: 25%;">PRODUCT NO.</th>
                    <th style="width: 20%;">SERIAL NO.</th>
                    <th style="width: 45%;">DESCRIPTION</th>
                    <th style="width: 10%;">QTY</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($otherCase->details as $detail)
                    <tr>
                        <td class="center bold">{{ $detail->part_number ?? '-' }}</td>
                        <td class="center">{{ $detail->serial_number ?? '-' }}</td>
                        <td>{{ $detail->part_name }}@if ($detail->description) - {{ $detail->description }}@endif</td>
                        <td class="center">{{ $detail->qty }}</td>
                    </tr>
                @endforeach
                @for ($i = count($otherCase->details); $i < 6; $i++)
                    <tr>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                        <td>&nbsp;</td>
                    </tr>
                @endfor
            </tbody>
        </table>
    </div>

    <div class="reference">
        Re: {{ $otherCase->remarks ?? 'Other case (' . $otherCase->case_type . ') unit ' . ($isReceiving ? 'from' : 'for') . ' ' . $otherCase->recipient_name }}
    </div>

    <div class="note">
        Barang kembali harus sesuai dengan keadaan semula (komplit dengan box, accessories, buku manual, busa,
        plastik pembungkus dll) Kerusakan barang di tanggung oleh Penerima.
    </div>

    <table class="sign-table">
        <tr>
            <td style="padding-right: 8px;">
                <div class="sign-box">
                    <p class="bold" style="margin: 0;">{{ $isReceiving ? 'Received by,' : 'Dispatched by,' }}</p>
                    <div class="sign-line">
                        <p style="margin: 0;">Name : <strong>{{ $otherCase->outbound_by }}</strong></p>
                        <p style="margin: 0;">Date : {{ $otherCase->outbound_date ? date('d-m-Y', strtotime($otherCase->outbound_date)) : '-' }}</p>
                        <p style="margin: 0;">Time : {{ date('H:i') }}</p>
                    </div>
                </div>
            </td>
            <td style="padding-left: 8px;">
                <div class="sign-box">
                    <p class="bold" style="margin: 0;">{{ $isReceiving ? 'Delivered by,' : 'Received by,' }}</p>
                    <div class="sign-line">
                        <p style="margin: 0;">Name : ____________________</p>
                        <p style="margin: 0;">Date : __________________</p>
                        <p style="margin: 0;">Time : ________</p>
                    </div>
                </div>
            </td>
        </tr>
    </table>

    <div class="footer">
        <p class="company">PT NTT DATA Indonesia</p>
        <p class="addr">DBS Tower 22nd Floor, Jl. Prof. Dr. Satrio Kav 3-5, Jakarta Selatan 12940 Indonesia</p>
    </div>
</body>

</html>
