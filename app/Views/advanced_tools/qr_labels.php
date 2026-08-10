<?php
function pseudoQrSvg(string $payload): string {
    $hash = hash('sha256', $payload);
    $n = 21; $cell = 5; $size = $n*$cell;
    $svg = '<svg width="'.$size.'" height="'.$size.'" viewBox="0 0 '.$size.' '.$size.'" xmlns="http://www.w3.org/2000/svg"><rect width="100%" height="100%" fill="#fff"/>';
    $finder = function($x,$y) use (&$svg,$cell){ $svg.='<rect x="'.($x*$cell).'" y="'.($y*$cell).'" width="35" height="35" fill="#000"/><rect x="'.(($x+1)*$cell).'" y="'.(($y+1)*$cell).'" width="25" height="25" fill="#fff"/><rect x="'.(($x+2)*$cell).'" y="'.(($y+2)*$cell).'" width="15" height="15" fill="#000"/>'; };
    $finder(0,0); $finder(14,0); $finder(0,14);
    for($i=0;$i<$n*$n;$i++){ $x=$i%$n; $y=intdiv($i,$n); if(($x<7&&$y<7)||($x>13&&$y<7)||($x<7&&$y>13)) continue; $c=hexdec($hash[$i%64]); if($c%2){ $svg.='<rect x="'.($x*$cell).'" y="'.($y*$cell).'" width="'.$cell.'" height="'.$cell.'" fill="#000"/>'; } }
    return $svg.'</svg>';
}
?>
<style>@media print{.sidebar,.topbar,.page-header .btn,.filter-bar{display:none!important}.label-card{break-inside:avoid}} .label-card{border:1px solid #ddd;border-radius:8px;padding:10px;margin-bottom:12px;background:#fff}</style>
<div class="page-header"><div><h1><i class="bi bi-qr-code me-2"></i>QR Labels</h1><p class="text-muted mb-0">Printable QR-style labels for Batch/Stock and Equipment assets. Payload text is printed below each code for fallback scanning/manual entry.</p></div><button onclick="window.print()" class="btn btn-primary">Print Labels</button></div>
<div class="filter-bar mb-3"><a class="btn btn-outline-primary <?= $type==='batch'?'active':'' ?>" href="?type=batch">Batch Labels</a> <a class="btn btn-outline-primary <?= $type==='asset'?'active':'' ?>" href="?type=asset">Asset Labels</a></div>
<div class="row">
<?php foreach($rows as $r): ?>
  <div class="col-md-4 col-lg-3"><div class="label-card text-center">
    <div><?= pseudoQrSvg($r['payload']) ?></div>
    <div class="fw-bold mt-2"><?= e($r['code']) ?></div>
    <div style="font-size:.78rem;"><?= e($r['title']) ?></div>
    <div class="text-muted" style="font-size:.72rem;"><?= e($r['subtitle'] ?: '') ?></div>
    <div class="text-muted" style="font-size:.7rem;"><?= e(($r['site']?:'').' '.($r['location']?:'')) ?></div>
    <code style="font-size:.6rem;white-space:normal;display:block;margin-top:6px;"><?= e($r['payload']) ?></code>
  </div></div>
<?php endforeach; ?>
</div>
