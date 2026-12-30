<?php
$q = trim((string) ($_GET['q'] ?? ''));
if ($q !== '') {
	$like = '%' . $q . '%';
	$rooms = $conn->fetchAll(
		'SELECT * FROM room_list WHERE status = 1 AND (room LIKE ? OR description LIKE ?) ORDER BY id ASC',
		[$like, $like]
	);
} else {
	$rooms = $conn->fetchAll('SELECT * FROM room_list WHERE status = 1 ORDER BY id ASC');
}
?>
<section class="page-section bg-dark" id="home">
	<div class="container">
		<h2 class="text-center">Room List</h2>
		<div class="d-flex w-100 justify-content-center mb-4">
			<hr class="border-warning" style="border:3px solid" width="15%">
		</div>
		<form method="get" action="./" class="mb-4">
			<input type="hidden" name="page" value="rooms">
			<div class="input-group">
				<input type="text" name="q" class="form-control" placeholder="Search rooms by name or amenities..." value="<?php echo e($q) ?>">
				<div class="input-group-append">
					<button class="btn btn-warning" type="submit"><i class="fa fa-search"></i> Search</button>
					<?php if ($q !== ''): ?>
					<a href="./?page=rooms" class="btn btn-secondary">Clear</a>
					<?php endif; ?>
				</div>
			</div>
		</form>
		<div class="w-100">
			<?php if (empty($rooms)): ?>
				<div class="alert alert-info text-center">No matching rooms found.</div>
			<?php else: ?>
				<?php foreach ($rooms as $row):
					$cover = '';
					$roomDir = base_app . 'uploads/room_' . (int) $row['id'];
					if (is_dir($roomDir)) {
						$imgs = array_values(array_diff(scandir($roomDir) ?: [], ['.', '..']));
						if (!empty($imgs[0])) {
							$cover = 'uploads/room_' . (int) $row['id'] . '/' . $imgs[0];
						}
					}
					$desc = strip_tags(stripslashes(html_entity_decode((string) $row['description'])));
				?>
					<div class="card d-flex w-100 rounded-0 mb-3 package-item">
						<img class="card-img-top" src="<?php echo e(validate_image($cover)) ?>" alt="<?php echo e($row['room']) ?>" height="200rem" style="object-fit:cover">
						<div class="card-body">
							<h5 class="card-title truncate-1"><?php echo e($row['room']) ?></h5>
							<p class="card-text truncate"><?php echo e($desc) ?></p>
							<div class="w-100 d-flex justify-content-between">
								<span class="rounded-0 btn btn-flat btn-sm btn-primary"><i class="fa fa-tag"></i> <?php echo number_format((float) $row['price'], 2) ?></span>
								<a href="./?page=view_room&id=<?php echo (int) $row['id'] ?>" class="btn btn-sm btn-flat btn-warning">View Room <i class="fa fa-arrow-right"></i></a>
							</div>
						</div>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>
	</div>
</section>
