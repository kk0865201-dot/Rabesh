<?php

namespace App\Http\Controllers\Api;

use App\Enums\Role;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\ConsultationResource;
use App\Http\Resources\MessageResource;
use App\Models\Consultation;
use App\Services\ConsultationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * @group Consultations
 */
class ConsultationController extends Controller
{
    public function __construct(private readonly ConsultationService $consultations) {}

    /**
     * My conversations
     */
    public function index(Request $request)
    {
        $user = $request->user();

        return ConsultationResource::collection($user->consultations()
            ->with(['customer', 'merchant', 'part', 'latestMessage'])
            ->withCount(['messages as unread_count' => fn ($q) => $q->where('is_read', false)->where('sender_id', '!=', $user->id)])
            ->latest('updated_at')
            ->paginate(20));
    }

    /**
     * Start a conversation from a part or a store
     */
    public function store(Request $request)
    {
        if ($request->user()->role !== Role::Customer) {
            throw new ApiException('FORBIDDEN', 403);
        }
        $data = $request->validate([
            'part_id' => ['required_without:merchant_id', 'nullable', 'integer'],
            'merchant_id' => ['required_without:part_id', 'nullable', 'integer'],
        ]);

        $consultation = $this->consultations->open($request->user(), $data['part_id'] ?? null, $data['merchant_id'] ?? null);

        return new ConsultationResource($consultation->load(['customer', 'merchant', 'part']));
    }

    /**
     * Messages of a conversation, newest first
     *
     * Reading them marks the other side's messages as read.
     */
    public function messages(Request $request, Consultation $consultation)
    {
        Gate::authorize('participate', $consultation);
        $page = $consultation->messages()->latest('id')->paginate(20);
        $resource = MessageResource::collection($page);
        $response = $resource->response();
        $this->consultations->markRead($consultation, $request->user());

        return $response;
    }

    /**
     * Send a message or a photo
     */
    public function send(Request $request, Consultation $consultation)
    {
        Gate::authorize('participate', $consultation);
        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:'.config('rabesh.max_photo_kb')],
        ]);

        $message = $this->consultations->send($consultation, $request->user(), $data['body'] ?? null, $request->file('photo'));

        return (new MessageResource($message))->response()->setStatusCode(201);
    }
}
