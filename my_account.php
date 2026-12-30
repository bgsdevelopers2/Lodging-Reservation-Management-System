<?php
if (!is_logged_in()) {
    redirect('index.php');
}
$userId = (int) $_settings->userdata('id');
$bookings = $conn->fetchAll(
    'SELECT b.*, r.room FROM bookings b INNER JOIN room_list r ON r.id = b.room_id WHERE b.user_id = ? ORDER BY b.date_created DESC, b.id DESC',
    [$userId]
);
?>
<section class="page-section">
    <div class="container">
        <div class="w-100 justify-content-between d-flex">
            <h4><b>Booked Rooms</b></h4>
            <a href="./?page=edit_account" class="btn btn-primary btn-flat"><div class="fa fa-user-cog"></div> Manage Account</a>
        </div>
        <hr class="border-warning">
        <table class="table table-striped text-dark">
            <colgroup>
                <col width="5%">
                <col width="15%">
                <col width="22%">
                <col width="23%">
                <col width="12%">
                <col width="13%">
                <col width="10%">
            </colgroup>
            <thead>
                <tr>
                    <th>#</th>
                    <th>DateTime</th>
                    <th>Room</th>
                    <th>Schedule</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $i = 1;
                foreach ($bookings as $row):
                ?>
                    <tr>
                        <td><?php echo $i++ ?></td>
                        <td><?php echo e(date('Y-m-d H:i', strtotime((string) $row['date_created']))) ?></td>
                        <td><?php echo e($row['room']) ?></td>
                        <td><?php echo e(date('Y-m-d', strtotime((string) $row['date_in'])) . ' - ' . date('Y-m-d', strtotime((string) $row['date_out']))) ?></td>
                        <td class="text-right"><?php echo number_format((float) $row['total_amount'], 2) ?></td>
                        <td class="text-center">
                            <?php if ((int) $row['status'] === 0): ?>
                                <span class="badge badge-secondary">Pending</span>
                            <?php elseif ((int) $row['status'] === 1): ?>
                                <span class="badge badge-primary">Approved</span>
                            <?php elseif ((int) $row['status'] === 2): ?>
                                <span class="badge badge-danger">Cancelled</span>
                            <?php elseif ((int) $row['status'] === 3): ?>
                                <span class="badge badge-success">Done</span>
                            <?php endif; ?>
                        </td>
                        <td align="center">
                            <?php if (in_array((int) $row['status'], [0, 1], true)): ?>
                                <button type="button" class="btn btn-flat btn-default border btn-sm dropdown-toggle dropdown-icon" data-toggle="dropdown">
                                    Action
                                    <span class="sr-only">Toggle Dropdown</span>
                                </button>
                                <div class="dropdown-menu" role="menu">
                                    <a class="dropdown-item cancel_data" href="javascript:void(0)" data-id="<?php echo (int) $row['id'] ?>">Cancel</a>
                                </div>
                            <?php else: ?>
                                <span class="text-muted small">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<script>
    function cancel_book($id){
        start_loader();
        $.ajax({
            url: _base_url_ + "classes/Master.php?f=update_book_status",
            method: "POST",
            data: {id: $id, status: 2},
            dataType: "json",
            error: function(err){
                console.log(err);
                alert_toast("An error occurred.", 'error');
                end_loader();
            },
            success: function(resp){
                if (typeof resp === 'object' && resp.status === 'success') {
                    alert_toast("Booking cancelled successfully.", 'success');
                    setTimeout(function(){
                        location.reload();
                    }, 1000);
                } else {
                    alert_toast((resp && resp.msg) ? resp.msg : "An error occurred.", 'error');
                    end_loader();
                }
            }
        });
    }
    $(function(){
        $('.cancel_data').click(function(){
            _conf("Are you sure to cancel this booking?", "cancel_book", [$(this).data('id')]);
        });
        $('table').dataTable();
    });
</script>
