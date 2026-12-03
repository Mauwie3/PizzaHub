<?php
require_once __DIR__ . '/includes/data.php';
$id=filter_input(INPUT_GET,'id',FILTER_VALIDATE_INT);
$pizza=$pizzas[$id ?: 0]??null;
if (!$pizza) friendlyError(404,'This pizza is unavailable.','Explore the menu to find your next favorite.');
$pageTitle=$pizza['name']; $error=''; $selectedSize='Small'; $selectedCrust='Classic'; $selectedToppings=[]; $quantity=1;
if ($_SERVER['REQUEST_METHOD']==='POST') {
    verifyCsrf();
    $selectedSize=inputText($_POST,'size'); $selectedCrust=inputText($_POST,'crust');
    $rawToppings=$_POST['toppings']??[];
    $validToppings=is_array($rawToppings) && count($rawToppings)<=count($toppings);
    if ($validToppings) foreach ($rawToppings as $topping) {
        if (!is_string($topping) || !array_key_exists($topping,$toppings)) { $validToppings=false; break; }
        $selectedToppings[]=$topping;
    }
    $selectedToppings=array_values(array_unique($selectedToppings)); sort($selectedToppings);
    $quantity=filter_var(inputText($_POST,'quantity'),FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>20]]);
    if (!array_key_exists($selectedSize,$sizes)) $error='Choose a pizza size.';
    elseif (!array_key_exists($selectedCrust,$crusts)) $error='Choose a crust.';
    elseif (!$validToppings) $error='Choose toppings from the available options.';
    elseif ($quantity===false) $error='Choose a whole-number quantity from 1 to 20.';
    else {
        $cartKey=hash('sha256',$pizza['id'].'|'.$selectedSize.'|'.$selectedCrust.'|'.implode(',',$selectedToppings));
        $current=(int)($_SESSION['cart'][$cartKey]['quantity']??0);
        if ($current+$quantity>20) $error='You can add up to 20 of the same pizza. Please review your cart.';
        elseif (count($_SESSION['cart'])>=30 && !$current) $error='Your cart is full. Please complete this order before adding more.';
        elseif (!consumeActionToken()) { flash('This request has already been handled. Please review your cart.','info'); redirect('cart.php'); }
        else {
            $cents=moneyCents($pizza['price'])+moneyCents($sizes[$selectedSize])+moneyCents($crusts[$selectedCrust]);
            foreach ($selectedToppings as $topping) $cents+=moneyCents($toppings[$topping]);
            $_SESSION['cart'][$cartKey]=['key'=>$cartKey,'product_id'=>(int)$pizza['id'],'name'=>$pizza['name'],'image'=>$pizza['image'],'size'=>$selectedSize,'crust'=>$selectedCrust,'toppings'=>$selectedToppings,'unit_price'=>$cents/100,'quantity'=>$current+$quantity];
            flash($pizza['name'].' added to your cart.'); redirect('cart.php');
        }
    }
    http_response_code(422);
    if ($quantity===false) $quantity=1;
}
$actionToken=newActionToken();
require_once __DIR__ . '/includes/header.php';
?>
<section class="product-section">
  <div class="container product-layout">
    <div class="product-visual">
      <a class="back-link" href="menu.php"><?= icon('arrow-left') ?>Back to menu</a>
      <div class="product-art"><img src="<?= h($pizza['image']) ?>" alt="<?= h($pizza['name']) ?>"></div>
    </div>
    <div class="product-info">
      <span class="eyebrow">Build your pizza</span>
      <h1><?= h($pizza['name']) ?></h1>
      <p class="product-description"><?= h($pizza['description']) ?></p>
      <div class="price-chip">From <?= formatPeso($pizza['price']) ?></div>
      <?php if ($error): ?><div class="form-alert" role="alert"><?= h($error) ?></div><?php endif; ?>

      <form method="post" action="product.php?id=<?= (int)$pizza['id'] ?>" id="pizza-form" data-submit-lock>
        <?= csrfField() ?><input type="hidden" name="action_token" value="<?= h($actionToken) ?>">
        <div class="custom-block"><h3>Size</h3><div class="option-grid">
          <?php foreach ($sizes as $size => $extra): ?><label class="option-card"><input type="radio" name="size" value="<?= h($size) ?>" <?= $selectedSize === $size ? 'checked' : '' ?>><span><b><?= h($size) ?></b><small><?= $extra ? '+' . formatPeso($extra) : 'Included' ?></small></span></label><?php endforeach; ?>
        </div></div>
        <div class="custom-block"><h3>Crust</h3><div class="option-grid two-options">
          <?php foreach ($crusts as $crust => $extra): ?><label class="option-card"><input type="radio" name="crust" value="<?= h($crust) ?>" <?= $selectedCrust === $crust ? 'checked' : '' ?>><span><b><?= h($crust) ?></b><small><?= $extra ? '+' . formatPeso($extra) : 'Included' ?></small></span></label><?php endforeach; ?>
        </div></div>
        <div class="custom-block"><h3>Extra toppings</h3><div class="topping-list">
          <?php foreach ($toppings as $topping => $extra): ?><label class="check-row"><span><input type="checkbox" name="toppings[]" value="<?= h($topping) ?>" <?= in_array($topping, $selectedToppings, true) ? 'checked' : '' ?>><b><?= h($topping) ?></b></span><span>+<?= formatPeso($extra) ?></span></label><?php endforeach; ?>
        </div></div>
        <div class="custom-block"><h3><label for="quantity">Quantity</label></h3><input class="quantity-input" id="quantity" type="number" name="quantity" min="1" max="20" value="<?= (int)$quantity ?>" required></div>
        <div class="order-summary">
          <div><span>Pizza</span><strong><?= h($pizza['name']) ?></strong></div>
          <div><span>Size</span><strong id="summary-size">Small</strong></div>
          <div><span>Crust</span><strong id="summary-crust">Classic</strong></div>
          <div><span>Extras</span><strong id="summary-toppings">None</strong></div>
          <div><span>Quantity</span><strong id="summary-quantity">1</strong></div>
          <div class="summary-total"><span>Total</span><strong id="summary-total"><?= formatPeso($pizza['price']) ?></strong></div>
        </div>
        <button class="btn btn-primary btn-lg btn-block" type="submit"><?= icon('shopping-cart-simple') ?>Add to Cart</button>
      </form>
    </div>
  </div>
