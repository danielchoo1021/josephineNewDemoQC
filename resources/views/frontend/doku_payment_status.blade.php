@extends('layouts.app')

@section('js')
@if($result === 'pending')
<script type="text/javascript">
	// the payment is confirmed in the background; look again in a few seconds
	setTimeout(function(){ window.location.reload(); }, 8000);
</script>
@endif
@endsection
@section('content')
	<div class="container my-5">
		<div class="form-group" align="center">
			@if ($result === 'success')
				<img src="{{ asset('images/successgif.gif') }}" width="200">
				<p>Payment Successful!</p>
				<p>We have received your order and will send the goods to your address.</p>
			@elseif ($result === 'pending')
				<img src="{{ asset('images/loading/card-1673581__340.png') }}" width="100">
				<p>We are confirming your payment with DOKU.</p>
				<p>This page refreshes by itself. If you have just paid, please wait a moment.</p>
			@elseif ($result === 'failed')
				<img src="{{ asset('images/fail_641034.png') }}" width="200">
				<p>Payment Unsuccessful!</p>
				<p>Your payment was not completed. Please try again.</p>
			@else
				<img src="{{ asset('images/fail_641034.png') }}" width="200">
				<p>{{ $message ?? 'Something went wrong. Please try again.' }}</p>
			@endif
			<p>Order No: {{ $transaction->transaction_no }}</p>
		</div>

		<div class="form-group" align="center">
			@if (in_array($result, ['failed', 'error'], true) && $transaction->status == '95')
				<a href="{{ route('Doku_PaymentProcess', ['transactions' => md5($transaction->id)]) }}" class="btn btn-primary btn-sm set_button set_text">
					Try Payment Again
				</a>
			@endif
			@if (Auth::guard('web')->check() || Auth::guard('agent')->check() || Auth::guard('admin')->check())
				<a href="{{ route('pending_shipping') }}" class="btn btn-primary btn-sm set_button set_text">
					View My Orders
				</a>
			@endif
			<a href="{{ route('home') }}" class="btn btn-sm" style="background: #fff !important; color: #333 !important; border: 1px solid #333 !important;">
				Back To Home
			</a>
		</div>
	</div>
@endsection
