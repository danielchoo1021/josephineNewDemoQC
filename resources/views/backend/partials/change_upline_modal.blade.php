{{-- "Change Upline" popup used by the agent list and the member list.
     $action = form route, $subject_label = "Agent" / "Member" --}}
<div class="modal" id="changeUplineModal" tabindex="-1" role="dialog" aria-labelledby="changeUplineTitle">
	<div class="modal-dialog modal-lg" role="document">
		<div class="modal-content">
			<form method="POST" action="{{ $action }}" id="changeUplineForm">
				@csrf
				<div class="modal-header">
					<h5 class="modal-title" id="changeUplineTitle">Change Upline</h5>
					<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
				</div>
				<div class="modal-body">
					<input type="hidden" name="change_code" id="changeUplineSubjectCode">
					<div class="mb-1"><b>{{ $subject_label }}:</b> <span id="changeUplineSubject">Loading...</span></div>
					<div class="mb-3"><b>Current Upline:</b> <span id="changeUplineCurrent"></span></div>
					<div class="form-group">
						<label for="changeUplineCode"><b>New Upline Code</b> (Agent / Member Code e.g. "A000001")</label>
						<input type="text" class="form-control" name="change_upline_code" id="changeUplineCode" placeholder="New Upline Code" autocomplete="off" required>
					</div>
					<div class="alert alert-warning mb-3">
						This {{ strtolower($subject_label) }} <b>and the whole team under this {{ strtolower($subject_label) }}</b> will move under the new upline.
						Commissions and orders that already happened are not changed, only new ones follow the new upline.
					</div>
					<b>Upline Change History</b>
					<table class="table table-bordered table-sm mt-1">
						<thead>
							<tr>
								<th>Date</th>
								<th>From</th>
								<th>To</th>
								<th>Team Members Moved</th>
								<th>Changed By</th>
							</tr>
						</thead>
						<tbody id="changeUplineHistory"></tbody>
					</table>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
					<button type="submit" class="btn btn-primary">Save changes</button>
				</div>
			</form>
		</div>
	</div>
</div>
