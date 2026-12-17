
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: ../login.php");
    exit();
}

include '../config/db_conn.php';

// DASHBOARD STATISTICS
$locations_count = $conn->query(
    "SELECT COUNT(*) AS total FROM locations"
)->fetch_assoc()['total'];

$teams_count = $conn->query(
    "SELECT COUNT(*) AS total FROM teams"
)->fetch_assoc()['total'];

$schedules_count = $conn->query(
    "SELECT COUNT(*) AS total FROM schedules"
)->fetch_assoc()['total'];

$pending_count = $conn->query(
    "SELECT COUNT(*) AS total FROM schedules WHERE status = 'Pending'"
)->fetch_assoc()['total'];

$progress_count = $conn->query(
    "SELECT COUNT(*) AS total FROM schedules WHERE status = 'In Progress'"
)->fetch_assoc()['total'];

$completed_count = $conn->query(
    "SELECT COUNT(*) AS total FROM schedules WHERE status = 'Completed'"
)->fetch_assoc()['total'];

$records_count = $conn->query(
    "SELECT COUNT(*) AS total FROM collection_records"
)->fetch_assoc()['total'];

// COMPLETION RATE
if ($schedules_count > 0) {
    $completion_rate = round(
        ($completed_count / $schedules_count) * 100
    );
} else {
    $completion_rate = 0;
}

// WEEKLY COLLECTION DATA
$weekly_result = $conn->query(
    "SELECT DATE(actual_date) AS collection_day,
            COUNT(*) AS total
     FROM collection_records
     WHERE DATE(actual_date) BETWEEN DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                                 AND CURDATE()
     GROUP BY DATE(actual_date)
     ORDER BY collection_day ASC"
);

$weekly_data = [];

if ($weekly_result) {
    while ($row = $weekly_result->fetch_assoc()) {
        $weekly_data[$row['collection_day']] = (int)$row['total'];
    }
} else {
    error_log('Weekly chart query failed: ' . $conn->error);
}

$weekly_labels = [];
$weekly_counts = [];

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));

    $weekly_labels[] = date('D', strtotime($date));
    $weekly_counts[] = $weekly_data[$date] ?? 0;
}

// OVERDUE COLLECTIONS
$overdue_query = $conn->query(
    "SELECT schedules.*,
            locations.location_name,
            teams.team_name
     FROM schedules
     INNER JOIN locations
        ON schedules.location_id = locations.location_id
     INNER JOIN teams
        ON schedules.team_id = teams.team_id
     WHERE schedules.status != 'Completed'
       AND CONCAT(schedules.scheduled_date, ' ', schedules.scheduled_time) < NOW()
     ORDER BY schedules.scheduled_date ASC,
              schedules.scheduled_time ASC"
);

$overdue_count = $overdue_query->num_rows;

// NEXT COLLECTION
$next_collection = $conn->query(
    "SELECT schedules.*,
            locations.location_name,
            locations.area,
            teams.team_name,
            teams.contact_person
     FROM schedules
     INNER JOIN locations
        ON schedules.location_id = locations.location_id
     INNER JOIN teams
        ON schedules.team_id = teams.team_id
     WHERE schedules.status != 'Completed'
       AND CONCAT(schedules.scheduled_date, ' ', schedules.scheduled_time) >= NOW()
     ORDER BY schedules.scheduled_date ASC,
              schedules.scheduled_time ASC
     LIMIT 1"
);

$next = $next_collection->fetch_assoc();

// UPCOMING SCHEDULES
$upcoming = $conn->query(
    "SELECT schedules.*,
            locations.location_name,
            teams.team_name
     FROM schedules
     INNER JOIN locations
        ON schedules.location_id = locations.location_id
     INNER JOIN teams
        ON schedules.team_id = teams.team_id
     WHERE schedules.status != 'Completed'
       AND schedules.scheduled_date >= CURDATE()
     ORDER BY schedules.scheduled_date ASC,
              schedules.scheduled_time ASC
     LIMIT 5"
);

