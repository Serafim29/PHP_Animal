<?php
session_start();

require_once __DIR__ . '/../database/db.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/appointment.model.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: ../public/login.php');
    exit;
}

$pdo = (new Database())->getPDO();
$appointmentsModel = new AppointmentModel();

$user = User::getUserById($_SESSION['user_id'], $pdo);

if (!$user || !User::isAdmin($user)) {
    header('Location: ../public/profile.php');
    exit;
}

$appointments = $appointmentsModel->getAppointments();

$clientsStmt = $pdo->query("
    SELECT owner_name, owner_email,
        COUNT(*) AS requests_count,
        COUNT(DISTINCT pet_name) AS animals_count,
        MAX(appointment_date) AS last_visit
    FROM appointments
    GROUP BY owner_name, owner_email
    ORDER BY owner_name ASC
");
$clients = $clientsStmt->fetchAll(PDO::FETCH_ASSOC);

$animalsStmt = $pdo->query("
    SELECT pet_name, pet_species, pet_breed, pet_age, pet_weight, owner_name, owner_email, appointment_date
    FROM appointments
    ORDER BY appointment_date DESC
");
$animals = $animalsStmt->fetchAll(PDO::FETCH_ASSOC);

$page_title = 'Clinic Dashboard';

include __DIR__ . '/includes/header.php';
?>

    <div class="flex justify-between items-center">
        <div>
            <h1 class="text-3xl font-bold">Clinic Dashboard</h1>
            <p class="text-white/60">Overview of clients, animals, and appointment requests.</p>
        </div>
        <div class="bg-[#111827] border border-white/10 rounded-lg px-4 py-3">
            <p class="text-white/60 text-sm">Total requests</p>
            <p class="text-2xl font-semibold"><?= count($appointments) ?></p>
        </div>
    </div>

    <section id="clients" class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-semibold">Clients</h2>
            <p class="text-white/60 text-sm">Owners grouped by email</p>
        </div>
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
                                    <td class="px-6 py-3"><?= htmlspecialchars($client['owner_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-6 py-3 text-white/80"><?= htmlspecialchars($client['owner_email'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-6 py-3 text-white/80"><?= htmlspecialchars($client['animals_count'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-6 py-3 text-white/80"><?= htmlspecialchars($client['requests_count'], ENT_QUOTES, 'UTF-8') ?></td>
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

    <section id="animals" class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-semibold">Animals</h2>
            <p class="text-white/60 text-sm">All pets seen in requests</p>
        </div>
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
                                <th class="px-6 py-3 text-left text-sm font-semibold text-white">Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-white/10">
                            <?php foreach ($animals as $animal): ?>
                                <tr class="hover:bg-white/5">
                                    <td class="px-6 py-3"><?= htmlspecialchars($animal['pet_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-6 py-3 text-white/80"><?= htmlspecialchars(ucfirst($animal['pet_species']), ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-6 py-3 text-white/80"><?= htmlspecialchars($animal['pet_breed'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-6 py-3 text-white/80"><?= htmlspecialchars($animal['pet_age'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-6 py-3 text-white/80"><?= htmlspecialchars($animal['pet_weight'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars($animal['owner_name'], ENT_QUOTES, 'UTF-8') ?><br>
                                        <span class="text-xs text-white/50"><?= htmlspecialchars($animal['owner_email'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </td>
                                    <td class="px-6 py-3 text-white/80">
                                        <?= htmlspecialchars(date('Y-m-d', strtotime($animal['appointment_date'])), ENT_QUOTES, 'UTF-8') ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section id="requests" class="space-y-4">
        <div class="flex items-center justify-between">
            <h2 class="text-2xl font-semibold">Requests</h2>
            <p class="text-white/60 text-sm">Latest appointment submissions</p>
        </div>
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
                                        <p class="font-semibold"><?= htmlspecialchars($appointment['pet_name'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="text-xs text-white/50">#<?= htmlspecialchars($appointment['id'], ENT_QUOTES, 'UTF-8') ?></p>
                                    </td>
                                    <td class="px-6 py-3">
                                        <p><?= htmlspecialchars($appointment['owner_name'], ENT_QUOTES, 'UTF-8') ?></p>
                                        <p class="text-xs text-white/50"><?= htmlspecialchars($appointment['owner_email'], ENT_QUOTES, 'UTF-8') ?></p>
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


