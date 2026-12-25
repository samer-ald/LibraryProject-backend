<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderStatusRequest;
use App\Http\Requests\UpdatePaymentRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use App\Enums\OrderStatus;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ]);

        $status = $request->filled('status') ? OrderStatus::from($request->query('status')) : null;

        return OrderResource::collection($this->orderService->listFor($request->user(), $status));
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->create($request->toDto());

        return (new OrderResource($order))
            ->response()
            ->setStatusCode(Response::HTTP_CREATED);
    }

    public function show(int $id): OrderResource
    {
        $order = $this->orderService->find($id);

        Gate::authorize('view', $order);

        return new OrderResource($order);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, int $id): OrderResource
    {
        $order = $this->orderService->find($id);
        $target = $request->target();

        Gate::authorize('updateStatus', [$order, $target]);

        return new OrderResource($this->orderService->changeStatus($order->id, $target));
    }

    public function updatePayment(UpdatePaymentRequest $request, int $id): OrderResource
    {
        $order = $this->orderService->find($id);

        Gate::authorize('updatePayment', $order);

        return new OrderResource($this->orderService->changePayment($order->id, $request->target()));
    }
}