// RECENT COLLECTION RECORDS
$recent_records = $conn->query(
    "SELECT collection_records.*,
            locations.location_name,
            teams.team_name
     FROM collection_records
     INNER JOIN schedules
        ON collection_records.schedule_id = schedules.schedule_id
     INNER JOIN locations
        ON schedules.location_id = locations.location_id
     INNER JOIN teams
        ON schedules.team_id = teams.team_id
     ORDER BY collection_records.recorded_at DESC
     LIMIT 5"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard - WCMS</title>

    <link rel="stylesheet" href="/waste_management/assets/css/style.css?v=6">

    <!-- CHART.JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="dashboard-body">

<div class="dashboard-container">

    <?php include '../includes/sidebar.php'; ?>

    <main class="dashboard-main">

        <?php include '../includes/header.php'; ?>

        <!-- WELCOME SECTION -->
        <section class="welcome-section">

            <h2>
                Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!
            </h2>

            <p>
                Welcome to the Waste Collection and Management System.
                Monitor collection activities and manage operations from here.
            </p>

        </section>

        <!-- STATISTICS -->
        <div class="stats-grid">

            <div class="stat-card">
                <h3>Total Locations</h3>
                <p><?php echo $locations_count; ?></p>
            </div>

            <div class="stat-card">
                <h3>Collection Teams</h3>
                <p><?php echo $teams_count; ?></p>
            </div>

            <div class="stat-card">
                <h3>Total Schedules</h3>
                <p><?php echo $schedules_count; ?></p>
            </div>

            <div class="stat-card">
                <h3>Pending Schedules</h3>
                <p><?php echo $pending_count; ?></p>
            </div>

            <div class="stat-card">
                <h3>In Progress</h3>
                <p><?php echo $progress_count; ?></p>
            </div>

            <div class="stat-card">
                <h3>Completed Schedules</h3>
                <p><?php echo $completed_count; ?></p>
            </div>

            <div class="stat-card">
                <h3>Collection Records</h3>
                <p><?php echo $records_count; ?></p>
            </div>

        </div>

        <!-- OVERDUE COLLECTION ALERTS -->
        <section class="overdue-section">

            <h2>Collection Alerts</h2>

            <?php if ($overdue_count > 0): ?>

                <div class="overdue-warning">

                    <h3>
                        ⚠️ <?php echo $overdue_count; ?>
                        Overdue Collection(s)!
                    </h3>

                    <p>
                        The following collections have passed their scheduled
                        date and time but are not yet completed.
                    </p>

                </div>

                <div class="table-container">

                    <table>

                        <thead>
                            <tr>
                                <th>Location</th>
                                <th>Collection Team</th>
                                <th>Scheduled Date</th>
                                <th>Scheduled Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php while ($overdue = $overdue_query->fetch_assoc()): ?>

                                <tr>
                                    <td><?php echo htmlspecialchars($overdue['location_name']); ?></td>
                                    <td><?php echo htmlspecialchars($overdue['team_name']); ?></td>
                                    <td><?php echo htmlspecialchars($overdue['scheduled_date']); ?></td>
                                    <td><?php echo htmlspecialchars($overdue['scheduled_time']); ?></td>
                                    <td><?php echo htmlspecialchars($overdue['status']); ?></td>
                                </tr>

                            <?php endwhile; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="no-overdue">
                    <p>✅ Great! There are no overdue collections.</p>
                </div>

            <?php endif; ?>

        </section>

        <!-- NEXT COLLECTION -->
        <section class="next-collection-section">

            <h2>Next Scheduled Collection</h2>

            <?php if ($next): ?>

                <div class="next-collection-card">

                    <div class="next-collection-info">

                        <h3>
                            <?php echo htmlspecialchars($next['location_name']); ?>
                        </h3>

                        <p>
                            <strong>Area:</strong>
                            <?php echo htmlspecialchars($next['area']); ?>
                        </p>

                        <p>
                            <strong>Collection Team:</strong>
                            <?php echo htmlspecialchars($next['team_name']); ?>
                        </p>

                        <p>
                            <strong>Contact Person:</strong>
                            <?php echo htmlspecialchars($next['contact_person'] ?? 'Not assigned'); ?>
                        </p>

                        <p>
                            <strong>Date:</strong>
                            <?php echo htmlspecialchars($next['scheduled_date']); ?>
                        </p>

                        <p>
                            <strong>Time:</strong>
                            <?php echo htmlspecialchars($next['scheduled_time']); ?>
                        </p>

                    </div>

                    <div class="next-collection-status">
                        <span><?php echo htmlspecialchars($next['status']); ?></span>
                    </div>

                </div>

            <?php else: ?>

                <p class="no-next-collection">
                    No upcoming collections scheduled.
                </p>

            <?php endif; ?>

        </section>

        <!-- COLLECTION COMPLETION RATE -->
        <section class="completion-section">

            <div class="completion-heading">

                <h2>Collection Completion Rate</h2>

                <span>
                    <?php echo $completion_rate; ?>%
                </span>

            </div>

            <p>
                Percentage of collection schedules successfully completed.
            </p>

            <div class="progress-track">

                <div class="progress-fill"
                     style="width: <?php echo $completion_rate; ?>%;">
                </div>

            </div>

            <div class="completion-details">

                <span>
                    <?php echo $completed_count; ?> Completed
                </span>

                <span>
                    <?php echo $schedules_count; ?> Total Schedules
                </span>

            </div>

        </section>

        <!-- ANALYTICS AND GRAPHS -->
        <section class="charts-section">

            <div class="chart-card">

                <h2>Collection Status</h2>

                <p class="chart-description">
                    Overview of all collection schedules.
                </p>

                <div class="chart-container">
                    <canvas id="statusChart"></canvas>
                </div>

            </div>

            <div class="chart-card">

                <h2>Weekly Collection Activity</h2>

                <p class="chart-description">
                    Actual collections recorded during the last 7 days.
                </p>

                <div class="chart-container">
                    <canvas id="weeklyChart"></canvas>
                </div>

            </div>

        </section>

        <!-- UPCOMING SCHEDULES -->
        <section class="dashboard-section">

            <h2>Upcoming Collection Schedules</h2>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Location</th>
                            <th>Collection Team</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($upcoming && $upcoming->num_rows > 0): ?>

                            <?php while ($schedule = $upcoming->fetch_assoc()): ?>

                                <tr>
                                    <td><?php echo htmlspecialchars($schedule['location_name']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['team_name']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['scheduled_date']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['scheduled_time']); ?></td>
                                    <td><?php echo htmlspecialchars($schedule['status']); ?></td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5">No upcoming collection schedules.</td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <!-- RECENT COLLECTION RECORDS -->
        <section class="dashboard-section">

            <h2>Recent Collection Records</h2>

            <div class="table-container">

                <table>

                    <thead>
                        <tr>
                            <th>Location</th>
                            <th>Collection Team</th>
                            <th>Actual Date</th>
                            <th>Actual Time</th>
                            <th>Notes</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($recent_records && $recent_records->num_rows > 0): ?>

                            <?php while ($record = $recent_records->fetch_assoc()): ?>

                                <tr>
                                    <td><?php echo htmlspecialchars($record['location_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['team_name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['actual_date']); ?></td>
                                    <td><?php echo htmlspecialchars($record['actual_time']); ?></td>
                                    <td><?php echo htmlspecialchars($record['notes'] ?? ''); ?></td>
                                </tr>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="5">No collection records available yet.</td>
                            </tr>

                        <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<!-- CHART CONFIGURATION -->
<script>

document.addEventListener('DOMContentLoaded', function () {

    // COLLECTION STATUS DOUGHNUT CHART
    const statusCanvas = document.getElementById('statusChart');

    if (statusCanvas && typeof Chart !== 'undefined') {

        new Chart(statusCanvas, {

            type: 'doughnut',

            data: {

                labels: ['Pending', 'In Progress', 'Completed'],

                datasets: [{

                    data: [
                        <?php echo (int)$pending_count; ?>,
                        <?php echo (int)$progress_count; ?>,
                        <?php echo (int)$completed_count; ?>
                    ],

                    backgroundColor: [
                        '#f0ad4e',
                        '#3498db',
                        '#198754'
                    ],

                    borderWidth: 0,
                    hoverOffset: 8

                }]

            },

            options: {

                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                },

                cutout: '65%'

            }

        });

    }

    // WEEKLY COLLECTION BAR CHART
    const weeklyCanvas = document.getElementById('weeklyChart');

    if (!weeklyCanvas) {
        console.error('Weekly chart canvas was not found.');
        return;
    }

    if (typeof Chart === 'undefined') {
        console.error('Chart.js did not load.');
        return;
    }

    const weeklyLabels = <?php echo json_encode($weekly_labels, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;

    const weeklyCounts = <?php echo json_encode($weekly_counts, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;

    console.log('Weekly chart labels:', weeklyLabels);
    console.log('Weekly chart values:', weeklyCounts);

    new Chart(weeklyCanvas, {

        type: 'bar',

        data: {

            labels: weeklyLabels,

            datasets: [{

                label: 'Collections',

                data: weeklyCounts,

                backgroundColor: '#198754',
                borderColor: '#146c43',
                borderWidth: 1,
                borderRadius: 7,
                maxBarThickness: 45

            }]

        },

        options: {

            responsive: true,
            maintainAspectRatio: false,

            plugins: {

                legend: {
                    display: false
                },

                tooltip: {
                    enabled: true
                }

            },

            scales: {

                x: {
                    title: {
                        display: true,
                        text: 'Day'
                    }
                },

                y: {

                    beginAtZero: true,

                    ticks: {
                        precision: 0,
                        stepSize: 1
                    },

                    title: {
                        display: true,
                        text: 'Number of collections'
                    }

                }

            }

        }

    });

});

</script>

</body>
</html>
