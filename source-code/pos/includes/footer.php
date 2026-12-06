        </main>
    </div>
</div>
<script src="assets/vendor/bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
// Ask before deleting anything
document.querySelectorAll('form.confirm-delete').forEach(function (f) {
    f.addEventListener('submit', function (ev) {
        if (!confirm(f.dataset.confirm || 'Are you sure you want to delete this record?')) ev.preventDefault();
    });
});
// Simple live search for tables with class "searchable"
var box = document.getElementById('tableSearch');
if (box) {
    box.addEventListener('input', function () {
        var q = box.value.toLowerCase();
        document.querySelectorAll('table.searchable tbody tr').forEach(function (row) {
            row.style.display = row.textContent.toLowerCase().indexOf(q) > -1 ? '' : 'none';
        });
    });
}
</script>
<?php if (!empty($extra_js)) echo $extra_js; ?>
</body>
</html>
