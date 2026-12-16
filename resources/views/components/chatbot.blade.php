@if(config('chatbot.enabled'))
<link rel="stylesheet" href="{{ asset('assets/css/nbc-chatbot.css') }}?v={{ filemtime(public_path('assets/css/nbc-chatbot.css')) }}">
<div id="nbc-chatbot" data-endpoint="{{ route('chatbot.messages', [], false) }}">
    <button type="button" class="launch" aria-controls="nbc-panel" aria-expanded="false"><i class="fa-regular fa-comment"></i> <span>Chat with us</span></button>
    <section id="nbc-panel" role="dialog" aria-labelledby="nbc-title" hidden>
        <div class="bar">
            <strong id="nbc-title">NBC • Shopping assistant</strong>
            <select aria-label="Language / භාෂාව"><option value="en">English</option><option value="si">සිංහල</option></select>
            <button type="button" class="close-chat" aria-label="Close">×</button>
        </div>
        <div class="thread" role="log" aria-live="polite"></div>
        <div class="activity" role="status"></div>
        <div class="suggestions"></div>
        <form>
            <textarea rows="1" maxlength="{{ config('chatbot.max_message_length') }}" required></textarea>
            <button type="submit">Send</button>
        </form>
        <div class="foot"><button type="button" class="reset"></button><button type="button" class="support"></button></div>
    </section>
</div>
<script defer src="{{ asset('assets/js/nbc-chatbot.js') }}?v={{ filemtime(public_path('assets/js/nbc-chatbot.js')) }}"></script>
@endif
