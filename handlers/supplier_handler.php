<?php
ob_start(); // Memulai output buffering
require '../src/function.php';
require '../src/cek.php';

// =================================================================
// LOGIKA MANAJEMEN SUPPLIER (DISEMPURNAKAN)
// =================================================================
if (isset($_POST['addnewsupplier'])) {
    $nama_supplier = trim($_POST['nama_supplier']);
    $kontak_person = trim($_POST['kontak_person']);
    $telepon = trim($_POST['telepon']);
    $email = trim($_POST['email']);
    $alamat = trim($_POST['alamat']);
    $npwp = trim($_POST['npwp']);
    $rekening = trim($_POST['rekening']);

    $stmt = mysqli_prepare($conn, "INSERT INTO suppliers (nama_supplier, kontak_person, telepon, email, alamat, npwp, rekening) VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sssssss", $nama_supplier, $kontak_person, $telepon, $email, $alamat, $npwp, $rekening);
    
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "New supplier added successfully.";
    } else {
        $_SESSION['message'] = "Failed to add supplier: " . mysqli_stmt_error($stmt);
    }
    header('location:../suppliers.php'); // Perbaikan path
    exit;
}

if (isset($_POST['editsupplier'])) {
    $id_supplier = (int)$_POST['id_supplier'];
    $nama_supplier = trim($_POST['nama_supplier']);
    $kontak_person = trim($_POST['kontak_person']);
    $telepon = trim($_POST['telepon']);
    $email = trim($_POST['email']);
    $alamat = trim($_POST['alamat']);
    $npwp = trim($_POST['npwp']);
    $rekening = trim($_POST['rekening']);

    $stmt = mysqli_prepare($conn, "UPDATE suppliers SET nama_supplier=?, kontak_person=?, telepon=?, email=?, alamat=?, npwp=?, rekening=? WHERE id_supplier=?");
    mysqli_stmt_bind_param($stmt, "sssssssi", $nama_supplier, $kontak_person, $telepon, $email, $alamat, $npwp, $rekening, $id_supplier);

    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "Supplier data updated successfully.";
    } else {
        $_SESSION['message'] = "Failed to update data: " . mysqli_stmt_error($stmt);
    }
    header('location:../suppliers.php'); // Perbaikan path
    exit;
}

if (isset($_POST['deletesupplier'])) {
    $id_supplier = (int)$_POST['id_supplier'];

    $stmt = mysqli_prepare($conn, "DELETE FROM suppliers WHERE id_supplier = ?");
    mysqli_stmt_bind_param($stmt, "i", $id_supplier);
    if (mysqli_stmt_execute($stmt)) {
        $_SESSION['message'] = "Supplier deleted successfully.";
    } else {
        $_SESSION['message'] = "Failed to delete supplier: " . mysqli_stmt_error($stmt);
    }
    header('location:../suppliers.php'); // Perbaikan path
    exit;
}

ob_end_flush(); // Mengakhiri output buffering
?>
