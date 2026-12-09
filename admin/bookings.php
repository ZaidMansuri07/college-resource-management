<?php
/**
 * Admin: approve or reject room booking requests, book rooms directly, and see every booking.
 */
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

use App\Services\Container;

$bookings = Container::bookings();
$u = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    switch ($_POST['do'] ?? '') {
        case 'decide':
            $decision = (string)($_POST['decision'] ?? '');
            handle_action(function () use ($bookings, $id, $decision, $u) {
                $bookings->decide($id, $decision, (int)$u['id'], trim($_POST['note'] ?? ''));
                log_activity('booking', 'Booking #' . $id . ' ' . $decision);
            }, 'Booking ' . ($decision === 'approved' ? 'approved' : 'rejected') . '.');
            break;
        case 'cancel':
            handle_action(fn() => $bookings->cancel($id, (int)$u['id'], true), 'Booking cancelled.');
            break;
        case 'book':
            handle_action(function () use ($bookings, $u) {
                $newId = $bookings->request((int)$u['id'], 'admin', $_POST);
                log_activity('booking', 'Admin booked room, booking #' . $newId);
            }, 'Room booked.');
            break;
    }
    redirect('bookings.php');
}

$pageTitle = 'Room bookings';
include __DIR__ . '/../includes/header.php';

$filter = $_GET['status'] ?? 'upcoming';
$where = [
    'upcoming' => "b.booking_date >= CURDATE() AND b.status IN ('pending', 'approved')",
    'pending' => "b.status = 'pending'",
    'past' => "b.booking_date < CURDATE()",
    'all' => '1 = 1',
][$filter] ?? "b.booking_date >= CURDATE()";
$rows = q("SELECT b.*, c.name AS room, c.capacity, u.name AS requester, u.role
           FROM room_bookings b JOIN classrooms c ON c.id = b.classroom_id JOIN users u ON u.id = b.requested_by
           WHERE $where ORDER BY FIELD(b.status, 'pending', 'approved', 'rejected', 'cancelled'), b.booking_date, b.start_time LIMIT 300");
$pending = (int)qv("SELECT COUNT(*) FROM room_bookings WHERE status = 'pending'");
?>
<div class="card"><div class="card-head"><h2>Book a room</h2><span class="muted">Admin bookings are approved at once. Clashes with lectures and other bookings are blocked.</span></div>
<form method="post" class="form-grid"><?= csrf_field() ?><input type="hidden" name="do" value="book">
  <label>Room<?= field_input('classroom_id', ['type' => 'select', 'options' => room_options(), 'required' => true], $_GET['room'] ?? '') ?></label>
  <label>Title<input type="text" name="title" maxlength="160" placeholder="e.g. Internal exam, Guest lecture" required></label>
  <label>Date<input type="date" name="booking_date" min="<?= date('Y-m-d') ?>" value="<?= e($_GET['date'] ?? date('Y-m-d')) ?>" required></label>
  <label>From<input type="time" name="start_time" value="<?= e($_GET['start'] ?? '') ?>" required></label>
  <label>To<input type="time" name="end_time" value="<?= e($_GET['end'] ?? '') ?>" required></label>
  <label>People expected<input type="number" name="attendees" min="1" value="<?= e($_GET['people'] ?? '') ?>" required></label>
  <label class="span-all">Purpose <small>(optional)</small><input type="text" name="purpose" maxlength="255"></label>
  <div class="form-actions"><button class="btn btn-primary" type="submit">Book room</button><a class="btn" href="free_rooms.php">Find a free room</a></div>
</form></div>

<div class="toolbar"><div class="seg">
  <?php foreach (['upcoming' => 'Upcoming', 'pending' => 'Pending (' . $pending . ')', 'past' => 'Past', 'all' => 'All'] as $k => $l): ?>
    <a class="<?= $filter === $k ? 'on' : '' ?>" href="?status=<?= e($k) ?>"><?= e($l) ?></a>
  <?php endforeach; ?></div>
  <input type="search" class="search" data-filter="#bk" placeholder="Search bookings…" aria-label="Search bookings"></div>

<div class="card"><div class="table-wrap"><table class="table" id="bk">
  <thead><tr><th>When</th><th>Room</th><th>Title</th><th>Requested by</th><th>People</th><th>Status</th><th class="right">Action</th></tr></thead><tbody>
  <?php if (!$rows): ?><tr><td colspan="7" class="empty">No bookings here.</td></tr><?php endif; ?>
  <?php foreach ($rows as $b): ?>
    <tr><td><strong><?= e(date('D d M Y', strtotime($b['booking_date']))) ?></strong><br><small class="muted"><?= hhmm($b['start_time']) ?> – <?= hhmm($b['end_time']) ?></small></td>
      <td><?= e($b['room']) ?></td>
      <td><?= e($b['title']) ?><?= $b['purpose'] ? '<br><small class="muted">' . e($b['purpose']) . '</small>' : '' ?></td>
      <td><?= e($b['requester']) ?><br><small class="muted"><?= e(ucfirst($b['role'])) ?></small></td>
      <td><?= (int)$b['attendees'] ?> / <?= (int)$b['capacity'] ?></td>
      <td><?= status_badge($b['status']) ?><?= $b['admin_note'] ? '<br><small class="muted">' . e($b['admin_note']) . '</small>' : '' ?></td>
      <td class="right actions">
      <?php if ($b['status'] === 'pending'): ?>
        <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="do" value="decide"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
          <input type="text" name="note" placeholder="Note (optional)" style="width:140px">
          <button class="btn btn-sm btn-primary" name="decision" value="approved" type="submit">Approve</button>
          <button class="btn btn-sm btn-danger" name="decision" value="rejected" type="submit">Reject</button></form>
      <?php elseif ($b['status'] === 'approved' && $b['booking_date'] >= date('Y-m-d')): ?>
        <form method="post" class="inline" data-confirm="Cancel this booking?"><?= csrf_field() ?><input type="hidden" name="do" value="cancel"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>"><button class="btn btn-sm btn-danger" type="submit">Cancel</button></form>
      <?php else: ?><span class="muted">—</span><?php endif; ?>
      </td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
