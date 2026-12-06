{{--
    Register Details / Close Register on phones. The register tables have up to
    five money columns, which cannot fit a phone screen. Below 768px:
    - two-column tables keep their shape; the label wraps, the amount stays whole
    - wider tables turn each row into a small card: the first cell as its title,
      every other cell as "Column name ... value" (labels copied from the
      table's header row by the script below)
    Print and larger screens are untouched. Include it inside a modal-dialog
    that has the kk-register-tables class.
--}}
<style type="text/css">
  @media screen and (max-width: 767.98px) {
    .kk-register-tables .modal-body { overflow-x: hidden; }
    .kk-register-tables .modal-body h3,
    .kk-register-tables .modal-body h4 { font-size: 15px; }
    .kk-register-tables .modal-body table { width: 100%; font-size: 12.5px; }
    .kk-register-tables .modal-body table td,
    .kk-register-tables .modal-body table th { padding: 6px 4px; vertical-align: top; overflow-wrap: anywhere; }
    .kk-register-tables .modal-body table:not(.kk-stack) td:last-child,
    .kk-register-tables .modal-body table:not(.kk-stack) th:last-child { white-space: nowrap; text-align: right; overflow-wrap: normal; }

    .kk-register-tables .modal-body table.kk-stack,
    .kk-register-tables .modal-body table.kk-stack > tbody,
    .kk-register-tables .modal-body table.kk-stack > thead,
    .kk-register-tables .modal-body table.kk-stack > tfoot,
    .kk-register-tables .modal-body table.kk-stack tr { display: block; width: 100%; }
    .kk-register-tables .modal-body table.kk-stack tr.kk-stack-head { display: none; }
    .kk-register-tables .modal-body table.kk-stack tr {
      display: flex;
      flex-direction: column;
      margin-bottom: 8px;
      padding: 8px 10px;
      border: 1px solid #e5e7eb;
      border-radius: 10px;
    }
    .kk-register-tables .modal-body table.kk-stack td,
    .kk-register-tables .modal-body table.kk-stack th {
      display: flex;
      justify-content: space-between;
      align-items: baseline;
      gap: 12px;
      padding: 3px 0;
      border: 0;
      text-align: right;
    }
    .kk-register-tables .modal-body table.kk-stack [data-kk-label]::before {
      content: attr(data-kk-label);
      flex: 0 1 auto;
      color: #6b7280;
      font-weight: 500;
      text-align: left;
    }
    .kk-register-tables .modal-body table.kk-stack .kk-stack-title {
      display: block;
      order: -1; /* the card's name first, even when its column is not the first */
      padding-bottom: 4px;
      font-weight: 700;
      text-align: left;
    }
    .kk-register-tables .modal-body table.kk-stack .kk-stack-skip { display: none; }
    .kk-register-tables .kk-register-meta { margin-bottom: 10px; overflow-wrap: anywhere; }
    .kk-register-tables .modal-footer { display: flex; flex-wrap: wrap; gap: 8px; }
    .kk-register-tables .modal-footer .tw-dw-btn { flex: 1 1 auto; margin: 0; }
  }
</style>
<script>
  (function () {
    var dialogs = document.querySelectorAll('.kk-register-tables');
    var dialog = dialogs[dialogs.length - 1];
    if (!dialog) return;
    function text(el) { return (el.textContent || '').replace(/\s+/g, ' ').replace(/:\s*$/, '').trim(); }

    Array.prototype.forEach.call(dialog.querySelectorAll('.modal-body table'), function (table) {
      var rows = Array.prototype.slice.call(table.rows);
      var width = 0;
      rows.forEach(function (row) {
        var cols = 0;
        Array.prototype.forEach.call(row.cells, function (c) { cols += c.colSpan || 1; });
        width = Math.max(width, cols);
      });
      // Tables people type into (cash denominations) keep their grid
      if (width <= 2 || table.querySelector('input, select, textarea')) return;

      // Header: the first row made only of <th>
      var head = rows.filter(function (row) {
        return row.cells.length && Array.prototype.every.call(row.cells, function (c) { return c.tagName === 'TH'; });
      })[0];
      if (!head) return;
      // A header cell marked data-kk-title names the card (e.g. Product rather than SKU)
      var labels = [];
      var titleCol = -1;
      Array.prototype.forEach.call(head.cells, function (c) {
        if (c.hasAttribute('data-kk-title')) titleCol = labels.length;
        for (var i = 0; i < (c.colSpan || 1); i++) labels.push(text(c));
      });
      head.classList.add('kk-stack-head');
      table.classList.add('kk-stack');

      rows.forEach(function (row) {
        if (row === head) return;
        var col = 0;
        var titled = false;
        var hasTitleCell = titleCol >= 0 && row.cells.length === labels.length;
        Array.prototype.forEach.call(row.cells, function (cell) {
          var span = cell.colSpan || 1;
          var here = col;
          var label = labels[col] || '';
          col += span;
          if (label === '#' || !text(cell)) { cell.classList.add('kk-stack-skip'); return; }
          var isTitle = span > 1 || (hasTitleCell ? here === titleCol : !titled);
          if (isTitle) { cell.classList.add('kk-stack-title'); titled = true; return; }
          if (label) cell.setAttribute('data-kk-label', label);
        });
      });
    });
  })();
</script>
