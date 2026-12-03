<?php if (!empty($errors)): ?>
<div class="form-alert" role="alert" tabindex="-1"><strong>A quick check before we continue</strong><ul><?php foreach ($errors as $message): ?><li><?= h($message) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
