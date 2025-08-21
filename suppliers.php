<?php
require 'src/function.php';
require 'src/cek.php';

// Ambil semua data supplier untuk ditampilkan di tabel utama
$all_suppliers_query = mysqli_query($conn, "SELECT * FROM suppliers ORDER BY nama_supplier ASC");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Supplier Management - Warehouse CMS</title>
    <!-- Menggunakan CDN Tailwind CSS & Font Awesome -->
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
                <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8">
                    <div>
                        <h1 class="text-3xl font-bold text-gray-800">Supplier Management</h1>
                        <p class="text-gray-500">Manage all company suppliers and view their details.</p>
                    </div>
                    <button id="addSupplierBtn" class="mt-4 md:mt-0 inline-flex items-center justify-center px-5 py-3 border border-transparent text-base font-medium rounded-lg text-white bg-blue-600 hover:bg-blue-700 transition-transform transform hover:scale-105">
                        <i class="fas fa-plus mr-2"></i>
                        Add New Supplier
                    </button>
                </div>

                <!-- Notifikasi -->
                <?php if (isset($_SESSION['message'])) : ?>
                    <div id="notification" class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6 rounded-lg relative" role="alert">
                        <p><?= htmlspecialchars($_SESSION['message']); ?></p>
                        <button onclick="document.getElementById('notification').style.display='none'" class="absolute top-0 bottom-0 right-0 px-4 py-3">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <?php unset($_SESSION['message']); ?>
                <?php endif; ?>

                <!-- Daftar Supplier -->
                <div class="bg-white rounded-2xl shadow-md overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm text-left text-gray-500">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50">
                                <tr>
                                    <th scope="col" class="px-6 py-3">Supplier Name</th>
                                    <th scope="col" class="px-6 py-3">Contact</th>
                                    <th scope="col" class="px-6 py-3">NPWP</th>
                                    <th scope="col" class="px-6 py-3">Bank Account</th>
                                    <th scope="col" class="px-6 py-3 text-center">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($supplier = mysqli_fetch_assoc($all_suppliers_query)): ?>
                                <tr class="bg-white border-b hover:bg-gray-50">
                                    <th scope="row" class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap">
                                        <?= htmlspecialchars($supplier['nama_supplier']); ?>
                                    </th>
                                    <td class="px-6 py-4">
                                        <?= htmlspecialchars($supplier['kontak_person']); ?><br>
                                        <small class="text-gray-400"><?= htmlspecialchars($supplier['telepon']); ?></small>
                                    </td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($supplier['npwp'] ?: '-'); ?></td>
                                    <td class="px-6 py-4"><?= htmlspecialchars($supplier['rekening'] ?: '-'); ?></td>
                                    <td class="px-6 py-4 text-center space-x-2">
                                        <button class="edit-btn text-yellow-500 hover:text-yellow-700" title="Edit"
                                            data-supplier='<?= htmlspecialchars(json_encode($supplier), ENT_QUOTES, 'UTF-8'); ?>'>
                                            <i class="fas fa-edit fa-lg"></i>
                                        </button>
                                        <button class="delete-btn text-red-500 hover:text-red-700" title="Delete"
                                            data-id="<?= $supplier['id_supplier']; ?>"
                                            data-name="<?= htmlspecialchars($supplier['nama_supplier']); ?>">
                                            <i class="fas fa-trash fa-lg"></i>
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Add/Edit Supplier Modal -->
    <div id="supplierModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-2xl shadow-lg rounded-md bg-white">
            <form method="post" action="handlers/supplier_handler.php">
                <input type="hidden" name="id_supplier" id="edit-id_supplier">
                <div class="flex justify-between items-center border-b pb-3 mb-6">
                    <h3 class="text-xl font-semibold text-gray-800" id="modalTitle">Add New Supplier</h3>
                    <button type="button" class="close-modal-btn text-gray-400 hover:text-gray-600">
                        <i class="fas fa-times fa-lg"></i>
                    </button>
                </div>
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Supplier Name*</label>
                        <input type="text" name="nama_supplier" id="edit-nama_supplier" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div><label class="block text-sm font-medium text-gray-700">Contact Person</label><input type="text" name="kontak_person" id="edit-kontak_person" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"></div>
                        <div><label class="block text-sm font-medium text-gray-700">Phone</label><input type="text" name="telepon" id="edit-telepon" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"></div>
                    </div>
                    <div><label class="block text-sm font-medium text-gray-700">Email</label><input type="email" name="email" id="edit-email" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm"></div>
                    <div><label class="block text-sm font-medium text-gray-700">Address</label><textarea name="alamat" id="edit-alamat" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" rows="2"></textarea></div>
                    <hr>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div><label class="block text-sm font-medium text-gray-700">NPWP</label><input type="text" name="npwp" id="edit-npwp" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" placeholder="e.g., 12.345.678.9-012.345"></div>
                        <div><label class="block text-sm font-medium text-gray-700">Bank Account</label><input type="text" name="rekening" id="edit-rekening" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" placeholder="e.g., BCA 1234567890 a/n ..."></div>
                    </div>
                </div>
                <div class="flex justify-end space-x-2 mt-8">
                    <button type="button" class="close-modal-btn px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300">Cancel</button>
                    <button type="submit" id="modalSubmitBtn" name="addnewsupplier" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Save Supplier</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Delete Supplier Modal -->
    <div id="deleteSupplierModal" class="fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full hidden z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white">
            <form method="post" action="handlers/supplier_handler.php">
                <input type="hidden" name="id_supplier" id="delete-id_supplier">
                <div class="mt-3 text-center">
                    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-red-100">
                        <i class="fas fa-exclamation-triangle text-red-600 fa-lg"></i>
                    </div>
                    <h3 class="text-lg leading-6 font-medium text-gray-900 mt-4">Delete Supplier</h3>
                    <div class="mt-2 px-7 py-3">
                        <p class="text-sm text-gray-500">Are you sure you want to delete this supplier: <strong id="delete-nama_supplier" class="font-bold"></strong>? This action cannot be undone.</p>
                    </div>
                    <div class="items-center px-4 py-3 mt-4 flex justify-center space-x-2">
                        <button type="button" class="close-delete-modal-btn px-4 py-2 bg-gray-200 text-gray-800 rounded-md hover:bg-gray-300 w-24">Cancel</button>
                        <button type="submit" name="deletesupplier" class="px-4 py-2 bg-red-600 text-white rounded-md hover:bg-red-700 w-24">Delete</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const supplierModal = document.getElementById('supplierModal');
            const deleteModal = document.getElementById('deleteSupplierModal');
            const addSupplierBtn = document.getElementById('addSupplierBtn');
            const modalTitle = document.getElementById('modalTitle');
            const modalSubmitBtn = document.getElementById('modalSubmitBtn');
            const supplierForm = supplierModal.querySelector('form');

            // Fungsi untuk membuka modal
            const openModal = (modal) => modal.classList.remove('hidden');
            const closeModal = (modal) => modal.classList.add('hidden');

            // Event listener untuk tombol "Add New Supplier"
            addSupplierBtn.addEventListener('click', () => {
                supplierForm.reset(); // Bersihkan form
                document.getElementById('edit-id_supplier').value = '';
                modalTitle.textContent = 'Add New Supplier';
                modalSubmitBtn.textContent = 'Save Supplier';
                modalSubmitBtn.name = 'addnewsupplier';
                openModal(supplierModal);
            });

            // Event listener untuk tombol Edit
            document.querySelectorAll('.edit-btn').forEach(button => {
                button.addEventListener('click', function() {
                    const supplier = JSON.parse(this.dataset.supplier);
                    supplierForm.reset();
                    
                    // Isi form dengan data supplier
                    document.getElementById('edit-id_supplier').value = supplier.id_supplier;
                    document.getElementById('edit-nama_supplier').value = supplier.nama_supplier;
                    document.getElementById('edit-kontak_person').value = supplier.kontak_person;
                    document.getElementById('edit-telepon').value = supplier.telepon;
                    document.getElementById('edit-email').value = supplier.email;
                    document.getElementById('edit-alamat').value = supplier.alamat;
                    document.getElementById('edit-npwp').value = supplier.npwp;
                    document.getElementById('edit-rekening').value = supplier.rekening;

                    // Ubah konteks modal untuk edit
                    modalTitle.textContent = 'Edit Supplier';
                    modalSubmitBtn.textContent = 'Save Changes';
                    modalSubmitBtn.name = 'editsupplier';
                    openModal(supplierModal);
                });
            });

            // Event listener untuk tombol Delete
            document.querySelectorAll('.delete-btn').forEach(button => {
                button.addEventListener('click', function() {
                    document.getElementById('delete-id_supplier').value = this.dataset.id;
                    document.getElementById('delete-nama_supplier').textContent = this.dataset.name;
                    openModal(deleteModal);
                });
            });

            // Event listener untuk tombol close di semua modal
            document.querySelectorAll('.close-modal-btn').forEach(btn => {
                btn.addEventListener('click', () => closeModal(supplierModal));
            });
            document.querySelectorAll('.close-delete-modal-btn').forEach(btn => {
                btn.addEventListener('click', () => closeModal(deleteModal));
            });
        });
    </script>
</body>
</html>
