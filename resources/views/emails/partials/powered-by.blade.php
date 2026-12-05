{{-- HisabKitab feature — this file carries HisabKitab changes --}}
@if ($poweredBy = \App\Support\PoweredBy::clientState())
Powered by <a class="footer-link" href="{{ str_starts_with($poweredBy['url'], '/') ? url($poweredBy['url']) : $poweredBy['url'] }}" target="_blank">{{ $poweredBy['name'] }}</a>
@endif
