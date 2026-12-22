@extends('public.legal')
@section('legal_title', 'Privacy Policy')
@section('legal')
@php $co = config('wantrix.billing.company.name'); $mail = config('wantrix.billing.company.email'); @endphp
<h1>Privacy Policy</h1>
<p>{{ $co }} ("we", "us") provides {{ config('wantrix.name') }}, a platform that lets businesses manage customer conversations on WhatsApp. This policy explains what data we handle and why.</p>

<h2>1. Who is who</h2>
<p>For account holders (businesses and partners) we are the <b>data controller</b>. For the customers of a business whose chats are processed in the platform, the business is the controller and we act as its <b>data processor</b>.</p>

<h2>2. Data we collect</h2>
<ul><li>Account data: name, email, phone, business name, GSTIN and address, password (stored hashed).</li>
<li>Billing data: plans, payments, invoices. Card and UPI details are handled by Razorpay and are never stored by us.</li>
<li>WhatsApp data processed for a business: phone numbers, profile names, messages, media, delivery status, templates and contacts the business adds.</li>
<li>Technical data: IP address, browser, logs needed for security and troubleshooting.</li>
<li>Partner data: payout details (UPI or bank account) entered by partners.</li></ul>

<h2>3. How we use data</h2>
<ul><li>To provide the service: send and receive WhatsApp messages, run chatbots, automations and campaigns.</li>
<li>To bill, prevent fraud, and keep the platform secure.</li>
<li>To communicate about your account, such as plan reminders.</li></ul>
<p>We do not sell personal data.</p>

<h2>4. Who we share data with</h2>
<ul><li><b>Meta Platforms</b> (WhatsApp Business Cloud API) to deliver messages.</li>
<li><b>Razorpay</b> to process payments.</li>
<li>The <b>AI provider chosen by the business</b> (OpenAI or Anthropic), only when the business switches the AI assistant on with its own key.</li>
<li>Hosting and email providers who work for us under confidentiality terms, and authorities when the law requires it.</li></ul>

<h2>5. Retention and security</h2>
<p>We keep data while an account is active and for a limited time afterwards for legal and accounting reasons. Access tokens and secrets are encrypted at rest. Access is restricted by role.</p>

<h2>6. Your rights</h2>
<p>You may ask to access, correct or delete your data. See <a href="/data-deletion" class="font-semibold text-brand-700 underline">how to request deletion</a>. Customers of a business should contact that business first.</p>

<h2>7. Contact</h2>
<p>{{ $co }}@if($mail) · <a class="font-semibold text-brand-700 underline" href="mailto:{{ $mail }}">{{ $mail }}</a>@endif</p>
@endsection
