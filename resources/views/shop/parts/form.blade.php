{{-- ฟอร์มขอข้อมูล $c = สินค้า (ว่าง = ติดต่อทั่วไป) --}}
<form action="{{ route('shop.ask') }}" method="POST" data-lead novalidate class="{{ $class ?? '' }}">
    @csrf @if ($c ?? null)<input type="hidden" name="item" value="{{ $c['id'] }}">@endif<input type="hidden" name="t" value="{{ \Illuminate\Support\Facades\Crypt::encryptString((string) time()) }}">
    <header><h2>{{ $title }}</h2>@if ($dlg ?? false)<button type="button" class="sf-round" data-close aria-label="ปิด"><i class="bi bi-x-lg" aria-hidden="true"></i></button>@endif</header>
    @if ($errors->any())<p class="sf-err" role="alert">{{ $errors->first() }}</p>@endif
    <label class="sf-f"><span>ชื่อบริษัทหรือหน่วยงาน <em>*</em></span><input class="sf-in" name="company" maxlength="160" autocomplete="organization" value="{{ old('company') }}"></label>
    <div class="sf-two"><label class="sf-f"><span>ชื่อผู้ติดต่อ <em>*</em></span><input class="sf-in" name="name" maxlength="120" autocomplete="name" value="{{ old('name') }}"></label><label class="sf-f"><span>เบอร์โทร <em>*</em></span><input class="sf-in" name="phone" type="tel" inputmode="tel" maxlength="30" autocomplete="tel" value="{{ old('phone') }}"></label></div>
    <label class="sf-f"><span>อีเมล</span><input class="sf-in" name="email" type="email" inputmode="email" maxlength="120" autocomplete="email" value="{{ old('email') }}"></label>
    <label class="sf-f"><span>อยากให้ช่วยเรื่องอะไร</span><textarea class="sf-in" name="message" maxlength="1000" rows="3" placeholder="เช่น มี 5 สาขา อยากรู้ราคาและเวลาติดตั้ง">{{ old('message') }}</textarea></label>
    <label class="sf-trap" aria-hidden="true">เว็บไซต์<input name="website" tabindex="-1" autocomplete="off"></label>
    <label class="sf-check"><input type="checkbox" name="consent" value="1"><span>{{ \App\Support\Storefront::consent() }} ตาม<a href="{{ route('shop.privacy') }}" target="_blank">นโยบายความเป็นส่วนตัว</a></span></label>
    <label class="sf-check"><input type="checkbox" name="mail_ok" value="1"><span>{{ \App\Support\Storefront::consent(\App\Support\Storefront::MAIL) }} (ไม่บังคับ)</span></label>
    <button type="submit" class="sf-btn is-go is-block">ส่งให้ทีมงาน</button>
</form>
