<strong><i class="fa fa-info me-1"></i> @lang('contact.tax_no')</strong>
<p class="text-muted">
{{ $contact->tax_number }}
</p>
@if($contact->pay_term_type)
<strong><i class="fa fa-calendar me-1"></i> @lang('contact.pay_term_period')</strong>
<p class="text-muted">
{{ __('lang_v1.' . $contact->pay_term_type) }}
</p>
@endif
@if($contact->pay_term_number)
<strong><i class="fas fa fa-handshake me-1"></i> @lang('contact.pay_term')</strong>
<p class="text-muted">
{{ $contact->pay_term_number }}
</p>
@endif