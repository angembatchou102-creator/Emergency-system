<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/layout.php';

requireRole(['System Administrator']);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_user'])) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'Receptionist';

    if ($username !== '' && $email !== '' && strlen($password) >= 6) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        db_execute('INSERT INTO users (username, email, password_hash, role, is_active, created_at) VALUES (:username, :email, :password_hash, :role, 1, NOW())', [
            ':username' => $username,
            ':email' => $email,
            ':password_hash' => $hash,
            ':role' => $role,
        ]);
        $message = 'Staff account created successfully.';
    } else {
        $message = 'Username, email and password are required.';
    }
}

$staff = db_fetch_all('SELECT * FROM users ORDER BY created_at DESC');
$bedList = db_fetch_all('SELECT * FROM beds ORDER BY id ASC');

ob_start();
?>
<div class="space-y-6">
    <div class="bg-white rounded-xl shadow p-6 border border-slate-200">
        <div class="flex items-center justify-between mb-5">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">System Administrator</h1>
                <p class="text-sm text-slate-500">Manage hospital staff, bed configuration and operational controls.</p>
            </div>
            <button type="button" class="bg-slate-800 text-white px-4 py-2 rounded-md hover:bg-slate-700">Backup Database</button>
        </div>

        <?php if ($message !== ''): ?>
            <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 text-emerald-800 px-4 py-3 text-sm">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
            <div>
                <h2 class="text-xl font-bold text-slate-800 mb-4">Create Staff Account</h2>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="create_user" value="1">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Username</label>
                        <input name="username" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                        <input type="password" name="password" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500" required>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Role</label>
                        <select name="role" class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
                            <option value="Receptionist">Receptionist</option>
                            <option value="Triage Nurse">Triage Nurse</option>
                            <option value="Emergency Doctor">Emergency Doctor</option>
                            <option value="System Administrator">System Administrator</option>
                        </select>
                    </div>
                    <button type="submit" class="bg-sky-600 text-white px-4 py-2 rounded-md hover:bg-sky-500">Create User</button>
                </form>
            </div>

            <div>
                <h2 class="text-xl font-bold text-slate-800 mb-4">Ward Bed Configuration</h2>
                <div class="space-y-3">
                    <?php foreach ($bedList as $bed): ?>
                        <div class="flex items-center justify-between border border-slate-200 rounded-lg p-3">
                            <div>
                                <div class="font-semibold text-slate-800"><?php echo htmlspecialchars($bed['bed_number']); ?></div>
                                <div class="text-sm text-slate-500"><?php echo htmlspecialchars($bed['status']); ?></div>
                            </div>
                            <button class="bg-slate-200 px-3 py-1.5 rounded-md text-sm hover:bg-slate-300">Edit</button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow p-6 border border-slate-200">
        <h2 class="text-xl font-bold text-slate-800 mb-4">Staff Accounts</h2>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-100">
                    <tr>
                        <th class="px-3 py-2">Username</th>
                        <th class="px-3 py-2">Email</th>
                        <th class="px-3 py-2">Role</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($staff as $user): ?>
                        <tr class="border-t border-slate-200">
                            <td class="px-3 py-2"><?php echo htmlspecialchars($user['username']); ?></td>
                            <td class="px-3 py-2"><?php echo htmlspecialchars($user['email']); ?></td>
                            <td class="px-3 py-2"><?php echo htmlspecialchars($user['role']); ?></td>
                            <td class="px-3 py-2"><?php echo (int)$user['is_active'] === 1 ? 'Active' : 'Inactive'; ?></td>
                            <td class="px-3 py-2 space-x-2">
                                <button class="bg-sky-100 text-sky-700 px-2 py-1 rounded text-xs hover:bg-sky-200">Edit</button>
                                <button class="bg-red-100 text-red-700 px-2 py-1 rounded text-xs hover:bg-red-200">Deactivate</button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
renderLayout('Admin Console', 'admin_users.php', currentUser(), $content);
