(() => {
    'use strict';
    const $ = id => document.getElementById(id);
    const url = document.querySelector('main').dataset.url;
    const video = $('video'), canvas = document.createElement('canvas');
    let busy = false, waiting = null, lastText = '', lastSeen = 0, audio;

    function beep(ok) {
        try {
            audio ??= new AudioContext();
            const tone = audio.createOscillator(), gain = audio.createGain();
            tone.frequency.value = ok ? 1100 : 260;
            gain.gain.value = .15;
            tone.connect(gain).connect(audio.destination);
            tone.start();
            tone.stop(audio.currentTime + (ok ? .15 : .5));
        } catch {}
        navigator.vibrate?.(ok ? 80 : [150, 80, 150]);
    }

    function show(data) {
        $('result').dataset.status = data.status;
        $('title').textContent = data.title;
        $('message').textContent = data.message;
        $('ticket').hidden = !data.ticket;
        document.querySelectorAll('[data-field]').forEach(f => { f.textContent = data.ticket?.[f.dataset.field] || ''; });
        $('confirm').hidden = !data.confirm;
        if (matchMedia('(max-width: 760px)').matches) $('result').scrollIntoView({behavior: 'smooth', block: 'nearest'});
    }

    async function check(code, confirmed = false) {
        if (busy || !code) return;
        busy = true;
        waiting = null;
        try {
            const r = await fetch(url, {method: 'POST', headers: {'Content-Type': 'application/json', Accept: 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content}, body: JSON.stringify({code, confirmed})});
            if (r.status === 401 || r.status === 419) { location.reload(); return; }
            if (r.status === 403) throw new Error('Tài khoản của bạn không có quyền soát vé.');
            if (!r.ok) throw new Error('Máy chủ chưa xử lý được. Vui lòng quét lại.');
            const data = await r.json();
            show(data);
            beep(data.status === 'ok');
            if (data.confirm) waiting = code;
            if (data.status === 'ok') {
                const li = document.createElement('li'), time = document.createElement('time'), name = document.createElement('span');
                time.textContent = new Date().toLocaleTimeString('vi-VN');
                name.textContent = data.ticket.passenger + ' · ' + data.ticket.seat;
                li.append(time, name);
                $('recent').prepend(li);
                while ($('recent').children.length > 8) $('recent').lastElementChild.remove();
            }
        } catch (e) {
            show({status: 'warning', title: 'Chưa kiểm tra được', message: e instanceof TypeError ? 'Mất kết nối tới máy chủ. Vui lòng quét lại.' : e.message});
            beep(false);
            lastText = '';
        } finally { busy = false; }
    }

    function loop() {
        // Đang chờ nhân viên quyết định thì không quét vé khác.
        if (!busy && !waiting && video.readyState >= 2) {
            const scale = Math.min(1, 640 / video.videoWidth);
            canvas.width = video.videoWidth * scale;
            canvas.height = video.videoHeight * scale;
            const c = canvas.getContext('2d', {willReadFrequently: true});
            c.drawImage(video, 0, 0, canvas.width, canvas.height);
            const text = jsQR(c.getImageData(0, 0, canvas.width, canvas.height).data, canvas.width, canvas.height, {inversionAttempts: 'dontInvert'})?.data;
            const now = Date.now();
            if (text) {
                // Vé còn nằm trước camera thì không gửi lại, tránh tự báo "đã sử dụng".
                if (text !== lastText || now - lastSeen > 3000) { lastText = text; check(text); }
                lastSeen = now;
            }
        }
        setTimeout(loop, 120);
    }

    $('start').addEventListener('click', async () => {
        if (!navigator.mediaDevices?.getUserMedia) {
            $('hint').textContent = 'Trình duyệt chỉ cho dùng camera ở localhost hoặc link https (ngrok).';
            return;
        }
        try {
            video.srcObject = await navigator.mediaDevices.getUserMedia({video: {facingMode: 'environment', width: {ideal: 1280}}, audio: false});
            await video.play();
            video.hidden = $('frame').hidden = false;
            $('start').hidden = true;
            loop();
        } catch (e) {
            $('hint').textContent = e.name === 'NotAllowedError' ? 'Bạn chưa cho phép dùng camera. Bấm biểu tượng ổ khóa trên thanh địa chỉ để cho phép.' : 'Không mở được camera. Bạn vẫn nhập được mã vé bên dưới.';
        }
    });
    $('manual').addEventListener('submit', event => {
        event.preventDefault();
        check($('code').value.trim());
        $('code').value = '';
        $('code').focus();
    });
    $('allow').addEventListener('click', () => { const code = waiting; if (code) check(code, true); });
    $('deny').addEventListener('click', () => { waiting = null; show({status: 'idle', title: 'Đã từ chối', message: 'Vé chưa bị đánh dấu sử dụng.'}); });
    if (matchMedia('(hover: hover)').matches) $('code').focus();
})();
