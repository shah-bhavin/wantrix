@extends('public.legal')
@section('legal_title', 'Terms of Service')
@section('legal')
@php $co = config('wantrix.billing.company.name'); @endphp
<h1>Terms of Service</h1>
<p>These terms govern your use of {{ config('wantrix.name') }}, provided by {{ $co }}. By creating an account you agree to them.</p>

<h2>1. The service</h2>
<p>{{ config('wantrix.name') }} is software that connects to the WhatsApp Business Cloud API so that you can manage customer conversations. We are not WhatsApp or Meta and are not endorsed by them.</p>

<h2>2. Your responsibilities</h2>
<ul><li>Follow the WhatsApp Business Messaging Policy and Commerce Policy.</li>
<li>Only message people who agreed to hear from you, and stop when they ask (for example by replying STOP).</li>
<li>Keep your login and API keys safe. You are responsible for activity in your account.</li>
<li>Do not send spam, illegal, abusive or misleading content.</li></ul>

<h2>3. Plans, payment and renewal</h2>
<p>Plans run for a fixed number of days and do not renew automatically. Prices include GST unless stated. When a plan ends, sending is paused until you renew; your data stays available. Meta may charge you separately for WhatsApp conversations.</p>

<h2>4. Refunds</h2>
<p>Refund requests are reviewed case by case. A refunded payment may cancel related referral rewards or credits.</p>

<h2>5. Referral and partner programs</h2>
<p>Commissions and credits are calculated on the amount paid without GST, become payable after a waiting period, and are cancelled if the payment is refunded. We may change or end the programs for future payments.</p>

<h2>6. Suspension</h2>
<p>We may suspend an account that breaks these terms or the WhatsApp policies, or that puts the platform or its numbers at risk.</p>

<h2>7. Liability</h2>
<p>The service is provided "as is". To the extent the law allows, our liability is limited to the amount you paid in the last three months. We are not responsible for Meta restricting or banning a number.</p>

<h2>8. Changes and governing law</h2>
<p>We may update these terms; continued use means you accept the update. These terms follow the laws of India.</p>
@endsection
