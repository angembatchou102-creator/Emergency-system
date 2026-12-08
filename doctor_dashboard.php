<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

requireRole(['Emergency Doctor', 'System Administrator']);

$message = '';
$selectedPatientId = $_GET['patient_id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_consultation'])) {
    $patientId = $_POST['patient_id'] ?? '';
    $doctorId = currentUser()['id'];
    $clinicalNotes = trim($_POST['clinical_notes'] ?? '');
    $prescriptions = trim($_POST['prescriptions'] ?? '');
    $labOrders = trim($_POST['lab_orders'] ?? '');
    $disposition = $_POST['disposition'] ?? 'Discharge';

    if ($patientId && $clinicalNotes !== '') {
        db_execute('INSERT INTO consultations (patient_id, doctor_id, clinical_notes, prescriptions, lab_orders, disposition, created_at) VALUES (:patient_id, :doctor_id, :clinical_notes, :prescriptions, :lab_orders, :disposition, NOW())', [
            ':patient_id' => $patientId,
            ':doctor_id' => $doctorId,
            ':clinical_notes' => $clinicalNotes,
            ':prescriptions' => $prescriptions,
            ':lab_orders' => $labOrders,
            ':disposition' => $disposition,
        ]);
        $message = 'Consultation saved successfully.';
    }
}

$cases = db_fetch_all('SELECT tr.*, p.full_name, p.age, p.gender, p.emergency_contact,
    (SELECT MAX(c.created_at) FROM consultations c WHERE c.patient_id = p.patient_id) AS last_consultation
    FROM triage_records tr
    JOIN patients p ON p.patient_id = tr.patient_id
    ORDER BY tr.esi_priority ASC, tr.triaged_at ASC');

$activePatient = null;
if ($selectedPatientId !== '') {
    $activePatient = db_fetch_one('SELECT tr.*, p.full_name, p.age, p.gender, p.emergency_contact FROM triage_records tr JOIN patients p ON p.patient_id = tr.patient_id WHERE tr.patient_id = :patient_id ORDER BY triaged_at DESC LIMIT 1', [':patient_id' => $selectedPatientId]);
}
if (!$activePatient && !empty($cases)) {
    $activePatient = $cases[0];
}

ob_start();
?>
<div class="space-y-6">
    <div class="bg-red-50 border border-red-200 rounded-lg p-4 text-red-800">
        <div class="font-semibold text-lg">Critical Patient Alert</div>
        <div class="text-sm mt-1"><?php echo !empty($cases) && (int)$cases[0]['esi_priority'] === 1 ? 'A priority 1 patient is awaiting immediate review.' : 'No critical resuscitation patient currently queued.'; ?></div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <div class="bg-white rounded-xl shadow p-5 border border-slate-200 xl:col-span-1">
            <h2 class="text-xl font-bold text-slate-800 mb-4">Active Casualty List</h2>
            <div class="space-y-3">
                <?php foreach ($cases as $case): ?>
                    <a href="doctor_dashboard.php?patient_id=<?php echo urlencode($case['patient_id']); ?>" class="block rounded-lg border p-3 <?php echo ($activePatient && $case['patient_id'] === $activePatient['patient_id']) ? 'border-sky-500 bg-sky-50' : 'border-slate-200'; ?>">
                        <div class="flex justify-between items-center">
                            <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($case['full_name']); ?></div>
                            <span class="px-2 py-1 text-xs rounded-full <?php echo $case['esi_priority'] == 1 ? 'priority-red' : ($case['esi_priority'] == 2 ? 'priority-yellow' : 'priority-green'); ?>">
                                P<?php echo (int)$case['esi_priority']; ?>
                            </span>
                        </div>
                        <div class="text-sm text-slate-600 mt-1"><?php echo htmlspecialchars($case['patient_id']); ?> • <?php echo htmlspecialchars($case['age']); ?> yrs</div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="bg-white rounded-xl shadow p-6 border border-slate-200 xl:col-span-2">
            <?php if ($activePatient): ?>
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h2 class="text-2xl font-bold text-slate-800"><?php echo htmlspecialchars($activePatient['full_name']); ?></h2>
                        <p class="text-sm text-slate-500"><?php echo htmlspecialchars($activePatient['patient_id']); ?> • <?php echo htmlspecialchars($activePatient['gender']); ?> • <?php echo htmlspecialchars($activePatient['age']); ?> yrs</p>
                    </div>
                    <span class="px-3 py-2 rounded-full text-sm font-medium <?php echo $activePatient['esi_priority'] == 1 ? 'priority-red' : ($activePatient['esi_priority'] == 2 ? 'priority-yellow' : 'priority-green'); ?>">
                        Priority <?php echo (int)$activePatient['esi_priority']; ?>
                    </span>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-3"><div class="text-xs text-slate-500">BP</div><div class="font-semibold"><?php echo htmlspecialchars($activePatient['blood_pressure']); ?></div></div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-3"><div class="text-xs text-slate-500">HR</div><div class="font-semibold"><?php echo htmlspecialchars($activePatient['heart_rate']); ?></div></div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-3"><div class="text-xs text-slate-500">RR</div><div class="font-semibold"><?php echo htmlspecialchars($activePatient['respiratory_rate']); ?></div></div>
                    <div class="bg-slate-50 border border-slate-200 rounded-lg p-3"><div class="text-xs text-slate-500">SpO₂</div><div class="font-semibold"><?php echo htmlspecialchars($activePatient['oxygen_saturation']); ?>%</div></div>
                </div>

                <form method="POST" class="space-y-4">
                    <input type="hidden" name="save_consultation" value="1">
                    <input type="hidden" name="patient_id" value="<?php echo htmlspecialchars($activePatient['patient_id']); ?>">

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Clinical Notes</label>
                        <textarea name="clinical_notes" rows="4" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500" required></textarea>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Prescriptions</label>
                            <textarea name="prescriptions" rows="3" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500"></textarea>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Lab Orders</label>
                            <textarea name="lab_orders" rows="3" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500"></textarea>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Disposition</label>
                        <select name="disposition" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
                            <option value="Admit to Ward">Admit to Ward</option>
                            <option value="Transfer to ICU">Transfer to ICU</option>
                            <option value="Discharge">Discharge</option>
                        </select>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="bg-sky-600 text-white px-5 py-2 rounded-md hover:bg-sky-500">Save Consultation</button>
                    </div>
                </form>
            <?php else: ?>
                <div class="text-slate-500">No active casualty selected.</div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
renderLayout('Doctor Dashboard', 'doctor_dashboard.php', currentUser(), $content);
