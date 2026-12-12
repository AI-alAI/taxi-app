    <!-- Toast Notifications -->
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JS -->
    <script src="js/app.js"></script>

    <!-- Error Display -->
    <?php if (!empty($error)): ?>
    <script>
        showError('<?= addslashes($error) ?>');
    </script>
    <?php endif; ?>
</body>
</html>