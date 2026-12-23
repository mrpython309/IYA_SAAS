<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Location;
use App\Models\Media;
use App\Models\Playlist;
use App\Models\Screen;
use Illuminate\Http\Request;

class OptionController extends Controller
{
    public function locations(Request $request)
    {
        $data = $request->validate(['branch_id' => ['required', 'integer']]);

        return response()->json(
            Location::query()
                ->where('branch_id', $data['branch_id'])
                ->orderBy('location_name')
                ->get(['id', 'location_name', 'location_code', 'status'])
        );
    }

    public function screens(Request $request)
    {
        $branchId = $request->input('branch_id');
        $zoneId = $request->input('zone_id');
        $locationId = $request->input('location_id');

        return response()->json(
            Screen::query()
                ->when(! empty($branchId), fn ($query) => $query->where('branch_id', (int) $branchId))
                ->when(! empty($zoneId) && empty($branchId), fn ($query) => $query->whereHas('branch', fn ($bq) => $bq->where('zone_id', (int) $zoneId)))
                ->when(! empty($locationId), fn ($query) => $query->where('location_id', (int) $locationId))
                ->orderBy('screen_code')
                ->get(['id', 'screen_code', 'screen_name', 'branch_id', 'location_id', 'status'])
        );
    }

    public function branches(Request $request)
    {
        return response()->json(
            Branch::query()
                ->when($request->filled('zone_id'), fn ($query) => $query->where('zone_id', $request->integer('zone_id')))
                ->orderBy('branch_name')
                ->get(['id', 'branch_name', 'branch_code', 'zone_id', 'status'])
        );
    }

    public function media()
    {
        return response()->json(
            Media::query()->active()->orderBy('name')->limit(500)->get(['id', 'name', 'type'])
        );
    }

    public function playlists()
    {
        return response()->json(
            Playlist::query()->active()->orderBy('name')->limit(500)->get(['id', 'name', 'is_direct'])
        );
    }
}
