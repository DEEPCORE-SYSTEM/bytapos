<div class="col-md-12">
    <form method="POST"
        action="{{ action('\Modules\Superadmin\Http\Controllers\SubscriptionController@getRedirectToPaystack') }}">
        {{ csrf_field() }}

        <input type="hidden" name="email" value="{{ $user['email'] }}">


        <input type="hidden" name="amount" value="{{ $package->price * 100 }}">
        <input type="hidden" name="quantity" value="1">

        @if ($system_currency->country == 'Nigeria')
            @php
                $currency_code = 'NGN';
            @endphp
        @elseif($system_currency->country == 'Ghana')
            @php
                $currency_code = 'GHS';
            @endphp
        @else
            @php
                $currency_code = $system_currency->code;
            @endphp
        @endif

        <input type="hidden" name="currency" value="{{ $currency_code }}">


        <input type="hidden" name="metadata"
            value="{{ json_encode($array = ['package_id' => $package->id, 'gateway' => $v, 'business_id' => $user['business_id'], 'user_id' => $user['id']]) }}">



        <input type="hidden" name="reference" value="{{ Paystack::genTranxRef() }}">

        <button class="btn btn-sm text-white" type="submit" style="background: #08A5DB;border-color: #08A5DB;">
            <i class="fas fa-align-left text-white"></i>
            {{ $v }}
        </button>
    </form>
</div>
