<?php
$id = null;
$room = '';
$description = '';
$price = '';
$status = 1;
$upload_path = '';
if (isset($_GET['id']) && (int) $_GET['id'] > 0) {
    $row = $conn->fetchOne('SELECT * FROM room_list WHERE id = ? LIMIT 1', [(int) $_GET['id']]);
    if ($row) {
        $id = (int) $row['id'];
        $room = (string) $row['room'];
        $description = (string) $row['description'];
        $price = (string) $row['price'];
        $status = (int) $row['status'];
        $upload_path = (string) ($row['upload_path'] ?? '');
    }
}
?>
<div class="card card-outline card-info">
	<div class="card-header">
		<h3 class="card-title"><?php echo $id !== null ? 'Update ' : 'Create New ' ?>Room</h3>
	</div>
	<div class="card-body">
		<form action="" id="room-form">
			<input type="hidden" name="id" value="<?php echo $id !== null ? $id : '' ?>">
			<div class="form-group">
				<label for="room" class="control-label">Room</label>
				<textarea name="room" id="room" cols="30" rows="2" class="form-control form no-resize" required><?php echo e($room) ?></textarea>
			</div>
			<div class="form-group">
				<label for="description" class="control-label">Description</label>
				<textarea name="description" id="description" cols="30" rows="2" class="form-control form no-resize summernote"><?php echo e($description) ?></textarea>
			</div>
			<div class="form-group">
				<label for="price" class="control-label">Price</label>
				<input type="number" name="price" id="price" step="any" class="form-control form text-right" value="<?php echo e($price) ?>" min="0" required>
			</div>
			<div class="form-group">
				<label for="status" class="control-label">Status</label>
				<select name="status" id="status" class="custom-select selevt">
					<option value="1" <?php echo $status === 1 ? 'selected' : '' ?>>Active</option>
					<option value="0" <?php echo $status === 0 ? 'selected' : '' ?>>Inactive</option>
				</select>
			</div>
			<div class="form-group">
				<label for="customFile" class="control-label">Images</label>
				<div class="custom-file">
					<input type="file" class="custom-file-input rounded-circle" id="customFile" name="img[]" multiple accept="image/*" onchange="displayImg(this,$(this))">
					<label class="custom-file-label" for="customFile">Choose file</label>
				</div>
			</div>
			<?php if ($upload_path !== '' && is_dir(base_app . $upload_path)): ?>
				<?php
				$files = scandir(base_app . $upload_path) ?: [];
				foreach ($files as $img):
					if (in_array($img, ['.', '..'], true)) {
						continue;
					}
					$relImgPath = $upload_path . '/' . $img;
				?>
				<div class="d-flex w-100 align-items-center img-item mb-2">
					<span><img src="<?php echo e(base_url . $relImgPath) ?>" width="150px" height="100px" style="object-fit:cover;" class="img-thumbnail" alt=""></span>
					<span class="ml-4"><button class="btn btn-sm btn-default text-danger rem_img" type="button" data-path="<?php echo e($relImgPath) ?>"><i class="fa fa-trash"></i></button></span>
				</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</form>
	</div>
	<div class="card-footer">
		<button class="btn btn-flat btn-primary" form="room-form">Save</button>
		<a class="btn btn-flat btn-default" href="?page=room">Cancel</a>
	</div>
</div>
<script>
	function displayImg(input, _this) {
		var fnames = [];
		Object.keys(input.files).map(function(k){
			fnames.push(input.files[k].name);
		});
		_this.siblings('.custom-file-label').html(fnames.join(', '));
	}
	function delete_img($path){
		start_loader();
		$.ajax({
			url: _base_url_ + 'classes/Master.php?f=delete_p_img',
			data: {path: $path},
			method: 'POST',
			dataType: 'json',
			error: function(err){
				console.log(err);
				alert_toast("An error occurred while deleting an image", "error");
				end_loader();
			},
			success: function(resp){
				$('.modal').modal('hide');
				if (typeof resp === 'object' && resp.status === 'success') {
					$('[data-path="' + $path + '"]').closest('.img-item').hide('slow', function(){
						$(this).remove();
					});
					alert_toast("Image Successfully Deleted", "success");
				} else {
					alert_toast((resp && resp.error) ? resp.error : "An error occurred while deleting an image", "error");
				}
				end_loader();
			}
		});
	}
	$(document).ready(function(){
		$('.rem_img').click(function(){
			_conf("Are you sure to delete this image permanently?", 'delete_img', [JSON.stringify($(this).attr('data-path'))]);
		});
		$('#room-form').submit(function(e){
			e.preventDefault();
			$('.err-msg').remove();
			start_loader();
			$.ajax({
				url: _base_url_ + "classes/Master.php?f=save_room",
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
						location.href = "./?page=room";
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
