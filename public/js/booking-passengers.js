// Thông báo nổi khi sắp hết giờ giữ ghế.
window.seatWarn = message => {
    const note = document.createElement('div');
    note.className = 'seat-warn';
    note.setAttribute('role', 'alert');
    note.textContent = message;
    document.body.append(note);
    setTimeout(() => note.remove(), 8000);
};
// Đồng hồ giữ ghế, dùng ở trang chọn ghế và trang điền thông tin.
window.seatHold = (() => {
    const box = document.querySelector('[data-seat-hold]');
    let end = 0, timer, warned = false;
    function draw() {
        const left = Math.max(0, Math.ceil((end - Date.now()) / 1000));
        box.classList.toggle('is-low', left < 60);
        if (left <= 60 && left > 0 && !warned) { warned = true; seatWarn(box.dataset.late ? 'Còn 1 phút giữ ghế. Bạn hoàn tất thông tin để không mất chỗ nhé.' : 'Còn 1 phút giữ ghế. Hết giờ bạn sẽ phải chọn lại ghế.'); }
        if (left) box.querySelector('b').textContent = Math.floor(left / 60) + ':' + String(left % 60).padStart(2, '0');
        else {
            clearInterval(timer);
            if (box.dataset.late) box.textContent = box.dataset.late;
            else box.hidden = true;
            document.dispatchEvent(new Event('seat-hold-ended'));
        }
    }
    return seconds => {
        if (!box) return;
        clearInterval(timer);
        end = Date.now() + seconds * 1000;
        if (seconds > 60) warned = false;
        box.hidden = !seconds && !box.dataset.late;
        if (box.hidden) return;
        timer = setInterval(draw, 1000);
        draw();
    };
})();
{
    const box = document.querySelector('[data-seat-hold]');
    if (box) window.seatHold(Number(box.dataset.seatHold));
}
(() => {
 const form=document.querySelector('[data-passenger-form]');if(!form)return;
 // Hết giờ thì lưu thông tin đang điền rồi về trang chọn ghế.
 document.addEventListener('seat-hold-ended',()=>form.requestSubmit(form.querySelector('[name=intent]')));
 const back=document.querySelector('.booking-back');
 if(back)back.addEventListener('click',event=>{event.preventDefault();form.requestSubmit(form.querySelector('[name=intent]'))});
 form.addEventListener('submit',event=>{if(event.submitter?.name==='intent'||!form.checkValidity())return;const submit=form.querySelector('.tt-pay-button');if(submit){submit.disabled=true;submit.textContent='Đang tạo đơn…'}});
})();
