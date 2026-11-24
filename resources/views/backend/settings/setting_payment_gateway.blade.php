@extends('layouts.admin_app')
@section('content')
<div class="form-group">
	<div class="row">
		<div class="col-12">
			<form method="POST" action="{{ route('save_setting_payment_gateway') }}" id="setting-merchant-form">
				@csrf
				<div class="big-parent">
					<div class="form-group">
						<div class="child-div row">
                            <div class="col-sm-6">
								<div class="form-group child-row">
									<span class="box form-group" style="background-color: white;">
										<div class="form-group">
											<h5 align="center">
												<b>
													<input type="hidden" name="setting_enable[{{ $data['senangpay_setting']->id }}]" value="0">
													<input type="checkbox" {{ $data['senangpay_setting']->status == 1 ? 'checked' : '' }} name="setting_enable[{{ $data['senangpay_setting']->id }}]" value="1"> {{ $data['senangpay_setting']->name }}
												</b>
											</h5>
										</div>
										<input type="hidden" name="setting_id[]" value="{{ $data['senangpay_setting']->id }}">
										<div class="form-group">
											<div class="row">
												<div class="col">
													<label><b>{{ isset($data['backendlang']['backendlang']['Merchant_ID']) ? $data['backendlang']['backendlang']['Merchant_ID'] :'' }}</b></label>
													<input type="text" name="param[]" class="form-control" placeholder="{{ isset($data['backendlang']['backendlang']['Merchant_ID']) ? $data['backendlang']['backendlang']['Merchant_ID'] :'' }}" value="{{ $data['senangpay_setting']->param }}">
												</div>
											</div>
										</div>
										<div class="form-group">
											<div class="row">
												<div class="col">
													<label><b>{{ isset($data['backendlang']['backendlang']['Secret_Key']) ? $data['backendlang']['backendlang']['Secret_Key'] :'' }}</b></label>
													<input type="text" name="param_1[]" class="form-control" placeholder="{{ isset($data['backendlang']['backendlang']['Secret_Key']) ? $data['backendlang']['backendlang']['Secret_Key'] :'' }}" value="{{ $data['senangpay_setting']->param_1 }}">
												</div>
											</div>
										</div>
									</span>
								</div>
							</div>

							<div class="col-sm-6">
								<div class="form-group child-row">
									<span class="box form-group" style="background-color: white;">
										<div class="form-group">
											<h5 align="center">
												<b>
													<input type="hidden" name="setting_enable[{{ $data['gkash_setting']->id }}]" value="0">
													<input type="checkbox" {{ $data['gkash_setting']->status == 1 ? 'checked' : '' }} name="setting_enable[{{ $data['gkash_setting']->id }}]" value="1"> {{ $data['gkash_setting']->name }}
												</b>
											</h5>
										</div>
										<input type="hidden" name="setting_id[]" value="{{ $data['gkash_setting']->id }}">
										<div class="form-group">
											<div class="row">
												<div class="col">
													<label><b>{{ isset($data['backendlang']['backendlang']['Merchant_ID']) ? $data['backendlang']['backendlang']['Merchant_ID'] :'' }}</b></label>
													<input type="text" name="param[]" class="form-control" placeholder="{{ isset($data['backendlang']['backendlang']['Merchant_ID']) ? $data['backendlang']['backendlang']['Merchant_ID'] :'' }}" value="{{ $data['gkash_setting']->param }}">
												</div>
											</div>
										</div>
										<div class="form-group">
											<div class="row">
												<div class="col">
													<label><b>{{ isset($data['backendlang']['backendlang']['Signature_Key']) ? $data['backendlang']['backendlang']['Signature_Key'] :'' }}</b></label>
													<input type="text" name="param_1[]" class="form-control" placeholder="{{ isset($data['backendlang']['backendlang']['Signature_Key']) ? $data['backendlang']['backendlang']['Signature_Key'] :'' }}" value="{{ $data['gkash_setting']->param_1 }}">
												</div>
											</div>
										</div>
									</span>
								</div>
							</div>

							@if (!empty($data['doku_setting']))
							<div class="col-sm-6">
								<div class="form-group child-row">
									<span class="box form-group" style="background-color: white;">
										<div class="form-group">
											<h5 align="center">
												<b>
													<input type="hidden" name="setting_enable[{{ $data['doku_setting']->id }}]" value="0">
													<input type="checkbox" {{ $data['doku_setting']->status == 1 ? 'checked' : '' }} name="setting_enable[{{ $data['doku_setting']->id }}]" value="1"> {{ $data['doku_setting']->name }}
												</b>
											</h5>
										</div>
										<input type="hidden" name="setting_id[]" value="{{ $data['doku_setting']->id }}">
										<div class="form-group">
											<div class="row">
												<div class="col">
													<label><b>Client ID (Brand ID)</b></label>
													<input type="text" name="param[]" class="form-control" placeholder="BRN-xxxx-xxxxxxxxxxxxx" value="{{ $data['doku_setting']->param }}">
												</div>
											</div>
										</div>
										<div class="form-group">
											<div class="row">
												<div class="col">
													<label><b>Secret Key</b></label>
													<input type="text" name="param_1[]" class="form-control" placeholder="SK-xxxxxxxxxxxxxxxxxxxx" value="{{ $data['doku_setting']->param_1 }}">
												</div>
											</div>
										</div>
										<div class="form-group">
											<div class="row">
												<div class="col">
													<label><b>API Key</b></label>
													<input type="text" name="param_2[{{ $data['doku_setting']->id }}]" class="form-control" placeholder="doku_key_xxxxxxxxxxxxxxxx" value="{{ $data['doku_setting']->param_2 }}">
												</div>
											</div>
										</div>
										<div class="form-group">
											<div class="row">
												<div class="col">
													<label><b>Environment</b></label>
													<select name="param_3[{{ $data['doku_setting']->id }}]" class="form-control">
														<option value="sandbox" {{ $data['doku_setting']->param_3 != 'production' ? 'selected' : '' }}>Sandbox (testing)</option>
														<option value="production" {{ $data['doku_setting']->param_3 == 'production' ? 'selected' : '' }}>Production (live)</option>
													</select>
												</div>
											</div>
										</div>
										<div class="form-group">
											<small class="text-muted">
												Notification URL to set in the DOKU Back Office (Settings &gt; Webhook):
												<br><b>{{ url('/api/doku_payment_successfully') }}</b>
											</small>
										</div>
									</span>
								</div>
							</div>
							@endif
						</div>
					</div>
				</div>
			</form>
		</div>
	</div>
</div>

<div class="submit-form-btn">
	<div class="form-group wizard-actions" align="right">
		<button class="btn btn-outline-primary">
			<i class="fa fa-check"> {{ isset($data['backendlang']['backendlang']['Save_Changes']) ? $data['backendlang']['backendlang']['Save_Changes'] :'' }}</i>
		</button>

	</div>
</div>
@endsection
@section('js')
<script type="text/javascript">
	$('.submit-form-btn').on('click', '.btn-outline-primary', function(e){
		e.preventDefault();
        $('.loading-gif').show();

		$('#setting-merchant-form').submit();
    });
</script>
@endsection