<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\RatingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @group Orders and reviews
 */
class OrderController extends Controller
{
    private const RELATIONS = ['items.part', 'merchant', 'delivery.driver', 'review'];

    public function __construct(private readonly OrderService $orders) {}

    /**
     * Price a cart
     *
     * One group per merchant, each with its delivery fee. Amounts are in dirhams.
     */
    public function quote(Request $request)
    {
        $data = $request->validate($this->cartRules());

        return response()->json(['data' => $this->orders->quote($request->user(), $data['items'])]);
    }

    /**
     * Place the order (cash on delivery)
     *
     * Creates one order per merchant and reserves the stock.
     *
     * @header Idempotency-Key 7c1f9a52-3f0e-4d55-9a77-5b2a3b1c9d10
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            ...$this->cartRules(),
            'delivery_address' => ['nullable', 'string', 'max:255'],
        ]);
        $key = trim((string) $request->header('Idempotency-Key'));
        if ($key === '') {
            throw new ApiException('IDEMPOTENCY_KEY_REQUIRED');
        }

        $result = $this->orders->place($request->user(), $data['items'], $data['delivery_address'] ?? null, $key);
        $result['orders']->load(self::RELATIONS);

        return OrderResource::collection($result['orders'])->response()->setStatusCode($result['replayed'] ? 200 : 201);
    }

    /**
     * My orders
     */
    public function index(Request $request)
    {
        return OrderResource::collection($request->user()->orders()->with(self::RELATIONS)->latest('id')->paginate(20));
    }

    /**
     * One order with its status history
     */
    public function show(Order $order)
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load(self::RELATIONS)->withHistory());
    }

    /**
     * Cancel an order
     *
     * Possible until a driver has collected it.
     */
    public function cancel(Request $request, Order $order)
    {
        Gate::authorize('cancel', $order);

        return new OrderResource($this->orders->cancel($order, $request->user())->load(self::RELATIONS));
    }

    /**
     * Review a delivered order
     */
    public function review(Request $request, Order $order, RatingService $ratings)
    {
        Gate::authorize('review', $order);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $ratings->review($order, $request->user(), (int) $data['rating'], $data['comment'] ?? null);

        return (new OrderResource($order->load(self::RELATIONS)))->response()->setStatusCode(201);
    }

    private function cartRules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.part_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ];
    }
}
