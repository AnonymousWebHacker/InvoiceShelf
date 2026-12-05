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

    {{-- The layout passes its main slot through Markdown. Keep the rendered
         HTML components in the subcopy slot so their indentation stays HTML. --}}
    @slot('subcopy')
        <h1 style="font-size: 23px; margin: 0 0 16px;">
            @lang('pdf_invoice_label') {{ $data['invoice']['invoice_number'] }}
        </h1>
        <p style="margin: 0 0 6px;">@lang('pdf_amount_due') <strong>{{ html_entity_decode(strip_tags($data['invoice']['formattedDueAmount'])) }}</strong></p>
        <p style="margin: 0 0 20px;">@lang('pdf_invoice_due_date') <strong>{{ $data['invoice']['formattedDueDate'] ?: '—' }}</strong></p>
        <div>{!! $data['body'] !!}</div>

        @if(!empty($data['payment_link']))
            @component('mail::button', ['url' => $data['payment_link'], 'color' => 'primary'])
                {{ $data['payment_label'] ?? __('mail_pay_online') }}
            @endcomponent
            <p style="margin: 0; text-align: center;">
                <a href="{{ $data['url'] }}">@lang('mail_view_invoice')</a>
            </p>
        @else
            @component('mail::button', ['url' => $data['url'], 'color' => 'primary'])
                @lang('mail_view_invoice')
            @endcomponent
        @endif
    @endslot

    {{-- Footer --}}
    @slot('footer')
        @component('mail::footer')
            @include('emails.partials.powered-by')
        @endcomponent
    @endslot
@endcomponent
