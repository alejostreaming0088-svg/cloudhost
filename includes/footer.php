  </div>
</main>
</div>
<div class="toast-container position-fixed bottom-0 end-0 p-3">
  <?php if ($message = flash('success')): ?>
    <div class="toast show text-bg-success"><div class="toast-body"><?= e($message) ?></div></div>
  <?php endif; ?>
  <?php if ($message = flash('error')): ?>
    <div class="toast show text-bg-danger"><div class="toast-body"><?= e($message) ?></div></div>
  <?php endif; ?>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="/assets/js/app.js"></script>
</body>
</html>
