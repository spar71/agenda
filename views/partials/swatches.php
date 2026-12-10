<?php
declare(strict_types=1);
/** @var string $name */
/** @var string $selected */
$fieldName = $name ?? 'color';
$current = strtolower((string) ($selected ?? '#2f5d8c'));
?>
<div class="swatches" role="radiogroup" aria-label="Couleur">
  <?php foreach (color_palette() as $hex => $label): ?>
    <label class="swatch <?= e(color_class($hex)) ?>">
      <input type="radio" name="<?= e($fieldName) ?>" value="<?= e($hex) ?>"<?= checked($current === $hex) ?>>
      <span class="swatch-face"></span>
      <span class="sr"><?= e($label) ?></span>
    </label>
  <?php endforeach; ?>
</div>
