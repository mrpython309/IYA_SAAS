<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ZoneRequest;
use App\Models\Branch;
use App\Models\Zone;
use App\Support\ActivityLogger;
use App\Support\SearchTerm;
use Illuminate\Http\Request;

class ZoneController extends Controller
{
    public function index(Request $request)
    {
        $term = SearchTerm::like($request->string('q'));

        $zones = Zone::query()
            ->with(['branches' => fn ($q) => $q->orderBy('branch_name')])
            ->withCount(['branches', 'screens'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($term, function ($query) use ($term) {
                $query->where(function ($query) use ($term) {
                    $query->where('zone_code', 'like', $term)
                        ->orWhere('zone_name', 'like', $term)
                        ->orWhereHas('branches', fn ($bq) => $bq->where('branch_name', 'like', $term));
                });
            })
            ->orderBy('zone_name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.zones.index', compact('zones'));
    }

    public function create()
    {
        return view('admin.zones.form', [
            'zone' => new Zone,
            'branches' => Branch::query()->with('zone')->orderBy('branch_name')->get(),
            'selectedBranches' => [],
        ]);
    }

    public function store(ZoneRequest $request)
    {
        $validated = $request->validated();
        $branchIds = $validated['branch_ids'] ?? [];
        unset($validated['branch_ids']);

        $zone = Zone::query()->create($validated);

        if (! empty($branchIds)) {
            Branch::query()->whereIn('id', $branchIds)->update(['zone_id' => $zone->id]);
        }

        ActivityLogger::log('zone.created', 'Created zone '.$zone->zone_name.' ('.$zone->zone_code.') with '.count($branchIds).' branches.', $zone);

        return redirect()->route('zones.show', $zone)->with('success', 'Zone created successfully.');
    }

    public function show(Zone $zone)
    {
        $zone->load([
            'branches.screens' => fn ($query) => $query->orderBy('screen_code'),
        ]);

        return view('admin.zones.show', compact('zone'));
    }

    public function edit(Zone $zone)
    {
        return view('admin.zones.form', [
            'zone' => $zone,
            'branches' => Branch::query()->with('zone')->orderBy('branch_name')->get(),
            'selectedBranches' => $zone->branches()->pluck('id')->all(),
        ]);
    }

    public function update(ZoneRequest $request, Zone $zone)
    {
        $validated = $request->validated();
        $branchIds = $validated['branch_ids'] ?? [];
        unset($validated['branch_ids']);

        $zone->update($validated);

        // Synchronize branches
        Branch::query()->where('zone_id', $zone->id)->whereNotIn('id', $branchIds)->update(['zone_id' => null]);
        if (! empty($branchIds)) {
            Branch::query()->whereIn('id', $branchIds)->update(['zone_id' => $zone->id]);
        }

        ActivityLogger::log('zone.updated', 'Updated zone '.$zone->zone_name.'.', $zone);

        return redirect()->route('zones.show', $zone)->with('success', 'Zone updated successfully.');
    }

    public function destroy(Zone $zone)
    {
        // Unlink branches before deletion
        Branch::query()->where('zone_id', $zone->id)->update(['zone_id' => null]);

        $zone->delete();
        ActivityLogger::log('zone.deleted', 'Deleted zone '.$zone->zone_name.'.');

        return redirect()->route('zones.index')->with('success', 'Zone deleted successfully.');
    }

    public function toggle(Zone $zone)
    {
        $zone->status = $zone->status === 'active' ? 'inactive' : 'active';
        $zone->save();
        ActivityLogger::log('zone.status_changed', 'Changed zone '.$zone->zone_name.' status to '.$zone->status.'.', $zone);

        return back()->with('success', 'Zone status updated.');
    }

    public function duplicate(Zone $zone)
    {
        $clone = $zone->replicate(['id', 'created_at', 'updated_at']);
        $clone->zone_name = $zone->zone_name . ' (Copy)';
        $clone->zone_code = $zone->zone_code . '_CPY_' . rand(10, 99);
        $clone->save();
        ActivityLogger::log('zone.duplicated', 'Duplicated zone '.$zone->zone_name.' as '.$clone->zone_name.'.', $clone);

        return redirect()->route('zones.index')->with('success', "Zone cloned as \"{$clone->zone_name}\".");
    }
}
