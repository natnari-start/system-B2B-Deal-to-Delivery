{{-- $c จาก Storefront::card() --}}
<article class="sf-item">
    <div class="sf-pic">@if ($c['thumb'])<img src="{{ $c['thumb'] }}" alt="{{ $c['name'] }}" loading="lazy" width="640" height="480">@else @include('shop.parts.ph')@endif @if ($c['pin'])<span class="sf-tag">แนะนำ</span>@endif</div>
    <div class="sf-info">
        @if ($c['cat'])<span class="sf-cat">{{ $c['cat'] }}</span>@endif
        <h3><a href="{{ $c['url'] }}">{{ $c['name'] }}</a></h3>
        @if ($c['teaser'])<p class="teaser">{{ $c['teaser'] }}</p>@endif
        <div class="foot">@if ($c['price'])<span class="sf-price">{{ $c['price'] }}</span>@else<span class="sf-ask">สอบถามราคา</span>@endif<i class="bi bi-arrow-right" aria-hidden="true"></i></div>
    </div>
</article>
