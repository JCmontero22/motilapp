<dl><?php foreach (array_filter($filas, fn ($v) => (string) $v !== '') as $k => $v): ?><div><dt><?= e($k) ?></dt><dd><?= e($v) ?></dd></div><?php endforeach ?></dl>