</section>
<script>
(function(){
 const basePrice=<?=json_encode((float)$pizza['price'])?>, sizePrices=<?=json_encode($sizes)?>, crustPrices=<?=json_encode($crusts)?>, toppingPrices=<?=json_encode($toppings)?>;
 const currency=new Intl.NumberFormat('en-PH',{style:'currency',currency:'PHP'});
 const sizeInputs=document.querySelectorAll('input[name="size"]'), crustInputs=document.querySelectorAll('input[name="crust"]'), toppingInputs=document.querySelectorAll('input[name="toppings[]"]'), quantityInput=document.getElementById('quantity');
 function selectedValue(inputs){const item=[...inputs].find(i=>i.checked);return item?item.value:'';}
 function updateSummary(){const size=selectedValue(sizeInputs), crust=selectedValue(crustInputs), selected=[...toppingInputs].filter(i=>i.checked).map(i=>i.value), quantity=Math.max(1,Math.min(20,parseInt(quantityInput.value||'1',10)));  let unit=basePrice+(sizePrices[size]||0)+(crustPrices[crust]||0); selected.forEach(t=>unit+=toppingPrices[t]||0); document.getElementById('summary-size').textContent=size||'—'; document.getElementById('summary-crust').textContent=crust||'—'; document.getElementById('summary-toppings').textContent=selected.length?selected.join(', '):'None'; document.getElementById('summary-quantity').textContent=quantity; document.getElementById('summary-total').textContent=currency.format(unit*quantity);}
 [...sizeInputs,...crustInputs,...toppingInputs,quantityInput].forEach(el=>el.addEventListener('input',updateSummary)); updateSummary();
})();
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
