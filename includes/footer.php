</div>

    <script>
        function togglePanel(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.toggle('open');
        }

        function toggleRowActions(btn) {
            const cell = btn.closest('.actions-cell');
            if (!cell) return;
            const menu = cell.querySelector('.row-action-buttons');
            if (menu) {
                menu.classList.toggle('open');
            }
        }
    </script>
</body>
</html>