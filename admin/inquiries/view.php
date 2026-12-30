<?php
require_once '../../config.php';
require_admin(false);

$id = (int) ($_GET['id'] ?? 0);
$inquiry = $conn->fetchOne('SELECT * FROM inquiry WHERE id = ? LIMIT 1', [$id]);
if (!$inquiry) {
    echo '<div class="alert alert-danger">Inquiry not found.</div>';
    exit;
}
$conn->execute('UPDATE inquiry SET status = 1 WHERE id = ?', [$id]);
?>
<style>
    #uni_modal .modal-content>.modal-footer{
        display:none;
    }
</style>
<p><b>Inquirer:</b> <?php echo e(ucwords((string) $inquiry['name'])) ?></p>
<p><b>Inquirer's Email:</b> <?php echo e((string) $inquiry['email']) ?></p>
<p><b>Subject:</b> <?php echo e((string) $inquiry['subject']) ?></p>
<p><b>Message:</b></p>
<div><?php echo nl2br(e((string) $inquiry['message'])) ?></div>
<div class="modal-footer">
    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
</div>
