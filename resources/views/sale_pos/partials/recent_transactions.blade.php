@php
	$subtype = '';
@endphp
@if(!empty($transaction_sub_type))
	@php
		$subtype = '?sub_type='.$transaction_sub_type;
	@endphp
@endif

{{--
	Recent transactions, as the Kingdom Key prototype's order list: invoice and
	customer on the left, the amount on the right, then the actions. The link
	classes (print-invoice-link, delete-sale) are what pos.js and app.js listen to.
--}}
@if(!empty($transactions) && count($transactions))
	<div class="kk-tx-list" role="list">
		@foreach ($transactions as $transaction)
			<div class="kk-tx" role="listitem">
				{{-- Opens the sale's breakdown (recent_transactions_modal loads it) --}}
				<button type="button" class="kk-tx-main"
					data-kk-sale-url="{{ action([\App\Http\Controllers\SellPosController::class, 'getRecentTransactionDetail'], [$transaction->id]) }}"
					aria-label="@lang('lang_v1.kk_sale_open', ['invoice' => $transaction->invoice_no])">
					<strong>{{ $transaction->invoice_no }}</strong>
					<span class="kk-tx-sub">
						{{ $transaction->contact?->name }}
						@if(!empty($transaction->table)) · {{ $transaction->table->name }}@endif
						@if(!empty($transaction->contact->mobile) && $transaction->contact->is_default == 0) · {{ $transaction->contact->mobile }}@endif
						· {{ @format_datetime($transaction->transaction_date) }}
					</span>
				</button>
				<span class="kk-tx-amount display_currency" data-currency_symbol="true">{{ $transaction->final_total }}</span>
				<span class="kk-tx-actions">
					@if(auth()->user()->can('sell.update') || auth()->user()->can('direct_sell.update'))
						<a href="{{action([\App\Http\Controllers\SellPosController::class, 'edit'], [$transaction->id]).$subtype}}" class="kk-tx-btn">
							<svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
							@lang('messages.edit')
						</a>
					@endif

					@if(!auth()->user()->can('sell.update') && auth()->user()->can('edit_pos_payment'))
						<a href="{{route('edit-pos-payment', ['id' => $transaction->id])}}" class="kk-tx-btn">
							<svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.5"/></svg>
							@lang('lang_v1.add_edit_payment')
						</a>
					@endif

					<a href="{{action([\App\Http\Controllers\SellPosController::class, 'printInvoice'], [$transaction->id])}}" class="print-invoice-link kk-tx-btn">
						<svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9V3h12v6"/><rect x="3" y="9" width="18" height="8" rx="2"/><path d="M7 14h10v7H7z"/></svg>
						@lang('messages.print')
					</a>

					@if(auth()->user()->can('sell.delete') || auth()->user()->can('direct_sell.delete'))
						<a href="{{action([\App\Http\Controllers\SellPosController::class, 'destroy'], [$transaction->id])}}" class="delete-sale kk-tx-btn kk-tx-btn--danger"
							title="@lang('messages.delete') {{ $transaction->invoice_no }}" aria-label="@lang('messages.delete') {{ $transaction->invoice_no }}">
							<svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
						</a>
					@endif
				</span>
			</div>
		@endforeach
	</div>
@else
	<p class="kk-tx-empty">@lang('sale.no_recent_transactions')</p>
@endif
