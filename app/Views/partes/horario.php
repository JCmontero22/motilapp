<?php foreach ([1, 2, 3, 4, 5, 6, 0] as $i): $d = $horario[$i] ?? null; $n = mayuscula(DIAS[$i]);
$campo = fn (string $k, $v, string $que) => "<input type=\"time\" id=\"$p-$k$i\" name=\"horario[$i][$k]\" value=\"" . hora_campo($v) . "\" aria-label=\"$n: $que\">"; ?>
<div class="hr" data-dia><label class="c"><input type="checkbox" id="<?= "$p-abierto$i" ?>" name="horario[<?= $i ?>][abierto]" value="1" <?= $d ? 'checked' : '' ?>> <?= $n ?></label>
<div class="t" <?= $d ? '' : 'hidden' ?>><?= $campo('abre', $d['abre'] ?? 540, 'abre') ?> a <?= $campo('cierra', $d['cierra'] ?? 1140, 'cierra') ?><span class="mute">Descanso</span><?= $campo('descanso_inicio', $d['descanso_inicio'] ?? null, 'inicia el descanso') ?> a <?= $campo('descanso_fin', $d['descanso_fin'] ?? null, 'termina el descanso') ?></div>
<span class="mute no" <?= $d ? 'hidden' : '' ?>>No abre</span></div>
<?php endforeach ?>
