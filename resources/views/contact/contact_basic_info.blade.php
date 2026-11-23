<h3 class="profile-username fs-5 fw-semibold">
<i class="fas fa-user-tie"></i>
{{ $contact->name }}
<small>
@if($contact->type == 'both')
{{__('role.customer')}} & {{__('role.supplier')}}
@elseif(($contact->type != 'lead'))
{{__('role.'.$contact->type)}}
@endif
</small>
</h3><br>
<strong><i class="fa fa-map-marker me-1"></i> @lang('business.address')</strong>
<p class="text-muted">
{!! $contact->contact_address !!}
</p>
@if($contact->supplier_business_name)
<strong><i class="fa fa-briefcase me-1"></i>
@lang('business.business_name')</strong>
<p class="text-muted">
{{ $contact->supplier_business_name }}
</p>
@endif
<strong><i class="fa fa-mobile me-1"></i> @lang('contact.mobile')</strong>
<p class="text-muted">
{{ $contact->mobile }}
</p>
@if($contact->landline)
<strong><i class="fa fa-phone me-1"></i> @lang('contact.landline')</strong>
<p class="text-muted">
{{ $contact->landline }}
</p>
@endif
@if($contact->alternate_number)
<strong><i class="fa fa-phone me-1"></i> @lang('contact.alternate_contact_number')</strong>
<p class="text-muted">
{{ $contact->alternate_number }}
</p>
@endif
@if($contact->dob)
<strong><i class="fa fa-calendar me-1"></i> @lang('lang_v1.dob')</strong>
<p class="text-muted">
{{ @format_date($contact->dob) }}
</p>
@endif
