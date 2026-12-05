<x-success-toast/>
@if(session('error'))<div class="alert alert-error" role="alert"><x-icon name="help"/><span>{{ __(session('error')) }}</span></div>@endif
@if($errors->any())<div class="alert alert-error" role="alert"><div><strong>{{ __('Please check your details.') }}</strong><ul>@foreach($errors->all() as $error)<li>{{ __($error) }}</li>@endforeach</ul></div></div>@endif
