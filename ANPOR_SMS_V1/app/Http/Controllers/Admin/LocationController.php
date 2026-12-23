<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LocationRequest;
use App\Models\Branch;
use App\Models\Location;
use App\Support\ActivityLogger;
use App\Support\SearchTerm;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function index(Request $request)
    {
        $term = SearchTerm::like($request->string('q'));
        $locations = Location::query()
            ->with('branch')
            ->withCount('screens')
            ->when($request->filled('branch_id'), fn ($query) => $query->where('branch_id', $request->integer('branch_id')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->when($term, function ($query) use ($term) {
                $query->where(function ($query) use ($term) {
                    $query->where('location_code', 'like', $term)
                        ->orWhere('location_name', 'like', $term);
                });
            })
            ->orderBy('location_name')
            ->paginate(15)
            ->withQueryString();

        $branches = Branch::query()->orderBy('branch_name')->get();

        return view('admin.locations.index', compact('locations', 'branches'));
    }

    public function create()
    {
        return view('admin.locations.form', [
            'location' => new Location,
            'branches' => Branch::query()->active()->orderBy('branch_name')->get(),
        ]);
    }

    public function store(LocationRequest $request)
    {
        $location = Location::query()->create($request->validated());
        ActivityLogger::log('location.created', 'Created location '.$location->location_name.'.', $location);

        return redirect()->route('locations.show', $location)->with('success', 'Location created.');
    }

    public function show(Location $location)
    {
        $location->load(['branch', 'screens' => fn ($query) => $query->orderBy('screen_code')]);

        return view('admin.locations.show', compact('location'));
    }

    public function edit(Location $location)
    {
        return view('admin.locations.form', [
            'location' => $location,
            'branches' => Branch::query()->orderBy('branch_name')->get(),
        ]);
    }

    public function update(LocationRequest $request, Location $location)
    {
        $location->update($request->validated());
        ActivityLogger::log('location.updated', 'Updated location '.$location->location_name.'.', $location);

        return redirect()->route('locations.show', $location)->with('success', 'Location updated.');
    }

    public function toggle(Location $location)
    {
        $location->update([
            'status' => $location->isActive() ? Location::INACTIVE : Location::ACTIVE,
        ]);
        ActivityLogger::log(
            'location.updated',
            ($location->isActive() ? 'Activated' : 'Deactivated').' location '.$location->location_name.'.',
            $location
        );

        return back()->with('success', 'Location status updated.');
    }

    public function destroy(Location $location)
    {
        if ($location->screens()->exists()) {
            return back()->with('error', 'This location still has screens. Remove the screens first.');
        }

        ActivityLogger::log('location.deleted', 'Deleted location '.$location->location_name.'.', $location);
        $location->delete();

        return redirect()->route('locations.index')->with('success', 'Location deleted.');
    }

    public function duplicate(Location $location)
    {
        $clone = $location->replicate(['id', 'created_at', 'updated_at']);
        $clone->location_name = $location->location_name . ' (Copy)';
        $clone->location_code = $location->location_code . '_CPY_' . rand(10, 99);
        $clone->save();
        ActivityLogger::log('location.duplicated', 'Duplicated location '.$location->location_name.' as '.$clone->location_name.'.', $clone);

        return redirect()->route('locations.index')->with('success', "Location cloned as \"{$clone->location_name}\".");
    }
}
