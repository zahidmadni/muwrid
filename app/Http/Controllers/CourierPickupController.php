<?php

namespace App\Http\Controllers;

use App\Models\PickupEvent;
use App\Models\PickupTask;
use App\Services\CourierPickupActions;
use App\Services\UploadStorage;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CourierPickupController extends Controller
{
    public function __construct(private CourierPickupActions $actions) {}

    private const PHOTO = ['image', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:8192'];

    public function accept(Request $request, int $id)
    {
        $this->actions->accept($id, $request->user());

        return back()->with('success', __('pickups.flash.accepted'));
    }

    public function reject(Request $request, int $id)
    {
        $data = $request->validateWithBag('pickupReject', [
            'reason' => ['required', Rule::in(CourierPickupActions::REJECT_REASONS)],
            'note' => 'nullable|required_if:reason,other|string|max:1500',
        ]);
        $this->actions->reject($id, $request->user(), $data['reason'], $data['note'] ?? null);

        return to_route('pickups.index')->with('success', __('pickups.flash.rejected'));
    }

    public function pickedUp(Request $request, int $id)
    {
        $data = $request->validateWithBag('pickupPickedUp', ['photo' => ['required', ...self::PHOTO], 'note' => 'nullable|string|max:1500']);
        $this->actions->pickedUp($id, $request->user(), $data['photo'], $data['note'] ?? null);

        return back()->with('success', __('pickups.flash.picked_up'));
    }

    public function delivered(Request $request, int $id)
    {
        $data = $request->validateWithBag('pickupDelivered', ['photo' => ['required', ...self::PHOTO], 'note' => 'nullable|string|max:1500',
            'receiver_name' => 'nullable|string|max:120']);
        try {
            $this->actions->delivered($id, $request->user(), $data['photo'], $data['note'] ?? null, $data['receiver_name'] ?? null);
        } catch (\Illuminate\Validation\ValidationException $exception) {
            throw $exception->errorBag('pickupDelivered');
        }

        return to_route('pickups.index')->with('success', __('pickups.flash.delivered'));
    }

    public function problem(Request $request, int $id)
    {
        $data = $request->validateWithBag('pickupProblem', [
            'reason' => ['required', Rule::in(CourierPickupActions::PROBLEMS)],
            'note' => 'nullable|required_if:reason,other|string|max:1500',
            'photo' => ['nullable', ...self::PHOTO],
        ]);
        $this->actions->problem($id, $request->user(), $data['reason'], $data['note'] ?? null, $data['photo'] ?? null);

        return back()->with('success', __('pickups.flash.problem'));
    }

    public function reassignment(Request $request, int $id)
    {
        $data = $request->validateWithBag('pickupReassign', ['note' => 'required|string|max:1500']);
        $this->actions->requestReassignment($id, $request->user(), $data['note']);

        return back()->with('success', __('pickups.flash.reassign_requested'));
    }

    /** Proof photo: operations staff, or the courier the pickup is (still) assigned to. */
    public function photo(Request $request, int $id, int $event)
    {
        $pickup = PickupTask::findOrFail($id);
        $user = $request->user();
        abort_unless(! $request->attributes->has('catalogueVendor')
            && ($user->can('admin.orders') || ($pickup->courier_id === $user->id && $user->can('pickups.collect'))), 403);
        $path = PickupEvent::where('pickup_task_id', $pickup->id)->findOrFail($event)->photo_path;
        abort_unless($path, 404);
        [$disk, $key] = UploadStorage::privateLocation($path);
        abort_unless($disk->exists($key), 404);

        return $disk->response($key, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }
}
