<?php
$roomRow = null;
$files = [];
$rawId = trim((string) ($_GET['id'] ?? ''));

if ($rawId !== '') {
    if (ctype_digit($rawId)) {
        $roomRow = $conn->fetchOne('SELECT * FROM room_list WHERE id = ? AND status = 1 LIMIT 1', [(int) $rawId]);
    } elseif (preg_match('/^[a-f0-9]{32}$/i', $rawId)) {
        $allRooms = $conn->fetchAll('SELECT * FROM room_list WHERE status = 1');
        foreach ($allRooms as $candidate) {
            if (md5((string) $candidate['id']) === strtolower($rawId)) {
                $roomRow = $candidate;
                break;
            }
        }
    }
}

if ($roomRow) {
    $id = (int) $roomRow['id'];
    $room = (string) $roomRow['room'];
    $price = (float) $roomRow['price'];
    $description = (string) $roomRow['description'];

    $roomDir = base_app . 'uploads/room_' . $id;
    if (is_dir($roomDir)) {
        $ofile = scandir($roomDir) ?: [];
        foreach ($ofile as $img) {
            if (in_array($img, ['.', '..'], true)) {
                continue;
            }
            $files[] = validate_image('uploads/room_' . $id . '/' . $img);
        }
    }
    if (empty($files)) {
        $files[] = validate_image('');
    }
}
?>
<section class="page-section">
    <div class="container">
        <?php if (!$roomRow): ?>
            <div class="alert alert-warning">
                <h4>Room Not Found</h4>
                <p>The requested room is unavailable or does not exist.</p>
                <a href="./?page=rooms" class="btn btn-primary btn-sm">Back to Rooms</a>
            </div>
        <?php else: ?>
        <div class="row">
            <div class="col-md-5">
                <div id="tourCarousel" class="carousel slide" data-ride="carousel" data-interval="3000">
                    <div class="carousel-inner h-100">
                        <?php foreach ($files as $k => $img): ?>
                        <div class="carousel-item h-100 <?php echo $k === 0 ? 'active' : '' ?>">
                            <img class="d-block w-100 h-100" src="<?php echo e($img) ?>" alt="<?php echo e($room) ?>">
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
                <div class="w-100">
                    <hr>
                    <div class="w-100 d-flex justify-content-between">
                        <span class="rounded-0 btn-flat btn-sm btn-primary d-flex align-items-center justify-content-between"><i class="fa fa-tag"></i> <span class="ml-1"><?php echo number_format($price, 2) ?></span></span>
                        <button class="btn btn-flat btn-primary" type="button" id="book">Book Now</button>
                    </div>
                </div>
            </div>
            <div class="col-md-7">
                <h3><?php echo e($room) ?></h3>
                <hr class="border-warning">
                <h4>Details</h4>
                <div><?php echo sanitize_rich_html(stripslashes(html_entity_decode($description))) ?></div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
<?php if ($roomRow): ?>
<script>
    $(function(){
        $('#book').click(function(){
            if (<?php echo is_logged_in() ? 'true' : 'false' ?>) {
                uni_modal("Book Info", "book_form.php?room_id=<?php echo (int) $id ?>", "large");
            } else {
                uni_modal("", "login.php", "large");
            }
        });
    });
</script>
<?php endif; ?>
