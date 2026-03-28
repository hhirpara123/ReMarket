<?php
// includes/functions.php

function formatPrice($price) {
    return '$' . number_format((float)$price, 2, '.', ',');
}

function getConditionBadge($condition) {
    $map = [
        'new' => '<span class="badge bg-success">New</span>',
        'used' => '<span class="badge bg-warning text-dark">Used</span>',
        'refurbished' => '<span class="badge bg-info text-dark">Refurbished</span>',
    ];
    return $map[$condition] ?? '<span class="badge bg-secondary">Unknown</span>';
}

function getStatusBadge($status) {
    $map = [
        'pending' => '<span class="badge bg-warning text-dark">Pending</span>',
        'completed' => '<span class="badge bg-success">Completed</span>',
        'shipped' => '<span class="badge bg-primary">Shipped</span>',
        'cancelled' => '<span class="badge bg-danger">Cancelled</span>',
    ];
    return $map[$status] ?? '<span class="badge bg-secondary">Unknown</span>';
}

function handleImageUpload($file, $uploadDir = '../uploads/') {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    $fileTmpPath = $file['tmp_name'];
    $fileName = $file['name'];
    $fileSize = $file['size'];
    $fileType = $file['type'];
    
    $fileNameCmps = explode(".", $fileName);
    $fileExtension = strtolower(end($fileNameCmps));
    
    // Sanitize file name
    $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
    
    $allowedfileExtensions = array('jpg', 'gif', 'png', 'jpeg', 'webp');
    
    if (in_array($fileExtension, $allowedfileExtensions)) {
        // Directory in which the uploaded file will be moved
        $dest_path = $uploadDir . $newFileName;
        
        if (move_uploaded_file($fileTmpPath, $dest_path)) {
            return $newFileName; // return just the filename
        }
    }
    
    return false;
}
?>
