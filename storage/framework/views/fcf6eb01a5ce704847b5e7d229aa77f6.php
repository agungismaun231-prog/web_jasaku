<?php
    $sectionTitle = $title ?? 'Ringkasan Periode';
    $sectionIcon = $icon ?? 'bi-calendar-range';
    $showTax = $showTax ?? false;
    $countSuffix = $countSuffix ?? 'transaksi';
    $accent = $accent ?? 'primary';
?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-transparent d-flex flex-wrap align-items-center justify-content-between gap-2">
        <h2 class="h6 mb-0 fw-bold">
            <i class="bi <?php echo e($sectionIcon); ?> me-2 text-<?php echo e($accent); ?>"></i><?php echo e($sectionTitle); ?>

        </h2>
        <small class="text-muted">Mingguan &bull; Bulanan &bull; Tahunan</small>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <div class="p-3 rounded h-100" style="background: var(--bg-elevated); border: 1px solid var(--border); border-left: 3px solid var(--info, #06b6d4);">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="small fw-bold text-uppercase" style="color: var(--text-secondary); letter-spacing: .5px;">Minggu Ini</span>
                        <i class="bi bi-calendar-week" style="color: var(--info, #06b6d4);"></i>
                    </div>
                    <div class="fs-4 fw-bold mb-1" style="color: var(--text-primary);">
                        Rp <?php echo e(number_format((float) ($summary['weekly']['amount'] ?? 0), 0, ',', '.')); ?>

                    </div>
                    <div class="small text-muted">
                        <?php echo e($summary['weekly']['count'] ?? 0); ?> <?php echo e($countSuffix); ?> &bull; <?php echo e($summary['weekly']['range'] ?? '-'); ?>

                    </div>
                    <?php if($showTax): ?>
                        <div class="small mt-1" style="color: var(--warning, #f59e0b);">
                            PPN 10%: Rp <?php echo e(number_format((float) ($summary['weekly']['tax'] ?? 0), 0, ',', '.')); ?>

                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-4">
                <div class="p-3 rounded h-100" style="background: var(--bg-elevated); border: 1px solid var(--border); border-left: 3px solid var(--blue-500, #3b82f6);">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="small fw-bold text-uppercase" style="color: var(--text-secondary); letter-spacing: .5px;">Bulan Ini</span>
                        <i class="bi bi-calendar-month" style="color: var(--blue-400, #60a5fa);"></i>
                    </div>
                    <div class="fs-4 fw-bold mb-1" style="color: var(--text-primary);">
                        Rp <?php echo e(number_format((float) ($summary['monthly']['amount'] ?? 0), 0, ',', '.')); ?>

                    </div>
                    <div class="small text-muted">
                        <?php echo e($summary['monthly']['count'] ?? 0); ?> <?php echo e($countSuffix); ?> &bull; <?php echo e($summary['monthly']['range'] ?? '-'); ?>

                    </div>
                    <?php if($showTax): ?>
                        <div class="small mt-1" style="color: var(--warning, #f59e0b);">
                            PPN 10%: Rp <?php echo e(number_format((float) ($summary['monthly']['tax'] ?? 0), 0, ',', '.')); ?>

                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="col-md-4">
                <div class="p-3 rounded h-100" style="background: var(--bg-elevated); border: 1px solid var(--border); border-left: 3px solid var(--success, #10b981);">
                    <div class="d-flex align-items-center justify-content-between mb-1">
                        <span class="small fw-bold text-uppercase" style="color: var(--text-secondary); letter-spacing: .5px;">Tahun Ini</span>
                        <i class="bi bi-calendar3" style="color: var(--success, #10b981);"></i>
                    </div>
                    <div class="fs-4 fw-bold mb-1" style="color: var(--text-primary);">
                        Rp <?php echo e(number_format((float) ($summary['yearly']['amount'] ?? 0), 0, ',', '.')); ?>

                    </div>
                    <div class="small text-muted">
                        <?php echo e($summary['yearly']['count'] ?? 0); ?> <?php echo e($countSuffix); ?> &bull; <?php echo e($summary['yearly']['range'] ?? '-'); ?>

                    </div>
                    <?php if($showTax): ?>
                        <div class="small mt-1" style="color: var(--warning, #f59e0b);">
                            PPN 10%: Rp <?php echo e(number_format((float) ($summary['yearly']['tax'] ?? 0), 0, ',', '.')); ?>

                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php /**PATH C:\xampp\htdocs\web\resources\views/partials/period-summary.blade.php ENDPATH**/ ?>