@php
    $chat = app(\App\Services\Chat\ChatSettings::class);
    $chatAssets = fn (string $file) => asset($file) . '?v=' . filemtime(public_path($file));
@endphp
@if ($chat->actif())
{{-- Assistant de chat : seule la bulle est rendue ici ; chat.css et chat.js sont chargés au premier survol, focus, toucher ou clic (ou après une longue inactivité). Voir docs/CHAT.md. --}}
<style>
.ac-launch{position:fixed;left:16px;bottom:20px;z-index:990;display:inline-flex;align-items:center;gap:8px;height:52px;min-width:52px;padding:0 14px;border:0;border-radius:26px;background:#2F3BA2;color:#fff;font:600 15px/1 "DM Sans",system-ui,sans-serif;box-shadow:0 4px 18px rgba(16,16,16,.25);cursor:pointer}
.ac-launch svg{width:24px;height:24px;flex:0 0 24px}
.ac-launch:hover{background:#242E85}
.ac-launch:focus-visible{outline:3px solid #101010;outline-offset:3px}
@media(max-width:1199px){.ac-launch{bottom:88px}.ac-launch .ac-launch-txt{display:none}.ac-launch{padding:0;width:52px;justify-content:center}}
</style>
<button type="button" id="adjia-chat-btn" class="ac-launch" aria-haspopup="dialog" aria-expanded="false" aria-controls="adjia-chat-panel" aria-keyshortcuts="Alt+Shift+C"
    aria-label="{{ __('Une question ? Ouvrir l’assistant de chat') }}"
    data-js="{{ $chatAssets('frontend/amerce/js/chat.js') }}" data-css="{{ $chatAssets('frontend/amerce/css/chat.css') }}"
    data-url="{{ url('assistant') }}" data-privacy="{{ route('privacy.policy', [], false) }}" data-retention="{{ $chat->get('retention_jours') }}"
    data-accueil="{{ app(\App\Services\Chat\Placeholders::class)->resolve($chat->get('accueil')) }}">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.4 8.6 8.6 0 0 1-3.6-.8L3 21l1.9-5.1A8.4 8.4 0 0 1 3 11.5 8.5 8.5 0 0 1 12 3a8.5 8.5 0 0 1 9 8.5z"/></svg>
    <span class="ac-launch-txt">{{ __('Une question ?') }}</span>
</button>
<script>
(function(){var b=document.getElementById('adjia-chat-btn'),l=0,d=document;function L(){if(l){return}l=1;var s=d.createElement('link');s.rel='stylesheet';s.href=b.dataset.css;d.head.appendChild(s);s=d.createElement('script');s.src=b.dataset.js;s.onload=function(){window.AdjiaChat&&AdjiaChat.init(b)};d.body.appendChild(s)}
['pointerenter','focus','touchstart'].forEach(function(e){b.addEventListener(e,function(){L()},{once:true,passive:true})});
b.addEventListener('click',function(){if(!window.AdjiaChat){b.dataset.open=1;L()}});
d.addEventListener('keydown',function(e){if(e.altKey&&e.shiftKey&&e.code==='KeyC'&&!window.AdjiaChat){e.preventDefault();b.dataset.open=1;L()}});
addEventListener('load',function(){setTimeout(function(){(window.requestIdleCallback||setTimeout)(function(){L()})},12000)})})();
</script>
@endif
