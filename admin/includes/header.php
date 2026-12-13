
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Campus Marketplace Admin</title>

    <!-- Bootstrap CSS -->
    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <!-- Font Awesome Icons -->
    <link
        rel="stylesheet"
        href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"
    >

    <!-- Admin Custom CSS -->
    <link rel="stylesheet" href="assets/admin.css">

    <style>
        :root {
            --admin-primary: #2563eb;
            --admin-primary-dark: #1d4ed8;
            --admin-bg: #f5f7fb;
            --admin-text: #1e293b;
            --admin-muted: #64748b;
            --admin-border: #e2e8f0;
        }

        * {
            box-sizing: border-box;
        }

        html,
        body {
            min-height: 100%;
            margin: 0;
        }

        body {
            background: var(--admin-bg);
            color: var(--admin-text);
            font-family: Arial, Helvetica, sans-serif;
            font-size: 14px;
        }

        .wrapper {
            display: flex;
            align-items: stretch;
            min-height: 100vh;
            width: 100%;
        }

        .content {
            flex: 1;
            min-width: 0;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: var(--admin-bg);
        }

        .content main {
            flex: 1;
            min-width: 0;
        }

        .btn-primary {
            background-color: var(--admin-primary);
            border-color: var(--admin-primary);
        }

        .btn-primary:hover,
        .btn-primary:focus {
            background-color: var(--admin-primary-dark);
            border-color: var(--admin-primary-dark);
        }

        .card {
            border: 1px solid var(--admin-border);
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(15, 23, 42, 0.04);
        }

        .table {
            vertical-align: middle;
        }

        .table thead th {
            background: #f8fafc;
            color: #475569;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            white-space: nowrap;
        }

        .form-control,
        .form-select {
            border-color: #dbe3ef;
            border-radius: 8px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #93b4fd;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.12);
        }

        img {
            max-width: 100%;
        }

        @media (max-width: 768px) {
            .wrapper {
                flex-direction: column;
            }

            .content {
                width: 100%;
            }

            .content main {
                padding: 16px !important;
            }

            .table-responsive {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>

<div class="wrapper d-flex">
