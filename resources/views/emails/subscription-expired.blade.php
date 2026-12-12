<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto">
  <h2>Your plan has ended</h2>
  <p>The <b>{{ $subscription->plan->name }}</b> plan for <b>{{ $subscription->vendor->name }}</b> has ended. Your data is safe, but sending messages is paused.</p>
  <p><a href="{{ url('/billing') }}" style="background:#059669;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none">Choose a plan</a></p>
</div>
