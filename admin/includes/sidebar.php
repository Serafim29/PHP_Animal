<?php

?>
<aside class="w-64 bg-[#111827] border-r border-white/10 p-6 space-y-6">
    <div>
        <p class="text-sm text-white/60">Signed in as</p>
        <p class="text-lg font-semibold">
            <?= htmlspecialchars($user['username'] ?? '', ENT_QUOTES, 'UTF-8') ?>
        </p>
        <p class="text-sm text-white/60">
            <?= htmlspecialchars($user['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>
        </p>
        <p class="mt-1 text-xs inline-flex px-2 py-1 rounded bg-emerald-600/20 text-emerald-300 border border-emerald-500/40">
            Admin
        </p>
    </div>

    <nav class="space-y-2">
        <a href="clients.php" class="block px-4 py-2 rounded-md bg-[#1f2937] hover:bg-[#2563eb] transition-colors">
            Clients
        </a>
        <a href="animals.php" class="block px-4 py-2 rounded-md bg-[#1f2937] hover:bg-[#2563eb] transition-colors">
            Animals
        </a>
        <a href="requests.php" class="block px-4 py-2 rounded-md bg-[#1f2937] hover:bg-[#2563eb] transition-colors">
            Requests
        </a>
    </nav>

    <div class="space-y-2">
        <a href="../index.php" class="block px-4 py-2 rounded-md bg-[#00ddff] text-[#0f172a] font-semibold text-center hover:bg-[#0ea5e9] transition-colors">
            New Appointment
        </a>
        <a href="../handlers/handle_logout.php" class="block px-4 py-2 rounded-md bg-red-600 text-center font-semibold hover:bg-red-700 transition-colors">
            Logout
        </a>
    </div>
</aside>


