<?php
require_once '../../config.php';
require_admin(false);

$id = (int) ($_GET['id'] ?? 0);
$booking = $conn->fetchOne(
    "SELECT b.*, r.room, r.description, (u.firstname || ' ' || u.lastname) AS name, u.email, u.contact FROM bookings b INNER JOIN room_list r ON r.id = b.room_id INNER JOIN users u ON u.id = b.user_id WHERE b.id = ? LIMIT 1",
    [$id]
);
if (!$booking) {
    echo '<div class="alert alert-danger">Booking record not found.</div>';
    exit;
}

$accomText = '';
$rawAccomIds = trim((string) ($booking['accommodation_ids'] ?? ''));
if ($rawAccomIds !== '') {
    $accomIds = array_values(array_filter(array_map('intval', explode(',', $rawAccomIds)), fn($v) => $v > 0));
    if (!empty($accomIds)) {
        $placeholders = implode(',', array_fill(0, count($accomIds), '?'));
        $accomRows = $conn->fetchAll("SELECT accommodation FROM accommodations WHERE id IN ({$placeholders}) ORDER BY accommodation ASC", $accomIds);
        $accomText = implode(', ', array_map(fn($r) => (string) $r['accommodation'], $accomRows));
    }
}
$status = (int) $booking['status'];
?>
<style>
    #uni_modal .modal-content>.modal-footer{
        display:none;
    }
</style>
<p><b>Client:</b> <?php echo e(ucwords((string) $booking['name'])) ?></p>
<p><b>Client Email:</b> <?php echo e((string) $booking['email']) ?></p>
<p><b>Client Contact:</b> <?php echo e((string) $booking['contact']) ?></p>
<p><b>Room:</b> <?php echo e((string) $booking['room']) ?></p>
<p><b>Details:</b> <span class="truncate"><?php echo e(strip_tags(stripslashes(html_entity_decode((string) $booking['description'])))) ?></span></p>
<p><b>Schedule:</b> <?php echo e(date('F d, Y', strtotime((string) $booking['date_in'])) . ' - ' . date('F d, Y', strtotime((string) $booking['date_out']))) ?></p>
<?php if ($accomText !== ''): ?>
<p><b>Additional Accommodation:</b> <?php echo e($accomText) ?></p>
<?php endif; ?>
<p><b>Room Subtotal:</b> <?php echo number_format((float) $booking['room_rate_sub'], 2) ?> | <b>Accom Subtotal:</b> <?php echo number_format((float) $booking['accommodation_sub'], 2) ?> | <b>Total:</b> <?php echo number_format((float) $booking['total_amount'], 2) ?></p>

<form action="" id="book-status">
    <input type="hidden" name="id" value="<?php echo (int) $booking['id'] ?>">
    <div class="form-group">
        <label for="status" class="control-label">Status</label>
        <select name="status" id="status" class="select custom-select">
            <option value="0" <?php echo $status === 0 ? 'selected' : '' ?>>Pending</option>
            <option value="1" <?php echo $status === 1 ? 'selected' : '' ?>>Approved</option>
            <option value="2" <?php echo $status === 2 ? 'selected' : '' ?>>Cancelled</option>
            <option value="3" <?php echo $status === 3 ? 'selected' : '' ?>>Done</option>
        </select>
    </div>
</form>

<div class="modal-footer">
    <button type="button" class="btn btn-primary" id="submit" onclick="$('#uni_modal form').submit()">Update</button>
    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
</div>

<script>
    $(function(){
        $('#book-status').submit(function(e){
            e.preventDefault();
            start_loader();
            $.ajax({
                url: _base_url_ + "classes/Master.php?f=update_book_status",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json",
                error: function(err){
                    console.log(err);
                    alert_toast("An error occurred", 'error');
                    end_loader();
                },
                success: function(resp){
                    if (typeof resp === 'object' && resp.status === 'success') {
                        location.reload();
                    } else {
                        alert_toast((resp && resp.msg) ? resp.msg : "An error occurred", 'error');
                        end_loader();
                    }
                }
            });
        });
    });
</script>
