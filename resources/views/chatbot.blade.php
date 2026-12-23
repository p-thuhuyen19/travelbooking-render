<style>
#chatbot{position:fixed;right:16px;bottom:16px;z-index:1000;width:min(340px,calc(100vw - 32px));background:#fff;color:#222;border:1px solid #cdd9df;border-radius:14px;box-shadow:0 10px 30px #0004;font:14px/1.4 Arial,sans-serif;overflow:hidden}
#chatbot[hidden]{display:none}
#chatbot header{display:flex;gap:4px;align-items:center;background:#0f6e7c;color:#fff;padding:10px 14px}
#chatbot header strong{margin-right:auto}
#chatbot header button{display:grid;place-items:center;flex:0 0 24px;height:30px;padding:0;background:none;border:0;border-radius:5px;color:#fff;font:600 20px/1 Arial,sans-serif;cursor:pointer}
#chatbot header button:hover,#chatbot header button:focus-visible{background:#ffffff26}
#chatbot .log{height:min(320px,50vh);overflow-y:auto;padding:4px 10px}
#chatbot .log p{margin:8px 0;padding:8px 10px;border-radius:10px;background:#f1f3f5;white-space:pre-wrap}
#chatbot .log p.me{background:#d9f1f4;margin-left:40px}
#chatbot .quick{padding:0 8px}
#chatbot .quick button{margin:2px;border:1px solid #0f6e7c;background:#fff;color:#0f6e7c;border-radius:14px;padding:4px 10px;cursor:pointer}
#chatbot form{display:flex;gap:6px;padding:10px}
#chatbot input[name=message]{flex:1;min-width:0;padding:8px;border:1px solid #bbc;border-radius:8px}
#chatbot form button{background:#0f6e7c;color:#fff;border:0;border-radius:8px;padding:0 14px;cursor:pointer}
#chatbot{max-height:calc(100dvh - 32px);overflow:auto;transform-origin:bottom right}
#chatbot .log{overflow-wrap:anywhere}
#chatFloatingBtn.travel-launcher,.portal-quick-support.travel-launcher{
    position:fixed;inset:auto 18px max(18px,env(safe-area-inset-bottom)) auto;z-index:999;
    width:52px;height:52px;box-sizing:border-box;border-radius:50%;padding:0;border:0;
    display:grid;place-items:center;background:#096d79;color:white;cursor:pointer;
    box-shadow:0 4px 14px #063d5133;transition:background .2s;
}
.travel-launcher[hidden]{display:none!important}
.travel-launcher.travel-launcher:hover{background:#075966}
.travel-launcher.unread::after{content:"";position:absolute;right:1px;top:1px;width:10px;height:10px;border-radius:50%;background:#dc3545;border:2px solid white}
</style>
<section id="chatbot" role="dialog" aria-label="TravelBooking AI Chatbot" hidden>
    <header><strong>TravelBooking AI Chatbot</strong><button type="button" class="minimize" aria-label="Thu nhỏ">−</button><button type="button" class="close" aria-label="Đóng">×</button></header>
    <div class="log" aria-live="polite"><p>Xin chào! Bạn cứ hỏi về chuyến đi, giá vé, ưu đãi, cách đặt vé hoặc đơn của bạn.</p></div>
    <div class="quick">
        @foreach(['Cách đặt vé', 'Có chuyến nào?', 'Ưu đãi', 'Thanh toán', 'Tra cứu đơn'] as $question)
            <button type="button">{{ $question }}</button>
        @endforeach
    </div>
    <form action="{{ route('chatbot') }}" method="post">
        @csrf
        <input name="message" maxlength="300" placeholder="Nhập câu hỏi..." aria-label="Câu hỏi" autocomplete="off" required>
        <button type="submit">Gửi</button>
    </form>
</section>
<script>
(() => {
    const root = document.getElementById('chatbot'), form = root.querySelector('form');
    const log = root.querySelector('.log'), input = form.elements.message, send = form.querySelector('button');
    const add = (text, mine) => {
        const p = document.createElement('p');
        p.textContent = text;
        if (mine) p.className = 'me';
        log.append(p);
        log.scrollTop = log.scrollHeight;
        return p;
    };
    const launcher = document.querySelector('.portal-quick-support, #chatFloatingBtn');
    if (!launcher) return;
    launcher.classList.add('travel-launcher');
    launcher.hidden = false;
    launcher.removeAttribute('title');
    launcher.setAttribute('aria-label', 'Mở trò chuyện');
    launcher.setAttribute('aria-controls', 'chatbot');
    launcher.setAttribute('aria-expanded', 'false');
    if (!launcher.querySelector('svg') || launcher.id === 'chatFloatingBtn') launcher.innerHTML = '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a9 9 0 0 1-12.7 8.2L3 21l1.4-5A9 9 0 1 1 21 11.5Z"/><path d="M8 10h8M8 14h5"/></svg>';
    let closing = false;
    function toggleChat(open) {
        if (closing || open === !root.hidden) return;
        const animate = root.animate && !matchMedia('(prefers-reduced-motion: reduce)').matches;
        const frames = [{opacity:0, transform:'translateY(12px) scale(.92)'}, {opacity:1, transform:'none'}];
        launcher.setAttribute('aria-expanded', String(open));
        if (open) {
            launcher.hidden = true;
            launcher.classList.remove('unread');
            launcher.setAttribute('aria-label','Mở trò chuyện');
            root.hidden = false;
            if (animate) root.animate(frames, {duration:210, easing:'ease-out'});
            log.scrollTop = log.scrollHeight;
            input.focus({preventScroll:true});
        } else {
            closing = true;
            const finish = () => {
                root.hidden = true;
                launcher.hidden = false;
                closing = false;
                launcher.focus({preventScroll:true});
            };
            if (animate) root.animate(frames, {direction:'reverse',duration:200,easing:'ease-out'}).finished.then(finish,finish);
            else finish();
        }
    }
    root.querySelector('.minimize').onclick = () => toggleChat(false);
    root.querySelector('.close').onclick = () => toggleChat(false);
    root.addEventListener('keydown', event => { if (event.key === 'Escape') toggleChat(false); });
    const key = 'travel.chat.' + @json(auth()->id() ?? 'guest') + '.{{ substr(hash('sha256', session()->getId()),0,16) }}';
    let history = [];
    try { history = JSON.parse(sessionStorage.getItem(key) || '[]'); history.forEach(([q,a]) => { add(q,true); add(a,false); }); } catch { history = []; }
    // Bắt ở pha capture để thay hộp thoại hoặc khung chat cũ của nút.
    document.addEventListener('click', event => {
        if (!event.target.closest(@json(config('chatbot.triggers')))) return;
        event.preventDefault();
        event.stopImmediatePropagation();
        toggleChat(true);
    }, true);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (send.disabled || !input.value.trim()) return;
        const body = new FormData(form);
        add(input.value, true);
        input.value = '';
        send.disabled = true;
        const answer = add('Đang trả lời...');
        try {
            const res = await fetch(form.action, {method: 'POST', body, headers: {Accept: 'application/json'}});
            if (!res.ok) throw res.status;
            answer.textContent = (await res.json()).reply;
            if (root.hidden || closing) {
                launcher.classList.add('unread');
                launcher.setAttribute('aria-label','Mở trò chuyện, có phản hồi mới');
            }
            history.push([body.get('message'), answer.textContent]);
            try { sessionStorage.setItem(key, JSON.stringify(history.slice(-6))); } catch {}
        } catch (status) {
            answer.textContent = status === 429 ? 'Bạn hỏi nhanh quá, vui lòng chờ một phút.' : 'Có lỗi, vui lòng tải lại trang và thử lại.';
        }
        send.disabled = false;
        log.scrollTop = log.scrollHeight;
    });
    root.querySelectorAll('.quick button').forEach(button => button.addEventListener('click', () => {
        input.value = button.textContent;
        form.requestSubmit();
    }));
})();
</script>
