<?php
require 'src/function.php';
require 'src/cek.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Add New Project - Warehouse CMS</title>
    <!-- Menggunakan CDN Tailwind CSS & Font Awesome untuk konsistensi UI -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://use.fontawesome.com/releases/v6.3.0/js/all.js" crossorigin="anonymous"></script>
    <!-- Font Google Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }
    </style>
</head>
<body class="h-screen w-screen overflow-hidden">
    <div class="flex h-full">
        <!-- Sidebar -->
        <div class="w-64 flex-shrink-0">
            <?php require 'templates/sidebar.php'; ?>
        </div>

        <!-- Konten Utama -->
        <main class="flex-1 overflow-y-auto">
            <div class="container mx-auto px-4 md:px-6 py-8">
                <!-- Header Halaman -->
                <div class="mb-8">
                    <a href="projects.php" class="text-sm text-blue-600 hover:underline mb-2 inline-block"><i class="fas fa-arrow-left mr-2"></i>Back to Project List</a>
                    <h1 class="text-3xl font-bold text-gray-800">Add New Construction Project</h1>
                    <p class="text-gray-500">Fill in the details below to create a new project.</p>
                </div>

                <!-- Form Card -->
                <div class="bg-white p-8 rounded-2xl shadow-md max-w-4xl mx-auto">
                    <form method="POST" action="handlers/project_handler.php" enctype="multipart/form-data" class="space-y-6">
                        
                        <div>
                            <label for="name" class="block text-sm font-medium text-gray-700 mb-1">Project Name*</label>
                            <input type="text" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" id="name" name="name" required placeholder="e.g., Pembangunan Gudang Utama">
                        </div>
                        
                        <div>
                            <label for="location" class="block text-sm font-medium text-gray-700 mb-1">Location</label>
                            <input type="text" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" id="location" name="location" placeholder="e.g., Denpasar, Bali">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="work_plan_file" class="block text-sm font-medium text-gray-700 mb-1">Work Plan Document (Gambar Kerja)</label>
                                <input class="block w-full text-sm text-gray-500 mt-1
                                              file:mr-4 file:py-2 file:px-4
                                              file:rounded-full file:border-0
                                              file:text-sm file:font-semibold
                                              file:bg-blue-50 file:text-blue-700
                                              hover:file:bg-blue-100" type="file" id="work_plan_file" name="work_plan_file">
                            </div>
                            <div>
                                <label for="spec_file" class="block text-sm font-medium text-gray-700 mb-1">Technical Specification Document</label>
                                <input class="block w-full text-sm text-gray-500 mt-1
                                              file:mr-4 file:py-2 file:px-4
                                              file:rounded-full file:border-0
                                              file:text-sm file:font-semibold
                                              file:bg-blue-50 file:text-blue-700
                                              hover:file:bg-blue-100" type="file" id="spec_file" name="spec_file">
                            </div>
                        </div>

                        <div>
                            <label for="start_date" class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
                            <input type="date" class="block w-full mt-1 border-gray-300 rounded-md shadow-sm focus:border-blue-500 focus:ring-blue-500" id="start_date" name="start_date" value="<?= date('Y-m-d'); ?>">
                        </div>
                        
                        <!-- Tombol Aksi -->
                        <div class="flex justify-end space-x-3 pt-4">
                            <a href="projects.php" class="px-6 py-2 border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50">Cancel</a>
                            <button type="submit" name="add_new_project" class="px-6 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700">Save Project</button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
