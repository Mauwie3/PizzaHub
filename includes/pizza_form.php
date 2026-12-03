<?php require_once __DIR__ . '/header.php'; ?>
<section class="page-hero compact"><div class="container"><span class="eyebrow">PizzaHub management</span><h1><?= h($pageTitle) ?></h1><p><?= $isEdit ? 'Update the details customers see on the menu.' : 'Add something new to the PizzaHub menu.' ?></p></div></section>
<section class="section"><div class="container crud-form-layout">
  <div class="auth-card">
    <a class="back-link" href="view.php"><?= icon('arrow-left') ?>Back to Manage Pizzas</a>
    <?php if ($errors): ?><div class="form-alert" role="alert"><strong>Please check the following:</strong><ul><?php foreach ($errors as $error): ?><li><?= h($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form class="form-stack" method="post" enctype="multipart/form-data" action="<?= $isEdit ? 'edit.php?id=' . (int)$id : 'add.php' ?>">
      <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
      <label>Pizza name<input name="name" maxlength="100" value="<?= h($pizza['name']) ?>" required></label>
      <label>Description<textarea name="description" rows="4" maxlength="1000" required><?= h($pizza['description']) ?></textarea></label>
      <label>Base price (₱)<input type="number" name="price" min="0.01" max="999999.99" step="0.01" value="<?= h($pizza['price']) ?>" required></label>
      <fieldset class="photo-fields"><legend>Pizza photo</legend>
      <label class="photo-upload" for="pizza-photo"><?= icon('upload-simple') ?><span><b>Upload a photo</b><small id="photo-help">JPG, PNG, or WebP. Up to 5 MB.</small></span><input type="file" name="photo" id="pizza-photo" accept="image/jpeg,image/png,image/webp" aria-describedby="photo-help"></label>
      <div class="photo-chosen" id="photo-chosen" hidden><span id="photo-name" role="status"></span><button type="button" class="remove-link" id="photo-clear"><?= icon('x') ?>Remove</button></div>
      <p class="photo-error" id="photo-error" role="alert" hidden></p>
      <label>Or choose a photo that is already here<select name="image" id="pizza-image" required><option value="">Choose a photo</option><?php foreach (pizzaImages() as $path => $label): ?><option value="<?= h($path) ?>" <?= $pizza['image'] === $path ? 'selected' : '' ?>><?= h($label) ?></option><?php endforeach; ?></select></label>
      </fieldset>
      <p class="muted">All fields are required. Each pizza must have a unique name.</p>
      <div class="crud-actions"><button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save Changes' : 'Save Pizza' ?></button><a class="btn btn-light" href="view.php">Cancel</a></div>
    </form>
  </div>
  <aside class="crud-preview"><img id="image-preview" src="<?= h(array_key_exists($pizza['image'], pizzaImages()) ? $pizza['image'] : 'images/Icon.png?v=2') ?>" alt="Selected pizza image"><h2>Make it look delicious.</h2><p>Upload your own photo or choose one that is already here. It appears on the menu and product page.</p></aside>
</div></section>
<script>
(() => {
  const list = document.getElementById('pizza-image'), input = document.getElementById('pizza-photo'), preview = document.getElementById('image-preview');
  const chosen = document.getElementById('photo-chosen'), nameText = document.getElementById('photo-name'), problem = document.getElementById('photo-error');
  const save = input.form.querySelector('button[type="submit"]');
  let previewUrl = '', turn = 0;
  function showListPhoto() { preview.src = list.value || 'images/Icon.png?v=2'; }
  function clearPhoto(message) {
    turn++;
    input.value = '';
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = '';
    chosen.hidden = true;
    list.disabled = false;
    save.disabled = false;
    problem.textContent = message || '';
    problem.hidden = !message;
    showListPhoto();
  }
  // Large phone photos are made smaller here, so they upload and load faster.
  async function shrink(file) {
    const picture = await createImageBitmap(file);
    const scale = Math.min(1, 1200 / picture.width);
    if (picture.width < 300 || picture.height < 200) throw new Error('small');
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(picture.width * scale);
    canvas.height = Math.round(picture.height * scale);
    const draw = canvas.getContext('2d');
    draw.fillStyle = '#292929';
    draw.fillRect(0, 0, canvas.width, canvas.height);
    draw.drawImage(picture, 0, 0, canvas.width, canvas.height);
    const blob = await new Promise(done => canvas.toBlob(done, 'image/jpeg', 0.85));
    return new File([blob], 'photo.jpg', { type: 'image/jpeg' });
  }
  input.addEventListener('change', async () => {
    const file = input.files[0];
    if (!file) { clearPhoto(); return; }
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) { clearPhoto('Use a JPG, PNG, or WebP photo.'); return; }
    const mine = ++turn;
    save.disabled = true;
    problem.hidden = true;
    try {
      const small = await shrink(file);
      if (mine !== turn) return;
      const box = new DataTransfer();
      box.items.add(small);
      input.files = box.files;
      if (previewUrl) URL.revokeObjectURL(previewUrl);
      previewUrl = URL.createObjectURL(small);
      preview.src = previewUrl;
      nameText.textContent = file.name;
      chosen.hidden = false;
      list.disabled = true;
      save.disabled = false;
    } catch (error) {
      if (mine === turn) clearPhoto(error.message === 'small' ? 'The photo is too small. Use one that is at least 300 by 200 pixels.' : 'This photo could not be opened. Try another one.');
    }
  });
  document.getElementById('photo-clear').addEventListener('click', () => { clearPhoto(); input.focus(); });
  list.addEventListener('change', showListPhoto);
})();
</script>
<?php require_once __DIR__ . '/footer.php'; ?>
