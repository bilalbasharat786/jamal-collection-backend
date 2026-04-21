<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\User;
use Stripe\Stripe;
use Stripe\Checkout\Session;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderController extends Controller
{
    private $currency = 'usd';
    private $deliveryCharges = 10;

    // 1. Place Order (COD)
    public function placeOrder(Request $request)
    {
        try {
            Log::info("Place Order COD Request:", $request->all());

            // Items array ko process karna (Size aur Color alag karna)
            $processedItems = array_map(function ($item) {
                $realSize = $item['size'] ?? null;
                $color = null;

                if ($realSize && strpos($realSize, '-') !== false) {
                    $parts = explode('-', $realSize);
                    $realSize = $parts[0];
                    $color = $parts[1];
                }

                $item['size'] = $realSize;
                $item['color'] = $color;
                return $item;
            }, $request->items);

            $order = Order::create([
                'user_id' => auth()->id(), // Logged in user ki ID automatically nikalna
                'items' => $processedItems,
                'amount' => $request->amount,
                'address' => $request->address,
                'payment_method' => 'COD',
                'payment' => false,
                'is_read' => false,
            ]);

            // Cart khali karna
            User::where('id', auth()->id())->update(['cart_data' => []]);

            // Email bhejna
            $this->sendOrderEmail($order);

            Log::info("Order Placed Successfully", ['order_id' => $order->id]);
            return response()->json(['success' => true, 'message' => "Order Placed"]);

        } catch (\Exception $error) {
            Log::error("Order Place Error: " . $error->getMessage());
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 2. Place Order Stripe
    public function placeOrderStripe(Request $request)
    {
        try {
            Log::info("Stripe Order Request:", $request->all());

            $order = Order::create([
                'user_id' => auth()->id(),
                'items' => $request->items,
                'amount' => $request->amount,
                'address' => $request->address,
                'payment_method' => 'Stripe',
                'payment' => false,
                'is_read' => false,
            ]);

            Stripe::setApiKey(env('STRIPE_SECRET'));

            $line_items = [];
            foreach ($request->items as $item) {
                $line_items[] = [
                    'price_data' => [
                        'currency' => $this->currency,
                        'product_data' => ['name' => $item['name']],
                        'unit_amount' => $item['price'] * 100,
                    ],
                    'quantity' => $item['quantity'],
                ];
            }

            // Delivery Charges
            $line_items[] = [
                'price_data' => [
                    'currency' => $this->currency,
                    'product_data' => ['name' => 'Delivery Fee'],
                    'unit_amount' => $this->deliveryCharges * 100,
                ],
                'quantity' => 1,
            ];

            $origin = $request->header('origin') ?? env('APP_URL');

            $session = Session::create([
                'success_url' => "$origin/verify?success=true&orderId={$order->id}",
                'cancel_url' => "$origin/verify?success=false&orderId={$order->id}",
                'line_items' => $line_items,
                'mode' => 'payment',
            ]);

            Log::info("Stripe Session Created", ['url' => $session->url]);
            return response()->json(['success' => true, 'session_url' => $session->url]);

        } catch (\Exception $error) {
            Log::error("Stripe Error: " . $error->getMessage());
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 3. Verify Stripe Payment
    public function verifyStripe(Request $request)
    {
        try {
            $orderId = $request->orderId;

            if ($request->success === "true" || $request->success === true) {
                Order::where('id', $orderId)->update(['payment' => true]);
                User::where('id', auth()->id())->update(['cart_data' => []]);
                
                $order = Order::find($orderId);
                $this->sendOrderEmail($order);

                Log::info("Payment Verified", ['order_id' => $orderId]);
                return response()->json(['success' => true]);
            } else {
                Order::where('id', $orderId)->delete();
                Log::info("Payment Failed/Cancelled. Order Deleted.");
                return response()->json(['success' => false]);
            }
        } catch (\Exception $error) {
            Log::error("Verify Stripe Error: " . $error->getMessage());
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 4. User Orders (Frontend ke liye)
    public function userOrders(Request $request)
    {
        try {
            $orders = Order::where('user_id', auth()->id())->get();
            return response()->json(['success' => true, 'orders' => $orders]);
        } catch (\Exception $error) {
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 5. All Orders (Admin ke liye)
    public function allOrders()
    {
        try {
            $orders = Order::all();
            return response()->json(['success' => true, 'orders' => $orders]);
        } catch (\Exception $error) {
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 6. Update Status (Admin)
    public function updateStatus(Request $request)
    {
        try {
            Order::where('id', $request->orderId)->update(['status' => $request->status]);
            return response()->json(['success' => true, 'message' => "Status Updated"]);
        } catch (\Exception $error) {
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // 7. Delete Order (Admin)
    public function deleteOrder(Request $request)
    {
        try {
            $order = Order::find($request->orderId);
            if(!$order) return response()->json(['success' => false, 'message' => "Order not found"]);
            
            $order->delete();
            return response()->json(['success' => true, 'message' => "Order deleted successfully"]);
        } catch (\Exception $error) {
            return response()->json(['success' => false, 'message' => $error->getMessage()]);
        }
    }

    // --- Admin Notification Controllers ---
    public function getUnreadOrdersCount() {
        return response()->json(['success' => true, 'count' => Order::where('is_read', false)->count()]);
    }

    public function markOrderAsRead($orderId) {
        Order::where('id', $orderId)->update(['is_read' => true]);
        return response()->json(['success' => true, 'message' => "Order marked as read"]);
    }

    public function markAllOrdersAsRead() {
        Order::where('is_read', false)->update(['is_read' => true]);
        return response()->json(['success' => true, 'message' => "All orders marked as read"]);
    }

    // --- Private Helper Method: Send Email (Laravel Mail Facade) ---
    private function sendOrderEmail($order)
    {
        try {
            $itemsList = "";
            foreach ($order->items as $item) {
                $sizeTxt = isset($item['size']) ? "({$item['size']})" : "";
                $itemsList .= "<li>{$item['name']} x {$item['quantity']} $sizeTxt</li>";
            }

            $date = $order->created_at->format('Y-m-d H:i:s');
            $paymentStatus = $order->payment ? "Paid" : "Pending";
            $adminEmail = env('STORE_ADMIN_EMAIL');

            $emailHTML = "
                <h2>🛍️ New Order Received</h2>
                <p><strong>Items:</strong></p>
                <ul>$itemsList</ul>
                <p><strong>Customer:</strong> {$order->address['firstName']} {$order->address['lastName']}</p>
                <p><strong>Address:</strong> {$order->address['street']}, {$order->address['city']}, {$order->address['zipCode']}</p>
                <p><strong>Phone:</strong> {$order->address['phone']}</p>
                <p><strong>Method:</strong> {$order->payment_method}</p>
                <p><strong>Payment:</strong> $paymentStatus</p>
                <p><strong>Date:</strong> $date</p>
                <p><strong>Total:</strong> USD {$order->amount}</p>
            ";

            // Sirf 1 line mein Email send! Brevo SDK ki zaroorat nahi.
            Mail::html($emailHTML, function ($message) use ($adminEmail) {
                $message->to($adminEmail)
                        ->subject('🛒 New Order Received - Jamal Collection');
            });

            Log::info("Order email sent successfully to admin!");
        } catch (\Exception $error) {
            Log::error("Error sending order email: " . $error->getMessage());
        }
    }
}
