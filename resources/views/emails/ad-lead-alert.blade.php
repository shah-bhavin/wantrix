<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;color:#111b21">
  <h2 style="color:#008069">{{ $title }}</h2>
  <table style="width:100%;border-collapse:collapse">
    @foreach($rows as $label => $value)
      <tr><td style="padding:6px 0;color:#667781;width:35%">{{ $label }}</td><td style="padding:6px 0;font-weight:600">{{ $value }}</td></tr>
    @endforeach
  </table>
  <p style="margin-top:20px"><a href="{{ $url }}" style="background:#008069;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none">Open the chat</a></p>
  <p style="color:#667781;font-size:12px">Reply quickly: leads answered within minutes are far more likely to buy.</p>
</div>
