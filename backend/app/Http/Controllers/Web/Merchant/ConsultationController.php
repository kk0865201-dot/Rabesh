<?php

namespace App\Http\Controllers\Web\Merchant;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Services\ConsultationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** The inbox works with a page refresh; it becomes live in Phase 5. */
class ConsultationController extends Controller
{
    public function index(Request $request)
    {
        $merchant = $request->user();

        return view('merchant.consultations', [
            'consultations' => $merchant->consultations()
                ->with(['customer', 'part', 'latestMessage'])
                ->withCount(['messages as unread_count' => fn ($q) => $q->where('is_read', false)->where('sender_id', '!=', $merchant->id)])
                ->latest('updated_at')->paginate(20),
        ]);
    }

    public function show(Request $request, Consultation $consultation, ConsultationService $chat)
    {
        Gate::authorize('participate', $consultation);
        $chat->markRead($consultation, $request->user());

        return view('merchant.conversation', [
            'consultation' => $consultation->load(['customer', 'part']),
            'messages' => $consultation->messages()->oldest()->oldest('id')->get(),
        ]);
    }

    public function reply(Request $request, Consultation $consultation, ConsultationService $chat)
    {
        Gate::authorize('participate', $consultation);
        $request->validate([
            'body' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:'.config('rabesh.max_photo_kb')],
        ], [], __('panel.attributes'));
        $chat->send($consultation, $request->user(), $request->input('body'), $request->file('photo'));

        return redirect()->route('merchant.consultations.show', $consultation);
    }
}
