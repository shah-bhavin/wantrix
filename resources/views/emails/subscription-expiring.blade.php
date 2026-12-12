<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto">
  <h2>Your plan ends in {{ $daysLeft }} day(s)</h2>
  <p>Hi, your <b>{{ $subscription->plan->name }}</b> plan for <b>{{ $subscription->vendor->name }}</b> ends on {{ $subscription->ends_at->format('d M Y') }}.</p>
  <p>Renew now so your WhatsApp inbox, campaigns and automations keep working.</p>
  <p><a href="{{ url('/billing') }}" style="background:#059669;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none">Renew my plan</a></p>
</div>
