<?php
$id = null;
$accommodation = '';
$description = '';
$price = '';
if (isset($_GET['id']) && (int) $_GET['id'] > 0) {
    $row = $conn->fetchOne('SELECT * FROM accommodations WHERE id = ? LIMIT 1', [(int) $_GET['id']]);
    if ($row) {
        $id = (int) $row['id'];
        $accommodation = (string) $row['accommodation'];
        $description = (string) $row['description'];
        $price = (string) $row['price'];
    }
}
?>
<div class="card card-outline card-info">
	<div class="card-header">
		<h3 class="card-title"><?php echo $id !== null ? 'Update ' : 'Create New ' ?>Accommodation</h3>
	</div>
	<div class="card-body">
		<form action="" id="accommodation-form">
			<input type="hidden" name="id" value="<?php echo $id !== null ? $id : '' ?>">
			<div class="form-group">
				<label for="accommodation" class="control-label">Accommodation</label>
				<textarea name="accommodation" id="accommodation" cols="30" rows="2" class="form-control form no-resize" required><?php echo e($accommodation) ?></textarea>
			</div>
			<div class="form-group">
				<label for="description" class="control-label">Description</label>
				<textarea name="description" id="description" cols="30" rows="2" class="form-control form no-resize summernote"><?php echo e($description) ?></textarea>
			</div>
			<div class="form-group">
				<label for="price" class="control-label">Price</label>
				<input type="number" name="price" id="price" step="any" class="form-control form text-right" value="<?php echo e($price) ?>" min="0" required>
			</div>
		</form>
	</div>
	<div class="card-footer">
		<button class="btn btn-flat btn-primary" form="accommodation-form">Save</button>
		<a class="btn btn-flat btn-default" href="?page=accommodations">Cancel</a>
	</div>
</div>
<script>
	$(document).ready(function(){
		$('#accommodation-form').submit(function(e){
			e.preventDefault();
			$('.err-msg').remove();
			start_loader();
			$.ajax({
				url: _base_url_ + "classes/Master.php?f=save_accommodation",
				data: new FormData($(this)[0]),
				cache: false,
				contentType: false,
				processData: false,
				method: 'POST',
				dataType: 'json',
				error: function(err){
					console.log(err);
					alert_toast("An error occurred", 'error');
					end_loader();
				},
				success: function(resp){
					if (typeof resp === 'object' && resp.status === 'success') {
						location.href = "./?page=accommodations";
					} else {
						alert_toast((resp && resp.msg) ? resp.msg : "An error occurred", 'error');
						end_loader();
					}
				}
			});
		});

		$('.summernote').summernote({
			height: 200,
			toolbar: [
				['style', ['style']],
				['font', ['bold', 'italic', 'underline', 'strikethrough', 'superscript', 'subscript', 'clear']],
				['fontname', ['fontname']],
				['fontsize', ['fontsize']],
				['color', ['color']],
				['para', ['ol', 'ul', 'paragraph', 'height']],
				['table', ['table']],
				['view', ['undo', 'redo', 'fullscreen', 'codeview', 'help']]
			]
		});
	});
</script>
