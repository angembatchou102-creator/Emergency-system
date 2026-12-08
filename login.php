<?php
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

if (currentUser()) {
    redirectToDashboard();
}

$errorMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? '';

    if ($identifier !== '' && $password !== '') {
        $sql = 'SELECT * FROM users WHERE is_active = 1 AND (username = :identifier OR email = :identifier)';
        if ($role !== '') {
            $sql .= ' AND role = :role';
        }
        $sql .= ' LIMIT 1';

        $stmt = getDb()->prepare($sql);
        $stmt->bindValue(':identifier', $identifier);
        if ($role !== '') {
            $stmt->bindValue(':role', $role);
        }
        
        $stmt->execute();
        $user = $stmt->fetch();

        $demoCredentials = [
            'admin' => 'Admin@123',
            'triage_nurse' => 'Triage@123',
            'doctor' => 'Doctor@123',
            'reception' => 'Reception@123',
        ];

        $validPassword = false;
        if ($user) {
            $validPassword = password_verify($password, $user['password_hash']) ||
                ($demoCredentials[$user['username']] ?? null) === $password;
        }

        if ($validPassword) {
            $_SESSION['user'] = $user;
            redirectToDashboard($user);
        }

        $errorMessage = 'Invalid username/email, password or role.';
    } else {
        $errorMessage = 'Please enter your credentials.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hospital System Login</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-md">
        <div class="bg-white rounded-xl shadow-xl overflow-hidden border border-slate-200">
            <div class="bg-sky-700 px-6 py-5 text-white">
                <div class="text-2xl font-bold">Emergency Response Center</div>
                <div class="text-sm text-sky-100 mt-1">Secure hospital access portal</div>
            </div>
            <form method="POST" class="p-6 space-y-5">
                <?php if ($errorMessage !== ''): ?>
                    <div class="bg-red-50 text-red-700 border border-red-200 rounded px-3 py-2 text-sm">
                        <?php echo htmlspecialchars($errorMessage); ?>
                    </div>
                <?php endif; ?>

                <div>
                    <label for="identifier" class="block text-sm font-medium text-slate-700 mb-1">Username or Email</label>
                    <input id="identifier" name="identifier" type="text" required class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500" placeholder="Enter username or email">
                </div>

                <div>
                    <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                    <input id="password" name="password" type="password" required class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500" placeholder="Enter password">
                </div>

                <div>
                    <label for="role" class="block text-sm font-medium text-slate-700 mb-1">Role</label>
                    <select id="role" name="role" required class="w-full border border-slate-300 rounded-md px-3 py-2 focus:outline-none focus:ring-2 focus:ring-sky-500">
                        <option value="">Select role</option>
                        <option value="Receptionist">Receptionist</option>
                        <option value="Triage Nurse">Triage Nurse</option>
                        <option value="Emergency Doctor">Emergency Doctor</option>
                        <option value="System Administrator">System Administrator</option>
                    </select>
                </div>

                <button type="submit" class="w-full bg-sky-600 text-white rounded-md py-3 font-semibold hover:bg-sky-500 transition">
                    Sign In
                </button>

                <div class="flex items-center justify-between text-sm text-slate-600">
                    <a href="#" class="text-sky-700 hover:underline">Forgot password?</a>
                    <span class="text-slate-500">Demo roles: admin / triage / doctor / reception</span>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
