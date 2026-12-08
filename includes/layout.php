<?php

function renderLayout(string $title, string $page, array $user, string $content): void
{
    $links = [
        'Receptionist' => [
            ['label' => 'Intake', 'href' => 'intake.php'],
            ['label' => 'Bed Map', 'href' => 'bed_management.php'],
            ['label' => 'Reports', 'href' => 'reports.php'],
        ],
        'Triage Nurse' => [
            ['label' => 'Triage Queue', 'href' => 'triage.php'],
            ['label' => 'Bed Map', 'href' => 'bed_management.php'],
            ['label' => 'Reports', 'href' => 'reports.php'],
        ],
        'Emergency Doctor' => [
            ['label' => 'Doctor Desk', 'href' => 'doctor_dashboard.php'],
            ['label' => 'Reports', 'href' => 'reports.php'],
        ],
        'System Administrator' => [
            ['label' => 'Staff Console', 'href' => 'admin_users.php'],
            ['label' => 'Reports', 'href' => 'reports.php'],
            ['label' => 'Bed Map', 'href' => 'bed_management.php'],
        ],
    ];
    $menu = $links[$user['role']] ?? $links['Receptionist'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($title); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: Arial, sans-serif; }
        .priority-red { background-color: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .priority-yellow { background-color: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
        .priority-green { background-color: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .bed-available { background-color: #dcfce7; border-color: #86efac; }
        .bed-occupied { background-color: #fee2e2; border-color: #fca5a5; }
        .bed-reserved { background-color: #fef3c7; border-color: #fcd34d; }
        .bed-cleaning { background-color: #e2e8f0; border-color: #cbd5e1; }
        .brand-mark {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 42px;
            height: 42px;
            border-radius: 14px;
            background: linear-gradient(135deg, #0ea5e9, #2563eb, #1d4ed8);
            color: white;
            font-weight: 800;
            box-shadow: 0 10px 20px rgba(37, 99, 235, 0.35);
        }
        .brand-mark::before {
            content: "";
            position: absolute;
            inset: 6px;
            border: 2px solid rgba(255,255,255,0.6);
            border-radius: 10px;
        }
        .nav-link.active {
            background: linear-gradient(135deg, #0284c7, #0369a1);
            color: #fff;
            box-shadow: 0 8px 18px rgba(2, 132, 199, 0.25);
        }
        .nav-link {
            transition: all 0.2s ease;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800">
    <div class="min-h-screen flex flex-col">
        <header class="bg-slate-900 text-white shadow-lg border-b border-slate-700">
            <div class="max-w-7xl mx-auto px-4 py-4 flex items-center justify-between gap-4">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="brand-mark text-sm">+ </div>
                    <div class="min-w-0">
                        <div class="text-lg sm:text-xl font-bold tracking-wide truncate">Emergency Response Center</div>
                        <div class="text-[10px] sm:text-xs text-slate-300">Hospital Emergency Management System</div>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden sm:block text-sm text-slate-300 truncate">Logged in as <span class="font-semibold text-white"><?php echo htmlspecialchars($user['username']); ?></span></div>
                    <a href="logout.php" class="inline-flex items-center gap-2 bg-red-600 hover:bg-red-500 text-white px-3 sm:px-4 py-2 rounded-md text-sm font-medium transition shadow-sm">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h6a2 2 0 012 2v1" />
                        </svg>
                        <span class="hidden sm:inline">Logout</span>
                    </a>
                </div>
            </div>

            <nav class="max-w-7xl mx-auto px-4 pb-4">
                <div class="flex items-center justify-between gap-3">
                    <div class="sm:hidden flex items-center gap-2 text-sm text-slate-300">
                        <span class="font-medium text-white"><?php echo htmlspecialchars($user['role']); ?></span>
                    </div>
                    <button type="button" class="sm:hidden inline-flex items-center justify-center w-10 h-10 rounded-md bg-slate-800 text-slate-200 hover:bg-slate-700 focus:outline-none focus:ring-2 focus:ring-sky-500" aria-label="Toggle navigation" onclick="document.getElementById('primary-nav').classList.toggle('hidden')">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>

                <div id="primary-nav" class="hidden sm:flex flex-wrap gap-3 pt-2 sm:pt-0">
                    <?php foreach ($menu as $item): ?>
                        <a href="<?php echo $item['href']; ?>" class="nav-link px-3 py-2 rounded text-sm <?php echo $page === basename($item['href']) ? 'active' : 'bg-slate-800 text-slate-200 hover:bg-slate-700'; ?>">
                            <?php echo htmlspecialchars($item['label']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div id="primary-nav-mobile" class="sm:hidden hidden pt-3 space-y-2">
                    <?php foreach ($menu as $item): ?>
                        <a href="<?php echo $item['href']; ?>" class="nav-link block px-3 py-2 rounded text-sm <?php echo $page === basename($item['href']) ? 'active' : 'bg-slate-800 text-slate-200 hover:bg-slate-700'; ?>">
                            <?php echo htmlspecialchars($item['label']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </nav>
        </header>

        <main class="max-w-7xl mx-auto px-4 py-6 w-full flex-1">
            <?php echo $content; ?>
        </main>

        <footer class="bg-slate-900 border-t border-slate-700 text-slate-300">
            <div class="max-w-7xl mx-auto px-4 py-4 flex flex-col sm:flex-row items-center justify-between gap-2 text-sm">
                <div>© 2026 Emergency Response Center</div>
                <div>Hospital Emergency Management System</div>
            </div>
        </footer>
    </div>

    <script>
        const navToggle = document.querySelector('[aria-label="Toggle navigation"]');
        const mobileNav = document.getElementById('primary-nav-mobile');
        if (navToggle && mobileNav) {
            navToggle.addEventListener('click', () => {
                mobileNav.classList.toggle('hidden');
            });
        }
    </script>
</body>
</html>
<?php
}
