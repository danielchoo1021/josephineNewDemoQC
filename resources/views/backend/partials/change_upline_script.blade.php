<script type="text/javascript">
	// This admin layout loads both Bootstrap 5 (template) and Bootstrap 4 (old pages), which can leave a
	// Bootstrap 4 modal "stuck" open. Closing our own modal is handled here, with a forced close as a fallback.
	function closeUplineModal($modal) {
		$modal.modal("hide");
		setTimeout(function() {
			if ($modal.is(":visible")) {
				$modal.removeClass("show").hide().attr("aria-hidden", "true");
				$(".modal-backdrop").remove();
				$("body").removeClass("modal-open").css("padding-right", "");
			}
		}, 150);
	}

	$(document).on("click", "#changeUplineModal [data-dismiss='modal']", function(e) {
		e.preventDefault();
		closeUplineModal($(this).closest(".modal"));
	});

	$(document).on("keydown", function(e) {
		if (e.key === "Escape") {
			$("#changeUplineModal:visible").each(function() {
				closeUplineModal($(this));
			});
		}
	});

	$(document).on("click", ".change-upline-btn", function(e) {
		e.preventDefault();
		var code = $(this).data("code");
		$("#changeUplineSubjectCode").val(code);
		$("#changeUplineCode").val("");
		$("#changeUplineSubject").text("Loading...");
		$("#changeUplineCurrent").text("");
		$("#changeUplineHistory").html('<tr><td colspan="5" class="text-center">Loading...</td></tr>');
		$("#changeUplineModal").modal("show");

		var escapeHtml = function(value) {
			return $("<div>").text(value === null ? "" : value).html();
		};

		$.get($(this).data("history-url"), function(res) {
			$("#changeUplineSubject").text(res.agent);
			$("#changeUplineCurrent").text(res.upline);
			var rows = "";
			$.each(res.history, function(i, h) {
				rows += "<tr><td>" + escapeHtml(h.date) + "</td><td>" + escapeHtml(h.old_upline) + "</td><td>" + escapeHtml(h.new_upline) + "</td><td>" + escapeHtml(h.downlines) + "</td><td>" + escapeHtml(h.by) + "</td></tr>";
			});
			$("#changeUplineHistory").html(rows || '<tr><td colspan="5" class="text-center text-muted">No change yet</td></tr>');
		}).fail(function() {
			$("#changeUplineSubject").text(code);
			$("#changeUplineHistory").html('<tr><td colspan="5" class="text-center text-danger">Failed to load</td></tr>');
		});
	});

	$("#changeUplineForm").on("submit", function() {
		return confirm("Move " + $("#changeUplineSubjectCode").val() + " and the whole team under " + $("#changeUplineCode").val().toUpperCase() + "?");
	});
</script>
