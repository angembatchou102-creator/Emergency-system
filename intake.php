<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

requireRole(['Receptionist', 'System Administrator']);

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_patient'])) {
    $fullName = trim($_POST['full_name'] ?? '');
    $age = (int)($_POST['age'] ?? 0);
    $gender = $_POST['gender'] ?? 'Other';
    $nextOfKin = trim($_POST['next_of_kin'] ?? '');
    $emergencyContact = trim($_POST['emergency_contact'] ?? '');

    if ($fullName !== '' && $age > 0) {
        $date = new DateTime();
        $patientId = 'PAT-' . $date->format('YmdHis') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 4));

        $sql = 'INSERT INTO patients (patient_id, full_name, age, gender, next_of_kin, emergency_contact, created_at) VALUES (:patient_id, :full_name, :age, :gender, :next_of_kin, :emergency_contact, NOW())';
        db_execute($sql, [
            ':patient_id' => $patientId,
            ':full_name' => $fullName,
            ':age' => $age,
            ':gender' => $gender,
            ':next_of_kin' => $nextOfKin,
            ':emergency_contact' => $emergencyContact,
        ]);

        $message = 'Patient registered successfully. Emergency ID: ' . $patientId;
    } else {
        $message = 'Please provide at least patient name and age.';
    }
}

$queueSql = 'SELECT p.patient_id, p.full_name, p.age, p.gender, p.created_at,
                (SELECT COUNT(*) FROM triage_records tr WHERE tr.patient_id = p.patient_id) AS triage_count
             FROM patients p
             LEFT JOIN triage_records tr ON tr.patient_id = p.patient_id
             GROUP BY p.patient_id, p.full_name, p.age, p.gender, p.created_at
             ORDER BY p.created_at DESC
             LIMIT 20';
$queue = db_fetch_all($queueSql);

ob_start();
?>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 bg-white rounded-xl shadow p-6 border border-slate-200">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Reception Intake</h1>
                <p class="text-sm text-slate-500">Register new arrivals and queue them for triage.</p>
            </div>
            <button type="button" class="bg-sky-600 hover:bg-sky-500 text-white px-4 py-2 rounded-md font-medium">
                Quick Emergency Ticket
            </button>
        </div>

        <?php if ($message !== ''): ?>
            <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-sm">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <input type="hidden" name="save_patient" value="1">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Full Name</label>
                <input name="full_name" type="text" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Age</label>
                <input name="age" type="number" min="0" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500" required>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Gender</label>
                <select name="gender" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
                    <option value="Male">Male</option>
                    <option value="Female">Female</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Next of Kin</label>
                <input name="next_of_kin" type="text" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Emergency Contact</label>
                <input name="emergency_contact" type="text" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div class="md:col-span-2 flex justify-end gap-3 pt-2">
                <button type="reset" class="bg-slate-200 text-slate-700 px-4 py-2 rounded-md hover:bg-slate-300">Clear</button>
                <button type="submit" class="bg-emerald-600 text-white px-4 py-2 rounded-md hover:bg-emerald-500">Register Patient</button>
            </div>
        </form>
    </div>

    <aside class="bg-white rounded-xl shadow p-6 border border-slate-200">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold text-slate-800">Patient Search</h2>
            <span class="bg-slate-100 px-2 py-1 rounded text-xs font-medium">Quick lookup</span>
        </div>
        <input type="text" placeholder="Search by name or ID" class="w-full border border-slate-300 rounded-md px-3 py-2 mb-4 focus:outline-none focus:ring-2 focus:ring-sky-500">
        <div class="space-y-3">
            <?php foreach ($queue as $patient): ?>
                <div class="border border-slate-200 rounded-lg p-3">
                    <div class="flex justify-between items-center">
                        <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($patient['full_name']); ?></div>
                        <span class="text-xs bg-sky-100 text-sky-700 px-2 py-1 rounded-full"><?php echo htmlspecialchars($patient['patient_id']); ?></span>
                    </div>
                    <div class="text-sm text-slate-600 mt-1"><?php echo htmlspecialchars($patient['age']); ?> yrs • <?php echo htmlspecialchars($patient['gender']); ?></div>
                    <div class="text-xs text-slate-500 mt-2"><?php echo htmlspecialchars($patient['triage_count'] > 0 ? 'Triage completed' : 'Awaiting triage'); ?></div>
                </div>
            <?php endforeach; ?>
        </div>
    </aside>
</div>
<?php
$content = ob_get_clean();
renderLayout('Reception Intake', 'intake.php', currentUser(), $content);
