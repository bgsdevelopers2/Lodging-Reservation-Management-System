<?php if ($_settings->chk_flashdata('success')): ?>
<script>
	alert_toast(<?php echo json_encode((string) $_settings->flashdata('success')) ?>, 'success');
</script>
<?php endif; ?>
<div class="card card-outline card-primary">
	<div class="card-header">
		<h3 class="card-title">List of Accommodations</h3>
		<div class="card-tools">
			<a href="?page=accommodations/manage" class="btn btn-flat btn-primary"><span class="fas fa-plus"></span> Create New</a>
		</div>
	</div>
	<div class="card-body">
		<div class="container-fluid">
			<table class="table table-bordered table-striped">
				<colgroup>
					<col width="5%">
					<col width="15%">
					<col width="20%">
					<col width="35%">
					<col width="10%">
					<col width="15%">
				</colgroup>
				<thead>
					<tr>
						<th>#</th>
						<th>Date Created</th>
						<th>Accommodation</th>
						<th>Description</th>
						<th>Price</th>
						<th>Action</th>
					</tr>
				</thead>
				<tbody>
					<?php
					$i = 1;
					$rows = $conn->fetchAll('SELECT * FROM accommodations ORDER BY date_created DESC, id DESC');
					foreach ($rows as $row):
						$desc = strip_tags(stripslashes(html_entity_decode((string) $row['description'])));
					?>
						<tr>
							<td class="text-center"><?php echo $i++; ?></td>
							<td><?php echo e(date('Y-m-d H:i', strtotime((string) $row['date_created']))) ?></td>
							<td><?php echo e($row['accommodation']) ?></td>
							<td><p class="truncate-1 m-0"><?php echo e($desc) ?></p></td>
							<td class="text-right"><?php echo number_format((float) $row['price'], 2) ?></td>
							<td align="center">
								<button type="button" class="btn btn-flat btn-default btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
									Action
									<span class="sr-only">Toggle Dropdown</span>
								</button>
								<div class="dropdown-menu" role="menu">
									<a class="dropdown-item" href="?page=accommodations/manage&id=<?php echo (int) $row['id'] ?>"><span class="fa fa-edit text-primary"></span> Edit</a>
									<div class="dropdown-divider"></div>
									<a class="dropdown-item delete_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id'] ?>"><span class="fa fa-trash text-danger"></span> Delete</a>
								</div>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
</div>
<script>
	$(document).ready(function(){
		$('.delete_data').click(function(){
			_conf("Are you sure to delete this accommodation permanently?", "delete_accommodation", [$(this).attr('data-id')]);
		});
		$('.table').dataTable();
	});
	function delete_accommodation($id){
		start_loader();
		$.ajax({
			url: _base_url_ + "classes/Master.php?f=delete_accommodation",
			method: "POST",
			data: {id: $id},
			dataType: "json",
			error: function(err){
				console.log(err);
				alert_toast("An error occurred.", 'error');
				end_loader();
			},
			success: function(resp){
				if (typeof resp === 'object' && resp.status === 'success') {
					location.reload();
				} else {
					alert_toast((resp && resp.msg) ? resp.msg : "An error occurred.", 'error');
					end_loader();
				}
			}
		});
	}
</script>
