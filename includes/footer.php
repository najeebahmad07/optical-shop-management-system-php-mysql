<?php if (current_user() && empty($isModalView)): ?>
            </main>
            <footer class="vd-footer">
                <div>&copy; <?= date('Y') ?> <strong><?= e(get_setting('shop_name', 'VISION Plus Optics')) ?></strong> — Vision Plus</div>
                <div class="text-muted"><a href="https://www.jaanucorp.com" target="_blank">Developed By Jaanucorp Solutions</a></div>
            </footer>
        </div><!-- /.vd-main -->
<?php elseif (current_user() && !empty($isModalView)): ?>
            </main>
        </div><!-- /.vd-main -->
<?php endif; ?>
</div><!-- /.vd-wrapper -->

<!-- Global Reusable Action Modal (View / Edit) -->
<div class="modal fade" id="vdActionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title vd-card-title" id="vdActionModalTitle">Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" id="vdActionModalBody">
                <iframe id="vdActionModalFrame" src="about:blank" style="width:100%; height:70vh; border:0;"></iframe>
            </div>
        </div>
    </div>
</div>

<!-- Global Reusable Delete/Confirm Modal -->
<div class="modal fade" id="vdConfirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h5 class="modal-title vd-card-title text-danger"><i class="bi bi-exclamation-triangle me-1"></i>Confirm Action</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="vdConfirmModalMsg" style="font-size:13.5px;">Are you sure you want to proceed?</div>
            <div class="modal-footer py-2">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm" id="vdConfirmModalBtn">Confirm</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script src="<?= e(app_url('assets/js/visiondesk.js')) ?>"></script>
</body>
</html>
