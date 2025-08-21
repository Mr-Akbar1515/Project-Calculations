<?php
require 'src/function.php';
require 'src/cek.php';

// [PENYEMPURNAAN] Query diubah menggunakan LEFT JOIN untuk efisiensi dan keamanan
// Menghitung progres berbobot dan total biaya dalam satu query yang lebih optimal.
$query_projects = mysqli_query($conn, "
    SELECT 
        p.*,
        COALESCE(q.overall_progress, 0) as overall_progress,
        COALESCE(s.total_spent, 0) as total_spent
    FROM 
        projects p
    LEFT JOIN (
        SELECT
            project_id,
            SUM(progress_percentage * budget_allocated) / NULLIF(SUM(budget_allocated), 0) as overall_progress
        FROM
            work_items
        GROUP BY
            project_id
    ) q ON p.id = q.project_id
    LEFT JOIN (
        SELECT 
            project_id, 
            SUM(total_amount) as total_spent 
        FROM 
            purchase_orders 
        WHERE 
            status != 'Cancelled' 
        GROUP BY 
            project_id
    ) s ON p.id = s.project_id
    ORDER BY 
        p.start_date DESC
");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Project List - Warehouse CMS</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style> body { font-family: 'Inter', sans-serif; background-color: #f8fafc; } </style>
</head>
<body class="h-screen w-screen overflow-hidden">
    <div class="flex h-full">
        <div class="w-64 flex-shrink-0"><?php require 'templates/sidebar.php'; ?></div>
        <main class="flex-1 overflow-y-auto">
            <div class="container mx-auto px-4 md:px-6 py-8">
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">Construction Projects</h1>
                        <p class="text-gray-500">Manage all of your company's construction projects.</p>
                    </div>
                    <a href="project_create.php" class="mt-4 md:mt-0 inline-flex items-center justify-center px-5 py-3 border border-transparent text-base font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700">
                        <i class="fas fa-plus mr-2"></i>Add New Project
                    </a>
                </div>

                <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-500">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3">Project Name</th>
                                    <th scope="col" class="px-6 py-3">Status</th>
                                    <th scope="col" class="px-6 py-3 text-right">Budget</th>
                                    <th scope="col" class="px-6 py-3 text-right">Spent</th>
                                    <th scope="col" class="px-6 py-3">Progress</th>
                                    <th scope="col" class="px-6 py-3 text-center">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if(mysqli_num_rows($query_projects) > 0): ?>
                                    <?php while($project = mysqli_fetch_assoc($query_projects)): 
                                        $progress = round($project['overall_progress']);
                                        $status_badge_color = 'bg-gray-100 text-gray-800';
                                        switch ($project['status']) {
                                            case 'Ongoing': $status_badge_color = 'bg-blue-100 text-blue-800'; break;
                                            case 'Completed': $status_badge_color = 'bg-green-100 text-green-800'; break;
                                            case 'On Hold': $status_badge_color = 'bg-yellow-100 text-yellow-800'; break;
                                            case 'Cancelled': $status_badge_color = 'bg-red-100 text-red-800'; break;
                                        }
                                    ?>
                                    <tr class="bg-white border-b hover:bg-gray-50">
                                        <th scope="row" class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap">
                                            <?= htmlspecialchars($project['name']); ?>
                                            <p class="font-normal text-gray-500"><?= htmlspecialchars($project['location']); ?></p>
                                        </th>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 font-semibold leading-tight rounded-full text-xs <?= $status_badge_color ?>"><?= htmlspecialchars($project['status']); ?></span>
                                        </td>
                                        <td class="px-6 py-4 text-right font-medium text-gray-700"><?= formatrupiah($project['total_budget']); ?></td>
                                        <td class="px-6 py-4 text-right font-medium text-gray-700"><?= formatrupiah($project['total_spent']); ?></td>
                                        <td class="px-6 py-4 w-48">
                                            <div class="flex items-center">
                                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                                    <div class="bg-blue-600 h-2.5 rounded-full" style="width: <?= $progress ?>%"></div>
                                                </div>
                                                <span class="ml-3 font-semibold text-gray-700"><?= $progress ?>%</span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <a href="project_detail.php?id=<?= $project['id']; ?>" class="font-medium text-blue-600 hover:underline">View Details</a>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center py-10">
                                            <div class="text-center p-5">
                                                <h4 class="text-xl font-bold text-gray-700">No projects found.</h4>
                                                <p class="text-gray-500">Get started by adding a new construction project.</p>
                                                <a href="project_create.php" class="mt-4 inline-block px-4 py-2 text-sm font-medium text-white bg-blue-600 rounded-lg hover:bg-blue-700">Add First Project</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
