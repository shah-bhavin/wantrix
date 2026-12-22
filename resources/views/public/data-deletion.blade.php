@extends('public.legal')
@section('legal_title', 'Data Deletion')
@section('legal')
@php $mail = config('wantrix.billing.company.email'); @endphp
<h1>How to request deletion of your data</h1>
<p>You can ask us to delete the personal data we hold about you at any time.</p>
<h2>Account holders (businesses and partners)</h2>
<ul><li>Send a request from the email address of your account to <b>{{ $mail ?: 'our support email' }}</b> with the subject "Delete my data".</li>
<li>We confirm your identity and delete your account and its data within 30 days. Records we must keep by law (such as invoices) are kept for the required period.</li>
<li>Disconnecting WhatsApp: you can also remove the number yourself under Settings, then WhatsApp numbers. This stops all messaging for it.</li></ul>
<h2>Customers who chatted with a business</h2>
<p>Your conversation belongs to the business you wrote to. Please contact that business and ask it to delete your data; it can do so from the platform. You can also write to us and we will pass your request on.</p>
<h2>What is deleted</h2>
<p>Profile and login data, contacts, conversations, messages, templates, campaigns, bot flows and saved settings of the account. Backups are overwritten within 35 days.</p>
@endsection
