<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

requireRole(['Receptionist', 'Triage Nurse', 'System Administrator']);

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_bed'])) {
    $bedId = (int)($_POST['bed_id'] ?? 0);
    $patientId = trim($_POST['patient_id'] ?? '');
    if ($bedId > 0 && $patientId !== '') {
        db_execute('UPDATE beds SET status = :status, assigned_patient_id = :patient_id, updated_at = NOW() WHERE id = :bed_id', [
            ':status' => 'occupied',
            ':patient_id' => $patientId,
            ':bed_id' => $bedId,
        ]);
        $message = 'Bed assigned successfully.';
    }
}

$availableBeds = db_fetch_all('SELECT * FROM beds ORDER BY id ASC');
$patients = db_fetch_all('SELECT patient_id, full_name FROM patients ORDER BY full_name ASC');

ob_start();
?>
<div class="bg-white rounded-xl shadow p-6 border border-slate-200">
    <div class="flex items-center justify-between mb-5">
        <div>
            <h1 class="text-2xl font-bold text-slate-800">Bed Management</h1>
            <p class="text-sm text-slate-500">Track occupancy and assign available beds to admitted patients.</p>
        </div>
        <div class="px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-sm text-slate-600">
            Live occupancy board
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-sm">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
        <?php foreach ($availableBeds as $bed): ?>
            <?php
                $statusClass = 'bed-available';
                if ($bed['status'] === 'occupied') { $statusClass = 'bed-occupied'; }
                elseif ($bed['status'] === 'reserved') { $statusClass = 'bed-reserved'; }
                elseif ($bed['status'] === 'cleaning') { $statusClass = 'bed-cleaning'; }
            ?>
            <div class="rounded-xl border p-4 <?php echo $statusClass; ?> shadow-sm">
                <div class="flex justify-between items-center mb-3">
                    <div class="font-bold text-lg"><?php echo htmlspecialchars($bed['bed_number']); ?></div>
                    <span class="rounded-full bg-white/80 px-2 py-1 text-xs font-medium uppercase"><?php echo htmlspecialchars($bed['status']); ?></span>
                </div>
                <div class="text-sm text-slate-700">
                    <?php if ($bed['assigned_patient_id']): ?>
                        Assigned: <?php echo htmlspecialchars($bed['assigned_patient_id']); ?>
                    <?php else: ?>
                        Ready for assignment
                    <?php endif; ?>
                </div>
                <?php if ($bed['status'] === 'available'): ?>
                    <form method="POST" class="mt-4">
                        <input type="hidden" name="assign_bed" value="1">
                        <input type="hidden" name="bed_id" value="<?php echo (int)$bed['id']; ?>">
                        <select name="patient_id" class="w-full border border-slate-300 rounded-md px-2 py-2 text-sm mb-2">
                            <option value="">Select patient</option>
                            <?php foreach ($patients as $patient): ?>
                                <option value="<?php echo htmlspecialchars($patient['patient_id']); ?>"><?php echo htmlspecialchars($patient['full_name']); ?> (<?php echo htmlspecialchars($patient['patient_id']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="w-full bg-emerald-600 text-white rounded-md py-2 text-sm hover:bg-emerald-500">Assign Bed</button>
                    </form>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>
<?php
$content = ob_get_clean();
renderLayout('Bed Management', 'bed_management.php', currentUser(), $content);
