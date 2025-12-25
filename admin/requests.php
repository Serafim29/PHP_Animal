<?php
session_start();

require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Request.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit;
}

$pdo  = (new Database())->getPDO();
$requestModel = new Request();
$user = User::getUserById($_SESSION['user_id'], $pdo);

if (!$user || !User::isAdmin($user)) {
    header('Location: ../public/profile.php');
    exit;
}

$appointments = $requestModel->getAllRequests();

$page_title = 'Requests';

include __DIR__ . '/includes/header.php';
?>

    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold">Requests</h1>
            <p class="text-white/60">Latest appointment submissions</p>
        </div>
        <div class="bg-[#111827] border border-white/10 rounded-lg px-4 py-3">
            <p class="text-white/60 text-sm">Total requests</p>
            <p class="text-2xl font-semibold"><?= count($appointments) ?></p>
        </div>
    </div>

    <section class="space-y-4">
        <div class="bg-[#111827] border border-white/10 rounded-lg overflow-hidden">
            <?php if (empty($appointments)): ?>
                <p class="p-6 text-white/60">No appointment requests yet.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-white/10">
                        <thead class="bg-white/5">
                            <tr>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Pet</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Owner</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Date</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Species</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Problem</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            <?php foreach ($appointments as $appointment): ?>
                                <tr class="hover:bg-white/5">
                                    <td class="px-6 py-3">
                                        <p class="font-semibold">
                                            <?= htmlspecialchars($appointment['pet_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                        <p class="text-xs text-white/50">
                                            #<?= htmlspecialchars($appointment['id'], ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                    </td>
                                    <td class="px-6 py-3">
                                        <p>
                                            <?= htmlspecialchars($appointment['owner_name'], ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                        <p class="text-xs text-white/50">
                                            <?= htmlspecialchars($appointment['owner_email'], ENT_QUOTES, 'UTF-8') ?>
                                        </p>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars(date('Y-m-d', strtotime($appointment['appointment_date'])), ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars(ucfirst($appointment['pet_species']), ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="px-6 py-3 text-white/80 max-w-xs">
                                        <?= htmlspecialchars(mb_strimwidth($appointment['problem_description'], 0, 80, '...'), ENT_QUOTES, 'UTF-8') ?>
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



