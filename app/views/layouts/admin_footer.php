        </div>
    </div>
</div>
<script>
    (function () {
        var burger = document.getElementById('adminBurger');
        var sidebar = document.getElementById('adminSidebar');
        if (burger && sidebar) {
            burger.addEventListener('click', function () { sidebar.classList.toggle('is-open'); });
        }
        document.querySelectorAll('[data-confirm]').forEach(function (el) {
            el.addEventListener('click', function (e) {
                if (!window.confirm(el.getAttribute('data-confirm'))) e.preventDefault();
            });
        });
        document.querySelectorAll('form[data-ajax-preview]').forEach(function (form) {
            form.addEventListener('change', function () { /* réservé pour extensions */ });
        });
    })();
</script>
</body>
</html>
