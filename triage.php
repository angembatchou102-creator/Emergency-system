<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

requireRole(['Triage Nurse', 'System Administrator']);

$message = '';
$selectedPatientId = $_POST['patient_id'] ?? $_GET['patient_id'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_triage'])) {
    $patientId = trim($_POST['patient_id'] ?? '');
    $bloodPressure = trim($_POST['blood_pressure'] ?? '');
    $heartRate = (int)($_POST['heart_rate'] ?? 0);
    $respRate = (int)($_POST['respiratory_rate'] ?? 0);
    $oxygen = (int)($_POST['oxygen_saturation'] ?? 0);
    $temperature = (float)($_POST['temperature'] ?? 0);
    $gcs = (int)($_POST['gcs_score'] ?? 0);
    $triagedBy = currentUser()['id'];

    $priority = calculateEsiPriority($heartRate, $respRate, $oxygen, $temperature, $gcs, $bloodPressure);

    if ($patientId !== '' && $bloodPressure !== '') {
        db_execute('INSERT INTO triage_records (patient_id, blood_pressure, heart_rate, respiratory_rate, oxygen_saturation, temperature, gcs_score, esi_priority, triaged_by, triaged_at) VALUES (:patient_id, :blood_pressure, :heart_rate, :respiratory_rate, :oxygen_saturation, :temperature, :gcs_score, :esi_priority, :triaged_by, NOW())', [
            ':patient_id' => $patientId,
            ':blood_pressure' => $bloodPressure,
            ':heart_rate' => $heartRate,
            ':respiratory_rate' => $respRate,
            ':oxygen_saturation' => $oxygen,
            ':temperature' => $temperature,
            ':gcs_score' => $gcs,
            ':esi_priority' => $priority,
            ':triaged_by' => $triagedBy,
        ]);

        $message = 'Triage recorded successfully. Priority level: ' . $priority;
        $selectedPatientId = $patientId;
    }
}

function calculateEsiPriority(int $heartRate, int $respRate, int $oxygen, float $temperature, int $gcs, string $bp): int
{
    $bpValue = 0;
    if (preg_match('/(\d+)\/(\d+)/', $bp, $matches)) {
        $bpValue = (int)$matches[1];
    }

    if ($oxygen < 90 || $gcs <= 8 || $heartRate >= 130 || $respRate >= 30 || $bpValue <= 80) {
        return 1;
    }

    if ($oxygen < 94 || $gcs <= 13 || $heartRate >= 110 || $respRate >= 24 || $temperature >= 38.5 || $bpValue <= 90) {
        return 2;
    }

    return 3;
}

$waitingQueue = db_fetch_all('SELECT p.patient_id, p.full_name, p.age, p.gender, p.created_at,
    (SELECT tr.esi_priority FROM triage_records tr WHERE tr.patient_id = p.patient_id ORDER BY tr.triaged_at DESC LIMIT 1) AS priority
    FROM patients p
    LEFT JOIN triage_records tr ON tr.patient_id = p.patient_id
    GROUP BY p.patient_id, p.full_name, p.age, p.gender, p.created_at
    ORDER BY p.created_at DESC');

ob_start();
?>
<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl shadow p-5 border border-slate-200 xl:col-span-1">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-xl font-bold text-slate-800">Waiting Queue</h2>
            <span class="bg-slate-100 px-2 py-1 rounded text-xs font-medium"><?php echo count($waitingQueue); ?> patients</span>
        </div>
        <div class="space-y-3 max-h-[700px] overflow-y-auto">
            <?php foreach ($waitingQueue as $patient): ?>
                <a href="triage.php?patient_id=<?php echo urlencode($patient['patient_id']); ?>" class="block p-3 rounded-lg border <?php echo ($selectedPatientId === $patient['patient_id']) ? 'border-sky-500 bg-sky-50' : 'border-slate-200'; ?> hover:border-sky-400">
                    <div class="flex justify-between items-center">
                        <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($patient['full_name']); ?></div>
                        <?php if (!empty($patient['priority'])): ?>
                            <span class="px-2 py-1 text-xs rounded-full <?php echo $patient['priority'] == 1 ? 'priority-red' : ($patient['priority'] == 2 ? 'priority-yellow' : 'priority-green'); ?>">
                                P<?php echo (int)$patient['priority']; ?>
                            </span>
                        <?php else: ?>
                            <span class="px-2 py-1 text-xs rounded-full bg-slate-200 text-slate-600">Untriaged</span>
                        <?php endif; ?>
                    </div>
                    <div class="text-sm text-slate-600 mt-1"><?php echo htmlspecialchars($patient['patient_id']); ?> • <?php echo htmlspecialchars($patient['age']); ?> yrs</div>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow p-6 border border-slate-200 xl:col-span-2">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Triage Assessment</h1>
                <p class="text-sm text-slate-500">Capture vital signs and assign urgency score.</p>
            </div>
            <div class="px-3 py-2 rounded-lg border border-slate-200 bg-slate-50 text-sm text-slate-600">
                ESI Priority Generator
            </div>
        </div>

        <?php if ($message !== ''): ?>
            <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-sm">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <input type="hidden" name="save_triage" value="1">
            <div class="md:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Patient ID</label>
                <input name="patient_id" value="<?php echo htmlspecialchars($selectedPatientId); ?>" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Blood Pressure</label>
                <input name="blood_pressure" type="text" placeholder="120/80" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Heart Rate</label>
                <input name="heart_rate" type="number" min="0" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Respiratory Rate</label>
                <input name="respiratory_rate" type="number" min="0" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Oxygen Saturation</label>
                <input name="oxygen_saturation" type="number" min="0" max="100" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Temperature (°C)</label>
                <input name="temperature" type="number" step="0.1" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">GCS Score</label>
                <input name="gcs_score" type="number" min="3" max="15" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>

            <div class="md:col-span-2 flex justify-end gap-3 pt-3">
                <button type="button" class="bg-slate-200 text-slate-700 px-4 py-2 rounded-md hover:bg-slate-300">Auto Evaluate</button>
                <button type="submit" class="bg-amber-500 text-white px-4 py-2 rounded-md hover:bg-amber-400">Save Triage</button>
            </div>
        </form>
    </div>
</div>
<?php
$content = ob_get_clean();
renderLayout('Triage Dashboard', 'triage.php', currentUser(), $content);
