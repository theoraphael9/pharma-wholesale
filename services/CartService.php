<?php

namespace app\services;

use Yii;
use app\models\Cart;
use app\models\Order;
use app\models\OrderItems;
use app\models\Product;
use yii\db\Transaction;

class CartService
{
    /**
     * Convert cart items to an order
     * 
     * @param int $userId The user ID
     * @param string $deliveryAddress The delivery address for the order
     * @param string|null $notes Optional notes for the order
     * @return Order|null The created order or null if cart is empty or error occurs
     * @throws \Exception
     */
    public static function convertCartToOrder(int $userId, string $deliveryAddress, ?string $notes = null): ?Order
    {
        $cartItems = Cart::find()->where(['user_id' => $userId])->all();
        
        if (empty($cartItems)) {
            throw new \Exception('Cart is empty. Cannot create order.');
        }
        
        $transaction = Yii::$app->db->beginTransaction();
        
        try {
            $order = new Order();
            $order->user_id = $userId;
            $order->delivery_address = $deliveryAddress;
            $order->notes = $notes;
            $order->status = 'pending';
            $order->created_at = time();
            $order->updated_at = time();
            
            if (!$order->save()) {
                throw new \Exception('Failed to create order: ' . implode(', ', $order->getErrorSummary(true)));
            }
            
            foreach ($cartItems as $cartItem) {
                $product = Product::findOne($cartItem->product_id);
                
                if (!$product) {
                    throw new \Exception("Product {$cartItem->product_id} not found.");
                }
                
                if ($product->stock_qty < $cartItem->quantity) {
                    throw new \Exception("Insufficient stock for {$product->name}. Available: {$product->stock_qty}, Requested: {$cartItem->quantity}");
                }
                
                $orderItem = new OrderItems();
                $orderItem->order_id = $order->id;
                $orderItem->product_id = $cartItem->product_id;
                $orderItem->quantity = $cartItem->quantity;
                $orderItem->unit_price = $product->price;
                
                if (!$orderItem->save()) {
                    throw new \Exception('Failed to create order item: ' . implode(', ', $orderItem->getErrorSummary(true)));
                }
                
                $product->stock_qty -= $cartItem->quantity;
                if (!$product->save()) {
                    throw new \Exception('Failed to update product stock.');
                }
            }
            
            $order->calculateTotalAmount();
            if (!$order->save()) {
                throw new \Exception('Failed to update order total: ' . implode(', ', $order->getErrorSummary(true)));
            }
            
            Cart::deleteAll(['user_id' => $userId]);
            
            $transaction->commit();
            return $order;
        } catch (\Exception $e) {
            $transaction->rollBack();
            throw $e;
        }
    }
    
    /**
     * Get cart items with product details
     * 
     * @param int $userId The user ID
     * @return array Array of cart items with product information
     */
    public static function getCartItemsWithProducts(int $userId): array
    {
        return Cart::find()
            ->where(['user_id' => $userId])
            ->with('product')
            ->all();
    }
    
    /**
     * Calculate cart total
     * 
     * @param int $userId The user ID
     * @return float The total amount in the cart
     */
    public static function calculateCartTotal(int $userId): float
    {
        $cartItems = self::getCartItemsWithProducts($userId);
        $total = 0;
        
        foreach ($cartItems as $item) {
            if ($item->product) {
                $total += $item->quantity * $item->product->price;
            }
        }
        
        return $total;
    }
    
    /**
     * Add item to cart
     * 
     * @param int $userId The user ID
     * @param int $productId The product ID
     * @param int $quantity The quantity to add
     * @return Cart|null The cart item or null if error
     */
    public static function addToCart(int $userId, int $productId, int $quantity = 1): ?Cart
    {
        $product = Product::findOne($productId);
        
        if (!$product) {
            throw new \Exception("Product not found.");
        }
        
        if ($quantity <= 0) {
            throw new \Exception("Quantity must be greater than 0.");
        }
        
        $existingCart = Cart::findOne(['user_id' => $userId, 'product_id' => $productId]);
        
        if ($existingCart) {
            $existingCart->quantity += $quantity;
            $existingCart->added_at = time();
            if ($existingCart->save()) {
                return $existingCart;
            }
        } else {
            $cart = new Cart();
            $cart->user_id = $userId;
            $cart->product_id = $productId;
            $cart->quantity = $quantity;
            $cart->added_at = time();
            
            if ($cart->save()) {
                return $cart;
            }
        }
        
        return null;
    }
    
    /**
     * Remove item from cart
     * 
     * @param int $userId The user ID
     * @param int $productId The product ID
     * @return bool True if removed, false otherwise
     */
    public static function removeFromCart(int $userId, int $productId): bool
    {
        return Cart::deleteAll(['user_id' => $userId, 'product_id' => $productId]) > 0;
    }
    
    /**
     * Clear entire cart
     * 
     * @param int $userId The user ID
     * @return bool True if cleared, false otherwise
     */
    public static function clearCart(int $userId): bool
    {
        return Cart::deleteAll(['user_id' => $userId]) > 0;
    }
}
