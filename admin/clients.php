<?php
session_start();

require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Client.php';
require_once __DIR__ . '/../models/Animal.php';
require_once __DIR__ . '/../models/Request.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit;
}

$pdo  = (new Database())->getPDO();
$user = User::getUserById($_SESSION['user_id'], $pdo);

if (!$user || !User::isAdmin($user)) {
    header('Location: ../public/profile.php');
    exit;
}

$clientsStmt = $pdo->query("
    SELECT c.id,
        c.name AS owner_name,
        c.email AS owner_email,
        COUNT(DISTINCT r.id) AS requests_count,
        COUNT(DISTINCT a.id) AS animals_count,
        MAX(r.appointment_date) AS last_visit
    FROM clients c
    LEFT JOIN animals a ON c.id = a.client_id
    LEFT JOIN requests r ON c.id = r.client_id
    GROUP BY c.id, c.name, c.email
    ORDER BY c.name ASC
");
$clients = $clientsStmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Clients';

include __DIR__ . '/includes/header.php';
?>

    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold">Clients</h1>
            <p class="text-white/60">Owners grouped by email</p>
        </div>
    </div>

    <section class="space-y-4">
        <div class="bg-[#111827] border border-white/10 rounded-lg overflow-hidden">
            <?php if (empty($clients)): ?>
                <p class="p-6 text-white/60">No clients recorded yet.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-white/10">
                        <thead class="bg-white/5">
                            <tr>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Owner</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Email</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Animals</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Requests</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Last Visit</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            <?php foreach ($clients as $client): ?>
                                <tr class="hover:bg-white/5">
                                    <td class="px-6 py-3">
                                        <?= htmlspecialchars($client['owner_name'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars($client['owner_email'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars($client['animals_count'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars($client['requests_count'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars(date('Y-m-d', strtotime($client['last_visit'])), ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>



