// public/js/admin/transparencia/tupa/tupa.js
document.addEventListener('DOMContentLoaded', () => {
  /* ========== EDITAR ========== */
  const editModalEl = document.getElementById('modalEditar');
  const editModal   = editModalEl ? new bootstrap.Modal(editModalEl) : null;

  const formEdit  = document.getElementById('formEditar');
  const eConcepto = document.getElementById('editConcepto');
  const eMonto    = document.getElementById('editMonto');
  const eActive   = document.getElementById('editActive');

  document.querySelectorAll('.btn-edit').forEach(btn => {
    btn.addEventListener('click', () => {
      const id  = btn.dataset.id;
      const tpl = formEdit?.dataset.actionTemplate || ''; // ej: route('tupa.update', ['tupa' => '__ID__'])

      if (!tpl) {
        console.error('Falta data-action-template en #formEditar');
        return;
      }

      if (eConcepto) eConcepto.value = btn.dataset.concepto || '';
      if (eMonto)    eMonto.value    = btn.dataset.monto || 0;
      if (eActive)   eActive.checked = parseInt(btn.dataset.active, 10) === 1;

      // URL PUT final (sin hardcodear prefijo)
      formEdit.action = tpl.replace('__ID__', id);

      if (editModal) editModal.show();
    });
  });

  /* ========== ELIMINAR ========== */
  const formDelete = document.getElementById('formEliminar');
  const delTitulo  = document.getElementById('delTitulo');

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.btn-delete');
    if (!btn) return;

    const url   = btn.getAttribute('data-delete-url'); // viene de route('tupa.destroy', $row)
    const title = btn.getAttribute('data-title') || 'este registro';

    if (!url) {
      console.error('btn-delete sin data-delete-url');
      return;
    }

    if (formDelete) formDelete.setAttribute('action', url);
    if (delTitulo)  delTitulo.textContent = title;
  });

  // (Opcional) limpiar acción al cerrar modal de eliminar
  const modalEliminar = document.getElementById('modalEliminar');
  if (modalEliminar && formDelete) {
    modalEliminar.addEventListener('hidden.bs.modal', () => {
      formDelete.setAttribute('action', '#');
    });
  }

  /* ========== PAGINACIÓN SIMPLE ========== */
  const tableBody = document.querySelector('.content-table tbody');
  if (tableBody) {
    const rows = Array.from(tableBody.querySelectorAll('tr'));
    const dataRows = rows.filter(r => !r.classList.contains('no-data') && r.children.length > 2);
    const pageSize = 5;
    let currentPage = 1;
    const totalPages = Math.ceil(Math.max(dataRows.length, 1) / pageSize);

    function renderPage(page) {
      tableBody.innerHTML = '';
      const start = (page - 1) * pageSize;
      const end   = start + pageSize;
      const pageRows = dataRows.slice(start, end);
      pageRows.forEach(r => tableBody.appendChild(r));
      if (pageRows.length === 0) {
        const tr = document.createElement('tr');
        tr.innerHTML = '<td colspan="4" class="text-center text-muted">Sin registros.</td>';
        tableBody.appendChild(tr);
      }
    }

    function createPagination() {
      const table = tableBody.closest('table');
      const host  = table ? table.parentElement : tableBody.parentElement;

      // Limpia paginaciones previas
      host.querySelectorAll('.tupa-pagination').forEach(p => p.remove());

      const windowSize = 2; // cuántas páginas mostrar antes y después
      const pages = [];
      const pushUnique = (val) => { if (!pages.includes(val)) pages.push(val); };

      // Siempre muestra la primera y última
      pushUnique(1);
      const start = Math.max(2, currentPage - windowSize);
      const end   = Math.min(totalPages - 1, currentPage + windowSize);
      for (let i = start; i <= end; i++) pushUnique(i);
      pushUnique(totalPages);

      // Agrega “…” donde hay saltos
      const withEllipsis = [];
      for (let i = 0; i < pages.length; i++) {
        withEllipsis.push(pages[i]);
        if (i < pages.length - 1 && pages[i + 1] !== pages[i] + 1) {
          withEllipsis.push('ellipsis');
        }
      }

      // Render HTML
      const nav = document.createElement('nav');
      nav.className = 'tupa-pagination mt-3';
      const prevDisabled = currentPage === 1 ? ' disabled' : '';
      const nextDisabled = currentPage === totalPages ? ' disabled' : '';

      let itemsHtml = `
        <li class="page-item${prevDisabled}">
          <a class="page-link" href="#" data-action="prev" aria-label="Anterior">
            <span aria-hidden="true">&laquo;</span>
          </a>
        </li>`;

      withEllipsis.forEach((p) => {
        if (p === 'ellipsis') {
          itemsHtml += `<li class="page-item disabled"><span class="page-link">…</span></li>`;
        } else {
          const isActive = p === currentPage ? ' active' : '';
          const label = (p === totalPages) ? `${p}` : `${p}`;
          itemsHtml += `
            <li class="page-item${isActive}">
              <a class="page-link" href="#" data-page="${p}">${label}</a>
            </li>`;
        }
      });

      itemsHtml += `
        <li class="page-item${nextDisabled}">
          <a class="page-link" href="#" data-action="next" aria-label="Siguiente">
            <span aria-hidden="true">&raquo;</span>
          </a>
        </li>`;

      nav.innerHTML = `<ul class="pagination justify-content-end">${itemsHtml}</ul>`;
      host.appendChild(nav);

      // Eventos
      nav.addEventListener('click', (e) => {
        const a = e.target.closest('a.page-link');
        if (!a) return;
        e.preventDefault();

        const action = a.dataset.action;
        const targetPage = parseInt(a.dataset.page, 10);

        if (action === 'prev' && currentPage > 1) currentPage--;
        else if (action === 'next' && currentPage < totalPages) currentPage++;
        else if (!isNaN(targetPage)) currentPage = targetPage;
        else return;

        renderPage(currentPage);
        createPagination();
      });
    }

    renderPage(currentPage);
    if (totalPages > 1) createPagination();
  }

  /* Reabrir modal NUEVO si hubo errores server-side */
  if (window.tupaShowNuevoModal) {
    const nuevo = document.getElementById('modalNuevo');
    if (nuevo) new bootstrap.Modal(nuevo).show();
  }
});