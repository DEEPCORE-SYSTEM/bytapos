<span id="view_contact_page"></span>
<div class="row g-3">
<div class="col-md-4">
@include('contact.contact_basic_info')
</div>
<div class="col-md-4">
@include('contact.contact_more_info')
</div>
@if( $contact->type != 'customer')
<div class="col-md-4">
@include('contact.contact_tax_info')
</div>
@endif
@if( $contact->type == 'supplier' || $contact->type == 'both')
<div class="col-12">
@if(($contact->total_purchase - $contact->purchase_paid) > 0)
<a href="{{action('TransactionPaymentController@getPayContactDue', [$contact->id])}}?type=purchase" class="pay_purchase_due btn btn-primary btn-sm float-end"><i class="fas fa-money-bill-alt" aria-hidden="true"></i> @lang("contact.pay_due_amount")</a>
@endif
</div>
@endif
</div>
