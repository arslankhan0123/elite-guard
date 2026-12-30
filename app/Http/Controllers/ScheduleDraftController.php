<?php

namespace App\Http\Controllers;

use App\Models\ScheduleDraft;
use App\Services\ScheduleDraftService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Planning on the Schedules page: add a site row, "+ Assign" a guard as draft, remove a draft, publish the week.
 */
class ScheduleDraftController extends Controller
{
    public function __construct(private ScheduleDraftService $drafts)
    {
    }

    public function addSite(Request $request)
    {
        $data = $request->validate(['site_id' => 'required|exists:sites,id', 'week_start_date' => 'required|date']);
        $this->drafts->addSite($this->weekStart($data['week_start_date']), (int) $data['site_id']);

        return back();
    }

    public function removeSite(Request $request)
    {
        $data = $request->validate(['site_id' => 'required|integer', 'week_start_date' => 'required|date']);
        $this->drafts->removeSite($this->weekStart($data['week_start_date']), (int) $data['site_id']);

        return back();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',
            'site_id' => 'required|exists:sites,id',
            'date'    => 'required|date',
        ]);

        // keep the row on the page even when this draft is removed again
        $this->drafts->addSite($this->weekStart($data['date']), (int) $data['site_id']);
        $error = $this->drafts->assign((int) $data['user_id'], (int) $data['site_id'], $data['date']);

        return $error ? back()->with('error', $error) : back()->with('success', 'Guard assigned as draft. Publish to make it visible to the guard.');
    }

    /** Only drafts can be removed here; a published shift is not a draft any more. */
    public function destroy($id)
    {
        $draft = ScheduleDraft::find($id);

        if (! $draft) {
            return back()->with('error', 'This assignment is already published or removed.');
        }

        $draft->delete();

        return back()->with('success', 'Draft removed. The guard is available again.');
    }

    public function publish(Request $request)
    {
        $data   = $request->validate(['week_start_date' => 'required|date']);
        $result = $this->drafts->publish($this->weekStart($data['week_start_date']));

        $response = back();
        if ($result['published'] > 0) {
            $response->with('success', "{$result['published']} shift(s) published. The guards can see them now.");
        }
        if ($result['skipped']) {
            $response->with('error', 'Not published, because the guard already has another shift on that day: ' . implode(', ', $result['skipped']) . '.');
        } elseif ($result['published'] === 0) {
            $response->with('error', 'There is nothing to publish.');
        }

        return $response;
    }

    private function weekStart(string $date): Carbon
    {
        return Carbon::parse($date)->startOfWeek(Carbon::MONDAY);
    }
}
