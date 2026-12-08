<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

requireRole(['Receptionist', 'Triage Nurse', 'Emergency Doctor', 'System Administrator']);

$startDate = $_GET['start_date'] ?? date('Y-m-d', strtotime('-7 days'));
$endDate = $_GET['end_date'] ?? date('Y-m-d');

$triageStats = db_fetch_all('SELECT esi_priority, COUNT(*) as total FROM triage_records WHERE DATE(triaged_at) BETWEEN :start AND :end GROUP BY esi_priority ORDER BY esi_priority ASC', [
    ':start' => $startDate,
    ':end' => $endDate,
]);

$totalTriage = 0;
foreach ($triageStats as $row) {
    $totalTriage += (int)$row['total'];
}

$dailyIntake = db_fetch_all('SELECT DATE(created_at) as day, COUNT(*) as total FROM patients WHERE DATE(created_at) BETWEEN :start AND :end GROUP BY DATE(created_at) ORDER BY day DESC', [
    ':start' => $startDate,
    ':end' => $endDate,
]);

$dailyDischarge = db_fetch_all('SELECT DATE(created_at) as day, COUNT(*) as total FROM consultations WHERE disposition = "Discharge" AND DATE(created_at) BETWEEN :start AND :end GROUP BY DATE(created_at) ORDER BY day DESC', [
    ':start' => $startDate,
    ':end' => $endDate,
]);

$avgResponse = db_fetch_one('SELECT AVG(TIMESTAMPDIFF(MINUTE, tr.triaged_at, c.created_at)) AS avg_minutes FROM triage_records tr JOIN consultations c ON c.patient_id = tr.patient_id WHERE DATE(tr.triaged_at) BETWEEN :start AND :end', [
    ':start' => $startDate,
    ':end' => $endDate,
]);

ob_start();
?>
<div class="space-y-6">
    <div class="bg-white rounded-xl shadow p-6 border border-slate-200">
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-5">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Reports & Analytics</h1>
                <p class="text-sm text-slate-500">Administrative triage and consultation summaries.</p>
            </div>
            <form method="GET" class="flex flex-wrap gap-3 items-center">
                <input type="date" name="start_date" value="<?php echo htmlspecialchars($startDate); ?>" class="border border-slate-300 rounded-md px-3 py-2">
                <input type="date" name="end_date" value="<?php echo htmlspecialchars($endDate); ?>" class="border border-slate-300 rounded-md px-3 py-2">
                <button type="submit" class="bg-sky-600 text-white px-4 py-2 rounded-md hover:bg-sky-500">Apply</button>
                <button type="button" class="bg-emerald-600 text-white px-4 py-2 rounded-md hover:bg-emerald-500">Export PDF</button>
                <button type="button" class="bg-violet-600 text-white px-4 py-2 rounded-md hover:bg-violet-500">Export Excel</button>
            </form>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <div class="rounded-lg border border-red-200 bg-red-50 p-4">
                <div class="text-sm text-red-800">Red/1</div>
                <div class="text-2xl font-bold text-red-700"><?php echo (int)($triageStats[0]['total'] ?? 0); ?></div>
            </div>
            <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4">
                <div class="text-sm text-yellow-800">Yellow/2</div>
                <div class="text-2xl font-bold text-yellow-700"><?php echo (int)($triageStats[1]['total'] ?? 0); ?></div>
            </div>
            <div class="rounded-lg border border-green-200 bg-green-50 p-4">
                <div class="text-sm text-green-800">Green/3-4</div>
                <div class="text-2xl font-bold text-green-700"><?php echo (int)($triageStats[2]['total'] ?? 0); ?></div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="bg-slate-800 text-white px-4 py-3 font-semibold">Triage Distribution</div>
                <div class="p-4 space-y-4">
                    <?php foreach ([1 => 'Red', 2 => 'Yellow', 3 => 'Green'] as $priority => $label): ?>
                        <?php $count = 0; foreach ($triageStats as $row) { if ((int)$row['esi_priority'] === $priority) $count = (int)$row['total']; } $pct = $totalTriage > 0 ? round(($count / $totalTriage) * 100, 1) : 0; ?>
                        <div>
                            <div class="flex justify-between text-sm mb-1">
                                <span><?php echo htmlspecialchars($label); ?></span>
                                <span><?php echo $pct; ?>%</span>
                            </div>
                            <div class="h-2 bg-slate-200 rounded-full overflow-hidden">
                                <div class="h-full rounded-full <?php echo $priority == 1 ? 'bg-red-500' : ($priority == 2 ? 'bg-yellow-500' : 'bg-green-500'); ?>" style="width: <?php echo $pct; ?>%"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="border border-slate-200 rounded-lg overflow-hidden">
                <div class="bg-slate-800 text-white px-4 py-3 font-semibold">Average Triage-to-Doctor Response</div>
                <div class="p-6 text-center">
                    <div class="text-4xl font-bold text-sky-700"><?php echo number_format((float)($avgResponse['avg_minutes'] ?? 0), 1); ?></div>
                    <div class="text-slate-500 mt-2">minutes average</div>
                </div>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
        <div class="bg-white rounded-xl shadow p-6 border border-slate-200">
            <h2 class="text-xl font-bold text-slate-800 mb-4">Daily Intake Summary</h2>
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-100">
                    <tr>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Patients</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dailyIntake as $item): ?>
                        <tr class="border-t border-slate-200">
                            <td class="px-3 py-2"><?php echo htmlspecialchars($item['day']); ?></td>
                            <td class="px-3 py-2"><?php echo (int)$item['total']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="bg-white rounded-xl shadow p-6 border border-slate-200">
            <h2 class="text-xl font-bold text-slate-800 mb-4">Daily Discharge Summary</h2>
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-100">
                    <tr>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Discharges</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dailyDischarge as $item): ?>
                        <tr class="border-t border-slate-200">
                            <td class="px-3 py-2"><?php echo htmlspecialchars($item['day']); ?></td>
                            <td class="px-3 py-2"><?php echo (int)$item['total']; ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
renderLayout('Reports', 'reports.php', currentUser(), $content);
