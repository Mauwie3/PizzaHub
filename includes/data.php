<?php
require_once __DIR__ . '/../config/database.php';
// READ: build the same ID-keyed array used by the original storefront.
try {
    $pizzas = [];
    foreach (database()->query('SELECT id, name, description, price, image FROM pizzas ORDER BY id') as $pizza) {
        $pizzas[(int)$pizza['id']] = $pizza;
    }
} catch (PDOException $error) {
    databaseUnavailable($error);
}

$sizes = [
    'Small' => 0,
    'Medium' => 50,
    'Large' => 100,
];

$crusts = [
    'Classic' => 0,
    'Cheese Crust' => 50,
];

$toppings = [
    'Pepperoni' => 30,
    'Mushroom' => 20,
    'Bacon' => 40,
    'Extra Cheese' => 30,
];



// Recalculate in whole centavos and refresh products without trusting submitted prices.
function moneyCents($value): int { return (int)round((float)$value*100); }
function refreshCart(array $pizzas, array $sizes, array $crusts, array $toppings): void {
    $changed=false;
    foreach ($_SESSION['cart'] as $key=>&$item) {
        if (!is_array($item)) { unset($_SESSION['cart'][$key]); $changed=true; continue; }
        $pizza=$pizzas[(int)($item['product_id']??0)]??null;
        $size=$item['size']??''; $crust=$item['crust']??'';
        if (!$pizza || !is_string($size) || !isset($sizes[$size]) || !is_string($crust) || !isset($crusts[$crust])) {
            unset($_SESSION['cart'][$key]); $changed=true; continue;
        }
        $extras=array_values(array_filter($item['toppings']??[],fn($t)=>is_string($t) && isset($toppings[$t])));
        $cents=moneyCents($pizza['price'])+moneyCents($sizes[$size])+moneyCents($crusts[$crust]);
        foreach ($extras as $extra) $cents+=moneyCents($toppings[$extra]);
        if (moneyCents($item['unit_price']??0)!==$cents || ($item['name']??'')!==$pizza['name']) $changed=true;
        $item=array_merge($item,['name'=>$pizza['name'],'image'=>$pizza['image'],'unit_price'=>$cents/100,'toppings'=>$extras,'quantity'=>max(1,min(20,(int)($item['quantity']??1))),'key'=>$key]);
    }
    unset($item);
    if ($changed) flash('The menu has changed. Please review your updated cart before ordering.','info');
}
function cartTotals(): array {
    $subtotal=0;
    foreach ($_SESSION['cart'] as $item) $subtotal+=moneyCents($item['unit_price'])*$item['quantity'];
    $delivery=$subtotal>0?5000:0;
    return ['subtotal'=>$subtotal/100,'delivery_fee'=>$delivery/100,'total'=>($subtotal+$delivery)/100];
}
function cartSignature(): string { return hash('sha256',json_encode(array_values($_SESSION['cart']))); }
refreshCart($pizzas,$sizes,$crusts,$toppings);
