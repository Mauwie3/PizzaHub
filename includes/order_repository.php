<?php
require_once __DIR__ . '/account.php';
function orderItems(int $id): array {
    $query=database()->prepare('SELECT * FROM order_items WHERE order_id=? ORDER BY id');
    $query->execute([$id]); $items=$query->fetchAll();
    foreach ($items as &$item) $item['toppings']=json_decode($item['toppings'],true) ?: [];
    return $items;
}
function customerOrder(int $id,int $userId): ?array {
    $query=database()->prepare('SELECT * FROM orders WHERE id=? AND user_id=?'); $query->execute([$id,$userId]);
    $order=$query->fetch();
    if (!$order) return null;
    $order['items']=orderItems($id); return $order;
}
function saveOrder(array $order, array $items): int {
    $query=database()->prepare('INSERT INTO orders (user_id,order_number,request_token,customer_name,phone,address,payment_method,subtotal,delivery_fee,total,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    $query->execute([$order['user_id'],$order['order_number'],$order['request_token'],$order['customer_name'],$order['phone'],$order['address'],'Cash on Delivery',$order['subtotal'],$order['delivery_fee'],$order['total'],$order['status']??'Received']);
    $id=(int)database()->lastInsertId();
    $insert=database()->prepare('INSERT INTO order_items (order_id,product_id,name,image,size,crust,toppings,unit_price,quantity) VALUES (?,?,?,?,?,?,?,?,?)');
    foreach ($items as $item) $insert->execute([$id,$item['product_id']??null,$item['name'],$item['image'],$item['size'],$item['crust'],json_encode($item['toppings'],JSON_UNESCAPED_UNICODE),$item['unit_price'],$item['quantity']]);
    return $id;
}
// Keep any previous owner's browser-only orders when that browser returns.
function preserveLegacyOrders(array $user): void {
    if ($user['role']!=='admin' || empty($_SESSION['orders'])) return;
    $pdo=database();
    try {
        $pdo->beginTransaction();
        foreach ($_SESSION['orders'] as $old) {
            if (!is_array($old) || empty($old['items'])) continue;
            $token=hash('sha256','legacy|'.$user['id'].'|'.json_encode($old));
            $query=$pdo->prepare('SELECT id FROM orders WHERE request_token=?'); $query->execute([$token]);
            if ($query->fetchColumn()) continue;
            $items=$old['items'];
            foreach ($items as &$item) {
                $query=$pdo->prepare('SELECT id FROM pizzas WHERE id=?'); $query->execute([$item['product_id']??0]);
                $item['product_id']=$query->fetchColumn() ?: null;
            } unset($item);
            $id=saveOrder(['user_id'=>$user['id'],'order_number'=>'PZ-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(4))),'request_token'=>$token,'customer_name'=>$old['customer_name'],'phone'=>$old['phone'],'address'=>$old['address'],'subtotal'=>$old['subtotal'],'delivery_fee'=>$old['delivery_fee'],'total'=>$old['total'],'status'=>'Received'],$items);
            $pdo->prepare('UPDATE orders SET created_at=? WHERE id=?')->execute([$old['date'],$id]);
        }
        $pdo->commit(); unset($_SESSION['orders'],$_SESSION['last_order']);
    } catch (Throwable $error) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $error; }
}
