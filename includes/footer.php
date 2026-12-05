    </div>
    <footer class="main-footer"><span>BookManager · Sistema de gestión de librería</span><span>PHP / MySQL</span></footer>
</main>
</div>
<?php if(auth()->active()): ?>
<dialog id="delete-dialog" class="bm-dialog" aria-labelledby="delete-title">
  <form method="post" id="delete-form" class="record-form">
  <h2 class="h5" id="delete-title">Confirmar eliminación</h2>
  <p>¿Deseas eliminar <strong id="delete-name"></strong>? Las relaciones existentes pueden impedir esta operación.</p>
  <input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="version" value="">
  <div class="d-flex gap-2 justify-content-end"><button type="button" class="btn btn-outline-secondary" id="cancel-delete" autofocus>Cancelar</button><button type="submit" class="btn btn-danger">Confirmar eliminación</button></div>
  </form>
</dialog>
<?php endif; ?>
<script src="<?=e($root)?>assets/bootstrap.bundle.min.js"></script>
<script src="<?=e($root)?>assets/ui.js?v=8"></script>
</body>
</html>
