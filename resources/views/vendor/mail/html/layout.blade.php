@php($dir = app()->getLocale() === 'ar' ? 'rtl' : 'ltr')
@php($align = $dir === 'rtl' ? 'right' : 'left')
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $dir }}">
<head>
<title>{{ __('email-layout.brand') }}</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta http-equiv="Content-Type" content="text/html; charset=UTF-8">
<meta name="color-scheme" content="light">
<meta name="supported-color-schemes" content="light">
<style>
@media only screen and (max-width: 600px) {
.wrapper-cell { padding: 16px 10px !important; }
.content-cell { padding: 28px 22px !important; }
.code-digits { font-size: 30px !important; letter-spacing: 6px !important; }
}
</style>
</head>
<body dir="{{ $dir }}">
@isset($preheader)
<div style="display: none; max-height: 0; overflow: hidden;">{{ $preheader }}</div>
@endisset
<table class="wrapper" dir="{{ $dir }}" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="wrapper-cell" align="center">
<table class="card" dir="{{ $dir }}" align="center" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="header" align="center">
<img class="logo" src="cid:muwrid-logo.png" width="180" height="68" alt="{{ __('email-layout.brand') }}">
</td>
</tr>
<tr>
<td class="rule" height="3">&nbsp;</td>
</tr>
<tr>
<td class="content-cell" dir="{{ $dir }}" align="{{ $align }}" style="text-align: {{ $align }};">
{!! Illuminate\Mail\Markdown::parse($slot) !!}
{!! $subcopy ?? '' !!}
</td>
</tr>
</table>
<table class="footer" dir="{{ $dir }}" align="center" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="footer-cell" align="center">
{!! $footer ?? '' !!}
</td>
</tr>
</table>
</td>
</tr>
</table>
</body>
</html>
