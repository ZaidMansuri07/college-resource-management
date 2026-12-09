<?php
/**
 * Faculty: find a free room for a date and time, request it, and track or cancel own requests.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('faculty');

use App\Core\ValidationException;
use App\Services\Container;

$bookings = Container::bookings();
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['do'] ?? '') === 'cancel') {
        handle_action(fn() => $bookings->cancel((int)($_POST['id'] ?? 0), (int)$u['id'], false), 'Booking cancelled.');
    } else {
        handle_action(function () use ($bookings, $u) {
            $id = $bookings->request((int)$u['id'], 'faculty', $_POST);
            log_activity('booking', 'Requested booking #' . $id);
        }, 'Request sent. You will get a notification when the admin decides.');
    }
    redirect('bookings.php');
}

// Optional search: which rooms are free at that date and time?
$date = $_GET['date'] ?? date('Y-m-d', strtotime('+1 day'));
$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';
$people = max(1, (int)($_GET['people'] ?? 30));
$free = null; $searchError = '';
if ($start !== '' && $end !== '') {
    try {
        if ($end <= $start) throw new ValidationException('End time must be after start time.');
        $free = $bookings->freeRooms($date, $start, $end, $people);
    } catch (ValidationException $ex) { $searchError = $ex->getMessage(); }
}

$pageTitle = 'Book a room';
include __DIR__ . '/../includes/header.php';
$mine = q("SELECT b.*, c.name AS room FROM room_bookings b JOIN classrooms c ON c.id = b.classroom_id WHERE b.requested_by = ? ORDER BY b.booking_date DESC, b.start_time DESC LIMIT 50", [$u['id']]);
?>
<div class="card"><div class="card-head"><h2>1. Find a free room</h2><span class="muted">Checks the weekly timetable, holidays and approved bookings.</span></div>
<form method="get" class="filters">
  <label>Date<input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= e($date) ?>" required></label>
  <label>From<input type="time" name="start" value="<?= e($start) ?>" required></label>
  <label>To<input type="time" name="end" value="<?= e($end) ?>" required></label>
  <label>People<input type="number" name="people" min="1" value="<?= (int)$people ?>" required></label>
  <button class="btn btn-accent" type="submit">Show free rooms</button>
</form>
<?php if ($searchError): ?><div class="alert alert-error"><?= e($searchError) ?></div><?php endif; ?>
<?php if (is_array($free)): ?>
  <?php if (!$free): ?><p class="empty">No room with <?= (int)$people ?>+ seats is free then. Try another time.</p><?php endif; ?>
  <div class="room-pick">
  <?php foreach ($free as $r): ?>
    <form method="post" class="room-card"><?= csrf_field() ?>
      <input type="hidden" name="classroom_id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="booking_date" value="<?= e($date) ?>">
      <input type="hidden" name="start_time" value="<?= e($start) ?>"><input type="hidden" name="end_time" value="<?= e($end) ?>"><input type="hidden" name="attendees" value="<?= (int)$people ?>">
      <strong><?= e($r['name']) ?></strong><span class="muted"><?= (int)$r['capacity'] ?> seats · <?= e($r['type']) ?></span>
      <input type="text" name="title" maxlength="160" placeholder="Title, e.g. Extra lecture" required aria-label="Booking title for <?= e($r['name']) ?>">
      <button class="btn btn-sm btn-primary" type="submit">Request <?= e($r['name']) ?></button>
    </form>
  <?php endforeach; ?></div>
<?php endif; ?>
</div>

<div class="card"><div class="card-head"><h2>2. My bookings</h2></div><div class="table-wrap"><table class="table">
  <thead><tr><th>When</th><th>Room</th><th>Title</th><th>Status</th><th class="right">Action</th></tr></thead><tbody>
  <?php if (!$mine): ?><tr><td colspan="5" class="empty">You have not booked any rooms yet.</td></tr><?php endif; ?>
  <?php foreach ($mine as $b): ?>
    <tr><td><?= e(date('D d M Y', strtotime($b['booking_date']))) ?><br><small class="muted"><?= hhmm($b['start_time']) ?> – <?= hhmm($b['end_time']) ?></small></td>
      <td><?= e($b['room']) ?></td><td><?= e($b['title']) ?></td>
      <td><?= status_badge($b['status']) ?><?= $b['admin_note'] ? '<br><small class="muted">' . e($b['admin_note']) . '</small>' : '' ?></td>
      <td class="right"><?php if (in_array($b['status'], ['pending', 'approved'], true) && $b['booking_date'] >= date('Y-m-d')): ?>
        <form method="post" class="inline" data-confirm="Cancel this booking?"><?= csrf_field() ?><input type="hidden" name="do" value="cancel"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Cancel</button></form>
      <?php else: ?><span class="muted">—</span><?php endif; ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
