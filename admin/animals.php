<?php
session_start();

require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Animal.php';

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

$animalModel = new Animal();
$animals = $animalModel->getAllAnimals();

$page_title = 'Animals';

include __DIR__ . '/includes/header.php';
?>

    <div class="flex justify-between items-center mb-6">
        <div>
            <h1 class="text-3xl font-bold">Animals</h1>
            <p class="text-white/60">All pets seen in appointment requests</p>
        </div>
    </div>

    <section class="space-y-4">
        <div class="bg-[#111827] border border-white/10 rounded-lg overflow-hidden">
            <?php if (empty($animals)): ?>
                <p class="p-6 text-white/60">No animals recorded yet.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-white/10">
                        <thead class="bg-white/5">
                            <tr>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Pet</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Species</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Breed</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Age</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Weight (kg)</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Owner</th>
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Registered</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            <?php foreach ($animals as $animal): ?>
                                <tr class="hover:bg-white/5">
                                    <td class="px-6 py-3">
                                        <?= htmlspecialchars($animal['name'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars(ucfirst($animal['species']), ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars($animal['breed'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars($animal['age'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars($animal['weight'], ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars($animal['owner_name'], ENT_QUOTES, 'UTF-8') ?><br>
                                        <span class="text-xs text-white/50">
                                            <?= htmlspecialchars($animal['owner_email'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars(date('Y-m-d', strtotime($animal['created_at'])), ENT_QUOTES, 'UTF-8') ?>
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



