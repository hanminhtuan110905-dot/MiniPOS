<span class="chip {{ $order->status }}">{{ \App\Models\Order::STATES[$order->status] ?? $order->status }}</span>
