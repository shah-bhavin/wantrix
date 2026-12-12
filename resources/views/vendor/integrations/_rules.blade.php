{{-- Shopify rules editor. Needs: $rules (array). Uses global JS consts TPL and TOPICS. --}}
<div x-data="{rules:@js($rules)}" class="space-y-2">
  <template x-for="(r,i) in rules" :key="i">
    <div class="space-y-2 rounded-xl border bg-slate-50 p-3">
      <div class="flex gap-2">
        <select x-model="r.topic" class="input"><template x-for="(label,key) in TOPICS" :key="key"><option :value="key" x-text="label"></option></template></select>
        <button type="button" @click="rules.splice(i,1)" class="text-red-600 px-2">✕</button>
      </div>
      <select x-model.number="r.template_id" class="input"><option value="">Approved template…</option><template x-for="t in TPL" :key="t.id"><option :value="t.id" x-text="t.name"></option></template></select>
      <p class="text-xs text-slate-500" x-show="r.template_id" x-text="TPL.find(t=>t.id===r.template_id)?.body"></p>
      <textarea x-model="r.varsText" rows="3" placeholder="One variable per line, e.g.&#10;@{{customer.first_name}}&#10;@{{name}}&#10;@{{total_price}} @{{currency}}&#10;@{{order_status_url}}" class="input font-mono text-xs"></textarea>
      <div class="flex flex-wrap gap-3 items-center text-xs">
        <label>Delay <input type="number" min="0" x-model.number="r.delay_minutes" class="input !w-20 !py-1"> min</label>
        <label><input type="checkbox" x-model="r.require_consent"> require marketing consent</label>
        <label><input type="checkbox" x-model="r.enabled"> enabled</label>
      </div>
    </div>
  </template>
  <button type="button" @click="rules.push({topic:'orders/create',template_id:'',varsText:'',delay_minutes:0,require_consent:false,enabled:true})" class="text-emerald-700 text-xs">+ Add rule</button>
  <input type="hidden" name="rules" :value="JSON.stringify(rules)">
</div>
