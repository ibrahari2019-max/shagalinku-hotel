<?php
/**
 * Admin Dashboard Footer & Confirmation Modal
 */

declare(strict_types=1);
?>
      </div>
    </div>
  </div>

  <div id="confirm-action-modal" class="modal-backdrop" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="confirm-modal-title">
    <div class="modal-dialog">
      <h2 id="confirm-modal-title" style="font-size:18px;margin-bottom:10px;color:var(--forest);">Confirm Action</h2>
      <p id="confirm-action-message" style="font-size:14px;color:var(--slate);margin:0 0 20px;">Are you sure you want to proceed?</p>
      <div style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" class="btn btn--secondary btn--sm" data-close-modal>Cancel</button>
        <button type="button" id="confirm-action-proceed" class="btn btn--primary btn--sm">Confirm</button>
      </div>
    </div>
  </div>

  <script src="../assets/js/main.js"></script>
  <script src="../assets/js/admin.js"></script>
</body>
</html>
