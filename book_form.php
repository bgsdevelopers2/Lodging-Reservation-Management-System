<?php
require_once('config.php');
if (!is_logged_in()) {
    echo '<div class="alert alert-warning">Please log in to book a room.</div>';
    exit;
}

$roomId = (int) ($_GET['room_id'] ?? 0);
$roomRow = $conn->fetchOne('SELECT * FROM room_list WHERE id = ? AND status = 1 LIMIT 1', [$roomId]);
if (!$roomRow) {
    echo '<div class="alert alert-danger">Selected room is unavailable.</div>';
    exit;
}
$price = (float) $roomRow['price'];
$accomRows = $conn->fetchAll('SELECT * FROM accommodations ORDER BY accommodation ASC');
$todayStr = date('Y-m-d');
?>
<div class="container-fluid">
    <form action="" id="book-form">
        <div id="book-err"></div>
        <input name="room_id" type="hidden" value="<?php echo $roomId ?>">
        <div class="row">
            <div class="col-md-6">
                <div class="form-group">
                    <label for="date_in" class="control-label">Date to Check In</label>
                    <input type="date" id="date_in" class="form form-control" required min="<?php echo e($todayStr) ?>" name="date_in">
                </div>
                <div class="form-group">
                    <label for="date_out" class="control-label">Date to Check Out</label>
                    <input type="date" id="date_out" class="form form-control" required min="<?php echo e($todayStr) ?>" name="date_out">
                </div>
            </div>
            <div class="col-md-6">
                <h5>Additional Accommodation</h5>
                <hr>
                <div class="row row-cols-2">
                <?php foreach ($accomRows as $row):
                    $desc = strip_tags(stripslashes(html_entity_decode((string) $row['description'])));
                ?>
                <div class="col">
                    <div class="callout callout-info p-1">
                        <span>
                            <div class="icheck-primary d-inline">
                                <input type="checkbox" id="accom_<?php echo (int) $row['id'] ?>" value="<?php echo (int) $row['id'] ?>" name="accom_id[]" data-price="<?php echo e((string) $row['price']) ?>">
                                <label for="accom_<?php echo (int) $row['id'] ?>">
                                    <b><?php echo e($row['accommodation']) ?></b>
                                </label>
                            </div>
                        </span>
                        <span class="float-right" title="<?php echo e($desc) ?>"><i class="fa fa-question-circle text-info"></i></span>
                        <p class="m-0 text-right"><b><?php echo number_format((float) $row['price'], 2) ?></b></p>
                    </div>
                </div>
                <?php endforeach; ?>
                </div>
            </div>
        </div>
        <hr>
        <div class="row">
            <div class="col-md-6 offset-md-3">
                <h4>Total</h4>
                <table class="table">
                    <colgroup>
                        <col width="50%">
                        <col width="50%">
                    </colgroup>
                    <tr>
                        <td>Room Rate</td>
                        <td class="text-right" id="room_rate"><?php echo number_format($price, 2) ?></td>
                    </tr>
                    <tr>
                        <td>Check-In Day/s</td>
                        <td class="text-right" id="days">0</td>
                    </tr>
                    <tr class="border-top">
                        <td>Room Rate Sub Total <input type="hidden" name="room_rate_sub" value="0"></td>
                        <td class="text-right" id="room_sub_total">0.00</td>
                    </tr>
                    <tr>
                        <td>Additional Accommodation <input type="hidden" name="accommodation_sub" value="0"></td>
                        <td class="text-right" id="accom_total">0.00</td>
                    </tr>
                    <tr class="border-top">
                        <td>Grand Total <input type="hidden" name="total_amount" value="0"></td>
                        <td class="text-right" id="total">0.00</td>
                    </tr>
                </table>
            </div>
        </div>
    </form>
</div>
<script>
    function days_between(date1, date2) {
        if (!date1 || !date2) return 0;
        var p1 = date1.split('-');
        var p2 = date2.split('-');
        var u1 = Date.UTC(parseInt(p1[0], 10), parseInt(p1[1], 10) - 1, parseInt(p1[2], 10));
        var u2 = Date.UTC(parseInt(p2[0], 10), parseInt(p2[1], 10) - 1, parseInt(p2[2], 10));
        if (u2 <= u1) return 0;
        var ONE_DAY = 1000 * 60 * 60 * 24;
        return Math.round((u2 - u1) / ONE_DAY);
    }
    function calc_total(){
        var room_rate = parseFloat($('#room_rate').text().replace(/,/g, '')) || 0;
        var days = parseInt($('#days').text(), 10) || 0;
        var room_rate_sub = room_rate * days;
        var accom_sub = parseFloat($('#accom_total').text().replace(/,/g, '')) || 0;
        var grand_total = room_rate_sub + accom_sub;
        $('#total').text(grand_total.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('#room_sub_total').text(room_rate_sub.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
        $('[name="room_rate_sub"]').val(room_rate_sub.toFixed(2));
        $('[name="total_amount"]').val(grand_total.toFixed(2));
        $('[name="accommodation_sub"]').val(accom_sub.toFixed(2));
    }
    $(function(){
        $('[name="accom_id[]"]').change(function(){
            var accom_sub = 0;
            $('[name="accom_id[]"]:checked').each(function(){
                accom_sub += parseFloat($(this).attr('data-price')) || 0;
            });
            $('#accom_total').text(accom_sub.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
            calc_total();
        });
        $('[name="date_in"],[name="date_out"]').on('change input', function(){
            var dIn = $('[name="date_in"]').val();
            var dOut = $('[name="date_out"]').val();
            if (dIn) {
                $('[name="date_out"]').attr('min', dIn);
            }
            var days = days_between(dIn, dOut);
            $('#days').text(days);
            calc_total();
        });
        $('#book-form').submit(function(e){
            e.preventDefault();
            $('#book-err').html('');
            var days = days_between($('[name="date_in"]').val(), $('[name="date_out"]').val());
            if (days <= 0) {
                $('#book-err').html('<div class="alert alert-danger">Check-out date must be after check-in date.</div>');
                return;
            }
            start_loader();
            $.ajax({
                url: _base_url_ + "classes/Master.php?f=book_room",
                method: "POST",
                data: $(this).serialize(),
                dataType: "json",
                error: function(err){
                    console.log(err);
                    alert_toast("An error occurred while submitting booking.", 'error');
                    end_loader();
                },
                success: function(resp){
                    if (typeof resp === 'object' && resp.status === 'success') {
                        alert_toast("Booking Request Successfully sent.", 'success');
                        $('.modal').modal('hide');
                        setTimeout(function(){
                            location.href = _base_url_ + '?page=my_account';
                        }, 1000);
                    } else {
                        var msg = (resp && resp.msg) ? resp.msg : "An error occurred.";
                        $('#book-err').html('<div class="alert alert-danger"></div>').find('.alert').text(msg);
                    }
                    end_loader();
                }
            });
        });
    });
</script>
