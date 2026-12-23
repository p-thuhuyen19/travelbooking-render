<!doctype html>
<html lang="vi">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đăng nhập quản trị · TravelBooking</title>
<link rel="stylesheet" href="{{ asset('css/admin-login.css') }}">
</head>
<body>
<main>
<aside>
<img src="{{ asset('images/admin-login.png') }}" alt="Vịnh Hạ Long">
<div><strong>TRAVELBOOKING</strong><h2>Đi muôn ngả<br>Chẳng ngại đường xa</h2></div>
</aside>
<section>
<strong>TRAVELBOOKING · Travel Admin</strong>
<h1>Đăng nhập quản trị</h1>
<p>Dùng tài khoản quản trị viên hoặc nhân viên của bạn.</p>
<form method="post" action="{{ route('admin.permissions.login.submit') }}" novalidate>
@csrf
<label for="email">Email <span>*</span></label>
<input type="email" id="email" name="email" autocomplete="username" required maxlength="150" value="{{ old('email') }}" placeholder="Nhập email" aria-describedby="email-error" aria-invalid="{{ $errors->has('email')?'true':'false' }}">
<small role="alert" id="email-error">{{ $errors->first('email') }}</small>
<label for="password">Mật khẩu <span>*</span></label>
<div class="password">
<input type="password" id="password" name="password" autocomplete="current-password" required maxlength="128" placeholder="Nhập mật khẩu" aria-describedby="password-error" aria-invalid="{{ $errors->has('password')?'true':'false' }}">
<button type="button" aria-label="Hiện mật khẩu" aria-pressed="false"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M2 12Q12 -3 22 12Q12 27 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M3 3L21 21"/></svg></button>
</div>
<small role="alert" id="password-error">{{ $errors->first('password') }}</small>
<button type="submit">Đăng nhập</button>
</form>
</section>
</main>
<script>
const form = document.querySelector('form');
const pass = form.elements.password;
const toggle = document.querySelector('.password button');
toggle.onclick = () => {
    const show = pass.type === 'password';
    pass.type = show ? 'text' : 'password';
    toggle.setAttribute('aria-pressed',String(show));
    toggle.setAttribute('aria-label',show ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
};
function report(input, message) {
    input.setAttribute('aria-invalid',String(Boolean(message)));
    document.getElementById(input.id+'-error').textContent = message;
}
form.oninput = e => report(e.target,'');
form.onsubmit = e => {
    const email = form.elements.email;
    report(email, !email.value ? 'Vui lòng nhập email.' : email.validity.valid ? '' : 'Email không hợp lệ.');
    report(pass, pass.value ? '' : 'Vui lòng nhập mật khẩu.');
    const first = form.querySelector('[aria-invalid="true"]');
    if (first) { e.preventDefault(); first.focus(); }
};
</script>
</body>
</html>
