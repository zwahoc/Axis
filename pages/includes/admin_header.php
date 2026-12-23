<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - AXIS Admin' : 'AXIS Admin'; ?></title>
    <!-- <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"> -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .sidebar-collapsed {
            width: 80px !important;
        }

        .sidebar-collapsed .logo-text,
        .sidebar-collapsed .menu-text {
            display: none !important;
        }

        .sidebar-collapsed .menu-icon {
            margin-right: 0 !important;
        }

        .main-content {
            margin-left: 280px;
            transition: margin-left 0.3s ease;
        }

        .main-content-expanded {
            margin-left: 80px !important;
        }

        .topnav {
            left: 280px;
            transition: left 0.3s ease;
        }

        .topnav-expanded {
            left: 80px !important;
        }
    </style>
    <script src="https://code.jquery.com/jquery-3.7.1.js"
        integrity="sha256-eKhayi8LEQwp4NKxN+CfCh+3qOVUtJn3QNZ0TciWLP4=" crossorigin="anonymous"></script>
</head>

<body class="admin-theme" style="margin: 0;
             padding: 0;
             font-family: 'Helvetica Neue', Arial, sans-serif;
             background: #f5f5f5;
             color: #000000;
             overflow-x: hidden;">