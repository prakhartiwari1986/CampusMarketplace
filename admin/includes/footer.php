
</div>
<!-- End content -->

</div>
<!-- End admin layout wrapper -->

<footer class="admin-footer">
    <div class="footer-content">
        <div class="footer-brand">
            <span class="footer-icon">
                <i class="bi bi-shop"></i>
            </span>

            <div>
                <h6>Campus Marketplace</h6>
                <p>Connecting students through smart campus shopping.</p>
            </div>
        </div>

        <div class="footer-copyright">
            &copy; <?php echo date("Y"); ?>
            <strong>Campus Marketplace</strong>.
            All Rights Reserved.
        </div>
    </div>
</footer>

<style>
    .admin-footer {
        width: 100%;
        background: #ffffff;
        border-top: 1px solid #e5eaf2;
        padding: 18px 24px;
        margin-top: auto;
        color: #64748b;
        font-size: 13px;
    }

    .footer-content {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 16px;
        max-width: 1600px;
        margin: 0 auto;
    }

    .footer-brand {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .footer-icon {
        width: 42px;
        height: 42px;
        display: flex;
        align-items: center;
        justify-content: center;
        background: #eff6ff;
        color: #2563eb;
        border-radius: 12px;
        font-size: 20px;
        flex-shrink: 0;
    }

    .footer-brand h6 {
        margin: 0 0 4px;
        color: #1e293b;
        font-size: 14px;
        font-weight: 700;
    }

    .footer-brand p {
        margin: 0;
        color: #64748b;
        font-size: 12px;
    }

    .footer-copyright {
        text-align: right;
        line-height: 1.7;
    }

    .footer-copyright strong {
        color: #334155;
        font-weight: 600;
    }

    @media (max-width: 768px) {
        .admin-footer {
            padding: 16px;
        }

        .footer-content {
            flex-direction: column;
            align-items: flex-start;
        }

        .footer-copyright {
            text-align: left;
            font-size: 12px;
        }
    }
</style>

<!-- Bootstrap Icons -->
<link
    rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
>

<!-- Bootstrap JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
