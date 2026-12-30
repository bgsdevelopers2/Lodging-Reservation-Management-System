<?php
$stats = $conn->batch([
    ['sql' => 'SELECT COUNT(*) AS cnt FROM room_list WHERE status = 1'],
    ['sql' => 'SELECT COUNT(*) AS cnt FROM accommodations'],
    ['sql' => 'SELECT COUNT(*) AS cnt FROM bookings WHERE status = 0'],
    ['sql' => 'SELECT COUNT(*) AS cnt FROM inquiry WHERE status = 0'],
]);
$roomCount = (int) ($stats[0]['rows'][0]['cnt'] ?? 0);
$accomCount = (int) ($stats[1]['rows'][0]['cnt'] ?? 0);
$pendingBookings = (int) ($stats[2]['rows'][0]['cnt'] ?? 0);
$unreadInquiries = (int) ($stats[3]['rows'][0]['cnt'] ?? 0);
?>
<h1 class="text-light">Welcome to <?php echo e((string) $_settings->info('name')) ?></h1>
<hr>
<div class="row mb-3">
  <div class="col-12 col-sm-6 col-md-3">
    <div class="info-box">
      <span class="info-box-icon bg-info elevation-1"><i class="fas fa-door-closed"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Active Rooms</span>
        <span class="info-box-number"><?php echo $roomCount ?></span>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-md-3">
    <div class="info-box">
      <span class="info-box-icon bg-success elevation-1"><i class="fas fa-th-list"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Accommodations</span>
        <span class="info-box-number"><?php echo $accomCount ?></span>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-md-3">
    <div class="info-box">
      <span class="info-box-icon bg-warning elevation-1"><i class="fas fa-book-open"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Pending Bookings</span>
        <span class="info-box-number"><?php echo $pendingBookings ?></span>
      </div>
    </div>
  </div>
  <div class="col-12 col-sm-6 col-md-3">
    <div class="info-box">
      <span class="info-box-icon bg-danger elevation-1"><i class="fas fa-comment-alt"></i></span>
      <div class="info-box-content">
        <span class="info-box-text">Unread Inquiries</span>
        <span class="info-box-number"><?php echo $unreadInquiries ?></span>
      </div>
    </div>
  </div>
</div>

<div class="container">
  <?php
  $files = [];
  $rooms = $conn->fetchAll('SELECT id FROM room_list WHERE status = 1 ORDER BY RANDOM()');
  foreach ($rooms as $row) {
      $roomDir = base_app . 'uploads/room_' . (int) $row['id'];
      if (!is_dir($roomDir)) {
          continue;
      }
      $fopen = scandir($roomDir) ?: [];
      foreach ($fopen as $fname) {
          if (in_array($fname, ['.', '..'], true)) {
              continue;
          }
          $files[] = validate_image('uploads/room_' . (int) $row['id'] . '/' . $fname);
      }
  }
  if (empty($files)) {
      $files[] = validate_image('');
  }
  ?>
  <div id="tourCarousel" class="carousel slide" data-ride="carousel" data-interval="3000">
    <div class="carousel-inner h-100">
      <?php foreach ($files as $k => $img): ?>
      <div class="carousel-item h-100 <?php echo $k === 0 ? 'active' : '' ?>">
        <img class="d-block w-100 h-100" src="<?php echo e($img) ?>" alt="Room Preview">
      </div>
      <?php endforeach; ?>
    </div>
    <a class="carousel-control-prev" href="#tourCarousel" role="button" data-slide="prev">
      <span class="carousel-control-prev-icon" aria-hidden="true"></span>
      <span class="sr-only">Previous</span>
    </a>
    <a class="carousel-control-next" href="#tourCarousel" role="button" data-slide="next">
      <span class="carousel-control-next-icon" aria-hidden="true"></span>
      <span class="sr-only">Next</span>
    </a>
  </div>
</div>
