{{--
  The school's letterhead for printed reports: logo, name, address and contact on the left, the
  date printed on the right. The report's own title lines (h4) follow it and are styled by the
  print kit (layouts/printable, class "pk").
--}}
@php
    $general = tenancy()->tenant->system_info['general'] ?? [];
    $schoolName = ($general['name'] ?? '') ?: ($general['title'] ?? '');
    // The short title often names the campus or branch, e.g. "(campus I)": keep it beside the name.
    $branch = ($general['title'] ?? '') !== $schoolName ? ($general['title'] ?? '') : '';
    $contact = collect([$general['contact_no'] ?? null, $general['contact_email'] ?? null])->filter()->implode(' · ');
@endphp
<header class="pk-letterhead">
    <div class="pk-school">
        <img src="{{ ! empty($general['logo']) ? route('system-setting.logo') : asset('img/logo-1.png') }}" alt="" class="pk-logo">
        <div>
            <div class="pk-name">{{ $schoolName }}@if($branch !== '') <span class="pk-branch">{{ $branch }}</span>@endif</div>
            @if(! empty($general['address']))<div class="pk-small">{{ $general['address'] }}</div>@endif
            @if($contact !== '')<div class="pk-small">{{ $contact }}</div>@endif
        </div>
    </div>
    <div class="pk-printed pk-small">Printed {{ now()->format('d M Y, h:i A') }}</div>
</header>
