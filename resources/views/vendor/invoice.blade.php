<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <title>{{ $payment->invoiceNumber() }}</title>
  <style>
    body {
      font-family: Arial, Helvetica, sans-serif;
      color: #111;
      margin: 0;
      padding: 32px;
      font-size: 14px
    }

    .wrap {
      max-width: 760px;
      margin: auto
    }

    h1 {
      margin: 0;
      font-size: 28px
    }

    table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 24px
    }

    th,
    td {
      padding: 10px;
      border-bottom: 1px solid #ddd;
      text-align: left
    }

    th {
      background: #f5f5f5
    }

    .r {
      text-align: right
    }

    .muted {
      color: #666
    }

    .top {
      display: flex;
      justify-content: space-between;
      gap: 24px
    }

    .btn {
      background: #059669;
      color: #fff;
      border: 0;
      padding: 10px 18px;
      border-radius: 8px;
      cursor: pointer;
      margin-bottom: 20px
    }

    @media print {
      .btn {
        display: none
      }

      body {
        padding: 0
      }
    }
  </style>
</head>

<body>
  <div class="wrap">
    <button class="btn" onclick="window.print()">Print / Save as PDF</button>
    <div class="top">
      <div>
        <h1>Tax Invoice</h1>
        <div class="muted">{{ $payment->invoiceNumber() }} · {{ $payment->paid_at->format('d M Y') }}</div>
      </div>
      <div class="r"><b>{{ config('wantrix.billing.company.name') }}</b><br>
        @if(config('wantrix.billing.company.gstin'))GSTIN: {{ config('wantrix.billing.company.gstin') }}<br>@endif
        {!! nl2br(e(config('wantrix.billing.company.address'))) !!}<br>{{ config('wantrix.billing.company.email') }}
      </div>
    </div>
    <div style="margin-top:24px">
      <div class="muted">Billed to</div><b>{{ $payment->vendor->name }}</b><br>
      @if($payment->vendor->gstin)GSTIN: {{ $payment->vendor->gstin }}<br>@endif{!! nl2br(e($payment->vendor->address))
      !!}
    </div>
    <table>
      <tr>
        <th>Description</th>
        <th class="r">Amount</th>
      </tr>
      @if($lines['credit'] > 0)
      <tr>
        <td>{{ $payment->plan->name }} plan, list price incl. GST</td>
        <td class="r">@money($lines['list_price'])</td>
      </tr>
      <tr>
        <td>Referral credit applied</td>
        <td class="r">- @money($lines['credit'])</td>
      </tr>
      @endif
      <tr>
        <td>{{ $payment->plan->name }} plan, {{ $payment->plan->duration_days }} days<br><span class="muted">Payment
            ref: {{ $payment->razorpay_payment_id }}</span></td>
        <td class="r">@money($lines['base'])</td>
      </tr>
      @if($lines['gst_percent'] > 0)<tr>
        <td>GST @ {{ rtrim(rtrim(number_format($lines['gst_percent'], 2), '0'), '.') }}%</td>
        <td class="r">@money($lines['gst'])</td>
      </tr>@endif
      <tr>
        <th>Total paid</th>
        <th class="r">@money($lines['total'])</th>
      </tr>
    </table>
    <p class="muted" style="margin-top:32px">This is a computer generated invoice.</p>
  </div>
</body>

</html>