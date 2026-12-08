<!DOCTYPE html>
<html lang="en-GH">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? 'Print') ?></title><meta name="robots" content="noindex">
<link rel="stylesheet" href="<?= asset('css/spec.css') ?>">
<link rel="stylesheet" href="<?= asset('css/app.css') ?>">
<style>@media print{body.print{background:#fff}}</style>
</head>
<body class="print">
<div class="print-bar"><button class="btn pri sm" data-print>🖨 Print / Save as PDF</button> <a class="btn sm" href="<?= e($back ?? url(current_user() && is_staff_role(current_user()['role']) ? 'app' : 'portal')) ?>">← Back</a></div>
<?= $content ?>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
