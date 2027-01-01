<?php

namespace App\Http\Controllers;

use App\Models\QuickLink;
use App\Services\Links\QuickLinkTracker;
use App\Support\VendorContext;
use Illuminate\Http\Request;

/** The two PUBLIC addresses: /q/CODE (the link and QR target) and /w/CODE.js (the website chat button). */
class QuickLinkController extends Controller
{
    protected function find(string $code): ?QuickLink
    {
        return VendorContext::withoutVendor(fn () => QuickLink::with('account')->where('code', strtolower($code))->where('is_active', true)->first());
    }

    /** Counts the visit, then sends the person to WhatsApp with the text already typed. */
    public function go(Request $request, string $code, QuickLinkTracker $tracker)
    {
        $link = $this->find($code);
        $target = $link ? VendorContext::run($link->vendor_id, fn () => $link->whatsappUrl()) : null;
        abort_unless($link && $target, 404, 'This link is not active.');

        if (! $tracker->isRobot($request->userAgent())) {
            VendorContext::run($link->vendor_id, fn () => $tracker->hit($link, (string) $request->query('s', 'link')));
        }
        return redirect()->away($target);
    }

    /** A small script a business pastes on its website. It adds a floating WhatsApp button. */
    public function widget(string $code)
    {
        $link = $this->find($code);
        abort_unless($link, 404);

        $config = json_encode([
            'url' => $link->shortUrl('widget'), 'text' => $link->widget_text, 'greeting' => $link->widget_greeting,
            'color' => preg_match('/^#[0-9a-f]{6}$/i', $link->widget_color) ? $link->widget_color : '#25D366',
            'side' => $link->widget_position === 'left' ? 'left' : 'right', 'delay' => (int) $link->widget_delay,
        ], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $js = <<<JS
(function () {
  if (window.__wxChat) return; window.__wxChat = 1;
  var c = {$config}, d = document;
  function build() {
    var box = d.createElement('div');
    box.style.cssText = 'position:fixed;bottom:20px;' + c.side + ':20px;z-index:2147483000;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;display:flex;flex-direction:column;align-items:' + (c.side === 'left' ? 'flex-start' : 'flex-end') + ';gap:10px';
    if (c.greeting) {
      var g = d.createElement('div');
      g.style.cssText = 'max-width:240px;background:#fff;color:#111b21;padding:10px 14px;border-radius:12px;font-size:14px;box-shadow:0 6px 24px rgba(0,0,0,.18);position:relative';
      g.textContent = c.greeting;
      var x = d.createElement('span'); x.textContent = '\\u00d7'; x.style.cssText = 'position:absolute;top:-8px;right:-8px;width:20px;height:20px;border-radius:50%;background:#667781;color:#fff;font-size:14px;line-height:20px;text-align:center;cursor:pointer';
      x.onclick = function () { g.remove(); }; g.appendChild(x); box.appendChild(g);
    }
    var a = d.createElement('a'); a.href = c.url; a.target = '_blank'; a.rel = 'noopener';
    a.style.cssText = 'display:flex;align-items:center;gap:8px;background:' + c.color + ';color:#fff;padding:12px 18px;border-radius:999px;text-decoration:none;font-weight:600;font-size:15px;box-shadow:0 6px 20px rgba(0,0,0,.28)';
    a.innerHTML = '<svg width="22" height="22" viewBox="0 0 24 24" fill="#fff"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5.1-1.3A10 10 0 1 0 12 2Zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.8s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.4.6c-.1.2-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.7-.1l1.9.9c.3.1.5.2.6.3.1.2.1.8-.1 1.4Z"/></svg><span></span>';
    a.lastChild.textContent = c.text; box.appendChild(a); d.body.appendChild(box);
  }
  setTimeout(function () { if (d.body) build(); else d.addEventListener('DOMContentLoaded', build); }, Math.max(0, c.delay) * 1000);
})();
JS;
        return response($js, 200, ['Content-Type' => 'application/javascript; charset=utf-8', 'Cache-Control' => 'public, max-age=300']);
    }
}
