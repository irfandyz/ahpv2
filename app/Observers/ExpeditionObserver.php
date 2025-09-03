<?php

namespace App\Observers;

use App\Models\Expedition;
use App\Models\ChargeExpedition;

class ExpeditionObserver
{
    /**
     * Handle the Expedition "created" event.
     */
    public function created(Expedition $expedition): void
    {
        //
    }

    /**
     * Handle the Expedition "updated" event.
     */
    public function updated(Expedition $expedition): void
    {
        // Check if status was changed
        if ($expedition->isDirty('status')) {
            $oldStatus = $expedition->getOriginal('status');
            $newStatus = $expedition->status;

            // If status changed to cancelled, create a cancellation charge
            if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
                $this->createCancellationCharge($expedition);
            }

            // If status changed from cancelled to any other status, remove cancellation charges
            if ($oldStatus === 'cancelled' && $newStatus !== 'cancelled') {
                $this->removeCancellationCharges($expedition);
            }
        }
    }

    /**
     * Handle the Expedition "deleted" event.
     */
    public function deleted(Expedition $expedition): void
    {
        //
    }

    /**
     * Handle the Expedition "restored" event.
     */
    public function restored(Expedition $expedition): void
    {
        //
    }

    /**
     * Handle the Expedition "force deleted" event.
     */
    public function forceDeleted(Expedition $expedition): void
    {
        //
    }

    /**
     * Create a cancellation charge for the expedition.
     */
    public function createCancellationCharge(Expedition $expedition): void
    {
        // Check if there's already a cancellation charge to avoid duplicates
        $existingCharge = ChargeExpedition::where('expedition_id', $expedition->id)
            ->where(function ($query) {
                $query->where('description', 'like', '%cancellation%')
                      ->orWhere('description', 'like', '%cancel%');
            })
            ->first();

        if (!$existingCharge) {
            ChargeExpedition::create([
                'expedition_id' => $expedition->id,
                'amount' => '0.00', // Default amount, can be modified by admin
                'description' => 'Cancellation charge - Expedition cancelled'
            ]);
        }
    }

    /**
     * Remove all cancellation charges for the expedition.
     */
    public function removeCancellationCharges(Expedition $expedition): void
    {
        ChargeExpedition::where('expedition_id', $expedition->id)
            ->where(function ($query) {
                $query->where('description', 'like', '%cancellation%')
                      ->orWhere('description', 'like', '%cancel%');
            })
            ->delete();
    }
}
