    @component('mail::layout')
    {{-- Header --}}
    @slot('header')
        @component('mail::header', ['url' => ''])
        @if($data['company']['logo'])
            <img class="header-logo" src="{{asset($data['company']['logo'])}}" alt="{{$data['company']['name']}}">
        @else
            {{$data['company']['name']}}
        @endif
        @endcomponent
    @endslot

    {{-- Body --}}
    @if(!empty($data['payment_label']) && !empty($data['payment_link']))
        <h1 style="font-size: 23px; margin: 0 0 16px;">
            @lang('pdf_invoice_label') {{ $data['invoice']['invoice_number'] }}
        </h1>
        <p style="margin: 0 0 6px;">@lang('pdf_amount_due') <strong>{{ html_entity_decode(strip_tags($data['invoice']['formattedDueAmount'])) }}</strong></p>
        <p style="margin: 0 0 20px;">@lang('pdf_invoice_due_date') <strong>{{ $data['invoice']['formattedDueDate'] ?: '—' }}</strong></p>
        <div>{!! $data['body'] !!}</div>
        @component('mail::button', ['url' => $data['payment_link'], 'color' => 'primary'])
            {{ $data['payment_label'] }}
        @endcomponent
        <p style="margin: 0; text-align: center;">
            <a href="{{ $data['url'] }}">@lang('mail_view_invoice')</a>
        </p>
    @else
        @slot('subcopy')
            @component('mail::subcopy')
                {!! $data['body'] !!}
                @if(!($data['has_attachment'] ?? $data['attach']['data']))
                    @component('mail::button', ['url' => $data['url']])
                        @lang('mail_view_invoice')
                    @endcomponent
                @endif
                @if(!empty($data['payment_link']))
                    @component('mail::button', ['url' => $data['payment_link'], 'color' => 'success'])
                        @lang('mail_pay_online')
                    @endcomponent
                @endif
            @endcomponent
        @endslot
    @endif

    {{-- Footer --}}
    @slot('footer')
        @component('mail::footer')
            @include('emails.partials.powered-by')
        @endcomponent
    @endslot
@endcomponent
