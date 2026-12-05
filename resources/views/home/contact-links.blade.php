@if($address)<p>{{ $address }}</p>@endif
@if($settings['email'])<a href="mailto:{{ $settings['email'] }}"><bdi>{{ $settings['email'] }}</bdi></a>@endif
@if($settings['phone'])<a href="tel:{{ preg_replace('/[^+0-9]/', '', $settings['phone']) }}"><bdi>{{ $settings['phone'] }}</bdi></a>@endif
@if($settings['whatsapp'])<a href="https://wa.me/{{ $settings['whatsapp'] }}">{{ __('site.chat_on_whatsapp') }}</a>@endif
